DROP TABLE IF EXISTS bookings;

DROP TABLE IF EXISTS seats;

DROP TABLE IF EXISTS screenings;

DROP TABLE IF EXISTS users;

CREATE TABLE
  users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM ('organizer', 'viewer') NOT NULL DEFAULT 'viewer',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
  ) ENGINE = InnoDB;

CREATE TABLE
  screenings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    movie_title VARCHAR(150) NOT NULL,
    screening_date DATE NOT NULL,
    screening_time TIME NOT NULL,
    description TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
  ) ENGINE = InnoDB;

CREATE TABLE
  seats (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    seat_row CHAR(1) NOT NULL,
    seat_number TINYINT UNSIGNED NOT NULL,
    UNIQUE KEY uq_seat (seat_row, seat_number)
  ) ENGINE = InnoDB;

CREATE TABLE
  bookings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    screening_id INT UNSIGNED NOT NULL,
    seat_id INT UNSIGNED NOT NULL,
    booking_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_screening_seat (screening_id, seat_id),
    CONSTRAINT fk_booking_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_booking_screening FOREIGN KEY (screening_id) REFERENCES screenings (id) ON DELETE CASCADE,
    CONSTRAINT fk_booking_seat FOREIGN KEY (seat_id) REFERENCES seats (id) ON DELETE CASCADE
  ) ENGINE = InnoDB;

INSERT INTO
  users (id, name, email, password, role)
VALUES
  (
    1,
    'Film Society Organizer',
    'organizer@sinelumina.com',
    '$2y$10$xeLT2iTKmnn1Ae7w7SeuUuCTLSy384TF6AtxuQ8Kk3XqadzB3UCDm',
    'organizer'
  ),
  (
    2,
    'Viewer One',
    'viewer1@example.com',
    '$2y$10$xeLT2iTKmnn1Ae7w7SeuUuCTLSy384TF6AtxuQ8Kk3XqadzB3UCDm',
    'viewer'
  ),
  (
    3,
    'Viewer Two',
    'viewer2@example.com',
    '$2y$10$xeLT2iTKmnn1Ae7w7SeuUuCTLSy384TF6AtxuQ8Kk3XqadzB3UCDm',
    'viewer'
  ),
  (
    4,
    'Viewer Three',
    'viewer3@example.com',
    '$2y$10$xeLT2iTKmnn1Ae7w7SeuUuCTLSy384TF6AtxuQ8Kk3XqadzB3UCDm',
    'viewer'
  ),
  (
    5,
    'Viewer Four',
    'viewer4@example.com',
    '$2y$10$xeLT2iTKmnn1Ae7w7SeuUuCTLSy384TF6AtxuQ8Kk3XqadzB3UCDm',
    'viewer'
  ),
  (
    6,
    'Viewer Five',
    'viewer5@example.com',
    '$2y$10$xeLT2iTKmnn1Ae7w7SeuUuCTLSy384TF6AtxuQ8Kk3XqadzB3UCDm',
    'viewer'
  );

INSERT INTO
  screenings (
    id,
    movie_title,
    screening_date,
    screening_time,
    description
  )
VALUES
  (
    1,
    'Spirited Away',
    '2026-12-05',
    '18:00:00',
    'Opening night of the LCC Film Society season.'
  ),
  (
    2,
    'Parasite',
    '2026-12-12',
    '18:00:00',
    'Second screening of the season.'
  ),
  (
    3,
    'The Last Suffer',
    '2026-12-19',
    '17:30:00',
    'Holiday special screening.'
  );

INSERT INTO
  seats (seat_row, seat_number)
SELECT
  r.seat_row,
  n.num
FROM
  (
    SELECT
      'A' AS seat_row
    UNION ALL
    SELECT
      'B'
    UNION ALL
    SELECT
      'C'
    UNION ALL
    SELECT
      'D'
    UNION ALL
    SELECT
      'E'
    UNION ALL
    SELECT
      'F'
    UNION ALL
    SELECT
      'G'
    UNION ALL
    SELECT
      'H'
    UNION ALL
    SELECT
      'I'
    UNION ALL
    SELECT
      'J'
  ) AS r
  CROSS JOIN (
    SELECT
      1 AS num
    UNION ALL
    SELECT
      2
    UNION ALL
    SELECT
      3
    UNION ALL
    SELECT
      4
    UNION ALL
    SELECT
      5
    UNION ALL
    SELECT
      6
    UNION ALL
    SELECT
      7
    UNION ALL
    SELECT
      8
    UNION ALL
    SELECT
      9
    UNION ALL
    SELECT
      10
    UNION ALL
    SELECT
      11
    UNION ALL
    SELECT
      12
  ) AS n
ORDER BY
  r.seat_row,
  n.num;

INSERT INTO
  bookings (user_id, screening_id, seat_id)
VALUES
  (2, 1, 1),
  (2, 1, 2),
  (2, 1, 3),
  (2, 1, 4),
  (3, 1, 9),
  (3, 2, 1),
  (4, 2, 2);