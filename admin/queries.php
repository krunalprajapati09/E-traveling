<?php
session_start();
include("../db.php");

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// --- AUTO-CREATE TABLE ---
$conn->query("CREATE TABLE IF NOT EXISTS contact_queries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    status VARCHAR(20) DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// --- ACTION: MARK AS RESOLVED ---
if (isset($_GET['resolve'])) {
    $id = intval($_GET['resolve']);
    mysqli_query($conn, "UPDATE contact_queries SET status='Resolved' WHERE id='$id'");
    header("Location: queries.php?msg=resolved");
    exit();
}

// --- ACTION: DELETE QUERY ---
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM contact_queries WHERE id='$id'");
    header("Location: queries.php?msg=deleted");
    exit();
}

// --- FETCH QUERIES ---
$query_res = mysqli_query($conn, "SELECT * FROM contact_queries ORDER BY CASE WHEN status='Pending' THEN 1 ELSE 2 END, id DESC");
$total_queries = mysqli_num_rows($query_res);
$pending_count = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM contact_queries WHERE status='Pending'"))[0] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inquiries Management | Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap');
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background: #f8fafc; 
            color: #334155; 
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 1);
            border-radius: 24px;
            box-shadow: 0 10px 30px -10px rgba(0, 0, 0, 0.05);
        }
        .msg-box {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;  
            overflow: hidden;
        }
    </style>
</head>
<body class="flex h-screen overflow-hidden">

    <?php include("sidebar.php"); ?>

    <main class="flex-1 overflow-y-auto p-6 md:p-10">
        
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6 mb-10">
            <div>
                <h1 class="text-3xl font-black text-slate-900 tracking-tight">Support <span class="text-indigo-600">Inquiries</span></h1>
                <p class="text-slate-400 font-bold text-xs uppercase tracking-[0.2em] mt-1">Resolve Customer Queries</p>
            </div>
            
            <div class="flex gap-4">
                <div class="glass-card px-6 py-3 flex items-center gap-4 border-l-4 border-l-amber-400">
                    <div class="w-10 h-10 bg-amber-50 text-amber-500 rounded-full flex items-center justify-center text-lg"><i class="fa-solid fa-clock"></i></div>
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Pending</p>
                        <p class="text-2xl font-black text-slate-700"><?php echo $pending_count; ?></p>
                    </div>
                </div>
                <div class="glass-card px-6 py-3 flex items-center gap-4 border-l-4 border-l-emerald-400">
                    <div class="w-10 h-10 bg-emerald-50 text-emerald-500 rounded-full flex items-center justify-center text-lg"><i class="fa-solid fa-check-double"></i></div>
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Total</p>
                        <p class="text-2xl font-black text-slate-700"><?php echo $total_queries; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="glass-card overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50/50">
                    <tr class="text-[10px] font-black text-slate-400 uppercase tracking-widest border-b border-slate-100">
                        <th class="p-6">User Info</th>
                        <th class="p-6">Subject & Message</th>
                        <th class="p-6 text-center">Status</th>
                        <th class="p-6 text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <?php if(mysqli_num_rows($query_res) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($query_res)): ?>
                        <tr class="hover:bg-slate-50/50 transition-colors group">
                            <td class="p-6 w-1/4">
                                <p class="font-bold text-slate-800 text-sm"><?php echo htmlspecialchars($row['name']); ?></p>
                                <a href="mailto:<?php echo htmlspecialchars($row['email']); ?>" class="text-xs text-indigo-500 font-semibold mt-1 hover:underline flex items-center gap-1">
                                    <i class="fa-solid fa-envelope"></i> <?php echo htmlspecialchars($row['email']); ?>
                                </a>
                                <p class="text-[10px] text-slate-400 mt-2 font-bold"><i class="fa-regular fa-calendar mr-1"></i> <?php echo date('d M Y, h:i A', strtotime($row['created_at'])); ?></p>
                            </td>
                            <td class="p-6 w-2/4">
                                <p class="font-black text-slate-700 mb-1"><?php echo htmlspecialchars($row['subject']); ?></p>
                                <p class="text-sm text-slate-500 font-medium msg-box" title="<?php echo htmlspecialchars($row['message']); ?>">
                                    <?php echo nl2br(htmlspecialchars($row['message'])); ?>
                                </p>
                            </td>
                            <td class="p-6 text-center">
                                <?php if($row['status'] == 'Pending'): ?>
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-[10px] font-black uppercase tracking-widest bg-amber-50 text-amber-600 border border-amber-100"><i class="fa-solid fa-spinner animate-spin"></i> Pending</span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-[10px] font-black uppercase tracking-widest bg-emerald-50 text-emerald-600 border border-emerald-100"><i class="fa-solid fa-check"></i> Resolved</span>
                                <?php endif; ?>
                            </td>
                            <td class="p-6 text-center">
                                <div class="flex justify-center items-center gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                    <?php if($row['status'] == 'Pending'): ?>
                                        <a href="queries.php?resolve=<?php echo $row['id']; ?>" class="w-9 h-9 flex items-center justify-center bg-emerald-500 text-white rounded-xl hover:bg-emerald-600 shadow-lg shadow-emerald-200 transition" title="Mark as Resolved">
                                            <i class="fa-solid fa-check"></i>
                                        </a>
                                    <?php endif; ?>
                                    <a href="mailto:<?php echo htmlspecialchars($row['email']); ?>?subject=Re: <?php echo urlencode($row['subject']); ?>" class="w-9 h-9 flex items-center justify-center bg-indigo-500 text-white rounded-xl hover:bg-indigo-600 shadow-lg shadow-indigo-200 transition" title="Reply via Email">
                                        <i class="fa-solid fa-reply"></i>
                                    </a>
                                    <a href="queries.php?delete=<?php echo $row['id']; ?>" onclick="return confirm('Delete this query permanently?')" class="w-9 h-9 flex items-center justify-center bg-rose-50 text-rose-500 rounded-xl hover:bg-rose-500 hover:text-white transition" title="Delete">
                                        <i class="fa-solid fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4" class="p-10 text-center text-slate-400 font-bold">No inquiries found! 🎉</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
    
    <script>
        const urlParams = new URLSearchParams(window.location.search);
        if(urlParams.get('msg') === 'resolved') Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Query marked as Resolved!', showConfirmButton: false, timer: 3000 });
        if(urlParams.get('msg') === 'deleted') Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Query deleted successfully!', showConfirmButton: false, timer: 3000 });
    </script>
</body>
</html>