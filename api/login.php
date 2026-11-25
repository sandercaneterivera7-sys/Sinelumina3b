<?php
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_rules.php';


switch ($_SERVER['REQUEST_METHOD']) {

    case 'GET':
        json_out(['user' => require_login()]);

    case 'POST':
        $in = body();
        $email = str_in($in, 'email');
        $password = isset($in['password']) && is_string($in['password']) ? $in['password'] : '';

        $errors = [];
        if ($email === '')    { $errors['email'] = 'Email is required.'; }
        if ($password === '') { $errors['password'] = 'Password is required.'; }
        if ($errors) {
            fail(422, 'Please enter your email and password.', ['fields' => $errors]);
        }

        $stmt = db()->prepare('SELECT id, name, email, password, role FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            fail(401, 'Invalid email or password.');
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];

        json_out(['user' => [
            'id'    => (int)$user['id'],
            'name'  => $user['name'],
            'email' => $user['email'],
            'role'  => $user['role'],
        ]]);

    case 'DELETE':
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        json_out(['message' => 'Logged out.']);

    default:
        method_not_allowed(['GET', 'POST', 'DELETE']);
}