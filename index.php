<?php
session_start();
include 'includes/config.php';

// جلب الإحصائيات من قاعدة البيانات
$stats = [
    'users' => 0,
    'facilities' => 0,
    'records' => 0
];

$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM users");
if ($row = mysqli_fetch_assoc($result)) {
    $stats['users'] = $row['total'];
}

$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM facilities");
if ($row = mysqli_fetch_assoc($result)) {
    $stats['facilities'] = $row['total'];
}

$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM medical_records");
if ($row = mysqli_fetch_assoc($result)) {
    $stats['records'] = $row['total'];
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medi-Connect - منصة السجلات الطبية</title>
    <link rel="stylesheet" href="assets/css/public.css">
    <style>
        /* Google Translate style */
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

        /* Contact Footer Section */
        .contact-footer {
            background: linear-gradient(135deg, #4A90E2 0%, #50C878 100%);
            color: white;
            padding: 50px 20px 30px;
            margin-top: 60px;
        }
        .contact-footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 40px;
            max-width: 1200px;
            margin: 0 auto 40px;
        }
        .contact-footer-section h3 {
            font-size: 1.5rem;
            margin-bottom: 20px;
            color: white;
            border-bottom: 2px solid rgba(255,255,255,0.3);
            padding-bottom: 10px;
        }
        .contact-footer-section p,
        .contact-footer-section a {
            color: rgba(255,255,255,0.95);
            line-height: 1.8;
            margin: 10px 0;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.05rem;
        }
        .contact-footer-section a:hover {
            color: white;
            transform: translateX(-5px);
            transition: all 0.3s ease;
        }
        .social-links-footer {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 15px;
        }
        .social-link-item {
            background: rgba(255,255,255,0.2);
            padding: 10px 20px;
            border-radius: 25px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 2px solid rgba(255,255,255,0.3);
            transition: all 0.3s ease;
        }
        .social-link-item:hover {
            background: rgba(255,255,255,0.35);
            transform: translateY(-3px);
        }
        .footer-bottom {
            text-align: center;
            padding-top: 30px;
            border-top: 2px solid rgba(255,255,255,0.3);
            margin-top: 20px;
        }
        .footer-bottom p {
            color: rgba(255,255,255,0.9);
            font-size: 1rem;
        }
    </style>
</head>
<body>


<!-- <div id="google_translate_element"></div>

<script type="text/javascript">
function googleTranslateElementInit() {
  new google.translate.TranslateElement(
    {
      pageLanguage: 'ar',
      includedLanguages: 'ar,en',
      layout: google.translate.TranslateElement.InlineLayout.SIMPLE
    },
    'google_translate_element'
  );
}
</script>
<script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script> -->




<!-- Navbar -->
<nav class="navbar">
    <div class="container">
        <a href="index.php" class="logo">
            🏥 <span> Medi-Connect</span>
        </a>
        <ul class="nav-links">
            <li><a href="index.php">Home</a></li>
            <li><a href="about.php">About Us</a></li>
            <li><a href="#features">Features</a></li>
            <!-- <li><a href="#how-it-works">How It Works</a></li> -->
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
<section class="hero">
    <div class="container">
        <h2>

﴿وَقُلِ اعْمَلُوا فَسَيَرَى اللَّهُ عَمَلَكُمْ وَرَسُولُهُ وَالْمُؤْمِنُونَ ۖ وَسَتُرَدُّونَ إِلَىٰ عَالِمِ الْغَيْبِ وَالشَّهَادَةِ فَيُنَبِّئُكُم بِمَا كُنتُمْ تَعْمَلُونَ﴾
</h2>
<br>
<br>
        <h1>🏥 Medi-Connect Platform</h1>
        <p>Your medical records in one place - secure, easy, and always accessible</p>
        <div class="btn-group">
            <a href="register.php" class="btn btn-primary">Start Now for Free</a>
            <a href="#how-it-works" class="btn btn-secondary">Learn More</a>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="features" id="features">
    <div class="container">
        <div class="section-title">
            <h2> Why Choose Medi-Connect ? </h2>
            <p>Comprehensive solutions for managing medical records for patients, doctors, and hospitals</p>
        </div>
        
        <div class="features-grid">
            <!-- For Patients -->
            <div class="feature-card">
                <div class="icon">🏥</div>
                <h3>For Patients</h3>
                <p>
                    • Keep all your medical records in one place<br>
                    • Track daily readings (blood pressure, sugar, pulse)<br>
                    • Medication management and reminders<br>
                    • Share records with your doctors easily<br>
                    • Access your records anytime, anywhere
                </p>
            </div>

            <!-- For Doctors -->
            <div class="feature-card">
                <div class="icon">👨‍⚕️</div>
                <h3>For Doctors</h3>
                <p>
                    • Access patient records with their permission<br>
                    • Upload test results directly<br>
                    • Add detailed medical notes<br>
                    • Monitor patient conditions<br>
                    • Manage medical appointments
                </p>
            </div>

            <!-- For Hospitals -->
            <div class="feature-card">
                <div class="icon">🏨</div>
                <h3>For Hospitals & Labs</h3>
                <p>
                    • Upload lab and imaging results<br>
                    • Automatically link results to patient accounts<br>
                    • Manage patient appointments<br>
                    • Secure and encrypted data system<br>
                    • Comprehensive reports and statistics
                </p>
            </div>
        </div>
    </div>
</section>

<!-- How It Works -->
<section class="how-it-works" id="how-it-works">
    <div class="container">
        <div class="section-title">
            <h2>  How Does It Work ?</h2>
            <p>Three simple steps to get started</p>
        </div>
        
        <div class="steps">
            <div class="step">
                <div class="step-number">1</div>
                <h3>Register Your Account</h3>
                <p>Create a free account as a patient, doctor, or hospital</p>
            </div>
            
            <div class="step">
                <div class="step-number">2</div>
                <h3>Add Your Records</h3>
                <p>Upload your medical reports, lab results, and imaging</p>
            </div>
            
            <div class="step">
                <div class="step-number">3</div>
                <h3>Share & Monitor</h3>
                <p>Share your records with your doctors and easily track your health</p>
            </div>
        </div>
    </div>
</section>

<!-- Statistics -->
<section class="stats">
    <div class="container">
        <div class="stats-grid">
            <div class="stat-item">
                <h3 data-count="<?php echo $stats['users']; ?>"><?php echo $stats['users']; ?></h3>
                <p>Active Users</p>
            </div>
            <div class="stat-item">
                <h3 data-count="<?php echo $stats['facilities']; ?>"><?php echo $stats['facilities']; ?></h3>
                <p>Hospitals & Labs</p>
            </div>
            <div class="stat-item">
                <h3 data-count="<?php echo $stats['records']; ?>"><?php echo $stats['records']; ?></h3>
                <p>Medical Records</p>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="cta">
    <div class="container">
        <h2>Start Your Health Journey Today</h2>
        <p>Join thousands of users who trust us</p>
        <a href="register.php" class="btn btn-primary">Register Now for Free</a>
    </div>
</section>

<!-- Contact Footer -->
<footer class="contact-footer">
    <div class="contact-footer-grid">
        <!-- Contact Information -->
        <div class="contact-footer-section">
            <h3>📞 Contact Us</h3>
            <a href="mailto:mediconnect2026@gmail.com">
                <span>📧</span>
                <span>mediconnect2026@gmail.com</span>
            </a>
            <a href="tel:+96171929665">
                <span>📱</span>
                <span>+961 71 929 665 </span>
            </a>
            <a href="tel:+96171106487">
                <span>📱</span>
                <span>+961 71 106 487</span>
            </a>
         
        </div>

        <!-- Quick Links -->
        <div class="contact-footer-section">
            <h3>🔗 Quick Links</h3>
            <a href="index.php">🏠 Home</a>
            <a href="about.php"> ℹ️ About Us</a>
            <a href="#features">✨ Features</a>
            <a href="login.php">🔐 Login</a>
            <a href="register.php">📝 Create Account</a>
        </div>

        <!-- Social Media -->
        <div class="contact-footer-section">
            <h3>🌐 Follow Us</h3>
            <div class="social-links-footer">
                <a href="https://facebook.com/mediconnect" target="_blank" class="social-link-item">
                    <span>📘</span>
                    <span>Facebook</span>
                </a>
                <a href="https://instagram.com/mediconnect" target="_blank" class="social-link-item">
                    <span>📸</span>
                    <span>Instagram</span>
                </a>
              
                <a href="https://linkedin.com/company/mediconnect" target="_blank" class="social-link-item">
                    <span>💼</span>
                    <span>LinkedIn</span>
                </a>
                <a href="https://wa.me/96178955863" target="_blank" class="social-link-item">
                    <span>💬</span>
                    <span>WhatsApp</span>
                </a>
            </div>
        </div>
    </div>

    <div class="footer-bottom">
        <p>&copy; 2026 Medi-Connect. All Rights Reserved.</p>
       
    </div>
</footer>

<script src="assets/js/main.js"></script>
</body>
</html>










