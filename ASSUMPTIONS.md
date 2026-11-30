# Assumptions

The brief leaves most of the design open. Each gap, the choice made and why.

## Business

| # | Gap | Choice | Why, and what was rejected |
| - | --- | --- | --- |
| 1 | Who uses the system | One owner account and many customers | The brief names a single owner. Staff roles would add permissions nobody asked for. |
| 2 | Where it runs | A web app, responsive for phones | Customers need no installation. A mobile app costs more to build and distribute. |
| 3 | Sales channel | The factory sells through shops and has no per-sale data | So proof must travel with the box. Invoice upload would need manual checking and is easy to edit. |
| 4 | Market | India: 10-digit mobile numbers, Asia/Kolkata time | Assumed from the context of the assignment. Both are one-line changes. |
| 5 | Language | English only | Translation can be added to the templates later. |

## Proof of purchase

| # | Gap | Choice | Why, and what was rejected |
| - | --- | --- | --- |
| 6 | How purchase is proved | A unique code inside the sealed box, under a scratch strip, with a QR label | One code per box, works through any shop. A shared product barcode proves nothing; serial numbers can be guessed. |
| 7 | Code format | 12 random characters from 31 (no 0, O, 1, I, L) | About 7.9 x 10^17 values, and easy to read. Sequential codes were rejected. |
| 8 | Does possession equal purchase | Yes | Software cannot tell who paid. Sealing the code inside the box limits this. A receipt check could be added for high-value rewards. |
| 9 | Printing | The owner prints labels or sends the CSV to a printer once, at batch creation | Only hashes are stored, so lost codes cannot be reprinted: void the batch and make a new one. Storing codes reversibly was rejected. |
| 10 | When codes start working | Only after the owner activates the batch | Labels stolen before dispatch are worthless. |
| 11 | Expiry | The owner picks a date per batch (default one year) | Limits the open points liability. Valid through the end of that day. |

## Fraud rules (all thresholds are in `.env`)

| # | Rule | Choice | Why |
| - | --- | --- | --- |
| 12 | Wrong codes | 5 per account or 20 per network in 15 minutes locks claiming | Allows typing mistakes, stops guessing. |
| 13 | Many boxes | After 5 in 24 hours, further claims are held; 20 is the maximum | A family may buy several. A hold is kinder than a refusal. |
| 14 | Shared network | The third account claiming from one IP in 24 hours is held | Homes and mobile networks share addresses, so hold, never block. |
| 15 | Correct code after guessing | Held if 3 or more wrong codes came just before | A common sign of someone trying codes. |
| 16 | Error messages | Unknown, used by others, inactive and voided codes give the same message | A guesser learns nothing. Own repeat and expiry get specific messages to help honest customers. The owner sees the exact reason. |
| 17 | Rejected claim | The code is voided and a reason is required | Stops the same code being tried again. |
| 18 | Voided batch | Unused codes stop; approved points stay; held claims remain for the owner to decide | Honest customers who claimed earlier are not penalised. |
| 19 | Identity | One account per email and per mobile; no OTP | OTP needs a paid SMS service and API keys. It is the first thing to add before real use. |
| 20 | Sign-in | 5 failures per account and network, 20 per network, in 15 minutes | Slows password guessing. |
| 21 | Sign-up | 10 new accounts per network per day | Slows account farming without blocking a household. |

## Points and rewards

| # | Gap | Choice | Why |
| - | --- | --- | --- |
| 22 | Value of a box | Set per product; a change affects future claims only | Past claims keep the value promised at the time. |
| 23 | Balance | Sum of an append-only ledger | Every point is traceable. A stored balance can drift. |
| 24 | Points expiry and transfer | Points do not expire and cannot be transferred | Simpler for customers; transfer would help fraud rings. |
| 25 | Redeeming | Points are taken at once and the customer gets a voucher to collect the reward at the factory outlet | No delivery or payment system is needed. Cancelling returns points and stock. |
| 26 | Levels | Bronze, Silver (500) and Gold (1500) from points earned by boxes | Spending does not lower a level. Levels are recognition only, with no multiplier. |
| 27 | Manual corrections | The owner may add or remove points with a reason, never below zero | Needed for support; logged. |

## Not included

Password reset and email verification (no mail server), OTP, online delivery,
multiple staff roles, and HTTPS (required before any real deployment).
