<?php
header('Content-Type: application/json');
require_once '../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$res = ['status' => 'error', 'message' => 'Invalid request'];

switch ($method) {
    case 'GET':
        $s = $_GET['search'] ?? '';
        $stmt = $pdo->prepare("SELECT * FROM volunteers WHERE full_name LIKE ? OR availability LIKE ? ORDER BY full_name");
        $stmt->execute(["%$s%", "%$s%"]);
        $res = ['status' => 'success', 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
        break;

    case 'POST':
        $act = $_POST['action'] ?? '';
        if ($act === 'create') {
            $stmt = $pdo->prepare("INSERT INTO volunteers (full_name, contact, availability) VALUES (?, ?, ?)");
            $stmt->execute([
                trim($_POST['full_name'] ?? ''),
                $_POST['contact'] ?? '',
                $_POST['availability'] ?? 'Anytime'
            ]);
            $res = ['status' => 'success', 'message' => 'Volunteer added successfully'];
        } elseif ($act === 'update') {
            $stmt = $pdo->prepare("UPDATE volunteers SET full_name=?, contact=?, availability=? WHERE volunteer_id=?");
            $stmt->execute([
                trim($_POST['full_name'] ?? ''),
                $_POST['contact'] ?? '',
                $_POST['availability'] ?? 'Anytime',
                $_POST['volunteer_id']
            ]);
            $res = ['status' => 'success', 'message' => 'Volunteer updated successfully'];
        }
        break;

    case 'DELETE':
        $id = $_POST['id'] ?? 0;
        if ($id) {
            $pdo->prepare("DELETE FROM volunteers WHERE volunteer_id=?")->execute([$id]);
            $res = ['status' => 'success', 'message' => 'Volunteer deleted successfully'];
        }
        break;
}

echo json_encode($res);
?>
