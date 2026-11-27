<?php
session_start();
include("../db.php");

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// --- AUTO-UPDATE COLUMNS IF MISSING ---
$check_col = mysqli_query($conn, "SHOW COLUMNS FROM bookings LIKE 'total_price'");
if($check_col && mysqli_num_rows($check_col) == 0){
    mysqli_query($conn, "ALTER TABLE bookings ADD COLUMN travel_date DATE NULL, ADD COLUMN adults INT DEFAULT 1, ADD COLUMN children INT DEFAULT 0, ADD COLUMN total_price DECIMAL(10,2) DEFAULT 0, ADD COLUMN coupon_code VARCHAR(50) NULL, ADD COLUMN discount_amount DECIMAL(10,2) DEFAULT 0, ADD COLUMN payment_method VARCHAR(50) DEFAULT 'Pay on Arrival'");
}

// --- FILTER LOGIC ---
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01'); // Default: 1st of current month
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t'); // Default: Last day of current month
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

$where = "WHERE DATE(b.created_at) >= '$start_date' AND DATE(b.created_at) <= '$end_date'";

if ($status_filter !== 'all') {
    $where .= " AND b.status = '" . mysqli_real_escape_string($conn, $status_filter) . "'";
}

// --- FETCH REPORT DATA ---
$sql = "
    SELECT b.id, b.status, b.created_at as created_date, b.total_price, b.adults, b.children, b.coupon_code, b.discount_amount,
           p.title as package_title, p.price as base_price,
           u.fullname, u.email
    FROM bookings b
    JOIN packages p ON b.package_id = p.id
    JOIN registration u ON b.user_id = u.id
    $where
    ORDER BY created_date DESC
";
$res = mysqli_query($conn, $sql);

// --- CALCULATE SUMMARY ---
$total_bookings = 0;
$total_revenue = 0;
$confirmed_revenue = 0;
$total_discount = 0;

$report_data = [];
while ($row = mysqli_fetch_assoc($res)) {
    $report_data[] = $row;
    $total_bookings++;
    
    $actual_price = floatval($row['total_price'] > 0 ? $row['total_price'] : $row['base_price']);
    $discount = floatval($row['discount_amount'] ?? 0);
    
    $total_revenue += $actual_price;
    $total_discount += $discount;
    
    if (in_array(strtolower($row['status']), ['confirmed', 'booked', 'paid'])) {
        $confirmed_revenue += $actual_price;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Revenue & Booking Reports | Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafc; color: #334155; }
        .glass-card { background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 1); border-radius: 24px; box-shadow: 0 10px 30px -10px rgba(0, 0, 0, 0.05); }
        .input-field { background: white; border: 1px solid #e2e8f0; padding: 10px 15px; border-radius: 12px; outline: none; font-size: 13px; font-weight: 600;}
    </style>
</head>
<body class="flex h-screen overflow-hidden">

    <?php include("sidebar.php"); ?>

    <main class="flex-1 overflow-y-auto p-6 md:p-10">
        
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6 mb-8">
            <div>
                <h1 class="text-3xl font-black text-slate-900 tracking-tight">Financial <span class="text-indigo-600">Reports</span></h1>
                <p class="text-slate-400 font-bold text-xs uppercase tracking-[0.2em] mt-1">Analytics & Export</p>
            </div>
            
            <!-- Export Button -->
            <button onclick="exportTableToCSV('Revenue_Report_<?php echo $start_date; ?>_to_<?php echo $end_date; ?>.csv')" class="bg-emerald-500 text-white px-6 py-3 rounded-xl font-black shadow-lg shadow-emerald-200 hover:bg-emerald-600 transition flex items-center gap-2">
                <i class="fa-solid fa-file-excel"></i> Export CSV
            </button>
        </div>

        <!-- Filters -->
        <div class="glass-card p-6 mb-8">
            <form method="GET" action="" class="flex flex-wrap items-end gap-4">
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">From Date</label>
                    <input type="date" name="start_date" value="<?php echo $start_date; ?>" class="input-field">
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">To Date</label>
                    <input type="date" name="end_date" value="<?php echo $end_date; ?>" class="input-field">
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Booking Status</label>
                    <select name="status" class="input-field pr-8">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Statuses</option>
                        <option value="confirmed" <?php echo $status_filter == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="booked" <?php echo $status_filter == 'booked' ? 'selected' : ''; ?>>Booked</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                <button type="submit" class="bg-indigo-600 text-white px-8 py-3 rounded-xl font-bold shadow-md hover:bg-indigo-700 transition h-[45px]">Filter Data</button>
            </form>
        </div>

        <!-- Summary Metrics -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="glass-card p-6 border-b-4 border-indigo-500">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Generated Revenue</p>
                <h3 class="text-2xl font-black text-slate-800">₹<?php echo number_format($total_revenue); ?></h3>
            </div>
            <div class="glass-card p-6 border-b-4 border-emerald-500">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Confirmed Income</p>
                <h3 class="text-2xl font-black text-emerald-600">₹<?php echo number_format($confirmed_revenue); ?></h3>
            </div>
            <div class="glass-card p-6 border-b-4 border-blue-500">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Total Bookings</p>
                <h3 class="text-2xl font-black text-slate-800"><?php echo number_format($total_bookings); ?></h3>
            </div>
            <div class="glass-card p-6 border-b-4 border-rose-500">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Total Discounts</p>
                <h3 class="text-2xl font-black text-rose-500">₹<?php echo number_format($total_discount); ?></h3>
            </div>
        </div>

        <!-- Data Table -->
        <div class="glass-card overflow-hidden">
            <table class="w-full text-left border-collapse" id="reportTable">
                <thead class="bg-slate-50/50">
                    <tr class="text-[10px] font-black text-slate-400 uppercase tracking-widest border-b border-slate-100">
                        <th class="p-5">Date</th>
                        <th class="p-5">Ref ID</th>
                        <th class="p-5">Customer Info</th>
                        <th class="p-5">Package Name</th>
                        <th class="p-5">Promo Applied</th>
                        <th class="p-5 text-right">Amount (₹)</th>
                        <th class="p-5 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <?php if (count($report_data) > 0): foreach ($report_data as $row): ?>
                    <tr class="hover:bg-slate-50/50 transition-colors text-sm">
                        <td class="p-5 font-semibold text-slate-500"><?php echo date('d M Y', strtotime($row['created_date'])); ?></td>
                        <td class="p-5 font-black text-indigo-500">#<?php echo $row['id']; ?></td>
                        <td class="p-5"><p class="font-bold text-slate-800"><?php echo htmlspecialchars($row['fullname']); ?></p><p class="text-xs text-slate-400"><?php echo htmlspecialchars($row['email']); ?></p></td>
                        <td class="p-5 font-semibold text-slate-600"><?php echo htmlspecialchars($row['package_title']); ?> <br><span class="text-[10px] text-slate-400"><?php echo $row['adults']; ?> Adults, <?php echo $row['children']; ?> Child</span></td>
                        <td class="p-5"><span class="bg-slate-100 text-slate-500 px-2 py-1 rounded text-xs font-bold"><?php echo !empty($row['coupon_code']) ? htmlspecialchars($row['coupon_code']) : 'NONE'; ?></span></td>
                        <td class="p-5 text-right font-black text-slate-800"><?php echo number_format($row['total_price'] > 0 ? $row['total_price'] : $row['base_price']); ?></td>
                        <td class="p-5 text-center"><span class="px-2 py-1 rounded-lg text-[10px] font-black uppercase <?php echo (in_array(strtolower($row['status']), ['confirmed', 'booked'])) ? 'bg-emerald-100 text-emerald-600' : (strtolower($row['status']) == 'cancelled' ? 'bg-rose-100 text-rose-600' : 'bg-amber-100 text-amber-600'); ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="7" class="p-10 text-center text-slate-400 font-bold">No data found for the selected criteria.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <!-- Export CSV Script -->
    <script>
        function exportTableToCSV(filename) {
            var csv = [], rows = document.querySelectorAll("#reportTable tr");
            for (var i = 0; i < rows.length; i++) {
                var row = [], cols = rows[i].querySelectorAll("td, th");
                for (var j = 0; j < cols.length; j++) {
                    // Newlines ko " | " se replace karna aur quotes theek karna
                    var data = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, " | ").replace(/"/g, '""');
                    row.push('"' + data + '"');
                }
                csv.push(row.join(","));
            }
            var csvFile = new Blob(["\uFEFF" + csv.join("\n")], {type: "text/csv;charset=utf-8;"});
            var link = document.createElement("a"); link.download = filename; link.href = URL.createObjectURL(csvFile);
            link.style.display = "none"; document.body.appendChild(link); link.click(); document.body.removeChild(link);
        }
    </script>
</body>
</html>