<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <meta name="description" content="Sky Wing Airline - Immersive Video Hub and Premium Virtual Flight Lounge">
    <title>Sky Wing Airline | Premium Immersive Video Hub</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=DM+Sans:wght@300;400;500;600;700&family=Bebas+Neue&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        /* ==========================================================================
           1. DESIGN SYSTEM & CSS VARIABLES
           ========================================================================== */
        :root {
            --brand-primary: #0a2f5a;
            --brand-secondary: #001220;
            --brand-accent-gold: #e6b960;
            --brand-accent-gold-hover: #ffd984;
            --brand-light-blue: #d9eaff;
            --glass-bg: rgba(6, 22, 44, 0.55);
            --glass-border: rgba(230, 185, 96, 0.25);
            --glass-border-glow: rgba(230, 185, 96, 0.45);
            --card-shadow: 0 40px 80px rgba(0, 0, 0, 0.6);
            /* FIX: Replaced generic Inter/Plus Jakarta Sans with distinctive display pairing */
            --font-display: 'DM Sans', system-ui, sans-serif;
            --font-serif: 'Cormorant Garamond', serif;
            --font-condensed: 'Bebas Neue', sans-serif;
            --transition-smooth: all 0.5s cubic-bezier(0.16, 1, 0.3, 1);
            --transition-fast: all 0.2s ease;
        }

        /* ==========================================================================
           2. GLOBAL RESET & BASE STYLES
           ========================================================================== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            user-select: none;
            -webkit-user-select: none;
        }

        html, body {
            width: 100%;
            min-height: 100vh;
            background: linear-gradient(135deg, #051329 0%, #020a14 50%, #000205 100%);
            font-family: var(--font-display);
            color: #ffffff;
            overflow-x: hidden;
            scroll-behavior: smooth;
        }

        body {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 3rem 1.5rem;
            position: relative;
        }

        /* ==========================================================================
           3. BACKGROUND VISUAL EFFECTS
           ========================================================================== */
        #ambientCanvas {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            pointer-events: none;
            opacity: 0.4;
        }

        .atmosphere-glow {
            position: fixed;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(10, 47, 90, 0.3) 0%, rgba(0,0,0,0) 70%);
            top: -200px;
            left: -200px;
            z-index: 1;
            pointer-events: none;
            animation: pulseGlow 12s ease-in-out infinite alternate;
        }

        .atmosphere-glow.right {
            top: auto;
            left: auto;
            bottom: -200px;
            right: -200px;
            background: radial-gradient(circle, rgba(230, 185, 96, 0.08) 0%, rgba(0,0,0,0) 70%);
            animation-delay: -6s;
        }

        @keyframes pulseGlow {
            0%   { transform: scale(1) translate(0, 0); opacity: 0.5; }
            100% { transform: scale(1.2) translate(50px, 50px); opacity: 0.8; }
        }

        /* ==========================================================================
           4. AIRPLANE FLYING PATH SIMULATORS
           ========================================================================== */
        .sky-corridor {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            z-index: 2;
            pointer-events: none;
            overflow: hidden;
        }

        .jetstream-cruiser {
            position: absolute;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 5px;
            opacity: 0;
            filter: drop-shadow(0 15px 15px rgba(0,0,0,0.5));
            transform-style: preserve-3d;
        }

        .jetstream-cruiser .plane-icon {
            font-size: 5.5rem;
            color: rgba(255, 255, 255, 0.85);
            text-shadow: 0 0 20px rgba(217, 234, 255, 0.4);
            transform: rotate(45deg);
        }

        .jetstream-cruiser .contrail {
            width: 4px;
            height: 150px;
            background: linear-gradient(to top, rgba(255,255,255,0.4), transparent);
            position: absolute;
            top: -140px;
            transform: rotate(-45deg);
        }

        .cruiser-alpha {
            top: 15%;
            animation: dynamicFlightRouteAlpha 24s cubic-bezier(0.35, 0.05, 0.25, 0.95) infinite;
        }
        .cruiser-beta {
            top: 50%;
            animation: dynamicFlightRouteBeta 32s cubic-bezier(0.4, 0, 0.6, 1) infinite;
            animation-delay: -10s;
        }
        .cruiser-gamma {
            top: 75%;
            animation: dynamicFlightRouteGamma 28s linear infinite;
            animation-delay: -4s;
        }

        @keyframes dynamicFlightRouteAlpha {
            0%   { transform: translate3d(-20vw, 50px, 0) scale(0.5) rotate(15deg); opacity: 0; }
            5%   { opacity: 0.7; }
            48%  { transform: translate3d(45vw, -30px, 100px) scale(0.85) rotate(5deg); opacity: 0.8; }
            52%  { transform: translate3d(52vw, -30px, 100px) scale(0.85) rotate(-5deg) scaleX(-1); opacity: 0.8; }
            95%  { opacity: 0.7; }
            100% { transform: translate3d(120vw, 120px, 0) scale(0.5) rotate(-20deg) scaleX(-1); opacity: 0; }
        }
        @keyframes dynamicFlightRouteBeta {
            0%   { transform: translate3d(120vw, 0px, 0) scale(0.4) scaleX(-1); opacity: 0; }
            8%   { opacity: 0.5; }
            90%  { opacity: 0.5; }
            100% { transform: translate3d(-20vw, -150px, 0) scale(0.7) scaleX(-1); opacity: 0; }
        }
        @keyframes dynamicFlightRouteGamma {
            0%   { transform: translate3d(-20vw, -100px, 0) scale(0.9) rotate(35deg); opacity: 0; }
            15%  { opacity: 0.6; }
            85%  { opacity: 0.6; }
            100% { transform: translate3d(120vw, -50px, 0) scale(0.6) rotate(10deg); opacity: 0; }
        }

        /* ==========================================================================
           5. MAIN CORE CONSTRUCT (Glassmorphic Terminal Card)
           ========================================================================== */
        .main-terminal-card {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 1150px;
            background: var(--glass-bg);
            /* FIX: Removed invalid cubic-bezier() from backdrop-filter */
            backdrop-filter: blur(25px);
            -webkit-backdrop-filter: blur(25px);
            border: 1px solid var(--glass-border);
            border-radius: 2.5rem;
            padding: 3.5rem;
            box-shadow: var(--card-shadow), inset 0 1px 4px rgba(255,255,255,0.15);
            transition: var(--transition-smooth);
        }

        .main-terminal-card:hover {
            border-color: var(--glass-border-glow);
            box-shadow: 0 50px 100px rgba(0, 0, 0, 0.8), 0 0 30px rgba(230, 185, 96, 0.05);
        }

        /* Top HUD Header */
        .terminal-hud {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding-bottom: 1.5rem;
            margin-bottom: 3rem;
            font-size: 0.8rem;
            letter-spacing: 2px;
            color: var(--brand-light-blue);
            text-transform: uppercase;
        }

        .hud-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .hud-item i {
            color: var(--brand-accent-gold);
        }

        /* Brand Title */
        .brand-header-group {
            text-align: center;
            margin-bottom: 3.5rem;
        }

        .brand-logo-container {
            margin-bottom: 1rem;
            display: inline-block;
        }

        .brand-logo-container i {
            font-size: 3rem;
            color: var(--brand-accent-gold);
            animation: floatLogo 4s ease-in-out infinite;
        }

        @keyframes floatLogo {
            0%, 100% { transform: translateY(0); }
            50%       { transform: translateY(-8px); }
        }

        /* FIX: Updated font to Cormorant Garamond for elegant editorial feel */
        .brand-header-group h1 {
            font-family: var(--font-condensed);
            font-size: 4.5rem;
            font-weight: 400;
            letter-spacing: 10px;
            background: linear-gradient(135deg, #ffffff 0%, #fff3d1 50%, var(--brand-accent-gold) 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            text-shadow: none;
            margin-bottom: 0.8rem;
        }

        .brand-header-group p {
            font-family: var(--font-serif);
            font-style: italic;
            color: var(--brand-light-blue);
            font-size: 1.15rem;
            font-weight: 400;
            max-width: 600px;
            margin: 0 auto;
            letter-spacing: 0.5px;
            opacity: 0.85;
        }

        /* Cabin Selector */
        .cabin-selector-wrapper {
            display: flex;
            justify-content: center;
            margin-bottom: 2.5rem;
        }

        .cabin-selector {
            background: rgba(0,0,0,0.3);
            padding: 6px;
            border-radius: 50px;
            display: flex;
            border: 1px solid rgba(255,255,255,0.05);
        }

        .cabin-tab {
            padding: 8px 24px;
            border-radius: 50px;
            font-family: var(--font-display);
            font-size: 0.8rem;
            font-weight: 600;
            letter-spacing: 1.5px;
            cursor: pointer;
            transition: var(--transition-fast);
            text-transform: uppercase;
            border: none;
            background: transparent;
            color: rgba(255,255,255,0.5);
        }

        .cabin-tab.active {
            background: var(--brand-accent-gold);
            color: var(--brand-secondary);
            box-shadow: 0 4px 15px rgba(230, 185, 96, 0.3);
        }

        /* ==========================================================================
           6. VIDEO HUB GRID
           ========================================================================== */
        .video-destination-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            margin-bottom: 4rem;
        }

        .destination-card {
            background: rgba(4, 15, 30, 0.45);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 1.5rem;
            overflow: hidden;
            cursor: pointer;
            transition: var(--transition-smooth);
            position: relative;
            display: flex;
            flex-direction: column;
            height: 380px;
        }

        .destination-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: linear-gradient(to top, rgba(1, 7, 15, 0.95) 0%, rgba(1, 7, 15, 0.4) 50%, transparent 100%);
            z-index: 2;
            pointer-events: none;
        }

        .card-media-wrapper {
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            z-index: 1;
            overflow: hidden;
        }

        .card-thumbnail-fallback {
            width: 100%; height: 100%;
            object-fit: cover;
            transform: scale(1);
            transition: var(--transition-smooth);
            filter: saturate(0.85) brightness(0.75);
        }

        .card-preview-video {
            width: 100%; height: 100%;
            object-fit: cover;
            opacity: 0;
            transition: opacity 0.4s ease;
            transform: scale(1.05);
        }

        .destination-card:hover {
            transform: translateY(-10px);
            border-color: var(--brand-accent-gold);
            box-shadow: 0 20px 40px rgba(0,0,0,0.5);
        }

        .destination-card:hover .card-thumbnail-fallback {
            transform: scale(1.1);
            filter: saturate(1.1) brightness(0.5);
        }

        .destination-card:hover .card-preview-video {
            opacity: 0.35;
        }

        .card-content-overlay {
            position: relative;
            z-index: 3;
            margin-top: auto;
            padding: 2rem;
            display: flex;
            flex-direction: column;
            height: 100%;
            justify-content: space-between;
        }

        .card-badge {
            align-self: flex-start;
            background: rgba(230, 185, 96, 0.15);
            border: 1px solid var(--brand-accent-gold);
            color: var(--brand-accent-gold);
            padding: 4px 12px;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            backdrop-filter: blur(5px);
        }

        .card-meta-title-group { margin-top: auto; }

        .card-flight-duration {
            font-size: 0.75rem;
            color: var(--brand-accent-gold);
            font-weight: 600;
            letter-spacing: 1px;
            margin-bottom: 0.4rem;
            text-transform: uppercase;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .destination-card h3 {
            font-family: var(--font-serif);
            font-size: 1.5rem;
            font-weight: 600;
            color: #ffffff;
            letter-spacing: 0.3px;
            line-height: 1.3;
        }

        .card-action-trigger {
            margin-top: 1rem;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--brand-light-blue);
            transition: var(--transition-fast);
            opacity: 0;
            transform: translateY(10px);
        }

        .destination-card:hover .card-action-trigger {
            opacity: 1;
            transform: translateY(0);
        }

        .destination-card:hover .card-action-trigger i {
            transform: translateX(4px);
            color: var(--brand-accent-gold);
        }

        .card-action-trigger i { transition: var(--transition-fast); }

        /* ==========================================================================
           7. CINEMA THEATER MODAL
           ========================================================================== */
        .video-overlay-theater {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background-color: rgba(1, 5, 12, 0.92);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            visibility: hidden;
            opacity: 0;
            transition: visibility 0.4s steps(1, start), opacity 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .video-overlay-theater.active {
            visibility: visible;
            opacity: 1;
        }

        .cinema-viewport-console {
            width: 70vw;
            max-width: 950px;
            min-width: 320px;
            background: #000000;
            border-radius: 2rem;
            overflow: hidden;
            box-shadow: 0 50px 100px rgba(0, 0, 0, 0.8), 0 0 0 1px rgba(230, 185, 96, 0.3);
            position: relative;
            transform: scale(0.9) translateY(30px);
            transition: var(--transition-smooth);
        }

        .video-overlay-theater.active .cinema-viewport-console {
            transform: scale(1) translateY(0);
        }

        .theater-screen-frame {
            position: relative;
            width: 100%;
            max-height: 50vh;
            background: #000000;
            aspect-ratio: 16 / 9;
            overflow: hidden;
        }

        .theater-screen-frame video {
            width: 100%; height: 100%;
            display: block;
            object-fit: contain;
        }

        /* Custom Video Controls */
        .custom-video-hud-controls {
            position: absolute;
            bottom: 0; left: 0;
            width: 100%;
            background: linear-gradient(to top, rgba(0,0,0,0.95) 0%, rgba(0,0,0,0.6) 70%, transparent 100%);
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 12px;
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: 5;
        }

        .theater-screen-frame:hover .custom-video-hud-controls,
        .custom-video-hud-controls:focus-within {
            opacity: 1;
        }

        .timeline-scrubber-container {
            width: 100%;
            display: flex;
            align-items: center;
        }

        .progress-bar-rail {
            width: 100%;
            height: 6px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            cursor: pointer;
            position: relative;
            transition: height 0.1s ease;
        }

        .progress-bar-rail:hover { height: 8px; }

        .progress-fill {
            height: 100%;
            width: 0%;
            background: var(--brand-accent-gold);
            border-radius: 10px;
            position: absolute;
            top: 0; left: 0;
        }

        .hud-control-buttons-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .control-cluster-left, .control-cluster-right {
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .video-hud-btn {
            background: transparent;
            border: none;
            color: #ffffff;
            font-size: 1.1rem;
            cursor: pointer;
            transition: var(--transition-fast);
            display: flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
        }

        .video-hud-btn:hover {
            color: var(--brand-accent-gold);
            transform: scale(1.1);
        }

        .time-counter-display {
            font-size: 0.8rem;
            font-family: var(--font-display);
            color: var(--brand-light-blue);
            letter-spacing: 0.5px;
        }

        .console-dashboard-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #040d1a;
            padding: 1.5rem 2rem;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            gap: 1.5rem;
            flex-wrap: wrap;
        }

        .console-meta-label-zone {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .console-meta-label-zone .exclusive-tag {
            color: var(--brand-accent-gold);
            font-weight: 700;
            font-size: 0.75rem;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        .console-meta-label-zone h4 {
            font-family: var(--font-serif);
            font-size: 1.15rem;
            font-weight: 600;
            color: #ffffff;
            letter-spacing: 0.3px;
        }

        .console-actions-zone {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        /* Buttons */
        .btn-core {
            font-family: var(--font-display);
            font-weight: 600;
            font-size: 0.85rem;
            letter-spacing: 1px;
            padding: 0.75rem 1.75rem;
            border-radius: 50px;
            cursor: pointer;
            transition: var(--transition-fast);
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-transform: uppercase;
            border: none;
        }

        .btn-danger-action {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgb(239, 68, 68);
            color: #fff;
        }

        .btn-danger-action:hover {
            background: rgb(239, 68, 68);
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.4);
        }

        .btn-luxury-action {
            background: linear-gradient(135deg, #ffffff 0%, #f4e3be 100%);
            color: var(--brand-secondary);
            box-shadow: 0 4px 15px rgba(255,255,255,0.1);
        }

        .btn-luxury-action:hover {
            background: linear-gradient(135deg, #ffffff 0%, var(--brand-accent-gold) 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(230, 185, 96, 0.25);
        }

        /* ==========================================================================
           8. FOOTER COCKPIT
           ========================================================================== */
        .terminal-navigation-cockpit {
            margin-top: 4rem;
            text-align: center;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            padding-top: 3rem;
        }

        .btn-cockpit-return {
            background: linear-gradient(135deg, #051a33 0%, #020f21 100%);
            border: 1px solid var(--glass-border);
            padding: 1.1rem 3rem;
            border-radius: 100px;
            color: var(--brand-accent-gold);
            font-family: var(--font-condensed);
            font-weight: 400;
            font-size: 1.1rem;
            letter-spacing: 3px;
            cursor: pointer;
            transition: var(--transition-smooth);
            box-shadow: 0 10px 25px rgba(0,0,0,0.4);
            display: inline-flex;
            align-items: center;
            gap: 14px;
        }

        .btn-cockpit-return:hover {
            border-color: var(--brand-accent-gold);
            color: #ffffff;
            transform: scale(0.98);
            letter-spacing: 4px;
            box-shadow: 0 15px 35px rgba(230, 185, 96, 0.15);
        }

        .btn-cockpit-return i {
            font-size: 1.1rem;
            transition: transform 0.4s ease;
        }

        .btn-cockpit-return:hover i { transform: rotate(-360deg); }

        .terminal-signature-tag {
            font-size: 0.8rem;
            color: var(--brand-light-blue);
            margin-top: 2rem;
            letter-spacing: 1px;
            opacity: 0.6;
            font-weight: 400;
        }

        /* ==========================================================================
           9. RESPONSIVE
           ========================================================================== */
        @media (max-width: 1024px) {
            .cinema-viewport-console { width: 85vw; }
            .brand-header-group h1 { font-size: 3.2rem; }
        }

        @media (max-width: 768px) {
            body { padding: 1.5rem 1rem; }
            .main-terminal-card { padding: 2rem 1.5rem; border-radius: 1.5rem; }
            .terminal-hud { display: none; }
            .brand-header-group h1 { font-size: 2.4rem; letter-spacing: 4px; }
            .brand-header-group p { font-size: 0.95rem; }
            .video-destination-grid { grid-template-columns: 1fr; gap: 1.5rem; }
            .cinema-viewport-console { width: 95vw; border-radius: 1rem; }
            .console-dashboard-footer { padding: 1rem; flex-direction: column; align-items: flex-start; }
            .console-actions-zone { width: 100%; justify-content: space-between; }
            .btn-core { padding: 0.65rem 1.25rem; font-size: 0.8rem; }
            .custom-video-hud-controls { opacity: 1; padding: 0.75rem; }
        }
    </style>
</head>
<body>

    <canvas id="ambientCanvas"></canvas>
    <div class="atmosphere-glow"></div>
    <div class="atmosphere-glow right"></div>

    <div class="sky-corridor">
        <div class="jetstream-cruiser cruiser-alpha"><span class="plane-icon">✈️</span><div class="contrail"></div></div>
        <div class="jetstream-cruiser cruiser-beta"><span class="plane-icon">🛩️</span><div class="contrail"></div></div>
        <div class="jetstream-cruiser cruiser-gamma"><span class="plane-icon">🛫</span><div class="contrail"></div></div>
    </div>

    <main class="main-terminal-card">

        <div class="terminal-hud">
            <div class="hud-item">
                <!-- FIX: Corrected broken Font Awesome class syntax (removed " : " separator throughout) -->
                <i class="fa-solid fa-plane-departure"></i>
                <span>Lounge Console: SW-7709</span>
            </div>
            <div class="hud-item">
                <i class="fa-solid fa-satellite-dish"></i>
                <span>Stream Sync: Active</span>
            </div>
            <div class="hud-item">
                <!-- FIX: Replaced non-existent "fa-cloud-sun-open" with real icon -->
                <i class="fa-solid fa-cloud-sun"></i>
                <span id="hud-telemetry-weather">Loading Telemetry...</span>
            </div>
        </div>

        <header class="brand-header-group">
            <div class="brand-logo-container">
                <!-- FIX: Replaced non-existent "fa-shield-catapult" with real icon -->
                <i class="fa-solid fa-jet-fighter-up" style="font-size:3rem; color:var(--brand-accent-gold); animation: floatLogo 4s ease-in-out infinite;"></i>
            </div>
            <h1>SKY WING AIRLINE</h1>
            <p>Immerse yourself in high-fidelity preview streams of our signature luxury routes and elite onboard experience layouts.</p>
        </header>

        <div class="cabin-selector-wrapper">
            <div class="cabin-selector" role="tablist" aria-label="Cabin Category Filters">
                <button class="cabin-tab active" data-filter="all">All Journeys</button>
                <button class="cabin-tab" data-filter="fleet">Fleet Actions</button>
                <button class="cabin-tab" data-filter="scenic">Vistas &amp; Landings</button>
                <button class="cabin-tab" data-filter="luxe">First Class Experience</button>
            </div>
        </div>

        <div class="video-destination-grid" id="destinationsContainer">

            <article class="destination-card" data-video-id="video1" data-category="fleet">
                <div class="card-media-wrapper">
                    <img src="https://images.unsplash.com/photo-1436491865332-7a61a109cc05?auto=format&fit=crop&w=600&q=80" alt="Dreamliner Takeoff" class="card-thumbnail-fallback">
                    <video class="card-preview-video" loop muted playsinline preload="none">
                        <source src="https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerBlazes.mp4" type="video/mp4">
                    </video>
                </div>
                <div class="card-content-overlay">
                    <span class="card-badge">Fleet Ops</span>
                    <div class="card-meta-title-group">
                        <div class="card-flight-duration"><i class="fa-regular fa-clock"></i> 0:15 Mins</div>
                        <h3>Dreamliner Heavy Takeoff Ascent</h3>
                        <div class="card-action-trigger">Launch Theatre View <i class="fa-solid fa-circle-play"></i></div>
                    </div>
                </div>
            </article>

            <article class="destination-card" data-video-id="video2" data-category="scenic">
                <div class="card-media-wrapper">
                    <img src="https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=600&q=80" alt="Scenic Ocean View" class="card-thumbnail-fallback">
                    <video class="card-preview-video" loop muted playsinline preload="none">
                        <source src="https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerFunflies.mp4" type="video/mp4">
                    </video>
                </div>
                <div class="card-content-overlay">
                    <span class="card-badge">Scenic Route</span>
                    <div class="card-meta-title-group">
                        <div class="card-flight-duration"><i class="fa-regular fa-clock"></i> 0:15 Mins</div>
                        <h3>Transpacific Oceanic Cruise Vista</h3>
                        <div class="card-action-trigger">Launch Theatre View <i class="fa-solid fa-circle-play"></i></div>
                    </div>
                </div>
            </article>

            <article class="destination-card" data-video-id="video3" data-category="scenic">
                <div class="card-media-wrapper">
                    <img src="https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=600&q=80" alt="Mountain Escape" class="card-thumbnail-fallback">
                    <video class="card-preview-video" loop muted playsinline preload="none">
                        <source src="https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerEscapes.mp4" type="video/mp4">
                    </video>
                </div>
                <div class="card-content-overlay">
                    <span class="card-badge">Scenic Route</span>
                    <div class="card-meta-title-group">
                        <div class="card-flight-duration"><i class="fa-regular fa-clock"></i> 0:14 Mins</div>
                        <h3>Alpine Summit Continental Flight</h3>
                        <div class="card-action-trigger">Launch Theatre View <i class="fa-solid fa-circle-play"></i></div>
                    </div>
                </div>
            </article>

            <article class="destination-card" data-video-id="video4" data-category="scenic">
                <div class="card-media-wrapper">
                    <!-- FIX: Replaced broken Google Share URL with a valid Unsplash image -->
                    <img src="https://images.unsplash.com/photo-1477959858617-67f85cf4f1df?auto=format&fit=crop&w=600&q=80" alt="Night City Landing" class="card-thumbnail-fallback">
                    <video class="card-preview-video" loop muted playsinline preload="none">
                        <source src="https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerMeltdowns.mp4" type="video/mp4">
                    </video>
                </div>
                <div class="card-content-overlay">
                    <span class="card-badge">Approach Vector</span>
                    <div class="card-meta-title-group">
                        <div class="card-flight-duration"><i class="fa-regular fa-clock"></i> 0:15 Mins</div>
                        <h3>Night City Precision Landing</h3>
                        <div class="card-action-trigger">Launch Theatre View <i class="fa-solid fa-circle-play"></i></div>
                    </div>
                </div>
            </article>

            <article class="destination-card" data-video-id="video5" data-category="luxe">
                <div class="card-media-wrapper">
                    <img src="https://images.unsplash.com/photo-1540962351504-03099e0a754b?auto=format&fit=crop&w=600&q=80" alt="First Class Experience" class="card-thumbnail-fallback">
                    <video class="card-preview-video" loop muted playsinline preload="none">
                        <source src="https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/SubaruOutbackOnStreetAndDirt.mp4" type="video/mp4">
                    </video>
                </div>
                <div class="card-content-overlay">
                    <span class="card-badge">First Class Elite</span>
                    <div class="card-meta-title-group">
                        <div class="card-flight-duration"><i class="fa-regular fa-clock"></i> 0:29 Mins</div>
                        <h3>Sky Residence Cabin Ambient Lounge</h3>
                        <div class="card-action-trigger">Launch Theatre View <i class="fa-solid fa-circle-play"></i></div>
                    </div>
                </div>
            </article>

        </div>

        <footer class="terminal-navigation-cockpit">
            <button id="masterCockpitReturnBtn" class="btn-cockpit-return" aria-label="Navigate to index.php landing console">
                <i class="fa-solid fa-compass-drafting"></i>
                <span>DISCONNECT AND RETURN TO INDEX.PHP</span>
            </button>
            <div class="terminal-signature-tag">
                &copy; 2026 Sky Wing Airline Corporation. Enterprise Avionics Entertainment Suite Ecosystem.
            </div>
        </footer>
    </main>

    <!-- Cinema Modal -->
    <div id="cinemaModalOverlay" class="video-overlay-theater" role="dialog" aria-modal="true" aria-labelledby="activeVideoTitle">
        <div class="cinema-viewport-console">

            <div class="theater-screen-frame" id="videoContainerFrame">
                <video id="masterDynamicVideoConsole" playsinline></video>

                <div class="custom-video-hud-controls">
                    <div class="timeline-scrubber-container">
                        <div class="progress-bar-rail" id="videoTimelineRail">
                            <div class="progress-fill" id="videoTimelineFill"></div>
                        </div>
                    </div>
                    <div class="hud-control-buttons-row">
                        <div class="control-cluster-left">
                            <button class="video-hud-btn" id="hudPlayPauseToggle" aria-label="Play or Pause Video">
                                <i class="fa-solid fa-pause" id="playPauseIcon"></i>
                            </button>
                            <button class="video-hud-btn" id="hudMuteToggle" aria-label="Toggle Audio State">
                                <i class="fa-solid fa-volume-high" id="volumeIcon"></i>
                            </button>
                            <div class="time-counter-display">
                                <span id="hudCurrentTime">00:00</span> / <span id="hudTotalDuration">00:00</span>
                            </div>
                        </div>
                        <div class="control-cluster-right">
                            <button class="video-hud-btn" id="hudFullscreenToggle" aria-label="Toggle Fullscreen">
                                <i class="fa-solid fa-expand"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="console-dashboard-footer">
                <div class="console-meta-label-zone">
                    <span class="exclusive-tag"><i class="fa-solid fa-crown"></i> Sky Wing Exclusive Content</span>
                    <h4 id="activeVideoTitle">Selected Journey Channel Preview</h4>
                </div>
                <div class="console-actions-zone">
                    <button id="closeTheaterConsoleBtn" class="btn-core btn-danger-action" aria-label="Close Cinema Console">
                        <i class="fa-solid fa-xmark"></i> Close Stream
                    </button>
                </div>
            </div>

        </div>
    </div>

    <script>
        (function() {
            "use strict";

            // DATA CONFIGURATION
            const SYSTEM_ROUTING_MAP = {
                video1: { url: "video/Dreamliner_Heavy_Takeoff_Ascen.mp4",             title: "Dreamliner Heavy Takeoff Ascent Stream" },
                video2: { url: "video/create_video_sky_wing_air_line.mp4",             title: "Sky Wing Transpacific Oceanic Vista" },
                video3: { url: "video/create_video_sky_wing_air_line (2).mp4",         title: "Alpine Summit Continental Flight Telemetry" },
                video4: { url: "video/not_insert_soude_create_video.mp4",              title: "Night City Precision Approach Vector" },
                video5: { url: "video/first-class-video-create-sky-w_tNp5j7iz.mp4",   title: "Sky Residence Cabin Premium Lounge Horizon Loop" }
            };

            // DOM REFERENCES
            const dom = {
                canvas:           document.getElementById('ambientCanvas'),
                weatherHUD:       document.getElementById('hud-telemetry-weather'),
                cabinTabs:        document.querySelectorAll('.cabin-tab'),
                destinationCards: document.querySelectorAll('.destination-card'),
                theaterOverlay:   document.getElementById('cinemaModalOverlay'),
                videoPlayer:      document.getElementById('masterDynamicVideoConsole'),
                videoTitle:       document.getElementById('activeVideoTitle'),
                closeConsoleBtn:  document.getElementById('closeTheaterConsoleBtn'),
                footerReturnBtn:  document.getElementById('masterCockpitReturnBtn'),
                timelineRail:     document.getElementById('videoTimelineRail'),
                timelineFill:     document.getElementById('videoTimelineFill'),
                playPauseBtn:     document.getElementById('hudPlayPauseToggle'),
                playPauseIcon:    document.getElementById('playPauseIcon'),
                muteBtn:          document.getElementById('hudMuteToggle'),
                volumeIcon:       document.getElementById('volumeIcon'),
                currentTimeTxt:   document.getElementById('hudCurrentTime'),
                totalDurationTxt: document.getElementById('hudTotalDuration'),
                fullscreenBtn:    document.getElementById('hudFullscreenToggle'),
                videoFrame:       document.getElementById('videoContainerFrame')
            };

            // TELEMETRY SIMULATOR
            function initTelemetry() {
                const presets = [
                    "London LHR: 14°C Overcast",
                    "Tokyo HND: 22°C Clear Skies",
                    "New York JFK: 18°C Stable Winds",
                    "Dubai DXB: 36°C Desert Thermals"
                ];
                dom.weatherHUD.innerText = presets[Math.floor(Math.random() * presets.length)];
            }

            // CANVAS PARTICLE ENGINE
            function initCanvas() {
                const ctx = dom.canvas.getContext('2d');
                let particles = [];

                function resize() {
                    dom.canvas.width  = window.innerWidth;
                    dom.canvas.height = window.innerHeight;
                }

                class Particle {
                    constructor() { this.reset(); }
                    reset() {
                        this.x       = Math.random() * dom.canvas.width;
                        this.y       = Math.random() * dom.canvas.height;
                        this.length  = Math.random() * 80 + 20;
                        this.speed   = Math.random() * 1.5 + 0.2;
                        this.opacity = Math.random() * 0.4 + 0.1;
                    }
                    update() {
                        this.x += this.speed;
                        if (this.x > dom.canvas.width) {
                            this.x = -this.length;
                            this.y = Math.random() * dom.canvas.height;
                        }
                    }
                    draw() {
                        ctx.beginPath();
                        ctx.strokeStyle = `rgba(217, 234, 255, ${this.opacity})`;
                        ctx.lineWidth = 1;
                        ctx.moveTo(this.x, this.y);
                        ctx.lineTo(this.x + this.length, this.y);
                        ctx.stroke();
                    }
                }

                function buildParticles() {
                    particles = [];
                    const n = Math.min(Math.floor(window.innerWidth / 20), 60);
                    for (let i = 0; i < n; i++) particles.push(new Particle());
                }

                function loop() {
                    ctx.clearRect(0, 0, dom.canvas.width, dom.canvas.height);
                    particles.forEach(p => { p.update(); p.draw(); });
                    requestAnimationFrame(loop);
                }

                window.addEventListener('resize', () => { resize(); buildParticles(); });
                resize();
                buildParticles();
                loop();
            }

            // FILTER LOGIC
            function initFilters() {
                dom.cabinTabs.forEach(tab => {
                    tab.addEventListener('click', () => {
                        dom.cabinTabs.forEach(t => t.classList.remove('active'));
                        tab.classList.add('active');
                        const filter = tab.dataset.filter;
                        dom.destinationCards.forEach(card => {
                            const match = filter === 'all' || card.dataset.category === filter;
                            card.style.display = match ? 'flex' : 'none';
                            if (match) {
                                card.style.opacity = '0';
                                setTimeout(() => {
                                    card.style.opacity = '1';
                                    card.style.transition = 'opacity 0.4s ease, transform 0.5s cubic-bezier(0.16, 1, 0.3, 1)';
                                }, 30);
                            }
                        });
                    });
                });
            }

            // HOVER VIDEO PREVIEWS
            function initHoverPreviews() {
                dom.destinationCards.forEach(card => {
                    const vid = card.querySelector('.card-preview-video');
                    if (!vid) return;
                    card.addEventListener('mouseenter', () => {
                        vid.load();
                        vid.play().catch(() => {});
                    });
                    card.addEventListener('mouseleave', () => {
                        vid.pause();
                        vid.currentTime = 0;
                    });
                });
            }

            // CUSTOM PLAYER CONTROLS
            function initPlayerControls() {
                const player = dom.videoPlayer;

                const fmt = t => {
                    const m = Math.floor(t / 60).toString().padStart(2, '0');
                    const s = Math.floor(t % 60).toString().padStart(2, '0');
                    return `${m}:${s}`;
                };

                const updateHUD = () => {
                    if (!player.duration) return;
                    dom.timelineFill.style.width = `${(player.currentTime / player.duration) * 100}%`;
                    dom.currentTimeTxt.innerText  = fmt(player.currentTime);
                    dom.totalDurationTxt.innerText = fmt(player.duration);
                };

                const togglePlay = () => {
                    if (player.paused || player.ended) {
                        player.play().catch(() => {});
                        dom.playPauseIcon.className = 'fa-solid fa-pause';
                    } else {
                        player.pause();
                        dom.playPauseIcon.className = 'fa-solid fa-play';
                    }
                };

                const toggleMute = () => {
                    player.muted = !player.muted;
                    dom.volumeIcon.className = player.muted ? 'fa-solid fa-volume-xmark' : 'fa-solid fa-volume-high';
                };

                const scrub = e => {
                    const rect = dom.timelineRail.getBoundingClientRect();
                    if (player.duration) player.currentTime = ((e.clientX - rect.left) / rect.width) * player.duration;
                };

                const toggleFS = () => {
                    if (!document.fullscreenElement) {
                        dom.videoFrame.requestFullscreen().catch(err => console.error(err));
                    } else {
                        document.exitFullscreen();
                    }
                };

                dom.playPauseBtn.addEventListener('click', togglePlay);
                player.addEventListener('click', togglePlay);
                dom.muteBtn.addEventListener('click', toggleMute);
                dom.timelineRail.addEventListener('click', scrub);
                dom.fullscreenBtn.addEventListener('click', toggleFS);
                player.addEventListener('timeupdate', updateHUD);
                player.addEventListener('loadedmetadata', updateHUD);
            }

            // THEATER OPEN / CLOSE
            function openTheater(key) {
                const cfg = SYSTEM_ROUTING_MAP[key];
                if (!cfg) return console.error('Missing config for key:', key);

                dom.videoTitle.innerText     = cfg.title;
                dom.videoPlayer.src          = cfg.url;
                dom.videoPlayer.muted        = false;
                dom.playPauseIcon.className  = 'fa-solid fa-pause';
                dom.volumeIcon.className     = 'fa-solid fa-volume-high';

                dom.videoPlayer.load();
                dom.theaterOverlay.classList.add('active');

                dom.videoPlayer.play().catch(() => {
                    dom.videoPlayer.muted = true;
                    dom.volumeIcon.className = 'fa-solid fa-volume-xmark';
                    dom.videoPlayer.play().catch(e => console.error(e));
                });
            }

            function closeTheater() {
                dom.theaterOverlay.classList.remove('active');
                dom.videoPlayer.pause();
                dom.videoPlayer.removeAttribute('src');
                dom.videoPlayer.load();
            }

            // EVENT BINDINGS
            function bindEvents() {
                dom.destinationCards.forEach(card => {
                    card.addEventListener('click', () => {
                        const key = card.dataset.videoId;
                        if (key) openTheater(key);
                    });
                });

                dom.closeConsoleBtn.addEventListener('click', closeTheater);

                dom.theaterOverlay.addEventListener('click', e => {
                    if (e.target === dom.theaterOverlay) closeTheater();
                });

                window.addEventListener('keydown', e => {
                    if (e.key === 'Escape' && dom.theaterOverlay.classList.contains('active')) closeTheater();
                });

                // FIX: Removed reference to non-existent backToIndexConsoleBtn; only bind footer btn
                dom.footerReturnBtn.addEventListener('click', () => {
                    closeTheater();
                    window.location.href = 'index.php';
                });
            }

            // BOOT
            function init() {
                initTelemetry();
                initCanvas();
                initFilters();
                initHoverPreviews();
                initPlayerControls();
                bindEvents();
                console.log('Sky Wing Aviation Core Media Framework initialized [2026].');
            }

            document.addEventListener('DOMContentLoaded', init);
        })();
    </script>
</body>
</html>