<?php
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_rules.php';

function seat_position_taken(string $row, int $number, int $ignoreId = 0): bool {
    $stmt = db()->prepare('SELECT id FROM seats WHERE seat_row = ? AND seat_number = ? AND id <> ?');
    $stmt->execute([$row, $number, $ignoreId]);
    return (bool)$stmt->fetch();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

switch ($_SERVER['REQUEST_METHOD']) {

    case 'GET':
        $me = require_login();

        $screeningId = isset($_GET['screening_id']) ? (int)$_GET['screening_id'] : 0;
        if ($screeningId > 0) {
            $screening = find_screening($screeningId);
            if (!$screening) {
                fail(404, 'Screening not found.');
            }
            $stmt = db()->prepare(
                'SELECT s.id, s.seat_row, s.seat_number, b.id AS booking_id, b.user_id AS booked_by
                 FROM seats s
                 LEFT JOIN bookings b ON b.seat_id = s.id AND b.screening_id = ?
                 ORDER BY s.seat_row, s.seat_number'
            );
            $stmt->execute([$screeningId]);

            $seats = [];
            $booked = 0;
            foreach ($stmt->fetchAll() as $r) {
                $isBooked = $r['booking_id'] !== null;
                $status = 'available';
                if ($isBooked) {
                    $booked++;
                    $status = ((int)$r['booked_by'] === $me['id']) ? 'mine' : 'booked';
                }
                $seat = [
                    'id'          => (int)$r['id'],
                    'seat_row'    => $r['seat_row'],
                    'seat_number' => (int)$r['seat_number'],
                    'label'       => $r['seat_row'] . $r['seat_number'],
                    'status'      => $status,
                ];
                // Viewers never see who else booked a seat.
                if ($isBooked && ($status === 'mine' || $me['role'] === 'organizer')) {
                    $seat['booking_id'] = (int)$r['booking_id'];
                }
                if ($isBooked && $me['role'] === 'organizer') {
                    $seat['booked_by'] = (int)$r['booked_by'];
                }
                $seats[] = $seat;
            }
            json_out([
                'screening'       => $screening,
                'seats'           => $seats,
                'seats_total'     => count($seats),
                'seats_booked'    => $booked,
                'seats_available' => count($seats) - $booked,
            ]);
        }

        $where = '1=1';
        $params = [];
        $q = search_term();
        if ($q !== '') {
            $where .= ' AND CONCAT(seat_row, seat_number) LIKE ?';
            $params[] = like($q);
        }
        json_out(paged_query(
            "seats WHERE $where", $params, 'id, seat_row, seat_number',
            'seat_row, seat_number', get_paging(50)
        ));

    case 'POST':
        require_role('organizer');
        [$data, $errors] = clean_seat(body());
        if ($errors) {
            fail(422, 'Please fix the fields below.', ['fields' => $errors]);
        }
        if (seat_position_taken($data['seat_row'], $data['seat_number'])) {
            fail(409, 'That seat already exists.');
        }
        db()->prepare('INSERT INTO seats (seat_row, seat_number) VALUES (?, ?)')
            ->execute([$data['seat_row'], $data['seat_number']]);
        json_out(find_seat((int)db()->lastInsertId()), 201);

    case 'PUT':
        require_role('organizer');
        if ($id <= 0) {
            fail(422, 'An id is required, e.g. seats.php?id=3');
        }
        $current = find_seat($id);
        if (!$current) {
            fail(404, 'Seat not found.');
        }
        [$data, $errors] = clean_seat(body(), $current);
        if ($errors) {
            fail(422, 'Please fix the fields below.', ['fields' => $errors]);
        }
        if (seat_position_taken($data['seat_row'], $data['seat_number'], $id)) {
            fail(409, 'That seat already exists.');
        }
        db()->prepare('UPDATE seats SET seat_row = ?, seat_number = ? WHERE id = ?')
            ->execute([$data['seat_row'], $data['seat_number'], $id]);
        json_out(find_seat($id));

    case 'DELETE':
        require_role('organizer');
        if ($id <= 0) {
            fail(422, 'An id is required, e.g. seats.php?id=3');
        }
        if (!find_seat($id)) {
            fail(404, 'Seat not found.');
        }
        db()->prepare('DELETE FROM seats WHERE id = ?')->execute([$id]);
        json_out(['message' => 'Seat deleted. Its bookings were removed too.']);

    default:
        method_not_allowed(['GET', 'POST', 'PUT', 'DELETE']);
}