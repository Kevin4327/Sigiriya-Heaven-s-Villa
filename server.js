import express from 'express';
import crypto from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { db, initDatabase, verifyPassword } from './src/db.js';
import {
  calculateNights,
  checkLocalVillaAvailability,
  createBookingTransactional,
  forwardBookingToNexa,
  getSettingsMap,
  isOccupyingStatus,
  isValidIsoDate,
  queueEmailNotification,
  todayInColombo
} from './src/bookingAdapter.js';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const PUBLIC_DIR = path.join(__dirname, 'public');

initDatabase();

export const app = express();
app.disable('x-powered-by');
app.use(express.json({ limit: '1mb' }));

// Simple in-memory rate limiter for public booking & admin login
const rateBuckets = new Map();
function rateLimit({ windowMs, max }) {
  return (req, res, next) => {
    const key = `${req.ip}:${req.path}`;
    const now = Date.now();
    const entry = rateBuckets.get(key);
    if (!entry || entry.resetAt <= now) {
      rateBuckets.set(key, { count: 1, resetAt: now + windowMs });
      return next();
    }
    if (entry.count >= max) {
      return res.status(429).json({ error: 'Too many requests. Please wait a moment and try again.' });
    }
    entry.count += 1;
    return next();
  };
}

function parseCookies(req) {
  const header = req.headers.cookie || '';
  const out = {};
  for (const part of header.split(';')) {
    const idx = part.indexOf('=');
    if (idx === -1) continue;
    const k = part.slice(0, idx).trim();
    const v = decodeURIComponent(part.slice(idx + 1).trim());
    out[k] = v;
  }
  return out;
}

function getSession(req) {
  const { shv_session: token } = parseCookies(req);
  if (!token) return null;
  const row = db.prepare(`
    SELECT s.token, s.csrf_token, s.expires_at, a.id AS admin_id, a.username, a.email, a.role
    FROM sessions s
    JOIN admins a ON a.id = s.admin_id
    WHERE s.token = ? AND s.expires_at > datetime('now')
  `).get(token);
  return row || null;
}

function requireAdmin(req, res, next) {
  const session = getSession(req);
  if (!session) {
    return res.status(401).json({ error: 'Authentication required.' });
  }
  if (req.method !== 'GET' && req.method !== 'HEAD') {
    const csrf = req.headers['x-csrf-token'];
    if (!csrf || csrf !== session.csrf_token) {
      return res.status(403).json({ error: 'Invalid CSRF token.' });
    }
  }
  req.adminSession = session;
  return next();
}

// ---------- Public API ----------

app.get('/api/health', (_req, res) => {
  res.json({
    ok: true,
    bookingAdapter: process.env.NEXA_BOOKING_BASE_URL ? 'nexa-booking' : 'local-sqlite'
  });
});

let cachedBootstrap = null;
function buildBootstrapPayload() {
  const settings = getSettingsMap();
  const villas = db.prepare('SELECT * FROM villas WHERE is_active = 1 ORDER BY sort_order ASC, id ASC').all();
  for (const v of villas) {
    v.facilities = JSON.parse(v.facilities_json || '[]');
    v.images = db.prepare('SELECT * FROM villa_images WHERE villa_id = ? ORDER BY is_primary DESC, sort_order ASC').all(v.id);
  }
  const services = db.prepare('SELECT * FROM services WHERE is_enabled = 1 ORDER BY sort_order ASC, id ASC').all();
  const restaurants = db.prepare('SELECT * FROM restaurants WHERE is_enabled = 1 ORDER BY sort_order ASC, id ASC').all();
  const attractions = db.prepare('SELECT * FROM attractions ORDER BY sort_order ASC, id ASC').all();
  const reviews = db.prepare('SELECT * FROM reviews WHERE is_enabled = 1 ORDER BY display_order ASC, id ASC').all();
  const gallery = db.prepare('SELECT * FROM gallery_images WHERE is_visible = 1 ORDER BY sort_order ASC, id ASC').all();
  const payload = { settings, villas, services, restaurants, attractions, reviews, gallery };
  cachedBootstrap = payload;
  try {
    const outDir = path.join(PUBLIC_DIR, 'data');
    fs.mkdirSync(outDir, { recursive: true });
    fs.writeFileSync(path.join(outDir, 'bootstrap.json'), JSON.stringify(payload));
  } catch {}
  return payload;
}

try {
  buildBootstrapPayload();
} catch {}

app.get('/api/public/bootstrap', (_req, res) => {
  try {
    res.json(buildBootstrapPayload());
  } catch (err) {
    if (cachedBootstrap) return res.json(cachedBootstrap);
    res.status(500).json({ error: err.message });
  }
});

app.get('/api/public/availability', (req, res) => {
  const { check_in: checkIn, check_out: checkOut } = req.query;
  if (!isValidIsoDate(checkIn) || !isValidIsoDate(checkOut)) {
    return res.status(400).json({ error: 'Please provide valid YYYY-MM-DD check-in and check-out dates.' });
  }
  const nights = calculateNights(checkIn, checkOut);
  if (nights <= 0) {
    return res.status(400).json({ error: 'Check-out date must be after check-in date.' });
  }
  if (checkIn < todayInColombo()) {
    return res.status(400).json({ error: 'Check-in date cannot be in the past.' });
  }

  const villas = db.prepare('SELECT * FROM villas WHERE is_active = 1 ORDER BY sort_order ASC').all();
  const availability = villas.map((v) => {
    const check = checkLocalVillaAvailability(v.id, checkIn, checkOut);
    const minStayOk = nights >= (v.min_stay || 1);
    return {
      villa_id: v.id,
      slug: v.slug,
      name: v.name,
      available: check.available && minStayOk,
      reason: !minStayOk ? `Minimum stay is ${v.min_stay} night(s).` : check.reason
    };
  });

  res.json({ check_in: checkIn, check_out: checkOut, nights, villas: availability });
});

app.post('/api/public/bookings', rateLimit({ windowMs: 60_000, max: 12 }), async (req, res) => {
  const body = req.body || {};
  const villaId = Number(body.villa_id);
  const checkIn = String(body.check_in || '');
  const checkOut = String(body.check_out || '');
  const adults = Number(body.adults);
  const children = Number(body.children || 0);
  const guestName = String(body.guest_name || '').trim();
  const guestEmail = String(body.guest_email || '').trim();
  const guestPhone = String(body.guest_phone || '').trim();

  if (!villaId || !isValidIsoDate(checkIn) || !isValidIsoDate(checkOut)) {
    return res.status(400).json({ error: 'Please select a villa and valid check-in and check-out dates.' });
  }
  if (!Number.isInteger(adults) || adults < 1 || adults > 20 || !Number.isInteger(children) || children < 0 || children > 20) {
    return res.status(400).json({ error: 'Please enter a valid number of adults and children.' });
  }
  if (guestName.length < 2 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(guestEmail) || guestPhone.length < 6) {
    return res.status(400).json({ error: 'Please provide your full name, a valid email address, and a contact number.' });
  }

  try {
    const booking = createBookingTransactional({
      villaId,
      checkIn,
      checkOut,
      adults,
      children,
      childAges: body.child_ages,
      guestName,
      guestEmail,
      guestPhone,
      guestCountry: body.guest_country,
      estimatedArrival: body.estimated_arrival,
      specialRequests: body.special_requests,
      dietaryRequirements: body.dietary_requirements,
      services: Array.isArray(body.services) ? body.services : [],
      restaurantId: body.restaurant_id ? Number(body.restaurant_id) : null,
      restaurantNotes: body.restaurant_notes,
      source: 'website',
      initialStatus: 'New Request'
    });

    let nexaSync = { synced: false, mode: 'local' };
    try {
      nexaSync = await forwardBookingToNexa(booking);
    } catch {
      // Local booking is safely stored; remote sync can be retried later
      nexaSync = { synced: false, mode: 'local-fallback' };
    }

    res.status(201).json({
      booking,
      nexaSync,
      message: 'Your booking request has been received. It is pending review and confirmation by the property.'
    });
  } catch (err) {
    res.status(err.statusCode || 500).json({ error: err.message || 'Unable to process booking request.' });
  }
});

// ---------- Admin Auth ----------

app.post('/api/admin/login', rateLimit({ windowMs: 60_000, max: 10 }), (req, res) => {
  const { username, password } = req.body || {};
  const admin = db.prepare('SELECT * FROM admins WHERE username = ?').get(String(username || '').trim());
  if (!admin || !verifyPassword(String(password || ''), admin.password_hash)) {
    return res.status(401).json({ error: 'Invalid username or password.' });
  }

  const token = crypto.randomBytes(32).toString('hex');
  const csrfToken = crypto.randomBytes(24).toString('hex');
  db.prepare(`
    INSERT INTO sessions (token, admin_id, csrf_token, expires_at)
    VALUES (?, ?, ?, datetime('now', '+12 hours'))
  `).run(token, admin.id, csrfToken);

  res.setHeader(
    'Set-Cookie',
    `shv_session=${encodeURIComponent(token)}; HttpOnly; SameSite=Lax; Path=/; Max-Age=43200`
  );
  res.json({
    admin: { id: admin.id, username: admin.username, email: admin.email, role: admin.role },
    csrfToken
  });
});

app.post('/api/admin/logout', requireAdmin, (req, res) => {
  db.prepare('DELETE FROM sessions WHERE token = ?').run(req.adminSession.token);
  res.setHeader('Set-Cookie', 'shv_session=; HttpOnly; SameSite=Lax; Path=/; Max-Age=0');
  res.json({ ok: true });
});

app.get('/api/admin/me', (req, res) => {
  const session = getSession(req);
  if (!session) return res.status(401).json({ authenticated: false });
  res.json({
    authenticated: true,
    admin: { id: session.admin_id, username: session.username, email: session.email, role: session.role },
    csrfToken: session.csrf_token
  });
});

// ---------- Admin Dashboard Data ----------

app.get('/api/admin/dashboard', requireAdmin, (_req, res) => {
  const counts = db.prepare(`
    SELECT
      SUM(CASE WHEN status = 'New Request' THEN 1 ELSE 0 END) AS new_requests,
      SUM(CASE WHEN status = 'Pending Confirmation' THEN 1 ELSE 0 END) AS pending_confirmations,
      SUM(CASE WHEN status = 'Confirmed' AND check_out >= date('now') THEN 1 ELSE 0 END) AS confirmed_upcoming,
      SUM(CASE WHEN status IN ('Cancelled', 'Declined') THEN 1 ELSE 0 END) AS recent_cancellations
    FROM bookings
  `).get();

  const today = todayInColombo();
  const upcomingCheckIns = db.prepare(`
    SELECT b.id, b.reference, b.guest_name, b.check_in, b.check_out, b.status, v.name AS villa_name
    FROM bookings b JOIN villas v ON v.id = b.villa_id
    WHERE b.status = 'Confirmed' AND b.check_in >= ?
    ORDER BY b.check_in ASC LIMIT 10
  `).all(today);

  const bookings = db.prepare(`
    SELECT b.*, v.name AS villa_name
    FROM bookings b JOIN villas v ON v.id = b.villa_id
    ORDER BY b.created_at DESC, b.id DESC
  `).all();

  for (const b of bookings) {
    b.services = db.prepare('SELECT * FROM booking_services WHERE booking_id = ?').all(b.id);
    b.notes = db.prepare('SELECT * FROM booking_notes WHERE booking_id = ? ORDER BY created_at DESC').all(b.id);
  }

  const villas = db.prepare('SELECT * FROM villas ORDER BY sort_order ASC').all();
  for (const v of villas) {
    v.facilities = JSON.parse(v.facilities_json || '[]');
    v.images = db.prepare('SELECT * FROM villa_images WHERE villa_id = ? ORDER BY is_primary DESC, sort_order ASC').all(v.id);
  }

  const blockedDates = db.prepare(`
    SELECT bd.*, v.name AS villa_name
    FROM blocked_dates bd JOIN villas v ON v.id = bd.villa_id
    ORDER BY bd.start_date ASC
  `).all();

  const services = db.prepare('SELECT * FROM services ORDER BY sort_order ASC').all();
  const restaurants = db.prepare('SELECT * FROM restaurants ORDER BY sort_order ASC').all();
  const gallery = db.prepare('SELECT * FROM gallery_images ORDER BY sort_order ASC, id ASC').all();
  const reviews = db.prepare('SELECT * FROM reviews ORDER BY display_order ASC, id ASC').all();
  const emailLog = db.prepare('SELECT * FROM email_log ORDER BY created_at DESC LIMIT 30').all();
  const settings = getSettingsMap();

  res.json({
    counts,
    upcomingCheckIns,
    bookings,
    villas,
    blockedDates,
    services,
    restaurants,
    gallery,
    reviews,
    emailLog,
    settings
  });
});

app.post('/api/admin/bookings', requireAdmin, (req, res) => {
  const b = req.body || {};
  try {
    const created = createBookingTransactional({
      villaId: Number(b.villa_id),
      checkIn: String(b.check_in || ''),
      checkOut: String(b.check_out || ''),
      adults: Number(b.adults || 2),
      children: Number(b.children || 0),
      guestName: String(b.guest_name || ''),
      guestEmail: String(b.guest_email || 'manual@sigiriyasheavenvilla.lk'),
      guestPhone: String(b.guest_phone || 'Not provided'),
      specialRequests: b.special_requests,
      dietaryRequirements: b.dietary_requirements,
      source: String(b.source || 'manual'),
      initialStatus: String(b.status || 'Confirmed')
    });
    res.status(201).json({ booking: created });
  } catch (err) {
    res.status(err.statusCode || 400).json({ error: err.message });
  }
});

app.patch('/api/admin/bookings/:id', requireAdmin, (req, res) => {
  const id = Number(req.params.id);
  const existing = db.prepare('SELECT * FROM bookings WHERE id = ?').get(id);
  if (!existing) return res.status(404).json({ error: 'Booking not found.' });

  const nextStatus = req.body.status || existing.status;
  const nextVillaId = req.body.villa_id ? Number(req.body.villa_id) : existing.villa_id;
  const nextCheckIn = req.body.check_in || existing.check_in;
  const nextCheckOut = req.body.check_out || existing.check_out;
  const nights = calculateNights(nextCheckIn, nextCheckOut);

  if (!isValidIsoDate(nextCheckIn) || !isValidIsoDate(nextCheckOut) || nights <= 0) {
    return res.status(400).json({ error: 'Invalid date range.' });
  }

  db.exec('BEGIN IMMEDIATE;');
  try {
    if (isOccupyingStatus(nextStatus)) {
      const avail = checkLocalVillaAvailability(nextVillaId, nextCheckIn, nextCheckOut, id);
      if (!avail.available) {
        db.exec('ROLLBACK;');
        return res.status(409).json({ error: avail.reason });
      }
    }

    db.prepare(`
      UPDATE bookings
      SET villa_id = ?, check_in = ?, check_out = ?, nights = ?,
          status = ?, guest_name = ?, guest_email = ?, guest_phone = ?,
          updated_at = datetime('now')
      WHERE id = ?
    `).run(
      nextVillaId,
      nextCheckIn,
      nextCheckOut,
      nights,
      nextStatus,
      req.body.guest_name ?? existing.guest_name,
      req.body.guest_email ?? existing.guest_email,
      req.body.guest_phone ?? existing.guest_phone,
      id
    );

    if (nextStatus !== existing.status) {
      db.prepare('INSERT INTO booking_notes (booking_id, author, note) VALUES (?, ?, ?)').run(
        id,
        req.adminSession.username,
        `Status changed from ${existing.status} to ${nextStatus}`
      );
      queueEmailNotification(
        id,
        existing.guest_email,
        'guest',
        `Booking Update (${existing.reference}) — ${nextStatus}`,
        `Dear ${existing.guest_name},\n\nYour booking (${existing.reference}) status is now: ${nextStatus}.\nDates: ${nextCheckIn} to ${nextCheckOut}.`
      );
    }

    db.exec('COMMIT;');
    res.json({ ok: true });
  } catch (err) {
    db.exec('ROLLBACK;');
    res.status(500).json({ error: err.message });
  }
});

app.post('/api/admin/bookings/:id/notes', requireAdmin, (req, res) => {
  const id = Number(req.params.id);
  const note = String(req.body.note || '').trim();
  if (!note) return res.status(400).json({ error: 'Note cannot be empty.' });
  db.prepare('INSERT INTO booking_notes (booking_id, author, note) VALUES (?, ?, ?)').run(
    id,
    req.adminSession.username,
    note
  );
  res.status(201).json({ ok: true });
});

app.get('/api/admin/bookings.csv', requireAdmin, (_req, res) => {
  const rows = db.prepare(`
    SELECT b.reference, v.name AS villa_name, b.check_in, b.check_out, b.nights,
           b.adults, b.children, b.guest_name, b.guest_email, b.guest_phone,
           b.status, b.source, b.created_at
    FROM bookings b JOIN villas v ON v.id = b.villa_id
    ORDER BY b.created_at DESC
  `).all();

  const header = 'reference,villa,check_in,check_out,nights,adults,children,guest_name,guest_email,guest_phone,status,source,created_at';
  const esc = (v) => `"${String(v ?? '').replace(/"/g, '""')}"`;
  const lines = rows.map((r) =>
    [r.reference, r.villa_name, r.check_in, r.check_out, r.nights, r.adults, r.children, r.guest_name, r.guest_email, r.guest_phone, r.status, r.source, r.created_at]
      .map(esc)
      .join(',')
  );

  res.setHeader('Content-Type', 'text/csv; charset=utf-8');
  res.setHeader('Content-Disposition', 'attachment; filename="sigiriya-bookings.csv"');
  res.send([header, ...lines].join('\n'));
});

app.post('/api/admin/blocked-dates', requireAdmin, (req, res) => {
  const { villa_id: villaId, start_date: startDate, end_date: endDate, reason } = req.body || {};
  if (!villaId || !isValidIsoDate(startDate) || !isValidIsoDate(endDate) || endDate <= startDate) {
    return res.status(400).json({ error: 'Valid villa and date range required.' });
  }
  db.prepare(
    'INSERT INTO blocked_dates (villa_id, start_date, end_date, reason, created_by) VALUES (?, ?, ?, ?, ?)'
  ).run(Number(villaId), startDate, endDate, String(reason || 'Owner block'), req.adminSession.username);
  res.status(201).json({ ok: true });
});

app.delete('/api/admin/blocked-dates/:id', requireAdmin, (req, res) => {
  db.prepare('DELETE FROM blocked_dates WHERE id = ?').run(Number(req.params.id));
  res.json({ ok: true });
});

app.patch('/api/admin/villas/:id', requireAdmin, (req, res) => {
  const id = Number(req.params.id);
  const v = db.prepare('SELECT * FROM villas WHERE id = ?').get(id);
  if (!v) return res.status(404).json({ error: 'Villa not found.' });

  const b = req.body || {};
  db.prepare(`
    UPDATE villas
    SET name = ?, subtitle = ?, description = ?, max_occupancy = ?,
        bed_configuration = ?, bathroom_details = ?, air_conditioning = ?,
        outdoor_area = ?, nightly_rate = ?, rate_note = ?, min_stay = ?,
        updated_at = datetime('now')
    WHERE id = ?
  `).run(
    b.name ?? v.name,
    b.subtitle ?? v.subtitle,
    b.description ?? v.description,
    b.max_occupancy !== undefined && b.max_occupancy !== '' ? Number(b.max_occupancy) : null,
    b.bed_configuration ?? v.bed_configuration,
    b.bathroom_details ?? v.bathroom_details,
    b.air_conditioning ?? v.air_conditioning,
    b.outdoor_area ?? v.outdoor_area,
    b.nightly_rate !== undefined && b.nightly_rate !== '' ? Number(b.nightly_rate) : null,
    b.rate_note ?? v.rate_note,
    b.min_stay ? Number(b.min_stay) : v.min_stay,
    id
  );
  res.json({ ok: true });
});

app.patch('/api/admin/services/:id', requireAdmin, (req, res) => {
  const id = Number(req.params.id);
  const s = db.prepare('SELECT * FROM services WHERE id = ?').get(id);
  if (!s) return res.status(404).json({ error: 'Service not found.' });
  const b = req.body || {};
  db.prepare(`
    UPDATE services
    SET description = ?, price = ?, is_price_confirmed = ?, is_request_only = ?, is_enabled = ?, internal_notes = ?
    WHERE id = ?
  `).run(
    b.description ?? s.description,
    b.price !== undefined && b.price !== '' ? Number(b.price) : null,
    b.is_price_confirmed !== undefined ? (b.is_price_confirmed ? 1 : 0) : s.is_price_confirmed,
    b.is_request_only !== undefined ? (b.is_request_only ? 1 : 0) : s.is_request_only,
    b.is_enabled !== undefined ? (b.is_enabled ? 1 : 0) : s.is_enabled,
    b.internal_notes ?? s.internal_notes,
    id
  );
  res.json({ ok: true });
});

app.post('/api/admin/restaurants', requireAdmin, (req, res) => {
  const b = req.body || {};
  if (!b.name) return res.status(400).json({ error: 'Restaurant name is required.' });
  db.prepare(`
    INSERT INTO restaurants (name, cuisine, distance_note, arrangement_type, description, image_url, is_enabled)
    VALUES (?, ?, ?, ?, ?, ?, 1)
  `).run(
    b.name,
    b.cuisine || 'Confirm with property',
    b.distance_note || 'Confirm with property',
    b.arrangement_type || 'Preference request',
    b.description || '',
    b.image_url || '/images/bangladeshi-prawn-curry-1920.jpg'
  );
  res.status(201).json({ ok: true });
});

app.delete('/api/admin/restaurants/:id', requireAdmin, (req, res) => {
  db.prepare('DELETE FROM restaurants WHERE id = ?').run(Number(req.params.id));
  res.json({ ok: true });
});

app.post('/api/admin/gallery', requireAdmin, (req, res) => {
  const b = req.body || {};
  if (!b.title || !b.image_url || !b.alt_text) {
    return res.status(400).json({ error: 'Title, image URL, and alt text are required.' });
  }
  db.prepare(`
    INSERT INTO gallery_images (category, title, caption, alt_text, image_url, credit_html, sort_order, is_visible)
    VALUES (?, ?, ?, ?, ?, ?, ?, 1)
  `).run(b.category || 'Property & Gardens', b.title, b.caption || '', b.alt_text, b.image_url, b.credit_html || '', Number(b.sort_order || 99));
  res.status(201).json({ ok: true });
});

app.delete('/api/admin/gallery/:id', requireAdmin, (req, res) => {
  db.prepare('DELETE FROM gallery_images WHERE id = ?').run(Number(req.params.id));
  res.json({ ok: true });
});

app.post('/api/admin/reviews', requireAdmin, (req, res) => {
  const b = req.body || {};
  if (!b.quote || !b.platform) return res.status(400).json({ error: 'Quote and platform are required.' });
  db.prepare(`
    INSERT INTO reviews (quote, attribution, platform, source_url, reviewer_name, display_order, is_enabled)
    VALUES (?, ?, ?, ?, ?, ?, 1)
  `).run(b.quote, b.attribution || 'Guest review', b.platform, b.source_url || '', b.reviewer_name || '', Number(b.display_order || 10));
  res.status(201).json({ ok: true });
});

app.patch('/api/admin/reviews/:id', requireAdmin, (req, res) => {
  const id = Number(req.params.id);
  const r = db.prepare('SELECT * FROM reviews WHERE id = ?').get(id);
  if (!r) return res.status(404).json({ error: 'Review not found.' });
  db.prepare('UPDATE reviews SET is_enabled = ? WHERE id = ?').run(req.body.is_enabled ? 1 : 0, id);
  res.json({ ok: true });
});

// ---------- Technical SEO: robots.txt & sitemap.xml ----------

app.get('/robots.txt', (req, res) => {
  const origin = `${req.protocol}://${req.get('host')}`;
  res.type('text/plain').send(
    `User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /api/\nSitemap: ${origin}/sitemap.xml\n`
  );
});

app.get('/sitemap.xml', (req, res) => {
  const origin = `${req.protocol}://${req.get('host')}`;
  const today = todayInColombo();
  const urls = [
    { path: '/', priority: '1.0', freq: 'weekly' },
    { path: '/stay/', priority: '0.9', freq: 'weekly' },
    { path: '/experiences/', priority: '0.8', freq: 'monthly' },
    { path: '/cookery/', priority: '0.8', freq: 'monthly' },
    { path: '/cabana/', priority: '0.8', freq: 'monthly' },
    { path: '/dining/', priority: '0.8', freq: 'monthly' },
    { path: '/explore-sigiriya/', priority: '0.8', freq: 'monthly' },
    { path: '/gallery/', priority: '0.7', freq: 'monthly' },
    { path: '/book/', priority: '0.9', freq: 'weekly' }
  ];
  const xml = `<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n${urls
    .map((u) => `  <url><loc>${origin}${u.path}</loc><lastmod>${today}</lastmod><changefreq>${u.freq}</changefreq><priority>${u.priority}</priority></url>`)
    .join('\n')}\n</urlset>`;
  res.type('application/xml').send(xml);
});

// ---------- Static & Clean Routes ----------

app.use(express.static(PUBLIC_DIR, { extensions: ['html'] }));

const pageRoutes = {
  '/': 'index.html',
  '/stay': 'stay/index.html',
  '/experiences': 'experiences/index.html',
  '/cookery': 'cookery/index.html',
  '/cabana': 'cabana/index.html',
  '/dining': 'dining/index.html',
  '/explore-sigiriya': 'explore-sigiriya/index.html',
  '/gallery': 'gallery/index.html',
  '/book': 'book/index.html',
  '/admin': 'admin/index.html'
};

for (const [route, file] of Object.entries(pageRoutes)) {
  app.get([route, `${route === '/' ? '' : route}/`], (_req, res) => {
    res.sendFile(path.join(PUBLIC_DIR, file));
  });
}

app.use((_req, res) => {
  res.status(404).sendFile(path.join(PUBLIC_DIR, '404.html'));
});

if (process.argv[1] && fs.realpathSync(process.argv[1]) === fs.realpathSync(fileURLToPath(import.meta.url))) {
  const port = Number(process.env.PORT || 3456);
  app.listen(port, () => {
    console.log(`Sigiriya's Heaven Villa running at http://localhost:${port}`);
  });
}
