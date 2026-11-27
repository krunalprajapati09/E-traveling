<?php
session_start();
include("../db.php");

if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit();
}

// =====================================================
// FIX: Ensure bookings.status ENUM has all values
// =====================================================
mysqli_query($conn, "ALTER TABLE bookings MODIFY COLUMN status ENUM('booked','confirmed','pending','cancelled','completed') DEFAULT 'pending'");

// Add missing columns
$missing_cols = [
    'payment_status' => "ADD COLUMN payment_status VARCHAR(50) DEFAULT 'Pending'",
    'travel_date'    => "ADD COLUMN travel_date DATE NULL",
    'adults'         => "ADD COLUMN adults INT DEFAULT 1",
    'children'       => "ADD COLUMN children INT DEFAULT 0",
    'total_price'    => "ADD COLUMN total_price DECIMAL(10,2) DEFAULT 0",
    'transaction_id' => "ADD COLUMN transaction_id VARCHAR(100) NULL",
    'user_upi_id'    => "ADD COLUMN user_upi_id VARCHAR(100) NULL",
    'payment_method' => "ADD COLUMN payment_method VARCHAR(50) DEFAULT 'Pay on Arrival'",
];
foreach($missing_cols as $col => $alter){
    $chk = mysqli_query($conn, "SHOW COLUMNS FROM bookings LIKE '$col'");
    if($chk && mysqli_num_rows($chk) == 0){
        mysqli_query($conn, "ALTER TABLE bookings $alter");
    }
}

// --- HELPER: Send Cancel Email ---
function send_cancellation_email($conn, $booking_id) {
    $q = mysqli_query($conn, "SELECT b.id, u.email, u.fullname, p.title FROM bookings b JOIN registration u ON b.user_id = u.id JOIN packages p ON b.package_id = p.id WHERE b.id='$booking_id'");
    if ($row = mysqli_fetch_assoc($q)) {
        $to      = $row['email'];
        $subject = "Booking Cancelled - TravelCore";
        $message = "Hello " . $row['fullname'] . ",\n\nYour booking for '" . $row['title'] . "' (Ref: #TC-" . str_pad($row['id'], 5, '0', STR_PAD_LEFT) . ") has been cancelled.\n\nIf you paid, a refund will be initiated shortly.\n\nRegards,\nTravelCore Team";
        $headers = "From: no-reply@travelcore.com\r\n";
        @mail($to, $subject, $message, $headers);
    }
}

// --- STATUS UPDATE ---
if(isset($_GET['status']) && isset($_GET['id'])){
    $id           = intval($_GET['id']);
    $st           = mysqli_real_escape_string($conn, $_GET['status']);
    $tab_redirect = isset($_GET['tab']) ? "&tab=" . urlencode($_GET['tab']) : "";

    if ($st == 'confirmed') {
        mysqli_query($conn, "UPDATE bookings SET status='confirmed', payment_status='Paid' WHERE id='$id'");
    } elseif ($st == 'pending') {
        mysqli_query($conn, "UPDATE bookings SET status='pending', payment_status='Pending' WHERE id='$id'");
    } elseif ($st == 'cancelled') {
        mysqli_query($conn, "UPDATE bookings SET status='cancelled', payment_status='Refund Initiated' WHERE id='$id'");
        send_cancellation_email($conn, $id);
    } elseif ($st == 'completed') {
        mysqli_query($conn, "UPDATE bookings SET status='completed' WHERE id='$id'");
    } else {
        mysqli_query($conn, "UPDATE bookings SET status='$st' WHERE id='$id'");
    }

    header("Location: bookings.php?msg=updated" . $tab_redirect);
    exit();
}

// --- DELETE ---
if(isset($_GET['delete_id'])){
    $id           = intval($_GET['delete_id']);
    $tab_redirect = isset($_GET['tab']) ? "&tab=" . urlencode($_GET['tab']) : "";
    mysqli_query($conn, "DELETE FROM bookings WHERE id='$id'");
    header("Location: bookings.php?msg=deleted" . $tab_redirect);
    exit();
}

// --- TAB & FETCH ---
$tab          = isset($_GET['tab']) ? $_GET['tab'] : 'all';
$where_clause = "";
if ($tab == 'pending')   $where_clause = "WHERE b.status = 'pending'";
if ($tab == 'confirmed') $where_clause = "WHERE b.status IN ('confirmed','booked')";
if ($tab == 'cancelled') $where_clause = "WHERE b.status = 'cancelled'";
if ($tab == 'completed') $where_clause = "WHERE b.status = 'completed'";

$res = mysqli_query($conn, "
    SELECT b.*, p.title AS package_title, p.price, u.fullname, u.email, u.phone
    FROM bookings b
    JOIN packages p ON b.package_id = p.id
    JOIN registration u ON b.user_id = u.id
    $where_clause
    ORDER BY b.id DESC
");

// --- COUNTS ---
$pending_count   = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM bookings WHERE status='pending'"))[0]                 ?? 0;
$confirmed_count = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM bookings WHERE status IN ('confirmed','booked')"))[0] ?? 0;
$cancelled_count = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM bookings WHERE status='cancelled'"))[0]               ?? 0;
$completed_count = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM bookings WHERE status='completed'"))[0]               ?? 0;
$total_count     = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM bookings"))[0]                                        ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookings Management | TravelCore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

        *, *::before, *::after { box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafc; color: #334155; }

        /* ── Glass Card ── */
        .glass-card {
            background: rgba(255,255,255,0.92);
            backdrop-filter: blur(12px);
            border: 1px solid #fff;
            border-radius: 28px;
            box-shadow: 0 8px 28px -8px rgba(0,0,0,0.06);
        }

        /* ── DataTable overrides ── */
        table.dataTable { border-collapse: collapse !important; width:100% !important; }
        table.dataTable thead th {
            border-bottom: 2px solid #f1f5f9 !important;
            color: #94a3b8; font-size: 10px;
            text-transform: uppercase; letter-spacing:.12em;
            padding: 16px 14px !important; background:#fafbfc; font-weight:800;
        }
        table.dataTable tbody td { border-bottom: 1px solid #f8fafc !important; vertical-align: middle; }
        table.dataTable tbody tr:last-child td { border-bottom: none !important; }
        .dataTables_filter { float:none !important; text-align:left; }
        .dataTables_filter input {
            background: #f8fafc; border: 1.5px solid #e2e8f0;
            padding: 9px 16px; border-radius: 14px;
            outline: none; width: 260px; font-size:13px;
            font-family: 'Plus Jakarta Sans', sans-serif; color:#334155;
            transition: all .3s;
        }
        .dataTables_filter input:focus { border-color:#6366f1; background:white; box-shadow:0 0 0 3px rgba(99,102,241,0.08); }
        .dataTables_info { font-size:11px; color:#94a3b8; font-weight:600; padding-top:8px; }
        .dataTables_wrapper .dataTables_paginate .paginate_button {
            border:none !important; border-radius:8px; padding:5px 12px;
            font-size:12px; font-weight:700; color:#64748b !important;
            background:transparent !important; transition:.2s;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button:hover { background:#f1f5f9 !important; color:#4f46e5 !important; }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current,
        .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
            background:#4f46e5 !important; color:white !important;
        }

        /* ── Status / Payment badge ── */
        .s-badge {
            display:inline-block; padding:3px 9px; border-radius:7px;
            font-size:9px; font-weight:800; text-transform:uppercase; letter-spacing:.5px;
        }
        .s-pending   { background:#fffbeb; color:#d97706; border:1px solid #fde68a; }
        .s-confirmed { background:#ecfdf5; color:#059669; border:1px solid #a7f3d0; }
        .s-cancelled { background:#fff1f2; color:#e11d48; border:1px solid #fecdd3; }
        .s-completed { background:#ede9fe; color:#7c3aed; border:1px solid #ddd6fe; }
        .s-booked    { background:#ecfdf5; color:#059669; border:1px solid #a7f3d0; }
        .p-paid      { background:#ecfdf5; color:#059669; }
        .p-pending   { background:#fffbeb; color:#d97706; }
        .p-verify    { background:#eff6ff; color:#3b82f6; }
        .p-refund    { background:#fff1f2; color:#e11d48; }

        /* ── Pending row highlight ── */
        .row-pending {
            background: linear-gradient(90deg, rgba(255,193,7,0.06) 0%, transparent 100%) !important;
            border-left: 3px solid #f59e0b !important;
        }
        .row-pending td:first-child { padding-left: 13px !important; }

        /* ── Quick action buttons ── */
        .qbtn {
            display:inline-flex; align-items:center; justify-content:center;
            gap:4px; padding:5px 11px; border-radius:8px; font-size:10px;
            font-weight:800; border:none; cursor:pointer; transition:all .2s;
            text-decoration:none; white-space:nowrap;
        }
        .qbtn-approve { background:#ecfdf5; color:#059669; border:1px solid #a7f3d0; }
        .qbtn-approve:hover { background:#059669; color:white; }
        .qbtn-reject  { background:#fff1f2; color:#e11d48; border:1px solid #fecdd3; }
        .qbtn-reject:hover  { background:#e11d48; color:white; }
        .qbtn-del     { background:#f8fafc; color:#94a3b8; border:1px solid #e2e8f0; }
        .qbtn-del:hover { background:#ef4444; color:white; border-color:#ef4444; }

        /* ── Pending tab pulse ── */
        @keyframes pulseRing { 0%,100%{box-shadow:0 0 0 0 rgba(245,158,11,0.4)} 50%{box-shadow:0 0 0 6px rgba(245,158,11,0)} }
        .pulse-tab { animation: pulseRing 2s infinite; }

        /* Payment proof box */
        .proof-box {
            background:#f8fafc; border:1px solid #e2e8f0;
            border-radius:10px; padding:10px 12px;
            margin-top:8px; font-size:11px; color:#64748b;
            line-height:1.8;
        }
        .proof-box b { color:#334155; }

        /* Pending notice banner */
        .pending-banner {
            background: linear-gradient(135deg, #fffbeb, #fef3c7);
            border: 1px solid #fde68a;
            border-radius: 16px;
            padding: 14px 20px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
    </style>
</head>

<body class="flex h-screen overflow-hidden">

    <?php include("sidebar.php"); ?>

    <main class="flex-1 overflow-y-auto p-6 md:p-10">

        <!-- Header -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8">
            <div>
                <h1 class="text-4xl font-black text-slate-900 tracking-tighter italic">
                    Manage <span class="text-indigo-600">Bookings</span>
                </h1>
                <p class="text-slate-400 font-bold text-xs uppercase tracking-[0.3em] mt-1">
                    Customer Reservations & Updates
                </p>
            </div>
            <!-- Quick stats -->
            <div class="flex items-center gap-3 flex-wrap">
                <div class="bg-white rounded-2xl px-4 py-2.5 border border-slate-100 shadow-sm text-center">
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-wider">Total</p>
                    <p class="text-lg font-black text-slate-700"><?php echo $total_count; ?></p>
                </div>
                <div class="bg-emerald-50 rounded-2xl px-4 py-2.5 border border-emerald-100 text-center">
                    <p class="text-[9px] font-black text-emerald-400 uppercase tracking-wider">Confirmed</p>
                    <p class="text-lg font-black text-emerald-600"><?php echo $confirmed_count; ?></p>
                </div>
                <?php if($pending_count > 0): ?>
                <div class="bg-amber-50 rounded-2xl px-4 py-2.5 border border-amber-200 text-center pulse-tab">
                    <p class="text-[9px] font-black text-amber-500 uppercase tracking-wider">⚡ Pending</p>
                    <p class="text-lg font-black text-amber-600"><?php echo $pending_count; ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Pending Alert Banner (only shows when on pending tab) -->
        <?php if($tab == 'pending' && $pending_count > 0): ?>
        <div class="pending-banner mb-6">
            <div class="w-10 h-10 bg-amber-400 rounded-xl flex items-center justify-center text-white flex-shrink-0">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div>
                <p class="font-black text-amber-800 text-sm">
                    <?php echo $pending_count; ?> Booking<?php echo $pending_count > 1 ? 's' : ''; ?> Need Your Approval
                </p>
                <p class="text-amber-600 text-xs mt-0.5 font-semibold">
                    Review payment proof (UTR/UPI) and click <b>✅ Approve</b> to confirm, or <b>❌ Reject</b> to cancel.
                </p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Filter Tabs -->
        <div class="flex flex-wrap gap-3 mb-6">
            <a href="?tab=all"
               class="px-5 py-2.5 rounded-xl font-bold shadow-sm transition-all text-sm
               <?php echo ($tab=='all') ? 'bg-indigo-600 text-white shadow-indigo-200' : 'bg-white text-slate-500 hover:bg-slate-50 border border-slate-100'; ?>">
                <i class="fa-solid fa-list mr-1.5"></i> All
                <span class="ml-1 text-[10px] font-black opacity-70"><?php echo $total_count; ?></span>
            </a>

            <a href="?tab=pending"
               class="px-5 py-2.5 rounded-xl font-bold shadow-sm transition-all text-sm flex items-center gap-2
               <?php echo ($tab=='pending') ? 'bg-amber-500 text-white shadow-amber-200' : 'bg-white text-slate-500 hover:bg-slate-50 border border-slate-100'; ?>">
                <i class="fa-solid fa-clock"></i> Pending Approvals
                <?php if($pending_count > 0): ?>
                    <span class="<?php echo ($tab=='pending') ? 'bg-white text-amber-600' : 'bg-amber-100 text-amber-600'; ?> rounded-full px-2 py-0.5 text-[10px] font-black">
                        <?php echo $pending_count; ?>
                    </span>
                <?php endif; ?>
            </a>

            <a href="?tab=confirmed"
               class="px-5 py-2.5 rounded-xl font-bold shadow-sm transition-all text-sm flex items-center gap-2
               <?php echo ($tab=='confirmed') ? 'bg-emerald-500 text-white shadow-emerald-200' : 'bg-white text-slate-500 hover:bg-slate-50 border border-slate-100'; ?>">
                <i class="fa-solid fa-circle-check"></i> Confirmed
                <?php if($confirmed_count > 0): ?>
                    <span class="<?php echo ($tab=='confirmed') ? 'bg-white text-emerald-600' : 'bg-emerald-100 text-emerald-600'; ?> rounded-full px-2 py-0.5 text-[10px] font-black">
                        <?php echo $confirmed_count; ?>
                    </span>
                <?php endif; ?>
            </a>

            <a href="?tab=cancelled"
               class="px-5 py-2.5 rounded-xl font-bold shadow-sm transition-all text-sm flex items-center gap-2
               <?php echo ($tab=='cancelled') ? 'bg-rose-500 text-white shadow-rose-200' : 'bg-white text-slate-500 hover:bg-slate-50 border border-slate-100'; ?>">
                <i class="fa-solid fa-ban"></i> Cancelled
                <?php if($cancelled_count > 0): ?>
                    <span class="<?php echo ($tab=='cancelled') ? 'bg-white text-rose-600' : 'bg-rose-100 text-rose-600'; ?> rounded-full px-2 py-0.5 text-[10px] font-black">
                        <?php echo $cancelled_count; ?>
                    </span>
                <?php endif; ?>
            </a>

            <a href="?tab=completed"
               class="px-5 py-2.5 rounded-xl font-bold shadow-sm transition-all text-sm flex items-center gap-2
               <?php echo ($tab=='completed') ? 'bg-violet-500 text-white shadow-violet-200' : 'bg-white text-slate-500 hover:bg-slate-50 border border-slate-100'; ?>">
                <i class="fa-solid fa-flag-checkered"></i> Completed
                <?php if($completed_count > 0): ?>
                    <span class="<?php echo ($tab=='completed') ? 'bg-white text-violet-600' : 'bg-violet-100 text-violet-600'; ?> rounded-full px-2 py-0.5 text-[10px] font-black">
                        <?php echo $completed_count; ?>
                    </span>
                <?php endif; ?>
            </a>
        </div>

        <!-- Table Card -->
        <div class="glass-card p-6 md:p-8">

            <!-- No pending message -->
            <?php if($tab == 'pending' && $pending_count == 0): ?>
            <div class="text-center py-16">
                <i class="fa-solid fa-circle-check text-5xl text-emerald-400 mb-4 block"></i>
                <h3 class="text-lg font-black text-slate-700 mb-1">All Clear!</h3>
                <p class="text-slate-400 text-sm">No pending bookings right now. All caught up! 🎉</p>
            </div>
            <?php else: ?>

            <table id="bookingsTable" class="display responsive nowrap w-full text-sm">
                <thead>
                    <tr>
                        <th class="text-left" style="width:110px;">Booking Ref</th>
                        <th class="text-left">Customer</th>
                        <th class="text-left">Package & Trip</th>
                        <th class="text-left">Amount</th>
                        <th class="text-left">Payment Proof</th>
                        <th class="text-left">Status</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $row_num = 0;
                while($row = mysqli_fetch_assoc($res)):
                    $row_num++;
                    $curStatus = $row['status'];
                    $pStatus   = $row['payment_status'] ?? 'Pending';
                    $amount    = floatval($row['total_price']) > 0 ? $row['total_price'] : $row['price'];

                    // Row background
                    $rowClass = '';
                    if ($curStatus == 'pending')   $rowClass = 'row-pending';

                    // Status badge class
                    $sc = 's-pending';
                    if (in_array($curStatus, ['confirmed','booked'])) $sc = 's-confirmed';
                    elseif ($curStatus == 'cancelled')  $sc = 's-cancelled';
                    elseif ($curStatus == 'completed')  $sc = 's-completed';

                    // Payment badge class
                    $pc = 'p-pending';
                    if ($pStatus == 'Paid')                     $pc = 'p-paid';
                    elseif ($pStatus == 'Verification Pending') $pc = 'p-verify';
                    elseif ($pStatus == 'Refund Initiated')     $pc = 'p-refund';

                    // Status dropdown style
                    $selClass = 'bg-amber-50 text-amber-600 border-amber-200';
                    if (in_array($curStatus, ['confirmed','booked'])) $selClass = 'bg-emerald-50 text-emerald-600 border-emerald-200';
                    elseif ($curStatus == 'cancelled') $selClass = 'bg-rose-50 text-rose-600 border-rose-200';
                    elseif ($curStatus == 'completed') $selClass = 'bg-violet-50 text-violet-600 border-violet-200';
                ?>
                <tr class="hover:bg-slate-50/60 transition-colors <?php echo $rowClass; ?>">

                    <!-- Booking Ref -->
                    <td class="py-4 px-3">
                        <div class="font-black text-indigo-500 text-sm">
                            #TC-<?php echo str_pad($row['id'], 5, '0', STR_PAD_LEFT); ?>
                        </div>
                        <div class="text-[10px] text-slate-400 font-semibold mt-0.5">
                            <?php echo date('d M Y', strtotime($row['created_at'])); ?>
                        </div>
                        <?php if($curStatus == 'pending'): ?>
                        <div class="mt-1">
                            <span class="text-[9px] font-black text-amber-600 bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded-md">
                                ⚡ NEEDS REVIEW
                            </span>
                        </div>
                        <?php endif; ?>
                    </td>

                    <!-- Customer -->
                    <td class="py-4 px-3">
                        <div class="font-bold text-slate-800 text-sm">
                            <?php echo htmlspecialchars($row['fullname']); ?>
                        </div>
                        <div class="text-xs text-slate-500 mt-1">
                            <i class="fa fa-envelope text-slate-300 mr-1"></i><?php echo htmlspecialchars($row['email']); ?>
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            <i class="fa fa-phone text-slate-300 mr-1"></i><?php echo htmlspecialchars($row['phone']); ?>
                        </div>
                    </td>

                    <!-- Package & Trip -->
                    <td class="py-4 px-3" style="max-width:200px;">
                        <div class="font-bold text-slate-700 text-sm leading-tight">
                            <?php echo htmlspecialchars($row['package_title']); ?>
                        </div>
                        <div class="text-xs text-slate-400 mt-1.5 space-y-0.5">
                            <div>
                                <i class="fa fa-calendar-check text-slate-300 mr-1"></i>
                                Travel: <b class="text-slate-500">
                                    <?php echo !empty($row['travel_date']) ? date('d M Y', strtotime($row['travel_date'])) : 'N/A'; ?>
                                </b>
                            </div>
                            <div>
                                <i class="fa fa-users text-slate-300 mr-1"></i>
                                <?php echo intval($row['adults'] ?? 1); ?> Adult<?php echo intval($row['adults']??1)>1?'s':''; ?>,
                                <?php echo intval($row['children'] ?? 0); ?> Child<?php echo intval($row['children']??0)>1?'ren':''; ?>
                            </div>
                            <div>
                                <i class="fa fa-credit-card text-slate-300 mr-1"></i>
                                <?php echo htmlspecialchars($row['payment_method'] ?? 'N/A'); ?>
                            </div>
                        </div>
                    </td>

                    <!-- Amount -->
                    <td class="py-4 px-3">
                        <div class="text-lg font-black text-slate-800">
                            ₹<?php echo number_format($amount); ?>
                        </div>
                        <span class="s-badge <?php echo $pc; ?> mt-1 block w-fit">
                            <?php echo htmlspecialchars($pStatus); ?>
                        </span>
                    </td>

                    <!-- Payment Proof (UTR + UPI) - KEY COLUMN FOR PENDING -->
                    <td class="py-4 px-3">
                        <?php if(!empty($row['transaction_id']) || !empty($row['user_upi_id'])): ?>
                            <div class="proof-box">
                                <?php if(!empty($row['transaction_id'])): ?>
                                <div>
                                    <b>UTR/TXN:</b><br>
                                    <span class="font-black text-indigo-600 text-xs">
                                        <?php echo htmlspecialchars($row['transaction_id']); ?>
                                    </span>
                                </div>
                                <?php endif; ?>
                                <?php if(!empty($row['user_upi_id'])): ?>
                                <div class="mt-1">
                                    <b>UPI ID:</b><br>
                                    <span class="font-black text-emerald-600 text-xs">
                                        <?php echo htmlspecialchars($row['user_upi_id']); ?>
                                    </span>
                                </div>
                                <?php endif; ?>
                            </div>
                        <?php elseif($row['payment_method'] == 'Pay on Arrival'): ?>
                            <span class="text-xs text-slate-400 italic font-semibold">
                                <i class="fa fa-money-bill-wave text-slate-300 mr-1"></i>
                                Pay on Arrival
                            </span>
                        <?php else: ?>
                            <span class="text-xs text-rose-400 font-bold">
                                <i class="fa fa-triangle-exclamation mr-1"></i>
                                No proof submitted
                            </span>
                        <?php endif; ?>
                    </td>

                    <!-- Status Dropdown -->
                    <td class="py-4 px-3">
                        <select onchange="changeStatus(this, '<?php echo $row['id']; ?>', '<?php echo $tab; ?>')"
                                class="px-2.5 py-1.5 rounded-lg text-[10px] font-black uppercase tracking-wider outline-none cursor-pointer border <?php echo $selClass; ?>"
                                data-current="<?php echo $curStatus; ?>">
                            <option value="pending"   <?php echo ($curStatus == 'pending')                    ? 'selected' : ''; ?>>⏳ Pending</option>
                            <option value="confirmed" <?php echo (in_array($curStatus,['confirmed','booked'])) ? 'selected' : ''; ?>>✅ Confirmed</option>
                            <option value="cancelled" <?php echo ($curStatus == 'cancelled')                  ? 'selected' : ''; ?>>❌ Cancelled</option>
                            <option value="completed" <?php echo ($curStatus == 'completed')                  ? 'selected' : ''; ?>>🎉 Completed</option>
                        </select>
                    </td>

                    <!-- Actions -->
                    <td class="py-4 px-3 text-center">
                        <div class="flex justify-center items-center gap-1.5 flex-wrap">

                            <?php if($curStatus == 'pending'): ?>
                                <!-- QUICK APPROVE -->
                                <a href="bookings.php?status=confirmed&id=<?php echo $row['id']; ?>&tab=<?php echo $tab; ?>"
                                   onclick="return confirm('✅ Approve & Confirm this booking?')"
                                   class="qbtn qbtn-approve" title="Approve Booking">
                                    <i class="fa-solid fa-check"></i> Approve
                                </a>
                                <!-- QUICK REJECT -->
                                <a href="bookings.php?status=cancelled&id=<?php echo $row['id']; ?>&tab=<?php echo $tab; ?>"
                                   onclick="return confirm('❌ Reject and cancel this booking? Cancel email will be sent.')"
                                   class="qbtn qbtn-reject" title="Reject Booking">
                                    <i class="fa-solid fa-xmark"></i> Reject
                                </a>
                            <?php endif; ?>

                            <!-- Delete -->
                            <button onclick="confirmDelete(<?php echo $row['id']; ?>, '<?php echo $tab; ?>')"
                                    class="qbtn qbtn-del" title="Delete">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </div>
                    </td>

                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>

            <?php endif; ?>
        </div>
    </main>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>

    <script>
    $(document).ready(function() {
        $('#bookingsTable').DataTable({
            responsive: true,
            order: [[0, 'desc']],
            pageLength: 15,
            language: {
                search: "",
                searchPlaceholder: "Search bookings...",
                info: "Showing _START_–_END_ of _TOTAL_ bookings",
                infoEmpty: "No bookings found"
            }
        });
    });

    // Status dropdown change — SweetAlert confirm
    function changeStatus(select, bookingId, currentTab) {
        let newStatus = select.value;
        let oldStatus = select.getAttribute('data-current');
        if (newStatus === oldStatus) return;

        const labels = {
            pending:   '⏳ Pending',
            confirmed: '✅ Confirmed',
            cancelled: '❌ Cancelled',
            completed: '🎉 Completed'
        };

        Swal.fire({
            title: 'Change Status?',
            html: `Booking <b>#TC-${String(bookingId).padStart(5,'0')}</b><br>New status: <b>${labels[newStatus]}</b>`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, Update!',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#4f46e5',
            cancelButtonColor: '#94a3b8',
            customClass: { popup: 'rounded-3xl' }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `bookings.php?status=${newStatus}&id=${bookingId}&tab=${currentTab}`;
            } else {
                select.value = oldStatus;
            }
        });
    }

    // Delete confirm
    function confirmDelete(id, tab) {
        Swal.fire({
            title: 'Delete Booking?',
            html: `<span style="font-size:13px;color:#64748b;">Booking <b>#TC-${String(id).padStart(5,'0')}</b> permanently delete ho jayega.</span>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#94a3b8',
            confirmButtonText: '<i class="fa fa-trash mr-1"></i> Delete',
            cancelButtonText: 'Keep it',
            customClass: { popup: 'rounded-3xl' }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `bookings.php?delete_id=${id}&tab=${tab}`;
            }
        });
    }

    // Toast messages
    const params = new URLSearchParams(window.location.search);
    if(params.get('msg') === 'updated') {
        Swal.fire({ toast:true, position:'top-end', icon:'success', title:'✅ Booking updated!', showConfirmButton:false, timer:3000, timerProgressBar:true });
    }
    if(params.get('msg') === 'deleted') {
        Swal.fire({ toast:true, position:'top-end', icon:'success', title:'🗑️ Booking deleted!', showConfirmButton:false, timer:3000, timerProgressBar:true });
    }
    </script>
</body>
</html>