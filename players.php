<?php
// ============================================================
// players.php — CRUD operations for PLAYER entity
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
        $action = $_GET['action'] ?? 'all';
        $id     = $_GET['id'] ?? null;
        $search = $_GET['search'] ?? null;
        $nav    = $_GET['nav'] ?? null;

        if ($action === 'all') {
            // Players with their current team
            $sql = "SELECT p.*, t.Team_Name,
                           pc.Price, pc.Year, pc.Retained, pc.Role_In_Team
                    FROM PLAYER p
                    LEFT JOIN SIGNS s ON p.Player_ID = s.Player_ID
                    LEFT JOIN TEAM t ON s.Team_ID = t.Team_ID
                    LEFT JOIN PLAYER_CONTRACT pc ON p.Player_ID = pc.Player_ID
                        AND pc.Year = (SELECT MAX(pc2.Year) FROM PLAYER_CONTRACT pc2 WHERE pc2.Player_ID = p.Player_ID)
                    ORDER BY p.Player_ID";
            $stmt = $pdo->query($sql);
            sendJSON(['success' => true, 'data' => $stmt->fetchAll()]);

        } elseif ($action === 'single' && $id) {
            $stmt = $pdo->prepare("SELECT * FROM PLAYER WHERE Player_ID = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            sendJSON($row ? ['success' => true, 'data' => $row] : ['success' => false, 'error' => 'Not found']);

        } elseif ($action === 'search' && $search) {
            $stmt = $pdo->prepare(
                "SELECT p.*, t.Team_Name FROM PLAYER p
                 LEFT JOIN SIGNS s ON p.Player_ID = s.Player_ID
                 LEFT JOIN TEAM t ON s.Team_ID = t.Team_ID
                 WHERE p.Name LIKE ? OR p.Nationality LIKE ?
                 ORDER BY p.Player_ID"
            );
            $stmt->execute(["%$search%", "%$search%"]);
            sendJSON(['success' => true, 'data' => $stmt->fetchAll()]);

        } elseif ($nav === 'first') {
            $stmt = $pdo->query("SELECT * FROM PLAYER ORDER BY Player_ID ASC LIMIT 1");
            sendJSON(['success' => true, 'data' => $stmt->fetch()]);

        } elseif ($nav === 'last') {
            $stmt = $pdo->query("SELECT * FROM PLAYER ORDER BY Player_ID DESC LIMIT 1");
            sendJSON(['success' => true, 'data' => $stmt->fetch()]);

        } elseif ($nav === 'next' && $id) {
            $stmt = $pdo->prepare("SELECT * FROM PLAYER WHERE Player_ID > ? ORDER BY Player_ID ASC LIMIT 1");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) {
                $stmt = $pdo->query("SELECT * FROM PLAYER ORDER BY Player_ID ASC LIMIT 1");
                $row = $stmt->fetch();
            }
            sendJSON(['success' => true, 'data' => $row]);

        } elseif ($nav === 'prev' && $id) {
            $stmt = $pdo->prepare("SELECT * FROM PLAYER WHERE Player_ID < ? ORDER BY Player_ID DESC LIMIT 1");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) {
                $stmt = $pdo->query("SELECT * FROM PLAYER ORDER BY Player_ID DESC LIMIT 1");
                $row = $stmt->fetch();
            }
            sendJSON(['success' => true, 'data' => $row]);
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        $required = ['Name', 'Nationality', 'Role', 'Batting_Style'];
        foreach ($required as $field) {
            if (empty($data[$field])) sendJSON(['success' => false, 'error' => "$field is required"]);
        }
        $stmt = $pdo->prepare(
            "INSERT INTO PLAYER (Name, Nationality, Role, Batting_Style, Bowling_Style)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            trim($data['Name']),
            trim($data['Nationality']),
            $data['Role'],
            $data['Batting_Style'],
            $data['Bowling_Style'] ?? 'N/A'
        ]);
        $playerId = $pdo->lastInsertId();

        // Optionally assign to a team
        if (!empty($data['Team_ID'])) {
            $stmt2 = $pdo->prepare("INSERT IGNORE INTO SIGNS (Team_ID, Player_ID) VALUES (?, ?)");
            $stmt2->execute([$data['Team_ID'], $playerId]);
        }
        sendJSON(['success' => true, 'id' => $playerId, 'message' => 'Player added successfully']);
        break;

    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['Player_ID'])) sendJSON(['success' => false, 'error' => 'Player_ID required']);
        $stmt = $pdo->prepare(
            "UPDATE PLAYER SET Name=?, Nationality=?, Role=?, Batting_Style=?, Bowling_Style=?
             WHERE Player_ID=?"
        );
        $stmt->execute([
            trim($data['Name']),
            trim($data['Nationality']),
            $data['Role'],
            $data['Batting_Style'],
            $data['Bowling_Style'] ?? 'N/A',
            $data['Player_ID']
        ]);
        sendJSON(['success' => true, 'message' => 'Player updated successfully']);
        break;

    case 'DELETE':
        $id = $_GET['id'] ?? null;
        if (!$id) sendJSON(['success' => false, 'error' => 'Player ID required']);
        $stmt = $pdo->prepare("DELETE FROM PLAYER WHERE Player_ID = ?");
        $stmt->execute([$id]);
        sendJSON(['success' => true, 'message' => 'Player deleted successfully']);
        break;

    default:
        http_response_code(405);
        sendJSON(['error' => 'Method not allowed']);
}
?>
