<?php $current_page = basename($_SERVER['PHP_SELF']); ?>
<!-- Mobile Top Toggle Bar -->
<div class="lg:hidden fixed top-4 left-4 z-50">
    <button type="button" onclick="document.getElementById('adminSidebar').classList.toggle('-translate-x-full')" class="w-11 h-11 rounded-xl bg-white/90 backdrop-blur-md shadow-lg border border-slate-200 flex items-center justify-center text-slate-700 hover:text-indigo-600" aria-label="Toggle Menu">
        <i class="fa-solid fa-bars text-lg"></i>
    </button>
</div>

<aside id="adminSidebar" class="fixed lg:sticky top-0 left-0 z-40 w-72 bg-white/95 lg:bg-white/70 backdrop-blur-xl border-r border-slate-200/70 flex flex-col h-screen overflow-y-auto transform -translate-x-full lg:translate-x-0 transition-transform duration-300 shrink-0">
    <div class="p-8">
        <div class="flex items-center justify-between gap-3 mb-10">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-indigo-600 rounded-xl flex items-center justify-center shadow-lg shadow-indigo-100">
                    <i class="fa-solid fa-wand-magic-sparkles text-white"></i>
                </div>
                <h2 class="text-xl font-black tracking-tighter text-slate-800">TRAVEL<span class="text-indigo-600">CORE</span></h2>
            </div>
            <button type="button" onclick="document.getElementById('adminSidebar').classList.add('-translate-x-full')" class="lg:hidden text-slate-400 hover:text-slate-700" aria-label="Close Menu">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>

        <nav class="space-y-1">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-4 mb-4">Main Menu</p>
            
            <?php
            $nav_items = [
                ['dashboard.php', 'fa-chart-pie', 'Analytics'],
                ['bookings.php', 'fa-calendar-check', 'Bookings'],
                ['packages.php', 'fa-suitcase-rolling', 'Inventory'],
                ['users.php', 'fa-user-astronaut', 'Customers'],
                ['reviews.php', 'fa-star', 'Reviews'],
                ['queries.php', 'fa-envelope-open-text', 'Inquiries'],
                ['coupons.php', 'fa-tags', 'Promo Codes'],
                ['reports.php', 'fa-file-invoice-dollar', 'Reports'],
                ['blogs.php', 'fa-newspaper', 'Travel Blog'],
                ['settings.php', 'fa-gears', 'API Settings']
            ];
            
            if (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'superadmin') {
                $nav_items[] = ['staff.php', 'fa-user-shield', 'Staff Team'];
            }

            foreach($nav_items as $item):
                $isActive = ($current_page == $item[0]);
            ?>
            <a href="<?= $item[0] ?>" class="flex items-center gap-4 px-6 py-3.5 rounded-2xl transition-all duration-300 font-bold <?= $isActive ? 'bg-white shadow-sm text-indigo-600 border border-slate-100' : 'text-slate-500 hover:bg-white/50 hover:text-indigo-600' ?>">
                <i class="fa-solid <?= $item[1] ?> w-5 text-center"></i> <?= $item[2] ?>
            </a>
            <?php endforeach; ?>
        </nav>
    </div>

    <div class="mt-auto p-8">
        <div class="p-4 bg-indigo-50/50 rounded-3xl border border-indigo-100/50">
            <div class="flex items-center gap-3">
                <img src="../img/fav.png" alt="Admin" class="w-10 h-10 rounded-full border-2 border-white shadow-sm bg-slate-900 p-1">
                <div>
                    <p class="text-xs font-black text-slate-700 uppercase"><?php echo isset($_SESSION['admin_role']) ? $_SESSION['admin_role'] : 'Administrator'; ?></p>
                    <a href="logout.php" class="text-[10px] font-bold text-rose-500">Sign Out</a>
                </div>
            </div>
        </div>
    </div>
</aside>
