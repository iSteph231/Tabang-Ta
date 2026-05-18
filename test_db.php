<?php
// ============================================================
// TabangTa — AJAX Login Page
// File: login_ajax.php
// Works with your auth.php JSON API
// ============================================================

require_once __DIR__ . '/includes/config.php';

// If already logged in, go to dashboard
if (isLoggedIn()) {
    header('Location: dashboard_ajax.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TabangTa - Login</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            width: 100%;
            max-width: 450px;
        }
        
        .header {
            background: #4a5568;
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 28px;
            margin-bottom: 5px;
        }
        
        .header p {
            opacity: 0.9;
            font-size: 14px;
        }
        
        .content {
            padding: 40px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #4a5568;
            font-weight: 500;
            font-size: 14px;
        }
        
        input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        button {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        button:hover:not(:disabled) {
            transform: translateY(-2px);
        }
        
        button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .alert {
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 14px;
            display: none;
        }
        
        .alert.show {
            display: block;
        }
        
        .alert-error {
            background: #fed7d7;
            color: #c53030;
            border-left: 4px solid #c53030;
        }
        
        .alert-success {
            background: #c6f6d5;
            color: #22543d;
            border-left: 4px solid #22543d;
        }
        
        .info-box {
            background: #edf2f7;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
            font-size: 13px;
        }
        
        .info-box h4 {
            margin-bottom: 10px;
            color: #4a5568;
        }
        
        .info-box p {
            margin: 8px 0;
            color: #718096;
        }
        
        .info-box code {
            background: #cbd5e0;
            padding: 2px 5px;
            border-radius: 3px;
            font-size: 12px;
            font-family: monospace;
        }
        
        .footer {
            text-align: center;
            padding: 20px;
            background: #f7fafc;
            font-size: 12px;
            color: #718096;
        }
        
        .loading {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid white;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 0.6s linear infinite;
            margin-right: 8px;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .spinner {
            display: none;
            align-items: center;
            justify-content: center;
        }
        
        .spinner.show {
            display: inline-flex;
        }
        
        .button-text {
            display: inline-block;
        }
        
        .button-text.hide {
            display: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>TabangTa</h1>
            <p>Login to your account</p>
        </div>
        
        <div class="content">
            <div id="alert" class="alert"></div>
            
            <form id="loginForm">
                <div class="form-group">
                    <label for="identifier">Username or Email</label>
                    <input type="text" id="identifier" name="identifier" required 
                           placeholder="Enter your username or email">
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required 
                           placeholder="Enter your password">
                </div>
                
                <button type="submit" id="loginBtn">
                    <span class="spinner" id="spinner"></span>
                    <span class="button-text" id="buttonText">Login</span>
                </button>
            </form>
            
            <div class="info-box">
                <h4>📝 Test Accounts:</h4>
                <p><strong>👑 Admin Account:</strong><br>
                Username: <code>admin</code><br>
                Email: <code>admin@tabangta.com</code><br>
                Password: <code>admin123</code></p>
                
                <p><strong>👤 Member Account:</strong><br>
                Username: <code>juan.dc</code><br>
                Password: <code>member123</code></p>
                
                <p><strong>🚫 Muted Account (cannot login):</strong><br>
                Username: <code>pedro.r</code><br>
                Password: <code>member123</code></p>
            </div>
        </div>
        
        <div class="footer">
            TabangTa Authentication System
        </div>
    </div>
    
    <script>
        const form = document.getElementById('loginForm');
        const loginBtn = document.getElementById('loginBtn');
        const spinner = document.getElementById('spinner');
        const buttonText = document.getElementById('buttonText');
        const alertDiv = document.getElementById('alert');
        
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            // Get form data
            const identifier = document.getElementById('identifier').value;
            const password = document.getElementById('password').value;
            
            // Validate
            if (!identifier || !password) {
                showAlert('Please enter both username/email and password.', 'error');
                return;
            }
            
            // Show loading state
            setLoading(true);
            hideAlert();
            
            try {
                // Call your auth.php API
                const formData = new FormData();
                formData.append('action', 'login');
                formData.append('identifier', identifier);
                formData.append('password', password);
                
                const response = await fetch('php/auth.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    // Login successful - redirect to dashboard
                    showAlert(data.message, 'success');
                    setTimeout(() => {
                        window.location.href = 'dashboard_ajax.php';
                    }, 1000);
                } else {
                    // Login failed
                    showAlert(data.message, 'error');
                    setLoading(false);
                }
                
            } catch (error) {
                console.error('Error:', error);
                showAlert('Connection error. Please try again.', 'error');
                setLoading(false);
            }
        });
        
        function setLoading(loading) {
            if (loading) {
                loginBtn.disabled = true;
                spinner.classList.add('show');
                buttonText.classList.add('hide');
            } else {
                loginBtn.disabled = false;
                spinner.classList.remove('show');
                buttonText.classList.remove('hide');
            }
        }
        
        function showAlert(message, type) {
            alertDiv.textContent = message;
            alertDiv.className = `alert alert-${type} show`;
        }
        
        function hideAlert() {
            alertDiv.classList.remove('show');
        }
    </script>
</body>
</html>