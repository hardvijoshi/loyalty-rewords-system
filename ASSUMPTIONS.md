# Assumptions

Every gap in the brief that I filled, and why.

## Proof of purchase

| # | Gap in the brief | What I chose | Why |
|---|------------------|--------------|-----|
| 1 | How does a customer prove they bought a product? | Every box has a unique code printed inside it (under the flap or on a scratch strip). Entering a valid code on the website is the proof. | Someone who can read the code has opened a sealed box. |
| 2 | What does a code look like? | 12 random characters in groups of four, for example `K7QM-R2XD-9HTA`. The letters and digits that look alike (0/O, 1/I) are left out. | Long and random, so it cannot be guessed. Easy to type from a box. |
| 3 | How much is a box worth? | Each batch of codes has a points value set by the owner (default 10 points per box). | Different products can be worth different points. |
| 4 | Do customers need an account? | Yes: name, email and a password of 8 to 72 characters. Passwords are stored hashed (bcrypt). | Points need an owner, and fraud attempts must be linked to someone. 72 is the longest password bcrypt reads. |
| 5 | Who prints the codes on the boxes? | The factory's packing line. The owner generates a batch and downloads a CSV file for printing. The plain codes are shown only once, at generation. | Printing is outside this system. |

## Fraud and code reuse

| # | Gap in the brief | What I chose | Why |
|---|------------------|--------------|-----|
| 6 | Code reuse | A code can be used once. The server marks it used and checks the result in a single database step, so two people entering the same code at the same moment cannot both succeed. | Prevents double use, including race conditions. |
| 7 | Guessing codes | Codes are random, and the database stores only a keyed hash of each code (using `CODE_SECRET`), never the plain code. | A leaked database does not reveal usable codes. |
| 8 | Brute-force attempts | After 5 wrong codes within 15 minutes, that account (and that IP address) is blocked for the rest of that window. | Makes guessing impractical. |
| 9 | Stolen codes before sale | A batch starts as "created" and its codes do not work until the owner marks it "active" when it ships. | Codes stolen inside the factory or warehouse are useless until activation. |
| 10 | Lost, stolen or recalled boxes | The owner can void a whole batch, and voided codes are rejected. | Gives the owner a way to react. |
| 11 | Old codes | Each batch has an expiry date, set to 12 months after activation. | Limits how long a leaked code stays valuable. |
| 12 | Someone reading a code in a shop without buying | Accepted risk. The codes are hidden inside sealed boxes (a scratch strip or tamper-evident flap is recommended). | Cannot be solved in software alone. Listed as a limitation. |
| 13 | Points spent twice | Claiming a reward checks and subtracts points in one database step, and fails if the balance is too low. | Prevents spending the same points twice. |
| 14 | Detecting suspicious activity | Every code attempt (success or failure) is logged with time, customer and IP. The dashboard flags accounts with many failures and lockouts. | Lets the owner monitor fraud. |

## Rewards and the owner

| # | Gap in the brief | What I chose | Why |
|---|------------------|--------------|-----|
| 15 | What are rewards? | A catalog the owner manages: name, points cost and stock. Examples: a free box, a discount voucher. | The brief does not list rewards, so the owner defines them. |
| 16 | How does a customer get a reward? | They claim it with points. The claim starts as "pending", and the owner marks it "fulfilled" or "cancelled". Cancelling returns the points and the stock. | Delivery happens outside the system. |
| 17 | Owner login | One admin account, with username and password set in `.env`. Sessions are used, and forms are protected with a CSRF token. | One owner, so a single account is enough. |
| 18 | What the owner can do | Generate and download code batches, activate or void batches, manage rewards and stock, process claims, see all code attempts, and see summary numbers. | The brief says view, manage and monitor. |
| 19 | What the owner monitors | Codes generated, redeemed and unused; points issued and spent; pending claims; failed attempts; locked accounts. | Shows both the loyalty effect and fraud. |

## Technical choices

| # | Gap in the brief | What I chose | Why |
|---|------------------|--------------|-----|
| 20 | Stack | PHP with SQLite (one database file), plain HTML, CSS and JavaScript | I know PHP, and SQLite needs no database server. A real database is needed to enforce one-use codes. |
| 21 | Email or SMS | Not sent. The customer sees results on screen. | Outside the scope of the assignment. |
| 22 | Language and currency | English only. Rewards are in points. | Keeps the app simple. |
| 23 | Deployment | Runs locally with PHP's built-in server | Enough for a demo. |
| 24 | How are the database tables created? | By running `init_db.php` once from the command line. There is no separate SQL file. | Fewer files to explain. The script is safe to run again, because it only creates what is missing. |
| 25 | Where do settings and secrets live? | In a `.env` file that is not committed. `config.php` reads it. `.env.example` shows placeholders only. | No secrets in the repository. |
| 26 | How do logins last? | A PHP session cookie that is `HttpOnly` and `SameSite=Lax`, lasting until the browser closes. The session ID is renewed at login. | Protects the cookie from page scripts and from session fixation. |
| 27 | What does a failed login say? | The same message ("Wrong email or password") whether the email exists or not. | A visitor cannot use the login form to find out which emails are registered. |
| 28 | How are forms protected? | Every form has a hidden CSRF token that the server checks. Logout is a form, not a link. | Another website cannot make a logged-in customer submit a form by accident. |
| 29 | Database queries | Prepared statements only, never user input pasted into a query | Prevents SQL injection. |
| 30 | How exactly does the lockout work? | 5 failed code entries within 15 minutes block the account **or** the IP address for the rest of that window. A badly formed code also counts as a failure. | Stops guessing, and stops an attacker from simply opening new accounts. |
| 31 | What does a wrong code say? | One message for every reason (unknown, used, void, expired, batch not active) | An attacker cannot learn which codes exist. |
| 32 | How does the owner get the printed codes? | They are shown once after generation and can be downloaded as a CSV in the browser. They are never stored in plain text. | A leaked database does not reveal usable codes. |
| 33 | Can a reward be deleted? | No, it can only be hidden. Stock can be changed at any time. | Past claims keep pointing at a real reward. |
| 34 | Where does the price of a reward come from? | Always from the database at the moment of the claim | The customer cannot change it in their browser. |

## Known limitations

- Codes visible inside a box can be read without buying the product.
- There is no email verification and no password reset.
- The register page tells a visitor when an email is already registered.
- Failed customer logins and admin login attempts are not rate limited. Only code entries are.
- Sessions have no idle timeout.
- Behind a shared network, many customers can share one IP address, so one person's mistakes can lock out others on the same network.
- Changing a reward's stock does not affect claims that are already pending.
- There is a single admin account and no audit trail of admin actions.
- SQLite suits a small factory, not very large traffic.
- A production version would need HTTPS and database backups.