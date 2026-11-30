# Architecture

## Stack and reasons

| Choice | Reason | Trade-off |
| --- | --- | --- |
| PHP 8 without a framework | Runs on a standard XAMPP install and cheap hosting; every line can be explained | Routing, CSRF and session handling are written by hand |
| MariaDB with InnoDB | Transactions, row locks, unique and foreign keys protect single use | Needs a database server |
| PDO with real prepared statements | Blocks SQL injection | Slightly more verbose |
| Server-rendered pages, little JavaScript | Fast on cheap phones, one codebase, strict Content Security Policy | Pages reload on each action |
| Own small test runner | No Composer needed on the demo machine | Fewer features than PHPUnit |

## Components

```mermaid
flowchart LR
    C[Customer browser] --> F
    O[Owner browser] --> F
    F[public/index.php] --> A[App: headers, session, CSRF, role check]
    A --> K[Controllers]
    K --> S[Services: all business rules]
    K --> V[Views]
    S --> D[(MariaDB)]
    K --> D
```

Rules that change money-like data live in `src/Services`, so the web pages, the
demo seeder and the tests all use the same code. Controllers read directly from
the database only to list records (and to block or unblock a customer).

## Data model

```mermaid
erDiagram
    users ||--o{ claims : makes
    users ||--o{ claim_attempts : tries
    users ||--o{ redemptions : requests
    users ||--o{ points_ledger : owns
    users ||--o{ audit_log : "acts (owner)"
    products ||--o{ batches : "produced in"
    batches ||--|{ codes : contains
    codes ||--o| claims : "claimed by at most one"
    claims ||--o| points_ledger : credits
    rewards ||--o{ redemptions : "chosen in"
    redemptions ||--|{ points_ledger : "charges and refunds"

    users {
        int id PK
        enum role "owner or customer"
        string email UK
        string phone UK
        string password_hash
        enum status "active or blocked"
    }
    products {
        int id PK
        string sku UK
        int points_per_box
    }
    batches {
        int id PK
        int product_id FK
        string batch_no UK
        enum status "draft, active, voided"
        date expires_on
    }
    codes {
        int id PK
        int batch_id FK
        char code_hash UK "HMAC-SHA256"
        char code_hint "last 4"
        enum status "unused, claimed, void"
        int claimed_by FK
    }
    claims {
        int id PK
        int code_id FK, UK
        int user_id FK
        int points
        enum status "approved, pending, rejected"
        string flag_reason
    }
    points_ledger {
        bigint id PK
        int user_id FK
        int delta
        enum entry_type "claim, redemption, refund, adjustment"
        int claim_id UK
        int redemption_id FK
    }
    rewards {
        int id PK
        int points_cost
        int stock
    }
    redemptions {
        int id PK
        char voucher_code UK
        char request_token UK
        enum status "requested, fulfilled, cancelled"
    }
    claim_attempts {
        bigint id PK
        int user_id FK
        string ip_address
        string outcome
    }
```

`login_attempts` (email, network, time) stands alone and drives sign-in limits.

## How a claim works

```mermaid
sequenceDiagram
    participant U as Customer
    participant W as App
    participant DB as MariaDB
    U->>W: POST /claim (code, CSRF token)
    W->>DB: BEGIN, lock customer row
    W->>DB: count recent wrong codes
    alt too many
        W->>DB: log rate_limited, COMMIT
        W-->>U: wait 15 minutes
    else allowed
        W->>DB: find HMAC(code), lock batch then code
        alt unknown, used, void, inactive or expired
            W->>DB: log reason, COMMIT
            W-->>U: refused
        else usable
            W->>DB: apply daily limit and review rules
            W->>DB: UPDATE code WHERE status = unused
            W->>DB: INSERT claim, and ledger row if approved
            W->>DB: COMMIT
            W-->>U: points added, or held for review
        end
    end
```

## Code lifecycle

```mermaid
stateDiagram-v2
    [*] --> unused: batch created (refused while draft)
    unused --> claimed: valid claim in an active batch
    unused --> void: batch or single code voided
    claimed --> void: owner rejects a held claim
```

## Concurrency

| Risk | Protection |
| --- | --- |
| Two people claim one code at once | Code row lock, `WHERE status = 'unused'`, `UNIQUE(claims.code_id)` |
| Parallel guesses slip past the limit | Customer row is locked before attempts are counted |
| A balance spent twice | Customer row lock around balance check and charge |
| Last reward sold twice | Reward row lock; `stock` is unsigned |
| Double click or resend | `UNIQUE(redemptions.request_token)` |
| Double refund or double credit | Unique keys on `points_ledger` |
| Owner's old form overwrites stock | Save refused if stock changed since the page loaded |
| Deadlock | Consistent lock order and up to 3 retries |

The connection uses `READ COMMITTED`, so a sum read after waiting for a lock
includes what the other transaction just committed.

## Security

| Threat | Measure |
| --- | --- |
| Database theft | Codes stored as HMAC with a secret outside the database; passwords with `password_hash` |
| SQL injection | Prepared statements |
| Cross-site scripting | All output escaped; Content Security Policy without inline scripts |
| Cross-site request forgery | Token on every POST; SameSite cookie |
| Session theft or fixation | HttpOnly cookie, new ID at sign-in, 30-minute idle timeout |
| Wrong role | Role checked per route; customer queries filtered by their own ID |
| Code in server logs | QR links put the code after `#`, which browsers do not send |
| Exposed files | Only `public/` is served; `.htaccess` guards the XAMPP folder setup |
| Spreadsheet formulas in CSV | Risky cells are prefixed |

## Known limits

- Network-based rules can be avoided by changing networks, and requests from
  different accounts arriving together can each pass the network check.
- Someone on a shared network can trigger the network lockout for others for 15 minutes.
- Sign-in limits are not row-locked, so a parallel burst can exceed them slightly.
- Without OTP, one person can create several accounts with different numbers.
- PHP's built-in server is for local use only. Real deployment needs Apache or
  Nginx with HTTPS and a database user with limited rights.
