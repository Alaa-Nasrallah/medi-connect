<?php
session_start();
include 'includes/config.php';
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - Medi-Connect</title>
    <link rel="stylesheet" href="assets/css/public.css">
    <style>
        .about-hero {
            background: linear-gradient(135deg, #4A90E2 0%, #50C878 100%);
            color: white;
            padding: 80px 20px;
            text-align: center;
        }
        .about-content {
            max-width: 1000px;
            margin: 60px auto;
            padding: 0 20px;
        }
        .about-section {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .about-section h2 {
            color: #4A90E2;
            margin-bottom: 20px;
            font-size: 2rem;
        }
        .about-section p {
            line-height: 1.8;
            color: #666;
            font-size: 1.1rem;
            margin-bottom: 15px;
        }
        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-top: 30px;
        }
        .value-card {
            text-align: center;
            padding: 30px;
            background: #f8f9fa;
            border-radius: 12px;
            transition: all 0.3s ease;
        }
        .value-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .value-card .icon {
            font-size: 3rem;
            margin-bottom: 15px;
        }
        .value-card h3 {
            color: #2C3E50;
            margin-bottom: 10px;
        }
        .mission-vision {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }
        .mission-box {
            background: linear-gradient(135deg, #50C878 0%, #27AE60 100%);
            color: white;
            padding: 40px;
            border-radius: 15px;
            text-align: center;
        }
        .vision-box {
            background: linear-gradient(135deg, #50C878 0%, #27AE60 100%);
            color: white;
            padding: 40px;
            border-radius: 15px;
            text-align: center;
        }
        .mission-box h3, .vision-box h3 {
            font-size: 1.8rem;
            margin-bottom: 15px;
        }
        #google_translate_element {
            position: fixed;
            top: 10px;
            right: 10px;
            z-index: 9999;
            background: #fff;
            padding: 5px 10px;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar">
        <div class="container">
            <a href="index.php" class="logo">
                🏥 <span>Medi-Connect</span>
            </a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="about.php">About Us</a></li>
                <li><a href="index.php#features">Features</a></li>
                <li><a href="index.php#how-it-works">How It Works</a></li>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <li><a href="<?php echo $_SESSION['role']; ?>/dashboard.php">Dashboard</a></li>
                    <li><a href="logout.php" class="btn-login">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="btn-login">Login</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="about-hero">
        <div class="container">
            <h1>About Us</h1>
            <p>We believe that health is a right for everyone, and we work to facilitate access to medical records</p>
        </div>
    </section>

    <!-- About Content -->
    <div class="about-content">
        
        <!-- Our Story -->
        <div class="about-section">
            <h2>📖 Our Story</h2>
            <p>
                Medi-Connect started with a simple idea: Why should patients carry bulky paper files of their medical records?
                In the digital age, medical records should be accessible anytime, anywhere.
            </p>
            <p>
                Since our launch, we have helped thousands of patients, doctors, and hospitals manage medical records securely and effectively.
                We continuously work to develop the platform and add new features to better serve the medical community.
            </p>
        </div>

        <!-- Mission & Vision -->
        <div class="about-section">
            <h2>🎯 Our Vision & Mission</h2>
            <div class="mission-vision">
                <div class="mission-box">
                    <h3>📌 Our Mission</h3>
                    <p>
                        To provide a secure and easy-to-use digital platform for managing medical records,
                        connecting patients, doctors, and hospitals efficiently and systematically.
                    </p>
                </div>
                <div class="vision-box">
                    <h3>🔭 Our Vision</h3>
                    <p>
                        To become the leading platform for medical records management in the region,
                        and contribute to improving the quality of healthcare through technology.
                    </p>
                </div>
            </div>
        </div>

        <!-- Our Values -->
        <div class="about-section">
            <h2>💎 Our Values</h2>
            <div class="values-grid">
                <div class="value-card">
                    <div class="icon">🔒</div>
                    <h3>Security</h3>
                    <p>We protect your medical data with the highest security and encryption standards</p>
                </div>
                <div class="value-card">
                    <div class="icon">⚡</div>
                    <h3>Ease of Use</h3>
                    <p>A simple and user-friendly interface for everyone</p>
                </div>
                <div class="value-card">
                    <div class="icon">🤝</div>
                    <h3>Trust</h3>
                    <p>We build trusted relationships with our users</p>
                </div>
                <div class="value-card">
                    <div class="icon">🚀</div>
                    <h3>Innovation</h3>
                    <p>We develop innovative technological solutions in the medical field</p>
                </div>
            </div>
        </div>

        <!-- Why Choose Us -->
        <div class="about-section">
            <h2>✨ Why Choose Us?</h2>
            <p><strong>🔹 Secure & Encrypted:</strong> All data is protected with the latest encryption technologies</p>
            <p><strong>🔹 Easy to Use:</strong> Simple interface that doesn't require technical expertise</p>
            <p><strong>🔹 Always Available:</strong> Access your records 24/7 from anywhere</p>
            <p><strong>🔹 Continuous Technical Support:</strong> Support team ready to help you anytime</p>
            <p><strong>🔹 Free for Patients:</strong> All basic services are completely free</p>
        </div>

    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-links">
                <a href="index.php">Home</a>
                <a href="about.php">About Us</a>
                <a href="index.php#features">Features</a>
                <a href="login.php">Login</a>
                <a href="register.php">Create Account</a>
            </div>
            <p>&copy; 2025 Medi-Connect. All Rights Reserved.</p>
        </div>
    </footer>

    <script src="assets/js/main.js"></script>
</body>
</html>