<?php
// Start session at the very top — no whitespace above this!
session_start();

// redirect if logged in
if (isset($_SESSION['role'])) {
    switch ($_SESSION['role']) {
        case 'superadmin':
            header("Location: super_admin/dashboard.php");
            exit;
        case 'admin':
            header("Location: blood_bank/dashboard.php");
            exit;
        case 'hospital':
            header("Location: hospital/dashboard.php");
            exit;
        case 'donor':
            header("Location: donor/dashboard.php");
            exit;
        case 'recipient':
            header("Location: recipient/dashboard.php");
            exit;
    }
}

// Database connection
$servername = "localhost";
$db_user   = "root";
$db_pass   = "";
$db_name   = "blood_bank_system";

$conn = new mysqli($servername, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $message = "Please enter both email and password.";
    } else {
        // Fetch user from users table including status
        $stmt = $conn->prepare("SELECT id, name, role, password, status FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res && $res->num_rows === 1) {
            $user = $res->fetch_assoc();

            // Check if user is disabled
            if ($user['status'] === 'disable') {
                $message = "❌ Your account has been disabled. Contact Site Admin.";
            } 
            // Plain text password comparison
            elseif ($password === $user['password']) {

                $role = strtolower($user['role']);

                // Set common session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['role'] = $role;

                // Role-based session handling and redirect
                switch ($role) {

                    case 'superadmin':
                        header("Location: super_admin/dashboard.php");
                        exit;

                    case 'admin': // Blood Bank Admin
                        // Fetch blood bank info
                        $stmt2 = $conn->prepare("SELECT bank_name, location, contact FROM blood_banks WHERE admin_id = ?");
                        $stmt2->bind_param("i", $user['id']);
                        $stmt2->execute();
                        $res2 = $stmt2->get_result();
                        if ($res2->num_rows === 1) {
                            $bank = $res2->fetch_assoc();
                            $_SESSION['admin_id'] = $user['id'];          // Dashboard expects admin_id
                            $_SESSION['bank_name'] = $bank['bank_name'];
                            $_SESSION['location']  = $bank['location'];
                            $_SESSION['contact']   = $bank['contact'];
                        } else {
                            // If no blood bank record exists, prevent login
                            $message = "⚠️ Blood Bank info not found. Contact administrator.";
                            break;
                        }
                        header("Location: blood_bank/dashboard.php");
                        exit;

                    case 'hospital':
                        // Fetch hospital info
                        $stmt2 = $conn->prepare("SELECT hospital_name, location, contact FROM hospitals WHERE user_id = ?");
                        $stmt2->bind_param("i", $user['id']);
                        $stmt2->execute();
                        $res2 = $stmt2->get_result();
                        if ($res2->num_rows === 1) {
                            $hospital = $res2->fetch_assoc();
                            $_SESSION['hospital_name'] = $hospital['hospital_name'];
                            $_SESSION['location']      = $hospital['location'];
                            $_SESSION['contact']       = $hospital['contact'];
                        }
                        header("Location: hospital/dashboard.php");
                        exit;

                    case 'donor':
                        $stmt2 = $conn->prepare("SELECT blood_type, last_donation_date, next_eligible_date FROM donors WHERE user_id = ?");
                        $stmt2->bind_param("i", $user['id']);
                        $stmt2->execute();
                        $res2 = $stmt2->get_result();
                        if ($res2->num_rows === 1) {
                            $donor = $res2->fetch_assoc();
                            $_SESSION['blood_type'] = $donor['blood_type'];
                            $_SESSION['last_donation_date'] = $donor['last_donation_date'];
                            $_SESSION['next_eligible_date'] = $donor['next_eligible_date'];
                        }
                        header("Location: donor/dashboard.php");
                        exit;

                    case 'recipient':
                        $stmt2 = $conn->prepare("SELECT blood_type_needed FROM recipients WHERE user_id = ?");
                        $stmt2->bind_param("i", $user['id']);
                        $stmt2->execute();
                        $res2 = $stmt2->get_result();
                        if ($res2->num_rows === 1) {
                            $recipient = $res2->fetch_assoc();
                            $_SESSION['blood_type_needed'] = $recipient['blood_type_needed'];
                        }
                        header("Location: recipient/dashboard.php");
                        exit;

                    default:
                        $message = "Unknown role. Contact administrator.";
                }

            } else {
                $message = "❌ Invalid email or password.";
            }

        } else {
            $message = "❌ Invalid email or password.";
        }

        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Blood Bank System</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Poppins',sans-serif; background: linear-gradient(135deg,#b31217,#e52d27); display:flex; align-items:center; justify-content:center; min-height:100vh; padding:20px;}
.container{background:#fff;padding:30px;border-radius:18px;max-width:420px;width:100%;text-align:center;box-shadow:0 10px 35px rgba(0,0,0,0.15);}
h1{color:#b31217;margin-bottom:15px;}
form{display:flex;flex-direction:column;}
input{padding:12px;margin:8px 0;border:1px solid #ddd;border-radius:8px;}
button{padding:12px;border:none;border-radius:8px;font-weight:600;color:#fff;background:linear-gradient(90deg,#b31217,#e52d27);cursor:pointer;margin-top:8px;}
button:hover{opacity:0.9;transform:scale(1.03);}
.message{background:#ffe6e6;border:1px solid #ff9999;color:#b31217;padding:10px;border-radius:8px;margin-bottom:15px;font-weight:500;}
button.back-btn{background:#ccc;color:#333;padding:10px;border:none;border-radius:8px;margin-top:10px;margin-bottom:10px;}
footer{margin-top:10px;font-size:13px;color:#777;}
</style>
</head>
<body>
<div class="container">
<h1>Online Blood Bank Management System</h1>
<h2>Login</h2>

<?php if ($message !== ""): ?>
<div class="message"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<form method="post">
<input type="email" name="email" placeholder="Email" required autofocus>
<input type="password" name="password" placeholder="Password" required>
<button type="submit">Login</button>
<button type="button" class="back-btn" onclick="window.location.href='index.php'">← Back</button>
</form>

<p>Don’t have an account? <a href="register.php">Register here</a></p>
<footer>&copy; <?= date("Y"); ?> Online Blood Bank Management System | Developed by Shoaib Iqbal</footer>
</div>
</body>
</html>
