<?php
session_start();
include "../config/db.php";

// Check if logged in as superadmin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== "superadmin") {
    header("Location: ../login.php");
    exit;
}

// Get donor ID
if (!isset($_GET['id'])) {
    header("Location: manage_donors.php");
    exit;
}

$donor_id = intval($_GET['id']);

// Fetch donor details
$stmt = $conn->prepare("
    SELECT d.*, u.name AS full_name, u.email, u.phone, u.address
    FROM donors d
    JOIN users u ON d.user_id = u.id
    WHERE d.id=?
");
$stmt->bind_param("i", $donor_id);
$stmt->execute();
$result = $stmt->get_result();
$donor = $result->fetch_assoc();

if (!$donor) {
    header("Location: manage_donors.php");
    exit;
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $blood_type = trim($_POST['blood_type']);
    $password = trim($_POST['password']);

    // Update donor table
    $stmt = $conn->prepare("UPDATE donors SET blood_type=? WHERE id=?");
    $stmt->bind_param("si", $blood_type, $donor_id);
    $stmt->execute();

    // Update user table
    if (!empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, address=?, password=? WHERE id=?");
        $stmt->bind_param("sssssi", $full_name, $email, $phone, $address, $hashed_password, $donor['user_id']);
    } else {
        $stmt = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, address=? WHERE id=?");
        $stmt->bind_param("ssssi", $full_name, $email, $phone, $address, $donor['user_id']);
    }
    $stmt->execute();

    // Redirect back with success message
    header("Location: manage_donors.php?msg=updated");
    exit;
}
?>

<?php include "sidebar.php"; ?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Edit Donor</title>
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
h2 {
    color: #b71c1c;
    margin-bottom: 20px;
}
form {
    background: #fff;
    padding: 25px;
    border-radius: 12px;
    width: 500px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}
input, select {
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
button:hover {
    background: #b71c1c;
}
button.back-btn {
  background: #ccc;
  color: #333;
  border: none;
  cursor: pointer;
  width: 100%;
  margin-top: 10px;
  font-size: 15px;
}
</style>
</head>
<body>

<div class="main-content">
    <h2>Edit Donor</h2>
    <div class="container">
        <form method="POST">
            <label>Full Name</label>
            <input type="text" name="full_name" value="<?= htmlspecialchars($donor['full_name']) ?>" required>

            <label>Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($donor['email']) ?>" required>

            <label>Phone</label>
            <input type="text" name="phone" value="<?= htmlspecialchars($donor['phone']) ?>">

            <label>Address</label>
            <input type="text" name="address" value="<?= htmlspecialchars($donor['address']) ?>">

            <label>Blood Type</label>
            <select name="blood_type" required>
                <?php
                $blood_types = ['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'];
                foreach ($blood_types as $type) {
                    $selected = ($donor['blood_type'] === $type) ? "selected" : "";
                    echo "<option value='$type' $selected>$type</option>";
                }
                ?>
            </select>

            <label>New Password <small>(leave blank to keep current)</small></label>
            <input type="password" name="password" placeholder="Enter new password">

            <button type="submit" class="submit-btn">Update Donor Details</button>
            <button type="button" class="back-btn" onclick="window.location.href='manage_donors.php'">Cancel</button>
        </form>
    </div>
</div>

</body>
</html>
