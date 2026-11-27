<?php
session_start();
include("db.php");

$id = intval($_GET['id'] ?? 0);
$query = $conn->query("SELECT * FROM blogs WHERE id=$id");
if ($query->num_rows == 0) {
    header("Location: blog.php");
    exit();
}
$blog = $query->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($blog['title']); ?> | Travel Blog</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.75), rgba(0, 0, 0, 0.75)), url('img/hero-bg.jpg') no-repeat center center scroll;
            background-size: cover;
            font-family: 'Poppins', sans-serif;
            color: white;
            margin: 0;
        }
        .container {
            max-width: 900px;
            margin: 50px auto;
            padding: 0 20px;
        }
        .blog-header {
            text-align: center;
            margin-bottom: 40px;
        }
        .blog-title { font-size: 42px; font-weight: 700; margin-bottom: 15px; line-height: 1.2; color: #fff;}
        .blog-meta { font-size: 14px; color: #00eaff; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; background: rgba(0, 234, 255, 0.1); padding: 8px 20px; border-radius: 30px; border: 1px solid rgba(0, 234, 255, 0.3);}
        
        .hero-img {
            width: 100%;
            height: 450px;
            object-fit: cover;
            border-radius: 24px;
            margin-bottom: 40px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.6);
            border: 1px solid rgba(255,255,255,0.1);
        }
        
        .blog-content {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 40px;
            border-radius: 24px;
            line-height: 1.8;
            font-size: 17px;
            color: #ddd;
        }
        .blog-content p { margin-bottom: 20px; }
    </style>
</head>
<body>

    <?php include('includes/header.php'); ?>

    <div class="container">
        <div class="blog-header">
            <h1 class="blog-title"><?php echo htmlspecialchars($blog['title']); ?></h1>
            <div class="blog-meta"><i class="fa-solid fa-pen-nib"></i> Admin &nbsp; | &nbsp; <i class="fa-regular fa-calendar"></i> <?php echo date('d M, Y', strtotime($blog['created_at'])); ?></div>
        </div>
        
        <?php if (!empty($blog['image'])): ?><img src="<?php echo $blog['image']; ?>" class="hero-img"><?php endif; ?>
        <div class="blog-content"><?php echo nl2br(htmlspecialchars($blog['content'])); ?></div>
    </div>
</body>
</html>