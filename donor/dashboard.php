<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'donor') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

$donor_id = $_SESSION['user_id'];

/* ------------------------------
   1. LAST COMPLETED DONATION (status = 'done')
--------------------------------*/
$stmt = $conn->prepare("
    SELECT d.donation_date, b.bank_name
    FROM donations d
    JOIN blood_banks b ON d.bank_id = b.id
    WHERE d.donor_id = ? AND LOWER(d.status) = 'done'
    ORDER BY d.donation_date DESC
    LIMIT 1
");
$stmt->bind_param("i", $donor_id);
$stmt->execute();
$lastDonation = $stmt->get_result()->fetch_assoc();

/* ------------------------------
   2. TOTAL COMPLETED DONATIONS
--------------------------------*/
$stmt2 = $conn->prepare("
    SELECT COUNT(*) as total
    FROM donations
    WHERE donor_id=? AND LOWER(status)='done'
");
$stmt2->bind_param("i", $donor_id);
$stmt2->execute();
$totalDonations = (int) $stmt2->get_result()->fetch_assoc()['total'];

/* ------------------------------
   3. NEXT APPOINTMENT (any status)
--------------------------------*/
$stmt3 = $conn->prepare("
    SELECT a.id, a.appointment_date, a.status, b.bank_name, b.location, b.contact
    FROM appointments a
    JOIN blood_banks b ON a.bank_id = b.id
    WHERE a.donor_id = ?
    ORDER BY a.appointment_date ASC
    LIMIT 1
");
$stmt3->bind_param("i", $donor_id);
$stmt3->execute();
$nextAppointment = $stmt3->get_result()->fetch_assoc();

/* ------------------------------
   4. NEXT ELIGIBLE DATE (90 days after last done donation)
--------------------------------*/
$nextEligibleDate = null;
if ($lastDonation && !empty($lastDonation['donation_date'])) {
    $nextEligibleDate = date('Y-m-d', strtotime($lastDonation['donation_date'] . ' +90 days'));
}

$today = date('Y-m-d');

/* Helper for computing day differences */
function days_diff($dateA, $dateB) {
    $diff = strtotime($dateA) - strtotime($dateB);
    return (int) floor($diff / (60*60*24));
}

include "sidebar.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Donor Dashboard</title>
<style>
body { margin:0; font-family:'Poppins',sans-serif; background:#f5f5f5; }
.main-content { margin-left:250px; padding:40px; }
h2 { color:#b71c1c; }
.cards { display:flex; gap:20px; margin-top:30px; flex-wrap:wrap; }
.card { background:#fff; padding:25px; width:280px; border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.1); text-align:center; border-top:4px solid #d32f2f; text-decoration:none; color:black; transition:0.2s; }
.card:hover { transform:translateY(-5px); box-shadow:0 6px 16px rgba(0,0,0,0.2); }
.card h3 { margin:10px 0; font-size:22px; }
.card p { font-size:15px; font-weight:600; margin:6px 0; }
button.book-btn, a.book-btn { display:inline-block; background:#d32f2f; color:#fff; border:none; padding:10px 16px; border-radius:8px; cursor:pointer; font-weight:600; margin-top:12px; text-decoration:none; }
button.book-btn:hover, a.book-btn:hover { background:#b71c1c; }
.countdown { font-weight:700; color:#d32f2f; margin-top:8px; }
.app-actions { margin-top:12px; display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
.action-link { padding:8px 12px; background:#0277bd; color:#fff; border-radius:8px; text-decoration:none; font-weight:600; }
.action-link.delete { background:#c62828; }
.action-link:hover { opacity:0.95; }
.small-muted { font-size:13px; color:#666; font-weight:500; margin-top:6px; }
</style>
</head>
<body>

<div class="main-content">
    <h2>Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?></h2>

    <div class="cards">

        <!-- Total Donations Card -->
        <a href="donation_history.php" class="card">
            <h3>Total Donations</h3>
            <p><?= $totalDonations ?></p>
        </a>

        <!-- Last Donation Card -->
        <div class="card">
            <h3>Last Donation</h3>
            <p><?= $lastDonation && !empty($lastDonation['donation_date']) ? date("d M Y", strtotime($lastDonation['donation_date'])) : "No donations yet" ?></p>
            <?php if ($lastDonation && !empty($lastDonation['bank_name'])): ?>
                <p class="small-muted">at <?= htmlspecialchars($lastDonation['bank_name']) ?></p>
            <?php endif; ?>
        </div>

        <!-- Next Donation / Appointment Card -->
        <div class="card">
            <h3>Next Donation</h3>

            <?php
            // PRIORITY: If there is a DONE donation => show ONLY next eligible date card
            if ($lastDonation && !empty($lastDonation['donation_date'])):
                // show only next eligible date (90 days after last done donation)
                $nextEligible = $nextEligibleDate; // YYYY-MM-DD
                $daysUntil = days_diff($nextEligible, $today);
            ?>
                <p><strong>Next Eligible Date</strong></p>
                <p><?= date("d M Y", strtotime($nextEligible)) ?></p>

                <?php if ($daysUntil > 0): ?>
                    <p class="countdown">(in <?= $daysUntil ?> day<?= $daysUntil > 1 ? 's' : '' ?>)</p>
                <?php else: ?>
                    <!-- eligible today or already passed -> allow booking -->
                    <a class="book-btn" href="book_donation.php">Book Appointment Now</a>
                <?php endif; ?>

            <?php
            // ELSE: No DONE donation; if appointment exists show its details, otherwise show book prompt
            else:
                if ($nextAppointment):
                    $appointmentDate = $nextAppointment['appointment_date'];
                    $status = strtolower($nextAppointment['status']);
                    $daysDiff = days_diff($appointmentDate, $today);
                ?>
                    <p><strong>Status:
                        <?php
                            if ($status === "pending") echo '<span style="color:#ff9800;">Pending</span>';
                            elseif ($status === "approved") echo '<span style="color:#4caf50;">Approved</span>';
                            elseif ($status === "rejected") echo '<span style="color:#c62828;">Rejected</span>';
                            else echo htmlspecialchars(ucfirst($nextAppointment['status']));
                        ?>
                    </strong></p>

                    <p><?= date("d M Y", strtotime($appointmentDate)) ?></p>

                    <?php if (!empty($nextAppointment['bank_name'])): ?>
                        <p class="small-muted">at <?= htmlspecialchars($nextAppointment['bank_name']) ?></p>
                    <?php endif; ?>

                    <?php if (!empty($nextAppointment['location'])): ?>
                        <p class="small-muted"><?= htmlspecialchars($nextAppointment['location']) ?></p>
                    <?php endif; ?>

                    <?php if (!empty($nextAppointment['contact'])): ?>
                        <p class="small-muted">Contact: <?= htmlspecialchars($nextAppointment['contact']) ?></p>
                    <?php endif; ?>

                    <?php if ($daysDiff > 0): ?>
                        <p class="countdown">(in <?= $daysDiff ?> day<?= $daysDiff > 1 ? 's' : '' ?>)</p>
                    <?php elseif ($daysDiff === 0): ?>
                        <p class="countdown">Your appointment is today</p>
                    <?php else: ?>
                        <p style="color:#b71c1c;font-weight:700;">Appointment date passed</p>
                        <p class="countdown">(<?= abs($daysDiff) ?> day<?= abs($daysDiff) > 1 ? 's' : '' ?> ago)</p>
                    <?php endif; ?>

                    <div class="app-actions">
                        <?php if ($status === 'pending'): ?>
                            <a class="action-link" href="edit_donation.php?id=<?= $nextAppointment['id'] ?>">Reschedule</a>
                            <a class="action-link delete" href="delete_donation.php?id=<?= $nextAppointment['id'] ?>" onclick="return confirm('Are you sure you want to delete this appointment?');">Delete</a>
                        <?php else: ?>
                            <!-- approved or rejected: details only, no edit/delete -->
                            <span class="small-muted">-----</span>
                        <?php endif; ?>
                    </div>

                <?php
                else:
                    // no appointment and no done donation -> allow booking
                ?>
                    <p>You can schedule a donation</p>
                    <a class="book-btn" href="book_donation.php">Book Now</a>
                <?php
                endif;
            endif;
            ?>

        </div>

    </div>
</div>

</body>
</html>
