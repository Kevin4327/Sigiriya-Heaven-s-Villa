import test from 'node:test';
import assert from 'node:assert/strict';
import os from 'node:os';
import path from 'node:path';
import fs from 'node:fs';

const tmpDb = path.join(os.tmpdir(), `shv-test-${Date.now()}.db`);
process.env.DB_PATH = tmpDb;

const { app } = await import('../server.js');

const server = app.listen(0);
const { port } = server.address();
const baseUrl = `http://127.0.0.1:${port}`;

test.after(() => {
  server.close();
  try { fs.unlinkSync(tmpDb); } catch {}
});

test('all seven public routes, sitemap.xml, and robots.txt respond 200', async () => {
  const routes = ['/', '/stay/', '/experiences/', '/cabana/', '/dining/', '/explore-sigiriya/', '/gallery/', '/book/', '/sitemap.xml', '/robots.txt'];
  for (const r of routes) {
    const res = await fetch(`${baseUrl}${r}`);
    assert.equal(res.status, 200, `Expected 200 for ${r}`);
  }
});

test('booking lifecycle: submit request, confirm in admin, prevent double booking on same villa', async () => {
  const boot = await (await fetch(`${baseUrl}/api/public/bootstrap`)).json();
  assert.equal(boot.villas.length, 2);

  const v1 = boot.villas[0];
  const v2 = boot.villas[1];

  // Submit a booking request for Villa 01
  const createRes = await fetch(`${baseUrl}/api/public/bookings`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      villa_id: v1.id,
      check_in: '2027-02-10',
      check_out: '2027-02-13',
      adults: 2,
      children: 0,
      guest_name: 'Amina Perera',
      guest_email: 'amina@example.com',
      guest_phone: '+94 77 123 4567',
      services: [{ serviceId: boot.services[0].id, preferredDate: '2027-02-11', participants: 2 }]
    })
  });
  assert.equal(createRes.status, 201);
  const created = await createRes.json();
  assert.match(created.booking.reference, /^SHV-/);
  assert.equal(created.booking.status, 'New Request');
  assert.equal(created.booking.nights, 3);

  // Admin login
  const loginRes = await fetch(`${baseUrl}/api/admin/login`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ username: 'admin', password: process.env.ADMIN_INITIAL_PASSWORD || 'SigiriyaAdmin2026!' })
  });
  assert.equal(loginRes.status, 200);
  const cookie = loginRes.headers.get('set-cookie').split(';')[0];
  const { csrfToken } = await loginRes.json();

  // Confirm the booking in admin
  const patchRes = await fetch(`${baseUrl}/api/admin/bookings/${created.booking.id}`, {
    method: 'PATCH',
    headers: { 'Content-Type': 'application/json', Cookie: cookie, 'X-CSRF-Token': csrfToken },
    body: JSON.stringify({ status: 'Confirmed' })
  });
  assert.equal(patchRes.status, 200);

  // Overlapping availability check: Villa 01 unavailable, Villa 02 available
  const availRes = await fetch(`${baseUrl}/api/public/availability?check_in=2027-02-11&check_out=2027-02-14`);
  const avail = await availRes.json();
  const a1 = avail.villas.find((v) => v.villa_id === v1.id);
  const a2 = avail.villas.find((v) => v.villa_id === v2.id);
  assert.equal(a1.available, false);
  assert.equal(a2.available, true);

  // Overlapping POST for Villa 01 must return 409 Conflict
  const conflictRes = await fetch(`${baseUrl}/api/public/bookings`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      villa_id: v1.id,
      check_in: '2027-02-11',
      check_out: '2027-02-14',
      adults: 2,
      guest_name: 'Second Guest',
      guest_email: 'second@example.com',
      guest_phone: '+94 77 999 0000'
    })
  });
  assert.equal(conflictRes.status, 409);
});
