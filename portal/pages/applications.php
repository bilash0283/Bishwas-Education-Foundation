<?php
/* ==========================================================
   applications.php  (single file)
   হিফজ প্রতিযোগিতার আবেদন: List + Live search + View / Edit / Delete + Pagination + Excel Export

   PERMISSION (events.php এর মতোই):
   - Admin / Executive Member : view + edit + delete + export
   - Volunteer                : view + edit + export
   - Others (login করা)       : view only
   ========================================================== */

if (session_status() === PHP_SESSION_NONE) { @session_start(); }

// login ছাড়া ঢুকতে পারবে না
if (!isset($_SESSION['user_type'])) {
    if (!headers_sent()) { header('Location: index.php?page=dashboard'); }
    exit;
}

if (!isset($db)) { ob_start(); include 'include/header.php'; ob_end_clean(); }

if (!@mysqli_set_charset($db, "utf8mb4")) { @mysqli_set_charset($db, "utf8"); }

/* ---------- Role ---------- */
$me = 0;
foreach (['user_id', 'id', 'uid', 'member_id'] as $sk) {
    if (isset($_SESSION[$sk]) && (int) $_SESSION[$sk] > 0) { $me = (int) $_SESSION[$sk]; break; }
}
$utype = (string) $_SESSION['user_type'];
if ($me > 0) {
    $ures = mysqli_query($db, "SELECT user_type FROM users WHERE id = " . $me . " LIMIT 1");
    if ($ures && ($ur = mysqli_fetch_row($ures))) { $utype = $ur[0]; }
}
$isAdmin   = ($utype === 'Admin' || $utype === 'Executive Member');
$isVol     = in_array($utype, ['Executive Member', 'Executive'], true);
$canEdit   = ($isAdmin || $isVol);
$canDelete = $isAdmin;
$canExport = $canEdit;   // সবাইকে export দিতে চাইলে লিখুন: $canExport = true;
$canView   = true;   // শুধু Admin ও Volunteer দেখতে পারবে চাইলে লিখুন: $canView = $canEdit;

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = function_exists('random_bytes') ? bin2hex(random_bytes(16)) : md5(uniqid((string) mt_rand(), true));
}

/* ---------- Helper ---------- */
$fields = [
    'participant_name'      => 'প্রতিযোগীর নাম',
    'father_name'           => 'পিতার নাম',
    'mother_name'           => 'মাতার নাম',
    'date_of_birth'         => 'জন্মতারিখ',
    'address'               => 'ঠিকানা',
    'institution_name'      => 'প্রতিষ্ঠানের নাম',
    'bkash_number'          => 'বিকাশ নাম্বার',
    'authority_name'        => 'কর্তৃপক্ষের নাম',
    'authority_mobile'      => 'কর্তৃপক্ষের মোবাইল',
    'authority_signature'   => 'কর্তৃপক্ষের স্বাক্ষর',
    'participant_signature' => 'প্রতিযোগীর স্বাক্ষর',
];
$per_opts = [10, 25, 50, 100];

function hz_json($arr) {
    while (ob_get_level()) { ob_end_clean(); }
    if (!headers_sent()) { header('Content-Type: text/plain; charset=utf-8'); }
    echo '<<HZ_START>>' . json_encode($arr, JSON_UNESCAPED_UNICODE) . '<<HZ_END>>';
    exit;
}

function hz_q($db, $sql, $params = []) {
    $st = mysqli_prepare($db, $sql);
    if (!$st) { throw new Exception('SQL error: ' . mysqli_error($db)); }
    if ($params) {
        $refs = [];
        foreach ($params as $k => $v) { $refs[$k] = &$params[$k]; }
        array_unshift($refs, str_repeat('s', count($params)));
        array_unshift($refs, $st);
        call_user_func_array('mysqli_stmt_bind_param', $refs);
    }
    if (!mysqli_stmt_execute($st)) { throw new Exception('SQL error: ' . mysqli_stmt_error($st), mysqli_stmt_errno($st)); }
    return $st;
}

// mysqlnd না থাকলেও চলবে
function hz_all($st) {
    $out = [];
    if (function_exists('mysqli_stmt_get_result')) {
        $res = mysqli_stmt_get_result($st);
        while ($res && ($r = mysqli_fetch_assoc($res))) { $out[] = $r; }
        return $out;
    }
    mysqli_stmt_store_result($st);
    $meta = mysqli_stmt_result_metadata($st);
    $row = [];
    $bind = [$st];
    while ($meta && ($f = mysqli_fetch_field($meta))) { $bind[] = &$row[$f->name]; }
    call_user_func_array('mysqli_stmt_bind_result', $bind);
    while (mysqli_stmt_fetch($st)) {
        $copy = [];
        foreach ($row as $k => $v) { $copy[$k] = $v; }
        $out[] = $copy;
    }
    return $out;
}

function hz_en($v) { return str_replace(['০','১','২','৩','৪','৫','৬','৭','৮','৯'], range(0, 9), $v); }
function hz_phone($v) { return preg_replace('/^\+?88(?=01)/', '', preg_replace('/[\s\-]/', '', hz_en($v))); }
function hz_in($source, $key) { return isset($source[$key]) && is_string($source[$key]) ? trim($source[$key]) : ''; }

/* ---------- Excel (.xlsx) তৈরি, কোনো library লাগে না ---------- */
function hz_xml($v) {
    $v = (string) preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $v);
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

// সব লেখা text হিসেবে যায়, তাই ফোন নাম্বারের শুরুর 0 থাকে এবং কোনো formula চলে না
function hz_cell($ref, $value, $style) {
    return '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . hz_xml($value) . '</t></is></c>';
}

function hz_xlsx($headers, $widths, $rows) {
    $cols = '';
    $head = '';
    foreach ($headers as $i => $label) {
        $n = $i + 1;
        $cols .= '<col min="' . $n . '" max="' . $n . '" width="' . $widths[$i] . '" customWidth="1"/>';
        $head .= hz_cell(chr(65 + $i) . '1', $label, 1);
    }
    $data = '<row r="1">' . $head . '</row>';
    $r = 1;
    foreach ($rows as $row) {
        $r++;
        $data .= '<row r="' . $r . '">';
        foreach (array_values($row) as $i => $value) {
            $ref = chr(65 + $i) . $r;
            // প্রথম কলাম (আবেদন নং) সংখ্যা, যাতে Excel এ ঠিকমতো sort হয়
            $data .= $i === 0 ? '<c r="' . $ref . '" s="2"><v>' . (int) $value . '</v></c>' : hz_cell($ref, $value, 2);
        }
        $data .= '</row>';
    }
    $last = chr(64 + count($headers)) . $r;

    $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?' . '>';
    $main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    $pkg = 'http://schemas.openxmlformats.org/package/2006/relationships';
    $type = 'application/vnd.openxmlformats-officedocument.spreadsheetml.';
    $border = '<border><left style="thin"/><right style="thin"/><top style="thin"/><bottom style="thin"/><diagonal/></border>';

    $files = [
        '[Content_Types].xml' => '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="' . $type . 'sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="' . $type . 'worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="' . $type . 'styles+xml"/>'
            . '</Types>',
        '_rels/.rels' => '<Relationships xmlns="' . $pkg . '">'
            . '<Relationship Id="rId1" Type="' . $rel . '/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>',
        'xl/workbook.xml' => '<workbook xmlns="' . $main . '" xmlns:r="' . $rel . '">'
            . '<sheets><sheet name="Applications" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/_rels/workbook.xml.rels' => '<Relationships xmlns="' . $pkg . '">'
            . '<Relationship Id="rId1" Type="' . $rel . '/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="' . $rel . '/styles" Target="styles.xml"/>'
            . '</Relationships>',
        'xl/styles.xml' => '<styleSheet xmlns="' . $main . '">'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF059669"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>' . $border . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf></cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>',
        'xl/worksheets/sheet1.xml' => '<worksheet xmlns="' . $main . '">'
            . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="15"/>'
            . '<cols>' . $cols . '</cols><sheetData>' . $data . '</sheetData>'
            . '<autoFilter ref="A1:' . $last . '"/>'
            . '<pageMargins left="0.3" right="0.3" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
            . '<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            . '</worksheet>',
    ];

    $tmp = tempnam(sys_get_temp_dir(), 'hz');
    $zip = new ZipArchive();
    if ($tmp === false || $zip->open($tmp, ZipArchive::OVERWRITE) !== true) { throw new Exception('Excel file তৈরি করা যায়নি।'); }
    foreach ($files as $name => $content) { $zip->addFromString($name, $xml . $content); }
    $zip->close();
    $binary = file_get_contents($tmp);
    @unlink($tmp);
    return $binary;
}

/* ==========================================================
   AJAX HANDLER (?act=list / export / save / delete)
   ========================================================== */
$act = hz_in($_GET, 'act');
if ($act !== '') {
    try {
        if (!$canView) { hz_json(['ok' => false, 'msg' => 'আপনার এই তথ্য দেখার অনুমতি নেই।']); }

        if ($act !== 'list' && $act !== 'export') {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals($_SESSION['csrf'], hz_in($_POST, 'csrf'))) {
                hz_json(['ok' => false, 'msg' => 'Invalid session. পেজ রিলোড করুন।']);
            }
        }

        /* ----- LIST + SEARCH + EXPORT ----- */
        if ($act === 'list' || $act === 'export') {
            $q   = hz_in($_GET, 'q');
            $by  = hz_in($_GET, 'by');
            $per = (int) hz_in($_GET, 'per');
            if (!in_array($per, $per_opts, true)) { $per = 10; }
            $pg  = max(1, (int) hz_in($_GET, 'pg'));

            $groups = [
                'name'        => ['participant_name', 'father_name', 'mother_name', 'authority_name'],
                'phone'       => ['bkash_number', 'authority_mobile'],
                'institution' => ['institution_name'],
            ];
            $columns = isset($groups[$by]) ? $groups[$by] : array_merge($groups['name'], $groups['phone'], $groups['institution'], ['address']);

            $term = trim(preg_replace('/\s+/u', ' ', $q));
            if (preg_match('/^\+?[\d\s\-]+$/', hz_en($term))) { $term = hz_phone($term); }
            $words = array_slice(preg_split('/\s+/u', $term, -1, PREG_SPLIT_NO_EMPTY), 0, 6);

            $where = [];
            $params = [];
            foreach ($words as $word) {
                $or = [];
                foreach ($columns as $col) {
                    $value = in_array($col, $groups['phone'], true) ? hz_phone($word) : $word;
                    $or[] = "$col LIKE ?";
                    $params[] = '%' . addcslashes($value, '%_\\') . '%';
                }
                $number = ltrim(hz_en($word), '#');
                if (!isset($groups[$by]) && ctype_digit($number)) { $or[] = 'id = ?'; $params[] = $number; }
                $where[] = '(' . implode(' OR ', $or) . ')';
            }
            $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';

            /* ----- EXPORT: search filter অনুযায়ী সব page এর ডাটা ----- */
            if ($act === 'export') {
                if (!$canExport) { hz_json(['ok' => false, 'msg' => 'আপনার export করার অনুমতি নেই।']); }
                if (!class_exists('ZipArchive')) { hz_json(['ok' => false, 'msg' => 'সার্ভারে PHP zip extension চালু নেই।']); }

                $select = implode(', ', array_merge(['id'], array_keys($fields), ['created_at']));
                $rows = hz_all(hz_q($db, "SELECT $select FROM hifz_applications$w ORDER BY id ASC", $params));
                if (!$rows) { hz_json(['ok' => false, 'msg' => 'Export করার মতো কোনো আবেদন নেই।']); }

                $headers = array_merge(['আবেদন নং'], array_values($fields), ['জমার সময়']);
                $widths  = [10, 24, 22, 22, 14, 34, 30, 16, 22, 18, 22, 22, 20];
                hz_json(['ok' => true,
                         'file' => base64_encode(hz_xlsx($headers, $widths, $rows)),
                         'name' => 'hifz_applications_' . date('Y-m-d') . '.xlsx',
                         'msg'  => count($rows) . ' টি আবেদন export হয়েছে।']);
            }

            $count = hz_all(hz_q($db, "SELECT COUNT(*) AS c FROM hifz_applications$w", $params));
            $total = (int) $count[0]['c'];
            $pages = max(1, (int) ceil($total / $per));
            $pg = min($pg, $pages);
            $offset = ($pg - 1) * $per;
            $rows = hz_all(hz_q($db, "SELECT * FROM hifz_applications$w ORDER BY id DESC LIMIT $per OFFSET $offset", $params));

            $stats = hz_all(hz_q($db, "SELECT COUNT(*) AS total, COALESCE(SUM(DATE(created_at) = CURDATE()), 0) AS today, COUNT(DISTINCT institution_name) AS institutions FROM hifz_applications"));

            hz_json(['ok' => true, 'rows' => $rows, 'total' => $total, 'page' => $pg, 'pages' => $pages,
                     'from' => $total ? $offset + 1 : 0, 'to' => $offset + count($rows), 'stats' => $stats[0]]);
        }

        $id = (int) hz_in($_POST, 'id');
        if ($id < 1) { hz_json(['ok' => false, 'msg' => 'আবেদনটি পাওয়া যায়নি।']); }

        /* ----- DELETE ----- */
        if ($act === 'delete') {
            if (!$canDelete) { hz_json(['ok' => false, 'msg' => 'শুধু Admin ডিলিট করতে পারবে।']); }
            hz_q($db, "DELETE FROM hifz_applications WHERE id = ?", [$id]);
            hz_json(['ok' => true, 'msg' => "আবেদন নং $id ডিলিট করা হয়েছে।"]);
        }

        /* ----- UPDATE ----- */
        if ($act === 'save') {
            if (!$canEdit) { hz_json(['ok' => false, 'msg' => 'আপনার এডিট করার অনুমতি নেই।']); }
            $data = [];
            foreach ($fields as $key => $label) {
                $data[$key] = hz_in($_POST, $key);
                if ($data[$key] === '') { hz_json(['ok' => false, 'msg' => "$label খালি রাখা যাবে না।"]); }
            }
            foreach (['bkash_number', 'authority_mobile'] as $key) {
                $data[$key] = hz_phone($data[$key]);
                if (!preg_match('/^01[3-9]\d{8}$/', $data[$key])) { hz_json(['ok' => false, 'msg' => $fields[$key] . ' সঠিক নয় (১১ ডিজিট)।']); }
            }
            $dob = DateTime::createFromFormat('!Y-m-d', $data['date_of_birth']);
            if (!$dob || $dob->format('Y-m-d') !== $data['date_of_birth'] || $dob > new DateTime('today')) {
                hz_json(['ok' => false, 'msg' => 'সঠিক জন্মতারিখ দিন।']);
            }
            $set = [];
            foreach (array_keys($data) as $key) { $set[] = "$key = ?"; }
            $params = array_values($data);
            $params[] = $id;
            hz_q($db, "UPDATE hifz_applications SET " . implode(', ', $set) . " WHERE id = ?", $params);
            hz_json(['ok' => true, 'msg' => "আবেদন নং $id আপডেট হয়েছে।"]);
        }

        hz_json(['ok' => false, 'msg' => 'Unknown action']);
    } catch (Throwable $e) {
        if ((int) $e->getCode() === 1062) { hz_json(['ok' => false, 'msg' => 'এই প্রতিযোগীর আরেকটি আবেদন আগে থেকেই আছে।']); }
        error_log('Applications: ' . $e->getMessage());
        hz_json(['ok' => false, 'msg' => 'কাজটি সম্পন্ন হয়নি। আবার চেষ্টা করুন।']);
    }
}

$inp = 'w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10';
$lbl = 'block text-[11px] font-bold uppercase text-slate-500 mb-1';
?>

<section class="page-content space-y-5">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl sm:text-2xl font-bold text-slate-800 tracking-tight">Application Management</h2>
            <p class="text-xs text-slate-500 mt-0.5">হিফজুল কুরআন প্রতিযোগিতার আবেদনসমূহ</p>
        </div>
        <?php if ($canExport) { ?>
            <button type="button" id="hzExport" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white rounded-xl text-xs font-semibold">
                <i class="fa-solid fa-file-excel mr-1.5"></i>Export Excel
            </button>
        <?php } ?>
        <?php if (!$canEdit) { ?>
            <span class="px-3 py-2 rounded-xl bg-slate-100 text-slate-500 text-[11px] font-bold"><i class="fa-solid fa-eye mr-1.5"></i>View only</span>
        <?php } ?>
    </div>

    <!-- Stats কার্ড -->
    <div class="grid grid-cols-3 gap-3 sm:gap-4">
        <?php
        $cards = [
            ['total',        'মোট আবেদন',  'bg-slate-50 text-slate-600',     'fa-file-lines'],
            ['today',        'আজকের আবেদন', 'bg-emerald-50 text-emerald-600', 'fa-calendar-day'],
            ['institutions', 'প্রতিষ্ঠান',     'bg-violet-50 text-violet-600',   'fa-school'],
        ];
        foreach ($cards as $c) { ?>
            <div class="p-3 sm:p-5 bg-white rounded-2xl ring-1 ring-slate-200/80 shadow-xs flex flex-col sm:flex-row items-center gap-2 sm:gap-3 text-center sm:text-left">
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl <?php echo $c[2]; ?> flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid <?php echo $c[3]; ?>"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold text-slate-400 uppercase"><?php echo $c[1]; ?></p>
                    <h3 class="text-xl sm:text-2xl font-bold text-slate-800" data-hzstat="<?php echo $c[0]; ?>">0</h3>
                </div>
            </div>
        <?php } ?>
    </div>

    <!-- সার্চ -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4 space-y-3">
        <div class="grid grid-cols-2 md:grid-cols-12 gap-3">
            <div class="col-span-2 md:col-span-6 relative">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input type="text" id="hzSearch" placeholder="নাম, ফোন নাম্বার বা প্রতিষ্ঠান লিখুন..."
                    class="w-full pl-9 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-emerald-500">
            </div>
            <select id="hzBy" class="md:col-span-2 <?php echo $inp; ?>">
                <option value="all">সব কিছু</option>
                <option value="name">নাম</option>
                <option value="phone">ফোন নাম্বার</option>
                <option value="institution">প্রতিষ্ঠান</option>
            </select>
            <select id="hzPer" class="md:col-span-2 <?php echo $inp; ?>">
                <?php foreach ($per_opts as $n) { echo '<option value="' . $n . '">' . $n . ' / page</option>'; } ?>
            </select>
            <button type="button" id="hzBtn" class="col-span-2 md:col-span-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-semibold">
                <i class="fa-solid fa-magnifying-glass mr-1.5"></i>Search
            </button>
        </div>
        <button type="button" id="hzClear" class="hidden px-3 py-2 border border-rose-200 text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-xl text-xs font-semibold">
            <i class="fa-solid fa-filter-circle-xmark mr-1.5"></i>Remove Filter
        </button>
    </div>

    <!-- টেবিল -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="hidden md:table-header-group bg-slate-900 text-white uppercase text-[10px]">
                <tr>
                    <th class="px-4 py-3">নং</th>
                    <th class="px-4 py-3">প্রতিযোগী</th>
                    <th class="px-4 py-3">প্রতিষ্ঠান</th>
                    <th class="px-4 py-3">ফোন</th>
                    <th class="px-4 py-3">তারিখ</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody id="hzBody" class="block md:table-row-group divide-y divide-slate-100"></tbody>
        </table>
    </div>

    <div class="flex flex-col sm:flex-row items-center justify-between gap-3">
        <span id="hzInfo" class="text-xs text-slate-500"></span>
        <div id="hzPager" class="flex items-center gap-1 flex-wrap justify-center"></div>
    </div>
</section>

<!-- ========== একটি মডাল: View / Edit / Delete ========== -->
<div id="hzModal" class="fixed inset-0 bg-slate-900/60 hidden items-end sm:items-center justify-center sm:p-4 z-50" role="dialog" aria-modal="true">
    <div class="bg-white w-full sm:max-w-2xl max-h-[94vh] flex flex-col rounded-t-3xl sm:rounded-2xl shadow-2xl overflow-hidden">
        <div class="p-4 sm:p-5 bg-slate-900 text-white flex justify-between items-center shrink-0">
            <h3 class="font-bold text-sm"><i id="hzIcon" class="fa-solid fa-eye text-emerald-400 mr-2"></i><span id="hzTitle"></span></h3>
            <button type="button" data-hzclose class="text-slate-400 hover:text-white p-1" aria-label="বন্ধ করুন"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>

        <form id="hzForm" class="flex flex-col min-h-0" autocomplete="off">
            <input type="hidden" name="id" id="hzId">
            <div class="p-4 sm:p-6 overflow-y-auto">
                <dl id="hzView" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <?php foreach ($fields + ['created_at' => 'জমার সময়'] as $key => $label) { ?>
                        <div class="rounded-xl bg-slate-50 p-3">
                            <dt class="<?php echo $lbl; ?>"><?php echo $label; ?></dt>
                            <dd class="text-sm font-semibold text-slate-800 break-words" data-hzview="<?php echo $key; ?>"></dd>
                        </div>
                    <?php } ?>
                </dl>

                <fieldset id="hzEdit" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <?php foreach ($fields as $key => $label) { ?>
                        <label class="block">
                            <span class="<?php echo $lbl; ?>"><?php echo $label; ?> *</span>
                            <input type="<?php echo $key === 'date_of_birth' ? 'date' : 'text'; ?>" name="<?php echo $key; ?>" required class="<?php echo $inp; ?>">
                        </label>
                    <?php } ?>
                </fieldset>

                <div id="hzDelete" class="text-center space-y-3 py-4">
                    <div class="w-14 h-14 mx-auto rounded-full bg-rose-50 text-rose-600 flex items-center justify-center text-2xl"><i class="fa-solid fa-triangle-exclamation"></i></div>
                    <p class="text-sm text-slate-600"><b id="hzDelName" class="text-slate-900"></b> এর আবেদনটি স্থায়ীভাবে মুছে যাবে।</p>
                </div>
            </div>
            <div class="flex gap-2 justify-end p-4 border-t border-slate-100 shrink-0">
                <button type="button" data-hzclose class="px-4 py-2.5 border border-slate-200 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50">Cancel</button>
                <button type="submit" id="hzSubmit" class="px-5 py-2.5 text-white rounded-xl text-xs font-semibold"></button>
            </div>
        </form>
    </div>
</div>

<div id="hzToast" class="hidden"></div>

<script>
(function () {
    var CSRF = <?php echo json_encode($_SESSION['csrf']); ?>;
    var CAN_EDIT = <?php echo $canEdit ? 'true' : 'false'; ?>;
    var CAN_DELETE = <?php echo $canDelete ? 'true' : 'false'; ?>;
    var $ = function (id) { return document.getElementById(id); };
    var state = { q: '', by: 'all', per: 10, pg: 1 };
    var rows = {}, seq = 0, timer = null, mode = 'view';

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    // index.php?page=... অক্ষত রেখে শুধু আমাদের প্যারামিটার যোগ হয়
    function url(act, params) {
        var u = new URL(location.href);
        ['act', 'q', 'by', 'per', 'pg', 'id'].forEach(function (k) { u.searchParams.delete(k); });
        u.searchParams.set('act', act);
        for (var k in (params || {})) { u.searchParams.set(k, params[k]); }
        u.hash = '';
        return u.toString();
    }

    function readJson(r) {
        return r.text().then(function (t) {
            var S = '<<HZ_START>>', E = '<<HZ_END>>';
            var a = t.indexOf(S), b = t.lastIndexOf(E);
            if (a === -1 || b === -1) { throw new Error('Server এর উত্তর বোঝা যায়নি। পেজ রিলোড করে দেখুন।'); }
            return JSON.parse(t.substring(a + S.length, b));
        });
    }

    function toast(msg, ok) {
        var t = $('hzToast');
        t.className = 'fixed top-4 left-4 right-4 sm:left-auto sm:right-5 sm:w-80 z-[60] px-4 py-3 rounded-xl text-xs font-semibold shadow-lg border ' +
            (ok ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700');
        t.textContent = msg; clearTimeout(t._t); t._t = setTimeout(function () { t.className = 'hidden'; }, 4000);
    }

    function message(text, color) {
        $('hzBody').innerHTML = '<tr class="block md:table-row"><td colspan="6" class="block md:table-cell py-12 text-center ' + color + '">' + esc(text) + '</td></tr>';
    }

    // গ্রুপ করা আইকন বাটন
    function actions(id) {
        var btn = function (m, icon, title, color) {
            return '<button type="button" data-hzopen="' + m + '" data-id="' + id + '" title="' + title + '" aria-label="' + title + '" class="w-9 h-9 flex items-center justify-center transition ' + color + '"><i class="fa-solid ' + icon + '"></i></button>';
        };
        return '<div class="inline-flex overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs divide-x divide-slate-200">' +
            btn('view', 'fa-eye', 'View', 'text-sky-600 hover:bg-sky-600 hover:text-white') +
            (CAN_EDIT ? btn('edit', 'fa-pen-to-square', 'Edit', 'text-amber-600 hover:bg-amber-500 hover:text-white') : '') +
            (CAN_DELETE ? btn('delete', 'fa-trash', 'Delete', 'text-rose-600 hover:bg-rose-600 hover:text-white') : '') +
            '</div>';
    }

    function render(list) {
        rows = {};
        if (!list.length) { message('কোনো আবেদন পাওয়া যায়নি।', 'text-slate-400'); return; }
        var td = 'block md:table-cell md:px-4 md:py-3 ';
        $('hzBody').innerHTML = list.map(function (r) {
            rows[r.id] = r;
            return '<tr class="block md:table-row p-4 md:p-0 hover:bg-slate-50">' +
                '<td class="' + td + 'font-bold text-emerald-600">#' + esc(r.id) + '</td>' +
                '<td class="' + td + '"><p class="font-bold text-slate-800">' + esc(r.participant_name) + '</p><p class="text-[11px] text-slate-400">পিতা: ' + esc(r.father_name) + '</p></td>' +
                '<td class="' + td + 'text-slate-600">' + esc(r.institution_name) + '</td>' +
                '<td class="' + td + '"><a href="tel:' + esc(r.authority_mobile) + '" class="block font-semibold text-slate-700">' + esc(r.authority_mobile) + '</a><span class="text-[11px] text-pink-600">বিকাশ: ' + esc(r.bkash_number) + '</span></td>' +
                '<td class="' + td + 'text-slate-400">' + esc(String(r.created_at).slice(0, 10)) + '</td>' +
                '<td class="' + td + 'pt-3 md:text-right">' + actions(r.id) + '</td></tr>';
        }).join('');
    }

    function pager(page, pages) {
        if (pages < 2) { return ''; }
        var btn = function (p, label, active, dis) {
            var c = active ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50';
            if (dis) { c = 'bg-slate-50 text-slate-300 border-slate-100 cursor-not-allowed'; }
            return '<button type="button" ' + (dis ? 'disabled' : 'data-hzpage="' + p + '"') + ' class="min-w-8 h-8 px-2 rounded-lg border text-xs font-semibold ' + c + '">' + label + '</button>';
        };
        var html = btn(page - 1, '&lsaquo;', false, page === 1), prev = 0;
        for (var p = 1; p <= pages; p++) {
            if (p !== 1 && p !== pages && Math.abs(p - page) > 1) { continue; }
            if (p - prev > 1) { html += '<span class="px-1 text-slate-400">…</span>'; }
            html += btn(p, p, p === page, false);
            prev = p;
        }
        return html + btn(page + 1, '&rsaquo;', false, page === pages);
    }

    function load() {
        var my = ++seq;
        clearTimeout(timer);
        state.q = $('hzSearch').value.trim();
        state.by = $('hzBy').value;
        state.per = $('hzPer').value;
        $('hzClear').classList.toggle('hidden', !state.q && state.by === 'all');
        fetch(url('list', state), { credentials: 'same-origin', cache: 'no-store' }).then(readJson).then(function (d) {
            if (my !== seq) { return; }
            if (!d.ok) { message(d.msg, 'text-rose-500'); return; }
            state.pg = d.page;
            render(d.rows);
            $('hzPager').innerHTML = pager(d.page, d.pages);
            $('hzInfo').textContent = d.total ? 'Showing ' + d.from + '–' + d.to + ' of ' + d.total : 'No results';
            document.querySelectorAll('[data-hzstat]').forEach(function (e) { e.textContent = d.stats[e.dataset.hzstat]; });
        }).catch(function (err) { if (my === seq) { message(err.message, 'text-rose-500'); } });
    }

    function search() { state.pg = 1; load(); }

    /* ---------- Excel Export ---------- */
    function download(base64, name) {
        var bin = atob(base64), bytes = new Uint8Array(bin.length);
        for (var i = 0; i < bin.length; i++) { bytes[i] = bin.charCodeAt(i); }
        var link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob([bytes], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' }));
        link.download = name;
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(function () { URL.revokeObjectURL(link.href); }, 1000);
    }

    function exportExcel() {
        var b = $('hzExport');
        b.disabled = true;
        fetch(url('export', { q: $('hzSearch').value.trim(), by: $('hzBy').value }), { credentials: 'same-origin', cache: 'no-store' })
            .then(readJson)
            .then(function (d) { if (d.ok) { download(d.file, d.name); } toast(d.msg, d.ok); })
            .catch(function (err) { toast(err.message, false); })
            .then(function () { b.disabled = false; });
    }

    /* ---------- মডাল ---------- */
    function showModal(show) {
        $('hzModal').classList.toggle('hidden', !show);
        $('hzModal').classList.toggle('flex', show);
        document.body.style.overflow = show ? 'hidden' : '';
    }

    function openModal(m, row) {
        mode = m;
        $('hzForm').reset();
        $('hzId').value = row.id;
        $('hzTitle').textContent = { view: 'আবেদনের বিস্তারিত', edit: 'আবেদন সম্পাদনা', delete: 'আবেদন ডিলিট' }[m] + ' #' + row.id;
        $('hzIcon').className = 'fa-solid text-emerald-400 mr-2 ' + { view: 'fa-eye', edit: 'fa-pen-to-square', delete: 'fa-trash' }[m];
        $('hzDelName').textContent = row.participant_name;
        document.querySelectorAll('[data-hzview]').forEach(function (e) { e.textContent = row[e.dataset.hzview] || '-'; });
        $('hzEdit').querySelectorAll('input').forEach(function (e) { e.value = row[e.name] || ''; });

        $('hzView').classList.toggle('hidden', m !== 'view');
        $('hzEdit').classList.toggle('hidden', m !== 'edit');
        $('hzEdit').disabled = m !== 'edit';
        $('hzDelete').classList.toggle('hidden', m !== 'delete');

        var b = $('hzSubmit');
        b.disabled = false;
        b.className = 'px-5 py-2.5 text-white rounded-xl text-xs font-semibold ' + (m === 'view' ? 'hidden' : (m === 'delete' ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700'));
        b.textContent = m === 'delete' ? 'Yes, Delete' : 'Update';
        showModal(true);
    }

    $('hzForm').addEventListener('submit', function (e) {
        e.preventDefault();
        if (mode === 'view') { return; }
        var fd = new FormData(this);   // disabled fieldset এর ডাটা যাবে না
        fd.append('csrf', CSRF);
        $('hzSubmit').disabled = true;
        fetch(url(mode === 'delete' ? 'delete' : 'save'), { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(readJson)
            .then(function (d) { toast(d.msg, d.ok); if (d.ok) { showModal(false); load(); } })
            .catch(function (err) { toast(err.message, false); })
            .then(function () { $('hzSubmit').disabled = false; });
    });

    /* ---------- Events ---------- */
    if ($('hzExport')) { $('hzExport').addEventListener('click', exportExcel); }
    $('hzSearch').addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(search, 300); });
    $('hzSearch').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); search(); } });
    $('hzBtn').addEventListener('click', search);
    $('hzBy').addEventListener('change', search);
    $('hzPer').addEventListener('change', search);
    $('hzClear').addEventListener('click', function () { $('hzSearch').value = ''; $('hzBy').value = 'all'; search(); });
    $('hzPager').addEventListener('click', function (e) {
        var b = e.target.closest('[data-hzpage]');
        if (b) { state.pg = parseInt(b.dataset.hzpage, 10); load(); }
    });
    $('hzBody').addEventListener('click', function (e) {
        var b = e.target.closest('[data-hzopen]');
        if (b) { openModal(b.dataset.hzopen, rows[b.dataset.id]); }
    });
    $('hzModal').addEventListener('click', function (e) {
        if (e.target === this || e.target.closest('[data-hzclose]')) { showModal(false); }
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { showModal(false); } });

    load();
})();
</script>