<?php
session_start();
include("db.php");

$errors = [];
$fields = [
    'fullname' => '', 'username' => '', 'email' => '', 'phone' => '', 
    'dob' => '', 'zipcode' => '', 'gender' => '', 'address' => '', 
    'city' => '', 'state' => '', 'country' => '', 'password' => '', 'bio' => ''
];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sabhi fields ko safely collect karna
    foreach ($fields as $key => $val) {
        $fields[$key] = mysqli_real_escape_string($conn, trim($_POST[$key] ?? ''));
    }
    $password2 = $_POST['password2'] ?? '';

    // 1. Basic Validations
    if (empty($fields['fullname'])) $errors['fullname'] = "Full Name zaroori hai.";
    if (empty($fields['password'])) $errors['password'] = "Password zaroori hai.";
    if ($fields['password'] !== $password2) $errors['password2'] = "Passwords match nahi hue.";

    // 2. Duplicate Username Check
    if (empty($fields['username'])) {
        $errors['username'] = "Username zaroori hai.";
    } else {
        $stmt_u = $conn->prepare("SELECT id FROM registration WHERE username = ?");
        $stmt_u->bind_param("s", $fields['username']);
        $stmt_u->execute();
        if ($stmt_u->get_result()->num_rows > 0) {
            $errors['username'] = "Yeh username pehle se kisi ne le liya hai.";
        }
        $stmt_u->close();
    }

    // 3. Duplicate Email Check
    if (empty($fields['email'])) {
        $errors['email'] = "Email zaroori hai.";
    } else {
        $stmt_e = $conn->prepare("SELECT id FROM registration WHERE email = ?");
        $stmt_e->bind_param("s", $fields['email']);
        $stmt_e->execute();
        if ($stmt_e->get_result()->num_rows > 0) {
            $errors['email'] = "Yeh email pehle se registered hai.";
        }
        $stmt_e->close();
    }
    
    // 4. Age 18+ Validation
    if (!empty($fields['dob'])) {
        $dobDate = new DateTime($fields['dob']);
        $today = new DateTime();
        $age = $today->diff($dobDate)->y;
        if ($age < 18) {
            $errors['dob'] = "Registration ke liye umar 18+ honi chahiye.";
        }
    } else {
        $errors['dob'] = "Date of Birth zaroori hai.";
    }

    // 5. Photo Upload
    $profile_photo = "default.png";
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == 0) {
        $ext = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
        $new_name = "user_" . time() . "." . $ext;
        if (!is_dir('uploads/profile')) { mkdir('uploads/profile', 0777, true); }
        if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], "uploads/profile/" . $new_name)) {
            $profile_photo = $new_name;
        }
    }

    // 6. Insert into DB (Agar koi errors nahi hain)
    if (empty($errors)) {
        // Secure Password Hashing
        $hashed_password = password_hash($fields['password'], PASSWORD_DEFAULT);

        // Generate 6-digit OTP
        $otp = rand(100000, 999999);

        // Save registration data in session temporarily
        $_SESSION['temp_reg'] = $fields;
        $_SESSION['temp_reg']['password'] = $hashed_password; // Save hashed password
        $_SESSION['temp_reg']['profile_photo'] = $profile_photo;
        $_SESSION['temp_reg']['otp'] = $otp;

        // Send Email OTP (Using PHP mail function)
        $subject = "Your Registration OTP - Travel Booking";
        $message = "Hello " . $fields['fullname'] . ",\n\nYour OTP for account verification is: " . $otp . "\n\nPlease do not share this with anyone.";
        $headers = "From: no-reply@travelbooking.com\r\n";
        $headers .= "Reply-To: no-reply@travelbooking.com\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion();

        @mail($fields['email'], $subject, $message, $headers); // Supress warnings if mail server not configured on localhost

        // Redirect to OTP Verification page
        header("Location: verify-otp.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration | Travel Booking</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            /* Background dark overlay ke saath taki navbar clear dikhe */
            background: linear-gradient(rgba(0, 0, 0, 0.51), rgba(0, 0, 0, 0.52)), 
                        url('img/hero-bg.jpg') no-repeat center center scroll;
            background-size: cover;
            min-height: 100vh;
            color: #fff;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        label{
            color: #fff;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 24px;
        }
        .input-field {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            transition: all 0.3s ease;
        }
        .input-field:focus {
            background: rgba(255, 255, 255, 0.2);
            border-color: #818cf8;
            outline: none;
        }
        .input-field option { color: black; }
        .error-text { color: #f87171; font-size: 13px; margin-top: 5px; font-weight: 600; }
        
        /* Navbar Visibility Fix */
        header {  width: 100%; }
    </style>
</head>
<body class="flex flex-col items-center">

<?php include('includes/header.php'); ?>

<div class="w-full max-w-5xl my-20 px-4">
    <div class="glass-card p-8 md:p-12 shadow-2xl">
        <div class="text-center mb-10">
            <h1 class="text-4xl font-extrabold tracking-tight">Join Our <span class="text-indigo-400">Community</span></h1>
            <p class="text-gray-300 mt-2">Registration is only allowed for ages 18 and above.</p>
        </div>

        <?php if(isset($errors['db'])): ?>
            <div class="bg-red-500/20 border border-red-500 text-red-200 p-4 rounded-xl mb-6 text-center font-semibold">
                <?= $errors['db'] ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="space-y-8">
            
            <div class="flex flex-col items-center">
                <div class="relative group">
                    <img id="img-preview" src="https://ui-avatars.com/api/?name=User&background=4f46e5&color=fff" class="w-24 h-24 rounded-2xl object-cover border-2 border-white/20 shadow-xl">
                    <label for="p_photo" class="absolute -bottom-2 -right-2 bg-indigo-600 p-2 rounded-lg cursor-pointer hover:bg-indigo-500 transition shadow-lg">
                        <i class="fa fa-camera text-white text-sm"></i>
                    </label>
                    <input type="file" id="p_photo" name="profile_photo" class="hidden" accept="image/*" onchange="preview(this)">
                    <button type="button" id="remove-img" onclick="removePreview()" class="hidden absolute -top-2 -left-2 bg-red-500 text-white w-6 h-6 rounded-full items-center justify-center shadow-lg">
                        <i class="fa fa-times text-xs"></i>
                    </button>
                </div>
                <p class="text-gray-400 text-xs mt-3 uppercase tracking-wider font-bold">Upload Profile Photo</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label class="block text-sm font-medium mb-2">Full Name *</label>
                    <input type="text" name="fullname" class="input-field w-full px-4 py-3 rounded-xl" placeholder="Full Name" value="<?= htmlspecialchars($fields['fullname']) ?>">
                    <div class="error-text"><?= $errors['fullname'] ?? '' ?></div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-2">Username *</label>
                    <input type="text" name="username" class="input-field w-full px-4 py-3 rounded-xl" placeholder="username" value="<?= htmlspecialchars($fields['username']) ?>">
                    <div class="error-text"><?= $errors['username'] ?? '' ?></div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-2">Email Address *</label>
                    <input type="email" name="email" class="input-field w-full px-4 py-3 rounded-xl" placeholder="email@example.com" value="<?= htmlspecialchars($fields['email']) ?>">
                    <div class="error-text"><?= $errors['email'] ?? '' ?></div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-2">Phone</label>
                    <input type="text" name="phone" class="input-field w-full px-4 py-3 rounded-xl" placeholder="10 digits" value="<?= htmlspecialchars($fields['phone']) ?>">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-2 text-indigo-300">Date of Birth * (18+)</label>
                    <input type="date" name="dob" class="input-field w-full px-4 py-3 rounded-xl" value="<?= htmlspecialchars($fields['dob']) ?>">
                    <div class="error-text"><?= $errors['dob'] ?? '' ?></div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-2">Zipcode</label>
                    <input type="text" name="zipcode" class="input-field w-full px-4 py-3 rounded-xl" placeholder="Zipcode" value="<?= htmlspecialchars($fields['zipcode']) ?>">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-2">Gender</label>
                    <select name="gender" class="input-field w-full px-4 py-3 rounded-xl">
                        <option value="Male" <?= $fields['gender']=='Male'?'selected':'' ?>>Male</option>
                        <option value="Female" <?= $fields['gender']=='Female'?'selected':'' ?>>Female</option>
                        <option value="Other" <?= $fields['gender']=='Other'?'selected':'' ?>>Other</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-2">City</label>
                    <input type="text" name="city" class="input-field w-full px-4 py-3 rounded-xl" placeholder="City" value="<?= htmlspecialchars($fields['city']) ?>">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-2">State</label>
                    <input type="text" name="state" class="input-field w-full px-4 py-3 rounded-xl" placeholder="State" value="<?= htmlspecialchars($fields['state']) ?>">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-2">Country</label>
                    <input type="text" name="country" class="input-field w-full px-4 py-3 rounded-xl" placeholder="Country" value="<?= htmlspecialchars($fields['country']) ?>">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-2">Password *</label>
                    <div class="relative">
                        <input type="password" name="password" id="pass1" class="input-field w-full px-4 py-3 rounded-xl" placeholder="••••••••">
                        <button type="button" onclick="togglePass('pass1', 'eye1')" class="absolute right-4 top-3.5 text-gray-400 hover:text-white">
                            <i class="fa fa-eye" id="eye1"></i>
                        </button>
                    </div>
                    <div class="error-text"><?= $errors['password'] ?? '' ?></div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-2">Confirm Password *</label>
                    <div class="relative">
                        <input type="password" name="password2" id="pass2" class="input-field w-full px-4 py-3 rounded-xl" placeholder="••••••••">
                        <button type="button" onclick="togglePass('pass2', 'eye2')" class="absolute right-4 top-3.5 text-gray-400 hover:text-white">
                            <i class="fa fa-eye" id="eye2"></i>
                        </button>
                    </div>
                    <div class="error-text"><?= $errors['password2'] ?? '' ?></div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium mb-2">Full Address</label>
                    <textarea name="address" rows="3" class="input-field w-full px-4 py-3 rounded-xl" placeholder="Enter full address..."><?= htmlspecialchars($fields['address']) ?></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2">About Bio (Optional)</label>
                    <textarea name="bio" rows="3" class="input-field w-full px-4 py-3 rounded-xl" placeholder="Tell us something about you..."><?= htmlspecialchars($fields['bio']) ?></textarea>
                </div>
            </div>

            <button type="submit" class="w-full bg-white text-indigo-700 font-black py-4 rounded-2xl hover:bg-indigo-50 transition-all shadow-2xl text-lg uppercase tracking-widest">
                Create Account
            </button>
        </form>
    </div>
</div>

<?php include('includes/footer.php'); ?>

<script>
    function preview(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('img-preview').src = e.target.result;
                document.getElementById('remove-img').classList.remove('hidden');
                document.getElementById('remove-img').classList.add('flex');
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    function removePreview() {
        document.getElementById('p_photo').value = "";
        document.getElementById('img-preview').src = "https://ui-avatars.com/api/?name=User&background=4f46e5&color=fff";
        document.getElementById('remove-img').classList.add('hidden');
        document.getElementById('remove-img').classList.remove('flex');
    }
    
    function togglePass(id, eyeId) {
        const p = document.getElementById(id);
        const e = document.getElementById(eyeId);
        if (p.type === "password") {
            p.type = "text";
            e.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            p.type = "password";
            e.classList.replace('fa-eye-slash', 'fa-eye');
        }
    }
</script>
</body>
</html>