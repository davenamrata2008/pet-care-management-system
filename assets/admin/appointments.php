<?php
session_start();

// ----------------------------------------------------
// CRITICAL: PHP Setup and Authentication
// ----------------------------------------------------
// Start output buffering
ob_start();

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

$conn = @new mysqli($host, $username_db, $password_db, $database);

if ($conn->connect_error) {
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
        error_log("SQL Error: " . $conn->error . "\nQuery: " . $sql);
        return false;
    }
}

function get_status_class_apt($status) {
    $status = strtolower($status);
    switch ($status) {
        case 'pending': return 'status-pending';
        case 'confirmed': return 'status-confirmed'; 
        case 'completed': return 'status-completed';
        case 'cancelled': return 'status-cancelled';
        default: return 'status-pending';
    }
}

// Function to fetch dynamic options for dropdowns (Users, Pets, Services)
function fetch_options($conn, $table, $id_col, $name_col, $where = '') {
    // Custom SQL for pets to include the foreign key (user_id) and type for JS filtering
    if ($table === 'pets') {
        $sql = "SELECT pet_id, pet_name, pet_type, user_id FROM pets {$where} ORDER BY pet_name ASC";
    } else {
        $sql = "SELECT {$id_col}, {$name_col} FROM {$table} {$where} ORDER BY {$name_col} ASC";
    }

    $result = execute_query($conn, $sql);
    $options = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $options[] = $row;
        }
        if ($result instanceof mysqli_result) {
            $result->close();
        }
    }
    return $options;
}


// ------------------------------------
// 3. ACTION HANDLING (CRUD Operations) - AJAX ONLY
// ------------------------------------

if (isset($_POST['action'])) {
    ob_clean(); 
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];
    $action = $_POST['action'];
    $appointmentId = (int)($_POST['appointment_id'] ?? 0);

    // Common inputs for Add/Edit
    $userId = (int)($_POST['user_id'] ?? 0);
    $petId = (int)($_POST['pet_id'] ?? 0);
    $serviceId = (int)($_POST['service_id'] ?? 0);
    $appointmentDate = $conn->real_escape_string($_POST['appointment_date'] ?? '');
    $status = $conn->real_escape_string($_POST['status'] ?? '');

    switch ($action) {
        case 'add':
            if ($userId && $petId && $serviceId && $appointmentDate) {
                $initialStatus = 'pending';
                $appointmentDate = str_replace('T', ' ', $appointmentDate); 
                
                $sql = "INSERT INTO appointments (user_id, pet_id, service_id, appointment_date, status) 
                        VALUES ({$userId}, {$petId}, {$serviceId}, '{$appointmentDate}', '{$initialStatus}')";
                if (execute_query($conn, $sql)) {
                    $response['success'] = true;
                    $response['message'] = "New appointment scheduled successfully.";
                } else {
                    $response['message'] = "Failed to schedule appointment. SQL error logged.";
                }
            } else {
                $response['message'] = "Missing required fields for scheduling.";
            }
            break;
            
        case 'edit':
            if ($appointmentId > 0) {
                $appointmentDate = str_replace('T', ' ', $appointmentDate); 
                
                if ($userId && $petId && $serviceId && $appointmentDate && $status) {
                    $sql = "UPDATE appointments SET 
                            user_id={$userId}, 
                            pet_id={$petId}, 
                            service_id={$serviceId}, 
                            appointment_date='{$appointmentDate}', 
                            status='{$status}'
                            WHERE appointment_id = {$appointmentId}";
                    $msg = "Appointment #{$appointmentId} details updated successfully.";
                } else {
                     $response['message'] = "Missing required fields for appointment edit.";
                     break;
                }

                if (execute_query($conn, $sql)) {
                    $response['success'] = true;
                    $response['message'] = $msg;
                } else {
                    $response['message'] = "Failed to update appointment. SQL error logged.";
                }
            } else {
                $response['message'] = "Invalid Appointment ID.";
            }
            break;

        case 'delete':
            if ($appointmentId > 0) {
                $sql = "DELETE FROM appointments WHERE appointment_id = {$appointmentId}";
                if (execute_query($conn, $sql)) {
                    $response['success'] = true;
                    $response['message'] = "Appointment #{$appointmentId} deleted successfully.";
                } else {
                    $response['message'] = "Failed to delete appointment. SQL error logged.";
                }
            } else {
                $response['message'] = "Invalid Appointment ID for deletion.";
            }
            break;
            
        default:
             $response['message'] = "Invalid action provided.";
    }

    echo json_encode($response);
    if ($conn && !$conn->connect_error) {
        $conn->close();
    }
    exit(); 
}

// ------------------------------------
// 4. DATA FETCHING (for initial page load - GET requests)
// ------------------------------------

$appointments_data = [];

$sql_all_appointments = "
    SELECT 
        a.appointment_id, 
        a.appointment_date, 
        a.status,
        u.name AS customer_name,
        u.email AS customer_email,
        u.phone AS customer_phone,
        p.pet_name,
        p.pet_type,
        s.name AS service_name,
        a.user_id, a.pet_id, a.service_id
    FROM appointments a
    JOIN users u ON a.user_id = u.user_id
    LEFT JOIN pets p ON a.pet_id = p.pet_id
    LEFT JOIN services s ON a.service_id = s.service_id
    ORDER BY a.appointment_date DESC";


if ($result = execute_query($conn, $sql_all_appointments)) {
    while ($row = $result->fetch_assoc()) {
        $row['appointment_id'] = (int)$row['appointment_id'];
        $row['user_id'] = (int)$row['user_id'];
        $row['pet_id'] = (int)$row['pet_id']; 
        $row['service_id'] = (int)$row['service_id'];
        $appointments_data[] = $row;
    }
    if ($result instanceof mysqli_result) {
        $result->close();
    }
}

// Fetch lists for Add/Edit Modals
$users_list = fetch_options($conn, 'users', 'user_id', 'name');
$services_list = fetch_options($conn, 'services', 'service_id', 'name');
$pets_list = fetch_options($conn, 'pets', 'pet_id', 'pet_name');


if ($conn && !$conn->connect_error) {
    $conn->close();
}

// Prepare JSON data for JavaScript
$js_appointments_data = json_encode($appointments_data);
$js_users_list = json_encode($users_list);
$js_services_list = json_encode($services_list);
$js_pets_list = json_encode($pets_list);


ob_end_flush();
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Appointments - FurEverFriends Admin</title>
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

        /* Page header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1.6rem;
        }

        .page-title {
            display: flex;
            align-items: center;
            gap: 0.9rem;
        }
        .page-title h1 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--ink);
            line-height: 1.2;
        }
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

        .add-btn {
            display: flex; align-items: center; gap: 0.6rem;
            background: var(--brand-gradient);
            color: #fff;
            border: none;
            padding: 0.85rem 1.5rem;
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            box-shadow: 0 10px 22px rgba(124,58,237,0.25);
            transition: all 0.25s ease;
        }
        .add-btn:hover { filter: brightness(1.08); transform: translateY(-2px); box-shadow: 0 14px 26px rgba(124,58,237,0.32); }

        /* Filter card */
        .filter-section {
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

        .filter-input, .filter-select {
            flex: 1 1 200px;
            padding: 0.75rem 1.1rem;
            border: 1px solid var(--border);
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.88rem;
            color: var(--ink);
            background: var(--purple-50);
            transition: all 0.25s ease;
        }

        .filter-input:focus, .filter-select:focus {
            outline: none;
            border-color: var(--purple-500);
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.15);
            background: var(--white);
        }

        /* Table card */
        .table-container {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-soft);
            overflow: hidden;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        thead { background: var(--brand-gradient); color: #fff; }

        th {
            padding: 1.05rem 1rem;
            text-align: left;
            font-weight: 600;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid var(--border);
            vertical-align: middle;
            font-size: 0.88rem;
            color: var(--ink);
        }
        td small { color: var(--ink-soft); }

        tbody tr:hover { background: var(--purple-50); }
        tbody tr:last-child td { border-bottom: none; }

        /* Status badges */
        .status-badge {
            padding: 0.35rem 0.8rem;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 600;
            display: inline-block;
            min-width: 80px;
            text-align: center;
        }
        .status-pending   { background: rgba(245, 158, 11, 0.14); color: #B45309; }
        .status-confirmed { background: rgba(59, 130, 246, 0.14); color: var(--blue-600); }
        .status-completed { background: rgba(16, 185, 129, 0.14); color: #047857; }
        .status-cancelled { background: rgba(239, 68, 68, 0.14); color: #B91C1C; }

        .date-time { white-space: nowrap; }

        /* Action buttons */
        .action-buttons { display: flex; gap: 0.5rem; white-space: nowrap; }

        .action-btn {
            width: 34px; height: 34px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.25s ease;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.9rem;
            color: #fff;
        }
        .action-btn:hover { transform: translateY(-2px) scale(1.06); }
        .btn-view   { background: linear-gradient(135deg, var(--ink), #3a3163); }
        .btn-edit   { background: var(--brand-gradient); }
        .btn-delete { background: linear-gradient(135deg, #F87171, var(--danger)); }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(36, 31, 66, 0.55);
            backdrop-filter: blur(8px);
            z-index: 2000;
            overflow-y: auto;
        }

        .modal.active { display: flex; align-items: center; justify-content: center; }

        .modal-content {
            background: var(--white);
            padding: 0;
            border-radius: var(--radius-lg);
            width: 90%;
            max-width: 600px;
            box-shadow: var(--shadow-hover);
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

        .modal-title { font-size: 1.3rem; font-weight: 700; font-family: 'Baloo 2', sans-serif; }

        .modal-body { padding: 1.8rem 2rem; }

        .form-group { margin-bottom: 1.3rem; }

        .form-label {
            font-weight: 600;
            color: var(--ink);
            font-size: 0.85rem;
            margin-bottom: 0.5rem;
            display: block;
        }

        .form-input, .form-select {
            width: 100%;
            padding: 0.75rem 1.1rem;
            border: 1px solid var(--border);
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.88rem;
            background: var(--purple-50);
            color: var(--ink);
        }
        .form-input:focus, .form-select:focus {
            outline: none;
            border-color: var(--purple-500);
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.15);
            background: var(--white);
        }

        .modal-footer {
            padding: 1.3rem 2rem;
            border-top: 1px solid var(--border);
            display: flex;
            gap: 0.8rem;
            justify-content: flex-end;
        }

        .btn-secondary {
            background: var(--purple-50);
            color: var(--ink-soft);
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            border: 1px solid var(--border);
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 0.88rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .btn-secondary:hover { background: var(--purple-100); }

        .btn-primary {
            background: var(--brand-gradient);
            color: #fff;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            border: none;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 0.88rem;
            cursor: pointer;
            box-shadow: 0 10px 20px rgba(124,58,237,0.25);
            transition: all 0.2s ease;
        }
        .btn-primary:hover { filter: brightness(1.08); }

        /* View modal (SweetAlert) rows */
        .detail-row {
            padding: 0.5rem 0;
            border-bottom: 1px dashed var(--border);
            display: flex;
            justify-content: space-between;
            font-size: 0.9rem;
        }
        .detail-row strong { color: var(--ink-soft); }
        .detail-row span { font-weight: 600; color: var(--ink); }

        /* Toast */
        .toast {
            position: fixed;
            top: calc(var(--topbar-h) + 16px);
            right: 30px;
            padding: 1rem 1.6rem;
            border-radius: 12px;
            color: white;
            font-weight: 600;
            font-size: 0.88rem;
            z-index: 3000;
            box-shadow: var(--shadow-hover);
            display: none;
            animation: toastSlide 0.4s ease;
        }
        @keyframes toastSlide {
            from { transform: translateY(-12px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .toast.active { display: block; }
        .toast-success { background: var(--brand-gradient); }
        .toast-error   { background: linear-gradient(135deg, #F87171, var(--danger)); }

        /* Responsive */
        @media (max-width: 900px) {
            .sidebar { transform: translateX(-100%); }
            .main-wrap { margin-left: 0; }
            .search-bar { display: none; }
        }

        @media (max-width: 768px) {
            .page-header { flex-direction: column; align-items: flex-start; }
            .add-btn { width: 100%; justify-content: center; }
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
            <a href="manage_pets.php" class="nav-item"><span class="nav-emoji">🐶</span><span>Manage Pets</span></a>
            <a href="manage_services.php" class="nav-item"><span class="nav-emoji">🛠️</span><span>Manage Services</span></a>
            <a href="manage_products.php" class="nav-item"><span class="nav-emoji">🛒</span><span>Manage Products</span></a>
            <a href="orders.php" class="nav-item"><span class="nav-emoji">📦</span><span>Manage Orders</span></a>
            <a href="appointments.php" class="nav-item active"><span class="nav-emoji">📅</span><span>Manage Bookings</span></a>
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
                <input type="text" placeholder="Search appointments...">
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
                    <div class="pt-icon"><i class="fas fa-calendar-check"></i></div>
                    <div>
                        <h1>Manage Appointments</h1>
                        <p class="page-sub">Track every booking from request to check-out.</p>
                    </div>
                </div>
                <button class="add-btn" onclick="openModal('add')">
                    <i class="fas fa-plus"></i>
                    Schedule Appointment
                </button>
            </div>

        <div class="filter-section">
            <input type="text" class="filter-input" id="searchName" placeholder="Search Customer or Pet Name..." onkeyup="filterAppointments()">
            <select class="filter-select" id="serviceFilter" onchange="filterAppointments()">
                <option value="">All Services</option>
                </select>
            <select class="filter-select" id="statusFilter" onchange="filterAppointments()">
                <option value="">All Statuses</option>
                <option value="pending">Pending</option>
                <option value="confirmed">Confirmed</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
            </select>
            <input type="date" class="filter-input" id="dateFilter" onchange="filterAppointments()">
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer / Contact</th>
                        <th>Pet / Type</th>
                        <th>Service</th>
                        <th>Date & Time</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="tableBody">
                    </tbody>
            </table>
        </div>

        </main>
    </div>

    <div id="appointmentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="modalTitle">Schedule New Appointment</h2>
                <button class="modal-close" onclick="closeModal()" style="background: none; border: none; color: white; font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            <div class="modal-body">
                <form id="appointmentForm" onsubmit="handleAppointmentSubmit(event)">
                    <input type="hidden" id="appointmentId" name="appointment_id">
                    <input type="hidden" id="modalAction" name="action" value="add">
                    
                    <div class="form-group">
                        <label class="form-label">Customer Name *</label>
                        <select class="form-select" id="userId" name="user_id" required onchange="filterPetsByOwner(this.value)">
                            <option value="">-- Select Customer --</option>
                            </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Pet Name *</label>
                        <select class="form-select" id="petId" name="pet_id" required>
                            <option value="">-- Select Pet --</option>
                            </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Service *</label>
                        <select class="form-select" id="serviceId" name="service_id" required>
                            <option value="">-- Select Service --</option>
                            </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Date and Time *</label>
                        <input type="datetime-local" class="form-input" id="appointmentDate" name="appointment_date" required>
                    </div>

                    <div class="form-group" id="statusGroup" style="display:none;">
                        <label class="form-label">Status *</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="pending">Pending</option>
                            <option value="confirmed">Confirmed</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="modal-btn btn-secondary" onclick="closeModal()">Cancel</button>
                <button type="submit" class="modal-btn btn-primary" id="submitButton" onclick="document.getElementById('appointmentForm').requestSubmit()">Schedule Appointment</button>
            </div>
        </div>
    </div>
    
    <div class="toast" id="toast"></div>

    <script>
        // Data injected from PHP
        const allAppointments = <?php echo $js_appointments_data; ?>;
        const usersList = <?php echo $js_users_list; ?>;
        const servicesList = <?php echo $js_services_list; ?>;
        const allPetsList = <?php echo $js_pets_list; ?>; 

        let filteredAppointments = [...allAppointments];
        
        // --- Core Helper Functions ---

        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            toast.className = 'toast active';
            toast.classList.add(`toast-${type}`);
            toast.textContent = message;
            
            setTimeout(() => {
                toast.classList.remove('active');
            }, 4000);
        }

        async function postAction(action, data, successMessage) {
            data.action = action; 
            const urlEncodedData = new URLSearchParams(data).toString();

            try {
                const response = await fetch('appointments.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: urlEncodedData
                });
                
                const contentType = response.headers.get("content-type");
                if (!contentType || !contentType.includes("application/json")) {
                    showToast('System Error! Non-JSON response from server.', 'error');
                    return;
                }
                
                const result = await response.json();
                
                closeModal();
                
                if (result.success) {
                    Swal.fire({
                        title: 'Success!',
                        text: result.message || successMessage,
                        icon: 'success',
                        confirmButtonColor: '#B8763D'
                    }).then(() => {
                        window.location.reload(); 
                    });
                } else {
                    showToast(result.message || 'Operation failed due to a server error.', 'error');
                }
            } catch (error) {
                showToast('Network or server connection failed.', 'error');
            }
        }
        
        function getStatusClass(status) {
            status = status.toLowerCase();
            if (status === 'pending') return 'status-pending';
            if (status === 'confirmed') return 'status-confirmed';
            if (status === 'completed') return 'status-completed';
            if (status === 'cancelled') return 'status-cancelled';
            return 'status-pending';
        }

        function formatDate(dateTimeString) {
            if (!dateTimeString) return 'N/A';
            const date = new Date(dateTimeString.replace(' ', 'T')); 
            const options = { year: 'numeric', month: 'short', day: '2-digit', hour: '2-digit', minute: '2-digit' };
            return date.toLocaleDateString('en-US', options);
        }

        // --- Data Population Functions ---
        
        function populateDropdowns() {
            const userIdSelect = document.getElementById('userId');
            const serviceIdSelect = document.getElementById('serviceId');
            const serviceFilter = document.getElementById('serviceFilter');
            
            // Clear current options first (important for reset in case of errors)
            userIdSelect.innerHTML = '<option value="">-- Select Customer --</option>';
            serviceIdSelect.innerHTML = '<option value="">-- Select Service --</option>';
            serviceFilter.innerHTML = '<option value="">All Services</option>';


            // Populate Customer Dropdown
            usersList.forEach(user => {
                userIdSelect.add(new Option(user.name, user.user_id));
            });

            // Populate Service Dropdowns (Modal & Filter)
            servicesList.forEach(service => {
                const optionModal = new Option(service.name, service.service_id);
                const optionFilter = new Option(service.name, service.service_id);
                serviceIdSelect.add(optionModal);
                serviceFilter.add(optionFilter);
            });
        }
        
        function filterPetsByOwner(selectedUserId = null, currentPetId = null) {
            const petIdSelect = document.getElementById('petId');
            
            petIdSelect.innerHTML = '<option value="">-- Select Pet --</option>';
            
            if (!selectedUserId) return;
            
            const ownedPets = allPetsList.filter(pet => parseInt(pet.user_id) === parseInt(selectedUserId));
            
            ownedPets.forEach(pet => {
                const option = new Option(`${pet.pet_name} (${pet.pet_type || 'N/A'})`, pet.pet_id);
                if (parseInt(pet.pet_id) === parseInt(currentPetId)) {
                    option.selected = true;
                }
                petIdSelect.add(option);
            });
        }


        // --- UI Rendering ---

        function renderTable() {
            const tbody = document.getElementById('tableBody');
            
            if (filteredAppointments.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" style="text-align: center; color: #93815F; padding: 30px;">No appointments found matching filters.</td></tr>';
                return;
            }

            tbody.innerHTML = filteredAppointments.map(apt => `
                <tr>
                    <td>#APT-${apt.appointment_id}</td>
                    <td><strong>${apt.customer_name}</strong><br><small>${apt.customer_email || apt.customer_phone || 'N/A'}</small></td>
                    <td>${apt.pet_name || 'N/A'}<br><small>${apt.pet_type || 'N/A'}</small></td>
                    <td>${apt.service_name || 'N/A'}</td>
                    <td class="date-time">${formatDate(apt.appointment_date)}</td>
                    <td><span class="status-badge ${getStatusClass(apt.status)}">${apt.status.charAt(0).toUpperCase() + apt.status.slice(1)}</span></td>
                    <td>
                        <div class="action-buttons">
                            <button class="action-btn btn-view" title="View Details" 
                                onclick="viewAppointmentDetails(${apt.appointment_id})"><i class="fas fa-eye"></i></button>
                            <button class="action-btn btn-edit" title="Edit Appointment" 
                                onclick="openModal('edit', ${apt.appointment_id})"><i class="fas fa-edit"></i></button>
                            <button class="action-btn btn-delete" title="Delete Appointment" 
                                onclick="deleteAppointment(${apt.appointment_id})"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }
        
        function filterAppointments() {
            const searchName = document.getElementById('searchName').value.toLowerCase();
            const serviceFilter = document.getElementById('serviceFilter').value;
            const statusFilter = document.getElementById('statusFilter').value.toLowerCase();
            const dateFilter = document.getElementById('dateFilter').value;

            filteredAppointments = allAppointments.filter(apt => {
                const matchesName = apt.customer_name.toLowerCase().includes(searchName) || apt.pet_name?.toLowerCase().includes(searchName);
                const matchesService = !serviceFilter || parseInt(apt.service_id) === parseInt(serviceFilter); 
                const matchesStatus = !statusFilter || apt.status.toLowerCase() === statusFilter;
                
                let matchesDate = true;
                if (dateFilter) {
                    matchesDate = apt.appointment_date.substring(0, 10) === dateFilter;
                }
                
                return matchesName && matchesService && matchesStatus && matchesDate;
            });
            
            filteredAppointments.sort((a, b) => new Date(b.appointment_date) - new Date(a.appointment_date));

            renderTable();
        }


        // --- Modal & Action Functions ---

        function openModal(type, appointmentId = null) {
            const modal = document.getElementById('appointmentModal');
            const title = document.getElementById('modalTitle');
            const form = document.getElementById('appointmentForm');
            const statusGroup = document.getElementById('statusGroup');
            
            form.reset();

            if (type === 'add') {
                title.textContent = 'Schedule New Appointment';
                document.getElementById('modalAction').value = 'add';
                document.getElementById('appointmentId').value = '';
                document.getElementById('submitButton').textContent = 'Schedule Appointment';
                statusGroup.style.display = 'none';
                document.getElementById('petId').innerHTML = '<option value="">-- Select Pet --</option>'; 
            } else {
                title.textContent = `Edit Appointment #APT-${appointmentId}`;
                document.getElementById('modalAction').value = 'edit';
                document.getElementById('appointmentId').value = appointmentId;
                document.getElementById('submitButton').textContent = 'Save Changes';
                statusGroup.style.display = 'block';
                
                const apt = allAppointments.find(a => a.appointment_id === appointmentId);
                if (!apt) return;
                
                // Populate fields
                document.getElementById('userId').value = apt.user_id;
                document.getElementById('serviceId').value = apt.service_id;
                document.getElementById('status').value = apt.status;
                
                let localDateTime = apt.appointment_date.replace(' ', 'T');
                if (localDateTime.length > 16) { 
                    localDateTime = localDateTime.substring(0, 16);
                }
                document.getElementById('appointmentDate').value = localDateTime;
                
                filterPetsByOwner(apt.user_id, apt.pet_id);
            }
            modal.classList.add('active');
        }
        
        function closeModal() {
            document.getElementById('appointmentModal').classList.remove('active');
        }

        function handleAppointmentSubmit(e) {
            e.preventDefault();
            
            const action = document.getElementById('modalAction').value;
            const formData = new FormData(document.getElementById('appointmentForm'));
            
            const data = {};
            formData.forEach((value, key) => { data[key] = value; });
            
            postAction(action, data, action === 'add' ? 'Appointment scheduled.' : 'Appointment updated.');
        }

        function viewAppointmentDetails(appointmentId) {
            const apt = allAppointments.find(a => a.appointment_id === appointmentId);
            if (!apt) return;

            Swal.fire({
                title: `<span style="color:#B8763D;">Appointment #APT-${apt.appointment_id}</span>`,
                icon: 'info',
                html: `
                    <div style="text-align: left; line-height: 1.8; font-family: 'Inter', sans-serif;">
                        <div class="detail-row"><strong>Status:</strong> <span class="status-badge ${getStatusClass(apt.status)}">${apt.status.charAt(0).toUpperCase() + apt.status.slice(1)}</span></div>
                        <div class="detail-row"><strong>Date & Time:</strong> <span>${formatDate(apt.appointment_date)}</span></div>
                        <div class="detail-row"><strong>Service:</strong> <span>${apt.service_name || 'N/A'}</span></div>
                        <h4 style="margin-top: 15px; margin-bottom: 5px; color: #96602F;">Customer Info</h4>
                        <div class="detail-row"><strong>Customer:</strong> <span>${apt.customer_name}</span></div>
                        <div class="detail-row"><strong>Email:</strong> <span>${apt.customer_email || 'N/A'}</span></div>
                        <div class="detail-row"><strong>Phone:</strong> <span>${apt.customer_phone || 'N/A'}</span></div>
                        <h4 style="margin-top: 15px; margin-bottom: 5px; color: #96602F;">Pet Info</h4>
                        <div class="detail-row"><strong>Pet:</strong> <span>${apt.pet_name || 'N/A'}</span></div>
                        <div class="detail-row"><strong>Type:</strong> <span>${apt.pet_type || 'N/A'}</span></div>
                    </div>
                `,
                showCloseButton: true,
                focusConfirm: false,
                confirmButtonText: 'OK',
                customClass: {
                    container: 'sweetalert-container'
                }
            });
        }
        
        function deleteAppointment(appointmentId) {
            Swal.fire({
                title: 'Are you sure?',
                html: `<span style="color:#C97456;">You are about to delete **Appointment #APT-${appointmentId}**.</span> This action cannot be undone!`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#C97456',
                cancelButtonColor: '#93815F',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    postAction('delete', { appointment_id: appointmentId }, 'Appointment deleted successfully.');
                }
            });
        }


        // --- Initialization ---
        document.addEventListener('DOMContentLoaded', () => {
            populateDropdowns();
            filterAppointments(); // Initial render
        });

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('appointmentModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>