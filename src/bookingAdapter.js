import crypto from 'node:crypto';
import { db } from './db.js';

const ACTIVE_OCCUPYING_STATUSES = new Set(['Confirmed', 'Pending Confirmation']);

export function calculateNights(checkIn, checkOut) {
  const start = new Date(`${checkIn}T00:00:00Z`);
  const end = new Date(`${checkOut}T00:00:00Z`);
  if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime())) return 0;
  return Math.round((end.getTime() - start.getTime()) / 86400000);
}

export function isValidIsoDate(value) {
  return /^\d{4}-\d{2}-\d{2}$/.test(String(value || ''));
}

export function todayInColombo() {
  const now = new Date();
  const colombo = new Date(now.getTime() + 330 * 60000);
  return colombo.toISOString().slice(0, 10);
}

/**
 * Checks villa availability in local SQLite for [checkIn, checkOut).
 * Uses standard half-open interval overlap: existing.start < requestedEnd AND existing.end > requestedStart.
 */
export function checkLocalVillaAvailability(villaId, checkIn, checkOut, excludeBookingId = null) {
  const overlapBooking = db.prepare(`
    SELECT id, reference, status, check_in, check_out
    FROM bookings
    WHERE villa_id = ?
      AND status IN ('Confirmed', 'Pending Confirmation')
      AND (? IS NULL OR id != ?)
      AND check_in < ?
      AND check_out > ?
    LIMIT 1
  `).get(villaId, excludeBookingId, excludeBookingId, checkOut, checkIn);

  if (overlapBooking) {
    return {
      available: false,
      reason: `Unavailable for the selected dates (${overlapBooking.status.toLowerCase()}).`
    };
  }

  const overlapBlock = db.prepare(`
    SELECT id, reason, start_date, end_date
    FROM blocked_dates
    WHERE villa_id = ?
      AND start_date < ?
      AND end_date > ?
    LIMIT 1
  `).get(villaId, checkOut, checkIn);

  if (overlapBlock) {
    return {
      available: false,
      reason: 'Unavailable for part of the selected date range.'
    };
  }

  return { available: true, reason: null };
}

/**
 * Remote sync adapter for the dedicated Nexa Booking engine (nexa-booking v1 API).
 * Enabled when NEXA_BOOKING_BASE_URL and NEXA_BOOKING_PROPERTY_SLUG are configured.
 */
export async function checkRemoteNexaAvailability(checkIn, checkOut, adults = 1) {
  const baseUrl = process.env.NEXA_BOOKING_BASE_URL || 'https://booking.madebynexa.com';
  const slug = process.env.NEXA_BOOKING_PROPERTY_SLUG || 'sigiriyas-heaven-villa';
  if (!baseUrl || !slug) return null;

  const url = new URL(`/api/v1/properties/${encodeURIComponent(slug)}/availability`, baseUrl);
  url.searchParams.set('check_in', checkIn);
  url.searchParams.set('check_out', checkOut);
  url.searchParams.set('adults', String(adults));

  const headers = { Accept: 'application/json' };
  if (process.env.NEXA_BOOKING_API_KEY) {
    headers['X-API-Key'] = process.env.NEXA_BOOKING_API_KEY;
  }

  const res = await fetch(url, { headers, signal: AbortSignal.timeout(4000) });
  if (!res.ok) {
    throw new Error(`Nexa Booking availability error: ${res.status}`);
  }
  return res.json();
}

export async function forwardBookingToNexa(bookingRecord) {
  if (process.env.NEXA_BOOKING_DISABLED === '1') return { synced: false, mode: 'local' };
  const baseUrl = process.env.NEXA_BOOKING_BASE_URL || 'https://booking.madebynexa.com';
  const slug = process.env.NEXA_BOOKING_PROPERTY_SLUG || 'sigiriyas-heaven-villa';
  const apiKey = process.env.NEXA_BOOKING_API_KEY || 'shv_nexa_live_2026';
  if (!baseUrl || !slug || !apiKey) return { synced: false, mode: 'local' };

  // Resolve suite_type_id from the dedicated Nexa Booking engine by villa slug
  const avail = await checkRemoteNexaAvailability(
    bookingRecord.check_in,
    bookingRecord.check_out,
    bookingRecord.adults
  );
  const suite = (avail?.suites || []).find((s) => s.slug === bookingRecord.villa_slug) || avail?.suites?.[0];
  if (!suite) {
    throw new Error(`Matching suite "${bookingRecord.villa_slug}" not found in Nexa Booking engine.`);
  }

  const serviceSummary = (bookingRecord.services || [])
    .map((s) => {
      const parts = [s.service_name];
      if (s.preferred_date) parts.push(`date: ${s.preferred_date}`);
      if (s.participants) parts.push(`guests: ${s.participants}`);
      if (s.notes) parts.push(s.notes);
      return parts.join(' · ');
    })
    .join('\n');

  const combinedRequests = [
    bookingRecord.special_requests ? `Guest notes: ${bookingRecord.special_requests}` : '',
    bookingRecord.dietary_requirements ? `Dietary: ${bookingRecord.dietary_requirements}` : '',
    bookingRecord.estimated_arrival ? `Estimated arrival: ${bookingRecord.estimated_arrival}` : '',
    serviceSummary ? `Requested experiences & meals:\n${serviceSummary}` : ''
  ]
    .filter(Boolean)
    .join('\n\n');

  const payload = {
    suite_type_id: suite.id,
    check_in: bookingRecord.check_in,
    check_out: bookingRecord.check_out,
    adults: bookingRecord.adults,
    children: bookingRecord.children || 0,
    guest: {
      full_name: bookingRecord.guest_name,
      email: bookingRecord.guest_email,
      phone: bookingRecord.guest_phone,
      country: bookingRecord.guest_country || null
    },
    special_requests: combinedRequests || null
  };

  const url = new URL(`/api/v1/properties/${encodeURIComponent(slug)}/bookings`, baseUrl);
  const res = await fetch(url, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      'X-API-Key': apiKey
    },
    body: JSON.stringify(payload),
    signal: AbortSignal.timeout(7000)
  });

  if (!res.ok) {
    const errText = await res.text().catch(() => '');
    throw new Error(`Nexa Booking sync failed (${res.status}): ${errText}`);
  }
  const data = await res.json();
  return {
    synced: true,
    mode: 'nexa-booking',
    nexaReference: data?.booking?.reference || null,
    remote: data
  };
}

function generateBookingReference() {
  const datePart = todayInColombo().replace(/-/g, '').slice(2);
  const rand = crypto.randomBytes(2).toString('hex').toUpperCase();
  return `SHV-${datePart}-${rand}`;
}

export function getSettingsMap() {
  const rows = db.prepare('SELECT key, value FROM site_settings').all();
  return Object.fromEntries(rows.map((r) => [r.key, r.value]));
}

export function queueEmailNotification(bookingId, recipientEmail, recipientType, subject, bodyText) {
  db.prepare(`
    INSERT INTO email_log (booking_id, recipient_email, recipient_type, subject, body_text, status)
    VALUES (?, ?, ?, ?, ?, ?)
  `).run(bookingId, recipientEmail, recipientType, subject, bodyText, 'logged');
}

/**
 * Atomically validates and creates a booking inside a SQLite IMMEDIATE transaction
 * to prevent concurrent double-bookings.
 */
export function createBookingTransactional(input) {
  const {
    villaId,
    checkIn,
    checkOut,
    adults,
    children = 0,
    childAges = '',
    guestName,
    guestEmail,
    guestPhone,
    guestCountry = '',
    estimatedArrival = '',
    specialRequests = '',
    dietaryRequirements = '',
    services = [],
    source = 'website',
    initialStatus = 'New Request'
  } = input;

  const nights = calculateNights(checkIn, checkOut);
  if (nights <= 0) {
    throw Object.assign(new Error('Check-out date must be after check-in date.'), { statusCode: 400 });
  }

  const today = todayInColombo();
  if (checkIn < today && source === 'website') {
    throw Object.assign(new Error('Check-in date cannot be in the past.'), { statusCode: 400 });
  }

  db.exec('BEGIN IMMEDIATE;');
  try {
    const villa = db.prepare('SELECT * FROM villas WHERE id = ? AND is_active = 1').get(villaId);
    if (!villa) {
      throw Object.assign(new Error('Selected villa was not found.'), { statusCode: 404 });
    }

    if (nights < (villa.min_stay || 1)) {
      throw Object.assign(
        new Error(`${villa.name} requires a minimum stay of ${villa.min_stay} night(s).`),
        { statusCode: 400 }
      );
    }

    const totalGuests = Number(adults) + Number(children);
    if (villa.max_occupancy !== null && totalGuests > villa.max_occupancy) {
      throw Object.assign(
        new Error(`${villa.name} supports a maximum of ${villa.max_occupancy} guest(s).`),
        { statusCode: 400 }
      );
    }

    const availability = checkLocalVillaAvailability(villa.id, checkIn, checkOut);
    if (!availability.available) {
      throw Object.assign(new Error(availability.reason), { statusCode: 409 });
    }

    let knownTotal = villa.nightly_rate !== null ? Number(villa.nightly_rate) * nights : null;
    let hasUnpricedRequests = villa.nightly_rate === null ? 1 : 0;

    const serviceRowsToInsert = [];
    for (const item of services) {
      if (!item || !item.serviceId) continue;
      const svc = db.prepare('SELECT * FROM services WHERE id = ? AND is_enabled = 1').get(item.serviceId);
      if (!svc) continue;
      if (svc.is_price_confirmed && svc.price !== null) {
        knownTotal = (knownTotal ?? 0) + Number(svc.price);
      } else {
        hasUnpricedRequests = 1;
      }
      serviceRowsToInsert.push({
        serviceId: svc.id,
        serviceName: svc.name,
        preferredDate: String(item.preferredDate || '').slice(0, 20),
        participants: item.participants ? Number(item.participants) : null,
        restaurantId: item.restaurantId ? Number(item.restaurantId) : null,
        notes: String(item.notes || '').slice(0, 500),
        quotedPrice: svc.is_price_confirmed && svc.price !== null ? Number(svc.price) : null
      });
    }

    if (input.restaurantId) {
      const rest = db.prepare('SELECT * FROM restaurants WHERE id = ? AND is_enabled = 1').get(input.restaurantId);
      if (rest) {
        hasUnpricedRequests = 1;
        serviceRowsToInsert.push({
          serviceId: null,
          serviceName: `Restaurant Preference: ${rest.name}`,
          preferredDate: '',
          participants: totalGuests,
          restaurantId: rest.id,
          notes: String(input.restaurantNotes || '').slice(0, 500),
          quotedPrice: null
        });
      }
    }

    const reference = generateBookingReference();
    const result = db.prepare(`
      INSERT INTO bookings (
        reference, villa_id, check_in, check_out, nights,
        adults, children, child_ages,
        guest_name, guest_email, guest_phone, guest_country, estimated_arrival,
        special_requests, dietary_requirements,
        status, source, total_known_amount, has_unpriced_requests
      ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    `).run(
      reference,
      villa.id,
      checkIn,
      checkOut,
      nights,
      Number(adults),
      Number(children),
      String(childAges || '').slice(0, 60),
      guestName.trim(),
      guestEmail.trim(),
      guestPhone.trim(),
      String(guestCountry || '').trim().slice(0, 80),
      String(estimatedArrival || '').trim().slice(0, 40),
      String(specialRequests || '').trim().slice(0, 1000),
      String(dietaryRequirements || '').trim().slice(0, 500),
      initialStatus,
      source,
      knownTotal,
      hasUnpricedRequests
    );

    const bookingId = Number(result.lastInsertRowid);
    const insSvc = db.prepare(`
      INSERT INTO booking_services (booking_id, service_id, service_name, preferred_date, participants, restaurant_id, notes, quoted_price)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    `);
    for (const row of serviceRowsToInsert) {
      insSvc.run(
        bookingId,
        row.serviceId,
        row.serviceName,
        row.preferredDate,
        row.participants,
        row.restaurantId,
        row.notes,
        row.quotedPrice
      );
    }

    const settings = getSettingsMap();
    const guestSubject = `Booking Request Received (${reference}) — ${settings.property_name}`;
    const guestBody = [
      `Dear ${guestName.trim()},`,
      '',
      `Thank you for your booking request at ${settings.property_name}.`,
      `Status: ${initialStatus} (This is a request; our team will review availability and requested services and send confirmation.)`,
      '',
      `Reference: ${reference}`,
      `Villa: ${villa.name}`,
      `Check-in: ${checkIn}`,
      `Check-out: ${checkOut} (${nights} night(s))`,
      `Guests: ${adults} adult(s), ${children} child(ren)`,
      '',
      `Property address: ${settings.address}`,
      `Phone: ${settings.phone}`
    ].join('\n');

    queueEmailNotification(bookingId, guestEmail.trim(), 'guest', guestSubject, guestBody);
    queueEmailNotification(
      bookingId,
      settings.email || 'reservations@sigiriyasheavenvilla.lk',
      'admin',
      `New Booking Request ${reference} — ${villa.name} (${checkIn} to ${checkOut})`,
      `Guest: ${guestName.trim()} (${guestEmail.trim()}, ${guestPhone.trim()})\nVilla: ${villa.name}\nDates: ${checkIn} to ${checkOut}\nServices requested: ${serviceRowsToInsert.map((s) => s.serviceName).join(', ') || 'None'}`
    );

    db.exec('COMMIT;');

    const created = db.prepare(`
      SELECT b.*, v.name AS villa_name, v.slug AS villa_slug
      FROM bookings b
      JOIN villas v ON v.id = b.villa_id
      WHERE b.id = ?
    `).get(bookingId);
    created.services = db.prepare('SELECT * FROM booking_services WHERE booking_id = ?').all(bookingId);
    return created;
  } catch (err) {
    db.exec('ROLLBACK;');
    throw err;
  }
}

export function isOccupyingStatus(status) {
  return ACTIVE_OCCUPYING_STATUSES.has(status);
}
