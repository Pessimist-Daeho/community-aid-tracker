<?php
header('Content-Type: application/json');
require_once '../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$res = ['status' => 'error', 'message' => 'Invalid request'];

switch ($method) {
    case 'GET':
        $s = $_GET['search'] ?? '';
        $stmt = $pdo->prepare("SELECT * FROM beneficiaries WHERE full_name LIKE ? OR address LIKE ? ORDER BY full_name");
        $stmt->execute(["%$s%", "%$s%"]);
        $res = ['status' => 'success', 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
        break;

    case 'POST':
        $act = $_POST['action'] ?? '';
        if ($act === 'create') {
            $stmt = $pdo->prepare("INSERT INTO beneficiaries (full_name, address, contact, family_size) VALUES (?, ?, ?, ?)");
            $stmt->execute([
                $_POST['full_name'] ?? '',
                $_POST['address'] ?? '',
                $_POST['contact'] ?? '',
                (int)($_POST['family_size'] ?? 0)
            ]);
            $res = ['status' => 'success', 'message' => 'Beneficiary added successfully'];
        } elseif ($act === 'update') {
            $stmt = $pdo->prepare("UPDATE beneficiaries SET full_name=?, address=?, contact=?, family_size=? WHERE beneficiary_id=?");
            $stmt->execute([
                $_POST['full_name'] ?? '',
                $_POST['address'] ?? '',
                $_POST['contact'] ?? '',
                (int)($_POST['family_size'] ?? 0),
                $_POST['beneficiary_id']
            ]);
            $res = ['status' => 'success', 'message' => 'Beneficiary updated successfully'];
        }
        break;

    case 'DELETE':
        $id = $_POST['id'] ?? 0;
        if ($id) {
            $pdo->prepare("DELETE FROM beneficiaries WHERE beneficiary_id=?")->execute([$id]);
            $res = ['status' => 'success', 'message' => 'Beneficiary deleted successfully'];
        }
        break;
}

echo json_encode($res);
?>