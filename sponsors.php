<?php
// ============================================================
// sponsors.php — CRUD operations for SPONSOR entity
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
            // Sponsors with total amount and teams sponsored
            $sql = "SELECT sp.*,
                           COUNT(sb.Team_ID) AS Teams_Sponsored,
                           COALESCE(SUM(sb.Sponsor_Amount), 0) AS Total_Amount
                    FROM SPONSOR sp
                    LEFT JOIN SPONSORED_BY sb ON sp.Sponsor_ID = sb.Sponsor_ID
                    GROUP BY sp.Sponsor_ID
                    ORDER BY Total_Amount DESC";
            $stmt = $pdo->query($sql);
            sendJSON(['success' => true, 'data' => $stmt->fetchAll()]);

        } elseif ($action === 'single' && $id) {
            $stmt = $pdo->prepare("SELECT * FROM SPONSOR WHERE Sponsor_ID = ?");
            $stmt->execute([$id]);
            sendJSON(['success' => true, 'data' => $stmt->fetch()]);

        } elseif ($action === 'search' && $search) {
            $stmt = $pdo->prepare("SELECT * FROM SPONSOR WHERE Company_Name LIKE ? OR Country LIKE ?");
            $stmt->execute(["%$search%", "%$search%"]);
            sendJSON(['success' => true, 'data' => $stmt->fetchAll()]);

        } elseif ($action === 'amount_summary') {
            // APPLICATION LOGIC: Sponsor Amount Calculation per team
            $sql = "SELECT t.Team_Name,
                           GROUP_CONCAT(sp.Company_Name SEPARATOR ', ') AS Sponsors,
                           SUM(sb.Sponsor_Amount) AS Total_Sponsorship,
                           COUNT(sb.Sponsor_ID) AS Num_Sponsors
                    FROM TEAM t
                    LEFT JOIN SPONSORED_BY sb ON t.Team_ID = sb.Team_ID
                    LEFT JOIN SPONSOR sp ON sb.Sponsor_ID = sp.Sponsor_ID
                    GROUP BY t.Team_ID, t.Team_Name
                    ORDER BY Total_Sponsorship DESC";
            $stmt = $pdo->query($sql);
            sendJSON(['success' => true, 'data' => $stmt->fetchAll()]);

        } elseif ($nav === 'first') {
            $stmt = $pdo->query("SELECT * FROM SPONSOR ORDER BY Sponsor_ID ASC LIMIT 1");
            sendJSON(['success' => true, 'data' => $stmt->fetch()]);

        } elseif ($nav === 'last') {
            $stmt = $pdo->query("SELECT * FROM SPONSOR ORDER BY Sponsor_ID DESC LIMIT 1");
            sendJSON(['success' => true, 'data' => $stmt->fetch()]);

        } elseif ($nav === 'next' && $id) {
            $stmt = $pdo->prepare("SELECT * FROM SPONSOR WHERE Sponsor_ID > ? ORDER BY Sponsor_ID ASC LIMIT 1");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) {
                $stmt = $pdo->query("SELECT * FROM SPONSOR ORDER BY Sponsor_ID ASC LIMIT 1");
                $row = $stmt->fetch();
            }
            sendJSON(['success' => true, 'data' => $row]);

        } elseif ($nav === 'prev' && $id) {
            $stmt = $pdo->prepare("SELECT * FROM SPONSOR WHERE Sponsor_ID < ? ORDER BY Sponsor_ID DESC LIMIT 1");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) {
                $stmt = $pdo->query("SELECT * FROM SPONSOR ORDER BY Sponsor_ID DESC LIMIT 1");
                $row = $stmt->fetch();
            }
            sendJSON(['success' => true, 'data' => $row]);
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['Company_Name']) || empty($data['Country'])) {
            sendJSON(['success' => false, 'error' => 'Company_Name and Country are required']);
        }
        $stmt = $pdo->prepare(
            "INSERT INTO SPONSOR (Company_Name, Country, Is_Title_Sponsor, Business_Domain)
             VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([
            trim($data['Company_Name']),
            trim($data['Country']),
            !empty($data['Is_Title_Sponsor']) ? 1 : 0,
            $data['Business_Domain'] ?? null
        ]);
        sendJSON(['success' => true, 'id' => $pdo->lastInsertId(), 'message' => 'Sponsor added']);
        break;

    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['Sponsor_ID'])) sendJSON(['success' => false, 'error' => 'Sponsor_ID required']);
        $stmt = $pdo->prepare(
            "UPDATE SPONSOR SET Company_Name=?, Country=?, Is_Title_Sponsor=?, Business_Domain=?
             WHERE Sponsor_ID=?"
        );
        $stmt->execute([
            trim($data['Company_Name']),
            trim($data['Country']),
            !empty($data['Is_Title_Sponsor']) ? 1 : 0,
            $data['Business_Domain'] ?? null,
            $data['Sponsor_ID']
        ]);
        sendJSON(['success' => true, 'message' => 'Sponsor updated successfully']);
        break;

    case 'DELETE':
        $id = $_GET['id'] ?? null;
        if (!$id) sendJSON(['success' => false, 'error' => 'Sponsor ID required']);
        $stmt = $pdo->prepare("DELETE FROM SPONSOR WHERE Sponsor_ID = ?");
        $stmt->execute([$id]);
        sendJSON(['success' => true, 'message' => 'Sponsor deleted successfully']);
        break;

    default:
        http_response_code(405);
        sendJSON(['error' => 'Method not allowed']);
}
?>
