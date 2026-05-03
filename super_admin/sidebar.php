<?php
if (!isset($_SESSION)) session_start();

// Restrict access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'superadmin') {
    header("Location: ../login.php");
    exit;
}
?>

<style>
/* ========= SIDEBAR STYLE ========= */
.sidebar {
    width: 250px;
    height: 100vh;
    background: #b71c1c; /* dark red */
    color: #fff;
    position: fixed;
    left: 0;
    top: 0;
    padding-top: 20px;
}

.sidebar h2 {
    text-align: center;
    margin-bottom: 25px;
    font-size: 22px;
	color:#fff;
}

.sidebar a {
    display: block;
    padding: 14px 25px;
    color: #fff;
    text-decoration: none;
    font-size: 16px;
    border-bottom: 1px solid rgba(255,255,255,0.1);
    transition: 0.3s;
}

.sidebar a:hover {
    background: #d32f2f; /* primary red */
}

/* ========= MAIN CONTENT ========= */
.main-content {
    margin-left: 250px;
    padding: 25px;
}
</style>

<div class="sidebar">
    <h2>Dashboard</h2>
    <a href="dashboard.php">Dashboard</a>
    <a href="manage_blood_banks.php">Manage Blood Banks</a>
    <a href="manage_hospitals.php">Manage Hospitals</a>
    <a href="manage_donors.php">Manage Donors</a>
    <a href="manage_recipients.php">Manage Recipients</a>
	<a href="manage_messages.php">Manage Messages</a>
    <a href="edit_profile.php">Edit Profile</a>
	<a href="../logout.php">Logout</a>
</div>
