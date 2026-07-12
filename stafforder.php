<?php
// ==========================================
// PHP BACKEND: DATABASE CONNECTION & API
// ==========================================

$host = 'localhost';
$db   = 'skywing_db';
$user = 'root'; // Change if your MySQL user is different
$pass = '';     // Change if your MySQL password is not empty
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    
    // Auto-create skybistro_orders table if missing
    $pdo->exec("CREATE TABLE IF NOT EXISTS skybistro_orders (
        order_id INT AUTO_INCREMENT PRIMARY KEY,
        order_number VARCHAR(20) UNIQUE NOT NULL,
        passenger_name VARCHAR(100) NOT NULL,
        seat_number VARCHAR(10) NOT NULL,
        item_ordered VARCHAR(150) NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        order_status ENUM('pending', 'completed') DEFAULT 'pending',
        barcode_id VARCHAR(20) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        completed_at TIMESTAMP NULL
    )");

    // Auto-create orders table (For new Display Screen) if missing
    $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        customer_name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL,
        menu_item VARCHAR(100) NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        quantity INT NOT NULL,
        order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

} catch (\PDOException $e) {
    if (isset($_GET['action']) || isset($_POST['action'])) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Database connection failed. Details: ' . $e->getMessage()]);
        exit;
    }
}

// Handle GET API Requests
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    $action = $_GET['action'];

    // For SkyBistro Orders
    if ($action === 'get_orders') {
        try {
            $stmt = $pdo->query("SELECT * FROM skybistro_orders ORDER BY order_id DESC");
            echo json_encode($stmt->fetchAll());
        } catch (\PDOException $e) {
            echo json_encode(['error' => 'Table missing or query failed: ' . $e->getMessage()]);
        }
        exit;
    }

    // NEW: For Display Screen (orders table)
    if ($action === 'get_display_orders') {
        try {
            $stmt = $pdo->query("SELECT * FROM orders ORDER BY id DESC");
            echo json_encode($stmt->fetchAll());
        } catch (\PDOException $e) {
            echo json_encode(['error' => 'Query failed: ' . $e->getMessage()]);
        }
        exit;
    }
}

// Handle POST API Requests
if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];

    // SkyBistro Add Order
    if ($action === 'add_order') {
        try {
            $passenger = $_POST['passenger'];
            $seat = $_POST['seat'];
            $item = $_POST['item'];
            $price = (float)$_POST['price'];

            $stmt = $pdo->query("SELECT MAX(order_id) as max_id FROM skybistro_orders");
            $row = $stmt->fetch();
            $nextId = ($row['max_id'] ? $row['max_id'] : 1000) + 1;
            
            $orderNumber = 'SB-' . $nextId;
            $barcodeId = str_pad($nextId, 10, '0', STR_PAD_LEFT);

            $sql = "INSERT INTO skybistro_orders (order_number, passenger_name, seat_number, item_ordered, price, order_status, barcode_id) 
                    VALUES (?, ?, ?, ?, ?, 'pending', ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$orderNumber, $passenger, $seat, $item, $price, $barcodeId]);
            
            echo json_encode(['success' => true]);
        } catch (\PDOException $e) {
            echo json_encode(['error' => 'Failed to add order: ' . $e->getMessage()]);
        }
        exit;
    }

    // SkyBistro Complete Order
    if ($action === 'complete_order') {
        try {
            $order_number = $_POST['order_id'];
            $sql = "UPDATE skybistro_orders SET order_status = 'completed', completed_at = CURRENT_TIMESTAMP WHERE order_number = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$order_number]);
            
            echo json_encode(['success' => true]);
        } catch (\PDOException $e) {
            echo json_encode(['error' => 'Failed to complete order: ' . $e->getMessage()]);
        }
        exit;
    }

    // NEW: Display Screen Accept Order (Deletes from orders table)
    if ($action === 'accept_display_order') {
        try {
            $id = $_POST['id'];
            $sql = "DELETE FROM orders WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id]);
            
            echo json_encode(['success' => true]);
        } catch (\PDOException $e) {
            echo json_encode(['error' => 'Failed to accept order: ' . $e->getMessage()]);
        }
        exit;
    }

    if ($action === 'reset_data') {
        try {
            $pdo->query("TRUNCATE TABLE skybistro_orders");
            echo json_encode(['success' => true]);
        } catch (\PDOException $e) {
            echo json_encode(['error' => 'Failed to reset data: ' . $e->getMessage()]);
        }
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>SkyBistro · Order & Barcode Manager</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.5.0/dist/tabler-icons.min.css">
    <style>
        /* ----- design system variables (neutral + soft accents) ----- */
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: system-ui, -apple-system, 'Segoe UI', 'Inter', 'Helvetica Neue', sans-serif;
            background: #F5F7FB;
            --font-mono: 'SF Mono', 'JetBrains Mono', 'Fira Code', monospace;
            --color-background-primary: #FFFFFF;
            --color-background-secondary: #F8FAFE;
            --color-background-tertiary: #EEF2F8;
            --color-text-primary: #1A2C3E;
            --color-text-secondary: #4A5A6E;
            --color-border-secondary: #DCE3EC;
            --color-border-tertiary: #E6EDF4;
            --border-radius-md: 12px;
            --border-radius-lg: 20px;
        }

        .app { max-width: 1480px; margin: 0 auto; padding: 0.75rem 1rem 2rem 1rem; }

        /* tabs */
        .tabs { display: flex; gap: 6px; margin-bottom: 1.75rem; border-bottom: 1px solid var(--color-border-tertiary); padding-bottom: 0; background: transparent; overflow-x: auto; white-space: nowrap;}
        .tab { padding: 8px 20px; font-size: 14px; font-weight: 500; cursor: pointer; border: none; background: none; color: var(--color-text-secondary); border-bottom: 2px solid transparent; margin-bottom: -1px; transition: all 0.2s ease; display: inline-flex; align-items: center; gap: 8px; }
        .tab i { font-size: 18px; }
        .tab.active { color: #178BCA; border-bottom: 2px solid #178BCA; }
        .tab:hover:not(.active) { color: var(--color-text-primary); background-color: rgba(23, 139, 202, 0.04); border-radius: 8px 8px 0 0; }

        .view { display: none; }
        .view.active { display: block; }

        .section-title { font-size: 13px; font-weight: 600; color: var(--color-text-secondary); text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 14px; }

        /* add form */
        .add-form { background: var(--color-background-primary); border: 1px solid var(--color-border-tertiary); border-radius: var(--border-radius-lg); padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: 0 2px 6px rgba(0,0,0,0.02); }
        .form-row { display: grid; grid-template-columns: 1fr 0.7fr 1fr 0.8fr auto; gap: 14px; align-items: end; }
        .field label { display: block; font-size: 12px; font-weight: 500; color: var(--color-text-secondary); margin-bottom: 6px; }
        .field input, .field select { width: 100%; height: 40px; padding: 0 12px; border: 1px solid var(--color-border-secondary); border-radius: var(--border-radius-md); font-size: 14px; background: var(--color-background-secondary); color: var(--color-text-primary); transition: 0.15s; }
        .field input:focus, .field select:focus { outline: none; border-color: #178BCA; box-shadow: 0 0 0 2px rgba(23,139,202,0.2); }
        
        .btn { height: 40px; padding: 0 18px; border-radius: var(--border-radius-md); border: 1px solid var(--color-border-secondary); background: var(--color-background-secondary); color: var(--color-text-primary); font-size: 14px; font-weight: 500; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s; }
        .btn:hover { background: var(--color-background-tertiary); transform: translateY(-1px); }
        .btn-primary { background: #178BCA; color: #fff; border-color: #178BCA; }
        .btn-primary:hover { background: #0f6e9e; border-color: #0f6e9e; }
        .btn-success { background: #178BCA; color: #fff; border-color: #178BCA; font-size: 12px; padding: 0 12px; height: 32px; border-radius: 6px;}
        .btn-success:hover { background: #0f6e9e; border-color: #0f6e9e;}
        
        .btn-accept { background: #2A6E0A; color: white; font-weight: 600; border:none; height: 40px; padding: 0 20px; border-radius: 8px; cursor: pointer; transition: 0.2s; display: inline-flex; align-items: center; gap: 8px; }
        .btn-accept:hover { background: #1F4A06; }

        /* Mockup Styled Tables inside Yellow Border Request */
        .pending-board-container { border: 4px solid #E8B923; border-radius: var(--border-radius-lg); padding: 1.5rem; margin-top: 1.5rem; background: #FFFCF5; }
        .table-title { margin-bottom: 15px; font-size: 16px; color: #fff; background: #4770B3; text-transform: uppercase; font-weight: 700; letter-spacing: 0.05em; display: inline-block; padding: 4px 12px; border-radius: 4px; }
        .data-table { width: 100%; border-collapse: collapse; background: #FFFFFF; border-radius: 8px; overflow: hidden; border: 1px solid var(--color-border-secondary); margin-bottom: 2rem; box-shadow: 0 2px 4px rgba(0,0,0,0.02); }
        .data-table th { background: #EEF2F8; color: #1A2C3E; text-align: left; padding: 12px 16px; font-size: 13px; font-weight: 700; border-bottom: 1px solid var(--color-border-secondary); }
        .data-table td { padding: 12px 16px; font-size: 14px; color: #4A5A6E; border-bottom: 1px solid var(--color-border-tertiary); vertical-align: middle; }
        .data-table tr:last-child td { border-bottom: none; }
        .badge-completed-pill { background: #E2F0D8; color: #2A6E0A; padding: 6px 12px; border-radius: 20px; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; }

        /* orders grid */
        .orders-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 16px; }
        .order-card { background: var(--color-background-primary); border: 1px solid var(--color-border-tertiary); border-radius: var(--border-radius-lg); padding: 1rem 1rem 1.2rem; transition: all 0.2s; box-shadow: 0 2px 5px rgba(0,0,0,0.02); }
        .order-card.completed { border-left: 4px solid #2A6E0A; background: #F4F9EE; }
        .order-card.completed * { color: #1F4A06; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
        .order-id { font-size: 13px; font-weight: 600; font-family: var(--font-mono); background: #EEF2F8; padding: 2px 8px; border-radius: 30px; color: #1A2C3E; }
        .status-badge { font-size: 11px; padding: 4px 10px; border-radius: 40px; font-weight: 600; }
        .badge-pending { background: #FFF1E0; color: #B95A00; }
        .badge-completed { background: #E2F0D8; color: #2A6E0A; }
        .passenger-name { font-size: 16px; font-weight: 600; color: var(--color-text-primary); margin-bottom: 4px; }
        .item-name { font-size: 13px; color: var(--color-text-secondary); margin-bottom: 10px; }
        .meta-row { display: flex; justify-content: space-between; align-items: center; font-size: 12px; color: var(--color-text-secondary); margin-bottom: 12px; }
        .price { font-size: 15px; font-weight: 700; color: #1A2C3E; }
        .barcode-wrap { margin: 12px 0 10px; padding: 10px; background: #fff; border-radius: 14px; border: 1px solid #E9EDF2; text-align: center; box-shadow: inset 0 0 0 1px #ffffff40, 0 1px 2px rgba(0,0,0,0.02); }
        .barcode-svg { display: block; margin: 0 auto; max-width: 100%; height: auto; }
        .barcode-num { font-size: 10px; color: #3A4C62; margin-top: 6px; letter-spacing: 0.12em; font-family: var(--font-mono); font-weight: 500; }
        .complete-btn { width: 100%; justify-content: center; margin-top: 8px; }

        /* passenger history & stats */
        .passenger-section { margin-bottom: 2rem; background: var(--color-background-primary); border-radius: var(--border-radius-lg); padding: 1rem 1rem 0.8rem; border: 1px solid var(--color-border-tertiary); }
        .passenger-header { display: flex; align-items: center; gap: 14px; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid var(--color-border-tertiary); flex-wrap: wrap; }
        .avatar { width: 44px; height: 44px; border-radius: 40px; background: #178BCA10; display: flex; align-items: center; justify-content: center; font-size: 16px; font-weight: 600; color: #178BCA; flex-shrink: 0; border: 1px solid #178BCA20; }
        .passenger-meta { font-size: 12px; color: var(--color-text-secondary); }
        .list-header { display: grid; grid-template-columns: 100px 1fr 80px 110px 90px; gap: 10px; padding: 10px 12px; font-size: 11px; font-weight: 700; color: #5B6F88; text-transform: uppercase; background: #F1F5F9; border-radius: 14px; margin: 8px 0 6px; }
        .passenger-orders-list { display: flex; flex-direction: column; gap: 8px; }
        .passenger-order-row { display: grid; grid-template-columns: 100px 1fr 80px 110px 90px; gap: 10px; align-items: center; padding: 10px 12px; background: var(--color-background-secondary); border-radius: 14px; font-size: 13px; }
        .col-id { font-family: var(--font-mono); font-size: 11px; font-weight: 500; color: #2c3e4e; }
        .col-price { font-weight: 700; color: var(--color-text-primary); text-align: right; }
        .total-row { font-size: 13px; font-weight: 600; text-align: right; padding: 12px 12px 6px; border-top: 1px solid var(--color-border-tertiary); margin-top: 12px; color: #1E3A5F; }
        .stats-bar { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 1.8rem; }
        .stat-card { background: var(--color-background-primary); border-radius: 22px; padding: 14px 18px; border: 1px solid var(--color-border-tertiary); box-shadow: 0 1px 2px rgba(0,0,0,0.02); }
        .stat-label { font-size: 12px; font-weight: 500; color: var(--color-text-secondary); margin-bottom: 6px; }
        .stat-value { font-size: 26px; font-weight: 700; color: var(--color-text-primary); }
        .filter-row { display: flex; gap: 12px; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; }
        .filter-row select { height: 36px; padding: 0 28px 0 12px; font-size: 13px; border: 1px solid var(--color-border-secondary); border-radius: 30px; background: var(--color-background-primary); color: var(--color-text-primary); cursor: pointer; }
        .empty-state { text-align: center; padding: 3rem 1rem; color: var(--color-text-secondary); background: #FBFCFE; border-radius: 32px; }
        @media (max-width: 780px) { .form-row { grid-template-columns: 1fr; gap: 12px; } .list-header, .passenger-order-row { grid-template-columns: 1fr 1fr 0.7fr 1fr 0.9fr; gap: 6px; font-size: 11px; } .stat-value { font-size: 20px; } }
    </style>
</head>
<body>
<div class="app">
    <div style="margin-bottom: 15px;">
        <button class="btn" onclick="window.location.href='staff.php'" style="background: var(--color-background-primary); border-color: var(--color-border-secondary);">
            <i class="ti ti-arrow-left"></i> Back to Staff
        </button>
    </div>

    <div class="tabs">
        <button class="tab active" onclick="switchTab('orders')"><i class="ti ti-layout-grid"></i> Live Orders</button>
        <button class="tab" onclick="switchTab('add')"><i class="ti ti-plus"></i> New Order</button>
        <button class="tab" onclick="switchTab('display-screen')"><i class="ti ti-device-desktop"></i> Display Screen</button>
        <button class="tab" onclick="switchTab('passengers')"><i class="ti ti-users"></i> Passenger History</button>
            </div>

    <div id="view-orders" class="view active">
        <div class="stats-bar" id="stats-bar"></div>
        <div class="filter-row">
            <span class="filter-label" style="font-weight:500;">🔍 Show:</span>
            <select id="filter-status" onchange="renderOrders()">
                <option value="all">📋 All orders</option>
                <option value="pending">⏳ Pending</option>
                <option value="completed">✅ Completed</option>
            </select>
            <select id="filter-passenger" onchange="renderOrders()">
                <option value="">👥 All passengers</option>
            </select>
        </div>
        <div class="orders-grid" id="orders-grid"></div>
    </div>

    <div id="view-add" class="view">
        <div class="add-form">
            <p class="section-title"><i class="ti ti-receipt"></i> Create new order</p>
            <div class="form-row">
                <div class="field"><label>Passenger name</label><input type="text" id="inp-passenger" placeholder="e.g. Rahul Sharma" /></div>
                <div class="field"><label>Seat / Cabin</label><input type="text" id="inp-seat" placeholder="e.g. 14B" /></div>
                
                <div class="field">
                    <label>Item ordered</label>
                    <select id="inp-item">
                        <option value="" disabled selected>Select an item...</option>
                        <option value="🦐 Garlic Prawn Thermidor">🦐 Garlic Prawn Thermidor</option>
                        <option value="🍗 Tandoori Chicken Thigh">🍗 Tandoori Chicken Thigh</option>
                        <option value="🥩 Beef Bourguignon">🥩 Beef Bourguignon</option>
                        <option value="🍄 Truffle Risotto">🍄 Truffle Risotto</option>
                        <option value="🐟 Miso Glazed Salmon">🐟 Miso Glazed Salmon</option>
                        <option value="🌯 Mediterranean Falafel Bowl">🌯 Mediterranean Falafel Bowl</option>
                        <option value="🧀 Four Cheese Ravioli">🧀 Four Cheese Ravioli</option>
                        <option value="🍛 Goan Fish Curry">🍛 Goan Fish Curry</option>
                        <option value="🍔 Signature Sky Burger">🍔 Signature Sky Burger</option>
                        <option value="🥑 Quinoa Power Bowl">🥑 Quinoa Power Bowl</option>
                        <option value="🍕 Margherita Pizza">🍕 Margherita Pizza</option>
                        <option value="🥘 Paella Valenciana">🥘 Paella Valenciana</option>
                        <option value="🍣 Sushi Deluxe Platter">🍣 Sushi Deluxe Platter</option>
                        <option value="🐔 Chicken Parmesan">🐔 Chicken Parmesan</option>
                        <option value="🥣 Tom Yum Soup">🥣 Tom Yum Soup</option>
                        <option value="🍜 Pad Thai">🍜 Pad Thai</option>
                        <option value="🐑 Lamb Rogan Josh">🐑 Lamb Rogan Josh</option>
                        <option value="🥩 Filet Mignon">🥩 Filet Mignon</option>
                        <option value="🥗 Caesar Salad">🥗 Caesar Salad</option>
                        <option value="🐙 Grilled Octopus">🐙 Grilled Octopus</option>
                        <option value="🌮 Fish Tacos">🌮 Fish Tacos</option>
                        <option value="🥔 Loaded Nachos">🥔 Loaded Nachos</option>
                        <option value="🍲 French Onion Soup">🍲 French Onion Soup</option>
                        <option value="🥞 Buttermilk Pancakes">🥞 Buttermilk Pancakes</option>
                        <option value="🍝 Carbonara">🍝 Carbonara</option>
                        <option value="🥥 Thai Green Curry">🥥 Thai Green Curry</option>
                        <option value="🦞 Lobster Bisque">🦞 Lobster Bisque</option>
                        <option value="🍠 Sweet Potato Bowl">🍠 Sweet Potato Bowl</option>
                        <option value="🥩 Korean Bibimbap">🥩 Korean Bibimbap</option>
                        <option value="🧋 Mango Sticky Rice">🧋 Mango Sticky Rice</option>
                    </select>
                </div>
                
                <div class="field"><label>Price (₹)</label><input type="number" id="inp-price" placeholder="150" min="0" /></div>
                <div><button class="btn btn-primary" onclick="addOrderFromUI()"><i class="ti ti-circle-plus"></i> Add Order</button></div>
            </div>
        </div>
        
        <p class="section-title"><i class="ti ti-database"></i> Quick starter</p>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <button class="btn" onclick="addSampleData()"><i class="ti ti-pizza"></i> Load sample orders</button>
            <button class="btn" onclick="clearAllOrders()" style="border-color:#f0c0c0; color:#b91c1c;"><i class="ti ti-trash"></i> Reset all data</button>
        </div>
        <div style="margin-top: 18px; font-size:12px; color:#6B7A8C; background:#F0F4F9; padding: 10px 16px; border-radius: 50px;">
            ⚡ Tip: each order gets a unique barcode (Code 39 style). Mark orders complete to track passenger history & revenue.
        </div>

        <div class="pending-board-container">
            <h3 class="table-title">
                <i class="ti ti-clock-bolt" style="font-size: 18px; vertical-align: middle;"></i> ACTION REQUIRED: PENDING ORDERS
            </h3>
            
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Passenger Name</th>
                        <th>Seat</th>
                        <th>Item Ordered</th>
                        <th>Amount (₹)</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="quick-pending-tbody">
                    </tbody>
            </table>

            <h3 style="margin: 25px 0 10px; font-size: 14px; color: #1A2C3E; text-transform: uppercase; font-weight: 600;">
                Recently Completed Orders.
            </h3>
            
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Passenger Name</th>
                        <th>Seat</th>
                        <th>Item Ordered</th>
                        <th>Amount (₹)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="quick-completed-tbody">
                    </tbody>
            </table>
        </div>
    </div>

    <div id="view-passengers" class="view">
        <div id="passengers-view"></div>
    </div>

    <div id="view-display-screen" class="view">
        <div style="background: #fff; border-radius: 12px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border: 1px solid var(--color-border-tertiary);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 2px solid #EEF2F8; padding-bottom: 15px;">
                <h2 style="margin: 0; color: #1A2C3E; display: flex; align-items: center; gap: 10px;">
                    <i class="ti ti-device-tv" style="font-size: 28px; color: #178BCA;"></i> LIVE DISPLAY SCREEN
                </h2>
                <button class="btn btn-primary" onclick="fetchDisplayOrders()"><i class="ti ti-refresh"></i> Refresh</button>
            </div>
            
            <div id="display-orders-container" style="display: flex; flex-direction: column; gap: 15px;">
                </div>
        </div>
    </div>

</div>

<script>
    const API_URL = window.location.pathname;

    let db = { orders: [] };

    const ITEMS = [
        '🦐 Garlic Prawn Thermidor', '🍗 Tandoori Chicken Thigh', '🥩 Beef Bourguignon', '🍄 Truffle Risotto', 
        '🐟 Miso Glazed Salmon', '🌯 Mediterranean Falafel Bowl', '🧀 Four Cheese Ravioli', '🍛 Goan Fish Curry', 
        '🍔 Signature Sky Burger', '🥑 Quinoa Power Bowl', '🍕 Margherita Pizza', '🥘 Paella Valenciana', 
        '🍣 Sushi Deluxe Platter', '🐔 Chicken Parmesan', '🥣 Tom Yum Soup', '🍜 Pad Thai', '🐑 Lamb Rogan Josh', 
        '🥩 Filet Mignon', '🥗 Caesar Salad', '🐙 Grilled Octopus', '🌮 Fish Tacos', '🥔 Loaded Nachos', 
        '🍲 French Onion Soup', '🥞 Buttermilk Pancakes', '🍝 Carbonara', '🥥 Thai Green Curry', '🦞 Lobster Bisque', 
        '🍠 Sweet Potato Bowl', '🥩 Korean Bibimbap', '🧋 Mango Sticky Rice'
    ];
    const PASSENGERS = ['Rahul Sharma','Priya Patel','Amit Verma','Sneha Joshi','Vikram Singh','Ananya Rao','Rohan Mehta','Kavita Nair','Divya Agarwal','Kunal Khanna'];
    const SEATS = ['4A','4B','7C','12A','14B','18D','22C','25F','3B','9A','11C','19D'];

    // Core Fetch Mechanism
    async function fetchOrders() {
        try {
            const res = await fetch(API_URL + '?action=get_orders');
            if (!res.ok) throw new Error(`Server returned status: ${res.status}`);
            const text = await res.text();
            
            let data;
            try {
                data = JSON.parse(text);
            } catch (err) {
                console.error("Failed to parse JSON. Raw response from server was:", text);
                alert("🚨 FATAL ERROR: Ensure you are running this file on a PHP server (like XAMPP apache).");
                return;
            }

            if (data.error) {
                alert("🚨 DATABASE ERROR:\n\n" + data.error);
                return;
            }
            
            if (Array.isArray(data)) {
                db.orders = data.map(row => ({
                    id: row.order_number,
                    rawId: row.order_id,
                    passenger: row.passenger_name,
                    seat: row.seat_number,
                    item: row.item_ordered,
                    price: parseFloat(row.price),
                    status: row.order_status,
                    time: formatDate(row.created_at),
                    completedAt: row.completed_at ? formatDate(row.completed_at) : null,
                    barcode: generateBarcode(row.barcode_id || '0') 
                }));
            }
            
            renderAll();
        } catch (e) {
            console.error("Fetch failed entirely:", e);
        }
    }

    // NEW: Fetch exactly from the `orders` table
    async function fetchDisplayOrders() {
        try {
            const res = await fetch(API_URL + '?action=get_display_orders');
            const data = await res.json();
            
            const container = document.getElementById('display-orders-container');
            if (!data || data.length === 0 || data.error) {
                container.innerHTML = `<div class="empty-state" style="background:#F8FAFE; border: 2px dashed #DCE3EC;">
                    <i class="ti ti-info-circle" style="font-size: 30px; color:#4A5A6E;"></i><br>
                    <span style="font-size: 15px; font-weight: 500;">No active orders on display.</span>
                </div>`;
                return;
            }

            container.innerHTML = data.map(o => `
                <div style="background: #F8FAFE; border-left: 6px solid #F3C300; padding: 20px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 5px rgba(0,0,0,0.04);">
                    <div>
                        <div style="font-size: 18px; font-weight: 700; color: #1A2C3E; margin-bottom: 5px;">
                            ${escapeHtml(o.customer_name)} <span style="font-size:13px; font-weight:400; color:#6B7A8C;">(${escapeHtml(o.email)})</span>
                        </div>
                        <div style="font-size: 15px; color: #4A5A6E;">
                            <strong>Item:</strong> 🍽️ ${escapeHtml(o.menu_item)} &nbsp;|&nbsp; 
                            <strong>Qty:</strong> ${o.quantity} &nbsp;|&nbsp; 
                            <strong>Amount:</strong> ₹${o.price}
                        </div>
                        <div style="font-size: 12px; color: #8A98A8; margin-top: 8px;">
                            <i class="ti ti-calendar-time"></i> ${o.order_date}
                        </div>
                    </div>
                    <div>
                        <button class="btn-accept" onclick="acceptDisplayOrder(${o.id})">
                            <i class="ti ti-check" style="font-size: 18px;"></i> ORDER ACCEPTED
                        </button>
                    </div>
                </div>
            `).join('');

        } catch (e) {
            console.error(e);
        }
    }

    // NEW: Action to Accept (Delete) order from display screen
    async function acceptDisplayOrder(id) {
        const formData = new FormData();
        formData.append('action', 'accept_display_order');
        formData.append('id', id);

        try {
            await fetch(API_URL, { method: 'POST', body: formData });
            // Refresh screen immediately after click
            fetchDisplayOrders();
        } catch(e) {
            console.error("Error accepting order", e);
        }
    }

    function formatDate(dbTimeStr) {
        if (!dbTimeStr) return '';
        const d = new Date(dbTimeStr.replace(/-/g, '/')); 
        if (isNaN(d.getTime())) return dbTimeStr; 
        return d.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' }) + ', ' + d.toLocaleDateString('en-IN', { day: 'numeric', month: 'short' });
    }

    function generateBarcode(barcodeIdStr) {
        const code = String(barcodeIdStr).padStart(10, '0');
        let bars = [];
        for (let i = 0; i < code.length; i++) {
            const digit = parseInt(code[i]);
            const width = [2, 1, 2, 3, 1, 2, 3, 1, 2, 2][digit] || 2;
            const darkColor = (i % 2 === 0) ? '#1A2E3F' : '#2F4858';
            bars.push({ w: width, color: darkColor });
        }
        let x = 4;
        let svgBars = '';
        const barHeight = 36;
        bars.forEach(bar => {
            const barWidth = bar.w * 2.4;
            svgBars += `<rect x="${x}" y="5" width="${barWidth}" height="${barHeight}" fill="${bar.color}" rx="1.2"/>`;
            x += barWidth + 1.2;
            svgBars += `<rect x="${x}" y="5" width="1.2" height="${barHeight}" fill="#ffffff" />`;
            x += 1.2;
        });
        const totalWidth = x + 6;
        const svg = `<svg class="barcode-svg" width="${totalWidth}" height="46" viewBox="0 0 ${totalWidth} 46" xmlns="http://www.w3.org/2000/svg"><rect width="100%" height="46" fill="#ffffff" rx="4"/>${svgBars}</svg>`;
        return { svg, code };
    }

    function initials(name) {
        return name.split(' ').map(w => w[0]).slice(0,2).join('').toUpperCase();
    }

    async function addOrder(passengerName, seat, item, price) {
        const formData = new FormData();
        formData.append('action', 'add_order');
        formData.append('passenger', passengerName);
        formData.append('seat', seat || '—');
        formData.append('item', item);
        formData.append('price', price);

        try {
            const res = await fetch(API_URL, { method: 'POST', body: formData });
            const data = await res.json();
            if(data.error) throw new Error(data.error);
            await fetchOrders(); 
            return true;
        } catch (e) {
            alert("🚨 Error adding order: " + e.message);
            return false;
        }
    }

    async function completeOrder(orderNumber) {
        const formData = new FormData();
        formData.append('action', 'complete_order');
        formData.append('order_id', orderNumber);

        try {
            const res = await fetch(API_URL, { method: 'POST', body: formData });
            const data = await res.json();
            if(data.error) throw new Error(data.error);
            await fetchOrders();
        } catch (e) {
            alert("🚨 Error completing order: " + e.message);
        }
    }

    async function addOrderFromUI() {
        const p = document.getElementById('inp-passenger').value.trim();
        const seat = document.getElementById('inp-seat').value.trim();
        const item = document.getElementById('inp-item').value.trim();
        const price = parseFloat(document.getElementById('inp-price').value);
        if (!p || !item || isNaN(price) || price <= 0) {
            alert("❌ Please fill in passenger name, item, and a valid price (₹).");
            return;
        }
        
        const success = await addOrder(p, seat, item, price);
        if(success) {
            document.getElementById('inp-passenger').value = '';
            document.getElementById('inp-seat').value = '';
            document.getElementById('inp-item').value = '';
            document.getElementById('inp-price').value = '';
        }
    }

    async function addSampleData() {
        const candidates = PASSENGERS;
        for (let i = 0; i < 5; i++) {
            const passenger = candidates[Math.floor(Math.random() * candidates.length)];
            const seatChoice = SEATS[Math.floor(Math.random() * SEATS.length)];
            const itemChoice = ITEMS[Math.floor(Math.random() * ITEMS.length)];
            const priceOpt = [85, 125, 155, 190, 220, 60, 180, 260];
            const finalPrice = priceOpt[Math.floor(Math.random() * priceOpt.length)];
            
            await addOrder(passenger, seatChoice, itemChoice, finalPrice);
        }
    }

    async function clearAllOrders() {
        if (confirm("⚠️ This will erase ALL orders and history from the database. Proceed?")) {
            const formData = new FormData();
            formData.append('action', 'reset_data');
            try {
                const res = await fetch(API_URL, { method: 'POST', body: formData });
                const data = await res.json();
                if(data.error) throw new Error(data.error);
                await fetchOrders();
            } catch(e) {
                alert("🚨 Error clearing data: " + e.message);
            }
        }
    }

    function renderStats() {
        const total = db.orders.length;
        const pending = db.orders.filter(o => o.status === 'pending').length;
        const completed = db.orders.filter(o => o.status === 'completed').length;
        const revenue = db.orders.filter(o => o.status === 'completed').reduce((sum, o) => sum + o.price, 0);
        document.getElementById('stats-bar').innerHTML = `
            <div class="stat-card"><div class="stat-label"><i class="ti ti-ticket"></i> Total orders</div><div class="stat-value">${total}</div></div>
            <div class="stat-card"><div class="stat-label"><i class="ti ti-hourglass"></i> Pending</div><div class="stat-value" style="color:#BD6B00">${pending}</div></div>
            <div class="stat-card"><div class="stat-label"><i class="ti ti-checkbox"></i> Completed</div><div class="stat-value" style="color:#2A6E0A">${completed}</div></div>
            <div class="stat-card"><div class="stat-label"><i class="ti ti-currency-rupee"></i> Revenue</div><div class="stat-value">₹${revenue.toLocaleString('en-IN')}</div></div>
        `;
    }

    function renderOrders() {
        const statusFilter = document.getElementById('filter-status').value;
        const passengerFilter = document.getElementById('filter-passenger').value;
        let filtered = [...db.orders];
        if (statusFilter !== 'all') filtered = filtered.filter(o => o.status === statusFilter);
        if (passengerFilter) filtered = filtered.filter(o => o.passenger === passengerFilter);
        
        const uniquePassengers = [...new Set(db.orders.map(o => o.passenger))].sort();
        const passengerSelect = document.getElementById('filter-passenger');
        const currentVal = passengerSelect.value;
        passengerSelect.innerHTML = '<option value="">👥 All passengers</option>' + 
            uniquePassengers.map(p => `<option value="${p}" ${p === currentVal ? 'selected' : ''}>${p}</option>`).join('');
        
        const grid = document.getElementById('orders-grid');
        if (!filtered.length) {
            grid.innerHTML = `<div class="empty-state" style="grid-column:1/-1"><i class="ti ti-inbox" style="font-size:48px; opacity:0.5;"></i><br/>No orders match filters</div>`;
            return;
        }
        grid.innerHTML = filtered.map(order => `
            <div class="order-card ${order.status === 'completed' ? 'completed' : ''}">
                <div class="card-header">
                    <span class="order-id"><i class="ti ti-barcode"></i> ${order.id}</span>
                    <span class="status-badge badge-${order.status}">${order.status === 'pending' ? '⏳ Pending' : '✅ Completed'}</span>
                </div>
                <div class="passenger-name">${escapeHtml(order.passenger)}</div>
                <div class="item-name">🍽️ ${escapeHtml(order.item)} — 🪑 Seat ${escapeHtml(order.seat)}</div>
                <div class="meta-row"><span class="timestamp"><i class="ti ti-clock"></i> ${order.time}</span><span class="price">₹${order.price}</span></div>
                <div class="barcode-wrap">
                    ${order.barcode.svg}
                    <div class="barcode-num">${order.barcode.code}</div>
                </div>
                ${order.status === 'pending' ? 
                    `<button class="btn btn-success complete-btn" onclick="completeOrder('${order.id}')"><i class="ti ti-circle-check"></i> Mark Completed</button>` : 
                    `<div style="font-size:12px; text-align:center; margin-top:8px;"><i class="ti ti-check"></i> Completed at ${order.completedAt}</div>`}
            </div>
        `).join('');
    }

    function renderPassengers() {
        const container = document.getElementById('passengers-view');
        const passengersMap = new Map();
        db.orders.forEach(order => {
            if (!passengersMap.has(order.passenger)) passengersMap.set(order.passenger, []);
            passengersMap.get(order.passenger).push(order);
        });
        if (passengersMap.size === 0) {
            container.innerHTML = `<div class="empty-state"><i class="ti ti-users-off"></i><br/>No passenger orders yet. Create an order to see history.</div>`;
            return;
        }
        const sortedPassengers = Array.from(passengersMap.keys()).sort();
        container.innerHTML = sortedPassengers.map(p => {
            const orders = passengersMap.get(p).sort((a,b) => b.rawId - a.rawId);
            const totalSpent = orders.reduce((s, o) => s + o.price, 0);
            const completedTotal = orders.filter(o=>o.status==='completed').reduce((s,o)=>s+o.price,0);
            const seatHint = orders[0]?.seat || '—';
            return `
                <div class="passenger-section">
                    <div class="passenger-header">
                        <div class="avatar">${initials(p)}</div>
                        <div><div style="font-size: 18px; font-weight: 600;">${escapeHtml(p)}</div>
                        <div class="passenger-meta"><i class="ti ti-chair"></i> Seat ${escapeHtml(seatHint)} · ${orders.length} order${orders.length !== 1 ? 's' : ''} · ${orders.filter(o=>o.status==='completed').length} completed</div></div>
                        <div style="margin-left:auto; text-align:right;"><div class="stat-label">Total spent</div><div style="font-size:22px; font-weight:700;">₹${totalSpent.toLocaleString('en-IN')}</div></div>
                    </div>
                    <div class="list-header"><span>Order ID</span><span>Item</span><span>Price</span><span>Ordered at</span><span>Status</span></div>
                    <div class="passenger-orders-list">
                        ${orders.map(o => `
                            <div class="passenger-order-row">
                                <span class="col-id">${o.id}</span>
                                <span>${escapeHtml(o.item)}</span>
                                <span class="col-price">₹${o.price}</span>
                                <span class="col-date">${o.time}</span>
                                <span class="status-badge badge-${o.status}">${o.status === 'pending' ? '⏳ Pending' : '✓ Done'}</span>
                            </div>
                        `).join('')}
                    </div>
                    <div class="total-row"><i class="ti ti-currency-rupee"></i> Total spent: ₹${totalSpent.toLocaleString()}  ·  Completed revenue: ₹${completedTotal.toLocaleString()}</div>
                </div>
            `;
        }).join('');
    }

    function renderQuickPendingBoard() {
        const pendingContainer = document.getElementById('quick-pending-tbody');
        const completedContainer = document.getElementById('quick-completed-tbody');
        
        const pendingOrders = db.orders.filter(o => o.status === 'pending');
        const completedOrders = db.orders.filter(o => o.status === 'completed').slice(0, 10);

        if (pendingOrders.length === 0) {
            pendingContainer.innerHTML = `<tr><td colspan="6" style="text-align: center; color: #8A7228;">🎉 All caught up! No pending orders.</td></tr>`;
        } else {
            pendingContainer.innerHTML = pendingOrders.map(o => `
                <tr>
                    <td>${o.rawId}</td>
                    <td>${escapeHtml(o.passenger)}</td>
                    <td>${escapeHtml(o.seat)}</td>
                    <td>${escapeHtml(o.item)}</td>
                    <td>${o.price}</td>
                    <td>
                        <button class="btn btn-success" onclick="completeOrder('${o.id}')">Complete Order</button>
                    </td>
                </tr>
            `).join('');
        }

        if (completedOrders.length === 0) {
            completedContainer.innerHTML = `<tr><td colspan="6" style="text-align: center; color: #8A7228;">No completed orders yet.</td></tr>`;
        } else {
            completedContainer.innerHTML = completedOrders.map(o => `
                <tr>
                    <td>${o.rawId}</td>
                    <td>${escapeHtml(o.passenger)}</td>
                    <td>${escapeHtml(o.seat)}</td>
                    <td>${escapeHtml(o.item)}</td>
                    <td>${o.price}</td>
                    <td>
                        <span class="badge-completed-pill">
                            <i class="ti ti-check" style="font-size:16px;"></i> Completed.
                        </span>
                    </td>
                </tr>
            `).join('');
        }
    }

    function escapeHtml(str) { if(!str) return ''; return str.replace(/[&<>]/g, function(m){if(m==='&') return '&amp;'; if(m==='<') return '&lt;'; if(m==='>') return '&gt;'; return m;});}

    function renderAll() {
        renderStats();
        renderOrders();
        renderPassengers();
        renderQuickPendingBoard();
    }

    // UPDATED Switch Tab function to fetch display orders when tab is opened
    function switchTab(name) {
        const tabs = ['orders', 'add', 'passengers', 'display-screen'];
        document.querySelectorAll('.tab').forEach((t, idx) => {
            if (tabs[idx]) {
                t.classList.toggle('active', tabs[idx] === name);
            }
        });
        document.querySelectorAll('.view').forEach(v => v.classList.remove('active'));
        document.getElementById(`view-${name}`).classList.add('active');
        
        if (name === 'passengers') renderPassengers();
        if (name === 'orders') renderOrders();
        if (name === 'display-screen') fetchDisplayOrders(); // Fetch directly from `orders` table when opened
    }

    // Initial Load
    fetchOrders();

    window.switchTab = switchTab;
    window.completeOrder = completeOrder;
    window.addOrderFromUI = addOrderFromUI;
    window.addSampleData = addSampleData;
    window.clearAllOrders = clearAllOrders;
    window.renderOrders = renderOrders;
    window.fetchDisplayOrders = fetchDisplayOrders;
    window.acceptDisplayOrder = acceptDisplayOrder;
</script>
</body>
</html>