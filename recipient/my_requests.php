<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'recipient') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

// Get recipient_id from recipients table
$stmt = $conn->prepare("SELECT id FROM recipients WHERE user_id=?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$res = $stmt->get_result();
$recipient_row = $res->fetch_assoc();
$recipient_id = $recipient_row['id'] ?? 0;
$stmt->close();

if (!$recipient_id) {
    die("Recipient record not found.");
}

// Get filter option
$filter = $_GET['filter'] ?? 'all';
$where = "";
if ($filter === 'pending') $where = "AND br.status='pending'";
elseif ($filter === 'approved') $where = "AND br.status='approved'";
elseif ($filter === 'rejected') $where = "AND br.status='rejected'";

// Fetch requests
$query = "
    SELECT br.*, bb.bank_name
    FROM blood_requests br
    LEFT JOIN blood_banks bb ON br.bank_id = bb.id
    WHERE br.recipient_id = ? $where
    ORDER BY br.id DESC
";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $recipient_id);
$stmt->execute();
$result = $stmt->get_result();

include "sidebar.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Blood Requests</title>
<style>
body { margin:0; font-family:'Poppins',sans-serif; background:#f7f7f7; }
.main-content { margin-left:250px; padding:40px; }
h2 { color:#b71c1c; margin-bottom:20px; }

/* Back Button */
.back-btn { display:inline-block; background:#d32f2f; color:white; padding:10px 18px; border-radius:8px; text-decoration:none; font-weight:600; margin-bottom:25px; transition:0.2s; }
.back-btn:hover { background:#b71c1c; }

/* Filter Links */
.filter-links { margin-bottom:20px; }
.filter-links a { margin-right:15px; text-decoration:none; font-weight:500; color:#0277bd; }
.filter-links a.active { font-weight:bold; color:#d32f2f; }

/* Table */
table { width:100%; background:#fff; border-collapse:collapse; box-shadow:0 4px 12px rgba(0,0,0,0.1); border-radius:10px; overflow:hidden; }
table th, table td { padding:14px 16px; border-bottom:1px solid #eee; text-align:left; }
table th { background:#d32f2f; color:white; font-weight:600; }

/* Status badges */
.status { padding:6px 12px; border-radius:20px; font-size:14px; font-weight:600; text-transform:capitalize; }
.status.pending { background:#ffeb3b; color:#6d5c00; }
.status.approved { background:#4caf50; color:white; }
.status.rejected { background:#f44336; color:white; }
</style>
</head>
<body>

<div class="main-content">
    <h2>My Blood Requests</h2>

    <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>

    <div class="filter-links">
        <a href="?filter=all" class="<?= $filter==='all'?'active':'' ?>">All</a>
        <a href="?filter=pending" class="<?= $filter==='pending'?'active':'' ?>">Pending</a>
        <a href="?filter=approved" class="<?= $filter==='approved'?'active':'' ?>">Approved</a>
        <a href="?filter=rejected" class="<?= $filter==='rejected'?'active':'' ?>">Rejected</a>
    </div>

    <table>
        <tr>
            <th>#</th>
            <th>Blood Bank</th>
            <th>Blood Type</th>
            <th>Units</th>
            <th>Reason</th>
            <th>Status</th>
            <th>Date</th>
        </tr>
<?php $serial = 1; ?>
        <?php if ($result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $serial++ ?></td> <!-- Serial number -->
                    <td><?= htmlspecialchars($row['bank_name'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($row['blood_type']) ?></td>
                    <td><?= $row['units'] ?></td>
                    <td><?= htmlspecialchars($row['message'] ?? '') ?></td>
                    <td><span class="status <?= strtolower($row['status']) ?>"><?= $row['status'] ?></span></td>
                    <td><?= date("d M Y", strtotime($row['created_at'])) ?></td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="7" style="text-align:center; padding:20px; color:#777;">No requests found.</td>
            </tr>
        <?php endif; ?>
    </table>
</div>

</body>
</html>
