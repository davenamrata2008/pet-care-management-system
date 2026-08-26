<?php
// Start the session to manage admin login status
session_start();

// Check if admin is logged in (redirect to login page if not)
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php"); 
    exit();
}

// Display-only values for the shared topbar/profile chip (matches admin_dashboard.php's UI; no auth/session logic changed)
$admin_username = $_SESSION['admin_username'] ?? 'Admin';
$profile_initials = strtoupper(substr($admin_username, 0, 1) . substr(strstr($admin_username, ' '), 1, 1));
if (strlen(trim($profile_initials)) < 2) {
    $profile_initials = strtoupper(substr($admin_username, 0, 2));
}

// Database connection details
$host = "localhost";
$username = "root";
$password = "";
$database = "pet_care_db";

// Establish database connection
$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$message = "";
$message_type = "";

// Helper functions
function statusToIsVisible($status) {
    return (strtolower($status) == 'active') ? 1 : 0;
}

function isVisibleToStatus($is_visible) {
    return ($is_visible == 1) ? 'active' : 'inactive';
}

// --- SERVICE CRUD OPERATIONS ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        // Sanitize and validate common fields
        $name = isset($_POST['service_name']) ? mysqli_real_escape_string($conn, $_POST['service_name']) : '';
        $type = isset($_POST['type']) ? mysqli_real_escape_string($conn, $_POST['type']) : '';
        $price = isset($_POST['price']) ? floatval($_POST['price']) : 0.0;
        $duration = isset($_POST['duration_minutes']) ? intval($_POST['duration_minutes']) : 0;
        $description = isset($_POST['description']) ? mysqli_real_escape_string($conn, $_POST['description']) : '';
        $status = isset($_POST['status']) ? $_POST['status'] : 'inactive';
        $is_visible = statusToIsVisible($status);
        
        // FIX: Ensure ID is strictly greater than 0 for Edit/Delete
        $service_id = isset($_POST['service_id']) ? intval($_POST['service_id']) : 0;
        
        $stmt = null;

        if ($action == 'add') {
            $query = "INSERT INTO services (name, type, price, duration_minutes, description, is_visible) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "ssdisi", $name, $type, $price, $duration, $description, $is_visible);
            
            if (mysqli_stmt_execute($stmt)) {
                $message = "Service added successfully! 🎉";
                $message_type = "success";
            } else {
                $message = "Error adding service: " . mysqli_error($conn);
                $message_type = "error";
            }
        } elseif ($action == 'edit' && $service_id > 0) {
            // EDIT FIX: Logic is correct, but the check ensures $service_id is valid
            $query = "UPDATE services SET name=?, type=?, price=?, duration_minutes=?, description=?, is_visible=? WHERE service_id=?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "ssdisii", $name, $type, $price, $duration, $description, $is_visible, $service_id);
            
            if (mysqli_stmt_execute($stmt)) {
                $message = "Service updated successfully! ✏️";
                $message_type = "success";
            } else {
                $message = "Error updating service: " . mysqli_error($conn);
                $message_type = "error";
            }
        } elseif ($action == 'delete') {
            // *** SOFT DELETE FIX AND MASS DELETION PREVENTION ***
            if ($service_id > 0) {
                $query = "UPDATE services SET is_deleted = 1 WHERE service_id=?";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, "i", $service_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $message = "Service moved to Trash (Soft Deleted)! 🗑️";
                    $message_type = "success";
                } else {
                    $message = "Error deleting service: " . mysqli_error($conn);
                    $message_type = "error";
                }
            } else {
                // Critical Error Message if ID is missing (Prevent Mass Deletion)
                $message = "CRITICAL ERROR: Cannot delete. Service ID is missing or invalid.";
                $message_type = "error";
            }
        }
        
        // --- FIX: PRESERVE FILTERS ON REDIRECT ---
        if (isset($stmt) && mysqli_stmt_affected_rows($stmt) >= 0 || $action == 'delete' && $service_id <= 0) {
            
            $current_url = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
            
            // Collect existing GET parameters (filters, sort, search)
            $params = [];
            foreach ($_GET as $key => $value) {
                // Only keep search, status, and sort filters. Type is now irrelevant for persistence.
                if ($key !== 'msg' && $key !== 'type' && !empty($value)) {
                    $params[$key] = $value;
                }
            }
            
            // Add the new message parameters
            $params['msg'] = $message;
            $params['type'] = $message_type;
            
            // Build the new query string
            $new_query_string = http_build_query($params);
            
            // Redirect with the message AND the original filters
            header("Location: " . $current_url . "?" . $new_query_string);
            exit();
        }
    }
}

// Handle GET messages after redirect
if (isset($_GET['msg']) && isset($_GET['type'])) {
    $message = htmlspecialchars($_GET['msg']);
    $message_type = htmlspecialchars($_GET['type']);
}

// --- DATA FETCHING & FILTERING ---
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
// Removed $type_filter variable initialization
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

// FIX: Exclude Soft Deleted items (is_deleted = 0)
$query = "SELECT service_id, name AS service_name, description, price, type, duration_minutes, is_visible FROM services WHERE is_deleted = 0";

// Filter Logic 
if (!empty($search)) {
    $query .= " AND name LIKE '%$search%'";
}

// Removed Type filter logic from the query

if ($status_filter === 'active') {
    $query .= " AND is_visible = 1";
} elseif ($status_filter === 'inactive') {
    $query .= " AND is_visible = 0";
}

$order_clause = "ORDER BY service_id DESC"; 
switch ($sort_by) {
    case 'oldest':
        $order_clause = "ORDER BY service_id ASC"; 
        break;
    case 'price-low':
        $order_clause = "ORDER BY price ASC";
        break;
    case 'price-high':
        $order_clause = "ORDER BY price DESC";
        break;
    case 'duration-low':
        $order_clause = "ORDER BY duration_minutes ASC";
        break;
    case 'duration-high':
        $order_clause = "ORDER BY duration_minutes DESC";
        break;
    default:
        $order_clause = "ORDER BY service_id DESC";
        break;
}
$query .= " " . $order_clause;

$result = mysqli_query($conn, $query);

if ($result === false) {
    die("Database query failed: " . mysqli_error($conn));
}

$services = [];
while ($row = mysqli_fetch_assoc($result)) {
    $row['status'] = isVisibleToStatus($row['is_visible']);
    
    $minutes = $row['duration_minutes'];
    $hours = floor($minutes / 60);
    $remaining_minutes = $minutes % 60;
    $duration_display = '';
    if ($hours > 0) {
        $duration_display .= "$hours hr ";
    }
    if ($remaining_minutes > 0 || $hours == 0) {
        $duration_display .= "$remaining_minutes mins";
    }
    $row['duration_display'] = trim($duration_display);

    $services[] = $row;
}

mysqli_close($conn);

// Pass PHP variables to JavaScript
$services_json = json_encode($services);
$filter_values_json = json_encode([
    'search' => $search,
    'status' => $status_filter,
    'sort' => $sort_by
]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Services - FurEverFriends Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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

    .page-title-section {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.6rem;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .page-title {
        font-size: 1.6rem;
        font-weight: 700;
        color: var(--ink);
        display: flex;
        align-items: center;
        gap: 0.6rem;
    }

    .page-subtitle {
        color: var(--ink-soft);
        font-size: 0.85rem;
        margin-top: 0.25rem;
    }

    .add-service-btn {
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

    .add-service-btn:hover {
        filter: brightness(1.08);
        box-shadow: 0 12px 24px rgba(124,58,237,0.32);
    }

    /* Filter Section */
    .filter-section {
        background: var(--card);
        padding: 1.6rem;
        border-radius: var(--radius-lg);
        border: 1px solid var(--border);
        box-shadow: var(--shadow-soft);
        margin-bottom: 1.6rem;
    }

    .filter-grid {
        display: grid;
        grid-template-columns: 2fr 1fr 1fr auto;
        gap: 1rem;
        align-items: end;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }

    .filter-label {
        font-size: 0.72rem;
        font-weight: 600;
        color: var(--ink-soft);
        text-transform: uppercase;
        letter-spacing: 0.06em;
    }

    .search-input, .filter-select {
        padding: 0.75rem 1rem;
        border: 1px solid var(--border);
        border-radius: 12px;
        font-size: 0.88rem;
        font-family: 'Poppins', sans-serif;
        transition: all 0.25s ease;
        background: var(--purple-50);
        color: var(--ink);
    }

    .search-input:focus, .filter-select:focus {
        outline: none;
        border-color: var(--purple-500);
        box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.18);
        background: var(--white);
    }

    .apply-filter-btn {
        background: var(--brand-gradient);
        color: white;
        border: none;
        padding: 0.75rem 1.4rem;
        border-radius: 12px;
        cursor: pointer;
        font-weight: 600;
        font-size: 0.88rem;
        transition: all 0.25s ease;
    }

    .apply-filter-btn:hover {
        filter: brightness(1.08);
        box-shadow: 0 10px 20px rgba(124,58,237,0.28);
    }

    /* Bulk Actions Bar */
    .bulk-actions-bar {
        background: var(--brand-gradient);
        color: white;
        padding: 0.9rem 1.6rem;
        border-radius: var(--radius-lg);
        margin-bottom: 1.4rem;
        display: none;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 10px 20px rgba(124, 58, 237, 0.28);
        animation: slideDown 0.3s ease;
        font-size: 0.88rem;
    }

    .bulk-actions-bar.active { display: flex; flex-wrap: wrap; gap: 0.8rem; }

    .bulk-actions-buttons { display: flex; gap: 0.7rem; flex-wrap: wrap; }

    .bulk-btn {
        background: rgba(255,255,255,0.18);
        color: white;
        border: 1px solid rgba(255,255,255,0.3);
        padding: 0.55rem 1.1rem;
        border-radius: 10px;
        cursor: pointer;
        font-weight: 600;
        font-size: 0.82rem;
        transition: all 0.25s ease;
    }
    .bulk-btn:hover { background: rgba(255,255,255,0.3); }

    /* Services Table */
    .table-container {
        background: var(--card);
        border-radius: var(--radius-lg);
        border: 1px solid var(--border);
        box-shadow: var(--shadow-soft);
        overflow: hidden;
    }

    .services-table { width: 100%; border-collapse: collapse; }

    .services-table thead { background: var(--purple-50); }

    .services-table th {
        padding: 1rem;
        text-align: left;
        font-weight: 700;
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: var(--ink-soft);
    }

    .services-table th input[type="checkbox"],
    .service-checkbox { cursor: pointer; width: 17px; height: 17px; accent-color: var(--purple-600); }

    .services-table td {
        padding: 1rem;
        border-bottom: 1px solid var(--border);
        vertical-align: middle;
    }

    .services-table tbody tr { transition: all 0.2s ease; cursor: pointer; }

    .services-table tbody tr:hover { background: var(--purple-50); }

    .service-name { font-weight: 600; color: var(--ink); font-size: 0.9rem; }

    .service-type {
        display: inline-block;
        padding: 0.3rem 0.75rem;
        background: var(--purple-50);
        color: var(--purple-600);
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 600;
    }

    .service-price { font-weight: 700; color: var(--ink); font-size: 1rem; }

    .service-duration { font-weight: 600; font-size: 0.88rem; color: var(--ink-soft); }

    .status-badge {
        padding: 0.35rem 0.9rem;
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 600;
        display: inline-block;
    }

    .status-active { background: rgba(16,185,129,0.12); color: #067A55; }
    .status-inactive { background: rgba(239,68,68,0.1); color: #C53030; }

    .action-buttons { display: flex; gap: 0.45rem; }

    .action-btn {
        width: 34px; height: 34px;
        border: none;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.25s ease;
        display: flex; align-items: center; justify-content: center;
        font-size: 0.95rem;
    }
    .action-btn:hover { transform: translateY(-2px) scale(1.05); }

    .view-btn { background: var(--purple-50); color: var(--purple-600); }
    .edit-btn { background: linear-gradient(135deg, var(--purple-500), var(--purple-600)); color: white; }
    .delete-btn { background: linear-gradient(135deg, #F87171, var(--danger)); color: white; }

    /* Pagination */
    .pagination {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 0.5rem;
        padding: 1.6rem;
    }

    .page-btn {
        padding: 0.5rem 0.9rem;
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

    /* Modal */
    .modal-overlay {
        position: fixed;
        top: 0; left: 0;
        width: 100%; height: 100%;
        background: rgba(36, 31, 66, 0.55);
        backdrop-filter: blur(6px);
        display: none;
        justify-content: center;
        align-items: center;
        z-index: 2000;
        animation: fadeIn 0.25s ease;
    }
    .modal-overlay.active { display: flex; }

    .modal-content {
        background: var(--white);
        border-radius: var(--radius-lg);
        width: 90%;
        max-width: 640px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: var(--shadow-hover);
        animation: modalSlide 0.3s ease;
    }

    @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
    @keyframes modalSlide {
        from { opacity: 0; transform: translateY(-30px) scale(0.96); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }

    .modal-header {
        background: var(--brand-gradient);
        color: white;
        padding: 1.6rem 1.8rem;
        border-radius: var(--radius-lg) var(--radius-lg) 0 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .modal-title { font-size: 1.3rem; font-weight: 700; }

    .modal-close {
        background: rgba(255,255,255,0.2);
        border: none;
        color: white;
        width: 36px; height: 36px;
        border-radius: 50%;
        cursor: pointer;
        font-size: 1.3rem;
        transition: all 0.25s ease;
        display: flex; align-items: center; justify-content: center;
    }
    .modal-close:hover { background: rgba(255,255,255,0.32); transform: rotate(90deg); }

    .modal-body { padding: 1.8rem; }

    .form-group { margin-bottom: 1.3rem; }

    .form-label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 600;
        color: var(--ink);
        font-size: 0.85rem;
    }

    .form-input, .form-textarea, .form-select {
        width: 100%;
        padding: 0.75rem 1rem;
        border: 1px solid var(--border);
        border-radius: 12px;
        font-size: 0.9rem;
        font-family: 'Poppins', sans-serif;
        transition: all 0.25s ease;
        background: var(--purple-50);
        color: var(--ink);
    }

    .form-input:focus, .form-textarea:focus, .form-select:focus {
        outline: none;
        border-color: var(--purple-500);
        box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.18);
        background: var(--white);
    }

    .form-textarea { min-height: 110px; resize: vertical; }

    .modal-footer {
        padding: 1.3rem 1.8rem;
        border-top: 1px solid var(--border);
        display: flex;
        gap: 0.8rem;
        justify-content: flex-end;
    }

    .btn-cancel {
        background: var(--purple-50);
        color: var(--ink-soft);
        border: 1px solid var(--border);
        padding: 0.75rem 1.5rem;
        border-radius: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.25s ease;
        font-size: 0.88rem;
    }
    .btn-cancel:hover { background: var(--purple-100); }

    .btn-save {
        background: var(--brand-gradient);
        color: white;
        border: none;
        padding: 0.75rem 1.5rem;
        border-radius: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.25s ease;
        font-size: 0.88rem;
        box-shadow: 0 10px 20px rgba(124,58,237,0.28);
    }
    .btn-save:hover { filter: brightness(1.08); box-shadow: 0 12px 24px rgba(124,58,237,0.32); }

    /* Toast Notification */
    .toast {
        position: fixed;
        top: calc(var(--topbar-h) + 20px);
        right: 30px;
        padding: 1rem 1.5rem;
        border-radius: var(--radius-md);
        color: white;
        font-weight: 600;
        font-size: 0.88rem;
        z-index: 3000;
        animation: toastSlide 0.35s ease;
        box-shadow: var(--shadow-hover);
        display: none;
    }
    .toast.active { display: block; }

    @keyframes toastSlide {
        from { opacity: 0; transform: translateX(100px); }
        to { opacity: 1; transform: translateX(0); }
    }

    .toast-success { background: linear-gradient(135deg, var(--success), #059669); }
    .toast-error { background: linear-gradient(135deg, #F87171, var(--danger)); }

    /* Modal Content Styling for View Details */
    .detail-row {
        padding: 0.5rem 0;
        border-bottom: 1px dashed var(--border);
        display: flex;
        justify-content: space-between;
        font-size: 0.9rem;
    }
    .detail-row strong { color: var(--ink-soft); width: 120px; display: inline-block; }
    .detail-row span { font-weight: 600; }
    .item-price { font-weight: 600; color: var(--success); }

    /* Responsive */
    @media (max-width: 1200px) {
        .sidebar { display: none; }
        .main-wrap { margin-left: 0; }
        .filter-grid { grid-template-columns: 1fr; }
    }

    @media (max-width: 768px) {
        .content { padding: 1.2rem; }
        .topbar { padding: 0 1.2rem; }
        .page-title-section { flex-direction: column; align-items: flex-start; gap: 0.8rem; }
        .search-bar { width: 100%; }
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
            <a href="manage_services.php" class="nav-item active"><span class="nav-emoji">🛠️</span><span>Manage Services</span></a>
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
            <div class="page-title-section">
                <div>
                    <div class="page-title">🛠️ Manage Services</div>
                    <div class="page-subtitle">View, add, edit, and manage all pet care services</div>
                </div>
                <button class="add-service-btn" onclick="openModal('add')">
                    ➕ Add New Service
                </button>
            </div>

            <div class="filter-section">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label class="filter-label">🔍 Search Services</label>
                        <input type="text" class="search-input" placeholder="Search by service name..." id="searchInput" value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">📊 Status</label>
                        <select class="filter-select" id="statusFilter">
                            <option value="">All Status</option>
                            <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active (Visible)</option>
                            <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive (Hidden)</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">⚡ Sort By</label>
                        <select class="filter-select" id="sortFilter">
                            <option value="newest" <?php echo $sort_by == 'newest' ? 'selected' : ''; ?>>Newest First</option>
                            <option value="price-low" <?php echo $sort_by == 'price-low' ? 'selected' : ''; ?>>Price: Low to High</option>
                            <option value="price-high" <?php echo $sort_by == 'price-high' ? 'selected' : ''; ?>>Price: High to Low</option>
                            <option value="duration-low" <?php echo $sort_by == 'duration-low' ? 'selected' : ''; ?>>Duration: Shortest</option>
                        </select>
                    </div>
                    <button class="apply-filter-btn" onclick="applyFilters()">Apply</button>
                </div>
            </div>

            <div class="bulk-actions-bar" id="bulkActionsBar">
                <div>
                    <strong id="selectedCount">0</strong> services selected
                </div>
                <div class="bulk-actions-buttons">
                    <button class="bulk-btn" onclick="bulkDelete()">🗑️ Delete Selected</button>
                    <button class="bulk-btn" onclick="bulkActivate()">✅ Activate</button>
                    <button class="bulk-btn" onclick="bulkDeactivate()">❌ Deactivate</button>
                    <button class="bulk-btn" onclick="deselectAll()">Clear Selection</button>
                </div>
            </div>

            <div class="table-container">
                <table class="services-table">
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="selectAll" onclick="toggleSelectAll()"></th>
                            <th>#</th>
                            <th>Service Name</th>
                            <th>Type</th>
                            <th>Price</th>
                            <th>Duration</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="servicesTableBody">
                        <?php 
                        if (empty($services)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 3rem; color: var(--ink-soft); font-size: 1rem;">
                                    No services found matching your criteria.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($services as $index => $service): 
                                $status_class = 'status-' . $service['status'];
                                $display_status = ucfirst($service['status']);
                            ?>
                                <tr>
                                    <td><input type="checkbox" class="service-checkbox" data-service-id="<?php echo $service['service_id']; ?>" onchange="updateBulkActions()"></td>
                                    <td><?php echo $index + 1; ?></td>
                                    <td><div class="service-name"><?php echo htmlspecialchars($service['service_name']); ?></div></td>
                                    <td><span class="service-type"><?php echo htmlspecialchars($service['type']); ?></span></td>
                                    <td><div class="service-price">$<?php echo number_format($service['price'], 2); ?></div></td>
                                    <td><span class="service-duration"><?php echo htmlspecialchars($service['duration_display']); ?></span></td>
                                    <td><span class="status-badge <?php echo $status_class; ?>"><?php echo $display_status; ?></span></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="action-btn view-btn" onclick='viewService(<?php echo json_encode($service); ?>)' title="View">👁️</button>
                                            <button class="action-btn edit-btn" onclick='editService(<?php echo json_encode($service); ?>)' title="Edit">✏️</button>
                                            <button class="action-btn delete-btn" onclick="deleteService(<?php echo $service['service_id']; ?>)" title="Delete">🗑️</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <div class="pagination">
                    <button class="page-btn">◀</button>
                    <button class="page-btn active">1</button> 
                    <button class="page-btn">2</button>
                    <button class="page-btn">3</button>
                    <button class="page-btn">▶</button>
                </div>
            </div>

            <p class="footer-note" style="text-align:center; margin-top:2rem; font-size:0.78rem; color:var(--ink-soft);">🐾 &copy; <?php echo date('Y'); ?> FurEverFriends Admin Panel. All rights reserved.</p>
        </main>
    </div>

    <div class="modal-overlay" id="serviceModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="modalTitle">Add New Service</h2>
                <button class="modal-close" onclick="closeModal()">×</button>
            </div>
            <div class="modal-body">
                <form id="serviceForm" method="POST" action="manage_services.php">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="service_id" id="serviceId">
                    
                    <div class="form-group">
                        <label class="form-label">Service Name *</label>
                        <input type="text" name="service_name" id="serviceName" class="form-input" placeholder="e.g., Deluxe Grooming Package" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Type *</label>
                        <select name="type" id="serviceType" class="form-select" required>
                            <option value="">Select Service Type</option>
                            <option value="Grooming">Grooming</option>
                            <option value="Vet">Vet Care</option>
                            <option value="Training">Training</option>
                            <option value="Daycare">Daycare</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="serviceDescription" class="form-textarea" placeholder="Enter detailed service description"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Price ($) *</label>
                        <input type="number" name="price" id="servicePrice" class="form-input" placeholder="0.00" step="0.01" required min="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Duration (Minutes) *</label>
                        <input type="number" name="duration_minutes" id="serviceDuration" class="form-input" placeholder="e.g., 90 for 1.5 hours" required min="1">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status *</label>
                        <select name="status" id="serviceStatus" class="form-select" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn-cancel" onclick="closeModal()">Cancel</button>
                <button class="btn-save" onclick="document.getElementById('serviceForm').submit()">Save Service</button>
            </div>
        </div>
    </div>

    <div class="toast toast-<?php echo htmlspecialchars($message_type); ?> <?php echo $message ? 'active' : ''; ?>" id="toast">
        <?php echo htmlspecialchars($message); ?>
    </div>
    <script>
        // --- IMPORTANT: These variables MUST be defined in the PHP code right above ---
        const servicesData = <?php echo $services_json; ?>;
        const filterValues = <?php echo $filter_values_json; ?>;
        const messageFromPHP = '<?php echo $message; ?>';
        const messageTypeFromPHP = '<?php echo $message_type; ?>';
        // ------------------------------------------------------------------------

        // --- GLOBAL REFERENCES AND HELPERS ---
        const serviceModal = document.getElementById('serviceModal');
        const serviceForm = document.getElementById('serviceForm');
        const defaultFormBody = document.getElementById('serviceForm').innerHTML; 

        // Toggle Dropdown Menu
        function toggleDropdown() {
            document.getElementById('dropdownMenu').classList.toggle('active');
        }

        document.addEventListener('click', function(event) {
            const dropdown = document.querySelector('.admin-dropdown');
            if (!dropdown.contains(event.target)) {
                document.getElementById('dropdownMenu').classList.remove('active');
            }
        });
        
        // Reset Modal Form Content
        function resetModalForm(mode) {
            serviceForm.innerHTML = defaultFormBody; 
            
            document.getElementById('modalTitle').textContent = mode === 'add' ? 'Add New Service' : 'Edit Service';
            document.getElementById('formAction').value = mode;

            document.querySelector('.modal-footer').innerHTML = `
                <button class="btn-cancel" onclick="closeModal()">Cancel</button>
                <button class="btn-save" onclick="document.getElementById('serviceForm').submit()">Save Service</button>
            `;

            if (mode === 'view') {
                 document.getElementById('modalTitle').textContent = 'Service Details';
            }
        }

        // Open Modal
        function openModal(mode) {
            resetModalForm(mode);
            serviceModal.classList.add('active');
        }

        // Close Modal
        function closeModal() {
            serviceModal.classList.remove('active');
            resetModalForm('add');
        }

        // View Service - Dynamically loads service data into modal
        function viewService(service) {
            resetModalForm('view');

            const modalBody = document.querySelector('#serviceModal .modal-body');
            const modalFooter = document.querySelector('#serviceModal .modal-footer');
            
            document.getElementById('modalTitle').textContent = `Service Details: ${service.service_name}`;
            
            // Generate a detailed view HTML
            modalBody.innerHTML = `
                <h3 style="font-size: 1.5rem; margin-bottom: 1rem; color: var(--secondary);">${service.service_name}</h3>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid #EDE1CB;">
                    <div>
                        <p class="form-label">Type</p>
                        <p>${service.type}</p>
                    </div>
                    <div>
                        <p class="form-label">Price</p>
                        <p class="service-price" style="font-size: 1.2rem; color: var(--secondary);">$${parseFloat(service.price).toFixed(2)}</p>
                    </div>
                    <div>
                        <p class="form-label">Duration</p>
                        <p>${service.duration_display} (${service.duration_minutes} minutes)</p>
                    </div>
                    <div>
                        <p class="form-label">Status</p>
                        <p><span class="status-badge status-${service.status}">${service.status.toUpperCase()}</span></p>
                    </div>
                </div>
                <div>
                    <p class="form-label">Description</p>
                    <p style="font-size: 0.95rem;">${service.description || 'No description provided.'}</p>
                </div>
            `;
            
            modalFooter.innerHTML = `
                <button class="btn-cancel" onclick="closeModal()">Close</button>
                <button class="btn-save" onclick='closeModal(); setTimeout(() => editService(${JSON.stringify(service)}), 300);'>Edit Service</button>
            `;

            serviceModal.classList.add('active');
        }

        // Edit Service
        function editService(service) {
            openModal('edit'); 
            
            // FIX: Ensure hidden ID field is populated for POST request
            document.getElementById('serviceId').value = service.service_id; 
            
            // Populate fields
            document.getElementById('serviceName').value = service.service_name;
            document.getElementById('serviceType').value = service.type;
            document.getElementById('servicePrice').value = parseFloat(service.price).toFixed(2);
            document.getElementById('serviceDuration').value = service.duration_minutes;
            document.getElementById('serviceDescription').value = service.description;
            document.getElementById('serviceStatus').value = service.status;
            
            document.querySelector('.modal-footer .btn-save').textContent = 'Save Changes';
        }

        // DELETE SERVICE 
        function deleteService(id) {
            // Check if ID is valid before submitting the form
            if (id <= 0) {
                 showToast("Delete failed: Invalid Service ID.", 'error');
                 return; // Stop execution
            }

            if (confirm('Are you sure you want to soft delete this service? This action sets it to trash.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'manage_services.php'; 
                form.style.display = 'none';

                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'delete';
                form.appendChild(actionInput);

                const idInput = document.createElement('input');
                idInput.type = 'hidden';
                idInput.name = 'service_id';
                idInput.value = id; // This is the single crucial ID
                form.appendChild(idInput);

                document.body.appendChild(form);
                form.submit();
            }
        }

        // --- BULK ACTIONS (Placeholder functions) ---
        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.service-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = selectAll.checked;
            });
            updateBulkActions();
        }

        function updateBulkActions() {
            const checkboxes = document.querySelectorAll('.service-checkbox:checked');
            const bulkBar = document.getElementById('bulkActionsBar');
            document.getElementById('selectedCount').textContent = checkboxes.length;
            
            if (checkboxes.length > 0) {
                bulkBar.classList.add('active');
            } else {
                bulkBar.classList.remove('active');
            }
        }
        
        function deselectAll() {
            document.querySelectorAll('.service-checkbox').forEach(cb => cb.checked = false);
            document.getElementById('selectAll').checked = false;
            updateBulkActions();
        }

        function bulkDelete() {
            const selected = Array.from(document.querySelectorAll('.service-checkbox:checked')).map(cb => cb.dataset.serviceId);
            if (selected.length === 0) {
                showToast('No services selected!', 'error');
                return;
            }
            if (confirm(`SOFT DELETE ${selected.length} services?`)) {
                // NOTE: Proper bulk deletion requires a PHP endpoint that accepts an array of IDs.
                showToast(`${selected.length} services soft deleted! (Bulk logic not fully implemented)`, 'success');
                deselectAll();
            }
        }
        
        function bulkActivate() {
            const selected = Array.from(document.querySelectorAll('.service-checkbox:checked')).map(cb => cb.dataset.serviceId);
            if (selected.length === 0) {
                showToast('No services selected!', 'error');
                return;
            }
            showToast(`${selected.length} services activated! (Backend logic needed)`, 'success');
            deselectAll();
        }
        
        function bulkDeactivate() {
            const selected = Array.from(document.querySelectorAll('.service-checkbox:checked')).map(cb => cb.dataset.serviceId);
            if (selected.length === 0) {
                showToast('No services selected!', 'error');
                return;
            }
            showToast(`${selected.length} services deactivated! (Backend logic needed)`, 'success');
            deselectAll();
        }

        // Apply Filters (submits the form using GET parameters)
        function applyFilters() {
            const search = document.getElementById('searchInput').value;
            // Removed 'type' from here
            const status = document.getElementById('statusFilter').value;
            const sort = document.getElementById('sortFilter').value;
            
            const params = new URLSearchParams();
            if (search) params.append('search', search);
            
            // Removed 'type' from parameters
            
            if (status) params.append('status', status);
            if (sort) params.append('sort', sort);
            
            window.location.href = 'manage_services.php?' + params.toString();
        }

        // Show Toast Notification
        function showToast(message, type) {
            const toast = document.getElementById('toast');
            toast.className = 'toast'; 
            toast.textContent = message;
            toast.classList.add(`toast-${type}`, 'active');
            
            setTimeout(() => {
                toast.classList.remove('active');
            }, 3000);
        }

        // Initial setup and event listeners
        document.addEventListener('DOMContentLoaded', function() {
            // Re-apply filter values from PHP on page load 
            document.getElementById('searchInput').value = filterValues.search;
            // Removed 'type' from here
            document.getElementById('statusFilter').value = filterValues.status;
            document.getElementById('sortFilter').value = filterValues.sort;
            
            // Auto-hide PHP message toast
            const toast = document.getElementById('toast');
            if (messageFromPHP && messageTypeFromPHP) {
                showToast(messageFromPHP, messageTypeFromPHP);
                setTimeout(() => {
                    document.getElementById('toast').classList.remove('active');
                }, 4000);
            }

            // Close modal when clicking outside
            serviceModal.addEventListener('click', function(event) {
                if (event.target === this) {
                    closeModal();
                }
            });
            
            // Live Search (Apply filters after a short delay)
            let searchTimeout;
            document.getElementById('searchInput').addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(applyFilters, 800);
            });
            
            // Initial check for bulk actions
            updateBulkActions();
        });
    </script>
</body>
</html>