<?php
session_start();

// ----------------------------------------------------
// CRITICAL: FIXES FOR NON-JSON ERROR
// ----------------------------------------------------
// Start output buffering immediately to catch rogue characters/errors.
ob_start();

// ------------------------------------
// 1. AUTHENTICATION & DB SETUP
// ------------------------------------
// Protect the page: Redirect if user is not logged in as admin
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true) {
    header("Location: admin_login.php");
    // CRITICAL: MUST clean buffer before redirect if ob_start() is used.
    ob_end_clean(); 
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

// Connect once for the entire script execution
$conn = @new mysqli($host, $username_db, $password_db, $database);

if ($conn->connect_error) {
    // If the connection fails, we die here and prevent further script execution.
    // This provides a cleaner error than a non-JSON response later on.
    ob_end_clean();
    die("Database connection failed: " . $conn->connect_error);
}

// ------------------------------------
// 2. HELPER FUNCTIONS
// ------------------------------------

function execute_query($conn, $sql) {
    if ($result = $conn->query($sql)) {
        return $result;
    } else {
        // Log SQL errors instead of outputting them directly, which would break JSON.
        error_log("SQL Error: " . $conn->error . "\nQuery: " . $sql);
        return false;
    }
}

// The rest of the helper functions remain here...
function format_currency($amount) {
    return '$' . number_format($amount, 2);
}

function get_status_class_order($status) {
    $status = strtolower($status);
    switch ($status) {
        case 'pending': 
        case 'paid': return 'status-pending';
        case 'shipped': return 'status-shipped';
        case 'delivered': 
        case 'completed': return 'status-delivered';
        case 'cancelled': return 'status-cancelled';
        default: return 'status-pending';
    }
}

function get_payment_class($status) {
    $status = strtolower($status);
    // Assuming status is 'paid' or 'delivered' or 'completed' means payment is processed
    if ($status === 'paid' || $status === 'delivered' || $status === 'completed') return 'payment-paid';
    return 'payment-unpaid';
}


// ------------------------------------
// 3. ACTION HANDLING (CRUD Operations) - THIS BLOCK ONLY RESPONDS TO AJAX
// ------------------------------------

if (isset($_POST['action'])) {
    // CRITICAL FIX: Clean all output captured by ob_start() before JSON response.
    ob_clean(); 
    
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];
    $action = $_POST['action'];
    $orderId = (int)($_POST['order_id'] ?? 0);
    // Sanitize the status value for safe use in SQL
    $status = $conn->real_escape_string($_POST['status'] ?? '');

    if ($orderId > 0) {
        switch ($action) {
            case 'update_status':
                // Normalize status to one of the database values if user selects the combined option in the dropdown
                if ($status === 'pending/paid') $status = 'pending';
                if ($status === 'delivered/completed') $status = 'delivered';
                
                $sql = "UPDATE orders SET status='{$status}' WHERE order_id = {$orderId}";
                if (execute_query($conn, $sql)) {
                    $response['success'] = true;
                    $response['message'] = "Order #{$orderId} status updated to '{$status}' successfully.";
                } else {
                    $response['message'] = "Failed to update status. SQL error logged.";
                }
                break;

            case 'delete':
                // It's safer to delete items first if foreign key constraints exist
                $conn->begin_transaction();
                $sql_items = "DELETE FROM order_items WHERE order_id = {$orderId}";
                $sql_order = "DELETE FROM orders WHERE order_id = {$orderId}";

                if (execute_query($conn, $sql_items) !== false && execute_query($conn, $sql_order) !== false) {
                    $conn->commit();
                    $response['success'] = true;
                    $response['message'] = "Order #{$orderId} deleted successfully.";
                } else {
                    $conn->rollback();
                    $response['message'] = "Failed to delete order. SQL error logged.";
                }
                break;
        }
    } else {
        $response['message'] = "Invalid Order ID.";
    }

    echo json_encode($response);
    // Check if $conn is open before closing
    if ($conn && !$conn->connect_error) {
        $conn->close();
    }
    exit(); // IMPORTANT: Stops script execution immediately after sending JSON
}

// ------------------------------------
// 4. DATA FETCHING (for initial page load - GET requests)
// ------------------------------------

$orders_data = [];

$sql_all_orders = "
    SELECT 
        o.order_id, 
        u.user_id,
        u.name AS user_name, 
        o.total_amount, 
        o.status,
        o.created_at,
        u.address,
        u.phone
    FROM orders o
    JOIN users u ON o.user_id = u.user_id
    ORDER BY o.created_at DESC";


if ($conn && $result = execute_query($conn, $sql_all_orders)) {
    while ($order_row = $result->fetch_assoc()) {
        $orderId = $order_row['order_id'];
        $items_sql = "
            SELECT 
                oi.quantity, 
                oi.price, 
                p.name AS product_name 
            FROM order_items oi
            JOIN products p ON oi.product_id = p.id
            WHERE oi.order_id = {$orderId}";
        
        $items_result = execute_query($conn, $items_sql);
        $order_items = [];
        if ($items_result) {
            while($item = $items_result->fetch_assoc()) {
                $order_items[] = $item;
            }
            // Check if $items_result is a result set before calling close()
            if ($items_result instanceof mysqli_result) {
                $items_result->close();
            }
        }

        $order_row['items'] = $order_items;
        $orders_data[] = $order_row;
    }
    // Check if $result is a result set before calling close()
    if ($result instanceof mysqli_result) {
        $result->close();
    }
}

// Check if $conn is still open before closing
if ($conn && !$conn->connect_error) {
    $conn->close();
}

// Prepare JSON data for JavaScript
$js_orders_data = json_encode($orders_data);
// Stop output buffering before sending the HTML content
ob_end_flush();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@500;600;700;800&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

            /* Legacy variable names kept for compatibility with inline styles / JS, remapped to the new theme */
            --primary-blue: var(--purple-600);
            --primary-dark: var(--purple-700);
            --primary-light: var(--purple-50);
            --card-bg: var(--white);
            --text-main: var(--ink);
            --text-secondary: var(--ink-soft);
            --border-color: var(--border);
            --color-warning: var(--warning);
            --color-info: var(--blue-500);
            --color-success: var(--success);
            --color-danger: var(--danger);
            --light-warning: rgba(245, 158, 11, 0.14);
            --light-info: rgba(59, 130, 246, 0.14);
            --light-success: rgba(16, 185, 129, 0.14);
            --light-danger: rgba(239, 68, 68, 0.14);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Poppins', sans-serif;
            color: var(--ink);
            background: linear-gradient(180deg, var(--bg-top) 0%, var(--bg-bottom) 100%);
            min-height: 100vh;
        }

        h1, h2, h3, h4 { font-family: 'Baloo 2', sans-serif; }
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

        /* Stats bar */
        .stats-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.2rem;
            margin-bottom: 1.6rem;
        }
        .stat-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 1.4rem 1.5rem;
            box-shadow: var(--shadow-soft);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
        }
        .stat-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-hover); }
        .stat-value { font-size: 1.5rem; font-weight: 700; font-family: 'Baloo 2', sans-serif; color: var(--ink); }
        .stat-label { font-size: 0.8rem; color: var(--ink-soft); margin-top: 0.2rem; }
        .stat-icon {
            width: 46px; height: 46px;
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem;
            color: #fff;
            flex-shrink: 0;
        }
        .stat-card:nth-child(1) .stat-icon { background: var(--brand-gradient); }
        .stat-card:nth-child(2) .stat-icon { background: linear-gradient(135deg, #F59E0B, #D97706); }
        .stat-card:nth-child(3) .stat-icon { background: linear-gradient(135deg, #10B981, #059669); }
        .stat-card:nth-child(4) .stat-icon { background: linear-gradient(135deg, #3B82F6, #2563EB); }

        /* Filter Bar */
        .filter-bar {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-soft);
            padding: 1.3rem 1.5rem;
            margin-bottom: 1.6rem;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: center;
        }
        .search-box { flex: 1; min-width: 250px; position: relative; }
        .search-box input {
            width: 100%;
            padding: 0.75rem 1.1rem 0.75rem 2.6rem;
            border: 1px solid var(--border);
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.88rem;
            background: var(--purple-50);
            color: var(--ink);
            transition: all 0.25s ease;
        }
        .search-box input:focus {
            outline: none;
            border-color: var(--purple-500);
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.15);
            background: var(--white);
        }
        .search-box i {
            position: absolute; left: 1rem; top: 50%; transform: translateY(-50%);
            color: var(--ink-soft); font-size: 0.85rem;
        }
        .filter-select {
            padding: 0.75rem 1.1rem;
            border: 1px solid var(--border);
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.88rem;
            cursor: pointer;
            background: var(--purple-50);
            color: var(--ink);
            min-width: 170px;
        }
        .filter-select:focus { outline: none; border-color: var(--purple-500); background: var(--white); }

        /* Table */
        .table-container {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-soft);
            overflow: hidden;
            overflow-x: auto;
        }
        table { width: 100%; border-collapse: collapse; min-width: 950px; }
        thead { background: var(--brand-gradient); color: #fff; }
        th {
            padding: 1.05rem 1rem;
            text-align: left;
            font-weight: 600;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }
        td { padding: 1rem; border-bottom: 1px solid var(--border); font-size: 0.88rem; color: var(--ink); vertical-align: middle; }
        tbody tr:hover { background: var(--purple-50); }
        tbody tr:last-child td { border-bottom: none; }
        .order-id { font-weight: 600; color: var(--purple-600); }

        /* Badges */
        .status-badge, .payment-badge {
            padding: 0.35rem 0.8rem;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 600;
            display: inline-block;
        }
        .status-pending, .payment-unpaid { background: var(--light-warning); color: #B45309; }
        .status-shipped { background: var(--light-info); color: var(--blue-600); }
        .status-delivered, .payment-paid { background: var(--light-success); color: #047857; }
        .status-cancelled { background: var(--light-danger); color: #B91C1C; }

        /* Order Status Dropdown */
        .status-select {
            padding: 0.5rem 0.7rem;
            border-radius: 10px;
            border: 1px solid var(--border);
            cursor: pointer;
            background: var(--white);
            font-family: 'Poppins', sans-serif;
            font-size: 0.78rem;
            font-weight: 600;
            transition: border-color 0.2s ease;
        }
        .status-select:focus { outline: none; border-color: var(--purple-500); }

        /* Actions */
        .action-btns { display: flex; gap: 0.5rem; white-space: nowrap; }
        .action-btn {
            width: 34px; height: 34px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            transition: all 0.25s ease;
            font-size: 0.9rem;
        }
        .action-btn:hover { transform: translateY(-2px) scale(1.06); }
        .view-btn { background: linear-gradient(135deg, var(--ink), #3a3163); color: #fff; }
        .print-btn { background: var(--purple-50); color: var(--blue-600); width: auto; padding: 0 1rem; gap: 0.5rem; border-radius: 12px; font-family: 'Poppins', sans-serif; font-weight: 600; font-size: 0.85rem; }
        .print-btn:hover { background: var(--blue-500); color: #fff; }
        .delete-btn { background: linear-gradient(135deg, #F87171, var(--danger)); color: #fff; }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(36, 31, 66, 0.55);
            backdrop-filter: blur(8px);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }
        .modal.active { display: flex; }
        .modal-content {
            background: var(--white);
            border-radius: var(--radius-lg);
            width: 90%;
            max-width: 600px;
            padding: 0;
            box-shadow: var(--shadow-hover);
            max-height: 85vh;
            overflow-y: auto;
        }
        .modal-header {
            background: var(--brand-gradient);
            color: #fff;
            padding: 1.7rem 2rem;
            border-radius: var(--radius-lg) var(--radius-lg) 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .modal-title { font-size: 1.2rem; font-weight: 700; font-family: 'Baloo 2', sans-serif; }
        .close-btn { background: none; border: none; font-size: 1.4rem; color: #fff; cursor: pointer; line-height: 1; }
        .modal-body { padding: 1.8rem 2rem; }
        .modal-details p { margin-bottom: 0.6rem; font-size: 0.9rem; color: var(--ink); }
        .modal-details strong { color: var(--ink-soft); font-weight: 600; margin-right: 0.3rem; }

        .item-list { margin-top: 1.2rem; border-top: 1px solid var(--border); padding-top: 1rem; }
        .item-list h3 { font-size: 1rem; margin-bottom: 0.7rem; color: var(--purple-700); font-family: 'Baloo 2', sans-serif; }
        .item-row {
            display: flex; justify-content: space-between;
            padding: 0.55rem 0;
            border-bottom: 1px dashed var(--border);
            font-size: 0.86rem;
        }
        .item-name { font-weight: 500; color: var(--ink); }
        .item-qty { color: var(--ink-soft); }
        .item-price { font-weight: 600; color: var(--ink); }

        .modal-footer {
            margin-top: 0;
            padding: 1.3rem 2rem;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: flex-end;
        }

        /* Responsive */
        @media (max-width: 900px) {
            .sidebar { transform: translateX(-100%); }
            .main-wrap { margin-left: 0; }
            .search-bar { display: none; }
        }
        @media (max-width: 768px) {
            .content { padding: 1.2rem; }
            .stats-bar { grid-template-columns: 1fr; }
            .filter-bar { flex-direction: column; align-items: stretch; }
            table { min-width: 700px; }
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
            <a href="orders.php" class="nav-item active"><span class="nav-emoji">📦</span><span>Manage Orders</span></a>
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
                <input type="text" placeholder="Search orders...">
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

            <div class="page-header">
                <div class="page-title">
                    <div class="pt-icon"><i class="fas fa-box"></i></div>
                    <div>
                        <h1>Manage Orders</h1>
                        <p class="page-sub">Track every product order from request to check-out.</p>
                    </div>
                </div>
            </div>

        <div class="stats-bar">
            <div class="stat-card">
                <div>
                    <div class="stat-value" id="totalOrdersCount">0</div>
                    <div class="stat-label">Total Orders</div>
                </div>
                <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
            </div>
            <div class="stat-card">
                <div>
                    <div class="stat-value" id="pendingOrdersCount">0</div>
                    <div class="stat-label">Pending Orders</div>
                </div>
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
            </div>
            <div class="stat-card">
                <div>
                    <div class="stat-value" id="deliveredOrdersCount">0</div>
                    <div class="stat-label">Delivered Orders</div>
                </div>
                <div class="stat-icon"><i class="fas fa-check-double"></i></div>
            </div>
            <div class="stat-card">
                <div>
                    <div class="stat-value" id="totalRevenueAmount">$0.00</div>
                    <div class="stat-label">Total Revenue</div>
                </div>
                <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
            </div>
        </div>

        <div class="filter-bar">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Search by Order ID or Customer Name" onkeyup="filterTable()">
            </div>
            <select class="filter-select" id="statusFilter" onchange="filterTable()">
                <option value="">All Statuses</option>
                <option value="pending">Pending</option>
                <option value="shipped">Shipped</option>
                <option value="delivered">Delivered</option>
                <option value="cancelled">Cancelled</option>
            </select>
            <select class="filter-select" id="dateSort" onchange="filterTable()">
                <option value="newest">Newest First</option>
                <option value="oldest">Oldest First</option>
            </select>
        </div>

        <div class="table-container">
            <table id="ordersTable">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Order Date</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="tableBody">
                    </tbody>
            </table>
        </div>

        </main>
    </div>

    <div class="modal" id="viewModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="viewModalTitle">Order Details #ID</h2>
                <button class="close-btn" onclick="closeModal('viewModal')">&times;</button>
            </div>
            <div class="modal-body" id="viewModalBody">
                </div>
            <div class="modal-footer">
                <button class="action-btn print-btn" title="Print Invoice" onclick="printInvoice()"><i class="fas fa-print"></i> Print Invoice</button>
            </div>
        </div>
    </div>
    
    <script>
        // Data injected from PHP
        let allOrders = <?php echo $js_orders_data; ?>.map(order => ({
            ...order,
            order_id: parseInt(order.order_id),
            total_amount: parseFloat(order.total_amount)
        }));
        
        let filteredOrders = [...allOrders];

        // --- Core Helper Functions ---

        function getStatusClass(status) {
            status = status.toLowerCase();
            // Grouping: Pending/Paid -> Pending Style
            if (status.includes('pending') || status.includes('paid')) return 'status-pending';
            if (status.includes('shipped')) return 'status-shipped';
            // Grouping: Delivered/Completed -> Delivered Style
            if (status.includes('delivered') || status.includes('completed')) return 'status-delivered';
            if (status.includes('cancelled')) return 'status-cancelled';
            return 'status-pending';
        }

        function getPaymentClass(status) {
            status = status.toLowerCase();
            if (status.includes('paid') || status.includes('delivered') || status.includes('completed')) return 'payment-paid';
            return 'payment-unpaid';
        }

        function formatCurrency(amount) {
            return `$${parseFloat(amount).toFixed(2)}`;
        }

        // --- Rendering Functions ---
        
        function updateStats() {
            const totalOrders = allOrders.length;
            let pendingOrders = 0;
            let deliveredOrders = 0;
            let totalRevenue = 0;

            allOrders.forEach(order => {
                // FIXED: parseFloat is required because the database might return strings
                totalRevenue += parseFloat(order.total_amount); 
                const status = order.status.toLowerCase();
                
                if (status === 'pending' || status === 'paid') {
                    pendingOrders++;
                }
                if (status === 'delivered' || status === 'completed') {
                    deliveredOrders++;
                }
            });

            document.getElementById('totalOrdersCount').textContent = totalOrders;
            document.getElementById('pendingOrdersCount').textContent = pendingOrders;
            document.getElementById('deliveredOrdersCount').textContent = deliveredOrders;
            // FIXED: Ensure totalRevenue is passed as a number to formatCurrency
            document.getElementById('totalRevenueAmount').textContent = formatCurrency(totalRevenue); 
        }

        function renderTable() {
            const tbody = document.getElementById('tableBody');
            
            if (filteredOrders.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" style="text-align: center; color: var(--text-secondary); padding: 30px;">No orders match your criteria.</td></tr>';
                return;
            }

            tbody.innerHTML = filteredOrders.map(order => `
                <tr>
                    <td><span class="order-id">#ORD-${order.order_id}</span></td>
                    <td>${order.user_name}</td>
                    <td><strong>${formatCurrency(order.total_amount)}</strong></td>
                    <td>${order.created_at.substring(0, 10)}</td>
                    <td>
                        <select class="status-select ${getStatusClass(order.status)}" 
                                onchange="updateOrderStatus(${order.order_id}, this.value)">
                            <option value="pending" ${order.status.toLowerCase() === 'pending' || order.status.toLowerCase() === 'paid' ? 'selected' : ''}>Pending/Paid</option>
                            <option value="shipped" ${order.status.toLowerCase() === 'shipped' ? 'selected' : ''}>Shipped</option>
                            <option value="delivered" ${order.status.toLowerCase() === 'delivered' || order.status.toLowerCase() === 'completed' ? 'selected' : ''}>Delivered/Completed</option>
                            <option value="cancelled" ${order.status.toLowerCase() === 'cancelled' ? 'selected' : ''}>Cancelled</option>
                        </select>
                    </td>
                    <td><span class="payment-badge ${getPaymentClass(order.status)}">${getPaymentClass(order.status) === 'payment-paid' ? 'Paid' : 'Unpaid'}</span></td>
                    <td>
                        <div class="action-btns">
                            <button class="action-btn view-btn" title="View Details" onclick="viewOrderDetails(${order.order_id})">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="action-btn delete-btn" title="Delete" onclick="deleteOrder(${order.order_id})">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        function filterTable() {
            const searchValue = document.getElementById('searchInput').value.toLowerCase();
            const statusFilter = document.getElementById('statusFilter').value.toLowerCase(); // Ensure lowercase
            const dateSort = document.getElementById('dateSort').value;

            filteredOrders = allOrders.filter(order => {
                const orderIdStr = `#ord-${order.order_id}`;
                const orderStatus = order.status.toLowerCase();
                
                const matchesSearch = orderIdStr.includes(searchValue) || 
                                      order.user_name.toLowerCase().includes(searchValue);
                
                // FIXED: Status matching logic to group statuses for filtering
                let matchesStatus = !statusFilter; 

                if (statusFilter) {
                    if (statusFilter === 'pending' && (orderStatus === 'pending' || orderStatus === 'paid')) {
                        matchesStatus = true;
                    } else if (statusFilter === 'delivered' && (orderStatus === 'delivered' || orderStatus === 'completed')) {
                        matchesStatus = true;
                    } else if (orderStatus.includes(statusFilter)) {
                        matchesStatus = true;
                    }
                }
                
                return matchesSearch && matchesStatus;
            });

            // Sorting
            if (dateSort === 'newest') {
                filteredOrders.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
            } else if (dateSort === 'oldest') {
                filteredOrders.sort((a, b) => new Date(a.created_at) - new Date(b.created_at));
            }

            renderTable();
        }

        // --- Action Handlers ---

        function viewOrderDetails(orderId) {
            const order = allOrders.find(o => o.order_id === orderId);
            if (!order) return;

            document.getElementById('viewModalTitle').textContent = `Order Details #ORD-${order.order_id}`;
            const modalBody = document.getElementById('viewModalBody');

            let itemsHtml = order.items.map(item => `
                <div class="item-row">
                    <span class="item-name">${item.product_name}</span>
                    <span class="item-qty">x${item.quantity}</span>
                    <span class="item-price">${formatCurrency(item.price * item.quantity)}</span>
                </div>
            `).join('');
            
            if (order.items.length === 0) {
                 itemsHtml = '<p style="color: var(--color-danger);">No items found for this order. (Data inconsistency)</p>';
            }

            modalBody.innerHTML = `
                <div class="modal-details">
                    <p><strong>Customer:</strong> ${order.user_name}</p>
                    <p><strong>Total Amount:</strong> ${formatCurrency(order.total_amount)}</p>
                    <p><strong>Order Date:</strong> ${order.created_at.substring(0, 10)}</p>
                    <p><strong>Status:</strong> <span class="status-badge ${getStatusClass(order.status)}">${order.status.charAt(0).toUpperCase() + order.status.slice(1)}</span></p>
                    <p><strong>Shipping Address:</strong> ${order.address || 'N/A'}</p>
                    <p><strong>Customer Phone:</strong> ${order.phone || 'N/A'}</p>
                </div>

                <div class="item-list">
                    <h3>Order Items</h3>
                    ${itemsHtml}
                </div>
            `;

            document.getElementById('viewModal').classList.add('active');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        function updateOrderStatus(orderId, newStatus) {
            Swal.fire({
                title: 'Confirm Status Change',
                html: `Change status of Order **#ORD-${orderId}** to **${newStatus.toUpperCase()}**?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#4E6B2A',
                cancelButtonColor: '#93815F',
                confirmButtonText: 'Yes, Update'
            }).then((result) => {
                if (result.isConfirmed) {
                    postAction('update_status', { order_id: orderId, status: newStatus }, `Status updated to ${newStatus}.`);
                } else {
                     // Revert the dropdown value if cancelled
                    const order = allOrders.find(o => o.order_id === orderId);
                    // Find the select element and set its value back to the original status
                    document.querySelector(`select[onchange*="${orderId}"]`).value = order.status.toLowerCase();
                }
            });
        }

        function deleteOrder(orderId) {
            Swal.fire({
                title: 'Are you sure?',
                html: `This will permanently delete **Order #ORD-${orderId}** and all associated items.`,
                icon: 'error',
                showCancelButton: true,
                confirmButtonColor: '#8A3F27',
                cancelButtonColor: '#93815F',
                confirmButtonText: 'Yes, Delete It!'
            }).then((result) => {
                if (result.isConfirmed) {
                    postAction('delete', { order_id: orderId }, 'Order deleted successfully.');
                }
            });
        }
        
        function printInvoice() {
            Swal.fire({
                title: 'Printing Invoice',
                text: 'Printing functionality simulated. In a live system, this would generate a PDF.',
                icon: 'info',
                confirmButtonColor: '#96602F'
            });
            // window.print() can be used here in a real application
        }


        async function postAction(action, data, successMessage) {
            data.action = action; // Add action to the data payload
            const urlEncodedData = new URLSearchParams(data).toString();

            const response = await fetch('orders.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: urlEncodedData
            });
            
            const contentType = response.headers.get("content-type");
            if (!contentType || !contentType.includes("application/json")) {
                Swal.fire({
                    title: 'System Error!',
                    text: 'Received non-JSON response from server. Check PHP setup or SQL errors. (Debugging suggestion: Check for PHP errors or output before the closing `?>` tag)',
                    icon: 'error',
                    confirmButtonColor: '#8A3F27'
                });
                return;
            }
            
            const result = await response.json();
            
            if (result.success) {
                Swal.fire({
                    title: 'Success!',
                    text: result.message || successMessage,
                    icon: 'success',
                    confirmButtonColor: '#B8763D'
                }).then(() => {
                    window.location.reload(); // Reload to fetch fresh data
                });
            } else {
                 Swal.fire({
                    title: 'Error!',
                    text: result.message || 'Operation failed due to a server error.',
                    icon: 'error',
                    confirmButtonColor: '#8A3F27'
                });
            }
        }

        // --- Initialization ---
        document.addEventListener('DOMContentLoaded', () => {
            updateStats();
            filterTable();
        });
    </script>