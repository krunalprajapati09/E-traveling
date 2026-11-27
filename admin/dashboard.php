<?php
session_start();
include("../db.php");

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// =====================================================
// FIX: Ensure bookings ENUM has all statuses
// =====================================================
mysqli_query($conn, "ALTER TABLE bookings MODIFY COLUMN status ENUM('booked','confirmed','pending','cancelled','completed') DEFAULT 'pending'");

// --- AUTO-UPDATE COLUMNS IF MISSING ---
$cols_to_check = [
    'total_price'     => "ADD COLUMN total_price DECIMAL(10,2) DEFAULT 0",
    'travel_date'     => "ADD COLUMN travel_date DATE NULL",
    'adults'          => "ADD COLUMN adults INT DEFAULT 1",
    'children'        => "ADD COLUMN children INT DEFAULT 0",
    'coupon_code'     => "ADD COLUMN coupon_code VARCHAR(50) NULL",
    'discount_amount' => "ADD COLUMN discount_amount DECIMAL(10,2) DEFAULT 0",
    'payment_method'  => "ADD COLUMN payment_method VARCHAR(50) DEFAULT 'Pay on Arrival'",
    'payment_status'  => "ADD COLUMN payment_status VARCHAR(50) DEFAULT 'Pending'",
];
foreach ($cols_to_check as $col => $alter) {
    $chk = mysqli_query($conn, "SHOW COLUMNS FROM bookings LIKE '$col'");
    if ($chk && mysqli_num_rows($chk) == 0) {
        mysqli_query($conn, "ALTER TABLE bookings $alter");
    }
}

// =====================================================
// STAT CARDS DATA
// =====================================================
$packages_count     = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM packages"))[0]    ?? 0;
$users_count        = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM registration"))[0] ?? 0;
$reviews_count      = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM reviews"))[0]      ?? 0;
$pending_bookings   = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM bookings WHERE status = 'pending'"))[0]              ?? 0;
$confirmed_bookings = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM bookings WHERE status IN ('confirmed','booked')"))[0] ?? 0;
$cancelled_bookings = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM bookings WHERE status = 'cancelled'"))[0]            ?? 0;
$completed_bookings = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM bookings WHERE status = 'completed'"))[0]            ?? 0;
$active_bookings    = $pending_bookings + $confirmed_bookings;

// Revenue amounts
$confirmed_amt = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COALESCE(SUM(IF(b.total_price > 0, b.total_price, p.price)), 0) as total
     FROM bookings b JOIN packages p ON b.package_id = p.id
     WHERE b.payment_status = 'Paid' AND b.status NOT IN ('cancelled')"
))['total'] ?? 0;

$pending_amt = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COALESCE(SUM(IF(b.total_price > 0, b.total_price, p.price)), 0) as total
     FROM bookings b JOIN packages p ON b.package_id = p.id
     WHERE b.payment_status != 'Paid' AND b.status NOT IN ('cancelled')"
))['total'] ?? 0;

// =====================================================
// CHART 1: Monthly Booking Trend (Line) - Last 6 months
// =====================================================
$sales_trend = mysqli_query($conn,
    "SELECT DATE_FORMAT(created_at, '%b') as month,
            COUNT(id) as count
     FROM bookings
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
     GROUP BY DATE_FORMAT(created_at, '%Y-%m')
     ORDER BY MIN(created_at) ASC"
);
$months = []; $sales_data = [];
while ($row = mysqli_fetch_assoc($sales_trend)) {
    $months[]     = $row['month'];
    $sales_data[] = intval($row['count']);
}
if (empty($months)) { $months = ['No Data']; $sales_data = [0]; }

// =====================================================
// CHART 2: Top 5 Packages (Horizontal Bar)
// =====================================================
$popular_pkg = mysqli_query($conn,
    "SELECT p.title, COUNT(b.id) as count
     FROM bookings b JOIN packages p ON b.package_id = p.id
     WHERE b.status NOT IN ('cancelled')
     GROUP BY b.package_id ORDER BY count DESC LIMIT 5"
);
$pkg_titles = []; $pkg_counts = [];
while ($row = mysqli_fetch_assoc($popular_pkg)) {
    $t = mb_strlen($row['title']) > 18 ? mb_substr($row['title'], 0, 16) . '…' : $row['title'];
    $pkg_titles[] = $t;
    $pkg_counts[] = intval($row['count']);
}
if (empty($pkg_titles)) { $pkg_titles = ['No Data']; $pkg_counts = [0]; }

// =====================================================
// CHART 3: Rating Distribution (Polar Area)
// =====================================================
$ratings_query = mysqli_query($conn, "SELECT rating, COUNT(*) as count FROM reviews GROUP BY rating ORDER BY rating DESC");
$rating_labels = []; $rating_values = [];
while ($row = mysqli_fetch_assoc($ratings_query)) {
    $rating_labels[] = $row['rating'] . ' ★';
    $rating_values[] = intval($row['count']);
}
if (empty($rating_labels)) { $rating_labels = ['No Reviews']; $rating_values = [0]; }

// =====================================================
// CHART 4: Monthly User Registrations (Bar)
// =====================================================
$users_trend = mysqli_query($conn,
    "SELECT DATE_FORMAT(created_at, '%b') as month, COUNT(id) as count
     FROM registration
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
     GROUP BY DATE_FORMAT(created_at, '%Y-%m')
     ORDER BY MIN(created_at) ASC"
);
$user_months = []; $user_counts = [];
while ($row = mysqli_fetch_assoc($users_trend)) {
    $user_months[] = $row['month'] ?: 'N/A';
    $user_counts[] = intval($row['count']);
}
if (empty($user_months)) { $user_months = ['No Data']; $user_counts = [0]; }

// =====================================================
// CHART 5: Booking Status Distribution (Pie)
// =====================================================
$status_labels = ['Pending', 'Confirmed', 'Cancelled', 'Completed'];
$status_counts = [$pending_bookings, $confirmed_bookings, $cancelled_bookings, $completed_bookings];

// =====================================================
// CHART 6: Booking Time of Day (Radar)
// =====================================================
$time_query = mysqli_query($conn,
    "SELECT
        SUM(CASE WHEN HOUR(created_at) BETWEEN 6  AND 11 THEN 1 ELSE 0 END) as morning,
        SUM(CASE WHEN HOUR(created_at) BETWEEN 12 AND 16 THEN 1 ELSE 0 END) as afternoon,
        SUM(CASE WHEN HOUR(created_at) BETWEEN 17 AND 20 THEN 1 ELSE 0 END) as evening,
        SUM(CASE WHEN HOUR(created_at) >= 21 OR HOUR(created_at) <= 5 THEN 1 ELSE 0 END) as night
     FROM bookings"
);
$time_data   = mysqli_fetch_assoc($time_query);
$time_values = [
    intval($time_data['morning']   ?? 0),
    intval($time_data['afternoon'] ?? 0),
    intval($time_data['evening']   ?? 0),
    intval($time_data['night']     ?? 0),
];

// =====================================================
// CHART 7: Monthly Paid vs Pending Revenue (Bar)
// =====================================================
$rev_trend = mysqli_query($conn,
    "SELECT DATE_FORMAT(b.created_at, '%b') as month,
            SUM(CASE WHEN b.payment_status = 'Paid' THEN IF(b.total_price>0, b.total_price, p.price) ELSE 0 END) as paid_amt,
            SUM(CASE WHEN b.payment_status != 'Paid' AND b.status NOT IN ('cancelled') THEN IF(b.total_price>0, b.total_price, p.price) ELSE 0 END) as pending_amt
     FROM bookings b JOIN packages p ON b.package_id = p.id
     WHERE b.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
     GROUP BY DATE_FORMAT(b.created_at, '%Y-%m')
     ORDER BY MIN(b.created_at) ASC"
);
$rev_months = []; $rev_paid = []; $rev_pending = [];
while ($row = mysqli_fetch_assoc($rev_trend)) {
    $rev_months[]  = $row['month'];
    $rev_paid[]    = round(floatval($row['paid_amt']), 0);
    $rev_pending[] = round(floatval($row['pending_amt']), 0);
}
if (empty($rev_months)) { $rev_months = ['No Data']; $rev_paid = [0]; $rev_pending = [0]; }

// =====================================================
// CHART 8: Payment Method Distribution (Doughnut)
// =====================================================
$pay_method_q = mysqli_query($conn,
    "SELECT COALESCE(payment_method, 'Unknown') as method, COUNT(*) as count
     FROM bookings WHERE status NOT IN ('cancelled')
     GROUP BY payment_method ORDER BY count DESC"
);
$pay_method_labels = []; $pay_method_counts = [];
while ($row = mysqli_fetch_assoc($pay_method_q)) {
    $pay_method_labels[] = $row['method'];
    $pay_method_counts[] = intval($row['count']);
}
if (empty($pay_method_labels)) { $pay_method_labels = ['No Data']; $pay_method_counts = [0]; }

// =====================================================
// RECENT BOOKINGS (last 8)
// =====================================================
$recent_bookings = mysqli_query($conn,
    "SELECT b.id, b.status, b.payment_status, b.created_at as created_date,
            p.title, u.fullname, b.total_price, p.price
     FROM bookings b
     JOIN packages p ON b.package_id = p.id
     JOIN registration u ON b.user_id = u.id
     ORDER BY b.created_at DESC LIMIT 8"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | TravelCore Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        *, *::before, *::after { box-sizing: border-box; }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f1f5f9;
            color: #334155;
        }

        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }

        /* ── Glass Card ── */
        .glass-card {
            background: rgba(255,255,255,0.88);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border: 1px solid rgba(255,255,255,0.95);
            border-radius: 26px;
            box-shadow: 0 6px 28px -8px rgba(0,0,0,0.08);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .glass-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 18px 40px -10px rgba(99,102,241,0.13);
        }
        /* Stat cards - disable hover lift */
        .no-lift:hover { transform: none !important; box-shadow: 0 6px 28px -8px rgba(0,0,0,0.08) !important; }

        /* ── Gradient text ── */
        .grad-text {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* ── Fade-up animation ── */
        .fade-up {
            opacity: 0;
            transform: translateY(24px);
            animation: fadeUp 0.65s cubic-bezier(0.16,1,0.3,1) forwards;
        }
        @keyframes fadeUp { to { opacity:1; transform:translateY(0); } }

        /* ── Status / Payment badges ── */
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 7px;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .b-confirmed { background:#ecfdf5; color:#059669; }
        .b-pending   { background:#fffbeb; color:#d97706; }
        .b-cancelled { background:#fff1f2; color:#e11d48; }
        .b-completed { background:#ede9fe; color:#7c3aed; }
        .b-booked    { background:#ecfdf5; color:#059669; }
        .b-paid      { background:#ecfdf5; color:#059669; }
        .b-verify    { background:#eff6ff; color:#3b82f6; }
        .b-refund    { background:#fff1f2; color:#e11d48; }
        .b-unpaid    { background:#fffbeb; color:#d97706; }

        /* Chart canvas wrapper always fills card */
        .chart-wrap { position:relative; width:100%; height:210px; }

        /* Pending alert pulse */
        @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:0.6} }
        .pulse { animation: pulse 2s infinite; }
    </style>
</head>
<body class="flex h-screen overflow-hidden">

<?php include("sidebar.php"); ?>

<main class="flex-1 overflow-y-auto p-6 md:p-10">

    <!-- ══════════════════════════════════════════
         PAGE HEADER
    ══════════════════════════════════════════ -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-5 mb-10 fade-up" style="animation-delay:.04s">
        <div>
            <p class="text-[10px] font-black text-indigo-500 uppercase tracking-[0.3em] mb-1">TravelCore — Control Panel</p>
            <h1 class="text-4xl md:text-5xl font-black text-slate-800 italic tracking-tighter">
                Admin<span class="grad-text">Dashboard</span>
            </h1>
            <p class="text-slate-400 text-xs font-semibold mt-1"><?php echo date('l, d F Y'); ?></p>
        </div>

        <!-- Pending alert badge -->
        <?php if ($pending_bookings > 0): ?>
        <a href="bookings.php?tab=pending"
           class="flex items-center gap-3 px-5 py-3 bg-amber-50 border border-amber-200 rounded-2xl hover:bg-amber-100 transition-all fade-up no-lift" style="animation-delay:.08s">
            <div class="w-9 h-9 rounded-xl bg-amber-500 flex items-center justify-center text-white pulse">
                <i class="fa-solid fa-bell text-sm"></i>
            </div>
            <div>
                <p class="text-[9px] font-black text-amber-500 uppercase tracking-widest">Action Needed</p>
                <p class="text-sm font-black text-amber-700"><?php echo $pending_bookings; ?> Pending Booking<?php echo $pending_bookings>1?'s':''; ?></p>
            </div>
            <i class="fa-solid fa-chevron-right text-amber-400 text-xs ml-1"></i>
        </a>
        <?php endif; ?>
    </div>

    <!-- ══════════════════════════════════════════
         STAT CARDS  (6 cards)
    ══════════════════════════════════════════ -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-5 mb-8">

        <!-- Earnings -->
        <div class="glass-card no-lift col-span-1 p-5 border-b-4 border-indigo-500 fade-up" style="animation-delay:.1s">
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center mb-3 border border-indigo-100">
                <i class="fa-solid fa-wallet"></i>
            </div>
            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Earnings</p>
            <h3 class="text-xl font-black text-slate-800 mt-0.5">₹<?php echo number_format($confirmed_amt); ?></h3>
            <p class="text-[9px] text-emerald-500 font-bold mt-1">✅ Paid</p>
        </div>

        <!-- Pending Revenue -->
        <div class="glass-card no-lift col-span-1 p-5 border-b-4 border-amber-500 fade-up" style="animation-delay:.14s">
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center mb-3 border border-amber-100">
                <i class="fa-solid fa-hourglass-half"></i>
            </div>
            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Pending Rev.</p>
            <h3 class="text-xl font-black text-slate-800 mt-0.5">₹<?php echo number_format($pending_amt); ?></h3>
            <p class="text-[9px] text-amber-500 font-bold mt-1">⏳ Awaiting</p>
        </div>

        <!-- Users -->
        <div class="glass-card no-lift col-span-1 p-5 border-b-4 border-blue-500 fade-up" style="animation-delay:.18s">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-3 border border-blue-100">
                <i class="fa-solid fa-users"></i>
            </div>
            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Users</p>
            <h3 class="text-xl font-black text-slate-800 mt-0.5"><?php echo $users_count; ?></h3>
            <p class="text-[9px] text-blue-500 font-bold mt-1"><?php echo $reviews_count; ?> reviews</p>
        </div>

        <!-- Confirmed Bookings -->
        <div class="glass-card no-lift col-span-1 p-5 border-b-4 border-emerald-500 fade-up" style="animation-delay:.22s">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center mb-3 border border-emerald-100">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Confirmed</p>
            <h3 class="text-xl font-black text-slate-800 mt-0.5"><?php echo $confirmed_bookings; ?></h3>
            <p class="text-[9px] text-emerald-500 font-bold mt-1">Bookings</p>
        </div>

        <!-- Pending Bookings -->
        <div class="glass-card no-lift col-span-1 p-5 border-b-4 border-rose-500 fade-up" style="animation-delay:.26s">
            <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center mb-3 border border-rose-100">
                <i class="fa-solid fa-clock"></i>
            </div>
            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Pending</p>
            <h3 class="text-xl font-black text-slate-800 mt-0.5"><?php echo $pending_bookings; ?></h3>
            <p class="text-[9px] text-rose-500 font-bold mt-1">Need Review</p>
        </div>

        <!-- Packages -->
        <div class="glass-card no-lift col-span-1 p-5 border-b-4 border-violet-500 fade-up" style="animation-delay:.3s">
            <div class="w-10 h-10 rounded-xl bg-violet-50 text-violet-600 flex items-center justify-center mb-3 border border-violet-100">
                <i class="fa-solid fa-box-open"></i>
            </div>
            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Packages</p>
            <h3 class="text-xl font-black text-slate-800 mt-0.5"><?php echo $packages_count; ?></h3>
            <p class="text-[9px] text-violet-500 font-bold mt-1">Active Tours</p>
        </div>
    </div>

    <!-- ══════════════════════════════════════════
         CHARTS ROW 1
    ══════════════════════════════════════════ -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 mb-5">

        <!-- Chart 1: Booking Trend Line (wide) -->
        <div class="glass-card p-6 lg:col-span-2 fade-up" style="animation-delay:.34s">
            <h4 class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-4 border-l-4 border-indigo-500 pl-3">
                Monthly Booking Trend
            </h4>
            <div class="chart-wrap"><canvas id="chart1"></canvas></div>
        </div>

        <!-- Chart 5: Booking Status Pie -->
        <div class="glass-card p-6 fade-up" style="animation-delay:.38s">
            <h4 class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-4 border-l-4 border-rose-500 pl-3">
                Booking Status
            </h4>
            <div class="chart-wrap"><canvas id="chart5"></canvas></div>
        </div>
    </div>

    <!-- ══════════════════════════════════════════
         CHARTS ROW 2  — NEW PAYMENT CHARTS
    ══════════════════════════════════════════ -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 mb-5">

        <!-- NEW Chart 7: Monthly Paid vs Pending Revenue (Grouped Bar) - WIDE -->
        <div class="glass-card p-6 lg:col-span-2 fade-up" style="animation-delay:.42s">
            <h4 class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1 border-l-4 border-emerald-500 pl-3">
                Monthly Revenue — Paid vs Pending
            </h4>
            <p class="text-[9px] text-slate-400 mb-4 ml-4">Last 6 months breakdown</p>
            <div class="chart-wrap"><canvas id="chart7"></canvas></div>
        </div>

        <!-- NEW Chart 8: Payment Method (Doughnut) -->
        <div class="glass-card p-6 fade-up" style="animation-delay:.46s">
            <h4 class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-4 border-l-4 border-sky-500 pl-3">
                Payment Methods
            </h4>
            <!-- Mini summary -->
            <div class="flex justify-around mb-3">
                <div class="text-center">
                    <p class="text-lg font-black text-emerald-500">₹<?php echo number_format($confirmed_amt); ?></p>
                    <p class="text-[9px] text-slate-400 font-bold uppercase">Paid</p>
                </div>
                <div class="w-px bg-slate-100"></div>
                <div class="text-center">
                    <p class="text-lg font-black text-amber-500">₹<?php echo number_format($pending_amt); ?></p>
                    <p class="text-[9px] text-slate-400 font-bold uppercase">Pending</p>
                </div>
            </div>
            <div class="chart-wrap" style="height:150px;"><canvas id="chart8"></canvas></div>
        </div>
    </div>

    <!-- ══════════════════════════════════════════
         CHARTS ROW 3
    ══════════════════════════════════════════ -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">

        <!-- Chart 2: Top Packages (H-Bar) -->
        <div class="glass-card p-6 fade-up" style="animation-delay:.5s">
            <h4 class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-4 border-l-4 border-emerald-500 pl-3">
                Top Packages
            </h4>
            <div class="chart-wrap"><canvas id="chart2"></canvas></div>
        </div>

        <!-- Chart 4: User Registrations (Bar) -->
        <div class="glass-card p-6 fade-up" style="animation-delay:.54s">
            <h4 class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-4 border-l-4 border-blue-500 pl-3">
                User Signups
            </h4>
            <div class="chart-wrap"><canvas id="chart4"></canvas></div>
        </div>

        <!-- Chart 3: Rating Distribution (Polar Area) -->
        <div class="glass-card p-6 fade-up" style="animation-delay:.58s">
            <h4 class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-4 border-l-4 border-purple-500 pl-3">
                Ratings Distribution
            </h4>
            <div class="chart-wrap"><canvas id="chart3"></canvas></div>
        </div>

        <!-- Chart 6: Booking Time Radar -->
        <div class="glass-card p-6 fade-up" style="animation-delay:.62s">
            <h4 class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-4 border-l-4 border-amber-500 pl-3">
                Booking Time of Day
            </h4>
            <div class="chart-wrap"><canvas id="chart6"></canvas></div>
        </div>
    </div>

    <!-- ══════════════════════════════════════════
         RECENT BOOKINGS TABLE
    ══════════════════════════════════════════ -->
    <div class="glass-card p-7 mb-10 fade-up" style="animation-delay:.66s">
        <div class="flex justify-between items-center mb-5 pb-4 border-b border-slate-100">
            <h4 class="text-lg font-black text-slate-800 tracking-tight">
                <i class="fa-solid fa-list-check text-indigo-500 mr-2"></i> Recent Bookings
            </h4>
            <a href="bookings.php" class="text-xs font-bold text-indigo-600 bg-indigo-50 px-4 py-2 rounded-xl hover:bg-indigo-100 transition border border-indigo-100">
                View All <i class="fa-solid fa-arrow-right ml-1"></i>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left" style="border-collapse:collapse">
                <thead>
                    <tr class="text-[9px] text-slate-400 uppercase tracking-widest">
                        <th class="pb-3 pr-4 font-black">Ref</th>
                        <th class="pb-3 pr-4 font-black">Customer</th>
                        <th class="pb-3 pr-4 font-black">Package</th>
                        <th class="pb-3 pr-4 font-black">Amount</th>
                        <th class="pb-3 pr-4 font-black">Payment</th>
                        <th class="pb-3 pr-4 font-black">Date</th>
                        <th class="pb-3 font-black">Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($recent_bookings && mysqli_num_rows($recent_bookings) > 0):
                    while ($rb = mysqli_fetch_assoc($recent_bookings)):
                        $b_status  = $rb['status']         ?? 'pending';
                        $b_payment = $rb['payment_status'] ?? 'Pending';
                        $amount    = floatval($rb['total_price']) > 0 ? $rb['total_price'] : $rb['price'];

                        $sc = 'b-pending';
                        if (in_array($b_status, ['confirmed','booked'])) $sc = 'b-confirmed';
                        elseif ($b_status == 'cancelled')  $sc = 'b-cancelled';
                        elseif ($b_status == 'completed')  $sc = 'b-completed';

                        $pc = 'b-unpaid';
                        if ($b_payment == 'Paid')                     $pc = 'b-paid';
                        elseif ($b_payment == 'Verification Pending') $pc = 'b-verify';
                        elseif ($b_payment == 'Refund Initiated')     $pc = 'b-refund';
                ?>
                <tr style="border-bottom:1px solid #f1f5f9" class="hover:bg-white/60 transition-colors">
                    <td class="py-4 pr-4">
                        <span class="font-black text-indigo-500 text-sm">
                            #TC-<?php echo str_pad($rb['id'], 5, '0', STR_PAD_LEFT); ?>
                        </span>
                    </td>
                    <td class="py-4 pr-4 font-bold text-slate-700 text-sm whitespace-nowrap">
                        <?php echo htmlspecialchars($rb['fullname']); ?>
                    </td>
                    <td class="py-4 pr-4 text-sm text-slate-500 font-semibold" style="max-width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                        <?php echo htmlspecialchars($rb['title']); ?>
                    </td>
                    <td class="py-4 pr-4 font-black text-emerald-600 text-sm whitespace-nowrap">
                        ₹<?php echo number_format($amount); ?>
                    </td>
                    <td class="py-4 pr-4">
                        <span class="badge <?php echo $pc; ?>"><?php echo htmlspecialchars($b_payment); ?></span>
                    </td>
                    <td class="py-4 pr-4 text-xs font-semibold text-slate-400 whitespace-nowrap">
                        <?php echo date('d M Y', strtotime($rb['created_date'])); ?>
                    </td>
                    <td class="py-4">
                        <span class="badge <?php echo $sc; ?>"><?php echo ucfirst($b_status); ?></span>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr>
                    <td colspan="7" class="py-10 text-center text-slate-400 font-semibold text-sm">
                        <i class="fa-regular fa-calendar-xmark text-2xl mb-2 block text-slate-300"></i>
                        No bookings yet.
                    </td>
                </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</main>

<!-- ══════════════════════════════════════════
     CHART.JS SCRIPTS
══════════════════════════════════════════ -->
<script>
// ── Global Defaults ──
Chart.defaults.font.family  = "'Plus Jakarta Sans', sans-serif";
Chart.defaults.font.size    = 11;
Chart.defaults.color        = '#94a3b8';
Chart.defaults.animation.duration = 900;
Chart.defaults.animation.easing   = 'easeOutQuart';
Chart.defaults.plugins.legend.labels.usePointStyle = true;
Chart.defaults.plugins.legend.labels.pointStyleWidth = 8;
Chart.defaults.plugins.legend.labels.padding = 14;

// Gradient helper
function grad(ctx, c1, c2, h) {
    h = h || 210;
    const g = ctx.createLinearGradient(0, 0, 0, h);
    g.addColorStop(0, c1);
    g.addColorStop(1, c2);
    return g;
}

// ── CHART 1: Monthly Booking Trend (Line) ──
(function(){
    const ctx = document.getElementById('chart1').getContext('2d');
    const bg  = grad(ctx, 'rgba(99,102,241,0.22)', 'rgba(99,102,241,0)');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($months); ?>,
            datasets: [{
                label: 'Bookings',
                data: <?php echo json_encode($sales_data); ?>,
                borderColor: '#6366f1',
                borderWidth: 3,
                tension: 0.42,
                fill: true,
                backgroundColor: bg,
                pointBackgroundColor: '#fff',
                pointBorderColor: '#6366f1',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1, color: '#94a3b8' },
                    grid: { color: 'rgba(0,0,0,0.05)' }
                },
                x: { grid: { display: false }, ticks: { color: '#94a3b8' } }
            }
        }
    });
})();

// ── CHART 2: Top Packages (Horizontal Bar) ──
new Chart(document.getElementById('chart2'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($pkg_titles); ?>,
        datasets: [{
            label: 'Bookings',
            data: <?php echo json_encode($pkg_counts); ?>,
            backgroundColor: ['#6366f1','#8b5cf6','#10b981','#f59e0b','#ef4444'],
            borderRadius: 8,
            borderSkipped: false
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { beginAtZero: true, ticks: { stepSize: 1, color:'#94a3b8' }, grid: { color:'rgba(0,0,0,0.04)' } },
            y: { grid: { display: false }, ticks: { color:'#64748b', font:{ weight:'700' } } }
        }
    }
});

// ── CHART 3: Rating Distribution (Polar Area) ──
new Chart(document.getElementById('chart3'), {
    type: 'polarArea',
    data: {
        labels: <?php echo json_encode($rating_labels); ?>,
        datasets: [{
            data: <?php echo json_encode($rating_values); ?>,
            backgroundColor: [
                'rgba(99,102,241,0.7)',
                'rgba(251,191,36,0.7)',
                'rgba(16,185,129,0.7)',
                'rgba(244,63,94,0.7)',
                'rgba(14,165,233,0.7)'
            ],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } },
        scales: {
            r: {
                ticks: { display: false },
                grid: { color: 'rgba(0,0,0,0.06)' }
            }
        }
    }
});

// ── CHART 4: User Signups (Bar) ──
(function(){
    const ctx = document.getElementById('chart4').getContext('2d');
    const bg  = grad(ctx, '#3b82f6', '#93c5fd');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($user_months); ?>,
            datasets: [{
                label: 'Users',
                data: <?php echo json_encode($user_counts); ?>,
                backgroundColor: bg,
                borderRadius: 8,
                borderSkipped: false
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1, color:'#94a3b8' }, grid: { color:'rgba(0,0,0,0.04)' } },
                x: { grid: { display: false }, ticks: { color:'#94a3b8' } }
            }
        }
    });
})();

// ── CHART 5: Booking Status (Pie) ──
new Chart(document.getElementById('chart5'), {
    type: 'pie',
    data: {
        labels: <?php echo json_encode($status_labels); ?>,
        datasets: [{
            data: <?php echo json_encode($status_counts); ?>,
            backgroundColor: ['#f59e0b','#10b981','#ef4444','#8b5cf6'],
            borderWidth: 3,
            borderColor: '#fff',
            hoverOffset: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom' },
            tooltip: {
                callbacks: {
                    label: function(c) { return ' ' + c.label + ': ' + c.raw + ' bookings'; }
                }
            }
        }
    }
});

// ── CHART 6: Booking Time of Day (Radar) ──
new Chart(document.getElementById('chart6'), {
    type: 'radar',
    data: {
        labels: ['🌅 Morning','☀️ Afternoon','🌇 Evening','🌙 Night'],
        datasets: [{
            label: 'Bookings',
            data: <?php echo json_encode($time_values); ?>,
            backgroundColor: 'rgba(14,165,233,0.18)',
            borderColor: '#0ea5e9',
            borderWidth: 2.5,
            pointBackgroundColor: '#0ea5e9',
            pointRadius: 4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            r: {
                beginAtZero: true,
                ticks: { stepSize: 1, color:'#94a3b8', backdropColor:'transparent' },
                grid: { color: 'rgba(0,0,0,0.07)' },
                pointLabels: { color:'#64748b', font:{ weight:'700', size:10 } }
            }
        }
    }
});

// ── CHART 7: Monthly Revenue Paid vs Pending (Grouped Bar) ── NEW
new Chart(document.getElementById('chart7'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($rev_months); ?>,
        datasets: [
            {
                label: '✅ Paid Revenue (₹)',
                data: <?php echo json_encode($rev_paid); ?>,
                backgroundColor: 'rgba(16,185,129,0.8)',
                borderRadius: 8,
                borderSkipped: false
            },
            {
                label: '⏳ Pending Revenue (₹)',
                data: <?php echo json_encode($rev_pending); ?>,
                backgroundColor: 'rgba(245,158,11,0.8)',
                borderRadius: 8,
                borderSkipped: false
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'top' },
            tooltip: {
                callbacks: {
                    label: function(c) {
                        return ' ' + c.dataset.label + ': ₹' + Number(c.raw).toLocaleString('en-IN');
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    color: '#94a3b8',
                    callback: function(v) { return '₹' + (v >= 1000 ? (v/1000).toFixed(0)+'k' : v); }
                },
                grid: { color:'rgba(0,0,0,0.04)' }
            },
            x: { grid: { display: false }, ticks: { color:'#94a3b8' } }
        }
    }
});

// ── CHART 8: Payment Method Doughnut ── NEW
new Chart(document.getElementById('chart8'), {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode($pay_method_labels); ?>,
        datasets: [{
            data: <?php echo json_encode($pay_method_counts); ?>,
            backgroundColor: ['#6366f1','#10b981','#f59e0b','#0ea5e9'],
            borderWidth: 3,
            borderColor: '#fff',
            hoverOffset: 6
        }]
    },
    options: {
        cutout: '68%',
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom', labels: { padding:10 } },
            tooltip: {
                callbacks: {
                    label: function(c) { return ' ' + c.label + ': ' + c.raw + ' bookings'; }
                }
            }
        }
    }
});
</script>

</body>
</html>