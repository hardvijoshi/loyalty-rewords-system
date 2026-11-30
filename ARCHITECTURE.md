# Architecture

## 1. Stack choice and reasons

| Part | Choice | Reason |
|------|--------|--------|
| Server language | PHP (built-in server for local use) | I already know PHP, and it needs no framework. |
| Database | SQLite, accessed through PDO | A real database is needed so a code can be used only once, even if two people enter it at the same moment. SQLite is one file and needs no server. |
| Table creation | `init_db.php`, run once from the command line | One script creates the six tables, so no separate SQL file is needed. It is safe to run again. |
| Frontend | Plain HTML, CSS and JavaScript | No build step, so every part is easy to explain. |
| Passwords | `password_hash` (bcrypt) | Passwords are never stored in plain text. |
| Code storage | HMAC-SHA256 hash of each code, using `CODE_SECRET` | A leaked database does not reveal usable codes. |
| Sessions | PHP sessions with `HttpOnly` and `SameSite=Lax` cookies, and a CSRF token on every form | Keeps customers and the admin logged in safely. |
| Admin login | One account from `.env` | One owner, so one account is enough. |
| Settings | `.env` read by `config.php` | No secrets in the repository. |

## 2. Project files

| File | Purpose |
|------|---------|
| `config.php` | Reads `.env` and defines the database path |
| `db.php` | Opens the SQLite database with foreign keys, a wait timeout and WAL mode |
| `init_db.php` | Creates the tables (run once) |
| `bootstrap.php` | Starts the session, CSRF helpers, login check, shared page layout |
| `register.php`, `login.php`, `logout.php` | Customer account pages |
| `home.php` | Customer points balance and links |
| `index.php` | Sends visitors to the login or home page |
| `style.css` | Shared styling |
| `codes.php` | Makes random codes, normalises what a customer types, computes the keyed hash, creates batches |
| `admin_auth.php` | Owner session check and the owner navigation bar |
| `admin_login.php`, `admin_logout.php` | Owner login and logout |
| `admin_batches.php` | Owner creates batches, downloads the codes once, activates or voids batches |
| `redeem.php` | Customer enters a code: lockout check, one-use update, points added, attempt logged |
| `admin_rewards.php` | Owner adds rewards, changes stock, shows or hides rewards |
| `rewards.php` | Customer sees rewards, claims one with points, sees their claims |

The owner's claims page and the monitoring dashboard are added in later steps.

## 3. Components

```mermaid
flowchart LR
    C[Customer browser] --> R[register and login pages]
    C --> RD[redeem.php<br/>enter a code]
    C --> RW[rewards.php<br/>claim a reward]
    A[Owner browser] --> AL[admin login]
    AL --> AD[admin dashboard]
    AD --> AB[batches: generate, activate, void]
    AD --> AR[rewards and stock]
    AD --> AC[claims: fulfil or cancel]
    AD --> AM[monitoring: attempts and lockouts]
    R --> DB[(SQLite database)]
    RD --> DB
    RW --> DB
    AB --> DB
    AR --> DB
    AC --> DB
    AM --> DB
    AB -->|CSV of plain codes, shown once| F[factory printing]
```

## 4. Flow: redeeming a code

```mermaid
sequenceDiagram
    participant C as Customer
    participant S as redeem.php
    participant D as SQLite
    C->>S: enters code
    S->>D: count failed attempts in the last 15 minutes
    alt 5 or more failures
        S-->>C: blocked for the rest of the window
    else allowed
        S->>S: normalise the code and compute its keyed hash
        S->>D: BEGIN IMMEDIATE
        S->>D: UPDATE codes SET status used WHERE hash matches AND status unused AND batch active AND not expired
        alt one row changed
            S->>D: add the batch points to the customer, log a success
            S->>D: COMMIT
            S-->>C: points added
        else no row changed
            S->>D: log a failure
            S->>D: COMMIT
            S-->>C: invalid or already used code
        end
    end
```

The key step is the single `UPDATE` that checks and marks the code in one move. If two people send the same code at the same moment, only one `UPDATE` changes a row. The other gets zero changed rows and is rejected.

## 5. Flow: claiming a reward

```mermaid
sequenceDiagram
    participant C as Customer
    participant S as rewards.php
    participant D as SQLite
    C->>S: clicks Claim
    S->>D: BEGIN IMMEDIATE
    S->>D: read the reward (active, in stock) and its cost
    S->>D: UPDATE customers SET points = points - cost WHERE points >= cost
    alt one row changed
        S->>D: reduce stock by 1, add a pending claim
        S->>D: COMMIT
        S-->>C: claimed
    else no row changed
        S->>D: ROLLBACK
        S-->>C: not enough points
    end
```

## 6. Data model

```mermaid
erDiagram
    CUSTOMERS ||--o{ CODES : redeems
    CUSTOMERS ||--o{ CLAIMS : makes
    CUSTOMERS ||--o{ ATTEMPTS : triggers
    BATCHES ||--o{ CODES : contains
    REWARDS ||--o{ CLAIMS : chosen_in
```

| Table | Main columns | Purpose |
|-------|--------------|---------|
| `customers` | id, name, email (unique), password_hash, points, created_at | Customer accounts and their point balance |
| `batches` | id, product_name, points_value, status (created, active, void), expires_at, created_at | A group of codes printed together. Codes only work when the batch is active. |
| `codes` | id, batch_id, code_hash (unique), status (unused, used, void), used_by, used_at | One row per box. Only the keyed hash is stored. |
| `rewards` | id, name, points_cost, stock, is_active | The reward catalog managed by the owner |
| `claims` | id, customer_id, reward_id, points_spent, status (pending, fulfilled, cancelled), created_at | A customer's reward request and its progress |
| `attempts` | id, customer_id, ip_address, success (0 or 1), created_at | Every code entry, used for lockouts and fraud monitoring |

The database itself enforces the key rules with `CHECK` constraints: points and stock can never be negative, and statuses can only be the allowed words. `UNIQUE` on `code_hash` stops duplicate codes, and foreign keys stop a code from pointing at a missing batch.

## 7. Design decisions

- **Proof of purchase:** a random 12-character code printed inside each box. Entering it proves the box was opened.
- **One-use codes:** the check and the "mark as used" happen in one `UPDATE` inside a transaction, so two simultaneous entries of the same code cannot both succeed.
- **Codes cannot be read from the database:** only an HMAC hash is stored. The plain codes exist only in the CSV the owner downloads when generating a batch.
- **Brute force:** after 5 failed codes in 15 minutes, the account and the IP address are blocked for the rest of that window.
- **Stolen codes:** codes in a batch that is not yet active are rejected, so stolen codes from the factory are useless until the owner activates the batch.
- **Voiding and expiry:** the owner can void a batch, and every batch expires 12 months after activation.
- **Points spent only once:** claiming a reward subtracts points and reduces stock inside one transaction, and fails if the balance or stock is too low. Cancelling a claim returns the points and the stock.
- **Prices cannot be changed by the customer:** the reward cost is read from the database when a claim is made, never from the form. The points are taken in one `UPDATE ... WHERE points >= cost`, inside a transaction, so two simultaneous claims cannot spend the same points.
- **Owner monitoring:** the dashboard shows codes generated, used and unused, points issued and spent, pending claims, failed attempts and locked accounts, all taken from the tables above.
- **Account safety:**
  - passwords are hashed with bcrypt
  - every query uses prepared statements, which prevents SQL injection
  - every form carries a CSRF token, and logout is a form
  - the session ID is renewed at login
  - a failed login gives the same message whether or not the email exists, and the password check runs in both cases so response time does not give the answer away
- **Admin safety:** one login from `.env`, a session cookie, a CSRF token on every form, and every admin page checks the session first.

## 8. Limitations

- A code can be read in a shop without buying the product, so a scratch strip or tamper-evident flap is recommended.
- There is no email verification or password reset.
- The register page tells a visitor when an email is already registered.
- Failed customer logins and admin logins are not rate limited. Only code entries are.
- Sessions have no idle timeout.
- Behind a shared network, many customers can share one IP address, so one person's mistakes can lock out others on the same network.
- There is one admin account and no log of admin actions.
- SQLite suits a small factory, not heavy traffic.
- It runs locally only. A real deployment would need HTTPS and backups.