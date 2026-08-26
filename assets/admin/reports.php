<?php
session_start();

// ----------------------------------------------------
// CRITICAL: PHP Setup and Authentication
// ----------------------------------------------------
ob_start();

if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true) {
    header("Location: admin_login.php");
    exit(); 
}

$admin_username = $_SESSION['admin_username'] ?? 'Admin';
$profile_initials = strtoupper(substr($admin_username, 0, 1) . substr(strstr($admin_username, ' '), 1, 1));
if (strlen(trim($profile_initials)) < 2) {
    $profile_initials = strtoupper(substr($admin_username, 0, 2));
}

$host = "localhost";
$username_db = "root";
$password_db = "";
$database = "pet_care_db";

$conn = @new mysqli($host, $username_db, $password_db, $database);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// ------------------------------------
// 2. HELPER FUNCTIONS
// ------------------------------------

function execute_query($conn, $sql) {
    if ($result = $conn->query($sql)) {
        return $result;
    } else {
        error_log("SQL Error: " . $conn->error . "\nQuery: " . $sql);
        return false;
    }
}

function format_currency($amount) {
    return '$' . number_format($amount, 2);
}

function get_month_labels($months = 6) {
    $labels = [];
    for ($i = $months - 1; $i >= 0; $i--) {
        // Use full year for unique keys, but Month abbreviation for display
        $labels[] = date('M', strtotime("-$i months"));
    }
    return $labels;
}

// ------------------------------------
// 3. STATS & CHART DATA CALCULATION
// ------------------------------------

$stats = [
    'total_orders' => 0,
    'total_revenue' => 0.00,
    'total_appointments' => 0,
    'new_users' => 0,
];

$chart_data = [
    'revenue_months' => get_month_labels(6),
    'orders_months' => get_month_labels(6),
    'revenue_data' => array_fill(0, 6, 0),
    'orders_data' => array_fill(0, 6, 0),
    'services_distribution' => [],
    'products_distribution' => []
];

// --- A. Top-Level Stats ---
$stats_query = "
    SELECT 
        (SELECT COUNT(*) FROM orders) AS total_orders,
        (SELECT IFNULL(SUM(total_amount), 0) FROM orders WHERE status IN ('paid', 'delivered')) AS total_revenue,
        (SELECT COUNT(*) FROM appointments) AS total_appointments,
        (SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)) AS new_users_30d
";
$stats_result = execute_query($conn, $stats_query);
if ($stats_result && $row = $stats_result->fetch_assoc()) {
    $stats['total_orders'] = (int)$row['total_orders'];
    $stats['total_revenue'] = (float)$row['total_revenue'];
    $stats['total_appointments'] = (int)$row['total_appointments'];
    $stats['new_users'] = (int)$row['new_users_30d'];
}

// --- B. Monthly Trends (Last 6 Months) ---
$trend_query = "
    SELECT 
        DATE_FORMAT(o.created_at, '%Y-%m') AS month_year, 
        YEAR(o.created_at) AS y, 
        MONTH(o.created_at) AS m,
        COUNT(o.order_id) AS order_count, 
        SUM(CASE WHEN o.status IN ('paid', 'delivered') THEN o.total_amount ELSE 0 END) AS monthly_revenue
    FROM orders o
    WHERE o.created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY month_year, y, m
    ORDER BY y ASC, m ASC
";

$trend_result = execute_query($conn, $trend_query);
$revenue_map = [];
$orders_map = [];
$now = new DateTime();
$months_to_check = get_month_labels(6);

// Initialize data maps for the last 6 months (critical for Chart.js arrays)
for ($i = 0; $i < 6; $i++) {
    $date = new DateTime("-$i months");
    $key = $date->format('Y-m');
    $revenue_map[$key] = 0;
    $orders_map[$key] = 0;
}

if ($trend_result) {
    while ($row = $trend_result->fetch_assoc()) {
        $revenue_map[$row['month_year']] = (float)$row['monthly_revenue'];
        $orders_map[$row['month_year']] = (int)$row['order_count'];
    }
}

// Populate the final chart data arrays in chronological order
$monthly_revenue_data = [];
$monthly_orders_data = [];
$month_keys = array_keys($revenue_map);
// Sort keys to ensure array is in ascending chronological order (Apr, May, Jun, etc.)
sort($month_keys);

foreach ($month_keys as $key) {
    $monthly_revenue_data[] = $revenue_map[$key];
    $monthly_orders_data[] = $orders_map[$key];
}

$chart_data['revenue_data'] = $monthly_revenue_data;
$chart_data['orders_data'] = $monthly_orders_data;

// --- C. Service Distribution (Top 5) ---
$services_query = "
    SELECT s.name, COUNT(a.appointment_id) AS count 
    FROM appointments a
    JOIN services s ON a.service_id = s.service_id
    GROUP BY s.name
    ORDER BY count DESC
    LIMIT 5
";
$services_result = execute_query($conn, $services_query);
if ($services_result) {
    while ($row = $services_result->fetch_assoc()) {
        $chart_data['services_distribution'][] = $row;
    }
}

// --- D. Product Distribution (Top 5 by Quantity) ---
$products_query = "
    SELECT p.name, SUM(oi.quantity) AS total_sold 
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    GROUP BY p.name
    ORDER BY total_sold DESC
    LIMIT 5
";
$products_result = execute_query($conn, $products_query);
if ($products_result) {
    while ($row = $products_result->fetch_assoc()) {
        $chart_data['products_distribution'][] = $row;
    }
}


$conn->close();

// Prepare JSON data for JavaScript
$js_stats = json_encode($stats);
$js_chart_data = json_encode($chart_data);

ob_end_flush();
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - FurEverFriends Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@500;600;700;800&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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

            /* Legacy variable names kept for compatibility with inline styles / JS chart configs */
            --primary-blue: var(--purple-600);
            --primary-dark: var(--purple-700);
            --gradient: var(--brand-gradient);
            --primary-light: var(--purple-50);
            --light-bg: var(--bg-top);
            --card-bg: var(--white);
            --text-main: var(--ink);
            --text-secondary: var(--ink-soft);
            --border-color: var(--border);
            --shadow-light: var(--shadow-soft);
            --icon-blue: var(--blue-500);
            --icon-green: var(--success);
            --icon-orange: var(--warning);
            --icon-purple: var(--purple-500);
            --error: var(--danger);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }

        h1, h2, h3, h4 { font-family: 'Baloo 2', sans-serif; }

        body {
            background: linear-gradient(180deg, var(--bg-top) 0%, var(--bg-bottom) 100%);
            color: var(--ink);
            min-height: 100vh;
        }
        a { text-decoration: none; color: inherit; }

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
        .nav-item:hover { background: var(--purple-50); color: var(--purple-600); transform: translateX(3px); }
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
            border: none; background: transparent; outline: none;
            font-family: 'Poppins', sans-serif; font-size: 0.88rem;
            width: 100%; color: var(--ink);
        }
        .topbar-right { display: flex; align-items: center; gap: 1rem; }
        .nav-emoji-icon { font-size: 1.15rem; line-height: 1; filter: saturate(1.15); }
        .search-bar .nav-emoji-icon { font-size: 1rem; }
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

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1.6rem;
        }
        .page-title { display: flex; align-items: center; gap: 0.9rem; }
        .page-title h1 { font-size: 1.5rem; font-weight: 700; color: var(--ink); line-height: 1.2; }
        .page-title .pt-icon {
            width: 46px; height: 46px;
            border-radius: 14px;
            background: var(--brand-gradient);
            color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.15rem;
            box-shadow: 0 8px 18px rgba(124, 58, 237, 0.25);
        }
        .page-sub { font-size: 0.85rem; color: var(--ink-soft); margin-top: 0.15rem; }

        /* Filter Section */
        .filter-section {
            background: var(--card);
            padding: 1.4rem 1.5rem;
            border-radius: var(--radius-lg);
            margin-bottom: 1.6rem;
            box-shadow: var(--shadow-soft);
            border: 1px solid var(--border);
        }
        .filter-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .filter-group { display: flex; flex-direction: column; gap: 0.4rem; }
        .filter-label {
            font-size: 0.78rem; font-weight: 600; color: var(--ink-soft);
            display: flex; align-items: center; gap: 0.4rem;
        }
        .filter-input, .filter-select {
            padding: 0.75rem 1.1rem;
            border: 1px solid var(--border);
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.88rem;
            background: var(--purple-50);
            color: var(--ink);
        }
        .filter-input:focus, .filter-select:focus {
            outline: none; border-color: var(--purple-500);
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.15);
            background: var(--white);
        }
        .filter-actions { display: flex; gap: 1rem; margin-top: 1rem; }
        .filter-btn {
            flex: 1;
            padding: 0.8rem;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            font-size: 0.9rem;
            font-weight: 600;
            transition: all 0.25s ease;
        }
        .btn-apply { background: var(--brand-gradient); color: #fff; box-shadow: 0 10px 20px rgba(124,58,237,0.25); }
        .btn-apply:hover { filter: brightness(1.08); }
        .btn-reset { background: var(--purple-50); color: var(--ink-soft); border: 1px solid var(--border); }
        .btn-reset:hover { background: var(--purple-100); }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.4rem;
            margin-bottom: 1.6rem;
        }
        .stat-card {
            background: var(--card);
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-soft);
            border: 1px solid var(--border);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
        }
        .stat-card:hover { transform: translateY(-5px); box-shadow: var(--shadow-hover); }
        .stat-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem; }
        .stat-icon {
            width: 50px; height: 50px;
            border-radius: 16px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem;
            color: #fff;
        }
        .stat-card:nth-child(1) .stat-icon { background: var(--brand-gradient); }
        .stat-card:nth-child(2) .stat-icon { background: linear-gradient(135deg, #10B981, #059669); }
        .stat-card:nth-child(3) .stat-icon { background: linear-gradient(135deg, #A78BFA, #7C3AED); }
        .stat-card:nth-child(4) .stat-icon { background: linear-gradient(135deg, #F59E0B, #D97706); }
        .stat-trend {
            font-size: 0.78rem; font-weight: 600;
            padding: 0.3rem 0.6rem;
            border-radius: 999px;
            display: flex; align-items: center; gap: 0.3rem;
        }
        .trend-up { background: rgba(16, 185, 129, 0.14); color: #047857; }
        .trend-down { background: rgba(239, 68, 68, 0.14); color: var(--danger); }
        .stat-title {
            font-size: 0.78rem; color: var(--ink-soft); font-weight: 600;
            text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 0.4rem;
        }
        .stat-value { font-size: 1.8rem; font-weight: 700; color: var(--ink); font-family: 'Baloo 2', sans-serif; }

        /* Charts Section */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 1.4rem;
            margin-bottom: 1.6rem;
        }
        .chart-card {
            background: var(--card);
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-soft);
            border: 1px solid var(--border);
            height: 420px;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .chart-container { flex-grow: 1; position: relative; min-height: 0; }
        .chart-container canvas { width: 100% !important; height: 100% !important; }
        .chart-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; }
        .chart-title { font-size: 1.02rem; color: var(--ink); font-weight: 700; font-family: 'Baloo 2', sans-serif; }

        /* Detailed Report Table */
        .table-container {
            background: var(--card);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-soft);
            border: 1px solid var(--border);
            margin-bottom: 1.6rem;
            overflow-x: auto;
        }
        .table-header {
            padding: 1.4rem 1.5rem;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.8rem;
        }
        .table-title { font-size: 1.02rem; font-weight: 700; font-family: 'Baloo 2', sans-serif; }
        .table-search input {
            padding: 0.6rem 1rem;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.85rem;
            background: var(--purple-50);
        }
        .table-search input:focus { outline: none; border-color: var(--purple-500); background: var(--white); }

        table { width: 100%; border-collapse: collapse; min-width: 800px; }
        table thead { background: var(--brand-gradient); }
        table th, table td { padding: 1rem; text-align: left; border-bottom: 1px solid var(--border); }
        table th { color: #fff; font-weight: 600; font-size: 0.76rem; text-transform: uppercase; letter-spacing: 0.05em; }
        table td { font-size: 0.88rem; color: var(--ink); }
        table tbody tr:hover { background: var(--purple-50); }
        table tbody tr:last-child td { border-bottom: none; }

        .status-badge {
            padding: 0.35rem 0.75rem;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 600;
            display: inline-block;
        }
        .status-completed { background: rgba(16, 185, 129, 0.14); color: #047857; }
        .status-pending { background: rgba(245, 158, 11, 0.14); color: #B45309; }
        .status-cancelled { background: rgba(239, 68, 68, 0.14); color: #B91C1C; }

        .pagination { padding: 1rem 1.5rem; display: flex; justify-content: flex-end; gap: 0.5rem; }

        /* Responsive */
        @media (max-width: 900px) {
            .sidebar { transform: translateX(-100%); }
            .main-wrap { margin-left: 0; }
            .search-bar { display: none; }
        }
        @media (max-width: 768px) {
            .content { padding: 1.2rem; }
            .stats-grid { grid-template-columns: 1fr; }
            .charts-grid { grid-template-columns: 1fr; }
            .filter-row { grid-template-columns: 1fr; }
            .filter-actions { flex-direction: column; }
            .chart-card { height: 380px; }
            .page-header { flex-direction: column; align-items: flex-start; }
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
            <a href="admin_dashboard.php" class="nav-item"><span class="nav-emoji">🐾</span><span>Dashboard</span></a>
            <a href="manage_users.php" class="nav-item"><span class="nav-emoji">👥</span><span>Manage Users</span></a>
            <a href="manage_pets.php" class="nav-item"><span class="nav-emoji">🐶</span><span>Manage Pets</span></a>
            <a href="manage_services.php" class="nav-item"><span class="nav-emoji">🛠️</span><span>Manage Services</span></a>
            <a href="manage_products.php" class="nav-item"><span class="nav-emoji">🛒</span><span>Manage Products</span></a>
            <a href="orders.php" class="nav-item"><span class="nav-emoji">📦</span><span>Manage Orders</span></a>
            <a href="appointments.php" class="nav-item"><span class="nav-emoji">📅</span><span>Manage Bookings</span></a>
            <a href="reports.php" class="nav-item active"><span class="nav-emoji">📊</span><span>Reports</span></a>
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
                <input type="text" placeholder="Search reports...">
            </div>
            <div class="topbar-right">
                <div class="profile-chip">
                    <div class="profile-avatar"><?php echo htmlspecialchars($profile_initials); ?></div>
                    <div>
                        <div class="p-name"><?php echo htmlspecialchars($admin_username); ?></div>
                        <div class="p-role">Administrator</div>
                    </div>
                </div>
            </div>
        </header>

        <main class="content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="page-title">
                    <div class="pt-icon"><i class="fas fa-chart-line"></i></div>
                    <div>
                        <h1>Reports &amp; Analytics</h1>
                        <p class="page-sub">Generate insights across the whole platform.</p>
                    </div>
                </div>
            </div>

            <!-- Filter Section -->
            <div class="filter-section">
                <div class="filter-row">
                    <div class="filter-group">
                        <label class="filter-label"><i class="fas fa-calendar"></i> From Date</label>
                        <input type="date" class="filter-input" id="fromDate">
                    </div>
                    <div class="filter-group">
                        <label class="filter-label"><i class="fas fa-calendar"></i> To Date</label>
                        <input type="date" class="filter-input" id="toDate">
                    </div>
                    <div class="filter-group">
                        <label class="filter-label"><i class="fas fa-file-alt"></i> Report Type</label>
                        <select class="filter-select" id="reportType">
                            <option value="all">All Reports</option>
                            <option value="sales">Sales/Revenue</option>
                            <option value="appointments">Appointments</option>
                            <option value="users">Users & Pets</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label class="filter-label"><i class="fas fa-tag"></i> Category</label>
                        <select class="filter-select" id="reportCategory">
                            <option>All Categories</option>
                            <option>Grooming</option>
                            <option>Veterinary</option>
                            <option>Pet Food</option>
                            <option>Accessories</option>
                            <option>Training</option>
                        </select>
                    </div>
                </div>
                <div class="filter-actions">
                    <button class="filter-btn btn-apply" onclick="applyFilters()"><i class="fas fa-check"></i> Apply Filters</button>
                    <button class="filter-btn btn-reset" onclick="resetFilters()"><i class="fas fa-redo"></i> Reset</button>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                        <div class="stat-trend trend-up">
                            <i class="fas fa-arrow-up"></i>
                            <span>12.5%</span>
                        </div>
                    </div>
                    <div class="stat-title">Total Orders</div>
                    <div class="stat-value" id="statOrders" data-target="0">0</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div class="stat-trend trend-up">
                            <i class="fas fa-arrow-up"></i>
                            <span>18.3%</span>
                        </div>
                    </div>
                    <div class="stat-title">Total Revenue</div>
                    <div class="stat-value" id="statRevenue" data-target="0">$0.00</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="stat-trend trend-up">
                            <i class="fas fa-arrow-up"></i>
                            <span>8.7%</span>
                        </div>
                    </div>
                    <div class="stat-title">Total Appointments</div>
                    <div class="stat-value" id="statAppointments" data-target="0">0</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <div class="stat-trend trend-down">
                            <i class="fas fa-arrow-down"></i>
                            <span>3.2%</span>
                        </div>
                    </div>
                    <div class="stat-title">New Users (30 Days)</div>
                    <div class="stat-value" id="statUsers" data-target="0">0</div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="charts-grid">
                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">Revenue Trends</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>

                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">Orders by Month</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="ordersChart"></canvas>
                    </div>
                </div>

                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">Services Distribution</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="servicesChart"></canvas>
                    </div>
                </div>

                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">Products Sold (Quantity)</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="productsChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Detailed Report Table -->
            <div class="table-container">
                <div class="table-header">
                    <h3 class="table-title">Detailed Transaction Report</h3>
                    <div class="table-search">
                        <input type="text" class="search-input" placeholder="Search Report Results...">
                    </div>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th><i class="fas fa-sort"></i> ID</th>
                            <th><i class="fas fa-sort"></i> Date</th>
                            <th><i class="fas fa-sort"></i> Customer</th>
                            <th><i class="fas fa-sort"></i> Pet</th>
                            <th><i class="fas fa-sort"></i> Type</th>
                            <th><i class="fas fa-sort"></i> Amount</th>
                            <th><i class="fas fa-sort"></i> Status</th>
                        </tr>
                    </thead>
                    <tbody id="reportTableBody">
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 20px; color: var(--text-secondary);">Apply filters or select a chart above to view detailed data.</td>
                        </tr>
                    </tbody>
                </table>
                <div class="pagination" id="paginationControls">
                    <!-- Pagination populated by JS -->
                </div>
            </div>
        </main>
    </div>

    <script>
        // Data injected from PHP
        const DYNAMIC_STATS = <?php echo $js_stats; ?>;
        const DYNAMIC_CHARTS = <?php echo $js_chart_data; ?>;

        let revenueChartInstance = null;
        let ordersChartInstance = null;
        let servicesChartInstance = null;
        let productsChartInstance = null;
        
        // --- Core Functions ---
        
        function formatCurrency(amount) {
            return '$' + parseFloat(amount).toFixed(2).toLocaleString();
        }
        
        function getStatusClass(status) {
            status = status.toLowerCase();
            if (status.includes('completed') || status.includes('delivered') || status.includes('paid')) return 'status-completed';
            if (status.includes('pending') || status.includes('confirmed')) return 'status-pending';
            if (status.includes('cancelled')) return 'status-cancelled';
            return 'status-pending';
        }

        // Animated Counter for Stats
        function animateValue(element, start, end, duration, isPrice = false) {
            let startTimestamp = null;
            const step = (timestamp) => {
                if (!startTimestamp) startTimestamp = timestamp;
                const progress = Math.min((timestamp - startTimestamp) / duration, 1);
                const value = progress < 1 ? Math.floor(progress * (end - start) + start) : end;
                
                let displayValue;
                if (isPrice) {
                    displayValue = formatCurrency(value);
                } else {
                    displayValue = Math.floor(value).toLocaleString();
                }

                element.textContent = displayValue;
                if (progress < 1) {
                    window.requestAnimationFrame(step);
                } else {
                    element.textContent = isPrice ? formatCurrency(end) : end.toLocaleString();
                }
            };
            window.requestAnimationFrame(step);
        }

        function updateStatsDisplay() {
            // Update Data-Targets
            document.getElementById('statOrders').setAttribute('data-target', DYNAMIC_STATS.total_orders);
            document.getElementById('statRevenue').setAttribute('data-target', DYNAMIC_STATS.total_revenue);
            document.getElementById('statAppointments').setAttribute('data-target', DYNAMIC_STATS.total_appointments);
            document.getElementById('statUsers').setAttribute('data-target', DYNAMIC_STATS.new_users);

            // Animate
            const duration = 1500;
            animateValue(document.getElementById('statOrders'), 0, DYNAMIC_STATS.total_orders, duration, false);
            animateValue(document.getElementById('statRevenue'), 0, DYNAMIC_STATS.total_revenue, duration, true);
            animateValue(document.getElementById('statAppointments'), 0, DYNAMIC_STATS.total_appointments, duration, false);
            animateValue(document.getElementById('statUsers'), 0, DYNAMIC_STATS.new_users, duration, false);
        }

        // --- Chart Initialization ---

        function initCharts() {
            // A. Revenue Chart (Line)
            const revenueCtx = document.getElementById('revenueChart').getContext('2d');
            revenueChartInstance = new Chart(revenueCtx, {
                type: 'line',
                data: {
                    labels: DYNAMIC_CHARTS.revenue_months,
                    datasets: [{
                        label: 'Revenue',
                        data: DYNAMIC_CHARTS.revenue_data,
                        borderColor: '#7C3AED',
                        backgroundColor: 'rgba(124, 58, 237, 0.14)',
                        borderWidth: 3,
                        tension: 0.4,
                        fill: true,
                        pointBackgroundColor: '#7C3AED',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false, // CRITICAL for controlled height
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#241F42',
                            padding: 10,
                            cornerRadius: 8,
                            callbacks: {
                                label: function(context) { return formatCurrency(context.parsed.y); }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { color: '#6E6A8E', callback: function(value) { return formatCurrency(value); } },
                            grid: { color: '#ECE8FB' }
                        },
                        x: {
                            ticks: { color: '#6E6A8E' },
                            grid: { display: false }
                        }
                    }
                }
            });

            // B. Orders Chart (Bar)
            const ordersCtx = document.getElementById('ordersChart').getContext('2d');
            ordersChartInstance = new Chart(ordersCtx, {
                type: 'bar',
                data: {
                    labels: DYNAMIC_CHARTS.orders_months,
                    datasets: [{
                        label: 'Orders',
                        data: DYNAMIC_CHARTS.orders_data,
                        backgroundColor: '#3B82F6',
                        hoverBackgroundColor: '#2563EB',
                        borderRadius: 6,
                        maxBarThickness: 42
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false, // CRITICAL for controlled height
                    plugins: {
                        legend: { display: false },
                        tooltip: { backgroundColor: '#241F42', padding: 10, cornerRadius: 8 }
                    },
                    scales: {
                        y: { beginAtZero: true, ticks: { color: '#6E6A8E' }, grid: { color: '#ECE8FB' } },
                        x: { ticks: { color: '#6E6A8E' }, grid: { display: false } }
                    }
                }
            });

            // C. Services Distribution (Doughnut)
            const servicesCtx = document.getElementById('servicesChart').getContext('2d');
            const serviceLabels = DYNAMIC_CHARTS.services_distribution.map(s => s.name);
            const serviceData = DYNAMIC_CHARTS.services_distribution.map(s => s.count);
            
            const serviceColors = ['#7C3AED', '#3B82F6', '#10B981', '#F59E0B', '#EC4899'];

            servicesChartInstance = new Chart(servicesCtx, {
                type: 'doughnut',
                data: {
                    labels: serviceLabels,
                    datasets: [{
                        data: serviceData,
                        backgroundColor: serviceColors,
                        borderColor: '#ffffff',
                        borderWidth: 3,
                        hoverOffset: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false, // CRITICAL for controlled height
                    cutout: '62%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { color: '#241F42', padding: 10, boxWidth: 11, boxHeight: 11, font: { size: 11 } }
                        },
                        tooltip: {
                            backgroundColor: '#241F42',
                            padding: 10,
                            cornerRadius: 8,
                            callbacks: {
                                label: function(context) {
                                    const total = serviceData.reduce((acc, val) => acc + val, 0);
                                    const percentage = total ? ((context.parsed * 100) / total).toFixed(1) : 0;
                                    return `${context.label}: ${context.parsed} (${percentage}%)`;
                                }
                            }
                        }
                    }
                }
            });
            
            // D. Products Sold (Pie)
            const productsCtx = document.getElementById('productsChart').getContext('2d');
            const productLabels = DYNAMIC_CHARTS.products_distribution.map(p => p.name);
            const productData = DYNAMIC_CHARTS.products_distribution.map(p => p.total_sold);
            
            productsChartInstance = new Chart(productsCtx, {
                type: 'pie',
                data: {
                    labels: productLabels,
                    datasets: [{
                        data: productData,
                        backgroundColor: ['#2563EB', '#8B5CF6', '#06B6D4', '#F59E0B', '#F43F5E'],
                        borderColor: '#ffffff',
                        borderWidth: 3,
                        hoverOffset: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false, // CRITICAL for controlled height
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { color: '#241F42', padding: 10, boxWidth: 11, boxHeight: 11, font: { size: 11 } }
                        },
                        tooltip: {
                            backgroundColor: '#241F42',
                            padding: 10,
                            cornerRadius: 8,
                            callbacks: {
                                label: function(context) {
                                    const total = productData.reduce((acc, val) => acc + val, 0);
                                    const percentage = total ? ((context.parsed * 100) / total).toFixed(1) : 0;
                                    return `${context.label}: ${context.parsed} units (${percentage}%)`;
                                }
                            }
                        }
                    }
                }
            });
        }
        
        // --- Placeholder Functions (UI Interaction) ---
        
        function renderDetailedTable(data = null) {
            const tbody = document.getElementById('reportTableBody');
            if (!data || data.length === 0) {
                 tbody.innerHTML = '<tr><td colspan="7" style="text-align: center; padding: 20px; color: var(--text-secondary);">Apply filters or select a chart above to view detailed data.</td></tr>';
                 return;
            }
            
            // This is placeholder logic as PHP didn't fetch detailed transactions
            const html = data.map(item => `
                <tr>
                    <td>#TXN${item.id}</td>
                    <td>${item.date}</td>
                    <td>${item.customer}</td>
                    <td>${item.pet}</td>
                    <td>${item.type}</td>
                    <td>${formatCurrency(item.amount)}</td>
                    <td><span class="status-badge ${getStatusClass(item.status)}">${item.status}</span></td>
                </tr>
            `).join('');
            
            tbody.innerHTML = html;
        }

        function applyFilters() {
            const fromDate = document.getElementById('fromDate').value;
            const toDate = document.getElementById('toDate').value;
            const reportType = document.getElementById('reportType').value;
            const category = document.getElementById('reportCategory').value;
            
            Swal.fire({
                title: 'Filters Applied',
                html: `Report Type: <strong>${reportType}</strong><br>Category: <strong>${category}</strong><br>Dates: ${fromDate} to ${toDate}<br>Data fetching simulated.`,
                icon: 'info',
                confirmButtonColor: 'var(--primary-blue)'
            });
        }

        function resetFilters() {
            document.getElementById('fromDate').value = '';
            document.getElementById('toDate').value = '';
            document.getElementById('reportType').value = 'all';
            document.getElementById('reportCategory').value = 'All Categories';
            Swal.fire({
                title: 'Filters Reset',
                icon: 'success',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 2000
            });
        }
        
        // --- Initialization ---
        document.addEventListener('DOMContentLoaded', () => {
            updateStatsDisplay();
            initCharts();
        });
    </script>
</body>