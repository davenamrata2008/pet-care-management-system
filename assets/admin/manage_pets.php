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

// Presentational only (mirrors admin_dashboard.php) — used to render the
// shared topbar profile chip. No auth/session logic is changed.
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
            $petId = (int)$_POST['pet_id'];
            $sql = "DELETE FROM pets WHERE pet_id = {$petId}";
            if (execute_query($conn, $sql)) {
                $response['success'] = true;
                $response['message'] = "Pet ID #{$petId} deleted successfully.";
            } else {
                $response['message'] = "Failed to delete pet.";
            }
            break;

        case 'add':
            $pet_name = $conn->real_escape_string($_POST['name']);
            $pet_type = $conn->real_escape_string($_POST['type']);
            $age = (int)$_POST['age'];
            $gender = $conn->real_escape_string($_POST['gender']);
            $user_id = (int)$_POST['user_id']; // Requires user ID for foreign key
            
            // Simplified insertion, assuming user_id exists
            $sql = "INSERT INTO pets (user_id, pet_name, pet_type, age, created_at) VALUES ({$user_id}, '{$pet_name}', '{$pet_type}', {$age}, NOW())";
            
            if (execute_query($conn, $sql)) {
                $response['success'] = true;
                $response['message'] = "New pet '{$pet_name}' added successfully.";
            } else {
                $response['message'] = "Failed to add pet. Check if User ID exists.";
            }
            break;
            
        case 'edit':
            $petId = (int)$_POST['pet_id'];
            $pet_name = $conn->real_escape_string($_POST['name']);
            $pet_type = $conn->real_escape_string($_POST['type']);
            $age = (int)$_POST['age'];
            $gender = $conn->real_escape_string($_POST['gender']);
            
            // Assuming simplified update based on existing fields in your DB dump: pet_name, pet_type, age
            $sql = "UPDATE pets SET pet_name='{$pet_name}', pet_type='{$pet_type}', age={$age} WHERE pet_id = {$petId}";

            if (execute_query($conn, $sql)) {
                $response['success'] = true;
                $response['message'] = "Pet ID #{$petId} updated successfully.";
            } else {
                $response['message'] = "Failed to update pet.";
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

$pets_data = [];
$pet_type_counts = ['Dog' => 0, 'Cat' => 0, 'Bird' => 0, 'Other' => 0, 'total' => 0];
$valid_types = ['Dog', 'Cat', 'Bird']; // Types to count for stats

$sql_all_pets = "
    SELECT 
        p.pet_id, 
        p.pet_name, 
        p.pet_type, 
        p.age, 
        p.created_at,
        u.user_id,
        u.name AS owner_name, 
        u.email AS owner_email,
        u.phone AS owner_phone
    FROM pets p
    JOIN users u ON p.user_id = u.user_id
    ORDER BY p.created_at DESC";

if ($result = execute_query($conn, $sql_all_pets)) {
    while ($row = $result->fetch_assoc()) {
        // --- FIX: Normalize and check pet type ---
        // Capitalize the first letter of the type for consistent checking
        $raw_type = $row['pet_type'] ?? 'Other';
        $type = ucfirst(strtolower($raw_type));
        
        // Mocked fields for UI that don't exist in your DB schema but are in your frontend logic
        $row['gender'] = (rand(0, 1) ? 'Male' : 'Female'); 
        $row['breed'] = 'Mixed Breed'; 
        $row['health'] = 'No health notes available.'; 

        // Tally counts
        if (in_array($type, $valid_types)) {
            $pet_type_counts[$type] = ($pet_type_counts[$type] ?? 0) + 1;
        } else {
            $pet_type_counts['Other'] = ($pet_type_counts['Other'] ?? 0) + 1;
        }
        $pet_type_counts['total']++;

        // Ensure the type used in the JS object is the normalized one
        $row['pet_type'] = $type; 

        // Convert timestamp for JS
        $row['created_at_ts'] = strtotime($row['created_at']) * 1000;
        $pets_data[] = $row;
    }
    $result->close();
}

$conn->close();

// Prepare JSON data for JavaScript
$js_all_pets = json_encode($pets_data);
$js_pet_counts = json_encode($pet_type_counts);

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Pets - FurEverFriends Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@500;600;700;800&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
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
        --cyan-500:   #06B6D4;
        --ink:        #241F42;
        --ink-soft:   #6E6A8E;
        --white:      #FFFFFF;
        --bg-top:     #F8F6FF;
        --bg-bottom:  #F1F6FF;
        --card:       #FFFFFF;
        --border:     #ECE8FB;
        --success:    #10B981;
        --success-light: #E3FBF0;
        --warning:    #F59E0B;
        --warning-light: #FEF3C7;
        --danger:     #EF4444;
        --danger-light: #FEE7E7;
        --info:       #3B82F6;
        --info-light: #EAF2FF;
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

    .nav-emoji-icon { font-size: 1.15rem; line-height: 1; filter: saturate(1.15); }
    .search-bar .nav-emoji-icon { font-size: 1rem; }
    .profile-chip .nav-emoji-icon.caret { font-size: 0.6rem; opacity: 0.7; }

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

    .breadcrumb {
        font-size: 0.82rem;
        color: var(--ink-soft);
        margin-bottom: 1.1rem;
    }
    .breadcrumb a { color: var(--purple-600); font-weight: 600; }
    .breadcrumb a:hover { text-decoration: underline; }

    /* Page heading */
    .section-head {
        display: flex; align-items: center; justify-content: space-between;
        margin: 0 0 1.6rem;
        gap: 1.5rem;
        flex-wrap: wrap;
    }
    .section-head h2 { font-size: 1.35rem; font-weight: 700; color: var(--ink); display: flex; align-items: center; gap: 0.6rem; }
    .section-head p { font-size: 0.85rem; color: var(--ink-soft); margin-top: 0.2rem; }

    /* Buttons (shared brand style) */
    .mgmt-btn, .add-pet-btn, .apply-btn, .btn-submit {
        display: flex; align-items: center; justify-content: center; gap: 0.5rem;
        padding: 0.75rem 1.4rem; border-radius: 12px;
        background: var(--brand-gradient);
        border: none;
        color: #fff; font-weight: 600; font-size: 0.85rem;
        font-family: 'Poppins', sans-serif;
        cursor: pointer;
        transition: all 0.25s ease;
        box-shadow: 0 10px 22px rgba(124,58,237,0.18);
    }
    .mgmt-btn:hover, .add-pet-btn:hover, .apply-btn:hover, .btn-submit:hover {
        filter: brightness(1.06);
        box-shadow: 0 12px 26px rgba(124,58,237,0.3);
        transform: translateY(-1px);
    }

    .btn-cancel {
        background: var(--purple-50);
        color: var(--ink-soft);
        border: 1px solid var(--border);
        padding: 0.75rem 1.4rem;
        border-radius: 12px;
        cursor: pointer;
        font-size: 0.85rem;
        font-family: 'Poppins', sans-serif;
        font-weight: 600;
        transition: all 0.25s ease;
    }
    .btn-cancel:hover { background: #ECE8FB; }

    /* Panels (shared card container) */
    .panel {
        background: var(--card);
        border-radius: var(--radius-lg);
        border: 1px solid var(--border);
        box-shadow: var(--shadow-soft);
        margin-bottom: 1.6rem;
    }
    .panel-pad { padding: 1.6rem 1.8rem; }
    .panel h3 { font-size: 1.05rem; font-weight: 700; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem; }

    /* Stats grid */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 1.4rem;
        margin-bottom: 1.6rem;
    }

    .stat-card {
        background: var(--card);
        border-radius: var(--radius-lg);
        border: 1px solid var(--border);
        box-shadow: var(--shadow-soft);
        padding: 1.5rem;
        display: flex;
        align-items: center;
        gap: 1.1rem;
        transition: all 0.3s ease;
    }
    .stat-card:hover { transform: translateY(-5px); box-shadow: var(--shadow-hover); }

    .stat-icon {
        width: 54px; height: 54px;
        border-radius: 16px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.55rem;
        color: #fff;
        flex-shrink: 0;
    }
    .stat-icon.dogs  { background: linear-gradient(135deg, #6366F1, #7C3AED); }
    .stat-icon.cats  { background: linear-gradient(135deg, #A78BFA, #3B82F6); }
    .stat-icon.birds { background: linear-gradient(135deg, #06B6D4, #3B82F6); }
    .stat-icon.total { background: var(--brand-gradient); }

    .stat-content h3 { font-size: 0.82rem; font-weight: 600; color: var(--ink-soft); margin-bottom: 0.3rem; font-family: 'Poppins', sans-serif; }
    .stat-content p { font-size: 1.7rem; font-weight: 700; color: var(--ink); font-family: 'Baloo 2', sans-serif; }

    /* Chart section */
    .chart-container { max-width: 300px; margin: 0 auto; }

    /* Search & filter */
    .search-row { margin-bottom: 1.1rem; }
    .search-input {
        position: relative;
        display: flex;
        align-items: center;
        gap: 0.6rem;
        background: var(--purple-50);
        border: 1px solid var(--border);
        border-radius: 999px;
        padding: 0.15rem 1.2rem;
    }
    .search-input i { color: var(--ink-soft); font-size: 0.9rem; }
    .search-input input {
        width: 100%;
        border: none;
        background: transparent;
        outline: none;
        padding: 0.75rem 0;
        font-family: 'Poppins', sans-serif;
        font-size: 0.9rem;
        color: var(--ink);
    }

    .filter-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        align-items: end;
    }

    .filter-group label {
        display: block;
        margin-bottom: 0.5rem;
        color: var(--ink-soft);
        font-weight: 600;
        font-size: 0.8rem;
    }

    .filter-group select {
        width: 100%;
        padding: 0.75rem 0.9rem;
        border: 1px solid var(--border);
        border-radius: 12px;
        font-size: 0.85rem;
        font-family: 'Poppins', sans-serif;
        cursor: pointer;
        background: var(--white);
        color: var(--ink);
        transition: all 0.2s ease;
    }
    .filter-group select:focus { outline: none; border-color: var(--purple-400); }

    /* Table */
    .table-wrapper { overflow-x: auto; }

    table { width: 100%; border-collapse: collapse; }

    thead tr { background: var(--brand-gradient); color: #fff; }

    th {
        padding: 0.95rem 1rem;
        text-align: left;
        font-weight: 600;
        font-size: 0.8rem;
        white-space: nowrap;
    }
    th:first-child { border-top-left-radius: var(--radius-md); }
    th:last-child { border-top-right-radius: var(--radius-md); }

    tbody tr { border-bottom: 1px solid var(--border); transition: all 0.2s ease; }
    tbody tr:nth-child(even) { background: var(--bg-top); }
    tbody tr:hover { background: var(--purple-50); }

    td { padding: 0.95rem 1rem; font-size: 0.85rem; color: var(--ink); }

    .pet-type-badge {
        padding: 0.35rem 0.75rem;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
    }
    .badge-dog   { background: var(--purple-50); color: var(--purple-600); }
    .badge-cat   { background: var(--info-light); color: var(--blue-600); }
    .badge-bird  { background: #E1FBFA; color: #0E7490; }
    .badge-other { background: var(--warning-light); color: var(--warning); }

    .gender-icon { font-size: 1rem; }
    .male { color: var(--blue-500); }
    .female { color: #DB2777; }

    .action-btns { display: flex; gap: 0.5rem; }

    .action-btn {
        width: 34px; height: 34px;
        border: none;
        border-radius: 10px;
        cursor: pointer;
        display: flex; align-items: center; justify-content: center;
        transition: all 0.25s ease;
        font-size: 0.85rem;
    }
    .btn-view   { background: var(--info-light); color: var(--info); }
    .btn-view:hover   { background: var(--info); color: #fff; transform: scale(1.08); }
    .btn-edit   { background: var(--warning-light); color: var(--warning); }
    .btn-edit:hover   { background: var(--warning); color: #fff; transform: scale(1.08); }
    .btn-delete { background: var(--danger-light); color: var(--danger); }
    .btn-delete:hover { background: var(--danger); color: #fff; transform: scale(1.08); }

    .pagination {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 1.4rem;
        padding-top: 1.2rem;
        border-top: 1px dashed var(--border);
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
        transition: all 0.2s ease;
        font-weight: 600;
        font-family: 'Poppins', sans-serif;
        color: var(--ink-soft);
    }
    .page-btn:hover, .page-btn.active {
        background: var(--brand-gradient);
        color: #fff;
        border-color: transparent;
    }

    .rows-per-page { display: flex; align-items: center; gap: 0.6rem; font-size: 0.82rem; color: var(--ink-soft); }
    .rows-per-page select {
        padding: 0.5rem 0.8rem;
        border: 1px solid var(--border);
        border-radius: 10px;
        cursor: pointer;
        font-size: 0.82rem;
        font-family: 'Poppins', sans-serif;
    }

    /* Modal */
    .modal {
        display: none;
        position: fixed;
        top: 0; left: 0;
        width: 100%; height: 100%;
        background: rgba(36, 31, 66, 0.45);
        backdrop-filter: blur(5px);
        z-index: 1300;
        align-items: center;
        justify-content: center;
    }
    .modal.active { display: flex; }

    .modal-content {
        background: var(--white);
        border-radius: var(--radius-lg);
        padding: 2rem;
        max-width: 700px;
        width: 90%;
        max-height: 85vh;
        overflow-y: auto;
        position: relative;
        box-shadow: var(--shadow-hover);
        animation: slideUp 0.25s ease;
    }

    @keyframes slideUp {
        from { opacity: 0; transform: translateY(24px); }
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
    .modal-header h2 { font-size: 1.3rem; color: var(--ink); }

    .close-modal {
        background: none;
        border: none;
        font-size: 1.7rem;
        line-height: 1;
        cursor: pointer;
        color: var(--ink-soft);
        transition: 0.2s;
    }
    .close-modal:hover { color: var(--purple-600); transform: rotate(90deg); }

    .pet-profile { text-align: center; margin-bottom: 1.6rem; }

    .pet-image {
        width: 130px; height: 130px;
        border-radius: 50%;
        background: var(--brand-gradient);
        display: flex; align-items: center; justify-content: center;
        color: #fff;
        font-size: 3.2rem;
        margin: 0 auto 0.9rem;
        box-shadow: 0 12px 26px rgba(124,58,237,0.28);
    }

    .pet-name { font-size: 1.5rem; color: var(--ink); margin-bottom: 0.5rem; font-family: 'Baloo 2', sans-serif; }

    .info-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1rem;
        margin-bottom: 1.4rem;
    }
    .info-item { background: var(--bg-top); padding: 0.9rem 1rem; border-radius: 12px; }
    .info-label { font-size: 0.7rem; color: var(--ink-soft); margin-bottom: 0.3rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; }
    .info-value { font-size: 0.92rem; color: var(--ink); font-weight: 500; }

    .owner-section {
        background: var(--brand-gradient);
        color: #fff;
        padding: 1.2rem 1.4rem;
        border-radius: var(--radius-md);
        margin-top: 1rem;
    }
    .owner-section h3 { font-size: 1.02rem; margin-bottom: 0.9rem; display: flex; align-items: center; gap: 0.5rem; color: #fff; }
    .owner-info { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.8rem; }
    .owner-detail { display: flex; align-items: center; gap: 0.6rem; font-size: 0.85rem; }

    .form-group { margin-bottom: 1.1rem; }
    .form-group label { display: block; margin-bottom: 0.5rem; color: var(--ink-soft); font-weight: 600; font-size: 0.82rem; }
    .form-group input, .form-group select, .form-group textarea {
        width: 100%;
        padding: 0.75rem 0.9rem;
        border: 1px solid var(--border);
        border-radius: 12px;
        font-size: 0.85rem;
        font-family: 'Poppins', sans-serif;
        transition: all 0.2s ease;
        color: var(--ink);
    }
    .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
        outline: none;
        border-color: var(--purple-400);
        box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.12);
    }
    .form-group small { color: var(--purple-600); display: block; margin-top: 0.4rem; font-size: 0.75rem; }

    .form-actions { display: flex; gap: 0.7rem; justify-content: flex-end; margin-top: 1.4rem; }

    .footer-note {
        text-align: center;
        color: var(--ink-soft);
        font-size: 0.8rem;
        padding: 2rem 0 0.5rem;
    }

    /* Responsive */
    @media (max-width: 900px) {
        .sidebar { transform: translateX(-100%); }
        .main-wrap { margin-left: 0; }
        .search-bar { display: none; }
    }

    @media (max-width: 768px) {
        .section-head { flex-direction: column; align-items: flex-start; }
        .stats-grid { grid-template-columns: 1fr; }
        .filter-row { grid-template-columns: 1fr; }
        .info-grid { grid-template-columns: 1fr; }
        .owner-info { grid-template-columns: 1fr; }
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
            <a href="admin_dashboard.php" class="nav-item"><span class="nav-emoji">🐾</span><span>Dashboard</span></a>
            <a href="manage_users.php" class="nav-item"><span class="nav-emoji">👥</span><span>Manage Users</span></a>
            <a href="manage_pets.php" class="nav-item active"><span class="nav-emoji">🐶</span><span>Manage Pets</span></a>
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
                <input type="text" placeholder="Search pets, owners...">
            </div>
            <div class="topbar-right">
                <button class="icon-btn" title="Notifications">
                    <span class="nav-emoji-icon">🔔</span>
                </button>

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

            <div class="breadcrumb">
                <a href="admin_dashboard.php">Dashboard</a> &nbsp;›&nbsp; <span>Manage Pets</span>
            </div>

            <div class="section-head">
                <div>
                    <h2>🐶 Manage Pets</h2>
                    <p>View, edit, and manage all pets registered by users.</p>
                </div>
                <button class="add-pet-btn" onclick="addNewPet()">
                    <i class="fas fa-plus"></i> Add Pet
                </button>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon dogs">🐶</div>
                    <div class="stat-content">
                        <h3>Dogs</h3>
                        <p id="dogCount"><?php echo $pet_type_counts['Dog']; ?></p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon cats">🐱</div>
                    <div class="stat-content">
                        <h3>Cats</h3>
                        <p id="catCount"><?php echo $pet_type_counts['Cat']; ?></p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon birds">🐦</div>
                    <div class="stat-content">
                        <h3>Birds</h3>
                        <p id="birdCount"><?php echo $pet_type_counts['Bird']; ?></p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon total">🎉</div>
                    <div class="stat-content">
                        <h3>Total Pets</h3>
                        <p id="totalCount"><?php echo $pet_type_counts['total']; ?></p>
                    </div>
                </div>
            </div>

            <div class="panel panel-pad">
                <h3>📊 Pet Distribution</h3>
                <div class="chart-container">
                    <canvas id="petChart"></canvas>
                </div>
            </div>

            <div class="panel panel-pad">
                <div class="search-row">
                    <div class="search-input">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchInput" placeholder="Search by Pet Name, Type, or Owner Email/Phone" oninput="filterPets()">
                    </div>
                </div>
                <div class="filter-row">
                    <div class="filter-group">
                        <label>Pet Type</label>
                        <select id="typeFilter" onchange="filterPets()">
                            <option value="">All Types</option>
                            <option value="Dog">Dog</option>
                            <option value="Cat">Cat</option>
                            <option value="Bird">Bird</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Age Group</label>
                        <select id="ageFilter" onchange="filterPets()">
                            <option value="">All Ages</option>
                            <option value="puppy">Puppy/Kitten (0-1 year)</option>
                            <option value="adult">Adult (1-7 years)</option>
                            <option value="senior">Senior (7+ years)</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Sort By</label>
                        <select id="sortFilter" onchange="filterPets()">
                            <option value="newest">Recently Added</option>
                            <option value="oldest">Oldest First</option>
                            <option value="az">Name (A-Z)</option>
                            <option value="za">Name (Z-A)</option>
                        </select>
                    </div>
                    <button class="apply-btn" onclick="filterPets()">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                </div>
            </div>

            <div class="panel panel-pad">
                <div class="table-wrapper">
                    <table id="petsTable">
                        <thead>
                            <tr>
                                <th>Pet ID</th>
                                <th>Pet Name</th>
                                <th>Type</th>
                                <th>Age</th>
                                <th>Gender</th>
                                <th>Owner</th>
                                <th>Registered Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody"></tbody>
                    </table>
                </div>

                <div class="pagination">
                    <div class="rows-per-page">
                        <label>Rows per page:</label>
                        <select id="rowsPerPage" onchange="changeRowsPerPage()">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                    </div>
                    <div class="page-numbers" id="pageNumbers"></div>
                </div>
            </div>

            <p class="footer-note">🐾 &copy; <?php echo date('Y'); ?> FurEverFriends Admin Panel. All rights reserved.</p>
        </main>
    </div>

    <div class="modal" id="petModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Pet Details</h2>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            <div id="modalBody"></div>
        </div>
    </div>

    <div class="modal" id="editModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="editModalTitle">Edit Pet</h2>
                <button class="close-modal" onclick="closeEditModal()">&times;</button>
            </div>
            <div id="editModalBody"></div>
        </div>
    </div>

    <script>
        // Inject dynamic data from PHP
        let allPets = <?php echo $js_all_pets; ?>.map(pet => ({
            id: parseInt(pet.pet_id),
            user_id: parseInt(pet.user_id),
            name: pet.pet_name,
            type: pet.pet_type || 'Other',
            breed: pet.breed || 'N/A', // Mocked, as no breed column in DB dump
            age: parseInt(pet.age),
            gender: pet.gender, // Mocked in PHP
            owner: pet.owner_name,
            email: pet.owner_email,
            phone: pet.owner_phone,
            date: new Date(parseInt(pet.created_at_ts)),
            health: pet.health // Mocked in PHP
        }));
        
        const PET_COUNTS = <?php echo $js_pet_counts; ?>;

        let filteredPets = [...allPets];
        let currentPage = 1;
        let rowsPerPage = 10;
        let petChart = null;

        function getPetIcon(type) {
            const icons = {
                'Dog': '🐶',
                'Cat': '🐱',
                'Bird': '🐦',
                'Other': '🐾'
            };
            return icons[type] || '🐾';
        }

        function formatDate(date) {
            const options = { day: '2-digit', month: 'short', year: 'numeric' };
            // Ensure the input is a valid Date object
            if (!(date instanceof Date) || isNaN(date)) return 'N/A';
            return date.toLocaleDateString('en-US', options);
        }

        function getAgeGroup(age) {
            if (age <= 1) return 'puppy';
            if (age <= 7) return 'adult';
            return 'senior';
        }

        function updateStats() {
            const dogs = PET_COUNTS['Dog'] || 0;
            const cats = PET_COUNTS['Cat'] || 0;
            const birds = PET_COUNTS['Bird'] || 0;
            const total = PET_COUNTS['total'] || 0;

            document.getElementById('dogCount').textContent = dogs;
            document.getElementById('catCount').textContent = cats;
            document.getElementById('birdCount').textContent = birds;
            document.getElementById('totalCount').textContent = total;

            updateChart(dogs, cats, birds);
        }

        function updateChart(dogs, cats, birds) {
            const ctx = document.getElementById('petChart').getContext('2d');
            
            if (petChart) {
                petChart.destroy();
            }

            Chart.defaults.font.family = "'Poppins', sans-serif";

            petChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Dogs', 'Cats', 'Birds', 'Other'],
                    datasets: [{
                        data: [dogs, cats, birds, PET_COUNTS['Other'] || 0],
                        backgroundColor: [
                            '#7C3AED', // Purple 600
                            '#3B82F6', // Blue 500
                            '#06B6D4', // Cyan 500
                            '#A78BFA'  // Purple 400 (Other)
                        ],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 15,
                                font: {
                                    size: 14
                                }
                            }
                        }
                    }
                }
            });
        }

        function renderTable() {
            const tbody = document.getElementById('tableBody');
            const start = (currentPage - 1) * rowsPerPage;
            const end = start + rowsPerPage;
            const paginatedPets = filteredPets.slice(start, end);

            if (paginatedPets.length === 0) {
                 tbody.innerHTML = '<tr><td colspan="8" style="text-align: center; color: #999; padding: 30px;">No pets found matching your criteria.</td></tr>';
            } else {
                tbody.innerHTML = paginatedPets.map(pet => `
                    <tr>
                        <td><strong>#${pet.id}</strong></td>
                        <td><strong>${pet.name}</strong></td>
                        <td><span class="pet-type-badge badge-${pet.type.toLowerCase()}">${getPetIcon(pet.type)} ${pet.type}</span></td>
                        <td>${pet.age} ${pet.age === 1 ? 'year' : 'years'}</td>
                        <td><i class="fas fa-${pet.gender === 'Male' ? 'mars' : 'venus'} gender-icon ${pet.gender.toLowerCase()}"></i> ${pet.gender}</td>
                        <td>${pet.owner}<br><small style="color: #999;">${pet.email}</small></td>
                        <td>${formatDate(new Date(pet.date))}</td>
                        <td>
                            <div class="action-btns">
                                <button class="action-btn btn-view" onclick="viewPet(${pet.id})" title="View Details"><i class="fas fa-eye"></i></button>
                                <button class="action-btn btn-edit" onclick="editPet(${pet.id})" title="Edit"><i class="fas fa-edit"></i></button>
                                <button class="action-btn btn-delete" onclick="deletePet(${pet.id})" title="Delete"><i class="fas fa-trash"></i></button>
                            </div>
                        </td>
                    </tr>
                `).join('');
            }

            renderPagination();
        }

        function renderPagination() {
            const totalPages = Math.ceil(filteredPets.length / rowsPerPage);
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

        function filterPets() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const typeFilter = document.getElementById('typeFilter').value;
            const ageFilter = document.getElementById('ageFilter').value;
            const sortFilter = document.getElementById('sortFilter').value;

            filteredPets = allPets.filter(pet => {
                const matchesSearch = pet.name.toLowerCase().includes(searchTerm) ||
                                    (pet.type && pet.type.toLowerCase().includes(searchTerm)) ||
                                    (pet.email && pet.email.toLowerCase().includes(searchTerm)) ||
                                    (pet.phone && pet.phone.includes(searchTerm)) ||
                                    (pet.owner && pet.owner.toLowerCase().includes(searchTerm));
                
                const matchesType = !typeFilter || pet.type === typeFilter;
                
                let matchesAge = true;
                if (ageFilter) {
                    matchesAge = getAgeGroup(pet.age) === ageFilter;
                }
                
                return matchesSearch && matchesType && matchesAge;
            });

            if (sortFilter === 'newest') {
                filteredPets.sort((a, b) => b.date - a.date);
            } else if (sortFilter === 'oldest') {
                filteredPets.sort((a, b) => a.date - b.date);
            } else if (sortFilter === 'az') {
                filteredPets.sort((a, b) => a.name.localeCompare(b.name));
            } else if (sortFilter === 'za') {
                filteredPets.sort((a, b) => b.name.localeCompare(a.name));
            }

            currentPage = 1;
            renderTable();
        }

        function viewPet(petId) {
            const pet = allPets.find(p => p.id === petId);
            if (!pet) return;

            const modalBody = document.getElementById('modalBody');
            
            modalBody.innerHTML = `
                <div class="pet-profile">
                    <div class="pet-image">${getPetIcon(pet.type)}</div>
                    <div class="pet-name">${pet.name}</div>
                    <span class="pet-type-badge badge-${pet.type.toLowerCase()}">${pet.type} • ${pet.breed}</span>
                </div>

                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Pet ID</div>
                        <div class="info-value">#${pet.id}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Age</div>
                        <div class="info-value">${pet.age} ${pet.age === 1 ? 'year' : 'years'}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Gender</div>
                        <div class="info-value"><i class="fas fa-${pet.gender === 'Male' ? 'mars' : 'venus'} gender-icon ${pet.gender.toLowerCase()}"></i> ${pet.gender}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Registered</div>
                        <div class="info-value">${formatDate(new Date(pet.date))}</div>
                    </div>
                    <div class="info-item" style="grid-column: 1 / -1;">
                        <div class="info-label">Health Notes</div>
                        <div class="info-value">${pet.health}</div>
                    </div>
                </div>

                <div class="owner-section">
                    <h3><i class="fas fa-user"></i> Owner Information (User ID: ${pet.user_id})</h3>
                    <div class="owner-info">
                        <div class="owner-detail">
                            <i class="fas fa-user-circle"></i>
                            <span>${pet.owner}</span>
                        </div>
                        <div class="owner-detail">
                            <i class="fas fa-envelope"></i>
                            <span>${pet.email}</span>
                        </div>
                        <div class="owner-detail">
                            <i class="fas fa-phone"></i>
                            <span>${pet.phone}</span>
                        </div>
                    </div>
                </div>
            `;

            document.getElementById('petModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('petModal').classList.remove('active');
        }
        
        async function postAction(action, data, successMessage) {
            const response = await fetch('manage_pets.php', {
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
                closeEditModal();
                Swal.fire({
                    title: 'Success!',
                    text: result.message || successMessage,
                    icon: 'success',
                    confirmButtonColor: '#7C3AED'
                }).then(() => {
                    // Reload to reflect database changes
                    window.location.reload();
                });
            } else {
                 Swal.fire({
                    title: 'Error!',
                    text: result.message || 'Operation failed due to a server error.',
                    icon: 'error',
                    confirmButtonColor: '#EF4444'
                });
            }
        }


        function editPet(petId) {
            const pet = allPets.find(p => p.id === petId);
            if (!pet) return;

            document.getElementById('editModalTitle').textContent = `Edit Pet: ${pet.name}`;
            const modalBody = document.getElementById('editModalBody');
            
            modalBody.innerHTML = `
                <form id="editPetForm">
                    <input type="hidden" id="editPetId" value="${pet.id}">
                    <div class="form-group">
                        <label>Pet Name *</label>
                        <input type="text" id="editName" value="${pet.name}" required>
                    </div>
                    <div class="form-group">
                        <label>Pet Type *</label>
                        <select id="editType" required>
                            <option value="Dog" ${pet.type === 'Dog' ? 'selected' : ''}>Dog</option>
                            <option value="Cat" ${pet.type === 'Cat' ? 'selected' : ''}>Cat</option>
                            <option value="Bird" ${pet.type === 'Bird' ? 'selected' : ''}>Bird</option>
                            <option value="Other" ${pet.type === 'Other' ? 'selected' : ''}>Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Age (years) *</label>
                        <input type="number" id="editAge" value="${pet.age}" min="0" max="30" required>
                    </div>
                    <div class="form-group">
                        <label>Gender * (Mocked in UI/Not in DB)</label>
                        <select id="editGender" required>
                            <option value="Male" ${pet.gender === 'Male' ? 'selected' : ''}>Male</option>
                            <option value="Female" ${pet.gender === 'Female' ? 'selected' : ''}>Female</option>
                        </select>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn-cancel" onclick="closeEditModal()">Cancel</button>
                        <button type="submit" class="btn-submit">Update Pet</button>
                    </div>
                </form>
            `;

            document.getElementById('editPetForm').addEventListener('submit', function(e) {
                e.preventDefault();
                
                const data = {
                    pet_id: document.getElementById('editPetId').value,
                    name: document.getElementById('editName').value,
                    type: document.getElementById('editType').value,
                    age: document.getElementById('editAge').value,
                    gender: document.getElementById('editGender').value // Included for consistency, but ignored by PHP in the update query
                };

                postAction('edit', data, 'Pet updated successfully.');
            });

            document.getElementById('editModal').classList.add('active');
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.remove('active');
        }

        function deletePet(petId) {
            const pet = allPets.find(p => p.id === petId);
            if (!pet) return;
            
            Swal.fire({
                title: 'Are you sure?',
                html: `You are about to delete <strong>${pet.name}</strong> (ID: #${pet.id}). This action cannot be undone!`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#EF4444',
                cancelButtonColor: '#999',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    postAction('delete', { pet_id: petId }, 'Pet deleted successfully.');
                }
            });
        }

        function addNewPet() {
            document.getElementById('editModalTitle').textContent = 'Add New Pet';
            const modalBody = document.getElementById('editModalBody');
            
            modalBody.innerHTML = `
                <form id="addPetForm">
                    <div class="form-group">
                        <label>Pet Name *</label>
                        <input type="text" id="newName" placeholder="Enter pet name" required>
                    </div>
                    <div class="form-group">
                        <label>Pet Type *</label>
                        <select id="newType" required>
                            <option value="">Select Type</option>
                            <option value="Dog">Dog</option>
                            <option value="Cat">Cat</option>
                            <option value="Bird">Bird</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Age (years) *</label>
                        <input type="number" id="newAge" placeholder="Enter age" min="0" max="30" required>
                    </div>
                    <div class="form-group">
                        <label>Gender * (Mocked in UI/Not in DB)</label>
                        <select id="newGender" required>
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Owner User ID *</label>
                        <input type="number" id="newUserId" placeholder="Enter existing User ID" required>
                        <small>Note: Pet must be linked to an existing user in the 'users' table.</small>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn-cancel" onclick="closeEditModal()">Cancel</button>
                        <button type="submit" class="btn-submit"><i class="fas fa-plus"></i> Add Pet</button>
                    </div>
                </form>
            `;

            document.getElementById('addPetForm').addEventListener('submit', function(e) {
                e.preventDefault();
                
                const data = {
                    name: document.getElementById('newName').value,
                    type: document.getElementById('newType').value,
                    age: document.getElementById('newAge').value,
                    gender: document.getElementById('newGender').value, // Included for consistency
                    user_id: document.getElementById('newUserId').value 
                };

                postAction('add', data, 'New pet added successfully.');
            });

            document.getElementById('editModal').classList.add('active');
        }

        // Close modals when clicking outside
        document.getElementById('petModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });

        document.getElementById('editModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeEditModal();
            }
        });

        // Initial render
        document.addEventListener('DOMContentLoaded', () => {
            updateStats();
            filterPets();
        });
    </script>
</body>
</html>