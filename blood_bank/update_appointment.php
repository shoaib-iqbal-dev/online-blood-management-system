<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

if (!isset($_POST['id'], $_POST['action'])) {
    header("Location: manage_appointments.php?msg=Invalid request");
    exit;
}

$appointment_id = intval($_POST['id']);
$action = $_POST['action'];
$new_date = $_POST['new_date'] ?? null;

// Check appointment
$stmt = $conn->prepare("SELECT id FROM appointments WHERE id=? LIMIT 1");
$stmt->bind_param("i", $appointment_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) {
    header("Location: manage_appointments.php?msg=Appointment not found");
    exit;
}
$stmt->close();

if ($action === 'approve') {
    if ($new_date) {
        $stmt = $conn->prepare("UPDATE appointments SET status='Approved', appointment_date=? WHERE id=?");
        $stmt->bind_param("si", $new_date, $appointment_id);
    } else {
        $stmt = $conn->prepare("UPDATE appointments SET status='Approved' WHERE id=?");
        $stmt->bind_param("i", $appointment_id);
    }
    $stmt->execute();
    $msg = "Appointment approved.";
}

elseif ($action === 'reject') {
    $stmt = $conn->prepare("UPDATE appointments SET status='Rejected' WHERE id=?");
    $stmt->bind_param("i", $appointment_id);
    $stmt->execute();
    $msg = "Appointment rejected.";
}

header("Location: manage_appointments.php?msg=" . urlencode($msg));
exit;
?>
