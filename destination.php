<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Epitome Earth | 20 Ultimate Destinations</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #fefcf7;
            color: #1e2a32;
            scroll-behavior: smooth;
        }

        /* luxury hero */
        .hero {
            background: linear-gradient(112deg, #0C2D3F 0%, #1A4B63 100%);
            color: white;
            padding: 4.5rem 2rem 4rem 2rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .hero::after {
            content: "✧";
            font-size: 280px;
            opacity: 0.05;
            position: absolute;
            bottom: -60px;
            right: -20px;
            font-family: monospace;
            pointer-events: none;
        }

        .hero h1 {
            font-size: 3.4rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            background: linear-gradient(135deg, #FFF5E0, #FFDEA5);
            background-clip: text;
            -webkit-background-clip: text;
            color: transparent;
            margin-bottom: 1rem;
        }

        .hero p {
            font-size: 1.2rem;
            max-width: 700px;
            margin: 0 auto;
            opacity: 0.9;
            font-weight: 400;
        }

        .hero-badge {
            display: inline-block;
            background: rgba(255, 215, 150, 0.18);
            backdrop-filter: blur(8px);
            padding: 0.5rem 1.6rem;
            border-radius: 60px;
            font-size: 0.85rem;
            font-weight: 500;
            margin-bottom: 1.5rem;
            border: 1px solid rgba(255, 210, 120, 0.5);
        }

        /* filter bar */
        .filter-bar {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 0.7rem;
            margin: 2.2rem 1.5rem 1.8rem;
        }

        .filter-btn {
            background: white;
            border: none;
            padding: 0.55rem 1.3rem;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.8rem;
            cursor: pointer;
            transition: 0.2s;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
            font-family: 'Inter', sans-serif;
            color: #1f3e48;
        }

        .filter-btn.active {
            background: #1b4f72;
            color: white;
            box-shadow: 0 8px 18px rgba(27, 79, 114, 0.25);
        }

        .filter-btn:hover {
            transform: translateY(-2px);
            background: #eef2f5;
        }

        /* destinations grid 20 cards */
        .destinations-grid {
            max-width: 1440px;
            margin: 0.5rem auto 3rem;
            padding: 0 1.5rem;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(330px, 1fr));
            gap: 2rem;
        }

        .dest-card {
            background: white;
            border-radius: 2rem;
            overflow: hidden;
            box-shadow: 0 18px 35px -12px rgba(0, 0, 0, 0.1);
            transition: all 0.35s ease;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            transform: translateY(0);
        }

        .dest-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 28px 36px -18px rgba(0, 0, 0, 0.22);
        }

        .card-img {
            height: 210px;
            background-size: cover;
            background-position: center;
            position: relative;
            transition: transform 0.4s;
        }

        .dest-card:hover .card-img {
            transform: scale(1.02);
        }

        .card-badge {
            position: absolute;
            top: 16px;
            right: 16px;
            background: rgba(0, 0, 0, 0.65);
            backdrop-filter: blur(4px);
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: 600;
            color: #FFDF9C;
            letter-spacing: 0.3px;
        }

        .card-content {
            padding: 1.4rem 1.2rem 1.5rem;
            flex: 1;
        }

        .dest-name {
            font-size: 1.45rem;
            font-weight: 800;
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 0.4rem;
        }

        .dest-country {
            font-size: 0.75rem;
            font-weight: 600;
            color: #bc6c25;
            background: #fef3e4;
            padding: 0.2rem 0.75rem;
            border-radius: 30px;
        }

        .dest-desc {
            font-size: 0.85rem;
            color: #4a5b66;
            line-height: 1.4;
            margin: 0.65rem 0 1rem;
        }

        .dest-stats {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #eef2f0;
            margin-top: 0.6rem;
            padding-top: 0.8rem;
        }

        .rating {
            background: #F4B94220;
            padding: 0.2rem 0.7rem;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.8rem;
            color: #b47c2e;
        }

        .interest {
            font-size: 0.73rem;
            background: #eef2fa;
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
            font-weight: 500;
        }

        .section-sub {
            text-align: center;
            margin-bottom: 0.2rem;
            color: #5b7e8f;
            font-weight: 500;
        }

        footer {
            background: #0f2a33;
            color: #d4e2e9;
            text-align: center;
            padding: 2rem;
            margin-top: 2rem;
            font-size: 0.85rem;
        }

        .no-results {
            text-align: center;
            grid-column: 1 / -1;
            padding: 3rem;
            font-size: 1.1rem;
            color: #6b7f8c;
        }

        @media (max-width: 680px) {
            .hero h1 { font-size: 2.2rem; }
            .destinations-grid { padding: 0 1rem; gap: 1.2rem; }
        }

        @keyframes fadeRise {
            from { opacity: 0; transform: translateY(20px);}
            to { opacity: 1; transform: translateY(0);}
        }
        .dest-card {
            animation: fadeRise 0.5s ease forwards;
        }

        .toast-message {
            position: fixed;
            bottom: 28px;
            left: 50%;
            transform: translateX(-50%);
            background: #0f2e3b;
            color: #FFE6B0;
            padding: 12px 28px;
            border-radius: 60px;
            font-weight: 600;
            z-index: 1000;
            font-size: 0.85rem;
            backdrop-filter: blur(12px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
            font-family: 'Inter', sans-serif;
            white-space: nowrap;
            pointer-events: none;
        }
    </style>
</head>
<body>

<div class="hero">
    <div class="hero-badge"><i class="fas fa-earth-asia"></i> signature nations</div>
    <h1>World's Finest<br>Destination Collection</h1>
    <p>Exactly 20 iconic countries — from urban marvels to natural wonders. Curated for explorers.</p>
</div>

<div class="filter-bar" id="filterBar">
    <button class="filter-btn active" data-filter="all">🌍 All</button>
    <button class="filter-btn" data-filter="Asia">🗾 Asia</button>
    <button class="filter-btn" data-filter="Europe">🏰 Europe</button>
    <button class="filter-btn" data-filter="North America">🌎 North America</button>
    <button class="filter-btn" data-filter="Oceania">🏝️ Oceania</button>
    <button class="filter-btn" data-filter="Middle East">🕌 Middle East</button>
    <button class="filter-btn" data-filter="South Asia">🌀 South Asia</button>
</div>

<div class="destinations-grid" id="destinationsGrid"></div>

<footer>
    <i class="fas fa-globe"></i> Epitome Earth countries, infinite stories.<br>
    ✨ Discover the world's finest destinations exactly as listed.
</footer>

<script>
    // EXCLUSIVE 20 DESTINATIONS — only the exact countries: 
    // United States, Canada, United Kingdom, Germany, France, Japan, Australia, Singapore, Switzerland, Sweden, Norway, Netherlands, New Zealand, South Korea, United Arab Emirates, India, Italy, Denmark, Finland, China.
    // Each with authentic highlight, rating and gorgeous imagery.
    const destinations = [
        { id: 1, name: "New York & Grand Canyon", country: "United States", region: "North America", desc: "Iconic skyline, national parks, cultural heartbeat of the West.", rating: "4.9 ★", interest: "Urban & Wild", img: "https://images.unsplash.com/photo-1496442226666-8d4d0e62e6e9?w=500&h=350&fit=crop" },
        { id: 2, name: "Banff & Vancouver", country: "Canada", region: "North America", desc: "Turquoise lakes, Rocky Mountains, vibrant coastal cities.", rating: "4.9 ★", interest: "Nature Escape", img: "https://images.unsplash.com/photo-1536637706725-c96e8837fdfa?w=500&h=350&fit=crop" },
        { id: 3, name: "London & Scottish Highlands", country: "United Kingdom", region: "Europe", desc: "Royal heritage, dramatic coasts, history and innovation.", rating: "4.8 ★", interest: "Culture & Castles", img: "https://images.unsplash.com/photo-1513635269975-59663e0ac1ad?w=500&h=350&fit=crop" },
        { id: 4, name: "Bavaria & Berlin", country: "Germany", region: "Europe", desc: "Fairytale castles, vibrant art scene, Rhine valley.", rating: "4.7 ★", interest: "History & Beer", img: "https://images.unsplash.com/photo-1534604973900-c43ab4c2e2cc?w=500&h=350&fit=crop" },
        { id: 5, name: "Provence & Paris", country: "France", region: "Europe", desc: "Romance, lavender fields, culinary excellence, Eiffel Tower.", rating: "4.9 ★", interest: "Art de Vivre", img: "https://images.unsplash.com/photo-1502602898657-3e91760cbb34?w=500&h=350&fit=crop" },
        { id: 6, name: "Tokyo & Kyoto", country: "Japan", region: "Asia", desc: "Ancient temples meet neon futurism, sushi & serene gardens.", rating: "4.95 ★", interest: "Tradition & Tech", img: "https://images.unsplash.com/photo-1493976040374-85c8e12f0c0e?w=500&h=350&fit=crop" },
        { id: 7, name: "Sydney & Great Barrier Reef", country: "Australia", region: "Oceania", desc: "Opera house, outback adventures, vibrant reefs.", rating: "4.85 ★", interest: "Coastal Wonders", img: "https://images.unsplash.com/photo-1506973035872-a4ec16b8e8d6?w=500&h=350&fit=crop" },
        { id: 8, name: "Marina Bay & Sentosa", country: "Singapore", region: "Asia", desc: "Ultramodern skyline, gardens by the bay, hawker paradise.", rating: "4.8 ★", interest: "City of Future", img: "https://images.unsplash.com/photo-1525625293386-3f2f426467cd?w=500&h=350&fit=crop" },
        { id: 9, name: "Swiss Alps & Lucerne", country: "Switzerland", region: "Europe", desc: "Matterhorn, scenic trains, pristine lakes & chocolate.", rating: "4.95 ★", interest: "Alpine Luxury", img: "https://images.unsplash.com/photo-1530122037265-a5f1f91d3b99?w=500&h=350&fit=crop" },
        { id: 10, name: "Stockholm & Lapland", country: "Sweden", region: "Europe", desc: "Archipelago beauty, Nordic design, northern lights.", rating: "4.7 ★", interest: "Scandi Chic", img: "https://images.unsplash.com/photo-1519074069444-1ba4c9354a6b?w=500&h=350&fit=crop" },
        { id: 11, name: "Fjords & Oslo", country: "Norway", region: "Europe", desc: "Majestic fjords, Viking heritage, midnight sun.", rating: "4.85 ★", interest: "Epic Landscapes", img: "https://images.unsplash.com/photo-1504893524553-b855bce32c4b?w=500&h=350&fit=crop" },
        { id: 12, name: "Amsterdam & Keukenhof", country: "Netherlands", region: "Europe", desc: "Canals, tulip fields, cycling culture & masterpieces.", rating: "4.75 ★", interest: "Art & Tulips", img: "https://images.unsplash.com/photo-1534351590666-13e3e96b5017?w=500&h=350&fit=crop" },
        { id: 13, name: "South Island & Rotorua", country: "New Zealand", region: "Oceania", desc: "Milford Sound, geothermal wonders, hobbiton.", rating: "4.9 ★", interest: "Adventure", img: "https://images.unsplash.com/photo-1518837695005-2083093ee35b?w=500&h=350&fit=crop" },
        { id: 14, name: "Seoul & Jeju Island", country: "South Korea", region: "Asia", desc: "K-pop, palaces, volcanic landscapes & high-tech.", rating: "4.8 ★", interest: "Dynamic Culture", img: "https://images.unsplash.com/photo-1534768654272-e97681c3b2c7?w=500&h=350&fit=crop" },
        { id: 15, name: "Dubai & Abu Dhabi", country: "United Arab Emirates", region: "Middle East", desc: "Futuristic architecture, desert safaris, luxury islands.", rating: "4.75 ★", interest: "Opulence", img: "https://images.unsplash.com/photo-1512453979798-5ea266f8880c?w=500&h=350&fit=crop" },
        { id: 16, name: "Jaipur & Kerala", country: "India", region: "South Asia", desc: "Royal palaces, backwaters, Taj Mahal nearby, spices.", rating: "4.7 ★", interest: "Colors & Spirit", img: "https://images.unsplash.com/photo-1524492412937-b28074a5d7da?w=500&h=350&fit=crop" },
        { id: 17, name: "Rome & Amalfi Coast", country: "Italy", region: "Europe", desc: "Colosseum, pasta, dramatic coastline, renaissance art.", rating: "4.9 ★", interest: "La Dolce Vita", img: "https://images.unsplash.com/photo-1516483638261-f4dbaf03663a?w=500&h=350&fit=crop" },
        { id: 18, name: "Copenhagen & Faroe Islands", country: "Denmark", region: "Europe", desc: "Hygge design, modern Nordic cuisine, dramatic cliffs.", rating: "4.7 ★", interest: "Cozy Modern", img: "https://images.unsplash.com/photo-1513622470522-26c7c8a45c6b?w=500&h=350&fit=crop" },
        { id: 19, name: "Helsinki & Lakeland", country: "Finland", region: "Europe", desc: "Sauna culture, archipelago, northern lights & glass igloos.", rating: "4.75 ★", interest: "Serene Nordic", img: "https://images.unsplash.com/photo-1517230878791-4d28214057c2?w=500&h=350&fit=crop" },
        { id: 20, name: "Shanghai & Zhangjiajie", country: "China", region: "Asia", desc: "Futuristic skyline, floating mountains, ancient Great Wall.", rating: "4.85 ★", interest: "Epic Contrast", img: "https://images.unsplash.com/photo-1508804185872-d7badad00f7d?w=500&h=350&fit=crop" }
    ];

    // region mapping for exact continents / subregions based on provided country list
    function getRegion(countryName) {
        const asiaList = ["Japan", "Singapore", "South Korea", "China"];
        const europeList = ["United Kingdom", "Germany", "France", "Switzerland", "Sweden", "Norway", "Netherlands", "Italy", "Denmark", "Finland"];
        const northAmericaList = ["United States", "Canada"];
        const oceaniaList = ["Australia", "New Zealand"];
        const middleEastList = ["United Arab Emirates"];
        const southAsiaList = ["India"];
        
        if (asiaList.includes(countryName)) return "Asia";
        if (europeList.includes(countryName)) return "Europe";
        if (northAmericaList.includes(countryName)) return "North America";
        if (oceaniaList.includes(countryName)) return "Oceania";
        if (middleEastList.includes(countryName)) return "Middle East";
        if (southAsiaList.includes(countryName)) return "South Asia";
        return "Other";
    }

    // enhance destinations with region field based on country
    destinations.forEach(d => {
        d.region = getRegion(d.country);
    });

    const gridContainer = document.getElementById('destinationsGrid');
    let activeFilter = "all";

    function renderDestinations() {
        const filtered = activeFilter === "all" 
            ? destinations 
            : destinations.filter(dest => dest.region === activeFilter);
        
        if (filtered.length === 0) {
            gridContainer.innerHTML = `<div class="no-results"><i class="fas fa-map-marked-alt"></i> No destinations match this region ✨<br> Try another breathtaking filter!</div>`;
            return;
        }

        let cardsHTML = "";
        filtered.forEach(dest => {
            cardsHTML += `
                <div class="dest-card" data-country="${dest.country}" data-region="${dest.region}">
                    <div class="card-img" style="background-image: linear-gradient(to bottom, rgba(0,0,0,0.08), rgba(0,0,0,0.2)), url('${dest.img}'); background-size: cover;">
                        <span class="card-badge"><i class="fas fa-globe"></i> ${dest.region}</span>
                    </div>
                    <div class="card-content">
                        <div class="dest-name">
                            ${dest.name}
                            <span class="dest-country"><i class="fas fa-flag-checkered"></i> ${dest.country}</span>
                        </div>
                        <div class="dest-desc">${dest.desc}</div>
                        <div class="dest-stats">
                            <span class="rating"><i class="fas fa-star" style="color: #f5b042;"></i> ${dest.rating}</span>
                            <span class="interest"><i class="fas fa-suitcase-rolling"></i> ${dest.interest}</span>
                        </div>
                    </div>
                </div>
            `;
        });
        gridContainer.innerHTML = cardsHTML;
    }

    function initFilters() {
        const btns = document.querySelectorAll('.filter-btn');
        btns.forEach(btn => {
            btn.addEventListener('click', () => {
                const filterValue = btn.getAttribute('data-filter');
                activeFilter = filterValue;
                btns.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                renderDestinations();
                document.getElementById('destinationsGrid').scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });
    }

    // show elegant toast when a card is clicked (wishlist / explore)
    function showFloatingMessage(msg) {
        const existing = document.querySelector('.toast-message');
        if(existing) existing.remove();
        const toast = document.createElement('div');
        toast.className = 'toast-message';
        toast.innerText = msg;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 1800);
    }

    // attach click event delegation for card interactions
    function attachCardInteractions() {
        document.addEventListener('click', (e) => {
            const card = e.target.closest('.dest-card');
            if (card && gridContainer.contains(card)) {
                const countryElem = card.querySelector('.dest-country');
                let countryText = "this destination";
                if (countryElem) countryText = countryElem.innerText.replace(/[🇫🇮🏰🌎]/g, '').trim();
                const destNameElem = card.querySelector('.dest-name');
                let cityText = "";
                if (destNameElem) cityText = destNameElem.childNodes[0]?.nodeValue?.trim() || "Highlight";
                showFloatingMessage(`✨ ${cityText} · ${countryText} added to your travel wishlist ✨`);
            }
        });
    }

    renderDestinations();
    initFilters();
    attachCardInteractions();
</script>
</body>
</html>