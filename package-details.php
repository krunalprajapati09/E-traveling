<?php
session_start();
include("db.php");

if (isset($_POST['action']) && $_POST['action'] == 'check_coupon') {
    header('Content-Type: application/json');
    $code  = $conn->real_escape_string(strtoupper(trim($_POST['code'])));
    $today = date('Y-m-d');
    $query = $conn->query("SELECT * FROM coupons WHERE code='$code' AND status='active' AND expiry_date >= '$today'");
    if ($query->num_rows > 0) {
        $coupon = $query->fetch_assoc();
        echo json_encode(['status' => 'success', 'discount_percent' => floatval($coupon['discount_percent']), 'max_discount' => floatval($coupon['max_discount'])]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid or expired promo code']);
    }
    exit();
}

$user = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
$id   = isset($_GET['id']) ? intval($_GET['id']) : 0;
$message = "";

$settings_q  = $conn->query("SELECT * FROM settings");
$sys_settings = [];
if ($settings_q) while ($s = $settings_q->fetch_assoc()) $sys_settings[$s['setting_key']] = $s['setting_value'];

$conn->query("ALTER TABLE bookings MODIFY COLUMN status ENUM('booked','confirmed','pending','cancelled','completed') DEFAULT 'pending'");
$conn->query("CREATE TABLE IF NOT EXISTS coupons (id INT AUTO_INCREMENT PRIMARY KEY, code VARCHAR(50) UNIQUE NOT NULL, discount_percent INT NOT NULL, max_discount DECIMAL(10,2) NOT NULL, expiry_date DATE NOT NULL, status ENUM('active','inactive') DEFAULT 'active')");
$coupon_check = $conn->query("SELECT id FROM coupons");
if ($coupon_check && $coupon_check->num_rows == 0)
    $conn->query("INSERT INTO coupons (code,discount_percent,max_discount,expiry_date) VALUES ('WELCOME20',20,2000,'2030-12-31'),('TRAVEL50',50,5000,'2030-12-31')");

$cols = ["travel_date" => "ADD COLUMN travel_date DATE NULL", "adults" => "ADD COLUMN adults INT DEFAULT 1", "children" => "ADD COLUMN children INT DEFAULT 0", "total_price" => "ADD COLUMN total_price DECIMAL(10,2) DEFAULT 0", "coupon_code" => "ADD COLUMN coupon_code VARCHAR(50) NULL", "discount_amount" => "ADD COLUMN discount_amount DECIMAL(10,2) DEFAULT 0", "payment_method" => "ADD COLUMN payment_method VARCHAR(50) DEFAULT 'Pay on Arrival'", "payment_status" => "ADD COLUMN payment_status VARCHAR(50) DEFAULT 'Pending'", "transaction_id" => "ADD COLUMN transaction_id VARCHAR(100) NULL", "user_upi_id" => "ADD COLUMN user_upi_id VARCHAR(100) NULL"];
foreach ($cols as $col => $sql) {
    $chk = $conn->query("SHOW COLUMNS FROM bookings LIKE '$col'");
    if ($chk && $chk->num_rows == 0) $conn->query("ALTER TABLE bookings $sql");
}
$conn->query("UPDATE bookings SET status='completed' WHERE travel_date < CURDATE() AND status IN ('booked','confirmed')");

if (isset($_POST['book']) && $user > 0) {
    $travel_date = $conn->real_escape_string($_POST['travel_date']);
    $adults = intval($_POST['adults']);
    $children = intval($_POST['children']);
    $total_price = floatval($_POST['total_price']);
    $coupon_code = $conn->real_escape_string($_POST['applied_coupon'] ?? '');
    $discount_amount = floatval($_POST['discount_amount'] ?? 0);
    $payment_method = $conn->real_escape_string($_POST['payment_method'] ?? 'Pay on Arrival');
    $transaction_id = $conn->real_escape_string($_POST['transaction_id'] ?? '');
    $user_upi_id = $conn->real_escape_string($_POST['user_upi_id'] ?? '');
    $skipPayment = ($sys_settings['skip_payment'] ?? '0') == '1';
    if ($payment_method == 'Online Payment' && !$skipPayment) {
        $status = 'pending';
        $payment_status = 'Verification Pending';
    } else {
        $status = 'pending';
        $payment_status = ($payment_method == 'Online Payment' && $skipPayment) ? 'Paid' : 'Pending';
    }
    $check = $conn->query("SELECT * FROM bookings WHERE user_id=$user AND package_id=$id AND status IN ('booked','confirmed','pending')");
    if ($check->num_rows == 0) {
        $conn->query("INSERT INTO bookings(user_id,package_id,status,travel_date,adults,children,total_price,coupon_code,discount_amount,payment_method,payment_status,transaction_id,user_upi_id,created_at) VALUES('$user','$id','$status','$travel_date','$adults','$children','$total_price','$coupon_code','$discount_amount','$payment_method','$payment_status','$transaction_id','$user_upi_id',NOW())");
        $message = ($payment_method == 'Online Payment' && !$skipPayment) ? "⏳ Booking submitted! Waiting for admin payment verification." : "✅ Package booked successfully! Admin will confirm shortly.";
    } else {
        $message = "⚠️ You already have an active or pending booking for this package.";
    }
}
if (isset($_POST['cancel']) && $user > 0) {
    $conn->query("UPDATE bookings SET status='cancelled' WHERE user_id=$user AND package_id=$id AND status IN ('booked','confirmed','pending')");
    $message = "❌ Booking cancelled successfully!";
}
if (isset($_POST['add_wishlist']) && $user > 0) {
    $chk = $conn->query("SELECT * FROM wishlist WHERE user_id=$user AND package_id=$id");
    if ($chk->num_rows == 0) {
        $conn->query("INSERT INTO wishlist(user_id,package_id,created_at) VALUES('$user','$id',NOW())");
        $message = "💖 Added to wishlist!";
    }
}
if (isset($_POST['remove_wishlist']) && $user > 0) {
    $conn->query("DELETE FROM wishlist WHERE user_id=$user AND package_id=$id");
    $message = "💔 Removed from wishlist!";
}
if (isset($_POST['submit_review']) && $user > 0) {
    $rating = intval($_POST['rating']);
    $comment = $conn->real_escape_string($_POST['comment']);
    $chk = $conn->query("SELECT id FROM reviews WHERE user_id=$user AND package_id=$id");
    if ($chk->num_rows > 0) {
        $conn->query("UPDATE reviews SET rating='$rating',comment='$comment',created_at=NOW() WHERE user_id=$user AND package_id=$id");
        $message = "⭐ Review updated!";
    } else {
        $conn->query("INSERT INTO reviews(user_id,package_id,rating,comment,created_at) VALUES('$user','$id','$rating','$comment',NOW())");
        $message = "⭐ Review submitted!";
    }
}
if (isset($_POST['delete_review']) && $user > 0) {
    $conn->query("DELETE FROM reviews WHERE user_id=$user AND package_id=$id");
    $message = "🗑️ Review deleted!";
}

$package = $conn->query("SELECT * FROM packages WHERE id=$id")->fetch_assoc();
if (!$package) {
    echo "Package not found.";
    exit();
}
$booked = $conn->query("SELECT COUNT(*) as t FROM bookings WHERE package_id=$id AND status IN ('booked','confirmed')")->fetch_assoc()['t'];
$available = max(0, $package['seats'] - $booked);
$user_booking = $conn->query("SELECT * FROM bookings WHERE package_id=$id AND user_id=$user ORDER BY id DESC LIMIT 1");
$booking_details = $user_booking->num_rows ? $user_booking->fetch_assoc() : null;
$has_active_booking = $booking_details && in_array($booking_details['status'], ['booked', 'confirmed', 'pending']);
$in_wishlist = $conn->query("SELECT * FROM wishlist WHERE user_id=$user AND package_id=$id")->num_rows > 0;
$reviews = $conn->query("SELECT r.*,registration.username,registration.profile_photo FROM reviews r JOIN registration ON r.user_id=registration.id WHERE package_id=$id ORDER BY r.created_at DESC");
$avg_data = $conn->query("SELECT AVG(rating) as avg_rating,COUNT(*) as total_reviews FROM reviews WHERE package_id=$id")->fetch_assoc();
$avg_rating = $avg_data['avg_rating'] ? round($avg_data['avg_rating'], 1) : 0;
$total_reviews = $avg_data['total_reviews'];
$user_review = null;
if ($user > 0) {
    $ur = $conn->query("SELECT * FROM reviews WHERE user_id=$user AND package_id=$id");
    if ($ur->num_rows > 0) $user_review = $ur->fetch_assoc();
}
$highlights = $conn->query("SELECT * FROM package_highlights WHERE package_id=$id");
$itinerary = $conn->query("SELECT * FROM package_itinerary WHERE package_id=$id ORDER BY day_number ASC");
$includes = $conn->query("SELECT * FROM package_includes WHERE package_id=$id");
$excludes = $conn->query("SELECT * FROM package_excludes WHERE package_id=$id");
$faq = $conn->query("SELECT * FROM package_faq WHERE package_id=$id");
$tips = $conn->query("SELECT * FROM package_tips WHERE package_id=$id");
$images = $conn->query("SELECT * FROM package_images WHERE package_id=$id ORDER BY id ASC");
$hotel_res = $conn->query("SELECT * FROM hotels WHERE package_id=$id");
$hotel = $hotel_res->fetch_assoc();
$hotel_id = $hotel ? $hotel['id'] : 0;
$hotel_images = $conn->query("SELECT * FROM hotel_images WHERE hotel_id=$hotel_id");
$dur = 0;
if (!empty($package['start_date']) && !empty($package['end_date']))
    $dur = intval((strtotime($package['end_date']) - strtotime($package['start_date'])) / 86400);
$dur_label = $dur > 0 ? $dur . 'N ' . ($dur + 1) . 'D' : 'Flexible';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($package['title']); ?> | TravelCore</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            --c: #00eaff;
            --g: #00ff88;
            --p: #8b5cf6;
            --y: #fbbf24;
            --glass: rgba(255, 255, 255, 0.055);
            --bdr: rgba(255, 255, 255, 0.12);
            --txt: #e2e8f0;
            --dim: rgba(255, 255, 255, 0.55);
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #060b14 url('img/hero-bg.jpg') center top/cover no-repeat scroll;
            color: var(--txt);
            overflow-x: hidden;
            min-height: 100vh;
        }

        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background: rgba(4, 8, 18, 0.88);
            z-index: 0;
        }

        * {
            position: relative;
            z-index: 1;
        }

        ::-webkit-scrollbar {
            width: 5px;
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(0, 234, 255, 0.4);
            border-radius: 10px;
        }

        .container {
            max-width: 1160px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .page-wrap {
            padding: 100px 0 80px;
        }

        .layout {
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 28px;
            align-items: start;
        }

        @media(max-width:1024px) {
            .layout {
                grid-template-columns: 1fr;
            }
        }

        .col-left {
            display: flex;
            flex-direction: column;
            gap: 22px;
        }

        .col-right {
            display: flex;
            flex-direction: column;
            gap: 22px;
        }

        @media(min-width:1024px) {
            .col-right {
                position: sticky;
                top: 90px;
            }
        }

        .gc {
            background: var(--glass);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--bdr);
            border-radius: 22px;
            padding: 26px;
            transition: border-color .3s;
        }

        .gc:hover {
            border-color: rgba(255, 255, 255, 0.2);
        }

        .sec-title {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 18px;
            font-weight: 800;
            color: #fff;
            margin-bottom: 18px;
            padding-bottom: 14px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .sec-title .icon {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
        }

        .hero-img-wrap {
            position: relative;
            border-radius: 18px;
            overflow: hidden;
            background: #0d1420;
        }

        #mainImage {
            width: 100%;
            height: 420px;
            object-fit: cover;
            display: block;
            transition: transform .5s;
        }

        .hero-img-wrap:hover #mainImage {
            transform: scale(1.03);
        }

        .hero-img-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(to top, rgba(4, 8, 18, 0.65) 0%, transparent 55%);
        }

        .hero-badges {
            position: absolute;
            top: 16px;
            left: 16px;
            right: 16px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .hbdg {
            backdrop-filter: blur(12px);
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .5px;
        }

        .hbdg-cat {
            background: rgba(0, 0, 0, 0.6);
            color: var(--c);
            border: 1px solid rgba(0, 234, 255, 0.35);
        }

        .hbdg-ok {
            background: rgba(0, 255, 136, 0.2);
            color: #00ff88;
            border: 1px solid rgba(0, 255, 136, 0.4);
        }

        .hbdg-low {
            background: rgba(251, 191, 36, 0.2);
            color: #fbbf24;
            border: 1px solid rgba(251, 191, 36, 0.4);
        }

        .hbdg-full {
            background: rgba(239, 68, 68, 0.2);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.35);
        }

        .hero-rating {
            position: absolute;
            bottom: 16px;
            left: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(0, 0, 0, 0.65);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 30px;
            padding: 7px 16px;
        }

        .hero-rating .stars {
            color: #fbbf24;
            font-size: 14px;
            letter-spacing: 1px;
        }

        .hero-rating span {
            font-size: 13px;
            color: #fff;
            font-weight: 700;
        }

        .hero-rating small {
            font-size: 11px;
            color: var(--dim);
        }

        .thumbs {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 12px;
        }

        .thumb {
            width: 90px;
            height: 62px;
            border-radius: 10px;
            overflow: hidden;
            border: 2px solid rgba(255, 255, 255, 0.15);
            cursor: pointer;
            transition: all .3s;
            flex-shrink: 0;
            background: #0d1420;
        }

        .thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .thumb:hover {
            border-color: var(--c);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 234, 255, 0.2);
        }

        .pkg-title {
            font-size: 26px;
            font-weight: 800;
            color: #fff;
            margin-bottom: 10px;
            line-height: 1.2;
        }

        .pkg-loc {
            font-size: 13px;
            color: var(--dim);
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 16px;
        }

        .pkg-loc i {
            color: var(--c);
        }

        .info-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }

        .pill {
            display: flex;
            align-items: center;
            gap: 7px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 30px;
            padding: 7px 16px;
            font-size: 13px;
            color: var(--txt);
        }

        .pill i {
            color: var(--c);
            font-size: 12px;
        }

        .pill strong {
            color: #fff;
        }

        .pkg-desc {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.65);
            line-height: 1.8;
        }

        .hl-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        @media(max-width:600px) {
            .hl-grid {
                grid-template-columns: 1fr;
            }
        }

        .hl-item {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            background: rgba(0, 234, 255, 0.04);
            border: 1px solid rgba(0, 234, 255, 0.12);
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 13px;
            color: var(--txt);
            transition: .3s;
        }

        .hl-item:hover {
            background: rgba(0, 234, 255, 0.08);
            border-color: rgba(0, 234, 255, 0.25);
        }

        .hl-dot {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: rgba(0, 234, 255, 0.15);
            border: 1.5px solid var(--c);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 9px;
            color: var(--c);
            flex-shrink: 0;
            margin-top: 1px;
        }

        .day-card {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.07);
            border-left: 3px solid var(--c);
            border-radius: 12px;
            padding: 16px 18px;
            margin-bottom: 12px;
            transition: .3s;
        }

        .day-card:hover {
            background: rgba(0, 234, 255, 0.04);
        }

        .day-card:last-child {
            margin-bottom: 0;
        }

        .day-num {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            font-weight: 700;
            color: var(--c);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }

        .day-num .num {
            background: linear-gradient(135deg, var(--c), var(--g));
            color: #000;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 900;
        }

        .day-desc {
            font-size: 13px;
            color: rgba(255, 255, 255, 0.65);
            line-height: 1.75;
        }

        .ie-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 22px;
        }

        @media(max-width:700px) {
            .ie-grid {
                grid-template-columns: 1fr;
            }
        }

        .ie-list {
            list-style: none;
        }

        .ie-list li {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 9px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            font-size: 13px;
            color: rgba(255, 255, 255, 0.7);
        }

        .ie-list li:last-child {
            border-bottom: none;
        }

        .ie-list li i {
            font-size: 13px;
            margin-top: 1px;
            flex-shrink: 0;
        }

        .inc i {
            color: #00ff88;
        }

        .exc i {
            color: #ef4444;
        }

        .hotel-stars {
            color: #fbbf24;
            font-size: 16px;
            letter-spacing: 2px;
        }

        .hotel-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
            gap: 14px;
            margin: 16px 0;
        }

        .hm-label {
            font-size: 10px;
            font-weight: 700;
            color: var(--c);
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-bottom: 4px;
        }

        .hm-val {
            font-size: 14px;
            color: #fff;
            font-weight: 500;
        }

        .hotel-gallery {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 14px;
        }

        .hg-item {
            width: 110px;
            height: 78px;
            border-radius: 10px;
            overflow: hidden;
            border: 2px solid rgba(255, 255, 255, 0.1);
            cursor: pointer;
            transition: .3s;
            background: #0d1420;
        }

        .hg-item:hover {
            border-color: var(--y);
            transform: translateY(-4px);
            box-shadow: 0 8px 22px rgba(0, 0, 0, 0.5);
        }

        .hg-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .faq-item {
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 10px;
        }

        .faq-item:last-child {
            margin-bottom: 0;
        }

        .faq-q {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px 18px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            color: #fff;
            background: rgba(255, 255, 255, 0.03);
            transition: .3s;
            gap: 12px;
            user-select: none;
        }

        .faq-q:hover {
            background: rgba(0, 234, 255, 0.06);
        }

        .faq-q i {
            color: var(--c);
            font-size: 12px;
            flex-shrink: 0;
            transition: transform .3s;
        }

        .faq-a {
            display: none;
            padding: 0 18px 14px;
            font-size: 13px;
            color: rgba(255, 255, 255, 0.6);
            line-height: 1.75;
        }

        .faq-item.open .faq-a {
            display: block;
        }

        .faq-item.open .faq-q i {
            transform: rotate(180deg);
        }

        .faq-item.open .faq-q {
            background: rgba(0, 234, 255, 0.06);
        }

        .tips-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .tip-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            background: rgba(251, 191, 36, 0.04);
            border: 1px solid rgba(251, 191, 36, 0.15);
            border-radius: 12px;
            padding: 12px 16px;
            font-size: 13px;
            color: rgba(255, 255, 255, 0.7);
        }

        .tip-icon {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            background: rgba(251, 191, 36, 0.15);
            color: #fbbf24;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            flex-shrink: 0;
        }

        .rev-avg {
            display: flex;
            align-items: center;
            gap: 16px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 14px;
            padding: 16px 20px;
            margin-bottom: 16px;
        }

        .rev-score {
            font-size: 42px;
            font-weight: 900;
            color: #fbbf24;
            line-height: 1;
        }

        .rev-stars {
            color: #fbbf24;
            font-size: 18px;
            letter-spacing: 2px;
            margin-bottom: 3px;
        }

        .rev-count {
            font-size: 12px;
            color: var(--dim);
        }

        .rev-card {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.07);
            border-radius: 14px;
            padding: 16px;
            margin-bottom: 12px;
            transition: .3s;
        }

        .rev-card:hover {
            border-color: rgba(255, 193, 7, 0.2);
        }

        .rev-card:last-child {
            margin-bottom: 0;
        }

        .rev-card.mine {
            border-color: rgba(0, 234, 255, 0.2);
            background: rgba(0, 234, 255, 0.03);
        }

        .rev-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 10px;
        }

        .rev-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: rgba(0, 234, 255, 0.1);
            border: 2px solid rgba(0, 234, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--c);
            font-size: 16px;
            overflow: hidden;
            flex-shrink: 0;
        }

        .rev-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .rev-name {
            font-size: 14px;
            font-weight: 700;
            color: #fff;
        }

        .rev-stars-sm {
            color: #fbbf24;
            font-size: 13px;
            letter-spacing: 1px;
        }

        .rev-date {
            font-size: 11px;
            color: var(--dim);
        }

        .rev-text {
            font-size: 13px;
            color: rgba(255, 255, 255, 0.65);
            line-height: 1.7;
        }

        .star-ri {
            display: flex;
            flex-direction: row-reverse;
            gap: 4px;
            margin-bottom: 14px;
        }

        .star-ri input {
            display: none;
        }

        .star-ri label {
            font-size: 28px;
            color: rgba(255, 255, 255, 0.2);
            cursor: pointer;
            transition: .2s;
        }

        .star-ri label:hover,
        .star-ri label:hover~label {
            color: #fbbf24;
            transform: scale(1.2);
        }

        .star-ri input:checked~label {
            color: #fbbf24;
        }

        .review-ta {
            width: 100%;
            height: 100px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.05);
            border: 1.5px solid rgba(255, 255, 255, 0.12);
            color: #fff;
            padding: 12px;
            outline: none;
            font-family: 'Poppins', sans-serif;
            font-size: 13px;
            resize: vertical;
            transition: border-color .3s;
        }

        .review-ta:focus {
            border-color: var(--c);
        }

        .booking-card {
            background: rgba(0, 0, 0, 0.5);
            border: 1px solid rgba(0, 234, 255, 0.3);
            border-radius: 22px;
            padding: 26px;
        }

        .price-big {
            font-size: 32px;
            font-weight: 900;
            color: #00ff88;
            line-height: 1;
            margin-bottom: 4px;
        }

        .price-big sup {
            font-size: 16px;
            vertical-align: top;
            margin-top: 6px;
        }

        .price-sub {
            font-size: 12px;
            color: var(--dim);
            margin-bottom: 20px;
        }

        .status-banner {
            border-radius: 12px;
            padding: 13px 16px;
            font-size: 14px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
        }

        .sb-confirmed {
            background: rgba(0, 255, 136, 0.1);
            border: 1.5px solid #00ff88;
            color: #00ff88;
        }

        .sb-pending {
            background: rgba(255, 193, 7, 0.1);
            border: 1.5px solid #ffc107;
            color: #ffc107;
        }

        .sb-cancelled {
            background: rgba(239, 68, 68, 0.1);
            border: 1.5px solid #ef4444;
            color: #ef4444;
        }

        .sb-completed {
            background: rgba(99, 102, 241, 0.1);
            border: 1.5px solid #6366f1;
            color: #a5b4fc;
        }

        .binfo {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 14px 16px;
            margin-bottom: 16px;
        }

        .binfo-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 5px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .binfo-row:last-child {
            border-bottom: none;
        }

        .binfo-label {
            font-size: 13px;
            font-weight: 600;
            color: var(--dim);
        }

        .binfo-val {
            font-size: 13px;
            color: #fff;
            font-weight: 600;
        }

        .pay-bdg {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .5px;
        }

        .pay-paid {
            background: rgba(0, 255, 136, 0.15);
            color: #00ff88;
            border: 1px solid #00ff88;
        }

        .pay-pending {
            background: rgba(255, 193, 7, 0.15);
            color: #ffc107;
            border: 1px solid #ffc107;
        }

        .pay-verify {
            background: rgba(99, 102, 241, 0.15);
            color: #a5b4fc;
            border: 1px solid #6366f1;
        }

        .form-label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            color: var(--c);
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-bottom: 7px;
        }

        .form-input {
            width: 100%;
            padding: 11px 14px;
            border-radius: 10px;
            border: 1.5px solid rgba(255, 255, 255, 0.12);
            background: rgba(255, 255, 255, 0.04);
            color: #fff;
            font-family: 'Poppins', sans-serif;
            font-size: 13px;
            outline: none;
            transition: border-color .3s, background .3s;
            margin-bottom: 14px;
        }

        .form-input:focus {
            border-color: var(--c);
            background: rgba(0, 234, 255, 0.04);
        }

        .form-input::placeholder {
            color: rgba(255, 255, 255, 0.25);
        }

        .guest-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .summary-box {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 14px;
            margin-bottom: 16px;
        }

        .sum-row {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            color: var(--dim);
            padding: 4px 0;
        }

        .sum-row.disc {
            color: #00ff88;
        }

        .sum-row.total {
            font-size: 18px;
            font-weight: 800;
            color: #fff;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 10px;
            margin-top: 6px;
        }

        .sum-row.total span:last-child {
            color: #00ff88;
        }

        .coupon-row {
            display: flex;
            gap: 8px;
            margin-bottom: 8px;
        }

        .coupon-input {
            flex: 1;
            padding: 10px 14px;
            border-radius: 10px;
            border: 1.5px dashed rgba(0, 234, 255, 0.3);
            background: rgba(0, 234, 255, 0.03);
            color: #fff;
            font-family: 'Poppins', sans-serif;
            font-size: 13px;
            outline: none;
            text-transform: uppercase;
            transition: .3s;
        }

        .coupon-input:focus {
            border-color: var(--c);
        }

        .coupon-input::placeholder {
            color: rgba(255, 255, 255, 0.25);
            text-transform: none;
        }

        .pay-opts {
            display: flex;
            flex-direction: column;
            gap: 9px;
            margin-bottom: 18px;
        }

        .pay-opt input {
            display: none;
        }

        .pcl {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 13px 16px;
            border: 1.5px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            cursor: pointer;
            transition: .3s;
            background: rgba(0, 0, 0, 0.2);
        }

        .pay-opt input:checked+.pcl {
            border-color: var(--c);
            background: rgba(0, 234, 255, 0.07);
            box-shadow: 0 0 18px rgba(0, 234, 255, 0.12);
        }

        .pcl:hover {
            border-color: rgba(0, 234, 255, 0.3);
        }

        .pcl .pi {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }

        .pcl strong {
            display: block;
            font-size: 13px;
            color: #fff;
            margin-bottom: 2px;
        }

        .pcl small {
            font-size: 11px;
            color: var(--dim);
        }

        .btn-glow {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: linear-gradient(135deg, #00eaff, #00c3ff);
            color: #000;
            font-weight: 800;
            font-size: 14px;
            padding: 13px 20px;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            transition: .3s;
            text-decoration: none;
            width: 100%;
            position: relative;
            overflow: hidden;
        }

        .btn-glow::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, #00ff88, #00eaff);
            opacity: 0;
            transition: .3s;
        }

        .btn-glow>* {
            position: relative;
            z-index: 1;
        }

        .btn-glow:hover::after {
            opacity: 1;
        }

        .btn-glow:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(0, 234, 255, 0.35);
            color: #000;
        }

        .btn-danger {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: rgba(239, 68, 68, 0.15);
            color: #ef4444;
            font-weight: 700;
            font-size: 13px;
            padding: 11px 18px;
            border-radius: 12px;
            border: 1.5px solid rgba(239, 68, 68, 0.35);
            cursor: pointer;
            transition: .3s;
            text-decoration: none;
            width: 100%;
        }

        .btn-danger:hover {
            background: #ef4444;
            color: #fff;
            transform: translateY(-1px);
        }

        .btn-purple {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: rgba(139, 92, 246, 0.15);
            color: #a78bfa;
            font-weight: 700;
            font-size: 13px;
            padding: 11px 18px;
            border-radius: 12px;
            border: 1.5px solid rgba(139, 92, 246, 0.35);
            cursor: pointer;
            transition: .3s;
            text-decoration: none;
            width: 100%;
        }

        .btn-purple:hover {
            background: #8b5cf6;
            color: #fff;
            transform: translateY(-1px);
        }

        .btn-pink {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: rgba(236, 72, 153, 0.12);
            color: #f472b6;
            font-weight: 700;
            font-size: 13px;
            padding: 11px 18px;
            border-radius: 12px;
            border: 1.5px solid rgba(236, 72, 153, 0.3);
            cursor: pointer;
            transition: .3s;
            text-decoration: none;
            width: 100%;
        }

        .btn-pink:hover {
            background: #ec4899;
            color: #fff;
            transform: translateY(-1px);
        }

        .btn-outline-sm {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            background: transparent;
            color: var(--dim);
            font-size: 13px;
            font-weight: 600;
            padding: 10px 16px;
            border-radius: 10px;
            border: 1.5px solid rgba(255, 255, 255, 0.15);
            cursor: pointer;
            transition: .3s;
            text-decoration: none;
            width: 100%;
        }

        .btn-outline-sm:hover {
            border-color: var(--c);
            color: var(--c);
        }

        .action-row {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 14px;
        }

        .divider {
            height: 1px;
            background: rgba(255, 255, 255, 0.07);
            margin: 6px 0 16px;
        }

        .lb {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 9999;
            background: rgba(0, 0, 0, 0.92);
            justify-content: center;
            align-items: center;
        }

        .lb.open {
            display: flex;
        }

        .lb img {
            max-width: 90%;
            max-height: 85%;
            border-radius: 12px;
            border: 2px solid rgba(255, 255, 255, 0.2);
        }

        .lb-close {
            position: absolute;
            top: 24px;
            right: 28px;
            font-size: 36px;
            color: #fff;
            cursor: pointer;
            line-height: 1;
        }

        .modal-wrap {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 9999;
            background: rgba(0, 0, 0, 0.85);
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .modal-wrap.open {
            display: flex;
        }

        .modal-box {
            background: rgba(10, 18, 36, 0.97);
            backdrop-filter: blur(30px);
            border: 1px solid rgba(0, 234, 255, 0.25);
            border-radius: 24px;
            padding: 32px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.7);
            color: #fff;
        }

        .modal-box h3 {
            font-size: 22px;
            font-weight: 800;
            color: var(--c);
            margin-bottom: 6px;
            text-align: center;
        }

        .modal-box p {
            font-size: 12px;
            color: var(--dim);
            text-align: center;
            margin-bottom: 20px;
        }

        .modal-input {
            width: 100%;
            padding: 13px 16px;
            border-radius: 10px;
            border: 1.5px solid rgba(255, 255, 255, 0.1);
            background: rgba(0, 0, 0, 0.4);
            color: var(--c);
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
            font-weight: 600;
            outline: none;
            transition: .3s;
            margin-bottom: 14px;
        }

        .modal-input:focus {
            border-color: #00ff88;
        }

        #toast {
            position: fixed;
            top: 24px;
            right: 24px;
            background: rgba(0, 0, 0, 0.88);
            backdrop-filter: blur(16px);
            color: #fff;
            padding: 14px 24px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            font-weight: 700;
            font-size: 14px;
            z-index: 99999;
            opacity: 0;
            pointer-events: none;
            transition: all .4s;
            display: flex;
            align-items: center;
            gap: 10px;
            transform: translateX(60px);
        }

        #toast.show {
            opacity: 1;
            pointer-events: auto;
            transform: translateX(0);
        }

        #toast button {
            background: none;
            border: none;
            color: rgba(255, 255, 255, 0.5);
            font-size: 18px;
            cursor: pointer;
            padding: 0;
            line-height: 1;
        }

        @keyframes fu {
            from {
                opacity: 0;
                transform: translateY(20px)
            }

            to {
                opacity: 1;
                transform: translateY(0)
            }
        }

        .fu {
            animation: fu .6s ease both;
        }

        @media(max-width:600px) {
            .guest-grid {
                grid-template-columns: 1fr;
            }

            .hl-grid {
                grid-template-columns: 1fr;
            }

            .ie-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <?php include('includes/header.php'); ?>
    <div class="page-wrap">
        <div class="container">
            <?php
            if (!function_exists('fix_image_path')) {
                function fix_image_path($p)
                {
                    return $p;
                }
            }
            $first_img = $package['image'];
            if ($images->num_rows > 0) {
                $fr = $images->fetch_assoc();
                $first_img = $fr['image_path'];
                $images->data_seek(0);
            }
            $fimg = fix_image_path($first_img);
            if ($available <= 0) {
                $sc2 = 'hbdg-full';
                $st2 = 'Fully Booked';
            } elseif ($available <= 5) {
                $sc2 = 'hbdg-low';
                $st2 = $available . ' Seats Left';
            } else {
                $sc2 = 'hbdg-ok';
                $st2 = $available . ' Seats Available';
            }
            $stars_html = '';
            for ($s = 1; $s <= 5; $s++) $stars_html .= ($s <= round($avg_rating)) ? '★' : '<span style="opacity:.3">☆</span>';
            ?>
            <div class="layout">
                <div class="col-left">

                    <!-- Hero Image -->
                    <div class="gc fu">
                        <div class="hero-img-wrap">
                            <img id="mainImage" src="<?php echo $fimg; ?>" alt="<?php echo htmlspecialchars($package['title']); ?>" onerror="this.src='https://placehold.co/900x420/0a0f1a/334155?text=No+Image'">
                            <div class="hero-img-overlay"></div>
                            <div class="hero-badges">
                                <?php if (!empty($package['category'])): ?><span class="hbdg hbdg-cat"><?php echo htmlspecialchars($package['category']); ?></span><?php else: ?><span></span><?php endif; ?>
                                <span class="hbdg <?php echo $sc2; ?>"><?php echo $st2; ?></span>
                            </div>
                            <?php if ($avg_rating > 0): ?>
                                <div class="hero-rating">
                                    <span class="stars"><?php echo $stars_html; ?></span>
                                    <span><?php echo $avg_rating; ?></span>
                                    <small>(<?php echo $total_reviews; ?> reviews)</small>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php if ($images->num_rows > 0): ?>
                            <div class="thumbs">
                                <?php while ($img = $images->fetch_assoc()): $ip = fix_image_path($img['image_path']); ?>
                                    <div class="thumb" onclick="document.getElementById('mainImage').src='<?php echo $ip; ?>'">
                                        <img src="<?php echo $ip; ?>" alt="" loading="lazy">
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Package Info -->
                    <div class="gc fu">
                        <h1 class="pkg-title"><?php echo htmlspecialchars($package['title']); ?></h1>
                        <div class="pkg-loc"><i class="fa-solid fa-location-dot"></i><?php echo htmlspecialchars($package['destination']); ?><?php if (!empty($package['location'])): ?> &nbsp;·&nbsp; From <?php echo htmlspecialchars($package['location']); ?><?php endif; ?></div>
                        <div class="info-pills">
                            <span class="pill"><i class="fa-regular fa-clock"></i><strong><?php echo $dur_label; ?></strong></span>
                            <span class="pill"><i class="fa-solid fa-users"></i><strong><?php echo $package['seats']; ?></strong>&nbsp;Total Seats</span>
                            <?php if (!empty($package['start_date'])): ?><span class="pill"><i class="fa-regular fa-calendar"></i>From <strong><?php echo date('d M Y', strtotime($package['start_date'])); ?></strong></span><?php endif; ?>
                            <?php if (!empty($package['time_schedule'])): ?><span class="pill"><i class="fa-solid fa-route"></i><strong><?php echo htmlspecialchars($package['time_schedule']); ?></strong></span><?php endif; ?>
                        </div>
                        <p class="pkg-desc"><?php echo nl2br(htmlspecialchars($package['description'])); ?></p>
                    </div>

                    <!-- Highlights -->
                    <?php if ($highlights->num_rows > 0): ?>
                        <div class="gc fu">
                            <div class="sec-title">
                                <div class="icon" style="background:rgba(251,191,36,0.1);color:#fbbf24;"><i class="fa-solid fa-star"></i></div>Package Highlights
                            </div>
                            <div class="hl-grid">
                                <?php while ($h = $highlights->fetch_assoc()): ?>
                                    <div class="hl-item">
                                        <div class="hl-dot"><i class="fa-solid fa-check"></i></div><span><?php echo htmlspecialchars($h['highlight']); ?></span>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Itinerary -->
                    <?php if ($itinerary->num_rows > 0): ?>
                        <div class="gc fu">
                            <div class="sec-title">
                                <div class="icon" style="background:rgba(0,234,255,0.1);color:var(--c);"><i class="fa-solid fa-map-marked-alt"></i></div>Day-wise Itinerary
                            </div>
                            <?php while ($day = $itinerary->fetch_assoc()): ?>
                                <div class="day-card">
                                    <div class="day-num"><span class="num"><?php echo $day['day_number']; ?></span>Day <?php echo $day['day_number']; ?></div>
                                    <p class="day-desc"><?php echo htmlspecialchars($day['description']); ?></p>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Includes & Excludes -->
                    <?php if ($includes->num_rows > 0 || $excludes->num_rows > 0): ?>
                        <div class="gc fu">
                            <div class="ie-grid">
                                <?php if ($includes->num_rows > 0): ?>
                                    <div>
                                        <div class="sec-title" style="margin-bottom:14px;">
                                            <div class="icon" style="background:rgba(0,255,136,0.1);color:#00ff88;font-size:13px;"><i class="fa-solid fa-circle-check"></i></div>What's Included
                                        </div>
                                        <ul class="ie-list inc">
                                            <?php while ($inc = $includes->fetch_assoc()): ?><li><i class="fa-solid fa-check-circle"></i><?php echo htmlspecialchars($inc['service']); ?></li><?php endwhile; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>
                                <?php if ($excludes->num_rows > 0): ?>
                                    <div>
                                        <div class="sec-title" style="margin-bottom:14px;">
                                            <div class="icon" style="background:rgba(239,68,68,0.1);color:#ef4444;font-size:13px;"><i class="fa-solid fa-circle-xmark"></i></div>Not Included
                                        </div>
                                        <ul class="ie-list exc">
                                            <?php while ($ex = $excludes->fetch_assoc()): ?><li><i class="fa-solid fa-xmark-circle"></i><?php echo htmlspecialchars($ex['service']); ?></li><?php endwhile; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Hotel -->
                    <?php if ($hotel): ?>
                        <div class="gc fu">
                            <div class="sec-title">
                                <div class="icon" style="background:rgba(139,92,246,0.1);color:#a78bfa;"><i class="fa-solid fa-hotel"></i></div>Accommodation
                            </div>
                            <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
                                <div>
                                    <div style="font-size:18px;font-weight:800;color:#fff;margin-bottom:5px;"><?php echo htmlspecialchars($hotel['hotel_name']); ?></div>
                                    <div class="hotel-stars"><?php for ($s = 1; $s <= $hotel['star_rating']; $s++) echo '★'; ?></div>
                                </div>
                                <span style="background:rgba(139,92,246,0.12);color:#a78bfa;border:1px solid rgba(139,92,246,0.3);padding:5px 14px;border-radius:20px;font-size:12px;font-weight:700;"><?php echo htmlspecialchars($hotel['hotel_type']); ?></span>
                            </div>
                            <div class="hotel-meta">
                                <div>
                                    <div class="hm-label">Address</div>
                                    <div class="hm-val"><?php echo htmlspecialchars($hotel['address']); ?></div>
                                </div>
                                <div>
                                    <div class="hm-label">Check-In</div>
                                    <div class="hm-val"><?php echo htmlspecialchars($hotel['check_in']); ?></div>
                                </div>
                                <div>
                                    <div class="hm-label">Check-Out</div>
                                    <div class="hm-val"><?php echo htmlspecialchars($hotel['check_out']); ?></div>
                                </div>
                            </div>
                            <?php if (!empty($hotel['amenities'])): ?>
                                <div style="margin-bottom:14px;">
                                    <div class="hm-label" style="margin-bottom:8px;">Amenities</div>
                                    <div style="display:flex;flex-wrap:wrap;gap:7px;">
                                        <?php foreach (explode(',', $hotel['amenities']) as $am): ?>
                                            <span style="background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);border-radius:20px;padding:4px 12px;font-size:12px;color:var(--txt);"><?php echo trim(htmlspecialchars($am)); ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($hotel['description'])): ?><p style="font-size:13px;color:rgba(255,255,255,0.6);line-height:1.75;margin-bottom:14px;"><?php echo htmlspecialchars($hotel['description']); ?></p><?php endif; ?>
                            <?php if ($hotel_images && $hotel_images->num_rows > 0): ?>
                                <div class="hm-label" style="margin-bottom:8px;">Hotel Gallery</div>
                                <div class="hotel-gallery">
                                    <?php $hotel_images->data_seek(0);
                                    while ($hi = $hotel_images->fetch_assoc()): $hip = fix_image_path($hi['image_path']); ?>
                                        <div class="hg-item" onclick="openLb('<?php echo $hip; ?>')"><img src="<?php echo $hip; ?>" alt="" loading="lazy"></div>
                                    <?php endwhile; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Tips -->
                    <?php if ($tips->num_rows > 0): ?>
                        <div class="gc fu">
                            <div class="sec-title">
                                <div class="icon" style="background:rgba(251,191,36,0.1);color:#fbbf24;"><i class="fa-solid fa-lightbulb"></i></div>Travel Tips
                            </div>
                            <div class="tips-list">
                                <?php while ($t = $tips->fetch_assoc()): ?>
                                    <div class="tip-item">
                                        <div class="tip-icon"><i class="fa-solid fa-lightbulb"></i></div><span><?php echo htmlspecialchars($t['tip']); ?></span>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- FAQ -->
                    <?php if ($faq->num_rows > 0): ?>
                        <div class="gc fu">
                            <div class="sec-title">
                                <div class="icon" style="background:rgba(0,234,255,0.1);color:var(--c);"><i class="fa-solid fa-circle-question"></i></div>Frequently Asked Questions
                            </div>
                            <?php $fi = 0;
                            while ($f = $faq->fetch_assoc()): $fi++; ?>
                                <div class="faq-item" id="faq<?php echo $fi; ?>">
                                    <div class="faq-q" onclick="toggleFaq('faq<?php echo $fi; ?>')">
                                        <?php echo htmlspecialchars($f['question']); ?><i class="fa-solid fa-chevron-down"></i>
                                    </div>
                                    <div class="faq-a"><?php echo htmlspecialchars($f['answer']); ?></div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Reviews -->
                    <div class="gc fu">
                        <div class="sec-title">
                            <div class="icon" style="background:rgba(251,191,36,0.1);color:#fbbf24;"><i class="fa-solid fa-star"></i></div>Customer Reviews
                        </div>
                        <?php if ($total_reviews > 0): ?>
                            <div class="rev-avg">
                                <div class="rev-score"><?php echo $avg_rating; ?></div>
                                <div>
                                    <div class="rev-stars"><?php echo $stars_html; ?></div>
                                    <div class="rev-count"><?php echo $total_reviews; ?> verified review<?php echo $total_reviews != 1 ? 's' : ''; ?></div>
                                </div>
                            </div>
                        <?php endif; ?>
                        <?php if ($reviews->num_rows == 0): ?><p style="color:var(--dim);font-size:14px;text-align:center;padding:20px 0;">No reviews yet — be the first! ✨</p><?php endif; ?>
                        <?php while ($r = $reviews->fetch_assoc()):
                            $is_me = $r['user_id'] == $user;
                            $rs = '';
                            for ($s = 1; $s <= 5; $s++) $rs .= ($s <= $r['rating']) ? '★' : '<span style="opacity:.25">☆</span>';
                            $ap = 'uploads/' . $r['profile_photo'];
                            $hav = !empty($r['profile_photo']) && $r['profile_photo'] != 'default.png' && file_exists($ap); ?>
                            <div class="rev-card <?php echo $is_me ? 'mine' : ''; ?>">
                                <div class="rev-header">
                                    <div class="rev-avatar"><?php if ($hav): ?><img src="<?php echo $ap; ?>" alt=""><?php else: ?><i class="fa-solid fa-user"></i><?php endif; ?></div>
                                    <div style="flex:1;">
                                        <div class="rev-name"><?php echo htmlspecialchars($r['username']); ?><?php if ($is_me): ?><span style="font-size:11px;color:var(--c);font-weight:600;margin-left:6px;">(You)</span><?php endif; ?></div>
                                        <div style="display:flex;align-items:center;gap:8px;"><span class="rev-stars-sm"><?php echo $rs; ?></span><span class="rev-date"><?php echo date('d M Y', strtotime($r['created_at'])); ?></span></div>
                                    </div>
                                </div>
                                <p class="rev-text"><?php echo nl2br(htmlspecialchars($r['comment'])); ?></p>
                            </div>
                        <?php endwhile; ?>
                        <?php if ($user > 0): ?>
                            <div class="divider"></div>
                            <div style="font-size:15px;font-weight:700;color:#fff;margin-bottom:14px;"><?php echo $user_review ? 'Update Your Review' : 'Write a Review'; ?></div>
                            <form method="post">
                                <label class="form-label">Your Rating</label>
                                <div class="star-ri">
                                    <?php for ($s = 5; $s >= 1; $s--): ?>
                                        <input type="radio" name="rating" value="<?php echo $s; ?>" id="s<?php echo $s; ?>" <?php echo ($user_review && $user_review['rating'] == $s) ? 'checked' : (!$user_review && $s == 5 ? 'required' : ''); ?>>
                                        <label for="s<?php echo $s; ?>">★</label>
                                    <?php endfor; ?>
                                </div>
                                <label class="form-label">Your Review</label>
                                <textarea class="review-ta" name="comment" required placeholder="Share your experience..."><?php echo $user_review ? htmlspecialchars($user_review['comment']) : ''; ?></textarea>
                                <div class="action-row" style="margin-top:12px;">
                                    <button class="btn-glow" name="submit_review" style="flex:1;max-width:200px;"><i class="fa-solid fa-paper-plane"></i><span><?php echo $user_review ? 'Update' : 'Submit Review'; ?></span></button>
                                    <?php if ($user_review): ?><button type="submit" class="btn-danger" style="width:auto;padding:11px 18px;" name="delete_review" onclick="return confirm('Delete review?')"><i class="fa-solid fa-trash-can"></i>Delete</button><?php endif; ?>
                                </div>
                            </form>
                        <?php else: ?>
                            <p style="font-size:14px;color:var(--dim);margin-top:10px;"><a href="login.php" style="color:var(--c);text-decoration:none;font-weight:700;">Login</a> to write a review.</p>
                        <?php endif; ?>
                    </div>

                </div><!-- col-left -->

                <!-- RIGHT COLUMN -->
                <div class="col-right">
                    <div class="booking-card fu">
                        <div class="price-big"><sup>₹</sup><?php echo number_format($package['price']); ?></div>
                        <div class="price-sub">per adult &nbsp;·&nbsp; All taxes included</div>
                        <div class="divider"></div>

                        <?php if ($user > 0 && $booking_details):
                            $bs = $booking_details['status'];
                            $bp = $booking_details['payment_status'] ?? 'Pending';
                            $bref = '#TC-' . str_pad($booking_details['id'], 5, '0', STR_PAD_LEFT);
                            $bdate = !empty($booking_details['travel_date']) ? date('d M Y', strtotime($booking_details['travel_date'])) : 'N/A';
                            $btotal = floatval($booking_details['total_price']) > 0 ? $booking_details['total_price'] : $package['price'];
                            $scc = 'sb-pending';
                            if (in_array($bs, ['confirmed', 'booked'])) $scc = 'sb-confirmed';
                            elseif ($bs == 'cancelled') $scc = 'sb-cancelled';
                            elseif ($bs == 'completed') $scc = 'sb-completed'; ?>
                            <div class="status-banner <?php echo $scc; ?>">
                                <?php if (in_array($bs, ['confirmed', 'booked'])) echo '✅ Booking Confirmed';
                                elseif ($bs == 'pending') echo '⏳ Pending Admin Approval';
                                elseif ($bs == 'cancelled') echo '❌ Booking Cancelled';
                                elseif ($bs == 'completed') echo '🎉 Trip Completed'; ?>
                            </div>
                            <div class="binfo">
                                <div class="binfo-row"><span class="binfo-label">Booking Ref</span><span class="binfo-val" style="color:var(--c);"><?php echo $bref; ?></span></div>
                                <div class="binfo-row"><span class="binfo-label">Travel Date</span><span class="binfo-val"><?php echo $bdate; ?></span></div>
                                <div class="binfo-row"><span class="binfo-label">Guests</span><span class="binfo-val"><?php echo $booking_details['adults'] ?? 1; ?> Adult, <?php echo $booking_details['children'] ?? 0; ?> Child</span></div>
                                <div class="binfo-row"><span class="binfo-label">Amount</span><span class="binfo-val" style="color:#00ff88;">₹<?php echo number_format($btotal); ?></span></div>
                                <div class="binfo-row"><span class="binfo-label">Payment</span><span class="pay-bdg <?php if ($bp == 'Paid') echo 'pay-paid';
                                                                                                                    elseif ($bp == 'Verification Pending') echo 'pay-verify';
                                                                                                                    else echo 'pay-pending'; ?>"><?php echo htmlspecialchars($bp); ?></span></div>
                                <?php if (!empty($booking_details['payment_method'])): ?><div class="binfo-row"><span class="binfo-label">Method</span><span class="binfo-val"><?php echo htmlspecialchars($booking_details['payment_method']); ?></span></div><?php endif; ?>
                                <?php if (!empty($booking_details['transaction_id'])): ?><div class="binfo-row"><span class="binfo-label">UTR</span><span class="binfo-val" style="color:var(--c);font-size:12px;"><?php echo htmlspecialchars($booking_details['transaction_id']); ?></span></div><?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <form method="post" id="bookingForm">
                            <?php if ($user > 0): ?>
                                <?php if (!$has_active_booking && ($booking_details === null || in_array($booking_details['status'], ['cancelled', 'completed']))): ?>

                                    <label class="form-label"><i class="fa-regular fa-calendar" style="color:var(--c);"></i> Travel Date</label>
                                    <input type="date" class="form-input" name="travel_date" required min="<?php echo date('Y-m-d'); ?>">
                                    <div class="guest-grid">
                                        <div><label class="form-label">Adults</label><input type="number" class="form-input" name="adults" id="adults" value="1" min="1" max="<?php echo max(1, $available); ?>" onchange="calcPrice()" onkeyup="calcPrice()" required></div>
                                        <div><label class="form-label">Children <small style="color:var(--dim);font-size:10px;">(50% off)</small></label><input type="number" class="form-input" name="children" id="children" value="0" min="0" max="<?php echo max(0, $available); ?>" onchange="calcPrice()" onkeyup="calcPrice()"></div>
                                    </div>

                                    <div class="summary-box">
                                        <div class="sum-row"><span>Base price/adult</span><span>₹<?php echo number_format($package['price']); ?></span></div>
                                        <div class="sum-row"><span>Total guests</span><span id="total-guests">1</span></div>
                                        <div class="sum-row disc" id="discount-row" style="display:none;"><span>Discount (<span id="coupon-name-display"></span>)</span><span id="discount-display">-₹0</span></div>
                                        <div class="sum-row total"><span>Total</span><span>₹<span id="total-price-display"><?php echo number_format($package['price']); ?></span></span></div>
                                    </div>

                                    <div class="coupon-row">
                                        <input type="text" class="coupon-input" id="promo_code" placeholder="Enter promo code...">
                                        <button type="button" onclick="applyCoupon()" class="btn-glow" style="width:auto;padding:10px 16px;font-size:13px;"><i class="fa-solid fa-tag"></i><span>Apply</span></button>
                                    </div>
                                    <div id="coupon-msg" style="font-size:12px;color:var(--dim);margin-bottom:14px;">Try <span style="color:var(--c);cursor:pointer;font-weight:700;" onclick="document.getElementById('promo_code').value='WELCOME20';applyCoupon();">WELCOME20</span> or <span style="color:var(--c);cursor:pointer;font-weight:700;" onclick="document.getElementById('promo_code').value='TRAVEL50';applyCoupon();">TRAVEL50</span></div>

                                    <label class="form-label"><i class="fa-solid fa-credit-card" style="color:var(--c);"></i> Payment Method</label>
                                    <div class="pay-opts">
                                        <label class="pay-opt"><input type="radio" name="payment_method" value="Online Payment" checked>
                                            <div class="pcl">
                                                <div class="pi" style="background:rgba(99,102,241,0.12);color:#818cf8;"><i class="fa-brands fa-cc-visa"></i></div>
                                                <div><strong>Pay Online Now</strong><small>UPI, Cards, NetBanking</small></div>
                                            </div>
                                        </label>
                                        <label class="pay-opt"><input type="radio" name="payment_method" value="Pay on Arrival">
                                            <div class="pcl">
                                                <div class="pi" style="background:rgba(16,185,129,0.12);color:#10b981;"><i class="fa-solid fa-money-bill-wave"></i></div>
                                                <div><strong>Pay on Arrival</strong><small>Pay cash at destination</small></div>
                                            </div>
                                        </label>
                                    </div>

                                    <input type="hidden" name="applied_coupon" id="applied_coupon" value="">
                                    <input type="hidden" name="discount_amount" id="discount_amount_input" value="0">
                                    <input type="hidden" name="total_price" id="total_price_input" value="<?php echo $package['price']; ?>">
                                    <input type="hidden" name="transaction_id" id="form_txn_id" value="">
                                    <input type="hidden" name="user_upi_id" id="form_user_upi" value="">
                                    <input type="hidden" name="book" value="1">

                                    <?php if ($available > 0): ?>
                                        <button type="button" class="btn-glow" id="btn-book" onclick="handlePayment(event)" style="margin-bottom:10px;"><i class="fa-solid fa-bolt"></i><span>Book This Package</span></button>
                                    <?php else: ?>
                                        <div style="text-align:center;padding:14px;border-radius:12px;background:rgba(239,68,68,0.08);border:1px solid rgba(239,68,68,0.25);color:#ef4444;font-weight:700;font-size:13px;margin-bottom:10px;"><i class="fa-solid fa-circle-exclamation"></i> No seats available</div>
                                    <?php endif; ?>

                                <?php elseif ($has_active_booking): ?>
                                    <?php if (in_array($booking_details['status'], ['confirmed', 'booked'])): ?>
                                        <a href="ticket.php?id=<?php echo $booking_details['id']; ?>" target="_blank" class="btn-purple" style="margin-bottom:10px;"><i class="fa-solid fa-ticket"></i>Download E-Ticket</a>
                                        <button type="submit" class="btn-danger" name="cancel" formnovalidate style="margin-bottom:10px;" onclick="return confirm('Cancel this booking?')"><i class="fa-solid fa-xmark-circle"></i>Cancel Booking</button>
                                    <?php elseif ($booking_details['status'] == 'pending'): ?>
                                        <button type="submit" class="btn-danger" name="cancel" formnovalidate style="margin-bottom:10px;" onclick="return confirm('Cancel request?')"><i class="fa-solid fa-xmark-circle"></i>Cancel Request</button>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <?php if (!$in_wishlist): ?>
                                    <button type="submit" class="btn-pink" name="add_wishlist" formnovalidate><i class="fa-solid fa-heart"></i>Add to Wishlist</button>
                                <?php else: ?>
                                    <button type="submit" class="btn-outline-sm" name="remove_wishlist" formnovalidate><i class="fa-solid fa-heart-crack"></i>Remove from Wishlist</button>
                                <?php endif; ?>

                            <?php else: ?>
                                <a href="login.php" class="btn-glow" style="margin-bottom:10px;"><i class="fa-solid fa-right-to-bracket"></i><span>Login to Book</span></a>
                                <div style="text-align:center;font-size:12px;color:var(--dim);">New here? <a href="registeason.php" style="color:var(--c);font-weight:700;">Register Free</a></div>
                            <?php endif; ?>
                        </form>

                        <div class="divider"></div>
                        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;text-align:center;">
                            <div style="font-size:11px;color:var(--dim);">
                                <div style="font-size:18px;color:#00ff88;margin-bottom:4px;"><i class="fa-solid fa-shield-check"></i></div>Secure Booking
                            </div>
                            <div style="font-size:11px;color:var(--dim);">
                                <div style="font-size:18px;color:var(--c);margin-bottom:4px;"><i class="fa-solid fa-headset"></i></div>24/7 Support
                            </div>
                            <div style="font-size:11px;color:var(--dim);">
                                <div style="font-size:18px;color:#fbbf24;margin-bottom:4px;"><i class="fa-solid fa-tags"></i></div>Best Price
                            </div>
                        </div>
                    </div>
                </div><!-- col-right -->
            </div><!-- layout -->
        </div>
    </div><!-- container/page-wrap -->

    <!-- Lightbox -->
    <div class="lb" id="lb" onclick="closeLb()"><span class="lb-close">&times;</span><img id="lbImg" src="" alt=""></div>

    <!-- QR Modal -->
    <div class="modal-wrap" id="qrModal">
        <div class="modal-box" style="text-align:center;">
            <h3>Scan to Pay</h3>
            <p>Use GPay, PhonePe, Paytm or any UPI app</p>
            <div style="background:#fff;padding:14px;border-radius:16px;display:inline-block;margin-bottom:16px;"><img id="qrImage" src="" style="width:200px;height:200px;display:block;"></div>
            <div style="font-size:22px;font-weight:900;color:#00ff88;margin-bottom:8px;">₹<span id="qrAmount"></span></div>
            <div style="font-size:12px;color:var(--dim);background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.08);border-radius:20px;padding:5px 14px;display:inline-block;margin-bottom:20px;">UPI: <?php echo htmlspecialchars($sys_settings['admin_upi_id'] ?? ''); ?></div>
            <div style="display:flex;gap:10px;">
                <button class="btn-danger" style="flex:1;" onclick="closeModal('qrModal')"><i class="fa-solid fa-arrow-left"></i>Back</button>
                <button class="btn-glow" style="flex:1;" onclick="showTxnForm()"><i class="fa-solid fa-check"></i><span>I've Paid</span></button>
            </div>
        </div>
    </div>

    <!-- TXN Modal -->
    <div class="modal-wrap" id="txnModal">
        <div class="modal-box">
            <h3>Payment Details</h3>
            <p>Enter UTR number and UPI ID for quick verification.</p>
            <label class="form-label">Transaction ID / UTR Number</label>
            <input type="text" id="txn_id_input" class="modal-input" placeholder="e.g. 312345678901">
            <label class="form-label">Your UPI ID</label>
            <input type="text" id="user_upi_input" class="modal-input" placeholder="e.g. yourname@upi">
            <div style="display:flex;gap:10px;">
                <button class="btn-danger" style="flex:1;" onclick="closeModal('txnModal');openModal('qrModal');"><i class="fa-solid fa-arrow-left"></i>Back</button>
                <button class="btn-glow" style="flex:1;" onclick="submitFinalBooking()"><i class="fa-solid fa-paper-plane"></i><span>Submit</span></button>
            </div>
        </div>
    </div>

    <div id="toast"><span id="toast-msg"></span><button onclick="closeToast()">×</button></div>

    <?php include('includes/footer.php'); ?>
    <script>
        function openLb(s) {
            document.getElementById('lbImg').src = s;
            document.getElementById('lb').classList.add('open');
        }

        function closeLb() {
            document.getElementById('lb').classList.remove('open');
        }

        function openModal(i) {
            document.getElementById(i).classList.add('open');
        }

        function closeModal(i) {
            document.getElementById(i).classList.remove('open');
        }
        document.querySelectorAll('.modal-wrap').forEach(m => {
            m.addEventListener('click', function(e) {
                if (e.target === this) closeModal(this.id);
            });
        });

        function toggleFaq(i) {
            const el = document.getElementById(i);
            const w = el.classList.contains('open');
            document.querySelectorAll('.faq-item.open').forEach(f => f.classList.remove('open'));
            if (!w) el.classList.add('open');
        }

        function showToast(m) {
            document.getElementById('toast-msg').textContent = m;
            document.getElementById('toast').classList.add('show');
            setTimeout(closeToast, 4000);
        }

        function closeToast() {
            document.getElementById('toast').classList.remove('show');
        }
        const basePrice = <?php echo floatval($package['price']); ?>;
        let dp = 0,
            md = 0;

        function applyCoupon() {
            const code = document.getElementById('promo_code').value.trim();
            const mb = document.getElementById('coupon-msg');
            if (!code) {
                mb.innerHTML = '<span style="color:#ef4444;">Please enter a promo code.</span>';
                return;
            }
            const fd = new FormData();
            fd.append('action', 'check_coupon');
            fd.append('code', code);
            fetch('', {
                method: 'POST',
                body: fd
            }).then(r => r.json()).then(d => {
                if (d.status === 'success') {
                    mb.innerHTML = '<span style="color:#00ff88;">✅ ' + code.toUpperCase() + ' applied!</span>';
                    dp = d.discount_percent;
                    md = d.max_discount;
                    document.getElementById('applied_coupon').value = code.toUpperCase();
                    document.getElementById('coupon-name-display').innerText = code.toUpperCase();
                    calcPrice();
                } else {
                    mb.innerHTML = '<span style="color:#ef4444;">❌ ' + d.message + '</span>';
                    dp = 0;
                    md = 0;
                    document.getElementById('applied_coupon').value = '';
                    calcPrice();
                }
            });
        }

        function calcPrice() {
            const a = parseInt(document.getElementById('adults')?.value || 1) || 1;
            const c = parseInt(document.getElementById('children')?.value || 0) || 0;
            let sub = (a * basePrice) + (c * (basePrice / 2));
            let disc = 0;
            if (dp > 0) {
                disc = sub * dp / 100;
                if (disc > md) disc = md;
                document.getElementById('discount-row').style.display = 'flex';
                document.getElementById('discount-display').innerText = '-₹' + disc.toLocaleString('en-IN');
            } else {
                const dr = document.getElementById('discount-row');
                if (dr) dr.style.display = 'none';
            }
            const total = sub - disc;
            if (document.getElementById('total-guests')) document.getElementById('total-guests').innerText = a + c;
            if (document.getElementById('total-price-display')) document.getElementById('total-price-display').innerText = total.toLocaleString('en-IN');
            if (document.getElementById('total_price_input')) document.getElementById('total_price_input').value = total;
            if (document.getElementById('discount_amount_input')) document.getElementById('discount_amount_input').value = disc;
        }
        window.addEventListener('load', () => {
            if (document.getElementById('adults')) calcPrice();
        });

        function handlePayment(e) {
            const form = document.getElementById('bookingForm');
            if (!form.reportValidity()) return;
            const pm = document.querySelector('input[name="payment_method"]:checked').value;
            const skip = "<?php echo $sys_settings['skip_payment'] ?? '0'; ?>";
            if (pm === 'Online Payment' && skip == '0') {
                const upi = "<?php echo $sys_settings['admin_upi_id'] ?? ''; ?>";
                if (!upi) {
                    alert("Admin UPI ID not configured.");
                    return;
                }
                const amt = document.getElementById('total_price_input').value;
                const pkg = encodeURIComponent("<?php echo addslashes($package['title']); ?>");
                document.getElementById('qrImage').src = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(`upi://pay?pa=${upi}&pn=TravelCore&am=1&cu=INR&tn=${pkg}`);
                document.getElementById('qrAmount').innerText = amt;
                openModal('qrModal');
            } else {
                form.submit();
            }
        }

        function showTxnForm() {
            closeModal('qrModal');
            openModal('txnModal');
        }

        function submitFinalBooking() {
            const t = document.getElementById('txn_id_input').value.trim();
            const u = document.getElementById('user_upi_input').value.trim();
            if (!t || !u) {
                alert("Please enter both UTR Number and UPI ID.");
                return;
            }
            document.getElementById('form_txn_id').value = t;
            document.getElementById('form_user_upi').value = u;
            const btn = document.getElementById('btn-book');
            if (btn) {
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Processing...</span>';
                btn.style.pointerEvents = 'none';
            }
            document.getElementById('bookingForm').submit();
        }
        <?php if ($message): ?>showToast(<?php echo json_encode($message); ?>);
        <?php endif; ?>
    </script>
</body>

</html>