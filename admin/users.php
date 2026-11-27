<?php
session_start();
include("../db.php"); // Database connection

/* ADMIN LOGIN CHECK */
if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit();
}

/* DELETE LOGIC */
if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM registration WHERE id='$id'");
    header("Location: users.php?msg=deleted");
    exit();
}

/* BLOCK/UNBLOCK LOGIC */
if(isset($_GET['action']) && isset($_GET['id'])){
    $id = intval($_GET['id']);
    $st = ($_GET['action'] == 'block') ? 'blocked' : 'active';
    mysqli_query($conn, "UPDATE registration SET status='$st' WHERE id='$id'");
    header("Location: users.php");
    exit();
}

/* SIRF USERS KO FETCH KARNA HAI */
$res = mysqli_query($conn, "SELECT * FROM registration ORDER BY id DESC");
$total_users = mysqli_num_rows($res);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users | Admin Panel</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;700;800&display=swap" rel="stylesheet">

    <style>
        * { font-family: 'Plus Jakarta Sans', sans-serif; }
        body { background: linear-gradient(135deg, #e0e7ff 0%, #f3f4f6 100%); min-height: 100vh; }
        .glass-card { background: rgba(255, 255, 255, 0.7); backdrop-filter: blur(15px); border: 1px solid rgba(255, 255, 255, 0.4); border-radius: 24px; }
        .dataTables_wrapper .dataTables_filter input { background: white; border: 1px solid #ddd; border-radius: 12px; padding: 8px 15px; outline: none; }
        table.dataTable thead th { border-bottom: 2px solid #f1f5f9; color: #64748b; font-size: 12px; text-transform: uppercase; }
        table.dataTable td { border-bottom: 1px solid rgba(0,0,0,0.02); }
    </style>
</head>

<body class="flex">

    <?php include("sidebar.php"); ?>

    <main class="flex-1 p-8 h-screen overflow-y-auto">
        <div class="flex justify-between items-end mb-8">
            <div>
                <h1 class="text-3xl font-black text-slate-800">User <span class="text-indigo-600">Database</span></h1>
                <p class="text-slate-500 font-medium">Managing registered website users.</p>
            </div>
            <div class="glass-card px-6 py-3 flex items-center gap-4">
                <div class="w-10 h-10 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center"><i class="fa-solid fa-users"></i></div>
                <div>
                    <p class="text-xs font-bold text-slate-400">TOTAL USERS</p>
                    <p class="text-xl font-black"><?php echo $total_users; ?></p>
                </div>
            </div>
        </div>

        <div class="glass-card p-6 shadow-xl">
            <table id="usersTable" class="w-full">
                <thead>
                    <tr>
                        <th class="px-4 py-3">User Profile</th>
                        <th class="px-4 py-3">Contact</th>
                        <th class="px-4 py-3">Location</th>
                        <th class="px-4 py-3 text-center">Account Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = mysqli_fetch_assoc($res)){ ?>
                    <tr class="hover:bg-white/50 transition-all">
                        <td class="px-4 py-4">
                            <div class="flex items-center gap-3">
                                <?php $img_path = !empty($row['profile_photo']) ? "../uploads/profile/".$row['profile_photo'] : "https://ui-avatars.com/api/?name=".urlencode($row['fullname'])."&background=random"; ?>
                                <img src="<?php echo $img_path; ?>" class="w-11 h-11 rounded-2xl object-cover border-2 border-white shadow-sm">
                                <div>
                                    <p class="font-bold text-slate-800"><?php echo $row['fullname']; ?></p>
                                    <p class="text-xs text-slate-400 font-semibold italic">@<?php echo $row['username']; ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-4">
                            <div class="text-sm font-medium text-slate-600"><i class="fa-regular fa-envelope text-indigo-400 mr-1"></i> <?php echo $row['email']; ?></div>
                            <div class="text-xs text-slate-400 mt-1"><i class="fa-solid fa-phone-flip mr-1"></i> <?php echo !empty($row['phone']) ? $row['phone'] : 'N/A'; ?></div>
                        </td>
                        <td class="px-4 py-4 text-xs font-bold text-slate-500">
                            <?php echo !empty($row['city']) ? $row['city'].', '.$row['state'] : '<span class="text-slate-300">Not Set</span>'; ?>
                        </td>
                        <td class="px-4 py-4 text-center">
                            <?php if($row['status'] == 'active'){ ?>
                                <span class="bg-emerald-100 text-emerald-600 px-3 py-1 rounded-full text-[11px] font-bold border border-emerald-200">● Active</span>
                            <?php } else { ?>
                                <span class="bg-rose-100 text-rose-600 px-3 py-1 rounded-full text-[11px] font-bold border border-rose-200">● Blocked</span>
                            <?php } ?>
                        </td>
                        <td class="px-4 py-4">
                            <div class="flex justify-end gap-2">
                                <a href="edit-user.php?id=<?php echo $row['id']; ?>" class="w-9 h-9 flex items-center justify-center bg-blue-50 text-blue-600 rounded-xl hover:bg-blue-600 hover:text-white transition-all shadow-sm">
                                    <i class="fa-solid fa-user-pen text-xs"></i>
                                </a>
                                <a href="users.php?delete=<?php echo $row['id']; ?>" onclick="return confirm('Confirm Delete?')" class="w-9 h-9 flex items-center justify-center bg-rose-50 text-rose-600 rounded-xl hover:bg-rose-600 hover:text-white transition-all shadow-sm">
                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                </a>
                                <?php if($row['status'] == 'active'){ ?>
                                    <a href="users.php?action=block&id=<?php echo $row['id']; ?>" class="w-9 h-9 flex items-center justify-center bg-amber-50 text-amber-600 rounded-xl hover:bg-amber-600 hover:text-white transition-all shadow-sm" title="Block">
                                        <i class="fa-solid fa-ban text-xs"></i>
                                    </a>
                                <?php } else { ?>
                                    <a href="users.php?action=unblock&id=<?php echo $row['id']; ?>" class="w-9 h-9 flex items-center justify-center bg-emerald-50 text-emerald-600 rounded-xl hover:bg-emerald-600 hover:text-white transition-all shadow-sm" title="Unblock">
                                        <i class="fa-solid fa-check-double text-xs"></i>
                                    </a>
                                <?php } ?>
                            </div>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </main>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#usersTable').DataTable({
                "pageLength": 10,
                "language": { "search": "", "searchPlaceholder": "Search users..." }
            });
        });
    </script>
</body>
</html>