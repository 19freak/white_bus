<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$reference = isset($_GET['ref']) ? $smartBus->sanitizeInput($_GET['ref']) : '';
$booking = $smartBus->getBookingByReference($reference);

// Validate booking exists and belongs to the user
if (!$booking || $booking['user_id'] != $_SESSION['user_id']) {
    header('Location: booking.php');
    exit;
}

// Check if booking is already paid
if ($booking['payment_status'] == 'Paid') {
    header('Location: booking_confirmation.php?ref=' . $reference);
    exit;
}

$page_title = "Payment - " . $reference;
include 'includes/header.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $reference = $smartBus->sanitizeInput($_POST['reference']);
    $payment_method = $smartBus->sanitizeInput($_POST['payment_method']);
    $phone = isset($_POST['phone']) ? $smartBus->sanitizeInput($_POST['phone']) : '';
    
    // Validate payment method
    $valid_methods = ['mtn', 'airtel', 'paypal', 'cash'];
    if (!in_array($payment_method, $valid_methods)) {
        $error = "Please select a valid payment method.";
    } elseif (($payment_method == 'mtn' || $payment_method == 'airtel') && empty($phone)) {
        $error = "Please enter your phone number for mobile money payment.";
    } else {
        // Process payment
        $payment_success = $smartBus->processPayment($reference, $payment_method, $phone);
        
        if ($payment_success) {
            // Redirect to confirmation page
            header('Location: booking_confirmation.php?ref=' . $reference . '&payment=success');
            exit;
        } else {
            $error = "Payment processing failed. Please try again.";
        }
    }
}
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <!-- Error Alert -->
            <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="card shadow-lg border-0">
                <div class="card-header bg-gradient-primary text-white text-center py-4">
                    <h3 class="mb-0"><i class="fas fa-credit-card me-2"></i> Complete Your Payment</h3>
                    <p class="mb-0 mt-2">Booking Reference: <strong><?php echo $reference; ?></strong></p>
                </div>
                <div class="card-body p-5">
                    <div class="row">
                        <!-- Booking Details -->
                        <div class="col-md-6 mb-4">
                            <h5 class="mb-4 border-bottom pb-2">Booking Summary</h5>
                            <div class="booking-details">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Bus:</span>
                                    <span class="fw-semibold"><?php echo htmlspecialchars($booking['bus_name']); ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Route:</span>
                                    <span class="fw-semibold"><?php echo htmlspecialchars($booking['from_location']); ?> → <?php echo htmlspecialchars($booking['to_location']); ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Travel Date:</span>
                                    <span class="fw-semibold"><?php echo date('M j, Y', strtotime($booking['travel_date'])); ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Departure Time:</span>
                                    <span class="fw-semibold"><?php echo htmlspecialchars($booking['departure_time']); ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Seat Number:</span>
                                    <span class="fw-semibold"><?php echo $booking['seat_number']; ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Passenger:</span>
                                    <span class="fw-semibold"><?php echo htmlspecialchars($booking['passenger_name']); ?></span>
                                </div>
                                <div class="d-flex justify-content-between mt-3 pt-3 border-top">
                                    <span class="text-muted">Total Amount:</span>
                                    <span class="text-success fw-bold fs-5">UGX <?php echo number_format($booking['fare']); ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Payment Methods -->
                        <div class="col-md-6 mb-4">
                            <h5 class="mb-4 border-bottom pb-2">Payment Method</h5>
                            
                            <form method="POST" action="payment.php?ref=<?php echo $reference; ?>" id="paymentForm">
                                <input type="hidden" name="reference" value="<?php echo $reference; ?>">
                                
                                <div class="payment-options">
                                    <!-- MTN Mobile Money -->
                                    <div class="card payment-method-card mb-3">
                                        <div class="card-body">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="payment_method" id="mtn" value="mtn" required>
                                                <label class="form-check-label w-100" for="mtn">
                                                    <div class="d-flex align-items-center">
                                                        <div class="payment-icon bg-warning rounded-circle d-flex align-items-center justify-content-center me-3">
                                                            <i class="fas fa-mobile-alt text-white"></i>
                                                        </div>
                                                        <div>
                                                            <h6 class="mb-1">MTN Mobile Money</h6>
                                                            <small class="text-muted">Pay using your MTN mobile money account</small>
                                                        </div>
                                                    </div>
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Airtel Money -->
                                    <div class="card payment-method-card mb-3">
                                        <div class="card-body">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="payment_method" id="airtel" value="airtel" required>
                                                <label class="form-check-label w-100" for="airtel">
                                                    <div class="d-flex align-items-center">
                                                        <div class="payment-icon bg-danger rounded-circle d-flex align-items-center justify-content-center me-3">
                                                            <i class="fas fa-mobile-alt text-white"></i>
                                                        </div>
                                                        <div>
                                                            <h6 class="mb-1">Airtel Money</h6>
                                                            <small class="text-muted">Pay using your Airtel money account</small>
                                                        </div>
                                                    </div>
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- PayPal -->
                                    <div class="card payment-method-card mb-3">
                                        <div class="card-body">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="payment_method" id="paypal" value="paypal" required>
                                                <label class="form-check-label w-100" for="paypal">
                                                    <div class="d-flex align-items-center">
                                                        <div class="payment-icon bg-primary rounded-circle d-flex align-items-center justify-content-center me-3">
                                                            <i class="fab fa-paypal text-white"></i>
                                                        </div>
                                                        <div>
                                                            <h6 class="mb-1">PayPal</h6>
                                                            <small class="text-muted">Pay using PayPal account or card</small>
                                                        </div>
                                                    </div>
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Cash -->
                                    <div class="card payment-method-card">
                                        <div class="card-body">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="payment_method" id="cash" value="cash" required>
                                                <label class="form-check-label w-100" for="cash">
                                                    <div class="d-flex align-items-center">
                                                        <div class="payment-icon bg-success rounded-circle d-flex align-items-center justify-content-center me-3">
                                                            <i class="fas fa-money-bill-wave text-white"></i>
                                                        </div>
                                                        <div>
                                                            <h6 class="mb-1">Cash at Terminal</h6>
                                                            <small class="text-muted">Pay in cash when you board the bus</small>
                                                        </div>
                                                    </div>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Phone Number Input (for mobile money) -->
                                <div class="mt-4" id="phoneSection" style="display: none;">
                                    <div class="card bg-light border-0">
                                        <div class="card-body">
                                            <label class="form-label fw-bold">Mobile Money Phone Number</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-white border-end-0">
                                                    <i class="fas fa-phone text-muted"></i>
                                                </span>
                                                <input type="tel" class="form-control border-start-0" name="phone" id="phone" placeholder="Enter your phone number (e.g., 0772123456)" pattern="[0-9]{10}" maxlength="10">
                                            </div>
                                            <small class="text-muted">Enter your 10-digit phone number without the country code</small>
                                        </div>
                                    </div>
                                </div>

                                <!-- Terms and Conditions -->
                                <div class="form-check mt-4">
                                    <input class="form-check-input" type="checkbox" id="terms" required>
                                    <label class="form-check-label text-muted" for="terms">
                                        I agree to the <a href="terms.php" target="_blank">Terms and Conditions</a> and <a href="privacy.php" target="_blank">Privacy Policy</a>
                                    </label>
                                </div>

                                <!-- Submit Button -->
                                <button type="submit" class="btn btn-success btn-lg w-100 mt-4 py-3" id="payBtn" disabled>
                                    <i class="fas fa-lock me-2"></i> Complete Payment - UGX <?php echo number_format($booking['fare']); ?>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Security Notice -->
            <div class="text-center mt-4">
                <small class="text-muted">
                    <i class="fas fa-shield-alt me-1"></i>
                    Your payment is secure and encrypted. We do not store your payment details.
                </small>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const paymentRadios = document.querySelectorAll('input[name="payment_method"]');
    const phoneSection = document.getElementById('phoneSection');
    const phoneInput = document.getElementById('phone');
    const termsCheckbox = document.getElementById('terms');
    const payBtn = document.getElementById('payBtn');
    const paymentForm = document.getElementById('paymentForm');

    // Toggle phone number input for mobile money
    paymentRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            if (this.value === 'mtn' || this.value === 'airtel') {
                phoneSection.style.display = 'block';
                phoneInput.required = true;
            } else {
                phoneSection.style.display = 'none';
                phoneInput.required = false;
                phoneInput.value = '';
            }
            updatePayButton();
        });
    });

    // Enable/disable pay button based on terms acceptance
    termsCheckbox.addEventListener('change', updatePayButton);

    function updatePayButton() {
        const paymentSelected = document.querySelector('input[name="payment_method"]:checked');
        const termsAccepted = termsCheckbox.checked;
        
        payBtn.disabled = !(paymentSelected && termsAccepted);
    }

    // Form validation
    paymentForm.addEventListener('submit', function(e) {
        const paymentMethod = document.querySelector('input[name="payment_method"]:checked');
        
        if (!paymentMethod) {
            e.preventDefault();
            alert('Please select a payment method.');
            return;
        }

        if ((paymentMethod.value === 'mtn' || paymentMethod.value === 'airtel') && !phoneInput.value) {
            e.preventDefault();
            alert('Please enter your phone number for mobile money payment.');
            return;
        }

        // Validate phone number format for Uganda
        if (phoneInput.value && !/^[0-9]{10}$/.test(phoneInput.value)) {
            e.preventDefault();
            alert('Please enter a valid 10-digit phone number.');
            return;
        }

        // Show loading state
        payBtn.disabled = true;
        payBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Processing Payment...';
    });
});
</script>

<style>
.payment-method-card {
    border: 2px solid #e9ecef;
    transition: all 0.3s ease;
    cursor: pointer;
}

.payment-method-card:hover {
    border-color: #1a56db;
    transform: translateY(-2px);
}

.payment-method-card .form-check-input:checked ~ .card-body {
    background-color: rgba(26, 86, 219, 0.05);
}

.payment-icon {
    width: 40px;
    height: 40px;
}

.booking-details {
    background: #f8f9fa;
    border-radius: 10px;
    padding: 1.5rem;
}
</style>

<?php
include 'includes/footer.php';
?>