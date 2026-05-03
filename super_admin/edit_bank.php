<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'superadmin') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

// Get bank ID
if (!isset($_GET['id'])) {
    header("Location: manage_blood_banks.php");
    exit;
}

$bank_id = intval($_GET['id']);

// Fetch bank and admin details
$stmt = $conn->prepare("
    SELECT bb.*, u.name AS admin_name, u.email AS admin_email, u.id AS admin_id
    FROM blood_banks bb
    JOIN users u ON bb.admin_id = u.id
    WHERE bb.id=?
");
$stmt->bind_param("i", $bank_id);
$stmt->execute();
$result = $stmt->get_result();
$bank = $result->fetch_assoc();
$stmt->close();

if (!$bank) {
    header("Location: manage_blood_banks.php");
    exit;
}

$msg = "";
$error = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bank_name = trim($_POST['bank_name']);
    $location = trim($_POST['location']);
    $contact = trim($_POST['contact']);
    $admin_email = trim($_POST['admin_email']);
    $admin_password = trim($_POST['admin_password']);

    if (empty($bank_name) || empty($admin_email)) {
        $error = "Bank name and admin email are required.";
    } else {
        // Begin transaction
        $conn->begin_transaction();

        try {
            // 1. Update blood_banks table
            $stmt = $conn->prepare("UPDATE blood_banks SET bank_name=?, location=?, contact=? WHERE id=?");
            $stmt->bind_param("sssi", $bank_name, $location, $contact, $bank_id);
            $stmt->execute();
            $stmt->close();

            // 2. Update admin name and email in users table
            if (!empty($admin_password)) {
                $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET name=?, email=?, password=? WHERE id=?");
                $stmt->bind_param("sssi", $bank_name, $admin_email, $hashed_password, $bank['admin_id']);
            } else {
                $stmt = $conn->prepare("UPDATE users SET name=?, email=? WHERE id=?");
                $stmt->bind_param("ssi", $bank_name, $admin_email, $bank['admin_id']);
            }
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            $msg = "✅ Blood Bank updated successfully!";
            // Refresh bank data
            $bank['bank_name'] = $bank_name;
            $bank['location'] = $location;
            $bank['contact'] = $contact;
            $bank['admin_name'] = $bank_name;
            $bank['admin_email'] = $admin_email;
        } catch (Exception $e) {
            $conn->rollback();
            $error = "❌ Failed to update: " . $e->getMessage();
        }
    }
}

include "sidebar.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Blood Bank</title>
<style>
body {
    margin:0; font-family: 'Poppins', sans-serif; background: #f5f5f5;
}
.main-content {
    margin-left: 250px; padding: 40px;
}
h2 { color: #b71c1c; }
form {
    background: #fff; padding: 25px; border-radius: 12px; width: 500px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}
input { width:100%; padding:12px; margin:10px 0; border:1px solid #ddd; border-radius:8px; font-size:16px; }
button { background:#d32f2f; color:white; border:none; padding:12px; border-radius:8px; font-weight:600; cursor:pointer; width:100%; margin-top:10px; }
button:hover { background:#b71c1c; }
button.back-btn { background:#ccc; color:#333; margin-top:10px; }
.message { background:#d0f0d8; color:#2e7d32; padding:10px 15px; border-radius:8px; margin-bottom:15px; font-weight:500; }
.error { background:#f8d7da; color:#842029; padding:10px 15px; border-radius:8px; margin-bottom:15px; font-weight:500; }
</style>
</head>
<body>

<div class="main-content">
    <h2>Edit Blood Bank</h2>

    <?php if(!empty($msg)) echo "<p class='message'>$msg</p>"; ?>
    <?php if(!empty($error)) echo "<p class='error'>$error</p>"; ?>

    <form method="POST">
        <label>Blood Bank Name</label>
        <input type="text" name="bank_name" value="<?= htmlspecialchars($bank['bank_name']) ?>" required>

        <label>City / Location</label>
        <input type="text" name="location" value="<?= htmlspecialchars($bank['location']) ?>">

        <label>Contact</label>
        <input type="text" name="contact" value="<?= htmlspecialchars($bank['contact']) ?>">

        <label>Admin Email</label>
        <input type="email" name="admin_email" value="<?= htmlspecialchars($bank['admin_email']) ?>" required>

        <label>Admin Password <small>(leave blank to keep current)</small></label>
        <input type="password" name="admin_password">

        <button type="submit">Update Blood Bank Details</button>
        <button type="button" class="back-btn" onclick="window.location.href='manage_blood_banks.php'">Cancel</button>
    </form>
</div>

</body>
</html>
