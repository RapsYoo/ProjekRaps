<?php
include '../config.php';

$message = "";
$message_type = "";

// Proses reset password
if (isset($_POST['reset'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validasi
    if (empty($username) || empty($new_password) || empty($confirm_password)) {
        $message = "Semua field harus diisi!";
        $message_type = "error";
    } elseif ($new_password !== $confirm_password) {
        $message = "Password dan konfirmasi password tidak cocok!";
        $message_type = "error";
    } elseif (strlen($new_password) < 6) {
        $message = "Password minimal 6 karakter!";
        $message_type = "error";
    } else {
        // Cek username
        $check = mysqli_query($conn, "SELECT * FROM gateway_admin WHERE username = '$username'");
        
        if (mysqli_num_rows($check) > 0) {
            // Hash password baru
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update password
            $update = mysqli_query($conn, "UPDATE gateway_admin SET password = '$hashed_password' WHERE username = '$username'");
            
            if ($update) {
                $message = "Password berhasil direset! Silakan login dengan password baru.";
                $message_type = "success";
            } else {
                $message = "Gagal mereset password: " . mysqli_error($conn);
                $message_type = "error";
            }
        } else {
            $message = "Username tidak ditemukan!";
            $message_type = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Payment Gateway</title>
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

        .reset-container {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            max-width: 500px;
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

        .reset-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .reset-header .icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 2.5rem;
            color: white;
            box-shadow: 0 5px 20px rgba(30, 60, 114, 0.3);
        }

        .reset-header h1 {
            color: #1e3c72;
            font-size: 1.8rem;
            margin-bottom: 5px;
        }

        .reset-header p {
            color: #666;
            font-size: 0.9rem;
            line-height: 1.5;
        }

        .form-group {
            margin-bottom: 20px;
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

        .message {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 0.9rem;
        }

        .message.success {
            background: #d1e7dd;
            color: #0f5132;
            border: 1px solid #badbcc;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .btn {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 10px;
        }

        .btn-reset {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            box-shadow: 0 5px 15px rgba(30, 60, 114, 0.3);
        }

        .btn-reset:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(30, 60, 114, 0.4);
        }

        .btn-back {
            background: #6c757d;
            color: white;
        }

        .btn-back:hover {
            background: #5a6268;
        }

        .info-box {
            background: #e7f3ff;
            border: 1px solid #b3d9ff;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }

        .info-box h4 {
            color: #004085;
            font-size: 0.9rem;
            margin-bottom: 8px;
        }

        .info-box ul {
            list-style: none;
            color: #004085;
            font-size: 0.85rem;
        }

        .info-box ul li {
            padding: 3px 0;
            padding-left: 20px;
            position: relative;
        }

        .info-box ul li::before {
            content: '✓';
            position: absolute;
            left: 0;
            color: #28a745;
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

        @media (max-width: 500px) {
            .reset-container {
                padding: 30px 25px;
            }

            .reset-header h1 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <div class="reset-header">
            <div class="icon">🔑</div>
            <h1>Reset Password</h1>
            <p>Reset password untuk akun Payment Gateway</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="message <?= $message_type ?>">
                <?= $message_type === 'success' ? '✅' : '⚠️' ?> <?= $message ?>
            </div>
        <?php endif; ?>

        <?php if ($message_type !== 'success'): ?>
            <div class="info-box">
                <h4>ℹ️ Informasi:</h4>
                <ul>
                    <li>Masukkan username gateway yang ada</li>
                    <li>Password minimal 6 karakter</li>
                    <li>Password akan di-hash untuk keamanan</li>
                </ul>
            </div>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Username Gateway</label>
                    <div class="input-wrapper">
                        <span>👤</span>
                        <input type="text" name="username" placeholder="Contoh: gateway" required autofocus>
                    </div>
                </div>

                <div class="form-group">
                    <label>Password Baru</label>
                    <div class="input-wrapper">
                        <span>🔒</span>
                        <input type="password" name="new_password" id="new_password" placeholder="Min. 6 karakter" required>
                        <span class="password-toggle" onclick="togglePassword('new_password', this)">👁️</span>
                    </div>
                </div>

                <div class="form-group">
                    <label>Konfirmasi Password</label>
                    <div class="input-wrapper">
                        <span>🔒</span>
                        <input type="password" name="confirm_password" id="confirm_password" placeholder="Ulangi password" required>
                        <span class="password-toggle" onclick="togglePassword('confirm_password', this)">👁️</span>
                    </div>
                </div>

                <button type="submit" name="reset" class="btn btn-reset">
                    Reset Password
                </button>
            </form>
        <?php endif; ?>

        <a href="login.php" style="text-decoration: none;">
            <button class="btn btn-back">
                ← Kembali ke Login
            </button>
        </a>
    </div>

    <script>
        function togglePassword(inputId, toggle) {
            const input = document.getElementById(inputId);
            
            if (input.type === 'password') {
                input.type = 'text';
                toggle.textContent = '🙈';
            } else {
                input.type = 'password';
                toggle.textContent = '👁️';
            }
        }
    </script>
</body>
</html>