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
$pets_data = [];
$error = "";

// ------------------------------------
// 2. DB CONNECTION
// ------------------------------------
$host = "localhost";
$username_db = "root"; 
$password_db = "";
$database = "pet_care_db";

$conn = new mysqli($host, $username_db, $password_db, $database);

if ($conn->connect_error) {
    $error = "Database connection failed: " . $conn->connect_error;
}

// ------------------------------------
// 3. FETCH PETS DATA
// ------------------------------------
if (empty($error)) {
    // ⚠️ IMPORTANT: We fetch necessary columns. If you add 'breed' or 'gender' later, 
    // update this query to fetch them from the 'pets' table.
    $stmt = $conn->prepare(
        "SELECT pet_id, pet_name, pet_type, age, image_path 
         FROM pets 
         WHERE user_id = ?"
    );
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        // Assume 'breed' and 'gender' data is not available in the current pets table structure
        // For frontend display purposes, we inject placeholders or simplify the data
        $row['breed'] = $row['pet_type'] . ' Mix'; // Simplified
        $row['gender'] = (rand(0, 1) === 0) ? 'Male' : 'Female'; // Placeholder based on random
        
        $pets_data[] = $row;
    }
    $stmt->close();
}

$conn->close();

// Helper function to map type to gender icon (for frontend aesthetics)
function get_gender_icon($gender) {
    if (strtolower($gender) === 'male') return '♂️';
    if (strtolower($gender) === 'female') return '♀️';
    return '❓';
}

// Helper function to map type to type icon
function get_pet_icon($type) {
    $type = strtolower($type);
    if (strpos($type, 'dog') !== false) return '🐕';
    if (strpos($type, 'cat') !== false) return '🐱';
    if (strpos($type, 'bird') !== false) return '🐦';
    if (strpos($type, 'rabbit') !== false) return '🐰';
    return '🐾';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Pets - PetCare</title>
    <style>
      /* ============================================= */
/* GILDED PAW THEME - My Pets Page Styling */
/* ============================================= */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    background: linear-gradient(135deg, #FAF9F6 0%, #F5F3EF 50%, #EFEBE4 100%);
    min-height: 100vh;
    color: #2E1A1A;
}

.navbar {
    background: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(20px);
    padding: 1rem 2rem;
    box-shadow: 0 4px 16px rgba(46, 26, 26, 0.1);
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: sticky;
    top: 0;
    z-index: 100;
    border-bottom: 1px solid rgba(174, 142, 78, 0.15);
}

.logo {
    font-family: 'Playfair Display', serif;
    font-size: 1.75rem;
    font-weight: 800;
    background: linear-gradient(135deg, #2E1A1A, #AE8E4E);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    letter-spacing: -0.5px;
}

.nav-links {
    display: flex;
    gap: 0.25rem;
    list-style: none;
}

.nav-links a {
    text-decoration: none;
    color: #2E1A1A;
    font-weight: 600;
    padding: 0.75rem 1.25rem;
    border-radius: 12px;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    font-size: 0.95rem;
}

.nav-links a:hover, 
.nav-links a.active {
    background: rgba(174, 142, 78, 0.08);
    color: #9A7B3E;
    transform: translateY(-1px);
}

.user-dropdown {
    background: linear-gradient(135deg, #AE8E4E, #9A7B3E);
    color: white;
    padding: 0.75rem 1.5rem;
    border-radius: 12px;
    border: none;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(174, 142, 78, 0.3);
}

.user-dropdown:hover {
    background: linear-gradient(135deg, #9A7B3E, #8B6D37);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(174, 142, 78, 0.4);
}

.main-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 2.5rem 2rem;
}

.header-section {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 3rem;
    background: linear-gradient(135deg, rgba(255,255,255,0.95), rgba(250,249,246,0.9));
    backdrop-filter: blur(20px);
    padding: 2.5rem;
    border-radius: 24px;
    box-shadow: 0 8px 32px rgba(46, 26, 26, 0.15);
    border: 1px solid rgba(174, 142, 78, 0.12);
}

.page-title {
    font-family: 'Playfair Display', serif;
    font-size: 2.5rem;
    font-weight: 800;
    background: linear-gradient(135deg, #2E1A1A, #9A7B3E);
    background-clip: text;
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    display: flex;
    align-items: center;
    gap: 1rem;
    letter-spacing: -1px;
}

.add-pet-btn {
    background: linear-gradient(135deg, #AE8E4E, #9A7B3E);
    color: white;
    padding: 1rem 2rem;
    border: none;
    border-radius: 50px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 16px rgba(174, 142, 78, 0.3);
    display: flex;
    align-items: center;
    gap: 0.5rem;
    text-decoration: none;
}

.add-pet-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(174, 142, 78, 0.4);
    background: linear-gradient(135deg, #9A7B3E, #8B6D37);
}

.pets-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 2rem;
    margin-bottom: 2rem;
}

.pet-card {
    background: linear-gradient(135deg, rgba(255,255,255,0.95), rgba(250,249,246,0.9));
    backdrop-filter: blur(20px);
    border-radius: 20px;
    padding: 2rem;
    box-shadow: 0 4px 16px rgba(46, 26, 26, 0.1);
    border: 1px solid rgba(174, 142, 78, 0.12);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.pet-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #AE8E4E, #9A7B3E, #AE8E4E);
}

.pet-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 50px rgba(46, 26, 26, 0.15);
    border-color: rgba(174, 142, 78, 0.25);
}

.pet-image {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #AE8E4E;
    margin: 0 auto 1.5rem;
    display: block;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px rgba(174, 142, 78, 0.2);
}

.pet-avatar-placeholder {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    background: linear-gradient(135deg, #FEF3E2, #F5EDD5);
    border: 4px solid #AE8E4E;
    margin: 0 auto 1.5rem;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.5rem;
    color: #9A7B3E;
    box-shadow: 0 4px 12px rgba(174, 142, 78, 0.2);
}

.pet-card:hover .pet-image,
.pet-card:hover .pet-avatar-placeholder {
    transform: scale(1.05);
    border-color: #9A7B3E;
}

.pet-name {
    font-family: 'Playfair Display', serif;
    font-size: 1.8rem;
    font-weight: 700;
    color: #2E1A1A;
    text-align: center;
    margin-bottom: 0.5rem;
}

.pet-type-breed {
    text-align: center;
    color: #9A7B3E;
    font-weight: 500;
    margin-bottom: 1rem;
    font-size: 1.1rem;
}

.pet-details {
    display: flex;
    justify-content: center;
    gap: 2rem;
    margin-bottom: 1.5rem;
    padding: 1rem;
    background: rgba(174, 142, 78, 0.06);
    border-radius: 15px;
    border: 1px solid rgba(174, 142, 78, 0.1);
}

.detail-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: #2E1A1A;
    font-weight: 500;
}

.detail-icon {
    font-size: 1.2rem;
    color: #AE8E4E;
}

.action-buttons {
    display: flex;
    justify-content: center;
    gap: 0.8rem;
}

.action-btn {
    padding: 0.7rem 1.2rem;
    border: none;
    border-radius: 25px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.9rem;
    text-decoration: none;
}

.edit-btn {
    background: linear-gradient(135deg, #AE8E4E, #9A7B3E);
    color: white;
    box-shadow: 0 2px 8px rgba(174, 142, 78, 0.3);
}

.edit-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(174, 142, 78, 0.4);
    background: linear-gradient(135deg, #9A7B3E, #8B6D37);
}

.delete-btn {
    background: linear-gradient(135deg, #DC2626, #B91C1C);
    color: white;
    box-shadow: 0 2px 8px rgba(220, 38, 38, 0.3);
}

.delete-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(220, 38, 38, 0.4);
    background: linear-gradient(135deg, #B91C1C, #991B1B);
}

.view-btn {
    background: rgba(174, 142, 78, 0.1);
    color: #9A7B3E;
    border: 2px solid rgba(174, 142, 78, 0.2);
}

.view-btn:hover {
    transform: translateY(-2px);
    background: rgba(174, 142, 78, 0.15);
    border-color: rgba(174, 142, 78, 0.3);
}

.floating-add-btn {
    position: fixed;
    bottom: 2rem;
    right: 2rem;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: linear-gradient(135deg, #AE8E4E, #9A7B3E);
    color: white;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    box-shadow: 0 8px 25px rgba(174, 142, 78, 0.4);
    transition: all 0.3s ease;
    display: none;
    z-index: 1000;
}

.floating-add-btn:hover {
    transform: scale(1.1);
    box-shadow: 0 12px 35px rgba(174, 142, 78, 0.5);
}

.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    background: linear-gradient(135deg, rgba(255,255,255,0.95), rgba(250,249,246,0.9));
    backdrop-filter: blur(20px);
    border-radius: 24px;
    box-shadow: 0 8px 32px rgba(46, 26, 26, 0.15);
    border: 2px dashed rgba(174, 142, 78, 0.2);
    grid-column: 1 / -1;
}

.empty-icon {
    font-size: 4rem;
    color: #AE8E4E;
    margin-bottom: 1rem;
    opacity: 0.7;
}

.empty-title {
    font-family: 'Playfair Display', serif;
    font-size: 1.8rem;
    color: #2E1A1A;
    margin-bottom: 0.5rem;
    font-weight: 700;
}

.empty-text {
    color: #6B7280;
    margin-bottom: 2rem;
    font-size: 1.05rem;
}

/* Modal Styles */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(46, 26, 26, 0.5);
    backdrop-filter: blur(5px);
    z-index: 2000;
    align-items: center;
    justify-content: center;
}

.modal-content {
    background: linear-gradient(135deg, rgba(255,255,255,0.98), rgba(250,249,246,0.95));
    backdrop-filter: blur(20px);
    border-radius: 24px;
    padding: 2.5rem;
    max-width: 500px;
    width: 90%;
    box-shadow: 0 25px 60px rgba(46, 26, 26, 0.3);
    border: 1px solid rgba(174, 142, 78, 0.15);
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
}

.modal-title {
    font-family: 'Playfair Display', serif;
    font-size: 1.5rem;
    color: #2E1A1A;
    font-weight: 700;
}

.close-btn {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: #6B7280;
    transition: color 0.3s ease;
}

.close-btn:hover {
    color: #DC2626;
}

.modal-body {
    text-align: center;
}

.modal-pet-image {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #AE8E4E;
    margin-bottom: 1rem;
    box-shadow: 0 4px 16px rgba(174, 142, 78, 0.2);
}

.modal-buttons {
    display: flex;
    justify-content: center;
    gap: 1rem;
    margin-top: 2rem;
}

.confirm-btn {
    background: linear-gradient(135deg, #DC2626, #B91C1C);
    color: white;
    padding: 0.8rem 2rem;
    border: none;
    border-radius: 25px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(220, 38, 38, 0.3);
}

.confirm-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(220, 38, 38, 0.4);
}

.cancel-btn {
    background: rgba(174, 142, 78, 0.1);
    color: #9A7B3E;
    border: 2px solid rgba(174, 142, 78, 0.2);
    padding: 0.8rem 2rem;
    border-radius: 25px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
}

.cancel-btn:hover {
    transform: translateY(-2px);
    background: rgba(174, 142, 78, 0.15);
    border-color: rgba(174, 142, 78, 0.3);
}

@media (max-width: 768px) {
    .navbar {
        flex-direction: column;
        gap: 1rem;
        padding: 1rem;
    }

    .nav-links {
        gap: 0.5rem;
        flex-wrap: wrap;
        justify-content: center;
    }

    .header-section {
        flex-direction: column;
        gap: 1.5rem;
        text-align: center;
        padding: 2rem;
    }

    .page-title {
        font-size: 2rem;
        justify-content: center;
    }

    .pets-grid {
        grid-template-columns: 1fr;
        gap: 1.5rem;
    }

    .pet-details {
        flex-direction: column;
        gap: 0.8rem;
    }

    .action-buttons {
        flex-direction: column;
        gap: 0.5rem;
    }

    .add-pet-btn {
        display: none;
    }

    .floating-add-btn {
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .main-container {
        padding: 2rem 1rem;
    }
}

/* Message Box for Errors/Success */
.message-box {
    padding: 1.5rem;
    border-radius: 15px;
    margin-bottom: 2rem;
    font-weight: 600;
    text-align: center;
    font-size: 1.1rem;
    box-shadow: 0 4px 16px rgba(0,0,0,0.1);
    border: 1px solid;
}

.message-error {
    background: linear-gradient(135deg, #FEE2E2, #FECACA);
    color: #991B1B;
    border-color: #DC2626;
}

.message-success {
    background: linear-gradient(135deg, #FEF3E2, #F5EDD5);
    color: #2E1A1A;
    border-color: #AE8E4E;
}

/* Animation for pet cards on load */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.pet-card {
    animation: fadeInUp 0.6s ease-out;
}

/* Staggered animation for multiple cards */
.pet-card:nth-child(1) { animation-delay: 0.1s; }
.pet-card:nth-child(2) { animation-delay: 0.2s; }
.pet-card:nth-child(3) { animation-delay: 0.3s; }
.pet-card:nth-child(4) { animation-delay: 0.4s; }
.pet-card:nth-child(5) { animation-delay: 0.5s; }
.pet-card:nth-child(6) { animation-delay: 0.6s; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">🐾 PetCare</div>
        <ul class="nav-links">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="profile.php">Profile</a></li>
            <li><a href="my_pets.php" class="active">My Pets</a></li>
            <li><a href="#appointments">Appointments</a></li>
        </ul>
        <button class="user-dropdown"><?php echo htmlspecialchars($username); ?> ▼</button>
    </nav>

    <main class="main-container">
        
        <?php if (!empty($error)): ?>
            <div class="message-box message-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <div class="header-section">
            <h1 class="page-title">
                🏠 My Pets
            </h1>
            <a href="add_pet.php" class="add-pet-btn">
                ➕ Add New Pet
            </a>
        </div>

        <div class="pets-grid" id="petsGrid">
            <?php if (empty($pets_data)): ?>
                <div class="empty-state">
                    <div class="empty-icon">🐾</div>
                    <h2 class="empty-title">No Pets Added Yet</h2>
                    <p class="empty-text">Start building your pet family by adding your first furry friend!</p>
                    <a href="add_pet.php" class="add-pet-btn" style="text-decoration: none;">
                        ➕ Add Your First Pet
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($pets_data as $pet): ?>
                    <div class="pet-card" data-pet-id="<?php echo $pet['pet_id']; ?>">
                        
                        <?php if (!empty($pet['image_path'])): ?>
                            <img src="<?php echo htmlspecialchars($pet['image_path']); ?>" alt="<?php echo htmlspecialchars($pet['pet_name']); ?>" class="pet-image">
                        <?php else: ?>
                            <div class="pet-avatar-placeholder">
                                <?php echo get_pet_icon($pet['pet_type']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <h2 class="pet-name"><?php echo htmlspecialchars($pet['pet_name']); ?></h2>
                        <p class="pet-type-breed">
                            <?php echo get_pet_icon($pet['pet_type']); ?> 
                            <?php echo htmlspecialchars($pet['pet_type']); ?> 
                            <?php if (isset($pet['breed'])) echo '• ' . htmlspecialchars($pet['breed']); ?>
                        </p>
                        <div class="pet-details">
                            <div class="detail-item">
                                <span class="detail-icon">🎂</span>
                                <span><?php echo htmlspecialchars($pet['age']); ?> Years</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-icon"><?php echo get_gender_icon($pet['gender']); ?></span>
                                <span><?php echo htmlspecialchars($pet['gender']); ?></span>
                            </div>
                        </div>
                        <div class="action-buttons">
                            <a href="edit_pet.php?id=<?php echo $pet['pet_id']; ?>" class="action-btn edit-btn">
                                ✏️ Edit
                            </a>
                            <button class="action-btn delete-btn" 
                                onclick="confirmDelete(
                                    <?php echo $pet['pet_id']; ?>, 
                                    '<?php echo htmlspecialchars($pet['pet_name']); ?>', 
                                    '<?php echo !empty($pet['image_path']) ? htmlspecialchars($pet['image_path']) : ''; ?>'
                                )">
                                🗑️ Delete
                            </button>
                            <button class="action-btn view-btn" onclick="viewPet(<?php echo $pet['pet_id']; ?>)">
                                👁️ View
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <a href="add_pet.php" class="floating-add-btn">
        ➕
    </a>

    <div class="modal" id="deleteModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Delete Pet</h3>
                <button class="close-btn" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                <img id="modalPetImage" class="modal-pet-image" src="" alt="Pet Image">
                <p id="deleteMessage" style="color: #2d5a3d; margin-bottom: 1rem;"></p>
                <p style="color: #66bb6a;">This action cannot be undone.</p>
                <div class="modal-buttons">
                    <button class="confirm-btn" id="confirmDeleteButton">Yes, Delete</button>
                    <button class="cancel-btn" onclick="closeModal()">Cancel</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal" id="viewModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Pet Details</h3>
                <button class="close-btn" onclick="closeViewModal()">&times;</button>
            </div>
            <div class="modal-body" id="viewModalBody">
                <p>Loading...</p>
            </div>
        </div>
    </div>

    <script>
        let currentPetToDeleteId = null;

        function addNewPet() {
            window.location.href = 'add_pet.php';
        }

        // NOTE: editPet is now handled by the anchor tag <a> in the HTML
        // function editPet(petName) {
        //     console.log(`Maps to edit_pet.php?id=${petName}`);
        // }

        function confirmDelete(petId, petName, petImage) {
            currentPetToDeleteId = petId;
            // Use a placeholder image if the path is empty
            const imagePath = petImage || 'https://placehold.co/150x150/e1f5fe/4a9d6f?text=NO+PIC';
            
            document.getElementById('modalPetImage').src = imagePath;
            document.getElementById('deleteMessage').textContent = `Are you sure you want to delete ${petName}?`;
            document.getElementById('deleteModal').style.display = 'flex';
        }

        document.getElementById('confirmDeleteButton').addEventListener('click', deletePet);

        function deletePet() {
            if (currentPetToDeleteId) {
                // Perform the deletion using an AJAX call
                window.location.href = `delete_pet.php?id=${currentPetToDeleteId}`;
                
                // Frontend simulation (in a real app, this runs AFTER successful server response)
                const card = document.querySelector(`[data-pet-id="${currentPetToDeleteId}"]`);
                if (card) {
                    card.style.animation = 'fadeOut 0.5s ease-out';
                    setTimeout(() => {
                        card.remove();
                        checkIfEmpty();
                    }, 500);
                }
                
                closeModal();
            }
        }

        function viewPet(petId) {
            // ⚠️ In a real application, this would make an AJAX call to a dedicated view_pet_data.php endpoint
            
            // Simulation using mock data structure
            const petCard = document.querySelector(`[data-pet-id="${petId}"]`);
            const petName = petCard.querySelector('.pet-name').textContent;
            const petTypeBreed = petCard.querySelector('.pet-type-breed').textContent.split('•').map(s => s.trim());
            const petImage = petCard.querySelector('.pet-image') ? petCard.querySelector('.pet-image').src : 'https://placehold.co/150x150/e1f5fe/4a9d6f?text=NO+PIC';

            const modalBody = document.getElementById('viewModalBody');
            
            // Display loading state first (since this would be an async operation)
            modalBody.innerHTML = '<p>Fetching details...</p>';
            document.getElementById('viewModal').style.display = 'flex';
            
            setTimeout(() => {
                // Simulate data retrieval (replace with actual AJAX/fetch in production)
                modalBody.innerHTML = `
                    <img src="${petImage}" class="modal-pet-image" alt="${petName}">
                    <h2 style="color: #2d5a3d; margin-bottom: 1rem;">${petName}</h2>
                    <div style="text-align: left; max-width: 400px; margin: 0 auto;">
                        <div style="margin-bottom: 1rem;">
                            <strong style="color: #4a9d6f;">🐾 Type:</strong> ${petTypeBreed[0] || 'N/A'}
                        </div>
                        <div style="margin-bottom: 1rem;">
                            <strong style="color: #4a9d6f;">🎯 Breed:</strong> ${petTypeBreed[1] || 'N/A'}
                        </div>
                        <div style="margin-bottom: 1rem;">
                            <strong style="color: #4a9d6f;">🎂 Age:</strong> ${petCard.querySelector('.detail-item:nth-child(1) span:last-child').textContent || 'N/A'}
                        </div>
                        <div style="margin-bottom: 1rem;">
                            <strong style="color: #4a9d6f;">⚧️ Gender:</strong> ${petCard.querySelector('.detail-item:nth-child(2) span:last-child').textContent || 'N/A'}
                        </div>
                        <div style="margin-bottom: 1rem;">
                            <strong style="color: #4a9d6f;">📝 Notes:</strong>
                            <p style="margin-top: 0.5rem; color: #66bb6a; line-height: 1.5;">[Notes would appear here from the database]</p>
                        </div>
                    </div>
                `;
            }, 500); // Simulated delay
        }

        function closeModal() {
            document.getElementById('deleteModal').style.display = 'none';
            currentPetToDeleteId = null;
        }

        function closeViewModal() {
            document.getElementById('viewModal').style.display = 'none';
        }

        function checkIfEmpty() {
            const petsGrid = document.getElementById('petsGrid');
            // Filter out non-element nodes (like text nodes if the PHP loop was empty)
            const petCards = Array.from(petsGrid.children).filter(node => node.nodeType === 1); 

            if (petCards.length === 0) {
                petsGrid.innerHTML = `
                    <div class="empty-state">
                        <div class="empty-icon">🐾</div>
                        <h2 class="empty-title">No Pets Added Yet</h2>
                        <p class="empty-text">Start building your pet family by adding your first furry friend!</p>
                        <a href="add_pet.php" class="add-pet-btn" style="text-decoration: none;">
                            ➕ Add Your First Pet
                        </a>
                    </div>
                `;
            }
        }

        // Close modals when clicking outside
        window.onclick = function(event) {
            const deleteModal = document.getElementById('deleteModal');
            const viewModal = document.getElementById('viewModal');
            if (event.target === deleteModal) {
                closeModal();
            }
            if (event.target === viewModal) {
                closeViewModal();
            }
        }

        // Add fadeOut and fadeIn animations (kept from original script)
        const style = document.createElement('style');
        style.textContent = `
            @keyframes fadeOut {
                from { opacity: 1; transform: scale(1); }
                to { opacity: 0; transform: scale(0.8); }
            }
            @keyframes fadeIn {
                from { opacity: 0; transform: translateY(20px) scale(0.9); }
                to { opacity: 1; transform: translateY(0) scale(1); }
            }
        `;
        document.head.appendChild(style);

        // Call check on load to ensure the grid is correct if PHP found no pets
        window.onload = checkIfEmpty;
    </script>
</body>
</html>