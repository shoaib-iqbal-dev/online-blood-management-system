<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

// Get admin's blood bank
$user_id = $_SESSION['user_id'];
$bank_stmt = $conn->prepare("SELECT id, bank_name FROM blood_banks WHERE admin_id = ? LIMIT 1");
$bank_stmt->bind_param("i", $user_id);
$bank_stmt->execute();
$bank_res = $bank_stmt->get_result();
$bank_row = $bank_res->fetch_assoc();
$bank_id = $bank_row['id'] ?? null;
$bank_name = $bank_row['bank_name'] ?? '';
$bank_stmt->close();

if (!$bank_id) die("Bank not found for this admin.");

// Date filters
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$whereDate = '';
$params = [$bank_id];
$types = 'i';

if (!empty($start_date)) {
    $whereDate .= " AND d.donation_date >= ?";
    $params[] = $start_date;
    $types .= 's';
}
if (!empty($end_date)) {
    $whereDate .= " AND d.donation_date <= ?";
    $params[] = $end_date;
    $types .= 's';
}

// Fetch donations with donor info
$sql = "
    SELECT d.id, d.donation_date, u.name AS donor_name, u.email, u.phone, dr.blood_type
    FROM donations d
    JOIN users u ON d.donor_id = u.id
    JOIN donors dr ON d.donor_id = dr.user_id
    WHERE d.bank_id = ? AND LOWER(d.status)='done' $whereDate
    ORDER BY d.donation_date DESC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$donations = $stmt->get_result();
$totalDonationsCount = $donations->num_rows;
$stmt->close();

// Fetch blood inventory
$inv_stmt = $conn->prepare("SELECT blood_type, quantity FROM blood_inventory WHERE bank_id = ?");
$inv_stmt->bind_param("i", $bank_id);
$inv_stmt->execute();
$inventory = $inv_stmt->get_result();
$inv_stmt->close();

include "sidebar.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reports - <?= htmlspecialchars($bank_name) ?></title>
<style>
body { font-family:'Poppins',sans-serif; margin:0; background:#f5f5f5; }
.main-content { margin-left:250px; padding:40px; }
h2 { color:#b71c1c; margin-bottom:20px; }
button.print-btn { background:#d32f2f; color:#fff; padding:10px 15px; border:none; border-radius:6px; cursor:pointer; margin-bottom:20px; margin-right:10px; }
button.print-btn:hover { background:#b71c1c; }
form.filter-form { margin-bottom:20px; }
form.filter-form input { padding:6px 10px; margin-right:10px; border-radius:6px; border:1px solid #ccc; }

/* Tables */
table { width:100%; border-collapse:collapse; margin-bottom:40px; }
table th, table td { padding:10px; border:1px solid #ccc; text-align:left; }
table th { background:#d32f2f; color:white; }
table tr:nth-child(even) { background:#f9f9f9; }
.low-stock { color:red; font-weight:bold; }

/* Printable styling */
@media print {
    body * { visibility:hidden; }
    .print-section, .print-section * { visibility:visible; }
    .print-section { position:absolute; top:0; left:0; width:100%; }
    .report-header { text-align:center; margin-bottom:20px; }
    .report-header h1 { margin:0; font-size:28px; }
    .report-header h3 { margin:5px 0; font-size:20px; }
    .report-header p { margin:3px 0; font-size:14px; }
    table th, table td { border:1px solid #000; }
}
</style>
<script>
function printSection(sectionId) {
    var originalContents = document.body.innerHTML;
    var printContents = document.getElementById(sectionId).innerHTML;
    document.body.innerHTML = printContents;
    window.print();
    document.body.innerHTML = originalContents;
}
</script>
</head>
<body>
<div class="main-content">
    <h2>Reports - <?= htmlspecialchars($bank_name) ?></h2>

    <form method="GET" class="filter-form">
        <label>Start Date: <input type="date" name="start_date" value="<?= htmlspecialchars($start_date) ?>"></label>
        <label>End Date: <input type="date" name="end_date" value="<?= htmlspecialchars($end_date) ?>"></label>
        <button type="submit">Filter</button>
    </form>

    <button class="print-btn" onclick="printSection('blood-stock-printable')">🖨️ Print Blood Stock</button>
    <button class="print-btn" onclick="printSection('donation-records-printable')">🖨️ Print Donation Records</button>

    <!-- Blood Stock Section -->
    <div id="blood-stock-printable" class="print-section">
        <div class="report-header">
            <h1 style="text-align:center;"><?= htmlspecialchars($bank_name) ?></h1>
            <h3 style="text-align:center;">Blood Stock Report</h3>
            <p style="text-align:center;">Date: <?= date("d M Y") ?></p>
            <hr>
        </div>
        <table>
            <tr>
                <th>Blood Type</th>
                <th>Quantity (Units)</th>
            </tr>
            <?php while($row = $inventory->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['blood_type']) ?></td>
                <td class="<?= $row['quantity'] <= 5 ? 'low-stock' : '' ?>"><?= $row['quantity'] ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <!-- Donation Records Section -->
    <div id="donation-records-printable" class="print-section">
        <div class="report-header">
            <h1 style="text-align:center;"><?= htmlspecialchars($bank_name) ?></h1>
            <h3 style="text-align:center;">Blood Donation Report</h3>
            <?php
            if (!empty($start_date) && !empty($end_date)) {
                if ($start_date === $end_date) {
                    echo "<p>Date: " . date("d M Y", strtotime($start_date)) . "</p>";
                } else {
                    echo "<p>Duration: " . date("d M Y", strtotime($start_date)) . " to " . date("d M Y", strtotime($end_date)) . "</p>";
                }
            } elseif (!empty($start_date)) {
                echo "<p>Date: " . date("d M Y", strtotime($start_date)) . "</p>";
            } else {
                echo "<p>Date: " . date("d M Y") . "</p>";
            }
            ?>
            <hr>
        </div>
        <table>
            <tr>
                <th>#</th>
                <th>Donor Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Blood Type</th>
                <th>Donation Date</th>
            </tr>
            <?php if($donations->num_rows > 0): ?>
                <?php $i=1; while($row = $donations->fetch_assoc()): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><?= htmlspecialchars($row['donor_name']) ?></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td><?= htmlspecialchars($row['phone']) ?></td>
                    <td><?= htmlspecialchars($row['blood_type']) ?></td>
                    <td><?= date("d M Y", strtotime($row['donation_date'])) ?></td>
                </tr>
                <?php endwhile; ?>
                <tr>
                    <td colspan="5" style="text-align:right; font-weight:bold;">Total Donations </td>
                    <td style="font-weight:bold;"><?= $totalDonationsCount ?></td>
                </tr>
            <?php else: ?>
                <tr><td colspan="6" style="text-align:center;">No donations found for selected dates.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</div>
</body>
</html>
