<?php
session_start();
include("../db.php");

// --- AUTO-UPDATE ADMINS TABLE FOR ROLES ---
$conn->query("CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('superadmin', 'staff') DEFAULT 'staff',
    status ENUM('active', 'blocked') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$check_col = $conn->query("SHOW COLUMNS FROM admins LIKE 'role'");
if($check_col && $check_col->num_rows == 0){
    $conn->query("ALTER TABLE admins ADD COLUMN role ENUM('superadmin', 'staff') DEFAULT 'superadmin', ADD COLUMN status ENUM('active', 'blocked') DEFAULT 'active'");
}

if(isset($_POST['login'])){
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password']; 

    $sql = "SELECT * FROM admins WHERE (username='$username' OR email='$username') AND password='$password' AND status='active'";
    $res = mysqli_query($conn, $sql);

    if(mysqli_num_rows($res) == 1){
        $row = mysqli_fetch_assoc($res);
        $_SESSION['admin_id'] = $row['id'];
        $_SESSION['admin_name'] = $row['fullname'];
        $_SESSION['admin_role'] = $row['role'];
        
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Invalid Username or Password!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Roboto', sans-serif; }
        body { min-height: 100vh; padding: 16px; display: flex; justify-content: center; align-items: center; background: linear-gradient(135deg, #6a11cb, #2575fc); }
        .login-container { background: rgba(255, 255, 255, 0.15); border-radius: 20px; padding: 40px 30px; width: 100%; max-width: 400px; backdrop-filter: blur(12px); border: 1px solid rgba(255,255,255,0.3); box-shadow: 0 8px 32px rgba(0,0,0,0.25); text-align: center; }
        .login-container h2 { color: #fff; margin-bottom: 25px; font-weight: 700; }
        .login-container input { width: 100%; padding: 12px 15px; margin: 10px 0; border-radius: 10px; border: 1px solid rgba(255,255,255,0.5); outline: none; font-size: 16px; background: rgba(255,255,255,0.2); color: #fff; }
        .login-container input::placeholder { color: rgba(255,255,255,0.7); }
        .password-wrapper { position: relative; margin: 10px 0; }
        .password-wrapper input { margin: 0; padding-right: 46px; }
        .toggle-password { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: transparent; border: none; color: rgba(255,255,255,0.85); cursor: pointer; font-size: 16px; padding: 4px 6px; display: inline-flex; align-items: center; justify-content: center; }
        .toggle-password:hover { color: #fff; }
        .login-btn { width: 100%; padding: 12px; margin-top: 15px; background: rgba(255,255,255,0.25); color: #fff; border: none; border-radius: 10px; font-size: 16px; font-weight: 500; cursor: pointer; transition: all 0.3s ease; }
        .login-btn:hover { background: rgba(255,255,255,0.4); }
        .error-message { color: #ff6b6b; margin-bottom: 15px; font-weight: 500; }
    </style>
</head>
<body>

<div class="login-container">
    <h2>Admin Login</h2>
    <?php if(isset($error)) echo '<div class="error-message">'.$error.'</div>'; ?>
    <form method="post">
        <input type="text" name="username" placeholder="Username or Email" required>
        <div class="password-wrapper">
            <input type="password" name="password" id="adminPassword" placeholder="Password" required>
            <button type="button" class="toggle-password" id="toggleAdminPwd" aria-label="Show password">
                <i class="fa-solid fa-eye"></i>
            </button>
        </div>
        <button type="submit" name="login" class="login-btn">Login</button>
    </form>
</div>

<script>
(function() {
    var pwd = document.getElementById('adminPassword');
    var btn = document.getElementById('toggleAdminPwd');
    if (pwd && btn) {
        btn.addEventListener('click', function() {
            var isHidden = pwd.type === 'password';
            pwd.type = isHidden ? 'text' : 'password';
            btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
            btn.innerHTML = isHidden ? '<i class="fa-solid fa-eye-slash"></i>' : '<i class="fa-solid fa-eye"></i>';
        });
    }
})();
</script>

</body>
</html>