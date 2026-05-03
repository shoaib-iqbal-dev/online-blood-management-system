<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

$user_id = $_SESSION['user_id'];

// Get blood bank info for this admin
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

// Handle marking donation as done
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['appointment_id'])) {
    $appointment_id = intval($_POST['appointment_id']);
    $donation_date = $_POST['donation_date'] ?? date('Y-m-d');
    $message = htmlspecialchars($_POST['message'] ?? '', ENT_QUOTES);

    // Get appointment info
    $stmt = $conn->prepare("SELECT donor_id, status FROM appointments WHERE id = ? AND bank_id = ?");
    $stmt->bind_param("ii", $appointment_id, $bank_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $appointment = $res->fetch_assoc();
    $stmt->close();

    if ($appointment && strcasecmp(trim($appointment['status']), 'Approved') === 0) {
        $donor_id = $appointment['donor_id'];

        // Check if donation already exists
        $check_stmt = $conn->prepare("SELECT id FROM donations WHERE donor_id=? AND bank_id=?");
        $check_stmt->bind_param("ii", $donor_id, $bank_id);
        $check_stmt->execute();
        $check_res = $check_stmt->get_result();
        $check_stmt->close();

        if ($check_res->num_rows === 0) {
            // Insert into donations table
            $stmt = $conn->prepare("INSERT INTO donations (donor_id, bank_id, donation_date, status, message) VALUES (?, ?, ?, 'done', ?)");
            $stmt->bind_param("iiss", $donor_id, $bank_id, $donation_date, $message);
            $stmt->execute();
            $stmt->close();

            $success_msg = "Donation marked as done successfully.";
        } else {
            $error_msg = "Donation is already marked as done.";
        }
    } else {
        $error_msg = "Cannot mark donation as done. Appointment is not approved.";
    }
}

// Handle filter
$status_filter_sql = '';
if (isset($_GET['status'])) {
    if ($_GET['status'] === 'pending') {
        $status_filter_sql = " AND d.id IS NULL";
    } elseif ($_GET['status'] === 'done') {
        $status_filter_sql = " AND d.status = 'done'";
    }
}

// Fetch approved appointments with donations status
$sql = "
    SELECT a.id AS appointment_id, a.appointment_date, u.name AS donor_name, u.email, u.phone,
           IF(d.id IS NULL, 'pending', 'done') AS donation_status
    FROM appointments a
    JOIN users u ON a.donor_id = u.id
    LEFT JOIN donations d ON d.donor_id = a.donor_id AND d.bank_id = a.bank_id
    WHERE a.bank_id = ? AND a.status = 'Approved' $status_filter_sql
    ORDER BY a.appointment_date ASC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $bank_id);
$stmt->execute();
$appointments = $stmt->get_result();
$stmt->close();

include "sidebar.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Donations</title>
<style>
body { margin:0; font-family:Poppins,sans-serif; background:#f5f5f5; }
.main-content { margin-left:250px; padding:40px; }
h2 { color:#b71c1c; margin-bottom:20px; }
.back-btn { display:inline-block; background:#d32f2f; color:white; padding:10px 18px; border-radius:8px; text-decoration:none; font-weight:600; margin-bottom:20px; }
.back-btn:hover { background:#b71c1c; }
.filter-links { margin-bottom:15px; }
.filter-links a { margin-right:10px; text-decoration:none; color:#0277bd; font-weight:500; }
.filter-links a.active { font-weight:bold; color:#d32f2f; }
table { width:100%; border-collapse: collapse; background:#fff; border-radius:12px; overflow: hidden; box-shadow:0 4px 12px rgba(0,0,0,0.1); }
table th, table td { padding:12px; border-bottom:1px solid #ddd; text-align:left; }
table th { background:#d32f2f; color:white; }
.action-btn { display:inline-block; background:#0277bd; color:#fff; padding:6px 12px; border-radius:6px; font-size:14px; margin-right:5px; cursor:pointer; border:none; }
.action-btn:hover { background:#01579b; }
input.date-input, input.message-input { padding:6px 8px; border-radius:6px; border:1px solid #ccc; margin-right:5px; }
.success { color:green; margin-bottom:10px; }
.error { color:red; margin-bottom:10px; }
.status-done { color:green; font-weight:bold; }
.status-pending { color:orange; font-weight:bold; }
</style>
</head>
<body>
<div class="main-content">
<h2>Manage Donations - <?= htmlspecialchars($bank_name) ?></h2>
<a href="dashboard.php" class="back-btn">← Back to Dashboard</a>

<div class="filter-links">
    <a href="manage_donations.php" class="<?= empty($_GET['status']) ? 'active' : '' ?>">All</a>
    <a href="manage_donations.php?status=pending" class="<?= (isset($_GET['status']) && $_GET['status']=='pending') ? 'active' : '' ?>">Pending</a>
    <a href="manage_donations.php?status=done" class="<?= (isset($_GET['status']) && $_GET['status']=='done') ? 'active' : '' ?>">Done</a>
</div>

<?php if(!empty($success_msg)): ?>
    <p class="success"><?= htmlspecialchars($success_msg) ?></p>
<?php endif; ?>
<?php if(!empty($error_msg)): ?>
    <p class="error"><?= htmlspecialchars($error_msg) ?></p>
<?php endif; ?>

<?php if ($appointments->num_rows > 0): ?>
    <table>
        <tr>
            <th>#</th>
            <th>Donor Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Appointment Date</th>
            <th>Donation Status</th>
            <th>Action</th>
        </tr>
        <?php $i=1; while($row = $appointments->fetch_assoc()): ?>
        <tr>
            <td><?= $i++ ?></td>
            <td><?= htmlspecialchars($row['donor_name']) ?></td>
            <td><?= htmlspecialchars($row['email']) ?></td>
            <td><?= htmlspecialchars($row['phone']) ?></td>
            <td><?= date("d M Y", strtotime($row['appointment_date'])) ?></td>
            <td class="<?= $row['donation_status'] === 'done' ? 'status-done' : 'status-pending' ?>">
                <?= ucfirst($row['donation_status']) ?>
            </td>
            <td>
                <?php if($row['donation_status'] === 'pending'): ?>
                <form method="post" style="display:flex; align-items:center;">
                    <input type="hidden" name="appointment_id" value="<?= $row['appointment_id'] ?>">
                    <input type="date" name="donation_date" value="<?= date('Y-m-d') ?>" class="date-input" required>
                    <input type="text" name="message" placeholder="Optional message" class="message-input">
                    <button type="submit" class="action-btn">Mark Done</button>
                </form>
                <?php else: ?>
                    <span class="status-done">Done</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
<?php else: ?>
    <p>No approved appointments found.</p>
<?php endif; ?>
</div>
</body>
</html>
