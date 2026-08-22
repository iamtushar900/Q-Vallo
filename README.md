# GateCheck — QR Attendance & Meal Validation System

A mobile-first PHP + MySQL web app for validating event attendee entries (and
preventing repeat meal servings) by scanning a personal QR pass at the door.

Built with plain PHP 7.4+/8.x, MySQL, HTML, CSS and vanilla JS — no framework,
no Composer, nothing to build. Two small, well-known JS libraries are loaded
from a CDN at runtime: **qrcodejs** (generates QR images in the browser) and
**html5-qrcode** (reads the camera for scanning). Everything else is self-contained.

---

## 1. What it does

- **Three-tier access:**
  - **Super admin** — one account created at install time. Manages every admin
    account (create / disable / reset password / delete) and sees every event
    on the platform.
  - **Admin** — created by the super-admin. Each admin only sees the events
    they themselves created, plus the operators they set up.
  - **Operator** — a scan-only login, assigned by an admin to one or more of
    that admin's events.
- **Installable as a mobile app** — the login screen offers a one-tap install
  (Android/Chromium) or step-by-step "Add to Home Screen" instructions
  (iPhone/iPad). Once installed it opens full-screen from the home icon.
- **Stays signed in for 30 days** — a rolling remember-me cookie plus a
  matching long-lived PHP session, so gate staff don't get punted back to
  the login screen every morning.
- **Admin dashboard** (secure login) to create/edit/cancel events
- Each event has one or more **sessions** (Breakfast / Lunch / Dinner, or
  anything custom) with fully editable name, type, and time windows that
  apply every day of the event's date range
- Any session can be **paused/activated independently** — useful for events
  that don't run every meal every day (e.g. a conference with lunch only on
  day 1). A paused session simply won't validate anyone during its time
  window until you turn it back on; nothing is deleted
- Attendees are added one-by-one or **bulk-imported from a CSV** (large
  guest lists supported) — each gets a unique QR pass, no login required
- Admin can **download every QR pass as a ZIP** of PNGs, or a single
  attendee's pass, to hand out personally / print / email
- Admin creates **scan-operator credentials** and assigns each operator to
  one or more specific active events — they can only scan for what they're
  assigned to
- The **scan screen** uses the phone's camera to read a QR pass, automatically
  figures out which session is currently open based on the time of day, and
  shows a big color-coded result:
  - 🟢 **Valid entry** — first scan for this session today
  - 🔴 **"Already enjoyed your food!"** — already scanned for this session today
  - 🟠 **No active session** — scanned outside every session's time window
  - ⚪ **Not valid** — QR doesn't match this event / isn't recognized
- **Reports** page per event: daily/session breakdown + CSV export
- Admin can **cancel** an event at any time (instantly blocks scanning) or
  delete it entirely

---

## 2. Requirements

- PHP 7.4 or newer (8.x recommended) with the **PDO MySQL** extension
- MySQL 5.7+ / MariaDB 10.3+, **or** Postgres 12+ (e.g. Supabase). The app
  is written against a portable SQL subset; pick either DB at deploy time
  with the `DB_DRIVER` env var (`mysql` default, `pgsql` for Supabase).
- Any standard Apache/Nginx host, or XAMPP/WAMP/MAMP for local use.
  For the fully-free hosting path (GitHub + Supabase + Render + UptimeRobot)
  see [`docs/DEPLOY-SUPABASE.md`](docs/DEPLOY-SUPABASE.md).
- A device with a camera (phone) for the scanning screen — works in any
  modern mobile browser over HTTPS (camera access requires a secure origin;
  `localhost` is exempt for local testing)

---

## 3. Setup

1. **Create the database.**
   Import `database/schema.sql` into MySQL (via phpMyAdmin, Adminer, or the
   `mysql` CLI):
   ```
   mysql -u root -p < database/schema.sql
   ```
   This creates the `qr_event_system` database and all tables. No demo data
   or default password is inserted — that happens securely in step 3.

   **Already installed this before?** Run the migrations instead of
   re-importing the whole schema, so you don't lose your existing data:
   ```
   mysql -u root -p qr_event_system < database/migration_session_active.sql
   mysql -u root -p qr_event_system < database/migration_super_admin.sql
   ```
   The `super_admin` migration promotes your earliest existing admin to
   super-admin so the app stays usable afterwards — edit the WHERE clause
   in the file first if you'd rather pick a specific admin.

2. **Configure the connection.**
   Edit `config/database.php` and set your host/DB name/user/password.

3. **Create your super-admin account.**
   Upload the whole folder to your server (or drop it into `htdocs` for
   XAMPP) and open `install.php` in a browser. It will ask you to create the
   first super-admin username/password — the password is hashed live with
   PHP's own `password_hash()`, so nothing sensitive ships inside this
   codebase. `install.php` automatically locks itself once any admin exists.

4. **Log in** at `login.php` with the account you just created. From
   *More → Admins* the super-admin can create every additional admin.

That's it — no Composer, no build step, no Node.

---

## 4. Using it

### Create an event
Dashboard → **Create new event** → set a name, venue, and date range → save.
You'll land straight on the event page to add sessions.

### Add sessions
On the event page, **Add a session** → pick Morning/Afternoon/Evening/Custom
(each preset fills in a sensible time range you can adjust) → name it (e.g.
"Breakfast") → save. Add as many as you like; edit or delete anytime — the
new times take effect immediately for the next scan.

### Pause or activate a session
Different events need different combinations of meals on different days. On
the event page, each session has a one-tap toggle (and the same switch is in
its edit form) — pausing it means guests scanning during that time window
get "No active session" instead of being validated, without deleting the
session, its history, or its configured times. Turn it back on anytime.

### Add attendees
From the event page → **Attendees**:
- **Add one** — quick form, QR pass generated instantly
- **Bulk import** — upload a CSV (only a `full_name` column is required;
  `email`, `phone`, `category` are optional). A sample template is available
  on that page.

### Hand out passes
- Open any attendee to view/download their individual QR pass (a ticket-style
  card you can screenshot, print, or download as PNG)
- Or from Attendees → **Download all QR passes** to get every pass in one
  ZIP file, named after each attendee, generated right in your browser (no
  server-side image processing needed, so it scales to large lists)

### Create scan operators
More → **Scan operators** → **Create operator credential** → set a
username/password for whoever is working the door/food counter → assign them
to the specific event(s) they should be able to scan for. They log in with
those credentials and only see the scanner for their assigned event(s).

### Scan
Open the **Scan** tab (bottom nav) → if assigned to more than one event,
pick which one → point the camera at a guest's QR. The result flashes for a
couple of seconds and the scanner resumes automatically. The current session
window is shown at the top and refreshes automatically as the day moves
between sessions.

### Cancel or modify an event
Event page → **Danger zone** → Cancel (reversible — reactivate anytime) or
Delete permanently (irreversible, removes all its data).

### Reports
Reports tab → pick an event → filter by date/session → see counts per
session and a scan log, or **export as CSV**.

---

## 5. How duplicate-scan prevention works

Every check-in is recorded against `(attendee_id, session_id, calendar_date)`
with a database-level unique constraint — not just an application check. So
even if two devices scan the same pass at the exact same second, only one
succeeds and the second is correctly reported as already used. A guest can be
validated once per session per day, and a new day (or a new session, e.g.
moving from Breakfast to Lunch) opens a fresh, independent check-in.

---

## 6. Project structure

```
config/database.php        - DB credentials (edit this, or set DB_* env vars)
database/schema.sql         - import this once to create tables
database/migration_*.sql    - one-shot upgrades for existing installs
install.php                 - one-time super-admin account setup
login.php / logout.php      - authentication + PWA install prompt
scan.php                    - the camera scanning screen
api/validate.php            - core validation logic (called on every scan)
api/session_status.php      - keeps the scan screen's session label live
admin/dashboard.php + ...   - admin dashboard pages (all scoped per admin)
admin/admins*.php           - super-admin only: manage admin accounts
admin/operators*.php        - manage scan operators
includes/                    - shared PHP (auth, helpers, layout, icons)
assets/css/style.css         - the entire design system
assets/js/                   - scan logic + shared UI + service worker
manifest.json                - PWA manifest ("Add as mobile app")
```

---

## 7. Notes & customization

- **Design**: mobile-only by design (max-width phone shell), dark
  "gate-desk" theme with brass accents and boarding-pass-style QR cards.
  All of it lives in `assets/css/style.css` if you want to re-theme it.
- **CDN dependencies**: `qrcodejs`, `jszip`, and `html5-qrcode` are loaded
  from `cdnjs.cloudflare.com` / `jsdelivr.net`. If your venue has no internet
  access on scan day, host these three files locally instead and update the
  `<script src="...">` tags in `scan.php`, `admin/qr_view.php`, and
  `admin/qr_bulk.php`.
- **HTTPS for camera access**: most mobile browsers only allow camera access
  on `https://` origins (or `localhost`). Use a real SSL certificate (many
  hosts offer free Let's Encrypt certs) before relying on the scanner at a
  live event.
- Change your admin password anytime from **More → Change your password**.
