<?php
session_start();

require_once __DIR__ . '/config.php';

// DB Connection
$host = "localhost";
$username = "root";
$password = "";
$database = "pet_care_db";
$conn = mysqli_connect($host, $username, $password, $database);

// PHPMailer setup
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'PHPMailer2/PHPMailer.php';
require 'PHPMailer2/SMTP.php';
require 'PHPMailer2/Exception.php';

function sendOTP($email, $otp) {
    $smtpUsername = app_env('SMTP_USERNAME');
    $smtpPassword = app_env('SMTP_PASSWORD');

    if (empty($smtpUsername) || empty($smtpPassword)) {
        return false;
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = app_env('SMTP_HOST', 'smtp.gmail.com');
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtpUsername;
        $mail->Password   = $smtpPassword;
        $mail->SMTPSecure = app_env('SMTP_ENCRYPTION', 'tls');
        $mail->Port       = (int) app_env('SMTP_PORT', '587');

        $mail->setFrom(app_env('SMTP_FROM_EMAIL', $smtpUsername), app_env('SMTP_FROM_NAME', 'Pet Care'));
        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->Subject = 'Your Login OTP Code';
        $mail->Body    = "Your OTP code is <b>$otp</b>";
        $mail->send();
        return true;
    } catch (Exception $e) {
        // You might want to log the error here: echo "Mailer Error: " . $mail->ErrorInfo;
        return false;
    }
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $email    = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    // NOTE: SQL Injection Risk: Use prepared statements instead of string concatenation.
    $query = "SELECT * FROM users WHERE email='$email'";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) == 1) {
        $row = mysqli_fetch_assoc($result);
        if (password_verify($password, $row['password'])) {
            $otp_code = rand(100000, 999999);
            $_SESSION['otp_email'] = $email;
            $_SESSION['otp_code']  = $otp_code; // This session variable is redundant but harmless

            // Update OTP in database
            // NOTE: SQL Injection Risk: Use prepared statements instead of string concatenation.
            $update = "UPDATE users SET otp_code='$otp_code' WHERE email='$email'";
            mysqli_query($conn, $update);

            if (sendOTP($email, $otp_code)) {
                // SUCCESS: Redirects to verify_otp.php
                header("Location: verify_otp.php");
                exit();
            } else {
                $error = "Failed to send OTP. Please try again.";
            }
        } else {
            $error = "Invalid password.";
        }
    } else {
        $error = "User not found.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - The Gilded Paw</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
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
            position: relative;
            overflow-x: hidden;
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
            opacity: 0.3;
        }

        .floating-element {
            position: absolute;
            font-size: 2.5rem;
            opacity: 0.08;
            animation: floatGentle 25s ease-in-out infinite;
            color: var(--color-accent);
        }

        .floating-element:nth-child(1) { top: 10%; left: 8%; animation-delay: 0s; }
        .floating-element:nth-child(2) { top: 15%; right: 12%; animation-delay: 5s; }
        .floating-element:nth-child(3) { top: 60%; left: 15%; animation-delay: 10s; }
        .floating-element:nth-child(4) { bottom: 20%; right: 10%; animation-delay: 15s; }
        .floating-element:nth-child(5) { bottom: 15%; left: 10%; animation-delay: 20s; }

        @keyframes floatGentle {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-30px) rotate(180deg); }
        }

        /* Navbar */
        .navbar {
            position: fixed;
            top: 0;
            width: 100%;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            padding: 1rem 0;
            z-index: 1000;
            box-shadow: var(--shadow-md);
            border-bottom: 1px solid rgba(174, 142, 78, 0.15);
        }

        .nav-container {
            max-width: 1200px;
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
            letter-spacing: -0.5px;
            transition: var(--transition);
        }

        .logo:hover {
            transform: scale(1.02);
        }

        .nav-links {
            display: flex;
            list-style: none;
            gap: 1.5rem;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: var(--color-primary);
            font-weight: 600;
            padding: 0.5rem 1.25rem;
            border-radius: 12px;
            transition: var(--transition);
            font-size: 0.95rem;
        }

        .nav-links a:hover {
            background: rgba(174, 142, 78, 0.08);
            color: var(--color-secondary);
        }

        /* Main Container */
        .main-container {
            margin-top: 80px;
            min-height: calc(100vh - 80px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 3rem 2rem;
            position: relative;
            z-index: 1;
        }

        /* Login Card */
        .login-container {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.98), rgba(250, 249, 246, 0.95));
            backdrop-filter: blur(20px);
            border-radius: 28px;
            box-shadow: var(--shadow-lg);
            border: 1px solid rgba(174, 142, 78, 0.15);
            padding: 3rem;
            width: 100%;
            max-width: 480px;
            position: relative;
            animation: slideInUp 0.6s ease-out;
        }

        .login-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--color-accent), var(--color-secondary), var(--color-accent));
            border-radius: 28px 28px 0 0;
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(40px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .pet-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            display: block;
            animation: gentleBounce 3s ease-in-out infinite;
        }

        @keyframes gentleBounce {
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(-8px) scale(1.05); }
        }

        .login-title {
            font-family: 'Playfair Display', serif;
            font-size: 2.25rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--color-primary), var(--color-secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
            letter-spacing: -0.5px;
        }

        .login-subtitle {
            color: var(--color-text-light);
            font-size: 1.05rem;
        }

        /* Form Styles */
        .login-form {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .form-group {
            position: relative;
            animation: fadeInLeft 0.6s ease-out;
        }

        .form-group:nth-child(1) { animation-delay: 0.1s; }
        .form-group:nth-child(2) { animation-delay: 0.2s; }

        @keyframes fadeInLeft {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--color-primary);
            font-weight: 600;
            font-size: 0.9rem;
        }

        .form-input {
            width: 100%;
            padding: 1rem 1.25rem;
            border: 2px solid rgba(174, 142, 78, 0.15);
            border-radius: 14px;
            background: var(--color-white);
            font-size: 1rem;
            transition: var(--transition);
            color: var(--color-primary);
            font-family: inherit;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--color-accent);
            background: var(--color-white);
            box-shadow: 0 0 0 4px rgba(174, 142, 78, 0.1);
            transform: translateY(-1px);
        }

        .form-input::placeholder {
            color: var(--color-text-light);
        }

        /* Password Container */
        .password-container {
            position: relative;
        }

        .password-toggle {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            font-size: 1.3rem;
            transition: var(--transition);
            opacity: 0.6;
        }

        .password-toggle:hover {
            opacity: 1;
            transform: translateY(-50%) scale(1.1);
        }

        /* Login Options */
        .login-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 0.5rem 0;
            font-size: 0.9rem;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--color-primary);
            font-weight: 500;
        }

        .remember-me input[type="checkbox"] {
            accent-color: var(--color-accent);
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .forgot-password {
            color: var(--color-accent);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }

        .forgot-password:hover {
            color: var(--color-secondary);
            text-decoration: underline;
        }

        /* Buttons */
        .btn-login {
            width: 100%;
            padding: 1.1rem;
            background: linear-gradient(135deg, var(--color-accent), var(--color-secondary));
            color: white;
            border: none;
            border-radius: 14px;
            font-size: 1.05rem;
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(174, 142, 78, 0.25);
            margin-top: 0.5rem;
        }

        .btn-login:hover {
            background: linear-gradient(135deg, var(--color-secondary), var(--color-primary));
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(174, 142, 78, 0.35);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .btn-login.loading {
            cursor: not-allowed;
            opacity: 0.8;
        }

        .btn-login.loading::after {
            content: "";
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            margin: -10px 0 0 -10px;
            border: 2px solid transparent;
            border-top: 2px solid white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Messages */
        .error-message {
            background: linear-gradient(135deg, #FEE2E2, #FECACA);
            border: 1px solid #FCA5A5;
            color: var(--color-red);
            padding: 1rem 1.25rem;
            border-radius: 12px;
            font-size: 0.9rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 500;
            animation: slideInDown 0.4s ease-out;
        }

        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .error-message.hidden {
            display: none;
        }

        .success-message {
            background: linear-gradient(135deg, #D1FAE5, #A7F3D0);
            border: 1px solid #6EE7B7;
            color: #065F46;
            padding: 1rem 1.25rem;
            border-radius: 12px;
            font-size: 0.9rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 500;
        }

        /* Divider */
        .divider {
            display: flex;
            align-items: center;
            margin: 2rem 0 1.5rem;
            color: var(--color-text-light);
        }

        .divider::before,
        .divider::after {
            content: "";
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(174, 142, 78, 0.2), transparent);
        }

        .divider span {
            padding: 0 1.25rem;
            font-size: 0.85rem;
            font-weight: 500;
        }

        /* Register Prompt */
        .register-prompt {
            text-align: center;
            padding: 1.75rem;
            background: linear-gradient(135deg, rgba(174, 142, 78, 0.04), rgba(174, 142, 78, 0.08));
            border-radius: 16px;
            margin-top: 1.5rem;
            border: 1px solid rgba(174, 142, 78, 0.15);
        }

        .register-prompt p {
            color: var(--color-text-light);
            margin-bottom: 1rem;
            font-size: 0.95rem;
        }

        .btn-register {
            background: transparent;
            color: var(--color-accent);
            border: 2px solid var(--color-accent);
            padding: 0.85rem 2.5rem;
            border-radius: 12px;
            font-weight: 700;
            text-decoration: none;
            transition: var(--transition);
            display: inline-block;
            font-size: 0.95rem;
        }

        .btn-register:hover {
            background: var(--color-accent);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(174, 142, 78, 0.3);
        }

        /* Footer */
        .footer {
            background: var(--color-primary);
            color: #D1D5DB;
            text-align: center;
            padding: 2.5rem 2rem;
            margin-top: 4rem;
        }

        .footer-links {
            display: flex;
            justify-content: center;
            gap: 2.5rem;
            margin-bottom: 1.25rem;
            flex-wrap: wrap;
        }

        .footer-links a {
            color: #D1D5DB;
            text-decoration: none;
            transition: var(--transition);
            font-weight: 500;
        }

        .footer-links a:hover {
            color: var(--color-accent);
        }

        .footer p {
            opacity: 0.7;
            font-size: 0.9rem;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .login-container {
                padding: 2.5rem 2rem;
                margin: 1rem;
            }

            .nav-container {
                padding: 0 1rem;
            }

            .nav-links {
                gap: 0.75rem;
            }

            .nav-links a {
                padding: 0.5rem 1rem;
                font-size: 0.9rem;
            }

            .login-title {
                font-size: 2rem;
            }

            .pet-icon {
                font-size: 3.5rem;
            }

            .floating-element {
                font-size: 2rem;
            }
        }

        @media (max-width: 480px) {
            .main-container {
                padding: 2rem 1rem;
            }

            .login-container {
                padding: 2rem 1.5rem;
            }

            .login-options {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }
        }

        /* Accessibility */
        .form-input:focus-visible,
        .btn-login:focus-visible,
        .btn-register:focus-visible {
            outline: 3px solid var(--color-accent);
            outline-offset: 2px;
        }
    </style>
</head>
<body>
    <div class="bg-animations">
        <div class="floating-element">🐾</div>
        <div class="floating-element">💖</div>
        <div class="floating-element">🐾</div>
        <div class="floating-element">⭐</div>
        <div class="floating-element">🐾</div>
    </div>

    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">🐾 The Gilded Paw</a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="registration.php">Register</a></li>
            </ul>
        </div>
    </nav>

    <div class="main-container">
        <div class="login-container">
            <div class="login-header">
                <span class="pet-icon">🐕</span>
                <h1 class="login-title">Welcome Back!</h1>
                <p class="login-subtitle">Sign in to manage your pet's care</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="error-message">
                    <span>⚠️</span>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <form class="login-form" method="post" id="loginForm">
                <div class="form-group">
                    <label class="form-label" for="email">Email Address</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        class="form-input" 
                        placeholder="Enter your email"
                        required
                        autocomplete="email"
                    >
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <div class="password-container">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-input" 
                            placeholder="Enter your password"
                            required
                            autocomplete="current-password"
                        >
                        <span class="password-toggle" onclick="togglePassword()">👁️</span>
                    </div>
                </div>

                <div class="login-options">
                    <label class="remember-me">
                        <input type="checkbox" name="remember"> Remember me
                    </label>
                    <a href="#" class="forgot-password">Forgot password?</a>
                </div>

                <button type="submit" name="login" class="btn-login" id="loginBtn">
                    Sign In
                </button>
            </form>

            <div class="divider">
                <span>or</span>
            </div>

            <div class="register-prompt">
                <p>Don't have an account yet?</p>
                <a href="registration.php" class="btn-register">Create Account</a>
            </div>
        </div>
    </div>

    <footer class="footer">
        <div class="footer-links">
            <a href="index.php">Home</a>
            <a href="registration.php">Register</a>
            <a href="#privacy">Privacy Policy</a>
            <a href="#terms">Terms of Service</a>
        </div>
        <p>&copy; 2025 The Gilded Paw - All Rights Reserved</p>
    </footer>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.querySelector('.password-toggle');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.textContent = '🙈';
            } else {
                passwordInput.type = 'password';
                toggleIcon.textContent = '👁️';
            }
        }

        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const loginBtn = document.getElementById('loginBtn');
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;

            if (!email || !password) {
                e.preventDefault();
                showError('Please fill in all fields');
                return;
            }

            loginBtn.classList.add('loading');
            loginBtn.textContent = 'Signing In...';
        });

        document.querySelectorAll('.form-input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentNode.style.transform = 'scale(1.01)';
                this.parentNode.style.transition = 'transform 0.2s ease';
            });

            input.addEventListener('blur', function() {
                this.parentNode.style.transform = 'scale(1)';
            });

            input.addEventListener('input', function() {
                if (this.checkValidity()) {
                    this.style.borderColor = 'var(--color-accent)';
                } else {
                    this.style.borderColor = 'rgba(174, 142, 78, 0.15)';
                }
            });
        });

        function showError(message) {
            const existingError = document.querySelector('.error-message');
            if (existingError) {
                existingError.innerHTML = `<span>⚠️</span><span>${message}</span>`;
                existingError.classList.remove('hidden');
            } else {
                const errorDiv = document.createElement('div');
                errorDiv.className = 'error-message';
                errorDiv.innerHTML = `<span>⚠️</span><span>${message}</span>`;
                document.querySelector('.login-form').insertBefore(errorDiv, document.querySelector('.login-form').firstChild);
            }
        }

        setTimeout(() => {
            const errorMsg = document.querySelector('.error-message');
            if (errorMsg) {
                errorMsg.style.animation = 'fadeOut 0.5s ease-out';
                setTimeout(() => errorMsg.remove(), 500);
            }
        }, 5000);

        document.querySelectorAll('.btn-login, .btn-register').forEach(button => {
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
                
                this.appendChild(ripple);
                setTimeout(() => ripple.remove(), 600);
            });
        });

        const style = document.createElement('style');
        style.textContent = `
            @keyframes ripple {
                to {
                    transform: scale(2);
                    opacity: 0;
                }
            }
            @keyframes fadeOut {
                to {
                    opacity: 0;
                    transform: translateY(-10px);
                }
            }
        `;
        document.head.appendChild(style);

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && document.activeElement.classList.contains('form-input')) {
                const form = document.getElementById('loginForm');
                const inputs = form.querySelectorAll('.form-input');
                const currentIndex = Array.from(inputs).indexOf(document.activeElement);
                
                if (currentIndex < inputs.length - 1) {
                    e.preventDefault();
                    inputs[currentIndex + 1].focus();
                }
            }
        });
    </script>
</body>
</html>
