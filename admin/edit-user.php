<?php
session_start();
include("../db.php");

/* ADMIN LOGIN CHECK */
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// 1. User ki details fetch karna (SQL schema ke hisab se)
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $query = mysqli_query($conn, "SELECT * FROM registration WHERE id='$id'");
    $user = mysqli_fetch_assoc($query);

    if (!$user) {
        header("Location: users.php");
        exit();
    }
} else {
    header("Location: users.php");
    exit();
}

// 2. UPDATE LOGIC (Sari details save karne ke liye - Based on your SQL)
if (isset($_POST['update_user'])) {
    $uid = intval($_POST['user_id']);
    $fullname = mysqli_real_escape_string($conn, $_POST['fullname'] ?? '');
    $username = mysqli_real_escape_string($conn, $_POST['username'] ?? '');
    $email    = mysqli_real_escape_string($conn, $_POST['email'] ?? '');
    $password = mysqli_real_escape_string($conn, $_POST['password'] ?? '');
    $phone    = mysqli_real_escape_string($conn, $_POST['phone'] ?? '');
    $dob      = mysqli_real_escape_string($conn, $_POST['dob'] ?? '');
    $gender   = mysqli_real_escape_string($conn, $_POST['gender'] ?? '');
    $marital  = mysqli_real_escape_string($conn, $_POST['marital'] ?? '');
    $zipcode  = mysqli_real_escape_string($conn, $_POST['zipcode'] ?? '');
    $city     = mysqli_real_escape_string($conn, $_POST['city'] ?? '');
    $state    = mysqli_real_escape_string($conn, $_POST['state'] ?? '');
    $country  = mysqli_real_escape_string($conn, $_POST['country'] ?? '');
    $address  = mysqli_real_escape_string($conn, $_POST['address'] ?? '');
    $bio      = mysqli_real_escape_string($conn, $_POST['bio'] ?? '');
    $role     = mysqli_real_escape_string($conn, $_POST['role'] ?? '');
    $status   = mysqli_real_escape_string($conn, $_POST['status'] ?? '');

    // --- IMAGE UPDATE LOGIC ---
    $img_update = "";
    if (isset($_POST['remove_photo']) && $_POST['remove_photo'] == '1') {
        $img_update = ", profile_photo='default.png'";
    } elseif (!empty($_FILES['profile_photo']['name'])) {
        $ext = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
        $new_name = "user_" . time() . "." . $ext;
        if (!is_dir('../uploads/profile')) {
            mkdir('../uploads/profile', 0777, true);
        }
        move_uploaded_file($_FILES['profile_photo']['tmp_name'], "../uploads/profile/" . $new_name);
        $img_update = ", profile_photo='$new_name'";
    }

    $sql = "UPDATE registration SET 
            fullname='$fullname', 
            username='$username', 
            email='$email', 
            PASSWORD='$password', 
            phone='$phone', 
            dob='$dob',
            gender='$gender',
           
            zipcode='$zipcode',
            city='$city',
            state='$state',
            country='$country',
            address='$address', 
            bio='$bio',
            role='$role', 
            status='$status'
            $img_update
            WHERE id='$uid'";

    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('User Data Updated Successfully!'); window.location.href='users.php';</script>";
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User | Admin Panel</title>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        :root {
            --glass: rgba(255, 255, 255, 0.7);
            --glass-border: rgba(255, 255, 255, 0.3);
            --primary: #6366f1;
            --text: #1e293b;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #e0e7ff 0%, #f3f4f6 100%);
            min-height: 100vh;
            display: flex;
            color: var(--text);
        }

        /* Main Content Area */
        .main-content {
            flex: 1;
            padding: 40px;
            overflow-y: auto;
        }

        /* Glass Card */
        .glass-card {
            background: var(--glass);
            backdrop-filter: blur(15px);
            border: 1px solid var(--glass-border);
            border-radius: 30px;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.05);
            max-width: 1000px;
            margin: 0 auto;
        }

        .profile-img {
            width: 120px;
            height: 120px;
            border-radius: 25px;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .form-label {
            display: block;
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 8px;
            margin-left: 5px;
        }

        .input-field {
            width: 100%;
            background: rgba(255, 255, 255, 0.5);
            border: 1px solid rgba(0, 0, 0, 0.05);
            padding: 12px 18px;
            border-radius: 15px;
            font-size: 14px;
            font-weight: 600;
            color: var(--text);
            transition: 0.3s;
        }

        .input-field:focus {
            background: white;
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
        }

        .section-title {
            font-size: 14px;
            font-weight: 800;
            color: var(--primary);
            border-bottom: 2px solid rgba(99, 102, 241, 0.1);
            padding-bottom: 10px;
            margin-top: 20px;
            margin-bottom: 20px;
            grid-column: span 12;
        }

        .btn-update {
            background: var(--primary);
            color: white;
            padding: 15px 30px;
            border-radius: 18px;
            font-weight: 800;
            font-size: 15px;
            border: none;
            cursor: pointer;
            transition: 0.3s;
            box-shadow: 0 10px 20px rgba(99, 102, 241, 0.2);
        }

        .btn-update:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 25px rgba(99, 102, 241, 0.3);
            background: #4f46e5;
        }

        .fade-in {
            animation: fadeIn 0.6s ease forwards;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>

<body>

    <?php include("sidebar.php"); ?>

    <div class="main-content">
        <div class="glass-card fade-in">
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                <input type="hidden" name="remove_photo" id="remove_flag" value="0">

                <div class="flex items-center justify-between mb-10">
                    <div class="flex items-center gap-6">
                        <div class="relative group">
                            <?php
                            $photo = (!empty($user['profile_photo']) && $user['profile_photo'] !== 'default.png') ? "../uploads/profile/" . $user['profile_photo'] : "https://ui-avatars.com/api/?name=" . urlencode($user['fullname']) . "&background=random";
                            ?>
                            <img id="img-preview" src="<?php echo $photo; ?>" class="profile-img" alt="Profile">
                            <label for="p_photo" class="absolute bottom-0 right-0 bg-indigo-600 w-8 h-8 rounded-full flex items-center justify-center text-white cursor-pointer hover:bg-indigo-700 shadow-lg transition" title="Change Photo"><i class="fa-solid fa-camera text-xs"></i></label>
                            <input type="file" id="p_photo" name="profile_photo" class="hidden" accept="image/*" onchange="previewPhoto(this)">
                            <button type="button" onclick="removePhoto()" class="absolute top-0 right-0 bg-rose-500 w-6 h-6 rounded-full flex items-center justify-center text-white cursor-pointer hover:bg-rose-600 shadow-lg transition" title="Remove Photo"><i class="fa-solid fa-xmark text-xs"></i></button>
                        </div>
                        <div>
                            <h1 class="text-3xl font-black text-slate-800"><?php echo htmlspecialchars($user['fullname']); ?></h1>
                            <p class="text-indigo-600 font-bold">@<?php echo htmlspecialchars($user['username']); ?> • ID: #<?php echo $user['id']; ?></p>
                        </div>
                    </div>
                    <a href="users.php" class="bg-white/50 hover:bg-white p-3 px-5 rounded-2xl text-sm font-bold transition-all border border-white/40">
                        <i class="fa-solid fa-arrow-left mr-2"></i> Back
                    </a>
                </div>


                <div class="grid grid-cols-12 gap-6">

                    <div class="section-title"><i class="fa-solid fa-lock mr-2"></i> Credentials & Identity</div>

                    <div class="col-span-12 md:col-span-4">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="fullname" class="input-field" value="<?php echo htmlspecialchars($user['fullname'] ?? ''); ?>" required>
                    </div>

                    <div class="col-span-12 md:col-span-4">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="input-field" value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>" required>
                    </div>

                    <div class="col-span-12 md:col-span-4">
                        <label class="form-label">Login Password (Visible)</label>
                        <input type="text" name="password" class="input-field" style="color: #ef4444; letter-spacing: 1px;" value="<?php echo htmlspecialchars($user['PASSWORD'] ?? ''); ?>" required>
                    </div>

                    <div class="section-title"><i class="fa-solid fa-address-book mr-2"></i> Contact & Personal Info</div>

                    <div class="col-span-12 md:col-span-4">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="input-field" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                    </div>

                    <div class="col-span-12 md:col-span-4">
                        <label class="form-label">Phone Number</label>
                        <input type="text" name="phone" class="input-field" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                    </div>

                    <div class="col-span-12 md:col-span-4">
                        <label class="form-label">Date of Birth</label>
                        <input type="date" name="dob" class="input-field" value="<?php echo $user['dob'] ?? ''; ?>">
                    </div>

                    <div class="col-span-12 md:col-span-4">
                        <label class="form-label">Gender</label>
                        <select name="gender" class="input-field">
                            <option value="Male" <?php if (($user['gender'] ?? '') == 'Male') echo 'selected'; ?>>Male</option>
                            <option value="Female" <?php if (($user['gender'] ?? '') == 'Female') echo 'selected'; ?>>Female</option>
                            <option value="Other" <?php if (($user['gender'] ?? '') == 'Other') echo 'selected'; ?>>Other</option>
                        </select>
                    </div>


                    <div class="col-span-12 md:col-span-4">
                        <label class="form-label">Zipcode</label>
                        <input type="text" name="zipcode" class="input-field" value="<?php echo htmlspecialchars($user['zipcode'] ?? ''); ?>">
                    </div>

                    <div class="section-title"><i class="fa-solid fa-map-location-dot mr-2"></i> Address Details</div>

                    <div class="col-span-12 md:col-span-4">
                        <label class="form-label">City</label>
                        <input type="text" name="city" class="input-field" value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>">
                    </div>

                    <div class="col-span-12 md:col-span-4">
                        <label class="form-label">State</label>
                        <input type="text" name="state" class="input-field" value="<?php echo htmlspecialchars($user['state'] ?? ''); ?>">
                    </div>

                    <div class="col-span-12 md:col-span-4">
                        <label class="form-label">Country</label>
                        <input type="text" name="country" class="input-field" value="<?php echo htmlspecialchars($user['country'] ?? ''); ?>">
                    </div>

                    <div class="col-span-12">
                        <label class="form-label">Full Address</label>
                        <textarea name="address" class="input-field" rows="2"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                    </div>

                    <div class="section-title"><i class="fa-solid fa-gears mr-2"></i> System & Bio</div>

                    <div class="col-span-12 md:col-span-4">
                        <label class="form-label">Account Role</label>
                        <select name="role" class="input-field" style="border-left: 5px solid var(--primary);">
                            <option value="user" <?php echo (($user['role'] ?? '') == 'user') ? 'selected' : ''; ?>>Normal User</option>
                            <option value="admin" <?php echo (($user['role'] ?? '') == 'admin') ? 'selected' : ''; ?>>Administrator</option>
                        </select>
                    </div>

                    <div class="col-span-12 md:col-span-4">
                        <label class="form-label">Account Status</label>
                        <select name="status" class="input-field" style="border-left: 5px solid <?php echo (($user['status'] ?? '') == 'active') ? '#10b981' : '#ef4444'; ?>;">
                            <option value="active" <?php echo (($user['status'] ?? '') == 'active') ? 'selected' : ''; ?>>Active (Full Access)</option>
                            <option value="blocked" <?php echo (($user['status'] ?? '') == 'blocked') ? 'selected' : ''; ?>>Blocked (No Access)</option>
                        </select>
                    </div>

                    <div class="col-span-12">
                        <label class="form-label">User Bio</label>
                        <textarea name="bio" class="input-field" rows="3" placeholder="Kuch bio likhein..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                    </div>

                </div>

                <div class="mt-10 flex justify-between items-center">
                    <a href="users.php?delete=<?php echo $user['id']; ?>" onclick="return confirm('Are you sure you want to completely delete this user? This action cannot be undone.')" class="bg-rose-50 text-rose-500 px-6 py-3 rounded-xl font-bold hover:bg-rose-500 hover:text-white transition-all shadow-sm flex items-center gap-2">
                        <i class="fa-solid fa-trash-can"></i> Delete User
                    </a>
                    <button type="submit" name="update_user" class="btn-update">
                        <i class="fa-solid fa-circle-check mr-2"></i> Save All Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function previewPhoto(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('img-preview').src = e.target.result;
                    document.getElementById('remove_flag').value = '0';
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        function removePhoto() {
            if (confirm("Are you sure you want to remove this profile photo?")) {
                document.getElementById('img-preview').src = 'https://ui-avatars.com/api/?name=<?php echo urlencode($user['fullname']); ?>&background=random';
                document.getElementById('remove_flag').value = '1';
                document.getElementById('p_photo').value = '';
            }
        }
    </script>
</body>

</html>