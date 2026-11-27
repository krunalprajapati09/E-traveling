<?php 
session_start();
include("../db.php");

$message = "";

if(isset($_POST['submit_full_package'])){
    mysqli_begin_transaction($conn);
    try {
        // 1. CORE PACKAGE DATA FETCH
        $title = mysqli_real_escape_string($conn, $_POST['title'] ?? '');
        $category = mysqli_real_escape_string($conn, $_POST['category'] ?? '');
        $location = mysqli_real_escape_string($conn, $_POST['location'] ?? '');
        $destination = mysqli_real_escape_string($conn, $_POST['destination'] ?? '');
        $price = !empty($_POST['price']) ? $_POST['price'] : 0;
        $seats = !empty($_POST['seats']) ? $_POST['seats'] : 0;
        $start_date = $_POST['start_date'] ?? '';
        $end_date = $_POST['end_date'] ?? '';
        $description = mysqli_real_escape_string($conn, $_POST['description'] ?? '');
        
        $upload_dir = "../uploads/packages/imges/"; 
        if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }

        // --- MAIN IMAGE UPLOAD ---
        $main_path = "";
        if(!empty($_FILES['image']['name'])){
            $main_img_name = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "_", $_FILES['image']['name']);
            if(move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $main_img_name)){
                $main_path = "uploads/packages/imges/" . $main_img_name;
            }
        }

        $sql = "INSERT INTO packages (title, category, location, destination, start_date, end_date, price, image, description, seats) 
                VALUES ('$title', '$category', '$location', '$destination', '$start_date', '$end_date', '$price', '$main_path', '$description', '$seats')";
        
        mysqli_query($conn, $sql);
        $package_id = mysqli_insert_id($conn);

        // 2. DYNAMIC LISTS
        $data_map = [
            'highlights' => ['table' => 'package_highlights', 'col' => 'highlight'],
            'tips'       => ['table' => 'package_tips', 'col' => 'tip'],
            'includes'   => ['table' => 'package_includes', 'col' => 'service'],
            'excludes'   => ['table' => 'package_excludes', 'col' => 'service']
        ];

        foreach($data_map as $post_key => $db) {
            if(!empty($_POST[$post_key])){
                foreach($_POST[$post_key] as $val) {
                    if(!empty(trim($val))) {
                        mysqli_query($conn, "INSERT INTO {$db['table']} (package_id, {$db['col']}) VALUES ('$package_id', '".mysqli_real_escape_string($conn, $val)."')");
                    }
                }
            }
        }

        // 3. ITINERARY
        if(!empty($_POST['itinerary_desc'])){
            foreach($_POST['itinerary_desc'] as $index => $desc) {
                if(!empty(trim($desc))) {
                    $day = $index + 1;
                    mysqli_query($conn, "INSERT INTO package_itinerary (package_id, day_number, description) VALUES ('$package_id', '$day', '".mysqli_real_escape_string($conn, $desc)."')");
                }
            }
        }

        // 4. FAQ SECTION
        if(!empty($_POST['faq_q'])){
            foreach($_POST['faq_q'] as $i => $q) {
                $a = $_POST['faq_a'][$i] ?? '';
                if(!empty(trim($q))) {
                    mysqli_query($conn, "INSERT INTO package_faq (package_id, question, answer) VALUES ('$package_id', '".mysqli_real_escape_string($conn, $q)."', '".mysqli_real_escape_string($conn, $a)."')");
                }
            }
        }

        // 5. GALLERY MULTI-IMAGES
        if(!empty($_FILES['gallery']['name'][0])){
            foreach($_FILES['gallery']['name'] as $k => $name){
                if(!empty($name)){
                    $g_img_name = time() . "_gal_" . preg_replace("/[^a-zA-Z0-9.]/", "_", $name);
                    if(move_uploaded_file($_FILES['gallery']['tmp_name'][$k], $upload_dir . $g_img_name)){
                        $g_path = "uploads/packages/imges/" . $g_img_name;
                        mysqli_query($conn, "INSERT INTO package_images (package_id, image_path) VALUES ('$package_id', '$g_path')");
                    }
                }
            }
        }

        // 6. HOTEL DATA INSERT
        if(!empty($_POST['hotel_name'])){
            $h_name = mysqli_real_escape_string($conn, $_POST['hotel_name']);
            $h_rating = intval($_POST['hotel_star']);
            $h_type = mysqli_real_escape_string($conn, $_POST['hotel_type']);
            $h_addr = mysqli_real_escape_string($conn, $_POST['hotel_address']);
            $h_in = mysqli_real_escape_string($conn, $_POST['hotel_check_in']);
            $h_out = mysqli_real_escape_string($conn, $_POST['hotel_check_out']);
            $h_amenities = mysqli_real_escape_string($conn, $_POST['hotel_amenities']);
            $h_desc = mysqli_real_escape_string($conn, $_POST['hotel_description']);

            mysqli_query($conn, "INSERT INTO hotels (package_id, hotel_name, star_rating, hotel_type, address, check_in, check_out, amenities, description) 
                VALUES ('$package_id', '$h_name', '$h_rating', '$h_type', '$h_addr', '$h_in', '$h_out', '$h_amenities', '$h_desc')");
            
            $hotel_db_id = mysqli_insert_id($conn);

            // Hotel Images Upload Logic
            if(!empty($_FILES['hotel_gallery']['name'][0])){
                foreach($_FILES['hotel_gallery']['name'] as $hk => $hname){
                    if(!empty($hname)){
                        $h_img_file = time() . "_hotel_" . preg_replace("/[^a-zA-Z0-9.]/", "_", $hname);
                        if(move_uploaded_file($_FILES['hotel_gallery']['tmp_name'][$hk], $upload_dir . $h_img_file)){
                            $h_img_path = "uploads/packages/imges/" . $h_img_file;
                            mysqli_query($conn, "INSERT INTO hotel_images (hotel_id, image_path) VALUES ('$hotel_db_id', '$h_img_path')");
                        }
                    }
                }
            }
        }

        mysqli_commit($conn);
        $message = "success";
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $message = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Admin | Add Package</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap');
        
        /* Linear Gradient Background */
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); 
            color: #1e293b; 
            min-height: 100vh;
        }

        .card-p { background: white; border-radius: 24px; padding: 25px; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
        .input-p { background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 12px; padding: 12px; width: 100%; outline: none; transition: 0.2s; font-size: 14px; }
        .input-p:focus { border-color: #6366f1; background: #fff; box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.05); }
        .label-p { font-size: 11px; font-weight: 800; text-transform: uppercase; color: #94a3b8; margin-bottom: 6px; display: block; }
        .del-btn { color: #f43f5e; cursor: pointer; display: flex; align-items: center; justify-content: center; width: 35px; height: 35px; border-radius: 10px; transition: 0.2s; }
        .del-btn:hover { background: #fff1f2; transform: scale(1.1); }
        
        /* Hotel Gallery Specific */
        .hotel-img-preview { position: relative; width: 100%; height: 80px; border-radius: 12px; overflow: hidden; }
        .hotel-img-preview img { width: 100%; height: 100%; object-fit: cover; }
        .remove-h-img { position: absolute; top: 4px; right: 4px; background: rgba(244, 63, 94, 0.9); color: white; border-radius: 50%; width: 20px; height: 20px; display: flex; align-items: center; justify-content: center; font-size: 10px; cursor: pointer; }

        .animate-in { animation: slideDown 0.3s ease-out; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body class="flex min-h-screen">

    <?php include("sidebar.php"); ?>

    <main class="flex-1 p-8 lg:p-12 overflow-y-auto h-screen">
        <form action="" method="POST" enctype="multipart/form-data">
            
            <div class="flex justify-between items-center mb-10">
                <div>
                    <h1 class="text-3xl font-black text-slate-900 tracking-tight">Create <span class="text-indigo-600">New Package</span></h1>
                    <p class="text-slate-500 text-sm mt-1">Package details aur Hotel images ko asani se manage karein.</p>
                </div>
                <button type="submit" name="submit_full_package" class="bg-indigo-600 text-white px-10 py-4 rounded-2xl font-bold shadow-xl hover:bg-indigo-700 transition active:scale-95">Publish Package</button>
            </div>

            <?php if($message == "success") echo "<div class='bg-emerald-50 text-emerald-600 p-4 rounded-2xl mb-8 font-bold border border-emerald-100 flex items-center gap-2 animate-in'><i class='fa-solid fa-check-circle'></i> Data Published Successfully!</div>"; ?>

            <div class="grid grid-cols-12 gap-8 pb-10">
                <div class="col-span-12 lg:col-span-8 space-y-6">
                    
                    <div class="card-p">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="col-span-2"><label class="label-p">Package Title</label><input type="text" name="title" required class="input-p" placeholder="Example: Luxury Manali Honeymoon"></div>
                            <div><label class="label-p">Starting From</label><input type="text" name="location" required class="input-p"></div>
                            <div><label class="label-p">Destination</label><input type="text" name="destination" required class="input-p"></div>
                            <div class="col-span-2"><label class="label-p">Overview / Description</label><textarea name="description" rows="4" class="input-p"></textarea></div>
                        </div>
                    </div>

                    <div class="card-p border-2 border-indigo-100 bg-white/50 backdrop-blur-sm">
                        <h3 class="font-bold text-indigo-600 mb-6 flex items-center gap-2"><i class="fa-solid fa-hotel"></i> Hotel Accommodation Details</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="col-span-2"><label class="label-p">Hotel Name</label><input type="text" name="hotel_name" class="input-p" placeholder="The Grand Taj Resort"></div>
                            <div><label class="label-p">Star Rating</label><input type="number" name="hotel_star" min="1" max="5" class="input-p"></div>
                            <div><label class="label-p">Hotel Type</label><input type="text" name="hotel_type" class="input-p" placeholder="Resort / Hotel"></div>
                            <div class="col-span-2"><label class="label-p">Hotel Address</label><input type="text" name="hotel_address" class="input-p"></div>
                            <div><label class="label-p">Check-In</label><input type="text" name="hotel_check_in" class="input-p"></div>
                            <div><label class="label-p">Check-Out</label><input type="text" name="hotel_check_out" class="input-p"></div>
                            <div class="col-span-2"><label class="label-p">Amenities</label><input type="text" name="hotel_amenities" class="input-p" placeholder="WiFi, Pool, Spa"></div>
                            <div class="col-span-2"><label class="label-p">Description</label><textarea name="hotel_description" rows="2" class="input-p"></textarea></div>
                            
                            <div class="col-span-2 mt-4 border-t pt-4">
                                <div class="flex justify-between items-center mb-4">
                                    <label class="label-p">Hotel Gallery Images</label>
                                    <label class="text-indigo-600 font-bold text-[10px] cursor-pointer bg-indigo-50 px-3 py-1 rounded-full hover:bg-indigo-100">
                                        + ADD HOTEL IMAGES
                                        <input type="file" name="hotel_gallery[]" multiple class="hidden" onchange="previewHotelImages(this)">
                                    </label>
                                </div>
                                <div id="hotel_img_grid" class="grid grid-cols-5 gap-3">
                                    </div>
                                <p class="text-[10px] text-slate-400 mt-2 italic">* Selected images will be uploaded upon publishing.</p>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-6">
                        <div class="card-p">
                            <div class="flex justify-between mb-4"><h3 class="font-bold text-sm">Highlights</h3><button type="button" onclick="addTop('h_wrap', 'highlights[]')" class="text-indigo-600 font-bold text-[10px]">+ ADD TOP</button></div>
                            <div id="h_wrap" class="flex flex-col gap-3"><div class="flex gap-2"><input type="text" name="highlights[]" class="input-p"></div></div>
                        </div>
                        <div class="card-p">
                            <div class="flex justify-between mb-4"><h3 class="font-bold text-sm">Travel Tips</h3><button type="button" onclick="addTop('t_wrap', 'tips[]')" class="text-indigo-600 font-bold text-[10px]">+ ADD TOP</button></div>
                            <div id="t_wrap" class="flex flex-col gap-3"><div class="flex gap-2"><input type="text" name="tips[]" class="input-p"></div></div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-6">
                        <div class="card-p border-l-4 border-l-emerald-500">
                            <div class="flex justify-between mb-4"><h3 class="font-bold text-sm text-emerald-600">Included</h3><button type="button" onclick="addTop('inc_wrap', 'includes[]')" class="text-emerald-600 font-bold text-[10px]">+ ADD TOP</button></div>
                            <div id="inc_wrap" class="flex flex-col gap-3"><div class="flex gap-2"><input type="text" name="includes[]" class="input-p"></div></div>
                        </div>
                        <div class="card-p border-l-4 border-l-rose-500">
                            <div class="flex justify-between mb-4"><h3 class="font-bold text-sm text-rose-600">Excluded</h3><button type="button" onclick="addTop('exc_wrap', 'excludes[]')" class="text-rose-600 font-bold text-[10px]">+ ADD TOP</button></div>
                            <div id="exc_wrap" class="flex flex-col gap-3"><div class="flex gap-2"><input type="text" name="excludes[]" class="input-p"></div></div>
                        </div>
                    </div>

                    <div class="card-p">
                        <div class="flex justify-between mb-6"><h3 class="font-bold">Day Schedule</h3><button type="button" onclick="addDayTop()" class="text-indigo-600 font-bold text-[10px] uppercase">+ ADD DAY (TOP)</button></div>
                        <div id="day_wrap" class="flex flex-col gap-4">
                            <div class="p-4 bg-slate-50 rounded-xl border border-dashed border-slate-200">
                                <textarea name="itinerary_desc[]" class="input-p" rows="2" placeholder="Describe day details..."></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-span-12 lg:col-span-4 space-y-6">
                    <div class="bg-slate-900 rounded-3xl p-8 text-white shadow-2xl">
                        <h3 class="label-p text-slate-500 mb-6">Pricing & Inventory</h3>
                        <div class="space-y-5">
                            <div><label class="label-p text-slate-400">Price (INR)</label><input type="number" name="price" required class="w-full bg-white/5 border border-white/10 rounded-xl p-3 text-white font-bold outline-none"></div>
                            <div><label class="label-p text-slate-400">Total Seats</label><input type="number" name="seats" class="w-full bg-white/5 border border-white/10 rounded-xl p-3 text-white outline-none"></div>
                            <div class="grid grid-cols-2 gap-3 pt-2">
                                <div><label class="label-p text-slate-400 text-[9px]">Start</label><input type="date" name="start_date" class="w-full bg-white/5 border border-white/10 rounded-lg p-2 text-white text-[10px]"></div>
                                <div><label class="label-p text-slate-400 text-[9px]">End</label><input type="date" name="end_date" class="w-full bg-white/5 border border-white/10 rounded-lg p-2 text-white text-[10px]"></div>
                            </div>
                        </div>
                    </div>

                    <div class="card-p">
                        <label class="label-p mb-4">Package Main Image</label>
                        <div class="relative h-44 bg-slate-50 rounded-2xl border-2 border-dashed border-slate-200 flex flex-col items-center justify-center overflow-hidden hover:border-indigo-300 transition mb-6">
                            <input type="file" name="image" required class="absolute inset-0 opacity-0 cursor-pointer z-20" onchange="previewMain(this)">
                            <div id="m_hold" class="text-slate-400 text-center"><i class="fa-solid fa-image text-2xl mb-1"></i><p class="text-[9px] font-bold">UPLOAD MAIN</p></div>
                            <img id="m_img" src="" class="hidden absolute inset-0 w-full h-full object-cover z-10">
                        </div>

                        <label class="label-p mb-4">Package Gallery</label>
                        <div id="g_grid" class="grid grid-cols-3 gap-2 mb-4"></div>
                        <label class="w-full py-5 border-2 border-dashed border-indigo-100 rounded-2xl flex items-center justify-center cursor-pointer hover:bg-indigo-50 group">
                            <i class="fa-solid fa-plus text-indigo-300 group-hover:text-indigo-600"></i>
                            <input type="file" name="gallery[]" multiple class="hidden" onchange="previewGal(this)">
                        </label>
                    </div>
                </div>
            </div>
        </form>
    </main>

    <script>
        // --- HOTEL IMAGE PREVIEW & REMOVE ---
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

        // --- OTHER PREVIEWS ---
        function previewMain(input) {
            const img = document.getElementById('m_img');
            const hold = document.getElementById('m_hold');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    img.src = e.target.result;
                    img.classList.remove('hidden');
                    hold.classList.add('hidden');
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        function previewGal(input) {
            const grid = document.getElementById('g_grid');
            grid.innerHTML = ""; 
            if (input.files) {
                Array.from(input.files).forEach(file => {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const div = document.createElement('div');
                        div.className = "relative h-16 rounded-xl overflow-hidden border animate-in";
                        div.innerHTML = `<img src="${e.target.result}" class="w-full h-full object-cover">`;
                        grid.prepend(div);
                    }
                    reader.readAsDataURL(file);
                });
            }
        }

        // --- DYNAMIC FIELDS ---
        function addTop(wrapId, name) {
            const wrap = document.getElementById(wrapId);
            const div = document.createElement('div');
            div.className = "flex gap-2 items-center animate-in";
            div.innerHTML = `<input type="text" name="${name}" class="input-p">
                             <span class="del-btn" onclick="this.parentElement.remove()"><i class="fa-solid fa-trash-can"></i></span>`;
            wrap.prepend(div);
        }

        function addDayTop() {
            const wrap = document.getElementById('day_wrap');
            const div = document.createElement('div');
            div.className = "p-4 bg-slate-50 rounded-xl relative border border-dashed border-slate-200 animate-in";
            div.innerHTML = `<textarea name="itinerary_desc[]" class="input-p" rows="2"></textarea>
                             <span class="absolute right-3 top-3 del-btn" onclick="this.parentElement.remove()"><i class="fa-solid fa-xmark"></i></span>`;
            wrap.prepend(div);
        }
    </script>
</body>
</html>