<?php
header('Content-Type: application/json');
require_once '../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$res = ['status' => 'error', 'message' => 'Invalid request'];

switch ($method) {
    case 'GET':
        $s = $_GET['search'] ?? '';
        $stmt = $pdo->prepare("
            SELECT d.*, a.item_name, a.unit 
            FROM donations d 
            LEFT JOIN aid_items a ON d.item_id = a.item_id 
            WHERE d.donor_name LIKE ? OR a.item_name LIKE ?
            ORDER BY d.donation_date DESC
        ");
        $stmt->execute(["%$s%", "%$s%"]);
        $res = ['status' => 'success', 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
        break;

    case 'POST':
        $act = $_POST['action'] ?? '';
        if ($act === 'create') {
            $stmt = $pdo->prepare("INSERT INTO donations (donor_name, item_id, quantity, donation_date) VALUES (?, ?, ?, ?)");
            $stmt->execute([
                trim($_POST['donor_name'] ?? ''),
                $_POST['item_id'] ?: null,
                (int)($_POST['quantity'] ?? 0),
                $_POST['donation_date'] ?: date('Y-m-d')
            ]);
            if (!empty($_POST['item_id'])) {
                $pdo->prepare("UPDATE aid_items SET stock_quantity = stock_quantity + ? WHERE item_id = ?")
                    ->execute([(int)$_POST['quantity'], $_POST['item_id']]);
            }
            $res = ['status' => 'success', 'message' => 'Donation recorded successfully'];
        } elseif ($act === 'update') {
            $old = $pdo->prepare("SELECT * FROM donations WHERE donation_id = ?");
            $old->execute([$_POST['donation_id']]);
            $oldRec = $old->fetch(PDO::FETCH_ASSOC);

            $stmt = $pdo->prepare("UPDATE donations SET donor_name=?, item_id=?, quantity=?, donation_date=? WHERE donation_id=?");
            $stmt->execute([
                trim($_POST['donor_name'] ?? ''),
                $_POST['item_id'] ?: null,
                (int)($_POST['quantity'] ?? 0),
                $_POST['donation_date'] ?: date('Y-m-d'),
                $_POST['donation_id']
            ]);
            if ($oldRec && $oldRec['item_id']) {
                $pdo->prepare("UPDATE aid_items SET stock_quantity = stock_quantity - ? WHERE item_id = ?")
                    ->execute([$oldRec['quantity'], $oldRec['item_id']]);
            }
            if (!empty($_POST['item_id'])) {
                $pdo->prepare("UPDATE aid_items SET stock_quantity = stock_quantity + ? WHERE item_id = ?")
                    ->execute([(int)$_POST['quantity'], $_POST['item_id']]);
            }
            $res = ['status' => 'success', 'message' => 'Donation updated successfully'];
        }
        break;

    case 'DELETE':
        $id = $_POST['id'] ?? 0;
        if ($id) {
            $d = $pdo->prepare("SELECT * FROM donations WHERE donation_id = ?");
            $d->execute([$id]);
            $rec = $d->fetch(PDO::FETCH_ASSOC);
            if ($rec && $rec['item_id']) {
                $pdo->prepare("UPDATE aid_items SET stock_quantity = stock_quantity - ? WHERE item_id = ?")
                    ->execute([$rec['quantity'], $rec['item_id']]);
            }
            $pdo->prepare("DELETE FROM donations WHERE donation_id=?")->execute([$id]);
            $res = ['status' => 'success', 'message' => 'Donation deleted successfully'];
        }
        break;
}

echo json_encode($res);
?>
