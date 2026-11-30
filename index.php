<?php
session_start();

$uploadDir = __DIR__ . '/uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$message = "";
$messageType = "success";

function e($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

function getImage($prefix, $directory) {
    $files = glob($directory . $prefix . '-*');
    if (!$files) return "";
    usort($files, fn($a, $b) => filemtime($b) - filemtime($a));
    return "uploads/" . basename($files[0]);
}

// Upload college logo and campus image
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["upload_images"])) {
    foreach (["college_logo" => "logo", "campus_image" => "campus"] as $field => $prefix) {
        if (!isset($_FILES[$field]) || $_FILES[$field]["error"] === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        $file = $_FILES[$field];

        if ($file["error"] !== UPLOAD_ERR_OK) {
            $message = "Image upload failed.";
            $messageType = "error";
            continue;
        }

        if ($file["size"] > 5 * 1024 * 1024) {
            $message = "Each image must be smaller than 5 MB.";
            $messageType = "error";
            continue;
        }

        $imageInfo = @getimagesize($file["tmp_name"]);
        $mime = $imageInfo["mime"] ?? "";
        $allowed = [
            "image/jpeg" => "jpg",
            "image/png" => "png",
            "image/webp" => "webp"
        ];

        if (!$imageInfo || !isset($allowed[$mime])) {
            $message = "Only JPG, PNG and WEBP images are allowed.";
            $messageType = "error";
            continue;
        }

        $filename = $prefix . "-" . bin2hex(random_bytes(8)) . "." . $allowed[$mime];

        if (move_uploaded_file($file["tmp_name"], $uploadDir . $filename)) {
            $message = "Images uploaded successfully!";
            $messageType = "success";
        } else {
            $message = "Unable to save image. Check folder permissions.";
            $messageType = "error";
        }
    }
}

// Contact form demonstration
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["contact_submit"])) {
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $subject = trim($_POST["subject"] ?? "");
    $details = trim($_POST["details"] ?? "");

    if ($name === "" || !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        $subject === "" || $details === "") {
        $message = "Please enter valid details in all contact fields.";
        $messageType = "error";
    } else {
        $message = "Thank you, " . $name . "! Your enquiry was received by this demo portal.";
        $messageType = "success";
    }
}

// Demonstration login only; no real authentication is performed.
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["student_login"])) {
    $studentId = trim($_POST["student_id"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($studentId === "" || $password === "") {
        $message = "Please enter your student ID and password.";
        $messageType = "error";
    } else {
        $message = "Demo only: connect a secure student database to enable actual login.";
        $messageType = "success";
    }
}

$logo = getImage("logo", $uploadDir);
$campus = getImage("campus", $uploadDir);
$campusFallback = "https://images.unsplash.com/photo-1562774053-701939374585?w=1800";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AGNI College | Official Portal</title>

<style>
* { margin: 0; padding: 0; box-sizing: border-box; scroll-behavior: smooth; }

:root {
    --primary: #102b50;
    --secondary: #1e4775;
    --accent: #d6a84b;
    --light: #f4f7fb;
    --white: #ffffff;
    --text: #26364b;
}

body {
    font-family: "Segoe UI", Arial, sans-serif;
    background: var(--light);
    color: var(--text);
    line-height: 1.6;
}

.container { width: 90%; max-width: 1200px; margin: auto; }

header {
    background: var(--white);
    position: sticky;
    top: 0;
    z-index: 100;
    box-shadow: 0 3px 15px rgba(0,0,0,.08);
}

.navbar {
    min-height: 85px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
}

.brand { display: flex; align-items: center; gap: 12px; text-decoration: none; }
.brand img { width: 60px; height: 60px; object-fit: contain; }
.brand h2 { color: var(--primary); font-size: 22px; letter-spacing: 1px; }
.brand span { color: var(--accent); display: block; font-size: 11px; letter-spacing: 2px; }

.nav-links { display: flex; align-items: center; gap: 25px; }
.nav-links a {
    color: var(--primary);
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    transition: .3s;
}
.nav-links a:hover { color: var(--accent); }

.login-btn, .main-btn {
    display: inline-block;
    background: var(--accent);
    color: var(--primary);
    padding: 11px 22px;
    border-radius: 5px;
    text-decoration: none;
    border: none;
    cursor: pointer;
    font-weight: 700;
}

.menu-btn {
    display: none;
    font-size: 27px;
    background: none;
    border: none;
    color: var(--primary);
    cursor: pointer;
}

.hero {
    min-height: 570px;
    display: flex;
    align-items: center;
    color: white;
    background:
        linear-gradient(90deg, rgba(8,28,55,.92), rgba(8,28,55,.55)),
        url('<?php echo e($campus ?: $campusFallback); ?>') center/cover;
}

.hero-content { max-width: 700px; padding: 90px 0; }
.hero-tag { color: var(--accent); font-weight: 700; letter-spacing: 3px; font-size: 13px; }
.hero h1 { font-size: clamp(38px, 6vw, 65px); line-height: 1.15; margin: 20px 0; }
.hero p { font-size: 17px; max-width: 600px; color: #e4eaf1; margin-bottom: 30px; }

.section { padding: 85px 0; }
.section-heading { text-align: center; margin-bottom: 45px; }
.section-heading span { color: #b78b35; font-size: 13px; font-weight: 700; letter-spacing: 3px; }
.section-heading h2 { color: var(--primary); font-size: 34px; margin-top: 8px; }
.section-heading p { color: #68778b; margin-top: 10px; }

.about-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    align-items: center;
    gap: 45px;
}
.about-image img { width: 100%; height: 350px; object-fit: cover; border-radius: 12px; }
.about-text h2 { font-size: 32px; color: var(--primary); margin: 12px 0 18px; }
.about-text p { color: #64748b; margin-bottom: 15px; }

.stats { background: var(--primary); color: white; padding: 40px 0; }
.stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); text-align: center; gap: 20px; }
.stat h2 { color: var(--accent); font-size: 35px; }
.stat p { color: #dce6f3; }

.departments, .notice-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 22px; }
.department-card, .notice-card, .panel {
    background: white;
    padding: 28px;
    border-radius: 10px;
    box-shadow: 0 5px 20px rgba(0,0,0,.05);
    transition: .3s;
}
.department-card:hover, .notice-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,.10);
}
.department-card .symbol { font-size: 30px; }
.department-card h3, .notice-card h3 { color: var(--primary); margin: 12px 0 7px; }
.department-card p, .notice-card p { color: #64748b; font-size: 14px; }
.notice-card small { color: #b78b35; font-weight: bold; }

.admission {
    background: linear-gradient(110deg, #102b50, #244e7c);
    color: white;
    text-align: center;
    padding: 65px 20px;
}
.admission h2 { font-size: 34px; margin-bottom: 12px; }
.admission p { margin-bottom: 25px; color: #dce6f3; }

.portal-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
.panel h3 { color: var(--primary); margin-bottom: 20px; }
.form-group { margin-bottom: 16px; }
.form-group label { display: block; margin-bottom: 7px; font-size: 14px; font-weight: 600; }
.form-group input, .form-group textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #dce3ed;
    border-radius: 5px;
    font: inherit;
    outline: none;
}
.form-group input:focus, .form-group textarea:focus { border-color: var(--secondary); }
.form-group textarea { resize: vertical; min-height: 100px; }

.message {
    width: 90%;
    max-width: 1200px;
    margin: 20px auto;
    padding: 15px;
    border-radius: 6px;
}
.success { background: #e4f7eb; color: #176a39; }
.error { background: #fde8e8; color: #a52222; }

.upload-section { background: #eaf0f7; }
.upload-section .panel { max-width: 750px; margin: auto; }
.preview { width: 120px; max-height: 100px; object-fit: contain; margin: 10px 0; display: none; }

footer { background: #091e38; color: white; padding: 45px 0 20px; }
.footer-grid { display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 35px; margin-bottom: 30px; }
footer h3, footer h4 { color: var(--accent); margin-bottom: 15px; }
footer p, footer a { color: #c6d2e1; font-size: 14px; text-decoration: none; }
.footer-links a { display: block; margin-bottom: 8px; }
.copyright { text-align: center; padding-top: 20px; border-top: 1px solid #34475e; color: #aab8c9; font-size: 13px; }

@media(max-width: 850px) {
    .menu-btn { display: block; }
    .nav-links {
        display: none;
        position: absolute;
        top: 85px;
        left: 0;
        width: 100%;
        background: white;
        padding: 25px;
        flex-direction: column;
        box-shadow: 0 5px 10px rgba(0,0,0,.1);
    }
    .nav-links.active { display: flex; }
    .about-grid, .portal-grid { grid-template-columns: 1fr; }
    .departments, .notice-grid { grid-template-columns: repeat(2, 1fr); }
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
}

@media(max-width: 550px) {
    .departments, .notice-grid, .footer-grid { grid-template-columns: 1fr; }
    .brand h2 { font-size: 18px; }
    .section { padding: 60px 0; }
    .hero { min-height: 480px; }
}
</style>
</head>

<body>
<header>
    <div class="container navbar">
        <a href="#home" class="brand">
            <?php if ($logo): ?>
                <img src="<?php echo e($logo); ?>" alt="AGNI College Logo">
            <?php else: ?>
                <div style="font-size:42px" aria-hidden="true">🎓</div>
            <?php endif; ?>
            <div>
                <h2>AGNI COLLEGE</h2>
                <span>EXCELLENCE IN EDUCATION</span>
            </div>
        </a>

        <button class="menu-btn" id="menuBtn" aria-label="Toggle navigation">☰</button>
        <nav class="nav-links" id="navLinks">
            <a href="#home">Home</a>
            <a href="#about">About</a>
            <a href="#departments">Departments</a>
            <a href="#notices">Notices</a>
            <a href="#admissions">Admissions</a>
            <a href="#contact">Contact</a>
            <a href="#student-login" class="login-btn">Student Login</a>
        </nav>
    </div>
</header>

<?php if ($message): ?>
    <div class="message <?php echo e($messageType); ?>"><?php echo e($message); ?></div>
<?php endif; ?>

<section class="hero" id="home">
    <div class="container">
        <div class="hero-content">
            <span class="hero-tag">WELCOME TO AGNI COLLEGE</span>
            <h1>Learn Today.<br>Lead Tomorrow.</h1>
            <p>Discover knowledge, develop your skills and build a successful future with quality education, innovation and excellence.</p>
            <a href="#about" class="main-btn">Explore Our College</a>
        </div>
    </div>
</section>

<section class="section" id="about">
    <div class="container about-grid">
        <div class="about-image">
            <img src="<?php echo e($campus ?: $campusFallback); ?>" alt="College campus">
        </div>
        <div class="about-text">
            <span style="color:#b78b35;font-weight:bold;letter-spacing:2px">ABOUT OUR INSTITUTION</span>
            <h2>Building Knowledge. Creating Opportunities.</h2>
            <p>AGNI College is committed to providing quality education and developing future-ready professionals.</p>
            <p>Our institution focuses on academic excellence, practical learning, innovation, research and the overall development of students.</p>
            <a href="#departments" class="main-btn">Discover Departments</a>
        </div>
    </div>
</section>

<section class="stats">
    <div class="container stats-grid">
        <div class="stat"><h2>9+</h2><p>Academic Departments</p></div>
        <div class="stat"><h2>100%</h2><p>Learning Commitment</p></div>
        <div class="stat"><h2>01</h2><p>Learning Community</p></div>
        <div class="stat"><h2>∞</h2><p>Opportunities</p></div>
    </div>
</section>

<section class="section" id="departments">
    <div class="container">
        <div class="section-heading">
            <span>ACADEMIC EXCELLENCE</span>
            <h2>Our Departments</h2>
            <p>Explore our academic programmes and engineering disciplines.</p>
        </div>
        <div class="departments">
            <div class="department-card"><div class="symbol">💻</div><h3>Information Technology</h3><p>Technology, programming, software and digital innovation.</p></div>
            <div class="department-card"><div class="symbol">🖥️</div><h3>Computer Science</h3><p>Computing, software development and emerging technologies.</p></div>
            <div class="department-card"><div class="symbol">⚙️</div><h3>Mechanical Engineering</h3><p>Machines, manufacturing and engineering design.</p></div>
            <div class="department-card"><div class="symbol">📡</div><h3>Electronics & Communication</h3><p>Electronics, communication and embedded systems.</p></div>
            <div class="department-card"><div class="symbol">📊</div><h3>Artificial Intelligence & Data Science</h3><p>Artificial intelligence, analytics and intelligent systems.</p></div>
            <div class="department-card"><div class="symbol">🏗️</div><h3>Civil Engineering</h3><p>Infrastructure, construction and structural engineering.</p></div>
            <div class="department-card"><div class="symbol">🩺</div><h3>Biomedical Engineering</h3><p>Healthcare technology and medical engineering.</p></div>
            <div class="department-card"><div class="symbol">⚡</div><h3>Electrical Engineering</h3><p>Electrical systems, power and energy technologies.</p></div>
            <div class="department-card"><div class="symbol">🤖</div><h3>Mechatronics</h3><p>Robotics, automation and intelligent mechanical systems.</p></div>
        </div>
    </div>
</section>

<section class="section" id="notices" style="background:#edf2f8">
    <div class="container">
        <div class="section-heading">
            <span>STAY INFORMED</span>
            <h2>Latest Announcements</h2>
            <p>Important updates for our college community.</p>
        </div>
        <div class="notice-grid">
            <div class="notice-card"><small>ACADEMIC UPDATE</small><h3>Semester Examination</h3><p>Students are requested to check their examination schedules through the college office.</p></div>
            <div class="notice-card"><small>STUDENT ACTIVITIES</small><h3>Technical Events</h3><p>Stay updated about upcoming technical events, workshops and competitions.</p></div>
            <div class="notice-card"><small>GENERAL NOTICE</small><h3>College Announcements</h3><p>Check the college notice board regularly for important institutional updates.</p></div>
        </div>
    </div>
</section>

<section class="admission" id="admissions">
    <div class="container">
        <h2>Your Future Starts Here</h2>
        <p>Take the next step towards your academic and professional goals.</p>
        <a href="#contact" class="main-btn">Contact Admissions</a>
    </div>
</section>

<section class="section" id="student-login">
    <div class="container">
        <div class="section-heading">
            <span>COLLEGE CONNECT</span>
            <h2>Student & Community Portal</h2>
            <p>Access the student login interface or contact our institution.</p>
        </div>

        <div class="portal-grid">
            <div class="panel">
                <h3>🎓 Student Login</h3>
                <form method="POST" action="#student-login">
                    <div class="form-group">
                        <label for="student_id">Student ID</label>
                        <input id="student_id" type="text" name="student_id" placeholder="Enter your student ID" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input id="password" type="password" name="password" placeholder="Enter your password" required>
                    </div>
                    <button type="submit" name="student_login" class="main-btn">Login to Portal</button>
                    <p style="margin-top:15px;font-size:12px;color:#718096">Demonstration interface. Real student authentication requires a secure database.</p>
                </form>
            </div>

            <div class="panel" id="contact">
                <h3>✉ Contact Us</h3>
                <form method="POST" action="#contact">
                    <div class="form-group"><label for="name">Your Name</label><input id="name" type="text" name="name" placeholder="Enter your name" required></div>
                    <div class="form-group"><label for="email">Email Address</label><input id="email" type="email" name="email" placeholder="Enter your email" required></div>
                    <div class="form-group"><label for="subject">Subject</label><input id="subject" type="text" name="subject" placeholder="Enter subject" required></div>
                    <div class="form-group"><label for="details">Message</label><textarea id="details" name="details" placeholder="Write your message" required></textarea></div>
                    <button type="submit" name="contact_submit" class="main-btn">Submit Enquiry</button>
                </form>
            </div>
        </div>
    </div>
</section>

<section class="section upload-section" id="customize">
    <div class="container">
        <div class="section-heading">
            <span>PERSONALIZE YOUR WEBSITE</span>
            <h2>Customize College Images</h2>
            <p>Upload your official AGNI logo and college campus photograph.</p>
        </div>
        <div class="panel">
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="college_logo">Upload AGNI College Logo</label>
                    <input id="college_logo" type="file" name="college_logo" accept="image/png,image/jpeg,image/webp" onchange="previewImage(this,'logoPreview')">
                    <img id="logoPreview" class="preview" alt="Logo preview">
                </div>
                <div class="form-group">
                    <label for="campus_image">Upload College Campus Image</label>
                    <input id="campus_image" type="file" name="campus_image" accept="image/png,image/jpeg,image/webp" onchange="previewImage(this,'campusPreview')">
                    <img id="campusPreview" class="preview" alt="Campus preview">
                </div>
                <p style="font-size:13px;color:#718096;margin-bottom:18px">Supported formats: JPG, PNG and WEBP. Maximum size: 5 MB per image.</p>
                <button type="submit" name="upload_images" class="main-btn">Upload Images</button>
            </form>
        </div>
    </div>
</section>

<footer>
    <div class="container">
        <div class="footer-grid">
            <div><h3>AGNI COLLEGE</h3><p>Empowering students through knowledge, innovation, education and excellence.</p></div>
            <div class="footer-links"><h4>Quick Links</h4><a href="#home">Home</a><a href="#about">About Us</a><a href="#departments">Departments</a><a href="#notices">Announcements</a></div>
            <div class="footer-links"><h4>Student Corner</h4><a href="#student-login">Student Login</a><a href="#admissions">Admissions</a><a href="#contact">Contact</a><a href="#customize">Customize Images</a></div>
        </div>
        <div class="copyright">© <?php echo date("Y"); ?> AGNI College Portal. All Rights Reserved.</div>
    </div>
</footer>

<script>
const menuBtn = document.getElementById("menuBtn");
const navLinks = document.getElementById("navLinks");

menuBtn.addEventListener("click", function() {
    navLinks.classList.toggle("active");
});

document.querySelectorAll(".nav-links a").forEach(function(link) {
    link.addEventListener("click", function() {
        navLinks.classList.remove("active");
    });
});

function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    const file = input.files[0];

    if (!file) {
        preview.style.display = "none";
        return;
    }

    if (!["image/jpeg", "image/png", "image/webp"].includes(file.type)) {
        alert("Please select a JPG, PNG or WEBP image.");
        input.value = "";
        preview.style.display = "none";
        return;
    }

    if (file.size > 5 * 1024 * 1024) {
        alert("Image must be smaller than 5 MB.");
        input.value = "";
        preview.style.display = "none";
        return;
    }

    const reader = new FileReader();
    reader.onload = function(event) {
        preview.src = event.target.result;
        preview.style.display = "block";
    };
    reader.readAsDataURL(file);
}
</script>
</body>
</html>
