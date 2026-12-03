<!-- Document this section. -->
## My system: AnunsyoTanaw: Ad Space Rental

<!-- Explain the project or usage. -->
**Developer:** Elton John Estoso (BSIT-3C)

<!-- Document this section. -->
### The problem in my own words
<!-- Explain the project or usage. -->
The municipality rents advertising spaces on waiting sheds and on the public market wall, but currently keeps reservations in a paper calendar. Because there is no shared way to check reservations, different advertisers can be assigned the same space for the same dates. This system will organize the spaces, bookings, and payments, and prevent conflicting reservations.

<!-- Document this section. -->
### Roles
<!-- Display project information. -->
| Role | What they can do |
<!-- Display project information. -->
| --- | --- |
<!-- Display project information. -->
| Sales staff | Manage ad spaces, confirm bookings, and record payments. |
<!-- Display project information. -->
| Advertiser | Request bookings and view only their own bookings. |

<!-- Document this section. -->
### Resources (my database tables)
<!-- Display project information. -->
| Resource | Fields |
<!-- Display project information. -->
| --- | --- |
<!-- Display project information. -->
| Users (login and roles) | id, full_name, email, password_hash, role, created_at |
<!-- Display project information. -->
| Ad spaces | id, location, size, monthly_rate, status |
<!-- Display project information. -->
| Bookings | id, advertiser_id, ad_space_id, start_date, end_date, fee, status, created_at |
<!-- Display project information. -->
| Payments | id, booking_id, amount, paid_at, payment_method |

<!-- Document this section. -->
### Key feature
<!-- Explain the project or usage. -->
A booking must be rejected when its dates overlap another booking for the same ad space, and its fee must be calculated from the number of months booked. PHP must enforce these checks so they cannot be bypassed by skipping the React interface.

<!-- Document this section. -->
### Rules
<!-- Explain a project requirement or step. -->
1. Sales staff can create, view, update, and delete ad spaces; advertisers and sales staff can view ad spaces.
<!-- Explain a project requirement or step. -->
2. Advertisers can request bookings and view only their own bookings; sales staff can view, update, confirm, and delete bookings.
<!-- Explain a project requirement or step. -->
3. A booking period must have valid dates, and its end date must be on or after its start date.
<!-- Explain a project requirement or step. -->
4. A booking can only use an available ad space and cannot overlap a requested or confirmed booking for the same space; the API returns HTTP 409 when this rule is broken.
<!-- Explain a project requirement or step. -->
5. The booking fee is calculated by PHP from the ad space's monthly rate multiplied by every calendar month touched by the booking dates; clients cannot choose the fee.
<!-- Explain a project requirement or step. -->
6. Only sales staff can create, update, or delete payments; advertisers can view payments belonging to their own bookings.
<!-- Explain a project requirement or step. -->
7. A payment must be greater than zero and cannot be recorded for a cancelled booking.

<!-- Document this section. -->
## API (Activity 4)

<!-- Explain the project or usage. -->
The PHP API is in `api/`. All resource endpoints use the login session and enforce roles server-side.

<!-- Display project information. -->
| Endpoint | Methods | Access |
<!-- Display project information. -->
| --- | --- | --- |
<!-- Display project information. -->
| `login.php` | GET, POST, DELETE | Check session, log in, log out |
<!-- Display project information. -->
| `ad_spaces.php` | GET, POST, PUT, DELETE | Both roles can view; sales staff manage |
<!-- Display project information. -->
| `bookings.php` | GET, POST, PUT, DELETE | Advertisers request/view their own; sales staff manage and confirm |
<!-- Display project information. -->
| `payments.php` | GET, POST, PUT, DELETE | Advertisers view their own; sales staff manage |

<!-- Explain the project or usage. -->
Send JSON in POST/PUT requests. For example, log in with `POST /api/login.php` and
<!-- Explain the project or usage. -->
`{"email":"staff@example.test","password":"demo123"}`. Local sample accounts:

<!-- Explain a project requirement or step. -->
- Sales staff: `staff@example.test` / `demo123`
<!-- Explain a project requirement or step. -->
- Advertiser: `advertiser1@example.test` / `demo123`
<!-- Explain a project requirement or step. -->
- Advertiser: `advertiser2@example.test` / `demo123`

<!-- Explain the project or usage. -->
Booking requests supply `ad_space_id`, `start_date`, and `end_date`; the server
<!-- Explain the project or usage. -->
calculates the fee using the monthly rate and each calendar month touched. A
<!-- Explain the project or usage. -->
date overlap with a requested or confirmed booking returns HTTP 409. The test
<!-- Explain the project or usage. -->
requests in `database.sql` include one expected pass and one expected conflict.

<!-- Document this section. -->
## Frontend (Activity 5)

<!-- Explain the project or usage. -->
For local development, open two terminals in `frontend/`: run `npm run api` in
<!-- Explain the project or usage. -->
one to serve the PHP API, then `npm run dev` in the other to start React. The
<!-- Explain the project or usage. -->
API server uses `api/config.local.php` and the local MySQL database. Before
<!-- Explain the project or usage. -->
pushing frontend changes, run `npm run build` in `frontend/` and include the
<!-- Explain the project or usage. -->
generated `frontend/dist/` files; the deployed server serves those built files.
<!-- Explain the project or usage. -->
The login page displays a sample account for each role:

<!-- Explain a project requirement or step. -->
- Sales staff: `staff@example.test` / `demo123`
<!-- Explain a project requirement or step. -->
- Advertiser: `advertiser1@example.test` / `demo123`

<!-- Explain the project or usage. -->
Both accounts are seeded by `database.sql`. Include these demo credentials in
<!-- Explain the project or usage. -->
the pull request description so reviewers can sign in to staging.

<!-- Document this section. -->
## Postman testing and screenshot evidence

<!-- Explain the project or usage. -->
Import `postman/AnunsyoTanaw-Rule-Coverage.postman_collection.json` into Postman.
<!-- Explain the project or usage. -->
It contains passing and failing tests for the seven numbered rules. The
<!-- Explain the project or usage. -->
collection logs in with the required role before each protected request. The
<!-- Explain the project or usage. -->
optional screenshot evidence is in [evidence/postman/](./evidence/postman/).


