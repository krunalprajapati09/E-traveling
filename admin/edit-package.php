<?php 
session_start();
include("../db.php");

if(!isset($_GET['id'])) { header("Location: manage-packages.php"); exit; }
$id = mysqli_real_escape_string($conn, $_GET['id']);

// --- 1. SARI TABLES SE DATA FETCH KARNA ---
$res = mysqli_query($conn, "SELECT * FROM packages WHERE id = '$id'");
$row = mysqli_fetch_assoc($res);

// Dynamic data fetch
$gallery_res    = mysqli_query($conn, "SELECT * FROM package_images WHERE package_id = '$id'");
$highlights_res = mysqli_query($conn, "SELECT * FROM package_highlights WHERE package_id = '$id'");
$tips_res       = mysqli_query($conn, "SELECT * FROM package_tips WHERE package_id = '$id'");
$includes_res   = mysqli_query($conn, "SELECT * FROM package_includes WHERE package_id = '$id'");
$excludes_res   = mysqli_query($conn, "SELECT * FROM package_excludes WHERE package_id = '$id'");
$itinerary_res  = mysqli_query($conn, "SELECT * FROM package_itinerary WHERE package_id = '$id' ORDER BY day_number ASC");
$faq_res        = mysqli_query($conn, "SELECT * FROM package_faq WHERE package_id = '$id'");

// Hotel Fetch Logic
$hotel_res = mysqli_query($conn, "SELECT * FROM hotels WHERE package_id = '$id'");
$hotel_data = mysqli_fetch_assoc($hotel_res);
$hotel_db_id = $hotel_data ? $hotel_data['id'] : 0;
$hotel_images_res = false;
if($hotel_db_id) {
    $hotel_images_res = mysqli_query($conn, "SELECT * FROM hotel_images WHERE hotel_id = '$hotel_db_id'");
}

// --- 2. UPDATE LOGIC (SAB KUCH EK SAATH) ---
if(isset($_POST['update_package'])){
    mysqli_begin_transaction($conn);
    try {
        $title = mysqli_real_escape_string($conn, $_POST['title']);
        $category = mysqli_real_escape_string($conn, $_POST['category']);
        $location = mysqli_real_escape_string($conn, $_POST['location']);
        $destination = mysqli_real_escape_string($conn, $_POST['destination']);
        $price = $_POST['price'];
        $seats = $_POST['seats'];
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $description = mysqli_real_escape_string($conn, $_POST['description']);
        
        // Image Handling
        $u_image = $row['image'];
        if(isset($_POST['remove_main_img']) && $_POST['remove_main_img'] == '1'){
            $u_image = ""; 
        }
        if(!empty($_FILES['image']['name'])){
            $upload_dir = "../uploads/packages/imges/";
            $main_file = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "_", $_FILES['image']['name']);
            move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $main_file);
            $u_image = "uploads/packages/imges/" . $main_file;
        }

        // Update Main Table
        mysqli_query($conn, "UPDATE packages SET title='$title', category='$category', location='$location', destination='$destination', price='$price', seats='$seats', start_date='$start_date', end_date='$end_date', description='$description', image='$u_image' WHERE id='$id'");

        // --- Handle Dynamic Data (Clean Update) ---
        $tables = [
            'package_highlights' => ['col' => 'highlight', 'post' => 'highlights'],
            'package_tips'       => ['col' => 'tip', 'post' => 'tips'],
            'package_includes'   => ['col' => 'service', 'post' => 'includes'],
            'package_excludes'   => ['col' => 'service', 'post' => 'excludes']
        ];
        foreach($tables as $tbl => $cfg) {
            mysqli_query($conn, "DELETE FROM $tbl WHERE package_id = '$id'");
            if(!empty($_POST[$cfg['post']])){
                foreach($_POST[$cfg['post']] as $val) {
                    if(!empty(trim($val))) mysqli_query($conn, "INSERT INTO $tbl (package_id, {$cfg['col']}) VALUES ('$id', '".mysqli_real_escape_string($conn, $val)."')");
                }
            }
        }

        // Itinerary Update
        mysqli_query($conn, "DELETE FROM package_itinerary WHERE package_id = '$id'");
        if(!empty($_POST['itinerary_desc'])){
            foreach($_POST['itinerary_desc'] as $idx => $desc) {
                $day = $idx + 1;
                mysqli_query($conn, "INSERT INTO package_itinerary (package_id, day_number, description) VALUES ('$id', '$day', '".mysqli_real_escape_string($conn, $desc)."')");
            }
        }

        // FAQ Update
        mysqli_query($conn, "DELETE FROM package_faq WHERE package_id = '$id'");
        if(!empty($_POST['faq_q'])){
            foreach($_POST['faq_q'] as $i => $q) {
                $a = $_POST['faq_a'][$i];
                if(!empty(trim($q))) mysqli_query($conn, "INSERT INTO package_faq (package_id, question, answer) VALUES ('$id', '".mysqli_real_escape_string($conn, $q)."', '".mysqli_real_escape_string($conn, $a)."')");
            }
        }

        // Gallery New Uploads
        if(!empty($_FILES['gallery']['name'][0])){
            foreach($_FILES['gallery']['name'] as $k => $name){
                if(!empty($name)){
                    $g_file = time() . "_gal_" . preg_replace("/[^a-zA-Z0-9.]/", "_", $name);
                    move_uploaded_file($_FILES['gallery']['tmp_name'][$k], "../uploads/packages/imges/" . $g_file);
                    $g_path = "uploads/packages/imges/" . $g_file;
                    mysqli_query($conn, "INSERT INTO package_images (package_id, image_path) VALUES ('$id', '$g_path')");
                }
            }
        }

        // --- Hotel Data Update/Insert ---
        if(!empty($_POST['hotel_name'])){
            $h_name = mysqli_real_escape_string($conn, $_POST['hotel_name']);
            $h_rating = intval($_POST['hotel_star'] ?? 0);
            $h_type = mysqli_real_escape_string($conn, $_POST['hotel_type'] ?? '');
            $h_addr = mysqli_real_escape_string($conn, $_POST['hotel_address'] ?? '');
            $h_in = mysqli_real_escape_string($conn, $_POST['hotel_check_in'] ?? '');
            $h_out = mysqli_real_escape_string($conn, $_POST['hotel_check_out'] ?? '');
            $h_amenities = mysqli_real_escape_string($conn, $_POST['hotel_amenities'] ?? '');
            $h_desc = mysqli_real_escape_string($conn, $_POST['hotel_description'] ?? '');

            $check_h = mysqli_query($conn, "SELECT id FROM hotels WHERE package_id = '$id'");
            if(mysqli_num_rows($check_h) > 0) {
                $h_row = mysqli_fetch_assoc($check_h);
                $curr_h_id = $h_row['id'];
                mysqli_query($conn, "UPDATE hotels SET hotel_name='$h_name', star_rating='$h_rating', hotel_type='$h_type', address='$h_addr', check_in='$h_in', check_out='$h_out', amenities='$h_amenities', description='$h_desc' WHERE id='$curr_h_id'");
            } else {
                mysqli_query($conn, "INSERT INTO hotels (package_id, hotel_name, star_rating, hotel_type, address, check_in, check_out, amenities, description) VALUES ('$id', '$h_name', '$h_rating', '$h_type', '$h_addr', '$h_in', '$h_out', '$h_amenities', '$h_desc')");
                $curr_h_id = mysqli_insert_id($conn);
            }

            // Hotel Images New Uploads
            if(!empty($_FILES['hotel_gallery']['name'][0])){
                foreach($_FILES['hotel_gallery']['name'] as $hk => $hname){
                    if(!empty($hname)){
                        $h_img_file = time() . "_hotel_" . preg_replace("/[^a-zA-Z0-9.]/", "_", $hname);
                        if(move_uploaded_file($_FILES['hotel_gallery']['tmp_name'][$hk], "../uploads/packages/imges/" . $h_img_file)){
                            $h_img_path = "uploads/packages/imges/" . $h_img_file;
                            mysqli_query($conn, "INSERT INTO hotel_images (hotel_id, image_path) VALUES ('$curr_h_id', '$h_img_path')");
                        }
                    }
                }
            }
        }

        mysqli_commit($conn);
        echo "<script>alert('Sari Details Update Ho Gayi Hain!'); window.location.href='edit-package.php?id=$id';</script>";
    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo "Error: " . $e->getMessage();
    }
}

// Gallery Delete Logic
if(isset($_GET['del_gal_id'])){
    mysqli_query($conn, "DELETE FROM package_images WHERE id = '".$_GET['del_gal_id']."'");
    header("Location: edit-package.php?id=$id");
    exit;
}

// Hotel Image Delete Logic
if(isset($_GET['del_hotel_img_id'])){
    mysqli_query($conn, "DELETE FROM hotel_images WHERE id = '".$_GET['del_hotel_img_id']."'");
    header("Location: edit-package.php?id=$id");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Admin | Edit Full Package</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap');
        
        /* Linear Gradient Background */
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); 
            color: #1e293b; 
        }
        
        .card-p { background: white; border-radius: 24px; padding: 25px; border: 1px solid #e2e8f0; margin-bottom: 20px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .input-p { background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 12px; padding: 12px; width: 100%; outline: none; transition: 0.2s; }
        .input-p:focus { border-color: #6366f1; background: #fff; box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.05); }
        .label-p { font-size: 11px; font-weight: 800; text-transform: uppercase; color: #94a3b8; margin-bottom: 6px; display: block; }
        
        /* Image Previews Classes */
        .hotel-img-preview { position: relative; width: 100%; height: 80px; border-radius: 12px; overflow: hidden; }
        .hotel-img-preview img { width: 100%; height: 100%; object-fit: cover; }
        .remove-h-img { position: absolute; top: 4px; right: 4px; background: rgba(244, 63, 94, 0.9); color: white; border-radius: 50%; width: 20px; height: 20px; display: flex; align-items: center; justify-content: center; font-size: 10px; cursor: pointer; }
        .animate-in { animation: slideDown 0.3s ease-out; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body class="flex min-h-screen">

    <?php include("sidebar.php"); ?>

    <main class="flex-1 p-8 h-screen overflow-y-auto">
        <form action="" method="POST" enctype="multipart/form-data">
            
            <div class="flex justify-between items-center mb-8">
                <div>
                    <h1 class="text-3xl font-black text-slate-900">Edit <span class="text-indigo-600">Master Data</span></h1>
                    <p class="text-slate-500 text-xs">Sari tables ka data niche add kar diya gaya hai.</p>
                </div>
                <div class="flex gap-3">
                    <a href="packages.php" class="bg-slate-200 text-slate-700 px-6 py-3 rounded-xl font-bold">Back</a>
                    <button type="submit" name="update_package" class="bg-indigo-600 text-white px-10 py-3 rounded-xl font-bold shadow-xl hover:scale-105 transition">Update Everything</button>
                </div>
            </div>

            <div class="grid grid-cols-12 gap-6">
                
                <div class="col-span-8">
                    <div class="card-p">
                        <label class="label-p">Package Title</label>
                        <input type="text" name="title" value="<?php echo $row['title']; ?>" class="input-p mb-4 text-lg font-bold">
                        
                        <div class="grid grid-cols-3 gap-4">
                            <div><label class="label-p">Category</label><input type="text" name="category" value="<?php echo $row['category']; ?>" class="input-p"></div>
                            <div><label class="label-p">Starting From</label><input type="text" name="location" value="<?php echo $row['location']; ?>" class="input-p"></div>
                            <div><label class="label-p">Destination</label><input type="text" name="destination" value="<?php echo $row['destination']; ?>" class="input-p"></div>
                        </div>
                        <div class="mt-4">
                            <label class="label-p">Description</label>
                            <textarea name="description" rows="4" class="input-p"><?php echo $row['description']; ?></textarea>
                        </div>
                    </div>

                    <div class="card-p border-2 border-indigo-100 bg-white/50 backdrop-blur-sm">
                        <h3 class="font-bold text-indigo-600 mb-6 flex items-center gap-2"><i class="fa-solid fa-hotel"></i> Edit Hotel Details</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="col-span-2"><label class="label-p">Hotel Name</label><input type="text" name="hotel_name" value="<?php echo $hotel_data['hotel_name'] ?? ''; ?>" class="input-p" placeholder="The Grand Taj Resort"></div>
                            <div><label class="label-p">Star Rating</label><input type="number" name="hotel_star" min="1" max="5" value="<?php echo $hotel_data['star_rating'] ?? ''; ?>" class="input-p"></div>
                            <div><label class="label-p">Hotel Type</label><input type="text" name="hotel_type" value="<?php echo $hotel_data['hotel_type'] ?? ''; ?>" class="input-p" placeholder="Resort / Hotel"></div>
                            <div class="col-span-2"><label class="label-p">Hotel Address</label><input type="text" name="hotel_address" value="<?php echo $hotel_data['address'] ?? ''; ?>" class="input-p"></div>
                            <div><label class="label-p">Check-In</label><input type="text" name="hotel_check_in" value="<?php echo $hotel_data['check_in'] ?? ''; ?>" class="input-p"></div>
                            <div><label class="label-p">Check-Out</label><input type="text" name="hotel_check_out" value="<?php echo $hotel_data['check_out'] ?? ''; ?>" class="input-p"></div>
                            <div class="col-span-2"><label class="label-p">Amenities</label><input type="text" name="hotel_amenities" value="<?php echo $hotel_data['amenities'] ?? ''; ?>" class="input-p" placeholder="WiFi, Pool, Spa"></div>
                            <div class="col-span-2"><label class="label-p">Description</label><textarea name="hotel_description" rows="2" class="input-p"><?php echo $hotel_data['description'] ?? ''; ?></textarea></div>
                            
                            <?php if($hotel_images_res && mysqli_num_rows($hotel_images_res) > 0): ?>
                            <div class="col-span-2 mt-4 bg-slate-50 p-4 rounded-xl border border-slate-200">
                                <label class="label-p">Current Hotel Images</label>
                                <div class="grid grid-cols-5 gap-3 mt-2">
                                    <?php while($h_img = mysqli_fetch_assoc($hotel_images_res)): 
                                        // Smart Path Fix
                                        $h_src = (strpos($h_img['image_path'], '/') === false) ? '../uploads/packages/imges/' . $h_img['image_path'] : '../' . $h_img['image_path'];
                                    ?>
                                        <div class="relative group aspect-square rounded-xl overflow-hidden border">
                                            <img src="<?php echo $h_src; ?>" class="w-full h-full object-cover">
                                            <a href="?id=<?php echo $id; ?>&del_hotel_img_id=<?php echo $h_img['id']; ?>" class="absolute inset-0 bg-black/60 opacity-0 group-hover:opacity-100 flex items-center justify-center text-white transition cursor-pointer" onclick="return confirm('Yeh hotel image delete karein?')"><i class="fa-solid fa-trash-can text-sm"></i></a>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <div class="col-span-2 mt-4 border-t pt-4">
                                <div class="flex justify-between items-center mb-4">
                                    <label class="label-p">Upload New Hotel Images</label>
                                    <label class="text-indigo-600 font-bold text-[10px] cursor-pointer bg-indigo-50 px-3 py-1 rounded-full hover:bg-indigo-100">
                                        + ADD NEW IMAGES
                                        <input type="file" name="hotel_gallery[]" multiple class="hidden" onchange="previewHotelImages(this)">
                                    </label>
                                </div>
                                <div id="hotel_img_grid" class="grid grid-cols-5 gap-3">
                                    </div>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-6">
                        <div class="card-p">
                            <div class="flex justify-between mb-4"><h3 class="font-bold text-sm">Highlights</h3><button type="button" onclick="addMore('h_wrap', 'highlights[]')" class="text-indigo-600 text-[10px] font-bold">+ ADD</button></div>
                            <div id="h_wrap" class="space-y-2">
                                <?php while($h = mysqli_fetch_assoc($highlights_res)) echo '<div class="flex gap-1"><input type="text" name="highlights[]" value="'.$h['highlight'].'" class="input-p text-sm"><button type="button" onclick="this.parentElement.remove()" class="text-rose-500 px-1">×</button></div>'; ?>
                            </div>
                        </div>
                        <div class="card-p">
                            <div class="flex justify-between mb-4"><h3 class="font-bold text-sm">Travel Tips</h3><button type="button" onclick="addMore('t_wrap', 'tips[]')" class="text-indigo-600 text-[10px] font-bold">+ ADD</button></div>
                            <div id="t_wrap" class="space-y-2">
                                <?php while($t = mysqli_fetch_assoc($tips_res)) echo '<div class="flex gap-1"><input type="text" name="tips[]" value="'.$t['tip'].'" class="input-p text-sm"><button type="button" onclick="this.parentElement.remove()" class="text-rose-500 px-1">×</button></div>'; ?>
                            </div>
                        </div>
                    </div>

                    <div class="card-p">
                        <div class="flex justify-between mb-4"><h3 class="font-bold text-sm">Itinerary (Day Schedule)</h3><button type="button" onclick="addDay()" class="text-indigo-600 text-[10px] font-bold">+ ADD DAY</button></div>
                        <div id="day_wrap" class="space-y-4">
                            <?php while($it = mysqli_fetch_assoc($itinerary_res)): ?>
                                <div class="p-4 bg-slate-50 rounded-xl border relative">
                                    <span class="label-p">Day <?php echo $it['day_number']; ?></span>
                                    <textarea name="itinerary_desc[]" class="input-p mt-1" rows="2"><?php echo $it['description']; ?></textarea>
                                    <button type="button" onclick="this.parentElement.remove()" class="absolute top-2 right-2 text-rose-500"><i class="fa-solid fa-trash-can"></i></button>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>

                    <div class="card-p">
                        <div class="flex justify-between mb-4"><h3 class="font-bold text-sm">FAQs</h3><button type="button" onclick="addFAQ()" class="text-indigo-600 text-[10px] font-bold">+ ADD FAQ</button></div>
                        <div id="faq_wrap" class="space-y-3">
                            <?php while($f = mysqli_fetch_assoc($faq_res)): ?>
                                <div class="p-3 border rounded-xl bg-slate-50 relative">
                                    <input type="text" name="faq_q[]" value="<?php echo $f['question']; ?>" class="input-p mb-2 font-bold" placeholder="Question">
                                    <input type="text" name="faq_a[]" value="<?php echo $f['answer']; ?>" class="input-p" placeholder="Answer">
                                    <button type="button" onclick="this.parentElement.remove()" class="absolute top-2 right-2 text-rose-500">×</button>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>

                <div class="col-span-4">
                    
                    <div class="card-p border-t-4 border-t-indigo-600">
                        <label class="label-p">Main Display Image</label>
                        <div class="relative group h-48 bg-slate-100 rounded-2xl overflow-hidden mb-4 border">
                            <?php 
                                // Smart Path Fix for Main Image
                                $main_src = $row['image'];
                                if(!empty($main_src)) {
                                    $main_src = (strpos($main_src, '/') === false) ? '../uploads/packages/imges/' . $main_src : '../' . $main_src;
                                }
                            ?>
                            <img id="main_preview" src="<?php echo $main_src; ?>" class="w-full h-full object-cover <?php echo empty($row['image']) ? 'hidden' : ''; ?>">
                            <div class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition">
                                <label for="main_input" class="bg-white px-4 py-2 rounded-lg font-bold text-xs cursor-pointer shadow-lg">Change Image</label>
                            </div>
                        </div>
                        <input type="file" name="image" id="main_input" class="hidden" onchange="previewMain(this)">
                        <button type="button" onclick="removeMain()" class="w-full py-2 text-rose-500 text-[10px] font-bold border border-rose-100 rounded-lg hover:bg-rose-50 transition">REMOVE IMAGE</button>
                        <input type="hidden" name="remove_main_img" id="remove_flag" value="0">
                    </div>

                    <div class="card-p">
                        <h3 class="label-p mb-4">Package Gallery Mixis</h3>
                        <div class="grid grid-cols-3 gap-2 mb-4">
                            <?php mysqli_data_seek($gallery_res, 0); while($g = mysqli_fetch_assoc($gallery_res)): 
                                // Smart Path Fix for Gallery Images
                                $g_src = (strpos($g['image_path'], '/') === false) ? '../uploads/packages/imges/' . $g['image_path'] : '../' . $g['image_path'];
                            ?>
                                <div class="relative group aspect-square rounded-xl overflow-hidden border">
                                    <img src="<?php echo $g_src; ?>" class="w-full h-full object-cover">
                                    <a href="?id=<?php echo $id; ?>&del_gal_id=<?php echo $g['id']; ?>" class="absolute inset-0 bg-black/60 opacity-0 group-hover:opacity-100 flex items-center justify-center text-white" onclick="return confirm('Delete this image?')"><i class="fa-solid fa-trash-can text-xs"></i></a>
                                </div>
                            <?php endwhile; ?>
                        </div>
                        <label class="label-p mt-2">Upload New Images</label>
                        <input type="file" name="gallery[]" multiple class="text-[10px] w-full p-2 border rounded-lg bg-slate-50">
                    </div>

                    <div class="bg-slate-900 p-8 rounded-[32px] text-white space-y-6">
                        <div><label class="label-p text-slate-400">Price (INR)</label><input type="number" name="price" value="<?php echo $row['price']; ?>" class="w-full bg-white/10 border-0 rounded-xl p-3 text-2xl font-black text-indigo-400"></div>
                        <div><label class="label-p text-slate-400">Available Seats</label><input type="number" name="seats" value="<?php echo $row['seats']; ?>" class="w-full bg-white/10 border-0 rounded-xl p-3"></div>
                        <div class="grid grid-cols-2 gap-2">
                            <div><label class="label-p text-slate-500">Starts</label><input type="date" name="start_date" value="<?php echo $row['start_date']; ?>" class="w-full bg-white/10 border-0 rounded-xl p-2 text-xs"></div>
                            <div><label class="label-p text-slate-500">Ends</label><input type="date" name="end_date" value="<?php echo $row['end_date']; ?>" class="w-full bg-white/10 border-0 rounded-xl p-2 text-xs"></div>
                        </div>
                    </div>

                    <div class="card-p mt-6">
                        <h4 class="label-p text-emerald-500 mb-2 font-black">Includes</h4>
                        <div id="inc_wrap" class="space-y-1 mb-4">
                            <?php while($inc = mysqli_fetch_assoc($includes_res)) echo '<div class="flex gap-1"><input type="text" name="includes[]" value="'.$inc['service'].'" class="input-p text-[11px] py-1"><button type="button" onclick="this.parentElement.remove()" class="text-rose-500 px-1">×</button></div>'; ?>
                        </div>
                        <button type="button" onclick="addMore('inc_wrap', 'includes[]')" class="text-[9px] text-indigo-600 font-bold">+ ADD INCLUDE</button>
                    </div>

                    <div class="card-p mt-6">
                        <h4 class="label-p text-rose-500 mb-2 font-black">Excludes</h4>
                        <div id="exc_wrap" class="space-y-1 mb-4">
                            <?php while($exc = mysqli_fetch_assoc($excludes_res)) echo '<div class="flex gap-1"><input type="text" name="excludes[]" value="'.$exc['service'].'" class="input-p text-[11px] py-1"><button type="button" onclick="this.parentElement.remove()" class="text-rose-500 px-1">×</button></div>'; ?>
                        </div>
                        <button type="button" onclick="addMore('exc_wrap', 'excludes[]')" class="text-[9px] text-indigo-600 font-bold">+ ADD EXCLUDE</button>
                    </div>
                </div>
            </div>
        </form>
    </main>

    <script>
        // --- HOTEL NEW IMAGE PREVIEW LOGIC ---
        function previewHotelImages(input) {
            const grid = document.getElementById('hotel_img_grid');
            if (input.files) {
                Array.from(input.files).forEach((file, index) => {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const div = document.createElement('div');
                        div.className = "hotel-img-preview animate-in";
                        div.innerHTML = `
                            <img src="${e.target.result}">
                            <span class="remove-h-img" onclick="this.parentElement.remove()"><i class="fa-solid fa-xmark"></i></span>
                        `;
                        grid.appendChild(div);
                    }
                    reader.readAsDataURL(file);
                });
            }
        }

        // --- EXISTING LOGIC ---
        function addMore(id, name) {
            const wrap = document.getElementById(id);
            const div = document.createElement('div');
            div.className = "flex gap-1 animate-in";
            div.innerHTML = `<input type="text" name="${name}" class="input-p text-sm py-1"><button type="button" onclick="this.parentElement.remove()" class="text-rose-500 px-1">×</button>`;
            wrap.appendChild(div);
        }

        function addDay() {
            const wrap = document.getElementById('day_wrap');
            const dayNum = wrap.children.length + 1;
            const div = document.createElement('div');
            div.className = "p-4 bg-slate-50 rounded-xl border relative animate-in";
            div.innerHTML = `<span class="label-p text-indigo-500">New Day</span><textarea name="itinerary_desc[]" class="input-p mt-1" rows="2"></textarea><button type="button" onclick="this.parentElement.remove()" class="absolute top-2 right-2 text-rose-500">×</button>`;
            wrap.appendChild(div);
        }

        function addFAQ() {
            const wrap = document.getElementById('faq_wrap');
            const div = document.createElement('div');
            div.className = "p-3 border rounded-xl bg-slate-50 relative animate-in";
            div.innerHTML = `<input type="text" name="faq_q[]" class="input-p mb-2 font-bold" placeholder="Question"><input type="text" name="faq_a[]" class="input-p" placeholder="Answer"><button type="button" onclick="this.parentElement.remove()" class="absolute top-2 right-2 text-rose-500">×</button>`;
            wrap.appendChild(div);
        }

        // Image Logic
        function previewMain(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('main_preview');
                    preview.src = e.target.result;
                    preview.classList.remove('hidden');
                    document.getElementById('remove_flag').value = '0';
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        function removeMain() {
            if(confirm("Main image remove karein?")) {
                document.getElementById('main_preview').classList.add('hidden');
                document.getElementById('remove_flag').value = '1';
                document.getElementById('main_input').value = ""; // Input clear karein
            }
        }
    </script>
</body>
</html>