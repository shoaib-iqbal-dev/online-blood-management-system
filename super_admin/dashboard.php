<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'superadmin') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

// Fetch counts
$counts = [
    "blood_banks" => ["total"=>0,"active"=>0,"inactive"=>0],
    "hospitals"   => ["total"=>0,"active"=>0,"inactive"=>0],
    "donors"      => ["total"=>0,"active"=>0,"inactive"=>0],
    "recipients"  => ["total"=>0,"active"=>0,"inactive"=>0]
];

// Mapping entity table to user column
$entity_tables = [
    "blood_banks" => "admin_id",
    "hospitals"   => "user_id",
    "donors"      => "user_id",
    "recipients"  => "user_id"
];

foreach ($counts as $table => $v) {
    // Total count
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM $table");
    $stmt->execute();
    $stmt->bind_result($total);
    $stmt->fetch();
    $counts[$table]["total"] = $total;
    $stmt->close();

    // Active and inactive based on users.status
    $user_column = $entity_tables[$table];
    $sql = "SELECT 
                SUM(CASE WHEN u.status IS NULL THEN 1 ELSE 0 END) AS active,
                SUM(CASE WHEN u.status='disable' THEN 1 ELSE 0 END) AS inactive
            FROM $table t
            JOIN users u ON t.$user_column = u.id";
    $res = $conn->query($sql);
    if ($res && $row = $res->fetch_assoc()) {
        $counts[$table]["active"] = $row["active"];
        $counts[$table]["inactive"] = $row["inactive"];
    }
}
// Fetch message counts
$messageCounts = [
    "total" => 0,
    "read" => 0,
    "unread" => 0
];

$res = $conn->query("
    SELECT 
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'read' THEN 1 ELSE 0 END) AS read_count,
        SUM(CASE WHEN status = 'unread' THEN 1 ELSE 0 END) AS unread_count
    FROM messages
");

if ($res && $row = $res->fetch_assoc()) {
    $messageCounts["total"] = $row["total"];
    $messageCounts["read"] = $row["read_count"];
    $messageCounts["unread"] = $row["unread_count"];
}


include "sidebar.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta charset="UTF-8">
<title>Super Admin Dashboard</title>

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

h1 {
    color: #b71c1c;
    margin-bottom: 10px;
}

.sub-heading {
    color: #444;
    margin-bottom: 30px;
}

/* Cards */
.dashboard-cards {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

.card {
    background: #fff;
    padding: 25px;
	flex: 1 1 260px;
    max-width: 100%;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    border-top: 4px solid #d32f2f;
    text-align: center;
    transition: 0.2s;
    text-decoration: none;
    color: black;
}

.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 6px 16px rgba(0,0,0,0.15);
}

.card h3 {
    color: #b71c1c;
    font-size: 20px;
    margin-bottom: 10px;
}

.card p {
    font-size: 32px;
    font-weight: bold;
    color: #333;
    margin: 5px 0;
}

.card small {
    display: block;
    font-size: 14px;
    color: #555;
    margin-top: 4px;
}
</style>

</head>
<body>

<div class="main-content">


    <h1>Welcome,  <?= htmlspecialchars($_SESSION['user_name']) ?> </h1>

    <div class="dashboard-cards">

        <a href="manage_blood_banks.php" class="card">
            <h3>Total Blood Banks</h3>
            <p><?= $counts['blood_banks']['total'] ?></p>
            <small>Active: <?= $counts['blood_banks']['active'] ?> | Inactive: <?= $counts['blood_banks']['inactive'] ?></small>
        </a>

        <a href="manage_hospitals.php" class="card">
            <h3>Total Hospitals</h3>
            <p><?= $counts['hospitals']['total'] ?></p>
            <small>Active: <?= $counts['hospitals']['active'] ?> | Inactive: <?= $counts['hospitals']['inactive'] ?></small>
        </a>

        <a href="manage_donors.php" class="card">
            <h3>Total Donors</h3>
            <p><?= $counts['donors']['total'] ?></p>
            <small>Active: <?= $counts['donors']['active'] ?> | Inactive: <?= $counts['donors']['inactive'] ?></small>
        </a>

        <a href="manage_recipients.php" class="card">
            <h3>Total Recipients</h3>
            <p><?= $counts['recipients']['total'] ?></p>
            <small>Active: <?= $counts['recipients']['active'] ?> | Inactive: <?= $counts['recipients']['inactive'] ?></small>
        </a>
		
		<a href="manage_messages.php" class="card">
			<h3>Messages</h3>
			<p><?= $messageCounts['total'] ?></p>
			<small>
				Read: <?= $messageCounts['read'] ?> |
				Unread: <?= $messageCounts['unread'] ?>
			</small>
		</a>


    </div>

</div>

</body>
</html>
