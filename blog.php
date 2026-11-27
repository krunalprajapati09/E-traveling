<?php
session_start();
include("db.php");

// Ensure table exists just in case
$conn->query("CREATE TABLE IF NOT EXISTS blogs (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(255), content TEXT, image VARCHAR(255), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");

$blogs = $conn->query("SELECT * FROM blogs ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Travel Blog | Explore the World</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), url('img/hero-bg.jpg') no-repeat center center scroll;
            background-size: cover;
            font-family: 'Poppins', sans-serif;
            color: white;
            margin: 0;
        }
        .container {
            max-width: 1200px;
            margin: 60px auto;
            padding: 0 20px;
        }
        .page-title { text-align: center; font-size: 40px; font-weight: 700; margin-bottom: 10px; color: #fff; }
        .page-subtitle { text-align: center; font-size: 16px; color: #00eaff; margin-bottom: 50px; text-transform: uppercase; letter-spacing: 2px; font-weight: 600;}
        
        .blog-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 40px;
        }
        .blog-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            overflow: hidden;
            transition: 0.4s ease;
            display: flex;
            flex-direction: column;
        }
        .blog-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.5);
            border-color: #00eaff;
        }
        .blog-img {
            width: 100%;
            height: 240px;
            object-fit: cover;
            transition: 0.5s ease;
        }
        .blog-card:hover .blog-img {
            transform: scale(1.05);
        }
        .blog-body {
            padding: 25px;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }
        .blog-date {
            font-size: 12px;
            color: #00ff88;
            font-weight: 600;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .blog-title {
            font-size: 22px;
            font-weight: 700;
            margin: 0 0 15px 0;
            line-height: 1.4;
        }
        .blog-excerpt { font-size: 14px; color: #ccc; margin-bottom: 25px; line-height: 1.6; }
        .btn-read { margin-top: auto; background: linear-gradient(135deg, #00eaff, #0088ff); color: #000; padding: 12px; text-align: center; border-radius: 10px; font-weight: 700; text-decoration: none; transition: 0.3s;}
        .btn-read:hover { box-shadow: 0 5px 15px rgba(0, 234, 255, 0.4); color: #fff;}
    </style>
</head>
<body>

    <?php include('includes/header.php'); ?>

    <div class="container">
        <h1 class="page-title">Travel Journal</h1>
        <p class="page-subtitle">Stories, Tips & Guides for Your Next Adventure</p>

        <div class="blog-grid">
            <?php while ($row = $blogs->fetch_assoc()): ?>
            <div class="blog-card">
                <div style="overflow: hidden;"><img src="<?php echo $row['image']; ?>" class="blog-img"></div>
                <div class="blog-body">
                    <div class="blog-date"><i class="fa-regular fa-calendar"></i> <?php echo date('d M, Y', strtotime($row['created_at'])); ?></div>
                    <h2 class="blog-title"><?php echo htmlspecialchars($row['title']); ?></h2>
                    <p class="blog-excerpt"><?php echo substr(strip_tags($row['content']), 0, 120); ?>...</p>
                    <a href="blog-details.php?id=<?php echo $row['id']; ?>" class="btn-read">Read Full Article</a>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>

</body>
</html>