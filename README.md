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
