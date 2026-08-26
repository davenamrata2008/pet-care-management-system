<?php
session_start();

if (isset($_SESSION['admin_loggedin']) && $_SESSION['admin_loggedin'] === true) {
    header("Location: admin_dashboard.php");
    exit();
}

$error_message = "";
$success_message = "";

$host = "localhost";
$username_db = "root";
$password_db = "";
$database = "pet_care_db";

$conn = new mysqli($host, $username_db, $password_db, $database);

if ($conn->connect_error) {
    $error_message = "Database connection failed. Cannot process login.";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $submitted_username = trim($_POST['email'] ?? '');
    $submitted_password = $_POST['password'] ?? '';

    if ($conn->connect_error) {
        $error_message = "Database connection failed. Cannot process login.";
    } else {
        $stmt = $conn->prepare("SELECT admin_id, username, password FROM admins WHERE username = ?");
        $stmt->bind_param("s", $submitted_username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();
            $stored_password = $admin['password'];

            $is_hashed = (bool) preg_match('/^\$2[axy]\$/', $stored_password);
            $password_ok = false;

            if ($is_hashed) {
                $password_ok = password_verify($submitted_password, $stored_password);
            } else {
                if (hash_equals($stored_password, $submitted_password)) {
                    $password_ok = true;
                    $new_hash = password_hash($submitted_password, PASSWORD_DEFAULT);
                    $upgrade_stmt = $conn->prepare("UPDATE admins SET password = ? WHERE admin_id = ?");
                    $upgrade_stmt->bind_param("si", $new_hash, $admin['admin_id']);
                    $upgrade_stmt->execute();
                    $upgrade_stmt->close();
                }
            }

            if ($password_ok) {
                session_regenerate_id(true);
                $_SESSION['admin_loggedin'] = true;
                $_SESSION['admin_id'] = $admin['admin_id'];
                $_SESSION['admin_username'] = $admin['username'];
                $success_message = "Login successful! Redirecting to dashboard...";
            } else {
                $error_message = "Invalid password.";
            }
        } else {
            $error_message = "Invalid username or account not found.";
        }

        $stmt->close();
    }
}

if ($conn && !$conn->connect_error) $conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>FurEverFriends Admin Login</title>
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
        --border:     #ECE8FB;
        --success:    #10B981;
        --danger:     #EF4444;
        --radius-xl:  28px;
        --radius-lg:  20px;
        --radius-md:  14px;
        --shadow-soft:  0 10px 30px rgba(109, 40, 217, 0.08);
        --shadow-hover: 0 22px 45px rgba(109, 40, 217, 0.16);
        --brand-gradient: linear-gradient(135deg, var(--purple-600) 0%, var(--blue-500) 100%);
    }

    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
        font-family: 'Poppins', sans-serif;
        color: var(--ink);
        min-height: 100vh;
        background: linear-gradient(180deg, var(--bg-top) 0%, var(--bg-bottom) 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 24px;
    }

    h1, h2, .brand-font { font-family: 'Baloo 2', sans-serif; }

    /* Signature paw trail, same motif as the dashboard */
    .paw-trail { display: flex; gap: 14px; margin-bottom: 0.9rem; }
    .paw-trail span { font-size: 0.85rem; opacity: 0.65; }
    .paw-trail span:nth-child(odd) { transform: translateY(6px) rotate(-8deg); }
    .paw-trail span:nth-child(even) { transform: translateY(-2px) rotate(8deg); }

    .login-shell {
        display: flex;
        width: 100%;
        max-width: 960px;
        min-height: 580px;
        border-radius: var(--radius-xl);
        overflow: hidden;
        background: var(--white);
        box-shadow: var(--shadow-hover);
        border: 1px solid var(--border);
    }

    /* Brand panel — mirrors the dashboard hero banner */
    .brand-panel {
        width: 46%;
        background: var(--brand-gradient);
        padding: 44px 40px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        position: relative;
        overflow: hidden;
        color: #fff;
    }

    .brand-panel::before {
        content: '';
        position: absolute;
        width: 260px; height: 260px;
        border-radius: 50%;
        background: rgba(255,255,255,0.12);
        top: -100px; right: -70px;
    }

    .brand-panel::after {
        content: '';
        position: absolute;
        width: 170px; height: 170px;
        border-radius: 50%;
        background: rgba(255,255,255,0.08);
        bottom: -70px; left: -50px;
    }

    .brand-logo { display: flex; align-items: center; gap: 12px; position: relative; z-index: 1; }
    .brand-logo .logo-icon {
        width: 46px; height: 46px;
        background: rgba(255,255,255,0.18);
        border: 1px solid rgba(255,255,255,0.3);
        border-radius: 14px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.3rem;
    }
    .brand-logo span {
        font-family: 'Baloo 2', sans-serif;
        font-size: 1.2rem;
        font-weight: 700;
    }

    .brand-copy { position: relative; z-index: 1; }
    .brand-copy h2 { font-size: 1.7rem; font-weight: 700; line-height: 1.35; margin-bottom: 12px; }
    .brand-copy p { font-size: 14.5px; opacity: 0.92; line-height: 1.7; max-width: 300px; }

    .brand-illustration {
        position: relative; z-index: 1;
        display: flex; gap: 10px;
    }
    .paw-chip {
        width: 42px; height: 42px;
        border-radius: 50%;
        background: rgba(255,255,255,0.16);
        border: 1px solid rgba(255,255,255,0.3);
        display: flex; align-items: center; justify-content: center;
        font-size: 1.15rem;
    }

    .form-panel {
        width: 54%;
        padding: 52px;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .form-panel-inner { width: 100%; max-width: 360px; margin: 0 auto; }

    .login-title { color: var(--ink); font-size: 1.6rem; font-weight: 700; margin-bottom: 6px; }
    .login-subtitle { color: var(--ink-soft); font-size: 13.5px; margin-bottom: 28px; }

    .form-group { margin-bottom: 18px; }
    .form-label { display: block; font-size: 12.5px; font-weight: 600; color: var(--ink); margin-bottom: 6px; }

    .input-wrapper { position: relative; }

    .form-input {
        width: 100%;
        height: 50px;
        background: var(--purple-50);
        border: 1.5px solid var(--border);
        border-radius: 14px;
        padding: 0 44px 0 46px;
        font-family: 'Poppins', sans-serif;
        font-size: 14px;
        color: var(--ink);
        transition: all 0.25s ease;
    }

    .form-input::placeholder { color: #A6A0C4; }

    .form-input:focus {
        outline: none;
        border-color: var(--purple-500);
        background: var(--white);
        box-shadow: 0 0 0 4px rgba(139, 92, 246, 0.12);
    }

    .input-icon {
        position: absolute; left: 17px; top: 50%;
        transform: translateY(-50%);
        color: var(--ink-soft); font-size: 14px; z-index: 2;
        pointer-events: none;
    }
    .form-input:focus + .input-icon { color: var(--purple-600); }

    .password-toggle {
        position: absolute; right: 17px; top: 50%;
        transform: translateY(-50%);
        color: var(--ink-soft); cursor: pointer; font-size: 14px; z-index: 2;
    }
    .password-toggle:hover { color: var(--purple-600); }

    .form-options {
        display: flex; justify-content: space-between; align-items: center;
        margin-bottom: 24px; flex-wrap: wrap; gap: 10px;
    }

    .remember-me { display: flex; align-items: center; color: var(--ink); font-size: 12.5px; }
    .remember-checkbox { width: 15px; height: 15px; margin-right: 7px; accent-color: var(--purple-600); cursor: pointer; }

    .forgot-password { color: var(--purple-600); text-decoration: none; font-size: 12.5px; font-weight: 600; }
    .forgot-password:hover { text-decoration: underline; }

    .login-button {
        width: 100%; height: 50px;
        background: var(--brand-gradient);
        border: none; border-radius: 14px;
        color: #fff; font-size: 14.5px; font-weight: 600; font-family: inherit;
        cursor: pointer; transition: all 0.25s ease;
        display: flex; align-items: center; justify-content: center; gap: 8px;
    }

    .login-button:hover {
        filter: brightness(1.06);
        transform: translateY(-2px);
        box-shadow: 0 14px 28px rgba(124, 58, 237, 0.28);
    }
    .login-button:active { transform: translateY(0); }
    .login-button:disabled { opacity: 0.75; cursor: not-allowed; transform: none; }

    .security-notice {
        text-align: center; margin-top: 22px; padding-top: 18px;
        border-top: 1px solid var(--border); color: var(--ink-soft); font-size: 11.5px;
    }
    .security-icon { margin-right: 4px; color: var(--purple-600); }

    .error-message {
        background: #FDEDEE; border: 1px solid #F7CBCE; border-radius: var(--radius-md);
        padding: 11px 14px; margin-bottom: 18px; color: #B3261E; font-size: 12.5px;
        display: <?php echo !empty($error_message) ? 'flex' : 'none'; ?>;
        align-items: center; gap: 8px;
    }

    .success-message {
        background: #E9F9F1; border: 1px solid #B9E9CE; border-radius: var(--radius-md);
        padding: 11px 14px; margin-bottom: 18px; color: #0E7C4E; font-size: 12.5px;
        display: <?php echo !empty($success_message) ? 'flex' : 'none'; ?>;
        align-items: center; gap: 8px;
    }

    .loading-spinner {
        display: none; width: 15px; height: 15px;
        border: 2px solid rgba(255,255,255,0.4);
        border-radius: 50%;
        border-top-color: #fff;
        animation: spin 0.8s linear infinite;
    }
    @keyframes spin { to { transform: rotate(360deg); } }

    @media (max-width: 860px) {
        .login-shell { flex-direction: column; max-width: 440px; min-height: auto; }
        .brand-panel, .form-panel { width: 100%; }
        .brand-panel { padding: 32px 32px 36px; }
        .form-panel { padding: 36px 32px; }
    }

    @media (max-width: 480px) {
        .login-shell { border-radius: 20px; }
        .brand-copy h2 { font-size: 1.35rem; }
        .form-panel { padding: 30px 22px; }
    }
</style>
</head>
<body>
    <div class="login-shell">
        <div class="brand-panel">
            <div class="brand-logo">
                <div class="logo-icon">🐾</div>
                <span>FurEverFriends</span>
            </div>

            <div class="brand-copy">
                <div class="paw-trail"><span>🐾</span><span>🐾</span><span>🐾</span><span>🐾</span></div>
                <h2>Happy pets, happy admin 🐾</h2>
                <p>Sign in to manage bookings, pets, products and your whole care team from one friendly dashboard.</p>
            </div>

            <div class="brand-illustration">
                <div class="paw-chip">🐶</div>
                <div class="paw-chip">🐱</div>
                <div class="paw-chip">🦴</div>
                <div class="paw-chip">❤️</div>
            </div>
        </div>

        <div class="form-panel">
            <div class="form-panel-inner">
                <h1 class="login-title">Welcome Back, Admin 🐾</h1>
                <p class="login-subtitle">Sign in to access your control panel.</p>

                <div class="error-message" id="errorMessage">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span><?php echo htmlspecialchars($error_message); ?></span>
                </div>

                <div class="success-message" id="successMessage">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo htmlspecialchars($success_message); ?></span>
                </div>

                <form id="loginForm" action="admin_login.php" method="POST">
                    <div class="form-group">
                        <label class="form-label" for="email">Username</label>
                        <div class="input-wrapper">
                            <input type="text" class="form-input" name="email" id="email"
                                   placeholder="Enter admin username" autocomplete="username" required>
                            <i class="fas fa-user input-icon"></i>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="password">Password</label>
                        <div class="input-wrapper">
                            <input type="password" class="form-input" name="password" id="password"
                                   placeholder="Enter password" autocomplete="current-password" required>
                            <i class="fas fa-lock input-icon"></i>
                            <i class="fas fa-eye password-toggle" id="passwordToggle"></i>
                        </div>
                    </div>

                    <div class="form-options">
                        <label class="remember-me">
                            <input type="checkbox" class="remember-checkbox" name="remember_me">
                            Remember me
                        </label>
                        <a href="forgot_password.php" class="forgot-password">Forgot password?</a>
                    </div>

                    <button type="submit" class="login-button" id="submitButton">
                        <div class="loading-spinner" id="loadingSpinner"></div>
                        <span id="buttonText">Sign in</span>
                    </button>
                </form>

                <div class="security-notice">
                    <i class="fas fa-shield-alt security-icon"></i>
                    This is a secure admin area. All activity is monitored.
                </div>
            </div>
        </div>
    </div>

    <script>
        const passwordToggle = document.getElementById('passwordToggle');
        const passwordInput = document.getElementById('password');
        passwordToggle.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            passwordToggle.classList.toggle('fa-eye');
            passwordToggle.classList.toggle('fa-eye-slash');
        });

        const loginForm = document.getElementById('loginForm');
        const loadingSpinner = document.getElementById('loadingSpinner');
        const buttonText = document.getElementById('buttonText');
        const submitButton = document.getElementById('submitButton');
        loginForm.addEventListener('submit', function() {
            loadingSpinner.style.display = 'inline-block';
            buttonText.textContent = 'Authenticating...';
            submitButton.disabled = true;
        });

        document.addEventListener('DOMContentLoaded', function() {
            const successMessageDiv = document.getElementById('successMessage');
            if (successMessageDiv && getComputedStyle(successMessageDiv).display !== 'none') {
                setTimeout(() => { window.location.href = 'admin_dashboard.php'; }, 200);
            }
        });
    </script>
</body>
</html>