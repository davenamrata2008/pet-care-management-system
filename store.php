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
$products = []; // This will hold the final product data fetched from DB
$unique_categories = []; // NEW: For dynamic sidebar generation
$error = "";

// Initialize cart session if not set
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
$cart_count = array_sum(array_column($_SESSION['cart'], 'quantity'));

// ------------------------------------
// 2. DB CONNECTION & ERROR HANDLING
// ------------------------------------
$host = "localhost";
$username_db = "root"; 
$password_db = "";
$database = "pet_care_db";

$conn = new mysqli($host, $username_db, $password_db, $database);

if ($conn->connect_error) {
    $error = "❌ Database connection failed: " . $conn->connect_error;
}

// ------------------------------------
// 3. AJAX ENDPOINTS & HELPERS
// ------------------------------------

// Initialize $sort_by logic
$sort_by = $_GET['sort'] ?? 'featured';
$order_by = "ORDER BY id DESC"; // Default sort

// --- Helper: Fetch Product by ID (Used internally by AJAX handlers) ---
function fetch_product_details_by_id($conn, $product_id) {
    $stmt = $conn->prepare("SELECT id, name, description, price, category, image_path, image_url, stock_quantity FROM products WHERE id = ? AND is_visible = 1");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    $stmt->close();
    return $product;
}

// --- Helper Functions for Frontend Display (Simulated Data) ---
function get_star_rating() {
    $rating = rand(40, 50) / 10;
    $stars = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= floor($rating)) { $stars .= '★'; } 
        elseif ($i - 0.5 <= $rating) { $stars .= '½'; } 
        else { $stars .= '☆'; }
    }
    return ['rating' => number_format($rating, 1), 'stars' => $stars, 'num_reviews' => rand(50, 300)];
}
function generate_stars($rating) {
    $stars = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= floor($rating)) { $stars .= '★'; } 
        elseif ($i - 0.5 <= $rating) { $stars .= '½'; } 
        else { $stars .= '☆'; }
    }
    return $stars;
}

// ------------------------------------
// 4. AJAX ENDPOINT HANDLERS
// ------------------------------------

if (isset($_GET['action'])) {
    // This block handles all AJAX requests and exits afterward.
    header('Content-Type: application/json');
    $action = $_GET['action'];

    if ($conn->connect_error) {
        echo json_encode(['status' => 'error', 'message' => 'Database connection unavailable.']);
        exit;
    }

    switch ($action) {
        case 'add_to_cart':
            $product_id = filter_input(INPUT_GET, 'product_id', FILTER_VALIDATE_INT);
            $quantity = 1; 

            if (!$product_id) { echo json_encode(['status' => 'error', 'message' => 'Invalid product ID.']); exit; }
            $product = fetch_product_details_by_id($conn, $product_id);
            if (!$product) { echo json_encode(['status' => 'error', 'message' => 'Product not found.']); exit; }
            
            $current_cart_qty = $_SESSION['cart'][$product_id]['quantity'] ?? 0;
            if ($product['stock_quantity'] <= $current_cart_qty) {
                 echo json_encode(['status' => 'error', 'message' => 'Not enough stock available.']);
                exit;
            }

            if (isset($_SESSION['cart'][$product_id])) {
                $_SESSION['cart'][$product_id]['quantity'] += $quantity;
            } else {
                $_SESSION['cart'][$product_id] = [
                    'id' => $product['id'], 'name' => $product['name'], 'price' => $product['price'], 
                    'quantity' => $quantity, 'image' => $product['image_url'] 
                ];
            }

            $total_cart_items = array_sum(array_column($_SESSION['cart'], 'quantity'));
            echo json_encode(['status' => 'success', 'message' => "{$product['name']} added!", 'cart_count' => $total_cart_items]);
            exit;

        case 'fetch_details':
            $product_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            if (!$product_id) { echo json_encode(['status' => 'error', 'message' => 'Invalid product ID.']); exit; }

            $product = fetch_product_details_by_id($conn, $product_id);
            
            if (!$product) { echo json_encode(['status' => 'error', 'message' => 'Product not found.']); exit; }
            
            $rating_info = get_star_rating(); 
            $product['rating'] = $rating_info['rating'];
            $product['stars'] = $rating_info['stars'];
            $product['num_reviews'] = $rating_info['num_reviews'];
            
            echo json_encode(['status' => 'success', 'data' => $product]);
            exit;
    }
}


// ------------------------------------
// 5. FETCH ALL PRODUCTS FOR INITIAL PAGE LOAD
// ------------------------------------
if (empty($error)) {
    $sql = "SELECT id, name, description, price, category, image_path, image_url, stock_quantity 
            FROM products 
            WHERE is_visible = 1 
            $order_by";
    
    $result = $conn->query($sql);

    if ($result) {
        $category_set = [];
        while ($row = $result->fetch_assoc()) {
            $rating_info = get_star_rating(); // Generate rating once per product
            
            // Map DB column names to the expected structure
            $product_data = [
                'id' => $row['id'],
                'category' => strtolower($row['category']),
                'category_display' => $row['category'],
                'name' => $row['name'],
                'description' => $row['description'],
                'price' => (float)$row['price'],
                'stock_quantity' => (int)$row['stock_quantity'],
                
                // Set the required rating and review data
                'rating' => $rating_info['rating'],
                'reviews' => $rating_info['num_reviews'],
                'rating_stars' => $rating_info['stars'],
                
                // Use the correct image path
                'image' => trim((string)($row['image_url'] ?: $row['image_path'])),
                'badge' => ($row['stock_quantity'] > 50) ? 'Popular' : 'New',
            ];
            $products[] = $product_data;
            $category_set[strtolower($row['category'])] = $row['category']; // Collect unique categories
        }
        $unique_categories = $category_set; // Store for frontend sidebar
    } else {
        $error = "Error fetching products: " . $conn->error;
    }
}
// Close DB connection for page load
if ($conn && !$conn->connect_error) $conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pet Store - FurEverFriends</title>
    <style>
        * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

:root {
    /* Luxury Brown & Gold Palette */
    --primary-brown: #2E1A1A;
    --secondary-brown: #4A3428;
    --gold: #C9A961;
    --gold-light: #D4AF37;
    --cream: #FAF9F6;
    --cream-dark: #F5F3EF;
    --off-white: #FEFEFE;
    
    /* Supporting Colors */
    --black: #000000;
    --dark-gray: #1A1A1A;
    --medium-gray: #6B7280;
    --light-gray: #E5E0DB;
    --border: #D9D4CF;
    --white: #FFFFFF;
    
    /* Accent Colors */
    --blue-accent: #3B82F6;
    --orange-accent: #F59E0B;
    --red-accent: #EF4444;
    --purple-accent: #8B5CF6;
}

body {
    font-family: 'Cormorant Garamond', 'Playfair Display', Georgia, serif;
    background: linear-gradient(135deg, #FAF9F6 0%, #F5F3EF 50%, #E8DDD0 100%);
    color: var(--primary-brown);
    line-height: 1.6;
    overflow-x: hidden;
}

/* Elegant Background Elements */
.bg-animations {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
    z-index: 0;
    opacity: 0.5;
}

.floating-element {
    position: absolute;
    font-size: 3rem;
    opacity: 0.06;
    animation: gentleFloat 35s ease-in-out infinite;
    color: var(--gold);
    filter: blur(1px);
}

.floating-element:nth-child(1) { top: 8%; left: 4%; animation-delay: 0s; }
.floating-element:nth-child(2) { top: 25%; right: 8%; animation-delay: 10s; color: var(--secondary-brown); }
.floating-element:nth-child(3) { top: 65%; left: 6%; animation-delay: 20s; }
.floating-element:nth-child(4) { bottom: 18%; right: 10%; animation-delay: 30s; color: var(--gold-light); }
.floating-element:nth-child(5) { bottom: 8%; left: 12%; animation-delay: 40s; }

@keyframes gentleFloat {
    0%, 100% { transform: translateY(0px) rotate(0deg) scale(1); opacity: 0.06; }
    25% { transform: translateY(-25px) rotate(3deg) scale(1.1); opacity: 0.08; }
    50% { transform: translateY(-15px) rotate(-2deg) scale(0.95); opacity: 0.05; }
    75% { transform: translateY(-35px) rotate(2deg) scale(1.05); opacity: 0.07; }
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
    border-bottom: 2px solid rgba(201, 169, 97, 0.2);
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

.logo .accent {
    color: var(--gold);
}

.nav-links {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin: 0 auto;
}

.nav-link {
    text-decoration: none;
    color: var(--secondary-brown);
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
    color: var(--primary-brown);
    transform: translateY(-2px);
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
    animation: fadeIn 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-15px); }
    to { opacity: 1; transform: translateY(0); }
}

.dropdown-content a {
    color: var(--secondary-brown);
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
    color: var(--primary-brown);
    padding-left: 32px;
}

.dropdown:hover .dropdown-content {
    display: block;
}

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
}

.header-actions {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.logout-btn {
    background: linear-gradient(135deg, #2E1A1A, #4A3428);
    color: var(--cream);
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

/* Search Container */
.search-container {
    flex: 1;
    max-width: 800px;
    position: relative;
}

.search-wrapper {
    position: relative;
    display: flex;
    align-items: center;
    background: var(--cream-dark);
    border-radius: 50px;
    padding: 10px 18px;
    transition: all 0.4s ease;
    border: 2px solid transparent;
    box-shadow: 0 4px 12px rgba(46, 26, 26, 0.06);
}

.search-wrapper:focus-within {
    background: var(--white);
    border-color: var(--gold);
    box-shadow: 0 8px 24px rgba(201, 169, 97, 0.2);
}

.search-icon {
    color: var(--gold);
    margin-right: 12px;
    font-size: 1.2rem;
}

.search-input {
    flex: 1;
    border: none;
    background: transparent;
    padding: 12px 0;
    font-size: 1rem;
    color: var(--primary-brown);
    outline: none;
    font-family: 'Poppins', sans-serif;
}

.search-input::placeholder {
    color: var(--medium-gray);
}

.search-filters {
    display: flex;
    gap: 8px;
    margin-left: auto;
}

.filter-tag {
    background: var(--white);
    border: 1.5px solid var(--border);
    border-radius: 25px;
    padding: 6px 14px;
    font-size: 0.85rem;
    color: var(--secondary-brown);
    cursor: pointer;
    transition: all 0.3s ease;
    white-space: nowrap;
    font-family: 'Poppins', sans-serif;
    font-weight: 500;
}

.filter-tag:hover {
    border-color: var(--gold);
    color: var(--gold);
    transform: translateY(-2px);
}

.filter-tag.active {
    background: linear-gradient(135deg, #C9A961, #D4AF37);
    color: var(--white);
    border-color: var(--gold);
    box-shadow: 0 4px 12px rgba(201, 169, 97, 0.3);
}

.cart-icon {
    position: relative;
    background: linear-gradient(135deg, #2E1A1A, #4A3428);
    color: var(--cream);
    width: 48px;
    height: 48px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.4s ease;
    font-size: 1.2rem;
    text-decoration: none;
    box-shadow: 0 6px 20px rgba(46, 26, 26, 0.2);
}

.cart-icon:hover {
    background: linear-gradient(135deg, #C9A961, #D4AF37);
    transform: scale(1.1);
    box-shadow: 0 8px 28px rgba(201, 169, 97, 0.4);
}

.cart-badge {
    position: absolute;
    top: -6px;
    right: -6px;
    background: var(--orange-accent);
    color: var(--white);
    width: 22px;
    height: 22px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.75rem;
    font-weight: 700;
    border: 2px solid var(--cream);
    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
}

.user-menu {
    background: var(--cream-dark);
    color: var(--primary-brown);
    padding: 10px 18px;
    border-radius: 25px;
    border: none;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s ease;
    white-space: nowrap;
    font-family: 'Poppins', sans-serif;
}

.user-menu:hover {
    background: var(--light-gray);
    transform: translateY(-2px);
}

/* Hero Section */
.hero {
    position: relative;
    background: linear-gradient(135deg, rgba(46, 26, 26, 0.92), rgba(74, 52, 40, 0.88), rgba(201, 169, 97, 0.85));
    color: var(--cream);
    text-align: center;
    padding: 5rem 2rem;
    margin-bottom: 4rem;
    overflow: hidden;
    box-shadow: 0 15px 50px rgba(46, 26, 26, 0.2);
}

.hero::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: radial-gradient(circle at 40% 50%, rgba(201, 169, 97, 0.15), transparent 60%);
    animation: heroGlow 8s ease-in-out infinite alternate;
}

@keyframes heroGlow {
    0% { opacity: 0.3; }
    100% { opacity: 0.7; }
}

.hero-content {
    max-width: 900px;
    margin: 0 auto;
    position: relative;
    z-index: 2;
}

.hero-title {
    font-size: 4rem;
    font-weight: 700;
    margin-bottom: 1.5rem;
    text-shadow: 3px 3px 15px rgba(0,0,0,0.4), 0 0 40px rgba(201, 169, 97, 0.3);
    line-height: 1.1;
    letter-spacing: 1px;
    background: linear-gradient(135deg, #FFFFFF, #D4AF37);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.hero-subtitle {
    font-size: 1.4rem;
    opacity: 0.95;
    margin-bottom: 2.5rem;
    font-weight: 300;
    font-family: 'Poppins', sans-serif;
    text-shadow: 2px 2px 8px rgba(0,0,0,0.3);
}

.hero-cta {
    background: linear-gradient(135deg, #C9A961, #D4AF37, #C9A961);
    background-size: 200% 200%;
    color: var(--primary-brown);
    padding: 1.2rem 3rem;
    border: none;
    border-radius: 50px;
    font-size: 1.2rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    text-decoration: none;
    display: inline-block;
    box-shadow: 0 12px 35px rgba(201, 169, 97, 0.4);
    animation: shimmer 3s ease-in-out infinite;
    font-family: 'Poppins', sans-serif;
    position: relative;
    overflow: hidden;
}

@keyframes shimmer {
    0%, 100% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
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

.hero-cta:hover {
    transform: translateY(-4px) scale(1.05);
    box-shadow: 0 18px 50px rgba(201, 169, 97, 0.6);
}

/* Main Container */
.main-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 2rem;
    position: relative;
    z-index: 1;
}

.store-layout {
    display: grid;
    grid-template-columns: 300px 1fr;
    gap: 2.5rem;
    margin-bottom: 5rem;
}

/* Sidebar */
.sidebar {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.98), rgba(250, 249, 246, 0.95));
    border-radius: 24px;
    padding: 2rem;
    box-shadow: 0 8px 32px rgba(46, 26, 26, 0.1), 0 0 0 1px rgba(201, 169, 97, 0.15);
    border: 2px solid rgba(201, 169, 97, 0.1);
    height: fit-content;
    position: sticky;
    top: 130px;
}

.sidebar-section {
    margin-bottom: 2.5rem;
}

.sidebar-title {
    font-size: 1.1rem;
    font-weight: 700;
    color: var(--primary-brown);
    margin-bottom: 1.2rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding-bottom: 0.8rem;
    border-bottom: 2px solid rgba(201, 169, 97, 0.2);
}

.filter-options {
    display: flex;
    flex-direction: column;
    gap: 0.6rem;
}

.filter-option {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 0.7rem;
    border-radius: 12px;
    transition: all 0.3s ease;
    cursor: pointer;
    font-family: 'Poppins', sans-serif;
}

.filter-option:hover {
    background: var(--cream-dark);
    transform: translateX(4px);
}

.filter-checkbox {
    width: 20px;
    height: 20px;
    border: 2px solid var(--border);
    border-radius: 6px;
    position: relative;
    cursor: pointer;
    transition: all 0.3s ease;
    appearance: none;
}

.filter-checkbox:checked {
    background: linear-gradient(135deg, #C9A961, #D4AF37);
    border-color: var(--gold);
}

.filter-checkbox:checked::after {
    content: '✓';
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    color: var(--white);
    font-size: 13px;
    font-weight: 700;
}

.price-range {
    margin-top: 1.2rem;
}

.price-slider {
    width: 100%;
    height: 8px;
    border-radius: 4px;
    background: var(--cream-dark);
    outline: none;
    appearance: none;
    margin: 1.2rem 0;
}

.price-slider::-webkit-slider-thumb {
    appearance: none;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: linear-gradient(135deg, #C9A961, #D4AF37);
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(201, 169, 97, 0.4);
    border: 2px solid var(--white);
}

.price-display {
    display: flex;
    justify-content: space-between;
    font-size: 0.95rem;
    color: var(--secondary-brown);
    font-weight: 600;
    font-family: 'Poppins', sans-serif;
}

/* Products Section */
.products-section {
    min-height: 60vh;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
}

.section-title {
    font-size: 2rem;
    font-weight: 700;
    color: var(--primary-brown);
    background: linear-gradient(135deg, #2E1A1A, #C9A961);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.sort-controls {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.sort-select {
    border: 2px solid var(--border);
    border-radius: 12px;
    padding: 10px 16px;
    background: var(--white);
    font-size: 0.95rem;
    cursor: pointer;
    transition: all 0.3s ease;
    font-family: 'Poppins', sans-serif;
    color: var(--primary-brown);
}

.sort-select:hover {
    border-color: var(--gold);
}

.view-toggle {
    display: flex;
    background: var(--cream-dark);
    border-radius: 12px;
    padding: 6px;
}

.view-btn {
    padding: 10px 16px;
    border: none;
    background: transparent;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
    color: var(--medium-gray);
}

.view-btn.active {
    background: linear-gradient(135deg, #C9A961, #D4AF37);
    color: var(--white);
    box-shadow: 0 4px 12px rgba(201, 169, 97, 0.3);
}

.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 2rem;
}

.product-card {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.98), rgba(250, 249, 246, 0.95));
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 8px 32px rgba(46, 26, 26, 0.1), 0 0 0 1px rgba(201, 169, 97, 0.15);
    border: 2px solid rgba(201, 169, 97, 0.1);
    transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    cursor: pointer;
    position: relative;
}

.product-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(201, 169, 97, 0.08), transparent);
    transition: left 0.8s;
    z-index: 1;
}

.product-card:hover::before {
    left: 100%;
}

.product-card:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 20px 60px rgba(46, 26, 26, 0.2), 0 0 0 2px rgba(201, 169, 97, 0.3);
}

.product-image {
    width: 100%;
    height: 220px;
    object-fit: cover;
    transition: all 0.5s ease;
    image-rendering: -webkit-optimize-contrast;
}

.product-card:hover .product-image {
    transform: scale(1.1);
    filter: brightness(1.1);
}

.product-info {
    padding: 1.5rem;
    background: var(--white);
    position: relative;
    z-index: 2;
}

.product-category {
    font-size: 0.75rem;
    color: var(--gold);
    text-transform: uppercase;
    font-weight: 700;
    letter-spacing: 1px;
    margin-bottom: 0.6rem;
    font-family: 'Poppins', sans-serif;
}

.product-name {
    font-size: 1.3rem;
    font-weight: 700;
    color: var(--primary-brown);
    margin-bottom: 0.6rem;
    line-height: 1.3;
}

.product-description {
    color: var(--secondary-brown);
    font-size: 0.95rem;
    line-height: 1.5;
    margin-bottom: 1.2rem;
    overflow: hidden;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    font-family: 'Poppins', sans-serif;
}

.product-rating {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    margin-bottom: 1.2rem;
}

.stars {
    color: var(--gold);
    font-size: 1rem;
}

.rating-text {
    font-size: 0.8rem;
    color: var(--medium-gray);
    font-family: 'Poppins', sans-serif;
}

.product-price {
    font-size: 1.8rem;
    font-weight: 700;
    background: linear-gradient(135deg, #2E1A1A, #C9A961);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 1.2rem;
}

.product-stock {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    margin: -0.45rem 0 1.1rem;
    padding: 0.35rem 0.65rem;
    border-radius: 999px;
    background: #eef7ea;
    color: #356b2d;
    font: 600 0.78rem 'Poppins', sans-serif;
}

.product-stock.sold-out {
    background: #fbecec;
    color: #a53737;
}

.product-actions {
    display: flex;
    gap: 0.8rem;
}

.add-to-cart {
    flex: 1;
    background: linear-gradient(135deg, #C9A961, #D4AF37);
    color: var(--white);
    border: none;
    padding: 14px 18px;
    border-radius: 14px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    font-size: 0.95rem;
    box-shadow: 0 6px 20px rgba(201, 169, 97, 0.3);
    font-family: 'Poppins', sans-serif;
    position: relative;
    overflow: hidden;
}

.add-to-cart::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.25), transparent);
    transition: left 0.6s;
}

.add-to-cart:hover::before {
    left: 100%;
}

.add-to-cart:hover {
    background: linear-gradient(135deg, #D4AF37, #C9A961);
    transform: translateY(-2px);
    box-shadow: 0 10px 30px rgba(201, 169, 97, 0.4);
}

.wishlist-btn {
    width: 48px;
    height: 48px;
    background: var(--cream-dark);
    border: 2px solid var(--border);
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            color: var(--medium-gray);
        }

        .wishlist-btn:hover, .wishlist-btn.active {
            background: var(--red-accent);
            color: var(--white);
            border-color: var(--red-accent);
        }

        .product-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            background: var(--primary-green);
            color: var(--white);
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 3000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(8px);
        }

        .modal-content {
            background: var(--white);
            margin: 2% auto;
            padding: 0;
            border-radius: 20px;
            width: 90%;
            max-width: 900px;
            overflow: hidden;
            animation: modalSlideIn 0.3s ease-out;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: scale(0.9) translateY(-20px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem 2rem;
            border-bottom: 1px solid var(--border);
            background: var(--light-gray);
        }

        .modal-close {
            background: var(--light-gray);
            border: none;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: var(--medium-gray);
            transition: all 0.3s ease;
        }

        .modal-close:hover {
            background: var(--border);
            color: var(--dark-gray);
        }

        .modal-body {
            padding: 2rem;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .search-filters {
                display: none;
            }
        }

        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                gap: 1rem;
                padding: 1rem;
            }

            .nav-links {
                display: none;
            }

            .search-container {
                order: -1;
                max-width: none;
            }

            .store-layout {
                grid-template-columns: 1fr;
            }

            .sidebar {
                position: static;
                order: 1;
            }

            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            }

            .hero-title {
                font-size: 2.5rem;
            }

            .modal-body {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="bg-animations">
        <div class="floating-element">🐾</div>
        <div class="floating-element">🎾</div>
        <div class="floating-element">🦴</div>
        <div class="floating-element">🧸</div>
        <div class="floating-element">❤️</div>
    </div>

    <header class="header">
        <header class="header">
    <div class="header-container">
        <a href="dashboard.php" class="logo">🐾 FurEverFriends</a>
        
        <nav class="nav-links">
            <a href="dashboard.php" class="nav-link">Homepage</a>

            <!-- Services Dropdown -->
            <div class="dropdown">
                <a href="services.php" class="nav-link dropbtn">Services ▼</a>
                <div class="dropdown-content">
                    <a href="services.php">All Services</a>
                    <a href="my_appointments.php">My Appointments</a>
                </div>
            </div>

            <!-- Store Dropdown -->
            <div class="dropdown">
                <a href="store.php" class="nav-link dropbtn">Store ▼</a>
                <div class="dropdown-content">
                    <a href="store.php">Products</a>
                    <a href="my_orders.php">My Orders</a>
                </div>
            </div>

            <!-- Profile Dropdown -->
            <div class="dropdown">
                <button class="nav-link dropbtn profile-btn">
                    <span class="avatar"><?php echo strtoupper(substr($username, 0, 1)); ?></span>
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

        <div class="header-container">
            
            
            <div class="search-container">
                <div class="search-wrapper">
                    <span class="search-icon">🔍</span>
                    <input type="text" class="search-input" placeholder="Search for premium pet products, toys, food, and accessories..." id="searchInput">
                    <div class="search-filters">
                        <span class="filter-tag" data-category="food">Food</span>
                        <span class="filter-tag" data-category="toys">Toys</span>
                        <span class="filter-tag" data-category="accessories">Care</span>
                    </div>
                </div>
            </div>

            <nav class="nav-links">
            
                
            </nav>

            <div class="header-actions">
                <!-- === MODIFICATION START === -->
                <a href="cart.php" class="cart-icon">
                    🛒
                    <span class="cart-badge" id="cartCount"><?= $cart_count ?></span>
                </a>
                
            </div>
        </div>
    </header>

    <section class="hero">
        <div class="hero-content">
            <h1 class="hero-title">Premium Pet Products</h1>
            <p class="hero-subtitle">Everything your furry friends need to live their best life</p>
            <a href="#products" class="hero-cta">Shop Collection</a>
        </div>
    </section>

    <div class="main-container">
        <div class="store-layout">
            <aside class="sidebar">
                <div class="sidebar-section">
                    <h3 class="sidebar-title">Categories</h3>
                    <div class="filter-options" id="categoryFilters">
                        </div>
                </div>

                <div class="sidebar-section">
                    <h3 class="sidebar-title">Price Range</h3>
                    <div class="price-range">
                        <input type="range" class="price-slider" min="0" max="200" value="100" id="priceRange">
                        <div class="price-display">
                            <span>$0</span>
                            <span id="priceValue">$100</span>
                            <span>$200+</span>
                        </div>
                    </div>
                </div>

                <div class="sidebar-section">
                    <h3 class="sidebar-title">Rating</h3>
                    <div class="filter-options">
                        <label class="filter-option">
                            <input type="checkbox" class="filter-checkbox rating-filter" data-rating="5">
                            <span>⭐⭐⭐⭐⭐ 5 Stars</span>
                        </label>
                        <label class="filter-option">
                            <input type="checkbox" class="filter-checkbox rating-filter" data-rating="4">
                            <span>⭐⭐⭐⭐ 4+ Stars</span>
                        </label>
                        <label class="filter-option">
                            <input type="checkbox" class="filter-checkbox rating-filter" data-rating="3">
                            <span>⭐⭐⭐ 3+ Stars</span>
                        </label>
                    </div>
                </div>
            </aside>

            <main class="products-section" id="products">
                <div class="section-header">
                    <h2 class="section-title">Featured Products</h2>
                    <div class="sort-controls">
                        <select class="sort-select" id="sortSelect">
                            <option value="featured" <?= $sort_by === 'featured' ? 'selected' : '' ?>>Featured</option>
                            <option value="newest" <?= $sort_by === 'newest' ? 'selected' : '' ?>>Newest</option>
                            <option value="price-low" <?= $sort_by === 'price-low' ? 'selected' : '' ?>>Price: Low to High</option>
                            <option value="price-high" <?= $sort_by === 'price-high' ? 'selected' : '' ?>>Price: High to Low</option>
                            <option value="rating" <?= $sort_by === 'rating' ? 'selected' : '' ?>>Top Rated</option>
                        </select>
                        <div class="view-toggle">
                            <button class="view-btn active">⊞</button>
                            <button class="view-btn">☰</button>
                        </div>
                    </div>
                </div>

                <div class="products-grid" id="productsGrid">
                    
                    <?php if (empty($error) && !empty($products)): ?>
                        <?php foreach ($products as $product): ?>
                        <div class="product-card" 
                            data-category="<?= htmlspecialchars($product['category']) ?>" 
                            data-price="<?= htmlspecialchars($product['price']) ?>" 
                            data-rating="<?= htmlspecialchars($product['rating']) ?>"
                            
                        >
                            <?php if (!empty($product['badge'])): ?>
                                <div class="product-badge"><?= htmlspecialchars($product['badge']) ?></div>
                            <?php endif; ?>
                            <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="product-image" onerror="this.hidden=true;">
                            <div class="product-info">
                                <div class="product-category"><?= htmlspecialchars($product['category_display']) ?></div>
                                <h3 class="product-name"><?= htmlspecialchars($product['name']) ?></h3>
                                <p class="product-description"><?= htmlspecialchars($product['description']) ?></p>
                                <div class="product-rating">
                                    <span class="stars"><?= generate_stars($product['rating']) ?></span>
                                    <span class="rating-text"><?= htmlspecialchars($product['rating']) ?> (<?= htmlspecialchars($product['reviews']) ?> reviews)</span>
                                </div>
                                <div class="product-price">$<?= number_format($product['price'], 2) ?></div>
                                <div class="product-stock <?= $product['stock_quantity'] > 0 ? '' : 'sold-out' ?>">
                                    <?= $product['stock_quantity'] > 0 ? htmlspecialchars($product['stock_quantity']) . ' in stock' : 'Sold out' ?>
                                </div>
                                <div class="product-actions">
                                    <button class="add-to-cart" data-product-id="<?= $product['id'] ?>" <?= $product['stock_quantity'] > 0 ? '' : 'disabled' ?>><?= $product['stock_quantity'] > 0 ? 'Add to Cart' : 'Sold Out' ?></button>
                                    <button class="wishlist-btn">♡</button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php elseif (!empty($error)): ?>
                         <div class="sidebar" style="grid-column: 1 / -1; text-align: center; color: var(--red-accent); border: 2px dashed var(--red-accent);">
                            <h3>❌ Database Error</h3>
                            <p><?php echo $error; ?></p>
                        </div>
                    <?php else: ?>
                        <div class="sidebar" style="grid-column: 1 / -1; text-align: center; border: 2px dashed var(--primary-green);">
                            <h3>No Products Available</h3>
                            <p>Please check the database and set is_visible = 1 for some products.</p>
                        </div>
                    <?php endif; ?>
                    
                </div>
            </main>
        </div>
    </div>

    <div id="productModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Product Details</h2>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="modal-image">
                    <img id="modalImage" src="" alt="Product Image" style="width: 100%; border-radius: 12px;">
                </div>
                <div class="modal-details">
                    <div id="modalCategory" class="product-category"></div>
                    <h3 id="modalName" class="product-name"></h3>
                    <div id="modalRating" class="product-rating"></div>
                    <div id="modalPrice" class="product-price"></div>
                    <p id="modalDescription" class="product-description"></p>
                    <div class="product-actions" style="margin-top: 2rem;">
                        <button class="add-to-cart" style="flex: none; width: 100%;">Add to Cart</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // --- CLIENT-SIDE FUNCTIONALITY (JavaScript) ---
        
        // Initial cart count
        let cartCount = <?php echo $cart_count; ?>;
        const productsData = <?php echo json_encode($products); ?>;
        
        function updateCartCountDisplay(newCount) {
             document.getElementById('cartCount').textContent = newCount;
             if (newCount > 0) {
                 document.getElementById('cartCount').style.display = 'flex';
             } else {
                 document.getElementById('cartCount').style.display = 'none';
             }
        }
        
        // Price range slider update
        const priceRange = document.getElementById('priceRange');
        const priceValue = document.getElementById('priceValue');
        
        priceRange.addEventListener('input', function() {
            priceValue.textContent = '$' + this.value;
            filterProducts();
        });

        // Search functionality listener
        const searchInput = document.getElementById('searchInput');
        searchInput.addEventListener('input', filterProducts);

        // Filter tags listener
        const filterTags = document.querySelectorAll('.filter-tag');
        filterTags.forEach(tag => {
            tag.addEventListener('click', function() {
                this.classList.toggle('active');
                filterProducts();
            });
        });

        // Category filters listener
        const categoryFilters = document.querySelectorAll('#categoryFilters .filter-checkbox');
        categoryFilters.forEach(checkbox => {
            checkbox.addEventListener('change', filterProducts);
        });
        
        // Rating filters listener
        document.querySelectorAll('.rating-filter').forEach(checkbox => {
             checkbox.addEventListener('change', filterProducts);
        });

        // Wishlist functionality
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('wishlist-btn')) {
                e.target.classList.toggle('active');
                e.target.innerHTML = e.target.classList.contains('active') ? '♥' : '♡';
            }
        });

        // Add to cart functionality (AJAX)
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('add-to-cart')) {
                const button = e.target;
                const productId = button.dataset.productId;
                
                // Prevent quick view click if clicked from the card grid
                e.stopPropagation();

                button.disabled = true;
                const originalText = button.innerHTML;
                button.innerHTML = '<span class="loading"></span> Adding...';

                fetch(`store.php?action=add_to_cart&product_id=${productId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            updateCartCountDisplay(data.cart_count);
                            showNotification(data.message, 'success');
                        } else {
                            showNotification(data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Add to Cart Error:', error);
                        showNotification('Network error. Could not add item.', 'error');
                    })
                    .finally(() => {
                        setTimeout(() => {
                            button.disabled = false;
                            button.innerHTML = originalText;
                        }, 500);
                    });
            }
        });

        // Product card click to open modal
        document.addEventListener('click', function(e) {
            const productCard = e.target.closest('.product-card');
            if (productCard && !e.target.closest('.product-actions')) {
                const productId = productCard.querySelector('.add-to-cart').dataset.productId;
                openProductModal(productId);
            }
        });

        function openProductModal(productId) {
            const modal = document.getElementById('productModal');
            const modalTitle = document.getElementById('modalTitle');
            const modalBody = document.querySelector('#productModal .modal-body');
            
            modal.style.display = 'block';
            modalTitle.textContent = 'Loading...';
            modalBody.innerHTML = '<div class="loading" style="padding: 2rem;">Loading Product...</div>';


            fetch(`store.php?action=fetch_details&id=${productId}`) 
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        const product = data.data;
                        // Find the original rating for the modal display
                        const originalProduct = productsData.find(p => p.id == productId);
                        const ratingInfo = originalProduct ? getRatingInfo(parseFloat(originalProduct.rating)) : getRatingInfo(4.5);
                        
                        modalTitle.textContent = product.name;

                        modalBody.innerHTML = `
                            <div class="modal-image">
                                <img id="modalImage" src="${product.image_url || product.image_path}" alt="${product.name}" style="width: 100%; border-radius: 12px;">
                                ${product.stock_quantity === 0 ? '<div style="color: var(--red-accent); font-weight: 700; margin-top: 10px;">SOLD OUT</div>' : ''}
                            </div>
                            <div class="modal-details">
                                <div id="modalCategory" class="product-category">${product.category}</div>
                                <h3 id="modalName" class="product-name">${product.name}</h3>
                                <div id="modalRating" class="product-rating">
                                    <span class="stars">${ratingInfo.stars}</span>
                                    <span class="rating-text">${ratingInfo.rating} (Simulated Reviews)</span>
                                </div>
                                <div id="modalPrice" class="product-price">$${parseFloat(product.price).toFixed(2)}</div>
                                <p id="modalDescription" class="product-description">${product.description}</p>
                                <div class="product-stock ${product.stock_quantity > 0 ? '' : 'sold-out'}">${product.stock_quantity > 0 ? `${product.stock_quantity} in stock` : 'Sold out'}</div>
                                <div class="product-actions" style="margin-top: 2rem;">
                                    <button class="add-to-cart" 
                                        data-product-id="${product.id}" 
                                        style="flex: none; width: 100%;"
                                        onclick="addToCart(event, ${product.id})"
                                        ${product.stock_quantity === 0 ? 'disabled' : ''}>
                                        ${product.stock_quantity === 0 ? 'SOLD OUT' : 'Add to Cart 🛒'}
                                    </button>
                                </div>
                            </div>
                        `;
                    } else {
                        modalBody.innerHTML = `<div style="color: var(--red-accent); padding: 2rem;">❌ Error: ${data.message}</div>`;
                    }
                })
                .catch(error => {
                    modalBody.innerHTML = `<div style="color: var(--red-accent); padding: 2rem;">❌ Network Error: Could not load details.</div>`;
                });
        }
        
        function getRatingInfo(rating) {
            let stars = '';
            for (let i = 1; i <= 5; i++) {
                if (i <= Math.floor(rating)) { stars += '★'; } 
                else if (i - 0.5 <= rating) { stars += '½'; } 
                else { stars += '☆'; }
            }
            return { rating: rating.toFixed(1), stars: stars };
        }

        function closeModal() {
            document.getElementById('productModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.addEventListener('click', function(e) {
            const modal = document.getElementById('productModal');
            if (e.target === modal) {
                closeModal();
            }
        });

        /**
         * Core Client-Side Filtering Logic
         * Uses data attributes (fetched from PHP/database) to filter visible products.
         */
        function filterProducts() {
            const searchTerm = searchInput.value.toLowerCase();
            const maxPrice = parseInt(priceRange.value);
            const selectedCategories = Array.from(document.querySelectorAll('#categoryFilters .filter-checkbox:checked')).map(cb => cb.value);
            const activeTags = Array.from(document.querySelectorAll('.search-filters .filter-tag.active')).map(tag => tag.dataset.category);
            const minRating = Array.from(document.querySelectorAll('.rating-filter:checked')).reduce((max, cb) => Math.max(max, parseInt(cb.value)), 0);

            const products = document.querySelectorAll('.product-card');
            let visibleCount = 0;
            
            products.forEach(product => {
                const productName = product.querySelector('.product-name').textContent.toLowerCase();
                const productPrice = parseFloat(product.dataset.price);
                const productCategory = product.dataset.category;
                const productRating = parseFloat(product.dataset.rating);
                
                const matchesSearch = productName.includes(searchTerm);
                const matchesPrice = productPrice <= maxPrice;
                
                // Sidebar category match
                const matchesCategory = selectedCategories.length === 0 || selectedCategories.includes(productCategory);
                
                // Search tag match
                const matchesTags = activeTags.length === 0 || activeTags.includes(productCategory);
                
                // Rating match
                const matchesRating = minRating === 0 || productRating >= minRating;
                
                // Show the product only if it passes ALL active filters
                if (matchesSearch && matchesPrice && matchesCategory && matchesTags && matchesRating) {
                    product.style.display = 'block';
                    visibleCount++;
                } else {
                    product.style.display = 'none';
                }
            });
            
            // Update counts (Title needs to be updated too)
            document.querySelector('.section-title').textContent = `Featured Products (${visibleCount})`;
        }
        
        // 🚨 FIX 1: Generate Categories Dynamically in JS on load
        document.addEventListener('DOMContentLoaded', function() {
            // Get unique categories directly from the PHP product data
            const productCategories = [...new Set(productsData.map(p => p.category))];
            const filterContainer = document.getElementById('categoryFilters');
            filterContainer.innerHTML = ''; // Clear static content

            // Map the simple lowercase categories to their preferred display names
            const displayMap = {
                'food': 'Pet Food',
                'toys': 'Toys & Games',
                'grooming': 'Grooming',
                'beds': 'Beds & Bedding',
                'accessories': 'Accessories',
                'health': 'Health & Care'
            };
            
            // Determine max price for the slider based on loaded data
            const maxPrice = Math.max(...productsData.map(p => p.price)) || 200;
            priceRange.max = Math.ceil(maxPrice / 10) * 10; // Round up to nearest 10
            priceRange.value = maxPrice; // Set default value to max
            document.querySelector('.price-display span:last-child').textContent = `$${priceRange.max}+`;
            priceValue.textContent = `$${priceRange.max}`;
            
            productCategories.forEach(category => {
                const displayName = displayMap[category] || category.charAt(0).toUpperCase() + category.slice(1);
                
                // Set 'Food' to be checked by default for initial view
                const isChecked = (category === 'food');
                
                const optionHtml = `
                    <label class="filter-option">
                        <input type="checkbox" class="filter-checkbox" value="${category}" ${isChecked ? 'checked' : ''}>
                        <span>${displayName}</span>
                    </label>
                `;
                filterContainer.insertAdjacentHTML('beforeend', optionHtml);
            });
            
            // Re-attach listeners to the new checkboxes
            document.querySelectorAll('#categoryFilters .filter-checkbox').forEach(cb => {
                 cb.addEventListener('change', filterProducts);
            });

            // Initial filtering after dynamic categories are set (to show only 'Food' items)
            filterProducts();
        });

        function showNotification(message, type) {
            const container = document.getElementById('notificationContainer');
            const notification = document.createElement('div');
            
            notification.className = 'notification';
            notification.style.background = type === 'success' ? 'var(--primary-green)' : '#EF4444';
            notification.textContent = message;
            
            container.appendChild(notification);
            
            setTimeout(() => {
                notification.style.animation = 'notificationSlideOut 0.3s ease-out forwards';
                setTimeout(() => container.removeChild(notification), 300);
            }, 3000);
        }
    </script>
</body>
</html>

