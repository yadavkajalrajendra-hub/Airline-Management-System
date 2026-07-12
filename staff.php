<?php
// database.php - Database connection and setup
// ============================================

class Database {
    private $host = "localhost";
    private $db_name = "skywing_db";
    private $username = "root";
    private $password = "";
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->exec("set names utf8");
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }
        return $this->conn;
    }

    // Create tables if they don't exist
    public function setupTables() {
        $conn = $this->getConnection();
        
        // Create flights table
        $sql_flights = "CREATE TABLE IF NOT EXISTS flights (
            id INT AUTO_INCREMENT PRIMARY KEY,
            flight_num VARCHAR(10) NOT NULL UNIQUE,
            route VARCHAR(100) NOT NULL,
            depart_time VARCHAR(10) NOT NULL,
            status ENUM('On Time', 'Delayed', 'Boarding') DEFAULT 'On Time',
            gate VARCHAR(10) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        
        // Create staff table
        $sql_staff = "CREATE TABLE IF NOT EXISTS staff (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            role VARCHAR(50) NOT NULL,
            department VARCHAR(50) NOT NULL,
            contact VARCHAR(100) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        
        try {
            $conn->exec($sql_flights);
            $conn->exec($sql_staff);
            
            // Insert sample data if tables are empty
            $check_flights = $conn->query("SELECT COUNT(*) FROM flights")->fetchColumn();
            if ($check_flights == 0) {
                $sample_flights = [
                    "INSERT INTO flights (flight_num, route, depart_time, status, gate) VALUES ('SW101', 'JFK - LHR', '08:30', 'On Time', 'B4')",
                    "INSERT INTO flights (flight_num, route, depart_time, status, gate) VALUES ('SW205', 'DXB - CDG', '11:45', 'Boarding', 'C12')",
                    "INSERT INTO flights (flight_num, route, depart_time, status, gate) VALUES ('SW309', 'SIN - SYD', '14:20', 'Delayed', 'E9')",
                    "INSERT INTO flights (flight_num, route, depart_time, status, gate) VALUES ('SW412', 'LAX - NRT', '21:10', 'On Time', 'A7')"
                ];
                foreach ($sample_flights as $sql) {
                    $conn->exec($sql);
                }
            }
            
            $check_staff = $conn->query("SELECT COUNT(*) FROM staff")->fetchColumn();
            if ($check_staff == 0) {
                $sample_staff = [
                    "INSERT INTO staff (name, role, department, contact) VALUES ('Captain Michael Torres', 'Senior Captain', 'Flight Crew', 'm.torres@skywing.aero')",
                    "INSERT INTO staff (name, role, department, contact) VALUES ('First Officer Sarah Chen', 'First Officer', 'Flight Crew', 's.chen@skywing.aero')",
                    "INSERT INTO staff (name, role, department, contact) VALUES ('Emma Rodriguez', 'Lead Attendant', 'Cabin Crew', 'e.rodriguez@skywing.aero')",
                    "INSERT INTO staff (name, role, department, contact) VALUES ('James Kim', 'Flight Attendant', 'Cabin Crew', 'j.kim@skywing.aero')",
                    "INSERT INTO staff (name, role, department, contact) VALUES ('Laura Dupont', 'Ground Ops Lead', 'Ground Services', 'l.dupont@skywing.aero')",
                    "INSERT INTO staff (name, role, department, contact) VALUES ('David Okafor', 'Ramp Agent', 'Ground Services', 'd.okafor@skywing.aero')"
                ];
                foreach ($sample_staff as $sql) {
                    $conn->exec($sql);
                }
            }
            
            return true;
        } catch(PDOException $e) {
            echo "Setup error: " . $e->getMessage();
            return false;
        }
    }
}

// Initialize database and create tables
$database = new Database();
$database->setupTables();
$conn = $database->getConnection();

// API endpoint handlers for AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? '';
    
    switch($action) {
        case 'add_flight':
            $flight_num = $_POST['flight_num'] ?? '';
            $route = $_POST['route'] ?? '';
            $depart_time = $_POST['depart_time'] ?? '';
            $status = $_POST['status'] ?? 'On Time';
            $gate = $_POST['gate'] ?? '';
            
            $sql = "INSERT INTO flights (flight_num, route, depart_time, status, gate) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            if ($stmt->execute([$flight_num, $route, $depart_time, $status, $gate])) {
                echo json_encode(['success' => true, 'id' => $conn->lastInsertId()]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Failed to add flight']);
            }
            break;
            
        case 'update_flight':
            $id = $_POST['id'] ?? 0;
            $flight_num = $_POST['flight_num'] ?? '';
            $route = $_POST['route'] ?? '';
            $depart_time = $_POST['depart_time'] ?? '';
            $status = $_POST['status'] ?? 'On Time';
            $gate = $_POST['gate'] ?? '';
            
            $sql = "UPDATE flights SET flight_num=?, route=?, depart_time=?, status=?, gate=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            if ($stmt->execute([$flight_num, $route, $depart_time, $status, $gate, $id])) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false]);
            }
            break;
            
        case 'delete_flight':
            $id = $_POST['id'] ?? 0;
            $sql = "DELETE FROM flights WHERE id=?";
            $stmt = $conn->prepare($sql);
            if ($stmt->execute([$id])) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false]);
            }
            break;
            
        case 'add_staff':
            $name = $_POST['name'] ?? '';
            $role = $_POST['role'] ?? '';
            $department = $_POST['department'] ?? '';
            $contact = $_POST['contact'] ?? '';
            
            $sql = "INSERT INTO staff (name, role, department, contact) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            if ($stmt->execute([$name, $role, $department, $contact])) {
                echo json_encode(['success' => true, 'id' => $conn->lastInsertId(), 'staff' => ['id' => $conn->lastInsertId(), 'name' => $name, 'role' => $role, 'department' => $department, 'contact' => $contact]]);
            } else {
                echo json_encode(['success' => false]);
            }
            break;
            
        case 'delete_staff':
            $id = $_POST['id'] ?? 0;
            $sql = "DELETE FROM staff WHERE id=?";
            $stmt = $conn->prepare($sql);
            if ($stmt->execute([$id])) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false]);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
    exit;
}

// GET requests - fetch data
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    $action = $_GET['action'] ?? '';
    
    switch($action) {
        case 'get_flights':
            $sql = "SELECT * FROM flights ORDER BY depart_time";
            $stmt = $conn->prepare($sql);
            $stmt->execute();
            $flights = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($flights);
            break;
            
        case 'get_staff':
            $sql = "SELECT * FROM staff ORDER BY name";
            $stmt = $conn->prepare($sql);
            $stmt->execute();
            $staff = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($staff);
            break;
            
        case 'get_stats':
            $flight_count = $conn->query("SELECT COUNT(*) FROM flights")->fetchColumn();
            $staff_count = $conn->query("SELECT COUNT(*) FROM staff")->fetchColumn();
            echo json_encode(['flights' => $flight_count, 'staff' => $staff_count]);
            break;
            
        default:
            echo json_encode(['error' => 'Invalid action']);
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>SkyWing Airlines | Staff Operations Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #f0f2f8;
            color: #1a2634;
            line-height: 1.5;
        }

        .app-container {
            display: flex;
            min-height: 100vh;
        }

        /* SIDEBAR */
        .sidebar {
            width: 280px;
            background: #0f172a;
            color: #e2e8f0;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 2px 0 12px rgba(0,0,0,0.08);
            z-index: 100;
        }

        .sidebar-header {
            padding: 28px 24px;
            border-bottom: 1px solid #1e293b;
            margin-bottom: 24px;
        }

        .sidebar-header .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 1.4rem;
            font-weight: 700;
            color: white;
        }

        .sidebar-header .logo i {
            color: #f59e0b;
            font-size: 1.8rem;
        }

        .staff-info {
            margin-top: 20px;
            padding: 16px;
            background: #1e293b;
            border-radius: 16px;
        }

        .staff-name {
            font-weight: 600;
            font-size: 0.95rem;
        }

        .staff-role {
            font-size: 0.75rem;
            color: #f59e0b;
            margin-top: 4px;
        }

        .nav-menu {
            flex: 1;
            padding: 0 16px;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 16px;
            margin: 4px 0;
            border-radius: 12px;
            color: #cbd5e1;
            font-weight: 500;
            transition: all 0.2s;
            cursor: pointer;
        }

        .nav-item i {
            width: 24px;
            font-size: 1.2rem;
        }

        .nav-item.active {
            background: #f59e0b;
            color: #0f172a;
        }

        .nav-item:hover:not(.active) {
            background: #1e293b;
            color: white;
        }

        .nav-item.external-link {
            border-top: 1px solid #1e293b;
            margin-top: 16px;
        }
        .nav-item.external-link i {
            color: #f59e0b;
        }

        /* MAIN CONTENT */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 28px 36px;
            background: #f8fafc;
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
            flex-wrap: wrap;
            gap: 16px;
        }

        .page-title h1 {
            font-size: 1.8rem;
            font-weight: 700;
            color: #0f172a;
        }

        .page-title p {
            color: #475569;
            font-size: 0.9rem;
            margin-top: 4px;
        }

        .date-badge {
            background: white;
            padding: 10px 20px;
            border-radius: 40px;
            font-weight: 500;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid #e2e8f0;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 24px;
            margin-bottom: 32px;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 20px 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid #e2e8f0;
        }

        .stat-card h3 {
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
            margin-bottom: 12px;
        }

        .stat-number {
            font-size: 2.2rem;
            font-weight: 800;
            color: #0f172a;
        }

        .data-card {
            background: white;
            border-radius: 24px;
            border: 1px solid #e2e8f0;
            overflow: hidden;
            margin-bottom: 32px;
        }

        .card-header {
            padding: 20px 24px;
            border-bottom: 1px solid #eef2f6;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .card-header h2 {
            font-size: 1.3rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-primary {
            background: #f59e0b;
            border: none;
            padding: 10px 20px;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
            transition: 0.2s;
            color: #0f172a;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary:hover {
            background: #d97706;
            transform: translateY(-1px);
        }

        .btn-secondary {
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            padding: 8px 16px;
            border-radius: 40px;
            font-weight: 500;
            cursor: pointer;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            text-align: left;
            padding: 16px 20px;
            background: #f8fafc;
            font-weight: 600;
            color: #334155;
            border-bottom: 1px solid #e2e8f0;
        }

        td {
            padding: 14px 20px;
            border-bottom: 1px solid #f0f2f5;
            color: #1e293b;
        }

        .status {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status.on-time { background: #dcfce7; color: #166534; }
        .status.delayed { background: #fee2e2; color: #991b1b; }
        .status.boarding { background: #fed7aa; color: #92400e; }

        .action-icon {
            color: #94a3b8;
            cursor: pointer;
            margin: 0 6px;
            transition: 0.2s;
        }
        .action-icon:hover { color: #f59e0b; }

        .staff-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            padding: 8px;
        }
        .staff-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            border: 1px solid #e2e8f0;
            transition: 0.2s;
        }
        .staff-card:hover {
            box-shadow: 0 8px 20px rgba(0,0,0,0.05);
        }
        .staff-avatar {
            width: 48px;
            height: 48px;
            background: #fef3c7;
            border-radius: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 14px;
        }
        .staff-name-large {
            font-weight: 700;
            font-size: 1.1rem;
        }
        .staff-role-badge {
            color: #f59e0b;
            font-size: 0.75rem;
            font-weight: 600;
            margin: 6px 0;
        }

        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(4px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            visibility: hidden;
            opacity: 0;
            transition: 0.2s;
        }
        .modal-overlay.active {
            visibility: visible;
            opacity: 1;
        }
        .modal-container {
            background: white;
            width: 90%;
            max-width: 500px;
            border-radius: 32px;
            padding: 28px;
            box-shadow: 0 25px 40px rgba(0,0,0,0.2);
        }
        .modal-container h3 {
            margin-bottom: 20px;
            font-size: 1.5rem;
        }
        .modal-container input, .modal-container select {
            width: 100%;
            padding: 12px 16px;
            margin: 10px 0;
            border: 1px solid #cbd5e1;
            border-radius: 16px;
            font-family: inherit;
        }
        .modal-buttons {
            display: flex;
            gap: 12px;
            margin-top: 24px;
        }
        
        .loading {
            text-align: center;
            padding: 40px;
            color: #64748b;
        }
        
        .toast {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: #0f172a;
            color: white;
            padding: 12px 24px;
            border-radius: 40px;
            font-size: 0.85rem;
            z-index: 1000;
            opacity: 0;
            transition: opacity 0.3s;
            pointer-events: none;
        }
        .toast.show {
            opacity: 1;
        }

        /* Right menu bar */
        .right-actions-bar {
            position: fixed;
            right: 24px;
            top: 50%;
            transform: translateY(-50%);
            background: white;
            border-radius: 48px;
            box-shadow: 0 12px 28px rgba(0,0,0,0.12);
            display: flex;
            flex-direction: column;
            gap: 20px;
            padding: 20px 12px;
            z-index: 150;
            border: 1px solid #eef2f6;
        }
        .action-btn-vertical {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            background: transparent;
            border: none;
            cursor: pointer;
            padding: 10px 8px;
            border-radius: 32px;
            transition: 0.2s;
            color: #334155;
            font-weight: 500;
            font-size: 0.7rem;
        }
        .action-btn-vertical i {
            font-size: 1.6rem;
            margin-bottom: 4px;
        }
        .action-btn-vertical:hover {
            background: #fef3c7;
            color: #f59e0b;
            transform: scale(1.05);
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: 0.3s;
                z-index: 200;
            }
            .sidebar.mobile-open {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
            .menu-toggle {
                display: block;
                position: fixed;
                top: 20px;
                left: 20px;
                z-index: 250;
                background: #0f172a;
                color: white;
                border: none;
                padding: 10px 14px;
                border-radius: 40px;
            }
            .right-actions-bar {
                right: 12px;
                padding: 12px 8px;
                gap: 12px;
            }
        }
        .menu-toggle {
            display: none;
        }
        .footer-note {
            text-align: center;
            font-size: 0.75rem;
            color: #64748b;
            margin-top: 32px;
            padding: 20px;
            border-top: 1px solid #e2e8f0;
        }
    </style>
</head>
<body>
<div class="app-container">
    <button class="menu-toggle" id="mobileMenuToggle"><i class="fas fa-bars"></i> Menu</button>
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <i class="fas fa-wings"></i>
                <span>SkyWing Staff</span>
            </div>
            <div class="staff-info">
                <div class="staff-name"><i class="fas fa-id-card"></i> Emily Clarke</div>
                <div class="staff-role">Operations Manager · Shift Lead</div>
            </div>
        </div>
        <div class="nav-menu">
            <div class="nav-item active" data-tab="dashboard">
                <i class="fas fa-tachometer-alt"></i> <span>Dashboard</span>
            </div>
            <div class="nav-item" data-tab="flights">
                <i class="fas fa-plane-departure"></i> <span>Flight Ops</span>
            </div>
            <div class="nav-item" data-tab="crew">
                <i class="fas fa-users"></i> <span>Crew Management</span>
            </div>
            <div class="nav-item" data-tab="reports">
                <i class="fas fa-chart-line"></i> <span>Reports</span>
            </div>
          <div class="nav-item external-link" onclick="window.location.href='logout.php'">
                <i class="fas fa-sign-out-alt"></i> <span>Logout</span>
            </div>
        </div>
    </aside>

    <main class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <h1 id="mainHeading">Staff Dashboard</h1>
                <p id="subHeading">Real-time operations overview</p>
            </div>
            <div class="date-badge">
                <i class="far fa-calendar-alt"></i> <span id="currentDate"></span>
            </div>
        </div>

        <div id="dashboardPanel">
            <div class="stats-grid">
                <div class="stat-card"><h3><i class="fas fa-fighter-jet"></i> ACTIVE FLIGHTS</h3><div class="stat-number" id="statFlights">0</div><div class="stat-trend">Today's schedule</div></div>
                <div class="stat-card"><h3><i class="fas fa-user-check"></i> ON DUTY CREW</h3><div class="stat-number" id="statCrew">0</div><div class="stat-trend">+2 from yesterday</div></div>
                <div class="stat-card"><h3><i class="fas fa-clock"></i> ON-TIME PERF.</h3><div class="stat-number">94<span style="font-size:1rem;">%</span></div><div class="stat-trend">↑ 3% vs last week</div></div>
                <div class="stat-card"><h3><i class="fas fa-chair"></i> LOAD FACTOR</h3><div class="stat-number">87<span style="font-size:1rem;">%</span></div><div class="stat-trend">High season trend</div></div>
            </div>
            <div class="data-card">
                <div class="card-header">
                    <h2><i class="fas fa-chart-simple"></i> Recent Operational Highlights</h2>
                </div>
                <div style="padding: 10px 24px 24px;">
                    <ul style="list-style: none;" id="highlightsList">
                        <li style="padding: 12px 0; border-bottom: 1px solid #f0f2f5;"><i class="fas fa-spinner fa-spin"></i> Loading...</li>
                    </ul>
                </div>
            </div>
        </div>

        <div id="flightsPanel" style="display: none;">
            <div class="data-card">
                <div class="card-header">
                    <h2><i class="fas fa-list"></i> Flight Schedule & Management</h2>
                    <button class="btn-primary" id="addFlightBtn"><i class="fas fa-plus"></i> New Flight</button>
                </div>
                <div style="overflow-x: auto;">
                    <table id="flightTable">
                        <thead>
                            <tr><th>Flight #</th><th>Route</th><th>Departure</th><th>Status</th><th>Gate</th><th>Actions</th></tr>
                        </thead>
                        <tbody id="flightTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="crewPanel" style="display: none;">
            <div class="data-card">
                <div class="card-header">
                    <h2><i class="fas fa-id-badge"></i> Flight Crew & Staff</h2>
                    <button class="btn-primary" id="addStaffBtn"><i class="fas fa-user-plus"></i> Assign Staff</button>
                </div>
                <div id="staffListContainer" class="staff-grid" style="padding: 20px;"></div>
            </div>
        </div>

        <div id="reportsPanel" style="display: none;">
            <div class="stats-grid">
                <div class="stat-card"><h3>✈️ Total Flights</h3><div class="stat-number" id="reportFlights">0</div><div class="stat-trend">Active in system</div></div>
                <div class="stat-card"><h3>👥 Total Staff</h3><div class="stat-number" id="reportStaff">0</div><div class="stat-trend">All departments</div></div>
                <div class="stat-card"><h3>⭐ Satisfaction</h3><div class="stat-number">4.8</div><div class="stat-trend">Top rated routes: NYC-LON</div></div>
            </div>
            <div class="data-card">
                <div class="card-header"><h2><i class="fas fa-chart-bar"></i> Weekly Performance</h2></div>
                <div style="padding: 20px;">
                    <p style="margin-bottom: 16px;">✈️ On-time performance trend: <strong>Monday 92% | Tuesday 94% | Wednesday 96%</strong></p>
                    <div style="height: 8px; background: #e2e8f0; border-radius: 4px;"><div style="width: 94%; height: 8px; background: #f59e0b; border-radius: 4px;"></div></div>
                    <p style="margin-top: 20px; color:#475569;"><i class="fas fa-file-alt"></i> Full report exported daily at 23:59 UTC.</p>
                </div>
            </div>
        </div>

        <div class="footer-note">
            <i class="fas fa-shield-alt"></i> SkyWing Staff Portal v2.0 · Authorized personnel only
        </div>
    </main>

    <div class="right-actions-bar">
       <button class="action-btn-vertical" id="rightOrdersBtn" onclick="window.location.href='stafforder.php'">
       <i class="fas fa-clipboard-list"></i>
       <span>Orders</span>
     </button>
        <button class="action-btn-vertical" id="rightScannerBtn">
            <i class="fas fa-qrcode"></i>
            <span>Scanner</span>
        </button>
        <button class="action-btn-vertical" id="rightNotifyBtn">
            <i class="fas fa-bell"></i>
            <span>Notify</span>
        </button>
    </div>
</div>

<div id="genericModal" class="modal-overlay">
    <div class="modal-container">
        <h3 id="modalTitle">Add Flight</h3>
        <input type="text" id="modalFlightNum" placeholder="Flight Number e.g. SW888">
        <input type="text" id="modalRoute" placeholder="Route (e.g. JFK - LHR)">
        <input type="text" id="modalDepart" placeholder="Departure Time (HH:MM)">
        <select id="modalStatus"><option value="On Time">On Time</option><option value="Delayed">Delayed</option><option value="Boarding">Boarding</option></select>
        <input type="text" id="modalGate" placeholder="Gate (e.g. C12)">
        <input type="hidden" id="modalFlightId" value="">
        <div class="modal-buttons">
            <button class="btn-secondary" id="closeModalBtn">Cancel</button>
            <button class="btn-primary" id="saveModalBtn">Save</button>
        </div>
    </div>
</div>

<div id="toast" class="toast"></div>

<script>
    // Helper function to show toast notifications
    function showToast(message, isError = false) {
        const toast = document.getElementById('toast');
        toast.textContent = message;
        toast.style.backgroundColor = isError ? '#dc2626' : '#0f172a';
        toast.classList.add('show');
        setTimeout(() => {
            toast.classList.remove('show');
            toast.style.backgroundColor = '#0f172a';
        }, 3000);
    }

    // Fetch flights from database
    async function fetchFlights() {
        try {
            const response = await fetch('?action=get_flights');
            const flights = await response.json();
            return flights;
        } catch (error) {
            console.error('Error fetching flights:', error);
            return [];
        }
    }

    // Fetch staff from database
    async function fetchStaff() {
        try {
            const response = await fetch('?action=get_staff');
            const staff = await response.json();
            return staff;
        } catch (error) {
            console.error('Error fetching staff:', error);
            return [];
        }
    }

    // Fetch stats and update dashboard
    async function fetchAndUpdateStats() {
        try {
            const response = await fetch('?action=get_stats');
            const stats = await response.json();
            document.getElementById("statFlights").innerText = stats.flights || 0;
            document.getElementById("statCrew").innerText = stats.staff || 0;
            document.getElementById("reportFlights").innerText = stats.flights || 0;
            document.getElementById("reportStaff").innerText = stats.staff || 0;
        } catch (error) {
            console.error('Error fetching stats:', error);
        }
    }

    // Render Flight Table from database
    async function renderFlightTable() {
        const tbody = document.getElementById("flightTableBody");
        if (!tbody) return;
        tbody.innerHTML = '<tr><td colspan="6" class="loading"><i class="fas fa-spinner fa-spin"></i> Loading flights...</td></tr>';
        
        const flights = await fetchFlights();
        tbody.innerHTML = "";
        
        if (flights.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="loading">No flights found. Add a new flight!</td></tr>';
            return;
        }
        
        flights.forEach(flight => {
            const row = tbody.insertRow();
            row.insertCell(0).innerText = flight.flight_num;
            row.insertCell(1).innerText = flight.route;
            row.insertCell(2).innerText = flight.depart_time;
            let statusClass = flight.status === "On Time" ? "on-time" : (flight.status === "Delayed" ? "delayed" : "boarding");
            row.insertCell(3).innerHTML = `<span class="status ${statusClass}">${flight.status}</span>`;
            row.insertCell(4).innerText = flight.gate;
            row.insertCell(5).innerHTML = `<i class="fas fa-edit action-icon edit-flight" data-id="${flight.id}"></i> <i class="fas fa-trash-alt action-icon delete-flight" data-id="${flight.id}"></i>`;
        });
        
        // Add delete handlers
        document.querySelectorAll('.delete-flight').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                if (confirm('Are you sure you want to delete this flight?')) {
                    const id = btn.dataset.id;
                    const formData = new FormData();
                    formData.append('action', 'delete_flight');
                    formData.append('id', id);
                    
                    try {
                        const response = await fetch('', { method: 'POST', body: formData });
                        const result = await response.json();
                        if (result.success) {
                            showToast('Flight deleted successfully');
                            renderFlightTable();
                            fetchAndUpdateStats();
                            updateHighlights();
                        } else {
                            showToast('Failed to delete flight', true);
                        }
                    } catch (error) {
                        showToast('Error deleting flight', true);
                    }
                }
            });
        });
        
        // Add edit handlers
        document.querySelectorAll('.edit-flight').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                const id = btn.dataset.id;
                const flights = await fetchFlights();
                const flight = flights.find(f => f.id == id);
                if (flight) {
                    openFlightModal(flight);
                }
            });
        });
    }

    // Render Staff Cards from database
    async function renderStaffCards() {
        const container = document.getElementById("staffListContainer");
        if (!container) return;
        container.innerHTML = '<div class="loading"><i class="fas fa-spinner fa-spin"></i> Loading staff...</div>';
        
        const staffList = await fetchStaff();
        container.innerHTML = "";
        
        if (staffList.length === 0) {
            container.innerHTML = '<div class="loading">No staff found. Add a new staff member!</div>';
            return;
        }
        
        staffList.forEach(staff => {
            const card = document.createElement("div");
            card.className = "staff-card";
            card.innerHTML = `
                <div class="staff-avatar"><i class="fas fa-user-tie" style="font-size: 1.8rem; color:#f59e0b;"></i></div>
                <div class="staff-name-large">${escapeHtml(staff.name)}</div>
                <div class="staff-role-badge"><i class="fas fa-briefcase"></i> ${escapeHtml(staff.role)}</div>
                <div style="font-size:0.8rem; color:#475569; margin: 8px 0;">${escapeHtml(staff.department)}</div>
                <div style="font-size:0.75rem; color:#3b82f6;"><i class="fas fa-envelope"></i> ${escapeHtml(staff.contact)}</div>
                <div style="margin-top: 12px;"><i class="fas fa-trash-alt action-icon remove-staff" data-id="${staff.id}" style="color:#ef4444;"></i></div>
            `;
            container.appendChild(card);
        });
        
        document.querySelectorAll('.remove-staff').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                if (confirm('Are you sure you want to remove this staff member?')) {
                    const id = btn.dataset.id;
                    const formData = new FormData();
                    formData.append('action', 'delete_staff');
                    formData.append('id', id);
                    
                    try {
                        const response = await fetch('', { method: 'POST', body: formData });
                        const result = await response.json();
                        if (result.success) {
                            showToast('Staff member removed successfully');
                            renderStaffCards();
                            fetchAndUpdateStats();
                        } else {
                            showToast('Failed to remove staff member', true);
                        }
                    } catch (error) {
                        showToast('Error removing staff member', true);
                    }
                }
            });
        });
    }

    // Update highlights on dashboard
    async function updateHighlights() {
        const highlightsList = document.getElementById('highlightsList');
        const flights = await fetchFlights();
        
        if (flights.length === 0) {
            highlightsList.innerHTML = '<li style="padding: 12px 0;"><i class="fas fa-info-circle"></i> No flights scheduled</li>';
            return;
        }
        
        const delayedFlights = flights.filter(f => f.status === 'Delayed');
        const onTimeFlights = flights.filter(f => f.status === 'On Time');
        
        let html = '';
        if (onTimeFlights.length > 0) {
            html += `<li style="padding: 12px 0; border-bottom: 1px solid #f0f2f5;"><i class="fas fa-check-circle" style="color:#10b981;"></i> Flight ${onTimeFlights[0].flight_num} (${onTimeFlights[0].route}) departed on time - Gate ${onTimeFlights[0].gate}</li>`;
        }
        if (delayedFlights.length > 0) {
            html += `<li style="padding: 12px 0; border-bottom: 1px solid #f0f2f5;"><i class="fas fa-clock" style="color:#f59e0b;"></i> ${delayedFlights[0].flight_num} (${delayedFlights[0].route}) delayed - Est. 20 min</li>`;
        }
        html += `<li style="padding: 12px 0;"><i class="fas fa-users" style="color:#3b82f6;"></i> Crew assignments active for all flights</li>`;
        
        highlightsList.innerHTML = html;
    }

    // Open modal for adding/editing flight
    let currentEditId = null;
    
    function openFlightModal(flight = null) {
        document.getElementById("modalTitle").innerText = flight ? "Edit Flight" : "Add New Flight";
        document.getElementById("modalFlightNum").value = flight ? flight.flight_num : "";
        document.getElementById("modalRoute").value = flight ? flight.route : "";
        document.getElementById("modalDepart").value = flight ? flight.depart_time : "";
        document.getElementById("modalStatus").value = flight ? flight.status : "On Time";
        document.getElementById("modalGate").value = flight ? flight.gate : "";
        document.getElementById("modalFlightId").value = flight ? flight.id : "";
        currentEditId = flight ? flight.id : null;
        document.getElementById("genericModal").classList.add("active");
    }

    // Save flight (add or update)
    async function saveFlight() {
        const flightNum = document.getElementById("modalFlightNum").value.trim();
        const route = document.getElementById("modalRoute").value.trim();
        const departTime = document.getElementById("modalDepart").value.trim();
        const status = document.getElementById("modalStatus").value;
        const gate = document.getElementById("modalGate").value.trim();
        const flightId = document.getElementById("modalFlightId").value;
        
        if (!flightNum || !route || !departTime || !gate) {
            showToast("Please fill in all fields", true);
            return;
        }
        
        const formData = new FormData();
        formData.append('action', flightId ? 'update_flight' : 'add_flight');
        formData.append('flight_num', flightNum);
        formData.append('route', route);
        formData.append('depart_time', departTime);
        formData.append('status', status);
        formData.append('gate', gate);
        if (flightId) formData.append('id', flightId);
        
        try {
            const response = await fetch('', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.success) {
                showToast(flightId ? 'Flight updated successfully' : 'Flight added successfully');
                document.getElementById("genericModal").classList.remove("active");
                renderFlightTable();
                fetchAndUpdateStats();
                updateHighlights();
            } else {
                showToast(result.error || 'Operation failed', true);
            }
        } catch (error) {
            showToast('Error saving flight', true);
        }
    }

    // Add new staff via prompt (simplified)
    async function addNewStaff() {
        let newName = prompt("Enter staff full name:");
        if (!newName) return;
        
        let newRole = prompt("Role (e.g. Flight Attendant):");
        if (!newRole) newRole = "Crew Member";
        
        let newDept = prompt("Department (Flight Crew / Cabin Crew / Ground Services):");
        if (!newDept) newDept = "Cabin Crew";
        
        let newContact = prompt("Email contact:", `${newName.toLowerCase().replace(/\s/g, '.')}@skywing.aero`);
        if (!newContact) newContact = `${newName.toLowerCase().replace(/\s/g, '.')}@skywing.aero`;
        
        const formData = new FormData();
        formData.append('action', 'add_staff');
        formData.append('name', newName);
        formData.append('role', newRole);
        formData.append('department', newDept);
        formData.append('contact', newContact);
        
        try {
            const response = await fetch('', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.success) {
                showToast('Staff added successfully');
                renderStaffCards();
                fetchAndUpdateStats();
            } else {
                showToast('Failed to add staff', true);
            }
        } catch (error) {
            showToast('Error adding staff', true);
        }
    }

    // Escape HTML to prevent XSS
    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/[&<>]/g, function(m) {
            if (m === '&') return '&amp;';
            if (m === '<') return '&lt;';
            if (m === '>') return '&gt;';
            return m;
        });
    }

    // Switch between internal panels
    function switchPanel(panelName) {
        const panels = {
            dashboard: document.getElementById("dashboardPanel"),
            flights: document.getElementById("flightsPanel"),
            crew: document.getElementById("crewPanel"),
            reports: document.getElementById("reportsPanel")
        };
        
        Object.keys(panels).forEach(key => {
            if (panels[key]) panels[key].style.display = "none";
        });
        
        if (panels[panelName]) panels[panelName].style.display = "block";
        
        const headings = {
            dashboard: { title: "Staff Dashboard", sub: "Real-time operations overview" },
            flights: { title: "Flight Operations", sub: "Manage schedules & realtime status" },
            crew: { title: "Crew Management", sub: "Staff directory & assignments" },
            reports: { title: "Analytics & Reports", sub: "Performance metrics" }
        };
        
        document.getElementById("mainHeading").innerText = headings[panelName].title;
        document.getElementById("subHeading").innerText = headings[panelName].sub;
        
        // Refresh data when switching to certain panels
        if (panelName === 'flights') renderFlightTable();
        if (panelName === 'crew') renderStaffCards();
        if (panelName === 'dashboard') {
            fetchAndUpdateStats();
            updateHighlights();
        }
        if (panelName === 'reports') fetchAndUpdateStats();
    }

    // Navigation function for external pages
    function navigateToPage(url) {
        if(url && url !== '#') {
            window.location.href = url;
        }
    }

    // Initialize the page
    async function init() {
        // Set Date
        const today = new Date();
        document.getElementById("currentDate").innerText = today.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
        
        // Load initial data
        await fetchAndUpdateStats();
        await updateHighlights();
        
        // Set up event listeners
        document.querySelectorAll(".nav-item").forEach(item => {
            item.addEventListener("click", () => {
                const url = item.getAttribute("data-url");
                if (url && item.classList.contains('external-link')) {
                    navigateToPage(url);
                    return;
                }
                
                document.querySelectorAll(".nav-item").forEach(nav => nav.classList.remove("active"));
                item.classList.add("active");
                const tab = item.getAttribute("data-tab");
                if (tab) switchPanel(tab);
                if (window.innerWidth <= 768) document.getElementById("sidebar").classList.remove("mobile-open");
            });
        });
        
        // Right menu buttons
        document.getElementById("rightOrdersBtn")?.addEventListener("click", () => navigateToPage("stafforder.php"));
        document.getElementById("rightScannerBtn")?.addEventListener("click", () => navigateToPage("scanner.php"));
        document.getElementById("rightNotifyBtn")?.addEventListener("click", () => {
            showToast("📢 SkyWing Alert: All crew, please check updated flight manifests");
        });
        
        // Modal handlers
        document.getElementById("addFlightBtn")?.addEventListener("click", () => openFlightModal());
        document.getElementById("addStaffBtn")?.addEventListener("click", addNewStaff);
        document.getElementById("closeModalBtn")?.addEventListener("click", () => {
            document.getElementById("genericModal").classList.remove("active");
        });
        document.getElementById("saveModalBtn")?.addEventListener("click", saveFlight);
        
        // Mobile menu toggle
        const toggleBtn = document.getElementById("mobileMenuToggle");
        const sidebarEl = document.getElementById("sidebar");
        if (toggleBtn) {
            toggleBtn.addEventListener("click", () => {
                sidebarEl.classList.toggle("mobile-open");
            });
        }
        
        // Close modal when clicking outside
        document.getElementById("genericModal")?.addEventListener("click", (e) => {
            if (e.target === document.getElementById("genericModal")) {
                document.getElementById("genericModal").classList.remove("active");
            }
        });
    }
    
    // Start the app
    init();
</script>
</body>
</html>