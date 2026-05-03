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

// Search/filter
$search = $_GET['search'] ?? '';
$search_sql = '';
$params = [$bank_id];
$types = 'i';

if (!empty($search)) {
    $search_sql = " AND (u.name LIKE ? OR u.email LIKE ? OR dr.blood_type LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}

// Fetch donors associated with this bank (via appointments)
$sql = "
    SELECT DISTINCT u.id, u.name, u.email, u.phone, dr.blood_type, dr.last_donation_date, dr.next_eligible_date
    FROM users u
    JOIN donors dr ON u.id = dr.user_id
    JOIN appointments a ON a.donor_id = u.id
    WHERE a.bank_id = ? $search_sql
    ORDER BY u.name ASC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$donors = $stmt->get_result();
$stmt->close();

include "sidebar.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Donors - <?= htmlspecialchars($bank_name) ?></title>
<style>
body { font-family:'Poppins',sans-serif; margin:0; background:#f5f5f5; }
.main-content { margin-left:250px; padding:40px; }
h2 { color:#b71c1c; margin-bottom:20px; }
table { width:100%; border-collapse:collapse; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 4px 12px rgba(0,0,0,0.1); }
table th, table td { padding:12px; border-bottom:1px solid #ddd; text-align:left; }
table th { background:#d32f2f; color:white; }
table tr:nth-child(even) { background:#f9f9f9; }
input[type=text] { padding:6px 10px; border-radius:6px; border:1px solid #ccc; margin-right:10px; width:250px; }
button.search-btn { padding:6px 12px; border:none; background:#d32f2f; color:#fff; border-radius:6px; cursor:pointer; }
button.search-btn:hover { background:#b71c1c; }
.view-btn { padding:5px 10px; background:#0277bd; color:#fff; border:none; border-radius:5px; cursor:pointer; text-decoration:none; }
.view-btn:hover { background:#01579b; }
.low-stock { color:red; font-weight:bold; }
</style>
</head>
<body>
<div class="main-content">
<h2>Manage Donors - <?= htmlspecialchars($bank_name) ?></h2>

<form method="GET" style="margin-bottom:20px;">
    <input type="text" name="search" placeholder="Search by name, email, blood type" value="<?= htmlspecialchars($search) ?>">
    <button type="submit" class="search-btn">Search</button>
</form>

<?php if ($donors->num_rows > 0): ?>
<table>
    <tr>
        <th>#</th>
        <th>Name</th>
        <th>Email</th>
        <th>Phone</th>
        <th>Blood Type</th>
        <th>Last Donation</th>
        <th>Next Eligible Date</th>
        <th>Action</th>
    </tr>
    <?php $i=1; while($row = $donors->fetch_assoc()): ?>
    <tr>
        <td><?= $i++ ?></td>
        <td><?= htmlspecialchars($row['name']) ?></td>
        <td><?= htmlspecialchars($row['email']) ?></td>
        <td><?= htmlspecialchars($row['phone']) ?></td>
        <td><?= htmlspecialchars($row['blood_type']) ?></td>
        <td><?= $row['last_donation_date'] ? date("d M Y", strtotime($row['last_donation_date'])) : '-' ?></td>
        <td><?= $row['next_eligible_date'] ? date("d M Y", strtotime($row['next_eligible_date'])) : '-' ?></td>
        <td>
            <a class="view-btn" href="donor_history.php?donor_id=<?= $row['id'] ?>">View History</a>
        </td>
    </tr>
    <?php endwhile; ?>
</table>
<?php else: ?>
    <p>No donors found.</p>
<?php endif; ?>
</div>
</body>
</html>
