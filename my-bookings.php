<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include("db.php");
$user = $_SESSION['user_id'];

// --- AUTO-UPDATE PAST BOOKINGS TO 'COMPLETED' ---
$conn->query("UPDATE bookings SET status='completed' WHERE travel_date < CURDATE() AND status IN ('booked', 'confirmed')");

// ================= CANCEL BOOKING LOGIC =================
if (isset($_POST['cancel']) && isset($_POST['booking_id'])) {
    $booking_id = intval($_POST['booking_id']);

    // Pehle check karte hain ki kya ye booking sach mein 'booked' status mein hai?
    $check = $conn->query("SELECT package_id FROM bookings WHERE id=$booking_id AND user_id=$user AND status IN ('booked', 'confirmed', 'pending')");

    if ($check->num_rows > 0) {
        // 1. Booking status ko 'cancelled' karo
        $conn->query("UPDATE bookings SET status='cancelled' WHERE id=$booking_id AND user_id=$user");

                $_SESSION['toast'] = "Booking cancelled successfully! ✅";
    }
    header("Location: my-bookings.php");
    exit();
}

// ================= REMOVE FROM LIST =================
if (isset($_POST['remove']) && isset($_POST['booking_id'])) {
    $booking_id = intval($_POST['booking_id']);
    $conn->query("DELETE FROM bookings WHERE id=$booking_id AND user_id=$user AND status IN ('cancelled', 'completed')");
    $_SESSION['toast'] = "Booking record removed! 🗑️";
    header("Location: my-bookings.php");
    exit();
}

// FETCH BOOKINGS
$bookings_query = $conn->query("
    SELECT b.*, p.title, p.image, p.price, p.location 
    FROM bookings b 
    JOIN packages p ON b.package_id = p.id 
    WHERE b.user_id = $user 
    ORDER BY b.created_at DESC
");

$upcoming_trips = [];
$past_trips = [];
$today = date('Y-m-d');

while ($row = $bookings_query->fetch_assoc()) {
    if (!empty($row['travel_date']) && $row['travel_date'] < $today) {
        $past_trips[] = $row;
    } else {
        $upcoming_trips[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings | Modern View</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #00eaff;
            --primary-hover: #00bccc;
            --danger: #ff4b4b;
            --danger-hover: #e03e3e;
            --success: #00ff88;
            --bg-overlay: rgba(10, 10, 15, 0.85);
            --card-bg: rgba(255, 255, 255, 0.05);
            --card-border: rgba(255, 255, 255, 0.1);
        }

        body {
            background: linear-gradient(var(--bg-overlay), var(--bg-overlay)), url('img/hero-bg.jpg') no-repeat center center scroll;
            background-size: cover;
            font-family: 'Poppins', sans-serif;
            color: #ffffff;
            min-height: 100vh;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 1100px;
            margin: 10px auto;
            padding: 0 20px;
        }

        h1.page-title {
            margin-top: 80px;
            text-align: center;
            font-weight: 600;
            font-size: 2.5rem;
            margin-bottom: 50px;
            letter-spacing: 1px;
            background: linear-gradient(90deg, #00eaff, #00ff88, #006eff, #00ff55, #b700ff, #00ff88, #00d9ff, #00ff88);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            animation: fadeInDown 0.8s ease-out;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 30px;
        }

        /* Ultra-Modern Glass Card */
        .card {
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 24px;
            border: 1px solid var(--card-border);
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
            display: flex;
            flex-direction: column;
            opacity: 0;
            transform: translateY(30px);
            animation: fadeIn 0.6s forwards;
        }

        .card:hover {
            transform: translateY(-12px);
            border-color: rgba(0, 234, 255, 0.4);
            box-shadow: 0 15px 40px rgba(0, 234, 255, 0.15);
        }

        /* Image Zoom Effect */
        .card-img-wrapper {
            width: 100%;
            height: 220px;
            overflow: hidden;
            position: relative;
        }

        .card-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s ease;
        }

        .card:hover .card-img {
            transform: scale(1.1);
        }

        .card-body {
            padding: 25px;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }

        .card-header-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }

        .card-title {
            margin: 0;
            font-size: 1.4rem;
            font-weight: 600;
            line-height: 1.3;
        }

        .status-badge {
            padding: 5px 14px;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

    .booked, .confirmed, .Booked {
            background: rgba(0, 255, 136, 0.15);
            color: var(--success);
            border: 1px solid rgba(0, 255, 136, 0.3);
        }

    .pending {
        background: rgba(255, 193, 7, 0.15);
        color: #ffc107;
        border: 1px solid rgba(255, 193, 7, 0.3);
    }

    .completed {
        background: rgba(0, 234, 255, 0.15);
        color: var(--primary);
        border: 1px solid rgba(0, 234, 255, 0.3);
    }

        .cancelled {
            background: rgba(255, 75, 75, 0.15);
            color: var(--danger);
            border: 1px solid rgba(255, 75, 75, 0.3);
        }

        .info-row {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #000000;
            margin-bottom: 8px;
            font-size: 0.95rem;
        }

        .info-row span {
            font-size: 1.1rem;
        }

        .price-text {
            color: #000;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .date-text {
            font-size: 0.8rem;
            color: #9ca3af;
            margin-top: auto;
            padding-top: 15px;
        }

        /* Modern Buttons Layout */
        .action-buttons {
            margin-top: 20px;
            display: flex;
            gap: 12px;
        }

        .action-buttons form {
            flex: 1;
            display: flex;
        }

        .btn {
            flex: 1;
            padding: 12px 15px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            font-size: 0.95rem;
            font-weight: 500;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-view {
            background: var(--primary);
            color: #000;
        }

        .btn-view:hover {
            background: var(--primary-hover);
            transform: translateY(-2px);
        }

        .btn-cancel {
            background: transparent;
            border: 1.5px solid var(--danger);
            color: var(--danger);
            width: 100%;
        }

        .btn-cancel:hover {
            background: var(--danger);
            color: #fff;
            transform: translateY(-2px);
        }

        .btn-remove {
            background: transparent;
            border: 1.5px solid #6b7280;
            color: #9ca3af;
            width: 100%;
        }

        .btn-remove:hover {
            background: #4b5563;
            color: #fff;
            border-color: #4b5563;
            transform: translateY(-2px);
        }

        /* Tabs Styling */
        .tabs-container {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-bottom: 40px;
        }
        .tab-btn {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            color: white;
            padding: 12px 30px;
            border-radius: 30px;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
        }
        .tab-btn.active {
            background: var(--primary);
            color: #000;
            font-weight: 600;
            box-shadow: 0 5px 15px rgba(0, 234, 255, 0.3);
        }
        .tab-content { display: none; }
        .tab-content.active { display: block; animation: fadeIn 0.5s forwards; }

        .btn-ticket { background: #8b5cf6; color: white; border: none; }
        .btn-ticket:hover { background: #7c3aed; transform: translateY(-2px); }

        /* Sleek Toast message */
        #toast {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: rgba(0, 234, 255, 0.9);
            backdrop-filter: blur(10px);
            color: #000;
            padding: 16px 24px;
            border-radius: 12px;
            font-weight: 500;
            box-shadow: 0 10px 25px rgba(0, 234, 255, 0.3);
            z-index: 1000;
            display: block;
            animation: slideUp 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        @keyframes fadeIn {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideUp {
            from {
                transform: translateY(150%);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        @keyframes fadeInDown {
            0% {
                opacity: 0;
                transform: translateY(-20px);
            }

            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Staggered animation delays for cards */
        .card:nth-child(1) {
            animation-delay: 0.1s;
        }

        .card:nth-child(2) {
            animation-delay: 0.2s;
        }

        .card:nth-child(3) {
            animation-delay: 0.3s;
        }

        .card:nth-child(4) {
            animation-delay: 0.4s;
        }
    </style>
</head>

<body>

    <?php include('includes/header.php'); ?>

    <?php if (isset($_SESSION['toast'])): ?>
        <div id="toast"><?php echo $_SESSION['toast'];
                        unset($_SESSION['toast']); ?></div>
        <script>
            setTimeout(() => {
                let toast = document.getElementById('toast');
                toast.style.transform = 'translateY(150%)';
                toast.style.opacity = '0';
                toast.style.transition = 'all 0.4s ease';
                setTimeout(() => toast.style.display = 'none', 400);
            }, 3000);
        </script>
    <?php endif; ?>

    <div class="container">
        <h1 class="page-title">My Trip Bookings</h1>

        <!-- Tabs -->
        <div class="tabs-container">
            <button class="tab-btn active" onclick="switchTab('upcoming', this)">Upcoming Trips (<?php echo count($upcoming_trips); ?>)</button>
            <button class="tab-btn" onclick="switchTab('past', this)">Past Trips (<?php echo count($past_trips); ?>)</button>
        </div>

        <!-- UPCOMING TRIPS TAB -->
        <div id="upcoming" class="tab-content active">
            <div class="grid">
            <?php if(count($upcoming_trips) > 0): foreach ($upcoming_trips as $row): ?>
                <div class="card">
                    <div class="card-img-wrapper">
                        <img src="<?php echo fix_image_path($row['image']); ?>" class="card-img" alt="<?php echo $row['title']; ?>">
                    </div>

                    <div class="card-body">
                        <div class="card-header-row">
                            <h3 class="card-title"><?php echo $row['title']; ?></h3>
                            <span class="status-badge <?php echo $row['status']; ?>">
                                <?php 
                                    if ($row['status'] == 'confirmed') {
                                        echo 'Booked';
                                    } else {
                                        echo ucfirst($row['status']);
                                    }
                                ?>
                            </span>
                        </div>

                        <div class="info-row">
                            <span>📍</span> <?php echo $row['location']; ?>
                        </div>
                        
                        <?php if(!empty($row['travel_date'])): ?>
                        <div class="info-row" style="color: var(--primary);">
                            <span>📅</span> Travel Date: <?php echo date('d M Y', strtotime($row['travel_date'])); ?>
                        </div>
                        <div class="info-row" style="color: #ddd; font-size: 0.85rem;">
                            <span>👥</span> <?php echo $row['adults']; ?> Adults <?php echo ($row['children']>0) ? ", ".$row['children']." Children" : ""; ?>
                        </div>
                        <?php endif; ?>

                        <div class="info-row price-text">
                            <span>💰</span> ₹<?php echo number_format($row['total_price'] > 0 ? $row['total_price'] : $row['price']); ?> 
                            <span style="font-size: 0.7rem; font-weight:700; text-transform:uppercase; margin-left:10px; padding:2px 8px; border-radius:12px; <?php echo ($row['payment_status']=='Paid') ? 'background:rgba(0,255,136,0.2); color:#00ff88;' : 'background:rgba(255,193,7,0.2); color:#ffc107;'; ?>"><?php echo htmlspecialchars($row['payment_status'] ?? 'Pending'); ?></span>
                        </div>

                        <div class="date-text">Booked on: <?php echo date('d M Y', strtotime($row['created_at'])); ?></div>

                        <div class="action-buttons">
                            <?php if ($row['status'] != 'cancelled'): ?>
                                <a href="package-details.php?id=<?php echo $row['package_id']; ?>" class="btn btn-view" title="View Package"><i class="fa fa-eye"></i></a>
                            <?php endif; ?>

                            <?php if ($row['status'] == 'confirmed' || $row['status'] == 'booked' || $row['status'] == 'completed'): ?>
                                <a href="ticket.php?id=<?php echo $row['id']; ?>" target="_blank" class="btn btn-ticket" style="text-decoration:none; flex: 1;" title="Download Ticket/Invoice"><i class="fa fa-ticket-alt"></i> Ticket</a>
                                <?php if ($row['status'] != 'completed'): ?>
                                    <form method="post" onsubmit="return confirm('Are you sure you want to cancel this booking? The seat will be released.');" style="flex: 0.5;">
                                        <input type="hidden" name="booking_id" value="<?php echo $row['id']; ?>">
                                        <button type="submit" name="cancel" class="btn btn-cancel" title="Cancel Booking"><i class="fa fa-times"></i></button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" onsubmit="return confirm('Remove this past trip from your history?');" style="flex: 0.5;">
                                        <input type="hidden" name="booking_id" value="<?php echo $row['id']; ?>">
                                        <button type="submit" name="remove" class="btn btn-remove" title="Remove Record"><i class="fa fa-trash"></i></button>
                                    </form>
                                <?php endif; ?>
                            <?php elseif ($row['status'] == 'pending'): ?>
                                <div style="flex: 2; display: flex; align-items: center; justify-content: center; background: rgba(255, 193, 7, 0.15); color: #ffc107; border-radius: 12px; font-size: 13px; font-weight: 600; border: 1px dashed rgba(255, 193, 7, 0.4);">
                                    ⏳ Pending Booking
                                </div>
                                <form method="post" onsubmit="return confirm('Are you sure you want to cancel this pending request?');" style="flex: 0.5;">
                                    <input type="hidden" name="booking_id" value="<?php echo $row['id']; ?>">
                                    <button type="submit" name="cancel" class="btn btn-cancel" title="Cancel Request"><i class="fa fa-times"></i></button>
                                </form>
                            <?php elseif($row['status'] == 'cancelled'): ?>
                                <form method="post" style="flex:1;">
                                    <input type="hidden" name="booking_id" value="<?php echo $row['id']; ?>">
                                    <button type="submit" name="remove" class="btn btn-remove">Remove from List</button>
                                </form>
                                <a href="package-details.php?id=<?php echo $row['package_id']; ?>" class="btn btn-view" style="flex:1;" title="Book Again">Book Again</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; else: ?>
                <div style="grid-column: 1/-1; text-align:center; padding: 40px; color:#aaa; font-weight: 500; background: rgba(255,255,255,0.05); border-radius: 20px; border: 1px dashed rgba(255,255,255,0.1);">No upcoming trips found. Start exploring!</div>
            <?php endif; ?>
            </div>
        </div>

        <!-- PAST TRIPS TAB -->
        <div id="past" class="tab-content">
            <div class="grid">
            <?php if(count($past_trips) > 0): foreach ($past_trips as $row): ?>
                <div class="card" style="opacity: 0.75;">
                    <div class="card-img-wrapper">
                        <img src="<?php echo fix_image_path($row['image']); ?>" class="card-img" alt="<?php echo $row['title']; ?>">
                    </div>
                    <div class="card-body">
                        <div class="card-header-row">
                            <h3 class="card-title"><?php echo $row['title']; ?></h3>
                            <span class="status-badge <?php echo $row['status']; ?>">
                                <?php 
                                    if ($row['status'] == 'confirmed') {
                                        echo 'Booked';
                                    } else {
                                        echo ucfirst($row['status']);
                                    }
                                ?>
                            </span>
                        </div>
                        <div class="info-row"><span>📍</span> <?php echo $row['location']; ?></div>
                        <?php if(!empty($row['travel_date'])): ?>
                        <div class="info-row"><span>📅</span> Travel Date: <?php echo date('d M Y', strtotime($row['travel_date'])); ?></div>
                        <?php endif; ?>
                        <div class="date-text">Booked on: <?php echo date('d M Y', strtotime($row['created_at'])); ?></div>
                        <div class="action-buttons">
                            <?php if ($row['status'] != 'cancelled'): ?>
                                <a href="package-details.php?id=<?php echo $row['package_id']; ?>" class="btn btn-view" title="View Package"><i class="fa fa-eye"></i></a>
                            <?php endif; ?>

                            <?php if ($row['status'] == 'confirmed' || $row['status'] == 'booked' || $row['status'] == 'completed'): ?>
                                <a href="ticket.php?id=<?php echo $row['id']; ?>" target="_blank" class="btn btn-ticket" style="text-decoration:none; flex: 1;" title="Download Ticket/Invoice"><i class="fa fa-ticket-alt"></i> Ticket</a>
                                <?php if ($row['status'] != 'completed'): ?>
                                    <form method="post" onsubmit="return confirm('Are you sure you want to cancel this booking? The seat will be released.');" style="flex: 0.5;">
                                        <input type="hidden" name="booking_id" value="<?php echo $row['id']; ?>">
                                        <button type="submit" name="cancel" class="btn btn-cancel" title="Cancel Booking"><i class="fa fa-times"></i></button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" onsubmit="return confirm('Remove this past trip from your history?');" style="flex: 0.5;">
                                        <input type="hidden" name="booking_id" value="<?php echo $row['id']; ?>">
                                        <button type="submit" name="remove" class="btn btn-remove" title="Remove Record"><i class="fa fa-trash"></i></button>
                                    </form>
                                <?php endif; ?>
                            <?php elseif($row['status'] == 'cancelled'): ?>
                                <form method="post" style="flex:1;">
                                    <input type="hidden" name="booking_id" value="<?php echo $row['id']; ?>">
                                    <button type="submit" name="remove" class="btn btn-remove">Remove from List</button>
                                </form>
                                <a href="package-details.php?id=<?php echo $row['package_id']; ?>" class="btn btn-view" style="flex:1;" title="Book Again">Book Again</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; else: ?>
                <div style="grid-column: 1/-1; text-align:center; padding: 40px; color:#aaa; font-weight: 500; background: rgba(255,255,255,0.05); border-radius: 20px; border: 1px dashed rgba(255,255,255,0.1);">You don't have any past trips yet.</div>
            <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
    function switchTab(tabId, btn) {
        document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.tab-btn').forEach(t => t.classList.remove('active'));
        document.getElementById(tabId).classList.add('active');
        btn.classList.add('active');
    }
    </script>

    <?php include('includes/footer.php'); ?>

</body>

</html>