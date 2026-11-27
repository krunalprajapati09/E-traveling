<?php
session_start();

if (!isset($_SESSION['pending_2fa_user'])) {
    header("Location: login.php");
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_otp = trim($_POST['otp'] ?? '');

    if (empty($user_otp)) {
        $error = "Please enter the OTP.";
    } elseif ($user_otp != $_SESSION['pending_2fa_otp']) {
        $error = "Invalid OTP. Please try again.";
    } else {
        // OTP Correct - Login Successful
        $_SESSION['user_id'] = $_SESSION['pending_2fa_user'];
        $_SESSION['fullname'] = $_SESSION['pending_2fa_name'];
        
        unset($_SESSION['pending_2fa_user'], $_SESSION['pending_2fa_name'], $_SESSION['pending_2fa_otp']);
        
        header("Location: profile.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>2FA Verification | Travel Booking</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: linear-gradient(rgba(0, 0, 0, 0.51), rgba(0, 0, 0, 0.52)), url('img/hero-bg.jpg') no-repeat center center scroll; background-size: cover; min-height: 100vh; color: #fff; font-family: 'Plus Jakarta Sans', sans-serif; }
        .glass-card { background: rgba(255, 255, 255, 0.08); backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.15); border-radius: 24px; }
        .input-field { background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.2); color: white; text-align: center; font-size: 24px; letter-spacing: 10px; transition: all 0.3s ease; }
        .input-field:focus { background: rgba(255, 255, 255, 0.2); border-color: #818cf8; outline: none; }
        header { width: 100%; }
    </style>
</head>
<body class="flex flex-col items-center justify-between">
    <?php include('includes/header.php'); ?>

    <div class="w-full max-w-md px-4 mt-100 mb-auto">
        <div class="glass-card p-8 md:p-10 shadow-2xl text-center">
            <h2 class="text-3xl font-extrabold mb-2">Secure <span class="text-indigo-400">Login</span></h2>
            <p class="text-gray-300 text-sm mb-8">We've sent a 6-digit 2FA OTP to your registered email.</p>

            <?php if (!empty($error)): ?><div class="bg-red-500/20 border border-red-500 text-red-200 p-3 rounded-xl mb-6 text-sm font-semibold"><?= $error ?></div><?php endif; ?>

            <!-- LOCALHOST TESTING BYPASS -->
            <div class="bg-blue-500/20 border border-blue-500 text-blue-200 p-3 rounded-xl mb-6 text-sm font-semibold">
                🔧 Testing Mode: Your OTP is <b><?= htmlspecialchars($_SESSION['pending_2fa_otp']) ?></b>
            </div>

            <form method="POST" class="space-y-6">
                <input type="text" name="otp" maxlength="6" required class="input-field w-full px-4 py-4 rounded-xl" placeholder="••••••" autocomplete="off">
                <button type="submit" class="w-full bg-white text-indigo-700 font-black py-4 rounded-2xl hover:bg-indigo-50 transition-all shadow-2xl text-lg uppercase tracking-widest">Verify & Login</button>
            </form>
            <div class="mt-6"><a href="login.php" class="text-indigo-300 hover:text-white text-sm underline">Cancel Login</a></div>
        </div>
    </div>
</body>
</html>