<?php
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_rules.php';

const BOOKING_FROM =
    'bookings b
     JOIN users u      ON u.id  = b.user_id
     JOIN screenings sc ON sc.id = b.screening_id
     JOIN seats st     ON st.id = b.seat_id';

const BOOKING_COLUMNS =
    'b.id, b.user_id, u.name AS user_name, b.screening_id, sc.movie_title,
     sc.screening_date, sc.screening_time, b.seat_id, st.seat_row, st.seat_number,
     CONCAT(st.seat_row, st.seat_number) AS seat_label, b.booking_date';

function booking_row(int $id): ?array {
    $stmt = db()->prepare('SELECT ' . BOOKING_COLUMNS . ' FROM ' . BOOKING_FROM . ' WHERE b.id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function find_user(int $id): ?array {
    $stmt = db()->prepare('SELECT id, name, role FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

switch ($_SERVER['REQUEST_METHOD']) {

    case 'GET':
        $me = require_login();

        if ($id > 0) {
            $row = booking_row($id);
            if (!$row) {
                fail(404, 'Booking not found.');
            }
            if ($me['role'] !== 'organizer' && (int)$row['user_id'] !== $me['id']) {
                fail(403, 'You can only view your own bookings.');
            }
            json_out($row);
        }

        $where = '1=1';
        $params = [];
        if ($me['role'] !== 'organizer') {                    // viewers only ever see their own
            $where .= ' AND b.user_id = ?';
            $params[] = $me['id'];
        } elseif (isset($_GET['user_id']) && (int)$_GET['user_id'] > 0) {
            $where .= ' AND b.user_id = ?';
            $params[] = (int)$_GET['user_id'];
        }
        if (isset($_GET['screening_id']) && (int)$_GET['screening_id'] > 0) {
            $where .= ' AND b.screening_id = ?';
            $params[] = (int)$_GET['screening_id'];
        }
        $q = search_term();
        if ($q !== '') {
            $where .= ' AND (sc.movie_title LIKE ? OR u.name LIKE ? OR CONCAT(st.seat_row, st.seat_number) LIKE ?)';
            $params[] = like($q);
            $params[] = like($q);
            $params[] = like($q);
        }
        json_out(paged_query(
            BOOKING_FROM . " WHERE $where", $params, BOOKING_COLUMNS,
            'b.booking_date DESC, b.id DESC', get_paging()
        ));

    case 'POST':
        $me = require_login();
        $in = body();

        $screeningId = int_in($in, 'screening_id');
        $seatId      = int_in($in, 'seat_id');
        $errors = [];
        if ($screeningId <= 0) { $errors['screening_id'] = 'screening_id is required (a whole number).'; }
        if ($seatId <= 0)      { $errors['seat_id'] = 'seat_id is required (a whole number).'; }
        if ($errors) {
            fail(422, 'Please fix the fields below.', ['fields' => $errors]);
        }

        // Who is the booking for?
        $targetId = $me['id'];
        if (array_key_exists('user_id', $in)) {
            $wanted = int_in($in, 'user_id');
            if ($me['role'] !== 'organizer' && $wanted !== $me['id']) {
                fail(403, 'Viewers can only book seats for themselves.');
            }
            if ($wanted <= 0) {
                fail(422, 'user_id must be a whole number.', ['fields' => ['user_id' => 'Invalid user_id.']]);
            }
            $targetId = $wanted;
        }
        $target = find_user($targetId);
        if (!$target) {
            fail(404, 'User not found.');
        }
        if (!find_screening($screeningId)) {
            fail(404, 'Screening not found.');
        }
        if (!find_seat($seatId)) {
            fail(404, 'Seat not found.');
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            // Lock this user's row so two quick requests cannot both slip past the 4-seat limit.
            $pdo->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE')->execute([$targetId]);

            $err = rule_seat_free($screeningId, $seatId);
            if ($err) {
                $pdo->rollBack();
                fail(409, $err);
            }
            if ($target['role'] === 'viewer') {
                $err = rule_seat_limit($targetId, $screeningId);
                if ($err) {
                    $pdo->rollBack();
                    fail(409, $err);
                }
            }
            $pdo->prepare('INSERT INTO bookings (user_id, screening_id, seat_id) VALUES (?, ?, ?)')
                ->execute([$targetId, $screeningId, $seatId]);
            $newId = (int)$pdo->lastInsertId();
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            // 1062 = the UNIQUE (screening_id, seat_id) key caught a race: someone else just took it.
            if (isset($e->errorInfo[1]) && (int)$e->errorInfo[1] === 1062) {
                fail(409, 'That seat was just booked by someone else. Please pick another seat.');
            }
            throw $e;
        }
        json_out(booking_row($newId), 201);

    case 'PUT':
        require_role('organizer');
        if ($id <= 0) {
            fail(422, 'An id is required, e.g. bookings.php?id=3');
        }
        $current = booking_row($id);
        if (!$current) {
            fail(404, 'Booking not found.');
        }
        $in = body();
        $screeningId = int_in($in, 'screening_id', (int)$current['screening_id']);
        $seatId      = int_in($in, 'seat_id', (int)$current['seat_id']);
        if ($screeningId <= 0 || $seatId <= 0) {
            fail(422, 'screening_id and seat_id must be whole numbers.');
        }
        if (!find_screening($screeningId)) {
            fail(404, 'Screening not found.');
        }
        if (!find_seat($seatId)) {
            fail(404, 'Seat not found.');
        }
        $owner = find_user((int)$current['user_id']);

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE')->execute([(int)$current['user_id']]);

            $err = rule_seat_free($screeningId, $seatId, $id);
            if ($err) {
                $pdo->rollBack();
                fail(409, $err);
            }
            if ($owner && $owner['role'] === 'viewer') {
                $err = rule_seat_limit((int)$current['user_id'], $screeningId, $id);
                if ($err) {
                    $pdo->rollBack();
                    fail(409, $err);
                }
            }
            $pdo->prepare('UPDATE bookings SET screening_id = ?, seat_id = ? WHERE id = ?')
                ->execute([$screeningId, $seatId, $id]);
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (isset($e->errorInfo[1]) && (int)$e->errorInfo[1] === 1062) {
                fail(409, 'That seat was just booked by someone else. Please pick another seat.');
            }
            throw $e;
        }
        json_out(booking_row($id));

    case 'DELETE':
        $me = require_login();
        if ($id <= 0) {
            fail(422, 'An id is required, e.g. bookings.php?id=3');
        }
        $booking = booking_row($id);
        if (!$booking) {
            fail(404, 'Booking not found.');
        }
        $err = rule_can_cancel($me, $booking);
        if ($err) {
            fail(403, $err);
        }
        db()->prepare('DELETE FROM bookings WHERE id = ?')->execute([$id]);
        json_out(['message' => 'Booking cancelled. The seat is free again.']);

    default:
        method_not_allowed(['GET', 'POST', 'PUT', 'DELETE']);
}