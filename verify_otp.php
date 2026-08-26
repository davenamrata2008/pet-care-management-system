<?php
session_start();

// DB Connection
$host = "localhost";
$username = "root";
$password = "";
$database = "pet_care_db";
$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Check if email is in session
if (!isset($_SESSION['otp_email'])) {
    header("Location: login.php"); // redirect to login if no email in session
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Combine 6-digit OTP
    $entered_otp = trim(
        $_POST['otp1'] .
        $_POST['otp2'] .
        $_POST['otp3'] .
        $_POST['otp4'] .
        $_POST['otp5'] .
        $_POST['otp6']
    );

    $email = $_SESSION['otp_email'];

    // Get OTP and user details from database
    $query = "SELECT * FROM users WHERE email='$email'";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) == 1) {
        $row = mysqli_fetch_assoc($result);
        // Trim database OTP just in case it has trailing spaces
        $db_otp = trim($row['otp_code']);

        // Check if the entered OTP matches the database OTP and is not NULL (i.e., not already used)
        if ($entered_otp === $db_otp && !is_null($db_otp)) {
            // ✅ Set sessions for dashboard access
            $_SESSION['loggedin'] = true;
            $_SESSION['user_id']  = $row['user_id'];
            $_SESSION['name'] = $row['name']; 
            $_SESSION['email']    = $row['email'];

            // Clear OTP in database
            mysqli_query($conn, "UPDATE users SET otp_code=NULL WHERE email='$email'");

            // Redirect to dashboard
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Invalid OTP. Please try again or log in again to resend.";
        }
    } else {
        $error = "User not found or session expired. Please log in again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OTP Verification - The Gilded Paw</title>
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
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            overflow: hidden;
            position: relative;
        }

        /* Floating Background */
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

        /* Main Container */
        .otp-container {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.98), rgba(250, 249, 246, 0.95));
            backdrop-filter: blur(20px);
            border-radius: 28px;
            box-shadow: var(--shadow-lg);
            border: 1px solid rgba(174, 142, 78, 0.15);
            width: 100%;
            max-width: 520px;
            overflow: hidden;
            position: relative;
            z-index: 1;
            animation: containerSlideIn 0.6s ease-out;
        }

        .otp-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--color-accent), var(--color-secondary), var(--color-accent));
            border-radius: 28px 28px 0 0;
        }

        @keyframes containerSlideIn {
            from {
                opacity: 0;
                transform: translateY(40px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Header Section */
        .otp-header {
            padding: 3rem 2.5rem 2rem;
            text-align: center;
            position: relative;
        }

        .header-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            display: block;
            animation: gentleBounce 3s ease-in-out infinite;
        }

        @keyframes gentleBounce {
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(-8px) scale(1.05); }
        }

        .header-title {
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

        .header-subtitle {
            color: var(--color-text-light);
            font-size: 1rem;
        }

        /* Body Section */
        .otp-body {
            padding: 0 2.5rem 3rem;
            text-align: center;
        }

        .verification-subtitle {
            color: var(--color-text-light);
            margin-bottom: 2rem;
            line-height: 1.6;
            font-size: 0.95rem;
        }

        .email-highlight {
            background: linear-gradient(135deg, var(--color-accent), var(--color-secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 700;
        }

        /* Error Message */
        .error-message {
            background: linear-gradient(135deg, #FEE2E2, #FECACA);
            border: 1px solid #FCA5A5;
            color: var(--color-red);
            padding: 1rem 1.25rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 500;
            animation: slideInDown 0.4s ease-out;
            font-size: 0.9rem;
        }

        @keyframes slideInDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .error-message.hidden {
            display: none;
        }

        /* OTP Inputs */
        .otp-inputs-container {
            margin-bottom: 2rem;
        }

        .otp-inputs {
            display: flex;
            justify-content: center;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
        }

        .otp-input {
            width: 60px;
            height: 60px;
            text-align: center;
            font-size: 1.5rem;
            font-weight: 700;
            border: 2px solid rgba(174, 142, 78, 0.2);
            border-radius: 14px;
            background: var(--color-white);
            outline: none;
            transition: var(--transition);
            color: var(--color-primary);
            font-family: 'Inter', sans-serif;
        }

        .otp-input:focus {
            border-color: var(--color-accent);
            background: var(--color-white);
            box-shadow: 0 0 0 4px rgba(174, 142, 78, 0.1);
            transform: translateY(-3px) scale(1.05);
        }

        .otp-input:valid {
            border-color: var(--color-secondary);
            background: linear-gradient(145deg, rgba(174, 142, 78, 0.05), var(--color-white));
        }

        .otp-input.error {
            border-color: var(--color-red);
            animation: inputShake 0.5s ease-out;
        }

        @keyframes inputShake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        /* Progress Indicator */
        .progress-container {
            margin-bottom: 1.5rem;
            opacity: 0;
            transition: opacity 0.5s ease;
        }

        .progress-container.show {
            opacity: 1;
        }

        .progress-text {
            font-size: 0.85rem;
            color: var(--color-text-light);
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .progress-bar {
            width: 100%;
            height: 6px;
            background: rgba(174, 142, 78, 0.15);
            border-radius: 3px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--color-accent), var(--color-secondary));
            border-radius: 3px;
            width: 0%;
            transition: width 0.3s ease;
        }

        /* Submit Button */
        .submit-btn {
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
        }

        .submit-btn:hover {
            background: linear-gradient(135deg, var(--color-secondary), var(--color-primary));
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(174, 142, 78, 0.35);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        .submit-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
        }

        .submit-btn.loading {
            color: transparent;
        }

        .submit-btn.loading::after {
            content: '';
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

        /* Additional Actions */
        .additional-actions {
            margin-top: 2rem;
            text-align: center;
        }

        .timer-container {
            margin-bottom: 1.5rem;
            padding: 1rem;
            background: linear-gradient(135deg, rgba(174, 142, 78, 0.04), rgba(174, 142, 78, 0.08));
            border-radius: 12px;
            border: 1px solid rgba(174, 142, 78, 0.15);
        }

        .timer-text {
            font-size: 0.85rem;
            color: var(--color-text-light);
            margin-bottom: 0.5rem;
        }

        .timer-display {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--color-accent);
            font-family: 'Playfair Display', serif;
        }

        .timer-container.warning .timer-display {
            color: var(--color-red);
        }

        .resend-link {
            color: var(--color-accent);
            text-decoration: none;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            transition: var(--transition);
            display: inline-block;
            margin-bottom: 1rem;
        }

        .resend-link:hover {
            background: rgba(174, 142, 78, 0.08);
            transform: translateY(-2px);
        }

        .back-link {
            color: var(--color-text-light);
            text-decoration: none;
            font-size: 0.9rem;
            display: inline-block;
            transition: var(--transition);
        }

        .back-link:hover {
            color: var(--color-accent);
        }

        /* Success Animation */
        .success-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(46, 26, 26, 0.95);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s ease;
        }

        .success-overlay.show {
            opacity: 1;
            pointer-events: all;
        }

        .success-content {
            text-align: center;
            color: white;
            animation: successPop 0.6s ease-out;
        }

        @keyframes successPop {
            0% { transform: scale(0); opacity: 0; }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); opacity: 1; }
        }

        .success-icon {
            font-size: 5rem;
            margin-bottom: 1rem;
            display: block;
        }

        .success-title {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .success-subtitle {
            color: rgba(255, 255, 255, 0.8);
        }

        /* Responsive Design */
        @media (max-width: 480px) {
            .otp-container {
                margin: 1rem;
            }

            .otp-body {
                padding: 0 2rem 2.5rem;
            }

            .otp-inputs {
                gap: 0.5rem;
            }

            .otp-input {
                width: 50px;
                height: 50px;
                font-size: 1.2rem;
            }

            .header-title {
                font-size: 2rem;
            }

            .header-icon {
                font-size: 3.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="bg-animations">
        <div class="floating-element">🐾</div>
        <div class="floating-element">🔐</div>
        <div class="floating-element">🐾</div>
        <div class="floating-element">✨</div>
        <div class="floating-element">🐾</div>
    </div>

    <div class="success-overlay" id="successOverlay">
        <div class="success-content">
            <span class="success-icon">✅</span>
            <h2 class="success-title">Verification Successful!</h2>
            <p class="success-subtitle">Redirecting to your dashboard...</p>
        </div>
    </div>

    <div class="otp-container">
        <div class="otp-header">
            <div class="header-icon">🔐</div>
            <h1 class="header-title">Verify Your Email</h1>
            <p class="header-subtitle">Enter the code we sent you</p>
        </div>

        <div class="otp-body">
            <p class="verification-subtitle">
                We sent a 6-digit code to<br>
                <span class="email-highlight"><?php echo htmlspecialchars($_SESSION['otp_email'] ?? 'your@email.com'); ?></span>
            </p>

            <?php if (!empty($error)): ?>
            <div class="error-message">
                <span>⚠️</span>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
            <?php endif; ?>

            <form method="post" id="otpForm">
                <div class="otp-inputs-container">
                    <div class="otp-inputs">
                        <input type="text" name="otp1" class="otp-input" maxlength="1" required autocomplete="off" inputmode="numeric" pattern="[0-9]">
                        <input type="text" name="otp2" class="otp-input" maxlength="1" required autocomplete="off" inputmode="numeric" pattern="[0-9]">
                        <input type="text" name="otp3" class="otp-input" maxlength="1" required autocomplete="off" inputmode="numeric" pattern="[0-9]">
                        <input type="text" name="otp4" class="otp-input" maxlength="1" required autocomplete="off" inputmode="numeric" pattern="[0-9]">
                        <input type="text" name="otp5" class="otp-input" maxlength="1" required autocomplete="off" inputmode="numeric" pattern="[0-9]">
                        <input type="text" name="otp6" class="otp-input" maxlength="1" required autocomplete="off" inputmode="numeric" pattern="[0-9]">
                    </div>

                    <div class="progress-container" id="progressContainer">
                        <div class="progress-text" id="progressText">0/6 digits entered</div>
                        <div class="progress-bar">
                            <div class="progress-fill" id="progressFill"></div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="submit-btn" id="submitBtn">
                    Verify & Continue
                </button>
            </form>

            <div class="additional-actions">
                <div class="timer-container" id="timerContainer">
                    <div class="timer-text">Code expires in:</div>
                    <div class="timer-display" id="timerDisplay">05:00</div>
                </div>

                <a href="#" class="resend-link" id="resendLink">
                    Resend Code
                </a>
                <br>
                <a href="login.php" class="back-link">
                    ← Back to Login
                </a>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const inputs = document.querySelectorAll(".otp-input");
            const submitBtn = document.getElementById('submitBtn');
            const progressContainer = document.getElementById('progressContainer');
            const progressFill = document.getElementById('progressFill');
            const progressText = document.getElementById('progressText');
            const form = document.getElementById('otpForm');
            
            let filledInputs = 0;

            function updateProgress() {
                filledInputs = Array.from(inputs).filter(input => input.value.length === 1).length;
                
                if (filledInputs > 0) {
                    progressContainer.classList.add('show');
                }
                
                const percentage = (filledInputs / 6) * 100;
                progressFill.style.width = percentage + '%';
                progressText.textContent = `${filledInputs}/6 digits entered`;
            }

            inputs.forEach((input, index) => {
                input.addEventListener("input", function () {
                    this.value = this.value.replace(/[^0-9]/g, '');
                    
                    if (this.value.length === 1) {
                        this.classList.remove('error');
                        if (index < inputs.length - 1) {
                            inputs[index + 1].focus();
                        }
                    }
                    
                    updateProgress();
                });

                input.addEventListener("keydown", function (e) {
                    if (e.key === "Backspace") {
                        if (!this.value && index > 0) {
                            inputs[index - 1].focus();
                            inputs[index - 1].value = '';
                        } else {
                            this.value = '';
                        }
                        updateProgress();
                    }
                });

                input.addEventListener('paste', function(e) {
                    e.preventDefault();
                    const pastedData = e.clipboardData.getData('text');
                    const digits = pastedData.replace(/[^0-9]/g, '').slice(0, 6);
                    
                    digits.split('').forEach((digit, idx) => {
                        if (inputs[idx]) {
                            inputs[idx].value = digit;
                        }
                    });
                    
                    if (digits.length > 0) {
                        inputs[Math.min(digits.length, 5)].focus();
                    }
                    updateProgress();
                });
            });

            form.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const allFilled = Array.from(inputs).every(input => input.value.length === 1);
                
                if (!allFilled) {
                    inputs.forEach(input => {
                        if (!input.value) {
                            input.classList.add('error');
                        }
                    });
                    return;
                }
                
                submitBtn.classList.add('loading');
                submitBtn.disabled = true;
                
                setTimeout(() => {
                    document.getElementById('successOverlay').classList.add('show');
                    
                    setTimeout(() => {
                        form.submit();
                    }, 1500);
                }, 500);
            });

            // Timer
            let timeLeft = 300;
            const timerDisplay = document.getElementById('timerDisplay');
            const timerContainer = document.getElementById('timerContainer');
            
            function updateTimer() {
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;
                timerDisplay.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
                
                if (timeLeft <= 60) {
                    timerContainer.classList.add('warning');
                }
                
                if (timeLeft <= 0) {
                    inputs.forEach(input => {
                        input.disabled = true;
                        input.style.opacity = '0.5';
                    });
                    submitBtn.disabled = true;
                    submitBtn.style.opacity = '0.5';
                } else {
                    timeLeft--;
                    setTimeout(updateTimer, 1000);
                }
            }
            
            updateTimer();

            // Resend OTP
            document.getElementById('resendLink').addEventListener('click', function(e) {
                e.preventDefault();
                
                this.textContent = 'Sending...';
                this.style.pointerEvents = 'none';
                
                setTimeout(() => {
                    timeLeft = 300;
                    timerContainer.classList.remove('warning');
                    
                    inputs.forEach(input => {
                        input.disabled = false;
                        input.style.opacity = '1';
                        input.value = '';
                    });
                    
                    submitBtn.disabled = false;
                    submitBtn.style.opacity = '1';
                    
                    this.textContent = 'Resend Code';
                    this.style.pointerEvents = 'auto';
                    
                    updateProgress();
                    updateTimer();
                }, 2000);
            });

            // Auto-focus first input
            setTimeout(() => inputs[0].focus(), 500);
        });
    </script>
</body>
</html>