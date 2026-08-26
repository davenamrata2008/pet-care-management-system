<?php
session_start();

// ------------------------------------
// 1. SESSION & AUTH CHECK
// ------------------------------------
if (!isset($_SESSION['user_id']) || !isset($_SESSION['name'])) {
    header("Location: login.php");
    exit();
}

// If the cart is empty, redirect back to the cart page immediately.
// This is the primary server-side guard against empty checkouts.
if (empty($_SESSION['cart'])) {
    header("Location: cart.php?status=empty");
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['name'];
$cart = $_SESSION['cart'] ?? [];
$error = "";
$success = "";

// ------------------------------------
// 2. DB CONNECTION
// ------------------------------------
$host = "localhost";
$username_db = "root";
$password_db = "";
$database = "pet_care_db";

$conn = new mysqli($host, $username_db, $password_db, $database);
if ($conn->connect_error) {
    // We can't proceed if the DB is down.
    die("Database connection failed: " . $conn->connect_error);
}

// --- Helper Functions ---
function format_currency($amount) {
    return '₹' . number_format($amount, 2);
}

// ------------------------------------
// 3. CALCULATE TOTALS FROM SESSION
// ------------------------------------
$subtotal_amount = 0;
foreach ($cart as $item) {
    $subtotal_amount += $item['price'] * $item['quantity'];
}

$shipping_fee = $subtotal_amount > 0 ? 99.00 : 0;
$tax_rate = 0.18;
$tax_amount = $subtotal_amount * $tax_rate;
$grand_total = $subtotal_amount + $shipping_fee + $tax_amount;
$total_items_count = array_sum(array_column($cart, 'quantity'));

// ------------------------------------
// 4. HANDLE CHECKOUT SUBMISSION (POST)
// ------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    header('Content-Type: application/json');
    
    $conn->begin_transaction();
    
    try {
        // Step 1: Insert into the 'orders' table
        $sql_order = "INSERT INTO orders (user_id, total_amount, status) VALUES (?, ?, 'pending')";
        $stmt_order = $conn->prepare($sql_order);
        // Bind parameters: integer for user_id, double for grand_total
        $stmt_order->bind_param("id", $user_id, $grand_total);
        $stmt_order->execute();
        $order_id = $conn->insert_id;
        $stmt_order->close();

        // Step 2: Insert each cart item into the 'order_items' table
        $sql_item = "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)";
        $stmt_item = $conn->prepare($sql_item);
        
        // **SOLUTION**: Use item['id'] explicitly for the product ID.
        // This is more robust than relying on the array key.
        foreach ($cart as $item) {
            $stmt_item->bind_param("iiid", $order_id, $item['id'], $item['quantity'], $item['price']);
            $stmt_item->execute();
        }
        $stmt_item->close();

        // If all queries were successful, commit the transaction
        $conn->commit();
        
        // Clear the cart from the session
        $_SESSION['cart'] = [];
        
        // Send a success response back to the JavaScript
        echo json_encode([
            'status' => 'success',
            'order_id' => 'FEF' . date('Y') . $order_id
        ]);

    } catch (Exception $e) {
        // If any query fails, roll back the entire transaction
        $conn->rollback();
        
        // Send an error response back to the JavaScript
        echo json_encode([
            'status' => 'error',
            'message' => 'Failed to place order. Please try again. Error: ' . $e->getMessage()
        ]);
    }
    
    $conn->close();
    exit(); // Stop script execution after handling the POST request
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Checkout - FurEverFriends</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>

:root {
    --color-primary: #2E1A1A;
    --color-accent: #AE8E4E;
    --color-secondary: #9A7B3E;
    --color-background: #FAF9F6;
    --color-card-bg: #FFFFFF;
    --color-border: #E8E2D9;
    --color-text-light: #6B7280;
    --color-red: #DC2626;
    --color-red-light: #FEE2E2;
    --color-success: #AE8E4E;
    --color-success-light-bg: #FFF8E1;
    --primary-green: var(--color-accent); /* Mapping old green to Gold */
    --light-green: var(--color-background); /* Mapping light green to Cream */
    --dark-green: var(--color-secondary); /* Mapping dark green to Dark Gold */
    --dark-gray: var(--color-primary); /* Mapping dark gray to Espresso */
    --medium-gray: var(--color-text-light); /* Mapping medium gray to Neutral Gray */
    --light-gray: #F9FAFB;
    --white: #FFFFFF;
    --border-color: var(--color-border);
    --success-color: var(--color-accent);
    --warning: #F59E0B;
    --error: var(--color-red);
    --shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    --shadow-lg: 0 25px 50px rgba(0, 0, 0, 0.15);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    /* Converted green background to soft cream gradient */
    background: linear-gradient(135deg, var(--color-background) 0%, #F5F4F0 50%, #EFEBE4 100%);
    color: var(--dark-gray); /* Espresso */
    line-height: 1.6;
    min-height: 100vh;
}

/* Animated Background (Converted to Brown/Gold Pattern) */
.bg-pattern {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    opacity: 0.03;
    /* Gold-tinted pattern */
    background-image: radial-gradient(circle at 25px 25px, var(--color-accent) 2px, transparent 0);
    background-size: 50px 50px;
    animation: patternMove 20s linear infinite;
    pointer-events: none;
    z-index: 0;
}

@keyframes patternMove {
    0% { transform: translate(0, 0); }
    100% { transform: translate(50px, 50px); }
}

/* Header */
.header {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    border-bottom: 1px solid var(--color-border);
    padding: 1rem 0;
    position: sticky;
    top: 0;
    z-index: 100;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.header-container {
    max-width: 1200px;
    margin: 0 auto;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 2rem;
}

.logo {
    font-size: 1.5rem;
    font-weight: 800;
    color: var(--dark-gray); /* Espresso */
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.logo .paw {
    color: var(--primary-green); /* Antique Gold */
    font-size: 1.2rem;
}

.checkout-progress {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.progress-step {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    border-radius: 50px;
    font-size: 0.875rem;
    font-weight: 500;
    color: var(--medium-gray);
}

.progress-step.active {
    background: var(--light-green); /* Cream BG */
    color: var(--primary-green); /* Antique Gold Text */
}

.progress-step.completed {
    color: var(--success-color); /* Antique Gold */
}

.security-badge {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    background: var(--light-green); /* Cream BG */
    border-radius: 50px;
    color: var(--primary-green); /* Antique Gold Text */
    font-size: 0.875rem;
    font-weight: 500;
}

/* Main Container */
.main-container {
    max-width: 1200px;
    margin: 2rem auto;
    display: grid;
    grid-template-columns: 1fr 400px;
    gap: 3rem;
    padding: 0 2rem;
    position: relative;
    z-index: 1;
}

/* Checkout Form */
.checkout-form {
    background: var(--white);
    border-radius: 20px;
    box-shadow: var(--shadow);
    border: 1px solid var(--border);
    overflow: hidden;
}

.form-header {
    /* Gold Gradient Header */
    background: linear-gradient(135deg, var(--primary-green), var(--dark-green));
    color: var(--white);
    padding: 2rem;
    text-align: center;
}

.form-header h1 {
    font-size: 1.75rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
}

.form-header p {
    opacity: 0.9;
    font-size: 0.95rem;
}

.form-content {
    padding: 2rem;
}

.form-section {
    margin-bottom: 2.5rem;
}

.section-title {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--dark-gray); /* Espresso */
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.section-icon {
    width: 40px;
    height: 40px;
    background: var(--light-green); /* Cream BG */
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary-green); /* Antique Gold */
    font-size: 1rem;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.form-label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 500;
    color: var(--dark-gray); /* Espresso */
    font-size: 0.875rem;
}

.form-input, .form-select, .form-textarea {
    width: 100%;
    padding: 0.875rem 1rem;
    border: 2px solid var(--border-color);
    border-radius: 12px;
    background: var(--white);
    font-size: 0.95rem;
    color: var(--dark-gray); /* Espresso */
    transition: all 0.3s ease;
    font-family: inherit;
}

.form-input:focus, .form-select:focus, .form-textarea:focus {
    outline: none;
    border-color: var(--primary-green); /* Antique Gold Focus */
    box-shadow: 0 0 0 4px rgba(174, 142, 78, 0.2); /* Gold Tint Shadow */
    transform: translateY(-1px);
}

.form-input:valid {
    border-color: var(--success-color); /* Antique Gold Valid */
}

.form-textarea {
    resize: vertical;
    min-height: 100px;
}

.payment-options {
    display: grid;
    gap: 1rem;
}

.payment-option {
    border: 2px solid var(--border-color);
    border-radius: 12px;
    padding: 1rem;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 1rem;
    background: var(--white);
}

.payment-option:hover {
    border-color: var(--primary-green); /* Antique Gold Hover */
    background: var(--light-green); /* Cream BG */
}

.payment-option.selected {
    border-color: var(--primary-green); /* Antique Gold Selected */
    background: var(--light-green); /* Cream BG */
}

.payment-radio {
    width: 20px;
    height: 20px;
    border: 2px solid var(--border-color);
    border-radius: 50%;
    position: relative;
    transition: all 0.3s ease;
}

.payment-option.selected .payment-radio {
    border-color: var(--primary-green); /* Antique Gold */
}

.payment-option.selected .payment-radio::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 8px;
    height: 8px;
    background: var(--primary-green); /* Antique Gold */
    border-radius: 50%;
    transform: translate(-50%, -50%);
}

.payment-info {
    flex: 1;
}

.payment-title {
    font-weight: 600;
    color: var(--dark-gray); /* Espresso */
    margin-bottom: 0.25rem;
}

.payment-desc {
    font-size: 0.875rem;
    color: var(--medium-gray);
}

.payment-icon {
    font-size: 1.5rem;
    color: var(--primary-green); /* Antique Gold */
}

.place-order-section {
    border-top: 1px solid var(--border-color);
    padding-top: 2rem;
    text-align: center;
}

.place-order-btn {
    width: 100%;
    padding: 1.25rem 2rem;
    /* Gold Gradient Button */
    background: linear-gradient(135deg, var(--primary-green), var(--dark-green));
    color: var(--white);
    border: none;
    border-radius: 16px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
    /* Gold Shadow */
    box-shadow: 0 4px 15px rgba(174, 142, 78, 0.4);
}

.place-order-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.5s;
}

.place-order-btn:hover::before {
    left: 100%;
}

.place-order-btn:hover {
    transform: translateY(-2px);
    /* Deeper Gold Shadow */
    box-shadow: 0 8px 25px rgba(174, 142, 78, 0.5);
}

.place-order-btn:disabled {
    opacity: 0.7;
    cursor: not-allowed;
    transform: none !important;
}

/* Order Summary */
.order-summary {
    background: var(--white);
    border-radius: 20px;
    box-shadow: var(--shadow);
    border: 1px solid var(--border);
    height: fit-content;
    position: sticky;
    top: 140px;
}

.summary-header {
    /* Espresso Gradient Header */
    background: linear-gradient(135deg, var(--dark-gray), #374151);
    color: var(--white);
    padding: 1.5rem;
    border-radius: 20px 20px 0 0;
}

.summary-title {
    font-size: 1.25rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.items-count {
    font-size: 0.875rem;
    opacity: 0.9;
}

.summary-content {
    padding: 1.5rem;
}

.order-items {
    margin-bottom: 1.5rem;
    max-height: 300px;
    overflow-y: auto;
}

.order-item {
    display: flex;
    gap: 1rem;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid var(--border);
}

.order-item:last-child {
    border-bottom: none;
    margin-bottom: 0;
}

.item-image {
    width: 60px;
    height: 60px;
    object-fit: cover;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.item-info {
    flex: 1;
}

.item-name {
    font-weight: 600;
    color: var(--dark-gray); /* Espresso */
    margin-bottom: 0.25rem;
    font-size: 0.9rem;
}

.item-details {
    font-size: 0.8rem;
    color: var(--medium-gray);
    margin-bottom: 0.25rem;
}

.item-price {
    font-weight: 600;
    color: var(--primary-green); /* Antique Gold */
    font-size: 0.9rem;
}

.order-total {
    border-top: 1px solid var(--border);
    padding-top: 1.5rem;
}

.total-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem 0;
    font-size: 0.9rem;
}

.total-row.final {
    border-top: 1px solid var(--border);
    padding-top: 1rem;
    margin-top: 0.5rem;
    font-weight: 700;
    font-size: 1.1rem;
    color: var(--dark-gray); /* Espresso */
}

.savings-badge {
    background: var(--light-green); /* Cream BG */
    color: var(--primary-green); /* Antique Gold Text */
    padding: 0.25rem 0.5rem;
    border-radius: 6px;
    font-size: 0.75rem;
    font-weight: 600;
}

/* Modal */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(8px);
    justify-content: center;
    align-items: center;
    z-index: 2000;
    animation: modalFadeIn 0.3s ease-out;
}

@keyframes modalFadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.modal-content {
    background: var(--white);
    padding: 3rem;
    border-radius: 24px;
    text-align: center;
    max-width: 500px;
    width: 90%;
    box-shadow: var(--shadow-lg);
    animation: modalSlideIn 0.4s ease-out;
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

.modal-icon {
    width: 80px;
    height: 80px;
    background: var(--light-green); /* Cream BG */
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1.5rem;
    font-size: 2rem;
    color: var(--success-color); /* Antique Gold */
}

.modal h2 {
    font-size: 1.75rem;
    font-weight: 700;
    color: var(--dark-gray); /* Espresso */
    margin-bottom: 1rem;
}

.modal p {
    color: var(--medium-gray);
    margin-bottom: 1.5rem;
    line-height: 1.6;
}

#orderNumber {
    font-weight: 700;
    background: var(--light-gray);
    padding: 0.75rem 1.5rem;
    border-radius: 12px;
    display: inline-block;
    margin: 1rem 0 2rem;
    color: var(--dark-gray); /* Espresso */
    font-size: 1.1rem;
    border: 2px solid var(--border);
}

.modal-actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
}

.modal-btn {
    padding: 0.875rem 2rem;
    border: none;
    border-radius: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-block;
}

.modal-btn-primary {
    background: var(--primary-green); /* Antique Gold */
    color: var(--white);
}

.modal-btn-secondary {
    background: var(--light-gray);
    color: var(--dark-gray); /* Espresso */
}

.modal-btn:hover {
    transform: translateY(-2px);
}

/* Loading States */
.loading {
    display: inline-block;
    width: 20px;
    height: 20px;
    border: 2px solid rgba(255, 255, 255, 0.3);
    border-radius: 50%;
    border-top-color: var(--white);
    animation: spin 1s ease-in-out infinite;
    margin-right: 0.5rem;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Responsive Design */
@media (max-width: 1024px) {
    .main-container {
        grid-template-columns: 1fr;
        gap: 2rem;
    }

    .order-summary {
        position: static;
        order: -1;
    }
}

@media (max-width: 768px) {
    .main-container {
        padding: 0 1rem;
        margin: 1rem auto;
    }

    .header-container {
        padding: 0 1rem;
    }

    .checkout-progress {
        display: none;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .form-content {
        padding: 1.5rem;
    }

    .summary-content {
        padding: 1rem;
    }

    .modal-content {
        padding: 2rem;
    }
}

/* Input Validation Styles */
.form-input:invalid:not(:focus):not(:placeholder-shown) {
    border-color: var(--error);
}

.form-input:valid:not(:focus):not(:placeholder-shown) {
    border-color: var(--success-color); /* Antique Gold Success */
}

/* Smooth scrollbar */
.order-items::-webkit-scrollbar {
    width: 6px;
}

.order-items::-webkit-scrollbar-track {
    background: var(--light-gray);
    border-radius: 3px;
}

.order-items::-webkit-scrollbar-thumb {
    background: var(--border);
    border-radius: 3px;
}

.order-items::-webkit-scrollbar-thumb:hover {
    background: var(--medium-gray);
}

    </style>
</head>
<body>
    <div class="bg-pattern"></div>
    
    <header class="header">
        <div class="header-container">
            <a href="#" class="logo">
                <span class="paw">🐾</span>
                FurEverFriends
            </a>
            
            <div class="checkout-progress">
                <div class="progress-step completed">
                    <i class="fas fa-shopping-cart"></i>
                    Cart
                </div>
                <div class="progress-step active">
                    <i class="fas fa-credit-card"></i>
                    Checkout
                </div>
                <div class="progress-step">
                    <i class="fas fa-check-circle"></i>
                    Complete
                </div>
            </div>
            
            <div class="security-badge">
                <i class="fas fa-shield-alt"></i>
                Secure Checkout
            </div>
        </div>
    </header>

    <div class="main-container">
        <div class="checkout-form">
            <div class="form-header">
                <h1>Complete Your Order</h1>
                <p>Just a few more details to get your pet's favorites delivered</p>
            </div>

            <div class="form-content">
                <form id="checkoutForm" method="POST" action="checkout.php">
                    <div class="form-section">
                        <h2 class="section-title">
                            <div class="section-icon">
                                <i class="fas fa-shipping-fast"></i>
                            </div>
                            Delivery Information
                        </h2>
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label" for="firstName">First Name *</label>
                                <input type="text" id="firstName" name="first_name" class="form-input" placeholder="Enter first name" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="lastName">Last Name *</label>
                                <input type="text" id="lastName" name="last_name" class="form-input" placeholder="Enter last name" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="email">Email Address *</label>
                                <input type="email" id="email" name="email" class="form-input" placeholder="your@email.com" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="phone">Phone Number *</label>
                                <input type="tel" id="phone" name="phone" class="form-input" placeholder="+91 98765 43210" required>
                            </div>
                            <div class="form-group full-width">
                                <label class="form-label" for="address">Street Address *</label>
                                <input type="text" id="address" name="address" class="form-input" placeholder="House no., Street name, Area" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="city">City *</label>
                                <input type="text" id="city" name="city" class="form-input" placeholder="City" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="state">State *</label>
                                <input type="text" id="state" name="state" class="form-input" placeholder="State" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="pincode">PIN Code *</label>
                                <input type="text" id="pincode" name="pincode" class="form-input" placeholder="123456" required>
                            </div>
                            <div class="form-group full-width">
                                <label class="form-label" for="instructions">Delivery Instructions (Optional)</label>
                                <textarea id="instructions" name="instructions" class="form-textarea" placeholder="Any special instructions for delivery..."></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h2 class="section-title">
                            <div class="section-icon">
                                <i class="fas fa-credit-card"></i>
                            </div>
                            Payment Method
                        </h2>
                        <div class="payment-options">
                            <div class="payment-option selected" onclick="selectPayment(this)">
                                <div class="payment-radio"></div>
                                <div class="payment-info">
                                    <div class="payment-title">Cash on Delivery</div>
                                    <div class="payment-desc">Pay when your order arrives at your doorstep</div>
                                </div>
                                <div class="payment-icon">
                                    <i class="fas fa-money-bill-wave"></i>
                                </div>
                            </div>
                            <div class="payment-option" onclick="selectPayment(this)">
                                <div class="payment-radio"></div>
                                <div class="payment-info">
                                    <div class="payment-title">UPI Payment</div>
                                    <div class="payment-desc">Pay instantly using Google Pay, PhonePe, Paytm</div>
                                </div>
                                <div class="payment-icon">
                                    <i class="fab fa-google-pay"></i>
                                </div>
                            </div>
                            <div class="payment-option" onclick="selectPayment(this)">
                                <div class="payment-radio"></div>
                                <div class="payment-info">
                                    <div class="payment-title">Credit/Debit Card</div>
                                    <div class="payment-desc">Visa, Mastercard, RuPay accepted</div>
                                </div>
                                <div class="payment-icon">
                                    <i class="fas fa-credit-card"></i>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="payment" value="cod" id="selectedPayment">
                    </div>

                    <div class="place-order-section">
                        <button type="submit" class="place-order-btn" id="placeOrderBtn">
                            <i class="fas fa-lock"></i>
                            Confirm & Place Order Securely
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="order-summary">
            <div class="summary-header">
                <div class="summary-title">Order Summary</div>
                <div class="items-count"><?= $total_items_count ?> items in your cart</div>
            </div>

            <div class="summary-content">
                <div class="order-items" id="orderItems">
                    <?php foreach($cart as $item): ?>
                    <div class="order-item">
                        <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="item-image" onerror="this.src='https://via.placeholder.com/60x60/F3F4F6/6B7280?text=🐾'">
                        <div class="item-info">
                            <div class="item-name"><?= htmlspecialchars($item['name']) ?></div>
                            <div class="item-details">Quantity: <?= $item['quantity'] ?></div>
                            <div class="item-price"><?= format_currency($item['price'] * $item['quantity']) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="order-total">
                    <div class="total-row">
                        <span>Subtotal (<?= $total_items_count ?> items):</span>
                        <span><?= format_currency($subtotal_amount) ?></span>
                    </div>
                    <div class="total-row">
                        <span>Shipping & Handling:</span>
                        <span><?= format_currency($shipping_fee) ?></span>
                    </div>
                    <div class="total-row">
                        <span>Tax (GST 18%):</span>
                        <span><?= format_currency($tax_amount) ?></span>
                    </div>
                    <?php if ($subtotal_amount > 1000): ?>
                    <div class="total-row">
                        <span>Free Shipping Discount:</span>
                        <span class="savings-badge">-<?= format_currency(50) ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="total-row final">
                        <span>Total Amount:</span>
                        <span id="finalTotal"><?= format_currency($grand_total) ?></span>
                    </div>
                </div>

                <div style="margin-top: 1.5rem; padding: 1rem; background: var(--light-green); border-radius: 12px; text-align: center;">
                    <div style="font-size: 0.875rem; color: var(--primary-green); font-weight: 500;">
                        <i class="fas fa-truck"></i> Free delivery on orders above ₹1,500
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="successModal" class="modal">
        <div class="modal-content">
            <div class="modal-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h2>Order Placed Successfully!</h2>
            <p>Thank you for choosing FurEverFriends. Your order has been confirmed and we'll start preparing it right away.</p>
            <div id="orderNumber"></div>
            <div class="modal-actions">
                <a href="store.php" class="modal-btn modal-btn-secondary">Continue Shopping</a>
                <a href="my_orders.php" class="modal-btn modal-btn-primary">Track Order</a>
            </div>
        </div>
    </div>

    <script>
        // Payment method selection
        function selectPayment(element) {
            document.querySelectorAll('.payment-option').forEach(option => {
                option.classList.remove('selected');
            });
            element.classList.add('selected');
            
            const paymentMethods = {
                0: 'cod',
                1: 'upi', 
                2: 'card'
            };
            
            const index = Array.from(element.parentNode.children).indexOf(element);
            document.getElementById('selectedPayment').value = paymentMethods[index];
        }

        // Form validation and submission
        const checkoutForm = document.getElementById('checkoutForm');
        const placeOrderBtn = document.getElementById('placeOrderBtn');
        const originalBtnText = placeOrderBtn.innerHTML;

        // Real-time validation
        const requiredInputs = document.querySelectorAll('input[required]');
        requiredInputs.forEach(input => {
            input.addEventListener('blur', function() {
                validateField(this);
            });
            
            input.addEventListener('input', function() {
                if (this.classList.contains('error')) {
                    validateField(this);
                }
            });
        });

        function validateField(field) {
            const isValid = field.checkValidity();
            field.style.borderColor = isValid ? 'var(--success)' : 'var(--error)';
            return isValid;
        }

        function validateForm() {
            let isValid = true;
            requiredInputs.forEach(input => {
                if (!validateField(input)) {
                    isValid = false;
                }
            });
            return isValid;
        }

        // Phone number formatting
        document.getElementById('phone').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 10) value = value.substring(0, 10);
            e.target.value = value;
        });

        // PIN code formatting
        document.getElementById('pincode').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 6) value = value.substring(0, 6);
            e.target.value = value;
        });

        // Form submission
        checkoutForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (!validateForm()) {
                showNotification('Please fill in all required fields correctly', 'error');
                return;
            }
            
            placeOrderBtn.innerHTML = '<span class="loading"></span> Processing Order...';
            placeOrderBtn.disabled = true;

            const formData = new FormData(checkoutForm);
            
            fetch('checkout.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.status === 'success') {
                    document.getElementById('orderNumber').textContent = `Order #${data.order_id}`;
                    document.getElementById('successModal').style.display = 'flex';
                    
                    // Confetti effect
                    createConfetti();
                } else {
                    throw new Error(data.message || 'Order placement failed');
                }
            })
            .catch((error) => {
                console.error('Checkout Error:', error);
                showNotification(error.message, 'error');
                placeOrderBtn.innerHTML = originalBtnText;
                placeOrderBtn.disabled = false;
            });
        });

        // Notification system
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: ${type === 'success' ? 'var(--success)' : type === 'error' ? 'var(--error)' : 'var(--primary-green)'};
                color: white;
                padding: 1rem 1.5rem;
                border-radius: 12px;
                font-weight: 600;
                z-index: 3000;
                animation: slideInRight 0.3s ease-out;
                box-shadow: var(--shadow);
                max-width: 350px;
            `;
            notification.textContent = message;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.animation = 'slideOutRight 0.3s ease-out forwards';
                setTimeout(() => {
                    if (notification.parentNode) {
                        document.body.removeChild(notification);
                    }
                }, 300);
            }, 4000);
        }

        // Add notification animations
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
        `;
        document.head.appendChild(notificationStyle);

        // Confetti effect for successful order
        function createConfetti() {
            const colors = ['#059669', '#10B981', '#34D399', '#6EE7B7', '#A7F3D0'];
            const confettiCount = 100;
            
            for (let i = 0; i < confettiCount; i++) {
                createConfettiPiece(colors[Math.floor(Math.random() * colors.length)]);
            }
        }

        function createConfettiPiece(color) {
            const confetti = document.createElement('div');
            confetti.style.cssText = `
                position: fixed;
                width: 10px;
                height: 10px;
                background: ${color};
                left: ${Math.random() * 100}vw;
                top: -10px;
                z-index: 3000;
                animation: confettiFall ${Math.random() * 2 + 3}s linear forwards;
                transform: rotate(${Math.random() * 360}deg);
            `;
            
            document.body.appendChild(confetti);
            
            setTimeout(() => {
                if (confetti.parentNode) {
                    document.body.removeChild(confetti);
                }
            }, 5000);
        }

        // Add confetti animation
        const confettiStyle = document.createElement('style');
        confettiStyle.textContent = `
            @keyframes confettiFall {
                to {
                    transform: translateY(100vh) rotate(720deg);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(confettiStyle);

        // Auto-fill demo data (remove in production)
        function fillDemoData() {
            document.getElementById('firstName').value = 'John';
            document.getElementById('lastName').value = 'Doe';
            document.getElementById('email').value = 'john.doe@example.com';
            document.getElementById('phone').value = '9876543210';
            document.getElementById('address').value = '123 Pet Street, Green Valley';
            document.getElementById('city').value = 'Mumbai';
            document.getElementById('state').value = 'Maharashtra';
            document.getElementById('pincode').value = '400001';
        }

        // Uncomment below line for demo purposes
        // fillDemoData();

        // Close modal when clicking outside
        document.getElementById('successModal').addEventListener('click', function(e) {
            if (e.target === this) {
                this.style.display = 'none';
            }
        });

        // Smooth scroll to form errors
        function scrollToError() {
            const firstError = document.querySelector('input:invalid, select:invalid');
            if (firstError) {
                firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                firstError.focus();
            }
        }

        // Add subtle animations on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.animation = 'fadeInUp 0.6s ease-out forwards';
                }
            });
        }, observerOptions);

        document.querySelectorAll('.form-section').forEach(section => {
            observer.observe(section);
        });

        // Add fade in animation
        const fadeStyle = document.createElement('style');
        fadeStyle.textContent = `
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
        `;
        document.head.appendChild(fadeStyle);
    </script>
</body>
</html>