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
| Ad spaces | id, location, size, monthly_rate |
| Bookings | id, advertiser_id, ad_space_id, start_date, end_date, fee, status |
| Payments | id, booking_id, amount, paid_at, payment_method |

### Key feature
A booking must be rejected when its dates overlap another booking for the same ad space, and its fee must be calculated from the number of months booked. PHP must enforce these checks so they cannot be bypassed by skipping the React interface.

### Rules (who can do what)
- Sales staff can create, edit, and delete ad spaces.
- Advertisers can request bookings and see only their own bookings; sales staff can confirm bookings.
- A booking cannot overlap another booking for the same ad space, and the fee is calculated from its booking period.
- Sales staff can record payments for bookings.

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

Postman booking-rule checks (log in as `advertiser2@example.test` first):

- Expected pass: `POST /api/bookings.php` with
  `{"ad_space_id":1,"start_date":"2027-02-01","end_date":"2027-02-28"}` returns
  HTTP 201 and a calculated fee of `1500.00`.
- Expected fail: `POST /api/bookings.php` with
  `{"ad_space_id":1,"start_date":"2027-01-15","end_date":"2027-02-14"}` returns
  HTTP 409 because it overlaps the confirmed sample booking.
