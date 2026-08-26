<?php
session_start(); // Added session_start as good practice if you use sessions later

// Database connection
$host = "localhost";
$user = "root";
$password = "";
$db = "pet_care_db";

$conn = mysqli_connect($host, $user, $password, $db);

if (!$conn) {
    // FIX: Removed json_encode to ensure the page renders on DB failure
    die("Database connection failed: " . mysqli_connect_error());
}

$error = ""; // Error variable for display in HTML

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize input
    // NOTE: For better security, replace mysqli_real_escape_string with Prepared Statements
    $name       = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email      = mysqli_real_escape_string($conn, $_POST['email']);
    $phone      = mysqli_real_escape_string($conn, $_POST['phone']);
    $dob        = mysqli_real_escape_string($conn, $_POST['date_of_birth']);
    $password   = $_POST['password']; 
    $confirm_pw = $_POST['confirm_password'];
    $address    = mysqli_real_escape_string($conn, $_POST['address']);
    // $pet_type   = mysqli_real_escape_string($conn, $_POST['pet_type']); // REMOVED/COMMENTED OUT: Column not in users table
    $terms      = isset($_POST['terms']) ? 1 : 0;
    $newsletter = isset($_POST['newsletter']) ? 1 : 0;

    // Validate required fields
    if (empty($name) || empty($email) || empty($phone) || empty($password) || empty($confirm_pw) || empty($dob) || empty($address)) {
        $error = 'Please fill in all required fields';
    } else if ($password !== $confirm_pw) {
        $error = 'Passwords do not match';
    } else if (!$terms) {
        $error = 'You must accept the terms and conditions';
    } else {
        // Hash the password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Generate OTP
        $otp_code = rand(100000, 999999);

        // Check if email already exists
        $checkEmailQuery = "SELECT user_id FROM users WHERE email='$email'"; 
        $checkEmail = mysqli_query($conn, $checkEmailQuery);
        if (mysqli_num_rows($checkEmail) > 0) {
            $error = 'Email already registered';
        } else {
            // FIX: Removed `pet_type` from the column list and the VALUES list to match the `users` table schema.
            // Also removed `newsletter` as it is not in the `users` table either.
            $sql = "INSERT INTO users (name, email, phone, dob, password, address, otp_code) 
                    VALUES ('$name', '$email', '$phone', '$dob', '$hashed_password', '$address', '$otp_code')";

            if (mysqli_query($conn, $sql)) {
                // Set session data for verification flow (optional, but good practice)
                $_SESSION['otp_email'] = $email;
                
                // Success - Redirect to login
                header("Location: login.php?success=1");
                exit();
            } else {
                $error = 'Database error: ' . mysqli_error($conn);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join FurEverFriends - Registration</title>
    <style>
       /* =========================================================
COLOR PALETTE: Understated Elegance (Espresso Brown & Antique Gold)
---------------------------------------------------------
--color-primary: #2E1A1A; (Espresso - Main Text/Headers)
--color-accent: #AE8E4E; (Antique Gold - Key Accents/Buttons)
--color-secondary: #9A7B3E; (Darker Gold for Hover/Contrast)
--color-background: #FAF9F6; (Bone White/Ecru - Main BG)
--color-card-bg: #FFFFFF; (Crisp White for Forms/Cards)
--color-border: #E8E2D9; (Soft Brown Border)
--color-text-light: #6B7280; (Neutral Gray Text)
--color-red: #DC2626; (Danger/Error)
--color-red-light: #FEE2E2; (Light Red)
--color-success: #AE8E4E; (Gold for Success)
--color-success-light-bg: #FFF8E1; (Pale Gold/Cream Success BG)
=========================================================
*/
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
    --p-main: var(--color-primary); /* Espresso */
    --p-accent: var(--color-accent); /* Antique Gold */
    --s-dark: var(--color-secondary); /* Dark Gold */
    --s-light: var(--color-background); /* Cream */
    --s-white: var(--color-white); /* White */
    --s-border: var(--color-border); /* Soft Border */
    --s-medium-gray: var(--color-text-light); /* Neutral Gray */
    --s-dark-gray: #1F2937; /* Very Dark Gray for Tooltip/Footer */
    --s-red: var(--color-red);
    --s-orange: #F59E0B;
    --s-blue: #3B82F6; /* Kept for strong color coding like password strength */

    /* Re-mapping for generic elements */
    --primary-green: var(--p-accent); 
    --light-green: var(--s-light);
    --dark-green: var(--s-dark);
    --success-color: var(--p-accent);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Arial', sans-serif;
    /* Soft, elegant cream gradient background */
    background: linear-gradient(135deg, var(--s-light) 0%, #F5F4F0 25%, #EFEBE4 50%, #E6E1D7 75%, var(--s-light) 100%);
    color: var(--p-main); /* Espresso */
    line-height: 1.6;
    min-height: 100vh;
    overflow-x: hidden;
}

/* Animated Background Elements */
.bg-animations {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
    z-index: 0;
}

.floating-element {
    position: absolute;
    font-size: 2rem;
    opacity: 0.15;
    animation: floatAround 15s ease-in-out infinite;
}

/* Gold/Brown themed floating elements */
.paw { color: var(--p-accent); } /* Antique Gold */
.heart { color: #A0522D; } /* Sienna Brown */
.star { color: #FFD700; } /* Pure Gold */
.bone { color: var(--s-border); } /* Soft Beige */

.floating-element:nth-child(1) { top: 10%; left: 5%; animation-delay: 0s; }
.floating-element:nth-child(2) { top: 20%; right: 10%; animation-delay: 2s; }
.floating-element:nth-child(3) { top: 40%; left: 15%; animation-delay: 4s; }
.floating-element:nth-child(4) { bottom: 30%; right: 20%; animation-delay: 6s; }
.floating-element:nth-child(5) { bottom: 10%; left: 25%; animation-delay: 8s; }
.floating-element:nth-child(6) { top: 60%; right: 5%; animation-delay: 10s; }

@keyframes floatAround {
    0%, 100% { transform: translateY(0) rotate(0deg); }
    25% { transform: translateY(-30px) rotate(5deg); }
    50% { transform: translateY(-20px) rotate(-3deg); }
    75% { transform: translateY(-40px) rotate(3deg); }
}

/* Header */
.navbar {
    position: fixed;
    top: 0;
    width: 100%;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(15px);
    padding: 1rem 0;
    z-index: 1000;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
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
    font-size: 1.5rem;
    font-weight: bold;
    color: var(--p-main); /* Espresso */
    text-decoration: none;
    transition: transform 0.3s ease;
}

.logo:hover {
    transform: scale(1.1);
}

.nav-links {
    display: flex;
    list-style: none;
    gap: 2rem;
}

.nav-links a {
    text-decoration: none;
    color: var(--p-main);
    font-weight: 500;
    transition: all 0.3s ease;
    position: relative;
}

.nav-links a:hover {
    color: var(--p-accent); /* Antique Gold */
    transform: translateY(-2px);
}

.nav-links a::after {
    content: '';
    position: absolute;
    bottom: -5px;
    left: 0;
    width: 0;
    height: 2px;
    background: var(--p-accent); /* Antique Gold */
    transition: width 0.3s ease;
}

.nav-links a:hover::after {
    width: 100%;
}

/* Main Container */
.main-container {
    margin-top: 80px;
    min-height: calc(100vh - 80px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 2rem;
    position: relative;
    z-index: 1;
}

/* Registration Card */
.registration-container {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    border-radius: 24px;
    /* Gold-tinted shadow */
    box-shadow: 0 25px 80px rgba(174, 142, 78, 0.15);
    border: 1px solid rgba(174, 142, 78, 0.1); /* Gold-tinted border */
    padding: 3rem;
    width: 100%;
    max-width: 500px;
    position: relative;
    animation: slideInScale 0.8s ease-out;
    overflow: hidden;
}

@keyframes slideInScale {
    from {
        opacity: 0;
        transform: translateY(50px) scale(0.9);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

/* Progress Bar */
.progress-container {
    margin-bottom: 2rem;
}

.progress-bar {
    width: 100%;
    height: 6px;
    background: var(--s-border);
    border-radius: 3px;
    overflow: hidden;
    position: relative;
}

.progress-fill {
    height: 100%;
    /* Gold Gradient Fill */
    background: linear-gradient(90deg, var(--p-accent), var(--s-dark));
    border-radius: 3px;
    width: 0%;
    transition: all 0.6s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.progress-fill::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
    animation: shimmer 2s infinite;
}

@keyframes shimmer {
    0% { left: -100%; }
    100% { left: 100%; }
}

.progress-text {
    text-align: center;
    margin-top: 0.5rem;
    color: var(--s-medium-gray);
    font-size: 0.9rem;
    font-weight: 500;
}

/* Header */
.registration-header {
    text-align: center;
    margin-bottom: 2rem;
}

.pet-icon-container {
    position: relative;
    display: inline-block;
    margin-bottom: 1rem;
}

.pet-icon {
    font-size: 4rem;
    animation: petBounce 3s ease-in-out infinite;
    display: block;
    transition: transform 0.3s ease;
    color: var(--p-main); /* Espresso Icon Color */
}

.pet-icon:hover {
    transform: scale(1.2) rotate(10deg);
}

@keyframes petBounce {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-15px); }
}

.sparkles {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
}

.sparkle {
    position: absolute;
    font-size: 1rem;
    animation: sparkle 2s ease-in-out infinite;
    color: var(--p-accent); /* Gold Sparkles */
}

.sparkle:nth-child(1) { top: 10%; left: 20%; animation-delay: 0s; }
.sparkle:nth-child(2) { top: 20%; right: 15%; animation-delay: 0.5s; }
.sparkle:nth-child(3) { bottom: 15%; left: 25%; animation-delay: 1s; }

@keyframes sparkle {
    0%, 100% { opacity: 0; transform: scale(0) rotate(0deg); }
    50% { opacity: 1; transform: scale(1) rotate(180deg); }
}

.registration-title {
    font-size: 2.2rem;
    font-weight: bold;
    /* Gold Gradient Title */
    background: linear-gradient(135deg, var(--p-main), var(--p-accent));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 0.5rem;
    animation: titleGlow 3s ease-in-out infinite;
}

@keyframes titleGlow {
    0%, 100% { filter: brightness(1); }
    50% { filter: brightness(1.2); }
}

.registration-subtitle {
    color: var(--s-medium-gray);
    font-size: 1rem;
    animation: fadeInUp 0.8s ease-out 0.2s both;
}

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

/* Form Styles */
.registration-form {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.form-step {
    display: none;
    animation: stepSlideIn 0.5s ease-out;
}

.form-step.active {
    display: block;
}

@keyframes stepSlideIn {
    from {
        opacity: 0;
        transform: translateX(30px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.form-group {
    position: relative;
    animation: groupFadeIn 0.6s ease-out;
}

@keyframes groupFadeIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.form-label {
    display: block;
    margin-bottom: 0.5rem;
    color: var(--p-main);
    font-weight: 600;
    font-size: 0.95rem;
    transition: color 0.3s ease;
}

.form-input {
    width: 100%;
    padding: 1.2rem 1.5rem;
    border: 2px solid var(--s-border);
    border-radius: 15px;
    background: linear-gradient(145deg, #FAFAFA, var(--s-white));
    font-size: 1rem;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    color: var(--p-main);
    position: relative;
}

.form-input:focus {
    outline: none;
    border-color: var(--p-accent); /* Antique Gold Focus */
    background: var(--s-white);
    /* Gold Focus Shadow */
    box-shadow: 0 0 0 4px rgba(174, 142, 78, 0.1), 0 8px 25px rgba(174, 142, 78, 0.15);
    transform: translateY(-2px) scale(1.02);
}

.form-input:valid {
    border-color: var(--s-orange); /* Using Orange for a rich validation color */
    background: linear-gradient(145deg, var(--s-light), var(--s-white));
}

.form-input::placeholder {
    color: #9CA3AF;
    transition: opacity 0.3s ease;
}

.form-input:focus::placeholder {
    opacity: 0.7;
}

/* Input Icons */
.input-with-icon {
    position: relative;
}

.input-icon {
    position: absolute;
    right: 1.2rem;
    top: 50%;
    transform: translateY(-50%);
    font-size: 1.2rem;
    color: #9CA3AF;
    transition: all 0.3s ease;
    pointer-events: none;
}

.form-input:focus + .input-icon {
    color: var(--p-accent); /* Antique Gold Focus */
    transform: translateY(-50%) scale(1.1);
}

.form-input:valid + .input-icon {
    color: var(--s-orange); /* Orange/Gold Validation */
}

/* Password Strength Indicator */
.password-strength {
    margin-top: 0.5rem;
    height: 4px;
    background: var(--s-border);
    border-radius: 2px;
    overflow: hidden;
    transition: opacity 0.3s ease;
    opacity: 0;
}

.password-strength.show {
    opacity: 1;
}

.strength-bar {
    height: 100%;
    border-radius: 2px;
    transition: all 0.5s ease;
    width: 0%;
}

/* Strength Bar Colors (Maintaining high-contrast indicators) */
.strength-weak .strength-bar { background: var(--s-red); width: 25%; }
.strength-fair .strength-bar { background: var(--s-orange); width: 50%; }
.strength-good .strength-bar { background: var(--s-blue); width: 75%; }
.strength-strong .strength-bar { background: var(--p-accent); width: 100%; } /* Strong uses Gold */

/* Custom Select */
.custom-select {
    position: relative;
}

.select-input {
    appearance: none;
    /* Updated drop-down arrow color to neutral gray */
    background-image: url("data:image/svg+xml;charset=US-ASCII,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 4 5'><path fill='%239CA3AF' d='M2 0L0 2h4zm0 5L0 3h4z'/></svg>");
    background-repeat: no-repeat;
    background-position: right 1rem center;
    background-size: 12px;
    cursor: pointer;
}

.select-input:focus {
    /* Updated drop-down arrow focus color to Espresso */
    background-image: url("data:image/svg+xml;charset=US-ASCII,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 4 5'><path fill='%232E1A1A' d='M2 0L0 2h4zm0 5L0 3h4z'/></svg>");
}

/* Checkbox Styles */
.checkbox-group {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    margin: 1rem 0;
}

.custom-checkbox {
    position: relative;
    cursor: pointer;
}

.custom-checkbox input {
    opacity: 0;
    position: absolute;
}

.checkmark {
    width: 22px;
    height: 22px;
    background: var(--s-white);
    border: 2px solid var(--s-border);
    border-radius: 6px;
    position: relative;
    transition: all 0.3s ease;
}

.custom-checkbox:hover .checkmark {
    border-color: var(--p-accent); /* Antique Gold Hover */
    transform: scale(1.1);
}

.custom-checkbox input:checked + .checkmark {
    background: var(--p-accent); /* Antique Gold Checked */
    border-color: var(--p-accent);
}

.checkmark::after {
    content: '✓';
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%) scale(0);
    color: white;
    font-weight: bold;
    transition: transform 0.2s ease;
}

.custom-checkbox input:checked + .checkmark::after {
    transform: translate(-50%, -50%) scale(1);
}

.checkbox-label {
    color: var(--s-medium-gray);
    font-size: 0.9rem;
    line-height: 1.4;
}

/* Buttons */
.form-buttons {
    display: flex;
    gap: 1rem;
    margin-top: 1.5rem;
}

.btn {
    flex: 1;
    padding: 1.2rem;
    border: none;
    border-radius: 15px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.btn-primary {
    /* Primary CTA Button: Gold Gradient */
    background: linear-gradient(135deg, var(--p-accent) 0%, var(--s-dark) 100%);
    color: white;
    /* Gold Shadow */
    box-shadow: 0 4px 15px rgba(174, 142, 78, 0.3);
}

.btn-primary:hover {
    background: linear-gradient(135deg, var(--s-dark) 0%, #7E623E 100%); /* Darker Gold Gradient */
    transform: translateY(-3px);
    box-shadow: 0 8px 30px rgba(174, 142, 78, 0.4);
}

.btn-primary:active {
    transform: translateY(-1px);
}

.btn-secondary {
    background: transparent;
    color: var(--s-medium-gray);
    border: 2px solid var(--s-border);
}

.btn-secondary:hover {
    background: var(--light-bg);
    border-color: var(--p-accent); /* Antique Gold Border */
    color: var(--p-accent); /* Antique Gold Text */
    transform: translateY(-2px);
}

.btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none !important;
}

/* Loading Animation */
.btn.loading::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 20px;
    height: 20px;
    margin: -10px 0 0 -10px;
    border: 2px solid transparent;
    border-top: 2px solid currentColor;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

.btn.loading {
    color: transparent;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Success Animation (Gold Checkmark) */
.success-checkmark {
    display: none;
    font-size: 4rem;
    color: var(--p-accent); /* Antique Gold Checkmark */
    text-align: center;
    animation: successPop 0.6s ease-out;
}

@keyframes successPop {
    0% { transform: scale(0) rotate(0deg); }
    50% { transform: scale(1.2) rotate(180deg); }
    100% { transform: scale(1) rotate(360deg); }
}

.success-message {
    text-align: center;
    padding: 2rem;
    display: none;
}

.success-message h3 {
    color: var(--p-accent); /* Antique Gold Header */
    margin-bottom: 1rem;
    font-size: 1.5rem;
}

.success-message p {
    color: var(--s-medium-gray);
    margin-bottom: 2rem;
}

/* Error Messages */
.error-message {
    background: linear-gradient(135deg, var(--color-red-light), #FCE8E8);
    border: 1px solid var(--s-red);
    color: var(--s-red);
    padding: 1rem;
    border-radius: 12px;
    font-size: 0.9rem;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    animation: errorShake 0.5s ease-out;
}

@keyframes errorShake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-5px); }
    75% { transform: translateX(5px); }
}

.error-message.hidden {
    display: none;
}

/* Responsive Design */
@media (max-width: 768px) {
    .registration-container {
        padding: 2rem;
        margin: 1rem;
    }

    .nav-container {
        padding: 0 1rem;
    }

    .nav-links {
        display: none;
    }

    .form-buttons {
        flex-direction: column;
    }

    .floating-element {
        font-size: 1.5rem;
    }

    .pet-icon {
        font-size: 3rem;
    }
}

/* Fun Interactive Elements (Color preserved where appropriate, swapped where green) */
.celebration {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
    z-index: 9999;
}

.confetti {
    position: absolute;
    font-size: 1.5rem;
    animation: confettiFall 3s ease-out forwards;
}

@keyframes confettiFall {
    0% {
        transform: translateY(-100px) rotate(0deg);
        opacity: 1;
    }
    100% {
        transform: translateY(100vh) rotate(360deg);
        opacity: 0;
    }
}

/* Tooltips */
.tooltip {
    position: relative;
    cursor: help;
}

.tooltip::before {
    content: attr(data-tooltip);
    position: absolute;
    bottom: 100%;
    left: 50%;
    transform: translateX(-50%);
    background: var(--p-main); /* Espresso BG */
    color: white;
    padding: 0.5rem;
    border-radius: 8px;
    font-size: 0.8rem;
    white-space: nowrap;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
    z-index: 1000;
}

.tooltip:hover::before {
    opacity: 1;
    visibility: visible;
    transform: translateX(-50%) translateY(-5px);
}

    </style>
</head>
<body>
    <div class="bg-animations">
        <div class="floating-element paw">🐾</div>
        <div class="floating-element heart">💖</div>
        <div class="floating-element star">⭐</div>
        <div class="floating-element bone">🦴</div>
        <div class="floating-element paw">🐾</div>
        <div class="floating-element heart">💖</div>
    </div>

    <div class="celebration" id="celebration"></div>

    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">🐾 FurEverFriends</a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="login.php">Login</a></li>
            </ul>
        </div>
    </nav>

    <div class="main-container">
        <div class="registration-container">
            <div class="progress-container">
                <div class="progress-bar">
                    <div class="progress-fill" id="progressFill"></div>
                </div>
                <div class="progress-text" id="progressText">Step 1 of 3</div>
            </div>

            <div class="registration-header">
                <div class="pet-icon-container">
                    <span class="pet-icon" id="petIcon">🐕</span>
                    <div class="sparkles">
                        <span class="sparkle">✨</span>
                        <span class="sparkle">✨</span>
                        <span class="sparkle">✨</span>
                    </div>
                </div>
                <h1 class="registration-title">Join Our Pet Family!</h1>
                <p class="registration-subtitle" id="subtitleText">Let's create your account in a few easy steps</p>
            </div>
            
            <?php if (!empty($error)): ?>
                <div class="error-message">
                    <span>⚠️</span>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <form class="registration-form" id="registrationForm" method="post" action="registration.php">
                
                <div class="form-step active" id="step1">
                    <div class="form-group">
                        <label class="form-label" for="fullName">Full Name</label>
                        <div class="input-with-icon">
                            <input type="text" id="fullName" name="full_name" class="form-input" placeholder="Enter your full name" required>
                            <span class="input-icon">👤</span>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="email">Email Address</label>
                        <div class="input-with-icon">
                            <input type="email" id="email" name="email" class="form-input" placeholder="your@email.com" required>
                            <span class="input-icon">📧</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="phone">Phone Number</label>
                        <div class="input-with-icon">
                            <input type="tel" id="phone" name="phone" class="form-input" placeholder="+91 98765 43210" required>
                            <span class="input-icon">📱</span>
                        </div>
                    </div>
                </div>

                <div class="form-step" id="step2">
                    <div class="form-group">
                        <label class="form-label" for="password">Password</label>
                        <div class="input-with-icon">
                            <input type="password" id="password" name="password" class="form-input" placeholder="Create a strong password" required>
                            <span class="input-icon" id="passwordToggle">👁️</span>
                        </div>
                        <div class="password-strength" id="passwordStrength">
                            <div class="strength-bar"></div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="confirmPassword">Confirm Password</label>
                        <div class="input-with-icon">
                            <input type="password" id="confirmPassword" name="confirm_password" class="form-input" placeholder="Repeat your password" required>
                            <span class="input-icon">🔒</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="dateOfBirth">Date of Birth</label>
                        <div class="input-with-icon">
                            <input type="date" id="dateOfBirth" name="date_of_birth" class="form-input" required>
                            <span class="input-icon">🎂</span>
                        </div>
                    </div>
                </div>

                <div class="form-step" id="step3">
                    <div class="form-group">
                        <label class="form-label" for="petType">Do you have a pet?</label>
                        <div class="custom-select">
                            <select id="petType" name="pet_type" class="form-input select-input" required>
                                <option value="">Select...</option>
                                <option value="dog">🐕 Dog</option>
                                <option value="cat">🐱 Cat</option>
                                <option value="bird">🐦 Bird</option>
                                <option value="rabbit">🐰 Rabbit</option>
                                <option value="fish">🐠 Fish</option>
                                <option value="other">🐾 Other</option>
                                <option value="none">❌ No pets yet</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="address">Address</label>
                        <div class="input-with-icon">
                            <textarea id="address" name="address" class="form-input" placeholder="Enter your address" rows="3" required></textarea>
                            <span class="input-icon">🏠</span>
                        </div>
                    </div>

                    <div class="checkbox-group">
                        <label class="custom-checkbox">
                            <input type="checkbox" id="terms" name="terms" required>
                            <span class="checkmark"></span>
                        </label>
                        <label for="terms" class="checkbox-label">
                            I agree to the <a href="#" style="color: #2D6A4F;">Terms of Service</a> and <a href="#" style="color: #2D6A4F;">Privacy Policy</a>
                        </label>
                    </div>

                    <div class="checkbox-group">
                        <label class="custom-checkbox">
                            <input type="checkbox" id="newsletter" name="newsletter">
                            <span class="checkmark"></span>
                        </label>
                        <label for="newsletter" class="checkbox-label">
                            Subscribe to our newsletter for pet care tips and updates
                        </label>
                    </div>
                </div>

                <div class="form-buttons">
                    <button type="button" class="btn btn-secondary" id="prevBtn" style="display: none;">Previous</button>
                    <button type="button" class="btn btn-primary" id="nextBtn">Next</button>
                    <button type="submit" class="btn btn-primary" id="submitBtn" style="display: none;">Create Account</button>
                </div>
            </form>

            <div class="success-message" id="successMessage">
                <div class="success-checkmark">✅</div>
                <h3>Welcome to FurEverFriends!</h3>
                <p>Your account has been created successfully! Check your email for verification.</p>
                <a href="login.php" class="btn btn-primary">Login Now</a>
            </div>
        </div>
    </div>

    <script>
        // Multi-step form functionality
        let currentStep = 1;
        const totalSteps = 3;
        
        const steps = document.querySelectorAll('.form-step');
        const nextBtn = document.getElementById('nextBtn');
        const prevBtn = document.getElementById('prevBtn');
        const submitBtn = document.getElementById('submitBtn');
        const progressFill = document.getElementById('progressFill');
        const progressText = document.getElementById('progressText');
        const petIcon = document.getElementById('petIcon');
        const subtitleText = document.getElementById('subtitleText');
        const registrationForm = document.getElementById('registrationForm');

        // Pet icons for each step
        const petIcons = ['🐕', '🔐', '🏠'];
        const subtitles = [
            "Let's get to know you better",
            "Secure your account with a strong password",
            "Tell us about your furry friends"
        ];

        // Initialize form
        updateProgress();
        showStep(currentStep);

        // Next button functionality
        nextBtn.addEventListener('click', () => {
            if (validateCurrentStep()) {
                if (currentStep < totalSteps) {
                    currentStep++;
                    showStep(currentStep);
                    updateProgress();
                    animateStepTransition();
                }
            }
        });

        // Previous button functionality
        prevBtn.addEventListener('click', () => {
            if (currentStep > 1) {
                currentStep--;
                showStep(currentStep);
                updateProgress();
                animateStepTransition();
            }
        });

        // Show specific step
        function showStep(step) {
            steps.forEach((stepEl, index) => {
                stepEl.classList.toggle('active', index + 1 === step);
            });

            // Update buttons
            prevBtn.style.display = step === 1 ? 'none' : 'block';
            nextBtn.style.display = step === totalSteps ? 'none' : 'block';
            submitBtn.style.display = step === totalSteps ? 'block' : 'none';

            // Update pet icon and subtitle
            petIcon.textContent = petIcons[step - 1];
            subtitleText.textContent = subtitles[step - 1];
        }

        // Update progress bar
        function updateProgress() {
            const progress = (currentStep / totalSteps) * 100;
            progressFill.style.width = progress + '%';
            progressText.textContent = `Step ${currentStep} of ${totalSteps}`;

            // Add completion celebration
            if (progress === 100) {
                setTimeout(() => {
                    createCelebration();
                }, 500);
            }
        }

        // Animate step transition
        function animateStepTransition() {
            petIcon.style.transform = 'scale(1.5) rotate(360deg)';
            setTimeout(() => {
                petIcon.style.transform = 'scale(1) rotate(0deg)';
            }, 600);

            // Shake progress bar
            progressFill.style.animation = 'none';
            setTimeout(() => {
                progressFill.style.animation = '';
            }, 100);
        }

        // Validate current step
        function validateCurrentStep() {
            const currentStepEl = document.getElementById(`step${currentStep}`);
            // Select all required inputs within the current step
            const inputs = currentStepEl.querySelectorAll('[required]');
            let isValid = true;
            let firstInvalidInput = null;

            // Clear previous errors for this step
            const existingError = currentStepEl.querySelector('.error-message');
            if (existingError) existingError.remove();

            inputs.forEach(input => {
                let inputElement = input;
                if (input.type === 'checkbox') {
                    if (!input.checked) {
                        isValid = false;
                        // For checkboxes, use the label or custom element for error animation
                        inputElement = input.closest('.checkbox-group') || input;
                    }
                } else if (!input.value.trim()) {
                    isValid = false;
                }
                
                if (!isValid && !firstInvalidInput) {
                    firstInvalidInput = inputElement;
                }
            });

            // Special validation for password confirmation (only on step 2)
            if (currentStep === 2) {
                const password = document.getElementById('password').value;
                const confirmPassword = document.getElementById('confirmPassword').value;
                
                if (password !== confirmPassword) {
                    isValid = false;
                    firstInvalidInput = firstInvalidInput || document.getElementById('confirmPassword');
                }
            }

            if (!isValid) {
                // Display error message globally or at the top of the step
                showError('Please correct the highlighted fields.', currentStepEl);
                if (firstInvalidInput) {
                    animateError(firstInvalidInput);
                    firstInvalidInput.focus();
                }
                shakeForm();
            } else {
                // If valid, apply success styles and sounds
                inputs.forEach(animateSuccess);
                playSuccessSound();
            }

            return isValid;
        }

        // Animation functions
        function animateError(element) {
            // Use the parent container for border/shadow if it's an input group
            const target = element.closest('.form-group') || element;
            target.style.borderColor = '#EF4444';
            target.style.animation = 'shake 0.5s ease-out';
            
            setTimeout(() => {
                target.style.animation = '';
                target.style.borderColor = ''; // Reset border to default/valid state
            }, 500);
        }

        function animateSuccess(element) {
            const target = element.closest('.form-group') || element;
            target.style.borderColor = '#10B981';
            target.style.boxShadow = '0 0 0 3px rgba(16, 185, 129, 0.1)';
            setTimeout(() => {
                target.style.boxShadow = '';
            }, 1000);
        }

        function shakeForm() {
            const container = document.querySelector('.registration-container');
            container.style.animation = 'errorShake 0.5s ease-out';
            setTimeout(() => {
                container.style.animation = '';
            }, 500);
        }

        // Password strength indicator
        const passwordInput = document.getElementById('password');
        const passwordStrength = document.getElementById('passwordStrength');
        const passwordToggle = document.getElementById('passwordToggle');

        passwordInput.addEventListener('input', () => {
            const password = passwordInput.value;
            const strength = calculatePasswordStrength(password);
            updatePasswordStrength(strength);
            
            if (password.length > 0) {
                passwordStrength.classList.add('show');
            } else {
                passwordStrength.classList.remove('show');
            }
        });

        // Password toggle
        passwordToggle.addEventListener('click', () => {
            const type = passwordInput.type === 'password' ? 'text' : 'password';
            passwordInput.type = type;
            passwordToggle.textContent = type === 'password' ? '👁️' : '🙈';
        });

        function calculatePasswordStrength(password) {
            let score = 0;
            if (password.length >= 8) score++;
            if (/[a-z]/.test(password)) score++;
            if (/[A-Z]/.test(password)) score++;
            if (/\d/.test(password)) score++;
            if (/[^a-zA-Z\d]/.test(password)) score++;
            
            if (score < 2) return 'weak';
            if (score < 3) return 'fair';
            if (score < 4) return 'good';
            return 'strong';
        }

        function updatePasswordStrength(strength) {
            passwordStrength.className = 'password-strength show strength-' + strength;
        }

        // Pet type change animation
        document.getElementById('petType').addEventListener('change', function() {
            const selectedValue = this.value;
            const petEmojis = {
                'dog': '🐕',
                'cat': '🐱',
                'bird': '🐦',
                'rabbit': '🐰',
                'fish': '🐠',
                'other': '🐾',
                'none': '❌'
            };
            
            if (petEmojis[selectedValue]) {
                petIcon.textContent = petEmojis[selectedValue];
                petIcon.style.transform = 'scale(1.3) rotate(360deg)';
                setTimeout(() => {
                    petIcon.style.transform = 'scale(1) rotate(0deg)';
                }, 600);
            }
        });

        // Form submission (Modified to allow PHP processing)
        registrationForm.addEventListener('submit', function(e) {
            // Validate the final step before submitting to PHP
            if (!validateCurrentStep()) {
                e.preventDefault();
                return;
            }

            // If the form is valid, the default POST submission to registration.php will occur.
            // Show loading state while waiting for server response
            submitBtn.classList.add('loading');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Creating...';

            // The success message/celebration is now handled by the PHP redirect to login.php?success=1
            // or by the PHP code failing and setting the $error variable.
            // Removed the simulated API call to rely on actual PHP submission.
        });

        // Error handling
        function showError(message, container = document.querySelector('.registration-container')) {
            const existingError = container.querySelector('.error-message');
            if (existingError) {
                existingError.remove();
            }

            const errorDiv = document.createElement('div');
            errorDiv.className = 'error-message';
            errorDiv.innerHTML = `<span>⚠️</span><span>${message}</span>`;
            
            // Insert before the form/content
            container.insertBefore(errorDiv, container.querySelector('.registration-header') || container.querySelector('.registration-form'));

            setTimeout(() => {
                errorDiv.remove();
            }, 5000);
        }

        // Celebration effects
        function createCelebration() {
            const celebration = document.getElementById('celebration');
            const emojis = ['🎉', '🎊', '✨', '🌟', '🎈', '🎁', '🐾', '💖'];
            
            for (let i = 0; i < 15; i++) {
                setTimeout(() => {
                    const confetti = document.createElement('div');
                    confetti.className = 'confetti';
                    confetti.textContent = emojis[Math.floor(Math.random() * emojis.length)];
                    confetti.style.left = Math.random() * 100 + '%';
                    confetti.style.animationDelay = Math.random() * 0.5 + 's';
                    confetti.style.animationDuration = (Math.random() * 2 + 2) + 's';
                    celebration.appendChild(confetti);
                    
                    setTimeout(() => confetti.remove(), 3000);
                }, i * 100);
            }
        }

        function createMegaCelebration() {
            const celebration = document.getElementById('celebration');
            const emojis = ['🎉', '🎊', '✨', '🌟', '🎈', '🎁', '🐾', '💖', '🐕', '🐱', '🦴', '🏆'];
            
            for (let i = 0; i < 50; i++) {
                setTimeout(() => {
                    const confetti = document.createElement('div');
                    confetti.className = 'confetti';
                    confetti.textContent = emojis[Math.floor(Math.random() * emojis.length)];
                    confetti.style.left = Math.random() * 100 + '%';
                    confetti.style.animationDelay = Math.random() * 1 + 's';
                    confetti.style.animationDuration = (Math.random() * 3 + 2) + 's';
                    confetti.style.fontSize = (Math.random() * 1.5 + 1) + 'rem';
                    celebration.appendChild(confetti);
                    
                    setTimeout(() => confetti.remove(), 5000);
                }, i * 50);
            }
        }

        // Sound effects (visual feedback)
        function playSuccessSound() {
            // Visual feedback for success
            document.body.style.animation = 'successPulse 0.3s ease-out';
            setTimeout(() => {
                document.body.style.animation = '';
            }, 300);
        }

        // Enhanced input interactions
        document.querySelectorAll('.form-input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentNode.style.transform = 'scale(1.02)';
                this.parentNode.style.zIndex = '10';
            });

            input.addEventListener('blur', function() {
                this.parentNode.style.transform = 'scale(1)';
                this.parentNode.style.zIndex = '1';
            });

            // Typing animation
            input.addEventListener('input', function() {
                const icon = this.parentNode.querySelector('.input-icon');
                if (icon) {
                    icon.style.animation = 'bounce 0.3s ease-out';
                    setTimeout(() => {
                        icon.style.animation = '';
                    }, 300);
                }
            });
        });

        // Add custom CSS animations
        const additionalStyles = `
            @keyframes shake {
                0%, 100% { transform: translateX(0); }
                25% { transform: translateX(-5px); }
                75% { transform: translateX(5px); }
            }
            
            @keyframes successPulse {
                0% { filter: brightness(1); }
                50% { filter: brightness(1.1); }
                100% { filter: brightness(1); }
            }
            
            @keyframes bounce {
                0%, 100% { transform: translateY(-50%) scale(1); }
                50% { transform: translateY(-50%) scale(1.2); }
            }
        `;
        
        const styleSheet = document.createElement('style');
        styleSheet.textContent = additionalStyles;
        document.head.appendChild(styleSheet);

        // Initialize tooltips
        document.querySelectorAll('.form-label').forEach(label => {
            const input = document.getElementById(label.getAttribute('for'));
            if (input && input.type === 'password') {
                label.setAttribute('data-tooltip', 'Use 8+ characters with mix of letters, numbers & symbols');
                label.classList.add('tooltip');
            }
        });

        // Phone number formatting
        document.getElementById('phone').addEventListener('input', function() {
            let value = this.value.replace(/\D/g, '');
            if (value.length <= 10) {
                if (value.length > 5) {
                    value = value.replace(/(\d{5})(\d{5})/, '$1 $2');
                }
                this.value = value;
            }
        });

        // Easter egg: Click pet icon 5 times for surprise
        let clickCount = 0;
        petIcon.addEventListener('click', function() {
            clickCount++;
            this.style.transform = `scale(${1 + clickCount * 0.1}) rotate(${clickCount * 36}deg)`;
            
            if (clickCount >= 5) {
                createMegaCelebration();
                showError('🎉 You found the easter egg! Welcome to the FurEverFriends family! 🎉');
                clickCount = 0;
                setTimeout(() => {
                    this.style.transform = 'scale(1) rotate(0deg)';
                }, 2000);
            }
            
            setTimeout(() => {
                if (clickCount < 5) {
                    this.style.transform = 'scale(1) rotate(0deg)';
                }
            }, 300);
        });
    </script>
</body>
</html>