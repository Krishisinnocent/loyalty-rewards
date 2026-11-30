# BoxPoints: customer loyalty rewards for a box-packed product factory

Customers find a unique code inside each box, add it to their account and spend
the points on rewards. The factory owner creates the codes, reviews unusual
claims, hands over rewards and watches for fraud.

**Deployed link:** not deployed. The app runs locally with XAMPP (steps below).

## What it does

| Requirement | How it is handled |
| --- | --- |
| Proof of purchase | A unique 12-character code (and QR label) sealed inside each box |
| No code reuse | Row lock, conditional update and a `UNIQUE` key on `claims.code_id` |
| Fraud prevention | Hashed codes, batch activation and voiding, expiry, rate limits, review queue, account blocking |
| Owner views and manages | Dashboard, claim review, redemptions, products, rewards, batches, customers |
| Owner monitors | 14-day chart, claim rate per product, fraud monitor, activity log, CSV export |

Customer features: sign-up, claim by QR or typing, balance, Bronze / Silver /
Gold levels, reward catalogue, vouchers and full points history.

## Tech stack

PHP 8.0+ (no framework, no Composer), MariaDB / MySQL through PDO, HTML, CSS and
plain JavaScript. Fonts and the QR library are included, so it works offline.
Reasons are in [ARCHITECTURE.md](ARCHITECTURE.md).

## Setup on Windows with XAMPP

1. Install XAMPP with PHP 8.0 or newer.
2. Open the XAMPP Control Panel and start **MySQL**.
3. Put this folder anywhere, for example `C:\projects\loyalty-rewards`.
4. Double-click **`setup.bat`**. It creates `.env`, the database
   `loyalty_rewards`, the tables and demo data, then prints the demo logins.
5. Double-click **`start.bat`** and keep its window open.
6. Open <http://localhost:8080>.

Without the batch files:

```
php database/setup.php --demo
php -S localhost:8080 -t public public/router.php
```

If MySQL has a root password, set `DB_PASS` in `.env` and run setup again.
To erase everything and reload the demo data: `setup.bat --fresh`.

## Links

| Page | URL |
| --- | --- |
| Home | <http://localhost:8080/> |
| Sign in | <http://localhost:8080/login> |
| Create account | <http://localhost:8080/register> |
| Customer: claim a box | <http://localhost:8080/claim> |
| Customer: rewards | <http://localhost:8080/rewards> |
| Customer: history | <http://localhost:8080/history> |
| Owner: overview | <http://localhost:8080/owner> |
| Owner: claims | <http://localhost:8080/owner/claims> |
| Owner: redemptions | <http://localhost:8080/owner/redemptions> |
| Owner: batches and codes | <http://localhost:8080/owner/batches> |
| Owner: products | <http://localhost:8080/owner/products> |
| Owner: rewards | <http://localhost:8080/owner/rewards> |
| Owner: customers | <http://localhost:8080/owner/customers> |
| Owner: fraud monitor | <http://localhost:8080/owner/security> |
| Owner: activity log | <http://localhost:8080/owner/activity> |

## Demo accounts and codes

Setup writes two local files, which Git ignores:

- `storage/demo-accounts.txt`: owner and customer emails and passwords
- `storage/demo-codes.txt`: unused codes, plus codes that must be refused

Passwords are generated on your machine, so none are stored in the repository.

## Running inside XAMPP Apache instead

Use this if your Apache already listens on port 8080.

1. Copy the folder to `C:\xampp\htdocs\loyalty-rewards`.
2. In `.env`, set `APP_URL=http://localhost:8080/loyalty-rewards` (used in QR labels).
3. Run `setup.bat`, then start Apache and MySQL. Do not run `start.bat`.
4. Open <http://localhost:8080/loyalty-rewards/>. Add the same prefix to every link above.

The root `.htaccess` sends requests into `public/`. It needs `mod_rewrite` and
`AllowOverride All`, which XAMPP enables by default.

## phpMyAdmin

Start Apache and MySQL and open <http://localhost/phpmyadmin> (or
<http://localhost:8080/phpmyadmin> if Apache is on 8080), then choose
`loyalty_rewards`. The table definitions are in `database/schema.sql`. Use
`setup.bat` rather than importing by hand, because accounts and code hashes
depend on the secret key in your `.env`.

## Tests

Start MySQL, then double-click `test.bat` or run `php tests/run.php`. The tests
use a separate database, `loyalty_rewards_test`, and remove it afterwards.
Results and the manual test plan are in [TESTING.md](TESTING.md).

## Troubleshooting

| Problem | Fix |
| --- | --- |
| "The database is not reachable" | Start MySQL in XAMPP and run `setup.bat` |
| Port 8080 | If Apache uses it, follow "Running inside XAMPP Apache", or change the port in `start.bat` and `APP_URL` |
| `php` not found | XAMPP is not in `C:\xampp`; edit the path in the `.bat` files |
| "Too many wrong codes" | The lockout is working. Wait 15 minutes or reset with `setup.bat --fresh` |
| Claim shows "Held for review" | A fraud rule matched. Approve it as the owner. See thresholds in `.env` |
| Scanning with a phone | Put the PC's network address in `APP_URL`, run `php -S 0.0.0.0:8080 -t public public/router.php`, use only on a trusted network |

## Project layout

```
public/       front controller, CSS, JavaScript, fonts (the only web-visible folder)
src/Services  business rules: codes, batches, claims, points, rewards, sign-in
src/Controllers, src/Support   web requests, sessions, database
views/        page templates
database/     schema, setup script, demo data
tests/        automated tests
storage/      local logs and demo files (not committed)
```

## Third-party files

Barlow and IBM Plex Mono fonts (SIL Open Font License, copies in
`public/assets/fonts`) and
[qrcode-generator](https://github.com/kazuhikoarase/qrcode-generator) by
Kazuhiko Arase (MIT, notice in the file header).
