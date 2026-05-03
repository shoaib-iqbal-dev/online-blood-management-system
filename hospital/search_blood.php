<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'hospital') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

/* ------------------------------------------
   GET HOSPITAL ID of logged-in user
------------------------------------------- */
$stmt = $conn->prepare("SELECT id FROM hospitals WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
$hospital_id = $row['id'] ?? 0;
$stmt->close();

if (!$hospital_id) {
    die("Hospital record not found for this user.");
}

/* ------------------------------------------
   HANDLE BLOOD REQUEST SUBMISSION
------------------------------------------- */
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_blood'])) {

    $bank_id = intval($_POST['bank_id']);
    $blood_type = $_POST['blood_type'];
    $units = intval($_POST['units']);
    $reason = htmlspecialchars($_POST['reason'] ?? '', ENT_QUOTES);

    // Check stock
    $stmt = $conn->prepare("SELECT quantity FROM blood_inventory WHERE bank_id=? AND blood_type=?");
    $stmt->bind_param("is", $bank_id, $blood_type);
    $stmt->execute();
    $stock_res = $stmt->get_result();
    $stock_row = $stock_res->fetch_assoc();
    $stmt->close();

    $available = $stock_row['quantity'] ?? 0;

    if ($units > $available) {
        $error = "Cannot request $units units. Only $available units available.";
    } else {

        // Insert request (recipient_id = NULL, hospital_id used)
        $stmt = $conn->prepare("
            INSERT INTO blood_requests 
            (recipient_id, bank_id, hospital_id, blood_type, units, status, message, created_at)
            VALUES (NULL, ?, ?, ?, ?, 'pending', ?, NOW())
        ");

        $stmt->bind_param("iisis", $bank_id, $hospital_id, $blood_type, $units, $reason);

        if ($stmt->execute()) {
            $success = "Blood request submitted successfully!";
        } else {
            $error = "Failed to submit request: " . $stmt->error;
        }

        $stmt->close();
    }
}

/* ------------------------------------------
   HANDLE BLOOD SEARCH
------------------------------------------- */
$results = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search'])) {
    $blood_type = $_POST['blood_type'];
    $city = $_POST['city'];

    $stmt = $conn->prepare("
        SELECT bi.quantity, bi.blood_type, bb.id AS bank_id, bb.bank_name, bb.location, bb.contact
        FROM blood_inventory bi
        JOIN blood_banks bb ON bi.bank_id = bb.id
        WHERE bi.blood_type=? AND bb.location=? AND bi.quantity>0
    ");
    $stmt->bind_param("ss", $blood_type, $city);
    $stmt->execute();
    $results = $stmt->get_result();
    $stmt->close();
}

include "sidebar.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Search & Request Blood (Hospital)</title>
<style>
body { margin:0; font-family:'Poppins',sans-serif; background:#f5f5f5; }
.main-content { margin-left:250px; padding:40px; }
h2 { color:#b71c1c; margin-bottom:20px; }
form.search-form { background:#fff; padding:25px; border-radius:12px; width:550px; box-shadow:0 4px 12px rgba(0,0,0,0.1); margin-bottom:30px; }
select, input { width:100%; padding:12px; margin-top:6px; margin-bottom:6px; border:1px solid #ddd; border-radius:8px; font-size:16px; }
button { background:#d32f2f; color:#fff; border:none; padding:12px; border-radius:8px; font-weight:600; cursor:pointer; width:100%; margin-top:10px; }
button:hover { background:#b71c1c; }
table { width:100%; border-collapse:collapse; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 4px 12px rgba(0,0,0,0.1); }
table th, table td { padding:12px; border-bottom:1px solid #ddd; text-align:left; }
table th { background:#d32f2f; color:white; }
.req-btn { background:#0277bd; padding:6px 12px; border-radius:6px; cursor:pointer; border:none; color:#fff; }
.req-btn:hover { background:#01579b; }
.success { background:#c8e6c9; padding:12px; border-left:5px solid #2e7d32; margin-bottom:20px; border-radius:5px; }
.error { background:#ffcdd2; padding:12px; border-left:5px solid #c62828; margin-bottom:20px; border-radius:5px; }
</style>
</head>
<body>
<div class="main-content">
    <h2>Search & Request Blood (Hospital)</h2>

    <?php if ($success): ?><div class="success"><?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>

    <!-- SEARCH FORM -->
    <form class="search-form" method="POST">
        <input type="hidden" name="search" value="1">

        <label>Blood Type</label>
        <select name="blood_type" required>
            <option value="">Select Blood Type</option>
            <?php foreach(["A+","A-","B+","B-","AB+","AB-","O+","O-"] as $t): ?>
                <option value="<?= $t ?>"><?= $t ?></option>
            <?php endforeach; ?>
        </select>

        <label>City</label>
        <select name="city" required>
            <option value="">Select City</option>
            <?php
            include "../cities.php";
            foreach ($cities as $province => $cityList) {
                echo "<optgroup label='$province'>";
                foreach ($cityList as $cityName) {
                    echo "<option value='$cityName'>$cityName</option>";
                }
                echo "</optgroup>";
            }
            ?>
        </select>

        <button type="submit">Search</button>
    </form>

    <!-- SEARCH RESULTS -->
    <?php if (!empty($results) && $results->num_rows > 0): ?>
        <table>
            <tr>
                <th>Blood Bank</th>
                <th>Location</th>
				<th>Contact</th>
                <th>Blood Type</th>
                <th>Available Units</th>
                <th>Urgency/Reason</th>
                <th>Units</th>
                <th>Action</th>
            </tr>

            <?php while ($row = $results->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['bank_name']) ?></td>
                <td><?= htmlspecialchars($row['location']) ?></td>
                <td><?= htmlspecialchars($row['contact']) ?></td>
				<td><?= $row['blood_type'] ?></td>
                <td><?= $row['quantity'] ?></td>

                <form method="POST">
                    <td><input type="text" name="reason" required placeholder="Urgency type/Reason for request"></td>

                    <td>
                        <input type="number" name="units" min="1" max="<?= $row['quantity'] ?>" required>
                        <input type="hidden" name="bank_id" value="<?= $row['bank_id'] ?>">
                        <input type="hidden" name="blood_type" value="<?= $row['blood_type'] ?>">
                        <input type="hidden" name="request_blood" value="1">
                    </td>

                    <td><button class="req-btn" type="submit">Request</button></td>
                </form>
            </tr>
            <?php endwhile; ?>

        </table>

    <?php elseif ($_SERVER['REQUEST_METHOD'] === "POST" && isset($_POST['search'])): ?>
        <p>No available blood found for your search.</p>
    <?php endif; ?>

</div>
</body>
</html>
