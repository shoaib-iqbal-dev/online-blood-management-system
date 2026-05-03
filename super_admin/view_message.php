<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'superadmin') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/db.php";

// Validate ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: manage_messages.php");
    exit;
}

$id = (int) $_GET['id'];

/* ---------- MARK MESSAGE AS READ ---------- */
$update = $conn->prepare("UPDATE messages SET status = 'read' WHERE id = ?");
if ($update) {
    $update->bind_param("i", $id);
    $update->execute();
}

/* ---------- FETCH MESSAGE ---------- */
$stmt = $conn->prepare("SELECT * FROM messages WHERE id = ?");
if (!$stmt) {
    die("Query preparation failed.");
}

$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: manage_messages.php");
    exit;
}

$msg = $result->fetch_assoc();

include "sidebar.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Message</title>

<style>
body {
    font-family: 'Poppins', sans-serif;
    background: #f1f3f4;
}

.main-content {
    margin-left: 250px;
    padding: 40px;
}



.card {background:#fff;padding:25px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.1);border-top:4px solid #d32f2f;}

.mail-header {
    padding: 20px 25px;
    border-bottom: 1px solid #eee;
}

.mail-header h2 {
    margin: 0;
    font-size: 20px;
    color: #202124;
}

.mail-meta {
    font-size: 14px;
    color: #666;
}

.sender-box {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 18px 25px;
    background: #fafafa;
    border-bottom: 1px solid #eee;
}

.sender-avatar {
    width: 42px;
    height: 42px;
    background: #d32f2f;
    color: #fff;
    border-radius: 50%;
    font-weight: bold;
    display: flex;
    align-items: center;
    justify-content: center;
}

.sender-info strong {
    color: #202124;
}

.mail-body {
    padding: 30px 25px;
    font-size: 16px;
    line-height: 1.7;
    color: #202124;
}

.back-button {
    padding: 25px 25px;
    border-top: 1px solid #eee;
    text-align: left;
}

.back-btn {
    background: #d32f2f;
    color: #fff;
    padding: 10px 18px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 14px;
}
</style>
</head>

<body>

<div class="main-content">
    <div class="card">

<div class="back-button">
            <a href="manage_messages.php" class="back-btn">← Back to Inbox</a>
        </div>

        <!-- Header -->
        <div class="mail-header">
            <h2>Visitor Message</h2>
            <div class="mail-meta">
                Received on <?= date("d M Y, h:i A", strtotime($msg['created_at'])) ?>
            </div>
        </div>

        <!-- Sender -->
        <div class="sender-box">
            <div class="sender-avatar">
                <?= strtoupper(substr($msg['name'], 0, 1)) ?>
            </div>
            <div class="sender-info">
                <strong><?= htmlspecialchars($msg['name']) ?></strong><br>
                <?= htmlspecialchars($msg['email']) ?>
            </div>
        </div>

        <!-- Message Body -->
        <div class="mail-body">
            <?= nl2br(htmlspecialchars($msg['message'])) ?>
        </div>

        <!-- Footer -->
        <div class="mail-footer">
        </div>

    </div>
</div>

</body>
</html>
