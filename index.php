<?php
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === 'admin' && $password === 'admin123') {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $username;
        header('Location: dashboard.php');
        exit();
    } else {
        $error = 'Invalid username or password.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DNN Micro Gas Station</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

:root {
    --bg: #fff8fa;
    --card: #ffffff;
    --text: #3b2730;
    --sub: #8b6f78;
    --border: #efd6df;
    --accent: #b76e85;
    --accent-dark: #96546a;
    --accent-soft: #f7e6ec;
    --soft: #fff1f5;
    --shadow: 0 20px 50px rgba(183, 110, 133, 0.16);
}

body {
    min-height: 100vh;
    background:
        radial-gradient(circle at top left, rgba(183, 110, 133, 0.16), transparent 34%),
        radial-gradient(circle at bottom right, rgba(150, 84, 106, 0.12), transparent 32%),
        var(--bg);
    color: var(--text);
    font-family: 'DM Sans', sans-serif;
}

.page {
    min-height: 100vh;
    display: grid;
    grid-template-columns: 1.15fr 0.85fr;
}

.hero {
    padding: 48px 64px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.brand {
    display: flex;
    align-items: center;
    gap: 14px;
}

.brand-mark {
    width: 46px;
    height: 46px;
    border-radius: 16px;
    background: var(--accent);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    letter-spacing: 1px;
}

.brand-name {
    font-size: 16px;
    font-weight: 800;
    color: var(--text);
}

.brand-sub {
    font-size: 12px;
    color: var(--sub);
    margin-top: 3px;
}

.hero-content {
    max-width: 680px;
    padding: 70px 0;
}

.tag {
    display: inline-flex;
    padding: 9px 14px;
    border-radius: 999px;
    background: var(--accent-soft);
    color: var(--accent-dark);
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 0.7px;
    text-transform: uppercase;
    margin-bottom: 22px;
}

.hero-title {
    font-size: clamp(42px, 6vw, 76px);
    line-height: 1.02;
    font-weight: 800;
    letter-spacing: -2px;
    color: var(--text);
    margin-bottom: 22px;
}

.hero-text {
    font-size: 17px;
    line-height: 1.8;
    color: var(--sub);
    max-width: 560px;
}

.features {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
    margin-top: 34px;
}

.feature-card {
    background: rgba(255, 255, 255, 0.72);
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 20px;
    box-shadow: 0 10px 24px rgba(183, 110, 133, 0.08);
}

.feature-title {
    font-size: 14px;
    font-weight: 800;
    margin-bottom: 8px;
}

.feature-text {
    font-size: 13px;
    line-height: 1.6;
    color: var(--sub);
}

.footer-note {
    font-size: 12px;
    color: var(--sub);
}

.login-side {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 42px;
    background: linear-gradient(180deg, rgba(255,255,255,0.7), rgba(255,241,245,0.9));
    border-left: 1px solid var(--border);
}

.login-card {
    width: 100%;
    max-width: 430px;
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 28px;
    padding: 34px;
    box-shadow: var(--shadow);
}

.login-header {
    margin-bottom: 26px;
}

.login-title {
    font-size: 26px;
    font-weight: 800;
    margin-bottom: 8px;
}

.login-subtitle {
    font-size: 14px;
    color: var(--sub);
    line-height: 1.6;
}

.error-msg {
    background: #fff0f2;
    border: 1px solid #e7bcc9;
    color: #9b3f50;
    padding: 13px 15px;
    border-radius: 14px;
    font-size: 14px;
    margin-bottom: 18px;
}

.form-group {
    margin-bottom: 18px;
}

label {
    display: block;
    font-size: 13px;
    font-weight: 800;
    color: var(--text);
    margin-bottom: 8px;
}

input {
    width: 100%;
    padding: 14px 15px;
    border: 1px solid var(--border);
    border-radius: 15px;
    background: #ffffff;
    color: var(--text);
    font-family: 'DM Sans', sans-serif;
    font-size: 14px;
    outline: none;
    transition: 0.2s ease;
}

input:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 4px rgba(183, 110, 133, 0.12);
}

.btn-login {
    width: 100%;
    border: none;
    border-radius: 15px;
    padding: 14px 16px;
    background: var(--accent);
    color: #ffffff;
    font-family: 'DM Sans', sans-serif;
    font-size: 14px;
    font-weight: 800;
    cursor: pointer;
    transition: 0.2s ease;
    margin-top: 6px;
}

.btn-login:hover {
    background: var(--accent-dark);
}

.system-note {
    margin-top: 20px;
    padding: 16px;
    border-radius: 18px;
    background: var(--soft);
    border: 1px solid var(--border);
    font-size: 13px;
    color: var(--sub);
    line-height: 1.6;
}

@media (max-width: 980px) {
    .page {
        grid-template-columns: 1fr;
    }

    .hero {
        padding: 36px 24px;
    }

    .hero-content {
        padding: 48px 0 28px;
    }

    .features {
        grid-template-columns: 1fr;
    }

    .login-side {
        border-left: none;
        border-top: 1px solid var(--border);
        padding: 28px 20px 42px;
    }
}
</style>
</head>

<body>
<div class="page">
    <section class="hero">
        <div class="brand">
            <div class="brand-mark">DNN</div>
            <div>
                <div class="brand-name">DNN Micro Gas Station</div>
                <div class="brand-sub">Fuel Stock-In Inventory System</div>
            </div>
        </div>

        <div class="hero-content">
            <div class="tag">Inventory Monitoring Platform</div>

            <h1 class="hero-title">
                Manage fuel stock-ins with clarity and control.
            </h1>

            <p class="hero-text">
                A simple and organized system for tracking fuel deliveries, monitoring stock levels, managing suppliers, and recording employee-handled transactions.
            </p>

            <div class="features">
                <div class="feature-card">
                    <div class="feature-title">Stock-In Records</div>
                    <div class="feature-text">Record delivered fuel quantities with supplier and employee details.</div>
                </div>

                <div class="feature-card">
                    <div class="feature-title">Inventory Overview</div>
                    <div class="feature-text">Monitor current fuel levels for premium, diesel, and unleaded products.</div>
                </div>

                <div class="feature-card">
                    <div class="feature-title">Admin Control</div>
                    <div class="feature-text">Centralized access for managing products, suppliers, and employees.</div>
                </div>
            </div>
        </div>

        <div class="footer-note">
            DNN Micro Gas Station Inventory Management System
        </div>
    </section>

    <section class="login-side">
        <div class="login-card">
            <div class="login-header">
                <div class="login-title">Admin Login</div>
                <div class="login-subtitle">Sign in to access the dashboard and manage gas station inventory records.</div>
            </div>

            <?php if ($error): ?>
                <div class="error-msg"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input 
                        type="text" 
                        id="username"
                        name="username" 
                        placeholder="Enter admin username" 
                        autocomplete="off" 
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input 
                        type="password" 
                        id="password"
                        name="password" 
                        placeholder="Enter password" 
                        required
                    >
                </div>

                <button type="submit" class="btn-login">Sign In</button>
            </form>

            <div class="system-note">
                Access is intended for authorized personnel responsible for fuel stock-in monitoring and inventory management.
            </div>
        </div>
    </section>
</div>
</body>
</html>