<?php
session_start();
include '../config.php';

$error = "";

// FORCE LOGOUT jika ada parameter ?clear atau tombol clear diklik
if (isset($_GET['clear']) || isset($_POST['clear_session'])) {
    session_unset();
    session_destroy();
    session_start();
    header("Location: login.php");
    exit;
}

// Redirect jika sudah login
if (isset($_SESSION['id_gateway']) && $_SESSION['role'] == 'gateway') {
    // Tampilkan tombol untuk clear session jika mau logout
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Already Logged In</title>
        <style>
            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
                min-height: 100vh;
                display: flex;
                justify-content: center;
                align-items: center;
                padding: 20px;
            }
            .container {
                background: white;
                padding: 40px;
                border-radius: 20px;
                box-shadow: 0 10px 40px rgba(0,0,0,0.3);
                text-align: center;
                max-width: 400px;
            }
            h2 { color: #1e3c72; margin-bottom: 20px; }
            p { color: #666; margin-bottom: 25px; }
            .btn {
                padding: 12px 30px;
                margin: 5px;
                border: none;
                border-radius: 10px;
                font-weight: 600;
                cursor: pointer;
                text-decoration: none;
                display: inline-block;
                font-size: 14px;
            }
            .btn-primary {
                background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
                color: white;
            }
            .btn-danger {
                background: #ef4444;
                color: white;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <h2>✅ Anda Sudah Login</h2>
            <p>Session gateway masih aktif sebagai: <br><strong><?= htmlspecialchars($_SESSION['nama_gateway']) ?></strong></p>
            <a href="gateway_dashboard.php" class="btn btn-primary">Ke Dashboard</a>
            <form method="POST" style="display:inline;">
                <button type="submit" name="clear_session" class="btn btn-danger">Logout & Clear Session</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Proses login
if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    
    // Query untuk cek gateway admin
    $query = mysqli_query($conn, "SELECT * FROM gateway_admin WHERE username = '$username'");
    
    if (mysqli_num_rows($query) > 0) {
        $gateway = mysqli_fetch_assoc($query);
        
        // Verifikasi password
        if (password_verify($password, $gateway['password'])) {
            // Hapus session user jika ada (biar gak bentrok)
            unset($_SESSION['id_user']);
            unset($_SESSION['nama']);
            unset($_SESSION['email']);
            
            // Set session gateway
            $_SESSION['id_gateway'] = $gateway['id_gateway'];
            $_SESSION['username_gateway'] = $gateway['username'];
            $_SESSION['nama_gateway'] = $gateway['nama_lengkap'];
            $_SESSION['role'] = 'gateway';
            
            header("Location: gateway_dashboard.php");
            exit;
        } else {
            $error = "Password salah!";
        }
    } else {
        $error = "Username tidak ditemukan!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Gateway Login</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .login-container {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            max-width: 450px;
            width: 100%;
            animation: slideDown 0.5s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-header {
            text-align: center;
            margin-bottom: 35px;
        }

        .login-header .icon {
            width: 90px;
            height: 90px;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 3rem;
            color: white;
            box-shadow: 0 5px 20px rgba(30, 60, 114, 0.4);
            position: relative;
        }

        .login-header .icon::after {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            border-radius: 50%;
            border: 3px solid rgba(30, 60, 114, 0.3);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% {
                transform: scale(1);
                opacity: 1;
            }
            100% {
                transform: scale(1.3);
                opacity: 0;
            }
        }

        .login-header h1 {
            color: #1e3c72;
            font-size: 1.9rem;
            margin-bottom: 8px;
        }

        .login-header p {
            color: #666;
            font-size: 0.95rem;
        }

        .badge-gateway {
            display: inline-block;
            background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
            color: #333;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 10px;
            box-shadow: 0 2px 10px rgba(255, 215, 0, 0.3);
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper span {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #1e3c72;
            font-size: 1.2rem;
        }

        .form-group input {
            width: 100%;
            padding: 14px 15px 14px 45px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .form-group input:focus {
            outline: none;
            border-color: #1e3c72;
            box-shadow: 0 0 0 4px rgba(30, 60, 114, 0.1);
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 0.9rem;
            border: 1px solid #f5c6cb;
            animation: shake 0.5s;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }

        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(30, 60, 114, 0.3);
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(30, 60, 114, 0.4);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .divider {
            text-align: center;
            margin: 25px 0;
            color: #999;
            font-size: 0.85rem;
            position: relative;
        }

        .divider::before,
        .divider::after {
            content: '';
            position: absolute;
            top: 50%;
            width: 40%;
            height: 1px;
            background: #e0e0e0;
        }

        .divider::before {
            left: 0;
        }

        .divider::after {
            right: 0;
        }

        .extra-links {
            text-align: center;
            margin-top: 20px;
        }

        .extra-links a {
            color: #1e3c72;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .extra-links a:hover {
            color: #2a5298;
            text-decoration: underline;
        }

        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #999;
            font-size: 1.1rem;
            user-select: none;
        }

        .password-toggle:hover {
            color: #1e3c72;
        }

        .info-box {
            background: #e7f3ff;
            border: 1px solid #b3d9ff;
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 20px;
            font-size: 0.85rem;
            color: #004085;
        }

        .info-box strong {
            display: block;
            margin-bottom: 5px;
        }

        @media (max-width: 500px) {
            .login-container {
                padding: 30px 25px;
            }

            .login-header h1 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="icon">💳</div>
            <h1>Payment Gateway</h1>
            <p>Validasi dan Konfirmasi Pembayaran</p>
            <span class="badge-gateway">🔒 Secure Access</span>
        </div>

        <?php if (!empty($error)): ?>
            <div class="error-message">
                ⚠️ <?= $error ?>
            </div>
        <?php endif; ?>

        <div class="info-box">
            <strong>ℹ️ Demo Credentials:</strong>
            Username: <code>gateway</code><br>
            Password: <code>password</code>
        </div>

        <form method="POST" action="">
            <div class="form-group">
                <label>Username Gateway</label>
                <div class="input-wrapper">
                    <span>👤</span>
                    <input type="text" name="username" placeholder="Masukkan username" value="gateway" required autofocus>
                </div>
            </div>

            <div class="form-group">
                <label>Password</label>
                <div class="input-wrapper">
                    <span>🔒</span>
                    <input type="password" name="password" id="password" placeholder="Masukkan password" required>
                    <span class="password-toggle" onclick="togglePassword()">👁️</span>
                </div>
            </div>

            <button type="submit" name="login" class="btn-login">
                🚀 Masuk Gateway Dashboard
            </button>
        </form>

        
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggle = document.querySelector('.password-toggle');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggle.textContent = '🙈';
            } else {
                passwordInput.type = 'password';
                toggle.textContent = '👁️';
            }
        }
    </script>
</body>
</html>