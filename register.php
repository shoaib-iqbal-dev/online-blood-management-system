<?php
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
$username = "root";
$password = "";
$dbname = "blood_bank_system";


$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$message = "";
$redirect = false;

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["role"])) {

    $role = strtolower($_POST["role"]); // always lowercase
    $email = trim($_POST["email"]);
    $password_raw = trim($_POST["password"]); // store plain text
    $phone = trim($_POST["phone"] ?? "");
    $address = trim($_POST["address"] ?? "");

    // Determine name based on role
    if ($role === "admin") {
        $name = trim($_POST["name"]); // bank name as user name
        $bank_name = $name;
        $location = $address; // address field used as location
        $contact = $phone;    // phone field used as contact
    } elseif ($role === "hospital") {
        $name = trim($_POST["hospital_name"]);
        $location = $address;
        $contact = $phone;
    } else {
        $name = trim($_POST["name"]); // donors and recipients
    }

    // Check if email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $existing = $stmt->get_result();

    if ($existing->num_rows > 0) {
        $message = "⚠️ Email already registered. Please login.";
    } else {

        // Insert into users table (plain text password)
        $stmt = $conn->prepare(
            "INSERT INTO users (name, email, password, role, phone, address) 
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("ssssss", $name, $email, $password_raw, $role, $phone, $address);
        $stmt->execute();
        $user_id = $stmt->insert_id;

        // Insert into role-specific tables
        if ($role === "donor") {
            $blood_type = $_POST["blood_type"];
            $stmt = $conn->prepare(
                "INSERT INTO donors (user_id, blood_type) VALUES (?, ?)"
            );
            $stmt->bind_param("is", $user_id, $blood_type);
            $stmt->execute();

        } elseif ($role === "recipient") {
            $stmt = $conn->prepare(
                "INSERT INTO recipients (user_id) VALUES (?)"
            );
            $stmt->bind_param("i", $user_id);
            $stmt->execute();

        } elseif ($role === "hospital") {
            $stmt = $conn->prepare(
                "INSERT INTO hospitals (user_id, hospital_name, location, contact)
                 VALUES (?, ?, ?, ?)"
            );
            $stmt->bind_param("isss", $user_id, $name, $location, $contact);
            $stmt->execute();

        } elseif ($role === "admin") {
            $stmt = $conn->prepare(
                "INSERT INTO blood_banks (admin_id, bank_name, location, contact)
                 VALUES (?, ?, ?, ?)"
            );
            $stmt->bind_param("isss", $user_id, $bank_name, $location, $contact);
            $stmt->execute();
        }

        $message = "✅ Registration successful! Redirecting to login...";
        $redirect = true;
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register - Blood Bank System</title>
<style>
    *{margin:0;padding:0;box-sizing:border-box;}
    body{
      font-family:'Poppins',sans-serif;
      background:linear-gradient(135deg,#b31217 0%,#e52d27 100%);
      display:flex;
      flex-direction:column;
      align-items:center;
      justify-content:center;
      min-height:100vh;
      color:#333;
      padding:20px;
    }
    .container{
      background:#fff;
      padding:40px 30px;
      border-radius:18px;
      width:100%;
      max-width:420px;
      box-shadow:0 10px 35px rgba(0,0,0,0.15);
      text-align:center;
	  padding-bottom: 20px;
    }
    h2{color:#b31217;margin-bottom:20px;}
    .role-selection button{
      width:100%;
      background:linear-gradient(90deg,#b31217,#e52d27);
      color:#fff;
      border:none;
      padding:12px;
      margin:10px 0;
      border-radius:8px;
      cursor:pointer;
      transition:0.3s;
      font-weight:600;
    }
    .role-selection button:hover{opacity:0.9;transform:scale(1.03);}
    form{display:none;flex-direction:column;}
    input,select,textarea{
      width:100%;
      padding:12px;
      margin:8px 0;
      border:1px solid #ddd;
      border-radius:8px;
    }

    button.submit-btn{
      background:linear-gradient(90deg,#b31217,#e52d27);
      color:#fff;
      border:none;
      padding:12px;
      border-radius:8px;
      font-weight:600;
      cursor:pointer;
      margin-top:10px;
    }

    button.back-btn{
      background:#ccc;
      color:#333;
      padding:10px;
      border:none;
      border-radius:8px;
      cursor:pointer;
      margin-top:10px;
	  margin-bottom:10px;
    }

    .message{margin-bottom:10px;font-weight:500;color:#e52d27;}
    .success{color:green;}

    #spinnerOverlay{
      position:fixed;top:0;left:0;width:100%;height:100%;
      background:rgba(255,255,255,0.9);
      display:none;align-items:center;justify-content:center;
      flex-direction:column;z-index:9999;
    }
    .spinner{
      border:5px solid #f3f3f3;
      border-top:5px solid #b31217;
      border-radius:50%;width:60px;height:60px;
      animation:spin 1s linear infinite;margin-bottom:15px;
    }
    @keyframes spin{100%{transform:rotate(360deg);}}
	    
	footer {
      margin-top: 10px;
      font-size: 13px;
      color: #777;
    }
</style>
<?php if ($redirect): ?>
<script>
document.addEventListener("DOMContentLoaded", function(){
    document.getElementById("spinnerOverlay").style.display = "flex";
    setTimeout(() => window.location.href = "login.php", 3000);
});
</script>
<?php endif; ?>
</head>
<body>

<div id="spinnerOverlay">
    <div class="spinner"></div>
    <p style="color:#b31217;font-weight:600;">Registering... Please wait</p>
</div>

<div class="container">
  <h2>Register As</h2>

  <?php if (!empty($message)): ?>
    <p class="<?php echo $redirect ? 'message success' : 'message'; ?>"><?= $message ?></p>
  <?php endif; ?>

  <div class="role-selection" id="roleSelect">
    <button onclick="showForm('donor')">Donor</button>
    <button onclick="showForm('recipient')">Recipient</button>
    <button onclick="showForm('hospital')">Hospital</button>
    <button onclick="showForm('admin')">Blood Bank</button>
    <button class="back-btn" onclick="window.location.href='index.php'">← Back</button>
  </div>

  <!-- DONOR -->
  <form method="POST" id="donorForm">
    <h2>Donor</h2>
    <input type="hidden" name="role" value="donor">
    <input type="text" name="name" placeholder="Full Name" required>
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password" required>
    <input type="text" name="phone" placeholder="Phone Number">
     <!-- CITY DROPDOWN ADDED -->
    <select name="address" required>
        <option value="">Select a City</option>
        <?php
        include "cities.php"; // adjust path
        foreach($cities as $province => $provinceCities){
            echo "<optgroup label=\"$province\">";
            foreach($provinceCities as $cityName){
                echo "<option value=\"$cityName\">$cityName</option>";
            }
            echo "</optgroup>";
        }
        ?>
    </select>
    <select name="blood_type" required>
        <option value="">Select Blood Type</option>
        <option>A+</option><option>A-</option><option>B+</option><option>B-</option>
        <option>AB+</option><option>AB-</option><option>O+</option><option>O-</option>
    </select>
    <button class="submit-btn">Register</button>
    <button type="button" class="back-btn" onclick="goBack()">← Back</button>
  </form>

  <!-- RECIPIENT -->
  <form method="POST" id="recipientForm">
    <h2>Recipient</h2>
    <input type="hidden" name="role" value="recipient">
    <input type="text" name="name" placeholder="Full Name" required>
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password" required>
    <input type="text" name="phone" placeholder="Phone Number">
     <!-- CITY DROPDOWN ADDED -->
    <select name="address"  required>
        <option value="">Select a City</option>
        <?php
        include "cities.php"; // adjust path
        foreach($cities as $province => $provinceCities){
            echo "<optgroup label=\"$province\">";
            foreach($provinceCities as $cityName){
                echo "<option value=\"$cityName\">$cityName</option>";
            }
            echo "</optgroup>";
        }
        ?>
    </select>
    <button class="submit-btn">Register</button>
    <button type="button" class="back-btn" onclick="goBack()">← Back</button>
  </form>

  <!-- HOSPITAL -->
  <form method="POST" id="hospitalForm">
    <h2>Hospital</h2>
    <input type="hidden" name="role" value="hospital">
    <input type="email" name="email" placeholder="Hospital Email" required>
    <input type="password" name="password" placeholder="Password" required>
    <input type="text" name="hospital_name" placeholder="Hospital Name" required>
     <!-- CITY DROPDOWN ADDED -->
    <select name="address"  required>
        <option value="">Select a City</option>
        <?php
        include "cities.php"; // adjust path
        foreach($cities as $province => $provinceCities){
            echo "<optgroup label=\"$province\">";
            foreach($provinceCities as $cityName){
                echo "<option value=\"$cityName\">$cityName</option>";
            }
            echo "</optgroup>";
        }
        ?>
    </select>
    <input type="text" name="phone" placeholder="Contact Number" required>
    <button class="submit-btn">Register</button>
    <button type="button" class="back-btn" onclick="goBack()">← Back</button>
  </form>

  <!-- BLOOD BANK ADMIN -->
  <form method="POST" id="adminForm">
    <h2>Blood Bank</h2>
    <input type="hidden" name="role" value="admin">
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password" required>
    <input type="text" name="name" placeholder="Blood Bank Name" required>
     <!-- CITY DROPDOWN ADDED -->
    <select name="address"  required>
        <option value="">Select a City</option>
        <?php
        include "cities.php"; // adjust path
        foreach($cities as $province => $provinceCities){
            echo "<optgroup label=\"$province\">";
            foreach($provinceCities as $cityName){
                echo "<option value=\"$cityName\">$cityName</option>";
            }
            echo "</optgroup>";
        }
        ?>
    </select>
    <input type="text" name="phone" placeholder="Contact Number" required>
    <button class="submit-btn">Register</button>
    <button type="button" class="back-btn" onclick="goBack()">← Back</button>
  </form>

  <p>Already have an account? <a href="login.php">Login</a></p>
  <footer>&copy; <?= date("Y"); ?> Online Blood Bank Management System | Developed by Shoaib Iqbal</footer>
</div>

<script>
function showForm(role){
  document.getElementById("roleSelect").style.display = "none";
  document.getElementById(role + "Form").style.display = "flex";
}
function goBack(){
  document.querySelectorAll("form").forEach(f => f.style.display = "none");
  document.getElementById("roleSelect").style.display = "block";
}
</script>

</body>
</html>
