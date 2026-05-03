<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and role is admin (blood bank admin)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Get user name
$user_name = $_SESSION['user_name'] ?? "Admin";
?>

<style>
/* ===== SIDEBAR STYLING (Same as Donor/Super Admin) ===== */
.sidebar {
    width: 250px;
    background: #b71c1c;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    padding: 25px 0;
    color: white;
    font-family: 'Poppins', sans-serif;
}

.sidebar h2 {
    text-align: center;
    margin-bottom: 30px;
    font-size: 22px;
	color: #fff;
}

.sidebar a {
    display: block;
    padding: 14px 25px;
    text-decoration: none;
    color: white;
    font-size: 16px;
}

.sidebar a:hover {
    background: #d32f2f;
}
</style>

<div class="sidebar">
    <h2>Admin Panel</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="manage_appointments.php">Donor Aappointments</a>
    <a href="manage_donations.php">Manage Donations</a>
    <a href="manage_requests.php">Blood Requests</a>
	<a href="manage_inventory.php">Blood Stocks</a>
    <a href="reports.php">Reports</a>
    <a href="edit_profile.php">Edit Profile</a>
    <a href="../logout.php">Logout</a>
</div>
