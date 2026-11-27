<?php
session_start();
include("db.php");

// --- ADVANCED SEARCH & FILTERING LOGIC ---
$search    = isset($_GET['search'])    ? trim($_GET['search'])    : '';
$category  = isset($_GET['category'])  ? trim($_GET['category'])  : 'All';
$min_price = isset($_GET['min_price']) ? trim($_GET['min_price']) : '';
$max_price = isset($_GET['max_price']) ? trim($_GET['max_price']) : '';
$duration  = isset($_GET['duration'])  ? trim($_GET['duration'])  : '';
$sort      = isset($_GET['sort'])      ? trim($_GET['sort'])      : 'newest';

// --- BUILD QUERY SAFELY ---
$sql = "SELECT p.*,
        COALESCE(AVG(r.rating), 0) AS avg_rating,
        COUNT(DISTINCT r.id)       AS review_count,
        COUNT(DISTINCT b.id)       AS booked_count
        FROM packages p
        LEFT JOIN reviews r ON r.package_id = p.id
        LEFT JOIN bookings b ON b.package_id = p.id AND b.status IN ('confirmed','booked')
        WHERE 1=1";

if ($category != 'All' && !empty($category)) {
    $safe_cat = $conn->real_escape_string($category);
    $sql .= " AND p.category = '$safe_cat'";
}
if (!empty($search)) {
    $safe_s = $conn->real_escape_string($search);
    $sql .= " AND (p.title LIKE '%$safe_s%' OR p.destination LIKE '%$safe_s%' OR p.location LIKE '%$safe_s%')";
}
if ($min_price !== '') {
    $sql .= " AND p.price >= " . floatval($min_price);
}
if ($max_price !== '') {
    $sql .= " AND p.price <= " . floatval($max_price);
}
if ($duration !== '') {
    $days = intval($duration);
    if ($days == 3)      $sql .= " AND DATEDIFF(p.end_date, p.start_date) <= 3";
    elseif ($days == 5)  $sql .= " AND DATEDIFF(p.end_date, p.start_date) > 3 AND DATEDIFF(p.end_date, p.start_date) <= 5";
    elseif ($days == 7)  $sql .= " AND DATEDIFF(p.end_date, p.start_date) > 5 AND DATEDIFF(p.end_date, p.start_date) <= 7";
    elseif ($days == 8)  $sql .= " AND DATEDIFF(p.end_date, p.start_date) > 7";
}

$sql .= " GROUP BY p.id";

if ($sort == 'price_low')      $sql .= " ORDER BY p.price ASC";
elseif ($sort == 'price_high') $sql .= " ORDER BY p.price DESC";
elseif ($sort == 'popular')    $sql .= " ORDER BY review_count DESC";
else                           $sql .= " ORDER BY p.id DESC";

$query    = $conn->query($sql);
$cat_list = $conn->query("SELECT DISTINCT category FROM packages WHERE category IS NOT NULL AND category != '' ORDER BY category ASC");

// Total count for display
$total_packages = $query ? $query->num_rows : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Packages | TravelCore</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            background: linear-gradient(rgba(0,0,0,0.75), rgba(0,0,0,0.75)),
                        url('img/hero-bg.jpg') no-repeat center center scroll;
            background-size: cover;
            font-family: 'Poppins', sans-serif;
            color: white;
            min-height: 100vh;
        }

        .container {
            max-width: 1250px;
            margin: 0 auto;
            padding: 40px 20px 60px;
        }

        /* ===== PAGE HEADER ===== */
        .page-header {
            text-align: center;
            margin-bottom: 40px;
        }
        .page-header h1 {
            font-size: clamp(26px, 5vw, 42px);
            font-weight: 700;
            letter-spacing: -0.5px;
        }
        .page-header h1 span { color: #00eaff; }
        .page-header p { color: #aaa; margin-top: 8px; font-size: 15px; }

        /* ===== FILTER BAR ===== */
        .filter-container {
            background: rgba(255,255,255,0.07);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            padding: 22px 25px;
            border-radius: 18px;
            margin-bottom: 35px;
            border: 1px solid rgba(255,255,255,0.12);
        }

        .filter-form {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: flex-end;
        }

        .form-group {
            flex: 1;
            min-width: 140px;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .form-group label {
            font-size: 10px;
            font-weight: 600;
            color: #aaa;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            background: rgba(0,0,0,0.35);
            border: 1.5px solid rgba(255,255,255,0.15);
            color: white;
            padding: 11px 14px;
            border-radius: 10px;
            outline: none;
            font-family: 'Poppins', sans-serif;
            font-size: 13px;
            transition: border-color 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #00eaff;
            background: rgba(0,234,255,0.05);
        }

        .form-group input::placeholder { color: rgba(255,255,255,0.35); }
        .form-group select option { color: #111; background: white; }

        .price-row {
            display: flex;
            gap: 8px;
        }
        .price-row input { flex: 1; min-width: 0; }

        .btn-filter {
            background: linear-gradient(135deg, #00eaff, #00c3ff);
            color: #000;
            border: none;
            padding: 11px 22px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.3s;
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 7px;
        }
        .btn-filter:hover {
            background: linear-gradient(135deg, #00ff88, #00eaff);
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(0,234,255,0.3);
        }

        .btn-reset {
            background: rgba(255,255,255,0.08);
            color: #ccc;
            border: 1.5px solid rgba(255,255,255,0.15);
            padding: 11px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s;
            white-space: nowrap;
        }
        .btn-reset:hover {
            background: rgba(255,255,255,0.15);
            color: white;
        }

        /* ===== RESULTS META BAR ===== */
        .results-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .results-count {
            font-size: 13px;
            color: #aaa;
        }
        .results-count strong { color: #00eaff; }

        /* ===== PACKAGE GRID ===== */
        .pkg-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 28px;
        }

        /* ===== PACKAGE CARD ===== */
        .pkg-card {
            background: rgba(255,255,255,0.07);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-radius: 20px;
            border: 1px solid rgba(255,255,255,0.1);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: transform 0.35s ease, border-color 0.35s ease, box-shadow 0.35s ease;
            will-change: transform;
        }
        .pkg-card:hover {
            transform: translateY(-8px);
            border-color: rgba(0,234,255,0.5);
            box-shadow: 0 20px 50px rgba(0,0,0,0.5), 0 0 0 1px rgba(0,234,255,0.15);
        }

        /* Image wrapper */
        .pkg-img-wrap {
            position: relative;
            width: 100%;
            height: 200px;
            overflow: hidden;
            flex-shrink: 0;
        }
        .pkg-img-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        .pkg-card:hover .pkg-img-wrap img { transform: scale(1.06); }

        /* Badges on image */
        .img-badges {
            position: absolute;
            top: 12px;
            left: 12px;
            right: 12px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        .badge-cat {
            background: rgba(0,0,0,0.6);
            backdrop-filter: blur(8px);
            color: #00eaff;
            font-size: 10px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 20px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            border: 1px solid rgba(0,234,255,0.3);
        }
        .badge-seats {
            font-size: 10px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 20px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .seats-ok    { background: rgba(0,255,136,0.2); color: #00ff88; border: 1px solid rgba(0,255,136,0.4); }
        .seats-low   { background: rgba(255,193,7,0.2);  color: #ffc107; border: 1px solid rgba(255,193,7,0.4); }
        .seats-full  { background: rgba(239,68,68,0.2);  color: #ef4444; border: 1px solid rgba(239,68,68,0.4); }

        /* Card body */
        .pkg-body {
            padding: 20px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .pkg-title {
            font-size: 18px;
            font-weight: 700;
            color: #fff;
            margin-bottom: 6px;
            line-height: 1.3;
        }

        .pkg-loc {
            color: #aaa;
            font-size: 13px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .pkg-loc i { color: #00eaff; }

        /* Rating stars */
        .pkg-rating {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 12px;
        }
        .stars { color: #ffc107; font-size: 13px; letter-spacing: 1px; }
        .rating-text { font-size: 12px; color: #aaa; }
        .rating-val { font-weight: 700; color: #ffc107; font-size: 13px; }

        /* Meta grid */
        .pkg-meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            font-size: 12px;
            color: #ccc;
            margin-bottom: 14px;
            padding: 12px 0;
            border-top: 1px solid rgba(255,255,255,0.08);
        }
        .pkg-meta span {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .pkg-meta i { color: #00eaff; width: 14px; }

        /* Description */
        .pkg-desc {
            font-size: 13px;
            color: #bbb;
            line-height: 1.6;
            margin-bottom: 18px;
            flex-grow: 1;
        }

        /* Footer */
        .pkg-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid rgba(255,255,255,0.08);
            padding-top: 14px;
            margin-top: auto;
        }

        .price-wrap .price {
            color: #00ff88;
            font-size: 22px;
            font-weight: 700;
            line-height: 1;
        }
        .price-wrap .price-label {
            font-size: 10px;
            color: #888;
            margin-top: 2px;
        }

        .btn-book {
            background: linear-gradient(135deg, #00eaff, #00c3ff);
            color: #000;
            padding: 10px 22px;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 700;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 7px;
            transition: all 0.3s;
        }
        .btn-book:hover {
            background: linear-gradient(135deg, #00ff88, #00eaff);
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(0,234,255,0.3);
            color: #000;
        }
        .btn-book-disabled {
            background: rgba(255,255,255,0.1);
            color: #888;
            padding: 10px 22px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 13px;
            cursor: not-allowed;
            border: 1px solid rgba(255,255,255,0.1);
        }

        /* ===== NO RESULT ===== */
        .no-result {
            grid-column: 1 / -1;
            text-align: center;
            padding: 70px 20px;
            background: rgba(255,255,255,0.04);
            border-radius: 20px;
            border: 1px dashed rgba(255,255,255,0.12);
        }
        .no-result i { font-size: 44px; color: #00eaff; margin-bottom: 15px; display: block; }
        .no-result h3 { font-size: 20px; margin-bottom: 8px; }
        .no-result p  { color: #888; font-size: 14px; }
        .no-result a  { color: #00eaff; text-decoration: none; font-weight: 600; }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .pkg-grid { grid-template-columns: 1fr; }
            .filter-form .form-group { min-width: 100%; flex: none; }
            .filter-form .form-group:first-child { flex: none; }
        }
    </style>
</head>

<body>
<?php include('includes/header.php'); ?>

<div class="container">

    <!-- Page Header -->
    <div class="page-header">
        <h1>Discover Your <span>Next Journey</span></h1>
        <p>Explore handpicked travel packages — filter by budget, duration, or destination</p>
    </div>

    <!-- ===== FILTER BAR ===== -->
    <div class="filter-container">
        <form action="" method="GET" class="filter-form">

            <!-- Search -->
            <div class="form-group" style="flex: 2; min-width: 200px;">
                <label><i class="fas fa-search"></i> Search</label>
                <input type="text" name="search" placeholder="Destination, package name..."
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>

            <!-- Category -->
            <div class="form-group">
                <label><i class="fas fa-tag"></i> Category</label>
                <select name="category">
                    <option value="All">All Categories</option>
                    <?php while ($c = $cat_list->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($c['category']); ?>"
                            <?php echo ($category == $c['category']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['category']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <!-- Duration -->
            <div class="form-group">
                <label><i class="far fa-clock"></i> Duration</label>
                <select name="duration">
                    <option value="">Any Duration</option>
                    <option value="3" <?php echo ($duration == '3') ? 'selected' : ''; ?>>Up to 3 Days</option>
                    <option value="5" <?php echo ($duration == '5') ? 'selected' : ''; ?>>3–5 Days</option>
                    <option value="7" <?php echo ($duration == '7') ? 'selected' : ''; ?>>5–7 Days</option>
                    <option value="8" <?php echo ($duration == '8') ? 'selected' : ''; ?>>7+ Days</option>
                </select>
            </div>

            <!-- Price Range -->
            <div class="form-group" style="min-width: 200px;">
                <label><i class="fas fa-rupee-sign"></i> Price Range</label>
                <div class="price-row">
                    <input type="number" name="min_price" placeholder="Min ₹"
                           value="<?php echo htmlspecialchars($min_price); ?>" min="0">
                    <input type="number" name="max_price" placeholder="Max ₹"
                           value="<?php echo htmlspecialchars($max_price); ?>" min="0">
                </div>
            </div>

            <!-- Sort -->
            <div class="form-group">
                <label><i class="fas fa-sort"></i> Sort By</label>
                <select name="sort">
                    <option value="newest"     <?php echo ($sort == 'newest')     ? 'selected' : ''; ?>>Newest First</option>
                    <option value="price_low"  <?php echo ($sort == 'price_low')  ? 'selected' : ''; ?>>Price: Low → High</option>
                    <option value="price_high" <?php echo ($sort == 'price_high') ? 'selected' : ''; ?>>Price: High → Low</option>
                    <option value="popular"    <?php echo ($sort == 'popular')    ? 'selected' : ''; ?>>Most Popular</option>
                </select>
            </div>

            <!-- Buttons -->
            <div class="form-group" style="flex: 0; min-width: auto; flex-direction: row; gap: 8px;">
                <label style="opacity:0; font-size:10px;">.</label>
                <div style="display:flex; gap:8px; align-items:flex-end;">
                    <button type="submit" class="btn-filter">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                    <a href="packages.php" class="btn-reset">
                        <i class="fas fa-times"></i> Reset
                    </a>
                </div>
            </div>

        </form>
    </div>

    <!-- ===== RESULTS META ===== -->
    <div class="results-bar">
        <div class="results-count">
            Showing <strong><?php echo $total_packages; ?></strong> package<?php echo $total_packages != 1 ? 's' : ''; ?>
            <?php if (!empty($search)): ?>
                for "<strong><?php echo htmlspecialchars($search); ?></strong>"
            <?php endif; ?>
        </div>
        <?php if (!empty($search) || $category != 'All' || $min_price != '' || $max_price != '' || $duration != ''): ?>
        <a href="packages.php" style="font-size:12px; color:#00eaff; text-decoration:none;">
            <i class="fas fa-times-circle"></i> Clear all filters
        </a>
        <?php endif; ?>
    </div>

    <!-- ===== PACKAGE GRID ===== -->
    <div class="pkg-grid">

        <?php if ($query && $query->num_rows > 0):
            while ($row = $query->fetch_assoc()):
                $seats       = intval($row['seats'] ?? 20);
                $booked      = intval($row['booked_count'] ?? 0);
                $available   = max(0, $seats - $booked);
                $avg_rating  = round(floatval($row['avg_rating'] ?? 0), 1);
                $review_cnt  = intval($row['review_count'] ?? 0);

                // Seat badge
                if ($available == 0)    { $seat_class = 'seats-full'; $seat_label = 'Fully Booked'; }
                elseif ($available <= 5){ $seat_class = 'seats-low';  $seat_label = "$available Seats Left"; }
                else                    { $seat_class = 'seats-ok';   $seat_label = "$available Seats"; }

                // Star rating HTML
                $stars_html = '';
                for ($s = 1; $s <= 5; $s++) {
                    $stars_html .= ($s <= round($avg_rating)) ? '★' : '☆';
                }

                // Duration (days difference)
                $dur_days = 0;
                if (!empty($row['start_date']) && !empty($row['end_date'])) {
                    $dur_days = (strtotime($row['end_date']) - strtotime($row['start_date'])) / 86400;
                }
                $dur_label = $dur_days > 0 ? intval($dur_days) . 'N ' . (intval($dur_days)+1) . 'D' : 'N/A';
        ?>
        <div class="pkg-card">

            <!-- Image -->
            <div class="pkg-img-wrap">
                <img src="<?php echo fix_image_path($row['image']); ?>"
                     loading="lazy"
                     alt="<?php echo htmlspecialchars($row['title']); ?>"
                     onerror="this.src='https://placehold.co/400x200/1e293b/64748b?text=No+Image'">
                <div class="img-badges">
                    <?php if (!empty($row['category'])): ?>
                    <span class="badge-cat"><?php echo htmlspecialchars($row['category']); ?></span>
                    <?php endif; ?>
                    <span class="badge-seats <?php echo $seat_class; ?>">
                        <?php echo $seat_label; ?>
                    </span>
                </div>
            </div>

            <!-- Body -->
            <div class="pkg-body">

                <h3 class="pkg-title"><?php echo htmlspecialchars($row['title']); ?></h3>

                <p class="pkg-loc">
                    <i class="fas fa-map-marker-alt"></i>
                    <?php echo htmlspecialchars($row['location'] ?: $row['destination']); ?>
                    <?php if (!empty($row['location']) && !empty($row['destination'])): ?>
                        → <?php echo htmlspecialchars($row['destination']); ?>
                    <?php endif; ?>
                </p>

                <!-- Rating -->
                <div class="pkg-rating">
                    <span class="stars"><?php echo $stars_html; ?></span>
                    <?php if ($avg_rating > 0): ?>
                        <span class="rating-val"><?php echo $avg_rating; ?></span>
                        <span class="rating-text">(<?php echo $review_cnt; ?> review<?php echo $review_cnt != 1 ? 's' : ''; ?>)</span>
                    <?php else: ?>
                        <span class="rating-text" style="color:#666;">No reviews yet</span>
                    <?php endif; ?>
                </div>

                <!-- Meta info -->
                <div class="pkg-meta">
                    <span>
                        <i class="far fa-calendar-alt"></i>
                        <?php echo !empty($row['start_date']) ? date('d M', strtotime($row['start_date'])) : 'Flexible'; ?>
                    </span>
                    <span>
                        <i class="far fa-clock"></i>
                        <?php echo $dur_label; ?>
                    </span>
                    <span>
                        <i class="fas fa-route"></i>
                        <?php echo htmlspecialchars($row['time_schedule'] ?: 'Flexible'); ?>
                    </span>
                    <span>
                        <i class="fas fa-users"></i>
                        <?php echo $seats; ?> Total Seats
                    </span>
                </div>

                <!-- Description -->
                <p class="pkg-desc">
                    <?php echo htmlspecialchars(mb_substr($row['description'], 0, 110)) . (mb_strlen($row['description']) > 110 ? '...' : ''); ?>
                </p>

                <!-- Footer -->
                <div class="pkg-footer">
                    <div class="price-wrap">
                        <div class="price">₹<?php echo number_format($row['price']); ?></div>
                        <div class="price-label">per adult</div>
                    </div>

                    <?php if ($available > 0): ?>
                        <a href="package-details.php?id=<?php echo $row['id']; ?>" class="btn-book">
                            View Details <i class="fas fa-arrow-right"></i>
                        </a>
                    <?php else: ?>
                        <span class="btn-book-disabled">Fully Booked</span>
                    <?php endif; ?>
                </div>

            </div>
        </div>
        <?php
            endwhile;
        else: ?>

        <!-- No Results -->
        <div class="no-result">
            <i class="fas fa-search-minus"></i>
            <h3>No Packages Found</h3>
            <p>Try adjusting your filters or <a href="packages.php">clear all filters</a> to see all packages.</p>
        </div>

        <?php endif; ?>
    </div>

</div>

<?php include('includes/footer.php'); ?>

</body>
</html>