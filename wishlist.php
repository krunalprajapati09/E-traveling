<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include("db.php");

$user = $_SESSION['user_id'];

// ================= REMOVE FROM WISHLIST =================
if (isset($_POST['remove']) && isset($_POST['wishlist_id'])) {
    $wishlist_id = intval($_POST['wishlist_id']);
    $conn->query("DELETE FROM wishlist WHERE id=$wishlist_id AND user_id=$user");
    $_SESSION['toast'] = "Removed from wishlist!";
    header("Location: wishlist.php");
    exit();
}

// ================= FETCH WISHLIST =================
$query = $conn->query("
SELECT w.id as wishlist_id, p.id as package_id, p.title, p.image, p.price, p.location, p.destination, p.seats
FROM wishlist w
JOIN packages p ON w.package_id = p.id
WHERE w.user_id = $user
ORDER BY w.created_at DESC
");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>💖 My Wishlist</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        /* Base Styles - Removed universal reset to protect your navbar */
        body {
            background: linear-gradient(to right bottom, rgba(15, 32, 39, 0.85), rgba(32, 58, 67, 0.85), rgba(44, 83, 100, 0.85)), url('img/hero-bg.jpg') no-repeat center center scroll;
            background-size: cover;
            font-family: 'Poppins', sans-serif;
            color: #ffffff;
            min-height: 100vh;
        }

        .wishlist-wrapper {
            max-width: 1100px;
            margin: 50px auto;
            /* Reduced margin to keep navbar at top */
            padding: 20px;
        }

        .page-title {
            text-align: center;
            margin-bottom: 40px;
            font-size: 38px;
            font-weight: 700;
            background: linear-gradient(90deg, #00eaff, #00ff88, #006eff, #00ff55, #00aeff, #00ff88, #00d9ff, #00ff88);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            animation: fadeInDown 0.8s ease-out;
        }

        /* Modern Grid Layout for Cards */
        .card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 30px;
        }

        /* Vertical Glass Card */
        .package-card {
            background: rgba(255, 255, 255, 0.06);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 18px;
            overflow: hidden;
            /* Ensures image stays inside border-radius */
            display: flex;
            flex-direction: column;
            transition: all 0.4s ease;

            /* Animation initial state */
            opacity: 0;
            transform: translateY(30px);
            animation: fadeInUp 0.6s ease-out forwards;
        }

        .package-card:hover {
            transform: translateY(-10px);
            background: rgba(255, 255, 255, 0.1);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5), 0 0 15px rgba(0, 234, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        /* Card Image at Top */
        .card-img-container {
            width: 100%;
            height: 200px;
            overflow: hidden;
        }

        .card-img-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .package-card:hover .card-img-container img {
            transform: scale(1.1);
        }

        /* Card Body */
        .card-body {
            padding: 20px;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }

        .card-body h3 {
            margin: 0 0 15px 0;
            font-size: 22px;
            font-weight: 600;
            color: #fff;
        }

        .card-details {
            margin-bottom: 20px;
        }

        .card-details p {
            margin: 8px 0;
            color: #b3c5d1;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-details p span {
            font-weight: 500;
            color: #fff;
        }

        /* Buttons at the bottom */
        .card-actions {
            margin-top: auto;
            /* Pushes buttons to the very bottom */
            display: flex;
            gap: 10px;
        }

        .btn1 {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            text-align: center;
            transition: all 0.3s ease;
            text-transform: uppercase;
        }

        .view-btn {
            background: rgba(0, 234, 255, 0.15);
            color: #ffffff;
            border: 1px solid rgba(0, 234, 255, 0.5);
        }

        .view-btn:hover {
            background: linear-gradient(135deg, #00eaff 0%, #0088ff 100%);
            color: #000;
        }

        .book-btn {
            background: linear-gradient(135deg, #00ff88 0%, #00b35f 100%);
            color: #000;
            flex: 2; /* Make this button wider */
        }

        .book-btn:hover {
            box-shadow: 0 4px 15px rgba(0, 255, 136, 0.4);
            transform: translateY(-2px);
        }

        .remove-btn {
            background: rgba(255, 65, 108, 0.15);
            color: #ff416c;
            border: 1px solid rgba(255, 65, 108, 0.5);
        }

        .remove-btn:hover {
            background: linear-gradient(135deg, #ff416c 0%, #ff4b2b 100%);
            color: #fff;
            box-shadow: 0 4px 15px rgba(255, 65, 108, 0.4);
            border-color: transparent;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            border: 2px dashed rgba(255, 255, 255, 0.2);
            animation: fadeIn 1s ease-out;
        }

        .empty-state p {
            font-size: 18px;
            color: #a0b3c1;
            margin-top: 15px;
        }

        /* Animations */
        @keyframes fadeInUp {
            0% {
                opacity: 0;
                transform: translateY(40px);
            }

            100% {
                opacity: 1;
                transform: translateY(0);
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

        @keyframes fadeIn {
            0% {
                opacity: 0;
            }

            100% {
                opacity: 1;
            }
        }

        #toast {
            position: fixed; bottom: 30px; right: 30px;
            background: rgba(255, 65, 108, 0.9); backdrop-filter: blur(10px);
            color: #fff; padding: 16px 24px; border-radius: 12px;
            font-weight: 500; box-shadow: 0 10px 25px rgba(255, 65, 108, 0.3);
            z-index: 1000; animation: slideUp 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        @keyframes slideUp {
            from { transform: translateY(150%); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
    </style>
</head>

<body>

    <?php include('includes/header.php'); ?>

    <?php if (isset($_SESSION['toast'])): ?>
        <div id="toast"><?php echo $_SESSION['toast']; unset($_SESSION['toast']); ?></div>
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

    <div class="wishlist-wrapper">
        <h1 class="page-title">My Wishlist</h1>

        <?php if ($query->num_rows == 0) { ?>
            <div class="empty-state">
                <h2 style="font-size: 45px; margin-bottom: 10px;">📭</h2>
                <p>Your wishlist is currently empty.<br>Explore our packages and add your dream destinations!</p>
            </div>
        <?php } else { ?>

            <div class="card-grid">
                <?php
                $delay = 0;
                while ($row = $query->fetch_assoc()) {
                    $delay += 0.15;
                ?>
                    <div class="package-card" style="animation-delay: <?php echo $delay; ?>s;">
                        <div class="card-img-container">
                            <img src="<?php echo fix_image_path($row['image']); ?>" alt="<?php echo htmlspecialchars($row['title']); ?>">
                        </div>

                        <div class="card-body">
                            <h3><?php echo $row['title']; ?></h3>

                            <div class="card-details">
                                <p>📍 <span>Location:</span> <?php echo $row['location']; ?></p>
                                <p>✈ <span>Destination:</span> <?php echo $row['destination']; ?></p>
                                <p>💰 <span>Price:</span> ₹<?php echo number_format($row['price'], 2); ?></p>
                                <p>🪑 <span>Seats:</span> <?php echo $row['seats']; ?></p>
                            </div>

                            <div class="card-actions">
                                <a href="package-details.php?id=<?php echo $row['package_id']; ?>" class="btn1 view-btn" title="View Details"><i class="fa fa-eye"></i></a>
                                <a href="package-details.php?id=<?php echo $row['package_id']; ?>#bookingForm" class="btn1 book-btn">⚡ Book Now</a>
                                <form method="post" style="margin:0; flex:1; display:flex;">
                                    <input type="hidden" name="wishlist_id" value="<?php echo $row['wishlist_id']; ?>">
                                    <button type="submit" name="remove" class="btn1 remove-btn" style="width:100%;" title="Remove"><i class="fa fa-trash"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>

        <?php } ?>

    </div>

    <?php include('includes/footer.php'); ?>
</body>

</html>