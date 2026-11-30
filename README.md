## My system: AnunsyoTanaw: Ad Space Rental

**Developer:** Elton John Estoso (BSIT-3C)

### The problem in my own words
The municipality rents advertising spaces on waiting sheds and on the public market wall, but currently keeps reservations in a paper calendar. Because there is no shared way to check reservations, different advertisers can be assigned the same space for the same dates. This system will organize the spaces, bookings, and payments, and prevent conflicting reservations.

### Roles
| Role | What they can do |
| --- | --- |
| Sales staff | Manage ad spaces, confirm bookings, and record payments. |
| Advertiser | Request bookings and view only their own bookings. |

### Resources (my database tables)
| Resource | Fields |
| --- | --- |
| Users (login and roles) | id, full_name, email, password_hash, role, created_at |
| Ad spaces | id, location, size, monthly_rate, status |
| Bookings | id, advertiser_id, ad_space_id, start_date, end_date, fee, status, created_at |
| Payments | id, booking_id, amount, paid_at, payment_method |

### Key feature
A booking must be rejected when its dates overlap another booking for the same ad space, and its fee must be calculated from the number of months booked. PHP must enforce these checks so they cannot be bypassed by skipping the React interface.

### Rules
1. Sales staff can create, view, update, and delete ad spaces; advertisers and sales staff can view ad spaces.
2. Advertisers can request bookings and view only their own bookings; sales staff can view, update, confirm, and delete bookings.
3. A booking period must have valid dates, and its end date must be on or after its start date.
4. A booking can only use an available ad space and cannot overlap a requested or confirmed booking for the same space; the API returns HTTP 409 when this rule is broken.
5. The booking fee is calculated by PHP from the ad space's monthly rate multiplied by every calendar month touched by the booking dates; clients cannot choose the fee.
6. Only sales staff can create, update, or delete payments; advertisers can view payments belonging to their own bookings.
7. A payment must be greater than zero and cannot be recorded for a cancelled booking.

## API (Activity 4)

The PHP API is in `api/`. All resource endpoints use the login session and enforce roles server-side.

| Endpoint | Methods | Access |
| --- | --- | --- |
| `login.php` | GET, POST, DELETE | Check session, log in, log out |
| `ad_spaces.php` | GET, POST, PUT, DELETE | Both roles can view; sales staff manage |
| `bookings.php` | GET, POST, PUT, DELETE | Advertisers request/view their own; sales staff manage and confirm |
| `payments.php` | GET, POST, PUT, DELETE | Advertisers view their own; sales staff manage |

Send JSON in POST/PUT requests. For example, log in with `POST /api/login.php` and
`{"email":"staff@example.test","password":"demo123"}`. Local sample accounts:

- Sales staff: `staff@example.test` / `demo123`
- Advertiser: `advertiser1@example.test` / `demo123`
- Advertiser: `advertiser2@example.test` / `demo123`

Booking requests supply `ad_space_id`, `start_date`, and `end_date`; the server
calculates the fee using the monthly rate and each calendar month touched. A
date overlap with a requested or confirmed booking returns HTTP 409. The test
requests in `database.sql` include one expected pass and one expected conflict.

## Frontend (Activity 5)

For local development, open two terminals in `frontend/`: run `npm run api` in
one to serve the PHP API, then `npm run dev` in the other to start React. The
API server uses `api/config.local.php` and the local MySQL database. Before
pushing frontend changes, run `npm run build` in `frontend/` and include the
generated `frontend/dist/` files; the deployed server serves those built files.
The login page displays a sample account for each role:

- Sales staff: `staff@example.test` / `demo123`
- Advertiser: `advertiser1@example.test` / `demo123`

Both accounts are seeded by `database.sql`. Include these demo credentials in
the pull request description so reviewers can sign in to staging.

## Postman testing and screenshot evidence

Import `postman/AnunsyoTanaw-Rule-Coverage.postman_collection.json` into Postman.
It contains passing and failing tests for the seven numbered rules. The
collection logs in with the required role before each protected request. The
optional screenshot evidence is in [evidence/postman/](./evidence/postman/).
