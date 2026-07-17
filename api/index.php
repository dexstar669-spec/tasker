<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Controllers\TaskController;

// ── CORS headers ───────────────────────────────────────────────
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ── Parse the route ────────────────────────────────────────────
$route    = $_GET['route'] ?? trim($_SERVER['REQUEST_URI'] ?? '', '/');
$method   = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Strip query string if present
$route = strtok($route, '?');

// ── Route matching ─────────────────────────────────────────────
$controller = new TaskController();

// Match: /tasks/{id}
if (preg_match('#^tasks/(\d+)$#', $route, $m)) {
    $id = (int) $m[1];

    match ($method) {
        'GET' => send($controller->show($id)),
        'PUT' => send($controller->update($id, readBody())),
        'DELETE' => send($controller->delete($id)),
        default => send(['error' => 'Method not allowed'], 405),
    };
}

// Match: /tasks
if ($route === 'tasks') {
    match ($method) {
        'GET'  => send($controller->index($_GET)),
        'POST' => send($controller->create(readBody())),
        default => send(['error' => 'Method not allowed'], 405),
    };
}

// No match
send(['error' => 'Not found', 'route' => $route], 404);

// ── Helpers ────────────────────────────────────────────────────

function readBody(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);

    if (!is_array($data)) {
        send(['error' => 'Invalid JSON body'], 400);
    }

    return $data;
}

function send(mixed $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}
