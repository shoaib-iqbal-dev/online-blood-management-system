<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'donor') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

$user_id = $_SESSION['user_id'];
$msg = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $city = $_POST['city'];
    $password = trim($_POST['password']);

    if (!empty($password)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, address=?, password=? WHERE id=?");
        $stmt->bind_param("sssssi", $name, $email, $phone, $city, $hashedPassword, $user_id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, address=? WHERE id=?");
        $stmt->bind_param("ssssi", $name, $email, $phone, $city, $user_id);
    }

    if ($stmt->execute()) {
        $msg = "✅ Profile updated successfully!";
    } else {
        $msg = "⚠️ Failed to update profile: " . $stmt->error;
    }
}

// Fetch current user info
$stmt2 = $conn->prepare("SELECT name, email, phone, address FROM users WHERE id=?");
$stmt2->bind_param("i", $user_id);
$stmt2->execute();
$user = $stmt2->get_result()->fetch_assoc();

// Load cities from external file
 // <-- This file contains $cities array
?>

<?php include "sidebar.php"; ?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Profile</title>
<style>
body { margin:0; font-family:Poppins,sans-serif; background:#f5f5f5; }
.main-content { margin-left:250px; padding:40px; }
h2 { color:#b71c1c; margin-bottom:20px; }
.message { background:#d0f0d8; color:#2e7d32; padding:10px 15px; border-radius:8px; margin-bottom:15px; font-weight:500; }
form { background:#fff; padding:25px; border-radius:12px; width:500px; box-shadow:0 4px 12px rgba(0,0,0,0.1); }
input, select, button { width:100%; padding:12px; margin:10px 0; border:1px solid #ddd; border-radius:8px; font-size:16px; box-sizing:border-box; }
button { background:#d32f2f; color:#fff; border:none; cursor:pointer; font-weight:600; }
button:hover { background:#b71c1c; }
.back-btn { display:inline-block; background:#d32f2f; color:white; padding:10px 18px; border-radius:8px; text-decoration:none; font-weight:600; margin-bottom:20px; }
.back-btn:hover { background:#b71c1c; }</style>
</head>
<body>
<div class="main-content">
    <h2>Edit Profile</h2>
    <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>

    <?php if(!empty($msg)) echo "<p class='message'>$msg</p>"; ?>

    <form method="POST">
        <label>Name</label>
        <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>

        <label>Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>

        <label>Phone</label>
        <input type="text" name="phone" value="<?= htmlspecialchars($user['phone']) ?>" required>

        <label>City</label>
<select name="city" required>
    <option value="">Select a City</option>
    <?php
        $selected_city = $user['address']; 
        include "../cities.php";
    ?>
</select>

        <label>New Password (leave blank to keep current)</label>
        <input type="password" name="password" placeholder="New Password">

        <button type="submit">Update Profile</button>
    </form>
</div>
</body>
</html>
