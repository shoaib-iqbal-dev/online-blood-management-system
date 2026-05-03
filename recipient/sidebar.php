<!-- recipient/sidebar_recipient.php -->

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
	color:#fff;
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
    <h2>Recipient Panel</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="search_blood.php">Search Blood</a>
    <a href="my_requests.php">My Requests</a>
    <a href="edit_profile.php">Edit Profile</a>
    <a href="../logout.php">Logout</a>
</div>