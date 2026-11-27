<?php
session_start();
include("db.php");

// Agar session me registration data nahi hai, toh wapas bhej do
if (!isset($_SESSION['temp_reg'])) {
    header("Location: registeason.php");
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_otp = trim($_POST['otp'] ?? '');

    if (empty($user_otp)) {
        $error = "Please enter the OTP.";
    } elseif ($user_otp != $_SESSION['temp_reg']['otp']) {
        $error = "Invalid OTP. Please try again.";
    } else {
        // OTP Sahi hai, Data ko database me insert karo
        $data = $_SESSION['temp_reg'];
        $status = 'active';

        try {
            $sql = "INSERT INTO registration (fullname, username, email, phone, dob, zipcode, PASSWORD, gender, address, city, state, country, bio, profile_photo, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssssssssssssss", 
                $data['fullname'], $data['username'], $data['email'], $data['phone'], 
                $data['dob'], $data['zipcode'], $data['password'], $data['gender'], 
                $data['address'], $data['city'], $data['state'], $data['country'], 
                $data['bio'], $data['profile_photo'], $status
            );

            if ($stmt->execute()) {
                unset($_SESSION['temp_reg']); // Data clear kardo security ke liye
                header("Location: login.php?msg=success");
                exit();
            } else {
                $error = "DB Error: " . $conn->error;
            }
        } catch (mysqli_sql_exception $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP | Travel Booking</title>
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
        .glass-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 24px;
        }
        .input-field {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            text-align: center;
            font-size: 24px;
            letter-spacing: 10px;
            transition: all 0.3s ease;
        }
        .input-field:focus {
            background: rgba(255, 255, 255, 0.2);
            border-color: #818cf8;
            outline: none;
        }
        header { width: 100%; }
    </style>
</head>
<body class="flex flex-col items-center justify-between">
    <?php include('includes/header.php'); ?>

    <div class="w-full max-w-md px-4 mt-100 mb-auto">
        <div class="glass-card p-8 md:p-10 shadow-2xl text-center">
            <h2 class="text-3xl font-extrabold mb-2">Verify <span class="text-indigo-400">Email</span></h2>
            <p class="text-gray-300 text-sm mb-8">We've sent a 6-digit OTP to <b><?= htmlspecialchars($_SESSION['temp_reg']['email']) ?></b></p>

            <?php if (!empty($error)): ?>
                <div class="bg-red-500/20 border border-red-500 text-red-200 p-3 rounded-xl mb-6 text-sm font-semibold">
                    <?= $error ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <input type="text" name="otp" maxlength="6" required class="input-field w-full px-4 py-4 rounded-xl" placeholder="••••••" autocomplete="off">
                <button type="submit" class="w-full bg-white text-indigo-700 font-black py-4 rounded-2xl hover:bg-indigo-50 transition-all shadow-2xl text-lg uppercase tracking-widest">
                    Verify OTP
                </button>
            </form>
        </div>
    </div>
</body>
</html>