<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and role is donor
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'donor') {
    header("Location: ../login.php");
    exit;
}

// Get user name
$user_name = $_SESSION['name'] ?? "Donor";
?>

<style>
/* ===== SIDEBAR STYLING (Same as Super Admin) ===== */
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
    <h2>Donor Panel</h2>
    <a href="dashboard.php">Dashboard</a>
    <a href="donation_history.php">Donation History</a>
    <a href="book_donation.php">Book Donation</a>
    <a href="edit_profile.php">Edit Profile</a>
	<a href="../logout.php">Logout</a>
</div>
