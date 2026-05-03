<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

// Get current admin's bank
$user_id = $_SESSION['user_id'];
$bank_stmt = $conn->prepare("SELECT id, bank_name FROM blood_banks WHERE admin_id = ? LIMIT 1");
if (!$bank_stmt) die("Prepare failed: " . $conn->error);
$bank_stmt->bind_param("i", $user_id);
$bank_stmt->execute();
$bank_res = $bank_stmt->get_result();
$bank_row = $bank_res->fetch_assoc();
$bank_id = $bank_row['id'] ?? null;
$bank_name = $bank_row['bank_name'] ?? "";
$bank_stmt->close();

if (!$bank_id) die("No bank found for this admin.");

// Handle Approve/Reject actions
$alert = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'], $_POST['action'])) {
    $request_id = intval($_POST['request_id']);
    $action = strtolower($_POST['action']);
    $approved_units = isset($_POST['approved_units']) ? intval($_POST['approved_units']) : null;

    if ($action === 'approved' && $approved_units !== null) {
        // Get blood type of the request
        $stmt = $conn->prepare("SELECT blood_type FROM blood_requests WHERE id = ? AND bank_id = ?");
        $stmt->bind_param("ii", $request_id, $bank_id);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        $blood_type = $res['blood_type'] ?? null;
        $stmt->close();

        if ($blood_type) {
            // Check current stock
            $stmt = $conn->prepare("SELECT quantity FROM blood_inventory WHERE bank_id = ? AND blood_type = ?");
            $stmt->bind_param("is", $bank_id, $blood_type);
            $stmt->execute();
            $res = $stmt->get_result()->fetch_assoc();
            $current_stock = $res['quantity'] ?? 0;
            $stmt->close();

            if ($approved_units > $current_stock) {
                $alert = "Cannot approve $approved_units units. Only $current_stock units available in stock for $blood_type.";
            } else {
                // Approve request and reduce stock
                $stmt = $conn->prepare("UPDATE blood_requests SET status = ?, units = ? WHERE id = ? AND bank_id = ?");
                $stmt->bind_param("siii", $action, $approved_units, $request_id, $bank_id);
                $stmt->execute();
                $stmt->close();

                // Update inventory
                $stmt = $conn->prepare("UPDATE blood_inventory SET quantity = quantity - ? WHERE bank_id = ? AND blood_type = ?");
                $stmt->bind_param("iis", $approved_units, $bank_id, $blood_type);
                $stmt->execute();
                $stmt->close();
            }
        }
    } elseif ($action === 'rejected') {
        $stmt = $conn->prepare("UPDATE blood_requests SET status = ? WHERE id = ? AND bank_id = ?");
        $stmt->bind_param("sii", $action, $request_id, $bank_id);
        $stmt->execute();
        $stmt->close();
    }
}

// Filter option
$status_filter = $_GET['status'] ?? 'all';
$where_sql = "";
if ($status_filter === 'pending') $where_sql = "AND br.status='pending'";
elseif ($status_filter === 'approved') $where_sql = "AND br.status='approved'";
elseif ($status_filter === 'rejected') $where_sql = "AND br.status='rejected'";

// Fetch requests from both recipients and hospitals
$sql = "
    SELECT br.*, 
           COALESCE(u_recipient.name, u_hospital.name) AS requester_name,
           CASE WHEN br.recipient_id IS NOT NULL THEN 'Recipient' ELSE 'Hospital' END AS requester_type
    FROM blood_requests br
    LEFT JOIN recipients r ON br.recipient_id = r.id
    LEFT JOIN users u_recipient ON r.user_id = u_recipient.id
    LEFT JOIN hospitals h ON br.hospital_id = h.id
    LEFT JOIN users u_hospital ON h.user_id = u_hospital.id
    WHERE br.bank_id = ? $where_sql
    ORDER BY br.created_at DESC
";

$stmt = $conn->prepare($sql);
if (!$stmt) die("Prepare failed: " . $conn->error);
$stmt->bind_param("i", $bank_id);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();

include "sidebar.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Blood Requests</title>
<style>
body { margin:0; font-family:'Poppins',sans-serif; background:#f7f7f7; }
.main-content { margin-left:250px; padding:40px; }
h2 { color:#b71c1c; margin-bottom:20px; }
.alert { background:#f44336; color:white; padding:12px; margin-bottom:20px; border-radius:5px; }

/* Filter Links */
.filter-links { margin-bottom:20px; }
.filter-links a { margin-right:15px; text-decoration:none; font-weight:500; color:#0277bd; }
.filter-links a.active { font-weight:bold; color:#d32f2f; }

/* Table */
table { width:100%; background:#fff; border-collapse:collapse; box-shadow:0 4px 12px rgba(0,0,0,0.1); border-radius:10px; overflow:hidden; }
table th, table td { padding:14px 16px; border-bottom:1px solid #eee; text-align:left; }
table th { background:#d32f2f; color:white; font-weight:600; }

.status { padding:6px 12px; border-radius:20px; font-size:14px; font-weight:600; text-transform:capitalize; }
.status.pending { background:#ffeb3b; color:#6d5c00; }
.status.approved { background:#4caf50; color:white; }
.status.rejected { background:#f44336; color:white; }

.action-btn { display:inline-block; background:#0277bd; color:#fff; padding:6px 12px; border-radius:6px; font-size:14px; margin-right:5px; cursor:pointer; border:none; }
.action-btn:hover { background:#01579b; }

.units-input { width:60px; padding:4px; border-radius:4px; border:1px solid #ccc; text-align:center; }
</style>
</head>
<body>
<div class="main-content">
    <h2>Manage Blood Requests - <?= htmlspecialchars($bank_name) ?></h2>

    <?php if($alert): ?>
        <div class="alert"><?= htmlspecialchars($alert) ?></div>
    <?php endif; ?>

    <div class="filter-links">
        <a href="manage_requests.php" class="<?= empty($_GET['status']) ? 'active' : '' ?>">All</a>
        <a href="manage_requests.php?status=pending" class="<?= (isset($_GET['status']) && $_GET['status']=='pending') ? 'active' : '' ?>">Pending</a>
        <a href="manage_requests.php?status=approved" class="<?= (isset($_GET['status']) && $_GET['status']=='approved') ? 'active' : '' ?>">Approved</a>
        <a href="manage_requests.php?status=rejected" class="<?= (isset($_GET['status']) && $_GET['status']=='rejected') ? 'active' : '' ?>">Rejected</a>
    </div>

    <?php if ($result->num_rows > 0): ?>
        <table>
            <tr>
                <th>#</th>
                <th>Requester</th>
                <th>Type</th>
                <th>Blood Type</th>
                <th>Requested Units</th>
                <th>Reason</th>
                <th>Status</th>
                <th>Date</th>
                <th>Action</th>
            </tr>
            <?php $serial=1; ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $serial++ ?></td>
                    <td><?= htmlspecialchars($row['requester_name'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($row['requester_type']) ?></td>
                    <td><?= htmlspecialchars($row['blood_type']) ?></td>
                    <td><?= $row['units'] ?></td>
                    <td><?= htmlspecialchars($row['message'] ?? '') ?></td>
                    <td><span class="status <?= strtolower($row['status']) ?>"><?= ucfirst($row['status']) ?></span></td>
                    <td><?= date("d M Y", strtotime($row['created_at'])) ?></td>
                    <td>
                        <?php if($row['status']==='pending'): ?>
                        <form method="POST" style="display:flex; gap:5px; align-items:center;">
                            <input type="hidden" name="request_id" value="<?= $row['id'] ?>">
                            <input type="number" min="1" name="approved_units" value="<?= $row['units'] ?>" class="units-input" required>
                            <button name="action" value="approved" class="action-btn">Approve</button>
                            <button name="action" value="rejected" class="action-btn">Reject</button>
                        </form>
                        <?php else: ?>-
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <p>No requests found.</p>
    <?php endif; ?>
</div>
</body>
</html>
