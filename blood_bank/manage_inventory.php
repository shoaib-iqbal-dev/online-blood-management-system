<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

$user_id = $_SESSION['user_id'];

// Get bank info
$bank_stmt = $conn->prepare("SELECT id, bank_name FROM blood_banks WHERE admin_id = ? LIMIT 1");
$bank_stmt->bind_param("i", $user_id);
$bank_stmt->execute();
$bank_res = $bank_stmt->get_result();
$bank_row = $bank_res->fetch_assoc();
$bank_id = $bank_row['id'] ?? null;
$bank_name = $bank_row['bank_name'] ?? "";
$bank_stmt->close();

if (!$bank_id) die("Bank not found for this admin.");

// Low-stock threshold
$low_stock_threshold = 5;

// Handle add/remove actions
$msg = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $blood_type = $_POST['blood_type'] ?? '';
    $quantity = intval($_POST['quantity'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($blood_type && $quantity > 0) {
        // Check current stock
        $check_stmt = $conn->prepare("SELECT id, quantity FROM blood_inventory WHERE bank_id=? AND blood_type=? LIMIT 1");
        $check_stmt->bind_param("is", $bank_id, $blood_type);
        $check_stmt->execute();
        $check_res = $check_stmt->get_result();
        $row = $check_res->fetch_assoc();
        $check_stmt->close();

        if ($row) {
            $current_stock = (int)$row['quantity'];
            if ($action === 'add') {
                $new_qty = $current_stock + $quantity;
                $update_stmt = $conn->prepare("UPDATE blood_inventory SET quantity=?, last_updated=NOW() WHERE id=?");
                $update_stmt->bind_param("ii", $new_qty, $row['id']);
                $update_stmt->execute();
                $update_stmt->close();
                $msg = "✅ Added $quantity units to $blood_type. New stock: $new_qty units.";
            } elseif ($action === 'remove') {
                if ($quantity > $current_stock) {
                    $msg = "⚠️ Cannot remove $quantity units. Stock has only $current_stock units. Reduce the quantity to proceed.";
                } else {
                    $new_qty = $current_stock - $quantity;
                    $update_stmt = $conn->prepare("UPDATE blood_inventory SET quantity=?, last_updated=NOW() WHERE id=?");
                    $update_stmt->bind_param("ii", $new_qty, $row['id']);
                    $update_stmt->execute();
                    $update_stmt->close();
                    $msg = "✅ Removed $quantity units from $blood_type. New stock: $new_qty units.";
                }
            }
        } else {
            // Insert new blood type
            if ($action === 'add') {
                $insert_stmt = $conn->prepare("INSERT INTO blood_inventory (bank_id, blood_type, quantity, last_updated) VALUES (?, ?, ?, NOW())");
                $insert_stmt->bind_param("isi", $bank_id, $blood_type, $quantity);
                $insert_stmt->execute();
                $insert_stmt->close();
                $msg = "✅ New blood type $blood_type added with $quantity units.";
            } else {
                $msg = "⚠️ Cannot remove units. $blood_type does not exist in inventory.";
            }
        }
    } else {
        $msg = "⚠️ Please select a blood type and enter a quantity greater than 0.";
    }
}

// Fetch all blood types
$blood_groups = ['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'];
$inventory = [];
$stmt = $conn->prepare("SELECT blood_type, quantity FROM blood_inventory WHERE bank_id=?");
$stmt->bind_param("i", $bank_id);
$stmt->execute();
$res = $stmt->get_result();
while($row = $res->fetch_assoc()) {
    $inventory[$row['blood_type']] = (int)$row['quantity'];
}
$stmt->close();

include "sidebar.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Blood Inventory</title>
<style>
body { margin:0; font-family:Poppins,sans-serif; background:#f5f5f5; }
.main-content { margin-left:250px; padding:40px; }
h2 { color:#b71c1c; margin-bottom:20px; }
.back-btn { display:inline-block; background:#d32f2f; color:white; padding:10px 18px; border-radius:8px; text-decoration:none; font-weight:600; margin-bottom:20px; }
.back-btn:hover { background:#b71c1c; }
table { width:100%; border-collapse: collapse; background:#fff; border-radius:12px; overflow: hidden; box-shadow:0 4px 12px rgba(0,0,0,0.1); }
table th, table td { padding:12px; border-bottom:1px solid #ddd; text-align:center; }
table th { background:#d32f2f; color:white; }
form.inline-form { display:flex; justify-content:center; gap:5px; margin-bottom:0; }
input[type=number] { width:80px; padding:6px; border-radius:6px; border:1px solid #ccc; }
button { padding:6px 12px; border:none; border-radius:6px; background:#0277bd; color:white; cursor:pointer; }
button:hover { background:#01579b; }
.success { color:green; margin-bottom:10px; }
.error { color:red; margin-bottom:10px; }
.low-stock { color:red; font-weight:bold; }
</style>
</head>
<body>
<div class="main-content">
<h2>Blood Inventory - <?= htmlspecialchars($bank_name) ?></h2>
<a href="dashboard.php" class="back-btn">← Back to Dashboard</a>

<?php if($msg): ?>
    <p class="<?= strpos($msg,'✅')===0 ? 'success' : 'error' ?>"><?= htmlspecialchars($msg) ?></p>
<?php endif; ?>

<table>
<tr>
    <th>#</th>
    <th>Blood Type</th>
    <th>Units</th>
    <th>Action</th>
</tr>
<?php $i=1; foreach($blood_groups as $bg): 
    $qty = $inventory[$bg] ?? 0;
    $low = $qty < $low_stock_threshold;
?>
<tr>
    <td><?= $i++ ?></td>
    <td><?= $bg ?></td>
    <td class="<?= $low ? 'low-stock' : '' ?>"><?= $qty ?> <?= $low ? '⚠️ Low' : '' ?></td>
    <td>
        <form method="POST" class="inline-form">
            <input type="hidden" name="blood_type" value="<?= $bg ?>">
            <input type="number" name="quantity" min="1" placeholder="Units" required>
            <button type="submit" name="action" value="add">Add</button>
            <button type="submit" name="action" value="remove" <?= $qty == 0 ? 'disabled title="Stock is 0"' : '' ?>>Remove</button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</table>

</div>
</body>
</html>
