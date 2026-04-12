# UniVote — Vercel Deployment Guide

## Why Vercel + Cloud MySQL (not XAMPP)

Vercel is a **serverless** platform. It has no persistent filesystem and no
built-in PHP support — but it *does* support PHP via the `vercel-php` runtime.
Because there's no local database, you need a **cloud-hosted MySQL** database.
This guide uses **Railway** (free tier available), but the steps are identical
for PlanetScale, Aiven, Clever Cloud, or any MySQL provider.

---

## Step 1 — Set Up Your Cloud MySQL Database

### Option A: Railway (Recommended — free tier, easy setup)
1. Go to https://railway.app and sign up with GitHub
2. Click **New Project → Deploy MySQL**
3. Once created, click the MySQL service → **Connect** tab
4. Copy: `Host`, `Port`, `Database`, `Username`, `Password`

### Option B: Clever Cloud (also free tier)
1. Go to https://clever-cloud.com → Add-ons → MySQL
2. Copy the connection details from the dashboard

### Option C: Aiven
1. Go to https://aiven.io → Create Service → MySQL
2. Download the CA certificate if required (set `PDO::MYSQL_ATTR_SSL_CA`)

---

## Step 2 — Create the Database Schema

Using any MySQL client (TablePlus, DBeaver, phpMyAdmin, or the Railway console):

1. Connect using your cloud credentials
2. Open `schema.sql` from this project
3. Run the entire file

This creates all 7 tables and inserts a default admin account:
- **Student ID:** `ADMIN001`
- **Password:** `password`
- ⚠️ **Change this immediately after your first login**

---

## Step 3 — Deploy to Vercel

### 3a. Install Vercel CLI (if not already)
```bash
npm install -g vercel
```

### 3b. Push your project to GitHub
```bash
git init
git add .
git commit -m "Initial commit"
git remote add origin https://github.com/YOUR_USERNAME/univote.git
git push -u origin main
```

### 3c. Deploy
```bash
vercel
```
Follow the prompts:
- Set up and deploy? **Y**
- Which scope? *(your account)*
- Link to existing project? **N**
- Project name: `univote` (or any name)
- In which directory is your code? **./univote** (or `.` if already inside)

---

## Step 4 — Set Environment Variables on Vercel

After deploying, go to your Vercel project dashboard:
**Settings → Environment Variables**

Add each of these:

| Variable | Value |
|---|---|
| `DB_HOST` | Your Railway/cloud MySQL host |
| `DB_PORT` | `3306` (or whatever your provider uses) |
| `DB_USER` | Your database username |
| `DB_PASS` | Your database password |
| `DB_NAME` | Your database name |
| `APP_NAME` | `UniVote` |
| `APP_TAGLINE` | `Secure University Elections` |
| `OTP_EXPIRY_MINUTES` | `10` |

Then **redeploy** so the variables take effect:
```bash
vercel --prod
```

---

## Step 5 — Test Your Deployment

1. Visit `https://your-project.vercel.app`
2. You should see the UniVote login page
3. Sign in with:
   - Student ID: `ADMIN001`
   - Password: `password`
4. Immediately change the password via **Voters → Edit** or update directly in DB

---

## Troubleshooting

| Problem | Fix |
|---|---|
| 500 error on all pages | Check environment variables are set correctly in Vercel dashboard |
| "Database connection failed" | Verify DB_HOST, DB_PORT, DB_USER, DB_PASS, DB_NAME — no typos |
| "Table doesn't exist" | You haven't run `schema.sql` on your cloud database yet |
| Login page loops | Session cookie issue — make sure `APP_URL` matches your Vercel URL exactly |
| Styles not loading | Clear browser cache; check that `assets/` folder is included in git |
| OTP not arriving | OTP is shown on-screen in dev mode — in production wire up an SMTP provider (PHPMailer + SendGrid/Mailgun) |
| Railway DB can't connect | Railway requires `DB_PORT=3306` and the host from the "Public URL" section, not internal |

---

## Adding Real Email (OTP)

Currently OTPs are displayed on-screen (dev mode). To send real emails:

1. Install PHPMailer: add it to the project
2. In `includes/functions.php`, replace the `generateOTP()` return value section
   with a PHPMailer call using SMTP credentials from SendGrid, Mailgun, or Gmail
3. Add `SMTP_HOST`, `SMTP_USER`, `SMTP_PASS`, `SMTP_PORT` to Vercel env vars

---

## File Structure

```
univote/
├── vercel.json          ← Vercel routing config (REQUIRED)
├── schema.sql           ← Run this on your cloud DB first
├── .env.example         ← Reference for environment variables
├── index.php            ← Login
├── register.php         ← Voter registration
├── verify.php           ← OTP verification
├── dashboard.php        ← Voter home
├── vote.php             ← Ballot casting
├── results.php          ← Public results
├── logout.php           ← Sign out
├── includes/
│   ├── config.php       ← Reads from env vars
│   ├── db.php           ← PDO connection (cloud-compatible)
│   └── functions.php    ← All helpers
├── assets/
│   ├── css/style.css
│   └── js/main.js
└── admin/
    ├── index.php
    ├── elections.php
    ├── election_detail.php
    ├── voters.php
    ├── results.php
    └── audit.php
```

---

## Default Admin Credentials (CHANGE IMMEDIATELY)

| Field | Value |
|---|---|
| Student ID | `ADMIN001` |
| Password | `password` |

To generate a new bcrypt hash:
```bash
php -r "echo password_hash('YourNewPassword', PASSWORD_BCRYPT);"
```
Then update directly in your cloud DB:
```sql
UPDATE users SET password_hash='$2y$10$...' WHERE student_id='ADMIN001';
```
