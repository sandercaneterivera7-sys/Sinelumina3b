<?php

require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_rules.php';

const SCREENING_COLUMNS =
    's.id, s.movie_title, s.screening_date, s.screening_time, s.description,
     (SELECT COUNT(*) FROM bookings b WHERE b.screening_id = s.id) AS seats_booked,
     (SELECT COUNT(*) FROM seats) AS seats_total';

function screening_row(int $id): ?array {
    $stmt = db()->prepare('SELECT ' . SCREENING_COLUMNS . ' FROM screenings s WHERE s.id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

switch ($_SERVER['REQUEST_METHOD']) {

    case 'GET':
        require_login();
        if ($id > 0) {
            $row = screening_row($id);
            if (!$row) {
                fail(404, 'Screening not found.');
            }
            json_out($row);
        }
        $where = '1=1';
        $params = [];
        $q = search_term();
        if ($q !== '') {
            $where .= ' AND (s.movie_title LIKE ? OR s.description LIKE ?)';
            $params[] = like($q);
            $params[] = like($q);
        }
        json_out(paged_query(
            "screenings s WHERE $where", $params, SCREENING_COLUMNS,
            's.screening_date, s.screening_time', get_paging()
        ));

    case 'POST':
        require_role('organizer');
        [$data, $errors] = clean_screening(body());
        if ($errors) {
            fail(422, 'Please fix the fields below.', ['fields' => $errors]);
        }
        $stmt = db()->prepare('INSERT INTO screenings (movie_title, screening_date, screening_time, description) VALUES (?, ?, ?, ?)');
        $stmt->execute([$data['movie_title'], $data['screening_date'], $data['screening_time'], $data['description']]);
        json_out(screening_row((int)db()->lastInsertId()), 201);

    case 'PUT':
        require_role('organizer');
        if ($id <= 0) {
            fail(422, 'An id is required, e.g. screenings.php?id=3');
        }
        $current = screening_row($id);
        if (!$current) {
            fail(404, 'Screening not found.');
        }
        [$data, $errors] = clean_screening(body(), $current);
        if ($errors) {
            fail(422, 'Please fix the fields below.', ['fields' => $errors]);
        }
        $stmt = db()->prepare('UPDATE screenings SET movie_title = ?, screening_date = ?, screening_time = ?, description = ? WHERE id = ?');
        $stmt->execute([$data['movie_title'], $data['screening_date'], $data['screening_time'], $data['description'], $id]);
        json_out(screening_row($id));

    case 'DELETE':
        require_role('organizer');
        if ($id <= 0) {
            fail(422, 'An id is required, e.g. screenings.php?id=3');
        }
        if (!screening_row($id)) {
            fail(404, 'Screening not found.');
        }
        db()->prepare('DELETE FROM screenings WHERE id = ?')->execute([$id]);
        json_out(['message' => 'Screening deleted. Its bookings were removed too.']);

    default:
        method_not_allowed(['GET', 'POST', 'PUT', 'DELETE']);
}