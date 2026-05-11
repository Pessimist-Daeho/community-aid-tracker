<?php
header('Content-Type: application/json');
require_once '../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$res = ['status' => 'error', 'message' => 'Invalid request'];

switch ($method) {
    case 'GET':
        $s = $_GET['search'] ?? '';
        $stmt = $pdo->prepare("SELECT * FROM aid_items WHERE item_name LIKE ? OR category LIKE ? ORDER BY item_name");
        $stmt->execute(["%$s%", "%$s%"]);
        $res = ['status' => 'success', 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
        break;

    case 'POST':
        $act = $_POST['action'] ?? '';
        if ($act === 'create') {
            $stmt = $pdo->prepare("INSERT INTO aid_items (item_name, category, unit, stock_quantity) VALUES (?, ?, ?, ?)");
            $stmt->execute([
                trim($_POST['item_name'] ?? ''),
                $_POST['category'] ?? 'Food',
                $_POST['unit'] ?? '',
                (int)($_POST['stock_quantity'] ?? 0)
            ]);
            $res = ['status' => 'success', 'message' => 'Aid Item added successfully'];
        } elseif ($act === 'update') {
            $stmt = $pdo->prepare("UPDATE aid_items SET item_name=?, category=?, unit=?, stock_quantity=? WHERE item_id=?");
            $stmt->execute([
                trim($_POST['item_name'] ?? ''),
                $_POST['category'] ?? 'Food',
                $_POST['unit'] ?? '',
                (int)($_POST['stock_quantity'] ?? 0),
                $_POST['item_id']
            ]);
            $res = ['status' => 'success', 'message' => 'Aid Item updated successfully'];
        }
        break;

    case 'DELETE':
        $id = $_POST['id'] ?? 0;
        if ($id) {
            $pdo->prepare("DELETE FROM aid_items WHERE item_id=?")->execute([$id]);
            $res = ['status' => 'success', 'message' => 'Aid Item deleted successfully'];
        }
        break;
}

echo json_encode($res);
?>
