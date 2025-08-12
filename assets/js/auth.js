// Authentication JavaScript functionality
document.addEventListener('DOMContentLoaded', function() {
    // Initialize password strength checker
    initPasswordStrength();
    
    // Initialize form validation
    initFormValidation();
    
    // Initialize password toggle
    initPasswordToggle();
    
    // Initialize social login buttons
    initSocialLogin();
    
    // Initialize two-factor authentication
    initTwoFactorAuth();
});

// Password visibility toggle
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const toggle = input.parentElement.querySelector('.password-toggle i');
    
    if (input.type === 'password') {
        input.type = 'text';
        toggle.classList.remove('fa-eye');
        toggle.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        toggle.classList.remove('fa-eye-slash');
        toggle.classList.add('fa-eye');
    }
}

// Initialize password toggle functionality
function initPasswordToggle() {
    document.querySelectorAll('.password-toggle').forEach(toggle => {
        toggle.addEventListener('click', function(e) {
            e.preventDefault();
            const input = this.parentElement.querySelector('input');
            const icon = this.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    });
}

// Password strength checker
function initPasswordStrength() {
    const passwordInput = document.getElementById('password');
    const strengthBar = document.querySelector('.strength-fill');
    const strengthText = document.querySelector('.strength-text');
    
    if (!passwordInput || !strengthBar) return;
    
    passwordInput.addEventListener('input', function() {
        const password = this.value;
        const strength = calculatePasswordStrength(password);
        
        // Remove all strength classes
        strengthBar.className = 'strength-fill';
        
        if (password.length === 0) {
            strengthText.textContent = 'Password strength';
            return;
        }
        
        switch (strength.level) {
            case 1:
                strengthBar.classList.add('weak');
                strengthText.textContent = 'Weak password';
                strengthText.style.color = '#ff4757';
                break;
            case 2:
                strengthBar.classList.add('fair');
                strengthText.textContent = 'Fair password';
                strengthText.style.color = '#ffa502';
                break;
            case 3:
                strengthBar.classList.add('good');
                strengthText.textContent = 'Good password';
                strengthText.style.color = '#3742fa';
                break;
            case 4:
                strengthBar.classList.add('strong');
                strengthText.textContent = 'Strong password';
                strengthText.style.color = '#00ff88';
                break;
            default:
                strengthText.textContent = 'Password strength';
                strengthText.style.color = '#888';
        }
    });
}

// Calculate password strength
function calculatePasswordStrength(password) {
    let score = 0;
    const checks = {
        length: password.length >= 8,
        lowercase: /[a-z]/.test(password),
        uppercase: /[A-Z]/.test(password),
        numbers: /\d/.test(password),
        special: /[@$!%*?&]/.test(password),
        longEnough: password.length >= 12
    };
    
    // Count passed checks
    Object.values(checks).forEach(check => {
        if (check) score++;
    });
    
    // Determine strength level
    let level = 0;
    if (score >= 2) level = 1; // Weak
    if (score >= 3) level = 2; // Fair
    if (score >= 4) level = 3; // Good
    if (score >= 5) level = 4; // Strong
    
    return {
        score,
        level,
        checks
    };
}

// Form validation
function initFormValidation() {
    const forms = document.querySelectorAll('.auth-form');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validateForm(this)) {
                e.preventDefault();
            } else {
                // Show loading state
                this.classList.add('loading');
                const submitBtn = this.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                }
            }
        });
        
        // Real-time validation
        const inputs = form.querySelectorAll('input[required]');
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                validateField(this);
            });
            
            input.addEventListener('input', function() {
                if (this.classList.contains('error')) {
                    validateField(this);
                }
            });
        });
    });
}

// Validate entire form
function validateForm(form) {
    let isValid = true;
    const inputs = form.querySelectorAll('input[required]');
    
    inputs.forEach(input => {
        if (!validateField(input)) {
            isValid = false;
        }
    });
    
    // Additional validations for registration form
    if (form.querySelector('#confirm_password')) {
        const password = form.querySelector('#password').value;
        const confirmPassword = form.querySelector('#confirm_password').value;
        
        if (password !== confirmPassword) {
            showFieldError(form.querySelector('#confirm_password'), 'Passwords do not match');
            isValid = false;
        }
    }
    
    return isValid;
}

// Validate individual field
function validateField(field) {
    const value = field.value.trim();
    const type = field.type;
    const name = field.name;
    
    // Clear previous errors
    clearFieldError(field);
    
    // Required field check
    if (field.hasAttribute('required') && !value) {
        showFieldError(field, 'This field is required');
        return false;
    }
    
    // Email validation
    if (type === 'email' && value) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(value)) {
            showFieldError(field, 'Please enter a valid email address');
            return false;
        }
    }
    
    // Password validation
    if (name === 'password' && value) {
        if (value.length < 8) {
            showFieldError(field, 'Password must be at least 8 characters long');
            return false;
        }
        
        const strength = calculatePasswordStrength(value);
        if (strength.level < 2) {
            showFieldError(field, 'Password is too weak');
            return false;
        }
    }
    
    return true;
}

// Show field error
function showFieldError(field, message) {
    field.classList.add('error');
    
    // Remove existing error message
    const existingError = field.parentElement.querySelector('.field-error');
    if (existingError) {
        existingError.remove();
    }
    
    // Add error message
    const errorElement = document.createElement('div');
    errorElement.className = 'field-error';
    errorElement.textContent = message;
    errorElement.style.color = '#ff4757';
    errorElement.style.fontSize = '0.875rem';
    errorElement.style.marginTop = '0.25rem';
    
    field.parentElement.appendChild(errorElement);
}

// Clear field error
function clearFieldError(field) {
    field.classList.remove('error');
    const errorElement = field.parentElement.querySelector('.field-error');
    if (errorElement) {
        errorElement.remove();
    }
}

// Initialize social login
function initSocialLogin() {
    const googleBtn = document.querySelector('.social-btn[data-provider="google"]');
    const appleBtn = document.querySelector('.social-btn[data-provider="apple"]');
    
    // For demo purposes, show coming soon message
    document.querySelectorAll('.social-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            showToast('Social login coming soon!', 'info');
        });
    });
}

// Two-factor authentication
function initTwoFactorAuth() {
    const tfaInputs = document.querySelectorAll('.tfa-input');
    
    if (tfaInputs.length > 0) {
        tfaInputs.forEach((input, index) => {
            input.addEventListener('input', function(e) {
                // Only allow numbers
                this.value = this.value.replace(/[^0-9]/g, '');
                
                // Move to next input if current is filled
                if (this.value.length === 1 && index < tfaInputs.length - 1) {
                    tfaInputs[index + 1].focus();
                }
                
                // Check if all inputs are filled
                const allFilled = Array.from(tfaInputs).every(input => input.value.length === 1);
                if (allFilled) {
                    // Auto-submit the form or enable submit button
                    const form = this.closest('form');
                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        submitBtn.disabled = false;
                    }
                }
            });
            
            input.addEventListener('keydown', function(e) {
                // Handle backspace
                if (e.key === 'Backspace' && this.value === '' && index > 0) {
                    tfaInputs[index - 1].focus();
                }
                
                // Handle arrow keys
                if (e.key === 'ArrowLeft' && index > 0) {
                    tfaInputs[index - 1].focus();
                }
                if (e.key === 'ArrowRight' && index < tfaInputs.length - 1) {
                    tfaInputs[index + 1].focus();
                }
            });
            
            input.addEventListener('paste', function(e) {
                e.preventDefault();
                const pastedData = e.clipboardData.getData('text');
                const numbers = pastedData.replace(/[^0-9]/g, '');
                
                for (let i = 0; i < Math.min(numbers.length, tfaInputs.length - index); i++) {
                    tfaInputs[index + i].value = numbers[i];
                }
                
                // Focus the next empty input or the last input
                const nextIndex = Math.min(index + numbers.length, tfaInputs.length - 1);
                tfaInputs[nextIndex].focus();
            });
        });
    }
}

// Utility function to show toast notifications
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.textContent = message;
    
    // Add toast styles if not already present
    if (!document.querySelector('#toast-styles')) {
        const style = document.createElement('style');
        style.id = 'toast-styles';
        style.textContent = `
            .toast {
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 1rem 1.5rem;
                border-radius: 8px;
                color: white;
                font-weight: 500;
                z-index: 10000;
                animation: slideInRight 0.3s ease-out;
                max-width: 300px;
                word-wrap: break-word;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            }
            .toast-info { background: #3742fa; }
            .toast-success { background: #00ff88; color: #000; }
            .toast-warning { background: #ffa502; color: #000; }
            .toast-error { background: #ff4757; }
            @keyframes slideInRight {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            @keyframes slideOutRight {
                from { transform: translateX(0); opacity: 1; }
                to { transform: translateX(100%); opacity: 0; }
            }
        `;
        document.head.appendChild(style);
    }
    
    document.body.appendChild(toast);
    
    // Remove toast after 5 seconds
    setTimeout(() => {
        toast.style.animation = 'slideOutRight 0.3s ease-out';
        setTimeout(() => {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 300);
    }, 5000);
}

// Handle form errors from server
function handleServerError(message) {
    showToast(message, 'error');
    
    // Remove loading state from forms
    document.querySelectorAll('.auth-form.loading').forEach(form => {
        form.classList.remove('loading');
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = false;
        }
    });
}

// Auto-focus first input on page load
document.addEventListener('DOMContentLoaded', function() {
    const firstInput = document.querySelector('.auth-form input:first-of-type');
    if (firstInput) {
        firstInput.focus();
    }
});
