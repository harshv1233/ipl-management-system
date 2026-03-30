<?php
// ============================================================
// teams.php — CRUD operations for TEAM entity
// ============================================================
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

require_once 'db_connect.php';

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];

// Handle preflight
if ($method === 'OPTIONS') { http_response_code(200); exit; }

switch ($method) {

    // ---- READ ----
    case 'GET':
        $action = $_GET['action'] ?? 'all';
        $id     = $_GET['id'] ?? null;
        $search = $_GET['search'] ?? null;
        $nav    = $_GET['nav'] ?? null;

        if ($action === 'all') {
            // Fetch all teams with sponsor info and player count
            $sql = "SELECT t.Team_ID, t.Team_Name,
                           COUNT(DISTINCT s.Player_ID) AS Player_Count,
                           COALESCE(SUM(sb.Sponsor_Amount), 0) AS Total_Sponsorship
                    FROM TEAM t
                    LEFT JOIN SIGNS s ON t.Team_ID = s.Team_ID
                    LEFT JOIN SPONSORED_BY sb ON t.Team_ID = sb.Team_ID
                    GROUP BY t.Team_ID, t.Team_Name
                    ORDER BY t.Team_ID";
            $stmt = $pdo->query($sql);
            sendJSON(['success' => true, 'data' => $stmt->fetchAll()]);

        } elseif ($action === 'single' && $id) {
            $stmt = $pdo->prepare("SELECT * FROM TEAM WHERE Team_ID = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            sendJSON($row ? ['success' => true, 'data' => $row] : ['success' => false, 'error' => 'Not found']);

        } elseif ($action === 'search' && $search) {
            $stmt = $pdo->prepare("SELECT * FROM TEAM WHERE Team_Name LIKE ? ORDER BY Team_ID");
            $stmt->execute(["%$search%"]);
            sendJSON(['success' => true, 'data' => $stmt->fetchAll()]);

        } elseif ($nav === 'first') {
            $stmt = $pdo->query("SELECT * FROM TEAM ORDER BY Team_ID ASC LIMIT 1");
            sendJSON(['success' => true, 'data' => $stmt->fetch()]);

        } elseif ($nav === 'last') {
            $stmt = $pdo->query("SELECT * FROM TEAM ORDER BY Team_ID DESC LIMIT 1");
            sendJSON(['success' => true, 'data' => $stmt->fetch()]);

        } elseif ($nav === 'next' && $id) {
            $stmt = $pdo->prepare("SELECT * FROM TEAM WHERE Team_ID > ? ORDER BY Team_ID ASC LIMIT 1");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) { // Wrap to first
                $stmt = $pdo->query("SELECT * FROM TEAM ORDER BY Team_ID ASC LIMIT 1");
                $row = $stmt->fetch();
            }
            sendJSON(['success' => true, 'data' => $row]);

        } elseif ($nav === 'prev' && $id) {
            $stmt = $pdo->prepare("SELECT * FROM TEAM WHERE Team_ID < ? ORDER BY Team_ID DESC LIMIT 1");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) { // Wrap to last
                $stmt = $pdo->query("SELECT * FROM TEAM ORDER BY Team_ID DESC LIMIT 1");
                $row = $stmt->fetch();
            }
            sendJSON(['success' => true, 'data' => $row]);
        }
        break;

    // ---- CREATE ----
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['Team_Name'])) {
            sendJSON(['success' => false, 'error' => 'Team name is required']);
        }
        $stmt = $pdo->prepare("INSERT INTO TEAM (Team_Name) VALUES (?)");
        $stmt->execute([trim($data['Team_Name'])]);
        sendJSON(['success' => true, 'id' => $pdo->lastInsertId(), 'message' => 'Team added successfully']);
        break;

    // ---- UPDATE ----
    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['Team_ID']) || empty($data['Team_Name'])) {
            sendJSON(['success' => false, 'error' => 'Team_ID and Team_Name required']);
        }
        $stmt = $pdo->prepare("UPDATE TEAM SET Team_Name = ? WHERE Team_ID = ?");
        $stmt->execute([trim($data['Team_Name']), $data['Team_ID']]);
        sendJSON(['success' => true, 'message' => 'Team updated successfully']);
        break;

    // ---- DELETE ----
    case 'DELETE':
        $id = $_GET['id'] ?? null;
        if (!$id) sendJSON(['success' => false, 'error' => 'Team ID required']);
        $stmt = $pdo->prepare("DELETE FROM TEAM WHERE Team_ID = ?");
        $stmt->execute([$id]);
        sendJSON(['success' => true, 'message' => 'Team deleted successfully']);
        break;

    default:
        http_response_code(405);
        sendJSON(['error' => 'Method not allowed']);
}
?>
