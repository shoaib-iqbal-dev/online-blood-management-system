<?php 
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'superadmin') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

// Handle Enable/Disable toggle
$msg = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_id'])) {
    $user_id = intval($_POST['toggle_id']);
    $current_status = $_POST['current_status'];

    // Toggle logic
    $new_status = ($current_status === 'disable') ? NULL : 'disable';

    $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $new_status, $user_id);

    if ($stmt->execute()) {
        $msg = ($new_status === 'disable') ? "✅ User disabled successfully!" : "✅ User enabled successfully!";
    } else {
        $msg = "❌ Failed to update user status: " . $conn->error;
    }
    $stmt->close();
}

// Fetch all recipients with joined user details
$query = "
    SELECT r.id AS recipient_id, r.blood_type_needed,
           u.id AS user_id, u.name, u.email, u.phone, u.address, u.status
    FROM recipients r
    JOIN users u ON r.user_id = u.id
    ORDER BY r.id DESC
";
$result = $conn->query($query);
if (!$result) {
    die("Database query failed: " . $conn->error);
}

include "sidebar.php"; 
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Recipients</title>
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

.message {
    padding: 10px 15px;
    background: #d0f0d8;
    color: #2e7d32;
    border-radius: 8px;
    margin-bottom: 15px;
    font-weight: 500;
}

.card {
    background: #fff;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    border-top: 4px solid #d32f2f;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

table th, table td {
    padding: 12px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}

table th {
    background: #d32f2f;
    color: #fff;
}

.action-btn {
    padding: 8px 14px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-weight: 600;
}

.edit-btn {
    background: #0277bd;
    color: white;
}

.disable-btn {
    background: #c62828;
    color: white;
}

.enable-btn {
    background: #2e7d32;
    color: white;
}
</style>
</head>
<body>

<div class="main-content">
    <h2 style="color: #b71c1c">Manage Recipients</h2>

    <?php if (!empty($msg)): ?>
        <p class="message"><?= htmlspecialchars($msg) ?></p>
    <?php endif; ?>

<div class="card">
    <table>
        <thead>
            <tr>
                <th>S.No</th>
                <th>Recipient Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Address</th>
                <th>Blood Needed</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>
        <?php 
        $serial = 1;

        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) { ?>
                <tr>
                    <td><?= $serial++ ?></td>
                    <td><?= htmlspecialchars($row['name']) ?></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td><?= htmlspecialchars($row['phone']) ?></td>
                    <td><?= htmlspecialchars($row['address']) ?></td>
                    <td><?= htmlspecialchars($row['blood_type_needed']) ?></td>

                    <td>
                        <button class="action-btn edit-btn"
                            onclick="window.location.href='edit_recipient.php?id=<?= $row['recipient_id'] ?>'">
                            Edit
                        </button>

                        <!-- Enable/Disable Toggle Form -->
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="toggle_id" value="<?= $row['user_id'] ?>">
                            <input type="hidden" name="current_status" value="<?= $row['status'] ?>">
                            <?php if ($row['status'] === 'disable'): ?>
                                <button type="submit" class="action-btn enable-btn">Enable</button>
                            <?php else: ?>
                                <button type="submit" class="action-btn disable-btn">Disable</button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>

        <?php }} else { ?>
            <tr>
                <td colspan="7" style="text-align:center; padding:20px;">No recipients found.</td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
</div>

</div>

</body>
</html>
