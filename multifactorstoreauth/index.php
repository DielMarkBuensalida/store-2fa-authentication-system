<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sari Sari Store IMS</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
/* ===== BODY (MODERN BACKGROUND) ===== */
body {
    height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    font-family: 'Inter', sans-serif;
    margin: 0;
    overflow: hidden;
}

/* ===== LOGIN CONTAINER ===== */
.login-container {
    width: 900px;
    max-width: 95%;
    background: #ffffff;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 25px 60px rgba(0, 0, 0, 0.15);
    display: flex;
    animation: fadeInUp 0.8s ease-out;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* ===== LEFT PANEL ===== */
.login-left {
    flex: 1;
    background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
    color: white;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    padding: 60px 40px;
    text-align: center;
    position: relative;
}

.login-left::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="50" cy="50" r="2" fill="rgba(255,255,255,0.1)"/></svg>') repeat;
    opacity: 0.1;
}

.login-left h2 {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 10px;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.login-left p {
    font-size: 1.1rem;
    opacity: 0.9;
    margin-bottom: 30px;
}

.store-icon {
    font-size: 4rem;
    margin-bottom: 20px;
    opacity: 0.9;
}

/* ===== RIGHT PANEL ===== */
.login-right {
    flex: 1;
    padding: 60px 50px;
    background: #fafbfc;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.login-right h4 {
    font-size: 1.8rem;
    font-weight: 600;
    color: #1a202c;
    margin-bottom: 8px;
}

.login-right > p {
    color: #718096;
    margin-bottom: 30px;
    font-size: 1rem;
}

/* ===== ALERT ===== */
.alert {
    border-radius: 10px;
    border: none;
    font-size: 0.9rem;
}

/* ===== FORM ELEMENTS ===== */
.form-label {
    font-weight: 500;
    color: #374151;
    margin-bottom: 8px;
    font-size: 0.95rem;
}

.form-control {
    border-radius: 12px;
    padding: 14px 18px;
    border: 2px solid #e2e8f0;
    font-size: 1rem;
    transition: all 0.3s ease;
    background: #ffffff;
}

.form-control:focus {
    border-color: #4f46e5;
    box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
    outline: none;
}

.form-control::placeholder {
    color: #a0aec0;
}

/* ===== PASSWORD WRAPPER ===== */
.password-wrapper {
    position: relative;
}

.toggle-eye {
    position: absolute;
    right: 18px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    color: #a0aec0;
    transition: all 0.3s ease;
    font-size: 1.1rem;
}

.toggle-eye:hover {
    color: #4f46e5;
}

/* ===== BUTTON ===== */
.btn-login {
    background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
    border: none;
    color: white;
    font-weight: 600;
    padding: 14px 20px;
    border-radius: 12px;
    font-size: 1rem;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(79, 70, 229, 0.3);
}

.btn-login:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(79, 70, 229, 0.4);
    background: linear-gradient(135deg, #4338ca 0%, #6d28d9 100%);
}

.btn-login i {
    margin-right: 8px;
}

/* ===== DEMO CREDENTIALS ===== */
.demo-section {
    margin-top: 30px;
    padding: 20px;
    background: #f7fafc;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
}

.demo-section p {
    margin-bottom: 5px;
    font-size: 0.9rem;
    color: #4a5568;
}

.demo-section strong {
    color: #2d3748;
}

/* ===== RESPONSIVE ===== */
@media (max-width: 768px) {
    .login-container {
        flex-direction: column;
        margin: 20px;
        max-width: calc(100% - 40px);
    }
    
    .login-left, .login-right {
        padding: 40px 30px;
    }
    
    .login-left h2 {
        font-size: 2rem;
    }
    
    .store-icon {
        font-size: 3rem;
    }
}

/* ===== SMALL TEXT ===== */
small {
    color: #a0aec0;
    font-size: 0.85rem;
}
</style>
</head>

<body>

<?php
$error = htmlspecialchars($_GET['error'] ?? '', ENT_QUOTES, 'UTF-8');
?>

<div class="login-container">

    <!-- LEFT -->
    <div class="login-left">
        <i class="fa-solid fa-store store-icon"></i>
        <h2>Sari Sari Store</h2>
        <p>Inventory Management System</p>
    </div>

    <!-- RIGHT -->
    <div class="login-right">

        <h4>Welcome Back</h4>
        <p>Please sign in to your account</p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" action="login_process.php">

            <!-- USERNAME -->
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" placeholder="Enter your username" required>
            </div>

            <!-- EMAIL -->
            <div class="mb-3">
                <label class="form-label">OTP Email (Gmail preferred)</label>
                <input type="email" name="email" class="form-control" placeholder="you@gmail.com">
                <small class="text-muted">Enter the email address where your OTP should be received.</small>
            </div>

            <!-- PASSWORD -->
            <div class="mb-3">
                <label class="form-label">Password</label>
                <div class="password-wrapper">
                    <input type="password" name="password" id="password" class="form-control" placeholder="Enter your password" required>
                    <i id="eyeIcon" class="fa-solid fa-eye toggle-eye" onclick="togglePassword()"></i>
                </div>
            </div>

            <button type="submit" class="btn btn-login w-100">
                <i class="fa-solid fa-right-to-bracket"></i> Sign In
            </button>

        </form>

    </div>
</div>

<script>
function togglePassword() {
    const password = document.getElementById("password");
    const eye = document.getElementById("eyeIcon");

    if (password.type === "password") {
        password.type = "text";
        eye.classList.replace("fa-eye", "fa-eye-slash");
    } else {
        password.type = "password";
        eye.classList.replace("fa-eye-slash", "fa-eye");
    }
}
</script>

</body>
</html>