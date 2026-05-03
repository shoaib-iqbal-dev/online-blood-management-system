<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'hospital') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

$user_id = $_SESSION['user_id'];

// Fetch user details
$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    die("User not found.");
}

// Fetch hospital details
$stmt = $conn->prepare("SELECT * FROM hospitals WHERE user_id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$hospital = $result->fetch_assoc();
$stmt->close();

$msg = "";

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hospital_name = trim($_POST['hospital_name']); // single input
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $city = trim($_POST['city']);
    $contact = trim($_POST['contact']);
    $password = trim($_POST['password']);

    // Update users.name and users other fields
    $stmt = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, address=? WHERE id=?");
    $stmt->bind_param("ssssi", $hospital_name, $email, $phone, $city, $user_id);
    $stmt->execute();
    $stmt->close();

    // Update hospitals.hospital_name and other hospital fields
    $stmt = $conn->prepare("UPDATE hospitals SET hospital_name=?, contact=?, location=? WHERE user_id=?");
    $stmt->bind_param("sssi", $hospital_name, $contact, $city, $user_id);
    $stmt->execute();
    $stmt->close();

    // Update password if provided
    if (!empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
        $stmt->bind_param("si", $hashed_password, $user_id);
        $stmt->execute();
        $stmt->close();
        $msg = "✅ Profile and password updated successfully!";
    } else {
        $msg = "✅ Profile updated successfully!";
    }

    // Refresh data
    $stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    $stmt = $conn->prepare("SELECT * FROM hospitals WHERE user_id=?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $hospital = $result->fetch_assoc();
    $stmt->close();
}

include "sidebar.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Profile - Hospital</title>
<style>
body { margin:0; font-family:Poppins,sans-serif; background:#f5f5f5; }
.main-content { margin-left:250px; padding:40px; }
.message { background:#d0f0d8; color:#2e7d32; padding:10px 15px; border-radius:8px; margin-bottom:15px; font-weight:500; }
form { background:#fff; padding:25px; border-radius:12px; width:500px; box-shadow:0 4px 12px rgba(0,0,0,0.1); }
input, select, button { width:100%; padding:12px; margin:10px 0; border:1px solid #ddd; border-radius:8px; font-size:16px; box-sizing:border-box; }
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

    <?php if (!empty($msg)) echo "<p class='message'>$msg</p>"; ?>

    <form method="POST">
        <label>Hospital Name</label>
        <input type="text" name="hospital_name" value="<?= htmlspecialchars($hospital['hospital_name'] ?? $user['name']) ?>" required>

        <label>Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>

        <label>Phone</label>
        <input type="text" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">

        <label>Contact</label>
        <input type="text" name="contact" value="<?= htmlspecialchars($hospital['contact'] ?? '') ?>">

        <label>City</label>
        <select name="city" required>
            <option value="">Select a City</option>
            <?php
            $selected_city = $user['address'] ?? '';
            include "../cities.php";
            foreach($cities as $province => $provinceCities){
                echo "<optgroup label=\"$province\">";
                foreach($provinceCities as $cityName){
                    $selected = ($cityName === $selected_city) ? "selected" : "";
                    echo "<option value=\"$cityName\" $selected>$cityName</option>";
                }
                echo "</optgroup>";
            }
            ?>
        </select>

        <label>New Password <small>(leave blank to keep current)</small></label>
        <input type="password" name="password" placeholder="Enter new password">

        <button type="submit">Update Profile</button>
    </form>
</div>

</body>
</html>
