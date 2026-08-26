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
$orders = [];
$error = "";

// ------------------------------------
// 2. DB CONNECTION
// ------------------------------------
$host = "localhost";
$username_db = "root";
$password_db = "";
$database = "pet_care_db";

$conn = new mysqli($host, $username_db, $password_db, $database);
if ($conn->connect_error) {
    $error = "Database connection failed: " . $conn->connect_error;
}

// --- Helper Function ---
function format_currency($amount) {
    return '₹' . number_format($amount, 2);
}

// ------------------------------------
// 3. FETCH USER'S ORDERS FROM DATABASE
// ------------------------------------
if (empty($error)) {
    // This query is designed to be secure and efficient.
    // It fetches all orders for the current user and joins them with the
    // order items and product details in a single database call.
    $sql = "
        SELECT 
            o.order_id, 
            o.total_amount, 
            o.status, 
            o.created_at,
            oi.quantity,
            oi.price AS item_price,
            p.name AS product_name,
            p.image_url AS product_image
        FROM orders AS o
        JOIN order_items AS oi ON o.order_id = oi.order_id
        JOIN products AS p ON oi.product_id = p.id
        WHERE o.user_id = ?
        ORDER BY o.created_at DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result) {
        // Group the results by order_id, since one order can have multiple items
        while ($row = $result->fetch_assoc()) {
            $order_id = $row['order_id'];
            
            // If this is the first time we see this order_id, create the main order entry
            if (!isset($orders[$order_id])) {
                $orders[$order_id] = [
                    'id' => $order_id,
                    'total_amount' => $row['total_amount'],
                    'status' => $row['status'],
                    'created_at' => $row['created_at'],
                    'items' => []
                ];
            }
            
            // Add the current item to this order
            $orders[$order_id]['items'][] = [
                'name' => $row['product_name'],
                'image' => $row['product_image'],
                'quantity' => $row['quantity'],
                'price' => $row['item_price']
            ];
        }
    } else {
        $error = "Could not fetch your orders. " . $conn->error;
    }
    $stmt->close();
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - FurEverFriends</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

:root {
    /* Primary Brown Colors */
    --primary-brown: #2E1A1A;
    --secondary-brown: #4A3428;
    
    /* Gold Accents */
    --gold: #C9A961;
    --gold-light: #D4AF37;
    
    /* Cream Backgrounds */
    --cream: #FAF9F6;
    --cream-dark: #F5F3EF;
    
    /* Black & Grays */
    --black: #000000;
    --dark-gray: #1A1A1A;
    --medium-gray: #6B7280;
    --light-gray: #E5E0DB;
    --border: #D9D4CF;
    --white: #FFFFFF;
    
    /* Status Colors */
    --blue-accent: #3B82F6;
    --orange-accent: #F59E0B;
    --red-accent: #EF4444;
    --purple-accent: #8B5CF6;
}

body {
    font-family: 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
    background: linear-gradient(135deg, var(--cream) 0%, var(--cream-dark) 100%);
    color: var(--primary-brown);
    line-height: 1.6;
    min-height: 100vh;
}

/* Header */
.header {
    background: var(--white);
    backdrop-filter: blur(20px);
    box-shadow: 0 2px 10px rgba(46, 26, 26, 0.1);
    padding: 0;
    position: sticky;
    top: 0;
    z-index: 1000;
    border-bottom: 1px solid var(--border);
}

.header-container {
    max-width: 1400px;
    margin: 0 auto;
    display: flex;
    align-items: center;
    padding: 1rem 2rem;
    gap: 2rem;
}

.logo {
    font-size: 1.8rem;
    font-weight: 800;
    color: var(--primary-brown);
    text-decoration: none;
    transition: transform 0.3s ease;
}

.logo .accent {
    color: var(--gold);
}

.logo:hover {
    transform: scale(1.05);
}

.nav-links {
    display: flex;
    gap: 1.5rem;
    list-style: none;
    margin-left: auto;
}

.nav-link {
    text-decoration: none;
    color: var(--medium-gray);
    font-weight: 500;
    padding: 0.5rem 1rem;
    border-radius: 8px;
    transition: all 0.3s ease;
    white-space: nowrap;
}

.nav-link:hover {
    color: var(--primary-brown);
    background: var(--cream-dark);
}

.nav-link.active {
    color: var(--gold);
    background: var(--cream);
    font-weight: 600;
}

.header-actions {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.user-menu {
    background: var(--cream-dark);
    color: var(--primary-brown);
    padding: 8px 16px;
    border-radius: 20px;
    border: none;
    cursor: pointer;
    font-weight: 500;
    transition: all 0.3s ease;
    white-space: nowrap;
}

.user-menu:hover {
    background: var(--light-gray);
}

/* Breadcrumb */
.breadcrumb-section {
    background: var(--white);
    border-bottom: 1px solid var(--border);
}

.breadcrumb-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 1rem 2rem;
}

.breadcrumb {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--medium-gray);
    font-size: 0.9rem;
}

.breadcrumb-item {
    color: var(--medium-gray);
    text-decoration: none;
    transition: color 0.3s ease;
}

.breadcrumb-item:hover {
    color: var(--gold);
}

.breadcrumb-item.active {
    color: var(--gold);
    font-weight: 600;
}

.breadcrumb-separator {
    color: var(--border);
}

/* Main Container */
.main-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 2rem;
    min-height: calc(100vh - 160px);
}

.page-header {
    margin-bottom: 2rem;
}

.page-title {
    font-size: 2.5rem;
    font-weight: 800;
    color: var(--primary-brown);
    margin-bottom: 0.5rem;
}

.page-subtitle {
    color: var(--medium-gray);
    font-size: 1.1rem;
}

/* Filters */
.filters-section {
    margin-bottom: 2rem;
}

.filters-container {
    display: flex;
    gap: 1rem;
    align-items: center;
    flex-wrap: wrap;
}

.filter-label {
    font-weight: 600;
    color: var(--primary-brown);
    margin-right: 0.5rem;
}

.filter-btn {
    padding: 8px 16px;
    border: 2px solid var(--border);
    background: var(--white);
    color: var(--medium-gray);
    border-radius: 20px;
    cursor: pointer;
    transition: all 0.3s ease;
    font-weight: 500;
    font-size: 0.9rem;
}

.filter-btn:hover {
    border-color: var(--gold);
    color: var(--gold);
}

.filter-btn.active {
    background: var(--gold);
    border-color: var(--gold);
    color: var(--white);
}

.results-count {
    margin-left: auto;
    color: var(--medium-gray);
    font-size: 0.9rem;
}

/* Orders Grid */
.orders-grid {
    display: grid;
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.order-card {
    background: var(--white);
    border-radius: 16px;
    padding: 2rem;
    box-shadow: 0 4px 20px rgba(46, 26, 26, 0.08);
    border: 1px solid var(--border);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.order-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--gold) 0%, var(--gold-light) 100%);
}

.order-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 40px rgba(46, 26, 26, 0.15);
}

.order-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1.5rem;
}

.order-info {
    flex: 1;
}

.order-number {
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--primary-brown);
    margin-bottom: 0.25rem;
}

.order-date {
    color: var(--medium-gray);
    font-size: 0.9rem;
}

.order-meta {
    text-align: right;
}

.order-total {
    font-size: 1.3rem;
    font-weight: 700;
    color: var(--gold);
    margin-bottom: 0.5rem;
}

.order-status {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-pending {
    background: #FEF3C7;
    color: #D97706;
}

.status-processing {
    background: #DBEAFE;
    color: #2563EB;
}

.status-shipped {
    background: #E0E7FF;
    color: #7C3AED;
}

.status-delivered {
    background: #F5F3EF;
    color: var(--gold);
}

.status-cancelled {
    background: #FEE2E2;
    color: #DC2626;
}

.order-items {
    margin-bottom: 1.5rem;
}

.items-header {
    font-weight: 600;
    color: var(--primary-brown);
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.items-count-badge {
    background: var(--cream-dark);
    color: var(--secondary-brown);
    padding: 2px 8px;
    border-radius: 10px;
    font-size: 0.75rem;
    font-weight: 600;
}

.order-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 0.75rem 0;
    border-bottom: 1px solid var(--border);
}

.order-item:last-child {
    border-bottom: none;
}

.item-image {
    width: 50px;
    height: 50px;
    border-radius: 8px;
    object-fit: cover;
    box-shadow: 0 2px 8px rgba(46, 26, 26, 0.1);
}

.item-details {
    flex: 1;
}

.item-name {
    font-weight: 600;
    color: var(--primary-brown);
    margin-bottom: 0.25rem;
    font-size: 0.95rem;
}

.item-quantity {
    color: var(--medium-gray);
    font-size: 0.85rem;
}

.item-price {
    font-weight: 600;
    color: var(--secondary-brown);
    font-size: 0.95rem;
}

.order-actions {
    display: flex;
    gap: 0.75rem;
    justify-content: flex-end;
    flex-wrap: wrap;
}

.btn {
    padding: 10px 20px;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    font-size: 0.9rem;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-block;
    text-align: center;
}

.btn-primary {
    background: var(--gold);
    color: var(--white);
}

.btn-primary:hover {
    background: var(--gold-light);
    transform: translateY(-1px);
}

.btn-secondary {
    background: var(--cream-dark);
    color: var(--primary-brown);
    border: 1px solid var(--border);
}

.btn-secondary:hover {
    background: var(--light-gray);
    transform: translateY(-1px);
}

.btn-outline {
    background: transparent;
    color: var(--gold);
    border: 2px solid var(--gold);
}

.btn-outline:hover {
    background: var(--gold);
    color: var(--white);
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 4rem 2rem;
}

.empty-icon {
    font-size: 4rem;
    margin-bottom: 1.5rem;
    opacity: 0.5;
}

.empty-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--primary-brown);
    margin-bottom: 0.5rem;
}

.empty-message {
    color: var(--medium-gray);
    font-size: 1.1rem;
    margin-bottom: 2rem;
}
    </style>
</head>
<body>
    <header class="header">
        <div class="header-container">
            <a href="index.php" class="logo">
                <span class="accent">Fur</span>EverFriends
            </a>
            
            <nav class="nav-links">
                <a href="dashboard.php" class="nav-link">Dashboard</a>
                <a href="my_orders.php" class="nav-link active">My Orders</a>
                <a href="profile.php" class="nav-link">Profile</a>
            </nav>

            <div class="header-actions">
                <button class="user-menu"><?php echo htmlspecialchars($username); ?></button>
            </div>
        </div>
    </header>

    <div class="main-container">
        <div class="page-header">
            <h1 class="page-title">My Orders</h1>
            <p class="page-subtitle">View all your past and current orders</p>
        </div>

        <div class="filters-section">
            <div class="filters-container">
                <span class="filter-label">Filter by:</span>
                <button class="filter-btn active" data-filter="all">All Orders</button>
                <button class="filter-btn" data-filter="pending">Pending</button>
                <button class="filter-btn" data-filter="shipped">Shipped</button>
                <button class="filter-btn" data-filter="delivered">Delivered</button>
                <span class="results-count" id="resultsCount">Showing <?php echo count($orders); ?> orders</span>
            </div>
        </div>

        <div class="orders-grid" id="ordersGrid">
            <?php if (!empty($error)): ?>
                <div class="empty-state">
                    <div class="empty-icon">⚠️</div>
                    <h2 class="empty-title">An Error Occurred</h2>
                    <p class="empty-message"><?php echo htmlspecialchars($error); ?></p>
                </div>
            <?php elseif (empty($orders)): ?>
                <div class="empty-state">
                    <div class="empty-icon">📦</div>
                    <h2 class="empty-title">No Orders Yet!</h2>
                    <p class="empty-message">It looks like you haven't placed any orders. Let's change that!</p>
                    <a href="store.php" class="btn btn-primary">Shop Now</a>
                </div>
            <?php else: ?>
                <?php foreach ($orders as $order): ?>
                    <div class="order-card" data-status="<?php echo htmlspecialchars($order['status']); ?>" data-id="FEF<?php echo $order['id']; ?>">
                        <div class="order-header">
                            <div class="order-info">
                                <div class="order-number">#FEF<?php echo htmlspecialchars($order['id']); ?></div>
                                <div class="order-date"><?php echo date('F j, Y', strtotime($order['created_at'])); ?></div>
                            </div>
                            <div class="order-meta">
                                <div class="order-total"><?php echo format_currency($order['total_amount']); ?></div>
                                <span class="order-status status-<?php echo htmlspecialchars(strtolower($order['status'])); ?>"><?php echo htmlspecialchars(ucfirst($order['status'])); ?></span>
                            </div>
                        </div>
                        
                        <div class="order-items">
                            <div class="items-header">
                                Items <span class="items-count-badge"><?php echo count($order['items']); ?> items</span>
                            </div>
                            <?php foreach ($order['items'] as $item): ?>
                                <div class="order-item">
                                    <img src="<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="item-image">
                                    <div class="item-details">
                                        <div class="item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                                        <div class="item-quantity">Quantity: <?php echo $item['quantity']; ?></div>
                                    </div>
                                    <div class="item-price"><?php echo format_currency($item['price']); ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="order-actions">
                            <button class="btn btn-primary">View Details</button>
                            <button class="btn btn-secondary">Reorder</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Your existing frontend JavaScript for filtering and modals
        // will now work with the dynamically generated content.
        document.addEventListener('DOMContentLoaded', function() {
            const filterButtons = document.querySelectorAll('.filter-btn');
            const orderCards = document.querySelectorAll('.order-card');
            const resultsCount = document.getElementById('resultsCount');

            filterButtons.forEach(button => {
                button.addEventListener('click', function() {
                    // Update active button
                    filterButtons.forEach(btn => btn.classList.remove('active'));
                    this.classList.add('active');

                    const filter = this.dataset.filter;
                    let visibleCount = 0;

                    orderCards.forEach(card => {
                        if (filter === 'all' || card.dataset.status === filter) {
                            card.style.display = 'block';
                            visibleCount++;
                        } else {
                            card.style.display = 'none';
                        }
                    });

                    resultsCount.textContent = `Showing ${visibleCount} order(s)`;
                });
            });
        });
    </script>
</body>
</html>

