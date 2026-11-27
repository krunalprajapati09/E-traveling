<?php
session_start();
include("../db.php"); 

if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit();
}

// --- DELETE LOGIC WITH FOREIGN KEY FIX ---
if(isset($_GET['delete_id'])){
    $id = intval($_GET['delete_id']); // intval - safe from SQL injection

    // 1. Image fetch karna taaki folder se delete ho sake
    $img_res  = mysqli_query($conn, "SELECT image FROM packages WHERE id = '$id'");
    $img_data = mysqli_fetch_assoc($img_res);

    // 2. Foreign Key Checks OFF
    mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 0");

    // 3. Sab related child tables delete
    $child_tables = [
        'hotels', 'package_highlights', 'package_itinerary',
        'package_includes', 'package_excludes', 'package_faq',
        'package_tips', 'package_images', 'bookings', 'reviews', 'wishlist'
    ];
    foreach($child_tables as $tbl){
        // Check karo table exist karta hai ya nahi pehle
        $tbl_check = mysqli_query($conn, "SHOW TABLES LIKE '$tbl'");
        if(mysqli_num_rows($tbl_check) > 0){
            mysqli_query($conn, "DELETE FROM `$tbl` WHERE package_id = '$id'");
        }
    }

    // 4. Hotel images bhi delete karo (hotel_id ke through)
    $h_res = mysqli_query($conn, "SELECT id FROM hotels WHERE package_id='$id'");
    if($h_res && mysqli_num_rows($h_res) > 0){
        while($h = mysqli_fetch_assoc($h_res)){
            mysqli_query($conn, "DELETE FROM hotel_images WHERE hotel_id='".$h['id']."'");
        }
    }

    // 5. Main package delete
    if(mysqli_query($conn, "DELETE FROM packages WHERE id = '$id'")){
        mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 1");

        // Image file bhi delete karo
        if(!empty($img_data['image'])){
            $img_path = "../" . $img_data['image'];
            if(file_exists($img_path)){
                @unlink($img_path);
            }
        }
        header("Location: packages.php?msg=deleted");
        exit();
    } else {
        mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 1");
        // Redirect with error instead of die()
        header("Location: packages.php?msg=error&err=" . urlencode(mysqli_error($conn)));
        exit();
    }
}

// --- FETCH ALL PACKAGES ---
$res = mysqli_query($conn, "
    SELECT p.id, p.title, p.location, p.price, p.image, p.destination, p.seats,
           COUNT(DISTINCT b.id) as booking_count
    FROM packages p
    LEFT JOIN bookings b ON b.package_id = p.id AND b.status IN ('confirmed','booked','pending')
    GROUP BY p.id
    ORDER BY p.id DESC
");

// Error check for query
if(!$res){
    // Fallback: simple query without JOIN
    $res = mysqli_query($conn, "SELECT id, title, location, price, image, destination, seats FROM packages ORDER BY id DESC");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management | TravelCore</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f8fafc;
            color: #334155;
            -webkit-font-smoothing: antialiased;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 1);
            border-radius: 32px;
            box-shadow: 0 10px 30px -10px rgba(0, 0, 0, 0.06);
            overflow: hidden;
        }

        /* DataTable styles */
        table.dataTable {
            border-collapse: collapse !important;
            width: 100% !important;
        }
        table.dataTable thead th {
            border-bottom: 2px solid #f1f5f9 !important;
            color: #94a3b8;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            padding: 18px 20px !important;
            background: #fafbfc;
            font-weight: 700;
        }
        table.dataTable tbody td {
            border-bottom: 1px solid #f8fafc !important;
            vertical-align: middle;
        }
        table.dataTable tbody tr:last-child td {
            border-bottom: none !important;
        }

        .dataTables_filter {
            float: none !important;
            text-align: left;
        }
        .dataTables_filter label {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            color: #94a3b8;
            font-weight: 600;
        }
        .dataTables_filter input {
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            padding: 10px 18px;
            border-radius: 14px;
            outline: none;
            width: 280px;
            font-size: 13px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            transition: all 0.3s ease;
            color: #334155;
        }
        .dataTables_filter input:focus {
            border-color: #6366f1;
            background: white;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.08);
        }

        .dataTables_info {
            font-size: 12px;
            color: #94a3b8;
            font-weight: 600;
            padding-top: 8px;
        }

        .dataTables_length select {
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            padding: 8px 12px;
            border-radius: 10px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 13px;
            outline: none;
            cursor: pointer;
            color: #334155;
        }
        .dataTables_length label {
            font-size: 12px;
            color: #94a3b8;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .dataTables_wrapper .dataTables_paginate {
            padding-top: 8px;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button {
            border: none !important;
            border-radius: 10px;
            padding: 6px 14px;
            font-size: 13px;
            font-weight: 700;
            color: #64748b !important;
            background: transparent !important;
            transition: all 0.2s;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: #f1f5f9 !important;
            color: #4f46e5 !important;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current,
        .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
            background: #4f46e5 !important;
            color: white !important;
            border-radius: 10px;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button.disabled,
        .dataTables_wrapper .dataTables_paginate .paginate_button.disabled:hover {
            color: #cbd5e1 !important;
        }

        .pkg-img {
            width: 88px;
            height: 60px;
            border-radius: 14px;
            overflow: hidden;
            border: 2px solid #f1f5f9;
            flex-shrink: 0;
            background: #f8fafc;
        }
        .pkg-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }
        tr:hover .pkg-img img { transform: scale(1.08); }

        .action-btn {
            width: 38px;
            height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            border: 1.5px solid #f1f5f9;
            background: white;
            transition: all 0.25s ease;
            cursor: pointer;
            text-decoration: none;
        }
        .action-btn:hover { transform: translateY(-2px); }
        .action-btn.edit { color: #6366f1; }
        .action-btn.edit:hover { background: #6366f1; color: white; border-color: #6366f1; box-shadow: 0 6px 16px rgba(99,102,241,0.25); }
        .action-btn.view { color: #0ea5e9; }
        .action-btn.view:hover { background: #0ea5e9; color: white; border-color: #0ea5e9; box-shadow: 0 6px 16px rgba(14,165,233,0.25); }
        .action-btn.del { color: #ef4444; }
        .action-btn.del:hover { background: #ef4444; color: white; border-color: #ef4444; box-shadow: 0 6px 16px rgba(239,68,68,0.2); }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 10px;
            border-radius: 8px;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        .badge-indigo { background: #eef2ff; color: #4f46e5; }
        .badge-emerald { background: #ecfdf5; color: #059669; }
        .badge-amber { background: #fffbeb; color: #d97706; }
        .badge-rose { background: #fff1f2; color: #e11d48; }

        .page-load { animation: slideUp 0.5s cubic-bezier(0.2, 0.8, 0.2, 1); }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(18px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* Fix for DataTable inside glass card */
        .dataTables_wrapper { padding: 0; }
        #inventoryTable_wrapper > .dataTables_scroll { overflow: auto; }
    </style>
</head>

<body class="flex h-screen overflow-hidden">

    <?php include("sidebar.php"); ?>

    <main class="flex-1 overflow-y-auto p-6 md:p-10 page-load">

        <!-- Header -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6 mb-10">
            <div>
                <h1 class="text-4xl font-black text-slate-900 tracking-tighter italic">
                    Tour<span class="text-indigo-600">Inventory</span>
                </h1>
                <p class="text-slate-400 font-bold text-xs uppercase tracking-[0.3em] mt-1">
                    Global Experience Management
                </p>
            </div>
            <a href="add-package.php"
               class="px-7 py-3.5 bg-indigo-600 text-white rounded-2xl font-black shadow-lg shadow-indigo-100 hover:bg-indigo-700 hover:-translate-y-0.5 transition-all flex items-center gap-3 text-sm">
                <i class="fa-solid fa-plus-circle"></i> Create New Experience
            </a>
        </div>

        <!-- Error / Success Message -->
        <?php if(isset($_GET['msg']) && $_GET['msg'] == 'error'): ?>
        <div class="mb-6 p-4 bg-rose-50 border border-rose-200 rounded-2xl text-rose-600 font-semibold text-sm flex items-center gap-3">
            <i class="fa-solid fa-triangle-exclamation"></i>
            Delete failed: <?php echo htmlspecialchars($_GET['err'] ?? 'Unknown error'); ?>
        </div>
        <?php endif; ?>

        <!-- Table Card -->
        <div class="glass-card">
            <!-- Top bar inside card -->
            <div class="flex flex-col md:flex-row justify-between items-center gap-4 px-8 pt-7 pb-4 border-b border-slate-50">
                <div>
                    <span class="text-slate-800 font-black text-lg">All Packages</span>
                    <span class="ml-3 badge badge-indigo"><?php echo mysqli_num_rows($res); ?> Total</span>
                </div>
                <!-- DataTable search will inject here -->
                <div id="dt-search-slot"></div>
            </div>

            <div class="px-8 pb-8 pt-4 overflow-x-auto">
                <table id="inventoryTable" class="display responsive nowrap w-full">
                    <thead>
                        <tr>
                            <th class="text-left" style="width:60px;">ID</th>
                            <th class="text-left" style="width:100px;">Photo</th>
                            <th class="text-left">Package Details</th>
                            <th class="text-left" style="width:120px;">Bookings</th>
                            <th class="text-left" style="width:130px;">Price</th>
                            <th class="text-center" style="width:130px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Reset pointer if needed
                        if($res) mysqli_data_seek($res, 0);
                        while($row = mysqli_fetch_assoc($res)):
                            $booking_count = isset($row['booking_count']) ? intval($row['booking_count']) : 0;
                            $seats         = intval($row['seats'] ?? 20);
                            $available     = max(0, $seats - $booking_count);
                            $avail_pct     = $seats > 0 ? round(($available / $seats) * 100) : 0;
                            $avail_class   = $available == 0 ? 'badge-rose' : ($available <= 5 ? 'badge-amber' : 'badge-emerald');
                            $avail_label   = $available == 0 ? 'Full' : $available . ' Left';

                            // Image path fix
                            $img_src = '../' . $row['image'];
                            if(empty($row['image']) || !file_exists($img_src)){
                                $img_src = 'https://placehold.co/200x120/e2e8f0/94a3b8?text=No+Image';
                            }
                        ?>
                        <tr class="group">
                            <!-- ID -->
                            <td class="py-5 px-5">
                                <span class="text-xs font-black text-slate-300 italic">#<?php echo $row['id']; ?></span>
                            </td>

                            <!-- Photo -->
                            <td class="py-5 px-5">
                                <div class="pkg-img">
                                    <img src="<?php echo htmlspecialchars($img_src); ?>"
                                         alt="<?php echo htmlspecialchars($row['title']); ?>"
                                         loading="lazy"
                                         onerror="this.src='https://placehold.co/200x120/e2e8f0/94a3b8?text=No+Image'">
                                </div>
                            </td>

                            <!-- Package Details -->
                            <td class="py-5 px-3">
                                <div class="font-black text-slate-800 text-base group-hover:text-indigo-600 transition-colors leading-tight">
                                    <?php echo htmlspecialchars($row['title']); ?>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 mt-2">
                                    <span class="badge badge-indigo">
                                        <i class="fa-solid fa-location-dot text-[9px]"></i>
                                        <?php echo htmlspecialchars($row['destination']); ?>
                                    </span>
                                    <?php if(!empty($row['location'])): ?>
                                    <span class="text-xs text-slate-400 font-semibold">
                                        <i class="fa-solid fa-route mr-1 text-slate-300"></i><?php echo htmlspecialchars($row['location']); ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </td>

                            <!-- Bookings / Availability -->
                            <td class="py-5 px-3">
                                <div class="text-sm font-black text-slate-700"><?php echo $booking_count; ?> / <?php echo $seats; ?></div>
                                <div class="mt-1.5 w-20 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full <?php echo $available == 0 ? 'bg-rose-400' : ($available <= 5 ? 'bg-amber-400' : 'bg-emerald-400'); ?>"
                                         style="width: <?php echo 100 - $avail_pct; ?>%"></div>
                                </div>
                                <span class="badge mt-1.5 <?php echo $avail_class; ?>"><?php echo $avail_label; ?></span>
                            </td>

                            <!-- Price -->
                            <td class="py-5 px-3">
                                <div class="text-xl font-black text-slate-900 tracking-tight">
                                    ₹<?php echo number_format($row['price']); ?>
                                </div>
                                <div class="text-[10px] font-black text-emerald-500 uppercase tracking-widest mt-0.5">per adult</div>
                            </td>

                            <!-- Actions -->
                            <td class="py-5 px-5 text-center">
                                <div class="flex justify-center items-center gap-2">
                                    <!-- View on site -->
                                    <a href="../package-details.php?id=<?php echo $row['id']; ?>"
                                       target="_blank"
                                       class="action-btn view" title="View on Site">
                                        <i class="fa-solid fa-eye text-sm"></i>
                                    </a>
                                    <!-- Edit -->
                                    <a href="edit-package.php?id=<?php echo $row['id']; ?>"
                                       class="action-btn edit" title="Edit Package">
                                        <i class="fa-solid fa-pen-nib text-sm"></i>
                                    </a>
                                    <!-- Delete -->
                                    <button onclick="confirmDelete(<?php echo $row['id']; ?>, '<?php echo addslashes(htmlspecialchars($row['title'])); ?>')"
                                            class="action-btn del" title="Delete Package">
                                        <i class="fa-solid fa-trash-can text-sm"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>

    <script>
        $(document).ready(function () {
            var table = $('#inventoryTable').DataTable({
                deferRender: true,
                pageLength: 10,
                responsive: true,
                ordering: true,
                stateSave: false,   // false rakho - stale state se errors avoid hote hain
                columnDefs: [
                    { orderable: false, targets: [1, 5] } // Photo & Actions column non-sortable
                ],
                language: {
                    search: "",
                    searchPlaceholder: "Search packages...",
                    info: "Showing _START_–_END_ of _TOTAL_ packages",
                    infoEmpty: "No packages found",
                    paginate: {
                        next:     '<i class="fa-solid fa-chevron-right"></i>',
                        previous: '<i class="fa-solid fa-chevron-left"></i>'
                    }
                },
                // Move filter into our custom slot
                initComplete: function() {
                    var searchInput = $('#inventoryTable_filter');
                    searchInput.detach().appendTo('#dt-search-slot');
                    searchInput.find('label').css({ display: 'flex', alignItems: 'center', gap: '8px' });
                }
            });
        });

        function confirmDelete(id, title) {
            Swal.fire({
                title: 'Delete Package?',
                html: `<span style="color:#64748b;font-size:14px;">
                    "<b>${title}</b>" permanently delete ho jayega.<br>
                    Bookings, reviews, aur images bhi hata diye jayenge.
                </span>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: '<i class="fa-solid fa-trash-can mr-2"></i> Haan, Delete Karo',
                cancelButtonText: 'Rakhna Hai',
                customClass: {
                    popup: 'rounded-3xl',
                    confirmButton: 'rounded-xl px-5 py-3 font-bold text-sm',
                    cancelButton:  'rounded-xl px-5 py-3 font-bold text-sm'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'packages.php?delete_id=' + id;
                }
            });
        }

        // Toast messages
        const urlParams = new URLSearchParams(window.location.search);
        if(urlParams.get('msg') === 'deleted') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'Package delete ho gaya!',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
        }
        if(urlParams.get('msg') === 'error') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'error',
                title: 'Delete failed!',
                text: urlParams.get('err') || 'Unknown error',
                showConfirmButton: false,
                timer: 5000,
                timerProgressBar: true
            });
        }
    </script>
</body>
</html>