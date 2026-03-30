<?php
// ============================================================
// helpers.php — Returns dropdown data (teams, stadiums, umpires)
// ============================================================
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

require_once 'db_connect.php';
$pdo = getDB();

$type = $_GET['type'] ?? '';

switch ($type) {
    case 'teams':
        $stmt = $pdo->query("SELECT Team_ID, Team_Name FROM TEAM ORDER BY Team_Name");
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        break;
    case 'stadiums':
        $stmt = $pdo->query("SELECT Stadium_ID, Stadium_Name, City FROM STADIUM ORDER BY Stadium_Name");
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        break;
    case 'umpires':
        $stmt = $pdo->query("SELECT Umpire_ID, Name, Country FROM UMPIRE ORDER BY Name");
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        break;
    case 'umpires_all':
        $stmt = $pdo->query("SELECT * FROM UMPIRE ORDER BY Umpire_ID");
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        break;
    case 'contracts':
        $sql = "SELECT pc.*, p.Name AS Player_Name, t.Team_Name
                FROM PLAYER_CONTRACT pc
                JOIN PLAYER p ON pc.Player_ID = p.Player_ID
                JOIN TEAM t ON pc.Team_ID = t.Team_ID
                ORDER BY pc.Year DESC, pc.Price DESC";
        $stmt = $pdo->query($sql);
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        break;
    case 'dashboard':
        // Dashboard stats
        $stats = [];
        $stats['teams']   = $pdo->query("SELECT COUNT(*) as c FROM TEAM")->fetch()['c'];
        $stats['players'] = $pdo->query("SELECT COUNT(*) as c FROM PLAYER")->fetch()['c'];
        $stats['matches'] = $pdo->query("SELECT COUNT(*) as c FROM `MATCH`")->fetch()['c'];
        $stats['sponsors']= $pdo->query("SELECT COUNT(*) as c FROM SPONSOR")->fetch()['c'];
        $stats['stadiums']= $pdo->query("SELECT COUNT(*) as c FROM STADIUM")->fetch()['c'];
        $stats['total_prize'] = $pdo->query("SELECT SUM(Sponsor_Amount) as s FROM SPONSORED_BY")->fetch()['s'];
        echo json_encode(['success' => true, 'data' => $stats]);
        break;
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid type']);
}
?>
