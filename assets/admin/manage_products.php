<?php
// Start the session to manage admin login status
session_start();

// Check if admin is logged in (redirect to login page if not)
if (!isset($_SESSION['admin_id'])) {
    // NOTE: Assuming your admin login page is named 'admin_login.php'
    header("Location: admin_login.php"); 
    exit();
}

// Display-only values for the shared topbar/profile chip (matches admin_dashboard.php's UI; no auth/session logic changed)
$admin_username = $_SESSION['admin_username'] ?? 'Admin';
$profile_initials = strtoupper(substr($admin_username, 0, 1) . substr(strstr($admin_username, ' '), 1, 1));
if (strlen(trim($profile_initials)) < 2) {
    $profile_initials = strtoupper(substr($admin_username, 0, 2));
}

// Database connection details
$host = "localhost";
$username = "root";
$password = "";
$database = "pet_care_db";

// Establish database connection
$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$message = "";
$message_type = "";

// Helper function to convert 'active'/'inactive' status string to the database's is_visible integer (1/0)
function statusToIsVisible($status) {
    return (strtolower($status) == 'active') ? 1 : 0;
}

// Helper function to convert the database's is_visible integer (1/0) to the frontend's status string ('active'/'inactive')
function isVisibleToStatus($is_visible) {
    return ($is_visible == 1) ? 'active' : 'inactive';
}

// Existing store assets are referenced from the project root, so the same
// value saved here can be rendered directly by store.php.
$product_asset_dir = dirname(__DIR__) . '/images';
$product_asset_images = [];
foreach (glob($product_asset_dir . '/*') ?: [] as $asset_file) {
    if (is_file($asset_file)) {
        $product_asset_images[] = 'assets/images/' . basename($asset_file);
    }
}
sort($product_asset_images, SORT_NATURAL | SORT_FLAG_CASE);

function adminProductImageSrc($image_reference) {
    $image_reference = trim((string)$image_reference);
    if ($image_reference === '') {
        return '';
    }
    return preg_match('#^https?://#i', $image_reference) ? $image_reference : '../../' . ltrim($image_reference, '/');
}

// --- PRODUCT CRUD OPERATIONS ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        // Sanitize and validate common fields
        $name = isset($_POST['product_name']) ? mysqli_real_escape_string($conn, $_POST['product_name']) : '';
        $category = isset($_POST['category']) ? mysqli_real_escape_string($conn, $_POST['category']) : '';
        $price = isset($_POST['price']) ? floatval($_POST['price']) : 0.0;
        $stock = isset($_POST['stock']) ? intval($_POST['stock']) : 0;
        $description = isset($_POST['description']) ? mysqli_real_escape_string($conn, $_POST['description']) : '';
        $status = isset($_POST['status']) ? $_POST['status'] : 'inactive';
        $is_visible = statusToIsVisible($status);
        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        
        $stmt = null;
        
        // --- START IMAGE UPLOAD/HANDLING LOGIC (FINAL CONFIRMED FIX) ---
        $upload_dir = dirname(__DIR__, 2) . "/uploads/products/";
        $upload_url_prefix = "uploads/products/";
        $new_image_uploaded = false;
        $image_url = '';

        // 1. Retrieve the existing image_url from the DB if editing. (MOST RELIABLE SOURCE)
        // We use this value as the fallback if no NEW file is uploaded.
        if ($action == 'edit' && $product_id > 0) {
            $current_url_query = "SELECT COALESCE(NULLIF(image_url, ''), image_path) AS image_url FROM products WHERE id = ?";
            $current_url_stmt = mysqli_prepare($conn, $current_url_query);
            mysqli_stmt_bind_param($current_url_stmt, "i", $product_id);
            mysqli_stmt_execute($current_url_stmt);
            $current_url_result = mysqli_stmt_get_result($current_url_stmt);
            $current_url_row = mysqli_fetch_assoc($current_url_result);
            
            // Set $image_url to the DB value, ensuring the current image link is retained
            if ($current_url_row && !empty($current_url_row['image_url'])) {
                $image_url = $current_url_row['image_url'];
            }
        } else {
            if (isset($_POST['image_url']) && !empty($_POST['image_url'])) {
                $image_url = mysqli_real_escape_string($conn, $_POST['image_url']);
            }
        }

        // Prefer one of the existing project assets when the admin selects it.
        $selected_asset = $_POST['image_asset'] ?? '';
        if ($selected_asset !== '' && in_array($selected_asset, $product_asset_images, true)) {
            $image_url = $selected_asset;
        }
        
        // 2. Check for new file upload (CRUCIAL OVERRIDE)
        // This process overrides the DB-fetched URL only if a new file is successfully moved.
        if (isset($_FILES['imageFile']) && $_FILES['imageFile']['error'] === UPLOAD_ERR_OK) {
            $file_tmp_name = $_FILES['imageFile']['tmp_name'];
            $file_name = basename($_FILES['imageFile']['name']);
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'jfif', 'webp'];

            if (in_array($file_ext, $allowed_ext)) {
                // Generate a unique file name
                $new_file_name = uniqid('prod_', true) . '.' . $file_ext;
                $upload_path = $upload_dir . $new_file_name;

                // Ensure directory exists
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                if (move_uploaded_file($file_tmp_name, $upload_path)) {
                    // Success! Update the image URL to the new file path/URL
                    $image_url = $upload_url_prefix . $new_file_name;
                    $new_image_uploaded = true;
                } else {
                    $message = "Error uploading file to server. Check folder permissions.";
                    $message_type = "error";
                }
            } else {
                $message = "Invalid file type. Only JPG, JPEG, PNG, GIF allowed.";
                $message_type = "error";
            }
        }
        
        // Final safety check: If DB lookup failed and no new file was uploaded, use the hidden field as last resort.
        if (!$new_image_uploaded && empty($image_url) && isset($_POST['image_url']) && !empty($_POST['image_url'])) {
             $image_url = mysqli_real_escape_string($conn, $_POST['image_url']);
        }


        // --- END IMAGE UPLOAD/HANDLING LOGIC (FINAL CONFIRMED FIX) ---

        if ($action == 'add') {
            if ($image_url === '') {
                $message = "Select an existing product image or upload an image before saving.";
                $message_type = "error";
            } else {
            // INSERT query uses DB column names: name, category, price, stock_quantity, description, is_visible, image_path, image_url
            $query = "INSERT INTO products (name, category, price, stock_quantity, description, is_visible, image_path, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $query);
            $image_path = $image_url;
            // Types: s, s, d, i, s, i, s (image_path), s (image_url)
            mysqli_stmt_bind_param($stmt, "ssdisiss", $name, $category, $price, $stock, $description, $is_visible, $image_path, $image_url);
            
            if (mysqli_stmt_execute($stmt)) {
                $message = "Product added successfully! 🎉";
                $message_type = "success";
            } else {
                $message = "Error adding product: " . mysqli_error($conn);
                $message_type = "error";
            }
            }
        } elseif ($action == 'edit' && $product_id > 0) {
            // Update query uses $image_url
            $query = "UPDATE products SET name=?, category=?, price=?, stock_quantity=?, description=?, is_visible=?, image_path=?, image_url=? WHERE id=?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "ssdisissi", $name, $category, $price, $stock, $description, $is_visible, $image_url, $image_url, $product_id);
            
            if (mysqli_stmt_execute($stmt)) {
                $message = "Product updated successfully! ✏️";
                $message_type = "success";
            } else {
                $message = "Error updating product: " . mysqli_error($conn);
                $message_type = "error";
            }
        } elseif ($action == 'delete' && $product_id > 0) {
            // DELETE query uses DB primary key: id
            $query = "DELETE FROM products WHERE id=?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "i", $product_id);
            
            if (mysqli_stmt_execute($stmt)) {
                $message = "Product deleted successfully! 🗑️";
                $message_type = "success";
            } else {
                $message = "Error deleting product: " . mysqli_error($conn);
                $message_type = "error";
            }
        }
        
        // Redirect logic ensures success message or error message is shown correctly.
        if (isset($stmt) && mysqli_stmt_affected_rows($stmt) >= 0 || $message_type == "error") {
            $current_url = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
            header("Location: " . $current_url . "?msg=" . urlencode($message) . "&type=" . $message_type);
            exit();
        }
    }
}

// Handle GET messages after redirect
if (isset($_GET['msg']) && isset($_GET['type'])) {
    $message = htmlspecialchars($_GET['msg']);
    $message_type = htmlspecialchars($_GET['type']);
    
    // CRITICAL FIX FOR REPEATED MESSAGE: Remove message params from URL after displaying once.
    echo "<script>
            window.onload = function() {
                if (window.history.replaceState) {
                    const url = new URL(window.location.href);
                    url.searchParams.delete('msg');
                    url.searchParams.delete('type');
                    window.history.replaceState({path: url.href}, '', url.href);
                }
            };
          </script>";
}

// --- DATA FETCHING & FILTERING ---
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$category_filter = isset($_GET['category']) ? mysqli_real_escape_string($conn, $_GET['category']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

// Use aliases in SELECT to match frontend expectations
$query = "SELECT id AS product_id, name AS product_name, description, price, category, stock_quantity AS stock, COALESCE(NULLIF(image_url, ''), image_path) AS image_url, is_visible FROM products WHERE 1=1";

// 1. Search Filter (by product name)
if (!empty($search)) {
    $query .= " AND name LIKE '%$search%'";
}

// 2. Category Filter (ucfirst handles frontend lowercase option values)
if (!empty($category_filter)) {
    $query .= " AND category LIKE '" . mysqli_real_escape_string($conn, ucfirst($category_filter)) . "'";
}

// 3. Status Filter
if ($status_filter === 'active') {
    $query .= " AND is_visible = 1 AND stock_quantity > 0";
} elseif ($status_filter === 'inactive') {
    $query .= " AND is_visible = 0 AND stock_quantity > 0";
} elseif ($status_filter === 'out-of-stock') {
    $query .= " AND stock_quantity = 0";
}

// 4. Sorting
$order_clause = "ORDER BY id DESC"; // Default: newest
switch ($sort_by) {
    case 'oldest':
        $order_clause = "ORDER BY id ASC";
        break;
    case 'price-low':
        $order_clause = "ORDER BY price ASC";
        break;
    case 'price-high':
        $order_clause = "ORDER BY price DESC";
        break;
    case 'stock-low':
        $order_clause = "ORDER BY stock_quantity ASC";
        break;
    default:
        $order_clause = "ORDER BY id DESC";
        break;
}
$query .= " " . $order_clause;

$result = mysqli_query($conn, $query);

// Check if the result is valid
if ($result === false) {
    die("Database query failed: " . mysqli_error($conn));
}

// Fetch and process products, converting is_visible back to 'status' for frontend
$products = [];
while ($row = mysqli_fetch_assoc($result)) {
    // Add a 'status' key for the frontend HTML/JS using the converted value
    $row['status'] = isVisibleToStatus($row['is_visible']);
    
    // Override status to 'out-of-stock' if stock is 0 (regardless of is_visible)
    if ($row['stock'] <= 0) {
        $row['status'] = 'out-of-stock';
    }
    
    $products[] = $row;
}

// Close connection
mysqli_close($conn);

// Pass PHP variables to a JavaScript block for the frontend to use
$products_json = json_encode($products);
$filter_values_json = json_encode([
    'search' => $search,
    'category' => $category_filter,
    'status' => $status_filter,
    'sort' => $sort_by
]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Products - FurEverFriends Admin</title>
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

    .search-bar .nav-emoji-icon { font-size: 1rem; }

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

    .icon-btn .badge {
        position: absolute; top: -3px; right: -3px;
        background: var(--danger);
        width: 11px; height: 11px; border-radius: 50%;
        border: 2px solid var(--white);
        box-shadow: 0 0 0 1px rgba(239,68,68,0.25);
    }

    .admin-dropdown { position: relative; cursor: pointer; }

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
    .profile-chip .caret { font-size: 0.6rem; opacity: 0.7; }

    .dropdown-menu {
        position: absolute;
        top: calc(100% + 12px);
        right: 0;
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-hover);
        min-width: 200px;
        padding: 0.5rem;
        display: none;
        z-index: 1200;
        animation: slideDown 0.22s ease;
    }

    @keyframes slideDown {
        from { opacity: 0; transform: translateY(-8px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .dropdown-menu.active { display: block; }

    .dropdown-item {
        padding: 0.7rem 0.9rem;
        color: var(--ink);
        display: flex;
        align-items: center;
        gap: 0.7rem;
        border-radius: 12px;
        font-size: 0.85rem;
        font-weight: 500;
        transition: all 0.2s ease;
        cursor: pointer;
    }
    .dropdown-item:hover { background: var(--purple-50); color: var(--purple-600); }
    .dropdown-item:last-child { color: var(--danger); }

    /* ================= CONTENT ================= */
    .content { padding: 2rem 2.2rem 3rem; }

    .page-title-section {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.6rem;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .page-title {
        font-size: 1.6rem;
        font-weight: 700;
        color: var(--ink);
        display: flex;
        align-items: center;
        gap: 0.6rem;
    }

    .page-subtitle {
        color: var(--ink-soft);
        font-size: 0.85rem;
        margin-top: 0.25rem;
    }

    .add-product-btn {
        background: var(--brand-gradient);
        color: white;
        border: none;
        padding: 0.85rem 1.6rem;
        border-radius: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.25s ease;
        display: flex;
        align-items: center;
        gap: 0.6rem;
        font-size: 0.9rem;
        box-shadow: 0 10px 20px rgba(124, 58, 237, 0.28);
    }

    .add-product-btn:hover {
        filter: brightness(1.08);
        box-shadow: 0 12px 24px rgba(124,58,237,0.32);
    }

    /* Filter Section */
    .filter-section {
        background: var(--card);
        padding: 1.6rem;
        border-radius: var(--radius-lg);
        border: 1px solid var(--border);
        box-shadow: var(--shadow-soft);
        margin-bottom: 1.6rem;
    }

    .filter-grid {
        display: grid;
        grid-template-columns: 2fr 1fr 1fr 1fr auto;
        gap: 1rem;
        align-items: end;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }

    .filter-label {
        font-size: 0.72rem;
        font-weight: 600;
        color: var(--ink-soft);
        text-transform: uppercase;
        letter-spacing: 0.06em;
    }

    .search-input, .filter-select {
        padding: 0.75rem 1rem;
        border: 1px solid var(--border);
        border-radius: 12px;
        font-size: 0.88rem;
        font-family: 'Poppins', sans-serif;
        transition: all 0.25s ease;
        background: var(--purple-50);
        color: var(--ink);
    }

    .search-input:focus, .filter-select:focus {
        outline: none;
        border-color: var(--purple-500);
        box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.18);
        background: var(--white);
    }

    .apply-filter-btn {
        background: var(--brand-gradient);
        color: white;
        border: none;
        padding: 0.75rem 1.4rem;
        border-radius: 12px;
        cursor: pointer;
        font-weight: 600;
        font-size: 0.88rem;
        transition: all 0.25s ease;
    }

    .apply-filter-btn:hover {
        filter: brightness(1.08);
        box-shadow: 0 10px 20px rgba(124,58,237,0.28);
    }

    /* Bulk Actions Bar */
    .bulk-actions-bar {
        background: var(--brand-gradient);
        color: white;
        padding: 0.9rem 1.6rem;
        border-radius: var(--radius-lg);
        margin-bottom: 1.4rem;
        display: none;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 10px 20px rgba(124, 58, 237, 0.28);
        animation: slideDown 0.3s ease;
        font-size: 0.88rem;
    }

    .bulk-actions-bar.active { display: flex; flex-wrap: wrap; gap: 0.8rem; }

    .bulk-actions-buttons { display: flex; gap: 0.7rem; flex-wrap: wrap; }

    .bulk-btn {
        background: rgba(255,255,255,0.18);
        color: white;
        border: 1px solid rgba(255,255,255,0.3);
        padding: 0.55rem 1.1rem;
        border-radius: 10px;
        cursor: pointer;
        font-weight: 600;
        font-size: 0.82rem;
        transition: all 0.25s ease;
    }
    .bulk-btn:hover { background: rgba(255,255,255,0.3); }

    /* Products Table */
    .table-container {
        background: var(--card);
        border-radius: var(--radius-lg);
        border: 1px solid var(--border);
        box-shadow: var(--shadow-soft);
        overflow: hidden;
    }

    .products-table { width: 100%; border-collapse: collapse; }

    .products-table thead { background: var(--purple-50); }

    .products-table th {
        padding: 1rem;
        text-align: left;
        font-weight: 700;
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: var(--ink-soft);
    }

    .products-table th input[type="checkbox"],
    .product-checkbox { cursor: pointer; width: 17px; height: 17px; accent-color: var(--purple-600); }

    .products-table td {
        padding: 1rem;
        border-bottom: 1px solid var(--border);
        vertical-align: middle;
    }

    .products-table tbody tr { transition: all 0.2s ease; cursor: pointer; }

    .products-table tbody tr:hover { background: var(--purple-50); }

    .product-img-container {
        position: relative;
        width: 54px;
        height: 54px;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: var(--shadow-soft);
        cursor: pointer;
        transition: transform 0.25s ease;
    }
    .product-img-container:hover { transform: scale(1.08); }

    .product-img { width: 100%; height: 100%; object-fit: cover; }

    .product-name { font-weight: 600; color: var(--ink); font-size: 0.9rem; }

    .product-category {
        display: inline-block;
        padding: 0.3rem 0.75rem;
        background: var(--purple-50);
        color: var(--purple-600);
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 600;
    }

    .product-price { font-weight: 700; color: var(--ink); font-size: 1rem; }

    .stock-indicator { font-weight: 600; font-size: 0.88rem; }
    .stock-low { color: var(--danger); }
    .stock-medium { color: var(--warning); }
    .stock-good { color: var(--success); }

    .status-badge {
        padding: 0.35rem 0.9rem;
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 600;
        display: inline-block;
    }

    .status-active { background: rgba(16,185,129,0.12); color: #067A55; }
    .status-inactive { background: rgba(239,68,68,0.1); color: #C53030; }
    .status-out-of-stock { background: rgba(109,106,142,0.12); color: var(--ink-soft); }

    .action-buttons { display: flex; gap: 0.45rem; }

    .action-btn {
        width: 34px; height: 34px;
        border: none;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.25s ease;
        display: flex; align-items: center; justify-content: center;
        font-size: 0.95rem;
    }
    .action-btn:hover { transform: translateY(-2px) scale(1.05); }

    .view-btn { background: var(--purple-50); color: var(--purple-600); }
    .edit-btn { background: linear-gradient(135deg, var(--purple-500), var(--purple-600)); color: white; }
    .delete-btn { background: linear-gradient(135deg, #F87171, var(--danger)); color: white; }

    /* Pagination */
    .pagination {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 0.5rem;
        padding: 1.6rem;
    }

    .page-btn {
        padding: 0.5rem 0.9rem;
        border: 1px solid var(--border);
        background: var(--white);
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.25s ease;
        font-weight: 600;
        font-size: 0.85rem;
        color: var(--ink-soft);
    }
    .page-btn:hover, .page-btn.active {
        background: var(--brand-gradient);
        color: white;
        border-color: transparent;
    }

    /* Modal */
    .modal-overlay {
        position: fixed;
        top: 0; left: 0;
        width: 100%; height: 100%;
        background: rgba(36, 31, 66, 0.55);
        backdrop-filter: blur(6px);
        display: none;
        justify-content: center;
        align-items: center;
        z-index: 2000;
        animation: fadeIn 0.25s ease;
    }
    .modal-overlay.active { display: flex; }

    .modal-content {
        background: var(--white);
        border-radius: var(--radius-lg);
        width: 90%;
        max-width: 640px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: var(--shadow-hover);
        animation: modalSlide 0.3s ease;
    }

    @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
    @keyframes modalSlide {
        from { opacity: 0; transform: translateY(-30px) scale(0.96); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }

    .modal-header {
        background: var(--brand-gradient);
        color: white;
        padding: 1.6rem 1.8rem;
        border-radius: var(--radius-lg) var(--radius-lg) 0 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .modal-title { font-size: 1.3rem; font-weight: 700; }

    .modal-close {
        background: rgba(255,255,255,0.2);
        border: none;
        color: white;
        width: 36px; height: 36px;
        border-radius: 50%;
        cursor: pointer;
        font-size: 1.3rem;
        transition: all 0.25s ease;
        display: flex; align-items: center; justify-content: center;
    }
    .modal-close:hover { background: rgba(255,255,255,0.32); transform: rotate(90deg); }

    .modal-body { padding: 1.8rem; }

    .form-group { margin-bottom: 1.3rem; }

    .form-label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 600;
        color: var(--ink);
        font-size: 0.85rem;
    }

    .form-input, .form-textarea, .form-select {
        width: 100%;
        padding: 0.75rem 1rem;
        border: 1px solid var(--border);
        border-radius: 12px;
        font-size: 0.9rem;
        font-family: 'Poppins', sans-serif;
        transition: all 0.25s ease;
        background: var(--purple-50);
        color: var(--ink);
    }

    .form-input:focus, .form-textarea:focus, .form-select:focus {
        outline: none;
        border-color: var(--purple-500);
        box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.18);
        background: var(--white);
    }

    .form-textarea { min-height: 110px; resize: vertical; }

    .image-upload {
        border: 2px dashed var(--border);
        border-radius: var(--radius-md);
        padding: 1.8rem;
        text-align: center;
        cursor: pointer;
        transition: all 0.25s ease;
        background: var(--purple-50);
    }
    .image-upload:hover { border-color: var(--purple-500); background: var(--purple-100); }

    .modal-footer {
        padding: 1.3rem 1.8rem;
        border-top: 1px solid var(--border);
        display: flex;
        gap: 0.8rem;
        justify-content: flex-end;
    }

    .btn-cancel {
        background: var(--purple-50);
        color: var(--ink-soft);
        border: 1px solid var(--border);
        padding: 0.75rem 1.5rem;
        border-radius: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.25s ease;
        font-size: 0.88rem;
    }
    .btn-cancel:hover { background: var(--purple-100); }

    .btn-save {
        background: var(--brand-gradient);
        color: white;
        border: none;
        padding: 0.75rem 1.5rem;
        border-radius: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.25s ease;
        font-size: 0.88rem;
        box-shadow: 0 10px 20px rgba(124,58,237,0.28);
    }
    .btn-save:hover { filter: brightness(1.08); box-shadow: 0 12px 24px rgba(124,58,237,0.32); }

    /* Toast Notification */
    .toast {
        position: fixed;
        top: calc(var(--topbar-h) + 20px);
        right: 30px;
        padding: 1rem 1.5rem;
        border-radius: var(--radius-md);
        color: white;
        font-weight: 600;
        font-size: 0.88rem;
        z-index: 3000;
        animation: toastSlide 0.35s ease;
        box-shadow: var(--shadow-hover);
        display: none;
    }
    .toast.active { display: block; }

    @keyframes toastSlide {
        from { opacity: 0; transform: translateX(100px); }
        to { opacity: 1; transform: translateX(0); }
    }

    .toast-success { background: linear-gradient(135deg, var(--success), #059669); }
    .toast-error { background: linear-gradient(135deg, #F87171, var(--danger)); }

    /* Modal Content Styling for View Details */
    .detail-row {
        padding: 0.5rem 0;
        border-bottom: 1px dashed var(--border);
        display: flex;
        justify-content: space-between;
        font-size: 0.9rem;
    }
    .detail-row strong { color: var(--ink-soft); width: 120px; display: inline-block; }
    .detail-row span { font-weight: 600; }
    .item-price { font-weight: 600; color: var(--success); }

    /* Responsive */
    @media (max-width: 1200px) {
        .sidebar { display: none; }
        .main-wrap { margin-left: 0; }
        .filter-grid { grid-template-columns: 1fr; }
    }

    @media (max-width: 768px) {
        .content { padding: 1.2rem; }
        .topbar { padding: 0 1.2rem; }
        .page-title-section { flex-direction: column; align-items: flex-start; gap: 0.8rem; }
        .search-bar { width: 100%; }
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
            <a href="manage_products.php" class="nav-item active"><span class="nav-emoji">🛒</span><span>Manage Products</span></a>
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
                <input type="text" placeholder="Search users, pets, bookings...">
            </div>
            <div class="topbar-right">
                <div class="icon-btn" title="Notifications">
                    <span class="nav-emoji-icon">🔔</span>
                    <span class="badge"></span>
                </div>

                <div class="admin-dropdown" onclick="toggleDropdown()">
                    <div class="profile-chip">
                        <div class="profile-avatar"><?php echo htmlspecialchars($profile_initials); ?></div>
                        <div>
                            <div class="p-name"><?php echo htmlspecialchars($admin_username); ?></div>
                            <div class="p-role">Administrator</div>
                        </div>
                        <span class="nav-emoji-icon caret">🔽</span>
                    </div>
                    <div class="dropdown-menu" id="dropdownMenu">
                        <div class="dropdown-item">👤 My Profile</div>
                        <div class="dropdown-item">⚙️ Settings</div>
                        <div class="dropdown-item">🚪 Logout</div>
                    </div>
                </div>
            </div>
        </header>

        <main class="content">
            <div class="page-title-section">
                <div>
                    <div class="page-title">🛒 Manage Products</div>
                    <div class="page-subtitle">View, add, edit, and manage all your pet products</div>
                </div>
                <button class="add-product-btn" onclick="openModal('add')">
                    ➕ Add New Product
                </button>
            </div>

            <div class="filter-section">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label class="filter-label">🔍 Search Products</label>
                        <input type="text" class="search-input" placeholder="Search by product name..." id="searchInput" value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">📂 Category</label>
                        <select class="filter-select" id="categoryFilter">
                            <option value="">All Categories</option>
                            <option value="food" <?php echo $category_filter == 'food' ? 'selected' : ''; ?>>Pet Food</option>
                            <option value="toys" <?php echo $category_filter == 'toys' ? 'selected' : ''; ?>>Toys & Play</option>
                            <option value="grooming" <?php echo $category_filter == 'grooming' ? 'selected' : ''; ?>>Grooming</option>
                            <option value="accessories" <?php echo $category_filter == 'accessories' ? 'selected' : ''; ?>>Accessories</option>
                            <option value="health" <?php echo $category_filter == 'health' ? 'selected' : ''; ?>>Health & Care</option>
                            <option value="beds" <?php echo $category_filter == 'beds' ? 'selected' : ''; ?>>Beds</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">📊 Status</label>
                        <select class="filter-select" id="statusFilter">
                            <option value="">All Status</option>
                            <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            <option value="out-of-stock" <?php echo $status_filter == 'out-of-stock' ? 'selected' : ''; ?>>Out of Stock</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">⚡ Sort By</label>
                        <select class="filter-select" id="sortFilter">
                            <option value="newest" <?php echo $sort_by == 'newest' ? 'selected' : ''; ?>>Newest First</option>
                            <option value="oldest" <?php echo $sort_by == 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                            <option value="price-low" <?php echo $sort_by == 'price-low' ? 'selected' : ''; ?>>Price: Low to High</option>
                            <option value="price-high" <?php echo $sort_by == 'price-high' ? 'selected' : ''; ?>>Price: High to Low</option>
                            <option value="stock-low" <?php echo $sort_by == 'stock-low' ? 'selected' : ''; ?>>Stock: Low to High</option>
                        </select>
                    </div>
                    <button class="apply-filter-btn" onclick="applyFilters()">Apply</button>
                </div>
            </div>

            <div class="bulk-actions-bar" id="bulkActionsBar">
                <div>
                    <strong id="selectedCount">0</strong> products selected
                </div>
                <div class="bulk-actions-buttons">
                    <button class="bulk-btn" onclick="bulkDelete()">🗑️ Delete Selected</button>
                    <button class="bulk-btn" onclick="bulkActivate()">✅ Activate</button>
                    <button class="bulk-btn" onclick="bulkDeactivate()">❌ Deactivate</button>
                    <button class="bulk-btn" onclick="deselectAll()">Clear Selection</button>
                </div>
            </div>

            <div class="table-container">
                <table class="products-table">
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="selectAll" onclick="toggleSelectAll()"></th>
                            <th>Image</th>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="productsTableBody">
                        <?php if (empty($products)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 3rem; color: var(--ink-soft); font-size: 1rem;">
                                    No products found matching your criteria.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($products as $product): 
                                // Determine stock indicator class
                                $stock_class = 'stock-good';
                                if ($product['stock'] <= 0) {
                                    $stock_class = 'stock-low';
                                } elseif ($product['stock'] < 20) {
                                    $stock_class = 'stock-medium';
                                }
                                
                                // Determine status badge class
                                $status_class = 'status-' . $product['status'];
                                $display_status = str_replace('-', ' ', ucfirst($product['status']));
                            ?>
                                <tr>
                                    <td><input type="checkbox" class="product-checkbox" data-product-id="<?php echo $product['product_id']; ?>" onchange="updateBulkActions()"></td>
                                    <td>
                                        <div class="product-img-container">
                                            <?php $admin_image_src = adminProductImageSrc($product['image_url']); ?>
                                            <?php if ($admin_image_src !== ''): ?>
                                                <img src="<?php echo htmlspecialchars($admin_image_src); ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>" class="product-img">
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td><div class="product-name"><?php echo htmlspecialchars($product['product_name']); ?></div></td>
                                    <td><span class="product-category"><?php echo htmlspecialchars($product['category']); ?></span></td>
                                    <td><div class="product-price">$<?php echo number_format($product['price'], 2); ?></div></td>
                                    <td>
                                        <span class="stock-indicator <?php echo $stock_class; ?>">
                                            <?php echo $product['stock']; ?>
                                        </span>
                                    </td>
                                    <td><span class="status-badge <?php echo $status_class; ?>"><?php echo $display_status; ?></span></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="action-btn view-btn" onclick='viewProduct(<?php echo json_encode($product); ?>)' title="View">👁️</button>
                                            <button class="action-btn edit-btn" onclick='editProduct(<?php echo json_encode($product); ?>)' title="Edit">✏️</button>
                                            <button class="action-btn delete-btn" onclick="deleteProduct(<?php echo $product['product_id']; ?>)" title="Delete">🗑️</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <div class="pagination">
                    <button class="page-btn">◀</button>
                    <button class="page-btn active">1</button>
                    <button class="page-btn">2</button>
                    <button class="page-btn">3</button>
                    <button class="page-btn">▶</button>
                </div>
            </div>

            <p class="footer-note" style="text-align:center; margin-top:2rem; font-size:0.78rem; color:var(--ink-soft);">🐾 &copy; <?php echo date('Y'); ?> FurEverFriends Admin Panel. All rights reserved.</p>
        </main>
    </div>

    <div class="modal-overlay" id="productModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="modalTitle">Add New Product</h2>
                <button class="modal-close" onclick="closeModal()">×</button>
            </div>
            <div class="modal-body">
                <form id="productForm" method="POST" action="manage_products.php" enctype="multipart/form-data">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="product_id" id="productId">
                    <input type="hidden" name="image_url" id="productImageUrl">
                    
                    <div class="form-group">
                        <label class="form-label">Product Name *</label>
                        <input type="text" name="product_name" id="productName" class="form-input" placeholder="Enter product name" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Category *</label>
                        <select name="category" id="productCategory" class="form-select" required>
                            <option value="">Select Category</option>
                            <option value="Food">Pet Food</option>
                            <option value="Toys">Toys & Play</option>
                            <option value="Grooming">Grooming</option>
                            <option value="Accessories">Accessories</option>
                            <option value="Health">Health & Care</option>
                            <option value="Beds">Beds</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="productDescription" class="form-textarea" placeholder="Enter product description"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Price ($) *</label>
                        <input type="number" name="price" id="productPrice" class="form-input" placeholder="0.00" step="0.01" required min="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Stock Quantity *</label>
                        <input type="number" name="stock" id="productStock" class="form-input" placeholder="0" required min="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status *</label>
                        <select name="status" id="productStatus" class="form-select" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="form-group" id="imageUploadGroup">
                        <label class="form-label">Use an Existing Product Image</label>
                        <select name="image_asset" id="productImageAsset" class="form-select">
                            <option value="">Keep the current image / choose another option</option>
                            <?php foreach ($product_asset_images as $asset_image): ?>
                                <option value="<?php echo htmlspecialchars($asset_image); ?>"><?php echo htmlspecialchars(basename($asset_image)); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label class="form-label" style="margin-top: 1rem;">Or Upload a New Image</label>
                        <div class="image-upload">
                            <p>📷 Click to upload image or drag and drop</p>
                            <p style="font-size: 0.8rem; color: var(--ink-soft); margin-top: 0.5rem;">PNG, JPG, GIF, JFIF or WEBP up to 10MB</p>
                            <input type="file" id="imageFile" name="imageFile" style="display: none;">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn-cancel" onclick="closeModal()">Cancel</button>
                <button class="btn-save" onclick="document.getElementById('productForm').submit()">Save Product</button>
            </div>
        </div>
    </div>

    <div class="toast toast-<?php echo htmlspecialchars($message_type); ?> <?php echo $message ? 'active' : ''; ?>" id="toast">
        <?php echo htmlspecialchars($message); ?>
    </div>
    <script>
        // PHP products data passed to JS
        const productsData = <?php echo $products_json; ?>;
        const filterValues = <?php echo $filter_values_json; ?>;

        // Toggle Dropdown Menu
        function toggleDropdown() {
            const dropdown = document.getElementById('dropdownMenu');
            dropdown.classList.toggle('active');
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.querySelector('.admin-dropdown');
            if (!dropdown.contains(event.target)) {
                document.getElementById('dropdownMenu').classList.remove('active');
            }
        });

        // Get empty form body for reset
        let defaultFormBody = '';
        document.addEventListener('DOMContentLoaded', function() {
            // Wait for DOM to load before capturing the initial form structure
            defaultFormBody = document.getElementById('productForm').innerHTML; 
            // Also ensure the event handler is attached initially
            attachImageUploadHandler();
        });


        // Function to re-attach the click handler
        function attachImageUploadHandler() {
            const uploadArea = document.querySelector('.image-upload');
            if (uploadArea) {
                uploadArea.onclick = function() {
                    document.getElementById('imageFile').click();
                };
            }
        }


        // Reset Modal Form Content
        function resetModalForm(mode) {
            document.getElementById('productForm').innerHTML = defaultFormBody;
            document.getElementById('modalTitle').textContent = mode === 'add' ? 'Add New Product' : 'Edit Product';
            document.getElementById('formAction').value = mode;
            
            // Restore modal footer buttons
            document.querySelector('.modal-footer').innerHTML = `
                <button class="btn-cancel" onclick="closeModal()">Cancel</button>
                <button class="btn-save" onclick="document.getElementById('productForm').submit()">Save Product</button>
            `;
            
            // Re-attach the click handler after resetting HTML
            attachImageUploadHandler();
        }

        // Open Modal
        function openModal(mode) {
            resetModalForm(mode);
            document.getElementById('productModal').classList.add('active');
        }

        // Close Modal
        function closeModal() {
            document.getElementById('productModal').classList.remove('active');
            // Reset form for next use
            resetModalForm('add');
        }

        // FIXED: View Product - Displays details using SweetAlert for better UI experience
        function viewProduct(product) {
            Swal.fire({
                title: `<span style="color:#B8763D;">${product.product_name}</span>`,
                html: `
                    <div style="text-align: center; margin-bottom: 15px;">
                        <img src="${product.image_url}" alt="${product.product_name}" 
                             style="max-width: 100%; height: auto; max-height: 150px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                    </div>
                    <div style="text-align: left; line-height: 1.6; font-family: 'Inter', sans-serif;">
                        <div class="detail-row"><strong>Category:</strong> <span>${product.category}</span></div>
                        <div class="detail-row"><strong>Price:</strong> <span style="color: #7A9A5A; font-weight: 700;">$${parseFloat(product.price).toFixed(2)}</span></div>
                        <div class="detail-row"><strong>Stock:</strong> <span>${product.stock}</span></div>
                        <div class="detail-row"><strong>Status:</strong> <span class="status-badge status-${product.status}">${product.status.replace('-', ' ').toUpperCase()}</span></div>
                        <h4 style="margin-top: 15px; margin-bottom: 5px; color: #96602F;">Description</h4>
                        <p style="font-size: 0.95rem; color: #8A7154;">${product.description || 'No description provided.'}</p>
                    </div>
                `,
                showCloseButton: true,
                showConfirmButton: true,
                confirmButtonText: 'Edit Product',
                confirmButtonColor: '#B8763D'
            }).then((result) => {
                if (result.isConfirmed) {
                    editProduct(product);
                }
            });
        }

        // Edit Product
        function editProduct(product) {
            openModal('edit'); // Set mode to edit and reset form
            
            // Populate the form fields
            document.getElementById('productId').value = product.product_id;
            document.getElementById('productName').value = product.product_name;
            document.getElementById('productCategory').value = product.category;
            document.getElementById('productPrice').value = parseFloat(product.price).toFixed(2);
            document.getElementById('productStock').value = product.stock;
            document.getElementById('productDescription').value = product.description;
            // NOTE: The PHP logic returns 'active'/'inactive' based on is_visible (1/0)
            document.getElementById('productStatus').value = (product.status === 'out-of-stock' || product.status === 'inactive') ? 'inactive' : 'active';
            // Store the existing image URL to send back if no new file is uploaded
            document.getElementById('productImageUrl').value = product.image_url;
            document.getElementById('productImageAsset').value = product.image_url;

            // *** FIX APPLIED HERE: Clear the file input field so the browser doesn't send a null or empty file entry on save ***
            const imageFileInput = document.getElementById('imageFile');
            if (imageFileInput) {
                imageFileInput.value = ''; // This clears the selected file path
            }
            
            // Update save button text
            document.querySelector('.modal-footer .btn-save').textContent = 'Save Changes';
        }

        // FIXED: Delete Product - Implements form creation and submission to PHP (most reliable method)
        function deleteProduct(id) {
            Swal.fire({
                title: 'Are you sure?',
                html: `<span style="color:#C97456;">You are about to delete Product ID #${id}.</span> This action cannot be undone!`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#C97456',
                cancelButtonColor: '#93815F',
                confirmButtonText: 'Yes, Delete It!'
            }).then((result) => {
                if (result.isConfirmed) {
                    // CRITICAL FIX: Create a POST form to submit the delete action to PHP
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = 'manage_products.php'; 
                    form.style.display = 'none';

                    const actionInput = document.createElement('input');
                    actionInput.type = 'hidden';
                    actionInput.name = 'action';
                    actionInput.value = 'delete';
                    form.appendChild(actionInput);

                    const idInput = document.createElement('input');
                    idInput.type = 'hidden';
                    idInput.name = 'product_id';
                    idInput.value = id;
                    form.appendChild(idInput);

                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }

        // Toggle Select All and update bulk actions
        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.product-checkbox');
            
            checkboxes.forEach(checkbox => {
                checkbox.checked = selectAll.checked;
            });
            
            updateBulkActions();
        }

        // Update Bulk Actions Bar
        function updateBulkActions() {
            const checkboxes = document.querySelectorAll('.product-checkbox:checked');
            const bulkBar = document.getElementById('bulkActionsBar');
            const selectedCount = document.getElementById('selectedCount');
            
            selectedCount.textContent = checkboxes.length;
            
            if (checkboxes.length > 0) {
                bulkBar.classList.add('active');
            } else {
                bulkBar.classList.remove('active');
            }
        }
        
        // Deselect All
        function deselectAll() {
            const checkboxes = document.querySelectorAll('.product-checkbox');
            const selectAll = document.getElementById('selectAll');
            
            checkboxes.forEach(checkbox => {
                checkbox.checked = false;
            });
            selectAll.checked = false;
            
            updateBulkActions();
        }

        // Apply Filters (submits the form using GET parameters)
        function applyFilters() {
            const search = document.getElementById('searchInput').value;
            const category = document.getElementById('categoryFilter').value;
            const status = document.getElementById('statusFilter').value;
            const sort = document.getElementById('sortFilter').value;
            
            const params = new URLSearchParams();
            if (search) params.append('search', search);
            if (category) params.append('category', category);
            if (status) params.append('status', status);
            if (sort) params.append('sort', sort);
            
            window.location.href = 'manage_products.php?' + params.toString();
        }

        // Show Toast Notification
        function showToast(message, type) {
            const toast = document.getElementById('toast');
            // Clear existing classes
            toast.className = 'toast'; 
            toast.textContent = message;
            toast.classList.add(`toast-${type}`, 'active');
            
            setTimeout(() => {
                toast.classList.remove('active');
            }, 3000);
        }

        // Initial setup and event listeners
        document.addEventListener('DOMContentLoaded', function() {
            // Re-apply filter values from PHP on page load (for persistent filtering)
            document.getElementById('searchInput').value = filterValues.search;
            document.getElementById('categoryFilter').value = filterValues.category;
            document.getElementById('statusFilter').value = filterValues.status;
            document.getElementById('sortFilter').value = filterValues.sort;
            
            // Auto-hide PHP message toast
            const toast = document.getElementById('toast');
            if (toast.classList.contains('active')) {
                setTimeout(() => {
                    toast.classList.remove('active');
                }, 4000);
            }

            // Close modal when clicking outside
            document.getElementById('productModal').addEventListener('click', function(event) {
                if (event.target === this) {
                    closeModal();
                }
            });
            
            // Live Search (Apply filters after a short delay)
            let searchTimeout;
            document.getElementById('searchInput').addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(applyFilters, 800);
            });
            
            // Attach the click handler for the image upload area
            attachImageUploadHandler();
        });
    </script>
</body>
</html>
