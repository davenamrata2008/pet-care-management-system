<?php
session_start();

// ------------------------------------
// 1. DB CONNECTION
// ------------------------------------
$host = "localhost";
$username_db = "root"; 
$password_db = "";
$database = "pet_care_db";

$conn = mysqli_connect($host, $username_db, $password_db, $database);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

$user_id = $_SESSION['user_id'] ?? null;
$error = "";
$success = "";

// ------------------------------------
// 2. SESSION CHECK (Adjusted for 'name' but requires 'user_id')
// ------------------------------------
if (!$user_id || !isset($_SESSION['name'])) {
    header("Location: login.php");
    exit();
}

// ------------------------------------
// 3. HANDLE PROFILE PIC UPLOAD
// ------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES['profile_pic'])) {
    $file = $_FILES['profile_pic'];
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = "File upload failed with error code: " . $file['error'];
    } else {
        $target_dir = "uploads/profile_pics/"; // Ensure this directory exists and is writable
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $imageFileType = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_extensions = array("jpg", "jpeg", "png", "gif");

        if (!in_array($imageFileType, $allowed_extensions)) {
            $error = "Only JPG, JPEG, PNG, and GIF files are allowed.";
        } elseif ($file['size'] > 5000000) { // Max file size 5MB
            $error = "File is too large (max 5MB).";
        } else {
            // Create a unique filename based on user_id and a timestamp
            $new_filename = $user_id . '_' . time() . '.' . $imageFileType;
            $target_file = $target_dir . $new_filename;

            if (move_uploaded_file($file["tmp_name"], $target_file)) {
                // Update database with new path
                $stmt_update_pic = $conn->prepare("UPDATE users SET profile_pic_path = ? WHERE user_id = ?");
                $stmt_update_pic->bind_param("si", $target_file, $user_id);
                if ($stmt_update_pic->execute()) {
                    $success = "✅ Profile picture updated successfully!";
                } else {
                    $error = "❌ Database error updating profile picture.";
                }
                $stmt_update_pic->close();
            } else {
                $error = "❌ Failed to move uploaded file.";
            }
        }
    }
}

// ------------------------------------
// 4. FETCH ALL DATA
// ------------------------------------

// A. Fetch User Data
$user_data = [];
$stmt_user = $conn->prepare("SELECT name, email, phone, profile_pic_path, dob, address, password, created_at FROM users WHERE user_id = ?");
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();

if ($result_user->num_rows > 0) {
    $user_data = $result_user->fetch_assoc();
    // Use user data to update session data if needed (e.g., if you change email/name on a separate page)
    $_SESSION['name'] = $user_data['name']; 
    $_SESSION['email'] = $user_data['email'];
} else {
    // Critical error: User session is valid but user not found in DB
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}
$stmt_user->close();

// B. Fetch Pets Data
$pets_data = [];
$total_pets = 0;
$total_age = 0;

$stmt_pets = $conn->prepare("SELECT pet_id, pet_name, pet_type, age, image_path FROM pets WHERE user_id = ?");
$stmt_pets->bind_param("i", $user_id);
$stmt_pets->execute();
$result_pets = $stmt_pets->get_result();

while ($row = $result_pets->fetch_assoc()) {
    $pets_data[] = $row;
    $total_pets++;
    $total_age += $row['age'] ?? 0;
}
$stmt_pets->close();

$avg_age = $total_pets > 0 ? round($total_age / $total_pets, 1) : 0;

// C. Calculate Profile Completion (Frontend-only calculation)
$completion_items = 0;
$total_completion_items = 5; // Name, Phone, Address, DOB, Profile Pic

if (!empty($user_data['name'])) $completion_items++;
if (!empty($user_data['phone'])) $completion_items++;
if (!empty($user_data['address'])) $completion_items++;
if (!empty($user_data['dob'])) $completion_items++;
if (!empty($user_data['profile_pic_path'])) $completion_items++;

$profile_completion = round(($completion_items / $total_completion_items) * 100);

mysqli_close($conn);

// Helper function to get pet emoji
function get_pet_emoji($type) {
    $pet_emojis = [
        'Dog' => '🐕', 'Cat' => '🐱', 'Bird' => '🐦', 
        'Rabbit' => '🐰', 'Fish' => '🐠', 'Hamster' => '🐹',
        'Other' => '🐾'
    ];
    return $pet_emojis[ucfirst($type)] ?? $pet_emojis['Other'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - FurEverFriends</title>
    <style>
     /* ============================================= */
/* GILDED PAW THEME - Profile Page Styling */
/* ============================================= */

:root {
    /* Gilded Paw Color Palette */
    --color-primary: #2E1A1A;
    --color-accent: #AE8E4E;
    --color-secondary: #9A7B3E;
    --color-background: #FAF9F6;
    --color-text-light: #6B7280;
    --color-red: #DC2626;
    --color-white: #FFFFFF;
    --shadow-sm: 0 2px 8px rgba(46, 26, 26, 0.06);
    --shadow-md: 0 4px 16px rgba(46, 26, 26, 0.1);
    --shadow-lg: 0 8px 32px rgba(46, 26, 26, 0.15);
    --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    background: linear-gradient(135deg, #FAF9F6 0%, #F5F3EF 50%, #EFEBE4 100%);
    color: var(--color-primary);
    line-height: 1.6;
    min-height: 100vh;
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
    opacity: 0.4;
}

.floating-element {
    position: absolute;
    font-size: 2rem;
    opacity: 0.06;
    animation: floatGently 25s ease-in-out infinite;
}

.floating-element:nth-child(1) { top: 10%; left: 5%; animation-delay: 0s; }
.floating-element:nth-child(2) { top: 20%; right: 10%; animation-delay: 5s; }
.floating-element:nth-child(3) { top: 50%; left: 15%; animation-delay: 10s; }
.floating-element:nth-child(4) { bottom: 30%; right: 20%; animation-delay: 15s; }
.floating-element:nth-child(5) { bottom: 10%; left: 25%; animation-delay: 20s; }

@keyframes floatGently {
    0%, 100% { transform: translateY(0) rotate(0deg); }
    50% { transform: translateY(-30px) rotate(180deg); }
}

/* Header */
.header {
    background: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(20px);
    box-shadow: var(--shadow-md);
    padding: 1rem 0;
    position: sticky;
    top: 0;
    z-index: 1000;
    border-bottom: 1px solid rgba(174, 142, 78, 0.15);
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
    font-family: 'Playfair Display', serif;
    font-size: 1.75rem;
    font-weight: 800;
    background: linear-gradient(135deg, var(--color-primary), var(--color-accent));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    text-decoration: none;
    transition: var(--transition);
    letter-spacing: -0.5px;
}

.logo:hover {
    transform: scale(1.02);
}

.nav-links {
    display: flex;
    align-items: center;
    gap: 0.25rem;
}

.nav-link {
    text-decoration: none;
    color: var(--color-primary);
    font-weight: 600;
    padding: 0.75rem 1.25rem;
    border-radius: 12px;
    transition: var(--transition);
    font-size: 0.95rem;
}

.nav-link:hover, .nav-link.active {
    background: rgba(174, 142, 78, 0.08);
    color: var(--color-secondary);
}

.user-menu {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.user-avatar {
    width: 45px;
    height: 45px;
    background: linear-gradient(135deg, var(--color-accent), var(--color-secondary));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
    cursor: pointer;
    transition: var(--transition);
    overflow: hidden;
}

.user-avatar:hover {
    transform: scale(1.1);
    box-shadow: 0 8px 25px rgba(174, 142, 78, 0.3);
}

.user-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
}

.logout-btn {
    background: linear-gradient(135deg, var(--color-red), #B91C1C);
    color: white;
    border: none;
    padding: 0.75rem 1.5rem;
    border-radius: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: var(--transition);
    text-decoration: none;
    font-size: 0.9rem;
    box-shadow: 0 2px 8px rgba(220, 38, 38, 0.2);
}

.logout-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(220, 38, 38, 0.3);
}

/* Main Container */
.main-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 2.5rem 2rem;
    position: relative;
    z-index: 1;
}

.page-header {
    text-align: center;
    margin-bottom: 3rem;
}

.page-title {
    font-family: 'Playfair Display', serif;
    font-size: 3rem;
    font-weight: 800;
    background: linear-gradient(135deg, var(--color-primary), var(--color-secondary));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 0.5rem;
    letter-spacing: -1px;
}

.page-subtitle {
    color: var(--color-text-light);
    font-size: 1.15rem;
}

/* Two Panel Layout */
.profile-layout {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 3rem;
    margin-top: 2rem;
}

/* Left Panel - User Info */
.user-panel {
    animation: slideInLeft 0.8s ease-out;
}

.profile-card {
    background: linear-gradient(135deg, var(--color-white), rgba(250,249,246,0.9));
    backdrop-filter: blur(20px);
    border-radius: 24px;
    padding: 2.5rem;
    box-shadow: var(--shadow-md);
    border: 1px solid rgba(174, 142, 78, 0.12);
    margin-bottom: 2rem;
    transition: var(--transition);
}

.profile-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--shadow-lg);
    border-color: rgba(174, 142, 78, 0.25);
}

.profile-avatar-section {
    text-align: center;
    margin-bottom: 2rem;
    position: relative;
}

.profile-avatar {
    width: 120px;
    height: 120px;
    background: linear-gradient(135deg, var(--color-accent), var(--color-secondary));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 3rem;
    color: white;
    font-weight: bold;
    margin: 0 auto 1rem;
    position: relative;
    animation: avatarPulse 3s ease-in-out infinite;
    overflow: hidden;
    box-shadow: var(--shadow-md);
}

.profile-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

@keyframes avatarPulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.05); }
}

.profile-name {
    font-family: 'Playfair Display', serif;
    font-size: 1.8rem;
    font-weight: 700;
    color: var(--color-primary);
    margin-bottom: 0.5rem;
}

.profile-email {
    color: var(--color-text-light);
    margin-bottom: 1rem;
}

.completion-bar {
    margin-bottom: 2rem;
}

.completion-label {
    display: flex;
    justify-content: space-between;
    margin-bottom: 0.5rem;
    font-size: 0.9rem;
    color: var(--color-text-light);
    font-weight: 500;
}

.completion-progress {
    width: 100%;
    height: 8px;
    background: rgba(174, 142, 78, 0.1);
    border-radius: 4px;
    overflow: hidden;
}

.completion-fill {
    height: 100%;
    background: linear-gradient(90deg, var(--color-accent), var(--color-secondary));
    border-radius: 4px;
    transition: width 1s ease-out;
    position: relative;
}

.completion-fill::after {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
    animation: shimmer 2s infinite;
}

@keyframes shimmer {
    0% { left: -100%; }
    100% { left: 100%; }
}

.profile-info {
    margin-bottom: 2rem;
}

.info-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem 0;
    border-bottom: 1px solid rgba(174, 142, 78, 0.1);
    transition: var(--transition);
}

.info-item:hover {
    background: rgba(174, 142, 78, 0.05);
    border-radius: 8px;
    padding-left: 1rem;
    padding-right: 1rem;
}

.info-label {
    font-weight: 600;
    color: var(--color-primary);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.info-value {
    color: var(--color-text-light);
    font-weight: 500;
}

.profile-actions {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.btn {
    padding: 1rem 1.5rem;
    border: none;
    border-radius: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: var(--transition);
    text-decoration: none;
    text-align: center;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    position: relative;
    overflow: hidden;
    font-size: 0.95rem;
}

.btn-primary {
    background: linear-gradient(135deg, var(--color-accent), var(--color-secondary));
    color: white;
    box-shadow: var(--shadow-sm);
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(174, 142, 78, 0.3);
}

.btn-secondary {
    background: rgba(174, 142, 78, 0.1);
    color: var(--color-secondary);
    border: 2px solid rgba(174, 142, 78, 0.2);
}

.btn-secondary:hover {
    background: rgba(174, 142, 78, 0.15);
    border-color: rgba(174, 142, 78, 0.3);
    transform: translateY(-2px);
}

/* Statistics Card */
.stats-card {
    background: linear-gradient(135deg, var(--color-white), rgba(250,249,246,0.9));
    backdrop-filter: blur(20px);
    border-radius: 24px;
    padding: 2rem;
    box-shadow: var(--shadow-md);
    border: 1px solid rgba(174, 142, 78, 0.12);
}

.stats-title {
    font-family: 'Playfair Display', serif;
    font-size: 1.3rem;
    font-weight: 700;
    color: var(--color-primary);
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
}

.stat-item {
    text-align: center;
    padding: 1rem;
    background: linear-gradient(135deg, #FEF3E2, #F5EDD5);
    border-radius: 12px;
    transition: transform 0.3s ease;
    border: 1px solid rgba(174, 142, 78, 0.1);
}

.stat-item:hover {
    transform: scale(1.05);
}

.stat-number {
    font-family: 'Playfair Display', serif;
    font-size: 1.8rem;
    font-weight: 800;
    color: var(--color-primary);
    display: block;
    margin-bottom: 0.3rem;
}

.stat-label {
    color: var(--color-text-light);
    font-size: 0.8rem;
    font-weight: 500;
}

/* Right Panel - Pets */
.pets-panel {
    animation: slideInRight 0.8s ease-out;
}

.pets-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
}

.pets-title {
    font-family: 'Playfair Display', serif;
    font-size: 2rem;
    font-weight: 700;
    color: var(--color-primary);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.add-pet-btn {
    background: linear-gradient(135deg, var(--color-accent), var(--color-secondary));
    color: white;
    border: none;
    padding: 1rem 2rem;
    border-radius: 50px;
    font-weight: 600;
    cursor: pointer;
    transition: var(--transition);
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    position: relative;
    overflow: hidden;
    box-shadow: var(--shadow-sm);
}

.add-pet-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 30px rgba(174, 142, 78, 0.4);
}

.add-pet-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s;
}

.add-pet-btn:hover::before {
    left: 100%;
}

.pets-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 2rem;
}

.pet-card {
    background: linear-gradient(135deg, var(--color-white), rgba(250,249,246,0.9));
    backdrop-filter: blur(20px);
    border-radius: 20px;
    padding: 2rem;
    box-shadow: var(--shadow-sm);
    border: 1px solid rgba(174, 142, 78, 0.12);
    transition: var(--transition);
    position: relative;
    overflow: hidden;
}

.pet-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(174, 142, 78, 0.05), transparent);
    transition: left 0.6s;
    z-index: 1;
}

.pet-card:hover::before {
    left: 100%;
}

.pet-card:hover {
    transform: translateY(-8px);
    box-shadow: var(--shadow-lg);
    border-color: rgba(174, 142, 78, 0.25);
}

.pet-card > * {
    position: relative;
    z-index: 2;
}

.pet-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1.5rem;
}

.pet-avatar {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, var(--color-accent), var(--color-secondary));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.5rem;
    margin-bottom: 1rem;
    animation: petBounce 3s ease-in-out infinite;
    position: relative;
    overflow: hidden;
    box-shadow: var(--shadow-sm);
}

.pet-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
}

@keyframes petBounce {
    0%, 100% { transform: scale(1) rotate(0deg); }
    50% { transform: scale(1.1) rotate(5deg); }
}

.pet-info h3 {
    font-family: 'Playfair Display', serif;
    font-size: 1.4rem;
    font-weight: 700;
    color: var(--color-primary);
    margin-bottom: 0.3rem;
}

.pet-type {
    color: var(--color-text-light);
    font-size: 0.9rem;
    margin-bottom: 0.5rem;
}

.pet-actions {
    display: flex;
    gap: 0.5rem;
}

.action-btn {
    width: 35px;
    height: 35px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    transition: var(--transition);
    display: flex;
    align-items: center;
    justify-content: center;
}

.edit-btn {
    background: rgba(174, 142, 78, 0.1);
    color: var(--color-secondary);
}

.edit-btn:hover {
    background: rgba(174, 142, 78, 0.2);
    transform: scale(1.1);
}

.delete-btn {
    background: rgba(220, 38, 38, 0.1);
    color: var(--color-red);
}

.delete-btn:hover {
    background: rgba(220, 38, 38, 0.2);
    transform: scale(1.1);
}

.pet-details {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
    margin-top: 1rem;
}

.detail-item {
    text-align: center;
    padding: 0.8rem;
    background: rgba(174, 142, 78, 0.05);
    border-radius: 8px;
    transition: var(--transition);
    border: 1px solid rgba(174, 142, 78, 0.08);
}

.detail-item:hover {
    background: rgba(174, 142, 78, 0.1);
    transform: scale(1.02);
}

.detail-label {
    font-size: 0.8rem;
    color: var(--color-text-light);
    display: block;
    margin-bottom: 0.2rem;
}

.detail-value {
    font-weight: 600;
    color: var(--color-primary);
}

/* Empty State */
.empty-pets {
    text-align: center;
    padding: 4rem 2rem;
    background: linear-gradient(135deg, var(--color-white), rgba(250,249,246,0.95));
    backdrop-filter: blur(20px);
    border-radius: 20px;
    box-shadow: var(--shadow-md);
    border: 2px dashed rgba(174, 142, 78, 0.2);
}

.empty-icon {
    font-size: 4rem;
    margin-bottom: 1rem;
    opacity: 0.5;
    animation: floatSlow 4s ease-in-out infinite;
}

@keyframes floatSlow {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-10px); }
}

.empty-title {
    font-family: 'Playfair Display', serif;
    font-size: 1.5rem;
    color: var(--color-primary);
    margin-bottom: 0.5rem;
}

.empty-subtitle {
    color: var(--color-text-light);
    margin-bottom: 2rem;
}

/* Modal Styles */
.modal {
    display: none;
    position: fixed;
    z-index: 2000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(46, 26, 26, 0.5);
    backdrop-filter: blur(5px);
    animation: modalFadeIn 0.3s ease-out;
}

@keyframes modalFadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.modal-content {
    background: white;
    margin: 5% auto;
    padding: 2.5rem;
    border-radius: 20px;
    width: 90%;
    max-width: 500px;
    position: relative;
    animation: modalSlideIn 0.3s ease-out;
    box-shadow: var(--shadow-lg);
    border: 1px solid rgba(174, 142, 78, 0.15);
}

@keyframes modalSlideIn {
    from {
        opacity: 0;
        transform: translateY(-30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.close {
    position: absolute;
    right: 1.5rem;
    top: 1.5rem;
    font-size: 1.5rem;
    font-weight: bold;
    cursor: pointer;
    color: var(--color-text-light);
    transition: color 0.3s ease;
}

.close:hover {
    color: var(--color-red);
}

.modal-title {
    font-family: 'Playfair Display', serif;
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--color-primary);
    margin-bottom: 1.5rem;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
    color: var(--color-primary);
}

.form-input {
    width: 100%;
    padding: 1rem;
    border: 2px solid rgba(174, 142, 78, 0.2);
    border-radius: 10px;
    font-size: 1rem;
    transition: var(--transition);
    background: var(--color-background);
}

.form-input:focus {
    outline: none;
    border-color: var(--color-secondary);
    box-shadow: 0 0 0 3px rgba(174, 142, 78, 0.1);
}

.file-input-wrapper {
    display: inline-block;
    position: relative;
    overflow: hidden;
    border: 2px solid rgba(174, 142, 78, 0.2);
    border-radius: 10px;
    padding: 10px;
    cursor: pointer;
    background-color: var(--color-background);
}

.file-input-wrapper:hover {
    border-color: var(--color-secondary);
}

.file-input-wrapper input[type="file"] {
    position: absolute;
    left: 0;
    top: 0;
    opacity: 0;
    cursor: pointer;
}

.message-success {
    background: linear-gradient(135deg, #D4EDDA, #C3E6CB);
    color: #155724;
    padding: 15px;
    border-radius: 12px;
    margin-bottom: 20px;
    border: 1px solid #C3E6CB;
    box-shadow: var(--shadow-sm);
}

.message-error {
    background: linear-gradient(135deg, #F8D7DA, #F5C6CB);
    color: #721C24;
    padding: 15px;
    border-radius: 12px;
    margin-bottom: 20px;
    border: 1px solid #F5C6CB;
    box-shadow: var(--shadow-sm);
}

/* Responsive Design */
@media (max-width: 1024px) {
    .profile-layout {
        grid-template-columns: 1fr;
        gap: 2rem;
    }

    .pets-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .main-container {
        padding: 2rem 1rem;
    }

    .page-title {
        font-size: 2rem;
    }

    .pets-header {
        flex-direction: column;
        gap: 1rem;
        text-align: center;
    }

    .pet-details {
        grid-template-columns: 1fr;
    }

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .nav-links {
        display: none;
    }

    .header-container {
        flex-direction: column;
        gap: 1rem;
    }
}

/* Animations */
@keyframes slideInLeft {
    from {
        opacity: 0;
        transform: translateX(-50px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

@keyframes slideInRight {
    from {
        opacity: 0;
        transform: translateX(50px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}
    </style>
</head>
<body>
    <div class="bg-animations">
        <div class="floating-element">🐾</div>
        <div class="floating-element">💖</div>
        <div class="floating-element">⭐</div>
        <div class="floating-element">🦴</div>
        <div class="floating-element">🐕</div>
    </div>

    <header class="header">
        <div class="header-container">
            <a href="index.php" class="logo">🐾 FurEverFriends</a>
            <nav class="nav-links">
                <a href="dashboard.php" class="nav-link">Dashboard</a>
                <a href="profile.php" class="nav-link active">Profile</a>
                <a href="my_pets.php" class="nav-link">My Pets</a>
            </nav>
            <div class="user-menu">
                <div class="user-avatar">
                    <?php if (!empty($user_data['profile_pic_path'])): ?>
                        <img src="<?php echo htmlspecialchars($user_data['profile_pic_path']); ?>" alt="Profile Picture">
                    <?php else: ?>
                        <?php echo strtoupper(substr($user_data['name'] ?? 'U', 0, 1)); ?>
                    <?php endif; ?>
                </div>
                <a href="logout.php" class="logout-btn" onclick="return confirm('Are you sure you want to logout?')">
                    Logout
                </a>
            </div>
        </div>
    </header>

    <div class="main-container">
        <?php if (!empty($success)) echo "<div class='message-success'>$success</div>"; ?>
        <?php if (!empty($error)) echo "<div class='message-error'>$error</div>"; ?>
        
        <div class="page-header">
            <h1 class="page-title">My Profile</h1>
            <p class="page-subtitle">Manage your account and pet information</p>
        </div>

        <div class="profile-layout">
            <div class="user-panel">
                <div class="profile-card">
                    <div class="profile-avatar-section">
                        <div class="profile-avatar">
                            <?php if (!empty($user_data['profile_pic_path'])): ?>
                                <img src="<?php echo htmlspecialchars($user_data['profile_pic_path']); ?>" alt="Profile Picture">
                            <?php else: ?>
                                <?php echo strtoupper(substr($user_data['name'] ?? 'U', 0, 1)); ?>
                            <?php endif; ?>
                        </div>
                        
                        <form method="post" enctype="multipart/form-data" style="margin-top: -30px; margin-bottom: 20px;">
                            <label class="btn btn-secondary" style="padding: 0.5rem 1rem; font-size: 0.9rem;">
                                📷 Change Photo
                                <input type="file" name="profile_pic" onchange="this.form.submit()" style="display: none;">
                            </label>
                        </form>
                        
                        <h2 class="profile-name"><?php echo htmlspecialchars($user_data['name'] ?? 'User'); ?></h2>
                        <p class="profile-email"><?php echo htmlspecialchars($user_data['email'] ?? 'N/A'); ?></p>
                    </div>

                    <div class="completion-bar">
                        <div class="completion-label">
                            <span>Profile Completion</span>
                            <span><?php echo $profile_completion; ?>%</span>
                        </div>
                        <div class="completion-progress">
                            <div class="completion-fill" style="width: <?php echo $profile_completion; ?>%;"></div>
                        </div>
                    </div>

                    <div class="profile-info">
                        <div class="info-item">
                            <span class="info-label">
                                <span>📧</span> Email
                            </span>
                            <span class="info-value"><?php echo htmlspecialchars($user_data['email'] ?? 'N/A'); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">
                                <span>📱</span> Phone
                            </span>
                            <span class="info-value"><?php echo htmlspecialchars($user_data['phone'] ?? 'N/A'); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">
                                <span>🏠</span> Address
                            </span>
                            <span class="info-value"><?php echo htmlspecialchars($user_data['address'] ?? 'Not Set'); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">
                                <span>🎂</span> D.O.B
                            </span>
                            <span class="info-value"><?php echo htmlspecialchars($user_data['dob'] ?? 'Not Set'); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">
                                <span>📅</span> Joined
                            </span>
                            <span class="info-value"><?php echo date('M j, Y', strtotime($user_data['created_at'])); ?></span>
                        </div>
                    </div>

                    <div class="profile-actions">
                        <button class="btn btn-primary" onclick="openModal('editProfileModal')">
                            <span>✏️</span> Edit Details
                        </button>
                        <button class="btn btn-secondary" onclick="openModal('changePasswordModal')">
                            <span>🔒</span> Change Password
                        </button>
                    </div>
                </div>

                <div class="stats-card">
                    <h3 class="stats-title">
                        <span>📊</span> Quick Stats
                    </h3>
                    <div class="stats-grid">
                        <div class="stat-item">
                            <span class="stat-number" id="totalPetsCount"><?php echo $total_pets; ?></span>
                            <span class="stat-label">Total Pets</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number" id="avgAge"><?php echo $avg_age; ?></span>
                            <span class="stat-label">Avg Pet Age (Years)</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number">24/7</span>
                            <span class="stat-label">Care Available</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number">100%</span>
                            <span class="stat-label">Love Guaranteed</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pets-panel">
                <div class="pets-header">
                    <h2 class="pets-title">
                        <span>🐾</span> My Pets
                    </h2>
                    <a href="add_pet.php" class="add-pet-btn">
                        <span>➕</span> Add New Pet
                    </a>
                </div>

                <?php if (empty($pets_data)): ?>
                <div class="empty-pets">
                    <div class="empty-icon">🐕</div>
                    <h3 class="empty-title">No pets yet!</h3>
                    <p class="empty-subtitle">Add your first furry friend to get started</p>
                    <a href="add_pet.php" class="btn btn-primary">
                        <span>➕</span> Add Your First Pet
                    </a>
                </div>
                <?php else: ?>
                <div class="pets-grid">
                    <?php foreach ($pets_data as $pet): 
                        $pet_type_class = strtolower($pet['pet_type']) . '-bg';
                    ?>
                    <div class="pet-card <?php echo $pet_type_class; ?>" data-pet-id="<?php echo $pet['pet_id']; ?>">
                        <div class="pet-header">
                            <div class="pet-info">
                                <div class="pet-avatar">
                                    <?php if (!empty($pet['image_path'])): ?>
                                        <img src="<?php echo htmlspecialchars($pet['image_path']); ?>" alt="<?php echo htmlspecialchars($pet['pet_name']); ?>">
                                    <?php else: ?>
                                        <?php echo get_pet_emoji($pet['pet_type']); ?>
                                    <?php endif; ?>
                                </div>
                                <h3><?php echo htmlspecialchars($pet['pet_name']); ?></h3>
                                <p class="pet-type"><?php echo htmlspecialchars($pet['pet_type'] ?? 'Unknown'); ?></p>
                            </div>
                            <div class="pet-actions">
                                <button class="action-btn edit-btn" onclick="window.location.href='edit_pet.php?id=<?php echo $pet['pet_id']; ?>'" title="Edit Pet">
                                    ✏️
                                </button>
                                <button class="action-btn delete-btn" onclick="deletePet(<?php echo $pet['pet_id']; ?>, '<?php echo htmlspecialchars($pet['pet_name']); ?>')" title="Delete Pet">
                                    🗑️
                                </button>
                            </div>
                        </div>

                        <div class="pet-details">
                            <div class="detail-item">
                                <span class="detail-label">Age</span>
                                <span class="detail-value"><?php echo $pet['age'] ?? 'N/A'; ?> years</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Joined</span>
                                <span class="detail-value"><?php echo date('M j, Y', strtotime($pet['created_at'] ?? 'now')); ?></span>
                            </div>
                            </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div id="editProfileModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('editProfileModal')">&times;</span>
            <h2 class="modal-title">Edit Profile</h2>
            <form id="editProfileForm" method="POST" action="update_profile.php"> <div class="form-group">
                    <label class="form-label" for="editName">Full Name</label>
                    <input type="text" id="editName" name="name" class="form-input" value="<?php echo htmlspecialchars($user_data['name'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="editPhone">Phone Number</label>
                    <input type="tel" id="editPhone" name="phone" class="form-input" value="<?php echo htmlspecialchars($user_data['phone'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="editAddress">Address</label>
                    <textarea id="editAddress" name="address" class="form-input"><?php echo htmlspecialchars($user_data['address'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label" for="editDob">Date of Birth</label>
                    <input type="date" id="editDob" name="dob" class="form-input" value="<?php echo htmlspecialchars($user_data['dob'] ?? ''); ?>">
                </div>
                <div class="profile-actions">
                    <button type="submit" class="btn btn-primary">
                        <span>💾</span> Save Changes
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editProfileModal')">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="changePasswordModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('changePasswordModal')">&times;</span>
            <h2 class="modal-title">Change Password</h2>
            <form id="changePasswordForm" method="POST" action="change_password.php">
                <div class="form-group">
                    <label class="form-label" for="currentPassword">Current Password</label>
                    <input type="password" id="currentPassword" name="current_password" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="newPassword">New Password</label>
                    <input type="password" id="newPassword" name="new_password" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="confirmPassword">Confirm New Password</label>
                    <input type="password" id="confirmPassword" name="confirm_password" class="form-input" required>
                </div>
                <div class="profile-actions">
                    <button type="submit" class="btn btn-primary">
                        <span>🔒</span> Update Password
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal('changePasswordModal')">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Modal functionality (keeping existing)
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
            document.body.style.overflow = 'hidden';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        // Close modal when clicking outside (keeping existing)
        window.addEventListener('click', function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target === modal) {
                    modal.style.display = 'none';
                    document.body.style.overflow = 'auto';
                }
            });
        });

        // Pet card animations (keeping existing)
        document.querySelectorAll('.pet-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-8px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });

        // Sparkle effect on pet cards (keeping existing)
        document.querySelectorAll('.pet-card').forEach(card => {
            card.addEventListener('mouseenter', function(e) {
                createSparkles(e.currentTarget);
            });
        });

        function createSparkles(element) {
            for (let i = 0; i < 3; i++) {
                setTimeout(() => {
                    const sparkle = document.createElement('div');
                    sparkle.textContent = '✨';
                    sparkle.style.cssText = `
                        position: absolute;
                        left: ${Math.random() * element.offsetWidth}px;
                        top: ${Math.random() * element.offsetHeight}px;
                        font-size: 1rem;
                        pointer-events: none;
                        animation: sparkleFloat 1s ease-out;
                        z-index: 10;
                    `;
                    
                    element.appendChild(sparkle);
                    setTimeout(() => sparkle.remove(), 1000);
                }, i * 200);
            }
        }

        // Add sparkle animation (keeping existing)
        const sparkleStyle = document.createElement('style');
        sparkleStyle.textContent = `
            @keyframes sparkleFloat {
                0% {
                    opacity: 0;
                    transform: scale(0) rotate(0deg) translateY(0);
                }
                50% {
                    opacity: 1;
                    transform: scale(1) rotate(180deg) translateY(-20px);
                }
                100% {
                    opacity: 0;
                    transform: scale(0) rotate(360deg) translateY(-40px);
                }
            }
        `;
        document.head.appendChild(sparkleStyle);

        // Delete pet function (keeping existing)
        function deletePet(petId, petName) {
            if (confirm(`Are you sure you want to delete ${petName}? This action cannot be undone.`)) {
                
                // ⚠️ In a real app, this would be an AJAX call to delete_pet.php
                // For now, it's a frontend simulation:
                
                const card = document.querySelector(`[data-pet-id="${petId}"]`);
                card.style.transition = 'all 0.5s ease';
                card.style.opacity = '0.5';
                card.style.transform = 'scale(0.9)';
                
                // Simulate API call
                setTimeout(() => {
                    card.style.animation = 'fadeOut 0.5s ease-out';
                    setTimeout(() => {
                        card.remove();
                        updateStats();
                        showNotification('Pet deleted successfully', 'success');
                    }, 500);
                }, 1000);
            }
        }

        // Update statistics after pet deletion (keeping existing)
        function updateStats() {
            const remainingPets = document.querySelectorAll('.pet-card').length;
            document.getElementById('totalPetsCount').textContent = remainingPets;
            
            if (remainingPets === 0) {
                document.querySelector('.pets-grid').innerHTML = `
                    <div class="empty-pets">
                        <div class="empty-icon">🐕</div>
                        <h3 class="empty-title">No pets yet!</h3>
                        <p class="empty-subtitle">Add your first furry friend to get started</p>
                        <a href="add_pet.php" class="btn btn-primary">
                            <span>➕</span> Add Your First Pet
                        </a>
                    </div>
                `;
            }
        }

        // Ripple effect (keeping existing)
        function createRipple(element) {
            const rect = element.getBoundingClientRect();
            const ripple = document.createElement('span');
            const size = Math.max(rect.width, rect.height);
            
            ripple.style.cssText = `
                position: absolute;
                width: ${size}px;
                height: ${size}px;
                left: ${rect.width / 2 - size / 2}px;
                top: ${rect.height / 2 - size / 2}px;
                background: rgba(45, 106, 79, 0.3);
                border-radius: 50%;
                transform: scale(0);
                animation: ripple 0.6s ease-out;
                pointer-events: none;
            `;
            
            element.style.position = 'relative';
            element.appendChild(ripple);
            setTimeout(() => ripple.remove(), 600);
        }

        // Form submissions (Keeping the structure but removing the direct JS update for API calls)
        // **NOTE: You will need to create update_profile.php and change_password.php**
        
        document.getElementById('editProfileForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const button = this.querySelector('button[type="submit"]');
            button.innerHTML = '<span>⏳</span> Saving...';
            button.disabled = true;

            // ⚠️ In a real app, use fetch/AJAX here to send data to update_profile.php
            // For now, reload the page after a delay to reflect changes (if PHP handled the update)
            setTimeout(() => {
                showNotification('Profile data saved! Reloading...', 'success');
                // Since we can't truly update the session/db via pure JS, we simulate a form submit:
                // If you implement update_profile.php, remove this timeout and allow the form action to proceed
                // e.target.submit(); 
                window.location.reload(); 
            }, 2000);
        });

        document.getElementById('changePasswordForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            
            if (newPassword !== confirmPassword) {
                showNotification('Passwords do not match!', 'error');
                return;
            }
            
            const button = this.querySelector('button[type="submit"]');
            button.innerHTML = '<span>⏳</span> Updating...';
            button.disabled = true;
            
            // ⚠️ In a real app, use fetch/AJAX here to send data to change_password.php
            setTimeout(() => {
                button.innerHTML = '<span>🔒</span> Update Password';
                button.disabled = false;
                closeModal('changePasswordModal');
                showNotification('Password update simulated!', 'success');
                this.reset();
            }, 2000);
        });

        // Notification system (keeping existing)
        function showNotification(message, type = 'success') {
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed;
                top: 100px;
                right: 20px;
                padding: 1rem 1.5rem;
                border-radius: 12px;
                color: white;
                font-weight: 600;
                z-index: 3000;
                animation: slideInRight 0.3s ease-out;
                max-width: 300px;
                box-shadow: 0 10px 25px rgba(0,0,0,0.2);
                ${type === 'success' ? 'background: linear-gradient(135deg, #10B981, #059669);' : 'background: linear-gradient(135deg, #EF4444, #DC2626);'}
            `;
            
            notification.innerHTML = `
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <span>${type === 'success' ? '✅' : '❌'}</span>
                    <span>${message}</span>
                </div>
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.animation = 'slideOutRight 0.3s ease-out';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }

        // Add slide animations for notifications (keeping existing)
        const notificationStyle = document.createElement('style');
        notificationStyle.textContent = `
            @keyframes slideInRight {
                from {
                    opacity: 0;
                    transform: translateX(100px);
                }
                to {
                    opacity: 1;
                    transform: translateX(0);
                }
            }
            
            @keyframes slideOutRight {
                from {
                    opacity: 1;
                    transform: translateX(0);
                }
                to {
                    opacity: 0;
                    transform: translateX(100px);
                }
            }
            
            @keyframes fadeOut {
                to {
                    opacity: 0;
                    transform: scale(0.8);
                }
            }
        `;
        document.head.appendChild(notificationStyle);

        // Profile completion animation (keeping existing)
        window.addEventListener('load', function() {
            setTimeout(() => {
                const completionBar = document.querySelector('.completion-fill');
                completionBar.style.width = '0%';
                setTimeout(() => {
                    completionBar.style.width = '<?php echo $profile_completion; ?>%';
                }, 500);
            }, 1000);
        });

        // Animated counters (keeping existing)
        function animateCounter(element, target, suffix = '') {
            let current = 0;
            const increment = target / 30;
            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    element.textContent = target + suffix;
                    clearInterval(timer);
                } else {
                    element.textContent = Math.floor(current) + suffix;
                }
            }, 50);
        }

        // Initialize counters (keeping existing)
        window.addEventListener('load', function() {
            setTimeout(() => {
                animateCounter(document.getElementById('totalPetsCount'), <?php echo $total_pets; ?>);
                if (<?php echo $avg_age; ?> > 0) {
                    animateCounter(document.getElementById('avgAge'), <?php echo $avg_age; ?>);
                }
            }, 1500);
        });

        // Add keyboard shortcuts (keeping existing)
        document.addEventListener('keydown', function(e) {
            if (e.altKey && e.key === 'e') {
                e.preventDefault();
                openModal('editProfileModal');
            }
            if (e.altKey && e.key === 'p') {
                e.preventDefault();
                openModal('changePasswordModal');
            }
            if (e.key === 'Escape') {
                const openModals = document.querySelectorAll('.modal[style*="block"]');
                openModals.forEach(modal => {
                    modal.style.display = 'none';
                    document.body.style.overflow = 'auto';
                });
            }
        });

        // Show keyboard shortcuts hint (keeping existing)
        setTimeout(() => {
            const hint = document.createElement('div');
            hint.style.cssText = `
                position: fixed;
                bottom: 20px;
                left: 20px;
                background: rgba(45, 106, 79, 0.9);
                color: white;
                padding: 10px;
                border-radius: 8px;
                font-size: 12px;
                opacity: 0;
                transition: opacity 0.3s ease;
                z-index: 1000;
            `;
            hint.innerHTML = `
                <strong>💡 Shortcuts:</strong><br>
                Alt+E: Edit Profile | Alt+P: Change Password<br>
                Esc: Close Modals
            `;
            document.body.appendChild(hint);
            
            setTimeout(() => hint.style.opacity = '1', 100);
            setTimeout(() => {
                hint.style.opacity = '0';
                setTimeout(() => hint.remove(), 300);
            }, 4000);
        }, 2000);
    </script>
</body>
</html>