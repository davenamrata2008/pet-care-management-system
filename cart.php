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
$cart = $_SESSION['cart'] ?? [];
$error = "";
$success = "";

// --- Helper Functions ---
function format_currency_php($amount) {
    return '$' . number_format($amount, 2); 
}

// ------------------------------------
// 3. AJAX HANDLERS (Update Quantity / Remove Item)
// ------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    $item_id = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
    
    if (!$item_id || !isset($_SESSION['cart'][$item_id])) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid item in cart.']);
        exit;
    }

    $response = ['status' => 'error', 'message' => 'Invalid action specified.'];

    switch ($action) {
        case 'update_qty':
            $quantity_change = filter_input(INPUT_POST, 'quantity_change', FILTER_VALIDATE_INT);
            $current_qty = $_SESSION['cart'][$item_id]['quantity'];
            $new_qty = $current_qty + $quantity_change;

            if ($new_qty <= 0) {
                // If quantity drops to 0 or less, treat as removal
                unset($_SESSION['cart'][$item_id]);
                $response = ['status' => 'success', 'message' => 'Item removed.', 'action' => 'removed'];
            } elseif ($new_qty > 10) { 
                 $response = ['status' => 'error', 'message' => 'Maximum quantity limit reached (10).'];
            } else {
                $_SESSION['cart'][$item_id]['quantity'] = $new_qty;
                $response = ['status' => 'success', 'message' => 'Quantity updated.', 'action' => 'updated', 'new_qty' => $new_qty];
            }
            break;

        case 'remove_item':
            unset($_SESSION['cart'][$item_id]);
            $response = ['status' => 'success', 'message' => 'Item removed.', 'action' => 'removed'];
            break;
    }
    
    // Recalculate totals for the frontend response after any change
    $subtotal_amount = 0;
    foreach ($_SESSION['cart'] as $item) {
        $subtotal_amount += $item['price'] * $item['quantity'];
    }
    $tax_rate = 0.18; 
    $shipping_fee = $subtotal_amount > 0 ? 5.00 : 0;
    $tax_amount = $subtotal_amount * $tax_rate;
    $grand_total = $subtotal_amount + $shipping_fee + $tax_amount;

    // Attach updated totals to every successful response for the JS to use
    if($response['status'] === 'success') {
        $response['totals'] = [
            'subtotal' => format_currency_php($subtotal_amount),
            'tax' => format_currency_php($tax_amount),
            'shipping' => format_currency_php($shipping_fee),
            'grand_total' => format_currency_php($grand_total),
            'total_items' => array_sum(array_column($_SESSION['cart'], 'quantity'))
        ];
    }
    
    echo json_encode($response);
    exit;
}

// ------------------------------------
// 4. PREPARE INITIAL DATA FOR PAGE LOAD
// ------------------------------------
$subtotal_amount = 0;
foreach ($cart as $item) {
    $subtotal_amount += $item['price'] * $item['quantity'];
}

$shipping_fee = $subtotal_amount > 0 ? 5.00 : 0;
$tax_rate = 0.18; 
$tax_amount = $subtotal_amount * $tax_rate;
$grand_total = $subtotal_amount + $shipping_fee + $tax_amount;
$total_items_count = array_sum(array_column($cart, 'quantity'));

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Shopping Cart - FurEverFriends</title>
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
    
    /* Mapped Variables (New Block) */
    --primary-accent: var(--color-accent); /* Gold */
    --dark-accent: var(--color-secondary); /* Dark Gold */
    --light-accent-bg: var(--color-background); /* Cream/Bone White */
    --pastel-bg: #F5F4F0; /* Lighter Cream */
    --off-white: #FEFEFE;
    --cream: var(--color-background);
    --dark-text: var(--color-primary); /* Espresso */
    --medium-text: var(--color-text-light); 
    --light-bg: #F9FAFB;
    --border-line: var(--color-border);
    --white: #FFFFFF;
    --red-accent: var(--color-red);
    --orange-accent: #F59E0B;
    
    /* Existing Mappings from previous step (ensured consistency) */
    --primary-green: var(--color-accent); 
    --light-green: var(--color-background); 
    --dark-green: var(--color-secondary); 
    --dark-gray: var(--color-primary); 
    --medium-gray: var(--color-text-light); 
    --light-gray: #F9FAFB;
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
    font-family: 'SF Pro Display', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    /* Soft Cream background */
    background: linear-gradient(135deg, var(--cream) 0%, var(--off-white) 100%);
    color: var(--dark-text); /* Espresso */
    line-height: 1.6;
    min-height: 100vh;
}

/* Header */
.header {
    background: var(--white);
    backdrop-filter: blur(20px);
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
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
    justify-content: space-between;
}

.logo {
    font-size: 1.8rem;
    font-weight: 800;
    color: var(--dark-text); /* Espresso */
    text-decoration: none;
}

.logo .accent {
    color: var(--primary-green); /* Antique Gold */
}

/* --- Checkout Progress & Security Badge --- */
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
/* ------------------------------------------- */

.main-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 2rem;
}

.page-header {
    margin-bottom: 2rem;
}

.page-title {
    font-size: 2.5rem;
    font-weight: 800;
}

.cart-layout {
    display: grid;
    grid-template-columns: 1fr 400px;
    gap: 2rem;
    align-items: flex-start;
}

.cart-items-section, .cart-summary {
    background: var(--white);
    border-radius: 20px;
    padding: 2rem;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid var(--border);
}

.cart-summary {
    position: sticky;
    top: 120px;
}

.section-title {
    font-size: 1.3rem;
    font-weight: 700;
    margin-bottom: 1.5rem;
}

.cart-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1.5rem 0;
    border-bottom: 1px solid var(--border);
}

.item-image {
    width: 80px;
    height: 80px;
    border-radius: 12px;
    object-fit: cover;
}
    
.item-details { flex: 1; }
.item-name { font-size: 1.1rem; font-weight: 600; }
.qty-btn { 
    width: 32px; 
    height: 32px; 
    border: none; 
    cursor: pointer; 
    /* Button Style */
    background: var(--light-gray);
    color: var(--dark-text);
    border-radius: 8px;
    transition: all 0.2s;
}
.qty-btn:hover {
    background: var(--color-accent);
    color: var(--white);
}

.qty-display { width: 40px; text-align: center; }

.remove-btn { 
    background: var(--red-accent); 
    color: white; 
    border: none; 
    cursor: pointer; 
    padding: 8px;
    border-radius: 8px;
    transition: all 0.2s;
}
.remove-btn:hover {
    background: #A31818;
}
    
.empty-cart { text-align: center; padding: 3rem 0; }
    
.summary-row { display: flex; justify-content: space-between; padding: 0.75rem 0; }
.total-value { color: var(--primary-green); font-size: 1.5rem; } /* Antique Gold */
    
.btn { 
    padding: 16px 24px; 
    border: none; 
    border-radius: 12px; 
    font-weight: 600; 
    cursor: pointer; 
    text-decoration: none; 
    text-align: center; 
    display: block; 
}

.btn-primary { 
    /* Gold Gradient */
    background: linear-gradient(135deg, var(--primary-green) 0%, var(--dark-accent) 100%); 
    color: var(--white); 
    box-shadow: 0 4px 15px rgba(174, 142, 78, 0.4);
    transition: all 0.3s;
}
.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(174, 142, 78, 0.5);
}

@media (max-width: 1024px) {
    .cart-layout {
        grid-template-columns: 1fr;
    }
    .cart-summary {
        position: static;
        order: -1;
    }
}
@media (max-width: 768px) {
    .item-image {
        width: 60px;
        height: 60px;
    }
    .item-name {
        font-size: 1rem;
    }
    .total-value {
        font-size: 1.3rem;
    }
    .btn {
        padding: 12px 18px;
    }
}</style>

</head>
<body>
    <header class="header">
        <div class="header-container">
            <a href="store.php" class="logo">
                <span class="accent">Fur</span>EverFriends
            </a>
            <a href="store.php" class="btn btn-secondary">Continue Shopping</a>
        </div>
    </header>

    <div class="main-container">
        <div class="page-header">
            <h1 class="page-title">My Shopping Cart</h1>
        </div>

        <div class="cart-layout">
            <div class="cart-items-section">
                <h2 class="section-title">
                    Cart Items 
                    <span class="items-count" id="itemsCountHeader"><?= $total_items_count ?> items</span>
                </h2>

                <div id="cartItemsContainer">
                    <?php if (empty($cart)): ?>
                        <div class="empty-cart" id="emptyCartView">
                            <h3>Your cart is empty.</h3>
                        </div>
                    <?php else: ?>
                        <?php foreach ($cart as $id => $item): ?>
                            <div class="cart-item" data-id="<?= $id ?>" data-price="<?= $item['price'] ?>">
                                <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="item-image">
                                <div class="item-details">
                                    <h3 class="item-name"><?= htmlspecialchars($item['name']) ?></h3>
                                    <p class="item-price"><?= format_currency_php($item['price']) ?> each</p>
                                </div>
                                <div class="quantity-controls">
                                    <button class="qty-btn" onclick="updateQuantity(<?= $id ?>, -1)">−</button>
                                    <span class="qty-display" id="qty-<?= $id ?>"><?= $item['quantity'] ?></span>
                                    <button class="qty-btn" onclick="updateQuantity(<?= $id ?>, 1)">+</button>
                                </div>
                                <div class="item-subtotal" id="subtotal-<?= $id ?>"><?= format_currency_php($item['price'] * $item['quantity']) ?></div>
                                <button class="remove-btn" onclick="removeItem(<?= $id ?>)">×</button>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="cart-summary" id="cartSummaryView" <?= empty($cart) ? 'style="display:none;"' : '' ?>>
                <h3 class="section-title">Order Summary</h3>
                <div class="summary-row">
                    <span>Subtotal:</span>
                    <span id="subtotalAmount"><?= format_currency_php($subtotal_amount) ?></span>
                </div>
                <div class="summary-row">
                    <span>Shipping:</span>
                    <span id="shippingAmount"><?= format_currency_php($shipping_fee) ?></span>
                </div>
                <div class="summary-row">
                    <span>Tax (18%):</span>
                    <span id="taxAmount"><?= format_currency_php($tax_amount) ?></span>
                </div>
                <div class="summary-row" style="border-top: 1px solid var(--border); font-weight: bold;">
                    <span>Total:</span>
                    <span class="total-value" id="totalAmount"><?= format_currency_php($grand_total) ?></span>
                </div>
                <a href="<?= empty($cart) ? '#' : 'checkout.php' ?>" 
                 class="btn btn-primary <?= empty($cart) ? 'disabled' : '' ?>" 
                style="margin-top: 1rem; <?= empty($cart) ? 'background-color: #ccc; cursor: not-allowed; pointer-events: none;' : '' ?>">
                     Proceed to Checkout
</a>
            </div>
        </div>
    </div>

    <script>
        // Your existing frontend JavaScript remains unchanged.
        // This script will now correctly interact with the fixed PHP backend.
        
        // Helper to format currency on the client-side
        function formatCurrency(amount) {
            return '$' + parseFloat(amount).toFixed(2);
        }

        async function sendCartUpdateRequest(itemId, quantityChange, action) {
            const formData = new URLSearchParams();
            formData.append('action', action);
            formData.append('item_id', itemId);
            if(quantityChange !== null) {
                formData.append('quantity_change', quantityChange);
            }
            
            try {
                const response = await fetch('cart.php', {
                    method: 'POST',
                    body: formData
                });
                return await response.json();
            } catch (error) {
                console.error('Request failed:', error);
                alert('Error updating cart. Please check your connection.');
                return null;
            }
        }

        async function updateQuantity(itemId, change) {
            const data = await sendCartUpdateRequest(itemId, change, 'update_qty');

            if(data && data.status === 'success') {
                if (data.action === 'removed') {
                    // If server removed the item, remove it from the view
                    document.querySelector(`.cart-item[data-id='${itemId}']`).remove();
                } else {
                    // Update quantity display
                    document.getElementById(`qty-${itemId}`).textContent = data.new_qty;
                    // Recalculate and update subtotal for the item
                    const price = parseFloat(document.querySelector(`.cart-item[data-id='${itemId}']`).dataset.price);
                    document.getElementById(`subtotal-${itemId}`).textContent = formatCurrency(price * data.new_qty);
                }
                // Update the order summary with totals from the server
                updateSummary(data.totals);
            } else if (data) {
                alert(data.message); // Show error message from server
            }
        }

        async function removeItem(itemId) {
            if (!confirm('Are you sure you want to remove this item?')) return;

            const data = await sendCartUpdateRequest(itemId, null, 'remove_item');

            if(data && data.status === 'success') {
                document.querySelector(`.cart-item[data-id='${itemId}']`).remove();
                updateSummary(data.totals);
            } else if (data) {
                alert(data.message);
            }
        }

        function updateSummary(totals) {
            document.getElementById('subtotalAmount').textContent = totals.subtotal;
            document.getElementById('shippingAmount').textContent = totals.shipping;
            document.getElementById('taxAmount').textContent = totals.tax;
            document.getElementById('totalAmount').textContent = totals.grand_total;
            document.getElementById('itemsCountHeader').textContent = `${totals.total_items} items`;

            // Hide summary and show empty message if cart is empty
            const cartIsEmpty = totals.total_items === 0;
            document.getElementById('cartSummaryView').style.display = cartIsEmpty ? 'none' : 'block';
            if(cartIsEmpty) {
                document.getElementById('cartItemsContainer').innerHTML = '<div class="empty-cart"><h3>Your cart is empty.</h3></div>';
            }
        }
    </script>
</body>
</html>

