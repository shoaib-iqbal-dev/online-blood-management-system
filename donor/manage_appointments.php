<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";
include "sidebar.php";

$bank_id = null;
$bank_name = "";

// Get bank info
$bank_stmt = $conn->prepare("SELECT id, bank_name FROM blood_banks WHERE admin_id=? LIMIT 1");
$bank_stmt->bind_param("i", $_SESSION['user_id']);
$bank_stmt->execute();
$res = $bank_stmt->get_result();
if ($row = $res->fetch_assoc()) {
    $bank_id = $row['id'];
    $bank_name = $row['bank_name'];
}
$bank_stmt->close();

// Handle approve/reject/reschedule/message actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $appt_id = (int)($_POST['appointment_id'] ?? 0);
    $message = trim($_POST['message'] ?? '');
    $new_date = $_POST['new_date'] ?? null;

    if ($appt_id && $action) {
        if ($action === 'approve') {
            $stmt = $conn->prepare("UPDATE appointments SET status='approved', message=? WHERE id=? AND bank_id=?");
            $stmt->bind_param("sii", $message, $appt_id, $bank_id);
            $stmt->execute();
            $stmt->close();
        } elseif ($action === 'reject') {
            $stmt = $conn->prepare("UPDATE appointments SET status='rejected', message=? WHERE id=? AND bank_id=?");
            $stmt->bind_param("sii", $message, $appt_id, $bank_id);
            $stmt->execute();
            $stmt->close();
        } elseif ($action === 'reschedule' && $new_date) {
            $stmt = $conn->prepare("UPDATE appointments SET appointment_date=?, message=? WHERE id=? AND bank_id=?");
            $stmt->bind_param("ssii", $new_date, $message, $appt_id, $bank_id);
            $stmt->execute();
            $stmt->close();
        }
    }
}

// Filter by status
$status_filter = $_GET['status'] ?? '';
$filter_sql = "";
if ($status_filter === 'pending') $filter_sql = "WHERE a.status='pending'";
elseif ($status_filter === 'approved') $filter_sql = "WHERE a.status='approved'";
elseif ($status_filter === 'today') $filter_sql = "WHERE DATE(a.appointment_date)=CURDATE()";

// Fetch appointments
$appointments = [];
if ($bank_id) {
    $sql = "
        SELECT a.*, u.name AS donor_name, u.email AS donor_email, u.phone AS donor_phone
        FROM appointments a
        JOIN users u ON a.donor_id = u.id
        WHERE a.bank_id=? " . ($filter_sql ? "AND " . substr($filter_sql, 6) : "") . "
        ORDER BY a.appointment_date ASC
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $bank_id);
    $stmt->execute();
    $appointments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Appointments - <?= htmlspecialchars($bank_name) ?></title>
<style>
body { margin:0; font-family:'Poppins',sans-serif; background:#f5f5f5; }
.main-content { margin-left:250px; padding:40px; }
h2 { color:#b71c1c; margin-bottom:20px; }

table { width:100%; border-collapse: collapse; background:#fff; border-radius:8px; overflow:hidden; }
th, td { padding:12px; text-align:left; border-bottom:1px solid #ddd; }
th { background:#d32f2f; color:#fff; }
tr:hover { background:#f2f2f2; }

form { display:inline; }

input[type=datetime-local], textarea { width:100%; padding:6px; border-radius:6px; border:1px solid #ccc; margin:3px 0; }

button { padding:6px 12px; border:none; border-radius:6px; cursor:pointer; font-weight:600; margin:2px; }
button.approve { background:#388e3c; color:#fff; }
button.reject { background:#c62828; color:#fff; }
button.reschedule { background:#0277bd; color:#fff; }
</style>
</head>
<body>
<div class="main-content">
<h2>Manage Appointments - <?= htmlspecialchars($bank_name) ?></h2>

<table>
<tr>
<th>ID</th>
<th>Donor</th>
<th>Email / Phone</th>
<th>Date & Time</th>
<th>Status</th>
<th>Message</th>
<th>Actions</th>
</tr>

<?php if ($appointments): ?>
<?php foreach($appointments as $appt): ?>
<tr>
    <td><?= $appt['id'] ?></td>
    <td><?= htmlspecialchars($appt['donor_name']) ?></td>
    <td><?= htmlspecialchars($appt['donor_email']) ?><br><?= htmlspecialchars($appt['donor_phone']) ?></td>
    <td><?= date("d M Y H:i", strtotime($appt['appointment_date'])) ?></td>
    <td><?= ucfirst($appt['status']) ?></td>
    <td><?= htmlspecialchars($appt['message']) ?></td>
    <td>
        <form method="post">
            <input type="hidden" name="appointment_id" value="<?= $appt['id'] ?>">
            <input type="hidden" name="action" value="approve">
            <textarea name="message" placeholder="Message (optional)"></textarea>
            <button type="submit" class="approve">Approve</button>
        </form>
        <form method="post">
            <input type="hidden" name="appointment_id" value="<?= $appt['id'] ?>">
            <input type="hidden" name="action" value="reject">
            <textarea name="message" placeholder="Message (optional)"></textarea>
            <button type="submit" class="reject">Reject</button>
        </form>
        <form method="post">
            <input type="hidden" name="appointment_id" value="<?= $appt['id'] ?>">
            <input type="hidden" name="action" value="reschedule">
            <input type="datetime-local" name="new_date" required>
            <textarea name="message" placeholder="Message (optional)"></textarea>
            <button type="submit" class="reschedule">Reschedule</button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
<?php else: ?>
<tr><td colspan="7">No appointments found.</td></tr>
<?php endif; ?>
</table>
</div>
</body>
</html>
