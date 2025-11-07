<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SDA Ambolakandrina – Inscriptions 2026</title>
    <link rel="icon" href="data:,">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #0a4d8f 0%, #1e5a9e 25%, #2e8fbd 50%, #00b4d8 75%, #00d9ff 100%);
            min-height: 100vh;
            overflow-x: hidden;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background: 
                radial-gradient(circle at 20% 50%, rgba(0, 180, 216, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(14, 165, 233, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 40% 20%, rgba(59, 130, 246, 0.2) 0%, transparent 50%);
            animation: gradientMove 15s ease infinite;
            z-index: 0;
        }

        @keyframes gradientMove {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.8; transform: scale(1.1); }
        }

        .nav {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1000;
            padding: 1rem 2.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 3rem;
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(30px) saturate(180%);
            border-radius: 50px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            box-shadow: 
                0 8px 32px rgba(0, 0, 0, 0.1),
                inset 0 1px 0 rgba(255, 255, 255, 0.2);
            animation: navFloat 3s ease-in-out infinite;
            min-width: 320px;
        }

        @keyframes navFloat {
            0%, 100% { transform: translateX(-50%) translateY(0); }
            50% { transform: translateX(-50%) translateY(-5px); }
        }

        .logo {
            font-size: 1.2rem;
            font-weight: 700;
            color: white;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
            letter-spacing: 0.5px;
        }

        .nav a {
            color: rgba(255, 255, 255, 0.95);
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            font-weight: 500;
            font-size: 0.95rem;
            position: relative;
            overflow: hidden;
        }

        .nav a::before {
            content: '';
            position: absolute;
            inset: 0;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 25px;
            transform: scaleX(0);
            transition: transform 0.4s ease;
        }

        .nav a:hover::before {
            transform: scaleX(1);
        }

        .nav a:hover {
            color: white;
        }

        .hero-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            position: relative;
            z-index: 1;
        }

        .liquid-glass {
            position: relative;
            background: rgba(255, 255, 255, 0.09);
            backdrop-filter: blur(40px) saturate(180%);
            border-radius: 32px;
            padding: 3.5rem 3rem;
            max-width: 750px;
            width: 100%;
            border: 1.5px solid rgba(255, 255, 255, 0.18);
            box-shadow: 
                0 8px 32px rgba(31, 38, 135, 0.25),
                inset 0 1px 0 rgba(255, 255, 255, 0.3),
                0 20px 60px rgba(0, 0, 0, 0.15);
            animation: cardFloat 6s ease-in-out infinite;
            overflow: hidden;
        }

        .liquid-glass::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(
                45deg,
                transparent,
                rgba(255, 255, 255, 0.1),
                transparent
            );
            transform: rotate(45deg);
            animation: shine 8s linear infinite;
        }

        @keyframes shine {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }

        @keyframes cardFloat {
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(-10px) scale(1.01); }
        }

        /* Slideshow Container */
        .slideshow-container {
            position: relative;
            width: 100%;
            height: 280px;
            margin-bottom: 2rem;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        }

        .slide {
            display: none;
            width: 100%;
            height: 100%;
            position: absolute;
            top: 0;
            left: 0;
            animation: fadeIn 1s ease-in-out;
        }

        .slide.active {
            display: block;
        }

        .slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        /* Navigation arrows */
        .prev, .next {
            cursor: pointer;
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 45px;
            height: 45px;
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(10px);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10;
            transition: all 0.3s ease;
            font-size: 1.2rem;
        }

        .prev:hover, .next:hover {
            background: rgba(255, 255, 255, 0.4);
            transform: translateY(-50%) scale(1.1);
        }

        .prev {
            left: 15px;
        }

        .next {
            right: 15px;
        }

        /* Dots */
        .dots-container {
            position: absolute;
            bottom: 15px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 8px;
            z-index: 10;
        }

        .dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.5);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .dot.active {
            background: white;
            width: 30px;
            border-radius: 5px;
        }

        .badge {
            display: inline-block;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            color: white;
            padding: 0.6rem 1.5rem;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 1.8rem;
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            animation: badgePulse 3s ease-in-out infinite;
        }

        @keyframes badgePulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.05); opacity: 0.9; }
        }

        h1 {
            font-size: 3.2rem;
            font-weight: 800;
            color: white;
            margin-bottom: 1.2rem;
            line-height: 1.1;
            text-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            letter-spacing: -1px;
        }

        .subtitle {
            font-size: 1.15rem;
            color: rgba(255, 255, 255, 0.9);
            line-height: 1.7;
            margin-bottom: 2.5rem;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.15);
        }

        .btn-group {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            flex-wrap: wrap;
        }

        .btn {
            position: relative;
            padding: 1.1rem 2.5rem;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: none;
            cursor: pointer;
            overflow: hidden;
            backdrop-filter: blur(20px);
        }

        .btn-dark {
            background: rgba(255, 255, 255, 0.12);
            color: white;
            border: 1.5px solid rgba(255, 255, 255, 0.2);
            box-shadow: 
                0 8px 25px rgba(0, 0, 0, 0.15),
                inset 0 1px 0 rgba(255, 255, 255, 0.2);
        }

        .btn-dark:hover {
            background: rgba(255, 255, 255, 0.18);
            transform: translateY(-3px);
            box-shadow: 
                0 12px 35px rgba(0, 0, 0, 0.2),
                inset 0 1px 0 rgba(255, 255, 255, 0.3);
        }

        .btn-light {
            background: rgba(255, 255, 255, 0.25);
            color: white;
            border: 1.5px solid rgba(255, 255, 255, 0.4);
            box-shadow: 
                0 8px 25px rgba(255, 255, 255, 0.15),
                inset 0 1px 0 rgba(255, 255, 255, 0.4);
        }

        .btn-light:hover {
            background: rgba(255, 255, 255, 0.35);
            transform: translateY(-3px);
            box-shadow: 
                0 12px 35px rgba(255, 255, 255, 0.25),
                inset 0 1px 0 rgba(255, 255, 255, 0.5);
        }

        .btn::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .btn:hover::after {
            width: 300px;
            height: 300px;
        }

        .btn span {
            position: relative;
            z-index: 1;
        }

        .particles {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
        }

        .particle {
            position: absolute;
            background: rgba(255, 255, 255, 0.4);
            border-radius: 50%;
            animation: float-particle 20s infinite ease-in-out;
        }

        .particle:nth-child(1) {
            width: 80px;
            height: 80px;
            top: 10%;
            left: 15%;
            animation-delay: 0s;
            filter: blur(30px);
        }

        .particle:nth-child(2) {
            width: 120px;
            height: 120px;
            top: 60%;
            right: 10%;
            animation-delay: 3s;
            filter: blur(40px);
        }

        .particle:nth-child(3) {
            width: 60px;
            height: 60px;
            bottom: 20%;
            left: 20%;
            animation-delay: 6s;
            filter: blur(25px);
        }

        .particle:nth-child(4) {
            width: 100px;
            height: 100px;
            top: 30%;
            right: 25%;
            animation-delay: 9s;
            filter: blur(35px);
        }

        @keyframes float-particle {
            0%, 100% {
                transform: translate(0, 0) scale(1);
                opacity: 0.3;
            }
            33% {
                transform: translate(30px, -30px) scale(1.1);
                opacity: 0.5;
            }
            66% {
                transform: translate(-30px, 30px) scale(0.9);
                opacity: 0.4;
            }
        }

        .info-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
            margin-top: 2.5rem;
            padding-top: 2.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.15);
        }

        .info-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(10px);
            padding: 1.5rem;
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            text-align: center;
            transition: all 0.4s ease;
        }

        .info-card:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }

        .info-icon {
            font-size: 2rem;
            margin-bottom: 0.8rem;
            display: block;
        }

        .info-title {
            font-weight: 600;
            color: white;
            margin-bottom: 0.3rem;
            font-size: 1rem;
        }

        .info-text {
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.8);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .nav {
                padding: 0.8rem 1.5rem;
                gap: 1.5rem;
                top: 10px;
                min-width: calc(100% - 2rem);
            }

            .liquid-glass {
                padding: 2rem 1.5rem;
                border-radius: 24px;
            }

            .slideshow-container {
                height: 220px;
                margin-bottom: 1.5rem;
            }

            h1 {
                font-size: 2.2rem;
            }

            .subtitle {
                font-size: 1rem;
            }

            .btn-group {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                padding: 1rem 2rem;
            }

            .info-cards {
                grid-template-columns: 1fr;
                gap: 0.8rem;
            }

            .prev, .next {
                width: 38px;
                height: 38px;
                font-size: 1rem;
            }

            .prev {
                left: 10px;
            }

            .next {
                right: 10px;
            }
        }

        @media (max-width: 480px) {
            .nav {
                flex-direction: column;
                gap: 0.8rem;
                padding: 1rem;
            }

            .logo {
                font-size: 1rem;
            }

            .nav a {
                font-size: 0.85rem;
                padding: 0.4rem 0.8rem;
            }

            .slideshow-container {
                height: 180px;
            }

            h1 {
                font-size: 1.8rem;
            }

            .subtitle {
                font-size: 0.95rem;
            }

            .badge {
                font-size: 0.8rem;
                padding: 0.5rem 1.2rem;
            }

            .btn {
                font-size: 0.9rem;
                padding: 0.9rem 1.5rem;
            }

            .info-card {
                padding: 1.2rem;
            }

            .prev, .next {
                width: 35px;
                height: 35px;
                font-size: 0.9rem;
            }

            .dot {
                width: 8px;
                height: 8px;
            }

            .dot.active {
                width: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="particles">
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
    </div>

    <nav class="nav">
        <div class="logo"><i class="fa-solid fa-church"></i> SDA Ambolakandrina</div>
        <div><a href="membres.php" target="_blank"><i class="fa-solid fa-list"></i> Liste des membres</a></div>
    </nav>

    <div class="hero-container">
        <div class="liquid-glass">
            <!-- Slideshow -->
            <div class="slideshow-container">
                <div class="slide active">
                    <img src="https://images.unsplash.com/photo-1438232992991-995b7058bbb3?w=800&h=400&fit=crop" alt="Église 1">
                </div>
                <div class="slide">
                    <img src="https://images.unsplash.com/photo-1501612780327-45045538702b?w=800&h=400&fit=crop" alt="Église 2">
                </div>
                <div class="slide">
                    <img src="https://images.unsplash.com/photo-1519491050282-cf00c82424b4?w=800&h=400&fit=crop" alt="Église 3">
                </div>
                <div class="slide">
                    <img src="https://images.unsplash.com/photo-1504052434569-70ad5836ab65?w=800&h=400&fit=crop" alt="Église 4">
                </div>

                <a class="prev" onclick="changeSlide(-1)">
                    <i class="fa-solid fa-chevron-left"></i>
                </a>
                <a class="next" onclick="changeSlide(1)">
                    <i class="fa-solid fa-chevron-right"></i>
                </a>

                <div class="dots-container">
                    <span class="dot active" onclick="currentSlide(1)"></span>
                    <span class="dot" onclick="currentSlide(2)"></span>
                    <span class="dot" onclick="currentSlide(3)"></span>
                    <span class="dot" onclick="currentSlide(4)"></span>
                </div>
            </div>

            <span class="badge"><i class="fa-solid fa-right-to-bracket"></i> Inscriptions 2026</span>
            <h1>Salama! Tongasoa e.</h1>
            <p class="subtitle">
                Bienvenue sur la plateforme d'inscription de l'Église Adventiste Ambolakandrina. 
                Complétez toutes les informations requises pour finaliser votre inscription 2026.
            </p>

            <div class="btn-group">
                <a href="part1_membre.php" class="btn btn-dark">
                    <span><i class="fa-solid fa-rocket"></i> Commencer l'inscription</span>
                </a>
                <a href="membres.php" target="_blank" class="btn btn-light">
                    <span><i class="fa-solid fa-users-viewfinder"></i> Voir les membres</span>
                </a>
            </div>

            <div class="info-cards">
                <div class="info-card">
                    <span class="info-icon"><i class="fa-solid fa-bolt"></i></span>
                    <div class="info-title">Rapide</div>
                    <div class="info-text">Processus simplifié</div>
                </div>
                <div class="info-card">
                    <span class="info-icon"><i class="fa-solid fa-shield-halved"></i></span>
                    <div class="info-title">Sécurisé</div>
                    <div class="info-text">Données protégées</div>
                </div>
                <div class="info-card">
                    <span class="info-icon"><i class="fa-solid fa-mobile-screen-button"></i></span>
                    <div class="info-title">Accessible</div>
                    <div class="info-text">Multi-appareils</div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let slideIndex = 1;
        let slideTimer;

        function showSlides(n) {
            const slides = document.getElementsByClassName("slide");
            const dots = document.getElementsByClassName("dot");
            
            if (n > slides.length) { slideIndex = 1; }
            if (n < 1) { slideIndex = slides.length; }
            
            for (let i = 0; i < slides.length; i++) {
                slides[i].classList.remove("active");
            }
            
            for (let i = 0; i < dots.length; i++) {
                dots[i].classList.remove("active");
            }
            
            slides[slideIndex - 1].classList.add("active");
            dots[slideIndex - 1].classList.add("active");
        }

        function changeSlide(n) {
            clearTimeout(slideTimer);
            slideIndex += n;
            showSlides(slideIndex);
            autoSlide();
        }

        function currentSlide(n) {
            clearTimeout(slideTimer);
            slideIndex = n;
            showSlides(slideIndex);
            autoSlide();
        }

        function autoSlide() {
            slideTimer = setTimeout(() => {
                slideIndex++;
                showSlides(slideIndex);
                autoSlide();
            }, 5000);
        }

        showSlides(slideIndex);
        autoSlide();
    </script>
</body>
</html>