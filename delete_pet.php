<?php
session_start();

// ------------------------------------
// 1. SECURITY & INPUT CHECK
// ------------------------------------
// Ensure the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$pet_id = $_GET['id'] ?? null;

// Validate pet ID
if (empty($pet_id) || !is_numeric($pet_id)) {
    header("Location: my_pets.php?status=error&message=Invalid+pet+ID+provided.");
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
    header("Location: my_pets.php?status=error&message=Database+connection+failed.");
    exit();
}

// ------------------------------------
// 3. SECURE DELETION
// ------------------------------------

// CRITICAL SECURITY: Delete only if the pet_id matches the user_id.
$sql = "DELETE FROM pets WHERE pet_id = ? AND user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $pet_id, $user_id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        // Success: Pet was owned by user and deleted.
        header("Location: my_pets.php?status=success&message=Pet+deleted+successfully.");
    } else {
        // Error: Pet not found OR user tried to delete a pet they don't own.
        header("Location: my_pets.php?status=error&message=Pet+not+found+or+you+do+not+have+permission+to+delete+it.");
    }
} else {
    // Database error
    header("Location: my_pets.php?status=error&message=Error+deleting+pet:+{$conn->error}");
}

$stmt->close();
$conn->close();
exit();
?>