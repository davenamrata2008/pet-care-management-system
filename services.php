<?php
session_start();

// ------------------------------------
// 1. DB CONNECTION & INITIAL SETUP
// ------------------------------------
$host = "localhost";
$username_db = "root"; 
$password_db = "";
$database = "pet_care_db";

$conn = new mysqli($host, $username_db, $password_db, $database);

if ($conn->connect_error) {
    // Keep error message simple but allow page to load with no services
    $error = "Database connection failed: " . $conn->connect_error;
}

$user_id = $_SESSION['user_id'] ?? null;
$username = 'Guest';
$user_profile_img = '';
$services_data = [];

// ------------------------------------
// 2. DYNAMIC USER DATA FETCH
// ------------------------------------
if (!empty($user_id) && empty($error)) {
    // Fetch User Profile Picture and Name from the 'users' table
    $stmt = $conn->prepare("SELECT name, profile_pic_path FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($user_row = $result->fetch_assoc()) {
        // Set dynamic username
        $username = htmlspecialchars($user_row['name']);
        
        // Get profile picture path. Use null coalescing for safety.
        $profile_path = $user_row['profile_pic_path'] ?? ''; 
        
        // Convert local path to a URL if necessary (assumes 'uploads/' is relative to root)
        if (!empty($profile_path)) {
            // NOTE: Adjust the base URL structure if your images are accessed differently
            $user_profile_img = $profile_path; 
        }
    }
    $stmt->close();
}

// ------------------------------------
// 3. HELPER FUNCTIONS 
// (Ensure this entire block is present in your file. I have removed redundancy)
// ------------------------------------
// Helper function for display purposes
function format_duration($minutes) {
    if ($minutes === null || $minutes <= 0) return "N/A";
    if ($minutes >= 1440) return (floor($minutes / 1440)) . " day(s)";
    if ($minutes >= 60 && $minutes % 60 === 0) {
        return ($minutes / 60) . " hr";
    } elseif ($minutes > 60) {
        $hours = floor($minutes / 60);
        $remaining_minutes = $minutes % 60;
        return "{$hours} hr {$remaining_minutes} min";
    }
    return "{$minutes} min";
}

// Helper to provide a relevant icon based on service name (for premium look)
function get_service_icon($service_name) {
    $name = strtolower($service_name);
    if (strpos($name, 'grooming') !== false || strpos($name, 'bath') !== false) return '🛁';
    if (strpos($name, 'vaccination') !== false || strpos($name, 'check-up') !== false) return '🏥';
    if (strpos($name, 'dental') !== false) return '🦷';
    if (strpos($name, 'boarding') !== false || strpos($name, 'overnight') !== false) return '🏠';
    if (strpos($name, 'walker') !== false || strpos($name, 'daycare') !== false) return '🐕';
    if (strpos($name, 'food') !== false || strpos($name, 'delivery') !== false) return '🥩';
    if (strpos($name, 'adoption') !== false) return '💖';
    return '⭐';
}

// Helper to provide a relevant image URL based on service name
function get_service_image($service_name) {
    $name = strtolower($service_name);
    // Add logic here to return an image path from your server based on service type/name
    // Currently using the generic mock logic as before
    if (strpos($name, 'grooming') !== false || strpos($name, 'bath') !== false) return 'https://images.unsplash.com/photo-1548199973-03cce0bbc87b?w=400&h=250&fit=crop';
    if (strpos($name, 'vaccination') !== false || strpos($name, 'check-up') !== false) return 'https://images.unsplash.com/photo-1579633887031-61a5b8209355?w=400&h=250&fit=crop';
    if (strpos($name, 'dental') !== false) return 'https://images.unsplash.com/photo-1543360216-95f744e8574d?w=400&h=250&fit=crop';
    if (strpos($name, 'boarding') !== false || strpos($name, 'overnight') !== false) return 'https://images.unsplash.com/photo-1543466835-00a7907e9de1?w=400&h=250&fit=crop';
    if (strpos($name, 'walker') !== false || strpos($name, 'daycare') !== false) return 'https://images.unsplash.com/photo-1601758228041-f3b2795255f1?w=400&h=250&fit=crop';
    if (strpos($name, 'food') !== false || strpos($name, 'delivery') !== false) return 'https://images.unsplash.com/photo-1546702741-69e160e1069f?w=400&h=250&fit=crop';
    return 'https://images.unsplash.com/photo-1513360371669-4adf3dd7dff8?w=400&h=250&fit=crop';
}

// ------------------------------------
// 4. FETCH SERVICES DATA
// ------------------------------------
if (empty($error)) {
    // Fetch all active, non-deleted services
    $sql = "SELECT service_id, name, description, price, duration_minutes, type FROM services 
            WHERE is_visible = 1 AND is_deleted = 0 ORDER BY price ASC";

    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $services_data[] = $row;
        }
    } else {
        $error = "No active services were retrieved from the database.";
    }
}

if ($conn && !$conn->connect_error) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Services - FurEverFriends</title>
    <style>
        * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Cormorant Garamond', 'Playfair Display', Georgia, serif;
    background: linear-gradient(135deg, #FAF9F6 0%, #F5F3EF 25%, #E8DDD0 50%, #D9CFC0 100%);
    min-height: 100vh;
    color: #2E1A1A;
    overflow-x: hidden;
    position: relative;
}

/* Elegant Background Particles */
.bg-animations {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
    z-index: 0;
    overflow: hidden;
}

.floating-element {
    position: absolute;
    font-size: 3rem;
    opacity: 0.08;
    animation: floatMagic 30s ease-in-out infinite;
    filter: blur(1px);
}

.floating-element:nth-child(1) { top: 10%; left: 5%; animation-delay: 0s; color: #C9A961; }
.floating-element:nth-child(2) { top: 30%; right: 8%; animation-delay: 6s; color: #D4AF37; }
.floating-element:nth-child(3) { top: 60%; left: 3%; animation-delay: 12s; color: #4A3428; }
.floating-element:nth-child(4) { bottom: 20%; right: 10%; animation-delay: 18s; color: #C9A961; }
.floating-element:nth-child(5) { bottom: 10%; left: 15%; animation-delay: 24s; color: #2E1A1A; }

@keyframes floatMagic {
    0%, 100% { transform: translateY(0) rotate(0deg) scale(1); opacity: 0.08; }
    25% { transform: translateY(-40px) rotate(90deg) scale(1.2); opacity: 0.12; }
    50% { transform: translateY(-25px) rotate(180deg) scale(0.9); opacity: 0.06; }
    75% { transform: translateY(-50px) rotate(270deg) scale(1.1); opacity: 0.10; }
}

/* Luxurious Header */
.header {
    background: linear-gradient(135deg, rgba(250, 249, 246, 0.98), rgba(255, 255, 255, 0.95));
    backdrop-filter: blur(25px);
    box-shadow: 0 8px 32px rgba(46, 26, 26, 0.12), 0 2px 8px rgba(201, 169, 97, 0.08);
    padding: 1rem 0;
    position: sticky;
    top: 0;
    z-index: 1000;
    border-bottom: 2px solid rgba(201, 169, 97, 0.15);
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
    font-size: 2rem;
    font-weight: 700;
    background: linear-gradient(135deg, #C9A961 0%, #D4AF37 50%, #C9A961 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    text-decoration: none;
    transition: all 0.4s ease;
    white-space: nowrap;
    letter-spacing: 1px;
    position: relative;
}

.logo::after {
    content: '';
    position: absolute;
    bottom: -5px;
    left: 0;
    width: 0;
    height: 2px;
    background: linear-gradient(90deg, #C9A961, #D4AF37);
    transition: width 0.4s ease;
}

.logo:hover::after {
    width: 100%;
}

.logo:hover {
    transform: scale(1.08);
    filter: brightness(1.2);
}

.nav-links {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin: 0 auto;
}

.nav-link {
    text-decoration: none;
    color: #4A3428;
    font-weight: 600;
    padding: 0.9rem 1.5rem;
    border-radius: 30px;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    border: none;
    background: transparent;
    cursor: pointer;
    font-size: 1rem;
    font-family: 'Poppins', sans-serif;
    letter-spacing: 0.3px;
}

.nav-link::before {
    content: '';
    position: absolute;
    inset: 0;
    border-radius: 30px;
    padding: 2px;
    background: linear-gradient(135deg, #C9A961, #D4AF37);
    -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
    -webkit-mask-composite: xor;
    mask-composite: exclude;
    opacity: 0;
    transition: opacity 0.4s ease;
}

.nav-link:hover::before, .nav-link.active::before {
    opacity: 1;
}

.nav-link:hover, .nav-link.active {
    background: linear-gradient(135deg, rgba(201, 169, 97, 0.12), rgba(212, 175, 55, 0.08));
    color: #2E1A1A;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(201, 169, 97, 0.2);
}

/* Dropdown */
.dropdown {
    position: relative;
    display: inline-block;
}

.dropbtn {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.dropdown-content {
    display: none;
    position: absolute;
    background: linear-gradient(135deg, #FFFFFF, #FAF9F6);
    min-width: 240px;
    box-shadow: 0 12px 40px rgba(46, 26, 26, 0.15), 0 0 0 1px rgba(201, 169, 97, 0.2);
    z-index: 1;
    border-radius: 16px;
    padding: 0.8rem 0;
    margin-top: 0.5rem;
    animation: fadeInDropdown 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

@keyframes fadeInDropdown {
    from { opacity: 0; transform: translateY(-15px); }
    to { opacity: 1; transform: translateY(0); }
}

.dropdown-content a {
    color: #4A3428;
    padding: 14px 24px;
    text-decoration: none;
    display: block;
    font-weight: 500;
    transition: all 0.3s ease;
    font-family: 'Poppins', sans-serif;
    position: relative;
}

.dropdown-content a::before {
    content: '';
    position: absolute;
    left: 0;
    top: 50%;
    transform: translateY(-50%);
    width: 3px;
    height: 0;
    background: linear-gradient(180deg, #C9A961, #D4AF37);
    transition: height 0.3s ease;
}

.dropdown-content a:hover::before {
    height: 60%;
}

.dropdown-content a:hover {
    background: linear-gradient(90deg, rgba(201, 169, 97, 0.08), transparent);
    color: #2E1A1A;
    padding-left: 32px;
}

.dropdown:hover .dropdown-content {
    display: block;
}

/* START: UPDATED AVATAR STYLES */
.profile-btn .avatar {
    width: 36px;
    height: 36px;
    background: linear-gradient(135deg, #C9A961, #D4AF37);
    border-radius: 50%;
    color: white;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 0.95rem;
    box-shadow: 0 4px 12px rgba(201, 169, 97, 0.3);
    border: 2px solid rgba(255, 255, 255, 0.5);
    flex-shrink: 0; /* Added to prevent shrinking */
    overflow: hidden; /* Added for image avatar */
}

.profile-btn .avatar.image-avatar {
    padding: 0;
    background: none;
    border: 2px solid #C9A961;
}

.profile-btn .avatar.image-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
/* END: UPDATED AVATAR STYLES */

.header-actions {
    display: flex;
    align-items: center;
}

.logout-btn {
    background: linear-gradient(135deg, #2E1A1A, #4A3428);
    color: #FAF9F6;
    border: none;
    padding: 0.9rem 1.8rem;
    border-radius: 30px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    box-shadow: 0 6px 20px rgba(46, 26, 26, 0.25);
    font-family: 'Poppins', sans-serif;
}

.logout-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 32px rgba(46, 26, 26, 0.35);
    background: linear-gradient(135deg, #1A0F0F, #2E1A1A);
}

/* Hero Section */
.hero-section {
    position: relative;
    height: 75vh;
    background: 
        linear-gradient(135deg, rgba(46, 26, 26, 0.92), rgba(74, 52, 40, 0.88), rgba(201, 169, 97, 0.85)),
        url('img/bg_dashboard.jfif') center/cover;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    color: #FAF9F6;
    margin-bottom: 5rem;
    overflow: hidden;
    box-shadow: inset 0 -20px 60px rgba(0,0,0,0.3);
}

.hero-section::before {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(circle at 30% 50%, rgba(201, 169, 97, 0.15), transparent 60%);
    animation: heroGlow 8s ease-in-out infinite alternate;
}

@keyframes heroGlow {
    0% { opacity: 0.3; }
    100% { opacity: 0.7; }
}

.hero-content {
    max-width: 900px;
    padding: 3rem;
    z-index: 2;
    position: relative;
}

.hero-title {
    font-size: 4.5rem;
    font-weight: 700;
    margin-bottom: 1.5rem;
    text-shadow: 3px 3px 15px rgba(0,0,0,0.4), 0 0 40px rgba(201, 169, 97, 0.3);
    animation: fadeInUp 1.2s ease-out;
    letter-spacing: 2px;
    background: linear-gradient(135deg, #FFFFFF, #D4AF37);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.hero-subtitle {
    font-size: 1.6rem;
    margin-bottom: 2.5rem;
    opacity: 0.95;
    animation: fadeInUp 1.2s ease-out 0.3s both;
    line-height: 1.8;
    font-weight: 300;
    font-family: 'Poppins', sans-serif;
    text-shadow: 2px 2px 8px rgba(0,0,0,0.3);
}

.hero-cta {
    background: linear-gradient(135deg, #C9A961, #D4AF37, #C9A961);
    background-size: 200% 200%;
    color: #2E1A1A;
    padding: 1.4rem 3rem;
    border: none;
    border-radius: 50px;
    font-size: 1.3rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 12px 35px rgba(201, 169, 97, 0.4), 0 0 0 0 rgba(212, 175, 55, 0.5);
    animation: fadeInUp 1.2s ease-out 0.6s both, shimmer 3s ease-in-out infinite;
    text-decoration: none;
    display: inline-block;
    font-family: 'Poppins', sans-serif;
    position: relative;
    overflow: hidden;
}

.hero-cta::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
    transition: left 0.6s;
}

.hero-cta:hover::before {
    left: 100%;
}

@keyframes shimmer {
    0%, 100% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
}

.hero-cta:hover {
    transform: translateY(-6px) scale(1.05);
    box-shadow: 0 20px 50px rgba(201, 169, 97, 0.6), 0 0 0 8px rgba(212, 175, 55, 0.2);
}

.floating-pets {
    position: absolute;
    width: 100%;
    height: 100%;
    overflow: hidden;
    z-index: 1;
}

.floating-pet {
    position: absolute;
    width: 90px;
    height: 90px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid rgba(201, 169, 97, 0.4);
    animation: float 10s ease-in-out infinite;
    opacity: 0.9;
    box-shadow: 0 15px 40px rgba(0,0,0,0.3), 0 0 20px rgba(201, 169, 97, 0.2);
}

.floating-pet:nth-child(1) { top: 12%; left: 8%; animation-delay: 0s; }
.floating-pet:nth-child(2) { top: 65%; left: 88%; animation-delay: 2s; }
.floating-pet:nth-child(3) { top: 22%; left: 82%; animation-delay: 4s; }
.floating-pet:nth-child(4) { top: 75%; left: 12%; animation-delay: 1s; }
.floating-pet:nth-child(5) { top: 38%; left: 3%; animation-delay: 3s; }
.floating-pet:nth-child(6) { top: 8%; left: 68%; animation-delay: 5s; }

@keyframes float {
    0%, 100% { transform: translateY(0px) rotate(0deg) scale(1); }
    33% { transform: translateY(-40px) rotate(12deg) scale(1.15); }
    66% { transform: translateY(-20px) rotate(-8deg) scale(0.95); }
}

@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(50px); }
    to { opacity: 1; transform: translateY(0); }
}

.main-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 2rem 5rem;
    position: relative;
    z-index: 1;
}

.section-header {
    text-align: center;
    margin-bottom: 4.5rem;
    position: relative;
}

.section-header::after {
    content: '';
    position: absolute;
    bottom: -20px;
    left: 50%;
    transform: translateX(-50%);
    width: 80px;
    height: 3px;
    background: linear-gradient(90deg, transparent, #C9A961, #D4AF37, #C9A961, transparent);
}

.section-title {
    font-size: 3.5rem;
    font-weight: 700;
    background: linear-gradient(135deg, #2E1A1A, #4A3428, #C9A961);
    background-clip: text;
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 1.2rem;
    letter-spacing: 1px;
}

.section-subtitle {
    color: #6B7280;
    font-size: 1.4rem;
    line-height: 1.7;
    font-weight: 300;
    font-family: 'Poppins', sans-serif;
}

/* Stats Section */
.stats-section {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 2.5rem;
    margin-bottom: 6rem;
}

.stat-card {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.98), rgba(250, 249, 246, 0.95));
    backdrop-filter: blur(25px);
    padding: 3rem;
    border-radius: 28px;
    text-align: center;
    box-shadow: 0 20px 50px rgba(46, 26, 26, 0.12), 0 0 0 1px rgba(201, 169, 97, 0.15);
    transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(201, 169, 97, 0.08), transparent);
    transition: left 0.8s;
}

.stat-card:hover::before {
    left: 100%;
}

.stat-card::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #C9A961, #D4AF37);
    transform: scaleX(0);
    transition: transform 0.5s ease;
}

.stat-card:hover::after {
    transform: scaleX(1);
}

.stat-card:hover {
    transform: translateY(-12px) scale(1.02);
    box-shadow: 0 30px 70px rgba(46, 26, 26, 0.2), 0 0 0 2px rgba(201, 169, 97, 0.3);
}

.stat-icon {
    width: 110px;
    height: 110px;
    border-radius: 50%;
    object-fit: cover;
    margin: 0 auto 1.8rem;
    border: 4px solid #C9A961;
    box-shadow: 0 12px 35px rgba(201, 169, 97, 0.3), inset 0 0 15px rgba(201, 169, 97, 0.1);
    transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
}

.stat-card:hover .stat-icon {
    transform: scale(1.15) rotate(8deg);
    box-shadow: 0 15px 45px rgba(201, 169, 97, 0.4);
    border-color: #D4AF37;
}

.stat-number {
    font-size: 3.5rem;
    font-weight: 700;
    background: linear-gradient(135deg, #2E1A1A, #C9A961);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 0.5rem;
    transition: all 0.3s ease;
}

.stat-card:hover .stat-number {
    transform: scale(1.1);
}

.stat-label {
    color: #4A3428;
    font-weight: 600;
    font-size: 1.15rem;
    font-family: 'Poppins', sans-serif;
}

/* Services Grid */
.services-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 2.5rem;
    margin-bottom: 6rem;
}

.service-card {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.98), rgba(250, 249, 246, 0.95));
    backdrop-filter: blur(25px);
    border-radius: 28px;
    overflow: hidden;
    box-shadow: 0 25px 60px rgba(46, 26, 26, 0.15), 0 0 0 1px rgba(201, 169, 97, 0.15);
    transition: all 0.6s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    display: flex;
    flex-direction: column;
}

.service-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(201, 169, 97, 0.08), transparent);
    transition: left 1s;
    z-index: 1;
}

.service-card:hover::before {
    left: 100%;
}

.service-card::after {
    content: '';
    position: absolute;
    inset: 0;
    border-radius: 28px;
    padding: 2px;
    background: linear-gradient(135deg, #C9A961, #D4AF37);
    -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
    -webkit-mask-composite: xor;
    mask-composite: exclude;
    opacity: 0;
    transition: opacity 0.6s ease;
}

.service-card:hover::after {
    opacity: 1;
}

.service-card:hover {
    transform: translateY(-18px) scale(1.03);
    box-shadow: 0 35px 80px rgba(46, 26, 26, 0.25), 0 0 0 2px rgba(201, 169, 97, 0.3);
}

.service-image {
    width: 100%;
    height: 240px;
    object-fit: cover;
    transition: all 0.6s ease;
    position: relative;
}

.service-card:hover .service-image {
    transform: scale(1.15);
    filter: brightness(1.1);
}

.service-content {
    padding: 2.8rem;
    flex-grow: 1;
    display: flex;
    flex-direction: column;
    position: relative;
    z-index: 2;
}

.service-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1.8rem;
}

.service-name {
    font-size: 1.75rem;
    font-weight: 700;
    color: #2E1A1A;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.service-price {
    font-size: 2rem;
    font-weight: 800;
    background: linear-gradient(135deg, #C9A961, #D4AF37);
    color: #2E1A1A;
    padding: 0.7rem 1.4rem;
    border-radius: 25px;
    box-shadow: 0 6px 20px rgba(201, 169, 97, 0.35);
    border: 2px solid rgba(255, 255, 255, 0.5);
}

.service-description {
    color: #4A3428;
    margin-bottom: 2rem;
    line-height: 1.8;
    font-size: 1.05rem;
    flex-grow: 1;
    font-family: 'Poppins', sans-serif;
}

.service-features {
    display: flex;
    flex-wrap: wrap;
    gap: 0.9rem;
    margin-bottom: 2.2rem;
}

.feature-tag {
    background: linear-gradient(135deg, rgba(201, 169, 97, 0.12), rgba(212, 175, 55, 0.08));
    color: #2E1A1A;
    padding: 0.6rem 1.2rem;
    border-radius: 25px;
    font-size: 0.95rem;
    font-weight: 600;
    border: 1.5px solid rgba(201, 169, 97, 0.25);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    font-family: 'Poppins', sans-serif;
}

.feature-tag:hover {
    background: linear-gradient(135deg, #C9A961, #D4AF37);
    color: #FAF9F6;
    transform: translateY(-3px);
    box-shadow: 0 6px 18px rgba(201, 169, 97, 0.3);
}

.service-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.8rem 0;
    border-top: 2px dashed rgba(201, 169, 97, 0.25);
    border-bottom: 2px dashed rgba(201, 169, 97, 0.25);
    margin-bottom: 2.2rem;
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    font-size: 1.05rem;
    color: #2E1A1A;
    font-weight: 600;
    font-family: 'Poppins', sans-serif;
}

.book-btn {
    width: 100%;
    background: linear-gradient(135deg, #C9A961, #D4AF37, #C9A961);
    background-size: 200% 200%;
    color: #FAF9F6;
    padding: 1.4rem;
    border: none;
    border-radius: 20px;
    font-size: 1.2rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 10px 30px rgba(201, 169, 97, 0.35);
    position: relative;
    overflow: hidden;
    text-decoration: none;
    text-align: center;
    font-family: 'Poppins', sans-serif;
    animation: shimmer 3s ease-in-out infinite;
}

.book-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.25), transparent);
    transition: left 0.6s;
}

.book-btn:hover::before {
    left: 100%;
}

.book-btn:hover {
    background: linear-gradient(135deg, #D4AF37, #C9A961);
    box-shadow: 0 15px 45px rgba(201, 169, 97, 0.5);
    transform: translateY(-4px);
}

/* Gallery Section */
.gallery-section {
    margin-bottom: 6rem;
}

.gallery-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 2.5rem;
    margin-top: 3.5rem;
}

.gallery-item {
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 20px 50px rgba(46, 26, 26, 0.15), 0 0 0 1px rgba(201, 169, 97, 0.15);
    transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    height: 320px;
}

.gallery-item:hover {
    transform: translateY(-12px);
    box-shadow: 0 30px 70px rgba(46, 26, 26, 0.25), 0 0 0 2px rgba(201, 169, 97, 0.3);
}

.gallery-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: all 0.6s ease;
}

.gallery-item:hover .gallery-image {
    transform: scale(1.2);
    filter: brightness(1.1);
}

.gallery-overlay {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background: linear-gradient(transparent, rgba(46, 26, 26, 0.95));
    color: #FAF9F6;
    padding: 2.5rem 1.8rem 1.8rem;
    transform: translateY(100%);
    transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
}

.gallery-item:hover .gallery-overlay {
    transform: translateY(0);
}

.gallery-title {
    font-weight: 700;
    font-size: 1.3rem;
    margin-bottom: 0.6rem;
    color: #D4AF37;
}

.gallery-description {
    font-size: 1rem;
    opacity: 0.95;
    line-height: 1.5;
    font-family: 'Poppins', sans-serif;
}

/* Testimonial Section */
.testimonial-section {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.98), rgba(250, 249, 246, 0.95));
    backdrop-filter: blur(25px);
    padding: 5rem 3.5rem;
    border-radius: 35px;
    margin-bottom: 6rem;
    box-shadow: 0 30px 80px rgba(46, 26, 26, 0.15), 0 0 0 1px rgba(201, 169, 97, 0.15);
    position: relative;
    overflow: hidden;
}

.testimonial-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 5px;
    background: linear-gradient(90deg, #C9A961, #D4AF37, #C9A961);
    background-size: 200% 100%;
    animation: shimmer 3s ease-in-out infinite;
}

.testimonial-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(360px, 1fr));
    gap: 3rem;
    margin-top: 3.5rem;
}

.testimonial-card {
    background: white;
    padding: 3rem;
    border-radius: 24px;
    box-shadow: 0 12px 35px rgba(46, 26, 26, 0.12), 0 0 0 1px rgba(201, 169, 97, 0.1);
    text-align: center;
    transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
}

.testimonial-card::before {
    content: '"';
    position: absolute;
    top: 20px;
    left: 30px;
    font-size: 6rem;
    color: rgba(201, 169, 97, 0.15);
    font-family: Georgia, serif;
    line-height: 1;
}

.testimonial-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 25px 60px rgba(46, 26, 26, 0.2), 0 0 0 2px rgba(201, 169, 97, 0.2);
}

.testimonial-avatar {
    width: 110px;
    height: 110px;
    border-radius: 50%;
    object-fit: cover;
    margin: 0 auto 2rem;
    border: 4px solid #C9A961;
    box-shadow: 0 12px 35px rgba(201, 169, 97, 0.3);
    transition: all 0.4s ease;
}

.testimonial-card:hover .testimonial-avatar {
    transform: scale(1.1);
    border-color: #D4AF37;
}

.testimonial-text {
    color: #4A3428;
    font-style: italic;
    margin-bottom: 2rem;
    line-height: 1.8;
    font-size: 1.1rem;
    position: relative;
    z-index: 1;
}

.testimonial-author {
    font-weight: 700;
    color: #2E1A1A;
    font-size: 1.2rem;
}

.testimonial-role {
    color: #6B7280;
    font-size: 0.95rem;
    margin-top: 0.4rem;
    font-family: 'Poppins', sans-serif;
}

/* CTA Section */
.cta-section {
    background: linear-gradient(135deg, #2E1A1A, #4A3428, #C9A961);
    padding: 5rem 4rem;
    border-radius: 35px;
    text-align: center;
    color: #FAF9F6;
    margin-bottom: 4rem;
    position: relative;
    overflow: hidden;
    box-shadow: 0 30px 80px rgba(46, 26, 26, 0.3), inset 0 0 100px rgba(201, 169, 97, 0.1);
}

.cta-section::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(201, 169, 97, 0.15) 0%, transparent 70%);
    animation: ctaGlow 8s ease-in-out infinite;
}

@keyframes ctaGlow {
    0%, 100% { transform: rotate(0deg); }
    50% { transform: rotate(180deg); }
}

.cta-section::after {
    content: '';
    position: absolute;
    inset: 0;
    background: url('data:image/svg+xml,<svg width="100" height="100" xmlns="http://www.w3.org/2000/svg"><circle cx="50" cy="50" r="1" fill="rgba(201,169,97,0.3)"/></svg>');
    opacity: 0.2;
}

.cta-title {
    font-size: 3rem;
    font-weight: 700;
    margin-bottom: 1.5rem;
    position: relative;
    z-index: 1;
    text-shadow: 2px 2px 10px rgba(0,0,0,0.3);
    letter-spacing: 1px;
}

.cta-subtitle {
    font-size: 1.4rem;
    opacity: 0.95;
    margin-bottom: 2.5rem;
    position: relative;
    z-index: 1;
    font-weight: 300;
    font-family: 'Poppins', sans-serif;
}

.cta-button {
    background: linear-gradient(135deg, #FAF9F6, #FFFFFF);
    color: #2E1A1A;
    padding: 1.4rem 3rem;
    border: none;
    border-radius: 50px;
    font-size: 1.3rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    z-index: 1;
    text-decoration: none;
    display: inline-block;
    box-shadow: 0 15px 40px rgba(0,0,0,0.3);
    font-family: 'Poppins', sans-serif;
}

.cta-button:hover {
    background: linear-gradient(135deg, #FFFFFF, #FAF9F6);
    transform: translateY(-5px) scale(1.05);
    box-shadow: 0 20px 50px rgba(0,0,0,0.4), 0 0 0 8px rgba(201, 169, 97, 0.3);
}

/* Message boxes */
.message-box {
    padding: 1.8rem;
    border-radius: 20px;
    margin-bottom: 2.5rem;
    font-weight: 600;
    text-align: center;
    font-size: 1.15rem;
    box-shadow: 0 10px 30px rgba(0,0,0,0.12);
    backdrop-filter: blur(15px);
    font-family: 'Poppins', sans-serif;
}

.message-error {
    background: linear-gradient(135deg, #FEE2E2, #FECACA);
    color: #DC2626;
    border: 2px solid #F87171;
}

.empty-state {
    text-align: center;
    padding: 6rem 4rem;
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.98), rgba(250, 249, 246, 0.95));
    backdrop-filter: blur(25px);
    border-radius: 28px;
    box-shadow: 0 20px 50px rgba(46, 26, 26, 0.12), 0 0 0 1px rgba(201, 169, 97, 0.15);
    grid-column: 1 / -1;
}

.empty-icon {
    font-size: 6rem;
    background: linear-gradient(135deg, #C9A961, #D4AF37);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 2.5rem;
    animation: float 4s ease-in-out infinite;
}

.empty-title {
    font-size: 2.3rem;
    color: #2E1A1A;
    margin-bottom: 1.2rem;
    font-weight: 700;
}

.empty-description {
    color: #4A3428;
    font-size: 1.2rem;
    line-height: 1.7;
    font-family: 'Poppins', sans-serif;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .services-grid {
        grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
        gap: 2rem;
    }
    
    .hero-title {
        font-size: 3.5rem;
    }
}

@media (max-width: 768px) {
    .header-container {
        flex-direction: column;
        gap: 1.5rem;
        padding: 1rem;
    }

    .nav-links {
        gap: 0.8rem;
        flex-wrap: wrap;
        justify-content: center;
    }

    .nav-link {
        padding: 0.7rem 1.2rem;
        font-size: 0.95rem;
    }

    .hero-title {
        font-size: 2.8rem;
        letter-spacing: 1px;
    }

    .hero-subtitle {
        font-size: 1.2rem;
    }

    .hero-cta {
        font-size: 1.1rem;
        padding: 1.2rem 2.5rem;
    }

    .main-container {
        padding: 0 1rem 3rem;
    }

    .services-grid {
        grid-template-columns: 1fr;
        gap: 2rem;
    }

    .stats-section {
        grid-template-columns: repeat(2, 1fr);
        gap: 1.5rem;
    }

    .gallery-grid {
        grid-template-columns: 1fr;
        gap: 2rem;
    }

    .testimonial-grid {
        grid-template-columns: 1fr;
        gap: 2rem;
    }

    .floating-pet {
        width: 60px;
        height: 60px;
    }

    .section-title {
        font-size: 2.5rem;
    }

    .cta-title {
        font-size: 2.2rem;
    }

    .cta-subtitle {
        font-size: 1.15rem;
    }

    .cta-section {
        padding: 3.5rem 2rem;
    }

    .testimonial-section {
        padding: 3.5rem 2rem;
    }
    
    .stat-icon {
        width: 90px;
        height: 90px;
    }
    
    .stat-number {
        font-size: 2.8rem;
    }
}

@media (max-width: 480px) {
    .hero-title {
        font-size: 2.2rem;
    }
    
    .section-title {
        font-size: 2rem;
    }
    
    .logo {
        font-size: 1.5rem;
    }
    
    .stats-section {
        grid-template-columns: 1fr;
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
        <div class="floating-element">🏥</div>
    </div>

    <header class="header">
    <div class="header-container">
        <a href="dashboard.php" class="logo">🐾 FurEverFriends</a>
        
        <nav class="nav-links">
            <a href="dashboard.php" class="nav-link">Homepage</a>

            <div class="dropdown">
                <a href="services.php" class="nav-link dropbtn">Services ▼</a>
                <div class="dropdown-content">
                    <a href="services.php">All Services</a>
                    <a href="my_appointments.php">My Appointments</a>
                </div>
            </div>

            <div class="dropdown">
                <a href="store.php" class="nav-link dropbtn">Store ▼</a>
                <div class="dropdown-content">
                    <a href="store.php">Products</a>
                    <a href="my_orders.php">My Orders</a>
                </div>
            </div>

            <div class="dropdown">
                <button class="nav-link dropbtn profile-btn">
                    <?php if (!empty($user_profile_img)): ?>
                        <span class="avatar image-avatar">
                            <img src="<?php echo htmlspecialchars($user_profile_img); ?>" alt="User Profile">
                        </span>
                    <?php else: ?>
                        <span class="avatar"><?php echo strtoupper(substr($username, 0, 1)); ?></span>
                    <?php endif; ?>
                    <?php echo htmlspecialchars($username); ?> ▼
                </button>
                <div class="dropdown-content">
                    <a href="profile.php">User Profile</a>
                    <a href="pet_profile.php">Pet Profile</a>
                    <a href="my_pets.php">My Pets</a>
                    <a href="add_pet.php">Add a Pet</a>
                    <a href="my_appointments.php">My Appointments</a>
                    <a href="my_orders.php">My Orders</a>
                </div>
            </div>
        </nav>

        <div class="header-actions">
            <a href="logout.php" class="logout-btn" onclick="return confirm('Are you sure you want to logout?')">
                <span>🚪</span> Logout
            </a>
        </div>
    </div>
</header>

        <button class="user-dropdown"><?php echo htmlspecialchars($username); ?> ▼</button>
    </nav>

    <section class="hero-section">
        <div class="floating-pets">
            <img src="https://images.unsplash.com/photo-1552053831-71594a27632d?w=100&h=100&fit=crop&crop=face" class="floating-pet" alt="Pet 1">
            <img src="https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?w=100&h=100&fit=crop&crop=face" class="floating-pet" alt="Pet 2">
            <img src="https://images.unsplash.com/photo-1583337130417-3346a1be7dee?w=100&h=100&fit=crop&crop=face" class="floating-pet" alt="Pet 3">
            <img src="https://images.unsplash.com/photo-1574144611937-0df059b5ef3e?w=100&h=100&fit=crop&crop=face" class="floating-pet" alt="Pet 4">
            <img src="https://images.unsplash.com/photo-1513360371669-4adf3dd7dff8?w=100&h=100&fit=crop&crop=face" class="floating-pet" alt="Pet 5">
            <img src="https://images.unsplash.com/photo-1548199973-03cce0bbc87b?w=100&h=100&fit=crop&crop=face" class="floating-pet" alt="Pet 6">
        </div>
        <div class="hero-content">
            <h1 class="hero-title">Premium Pet Care Services</h1>
            <p class="hero-subtitle">Give your furry friends the love, care, and attention they deserve with our comprehensive range of professional pet services</p>
            <a href="#services" class="hero-cta" onclick="scrollToServices()">Explore Our Services 🐾</a>
        </div>
    </section>

    <main class="main-container">
        <?php if (!empty($error)): ?>
            <div class="message-box message-error">
                ❌ <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <div class="stats-section">
            <div class="stat-card">
                <img src="https://images.unsplash.com/photo-1601758228041-f3b2795255f1?w=150&h=150&fit=crop&crop=face" class="stat-icon" alt="Happy Pets">
                <div class="stat-number">2,500+</div>
                <div class="stat-label">Happy Pets Served</div>
            </div>
            <div class="stat-card">
                <img src="https://images.unsplash.com/photo-1559190394-df5a28aab5c5?w=150&h=150&fit=crop" class="stat-icon" alt="Expert Staff">
                <div class="stat-number">35+</div>
                <div class="stat-label">Expert Care Professionals</div>
            </div>
            <div class="stat-card">
                <img src="https://images.unsplash.com/photo-1576013551627-0cc20b96c2a7?w=150&h=150&fit=crop" class="stat-icon" alt="Years Experience">
                <div class="stat-number">15</div>
                <div class="stat-label">Years of Excellence</div>
            </div>
            <div class="stat-card">
                <img src="https://images.unsplash.com/photo-1517849845537-4d257902454a?w=150&h=150&fit=crop&crop=face" class="stat-icon" alt="5 Star Rating">
                <div class="stat-number">4.9★</div>
                <div class="stat-label">Customer Rating</div>
            </div>
        </div>

        <div class="section-header" id="services">
            <h2 class="section-title">Our Premium Services</h2>
            <p class="section-subtitle">Professional care tailored to your pet's unique needs and personality</p>
        </div>

        <div class="services-grid">
            <?php if (empty($services_data)): ?>
                <div class="empty-state">
                    <div class="empty-icon">🛁</div>
                    <h2 class="empty-title">No Services Available</h2>
                    <p class="empty-description">It looks like the service catalog is empty. Please check the database to ensure services have been inserted.</p>
                </div>
            <?php else: ?>
                <?php foreach ($services_data as $service): ?>
                    <div class="service-card" data-service-id="<?php echo $service['service_id']; ?>">
                        <img src="<?php echo get_service_image($service['name']); ?>" class="service-image" alt="<?php echo htmlspecialchars($service['name']); ?>">
                        <div class="service-content">
                            <div class="service-header">
                                <h3 class="service-name">
                                    <?php echo get_service_icon($service['name']); ?> 
                                    <?php echo htmlspecialchars($service['name']); ?>
                                </h3>
                                <div class="service-price">
                                    $<?php echo number_format($service['price'], 2); ?>
                                </div>
                            </div>
                            
                            <p class="service-description">
                                <?php echo htmlspecialchars($service['description']); ?>
                            </p>
                            
                            <div class="service-meta">
                                <div class="meta-item">
                                    ⏱️ <strong>Duration:</strong> <?php echo format_duration($service['duration_minutes']); ?>
                                </div>
                            </div>
                            
                            <a href="schedule.php?service_id=<?php echo $service['service_id']; ?>" class="book-btn">
                                Book Now →
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="gallery-section">
            <div class="section-header">
                <h2 class="section-title">Our Happy Customers</h2>
                <p class="section-subtitle">See the joy and transformation we bring to pets and their families</p>
            </div>
            
            <div class="gallery-grid">
                <div class="gallery-item">
                    <img src="https://images.unsplash.com/photo-1552053831-71594a27632d?w=400&h=300&fit=crop" class="gallery-image" alt="Happy Golden Retriever">
                    <div class="gallery-overlay">
                        <div class="gallery-title">Bruno's Spa Day</div>
                        <div class="gallery-description">Fresh from our premium grooming service looking absolutely magnificent</div>
                    </div>
                </div>
                <div class="gallery-item">
                    <img src="https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?w=400&h=300&fit=crop" class="gallery-image" alt="Cute Orange Cat">
                    <div class="gallery-overlay">
                        <div class="gallery-title">Kitty's Makeover</div>
                        <div class="gallery-description">Gentle grooming session with our feline behavior specialists</div>
                    </div>
                </div>
                <div class="gallery-item">
                    <img src="https://images.unsplash.com/photo-1583337130417-3346a1be7dee?w=400&h=300&fit=crop" class="gallery-image" alt="Siberian Husky">
                    <div class="gallery-overlay">
                        <div class="gallery-title">Max's Training Success</div>
                        <div class="gallery-description">From energetic puppy to well-mannered companion</div>
                    </div>
                </div>
                <div class="gallery-item">
                    <img src="https://images.unsplash.com/photo-1574144611937-0df059b5ef3e?w=400&h=300&fit=crop" class="gallery-image" alt="British Shorthair Cat">
                    <div class="gallery-overlay">
                        <div class="gallery-title">Luna's Spa Experience</div>
                        <div class="gallery-description">Luxury aromatherapy and relaxation treatment session</div>
                    </div>
                </div>
                <div class="gallery-item">
                    <img src="https://images.unsplash.com/photo-1601758228041-f3b2795255f1?w=400&h=300&fit=crop" class="gallery-image" alt="Beagle Playing">
                    <div class="gallery-overlay">
                        <div class="gallery-title">Charlie's Dental Care</div>
                        <div class="gallery-description">Professional dental cleaning for optimal oral health</div>
                    </div>
                </div>
                <div class="gallery-item">
                    <img src="https://images.unsplash.com/photo-1517849845537-4d257902454a?w=400&h=300&fit=crop" class="gallery-image" alt="Happy Dog">
                    <div class="gallery-overlay">
                        <div class="gallery-title">Buddy's Training Graduation</div>
                        <div class="gallery-description">Successful completion of our comprehensive training program</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="testimonial-section">
            <div class="section-header">
                <h2 class="section-title">What Pet Parents Say</h2>
                <p class="section-subtitle">Real experiences from our satisfied customers and their beloved pets</p>
            </div>
            
            <div class="testimonial-grid">
                <div class="testimonial-card">
                    <img src="https://images.unsplash.com/photo-1494790108755-2616b612b786?w=150&h=150&fit=crop&crop=face" class="testimonial-avatar" alt="Sarah Johnson">
                    <p class="testimonial-text">
                        "FurEverFriends transformed my anxious rescue dog into a confident, well-groomed companion. Their patience and expertise are unmatched!"
                    </p>
                    <div class="testimonial-author">Sarah Johnson</div>
                    <div class="testimonial-role">Dog Parent</div>
                </div>
                <div class="testimonial-card">
                    <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=150&h=150&fit=crop&crop=face" class="testimonial-avatar" alt="Mike Chen">
                    <p class="testimonial-text">
                        "The spa treatment for my Persian cat was incredible. She came home relaxed and her coat has never looked better. Highly recommend!"
                    </p>
                    <div class="testimonial-author">Mike Chen</div>
                    <div class="testimonial-role">Cat Parent</div>
                </div>
                <div class="testimonial-card">
                    <img src="https://images.unsplash.com/photo-1438761681033-6461ffad8d80?w=150&h=150&fit=crop&crop=face" class="testimonial-avatar" alt="Emma Davis">
                    <p class="testimonial-text">
                        "Professional, caring, and knowledgeable staff. My pets love coming here and I have complete peace of mind when they're in your care."
                    </p>
                    <div class="testimonial-author">Emma Davis</div>
                    <div class="testimonial-role">Multi-Pet Parent</div>
                </div>
            </div>
        </div>

        <div class="cta-section">
            <h2 class="cta-title">Ready to Pamper Your Pet?</h2>
            <p class="cta-subtitle">Book your pet's next spa day, grooming session, or training appointment today</p>
            <a href="my_appointments.php" class="cta-button">Book Service Now</a>
        </div>
    </main>

    <script>
        // Smooth scrolling to services section
        function scrollToServices() {
            document.getElementById('services').scrollIntoView({ 
                behavior: 'smooth',
                block: 'start'
            });
        }

        // Book service functionality (Removed simulation, links directly to schedule.php)
        function bookService(serviceId) {
            window.location.href = `schedule.php?service_id=${serviceId}`;
        }

        // Notification system (kept from original)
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
                backdrop-filter: blur(10px);
                ${type === 'success' ? 
                    'background: linear-gradient(135deg, #10B981, #059669);' : 
                    'background: linear-gradient(135deg, #EF4444, #DC2626);'
                }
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
            }, 4000);
        }

        // Scroll animations (kept from original)
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        // Animate elements on scroll
        window.addEventListener('load', function() {
            const animatedElements = document.querySelectorAll('.service-card, .stat-card, .gallery-item, .testimonial-card');
            animatedElements.forEach((el, index) => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(30px)';
                el.style.transition = 'all 0.6s ease';
                el.style.transitionDelay = `${index * 0.1}s`;
                observer.observe(el);
            });
        });

        // Service card hover effects (kept from original)
        document.querySelectorAll('.service-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-15px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });

        // Add ripple effect to buttons (kept from original)
        document.querySelectorAll('.book-btn, .hero-cta, .cta-button').forEach(button => {
            button.addEventListener('click', function(e) {
                const rect = this.getBoundingClientRect();
                const ripple = document.createElement('span');
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple.style.cssText = `
                    position: absolute;
                    width: ${size}px;
                    height: ${size}px;
                    left: ${x}px;
                    top: ${y}px;
                    background: rgba(255, 255, 255, 0.3);
                    border-radius: 50%;
                    transform: scale(0);
                    animation: ripple 0.6s ease-out;
                    pointer-events: none;
                `;
                
                this.style.position = 'relative';
                this.appendChild(ripple);
                setTimeout(() => ripple.remove(), 600);
            });
        });

        // Add CSS for animations (kept from original)
        const style = document.createElement('style');
        style.textContent = `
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
            
            @keyframes ripple {
                to {
                    transform: scale(2);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);

        // Stats counter animation (kept from original)
        function animateCounters() {
            const counters = document.querySelectorAll('.stat-number');
            counters.forEach(counter => {
                const targetText = counter.textContent.replace('+', '').replace('★', '').replace(',', '');
                const target = parseFloat(targetText);
                const isRating = counter.textContent.includes('★');
                
                if (target > 0) {
                    let current = 0;
                    const increment = target / 50;
                    const timer = setInterval(() => {
                        current += increment;
                        if (current >= target) {
                            if (isRating) {
                                counter.textContent = target.toFixed(1) + '★';
                            } else {
                                counter.textContent = Math.floor(target) + '+';
                            }
                            clearInterval(timer);
                        } else {
                            if (isRating) {
                                counter.textContent = current.toFixed(1) + '★';
                            } else {
                                counter.textContent = Math.floor(current);
                            }
                        }
                    }, 30);
                }
            });
        }

        // Trigger counter animation when stats section is visible (kept from original)
        const statsObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    animateCounters();
                    statsObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });

        window.addEventListener('load', () => {
            const statsSection = document.querySelector('.stats-section');
            if (statsSection) {
                statsObserver.observe(statsSection);
            }
        });
    </script>
</body>
</html>