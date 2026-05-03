<?php
session_start();
include "../config/db.php";

// Check if logged in as superadmin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== "superadmin") {
    header("Location: ../login.php");
    exit;
}

// Get recipient ID
if (!isset($_GET['id'])) {
    header("Location: manage_recipients.php");
    exit;
}

$recipient_id = intval($_GET['id']);

// Fetch recipient + user details
$stmt = $conn->prepare("
    SELECT r.*, u.name AS full_name, u.email, u.phone, u.address, u.id AS user_id
    FROM recipients r
    JOIN users u ON r.user_id = u.id
    WHERE r.id=?
");
$stmt->bind_param("i", $recipient_id);
$stmt->execute();
$result = $stmt->get_result();
$recipient = $result->fetch_assoc();

if (!$recipient) {
    header("Location: manage_recipients.php");
    exit;
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $password = trim($_POST['password']);

    // Update users table
    if (!empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, address=?, password=? WHERE id=?");
        $stmt->bind_param("sssssi", $full_name, $email, $phone, $address, $hashed_password, $recipient['user_id']);
    } else {
        $stmt = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, address=? WHERE id=?");
        $stmt->bind_param("ssssi", $full_name, $email, $phone, $address, $recipient['user_id']);
    }
    $stmt->execute();

    header("Location: manage_recipients.php?msg=updated");
    exit;
}

include "sidebar.php";
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Edit Recipient</title>
<style>
body { margin:0; font-family:Poppins,sans-serif; background:#f5f5f5; }
.main-content { margin-left:250px; padding:40px; }
h2 { color:#b71c1c; margin-bottom:20px; }
form { background:#fff; padding:25px; border-radius:12px; width:500px; box-shadow:0 4px 12px rgba(0,0,0,0.1); }
input, select, button { width:100%; padding:12px; margin:10px 0; border:1px solid #ddd; border-radius:8px; font-size:16px; box-sizing:border-box; }
button { background:#d32f2f; color:#fff; border:none; cursor:pointer; font-weight:600; }
button:hover { background:#b71c1c; }
.back-btn { display:inline-block; background:#d32f2f; color:white; padding:10px 18px; border-radius:8px; text-decoration:none; font-weight:600; margin-bottom:20px; }
.back-btn:hover { background:#b71c1c; }
</style>
</head>
<body>

<div class="main-content">
    <h2>Edit Recipient</h2>
    <form method="POST">
        <label>Full Name</label>
        <input type="text" name="full_name" value="<?= htmlspecialchars($recipient['full_name']) ?>" required>

        <label>Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($recipient['email']) ?>" required>

        <label>Phone</label>
        <input type="text" name="phone" value="<?= htmlspecialchars($recipient['phone']) ?>">

        <label>City</label>
        <?php 
            $selected_city = $recipient['address']; // set selected city for cities.php
        ?>
        <select name="address" required>
            <option value="">Select a City</option>
            <?php include "../cities.php"; ?>
        </select>

        <label>New Password <small>(leave blank to keep current)</small></label>
        <input type="password" name="password" placeholder="Enter new password">

        <button type="submit">Update Recipient Details</button>
        <button type="button" class="back-btn" onclick="window.location.href='manage_recipients.php'">Cancel</button>
    </form>
</div>

</body>
</html>
