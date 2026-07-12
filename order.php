<?php
// Prevent PHP from outputting warnings/errors that would corrupt the JSON responses
error_reporting(0);

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "skywing_db";

// 1. Connect without specifying the database first
$conn = new mysqli($servername, $username, $password);

if ($conn->connect_error) {
    die(json_encode(['success' => false, 'message' => "Connection failed: " . $conn->connect_error]));
}

// 2. Create the database safely if it doesn't exist
$conn->query("CREATE DATABASE IF NOT EXISTS $dbname");

// 3. Select the database for subsequent queries
$conn->select_db($dbname);

// 4. Create orders table if not exists
$create_table = "CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    menu_item VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($create_table);

// Handle POST request for AJAX (Save Order)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH']) && !isset($_POST['delete_id'])) {
    header('Content-Type: application/json');
    
    $customer_name = $conn->real_escape_string($_POST['customer_name']);
    $email = $conn->real_escape_string($_POST['email']);
    $menu_item = $conn->real_escape_string($_POST['menu_item']);
    $price = floatval($_POST['price']);
    $quantity = intval($_POST['quantity']);
    
    $insert = "INSERT INTO orders (customer_name, email, menu_item, price, quantity) 
               VALUES ('$customer_name', '$email', '$menu_item', $price, $quantity)";
    
    if ($conn->query($insert) === TRUE) {
        echo json_encode(['success' => true, 'message' => 'Order saved successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
    }
    $conn->close();
    exit;
}

// Handle DELETE request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_id'])) {
    header('Content-Type: application/json');
    $delete_id = intval($_POST['delete_id']);
    
    $delete_sql = "DELETE FROM orders WHERE id = $delete_id";
    if ($conn->query($delete_sql) === TRUE) {
        echo json_encode(['success' => true, 'message' => 'Order deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Delete failed: ' . $conn->error]);
    }
    $conn->close();
    exit;
}

// Handle GET request to fetch orders
if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['action']) && $_GET['action'] == 'get_orders') {
    header('Content-Type: application/json');
    $email = $conn->real_escape_string($_GET['email']);
    
    $sql = "SELECT * FROM orders WHERE email = '$email' ORDER BY order_date DESC";
    $result = $conn->query($sql);
    $orders = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $orders[] = $row;
        }
    }
    echo json_encode(['success' => true, 'orders' => $orders]);
    $conn->close();
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>SkyBites | Airline Gourmet – INR Order System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', 'Inter', system-ui, -apple-system, 'Roboto', sans-serif;
        }

        body {
            background: linear-gradient(145deg, #eef2f5 0%, #d9e2e9 100%);
            min-height: 100vh;
            padding: 2rem 1.5rem;
        }

        .app {
            max-width: 1400px;
            margin: 0 auto;
            background: rgba(255,255,255,0.7);
            backdrop-filter: blur(2px);
            border-radius: 3rem;
            box-shadow: 0 25px 45px -12px rgba(0,0,0,0.35);
            overflow: hidden;
            padding: 1.5rem 2rem 2rem 2rem;
            transition: all 0.2s;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            flex-wrap: wrap;
            margin-bottom: 2rem;
            border-bottom: 2px solid #ffffffaa;
            padding-bottom: 1rem;
        }
        .title-section h1 {
            font-size: 2.2rem;
            letter-spacing: -0.5px;
            background: linear-gradient(135deg, #0A2F44, #1B4F72);
            background-clip: text;
            -webkit-background-clip: text;
            color: transparent;
            font-weight: 800;
        }
        .title-section p {
            color: #2c3e4e;
            font-weight: 500;
            font-size: 0.9rem;
        }
        .user-greeting {
            background: #0A2F44;
            padding: 0.6rem 1.2rem;
            border-radius: 60px;
            color: white;
            font-weight: 600;
            font-size: 0.95rem;
            box-shadow: 0 5px 10px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .logout-btn {
            background: rgba(255,255,255,0.2);
            border: none;
            padding: 4px 12px;
            border-radius: 40px;
            color: white;
            font-weight: 500;
            cursor: pointer;
            font-size: 0.8rem;
            transition: 0.1s;
        }
        .logout-btn:hover { background: rgba(255,255,255,0.4); }
        .currency-badge {
            font-size: 0.7rem;
            background: #FFD966;
            color: #1f3e48;
            padding: 2px 8px;
            border-radius: 30px;
            margin-left: 6px;
            font-weight: 600;
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.6rem;
            margin: 2rem 0 2rem 0;
        }

        .meal-card {
            background: white;
            border-radius: 1.8rem;
            overflow: hidden;
            transition: all 0.25s ease;
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
            border: 1px solid rgba(255,255,255,0.6);
            display: flex;
            flex-direction: column;
        }
        .meal-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 30px -12px rgba(0,0,0,0.25);
            border-color: #FFD966;
        }
        .card-img {
            height: 170px;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            position: relative;
            display: flex;
            align-items: flex-start;
            justify-content: flex-start;
            padding: 10px;
        }
        .category-tag {
            background: #1b4f72dd;
            backdrop-filter: blur(4px);
            color: white;
            font-size: 0.7rem;
            font-weight: 600;
            padding: 4px 12px;
            border-radius: 30px;
            letter-spacing: 0.5px;
        }
        .card-content { padding: 1rem; flex: 1; }
        .meal-name {
            font-weight: 800;
            font-size: 1.1rem;
            color: #0e2c3b;
            margin-bottom: 0.4rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 5px;
        }
        .meal-price {
            color: #c4450c;
            font-weight: 700;
            background: #fef2e6;
            padding: 0.2rem 0.6rem;
            border-radius: 40px;
            font-size: 0.9rem;
        }
        .meal-desc {
            font-size: 0.75rem;
            color: #5f6c72;
            margin: 0.5rem 0 0.8rem 0;
            line-height: 1.3;
        }
        .card-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 0.5rem;
        }
        .qty-control {
            display: flex;
            align-items: center;
            gap: 8px;
            background: #f0f4f8;
            padding: 5px 12px;
            border-radius: 50px;
        }
        .qty-btn {
            background: white;
            border: none;
            width: 28px;
            height: 28px;
            border-radius: 30px;
            font-weight: bold;
            font-size: 1.1rem;
            cursor: pointer;
            color: #1b4f72;
        }
        .qty-btn:active { transform: scale(0.94); }
        .qty-num { font-weight: 700; min-width: 24px; text-align: center; font-size: 1rem; }
        .add-btn {
            background: #2c7da0;
            border: none;
            color: white;
            padding: 6px 14px;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.75rem;
            cursor: pointer;
        }
        .add-btn:hover { background: #1f5e7e; transform: scale(0.96); }

        .cart-panel {
            background: #ffffffdd;
            backdrop-filter: blur(12px);
            border-radius: 2rem;
            margin-top: 1.2rem;
            padding: 1.5rem;
            border: 1px solid rgba(255,255,240,0.8);
            box-shadow: 0 10px 25px -8px rgba(0,0,0,0.1);
        }
        .cart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 1rem;
        }
        .cart-header h2 { font-size: 1.6rem; color: #0A2F44; display: flex; gap: 8px; align-items: center; }
        .clear-cart {
            background: none;
            border: 1px solid #bc6c25;
            padding: 6px 15px;
            border-radius: 40px;
            font-weight: 600;
            color: #bc6c25;
            cursor: pointer;
        }
        .cart-items-list { max-height: 280px; overflow-y: auto; margin-bottom: 1rem; padding-right: 5px; }
        .cart-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #fef9ef;
            margin: 6px 0;
            padding: 10px 16px;
            border-radius: 60px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .cart-item-info { display: flex; gap: 12px; align-items: baseline; flex-wrap: wrap; }
        .cart-item-name { font-weight: 700; color: #1f3e48; }
        .cart-item-qty { background: #e9ecef; padding: 2px 10px; border-radius: 30px; font-size: 0.8rem; }
        .cart-item-price { font-weight: 600; color: #b4652a; }
        .cart-item-remove { background: none; border: none; color: #a03e1b; font-weight: bold; cursor: pointer; }
        .cart-total {
            display: flex;
            justify-content: space-between;
            border-top: 2px dashed #cddae5;
            padding-top: 1rem;
            margin: 0.5rem 0 1rem;
            font-size: 1.4rem;
            font-weight: 800;
        }
        .payment-btn {
            width: 100%;
            background: linear-gradient(95deg, #0f4c5f, #1b6b85);
            border: none;
            padding: 1rem;
            font-size: 1.3rem;
            font-weight: bold;
            color: white;
            border-radius: 60px;
            cursor: pointer;
            display: flex;
            justify-content: center;
            gap: 12px;
        }
        .empty-cart-msg { text-align: center; padding: 1.2rem; color: #4a6572; font-style: italic; }
        footer { font-size: 0.7rem; text-align: center; margin-top: 1.2rem; color: #4e6b7a; }

        .order-history {
            margin-top: 1.8rem;
            background: #f9f5ebdd;
            border-radius: 1.5rem;
            padding: 1rem 1.5rem;
            border: 1px solid #ffe6b3;
        }
        .order-history h3 {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #0A2F44;
            font-size: 1.2rem;
            margin-bottom: 0.8rem;
        }
        .history-list { max-height: 300px; overflow-y: auto; font-size: 0.8rem; }
        .history-item {
            background: white;
            border-radius: 40px;
            padding: 10px 15px;
            margin-bottom: 8px;
            border-left: 4px solid #FFD966;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .history-item-info { flex: 1; font-family: monospace; }
        .delete-order-btn {
            background: #dc3545;
            border: none;
            color: white;
            padding: 5px 12px;
            border-radius: 30px;
            cursor: pointer;
            font-size: 0.7rem;
            font-weight: bold;
            transition: 0.2s;
        }
        .delete-order-btn:hover { background: #c82333; transform: scale(0.95); }

        .login-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0, 0, 0, 0.8); backdrop-filter: blur(8px);
            display: flex; align-items: center; justify-content: center; z-index: 2000;
        }
        .login-card {
            background: white; max-width: 460px; width: 90%; border-radius: 2.5rem;
            padding: 2rem 1.8rem; box-shadow: 0 30px 40px rgba(0,0,0,0.3); text-align: center;
        }
        .login-card h2 { font-size: 2rem; color: #0A2F44; margin-bottom: 0.3rem; }
        .login-card p { color: #5f7a8a; margin-bottom: 1.5rem; }
        .input-group { margin-bottom: 1rem; text-align: left; }
        .input-group label { font-weight: 600; color: #1f4e6e; display: block; margin-bottom: 5px; }
        .input-group input {
            width: 100%; padding: 12px 16px; border-radius: 60px; border: 1px solid #cbdbe2;
            font-size: 1rem; outline: none;
        }
        .input-group input:focus { border-color: #2c7da0; }
        .login-btn, .register-toggle-btn {
            width: 100%; padding: 12px; border: none; border-radius: 60px;
            font-weight: bold; font-size: 1rem; cursor: pointer; margin-top: 0.5rem;
        }
        .login-btn { background: #0A2F44; color: white; }
        .register-toggle-btn { background: #e9ecef; color: #1f4e6e; margin-top: 0.8rem; }
        .switch-mode { margin-top: 1rem; font-size: 0.8rem; }
        .switch-mode a { color: #2c7da0; cursor: pointer; text-decoration: underline; }
        .error-msg { color: #c0392b; font-size: 0.8rem; margin-top: 0.6rem; }
        .success-msg { color: #2e7d32; font-size: 0.8rem; margin-top: 0.6rem; }
        .main-content { display: none; }
        .main-content.visible { display: block; }

        /* ========================================================
           CUSTOM MODAL (PERMISSION/ALERT) CSS - BEST STYLING
        ======================================================== */
        .custom-modal-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(10, 47, 68, 0.6);
            backdrop-filter: blur(8px);
            display: flex; align-items: center; justify-content: center;
            z-index: 9999;
            opacity: 0; visibility: hidden;
            transition: all 0.3s ease;
        }
        .custom-modal-overlay.active { opacity: 1; visibility: visible; }
        
        .custom-modal-box {
            background: white;
            width: 90%; max-width: 420px;
            border-radius: 2rem;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);
            transform: translateY(30px) scale(0.95);
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        .custom-modal-overlay.active .custom-modal-box {
            transform: translateY(0) scale(1);
        }
        
        .custom-modal-header {
            background: linear-gradient(135deg, #0A2F44, #1B4F72);
            padding: 1.5rem;
            color: white;
            font-size: 1.25rem;
            font-weight: 700;
            display: flex; align-items: center; gap: 10px;
        }
        
        .custom-modal-body {
            padding: 1.5rem;
            color: #2c3e4e;
            font-size: 0.95rem;
            line-height: 1.5;
            max-height: 50vh;
            overflow-y: auto;
        }

        .custom-modal-footer {
            padding: 1rem 1.5rem 1.5rem;
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }

        .c-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.2s;
        }
        .c-btn-cancel { background: #e9ecef; color: #495057; }
        .c-btn-cancel:hover { background: #dee2e6; }
        .c-btn-confirm { background: #2c7da0; color: white; box-shadow: 0 4px 10px rgba(44, 125, 160, 0.3); }
        .c-btn-confirm:hover { background: #1b4f72; transform: translateY(-2px); }
        .c-btn-danger { background: #dc3545; color: white; box-shadow: 0 4px 10px rgba(220, 53, 69, 0.3); }
        .c-btn-danger:hover { background: #c82333; transform: translateY(-2px); }

        @media (max-width: 680px) { .app { padding: 1rem; } .cart-item { flex-direction: column; align-items: flex-start; border-radius: 20px; } }
    </style>
</head>
<body>

<div class="login-overlay" id="loginOverlay">
    <div class="login-card" id="loginCard">
        <h2>✈️ SkyBites INR</h2>
        <p id="formTitle">Sign in to your account</p>
        <div class="input-group">
            <label>👤 Full Name</label>
            <input type="text" id="fullName" placeholder="e.g., Rajesh Khanna" autocomplete="off">
        </div>
        <div class="input-group">
            <label>📧 Email Address</label>
            <input type="email" id="email" placeholder="flyer@example.com">
        </div>
        <div class="input-group">
            <label>🔒 Password</label>
            <input type="password" id="password" placeholder="••••••">
        </div>
        <button class="login-btn" id="actionBtn">Login</button>
        <div id="formMessage" class="error-msg"></div>
        <div class="switch-mode">
            <span id="toggleText">Don't have an account?</span> 
            <a id="toggleModeLink">Register now</a>
        </div>
    </div>
</div>

<div class="main-content" id="mainAppContent">
    <div class="app">
        <div class="header">
            <div class="title-section">
                <h1>✈️ SkyBites Delight <span class="currency-badge">₹ INR Pricing</span></h1>
                <p>Curated inflight gourmet | 30 premium selections | Real food imagery</p>
            </div>
            <div class="user-greeting" id="userGreetingBar">
                <span>👋 Welcome, <span id="greetingName">Guest</span></span>
                <button class="logout-btn" id="logoutHeaderBtn">🚪 Logout</button>
            </div>
        </div>
        <div class="menu-grid" id="menuGrid"></div>
        <div class="cart-panel">
            <div class="cart-header">
                <h2>🧾 Your Tray (INR) <span style="font-size: 0.9rem;">✈️ flight order</span></h2>
                <button class="clear-cart" id="clearCartBtn">🗑️ Clear all</button>
            </div>
            <div id="cartItemsContainer" class="cart-items-list">
                <div class="empty-cart-msg">✨ Your order basket is empty. Add delicious airline meals ✨</div>
            </div>
            <div class="cart-total" id="cartTotalDisplay">Total: ₹0.00</div>
            <button class="payment-btn" id="paymentBtn">💳 Secure Payment (INR) & Place Order 💳</button>
            <footer>✅ 30 authentic airline meals | INR conversion (1 USD = 85 INR approx) | Orders stored in database</footer>
        </div>

        <div class="order-history" id="orderHistoryPanel">
            <h3>📜 My Order History <span style="font-size:0.7rem;">(stored in database)</span></h3>
            <div id="historyList" class="history-list">
                <div style="padding: 5px; color: #6c7a89;">No past orders yet. Place an order to save in database.</div>
            </div>
        </div>
    </div>
</div>

<div class="custom-modal-overlay" id="customModalOverlay">
    <div class="custom-modal-box">
        <div class="custom-modal-header" id="customModalHeader">
            <span id="customModalIcon">✈️</span> <span id="customModalTitle">Confirmation</span>
        </div>
        <div class="custom-modal-body" id="customModalBody">
            </div>
        <div class="custom-modal-footer" id="customModalFooter">
            </div>
    </div>
</div>

<script>
    // ==========================================
    // CUSTOM MODAL LOGIC (REPLACES ALERT/CONFIRM)
    // ==========================================
    const modalOverlay = document.getElementById('customModalOverlay');
    const modalTitle = document.getElementById('customModalTitle');
    const modalBody = document.getElementById('customModalBody');
    const modalFooter = document.getElementById('customModalFooter');
    const modalIcon = document.getElementById('customModalIcon');

    function hideCustomModal() {
        modalOverlay.classList.remove('active');
    }

    function showCustomAlert(title, message, icon = 'ℹ️') {
        return new Promise((resolve) => {
            modalIcon.innerText = icon;
            modalTitle.innerText = title;
            modalBody.innerHTML = `<p>${message.replace(/\n/g, '<br>')}</p>`;
            modalFooter.innerHTML = `<button class="c-btn c-btn-confirm" id="modalOkBtn">OK</button>`;
            
            modalOverlay.classList.add('active');
            
            document.getElementById('modalOkBtn').onclick = () => {
                hideCustomModal();
                resolve(true);
            };
        });
    }

    function showCustomConfirm(title, message, isDanger = false, icon = '❓') {
        return new Promise((resolve) => {
            modalIcon.innerText = icon;
            modalTitle.innerText = title;
            modalBody.innerHTML = `<p>${message.replace(/\n/g, '<br>')}</p>`;
            
            const confirmClass = isDanger ? 'c-btn-danger' : 'c-btn-confirm';
            const confirmText = isDanger ? 'Yes, Delete' : 'Confirm';
            
            modalFooter.innerHTML = `
                <button class="c-btn c-btn-cancel" id="modalCancelBtn">Cancel</button>
                <button class="c-btn ${confirmClass}" id="modalConfirmBtn">${confirmText}</button>
            `;
            
            modalOverlay.classList.add('active');
            
            document.getElementById('modalCancelBtn').onclick = () => {
                hideCustomModal();
                resolve(false);
            };
            
            document.getElementById('modalConfirmBtn').onclick = () => {
                hideCustomModal();
                resolve(true);
            };
        });
    }

    // ==========================================
    // APP LOGIC
    // ==========================================
    let usersDB = [];
    let ordersDB = [];
    const USD_TO_INR = 85.0;
    
    function loadDatabase() {
        const storedUsers = localStorage.getItem("skybites_users_db");
        if (storedUsers) usersDB = JSON.parse(storedUsers);
        else {
            usersDB = [
                { name: "Test User", email: "test@example.com", password: "test123" },
                { name: "Aarav Sharma", email: "aarav@example.com", password: "pass123" },
                { name: "Priya Mehta", email: "priya@sky.com", password: "skybites" }
            ];
            saveUsers();
        }
        const storedOrders = localStorage.getItem("skybites_orders_db");
        if (storedOrders) ordersDB = JSON.parse(storedOrders);
        else ordersDB = [];
    }
    
    function saveUsers() { localStorage.setItem("skybites_users_db", JSON.stringify(usersDB)); }
    function saveOrders() { localStorage.setItem("skybites_orders_db", JSON.stringify(ordersDB)); }
    
    function findUserByEmail(email) { return usersDB.find(u => u.email.toLowerCase() === email.toLowerCase()); }
    
    function registerUser(name, email, password) {
        if (!name || !email || !password) return { success: false, message: "All fields required" };
        if (findUserByEmail(email)) return { success: false, message: "Email already registered." };
        if (password.length < 4) return { success: false, message: "Password min 4 characters" };
        if (!email.includes("@") || !email.includes(".")) return { success: false, message: "Valid email required" };
        usersDB.push({ name: name.trim(), email: email.trim().toLowerCase(), password: password });
        saveUsers();
        return { success: true, message: "Registration successful! Please login." };
    }
    
    function loginUser(email, password) {
        const user = findUserByEmail(email);
        if (!user) return { success: false, message: "Email not registered." };
        if (user.password !== password) return { success: false, message: "Incorrect password." };
        return { success: true, user: { name: user.name, email: user.email } };
    }
    
    function storeOrderInLocalDB(userEmail, userName, cartItems, totalINR) {
        const orderRecord = {
            orderId: "SKY" + Date.now() + Math.floor(Math.random() * 1000),
            userEmail: userEmail,
            userName: userName,
            itemsList: cartItems.map(item => ({
                mealName: item.name,
                quantity: item.qty,
                unitPriceINR: item.unitPriceINR,
                subtotal: item.totalItemINR
            })),
            totalINR: totalINR,
            timestamp: new Date().toLocaleString()
        };
        ordersDB.unshift(orderRecord);
        saveOrders();
        return orderRecord;
    }
    
    let cart = [];
    let currentUser = null;
    let isLoginMode = true;
    
    const mealsCatalogUSD = [
    // Original 10 items
    { id: 1, name: "🦐 Garlic Prawn Thermidor", category: "Seafood", priceUSD: 18.90, desc: "Juicy prawns in creamy cognac sauce, saffron rice.", img: "https://images.unsplash.com/photo-1559314809-0d155014e29e?w=400&h=250&fit=crop" },
    { id: 2, name: "🍗 Tandoori Chicken Thigh", category: "Indian", priceUSD: 15.50, desc: "Yogurt-marinated chicken, mint chutney & naan.", img: "https://images.unsplash.com/photo-1565557623262-b51c2513a641?w=400&h=250&fit=crop" },
    { id: 3, name: "🥩 Beef Bourguignon", category: "French", priceUSD: 22.00, desc: "Slow-cooked beef in red wine with pearl onions.", img: "https://images.unsplash.com/photo-1600891964599-f61ba0e24092?w=400&h=250&fit=crop" },
    { id: 4, name: "🍄 Truffle Risotto", category: "Vegetarian", priceUSD: 17.20, desc: "Creamy arborio rice, wild mushrooms, parmesan.", img: "https://images.unsplash.com/photo-1476124369491-e7addf5db371?w=400&h=250&fit=crop" },
    { id: 5, name: "🐟 Miso Glazed Salmon", category: "Japanese", priceUSD: 21.75, desc: "Teriyaki glaze, steamed bok choy & jasmine rice.", img: "https://images.unsplash.com/photo-1519708227418-c8fd9a32b7a2?w=400&h=250&fit=crop" },
    { id: 6, name: "🌯 Mediterranean Falafel Bowl", category: "Vegan", priceUSD: 14.30, desc: "Falafel, hummus, tabbouleh, roasted peppers.", img: "https://images.unsplash.com/photo-1512621776951-a57141f2eefd?w=400&h=250&fit=crop" },
    { id: 7, name: "🧀 Four Cheese Ravioli", category: "Italian", priceUSD: 16.80, desc: "Homestyle ravioli in basil pomodoro sauce.", img: "https://images.unsplash.com/photo-1485921325833-c815f5f92b21?w=400&h=250&fit=crop" },
    { id: 8, name: "🍛 Goan Fish Curry", category: "Indian", priceUSD: 19.40, desc: "Coconut & tamarind fish curry, steamed rice.", img: "https://images.unsplash.com/photo-1455619452474-d2be8b1e70cd?w=400&h=250&fit=crop" },
    { id: 9, name: "🍔 Signature Sky Burger", category: "Western", priceUSD: 16.00, desc: "Angus beef, cheddar, onions & fries.", img: "https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=400&h=250&fit=crop" },
    { id: 10, name: "🥑 Quinoa Power Bowl", category: "Healthy", priceUSD: 13.90, desc: "Avocado, kale, chickpeas, lemon tahini.", img: "https://images.unsplash.com/photo-1512621776951-a57141f2eefd?w=400&h=250&fit=crop" },
    { id: 11, name: "🍕 Margherita Pizza", category: "Italian", priceUSD: 14.50, desc: "Fresh mozzarella, basil, tomato sauce, olive oil.", img: "https://images.unsplash.com/photo-1604382355076-af4b0eb60143?w=400&h=250&fit=crop" },
    { id: 12, name: "🥘 Paella Valenciana", category: "Spanish", priceUSD: 24.90, desc: "Saffron rice, chicken, rabbit, green beans, garrofó.", img: "https://images.unsplash.com/photo-1534080564583-6be75777b70a?w=400&h=250&fit=crop" },
    { id: 13, name: "🍣 Sushi Deluxe Platter", category: "Japanese", priceUSD: 28.50, desc: "12 pcs assorted nigiri & rolls, wasabi, ginger.", img: "https://images.unsplash.com/photo-1579871494447-9811cf80d66c?w=400&h=250&fit=crop" },
    { id: 14, name: "🐔 Chicken Parmesan", category: "Italian", priceUSD: 18.30, desc: "Breaded chicken, marinara, melted mozzarella, spaghetti.", img: "https://images.unsplash.com/photo-1632778149955-e80f8ceca2b8?w=400&h=250&fit=crop" },
    { id: 15, name: "🥣 Tom Yum Soup", category: "Thai", priceUSD: 12.90, desc: "Spicy lemongrass broth, shrimp, mushrooms, kaffir lime.", img: "https://images.unsplash.com/photo-1546549032-9571cd6b27df?w=400&h=250&fit=crop" },
    { id: 16, name: "🍜 Pad Thai", category: "Thai", priceUSD: 15.80, desc: "Rice noodles, tofu, shrimp, peanuts, tamarind sauce.", img: "https://images.unsplash.com/photo-1559314809-0d155014e29e?w=400&h=250&fit=crop" },
    { id: 17, name: "🐑 Lamb Rogan Josh", category: "Indian", priceUSD: 23.50, desc: "Kashmiri lamb curry, aromatic spices, basmati rice.", img: "https://images.unsplash.com/photo-1588166524941-3bf61a9c34db?w=400&h=250&fit=crop" },
    { id: 18, name: "🥩 Filet Mignon", category: "Western", priceUSD: 32.00, desc: "Beef tenderloin, garlic mashed potatoes, asparagus.", img: "https://images.unsplash.com/photo-1558030006-450675393462?w=400&h=250&fit=crop" },
    { id: 19, name: "🥗 Caesar Salad", category: "Healthy", priceUSD: 11.50, desc: "Romaine, parmesan, croutons, creamy caesar dressing.", img: "https://images.unsplash.com/photo-1550304943-4f24f54dd2a9?w=400&h=250&fit=crop" },
    { id: 20, name: "🐙 Grilled Octopus", category: "Seafood", priceUSD: 25.90, desc: "Chargrilled octopus, olive oil, smoked paprika, potatoes.", img: "https://images.unsplash.com/photo-1599487488170-d11ec9c172f0?w=400&h=250&fit=crop" },
    { id: 21, name: "🌮 Fish Tacos", category: "Mexican", priceUSD: 14.90, desc: "Baja style cod, cabbage slaw, chipotle crema (3 pcs).", img: "https://images.unsplash.com/photo-1551504734-5ee1c4a1479b?w=400&h=250&fit=crop" },
    { id: 22, name: "🥔 Loaded Nachos", category: "Mexican", priceUSD: 12.30, desc: "Tortilla chips, cheese, jalapeños, guacamole, sour cream.", img: "https://images.unsplash.com/photo-1513456852971-30c0b8199ebe?w=400&h=250&fit=crop" },
    { id: 23, name: "🍲 French Onion Soup", category: "French", priceUSD: 9.90, desc: "Caramelized onions, beef broth, gratinéed gruyère.", img: "https://images.unsplash.com/photo-1547592166-23ac45744acd?w=400&h=250&fit=crop" },
    { id: 24, name: "🥞 Buttermilk Pancakes", category: "Breakfast", priceUSD: 11.90, desc: "Fluffy pancakes, maple syrup, berries, whipped butter.", img: "https://images.unsplash.com/photo-1567620905732-2d1ec7ab7445?w=400&h=250&fit=crop" },
    { id: 25, name: "🍝 Carbonara", category: "Italian", priceUSD: 17.50, desc: "Egg, pecorino, guanciale, black pepper, spaghetti.", img: "https://images.unsplash.com/photo-1612874742237-6526221588e3?w=400&h=250&fit=crop" },
    { id: 26, name: "🥥 Thai Green Curry", category: "Thai", priceUSD: 16.90, desc: "Coconut milk, bamboo shoots, thai eggplant, basil, chicken.", img: "https://images.unsplash.com/photo-1559314809-0d155014e29e?w=400&h=250&fit=crop" },
    { id: 27, name: "🦞 Lobster Bisque", category: "Seafood", priceUSD: 13.50, desc: "Creamy lobster soup, sherry, crème fraîche, chives.", img: "https://images.unsplash.com/photo-1564291740561-1c3eb7f85aef?w=400&h=250&fit=crop" },
    { id: 28, name: "🍠 Sweet Potato Bowl", category: "Vegan", priceUSD: 13.20, desc: "Roasted sweet potato, black beans, corn, avocado, lime.", img: "https://images.unsplash.com/photo-1512621776951-a57141f2eefd?w=400&h=250&fit=crop" },
    { id: 29, name: "🥩 Korean Bibimbap", category: "Korean", priceUSD: 18.80, desc: "Rice, assorted vegetables, gochujang, fried egg, beef.", img: "https://images.unsplash.com/photo-1587223075055-82e9a937ddff?w=400&h=250&fit=crop" },
    { id: 30, name: "🧋Mango Sticky Rice", category: "Dessert", priceUSD: 8.90, desc: "Sweet mango, coconut sticky rice, sesame seeds.", img: "https://images.unsplash.com/photo-1551024506-0bccd828d307?w=400&h=250&fit=crop" }
];
    
    const mealsCatalog = mealsCatalogUSD.map(meal => ({
        ...meal,
        priceINR: parseFloat((meal.priceUSD * USD_TO_INR).toFixed(2))
    }));
    
    function findCartIndex(id) { return cart.findIndex(item => item.id === id); }
    
    function updateCartUI() {
        const container = document.getElementById('cartItemsContainer');
        const totalSpan = document.getElementById('cartTotalDisplay');
        if (!container) return;
        if (cart.length === 0) {
            container.innerHTML = `<div class="empty-cart-msg">✨ Your tray is empty. Add delicious airline meals ✨</div>`;
            totalSpan.innerText = `Total: ₹0.00`;
            return;
        }
        let totalAmountINR = 0;
        let cartHTML = '';
        for (let cartItem of cart) {
            const meal = mealsCatalog.find(m => m.id === cartItem.id);
            if (!meal) continue;
            const itemTotal = meal.priceINR * cartItem.qty;
            totalAmountINR += itemTotal;
            cartHTML += `<div class="cart-item"><div class="cart-item-info"><span class="cart-item-name">${meal.name}</span><span class="cart-item-qty">✖️ ${cartItem.qty}</span><span class="cart-item-price">₹${meal.priceINR.toFixed(2)} each</span><span>→ ₹${itemTotal.toFixed(2)}</span></div><button class="cart-item-remove" data-id="${meal.id}">🗑️ Remove one</button></div>`;
        }
        container.innerHTML = cartHTML;
        totalSpan.innerText = `Total: ₹${totalAmountINR.toFixed(2)}`;
        document.querySelectorAll('.cart-item-remove').forEach(btn => btn.addEventListener('click', (e) => { const id = parseInt(btn.getAttribute('data-id')); removeOneFromCart(id); }));
    }
    
    function addToCart(mealId) { let idx = findCartIndex(mealId); idx !== -1 ? cart[idx].qty++ : cart.push({ id: mealId, qty: 1 }); updateCartUI(); updateAllQuantityDisplays(); }
    function removeOneFromCart(mealId) { let idx = findCartIndex(mealId); if(idx !== -1) { cart[idx].qty > 1 ? cart[idx].qty-- : cart.splice(idx,1); } updateCartUI(); updateAllQuantityDisplays(); }
    function clearCart() { cart = []; updateCartUI(); updateAllQuantityDisplays(); }
    function getCurrentQty(mealId) { let found = cart.find(item => item.id === mealId); return found ? found.qty : 0; }
    function updateAllQuantityDisplays() { mealsCatalog.forEach(meal => { let span = document.getElementById(`qty-val-${meal.id}`); if(span) span.innerText = getCurrentQty(meal.id); }); }
    
    function renderMenuGrid() {
        const grid = document.getElementById('menuGrid'); if(!grid) return;
        grid.innerHTML = '';
        mealsCatalog.forEach(meal => {
            const card = document.createElement('div'); card.className = 'meal-card';
            card.innerHTML = `<div class="card-img" style="background-image: linear-gradient(0deg, rgba(0,0,0,0.1), rgba(0,0,0,0.05)), url('${meal.img}'); background-size: cover;"><span class="category-tag">✈️ ${meal.category}</span></div><div class="card-content"><div class="meal-name">${meal.name}<span class="meal-price">₹${meal.priceINR.toFixed(2)}</span></div><div class="meal-desc">${meal.desc}</div><div class="card-actions"><div class="qty-control"><button class="qty-btn decr-btn" data-id="${meal.id}">−</button><span class="qty-num" id="qty-val-${meal.id}">0</span><button class="qty-btn incr-btn" data-id="${meal.id}">+</button></div><button class="add-btn quick-add" data-id="${meal.id}">Add to order</button></div></div>`;
            grid.appendChild(card);
        });
        document.querySelectorAll('.decr-btn').forEach(btn => btn.addEventListener('click', (e) => { const id = parseInt(btn.dataset.id); if(getCurrentQty(id)>0) removeOneFromCart(id); }));
        document.querySelectorAll('.incr-btn, .quick-add').forEach(btn => btn.addEventListener('click', (e) => { const id = parseInt(btn.dataset.id); addToCart(id); }));
        updateAllQuantityDisplays();
    }
    
    async function fetchOrdersFromMySQL() {
        if (!currentUser) return;
        try {
            const response = await fetch(`${window.location.href}?action=get_orders&email=${encodeURIComponent(currentUser.email)}`);
            const data = await response.json();
            if (data.success) {
                displayMySQLOrders(data.orders);
            }
        } catch (error) {
            console.error('Error fetching orders:', error);
        }
    }
    
    function displayMySQLOrders(orders) {
        const historyContainer = document.getElementById('historyList');
        if (!historyContainer) return;
        
        if (orders.length === 0) {
            historyContainer.innerHTML = '<div style="padding: 5px; color: #6c7a89;">No past orders yet. Place an order to save in database.</div>';
            return;
        }
        
        let html = '';
        orders.forEach(order => {
            const date = new Date(order.order_date).toLocaleString();
            const total = (order.price * order.quantity).toFixed(2);
            html += `
                <div class="history-item" id="order-${order.id}">
                    <div class="history-item-info">
                        <strong>🕒 ${date}</strong><br>
                        <span>🍽️ ${order.menu_item} x${order.quantity}</span><br>
                        <span>💰 ₹${total}</span>
                    </div>
                    <button class="delete-order-btn" onclick="deleteOrder(${order.id})">🗑️ Delete</button>
                </div>
            `;
        });
        historyContainer.innerHTML = html;
    }
    
    // Updated: Replaced confirm() and alert() with custom styled modals
    async function deleteOrder(orderId) {
        const isConfirmed = await showCustomConfirm("Delete Order", "Are you sure you want to permanently delete this order?", true, "🗑️");
        
        if (isConfirmed) {
            try {
                const formData = new URLSearchParams();
                formData.append('delete_id', orderId);
                
                const response = await fetch(window.location.href, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: formData
                });
                const data = await response.json();
                
                if (data.success) {
                    await showCustomAlert('Success', 'Order deleted successfully!', '✅');
                    fetchOrdersFromMySQL(); 
                } else {
                    await showCustomAlert('Error', 'Failed to delete order: ' + data.message, '❌');
                }
            } catch (error) {
                console.error('Error deleting order:', error);
                await showCustomAlert('Error', 'Error deleting order due to network issue.', '⚠️');
            }
        }
    }
    
    window.deleteOrder = deleteOrder;
    
    // Updated: Replaced confirm() and alert() with custom styled modals
    async function handlePayment() {
        if (cart.length === 0) { 
            await showCustomAlert("Cart Empty", "Your cart is empty! Please add some delicious meals first.", "🛒"); 
            return; 
        }
        
        if (!currentUser) {
            await showCustomAlert("Authentication Required", "Please login to your account first!", "🔐");
            return;
        }
        
        let totalINR = 0;
        const orderItemsDetails = [];
        let summaryText = "";
        
        for (let item of cart) {
            const meal = mealsCatalog.find(m => m.id === item.id);
            if (meal) {
                const itemTotal = meal.priceINR * item.qty;
                totalINR += itemTotal;
                orderItemsDetails.push({ id: meal.id, name: meal.name, qty: item.qty, unitPriceINR: meal.priceINR, totalItemINR: itemTotal });
                summaryText += `• ${meal.name} x${item.qty} = ₹${itemTotal.toFixed(2)}\n`;
            }
        }
        
        const confirmMsg = `Order by <strong>${currentUser.name}</strong><br><br>${summaryText.replace(/\n/g, '<br>')}<br><strong>Total: ₹${totalINR.toFixed(2)}</strong><br><br>Confirm secure payment?`;
        
        const isConfirmed = await showCustomConfirm("Confirm Payment (INR)", confirmMsg, false, "💳");
        
        if (isConfirmed) {
            let completed = 0;
            let errors = 0;
            
            for (let item of orderItemsDetails) {
                const formData = new URLSearchParams();
                formData.append('customer_name', currentUser.name);
                formData.append('email', currentUser.email);
                formData.append('menu_item', item.name);
                formData.append('price', item.unitPriceINR);
                formData.append('quantity', item.qty);
                
                fetch(window.location.href, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    completed++;
                    if (data.success) {
                        console.log('✓ Saved to MySQL:', item.name);
                    } else {
                        errors++;
                        console.error('✗ MySQL Error:', item.name, data.message);
                    }
                    
                    if (completed === orderItemsDetails.length) {
                        finalizeCheckout(errors, orderItemsDetails, totalINR);
                    }
                })
                .catch(error => {
                    completed++;
                    errors++;
                    console.error('Fetch error:', error);
                    if (completed === orderItemsDetails.length) {
                        finalizeCheckout(errors, orderItemsDetails, totalINR);
                    }
                });
            }
        }
    }

    async function finalizeCheckout(errors, orderItemsDetails, totalINR) {
        if (errors === 0) {
            await showCustomAlert("Payment Successful", `✨ Order confirmed, ${currentUser.name}! ✨\n\nAll items securely saved to database.`, "✅");
            storeOrderInLocalDB(currentUser.email, currentUser.name, orderItemsDetails, totalINR);
        } else {
            await showCustomAlert("Warning", `⚠️ Order placed but ${errors} item(s) failed to save to database. Check server logs.`, "⚠️");
        }
        cart = [];
        updateCartUI();
        updateAllQuantityDisplays();
        fetchOrdersFromMySQL();
    }
    
    function toggleAuthMode() {
        isLoginMode = !isLoginMode;
        const title = document.getElementById('formTitle');
        const actionBtn = document.getElementById('actionBtn');
        const toggleTextSpan = document.getElementById('toggleText');
        const toggleLink = document.getElementById('toggleModeLink');
        if (isLoginMode) {
            title.innerText = "Sign in to your account";
            actionBtn.innerText = "Login";
            toggleTextSpan.innerText = "Don't have an account?";
            toggleLink.innerText = "Register now";
        } else {
            title.innerText = "Create New Account";
            actionBtn.innerText = "Register";
            toggleTextSpan.innerText = "Already have an account?";
            toggleLink.innerText = "Login here";
        }
        document.getElementById('formMessage').innerText = '';
    }
    
    function handleAuthAction() {
        const name = document.getElementById('fullName').value.trim();
        const email = document.getElementById('email').value.trim();
        const pwd = document.getElementById('password').value;
        const msgDiv = document.getElementById('formMessage');
        msgDiv.innerText = '';
        if (isLoginMode) {
            const result = loginUser(email, pwd);
            if (result.success) {
                currentUser = result.user;
                document.getElementById('greetingName').innerText = currentUser.name;
                document.getElementById('loginOverlay').style.display = 'none';
                document.getElementById('mainAppContent').classList.add('visible');
                cart = [];
                updateCartUI();
                updateAllQuantityDisplays();
                fetchOrdersFromMySQL(); 
            } else {
                msgDiv.innerText = result.message;
            }
        } else {
            const regResult = registerUser(name, email, pwd);
            if (regResult.success) {
                msgDiv.style.color = "#2e7d32";
                msgDiv.innerText = regResult.message + " Please login.";
                document.getElementById('fullName').value = '';
                document.getElementById('password').value = '';
                setTimeout(() => { if (!isLoginMode) toggleAuthMode(); msgDiv.style.color = "#c0392b"; msgDiv.innerText = ""; }, 1500);
            } else {
                msgDiv.style.color = "#c0392b";
                msgDiv.innerText = regResult.message;
            }
        }
    }
    
    function logout() {
        currentUser = null;
        cart = [];
        document.getElementById('mainAppContent').classList.remove('visible');
        document.getElementById('loginOverlay').style.display = 'flex';
        document.getElementById('fullName').value = '';
        document.getElementById('email').value = '';
        document.getElementById('password').value = '';
        document.getElementById('formMessage').innerText = '';
        if (!isLoginMode) toggleAuthMode();
    }
    
    loadDatabase();
    renderMenuGrid();
    document.getElementById('actionBtn').addEventListener('click', handleAuthAction);
    document.getElementById('toggleModeLink').addEventListener('click', toggleAuthMode);
    document.getElementById('clearCartBtn').addEventListener('click', clearCart);
    document.getElementById('paymentBtn').addEventListener('click', handlePayment);
    document.getElementById('logoutHeaderBtn').addEventListener('click', logout);
    document.getElementById('mainAppContent').classList.remove('visible');
    document.getElementById('loginOverlay').style.display = 'flex';
</script>
</body>
</html>