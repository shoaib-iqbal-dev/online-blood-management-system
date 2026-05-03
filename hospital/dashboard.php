<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'hospital') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

// Get hospital ID from hospitals table using logged-in user
$stmt = $conn->prepare("SELECT id FROM hospitals WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$res = $stmt->get_result();
$hospital_row = $res->fetch_assoc();
$hospital_id = $hospital_row['id'] ?? 0;
$stmt->close();

if (!$hospital_id) {
    die("Hospital record not found.");
}

// Fetch request stats for this hospital
$stmt = $conn->prepare("
    SELECT 
        COUNT(*) AS total_requests,
        SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) AS approved,
        SUM(CASE WHEN status='rejected' THEN 1 ELSE 0 END) AS rejected
    FROM blood_requests
    WHERE hospital_id = ?
");
$stmt->bind_param("i", $hospital_id);
$stmt->execute();
$stmt->bind_result($total_requests, $pending, $approved, $rejected);
$stmt->fetch();
$stmt->close();

include "sidebar.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Hospital Dashboard</title>
<style>
body {
    margin: 0;
    font-family: 'Poppins', sans-serif;
    background: #f5f5f5;
}
.main-content {
    margin-left: 250px;
    padding: 40px;
}
h2 { color: #b71c1c; }

/* Cards */
.cards { display: flex; gap: 20px; margin-top: 30px; flex-wrap: wrap; }
.card {
    background: #fff; padding: 25px; width: 250px; border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1); text-align: center;
    border-top: 4px solid #d32f2f; text-decoration: none; color: black;
    transition: 0.2s;
}
.card:hover { transform: translateY(-5px); box-shadow: 0 6px 16px rgba(0,0,0,0.2); }
.card h3 { margin: 10px 0; font-size: 26px; }

/* Quick Links */
.quick-links { margin-top: 40px; }
.quick-links a {
    display: inline-block; background: #d32f2f; padding: 12px 20px;
    border-radius: 8px; color: white; text-decoration: none; font-weight: 600; margin-right: 15px;
}
.quick-links a:hover { background: #b71c1c; }
</style>
</head>
<body>

<div class="main-content">
    <h2>Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?></h2>

    <!-- Stats Cards -->
    <div class="cards">
        <a href="my_requests.php?filter=all" class="card">
            <h3><?= (int)$total_requests ?></h3>
            <p>Total Requests</p>
        </a>

        <a href="my_requests.php?filter=pending" class="card">
            <h3><?= (int)$pending ?></h3>
            <p>Pending Requests</p>
        </a>

        <a href="my_requests.php?filter=approved" class="card">
            <h3><?= (int)$approved ?></h3>
            <p>Approved Requests</p>
        </a>

        <a href="my_requests.php?filter=rejected" class="card">
            <h3><?= (int)$rejected ?></h3>
            <p>Rejected Requests</p>
        </a>
    </div>


</div>

</body>
</html>
