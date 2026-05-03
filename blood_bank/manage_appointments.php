<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

$user_id = $_SESSION['user_id'];

// Get bank info for this admin
$bank_stmt = $conn->prepare("SELECT id, bank_name FROM blood_banks WHERE admin_id = ? LIMIT 1");
$bank_stmt->bind_param("i", $user_id);
$bank_stmt->execute();
$bank_res = $bank_stmt->get_result();
$bank_row = $bank_res->fetch_assoc();
$bank_id = $bank_row['id'] ?? null;
$bank_name = $bank_row['bank_name'] ?? "";
$bank_stmt->close();

if (!$bank_id) {
    die("Bank not found for this admin.");
}

// Check for filtering
$status_filter = $_GET['status'] ?? '';
$today = date('Y-m-d');

// Build query dynamically
$sql = "
    SELECT a.id, a.appointment_date, a.status AS appointment_status, a.message,
           u.name AS donor_name, d.blood_type
    FROM appointments a
    INNER JOIN users u ON a.donor_id = u.id
    LEFT JOIN donors d ON d.user_id = u.id
    WHERE a.bank_id = ?
";

if ($status_filter === 'pending') {
    $sql .= " AND a.status = 'Pending'";
} elseif ($status_filter === 'approved') {
    $sql .= " AND a.status = 'Approved'";
} elseif ($status_filter === 'today') {
    $sql .= " AND DATE(a.appointment_date) = ?";
}

$sql .= " ORDER BY a.appointment_date DESC";

$stmt = $conn->prepare($sql);

if ($status_filter === 'today') {
    $stmt->bind_param("is", $bank_id, $today);
} else {
    $stmt->bind_param("i", $bank_id);
}

$stmt->execute();
$appointments = $stmt->get_result();
$stmt->close();

include "sidebar.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Appointments</title>
<style>
body { margin:0; font-family:Poppins,sans-serif; background:#f5f5f5; }
.main-content { margin-left:250px; padding:40px; }
h2 { color:#b71c1c; margin-bottom:20px; }
.back-btn { display:inline-block; background:#d32f2f; color:white; padding:10px 18px; border-radius:8px; text-decoration:none; font-weight:600; margin-bottom:20px; }
.back-btn:hover { background:#b71c1c; }
table { width:100%; border-collapse: collapse; background:#fff; border-radius:12px; overflow: hidden; box-shadow:0 4px 12px rgba(0,0,0,0.1); }
table th, table td { padding:12px; border-bottom:1px solid #ddd; text-align:left; }
table th { background:#d32f2f; color:white; }
.status-pending { color:#0277bd; font-weight:600; }
.status-approved { color:green; font-weight:600; }
.status-rejected { color:red; font-weight:600; }
.action-btn { display:inline-block; background:#d32f2f; color:#fff; padding:6px 12px; border-radius:6px; text-decoration:none; font-size:14px; margin-right:5px; }
.action-btn:hover { background:#b71c1c; }
.date-input { padding:6px 8px; border-radius:6px; border:1px solid #ccc; margin-right:5px; }
</style>
</head>
<body>
<div class="main-content">
<h2>Manage Appointments - <?= htmlspecialchars($bank_name) ?></h2>
<a href="dashboard.php" class="back-btn">← Back to Dashboard</a>

<?php if ($appointments->num_rows > 0): ?>
    <table>
        <tr>
            <th>#</th>
            <th>Donor Name</th>
            <th>Blood Type</th>
            <th>Appointment Date</th>
            <th>Status</th>
            <th>Action</th>
        </tr>

        <?php $i = 1; while ($row = $appointments->fetch_assoc()): ?>
        <tr>
            <td><?= $i++ ?></td>
            <td><?= htmlspecialchars($row['donor_name'] ?? 'N/A') ?></td>
            <td><?= htmlspecialchars($row['blood_type'] ?? 'N/A') ?></td>
            <td><?= date("d M Y", strtotime($row['appointment_date'])) ?></td>
            <td class="status-<?= strtolower($row['appointment_status']) ?>"><?= ucfirst($row['appointment_status']) ?></td>

            <td>
                <!-- ALWAYS SHOW APPROVE + DATE + REJECT -->
                <form method="post" action="update_appointment.php" style="display:flex; align-items:center;">
                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                    
                    <!-- New date for rescheduling -->
                    <input type="date" name="new_date" value="<?= $row['appointment_date'] ?>" class="date-input">

                    <!-- Approve (also updates to new date) -->
                    <button type="submit" name="action" value="approve" class="action-btn">Approve</button>

                    <!-- Reject appointment -->
                    </form>
            </td>

        </tr>
        <?php endwhile; ?>

    </table>
<?php else: ?>
    <p>No appointments found.</p>
<?php endif; ?>
</div>
</body>
</html>
