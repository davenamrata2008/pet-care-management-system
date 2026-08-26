<?php
// ====================================================================
// SECTION 1: CONFIGURATION AND INITIAL SETUP (BACKEND LOGIC)
// NOTE: All data is currently MOCKED. Replace this block with
//       database fetching logic for a live application.
// ====================================================================

// Start the session to access user data
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// --- DYNAMIC USER DATA (Using session with fallback) ---
// Set fallback values if the session isn't populated (e.g., direct navigation)
if (!isset($_SESSION['name'])) {
    // These values are for demonstration/safe local testing only.
    $_SESSION['name'] = "Guest"; 
    $_SESSION['user_profile_img'] = ""; // Empty string for avatar fallback
}

// Get dynamic user data from session
$username = $_SESSION['name'];
$user_profile_img = $_SESSION['user_profile_img'] ?? ''; 

// --- MOCK PET DATA (Replace with data fetched from DB) ---
// RETAINED AND CORRECTED PRIMARY PET NAME DEFINITION
$primary_pet_name = "Max"; // Primary pet for personalized widgets 
$primary_pet_img = "https://images.unsplash.com/photo-1587300003388-59208cc962cb?w=400&q=80"; 
$pet_mascot_img = "https://images.unsplash.com/photo-1583511655857-d19b40a7a54e?w=300&q=80"; 
$img_welcome_hero = 'https://images.unsplash.com/photo-1450778869180-41d0601e046e?w=1600&q=80';

// --- MOCK STATS DATA (Replace with DB aggregation counts) ---
$total_pets = 3; 
$upcoming_appointments = 2; 
$next_vaccination_days = 5; 
$store_credit = 127.00;

// --- MOCK HEALTH STATUS (Replace with DB lookup for primary pet) ---
$health_status = [
    'vaccinations_status' => 'Up to Date', // or 'Overdue'
    'medication_time' => 'Tomorrow',      // or 'Tonight'
    'weight_status' => 'Healthy',         // or 'Needs Check'
    'activity_level' => 'Active'          // or 'Low'
];

// --- MOCK IMAGE URLS (Your high-resolution images) ---
$img_my_pets = "https://images.unsplash.com/photo-1543466835-00a7907e9de1?w=600&q=80";
$img_add_pet = "https://images.unsplash.com/photo-1548199973-03cce0bbc87b?w=600&q=80";
$img_my_profile = "https://images.unsplash.com/photo-1560807707-8cc77767d783?w=600&q=80";
$img_appointments = "https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?w=600&q=80";
$img_grooming = "https://images.unsplash.com/photo-1544526226-d4568090ffb8?w=1200&q=80";
$img_veterinary = "https://images.unsplash.com/photo-1628009368231-7bb7cfcb0def?w=1200&q=80";
$img_training = "https://images.unsplash.com/photo-1611003228941-98852ba62227?w=1200&q=80";
$img_hero_product = "https://images.unsplash.com/photo-1615751072497-5f5169febe17?w=1400&q=80";
$img_product_food = "https://images.unsplash.com/photo-1589924691995-400dc9ecc119?w=500&q=80";
$img_product_collar = "https://images.unsplash.com/photo-1623387641168-d9803ddd3f35?w=500&q=80";
$img_product_toy = "https://images.unsplash.com/photo-1591769225440-811ad7d6eab3?w=500&q=80";
$img_product_treats = "https://images.unsplash.com/photo-1618016165634-db7c11b0a9f4?w=500&q=80";
$img_potd = "https://images.unsplash.com/photo-1517849845537-4d257902454a?w=800&q=80";
$img_carousel_luna = "https://images.unsplash.com/photo-1601758228041-f3b2795255f1?w=600&q=80";
$img_carousel_grooming = "https://images.unsplash.com/photo-1552053831-71594a27632d?w=600&q=80";
$img_carousel_review = "https://images.unsplash.com/photo-1537151608828-ea2b11777ee8?w=600&q=80";
$img_carousel_training = "https://images.unsplash.com/photo-1558788353-f76d92427f16?w=600&q=80";


// ====================================================================
// SECTION 2: HELPER FUNCTIONS
// ====================================================================

function format_currency($amount) {
    return '$' . number_format($amount, 2);
}

function get_health_icon($status_key) {
    global $health_status;
    
    switch ($status_key) {
        case 'Vaccinations':
            return ($health_status['vaccinations_status'] === 'Up to Date') ? '✅' : '⚠️';
        case 'Medication':
            return '💊';
        case 'Weight':
            return '⚖️';
        case 'Activity':
            return '🏃';
        default:
            return '❓';
    }
}

// ====================================================================
// END OF PHP LOGIC...
// ====================================================================

// ====================================================================
// END OF PHP LOGIC - BEGINNING OF HTML/CSS/JS (FRONTEND REMAINS UNCHANGED)
// ====================================================================
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>The Gilded Paw - Dashboard</title>

    <style>
/* =========================================================
NEW COLOR PALETTE: Dark/Light Contrast Luxury (Espresso, Cream, and Gold)
---------------------------------------------------------
--gold: #AE8E4E; (Antique Gold - Primary Accent)
--dark-gold: #9A7B3E; (Darker Gold)
--brown: #4D2447; (Deep Plum Brown - DARK Card BG)
--dark-brown: #2E1A1A; (Espresso - Main Text/Element BG)
--black: #1A1A1A; (Pure Black - Shadows/Borders)
--white: #FFFFFF;
--cream: #FAF9F6; (Bone White - Light Text/Accents)
=========================================================
*/
:root {
    --gold: #AE8E4E;
    --dark-gold: #9A7B3E;
    --brown: #4D2447;
    --dark-brown: #2E1A1A;
    --black: #1A1A1A;
    --white: #FFFFFF;
    --cream: #FAF9F6;
    
    /* Mapped Variables from the selected palette */
    --p-main: var(--dark-brown); /* Primary text/element color is Espresso */
    --p-accent: var(--gold); 
    --s-dark: var(--dark-gold); 
    --s-light: var(--cream);
    --s-white: #F5F4F0; /* Soft White/Light Beige for body base */
    --s-border: var(--dark-gold); 
    --s-medium-gray: var(--dark-brown); 
    --s-dark-gray: var(--dark-brown); 
    --s-red: #DC2626;
    --s-orange: #F59E0B;
    --s-blue: #3B82F6; 
    --color-red-light: #FEE2E2;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Georgia', serif;
    /* ADJUSTED LIGHT BACKGROUND: Softer, warmer tones */
    background: linear-gradient(135deg, var(--s-white) 0%, #EFEBE4 100%); /* Using Cream and a Beige/Taupe tone */
    color: var(--p-main); /* Espresso text on light background */
    min-height: 100vh;
}

/* NEW HEADER STYLES */
.header {
    background-color: var(--dark-brown); /* Espresso background */
    color: var(--cream);
    padding: 0;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
    position: sticky;
    top: 0;
    z-index: 1000;
    border-bottom: 3px solid var(--p-accent);
}

.header-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    height: 70px; /* Set a fixed height */
}

/* LOGO STYLES */
.logo {
    font-size: 1.5rem;
    font-weight: bold;
    color: var(--p-accent); /* Gold Logo */
    text-decoration: none;
    padding-right: 20px;
    white-space: nowrap;
}

/* NAVIGATION LINKS STYLES */
.nav-links {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.nav-link {
    color: var(--cream);
    text-decoration: none;
    padding: 10px 15px;
    display: block;
    transition: background-color 0.3s, color 0.3s;
    border-radius: 8px;
    white-space: nowrap;
    font-size: 1rem;
}

.nav-link:hover {
    background-color: var(--p-accent);
    color: var(--dark-brown); /* Gold hover with Espresso text */
}

/* DROPDOWN STYLES */
.dropdown {
    position: relative;
    display: inline-block;
}

.dropdown-content {
    display: none;
    position: absolute;
    background-color: var(--white);
    min-width: 200px;
    box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.5);
    z-index: 2;
    border-radius: 8px;
    overflow: hidden;
    top: 100%;
    left: 0;
    border: 1px solid var(--p-accent);
}

.dropdown-content a {
    color: var(--dark-brown);
    padding: 12px 16px;
    text-decoration: none;
    display: block;
    transition: background-color 0.2s, color 0.2s;
    font-size: 0.95rem;
}

.dropdown-content a:hover {
    background-color: var(--p-accent);
    color: var(--dark-brown);
}

/* Show the dropdown menu on hover/focus */
.dropdown:hover .dropdown-content,
.dropdown:focus-within .dropdown-content {
    display: block;
}

/* Profile Button Specifics */
.dropbtn {
    background: none;
    border: none;
    cursor: pointer;
    font-family: inherit;
    text-align: left;
}

.profile-btn {
    display: flex;
    align-items: center;
    gap: 8px;
    background-color: var(--brown); /* Darker button for prominence */
    padding: 10px 15px;
    border-radius: 8px;
}

.profile-btn:hover {
    background-color: var(--dark-gold); 
}

.avatar {
    width: 30px;
    height: 30px;
    background-color: var(--p-accent);
    color: var(--dark-brown);
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    font-weight: bold;
    font-size: 1.1rem;
    flex-shrink: 0;
}

/* HEADER ACTIONS (Logout) */
.header-actions {
    margin-left: 20px;
}

.logout-btn {
    background-color: var(--s-red); 
    color: var(--white);
    padding: 8px 15px;
    text-decoration: none;
    border-radius: 8px;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: background-color 0.3s;
    font-size: 1rem;
}

.logout-btn:hover {
    background-color: #A01B1B;
}

.logout-btn span {
    font-size: 1.2em;
}

/* Responsive adjustment for header */
@media (max-width: 992px) {
    .header-container {
        flex-wrap: wrap;
        height: auto;
        padding: 10px 20px;
    }

    .logo {
        flex-grow: 1; /* Allows logo to take space */
        margin-bottom: 10px;
    }

    .nav-links {
        width: 100%; /* Nav links span full width */
        justify-content: space-around;
        margin-bottom: 10px;
    }

    .header-actions {
        width: 100%;
        text-align: center;
        margin: 10px 0 0 0;
    }
    .logout-btn {
        width: 100%;
        justify-content: center;
    }
}

/* Welcome Banner (Dark overlay adjusted for light body background) */
.welcome-section {
    position: relative;
    height: 400px;
    /* DARK OVERLAY REMAINS for contrast and elegance */
    background: linear-gradient(rgba(26, 26, 26, 0.5), rgba(26, 26, 26, 0.7)),
                url('https://placehold.co/1400x400/2E1A1A/AE8E4E?text=The+Elite+Pet+Experience') center/cover;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    text-align: center;
    padding: 2rem;
    border-bottom: 3px solid var(--p-accent);
}

.welcome-text {
    font-size: 3rem;
    margin-bottom: 1rem;
    color: var(--p-accent); /* Gold title */
    text-shadow: 0 0 10px rgba(0, 0, 0, 0.9);
}

.welcome-subtext {
    font-size: 1.3rem;
    color: var(--cream);
}

.pet-mascot {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    border: 5px solid var(--p-accent);
    margin-top: 1.5rem;
    cursor: pointer;
    transition: transform 0.3s, box-shadow 0.3s;
    object-fit: cover;
    box-shadow: 0 8px 30px rgba(174, 142, 78, 0.5); 
}

.pet-mascot:hover {
    transform: scale(1.1) rotate(5deg);
    box-shadow: 0 12px 40px rgba(174, 142, 78, 0.8);
}

/* Quick Stats */
.quick-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 2rem;
    padding: 3rem 2rem;
    max-width: 1400px;
    margin: 0 auto;
}

.stat-item {
    background: var(--dark-brown); /* Dark Espresso BG */
    padding: 2rem;
    border-radius: 15px;
    text-align: center;
    border: 2px solid var(--p-accent);
    transition: transform 0.3s, box-shadow 0.3s;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3); /* Darker shadow for depth on light BG */
}

.stat-item:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(174, 142, 78, 0.4);
}

.stat-icon {
    font-size: 3rem;
    margin-bottom: 1rem;
    color: var(--p-accent);
}

.stat-number {
    font-size: 2.5rem;
    color: var(--p-accent);
    font-weight: bold;
    margin-bottom: 0.5rem;
}

.stat-label {
    font-size: 1.1rem;
    color: var(--cream);
}

/* Main Content */
.container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 2rem;
}

/* Primary Action Grid */
.action-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 2rem;
    margin-bottom: 3rem;
}

.action-card {
    position: relative;
    height: 350px;
    border-radius: 20px;
    overflow: hidden;
    cursor: pointer;
    transition: transform 0.3s;
    border: 3px solid var(--p-accent);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
    text-decoration: none;
    display: block;
}

.action-card:hover {
    transform: scale(1.05);
}

.action-card-bg {
    position: absolute;
    width: 100%;
    height: 100%;
    object-fit: cover;
    filter: brightness(0.5);
}

.action-card-content {
    position: absolute;
    bottom: 0;
    width: 100%;
    padding: 2rem;
    background: linear-gradient(transparent, rgba(26, 26, 26, 0.95));
}

.action-card-title {
    font-size: 2rem;
    color: var(--p-accent);
    margin-bottom: 0.5rem;
}

.action-card-desc {
    font-size: 1.1rem;
    color: var(--white);
}

/* Services Section */
.services-section {
    margin-bottom: 3rem;
}

.section-title {
    font-size: 2.5rem;
    color: var(--p-main); /* Espresso Title */
    text-align: center;
    margin-bottom: 2rem;
    text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
}

.service-banner {
    position: relative;
    height: 300px;
    border-radius: 20px;
    overflow: hidden;
    margin-bottom: 2rem;
    border: 3px solid var(--p-accent);
    cursor: pointer;
    transition: transform 0.3s;
    text-decoration: none;
    display: block;
}

.service-banner:hover {
    transform: translateY(-10px);
}

.service-banner-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    filter: brightness(0.4);
}

.service-banner-content {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    text-align: center;
    padding: 2rem;
}

.service-title {
    font-size: 2.5rem;
    color: var(--p-accent);
    margin-bottom: 1rem;
}

.service-desc {
    font-size: 1.3rem;
    color: var(--cream);
    margin-bottom: 1.5rem;
}

.btn-gold {
    background: var(--p-accent);
    color: var(--black);
    padding: 1rem 3rem;
    border: none;
    border-radius: 50px;
    font-size: 1.2rem;
    font-weight: bold;
    cursor: pointer;
    transition: all 0.3s;
    text-decoration: none;
    display: inline-block;
}

.btn-gold:hover {
    background: var(--s-dark);
    transform: scale(1.05);
    box-shadow: 0 8px 25px rgba(174, 142, 78, 0.6);
}

/* Pet Health Widget */
.health-widget {
    background: var(--brown); /* Deep Plum Brown BG */
    border-radius: 20px;
    padding: 2rem;
    border: 3px solid var(--p-accent);
    margin-bottom: 3rem;
    display: grid;
    grid-template-columns: 200px 1fr;
    gap: 2rem;
    align-items: center;
}

.health-pet-photo {
    width: 200px;
    height: 200px;
    border-radius: 50%;
    border: 5px solid var(--p-accent);
    object-fit: cover;
    position: relative;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.5);
}

.health-info {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
}

.health-card {
    background: var(--dark-brown); /* Espresso Card BG */
    padding: 1.5rem;
    border-radius: 15px;
    border: 2px solid var(--p-accent);
    text-align: center;
}

.health-icon {
    font-size: 2.5rem;
    margin-bottom: 0.5rem;
    color: var(--p-accent);
}

.health-status {
    font-size: 1.2rem;
    color: var(--p-accent);
    font-weight: bold;
}

/* Store Section */
.store-section {
    margin-bottom: 3rem;
}

.product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 2rem;
}

.product-card {
    background: var(--white); /* White product card BG */
    border-radius: 20px;
    overflow: hidden;
    border: 3px solid var(--p-accent);
    transition: transform 0.3s;
    cursor: pointer;
}

.product-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 15px 40px rgba(174, 142, 78, 0.5);
}

.product-img {
    width: 100%;
    height: 250px;
    object-fit: cover;
    filter: brightness(0.9);
}

.product-info {
    padding: 1.5rem;
    background: var(--dark-brown); /* Espresso bottom info */
}

.product-name {
    font-size: 1.3rem;
    color: var(--cream);
    margin-bottom: 0.5rem;
}

.product-price {
    font-size: 1.8rem;
    color: var(--p-accent);
    font-weight: bold;
}

/* Community Carousel */
.community-section {
    margin-bottom: 3rem;
}

.carousel {
    display: flex;
    gap: 2rem;
    overflow-x: auto;
    padding: 2rem 0;
    scroll-snap-type: x mandatory;
}

.carousel::-webkit-scrollbar {
    height: 10px;
}

.carousel::-webkit-scrollbar-track {
    background: var(--dark-brown);
    border-radius: 10px;
}

.carousel::-webkit-scrollbar-thumb {
    background: var(--p-accent);
    border-radius: 10px;
}

.carousel-card {
    min-width: 400px;
    height: 500px;
    border-radius: 20px;
    overflow: hidden;
    border: 3px solid var(--p-accent);
    scroll-snap-align: start;
    position: relative;
}

.carousel-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.carousel-overlay {
    position: absolute;
    bottom: 0;
    width: 100%;
    padding: 2rem;
    background: linear-gradient(transparent, rgba(26, 26, 26, 0.95));
}

.carousel-title {
    font-size: 1.5rem;
    color: var(--p-accent);
    margin-bottom: 0.5rem;
}

.carousel-text {
    font-size: 1.1rem;
    color: var(--white);
}

/* Pet of the Day */
.potd-section {
    background: var(--black);
    border-radius: 20px;
    padding: 3rem;
    border: 5px solid var(--p-accent);
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 3rem;
    align-items: center;
    margin-bottom: 3rem;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
}

.potd-frame {
    border: 10px solid var(--p-accent);
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 10px 40px rgba(174, 142, 78, 0.5);
}

.potd-img {
    width: 100%;
    height: 500px;
    object-fit: cover;
}

.potd-content h2 {
    font-size: 2.5rem;
    color: var(--p-accent);
    margin-bottom: 1rem;
}

.potd-content h3 {
    font-size: 2rem;
    color: var(--white);
    margin-bottom: 1rem;
}

.potd-content p {
    font-size: 1.3rem;
    line-height: 1.8;
    color: var(--cream);
    font-style: italic;
}

/* Hero Product Spotlight */
.hero-product {
    position: relative;
    height: 500px;
    border-radius: 20px;
    overflow: hidden;
    margin-bottom: 3rem;
    border: 5px solid var(--p-accent);
    text-decoration: none;
    display: block;
}

.hero-product-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    filter: brightness(0.7);
}

.hero-product-content {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    text-align: center;
}

.hero-product-badge {
    background: var(--p-accent);
    color: var(--black);
    font-size: 1.5rem;
    font-weight: bold;
    padding: 1rem 2rem;
    border-radius: 50px;
    margin-bottom: 2rem;
    display: inline-block;
}

.hero-product-title {
    font-size: 3rem;
    color: var(--white);
    margin-bottom: 1rem;
}

.hero-product-btn {
    background: var(--p-accent);
    color: var(--black);
    padding: 1.5rem 4rem;
    border: none;
    border-radius: 50px;
    font-size: 1.5rem;
    font-weight: bold;
    cursor: pointer;
    transition: all 0.3s;
    text-decoration: none;
    display: inline-block;
}

.hero-product-btn:hover {
    transform: scale(1.05);
    box-shadow: 0 10px 40px rgba(174, 142, 78, 0.8);
}

/* Responsive */
@media (max-width: 768px) {
    .action-grid, .product-grid {
        grid-template-columns: 1fr;
    }

    .health-widget, .potd-section {
        grid-template-columns: 1fr;
    }
    .health-pet-photo {
        margin: 0 auto;
    }

    .carousel-card {
        min-width: 300px;
    }

    .welcome-text {
        font-size: 2rem;
    }
}

</style>
</head>
<body>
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

    <section class="welcome-section">
        <h1 class="welcome-text">Welcome Back, <?php echo htmlspecialchars($username); ?>!</h1>
        <p class="welcome-subtext">Your pets are happy to see you</p>
        <img src="<?php echo htmlspecialchars($pet_mascot_img); ?>" 
            alt="Your Pet" class="pet-mascot" onclick="this.style.transform='scale(1.2) rotate(360deg)'">
    </section>

   

    <div class="container">
        <div class="action-grid">
            <a href="my_pets.php" class="action-card">
                <img src="<?php echo htmlspecialchars($img_my_pets); ?>" 
                    alt="My Pets" class="action-card-bg">
                <div class="action-card-content">
                    <h3 class="action-card-title">My Pets</h3>
                    <p class="action-card-desc">View and manage your beloved companions</p>
                </div>
            </a>

            <a href="add_pet.php" class="action-card">
                <img src="<?php echo htmlspecialchars($img_add_pet); ?>" 
                    alt="Add New Pet" class="action-card-bg">
                <div class="action-card-content">
                    <h3 class="action-card-title">➕ Add New Pet</h3>
                    <p class="action-card-desc">Register a new family member</p>
                </div>
            </a>

            <a href="profile.php" class="action-card">
                <img src="<?php echo htmlspecialchars($img_my_profile); ?>" 
                    alt="My Profile" class="action-card-bg">
                <div class="action-card-content">
                    <h3 class="action-card-title">My Profile</h3>
                    <p class="action-card-desc">Update your account settings</p>
                </div>
            </a>

            <a href="my_appointments.php" class="action-card">
                <img src="<?php echo htmlspecialchars($img_appointments); ?>" 
                    alt="Appointments" class="action-card-bg">
                <div class="action-card-content">
                    <h3 class="action-card-title">My Appointments</h3>
                    <p class="action-card-desc">Schedule and manage visits</p>
                </div>
            </a>
        </div>

        <section class="health-widget">
            <img src="<?php echo htmlspecialchars($primary_pet_img); ?>" 
                alt="<?php echo htmlspecialchars($primary_pet_name); ?>" class="health-pet-photo">
            <div class="health-info">
                <div class="health-card">
                    <div class="health-icon"><?php echo get_health_icon('Vaccinations'); ?></div>
                    <h4>Vaccinations</h4>
                    <p class="health-status"><?php echo htmlspecialchars($health_status['vaccinations_status']); ?></p>
                </div>
                <div class="health-card">
                    <div class="health-icon"><?php echo get_health_icon('Medication'); ?></div>
                    <h4>Next Medication</h4>
                    <p class="health-status"><?php echo htmlspecialchars($health_status['medication_time']); ?></p>
                </div>
                <div class="health-card">
                    <div class="health-icon"><?php echo get_health_icon('Weight'); ?></div>
                    <h4>Weight Status</h4>
                    <p class="health-status"><?php echo htmlspecialchars($health_status['weight_status']); ?></p>
                </div>
                <div class="health-card">
                    <div class="health-icon"><?php echo get_health_icon('Activity'); ?></div>
                    <h4>Activity Level</h4>
                    <p class="health-status"><?php echo htmlspecialchars($health_status['activity_level']); ?></p>
                </div>
            </div>
        </section>

        <section class="services-section">
            <h2 class="section-title">✨ Premium Pet Services ✨</h2>
            
            <a href="services.php?type=grooming" class="service-banner">
                <img src="<?php echo htmlspecialchars($img_grooming); ?>" 
                    alt="Grooming" class="service-banner-img">
                <div class="service-banner-content">
                    <h3 class="service-title">Luxury Grooming Spa</h3>
                    <p class="service-desc">Silky Smooth Fur & Shiny Coats</p>
                    <button class="btn-gold">Book Appointment</button>
                </div>
            </a>

            <a href="services.php?type=vet" class="service-banner">
                <img src="<?php echo htmlspecialchars($img_veterinary); ?>" 
                    alt="Veterinary" class="service-banner-img">
                <div class="service-banner-content">
                    <h3 class="service-title">Veterinary Wellness</h3>
                    <p class="service-desc">Expert Care & Peace of Mind</p>
                    <button class="btn-gold">Schedule Visit</button>
                </div>
            </a>

            <a href="services.php?type=training" class="service-banner">
                <img src="<?php echo htmlspecialchars($img_training); ?>" 
                    alt="Training" class="service-banner-img">
                <div class="service-banner-content">
                    <h3 class="service-title">Professional Training</h3>
                    <p class="service-desc">Happy Home, Happy Pet</p>
                    <button class="btn-gold">View Classes</button>
                </div>
            </a>
        </section>

        <a href="store.php?collection=gilded" class="hero-product">
            <img src="<?php echo htmlspecialchars($img_hero_product); ?>" 
                alt="Premium Pet Bed" class="hero-product-img">
            <div class="hero-product-content">
                <div class="hero-product-badge">30% OFF - Limited Time!</div>
                <h2 class="hero-product-title">The Gilded Collection</h2>
                <button class="hero-product-btn">Shop Now & Save</button>
            </div>
        </a>

        

        <section class="community-section">
            <h2 class="section-title">❤️ Loved by The Gilded Paw Community ❤️</h2>
            <div class="carousel">
                <div class="carousel-card">
                    <img src="<?php echo htmlspecialchars($img_carousel_luna); ?>" 
                        alt="Success Story" class="carousel-img">
                    <div class="carousel-overlay">
                        <h4 class="carousel-title">Meet Luna! 🌟</h4>
                        <p class="carousel-text">Recently adopted and loving her new home. Find your forever friend today!</p>
                    </div>
                </div>

                <div class="carousel-card">
                    <img src="<?php echo htmlspecialchars($img_carousel_grooming); ?>" 
                        alt="Before After" class="carousel-img">
                    <div class="carousel-overlay">
                        <h4 class="carousel-title">Grooming Success! ✨</h4>
                        <p class="carousel-text">See the amazing transformation after our luxury spa treatment.</p>
                    </div>
                </div>

                <div class="carousel-card">
                    <img src="<?php echo htmlspecialchars($img_carousel_review); ?>" 
                        alt="Product Review" class="carousel-img">
                    <div class="carousel-overlay">
                        <h4 class="carousel-title">Customer Favorite! ⭐</h4>
                        <p class="carousel-text"><?php echo htmlspecialchars($primary_pet_name); ?> loves his new bed! Read more amazing reviews.</p>
                    </div>
                </div>

                <div class="carousel-card">
                    <img src="<?php echo htmlspecialchars($img_carousel_training); ?>" 
                        alt="Training Success" class="carousel-img">
                    <div class="carousel-overlay">
                        <h4 class="carousel-title">Training Champion! 🏆</h4>
                        <p class="carousel-text">Charlie mastered all commands in just 6 weeks!</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="potd-section">
            <div class="potd-frame">
                <img src="<?php echo htmlspecialchars($img_potd); ?>" 
                    alt="Pet of the Day" class="potd-img">
            </div>
            <div class="potd-content">
                <h2>🏆 Pet of the Day 🏆</h2>
                <h3>Meet Bella</h3>
                <p>"Bella is the sweetest Golden Retriever you'll ever meet. She loves long walks, belly rubs, and making everyone around her smile. Her gentle spirit and loving nature make her a true Gilded Paw star!"</p>
            </div>
        </section>
    </div>

    <script>
        // JavaScript for the scrolling carousel effect
        const carousel = document.querySelector('.carousel');
        let isDown = false;
        let startX;
        let scrollLeft;

        carousel.addEventListener('mousedown', (e) => {
            isDown = true;
            carousel.classList.add('active');
            startX = e.pageX - carousel.offsetLeft;
            scrollLeft = carousel.scrollLeft;
        });

        carousel.addEventListener('mouseleave', () => {
            isDown = false;
            carousel.classList.remove('active');
        });

        carousel.addEventListener('mouseup', () => {
            isDown = false;
            carousel.classList.remove('active');
        });

        carousel.addEventListener('mousemove', (e) => {
            if (!isDown) return;
            e.preventDefault();
            const x = e.pageX - carousel.offsetLeft;
            const walk = (x - startX) * 3; // Scroll-speed multiplier
            carousel.scrollLeft = scrollLeft - walk;
        });
    </script>
</body>
</html>