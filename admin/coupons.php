<?php
session_start();
include("../db.php");

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Safety Check: Auto Create Table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) UNIQUE NOT NULL,
    discount_percent INT NOT NULL,
    max_discount DECIMAL(10,2) NOT NULL,
    expiry_date DATE NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active'
)");

// --- ACTION: DELETE ---
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM coupons WHERE id='$id'");
    header("Location: coupons.php?msg=deleted");
    exit();
}

// --- ACTION: TOGGLE STATUS ---
if (isset($_GET['toggle']) && isset($_GET['s'])) {
    $id = intval($_GET['toggle']);
    $new_status = $_GET['s'] === 'active' ? 'inactive' : 'active';
    mysqli_query($conn, "UPDATE coupons SET status='$new_status' WHERE id='$id'");
    header("Location: coupons.php?msg=status_updated");
    exit();
}

// --- ACTION: SAVE (ADD / EDIT) ---
if (isset($_POST['save_coupon'])) {
    $code = strtoupper(trim(mysqli_real_escape_string($conn, $_POST['code'])));
    $discount_percent = intval($_POST['discount_percent']);
    $max_discount = floatval($_POST['max_discount']);
    $expiry_date = mysqli_real_escape_string($conn, $_POST['expiry_date']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $c_id = intval($_POST['coupon_id']);

    if ($c_id > 0) {
        mysqli_query($conn, "UPDATE coupons SET code='$code', discount_percent=$discount_percent, max_discount=$max_discount, expiry_date='$expiry_date', status='$status' WHERE id=$c_id");
        header("Location: coupons.php?msg=updated");
    } else {
        mysqli_query($conn, "INSERT INTO coupons (code, discount_percent, max_discount, expiry_date, status) VALUES ('$code', $discount_percent, $max_discount, '$expiry_date', '$status')");
        header("Location: coupons.php?msg=added");
    }
    exit();
}

// --- FETCH FOR EDIT ---
$edit_data = null;
if (isset($_GET['edit'])) {
    $e_id = intval($_GET['edit']);
    $edit_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM coupons WHERE id=$e_id"));
}

// --- FETCH ALL ---
$coupons = mysqli_query($conn, "SELECT * FROM coupons ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Promo Codes | Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafc; color: #334155; }
        .glass-card { background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 1); border-radius: 24px; box-shadow: 0 10px 30px -10px rgba(0, 0, 0, 0.05); }
        .input-field { background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 12px; padding: 12px; width: 100%; outline: none; transition: 0.2s; font-size: 14px; font-weight: 600;}
        .input-field:focus { border-color: #6366f1; background: #fff; box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.05); }
        .label-text { font-size: 11px; font-weight: 800; text-transform: uppercase; color: #94a3b8; margin-bottom: 6px; display: block; }
    </style>
</head>
<body class="flex h-screen overflow-hidden">

    <?php include("sidebar.php"); ?>

    <main class="flex-1 overflow-y-auto p-6 md:p-10">
        
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6 mb-10">
            <div>
                <h1 class="text-3xl font-black text-slate-900 tracking-tight">Promo <span class="text-indigo-600">Codes</span></h1>
                <p class="text-slate-400 font-bold text-xs uppercase tracking-[0.2em] mt-1">Manage Discounts & Offers</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left Side: Form -->
            <div class="lg:col-span-1">
                <div class="glass-card p-6 border-t-4 border-t-indigo-500">
                    <h3 class="font-black text-lg mb-6"><?php echo $edit_data ? 'Update Coupon' : 'Create New Coupon'; ?></h3>
                    <form method="POST" action="">
                        <input type="hidden" name="coupon_id" value="<?php echo $edit_data['id'] ?? 0; ?>">
                        
                        <div class="mb-4">
                            <label class="label-text">Promo Code Name</label>
                            <input type="text" name="code" value="<?php echo $edit_data['code'] ?? ''; ?>" required placeholder="e.g., SUMMER50" class="input-field" style="text-transform: uppercase;">
                        </div>
                        
                        <div class="grid grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="label-text">Discount (%)</label>
                                <input type="number" name="discount_percent" value="<?php echo $edit_data['discount_percent'] ?? ''; ?>" min="1" max="100" required placeholder="50" class="input-field">
                            </div>
                            <div>
                                <label class="label-text">Max Cap (₹)</label>
                                <input type="number" name="max_discount" value="<?php echo $edit_data['max_discount'] ?? ''; ?>" min="1" required placeholder="5000" class="input-field">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="label-text">Valid Until</label>
                            <input type="date" name="expiry_date" value="<?php echo $edit_data['expiry_date'] ?? date('Y-m-d', strtotime('+30 days')); ?>" required class="input-field">
                        </div>

                        <div class="mb-6">
                            <label class="label-text">Status</label>
                            <select name="status" class="input-field">
                                <option value="active" <?php echo (isset($edit_data['status']) && $edit_data['status'] == 'active') ? 'selected' : ''; ?>>Active (Enabled)</option>
                                <option value="inactive" <?php echo (isset($edit_data['status']) && $edit_data['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive (Disabled)</option>
                            </select>
                        </div>

                        <button type="submit" name="save_coupon" class="w-full bg-indigo-600 text-white font-black py-3 rounded-xl hover:bg-indigo-700 transition-all shadow-lg shadow-indigo-200">
                            <?php echo $edit_data ? 'Update Coupon' : 'Generate Coupon'; ?>
                        </button>
                        
                        <?php if($edit_data): ?>
                            <a href="coupons.php" class="block text-center mt-3 text-xs font-bold text-slate-400 hover:text-slate-600">Cancel Edit</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- Right Side: Table -->
            <div class="lg:col-span-2">
                <div class="glass-card overflow-hidden">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-slate-50/50">
                            <tr class="text-[10px] font-black text-slate-400 uppercase tracking-widest border-b border-slate-100">
                                <th class="p-5">Code Details</th>
                                <th class="p-5">Discount</th>
                                <th class="p-5 text-center">Status</th>
                                <th class="p-5 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <?php while($row = mysqli_fetch_assoc($coupons)): 
                                $is_expired = (strtotime($row['expiry_date']) < strtotime(date('Y-m-d')));
                            ?>
                            <tr class="hover:bg-slate-50/50 transition-colors group">
                                <td class="p-5">
                                    <div class="font-black text-lg <?php echo $is_expired ? 'text-slate-400 line-through' : 'text-indigo-600'; ?>"><?php echo htmlspecialchars($row['code']); ?></div>
                                    <div class="text-[10px] font-bold text-slate-400 mt-1"><i class="fa-regular fa-clock"></i> Exp: <?php echo date('d M Y', strtotime($row['expiry_date'])); ?></div>
                                </td>
                                <td class="p-5">
                                    <span class="bg-emerald-50 text-emerald-600 px-2 py-1 rounded-lg text-xs font-black"><?php echo $row['discount_percent']; ?>% OFF</span>
                                    <div class="text-[10px] font-bold text-slate-400 mt-1">Upto ₹<?php echo number_format($row['max_discount']); ?></div>
                                </td>
                                <td class="p-5 text-center">
                                    <a href="coupons.php?toggle=<?php echo $row['id']; ?>&s=<?php echo $row['status']; ?>" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-[10px] font-black uppercase tracking-widest transition <?php echo ($row['status'] == 'active' && !$is_expired) ? 'bg-emerald-50 text-emerald-600 hover:bg-rose-50 hover:text-rose-600' : 'bg-slate-100 text-slate-400 hover:bg-emerald-50 hover:text-emerald-600'; ?>" title="Click to Toggle Status">
                                        <?php echo ($row['status'] == 'active' && !$is_expired) ? 'ACTIVE' : ($is_expired ? 'EXPIRED' : 'INACTIVE'); ?>
                                    </a>
                                </td>
                                <td class="p-5 text-center">
                                    <div class="flex justify-center items-center gap-2">
                                        <a href="coupons.php?edit=<?php echo $row['id']; ?>" class="w-8 h-8 flex items-center justify-center bg-blue-50 text-blue-500 rounded-lg hover:bg-blue-500 hover:text-white transition"><i class="fa-solid fa-pen-to-square"></i></a>
                                        <a href="coupons.php?delete=<?php echo $row['id']; ?>" onclick="return confirm('Permanently delete this promo code?')" class="w-8 h-8 flex items-center justify-center bg-rose-50 text-rose-500 rounded-lg hover:bg-rose-500 hover:text-white transition"><i class="fa-solid fa-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
    
    <script>
        const urlParams = new URLSearchParams(window.location.search);
        if(urlParams.get('msg') === 'added') Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Coupon created successfully!', showConfirmButton: false, timer: 3000 });
        if(urlParams.get('msg') === 'updated') Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Coupon updated!', showConfirmButton: false, timer: 3000 });
        if(urlParams.get('msg') === 'deleted') Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Coupon deleted!', showConfirmButton: false, timer: 3000 });
    </script>
</body>
</html>