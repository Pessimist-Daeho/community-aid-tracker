<?php
header('Content-Type: application/json');
require_once '../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$res = ['status' => 'error', 'message' => 'Invalid request'];

switch ($method) {
    case 'GET':
        $s = $_GET['search'] ?? '';
        $stmt = $pdo->prepare("
            SELECT dt.*, 
                   b.full_name AS beneficiary_name,
                   a.item_name, a.unit,
                   v.full_name AS volunteer_name
            FROM distributions dt
            LEFT JOIN beneficiaries b ON dt.beneficiary_id = b.beneficiary_id
            LEFT JOIN aid_items a ON dt.item_id = a.item_id
            LEFT JOIN volunteers v ON dt.volunteer_id = v.volunteer_id
            WHERE b.full_name LIKE ? OR a.item_name LIKE ? OR v.full_name LIKE ?
            ORDER BY dt.distribution_date DESC
        ");
        $stmt->execute(["%$s%", "%$s%", "%$s%"]);
        $res = ['status' => 'success', 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
        break;

    case 'POST':
        $act = $_POST['action'] ?? '';
        if ($act === 'create') {
            // Check stock
            if (!empty($_POST['item_id'])) {
                $stock = $pdo->prepare("SELECT stock_quantity FROM aid_items WHERE item_id = ?");
                $stock->execute([$_POST['item_id']]);
                $row = $stock->fetch(PDO::FETCH_ASSOC);
                if ($row && $row['stock_quantity'] < (int)$_POST['quantity']) {
                    echo json_encode(['status' => 'error', 'message' => 'Insufficient stock. Available: ' . $row['stock_quantity']]);
                    exit;
                }
                $pdo->prepare("UPDATE aid_items SET stock_quantity = stock_quantity - ? WHERE item_id = ?")
                    ->execute([(int)$_POST['quantity'], $_POST['item_id']]);
            }
            $stmt = $pdo->prepare("INSERT INTO distributions (beneficiary_id, item_id, volunteer_id, quantity, distribution_date, notes) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $_POST['beneficiary_id'] ?: null,
                $_POST['item_id'] ?: null,
                $_POST['volunteer_id'] ?: null,
                (int)($_POST['quantity'] ?? 0),
                $_POST['distribution_date'] ?: date('Y-m-d'),
                $_POST['notes'] ?? ''
            ]);
            $res = ['status' => 'success', 'message' => 'Distribution recorded successfully'];
        } elseif ($act === 'update') {
            $old = $pdo->prepare("SELECT * FROM distributions WHERE distribution_id = ?");
            $old->execute([$_POST['distribution_id']]);
            $oldRec = $old->fetch(PDO::FETCH_ASSOC);

            // Reverse old stock deduction
            if ($oldRec && $oldRec['item_id']) {
                $pdo->prepare("UPDATE aid_items SET stock_quantity = stock_quantity + ? WHERE item_id = ?")
                    ->execute([$oldRec['quantity'], $oldRec['item_id']]);
            }

            // Check new stock
            if (!empty($_POST['item_id'])) {
                $stock = $pdo->prepare("SELECT stock_quantity FROM aid_items WHERE item_id = ?");
                $stock->execute([$_POST['item_id']]);
                $row = $stock->fetch(PDO::FETCH_ASSOC);
                if ($row && $row['stock_quantity'] < (int)$_POST['quantity']) {
                    // Restore old deduction
                    if ($oldRec && $oldRec['item_id']) {
                        $pdo->prepare("UPDATE aid_items SET stock_quantity = stock_quantity - ? WHERE item_id = ?")
                            ->execute([$oldRec['quantity'], $oldRec['item_id']]);
                    }
                    echo json_encode(['status' => 'error', 'message' => 'Insufficient stock. Available: ' . $row['stock_quantity']]);
                    exit;
                }
                $pdo->prepare("UPDATE aid_items SET stock_quantity = stock_quantity - ? WHERE item_id = ?")
                    ->execute([(int)$_POST['quantity'], $_POST['item_id']]);
            }

            $stmt = $pdo->prepare("UPDATE distributions SET beneficiary_id=?, item_id=?, volunteer_id=?, quantity=?, distribution_date=?, notes=? WHERE distribution_id=?");
            $stmt->execute([
                $_POST['beneficiary_id'] ?: null,
                $_POST['item_id'] ?: null,
                $_POST['volunteer_id'] ?: null,
                (int)($_POST['quantity'] ?? 0),
                $_POST['distribution_date'] ?: date('Y-m-d'),
                $_POST['notes'] ?? '',
                $_POST['distribution_id']
            ]);
            $res = ['status' => 'success', 'message' => 'Distribution updated successfully'];
        }
        break;

    case 'DELETE':
        $id = $_POST['id'] ?? 0;
        if ($id) {
            $d = $pdo->prepare("SELECT * FROM distributions WHERE distribution_id = ?");
            $d->execute([$id]);
            $rec = $d->fetch(PDO::FETCH_ASSOC);
            if ($rec && $rec['item_id']) {
                $pdo->prepare("UPDATE aid_items SET stock_quantity = stock_quantity + ? WHERE item_id = ?")
                    ->execute([$rec['quantity'], $rec['item_id']]);
            }
            $pdo->prepare("DELETE FROM distributions WHERE distribution_id=?")->execute([$id]);
            $res = ['status' => 'success', 'message' => 'Distribution deleted successfully'];
        }
        break;
}

echo json_encode($res);
?>
