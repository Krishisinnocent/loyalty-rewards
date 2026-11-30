# AI log

**Tool:** Claude (Anthropic), working in a Linux workspace with PHP 8.3 and
MariaDB 10.11.

**How it was directed:** an opening prompt with the assignment PDF, sent again
later the same day, when the AI reviewed and finished the existing build. The AI
made the design choices, wrote the code and ran its own checks. In entries 2 to 9
the "interaction" is a step or check by the AI, and the mistakes were noticed by
those checks. Changes I direct afterwards go in the last section.

## 1. Opening prompt

> "i got a php assignment and here's are my assignment details, i have XAMPP,
> phpmyadmin, mysql, so complete my assignment precisely give me better ui, ux
> and localhost:8080 links to test and all included in zip folder"

Result: plain PHP and MariaDB (fits XAMPP), per-box codes as proof of purchase,
a review queue for suspicious claims and a points ledger. Choices are recorded
in `ASSUMPTIONS.md`.

## 2. Wrong: demo data would have locked its own test account

- **What the AI wrote:** the first seeder made the customer "Ravi" guess wrong
  codes and later claim a real one. After five wrong codes that claim would be
  refused. It also contained an `UPDATE` statement that changed nothing.
- **How it was noticed:** rereading the file before running it.
- **Fix:** a separate account (Karan) does the guessing, Ravi's claim happens in
  the normal history, and the useless statement was removed.

## 3. Wrong: a concurrency test that could not fail

- **What the AI wrote:** "simultaneous redemptions cannot overspend a balance".
  All 37 tests passed.
- **How it was noticed:** the AI removed the customer row lock on purpose and ran
  the tests again. They still passed. All requests asked for the same reward, so
  the reward row lock hid the missing customer lock. The parallel processes also
  did not reliably start together.
- **Fix:** each request now asks for a different reward, and workers wait at a
  barrier before starting. With the lock removed, this test then failed in 5 of
  5 runs. The parallel guessing test, checked the same way, failed in 4 of 5, so
  race tests lower risk but do not prove its absence.
- **Commit:** `test: service tests including parallel claim and redemption races`

## 4. Wrong: the owner dashboard crashed

- **What the AI wrote:** `OwnerController::audit()` for the activity log, while
  the base class already had `audit($action, $details)`.
- **How it was noticed:** `php -l` reported no errors, but the browser run got
  HTTP 500 on `/owner`; the server log showed a fatal "declaration must be
  compatible" error.
- **Fix:** renamed to `activityLog()` and added a test that loads every
  controller and checks every route.
- **Commit:** `fix: owner dashboard crashed because audit() clashed with the base controller`

## 5. Wrong: wording and phone layouts

- **What the AI wrote:** ledger notes built as product name plus "box", and wide
  tables that scrolled sideways on phones.
- **How it was noticed:** screenshots at 375 px. History read "Steel lunch box
  box", points columns were cut off, the chart hid today and the owner menu hid
  the current page. An automatic overflow check had reported no problem.
- **Fix:** new wording, rows shown as cards on phones, chart and menu scrolled to
  the relevant place.
- **Commits:** `fix: history showed doubled words...`, `fix: readable tables...`

## 6. Wrong: an owner's save could undo a redemption

- **What the AI wrote:** the reward form saved whatever stock figure it was
  loaded with.
- **How it was noticed:** code review after the tests passed. A script confirmed
  it: form opened at stock 3, one customer redeemed, owner saved a description,
  stock was 3 again instead of 2.
- **Fix:** the form sends the stock it showed; the save is refused if it has
  changed. A test covers it.
- **Commit:** `fix: editing a reward could silently undo a customer's redemption`

## 7. Wrong: claim review locked more than it should

- **What the AI wrote:** `SELECT ... FOR UPDATE` across claims, codes, batches
  and products, which did not match the lock order used elsewhere.
- **How it was noticed:** while writing the concurrency table in
  `ARCHITECTURE.md`.
- **Fix:** lock only the claim row and read the product name separately.
- **Commit:** `refactor: claim review locks only the claim row`

## 8. Decision: do not depend on XAMPP's database settings

XAMPP's SQL mode can be more lenient than the test server's, so invalid values
might be silently changed. The connection now sets strict mode itself.

## 9. Wrong: phone layouts that had already been marked as passing

- **What the AI wrote:** on phones, "Sign out" and the "All" tab wrapped onto
  extra lines, and three summary figures left an empty grey box. The manual test
  for 375 px was marked as passed, because it only looked for sideways scrolling
  and unreadable tables.
- **How it was noticed:** when the prompt was sent again, the AI took new
  screenshots of every page and looked at them.
- **Fix:** CSS only. "Sign out" sits beside the logo, tabs are tighter and the
  summary boxes stretch to fill the row.
- **Also checked:** all PHP files parse and the app classes load on PHP 8.0.30.
  Removing the customer lock made the race test of entry 3 fail in 4 of 5 runs.
- **Commit:** `fix: tidier phone layout for the header, tabs and summary figures`

## My own interactions

Add entries here for what you ask, check or change yourself: the prompt, what
came back, how you verified it, and what you corrected.
