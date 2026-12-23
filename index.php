<?php include 'include/header.php'; ?>

<!-- home page popup modal start -->
    <?php
    $form_file = 'public/assets/forms/hifz-abedon-form.pdf';
    $event_poster = 'public/assets/forms/event_poster.jpeg';
    $apply_url = 'apply.php';
    ?>

    <!-- Event Notification (উপরে ডান পাশে ভাসমান কার্ড) -->
    <style>
        /* হেডারের নিচে দূরত্ব বদলাতে top এর মান বদলান */
        #eventToast{
            position:fixed; top:84px; right:12px; z-index:99998;
            width:270px; max-width:calc(100vw - 24px);   /* মোবাইলে কার্ডের চওড়া */
            opacity:0; visibility:hidden;
            transform:translate3d(calc(100% + 32px),0,0) scale(.94);
            /* চলে যাওয়ার অ্যানিমেশন */
            transition:transform .55s cubic-bezier(.6,-.2,.75,.2), opacity .45s ease .1s, visibility 0s linear .55s;
            will-change:transform;
        }
        #eventToast .et-poster{ max-height:50vh; }   /* মোবাইলে ছবির উচ্চতা */
        @media (min-width:640px){
            #eventToast{ top:100px; right:20px; width:390px; }   /* কম্পিউটারে কার্ডের চওড়া */
            #eventToast .et-poster{ max-height:64vh; }   /* কম্পিউটারে ছবির উচ্চতা */
        }

        /* আসার অ্যানিমেশন (হালকা স্প্রিং) */
        #eventToast.is-open{
            opacity:1; visibility:visible; transform:none;
            transition:transform .9s cubic-bezier(.2,1.25,.3,1), opacity .4s ease, visibility 0s;
        }
        #eventToast .et-card{ box-shadow:0 18px 45px -12px rgba(6,78,59,.35), 0 4px 14px rgba(15,23,42,.08); transition:transform .3s ease, box-shadow .3s ease; }
        #eventToast .et-card:hover{ transform:translateY(-3px); box-shadow:0 26px 55px -14px rgba(6,78,59,.45), 0 6px 18px rgba(15,23,42,.1); }

        /* ভেতরের অংশ একটার পর একটা ভেসে উঠবে */
        #eventToast .et-item{ opacity:0; transform:translateX(18px); transition:opacity .2s ease, transform .2s ease; }
        #eventToast.is-open .et-item{ opacity:1; transform:none; transition:opacity .5s ease, transform .6s cubic-bezier(.2,.9,.3,1); }
        #eventToast.is-open .et-item{ transition-delay:.25s; }
        #eventToast.is-open .et-open{ transition-delay:.38s; }

        #eventToast.is-open .et-icon i{ animation:et-ring 3.2s ease 1.1s infinite; }
        #eventToast.is-open .et-shine{ animation:et-shine 1.3s ease .7s 1 both; }
        #eventToast .et-arrow{ transition:transform .3s ease; }
        #eventToast .et-open:hover .et-arrow{ transform:translateX(5px); }

        @keyframes et-ring{ 0%,20%,100%{transform:rotate(0)} 4%{transform:rotate(-16deg)} 8%{transform:rotate(14deg)} 12%{transform:rotate(-9deg)} 16%{transform:rotate(6deg)} }
        @keyframes et-shine{ from{transform:translateX(-120%) skewX(-20deg)} to{transform:translateX(420%) skewX(-20deg)} }

        @media (prefers-reduced-motion:reduce){
            #eventToast, #eventToast.is-open{ transform:none; transition:opacity .3s ease, visibility 0s linear .3s; }
            #eventToast.is-open{ transition:opacity .3s ease; }
            #eventToast .et-item{ transform:none; }
            #eventToast.is-open .et-icon i, #eventToast.is-open .et-shine{ animation:none; }
        }
    </style>

    <div id="eventToast" role="status">
        <div class="et-card relative overflow-hidden rounded-2xl border border-emerald-100 bg-white">
            <div class="h-1 bg-gradient-to-r from-emerald-700 via-emerald-500 to-amber-400"></div>
            <span class="et-shine pointer-events-none absolute inset-y-0 left-0 z-10 w-1/4 bg-gradient-to-r from-transparent via-white to-transparent opacity-60" style="transform:translateX(-120%)"></span>

            <!-- উপরে: ক্যালেন্ডার, নাম ও ক্লোজ বাটন -->
            <div class="et-item flex items-center gap-2 px-2.5 py-2 sm:gap-3 sm:px-3 sm:py-2.5">
                <span class="et-icon flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-emerald-500 to-emerald-800 text-sm text-white shadow sm:h-11 sm:w-11 sm:text-lg">
                    <i class="fa-solid fa-calendar-days"></i>
                </span>

                <span class="flex min-w-0 flex-1 flex-col">
                    <span class="text-[13px] font-extrabold leading-tight text-gray-800 sm:text-lg">আসন্ন অনুষ্ঠান <small class="mt-0.5 text-[10px] font-medium leading-tight text-emerald-600 sm:text-xs">(Event)</small></span>
                </span>

                <button type="button" id="eventToastClose"
                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-gray-100 text-gray-500 transition duration-300 hover:rotate-90 hover:bg-red-500 hover:text-white sm:h-8 sm:w-8"
                    aria-label="বন্ধ করুন">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <!-- নিচে: পোস্টারের ছবি (ক্লিক করলে বড় পপআপ খুলবে) -->
            <button type="button" id="eventToastOpen" aria-haspopup="dialog"
                class="et-open et-item block w-full px-2 pb-2 text-center sm:px-3 sm:pb-3">
                <img src="<?= htmlspecialchars($event_poster, ENT_QUOTES, 'UTF-8') ?>"
                    alt="হিফজুল কুরআন প্রতিযোগিতার পোস্টার"
                    class="et-poster block w-full rounded-lg bg-gray-100 object-contain">

                <span class="mt-2 inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700 sm:text-xs">
                    বিস্তারিত / রেজিস্ট্রেশন করুন <i class="fa-solid fa-hand-pointer"></i>
                </span>
            </button>
        </div>
    </div>

    <!-- Event Popup Modal -->
    <div id="eventModal" class="fixed inset-0 z-[99999] hidden items-center justify-center bg-gray-950/90 backdrop-blur-md p-2 sm:p-5">
        <div class="relative flex max-h-[96vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl sm:rounded-3xl bg-white shadow-2xl">
            <!-- Header -->
            <div class="relative z-10 flex shrink-0 items-center justify-between border-b border-gray-100 bg-white px-4 py-3 sm:px-6">
                <div>
                    <h2 class="text-base font-extrabold text-gray-800 sm:text-xl">
                        <i class="fa-solid fa-calendar-days mr-2 text-emerald-600"></i>
                        আসন্ন অনুষ্ঠান
                    </h2>
                    <p class="mt-1 text-xs text-gray-500">
                        হিফজুল কুরআন প্রতিযোগিতা ও পাগড়ী প্রদান অনুষ্ঠান
                    </p>
                </div>

                <button type="button"
                    onclick="closeEventModal()"
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gray-100 text-gray-600 transition hover:bg-red-500 hover:text-white"
                    aria-label="Close Modal">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>


            <!-- Poster Viewer -->
            <div id="posterContainer"
                class="relative min-h-0 flex-1 overflow-auto bg-gray-100 p-2 sm:p-4"
                style="touch-action: pan-x pan-y;">
                <div id="posterWrapper" class="flex min-h-full items-start justify-center">
                    <img
                        id="eventPoster"
                        data-src="<?= htmlspecialchars($event_poster, ENT_QUOTES, 'UTF-8') ?>"
                        alt="হিফজুল কুরআন প্রতিযোগিতার পোস্টার"
                        draggable="false"
                        class="block h-auto w-auto max-w-full rounded-lg shadow-lg select-none"
                        style="transform: scale(1); transform-origin: top center;"
                    >
                </div>

                <!-- Loading -->
                <div id="posterLoading"
                    class="absolute inset-0 flex items-center justify-center bg-gray-100">
                    <div class="text-center">
                        <i class="fa-solid fa-spinner fa-spin text-3xl text-emerald-600"></i>
                        <p class="mt-3 text-sm text-gray-500">পোস্টার লোড হচ্ছে...</p>
                    </div>
                </div>

                <!-- Error -->
                <div id="posterError" class="absolute inset-0 hidden items-center justify-center bg-gray-100 p-5 text-center">
                    <div>
                        <i class="fa-solid fa-image text-5xl text-gray-400"></i>

                        <p class="mt-3 font-bold text-gray-700">
                            Poster Load করা যাচ্ছে না!
                        </p>

                        <p class="mt-2 text-sm text-gray-500">
                            Image path এবং file name চেক করুন।
                        </p>
                    </div>
                </div>
            </div>
            <!-- Footer -->
            <div class="relative z-10 shrink-0 border-t border-gray-100 bg-white p-3 sm:p-5">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <!-- Download -->
                    <a href="<?= htmlspecialchars($form_file, ENT_QUOTES, 'UTF-8') ?>"
                        download="আবেদন-ফর্ম.pdf"
                        class="group flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3.5 text-sm font-bold text-white shadow-md shadow-emerald-100 transition hover:-translate-y-0.5 hover:bg-emerald-700">

                        <i class="fa-solid fa-download transition group-hover:animate-bounce"></i>

                        আবেদন ফর্ম ডাউনলোড

                    </a>
                    <!-- Apply -->
                    <a href="<?= htmlspecialchars($apply_url, ENT_QUOTES, 'UTF-8') ?>"
                        class="group flex items-center justify-center gap-2 rounded-xl border-2 border-emerald-600 px-4 py-3.5 text-sm font-bold text-emerald-700 transition hover:-translate-y-0.5 hover:bg-emerald-600 hover:text-white">

                        অনলাইনে আবেদন করুন
                        <i class="fa-solid fa-arrow-up-right-from-square"></i>
                    </a>
                </div>
                <!-- <p class="mt-3 text-center text-xs text-gray-400">
                    <i class="fa-solid fa-hand-pointer mr-1"></i>
                    Poster-এ Double Click অথবা Mobile-এ Pinch করে Zoom করুন।
                </p> -->
            </div>
        </div>
    </div>

    <!-- Modal Script -->
    <script>

        (function () {
        const modal = document.getElementById('eventModal');
        const poster = document.getElementById('eventPoster');
        const container = document.getElementById('posterContainer');

        const loading = document.getElementById('posterLoading');
        const error = document.getElementById('posterError');

        if (!modal || !poster || !container) return;

        let zoom = 1;
        let lastTap = 0;
        let initialDistance = 0;
        let initialZoom = 1;

        let isDragging = false;
        let startX = 0;
        let startY = 0;
        let scrollLeft = 0;
        let scrollTop = 0;


        // Poster Loading Check
        poster.onload = function () {
            loading.classList.add('hidden');
            error.classList.add('hidden');
        };

        poster.onerror = function () {
            loading.classList.add('hidden');
            error.classList.remove('hidden');
            error.classList.add('flex');
        };


        // ===== ছোট নোটিফিকেশন =====
        const toast = document.getElementById('eventToast');
        const SNOOZE = 20 * 1000;   // বন্ধ করার ২০ সেকেন্ড পর আবার আসবে
        const KEY = 'eventToastHiddenUntil';
        let toastTimer;

        // body-র সরাসরি ভেতরে নেওয়া হলো, যাতে পেজের অন্য কোনো অংশ বা স্ক্রল এর উপর প্রভাব না ফেলে
        document.body.appendChild(toast);

        function showToast() {
            toast.classList.add('is-open');
        }

        function hideToast() {
            toast.classList.remove('is-open');
        }

        // নির্দিষ্ট সময় পরে নোটিফিকেশন দেখাবে
        function scheduleToast(delay) {
            clearTimeout(toastTimer);
            toastTimer = setTimeout(showToast, delay);
        }

        // বন্ধ করা হলে সময় মনে রাখবে, অন্য পেজে গেলে বা রিফ্রেশ করলেও ২০ সেকেন্ডের আগে আসবে না
        function snoozeToast() {
            hideToast();
            try { localStorage.setItem(KEY, Date.now() + SNOOZE); } catch (e) {}
            scheduleToast(SNOOZE);
        }

        function startToast() {
            let wait = 0;
            try { wait = Number(localStorage.getItem(KEY)) - Date.now(); } catch (e) {}
            scheduleToast(Math.min(Math.max(wait || 0, 800), SNOOZE));
        }

        document.getElementById('eventToastClose').addEventListener('click', snoozeToast);
        document.getElementById('eventToastOpen').addEventListener('click', openModal);


        // Open Modal
        function openModal() {
            clearTimeout(toastTimer);
            hideToast();

            if (!poster.getAttribute('src')) {
                poster.src = poster.dataset.src;
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }


        // Close Modal
        window.closeEventModal = function () {

            modal.classList.add('hidden');
            modal.classList.remove('flex');

            document.body.style.overflow = '';

            resetZoom();
            snoozeToast();
        };


        // Reset Zoom
        function resetZoom() {

            zoom = 1;

            poster.style.width = 'auto';
            poster.style.maxWidth = '100%';
            poster.style.transform = 'none';
            poster.style.cursor = 'zoom-in';

            container.scrollTo({
                top: 0,
                left: 0,
                behavior: 'instant'
            });

        }


        // Apply Zoom
        function applyZoom(value, x, y) {

            zoom = Math.min(Math.max(value, 1), 4);

            const width = poster.naturalWidth * zoom;
            const height = poster.naturalHeight * zoom;

            poster.style.maxWidth = 'none';
            poster.style.width = width + 'px';
            poster.style.transform = 'none';

            poster.style.cursor = zoom > 1 ? 'grab' : 'zoom-in';

        }


        // Double Click Zoom
        poster.addEventListener('dblclick', function (e) {

            e.preventDefault();

            if (zoom > 1) {
                resetZoom();
            } else {
                applyZoom(2);
            }

        });


        // Mobile Double Tap Zoom
        poster.addEventListener('touchend', function (e) {

            if (e.touches.length > 0) return;

            const now = Date.now();

            if (now - lastTap < 300) {

                if (zoom > 1) {
                    resetZoom();
                } else {
                    applyZoom(2);
                }

                lastTap = 0;

            } else {
                lastTap = now;
            }

        });


        // Pinch Zoom
        container.addEventListener('touchstart', function (e) {

            if (e.touches.length === 2) {

                initialDistance = Math.hypot(
                    e.touches[0].clientX - e.touches[1].clientX,
                    e.touches[0].clientY - e.touches[1].clientY
                );

                initialZoom = zoom;

            }

        }, { passive: true });


        container.addEventListener('touchmove', function (e) {

            if (e.touches.length === 2 && initialDistance > 0) {

                e.preventDefault();

                const distance = Math.hypot(
                    e.touches[0].clientX - e.touches[1].clientX,
                    e.touches[0].clientY - e.touches[1].clientY
                );

                const newZoom = initialZoom * (distance / initialDistance);

                applyZoom(newZoom);

            }

        }, { passive: false });


        container.addEventListener('touchend', function () {
            initialDistance = 0;
        });


        // Mouse Wheel Zoom
        container.addEventListener('wheel', function (e) {

            if (!e.ctrlKey) return;

            e.preventDefault();

            applyZoom(zoom + (e.deltaY < 0 ? 0.2 : -0.2));

        }, { passive: false });


        // Drag Poster
        poster.addEventListener('mousedown', function (e) {

            if (zoom <= 1) return;

            isDragging = true;

            startX = e.pageX;
            startY = e.pageY;

            scrollLeft = container.scrollLeft;
            scrollTop = container.scrollTop;

            poster.style.cursor = 'grabbing';

            e.preventDefault();

        });


        window.addEventListener('mousemove', function (e) {

            if (!isDragging) return;

            container.scrollLeft = scrollLeft - (e.pageX - startX);
            container.scrollTop = scrollTop - (e.pageY - startY);

        });


        window.addEventListener('mouseup', function () {

            isDragging = false;

            poster.style.cursor = zoom > 1 ? 'grab' : 'zoom-in';

        });


        // Outside Click Close
        modal.addEventListener('click', function (e) {

            if (e.target === modal) {
                closeEventModal();
            }

        });


        // Escape Key
        document.addEventListener('keydown', function (e) {

            if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                closeEventModal();
            }

        });


        // পেজ লোড শেষ হলে শুধু ছোট নোটিফিকেশন দেখাবে
        if (document.readyState === 'complete') {
            startToast();
        } else {
            window.addEventListener('load', startToast, { once: true });
        }
    })();
    </script>
<!-- home page popup modal end -->



<!-- Hero Section -->
<?php
$query = "SELECT * FROM hero_settings WHERE id = 1 LIMIT 1";
$result = mysqli_query($db, $query);

$hero_row = mysqli_fetch_assoc($result) ?? [];

$badge_text = $hero_row['badge_text'] ?? '';
$heading_title = $hero_row['heading_title'] ?? '';
$heading_highlight = $hero_row['heading_highlight'] ?? '';
$description = $hero_row['description'] ?? '';
$cta_primary_text = $hero_row['cta_primary_text'] ?? '';
$cta_secondary_text = $hero_row['cta_secondary_text'] ?? '';
$stat_1_number = $hero_row['stat_1_number'] ?? '0';
$stat_1_label = $hero_row['stat_1_label'] ?? '';
$stat_2_number = $hero_row['stat_2_number'] ?? '0';
$stat_2_label = $hero_row['stat_2_label'] ?? '';
$stat_3_number = $hero_row['stat_3_number'] ?? '0';
$stat_3_label = $hero_row['stat_3_label'] ?? '';
$stat_4_number = $hero_row['stat_4_number'] ?? '0';
$stat_4_label = $hero_row['stat_4_label'] ?? '';
?>
<section
    class="relative bg-gradient-to-r lg:px-10 px-4 from-blue-900 to-teal-950 text-white py-20 lg:py-32 overflow-hidden">
    <div
        class="absolute inset-0 opacity-20 bg-[url('https://images.unsplash.com/photo-1488521787991-ed7bbaae773c?auto=format&fit=crop&q=80&w=1200')] bg-cover bg-center">
    </div>
    <div class="container mx-auto px-4 relative z-10 grid md:grid-cols-2 gap-12 items-center lg:mt-[-60px]">
        <div class="space-y-6">
            <span
                class="bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 px-4 py-1.5 rounded-full text-sm font-semibold tracking-wider block w-fit">
                <?= htmlspecialchars($badge_text) ?>
            </span>
            <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold leading-tight">
                <?= htmlspecialchars($heading_title) ?> <br><span
                    class="text-emerald-400"><?= htmlspecialchars($heading_highlight) ?></span>
            </h1>
            <p class="text-gray-300 text-lg leading-relaxed">
                <?= htmlspecialchars($description) ?>
            </p>
            <div class="flex flex-wrap gap-4 pt-2">
                <a href="#projects"
                    class="bg-emerald-500 hover:bg-emerald-600 text-white font-bold px-8 py-3.5 rounded-xl shadow-lg transition duration-300 transform hover:-translate-y-0.5">
                    <?= htmlspecialchars($cta_primary_text) ?> <i class="fa-solid fa-arrow-right ml-2"></i>
                </a>
                <a href="#about"
                    class="bg-transparent border-2 border-white/40 hover:border-white hover:bg-white/10 text-white font-bold px-8 py-3.5 rounded-xl transition duration-300">
                    <?= htmlspecialchars($cta_secondary_text) ?>
                </a>
            </div>
        </div>
        <div
            class="bg-white/10 backdrop-blur-md border border-white/10 p-8 rounded-2xl grid grid-cols-2 gap-6 text-center shadow-2xl">
            <div class="p-4 bg-white/5 rounded-xl">
                <h3 class="text-3xl font-bold text-emerald-400">
                    <span class="counter" data-target="<?= htmlspecialchars($stat_1_number) ?>">০</span>+
                </h3>
                <p class="text-sm text-gray-300 mt-1"><?= htmlspecialchars($stat_1_label) ?></p>
            </div>

            <div class="p-4 bg-white/5 rounded-xl">
                <h3 class="text-3xl font-bold text-emerald-400">
                    <span class="counter" data-target="<?= htmlspecialchars($stat_2_number) ?>">০</span>+
                </h3>
                <p class="text-sm text-gray-300 mt-1"><?= htmlspecialchars($stat_2_label) ?></p>
            </div>

            <div class="p-4 bg-white/5 rounded-xl">
                <h3 class="text-3xl font-bold text-emerald-400">
                    <span class="counter" data-target="<?= htmlspecialchars($stat_3_number) ?>" data-suffix="%">০</span>
                </h3>
                <p class="text-sm text-gray-300 mt-1"><?= htmlspecialchars($stat_3_label) ?></p>
            </div>

            <div class="p-4 bg-white/5 rounded-xl">
                <h3 class="text-3xl font-bold text-emerald-400">
                    <span class="counter" data-target="<?= htmlspecialchars($stat_4_number) ?>">০</span>+
                </h3>
                <p class="text-sm text-gray-300 mt-1"><?= htmlspecialchars($stat_4_label) ?></p>
            </div>
        </div>
    </div>
</section>

<!-- চলমান কার্যক্রমসমূহ সেকশন (Horizontal Auto-Scroll Slider) -->
<section id="ongoing-activities" class="py-20 lg:px-10 px-4 bg-white overflow-hidden">
    <div class="container mx-auto px-4 relative">

        <!-- সেকশন হেডার -->
        <div class="text-center max-w-2xl mx-auto mb-16 space-y-3">
            <h2 class="text-2xl md:text-4xl font-bold text-gray-900">চলমান কিছু কার্যক্রমসমূহ</h2>
            <div class="h-1 w-20 bg-emerald-600 mx-auto rounded"></div>
            <p class="text-gray-600">আপনার যাকাত, সদকাহ কিংবা সাধারণ অনুদান পৌঁছে যাবে সঠিক মানুষের হাতে। নিচের
                যেকোনো ফান্ডে সরাসরি অংশ নিন।</p>
        </div>

        <!-- স্লাইডার কন্ট্রোল বাটন (Left & Right Arrows) -->
        <button id="slide-prev"
            class="absolute left-2 md:left-6 top-[55%] -translate-y-1/2 w-12 h-12 rounded-full bg-white shadow-md border border-gray-100 flex items-center justify-center text-emerald-600 hover:bg-emerald-50 transition z-10 focus:outline-none">
            <i class="fa-solid fa-chevron-left text-lg"></i>
        </button>
        <button id="slide-next"
            class="absolute right-2 md:right-6 top-[55%] -translate-y-1/2 w-12 h-12 rounded-full bg-white shadow-md border border-gray-100 flex items-center justify-center text-emerald-600 hover:bg-emerald-50 transition z-10 focus:outline-none">
            <i class="fa-solid fa-chevron-right text-lg"></i>
        </button>

        <!-- স্ক্রোলযোগ্য কন্টেইনার -->
        <div id="slider-container"
            class="flex overflow-x-auto gap-6 scroll-smooth snap-x snap-mandatory pb-6 px-4 no-scrollbar"
            style="scrollbar-width: none; -ms-overflow-style: none;">

            <?php
            $query = "SELECT * FROM activities WHERE status = 'active' ORDER BY id DESC";
            $result = mysqli_query($db, $query);

            if ($result && mysqli_num_rows($result) > 0) {
                while ($row = mysqli_fetch_assoc($result)) {

                    // ২. প্রতিটি কলামকে ভেরিয়েবলে সাজানো (XSS Protection সহ)
                    $id = (int) $row['id'];
                    $title = htmlspecialchars($row['title'] ?? '', ENT_QUOTES, 'UTF-8');
                    $badge_text = htmlspecialchars($row['badge_text'] ?? '', ENT_QUOTES, 'UTF-8');
                    $status = htmlspecialchars($row['status'] ?? 'active', ENT_QUOTES, 'UTF-8');
                    $description = htmlspecialchars($row['description'] ?? '', ENT_QUOTES, 'UTF-8');
                    $created_at = htmlspecialchars($row['created_at'] ?? '', ENT_QUOTES, 'UTF-8'); // যদি টেবিলে থাকে
            
                    // ৩. ইমেজের জন্য ডিফল্ট হ্যান্ডলিং
                    $raw_image = $row['image'] ?? '';
                    $image = (!empty($raw_image) && file_exists('admin/' . $raw_image))
                        ? htmlspecialchars('admin/' . $raw_image, ENT_QUOTES, 'UTF-8')
                        : 'admin/public/project_img/default.jpg'; // ডিফল্ট ছবি
            
                    // ৪. স্ট্যাটাস অনুযায়ী ব্যাজের রঙ/স্টাইল ভেরিয়েবল (ঐচ্ছিক UI সাজানোর জন্য)
                    $status_badge_class = ($status === 'active')
                        ? 'bg-emerald-100 text-emerald-700'
                        : 'bg-rose-100 text-rose-700';


                    ?>
                    <!-- কার্ড ১ -->
                    <div
                        class="min-w-[290px] mouse sm:min-w-[350px] md:min-w-[380px] max-w-[380px] bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden snap-start flex flex-col justify-between">
                        <div>
                            <div class="relative aspect-[4/3] overflow-hidden">
                                <img src="<?= $image ?>" alt="<?= $badge_text ?? '' ?>" class="w-full h-full object-cover">
                            </div>
                            <div class="p-6 space-y-3">
                                <div class="flex items-center space-x-1 space-x-reverse text-amber-600 text-sm font-medium">
                                    <i class="fa-solid fa-rocket text-xs mr-1"></i>
                                    <span><?= $badge_text ?? '' ?></span>
                                </div>
                                <h3 class="text-2xl font-bold text-slate-800">
                                    <?= htmlspecialchars($row['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </h3>
                                <p class="text-gray-500 text-base leading-relaxed">
                                    <?= htmlspecialchars(mb_strimwidth($description ?? '', 0, 100, '...'), ENT_QUOTES, 'UTF-8') ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    <?php
                } // while loop end
            } else {
                echo '<p class="text-gray-500 text-center w-full">কোনো কার্যক্রম পাওয়া যায়নি।</p>';
            }
            ?>
        </div>
    </div>
</section>

<!-- Running Fund -->
<section id="projects" class="py-20 lg:px-10 px-4 container mx-auto">
    <div class="text-center max-w-2xl mx-auto mb-16 space-y-3">
        <h2 class="text-2xl md:text-4xl font-bold text-gray-900">অনুদানের প্রধান খাতসমূহ</h2>
        <div class="h-1 w-20 bg-emerald-600 mx-auto rounded"></div>
        <p class="text-gray-600">আপনার যাকাত, সদকাহ কিংবা সাধারণ অনুদান পৌঁছে যাবে সঠিক মানুষের হাতে। নিচের যেকোনো
            ফান্ডে সরাসরি অংশ নিন।</p>
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-8">
        <!-- কার্ড ১ -->
        <?php
        $sql = mysqli_query($db, "SELECT * FROM donation_sectors WHERE status = 'active' ORDER BY id DESC");
        $row_count = mysqli_num_rows($sql);
        if ($row_count > 0) {
            while ($sector = mysqli_fetch_assoc($sql)) {
                $icon_class = htmlspecialchars($sector['icon_class'] ?? '', ENT_QUOTES, 'UTF-8');
                $title = htmlspecialchars($sector['title'] ?? '', ENT_QUOTES, 'UTF-8');
                $description = htmlspecialchars($sector['description'] ?? '', ENT_QUOTES, 'UTF-8');
                $button_text = htmlspecialchars($sector['button_text'] ?? '', ENT_QUOTES, 'UTF-8');
                $button_link = htmlspecialchars($sector['button_link'] ?? '', ENT_QUOTES, 'UTF-8');
                ?>
                <div
                    class="bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-xl transition duration-300 flex flex-col justify-between overflow-hidden group">
                    <div class="p-6 space-y-4">
                        <div
                            class="w-12 h-12 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center text-xl font-bold shadow-sm">
                            <i class="<?= $icon_class; ?>"></i>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900 group-hover:text-emerald-600 transition"><?= $title; ?></h3>
                        <p class="text-gray-600 text-sm leading-relaxed"><?= $description; ?></p>
                    </div>
                    <div class="p-6 pt-0">
                        <a href="donation.php"
                            class="w-full bg-emerald-50 text-emerald-700 hover:bg-emerald-600 hover:text-white font-bold py-2.5 rounded-xl transition duration-300 flex items-center justify-center space-x-2">
                            <span>অনুদানে শরীক হোন</span>
                        </a>
                    </div>
                </div>
            <?php }
        } else { ?>
            <p class="text-gray-500 align-center">কোন ডোনেশন সেক্টর নেই।</p>
        <?php } ?>
    </div>
</section>

<?php
// ডাটাবেস থেকে সেটিং তুলে আনা
$about_query = mysqli_query($db, "SELECT * FROM about_vision ORDER BY id ASC LIMIT 1");
$about_data = mysqli_fetch_assoc($about_query);

// ডাটাবেসে তথ্য না থাকলে ডিফল্ট ডাটা ফলব্যাক হিসেবে ব্যবহার হবে
$top_subtitle = !empty($about_data['top_subtitle']) ? $about_data['top_subtitle'] : 'আমাদের লক্ষ্য ও উদ্দেশ্য';
$main_title = !empty($about_data['main_title']) ? $about_data['main_title'] : 'একটি আদর্শ ও আত্মনির্ভরশীল সমাজ বিনির্মাণ';
$description = !empty($about_data['description']) ? $about_data['description'] : 'বিশ্বাস এডুকেশন ফাউন্ডেশন (Bishwas Education Foundation.) একটি সম্পূর্ণ অরাজনৈতিক ও জনকল্যাণমূলক সেবা সংস্থা। সমাজের অবহেলিত ও দরিদ্র শ্রেণির মানুষের মৌলিক চাহিদা পূরণ এবং তাদের কারিগরি শিক্ষার মাধ্যমে স্বাবলম্বী করে তোলাই আমাদের মূল ব্রত।';
$point_1 = !empty($about_data['point_1']) ? $about_data['point_1'] : 'স্বচ্ছ ও জবাবদিহিতামূলক তহবিল বণ্টন ব্যবস্থা।';
$point_2 = !empty($about_data['point_2']) ? $about_data['point_2'] : 'জ্ঞান, নৈতিকতা ও মানবিক মূল্যবোধের বিকাশ।';
$point_3 = !empty($about_data['point_3']) ? $about_data['point_3'] : 'দক্ষতা বৃদ্ধি ও বেকারত্ব দূরীকরণে প্রশিক্ষণ ইনস্টিটিউট।';
$quote_badge = !empty($about_data['quote_badge']) ? $about_data['quote_badge'] : '"মানব সেবাই ইসলামের মূল শিক্ষা।"';
$image_src = !empty($about_data['image']) ? $about_data['image'] : 'public/assets/gallery_img/img-1.jpg';
?>
<!-- About Me Section -->
<section id="about" class="bg-gray-100 lg:px-10 px-4 py-20">
    <div class="container mx-auto px-4 grid md:grid-cols-2 gap-12 items-center">
        <div class="relative">
            <img src="admin/<?= htmlspecialchars($image_src) ?>" alt="<?= htmlspecialchars($main_title) ?>"
                class="rounded-2xl shadow-xl w-full object-cover h-[400px]">
            <?php if (!empty($quote_badge)): ?>
                <div
                    class="absolute -bottom-6 -right-6 bg-emerald-600 text-white p-6 rounded-2xl hidden lg:block shadow-lg max-w-[250px]">
                    <p class="text-xl font-bold">" <?= htmlspecialchars($quote_badge) ?> "</p>
                </div>
            <?php endif; ?>
        </div>
        <div class="space-y-6">
            <div class="space-y-2">
                <h3 class="text-emerald-600 font-bold uppercase tracking-wider text-sm">
                    <?= htmlspecialchars($top_subtitle) ?>
                </h3>
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900">
                    <?= htmlspecialchars($main_title) ?>
                </h2>
            </div>
            <p class="text-gray-700 leading-relaxed">
                <?= nl2br(htmlspecialchars($description)) ?>
            </p>
            <ul class="space-y-3 font-medium text-gray-800">
                <?php if (!empty($point_1)): ?>
                    <li class="flex items-center space-x-3">
                        <i class="fa-solid fa-circle-check text-emerald-600"></i>
                        <span><?= htmlspecialchars($point_1) ?></span>
                    </li>
                <?php endif; ?>

                <?php if (!empty($point_2)): ?>
                    <li class="flex items-center space-x-3">
                        <i class="fa-solid fa-circle-check text-emerald-600"></i>
                        <span><?= htmlspecialchars($point_2) ?></span>
                    </li>
                <?php endif; ?>

                <?php if (!empty($point_3)): ?>
                    <li class="flex items-center space-x-3">
                        <i class="fa-solid fa-circle-check text-emerald-600"></i>
                        <span><?= htmlspecialchars($point_3) ?></span>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</section>

<?php
// ডাটাবেস থেকে Volunteer CTA সেটিংস নিয়ে আসা
$volunteer_cta_query = mysqli_query($db, "SELECT * FROM volunteer_cta_settings ORDER BY id ASC LIMIT 1");
$volunteer_cta_data = mysqli_fetch_assoc($volunteer_cta_query);

// ডাইনামিক ডাটা অথবা ফলব্যাক ডিফল্ট মান
$vol_title = $volunteer_cta_data['banner_title'] ?? 'আপনিও হতে পারেন আমাদের একজন গর্বিত ভলান্টিয়ার';
$vol_description = $volunteer_cta_data['banner_description'] ?? 'আপনার মেধা, সময় ও শ্রম দিয়ে মানবতার সেবায় অবদান রাখুন। দেশব্যাপী আমাদের বিভিন্ন সামাজিক ও ধর্মীয় উদ্যোগে স্বেচ্ছাসেবক হিসেবে কাজ করতে আজই নিবন্ধন করুন।';
$vol_button_text = $volunteer_cta_data['button_text'] ?? 'ভলান্টিয়ার হিসেবে যোগ দিন';
?>
<!-- Volunteer Section -->
<section id="volunteer" class="py-20 lg:px-10 px-4 bg-emerald-600 text-white text-center relative overflow-hidden">
    <div class="container mx-auto px-4 max-w-3xl space-y-6 relative z-10">
        <h2 class="text-3xl md:text-4xl font-bold"><?= htmlspecialchars($vol_title) ?></h2>
        <p class="text-emerald-100 text-lg leading-relaxed">
            <?= htmlspecialchars($vol_description) ?>
        </p>
        <div class="pt-4">
            <a href="volunteer_register.php"
                class="bg-white text-emerald-700 hover:bg-gray-100 font-bold px-8 py-3.5 rounded-xl shadow-lg transition duration-300 inline-flex items-center space-x-2">
                <i class="fa-solid fa-user-plus"></i>
                <span><?= htmlspecialchars($vol_button_text) ?></span>
            </a>
        </div>
    </div>
</section>

<!-- ফটো গ্যালারি সেকশন (Photo Gallery) -->
<section id="photo-gallery" class="py-20 lg:px-10 px-4 bg-gray-50">
    <div class="container mx-auto px-4">
        <!-- সেকশন হেডার -->
        <div class="text-center max-w-2xl mx-auto mb-16 space-y-3">
            <h2 class="text-3xl md:text-4xl font-bold text-gray-900">আমাদের কার্যক্রমের চিত্রশালা</h2>
            <div class="h-1 w-20 bg-emerald-600 mx-auto rounded"></div>
            <p class="text-gray-600">আমাদের বিভিন্ন প্রজেক্ট, ত্রাণ বিতরণ এবং মানবিক উদ্যোগের কিছু বাস্তব চিত্র নিচে
                তুলে ধরা হলো।</p>
        </div>

        <?php
        // ১. ডাটাবেস সংযোগ (যদি ফাইলে পূর্বে কানেক্ট না করা থাকে)
        // include 'database/db.php';
        
        // ২. একটিভ ছবিগুলো ডাটাবেস থেকে ফেচ করা
        $gallery_query = "SELECT * FROM galleries WHERE status = 'active' ORDER BY id DESC";
        $gallery_result = mysqli_query($db, $gallery_query);
        ?>

        <!-- গ্যালারি গ্রিড -->
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">

            <?php if ($gallery_result && mysqli_num_rows($gallery_result) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($gallery_result)): ?>
                    <?php
                    $img_src = !empty($row['image']) ? htmlspecialchars($row['image']) : 'admin/public/assets/gallery_img/default.jpg';
                    $caption = !empty($row['caption']) ? htmlspecialchars($row['caption']) : 'গ্যালারি ইমেজ';
                    ?>
                    <!-- ছবি আইটেম -->
                    <div class="gallery-item group relative overflow-hidden rounded-2xl bg-white shadow-sm border border-gray-100 aspect-[4/3] cursor-pointer"
                        data-src="admin/<?= $img_src ?>">
                        <img src="admin/<?= $img_src ?>" alt="<?= $caption ?>"
                            class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110">
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-span-full text-center py-8 text-slate-400">
                    কোনো ছবি পাওয়া যায়নি।
                </div>
            <?php endif; ?>

        </div>
    </div>
</section>

<!-- ফটো গ্যালারি লাইটবক্স মডাল (Pure Tailwind Lightbox Modal) -->
<div id="lightbox"
    class="fixed inset-0 z-50 pointer-events-none opacity-0 flex items-center justify-center bg-black/80 backdrop-blur-md transition-opacity duration-300">
    <!-- ক্লোজ বাটন -->
    <button id="lightbox-close"
        class="absolute top-6 right-6 text-white hover:text-emerald-400 text-3xl font-bold p-2 transition-colors z-50 focus:outline-none">
        &times;
    </button>

    <!-- ইমেজের নির্দিষ্ট সাইজের কন্টেইনার (Fixed Width & Height Box) -->
    <div id="lightbox-box"
        class="relative w-[90vw] max-w-3xl aspect-[16/9] transform scale-90 transition-transform duration-300">
        <img id="lightbox-img" class="w-full h-full object-cover rounded-2xl shadow-2xl border border-white/10" src=""
            alt="Popup Image">
    </div>
</div>

<?php
// ড্যাটাবেজ থেকে সর্বশেষ ৩টি অ্যাক্টিভ ব্লগ ফেচ করা
$blogs_query = "SELECT * FROM blogs WHERE status = 'active' ORDER BY id DESC LIMIT 6";
$blogs_result = mysqli_query($db, $blogs_query);
?>
<!-- Vlog/Blog Section -->
<section id="vlogs" class="py-20 lg:px-10 px-4 bg-white">
    <div class="container mx-auto px-4">
        <!-- সেকশন হেডার -->
        <div class="text-center max-w-2xl mx-auto mb-16 space-y-3">
            <h2 class="text-3xl md:text-4xl font-bold text-gray-900">আমাদের ব্লগসমূহ ও ডায়েরি</h2>
            <div class="h-1 w-20 bg-emerald-600 mx-auto rounded"></div>
            <p class="text-gray-600">আমাদের মাঠপর্যায়ের কাজের আপডেট, ডকুমেন্টারি এবং সচেতনতামূলক বিভিন্ন ভিডিও ও
                নিবন্ধগুলো নিচে দেখে নিন।</p>
        </div>

        <!-- ব্লগ গ্রিড লেআউট -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php if ($blogs_result && mysqli_num_rows($blogs_result) > 0): ?>
                <?php while ($blog = mysqli_fetch_assoc($blogs_result)):
                    // ইমেজের পাথ ফিল্টার
                    $image_src = !empty($blog['blog_image']) ? 'admin/' . htmlspecialchars($blog['blog_image']) : 'public/assets/gallery_img/8.jpg';
                    ?>
                    <!-- ডায়নামিক ব্লগ কার্ড -->
                    <div
                        class="bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col overflow-hidden group transform hover:-translate-y-1">

                        <!-- থাম্বনেইল ইমেজ -->
                        <div class="relative aspect-[16/9] overflow-hidden bg-gray-100">
                            <img src="<?= $image_src ?>" alt="<?= htmlspecialchars($blog['blog_title']) ?>"
                                class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                        </div>

                        <!-- কন্টেন্ট -->
                        <div class="p-6 flex-1 flex flex-col justify-between space-y-4">
                            <div class="space-y-2">
                                <div class="flex items-center space-x-2 text-xs font-semibold text-gray-400">
                                    <span class="bg-emerald-50 text-emerald-700 px-2.5 py-1 rounded-full">
                                        <?= htmlspecialchars($blog['category'] ?? 'ব্লগ') ?>
                                    </span>
                                    <span>•</span>
                                    <span><?= htmlspecialchars($blog['publish_date']) ?></span>
                                </div>
                                <h3
                                    class="text-xl font-bold text-gray-900 line-clamp-2 group-hover:text-emerald-600 transition">
                                    <?= htmlspecialchars($blog['blog_title']) ?>
                                </h3>
                                <?php
                                $desc = $blog['short_description'];

                                // literal "\r\n" text ke asol newline e convert kora
                                $desc = str_replace(['\r\n', '\n', '\r'], "\n", $desc);

                                // ekdom beshi faka line komiye dewa (3+ newline -> 2)
                                $desc = preg_replace("/\n{3,}/", "\n\n", trim($desc));
                                ?>
                                <p class="text-gray-600 text-sm line-clamp-3 leading-relaxed">
                                    <?= htmlspecialchars($desc) ?>
                                </p>
                            </div>

                            <a href="blog_details.php?id=<?= $blog['id'] ?>"
                                class="inline-flex items-center space-x-2 text-sm font-bold text-emerald-600 hover:text-emerald-700 transition pt-2">
                                <span>বিস্তারিত পড়ুন</span>
                                <i class="fa-solid fa-arrow-right text-xs"></i>
                            </a>
                        </div>

                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-span-full text-center py-12 text-gray-500">
                    বর্তমানে কোনো প্রকাশিত ব্লগ পাওয়া যায়নি।
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Contact Us -->
<section id="contact" class="py-20 lg:px-10 px-4 bg-white">
    <div class="container mx-auto px-4">
        <!-- সেকশন হেডার -->
        <div class="text-center max-w-2xl mx-auto mb-16 space-y-3">
            <h2 class="text-2xl md:text-4xl font-bold text-gray-900">আমাদের সাথে যোগাযোগ করুন</h2>
            <div class="h-1 w-20 bg-emerald-600 mx-auto rounded"></div>
            <p class="text-gray-600">আপনার যেকোনো জিজ্ঞাসা, পরামর্শ বা মতামতের জন্য আমাদের মেসেজ পাঠাতে পারেন।
                আমাদের প্রতিনিধি দ্রুত আপনার সাথে যোগাযোগ করবেন।</p>
        </div>

        <?php
        $connection = isset($db) ? $db : (isset($conn) ? $conn : null);
        $success_msg = "";
        $error_msg = "";

        if ($connection) {
            mysqli_set_charset($connection, "utf8mb4");

            // ১. ফর্ম সাবমিশন হ্যান্ডলিং
            if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_contact'])) {
                $name = trim($_POST['name'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $phone = trim($_POST['phone'] ?? '');
                $subject = trim($_POST['subject'] ?? '');
                $message = trim($_POST['message'] ?? '');

                if (!empty($name) && !empty($email) && !empty($phone) && !empty($subject) && !empty($message)) {
                    // Prepared Statement ব্যবহার করে ডাটাবেজে ডাটা ইনসার্ট
                    $stmt = mysqli_prepare($connection, "INSERT INTO contact_messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)");
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, "sssss", $name, $email, $phone, $subject, $message);
                        if (mysqli_stmt_execute($stmt)) {
                            $success_msg = "ধন্যবাদ <strong>" . htmlspecialchars($name) . "</strong>! আপনার বার্তাটি আমরা পেয়েছি। আমাদের প্রতিনিধি দ্রুত আপনার সাথে যোগাযোগ করবেন।";
                        } else {
                            $error_msg = "দুঃখিত, কোনো সমস্যা হয়েছে! বার্তা পাঠানো যায়নি।";
                        }
                        mysqli_stmt_close($stmt);
                    } else {
                        $error_msg = "ডাটাবেজ ক্যোয়ারিতে সমস্যা তৈরি হয়েছে!";
                    }
                } else {
                    $error_msg = "অনুগ্রহ করে ফর্মের সকল ঘর সঠিকভাবে পূরণ করুন।";
                }
            }

            // ২. ডাটাবেজ থেকে কনট্যাক্ট ইনফরমেশন ফেচ করা (ID = 1)
            $sql = "SELECT * FROM contact_settings WHERE id = 1 LIMIT 1";
            $result = mysqli_query($connection, $sql);
            $contact_data = ($result && mysqli_num_rows($result) > 0) ? mysqli_fetch_assoc($result) : null;
        }

        // ৩. ডাটা না পাওয়া গেলে ফলFallback ডিফল্ট ভ্যালু
        $office_address = $contact_data['office_address'] ?? '১/জি/১০/১, মীরবাগ হাতিরঝিল, নতুন রাস্তা, ৩ নং লেন, ঢাকা-১২১৭, বাংলাদেশ';
        $phone_number = $contact_data['phone_number'] ?? '+৮৮০ ১৭১৫-৪৮২৩৬৩';
        $email_address = $contact_data['email_address'] ?? 'info@bishwas.org';
        $google_map_url = $contact_data['google_map_url'] ?? 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d241.79815276802313!2d90.4128057552314!3d23.76047066860609!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3755b9e214dcf989%3A0x38ba85b6e6cbed80!2sBag%20Abdul!5e0!3m2!1sen!2sbd!4v1784616353959!5m2!1sen!2sbd';
        ?>

        <div class="grid lg:grid-cols-3 gap-10 items-start">
            <!-- বাম পাশ: যোগাযোগের তথ্য -->
            <div class="lg:col-span-1 space-y-6">
                <!-- কার্যালয়ের ঠিকানা -->
                <div class="bg-gray-50 border border-gray-100 p-6 rounded-2xl flex items-start gap-4">
                    <div
                        class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center text-xl shrink-0">
                        <i class="fa-solid fa-location-dot"></i>
                    </div>
                    <div class="space-y-1">
                        <h4 class="text-lg font-bold text-gray-900">কার্যালয়ের ঠিকানা</h4>
                        <p class="text-gray-600 text-sm leading-relaxed">
                            <?php echo htmlspecialchars($office_address); ?>
                        </p>
                    </div>
                </div>

                <!-- সরাসরি ফোন করুন -->
                <div class="bg-gray-50 border border-gray-100 p-6 rounded-2xl flex items-start gap-4">
                    <div
                        class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center text-xl shrink-0">
                        <i class="fa-solid fa-phone"></i>
                    </div>
                    <div class="space-y-1">
                        <h4 class="text-lg font-bold text-gray-900">সরাসরি ফোন করুন</h4>
                        <p class="text-gray-600 text-sm">
                            <a href="tel:<?php echo htmlspecialchars($phone_number); ?>"
                                class="hover:text-emerald-600 transition-colors">
                                <?php echo htmlspecialchars($phone_number); ?>
                            </a>
                        </p>
                    </div>
                </div>

                <!-- ইমেইল করুন -->
                <div class="bg-gray-50 border border-gray-100 p-6 rounded-2xl flex items-start gap-4">
                    <div
                        class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center text-xl shrink-0">
                        <i class="fa-solid fa-envelope"></i>
                    </div>
                    <div class="space-y-1">
                        <h4 class="text-lg font-bold text-gray-900">ইমেইল করুন</h4>
                        <p class="text-gray-600 text-sm">
                            <a href="mailto:<?php echo htmlspecialchars($email_address); ?>"
                                class="hover:text-emerald-600 transition-colors">
                                <?php echo htmlspecialchars($email_address); ?>
                            </a>
                        </p>
                    </div>
                </div>

                <!-- গুগল ম্যাপ (Dynamic Embed Source) -->
                <div
                    class="bg-gray-100 rounded-2xl h-48 overflow-hidden relative shadow-inner border border-gray-200 group">
                    <div
                        class="absolute inset-0 bg-emerald-950/10 z-10 pointer-events-none group-hover:bg-transparent transition duration-300">
                    </div>
                    <iframe class="w-full h-full border-0" src="<?php echo htmlspecialchars($google_map_url); ?>"
                        width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                </div>
            </div>

            <!-- ডান পাশ: কন্টাক্ট ফর্ম -->
            <div class="lg:col-span-2 bg-gray-50 border border-gray-100 p-8 rounded-3xl shadow-sm">

                <!-- সাফল্যের মেসেজ প্রদর্শন -->
                <?php if (!empty($success_msg)): ?>
                    <div
                        class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center gap-3">
                        <i class="fa-solid fa-circle-check text-2xl text-emerald-600"></i>
                        <div><?php echo $success_msg; ?></div>
                    </div>
                <?php endif; ?>

                <!-- এরর মেসেজ প্রদর্শন (যদি থাকে) -->
                <?php if (!empty($error_msg)): ?>
                    <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 flex items-center gap-3">
                        <i class="fa-solid fa-circle-exclamation text-2xl text-red-600"></i>
                        <div><?php echo $error_msg; ?></div>
                    </div>
                <?php endif; ?>

                <form action="#contact" method="POST" class="space-y-6">
                    <div class="grid sm:grid-cols-2 gap-6">
                        <!-- নাম -->
                        <div class="space-y-2">
                            <label for="name" class="text-sm font-semibold text-gray-700">আপনার পুরো নাম</label>
                            <input type="text" id="name" name="name" placeholder="যেমন: বিল্লাল হোসেন" required
                                class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition bg-white">
                        </div>
                        <!-- ইমেইল -->
                        <div class="space-y-2">
                            <label for="email" class="text-sm font-semibold text-gray-700">ইমেইল ঠিকানা</label>
                            <input type="email" id="email" name="email" placeholder="example@mail.com" required
                                class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition bg-white">
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-6">
                        <!-- ফোন নাম্বার -->
                        <div class="space-y-2">
                            <label for="phone" class="text-sm font-semibold text-gray-700">ফোন নাম্বার</label>
                            <input type="tel" id="phone" name="phone" placeholder="০১৬XXXXXXXX" required
                                class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition bg-white">
                        </div>
                        <!-- বিষয় -->
                        <div class="space-y-2">
                            <label for="subject" class="text-sm font-semibold text-gray-700">যোগাযোগের বিষয়</label>
                            <select id="subject" name="subject" required
                                class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition bg-white text-gray-600">
                                <option value="" disabled selected>একটি বিষয় নির্বাচন করুন</option>
                                <option value="donation">অনুদান সংক্রান্ত</option>
                                <option value="zakat">যাকাত ফান্ড</option>
                                <option value="volunteer">ভলান্টিয়ার হতে চাই</option>
                                <option value="other">অন্যান্য জিজ্ঞাসা</option>
                            </select>
                        </div>
                    </div>

                    <!-- মেসেজ বক্স -->
                    <div class="space-y-2">
                        <label for="message" class="text-sm font-semibold text-gray-700">আপনার বার্তা লিখুন</label>
                        <textarea id="message" name="message" rows="7" placeholder="এখানে বিস্তারিত লিখুন..." required
                            class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition bg-white resize-none"></textarea>
                    </div>

                    <!-- সাবমিট বাটন -->
                    <button type="submit" name="submit_contact"
                        class="w-full sm:w-auto bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-8 py-3.5 rounded-xl shadow-md hover:shadow-lg transition duration-300 flex items-center justify-center space-x-2 transform hover:-translate-y-0.5">
                        <i class="fa-solid fa-paper-plane"></i>
                        <span>মেসেজ পাঠান</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>

<?php include 'include/footer.php'; ?>