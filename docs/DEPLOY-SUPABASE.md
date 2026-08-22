# Deploying Q-Vallo on Supabase (Postgres) + Render (PHP host)

This guide covers the fully-free hosting path:

- **Database:** Supabase (Postgres)
- **PHP host:** Render.com free web service
- **Uptime pinger (optional):** UptimeRobot free — keeps the Render free
  instance from sleeping between events

The same codebase still runs unchanged on plain XAMPP / any MySQL host —
this file is only for the Supabase path.

---

## 1. Create the Supabase database

1. Sign up at [supabase.com](https://supabase.com) (GitHub SSO is easiest).
2. **New project** → pick a region close to you → **set a strong database
   password and save it in your password manager** (you will need it below,
   and it is only shown once).
3. Wait ~2 minutes for the project to finish provisioning.
4. Open the project's **SQL Editor** → **New query** → paste the entire
   contents of [`database/schema.pgsql.sql`](../database/schema.pgsql.sql)
   → click **Run**. You should see all seven tables created.
5. Go to **Project Settings → Database → Connection string**. Copy the
   **Session** URI (the one with port `5432`, not the transaction pooler on
   `6543`).
   It looks like:
   ```
   postgresql://postgres.abcdefghij:[YOUR-PASSWORD]@aws-0-ap-south-1.pooler.supabase.com:5432/postgres
   ```
   Replace `[YOUR-PASSWORD]` with the DB password from step 2 for the
   Render environment variables below.

---

## 2. Deploy the PHP app on Render

1. Sign up at [render.com](https://render.com) with your GitHub account.
2. **New → Web Service → Connect** the `Q-Vallo` GitHub repository.
3. Fill in:
   - **Runtime:** `Docker` (Render will use the `Dockerfile` in the repo root)
   - **Region:** same region as your Supabase project
   - **Branch:** `main`
   - **Instance type:** `Free`
4. **Environment variables** (Advanced → Add environment variable):

   | Key           | Value                                                  |
   | ------------- | ------------------------------------------------------ |
   | `DB_DRIVER`   | `pgsql`                                                |
   | `DB_HOST`     | e.g. `aws-0-ap-south-1.pooler.supabase.com`            |
   | `DB_PORT`     | `5432`                                                 |
   | `DB_NAME`     | `postgres`                                             |
   | `DB_USER`     | e.g. `postgres.abcdefghij`                             |
   | `DB_PASS`     | the DB password from Supabase step 2                   |
   | `DB_SSLMODE`  | `require`                                              |

   Pull `DB_HOST` / `DB_USER` from the Supabase URI you copied above.
5. **Create Web Service**. Render builds the image (~2 min), then
   launches it. When you see *Live*, click the URL Render gives you.
6. In the browser open `<your-render-url>/install.php` and create your
   super-admin account (one time only).
7. Log in at `<your-render-url>/login.php`. Done.

Camera scanning works because Render serves HTTPS by default.

---

## 3. Keep the free instance awake (optional but recommended for events)

Render's free tier sleeps after 15 minutes idle and takes ~30 seconds to
wake up on the next request — annoying during a live event.

1. Sign up at [uptimerobot.com](https://uptimerobot.com) (free).
2. **Add New Monitor**:
   - **Monitor Type:** HTTP(s)
   - **Friendly name:** `Q-Vallo`
   - **URL:** `https://<your-render-url>/login.php`
   - **Monitoring Interval:** 5 minutes
3. Save. Your app now gets pinged every 5 minutes and never sleeps.

---

## Troubleshooting

- **Blank page / 500 on Render:** open the Render service's **Logs** tab.
  Missing `DB_*` env vars or a wrong password shows up here first.
- **`SSL connection is required`** from Postgres: set `DB_SSLMODE=require`
  in the Render env vars.
- **`install.php` says "already set up" but you never installed:** your
  DB already has a super-admin row. Reset by running
  `DELETE FROM users WHERE role IN ('super_admin','admin');` in the
  Supabase SQL Editor.
- **Supabase pauses after ~1 week idle:** free-tier limitation. Open the
  project once from the dashboard to un-pause; nothing is deleted.
