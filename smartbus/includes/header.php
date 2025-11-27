<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Whitebus Uganda</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --nav-shadow: 0 2px 20px rgba(0, 0, 0, 0.08);
            --nav-shadow-scrolled: 0 4px 30px rgba(0, 0, 0, 0.12);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --border-radius: 12px;
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --accent-color: #f5576c;
            --text-light: #f8fafc;
            --text-dark: #1e293b;
            --bg-light: #f8fafc;
            --bg-card: #ffffff;
        }
        
        * {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            box-sizing: border-box;
        }
        
        body {
            background-color: var(--bg-light);
            padding-top: 90px;
            transition: var(--transition);
        }
        
        body.dark-mode {
            background-color: #0f172a;
            color: var(--text-light);
        }
        
        /* Enhanced Navigation */
        .navbar {
            background: rgba(255, 255, 255, 0.95) !important;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            box-shadow: var(--nav-shadow);
            padding: 1.25rem 0;
            transition: var(--transition);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
        }
        
        body.dark-mode .navbar {
            background: rgba(15, 23, 42, 0.95) !important;
            border-bottom: 1px solid rgba(30, 41, 59, 0.5);
        }
        
        .navbar.scrolled {
            padding: 0.75rem 0;
            box-shadow: var(--nav-shadow-scrolled);
        }
        
        .navbar-brand {
            font-size: 1.75rem;
            font-weight: 900;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: var(--transition);
            position: relative;
            padding: 0.5rem 0;
        }
        
        body.dark-mode .navbar-brand {
            -webkit-text-fill-color: #ffffff;
        }
        
        .navbar-brand::after {
            content: 'UG';
            position: absolute;
            top: -5px;
            right: -30px;
            font-size: 0.7rem;
            font-weight: 700;
            background: var(--secondary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .navbar-brand:hover {
            transform: translateY(-2px);
        }
        
        .navbar-brand i {
            width: 44px;
            height: 44px;
            background: var(--primary-gradient);
            color: white;
            border-radius: var(--border-radius);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
            transition: var(--transition);
        }
        
        .navbar-brand:hover i {
            transform: rotate(-5deg) scale(1.05);
        }
        
        .navbar-nav {
            align-items: center;
            gap: 0.25rem;
        }
        
        .nav-link {
            color: #4b5563 !important;
            font-weight: 600;
            padding: 0.75rem 1.25rem !important;
            border-radius: var(--border-radius);
            transition: var(--transition);
            position: relative;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        body.dark-mode .nav-link {
            color: #cbd5e1 !important;
        }
        
        .nav-link::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 0;
            height: 2px;
            background: var(--primary-gradient);
            transition: var(--transition);
            transform: translateX(-50%);
        }
        
        .nav-link:hover {
            color: var(--primary-color) !important;
            background: linear-gradient(135deg, #f8f9ff 0%, #f0f4ff 100%);
            transform: translateY(-2px);
        }
        
        body.dark-mode .nav-link:hover {
            background: rgba(30, 41, 59, 0.5);
            color: #ffffff !important;
        }
        
        .nav-link:hover::before {
            width: 70%;
        }
        
        .nav-link.active {
            color: white !important;
            background: var(--primary-gradient);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }
        
        .nav-link.active::before {
            display: none;
        }
        
        .nav-link.active:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(102, 126, 234, 0.5);
        }
        
        /* Enhanced Buttons */
        .nav-buttons {
            display: flex;
            gap: 0.75rem;
            align-items: center;
            margin-left: 1rem;
        }
        
        .btn-nav {
            padding: 0.75rem 1.5rem;
            border-radius: var(--border-radius);
            font-weight: 700;
            font-size: 0.95rem;
            transition: var(--transition);
            border: none;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            position: relative;
            overflow: hidden;
        }
        
        .btn-nav::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.7s;
        }
        
        .btn-nav:hover::before {
            left: 100%;
        }
        
        .btn-outline-nav {
            background: white;
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
        }
        
        body.dark-mode .btn-outline-nav {
            background: #1e293b;
            color: #818cf8;
            border: 2px solid #818cf8;
        }
        
        .btn-outline-nav:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
        }
        
        body.dark-mode .btn-outline-nav:hover {
            background: #818cf8;
        }
        
        .btn-primary-nav {
            background: var(--primary-gradient);
            color: white;
        }
        
        .btn-primary-nav:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }
        
        .btn-admin-nav {
            background: var(--secondary-gradient);
            color: white;
        }
        
        .btn-admin-nav:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(245, 87, 108, 0.4);
        }
        
        /* Enhanced User Dropdown */
        .user-dropdown {
            position: relative;
        }
        
        .user-avatar {
            width: 46px;
            height: 46px;
            background: var(--primary-gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition);
            border: 2px solid white;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        
        body.dark-mode .user-avatar {
            border: 2px solid #1e293b;
        }
        
        .user-avatar:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(102, 126, 234, 0.4);
        }
        
        .dropdown-menu {
            border: none;
            border-radius: var(--border-radius);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            padding: 0.5rem;
            margin-top: 0.75rem !important;
            overflow: hidden;
            background: var(--bg-card);
        }
        
        body.dark-mode .dropdown-menu {
            background: #1e293b;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }
        
        .dropdown-item {
            border-radius: 8px;
            padding: 0.75rem 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: var(--transition);
            margin-bottom: 0.25rem;
            color: var(--text-dark);
        }
        
        body.dark-mode .dropdown-item {
            color: #e2e8f0;
        }
        
        .dropdown-item:last-child {
            margin-bottom: 0;
        }
        
        .dropdown-item:hover {
            background: linear-gradient(135deg, #f8f9ff 0%, #f0f4ff 100%);
            transform: translateX(5px);
        }
        
        body.dark-mode .dropdown-item:hover {
            background: rgba(30, 41, 59, 0.5);
        }
        
        .dropdown-divider {
            margin: 0.5rem 0;
            border-color: #e2e8f0;
        }
        
        body.dark-mode .dropdown-divider {
            border-color: #334155;
        }
        
        /* Notification Badge */
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--accent-color);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 700;
            border: 2px solid white;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
            animation: pulse 2s infinite;
        }
        
        body.dark-mode .notification-badge {
            border: 2px solid #1e293b;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        /* Search Bar */
        .nav-search {
            position: relative;
            margin: 0 1rem;
            flex: 1;
            max-width: 400px;
        }
        
        .nav-search input {
            border-radius: 50px;
            padding: 0.6rem 1rem 0.6rem 2.5rem;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            transition: var(--transition);
            width: 100%;
            font-size: 0.9rem;
        }
        
        body.dark-mode .nav-search input {
            background: #1e293b;
            border: 1px solid #334155;
            color: var(--text-light);
        }
        
        .nav-search input:focus {
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            border-color: var(--primary-color);
        }
        
        body.dark-mode .nav-search input:focus {
            border-color: #818cf8;
            box-shadow: 0 0 0 3px rgba(129, 140, 248, 0.2);
        }
        
        .nav-search i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
        }
        
        body.dark-mode .nav-search i {
            color: #94a3b8;
        }
        
        /* Mobile Menu */
        .navbar-toggler {
            border: 2px solid var(--primary-color);
            border-radius: var(--border-radius);
            padding: 0.5rem 0.75rem;
            transition: var(--transition);
        }
        
        .navbar-toggler:focus {
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.2);
        }
        
        .navbar-toggler:hover {
            transform: rotate(90deg);
        }
        
        .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='%23667eea' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
            transition: var(--transition);
        }
        
        @media (max-width: 991px) {
            body {
                padding-top: 80px;
            }
            
            .navbar-collapse {
                margin-top: 1rem;
                padding: 1.5rem;
                background: linear-gradient(135deg, #f8f9ff 0%, #f0f4ff 100%);
                border-radius: var(--border-radius);
                margin-left: -1rem;
                margin-right: -1rem;
                box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
                max-height: 75vh;
                overflow-y: auto;
            }
            
            body.dark-mode .navbar-collapse {
                background: rgba(30, 41, 59, 0.95);
            }
            
            .nav-buttons {
                flex-direction: column;
                width: 100%;
                margin-left: 0;
                margin-top: 1rem;
            }
            
            .btn-nav {
                width: 100%;
                justify-content: center;
            }
            
            .navbar-nav {
                gap: 0;
            }
            
            .nav-link {
                margin-bottom: 0.5rem;
                justify-content: flex-start;
            }
            
            .nav-search {
                margin: 0.5rem 0;
                width: 100%;
            }
            
            .nav-search input {
                width: 100%;
            }
            
            .nav-search input:focus {
                width: 100%;
            }
            
            .user-dropdown .dropdown-menu {
                position: static !important;
                transform: none !important;
                border: none;
                box-shadow: none;
                background: transparent;
                margin-top: 0.5rem !important;
            }
        }
        
        /* Sticky Animation */
        @keyframes slideDown {
            from {
                transform: translateY(-100%);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .navbar.sticky-top {
            animation: slideDown 0.4s ease;
        }
        
        /* Quick Actions Menu */
        .quick-actions {
            display: flex;
            gap: 0.5rem;
            margin-right: 1rem;
        }
        
        .quick-action-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            color: #64748b;
            transition: var(--transition);
            border: none;
        }
        
        body.dark-mode .quick-action-btn {
            background: #334155;
            color: #cbd5e1;
        }
        
        .quick-action-btn:hover {
            background: var(--primary-gradient);
            color: white;
            transform: translateY(-2px);
        }
        
        /* Dark Mode Toggle */
        .dark-mode-toggle {
            background: transparent;
            border: none;
            color: #64748b;
            font-size: 1.2rem;
            transition: var(--transition);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        body.dark-mode .dark-mode-toggle {
            color: #cbd5e1;
        }
        
        .dark-mode-toggle:hover {
            background: #f1f5f9;
            color: #334155;
            transform: rotate(30deg);
        }
        
        body.dark-mode .dark-mode-toggle:hover {
            background: #334155;
            color: #ffffff;
        }
        
        /* Content styling */
        .content-section {
            padding: 2rem 0;
        }
        
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 5rem 0;
            border-radius: 0 0 20px 20px;
            margin-bottom: 2rem;
        }
        
        .card {
            border-radius: var(--border-radius);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: var(--transition);
            border: none;
            margin-bottom: 1.5rem;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        
        body.dark-mode .card {
            background: #1e293b;
        }
        
        .feature-icon {
            width: 60px;
            height: 60px;
            background: var(--primary-gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }
        
        .section-title {
            position: relative;
            display: inline-block;
            margin-bottom: 2rem;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 60px;
            height: 4px;
            background: var(--primary-gradient);
            border-radius: 2px;
        }
        
        .btn-primary {
            background: var(--primary-gradient);
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: var(--border-radius);
            font-weight: 600;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }
        
        footer {
            background: var(--bg-card);
            padding: 3rem 0 1.5rem;
            margin-top: 3rem;
            border-top: 1px solid #e2e8f0;
        }
        
        body.dark-mode footer {
            background: #0f172a;
            border-top: 1px solid #1e293b;
        }
    </style>
</head>
<body>
    <!-- Enhanced Professional Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light sticky-top" id="mainNav" aria-label="Main navigation">
        <div class="container">
            <a class="navbar-brand" href="index.php" aria-label="Whitebus Uganda Home">
                <i class="fas fa-bus"></i>
                <span>Whitebus Terminal</span>
            </a>
            
            <!-- Quick Actions (Visible on desktop) -->
            <div class="quick-actions d-none d-lg-flex">
                <button class="quick-action-btn" title="Search" id="searchToggle">
                    <i class="fas fa-search"></i>
                </button>
                <button class="quick-action-btn dark-mode-toggle" title="Toggle Dark Mode" id="darkModeToggle">
                    <i class="fas fa-moon"></i>
                </button>
            </div>
            
            <!-- Search Bar (Visible when toggled) -->
            <div class="nav-search d-none" id="navSearch">
                <i class="fas fa-search"></i>
                <input type="text" placeholder="Search destinations, buses..." aria-label="Search">
            </div>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">
                            <i class="fas fa-home"></i> Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="my-bookings.php">
                            <i class="fas fa-route"></i> My Bookings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="fares.php">
                            <i class="fas fa-tags"></i> Fares
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="about.php">
                            <i class="fas fa-info-circle"></i> About
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">
                            <i class="fas fa-phone"></i> Contact
                        </a>
                    </li>
                </ul>
                
                <div class="nav-buttons">
                    <!-- Guest menu -->
                    <a href="./login.php" class="btn btn-nav btn-outline-nav">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </a>
                    <a href="./register.php" class="btn btn-nav btn-primary-nav">
                        <i class="fas fa-user-plus"></i> Sign Up
                    </a>
                    
                    <!-- Mobile quick actions -->
                    <div class="d-flex d-lg-none justify-content-center gap-2 mt-3">
                        <button class="quick-action-btn" title="Search" id="searchToggleMobile">
                            <i class="fas fa-search"></i>
                        </button>
                        <button class="quick-action-btn dark-mode-toggle" title="Toggle Dark Mode" id="darkModeToggleMobile">
                            <i class="fas fa-moon"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-4 fw-bold mb-4">Your Trusted Bus Booking Platform</h1>
                    <p class="lead mb-4">Book your next journey with WhiteTerminal Uganda - Safe, reliable, and comfortable travel across the country.</p>
                    <div class="d-flex gap-3">
                        <a href="register.php" class="btn btn-light btn-lg">Book Now</a>
                        <a href="fares.php" class="btn btn-outline-light btn-lg">View Fares</a>
                    </div>
                </div>
                <div class="col-lg-6 text-center">
                    <i class="fas fa-bus fa-10x text-white opacity-75"></i>
                </div>
            </div>
        </div>
    </section> -->

    <!-- Features Section -->
    <!-- <section class="content-section">
        <div class="container">
            <h2 class="section-title mb-5">Why Choose WhiteTerminal</h2>
            
            <div class="row">
                <div class="col-md-4">
                    <div class="card h-100 text-center p-4">
                        <div class="feature-icon mx-auto">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h4>Safe & Secure</h4>
                        <p>Trusted by thousands of passengers for safe and secure travel across Uganda.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 text-center p-4">
                        <div class="feature-icon mx-auto">
                            <i class="fas fa-clock"></i>
                        </div>
                        <h4>Punctual Service</h4>
                        <p>On-time departures and arrivals to ensure you reach your destination as scheduled.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 text-center p-4">
                        <div class="feature-icon mx-auto">
                            <i class="fas fa-headset"></i>
                        </div>
                        <h4>24/7 Support</h4>
                        <p>Our customer service team is available around the clock to assist you.</p>
                    </div>
                </div>
            </div>
        </div>
    </section> -->

    <!-- Testimonials -->
    <!-- <section class="content-section bg-light py-5">
        <div class="container">
            <h2 class="section-title mb-5">What Our Customers Say</h2>
            
            <div class="row">
                <div class="col-md-4">
                    <div class="card p-4">
                        <div class="d-flex align-items-center mb-3">
                            <div class="user-avatar me-3">J</div>
                            <div>
                                <h5 class="mb-0">John Doe</h5>
                                <div class="text-warning">
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                </div>
                            </div>
                        </div>
                        <p class="mb-0">"WhiteTerminal has made my travel so much easier. The booking process is seamless and the buses are always comfortable."</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card p-4">
                        <div class="d-flex align-items-center mb-3">
                            <div class="user-avatar me-3">S</div>
                            <div>
                                <h5 class="mb-0">Sarah Johnson</h5>
                                <div class="text-warning">
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star-half-alt"></i>
                                </div>
                            </div>
                        </div>
                        <p class="mb-0">"I've been using WhiteTerminal for over a year now. The service is reliable and the staff is very helpful."</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card p-4">
                        <div class="d-flex align-items-center mb-3">
                            <div class="user-avatar me-3">M</div>
                            <div>
                                <h5 class="mb-0">Michael Brown</h5>
                                <div class="text-warning">
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                </div>
                            </div>
                        </div>
                        <p class="mb-0">"The best bus booking platform in Uganda. Easy to use and very efficient. Highly recommended!"</p>
                    </div>
                </div>
            </div>
        </div>
    </section> -->

    <!-- <footer class="mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h5>WhiteTerminal Uganda</h5>
                    <p>Your trusted partner for safe and comfortable bus travel across Uganda.</p>
                    <div class="d-flex gap-3">
                        <a href="#" class="text-decoration-none"><i class="fab fa-facebook fa-2x"></i></a>
                        <a href="#" class="text-decoration-none"><i class="fab fa-twitter fa-2x"></i></a>
                        <a href="#" class="text-decoration-none"><i class="fab fa-instagram fa-2x"></i></a>
                    </div>
                </div>
                <div class="col-md-2 mb-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-decoration-none">Home</a></li>
                        <li><a href="fares.php" class="text-decoration-none">Fares</a></li>
                        <li><a href="about.php" class="text-decoration-none">About Us</a></li>
                        <li><a href="contact.php" class="text-decoration-none">Contact</a></li>
                    </ul>
                </div>
                <div class="col-md-3 mb-4">
                    <h5>Support</h5>
                    <ul class="list-unstyled">
                        <li><a href="#" class="text-decoration-none">Help Center</a></li>
                        <li><a href="#" class="text-decoration-none">FAQs</a></li>
                        <li><a href="#" class="text-decoration-none">Booking Guide</a></li>
                        <li><a href="#" class="text-decoration-none">Cancellation Policy</a></li>
                    </ul>
                </div>
                <div class="col-md-3 mb-4">
                    <h5>Contact Us</h5>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-map-marker-alt me-2"></i> Kampala, Uganda</li>
                        <li><i class="fas fa-phone me-2"></i> +256 700 000 000</li>
                        <li><i class="fas fa-envelope me-2"></i> info@whiteterminal.ug</li>
                    </ul>
                </div>
            </div>
            <hr>
            <div class="text-center">
                <p>&copy; 2025 WhiteTerminal Uganda. All rights reserved.</p>
            </div>
        </div>
    </footer> -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.getElementById('mainNav');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        // Search toggle functionality
        const searchToggle = document.getElementById('searchToggle');
        const searchToggleMobile = document.getElementById('searchToggleMobile');
        const navSearch = document.getElementById('navSearch');
        
        function toggleSearch() {
            navSearch.classList.toggle('d-none');
            if (!navSearch.classList.contains('d-none')) {
                navSearch.querySelector('input').focus();
            }
        }
        
        if (searchToggle) searchToggle.addEventListener('click', toggleSearch);
        if (searchToggleMobile) searchToggleMobile.addEventListener('click', toggleSearch);

        // Dark mode toggle
        const darkModeToggle = document.getElementById('darkModeToggle');
        const darkModeToggleMobile = document.getElementById('darkModeToggleMobile');
        
        function toggleDarkMode() {
            document.body.classList.toggle('dark-mode');
            const icon = this.querySelector('i');
            if (document.body.classList.contains('dark-mode')) {
                icon.classList.remove('fa-moon');
                icon.classList.add('fa-sun');
                localStorage.setItem('darkMode', 'enabled');
            } else {
                icon.classList.remove('fa-sun');
                icon.classList.add('fa-moon');
                localStorage.setItem('darkMode', 'disabled');
            }
        }
        
        if (darkModeToggle) darkModeToggle.addEventListener('click', toggleDarkMode);
        if (darkModeToggleMobile) darkModeToggleMobile.addEventListener('click', toggleDarkMode);

        // Check for saved dark mode preference
        if (localStorage.getItem('darkMode') === 'enabled') {
            document.body.classList.add('dark-mode');
            const icons = document.querySelectorAll('.dark-mode-toggle i');
            icons.forEach(icon => {
                icon.classList.remove('fa-moon');
                icon.classList.add('fa-sun');
            });
        }

        // Close mobile menu when clicking outside
        document.addEventListener('click', function(event) {
            const navbar = document.getElementById('mainNav');
            const navbarToggler = navbar.querySelector('.navbar-toggler');
            const navbarCollapse = navbar.querySelector('.navbar-collapse');
            
            if (navbarCollapse.classList.contains('show') && 
                !navbar.contains(event.target)) {
                navbarToggler.click();
            }
        });

        // Auto-close mobile menu when clicking a nav link
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', function() {
                const navbarCollapse = document.querySelector('.navbar-collapse');
                if (navbarCollapse.classList.contains('show')) {
                    document.querySelector('.navbar-toggler').click();
                }
            });
        });

        // Add loading state to buttons
        document.querySelectorAll('.btn-nav').forEach(button => {
            if (button.tagName === 'A') {
                button.addEventListener('click', function(e) {
                    if (!this.classList.contains('dropdown-toggle')) {
                        const originalText = this.innerHTML;
                        this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
                        this.style.pointerEvents = 'none';
                        
                        // Revert after 2 seconds if still on same page (fallback)
                        setTimeout(() => {
                            this.innerHTML = originalText;
                            this.style.pointerEvents = 'auto';
                        }, 2000);
                    }
                });
            }
        });

        // Enhanced dropdown animations
        document.querySelectorAll('.dropdown').forEach(dropdown => {
            dropdown.addEventListener('show.bs.dropdown', function () {
                this.querySelector('.dropdown-menu').style.opacity = '0';
                this.querySelector('.dropdown-menu').style.transform = 'translateY(-10px)';
            });
            
            dropdown.addEventListener('shown.bs.dropdown', function () {
                this.querySelector('.dropdown-menu').style.transition = 'opacity 0.2s ease, transform 0.2s ease';
                this.querySelector('.dropdown-menu').style.opacity = '1';
                this.querySelector('.dropdown-menu').style.transform = 'translateY(0)';
            });
        });
    </script>
</body>
</html>