<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$page_title = "About Us";
include 'includes/header.php';
?>

<style>
    :root {
        --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        --success-gradient: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        --info-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        --warning-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        --card-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
        --card-shadow-hover: 0 20px 40px rgba(0, 0, 0, 0.12);
        --border-radius: 16px;
        --transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    body {
        background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        min-height: 100vh;
    }
    
    .hero-section {
        background: var(--primary-gradient);
        padding: 6rem 0 4rem;
        position: relative;
        overflow: hidden;
    }
    
    .hero-section::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -20%;
        width: 700px;
        height: 700px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
    }
    
    .hero-section::after {
        content: '';
        position: absolute;
        bottom: -40%;
        left: -15%;
        width: 500px;
        height: 500px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
    }
    
    .hero-content {
        position: relative;
        z-index: 2;
        color: white;
        text-align: center;
        max-width: 900px;
        margin: 0 auto;
    }
    
    .hero-content h1 {
        font-size: 4rem;
        font-weight: 800;
        margin-bottom: 1.5rem;
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
    }
    
    .hero-content p {
        font-size: 1.5rem;
        opacity: 0.95;
        line-height: 1.6;
    }
    
    .story-section {
        background: white;
        border-radius: var(--border-radius);
        padding: 4rem;
        margin: -3rem auto 4rem;
        max-width: 1200px;
        box-shadow: var(--card-shadow-hover);
        position: relative;
        z-index: 3;
    }
    
    .section-title {
        font-size: 2.5rem;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 1.5rem;
        position: relative;
        display: inline-block;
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
    
    .story-content {
        font-size: 1.125rem;
        line-height: 1.8;
        color: #4b5563;
    }
    
    .stats-section {
        padding: 4rem 0;
    }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 2rem;
    }
    
    .stat-card {
        background: white;
        border-radius: var(--border-radius);
        padding: 3rem 2rem;
        text-align: center;
        box-shadow: var(--card-shadow);
        transition: var(--transition);
        position: relative;
        overflow: hidden;
    }
    
    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: var(--primary-gradient);
    }
    
    .stat-card:hover {
        transform: translateY(-10px);
        box-shadow: var(--card-shadow-hover);
    }
    
    .stat-icon {
        width: 80px;
        height: 80px;
        background: linear-gradient(135deg, #f8f9ff 0%, #e8ecff 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1.5rem;
        font-size: 2rem;
        color: #667eea;
    }
    
    .stat-number {
        font-size: 3rem;
        font-weight: 800;
        background: var(--primary-gradient);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        margin-bottom: 0.5rem;
    }
    
    .stat-label {
        font-size: 1.125rem;
        color: #6b7280;
        font-weight: 600;
    }
    
    .values-section {
        padding: 4rem 0;
    }
    
    .values-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 2rem;
    }
    
    .value-card {
        background: white;
        border-radius: var(--border-radius);
        padding: 2.5rem;
        box-shadow: var(--card-shadow);
        transition: var(--transition);
    }
    
    .value-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--card-shadow-hover);
    }
    
    .value-icon {
        width: 70px;
        height: 70px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        margin-bottom: 1.5rem;
        color: white;
    }
    
    .value-card:nth-child(1) .value-icon {
        background: var(--primary-gradient);
    }
    
    .value-card:nth-child(2) .value-icon {
        background: var(--success-gradient);
    }
    
    .value-card:nth-child(3) .value-icon {
        background: var(--info-gradient);
    }
    
    .value-card:nth-child(4) .value-icon {
        background: var(--warning-gradient);
    }
    
    .value-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 1rem;
    }
    
    .value-description {
        color: #6b7280;
        line-height: 1.6;
        font-size: 1rem;
    }
    
    .team-section {
        padding: 4rem 0;
        background: white;
    }
    
    .team-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 2.5rem;
    }
    
    .team-card {
        text-align: center;
        transition: var(--transition);
    }
    
    .team-card:hover .team-image {
        transform: scale(1.05);
    }
    
    .team-image-wrapper {
        width: 200px;
        height: 200px;
        margin: 0 auto 1.5rem;
        border-radius: 50%;
        overflow: hidden;
        border: 5px solid transparent;
        background: var(--primary-gradient);
        padding: 5px;
        position: relative;
    }
    
    .team-image {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        background: linear-gradient(135deg, #f8f9ff 0%, #e8ecff 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 4rem;
        color: #667eea;
        transition: var(--transition);
    }
    
    .team-name {
        font-size: 1.5rem;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 0.5rem;
    }
    
    .team-role {
        color: #667eea;
        font-weight: 600;
        font-size: 1rem;
        margin-bottom: 1rem;
    }
    
    .team-bio {
        color: #6b7280;
        font-size: 0.95rem;
        line-height: 1.6;
    }
    
    .timeline-section {
        padding: 4rem 0;
    }
    
    .timeline {
        position: relative;
        max-width: 900px;
        margin: 0 auto;
    }
    
    .timeline::before {
        content: '';
        position: absolute;
        left: 50%;
        transform: translateX(-50%);
        width: 4px;
        height: 100%;
        background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
        border-radius: 2px;
    }
    
    .timeline-item {
        display: flex;
        margin-bottom: 3rem;
        position: relative;
    }
    
    .timeline-item:nth-child(odd) {
        flex-direction: row;
    }
    
    .timeline-item:nth-child(even) {
        flex-direction: row-reverse;
    }
    
    .timeline-content {
        background: white;
        border-radius: var(--border-radius);
        padding: 2rem;
        width: 45%;
        box-shadow: var(--card-shadow);
        transition: var(--transition);
    }
    
    .timeline-content:hover {
        transform: translateY(-5px);
        box-shadow: var(--card-shadow-hover);
    }
    
    .timeline-year {
        font-size: 1.5rem;
        font-weight: 800;
        background: var(--primary-gradient);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        margin-bottom: 0.75rem;
    }
    
    .timeline-title {
        font-size: 1.25rem;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 0.75rem;
    }
    
    .timeline-description {
        color: #6b7280;
        line-height: 1.6;
    }
    
    .timeline-dot {
        position: absolute;
        left: 50%;
        transform: translateX(-50%);
        width: 20px;
        height: 20px;
        background: white;
        border: 4px solid #667eea;
        border-radius: 50%;
        top: 2rem;
        z-index: 2;
    }
    
    .cta-section {
        background: var(--primary-gradient);
        padding: 5rem 0;
        text-align: center;
        color: white;
        position: relative;
        overflow: hidden;
    }
    
    .cta-section::before {
        content: '';
        position: absolute;
        top: -30%;
        right: -10%;
        width: 400px;
        height: 400px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
    }
    
    .cta-content {
        position: relative;
        z-index: 2;
    }
    
    .cta-title {
        font-size: 3rem;
        font-weight: 800;
        margin-bottom: 1.5rem;
    }
    
    .cta-description {
        font-size: 1.25rem;
        opacity: 0.95;
        margin-bottom: 2.5rem;
        max-width: 700px;
        margin-left: auto;
        margin-right: auto;
    }
    
    .cta-buttons {
        display: flex;
        gap: 1.5rem;
        justify-content: center;
        flex-wrap: wrap;
    }
    
    .cta-btn {
        padding: 1.25rem 3rem;
        border-radius: 12px;
        font-weight: 700;
        font-size: 1.125rem;
        border: none;
        cursor: pointer;
        transition: var(--transition);
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.75rem;
    }
    
    .cta-btn-primary {
        background: white;
        color: #667eea;
    }
    
    .cta-btn-primary:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 28px rgba(0, 0, 0, 0.3);
    }
    
    .cta-btn-secondary {
        background: rgba(255, 255, 255, 0.2);
        color: white;
        border: 2px solid white;
        backdrop-filter: blur(10px);
    }
    
    .cta-btn-secondary:hover {
        background: rgba(255, 255, 255, 0.3);
        transform: translateY(-5px);
    }
    
    @media (max-width: 768px) {
        .hero-content h1 {
            font-size: 2.5rem;
        }
        
        .hero-content p {
            font-size: 1.125rem;
        }
        
        .story-section {
            padding: 2.5rem 1.5rem;
        }
        
        .section-title {
            font-size: 2rem;
        }
        
        .stats-grid,
        .values-grid,
        .team-grid {
            grid-template-columns: 1fr;
        }
        
        .timeline::before {
            left: 20px;
        }
        
        .timeline-item {
            flex-direction: row !important;
        }
        
        .timeline-content {
            width: calc(100% - 60px);
            margin-left: 60px;
        }
        
        .timeline-dot {
            left: 20px;
        }
        
        .cta-title {
            font-size: 2rem;
        }
        
        .cta-buttons {
            flex-direction: column;
            align-items: center;
        }
        
        .cta-btn {
            width: 100%;
            max-width: 300px;
            justify-content: center;
        }
    }
</style>

<div class="hero-section">
    <div class="container">
        <div class="hero-content">
            <h1>About Our Journey</h1>
            <p>Transforming bus travel in Uganda with innovation, reliability, and exceptional service since our inception.</p>
        </div>
    </div>
</div>

<div class="container">
    <div class="story-section">
        <h2 class="section-title">Our Story</h2>
        <div class="story-content">
            <p class="mb-4">
                Founded with a vision to revolutionize public transportation in Uganda, our bus booking platform has grown from a simple idea into a comprehensive solution that connects thousands of travelers with their destinations every day.
            </p>
            <p class="mb-4">
                We recognized the challenges faced by travelers—long queues, uncertainty about seat availability, and the lack of a reliable booking system. With determination and innovation, we set out to create a platform that would make bus travel as simple as a few clicks.
            </p>
            <p>
                Today, we proudly serve routes across Uganda, partnering with trusted bus operators to provide safe, comfortable, and affordable travel options. Our commitment to excellence drives us to continuously improve and expand our services, ensuring that every journey with us is memorable for all the right reasons.
            </p>
        </div>
    </div>
</div>

<div class="stats-section">
    <div class="container">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-number">2+</div>
                <div class="stat-label">Happy Customers</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-bus"></i>
                </div>
                <div class="stat-number">3+</div>
                <div class="stat-label">Active Buses</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-route"></i>
                </div>
                <div class="stat-number">8+</div>
                <div class="stat-label">Routes Covered</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stat-number">4.8</div>
                <div class="stat-label">Average Rating</div>
            </div>
        </div>
    </div>
</div>

<div class="values-section">
    <div class="container">
        <h2 class="section-title text-center mb-5">Our Core Values</h2>
        <div class="values-grid">
            <div class="value-card">
                <div class="value-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h3 class="value-title">Safety First</h3>
                <p class="value-description">
                    We prioritize the safety and security of our passengers above all else. Our partner buses undergo regular maintenance and safety checks to ensure worry-free travel.
                </p>
            </div>
            
            <div class="value-card">
                <div class="value-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <h3 class="value-title">Reliability</h3>
                <p class="value-description">
                    Punctuality matters. We work with operators who value your time and maintain strict schedules, so you can plan your journey with confidence.
                </p>
            </div>
            
            <div class="value-card">
                <div class="value-icon">
                    <i class="fas fa-smile"></i>
                </div>
                <h3 class="value-title">Customer Satisfaction</h3>
                <p class="value-description">
                    Your comfort and satisfaction drive everything we do. From easy booking to 24/7 support, we're committed to delivering exceptional service.
                </p>
            </div>
            
            <div class="value-card">
                <div class="value-icon">
                    <i class="fas fa-lightbulb"></i>
                </div>
                <h3 class="value-title">Innovation</h3>
                <p class="value-description">
                    We embrace technology to make travel better. Our platform evolves continuously with new features designed to enhance your booking experience.
                </p>
            </div>
        </div>
    </div>
</div>

<div class="team-section">
    <div class="container">
        <h2 class="section-title text-center mb-5">Meet Our Team</h2>
        <div class="team-grid">
            <div class="team-card">
                <div class="team-image-wrapper">
                    <div class="team-image">
                        <i class="fas fa-user"></i>
                    </div>
                </div>
                <h3 class="team-name">ZZIWA VINCENT</h3>
                <p class="team-role">Chief Executive Officer</p>
                <p class="team-bio">Visionary leader with 15+ years in transportation and technology sectors.</p>
            </div>
            
            <div class="team-card">
                <div class="team-image-wrapper">
                    <div class="team-image">
                        <i class="fas fa-user"></i>
                    </div>
                </div>
                <h3 class="team-name">BOSCO AMBA</h3>
                <p class="team-role">Chief Technology Officer</p>
                <p class="team-bio">Tech innovator passionate about creating seamless digital experiences.</p>
            </div>
            
            <div class="team-card">
                <div class="team-image-wrapper">
                    <div class="team-image">
                        <i class="fas fa-user"></i>
                    </div>
                </div>
                <h3 class="team-name">KIGUNDU ABDUL</h3>
                <p class="team-role">Head of Operations</p>
                <p class="team-bio">Operations expert ensuring smooth daily operations and customer satisfaction.</p>
            </div>
            
            <div class="team-card">
                <div class="team-image-wrapper">
                    <div class="team-image">
                        <i class="fas fa-user"></i>
                    </div>
                </div>
                <h3 class="team-name">ISAAC MUYI</h3>
                <p class="team-role">Customer Success Manager</p>
                <p class="team-bio">Dedicated to creating amazing experiences for every customer.</p>
            </div>
        </div>
    </div>
</div>

<div class="timeline-section">
    <div class="container">
        <h2 class="section-title text-center mb-5">Our Journey</h2>
        <div class="timeline">
            <div class="timeline-item">
                <div class="timeline-content">
                    <div class="timeline-year">2025</div>
                    <h3 class="timeline-title">The Beginning</h3>
                    <p class="timeline-description">
                        Founded with a mission to digitize bus travel in Uganda. Started with 5 buses and 10 routes.
                    </p>
                </div>
                <div class="timeline-dot"></div>
            </div>
            
            <div class="timeline-item">
                <div class="timeline-content">
                    <div class="timeline-year">2028</div>
                    <h3 class="timeline-title">Rapid Growth</h3>
                    <p class="timeline-description">
                        Expanded to 50+ routes and partnered with 20 bus operators across the country.
                    </p>
                </div>
                <div class="timeline-dot"></div>
            </div>
            
            <div class="timeline-item">
                <div class="timeline-content">
                    <div class="timeline-year">2030</div>
                    <h3 class="timeline-title">Mobile Innovation</h3>
                    <p class="timeline-description">
                        Launched mobile app with advanced features including seat selection and mobile money integration.
                    </p>
                </div>
                <div class="timeline-dot"></div>
            </div>
            
            <div class="timeline-item">
                <div class="timeline-content">
                    <div class="timeline-year">2024</div>
                    <h3 class="timeline-title">Market Leader</h3>
                    <p class="timeline-description">
                        Reached 50,000+ customers and became Uganda's most trusted bus booking platform.
                    </p>
                </div>
                <div class="timeline-dot"></div>
            </div>
            
            <div class="timeline-item">
                <div class="timeline-content">
                    <div class="timeline-year">2025</div>
                    <h3 class="timeline-title">Future Forward</h3>
                    <p class="timeline-description">
                        Expanding to East Africa with new routes and introducing eco-friendly electric buses.
                    </p>
                </div>
                <div class="timeline-dot"></div>
            </div>
        </div>
    </div>
</div>

<div class="cta-section">
    <div class="container">
        <div class="cta-content">
            <h2 class="cta-title">Ready to Start Your Journey?</h2>
            <p class="cta-description">
                Join thousands of satisfied travelers who trust us for their bus booking needs. Experience the difference of modern, hassle-free travel.
            </p>
            <div class="cta-buttons">
                <a href="booking.php" class="cta-btn cta-btn-primary">
                    <i class="fas fa-ticket-alt"></i>
                    Book a Ticket
                </a>
                <a href="contact.php" class="cta-btn cta-btn-secondary">
                    <i class="fas fa-phone"></i>
                    Contact Us
                </a>
            </div>
        </div>
    </div>
</div>

<script>
// Animate stats on scroll
const observerOptions = {
    threshold: 0.5,
    rootMargin: '0px'
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            const statNumber = entry.target.querySelector('.stat-number');
            const finalValue = statNumber.textContent;
            
            if (!statNumber.classList.contains('animated')) {
                animateValue(statNumber, finalValue);
                statNumber.classList.add('animated');
            }
        }
    });
}, observerOptions);

document.querySelectorAll('.stat-card').forEach(card => {
    observer.observe(card);
});

function animateValue(element, finalValue) {
    const duration = 2000;
    const isDecimal = finalValue.includes('.');
    const hasPlus = finalValue.includes('+');
    const numericValue = parseFloat(finalValue.replace(/[^0-9.]/g, ''));
    
    let startValue = 0;
    const increment = numericValue / (duration / 16);
    
    const timer = setInterval(() => {
        startValue += increment;
        if (startValue >= numericValue) {
            startValue = numericValue;
            clearInterval(timer);
        }
        
        let displayValue = isDecimal ? startValue.toFixed(1) : Math.floor(startValue);
        if (finalValue.includes('K')) displayValue += 'K';
        if (hasPlus) displayValue += '+';
        
        element.textContent = displayValue;
    }, 16);
}

// Animate timeline items on scroll
const timelineObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
        }
    });
}, { threshold: 0.2 });

document.querySelectorAll('.timeline-item').forEach((item, index) => {
    item.style.opacity = '0';
    item.style.transform = 'translateY(30px)';
    item.style.transition = `all 0.6s ease ${index * 0.1}s`;
    timelineObserver.observe(item);
});
</script>

<?php include 'includes/footer.php'; ?>