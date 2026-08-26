<?php
session_start();

// ------------------------------------
// 1. SESSION & INPUT CHECK
// ------------------------------------
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
// Get pet_id from either GET (first load) or POST (submission)
$pet_id = $_GET['id'] ?? ($_POST['pet_id'] ?? null);

if (empty($pet_id) || !is_numeric($pet_id)) {
    header("Location: my_pets.php?status=error&message=Invalid+pet+ID+for+editing.");
    exit();
}

// ------------------------------------
// 2. DB CONNECTION
// ------------------------------------
$host = "localhost";
$username_db = "root"; 
$password_db = "";
$database = "pet_care_db";

$conn = new mysqli($host, $username_db, $password_db, $database);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$error = "";
$success = "";
$pet_data = []; // Will hold the pet's current data

// --- Function to fetch the pet data (used both for initial load and after update) ---
function fetch_pet_data($conn, $pet_id, $user_id) {
    // Fetch pet_name, pet_type, age, image_path (the columns in your 'pets' table)
    $sql_fetch = "SELECT pet_name, pet_type, age, image_path FROM pets WHERE pet_id = ? AND user_id = ?";
    $stmt_fetch = $conn->prepare($sql_fetch);
    $stmt_fetch->bind_param("ii", $pet_id, $user_id);
    $stmt_fetch->execute();
    $result_fetch = $stmt_fetch->get_result();

    if ($result_fetch->num_rows === 0) {
        $stmt_fetch->close();
        $conn->close();
        // Redirect if pet doesn't exist or user doesn't own it
        header("Location: my_pets.php?status=error&message=Pet+not+found+or+permission+denied.");
        exit();
    }
    $data = $result_fetch->fetch_assoc();
    $stmt_fetch->close();
    return $data;
}

// ------------------------------------
// 3. HANDLE UPDATE SUBMISSION (POST)
// ------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $new_name = trim($_POST['petName']);
    $new_type = trim($_POST['petType']);
    $new_age = (float)$_POST['petAge'];
    // The current path is passed via hidden field, or null if it was never set
    $current_image_path = $_POST['current_image_path'] ?? null; 
    
    // Fetch current data to validate access and get initial image path
    $pet_data = fetch_pet_data($conn, $pet_id, $user_id);

    // Basic Validation
    if (empty($new_name) || empty($new_type) || $new_age < 0) {
        $error = "❌ Pet Name, Type, and Age are required.";
    } 

    // Handle Image Upload (Optional Update)
    if (empty($error) && isset($_FILES['petPhoto']) && $_FILES['petPhoto']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['petPhoto'];
        $target_dir = "uploads/pet_images/"; 

        if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }
        
        $imageFileType = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        // Simple size validation (5MB)
        if ($file['size'] > 5000000) { 
             $error = "❌ File is too large (max 5MB).";
        } else {
            // Generate a unique filename
            $new_filename = $user_id . '_' . time() . '_pet_edit.' . $imageFileType;
            $target_file = $target_dir . $new_filename;

            if (move_uploaded_file($file["tmp_name"], $target_file)) {
                $current_image_path = $target_file; // Update path for DB
            } else {
                $error = "❌ Failed to upload new pet image.";
            }
        }
    }
    
    // If there was an error after upload, refetch the original pet data to redisplay correctly
    if (!empty($error)) {
        $pet_data = fetch_pet_data($conn, $pet_id, $user_id);
    }

    // Execute Update Query
    if (empty($error)) {
        // Use the current_image_path (which is either the old path or the newly uploaded path)
        $sql_update = "UPDATE pets SET pet_name = ?, pet_type = ?, age = ?, image_path = ? WHERE pet_id = ? AND user_id = ?";
        
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("ssdsii", 
            $new_name, 
            $new_type, 
            $new_age, 
            $current_image_path, 
            $pet_id, 
            $user_id
        );

        if ($stmt_update->execute()) {
            $success = "✅ Pet details updated successfully!";
            // Re-fetch pet data to show the latest changes in the form immediately
            $pet_data = fetch_pet_data($conn, $pet_id, $user_id);
        } else {
            $error = "❌ Database error during update: " . $conn->error;
        }
        $stmt_update->close();
    }

} else {
    // 4. INITIAL PAGE LOAD (GET)
    $pet_data = fetch_pet_data($conn, $pet_id, $user_id);
}

$conn->close();

// Helper function to check if an option should be selected
function is_selected($current, $value) {
    // Ensure case-insensitive comparison
    return (strtolower($current) == strtolower($value)) ? 'selected' : '';
}

// Set display variables for the form, handling potential NULLs from the DB
$pet_name = htmlspecialchars($pet_data['pet_name'] ?? '');
$pet_type = htmlspecialchars($pet_data['pet_type'] ?? '');
$pet_age = htmlspecialchars($pet_data['age'] ?? '');
$pet_image_path = htmlspecialchars($pet_data['image_path'] ?? '');

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Pet - PetCare</title>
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
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    /* Converted light green background to soft cream gradient */
    background: linear-gradient(135deg, var(--color-background) 0%, #F5F4F0 50%, #EFEBE4 100%);
    min-height: 100vh;
    color: var(--color-primary); /* Espresso */
}

/* Floating Background Elements (Converted Colors) */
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
    opacity: 0.06;
    animation: floatGently 20s ease-in-out infinite;
}

.floating-element:nth-child(1) { top: 15%; left: 8%; animation-delay: 0s; color: var(--color-accent); } /* Gold */
.floating-element:nth-child(2) { top: 25%; right: 12%; animation-delay: 4s; color: var(--color-red-light); } /* Light Red */
.floating-element:nth-child(3) { top: 55%; left: 5%; animation-delay: 8s; color: var(--color-border); } /* Soft Border Gray */
.floating-element:nth-child(4) { bottom: 25%; right: 15%; animation-delay: 12s; color: #F0E68C; } /* Pale Gold */
.floating-element:nth-child(5) { bottom: 15%; left: 20%; animation-delay: 16s; color: var(--color-secondary); } /* Darker Gold */


@keyframes floatGently {
    0%, 100% { transform: translateY(0) rotate(0deg) scale(1); }
    25% { transform: translateY(-20px) rotate(5deg) scale(1.1); }
    50% { transform: translateY(-10px) rotate(-3deg) scale(0.9); }
    75% { transform: translateY(-30px) rotate(3deg) scale(1.05); }
}

/* Navbar */
.navbar {
    background: var(--color-card-bg);
    padding: 1rem 2rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.logo {
    font-size: 1.5rem;
    font-weight: bold;
    color: var(--color-accent); /* Antique Gold */
}

.nav-links {
    display: flex;
    gap: 2rem;
    list-style: none;
}

.nav-links a {
    text-decoration: none;
    color: var(--color-primary); /* Espresso */
    font-weight: 500;
    padding: 0.5rem 1rem;
    border-radius: 25px;
    transition: all 0.3s;
}

.nav-links a:hover {
    /* Gold tint background */
    background: linear-gradient(135deg, var(--color-background), #F0E68C); 
    color: var(--color-primary); /* Espresso */
    transform: translateY(-2px);
}

.user-dropdown {
    /* Gold gradient */
    background: linear-gradient(135deg, var(--color-accent), var(--color-secondary));
    color: white;
    padding: 0.6rem 1.2rem;
    border-radius: 25px;
    border: none;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s;
    /* Gold shadow */
    box-shadow: 0 4px 15px rgba(174, 142, 78, 0.3);
}

.user-dropdown:hover {
    /* Darker Gold gradient */
    background: linear-gradient(135deg, var(--color-secondary), #806A38);
    transform: translateY(-2px);
    /* Deeper Gold shadow */
    box-shadow: 0 6px 20px rgba(174, 142, 78, 0.4);
}

.main-container {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: calc(100vh - 80px);
    padding: 2rem;
}

.form-card {
    background: linear-gradient(145deg, var(--color-card-bg) 0%, #F5F4F0 100%);
    border-radius: 20px;
    /* Soft Espresso shadow */
    box-shadow: 0 20px 60px rgba(46, 26, 26, 0.1); 
    padding: 3rem;
    width: 100%;
    max-width: 1000px;
    position: relative;
    overflow: hidden;
    /* Soft border tint */
    border: 1px solid rgba(46, 26, 26, 0.1);
}

.form-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 5px;
    /* Multi-color header bar converted to Gold/Red/Espresso accents */
    background: linear-gradient(90deg, var(--color-accent), var(--color-secondary), var(--color-primary));
}

.header-section {
    text-align: center;
    margin-bottom: 2rem;
}

.form-title {
    font-size: 2.5rem;
    font-weight: bold;
    /* Espresso to Gold gradient for title */
    background: linear-gradient(135deg, var(--color-primary), var(--color-accent)); 
    background-clip: text;
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 0.5rem;
}

.form-subtitle {
    /* Antique Gold Subtitle */
    color: var(--color-accent);
    font-size: 1.1rem;
    margin-bottom: 1.5rem;
}

.breadcrumb {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 2rem;
    font-size: 0.9rem;
    color: var(--color-accent); /* Antique Gold */
}

.breadcrumb a {
    color: var(--color-accent);
    text-decoration: none;
    transition: color 0.3s;
}

.breadcrumb a:hover {
    color: var(--color-secondary); /* Darker Gold */
}

.current-pet-preview {
    text-align: center;
    margin-bottom: 2rem;
    padding: 1.5rem;
    /* Light Gold Tint BG */
    background: rgba(174, 142, 78, 0.05); 
    border-radius: 15px;
    /* Gold Border */
    border: 1px solid rgba(174, 142, 78, 0.2); 
    /* Soft Gold Shadow */
    box-shadow: 0 8px 25px rgba(174, 142, 78, 0.2);
}

.current-pet-image {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    object-fit: cover;
    /* Gold Border */
    border: 4px solid var(--color-accent); 
    margin-bottom: 1rem;
    /* Deep Gold Shadow */
    box-shadow: 0 8px 25px rgba(174, 142, 78, 0.4);
}

.current-pet-name {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--color-primary); /* Espresso */
    margin-bottom: 0.5rem;
}

.current-pet-info {
    color: var(--color-accent); /* Antique Gold */
    font-size: 1rem;
}

.alert {
    padding: 1rem;
    border-radius: 10px;
    margin-bottom: 1.5rem;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.alert-success {
    /* Gold-based Success Alert */
    background: linear-gradient(145deg, var(--color-success-light-bg), #FFF8E1);
    color: var(--color-secondary); /* Dark Gold Text */
    border: 1px solid var(--color-accent);
}

.alert-error {
    /* Red-based Error Alert (preserved for danger) */
    background: linear-gradient(145deg, var(--color-red-light), #FFEBEB);
    color: var(--color-red);
    border: 1px solid #ffb3ba;
}

.form-container {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 3rem;
    align-items: start;
}

.pet-details {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.form-label {
    font-weight: 600;
    color: var(--color-primary); /* Espresso */
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.form-input, .form-select {
    padding: 1rem;
    /* Soft border tint */
    border: 2px solid var(--color-border); 
    border-radius: 10px;
    font-size: 1rem;
    transition: all 0.3s;
    background: #fafffe;
    font-family: inherit;
    color: var(--color-primary);
}

.form-input:focus, .form-select:focus {
    outline: none;
    /* Gold Focus Border */
    border-color: var(--color-accent); 
    /* Soft Gold Shadow */
    box-shadow: 0 0 0 3px rgba(174, 142, 78, 0.2); 
    background: white;
}

.form-select {
    cursor: pointer;
}

.image-upload {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
    align-items: center;
}

.upload-section-title {
    font-size: 1.3rem;
    color: var(--color-primary); /* Espresso */
    font-weight: 600;
    margin-bottom: 1rem;
    text-align: center;
}

.upload-area {
    width: 100%;
    height: auto;
    padding: 1rem 0;
    /* Gold Dashed Border */
    border: 2px dashed var(--color-accent); 
    border-radius: 15px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    cursor: pointer;
    transition: all 0.3s;
    /* Cream/White Gradient BG */
    background: linear-gradient(145deg, #FDFCFB, #FEFEF0); 
}

.upload-area:hover {
    /* Lighter Cream Gradient BG */
    background: linear-gradient(145deg, #F0F0E8, #F8F8F0); 
    border-color: var(--color-secondary); /* Darker Gold Border */
    transform: translateY(-2px);
}

.upload-area.dragover {
    /* Deeper Cream Gradient BG on Drag */
    background: linear-gradient(145deg, #E6E1D7, #EFEBE4); 
    border-color: var(--color-secondary);
}

.upload-icon {
    font-size: 3rem;
    color: var(--color-accent); /* Antique Gold Icon */
    margin-bottom: 1rem;
}

.upload-text {
    text-align: center;
    color: var(--color-primary); /* Espresso */
    font-size: 1.1rem;
}

.upload-hint {
    font-size: 0.9rem;
    color: var(--color-accent); /* Antique Gold Hint */
    margin-top: 0.5rem;
}

.image-preview {
    width: 100%;
    max-width: 300px;
    height: 300px;
    object-fit: cover;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.hidden-input {
    display: none;
}

.action-buttons {
    grid-column: 1 / -1;
    display: flex;
    justify-content: center;
    gap: 1rem;
    margin-top: 2rem;
}

.btn-primary {
    /* Gold Gradient Primary Button */
    background: linear-gradient(135deg, var(--color-accent), var(--color-secondary)); 
    color: white;
    padding: 1rem 3rem;
    border: none;
    border-radius: 50px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    /* Gold Shadow */
    box-shadow: 0 10px 30px rgba(174, 142, 78, 0.4); 
    display: flex;
    align-items: center;
    gap: 0.5rem;
    text-decoration: none;
}

.btn-primary:hover {
    transform: translateY(-3px);
    /* Deeper Gold Shadow */
    box-shadow: 0 15px 40px rgba(174, 142, 78, 0.5); 
    background: linear-gradient(135deg, var(--color-secondary), #806A38); /* Darker Gold Hover */
}

.btn-secondary {
    background: transparent;
    color: var(--color-primary); /* Espresso Text */
    padding: 1rem 3rem;
    /* Soft Gold Border */
    border: 2px solid var(--color-accent); 
    border-radius: 50px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    text-decoration: none;
}

.btn-secondary:hover {
    /* Light Cream/Gold Tint BG */
    background: linear-gradient(135deg, var(--color-background), #EFEBE4); 
    color: var(--color-primary);
    transform: translateY(-3px);
    /* Subtle Gold Shadow */
    box-shadow: 0 10px 25px rgba(174, 142, 78, 0.3);
}

.btn-danger {
    /* Red Gradient Danger Button (preserved) */
    background: linear-gradient(135deg, var(--color-red-light), #ffc1cc);
    color: #8b0000;
    padding: 1rem 3rem;
    border: none;
    border-radius: 50px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    box-shadow: 0 8px 25px rgba(255, 179, 186, 0.3);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-danger:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 35px rgba(255, 179, 186, 0.4);
}

.required {
    color: var(--color-red); /* Danger Red */
}

.changes-indicator {
    position: absolute;
    top: 1rem;
    right: 1rem;
    /* Red/Pink Indicator (preserved) */
    background: linear-gradient(135deg, var(--color-red-light), #ffc1cc);
    color: #8b0000;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 600;
    display: none;
}

.form-note {
    /* Light Gold/Cream Note BG */
    background: rgba(174, 142, 78, 0.05);
    border: 1px solid rgba(174, 142, 78, 0.2);
    border-radius: 10px;
    padding: 1rem;
    margin-bottom: 1.5rem;
    color: var(--color-primary); /* Espresso Text */
    font-size: 0.9rem;
}

.current-image-preview {
    width: 100%;
    height: 300px;
    border-radius: 15px;
    object-fit: cover;
    /* Gold Border */
    border: 3px solid var(--color-accent); 
    margin-bottom: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}
.current-image-preview.new-image-uploaded {
    /* Highlight color remains distinct (Blue) for user notice */
    border-color: #3B82F6 !important; 
    box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.2);
}

@media (max-width: 768px) {
    .navbar {
        flex-direction: column;
        gap: 1rem;
        padding: 1rem;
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
    }

    .current-pet-image {
        width: 100px;
        height: 100px;
    }

    .breadcrumb {
        flex-wrap: wrap;
    }
}

        
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">🐾 PetCare</div>
        <ul class="nav-links">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="profile.php">Profile</a></li>
            <li><a href="my_pets.php">My Pets</a></li>
            <li><a href="#appointments">Appointments</a></li>
        </ul>
        <button class="user-dropdown"><?php echo htmlspecialchars($_SESSION['name'] ?? 'User'); ?> ▼</button>
    </nav>

    <main class="main-container">
        <div class="form-card">
            <div class="changes-indicator" id="changesIndicator">
                ✏️ Unsaved Changes
            </div>

            <div class="header-section">
                <h1 class="form-title">Edit Pet Details</h1>
                <p class="form-subtitle">Update your pet's information</p>
                
                <div class="breadcrumb">
                    <a href="my_pets.php">My Pets</a>
                    <span>›</span>
                    <span>Edit <?php echo $pet_name; ?></span>
                </div>
            </div>

            <div class="current-pet-preview">
                <?php 
                    $imageSrc = !empty($pet_image_path) ? $pet_image_path : 'https://placehold.co/120x120/e1f5fe/4a9d6f?text=NO+PIC';
                ?>
                <img src="<?php echo $imageSrc; ?>" 
                     alt="<?php echo $pet_name; ?>" class="current-pet-image" id="currentPetImage">
                <div class="current-pet-name" id="currentPetName"><?php echo $pet_name; ?></div>
                <div class="current-pet-info" id="currentPetInfo">
                    <?php echo $pet_type; ?> • <?php echo $pet_age; ?> Years
                </div>
            </div>

            <div id="alert-container">
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success" id="successAlert">
                        ✅ <span><?php echo $success; ?></span>
                    </div>
                <?php endif; ?>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-error" id="errorAlert">
                        ❌ <span><?php echo $error; ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="form-note">
                💡 <strong>Note:</strong> Only fill in the fields you want to change. Leave image upload empty to keep the current photo.
            </div>

            <form class="form-container" id="editPetForm" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="pet_id" value="<?php echo htmlspecialchars($pet_id); ?>">
                <input type="hidden" name="current_image_path" id="current_image_path_input" value="<?php echo $pet_image_path; ?>">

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
                            value="<?php echo $pet_name; ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="petType">
                            🐕 Pet Type <span class="required">*</span>
                        </label>
                        <select id="petType" name="petType" class="form-select" required>
                            <option value="">Select pet type</option>
                            <option value="Dog" <?php echo is_selected($pet_type, 'Dog'); ?>>Dog</option>
                            <option value="Cat" <?php echo is_selected($pet_type, 'Cat'); ?>>Cat</option>
                            <option value="Bird" <?php echo is_selected($pet_type, 'Bird'); ?>>Bird</option>
                            <option value="Rabbit" <?php echo is_selected($pet_type, 'Rabbit'); ?>>Rabbit</option>
                            <option value="Hamster" <?php echo is_selected($pet_type, 'Hamster'); ?>>Hamster</option>
                            <option value="Fish" <?php echo is_selected($pet_type, 'Fish'); ?>>Fish</option>
                            <option value="Other" <?php echo is_selected($pet_type, 'Other'); ?>>Other</option>
                        </select>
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
                            value="<?php echo $pet_age; ?>"
                            min="0"
                            max="50"
                            step="0.1"
                            required
                        >
                        <small style="color: #666;">Enter age in years (e.g., 2.5 for 2 years 6 months)</small>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="notes">
                            📝 Additional Notes (Conceptual)
                        </label>
                        <textarea 
                            id="notes" 
                            name="notes" 
                            class="form-input" 
                            placeholder="Notes about allergies or special needs..."
                        ></textarea>
                    </div>
                </div>

                <div class="image-upload">
                    <h3 class="upload-section-title">📸 Update Pet Photo</h3>
                    <div class="form-group" style="width: 100%;">
                        <div class="upload-area" id="uploadArea">
                            <div class="upload-icon">📷</div>
                            <div class="upload-text">
                                <strong>Click to upload new photo</strong><br>
                                or drag and drop
                            </div>
                            <div class="upload-hint">
                                JPG, PNG up to 5MB<br>
                                Leave empty to keep current photo
                            </div>
                        </div>
                        <input type="file" id="petPhoto" name="petPhoto" class="hidden-input" accept="image/*">
                    </div>
                </div>

                <div class="action-buttons">
                    <button type="submit" class="btn-primary">
                        💾 Update Pet
                    </button>
                    <a href="my_pets.php" class="btn-secondary">
                        ← Back to My Pets
                    </a>
                    <button type="button" class="btn-danger" onclick="confirmDeletePet(<?php echo $pet_id; ?>, '<?php echo $pet_name; ?>')">
                        🗑️ Delete Pet
                    </button>
                </div>
            </form>
        </div>
    </main>

    <script>
        // Use PHP data to initialize client-side variables
        let hasUnsavedChanges = false;
        const originalValues = {};
        const petId = <?php echo json_encode($pet_id); ?>;

        // Store original form values
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('editPetForm');
            const inputs = form.querySelectorAll('input, select, textarea');
            
            inputs.forEach(input => {
                originalValues[input.name] = input.value;
            });
            
            // Re-hide success/error alerts from previous POST request
            document.getElementById('successAlert').style.display = 'none';
            document.getElementById('errorAlert').style.display = 'none';
        });

        // Handle file upload
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('petPhoto');
        const currentPetImage = document.getElementById('currentPetImage');
        const currentImagePathInput = document.getElementById('current_image_path_input');


        uploadArea.addEventListener('click', () => fileInput.click());
        // Handle drag events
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
                if (file.size > 5 * 1024 * 1024) {
                    showAlert('File is too large. Maximum size is 5MB.', 'error');
                    fileInput.value = ""; // Clear file input
                    return;
                }

                const reader = new FileReader();
                reader.onload = (e) => {
                    currentPetImage.src = e.target.result;
                    currentPetImage.classList.add('new-image-uploaded');
                    markAsChanged();
                };
                reader.readAsDataURL(file);
            } else {
                showAlert('Please select a valid image file (JPG, PNG).', 'error');
                fileInput.value = "";
            }
        }

        // Track form changes
        document.getElementById('editPetForm').addEventListener('input', function(e) {
            if (originalValues[e.target.name] !== e.target.value) {
                markAsChanged();
            } else {
                checkForChanges();
            }
        });

        function markAsChanged() {
            hasUnsavedChanges = true;
            document.getElementById('changesIndicator').style.display = 'block';
        }

        function checkForChanges() {
            const form = document.getElementById('editPetForm');
            const inputs = form.querySelectorAll('input:not([type="hidden"]), select, textarea');
            let hasChanges = false;
            
            inputs.forEach(input => {
                 // Skip check for file input if no file is selected
                if (input.type === 'file' && input.files.length === 0) return;

                if (originalValues[input.name] !== input.value) {
                    hasChanges = true;
                }
            });

            hasUnsavedChanges = hasChanges;
            document.getElementById('changesIndicator').style.display = hasChanges ? 'block' : 'none';
        }

        // Function to update preview on the fly (for better UX)
        document.getElementById('editPetForm').addEventListener('input', updatePreviewText);

        function updatePreviewText() {
            const name = document.getElementById('petName').value;
            const type = document.getElementById('petType').value;
            const age = document.getElementById('petAge').value;
            
            document.getElementById('currentPetName').textContent = name;
            
            document.getElementById('currentPetInfo').textContent = 
                `${type.charAt(0).toUpperCase() + type.slice(1)} • ${age} Years`;
        }


        // Disable form submission simulation and rely on PHP post
        document.getElementById('editPetForm').addEventListener('submit', function(e) {
            // The form will submit to PHP and PHP handles the success/error messages.
            // We ensure we don't accidentally navigate away with JS logic here.
            // All necessary logic is handled by the PHP POST block.
        });

        function showAlert(message, type) {
            const alertContainer = document.getElementById('alert-container');
            const alertElement = document.createElement('div');
            alertElement.className = `alert ${type === 'success' ? 'alert-success' : 'alert-error'}`;
            alertElement.innerHTML = `${type === 'success' ? '✅' : '❌'} <span>${message}</span>`;
            
            alertContainer.innerHTML = '';
            alertContainer.appendChild(alertElement);
            
            // Auto-hide after 5 seconds
            setTimeout(() => {
                alertElement.style.opacity = '0';
                setTimeout(() => alertElement.remove(), 300);
            }, 5000);
        }

        function cancelEdit() {
            if (hasUnsavedChanges) {
                if (confirm('You have unsaved changes. Are you sure you want to leave?')) {
                    window.location.href = 'my_pets.php'; // Redirect to my_pets.php
                }
            } else {
                window.location.href = 'my_pets.php';
            }
        }

        function confirmDeletePet(petId, petName) {
            if (confirm(`Are you sure you want to permanently delete ${petName}? This action cannot be undone.`)) {
                // Redirect to the delete endpoint
                window.location.href = `delete_pet.php?id=${petId}`;
            }
        }

        // Warn about unsaved changes when leaving page
        window.addEventListener('beforeunload', function(e) {
            if (hasUnsavedChanges) {
                e.preventDefault();
                e.returnValue = '';
            }
        });

        // Form validation
        const requiredFields = document.querySelectorAll('input[required], select[required]');
        requiredFields.forEach(field => {
            field.addEventListener('blur', function() {
                if (!this.value.trim()) {
                    this.style.borderColor = '#ffb3ba';
                } else {
                    this.style.borderColor = '#e8f5e8';
                }
            });
        });
    </script>
</body>
</html>