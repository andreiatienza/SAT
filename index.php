<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sustainable Assessment Tool - Batangas State University TNEU</title>
    <meta name="description" content="Sustainability Assessment Tool (SAT) helps educational institutions assess and improve their sustainability practices through automated forms and data-driven insights. Join today for a better tomorrow!">
    <meta name="keywords" content="SAT, sat, sustainability assessment tool, Batangas State University, bsu sat, sat for school, sustainability, educational institutions, assessment tool, sustainability practices, automated sustainability forms, sustainable development">
    <meta name="robots" content="index, follow">
    <link rel="shortcut icon" href="assets/images/sat/sat-logo.png" type="image/x-icon">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="./styles/index.css">
    <style>
        body {
            margin: 0;
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #fff 0%, #f7f7f7 100%);
            color: #222;
            overflow-x: hidden;
        }
        .navbar {
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 18px 40px;
            
            position: sticky;
            top: 0;
            z-index: 10;
        }
        .navbar h4 {
            font-size: 1.6em;
            font-weight: 700;
            letter-spacing: 1px;
            margin: 0;
        }
        .nav-links {
            display: flex;
            align-items: center;
            gap: 28px;
        }
        .nav-links a {
            color: #fff;
            text-decoration: none;
            font-weight: 500;
            font-size: 1.08em;
            transition: color 0.2s;
        }
        .nav-links a:hover {
            transform: scale(1.05);
            color: inherit !important;
            transition: transform 0.2s;
        }
        .dropdown {
            position: relative;
        }
        .dropdown-toggle {
            cursor: pointer;
        }
        .dropdown-menu {
            display: none;
            position: absolute;
            background: #fff;
            color: #b30000;
            min-width: 120px;
            right: 0;
            top: 120%;
            border-radius: 8px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.08);
            z-index: 100;
        }
        .dropdown:hover .dropdown-menu {
            display: block;
        }
        .dropdown-menu a {
            color: #b30000;
            padding: 10px 18px;
            display: block;
            text-decoration: none;
            font-weight: 500;
            border-radius: 8px;
            transition: background 0.2s;
        }
        
        .hero {
            min-height: 70vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: url('assets/images/bsu/bsu.jpg') center/cover no-repeat;
            position: relative;
            animation: fadeIn 1.2s;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .hero-content {
            background: rgba(255,255,255,0.92);
            border-radius: 18px;
            padding: 48px 36px 36px 36px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.10);
            max-width: 600px;
            text-align: center;
            animation: slideUp 1.2s 0.2s both;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(60px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .hero-content h1 {
            font-size: 2.5em;
            color: #b30000;
            margin-bottom: 18px;
            font-weight: 800;
            letter-spacing: 1px;
        }
        .hero-content p {
            font-size: 1.18em;
            color: #333;
            margin-bottom: 32px;
        }
        .cta-buttons {
            display: flex;
            gap: 18px;
            justify-content: center;
        }
        .btn {
            padding: 12px 28px;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: background 0.2s, color 0.2s, box-shadow 0.2s, transform 0.2s;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn:hover {
            transform: scale(1.06);
            box-shadow: 0 6px 24px rgba(179,0,0,0.13);
            filter: brightness(1.08);
        }
        .btn-primary {
            background: #b30000;
            color: #fff;
        }
        .btn-primary:hover {
            background: #b30000;
            color: #fff;
        }
        .btn-secondary {
            background: #fff;
            color: #b30000;
            border: 2px solid #b30000;
        }
        .btn-secondary:hover {
            background: #f7e7c1;
            color: #b30000;
        }
        .mission-vision {
            background: #b30000;
            padding: 60px 0 40px 0;
            animation: fadeIn 1.2s 0.2s both;
        }
        .features {
            background: #fff;
            color: #222;
            padding: 60px 0 40px 0;
            animation: fadeIn 1.2s 0.4s both;
        }
        .sdg-section {
            background: #b30000;
            color: #fff;
            padding: 60px 0 40px 0;
            animation: fadeIn 1.2s 0.6s both;
        }
        .about-section {
            background: #fffbe6;
            color: #222;
            padding: 60px 0 40px 0;
            animation: fadeIn 1.2s 0.8s both;
        }
        .container {
            max-width: 1100px;
            margin: 0 auto;
            padding: 0 24px;
        }
        .mission, .vision {
            background: #fff;
            color: #000;
            border-radius: 14px;
            padding: 24px 16px 20px 16px;
            margin-bottom: 18px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.10);
            border: 1px solid #e0e0e0;
            position: relative;
            transition: transform 0.22s, box-shadow 0.22s;
            max-width: 480px;
        }
        .mission:hover, .vision:hover {
            transform: translateY(-8px) scale(1.025) !important;
            box-shadow: 0 10px 24px rgba(179,0,0,0.13) !important;
        }
        .mission h2, .vision h2 {
            color: #b30000;
            font-size: 1.3em;
            font-family: 'Segoe UI', Arial, sans-serif;
            font-weight: 800;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .mission h2 i, .vision h2 i {
            background: #b30000;
            color: #fff;
            border-radius: 50%;
            padding: 7px;
            font-size: 1em;
            box-shadow: 0 1px 4px rgba(179,0,0,0.2);
        }
        .mission-divider, .vision-divider {
            width: 32px;
            height: 3px;
            background: linear-gradient(90deg, #b30000 60%, #a00000 100%);
            border-radius: 2px;
            margin: 8px 0 14px 0;
        }
        .mission p, .vision p {
            color: #000;
            font-size: 1em;
            line-height: 1.5;
            margin: 0;
        }
        .features-grid {
            display: flex;
            gap: 32px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .feature-card {
            background: #fffbe6;
            color: #222;
            border-radius: 14px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            padding: 32px 28px;
            min-width: 260px;
            max-width: 320px;
            text-align: center;
            transition: transform 0.3s, box-shadow 0.3s;
            animation: fadeInUp 1.2s 0.5s both;
        }
        .feature-card:hover {
            transform: translateY(-10px) scale(1.05);
            box-shadow: 0 12px 32px rgba(179,0,0,0.13);
        }
        .feature-card i {
            font-size: 2.2em;
            color: #b30000;
            margin-bottom: 12px;
        }
        .sdg-grid {
            display: flex;
            gap: 32px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .sdg-item {
            background: #fff;
            color: #222;
            border-radius: 14px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            padding: 28px 24px;
            min-width: 180px;
            max-width: 220px;
            text-align: center;
            transition: transform 0.2s, box-shadow 0.2s;
            animation: fadeInUp 1.2s 0.7s both;
        }
        .sdg-item:hover {
            transform: translateY(-10px) scale(1.05) !important;
            box-shadow: 0 12px 32px rgba(179,0,0,0.13) !important;
        }
        .sdg-item i {
            font-size: 2em;
            color: #b30000;
            margin-bottom: 10px;
        }
        .sdg-item h4, .sdg-item i {
            color: #b30000;
        }
        .about-content {
            background: #fff;
            color: #222;
            max-width: 900px;
            margin: 0 auto;
            border-radius: 14px;
            padding: 36px 32px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            animation: fadeIn 1.2s 0.9s both;
        }
        .about-content h2 {
            color: #b30000;
            font-size: 1.5em;
            margin-bottom: 12px;
        }
        .about-features {
            display: flex;
            gap: 24px;
            flex-wrap: wrap;
            margin-top: 18px;
        }
        .about-feature {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.08em;
            color: #333;
            transition: transform 0.2s, box-shadow 0.2s, background 0.2s;
            border-radius: 8px;
            padding: 6px 10px;
        }
        .about-feature:hover {
            transform: scale(1.03);
            box-shadow: 0 4px 16px rgba(179,0,0,0.08);
        }
        .about-feature i {
            color: #b30000;
            font-size: 1.2em;
        }
        .footer {
            background: #b30000;
            color: #fff;
            padding: 36px 0 0 0;
            margin-top: 40px;
        }
        .footer-content {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: flex-start;
            gap: 32px;
        }
        .footer-logo img {
            height: 48px;
            margin-right: 12px;
        }
        .footer-bottom {
            text-align: center;
            color: #fff;
            font-size: 1em;
            margin-top: 18px;
            padding-bottom: 12px;
        }
        @media (max-width: 900px) {
            .features-grid, .sdg-grid, .footer-content, .about-features {
                flex-direction: column;
                align-items: center;
            }
            .navbar {
                flex-direction: column;
                gap: 12px;
                padding: 18px 10px;
            }
            .mission-vision .container {
                flex-direction: column;
                gap: 16px;
            }
            .mission, .vision {
                padding: 16px 6px;
                max-width: 98vw;
            }
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .mission, .vision, .about-content, .features, .sdg-section, .about-section {
            animation: fadeInUp 1.2s both;
        }
        /* Unify card-info text color */
        .card-info {
            color: #333;
        }
        /* Ensure all section titles use maroon */
        .section-title {
            text-align: center;
            color: #b30000;
            font-size: 2em;
            font-weight: 700;
            margin-bottom: 36px;
        }
        .sdg-section .section-title {
            color: #fff;
        }
        .sdg-intro {
            color: #fff;
        }
    </style>
</head>

<body>
    <header>
        <div class="navbar">
            <div style="display: flex; align-items: center;">
                <img src="assets/images/sat/sat-logo.png" alt="SAT Logo" style="height:40px; margin-right:16px; margin-left:8px;">
                <h4 style="margin:0; padding-top:2px; color:#fff;">Sustainability Assessment Tool</h4>
            </div>
            <button class="mobile-menu-btn">
                <i class="fas fa-bars"></i>
            </button>
            <nav class="nav-links">
                <a href="#home">Home</a>
                <a href="#features">Features</a>
                <a href="#about">About</a>
                <a href="#contact">Contact</a>
                <div class="dropdown">
                    <a href="#" class="btn-login dropdown-toggle">Login <i class="fas fa-caret-down"></i></a>
                    <div class="dropdown-menu" style="background: #b30000; color: #fff;">
                        <a href="pages/admin/admin-login.php">Admin</a>
                        <a href="pages/office/office-login.php">Office</a>
                    </div>
                </div>
            </nav>
        </div>
    </header>

    <section id="home" class="hero">
        <div class="hero-content">
            <h1>Advancing Sustainability at Batangas State University TNEU</h1>
            <p class="card-info">Transform your institution's commitment to sustainability into measurable progress. Our comprehensive assessment tool helps track, analyze, and improve sustainability efforts aligned with UN Sustainable Development Goals.</p>
            <div class="cta-buttons">
                <a href="#features" class="btn btn-primary">
                    <i class="fas fa-chart-line"></i> Explore Features
                </a>
                <a href="#contact" class="btn btn-secondary">
                    <i class="fas fa-envelope"></i> Get In Touch
                </a>
            </div>
        </div>
    </section>

    <section class="mission-vision">
        <div class="container">
            <div class="mission">
                <h2><i class="fas fa-bullseye"></i> Our Mission</h2>
                <div class="mission-divider"></div>
                <p>A university committed to producing leaders by providing a 21st century learning environment through innovations in education, multidisciplinary research, and community and industry partnerships in order to nurture the spirit of nationhood, propel the national economy, and engage the world for sustainable development.</p>
            </div>
            <div class="vision">
                <h2><i class="fas fa-eye"></i> Our Vision</h2>
                <div class="vision-divider"></div>
                <p>A premier national university that develops leaders in the global knowledge economy.</p>
            </div>
        </div>
    </section>

    <section id="features" class="features">
        <h2 class="section-title">Key Features</h2>
        <div class="features-grid">
            <div class="feature-card">
                <i class="fas fa-chart-pie"></i>
                <h3>SDG Progress Tracking</h3>
                <p class="card-info">
                    • Real-time monitoring of 17 SDG indicators<br>
                    • Interactive dashboards and reports<br>
                </p>
            </div>
            <div class="feature-card">
                <i class="fas fa-users"></i>
                <h3>Collaborative Platform</h3>
                <p class="card-info">
                    • Multi-user access levels<br>
                    • Real-time data input and validation<br>
                    • Department-specific tracking<br>
                    • Automated reporting system
                </p>
            </div>
            <div class="feature-card">
                <i class="fa-solid fa-lightbulb"></i>
                <h3>Smart Insights</h3>
                <p class="card-info">
                    • Data-driven recommendations<br>
                    • Progress benchmarking<br>
                    • Goal achievement tracking<br>
                    • Impact assessment tools
                </p>
            </div>
        </div>
    </section>

    <section id="sdg-goals" class="sdg-section">
        <h2 class="section-title">Supporting UN Sustainable Development Goals</h2>
        <p class="sdg-intro">Our assessment tool aligns with and tracks progress towards these crucial global objectives:</p>
        <div class="sdg-grid">
            <div class="sdg-item">
                <i class="fas fa-graduation-cap quality-educ"></i>
                <h4>Quality Education</h4>
            </div>
            <div class="sdg-item">
                <i class="fas fa-leaf climate-action"></i>
                <h4>Climate Action</h4>
            </div>
            <div class="sdg-item">
                <i class="fas fa-hands-helping partner"></i>
                <h4>Partnerships</h4>
            </div>
        </div>
    </section>

    <section id="about" class="about-section">
        <div class="about-content">
            <h2>About Sustainability Assessment Tool</h2>
            <p class="sat-info card-info">The Sustainability Assessment Tool is a cutting-edge platform developed specifically for Batangas State University TNEU. It serves as a comprehensive solution for monitoring and enhancing sustainability initiatives in the campus.</p>
            <div class="about-features">
                <div class="about-feature">
                    <i class="fas fa-check-circle"></i>
                    <p>Automated data collection and analysis</p>
                </div>
                <div class="about-feature">
                    <i class="fas fa-check-circle"></i>
                    <p>Sustainability performance reports</p>
                </div>
                <div class="about-feature">
                    <i class="fas fa-check-circle"></i>
                    <p>Integration with global sustainability standards</p>
                </div>
                <div class="about-feature">
                    <i class="fas fa-check-circle"></i>
                    <p>Community engagement</p>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer" style="z-index: 4; position: relative; margin-top: 20px;">
    <div class="container">
        <div class="footer-content">
            <div class="contact-info">
                <h5>Contact Us</h5>
                <p>Batangas State University TNEU</p>
            </div>
            <div id="contact" class="get-in-touch">
                <h5>Get In Touch</h5>
                <p>
                    <i class="fas fa-phone-alt"></i> +63 43 980-0385 (local 3107)
                </p>
                <p>
                    <i class="fas fa-envelope"></i>
                    <a href="mailto:sdolipa@g.batstate-u.edu.ph">csd@g.batstate-u.edu.ph</a>
                </p>
            </div>

            <div class="footer-logo" style="margin-top: 20px;">
                <!-- <img src="assets/images/campuses/batstateu-logo.png" alt="BSU Logo"> -->
                <img class="sdo-logo" src="assets/images/sdo/sdo-logo.png" alt="SDO Logo" style="width:120px; height:100px;">
            </div>
        </div>
    </div>
    <p class="footer-bottom">© <?php echo date("Y"); ?> Sustainable Development Office. All rights reserved.</p>
</footer>


</body>

</html>