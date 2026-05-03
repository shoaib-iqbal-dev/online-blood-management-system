<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

// Validate donor ID
if (!isset($_GET['donor_id'])) {
    header("Location: manage_donors.php");
    exit;
}

$donor_id = intval($_GET['donor_id']);
$user_id = $_SESSION['user_id'];

// Get bank info for this admin
$bank_stmt = $conn->prepare("SELECT id, bank_name FROM blood_banks WHERE admin_id = ? LIMIT 1");
$bank_stmt->bind_param("i", $user_id);
$bank_stmt->execute();
$bank_res = $bank_stmt->get_result();
$bank_row = $bank_res->fetch_assoc();
$bank_id = $bank_row['id'] ?? null;
$bank_name = $bank_row['bank_name'] ?? '';
$bank_stmt->close();

if (!$bank_id) die("Bank not found for this admin.");

// Fetch donor info
$stmt = $conn->prepare("SELECT u.name, u.email, u.phone, d.blood_type FROM users u JOIN donors d ON u.id=d.user_id WHERE u.id=? LIMIT 1");
$stmt->bind_param("i", $donor_id);
$stmt->execute();
$donor = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$donor) die("Donor not found.");

// Fetch donation history for this donor in this bank
$stmt2 = $conn->prepare("
    SELECT donation_date, status, message
    FROM donations
    WHERE donor_id=? AND bank_id=?
    ORDER BY donation_date DESC
");
$stmt2->bind_param("ii", $donor_id, $bank_id);
$stmt2->execute();
$donations = $stmt2->get_result();
$stmt2->close();

include "sidebar.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Donation History - <?= htmlspecialchars($donor['name']) ?></title>
<style>
body { font-family:'Poppins',sans-serif; margin:0; background:#f5f5f5; }
.main-content { margin-left:250px; padding:40px; }
h2 { color:#b71c1c; margin-bottom:20px; }
.back-btn { display:inline-block; background:#d32f2f; color:white; padding:10px 18px; border-radius:8px; text-decoration:none; font-weight:600; margin-bottom:20px; }
.back-btn:hover { background:#b71c1c; }
table { width:100%; border-collapse:collapse; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 4px 12px rgba(0,0,0,0.1); }
table th, table td { padding:12px; border-bottom:1px solid #ddd; text-align:left; }
table th { background:#d32f2f; color:white; }
table tr:nth-child(even) { background:#f9f9f9; }
.status-done { color:green; font-weight:bold; }
.status-pending { color:orange; font-weight:bold; }
.print-btn { padding:8px 14px; background:#0277bd; color:#fff; border:none; border-radius:6px; cursor:pointer; margin-bottom:15px; }
.print-btn:hover { background:#01579b; }
</style>
<script>
function printHistory() {
    window.print();
}
</script>
</head>
<body>
<div class="main-content">
<h2>Donation History - <?= htmlspecialchars($donor['name']) ?></h2>
<a href="manage_donors.php" class="back-btn">← Back to Donors</a>
<button class="print-btn" onclick="printHistory()">Print History</button>

<div style="margin-bottom:20px;">
    <strong>Email:</strong> <?= htmlspecialchars($donor['email']) ?> <br>
    <strong>Phone:</strong> <?= htmlspecialchars($donor['phone']) ?> <br>
    <strong>Blood Type:</strong> <?= htmlspecialchars($donor['blood_type']) ?>
</div>

<?php if ($donations->num_rows > 0): ?>
<table>
    <tr>
        <th>#</th>
        <th>Donation Date</th>
        <th>Status</th>
        <th>Message</th>
    </tr>
    <?php $i=1; while($row = $donations->fetch_assoc()): ?>
    <tr>
        <td><?= $i++ ?></td>
        <td><?= date("d M Y", strtotime($row['donation_date'])) ?></td>
        <td class="<?= strtolower($row['status']) === 'done' ? 'status-done' : 'status-pending' ?>">
            <?= ucfirst($row['status']) ?>
        </td>
        <td><?= htmlspecialchars($row['message']) ?: '-' ?></td>
    </tr>
    <?php endwhile; ?>
</table>
<?php else: ?>
<p>No donations found for this donor.</p>
<?php endif; ?>
</div>
</body>
</html>
