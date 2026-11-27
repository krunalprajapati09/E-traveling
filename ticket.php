<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include("db.php");

$booking_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = $_SESSION['user_id'];

// Fetch Booking, Package, and User Details
$sql = "SELECT b.*, p.title as package_title, p.destination, p.price as base_price, 
        u.fullname, u.email, u.phone 
        FROM bookings b 
        JOIN packages p ON b.package_id = p.id 
        JOIN registration u ON b.user_id = u.id 
        WHERE b.id = '$booking_id' AND b.user_id = '$user_id' AND b.status IN ('booked', 'confirmed', 'completed')";

$res = $conn->query($sql);

if (!$res || $res->num_rows == 0) {
    die("<div style='text-align:center; padding: 50px; font-family:sans-serif;'><h2>Ticket Not Found or Cancelled!</h2><a href='my-bookings.php'>Go Back</a></div>");
}

$ticket = $res->fetch_assoc();

// Pricing Calculations
$base_price = floatval($ticket['base_price']);
$adults = intval($ticket['adults']);
$children = intval($ticket['children']);
$subtotal = ($adults * $base_price) + ($children * ($base_price / 2));
$discount = floatval($ticket['discount_amount']);
$total = floatval($ticket['total_price']) > 0 ? floatval($ticket['total_price']) : ($subtotal - $discount);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Ticket #<?php echo $ticket['id']; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.85), rgba(30, 41, 59, 0.85)), url('img/hero-bg.jpg') no-repeat center center scroll;
            background-size: cover;
            color: #f8fafc;
            padding: 40px 20px;
            margin: 0;
        }
        .ticket-wrapper {
            max-width: 800px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(25px);
            -webkit-backdrop-filter: blur(25px);
            border-radius: 24px;
            box-shadow: 0 30px 60px rgba(0,0,0,0.4), 0 0 20px rgba(0, 234, 255, 0.1);
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.15);
            opacity: 0;
            transform: translateY(40px);
            animation: fadeInUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        @keyframes fadeInUp { to { opacity: 1; transform: translateY(0); } }

        .header {
            background: rgba(0, 0, 0, 0.3);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            padding: 30px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h1 { margin: 0; font-size: 28px; font-weight: 800; letter-spacing: -0.5px; }
        .header h1 span { color: #00eaff; }
        .ticket-id { text-align: right; }
        .ticket-id p { margin: 0; color: #cbd5e1; font-size: 12px; text-transform: uppercase; letter-spacing: 2px; }
        .ticket-id h2 { margin: 5px 0 0 0; font-size: 20px; color: #fff; }
        
        .content { padding: 40px; }
        
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }
        .info-box h4 { margin: 0 0 10px 0; font-size: 11px; text-transform: uppercase; color: #00eaff; letter-spacing: 1px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 5px;}
        .info-box p { margin: 4px 0; font-size: 14px; font-weight: 600; color: #fff; }
        .info-box span { color: #94a3b8; font-weight: 400; display: inline-block; width: 100px; }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        th { background: rgba(255,255,255,0.05); text-align: left; padding: 15px; font-size: 12px; text-transform: uppercase; color: #cbd5e1; letter-spacing: 1px; border-radius: 8px;}
        td { padding: 15px; border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 15px; font-weight: 600; color: #fff; }
        .text-right { text-align: right; }
        
        .totals {
            width: 300px;
            margin-left: auto;
        }
        .totals-row { display: flex; justify-content: space-between; padding: 10px 0; font-size: 14px; color: #cbd5e1; font-weight: 600; }
        .totals-row.discount { color: #10b981; }
        .totals-row.grand-total { border-top: 2px solid rgba(255,255,255,0.1); padding-top: 15px; margin-top: 5px; font-size: 20px; color: #00eaff; font-weight: 800; }

        .footer {
            background: rgba(0, 0, 0, 0.2);
            padding: 20px 40px;
            text-align: center;
            font-size: 12px;
            color: #94a3b8;
            border-top: 1px dashed rgba(255,255,255,0.2);
        }

        .status-badge {
            display: inline-block; padding: 5px 12px; border-radius: 20px; font-size: 11px; text-transform: uppercase; font-weight: 800; letter-spacing: 1px; margin-top: 5px;
        }
        .status-paid { background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid #10b981;}
        .status-pending { background: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid #f59e0b;}

        .action-btns { text-align: center; margin-top: 30px; }
        .btn { padding: 12px 30px; background: linear-gradient(135deg, #00eaff, #0088ff); color: #000; border: none; border-radius: 12px; font-weight: 800; cursor: pointer; text-decoration: none; display: inline-block; transition: 0.3s; box-shadow: 0 10px 20px rgba(0, 234, 255, 0.2);}
        .btn:hover { transform: translateY(-3px); box-shadow: 0 15px 25px rgba(0, 234, 255, 0.4);}

        @media print {
            body { background: #fff !important; color: #000 !important; padding: 0; }
            .ticket-wrapper { box-shadow: none !important; border: 2px solid #ccc !important; filter: none !important; background: #fff !important; width: 100%; max-width: 100%; }
            .header { background: #f1f5f9 !important; border-bottom: 2px solid #000 !important; }
            .header h1, .info-box p, td, .totals-row.grand-total { color: #000 !important; }
            .header h1 span { color: #4f46e5 !important; }
            .info-box h4 { color: #4f46e5 !important; border-bottom: 1px solid #ccc !important;}
            .ticket-id p, .ticket-id h2 { color: #000 !important; }
            th { background: #eee !important; color: #000 !important; }
            .totals-row.grand-total { border-top: 2px solid #ccc !important; }
            .footer { background: #fff !important; border-top: 1px dashed #000 !important; color: #000 !important; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

    <div class="action-btns no-print" style="margin-bottom: 20px; margin-top:0;">
        <button onclick="window.print()" class="btn">🖨️ Print Ticket / Save PDF</button>
        <a href="my-bookings.php" style="color:#00eaff; margin-left: 20px; text-decoration:none; font-weight:600;">← Back to Bookings</a>
    </div>

    <div class="ticket-wrapper">
        <div class="header">
            <h1>Travel<span>Core</span></h1>
            <div class="ticket-id">
                <p>Booking Reference</p>
                <h2>#TC-<?php echo date('Y', strtotime($ticket['created_at'])); ?>-<?php echo str_pad($ticket['id'], 5, '0', STR_PAD_LEFT); ?></h2>
            </div>
        </div>

        <div class="content">
            <div class="info-grid">
                <div class="info-box">
                    <h4>Customer Details</h4>
                    <p><span>Name:</span> <?php echo htmlspecialchars($ticket['fullname']); ?></p>
                    <p><span>Email:</span> <?php echo htmlspecialchars($ticket['email']); ?></p>
                    <p><span>Phone:</span> <?php echo htmlspecialchars($ticket['phone']); ?></p>
                </div>
                <div class="info-box">
                    <h4>Trip Details</h4>
                    <p><span>Destination:</span> <?php echo htmlspecialchars($ticket['destination']); ?></p>
                    <p><span>Travel Date:</span> <?php echo !empty($ticket['travel_date']) ? date('d F Y', strtotime($ticket['travel_date'])) : 'Not Selected'; ?></p>
                    <p><span>Booked On:</span> <?php echo date('d M Y, h:i A', strtotime($ticket['created_at'])); ?></p>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Package Info</th>
                        <th class="text-right">Guests</th>
                        <th class="text-right">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><?php echo htmlspecialchars($ticket['package_title']); ?></td>
                        <td class="text-right"><?php echo $adults; ?> Adults <?php echo ($children > 0) ? ", $children Child" : ""; ?></td>
                        <td class="text-right">₹<?php echo number_format($subtotal); ?></td>
                    </tr>
                </tbody>
            </table>

            <div class="totals">
                <div class="totals-row"><span>Subtotal:</span> <span>₹<?php echo number_format($subtotal); ?></span></div>
                <?php if($discount > 0): ?>
                    <div class="totals-row discount"><span>Promo (<?php echo htmlspecialchars($ticket['coupon_code']); ?>):</span> <span>-₹<?php echo number_format($discount); ?></span></div>
                <?php endif; ?>
                <div class="totals-row grand-total"><span>Total Amount:</span> <span>₹<?php echo number_format($total); ?></span></div>
                
                <div style="text-align: right; margin-top: 15px;">
                    <div style="font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 800; letter-spacing: 1px;">Payment Status (<?php echo htmlspecialchars($ticket['payment_method']); ?>)</div>
                    <span class="status-badge <?php echo ($ticket['payment_status'] == 'Paid') ? 'status-paid' : 'status-pending'; ?>"><?php echo ($ticket['payment_status'] == 'Paid') ? 'Payment Confirmed' : 'Payment Not Confirmed'; ?></span>
                </div>
            </div>
        </div>

        <div class="footer">
            <p>Thank you for choosing TravelCore for your journey. Have a safe and wonderful trip!</p>
            <p style="margin-top: 5px; color:#94a3b8;">For queries, contact support@travelcore.com</p>
        </div>
    </div>

</body>
</html>