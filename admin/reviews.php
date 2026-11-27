<?php
session_start();
include("../db.php");

/* ADMIN LOGIN CHECK */
if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit();
}

/* DELETE REVIEW LOGIC */
if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);
    mysqli_query($conn,"DELETE FROM reviews WHERE id='$id'");
    header("Location: reviews.php?msg=deleted");
    exit();
}

/* FETCH TOTAL STATS */
$stats_res = mysqli_query($conn, "SELECT COUNT(*) as total, AVG(rating) as avg_rating FROM reviews");
$stats = mysqli_fetch_assoc($stats_res);

/* REVIEWS DATA QUERY (user_id bhi fetch kiya hai link ke liye) */
$query = "
    SELECT 
        rv.id, 
        rv.user_id,
        rv.rating, 
        rv.comment, 
        rv.created_at, 
        r.fullname, 
        p.title 
    FROM reviews rv
    LEFT JOIN registration r ON rv.user_id = r.id
    LEFT JOIN packages p ON rv.package_id = p.id
    ORDER BY rv.id DESC
";
$res = mysqli_query($conn,$query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Reviews | Admin Dashboard</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        :root {
            --glass: rgba(255, 255, 255, 0.75);
            --glass-border: rgba(255, 255, 255, 0.4);
            --primary: #6366f1;
            --danger: #ef4444;
            --success: #10b981;
            --text: #1e293b;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }

        body {
            background: linear-gradient(135deg, #e0e7ff 0%, #f3f4f6 100%);
            min-height: 100vh;
            display: flex;
            color: var(--text);
        }

        /* --- MAIN CONTENT --- */
        .main {
            flex: 1;
            padding: 40px;
            height: 100vh;
            overflow-y: auto;
        }

        /* --- CARDS & TABLES --- */
        .card-p {
            background: var(--glass);
            backdrop-filter: blur(15px);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.04);
        }

        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; color: #64748b; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; }
        td { padding: 18px 15px; font-size: 14px; border-bottom: 1px solid rgba(0,0,0,0.03); }

        /* User Link Style */
        .user-link {
            color: var(--primary);
            font-weight: 700;
            text-decoration: none;
            transition: 0.2s;
        }
        .user-link:hover { text-decoration: underline; color: #4f46e5; }

        /* Buttons */
        .action-btn {
            padding: 8px 12px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: 0.3s;
        }
        .btn-edit { background: #e0e7ff; color: var(--primary); margin-right: 5px; }
        .btn-edit:hover { background: var(--primary); color: white; }
        .btn-delete { background: #fee2e2; color: var(--danger); }
        .btn-delete:hover { background: var(--danger); color: white; }

        .star-box { color: #fbbf24; }

        /* Stats Section */
        .stat-box {
            background: white;
            padding: 20px;
            border-radius: 20px;
            border: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 15px;
        }
    </style>
</head>
<body>

    <?php include("sidebar.php"); ?>

    <main class="main">
        
        <div class="flex justify-between items-center mb-8">
            <div>
                <h1 class="text-3xl font-black">Manage <span class="text-indigo-600">Reviews</span></h1>
                <p class="text-slate-500 text-sm font-medium">Ratings aur feedback control panel.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <div class="stat-box">
                <div class="w-12 h-12 bg-indigo-100 text-indigo-600 rounded-xl flex items-center justify-center text-xl"><i class="fa-solid fa-comments"></i></div>
                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase">Total Reviews</p>
                    <p class="text-2xl font-black"><?php echo $stats['total']; ?></p>
                </div>
            </div>
            <div class="stat-box">
                <div class="w-12 h-12 bg-amber-100 text-amber-600 rounded-xl flex items-center justify-center text-xl"><i class="fa-solid fa-star"></i></div>
                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase">Avg. Rating</p>
                    <p class="text-2xl font-black"><?php echo number_format($stats['avg_rating'], 1); ?> / 5.0</p>
                </div>
            </div>
        </div>

        <div class="card-p">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User Name</th>
                        <th>Package</th>
                        <th>Rating</th>
                        <th>Comment</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row=mysqli_fetch_assoc($res)){ ?>
                    <tr>
                        <td class="font-bold text-slate-400">#<?php echo $row['id']; ?></td>
                        
                        <td>
                            <a href="edit-user.php?id=<?php echo $row['user_id']; ?>" class="user-link">
                                <i class="fa-solid fa-circle-user mr-1"></i>
                                <?php echo htmlspecialchars($row['fullname']); ?>
                            </a>
                        </td>

                        <td class="font-semibold text-slate-600"><?php echo htmlspecialchars($row['title']); ?></td>

                        <td>
                            <div class="star-box">
                                <?php
                                for($i=1;$i<=5;$i++){
                                    echo ($i <= $row['rating']) ? '<i class="fa-solid fa-star text-xs"></i>' : '<i class="fa-regular fa-star text-xs"></i>';
                                }
                                ?>
                            </div>
                        </td>

                        <td class="text-slate-500 italic text-xs">"<?php echo htmlspecialchars($row['comment']); ?>"</td>

                        <td>
                            <div class="flex">
                                <a href="edit-review.php?id=<?php echo $row['id']; ?>" class="action-btn btn-edit">
                                    <i class="fa-solid fa-pen-to-square"></i> Edit
                                </a>

                                <a href="reviews.php?delete=<?php echo $row['id']; ?>" 
                                   onclick="return confirm('Delete this review?')" 
                                   class="action-btn btn-delete">
                                    <i class="fa-solid fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </main>

</body>
</html>