<?php
const DEBUG = false;

function load_config(): array {
    $server = __DIR__ . '/../../config.php';
    if (is_file($server)) return require $server;
    $local = __DIR__ . '/config.local.php';
    if (is_file($local)) return require $local;
    fail(500, 'No database config.');
}

ini_set('display_errors', '0'); 

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $c = load_config();
        $dsn = 'mysql:host=' . $c['db_host'] . ';dbname=' . $c['db_name'] . ';charset=utf8mb4';
        $pdo = new PDO($dsn, $c['db_user'], $c['db_pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

function json_out($data, int $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function fail(int $status, string $message, array $extra = []) {
    json_out(array_merge(['error' => $message], $extra), $status);
}

function method_not_allowed(array $allowed) {
    header('Allow: ' . implode(', ', $allowed));
    fail(405, 'Method not allowed. Use: ' . implode(', ', $allowed));
}

function body(): array {
    static $data = null;
    if ($data === null) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode((string)$raw, true);
        if (is_array($decoded)) {
            $data = $decoded;
        } elseif (!empty($_POST)) {
            $data = $_POST;
        } elseif (trim((string)$raw) !== '') {
            fail(400, 'Request body must be valid JSON.');
        } else {
            $data = [];
        }
    }
    return $data;
}

function search_term(): string {
    return trim((string)($_GET['q'] ?? ''));
}

function like(string $term): string {
    return '%' . addcslashes($term, '%_\\') . '%';
}

function get_paging(int $defaultPerPage = 10): array {
    $page = max(1, (int)($_GET['page'] ?? 1));
    $per  = (int)($_GET['per_page'] ?? $defaultPerPage);
    if ($per < 1) {
        $per = $defaultPerPage;
    }
    $per = min($per, 100);
    return ['page' => $page, 'per_page' => $per, 'offset' => ($page - 1) * $per];
}
function paged_query(string $fromWhere, array $params, string $columns, string $orderBy, array $paging): array {
    $pdo = db();

    $count = $pdo->prepare("SELECT COUNT(*) FROM $fromWhere");
    $count->execute($params);
    $total = (int)$count->fetchColumn();

    $stmt = $pdo->prepare("SELECT $columns FROM $fromWhere ORDER BY $orderBy LIMIT ? OFFSET ?");
    $i = 1;
    foreach ($params as $p) {
        $stmt->bindValue($i++, $p);
    }
    $stmt->bindValue($i++, $paging['per_page'], PDO::PARAM_INT);
    $stmt->bindValue($i, $paging['offset'], PDO::PARAM_INT);
    $stmt->execute();

    return [
        'data'        => $stmt->fetchAll(),
        'page'        => $paging['page'],
        'per_page'    => $paging['per_page'],
        'total'       => $total,
        'total_pages' => max(1, (int)ceil($total / $paging['per_page'])),
    ];
}

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && in_array(parse_url($origin, PHP_URL_HOST), ['localhost', '127.0.0.1'], true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Headers: Content-Type');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Vary: Origin');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { 
    http_response_code(204);
    exit;
}

set_exception_handler(function ($e) {
    $out = ['error' => 'Server error.'];
    if (DEBUG) {
        $out['detail'] = $e->getMessage();
    }
    json_out($out, 500);
});