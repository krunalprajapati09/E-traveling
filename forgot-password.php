<?php
session_start();
include("db.php");

if (isset($_GET['cancel'])) {
    unset($_SESSION['reset_step'], $_SESSION['reset_email'], $_SESSION['reset_otp']);
    header("Location: login.php");
    exit();
}

$error = "";
$success = "";
$step = $_SESSION['reset_step'] ?? 1;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // --- STEP 1: Email Send OTP ---
    if (isset($_POST['send_otp'])) {
        $email = trim($_POST['email']);
        
        $stmt = $conn->prepare("SELECT id, fullname FROM registration WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->bind_result($id, $fullname);
        
        if ($stmt->fetch()) {
            $otp = rand(100000, 999999);
            $_SESSION['reset_email'] = $email;
            $_SESSION['reset_otp'] = $otp;
            $_SESSION['reset_step'] = 2;

            // Send Email OTP
            $subject = "Password Reset OTP - Travel Booking";
            $message = "Hello $fullname,\n\nYour OTP for password reset is: $otp\n\nIf you didn't request this, please ignore this email.";
            $headers = "From: no-reply@travelbooking.com\r\n";
            $headers .= "Reply-To: no-reply@travelbooking.com\r\n";
            
            @mail($email, $subject, $message, $headers);

            header("Location: forgot-password.php");
            exit();
        } else {
            $error = "Email address not found in our records.";
        }
        $stmt->close();
    } 
    // --- STEP 2: Verify OTP ---
    elseif (isset($_POST['verify_otp'])) {
        $user_otp = trim($_POST['otp']);
        if ($user_otp == $_SESSION['reset_otp']) {
            $_SESSION['reset_step'] = 3;
            header("Location: forgot-password.php");
            exit();
        } else {
            $error = "Invalid OTP. Please try again.";
        }
    } 
    // --- STEP 3: Reset Password ---
    elseif (isset($_POST['reset_password'])) {
        $pass1 = $_POST['password'];
        $pass2 = $_POST['confirm_password'];
        
        if (strlen($pass1) < 6) {
            $error = "Password must be at least 6 characters long.";
        } elseif ($pass1 !== $pass2) {
            $error = "Passwords do not match.";
        } else {
            // Secure Password Hashing
            $hashed_password = password_hash($pass1, PASSWORD_DEFAULT);
            $email = $_SESSION['reset_email'];
            
            $stmt = $conn->prepare("UPDATE registration SET password=? WHERE email=?");
            $stmt->bind_param("ss", $hashed_password, $email);
            
            if ($stmt->execute()) {
                unset($_SESSION['reset_step'], $_SESSION['reset_email'], $_SESSION['reset_otp']);
                $success = "Password has been reset successfully. Redirecting to login...";
                header("Refresh:3; url=login.php");
            } else {
                $error = "Error updating password. Please try again later.";
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | Travel Booking</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.51), rgba(0, 0, 0, 0.52)), 
                        url('img/hero-bg.jpg') no-repeat center center scroll;
            background-size: cover;
            min-height: 100vh;
            color: #fff;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .glass-card { background: rgba(255, 255, 255, 0.08); backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.15); border-radius: 24px; }
        .input-field { background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.2); color: white; transition: all 0.3s ease; }
        .input-field:focus { background: rgba(255, 255, 255, 0.2); border-color: #818cf8; outline: none; }
        header { width: 100%; }
    </style>
</head>
<body class="flex flex-col items-center justify-between">
    <?php include('includes/header.php'); ?>
    <div class="w-full max-w-md px-4 mt-100 mb-auto">
        <div class="glass-card p-8 md:p-10 shadow-2xl text-center">
            <?php if ($success): ?>
                <div class="inline-flex items-center justify-center w-20 h-20 bg-emerald-500 rounded-full mb-6 shadow-[0_0_20px_rgba(16,185,129,0.5)]">
                    <i class="fa-solid fa-check text-4xl text-white"></i>
                </div>
                <h2 class="text-3xl font-extrabold mb-4">Password <span class="text-emerald-400">Reset!</span></h2>
                <div class="bg-emerald-500/20 border border-emerald-500 text-emerald-200 p-4 rounded-xl text-sm font-semibold"><?= htmlspecialchars($success) ?></div>
            <?php else: ?>
            <?php if ($error): ?><div class="bg-red-500/20 border border-red-500 text-red-200 p-3 rounded-xl mb-6 text-sm font-semibold"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <?php if ($step == 1): ?>
                <h2 class="text-3xl font-extrabold mb-2">Forgot <span class="text-indigo-400">Password?</span></h2>
                <p class="text-gray-300 text-sm mb-8">Enter your registered email to receive an OTP.</p>
                <form method="POST" class="space-y-6"><input type="email" name="email" required class="input-field w-full px-4 py-3 rounded-xl text-left" placeholder="Enter your email" autocomplete="off"><button type="submit" name="send_otp" class="w-full bg-white text-indigo-700 font-black py-3 rounded-2xl hover:bg-indigo-50 transition-all shadow-xl text-lg uppercase tracking-widest">Send OTP</button></form>
                <div class="mt-6"><a href="login.php" class="text-indigo-300 hover:text-white text-sm underline">Back to Login</a></div>
            <?php elseif ($step == 2): ?>
                <h2 class="text-3xl font-extrabold mb-2">Verify <span class="text-indigo-400">OTP</span></h2>
                <p class="text-gray-300 text-sm mb-8">We've sent a 6-digit OTP to <br><b><?= htmlspecialchars($_SESSION['reset_email']) ?></b></p>
                
                <!-- LOCALHOST TESTING BYPASS -->
                <div class="bg-blue-500/20 border border-blue-500 text-blue-200 p-3 rounded-xl mb-6 text-sm font-semibold">
                    🔧 Testing Mode: Your OTP is <b><?= htmlspecialchars($_SESSION['reset_otp']) ?></b>
                </div>

                <form method="POST" class="space-y-6"><input type="text" name="otp" maxlength="6" required class="input-field w-full px-4 py-4 rounded-xl text-center text-2xl tracking-[10px]" placeholder="••••••" autocomplete="off"><button type="submit" name="verify_otp" class="w-full bg-white text-indigo-700 font-black py-3 rounded-2xl hover:bg-indigo-50 transition-all shadow-xl text-lg uppercase tracking-widest">Verify OTP</button></form>
                <div class="mt-6 flex justify-between px-2">
                    <form method="POST" class="inline"><input type="hidden" name="email" value="<?= htmlspecialchars($_SESSION['reset_email']) ?>"><button type="submit" name="send_otp" class="text-indigo-300 hover:text-white text-sm underline bg-transparent border-none cursor-pointer">Resend OTP</button></form>
                    <a href="forgot-password.php?cancel=1" class="text-red-400 hover:text-red-300 text-sm underline">Cancel</a>
                </div>
            <?php elseif ($step == 3): ?>
                <h2 class="text-3xl font-extrabold mb-2">New <span class="text-indigo-400">Password</span></h2>
                <p class="text-gray-300 text-sm mb-8">Create a new secure password for your account.</p>
                <form method="POST" class="space-y-6"><input type="password" name="password" required class="input-field w-full px-4 py-3 rounded-xl text-left" placeholder="New Password (min 6 chars)"><input type="password" name="confirm_password" required class="input-field w-full px-4 py-3 rounded-xl text-left" placeholder="Confirm Password"><button type="submit" name="reset_password" class="w-full bg-white text-indigo-700 font-black py-3 rounded-2xl hover:bg-indigo-50 transition-all shadow-xl text-lg uppercase tracking-widest">Reset Password</button></form>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
