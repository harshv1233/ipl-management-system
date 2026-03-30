<?php
// ============================================================
// stadiums.php — CRUD for STADIUM
// ============================================================
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

require_once 'db_connect.php';

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'OPTIONS') { http_response_code(200); exit; }

switch ($method) {
    case 'GET':
        $id  = $_GET['id'] ?? null;
        $nav = $_GET['nav'] ?? null;

        if ($nav === 'first') {
            $stmt = $pdo->query("SELECT * FROM STADIUM ORDER BY Stadium_ID ASC LIMIT 1");
        } elseif ($nav === 'last') {
            $stmt = $pdo->query("SELECT * FROM STADIUM ORDER BY Stadium_ID DESC LIMIT 1");
        } elseif ($nav === 'next' && $id) {
            $stmt = $pdo->prepare("SELECT * FROM STADIUM WHERE Stadium_ID > ? ORDER BY Stadium_ID ASC LIMIT 1");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) { $stmt = $pdo->query("SELECT * FROM STADIUM ORDER BY Stadium_ID ASC LIMIT 1"); }
            sendJSON(['success' => true, 'data' => $row ?: $pdo->query("SELECT * FROM STADIUM ORDER BY Stadium_ID ASC LIMIT 1")->fetch()]);
            break;
        } elseif ($nav === 'prev' && $id) {
            $stmt = $pdo->prepare("SELECT * FROM STADIUM WHERE Stadium_ID < ? ORDER BY Stadium_ID DESC LIMIT 1");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) { $stmt = $pdo->query("SELECT * FROM STADIUM ORDER BY Stadium_ID DESC LIMIT 1"); }
            sendJSON(['success' => true, 'data' => $row ?: $pdo->query("SELECT * FROM STADIUM ORDER BY Stadium_ID DESC LIMIT 1")->fetch()]);
            break;
        } elseif ($id) {
            $stmt = $pdo->prepare("SELECT * FROM STADIUM WHERE Stadium_ID = ?");
            $stmt->execute([$id]);
        } else {
            $stmt = $pdo->query("SELECT * FROM STADIUM ORDER BY Stadium_ID");
        }
        sendJSON(['success' => true, 'data' => $stmt->fetchAll() ?: $stmt->fetch()]);
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        $stmt = $pdo->prepare("INSERT INTO STADIUM (Stadium_Name, City, Capacity) VALUES (?, ?, ?)");
        $stmt->execute([$data['Stadium_Name'], $data['City'], (int)$data['Capacity']]);
        sendJSON(['success' => true, 'id' => $pdo->lastInsertId(), 'message' => 'Stadium added']);
        break;

    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        $stmt = $pdo->prepare("UPDATE STADIUM SET Stadium_Name=?, City=?, Capacity=? WHERE Stadium_ID=?");
        $stmt->execute([$data['Stadium_Name'], $data['City'], (int)$data['Capacity'], $data['Stadium_ID']]);
        sendJSON(['success' => true, 'message' => 'Stadium updated']);
        break;

    case 'DELETE':
        $id = $_GET['id'] ?? null;
        $stmt = $pdo->prepare("DELETE FROM STADIUM WHERE Stadium_ID = ?");
        $stmt->execute([$id]);
        sendJSON(['success' => true, 'message' => 'Stadium deleted']);
        break;
}
?>
