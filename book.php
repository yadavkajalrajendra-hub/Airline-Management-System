<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$host = 'localhost';
$dbname = 'skywing_db';
$username = 'root';
$password = '';


try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Check if user is logged in
$logged_in_user = null;
if (isset($_SESSION['user_email'])) {
    $stmt = $pdo->prepare("SELECT * FROM passenger_profiles WHERE email = ?");
    $stmt->execute([$_SESSION['user_email']]);
    $logged_in_user = $stmt->fetch(PDO::FETCH_ASSOC);
}

// If not logged in, redirect to login page
if (!$logged_in_user) {
    header("Location: user.php");
    exit();
}

// Handle booking submission
$bookingResponse = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'book_flight') {
    $full_name = trim($_POST['full_name'] ?? '');
    $age = intval($_POST['age'] ?? 0);
    $email = trim($_POST['email'] ?? '');
    $flight_number = trim($_POST['flight_number'] ?? '');
    $source_city = trim($_POST['source_city'] ?? '');
    $destination_city = trim($_POST['destination_city'] ?? '');
    $journey_date = trim($_POST['journey_date'] ?? '');
    $flight_class = trim($_POST['flight_class'] ?? '');
    $price = trim($_POST['price'] ?? '');
    
    if ($email !== $_SESSION['user_email']) {
        $bookingResponse = ['success' => false, 'message' => '❌ You can only book flights for yourself!'];
    } elseif (empty($full_name) || $age <= 0 || empty($email) || empty($flight_number) || empty($source_city) || empty($destination_city) || empty($journey_date)) {
        $bookingResponse = ['success' => false, 'message' => 'Please fill all required fields.'];
    } else {
        try {
            $passenger_id = $logged_in_user['passenger_id'];
            
            // Update passenger profile
            $stmt = $pdo->prepare("UPDATE passenger_profiles SET full_name = ?, age = ? WHERE passenger_id = ?");
            $stmt->execute([$full_name, $age, $passenger_id]);
            
            // Check for existing booking
            $stmt = $pdo->prepare("SELECT booking_id FROM bookings WHERE passenger_id = ? AND flight_number = ? AND journey_date = ? AND booking_status = 'Confirmed'");
            $stmt->execute([$passenger_id, $flight_number, $journey_date]);
            $existingBooking = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($existingBooking) {
                $bookingResponse = ['success' => false, 'message' => '⚠️ You have already booked this flight on this date!'];
            } else {
                $booking_ref = 'SKW' . date('Ymd') . strtoupper(substr(uniqid(), -6));
                
                $stmt = $pdo->prepare("INSERT INTO bookings (passenger_id, flight_number, source_city, destination_city, journey_date, flight_class, price, booking_status, booking_ref) VALUES (?, ?, ?, ?, ?, ?, ?, 'Confirmed', ?)");
                $stmt->execute([$passenger_id, $flight_number, $source_city, $destination_city, $journey_date, $flight_class, $price, $booking_ref]);
                $booking_id = $pdo->lastInsertId();
                
                $bookingResponse = ['success' => true, 'booking_id' => $booking_id, 'booking_ref' => $booking_ref, 'message' => '✅ Booking confirmed successfully!'];
            }
        } catch (PDOException $e) {
            $bookingResponse = ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
}

// Handle cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel_booking') {
    $booking_id = intval($_POST['booking_id'] ?? 0);
    
    if ($booking_id > 0) {
        try {
            $stmt = $pdo->prepare("UPDATE bookings SET booking_status = 'Cancelled' WHERE booking_id = ? AND passenger_id = ? AND booking_status = 'Confirmed'");
            $stmt->execute([$booking_id, $logged_in_user['passenger_id']]);
            
            if ($stmt->rowCount() > 0) {
                $bookingResponse = ['success' => true, 'message' => '✅ Booking cancelled successfully!'];
            } else {
                $bookingResponse = ['success' => false, 'message' => 'Booking not found or already cancelled.'];
            }
        } catch (PDOException $e) {
            $bookingResponse = ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    } else {
        $bookingResponse = ['success' => false, 'message' => 'Invalid booking information.'];
    }
}

// Fetch ONLY logged-in user's bookings
$bookings = [];
try {
    $stmt = $pdo->prepare("SELECT b.*, p.full_name, p.age, p.email 
                     FROM bookings b 
                     LEFT JOIN passenger_profiles p ON b.passenger_id = p.passenger_id 
                     WHERE b.passenger_id = ?
                     ORDER BY b.booked_at DESC");
    $stmt->execute([$logged_in_user['passenger_id']]);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handle error gracefully
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>SkyWings | My Flight Bookings</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', 'Segoe UI', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding-bottom: 2rem;
        }

        .navbar {
            background: rgba(10, 37, 64, 0.95);
            backdrop-filter: blur(10px);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: 800;
            background: linear-gradient(135deg, #fff, #ffd89b);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .logo span {
            font-size: 1rem;
            display: block;
            color: rgba(255,255,255,0.7);
            background: none;
            -webkit-background-clip: unset;
            background-clip: unset;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            background: rgba(255,255,255,0.15);
            padding: 0.5rem 1rem;
            border-radius: 50px;
        }

        .user-info i {
            font-size: 1.2rem;
        }

        .logout-btn {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .logout-btn:hover {
            background: #c0392b;
            transform: scale(1.05);
        }

        .nav-buttons {
            display: flex;
            gap: 0.8rem;
            flex-wrap: wrap;
        }

        .menu-btn {
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 0.6rem 1.3rem;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            color: white;
        }

        .menu-btn:hover, .menu-btn.active {
            background: #ffb347;
            color: #0a2540;
            transform: translateY(-2px);
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem 1.5rem;
        }

        .welcome-card {
            background: white;
            border-radius: 1.5rem;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .welcome-card h2 {
            color: #0a2540;
            margin-bottom: 0.5rem;
        }

        .welcome-card p {
            color: #6b7280;
        }

        .stats-filter {
            background: white;
            padding: 1rem 1.8rem;
            border-radius: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .flight-count {
            font-weight: 700;
            color: #1e2f3e;
            font-size: 1.1rem;
        }

        .filter-buttons {
            display: flex;
            gap: 0.6rem;
            flex-wrap: wrap;
        }

        .filter-chip {
            background: #f0f2f5;
            border: none;
            padding: 0.5rem 1.2rem;
            border-radius: 30px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }

        .filter-chip.active-filter {
            background: #0a2540;
            color: white;
        }

        .flights-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 1.8rem;
        }

        .flight-card {
            background: white;
            border-radius: 1.5rem;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
        }

        .flight-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }

        .card-header {
            background: linear-gradient(135deg, #0a2b3e, #1c4e6e);
            padding: 1.2rem;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .flight-no {
            font-weight: 800;
            font-size: 1.2rem;
        }

        .flight-class {
            background: rgba(255, 193, 7, 0.3);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .card-body {
            padding: 1.3rem;
        }

        .route {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .airport-code {
            font-weight: 800;
            font-size: 1.3rem;
            color: #0a2540;
        }

        .city-name {
            font-size: 0.75rem;
            color: #6b7280;
        }

        .flight-direction {
            color: #ffb347;
            font-weight: bold;
        }

        .times {
            display: flex;
            justify-content: space-between;
            background: #f8fafc;
            padding: 0.8rem;
            border-radius: 1rem;
            margin: 1rem 0;
        }

        .time-main {
            font-weight: 800;
            font-size: 1rem;
        }

        .duration {
            font-size: 0.7rem;
            color: #6b7280;
        }

        .price-status {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1rem;
            padding-top: 0.8rem;
            border-top: 1px solid #e5e7eb;
        }

        .price {
            font-size: 1.5rem;
            font-weight: 800;
            color: #e67e22;
        }

        .book-btn-sm {
            background: linear-gradient(135deg, #0a2540, #1c4e6e);
            border: none;
            padding: 0.5rem 1.3rem;
            border-radius: 2rem;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }

        .book-btn-sm:hover {
            background: #ffb347;
            color: #0a2540;
            transform: scale(1.05);
        }

        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(8px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            visibility: hidden;
            opacity: 0;
            transition: 0.3s;
        }

        .modal-overlay.active {
            visibility: visible;
            opacity: 1;
        }

        .modal-card {
            background: linear-gradient(135deg, #fff, #f8f9fa);
            max-width: 550px;
            width: 90%;
            border-radius: 2rem;
            padding: 2rem;
            text-align: center;
            box-shadow: 0 30px 50px rgba(0, 0, 0, 0.3);
            transform: scale(0.95);
            transition: transform 0.3s;
        }

        .modal-overlay.active .modal-card {
            transform: scale(1);
        }

        .modal-card h3 {
            color: #0a2540;
            font-size: 1.8rem;
            margin-bottom: 1rem;
        }

        .modal-flight-detail {
            background: linear-gradient(135deg, #f0f4ff, #e8edf5);
            padding: 1.2rem;
            border-radius: 1.2rem;
            margin: 1rem 0;
            font-size: 0.95rem;
        }

        .booking-form input, .booking-form select {
            width: 100%;
            padding: 0.8rem;
            margin: 0.6rem 0;
            border: 2px solid #e5e7eb;
            border-radius: 1rem;
            font-size: 1rem;
            transition: 0.2s;
        }

        .booking-form input:focus, .booking-form select:focus {
            outline: none;
            border-color: #ffb347;
        }

        .form-row {
            display: flex;
            gap: 1rem;
        }

        .confirm-book {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 2rem;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
        }

        .confirm-cancel {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }

        .close-modal {
            background: #95a5a6;
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 2rem;
            font-weight: bold;
            cursor: pointer;
        }

        .ticket-card {
            background: linear-gradient(135deg, #fff, #fef9e7);
            border-radius: 1.5rem;
            margin: 1rem 0;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }

        .ticket-pattern {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 8px;
            background: linear-gradient(90deg, #ffb347, #ff8c00, #ffb347);
        }

        .ticket-header {
            background: linear-gradient(135deg, #0a2540, #1c4e6e);
            padding: 1.2rem 1.5rem;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .airline-name {
            font-size: 1.5rem;
            font-weight: 800;
            letter-spacing: 2px;
        }

        .airline-tagline {
            font-size: 0.7rem;
            opacity: 0.8;
        }

        .ticket-status {
            background: #27ae60;
            padding: 0.3rem 1rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .ticket-status.cancelled {
            background: #e74c3c;
        }

        .ticket-body {
            padding: 1.5rem;
        }

        .flight-route {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 1.5rem 0;
        }

        .flight-city {
            text-align: center;
            flex: 1;
        }

        .city-code {
            font-size: 2rem;
            font-weight: 800;
            color: #0a2540;
            letter-spacing: 2px;
        }

        .city-name {
            font-size: 0.85rem;
            color: #6b7280;
            margin-top: 0.3rem;
        }

        .flight-icon {
            flex: 0.5;
            text-align: center;
            font-size: 1.8rem;
            color: #ffb347;
        }

        .flight-info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 1rem;
            margin: 1rem 0;
        }

        .info-item {
            text-align: left;
        }

        .info-label {
            font-size: 0.7rem;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .info-value {
            font-size: 1rem;
            font-weight: 600;
            color: #0a2540;
            margin-top: 0.2rem;
        }

        .price-class {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 2px dashed #e5e7eb;
        }

        .flight-class-badge {
            background: linear-gradient(135deg, #ffb347, #ff8c00);
            padding: 0.3rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.8rem;
        }

        .ticket-price {
            font-size: 1.3rem;
            font-weight: 800;
            color: #e67e22;
        }

        .qr-container {
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 1rem 0;
            padding: 1rem;
            background: white;
            border-radius: 1rem;
            border: 2px solid #ffb347;
            min-height: 250px;
        }

        .qr-container img, .qr-container canvas {
            max-width: 220px;
            height: auto;
        }

        .booking-ref {
            text-align: center;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #e5e7eb;
            font-size: 0.8rem;
            color: #6b7280;
        }

        .download-ticket {
            background: linear-gradient(135deg, #ffb347, #ff8c00);
            width: 100%;
            padding: 0.8rem;
            border: none;
            border-radius: 2rem;
            color: white;
            font-weight: bold;
            cursor: pointer;
            margin-top: 0.5rem;
            transition: 0.3s;
        }

        .download-ticket:hover {
            transform: scale(1.02);
        }

        .bookings-table-section {
            margin-top: 3rem;
            background: white;
            border-radius: 1.5rem;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .bookings-table {
            width: 100%;
            border-collapse: collapse;
        }

        .bookings-table th, .bookings-table td {
            padding: 0.8rem;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }

        .bookings-table th {
            background: #0a2540;
            color: white;
        }

        .view-ticket-btn, .cancel-btn-sm {
            padding: 0.4rem 1rem;
            border-radius: 1.5rem;
            border: none;
            cursor: pointer;
            font-weight: 600;
            margin: 0.2rem;
        }

        .view-ticket-btn {
            background: #ffb347;
            color: #0a2540;
        }

        .cancel-btn-sm {
            background: #e74c3c;
            color: white;
        }

        .toast-message {
            position: fixed;
            bottom: 2rem;
            left: 50%;
            transform: translateX(-50%);
            background: #1e293b;
            color: white;
            padding: 0.8rem 1.8rem;
            border-radius: 60px;
            font-weight: 500;
            opacity: 0;
            transition: 0.3s;
            z-index: 1100;
            white-space: nowrap;
        }

        .toast-show {
            opacity: 1;
        }

        .no-bookings {
            text-align: center;
            padding: 2rem;
            color: #6b7280;
        }

        .booking-count {
            background: #ffb347;
            color: #0a2540;
            padding: 0.2rem 0.6rem;
            border-radius: 20px;
            font-size: 0.8rem;
            margin-left: 0.5rem;
        }

        @media (max-width: 680px) {
            .form-row {
                flex-direction: column;
            }
            .toast-message {
                white-space: normal;
                width: 90%;
                text-align: center;
            }
            .bookings-table {
                display: block;
                overflow-x: auto;
            }
            .user-info {
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body>

    <div class="navbar">
        <div class="logo">
            ✈️ SKYWINGS AIRLINE
            <span>Fly Beyond Expectations</span>
        </div>
        <div class="user-info">
            <i class="fas fa-user-circle"></i>
            <span><?php echo htmlspecialchars($logged_in_user['full_name']); ?></span>
            <span style="font-size:0.8rem;">(<?php echo htmlspecialchars($logged_in_user['email']); ?>)</span>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="welcome-card">
            <h2>Welcome back, <?php echo htmlspecialchars($logged_in_user['full_name']); ?>! 👋</h2>
            <p>You have <?php echo count($bookings); ?> booking(s) with SkyWings Airline. Book your next adventure today!</p>
        </div>

        <div class="stats-filter">
            <div class="flight-count" id="flightCountDisplay">✈️ Available Flights</div>
            <div class="filter-buttons">
                <button class="filter-chip active-filter" data-filter="all">All</button>
                <button class="filter-chip" data-filter="Business">Business</button>
                <button class="filter-chip" data-filter="First Class">First Class</button>
                <button class="filter-chip" data-filter="Economy">Economy</button>
            </div>
        </div>

        <div id="flightsContainer" class="flights-grid"></div>

        <div class="bookings-table-section">
            <h3 style="margin-bottom: 1rem;">
                📋 My Bookings 
                <span class="booking-count" id="bookingCount"><?php echo count($bookings); ?></span>
            </h3>
            <div style="overflow-x: auto;">
                <table class="bookings-table">
                    <thead>
                        <tr>
                            <th>Booking Ref</th>
                            <th>Flight</th>
                            <th>Route</th>
                            <th>Date</th>
                            <th>Class</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="bookingsTableBody">
                        <?php if (count($bookings) > 0): ?>
                            <?php foreach ($bookings as $booking): ?>
                                <tr data-booking='<?php echo htmlspecialchars(json_encode($booking), ENT_QUOTES); ?>'>
                                    <td><strong><?php echo htmlspecialchars($booking['booking_ref']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($booking['flight_number']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['source_city']); ?> → <?php echo htmlspecialchars($booking['destination_city']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['journey_date']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['flight_class'] ?? 'Economy'); ?></td>
                                    <td><?php echo htmlspecialchars($booking['price'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span style="background:<?php echo $booking['booking_status'] == 'Confirmed' ? '#27ae60' : '#e74c3c'; ?>; color:white; padding:4px 12px; border-radius:20px; font-size:0.8rem;">
                                            <?php echo $booking['booking_status']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="view-ticket-btn" onclick='viewTicket(<?php echo htmlspecialchars(json_encode($booking), ENT_QUOTES); ?>)'>🎫 View Ticket</button>
                                        <?php if ($booking['booking_status'] == 'Confirmed'): ?>
                                            <button class="cancel-btn-sm" onclick="openCancelModal(<?php echo $booking['booking_id']; ?>)">Cancel</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr class="no-bookings">
                                <td colspan="8" style="text-align:center; padding:2rem;">
                                    🚫 No bookings yet. Book your first flight with SkyWings Airline!
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Booking Modal -->
    <div id="bookingModal" class="modal-overlay">
        <div class="modal-card">
            <h3>✈️ Complete Your Booking</h3>
            <div id="modalFlightInfo" class="modal-flight-detail"></div>
            <form id="bookingForm" method="POST" class="booking-form" onsubmit="return submitBooking(event)">
                <input type="hidden" name="action" value="book_flight">
                <input type="hidden" name="flight_number" id="hidden_flight_no">
                <input type="hidden" name="source_city" id="hidden_source">
                <input type="hidden" name="destination_city" id="hidden_dest">
                <input type="hidden" name="flight_class" id="hidden_class">
                <input type="hidden" name="price" id="hidden_price">
                <div class="form-row">
                    <input type="text" name="full_name" id="full_name" placeholder="Full Name" value="<?php echo htmlspecialchars($logged_in_user['full_name']); ?>" required>
                    <input type="number" name="age" id="age" placeholder="Age" value="<?php echo $logged_in_user['age']; ?>" required min="1" max="120">
                </div>
                <input type="email" name="email" id="email" placeholder="Email Address" value="<?php echo htmlspecialchars($logged_in_user['email']); ?>" required readonly style="background:#f0f2f5;">
                <input type="date" name="journey_date" id="journey_date" required min="<?php echo date('Y-m-d'); ?>">
                <div style="display: flex; gap: 0.8rem; justify-content: center; margin-top: 1.5rem;">
                    <button type="submit" class="confirm-book">✅ Confirm Booking</button>
                    <button type="button" class="close-modal" onclick="closeBookingModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Ticket Modal -->
    <div id="ticketModal" class="modal-overlay">
        <div class="modal-card" style="max-width: 550px; max-height: 90vh; overflow-y: auto;">
            <h3>🎫 Your E-Ticket with QR Code</h3>
            <div id="ticketContent"></div>
            <button id="downloadTicketBtn" class="download-ticket">⬇️ Download Ticket as Image (PNG)</button>
            <button class="close-modal" onclick="closeTicketModal()" style="margin-top: 0.5rem;">Close</button>
        </div>
    </div>

    <!-- Cancel Modal -->
    <div id="cancelModal" class="modal-overlay">
        <div class="modal-card">
            <h3>⚠️ Cancel Booking</h3>
            <p style="margin: 1rem 0;">Are you sure you want to cancel this booking?</p>
            <div id="cancelFlightInfo" class="modal-flight-detail"></div>
            <form id="cancelForm" method="POST">
                <input type="hidden" name="action" value="cancel_booking">
                <input type="hidden" name="booking_id" id="cancel_booking_id">
                <div style="display: flex; gap: 0.8rem; justify-content: center;">
                    <button type="submit" class="confirm-book confirm-cancel">✅ Yes, Cancel</button>
                    <button type="button" class="close-modal" onclick="closeCancelModal()">No, Go Back</button>
                </div>
            </form>
        </div>
    </div>

    <div id="toastMsg" class="toast-message">✨ Message</div>

    <script>
        const allFlights = [
            { no: 'SW-302', fromC: 'BOM', fromN: 'Mumbai', toC: 'DXB', toN: 'Dubai', dep: '08:30', arr: '10:45', dur: '3h 15m', cls: 'Business', price: '₹28,500' },
            { no: 'SW-410', fromC: 'DEL', fromN: 'Delhi', toC: 'SIN', toN: 'Singapore', dep: '12:20', arr: '20:35', dur: '5h 15m', cls: 'Economy', price: '₹32,800' },
            { no: 'SW-205', fromC: 'BLR', fromN: 'Bangalore', toC: 'CDG', toN: 'Paris', dep: '23:15', arr: '06:40+1', dur: '8h 55m', cls: 'First Class', price: '₹52,000' },
            { no: 'SW-189', fromC: 'BOM', fromN: 'Mumbai', toC: 'LHR', toN: 'London', dep: '02:30', arr: '07:20', dur: '9h 20m', cls: 'Business', price: '₹68,000' },
            { no: 'SW-567', fromC: 'PNQ', fromN: 'Pune', toC: 'JFK', toN: 'New York', dep: '11:00', arr: '14:30', dur: '15h 30m', cls: 'First Class', price: '₹1,35,000' },
            { no: 'SW-888', fromC: 'MAA', fromN: 'Chennai', toC: 'NRT', toN: 'Tokyo', dep: '20:45', arr: '09:10+1', dur: '7h 25m', cls: 'Business', price: '₹52,000' }
        ];

        let currentFilterClass = "all";
        let currentNavFilter = "flights";
        let currentUserEmail = "<?php echo $logged_in_user['email']; ?>";

        function showToast(message, isError = false) {
            const toast = document.getElementById('toastMsg');
            toast.textContent = message;
            toast.style.background = isError ? '#e74c3c' : '#27ae60';
            toast.classList.add('toast-show');
            setTimeout(() => toast.classList.remove('toast-show'), 3000);
        }

        async function submitBooking(event) {
            event.preventDefault();
            const form = event.target;
            const formData = new FormData(form);
            
            const email = formData.get('email');
            if (email !== currentUserEmail) {
                showToast('❌ You can only book flights for yourself!', true);
                return false;
            }
            
            const date = formData.get('journey_date');
            const today = new Date().toISOString().split('T')[0];
            if (date < today) {
                showToast('❌ Journey date cannot be in the past!', true);
                return false;
            }
            
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            submitBtn.textContent = 'Processing...';
            submitBtn.disabled = true;
            
            try {
                const response = await fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                });
                
                const html = await response.text();
                
                if (html.includes('Booking confirmed successfully')) {
                    showToast('🎉 ✅ Booking confirmed successfully!', false);
                    setTimeout(() => location.reload(), 2000);
                } else if (html.includes('already booked')) {
                    showToast('⚠️ You have already booked this flight on this date!', true);
                } else if (html.includes('Database error')) {
                    const errorMatch = html.match(/Database error: ([^<]+)/);
                    const errorMsg = errorMatch ? errorMatch[1] : 'Database error occurred';
                    showToast('❌ ' + errorMsg, true);
                } else {
                    showToast('❌ Booking failed. Please try again.', true);
                }
                closeBookingModal();
            } catch (error) {
                console.error('Fetch error:', error);
                showToast('❌ Network error. Please try again.', true);
            } finally {
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            }
            return false;
        }

        function getFilteredFlights() {
            let filtered = [...allFlights];
            if (currentFilterClass !== "all") {
                filtered = filtered.filter(f => f.cls === currentFilterClass);
            }
            if (currentNavFilter === "business") filtered = filtered.filter(f => f.cls === "Business");
            else if (currentNavFilter === "first") filtered = filtered.filter(f => f.cls === "First Class");
            else if (currentNavFilter === "economy") filtered = filtered.filter(f => f.cls === "Economy");
            return filtered;
        }

        function renderFlights() {
            const filtered = getFilteredFlights();
            const flightCountDisplay = document.getElementById('flightCountDisplay');
            if (flightCountDisplay) {
                flightCountDisplay.innerHTML = `✈️ ${filtered.length} Available Flights`;
            }
            
            const flightsContainer = document.getElementById('flightsContainer');
            if (!flightsContainer) return;
            
            if (filtered.length === 0) {
                flightsContainer.innerHTML = `<div style="grid-column:1/-1; text-align:center; padding:3rem;">🚫 No flights match</div>`;
                return;
            }

            flightsContainer.innerHTML = filtered.map(flight => `
                <div class="flight-card">
                    <div class="card-header">
                        <span class="flight-no">✈️ ${flight.no}</span>
                        <span class="flight-class">${flight.cls}</span>
                    </div>
                    <div class="card-body">
                        <div class="route">
                            <div><div class="airport-code">${flight.fromC}</div><div class="city-name">${flight.fromN}</div></div>
                            <div class="flight-direction">→ ${flight.dur} →</div>
                            <div><div class="airport-code">${flight.toC}</div><div class="city-name">${flight.toN}</div></div>
                        </div>
                        <div class="times">
                            <div><div class="time-main">${flight.dep}</div><div class="duration">Departure</div></div>
                            <div><div class="time-main">${flight.arr}</div><div class="duration">Arrival</div></div>
                        </div>
                        <div class="price-status">
                            <div class="price">${flight.price}</div>
                            <button class="book-btn-sm" onclick='openBookingModal(${JSON.stringify(flight)})'>Book Now</button>
                        </div>
                    </div>
                </div>
            `).join('');
        }

        function openBookingModal(flight) {
            const modalFlightInfo = document.getElementById('modalFlightInfo');
            if (modalFlightInfo) {
                modalFlightInfo.innerHTML = `
                    <strong>${flight.no}</strong> | ${flight.cls}<br>
                    ✈️ ${flight.fromN} (${flight.fromC}) → ${flight.toN} (${flight.toC})<br>
                    🕒 Depart: ${flight.dep} | Arrive: ${flight.arr}<br>
                    💰 ${flight.price}
                `;
            }
            document.getElementById('hidden_flight_no').value = flight.no;
            document.getElementById('hidden_source').value = flight.fromN;
            document.getElementById('hidden_dest').value = flight.toN;
            document.getElementById('hidden_class').value = flight.cls;
            document.getElementById('hidden_price').value = flight.price;
            document.getElementById('bookingModal').classList.add('active');
        }

        function closeBookingModal() {
            document.getElementById('bookingModal').classList.remove('active');
        }

        // QR Code Generation
        function generateQRCode(text, elementId) {
            const qrContainer = document.getElementById(elementId);
            if (!qrContainer) {
                return;
            }
            
            qrContainer.innerHTML = '';
            const encodedText = encodeURIComponent(text);
            const qrCodeUrl = `https://quickchart.io/qr?text=${encodedText}&size=250&margin=2&dark=0a2540&light=ffffff`;
            
            const img = document.createElement('img');
            img.src = qrCodeUrl;
            img.alt = 'QR Code';
            img.style.width = '220px';
            img.style.height = 'auto';
            img.style.border = '1px solid #ffb347';
            img.style.padding = '10px';
            img.style.borderRadius = '10px';
            img.style.backgroundColor = 'white';
            
            img.onload = () => {
                console.log('QR Code generated successfully');
            };
            
            img.onerror = () => {
                qrContainer.innerHTML = `<div style="text-align:center; padding:15px; background:#f8f9fa; border-radius:10px; font-family:monospace; font-size:10px; word-break:break-all; max-width:220px;">
                    <strong>📱 BOARDING PASS</strong><br>
                    <hr>
                    ${text.replace(/\n/g, '<br>').substring(0, 300)}<br>
                    <hr>
                    <small>Show this at boarding gate</small>
                </div>`;
            };
            
            qrContainer.appendChild(img);
        }

        // Function to download ticket as PNG image
        async function downloadTicketAsImage() {
            const ticketElement = document.querySelector('#ticketContent .ticket-card');
            if (!ticketElement) {
                showToast('❌ No ticket found to download!', true);
                return;
            }
            
            showToast('📸 Generating image, please wait...', false);
            
            try {
                // Clone the ticket element to avoid affecting the original
                const cloneTicket = ticketElement.cloneNode(true);
                cloneTicket.style.position = 'absolute';
                cloneTicket.style.top = '-9999px';
                cloneTicket.style.left = '-9999px';
                cloneTicket.style.width = '550px';
                document.body.appendChild(cloneTicket);
                
                // Wait for images to load
                const images = cloneTicket.querySelectorAll('img');
                await Promise.all(Array.from(images).map(img => {
                    if (img.complete) return Promise.resolve();
                    return new Promise(resolve => {
                        img.onload = resolve;
                        img.onerror = resolve;
                    });
                }));
                
                // Convert to canvas
                const canvas = await html2canvas(cloneTicket, {
                    scale: 2,
                    backgroundColor: '#ffffff',
                    logging: false,
                    useCORS: true
                });
                
                // Remove clone
                document.body.removeChild(cloneTicket);
                
                // Download as PNG
                const link = document.createElement('a');
                const timestamp = new Date().getTime();
                link.download = `SkyWings_Ticket_${timestamp}.png`;
                link.href = canvas.toDataURL('image/png');
                link.click();
                
                showToast('✅ Ticket downloaded as PNG image!', false);
            } catch (error) {
                console.error('Error generating image:', error);
                showToast('❌ Failed to generate image. Please try again.', true);
            }
        }

        function viewTicket(booking) {
            const statusClass = booking.booking_status === 'Cancelled' ? 'cancelled' : '';
            const sourceCode = booking.source_city ? booking.source_city.substring(0, 3).toUpperCase() : booking.source_city;
            const destCode = booking.destination_city ? booking.destination_city.substring(0, 3).toUpperCase() : booking.destination_city;
            
            const qrText = `SKYWINGS AIRLINE BOARDING PASS
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
Booking Reference: ${booking.booking_ref}
Booking ID: #${booking.booking_id}
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
Passenger Name: ${booking.full_name}
Age: ${booking.age} years
Email: ${booking.email}
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
Flight Number: ${booking.flight_number}
From: ${booking.source_city} (${sourceCode})
To: ${booking.destination_city} (${destCode})
Date: ${booking.journey_date}
Class: ${booking.flight_class || 'Economy'}
Price: ${booking.price || 'Confirmed'}
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
Status: ${booking.booking_status}
Airline: SkyWings Airline
Thank you for flying with SkyWings!`;
            
            const uniqueId = 'qr_' + booking.booking_id + '_' + Date.now();
            
            const html = `
                <div class="ticket-card" id="ticketToDownload">
                    <div class="ticket-pattern"></div>
                    <div class="ticket-header">
                        <div>
                            <div class="airline-name">✈️ SKYWINGS AIRLINE</div>
                            <div class="airline-tagline">Fly Beyond Expectations</div>
                        </div>
                        <div class="ticket-status ${statusClass}">${booking.booking_status || 'Confirmed'}</div>
                    </div>
                    <div class="ticket-body">
                        <div class="flight-route">
                            <div class="flight-city">
                                <div class="city-code">${sourceCode}</div>
                                <div class="city-name">${booking.source_city || 'Source'}</div>
                            </div>
                            <div class="flight-icon">✈️</div>
                            <div class="flight-city">
                                <div class="city-code">${destCode}</div>
                                <div class="city-name">${booking.destination_city || 'Destination'}</div>
                            </div>
                        </div>
                        
                        <div class="flight-info-grid">
                            <div class="info-item">
                                <div class="info-label">Booking Reference</div>
                                <div class="info-value">${booking.booking_ref || 'N/A'}</div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Booking ID</div>
                                <div class="info-value">#${booking.booking_id}</div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Flight Number</div>
                                <div class="info-value">${booking.flight_number || 'N/A'}</div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Passenger Name</div>
                                <div class="info-value">${booking.full_name || 'N/A'}</div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Age</div>
                                <div class="info-value">${booking.age || 'N/A'} years</div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Email</div>
                                <div class="info-value">${booking.email || 'N/A'}</div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Travel Date</div>
                                <div class="info-value">${booking.journey_date || 'N/A'}</div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Flight Class</div>
                                <div class="info-value">${booking.flight_class || 'Economy'}</div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Ticket Price</div>
                                <div class="info-value">${booking.price || 'N/A'}</div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Destination</div>
                                <div class="info-value">${booking.destination_city || 'N/A'}</div>
                            </div>
                        </div>
                        
                        <div class="price-class">
                            <span class="flight-class-badge">${booking.flight_class || 'Economy'} Class</span>
                            <span class="ticket-price">${booking.price || 'Confirmed'}</span>
                        </div>
                        
                        <div class="qr-container" id="${uniqueId}">
                            <div style="text-align:center;">🔲 Generating QR Code...</div>
                        </div>
                        
                        <div class="booking-ref">
                            <strong>🔍 Scan this QR Code at ${booking.destination_city} Boarding Gate</strong><br>
                            <strong>Booking Reference:</strong> ${booking.booking_ref}<br>
                            <strong>Passenger:</strong> ${booking.full_name}<br>
                            <strong>Flight:</strong> ${booking.flight_number} | <strong>To:</strong> ${booking.destination_city}<br>
                            <strong>Date:</strong> ${booking.journey_date}<br>
                            <strong>Issued:</strong> ${new Date().toLocaleString()}
                        </div>
                    </div>
                </div>
            `;
            
            const ticketContent = document.getElementById('ticketContent');
            if (ticketContent) {
                ticketContent.innerHTML = html;
            }
            
            const ticketModal = document.getElementById('ticketModal');
            if (ticketModal) ticketModal.classList.add('active');
            
            setTimeout(() => {
                generateQRCode(qrText, uniqueId);
            }, 200);
        }

        function closeTicketModal() {
            document.getElementById('ticketModal').classList.remove('active');
        }

        function openCancelModal(id) {
            document.getElementById('cancel_booking_id').value = id;
            document.getElementById('cancelFlightInfo').innerHTML = `Booking ID: #${id}<br>Are you sure you want to cancel this booking?`;
            document.getElementById('cancelModal').classList.add('active');
        }

        function closeCancelModal() { 
            document.getElementById('cancelModal').classList.remove('active'); 
        }

        // Handle cancel form submission
        const cancelForm = document.getElementById('cancelForm');
        if (cancelForm) {
            cancelForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.textContent;
                submitBtn.textContent = 'Processing...';
                submitBtn.disabled = true;
                
                try {
                    const response = await fetch(window.location.href, {
                        method: 'POST',
                        body: formData
                    });
                    const html = await response.text();
                    if (html.includes('cancelled successfully')) {
                        showToast('✅ Booking cancelled successfully!', false);
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showToast('❌ Cancellation failed.', true);
                    }
                    closeCancelModal();
                } catch (error) {
                    showToast('❌ Network error. Please try again.', true);
                } finally {
                    submitBtn.textContent = originalText;
                    submitBtn.disabled = false;
                }
            });
        }

        // Event Listeners
        document.querySelectorAll('.menu-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.menu-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                currentNavFilter = btn.getAttribute('data-nav');
                renderFlights();
            });
        });

        document.querySelectorAll('.filter-chip').forEach(chip => {
            chip.addEventListener('click', () => {
                document.querySelectorAll('.filter-chip').forEach(c => c.classList.remove('active-filter'));
                chip.classList.add('active-filter');
                currentFilterClass = chip.getAttribute('data-filter');
                renderFlights();
            });
        });

        // Download ticket as IMAGE (PNG)
        const downloadBtn = document.getElementById('downloadTicketBtn');
        if (downloadBtn) {
            downloadBtn.addEventListener('click', downloadTicketAsImage);
        }

        // Close modals when clicking outside
        document.getElementById('bookingModal')?.addEventListener('click', (e) => {
            if (e.target === document.getElementById('bookingModal')) closeBookingModal();
        });
        document.getElementById('cancelModal')?.addEventListener('click', (e) => {
            if (e.target === document.getElementById('cancelModal')) closeCancelModal();
        });
        document.getElementById('ticketModal')?.addEventListener('click', (e) => {
            if (e.target === document.getElementById('ticketModal')) closeTicketModal();
        });

        // PHP response messages
        <?php if ($bookingResponse): ?>
            <?php if ($bookingResponse['success']): ?>
                showToast("🎉 <?php echo addslashes($bookingResponse['message']); ?>", false);
                setTimeout(() => location.reload(), 2000);
            <?php else: ?>
                showToast("❌ <?php echo addslashes($bookingResponse['message']); ?>", true);
            <?php endif; ?>
        <?php endif; ?>

        // Initial render
        renderFlights();
        
        // Make functions globally available
        window.viewTicket = viewTicket;
        window.openCancelModal = openCancelModal;
        window.openBookingModal = openBookingModal;
        window.closeBookingModal = closeBookingModal;
        window.closeTicketModal = closeTicketModal;
        window.closeCancelModal = closeCancelModal;
        window.submitBooking = submitBooking;
        window.downloadTicketAsImage = downloadTicketAsImage;
    </script>
</body>
</html>