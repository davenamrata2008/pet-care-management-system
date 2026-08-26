<?php
session_start();

// ------------------------------------
// 1. SESSION & AUTH CHECK
// ------------------------------------
if (!isset($_SESSION['user_id']) || !isset($_SESSION['name'])) {
    // Redirect if user is not logged in
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = "";
$success = "";

// ------------------------------------
// 2. DB CONNECTION
// ------------------------------------
$host = "localhost";
$username_db = "root"; 
$password_db = "";
$database = "pet_care_db";

$conn = mysqli_connect($host, $username_db, $password_db, $database);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// ------------------------------------
// 3. HANDLE FORM SUBMISSION
// ------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // --- Collect and Determine Pet Type ---
    $pet_name = trim($_POST['petName']);
    $pet_type_input = trim($_POST['petType']);
    $other_type = trim($_POST['otherType'] ?? '');
    
    // Determine final pet_type for database
    $pet_type = ($pet_type_input === 'other' && !empty($other_type)) ? $other_type : $pet_type_input;
    
    $breed = trim($_POST['petBreed'] ?? NULL);
    $age = (float)$_POST['petAge'];
    $gender = trim($_POST['gender'] ?? NULL);
    $notes = trim($_POST['notes'] ?? NULL);
    $image_path = NULL;

    // --- Basic Server-side Validation ---
    if (empty($pet_name) || empty($pet_type) || $age < 0) {
        $error = "❌ Pet Name, Type, and Age are required and must be valid.";
    } 

    // --- Handle Image Upload ---
    if (empty($error) && isset($_FILES['petPhoto']) && $_FILES['petPhoto']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['petPhoto'];
        $target_dir = "uploads/pet_images/"; // Ensure this directory exists and is writable
        
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $imageFileType = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_extensions = array("jpg", "jpeg", "png", "gif");

        if (!in_array($imageFileType, $allowed_extensions)) {
            $error = "❌ Only JPG, JPEG, PNG, and GIF files are allowed for the pet image.";
        } elseif ($file['size'] > 10000000) { // Max file size 10MB (Frontend uses 10MB)
            $error = "❌ File is too large (max 10MB).";
        } else {
            // Create a unique filename: user_id + timestamp + pet_name_slug
            $name_slug = preg_replace('/[^a-z0-9]+/i', '-', strtolower($pet_name));
            $new_filename = $user_id . '_' . time() . '_' . $name_slug . '.' . $imageFileType;
            $target_file = $target_dir . $new_filename;

            if (move_uploaded_file($file["tmp_name"], $target_file)) {
                $image_path = $target_file;
            } else {
                $error = "❌ Failed to move uploaded pet image.";
            }
        }
    }

    // --- Insert into Database ---
    if (empty($error)) {
        // Prepare the INSERT statement - Note: The pets table in your schema only has: pet_id, user_id, pet_name, pet_type, age, image_path, created_at.
        // We will omit breed, gender, and notes for now, or assume you will update the table.
        // For compatibility with the current DB schema:
        $stmt_insert = $conn->prepare(
            "INSERT INTO pets (user_id, pet_name, pet_type, age, image_path) 
             VALUES (?, ?, ?, ?, ?)"
        );
        // Assuming pet_type and age are stored as string and int/decimal
        $stmt_insert->bind_param("issds", 
            $user_id, 
            $pet_name, 
            $pet_type, 
            $age, 
            $image_path
        );

        if ($stmt_insert->execute()) {
            $success = "✅ Pet **" . htmlspecialchars($pet_name) . "** added successfully! Redirecting to My Pets...";
            
            // Redirect after successful submission
            header("Refresh: 2; URL=my_pets.php");
            // NOTE: To store gender, breed, and notes, you would need to run:
            // ALTER TABLE `pets` ADD `breed` VARCHAR(100) NULL AFTER `pet_type`;
            // ALTER TABLE `pets` ADD `gender` ENUM('male','female','unknown') NULL AFTER `breed`;
            // ALTER TABLE `pets` ADD `notes` TEXT NULL AFTER `gender`;
            // and update the SQL above to include these fields.
        } else {
            $error = "❌ Database error: " . $conn->error;
        }
        $stmt_insert->close();
    }
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add a New Pet - PetCare</title>
    <style>
       :root {
            /* Luxury Gold & Brown Palette */
            --color-primary: #2E1A1A;
            --color-accent: #C9A961;
            --color-secondary: #8B6F47;
            --color-tertiary: #D4AF37;
            
            /* Background Colors */
            --color-background: #FAF9F6;
            --color-background-light: #FFFFFF;
            --color-background-cream: #F5F3EF;
            
            /* Text Colors */
            --color-text-primary: #2E1A1A;
            --color-text-secondary: #6B5B4D;
            --color-text-light: #8B7D6B;
            
            /* Status Colors */
            --color-success: #4A7C59;
            --color-error: #C53030;
            --color-warning: #D97706;
            --color-info: #5B8BA6;
            
            /* Gradients */
            --gradient-gold: linear-gradient(135deg, #C9A961 0%, #D4AF37 100%);
            --gradient-brown: linear-gradient(135deg, #8B6F47 0%, #A68A64 100%);
            --gradient-cream: linear-gradient(145deg, #FAF9F6 0%, #F5F3EF 100%);
            --gradient-luxury: linear-gradient(135deg, #2E1A1A 0%, #8B6F47 50%, #C9A961 100%);
            
            /* Shadows */
            --shadow-sm: 0 2px 8px rgba(201, 169, 97, 0.08);
            --shadow-md: 0 4px 16px rgba(201, 169, 97, 0.12);
            --shadow-lg: 0 8px 32px rgba(201, 169, 97, 0.16);
            --shadow-xl: 0 20px 60px rgba(201, 169, 97, 0.2);
            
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
            color: var(--color-text-primary);
            line-height: 1.6;
            min-height: 100vh;
        }

        /* Navbar */
        .navbar {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            padding: 1rem 2rem;
            box-shadow: var(--shadow-md);
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid rgba(201, 169, 97, 0.15);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .logo {
            font-family: 'Playfair Display', serif;
            font-size: 1.75rem;
            font-weight: 800;
            background: var(--gradient-gold);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -0.5px;
        }

        .nav-links {
            display: flex;
            gap: 2rem;
            list-style: none;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: var(--color-text-primary);
            font-weight: 600;
            transition: var(--transition);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            position: relative;
        }

        .nav-links a::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 0;
            height: 3px;
            background: var(--gradient-gold);
            transform: translateX(-50%);
            transition: var(--transition);
            border-radius: 3px;
        }

        .nav-links a:hover::before,
        .nav-links a.active::before {
            width: 80%;
        }

        .nav-links a:hover,
        .nav-links a.active {
            color: var(--color-accent);
        }

        .user-dropdown {
            background: var(--gradient-gold);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: var(--transition);
            box-shadow: var(--shadow-md);
            font-family: inherit;
        }

        .user-dropdown:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            filter: brightness(1.1);
        }

        /* Main Container */
        .main-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: calc(100vh - 80px);
            padding: 3rem 2rem;
        }

        /* Form Card */
        .form-card {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            border-radius: 28px;
            box-shadow: var(--shadow-xl);
            padding: 3rem;
            width: 100%;
            max-width: 1000px;
            position: relative;
            overflow: hidden;
            border: 2px solid rgba(201, 169, 97, 0.15);
        }

        .form-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: var(--gradient-gold);
        }

        .form-card::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(201, 169, 97, 0.03) 0%, transparent 70%);
            pointer-events: none;
        }

        .form-title {
            text-align: center;
            font-family: 'Playfair Display', serif;
            font-size: 2.75rem;
            font-weight: 800;
            margin-bottom: 2.5rem;
            background: var(--gradient-luxury);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -1px;
        }

        /* Form Layout */
        .form-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            align-items: start;
            max-width: 900px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        .pet-details {
            display: flex;
            flex-direction: column;
            gap: 1.75rem;
        }

        /* Form Groups */
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
        }

        .form-label {
            font-weight: 600;
            color: var(--color-text-primary);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.95rem;
        }

        /* Form Inputs */
        .form-input,
        .form-select,
        .textarea {
            padding: 1rem 1.25rem;
            border: 2px solid rgba(201, 169, 97, 0.2);
            border-radius: 12px;
            font-size: 1rem;
            transition: var(--transition);
            background: var(--color-background);
            color: var(--color-text-primary);
            font-family: inherit;
        }

        .form-input:focus,
        .form-select:focus,
        .textarea:focus {
            outline: none;
            border-color: var(--color-accent);
            box-shadow: 0 0 0 4px rgba(201, 169, 97, 0.1);
            background: white;
        }

        .form-input:hover,
        .form-select:hover,
        .textarea:hover {
            border-color: var(--color-secondary);
        }

        .form-select {
            cursor: pointer;
        }

        .textarea {
            resize: vertical;
            min-height: 120px;
        }

        /* Radio Buttons */
        .radio-group {
            display: flex;
            gap: 1.5rem;
            margin-top: 0.5rem;
        }

        .radio-option {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            padding: 0.75rem 1.25rem;
            border-radius: 10px;
            transition: var(--transition);
            border: 2px solid rgba(201, 169, 97, 0.15);
            background: var(--color-background);
        }

        .radio-option:hover {
            border-color: var(--color-accent);
            background: white;
        }

        .radio-option input[type="radio"] {
            width: 20px;
            height: 20px;
            accent-color: var(--color-accent);
            cursor: pointer;
        }

        /* Image Upload */
        .image-upload {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            align-items: center;
        }

        .upload-area {
            width: 100%;
            height: 320px;
            border: 3px dashed rgba(201, 169, 97, 0.3);
            border-radius: 20px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            cursor: pointer;
            transition: var(--transition);
            background: var(--color-background);
            position: relative;
            overflow: hidden;
        }

        .upload-area::before {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at center, rgba(201, 169, 97, 0.05), transparent);
            opacity: 0;
            transition: var(--transition);
        }

        .upload-area:hover::before {
            opacity: 1;
        }

        .upload-area:hover {
            background: white;
            border-color: var(--color-accent);
            transform: translateY(-4px);
            box-shadow: var(--shadow-md);
        }

        .upload-area.dragover {
            background: white;
            border-color: var(--color-tertiary);
            box-shadow: 0 0 30px rgba(201, 169, 97, 0.2);
        }

        .upload-icon {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            filter: drop-shadow(0 4px 8px rgba(201, 169, 97, 0.3));
        }

        .upload-text {
            text-align: center;
            color: var(--color-text-primary);
            font-size: 1.15rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .upload-hint {
            font-size: 0.9rem;
            color: var(--color-text-light);
        }

        .image-preview {
            width: 100%;
            max-width: 320px;
            height: 320px;
            object-fit: cover;
            border-radius: 20px;
            box-shadow: var(--shadow-lg);
            border: 3px solid rgba(201, 169, 97, 0.2);
        }

        .hidden-input {
            display: none;
        }

        /* Action Buttons */
        .action-buttons {
            grid-column: 1 / -1;
            display: flex;
            justify-content: center;
            gap: 1.5rem;
            margin-top: 3rem;
        }

        .btn-primary {
            background: var(--gradient-gold);
            color: white;
            padding: 1.1rem 3rem;
            border: none;
            border-radius: 50px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            box-shadow: var(--shadow-md);
            font-family: inherit;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
            filter: brightness(1.1);
        }

        .btn-primary:active {
            transform: translateY(-1px);
        }

        .btn-secondary {
            background: transparent;
            color: var(--color-accent);
            padding: 1.1rem 3rem;
            border: 2px solid var(--color-accent);
            border-radius: 50px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            font-family: inherit;
        }

        .btn-secondary:hover {
            background: var(--gradient-gold);
            color: white;
            border-color: transparent;
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
        }

        /* Alerts */
        .alert {
            padding: 1.25rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .alert-success {
            background: linear-gradient(145deg, #E8F5E9, #F1F8E9);
            color: var(--color-success);
            border: 2px solid rgba(74, 124, 89, 0.2);
        }

        .alert-error {
            background: linear-gradient(145deg, #FFEBEE, #FFF5F5);
            color: var(--color-error);
            border: 2px solid rgba(197, 48, 48, 0.2);
        }

        /* Pet Gallery */
        .pet-gallery {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .pet-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--color-accent);
            transition: var(--transition);
            opacity: 0.85;
            box-shadow: var(--shadow-sm);
        }

        .pet-avatar:hover {
            transform: scale(1.15);
            opacity: 1;
            border-color: var(--color-tertiary);
            box-shadow: var(--shadow-md);
        }

        /* Other Breed Field */
        .other-breed {
            display: none;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .navbar {
                padding: 1rem;
                flex-direction: column;
                gap: 1rem;
            }

            .nav-links {
                gap: 1rem;
                flex-wrap: wrap;
                justify-content: center;
            }

            .form-container {
                grid-template-columns: 1fr;
                gap: 2rem;
            }

            .form-card {
                padding: 2rem;
            }

            .form-title {
                font-size: 2rem;
            }

            .action-buttons {
                flex-direction: column;
                gap: 1rem;
            }

            .radio-group {
                flex-direction: column;
                gap: 0.75rem;
            }

            .upload-area {
                height: 280px;
            }

            .main-container {
                padding: 2rem 1rem;
            }
        }

        /* Demo Content */
        .demo-notice {
            text-align: center;
            padding: 1rem;
            background: rgba(201, 169, 97, 0.1);
            border-radius: 12px;
            margin-bottom: 2rem;
            color: var(--color-accent);
            font-weight: 600;
            border: 2px solid rgba(201, 169, 97, 0.2);
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">🐾 PetCare</div>
        <ul class="nav-links">
            <li><a href="dashboard.php">Dashboard</a></li> 
            <li><a href="my_pets.php" class="active">My Pets</a></li>
            <li><a href="#appointments">Appointments</a></li>
        </ul>
        <button class="user-dropdown">My Account ▼</button>
    </nav>

    <main class="main-container">
        <div class="form-card">
            <h1 class="form-title">Add a New Pet</h1>
            
            <div class="pet-gallery">
                <img src="https://images.unsplash.com/photo-1552053831-71594a27632d?w=150&h=150&fit=crop&crop=face" alt="Golden Retriever" class="pet-avatar">
                <img src="https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?w=150&h=150&fit=crop&crop=face" alt="Orange Cat" class="pet-avatar">
                <img src="https://images.unsplash.com/photo-1583337130417-3346a1be7dee?w=150&h=150&fit=crop&crop=face" alt="Husky" class="pet-avatar">
                <img src="https://images.unsplash.com/photo-1574144611937-0df059b5ef3e?w=150&h=150&fit=crop&crop=face" alt="Gray Cat" class="pet-avatar">
                <img src="https://images.unsplash.com/photo-1601758228041-f3b2795255f1?w=150&h=150&fit=crop&crop=face" alt="Beagle" class="pet-avatar">
                <img src="https://images.unsplash.com/photo-1513360371669-4adf3dd7dff8?w=150&h=150&fit=crop&crop=face" alt="Tabby Cat" class="pet-avatar">
            </div>
            
            <div id="alert-container">
                <?php 
                // 🖼️ UI IMPROVEMENT: Display server-side messages
                if (!empty($success)) {
                    echo "<div class='alert alert-success'>$success</div>";
                } elseif (!empty($error)) {
                    echo "<div class='alert alert-error'>$error</div>";
                }
                ?>
            </div>

            <form class="form-container" id="petForm" method="POST" enctype="multipart/form-data">
                <div class="pet-details">
                    <div class="form-group">
                        <label class="form-label" for="petName">
                            🏷️ Pet Name <span class="required">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="petName" 
                            name="petName" 
                            class="form-input" 
                            placeholder="Enter your pet's name"
                            required
                            autofocus
                            value="<?php echo htmlspecialchars($_POST['petName'] ?? ''); ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="petType">
                            🐕 Pet Type <span class="required">*</span>
                        </label>
                        <select id="petType" name="petType" class="form-select" required>
                            <option value="">Select pet type</option>
                            <option value="dog" <?php echo (isset($_POST['petType']) && $_POST['petType'] == 'dog') ? 'selected' : ''; ?>>Dog</option>
                            <option value="cat" <?php echo (isset($_POST['petType']) && $_POST['petType'] == 'cat') ? 'selected' : ''; ?>>Cat</option>
                            <option value="bird" <?php echo (isset($_POST['petType']) && $_POST['petType'] == 'bird') ? 'selected' : ''; ?>>Bird</option>
                            <option value="other" <?php echo (isset($_POST['petType']) && $_POST['petType'] == 'other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>

                    <div class="form-group other-breed" id="otherTypeGroup" style="<?php echo (isset($_POST['petType']) && $_POST['petType'] == 'other') ? 'display: block;' : ''; ?>">
                        <label class="form-label" for="otherType">
                            Specify Pet Type
                        </label>
                        <input 
                            type="text" 
                            id="otherType" 
                            name="otherType" 
                            class="form-input" 
                            placeholder="e.g., Rabbit, Hamster, Fish"
                            value="<?php echo htmlspecialchars($_POST['otherType'] ?? ''); ?>"
                            <?php echo (isset($_POST['petType']) && $_POST['petType'] == 'other') ? 'required' : ''; ?>
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="petBreed">
                            🎯 Pet Breed
                        </label>
                        <input 
                            type="text" 
                            id="petBreed" 
                            name="petBreed" 
                            class="form-input" 
                            placeholder="e.g., Golden Retriever, Persian"
                            value="<?php echo htmlspecialchars($_POST['petBreed'] ?? ''); ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="petAge">
                            🎂 Pet Age <span class="required">*</span>
                        </label>
                        <input 
                            type="number" 
                            id="petAge" 
                            name="petAge" 
                            class="form-input" 
                            placeholder="Age in years"
                            min="0"
                            max="50"
                            required
                            step="0.1"
                            value="<?php echo htmlspecialchars($_POST['petAge'] ?? ''); ?>"
                        >
                        <small style="color: #666;">Enter age in years (e.g., 2.5 for 2 years 6 months)</small>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            ⚧️ Gender <span class="required">*</span>
                        </label>
                        <div class="radio-group">
                            <?php $current_gender = $_POST['gender'] ?? ''; ?>
                            <label class="radio-option">
                                <input type="radio" name="gender" value="male" required <?php echo ($current_gender == 'male' ? 'checked' : ''); ?>>
                                <span>Male</span>
                            </label>
                            <label class="radio-option">
                                <input type="radio" name="gender" value="female" required <?php echo ($current_gender == 'female' ? 'checked' : ''); ?>>
                                <span>Female</span>
                            </label>
                            <label class="radio-option">
                                <input type="radio" name="gender" value="unknown" required <?php echo ($current_gender == 'unknown' ? 'checked' : ''); ?>>
                                <span>Unknown</span>
                            </label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="notes">
                            📝 Notes
                        </label>
                        <textarea 
                            id="notes" 
                            name="notes" 
                            class="textarea" 
                            placeholder="Additional information about your pet (allergies, special needs, habits, etc.)"
                        ><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                    </div>
                </div>

                <div class="image-upload">
                    <div class="form-group" style="width: 100%;">
                        <label class="form-label">
                            📸 Pet Photo
                        </label>
                        <div class="upload-area" id="uploadArea">
                            <div class="upload-icon">📷</div>
                            <div class="upload-text">
                                <strong>Click to upload</strong> or drag and drop
                            </div>
                            <div class="upload-hint">
                                JPG, PNG up to 10MB<br>
                                Recommended: 500x500px
                            </div>
                        </div>
                        <input type="file" id="petPhoto" name="petPhoto" class="hidden-input" accept="image/*">
                        <img id="imagePreview" class="image-preview" style="display: none;">
                    </div>
                </div>

                <div class="action-buttons">
                    <button type="submit" class="btn-primary">
                        💾 Save Pet
                    </button>
                    <button type="button" class="btn-secondary" onclick="goBack()">
                        ← Cancel
                    </button>
                </div>
            </form>
        </div>
    </main>

    <script>
        // Auto-focus first field
        document.getElementById('petName').focus();

        // Handle pet type change
        document.getElementById('petType').addEventListener('change', function() {
            const otherGroup = document.getElementById('otherTypeGroup');
            const otherInput = document.getElementById('otherType');
            if (this.value === 'other') {
                otherGroup.style.display = 'block';
                otherInput.required = true;
            } else {
                otherGroup.style.display = 'none';
                otherInput.required = false;
                otherInput.value = ''; // Clear value if hidden
            }
        });

        // Handle file upload
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('petPhoto');
        const imagePreview = document.getElementById('imagePreview');

        uploadArea.addEventListener('click', () => fileInput.click());

        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });

        uploadArea.addEventListener('dragleave', () => {
            uploadArea.classList.remove('dragover');
        });

        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                handleFile(files[0]);
            }
        });

        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                handleFile(e.target.files[0]);
            }
        });

        function handleFile(file) {
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    imagePreview.src = e.target.result;
                    imagePreview.style.display = 'block';
                    uploadArea.style.display = 'none';
                };
                reader.readAsDataURL(file);
            }
        }

        // Handle form submission
        // NOTE: The PHP now handles the submission, so we disable the JS simulation,
        // but keep the validation and UX improvements.
        document.getElementById('petForm').addEventListener('submit', function(e) {
            // Re-check dynamic required fields before final submit
            const petType = document.getElementById('petType').value;
            const otherInput = document.getElementById('otherType');

            if (petType === 'other' && !otherInput.value.trim()) {
                e.preventDefault();
                showAlert('Please specify the Pet Type.', 'error');
                otherInput.focus();
                return;
            }
            
            // Re-enable server-side alert cleanup in PHP
            // e.preventDefault(); 
            
            // The JavaScript simulation is now removed/modified to allow PHP to take over.
        });

        // NOTE: This showAlert is now for client-side use (like form validation errors)
        function showAlert(message, type) {
            const alertContainer = document.getElementById('alert-container');
            const alertClass = type === 'success' ? 'alert-success' : 'alert-error';
            alertContainer.innerHTML = `<div class="alert ${alertClass}">${message}</div>`;
            
            // Clear the client-side alert after 3 seconds
            setTimeout(clearAlert, 3000);
        }

        function clearAlert() {
            document.getElementById('alert-container').innerHTML = '';
        }

        function goBack() {
            if (confirm('Are you sure you want to cancel? All entered data will be lost.')) {
                window.location.href = 'dashboard.php'; // Redirect to dashboard
            }
        }

        // Form validation (keeping existing)
        const requiredFields = document.querySelectorAll('input[required], select[required], textarea[required]');
        requiredFields.forEach(field => {
            field.addEventListener('blur', function() {
                if (!this.value.trim()) {
                    this.style.borderColor = '#ffb3ba';
                } else {
                    this.style.borderColor = '#e8f5e8';
                }
            });
        });
        
        // 🖼️ UI IMPROVEMENT: Check if there's a PHP error/success message on page load and clear it after a delay
        window.onload = function() {
            const alertDiv = document.querySelector('.alert');
            if (alertDiv) {
                // If it's a success message and we are redirecting, don't auto-clear it.
                if (!alertDiv.classList.contains('alert-success') || !alertDiv.innerHTML.includes('Redirecting')) {
                    setTimeout(function() {
                        alertDiv.style.opacity = '0';
                        alertDiv.style.transition = 'opacity 1s ease-out';
                        setTimeout(function() { alertDiv.remove(); }, 1000);
                    }, 5000);
                }
            }
        }
    </script>
</body>
</html>