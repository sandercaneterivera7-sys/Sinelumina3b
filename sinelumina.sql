DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS seats;
DROP TABLE IF EXISTS screenings;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(100) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  role       ENUM('organizer','viewer') NOT NULL DEFAULT 'viewer',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE screenings (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  movie_title    VARCHAR(150) NOT NULL,
  screening_date DATE NOT NULL,
  screening_time TIME NOT NULL,
  description    TEXT NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE seats (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  seat_row    CHAR(1) NOT NULL,
  seat_number TINYINT UNSIGNED NOT NULL,
  UNIQUE KEY uq_seat (seat_row, seat_number)
) ENGINE=InnoDB;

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



INSERT INTO users (id, name, email, password, role) VALUES
(1, 'Film Society Organizer', 'organizer@sinelumina.com', '$2y$10$m0iRuf.UClztFTXtVpcduuAzQa5/yAmsZaQAdn.WCV6X8uF/bGvD.', 'organizer'),
(2, 'Sander', 'sandercaneterivera7@gmail.com', '$2y$10$1Ho2EUoJCvpdKsqz2nw3D.cmqgeV2l4TCE7jzazYYkMa6LRIlNEZi', 'viewer'),
(3, 'Elbertjoy','elebertjoy@gmail.com', '$2y$10$1Ho2EUoJCvpdKsqz2nw3D.cmqgeV2l4TCE7jzazYYkMa6LRIlNEZi', 'viewer'),
(4, 'Dadads', 'Dadads@gmail.com', '$2y$10$1Ho2EUoJCvpdKsqz2nw3D.cmqgeV2l4TCE7jzazYYkMa6LRIlNEZi', 'viewer'),
(5, 'Nico',  'Nicomedes@gmail.com', '$2y$10$1Ho2EUoJCvpdKsqz2nw3D.cmqgeV2l4TCE7jzazYYkMa6LRIlNEZi', 'viewer'),
(6, 'Chad',  'chadhartley@gmail.com', '$2y$10$1Ho2EUoJCvpdKsqz2nw3D.cmqgeV2l4TCE7jzazYYkMa6LRIlNEZi', 'viewer');

INSERT INTO screenings (id, movie_title, screening_date, screening_time, description) VALUES
(1, 'Spirited Away', '2026-12-05', '18:00:00', 'Opening night of the LCC Film Society season.'),
(2, 'Parasite',      '2026-12-12', '18:00:00', 'Second screening of the season.'),
(3, 'The Last Suffer','2026-12-19', '17:30:00', 'Holiday special screening.');

INSERT INTO seats (seat_row, seat_number) VALUES
('A',1),('A',2),('A',3),('A',4),('A',5),('A',6),('A',7),('A',8),
('B',1),('B',2),('B',3),('B',4),('B',5),('B',6),('B',7),('B',8),
('C',1),('C',2),('C',3),('C',4),('C',5),('C',6),('C',7),('C',8),
('D',1),('D',2),('D',3),('D',4),('D',5),('D',6),('D',7),('D',8),
('E',1),('E',2),('E',3),('E',4),('E',5),('E',6),('E',7),('E',8);


INSERT INTO bookings (user_id, screening_id, seat_id) VALUES
(2, 1, 1),
(2, 1, 2),
(2, 1, 3),
(2, 1, 4),
(3, 1, 9),
(3, 2, 1),
(4, 2, 2);
