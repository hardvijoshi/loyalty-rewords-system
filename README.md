# Customer Loyalty Rewards System

A reward system for a factory that sells products in boxes. Each box has a unique code printed inside it. Customers enter the code on a website to earn points, and spend the points on rewards. The factory owner has a private area to create code batches, manage rewards, handle claims and watch for fraud.

Built for Assignment 2 at GLS University, with AI tools used for coding help. Every decision is documented in the files listed under Documentation.

## How it answers the brief

| Question in the brief | Answer |
|---|---|
| How does a customer prove they bought a product? | Each box has a random 12-character code inside it (for example `K7QM-R2XD-9HTA`). Entering a valid code proves the box was opened. |
| How are fraud and code reuse prevented? | Each code works once, and the check and "mark as used" happen in one database step. Only a keyed hash of each code is stored. Batches must be activated before their codes work. After 5 wrong tries in 15 minutes, the account and the IP address are blocked. Every try is logged. |
| How does the owner view, manage and monitor? | A password-protected owner area with batches, rewards, claims and an overview page with code, points and fraud numbers. |

## Features

**Customers**
- Register and log in (passwords are hashed)
- Enter a box code to earn points
- See rewards, claim one with points, and follow the status of each claim

**Owner**
- Generate a batch of codes and download them once as a CSV for printing
- Activate a batch when it ships, or void it
- Add rewards, change stock, show or hide rewards
- Fulfil or cancel claims (cancelling returns the points and the stock)
- Overview page with codes generated, redeemed and unused, points issued and spent, pending claims, failed tries, locked accounts and IP addresses, and a check that all points add up

**Security**
- One-use codes, enforced by a single `UPDATE` inside a transaction
- Codes stored only as HMAC-SHA256 hashes
- Lockout after 5 failed tries in 15 minutes (per account and per IP address)
- CSRF token on every form, prepared statements for every query
- Same error message for every wrong-code reason, and for wrong email or password

## Tech stack

- PHP (built-in development server, no framework)
- SQLite through PDO (one database file, no server needed)
- Plain HTML, CSS and JavaScript

## Setup and run

You need PHP 8 or newer with SQLite enabled. On Windows, XAMPP includes PHP at `C:\xampp\php\php.exe`. To check SQLite is available, run:

```
C:\xampp\php\php.exe -m
```

and look for `pdo_sqlite` in the list.

1. Clone the repo:
   ```
   git clone https://github.com/vidhi58/loyalty-rewards-system.git
   cd loyalty-rewards-system
   ```
2. Create your settings file by copying the example:
   ```
   Copy-Item .env.example .env
   ```
3. Make a long random secret for the code hashes:
   ```
   C:\xampp\php\php.exe -r "echo bin2hex(random_bytes(32));"
   ```
4. Open `.env` and fill in the three values. Do not use spaces around `=` or quotes:
   ```
   ADMIN_USERNAME=owner
   ADMIN_PASSWORD=choose-a-strong-password
   CODE_SECRET=paste-the-long-secret-here
   ```
   Never commit `.env`. If you change `CODE_SECRET` later, all existing codes stop working.
5. Create the database tables (run once, safe to run again):
   ```
   C:\xampp\php\php.exe init_db.php
   ```
   You should see six tables: `attempts`, `batches`, `claims`, `codes`, `customers`, `rewards`.
6. Start the server:
   ```
   C:\xampp\php\php.exe -S localhost:8000
   ```
7. Open the pages:
   - Customers: http://localhost:8000
   - Owner: http://localhost:8000/admin_login.php

## How to use it

1. Log in to the owner area with the username and password from `.env`.
2. Go to **Batches**, create a batch (product, points per box, number of codes), and **save the codes**. They are shown only once. Then click **Activate**.
3. Go to **Rewards** and add a reward with a points cost and some stock.
4. In another browser window, register as a customer at http://localhost:8000.
5. Open **Enter a code** and type one of the codes. The points are added.
6. Open **Rewards** and claim a reward when you have enough points.
7. Back in the owner area, open **Claims** to fulfil or cancel it, and **Overview** to see the numbers.

## Project files

| File | Purpose |
|------|---------|
| `config.php`, `db.php`, `init_db.php` | Settings, database connection, table creation |
| `bootstrap.php` | Session, CSRF protection, login check, shared page layout |
| `register.php`, `login.php`, `logout.php`, `home.php`, `index.php` | Customer account pages |
| `redeem.php` | Code entry: lockout, one-use check, points, attempt log |
| `rewards.php` | Customer reward list and claims |
| `codes.php` | Code generation, normalising and hashing |
| `admin_auth.php`, `admin_login.php`, `admin_logout.php` | Owner login |
| `admin_batches.php` | Create, activate and void batches, download codes |
| `admin_rewards.php` | Manage rewards and stock |
| `admin_claims.php` | Fulfil or cancel claims |
| `admin_dashboard.php` | Overview and fraud monitoring |
| `style.css` | Shared styling |

## Documentation

- [ASSUMPTIONS.md](ASSUMPTIONS.md): every gap in the brief and the choice I made
- [ARCHITECTURE.md](ARCHITECTURE.md): stack reasons, data model and diagrams
- [AI_LOG.md](AI_LOG.md): key AI interactions, including where the AI was wrong
- [TEST_PLAN.md](TEST_PLAN.md): manual test plan with results

## Deployed link

Not deployed. The app runs locally for the demo.

## Limitations

- A code can be read in a shop without buying the product. A scratch strip or tamper-evident flap on the box is recommended.
- No email verification and no password reset
- Failed customer logins and admin logins are not rate limited, only code entries
- Customers behind a shared network share one IP address, so one person's mistakes can lock out others on the same network
- One admin account and no log of admin actions
- Times in the owner area are shown in UTC
- SQLite suits a small factory, not heavy traffic. A real deployment would need HTTPS and backups.
