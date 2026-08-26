<?php
session_start();

// ------------------------------------
// 1. AUTHENTICATION & SETUP
// ------------------------------------
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true) {
    header("Location: admin_login.php");
    exit();
}

$admin_username = $_SESSION['admin_username'] ?? 'Admin';
$profile_initials = strtoupper(substr($admin_username, 0, 1) . substr(strstr($admin_username, ' '), 1, 1));
if (strlen(trim($profile_initials)) < 2) {
    $profile_initials = strtoupper(substr($admin_username, 0, 2));
}

// ------------------------------------
// 2. DB CONNECTION
// ------------------------------------
$host = "localhost";
$username_db = "root";
$password_db = "";
$database = "pet_care_db";

// PHP 8.1+ makes mysqli throw exceptions by default. This file expects the
// classic behaviour (queries return false on failure) so that optional/guarded
// queries — like counting a table that may not exist yet — fail silently
// instead of crashing the page.
mysqli_report(MYSQLI_REPORT_OFF);

$conn = @new mysqli($host, $username_db, $password_db, $database);

$db_connected = false;
if (!$conn->connect_error) {
    $db_connected = true;
} else {
    error_log("Database connection failed: " . $conn->connect_error);
}

// ------------------------------------
// 3. HELPER FUNCTIONS
// ------------------------------------

// Safe monthly series builder: returns 12 chronological values ending at current month
function get_monthly_series($conn, $sql_by_month) {
    $current_month = (int)date('n');
    $data = [];
    if ($result = @$conn->query($sql_by_month)) {
        while ($row = $result->fetch_assoc()) {
            $data[(int)$row['month'] - 1] = (float)$row['value'];
        }
        $result->close();
    }
    $ordered = [];
    for ($i = 0; $i < 12; $i++) {
        $month_index = ($current_month + $i) % 12;
        $ordered[] = $data[$month_index] ?? 0;
    }
    return $ordered;
}

function get_month_labels_admin() {
    $months = [];
    $current_month = (int)date('n');
    $month_names = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    for ($i = 1; $i <= 12; $i++) {
        $month_index = ($current_month + $i) % 12;
        $months[] = $month_names[$month_index];
    }
    return $months;
}

function get_status_class_admin($status) {
    switch (strtolower((string)$status)) {
        case 'pending': return 'status-pending';
        case 'shipped': return 'status-shipped';
        case 'delivered':
        case 'completed':
        case 'confirmed': return 'status-completed';
        case 'approved': return 'status-approved';
        case 'cancelled': return 'status-cancelled';
        default: return 'status-pending';
    }
}

function time_ago($datetime) {
    if (empty($datetime)) return '';
    $timestamp = strtotime($datetime);
    if (!$timestamp) return '';
    $diff = time() - $timestamp;
    if ($diff < 60) return 'Just now';
    $mins = floor($diff / 60);
    if ($mins < 60) return $mins . 'm ago';
    $hrs = floor($diff / 3600);
    if ($hrs < 24) return $hrs . 'h ago';
    $days = floor($diff / 86400);
    if ($days < 7) return $days . 'd ago';
    return date('M j', $timestamp);
}

// ------------------------------------
// 4. STATS & DATA
// ------------------------------------
$stats = [
    'users' => 0, 'pets' => 0, 'products' => 0, 'services' => 0,
    'total_orders' => 0, 'pending_orders' => 0,
    'total_appointments' => 0, 'today_appointments' => 0,
    'order_list' => [], 'appointment_list' => [],
    'recent_users' => [], 'recent_pets' => [],
    'monthly_orders' => array_fill(0, 12, 0),
    'monthly_revenue' => array_fill(0, 12, 0),
    'monthly_bookings' => array_fill(0, 12, 0),
    'monthly_new_users' => array_fill(0, 12, 0),
    'top_services' => [],
];

if ($db_connected) {
    // Core counts
    $stats_query = "
        SELECT
            (SELECT COUNT(*) FROM users) AS total_users,
            (SELECT COUNT(*) FROM pets) AS total_pets,
            (SELECT COUNT(*) FROM products WHERE is_visible = 1) AS total_products,
            (SELECT COUNT(*) FROM services) AS total_services;
    ";
    if ($stats_result = $conn->query($stats_query)) {
        $row = $stats_result->fetch_assoc();
        $stats['users'] = (int)($row['total_users'] ?? 0);
        $stats['pets'] = (int)($row['total_pets'] ?? 0);
        $stats['products'] = (int)($row['total_products'] ?? 0);
        $stats['services'] = (int)($row['total_services'] ?? 0);
        $stats_result->close();
    }

    /* Providers count (guarded — table may not exist until the Providers module ships)
    if ($providers_result = @$conn->query("SELECT COUNT(*) AS total_providers FROM providers")) {
        $row = $providers_result->fetch_assoc();
        $stats['providers'] = (int)($row['total_providers'] ?? 0);
        $providers_result->close();
    }*/

    // Orders
    $orders_query = "
        SELECT COUNT(*) AS total_orders,
               SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_orders
        FROM orders;
    ";
    if ($orders_result = $conn->query($orders_query)) {
        $row = $orders_result->fetch_assoc();
        $stats['total_orders'] = (int)($row['total_orders'] ?? 0);
        $stats['pending_orders'] = (int)($row['pending_orders'] ?? 0);
        $orders_result->close();
    }

    // Appointments
    $appointments_query = "
        SELECT COUNT(*) AS total_appointments,
               SUM(CASE WHEN DATE(appointment_date) = CURDATE() AND status != 'cancelled' THEN 1 ELSE 0 END) AS today_appointments
        FROM appointments;
    ";
    if ($appointments_result = $conn->query($appointments_query)) {
        $row = $appointments_result->fetch_assoc();
        $stats['total_appointments'] = (int)($row['total_appointments'] ?? 0);
        $stats['today_appointments'] = (int)($row['today_appointments'] ?? 0);
        $appointments_result->close();
    }

    // Recent orders (added created_at for the activity timeline — same table/columns, no logic change)
    $sql_recent_orders = "
        SELECT o.order_id, u.name AS user_name, o.total_amount, o.status, o.created_at
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        ORDER BY o.created_at DESC
        LIMIT 4";
    if ($result_recent_orders = $conn->query($sql_recent_orders)) {
        $stats['order_list'] = $result_recent_orders->fetch_all(MYSQLI_ASSOC);
        $result_recent_orders->close();
    }

    // Recent appointments
    $sql_recent_appointments = "
        SELECT p.pet_name, s.name AS service_name, a.appointment_date, a.status
        FROM appointments a
        JOIN pets p ON a.pet_id = p.pet_id
        JOIN services s ON a.service_id = s.service_id
        ORDER BY a.appointment_date DESC
        LIMIT 4";
    if ($result_recent_appointments = $conn->query($sql_recent_appointments)) {
        $stats['appointment_list'] = $result_recent_appointments->fetch_all(MYSQLI_ASSOC);
        $result_recent_appointments->close();
    }

    // Recent users (for activity feed)
    if ($ru = $conn->query("SELECT name, created_at FROM users ORDER BY created_at DESC LIMIT 3")) {
        $stats['recent_users'] = $ru->fetch_all(MYSQLI_ASSOC);
        $ru->close();
    }

    // Recent pets (for activity feed)
    if ($rp = $conn->query("
        SELECT p.pet_name, p.pet_type, p.created_at, u.name AS owner_name
        FROM pets p JOIN users u ON p.user_id = u.user_id
        ORDER BY p.created_at DESC LIMIT 3")) {
        $stats['recent_pets'] = $rp->fetch_all(MYSQLI_ASSOC);
        $rp->close();
    }

    // Top 5 services by booking volume
    if ($ts = @$conn->query("
        SELECT s.name, COUNT(*) AS bookings_count
        FROM appointments a JOIN services s ON a.service_id = s.service_id
        GROUP BY a.service_id, s.name
        ORDER BY bookings_count DESC LIMIT 5")) {
        $stats['top_services'] = $ts->fetch_all(MYSQLI_ASSOC);
        $ts->close();
    }

    // Monthly series (last 12 months)
    $stats['monthly_orders'] = get_monthly_series($conn, "
        SELECT MONTH(created_at) AS month, COUNT(order_id) AS value FROM orders
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) GROUP BY MONTH(created_at)");

    $stats['monthly_revenue'] = get_monthly_series($conn, "
        SELECT MONTH(created_at) AS month, SUM(total_amount) AS value FROM orders
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        AND status IN ('delivered', 'completed') GROUP BY MONTH(created_at)");

    $stats['monthly_bookings'] = get_monthly_series($conn, "
        SELECT MONTH(appointment_date) AS month, COUNT(*) AS value FROM appointments
        WHERE appointment_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) GROUP BY MONTH(appointment_date)");

    $stats['monthly_new_users'] = get_monthly_series($conn, "
        SELECT MONTH(created_at) AS month, COUNT(*) AS value FROM users
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) GROUP BY MONTH(created_at)");

    $conn->close();
}

// ------------------------------------
// 5. BUILD UNIFIED ACTIVITY TIMELINE
// ------------------------------------
$activity = [];

foreach ($stats['recent_users'] as $u) {
    $activity[] = [
        'icon' => '👥', 'accent' => 'act-blue',
        'title' => 'New user registered',
        'desc' => $u['name'],
        'time' => $u['created_at'],
    ];
}
foreach ($stats['recent_pets'] as $p) {
    $activity[] = [
        'icon' => '🐾', 'accent' => 'act-purple',
        'title' => 'New pet added',
        'desc' => $p['pet_name'] . ' (' . $p['pet_type'] . ') — owner ' . $p['owner_name'],
        'time' => $p['created_at'],
    ];
}
foreach (array_slice($stats['appointment_list'], 0, 3) as $a) {
    $activity[] = [
        'icon' => '📅', 'accent' => 'act-blue',
        'title' => 'New booking',
        'desc' => $a['service_name'] . ' for ' . $a['pet_name'],
        'time' => $a['appointment_date'],
    ];
}
foreach (array_slice($stats['order_list'], 0, 3) as $o) {
    $activity[] = [
        'icon' => '🛒', 'accent' => 'act-purple',
        'title' => 'Product order placed',
        'desc' => 'Order #' . $o['order_id'] . ' by ' . $o['user_name'],
        'time' => $o['created_at'] ?? null,
    ];
}

usort($activity, function ($a, $b) {
    return strtotime($b['time'] ?? '1970-01-01') <=> strtotime($a['time'] ?? '1970-01-01');
});
$activity = array_slice($activity, 0, 7);

// Data for JS
$js_month_labels = json_encode(get_month_labels_admin());
$js_monthly_orders = json_encode($stats['monthly_orders']);
$js_monthly_revenue = json_encode($stats['monthly_revenue']);
$js_monthly_bookings = json_encode($stats['monthly_bookings']);
$js_monthly_new_users = json_encode($stats['monthly_new_users']);
$js_top_services_labels = json_encode(array_column($stats['top_services'], 'name'));
$js_top_services_values = json_encode(array_map('intval', array_column($stats['top_services'], 'bookings_count')));

?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>FurEverFriends Admin Dashboard</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@500;600;700;800&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
<style>
    :root {
        --purple-50:  #F6F3FF;
        --purple-100: #EDE7FE;
        --purple-400: #A78BFA;
        --purple-500: #8B5CF6;
        --purple-600: #7C3AED;
        --purple-700: #5B21B6;
        --blue-400:   #60A5FA;
        --blue-500:   #3B82F6;
        --blue-600:   #2563EB;
        --ink:        #241F42;
        --ink-soft:   #6E6A8E;
        --white:      #FFFFFF;
        --bg-top:     #F8F6FF;
        --bg-bottom:  #F1F6FF;
        --card:       #FFFFFF;
        --border:     #ECE8FB;
        --success:    #10B981;
        --warning:    #F59E0B;
        --danger:     #EF4444;
        --radius-xl:  28px;
        --radius-lg:  20px;
        --radius-md:  14px;
        --shadow-soft:  0 10px 30px rgba(109, 40, 217, 0.08);
        --shadow-hover: 0 22px 45px rgba(109, 40, 217, 0.16);
        --sidebar-w:  272px;
        --topbar-h:   76px;
        --brand-gradient: linear-gradient(135deg, var(--purple-600) 0%, var(--blue-500) 100%);
    }

    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
        font-family: 'Poppins', sans-serif;
        color: var(--ink);
        background: linear-gradient(180deg, var(--bg-top) 0%, var(--bg-bottom) 100%);
        min-height: 100vh;
    }

    h1, h2, h3, h4, .brand-font { font-family: 'Baloo 2', sans-serif; }

    a { text-decoration: none; color: inherit; }

    /* ================= PAW TRAIL SIGNATURE ================= */
    .paw-trail { display: flex; gap: 18px; opacity: 0.5; }
    .paw-trail span { font-size: 0.85rem; filter: grayscale(1) brightness(2.2); }
    .paw-trail span:nth-child(odd) { transform: translateY(6px) rotate(-8deg); }
    .paw-trail span:nth-child(even) { transform: translateY(-2px) rotate(8deg); }

    /* ================= SIDEBAR ================= */
    .sidebar {
        position: fixed;
        top: 0; left: 0;
        width: var(--sidebar-w);
        height: 100vh;
        background: var(--white);
        border-right: 1px solid var(--border);
        display: flex;
        flex-direction: column;
        z-index: 1000;
        overflow-y: auto;
    }

    .sidebar-brand {
        display: flex;
        align-items: center;
        gap: 0.7rem;
        padding: 1.6rem 1.5rem 1.2rem;
    }

    .sidebar-brand .brand-mark {
        width: 46px; height: 46px;
        border-radius: 14px;
        background: var(--brand-gradient);
        display: flex; align-items: center; justify-content: center;
        font-size: 1.4rem;
        box-shadow: 0 8px 18px rgba(124, 58, 237, 0.3);
    }

    .sidebar-brand .brand-text {
        font-family: 'Baloo 2', sans-serif;
        font-weight: 700;
        font-size: 1.2rem;
        line-height: 1.1;
        background: var(--brand-gradient);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
    }

    .sidebar-brand .brand-text small {
        display: block;
        font-family: 'Poppins', sans-serif;
        font-weight: 500;
        font-size: 0.68rem;
        letter-spacing: 0.08em;
        color: var(--ink-soft);
        -webkit-text-fill-color: var(--ink-soft);
    }

    .sidebar-nav {
        flex: 1;
        padding: 0.5rem 1rem 1.5rem;
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
    }

    .nav-item {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        padding: 0.72rem 1rem;
        border-radius: 14px;
        font-weight: 500;
        font-size: 0.93rem;
        color: var(--ink-soft);
        transition: all 0.25s ease;
    }

    .nav-item .nav-emoji { font-size: 1.1rem; }

    .nav-item:hover {
        background: var(--purple-50);
        color: var(--purple-600);
        transform: translateX(3px);
    }

    .nav-item.active {
        background: var(--brand-gradient);
        color: #fff;
        box-shadow: 0 10px 20px rgba(124, 58, 237, 0.28);
    }

    .sidebar-footer {
        margin: 0.5rem 1rem 1.5rem;
        padding: 1rem;
        border-radius: var(--radius-md);
        background: linear-gradient(135deg, var(--purple-50), #EEF3FF);
        text-align: center;
        font-size: 0.78rem;
        color: var(--ink-soft);
    }

    /* ================= TOPBAR ================= */
    .main-wrap { margin-left: var(--sidebar-w); }

    .topbar {
        height: var(--topbar-h);
        background: rgba(255,255,255,0.85);
        backdrop-filter: blur(14px);
        border-bottom: 1px solid var(--border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 2rem;
        position: sticky;
        top: 0;
        z-index: 900;
    }

    .search-bar {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        background: var(--purple-50);
        border: 1px solid var(--border);
        border-radius: 999px;
        padding: 0.6rem 1.2rem;
        width: 340px;
        color: var(--ink-soft);
    }

    .search-bar input {
        border: none;
        background: transparent;
        outline: none;
        font-family: 'Poppins', sans-serif;
        font-size: 0.88rem;
        width: 100%;
        color: var(--ink);
    }

    .topbar-right { display: flex; align-items: center; gap: 1rem; }

    .icon-btn {
        width: 42px; height: 42px;
        border-radius: 12px;
        border: 1px solid var(--border);
        background: var(--white);
        display: flex; align-items: center; justify-content: center;
        color: var(--ink-soft);
        position: relative;
        cursor: pointer;
        transition: all 0.25s ease;
    }

    .icon-btn:hover { color: var(--purple-600); box-shadow: var(--shadow-soft); transform: translateY(-2px) scale(1.04); }

    .nav-emoji-icon {
        font-size: 1.15rem;
        line-height: 1;
        filter: saturate(1.15);
    }

    .search-bar .nav-emoji-icon { font-size: 1rem; }

    .profile-chip .nav-emoji-icon.caret {
        font-size: 0.6rem;
        opacity: 0.7;
    }

    .icon-btn .badge {
        position: absolute; top: -3px; right: -3px;
        background: var(--danger);
        width: 11px; height: 11px; border-radius: 50%;
        border: 2px solid var(--white);
        box-shadow: 0 0 0 1px rgba(239,68,68,0.25);
    }

    /* Notifications dropdown */
    .notif-wrapper { position: relative; }

    .notif-dropdown {
        position: absolute;
        top: calc(100% + 12px);
        right: 0;
        width: 330px;
        max-width: 88vw;
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-hover);
        padding: 1.1rem;
        z-index: 1200;
        opacity: 0;
        visibility: hidden;
        transform: translateY(-8px);
        transition: all 0.22s ease;
    }

    .notif-dropdown.open {
        opacity: 1;
        visibility: visible;
        transform: translateY(0);
    }

    .notif-dropdown-head {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        margin-bottom: 0.8rem;
        padding-bottom: 0.7rem;
        border-bottom: 1px solid var(--border);
    }
    .notif-dropdown-head h4 { font-size: 0.95rem; font-weight: 700; }
    .notif-dropdown-head span { font-size: 0.72rem; color: var(--ink-soft); }

    .notif-list {
        display: flex; flex-direction: column; gap: 0.3rem;
        max-height: 320px; overflow-y: auto;
    }

    .notif-item {
        display: flex; gap: 0.7rem;
        padding: 0.55rem 0.5rem;
        border-radius: 12px;
        transition: background 0.2s ease;
    }
    .notif-item:hover { background: var(--purple-50); }

    .notif-icon {
        width: 34px; height: 34px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 0.95rem; flex-shrink: 0;
    }

    .notif-title { font-size: 0.82rem; font-weight: 600; }
    .notif-desc { font-size: 0.75rem; color: var(--ink-soft); margin-top: 0.1rem; }
    .notif-time { font-size: 0.68rem; color: var(--ink-soft); margin-top: 0.2rem; }
    .notif-empty { font-size: 0.82rem; color: var(--ink-soft); text-align: center; padding: 1.2rem 0; }

    .profile-chip {
        display: flex; align-items: center; gap: 0.7rem;
        padding: 0.4rem 0.9rem 0.4rem 0.4rem;
        border-radius: 999px;
        border: 1px solid var(--border);
        cursor: pointer;
        transition: all 0.25s ease;
    }
    .profile-chip:hover { box-shadow: var(--shadow-soft); }

    .profile-avatar {
        width: 38px; height: 38px;
        border-radius: 50%;
        background: var(--brand-gradient);
        color: #fff; font-weight: 700; font-size: 0.85rem;
        display: flex; align-items: center; justify-content: center;
    }

    .profile-chip .p-name { font-size: 0.85rem; font-weight: 600; line-height: 1.1; }
    .profile-chip .p-role { font-size: 0.7rem; color: var(--ink-soft); }

    /* ================= CONTENT ================= */
    .content { padding: 2rem 2.2rem 3rem; }

    /* Hero */
    .hero {
        position: relative;
        background: var(--brand-gradient);
        border-radius: var(--radius-xl);
        padding: 2.6rem 2.8rem;
        color: #fff;
        overflow: hidden;
        margin-bottom: 2rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 2rem;
    }

    .hero::before, .hero::after {
        content: '';
        position: absolute;
        border-radius: 50%;
        background: rgba(255,255,255,0.12);
    }
    .hero::before { width: 260px; height: 260px; top: -110px; right: -60px; }
    .hero::after { width: 160px; height: 160px; bottom: -80px; right: 160px; background: rgba(255,255,255,0.08); }

    .hero-left { position: relative; z-index: 2; max-width: 560px; }

    .hero .paw-trail { margin-bottom: 0.9rem; }
    .hero .paw-trail span { filter: none; opacity: 0.65; }

    .hero-title { font-size: 2rem; font-weight: 700; margin-bottom: 0.6rem; }
    .hero-sub { font-size: 0.98rem; opacity: 0.92; line-height: 1.6; margin-bottom: 1.5rem; max-width: 460px; }

    .hero-chips { display: flex; gap: 0.8rem; flex-wrap: wrap; }
    .hero-chip {
        background: rgba(255,255,255,0.16);
        border: 1px solid rgba(255,255,255,0.3);
        border-radius: 14px;
        padding: 0.6rem 1rem;
        font-size: 0.8rem;
        display: flex; flex-direction: column; gap: 0.15rem;
        min-width: 130px;
    }
    .hero-chip b { font-size: 1.15rem; font-family: 'Baloo 2', sans-serif; }

    .hero-illustration {
        position: relative; z-index: 2;
        width: 190px; height: 190px;
        border-radius: 50%;
        background: rgba(255,255,255,0.16);
        border: 1px solid rgba(255,255,255,0.3);
        display: flex; align-items: center; justify-content: center;
        font-size: 5rem;
        flex-shrink: 0;
        animation: float 4s ease-in-out infinite;
    }

    @keyframes float {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-12px); }
    }

    /* Section heading */
    .section-head {
        display: flex; align-items: baseline; justify-content: space-between;
        margin: 2rem 0 1.1rem;
    }
    .section-head h2 { font-size: 1.35rem; font-weight: 700; color: var(--ink); }
    .section-head p { font-size: 0.85rem; color: var(--ink-soft); margin-top: 0.2rem; }
    .section-head:first-of-type { margin-top: 0; }

    /* Management cards */
    .mgmt-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(255px, 1fr));
        gap: 1.4rem;
    }

    .mgmt-card {
        background: var(--card);
        border-radius: var(--radius-lg);
        border: 1px solid var(--border);
        padding: 1.6rem;
        box-shadow: var(--shadow-soft);
        transition: all 0.3s ease;
        display: flex; flex-direction: column;
    }
    .mgmt-card:hover { transform: translateY(-6px); box-shadow: var(--shadow-hover); }

    .mgmt-icon {
        width: 54px; height: 54px;
        border-radius: 16px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.55rem;
        margin-bottom: 1rem;
        color: #fff;
    }
    .g1 { background: linear-gradient(135deg, #8B5CF6, #6D28D9); }
    .g2 { background: linear-gradient(135deg, #6366F1, #7C3AED); }
    .g3 { background: linear-gradient(135deg, #3B82F6, #6366F1); }
    .g4 { background: linear-gradient(135deg, #06B6D4, #3B82F6); }
    .g5 { background: linear-gradient(135deg, #A78BFA, #3B82F6); }
    .g6 { background: linear-gradient(135deg, #7C3AED, #2563EB); }

    .mgmt-card h3 { font-size: 1.08rem; font-weight: 700; margin-bottom: 0.4rem; }
    .mgmt-card p { font-size: 0.83rem; color: var(--ink-soft); line-height: 1.5; margin-bottom: 1rem; flex-grow: 1; }

    .mgmt-count {
        font-size: 0.76rem;
        font-weight: 600;
        color: var(--purple-600);
        background: var(--purple-50);
        display: inline-flex; align-items: center; gap: 0.35rem;
        padding: 0.3rem 0.7rem;
        border-radius: 999px;
        margin-bottom: 1rem;
        width: fit-content;
    }

    .mgmt-btn {
        display: flex; align-items: center; justify-content: center; gap: 0.5rem;
        padding: 0.7rem; border-radius: 12px;
        background: var(--brand-gradient);
        color: #fff; font-weight: 600; font-size: 0.85rem;
        transition: all 0.25s ease;
    }
    .mgmt-btn:hover { filter: brightness(1.08); box-shadow: 0 10px 22px rgba(124,58,237,0.3); }
    .mgmt-btn i { transition: transform 0.25s ease; }
    .mgmt-btn:hover i { transform: translateX(4px); }

    /* Analytics */
    .charts-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1.4rem;
    }

    .chart-card {
        background: var(--card);
        border-radius: var(--radius-lg);
        border: 1px solid var(--border);
        padding: 1.5rem;
        box-shadow: var(--shadow-soft);
    }

    .chart-card-head {
        display: flex; align-items: center; gap: 0.7rem; margin-bottom: 1rem;
    }
    .chart-card-head .ci {
        width: 34px; height: 34px; border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1rem; color: #fff;
    }
    .chart-card-head h4 { font-size: 0.98rem; font-weight: 700; }
    .chart-card-head span { display:block; font-size: 0.74rem; color: var(--ink-soft); font-weight: 400; }
    .chart-box { position: relative; height: 230px; }

    /* Bottom grid: activity + reports */
    .bottom-grid {
        display: grid;
        grid-template-columns: 1.3fr 1fr;
        gap: 1.4rem;
        align-items: start;
    }

    .panel {
        background: var(--card);
        border-radius: var(--radius-lg);
        border: 1px solid var(--border);
        padding: 1.5rem 1.6rem;
        box-shadow: var(--shadow-soft);
    }
    .panel h3 { font-size: 1.05rem; font-weight: 700; margin-bottom: 1.1rem; }

    .activity-item {
        display: flex; gap: 0.9rem;
        padding: 0.7rem 0;
        border-bottom: 1px dashed var(--border);
    }
    .activity-item:last-child { border-bottom: none; }

    .activity-dot {
        width: 38px; height: 38px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 1rem; flex-shrink: 0;
    }
    .act-purple { background: var(--purple-50); }
    .act-blue { background: #EAF2FF; }

    .activity-title { font-size: 0.86rem; font-weight: 600; }
    .activity-desc { font-size: 0.78rem; color: var(--ink-soft); margin-top: 0.1rem; }
    .activity-time { font-size: 0.72rem; color: var(--ink-soft); white-space: nowrap; margin-left: auto; padding-left: 0.5rem; }
    .activity-row { display:flex; align-items:flex-start; justify-content:space-between; flex:1; gap: 0.5rem; }

    .empty-note { font-size: 0.82rem; color: var(--ink-soft); text-align: center; padding: 1.5rem 0; }

    /* Reports preview */
    .report-types { display: flex; flex-wrap: wrap; gap: 0.55rem; margin: 1rem 0 1.3rem; }
    .report-chip {
        font-size: 0.78rem; font-weight: 500;
        padding: 0.45rem 0.85rem;
        border-radius: 999px;
        background: linear-gradient(135deg, var(--purple-50), #EAF2FF);
        border: 1px solid var(--border);
        color: var(--ink);
        display: flex; align-items: center; gap: 0.4rem;
    }
    .panel p.muted { font-size: 0.83rem; color: var(--ink-soft); line-height: 1.55; margin-bottom: 1.1rem; }

    /* Footer */
    .footer-note {
        text-align: center;
        color: var(--ink-soft);
        font-size: 0.8rem;
        padding: 2rem 0 0.5rem;
    }

    /* Responsive */
    @media (max-width: 1100px) {
        .charts-grid, .bottom-grid { grid-template-columns: 1fr; }
    }

    @media (max-width: 900px) {
        .sidebar { transform: translateX(-100%); }
        .main-wrap { margin-left: 0; }
        .search-bar { display: none; }
        .hero { flex-direction: column; align-items: flex-start; }
        .hero-illustration { align-self: center; }
    }

    @media (max-width: 560px) {
        .content { padding: 1.2rem; }
        .topbar { padding: 0 1.2rem; }
    }
</style>
</head>
<body>

    <!-- Sidebar -->
    <nav class="sidebar">
        <div class="sidebar-brand">
            <div class="brand-mark">🐾</div>
            <div class="brand-text">FurEverFriends<small>ADMIN PANEL</small></div>
        </div>

        <div class="sidebar-nav">
            <a href="admin_dashboard.php" class="nav-item active"><span class="nav-emoji">🐾</span><span>Dashboard</span></a>
            <a href="manage_users.php" class="nav-item"><span class="nav-emoji">👥</span><span>Manage Users</span></a>
            <a href="manage_pets.php" class="nav-item"><span class="nav-emoji">🐶</span><span>Manage Pets</span></a>
            <a href="manage_services.php" class="nav-item"><span class="nav-emoji">🛠️</span><span>Manage Services</span></a>
            <a href="manage_products.php" class="nav-item"><span class="nav-emoji">🛒</span><span>Manage Products</span></a>
            <a href="orders.php" class="nav-item"><span class="nav-emoji">📦</span><span>Manage Orders</span></a>
            <a href="appointments.php" class="nav-item"><span class="nav-emoji">📅</span><span>Manage Bookings</span></a>
            <a href="reports.php" class="nav-item"><span class="nav-emoji">📊</span><span>Reports</span></a>
            <a href="admin_logout.php" class="nav-item"><span class="nav-emoji">🚪</span><span>Logout</span></a>
        </div>

        <div class="sidebar-footer">
            🐾 Caring for pets,<br>one click at a time.
        </div>
    </nav>

    <div class="main-wrap">
        <!-- Topbar -->
        <header class="topbar">
            <div class="search-bar">
                <span class="nav-emoji-icon">🔍</span>
                <input type="text" placeholder="Search users, pets, bookings...">
            </div>
            <div class="topbar-right">
                <div class="notif-wrapper">
                    <button class="icon-btn" id="notifBtn" title="Notifications">
                        <span class="nav-emoji-icon">🔔</span>
                        <?php if (!empty($activity)): ?>
                            <span class="badge" id="notifBadge"></span>
                        <?php endif; ?>
                    </button>

                    <div class="notif-dropdown" id="notifDropdown">
                        <div class="notif-dropdown-head">
                            <h4>Notifications</h4>
                            <span><?php echo count($activity); ?> recent</span>
                        </div>
                        <div class="notif-list">
                            <?php if (empty($activity)): ?>
                                <p class="notif-empty">You're all caught up 🐾</p>
                            <?php else: ?>
                                <?php foreach (array_slice($activity, 0, 5) as $item): ?>
                                    <div class="notif-item">
                                        <div class="notif-icon <?php echo $item['accent']; ?>"><?php echo $item['icon']; ?></div>
                                        <div>
                                            <div class="notif-title"><?php echo htmlspecialchars($item['title']); ?></div>
                                            <div class="notif-desc"><?php echo htmlspecialchars($item['desc']); ?></div>
                                            <div class="notif-time"><?php echo htmlspecialchars(time_ago($item['time'])); ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="profile-chip">
                    <div class="profile-avatar"><?php echo htmlspecialchars($profile_initials); ?></div>
                    <div>
                        <div class="p-name"><?php echo htmlspecialchars($admin_username); ?></div>
                        <div class="p-role">Administrator</div>
                    </div>
                    <span class="nav-emoji-icon caret">🔽</span>
                </div>
            </div>
        </header>

        <main class="content">

            <!-- Hero -->
            <section class="hero">
                <div class="hero-left">
                    <div class="paw-trail"><span>🐾</span><span>🐾</span><span>🐾</span><span>🐾</span></div>
                    <h1 class="hero-title">Welcome Back, Admin 🐾</h1>
                    <p class="hero-sub">
                        Here's your control center for FurEverFriends — manage pet parents, furry
                        profiles,  services, and bookings, all from one cozy place.
                    </p>
                    <div class="hero-chips">
                        <div class="hero-chip"><b><?php echo $stats['today_appointments']; ?></b>Bookings today</div>
                        <div class="hero-chip"><b><?php echo $stats['pending_orders']; ?></b>Pending orders</div>
                        <div class="hero-chip"><b><?php echo count($stats['recent_users']); ?></b>New users recently</div>
                    </div>
                </div>
                <div class="hero-illustration">🐶🐱</div>
            </section>

            <!-- Management Cards -->
            <div class="section-head">
                <div>
                    <h2>Management Center</h2>
                    <p>Jump straight into the module you need.</p>
                </div>
            </div>

            <div class="mgmt-grid">

                <div class="mgmt-card">
                    <div class="mgmt-icon g1">👥</div>
                    <h3>Manage Users</h3>
                    <p>View, verify and support every pet parent on the platform.</p>
                    <div class="mgmt-count">👤 <?php echo $stats['users']; ?> registered</div>
                    <a href="manage_users.php" class="mgmt-btn"><span>Manage Users</span><i class="fas fa-arrow-right"></i></a>
                </div>

                <div class="mgmt-card">
                    <div class="mgmt-icon g2">🐶</div>
                    <h3>Manage Pets</h3>
                    <p>Keep every furry, feathery or scaly profile up to date.</p>
                    <div class="mgmt-count">🐾 <?php echo $stats['pets']; ?> pet profiles</div>
                    <a href="manage_pets.php" class="mgmt-btn"><span>Manage Pets</span><i class="fas fa-arrow-right"></i></a>
                </div>

               

                <div class="mgmt-card">
                    <div class="mgmt-icon g3">🛠️</div>
                    <h3>Manage Services</h3>
                    <p>Curate the grooming, boarding &amp; wellness services offered.</p>
                    <div class="mgmt-count">🛠️ <?php echo $stats['services']; ?> active services</div>
                    <a href="manage_services.php" class="mgmt-btn"><span>Manage Services</span><i class="fas fa-arrow-right"></i></a>
                </div>

                <div class="mgmt-card">
                    <div class="mgmt-icon g4">🛒</div>
                    <h3>Manage Products</h3>
                    <p>Stock the shop with treats, toys and pet essentials.</p>
                    <div class="mgmt-count">🦴 <?php echo $stats['products']; ?> products live</div>
                    <a href="manage_products.php" class="mgmt-btn"><span>Manage Products</span><i class="fas fa-arrow-right"></i></a>
                </div>

                <div class="mgmt-card">
                    <div class="mgmt-icon g6">📅</div>
                    <h3>Manage Bookings</h3>
                    <p>Track every appointment from request to check-out.</p>
                    <div class="mgmt-count">📅 <?php echo $stats['total_appointments']; ?> total bookings</div>
                    <a href="appointments.php" class="mgmt-btn"><span>Manage Bookings</span><i class="fas fa-arrow-right"></i></a>
                </div>

                <div class="mgmt-card">
                    <div class="mgmt-icon g6">📦</div>
                    <h3>Manage orders</h3>
                    <p>Track every orders from request to check-out.</p>
                    <div class="mgmt-count">📦 <?php echo $stats['total_orders']; ?> total orders</div>
                    <a href="orders.php" class="mgmt-btn"><span>Manage orders</span><i class="fas fa-arrow-right"></i></a>
                </div>

            </div>

            <!-- Analytics -->
            <div class="section-head">
                <div>
                    <h2>Platform Analytics</h2>
                    <p>Last 12 months at a glance.</p>
                </div>
            </div>

            <div class="charts-grid">
                <div class="chart-card">
                    <div class="chart-card-head">
                        <div class="ci" style="background:var(--brand-gradient);">📅</div>
                        <div><h4>Booking Activity</h4><span>Appointments per month</span></div>
                    </div>
                    <div class="chart-box"><canvas id="bookingChart"></canvas></div>
                </div>

                <div class="chart-card">
                    <div class="chart-card-head">
                        <div class="ci" style="background:linear-gradient(135deg,#3B82F6,#6366F1);">🛠️</div>
                        <div><h4>Service Performance</h4><span>Top 5 services by bookings</span></div>
                    </div>
                    <div class="chart-box"><canvas id="serviceChart"></canvas></div>
                </div>

                <div class="chart-card">
                    <div class="chart-card-head">
                        <div class="ci" style="background:linear-gradient(135deg,#8B5CF6,#6D28D9);">🛒</div>
                        <div><h4>Product Activity</h4><span>Orders placed per month</span></div>
                    </div>
                    <div class="chart-box"><canvas id="productChart"></canvas></div>
                </div>

                <div class="chart-card">
                    <div class="chart-card-head">
                        <div class="ci" style="background:linear-gradient(135deg,#06B6D4,#3B82F6);">👥</div>
                        <div><h4>User Engagement</h4><span>New sign-ups per month</span></div>
                    </div>
                    <div class="chart-box"><canvas id="userChart"></canvas></div>
                </div>
            </div>

            <!-- Recent Activity + Reports preview -->
            <div class="section-head">
                <div>
                    <h2>Activity &amp; Reports</h2>
                    <p>What's happening, and where to look deeper.</p>
                </div>
            </div>

            <div class="bottom-grid">
                <div class="panel">
                    <h3>🕒 Recent Activity</h3>
                    <?php if (empty($activity)): ?>
                        <p class="empty-note">No recent activity yet — new users, pets and bookings will show up here.</p>
                    <?php else: ?>
                        <?php foreach ($activity as $item): ?>
                            <div class="activity-item">
                                <div class="activity-dot <?php echo $item['accent']; ?>"><?php echo $item['icon']; ?></div>
                                <div class="activity-row">
                                    <div>
                                        <div class="activity-title"><?php echo htmlspecialchars($item['title']); ?></div>
                                        <div class="activity-desc"><?php echo htmlspecialchars($item['desc']); ?></div>
                                    </div>
                                    <div class="activity-time"><?php echo htmlspecialchars(time_ago($item['time'])); ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="panel">
                    <h3>📊 Reports</h3>
                    <p class="muted">Generate branded, professional PDF reports for any part of the platform.</p>
                    <div class="report-types">
                        <span class="report-chip">👥 Users</span>
                        <span class="report-chip">🐾 Pets</span>
                        <span class="report-chip">🛠️ Services</span>
                        <span class="report-chip">🛒 Products</span>
                        <span class="report-chip">📅 Bookings</span>
                        <span class="report-chip">💰 Revenue</span>
                    </div>
                    <a href="reports.php" class="mgmt-btn"><span>Go to Reports</span><i class="fas fa-arrow-right"></i></a>
                </div>
            </div>

            <p class="footer-note">🐾 &copy; <?php echo date('Y'); ?> FurEverFriends Admin Panel. All rights reserved.</p>
        </main>
    </div>

<script>
    // Notifications dropdown: toggle open/close and mark as read on view
    const notifBtn = document.getElementById('notifBtn');
    const notifDropdown = document.getElementById('notifDropdown');
    const notifBadge = document.getElementById('notifBadge');

    if (notifBtn && notifDropdown) {
        notifBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            notifDropdown.classList.toggle('open');

            // Mark as read: the red dot disappears once the admin opens the panel
            if (notifDropdown.classList.contains('open') && notifBadge) {
                notifBadge.style.display = 'none';
            }
        });

        document.addEventListener('click', function (e) {
            if (!notifDropdown.contains(e.target) && !notifBtn.contains(e.target)) {
                notifDropdown.classList.remove('open');
            }
        });

        notifDropdown.addEventListener('click', function (e) {
            e.stopPropagation();
        });
    }

    const MONTH_LABELS = <?php echo $js_month_labels; ?>;
    const MONTHLY_BOOKINGS = <?php echo $js_monthly_bookings; ?>;
    const MONTHLY_ORDERS = <?php echo $js_monthly_orders; ?>;
    const MONTHLY_NEW_USERS = <?php echo $js_monthly_new_users; ?>;
    const TOP_SERVICE_LABELS = <?php echo $js_top_services_labels; ?>;
    const TOP_SERVICE_VALUES = <?php echo $js_top_services_values; ?>;

    Chart.defaults.font.family = "'Poppins', sans-serif";

    function lineChart(ctx, label, data, color) {
        return new Chart(ctx, {
            type: 'line',
            data: {
                labels: MONTH_LABELS,
                datasets: [{
                    label: label,
                    data: data,
                    borderColor: color,
                    backgroundColor: color + '22',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 3,
                    pointBackgroundColor: color
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: 'rgba(109,40,217,0.06)' } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    lineChart(document.getElementById('bookingChart'), 'Bookings', MONTHLY_BOOKINGS, '#7C3AED');
    lineChart(document.getElementById('userChart'), 'New Users', MONTHLY_NEW_USERS, '#3B82F6');

    new Chart(document.getElementById('productChart'), {
        type: 'bar',
        data: {
            labels: MONTH_LABELS,
            datasets: [{
                label: 'Orders',
                data: MONTHLY_ORDERS,
                backgroundColor: '#8B5CF6',
                borderRadius: 6,
                maxBarThickness: 22
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: 'rgba(109,40,217,0.06)' } },
                x: { grid: { display: false } }
            }
        }
    });

    new Chart(document.getElementById('serviceChart'), {
        type: 'bar',
        data: {
            labels: TOP_SERVICE_LABELS.length ? TOP_SERVICE_LABELS : ['No data yet'],
            datasets: [{
                label: 'Bookings',
                data: TOP_SERVICE_VALUES.length ? TOP_SERVICE_VALUES : [0],
                backgroundColor: '#3B82F6',
                borderRadius: 6,
                maxBarThickness: 20
            }]
        },
        options: {
            indexAxis: 'x',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: 'rgba(109,40,217,0.06)' } },
                x: { grid: { display: false } }
            }
        }
    });
</script>
</body>
</html>