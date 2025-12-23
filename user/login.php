<?php
session_start();
include('../config.php');

$message = "";

if (isset($_POST['login'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    $query = mysqli_query($conn, "SELECT * FROM users WHERE email='$email' AND status='aktif'");
    $user = mysqli_fetch_assoc($query);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['id_user'] = $user['id_user'];
        $_SESSION['nama'] = $user['nama'];
        header("Location: topup.php");
        exit;
    } else {
        $message = "Email atau password salah, atau akun tidak aktif.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - RapsStore</title>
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
            height: 100vh;
            overflow: hidden;
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            display: flex;
            position: relative;
        }

        /* Animated Background */
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 30%, rgba(127, 216, 190, 0.2) 0%, transparent 50%),
                radial-gradient(circle at 80% 70%, rgba(13, 27, 42, 0.2) 0%, transparent 50%);
            animation: backgroundMove 15s ease-in-out infinite;
        }

        @keyframes backgroundMove {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.8; }
        }

        /* Left Side - Slider + Features */
        .info-section {
            flex: 1.2;
            position: relative;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 40px;
            z-index: 10;
        }

        .logo-top {
            font-size: 36px;
            font-weight: 900;
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 50%, #FFFFFF 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            z-index: 100;
            letter-spacing: 2px;
            animation: glow 3s ease-in-out infinite;
            margin-bottom: 30px;
            text-align: center;
        }

        @keyframes glow {
            0%, 100% { filter: brightness(1) drop-shadow(0 0 20px rgba(127, 216, 190, 0.3)); }
            50% { filter: brightness(1.3) drop-shadow(0 0 30px rgba(127, 216, 190, 0.5)); }
        }

        .slider-container {
            width: 100%;
            max-width: 650px;
            position: relative;
            border-radius: 30px;
            overflow: hidden;
            box-shadow: 
                0 30px 90px rgba(0, 0, 0, 0.5),
                0 0 60px rgba(102, 126, 234, 0.3);
            margin-bottom: 30px;
        }

        .slider-wrapper {
            display: flex;
            transition: transform 0.8s cubic-bezier(0.65, 0, 0.35, 1);
        }

        .slide {
            min-width: 100%;
            height: 400px;
            position: relative;
        }

        .slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            filter: brightness(0.7) saturate(1.3);
            transition: transform 0.6s ease;
        }

        .slide:hover img {
            transform: scale(1.05);
        }

        .slide-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 30px;
            background: linear-gradient(to top, rgba(0,0,0,0.95) 0%, rgba(0,0,0,0.6) 60%, transparent 100%);
            color: white;
        }

        .slide-overlay h3 {
            font-size: 32px;
            font-weight: 800;
            margin-bottom: 8px;
            letter-spacing: 1px;
            text-shadow: 2px 2px 20px rgba(0,0,0,0.7);
        }

        .slide-overlay p {
            font-size: 15px;
            opacity: 0.95;
            font-weight: 400;
        }

        .slider-dots {
            position: absolute;
            bottom: 25px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 10px;
            z-index: 10;
        }

        .dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.4);
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.65, 0, 0.35, 1);
        }

        .dot:hover {
            background: rgba(255, 255, 255, 0.7);
            transform: scale(1.2);
        }

        .dot.active {
            background: white;
            width: 35px;
            border-radius: 5px;
            box-shadow: 0 0 20px rgba(255, 255, 255, 0.6);
        }

        .features-grid {
            width: 100%;
            max-width: 650px;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }

        .feature-mini {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            padding: 20px;
            color: white;
            transition: all 0.3s ease;
            animation: fadeInUp 0.6s ease forwards;
            opacity: 0;
        }

        .feature-mini:nth-child(1) { animation-delay: 0.1s; }
        .feature-mini:nth-child(2) { animation-delay: 0.2s; }
        .feature-mini:nth-child(3) { animation-delay: 0.3s; }
        .feature-mini:nth-child(4) { animation-delay: 0.4s; }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .feature-mini:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-3px);
        }

        .feature-mini-icon {
            font-size: 24px;
            margin-bottom: 10px;
        }

        .feature-mini h4 {
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .feature-mini p {
            font-size: 12px;
            opacity: 0.9;
            line-height: 1.5;
        }

        /* Right Side - Login Form */
        .login-section {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
            position: relative;
            z-index: 10;
        }

        .login-box {
            width: 100%;
            max-width: 500px;
            background: rgba(255, 255, 255, 0.98);
            border-radius: 25px;
            box-shadow: 
                0 30px 90px rgba(0, 0, 0, 0.5),
                0 0 60px rgba(102, 126, 234, 0.3);
            overflow: hidden;
            animation: fadeInRight 0.8s cubic-bezier(0.65, 0, 0.35, 1);
        }

        @keyframes fadeInRight {
            from {
                opacity: 0;
                transform: translateX(50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .login-header {
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            padding: 40px;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .login-header::before {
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

        .login-header h2 {
            font-size: 28px;
            font-weight: 800;
            margin-bottom: 8px;
            position: relative;
            z-index: 1;
            letter-spacing: 1px;
        }

        .login-header p {
            font-size: 14px;
            opacity: 0.95;
            position: relative;
            z-index: 1;
            font-weight: 400;
        }

        .login-body {
            padding: 40px;
            background: white;
        }

        .alert {
            background: linear-gradient(135deg, #fff5f5 0%, #fee 100%);
            border-left: 5px solid #f56565;
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 20px;
            color: #c53030;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 4px 15px rgba(245, 101, 101, 0.2);
            font-weight: 500;
        }

        .alert i {
            font-size: 18px;
        }

        .input-group {
            margin-bottom: 20px;
        }

        .input-group label {
            display: block;
            margin-bottom: 8px;
            color: #2d3748;
            font-weight: 600;
            font-size: 14px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #a0aec0;
            font-size: 17px;
            transition: all 0.3s;
        }

        input {
            width: 100%;
            padding: 15px 18px 15px 50px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 15px;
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

        input:focus ~ i {
            color: #7FD8BE;
        }

        .forgot-password {
            text-align: right;
            margin-top: -10px;
            margin-bottom: 20px;
        }

        .forgot-password a {
            color: #7FD8BE;
            font-size: 13px;
            text-decoration: none;
            transition: all 0.3s;
            font-weight: 600;
        }

        .forgot-password a:hover {
            color: #0D1B2A;
        }

        button {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #0D1B2A 0%, #7FD8BE 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            font-family: 'Poppins', sans-serif;
            box-shadow: 0 6px 25px rgba(127, 216, 190, 0.4);
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        button:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 35px rgba(127, 216, 190, 0.6);
        }

        button:active {
            transform: translateY(-1px);
        }

        button i {
            margin-right: 8px;
        }

        .divider {
            display: flex;
            align-items: center;
            margin: 25px 0;
            color: #cbd5e0;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e2e8f0;
        }

        .divider span {
            padding: 0 15px;
            font-size: 12px;
            font-weight: 600;
        }

        .register-link {
            text-align: center;
            color: #718096;
            font-size: 14px;
        }

        .register-link a {
            color: #7FD8BE;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.3s;
        }

        .register-link a:hover {
            color: #0D1B2A;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            body {
                flex-direction: column;
                height: auto;
                overflow-y: auto;
            }

            .info-section {
                padding: 30px 20px;
            }

            .logo-top {
                font-size: 32px;
            }

            .login-section {
                padding: 30px 20px;
            }

            .login-box {
                max-width: 100%;
            }

            .login-header {
                padding: 30px;
            }

            .login-body {
                padding: 30px;
            }
        }

        @media (max-width: 768px) {
            .trust-badges {
                gap: 20px;
            }

            .badge-icon {
                font-size: 24px;
            }

            .badge-text {
                font-size: 11px;
            }

            input {
                padding: 14px 16px 14px 45px;
                font-size: 14px;
            }

            button {
                padding: 14px;
                font-size: 15px;
            }
        }
    </style>
</head>
<body>
    <!-- Left Side - Slider + Features -->
    <div class="info-section">
        <div class="logo-top">RapsStore</div>
        
        <div class="slider-container">
            <div class="slider-wrapper" id="sliderWrapper">
                <!-- Slide 1 - Mobile Legends -->
                <div class="slide">
                    <img src="../assets/img/mobilelegends.jpg" alt="Mobile Legends">
                    <div class="slide-overlay">
                        <h3>Mobile Legends</h3>
                        <p>Top up diamond tercepat & terpercaya</p>
                    </div>
                </div>

                <!-- Slide 2 - PUBG Mobile -->
                <div class="slide">
                    <img src="../assets/img/pubg.jpg" alt="PUBG Mobile">
                    <div class="slide-overlay">
                        <h3>PUBG Mobile</h3>
                        <p>Dapatkan UC dengan harga terbaik</p>
                    </div>
                </div>

                <!-- Slide 3 - Free Fire -->
                <div class="slide">
                    <img src="../assets/img/ff.jpeg" alt="Free Fire">
                    <div class="slide-overlay">
                        <h3>Free Fire</h3>
                        <p>Top up diamond otomatis 24/7</p>
                    </div>
                </div>

                <!-- Slide 4 - Genshin Impact -->
                <div class="slide">
                    <img src="../assets/img/genshin.jpg" alt="Genshin Impact">
                    <div class="slide-overlay">
                        <h3>Genshin Impact</h3>
                        <p>Genesis Crystal tersedia sekarang</p>
                    </div>
                </div>
            </div>
            <div class="slider-dots" id="sliderDots"></div>
        </div>

        <div class="features-grid">
            <div class="feature-mini">
                <div class="feature-mini-icon">⚡</div>
                <h4>Proses Instan</h4>
                <p>Diamond masuk dalam hitungan detik</p>
            </div>
            <div class="feature-mini">
                <div class="feature-mini-icon">🔒</div>
                <h4>100% Aman</h4>
                <p>Transaksi terjamin keamanannya</p>
            </div>
            <div class="feature-mini">
                <div class="feature-mini-icon">💰</div>
                <h4>Harga Murah</h4>
                <p>Harga terbaik se-Indonesia</p>
            </div>
            <div class="feature-mini">
                <div class="feature-mini-icon">🎧</div>
                <h4>Support 24/7</h4>
                <p>CS siap membantu kapan saja</p>
            </div>
        </div>
    </div>

    <!-- Right Side - Login Section -->
    <div class="login-section">
        <div class="login-box">
            <div class="login-header">
                <h2>Selamat Datang Kembali!</h2>
                <p>Login untuk melanjutkan top up game favorit Anda</p>
            </div>
            <div class="login-body">
                <?php if($message != ""): ?>
                    <div class="alert">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo $message; ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="input-group">
                        <label>Alamat Email</label>
                        <div class="input-wrapper">
                            <input type="email" name="email" placeholder="Masukkan email Anda" required>
                            <i class="fas fa-envelope"></i>
                        </div>
                    </div>

                    <div class="input-group">
                        <label>Kata Sandi</label>
                        <div class="input-wrapper">
                            <input type="password" name="password" placeholder="Masukkan password Anda" required>
                            <i class="fas fa-lock"></i>
                        </div>
                    </div>

                    <div class="forgot-password">
                        <a href="forgot_password.php"><i class="fas fa-key"></i> Lupa password?</a>
                    </div>

                    <button type="submit" name="login">
                        <i class="fas fa-sign-in-alt"></i> Masuk Sekarang
                    </button>
                </form>

                <div class="divider">
                    <span>ATAU</span>
                </div>

                <div class="register-link">
                    Belum punya akun? <a href="register.php">Daftar Gratis Sekarang!</a>
                </div>
            </div>
        </div>
    </div>
    <script>
        const sliderWrapper = document.getElementById('sliderWrapper');
        const sliderDots = document.getElementById('sliderDots');
        const slides = document.querySelectorAll('.slide');
        let currentIndex = 0;
        const totalSlides = slides.length;

        // Create dots
        for (let i = 0; i < totalSlides; i++) {
            const dot = document.createElement('div');
            dot.classList.add('dot');
            if (i === 0) dot.classList.add('active');
            dot.addEventListener('click', () => goToSlide(i));
            sliderDots.appendChild(dot);
        }

        const dots = document.querySelectorAll('.dot');

        function updateSlider() {
            sliderWrapper.style.transform = `translateX(-${currentIndex * 100}%)`;
            dots.forEach((dot, index) => {
                dot.classList.toggle('active', index === currentIndex);
            });
        }

        function goToSlide(index) {
            currentIndex = index;
            updateSlider();
        }

        function nextSlide() {
            currentIndex = (currentIndex + 1) % totalSlides;
            updateSlider();
        }

        // Auto slide every 5 seconds
        setInterval(nextSlide, 5000);
    </script>
</body>
</html>