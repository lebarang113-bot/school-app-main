<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) redirect(role_home());

$db             = get_db();
$stat_students  = (int) $db->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$stat_assign    = (int) $db->query("SELECT COUNT(*) FROM assignments")->fetchColumn();
$stat_graded    = (int) $db->query("SELECT COUNT(*) FROM assignments WHERE status='graded'")->fetchColumn();
$stat_teachers  = (int) $db->query("SELECT COUNT(*) FROM users WHERE role='teacher'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= APP_NAME ?> – Nộp bài tập trực tuyến</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Nunito:wght@600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
  <style>
    /* ── LANDING OVERRIDES ── */
    body { background: #fff; }

    /* NAV */
    .land-nav {
      position: sticky; top: 0; z-index: 50;
      background: rgba(255,255,255,0.95);
      border-bottom: 1px solid rgba(0,0,0,0.07);
      backdrop-filter: blur(12px);
    }
    .land-nav-inner {
      max-width: 1100px; margin: 0 auto;
      padding: 0 2rem; height: 68px;
      display: flex; align-items: center; justify-content: space-between;
    }
    .land-nav-links { display: flex; gap: 2rem; }
    .land-nav-links a {
      font-size: 14px; font-weight: 600; color: #44403c;
      text-decoration: none; transition: color .15s;
    }
    .land-nav-links a:hover { color: #4f46e5; }
    .land-nav-right { display: flex; align-items: center; gap: 10px; }
    .btn-login-outline {
      padding: 8px 18px; border-radius: 10px;
      border: 1.5px solid #4f46e5; color: #4f46e5;
      font-family: 'Nunito',sans-serif; font-weight: 700; font-size: 14px;
      text-decoration: none; transition: all .15s;
    }
    .btn-login-outline:hover { background: #ede9fe; }
    .btn-signup {
      padding: 8px 18px; border-radius: 10px;
      background: linear-gradient(135deg,#4f46e5,#7c3aed);
      color: white; font-family: 'Nunito',sans-serif;
      font-weight: 700; font-size: 14px; text-decoration: none;
      transition: opacity .15s;
    }
    .btn-signup:hover { opacity: .88; color: white; }

    /* HERO */
    .hero-wrap {
      background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 50%, #a855f7 100%);
      padding: 5rem 2rem 6rem;
      text-align: center;
      position: relative;
      overflow: hidden;
    }
    .hero-wrap::before {
      content: '';
      position: absolute; inset: 0;
      background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Ccircle cx='30' cy='30' r='4'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    }
    .hero-badge {
      display: inline-flex; align-items: center; gap: 6px;
      background: rgba(255,255,255,.15); border: 1px solid rgba(255,255,255,.25);
      border-radius: 999px; padding: 6px 16px;
      font-size: 13px; font-weight: 600; color: white;
      margin-bottom: 1.5rem; backdrop-filter: blur(4px);
    }
    .hero-wrap h1 {
      font-family: 'Nunito',sans-serif; font-weight: 900;
      font-size: clamp(2rem, 5vw, 3.5rem);
      color: white; line-height: 1.15; margin-bottom: 1.25rem;
      position: relative;
    }
    .hero-wrap h1 span {
      background: linear-gradient(90deg,#fbbf24,#f59e0b);
      -webkit-background-clip: text; -webkit-text-fill-color: transparent;
    }
    .hero-wrap p {
      font-size: 1.1rem; color: rgba(255,255,255,.85);
      max-width: 560px; margin: 0 auto 2.5rem; line-height: 1.7;
      position: relative;
    }
    .hero-actions {
      display: flex; gap: 12px; justify-content: center;
      flex-wrap: wrap; position: relative;
    }
    .btn-hero-white {
      padding: 14px 32px; border-radius: 14px;
      background: white; color: #4f46e5;
      font-family: 'Nunito',sans-serif; font-weight: 800;
      font-size: 16px; text-decoration: none;
      box-shadow: 0 8px 24px rgba(0,0,0,.15);
      transition: transform .15s, box-shadow .15s;
    }
    .btn-hero-white:hover { transform: translateY(-2px); box-shadow: 0 12px 32px rgba(0,0,0,.2); color: #4f46e5; }
    .btn-hero-ghost {
      padding: 13px 28px; border-radius: 14px;
      border: 2px solid rgba(255,255,255,.5);
      color: white; font-family: 'Nunito',sans-serif;
      font-weight: 700; font-size: 16px; text-decoration: none;
      transition: all .15s;
    }
    .btn-hero-ghost:hover { background: rgba(255,255,255,.12); color: white; }

    /* HERO WAVE */
    .hero-wave { display: block; margin-top: -2px; }

    /* STATS BAR */
    .stats-bar {
      background: white;
      border-bottom: 1px solid #f0ede8;
    }
    .stats-bar-inner {
      max-width: 1100px; margin: 0 auto;
      padding: 2.5rem 2rem;
      display: grid;
      grid-template-columns: repeat(4,1fr);
      gap: 1rem; text-align: center;
    }
    @media(max-width:640px){ .stats-bar-inner { grid-template-columns: repeat(2,1fr); } }
    .stat-item-num {
      font-family: 'Nunito',sans-serif; font-weight: 900;
      font-size: 2.25rem; color: #4f46e5; line-height: 1;
    }
    .stat-item-label {
      font-size: 13px; color: #78716c; margin-top: 4px; font-weight: 500;
    }

    /* FEATURES */
    .section { padding: 5rem 2rem; }
    .section-inner { max-width: 1100px; margin: 0 auto; }
    .section-label {
      display: inline-block; font-size: 12px; font-weight: 700;
      color: #4f46e5; text-transform: uppercase; letter-spacing: 1px;
      background: #ede9fe; padding: 4px 12px; border-radius: 999px;
      margin-bottom: 1rem;
    }
    .section-heading {
      font-family: 'Nunito',sans-serif; font-weight: 900;
      font-size: clamp(1.5rem,3vw,2.25rem); color: #1c1917;
      line-height: 1.25; margin-bottom: 1rem;
    }
    .section-sub {
      font-size: 1rem; color: #78716c; max-width: 520px; line-height: 1.7;
      margin-bottom: 3rem;
    }

    .features-grid {
      display: grid;
      grid-template-columns: repeat(3,1fr);
      gap: 1.5rem;
    }
    @media(max-width:768px){ .features-grid { grid-template-columns: 1fr; } }

    .feature-card {
      background: #fafaf9; border: 1px solid #f0ede8;
      border-radius: 1.25rem; padding: 1.75rem;
      transition: box-shadow .2s, transform .2s;
    }
    .feature-card:hover {
      box-shadow: 0 8px 32px rgba(79,70,229,.1);
      transform: translateY(-4px);
    }
    .feature-icon {
      width: 52px; height: 52px; border-radius: 14px;
      display: flex; align-items: center; justify-content: center;
      font-size: 24px; margin-bottom: 1rem;
    }
    .feature-card h3 {
      font-family: 'Nunito',sans-serif; font-weight: 800;
      font-size: 1.05rem; color: #1c1917; margin-bottom: 8px;
    }
    .feature-card p { font-size: 14px; color: #78716c; line-height: 1.65; }

    /* HOW IT WORKS */
    .how-bg { background: #faf9f7; }
    .steps-grid {
      display: grid; grid-template-columns: repeat(3,1fr);
      gap: 2rem; position: relative;
    }
    @media(max-width:768px){ .steps-grid { grid-template-columns: 1fr; } }
    .steps-grid::before {
      content: '';
      position: absolute; top: 28px; left: calc(16.66% + 1rem);
      right: calc(16.66% + 1rem); height: 2px;
      background: linear-gradient(90deg,#4f46e5,#7c3aed);
      border-radius: 999px;
    }
    @media(max-width:768px){ .steps-grid::before { display: none; } }

    .step-item { text-align: center; position: relative; }
    .step-circle {
      width: 56px; height: 56px; border-radius: 50%;
      background: linear-gradient(135deg,#4f46e5,#7c3aed);
      color: white; font-family: 'Nunito',sans-serif; font-weight: 900;
      font-size: 1.25rem; display: flex; align-items: center;
      justify-content: center; margin: 0 auto 1.25rem;
      box-shadow: 0 4px 16px rgba(79,70,229,.35);
      position: relative; z-index: 1;
    }
    .step-item h3 {
      font-family: 'Nunito',sans-serif; font-weight: 800;
      font-size: 1rem; color: #1c1917; margin-bottom: 8px;
    }
    .step-item p { font-size: 14px; color: #78716c; line-height: 1.65; }

    /* ROLES SECTION */
    /* CTA */
    .cta-section {
      background: linear-gradient(135deg,#1e1b4b,#312e81,#4f46e5);
      padding: 5rem 2rem; text-align: center;
    }
    .cta-section h2 {
      font-family: 'Nunito',sans-serif; font-weight: 900;
      font-size: clamp(1.5rem,3vw,2.25rem); color: white;
      margin-bottom: 1rem;
    }
    .cta-section p { color: rgba(255,255,255,.75); font-size: 1rem; margin-bottom: 2rem; }

    /* FOOTER */
    footer {
      background: #1c1917; color: #a8a29e;
      padding: 3rem 2rem 2rem;
    }
    .footer-inner {
      max-width: 1100px; margin: 0 auto;
      display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 3rem;
    }
    @media(max-width:640px){ .footer-inner { grid-template-columns: 1fr; gap: 2rem; } }
    .footer-brand .logo-text { color: white; font-size: 1.2rem; }
    .footer-brand p { font-size: 14px; line-height: 1.7; margin-top: 8px; color: #78716c; }
    .footer-col h4 {
      font-family: 'Nunito',sans-serif; font-weight: 700;
      font-size: 14px; color: white; margin-bottom: 12px;
    }
    .footer-col a {
      display: block; font-size: 14px; color: #78716c;
      text-decoration: none; margin-bottom: 8px; transition: color .15s;
    }
    .footer-col a:hover { color: #a8a29e; }
    .footer-bottom {
      max-width: 1100px; margin: 2rem auto 0;
      padding-top: 1.5rem; border-top: 1px solid #292524;
      text-align: center; font-size: 13px; color: #57534e;
    }

    @media(max-width:768px){
      .land-nav-links { display: none; }
      .hero-wrap { padding: 3.5rem 1.5rem 4rem; }
    }
  </style>
</head>
<body>

<!-- NAV -->
<nav class="land-nav">
  <div class="land-nav-inner">
    <a href="/" class="logo">
      <div class="logo-icon">🎓</div>
      <div class="logo-text"><?= APP_NAME ?></div>
    </a>
    <div class="land-nav-links">
      <a href="#features">Tính năng</a>
      <a href="#how">Cách dùng</a>
    </div>
    <div class="land-nav-right">
      <a href="/login.php" class="btn-login-outline">Đăng nhập</a>
      <a href="/register.php" class="btn-signup">Đăng ký miễn phí</a>
    </div>
  </div>
</nav>

<!-- HERO -->
<section class="hero-wrap">
  <div class="hero-badge">🚀 Nền tảng học tập hiện đại</div>
  <h1>Nộp bài tập<br><span>thông minh hơn</span>,<br>học tốt hơn</h1>
  <p>Nộp, theo dõi và nhận phản hồi bài tập từ giáo viên — tất cả trong một nền tảng đơn giản, nhanh chóng và bảo mật.</p>
  <div class="hero-actions">
    <a href="/register.php" class="btn-hero-white">✨ Bắt đầu miễn phí</a>
    <a href="/login.php" class="btn-hero-ghost">Đăng nhập →</a>
  </div>
</section>

<!-- WAVE -->
<svg class="hero-wave" viewBox="0 0 1440 60" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none" style="background:linear-gradient(135deg,#4f46e5,#a855f7);display:block">
  <path d="M0 60L60 50C120 40 240 20 360 15C480 10 600 20 720 28C840 36 960 42 1080 40C1200 38 1320 28 1380 23L1440 18V60H0Z" fill="white"/>
</svg>

<!-- STATS -->
<section class="stats-bar">
  <div class="stats-bar-inner">
    <div>
      <div class="stat-item-num"><?= number_format($stat_students) ?>+</div>
      <div class="stat-item-label">👨‍🎓 Học sinh</div>
    </div>
    <div>
      <div class="stat-item-num"><?= number_format($stat_assign) ?>+</div>
      <div class="stat-item-label">📚 Bài đã nộp</div>
    </div>
    <div>
      <div class="stat-item-num"><?= number_format($stat_teachers) ?>+</div>
      <div class="stat-item-label">🧑‍🏫 Giáo viên</div>
    </div>
    <div>
      <div class="stat-item-num"><?= number_format($stat_graded) ?>+</div>
      <div class="stat-item-label">✅ Bài đã chấm điểm</div>
    </div>
  </div>
</section>

<!-- FEATURES -->
<section class="section" id="features">
  <div class="section-inner">
    <div class="section-label">Tính năng</div>
    <h2 class="section-heading">Mọi thứ bạn cần<br>trong một nơi</h2>
    <p class="section-sub">Từ nộp bài đến nhận điểm số — mọi bước đều được tối ưu để tiết kiệm thời gian cho cả học sinh lẫn giáo viên.</p>

    <div class="features-grid">
      <div class="feature-card">
        <div class="feature-icon" style="background:#ede9fe">📤</div>
        <h3>Nộp bài dễ dàng</h3>
        <p>Kéo thả file hoặc duyệt từ máy tính. Hỗ trợ PDF, Word, Excel, PowerPoint, hình ảnh và nhiều hơn nữa — tối đa 50MB.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon" style="background:#dcfce7">⭐</div>
        <h3>Chấm điểm tức thì</h3>
        <p>Giáo viên chấm điểm và gửi nhận xét chi tiết trực tiếp trên hệ thống. Học sinh nhận thông báo ngay lập tức.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon" style="background:#dbeafe">📊</div>
        <h3>Theo dõi tiến độ</h3>
        <p>Xem tổng quan tất cả bài nộp, trạng thái và điểm số trên một trang duy nhất. Lọc theo môn học và trạng thái.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon" style="background:#fef9c3">💬</div>
        <h3>Hệ thống bình luận</h3>
        <p>Giáo viên và học sinh trao đổi trực tiếp trên từng bài nộp. Giao tiếp nhanh, rõ ràng và có lịch sử.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon" style="background:#fee2e2">📚</div>
        <h3>Bài tập được giao</h3>
        <p>Giáo viên đăng đề bài kèm file hướng dẫn và hạn nộp. Học sinh xem và tải về mọi lúc, mọi nơi.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon" style="background:#f0fdf4">🔒</div>
        <h3>Bảo mật & An toàn</h3>
        <p>Mỗi học sinh chỉ thấy bài của mình. Hệ thống phân quyền chặt chẽ với CSRF protection và rate limiting.</p>
      </div>
    </div>
  </div>
</section>

<!-- HOW IT WORKS -->
<section class="section how-bg" id="how">
  <div class="section-inner">
    <div style="text-align:center;margin-bottom:3rem">
      <div class="section-label" style="display:inline-block">Cách sử dụng</div>
      <h2 class="section-heading" style="margin-bottom:.5rem">Bắt đầu trong 3 bước</h2>
      <p class="section-sub" style="margin:0 auto">Không cần cài đặt, không cần hướng dẫn phức tạp.</p>
    </div>

    <div class="steps-grid">
      <div class="step-item">
        <div class="step-circle">1</div>
        <h3>Đăng ký tài khoản</h3>
        <p>Tạo tài khoản học sinh với mã số và lớp của bạn trong vòng 30 giây.</p>
      </div>
      <div class="step-item">
        <div class="step-circle">2</div>
        <h3>Nộp bài tập</h3>
        <p>Chọn môn học, điền tiêu đề và tải file bài tập lên. Chỉ vài cú nhấp chuột.</p>
      </div>
      <div class="step-item">
        <div class="step-circle">3</div>
        <h3>Nhận phản hồi</h3>
        <p>Giáo viên chấm điểm và gửi nhận xét. Theo dõi kết quả ngay trên dashboard.</p>
      </div>
    </div>
  </div>
</section>

<!-- CTA -->
<section class="cta-section">
  <h2>Sẵn sàng bắt đầu?</h2>
  <p>Đăng ký miễn phí ngay hôm nay. Không cần thẻ tín dụng.</p>
  <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
    <a href="/register.php" class="btn-hero-white" style="font-size:15px;padding:12px 28px">✨ Tạo tài khoản miễn phí</a>
    <a href="/login.php" class="btn-hero-ghost" style="font-size:15px;padding:12px 28px">Đăng nhập →</a>
  </div>
</section>

<!-- FOOTER -->
<footer>
  <div class="footer-inner">
    <div class="footer-brand">
      <a href="/" class="logo" style="margin-bottom:12px;display:inline-flex">
        <div class="logo-icon">🎓</div>
        <div class="logo-text"><?= APP_NAME ?></div>
      </a>
      <p>Nền tảng nộp và quản lý bài tập trực tuyến dành cho học sinh và giáo viên.</p>
    </div>
    <div class="footer-col">
      <h4>Liên kết</h4>
      <a href="#features">Tính năng</a>
      <a href="#how">Cách sử dụng</a>
      <a href="/register.php">Đăng ký</a>
    </div>
    <div class="footer-col">
      <h4>Tài khoản</h4>
      <a href="/login.php">Đăng nhập</a>
      <a href="/register.php">Đăng ký học sinh</a>
      <a href="/admin/login.php">Cổng Admin</a>
    </div>
  </div>
  <div class="footer-bottom">
    © <?= date('Y') ?> <?= APP_NAME ?>. Được xây dựng với ❤️ cho giáo dục.
  </div>
</footer>

<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
