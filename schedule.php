<?php
session_start();

// ------------------------------------
// 1. SESSION & AUTH CHECK
// ------------------------------------
if (!isset($_SESSION['user_id']) || !isset($_SESSION['name'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['name'];

// ------------------------------------
// 2. DB CONNECTION
// ------------------------------------
$host = "localhost";
$username_db = "root"; 
$password_db = "";
$database = "pet_care_db";

$conn = new mysqli($host, $username_db, $password_db, $database);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$error = "";
$success = "";
$service_data = null;
$pets_list = [];

// ------------------------------------
// 3. FETCH INITIAL DATA (Service and Pets)
// ------------------------------------

// A. Get Service ID from URL
$service_id = $_GET['service_id'] ?? ($_POST['service_id'] ?? null);

if (empty($service_id) || !is_numeric($service_id)) {
    header("Location: services.php?status=error&message=No+service+selected.");
    exit();
}

// B. Fetch Service Details (to display confirmation and ensure existence)
// FIX APPLIED HERE: Changed 'duration' to 'duration_minutes' (Line 47)
$stmt_service = $conn->prepare("SELECT name, description, price, duration_minutes FROM services WHERE service_id = ?");
$stmt_service->bind_param("i", $service_id);
$stmt_service->execute();
$result_service = $stmt_service->get_result();

if ($result_service->num_rows === 0) {
    $conn->close();
    header("Location: services.php?status=error&message=Invalid+service+ID.");
    exit();
}
$service_data = $result_service->fetch_assoc();
$stmt_service->close();

// C. Fetch User's Pets
$stmt_pets = $conn->prepare("SELECT pet_id, pet_name, pet_type FROM pets WHERE user_id = ?");
$stmt_pets->bind_param("i", $user_id);
$stmt_pets->execute();
$result_pets = $stmt_pets->get_result();

while ($row = $result_pets->fetch_assoc()) {
    $pets_list[] = $row;
}
$stmt_pets->close();

// Helper function to get pet emoji
function get_pet_emoji($type) {
    $type = strtolower($type);
    if (strpos($type, 'dog') !== false) return '🐕';
    if (strpos($type, 'cat') !== false) return '🐱';
    if (strpos($type, 'bird') !== false) return '🐦';
    if (strpos($type, 'rabbit') !== false) return '🐰';
    return '🐾';
}

// Helper function for duration display
function format_duration($minutes) {
    if ($minutes >= 60 && $minutes % 60 === 0) {
        return ($minutes / 60) . " hour(s)";
    } elseif ($minutes > 60) {
        $hours = floor($minutes / 60);
        $remaining_minutes = $minutes % 60;
        return "{$hours} hr {$remaining_minutes} min";
    }
    return "{$minutes} min";
}

// ------------------------------------
// 4. HANDLE APPOINTMENT SUBMISSION (POST)
// ------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'confirm_booking') {
    
    // Collect and validate all fields
    $pet_id_booked = trim($_POST['pet_id']);
    $appointment_date = trim($_POST['appointment_date']);
    $appointment_time = trim($_POST['appointment_time']);
    $special_notes = trim($_POST['special_notes'] ?? '');
    
    // Combine Date and Time into a MySQL DATETIME format
    $appointment_datetime = $appointment_date . ' ' . $appointment_time . ':00';

    // Basic Validation
    if (empty($pet_id_booked) || empty($appointment_date) || empty($appointment_time)) {
        $error = "❌ Please select a pet, a date, and a time.";
    } elseif (strtotime($appointment_datetime) < time()) {
        $error = "❌ The selected date and time cannot be in the past.";
    } elseif ($pet_id_booked) {
        // CRITICAL CHECK: Ensure the pet belongs to the user
        $pet_owner_check = $conn->prepare("SELECT user_id FROM pets WHERE pet_id = ?");
        $pet_owner_check->bind_param("i", $pet_id_booked);
        $pet_owner_check->execute();
        $pet_owner_result = $pet_owner_check->get_result();
        
        if ($pet_owner_result->num_rows === 0 || $pet_owner_result->fetch_assoc()['user_id'] != $user_id) {
            $error = "❌ Invalid pet selection. The pet does not belong to your account.";
        }
        $pet_owner_check->close();
    }

    // Insert into appointments table
    if (empty($error)) {
        $status = 'pending'; // Default status
        
        $sql_insert = "INSERT INTO appointments (user_id, pet_id, service_id, appointment_date, status) 
                       VALUES (?, ?, ?, ?, ?)";
                       
        $stmt_insert = $conn->prepare($sql_insert);
        $stmt_insert->bind_param("iiiss", 
            $user_id, 
            $pet_id_booked, 
            $service_id, 
            $appointment_datetime, 
            $status
        );

        if ($stmt_insert->execute()) {
            // Redirect with success status
            header("Location: schedule.php?service_id={$service_id}&status=success");
            exit();

        } else {
            $error = "❌ A database error occurred during booking: " . $conn->error;
        }
        $stmt_insert->close();
    }
}

$conn->close();

// Check for status messages after redirect
if (isset($_GET['status']) && $_GET['status'] === 'success') {
    $success = "✅ Appointment scheduled successfully! You can view it on your dashboard.";
} elseif (isset($_GET['status']) && $_GET['status'] === 'error' && isset($_GET['message'])) {
    $error = "⚠️ " . htmlspecialchars($_GET['message']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Appointment - FurEverFriends</title>
    <style>
      /* =========================================================
COLOR PALETTE: Understated Elegance (Espresso Brown & Antique Gold)
---------------------------------------------------------
--color-primary: #2E1A1A; (Espresso - Main Text/Headers)
--color-accent: #AE8E4E; (Antique Gold - Key Accents/Buttons)
--color-secondary: #9A7B3E; (Darker Gold for Hover/Contrast)
--color-background: #FAF9F6; (Bone White/Ecru - Main BG)
--color-card-bg: #FFFFFF; (Crisp White for Forms/Cards)
--color-text-light: #6B7280; (Neutral Gray Text)
--color-red: #DC2626; (Danger/Error)
--color-success-light: #F0E68C; (Pale Gold/Success)
--color-success-dark: #9A7B3E; (Dark Gold/Success)
=========================================================
*/
:root {
    --color-primary: #2E1A1A;
    --color-accent: #AE8E4E;
    --color-secondary: #9A7B3E;
    --color-background: #FAF9F6;
    --color-card-bg: #FFFFFF;
    --color-text-light: #6B7280;
    --color-red: #DC2626;
    --color-red-light: #FEE2E2;
    --color-success-light: #F0E68C;
    --color-success-dark: #9A7B3E;
    --color-white: #FFFFFF;
}
    
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Arial', -apple-system, BlinkMacSystemFont, sans-serif;
    /* Updated gradient to warm brown/cream tones */
    background: linear-gradient(135deg, var(--color-background) 0%, #F5F4F0 25%, #EFEBE4 50%, #E6E1D7 100%);
    color: var(--color-primary); /* Espresso */
    min-height: 100vh;
    overflow-x: hidden;
}

/* Floating Background Elements */
.bg-animations {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
    z-index: 0;
}

.floating-element {
    position: absolute;
    font-size: 2rem;
    opacity: 0.06;
    animation: floatGently 20s ease-in-out infinite;
}

.floating-element:nth-child(1) { top: 15%; left: 8%; animation-delay: 0s; color: var(--color-accent); } /* Gold */
.floating-element:nth-child(2) { top: 25%; right: 12%; animation-delay: 4s; color: #8B4513; } /* Earthy Brown */
.floating-element:nth-child(3) { top: 55%; left: 5%; animation-delay: 8s; color: #D3D3D3; } /* Light Gray */
.floating-element:nth-child(4) { bottom: 25%; right: 15%; animation-delay: 12s; color: #F0E68C; } /* Pale Gold */
.floating-element:nth-child(5) { bottom: 15%; left: 20%; animation-delay: 16s; color: var(--color-secondary); } /* Darker Gold */

@keyframes floatGently {
    0%, 100% { transform: translateY(0) rotate(0deg) scale(1); }
    25% { transform: translateY(-20px) rotate(5deg) scale(1.1); }
    50% { transform: translateY(-10px) rotate(-3deg) scale(0.9); }
    75% { transform: translateY(-30px) rotate(3deg) scale(1.05); }
}

/* Header */
.header {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    padding: 1.5rem 0;
    position: sticky;
    top: 0;
    z-index: 1000;
    border-bottom: 1px solid rgba(46, 26, 26, 0.1); /* Espresso tint */
}

.header-container {
    max-width: 1400px;
    margin: 0 auto;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 2rem;
}

.logo {
    font-size: 1.8rem;
    font-weight: 800;
    background: linear-gradient(135deg, var(--color-primary), var(--color-accent)); /* Espresso to Gold */
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    text-decoration: none;
    transition: transform 0.3s ease;
}

.logo:hover {
    transform: scale(1.05);
}

.nav-links {
    display: flex;
    align-items: center;
    gap: 2rem;
}

.nav-link {
    color: var(--color-text-light);
    text-decoration: none;
    font-weight: 500;
    padding: 0.5rem 1rem;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.nav-link:hover {
    color: var(--color-primary); /* Espresso */
    background: rgba(174, 142, 78, 0.1); /* Gold tint */
}

/* Main Container */
.main-container {
    max-width: 1000px;
    margin: 0 auto;
    padding: 3rem 2rem;
    position: relative;
    z-index: 1;
}

/* Page Header */
.page-header {
    text-align: center;
    margin-bottom: 3rem;
    animation: slideInDown 1s ease-out;
}

.page-title {
    font-size: 3rem;
    font-weight: 800;
    background: linear-gradient(135deg, var(--color-primary), var(--color-secondary)); /* Espresso to Dark Gold */
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 0.5rem;
}

.page-subtitle {
    color: var(--color-text-light);
    font-size: 1.2rem;
}

/* Appointment Container */
.appointment-container {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    border-radius: 24px;
    /* Deep Gold Shadow */
    box-shadow: 0 25px 60px rgba(174, 142, 78, 0.2); 
    border: 1px solid rgba(174, 142, 78, 0.1); /* Gold tint border */
    overflow: hidden;
    animation: slideInUp 1s ease-out 0.3s both;
}

/* Service Summary (Header Section) */
.service-summary {
    background: linear-gradient(135deg, var(--color-primary), var(--color-secondary)); /* Espresso to Dark Gold */
    color: white;
    padding: 2.5rem;
    position: relative;
    overflow: hidden;
}

.service-summary::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
    animation: summaryGlow 4s ease-in-out infinite;
}

@keyframes summaryGlow {
    0%, 100% { transform: rotate(0deg); }
    50% { transform: rotate(180deg); }
}

.service-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: relative;
    z-index: 1;
}

.service-details h2 {
    font-size: 2rem;
    margin-bottom: 0.5rem;
}

.service-meta {
    display: flex;
    gap: 2rem;
    margin-top: 1rem;
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    opacity: 0.9;
}

.service-price {
    font-size: 2.5rem;
    font-weight: 800;
    background: rgba(255, 255, 255, 0.2);
    padding: 1rem 1.5rem;
    border-radius: 15px;
    backdrop-filter: blur(10px);
}

/* Form Container */
.form-container {
    padding: 3rem;
}

.form-grid {
    display: grid;
    gap: 2rem;
}

/* Form Groups */
.form-group {
    position: relative;
    animation: fadeInUp 0.6s ease-out;
}

.form-group:nth-child(1) { animation-delay: 0.1s; }
.form-group:nth-child(2) { animation-delay: 0.2s; }
.form-group:nth-child(3) { animation-delay: 0.3s; }
.form-group:nth-child(4) { animation-delay: 0.4s; }

.form-label {
    display: block;
    margin-bottom: 0.8rem;
    font-weight: 700;
    color: var(--color-primary); /* Espresso */
    font-size: 1.1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.form-input, .form-select, .form-textarea {
    width: 100%;
    padding: 1.2rem 1.5rem;
    border: 2px solid var(--color-border);
    border-radius: 15px;
    background: linear-gradient(145deg, var(--color-card-bg), #F5F4F0);
    font-size: 1rem;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    color: var(--color-primary);
}

.form-input:focus, .form-select:focus, .form-textarea:focus {
    outline: none;
    border-color: var(--color-accent); /* Antique Gold Focus */
    background: var(--color-card-bg);
    /* Gold Shadow */
    box-shadow: 0 0 0 4px rgba(174, 142, 78, 0.1), 0 8px 25px rgba(174, 142, 78, 0.15); 
    transform: translateY(-2px);
}

.form-select {
    appearance: none;
    /* Updated SVG color to blend with Espresso */
    background-image: url("data:image/svg+xml;charset=US-ASCII,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 4 5'><path fill='%232E1A1A' d='M2 0L0 2h4zm0 5L0 3h4z'/></svg>");
    background-repeat: no-repeat;
    background-position: right 1.5rem center;
    background-size: 12px;
    cursor: pointer;
}

.form-select:focus {
    /* Updated SVG color on focus to Gold */
    background-image: url("data:image/svg+xml;charset=US-ASCII,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 4 5'><path fill='%23AE8E4E' d='M2 0L0 2h4zm0 5L0 3h4z'/></svg>");
}

.form-textarea {
    resize: vertical;
    min-height: 100px;
}

/* Pet Selection Card */
.pet-selection {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-top: 1rem;
}

.pet-card {
    background: var(--color-card-bg);
    border: 2px solid var(--color-border);
    border-radius: 15px;
    padding: 1.5rem;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
    position: relative;
}

.pet-card:hover {
    border-color: var(--color-accent); /* Antique Gold Hover */
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(174, 142, 78, 0.2); /* Gold Shadow */
}

.pet-card.selected {
    border-color: var(--color-primary); /* Espresso Selected */
    background: rgba(46, 26, 26, 0.05); /* Espresso Tint */
    box-shadow: 0 10px 25px rgba(46, 26, 26, 0.3); /* Espresso Shadow */
}

.pet-avatar {
    width: 60px;
    height: 60px;
    /* Updated avatar colors */
    background: linear-gradient(135deg, #E6E1D7, #C6B9AA);
    border-radius: 50%;
    margin: 0 auto 1rem;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.8rem;
    color: var(--color-primary); /* Espresso Icon */
}

.pet-name {
    font-weight: 600;
    color: var(--color-primary);
    margin-bottom: 0.3rem;
}

.pet-type {
    color: var(--color-text-light);
    font-size: 0.9rem;
}

.empty-pet-state {
    grid-column: 1 / -1;
    text-align: center;
    padding: 1.5rem;
    background: #F3F4F6;
    color: var(--color-red); /* Danger Red */
    font-weight: 600;
}

/* Date Time Grid */
.datetime-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
}

/* Time Slots */
.time-slots {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
    gap: 1rem;
    margin-top: 1rem;
}

.time-slot {
    padding: 0.8rem;
    border: 2px solid var(--color-border);
    border-radius: 10px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
    font-weight: 600;
}

.time-slot:hover {
    border-color: var(--color-accent); /* Antique Gold Hover */
    background: rgba(174, 142, 78, 0.1); /* Gold Tint */
}

.time-slot.selected {
    border-color: var(--color-primary); /* Espresso Selected */
    background: var(--color-primary); /* Espresso Background */
    color: white;
    box-shadow: 0 4px 10px rgba(46, 26, 26, 0.4); /* Espresso Shadow */
}

.time-slot.unavailable {
    opacity: 0.5;
    cursor: not-allowed;
    background: #F3F4F6;
}

/* Submit Button */
.submit-container {
    margin-top: 3rem;
    text-align: center;
}

.submit-btn {
    background: linear-gradient(135deg, var(--color-accent), var(--color-secondary)); /* Gold Gradient */
    color: white;
    padding: 1.5rem 3rem;
    border: none;
    border-radius: 50px;
    font-size: 1.2rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.4s ease;
    box-shadow: 0 8px 25px rgba(174, 142, 78, 0.3); /* Gold Shadow */
    position: relative;
    overflow: hidden;
}

.submit-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s;
}

.submit-btn:hover::before {
    left: 100%;
}

.submit-btn:hover {
    background: linear-gradient(135deg, var(--color-secondary), #806A38); /* Darker Gold Hover */
    transform: translateY(-3px);
    box-shadow: 0 15px 40px rgba(174, 142, 78, 0.4);
}

.submit-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none !important;
}

/* Loading State */
.submit-btn.loading {
    color: transparent;
}

.submit-btn.loading::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 24px;
    height: 24px;
    margin: -12px 0 0 -12px;
    border: 2px solid transparent;
    border-top: 2px solid white;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Messages */
.message {
    padding: 1.5rem;
    border-radius: 15px;
    margin-bottom: 2rem;
    font-weight: 600;
    text-align: center;
    backdrop-filter: blur(10px);
    animation: messageSlideIn 0.5s ease-out;
}

.message-success {
    /* Gold-based success colors */
    background: linear-gradient(135deg, var(--color-success-light), #FFF8E1); 
    color: var(--color-secondary); /* Dark Gold Text */
    border: 1px solid var(--color-accent);
}

.message-error {
    background: linear-gradient(135deg, var(--color-red-light), #FECACA); 
    color: var(--color-red);
    border: 1px solid #F87171;
}

@keyframes messageSlideIn {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Confirmation Modal */
/* --- MODAL FIXES (Colors preserved, functional fixes retained) --- */
.modal {
    display: flex; 
    position: fixed;
    z-index: 2000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
    backdrop-filter: blur(5px);
    animation: modalFadeIn 0.3s ease-out;
    align-items: center;
    justify-content: center;
    visibility: hidden; 
    opacity: 0;
    transition: opacity 0.3s ease, visibility 0.3s ease;
}

/* 2. Modal Active State */
.modal.show {
    visibility: visible;
    opacity: 1;
}

/* 3. Modal Content */
.modal-content {
    background: var(--color-card-bg);
    padding: 3rem;
    border-radius: 20px;
    width: 90%;
    max-width: 500px;
    max-height: 90vh;
    overflow-y: auto;
    position: relative;
    animation: modalSlideIn 0.3s ease-out;
    box-shadow: 0 15px 40px rgba(46, 26, 26, 0.25); /* Espresso shadow for depth */
}

@media (max-width: 768px) {
    .modal-content {
        margin: auto;
    }
}
        .modal-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .modal-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
        }

        .modal-title {
            font-size: 1.8rem;
            color: var(--color-primary); /* Espresso */
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .modal-body {
            margin: 2rem 0;
            background: var(--color-background);
            padding: 1.5rem;
            border-radius: 15px;
            border-left: 4px solid var(--color-accent); /* Antique Gold Line */
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.8rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid var(--color-border);
        }

        .detail-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .detail-label {
            font-weight: 600;
            color: var(--color-primary);
        }

        .detail-value {
            color: var(--color-text-light);
        }

        .modal-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .modal-btn {
            flex: 1;
            padding: 1rem;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .modal-btn-primary {
            background: linear-gradient(135deg, var(--color-accent), var(--color-secondary)); /* Gold Gradient */
            color: white;
        }

        .modal-btn-primary:hover {
            background: linear-gradient(135deg, var(--color-secondary), #806A38); /* Darker Gold Hover */
            transform: translateY(-2px);
        }

        .modal-btn-secondary {
            background: #F3F4F6;
            color: var(--color-primary);
        }

        .modal-btn-secondary:hover {
            background: #E5E7EB;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .main-container {
                padding: 2rem 1rem;
            }

            .form-container {
                padding: 2rem;
            }

            .datetime-grid {
                grid-template-columns: 1fr;
            }

            .service-info {
                flex-direction: column;
                gap: 1.5rem;
                text-align: center;
            }

            .service-price {
                font-size: 2rem;
            }

            .pet-selection {
                grid-template-columns: repeat(2, 1fr);
            }

            .time-slots {
                grid-template-columns: repeat(3, 1fr);
            }

            .page-title {
                font-size: 2rem;
            }

            .nav-links {
                display: none;
            }
        }

        /* Animations */
        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes modalFadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Success Animation (Converted to Gold) */
        .success-checkmark {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: block;
            stroke-width: 2;
            stroke: var(--color-accent); /* Antique Gold */
            stroke-miterlimit: 10;
            margin: 10% auto;
            box-shadow: inset 0px 0px 0px var(--color-success-light);
            animation: fill .4s ease-in-out .4s forwards, scale .3s ease-in-out .9s both;
        }

        .success-checkmark__circle {
            stroke-dasharray: 166;
            stroke-dashoffset: 166;
            stroke-width: 2;
            stroke-miterlimit: 10;
            stroke: var(--color-accent); /* Antique Gold */
            fill: none;
            animation: stroke 0.6s cubic-bezier(0.65, 0, 0.45, 1) forwards;
        }

        .success-checkmark__check {
            transform-origin: 50% 50%;
            stroke-dasharray: 48;
            stroke-dashoffset: 48;
            animation: stroke 0.3s cubic-bezier(0.65, 0, 0.45, 1) 0.8s forwards;
        }

        @keyframes stroke {
            100% {
                stroke-dashoffset: 0;
            }
        }

        @keyframes scale {
            0%, 100% {
                transform: none;
            }
            50% {
                transform: scale3d(1.1, 1.1, 1);
            }
        }

        @keyframes fill {
            100% {
                box-shadow: inset 0px 0px 0px 30px var(--color-success-light); /* Pale Gold Fill */
            }
        }

    </style>
</head>
<body>
    <div class="bg-animations">
        <div class="floating-element">🐾</div>
        <div class="floating-element">📅</div>
        <div class="floating-element">⏰</div>
        <div class="floating-element">💖</div>
        <div class="floating-element">⭐</div>
    </div>

    <header class="header">
        <div class="header-container">
            <a href="dashboard.php" class="logo">🐾 FurEverFriends</a>
            <div class="nav-links">
                <a href="dashboard.php" class="nav-link">Dashboard</a>
                <a href="services.php" class="nav-link">Services</a>
                <a href="my_pets.php" class="nav-link">My Pets</a>
                <a href="profile.php" class="nav-link">Profile</a>
            </div>
        </div>
    </header>

    <div class="main-container">
        <div class="page-header">
            <h1 class="page-title">Schedule Appointment</h1>
            <p class="page-subtitle">Book your pet's care appointment with our professional team</p>
        </div>

        <div class="appointment-container">
            <div class="service-summary">
                <div class="service-info">
                    <div class="service-details">
                        <h2><?php echo htmlspecialchars($service_data['name'] ?? 'Loading Service...'); ?></h2>
                        <div class="service-meta">
                            <div class="meta-item">
                                <span>⏱️</span>
                                <span id="summaryDuration"><?php echo format_duration($service_data['duration_minutes'] ?? 60); ?></span>
                            </div>
                            <div class="meta-item" style="max-width: 300px;">
                                <span>📋</span>
                                <span id="summaryDescription"><?php echo htmlspecialchars($service_data['description'] ?? 'Select a service to see details.'); ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="service-price" id="summaryPrice">
                        $<?php echo number_format($service_data['price'] ?? 0, 2); ?>
                    </div>
                </div>
            </div>

            <div class="form-container">
                <div class="message message-success" id="successMessage" style="display: <?php echo !empty($success) ? 'block' : 'none'; ?>">
                    <?php echo $success; ?>
                </div>

                <div class="message message-error" id="errorMessage" style="display: <?php echo !empty($error) ? 'block' : 'none'; ?>">
                    <?php echo $error; ?>
                </div>

                <form id="appointmentForm" method="POST">
                    <input type="hidden" name="action" value="confirm_booking">
                    <input type="hidden" name="service_id" value="<?php echo htmlspecialchars($service_id); ?>">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">
                                <span>🐾</span> Select Your Pet
                            </label>
                            <div class="pet-selection">
                                <?php if (empty($pets_list)): ?>
                                    <div class="empty-pet-state">
                                        You have no pets registered. Please <a href="add_pet.php" style="color: inherit;">add a pet</a> first.
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($pets_list as $pet): ?>
                                        <div 
                                            class="pet-card" 
                                            data-pet-id="<?php echo $pet['pet_id']; ?>" 
                                            data-pet-name="<?php echo htmlspecialchars($pet['pet_name']); ?>"
                                            data-pet-type="<?php echo htmlspecialchars($pet['pet_type']); ?>"
                                            onclick="selectPet(<?php echo $pet['pet_id']; ?>, '<?php echo htmlspecialchars($pet['pet_name']); ?>', '<?php echo htmlspecialchars($pet['pet_type']); ?>')"
                                        >
                                            <div class="pet-avatar"><?php echo get_pet_emoji($pet['pet_type']); ?></div>
                                            <div class="pet-name"><?php echo htmlspecialchars($pet['pet_name']); ?></div>
                                            <div class="pet-type"><?php echo htmlspecialchars($pet['pet_type']); ?></div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <input type="hidden" id="selected_pet" name="pet_id" required>
                        </div>

                        <div class="datetime-grid">
                            <div class="form-group">
                                <label class="form-label" for="appointment_date">
                                    <span>📅</span> Appointment Date
                                </label>
                                <input 
                                    type="date" 
                                    id="appointment_date" 
                                    name="appointment_date" 
                                    class="form-input" 
                                    required
                                    min="<?php echo date('Y-m-d'); ?>"
                                >
                            </div>

                            <div class="form-group">
                                <label class="form-label">
                                    <span>⏰</span> Preferred Time
                                </label>
                                <div class="time-slots" id="timeSlots">
                                    <div class="time-slot" data-time="09:00">9:00 AM</div>
                                    <div class="time-slot" data-time="10:00">10:00 AM</div>
                                    <div class="time-slot" data-time="11:00">11:00 AM</div>
                                    <div class="time-slot" data-time="14:00">2:00 PM</div>
                                    <div class="time-slot" data-time="15:00">3:00 PM</div>
                                    <div class="time-slot" data-time="16:00">4:00 PM</div>
                                </div>
                                <input type="hidden" id="selected_time" name="appointment_time" required>
                            </div>
                        </div>

                        <div class="form-group" style="grid-column: 1 / -1;">
                            <label class="form-label" for="special_notes">
                                <span>📝</span> Special Notes (Optional)
                            </label>
                            <textarea 
                                id="special_notes" 
                                name="special_notes" 
                                class="form-textarea" 
                                placeholder="Any special instructions or concerns about your pet..."
                            ></textarea>
                        </div>
                    </div>

                    <div class="submit-container">
                        <button type="submit" class="submit-btn" id="submitBtn">
                            <span>📋</span> Schedule Appointment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="confirmModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-icon">✅</div>
                <h3 class="modal-title">Confirm Appointment</h3>
                <p>Please review your appointment details before confirming.</p>
            </div>
            <div class="modal-body" id="confirmationDetails">
                </div>
            <div class="modal-buttons">
                <button class="modal-btn modal-btn-secondary" onclick="closeModal()">Cancel</button>
                <button class="modal-btn modal-btn-primary" onclick="submitFormByModal()">Confirm Booking</button>
            </div>
        </div>
    </div>

    <div id="successModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <svg class="success-checkmark" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52">
                    <circle class="success-checkmark__circle" cx="26" cy="26" r="25" fill="none"/>
                    <path class="success-checkmark__check" fill="none" d="m14.1 27.2l7.1 7.2 16.7-16.8"/>
                </svg>
                <h3 class="modal-title">Appointment Confirmed!</h3>
                <p>Your appointment has been successfully scheduled. We'll send you a confirmation email with all the details.</p>
            </div>
            <div class="modal-buttons">
                <button class="modal-btn modal-btn-primary" onclick="closeSuccessModal()">Great, Thanks!</button>
            </div>
        </div>
    </div>

    <script>
        // Global variables
        let selectedPetId = null;
        let selectedPetName = '';
        let selectedPetType = '';
        let selectedTime = '';
        let selectedDate = '';
        
        // Data passed from PHP for confirmation modal
        const serviceName = <?php echo json_encode($service_data['name'] ?? 'N/A'); ?>;
        // FIX: The JS variable now uses 'duration_minutes' from PHP variable.
        const serviceDuration = <?php echo json_encode(format_duration($service_data['duration_minutes'] ?? 0)); ?>;
        const servicePrice = <?php echo json_encode('$' . number_format($service_data['price'] ?? 0, 2)); ?>;
        
        // Set minimum date to today (already in original code, improved for clarity)
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('appointment_date').setAttribute('min', today);
        });

        // Pet Selection Function
        function selectPet(petId, petName, petType) {
            // Remove selected class from all pet cards
            document.querySelectorAll('.pet-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            // Add selected class to clicked card
            event.target.closest('.pet-card').classList.add('selected');
            
            // Store selected pet data
            selectedPetId = petId;
            selectedPetName = petName;
            selectedPetType = petType;
            
            // Update hidden input
            document.getElementById('selected_pet').value = petId;
            
            // Add animation effect
            const card = event.target.closest('.pet-card');
            card.style.transform = 'scale(0.95)';
            setTimeout(() => {
                card.style.transform = 'translateY(-3px) scale(1.02)';
            }, 150);
            
            // Clear any error messages related to pet selection
            document.getElementById('errorMessage').style.display = 'none';
        }

        // Time Selection Function
        function selectTime(time) {
            // Check if slot is unavailable (for future/complex logic)
            if (event.target.classList.contains('unavailable')) return;

            // Remove selected class from all time slots
            document.querySelectorAll('.time-slot').forEach(slot => {
                slot.classList.remove('selected');
            });
            
            // Add selected class to clicked slot
            event.target.classList.add('selected');
            
            // Store selected time
            selectedTime = time;
            
            // Update hidden input
            document.getElementById('selected_time').value = time;
            
            // Add animation effect
            const slot = event.target;
            slot.style.transform = 'scale(0.9)';
            setTimeout(() => {
                slot.style.transform = 'scale(1)';
            }, 150);
        }

        // --- CORE FORM SUBMISSION HANDLER ---
        document.getElementById('appointmentForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Get form data
            const petId = document.getElementById('selected_pet').value;
            const appointmentDate = document.getElementById('appointment_date').value;
            const appointmentTime = document.getElementById('selected_time').value;
            
            // Validate required fields
            if (!petId || !appointmentDate || !appointmentTime) {
                showError('Please select a pet, a date, and a time.');
                return;
            }
            
            // Store the date for confirmation
            selectedDate = appointmentDate;
            
            // Show confirmation modal
            showConfirmationModal();
        });

        // Submit Form by Modal Button (actual submission)
        function submitFormByModal() {
            // Close confirmation modal
            closeModal();
            
            // Show loading state
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.classList.add('loading');
            submitBtn.disabled = true;
            
            // ⚠️ Submit the form to the PHP backend
            document.getElementById('appointmentForm').submit();
        }
        // --- END CORE FORM SUBMISSION HANDLER ---


        // Show Confirmation Modal
   function showConfirmationModal() {
    const modal = document.getElementById('confirmModal');
    const detailsContainer = document.getElementById('confirmationDetails');
    // ... (rest of the content population logic) ...
    
    // 🛠️ FIX: Toggle visibility and opacity for smooth animation
    modal.style.visibility = 'visible'; 
    modal.style.opacity = '1';          
    
    // Format date
    const dateObj = new Date(selectedDate.replace(/-/g, '/')); 
    const formattedDate = dateObj.toLocaleDateString('en-US', {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
    
    // Format time (assuming selectedTime is in HH:MM format)
    const timeParts = selectedTime.split(':');
    // Use a simplified way to convert 24hr to 12hr format for display
    const hours = parseInt(timeParts[0]);
    const minutes = timeParts[1];
    const ampm = hours >= 12 ? 'PM' : 'AM';
    const displayHours = hours % 12 || 12; // 0 should be 12
    const formattedTime = `${displayHours}:${minutes} ${ampm}`;
    
    // Populate confirmation details
    detailsContainer.innerHTML = `
        <div class="detail-row">
            <span class="detail-label">Pet:</span>
            <span class="detail-value">${selectedPetName} (${selectedPetType})</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Service:</span>
            <span class="detail-value">${serviceName}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Date:</span>
            <span class="detail-value">${formattedDate}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Time:</span>
            <span class="detail-value">${formattedTime}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Duration:</span>
            <span class="detail-value">${serviceDuration}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Price:</span>
            <span class="detail-value">${servicePrice}</span>
        </div>
    `;
    
    modal.classList.add('show');
}

        // Close Confirmation Modal
       function closeModal() {
    const modal = document.getElementById('confirmModal');
    // 🛠️ FIX: Toggle visibility and opacity for smooth animation
    modal.style.opacity = '0';          
    setTimeout(() => {
        modal.style.visibility = 'hidden'; 
    }, 300); // Match CSS transition duration
}
        // Show Success Modal
        function showSuccessModal() {
            const modal = document.getElementById('successModal');
            modal.classList.add('show');
        }

        // Close Success Modal
        function closeSuccessModal() {
            const modal = document.getElementById('successModal');
            modal.classList.remove('show');
        }

        // Show Error Message
        function showError(message) {
            const errorDiv = document.getElementById('errorMessage');
            errorDiv.innerHTML = `⚠️ ${message}`;
            errorDiv.style.display = 'block';
            
            // Hide success message if visible
            document.getElementById('successMessage').style.display = 'none';
            
            // Auto hide after 5 seconds
            setTimeout(() => {
                errorDiv.style.display = 'none';
            }, 5000);
            
            // Scroll to top to show message
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // Show Success Message (handled by PHP redirect now)
        // function showSuccess(message) { ... }

        // Reset Form (Simplified since PHP redirects on success)
        function resetForm() {
            document.getElementById('appointmentForm').reset();
            document.querySelectorAll('.pet-card').forEach(card => card.classList.remove('selected'));
            document.querySelectorAll('.time-slot').forEach(slot => slot.classList.remove('selected'));
        }

        // Handle Date Change (for future enhancement to show available times)
        document.getElementById('appointment_date').addEventListener('change', function() {
            const selectedDate = this.value;
            
            // Here you could make an API call to check available times for the selected date
            
            if (selectedDate) {
                const dayOfWeek = new Date(selectedDate.replace(/-/g, '/')).getDay(); // Use replace for compatibility
                const timeSlots = document.querySelectorAll('.time-slot');
                
                // Simulate some unavailable times based on day of week
                timeSlots.forEach((slot, index) => {
                    slot.classList.remove('unavailable', 'selected');
                    
                    // Make some slots unavailable on weekends (just for demo)
                    if (dayOfWeek === 0 || dayOfWeek === 6) { // Sunday or Saturday
                        if (index < 3) { // First three slots unavailable
                            slot.classList.add('unavailable');
                            slot.onclick = null;
                        } else {
                            slot.onclick = () => selectTime(slot.getAttribute('data-time'));
                        }
                    } else {
                        // Reset onClick for weekdays
                         slot.onclick = () => selectTime(slot.getAttribute('data-time'));
                    }
                });
            }
        });

        // Add ripple effect to buttons (kept from original)
        document.querySelectorAll('.modal-btn, .submit-btn').forEach(button => {
            button.addEventListener('click', function(e) {
                if (this.disabled) return;
                
                const ripple = document.createElement('span');
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple.style.cssText = `
                    position: absolute;
                    border-radius: 50%;
                    background: rgba(255, 255, 255, 0.5);
                    width: ${size}px;
                    height: ${size}px;
                    left: ${x}px;
                    top: ${y}px;
                    transform: scale(0);
                    animation: ripple 0.6s linear;
                    pointer-events: none;
                `;
                
                this.appendChild(ripple);
                
                setTimeout(() => {
                    ripple.remove();
                }, 600);
            });
        });

        // Add ripple animation style (kept from original)
        const style = document.createElement('style');
        style.textContent += `
            @keyframes ripple {
                to {
                    transform: scale(2);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);

        // Close modals when clicking outside (kept from original)
        document.addEventListener('click', function(e) {
            const confirmModal = document.getElementById('confirmModal');
            const successModal = document.getElementById('successModal');
            
            if (e.target === confirmModal) {
                closeModal();
            }
            if (e.target === successModal) {
                closeSuccessModal();
            }
        });

        // Add keyboard navigation (kept from original)
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
                closeSuccessModal();
            }
        });

        // Add some interactive feedback for form fields (kept from original)
        document.querySelectorAll('.form-input, .form-textarea').forEach(field => {
            field.addEventListener('focus', function() {
                this.parentElement.style.transform = 'translateY(-2px)';
            });
            
            field.addEventListener('blur', function() {
                this.parentElement.style.transform = 'translateY(0)';
            });
        });

        // Initialize time slot data attributes for easier management (kept from original)
        document.addEventListener('DOMContentLoaded', function() {
            const timeSlots = document.querySelectorAll('.time-slot');
            const times = ['09:00', '10:00', '11:00', '14:00', '15:00', '16:00'];
            
            timeSlots.forEach((slot, index) => {
                // Ensure data-time is set if the HTML structure doesn't include it
                if (!slot.getAttribute('data-time')) {
                    slot.setAttribute('data-time', times[index]);
                }
                slot.onclick = () => selectTime(slot.getAttribute('data-time'));
            });
        });

        // Add a subtle parallax effect to the floating elements (kept from original)
        window.addEventListener('scroll', function() {
            const scrolled = window.pageYOffset;
            const parallax = document.querySelectorAll('.floating-element');
            
            parallax.forEach((element, index) => {
                const speed = (index + 1) * 0.05; // Slightly slower speed
                element.style.transform = `translateY(${scrolled * speed}px)`;
            });
        });

        // Smooth scroll for any anchor links (kept from original)
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>