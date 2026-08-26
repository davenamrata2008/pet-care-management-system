<?php
// my_appointments.php - FINAL WORKING CODE WITH CLEAN DESIGN

// PHP Error Reporting (for development)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session to get user ID
session_start();

// =================================================================================
// 1. DATABASE CONFIGURATION & CONNECTION
// =================================================================================
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "pet_care_db";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// =================================================================================
// 2. SESSION & USER IDENTIFICATION
// =================================================================================
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$loggedInUserId = $_SESSION['user_id'];

// =================================================================================
// 3. AJAX HANDLER FOR SOFT DELETE (THE FIX)
// =================================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel_appointment') {
    header('Content-Type: application/json');
    $appointment_id = isset($_POST['appointment_id']) ? (int)$_POST['appointment_id'] : 0;

    if ($appointment_id > 0) {
        $sql = "UPDATE appointments SET status = 'cancelled' WHERE appointment_id = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $appointment_id, $loggedInUserId);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                echo json_encode(['success' => true, 'message' => 'Appointment successfully cancelled.']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Appointment not found or permission denied.']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error during cancellation.']);
        }
        $stmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid appointment ID provided.']);
    }
    $conn->close();
    exit(); // Stop script after handling AJAX
}

// =================================================================================
// 4. FETCH APPOINTMENTS FROM DATABASE (excluding cancelled)
// =================================================================================
$appointments = [];
$sql = "SELECT 
            a.appointment_id AS id,
            s.name AS service,
            s.description AS description,
            p.pet_name AS pet_name,
            p.pet_type AS pet_type,
            s.price AS price,
            a.appointment_date,
            a.status
        FROM 
            appointments a
        LEFT JOIN 
            pets p ON a.pet_id = p.pet_id
        LEFT JOIN 
            services s ON a.service_id = s.service_id
        WHERE 
            a.user_id = ? AND a.status != 'cancelled'
        ORDER BY 
            a.appointment_date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $loggedInUserId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $dateTime = new DateTime($row['appointment_date']);
        $row['date'] = $dateTime->format('Y-m-d');
        $row['time'] = $dateTime->format('h:i A');
        $row['price'] = '$' . number_format($row['price'] ?? 0, 2);
        $row['vet'] = 'Staff Member TBD'; 
        
        $row['is_new'] = (strtotime($row['date']) > strtotime('-7 days') && $row['status'] === 'pending');
        
        if ($row['status'] === 'pending') {
            $row['status'] = 'scheduled'; // Display name
        }
        
        $appointments[] = $row;
    }
}
$stmt->close();
$conn->close();

// =================================================================================
// 5. CALCULATE STATS
// =================================================================================
$total_appointments = count($appointments);
$upcoming_appointments = 0;
$completed_appointments = 0;
$pending_confirmations = 0;
$todayDate = date('Y-m-d');

foreach ($appointments as $apt) {
    if ($apt['status'] === 'completed') {
        $completed_appointments++;
    } elseif ($apt['status'] === 'scheduled' || $apt['status'] === 'confirmed') {
        if ($apt['date'] >= $todayDate) {
            $upcoming_appointments++;
            if ($apt['status'] === 'scheduled') {
                $pending_confirmations++;
            }
        }
    }
}

// Pass all appointments to JavaScript for dynamic updates
$appointmentsJson = json_encode($appointments);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments - FurEverFriends</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
       * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

:root {
    /* Luxury Brown & Gold Palette */
    --primary-brown: #2E1A1A;
    --dark-brown: #1A0F0F;
    --light-brown: #4A3428;
    --primary-gold: #C9A961;
    --dark-gold: #8B6F47;
    --light-gold: #D4AF37;
    
    /* Background Colors */
    --pure-white: #ffffff;
    --off-white: #FAF9F6;
    --light-cream: #F5F3EF;
    --cream: #EFEBE4;
    
    /* Text Colors */
    --dark-black: #2E1A1A;
    --soft-black: #4A3428;
    --text-gray: #6B5B4D;
    --text-light: #8B7D6B;
    
    /* Border Colors */
    --border-gold: rgba(201, 169, 97, 0.2);
    --border-light: rgba(201, 169, 97, 0.15);
    
    /* Status Colors */
    --success-green: #4A7C59;
    --warning-amber: #D97706;
    --danger-red: #C53030;
    
    /* Shadows */
    --shadow: 0 4px 6px -1px rgba(201, 169, 97, 0.1);
    --shadow-md: 0 8px 16px rgba(201, 169, 97, 0.12);
    --shadow-lg: 0 12px 24px rgba(201, 169, 97, 0.15);
    --shadow-xl: 0 20px 40px rgba(201, 169, 97, 0.2);
    
    /* Gradients */
    --gradient-gold: linear-gradient(135deg, #C9A961 0%, #D4AF37 100%);
    --gradient-brown: linear-gradient(135deg, #8B6F47 0%, #A68A64 100%);
    --gradient-luxury: linear-gradient(135deg, #2E1A1A 0%, #8B6F47 50%, #C9A961 100%);
    
    --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    background: linear-gradient(135deg, #FAF9F6 0%, #F5F3EF 50%, #EFEBE4 100%);
    color: var(--dark-black);
    line-height: 1.6;
    min-height: 100vh;
}

.header {
    background: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(20px);
    border-bottom: 2px solid var(--border-gold);
    padding: 1.5rem 0;
    position: sticky;
    top: 0;
    z-index: 1000;
    box-shadow: var(--shadow-md);
}

.header-container {
    max-width: 1400px;
    margin: 0 auto;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 2rem;
}

.logo {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    text-decoration: none;
}

.logo-icon {
    width: 50px;
    height: 50px;
    background: var(--gradient-gold);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--pure-white);
    font-size: 1.25rem;
    box-shadow: var(--shadow);
    transition: var(--transition);
}

.logo:hover .logo-icon {
    transform: scale(1.05);
    box-shadow: var(--shadow-md);
}

.logo-text {
    font-size: 1.75rem;
    font-weight: 800;
    background: var(--gradient-luxury);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.user-info {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: var(--primary-brown);
    font-weight: 600;
    padding: 0.75rem 1.5rem;
    background: rgba(201, 169, 97, 0.08);
    border-radius: 12px;
    border: 2px solid var(--border-light);
    transition: var(--transition);
}

.user-info:hover {
    background: rgba(201, 169, 97, 0.12);
    border-color: var(--primary-gold);
}

.main-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 3rem 2rem;
}

.page-header {
    text-align: center;
    margin-bottom: 3rem;
    padding: 3rem 2rem;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    border-radius: 24px;
    box-shadow: var(--shadow-lg);
    border: 2px solid var(--border-light);
    position: relative;
    overflow: hidden;
}

.page-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: var(--gradient-gold);
}

.page-title {
    font-size: 3.5rem;
    font-weight: 900;
    background: var(--gradient-luxury);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 0.5rem;
    letter-spacing: -1px;
}

.page-subtitle {
    color: var(--text-gray);
    font-size: 1.25rem;
    font-weight: 500;
}

.quick-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 2rem;
    margin-bottom: 4rem;
}

.stat-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    border: 2px solid var(--border-light);
    border-radius: 20px;
    padding: 2rem;
    text-align: center;
    transition: var(--transition);
    box-shadow: var(--shadow);
    position: relative;
    overflow: hidden;
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: var(--gradient-gold);
    transform: scaleX(0);
    transition: transform 0.6s ease;
}

.stat-card:hover::before {
    transform: scaleX(1);
}

.stat-card:hover {
    transform: translateY(-8px);
    box-shadow: var(--shadow-lg);
    border-color: var(--primary-gold);
}

.stat-icon {
    width: 60px;
    height: 60px;
    background: var(--gradient-gold);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1.5rem;
    color: var(--pure-white);
    font-size: 1.5rem;
    box-shadow: var(--shadow);
    transition: var(--transition);
}

.stat-card:hover .stat-icon {
    transform: scale(1.1);
    box-shadow: var(--shadow-md);
}

.stat-number {
    font-size: 3rem;
    font-weight: 800;
    background: var(--gradient-gold);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 0.5rem;
}

.stat-label {
    color: var(--text-gray);
    font-size: 1rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.appointments-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
    gap: 2rem;
    margin-bottom: 2rem;
}

.appointment-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    border: 2px solid var(--border-light);
    border-radius: 24px;
    padding: 2rem;
    transition: var(--transition);
    box-shadow: var(--shadow);
    position: relative;
    overflow: hidden;
}

.appointment-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: var(--gradient-gold);
    transform: scaleX(0);
    transition: transform 0.3s ease;
}

.appointment-card:hover::before {
    transform: scaleX(1);
}

.appointment-card:hover {
    transform: translateY(-8px);
    box-shadow: var(--shadow-xl);
    border-color: var(--primary-gold);
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid var(--border-light);
}

.service-info {
    flex: 1;
}

.service-name {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--primary-brown);
    margin-bottom: 0.5rem;
}

.service-description {
    color: var(--text-gray);
    font-size: 1rem;
    line-height: 1.5;
}

.status-badge {
    padding: 0.6rem 1.2rem;
    border-radius: 25px;
    font-size: 0.85rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border: 2px solid;
    box-shadow: var(--shadow);
}

.status-scheduled {
    background: linear-gradient(135deg, #D97706, #F59E0B);
    color: var(--pure-white);
    border-color: #D97706;
}

.status-confirmed {
    background: var(--gradient-gold);
    color: var(--pure-white);
    border-color: var(--dark-gold);
}

.status-completed {
    background: var(--gradient-brown);
    color: var(--pure-white);
    border-color: var(--dark-brown);
}

.appointment-details {
    margin-bottom: 2rem;
}

.detail-row {
    display: flex;
    align-items: center;
    margin-bottom: 1.5rem;
    gap: 1rem;
}

.detail-icon {
    width: 45px;
    height: 45px;
    border: 2px solid var(--primary-gold);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    flex-shrink: 0;
    color: var(--primary-gold);
    background: rgba(201, 169, 97, 0.08);
    transition: var(--transition);
}

.detail-row:hover .detail-icon {
    background: rgba(201, 169, 97, 0.15);
    transform: scale(1.05);
}

.detail-content {
    flex: 1;
}

.detail-label {
    font-size: 0.85rem;
    color: var(--text-light);
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.detail-value {
    font-size: 1.1rem;
    font-weight: 700;
    color: var(--primary-brown);
    margin-top: 0.3rem;
}

.card-actions {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}

.action-btn {
    flex: 1;
    min-width: 140px;
    padding: 1rem 1.5rem;
    border: 2px solid;
    border-radius: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: var(--transition);
    font-size: 1rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    box-shadow: var(--shadow);
}

.btn-danger {
    background: linear-gradient(135deg, #C53030, #E53E3E);
    color: var(--pure-white);
    border-color: #C53030;
}

.btn-danger:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
    filter: brightness(1.1);
}

.btn-danger:disabled {
    background: var(--text-light);
    border-color: var(--text-light);
    cursor: not-allowed;
    transform: none;
    opacity: 0.6;
}

.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    border: 2px solid var(--border-light);
    border-radius: 24px;
    grid-column: 1 / -1;
    box-shadow: var(--shadow-lg);
}

.empty-icon {
    width: 80px;
    height: 80px;
    background: rgba(201, 169, 97, 0.1);
    border: 2px solid var(--border-gold);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1.5rem;
    color: var(--primary-gold);
    font-size: 2rem;
}

.empty-title {
    font-size: 1.8rem;
    font-weight: 700;
    margin-bottom: 0.8rem;
    color: var(--primary-brown);
}

.empty-description {
    color: var(--text-gray);
    font-size: 1.1rem;
    max-width: 500px;
    margin: 0 auto;
}

/* Responsive Design */
@media (max-width: 768px) {
    .main-container {
        padding: 2rem 1rem;
    }

    .header-container {
        padding: 0 1rem;
    }

    .page-title {
        font-size: 2.5rem;
    }

    .quick-stats {
        grid-template-columns: repeat(2, 1fr);
        gap: 1rem;
    }

    .appointments-grid {
        grid-template-columns: 1fr;
        gap: 1.5rem;
    }

    .card-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }

    .detail-row {
        margin-bottom: 1rem;
    }

    .page-header {
        padding: 2rem 1rem;
    }
}

/* Loading and Animation */
.loading {
    opacity: 0.6;
    pointer-events: none;
    filter: grayscale(50%);
}

.fade-out {
    transition: opacity 0.5s ease, transform 0.5s ease;
    opacity: 0;
    transform: scale(0.95);
}

/* Additional Enhancement Effects */
.appointment-card::after {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(201, 169, 97, 0.03) 0%, transparent 70%);
    pointer-events: none;
}
    </style>
</head>
<body>
    <header class="header">
        <div class="header-container">
            <a href="#" class="logo">
                <div class="logo-icon">
                    <i class="fas fa-paw"></i>
                </div>
                <span class="logo-text">FurEverFriends</span>
            </a>
            <div class="user-info">
                <i class="fas fa-user-circle" style="font-size: 1.5rem; color: var(--primary-green);"></i>
                <span>Welcome Back!</span>
            </div>
        </div>
    </header>

    <main class="main-container">
        <section class="page-header">
            <h1 class="page-title">My Appointments</h1>
            <p class="page-subtitle">Manage your pet care appointments with ease</p>
        </section>

        <section class="quick-stats">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="stat-number" id="total-stat"><?php echo $total_appointments; ?></div>
                <div class="stat-label">Total Appointments</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-number" id="upcoming-stat"><?php echo $upcoming_appointments; ?></div>
                <div class="stat-label">Upcoming</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-number" id="completed-stat"><?php echo $completed_appointments; ?></div>
                <div class="stat-label">Completed</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-number" id="pending-stat"><?php echo $pending_confirmations; ?></div>
                <div class="stat-label">Scheduled/Pending</div>
            </div>
        </section>
        
        <section class="appointments-container">
            <div id="gridView" class="appointments-grid">
                <?php if (empty($appointments)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-calendar-times"></i>
                        </div>
                        <h2 class="empty-title">No Appointments Found</h2>
                        <p class="empty-description">You haven't booked any appointments yet. Let's get your furry friends the care they deserve!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($appointments as $appointment): ?>
                        <div class="appointment-card <?php echo $appointment['is_new'] ? 'new-appointment' : ''; ?>" 
                             data-appointment-id="<?php echo $appointment['id']; ?>">
                            <div class="card-header">
                                <div class="service-info">
                                    <h3 class="service-name"><?php echo htmlspecialchars($appointment['service'] ?? 'N/A'); ?></h3>
                                    <p class="service-description"><?php echo htmlspecialchars($appointment['description'] ?? 'No description provided.'); ?></p>
                                </div>
                                <div class="status-badge status-<?php echo $appointment['status']; ?>">
                                    <?php echo ucfirst($appointment['status']); ?>
                                </div>
                            </div>
                            <div class="appointment-details">
                                <div class="detail-row">
                                    <div class="detail-icon">
                                        <i class="fas fa-paw"></i>
                                    </div>
                                    <div class="detail-content">
                                        <div class="detail-label">Pet</div>
                                        <div class="detail-value"><?php echo htmlspecialchars($appointment['pet_name'] ?? 'N/A'); ?> (<?php echo htmlspecialchars($appointment['pet_type'] ?? 'N/A'); ?>)</div>
                                    </div>
                                </div>
                                <div class="detail-row">
                                    <div class="detail-icon">
                                        <i class="fas fa-calendar"></i>
                                    </div>
                                    <div class="detail-content">
                                        <div class="detail-label">Date</div>
                                        <div class="detail-value"><?php echo date('l, F j, Y', strtotime($appointment['date'])); ?></div>
                                    </div>
                                </div>
                                <div class="detail-row">
                                    <div class="detail-icon">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                    <div class="detail-content">
                                        <div class="detail-label">Time</div>
                                        <div class="detail-value"><?php echo htmlspecialchars($appointment['time']); ?></div>
                                    </div>
                                </div>
                                <div class="detail-row">
                                    <div class="detail-icon">
                                        <i class="fas fa-rupee-sign"></i>
                                    </div>
                                    <div class="detail-content">
                                        <div class="detail-label">Price</div>
                                        <div class="detail-value"><?php echo htmlspecialchars($appointment['price']); ?></div>
                                    </div>
                                </div>
                                <div class="detail-row">
                                    <div class="detail-icon">
                                        <i class="fas fa-user-md"></i>
                                    </div>
                                    <div class="detail-content">
                                        <div class="detail-label">Provider</div>
                                        <div class="detail-value"><?php echo htmlspecialchars($appointment['vet']); ?></div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-actions">
                                <?php if ($appointment['status'] === 'scheduled' || $appointment['status'] === 'confirmed'): ?>
                                    <button class="action-btn btn-danger" onclick="cancelAppointment(<?php echo $appointment['id']; ?>)">
                                        <i class="fas fa-times"></i>
                                        Cancel Appointment
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <script>
        // Store appointments data from PHP into a JavaScript variable
        let appointmentsData = <?php echo $appointmentsJson; ?>;

        // Handle appointment cancellation
        async function cancelAppointment(appointmentId) {
            if (!confirm('Are you sure you want to cancel this appointment?')) {
                return;
            }

            const card = document.querySelector(`[data-appointment-id='${appointmentId}']`);
            const button = card.querySelector('.btn-danger');
            
            button.disabled = true;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Cancelling...';

            const formData = new URLSearchParams();
            formData.append('action', 'cancel_appointment');
            formData.append('appointment_id', appointmentId);

            try {
                const response = await fetch('my_appointments.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                if (result.success) {
                    // Find and remove the cancelled appointment from JS array
                    const cancelledAppointmentIndex = appointmentsData.findIndex(apt => apt.id === appointmentId);
                    if (cancelledAppointmentIndex > -1) {
                        appointmentsData.splice(cancelledAppointmentIndex, 1);
                        updateStats();
                    }

                    // Animate card removal
                    card.classList.add('fade-out');
                    
                    setTimeout(() => {
                        card.remove();
                        if (document.querySelectorAll('.appointment-card').length === 0) {
                            const grid = document.getElementById('gridView');
                            grid.innerHTML = `<div class="empty-state">
                                                <div class="empty-icon">
                                                    <i class="fas fa-calendar-times"></i>
                                                </div>
                                                <h2 class="empty-title">No Appointments Found</h2>
                                                <p class="empty-description">All appointments have been handled!</p>
                                              </div>`;
                        }
                    }, 500);

                    alert(result.message);
                } else {
                    alert('Error: ' + result.message);
                    button.disabled = false;
                    button.innerHTML = '<i class="fas fa-times"></i> Cancel Appointment';
                }

            } catch (error) {
                console.error('Fetch Error:', error);
                alert('An error occurred. Please try again.');
                button.disabled = false;
                button.innerHTML = '<i class="fas fa-times"></i> Cancel Appointment';
            }
        }

        // Update stats dynamically
        function updateStats() {
            const totalStat = document.getElementById('total-stat');
            const upcomingStat = document.getElementById('upcoming-stat');
            const completedStat = document.getElementById('completed-stat');
            const pendingStat = document.getElementById('pending-stat');
            const today = new Date().toISOString().split('T')[0];

            let total = appointmentsData.length;
            let upcoming = 0;
            let completed = 0;
            let pending = 0;

            for(const apt of appointmentsData) {
                 if (apt.status === 'completed') {
                    completed++;
                } else if (apt.status === 'scheduled' || apt.status === 'confirmed') {
                    if (apt.date >= today) {
                        upcoming++;
                        if (apt.status === 'scheduled') {
                            pending++;
                        }
                    }
                }
            }
            
            totalStat.textContent = total;
            upcomingStat.textContent = upcoming;
            completedStat.textContent = completed;
            pendingStat.textContent = pending;
        }
    </script>
</body>
</html>