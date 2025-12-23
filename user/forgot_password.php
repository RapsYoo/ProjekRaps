<?php
session_start();
include '../config.php';

$message = "";
$message_type = "";

// Proses reset password
if (isset($_POST['reset'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validasi
    if (empty($email) || empty($new_password) || empty($confirm_password)) {
        $message = "Semua field harus diisi!";
        $message_type = "error";
    } elseif ($new_password !== $confirm_password) {
        $message = "Password dan konfirmasi password tidak cocok!";
        $message_type = "error";
    } elseif (strlen($new_password) < 6) {
        $message = "Password minimal 6 karakter!";
        $message_type = "error";
    } else {
        // Cek email
        $check = mysqli_query($conn, "SELECT * FROM users WHERE email = '$email'");
        
        if (mysqli_num_rows($check) > 0) {
            // Hash password baru
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update password
            $update = mysqli_query($conn, "UPDATE users SET password = '$hashed_password' WHERE email = '$email'");
            
            if ($update) {
                $message = "Password berhasil direset! Silakan login dengan password baru.";
                $message_type = "success";
            } else {
                $message = "Gagal mereset password: " . mysqli_error($conn);
                $message_type = "error";
            }
        } else {
            $message = "Email tidak ditemukan!";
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
    <title>Lupa Password - RapsStore</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 30%, rgba(127, 216, 190, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 80% 70%, rgba(13, 27, 42, 0.15) 0%, transparent 50%);
        }

        .container {
            width: 100%;
            max-width: 850px;
            background: rgba(255, 255, 255, 0.98);
            border-radius: 25px;
            box-shadow: 
                0 30px 90px rgba(0, 0, 0, 0.5),
                0 0 60px rgba(127, 216, 190, 0.3);
            overflow: hidden;
            position: relative;
            z-index: 10;
            animation: fadeIn 0.6s ease;
            display: grid;
            grid-template-columns: 1fr 1fr;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .header {
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            padding: 60px 50px;
            color: white;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .header-content {
            position: relative;
            z-index: 2;
            text-align: center;
        }

        .icon {
            width: 100px;
            height: 100px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            backdrop-filter: blur(10px);
        }

        .icon i {
            font-size: 50px;
            color: white;
        }

        .header h1 {
            font-size: 36px;
            font-weight: 800;
            margin-bottom: 15px;
            letter-spacing: 1px;
        }

        .header p {
            font-size: 16px;
            opacity: 0.95;
            line-height: 1.6;
        }

        .body {
            padding: 50px;
        }

        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .alert.success {
            background: linear-gradient(135deg, #d1f2eb 0%, #a7f3d0 100%);
            border-left: 5px solid #10b981;
            color: #047857;
        }

        .alert.error {
            background: linear-gradient(135deg, #fff5f5 0%, #fee 100%);
            border-left: 5px solid #f56565;
            color: #c53030;
        }

        .alert i {
            font-size: 20px;
        }

        .info-box {
            background: linear-gradient(135deg, #D4F1F4 0%, #A8E6E1 100%);
            border-left: 4px solid #7FD8BE;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 30px;
        }

        .info-box h4 {
            color: #0D1B2A;
            font-size: 15px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-box ul {
            list-style: none;
            color: #0D1B2A;
            font-size: 14px;
        }

        .info-box ul li {
            padding: 5px 0;
            padding-left: 25px;
            position: relative;
        }

        .info-box ul li::before {
            content: '✓';
            position: absolute;
            left: 0;
            color: #10b981;
            font-weight: 700;
        }

        .input-group {
            margin-bottom: 25px;
        }

        .input-group label {
            display: block;
            margin-bottom: 10px;
            color: #2d3748;
            font-weight: 600;
            font-size: 15px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: #a0aec0;
            font-size: 18px;
            z-index: 2;
        }

        input {
            width: 100%;
            padding: 18px 20px 18px 55px;
            border: 2px solid #e2e8f0;
            border-radius: 14px;
            font-size: 16px;
            transition: all 0.3s;
            font-family: 'Poppins', sans-serif;
            background: #f8fafc;
            font-weight: 500;
        }

        input:focus {
            outline: none;
            border-color: #7FD8BE;
            box-shadow: 0 0 0 4px rgba(127, 216, 190, 0.15);
            background: white;
        }

        .password-toggle {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #a0aec0;
            font-size: 18px;
            z-index: 2;
            transition: all 0.3s;
        }

        .password-toggle:hover {
            color: #7FD8BE;
        }

        button {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            color: white;
            border: none;
            border-radius: 14px;
            font-size: 17px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            font-family: 'Poppins', sans-serif;
            box-shadow: 0 6px 25px rgba(127, 216, 190, 0.4);
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-bottom: 15px;
        }

        button:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 35px rgba(127, 216, 190, 0.6);
        }

        button:active {
            transform: translateY(-1px);
        }

        .back-link {
            display: block;
            text-align: center;
            padding: 15px;
            background: rgba(127, 216, 190, 0.1);
            color: #7FD8BE;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s;
            border: 2px solid transparent;
        }

        .back-link:hover {
            background: rgba(127, 216, 190, 0.2);
            border-color: #7FD8BE;
            transform: translateY(-2px);
        }

        .back-link i {
            margin-right: 8px;
        }

        @media (max-width: 768px) {
            .container {
                max-width: 100%;
                grid-template-columns: 1fr;
            }

            .header {
                padding: 35px 30px;
            }

            .header h1 {
                font-size: 26px;
            }

            .body {
                padding: 35px 30px;
            }

            input {
                padding: 16px 18px 16px 50px;
                font-size: 15px;
            }

            button {
                padding: 16px;
                font-size: 16px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-content">
                <div class="icon">
                    <i class="fas fa-key"></i>
                </div>
                <h1>Lupa Password?</h1>
                <p>Reset password akun RapsStore Anda</p>
            </div>
        </div>

        <div class="body">
            <?php if (!empty($message)): ?>
                <div class="alert <?= $message_type ?>">
                    <i class="fas fa-<?= $message_type === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                    <span><?= $message ?></span>
                </div>
            <?php endif; ?>

            <?php if ($message_type !== 'success'): ?>
                <div class="info-box">
                    <h4><i class="fas fa-info-circle"></i> Informasi:</h4>
                    <ul>
                        <li>Masukkan email yang terdaftar</li>
                        <li>Password minimal 6 karakter</li>
                        <li>Password akan di-enkripsi untuk keamanan</li>
                    </ul>
                </div>

                <form method="POST">
                    <div class="input-group">
                        <label>Email Terdaftar</label>
                        <div class="input-wrapper">
                            <input type="email" name="email" placeholder="contoh@email.com" required autofocus>
                            <i class="fas fa-envelope"></i>
                        </div>
                    </div>

                    <div class="input-group">
                        <label>Password Baru</label>
                        <div class="input-wrapper">
                            <input type="password" name="new_password" id="new_password" placeholder="Minimal 6 karakter" required>
                            <i class="fas fa-lock"></i>
                            <span class="password-toggle" onclick="togglePassword('new_password', this)">
                                <i class="fas fa-eye"></i>
                            </span>
                        </div>
                    </div>

                    <div class="input-group">
                        <label>Konfirmasi Password</label>
                        <div class="input-wrapper">
                            <input type="password" name="confirm_password" id="confirm_password" placeholder="Ulangi password" required>
                            <i class="fas fa-lock"></i>
                            <span class="password-toggle" onclick="togglePassword('confirm_password', this)">
                                <i class="fas fa-eye"></i>
                            </span>
                        </div>
                    </div>

                    <button type="submit" name="reset">
                        <i class="fas fa-sync-alt"></i> Reset Password
                    </button>
                </form>
            <?php endif; ?>

            <a href="login.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Kembali ke Login
            </a>
        </div>
    </div>

    <script>
        function togglePassword(inputId, toggle) {
            const input = document.getElementById(inputId);
            const icon = toggle.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>