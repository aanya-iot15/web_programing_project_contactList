<?php


header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle CORS preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// -------------------------------------------------------
// Simple flat-file "database"  (contacts.json)
// Replace with a real DB connection for production
// -------------------------------------------------------
define('DB_FILE', __DIR__ . '/contacts.json');

function readDB(): array {
    if (!file_exists(DB_FILE)) return [];
    $raw = file_get_contents(DB_FILE);
    return json_decode($raw, true) ?? [];
}

function writeDB(array $data): void {
    file_put_contents(DB_FILE, json_encode($data, JSON_PRETTY_PRINT));
}

function respond(mixed $data, int $code = 200): never {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

// -------------------------------------------------------
// Router — /api.php?action=<action>
// -------------------------------------------------------
$action = $_GET['action'] ?? 'list';
$body   = json_decode(file_get_contents('php://input'), true) ?? [];

switch ($action) {

    // GET /api.php?action=list
    case 'list':
        $contacts = readDB();
        // Optional search
        $q = strtolower($_GET['q'] ?? '');
        if ($q) {
            $contacts = array_values(array_filter($contacts, function($c) use ($q) {
                return str_contains(strtolower($c['name']  ?? ''), $q)
                    || str_contains(strtolower($c['email'] ?? ''), $q)
                    || str_contains(strtolower($c['phone'] ?? ''), $q)
                    || str_contains(strtolower($c['group'] ?? ''), $q);
            }));
        }
        respond(['success' => true, 'contacts' => $contacts, 'total' => count($contacts)]);

    // POST /api.php?action=add   Body: contact JSON
    case 'add':
        if (empty($body['name'])) {
            respond(['success' => false, 'message' => 'Name is required'], 400);
        }
        $contacts   = readDB();
        $newContact = [
            'id'       => time() * 1000 + rand(0, 999),
            'name'     => htmlspecialchars($body['name']    ?? ''),
            'phone'    => htmlspecialchars($body['phone']   ?? ''),
            'email'    => filter_var($body['email'] ?? '', FILTER_SANITIZE_EMAIL),
            'address'  => htmlspecialchars($body['address'] ?? ''),
            'age'      => (int)($body['age']      ?? 0),
            'color'    => htmlspecialchars($body['color']   ?? '#667eea'),
            'url'      => filter_var($body['url'] ?? '', FILTER_SANITIZE_URL),
            'dob'      => $body['dob'] ?? '',
            'group'    => htmlspecialchars($body['group']   ?? 'Friends'),
            'priority' => max(1, min(10, (int)($body['priority'] ?? 5))),
        ];
        $contacts[] = $newContact;
        writeDB($contacts);
        respond(['success' => true, 'contact' => $newContact, 'message' => 'Contact added']);

    // PUT /api.php?action=update&id=<id>   Body: updated fields
    case 'update':
        $id       = (int)($_GET['id'] ?? 0);
        $contacts = readDB();
        $found    = false;
        foreach ($contacts as &$c) {
            if ($c['id'] === $id) {
                $c['name']     = htmlspecialchars($body['name']    ?? $c['name']);
                $c['phone']    = htmlspecialchars($body['phone']   ?? $c['phone']);
                $c['email']    = filter_var($body['email'] ?? $c['email'], FILTER_SANITIZE_EMAIL);
                $c['address']  = htmlspecialchars($body['address'] ?? $c['address']);
                $c['age']      = (int)($body['age']      ?? $c['age']);
                $c['color']    = htmlspecialchars($body['color']   ?? $c['color']);
                $c['url']      = filter_var($body['url'] ?? $c['url'], FILTER_SANITIZE_URL);
                $c['dob']      = $body['dob']   ?? $c['dob'];
                $c['group']    = htmlspecialchars($body['group']   ?? $c['group']);
                $c['priority'] = max(1, min(10, (int)($body['priority'] ?? $c['priority'])));
                $found = true;
                break;
            }
        }
        if (!$found) respond(['success' => false, 'message' => 'Contact not found'], 404);
        writeDB($contacts);
        respond(['success' => true, 'message' => 'Contact updated']);

    // DELETE /api.php?action=delete&id=<id>
    case 'delete':
        $id       = (int)($_GET['id'] ?? 0);
        $contacts = readDB();
        $before   = count($contacts);
        $contacts = array_values(array_filter($contacts, fn($c) => $c['id'] !== $id));
        if (count($contacts) === $before) {
            respond(['success' => false, 'message' => 'Contact not found'], 404);
        }
        writeDB($contacts);
        respond(['success' => true, 'message' => 'Contact deleted']);

    // DELETE /api.php?action=deleteAll
    case 'deleteAll':
        writeDB([]);
        respond(['success' => true, 'message' => 'All contacts deleted']);

    default:
        respond(['success' => false, 'message' => 'Unknown action'], 400);
}