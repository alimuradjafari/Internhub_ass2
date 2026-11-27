<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

// Switchable demo session user via ?as_user=1 or ?as_user=2
if (isset($_GET['as_user']) && in_array((int) $_GET['as_user'], [1, 2], true)) {
    $_SESSION['user_id'] = (int) $_GET['as_user'];
}

if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // Default owner/org user
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function getDb(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $localConfig = __DIR__ . '/config.local.php';
        if (is_file($localConfig)) {
            require $localConfig;
        }

    

    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('DB_PORT') ?: '3306';
    $dbName = getenv('DB_NAME') ?: 'internhub_assign2';
    $user = getenv('DB_USER') ?: 'root';
    $pass = getenv('DB_PASS') ?: '';

    $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}

function currentUserId(): int
{
    return (int) ($_SESSION['user_id'] ?? 1);
}

function currentUser(): array
{
    $stmt = getDb()->prepare('SELECT id, name, email, role FROM users WHERE id = :id');
    $stmt->execute([':id' => currentUserId()]);
    $user = $stmt->fetch();

    return $user ?: [
        'id' => 1,
        'name' => 'TechCloud Org Admin',
        'email' => 'hr@techcloud.example',
        'role' => 'org',
    ];
}

function csrfToken(): string
{
    return (string) $_SESSION['csrf_token'];
}

function verifyCsrf(array $input): void
{
    $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $bodyToken = $input['csrf_token'] ?? '';
    $token = is_string($headerToken) && $headerToken !== ''
        ? $headerToken
        : (is_string($bodyToken) ? $bodyToken : '');

    if ($token === '' || !hash_equals(csrfToken(), $token)) {
        jsonResponse(403, ['error' => 'Invalid or missing CSRF token.']);
    }
}

function assertOwner(int $resourceOwnerId): void
{
    if ($resourceOwnerId !== currentUserId()) {
        jsonResponse(403, ['error' => 'Forbidden: You do not own this internship record.']);
    }
}

function encodeHtml(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function jsonResponse(int $statusCode, array $payload): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function readJsonInput(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return $_POST;
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        jsonResponse(400, ['error' => 'Malformed JSON payload.']);
    }
    return $decoded;
}