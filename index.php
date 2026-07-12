<?php
// Database configuration
$host = 'localhost';
$dbname = 'skywing_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die(json_encode(['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()]));
}

// Handle API requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['action'])) {
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    session_start();
    
    $action = $_GET['action'] ?? ($_POST['action'] ?? '');
    
    switch($action) {
        case 'register':
            $name = trim($_POST['name'] ?? '');
            $age = intval($_POST['age'] ?? 0);
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            
            if (empty($name) || empty($age) || empty($email) || empty($password)) {
                echo json_encode(['success' => false, 'message' => '❌ All fields are required']);
                exit;
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(['success' => false, 'message' => '❌ Invalid email format']);
                exit;
            }
            if (strlen($password) < 6) {
                echo json_encode(['success' => false, 'message' => '❌ Password must be at least 6 characters']);
                exit;
            }
            
            try {
                $stmt = $pdo->prepare("SELECT email FROM passenger_profiles WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    echo json_encode(['success' => false, 'message' => '❌ Email already registered!']);
                    exit;
                }
                
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("INSERT INTO passenger_profiles (full_name, age, email) VALUES (?, ?, ?)");
                $stmt->execute([$name, $age, $email]);
                $passengerId = $pdo->lastInsertId();
                
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO passenger_credentials (email, password_hash, passenger_id) VALUES (?, ?, ?)");
                $stmt->execute([$email, $passwordHash, $passengerId]);
                $pdo->commit();
                
                echo json_encode(['success' => true, 'message' => '✅ Registration successful! You can now login.']);
            } catch(Exception $e) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => '❌ Registration failed: ' . $e->getMessage()]);
            }
            exit;
            
        case 'login':
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            
            try {
                $stmt = $pdo->prepare("SELECT p.passenger_id, p.full_name, p.email, c.password_hash FROM passenger_profiles p JOIN passenger_credentials c ON p.passenger_id = c.passenger_id WHERE p.email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($user && password_verify($password, $user['password_hash'])) {
                    $_SESSION['user_id'] = $user['passenger_id'];
                    $_SESSION['user_name'] = $user['full_name'];
                    $_SESSION['user_email'] = $user['email'];
                    echo json_encode(['success' => true, 'message' => '✅ Login successful!', 'user' => ['id' => $user['passenger_id'], 'name' => $user['full_name'], 'email' => $user['email']]]);
                } else {
                    echo json_encode(['success' => false, 'message' => '❌ Invalid email or password']);
                }
            } catch(Exception $e) {
                echo json_encode(['success' => false, 'message' => '❌ Login failed']);
            }
            exit;
            
        case 'staff_login':
            $staffId = trim($_POST['staff_id'] ?? '');
            $password = $_POST['password'] ?? '';
            
            try {
                $stmt = $pdo->prepare("SELECT staff_id, staff_name, password_hash FROM staff_portal WHERE staff_id = ?");
                $stmt->execute([$staffId]);
                $staff = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($staff && $password === $staff['password_hash']) {
                    $_SESSION['staff_id'] = $staff['staff_id'];
                    $_SESSION['staff_name'] = $staff['staff_name'];
                    echo json_encode(['success' => true, 'message' => '✅ Staff login successful!', 'user' => ['id' => $staff['staff_id'], 'name' => $staff['staff_name']]]);
                } else {
                    echo json_encode(['success' => false, 'message' => '❌ Invalid Staff ID or password']);
                }
            } catch(Exception $e) {
                echo json_encode(['success' => false, 'message' => '❌ Staff login failed']);
            }
            exit;
            
        case 'get_session':
            echo json_encode(['logged_in' => isset($_SESSION['user_id']), 'user' => ['name' => $_SESSION['user_name'] ?? '']]);
            exit;
            
        case 'logout':
            session_destroy();
            echo json_encode(['success' => true]);
            exit;
            
        case 'get_user_bookings':
            if (!isset($_SESSION['user_id'])) {
                echo json_encode(['success' => false, 'message' => 'Please login first']);
                exit;
            }
            $stmt = $pdo->prepare("SELECT flight_number, source_city, destination_city, journey_date, booking_status, booked_at FROM bookings WHERE passenger_id = ? ORDER BY booked_at DESC");
            $stmt->execute([$_SESSION['user_id']]);
            echo json_encode(['success' => true, 'bookings' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            exit;
            
        case 'search_flights':
            $allFlights = [
                ['no' => 'SW-302', 'from' => 'Mumbai (BOM)', 'fromC' => 'BOM', 'fromN' => 'Mumbai', 'to' => 'Dubai (DXB)', 'toC' => 'DXB', 'toN' => 'Dubai', 'dep' => '08:30', 'arr' => '10:45', 'dur' => '3h 15m', 'cls' => 'Business', 'price' => '₹28,500', 'status' => 'Available'],
                ['no' => 'SW-410', 'from' => 'Delhi (DEL)', 'fromC' => 'DEL', 'fromN' => 'Delhi', 'to' => 'Singapore (SIN)', 'toC' => 'SIN', 'toN' => 'Singapore', 'dep' => '12:20', 'arr' => '20:35', 'dur' => '5h 15m', 'cls' => 'Economy', 'price' => '₹32,800', 'status' => 'Available'],
                ['no' => 'SW-205', 'from' => 'Bangalore (BLR)', 'fromC' => 'BLR', 'fromN' => 'Bangalore', 'to' => 'Paris (CDG)', 'toC' => 'CDG', 'toN' => 'Paris', 'dep' => '23:15', 'arr' => '06:40+1', 'dur' => '8h 55m', 'cls' => 'First Class', 'price' => '₹52,000', 'status' => 'Available'],
                ['no' => 'SW-189', 'from' => 'Mumbai (BOM)', 'fromC' => 'BOM', 'fromN' => 'Mumbai', 'to' => 'London (LHR)', 'toC' => 'LHR', 'toN' => 'London', 'dep' => '02:30', 'arr' => '07:20', 'dur' => '9h 20m', 'cls' => 'Business', 'price' => '₹68,000', 'status' => 'Available'],
                ['no' => 'SW-567', 'from' => 'Pune (PNQ)', 'fromC' => 'PNQ', 'fromN' => 'Pune', 'to' => 'New York (JFK)', 'toC' => 'JFK', 'toN' => 'New York', 'dep' => '11:00', 'arr' => '14:30', 'dur' => '15h 30m', 'cls' => 'First Class', 'price' => '₹1,35,000', 'status' => 'Available'],
                ['no' => 'SW-888', 'from' => 'Chennai (MAA)', 'fromC' => 'MAA', 'fromN' => 'Chennai', 'to' => 'Tokyo (NRT)', 'toC' => 'NRT', 'toN' => 'Tokyo', 'dep' => '20:45', 'arr' => '09:10+1', 'dur' => '7h 25m', 'cls' => 'Business', 'price' => '₹52,000', 'status' => 'Available'],
            ];
            
            $from = $_GET['from'] ?? '';
            $to = $_GET['to'] ?? '';
            $class = $_GET['class'] ?? '';
            
            $filtered = array_filter($allFlights, function($f) use ($from, $to, $class) {
                if ($from && stripos($f['from'], $from) === false) return false;
                if ($to && stripos($f['to'], $to) === false) return false;
                if ($class && $class !== 'All Classes' && stripos($f['cls'], $class) === false) return false;
                return true;
            });
            echo json_encode(['success' => true, 'flights' => array_values($filtered)]);
            exit;
            
        case 'book_flight':
            if (!isset($_SESSION['user_id'])) {
                echo json_encode(['success' => false, 'message' => '❌ Please login first to book a flight']);
                exit;
            }
            
            $flightNo = $_POST['flight_no'] ?? '';
            $source = $_POST['source'] ?? '';
            $destination = $_POST['destination'] ?? '';
            $journeyDate = $_POST['journey_date'] ?? '';
            
            if (empty($flightNo) || empty($journeyDate)) {
                echo json_encode(['success' => false, 'message' => '❌ Missing booking information']);
                exit;
            }
            
            try {
                $stmt = $pdo->prepare("INSERT INTO bookings (passenger_id, flight_number, source_city, destination_city, journey_date) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$_SESSION['user_id'], $flightNo, $source, $destination, $journeyDate]);
                echo json_encode(['success' => true, 'message' => '✅ Flight booked successfully!']);
            } catch(Exception $e) {
                echo json_encode(['success' => false, 'message' => '❌ Booking failed: ' . $e->getMessage()]);
            }
            exit;
            
        case 'get_live_flights':
            $flights = [
                ['type' => 'dep', 'flight' => 'SW-302', 'route' => 'Mumbai → Dubai', 'time' => '08:30', 'gate' => 'A12'],
                ['type' => 'dep', 'flight' => 'SW-205', 'route' => 'Bangalore → Paris', 'time' => '23:15', 'gate' => 'C04'],
                ['type' => 'arr', 'flight' => 'SW-189', 'route' => 'London → Mumbai', 'time' => '07:20', 'gate' => 'B07'],
                ['type' => 'dep', 'flight' => 'SW-410', 'route' => 'Delhi → Singapore', 'time' => '12:20', 'gate' => 'D11'],
                ['type' => 'arr', 'flight' => 'SW-888', 'route' => 'Tokyo → Chennai', 'time' => '09:10', 'gate' => 'A03'],
            ];
            echo json_encode(['success' => true, 'flights' => $flights]);
            exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SkyWing Airlines | Above the Ordinary</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,700&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;}
:root{
  --night:#05090f;
  --navy:#0b1426;
  --deep:#111d35;
  --gold:#d4a843;
  --gold2:#f0cc78;
  --goldl:rgba(212,168,67,.15);
  --sky:#4a8fe8;
  --cream:#f8f4ec;
  --offwhite:#f0ebe0;
  --white:#fff;
  --muted:rgba(255,255,255,.38);
  --muteddk:rgba(5,9,15,.45);
}
html{scroll-behavior:smooth;}
body{font-family:'Outfit',sans-serif;background:var(--night);color:var(--white);overflow-x:hidden;}

.navbar{
  position:fixed;top:0;left:0;right:0;z-index:999;
  height:70px;
  display:flex;align-items:center;justify-content:space-between;
  padding:0 2.5rem;
  background:rgba(5,9,15,0.88);
  backdrop-filter:blur(18px);
  border-bottom:1px solid rgba(212,168,67,.18);
  transition:all .3s;
}
.navbar.scrolled{background:rgba(5,9,15,.97);box-shadow:0 4px 30px rgba(0,0,0,.4);}
.logo{
  display:flex;align-items:center;gap:10px;text-decoration:none;
  font-family:'Playfair Display',serif;font-size:1.45rem;font-weight:900;
  color:var(--gold);letter-spacing:.02em;
}
.logo-icon{
  width:38px;height:38px;border-radius:50%;
  background:linear-gradient(135deg,var(--gold),var(--gold2));
  display:flex;align-items:center;justify-content:center;
  font-size:.9rem;color:var(--night);
}
.nav-buttons{
  display:flex;align-items:center;gap:16px;margin-left:auto;margin-right:auto;
}
.nav-btn-link{
  background:transparent;
  border:none;
  font-family:'Outfit',sans-serif;
  font-size:0.85rem;
  font-weight:600;
  letter-spacing:0.05em;
  text-transform:uppercase;
  color:rgba(255,255,255,0.7);
  cursor:pointer;
  padding:8px 12px;
  transition:all 0.25s;
  border-radius:6px;
}
.nav-btn-link:hover{color:var(--gold);background:rgba(212,168,67,0.1);}
.nav-btn-link.active{color:var(--gold);border-bottom:2px solid var(--gold);}
.nav-right{
  display:flex;align-items:center;gap:12px;
}
.auth-btn{
  padding:8px 18px;border-radius:6px;
  font-family:'Outfit',sans-serif;font-size:.72rem;
  font-weight:600;letter-spacing:.09em;text-transform:uppercase;
  cursor:pointer;display:flex;align-items:center;gap:7px;
  border:none;transition:all .28s;white-space:nowrap;
}
.btn-user{
  background:transparent;
  border:1px solid rgba(212,168,67,.55);
  color:var(--gold);
}
.btn-user:hover{background:var(--gold);color:var(--night);}
.btn-staff{background:var(--gold);color:var(--night);}
.btn-staff:hover{background:var(--gold2);transform:translateY(-1px);}
.btn-register{
  background:transparent;
  border:1px solid var(--sky);
  color:var(--sky);
}
.btn-register:hover{background:var(--sky);color:var(--night);}
.hero{min-height:100vh;display:flex;align-items:center;position:relative;overflow:hidden;background:var(--night);padding-top:70px;}
.hero-bg{position:absolute;inset:0;background:radial-gradient(ellipse 80% 60% at 70% 30%, rgba(74,143,232,.07) 0%, transparent 65%),radial-gradient(ellipse 60% 50% at 20% 80%, rgba(212,168,67,.06) 0%, transparent 60%);}
.stars{position:absolute;inset:0;overflow:hidden;}
.stars::before,.stars::after{content:'';position:absolute;inset:0;background-image:radial-gradient(1px 1px at 10% 15%, rgba(255,255,255,.35) 0%, transparent 100%),radial-gradient(1px 1px at 25% 45%, rgba(255,255,255,.25) 0%, transparent 100%),radial-gradient(1.5px 1.5px at 40% 70%, rgba(255,255,255,.3) 0%, transparent 100%),radial-gradient(1px 1px at 60% 20%, rgba(255,255,255,.2) 0%, transparent 100%),radial-gradient(1px 1px at 75% 55%, rgba(255,255,255,.28) 0%, transparent 100%),radial-gradient(1.5px 1.5px at 88% 35%, rgba(255,255,255,.22) 0%, transparent 100%);animation:twinkle 8s ease-in-out infinite alternate;}
.stars::after{animation-delay:4s;animation-duration:11s;}
@keyframes twinkle{0%{opacity:.4;}100%{opacity:1;}}
.plane-float{position:absolute;top:22%;right:8%;font-size:5.5rem;color:var(--gold);opacity:.06;animation:drift 10s ease-in-out infinite;}
@keyframes drift{0%,100%{transform:rotate(-8deg) translateY(0);}50%{transform:rotate(-8deg) translateY(-22px);}}
.hero-content{position:relative;z-index:2;max-width:1200px;margin:0 auto;padding:0 2.5rem;display:grid;grid-template-columns:1fr 220px;gap:3rem;align-items:center;width:100%;}
.tag{display:inline-flex;align-items:center;gap:8px;border:1px solid rgba(212,168,67,.3);background:rgba(212,168,67,.07);border-radius:100px;padding:5px 16px;font-size:.65rem;font-weight:700;letter-spacing:.25em;text-transform:uppercase;color:var(--gold);margin-bottom:1.5rem;}
.pulse{width:6px;height:6px;border-radius:50%;background:var(--gold);animation:pulse 2s infinite;}
@keyframes pulse{0%,100%{opacity:1;transform:scale(1);}50%{opacity:.3;transform:scale(.7);}}
.hero h1{font-family:'Playfair Display',serif;font-size:4.8rem;font-weight:900;line-height:1;margin-bottom:1.5rem;}
.hero h1 .line1{color:var(--white);}
.hero h1 .line2{color:transparent;-webkit-text-stroke:1.5px var(--gold);font-style:italic;display:block;}
.hero-desc{font-size:1rem;font-weight:300;line-height:1.9;color:rgba(255,255,255,.5);max-width:480px;margin-bottom:2.5rem;}
.hero-btns{display:flex;gap:12px;flex-wrap:wrap;}
.hbtn{padding:13px 28px;border-radius:8px;font-family:'Outfit',sans-serif;font-size:.8rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;cursor:pointer;display:flex;align-items:center;gap:8px;border:none;transition:all .3s;}
.hbtn-pri{background:linear-gradient(135deg,var(--gold),var(--gold2));color:var(--night);}
.hbtn-pri:hover{transform:translateY(-3px);box-shadow:0 12px 35px rgba(212,168,67,.35);}
.hbtn-sec{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.15);color:var(--white);}
.hbtn-sec:hover{border-color:var(--gold);color:var(--gold);}
.hero-kpis{display:flex;flex-direction:column;gap:12px;}
.kpi{background:rgba(255,255,255,.03);border:1px solid rgba(212,168,67,.15);border-radius:12px;padding:16px 20px;text-align:center;transition:all .3s;}
.kpi:hover{border-color:rgba(212,168,67,.4);background:rgba(212,168,67,.05);}
.kpi-n{font-family:'Playfair Display',serif;font-size:2rem;font-weight:700;color:var(--gold);line-height:1;}
.kpi-l{font-size:.6rem;letter-spacing:.2em;text-transform:uppercase;color:var(--muted);margin-top:4px;}
#flights.section{padding:0;background:var(--deep);}
.search-panel{background:var(--deep);border-top:3px solid var(--gold);padding:2.5rem 2.5rem;}
.sp-title{font-family:'Playfair Display',serif;font-size:1.5rem;color:var(--white);display:flex;align-items:center;gap:10px;margin-bottom:1.8rem;}
.sp-title i{color:var(--gold);}
.sp-title span{font-size:.7rem;letter-spacing:.18em;text-transform:uppercase;color:var(--muted);margin-left:4px;font-family:'Outfit',sans-serif;font-weight:500;}
.trip-tabs{display:flex;gap:6px;margin-bottom:1.5rem;}
.trip-tab{padding:7px 18px;border-radius:100px;font-size:.72rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;cursor:pointer;border:1px solid rgba(255,255,255,.1);background:transparent;color:rgba(255,255,255,.45);transition:all .25s;}
.trip-tab.active{background:var(--gold);border-color:var(--gold);color:var(--night);}
.search-grid{display:grid;grid-template-columns:1.4fr 1.4fr .9fr .8fr .5fr auto;gap:10px;align-items:end;}
.sg-field{display:flex;flex-direction:column;gap:5px;}
.sg-field label{font-size:.6rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:rgba(212,168,67,.7);}
.sg-field select,.sg-field input{background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:11px 14px;font-family:'Outfit',sans-serif;font-size:.87rem;color:var(--white);outline:none;transition:border .25s;width:100%;}
.sg-field select option{background:var(--navy);color:var(--white);}
.sg-field select:focus,.sg-field input:focus{border-color:var(--gold);}
.search-btn{padding:12px 26px;border-radius:8px;background:linear-gradient(135deg,var(--gold),var(--gold2));color:var(--night);border:none;font-family:'Outfit',sans-serif;font-size:.78rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;cursor:pointer;display:flex;align-items:center;gap:8px;white-space:nowrap;transition:all .3s;height:44px;}
.search-btn:hover{transform:translateY(-2px);box-shadow:0 8px 25px rgba(212,168,67,.3);}
.results-wrap{padding:0 2.5rem 2rem;background:var(--deep);display:none;}
.results-wrap.show{display:block;}
.results-hdr{display:flex;align-items:center;justify-content:space-between;padding:1.2rem 0 .8rem;border-top:1px solid rgba(255,255,255,.06);}
.results-hdr h4{font-family:'Playfair Display',serif;font-size:1.1rem;color:var(--white);}
.results-count{font-size:.7rem;background:rgba(212,168,67,.15);border:1px solid rgba(212,168,67,.3);color:var(--gold);padding:3px 12px;border-radius:100px;font-weight:600;}
.flight-card{background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.07);border-radius:12px;padding:1.2rem 1.5rem;margin-bottom:10px;display:grid;grid-template-columns:1fr auto auto auto;align-items:center;gap:1.5rem;transition:all .3s;}
.flight-card:hover{border-color:rgba(212,168,67,.3);background:rgba(212,168,67,.04);}
.fc-route{display:flex;align-items:center;gap:15px;}
.fc-city{text-align:center;}
.fc-city .code{font-family:'Playfair Display',serif;font-size:1.6rem;font-weight:700;color:var(--white);}
.fc-city .name{font-size:.62rem;color:var(--muted);margin-top:2px;}
.fc-line{flex:1;display:flex;flex-direction:column;align-items:center;gap:4px;}
.fc-line .dur{font-size:.65rem;color:var(--muted);}
.fc-line .bar{display:flex;align-items:center;gap:3px;width:80px;}
.fc-line .dot{width:6px;height:6px;border-radius:50%;background:var(--gold);flex-shrink:0;}
.fc-line .line{flex:1;height:1px;background:rgba(212,168,67,.35);}
.fc-line .plane-ico{font-size:.6rem;color:var(--gold);}
.fc-meta{text-align:center;}
.fc-meta .cls{font-size:.65rem;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);}
.fc-meta .fno{font-family:monospace;font-size:.75rem;background:rgba(255,255,255,.07);padding:2px 8px;border-radius:4px;margin-top:4px;display:inline-block;}
.fc-status span{font-size:.65rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;padding:4px 10px;border-radius:4px;}
.st-ok{background:rgba(40,167,69,.12);color:#4ade80;border:1px solid rgba(74,222,128,.2);}
.fc-price .amount{font-family:'Playfair Display',serif;font-size:1.4rem;font-weight:700;color:var(--gold);}
.book-btn{padding:9px 20px;border-radius:7px;background:var(--gold);color:var(--night);border:none;font-family:'Outfit',sans-serif;font-size:.72rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;cursor:pointer;transition:all .25s;}
.book-btn:hover{background:var(--gold2);transform:scale(1.04);}
#destinations.section{padding:5rem 2.5rem;background:var(--night);}
.sec-label{font-size:.62rem;font-weight:700;letter-spacing:.28em;text-transform:uppercase;color:var(--gold);display:block;margin-bottom:.6rem;}
.sec-title{font-family:'Playfair Display',serif;font-size:2.8rem;font-weight:900;color:var(--white);margin-bottom:2.5rem;position:relative;display:inline-block;}
.sec-title::after{content:'';position:absolute;bottom:-8px;left:0;width:50px;height:2px;background:var(--gold);}
.dest-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;}
.dest-card{border-radius:14px;overflow:hidden;position:relative;height:240px;cursor:pointer;transition:transform .35s;}
.dest-card:hover{transform:scale(1.02);}
.dest-card:first-child{grid-column:span 2;height:280px;}
.dest-bg{position:absolute;inset:0;background-size:cover;background-position:center;transition:transform .4s;}
.dest-card:hover .dest-bg{transform:scale(1.06);}
.dest-overlay{position:absolute;inset:0;background:linear-gradient(to top, rgba(5,9,15,.85) 0%, rgba(5,9,15,.1) 60%);}
.dest-info{position:absolute;bottom:0;left:0;right:0;padding:1.4rem;}
.dest-info h3{font-family:'Playfair Display',serif;font-size:1.3rem;color:var(--white);}
.dest-info p{font-size:.78rem;color:rgba(255,255,255,.55);margin-top:2px;}
.dest-price{display:inline-block;margin-top:8px;background:rgba(212,168,67,.2);border:1px solid rgba(212,168,67,.4);color:var(--gold);font-size:.68rem;font-weight:700;padding:3px 10px;border-radius:4px;letter-spacing:.06em;}
#services.section{padding:5rem 2.5rem;background:var(--navy);}
.srv-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;}
.srv-card{background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.07);border-radius:12px;padding:1.8rem 1.4rem;text-align:center;transition:all .35s;cursor:default;}
.srv-card:hover{border-color:rgba(212,168,67,.35);transform:translateY(-6px);background:rgba(212,168,67,.05);}
.srv-icon{width:56px;height:56px;border-radius:14px;background:rgba(212,168,67,.1);border:1px solid rgba(212,168,67,.25);display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;font-size:1.25rem;color:var(--gold);}
.srv-card h4{font-family:'Playfair Display',serif;font-size:1rem;color:var(--white);margin-bottom:.5rem;}
.srv-card p{font-size:.78rem;color:var(--muted);line-height:1.65;}
#contact.section{padding:5rem 2.5rem;background:var(--night);}
.contact-grid{display:grid;grid-template-columns:1fr 1fr;gap:3rem;align-items:start;}
.contact-info h2{font-family:'Playfair Display',serif;font-size:2.2rem;color:var(--white);margin-bottom:1rem;}
.contact-info p{color:var(--muted);line-height:1.8;font-size:.9rem;margin-bottom:1.5rem;}
.contact-item{display:flex;align-items:center;gap:12px;margin-bottom:1rem;}
.ci-icon{width:40px;height:40px;border-radius:9px;background:var(--goldl);border:1px solid rgba(212,168,67,.25);display:flex;align-items:center;justify-content:center;color:var(--gold);font-size:.85rem;flex-shrink:0;}
.ci-text .label{font-size:.62rem;text-transform:uppercase;letter-spacing:.15em;color:var(--muted);display:block;}
.ci-text .val{font-size:.88rem;color:var(--white);}
.contact-form{background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.08);border-radius:14px;padding:2rem;}
.cf-field{margin-bottom:1rem;}
.cf-field label{display:block;font-size:.62rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:rgba(212,168,67,.7);margin-bottom:5px;}
.cf-field input,.cf-field textarea{width:100%;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:11px 14px;font-family:'Outfit',sans-serif;font-size:.87rem;color:var(--white);outline:none;transition:border .25s;}
.cf-field textarea{height:100px;resize:vertical;}
.cf-field input:focus,.cf-field textarea:focus{border-color:var(--gold);}
.cf-submit{width:100%;padding:12px;border-radius:8px;background:linear-gradient(135deg,var(--gold),var(--gold2));color:var(--night);border:none;font-family:'Outfit',sans-serif;font-size:.8rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;cursor:pointer;transition:all .3s;}
.cf-submit:hover{transform:translateY(-2px);box-shadow:0 8px 25px rgba(212,168,67,.35);}
.live-board{padding:2rem 2.5rem;background:linear-gradient(to right,rgba(11,20,38,.98),rgba(5,9,15,.98));border-top:1px solid rgba(212,168,67,.15);border-bottom:1px solid rgba(212,168,67,.15);}
.lb-hdr{display:flex;align-items:center;gap:10px;margin-bottom:1.2rem;}
.lb-hdr h3{font-family:'Playfair Display',serif;font-size:1.2rem;color:var(--white);}
.live-dot{width:8px;height:8px;border-radius:50%;background:#f43f5e;animation:pulse 1.2s infinite;}
.lb-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:10px;}
.lb-card{background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.07);border-radius:10px;padding:1rem 1.2rem;display:flex;align-items:center;gap:12px;transition:all .25s;}
.lb-card:hover{border-color:rgba(212,168,67,.25);}
.lb-ico{width:38px;height:38px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.85rem;flex-shrink:0;}
.lb-dep{background:rgba(74,143,232,.12);color:var(--sky);}
.lb-arr{background:rgba(74,222,128,.1);color:#4ade80;}
.lb-info h5{font-size:.85rem;color:var(--white);font-weight:600;}
.lb-info p{font-size:.72rem;color:var(--muted);margin-top:2px;}
.lb-time{margin-left:auto;text-align:right;}
.lb-time .t{font-family:'Playfair Display',serif;font-size:1.2rem;color:var(--white);}
.lb-time .g{font-size:.62rem;color:var(--muted);}
footer{background:var(--night);border-top:1px solid rgba(212,168,67,.15);padding:3rem 2.5rem 1.5rem;}
.footer-grid{display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:2.5rem;margin-bottom:2rem;}
.footer-brand .flogo{font-family:'Playfair Display',serif;font-size:1.3rem;color:var(--gold);display:flex;align-items:center;gap:8px;margin-bottom:.8rem;}
.footer-brand p{font-size:.8rem;color:var(--muted);line-height:1.75;max-width:240px;}
footer h5{font-size:.65rem;font-weight:700;letter-spacing:.2em;text-transform:uppercase;color:rgba(255,255,255,.4);margin-bottom:.9rem;}
footer ul{list-style:none;}
footer ul li{margin-bottom:.5rem;}
footer ul li a{color:rgba(255,255,255,.45);text-decoration:none;font-size:.82rem;transition:color .25s;}
footer ul li a:hover{color:var(--gold);}
.footer-bottom{border-top:1px solid rgba(255,255,255,.05);padding-top:1.2rem;display:flex;align-items:center;justify-content:space-between;}
.footer-bottom p{font-size:.75rem;color:rgba(255,255,255,.25);}
.clock-strip{background:rgba(11,20,38,.95);border-bottom:1px solid rgba(212,168,67,.1);padding:.5rem 2.5rem;display:flex;align-items:center;gap:1rem;margin-top:70px;}
.cs-time{font-family:'Playfair Display',serif;font-size:1rem;color:var(--gold);}
.cs-sep{color:rgba(212,168,67,.25);}
.section-inner{max-width:1200px;margin:0 auto;}
.no-res{padding:2rem;text-align:center;color:var(--muted);font-style:italic;}
.modal-overlay{display:none;position:fixed;inset:0;z-index:3000;background:rgba(5,9,15,.92);backdrop-filter:blur(8px);align-items:center;justify-content:center;padding:1.5rem;}
.modal-overlay.open{display:flex;}
.modal-box{background:var(--navy);border-radius:16px;width:440px;max-width:100%;overflow:hidden;border:1px solid rgba(212,168,67,.2);animation:mIn .3s cubic-bezier(.34,1.56,.64,1);}
@keyframes mIn{from{transform:scale(.9) translateY(20px);opacity:0;}to{transform:scale(1) translateY(0);opacity:1;}}
.modal-head{background:linear-gradient(135deg,var(--night),var(--deep));padding:1.6rem 1.8rem;display:flex;align-items:flex-start;justify-content:space-between;border-bottom:1px solid rgba(212,168,67,.1);}
.mh-logo{font-family:'Playfair Display',serif;font-size:.85rem;color:var(--gold);display:flex;align-items:center;gap:7px;margin-bottom:.3rem;}
.mh-title{font-family:'Playfair Display',serif;font-size:1.3rem;color:var(--white);}
.modal-close{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);color:rgba(255,255,255,.4);border-radius:8px;width:32px;height:32px;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all .25s;}
.modal-close:hover{background:rgba(212,168,67,.15);color:var(--gold);}
.modal-body{padding:1.8rem;}
.modal-badge{display:inline-flex;align-items:center;gap:6px;padding:4px 12px;border-radius:100px;font-size:.63rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;margin-bottom:1rem;background:rgba(212,168,67,.12);color:var(--gold);border:1px solid rgba(212,168,67,.25);}
.mf-row{margin-bottom:1rem;}
.mf-row label{display:block;font-size:.62rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:rgba(212,168,67,.65);margin-bottom:5px;}
.mf-row input{width:100%;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:11px 14px;font-family:'Outfit',sans-serif;font-size:.87rem;color:var(--white);outline:none;}
.mf-row input:focus{border-color:var(--gold);}
.modal-submit{width:100%;margin-top:1rem;padding:12px;border-radius:8px;font-family:'Outfit',sans-serif;font-size:.8rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;cursor:pointer;border:none;transition:all .3s;background:linear-gradient(135deg,var(--gold),var(--gold2));color:var(--night);}
.modal-submit:hover{transform:translateY(-2px);box-shadow:0 8px 25px rgba(212,168,67,.35);}
.ok-msg{background:rgba(74,222,128,.08);border:1px solid rgba(74,222,128,.2);color:#86efac;padding:10px 12px;border-radius:8px;font-size:.76rem;margin-bottom:1rem;text-align:center;}
.err-msg{background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.25);color:#fca5a5;padding:10px 12px;border-radius:8px;font-size:.76rem;margin-bottom:1rem;text-align:center;display:none;}
</style>
</head>
<body>
<nav class="navbar" id="navbar">
  <a class="logo" href="#"><div class="logo-icon"><i class="fa-solid fa-plane"></i></div> SkyWing</a>
  <div class="nav-buttons">
    <button class="nav-btn-link" data-page="home">Home</button>
    <button class="nav-btn-link" data-page="flights">Flights</button>
    <button class="nav-btn-link" data-page="destinations">Destinations</button>
    <button class="nav-btn-link" data-page="services">Services</button>
    <button class="nav-btn-link" data-page="contact">Contact</button>
  </div>
  <div class="nav-right" id="navRight">
    <button class="auth-btn btn-user" onclick="openModal('userLoginModal')"><i class="fa-regular fa-user"></i> User Login</button>
    <button class="auth-btn btn-register" onclick="openModal('registerModal')"><i class="fa-solid fa-user-plus"></i> Register</button>
    <button class="auth-btn btn-staff" onclick="openModal('staffModal')"><i class="fa-solid fa-id-badge"></i> Staff</button>
  </div>
</nav>
<div class="clock-strip"><i class="fa-solid fa-satellite-dish" style="color:var(--gold);"></i><span class="cs-time" id="clock-ist">--:-- IST</span><span class="cs-sep">|</span><span style="font-size:.72rem;color:var(--muted);">Live Flight Status</span><span style="margin-left:auto;font-size:.65rem;">Mumbai Hub</span></div>

<section id="home" class="section"><div class="hero"><div class="hero-bg"></div><div class="stars"></div><div class="plane-float"><i class="fa-solid fa-plane-departure"></i></div><div class="hero-content"><div><div class="tag"><span class="pulse"></span> Premium Airline Experience</div><h1><span class="line1">Journey</span><em class="line2">Beyond Clouds</em></h1><p class="hero-desc">Where every seat is a throne and every mile a memory. SkyWing delivers unparalleled luxury.</p><div class="hero-btns"><button class="hbtn hbtn-pri" onclick="scrollToFlights()"><i class="fa-solid fa-magnifying-glass"></i> Search Flights</button>
<button class="hbtn hbtn-sec" onclick="window.location.href='video.php'"><i class="fa-solid fa-circle-play"></i> Watch Story</button></div></div><div class="hero-kpis"><div class="kpi"><div class="kpi-n">120+</div><div class="kpi-l">Destinations</div></div><div class="kpi"><div class="kpi-n">98%</div><div class="kpi-l">On-Time</div></div><div class="kpi"><div class="kpi-n">4.9★</div><div class="kpi-l">Rating</div></div><div class="kpi"><div class="kpi-n" id="hero-clock">--:--</div><div class="kpi-l">IST Now</div></div></div></div></div></section>

<section id="flights" class="section">
  <div class="search-panel">
    <div class="sp-title"><i class="fa-solid fa-magnifying-glass-location"></i> Search Flights<span>Find your perfect journey</span></div>
    <div class="trip-tabs"><button class="trip-tab active">One Way</button><button class="trip-tab">Round Trip</button><button class="trip-tab">Multi-City</button></div>
    <div class="search-grid">
      <div class="sg-field"><label><i class="fa-solid fa-plane-departure"></i> From</label><select id="sf-from"><option value="">Any Origin</option><option value="Mumbai (BOM)">Mumbai (BOM)</option><option value="Delhi (DEL)">Delhi (DEL)</option><option value="Bangalore (BLR)">Bangalore (BLR)</option><option value="Pune (PNQ)">Pune (PNQ)</option><option value="Chennai (MAA)">Chennai (MAA)</option></select></div>
      <div class="sg-field"><label><i class="fa-solid fa-plane-arrival"></i> To</label><select id="sf-to"><option value="">Any Destination</option><option value="Dubai (DXB)">Dubai (DXB)</option><option value="Paris (CDG)">Paris (CDG)</option><option value="Tokyo (NRT)">Tokyo (NRT)</option><option value="New York (JFK)">New York (JFK)</option><option value="Singapore (SIN)">Singapore (SIN)</option><option value="London (LHR)">London (LHR)</option></select></div>
      <div class="sg-field"><label><i class="fa-regular fa-calendar"></i> Date</label><input type="date" id="sf-date"></div>
      <div class="sg-field"><label><i class="fa-solid fa-chair"></i> Class</label><select id="sf-class"><option value="">All Classes</option><option>Economy</option><option>Business</option><option>First Class</option></select></div>
      <div class="sg-field"><label><i class="fa-solid fa-users"></i> Pax</label><input type="number" id="sf-pax" value="1" min="1" max="9"></div>
      <button class="search-btn" onclick="doSearch()"><i class="fa-solid fa-search"></i> Search</button>
    </div>
  </div>
  <div class="results-wrap" id="results-wrap">
    <div class="results-hdr"><h4>Available Flights</h4><span class="results-count" id="res-count"></span></div>
    <div id="res-body"></div>
  </div>
  <div class="live-board">
    <div class="lb-hdr"><span class="live-dot"></span><h3>Live Departures & Arrivals</h3></div>
    <div class="lb-grid" id="lb-grid"></div>
  </div>
</section>

<section id="destinations" class="section"><div class="section-inner"><span class="sec-label">Where We Fly</span><h2 class="sec-title">Top Destinations</h2><div class="dest-grid"><div class="dest-card"><div class="dest-bg" style="background:linear-gradient(140deg,#1a3a6b 0%,#0d1a33 40%,#c9a84c 100%);"></div><div class="dest-overlay"></div><div class="dest-info"><h3>Paris, France</h3><p>The city of light awaits</p><span class="dest-price">from ₹45,200</span></div></div><div class="dest-card"><div class="dest-bg" style="background:linear-gradient(140deg,#c9a84c 0%,#8c3a0f 100%);"></div><div class="dest-overlay"></div><div class="dest-info"><h3>Dubai, UAE</h3><p>Luxury in the desert</p><span class="dest-price">from ₹28,500</span></div></div><div class="dest-card"><div class="dest-bg" style="background:linear-gradient(140deg,#1a5a40 0%,#0d4a7a 100%);"></div><div class="dest-overlay"></div><div class="dest-info"><h3>Tokyo, Japan</h3><p>Where tradition meets future</p><span class="dest-price">from ₹52,000</span></div></div><div class="dest-card"><div class="dest-bg" style="background:linear-gradient(140deg,#2d1a5a 0%,#1a4ea0 100%);"></div><div class="dest-overlay"></div><div class="dest-info"><h3>New York, USA</h3><p>The city that never sleeps</p><span class="dest-price">from ₹68,000</span></div></div><div class="dest-card"><div class="dest-bg" style="background:linear-gradient(140deg,#0a4a2a 0%,#1a3a6b 100%);"></div><div class="dest-overlay"></div><div class="dest-info"><h3>Singapore</h3><p>Asia's garden city</p><span class="dest-price">from ₹32,800</span></div></div></div></div></section>

<section id="services" class="section"><div class="section-inner"><span class="sec-label">What We Offer</span><h2 class="sec-title" style="color:var(--white);">Premium Services</h2><div class="srv-grid"><div class="srv-card"><div class="srv-icon"><i class="fa-solid fa-champagne-glasses"></i></div><h4>Fine Dining</h4><p>Michelin-inspired cuisine crafted by world-class chefs at 35,000 feet.</p></div><div class="srv-card"><div class="srv-icon"><i class="fa-solid fa-bed"></i></div><h4>Lie-Flat Suites</h4><p>Private suites with 180° flat beds for the ultimate comfort on long hauls.</p></div><div class="srv-card"><div class="srv-icon"><i class="fa-solid fa-wifi"></i></div><h4>High-Speed Wi-Fi</h4><p>Stay connected with industry-leading inflight broadband connectivity.</p></div><div class="srv-card"><div class="srv-icon"><i class="fa-solid fa-suitcase-rolling"></i></div><h4>Priority Baggage</h4><p>First off the belt, every time — guaranteed priority baggage handling.</p></div><div class="srv-card"><div class="srv-icon"><i class="fa-solid fa-spa"></i></div><h4>Lounge Access</h4><p>Exclusive SkyWing lounges in 40+ airports worldwide.</p></div><div class="srv-card"><div class="srv-icon"><i class="fa-solid fa-shield-halved"></i></div><h4>Travel Insurance</h4><p>Comprehensive coverage for every journey, every passenger.</p></div></div></div></section>

<section id="contact" class="section"><div class="section-inner"><span class="sec-label">Get In Touch</span><div class="contact-grid"><div class="contact-info"><h2 class="sec-title">We're Here For You</h2><p>Our support team is available 24/7.</p><div class="contact-item"><div class="ci-icon"><i class="fa-solid fa-phone"></i></div><div class="ci-text"><span class="label">Helpline</span><span class="val">1800-SKY-WING</span></div></div></div><div class="contact-form"><div class="mf-row"><label>Your Name</label><input type="text" id="contactName" placeholder="Your name"></div><div class="mf-row"><label>Email</label><input type="email" id="contactEmail" placeholder="your@email.com"></div><div class="mf-row"><label>Message</label><textarea id="contactMsg" placeholder="How can we help?"></textarea></div><button class="cf-submit" onclick="sendMessage()">Send Message</button></div></div></div></section>

<footer><div class="footer-grid"><div class="footer-brand"><div class="flogo"><i class="fa-solid fa-plane"></i> SkyWing Airlines</div><p>Redefining air travel with luxury across 120+ destinations.</p></div><div><h5>Fly With Us</h5><ul><li><a href="#" onclick="scrollToFlights();return false;">Book a Flight</a></li><li><a href="#">Manage Booking</a></li></ul></div><div><h5>Company</h5><ul><li><a href="#">About SkyWing</a></li><li><a href="#">Careers</a></li></ul></div><div><h5>Support</h5><ul><li><a href="#">Help Centre</a></li><li><a href="#">Contact Us</a></li></ul></div></div><div class="footer-bottom"><p>© 2026 SkyWing Airlines. All rights reserved.</p><p style="font-size:.7rem;">Above the Ordinary.</p></div></footer>

<!-- MODALS -->
<div class="modal-overlay" id="registerModal" onclick="bgClose(event,'registerModal')"><div class="modal-box"><div class="modal-head"><div><div class="mh-logo"><i class="fa-solid fa-plane"></i> SkyWing</div><div class="mh-title">Create Account</div></div><button class="modal-close" onclick="closeModal('registerModal')"><i class="fa-solid fa-xmark"></i></button></div><div class="modal-body"><div class="modal-badge"><i class="fa-solid fa-user-plus"></i> Passenger Registration</div><div id="regSuccessMsg" class="ok-msg" style="display:none;"></div><div id="regErrMsg" class="err-msg"></div><div class="mf-row"><label>Full Name</label><input type="text" id="regFullName" placeholder="Enter your full name"></div><div class="mf-row"><label>Age</label><input type="number" id="regAge" placeholder="Age (e.g., 28)"></div><div class="mf-row"><label>Email</label><input type="email" id="regEmailId" placeholder="you@example.com"></div><div class="mf-row"><label>Password</label><input type="password" id="regPassword" placeholder="Min. 6 characters"></div><button class="modal-submit" onclick="handleRegistration()"><i class="fa-solid fa-check-circle"></i> Register Now</button></div></div></div></div>

<div class="modal-overlay" id="userLoginModal" onclick="bgClose(event,'userLoginModal')">
    <div class="modal-box"><div class="modal-head">
        <div><div class="mh-logo"><i class="fa-solid fa-plane"></i>
         SkyWing</div>
         <div class="mh-title">Passenger Login</div></div>
         <button class="modal-close" onclick="closeModal('userLoginModal')">
            <i class="fa-solid fa-xmark"></i>
        </button></div><div class="modal-body">
            <div class="modal-badge"><i class="fa-solid fa-ticket"></i> Sign In</div><div id="loginErrMsg" class="err-msg"></div><div class="mf-row"><label>Email</label><input type="email" id="loginEmailInput" placeholder="you@example.com">
</div>
<div class="mf-row">
    <label>Password</label>
    <input type="password" id="loginPassInput" placeholder="••••••••">
</div><button class="modal-submit" onclick="handleLogin()">Login</button></div></div></div></div>

<div class="modal-overlay" id="staffModal" onclick="bgClose(event,'staffModal')"><div class="modal-box"><div class="modal-head"><div><div class="mh-logo"><i class="fa-solid fa-plane"></i> SkyWing</div><div class="mh-title">Staff Login</div></div><button class="modal-close" onclick="closeModal('staffModal')"><i class="fa-solid fa-xmark"></i></button></div><div class="modal-body"><div class="modal-badge"><i class="fa-solid fa-id-badge"></i> Secure Portal</div><div id="staffErrMsg" class="err-msg"></div><div class="mf-row"><label>Staff ID</label><input type="text" id="staffIdInput" placeholder="e.g., SKYWING-STF01"></div><div class="mf-row"><label>Password</label><input type="password" id="staffPassInput" placeholder="Enter password"></div><button class="modal-submit" onclick="handleStaffLogin()">Login</button></div></div></div></div>

<div class="modal-overlay" id="bookingsModal" onclick="bgClose(event,'bookingsModal')"><div class="modal-box" style="width:700px;"><div class="modal-head"><div><div class="mh-logo"><i class="fa-solid fa-plane"></i> SkyWing</div><div class="mh-title">My Bookings</div></div><button class="modal-close" onclick="closeModal('bookingsModal')"><i class="fa-solid fa-xmark"></i></button></div><div class="modal-body" id="bookingsList"></div></div></div></div>

<script>
let currentUser = null;

function checkSession() {
    fetch(window.location.href + '?action=get_session')
        .then(res => res.json())
        .then(data => { if (data.logged_in) { currentUser = data.user; updateNavForLoggedInUser(); } });
}

function updateNavForLoggedInUser() {
    const navRight = document.getElementById('navRight');
    if (currentUser) {
        navRight.innerHTML = `<div style="display:flex;align-items:center;gap:10px;"><span style="color:var(--gold);"><i class="fa-regular fa-user"></i> ${currentUser.name}</span><button class="auth-btn btn-user" onclick="viewMyBookings()"><i class="fa-solid fa-ticket"></i> My Bookings</button><button class="auth-btn btn-staff" onclick="logout()"><i class="fa-solid fa-sign-out-alt"></i> Logout</button></div>`;
    }
}

function logout() {
    fetch(window.location.href + '?action=logout').then(() => { location.reload(); });
}

function handleRegistration() {
    const name = document.getElementById('regFullName').value.trim();
    const age = document.getElementById('regAge').value.trim();
    const email = document.getElementById('regEmailId').value.trim();
    const password = document.getElementById('regPassword').value;
    const errDiv = document.getElementById('regErrMsg');
    const successDiv = document.getElementById('regSuccessMsg');
    
    errDiv.style.display = 'none';
    successDiv.style.display = 'none';
    
    if (!name || !age || !email || !password) {
        errDiv.innerHTML = '❌ All fields required'; errDiv.style.display = 'block'; return;
    }
    if (password.length < 6) {
        errDiv.innerHTML = '❌ Password must be at least 6 characters'; errDiv.style.display = 'block'; return;
    }
    
    const formData = new FormData();
    formData.append('action', 'register');
    formData.append('name', name);
    formData.append('age', age);
    formData.append('email', email);
    formData.append('password', password);
    
    fetch(window.location.href, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                successDiv.innerHTML = data.message;
                successDiv.style.display = 'block';
                setTimeout(() => {
                    closeModal('registerModal');
                    document.getElementById('regFullName').value = '';
                    document.getElementById('regAge').value = '';
                    document.getElementById('regEmailId').value = '';
                    document.getElementById('regPassword').value = '';
                    successDiv.style.display = 'none';
                }, 2000);
            } else {
                errDiv.innerHTML = data.message;
                errDiv.style.display = 'block';
            }
        });
}

function handleLogin() {
    const email = document.getElementById('loginEmailInput').value.trim();
    const password = document.getElementById('loginPassInput').value;
    const errDiv = document.getElementById('loginErrMsg');

    errDiv.style.display = 'none';

    if (!email || !password) {
        errDiv.innerHTML = "❌ Email and Password required";
        errDiv.style.display = "block";
        return;
    }

    const formData = new FormData();
    formData.append("action", "login");
    formData.append("email", email);
    formData.append("password", password);

    fetch(window.location.href, {
        method: "POST",
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if(data.success){
            // Redirect to user.php with name parameter
            window.location.href = "user.php?name=" + encodeURIComponent(data.user.name);
        } else {
            errDiv.innerHTML = data.message;
            errDiv.style.display = "block";
        }
    })
    .catch(err=>{
        console.log(err);
        errDiv.innerHTML = "❌ Login failed. Please try again.";
        errDiv.style.display = "block";
    });
}
function handleStaffLogin() {
    const staffId = document.getElementById('staffIdInput').value.trim();
    const password = document.getElementById('staffPassInput').value;
    const errDiv = document.getElementById('staffErrMsg');

    errDiv.style.display = 'none';

    if (!staffId || !password) {
        errDiv.innerHTML = '❌ Staff ID and password required';
        errDiv.style.display = 'block';
        return;
    }

    const formData = new FormData();
    formData.append('action', 'staff_login');
    formData.append('staff_id', staffId);
    formData.append('password', password);

    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {

        if (data.success) {

            showToast('✅ Login Successful');

            // redirect to staff page
            window.location.href = "staff.php";

        } else {

            errDiv.innerHTML = data.message;
            errDiv.style.display = 'block';

        }

    });
}
/*function viewMyBookings() {
    //if (!currentUser) { openModal('userLoginModal'); return; }
    
    //fetch(window.location.href + '?action=get_user_bookings')
      //  .then(res => res.json())
      //  .then(data => {
            const bookingsDiv = document.getElementById('bookingsList');
            if (data.success && data.bookings.length > 0) {
                bookingsDiv.innerHTML = data.bookings.map(b => `<div style="background:rgba(255,255,255,.05);border-radius:8px;padding:12px;margin-bottom:10px;"><div style="display:flex;justify-content:space-between;"><strong>${b.flight_number}</strong><span style="color:var(--gold);">${b.booking_status}</span></div><div>${b.source_city} → ${b.destination_city}</div><div style="font-size:0.7rem;color:var(--muted);">Date: ${b.journey_date}</div></div>`).join('');
            } else {
                bookingsDiv.innerHTML = '<div style="text-align:center;padding:20px;">No bookings found.</div>';
            }
            openModal('bookingsModal');
        });
}*/

function doSearch() {
    const from = document.getElementById('sf-from').value;
    const to = document.getElementById('sf-to').value;
    const classType = document.getElementById('sf-class').value;
    
    let url = window.location.href + '?action=search_flights';
    if (from) url += '&from=' + encodeURIComponent(from);
    if (to) url += '&to=' + encodeURIComponent(to);
    if (classType && classType !== 'All Classes') url += '&class=' + encodeURIComponent(classType);
    
    fetch(url).then(res => res.json()).then(data => {
        const wrap = document.getElementById('results-wrap');
        const body = document.getElementById('res-body');
        wrap.classList.add('show');
        document.getElementById('res-count').textContent = data.flights.length + ' flight' + (data.flights.length !== 1 ? 's' : '');
        
        if (!data.flights.length) {
            body.innerHTML = '<div class="no-res">No flights found.</div>';
            return;
        }
        
        body.innerHTML = data.flights.map(f => `
            <div class="flight-card">
                <div class="fc-route">
                    <div class="fc-city"><div class="code">${f.fromC}</div><div class="name">${f.fromN}</div><div>${f.dep}</div></div>
                    <div class="fc-line"><div class="dur">${f.dur}</div><div class="bar"><div class="dot"></div><div class="line"></div><div class="plane-ico"><i class="fa-solid fa-plane"></i></div><div class="line"></div><div class="dot"></div></div></div>
                    <div class="fc-city"><div class="code">${f.toC}</div><div class="name">${f.toN}</div><div>${f.arr}</div></div>
                </div>
                <div class="fc-meta"><div class="cls">${f.cls}</div><div class="fno">${f.no}</div></div>
                <div class="fc-status"><span class="st-ok">${f.status}</span></div>
                <div><div class="fc-price"><div class="amount">${f.price}</div></div><button class="book-btn" onclick="bookFlight('${f.no}', '${f.from}', '${f.to}')">Book</button></div>
            </div>
        `).join('');
    });
}

/*function bookFlight(flightNo, source, destination) {
    if (!currentUser) { openModal('userLoginModal'); return; }
    
    const journeyDate = document.getElementById('sf-date').value;
    if (!journeyDate) { showToast('Please select a travel date'); return; }
    
    const formData = new FormData();
    formData.append('action', 'book_flight');
    formData.append('flight_no', flightNo);
    formData.append('source', source);
    formData.append('destination', destination);
    formData.append('journey_date', journeyDate);
    
    fetch(window.location.href, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => showToast(data.message));
}
*/
function loadLiveFlights() {
    fetch(window.location.href + '?action=get_live_flights')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                document.getElementById('lb-grid').innerHTML = data.flights.map(f => `
                    <div class="lb-card">
                        <div class="lb-ico ${f.type === 'dep' ? 'lb-dep' : 'lb-arr'}"><i class="fa-solid fa-plane-${f.type === 'dep' ? 'departure' : 'arrival'}"></i></div>
                        <div class="lb-info"><h5>${f.flight}</h5><p>${f.route}</p></div>
                        <div class="lb-time"><div class="t">${f.time}</div><div class="g">Gate ${f.gate}</div></div>
                    </div>
                `).join('');
            }
        });
}

function sendMessage() {
    const name = document.getElementById('contactName').value;
    const email = document.getElementById('contactEmail').value;
    const message = document.getElementById('contactMsg').value;
    if (!name || !email || !message) { showToast('Please fill all fields'); return; }
    showToast('Message sent! We\'ll get back to you soon.');
    document.getElementById('contactName').value = '';
    document.getElementById('contactEmail').value = '';
    document.getElementById('contactMsg').value = '';
}

function showToast(msg) {
    const toast = document.createElement('div');
    toast.style.position = 'fixed';
    toast.style.bottom = '20px';
    toast.style.right = '20px';
    toast.style.background = 'rgba(212,168,67,0.9)';
    toast.style.color = '#05090f';
    toast.style.padding = '12px 24px';
    toast.style.borderRadius = '8px';
    toast.style.fontWeight = 'bold';
    toast.style.zIndex = '9999';
    toast.innerHTML = msg;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}

document.querySelectorAll('.nav-btn-link').forEach(btn => {
    btn.addEventListener('click', () => {
        const page = btn.getAttribute('data-page');
        document.getElementById(page).scrollIntoView({ behavior: 'smooth' });
        document.querySelectorAll('.nav-btn-link').forEach(l => l.classList.remove('active'));
        btn.classList.add('active');
    });
});

function scrollToFlights() { document.getElementById('flights').scrollIntoView({ behavior: 'smooth' }); }
window.addEventListener('scroll', () => { document.getElementById('navbar').classList.toggle('scrolled', window.scrollY > 20); });

function updateClock() {
    const now = new Date();
    const h = String(now.getHours()).padStart(2, '0');
    const m = String(now.getMinutes()).padStart(2, '0');
    const s = String(now.getSeconds()).padStart(2, '0');
    document.getElementById('hero-clock').textContent = `${h}:${m}`;
    document.getElementById('clock-ist').textContent = `${h}:${m}:${s} IST`;
}

function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
function bgClose(e, id) { if (e.target === document.getElementById(id)) closeModal(id); }

document.querySelectorAll('.trip-tab').forEach(t => {
    t.addEventListener('click', function() {
        document.querySelectorAll('.trip-tab').forEach(x => x.classList.remove('active'));
        this.classList.add('active');
    });
});

updateClock();
setInterval(updateClock, 1000);
loadLiveFlights();
checkSession();
</script>
</body>
</html>