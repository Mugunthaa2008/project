<?php
/**
 * AGNI COLLEGE PORTAL  -  single combined file (PHP + HTML + CSS + JS)
 * ---------------------------------------------------------------
 * Run:   php -S localhost:8000      then open  http://localhost:8000/agni.php
 * Demo logins:
 *    Student -> ID: student   Password: student123
 *    Admin   -> ID: admin     Password: admin123
 * Custom images (optional): create an "images" folder next to this file and add
 *    images/logo.png  (your logo)   images/hero.jpg  (hero background)
 *    images/campus.jpg (about section)
 * IMPORTANT: replace the demo users with a real database before going live.
 */
session_start();

/* ---------- CONFIG ---------- */
const COLLEGE      = 'Agni College';
const TAGLINE      = 'Ignite Knowledge. Illuminate the Future.';
const DATA_DIR     = __DIR__ . '/data';

$USERS = [
    'student' => ['name' => 'Aarav Kumar',  'role' => 'student', 'pass' => 'student123', 'dept' => 'B.Tech Computer Science', 'roll' => 'AGN24CS017', 'year' => 'II Year'],
    'admin'   => ['name' => 'Administrator','role' => 'admin',   'pass' => 'admin123',   'dept' => 'Administration',          'roll' => 'STAFF-001',  'year' => '-'],
];

$NOTICES = [
    ['date' => '02 Dec 2026', 'tag' => 'Exam',    'text' => 'End-semester examination timetable for Odd Semester released.'],
    ['date' => '05 Dec 2026', 'tag' => 'Event',   'text' => 'Agni Tech Fest "Spark 2026" – registrations open for all departments.'],
    ['date' => '10 Dec 2026', 'tag' => 'Fees',    'text' => 'Last date to pay semester fees without late fine.'],
    ['date' => '15 Dec 2026', 'tag' => 'Holiday', 'text' => 'Campus closed for Winter Break from 24 Dec to 02 Jan.'],
    ['date' => '20 Dec 2026', 'tag' => 'Placement','text' => 'Campus recruitment drive by top MNCs – final year students.'],
];

$COURSES = [
    ['cat' => 'eng', 'icon' => '💻', 'name' => 'B.Tech Computer Science',   'dur' => '4 Years', 'seats' => 120, 'desc' => 'AI, cloud, cybersecurity and full-stack engineering.'],
    ['cat' => 'eng', 'icon' => '⚙️', 'name' => 'B.Tech Mechanical',          'dur' => '4 Years', 'seats' => 60,  'desc' => 'Design, thermal systems, robotics and manufacturing.'],
    ['cat' => 'eng', 'icon' => '⚡', 'name' => 'B.Tech Electronics',         'dur' => '4 Years', 'seats' => 60,  'desc' => 'VLSI, embedded systems, IoT and communication.'],
    ['cat' => 'mgmt','icon' => '📊', 'name' => 'BBA / MBA',                  'dur' => '3 / 2 Yrs','seats' => 90, 'desc' => 'Leadership, finance, marketing and analytics.'],
    ['cat' => 'sci', 'icon' => '🔬', 'name' => 'B.Sc Physics & Chemistry',   'dur' => '3 Years', 'seats' => 80,  'desc' => 'Research-driven science with modern laboratories.'],
    ['cat' => 'sci', 'icon' => '🧮', 'name' => 'B.Sc Mathematics',           'dur' => '3 Years', 'seats' => 60,  'desc' => 'Pure and applied mathematics, statistics and data science.'],
];

/* ---------- HELPERS ---------- */
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function flash($msg = null, $type = 'ok') {
    if ($msg !== null) { $_SESSION['flash'] = ['m' => $msg, 't' => $type]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function csrf() { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function csrf_ok() { return isset($_POST['csrf']) && hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf']); }
function img($file) { return file_exists(__DIR__ . "/images/$file") ? "images/$file" : null; }
function save_record($file, $row) {
    if (!is_dir(DATA_DIR)) @mkdir(DATA_DIR, 0755, true);
    $path = DATA_DIR . "/$file";
    $all = file_exists($path) ? (json_decode(file_get_contents($path), true) ?: []) : [];
    $all[] = $row;
    return file_put_contents($path, json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX) !== false;
}
function load_records($file) {
    $p = DATA_DIR . "/$file";
    return file_exists($p) ? (json_decode(file_get_contents($p), true) ?: []) : [];
}

/* ---------- ACTIONS ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!csrf_ok()) { flash('Session expired. Please try again.', 'err'); header('Location: agni.php'); exit; }

    if ($action === 'login') {
        $id = strtolower(trim($_POST['uid'] ?? '')); $pw = $_POST['pwd'] ?? '';
        if (isset($USERS[$id]) && hash_equals($USERS[$id]['pass'], $pw)) {
            session_regenerate_id(true);
            $_SESSION['user'] = $id;
            header('Location: agni.php?page=portal'); exit;
        }
        flash('Invalid ID or password.', 'err'); header('Location: agni.php?login=1'); exit;
    }
    if ($action === 'logout') { session_destroy(); session_start(); flash('You have been logged out.'); header('Location: agni.php'); exit; }

    if ($action === 'apply') {
        $name = trim($_POST['name'] ?? ''); $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? ''); $course = trim($_POST['course'] ?? ''); $marks = trim($_POST['marks'] ?? '');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[0-9+\-\s]{8,15}$/', $phone) || $course === '') {
            flash('Please fill all fields correctly.', 'err');
        } else {
            $ok = save_record('applications.json', ['id' => 'APP' . date('ymd') . rand(100, 999), 'time' => date('Y-m-d H:i'), 'name' => $name, 'email' => $email, 'phone' => $phone, 'course' => $course, 'marks' => $marks]);
            flash($ok ? 'Application submitted successfully! Our admissions team will contact you.' : 'Could not save application. Check folder permissions.', $ok ? 'ok' : 'err');
        }
        header('Location: agni.php#admissions'); exit;
    }
    if ($action === 'contact') {
        $name = trim($_POST['name'] ?? ''); $email = trim($_POST['email'] ?? ''); $msg = trim($_POST['message'] ?? '');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($msg) < 5) {
            flash('Please complete the contact form correctly.', 'err');
        } else {
            save_record('messages.json', ['time' => date('Y-m-d H:i'), 'name' => $name, 'email' => $email, 'message' => $msg]);
            flash('Thank you! Your message has been received.');
        }
        header('Location: agni.php#contact'); exit;
    }
}

$me   = isset($_SESSION['user'], $USERS[$_SESSION['user']]) ? $USERS[$_SESSION['user']] : null;
$page = ($_GET['page'] ?? 'home') === 'portal' && $me ? 'portal' : 'home';
$flash = flash();
$heroImg = img('hero.jpg'); $campusImg = img('campus.jpg'); $logoImg = img('logo.png');

/* Logo markup (uses uploaded logo.png if present, else built-in SVG flame crest) */
function logo($size = 46) {
    global $logoImg;
    if ($logoImg) return '<img src="' . e($logoImg) . '" alt="Agni College logo" width="' . $size . '" height="' . $size . '">';
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 64 64" role="img" aria-label="Agni College logo">
      <defs><linearGradient id="lg1" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffb347"/><stop offset="1" stop-color="#e8481c"/></linearGradient></defs>
      <path d="M32 2 58 12v20c0 16-11 26-26 30C17 58 6 48 6 32V12z" fill="#0b1f3a" stroke="#f5b84a" stroke-width="2.5"/>
      <path d="M32 11c2 8 11 13 11 24a11 11 0 0 1-22 0c0-5 3-8 5-11 1 4 3 5 4 5-1-6 0-12 2-18z" fill="url(#lg1)"/>
      <path d="M32 29c1 4 5 6 5 11a5 5 0 0 1-10 0c0-3 2-4 3-6l2 3z" fill="#fff3c4"/>
      <path d="M18 50h28" stroke="#f5b84a" stroke-width="2" stroke-linecap="round"/></svg>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(COLLEGE) ?> – Official Portal</title>
<meta name="description" content="Agni College – admissions, courses, notices and student portal.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
<style>
:root{
  --navy:#0b1f3a; --navy2:#14325c; --flame:#f26a1b; --flame2:#e8481c; --gold:#f5b84a;
  --bg:#f6f8fc; --card:#ffffff; --text:#1d2a3d; --muted:#6a778b; --line:#e3e8f0;
  --radius:16px; --shadow:0 10px 30px rgba(11,31,58,.10);
}
*{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth}
body{font-family:'Inter',system-ui,sans-serif;background:var(--bg);color:var(--text);line-height:1.6}
h1,h2,h3{font-family:'Playfair Display',Georgia,serif;line-height:1.2;color:var(--navy)}
a{color:inherit;text-decoration:none}
img{max-width:100%;display:block}
.container{width:min(1180px,92%);margin:auto}
section{padding:84px 0}
.eyebrow{display:inline-block;color:var(--flame);font-weight:700;letter-spacing:.14em;font-size:.78rem;text-transform:uppercase;margin-bottom:10px}
.sec-head{text-align:center;max-width:680px;margin:0 auto 48px}
.sec-head h2{font-size:clamp(1.8rem,3.4vw,2.6rem);margin-bottom:12px}
.sec-head p{color:var(--muted)}
.btn{display:inline-flex;align-items:center;gap:8px;padding:13px 26px;border-radius:999px;font-weight:600;border:0;cursor:pointer;font-size:.95rem;transition:.25s;font-family:inherit}
.btn-primary{background:linear-gradient(135deg,var(--flame),var(--flame2));color:#fff;box-shadow:0 8px 20px rgba(232,72,28,.35)}
.btn-primary:hover{transform:translateY(-2px);box-shadow:0 12px 26px rgba(232,72,28,.45)}
.btn-ghost{background:transparent;color:#fff;border:1.5px solid rgba(255,255,255,.6)}
.btn-ghost:hover{background:#fff;color:var(--navy)}
.btn-outline{background:#fff;color:var(--navy);border:1.5px solid var(--line)}
.btn-outline:hover{border-color:var(--flame);color:var(--flame)}

/* Top bar + header */
.topbar{background:var(--navy);color:#cfd9ea;font-size:.82rem;padding:8px 0}
.topbar .container{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}
.topbar a:hover{color:var(--gold)}
header.nav{position:sticky;top:0;z-index:50;background:rgba(255,255,255,.94);backdrop-filter:blur(10px);border-bottom:1px solid var(--line);transition:.3s}
header.nav.scrolled{box-shadow:0 6px 24px rgba(11,31,58,.10)}
.nav .container{display:flex;align-items:center;justify-content:space-between;height:74px}
.brand{display:flex;align-items:center;gap:12px}
.brand b{font-family:'Playfair Display',serif;font-size:1.35rem;color:var(--navy);display:block;line-height:1}
.brand small{font-size:.68rem;color:var(--muted);letter-spacing:.06em}
.menu{display:flex;align-items:center;gap:6px;list-style:none}
.menu a{padding:9px 14px;border-radius:999px;font-weight:500;font-size:.93rem;color:var(--text);transition:.2s}
.menu a:hover,.menu a.active{background:#fff2e9;color:var(--flame)}
.burger{display:none;background:none;border:0;font-size:1.7rem;cursor:pointer;color:var(--navy)}

/* Hero */
.hero{position:relative;color:#fff;padding:0;overflow:hidden;background:linear-gradient(120deg,#08162c 0%,#14325c 55%,#7a2d12 130%)}
<?php if ($heroImg): ?>
.hero{background:linear-gradient(120deg,rgba(8,22,44,.92),rgba(20,50,92,.80)),url('<?= e($heroImg) ?>') center/cover}
<?php endif; ?>
.hero .container{display:grid;grid-template-columns:1.1fr .9fr;gap:40px;align-items:center;min-height:620px;padding:70px 0}
.hero h1{color:#fff;font-size:clamp(2.2rem,5vw,3.8rem);margin:14px 0 18px}
.hero h1 span{color:var(--gold)}
.hero p.lead{color:#d5deee;font-size:1.08rem;max-width:540px;margin-bottom:30px}
.hero .cta{display:flex;gap:14px;flex-wrap:wrap}
.pill{display:inline-flex;gap:8px;align-items:center;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.22);padding:7px 16px;border-radius:999px;font-size:.82rem}
.hero-art{position:relative}
.hero-art svg{width:100%;height:auto;filter:drop-shadow(0 30px 50px rgba(0,0,0,.35))}
.spark{position:absolute;border-radius:50%;background:var(--gold);opacity:.7;animation:float 6s ease-in-out infinite}
@keyframes float{50%{transform:translateY(-16px)}}

/* Notice ticker */
.ticker{background:linear-gradient(90deg,var(--flame2),var(--flame));color:#fff;overflow:hidden;white-space:nowrap}
.ticker .container{display:flex;align-items:center;height:46px}
.ticker strong{background:var(--navy);padding:6px 14px;border-radius:6px;font-size:.8rem;letter-spacing:.08em;margin-right:18px;flex-shrink:0}
.ticker .track{display:inline-block;padding-left:100%;animation:scroll 38s linear infinite;font-size:.9rem}
.ticker:hover .track{animation-play-state:paused}
@keyframes scroll{to{transform:translateX(-100%)}}

/* Stats */
.stats{margin-top:-56px;position:relative;z-index:5;padding:0}
.stats .grid{background:#fff;border-radius:var(--radius);box-shadow:var(--shadow);display:grid;grid-template-columns:repeat(4,1fr);padding:34px 20px}
.stat{text-align:center;border-right:1px solid var(--line)}
.stat:last-child{border:0}
.stat b{font-family:'Playfair Display',serif;font-size:2.3rem;color:var(--flame);display:block}
.stat span{color:var(--muted);font-size:.9rem}

/* About */
.about .grid{display:grid;grid-template-columns:1fr 1fr;gap:56px;align-items:center}
.about-img{border-radius:var(--radius);overflow:hidden;box-shadow:var(--shadow);position:relative;background:linear-gradient(135deg,#14325c,#0b1f3a);aspect-ratio:4/3}
.about-img img{width:100%;height:100%;object-fit:cover}
.about-img svg{width:100%;height:100%}
.badge{position:absolute;right:-14px;bottom:24px;background:var(--flame);color:#fff;padding:16px 22px;border-radius:14px 0 0 14px;box-shadow:var(--shadow);text-align:center}
.badge b{font-size:1.7rem;display:block;font-family:'Playfair Display',serif}
.about h2{font-size:clamp(1.8rem,3.2vw,2.5rem);margin-bottom:16px}
.about p{color:var(--muted);margin-bottom:18px}
.checks{list-style:none;display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:20px 0 28px}
.checks li::before{content:"✔";color:var(--flame);margin-right:8px;font-weight:700}

/* Courses */
.courses{background:#fff}
.filters{display:flex;justify-content:center;gap:10px;flex-wrap:wrap;margin-bottom:34px}
.chip{padding:9px 20px;border-radius:999px;border:1.5px solid var(--line);background:#fff;cursor:pointer;font-weight:600;font-size:.88rem;font-family:inherit;color:var(--text);transition:.2s}
.chip.on,.chip:hover{background:var(--navy);color:#fff;border-color:var(--navy)}
.cards{display:grid;grid-template-columns:repeat(3,1fr);gap:24px}
.card{background:var(--card);border:1px solid var(--line);border-radius:var(--radius);padding:30px;transition:.3s;position:relative;overflow:hidden}
.card::before{content:"";position:absolute;left:0;top:0;width:100%;height:4px;background:linear-gradient(90deg,var(--flame),var(--gold));transform:scaleX(0);transform-origin:left;transition:.35s}
.card:hover{transform:translateY(-6px);box-shadow:var(--shadow)}
.card:hover::before{transform:scaleX(1)}
.card .ic{width:58px;height:58px;border-radius:14px;background:#fff2e9;display:grid;place-items:center;font-size:1.7rem;margin-bottom:18px}
.card h3{font-size:1.2rem;margin-bottom:8px}
.card p{color:var(--muted);font-size:.93rem;margin-bottom:16px}
.meta{display:flex;gap:14px;font-size:.8rem;color:var(--navy);font-weight:600}
.meta span{background:var(--bg);padding:5px 12px;border-radius:999px}

/* Notices + events */
.nl{display:grid;grid-template-columns:1.2fr .8fr;gap:30px}
.panel{background:#fff;border-radius:var(--radius);box-shadow:var(--shadow);padding:30px}
.panel h3{margin-bottom:18px;font-size:1.3rem}
.notice{display:flex;gap:16px;padding:15px 0;border-bottom:1px dashed var(--line)}
.notice:last-child{border:0}
.nd{min-width:70px;text-align:center;background:var(--navy);color:#fff;border-radius:10px;padding:8px 4px;font-size:.78rem;line-height:1.3}
.nd b{display:block;font-size:1.3rem;color:var(--gold)}
.tag{display:inline-block;font-size:.68rem;font-weight:700;background:#fff2e9;color:var(--flame);padding:2px 10px;border-radius:999px;margin-bottom:4px;text-transform:uppercase;letter-spacing:.06em}
.why{list-style:none;display:grid;gap:16px}
.why li{display:flex;gap:14px;align-items:flex-start}
.why i{font-style:normal;width:42px;height:42px;flex-shrink:0;border-radius:12px;background:#fff2e9;display:grid;place-items:center;font-size:1.2rem}
.why b{display:block;color:var(--navy)}
.why span{font-size:.88rem;color:var(--muted)}

/* Gallery */
.gal{display:grid;grid-template-columns:repeat(4,1fr);gap:16px}
.gal div{border-radius:14px;aspect-ratio:1;display:grid;place-items:center;font-size:2.6rem;color:#fff;transition:.3s;cursor:pointer}
.gal div:nth-child(1),.gal div:nth-child(6){grid-column:span 2;aspect-ratio:2/1}
.gal div:hover{transform:scale(1.03);box-shadow:var(--shadow)}
.gal small{display:block;font-size:.8rem;font-weight:600;margin-top:4px;font-family:'Inter'}
.gal div>span{text-align:center}

/* Admissions + contact */
.adm{background:linear-gradient(135deg,var(--navy),var(--navy2));color:#fff}
.adm .grid{display:grid;grid-template-columns:1fr 1fr;gap:56px;align-items:center}
.adm h2{color:#fff;font-size:clamp(1.8rem,3.2vw,2.5rem);margin-bottom:16px}
.adm p{color:#cfd9ea;margin-bottom:20px}
.steps{list-style:none;counter-reset:s;display:grid;gap:14px}
.steps li{counter-increment:s;display:flex;gap:14px;align-items:center}
.steps li::before{content:counter(s);width:36px;height:36px;border-radius:50%;background:var(--flame);display:grid;place-items:center;font-weight:700;flex-shrink:0}
form.f{background:#fff;color:var(--text);border-radius:var(--radius);padding:34px;box-shadow:0 20px 50px rgba(0,0,0,.25)}
form.f h3{margin-bottom:18px}
.fg{margin-bottom:15px}
.fg label{display:block;font-size:.82rem;font-weight:600;margin-bottom:6px;color:var(--navy)}
.fg input,.fg select,.fg textarea{width:100%;padding:12px 14px;border:1.5px solid var(--line);border-radius:10px;font:inherit;background:#fafbfe;transition:.2s}
.fg input:focus,.fg select:focus,.fg textarea:focus{outline:0;border-color:var(--flame);background:#fff;box-shadow:0 0 0 4px rgba(242,106,27,.12)}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.err{color:#c62828;font-size:.76rem;margin-top:4px;display:none}
.fg.bad input,.fg.bad select,.fg.bad textarea{border-color:#c62828}
.fg.bad .err{display:block}
.contact .grid{display:grid;grid-template-columns:.9fr 1.1fr;gap:40px}
.info{display:grid;gap:18px;align-content:start}
.info div{display:flex;gap:16px;background:#fff;padding:20px;border-radius:14px;box-shadow:var(--shadow)}
.info i{font-style:normal;font-size:1.5rem}
.info b{color:var(--navy);display:block}
.info span{color:var(--muted);font-size:.9rem}

/* Footer */
footer{background:#07142a;color:#aab6cc;padding:60px 0 0;font-size:.92rem}
footer .grid{display:grid;grid-template-columns:1.5fr 1fr 1fr 1fr;gap:36px;padding-bottom:40px}
footer h4{color:#fff;margin-bottom:16px;font-size:1rem}
footer ul{list-style:none;display:grid;gap:9px}
footer a:hover{color:var(--gold)}
.copy{border-top:1px solid rgba(255,255,255,.1);padding:18px 0;text-align:center;font-size:.82rem}

/* Flash + modal */
.flash{position:fixed;top:92px;right:20px;z-index:200;padding:14px 22px;border-radius:12px;color:#fff;box-shadow:var(--shadow);animation:slide .4s;max-width:380px;font-weight:500}
.flash.ok{background:#1b8a4b}.flash.err{background:#c62828}
@keyframes slide{from{transform:translateX(120%)}}
.modal{position:fixed;inset:0;background:rgba(7,20,42,.7);backdrop-filter:blur(4px);display:none;place-items:center;z-index:150;padding:20px}
.modal.open{display:grid}
.mbox{background:#fff;border-radius:20px;width:min(420px,100%);padding:36px;position:relative;animation:pop .3s}
@keyframes pop{from{transform:scale(.92);opacity:0}}
.mbox .x{position:absolute;right:16px;top:12px;background:none;border:0;font-size:1.6rem;cursor:pointer;color:var(--muted)}
.mbox .top{text-align:center;margin-bottom:22px}
.mbox .top svg,.mbox .top img{margin:0 auto 10px}
.hint{background:#fff7ef;border:1px dashed var(--flame);padding:10px 14px;border-radius:10px;font-size:.78rem;margin-top:14px;color:#6b3a14}

/* Portal dashboard */
.dash-wrap{display:grid;grid-template-columns:250px 1fr;min-height:calc(100vh - 74px)}
.side{background:var(--navy);color:#cfd9ea;padding:28px 18px}
.profile{text-align:center;padding-bottom:22px;border-bottom:1px solid rgba(255,255,255,.12);margin-bottom:18px}
.avatar{width:76px;height:76px;border-radius:50%;background:linear-gradient(135deg,var(--flame),var(--gold));display:grid;place-items:center;font-size:2rem;font-weight:700;color:#fff;margin:0 auto 10px}
.profile b{color:#fff;display:block}.profile small{font-size:.76rem}
.side button.t{display:flex;gap:12px;width:100%;text-align:left;padding:12px 14px;background:none;border:0;color:inherit;border-radius:10px;cursor:pointer;font:inherit;margin-bottom:4px;transition:.2s}
.side button.t:hover,.side button.t.on{background:rgba(255,255,255,.1);color:#fff}
.side button.t.on{box-shadow:inset 3px 0 0 var(--flame)}
.main{padding:34px;overflow:auto}
.main h2{font-size:1.7rem;margin-bottom:6px}
.main .sub{color:var(--muted);margin-bottom:26px}
.kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;margin-bottom:26px}
.kpi{background:#fff;border-radius:14px;padding:22px;box-shadow:var(--shadow);border-left:4px solid var(--flame)}
.kpi span{font-size:.8rem;color:var(--muted)}.kpi b{display:block;font-size:1.7rem;color:var(--navy);font-family:'Playfair Display',serif}
.tab{display:none}.tab.on{display:block;animation:pop .3s}
table{width:100%;border-collapse:collapse;background:#fff;border-radius:14px;overflow:hidden;box-shadow:var(--shadow);font-size:.92rem}
th{background:var(--navy);color:#fff;text-align:left;padding:13px 16px;font-weight:600}
td{padding:13px 16px;border-bottom:1px solid var(--line)}
tr:last-child td{border:0}
.bar{height:10px;background:#e9edf5;border-radius:99px;overflow:hidden;min-width:120px}
.bar i{display:block;height:100%;background:linear-gradient(90deg,var(--flame),var(--gold));border-radius:99px}
.ok-b{color:#1b8a4b;font-weight:700}.warn-b{color:#c62828;font-weight:700}
.tt td:first-child{font-weight:700;color:var(--navy)}

/* Reveal */
.rv{opacity:0;transform:translateY(26px);transition:.8s}
.rv.in{opacity:1;transform:none}

/* Responsive */
@media(max-width:960px){
  .hero .container,.about .grid,.adm .grid,.contact .grid,.nl{grid-template-columns:1fr}
  .hero-art{display:none}
  .cards{grid-template-columns:1fr 1fr}
  .stats .grid{grid-template-columns:1fr 1fr;gap:24px}
  .stat:nth-child(2){border:0}
  footer .grid{grid-template-columns:1fr 1fr}
  .gal{grid-template-columns:1fr 1fr}
  .dash-wrap{grid-template-columns:1fr}
  .side{display:flex;flex-wrap:wrap;gap:6px;padding:14px}.profile{display:none}
  .side button.t{width:auto}
  .kpis{grid-template-columns:1fr 1fr}
}
@media(max-width:760px){
  .burger{display:block}
  .menu{position:absolute;top:74px;left:0;right:0;background:#fff;flex-direction:column;padding:16px;border-bottom:1px solid var(--line);display:none;align-items:stretch}
  .menu.open{display:flex}
  .cards{grid-template-columns:1fr}.row2,.checks{grid-template-columns:1fr}
  section{padding:60px 0}
  .main{padding:20px;overflow-x:auto}
}
</style>
</head>
<body>

<?php if ($flash): ?><div class="flash <?= e($flash['t']) ?>" id="flash"><?= e($flash['m']) ?></div><?php endif; ?>

<div class="topbar">
  <div class="container">
    <span>📞 +91 44 2345 6789 &nbsp;|&nbsp; ✉️ info@agnicollege.edu.in</span>
    <span><a href="#notices">Notices</a> &nbsp;•&nbsp; <a href="#admissions">Admissions 2027 Open</a> &nbsp;•&nbsp; <a href="#contact">Contact</a></span>
  </div>
</div>

<header class="nav" id="nav">
  <div class="container">
    <a class="brand" href="agni.php"><?= logo(46) ?><span><b>AGNI COLLEGE</b><small>AUTONOMOUS • EST. 1998</small></span></a>
    <button class="burger" id="burger" aria-label="Menu">☰</button>
    <ul class="menu" id="menu">
      <?php if ($page === 'portal'): ?>
        <li><a href="agni.php">Home</a></li>
        <li><a class="active" href="agni.php?page=portal">My Portal</a></li>
        <li>
          <form method="post" style="display:inline">
            <input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="action" value="logout">
            <button class="btn btn-primary" style="padding:9px 20px">Logout</button>
          </form>
        </li>
      <?php else: ?>
        <li><a href="#home" class="active">Home</a></li>
        <li><a href="#about">About</a></li>
        <li><a href="#courses">Courses</a></li>
        <li><a href="#notices">Notices</a></li>
        <li><a href="#gallery">Campus</a></li>
        <li><a href="#admissions">Admissions</a></li>
        <li><a href="#contact">Contact</a></li>
        <li>
          <?php if ($me): ?><a class="btn btn-primary" href="agni.php?page=portal">Go to Portal</a>
          <?php else: ?><button class="btn btn-primary" id="openLogin" style="padding:10px 22px">🔐 Login</button><?php endif; ?>
        </li>
      <?php endif; ?>
    </ul>
  </div>
</header>

<?php if ($page === 'portal'): /* =================== DASHBOARD =================== */ ?>
<?php $isAdmin = $me['role'] === 'admin'; ?>
<div class="dash-wrap">
  <aside class="side">
    <div class="profile">
      <div class="avatar"><?= e(strtoupper($me['name'][0])) ?></div>
      <b><?= e($me['name']) ?></b><small><?= e($me['roll']) ?> • <?= e($me['dept']) ?></small>
    </div>
    <button class="t on" data-tab="t-over">🏠 Overview</button>
    <?php if ($isAdmin): ?>
      <button class="t" data-tab="t-apps">📝 Applications</button>
      <button class="t" data-tab="t-msgs">✉️ Messages</button>
    <?php else: ?>
      <button class="t" data-tab="t-att">📅 Attendance</button>
      <button class="t" data-tab="t-tt">🕘 Timetable</button>
      <button class="t" data-tab="t-res">🏆 Results</button>
      <button class="t" data-tab="t-fee">💳 Fees</button>
    <?php endif; ?>
    <button class="t" data-tab="t-not">🔔 Notices</button>
  </aside>

  <main class="main">
    <div class="tab on" id="t-over">
      <h2>Welcome back, <?= e(explode(' ', $me['name'])[0]) ?> 👋</h2>
      <p class="sub"><?= e($me['dept']) ?> • <?= e($me['year']) ?> • <?= date('l, d F Y') ?></p>
      <?php if ($isAdmin): $apps = load_records('applications.json'); $msgs = load_records('messages.json'); ?>
        <div class="kpis">
          <div class="kpi"><span>Applications</span><b><?= count($apps) ?></b></div>
          <div class="kpi"><span>Messages</span><b><?= count($msgs) ?></b></div>
          <div class="kpi"><span>Active Notices</span><b><?= count($NOTICES) ?></b></div>
          <div class="kpi"><span>Courses</span><b><?= count($COURSES) ?></b></div>
        </div>
      <?php else: ?>
        <div class="kpis">
          <div class="kpi"><span>Attendance</span><b>87%</b></div>
          <div class="kpi"><span>Current CGPA</span><b>8.42</b></div>
          <div class="kpi"><span>Fees Due</span><b>₹ 12,500</b></div>
          <div class="kpi"><span>Library Books</span><b>3</b></div>
        </div>
      <?php endif; ?>
      <div class="panel"><h3>Latest Notices</h3>
        <?php foreach (array_slice($NOTICES, 0, 3) as $n): ?>
          <div class="notice"><div><span class="tag"><?= e($n['tag']) ?></span><div><?= e($n['text']) ?></div><small style="color:var(--muted)"><?= e($n['date']) ?></small></div></div>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if ($isAdmin): ?>
      <div class="tab" id="t-apps"><h2>Admission Applications</h2><p class="sub">Submitted through the website.</p>
        <table><tr><th>ID</th><th>Name</th><th>Course</th><th>Phone</th><th>Email</th><th>Marks</th><th>Date</th></tr>
        <?php $apps = array_reverse(load_records('applications.json')); if (!$apps) echo '<tr><td colspan="7">No applications yet.</td></tr>';
        foreach ($apps as $a): ?>
          <tr><td><?= e($a['id']) ?></td><td><?= e($a['name']) ?></td><td><?= e($a['course']) ?></td><td><?= e($a['phone']) ?></td><td><?= e($a['email']) ?></td><td><?= e($a['marks']) ?></td><td><?= e($a['time']) ?></td></tr>
        <?php endforeach; ?></table></div>
      <div class="tab" id="t-msgs"><h2>Contact Messages</h2><p class="sub">Enquiries from visitors.</p>
        <table><tr><th>Date</th><th>Name</th><th>Email</th><th>Message</th></tr>
        <?php $msgs = array_reverse(load_records('messages.json')); if (!$msgs) echo '<tr><td colspan="4">No messages yet.</td></tr>';
        foreach ($msgs as $m): ?>
          <tr><td><?= e($m['time']) ?></td><td><?= e($m['name']) ?></td><td><?= e($m['email']) ?></td><td><?= e($m['message']) ?></td></tr>
        <?php endforeach; ?></table></div>
    <?php else: ?>
      <div class="tab" id="t-att"><h2>Attendance</h2><p class="sub">Minimum 75% required to appear for exams.</p>
        <table><tr><th>Subject</th><th>Classes</th><th>Attended</th><th>Progress</th><th>%</th></tr>
        <?php foreach ([['Data Structures',48,44],['Operating Systems',45,38],['Database Systems',42,31],['Discrete Mathematics',40,36],['Web Technologies',36,34]] as $r): $p = round($r[2] / $r[1] * 100); ?>
          <tr><td><?= e($r[0]) ?></td><td><?= $r[1] ?></td><td><?= $r[2] ?></td><td><div class="bar"><i style="width:<?= $p ?>%"></i></div></td><td class="<?= $p >= 75 ? 'ok-b' : 'warn-b' ?>"><?= $p ?>%</td></tr>
        <?php endforeach; ?></table></div>
      <div class="tab" id="t-tt"><h2>Weekly Timetable</h2><p class="sub">Semester III • Section A</p>
        <table class="tt"><tr><th>Day</th><th>09:00</th><th>10:00</th><th>11:15</th><th>12:15</th><th>02:00</th></tr>
        <tr><td>Mon</td><td>Data Structures</td><td>DBMS</td><td>Maths</td><td>OS</td><td>DS Lab</td></tr>
        <tr><td>Tue</td><td>OS</td><td>Web Tech</td><td>DBMS</td><td>Maths</td><td>Seminar</td></tr>
        <tr><td>Wed</td><td>Maths</td><td>Data Structures</td><td>Web Tech</td><td>DBMS</td><td>DBMS Lab</td></tr>
        <tr><td>Thu</td><td>DBMS</td><td>OS</td><td>Data Structures</td><td>Web Tech</td><td>Mentoring</td></tr>
        <tr><td>Fri</td><td>Web Tech</td><td>Maths</td><td>OS</td><td>Data Structures</td><td>Web Lab</td></tr></table></div>
      <div class="tab" id="t-res"><h2>Examination Results</h2><p class="sub">Semester II – April 2026</p>
        <table><tr><th>Code</th><th>Subject</th><th>Internal</th><th>External</th><th>Grade</th></tr>
        <?php foreach ([['CS201','Programming in C',38,56,'A'],['CS202','Digital Logic',35,52,'A'],['MA201','Engineering Maths II',33,48,'B+'],['PH201','Applied Physics',36,55,'A'],['EN201','Communication Skills',39,58,'O']] as $r): ?>
          <tr><td><?= $r[0] ?></td><td><?= e($r[1]) ?></td><td><?= $r[2] ?>/40</td><td><?= $r[3] ?>/60</td><td class="ok-b"><?= $r[4] ?></td></tr>
        <?php endforeach; ?></table></div>
      <div class="tab" id="t-fee"><h2>Fee Details</h2><p class="sub">Academic Year 2026–27</p>
        <table><tr><th>Item</th><th>Amount</th><th>Status</th></tr>
        <tr><td>Tuition Fee (Sem III)</td><td>₹ 45,000</td><td class="ok-b">Paid</td></tr>
        <tr><td>Hostel &amp; Mess</td><td>₹ 28,000</td><td class="ok-b">Paid</td></tr>
        <tr><td>Examination Fee</td><td>₹ 4,500</td><td class="warn-b">Pending</td></tr>
        <tr><td>Library &amp; Lab</td><td>₹ 8,000</td><td class="warn-b">Pending</td></tr></table></div>
    <?php endif; ?>

    <div class="tab" id="t-not"><h2>Notice Board</h2><p class="sub">Official announcements from the college.</p>
      <div class="panel"><?php foreach ($NOTICES as $n): ?>
        <div class="notice"><div class="nd"><b><?= e(substr($n['date'], 0, 2)) ?></b><?= e(substr($n['date'], 3, 3)) ?></div>
        <div><span class="tag"><?= e($n['tag']) ?></span><div><?= e($n['text']) ?></div></div></div>
      <?php endforeach; ?></div></div>
  </main>
</div>

<?php else: /* =================== PUBLIC HOME =================== */ ?>

<section class="hero" id="home">
  <div class="container">
    <div>
      <span class="pill">🔥 Admissions Open for 2027–28</span>
      <h1>Where Passion Becomes <span>Purpose</span></h1>
      <p class="lead"><?= e(TAGLINE) ?> Agni College blends rigorous academics, industry exposure and a vibrant campus to shape confident, capable leaders.</p>
      <div class="cta">
        <a href="#admissions" class="btn btn-primary">Apply Now →</a>
        <a href="#courses" class="btn btn-ghost">Explore Courses</a>
      </div>
    </div>
    <div class="hero-art">
      <span class="spark" style="width:14px;height:14px;top:8%;left:12%"></span>
      <span class="spark" style="width:9px;height:9px;top:30%;right:6%;animation-delay:1.5s"></span>
      <span class="spark" style="width:11px;height:11px;bottom:12%;left:4%;animation-delay:3s"></span>
      <!-- Built-in campus illustration -->
      <svg viewBox="0 0 520 440" role="img" aria-label="Campus illustration">
        <defs>
          <linearGradient id="sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1b4a86"/><stop offset="1" stop-color="#f58a3c"/></linearGradient>
          <linearGradient id="fl" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffd37a"/><stop offset="1" stop-color="#e8481c"/></linearGradient>
        </defs>
        <rect x="10" y="10" width="500" height="420" rx="26" fill="url(#sky)"/>
        <circle cx="400" cy="120" r="46" fill="#ffe3a3" opacity=".9"/>
        <g fill="#fff" opacity=".22"><circle cx="90" cy="90" r="2"/><circle cx="160" cy="55" r="1.6"/><circle cx="260" cy="80" r="2"/><circle cx="330" cy="44" r="1.5"/></g>
        <rect x="60" y="250" width="400" height="140" fill="#f4ead8"/>
        <rect x="40" y="236" width="440" height="22" rx="4" fill="#d9c9a8"/>
        <polygon points="260,130 130,236 390,236" fill="#c9b48a"/>
        <polygon points="260,150 160,236 360,236" fill="#e9dcc0"/>
        <g fill="#8a6f3f"><rect x="90" y="258" width="22" height="132" rx="3"/><rect x="150" y="258" width="22" height="132" rx="3"/><rect x="348" y="258" width="22" height="132" rx="3"/><rect x="408" y="258" width="22" height="132" rx="3"/></g>
        <rect x="222" y="296" width="76" height="94" rx="38" fill="#0b1f3a"/>
        <g fill="#0b1f3a"><rect x="190" y="276" width="20" height="40" rx="10"/><rect x="310" y="276" width="20" height="40" rx="10"/></g>
        <path d="M260 160c1.5 6 8 9 8 17a8 8 0 0 1-16 0c0-4 2-6 4-8 1 3 2 4 3 4-1-4-1-9 1-13z" fill="url(#fl)"/>
        <rect x="256" y="104" width="8" height="30" fill="#8a6f3f"/><path d="M264 106h34l-8 10 8 10h-34z" fill="#e8481c"/>
        <rect x="20" y="390" width="480" height="30" rx="6" fill="#2d6a3a"/>
        <g><circle cx="60" cy="372" r="22" fill="#3d8a4c"/><rect x="57" y="380" width="6" height="22" fill="#5a3b20"/>
        <circle cx="470" cy="368" r="26" fill="#3d8a4c"/><rect x="467" y="378" width="6" height="26" fill="#5a3b20"/></g>
      </svg>
    </div>
  </div>
</section>

<div class="ticker"><div class="container"><strong>LATEST</strong>
  <div style="overflow:hidden;flex:1"><span class="track"><?php foreach ($NOTICES as $n) echo '✦ ' . e($n['text']) . '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;'; ?></span></div>
</div></div>

<section class="stats"><div class="container"><div class="grid">
  <div class="stat"><b data-count="12000">0</b><span>Students Enrolled</span></div>
  <div class="stat"><b data-count="450">0</b><span>Expert Faculty</span></div>
  <div class="stat"><b data-count="96">0</b><span>% Placement Record</span></div>
  <div class="stat"><b data-count="28">0</b><span>Years of Excellence</span></div>
</div></div></section>

<section class="about" id="about"><div class="container grid">
  <div class="about-img rv">
    <?php if ($campusImg): ?><img src="<?= e($campusImg) ?>" alt="Agni College campus">
    <?php else: ?>
    <svg viewBox="0 0 480 360" preserveAspectRatio="xMidYMid slice" aria-label="Library illustration">
      <rect width="480" height="360" fill="#14325c"/>
      <g fill="#1d4a82"><rect x="0" y="250" width="480" height="110"/></g>
      <g><?php for ($i = 0; $i < 7; $i++): $h = 80 + ($i * 17) % 60; ?><rect x="<?= 40 + $i * 60 ?>" y="<?= 250 - $h ?>" width="46" height="<?= $h ?>" rx="4" fill="<?= ['#f26a1b','#f5b84a','#e8481c'][$i % 3] ?>" opacity=".9"/><?php endfor; ?></g>
      <path d="M240 60c3 12 17 19 17 36a17 17 0 0 1-34 0c0-9 5-14 9-19 2 6 5 8 7 8-2-9-1-17 1-25z" fill="#ffb347"/>
      <text x="240" y="320" text-anchor="middle" fill="#fff" font-family="Playfair Display,serif" font-size="22">Knowledge is the Flame</text>
    </svg>
    <?php endif; ?>
    <div class="badge"><b>28+</b>Years of Excellence</div>
  </div>
  <div class="rv">
    <span class="eyebrow">About Agni College</span>
    <h2>A legacy of learning, a future of leadership</h2>
    <p>Founded in 1998, Agni College has grown into one of the region’s most respected institutions. "Agni" – the sacred flame – is our symbol of knowledge, courage and transformation. We ignite curiosity and nurture it into expertise.</p>
    <p>Our NAAC-accredited campus offers modern laboratories, a digital library, innovation labs and strong industry partnerships.</p>
    <ul class="checks"><li>NAAC “A” Accredited</li><li>Industry-linked curriculum</li><li>Smart classrooms</li><li>Scholarships available</li><li>Hostel &amp; transport</li><li>Global exchange programs</li></ul>
    <a href="#admissions" class="btn btn-primary">Join Our Community</a>
  </div>
</div></section>

<section class="courses" id="courses"><div class="container">
  <div class="sec-head rv"><span class="eyebrow">Programmes</span><h2>Choose Your Path of Excellence</h2><p>Undergraduate and postgraduate programmes designed with industry for tomorrow’s careers.</p></div>
  <div class="filters rv">
    <button class="chip on" data-f="all">All</button><button class="chip" data-f="eng">Engineering</button>
    <button class="chip" data-f="mgmt">Management</button><button class="chip" data-f="sci">Science</button>
  </div>
  <div class="cards">
    <?php foreach ($COURSES as $c): ?>
      <article class="card rv" data-cat="<?= e($c['cat']) ?>">
        <div class="ic"><?= $c['icon'] ?></div><h3><?= e($c['name']) ?></h3><p><?= e($c['desc']) ?></p>
        <div class="meta"><span>⏱ <?= e($c['dur']) ?></span><span>👥 <?= (int)$c['seats'] ?> seats</span></div>
      </article>
    <?php endforeach; ?>
  </div>
</div></section>

<section id="notices"><div class="container">
  <div class="sec-head rv"><span class="eyebrow">Stay Informed</span><h2>Notice Board &amp; Why Agni</h2></div>
  <div class="nl">
    <div class="panel rv"><h3>📢 Latest Announcements</h3>
      <?php foreach ($NOTICES as $n): ?>
        <div class="notice"><div class="nd"><b><?= e(substr($n['date'], 0, 2)) ?></b><?= e(substr($n['date'], 3, 3)) ?></div>
        <div><span class="tag"><?= e($n['tag']) ?></span><div><?= e($n['text']) ?></div></div></div>
      <?php endforeach; ?>
    </div>
    <div class="panel rv"><h3>🔥 Why Choose Agni?</h3>
      <ul class="why">
        <li><i>🎓</i><div><b>Distinguished Faculty</b><span>PhD-qualified mentors with industry experience.</span></div></li>
        <li><i>🏢</i><div><b>Top Placements</b><span>200+ recruiters visit every year.</span></div></li>
        <li><i>🧪</i><div><b>Research &amp; Innovation</b><span>Incubation centre and funded projects.</span></div></li>
        <li><i>🏅</i><div><b>Sports &amp; Culture</b><span>40+ clubs, national-level teams.</span></div></li>
      </ul>
    </div>
  </div>
</div></section>

<section id="gallery" style="background:#fff"><div class="container">
  <div class="sec-head rv"><span class="eyebrow">Campus Life</span><h2>Life at Agni</h2><p>A glimpse of the facilities and experiences that define our community. Replace these tiles with real photos any time.</p></div>
  <div class="gal rv">
    <div style="background:linear-gradient(135deg,#14325c,#2f6bb5)"><span>🏛️<small>Main Campus</small></span></div>
    <div style="background:linear-gradient(135deg,#f26a1b,#e8481c)"><span>🔬<small>Labs</small></span></div>
    <div style="background:linear-gradient(135deg,#2d6a3a,#5aa86a)"><span>⚽<small>Sports</small></span></div>
    <div style="background:linear-gradient(135deg,#6a3fa0,#9b6fd6)"><span>🎭<small>Cultural</small></span></div>
    <div style="background:linear-gradient(135deg,#c9892a,#f5b84a)"><span>📚<small>Library</small></span></div>
    <div style="background:linear-gradient(135deg,#0b1f3a,#14325c)"><span>🎓<small>Convocation</small></span></div>
  </div>
</div></section>

<section class="adm" id="admissions"><div class="container grid">
  <div class="rv">
    <span class="eyebrow" style="color:var(--gold)">Admissions 2027–28</span>
    <h2>Begin your journey with a simple online application</h2>
    <p>Fill in the form and our admissions counsellors will reach out within 48 hours.</p>
    <ol class="steps"><li>Submit the online application form</li><li>Document verification &amp; counselling</li><li>Pay fees and confirm your seat</li><li>Orientation and classes begin</li></ol>
  </div>
  <form class="f rv" method="post" id="applyForm" novalidate>
    <h3>Online Application</h3>
    <input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="action" value="apply">
    <div class="fg"><label>Full Name</label><input name="name" required placeholder="Your full name"><div class="err">Please enter your name.</div></div>
    <div class="row2">
      <div class="fg"><label>Email</label><input type="email" name="email" required placeholder="you@email.com"><div class="err">Enter a valid email.</div></div>
      <div class="fg"><label>Phone</label><input name="phone" required placeholder="+91 98765 43210"><div class="err">Enter a valid phone.</div></div>
    </div>
    <div class="row2">
      <div class="fg"><label>Course</label><select name="course" required><option value="">Select course</option><?php foreach ($COURSES as $c) echo '<option>' . e($c['name']) . '</option>'; ?></select><div class="err">Select a course.</div></div>
      <div class="fg"><label>Last Exam %</label><input name="marks" placeholder="e.g. 85"></div>
    </div>
    <button class="btn btn-primary" style="width:100%;justify-content:center">Submit Application</button>
  </form>
</div></section>

<section class="contact" id="contact"><div class="container">
  <div class="sec-head rv"><span class="eyebrow">Get in Touch</span><h2>We’d love to hear from you</h2></div>
  <div class="grid">
    <div class="info rv">
      <div><i>📍</i><p><b>Campus Address</b><span>Agni College, Knowledge Park Road, Chennai – 600 001, Tamil Nadu</span></p></div>
      <div><i>📞</i><p><b>Phone</b><span>+91 44 2345 6789</span></p></div>
      <div><i>✉️</i><p><b>Email</b><span>info@agnicollege.edu.in</span></p></div>
      <div><i>🕘</i><p><b>Office Hours</b><span>Mon – Sat, 9:00 AM – 5:00 PM</span></p></div>
    </div>
    <form class="f rv" method="post" id="contactForm" novalidate style="box-shadow:var(--shadow)">
      <h3>Send a Message</h3>
      <input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="action" value="contact">
      <div class="row2">
        <div class="fg"><label>Name</label><input name="name" required><div class="err">Required.</div></div>
        <div class="fg"><label>Email</label><input type="email" name="email" required><div class="err">Enter a valid email.</div></div>
      </div>
      <div class="fg"><label>Message</label><textarea name="message" rows="4" required></textarea><div class="err">Please write at least 5 characters.</div></div>
      <button class="btn btn-primary">Send Message</button>
    </form>
  </div>
</div></section>

<?php endif; ?>

<footer>
  <div class="container grid">
    <div><div class="brand" style="margin-bottom:14px"><?= logo(44) ?><span><b style="color:#fff">AGNI COLLEGE</b></span></div>
      <p><?= e(TAGLINE) ?> A centre of academic excellence, innovation and character building.</p></div>
    <div><h4>Quick Links</h4><ul><li><a href="agni.php#about">About Us</a></li><li><a href="agni.php#courses">Courses</a></li><li><a href="agni.php#admissions">Admissions</a></li><li><a href="agni.php#contact">Contact</a></li></ul></div>
    <div><h4>Students</h4><ul><li><a href="agni.php?page=portal">Student Portal</a></li><li><a href="agni.php#notices">Notices</a></li><li><a href="#">Library</a></li><li><a href="#">Placements</a></li></ul></div>
    <div><h4>Connect</h4><ul><li><a href="#">Facebook</a></li><li><a href="#">Instagram</a></li><li><a href="#">LinkedIn</a></li><li><a href="#">YouTube</a></li></ul></div>
  </div>
  <div class="copy">© <?= date('Y') ?> <?= e(COLLEGE) ?>. All rights reserved.</div>
</footer>

<!-- Login modal -->
<?php if (!$me): ?>
<div class="modal" id="loginModal" role="dialog" aria-modal="true">
  <form class="mbox" method="post">
    <button type="button" class="x" id="closeLogin" aria-label="Close">×</button>
    <div class="top"><?= logo(60) ?><h3>Portal Login</h3><small style="color:var(--muted)">Students &amp; Staff</small></div>
    <input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="action" value="login">
    <div class="fg"><label>User ID</label><input name="uid" required autocomplete="username" placeholder="e.g. student"></div>
    <div class="fg"><label>Password</label><input type="password" name="pwd" required autocomplete="current-password" placeholder="••••••••"></div>
    <button class="btn btn-primary" style="width:100%;justify-content:center">Login</button>
    <div class="hint"><b>Demo:</b> student / student123 &nbsp;•&nbsp; admin / admin123</div>
  </form>
</div>
<?php endif; ?>

<script>
(function(){
  const $=(s,r=document)=>r.querySelector(s), $$=(s,r=document)=>[...r.querySelectorAll(s)];

  // Sticky header shadow + mobile menu
  const nav=$('#nav'); addEventListener('scroll',()=>nav.classList.toggle('scrolled',scrollY>10));
  const menu=$('#menu'); $('#burger').onclick=()=>menu.classList.toggle('open');
  $$('#menu a').forEach(a=>a.addEventListener('click',()=>menu.classList.remove('open')));

  // Flash auto-hide
  const fl=$('#flash'); if(fl) setTimeout(()=>fl.style.display='none',5000);

  // Login modal
  const lm=$('#loginModal');
  if(lm){
    const open=()=>{lm.classList.add('open');const i=$('input[name=uid]',lm); i&&i.focus();};
    const close=()=>lm.classList.remove('open');
    const ob=$('#openLogin'); ob&&ob.addEventListener('click',open);
    $('#closeLogin').onclick=close;
    lm.addEventListener('click',e=>{if(e.target===lm)close()});
    addEventListener('keydown',e=>{if(e.key==='Escape')close()});
    if(location.search.includes('login=1')) open();
  }

  // Scroll reveal
  const io=new IntersectionObserver(es=>es.forEach(en=>{if(en.isIntersecting){en.target.classList.add('in');io.unobserve(en.target)}}),{threshold:.12});
  $$('.rv').forEach(el=>io.observe(el));

  // Counters
  const co=new IntersectionObserver(es=>es.forEach(en=>{
    if(!en.isIntersecting)return; const el=en.target, to=+el.dataset.count, t0=performance.now(), d=1600;
    const step=t=>{const p=Math.min((t-t0)/d,1); el.textContent=Math.floor(to*(1-Math.pow(1-p,3))).toLocaleString('en-IN')+(p===1&&to>=1000?'+':''); if(p<1)requestAnimationFrame(step)};
    requestAnimationFrame(step); co.unobserve(el);
  }),{threshold:.6});
  $$('[data-count]').forEach(el=>co.observe(el));

  // Course filter
  $$('.chip').forEach(ch=>ch.onclick=()=>{
    $$('.chip').forEach(c=>c.classList.remove('on')); ch.classList.add('on');
    const f=ch.dataset.f; $$('.card[data-cat]').forEach(c=>c.style.display=(f==='all'||c.dataset.cat===f)?'':'none');
  });

  // Active menu link on scroll
  const links=$$('.menu a[href^="#"]');
  if(links.length){
    const so=new IntersectionObserver(es=>es.forEach(en=>{
      if(en.isIntersecting) links.forEach(l=>l.classList.toggle('active',l.getAttribute('href')==='#'+en.target.id));
    }),{rootMargin:'-45% 0px -50% 0px'});
    links.forEach(l=>{const s=$(l.getAttribute('href')); s&&so.observe(s)});
  }

  // Client-side form validation
  function validate(form){
    let ok=true;
    $$('.fg',form).forEach(g=>{
      const f=$('input,select,textarea',g); if(!f||!f.hasAttribute('required'))return;
      let bad=!f.value.trim();
      if(f.type==='email') bad=!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(f.value);
      if(f.name==='phone') bad=!/^[0-9+\-\s]{8,15}$/.test(f.value);
      if(f.name==='message') bad=f.value.trim().length<5;
      g.classList.toggle('bad',bad); if(bad)ok=false;
    });
    return ok;
  }
  ['applyForm','contactForm'].forEach(id=>{const f=document.getElementById(id); f&&f.addEventListener('submit',e=>{if(!validate(f))e.preventDefault()})});

  // Dashboard tabs
  $$('.side .t').forEach(b=>b.onclick=()=>{
    $$('.side .t').forEach(x=>x.classList.remove('on')); b.classList.add('on');
    $$('.tab').forEach(t=>t.classList.toggle('on',t.id===b.dataset.tab));
  });
})();
</script>
</body>
</html>
