<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

$admin_id = $_SESSION['user_id'];
$success = $error = "";

// Fetch current admin info and associated bank
$stmt = $conn->prepare("
    SELECT u.name, u.email, u.phone, b.id AS bank_id, b.bank_name
    FROM users u
    LEFT JOIN blood_banks b ON b.admin_id = u.id
    WHERE u.id = ?
    LIMIT 1
");
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$result = $stmt->get_result();
$admin = $result->fetch_assoc();
$stmt->close();

if (!$admin) {
    die("Admin not found.");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'] ?? '';

    if (empty($name) || empty($email) || empty($phone)) {
        $error = "Name, email, and phone are required.";
    } else {
        // Start transaction
        $conn->begin_transaction();

        try {
            // Update users table
            if (!empty($password)) {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, password=? WHERE id=?");
                $stmt->bind_param("ssssi", $name, $email, $phone, $password_hash, $admin_id);
            } else {
                $stmt = $conn->prepare("UPDATE users SET name=?, email=?, phone=? WHERE id=?");
                $stmt->bind_param("sssi", $name, $email, $phone, $admin_id);
            }
            $stmt->execute();
            $stmt->close();

            // Update blood_banks table if bank exists
            if ($admin['bank_id']) {
                $stmt = $conn->prepare("UPDATE blood_banks SET bank_name=? WHERE id=?");
                $stmt->bind_param("si", $name, $admin['bank_id']);
                $stmt->execute();
                $stmt->close();
            }

            $conn->commit();
            $success = "✅ Profile updated successfully!";
            $_SESSION['user_name'] = $name; // Update session
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Failed to update profile: " . $e->getMessage();
        }
    }
}

include "sidebar.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Profile</title>
<style>
body { margin:0; font-family:Poppins,sans-serif; background:#f5f5f5; }
.main-content { margin-left:250px; padding:40px; }
.message { background:#d0f0d8; color:#2e7d32; padding:10px 15px; border-radius:8px; margin-bottom:15px; font-weight:500; }
form { background:#fff; padding:25px; border-radius:12px; width:500px; box-shadow:0 4px 12px rgba(0,0,0,0.1); }
input, button { width:100%; padding:12px; margin:10px 0; border:1px solid #ddd; border-radius:8px; font-size:16px; box-sizing:border-box; }
button { background:#d32f2f; color:#fff; border:none; cursor:pointer; font-weight:600; }
button:hover { background:#b71c1c; }
.back-btn { display:inline-block; background:#d32f2f; color:white; padding:10px 18px; border-radius:8px; text-decoration:none; font-weight:600; margin-bottom:25px; transition:0.2s; }
.back-btn:hover { background:#b71c1c; }
</style>
</head>
<body>
<div class="main-content">
    <h2 style="color:#b71c1c">Edit Profile</h2>
    <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>

    <?php if (!empty($success)) echo "<p class='message'>$success</p>"; ?>
    <?php if (!empty($error)) echo "<p class='message' style='background:#ffcdd2;color:#c62828;'>$error</p>"; ?>

    <form method="POST">
        <label>Hospital Name</label>
        <input type="text" name="name" value="<?= htmlspecialchars($admin['name']) ?>" required>

        <label>Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($admin['email']) ?>" required>

        <label>Phone</label>
        <input type="text" name="phone" value="<?= htmlspecialchars($admin['phone']) ?>" required>

        <label>Password (leave blank to keep current)</label>
        <input type="password" name="password">

        <button type="submit">Update Profile</button>
    </form>
</div>
</body>
</html>
