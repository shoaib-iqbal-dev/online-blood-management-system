<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'donor') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

$donor_id = $_SESSION['user_id'];

/* ------------------------------
   1. Upcoming Appointments (with donation status and bank message)
   Exclude appointments that are already done in donations table
--------------------------------*/
$stmt = $conn->prepare("
    SELECT a.id AS appointment_id, a.appointment_date, a.status AS appointment_status, a.message, b.bank_name,
           d.id AS donation_id, d.status AS donation_status
    FROM appointments a
    JOIN blood_banks b ON a.bank_id = b.id
    LEFT JOIN donations d 
        ON d.donor_id = a.donor_id 
        AND d.bank_id = a.bank_id
        AND d.donation_date = a.appointment_date
    WHERE a.donor_id=? 
      AND (d.status IS NULL OR LOWER(d.status) != 'done')
    ORDER BY a.appointment_date ASC
");
$stmt->bind_param("i", $donor_id);
$stmt->execute();
$appointments = $stmt->get_result();

/* ------------------------------
   2. Past Donations (status = Done)
--------------------------------*/
$stmt2 = $conn->prepare("
    SELECT d.id, d.donation_date, b.bank_name
    FROM donations d
    JOIN blood_banks b ON d.bank_id = b.id
    WHERE d.donor_id=? AND LOWER(d.status)='done'
    ORDER BY d.donation_date DESC
");
$stmt2->bind_param("i", $donor_id);
$stmt2->execute();
$past_donations = $stmt2->get_result();
?>

<?php include "sidebar.php"; ?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Donation History</title>
<style>
body { margin:0; font-family:Poppins,sans-serif; background:#f5f5f5; }
.main-content { margin-left:250px; padding:40px; }
h2 { color:#b71c1c; margin-bottom:20px; }
.back-btn {
    display:inline-block;
    background:#d32f2f;
    color:white;
    padding:10px 18px;
    border-radius:8px;
    text-decoration:none;
    font-weight:600;
    margin-bottom:20px;
}
.back-btn:hover { background:#b71c1c; }

/* Table */
table {
    width:100%;
    border-collapse: collapse;
    background:#fff;
    border-radius:12px;
    overflow: hidden;
    box-shadow:0 4px 12px rgba(0,0,0,0.1);
    margin-bottom:30px;
}
table th, table td {
    padding:12px;
    border-bottom:1px solid #ddd;
    text-align:left;
}
table th { background:#d32f2f; color:white; }
.status-done { color:green; font-weight:600; }
.status-pending { color:#0277bd; font-weight:600; }
.status-approved { color:orange; font-weight:600; }
.status-rejected { color:red; font-weight:600; }
.status-rescheduled { color:#ff9800; font-weight:600; }
.action-btn {
    display:inline-block;
    background:#d32f2f;
    color:#fff;
    padding:6px 12px;
    border-radius:6px;
    text-decoration:none;
    font-size:14px;
    margin-right:5px;
}
.action-btn:hover { background:#b71c1c; }
</style>
</head>
<body>

<div class="main-content">
    <h2>Donation & Appointment History</h2>
    <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>

    <!-- Upcoming Appointments -->
    <h3>Upcoming Appointments</h3>
    <?php if ($appointments->num_rows > 0): ?>
        <table>
            <tr>
                <th>#</th>
                <th>Bank</th>
                <th>Appointment Date</th>
                <th>Appointment Status</th>
                <th>Donation Status</th>
                <th>Message</th>
                <th>Action</th>
            </tr>
            <?php $i = 1; while ($row = $appointments->fetch_assoc()): ?>
            <tr>
                <td><?= $i++ ?></td>
                <td><?= htmlspecialchars($row['bank_name']) ?></td>
                <td><?= date("d M Y", strtotime($row['appointment_date'])) ?></td>
                <td class="status-<?= strtolower($row['appointment_status']) ?>"><?= htmlspecialchars($row['appointment_status']) ?></td>
                <td class="<?= $row['donation_status'] ? 'status-'.strtolower($row['donation_status']) : 'status-pending' ?>">
                    <?= $row['donation_status'] ?? 'Pending' ?>
                </td>
                <td><?= !empty($row['message']) ? htmlspecialchars($row['message']) : '-' ?></td>
                <td>
                    <a class="action-btn" href="edit_donation.php?id=<?= $row['appointment_id'] ?>">Edit</a>
                    <a class="action-btn" href="delete_donation.php?id=<?= $row['appointment_id'] ?>" onclick="return confirm('Are you sure you want to delete this appointment?');">Delete</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <p>No upcoming appointments found.</p>
    <?php endif; ?>

    <!-- Past Donations -->
    <h3>Past Donations</h3>
    <?php if ($past_donations->num_rows > 0): ?>
        <table>
            <tr>
                <th>#</th>
                <th>Bank</th>
                <th>Date</th>
                <th>Status</th>
            </tr>
            <?php $i = 1; while ($row = $past_donations->fetch_assoc()): ?>
            <tr>
                <td><?= $i++ ?></td>
                <td><?= htmlspecialchars($row['bank_name']) ?></td>
                <td><?= date("d M Y", strtotime($row['donation_date'])) ?></td>
                <td class="status-done">Done</td>
            </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <p>No past donations found.</p>
    <?php endif; ?>
</div>

</body>
</html>
