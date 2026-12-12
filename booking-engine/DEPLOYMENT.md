# Deploying Nexa Booking to `booking.madebynexa.com` (Git -> cPanel)

## 1. Push to Your Git Remote (GitHub / GitLab / Bitbucket)
```bash
git remote add origin <YOUR_REPO_URL>
git push -u origin main
```

## 2. Connect cPanel Git Version Control
1. Open **cPanel -> Git™ Version Control -> Create**.
2. Clone URL: `<YOUR_REPO_URL>`
3. Repository Path: `/home/madebynexa/repositories/nexa-booking`
4. Repository Name: `nexa-booking`
5. Set the subdomain `booking.madebynexa.com` Document Root in **cPanel -> Domains** to:
   `/home/madebynexa/booking.madebynexa.com/public`

## 3. First-Time Server Environment Setup
1. Copy `.env.example` to `/home/madebynexa/booking.madebynexa.com/.env` and update:
   - `APP_URL=https://booking.madebynexa.com`
   - `DB_CONNECTION=mariadb`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
   - `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS="bookings@madebynexa.com"`
2. Run once via cPanel Terminal:
   ```bash
   cd /home/madebynexa/booking.madebynexa.com
   php artisan key:generate
   php artisan migrate --seed --force
   ```

## 4. Auto-Sync Cron Job (Booking.com & Airbnb iCal)
Add this single cron job in **cPanel -> Cron Jobs** (every minute `* * * * *`):
```bash
* * * * * cd /home/madebynexa/booking.madebynexa.com && php artisan schedule:run >> /dev/null 2>&1
```

## 5. Regular Updates
Whenever you make changes locally:
```bash
npm run build
git add .
git commit -m "Describe your update"
git push origin main
```
Then in **cPanel -> Git™ Version Control -> Manage -> Pull or Deploy -> Update from Remote -> Deploy HEAD Commit** (uses `.cpanel.yml`).
