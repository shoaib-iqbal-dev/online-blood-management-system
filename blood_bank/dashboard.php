<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

// Currently logged-in bank admin
$user_id = $_SESSION['user_id'];

// Get bank info
$bank_stmt = $conn->prepare("SELECT id, bank_name FROM blood_banks WHERE admin_id = ? LIMIT 1");
if (!$bank_stmt) die("Prepare failed (bank lookup): " . $conn->error);
$bank_stmt->bind_param("i", $user_id);
$bank_stmt->execute();
$bank_res = $bank_stmt->get_result();
$bank_row = $bank_res->fetch_assoc();
$bank_id = $bank_row['id'] ?? null;
$bank_name = $bank_row['bank_name'] ?? "";
$bank_stmt->close();

// ------------------ APPOINTMENTS ------------------
$pendingAppointments = $approvedAppointments = $todayAppointments = 0;
if ($bank_id) {
    $stmt = $conn->prepare("
        SELECT status, COUNT(*) AS cnt
        FROM appointments
        WHERE bank_id = ?
        GROUP BY status
    ");
    $stmt->bind_param("i", $bank_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $status = strtolower($row['status']);
        if ($status === 'pending') $pendingAppointments = (int)$row['cnt'];
        if ($status === 'approved') $approvedAppointments = (int)$row['cnt'];
    }
    $stmt->close();

    // Today's appointments
    $today = date('Y-m-d');
    $stmt2 = $conn->prepare("
        SELECT COUNT(*) AS today_cnt
        FROM appointments
        WHERE bank_id = ? AND DATE(appointment_date) = ?
    ");
    $stmt2->bind_param("is", $bank_id, $today);
    $stmt2->execute();
    $todayAppointments = (int)$stmt2->get_result()->fetch_assoc()['today_cnt'];
    $stmt2->close();
}

// ------------------ DONATIONS ------------------
// Pending donations = approved appointments not yet marked done
$pendingDonations = 0;
if ($bank_id) {
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS pending_cnt
        FROM appointments a
        LEFT JOIN donations d ON d.donor_id = a.donor_id AND d.bank_id = a.bank_id
        WHERE a.bank_id = ? AND a.status='Approved' AND d.id IS NULL
    ");
    $stmt->bind_param("i", $bank_id);
    $stmt->execute();
    $pendingDonations = (int)$stmt->get_result()->fetch_assoc()['pending_cnt'];
    $stmt->close();

    // Completed donations = donations table
    $stmt2 = $conn->prepare("
        SELECT COUNT(*) AS done_cnt
        FROM donations
        WHERE bank_id = ? AND status='done'
    ");
    $stmt2->bind_param("i", $bank_id);
    $stmt2->execute();
    $completedDonations = (int)$stmt2->get_result()->fetch_assoc()['done_cnt'];
    $stmt2->close();
}

// ------------------ RECIPIENT REQUESTS ------------------
$pendingRequests = $approvedRequests = 0;
if ($bank_id) {
    $stmt = $conn->prepare("
        SELECT status, COUNT(*) AS cnt
        FROM blood_requests
        WHERE bank_id = ? 
        GROUP BY status
    ");
    $stmt->bind_param("i", $bank_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $status = strtolower($row['status']);
        if ($status === 'pending') $pendingRequests = (int)$row['cnt'];
        if ($status === 'approved') $approvedRequests = (int)$row['cnt'];
    }
    $stmt->close();
}

// ------------------ OTHERS ------------------
$totalDonors = 0;
if ($bank_id) {
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT donor_id) AS total FROM appointments WHERE bank_id = ?");
    $stmt->bind_param("i", $bank_id);
    $stmt->execute();
    $totalDonors = (int)$stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();
}

// Optional: check inventory table exists
$totalUnits = null;
$check_inventory = $conn->query("SHOW TABLES LIKE 'blood_inventory'");
if ($check_inventory && $check_inventory->num_rows > 0 && $bank_id) {
    $stmt = $conn->prepare("SELECT COALESCE(SUM(quantity),0) AS total_units FROM blood_inventory WHERE bank_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $bank_id);
        $stmt->execute();
        $totalUnits = (int)$stmt->get_result()->fetch_assoc()['total_units'];
        $stmt->close();
    }
}

include "sidebar.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Blood Bank Dashboard</title>
<style>
body { margin:0; font-family:'Poppins',sans-serif; background:#f5f5f5; }
.main-content { margin-left:250px; padding:40px; }
h2 { color:#b71c1c; margin-bottom:20px; }

/* Cards */
.cards { display:flex; gap:20px; flex-wrap:wrap; margin-bottom:40px; }
.card {
    background:#fff; padding:25px; width:220px; border-radius:12px;
    box-shadow:0 4px 12px rgba(0,0,0,0.1); text-align:center;
    border-top:4px solid #d32f2f; text-decoration:none; color:black;
    transition:0.2s;
}
.card:hover { transform:translateY(-5px); box-shadow:0 6px 16px rgba(0,0,0,0.2); }
.card h3 { margin:10px 0; font-size:18px; }
.card p { font-size:22px; font-weight:700; margin-top:10px; }

/* Section labels */
.section-label { font-size:20px; font-weight:600; color:#555; margin-top:40px; margin-bottom:15px; }
</style>
</head>
<body>
<div class="main-content">
    <h2>Welcome,  <?= htmlspecialchars($bank_name) ?></h2>

    <!-- APPOINTMENTS -->
    <div class="section-label">🔵 APPOINTMENTS</div>
    <div class="cards">
        <a href="manage_appointments.php?status=pending" class="card">
            <h3>Pending Appointments</h3><p><?= $pendingAppointments ?></p>
        </a>
        <a href="manage_appointments.php?status=approved" class="card">
            <h3>Approved Appointments</h3><p><?= $approvedAppointments ?></p>
        </a>
        <a href="manage_appointments.php?status=today" class="card">
            <h3>Today's Appointments</h3><p><?= $todayAppointments ?></p>
        </a>
    </div>

    <!-- DONATIONS -->
    <div class="section-label">🔴 DONATIONS</div>
    <div class="cards">
        <a href="manage_donations.php?status=pending" class="card">
            <h3>Pending Donations</h3><p><?= $pendingDonations ?></p>
        </a>
        <a href="manage_donations.php?status=done" class="card">
            <h3>Completed Donations</h3><p><?= $completedDonations ?></p>
        </a>
    </div>

    <!-- RECIPIENT REQUESTS -->
    <div class="section-label">🟡 RECIPIENT REQUESTS</div>
    <div class="cards">
        <a href="manage_requests.php?status=pending" class="card">
            <h3>Pending Blood Requests</h3><p><?= $pendingRequests ?></p>
        </a>
        <a href="manage_requests.php?status=approved" class="card">
            <h3>Approved Blood Requests</h3><p><?= $approvedRequests ?></p>
        </a>
    </div>

    <!-- OTHERS -->
    <div class="section-label">🟢 OTHERS</div>
    <div class="cards">
        <a href="manage_donors.php" class="card">
            <h3>Total Donors</h3><p><?= $totalDonors ?></p>
        </a>
        <?php if ($totalUnits !== null): ?>
        <a href="manage_inventory.php" class="card">
            <h3>Blood Inventory</h3><p><?= $totalUnits ?></p>
        </a>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
