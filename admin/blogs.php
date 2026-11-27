<?php
session_start();
include("../db.php");

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Auto Create Table for Blogs
$conn->query("CREATE TABLE IF NOT EXISTS blogs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    image VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$upload_dir = "../uploads/blogs/";
if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

// --- ACTION: DELETE ---
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $img_q = $conn->query("SELECT image FROM blogs WHERE id=$id");
    if ($row = $img_q->fetch_assoc()) {
        if (!empty($row['image']) && file_exists("../" . $row['image'])) unlink("../" . $row['image']);
    }
    $conn->query("DELETE FROM blogs WHERE id=$id");
    header("Location: blogs.php?msg=deleted");
    exit();
}

// --- ACTION: SAVE (ADD/EDIT) ---
if (isset($_POST['save_blog'])) {
    $title = $conn->real_escape_string($_POST['title']);
    $content = $conn->real_escape_string($_POST['content']);
    $b_id = intval($_POST['blog_id']);
    
    $img_path = $_POST['existing_image'] ?? '';
    if (!empty($_FILES['image']['name'])) {
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $new_name = "blog_" . time() . "." . $ext;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $new_name)) {
            if (!empty($img_path) && file_exists("../" . $img_path)) @unlink("../" . $img_path);
            $img_path = "uploads/blogs/" . $new_name;
        }
    }

    if ($b_id > 0) {
        $conn->query("UPDATE blogs SET title='$title', content='$content', image='$img_path' WHERE id=$b_id");
        header("Location: blogs.php?msg=updated");
    } else {
        $conn->query("INSERT INTO blogs (title, content, image) VALUES ('$title', '$content', '$img_path')");
        header("Location: blogs.php?msg=added");
    }
    exit();
}

// --- FETCH FOR EDIT ---
$edit_data = null;
if (isset($_GET['edit'])) {
    $e_id = intval($_GET['edit']);
    $edit_data = $conn->query("SELECT * FROM blogs WHERE id=$e_id")->fetch_assoc();
}

// --- FETCH ALL ---
$blogs = $conn->query("SELECT * FROM blogs ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Travel Blog | Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafc; color: #334155; }
        .glass-card { background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 1); border-radius: 24px; box-shadow: 0 10px 30px -10px rgba(0, 0, 0, 0.05); }
        .input-field { background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 12px; padding: 12px; width: 100%; outline: none; transition: 0.2s; font-size: 14px; font-weight: 500;}
        .input-field:focus { border-color: #6366f1; background: #fff; box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.05); }
        .label-text { font-size: 11px; font-weight: 800; text-transform: uppercase; color: #94a3b8; margin-bottom: 6px; display: block; }
    </style>
</head>
<body class="flex h-screen overflow-hidden">

    <?php include("sidebar.php"); ?>

    <main class="flex-1 overflow-y-auto p-6 md:p-10">
        
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6 mb-10">
            <div>
                <h1 class="text-3xl font-black text-slate-900 tracking-tight">Travel <span class="text-indigo-600">Blog</span></h1>
                <p class="text-slate-400 font-bold text-xs uppercase tracking-[0.2em] mt-1">Write Guides & Tips</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Form Section -->
            <div class="lg:col-span-1">
                <div class="glass-card p-6 border-t-4 border-t-indigo-500">
                    <h3 class="font-black text-lg mb-6"><?php echo $edit_data ? 'Update Post' : 'Write New Post'; ?></h3>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="blog_id" value="<?php echo $edit_data['id'] ?? 0; ?>">
                        <input type="hidden" name="existing_image" value="<?php echo $edit_data['image'] ?? ''; ?>">
                        
                        <div class="mb-4">
                            <label class="label-text">Post Title</label>
                            <input type="text" name="title" value="<?php echo htmlspecialchars($edit_data['title'] ?? ''); ?>" required placeholder="e.g., Top 10 Places in Bali" class="input-field font-bold">
                        </div>

                        <div class="mb-4">
                            <label class="label-text">Featured Image</label>
                            <?php if (!empty($edit_data['image'])): ?>
                                <img src="../<?php echo $edit_data['image']; ?>" class="w-full h-32 object-cover rounded-xl mb-3 border">
                            <?php endif; ?>
                            <input type="file" name="image" class="input-field text-xs" accept="image/*" <?php echo !$edit_data ? 'required' : ''; ?>>
                        </div>

                        <div class="mb-6">
                            <label class="label-text">Content</label>
                            <textarea name="content" rows="8" required class="input-field" placeholder="Write your travel story here..."><?php echo htmlspecialchars($edit_data['content'] ?? ''); ?></textarea>
                        </div>

                        <button type="submit" name="save_blog" class="w-full bg-indigo-600 text-white font-black py-3 rounded-xl hover:bg-indigo-700 transition shadow-lg shadow-indigo-200">
                            <?php echo $edit_data ? 'Update Post' : 'Publish Post'; ?>
                        </button>
                        
                        <?php if ($edit_data): ?>
                            <a href="blogs.php" class="block text-center mt-3 text-xs font-bold text-slate-400 hover:text-slate-600">Cancel Edit</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- Table Section -->
            <div class="lg:col-span-2">
                <div class="glass-card overflow-hidden">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-slate-50/50">
                            <tr class="text-[10px] font-black text-slate-400 uppercase tracking-widest border-b border-slate-100">
                                <th class="p-5">Thumbnail</th>
                                <th class="p-5">Post Details</th>
                                <th class="p-5 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <?php while ($row = $blogs->fetch_assoc()): ?>
                            <tr class="hover:bg-slate-50/50 transition-colors group">
                                <td class="p-5 w-24">
                                    <img src="../<?php echo $row['image']; ?>" class="w-16 h-16 rounded-xl object-cover border shadow-sm group-hover:scale-105 transition">
                                </td>
                                <td class="p-5">
                                    <div class="font-black text-slate-800 text-sm"><?php echo htmlspecialchars($row['title']); ?></div>
                                    <div class="text-[10px] font-bold text-slate-400 mt-1"><i class="fa-regular fa-calendar"></i> <?php echo date('d M Y, h:i A', strtotime($row['created_at'])); ?></div>
                                </td>
                                <td class="p-5 text-center">
                                    <div class="flex justify-center items-center gap-2">
                                        <a href="blogs.php?edit=<?php echo $row['id']; ?>" class="w-8 h-8 flex items-center justify-center bg-blue-50 text-blue-500 rounded-lg hover:bg-blue-500 hover:text-white transition"><i class="fa-solid fa-pen"></i></a>
                                        <a href="blogs.php?delete=<?php echo $row['id']; ?>" onclick="return confirm('Delete this blog post?')" class="w-8 h-8 flex items-center justify-center bg-rose-50 text-rose-500 rounded-lg hover:bg-rose-500 hover:text-white transition"><i class="fa-solid fa-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</body>
</html>