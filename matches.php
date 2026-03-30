<?php
// ============================================================
// matches.php — CRUD operations for MATCH entity
// Also includes APPLICATION LOGIC: Match Result Calculation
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
        $nav    = $_GET['nav'] ?? null;

        if ($action === 'all') {
            // Get matches with stadium, umpire, and team results
            $sql = "SELECT m.Match_ID, m.Match_Date, m.Match_Type,
                           st.Stadium_Name, st.City,
                           u.Name AS Umpire_Name,
                           GROUP_CONCAT(t.Team_Name ORDER BY p.Result SEPARATOR ' vs ') AS Teams,
                           MAX(CASE WHEN p.Result='Win' THEN t.Team_Name END) AS Winner,
                           MAX(CASE WHEN p.Result='Win' THEN p.Team_Runs END) AS Winner_Runs,
                           MAX(CASE WHEN p.Result='Loss' THEN p.Team_Runs END) AS Loser_Runs,
                           MAX(CASE WHEN p.Result='Win' THEN p.Wickets_Lost END) AS Winner_Wickets
                    FROM `MATCH` m
                    LEFT JOIN STADIUM st ON m.Stadium_ID = st.Stadium_ID
                    LEFT JOIN UMPIRE u ON m.Umpire_ID = u.Umpire_ID
                    LEFT JOIN PLAYED p ON m.Match_ID = p.Match_ID
                    LEFT JOIN TEAM t ON p.Team_ID = t.Team_ID
                    GROUP BY m.Match_ID
                    ORDER BY m.Match_Date DESC";
            $stmt = $pdo->query($sql);
            sendJSON(['success' => true, 'data' => $stmt->fetchAll()]);

        } elseif ($action === 'single' && $id) {
            $stmt = $pdo->prepare("SELECT * FROM `MATCH` WHERE Match_ID = ?");
            $stmt->execute([$id]);
            sendJSON(['success' => true, 'data' => $stmt->fetch()]);

        } elseif ($action === 'performance') {
            // ============================================================
            // APPLICATION LOGIC: Team Performance Summary
            // Calculates wins, losses, run rate, net run rate
            // ============================================================
            $sql = "SELECT t.Team_Name,
                           COUNT(CASE WHEN p.Result='Win' THEN 1 END) AS Wins,
                           COUNT(CASE WHEN p.Result='Loss' THEN 1 END) AS Losses,
                           COUNT(CASE WHEN p.Result='Tie' THEN 1 END) AS Ties,
                           COUNT(*) AS Matches_Played,
                           COUNT(CASE WHEN p.Result='Win' THEN 1 END) * 2 AS Points,
                           ROUND(AVG(p.Team_Runs), 2) AS Avg_Runs,
                           SUM(p.Team_Runs) AS Total_Runs,
                           ROUND(AVG(p.Wickets_Lost), 2) AS Avg_Wickets
                    FROM TEAM t
                    LEFT JOIN PLAYED p ON t.Team_ID = p.Team_ID
                    GROUP BY t.Team_ID, t.Team_Name
                    ORDER BY Points DESC, Avg_Runs DESC";
            $stmt = $pdo->query($sql);
            sendJSON(['success' => true, 'data' => $stmt->fetchAll()]);

        } elseif ($nav === 'first') {
            $stmt = $pdo->query("SELECT * FROM `MATCH` ORDER BY Match_ID ASC LIMIT 1");
            sendJSON(['success' => true, 'data' => $stmt->fetch()]);

        } elseif ($nav === 'last') {
            $stmt = $pdo->query("SELECT * FROM `MATCH` ORDER BY Match_ID DESC LIMIT 1");
            sendJSON(['success' => true, 'data' => $stmt->fetch()]);

        } elseif ($nav === 'next' && $id) {
            $stmt = $pdo->prepare("SELECT * FROM `MATCH` WHERE Match_ID > ? ORDER BY Match_ID ASC LIMIT 1");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) {
                $stmt = $pdo->query("SELECT * FROM `MATCH` ORDER BY Match_ID ASC LIMIT 1");
                $row = $stmt->fetch();
            }
            sendJSON(['success' => true, 'data' => $row]);

        } elseif ($nav === 'prev' && $id) {
            $stmt = $pdo->prepare("SELECT * FROM `MATCH` WHERE Match_ID < ? ORDER BY Match_ID DESC LIMIT 1");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) {
                $stmt = $pdo->query("SELECT * FROM `MATCH` ORDER BY Match_ID DESC LIMIT 1");
                $row = $stmt->fetch();
            }
            sendJSON(['success' => true, 'data' => $row]);
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['Match_Date']) || empty($data['Match_Type'])) {
            sendJSON(['success' => false, 'error' => 'Match_Date and Match_Type are required']);
        }
        $stmt = $pdo->prepare(
            "INSERT INTO `MATCH` (Match_Date, Match_Type, Stadium_ID, Umpire_ID)
             VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([
            $data['Match_Date'],
            $data['Match_Type'],
            $data['Stadium_ID'] ?: null,
            $data['Umpire_ID'] ?: null
        ]);
        $matchId = $pdo->lastInsertId();

        // Insert PLAYED records for both teams if provided
        if (!empty($data['Team1_ID']) && !empty($data['Team2_ID'])) {
            $stmtP = $pdo->prepare(
                "INSERT INTO PLAYED (Match_ID, Team_ID, Team_Runs, Wickets_Lost, Result)
                 VALUES (?, ?, ?, ?, ?)"
            );

            // ---- APPLICATION LOGIC: Auto-calculate winner ----
            $t1Runs = (int)($data['Team1_Runs'] ?? 0);
            $t2Runs = (int)($data['Team2_Runs'] ?? 0);
            $t1Result = $t1Runs > $t2Runs ? 'Win' : ($t1Runs < $t2Runs ? 'Loss' : 'Tie');
            $t2Result = $t2Runs > $t1Runs ? 'Win' : ($t2Runs < $t1Runs ? 'Loss' : 'Tie');

            $stmtP->execute([$matchId, $data['Team1_ID'], $t1Runs, $data['Team1_Wickets'] ?? 0, $t1Result]);
            $stmtP->execute([$matchId, $data['Team2_ID'], $t2Runs, $data['Team2_Wickets'] ?? 0, $t2Result]);
        }

        sendJSON(['success' => true, 'id' => $matchId, 'message' => 'Match added successfully']);
        break;

    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['Match_ID'])) sendJSON(['success' => false, 'error' => 'Match_ID required']);
        $stmt = $pdo->prepare(
            "UPDATE `MATCH` SET Match_Date=?, Match_Type=?, Stadium_ID=?, Umpire_ID=?
             WHERE Match_ID=?"
        );
        $stmt->execute([
            $data['Match_Date'],
            $data['Match_Type'],
            $data['Stadium_ID'] ?: null,
            $data['Umpire_ID'] ?: null,
            $data['Match_ID']
        ]);
        sendJSON(['success' => true, 'message' => 'Match updated successfully']);
        break;

    case 'DELETE':
        $id = $_GET['id'] ?? null;
        if (!$id) sendJSON(['success' => false, 'error' => 'Match ID required']);
        $stmt = $pdo->prepare("DELETE FROM `MATCH` WHERE Match_ID = ?");
        $stmt->execute([$id]);
        sendJSON(['success' => true, 'message' => 'Match deleted successfully']);
        break;

    default:
        http_response_code(405);
        sendJSON(['error' => 'Method not allowed']);
}
?>
