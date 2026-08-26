<?php
session_start();

// ------------------------------------
// 1. AUTHENTICATION & DB SETUP
// ------------------------------------
// Protect the page: Redirect if user is not logged in as admin
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// Display-only values for the shared topbar/profile chip (matches admin_dashboard.php's UI; no auth/session logic changed)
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

// Function to safely execute a query and return results or false
function execute_query($conn, $sql) {
    if ($result = $conn->query($sql)) {
        return $result;
    } else {
        error_log("SQL Error: " . $conn->error . "\nQuery: " . $sql);
        return false;
    }
}

// ------------------------------------
// 3. ACTION HANDLING (CRUD Operations)
// ------------------------------------

if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];

    switch ($_POST['action']) {
        case 'delete':
            $userId = (int)$_POST['user_id'];
            // Foreign key constraints on 'orders', 'pets', 'appointments' are set to CASCADE/SET NULL, so deleting the user should clean up related records.
            $sql = "DELETE FROM users WHERE user_id = {$userId}";
            if (execute_query($conn, $sql)) {
                $response['success'] = true;
                $response['message'] = "User ID #{$userId} deleted successfully.";
            } else {
                $response['message'] = "Failed to delete user.";
            }
            break;

        case 'add':
            $name = $conn->real_escape_string($_POST['name']);
            $email = $conn->real_escape_string($_POST['email']);
            $phone = $conn->real_escape_string($_POST['phone']);
           
        $password = $_POST['password'] ?? '';

if (strlen($password) < 8) {
    $response['message'] = "Password must be at least 8 characters long.";
    break;
}

$password_hash = password_hash($password, PASSWORD_DEFAULT);


            $sql = "INSERT INTO users (name, email, phone, password, created_at) VALUES ('{$name}', '{$email}', '{$phone}', '{$password_hash}', NOW())";
            
            if (execute_query($conn, $sql)) {
                $response['success'] = true;
                $response['message'] = "New user '{$name}' added successfully.";
            } else {
                $response['message'] = "Failed to add user. Email may already exist.";
            }
            break;
            
        case 'edit':
            $userId = (int)$_POST['user_id'];
            $name = $conn->real_escape_string($_POST['name']);
            $email = $conn->real_escape_string($_POST['email']);
            $phone = $conn->real_escape_string($_POST['phone']);
            
            
            $sql = "UPDATE users SET name='{$name}', email='{$email}', phone='{$phone}' WHERE user_id = {$userId}";

            if (execute_query($conn, $sql)) {
                $response['success'] = true;
                $response['message'] = "User ID #{$userId} updated successfully.";
            } else {
                $response['message'] = "Failed to update user.";
            }
            break;
    }

    echo json_encode($response);
    $conn->close();
    exit();
}

// ------------------------------------
// 4. DATA FETCHING (for initial load)
// ------------------------------------

$users_data = [];

$sql_all_users = "
    SELECT 
        u.user_id, 
        u.name, 
        u.email, 
        u.phone, 
        u.created_at,
        (SELECT COUNT(*) FROM pets p WHERE p.user_id = u.user_id) AS pets_count,
        (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.user_id) AS orders_count,
        (SELECT COUNT(*) FROM appointments a WHERE a.user_id = u.user_id) AS bookings_count
    FROM users u
    ORDER BY u.created_at DESC";

if ($result = execute_query($conn, $sql_all_users)) {
    while ($row = $result->fetch_assoc()) {
        // Assume 'status' is always 'active' for simplicity unless you implement a block mechanism
        $row['status'] = 'active'; 
        // Convert timestamp to a format suitable for JS Date object later
        $row['created_at_ts'] = strtotime($row['created_at']) * 1000;
        $users_data[] = $row;
    }
    $result->close();
}

$conn->close();

// Encode the fetched PHP array into a JSON string for JavaScript consumption
$js_all_users = json_encode($users_data);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Users - FurEverFriends Admin</title>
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

    .search-bar .nav-emoji-icon { font-size: 1rem; }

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

    .icon-btn .badge {
        position: absolute; top: -3px; right: -3px;
        background: var(--danger);
        width: 11px; height: 11px; border-radius: 50%;
        border: 2px solid var(--white);
        box-shadow: 0 0 0 1px rgba(239,68,68,0.25);
    }

    .admin-dropdown { position: relative; cursor: pointer; }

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
    .profile-chip .caret { font-size: 0.6rem; opacity: 0.7; }

    .dropdown-menu {
        position: absolute;
        top: calc(100% + 12px);
        right: 0;
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-hover);
        min-width: 200px;
        padding: 0.5rem;
        display: none;
        z-index: 1200;
        animation: slideDown 0.22s ease;
    }

    @keyframes slideDown {
        from { opacity: 0; transform: translateY(-8px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .dropdown-menu.active { display: block; }

    .dropdown-item {
        padding: 0.7rem 0.9rem;
        color: var(--ink);
        display: flex;
        align-items: center;
        gap: 0.7rem;
        border-radius: 12px;
        font-size: 0.85rem;
        font-weight: 500;
        transition: all 0.2s ease;
        cursor: pointer;
    }
    .dropdown-item:hover { background: var(--purple-50); color: var(--purple-600); }
    .dropdown-item:last-child { color: var(--danger); }

    /* ================= CONTENT ================= */
    .content { padding: 2rem 2.2rem 3rem; }

    .breadcrumb {
        color: var(--ink-soft);
        margin-bottom: 1rem;
        font-size: 0.82rem;
    }
    .breadcrumb a { color: var(--purple-600); font-weight: 600; }
    .breadcrumb a:hover { text-decoration: underline; }

    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        flex-wrap: wrap;
        margin-bottom: 1.6rem;
    }

    .header-content h1 {
        font-size: 1.6rem;
        font-weight: 700;
        color: var(--ink);
        display: flex;
        align-items: center;
        gap: 0.6rem;
    }

    .header-content p {
        color: var(--ink-soft);
        font-size: 0.85rem;
        margin-top: 0.25rem;
    }

    .add-user-btn {
        background: var(--brand-gradient);
        color: white;
        border: none;
        padding: 0.85rem 1.6rem;
        border-radius: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.25s ease;
        display: flex;
        align-items: center;
        gap: 0.6rem;
        font-size: 0.9rem;
        box-shadow: 0 10px 20px rgba(124, 58, 237, 0.28);
    }
    .add-user-btn:hover { filter: brightness(1.08); box-shadow: 0 12px 24px rgba(124,58,237,0.32); }

    /* Search + Filter Card */
    .search-filter-card {
        background: var(--card);
        border-radius: var(--radius-lg);
        border: 1px solid var(--border);
        box-shadow: var(--shadow-soft);
        padding: 1.6rem;
        margin-bottom: 1.6rem;
    }

    .search-row {
        display: grid;
        grid-template-columns: 1fr;
        gap: 1rem;
        margin-bottom: 1.2rem;
    }

    .search-input { position: relative; }

    .search-input input {
        width: 100%;
        padding: 0.85rem 1.1rem 0.85rem 2.8rem;
        border: 1px solid var(--border);
        border-radius: 12px;
        font-size: 0.9rem;
        font-family: 'Poppins', sans-serif;
        transition: all 0.25s ease;
        background: var(--purple-50);
        color: var(--ink);
    }
    .search-input input:focus {
        outline: none;
        border-color: var(--purple-500);
        box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.18);
        background: var(--white);
    }
    .search-input i {
        position: absolute;
        left: 1rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--ink-soft);
    }

    .filter-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 1rem;
        align-items: end;
    }

    .filter-group label {
        display: block;
        margin-bottom: 0.5rem;
        color: var(--ink-soft);
        font-weight: 600;
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.06em;
    }

    .filter-group select {
        width: 100%;
        padding: 0.75rem 1rem;
        border: 1px solid var(--border);
        border-radius: 12px;
        font-size: 0.85rem;
        font-family: 'Poppins', sans-serif;
        cursor: pointer;
        transition: all 0.25s ease;
        background: var(--purple-50);
        color: var(--ink);
    }
    .filter-group select:focus { outline: none; border-color: var(--purple-500); }

    .apply-btn {
        background: var(--brand-gradient);
        color: white;
        border: none;
        padding: 0.75rem 1.4rem;
        border-radius: 12px;
        cursor: pointer;
        font-size: 0.85rem;
        font-weight: 600;
        transition: all 0.25s ease;
    }
    .apply-btn:hover { filter: brightness(1.08); box-shadow: 0 10px 20px rgba(124,58,237,0.28); }

    /* Users Table */
    .users-table-card {
        background: var(--card);
        border-radius: var(--radius-lg);
        border: 1px solid var(--border);
        box-shadow: var(--shadow-soft);
        padding: 1.6rem;
        overflow: hidden;
    }

    .table-wrapper { overflow-x: auto; }

    table { width: 100%; border-collapse: collapse; }

    thead tr { background: var(--purple-50); }

    th {
        padding: 1rem;
        text-align: left;
        font-weight: 700;
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: var(--ink-soft);
    }

    tbody tr { border-bottom: 1px solid var(--border); transition: all 0.2s ease; }
    tbody tr:hover { background: var(--purple-50); }

    td { padding: 1rem; font-size: 0.87rem; color: var(--ink); }

    .avatar {
        width: 38px; height: 38px;
        border-radius: 50%;
        background: var(--brand-gradient);
        display: flex; align-items: center; justify-content: center;
        color: white; font-weight: 700; font-size: 0.85rem;
    }

    .status-badge {
        padding: 0.35rem 0.9rem;
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 600;
        display: inline-block;
    }
    .status-active { background: rgba(16,185,129,0.12); color: #067A55; }
    .status-blocked { background: rgba(239,68,68,0.1); color: #C53030; }

    .action-btns { display: flex; gap: 0.45rem; }

    .action-btn {
        width: 34px; height: 34px;
        border: none;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.25s ease;
        display: flex; align-items: center; justify-content: center;
        font-size: 0.85rem;
    }
    .action-btn:hover { transform: translateY(-2px) scale(1.05); }

    .btn-view { background: var(--purple-50); color: var(--purple-600); }
    .btn-edit { background: linear-gradient(135deg, var(--purple-500), var(--purple-600)); color: white; }
    .btn-delete { background: linear-gradient(135deg, #F87171, var(--danger)); color: white; }

    /* Pagination */
    .pagination {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 1.4rem;
        padding-top: 1.2rem;
        border-top: 1px solid var(--border);
        flex-wrap: wrap;
        gap: 1rem;
    }

    .page-numbers { display: flex; gap: 0.5rem; flex-wrap: wrap; }

    .page-btn {
        width: 38px; height: 38px;
        border: 1px solid var(--border);
        background: var(--white);
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.25s ease;
        font-weight: 600;
        font-size: 0.85rem;
        color: var(--ink-soft);
    }
    .page-btn:hover, .page-btn.active {
        background: var(--brand-gradient);
        color: white;
        border-color: transparent;
    }

    .rows-per-page { display: flex; align-items: center; gap: 0.6rem; font-size: 0.85rem; color: var(--ink-soft); }
    .rows-per-page select {
        padding: 0.6rem 0.9rem;
        border: 1px solid var(--border);
        border-radius: 10px;
        cursor: pointer;
        font-size: 0.85rem;
        font-family: 'Poppins', sans-serif;
        background: var(--purple-50);
        color: var(--ink);
    }

    /* Modal (User Detail View) */
    .modal {
        display: none;
        position: fixed;
        top: 0; left: 0;
        width: 100%; height: 100%;
        background: rgba(36, 31, 66, 0.55);
        backdrop-filter: blur(6px);
        z-index: 2000;
        align-items: center;
        justify-content: center;
    }
    .modal.active { display: flex; }

    .modal-content {
        background: var(--white);
        border-radius: var(--radius-lg);
        padding: 2rem;
        max-width: 600px;
        width: 90%;
        max-height: 85vh;
        overflow-y: auto;
        position: relative;
        box-shadow: var(--shadow-hover);
        animation: slideUp 0.3s ease;
    }

    @keyframes slideUp {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.4rem;
        padding-bottom: 1.1rem;
        border-bottom: 1px solid var(--border);
    }
    .modal-header h2 { color: var(--ink); font-size: 1.3rem; font-weight: 700; }

    .close-modal {
        background: var(--purple-50);
        border: none;
        width: 36px; height: 36px;
        border-radius: 50%;
        font-size: 1.3rem;
        cursor: pointer;
        color: var(--ink-soft);
        transition: all 0.25s ease;
        display: flex; align-items: center; justify-content: center;
    }
    .close-modal:hover { background: var(--purple-100); color: var(--purple-600); transform: rotate(90deg); }

    .profile-section { text-align: center; margin-bottom: 1.6rem; }

    .profile-avatar-large {
        width: 90px; height: 90px;
        border-radius: 50%;
        background: var(--brand-gradient);
        display: flex; align-items: center; justify-content: center;
        color: white; font-weight: 700; font-size: 2rem;
        margin: 0 auto 0.9rem;
        box-shadow: var(--shadow-hover);
    }
    .profile-section h3 { font-size: 1.2rem; margin-bottom: 0.5rem; color: var(--ink); }

    .info-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1rem;
        margin-bottom: 1.6rem;
    }

    .info-item {
        background: var(--purple-50);
        padding: 0.9rem;
        border-radius: var(--radius-md);
    }
    .info-label { font-size: 0.7rem; color: var(--ink-soft); margin-bottom: 0.3rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; }
    .info-value { font-size: 0.9rem; color: var(--ink); font-weight: 500; }

    .section-title {
        font-size: 1rem;
        color: var(--ink);
        margin: 1.4rem 0 0.8rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-weight: 700;
    }

    .stats-card {
        background: var(--brand-gradient);
        color: white;
        padding: 1.1rem;
        border-radius: var(--radius-md);
        margin-bottom: 0.9rem;
    }
    .stats-card h4 { font-size: 0.78rem; margin-bottom: 0.4rem; opacity: 0.9; font-family: 'Poppins', sans-serif; font-weight: 600; }
    .stats-card p { font-size: 1.4rem; font-weight: 700; font-family: 'Baloo 2', sans-serif; }

    /* Responsive */
    @media (max-width: 1200px) {
        .sidebar { display: none; }
        .main-wrap { margin-left: 0; }
    }

    @media (max-width: 768px) {
        .content { padding: 1.2rem; }
        .topbar { padding: 0 1.2rem; }
        .page-header { flex-direction: column; align-items: flex-start; gap: 0.8rem; }
        .search-bar { width: 100%; }
        .filter-row { grid-template-columns: 1fr; }
        .info-grid { grid-template-columns: 1fr; }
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
            <a href="manage_users.php" class="nav-item active"><span class="nav-emoji">👥</span><span>Manage Users</span></a>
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
                <div class="icon-btn" title="Notifications">
                    <span class="nav-emoji-icon">🔔</span>
                    <span class="badge"></span>
                </div>

                <div class="admin-dropdown" onclick="toggleDropdown()">
                    <div class="profile-chip">
                        <div class="profile-avatar"><?php echo htmlspecialchars($profile_initials); ?></div>
                        <div>
                            <div class="p-name"><?php echo htmlspecialchars($admin_username); ?></div>
                            <div class="p-role">Administrator</div>
                        </div>
                        <span class="nav-emoji-icon caret">🔽</span>
                    </div>
                    <div class="dropdown-menu" id="dropdownMenu">
                        <div class="dropdown-item">👤 My Profile</div>
                        <div class="dropdown-item">⚙️ Settings</div>
                        <div class="dropdown-item">🚪 Logout</div>
                    </div>
                </div>
            </div>
        </header>

        <main class="content">
            <div class="breadcrumb">
                <a href="admin_dashboard.php">Dashboard</a> &gt; <span>Manage Users</span>
            </div>

            <div class="page-header">
                <div class="header-content">
                    <h1><i class="fas fa-users"></i> Manage Users</h1>
                    <p>View, search, and manage all registered users in your system.</p>
                </div>
                <button class="add-user-btn" onclick="addNewUser()">
                    <i class="fas fa-plus"></i> Add New User
                </button>
            </div>

            <div class="search-filter-card">
                <div class="search-row">
                    <div class="search-input">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchInput" placeholder="Search by Name, Email, or Phone" oninput="filterUsers()">
                    </div>
                </div>
                <div class="filter-row">
                    <div class="filter-group">
                        <label>Registered Date</label>
                        <select id="dateFilter" onchange="filterUsers()">
                            <option value="newest">Newest → Oldest</option>
                            <option value="oldest">Oldest → Newest</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Sort by Name</label>
                        <select id="nameFilter" onchange="filterUsers()">
                            <option value="">Default</option>
                            <option value="az">A → Z</option>
                            <option value="za">Z → A</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Status</label>
                        <select id="statusFilter" onchange="filterUsers()">
                            <option value="">All Users</option>
                            <option value="active">Active</option>
                            <option value="blocked">Blocked</option>
                        </select>
                    </div>
                    <button class="apply-btn" onclick="filterUsers()">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                </div>
            </div>

            <div class="users-table-card">
                <div class="table-wrapper">
                    <table id="usersTable">
                        <thead>
                            <tr>
                                <th>Avatar</th>
                                <th>User ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Registered Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody"></tbody>
                    </table>
                </div>

                <div class="pagination">
                    <div class="rows-per-page">
                        <label>Rows per page: </label>
                        <select id="rowsPerPage" onchange="changeRowsPerPage()">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                    </div>
                    <div class="page-numbers" id="pageNumbers"></div>
                </div>
            </div>

            <p class="footer-note" style="text-align:center; margin-top:2rem; font-size:0.78rem; color:var(--ink-soft);">🐾 &copy; <?php echo date('Y'); ?> FurEverFriends Admin Panel. All rights reserved.</p>
        </main>
    </div>

    <div class="modal" id="userModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>User Details</h2>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            <div id="modalBody"></div>
        </div>
    </div>
    <script>
        // Profile dropdown toggle (new shared-topbar UI glue; no existing logic changed)
        function toggleDropdown() {
            document.getElementById('dropdownMenu').classList.toggle('active');
        }
        document.addEventListener('click', function(event) {
            const dropdown = document.querySelector('.admin-dropdown');
            if (dropdown && !dropdown.contains(event.target)) {
                document.getElementById('dropdownMenu').classList.remove('active');
            }
        });

        // Inject data from PHP
        let allUsers = <?php echo $js_all_users; ?>.map(user => ({
            id: parseInt(user.user_id),
            name: user.name,
            email: user.email,
            phone: user.phone,
            date: new Date(parseInt(user.created_at_ts)),
            status: user.status,
            pets: parseInt(user.pets_count),
            orders: parseInt(user.orders_count),
            bookings: parseInt(user.bookings_count)
        }));

        let filteredUsers = [...allUsers];
        let currentPage = 1;
        let rowsPerPage = 10;
        
        // --- Core Data Fetcher / Refresher ---
        // This function will fetch the latest user list from the server (page reload)
        // or just re-render local data if successful CRUD operation occurs.
        async function refreshUsersData(showAlert = false, alertTitle = 'Success', alertText = '') {
            if(showAlert) {
                 Swal.fire({
                    title: alertTitle,
                    text: alertText,
                    icon: 'success',
                    confirmButtonColor: '#B8763D'
                });
            }
            // For a full refresh without page reload, you would typically use fetch
            // here to get fresh data, but reloading the page is simpler for full
            // PHP integration without a dedicated API endpoint yet.
            // Since this is PHP/HTML, a simple refresh after an action is the intended
            // non-AJAX approach, but we will emulate a fast data update here.
            
            // To emulate full refresh:
            // window.location.reload(); 
            // Since we cannot reload the file, we assume the server has processed
            // the CRUD action and now we re-apply filters and pagination on the modified array.
            
            filterUsers();
        }

        function getInitials(name) {
            // Safely get initials, handling potential nulls from DB
            if (!name) return 'N/A';
            const parts = name.split(' ');
            return parts.map(n => n[0]).join('').toUpperCase();
        }

        function formatDate(date) {
            const options = { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' };
            // Ensure the input is a valid Date object
            if (!(date instanceof Date) || isNaN(date)) return 'N/A';
            return date.toLocaleDateString('en-US', options).replace(',', ', ');
        }

        function renderTable() {
            const tbody = document.getElementById('tableBody');
            const start = (currentPage - 1) * rowsPerPage;
            const end = start + rowsPerPage;
            const paginatedUsers = filteredUsers.slice(start, end);

            if (paginatedUsers.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" style="text-align: center; color: #999; padding: 30px;">No users found matching your criteria.</td></tr>';
            } else {
                tbody.innerHTML = paginatedUsers.map(user => `
                    <tr>
                        <td><div class="avatar">${getInitials(user.name)}</div></td>
                        <td>#${user.id}</td>
                        <td><strong>${user.name}</strong></td>
                        <td>${user.email}</td>
                        <td>${user.phone}</td>
                        <td>${formatDate(user.date)}</td>
                        <td><span class="status-badge status-${user.status}">${user.status.charAt(0).toUpperCase() + user.status.slice(1)}</span></td>
                        <td>
                            <div class="action-btns">
                                <button class="action-btn btn-view" onclick="viewUser(${user.id})"><i class="fas fa-eye"></i></button>
                                <button class="action-btn btn-edit" onclick="editUser(${user.id})"><i class="fas fa-edit"></i></button>
                                <button class="action-btn btn-delete" onclick="deleteUser(${user.id})"><i class="fas fa-trash"></i></button>
                            </div>
                        </td>
                    </tr>
                `).join('');
            }

            renderPagination();
        }

        function renderPagination() {
            const totalPages = Math.ceil(filteredUsers.length / rowsPerPage);
            const pageNumbers = document.getElementById('pageNumbers');
            
            let html = '';
            for (let i = 1; i <= totalPages; i++) {
                html += `<button class="page-btn ${i === currentPage ? 'active' : ''}" onclick="goToPage(${i})">${i}</button>`;
            }
            pageNumbers.innerHTML = html;
        }

        function goToPage(page) {
            currentPage = page;
            renderTable();
        }

        function changeRowsPerPage() {
            rowsPerPage = parseInt(document.getElementById('rowsPerPage').value);
            currentPage = 1;
            renderTable();
        }

        function filterUsers() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const dateFilter = document.getElementById('dateFilter').value;
            const nameFilter = document.getElementById('nameFilter').value;
            const statusFilter = document.getElementById('statusFilter').value;
            
            // Start filtering from the original data set
            filteredUsers = allUsers.filter(user => {
                const matchesSearch = (user.name && user.name.toLowerCase().includes(searchTerm)) ||
                                    (user.email && user.email.toLowerCase().includes(searchTerm)) ||
                                    (user.phone && user.phone.includes(searchTerm));
                // NOTE: 'blocked' status is hardcoded in the status filter for demonstration, 
                // but your current PHP logic only returns 'active'.
                const matchesStatus = !statusFilter || user.status === statusFilter;
                return matchesSearch && matchesStatus;
            });

            // Sorting
            if (dateFilter === 'newest') {
                filteredUsers.sort((a, b) => b.date - a.date);
            } else if (dateFilter === 'oldest') {
                filteredUsers.sort((a, b) => a.date - b.date);
            }

            if (nameFilter === 'az') {
                filteredUsers.sort((a, b) => a.name.localeCompare(b.name));
            } else if (nameFilter === 'za') {
                filteredUsers.sort((a, b) => b.name.localeCompare(a.name));
            }

            currentPage = 1;
            renderTable();
        }

        function viewUser(userId) {
            const user = allUsers.find(u => u.id === userId);
            if (!user) return; // Should not happen with real data

            const modalBody = document.getElementById('modalBody');
            
            modalBody.innerHTML = `
                <div class="profile-section">
                    <div class="profile-avatar-large">${getInitials(user.name)}</div>
                    <h3>${user.name}</h3>
                    <span class="status-badge status-${user.status}">${user.status.charAt(0).toUpperCase() + user.status.slice(1)}</span>
                </div>

                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">User ID</div>
                        <div class="info-value">#${user.id}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Email</div>
                        <div class="info-value">${user.email}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Phone</div>
                        <div class="info-value">${user.phone}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Registered</div>
                        <div class="info-value">${formatDate(user.date)}</div>
                    </div>
                </div>

                <h3 class="section-title"><i class="fas fa-paw"></i> Linked Pets</h3>
                <div class="stats-card">
                    <h4>Total Pets</h4>
                    <p>${user.pets} 🐾</p>
                </div>

                <h3 class="section-title"><i class="fas fa-shopping-cart"></i> Order History</h3>
                <div class="stats-card">
                    <h4>Total Orders</h4>
                    <p>${user.orders} 🛒</p>
                </div>

                <h3 class="section-title"><i class="fas fa-calendar-check"></i> Service Bookings</h3>
                <div class="stats-card">
                    <h4>Total Bookings</h4>
                    <p>${user.bookings} 🏥</p>
                </div>
            `;

            document.getElementById('userModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('userModal').classList.remove('active');
        }

        async function postAction(action, data, successMessage) {
            const response = await fetch('manage_users.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: action,
                    ...data
                })
            });
            const result = await response.json();
            
            if (result.success) {
                // Since we can't reliably refresh the global $users_data variable 
                // via AJAX in a single PHP file execution, we perform a hard refresh.
                // In a true application, this would be an AJAX call that returns the new data array.
                Swal.fire({
                    title: 'Success!',
                    text: result.message || successMessage,
                    icon: 'success',
                    confirmButtonColor: '#B8763D'
                }).then(() => {
                    window.location.reload();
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

        function editUser(userId) {
            const user = allUsers.find(u => u.id === userId);
            if (!user) return;

            Swal.fire({
                title: 'Edit User',
                 html: `
                 <input id="newName" class="swal2-input" placeholder="Full Name">
                 <input id="newEmail" class="swal2-input" placeholder="Email">
                 <input id="newPhone" class="swal2-input" placeholder="Phone">
                 
                `,
                showCancelButton: true,
                confirmButtonText: 'Update',
                confirmButtonColor: '#B8763D',
                preConfirm: () => {
                    const name = document.getElementById('editName').value;
                    const email = document.getElementById('editEmail').value;
                    const phone = document.getElementById('editPhone').value;
                    if (!name || !email || !phone) {
                        Swal.showValidationMessage('All fields are required.');
                        return false;
                    }
                    return { user_id: userId, name, email, phone };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    postAction('edit', result.value, 'User updated successfully.');
                }
            });
        }

        function deleteUser(userId) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this! This will also delete related Pets, Orders, and Appointments.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#8A3F27',
                cancelButtonColor: '#999',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    postAction('delete', { user_id: userId }, 'User deleted successfully.');
                }
            });
        }

        function addNewUser() {
            Swal.fire({
                title: 'Add New User',
                html: `
                    <input id="newName" class="swal2-input" placeholder="Full Name">
                    <input id="newEmail" class="swal2-input" placeholder="Email">
                    <input id="newPhone" class="swal2-input" placeholder="Phone">
                    <input id="newPassword" type="password" class="swal2-input" placeholder="Password (minimum 8 characters)">
                `,
                showCancelButton: true,
                confirmButtonText: 'Add User',
                confirmButtonColor: '#B8763D',
                preConfirm: () => {
                    const name = document.getElementById('newName').value;
                    const email = document.getElementById('newEmail').value;
                    const phone = document.getElementById('newPhone').value;
                    const password = document.getElementById('newPassword').value;

                    if (!name || !email || !phone || !password) {       
                    
                        Swal.showValidationMessage('All fields are required.');
                        return false;
                    }

                    if (password.length < 8) {
                         Swal.showValidationMessage('Password must be at least 8 characters long.');
                         return false;
                    }
                   return { name, email, phone, password };
                }
            }).then((result) => {
                if (result.isConfirmed && result.value) {
                    postAction('add', result.value, 'New user added successfully.');
                }
            });
        }

        // Close modal when clicking outside
        document.getElementById('userModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
        
        // Initial render
        document.addEventListener('DOMContentLoaded', () => {
            filterUsers();
        });
    </script>
</body>
</html>