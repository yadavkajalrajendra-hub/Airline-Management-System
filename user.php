<?php
$username = "Guest";

if(isset($_GET['name'])){
    $username = htmlspecialchars($_GET['name']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
<title>SkyWing Airlines | User Dashboard</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', 'Segoe UI', sans-serif;
    background: #0a0f1c;
    overflow-x: hidden;
    scroll-behavior: smooth;
}

/* Custom Scroll */
::-webkit-scrollbar {
    width: 6px;
}
::-webkit-scrollbar-track {
    background: #1e2a3a;
}
::-webkit-scrollbar-thumb {
    background: #ff9800;
    border-radius: 10px;
}

/* Menu Button - Modern Glass */
.menu-btn {
    position: fixed;
    top: 24px;
    left: 28px;
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(12px);
    color: white;
    padding: 12px 28px;
    border: 1px solid rgba(255,152,0,0.4);
    border-radius: 50px;
    cursor: pointer;
    z-index: 1001;
    font-weight: 700;
    font-size: 1rem;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 10px;
    letter-spacing: 0.3px;
}
.menu-btn i {
    font-size: 1.2rem;
}
.menu-btn:hover {
    background: #ff9800;
    color: #0a0f1c;
    transform: scale(0.96);
    border-color: #ff9800;
    box-shadow: 0 8px 20px rgba(255,152,0,0.3);
}

/* Sidebar - Dark Premium Style */
.sidebar {
    position: fixed;
    left: -320px;
    top: 0;
    width: 290px;
    height: 100%;
    background: linear-gradient(145deg, #0e1625 0%, #121b2f 100%);
    backdrop-filter: blur(4px);
    padding: 35px 20px 40px 24px;
    transition: left 0.35s cubic-bezier(0.2, 0.9, 0.4, 1.1);
    z-index: 1000;
    border-radius: 0 28px 28px 0;
    box-shadow: 12px 0 35px rgba(0,0,0,0.5);
    border-right: 1px solid rgba(255,152,0,0.2);
}
.sidebar.active {
    left: 0;
}
.sidebar button {
    width: 100%;
    padding: 14px 20px;
    margin: 10px 0;
    border: none;
    border-radius: 50px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    background: rgba(255,255,255,0.06);
    color: #eef2ff;
    text-align: left;
    display: flex;
    align-items: center;
    gap: 14px;
    transition: all 0.25s;
    backdrop-filter: blur(4px);
    border: 0.5px solid rgba(255,152,0,0.2);
}
.sidebar button i {
    width: 26px;
    font-size: 1.2rem;
}
.sidebar button:hover {
    background: #ff9800;
    color: #0e1625;
    transform: translateX(8px);
    border-color: transparent;
    box-shadow: 0 4px 14px rgba(255,152,0,0.3);
}

/* Hero Slider - Cinematic */
.hero {
    height: 100vh;
    position: relative;
    overflow: hidden;
}
.slide {
    position: absolute;
    width: 100%;
    height: 100%;
    background-size: cover;
    background-position: center 30%;
    opacity: 0;
    transition: opacity 1.2s ease-in-out;
    will-change: opacity;
}
.slide.active {
    opacity: 1;
}
.slide1 {
    background-image: url('https://images.unsplash.com/photo-1542296332-2e4473faf563?w=1600&q=80');
    background-size: cover;
    background-position: center 20%;
}
.slide2 {
    background-image: url('https://images.unsplash.com/photo-1436491865332-7a61a109cc05?w=1600&q=80');
    background-size: cover;
    background-position: center 35%;
}
.slide3 {
    background-image: url('https://images.unsplash.com/photo-1556388158-158ea5ccacbd?w=1600&q=80');
    background-size: cover;
    background-position: center 25%;
}
.slide::after {
    content: "";
    position: absolute;
    width: 100%;
    height: 100%;
    background: linear-gradient(125deg, rgba(0,0,0,0.7), rgba(0,0,0,0.45));
    top: 0;
    left: 0;
}

.hero-content {
    position: relative;
    z-index: 5;
    height: 100%;
    display: flex;
    justify-content: center;
    align-items: center;
    flex-direction: column;
    color: white;
    text-align: center;
    padding: 0 24px;
}
.hero-content h1 {
    font-size: clamp(2.8rem, 8vw, 5rem);
    font-weight: 800;
    background: rgba(0,0,0,0.45);
    backdrop-filter: blur(12px);
    padding: 18px 42px;
    border-radius: 100px;
    letter-spacing: -0.02em;
    border: 1px solid rgba(255,152,0,0.6);
    margin-bottom: 24px;
}
.username {
    margin-top: 15px;
    font-size: clamp(1.5rem, 5vw, 2.4rem);
    background: linear-gradient(135deg, #ff9800, #ffb347);
    padding: 12px 36px;
    border-radius: 60px;
    font-weight: 700;
    box-shadow: 0 10px 25px rgba(0,0,0,0.3);
    display: inline-flex;
    align-items: center;
    gap: 12px;
    backdrop-filter: blur(4px);
}
.username i {
    font-size: 1.6rem;
}
.hero-content p {
    margin-top: 24px;
    font-size: clamp(1.1rem, 4vw, 1.7rem);
    font-weight: 500;
    background: rgba(0,0,0,0.4);
    padding: 8px 28px;
    border-radius: 50px;
    backdrop-filter: blur(5px);
}

/* About Section - Glass Card Style */
.section {
    padding: 90px 24px;
    text-align: center;
    background: #0f1422;
    border-top: 1px solid rgba(255,152,0,0.15);
    border-bottom: 1px solid rgba(255,152,0,0.15);
}
.section h2 {
    font-size: 2.6rem;
    color: #ffb347;
    margin-bottom: 24px;
    font-weight: 800;
    letter-spacing: -0.3px;
    position: relative;
    display: inline-block;
}
.section h2:after {
    content: '';
    display: block;
    width: 90px;
    height: 4px;
    background: linear-gradient(90deg, #ff9800, #ffd966);
    margin: 14px auto 0;
    border-radius: 4px;
}
.section p {
    max-width: 880px;
    margin: 24px auto 0;
    font-size: 1.2rem;
    line-height: 1.65;
    color: #cbd5e6;
    font-weight: 400;
}

/* Services Cards - Modern Neon Touch */
.services {
    display: flex;
    justify-content: center;
    gap: 32px;
    flex-wrap: wrap;
    padding: 80px 30px;
    background: #0b1020;
}
.card {
    width: 280px;
    background: rgba(18, 28, 45, 0.9);
    backdrop-filter: blur(8px);
    padding: 38px 20px 32px;
    border-radius: 36px;
    box-shadow: 0 20px 35px -8px rgba(0,0,0,0.4);
    text-align: center;
    transition: all 0.35s ease;
    border: 1px solid rgba(255,152,0,0.25);
}
.card:hover {
    transform: translateY(-12px);
    border-color: #ff9800;
    box-shadow: 0 28px 40px -10px rgba(255,152,0,0.25);
}
.card i {
    font-size: 3.2rem;
    color: #ff9800;
    background: rgba(255,152,0,0.12);
    padding: 18px;
    border-radius: 50px;
    transition: 0.2s;
}
.card:hover i {
    background: #ff9800;
    color: #0b1020;
}
.card h3 {
    margin: 26px 0 12px;
    color: #fff2e0;
    font-size: 1.6rem;
    font-weight: 700;
}
.card p {
    color: #a0b3d9;
    font-size: 0.95rem;
    line-height: 1.5;
}

/* Extra Feature Row - Stats / Quick info (Tashi style elements) */
.stats-row {
    display: flex;
    justify-content: center;
    gap: 40px;
    flex-wrap: wrap;
    padding: 60px 20px;
    background: linear-gradient(125deg, #0c1222, #0e1628);
}
.stat-item {
    text-align: center;
    background: rgba(255,255,255,0.03);
    backdrop-filter: blur(8px);
    padding: 28px 32px;
    border-radius: 48px;
    min-width: 180px;
    border: 1px solid rgba(255,152,0,0.2);
}
.stat-item i {
    font-size: 2.8rem;
    color: #ff9800;
    margin-bottom: 12px;
}
.stat-item h3 {
    font-size: 2rem;
    color: white;
    font-weight: 800;
}
.stat-item p {
    color: #ffb55a;
    font-weight: 500;
}

/* Destination Quick Preview */
.dest-preview {
    padding: 70px 24px;
    background: #0a1020;
    text-align: center;
}
.dest-preview h2 {
    color: #ffb347;
    font-size: 2.3rem;
    margin-bottom: 45px;
}
.dest-grid {
    display: flex;
    justify-content: center;
    gap: 30px;
    flex-wrap: wrap;
}
.dest-card {
    width: 220px;
    background: rgba(25, 35, 55, 0.7);
    border-radius: 28px;
    padding: 20px 12px;
    backdrop-filter: blur(4px);
    transition: 0.3s;
    border: 1px solid rgba(255,152,0,0.2);
}
.dest-card img {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #ff9800;
    margin-bottom: 14px;
}
.dest-card h4 {
    color: white;
    font-size: 1.3rem;
    margin: 8px 0;
}
.dest-card span {
    color: #ffb347;
    font-size: 0.85rem;
}

/* Footer */
.footer {
    background: #050a15;
    padding: 40px 24px;
    text-align: center;
    color: #b8c7e7;
    font-weight: 500;
    font-size: 0.95rem;
    border-top: 1px solid rgba(255,152,0,0.2);
}
.footer i {
    margin: 0 8px;
    color: #ff9800;
}

/* Responsive */
@media (max-width: 650px) {
    .hero-content h1 {
        font-size: 2rem;
        padding: 12px 22px;
    }
    .username {
        font-size: 1.3rem;
        padding: 8px 20px;
    }
    .section h2 {
        font-size: 2rem;
    }
}
</style>
</head>
<body>

<button class="menu-btn" onclick="toggleMenu()">
    <i class="fas fa-globe-asia"></i> Menu
</button>

<div class="sidebar" id="sidebar">
    <button onclick="window.location.href='index.php'">
        <i class="fas fa-home"></i> Home
    </button>
    
    <button onclick="window.location.href='book.php'">
    <i class="fas fa-ticket-alt"></i> Booking
     </button>
    <button onclick="window.location.href='order.php'">
        <i class="fas fa-utensils">

        </i> Order Food
    </button>
    <button onclick="window.location.href='destination.php'">
        <i class="fas fa-map-marker-alt"></i>
         Destination
        </button>
    
</div>

<div class="hero">
    <div class="slide slide1 active"></div>
    <div class="slide slide2"></div>
    <div class="slide slide3"></div>
    <div class="hero-content">
        <h1>SKYWING AIRLINES</h1>
        <div class="username">
            <i class="fas fa-user-astronaut"></i> Welcome, <?php echo $username; ?> ✈
        </div>
        <p>Fly Beyond Limits | Luxury Redefined</p>
    </div>
</div>

<section class="section">
    <h2>About SkyWing Airlines</h2>
    <p>
        Experience premium travel with comfort, secure booking, and next-generation aircraft. 
        SkyWing connects 100+ destinations with unmatched hospitality, digital innovation, and sustainable aviation.
    </p>
</section>

<div class="services">
    <div class="card">
        <i class="fas fa-laptop-code"></i>
        <h3>Online Booking</h3>
        <p>Book anytime, anywhere. Instant confirmation & best prices.</p>
    </div>
    <div class="card">
        <i class="fas fa-radar"></i>
        <h3>Flight Tracking</h3>
        <p>Real-time tracking with live updates & notifications.</p>
    </div>
    <div class="card">
        <i class="fas fa-champagne-glasses"></i>
        <h3>Premium Lounge</h3>
        <p>Luxury travel experience with exclusive lounge access.</p>
    </div>
    <div class="card">
        <i class="fas fa-concierge-bell"></i>
        <h3>24/7 Concierge</h3>
        <p>Dedicated support for seamless journeys.</p>
    </div>
</div>

<!-- Tashi style extra stats / showcase -->
<div class="stats-row">
    <div class="stat-item">
        <i class="fas fa-plane-departure"></i>
        <h3>250+</h3>
        <p>Daily Flights</p>
    </div>
    <div class="stat-item">
        <i class="fas fa-globe-americas"></i>
        <h3>45+</h3>
        <p>Countries</p>
    </div>
    <div class="stat-item">
        <i class="fas fa-smile"></i>
        <h3>4.9★</h3>
        <p>Passenger Rating</p>
    </div>
</div>

<div class="dest-preview">
    <h2><i class="fas fa-map-marked-alt"></i> Top Destinations</h2>
    <div class="dest-grid">
        <div class="dest-card">
            <img src="https://images.unsplash.com/photo-1502602898657-3e91760cbb34?w=150&h=150&fit=crop" alt="Paris">
            <h4>Paris</h4>
            <span>from $299</span>
        </div>
        <div class="dest-card">
            <img src="https://images.unsplash.com/photo-1536098561742-ca998e48cbcc?w=150&h=150&fit=crop" alt="Tokyo">
            <h4>Tokyo</h4>
            <span>from $459</span>
        </div>
        <div class="dest-card">
            <img src="https://images.unsplash.com/photo-1512453979798-5ea266f8880c?w=150&h=150&fit=crop" alt="Dubai">
            <h4>Dubai</h4>
            <span>from $389</span>
        </div>
        <div class="dest-card">
            <img src="https://images.unsplash.com/photo-1485871981521-5b1fd3805eee?w=150&h=150&fit=crop" alt="NYC">
            <h4>New York</h4>
            <span>from $419</span>
        </div>
    </div>
</div>

<div class="footer">
    <i class="fas fa-wing"></i> © 2026 SkyWing Airlines | Safe • Fast • Comfortable 
    <i class="fas fa-shield-alt"></i> | 24/7 Support <i class="fas fa-phone-alt"></i> 1-888-SKY-WING
</div>

<script>
function toggleMenu() {
    document.getElementById("sidebar").classList.toggle("active");
}

// Close sidebar when clicking outside
document.addEventListener('click', function(event) {
    const sidebar = document.getElementById("sidebar");
    const menuBtn = document.querySelector('.menu-btn');
    if (!sidebar.contains(event.target) && !menuBtn.contains(event.target) && sidebar.classList.contains('active')) {
        sidebar.classList.remove('active');
    }
});

// Image Slider
let slides = document.querySelectorAll(".slide");
let current = 0;
let interval = setInterval(() => {
    slides[current].classList.remove("active");
    current = (current + 1) % slides.length;
    slides[current].classList.add("active");
}, 4800);

const heroDiv = document.querySelector('.hero');
if(heroDiv) {
    heroDiv.addEventListener('mouseenter', () => clearInterval(interval));
    heroDiv.addEventListener('mouseleave', () => {
        interval = setInterval(() => {
            slides[current].classList.remove("active");
            current = (current + 1) % slides.length;
            slides[current].classList.add("active");
        }, 4800);
    });
}
</script>
</body>
</html>