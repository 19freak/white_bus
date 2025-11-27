<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Whitebus Uganda</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #1a56db;
            --primary-dark: #1e3a8a;
            --secondary: #0e4a9fff;
            --dark: #1f2937;
            --light: #f9fafb;
            --gray: #6b7280;
            --border: #e5e7eb;
        }
        
        * {
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f8fafc 0%, #e5e7eb 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        
        .register-container {
            max-width: 550px;
            width: 100%;
            margin: 0 auto;
        }
        
        .register-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--border);
            overflow: hidden;
        }
        
        .register-header {
            background: linear-gradient(135deg, var(--secondary) 0%, #047857 100%);
            color: white;
            padding: 2.5rem 2rem;
            text-align: center;
        }
        
        .register-header h2 {
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .register-header p {
            opacity: 0.9;
            margin-bottom: 0;
        }
        
        .register-body {
            padding: 2.5rem 2rem;
        }
        
        .form-label {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.75rem;
        }
        
        .input-group {
            margin-bottom: 1.5rem;
        }
        
        .input-group-text {
            background-color: #f8fafc;
            border: 1px solid var(--border);
            border-right: none;
            color: var(--gray);
        }
        
        .form-control {
            border: 1px solid var(--border);
            border-left: none;
            padding: 0.75rem 1rem;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            box-shadow: 0 0 0 3px rgba(26, 86, 219, 0.15);
            border-color: var(--primary);
        }
        
        .btn-primary {
            background-color: var(--secondary);
            border-color: var(--secondary);
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            background-color: #047857;
            border-color: #047857;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(14, 159, 110, 0.2);
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            padding: 1rem 1.25rem;
        }
        
        .alert-danger {
            background-color: rgba(239, 68, 68, 0.1);
            color: #dc2626;
        }
        
        .alert-success {
            background-color: rgba(16, 185, 129, 0.1);
            color: #047857;
        }
        
        .register-footer {
            text-align: center;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--border);
        }
        
        .register-footer a {
            color: var(--secondary);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }
        
        .register-footer a:hover {
            color: #047857;
        }
        
        .brand-logo {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .brand-logo a {
            font-weight: 700;
            font-size: 1.75rem;
            color: var(--primary);
            text-decoration: none;
        }
        
        .password-strength {
            height: 4px;
            background: #e5e7eb;
            border-radius: 2px;
            margin-top: 0.5rem;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            width: 0%;
            transition: all 0.3s ease;
            border-radius: 2px;
        }
        
        .password-requirements {
            font-size: 0.875rem;
            color: var(--gray);
            margin-top: 0.5rem;
        }
        
        .requirement {
            display: flex;
            align-items: center;
            margin-bottom: 0.25rem;
        }
        
        .requirement i {
            font-size: 0.75rem;
            margin-right: 0.5rem;
        }
        
        .requirement.met {
            color: var(--secondary);
        }
        
        .requirement.unmet {
            color: var(--gray);
        }
        
        @media (max-width: 576px) {
            .register-container {
                padding: 0 1rem;
            }
            
            .register-header,
            .register-body {
                padding: 2rem 1.5rem;
            }
        }
    </style>
</head>
<body>
    <?php
    // Database connection and session start
    session_start();
    require_once 'includes/config.php';
    require_once 'includes/functions.php';
    
    // Redirect if already logged in
    if (isset($_SESSION['user_id'])) {
        header('Location: index.php');
        exit;
    }
    
    $error = '';
    $success = '';
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $fullName = $smartBus->sanitizeInput($_POST['full_name']);
        $email = $smartBus->sanitizeInput($_POST['email']);
        $phone = $smartBus->sanitizeInput($_POST['phone']);
        $password = $_POST['password'];
        $confirmPassword = $_POST['confirm_password'];
        
        // Validation
        if (empty($fullName) || empty($email) || empty($phone) || empty($password)) {
            $error = 'All fields are required.';
        } elseif (!$smartBus->validateEmail($email)) {
            $error = 'Please enter a valid email address.';
        } elseif (!$smartBus->validatePhone($phone)) {
            $error = 'Please enter a valid phone number.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } else {
            try {
                // Check if email already exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                
                if ($stmt->rowCount() > 0) {
                    $error = 'Email already exists. Please use a different email.';
                } else {
                    // Hash password
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Insert new user
                    $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, password, role) VALUES (?, ?, ?, ?, 'user')");
                    $stmt->execute([$fullName, $email, $phone, $hashedPassword]);
                    
                    if ($stmt->rowCount() > 0) {
                        $success = 'Registration successful! You can now login.';
                        
                        // Clear form fields
                        $fullName = $email = $phone = '';
                    } else {
                        $error = 'Registration failed. Please try again.';
                    }
                }
            } catch (PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
    ?>
    
    <div class="container">
        <div class="brand-logo">
            <a href="index.php"><i class="fas fa-bus me-2"></i>WhiteTerminal Uganda</a>
        </div>
        
        <div class="register-container">
            <div class="register-card">
                <div class="register-header">
                    <h2><i class="fas fa-user-plus me-2"></i>Create Account</h2>
                    <p>Join thousands of travelers using Whitebus Uganda</p>
                </div>
                
                <div class="register-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <div><?php echo htmlspecialchars($error); ?></div>
                            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            <div><?php echo htmlspecialchars($success); ?></div>
                            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" class="needs-validation" novalidate>
                        <div class="mb-4">
                            <label class="form-label">Full Name</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                <input type="text" class="form-control" name="full_name" placeholder="Enter your full name" 
                                       value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>" required>
                            </div>
                            <div class="invalid-feedback">Please enter your full name.</div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                <input type="email" class="form-control" name="email" placeholder="Enter your email address" 
                                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                            </div>
                            <div class="invalid-feedback">Please enter a valid email address.</div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">Phone Number</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                <input type="tel" class="form-control" name="phone" placeholder="Enter your phone number" 
                                       value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" required>
                            </div>
                            <div class="invalid-feedback">Please enter a valid phone number.</div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" name="password" id="password" placeholder="Create a password" required>
                            </div>
                            <div class="password-strength">
                                <div class="password-strength-bar" id="password-strength-bar"></div>
                            </div>
                            <div class="password-requirements">
                                <div class="requirement unmet" id="length-req">
                                    <i class="fas fa-circle"></i> At least 6 characters
                                </div>
                            </div>
                            <div class="invalid-feedback">Please enter a password.</div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">Confirm Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" name="confirm_password" id="confirm-password" placeholder="Confirm your password" required>
                            </div>
                            <div class="invalid-feedback">Please confirm your password.</div>
                            <div class="mt-2" id="password-match-message"></div>
                        </div>
                        
                        <div class="d-grid mb-4">
                            <button type="submit" class="btn btn-primary btn-lg py-3">
                                <i class="fas fa-user-plus me-2"></i> Create Account
                            </button>
                        </div>
                    </form>
                    
                    <div class="register-footer">
                        <p class="mb-0">Already have an account? <a href="login.php" class="fw-bold">Sign in here</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation
        (function () {
            'use strict'
            var forms = document.querySelectorAll('.needs-validation')
            Array.prototype.slice.call(forms)
                .forEach(function (form) {
                    form.addEventListener('submit', function (event) {
                        if (!form.checkValidity()) {
                            event.preventDefault()
                            event.stopPropagation()
                        }
                        form.classList.add('was-validated')
                    }, false)
                })
        })()
        
        // Add focus effects to form inputs
        document.addEventListener('DOMContentLoaded', function() {
            const inputs = document.querySelectorAll('.form-control');
            
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.querySelector('.input-group-text').style.borderColor = '#1a56db';
                    this.parentElement.querySelector('.input-group-text').style.backgroundColor = '#f0f4ff';
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.querySelector('.input-group-text').style.borderColor = '';
                    this.parentElement.querySelector('.input-group-text').style.backgroundColor = '';
                });
            });
            
            // Password strength indicator
            const passwordInput = document.getElementById('password');
            const passwordStrengthBar = document.getElementById('password-strength-bar');
            const lengthReq = document.getElementById('length-req');
            
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                
                // Check password length
                if (password.length >= 6) {
                    lengthReq.classList.remove('unmet');
                    lengthReq.classList.add('met');
                    lengthReq.innerHTML = '<i class="fas fa-check-circle"></i> At least 6 characters';
                    passwordStrengthBar.style.width = '100%';
                    passwordStrengthBar.style.background = '#0e9f6e';
                } else {
                    lengthReq.classList.remove('met');
                    lengthReq.classList.add('unmet');
                    lengthReq.innerHTML = '<i class="fas fa-circle"></i> At least 6 characters';
                    passwordStrengthBar.style.width = (password.length / 6 * 100) + '%';
                    passwordStrengthBar.style.background = '#ef4444';
                }
            });
            
            // Password match validation
            const confirmPasswordInput = document.getElementById('confirm-password');
            const passwordMatchMessage = document.getElementById('password-match-message');
            
            confirmPasswordInput.addEventListener('input', function() {
                const password = passwordInput.value;
                const confirmPassword = this.value;
                
                if (confirmPassword === '') {
                    passwordMatchMessage.innerHTML = '';
                } else if (password === confirmPassword) {
                    passwordMatchMessage.innerHTML = '<div class="text-success small"><i class="fas fa-check-circle me-1"></i> Passwords match</div>';
                } else {
                    passwordMatchMessage.innerHTML = '<div class="text-danger small"><i class="fas fa-times-circle me-1"></i> Passwords do not match</div>';
                }
            });
        });
    </script>
</body>
</html>