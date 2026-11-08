# My system: SineLumina: Film Society Seat Booking

**Developer:** Sander Cañete (BSIT-3B)

### The problem in my own words

The LCC Film Society uses a paper seat plan to reserve seats for movie screenings. Sometimes people cannot see which seats are available, especially when they want to sit with their friends. SineLumina will make booking easier by allowing viewers to choose their seats online and see which seats are already taken.

### Roles

| Role | What they can do |
|---|---|
| Organizer | Manage screenings, seats, and bookings. Can also cancel any booking. |
| Viewer | View screenings, choose and book up to four seats per screening, and cancel their own bookings. |

### Resources (my database tables)

| Resource | Fields |
|---|---|
| Users | id, name, email, password, role |
| Screenings | id, movie_title, date, time, description |
| Seats | id, row, seat_number |
| Bookings | id, user_id, screening_id, seat_id, booking_date |

### Key feature

The system will show a seat map where viewers can see which seats are available and which are already booked. It will refresh every few seconds and prevent two people from booking the same seat, with PHP and MySQL checking the booking to make sure each seat is only reserved once per screening.

### Rules (who can do what)

- Organizers can create, view, update, and delete screenings, seats, and bookings.
- Viewers can book up to four seats per screening.
- Viewers can only cancel their own bookings.
- Organizers can cancel any booking.
- A seat can only be booked once per screening.
- Users must log in before using the system.
- Each user can only access features allowed for their role.
- The system will use search and pagination to make records easier to find.