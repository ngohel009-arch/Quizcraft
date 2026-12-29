# QuizCraft — InfinityFree Deployment Guide

Everything in the app is now prepared for **InfinityFree** shared hosting while staying 100% compatible with local **XAMPP**.

## Step 1: Create Hosting & MySQL Database
1. Log in to [InfinityFree](https://www.infinityfree.com/) and open your account's **Control Panel**.
2. Go to **MySQL Databases** and create a database named `quiz_db` (InfinityFree will prefix it, e.g., `if0_12345678_quiz_db`).
3. Note down these 4 values:
   - **MySQL Hostname** (e.g., `sql123.infinityfree.com`)
   - **MySQL Database Name** (e.g., `if0_12345678_quiz_db`)
   - **MySQL Username** (e.g., `if0_12345678`)
   - **MySQL Password**

## Step 2: Import Clean Database (`database/quiz_db.sql`)
1. Open **phpMyAdmin** from InfinityFree Control Panel and select your `if0_..._quiz_db` database.
2. Click **Import** → choose `database/quiz_db.sql` (`536 KB`, clean UTF-8, MariaDB 10.4+ ready, zero `DEFINER` / sandbox errors).
3. Click **Go** — all **71 tables** will import cleanly.

## Step 3: Upload Files to `htdocs/`
Upload the **contents** of `quizcraft-final/` directly into InfinityFree's `htdocs/` folder (via File Manager or FileZilla FTP).

**Do NOT upload these folders/files:**
- `.env` (your local XAMPP `.env` — upload `.env.infinityfree.example` renamed to `.env` instead!)
- `database/quiz_db.sql` (already imported in phpMyAdmin)
- `tests/`, `tools/`, `.agents/`, `.git/`

**DO upload:**
- All `.php` files and subfolders (`admin/`, `api/`, `ajax/`, `assets/`, `certificate/`, `config/`, `includes/`, `learning/`, `student/`, `superadmin/`, `teacher/`, `uploads/`, `storage/`, `verification/`)
- Root `.htaccess`, `storage/.htaccess`, and `database/.htaccess`

## Step 4: Configure Live `.env`
1. In InfinityFree `htdocs/`, rename `.env.infinityfree.example` to **`.env`**.
2. Fill in your InfinityFree **DB host, name, user, pass**, and **live `QC_BASE_URL`** (`https://your-site.infinityfreeapp.com`).
3. **Leave `QC_PRIVATE_PATH=` empty** (the app automatically uses `storage/private/`, protected by `.htaccess`).
4. Copy the exact **`QC_AUDIT_KEY`** from your local XAMPP `.env` so the tamper-evident security audit log stays verified.
5. **Email / Login OTP**:
   - **Quickest:** Keep `QC_LOGIN_OTP=0` so users can sign in directly with email + password (no SMTP lockout).
   - **With Real OTP & Report Emails:** Create a free [Brevo](https://www.brevo.com/) account, verify your sender email, paste `QC_BREVO_API_KEY`, set `QC_MAIL_MODE=brevo`, and set `QC_LOGIN_OTP=1`. *(Uses HTTPS port 443, which works on InfinityFree!)*

## Step 5: Enable Free SSL (Required for Webcam & Screen Share)
1. In InfinityFree Dashboard → **Free SSL Certificates** → install SSL for your domain.
2. Open your site via `https://your-site.infinityfreeapp.com` — HTTPS is required by browsers for webcam motion detection and screen-share proctoring.

## Quick Checks After Upload
- [ ] Homepage opens cleanly (`https://your-site.infinityfreeapp.com/`)
- [ ] Login works for Admin, Teacher, and Student portals
- [ ] If any page returns HTTP 500 on InfinityFree, remove line 1 (`Options -Indexes`) from root `.htaccess`
- [ ] Student screenshot upload & quiz report viewing work under `storage/private/`
- [ ] Check `superadmin/tournaments.php` (Category → Subject → Quiz picker works)
- [ ] Delete `register`/test demo accounts before going public to real students
