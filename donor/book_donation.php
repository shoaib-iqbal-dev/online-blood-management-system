<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'donor') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

$donor_id = $_SESSION['user_id'];
$msg = "";

// --- Fetch last completed donation for 90-day rule ---
$stmt = $conn->prepare("SELECT donation_date FROM donations WHERE donor_id=? AND LOWER(status)='done' ORDER BY donation_date DESC LIMIT 1");
if (!$stmt) die("DB Error: " . $conn->error);
$stmt->bind_param("i", $donor_id);
$stmt->execute();
$lastDonationResult = $stmt->get_result();
$lastDonation = $lastDonationResult->fetch_assoc();

// --- Fetch upcoming appointment (pending or approved) ---
$stmt2 = $conn->prepare("
    SELECT appointment_date, status 
    FROM appointments 
    WHERE donor_id=? AND appointment_date >= CURDATE() 
    AND status IN ('pending','approved') 
    ORDER BY appointment_date ASC LIMIT 1
");
if (!$stmt2) die("DB Error: " . $conn->error);
$stmt2->bind_param("i", $donor_id);
$stmt2->execute();
$upcomingResult = $stmt2->get_result();
$upcomingAppointment = $upcomingResult->fetch_assoc();

// --- Determine earliest eligible date (90 days after last donation or upcoming appointment) ---
$eligibleDate = date('Y-m-d'); // default today

if ($lastDonation) {
    $nextEligibleFromLast = date('Y-m-d', strtotime($lastDonation['donation_date'].' +90 days'));
    $eligibleDate = $nextEligibleFromLast > $eligibleDate ? $nextEligibleFromLast : $eligibleDate;
}

if ($upcomingAppointment) {
    $nextEligibleFromAppointment = date('Y-m-d', strtotime($upcomingAppointment['appointment_date'].' +90 days'));
    $eligibleDate = $nextEligibleFromAppointment > $eligibleDate ? $nextEligibleFromAppointment : $eligibleDate;
}

// --- Handle AJAX request for blood banks ---
if (isset($_GET['city'])) {
    $city = trim($_GET['city']);
    $stmt = $conn->prepare("SELECT id, bank_name FROM blood_banks WHERE location = ?");
    if (!$stmt) die("DB Error: ".$conn->error);
    $stmt->bind_param("s", $city);
    $stmt->execute();
    $result = $stmt->get_result();
    $banks = [];
    while ($row = $result->fetch_assoc()) $banks[] = $row;
    echo json_encode($banks);
    exit;
}

// --- Handle form submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bank_id = intval($_POST['bank_id']);
    $appointment_date = $_POST['donation_date'];

    // Validate bank exists
    $stmtCheck = $conn->prepare("SELECT id FROM blood_banks WHERE id=?");
    $stmtCheck->bind_param("i", $bank_id);
    $stmtCheck->execute();
    $resultCheck = $stmtCheck->get_result();

    if ($resultCheck->num_rows === 0) {
        $msg = "⚠️ Selected blood bank is invalid.";
    } 
    // Validate date eligibility
    elseif (strtotime($appointment_date) < strtotime($eligibleDate)) {
        $msg = "⚠️ You cannot book before ".date("d M Y", strtotime($eligibleDate));
    } 
    else {
        $stmtInsert = $conn->prepare("INSERT INTO appointments (donor_id, bank_id, appointment_date, status) VALUES (?, ?, ?, 'pending')");
        $stmtInsert->bind_param("iis", $donor_id, $bank_id, $appointment_date);
        if ($stmtInsert->execute()) {
            $msg = "✅ Appointment booked successfully!";
            // Refresh upcoming appointment
            $upcomingAppointment = ['appointment_date'=>$appointment_date, 'status'=>'pending'];
        } else {
            $msg = "⚠️ Failed to book appointment: ".$stmtInsert->error;
        }
    }
}
?>

<?php include "sidebar.php"; ?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Book Donation</title>
<style>
body { margin:0; font-family:Poppins,sans-serif; background:#f5f5f5; }
.main-content { margin-left:250px; padding:40px; }
h2 { color:#b71c1c; margin-bottom:20px; }
.message { background:#d0f0d8; color:#2e7d32; padding:10px 15px; border-radius:8px; margin-bottom:15px; font-weight:500; }
form { background:#fff; padding:25px; border-radius:12px; width:500px; box-shadow:0 4px 12px rgba(0,0,0,0.1); }
select, input, button { width:100%; padding:12px; margin:10px 0; border:1px solid #ddd; border-radius:8px; font-size:16px; box-sizing:border-box; }
button { background:#d32f2f; color:#fff; border:none; cursor:pointer; font-weight:600; }
button:hover { background:#b71c1c; }
button:disabled { background:#aaa; cursor:not-allowed; }
.back-btn { display:inline-block; background:#d32f2f; color:white; padding:10px 18px; border-radius:8px; text-decoration:none; font-weight:600; margin-bottom:20px; }
.back-btn:hover { background:#b71c1c; }
</style>
<script>
function fetchBanks(city) {
    if(city === "") return;
    fetch(`book_donation.php?city=${encodeURIComponent(city)}`)
        .then(response => response.json())
        .then(data => {
            let bankSelect = document.getElementById("bank_id");
            bankSelect.innerHTML = '<option value="">Select Blood Bank</option>';
            data.forEach(bank => {
                bankSelect.innerHTML += `<option value="${bank.id}">${bank.bank_name}</option>`;
            });
        });
}
</script>
</head>
<body>
<div class="main-content">
<h2>Book a Donation</h2>
<a href="dashboard.php" class="back-btn">← Back to Dashboard</a>

<?php if(!empty($msg)) echo "<p class='message'>$msg</p>"; ?>

<?php if($upcomingAppointment): ?>
<p style="color:#b71c1c; font-weight:600;">
    You have an appointment on <?= date("d M Y", strtotime($upcomingAppointment['appointment_date'])) ?> 
    (<?= ucfirst($upcomingAppointment['status']) ?>).<br>
    You cannot book a new donation before <?= date("d M Y", strtotime($eligibleDate)) ?>.
</p>
<?php endif; ?>

<form method="POST" <?= $upcomingAppointment ? "style='opacity:0.6; pointer-events:none;'" : "" ?>>
    <label>City</label>
    <select name="city" onchange="fetchBanks(this.value)" required>
        <option value="">Select a City</option>
        <?php
        include "../cities.php"; // adjust path
        foreach($cities as $province => $provinceCities){
            echo "<optgroup label=\"$province\">";
            foreach($provinceCities as $cityName){
                echo "<option value=\"$cityName\">$cityName</option>";
            }
            echo "</optgroup>";
        }
        ?>
    </select>

    <label>Blood Bank</label>
    <select name="bank_id" id="bank_id" required>
        <option value="">Select Blood Bank</option>
    </select>

    <label>Donation Date</label>
    <input type="date" name="donation_date" min="<?= $eligibleDate ?>" required>

    <button type="submit" <?= $upcomingAppointment ? "disabled" : "" ?>>Book Donation</button>
</form>
</div>
</body>
</html>
