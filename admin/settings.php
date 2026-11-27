<?php
session_start();
include("../db.php");

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";

// Update Settings
if (isset($_POST['update_settings'])) {
    $admin_upi_id = $conn->real_escape_string($_POST['admin_upi_id']);
    $skip_payment = isset($_POST['skip_payment']) ? '1' : '0';

    $conn->query("UPDATE settings SET setting_value='$admin_upi_id' WHERE setting_key='admin_upi_id'");
    $conn->query("UPDATE settings SET setting_value='$skip_payment' WHERE setting_key='skip_payment'");
    
    $message = "Settings Updated Successfully!";
}

// Fetch Current Settings
$settings_q = $conn->query("SELECT * FROM settings");
$sys_settings = [];
while($s = $settings_q->fetch_assoc()) {
    $sys_settings[$s['setting_key']] = $s['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Settings | Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafc; color: #334155; }
        .glass-card { background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 1); border-radius: 24px; box-shadow: 0 10px 30px -10px rgba(0, 0, 0, 0.05); }
        .input-field { background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 12px; padding: 12px; width: 100%; outline: none; transition: 0.2s; font-size: 14px; font-weight: 500;}
        .input-field:focus { border-color: #6366f1; background: #fff; box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.05); }
        .label-text { font-size: 11px; font-weight: 800; text-transform: uppercase; color: #94a3b8; margin-bottom: 6px; display: block; }
    </style>
</head>
<body class="flex h-screen overflow-hidden">

    <?php include("sidebar.php"); ?>

    <main class="flex-1 overflow-y-auto p-6 md:p-10">
        
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6 mb-10">
            <div>
                <h1 class="text-3xl font-black text-slate-900 tracking-tight">API & <span class="text-indigo-600">Settings</span></h1>
                <p class="text-slate-400 font-bold text-xs uppercase tracking-[0.2em] mt-1">Payment Gateway Configuration</p>
            </div>
        </div>

        <?php if($message): ?>
            <div class="bg-emerald-50 text-emerald-600 p-4 rounded-xl mb-6 font-bold border border-emerald-200">
                <i class="fa-solid fa-circle-check"></i> <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="glass-card p-8 max-w-3xl">
            <form method="POST" action="">
                <div class="mb-6">
                    <h3 class="font-black text-lg text-slate-800 mb-4 border-b pb-2"><i class="fa-solid fa-qrcode text-indigo-500 mr-2"></i> Manual QR & UPI Integration</h3>
                    
                    <label class="label-text mt-4">Admin UPI ID (Receiving Account)</label>
                    <input type="text" name="admin_upi_id" value="<?php echo htmlspecialchars($sys_settings['admin_upi_id'] ?? ''); ?>" placeholder="e.g. 9876543210@paytm" class="input-field mb-4">
                </div>

                <div class="mb-8 p-4 bg-amber-50 rounded-xl border border-amber-200">
                    <label class="flex items-center cursor-pointer">
                        <input type="checkbox" name="skip_payment" value="1" class="w-5 h-5 text-indigo-600 rounded" <?php echo (isset($sys_settings['skip_payment']) && $sys_settings['skip_payment'] == '1') ? 'checked' : ''; ?>>
                        <span class="ml-3 font-bold text-slate-800">Skip Payment (Test Mode)</span>
                    </label>
                    <p class="text-xs text-slate-500 mt-2 ml-8">If checked, the system will bypass the QR code payment screen and directly confirm the booking. Useful for testing.</p>
                </div>

                <button type="submit" name="update_settings" class="bg-indigo-600 text-white font-black py-3 px-8 rounded-xl hover:bg-indigo-700 transition shadow-lg shadow-indigo-200">Save Settings</button>
            </form>
        </div>
    </main>
</body>
</html>