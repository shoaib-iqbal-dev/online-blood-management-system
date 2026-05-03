<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'superadmin') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

if (!isset($_GET['id'])) {
    header("Location: manage_hospitals.php");
    exit;
}

$id = intval($_GET['id']);

// Fetch hospital and admin details
$sql = "SELECT h.*, u.id AS admin_id, u.name AS admin_name, u.email AS admin_email 
        FROM hospitals h 
        JOIN users u ON h.user_id = u.id 
        WHERE h.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$hospital = $result->fetch_assoc();

if (!$hospital) {
    header("Location: manage_hospitals.php");
    exit;
}

// Handle update
$msg = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hospital_name = trim($_POST['hospital_name']);
    $location = trim($_POST['location']);
    $contact = trim($_POST['contact']);
    $admin_email = trim($_POST['admin_email']);
    $password = trim($_POST['password']);

    // Update hospitals table
    $stmt = $conn->prepare("UPDATE hospitals SET hospital_name=?, location=?, contact=? WHERE id=?");
    $stmt->bind_param("sssi", $hospital_name, $location, $contact, $id);
    $stmt->execute();

    // Update users table (name and email)
    $stmt = $conn->prepare("UPDATE users SET name=?, email=? WHERE id=?");
    $stmt->bind_param("ssi", $hospital_name, $admin_email, $hospital['admin_id']);
    $stmt->execute();

    // Update password if provided
    if (!empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
        $stmt->bind_param("si", $hashed_password, $hospital['admin_id']);
        $stmt->execute();
    }

    $msg = "✅ Hospital details updated successfully!";
    // Refresh data
    $hospital['hospital_name'] = $hospital_name;
    $hospital['admin_name'] = $hospital_name;
    $hospital['location'] = $location;
    $hospital['contact'] = $contact;
    $hospital['admin_email'] = $admin_email;
}
?>

<?php include "sidebar.php"; ?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Hospital</title>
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
h2 { color: #b71c1c; margin-bottom: 20px; }
form {
    background: #fff;
    padding: 25px;
    border-radius: 12px;
    width: 500px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}
input {
    width: 100%;
    padding: 12px;
    margin: 10px 0;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 16px;
}
button {
    background: #d32f2f;
    color: white;
    border: none;
    padding: 12px;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    width: 100%;
    margin-top: 10px;
}
button:hover { background: #b71c1c; }
button.back-btn {
    background: #ccc;
    color: #333;
    border: none;
    padding: 12px;
    border-radius: 8px;
    cursor: pointer;
    width: 100%;
    margin-top: 10px;
    font-size: 15px;
}
.message {
    padding: 10px 15px;
    background: #d0f0d8;
    color: #2e7d32;
    border-radius: 8px;
    margin-bottom: 15px;
    font-weight: 500;
}
</style>
</head>
<body>

<div class="main-content">
    <h2>Edit Hospital</h2>

    <?php if (!empty($msg)): ?>
        <p class="message"><?= $msg ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Hospital Name</label>
        <input type="text" name="hospital_name" value="<?= htmlspecialchars($hospital['hospital_name']) ?>" placeholder="Hospital Name" required>

        <label>Location</label>
        <input type="text" name="location" value="<?= htmlspecialchars($hospital['location']) ?>" placeholder="Location" required>

        <label>Contact</label>
        <input type="text" name="contact" value="<?= htmlspecialchars($hospital['contact']) ?>" placeholder="Contact Number" required>

        <label>Admin Email</label>
        <input type="email" name="admin_email" value="<?= htmlspecialchars($hospital['admin_email']) ?>" placeholder="Admin Email" required>

        <label>New Password <small>(leave blank to keep current)</small></label>
        <input type="password" name="password" placeholder="Enter new password">

        <div class="btn-group">
            <button type="submit" class="update-btn">Update Hospital Details</button>
            <button type="button" class="back-btn" onclick="window.location.href='manage_hospitals.php'">Cancel</button>
        </div>
    </form>
</div>

</body>
</html>
