-- SineLumina: Film Society Seat Booking
-- Developer: Sander Cañete (BSIT-3B)
-- Activity #3: database.sql
-- ============================================================
-- The server imports this file into YOUR database whenever it
-- changes, so this file only contains tables and sample data.
-- ============================================================

-- Drop in order: child tables first, parent tables last
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS seats;
DROP TABLE IF EXISTS screenings;
DROP TABLE IF EXISTS users;

-- ------------------------------------------------------------
-- USERS (login + role)
-- Passwords are bcrypt hashes. Verify with password_verify() in PHP.
-- ------------------------------------------------------------
CREATE TABLE users (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(100) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  role       ENUM('organizer','viewer') NOT NULL DEFAULT 'viewer',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- SCREENINGS (movies being shown)
-- ------------------------------------------------------------
CREATE TABLE screenings (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  movie_title    VARCHAR(150) NOT NULL,
  screening_date DATE NOT NULL,
  screening_time TIME NOT NULL,
  description    TEXT NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- SEATS (the seat plan, shared by every screening)
-- Each row/number pair exists only once.
-- ------------------------------------------------------------
CREATE TABLE seats (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  seat_row    CHAR(1) NOT NULL,
  seat_number TINYINT UNSIGNED NOT NULL,
  UNIQUE KEY uq_seat (seat_row, seat_number)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- BOOKINGS (one row = one seat reserved for one screening)
-- RULE: a seat can only be booked once per screening.
-- The UNIQUE key below makes MySQL itself refuse a double booking,
-- even if two people click at the same moment.
-- PHP still checks first so it can return a friendly 409 message.
-- Cancelling a booking deletes its row, which frees the seat.
-- ------------------------------------------------------------
CREATE TABLE bookings (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id      INT UNSIGNED NOT NULL,
  screening_id INT UNSIGNED NOT NULL,
  seat_id      INT UNSIGNED NOT NULL,
  booking_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_screening_seat (screening_id, seat_id),
  CONSTRAINT fk_booking_user      FOREIGN KEY (user_id)      REFERENCES users(id)      ON DELETE CASCADE,
  CONSTRAINT fk_booking_screening FOREIGN KEY (screening_id) REFERENCES screenings(id) ON DELETE CASCADE,
  CONSTRAINT fk_booking_seat      FOREIGN KEY (seat_id)      REFERENCES seats(id)      ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- SAMPLE DATA
-- ============================================================

-- Users
-- Organizer login: organizer@sinelumina.test / admin@123
-- Viewer logins:   viewer1@sinelumina.test ... viewer5@sinelumina.test / student@123
INSERT INTO users (id, name, email, password, role) VALUES
(1, 'Film Society Organizer', 'organizer@sinelumina.test', '$2y$10$m0iRuf.UClztFTXtVpcduuAzQa5/yAmsZaQAdn.WCV6X8uF/bGvD.', 'organizer'),
(2, 'Viewer One',   'viewer1@sinelumina.test', '$2y$10$1Ho2EUoJCvpdKsqz2nw3D.cmqgeV2l4TCE7jzazYYkMa6LRIlNEZi', 'viewer'),
(3, 'Viewer Two',   'viewer2@sinelumina.test', '$2y$10$1Ho2EUoJCvpdKsqz2nw3D.cmqgeV2l4TCE7jzazYYkMa6LRIlNEZi', 'viewer'),
(4, 'Viewer Three', 'viewer3@sinelumina.test', '$2y$10$1Ho2EUoJCvpdKsqz2nw3D.cmqgeV2l4TCE7jzazYYkMa6LRIlNEZi', 'viewer'),
(5, 'Viewer Four',  'viewer4@sinelumina.test', '$2y$10$1Ho2EUoJCvpdKsqz2nw3D.cmqgeV2l4TCE7jzazYYkMa6LRIlNEZi', 'viewer'),
(6, 'Viewer Five',  'viewer5@sinelumina.test', '$2y$10$1Ho2EUoJCvpdKsqz2nw3D.cmqgeV2l4TCE7jzazYYkMa6LRIlNEZi', 'viewer');

-- Screenings
INSERT INTO screenings (id, movie_title, screening_date, screening_time, description) VALUES
(1, 'Spirited Away', '2026-12-05', '18:00:00', 'Opening night of the LCC Film Society season.'),
(2, 'Parasite',      '2026-12-12', '18:00:00', 'Second screening of the season.'),
(3, 'Your Name',     '2026-12-19', '17:30:00', 'Holiday special screening.');

-- Seats: rows A to E, seat numbers 1 to 8 (40 seats)
-- IDs run in order: A1=1 ... A8=8, B1=9 ... B8=16, C1=17 ... E8=40
INSERT INTO seats (seat_row, seat_number) VALUES
('A',1),('A',2),('A',3),('A',4),('A',5),('A',6),('A',7),('A',8),
('B',1),('B',2),('B',3),('B',4),('B',5),('B',6),('B',7),('B',8),
('C',1),('C',2),('C',3),('C',4),('C',5),('C',6),('C',7),('C',8),
('D',1),('D',2),('D',3),('D',4),('D',5),('D',6),('D',7),('D',8),
('E',1),('E',2),('E',3),('E',4),('E',5),('E',6),('E',7),('E',8);

-- Bookings (set up so you can test the rules in Postman)
INSERT INTO bookings (user_id, screening_id, seat_id) VALUES
-- Viewer One already holds 4 seats (A1-A4) for Spirited Away.
(2, 1, 1),
(2, 1, 2),
(2, 1, 3),
(2, 1, 4),
-- Viewer Two holds B1 for Spirited Away.
(3, 1, 9),
-- Viewer Two holds A1 for Parasite: same seat, different screening.
(3, 2, 1),
-- Viewer Three holds A2 for Parasite.
(4, 2, 2);

-- ============================================================
-- TEST CASES FOR YOUR API (what should PASS and what should FAIL)
-- ============================================================
-- PASS: Viewer Two (user 3) books seat C1 (id 17) for screening 1.
--       They have 1 booking there, so this is their 2nd.
-- PASS: Viewer Two books seat A1 (id 1) for screening 3.
--       A1 is free for that screening (only taken in screenings 1 and 2).
-- PASS: Viewer Four (user 5) books any free seat, e.g. D4 (id 28), screening 1.
--
-- FAIL (409): Viewer Three (user 4) books seat A1 (id 1) for screening 1.
--             A1 is already booked for that screening (rule: one booking per seat).
-- FAIL (409/403): Viewer One (user 2) books seat A5 (id 5) for screening 1.
--             They already hold 4 seats there (rule: max four per screening).
-- FAIL (403): Viewer Two cancels booking of Viewer One.
--             Viewers can only cancel their own bookings.
-- PASS: Organizer cancels any booking.
-- FAIL (401/403): any request without login, or a viewer calling an
--                 organizer-only endpoint such as POST /screenings.
-- ============================================================
