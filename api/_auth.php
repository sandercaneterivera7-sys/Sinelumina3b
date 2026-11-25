<?php

require_once __DIR__ . '/_db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function current_user(): ?array {
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $stmt = db()->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        return null;
    }
    $user['id'] = (int)$user['id'];
    return $user;
}

function require_login(): array {
    $user = current_user();
    if (!$user) {
        fail(401, 'Please log in first.');
    }
    return $user;
}


function require_role(string ...$roles): array {
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        fail(403, 'Your role (' . $user['role'] . ') is not allowed to do this.');
    }
    return $user;
}