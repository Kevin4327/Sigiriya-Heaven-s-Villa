import { DatabaseSync } from 'node:sqlite';
import crypto from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const DATA_DIR = path.join(__dirname, '..', 'data');
fs.mkdirSync(DATA_DIR, { recursive: true });

const DB_PATH = process.env.DB_PATH || path.join(DATA_DIR, 'sigiriya.db');
export const db = new DatabaseSync(DB_PATH);

db.exec('PRAGMA journal_mode = DELETE;');
db.exec('PRAGMA busy_timeout = 5000;');
db.exec('PRAGMA foreign_keys = ON;');

export function hashPassword(password, salt = crypto.randomBytes(16).toString('hex')) {
  const hash = crypto.scryptSync(password, salt, 64).toString('hex');
  return `${salt}:${hash}`;
}

export function verifyPassword(password, stored) {
  const [salt, expected] = String(stored || '').split(':');
  if (!salt || !expected) return false;
  const actual = crypto.scryptSync(password, salt, 64);
  const expectedBuf = Buffer.from(expected, 'hex');
  if (actual.length !== expectedBuf.length) return false;
  return crypto.timingSafeEqual(actual, expectedBuf);
}

export function initDatabase() {
  db.exec(`
    CREATE TABLE IF NOT EXISTS admins (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      username TEXT UNIQUE NOT NULL,
      email TEXT NOT NULL,
      password_hash TEXT NOT NULL,
      role TEXT NOT NULL DEFAULT 'owner',
      created_at TEXT NOT NULL DEFAULT (datetime('now'))
    );

    CREATE TABLE IF NOT EXISTS sessions (
      token TEXT PRIMARY KEY,
      admin_id INTEGER NOT NULL,
      csrf_token TEXT NOT NULL,
      expires_at TEXT NOT NULL,
      FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS villas (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      slug TEXT UNIQUE NOT NULL,
      name TEXT NOT NULL,
      subtitle TEXT NOT NULL DEFAULT '',
      description TEXT NOT NULL,
      max_occupancy INTEGER,
      bed_configuration TEXT NOT NULL DEFAULT 'Confirm with property',
      bathroom_details TEXT NOT NULL DEFAULT 'Confirm with property',
      air_conditioning TEXT NOT NULL DEFAULT 'Confirm with property',
      outdoor_area TEXT NOT NULL DEFAULT 'Confirm with property',
      facilities_json TEXT NOT NULL DEFAULT '[]',
      nightly_rate REAL,
      currency TEXT NOT NULL DEFAULT 'USD',
      rate_note TEXT NOT NULL DEFAULT 'Rate confirmed on enquiry',
      min_stay INTEGER NOT NULL DEFAULT 1,
      is_active INTEGER NOT NULL DEFAULT 1,
      sort_order INTEGER NOT NULL DEFAULT 0,
      updated_at TEXT NOT NULL DEFAULT (datetime('now'))
    );

    CREATE TABLE IF NOT EXISTS villa_images (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      villa_id INTEGER NOT NULL,
      image_url TEXT NOT NULL,
      alt_text TEXT NOT NULL,
      caption TEXT NOT NULL DEFAULT '',
      is_primary INTEGER NOT NULL DEFAULT 0,
      sort_order INTEGER NOT NULL DEFAULT 0,
      FOREIGN KEY (villa_id) REFERENCES villas(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS services (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      slug TEXT UNIQUE NOT NULL,
      name TEXT NOT NULL,
      category TEXT NOT NULL,
      description TEXT NOT NULL,
      price REAL,
      is_price_confirmed INTEGER NOT NULL DEFAULT 0,
      is_request_only INTEGER NOT NULL DEFAULT 1,
      is_enabled INTEGER NOT NULL DEFAULT 1,
      advance_notice TEXT NOT NULL DEFAULT 'Advance notice preferred',
      internal_notes TEXT NOT NULL DEFAULT '',
      sort_order INTEGER NOT NULL DEFAULT 0
    );

    CREATE TABLE IF NOT EXISTS restaurants (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      name TEXT NOT NULL,
      cuisine TEXT NOT NULL DEFAULT 'Confirm with property',
      distance_note TEXT NOT NULL DEFAULT 'Confirm with property',
      arrangement_type TEXT NOT NULL DEFAULT 'Preference request',
      description TEXT NOT NULL,
      image_url TEXT NOT NULL DEFAULT '',
      is_enabled INTEGER NOT NULL DEFAULT 1,
      sort_order INTEGER NOT NULL DEFAULT 0
    );

    CREATE TABLE IF NOT EXISTS bookings (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      reference TEXT UNIQUE NOT NULL,
      villa_id INTEGER NOT NULL,
      check_in TEXT NOT NULL,
      check_out TEXT NOT NULL,
      nights INTEGER NOT NULL,
      adults INTEGER NOT NULL,
      children INTEGER NOT NULL DEFAULT 0,
      child_ages TEXT NOT NULL DEFAULT '',
      guest_name TEXT NOT NULL,
      guest_email TEXT NOT NULL,
      guest_phone TEXT NOT NULL,
      guest_country TEXT NOT NULL DEFAULT '',
      estimated_arrival TEXT NOT NULL DEFAULT '',
      special_requests TEXT NOT NULL DEFAULT '',
      dietary_requirements TEXT NOT NULL DEFAULT '',
      status TEXT NOT NULL DEFAULT 'New Request',
      source TEXT NOT NULL DEFAULT 'website',
      total_known_amount REAL,
      has_unpriced_requests INTEGER NOT NULL DEFAULT 1,
      created_at TEXT NOT NULL DEFAULT (datetime('now')),
      updated_at TEXT NOT NULL DEFAULT (datetime('now')),
      FOREIGN KEY (villa_id) REFERENCES villas(id)
    );

    CREATE TABLE IF NOT EXISTS booking_services (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      booking_id INTEGER NOT NULL,
      service_id INTEGER,
      service_name TEXT NOT NULL,
      preferred_date TEXT NOT NULL DEFAULT '',
      participants INTEGER,
      restaurant_id INTEGER,
      notes TEXT NOT NULL DEFAULT '',
      quoted_price REAL,
      FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
      FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL,
      FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE SET NULL
    );

    CREATE TABLE IF NOT EXISTS blocked_dates (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      villa_id INTEGER NOT NULL,
      start_date TEXT NOT NULL,
      end_date TEXT NOT NULL,
      reason TEXT NOT NULL DEFAULT 'Owner block',
      created_by TEXT NOT NULL DEFAULT 'admin',
      created_at TEXT NOT NULL DEFAULT (datetime('now')),
      FOREIGN KEY (villa_id) REFERENCES villas(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS booking_notes (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      booking_id INTEGER NOT NULL,
      author TEXT NOT NULL DEFAULT 'admin',
      note TEXT NOT NULL,
      created_at TEXT NOT NULL DEFAULT (datetime('now')),
      FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS gallery_images (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      category TEXT NOT NULL,
      title TEXT NOT NULL,
      caption TEXT NOT NULL DEFAULT '',
      alt_text TEXT NOT NULL,
      image_url TEXT NOT NULL,
      credit_html TEXT NOT NULL DEFAULT '',
      sort_order INTEGER NOT NULL DEFAULT 0,
      is_visible INTEGER NOT NULL DEFAULT 1
    );

    CREATE TABLE IF NOT EXISTS attractions (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      slug TEXT UNIQUE NOT NULL,
      name TEXT NOT NULL,
      category TEXT NOT NULL,
      summary TEXT NOT NULL,
      visitor_notes TEXT NOT NULL,
      map_url TEXT NOT NULL,
      distance_note TEXT NOT NULL DEFAULT 'Confirm route with property',
      image_url TEXT NOT NULL DEFAULT '',
      sort_order INTEGER NOT NULL DEFAULT 0
    );

    CREATE TABLE IF NOT EXISTS reviews (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      quote TEXT NOT NULL,
      attribution TEXT NOT NULL,
      platform TEXT NOT NULL,
      source_url TEXT NOT NULL,
      reviewer_name TEXT NOT NULL DEFAULT '',
      display_order INTEGER NOT NULL DEFAULT 0,
      is_enabled INTEGER NOT NULL DEFAULT 1
    );

    CREATE TABLE IF NOT EXISTS site_settings (
      key TEXT PRIMARY KEY,
      value TEXT NOT NULL
    );

    CREATE TABLE IF NOT EXISTS email_log (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      booking_id INTEGER,
      recipient_email TEXT NOT NULL,
      recipient_type TEXT NOT NULL,
      subject TEXT NOT NULL,
      body_text TEXT NOT NULL,
      status TEXT NOT NULL DEFAULT 'logged',
      created_at TEXT NOT NULL DEFAULT (datetime('now')),
      FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL
    );
  `);

  seedInitialData();
}

function seedInitialData() {
  const adminCount = db.prepare('SELECT COUNT(*) AS c FROM admins').get().c;
  if (adminCount === 0) {
    db.prepare(
      'INSERT INTO admins (username, email, password_hash, role) VALUES (?, ?, ?, ?)'
    ).run(
      'admin',
      'reservations@sigiriyasheavenvilla.lk',
      hashPassword(process.env.ADMIN_INITIAL_PASSWORD || 'SigiriyaAdmin2026!'),
      'owner'
    );
  }

  const villaCount = db.prepare('SELECT COUNT(*) AS c FROM villas').get().c;
  if (villaCount === 0) {
    const insertVilla = db.prepare(`
      INSERT INTO villas (slug, name, subtitle, description, max_occupancy, bed_configuration, bathroom_details, air_conditioning, outdoor_area, facilities_json, nightly_rate, rate_note, min_stay, sort_order)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    `);

    const v1 = insertVilla.run(
      'villa-01',
      'Villa 01',
      'Private garden-view villa with air conditioning & veranda',
      'One of two private villas at Sigiriya’s Heaven Villa in Kalapuraya, approx. 1.2 km from Sigiriya Rock Fortress. Air-conditioned and soundproofed with an extra-long double bed, private hot-shower bathroom, and shaded veranda.',
      2,
      'Extra-long double bed',
      'Private en-suite bathroom with hot shower, bidet & free toiletries',
      'Air conditioning & soundproofing',
      'Private veranda / terrace with garden view',
      JSON.stringify(['Air conditioning', 'Free WiFi', 'Private bathroom with hot shower', 'Veranda with garden view', 'Refrigerator & electric kettle', 'Work desk & seating area', 'Free private parking']),
      null,
      'Nightly rate confirmed upon enquiry',
      1,
      1
    );

    const v2 = insertVilla.run(
      'villa-02',
      'Villa 02',
      'Private garden-view villa with air conditioning & veranda',
      'Our second standalone villa at Sigiriya’s Heaven Villa, offered separately from Villa 01. Features air conditioning, soundproofing, extra-long double bed, free WiFi, and a quiet garden-view veranda.',
      2,
      'Extra-long double bed',
      'Private en-suite bathroom with hot shower, bidet & free toiletries',
      'Air conditioning & soundproofing',
      'Private veranda / terrace with garden view',
      JSON.stringify(['Air conditioning', 'Free WiFi', 'Private bathroom with hot shower', 'Veranda with garden view', 'Refrigerator & electric kettle', 'Work desk & seating area', 'Free private parking']),
      null,
      'Nightly rate confirmed upon enquiry',
      1,
      2
    );

    const insertImg = db.prepare(
      'INSERT INTO villa_images (villa_id, image_url, alt_text, caption, is_primary, sort_order) VALUES (?, ?, ?, ?, ?, ?)'
    );
    insertImg.run(
      v1.lastInsertRowid,
      '/images/property/villa-01-bedroom.jpg',
      'Private double bedroom in Villa 01 with yellow bed runner and natural daylight',
      'Villa 01 bedroom at Sigiriya’s Heaven Villa',
      1,
      1
    );
    insertImg.run(
      v1.lastInsertRowid,
      '/images/property/villa-bathroom.jpg',
      'Private en-suite bathroom in Villa 01',
      'En-suite bathroom',
      0,
      2
    );
    insertImg.run(
      v2.lastInsertRowid,
      '/images/property/villa-02-bedroom.jpg',
      'Private double bedroom in Villa 02 with red bed runner, mosquito net, and air conditioning',
      'Villa 02 bedroom at Sigiriya’s Heaven Villa',
      1,
      1
    );
    insertImg.run(
      v2.lastInsertRowid,
      '/images/property/villas-exterior-sunlit.jpg',
      'Veranda seating outside the two private villas',
      'Private veranda seating',
      0,
      2
    );
  }

  const serviceCount = db.prepare('SELECT COUNT(*) AS c FROM services').get().c;
  if (serviceCount === 0) {
    const insertService = db.prepare(`
      INSERT INTO services (slug, name, category, description, price, is_price_confirmed, is_request_only, is_enabled, advance_notice, sort_order)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    `);
    insertService.run(
      'cookery-demonstration',
      'Sri Lankan Cookery Demonstration',
      'experience',
      'Hosted at the property. Experience traditional Sri Lankan food preparation, local ingredients, and cooking traditions. Availability, group size, and pricing are confirmed by the property.',
      null, 0, 1, 1, 'Request in advance during booking', 1
    );
    insertService.run(
      'safari-arrangement',
      'Safari Arrangement',
      'experience',
      'The property team can coordinate safari transport and local operator arrangements in the region, subject to availability and confirmation.',
      null, 0, 1, 1, 'Advance request recommended', 2
    );
    insertService.run(
      'breakfast',
      'Breakfast at the Property',
      'dining',
      'Prepared by arrangement. Guests are encouraged to share dietary requirements and preferred breakfast timings in advance.',
      null, 0, 1, 1, 'By prior arrangement', 3
    );
    insertService.run(
      'lunch',
      'Lunch at the Property',
      'dining',
      'Available on request when communicated in advance so ingredients can be prepared fresh.',
      null, 0, 1, 1, 'Advance notice required', 4
    );
    insertService.run(
      'dinner',
      'Dinner at the Property',
      'dining',
      'Traditional Sri Lankan dinner arranged on request. Menu and pricing are confirmed directly by the property.',
      null, 0, 1, 1, 'Advance notice required', 5
    );
  }

  const restaurantCount = db.prepare('SELECT COUNT(*) AS c FROM restaurants').get().c;
  if (restaurantCount === 0) {
    db.prepare(`
      INSERT INTO restaurants (name, cuisine, distance_note, arrangement_type, description, image_url, is_enabled, sort_order)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    `).run(
      'Sigiriya’s Heaven Villa Restaurant & Cabana',
      'Sri Lankan, Asian, Indian & Chinese',
      'On-site at the property',
      'Breakfast, lunch, dinner & high tea by arrangement',
      'Family-friendly on-site restaurant and outdoor cabana dining serving local Sri Lankan, Asian, Indian, and Chinese cuisines, prepared fresh to order.',
      '/images/property/dining-sri-lankan-curry.jpg',
      1,
      1
    );
  }

  const galleryCount = db.prepare('SELECT COUNT(*) AS c FROM gallery_images').get().c;
  if (galleryCount === 0) {
    const insG = db.prepare(`
      INSERT INTO gallery_images (category, title, caption, alt_text, image_url, credit_html, sort_order, is_visible)
      VALUES (?, ?, ?, ?, ?, ?, ?, 1)
    `);
    insG.run('Property & Gardens', 'Two Private Villas Exterior', 'Sunlit garden view of both private villas and verandas', 'Exterior of the two private villas with shaded verandas', '/images/property/villas-exterior-sunlit.jpg', '', 1);
    insG.run('Property & Gardens', 'Property Entrance', 'Sigiri Heaven Villa entrance gate in Kalapuraya', 'Entrance sign at Sigiri Heaven Villa', '/images/property/property-entrance-sign.jpg', '', 2);
    insG.run('Villa 01', 'Villa 01 Bedroom', 'Double bed with warm curtains and bedside lamps', 'Villa 01 bedroom interior', '/images/property/villa-01-bedroom.jpg', '', 3);
    insG.run('Villa 01', 'Villa 01 Dining & Doorway', 'Private entrance and seating in Villa 01', 'Villa 01 bedroom doorway', '/images/property/villa-01-bedroom-2.jpg', '', 4);
    insG.run('Villa 02', 'Villa 02 Bedroom', 'Air-conditioned bedroom with mosquito net and daylight window', 'Villa 02 bedroom interior', '/images/property/villa-02-bedroom.jpg', '', 5);
    insG.run('Villa 02', 'Villa 02 Veranda Table', 'Private outdoor veranda table outside the villa', 'Shaded veranda table', '/images/property/villa-veranda-table.jpg', '', 6);
    insG.run('Villa 01', 'En-suite Bathroom', 'Tiled private bathroom with modern fittings', 'Private tiled bathroom', '/images/property/villa-bathroom.jpg', '', 7);
    insG.run('Outdoor Cabana', 'Thatched Outdoor Cabana', 'Shaded A-frame garden cabana for staying guests', 'Thatched roof outdoor cabana in the garden', '/images/property/cabana-pavilion.jpg', '', 8);
    insG.run('Outdoor Cabana', 'Cabana at Dusk', 'Evening lights in the outdoor garden cabana', 'Outdoor cabana lit with warm lights at dusk', '/images/property/cabana-evening.jpg', '', 9);
    insG.run('Outdoor Cabana', 'Dining in the Cabana', 'Guests relaxing and dining inside the thatched cabana', 'Guest seated at table inside the thatched cabana', '/images/property/cabana-dining.jpg', '', 10);
    insG.run('Cookery Demonstrations', 'Traditional Spice Grinding', 'Grinding fresh Sri Lankan spices on a traditional stone', 'Guest grinding spices on a traditional stone during cookery demonstration', '/images/property/cookery-spice-stone.jpg', '', 11);
    insG.run('Cookery Demonstrations', 'Sri Lankan Cookery Experience', 'Hands-on preparation at the property kitchen', 'Traditional Sri Lankan cookery demonstration', '/images/property/cookery-demonstration.jpg', '', 12);
    insG.run('Food & Dining', 'Sri Lankan Breakfast Spread', 'Fresh fruit, roti, eggs, and tea served on the veranda', 'Breakfast spread with fruit, tea, and local dishes', '/images/property/dining-breakfast-spread.jpg', '', 13);
    insG.run('Food & Dining', 'Traditional Rice & Curry', 'Home-cooked Sri Lankan curry dishes served on site', 'Sri Lankan rice and curry meal', '/images/property/dining-sri-lankan-curry.jpg', '', 14);
    insG.run('Sigiriya & Surroundings', 'Sigiriya Rock Fortress', 'View of Sigiriya Rock rising above the surrounding forest', 'Sigiriya Rock Fortress under blue sky', '/images/property/sigiriya-rock-fortress.jpg', '', 15);
    insG.run('Sigiriya & Surroundings', 'Sigiriya Water Gardens', 'Pathway through the royal gardens toward Sigiriya Rock', 'Pathway leading toward Sigiriya Rock Fortress', '/images/property/sigiriya-water-gardens.jpg', '', 16);
    insG.run('Property & Gardens', 'Villas & Front Lawn', 'Sunlit garden lawn in front of both private villas', 'Sunlit front lawn and exterior of both villas', '/images/property/villas-sunlit-lawn.jpg', '', 17);
    insG.run('Property & Gardens', 'Garden Veranda & Plants', 'Potted plants and wooden seating along the villa veranda', 'Villa veranda with potted plants and wooden chairs', '/images/property/villa-veranda-plants.jpg', '', 18);
    insG.run('Property & Gardens', 'Garden Gate View', 'View from the shaded veranda toward the garden entrance', 'Garden gate and driveway seen from villa veranda', '/images/property/property-garden-gate.jpg', '', 19);
    insG.run('Property & Gardens', 'Host Nisha & Guests', 'Warm hospitality on the villa veranda in Kalapuraya', 'Hosts and guests smiling on the villa veranda', '/images/property/hosts-and-guests-veranda.jpg', '', 20);
    insG.run('Villa 01', 'Villa Bedroom (Blue Runner)', 'Daylight bedroom with full-length curtains and double bed', 'Air-conditioned bedroom with blue bed runner and curtains', '/images/property/villa-bedroom-blue-runner.jpg', '', 21);
    insG.run('Outdoor Cabana', 'Cabana & Garden Grounds', 'Wide view of the thatched outdoor cabana beside the villa garden', 'Wide garden view of the thatched outdoor cabana', '/images/property/cabana-garden-wide.jpg', '', 22);
    insG.run('Outdoor Cabana', 'Breakfast in the Cabana', 'Fresh watermelon and breakfast served inside the shaded cabana', 'Guests enjoying fruit and breakfast inside the outdoor cabana', '/images/property/cabana-breakfast-guests.jpg', '', 23);
    insG.run('Food & Dining', 'String Hoppers & Dhal Breakfast', 'Traditional Sri Lankan breakfast spread with string hoppers and dhal', 'Sri Lankan breakfast with string hoppers, dhal curry, and roti', '/images/property/dining-string-hoppers-spread.jpg', '', 24);
    insG.run('Food & Dining', 'Clay-Pot Evening Feast', 'Traditional Sri Lankan dishes served in clay pots', 'Evening Sri Lankan meal served in traditional clay pots', '/images/property/dining-clay-pot-feast.jpg', '', 25);
    insG.run('Cookery Demonstrations', 'Clay Hearth Cookery Session', 'Guests gathered around the traditional wood-fired hearth', 'Guests watching a traditional Sri Lankan cookery demonstration', '/images/property/cookery-hearth-guests.jpg', '', 26);
    insG.run('Sigiriya & Surroundings', 'Mapagala Fortress Viewpoint', 'Scenic rock viewpoint overlooking the Sigiriya forest landscape', 'View of Sigiriya Rock Fortress across the forest canopy from Mapagala viewpoint', '/images/property/mapagala-fortress.jpg', '', 27);
    insG.run('Sigiriya & Surroundings', 'Kayam Wewa Lake View', 'Pidurangala and Sigiriya Rock Fortress seen across Kayam Wewa', 'Calm blue waters of Kayam Wewa with Pidurangala and Sigiriya Rock in the distance', '/images/property/kayam-wewa.jpg', '', 28);
    insG.run('Sigiriya & Surroundings', 'Pidurangala Rock', 'Aerial view of Pidurangala Rock with Sigiriya Rock Fortress in the distance', 'Aerial view of Pidurangala Rock rising above the green forest with Sigiriya Rock behind it', '/images/property/pidurangala-rock.jpg', '', 29);
    insG.run('Safari & Experiences', 'Wildlife Safari Arrangement', 'Jeep safari viewing wild elephants in the Cultural Triangle near Sigiriya', 'Guests in a safari jeep photographing a wild elephant by a lake in Sri Lanka', '/images/property/safari-elephant-jeep.jpg', '', 30);
  }

  const attractionCount = db.prepare('SELECT COUNT(*) AS c FROM attractions').get().c;
  if (attractionCount === 0) {
    const insA = db.prepare(`
      INSERT INTO attractions (slug, name, category, summary, visitor_notes, map_url, distance_note, image_url, sort_order)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    `);
    insA.run(
      'sigiriya-rock-fortress',
      'Sigiriya Rock Fortress',
      'Heritage Landmark',
      'The 5th-century citadel and palace complex rising above the surrounding forest, known for its water gardens, frescoes, Lion’s Paws terrace, and panoramic summit.',
      'Begin early in the morning to avoid midday heat and allow ample time for the gardens and climb.',
      'https://www.google.com/maps/search/?api=1&query=Sigiriya+Rock+Fortress+Sri+Lanka',
      'Approx. 1.2 km (0.7 miles) from the property',
      '/images/property/sigiriya-rock-fortress.jpg',
      1
    );
    insA.run(
      'pidurangala-rock',
      'Pidurangala Rock',
      'Viewpoint & Temple',
      'The neighbouring rock formation north of Sigiriya, visited at sunrise and sunset for its direct view facing Sigiriya Rock Fortress.',
      'Passes through an active Buddhist temple; modest attire, sturdy footwear for the rugged upper boulders, and respectful conduct are required.',
      'https://www.google.com/maps/search/?api=1&query=Pidurangala+Rock+Sigiriya+Sri+Lanka',
      'Walking route & exact distance to be confirmed with host',
      '/images/property/pidurangala-rock.jpg',
      2
    );
    insA.run(
      'mapagala-fortress',
      'Mapagala Fortress',
      'Archaeological Site & Sunset',
      'Ancient cyclopean stone walls set in a quieter part of the Sigiriya landscape, valued by travellers looking for a calm sunset viewpoint away from the busiest paths.',
      'Confirm current access and sunset conditions with the property team before setting out.',
      'https://www.google.com/maps/search/?api=1&query=Mapagala+Fortress+Sigiriya+Sri+Lanka',
      'Local access route confirmed on arrival',
      '/images/property/mapagala-fortress.jpg',
      3
    );
    insA.run(
      'kayam-wewa-lakes',
      'Kayam Wewa & Nearby Lakes',
      'Lakes & Village Landscape',
      'Quiet irrigation tanks and waterholes around Sigiriya where village life, birdlife, and reflections of the surrounding forest create a peaceful setting for photography.',
      'Observe any wildlife from a safe, respectful distance. Local spelling and pin can be confirmed with the host.',
      'https://www.google.com/maps/search/?api=1&query=Sigiriya+Wewa+Sri+Lanka',
      'Local directions provided by the villa',
      '/images/property/kayam-wewa.jpg',
      4
    );
  }

  const reviewCount = db.prepare('SELECT COUNT(*) AS c FROM reviews').get().c;
  if (reviewCount === 0) {
    const insR = db.prepare(`
      INSERT INTO reviews (quote, attribution, platform, source_url, reviewer_name, display_order, is_enabled)
      VALUES (?, ?, ?, ?, ?, ?, 1)
    `);
    insR.run('“The sweetest and kindest woman!”', 'Guest review mentioning host Nisha', 'Booking.com', 'https://www.booking.com/hotel/lk/sigiri-heaven-villa.html', '', 1);
    insR.run('“The food on site is absolutely delicious!”', 'Guest review', 'Booking.com', 'https://www.booking.com/hotel/lk/sigiri-heaven-villa.html', '', 2);
    insR.run('“A lovely little guesthouse in a peaceful area”', 'Guest review', 'Booking.com', 'https://www.booking.com/hotel/lk/sigiri-heaven-villa.html', '', 3);
  }

  const settingCount = db.prepare('SELECT COUNT(*) AS c FROM site_settings').get().c;
  if (settingCount === 0) {
    const insS = db.prepare('INSERT INTO site_settings (key, value) VALUES (?, ?)');
    const defaults = {
      property_name: 'Sigiriya’s Heaven Villa',
      address: '106/A Kalapuraya, Sigiriya, Sri Lanka',
      phone: '+94 76 916 7308',
      email: 'reservations@sigiriyasheavenvilla.lk',
      maps_url: 'https://www.google.com/maps/place/Sigiriya%E2%80%99s+Heaven+Villa/',
      booking_url: 'https://www.booking.com/hotel/lk/sigiri-heaven-villa.html',
      google_rating: '4.9',
      google_review_count: '30',
      google_rating_checked: '2026-12',
      booking_mode: 'request',
      check_in_time: 'From 12:00 PM',
      check_out_time: '6:00 AM – 11:00 AM',
      timezone: 'Asia/Colombo',
      cabana_note: 'Available to staying guests to sit, unwind, and enjoy the outdoor setting. Reservation and dining service details confirmed by the host.'
    };
    for (const [k, v] of Object.entries(defaults)) {
      insS.run(k, v);
    }
  }
}
