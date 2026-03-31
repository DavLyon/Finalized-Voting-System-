# UniVote — Secure Web-Based E-Voting System
### Final Year B.Sc. Computer Science Project

---

## Requirements

| Requirement | Minimum Version |
|-------------|----------------|
| PHP         | 8.0+           |
| MySQL       | 5.7+ / MariaDB 10.4+ |
| Web Server  | Apache (XAMPP / WAMP / Laragon) |
| Browser     | Any modern browser |

---

## Installation (5 Steps)

### 1. Place the project folder
Copy the entire `evoting/` folder into your web server root:
- **XAMPP**: `C:/xampp/htdocs/evoting/`
- **WAMP**:  `C:/wamp64/www/evoting/`
- **Linux**: `/var/www/html/evoting/`

### 2. Start services
Start **Apache** and **MySQL** from your XAMPP/WAMP control panel.

### 3. Run the installer
Open your browser and navigate to:
```
http://localhost/evoting/install.php
```
- Fill in your desired admin credentials
- Click **Run Installation**
- The installer will create the `evoting_db` database and all tables automatically

### 4. Delete the installer
After successful installation, **delete or rename** `install.php` for security:
```
del C:\xampp\htdocs\evoting\install.php
```

### 5. Access the system
```
http://localhost/evoting/
```

---

## Default Admin Credentials
These are set by you during installation. The default suggested values are:
- **Student ID**: `ADMIN001`
- **Email**: `admin@univote.edu`
- **Password**: *(as entered during install)*

---

## Project Structure

```
evoting/
├── index.php               # Login page
├── register.php            # Voter registration
├── verify.php              # OTP email verification
├── dashboard.php           # Voter dashboard
├── vote.php                # Ballot casting page
├── results.php             # Public results viewer
├── logout.php              # Secure logout
├── install.php             # One-time installer (delete after use)
├── setup.sql               # Database schema
│
├── includes/
│   ├── config.php          # App configuration
│   ├── db.php              # PDO database connection
│   └── functions.php       # All helpers: auth, OTP, CSRF, elections, votes
│
├── assets/
│   ├── css/
│   │   └── style.css       # Full navy/teal theme stylesheet
│   └── js/
│       └── main.js         # OTP inputs, vote selection, modals
│
└── admin/
    ├── index.php           # Admin dashboard
    ├── elections.php       # Create & manage elections
    ├── election_detail.php # Add positions & candidates
    ├── voters.php          # User management
    ├── results.php         # Results with turnout analytics
    └── audit.php           # Full audit log
```

---

## System Roles

| Role        | Access Level |
|-------------|-------------|
| `voter`     | Register, verify, cast ballot, view results |
| `committee` | View dashboard, results, audit log |
| `admin`     | Full access — create elections, manage users, all of the above |

---

## Security Features Implemented

- **Password hashing** — bcrypt via `password_hash()`
- **CSRF protection** — every form carries a validated token
- **Session security** — HttpOnly cookies, 30-min timeout, ID regeneration on login
- **OTP verification** — 6-digit, 10-minute expiry, single-use tokens
- **Vote anonymisation** — voter identity stored separately from ballot choices via `voter_token`
- **SHA-256 vote hashing** — each ballot record carries a unique cryptographic hash
- **Ballot unlinkability** — `votes` table contains no `user_id`; only the anonymous token
- **SQL injection prevention** — 100% prepared statements via PDO
- **Input sanitisation** — all output passed through `htmlspecialchars()`
- **Role-based access control** — admin-only routes enforced server-side
- **Audit trail** — all meaningful actions logged with user ID, action, details, timestamp, IP
- **Race condition guard** — duplicate vote prevention via `UNIQUE KEY` on `voter_registry`
- **DB transaction wrapping** — vote insertion is atomic; rolls back on failure

---

## How Voting Works (Architecture)

```
1. Voter authenticates (Student ID + Password + OTP)
2. System generates a random 64-char voter_token for this voter/election pair
3. For each position, a vote row is inserted:
     votes(election_id, position_id, candidate_id, voter_token, vote_hash)
     — NO user_id in this table
4. A single row is inserted into voter_registry:
     voter_registry(user_id, election_id, voter_token)
     — records WHO voted but NOT for whom
5. The voter_token links registry ↔ votes but is opaque to administrators
6. Tallying aggregates votes by candidate_id — identity never exposed
```

---

## OTP in Development Mode

Since this is a local deployment without an SMTP mail server, the OTP is displayed directly on the verification page in a blue info box labelled **"Dev Mode"**. In production, replace the OTP generation call in `register.php` and `index.php` with an email dispatch using PHPMailer or similar.

---

## Configuring the Database Connection

Edit `includes/config.php` to match your environment:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // your MySQL username
define('DB_PASS', '');           // your MySQL password
define('DB_NAME', 'evoting_db');
define('APP_URL',  'http://localhost/evoting');
```

---

## Changing Session Timeout

In `includes/config.php`:
```php
define('SESSION_TIMEOUT', 1800); // seconds — 1800 = 30 minutes
```

---

## Troubleshooting

| Problem | Fix |
|---------|-----|
| Blank page / 500 error | Enable PHP error display: add `ini_set('display_errors',1);` to `config.php` temporarily |
| "Access denied" on DB | Check `DB_USER` / `DB_PASS` in `config.php` |
| OTP not working | Make sure MySQL is running and `otp_tokens` table exists |
| Styles not loading | Confirm `APP_URL` in `config.php` matches your actual URL |
| Can't log in after install | Verify you deleted browser cookies / started fresh session |

---

*Built as a final year B.Sc. Computer Science project — Department of Computer Science.*
