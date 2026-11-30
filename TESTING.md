# Testing

## Automated tests

Run `test.bat`, or `php tests/run.php`, with MySQL running.

**Result on 30 November 2026: 49 of 49 passed** (PHP 8.3.6, MariaDB 10.11.14, Linux).

| File | Tests | Covers |
| --- | --- | --- |
| `CodeTest.php` | 3 | Code format, input clean-up, hashing |
| `ClaimTest.php` | 20 | Single use, inactive, voided and expired codes, lockouts, review rules, approval, parallel claims |
| `RewardTest.php` | 10 | Redemption, stock, double submit, refunds, parallel spending, stale owner form, levels |
| `AuthTest.php` | 5 | Registration, duplicates, validation, sign-up and sign-in limits |
| `WebTest.php` | 10 | Security headers, role access, CSRF, session ID change, blocking, escaping, hostile input, private files, CSV safety |
| `AppTest.php` | 1 | Every controller loads and every route is valid |

All PHP files also parse, and the application classes load, on PHP 8.0.30 (the
oldest supported version). The full tests were not run on 8.0.

Parallel tests start real separate PHP processes. They were checked by removing
a row lock on purpose and confirming a failure (see `AI_LOG.md`, entry 3).
Timing decides whether a race appears, so such a check can occasionally miss.

## Manual test plan

Start from fresh demo data (`setup.bat --fresh`). Logins and codes are in
`storage/`. "Linux" is the result of a scripted Chromium run on the build
machine, using both the built-in server and an Apache subfolder. Fill in the
last column on your Windows machine.

| # | Steps | Expected | Linux | XAMPP |
| - | --- | --- | --- | --- |
| 1 | Signed out, open `/claim#code=` plus a valid code, then sign in as Asha | Code is already filled in | Pass | |
| 2 | Press "Add points" | Green stamp, balance rises | Pass | |
| 3 | Enter the same code again | "You have already used this code" | Pass | |
| 4 | Enter the "already claimed", "not activated" and "voided" codes | Same general refusal | Pass | |
| 5 | Enter the expired code | Expiry date shown | Pass | |
| 6 | Redeem a reward | Voucher code shown | Pass | |
| 7 | As a customer open `/owner` | "You cannot open this page" | Pass | |
| 8 | Register a new account | Arrives at the claim page | Pass | |
| 9 | Owner: reject a held claim without a note | Asked for a reason | Pass | |
| 10 | Owner: approve one claim, reject one with a note | Points added; code blocked | Pass | |
| 11 | Owner: mark a redemption handed over | Moves out of the queue | Pass | |
| 12 | Create a batch of 6, download CSV, open labels | 6 codes and 6 QR labels | Pass | |
| 13 | Activate, choose "Done", reopen labels | Codes are no longer available | Pass | |
| 14 | Check a claimed code | Product, batch and customer shown | Pass | |
| 15 | Save a product; adjust a customer's points | Success messages | Pass | |
| 16 | Resize to 375 px and visit main pages | No sideways page scroll, tables readable | Pass | |
| 17 | Decode the QR codes from a label screenshot | Link holds the printed code | Pass (3 decoded) | |
| 18 | In the Apache folder setup request `.env`, `.git/config`, `storage/`, `src/` | 403 or 404 | Pass | |
| 19 | Stop the database and open a page | Message to start MySQL | Pass | |
| 20 | Enter five wrong codes, then a valid one | Locked for 15 minutes | Automated test only | |
| 21 | Print labels on paper and scan with a phone | Claim page opens with the code | Not run | |
| 22 | `setup.bat`, `start.bat` and `test.bat` on Windows | Work as in README | Not run | |
