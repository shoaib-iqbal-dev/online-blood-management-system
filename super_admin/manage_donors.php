<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'superadmin') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

// Handle Enable/Disable toggle for donor user
$msg = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_user_id'])) {
    $user_id = intval($_POST['toggle_user_id']);
    $current_status = $_POST['current_status'];

    // Toggle status
    $new_status = ($current_status === 'disable') ? NULL : 'disable';

    $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $new_status, $user_id);

    if ($stmt->execute()) {
        $msg = ($new_status === 'disable') ? "✅ Donor disabled successfully!" : "✅ Donor enabled successfully!";
    } else {
        $msg = "❌ Failed to update donor status: " . $conn->error;
    }
    $stmt->close();
}

// Fetch all donors with their user info
$sql = "
    SELECT d.id, u.id AS user_id, u.name AS full_name, u.email, u.phone, u.address, d.blood_type, u.status AS user_status
    FROM donors d
    JOIN users u ON d.user_id = u.id
";
$result = $conn->query($sql);
if(!$result){
    die("Database query failed: " . $conn->error);
}

include "sidebar.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Donors</title>
<style>
body {margin:0;font-family:'Poppins',sans-serif;background:#f5f5f5;}
.main-content {margin-left:250px;padding:40px;}
h2 {color:#b71c1c;margin-bottom:20px;}
.message {padding:10px 15px;background:#d0f0d8;color:#2e7d32;border-radius:8px;margin-bottom:15px;font-weight:500;}
.card {background:#fff;padding:25px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.1);border-top:4px solid #d32f2f;}
table {width:100%;border-collapse:collapse;margin-top:15px;}
table th, table td {padding:12px;border-bottom:1px solid #ddd;text-align:left;}
table th {background:#d32f2f;color:#fff;}
.action-btn {padding:8px 14px;border:none;border-radius:5px;cursor:pointer;font-weight:600;}
.edit-btn {background:#0277bd;color:white;}
.disable-btn {background:#c62828;color:white;}
.enable-btn {background:#2e7d32;color:white;}
</style>
</head>
<body>

<div class="main-content">
    <h2>Manage Donors</h2>

    <?php if (!empty($msg)): ?>
        <p class="message"><?= htmlspecialchars($msg) ?></p>
    <?php endif; ?>

    <div class="card">
        <table>
            <tr>
                <th>#</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Address</th>
                <th>Blood Type</th>
                <th>Action</th>
            </tr>

            <?php
            $serial = 1;
            while ($row = $result->fetch_assoc()):
            ?>
            <tr>
                <td><?= $serial++ ?></td>
                <td><?= htmlspecialchars($row['full_name']) ?></td>
                <td><?= htmlspecialchars($row['email']) ?></td>
                <td><?= htmlspecialchars($row['phone'] ?? '-') ?></td>
                <td><?= htmlspecialchars($row['address'] ?? '-') ?></td>
                <td><?= htmlspecialchars($row['blood_type']) ?></td>
                <td>
                    <a href="edit_donor.php?id=<?= $row['id'] ?>">
                        <button class="action-btn edit-btn">Edit</button>
                    </a>

                    <!-- Enable/Disable toggle form -->
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="toggle_user_id" value="<?= $row['user_id'] ?>">
                        <input type="hidden" name="current_status" value="<?= $row['user_status'] ?>">
                        <?php if ($row['user_status'] === 'disable'): ?>
                            <button type="submit" class="action-btn enable-btn">Enable</button>
                        <?php else: ?>
                            <button type="submit" class="action-btn disable-btn">Disable</button>
                        <?php endif; ?>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>

</body>
</html>
