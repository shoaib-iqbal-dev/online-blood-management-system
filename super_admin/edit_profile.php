<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'superadmin') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

$superadmin_id = $_SESSION['user_id'];
$msg = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    // Validation
    if ($name === '' || $email === '') {
        $msg = "⚠️ Name and Email cannot be empty.";
    } elseif ($password !== '' && $password !== $confirm_password) {
        $msg = "❌ Passwords do not match.";
    } else {
        if ($password === '') {
            // Update without password
            $stmt = $conn->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
            $stmt->bind_param("ssi", $name, $email, $superadmin_id);
        } else {
            // Update with password
            $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, password = ? WHERE id = ?");
            $stmt->bind_param("sssi", $name, $email, $password, $superadmin_id);
        }

        if ($stmt->execute()) {
            $msg = "✅ Profile updated successfully!";
            $_SESSION['user_name'] = $name; // update session name
        } else {
            $msg = "❌ Failed to update profile: " . $conn->error;
        }
        $stmt->close();
    }
}

// Fetch current superadmin info
$stmt = $conn->prepare("SELECT name, email FROM users WHERE id = ?");
$stmt->bind_param("i", $superadmin_id);
$stmt->execute();
$res = $stmt->get_result();
$admin = $res->fetch_assoc();
$stmt->close();
$conn->close();

include "sidebar.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Profile - Super Admin</title>
<style>
body {margin:0;font-family:'Poppins',sans-serif;background:#f5f5f5;}
.main-content {margin-left:250px;padding:40px;}
h2 {color:#b71c1c;margin-bottom:20px;}
.message {padding:10px 15px;background:#d0f0d8;color:#2e7d32;border-radius:8px;margin-bottom:15px;font-weight:500;}
form {background:#fff;padding:25px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.1);max-width:500px;}
input {width:100%;padding:12px;margin:8px 0;border:1px solid #ddd;border-radius:8px;}
button {padding:12px;border:none;border-radius:8px;font-weight:600;color:#fff;background:linear-gradient(90deg,#b31217,#e52d27);cursor:pointer;margin-top:8px;}
button:hover {opacity:0.9;transform:scale(1.03);}
</style>
</head>
<body>

<div class="main-content">
    <h2>Edit Profile</h2>

    <?php if ($msg !== ""): ?>
        <p class="message"><?= htmlspecialchars($msg) ?></p>
    <?php endif; ?>

    <form method="POST">
        <label for="name">Name:</label>
        <input type="text" name="name" id="name" value="<?= htmlspecialchars($admin['name']) ?>" required>

        <label for="email">Email:</label>
        <input type="email" name="email" id="email" value="<?= htmlspecialchars($admin['email']) ?>" required>

        <label for="password">New Password: <small>(leave blank to keep current)</small></label>
        <input type="password" name="password" id="password">

        <label for="confirm_password">Confirm Password:</label>
        <input type="password" name="confirm_password" id="confirm_password">

        <button type="submit">Update Profile</button>
    </form>
</div>

</body>
</html>
