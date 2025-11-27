<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartBus Uganda - Professional Bus Booking</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #1a56db;
            --primary-dark: #1e3a8a;
            --secondary: #0e9f6e;
            --dark: #1f2937;
            --light: #f9fafb;
            --gray: #6b7280;
            --border: #e5e7eb;
        }
        
        * {
            font-family: 'Inter', sans-serif;
        }
        
        body {
            color: var(--dark);
            background-color: #ffffff;
            overflow-x: hidden;
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            color: var(--primary);
        }
        
        .navbar-nav .nav-link {
            font-weight: 500;
            color: var(--dark);
            margin: 0 0.5rem;
            transition: color 0.3s;
        }
        
        .navbar-nav .nav-link:hover {
            color: var(--primary);
        }
        
        .btn-primary {
            background-color: var(--primary);
            border-color: var(--primary);
            font-weight: 500;
            padding: 0.6rem 1.5rem;
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(26, 86, 219, 0.2);
        }
        
        .btn-outline-primary {
            color: var(--primary);
            border-color: var(--primary);
            font-weight: 500;
        }
        
        .btn-outline-primary:hover {
            background-color: var(--primary);
            border-color: var(--primary);
        }
        
        .hero-section {
            background: linear-gradient(135deg, #f8fafc 0%, #e5e7eb 100%);
            padding: 6rem 0 4rem;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 50%;
            height: 100%;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0,0 L100,0 L100,100 Z" fill="%231a56db" opacity="0.03"/></svg>');
            background-size: cover;
        }
        
        .hero-title {
            font-weight: 700;
            font-size: 3.5rem;
            line-height: 1.1;
            margin-bottom: 1.5rem;
            color: var(--dark);
        }
        
        .hero-subtitle {
            font-size: 1.25rem;
            color: var(--gray);
            margin-bottom: 2rem;
            line-height: 1.6;
        }
        
        .search-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--border);
            padding: 2rem;
            margin-top: 2rem;
        }
        
        .section-title {
            font-weight: 700;
            font-size: 2.5rem;
            text-align: center;
            margin-bottom: 1rem;
            color: var(--dark);
        }
        
        .section-subtitle {
            font-size: 1.1rem;
            text-align: center;
            color: var(--gray);
            margin-bottom: 3rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .feature-card {
            background: white;
            border-radius: 12px;
            border: 1px solid var(--border);
            padding: 2rem;
            height: 100%;
            transition: all 0.3s;
            text-align: center;
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.08);
            border-color: var(--primary);
        }
        
        .feature-icon {
            width: 70px;
            height: 70px;
            margin: 0 auto 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: rgba(26, 86, 219, 0.08);
            color: var(--primary);
            font-size: 1.75rem;
        }
        
        .feature-card h5 {
            font-weight: 600;
            margin-bottom: 1rem;
        }
        
        .feature-card p {
            color: var(--gray);
            line-height: 1.6;
        }
        
        .route-card {
            background: white;
            border-radius: 12px;
            border: 1px solid var(--border);
            padding: 1.5rem;
            height: 100%;
            transition: all 0.3s;
        }
        
        .route-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            border-color: var(--primary);
        }
        
        .route-header {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .route-icon {
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: rgba(26, 86, 219, 0.08);
            color: var(--primary);
            font-size: 1.25rem;
            margin-right: 1rem;
        }
        
        .route-title {
            font-weight: 600;
            font-size: 1.25rem;
            margin: 0;
        }
        
        .route-details {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1.5rem;
        }
        
        .route-detail {
            text-align: center;
        }
        
        .route-detail .label {
            font-size: 0.875rem;
            color: var(--gray);
            margin-bottom: 0.25rem;
        }
        
        .route-detail .value {
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        .price {
            font-weight: 700;
            font-size: 1.5rem;
            color: var(--primary);
            text-align: center;
            margin-bottom: 1.5rem;
        }
        
        .stats-section {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 5rem 0;
        }
        
        .stat-card {
            text-align: center;
            padding: 1.5rem;
        }
        
        .stat-card i {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            opacity: 0.9;
        }
        
        .stat-card h3 {
            font-weight: 700;
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }
        
        .stat-card p {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        
        .cta-section {
            background: var(--light);
            padding: 5rem 0;
            text-align: center;
        }
        
        .cta-title {
            font-weight: 700;
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        
        .cta-subtitle {
            font-size: 1.1rem;
            color: var(--gray);
            margin-bottom: 2rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .footer {
            background: var(--dark);
            color: white;
            padding: 4rem 0 2rem;
        }
        
        .footer h5 {
            font-weight: 600;
            margin-bottom: 1.5rem;
        }
        
        .footer ul {
            list-style: none;
            padding: 0;
        }
        
        .footer ul li {
            margin-bottom: 0.75rem;
        }
        
        .footer ul li a {
            color: #d1d5db;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .footer ul li a:hover {
            color: white;
        }
        
        .copyright {
            border-top: 1px solid #374151;
            padding-top: 2rem;
            margin-top: 3rem;
            text-align: center;
            color: #9ca3af;
        }
        
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .hero-section::before {
                width: 100%;
                opacity: 0.05;
            }
        }
    </style>
</head>
<body>
    <?php 
    // Check if header file exists before including
    if (file_exists('includes/header.php')) {
        include 'includes/header.php';
    } else {
        // Fallback header if include file is missing
        echo '<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm py-3">
            <div class="container">
                <a class="navbar-brand" href="index.php">
                    <i class="fas fa-bus me-2"></i>SmartBus Uganda
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav ms-auto">
                        <li class="nav-item"><a class="nav-link active" href="index.php">Home</a></li>
                        <li class="nav-item"><a class="nav-link" href="routes.php">Routes</a></li>
                        <li class="nav-item"><a class="nav-link" href="booking.php">Book Now</a></li>
                        <li class="nav-item"><a class="nav-link" href="about.php">About</a></li>
                        <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                    </ul>
                </div>
            </div>
        </nav>';
    }
    ?>

    <!-- Hero Section -->
 <section class="hero-section" style="background: linear-gradient(135deg, #1e3a8a, #5583e6ff); padding: 80px 0; color: white;">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 mb-5 mb-lg-0">
                <h1 class="hero-title" style="font-size: 3.5rem; font-weight: 800; line-height: 1.2; margin-bottom: 1.5rem; text-shadow: 2px 2px 4px rgba(0,0,0,0.5);">
                    Travel Across Uganda with Comfort &amp; Safety
                </h1>
                <p class="hero-subtitle" style="font-size: 1.25rem; line-height: 1.6; margin-bottom: 2rem; opacity: 0.95; text-shadow: 1px 1px 2px rgba(0,0,0,0.5);">
                    Book your bus tickets online with ease. Experience reliable, comfortable, and affordable travel across Uganda's most popular routes.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="booking.php" class="btn btn-primary btn-lg px-4" style="font-size: 1.1rem; font-weight: 600; padding: 12px 24px; border-radius: 8px; background: #007bff; border: 2px solid #007bff; transition: all 0.3s ease;">
                        <i class="fas fa-ticket-alt me-2"></i> Book Now
                    </a>
                    <a href="#routes" class="btn btn-outline-primary btn-lg px-4" style="font-size: 1.1rem; font-weight: 600; padding: 12px 24px; border-radius: 8px; color: white; border: 2px solid white; transition: all 0.3s ease;">
                        <i class="fas fa-route me-2"></i> View Routes
                    </a>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="search-card" style="background: rgba(255, 255, 255, 0.95); padding: 2rem; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); backdrop-filter: blur(10px);">
                    <h4 class="mb-4" style="font-size: 1.5rem; font-weight: 700; color: #2c3e50; text-align: center;">
                        Find Your Trip
                    </h4>

                    <form id="searchForm" action="booking.php" method="GET">
                        <div class="row g-3">
                            <!-- From -->
                            <div class="col-md-6">
                                <label for="from" class="form-label fw-semibold" style="font-size: 0.9rem; color: #2c3e50; display: block; margin-bottom: 0.5rem;">
                                    From
                                </label>
                                <select id="from" class="form-select" name="from" required style="font-size: 1rem; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; background: white;">
                                    <option value="">Select departure</option>
                                    <option value="Kampala">Kampala</option>
                                    <option value="Mbarara">Mbarara</option>
                                    <option value="Gulu">Gulu</option>
                                    <option value="Jinja">Jinja</option>
                                    <option value="Arua">Arua</option>
                                    <option value="Fort Portal">Fort Portal</option>
                                    <option value="Masaka">Masaka</option>
                                </select>
                            </div>

                            <!-- To -->
                            <div class="col-md-6">
                                <label for="to" class="form-label fw-semibold" style="font-size: 0.9rem; color: #2c3e50; display: block; margin-bottom: 0.5rem;">
                                    To
                                </label>
                                <select id="to" class="form-select" name="to" required style="font-size: 1rem; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; background: white;">
                                    <option value="">Select destination</option>
                                    <option value="Kampala">Kampala</option>
                                    <option value="Mbarara">Mbarara</option>
                                    <option value="Gulu">Gulu</option>
                                    <option value="Jinja">Jinja</option>
                                    <option value="Arua">Arua</option>
                                    <option value="Fort Portal">Fort Portal</option>
                                    <option value="Masaka">Masaka</option>
                                </select>
                            </div>

                            <!-- Date -->
                            <div class="col-md-6">
                                <label for="date" class="form-label" style="font-size: 0.9rem; color: #2c3e50; display: block; margin-bottom: 0.5rem;">
                                    Departure Date
                                </label>
                                <input type="date" id="date" class="form-control" name="date" 
                                       min="<?php echo date('Y-m-d'); ?>" required style="font-size: 1rem; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px;">
                            </div>

                            <!-- Passengers -->
                            <div class="col-md-6">
                                <label for="passengers" class="form-label" style="font-size: 0.9rem; color: #2c3e50; display: block; margin-bottom: 0.5rem;">
                                    Passengers
                                </label>
                                <select id="passengers" class="form-select" name="passengers" required style="font-size: 1rem; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; background: white;">
                                    <option value="1">1 Passenger</option>
                                    <option value="2">2 Passengers</option>
                                    <option value="3">3 Passengers</option>
                                    <option value="4">4 Passengers</option>
                                </select>
                            </div>

                            <!-- Submit -->
                            <div class="col-12 mt-4">
                                <button type="submit" class="btn btn-primary w-100 py-3" style="font-size: 1.2rem; font-weight: 600; background: linear-gradient(45deg, #007bff, #0056b3); border: none; border-radius: 8px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(0,123,255,0.3);">
                                    <i class="fas fa-search me-2"></i> Search Buses
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <style>
        .hero-section {
            background-color: #1a2a6c;
            padding: 80px 0;
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            /* background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="75" cy="75" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="50" cy="10" r="0.5" fill="rgba(255,255,255,0.1)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>'); */
            opacity: 0.3;
        }
        
        .hero-title {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 3.5rem !important;
            font-weight: 800 !important;
            line-height: 1.2 !important;
            margin-bottom: 1.5rem !important;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5) !important;
        }
        
        .hero-subtitle {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 1.25rem !important;
            line-height: 1.6 !important;
            margin-bottom: 2rem !important;
            opacity: 0.95 !important;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.5) !important;
        }
        
        .btn {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif !important;
            font-weight: 600 !important;
            transition: all 0.3s ease !important;
            border: 2px solid transparent !important;
        }
        
        .form-label {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif !important;
            font-weight: 600 !important;
            color: #2c3e50 !important;
        }
        
        .form-control, .form-select {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif !important;
            font-size: 1rem !important;
            border: 2px solid #e9ecef !important;
            border-radius: 8px !important;
            transition: all 0.3s ease !important;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #007bff !important;
            box-shadow: 0 0 0 0.2rem rgba(0,123,255,0.25) !important;
        }
        
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem !important;
            }
            
            .hero-subtitle {
                font-size: 1.1rem !important;
            }
        }
    </style>
</section>

    <!-- Features Section -->
    <section class="py-5">
        <div class="container">
            <h2 class="section-title">Why Choose SmartBus</h2>
            <p class="section-subtitle">We provide the best travel experience with safety, comfort, and reliability as our top priorities.</p>
            
            <div class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h5>Safe & Secure</h5>
                        <p>Trusted and secure booking platform with verified drivers and well-maintained vehicles for your peace of mind.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <h5>Punctual Service</h5>
                        <p>Reliable and timely departures with real-time tracking to ensure you reach your destination on time.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-headset"></i>
                        </div>
                        <h5>24/7 Support</h5>
                        <p>Round-the-clock customer support to assist you with any queries or concerns at any time.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                        <h5>Easy Booking</h5>
                        <p>Book your tickets online in minutes with our user-friendly platform accessible from any device.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-couch"></i>
                        </div>
                        <h5>Comfortable Rides</h5>
                        <p>Modern buses equipped with comfortable seats, air conditioning, and entertainment for a pleasant journey.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-tag"></i>
                        </div>
                        <h5>Best Prices</h5>
                        <p>Competitive pricing with no hidden fees. Get the best value for your money with our transparent pricing.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Popular Routes -->
    <section class="py-5 bg-light" id="routes">
        <div class="container">
            <h2 class="section-title">Popular Routes</h2>
            <p class="section-subtitle">Travel between Uganda's most popular destinations with comfort and ease.</p>
            
            <div class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <div class="route-card">
                        <div class="route-header">
                            <div class="route-icon">
                                <i class="fas fa-route"></i>
                            </div>
                            <h5 class="route-title">Kampala → Mbarara</h5>
                        </div>
                        <div class="route-details">
                            <div class="route-detail">
                                <div class="label">Duration</div>
                                <div class="value">4 Hours</div>
                            </div>
                            <div class="route-detail">
                                <div class="label">Distance</div>
                                <div class="value">270 km</div>
                            </div>
                            <div class="route-detail">
                                <div class="label">Trips/Day</div>
                                <div class="value">12</div>
                            </div>
                        </div>
                        <div class="price">UGX 15,000</div>
                        <a href="booking.php?from=Kampala&to=Mbarara" class="btn btn-primary w-100">Book This Route</a>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="route-card">
                        <div class="route-header">
                            <div class="route-icon">
                                <i class="fas fa-route"></i>
                            </div>
                            <h5 class="route-title">Kampala → Gulu</h5>
                        </div>
                        <div class="route-details">
                            <div class="route-detail">
                                <div class="label">Duration</div>
                                <div class="value">7 Hours</div>
                            </div>
                            <div class="route-detail">
                                <div class="label">Distance</div>
                                <div class="value">340 km</div>
                            </div>
                            <div class="route-detail">
                                <div class="label">Trips/Day</div>
                                <div class="value">8</div>
                            </div>
                        </div>
                        <div class="price">UGX 20,000</div>
                        <a href="booking.php?from=Kampala&to=Gulu" class="btn btn-primary w-100">Book This Route</a>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="route-card">
                        <div class="route-header">
                            <div class="route-icon">
                                <i class="fas fa-route"></i>
                            </div>
                            <h5 class="route-title">Kampala → Jinja</h5>
                        </div>
                        <div class="route-details">
                            <div class="route-detail">
                                <div class="label">Duration</div>
                                <div class="value">3 Hours</div>
                            </div>
                            <div class="route-detail">
                                <div class="label">Distance</div>
                                <div class="value">120 km</div>
                            </div>
                            <div class="route-detail">
                                <div class="label">Trips/Day</div>
                                <div class="value">15</div>
                            </div>
                        </div>
                        <div class="price">UGX 8,000</div>
                        <a href="booking.php?from=Kampala&to=Jinja" class="btn btn-primary w-100">Book This Route</a>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="route-card">
                        <div class="route-header">
                            <div class="route-icon">
                                <i class="fas fa-route"></i>
                            </div>
                            <h5 class="route-title">Kampala → Fort Portal</h5>
                        </div>
                        <div class="route-details">
                            <div class="route-detail">
                                <div class="label">Duration</div>
                                <div class="value">5 Hours</div>
                            </div>
                            <div class="route-detail">
                                <div class="label">Distance</div>
                                <div class="value">300 km</div>
                            </div>
                            <div class="route-detail">
                                <div class="label">Trips/Day</div>
                                <div class="value">6</div>
                            </div>
                        </div>
                        <div class="price">UGX 18,000</div>
                        <a href="booking.php?from=Kampala&to=Fort Portal" class="btn btn-primary w-100">Book This Route</a>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="route-card">
                        <div class="route-header">
                            <div class="route-icon">
                                <i class="fas fa-route"></i>
                            </div>
                            <h5 class="route-title">Kampala → Arua</h5>
                        </div>
                        <div class="route-details">
                            <div class="route-detail">
                                <div class="label">Duration</div>
                                <div class="value">8 Hours</div>
                            </div>
                            <div class="route-detail">
                                <div class="label">Distance</div>
                                <div class="value">420 km</div>
                            </div>
                            <div class="route-detail">
                                <div class="label">Trips/Day</div>
                                <div class="value">4</div>
                            </div>
                        </div>
                        <div class="price">UGX 25,000</div>
                        <a href="booking.php?from=Kampala&to=Arua" class="btn btn-primary w-100">Book This Route</a>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="route-card">
                        <div class="route-header">
                            <div class="route-icon">
                                <i class="fas fa-route"></i>
                            </div>
                            <h5 class="route-title">Kampala → Masaka</h5>
                        </div>
                        <div class="route-details">
                            <div class="route-detail">
                                <div class="label">Duration</div>
                                <div class="value">2 Hours</div>
                            </div>
                            <div class="route-detail">
                                <div class="label">Distance</div>
                                <div class="value">130 km</div>
                            </div>
                            <div class="route-detail">
                                <div class="label">Trips/Day</div>
                                <div class="value">20</div>
                            </div>
                        </div>
                        <div class="price">UGX 10,000</div>
                        <a href="booking.php?from=Kampala&to=Masaka" class="btn btn-primary w-100">Book This Route</a>
                    </div>
                </div>
            </div>
            
            <div class="text-center mt-5">
                <a href="routes.php" class="btn btn-outline-primary btn-lg">View All Routes</a>
            </div>
        </div>
    </section>

    <!-- Statistics -->
    <section class="stats-section">
        <div class="container">
            <div class="row">
                <div class="col-md-3 col-sm-6">
                    <div class="stat-card">
                        <i class="fas fa-users"></i>
                        <h3>50,000+</h3>
                        <p>Happy Customers</p>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="stat-card">
                        <i class="fas fa-bus"></i>
                        <h3>200+</h3>
                        <p>Modern Buses</p>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="stat-card">
                        <i class="fas fa-route"></i>
                        <h3>50+</h3>
                        <p>Routes Covered</p>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="stat-card">
                        <i class="fas fa-ticket-alt"></i>
                        <h3>1M+</h3>
                        <p>Tickets Booked</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container">
            <h2 class="cta-title">Ready to Travel with Us?</h2>
            <p class="cta-subtitle">Join thousands of satisfied customers who trust SmartBus Uganda for their travel needs. Book your ticket today!</p>
            <a href="booking.php" class="btn btn-primary btn-lg px-5 py-3">
                <i class="fas fa-ticket-alt me-2"></i> Book Your Ticket Now
            </a>
        </div>
    </section>

    <?php 
    // Check if footer file exists before including
    if (file_exists('includes/footer.php')) {
        include 'includes/footer.php';
    } else {
        // Fallback footer if include file is missing
        echo '<footer class="footer">
            <div class="container">
                <div class="row">
                    <div class="col-lg-4 col-md-6 mb-4">
                        <h5>SmartBus Uganda</h5>
                        <p>Your trusted partner for comfortable and reliable bus travel across Uganda.</p>
                    </div>
                    <div class="col-lg-2 col-md-6 mb-4">
                        <h5>Quick Links</h5>
                        <ul>
                            <li><a href="index.php">Home</a></li>
                            <li><a href="routes.php">Routes</a></li>
                            <li><a href="booking.php">Book Now</a></li>
                            <li><a href="about.php">About Us</a></li>
                        </ul>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-4">
                        <h5>Contact Info</h5>
                        <ul>
                            <li><i class="fas fa-phone me-2"></i> +256 700 123456</li>
                            <li><i class="fas fa-envelope me-2"></i> info@smartbus.ug</li>
                            <li><i class="fas fa-map-marker-alt me-2"></i> Kampala, Uganda</li>
                        </ul>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-4">
                        <h5>Follow Us</h5>
                        <div class="d-flex gap-3">
                            <a href="#" class="text-light"><i class="fab fa-facebook-f"></i></a>
                            <a href="#" class="text-light"><i class="fab fa-twitter"></i></a>
                            <a href="#" class="text-light"><i class="fab fa-instagram"></i></a>
                        </div>
                    </div>
                </div>
                <div class="copyright">
                    <p>&copy; 2025 SmartBus Uganda. All rights reserved.</p>
                </div>
            </div>
        </footer>';
    }
    ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('searchForm');
            const fromSelect = document.getElementById('from');
            const toSelect = document.getElementById('to');
            const dateInput = document.getElementById('date');

            // Set minimum date to today
            function setMinDate() {
                const today = new Date();
                const year = today.getFullYear();
                const month = String(today.getMonth() + 1).padStart(2, '0');
                const day = String(today.getDate()).padStart(2, '0');
                const minDate = `${year}-${month}-${day}`;
                
                if (dateInput) {
                    dateInput.min = minDate;
                    // If no value is set, set it to today
                    if (!dateInput.value) {
                        dateInput.value = minDate;
                    }
                }
            }

            // Prevent same departure and destination
            function updateDestinationOptions() {
                if (!fromSelect || !toSelect) return;
                
                const selectedFrom = fromSelect.value;
                const toOptions = toSelect.options;
                
                // Enable all options first
                for (let i = 0; i < toOptions.length; i++) {
                    toOptions[i].disabled = false;
                }
                
                // Disable the selected departure option in destination dropdown
                if (selectedFrom) {
                    for (let i = 0; i < toOptions.length; i++) {
                        if (toOptions[i].value === selectedFrom) {
                            toOptions[i].disabled = true;
                        }
                    }
                    
                    // Clear destination if it matches departure
                    if (toSelect.value === selectedFrom) {
                        toSelect.value = '';
                    }
                }
            }

            // Form validation
            function validateForm(event) {
                const from = fromSelect ? fromSelect.value : '';
                const to = toSelect ? toSelect.value : '';
                const date = dateInput ? dateInput.value : '';
                
                // Check if all fields are filled
                if (!from || !to || !date) {
                    alert('Please fill in all required fields.');
                    event.preventDefault();
                    return false;
                }
                
                // Check if departure and destination are different
                if (from === to) {
                    alert('Departure and destination cannot be the same.');
                    event.preventDefault();
                    return false;
                }
                
                // Check if date is not in the past
                const selectedDate = new Date(date);
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                
                if (selectedDate < today) {
                    alert('Please select a date from today onwards.');
                    event.preventDefault();
                    return false;
                }
                
                return true;
            }

            // Initialize
            setMinDate();
            updateDestinationOptions();
            
            // Event listeners
            if (fromSelect) {
                fromSelect.addEventListener('change', updateDestinationOptions);
            }
            
            if (form) {
                form.addEventListener('submit', validateForm);
            }
        });
    </script>
</body>
</html>