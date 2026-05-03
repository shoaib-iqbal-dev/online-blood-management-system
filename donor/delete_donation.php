<?php
session_start();

// Only donors can access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'donor') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

$donor_id = $_SESSION['user_id'];

// Check if ID exists
if (!isset($_GET['id'])) {
    header("Location: donation_history.php");
    exit;
}

$appointment_id = intval($_GET['id']);

// Fetch appointment status
$stmt = $conn->prepare("
    SELECT status 
    FROM appointments 
    WHERE id = ? AND donor_id = ?
    LIMIT 1
");
$stmt->bind_param("ii", $appointment_id, $donor_id);
$stmt->execute();
$result = $stmt->get_result();

// No record found
if ($result->num_rows === 0) {
    header("Location: donation_history.php");
    exit;
}

$appointment = $result->fetch_assoc();
$status = strtolower($appointment['status']);   // normalize status

// ❌ Block delete if approved or done
if ($status === 'approved' || $status === 'done') {
    $msg = "⚠️ You cannot delete this appointment because it is already approved or completed.";
    header("Location: donation_history.php?msg=" . urlencode($msg));
    exit;
}

// ✔ Status is pending or rejected → delete allowed
$stmt2 = $conn->prepare("
    DELETE FROM appointments 
    WHERE id = ? AND donor_id = ?
");
$stmt2->bind_param("ii", $appointment_id, $donor_id);

if ($stmt2->execute()) {
    $msg = "✅ Appointment deleted successfully!";
} else {
    $msg = "⚠️ Failed to delete appointment. Try again.";
}

header("Location: donation_history.php?msg=" . urlencode($msg));
exit;
?>
