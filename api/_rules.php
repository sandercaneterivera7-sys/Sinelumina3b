<?php

require_once __DIR__ . '/_db.php';

const MAX_SEATS_PER_SCREENING = 4;

// ---------- small input readers ----------
// Text field: trimmed string. Missing key = $fallback. Wrong type = ''.
function str_in(array $in, string $key, string $fallback = ''): string {
    if (!array_key_exists($key, $in)) {
        return $fallback;
    }
    return is_scalar($in[$key]) ? trim((string)$in[$key]) : '';
}

// Whole number field. Missing key = $fallback. Not a whole number = 0.
function int_in(array $in, string $key, int $fallback = 0): int {
    if (!array_key_exists($key, $in)) {
        return $fallback;
    }
    $v = $in[$key];
    if (is_int($v)) {
        return $v;
    }
    if (is_string($v) && ctype_digit($v)) {
        return (int)$v;
    }
    return 0;
}

// ---------- lookups ----------
function find_screening(int $id): ?array {
    $stmt = db()->prepare('SELECT id, movie_title, screening_date, screening_time, description FROM screenings WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function find_seat(int $id): ?array {
    $stmt = db()->prepare('SELECT id, seat_row, seat_number FROM seats WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}


function rule_seat_free(int $screeningId, int $seatId, int $ignoreBookingId = 0): ?string {
    $stmt = db()->prepare('SELECT id FROM bookings WHERE screening_id = ? AND seat_id = ? AND id <> ?');
    $stmt->execute([$screeningId, $seatId, $ignoreBookingId]);
    return $stmt->fetch() ? 'That seat is already booked for this screening.' : null;
}

function rule_seat_limit(int $userId, int $screeningId, int $ignoreBookingId = 0): ?string {
    $stmt = db()->prepare('SELECT COUNT(*) FROM bookings WHERE user_id = ? AND screening_id = ? AND id <> ?');
    $stmt->execute([$userId, $screeningId, $ignoreBookingId]);
    if ((int)$stmt->fetchColumn() >= MAX_SEATS_PER_SCREENING) {
        return 'A viewer can book at most ' . MAX_SEATS_PER_SCREENING . ' seats per screening.';
    }
    return null;
}

function rule_can_cancel(array $user, array $booking): ?string {
    if ($user['role'] === 'organizer') {
        return null;
    }
    if ((int)$booking['user_id'] === (int)$user['id']) {
        return null;
    }
    return 'You can only cancel your own bookings.';
}


function valid_date(string $d): bool {
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d;
}


function normalize_time(string $t): ?string {
    if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t)) {
        return $t . ':00';
    }
    if (preg_match('/^([01]\d|2[0-3]):[0-5]\d:[0-5]\d$/', $t)) {
        return $t;
    }
    return null;
}


function clean_screening(array $in, array $current = []): array {
    $errors = [];

    $title = str_in($in, 'movie_title', (string)($current['movie_title'] ?? ''));
    if ($title === '') {
        $errors['movie_title'] = 'Movie title is required.';
    } elseif (strlen($title) > 150) {
        $errors['movie_title'] = 'Movie title must be 150 characters or fewer.';
    }

    $date = str_in($in, 'screening_date', (string)($current['screening_date'] ?? ''));
    if (!valid_date($date)) {
        $errors['screening_date'] = 'Date must look like 2026-12-05.';
    }

    $time = normalize_time(str_in($in, 'screening_time', (string)($current['screening_time'] ?? '')));
    if ($time === null) {
        $errors['screening_time'] = 'Time must look like 18:00 or 18:00:00.';
    }

    $desc = array_key_exists('description', $in)
        ? str_in($in, 'description')
        : (string)($current['description'] ?? '');

    return [[
        'movie_title'    => $title,
        'screening_date' => $date,
        'screening_time' => $time,
        'description'    => $desc === '' ? null : $desc,
    ], $errors];
}


function clean_seat(array $in, array $current = []): array {
    $errors = [];

    $row = strtoupper(str_in($in, 'seat_row', (string)($current['seat_row'] ?? '')));
    if (!preg_match('/^[A-Z]$/', $row)) {
        $errors['seat_row'] = 'Row must be a single letter, A to Z.';
    }

    $number = int_in($in, 'seat_number', (int)($current['seat_number'] ?? 0));
    if ($number < 1 || $number > 99) {
        $errors['seat_number'] = 'Seat number must be a whole number from 1 to 99.';
    }

    return [['seat_row' => $row, 'seat_number' => $number], $errors];
}