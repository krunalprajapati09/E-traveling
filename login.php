<?php
session_start();

/* अगर user पहले से login है तो profile page पर भेजो */

if (isset($_SESSION['user_id'])) {
    header("Location: profile.php");
    exit();
}

/* DATABASE CONNECTION */
include("db.php");


/* CREATE TABLE registration */

$conn->query("CREATE TABLE IF NOT EXISTS registration (
id INT(11) AUTO_INCREMENT PRIMARY KEY,
fullname VARCHAR(255) NOT NULL,
username VARCHAR(100) NOT NULL UNIQUE,
email VARCHAR(100) NOT NULL UNIQUE,
phone VARCHAR(15) NOT NULL,
dob DATE NOT NULL,
zipcode VARCHAR(10) NOT NULL,
gender VARCHAR(10) NOT NULL,
address TEXT NOT NULL,
city VARCHAR(100) NOT NULL,
state VARCHAR(100) NOT NULL,
country VARCHAR(100) NOT NULL,
marital VARCHAR(20) NOT NULL,
bio TEXT,
password VARCHAR(255) NOT NULL,
role ENUM('user', 'admin') DEFAULT 'user',
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");


/* CREATE TABLE packages */

$conn->query("CREATE TABLE IF NOT EXISTS packages (
id INT AUTO_INCREMENT PRIMARY KEY,
title VARCHAR(255),
description TEXT,
location VARCHAR(255),
destination VARCHAR(255),
start_date DATE,
end_date DATE,
time_schedule VARCHAR(255),
price DECIMAL(10,2),
image VARCHAR(255)
)");


/* CREATE TABLE bookings */

$conn->query("CREATE TABLE IF NOT EXISTS bookings (
id INT AUTO_INCREMENT PRIMARY KEY,
package_id INT,
user_id INT,
status VARCHAR(50),
booking_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE CASCADE,
FOREIGN KEY (user_id) REFERENCES registration(id) ON DELETE CASCADE
)");

$message = "";


/* LOGIN SYSTEM */

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['email'], $_POST['password'])) {

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, fullname, password, role, two_factor_enabled FROM registration WHERE email=?");

    $stmt->bind_param("s", $email);

    $stmt->execute();

    $stmt->bind_result($id, $fullname, $db_password, $role, $two_factor_enabled);

    if ($stmt->fetch()) {

        // Support both old plain text and new hashed passwords
        if ($password === $db_password || password_verify($password, $db_password)) {
            
            if ($role === 'user' && $two_factor_enabled === '1') {
                $otp = rand(100000, 999999);
                $_SESSION['pending_2fa_user'] = $id;
                $_SESSION['pending_2fa_name'] = $fullname;
                $_SESSION['pending_2fa_otp'] = $otp;

                // Send Email OTP
                $subject = "Your 2FA Login OTP - Travel Booking";
                $message = "Hello $fullname,\n\nYour OTP for secure login is: $otp\n\nPlease do not share this with anyone.";
                $headers = "From: no-reply@travelbooking.com\r\n";
                $headers .= "Reply-To: no-reply@travelbooking.com\r\n";
                @mail($email, $subject, $message, $headers);

                header("Location: verify-2fa.php");
                exit();
            }

            $_SESSION['fullname'] = $fullname;

            if ($role === 'admin') {
                $_SESSION['admin_id'] = $id;
                header("Location: admin/dashboard.php");
            } else {
                $_SESSION['user_id'] = $id;
                header("Location: profile.php");
            }
            exit();
        } else {
            $message = "Incorrect password.";
        }
    } else {
        $message = "Email not found.";
    }

    $stmt->close();
}

$conn->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="shortcut icon" href="img/fav.png">

    <title>Login | TravelCore</title>

    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            background: linear-gradient(rgba(6, 11, 20, 0.72), rgba(6, 11, 20, 0.82)), url(img/hero-bg.jpg) center/cover no-repeat;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            font-family: "Poppins", sans-serif;
            display: flex;
            flex-direction: column;
            color: #fff;
            overflow-x: hidden;
        }
        main {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }

        .login-box {
            width: 100%;
            max-width: 440px;
            padding: 36px 30px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.16);
            border-radius: 18px;
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.45);
            color: #fff;
            text-align: center;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        h2 {
            margin-bottom: 20px;
            font-size: 26px;
        }



        .login-box input {
            border: 1px solid #ccc;
            background: #ffffffa3;
            width: 100%;
            padding: 12px;
            margin: 12px 0;
            border: none;
            border-radius: 8px;
            outline: none;
            font-size: 15px;
            transition: 0.3s;
        }

        .btn {
            margin-top: 15px;
            padding: 12px 35px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            transition: 0.3s ease-in-out;
        }

        .btn-login {
            background: #8cc9e53d;
            color: #fff;
        }

        .btn-login:hover {
            background: #17a3e4;
            color: #fff;
            transition: 1s;
        }

        .btn-logout {
            background: linear-gradient(135deg, crimson, darkred);
            color: #fff;
        }

        .btn-logout:hover {
            background: linear-gradient(135deg, darkred, crimson);
            transform: scale(1.1);
            box-shadow: 0 0 15px crimson;
        }

        .error {
            color: #ff6b6b;
            font-size: 14px;
            margin-bottom: 10px;
            text-shadow: 0 0 5px #ff4444;
            animation: shake 0.4s ease;
        }

        @keyframes shake {
            0% {
                transform: translateX(0);
            }

            25% {
                transform: translateX(-5px);
            }

            50% {
                transform: translateX(5px);
            }

            75% {
                transform: translateX(-5px);
            }

            100% {
                transform: translateX(0);
            }
        }
    </style>

</head>

<body>

    <?php include('includes/header.php'); ?>

    <main>

        <div class="login-box">

            <h2>Login</h2>

            <?php if ($message): ?>
                <div class="error"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <form method="POST" autocomplete="off">

                <input type="email" name="email" placeholder="Enter your email" required>

                <input type="password" name="password" placeholder="Enter your password" required>

                <button type="submit" class="btn btn-login">Login</button>

                <a href="registeason.php" class="btn btn-login" style="text-decoration:none;line-height:1.6;">
                    Register
                </a>
                
                <div style="margin-top: 15px;">
                    <a href="forgot-password.php" style="color: #fff; font-size: 14px; text-decoration: underline;">Forgot Password?</a>
                </div>

            </form>

        </div>

    </main>

    <?php include('includes/footer.php'); ?>

</body>

</html>