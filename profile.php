<?php
session_start();
include("db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$id    = $_SESSION['user_id'];
$error = "";
$success = "";

// Auto-create 2FA column
$chk2fa = $conn->query("SHOW COLUMNS FROM registration LIKE 'two_factor_enabled'");
if ($chk2fa && $chk2fa->num_rows == 0)
    @$conn->query("ALTER TABLE registration ADD COLUMN two_factor_enabled ENUM('0','1') DEFAULT '0'");

// Fetch user
$stmt = $conn->prepare("SELECT * FROM registration WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
if (!$row) die("User not found");
$photo = !empty($row['profile_photo']) ? $row['profile_photo'] : "default.png";

// --- PROFILE UPDATE ---
if (isset($_POST['update_profile'])) {
    $fullname = trim($_POST['fullname']);
    $username = trim(str_replace(' ', '', $_POST['username']));
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);
    $dob      = $_POST['dob'];
    $zipcode  = trim($_POST['zipcode']);
    $gender   = $_POST['gender'];
    $address  = trim($_POST['address']);
    $city     = trim($_POST['city']);
    $state    = trim($_POST['state']);
    $country  = trim($_POST['country']);
    $bio      = trim($_POST['bio']);
    $ve = "";
    if (empty($fullname)||empty($username)||empty($email)||empty($dob)) $ve="Full Name, Username, Email and DOB are required.";
    if (empty($ve)&&!empty($phone)&&!preg_match('/^[0-9]{10}$/',$phone)) $ve="Phone must be 10 digits.";
    if (empty($ve)&&!empty($dob)){$d=new DateTime($dob);$a=(new DateTime())->diff($d)->y;if($a<18)$ve="You must be at least 18 years old.";}
    if (empty($ve)){$su=$conn->prepare("SELECT id FROM registration WHERE username=? AND id!=?");$su->bind_param("si",$username,$id);$su->execute();if($su->get_result()->num_rows>0)$ve="Username already exists.";}
    if (empty($ve)){$se=$conn->prepare("SELECT id FROM registration WHERE email=? AND id!=?");$se->bind_param("si",$email,$id);$se->execute();if($se->get_result()->num_rows>0)$ve="Email already in use.";}
    if (empty($ve)){
        $us=$conn->prepare("UPDATE registration SET fullname=?,username=?,email=?,phone=?,dob=?,zipcode=?,gender=?,address=?,city=?,state=?,country=?,bio=? WHERE id=?");
        $us->bind_param("ssssssssssssi",$fullname,$username,$email,$phone,$dob,$zipcode,$gender,$address,$city,$state,$country,$bio,$id);
        if($us->execute()){$success="✅ Profile updated successfully!";header("Refresh:1; url=profile.php");}
        else $error="Database error.";
    } else { $error=$ve; }
}

// --- PASSWORD CHANGE ---
if (isset($_POST['change_password_btn'])) {
    $cp=$_POST['current_password']; $np=$_POST['new_password']; $cnf=$_POST['confirm_password'];
    if (password_verify($cp,$row['PASSWORD'])||$cp==$row['PASSWORD']) {
        if ($np===$cnf&&strlen($np)>=6) {
            $hp=password_hash($np,PASSWORD_DEFAULT);
            $ps=$conn->prepare("UPDATE registration SET PASSWORD=? WHERE id=?");
            $ps->bind_param("si",$hp,$id);$ps->execute();
            $success="✅ Password changed successfully!";
        } else { $error="Passwords don't match or too short (min 6 chars)."; }
    } else { $error="Current password is incorrect."; }
}

// --- PHOTO UPLOAD (AJAX) ---
if (isset($_POST['upload_photo']) && !empty($_FILES['photo']['name'])) {
    $allowed=['image/jpeg','image/png','image/webp','image/gif'];
    $ftype=$_FILES['photo']['type'];
    $fsize=$_FILES['photo']['size'];
    if(!in_array($ftype,$allowed)){echo json_encode(['success'=>false,'msg'=>'Only JPG, PNG, WEBP allowed.']);exit();}
    if($fsize>5*1024*1024){echo json_encode(['success'=>false,'msg'=>'Max file size is 5MB.']);exit();}
    if(!is_dir("uploads/profile/")) mkdir("uploads/profile/",0777,true);
    // Delete old photo
    if($photo!='default.png'&&file_exists("uploads/profile/".$photo)) @unlink("uploads/profile/".$photo);
    $ext=pathinfo($_FILES['photo']['name'],PATHINFO_EXTENSION);
    $fname=time()."_".$id.".".$ext;
    if(move_uploaded_file($_FILES['photo']['tmp_name'],"uploads/profile/".$fname)){
        $conn->query("UPDATE registration SET profile_photo='$fname' WHERE id='$id'");
        echo json_encode(['success'=>true,'url'=>'uploads/profile/'.$fname]);
    } else {
        echo json_encode(['success'=>false,'msg'=>'Upload failed.']);
    }
    exit();
}

// --- PHOTO REMOVE ---
if (isset($_POST['remove_photo'])) {
    if($photo!='default.png'&&file_exists("uploads/profile/".$photo)) @unlink("uploads/profile/".$photo);
    $conn->query("UPDATE registration SET profile_photo='default.png' WHERE id='$id'");
    header("Location: profile.php");exit();
}

// --- 2FA TOGGLE ---
if (isset($_POST['toggle_2fa'])) {
    $ns=($row['two_factor_enabled']=='1')?'0':'1';
    $conn->query("UPDATE registration SET two_factor_enabled='$ns' WHERE id='$id'");
    $success="2FA ".($ns=='1'?"Enabled ✅":"Disabled ❌")."!";
    header("Refresh:1; url=profile.php");
}

// Fetch booking stats
$total_bookings   = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE user_id=$id")->fetch_assoc()['c']??0;
$confirmed_bookings=$conn->query("SELECT COUNT(*) as c FROM bookings WHERE user_id=$id AND status IN ('confirmed','booked')")->fetch_assoc()['c']??0;
$wishlist_count   = $conn->query("SELECT COUNT(*) as c FROM wishlist WHERE user_id=$id")->fetch_assoc()['c']??0;
$reviews_count    = $conn->query("SELECT COUNT(*) as c FROM reviews WHERE user_id=$id")->fetch_assoc()['c']??0;
$member_since     = date('M Y', strtotime($row['created_at']));

$mode = isset($_GET['edit']) ? 'edit' : (isset($_GET['security']) ? 'security' : 'view');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Profile | TravelCore</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
:root{
    --c:#00eaff; --g:#00ff88; --p:#8b5cf6; --y:#fbbf24;
    --glass:rgba(255,255,255,0.06);
    --bdr:rgba(255,255,255,0.12);
    --txt:#e2e8f0; --dim:rgba(255,255,255,0.5);
}
html{scroll-behavior:smooth;}
body{
    font-family:'Poppins',sans-serif;
    background:#060b14 url('img/hero-bg.jpg') center top/cover no-repeat scroll;
    color:var(--txt); min-height:100vh; overflow-x:hidden;
}
body::before{content:'';position:fixed;inset:0;background:rgba(4,8,18,0.87);z-index:0;}
*{position:relative;z-index:1;}
::-webkit-scrollbar{width:5px;}
::-webkit-scrollbar-thumb{background:rgba(0,234,255,0.4);border-radius:10px;}

.page-wrap{padding:95px 20px 60px;max-width:1000px;margin:0 auto;}

/* ── Glass Card ── */
.gc{
    background:rgba(255,255,255,0.055);
    backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px);
    border:1px solid var(--bdr);border-radius:24px;
    transition:border-color .3s;
}

/* ── Profile Header Card ── */
.profile-header{
    padding:32px 36px;
    display:flex;align-items:center;gap:28px;
    flex-wrap:wrap;margin-bottom:22px;
}
@media(max-width:600px){.profile-header{flex-direction:column;text-align:center;align-items:center;}}

/* ── Photo Upload Area ── */
.photo-zone{position:relative;flex-shrink:0;}
.photo-ring{
    width:130px;height:130px;border-radius:50%;
    background:linear-gradient(135deg,var(--c),var(--p));
    padding:3px;
    box-shadow:0 0 0 0 rgba(0,234,255,0.4);
    transition:box-shadow .3s;
    cursor:pointer;
}
.photo-ring:hover{box-shadow:0 0 0 8px rgba(0,234,255,0.15);}
.photo-ring.uploading{animation:pulse 1s infinite;}
@keyframes pulse{0%,100%{box-shadow:0 0 0 0 rgba(0,234,255,0.5)}50%{box-shadow:0 0 0 10px rgba(0,234,255,0)}}
.photo-inner{
    width:100%;height:100%;border-radius:50%;
    overflow:hidden;background:#0d1420;
    display:flex;align-items:center;justify-content:center;
}
.photo-inner img{width:100%;height:100%;object-fit:cover;display:block;}
.photo-inner .ph-icon{font-size:44px;color:rgba(255,255,255,0.2);}

/* Upload overlay */
.photo-overlay{
    position:absolute;inset:0;border-radius:50%;
    background:rgba(0,0,0,0.6);backdrop-filter:blur(4px);
    display:flex;flex-direction:column;align-items:center;justify-content:center;
    opacity:0;transition:opacity .3s;cursor:pointer;
}
.photo-zone:hover .photo-overlay{opacity:1;}
.photo-overlay i{font-size:22px;color:#fff;margin-bottom:5px;}
.photo-overlay span{font-size:11px;color:rgba(255,255,255,0.8);font-weight:600;}

/* Remove btn */
.photo-remove{
    position:absolute;top:4px;right:4px;
    width:26px;height:26px;border-radius:50%;
    background:#ef4444;border:2px solid #060b14;
    display:flex;align-items:center;justify-content:center;
    cursor:pointer;font-size:10px;color:#fff;
    transition:all .3s;opacity:0;
}
.photo-zone:hover .photo-remove{opacity:1;}
.photo-remove:hover{background:#dc2626;transform:scale(1.1);}

/* Upload progress */
.upload-progress{
    position:absolute;bottom:-8px;left:50%;transform:translateX(-50%);
    width:80px;height:4px;background:rgba(255,255,255,0.1);
    border-radius:2px;overflow:hidden;display:none;
}
.upload-progress-bar{height:100%;width:0;background:linear-gradient(90deg,var(--c),var(--g));transition:width .3s;}

/* Upload hint */
.photo-hint{
    position:absolute;bottom:-32px;left:50%;transform:translateX(-50%);
    white-space:nowrap;font-size:11px;color:var(--dim);
    opacity:0;transition:opacity .3s;pointer-events:none;
}
.photo-zone:hover .photo-hint{opacity:1;}

/* ── User Info ── */
.user-info{flex:1;min-width:0;}
.user-name{font-size:26px;font-weight:800;color:#fff;margin-bottom:3px;}
.user-handle{font-size:14px;color:var(--c);margin-bottom:10px;}
.user-meta{display:flex;flex-wrap:wrap;gap:12px;}
.meta-pill{
    display:flex;align-items:center;gap:6px;
    font-size:12px;color:var(--dim);
    background:rgba(255,255,255,0.05);
    border:1px solid rgba(255,255,255,0.08);
    border-radius:20px;padding:5px 14px;
}
.meta-pill i{color:var(--c);font-size:11px;}

/* ── Stats Row ── */
.stats-row{
    display:grid;grid-template-columns:repeat(4,1fr);
    gap:14px;margin-bottom:22px;
}
@media(max-width:600px){.stats-row{grid-template-columns:repeat(2,1fr);}}
.stat-card{
    padding:20px 16px;text-align:center;
    background:rgba(255,255,255,0.04);
    border:1px solid rgba(255,255,255,0.08);
    border-radius:18px;transition:.3s;
}
.stat-card:hover{border-color:rgba(0,234,255,0.2);background:rgba(0,234,255,0.04);}
.stat-num{font-size:28px;font-weight:900;line-height:1;margin-bottom:5px;}
.stat-lbl{font-size:11px;color:var(--dim);font-weight:600;text-transform:uppercase;letter-spacing:.5px;}

/* ── Nav Tabs ── */
.nav-tabs{
    display:flex;gap:8px;margin-bottom:22px;flex-wrap:wrap;
}
.nav-tab{
    display:flex;align-items:center;gap:8px;
    padding:10px 22px;border-radius:12px;
    font-size:13px;font-weight:700;cursor:pointer;
    border:1.5px solid rgba(255,255,255,0.12);
    background:rgba(255,255,255,0.04);color:var(--dim);
    text-decoration:none;transition:.3s;
}
.nav-tab:hover{border-color:rgba(0,234,255,0.3);color:var(--c);}
.nav-tab.active{background:rgba(0,234,255,0.1);border-color:var(--c);color:var(--c);}

/* ── Section Card ── */
.sec-card{padding:28px;margin-bottom:18px;}
.sec-head{
    display:flex;align-items:center;gap:12px;
    margin-bottom:22px;padding-bottom:16px;
    border-bottom:1px solid rgba(255,255,255,0.08);
}
.sec-icon{
    width:40px;height:40px;border-radius:12px;
    display:flex;align-items:center;justify-content:center;
    font-size:17px;flex-shrink:0;
}
.sec-title{font-size:17px;font-weight:800;color:#fff;}
.sec-sub{font-size:12px;color:var(--dim);margin-top:2px;}

/* ── Info Grid (View Mode) ── */
.info-grid{
    display:grid;grid-template-columns:1fr 1fr;gap:14px;
}
@media(max-width:600px){.info-grid{grid-template-columns:1fr;}}
.info-item{
    background:rgba(255,255,255,0.03);
    border:1px solid rgba(255,255,255,0.07);
    border-radius:14px;padding:14px 18px;
    transition:.3s;
}
.info-item:hover{border-color:rgba(255,255,255,0.15);}
.info-label{
    font-size:10px;font-weight:700;color:var(--c);
    text-transform:uppercase;letter-spacing:1.5px;
    margin-bottom:5px;display:flex;align-items:center;gap:6px;
}
.info-val{font-size:14px;color:#fff;font-weight:500;}

/* ── Form inputs ── */
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
@media(max-width:600px){.form-grid{grid-template-columns:1fr;}}
.form-group{display:flex;flex-direction:column;gap:6px;}
.form-group.full{grid-column:1/-1;}
.form-label{
    font-size:11px;font-weight:700;color:var(--c);
    text-transform:uppercase;letter-spacing:1.5px;
}
.form-input{
    padding:11px 14px;border-radius:11px;
    border:1.5px solid rgba(255,255,255,0.12);
    background:rgba(255,255,255,0.05);color:#fff;
    font-family:'Poppins',sans-serif;font-size:13px;
    outline:none;transition:border-color .3s,background .3s;
    width:100%;
}
.form-input:focus{border-color:var(--c);background:rgba(0,234,255,0.04);}
.form-input::placeholder{color:rgba(255,255,255,0.25);}
select.form-input option{background:#0f172a;color:#fff;}

/* Password input wrapper */
.pass-wrap{position:relative;}
.pass-wrap .form-input{padding-right:44px;}
.eye-btn{
    position:absolute;right:14px;top:50%;transform:translateY(-50%);
    background:none;border:none;color:var(--dim);cursor:pointer;
    font-size:14px;padding:0;transition:color .2s;
}
.eye-btn:hover{color:var(--c);}

/* ── Buttons ── */
.btn-glow{
    display:inline-flex;align-items:center;justify-content:center;gap:8px;
    background:linear-gradient(135deg,#00eaff,#00c3ff);
    color:#000;font-weight:800;font-size:14px;
    padding:12px 26px;border-radius:12px;border:none;
    cursor:pointer;transition:.3s;text-decoration:none;
    position:relative;overflow:hidden;
}
.btn-glow::after{content:'';position:absolute;inset:0;background:linear-gradient(135deg,#00ff88,#00eaff);opacity:0;transition:.3s;}
.btn-glow>*{position:relative;z-index:1;}
.btn-glow:hover::after{opacity:1;}
.btn-glow:hover{transform:translateY(-2px);box-shadow:0 10px 28px rgba(0,234,255,0.35);color:#000;}
.btn-green{display:inline-flex;align-items:center;gap:8px;background:rgba(16,185,129,0.15);color:#10b981;font-weight:700;font-size:14px;padding:12px 26px;border-radius:12px;border:1.5px solid rgba(16,185,129,0.35);cursor:pointer;transition:.3s;text-decoration:none;}
.btn-green:hover{background:#10b981;color:#fff;transform:translateY(-1px);}
.btn-red{display:inline-flex;align-items:center;gap:8px;background:rgba(239,68,68,0.12);color:#ef4444;font-weight:700;font-size:14px;padding:12px 26px;border-radius:12px;border:1.5px solid rgba(239,68,68,0.3);cursor:pointer;transition:.3s;text-decoration:none;}
.btn-red:hover{background:#ef4444;color:#fff;transform:translateY(-1px);}
.btn-indigo{display:inline-flex;align-items:center;gap:8px;background:rgba(99,102,241,0.12);color:#818cf8;font-weight:700;font-size:14px;padding:12px 26px;border-radius:12px;border:1.5px solid rgba(99,102,241,0.3);cursor:pointer;transition:.3s;text-decoration:none;}
.btn-indigo:hover{background:#6366f1;color:#fff;transform:translateY(-1px);}
.btn-slate{display:inline-flex;align-items:center;gap:8px;background:rgba(100,116,139,0.15);color:#94a3b8;font-weight:700;font-size:13px;padding:10px 20px;border-radius:12px;border:1.5px solid rgba(100,116,139,0.25);cursor:pointer;transition:.3s;text-decoration:none;}
.btn-slate:hover{background:rgba(100,116,139,0.3);color:#fff;}

/* ── 2FA Toggle ── */
.tfa-card{
    display:flex;justify-content:space-between;align-items:center;
    flex-wrap:wrap;gap:16px;
    padding:20px 22px;
    background:rgba(255,255,255,0.03);
    border:1px solid rgba(255,255,255,0.08);
    border-radius:16px;
}
.tfa-on{border-color:rgba(0,255,136,0.2);background:rgba(0,255,136,0.04);}

/* ── Alert Messages ── */
.alert{
    padding:13px 18px;border-radius:12px;
    font-size:14px;font-weight:600;
    display:flex;align-items:center;gap:10px;
    margin-bottom:18px;
}
.alert-success{background:rgba(0,255,136,0.1);border:1px solid rgba(0,255,136,0.3);color:#00ff88;}
.alert-error  {background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.3); color:#ef4444;}

/* Photo upload toast */
#photo-toast{
    position:fixed;bottom:28px;right:28px;
    background:rgba(0,0,0,0.85);backdrop-filter:blur(16px);
    color:#fff;padding:13px 22px;border-radius:12px;
    border:1px solid rgba(255,255,255,0.12);
    font-size:13px;font-weight:600;z-index:9999;
    opacity:0;transform:translateY(20px);
    transition:all .4s;pointer-events:none;
    display:flex;align-items:center;gap:10px;
}
#photo-toast.show{opacity:1;transform:translateY(0);}

/* Responsive action row */
.act-row{display:flex;gap:12px;flex-wrap:wrap;justify-content:center;margin-top:24px;}

@keyframes fadeUp{from{opacity:0;transform:translateY(16px)}to{opacity:1;transform:translateY(0)}}
.fu{animation:fadeUp .5s ease both;}
.fu1{animation-delay:.05s;}.fu2{animation-delay:.1s;}.fu3{animation-delay:.15s;}
</style>
</head>
<body>
<?php include("includes/header.php"); ?>

<div class="page-wrap">

<!-- ══ ALERTS ══ -->
<?php if($success): ?>
<div class="alert alert-success fu"><i class="fa-solid fa-circle-check"></i><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>
<?php if($error): ?>
<div class="alert alert-error fu"><i class="fa-solid fa-circle-exclamation"></i><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<!-- ══ PROFILE HEADER ══ -->
<div class="gc profile-header fu fu1">

    <!-- Photo Upload Zone -->
    <div class="photo-zone" id="photoZone">

        <!-- Hidden file input -->
        <form id="photoForm" enctype="multipart/form-data">
            <input type="file" id="photoFile" name="photo" accept="image/*" style="display:none;">
        </form>

        <!-- Ring + Image -->
        <div class="photo-ring" id="photoRing" onclick="document.getElementById('photoFile').click()">
            <div class="photo-inner">
                <?php if($photo != 'default.png' && file_exists("uploads/profile/".$photo)): ?>
                <img id="profileImg" src="uploads/profile/<?php echo $photo; ?>" alt="Profile">
                <?php else: ?>
                <i class="fa-solid fa-user ph-icon" id="profileImgDefault"></i>
                <img id="profileImg" src="" alt="" style="display:none;">
                <?php endif; ?>
            </div>
        </div>

        <!-- Hover overlay -->
        <div class="photo-overlay" onclick="document.getElementById('photoFile').click()">
            <i class="fa-solid fa-camera"></i>
            <span>Change Photo</span>
        </div>

        <!-- Remove button -->
        <?php if($photo != 'default.png'): ?>
        <form method="post" style="position:absolute;top:4px;right:4px;z-index:10;">
            <button type="submit" name="remove_photo" class="photo-remove"
                title="Remove photo"
                onclick="return confirm('Remove profile photo?')"
                style="position:relative;z-index:10;">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </form>
        <?php endif; ?>

        <!-- Progress bar -->
        <div class="upload-progress" id="uploadProgress">
            <div class="upload-progress-bar" id="uploadProgressBar"></div>
        </div>

        <!-- Hint text -->
        <div class="photo-hint">JPG, PNG, WEBP · Max 5MB</div>
    </div>

    <!-- User Info -->
    <div class="user-info">
        <div class="user-name"><?php echo htmlspecialchars($row['fullname']); ?></div>
        <div class="user-handle">@<?php echo htmlspecialchars($row['username']); ?></div>
        <div class="user-meta">
            <span class="meta-pill"><i class="fa-solid fa-envelope"></i><?php echo htmlspecialchars($row['email']); ?></span>
            <?php if(!empty($row['city'])): ?>
            <span class="meta-pill"><i class="fa-solid fa-location-dot"></i><?php echo htmlspecialchars($row['city'].', '.$row['country']); ?></span>
            <?php endif; ?>
            <span class="meta-pill"><i class="fa-solid fa-calendar-days"></i>Member since <?php echo $member_since; ?></span>
            <?php if($row['two_factor_enabled']=='1'): ?>
            <span class="meta-pill" style="color:#00ff88;border-color:rgba(0,255,136,0.3);background:rgba(0,255,136,0.06);">
                <i class="fa-solid fa-shield-check" style="color:#00ff88;"></i>2FA Active
            </span>
            <?php endif; ?>
        </div>
        <?php if(!empty($row['bio'])): ?>
        <p style="font-size:13px;color:var(--dim);margin-top:12px;max-width:500px;line-height:1.7;"><?php echo nl2br(htmlspecialchars($row['bio'])); ?></p>
        <?php endif; ?>
    </div>
</div>

<!-- ══ STATS ══ -->
<div class="stats-row fu fu2">
    <div class="stat-card">
        <div class="stat-num" style="color:var(--c);"><?php echo $total_bookings; ?></div>
        <div class="stat-lbl">Total Bookings</div>
    </div>
    <div class="stat-card">
        <div class="stat-num" style="color:#00ff88;"><?php echo $confirmed_bookings; ?></div>
        <div class="stat-lbl">Confirmed Trips</div>
    </div>
    <div class="stat-card">
        <div class="stat-num" style="color:#ec4899;"><?php echo $wishlist_count; ?></div>
        <div class="stat-lbl">Wishlist</div>
    </div>
    <div class="stat-card">
        <div class="stat-num" style="color:#fbbf24;"><?php echo $reviews_count; ?></div>
        <div class="stat-lbl">Reviews Written</div>
    </div>
</div>

<!-- ══ NAV TABS ══ -->
<div class="nav-tabs fu fu3">
    <a href="profile.php" class="nav-tab <?php echo $mode=='view'?'active':''; ?>">
        <i class="fa-solid fa-user"></i> My Profile
    </a>
    <a href="profile.php?edit=1" class="nav-tab <?php echo $mode=='edit'?'active':''; ?>">
        <i class="fa-solid fa-user-pen"></i> Edit Profile
    </a>
    <a href="profile.php?security=1" class="nav-tab <?php echo $mode=='security'?'active':''; ?>">
        <i class="fa-solid fa-shield-halved"></i> Security
    </a>
    <a href="my-bookings.php" class="nav-tab">
        <i class="fa-solid fa-ticket"></i> My Bookings
    </a>
    <a href="wishlist.php" class="nav-tab">
        <i class="fa-solid fa-heart"></i> Wishlist
    </a>
    <a href="logout.php" class="nav-tab" style="color:#ef4444;border-color:rgba(239,68,68,0.2);"
       onclick="return confirm('Logout from TravelCore?')">
        <i class="fa-solid fa-right-from-bracket"></i> Logout
    </a>
</div>

<!-- ══════════════════════════
     VIEW MODE
══════════════════════════ -->
<?php if($mode == 'view'): ?>

<div class="gc sec-card fu">
    <div class="sec-head">
        <div class="sec-icon" style="background:rgba(0,234,255,0.1);color:var(--c);">
            <i class="fa-solid fa-id-card"></i>
        </div>
        <div>
            <div class="sec-title">Personal Information</div>
            <div class="sec-sub">Your saved profile details</div>
        </div>
        <a href="profile.php?edit=1" class="btn-slate" style="margin-left:auto;">
            <i class="fa-solid fa-pen"></i> Edit
        </a>
    </div>
    <div class="info-grid">
        <?php
        $fields=[
            ['fa-user','Full Name',$row['fullname']],
            ['fa-at','Username','@'.$row['username']],
            ['fa-envelope','Email',$row['email']],
            ['fa-phone','Phone',$row['phone']?:'—'],
            ['fa-venus-mars','Gender',$row['gender']?:'—'],
            ['fa-cake-candles','Date of Birth',$row['dob']?date('d M Y',strtotime($row['dob'])):'—'],
            ['fa-location-dot','City',$row['city']?:'—'],
            ['fa-map','State',$row['state']?:'—'],
            ['fa-globe','Country',$row['country']?:'—'],
            ['fa-hashtag','Zipcode',$row['zipcode']?:'—'],
        ];
        foreach($fields as $f): ?>
        <div class="info-item">
            <div class="info-label"><i class="fa-solid <?php echo $f[0]; ?>"></i><?php echo $f[1]; ?></div>
            <div class="info-val"><?php echo htmlspecialchars($f[2]); ?></div>
        </div>
        <?php endforeach; ?>
        <div class="info-item" style="grid-column:1/-1;">
            <div class="info-label"><i class="fa-solid fa-location-dot"></i>Address</div>
            <div class="info-val"><?php echo $row['address']?htmlspecialchars($row['address']):'—'; ?></div>
        </div>
        <?php if(!empty($row['bio'])): ?>
        <div class="info-item" style="grid-column:1/-1;">
            <div class="info-label"><i class="fa-solid fa-quote-left"></i>Bio</div>
            <div class="info-val" style="color:var(--dim);line-height:1.7;"><?php echo nl2br(htmlspecialchars($row['bio'])); ?></div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ══════════════════════════
     EDIT MODE
══════════════════════════ -->
<?php elseif($mode == 'edit'): ?>

<div class="gc sec-card fu">
    <div class="sec-head">
        <div class="sec-icon" style="background:rgba(0,234,255,0.1);color:var(--c);">
            <i class="fa-solid fa-user-pen"></i>
        </div>
        <div>
            <div class="sec-title">Edit Profile</div>
            <div class="sec-sub">Update your personal information</div>
        </div>
    </div>
    <form method="post">
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label"><i class="fa-solid fa-user"></i> Full Name *</label>
                <input type="text" class="form-input" name="fullname" required
                    value="<?php echo htmlspecialchars($row['fullname']); ?>" placeholder="Your full name">
            </div>
            <div class="form-group">
                <label class="form-label"><i class="fa-solid fa-at"></i> Username *</label>
                <input type="text" class="form-input" name="username" required
                    value="<?php echo htmlspecialchars($row['username']); ?>" placeholder="username">
            </div>
            <div class="form-group">
                <label class="form-label"><i class="fa-solid fa-envelope"></i> Email *</label>
                <input type="email" class="form-input" name="email" required
                    value="<?php echo htmlspecialchars($row['email']); ?>">
            </div>
            <div class="form-group">
                <label class="form-label"><i class="fa-solid fa-phone"></i> Phone</label>
                <input type="text" class="form-input" name="phone"
                    value="<?php echo htmlspecialchars($row['phone']); ?>"
                    placeholder="10 digit number" pattern="[0-9]{10}">
            </div>
            <div class="form-group">
                <label class="form-label"><i class="fa-solid fa-cake-candles"></i> Date of Birth *</label>
                <input type="date" class="form-input" name="dob" required
                    value="<?php echo htmlspecialchars($row['dob']); ?>">
            </div>
            <div class="form-group">
                <label class="form-label"><i class="fa-solid fa-venus-mars"></i> Gender</label>
                <select class="form-input" name="gender">
                    <option value="Male"   <?php echo $row['gender']=='Male'  ?'selected':''; ?>>Male</option>
                    <option value="Female" <?php echo $row['gender']=='Female'?'selected':''; ?>>Female</option>
                    <option value="Other"  <?php echo $row['gender']=='Other' ?'selected':''; ?>>Other</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label"><i class="fa-solid fa-city"></i> City</label>
                <input type="text" class="form-input" name="city"
                    value="<?php echo htmlspecialchars($row['city']); ?>" placeholder="Your city">
            </div>
            <div class="form-group">
                <label class="form-label"><i class="fa-solid fa-map"></i> State</label>
                <input type="text" class="form-input" name="state"
                    value="<?php echo htmlspecialchars($row['state']); ?>" placeholder="Your state">
            </div>
            <div class="form-group">
                <label class="form-label"><i class="fa-solid fa-globe"></i> Country</label>
                <input type="text" class="form-input" name="country"
                    value="<?php echo htmlspecialchars($row['country']); ?>" placeholder="Your country">
            </div>
            <div class="form-group">
                <label class="form-label"><i class="fa-solid fa-hashtag"></i> Zipcode</label>
                <input type="text" class="form-input" name="zipcode"
                    value="<?php echo htmlspecialchars($row['zipcode']); ?>" placeholder="Pin code">
            </div>
            <div class="form-group full">
                <label class="form-label"><i class="fa-solid fa-location-dot"></i> Address</label>
                <input type="text" class="form-input" name="address"
                    value="<?php echo htmlspecialchars($row['address']); ?>" placeholder="Street address">
            </div>
            <div class="form-group full">
                <label class="form-label"><i class="fa-solid fa-quote-left"></i> Bio</label>
                <textarea class="form-input" name="bio" rows="3"
                    placeholder="Tell something about yourself..."
                    style="resize:vertical;min-height:80px;"><?php echo htmlspecialchars($row['bio']??''); ?></textarea>
            </div>
        </div>
        <div class="act-row">
            <button name="update_profile" class="btn-glow">
                <i class="fa-solid fa-circle-check"></i>
                <span>Save Changes</span>
            </button>
            <a href="profile.php" class="btn-slate">
                <i class="fa-solid fa-xmark"></i> Cancel
            </a>
        </div>
    </form>
</div>

<!-- ══════════════════════════
     SECURITY MODE
══════════════════════════ -->
<?php elseif($mode == 'security'): ?>

<!-- Change Password -->
<div class="gc sec-card fu">
    <div class="sec-head">
        <div class="sec-icon" style="background:rgba(99,102,241,0.12);color:#818cf8;">
            <i class="fa-solid fa-lock"></i>
        </div>
        <div>
            <div class="sec-title">Change Password</div>
            <div class="sec-sub">Use a strong password with 6+ characters</div>
        </div>
        <a href="forgot-password.php" class="btn-slate" style="margin-left:auto;font-size:12px;">
            <i class="fa-solid fa-key"></i> Forgot Password?
        </a>
    </div>
    <form method="post">
        <div class="form-grid">
            <div class="form-group full">
                <label class="form-label">Current Password</label>
                <div class="pass-wrap">
                    <input type="password" class="form-input" name="current_password" id="p1" placeholder="Enter current password">
                    <button type="button" class="eye-btn" onclick="togglePass('p1',this)"><i class="fa-solid fa-eye"></i></button>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">New Password</label>
                <div class="pass-wrap">
                    <input type="password" class="form-input" name="new_password" id="p2" placeholder="Min 6 characters">
                    <button type="button" class="eye-btn" onclick="togglePass('p2',this)"><i class="fa-solid fa-eye"></i></button>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Confirm New Password</label>
                <div class="pass-wrap">
                    <input type="password" class="form-input" name="confirm_password" id="p3" placeholder="Repeat new password">
                    <button type="button" class="eye-btn" onclick="togglePass('p3',this)"><i class="fa-solid fa-eye"></i></button>
                </div>
            </div>
        </div>
        <div class="act-row">
            <button name="change_password_btn" class="btn-indigo">
                <i class="fa-solid fa-lock"></i> Update Password
            </button>
        </div>
    </form>
</div>

<!-- 2FA -->
<div class="gc sec-card fu">
    <div class="sec-head">
        <div class="sec-icon" style="background:rgba(0,255,136,0.1);color:#00ff88;">
            <i class="fa-solid fa-shield-halved"></i>
        </div>
        <div>
            <div class="sec-title">Two-Factor Authentication</div>
            <div class="sec-sub">Add extra security to your account via email OTP</div>
        </div>
    </div>
    <div class="tfa-card <?php echo $row['two_factor_enabled']=='1'?'tfa-on':''; ?>">
        <div>
            <div style="font-size:15px;font-weight:700;color:#fff;margin-bottom:5px;">
                <?php echo $row['two_factor_enabled']=='1'
                    ? '🛡️ Two-Factor Authentication is <span style="color:#00ff88;">Active</span>'
                    : '🔓 Two-Factor Authentication is <span style="color:rgba(255,255,255,0.4);">Inactive</span>'; ?>
            </div>
            <p style="font-size:13px;color:var(--dim);max-width:400px;line-height:1.6;">
                <?php echo $row['two_factor_enabled']=='1'
                    ? 'Your account is protected. An OTP will be sent to your email on every login.'
                    : 'Enable 2FA to receive an OTP on your email during login for extra security.'; ?>
            </p>
        </div>
        <form method="post">
            <button name="toggle_2fa"
                class="<?php echo $row['two_factor_enabled']=='1'?'btn-red':'btn-green'; ?>"
                onclick="return confirm('Toggle 2FA authentication?')">
                <i class="fa-solid <?php echo $row['two_factor_enabled']=='1'?'fa-shield-halved':'fa-shield'; ?>"></i>
                <?php echo $row['two_factor_enabled']=='1'?'Disable 2FA':'Enable 2FA'; ?>
            </button>
        </form>
    </div>
</div>

<!-- Danger Zone -->
<div class="gc sec-card fu" style="border-color:rgba(239,68,68,0.15);">
    <div class="sec-head">
        <div class="sec-icon" style="background:rgba(239,68,68,0.1);color:#ef4444;">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <div>
            <div class="sec-title">Account Actions</div>
            <div class="sec-sub">Manage your session and account</div>
        </div>
    </div>
    <div style="display:flex;gap:12px;flex-wrap:wrap;">
        <a href="logout.php" class="btn-red" onclick="return confirm('Logout from TravelCore?')">
            <i class="fa-solid fa-right-from-bracket"></i> Logout
        </a>
    </div>
</div>

<?php endif; ?>

</div><!-- page-wrap -->

<!-- Photo Upload Toast -->
<div id="photo-toast">
    <i id="toast-icon" class="fa-solid fa-circle-check" style="color:#00ff88;"></i>
    <span id="toast-msg">Photo updated!</span>
</div>

<?php include("includes/footer.php"); ?>

<script>
/* ── Password Toggle ── */
function togglePass(id, btn) {
    const inp = document.getElementById(id);
    const icon = btn.querySelector('i');
    if (inp.type === 'password') {
        inp.type = 'text';
        icon.className = 'fa-solid fa-eye-slash';
    } else {
        inp.type = 'password';
        icon.className = 'fa-solid fa-eye';
    }
}

/* ── Photo Toast ── */
function showPhotoToast(msg, success) {
    const t  = document.getElementById('photo-toast');
    const ic = document.getElementById('toast-icon');
    const ms = document.getElementById('toast-msg');
    ic.className = success
        ? 'fa-solid fa-circle-check'
        : 'fa-solid fa-circle-exclamation';
    ic.style.color = success ? '#00ff88' : '#ef4444';
    ms.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 3500);
}

/* ── AJAX Photo Upload ── */
document.getElementById('photoFile').addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;

    // Validate client side
    const allowed = ['image/jpeg','image/png','image/webp','image/gif'];
    if (!allowed.includes(file.type)) {
        showPhotoToast('Only JPG, PNG, WEBP allowed.', false);
        this.value = '';
        return;
    }
    if (file.size > 5 * 1024 * 1024) {
        showPhotoToast('File too large. Max 5MB.', false);
        this.value = '';
        return;
    }

    // Show preview immediately
    const reader = new FileReader();
    reader.onload = function (e) {
        const img = document.getElementById('profileImg');
        const def = document.getElementById('profileImgDefault');
        img.src = e.target.result;
        img.style.display = 'block';
        if (def) def.style.display = 'none';
    };
    reader.readAsDataURL(file);

    // Animate ring
    const ring = document.getElementById('photoRing');
    ring.classList.add('uploading');

    // Show progress bar
    const prog  = document.getElementById('uploadProgress');
    const bar   = document.getElementById('uploadProgressBar');
    prog.style.display = 'block';
    bar.style.width = '0%';

    // Animate progress
    let pct = 0;
    const interval = setInterval(() => {
        pct = Math.min(pct + 5, 85);
        bar.style.width = pct + '%';
    }, 80);

    // AJAX upload
    const fd = new FormData();
    fd.append('photo', file);
    fd.append('upload_photo', '1');

    fetch('profile.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
        clearInterval(interval);
        bar.style.width = '100%';
        ring.classList.remove('uploading');

        setTimeout(() => {
            prog.style.display = 'none';
            bar.style.width = '0%';
        }, 600);

        if (data.success) {
            showPhotoToast('✅ Photo updated successfully!', true);
            // Reload after brief moment to refresh remove button etc
            setTimeout(() => location.reload(), 1200);
        } else {
            showPhotoToast('❌ ' + (data.msg || 'Upload failed'), false);
            // Revert preview
            document.getElementById('profileImg').src = '';
        }
    })
    .catch(() => {
        clearInterval(interval);
        ring.classList.remove('uploading');
        prog.style.display = 'none';
        showPhotoToast('❌ Upload failed. Try again.', false);
    });
});

/* ── Drag & Drop on photo zone ── */
const zone = document.getElementById('photoZone');
zone.addEventListener('dragover', e => {
    e.preventDefault();
    document.getElementById('photoRing').style.boxShadow = '0 0 0 10px rgba(0,234,255,0.2)';
});
zone.addEventListener('dragleave', () => {
    document.getElementById('photoRing').style.boxShadow = '';
});
zone.addEventListener('drop', e => {
    e.preventDefault();
    document.getElementById('photoRing').style.boxShadow = '';
    const files = e.dataTransfer.files;
    if (files.length > 0) {
        const input = document.getElementById('photoFile');
        const dt = new DataTransfer();
        dt.items.add(files[0]);
        input.files = dt.files;
        input.dispatchEvent(new Event('change'));
    }
});
</script>
</body>
</html>