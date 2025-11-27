<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$page_title = "Contact Us";

// Handle form submission
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error_message = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } else {
        // Save to database or send email
        try {
            $stmt = $pdo->prepare("
                INSERT INTO contact_messages (name, email, phone, subject, message, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$name, $email, $phone, $subject, $message]);
            $success_message = "Thank you for contacting us! We'll get back to you soon.";
            
            // Clear form
            $_POST = array();
        } catch (PDOException $e) {
            $error_message = "An error occurred. Please try again later.";
            error_log("Contact form error: " . $e->getMessage());
        }
    }
}

include 'includes/header.php';
?>

<style>
    :root {
        --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        --success-gradient: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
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
        padding: 5rem 0 3rem;
        position: relative;
        overflow: hidden;
    }
    
    .hero-section::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -20%;
        width: 600px;
        height: 600px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
    }
    
    .hero-section::after {
        content: '';
        position: absolute;
        bottom: -30%;
        left: -10%;
        width: 400px;
        height: 400px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
    }
    
    .hero-content {
        position: relative;
        z-index: 2;
        color: white;
        text-align: center;
    }
    
    .hero-content h1 {
        font-size: 3.5rem;
        font-weight: 800;
        margin-bottom: 1rem;
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
    }
    
    .hero-content p {
        font-size: 1.25rem;
        opacity: 0.95;
        max-width: 600px;
        margin: 0 auto;
    }
    
    .contact-container {
        margin-top: -3rem;
        margin-bottom: 4rem;
        position: relative;
        z-index: 3;
    }
    
    .contact-card {
        background: white;
        border-radius: var(--border-radius);
        box-shadow: var(--card-shadow-hover);
        overflow: hidden;
    }
    
    .contact-info-section {
        background: linear-gradient(135deg, #f8f9ff 0%, #f0f4ff 100%);
        padding: 3rem;
    }
    
    .section-title {
        font-size: 2rem;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 1.5rem;
    }
    
    .contact-item {
        display: flex;
        align-items: flex-start;
        gap: 1.5rem;
        margin-bottom: 2rem;
        padding: 1.5rem;
        background: white;
        border-radius: 12px;
        transition: var(--transition);
    }
    
    .contact-item:hover {
        transform: translateX(10px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
    }
    
    .contact-icon {
        width: 60px;
        height: 60px;
        background: var(--primary-gradient);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.5rem;
        flex-shrink: 0;
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
    }
    
    .contact-details h4 {
        font-size: 1.125rem;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 0.5rem;
    }
    
    .contact-details p {
        color: #6b7280;
        margin: 0;
        font-size: 1rem;
    }
    
    .contact-details a {
        color: #667eea;
        text-decoration: none;
        font-weight: 600;
    }
    
    .contact-details a:hover {
        text-decoration: underline;
    }
    
    .social-links {
        display: flex;
        gap: 1rem;
        margin-top: 2rem;
    }
    
    .social-link {
        width: 50px;
        height: 50px;
        background: white;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #667eea;
        font-size: 1.25rem;
        transition: var(--transition);
        text-decoration: none;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }
    
    .social-link:hover {
        background: var(--primary-gradient);
        color: white;
        transform: translateY(-5px);
        box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
    }
    
    .contact-form-section {
        padding: 3rem;
    }
    
    .form-group {
        margin-bottom: 1.5rem;
    }
    
    .form-label {
        display: block;
        font-weight: 600;
        color: #1f2937;
        margin-bottom: 0.5rem;
        font-size: 0.95rem;
    }
    
    .form-label .required {
        color: #dc2626;
    }
    
    .form-control {
        width: 100%;
        padding: 0.875rem 1.25rem;
        border: 2px solid #e5e7eb;
        border-radius: 12px;
        font-size: 1rem;
        transition: var(--transition);
        background: #f9fafb;
    }
    
    .form-control:focus {
        outline: none;
        border-color: #667eea;
        background: white;
        box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
    }
    
    textarea.form-control {
        resize: vertical;
        min-height: 150px;
    }
    
    .submit-btn {
        background: var(--primary-gradient);
        color: white;
        padding: 1rem 2.5rem;
        border-radius: 12px;
        font-weight: 700;
        font-size: 1.125rem;
        border: none;
        cursor: pointer;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        gap: 0.75rem;
        width: 100%;
        justify-content: center;
    }
    
    .submit-btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 28px rgba(102, 126, 234, 0.4);
    }
    
    .submit-btn:disabled {
        opacity: 0.6;
        cursor: not-allowed;
        transform: none;
    }
    
    .alert {
        padding: 1rem 1.5rem;
        border-radius: 12px;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        font-weight: 600;
    }
    
    .alert-success {
        background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
        color: #065f46;
        border-left: 4px solid #10b981;
    }
    
    .alert-danger {
        background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
        color: #991b1b;
        border-left: 4px solid #dc2626;
    }
    
    .map-section {
        background: white;
        border-radius: var(--border-radius);
        padding: 3rem;
        box-shadow: var(--card-shadow);
        margin-bottom: 4rem;
    }
    
    .map-container {
        width: 100%;
        height: 400px;
        border-radius: 12px;
        overflow: hidden;
        background: linear-gradient(135deg, #f8f9ff 0%, #f0f4ff 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px dashed #667eea;
    }
    
    .map-placeholder {
        text-align: center;
        color: #6b7280;
    }
    
    .map-placeholder i {
        font-size: 4rem;
        color: #667eea;
        margin-bottom: 1rem;
    }
    
    .faq-section {
        background: white;
        border-radius: var(--border-radius);
        padding: 3rem;
        box-shadow: var(--card-shadow);
        margin-bottom: 4rem;
    }
    
    .faq-item {
        border-bottom: 1px solid #e5e7eb;
        padding: 1.5rem 0;
    }
    
    .faq-item:last-child {
        border-bottom: none;
    }
    
    .faq-question {
        font-weight: 700;
        color: #1f2937;
        font-size: 1.125rem;
        margin-bottom: 0.75rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    
    .faq-question i {
        color: #667eea;
    }
    
    .faq-answer {
        color: #6b7280;
        line-height: 1.6;
    }
    
    @media (max-width: 768px) {
        .hero-content h1 {
            font-size: 2.5rem;
        }
        
        .contact-info-section,
        .contact-form-section {
            padding: 2rem;
        }
        
        .contact-item {
            flex-direction: column;
            text-align: center;
        }
        
        .contact-item:hover {
            transform: translateY(-5px);
        }
        
        .social-links {
            justify-content: center;
        }
    }
</style>

<div class="hero-section">
    <div class="container">
        <div class="hero-content">
            <h1>Get in Touch</h1>
            <p>We're here to help! Reach out to us with any questions, concerns, or feedback.</p>
        </div>
    </div>
</div>

<div class="container contact-container">
    <div class="contact-card">
        <div class="row g-0">
            <div class="col-lg-5">
                <div class="contact-info-section">
                    <h2 class="section-title">Contact Information</h2>
                    <p class="text-muted mb-4">Fill out the form and our team will get back to you within 24 hours.</p>
                    
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div class="contact-details">
                            <h4>Visit Us</h4>
                            <p>Kampala Road, Plot 123<br>Kampala, Uganda</p>
                        </div>
                    </div>
                    
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-phone-alt"></i>
                        </div>
                        <div class="contact-details">
                            <h4>Call Us</h4>
                            <p><a href="tel:+256700000000">+256 700 000 000</a><br>
                            <a href="tel:+256750000000">+256 750 000 000</a></p>
                        </div>
                    </div>
                    
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="contact-details">
                            <h4>Email Us</h4>
                            <p><a href="mailto:info@busbooking.com">info@busbooking.com</a><br>
                            <a href="mailto:support@busbooking.com">support@busbooking.com</a></p>
                        </div>
                    </div>
                    
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="contact-details">
                            <h4>Working Hours</h4>
                            <p>Monday - Saturday: 6:00 AM - 10:00 PM<br>
                            Sunday: 7:00 AM - 8:00 PM</p>
                        </div>
                    </div>
                    
                    <div class="social-links">
                        <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-whatsapp"></i></a>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-7">
                <div class="contact-form-section">
                    <h2 class="section-title">Send us a Message</h2>
                    
                    <?php if ($success_message): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <?php echo $success_message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error_message): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle"></i>
                            <?php echo $error_message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" id="contactForm">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Full Name <span class="required">*</span></label>
                                    <input type="text" name="name" class="form-control" required 
                                           value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                                           placeholder="John Doe">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Email Address <span class="required">*</span></label>
                                    <input type="email" name="email" class="form-control" required 
                                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                           placeholder="john@example.com">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Phone Number</label>
                                    <input type="tel" name="phone" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                                           placeholder="+256 700 000 000">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Subject <span class="required">*</span></label>
                                    <input type="text" name="subject" class="form-control" required 
                                           value="<?php echo htmlspecialchars($_POST['subject'] ?? ''); ?>"
                                           placeholder="How can we help?">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Message <span class="required">*</span></label>
                            <textarea name="message" class="form-control" required 
                                      placeholder="Tell us more about your inquiry..."><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                        </div>
                        
                        <button type="submit" class="submit-btn">
                            <i class="fas fa-paper-plane"></i>
                            Send Message
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <div class="map-section">
        <h2 class="section-title text-center mb-4">Find Us</h2>
        <div class="map-container">
            <div class="map-placeholder">
                <i class="fas fa-map-marked-alt"></i>
                <p>Map will be loaded here</p>
                <small class="text-muted">Kampala Road, Kampala, Uganda</small>
            </div>
        </div>
    </div>
    
    <div class="faq-section">
        <h2 class="section-title text-center mb-4">Frequently Asked Questions</h2>
        
        <div class="faq-item">
            <div class="faq-question">
                <i class="fas fa-question-circle"></i>
                How do I book a bus ticket?
            </div>
            <div class="faq-answer">
                You can book a ticket by visiting our booking page, selecting your route, date, and preferred bus. Complete the payment process to confirm your booking.
            </div>
        </div>
        
        <div class="faq-item">
            <div class="faq-question">
                <i class="fas fa-question-circle"></i>
                Can I cancel or modify my booking?
            </div>
            <div class="faq-answer">
                Yes, you can cancel or modify your booking through the "My Bookings" page. Cancellation fees may apply depending on how close to the departure date you cancel.
            </div>
        </div>
        
        <div class="faq-item">
            <div class="faq-question">
                <i class="fas fa-question-circle"></i>
                What payment methods do you accept?
            </div>
            <div class="faq-answer">
                We accept Mobile Money (MTN, Airtel), Credit/Debit Cards, and Cash payments at our offices.
            </div>
        </div>
        
        <div class="faq-item">
            <div class="faq-question">
                <i class="fas fa-question-circle"></i>
                How early should I arrive at the bus station?
            </div>
            <div class="faq-answer">
                We recommend arriving at least 30 minutes before your scheduled departure time to allow for check-in and boarding.
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('contactForm').addEventListener('submit', function(e) {
    const submitBtn = this.querySelector('.submit-btn');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
});
</script>

<?php include 'includes/footer.php'; ?>