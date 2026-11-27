<?php
session_start();
include("../db.php");

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Only Superadmin can access this page
if ($_SESSION['admin_role'] !== 'superadmin') {
    echo "<script>alert('Access Denied! Only Superadmin can view this page.'); window.location.href='dashboard.php';</script>";
    exit();
}

$admin_id = $_SESSION['admin_id'];

// --- ACTION: DELETE STAFF ---
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    if ($id === $admin_id) {
        header("Location: staff.php?msg=cannot_delete_self");
    } else {
        mysqli_query($conn, "DELETE FROM admins WHERE id='$id'");
        header("Location: staff.php?msg=deleted");
    }
    exit();
}

// --- ACTION: TOGGLE STATUS ---
if (isset($_GET['toggle']) && isset($_GET['s'])) {
    $id = intval($_GET['toggle']);
    if ($id === $admin_id) {
        header("Location: staff.php?msg=cannot_block_self");
    } else {
        $new_status = $_GET['s'] === 'active' ? 'blocked' : 'active';
        mysqli_query($conn, "UPDATE admins SET status='$new_status' WHERE id='$id'");
        header("Location: staff.php?msg=status_updated");
    }
    exit();
}

// --- ACTION: SAVE (ADD / EDIT) ---
if (isset($_POST['save_staff'])) {
    $fullname = mysqli_real_escape_string($conn, $_POST['fullname']);
    $username = mysqli_real_escape_string($conn, strtolower(trim($_POST['username'])));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    $c_id = intval($_POST['staff_id']);

    if ($c_id > 0) {
        mysqli_query($conn, "UPDATE admins SET fullname='$fullname', username='$username', email='$email', password='$password', role='$role' WHERE id=$c_id");
        header("Location: staff.php?msg=updated");
    } else {
        $check = mysqli_query($conn, "SELECT id FROM admins WHERE username='$username' OR email='$email'");
        if (mysqli_num_rows($check) > 0) {
            header("Location: staff.php?msg=exists");
        } else {
            mysqli_query($conn, "INSERT INTO admins (fullname, username, email, password, role) VALUES ('$fullname', '$username', '$email', '$password', '$role')");
            header("Location: staff.php?msg=added");
        }
    }
    exit();
}

// --- FETCH FOR EDIT ---
$edit_data = null;
if (isset($_GET['edit'])) {
    $e_id = intval($_GET['edit']);
    $edit_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM admins WHERE id=$e_id"));
}

// --- FETCH ALL STAFF ---
$staff_query = mysqli_query($conn, "SELECT * FROM admins ORDER BY id ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Management | Admin Panel</title>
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
                <h1 class="text-3xl font-black text-slate-900 tracking-tight">Staff & <span class="text-indigo-600">Permissions</span></h1>
                <p class="text-slate-400 font-bold text-xs uppercase tracking-[0.2em] mt-1">Manage Sub-Admins & Roles</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left Side: Form -->
            <div class="lg:col-span-1">
                <div class="glass-card p-6 border-t-4 border-t-indigo-500">
                    <h3 class="font-black text-lg mb-6"><?php echo $edit_data ? 'Update Staff Member' : 'Add New Staff'; ?></h3>
                    <form method="POST" action="">
                        <input type="hidden" name="staff_id" value="<?php echo $edit_data['id'] ?? 0; ?>">
                        
                        <div class="mb-4">
                            <label class="label-text">Full Name</label>
                            <input type="text" name="fullname" value="<?php echo $edit_data['fullname'] ?? ''; ?>" required class="input-field" placeholder="John Doe">
                        </div>
                        <div class="mb-4">
                            <label class="label-text">Username (Unique)</label>
                            <input type="text" name="username" value="<?php echo $edit_data['username'] ?? ''; ?>" required class="input-field" placeholder="johndoe123">
                        </div>
                        <div class="mb-4">
                            <label class="label-text">Email Address</label>
                            <input type="email" name="email" value="<?php echo $edit_data['email'] ?? ''; ?>" required class="input-field" placeholder="admin@domain.com">
                        </div>
                        <div class="mb-4">
                            <label class="label-text">Password (Visible)</label>
                            <input type="text" name="password" value="<?php echo $edit_data['password'] ?? ''; ?>" required class="input-field" placeholder="Secure Password">
                        </div>
                        <div class="mb-6">
                            <label class="label-text">System Role</label>
                            <select name="role" class="input-field">
                                <option value="staff" <?php echo (isset($edit_data['role']) && $edit_data['role'] == 'staff') ? 'selected' : ''; ?>>Staff (Limited Access)</option>
                                <option value="superadmin" <?php echo (isset($edit_data['role']) && $edit_data['role'] == 'superadmin') ? 'selected' : ''; ?>>Superadmin (Full Access)</option>
                            </select>
                        </div>

                        <button type="submit" name="save_staff" class="w-full bg-indigo-600 text-white font-black py-3 rounded-xl hover:bg-indigo-700 transition-all shadow-lg shadow-indigo-200">
                            <?php echo $edit_data ? 'Update Account' : 'Create Account'; ?>
                        </button>
                        
                        <?php if($edit_data): ?>
                            <a href="staff.php" class="block text-center mt-3 text-xs font-bold text-slate-400 hover:text-slate-600">Cancel Edit</a>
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
                                <th class="p-5">Team Member</th>
                                <th class="p-5">Credentials</th>
                                <th class="p-5 text-center">Status</th>
                                <th class="p-5 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <?php while($row = mysqli_fetch_assoc($staff_query)): ?>
                            <tr class="hover:bg-slate-50/50 transition-colors group">
                                <td class="p-5">
                                    <div class="font-black text-sm text-slate-800"><?php echo htmlspecialchars($row['fullname']); ?></div>
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded text-[9px] font-black uppercase <?php echo $row['role'] == 'superadmin' ? 'bg-purple-100 text-purple-600' : 'bg-blue-100 text-blue-600'; ?>"><i class="fa-solid <?php echo $row['role'] == 'superadmin' ? 'fa-crown' : 'fa-user'; ?> mr-1"></i><?php echo $row['role']; ?></span>
                                </td>
                                <td class="p-5 text-xs font-semibold text-slate-500">
                                    <div>@<?php echo htmlspecialchars($row['username']); ?></div>
                                    <div class="mt-1"><?php echo htmlspecialchars($row['email']); ?></div>
                                </td>
                                <td class="p-5 text-center">
                                    <a href="staff.php?toggle=<?php echo $row['id']; ?>&s=<?php echo $row['status']; ?>" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-[10px] font-black uppercase tracking-widest transition <?php echo ($row['status'] == 'active') ? 'bg-emerald-50 text-emerald-600 hover:bg-rose-50 hover:text-rose-600' : 'bg-rose-50 text-rose-600 hover:bg-emerald-50 hover:text-emerald-600'; ?>" title="Click to Toggle Access">
                                        <?php echo $row['status'] == 'active' ? 'ACTIVE' : 'BLOCKED'; ?>
                                    </a>
                                </td>
                                <td class="p-5 text-center">
                                    <div class="flex justify-center items-center gap-2">
                                        <a href="staff.php?edit=<?php echo $row['id']; ?>" class="w-8 h-8 flex items-center justify-center bg-blue-50 text-blue-500 rounded-lg hover:bg-blue-500 hover:text-white transition"><i class="fa-solid fa-pen-to-square"></i></a>
                                        <a href="staff.php?delete=<?php echo $row['id']; ?>" onclick="return confirm('Permanently remove this team member?')" class="w-8 h-8 flex items-center justify-center bg-rose-50 text-rose-500 rounded-lg hover:bg-rose-500 hover:text-white transition"><i class="fa-solid fa-trash"></i></a>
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
</body>
</html>