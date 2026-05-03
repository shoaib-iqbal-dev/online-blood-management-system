<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'superadmin') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

$result = $conn->query("SELECT * FROM messages ORDER BY created_at DESC");

include "sidebar.php";
?>

<!DOCTYPE html>
<html>
<head>
<title>Manage Messages</title>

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

.table-container {
    background: #fff;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.card {background:#fff;padding:25px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.1);border-top:4px solid #d32f2f;}


table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 14px;
    border-bottom: 1px solid #ddd;
    text-align: left;
    vertical-align: top;
}

th {
    background: #f2f2f2;
}

.unread {
    background: #fff3e0;
    font-weight: 600;
}

.preview {
    color: #444;
}

.date {
    font-size: 13px;
    color: #666;
}
</style>
</head>

<body>

<div class="main-content">
    <h2>📩 Visitor Messages</h2>

    <div class="card">
        <table>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Message</th>
                <th>Status</th>
                <th>Date</th>
            </tr>

            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                <tr class="<?= $row['status'] === 'unread' ? 'unread' : '' ?>">
                    <td><?= htmlspecialchars($row['name']) ?></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td class="preview">
                        <a href="view_message.php?id=<?= $row['id'] ?>" style="text-decoration:none;color:inherit;">
                            <?= htmlspecialchars(substr($row['message'], 0, 60)) ?>...
                        </a>
                    </td>
                    <td><?= ucfirst($row['status']) ?></td>
                    <td class="date"><?= date("d M Y, h:i A", strtotime($row['created_at'])) ?></td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5">No messages found.</td>
                </tr>
            <?php endif; ?>
        </table>
    </div>
</div>

</body>
</html>
