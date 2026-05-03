<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'donor') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

$donor_id = $_SESSION['user_id'];
$msg = "";

// Validate appointment ID
if (!isset($_GET['id'])) {
    header("Location: donation_history.php");
    exit;
}

$appointment_id = intval($_GET['id']);

// Fetch appointment
$stmt = $conn->prepare("SELECT * FROM appointments WHERE id=? AND donor_id=?");
$stmt->bind_param("ii", $appointment_id, $donor_id);
$stmt->execute();
$app_result = $stmt->get_result();

if ($app_result->num_rows === 0) {
    header("Location: donation_history.php");
    exit;
}

$appointment = $app_result->fetch_assoc();

// Check if editing allowed
if (in_array(strtolower($appointment['status']), ['approved', 'done'])) {
    $editing_allowed = false;
    $msg = "⚠️ You cannot edit an appointment that is already " . ucfirst($appointment['status']) . ".";
} else {
    $editing_allowed = true;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $editing_allowed) {

    $new_date = $_POST['appointment_date'];
    $new_bank = intval($_POST['bank_id']);
    $today = date('Y-m-d');

    // Validate bank exists
    $stmt_bank = $conn->prepare("SELECT id FROM blood_banks WHERE id=? LIMIT 1");
    $stmt_bank->bind_param("i", $new_bank);
    $stmt_bank->execute();
    $bankExists = $stmt_bank->get_result()->num_rows > 0;

    if (!$bankExists) {
        $msg = "⚠️ Selected blood bank is invalid.";
    }
    elseif (strtotime($new_date) < strtotime($today)) {
        $msg = "⚠️ You cannot select a past date.";
    }
    else {
        // Update appointment
        $stmt_update = $conn->prepare("UPDATE appointments SET appointment_date=?, bank_id=? WHERE id=? AND donor_id=?");
        $stmt_update->bind_param("siii", $new_date, $new_bank, $appointment_id, $donor_id);

        if ($stmt_update->execute()) {
            $msg = "✅ Appointment updated successfully!";
            $appointment['appointment_date'] = $new_date;
            $appointment['bank_id'] = $new_bank;
        } else {
            $msg = "⚠️ Failed to update appointment: " . $stmt_update->error;
        }
    }
}

// Fetch city of current appointment bank
$stmt_city = $conn->prepare("SELECT location FROM blood_banks WHERE id=? LIMIT 1");
$stmt_city->bind_param("i", $appointment['bank_id']);
$stmt_city->execute();
$city = $stmt_city->get_result()->fetch_assoc()['location'] ?? '';

// Fetch all banks in same city
$stmt_banks = $conn->prepare("SELECT id, bank_name, location FROM blood_banks WHERE location=?");
$stmt_banks->bind_param("s", $city);
$stmt_banks->execute();
$banks_result = $stmt_banks->get_result();

$banks = [];
while ($row = $banks_result->fetch_assoc()) {
    $banks[] = $row;
}

include "sidebar.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Appointment</title>
<style>
body { margin:0; font-family:Poppins,sans-serif; background:#f5f5f5; }
.main-content { margin-left:250px; padding:40px; }
h2 { color:#b71c1c; margin-bottom:20px; }
.message { background:#f0f0f0; color:#333; padding:10px 15px; border-radius:8px; margin-bottom:15px; font-weight:500; }
form { background:#fff; padding:25px; border-radius:12px; width:500px; box-shadow:0 4px 12px rgba(0,0,0,0.1); }
select, input, button { width:100%; padding:12px; margin:10px 0; border:1px solid #ddd; border-radius:8px; font-size:16px; box-sizing:border-box; }
button { background:#d32f2f; color:#fff; border:none; cursor:pointer; font-weight:600; }
button:hover { background:#b71c1c; }
button:disabled { background:#aaa; cursor:not-allowed; }
.back-btn { display:inline-block; background:#d32f2f; color:white; padding:10px 18px; border-radius:8px; text-decoration:none; font-weight:600; margin-bottom:20px; }
.back-btn:hover { background:#b71c1c; }
</style>
</head>

<body>
<div class="main-content">
    <h2>Edit Appointment</h2>
    <a href="donation_history.php" class="back-btn">← Back</a>

    <?php if ($msg) echo "<p class='message'>$msg</p>"; ?>

    <form method="POST" <?= !$editing_allowed ? "style='opacity:0.6; pointer-events:none;'" : "" ?>>
        
        <label>Blood Bank</label>
        <select name="bank_id" required <?= !$editing_allowed ? "disabled" : "" ?>>
            <?php foreach ($banks as $bank): ?>
                <option value="<?= $bank['id'] ?>" <?= $bank['id'] == $appointment['bank_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($bank['bank_name']) ?> (<?= htmlspecialchars($bank['location']) ?>)
                </option>
            <?php endforeach; ?>
        </select>

        <label>Appointment Date</label>
        <input type="date" 
               name="appointment_date" 
               value="<?= $appointment['appointment_date'] ?>" 
               min="<?= date('Y-m-d') ?>" 
               required 
               <?= !$editing_allowed ? "disabled" : "" ?>>

        <button type="submit" <?= !$editing_allowed ? "disabled" : "" ?>>Update Appointment</button>
    </form>
</div>
</body>
</html>
