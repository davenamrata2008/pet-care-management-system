<?php
/**
 * admin_logout.php
 * -----------------------------------------------------------------------
 * Confirmation page + secure logout handler for the FurEverFriends admin
 * panel. Matches the visual language of admin_dashboard.php (same CSS
 * variables, sidebar, topbar, card system, typography, gradients).
 *
 * Flow:
 *   - GET  -> must already be logged in; shows the "Are you sure?" card.
 *   - POST -> validates CSRF token, destroys the session/auth data, and
 *             redirects to admin_login.php. This is the only path that
 *             actually logs the admin out (a GET request can never log
 *             anyone out, which prevents CSRF/link-based logout attacks
 *             and accidental logout from crawlers/prefetching).
 * -----------------------------------------------------------------------
 */

session_start();

// ------------------------------------
// 1. AUTH CHECK (same guard as the rest of the admin panel)
// ------------------------------------
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true) {
    header("Location: admin_login.php");
    exit();
}

$admin_username   = $_SESSION['admin_username'] ?? 'Admin';
$profile_initials = strtoupper(substr($admin_username, 0, 1) . substr(strstr($admin_username, ' '), 1, 1));
if (strlen(trim($profile_initials)) < 2) {
    $profile_initials = strtoupper(substr($admin_username, 0, 2));
}

// ------------------------------------
// 2. CSRF TOKEN (generated once per session, reused for the logout form)
// ------------------------------------
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// ------------------------------------
// 3. HANDLE THE ACTUAL LOGOUT (POST ONLY)
// ------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'logout') {

    $submitted_token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $submitted_token)) {
        // Token mismatch - do not log out, bounce back to the confirmation
        // page with an error flag instead of silently failing.
        header("Location: admin_logout.php?error=csrf");
        exit();
    }

    // Clear all session data.
    $_SESSION = [];

    // Destroy the session cookie itself, not just the server-side data,
    // so the browser can't replay the old session id.
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    // Clear any "remember me" style auth cookie, if the app sets one.
    if (isset($_COOKIE['admin_remember_token'])) {
        setcookie('admin_remember_token', '', time() - 42000, '/');
    }

    // Destroy the session on the server.
    session_destroy();

    // Redirect straight to the login page — no other destination, no
    // query string. exit() immediately after header() prevents any
    // further script execution / accidental page render.
    header("Location: admin_login.php");
    exit();
}

$csrf_error = isset($_GET['error']) && $_GET['error'] === 'csrf';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Log Out — FurEverFriends Admin Dashboard</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@500;600;700;800&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
        --danger-gradient: linear-gradient(135deg, #F87171 0%, #EF4444 100%);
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

    .topbar-title { font-family: 'Baloo 2', sans-serif; font-weight: 700; font-size: 1.1rem; color: var(--ink); }
    .topbar-title span { display: block; font-family: 'Poppins', sans-serif; font-weight: 400; font-size: 0.76rem; color: var(--ink-soft); }

    .topbar-right { display: flex; align-items: center; gap: 1rem; }

    .profile-chip {
        display: flex; align-items: center; gap: 0.7rem;
        padding: 0.4rem 0.9rem 0.4rem 0.4rem;
        border-radius: 999px;
        border: 1px solid var(--border);
    }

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
    .content {
        padding: 2rem 2.2rem 3rem;
        min-height: calc(100vh - var(--topbar-h));
        display: flex;
        align-items: center;
        justify-content: center;
    }

    /* ================= LOGOUT CARD ================= */
    .logout-card {
        position: relative;
        width: 100%;
        max-width: 440px;
        background: var(--card);
        border: 1px solid var(--border);
        border-radius: var(--radius-xl);
        box-shadow: var(--shadow-hover);
        padding: 2.6rem 2.4rem 2.2rem;
        text-align: center;
        overflow: hidden;
    }

    .logout-card::before {
        content: '';
        position: absolute;
        top: -70px; right: -70px;
        width: 180px; height: 180px;
        border-radius: 50%;
        background: linear-gradient(135deg, rgba(124,58,237,0.08), rgba(59,130,246,0.08));
    }

    .logout-icon {
        position: relative;
        z-index: 2;
        width: 78px; height: 78px;
        margin: 0 auto 1.4rem;
        border-radius: 50%;
        background: var(--danger-gradient);
        display: flex; align-items: center; justify-content: center;
        font-size: 1.9rem;
        color: #fff;
        box-shadow: 0 14px 28px rgba(239, 68, 68, 0.28);
    }

    .logout-title {
        position: relative; z-index: 2;
        font-size: 1.4rem;
        font-weight: 700;
        margin-bottom: 0.6rem;
        color: var(--ink);
    }

    .logout-sub {
        position: relative; z-index: 2;
        font-size: 0.9rem;
        color: var(--ink-soft);
        line-height: 1.6;
        margin-bottom: 0.4rem;
    }

    .logout-user {
        position: relative; z-index: 2;
        display: inline-flex; align-items: center; gap: 0.4rem;
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--purple-600);
        background: var(--purple-50);
        padding: 0.35rem 0.85rem;
        border-radius: 999px;
        margin: 0.8rem 0 1.8rem;
    }

    .logout-error {
        position: relative; z-index: 2;
        font-size: 0.78rem;
        color: var(--danger);
        background: #FEF2F2;
        border: 1px solid #FECACA;
        border-radius: 12px;
        padding: 0.6rem 0.9rem;
        margin-bottom: 1.2rem;
    }

    .logout-actions {
        position: relative; z-index: 2;
        display: flex;
        gap: 0.9rem;
    }

    .btn {
        flex: 1;
        display: flex; align-items: center; justify-content: center; gap: 0.5rem;
        padding: 0.8rem 1rem;
        border-radius: 12px;
        font-family: 'Poppins', sans-serif;
        font-weight: 600;
        font-size: 0.9rem;
        border: none;
        cursor: pointer;
        transition: all 0.25s ease;
    }

    .btn-cancel {
        background: var(--purple-50);
        color: var(--ink);
        border: 1px solid var(--border);
    }
    .btn-cancel:hover {
        background: var(--purple-100);
        transform: translateY(-2px);
    }

    .btn-logout {
        background: var(--danger-gradient);
        color: #fff;
        box-shadow: 0 10px 22px rgba(239, 68, 68, 0.28);
    }
    .btn-logout:hover {
        filter: brightness(1.06);
        box-shadow: 0 14px 28px rgba(239, 68, 68, 0.36);
        transform: translateY(-2px);
    }
    .btn-logout:active, .btn-cancel:active { transform: translateY(0); }

    .btn:disabled { opacity: 0.7; cursor: not-allowed; transform: none; }

    /* Responsive */
    @media (max-width: 900px) {
        .sidebar { transform: translateX(-100%); }
        .main-wrap { margin-left: 0; }
    }

    @media (max-width: 560px) {
        .content { padding: 1.4rem; }
        .topbar { padding: 0 1.2rem; }
        .logout-card { padding: 2.2rem 1.6rem 1.8rem; }
        .logout-actions { flex-direction: column; }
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
            <a href="appointments.php" class="nav-item"><span class="nav-emoji">📅</span><span>Manage Bookings</span></a>
            <a href="manage_reviews.php" class="nav-item"><span class="nav-emoji">⭐</span><span>Manage Reviews</span></a>
            <a href="reports.php" class="nav-item"><span class="nav-emoji">📊</span><span>Reports</span></a>
            <a href="settings.php" class="nav-item"><span class="nav-emoji">⚙️</span><span>Settings</span></a>
            <a href="admin_logout.php" class="nav-item active"><span class="nav-emoji">🚪</span><span>Logout</span></a>
        </div>

        <div class="sidebar-footer">
            🐾 Caring for pets,<br>one click at a time.
        </div>
    </nav>

    <div class="main-wrap">
        <!-- Topbar -->
        <header class="topbar">
            <div class="topbar-title">
                Log Out
                <span>Confirm you'd like to end this session</span>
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
            <div class="logout-card">
                <div class="logout-icon"><i class="fas fa-right-from-bracket"></i></div>
                <h1 class="logout-title">Are you sure you want to log out?</h1>
                <p class="logout-sub">You'll need to sign back in to access the FurEverFriends admin panel.</p>

                <div class="logout-user">
                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($admin_username); ?>
                </div>

                <?php if ($csrf_error): ?>
                    <div class="logout-error">
                        <i class="fas fa-triangle-exclamation"></i>
                        Something went wrong verifying your request. Please try again.
                    </div>
                <?php endif; ?>

                <div class="logout-actions">
                    <a href="admin_dashboard.php" class="btn btn-cancel">
                        <i class="fas fa-arrow-left"></i> Cancel
                    </a>

                    <form method="POST" action="admin_logout.php" id="logoutForm" style="flex:1;">
                        <input type="hidden" name="action" value="logout">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                        <button type="submit" class="btn btn-logout" id="logoutBtn" style="width:100%;">
                            <i class="fas fa-right-from-bracket"></i> Logout
                        </button>
                    </form>
                </div>
            </div>
        </main>
    </div>

<script>
    // Prevent double-submits (e.g. a fast double click) from firing the
    // logout request twice while the redirect is in flight.
    document.getElementById('logoutForm').addEventListener('submit', function () {
        const btn = document.getElementById('logoutBtn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Logging out...';
    });
</script>
</body>
</html>