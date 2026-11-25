-- SineLumina: Film Society Seat Booking
-- Developer: Sander Cañete (BSIT-3B)
-- Activity #3: database.sql
-- Tables + sample data only. The server imports this file for you.

-- Delete old tables first (children before parents)
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS seats;
DROP TABLE IF EXISTS screenings;
DROP TABLE IF EXISTS users;

-- USERS: login + role
CREATE TABLE users (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(100) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  role       ENUM('organizer','viewer') NOT NULL DEFAULT 'viewer',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- SCREENINGS: the movies being shown
CREATE TABLE screenings (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  movie_title    VARCHAR(150) NOT NULL,
  screening_date DATE NOT NULL,
  screening_time TIME NOT NULL,
  description    TEXT NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- SEATS: the seat plan, shared by all screenings
CREATE TABLE seats (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  seat_row    CHAR(1) NOT NULL,
  seat_number TINYINT UNSIGNED NOT NULL,
  UNIQUE KEY uq_seat (seat_row, seat_number)
) ENGINE=InnoDB;

-- BOOKINGS: one row = one seat for one screening
-- The UNIQUE key means a seat can be booked only once per screening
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



-- Users (passwords are hashes, don't edit them)
-- Organizer: admin@123 | Viewers: student@123
INSERT INTO users (id, name, email, password, role) VALUES
(1, 'Film Society Organizer', 'organizer@sinelumina.com', '$2y$10$m0iRuf.UClztFTXtVpcduuAzQa5/yAmsZaQAdn.WCV6X8uF/bGvD.', 'organizer'),
(2, 'Sander', 'sandercaneterivera7@gmail.com', '$2y$10$1Ho2EUoJCvpdKsqz2nw3D.cmqgeV2l4TCE7jzazYYkMa6LRIlNEZi', 'viewer'),
(3, 'Elbertjoy','elebertjoy@gmail.com', '$2y$10$1Ho2EUoJCvpdKsqz2nw3D.cmqgeV2l4TCE7jzazYYkMa6LRIlNEZi', 'viewer'),
(4, 'Dadads', 'Dadads@gmail.com', '$2y$10$1Ho2EUoJCvpdKsqz2nw3D.cmqgeV2l4TCE7jzazYYkMa6LRIlNEZi', 'viewer'),
(5, 'Nico',  'Nicomedes@gmail.com', '$2y$10$1Ho2EUoJCvpdKsqz2nw3D.cmqgeV2l4TCE7jzazYYkMa6LRIlNEZi', 'viewer'),
(6, 'Chad',  'chadhartley@gmail.com', '$2y$10$1Ho2EUoJCvpdKsqz2nw3D.cmqgeV2l4TCE7jzazYYkMa6LRIlNEZi', 'viewer');

-- Screenings
INSERT INTO screenings (id, movie_title, screening_date, screening_time, description) VALUES
(1, 'Spirited Away', '2026-12-05', '18:00:00', 'Opening night of the LCC Film Society season.'),
(2, 'Parasite',      '2026-12-12', '18:00:00', 'Second screening of the season.'),
(3, 'The Last Suffer','2026-12-19', '17:30:00', 'Holiday special screening.');

-- Seats: rows A-E, numbers 1-8 (40 seats)
-- IDs in order: A1=1 ... A8=8, B1=9 ... E8=40s
INSERT INTO seats (seat_row, seat_number) VALUES
('A',1),('A',2),('A',3),('A',4),('A',5),('A',6),('A',7),('A',8),
('B',1),('B',2),('B',3),('B',4),('B',5),('B',6),('B',7),('B',8),
('C',1),('C',2),('C',3),('C',4),('C',5),('C',6),('C',7),('C',8),
('D',1),('D',2),('D',3),('D',4),('D',5),('D',6),('D',7),('D',8),
('E',1),('E',2),('E',3),('E',4),('E',5),('E',6),('E',7),('E',8);

-- Bookings (user_id, screening_id, seat_id)
INSERT INTO bookings (user_id, screening_id, seat_id) VALUES
-- Sander holds A1-A4 for Spirited Away (already 4 seats)
(2, 1, 1),
(2, 1, 2),
(2, 1, 3),
(2, 1, 4),
-- Elbertjoy holds B1 for Spirited Away
(3, 1, 9),
-- Elbertjoy holds A1 for Parasite (same seat, different screening)
(3, 2, 1),
-- Dadads holds A2 for Parasite
(4, 2, 2);

-- TEST CASES FOR POSTMAN
-- User ids: 1 organizer, 2 Sander, 3 Elbertjoy, 4 Dadads, 5 Nico, 6 Chad
--
-- Should PASS:
--   User 3 books C1 (seat 17) for screening 1
--   User 3 books A1 (seat 1) for screening 3
--   User 5 books D4 (seat 28) for screening 1
--   Organizer cancels any booking
--
-- Should FAIL:
--   409: user 4 books A1 (seat 1) for screening 1 (seat already taken)
--   409: user 2 books A5 (seat 5) for screening 1 (already has 4 seats)
--   403: user 3 cancels user 2's booking (not their own)
--   401/403: no login, or a viewer calls an organizer-only endpoint