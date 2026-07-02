<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$db    = get_db();
$error = '';
$tab   = in_array($_GET['tab'] ?? '', ['teachers']) ? 'teachers' : 'students';

/* ── Handle add student POST ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_student') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Phiên làm việc hết hạn.';
    } else {
        $full_name  = trim($_POST['full_name']  ?? '');
        $email      = trim($_POST['email']      ?? '');
        $username   = trim($_POST['username']   ?? '');
        $password   = $_POST['password']        ?? '';
        $student_id = trim($_POST['student_id'] ?? '');
        $class      = trim($_POST['class']      ?? '');

        if (!$full_name || !$email || !$username || !$password || !$student_id || !$class) {
            $error = 'Vui lòng điền đầy đủ thông tin.';
        } elseif (strlen($password) < 8) {
            $error = 'Mật khẩu phải có ít nhất 8 ký tự.';
        } else {
            $checks = [
                ['username',   $username,   'Tên đăng nhập đã tồn tại.'],
                ['email',      $email,      'Email đã được sử dụng.'],
                ['student_id', $student_id, 'Mã số học sinh đã tồn tại.'],
            ];
            foreach ($checks as [$col, $val, $msg]) {
                $st = $db->prepare("SELECT id FROM users WHERE `$col` = ? LIMIT 1");
                $st->execute([$val]);
                if ($st->fetch()) { $error = $msg; break; }
            }
            if (!$error) {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $db->prepare(
                    'INSERT INTO users (username, email, password, full_name, student_id, class, role) VALUES (?, ?, ?, ?, ?, ?, "student")'
                )->execute([$username, $email, $hash, $full_name, $student_id, $class]);
                set_flash('success', 'Đã thêm học sinh thành công!');
                redirect('/admin/users.php?tab=students');
            }
        }
    }
    $tab = 'students';
}

/* ── Handle delete student POST ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_student') {
    if (verify_csrf($_POST['csrf_token'] ?? '')) {
        $sid = (int)($_POST['student_id_del'] ?? 0);
        if ($sid) {
            $db->prepare("DELETE FROM reports WHERE student_id = ?")->execute([$sid]);
            $db->prepare("DELETE FROM users WHERE id = ? AND role = 'student'")->execute([$sid]);
            set_flash('success', 'Đã xoá học sinh.');
        }
    }
    redirect('/admin/users.php?tab=students');
}

/* ── Handle edit student POST ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_student') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Phiên làm việc hết hạn.';
    } else {
        $uid        = (int)($_POST['user_id']    ?? 0);
        $full_name  = trim($_POST['full_name']   ?? '');
        $email      = trim($_POST['email']       ?? '');
        $username   = trim($_POST['username']    ?? '');
        $student_id = trim($_POST['student_id']  ?? '');
        $class      = trim($_POST['class']       ?? '');
        $password   = $_POST['password']         ?? '';

        if (!$uid || !$full_name || !$email || !$username || !$student_id || !$class) {
            $error = 'Vui lòng điền đầy đủ thông tin.';
        } elseif ($password && strlen($password) < 8) {
            $error = 'Mật khẩu phải có ít nhất 8 ký tự.';
        } else {
            $checks = [
                ['username',   $username,   'Tên đăng nhập đã tồn tại.'],
                ['email',      $email,      'Email đã được sử dụng.'],
                ['student_id', $student_id, 'Mã số học sinh đã tồn tại.'],
            ];
            foreach ($checks as [$col, $val, $msg]) {
                $st = $db->prepare("SELECT id FROM users WHERE `$col` = ? AND id != ? LIMIT 1");
                $st->execute([$val, $uid]);
                if ($st->fetch()) { $error = $msg; break; }
            }
            if (!$error) {
                if ($password) {
                    $db->prepare('UPDATE users SET full_name=?,email=?,username=?,student_id=?,class=?,password=? WHERE id=? AND role="student"')
                       ->execute([$full_name,$email,$username,$student_id,$class,password_hash($password,PASSWORD_BCRYPT),$uid]);
                } else {
                    $db->prepare('UPDATE users SET full_name=?,email=?,username=?,student_id=?,class=? WHERE id=? AND role="student"')
                       ->execute([$full_name,$email,$username,$student_id,$class,$uid]);
                }
                set_flash('success', 'Đã cập nhật thông tin học sinh.');
                redirect('/admin/users.php?tab=students');
            }
        }
    }
    $tab = 'students';
}

/* ── Handle edit teacher POST ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_teacher') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Phiên làm việc hết hạn.';
    } else {
        $uid       = (int)($_POST['user_id']  ?? 0);
        $full_name = trim($_POST['full_name'] ?? '');
        $email     = trim($_POST['email']     ?? '');
        $username  = trim($_POST['username']  ?? '');
        $password  = $_POST['password']       ?? '';

        if (!$uid || !$full_name || !$email || !$username) {
            $error = 'Vui lòng điền đầy đủ thông tin.';
        } elseif ($password && strlen($password) < 8) {
            $error = 'Mật khẩu phải có ít nhất 8 ký tự.';
        } else {
            $checks = [
                ['username', $username, 'Tên đăng nhập đã tồn tại.'],
                ['email',    $email,    'Email đã được sử dụng.'],
            ];
            foreach ($checks as [$col, $val, $msg]) {
                $st = $db->prepare("SELECT id FROM users WHERE `$col` = ? AND id != ? LIMIT 1");
                $st->execute([$val, $uid]);
                if ($st->fetch()) { $error = $msg; break; }
            }
            if (!$error) {
                if ($password) {
                    $db->prepare('UPDATE users SET full_name=?,email=?,username=?,password=? WHERE id=? AND role="teacher"')
                       ->execute([$full_name,$email,$username,password_hash($password,PASSWORD_BCRYPT),$uid]);
                } else {
                    $db->prepare('UPDATE users SET full_name=?,email=?,username=? WHERE id=? AND role="teacher"')
                       ->execute([$full_name,$email,$username,$uid]);
                }
                set_flash('success', 'Đã cập nhật thông tin giáo viên.');
                redirect('/admin/users.php?tab=teachers');
            }
        }
    }
    $tab = 'teachers';
}

/* ── Handle add teacher POST ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_teacher') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Phiên làm việc hết hạn.';
    } else {
        $full_name = trim($_POST['full_name'] ?? '');
        $email     = trim($_POST['email']     ?? '');
        $username  = trim($_POST['username']  ?? '');
        $password  = $_POST['password']       ?? '';

        if (!$full_name || !$email || !$username || !$password) {
            $error = 'Vui lòng điền đầy đủ thông tin.';
        } elseif (strlen($password) < 8) {
            $error = 'Mật khẩu phải có ít nhất 8 ký tự.';
        } else {
            $checks = [
                ['username', $username, 'Tên đăng nhập đã tồn tại.'],
                ['email',    $email,    'Email đã được sử dụng.'],
            ];
            foreach ($checks as [$col, $val, $msg]) {
                $st = $db->prepare("SELECT id FROM users WHERE `$col` = ? LIMIT 1");
                $st->execute([$val]);
                if ($st->fetch()) { $error = $msg; break; }
            }
            if (!$error) {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $db->prepare(
                    'INSERT INTO users (username, email, password, full_name, role) VALUES (?, ?, ?, ?, "teacher")'
                )->execute([$username, $email, $hash, $full_name]);
                set_flash('success', 'Đã thêm giáo viên thành công!');
                redirect('/admin/users.php?tab=teachers');
            }
        }
    }
    $tab = 'teachers';
}

/* ── Handle change role POST ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_role') {
    if (verify_csrf($_POST['csrf_token'] ?? '')) {
        $uid      = (int)($_POST['user_id']   ?? 0);
        $new_role = $_POST['new_role'] ?? '';
        if ($uid && in_array($new_role, ['student', 'teacher'])) {
            $db->prepare("UPDATE users SET role = ? WHERE id = ? AND role != 'admin'")->execute([$new_role, $uid]);
            set_flash('success', 'Đã chuyển vai trò thành công.');
        }
    }
    redirect('/admin/users.php?tab=' . (($_POST['new_role'] ?? '') === 'teacher' ? 'teachers' : 'students'));
}

/* ── Handle delete teacher POST ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_teacher') {
    if (verify_csrf($_POST['csrf_token'] ?? '')) {
        $tid = (int)($_POST['teacher_id'] ?? 0);
        if ($tid) {
            $db->prepare("DELETE FROM users WHERE id = ? AND role = 'teacher'")->execute([$tid]);
            set_flash('success', 'Đã xoá giáo viên.');
        }
    }
    redirect('/admin/users.php?tab=teachers');
}

/* ── Students ── */
$sq     = trim($_GET['sq']    ?? '');
$class  = trim($_GET['class'] ?? '');
$swhere = ["u.role = 'student'"];
$sparams = [];
if ($sq)    { $swhere[]  = '(u.full_name LIKE ? OR u.student_id LIKE ? OR u.email LIKE ?)'; $sparams[] = "%$sq%"; $sparams[] = "%$sq%"; $sparams[] = "%$sq%"; }
if ($class) { $swhere[]  = 'u.class = ?'; $sparams[] = $class; }
$stmt = $db->prepare('SELECT u.*, (SELECT COUNT(*) FROM assignments WHERE student_id = u.id) AS assignment_count
                      FROM users u WHERE ' . implode(' AND ', $swhere) . ' ORDER BY u.full_name');
$stmt->execute($sparams);
$students = $stmt->fetchAll();

$classes = $db->query("SELECT DISTINCT class FROM users WHERE role='student' AND class IS NOT NULL ORDER BY class")->fetchAll(PDO::FETCH_COLUMN);

$total_students  = $db->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$active_students = $db->query("SELECT COUNT(DISTINCT student_id) FROM assignments")->fetchColumn();
$inactive        = max(0, $total_students - $active_students);

/* ── Teachers ── */
$tq      = trim($_GET['tq'] ?? '');
$twhere  = ["role = 'teacher'"];
$tparams = [];
if ($tq) { $twhere[] = '(full_name LIKE ? OR email LIKE ? OR username LIKE ?)'; $tparams[] = "%$tq%"; $tparams[] = "%$tq%"; $tparams[] = "%$tq%"; }
$stmt = $db->prepare('SELECT * FROM users WHERE ' . implode(' AND ', $twhere) . ' ORDER BY full_name');
$stmt->execute($tparams);
$teachers = $stmt->fetchAll();

$total_teachers = $db->query("SELECT COUNT(*) FROM users WHERE role='teacher'")->fetchColumn();

$page_title = '👥 Người dùng';
$active_nav = 'users';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-page-header">
  <div>
    <div class="admin-page-title">Người dùng</div>
    <div class="admin-page-sub">Quản lý học sinh và giáo viên trong hệ thống</div>
  </div>
  <?php if ($tab === 'students'): ?>
  <button class="btn-save" id="openAddStudent">+ Thêm học sinh</button>
  <?php else: ?>
  <button class="btn-save" id="openAddTeacher">+ Thêm giáo viên</button>
  <?php endif; ?>
</div>

<?php if ($error): ?><div class="flash flash-error"><?= h($error) ?></div><?php endif; ?>

<!-- Tab switcher -->
<div style="display:flex;gap:4px;margin-bottom:1.5rem;background:#f5f3ef;border-radius:12px;padding:4px;width:fit-content">
  <a href="/admin/users.php?tab=students"
     style="padding:8px 20px;border-radius:9px;font-family:'Nunito',sans-serif;font-weight:700;font-size:14px;text-decoration:none;
            <?= $tab==='students' ? 'background:white;color:#1c1917;box-shadow:0 1px 3px rgba(0,0,0,.12)' : 'color:#78716c' ?>">
    👨‍🎓 Học sinh <span style="font-size:11px;background:#ede9fe;color:#7c3aed;border-radius:20px;padding:1px 7px;margin-left:4px"><?= (int)$total_students ?></span>
  </a>
  <a href="/admin/users.php?tab=teachers"
     style="padding:8px 20px;border-radius:9px;font-family:'Nunito',sans-serif;font-weight:700;font-size:14px;text-decoration:none;
            <?= $tab==='teachers' ? 'background:white;color:#1c1917;box-shadow:0 1px 3px rgba(0,0,0,.12)' : 'color:#78716c' ?>">
    🧑‍🏫 Giáo viên <span style="font-size:11px;background:#d1fae5;color:#065f46;border-radius:20px;padding:1px 7px;margin-left:4px"><?= (int)$total_teachers ?></span>
  </a>
</div>

<?php if ($tab === 'students'): ?>
<!-- ── STUDENTS TAB ── -->
<div class="admin-stats" style="grid-template-columns:repeat(3,1fr);margin-bottom:1.5rem">
  <div class="admin-stat-card">
    <div class="admin-stat-header"><span class="admin-stat-label">Tổng học sinh</span><div class="admin-stat-icon" style="background:#ede9fe">👨‍🎓</div></div>
    <div class="admin-stat-value"><?= number_format($total_students) ?></div>
    <div class="admin-stat-trend">Đã đăng ký tài khoản</div>
  </div>
  <div class="admin-stat-card">
    <div class="admin-stat-header"><span class="admin-stat-label">Đã nộp bài</span><div class="admin-stat-icon" style="background:#dcfce7">📚</div></div>
    <div class="admin-stat-value"><?= number_format($active_students) ?></div>
    <div class="admin-stat-trend">Học sinh tích cực</div>
  </div>
  <div class="admin-stat-card">
    <div class="admin-stat-header"><span class="admin-stat-label">Chưa nộp bài</span><div class="admin-stat-icon" style="background:#fee2e2">⚠</div></div>
    <div class="admin-stat-value" style="color:#dc2626"><?= number_format($inactive) ?></div>
    <div class="admin-stat-trend" style="color:#dc2626">Cần theo dõi</div>
  </div>
</div>

<form method="get" class="admin-filters" style="margin-bottom:1rem">
  <input type="hidden" name="tab" value="students">
  <div class="admin-search-wrap">
    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
    <input class="admin-input" name="sq" type="text" placeholder="Tìm theo tên, mã số học sinh, email…" value="<?= h($sq) ?>" />
  </div>
  <div class="admin-select-wrap">
    <select class="admin-input" name="class" onchange="this.form.submit()">
      <option value="">Tất cả lớp</option>
      <?php foreach ($classes as $cl): ?>
      <option <?= $class === $cl ? 'selected' : '' ?>><?= h($cl) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
</form>

<div class="admin-card">
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead>
        <tr><th>#</th><th>Học sinh</th><th>Tên đăng nhập</th><th>Mã số HS</th><th>Lớp</th><th>Email</th><th>Số bài nộp</th><th>Ngày đăng ký</th><th>Thao tác</th></tr>
      </thead>
      <tbody>
      <?php if (empty($students)): ?>
      <tr><td colspan="9" style="text-align:center;padding:3rem;color:#78716c">📭 Không tìm thấy học sinh nào phù hợp.</td></tr>
      <?php endif; ?>
      <?php foreach ($students as $i => $s): ?>
      <tr>
        <td style="color:#78716c;font-size:13px"><?= $i + 1 ?></td>
        <td>
          <div class="student-cell">
            <div class="student-avatar"><?= h(get_initials($s['full_name'])) ?></div>
            <div class="student-info">
              <div class="student-name"><?= h($s['full_name']) ?></div>
              <div class="student-id"><?= h($s['username']) ?></div>
            </div>
          </div>
        </td>
        <td><code style="background:#f5f3ef;padding:2px 8px;border-radius:6px;font-size:12px"><?= h($s['username']) ?></code></td>
        <td><code style="background:#f5f3ef;padding:2px 8px;border-radius:6px;font-size:12px"><?= h($s['student_id'] ?? '—') ?></code></td>
        <td><?= h($s['class'] ?? '—') ?></td>
        <td style="font-size:13px;color:#78716c"><?= h($s['email']) ?></td>
        <td><span class="status-badge" style="background:#ede9fe;color:#7c3aed"><?= (int)$s['assignment_count'] ?> bài</span></td>
        <td style="font-size:13px;color:#78716c;white-space:nowrap"><?= date('d/m/Y', strtotime($s['created_at'])) ?></td>
        <td>
          <div class="table-actions">
            <button type="button" class="action-btn edit" title="Sửa"
                    onclick="openEditStudent(<?= $s['id'] ?>, '<?= h(addslashes($s['full_name'])) ?>', '<?= h(addslashes($s['email'])) ?>', '<?= h(addslashes($s['username'])) ?>', '<?= h(addslashes($s['student_id'] ?? '')) ?>', '<?= h(addslashes($s['class'] ?? '')) ?>')">✎</button>
            <form method="post" style="display:inline"
                  onsubmit="return confirm('Chuyển <?= h(addslashes($s['full_name'])) ?> thành Giáo viên?')">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="change_role">
              <input type="hidden" name="user_id" value="<?= $s['id'] ?>">
              <input type="hidden" name="new_role" value="teacher">
              <button type="submit" class="action-btn view" title="Chuyển thành Giáo viên" style="font-size:12px;padding:4px 8px">GV</button>
            </form>
            <form method="post" style="display:inline"
                  onsubmit="return confirm('Xoá học sinh <?= h(addslashes($s['full_name'])) ?>? Tất cả bài nộp sẽ bị xoá theo.')">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_student">
              <input type="hidden" name="student_id_del" value="<?= $s['id'] ?>">
              <button type="submit" class="action-btn delete" title="Xoá">🗑</button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Student Modal -->
<div class="reply-modal" id="addStudentModal">
  <div class="reply-box" style="max-width:500px">
    <div class="reply-head"><h2>👨‍🎓 Thêm học sinh</h2><button class="close-btn" id="addStudentClose">✕</button></div>
    <div class="reply-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_student">
        <div style="margin-bottom:.75rem">
          <label class="admin-field-label">Họ và tên <span style="color:#dc2626">*</span></label>
          <input class="admin-input" type="text" name="full_name" placeholder="Nguyễn Văn A" required />
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-bottom:.75rem">
          <div>
            <label class="admin-field-label">Mã số học sinh <span style="color:#dc2626">*</span></label>
            <input class="admin-input" type="text" name="student_id" placeholder="HS005" required />
          </div>
          <div>
            <label class="admin-field-label">Lớp <span style="color:#dc2626">*</span></label>
            <input class="admin-input" type="text" name="class" placeholder="12A1" required />
          </div>
        </div>
        <div style="margin-bottom:.75rem">
          <label class="admin-field-label">Email <span style="color:#dc2626">*</span></label>
          <input class="admin-input" type="email" name="email" placeholder="hocsinh@school.edu.vn" required />
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-bottom:.75rem">
          <div>
            <label class="admin-field-label">Tên đăng nhập <span style="color:#dc2626">*</span></label>
            <input class="admin-input" type="text" name="username" placeholder="nguyenvana" required />
          </div>
          <div>
            <label class="admin-field-label">Mật khẩu <span style="color:#dc2626">*</span></label>
            <input class="admin-input" type="password" name="password" placeholder="Tối thiểu 8 ký tự" required />
          </div>
        </div>
        <button type="submit" class="btn-save" style="width:100%">+ Tạo tài khoản học sinh</button>
      </form>
    </div>
  </div>
</div>

<!-- Edit Student Modal -->
<div class="reply-modal" id="editStudentModal">
  <div class="reply-box" style="max-width:500px">
    <div class="reply-head"><h2>✎ Sửa thông tin học sinh</h2><button class="close-btn" id="editStudentClose">✕</button></div>
    <div class="reply-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="edit_student">
        <input type="hidden" name="user_id" id="editStudentId">
        <div style="margin-bottom:.75rem">
          <label class="admin-field-label">Họ và tên <span style="color:#dc2626">*</span></label>
          <input class="admin-input" type="text" name="full_name" id="editStudentName" required />
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-bottom:.75rem">
          <div>
            <label class="admin-field-label">Mã số học sinh <span style="color:#dc2626">*</span></label>
            <input class="admin-input" type="text" name="student_id" id="editStudentCode" required />
          </div>
          <div>
            <label class="admin-field-label">Lớp <span style="color:#dc2626">*</span></label>
            <input class="admin-input" type="text" name="class" id="editStudentClass" required />
          </div>
        </div>
        <div style="margin-bottom:.75rem">
          <label class="admin-field-label">Email <span style="color:#dc2626">*</span></label>
          <input class="admin-input" type="email" name="email" id="editStudentEmail" required />
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-bottom:.75rem">
          <div>
            <label class="admin-field-label">Tên đăng nhập <span style="color:#dc2626">*</span></label>
            <input class="admin-input" type="text" name="username" id="editStudentUsername" required />
          </div>
          <div>
            <label class="admin-field-label">Mật khẩu mới</label>
            <input class="admin-input" type="password" name="password" id="editStudentPassword" placeholder="Để trống nếu không đổi" />
          </div>
        </div>
        <button type="submit" class="btn-save" style="width:100%">💾 Lưu thay đổi</button>
      </form>
    </div>
  </div>
</div>

<script>
(function () {
  const btn   = document.getElementById('openAddStudent');
  const modal = document.getElementById('addStudentModal');
  const close = document.getElementById('addStudentClose');
  if (btn)   btn.addEventListener('click',  () => modal.classList.add('open'));
  if (close) close.addEventListener('click', () => modal.classList.remove('open'));
  modal?.addEventListener('click', e => { if (e.target === modal) modal.classList.remove('open'); });

  const editModal = document.getElementById('editStudentModal');
  document.getElementById('editStudentClose').addEventListener('click', () => editModal.classList.remove('open'));
  editModal.addEventListener('click', e => { if (e.target === editModal) editModal.classList.remove('open'); });
})();

function openEditStudent(id, name, email, username, studentId, cls) {
  document.getElementById('editStudentId').value       = id;
  document.getElementById('editStudentName').value     = name;
  document.getElementById('editStudentEmail').value    = email;
  document.getElementById('editStudentUsername').value = username;
  document.getElementById('editStudentCode').value     = studentId;
  document.getElementById('editStudentClass').value    = cls;
  document.getElementById('editStudentPassword').value = '';
  document.getElementById('editStudentModal').classList.add('open');
}
</script>

<?php else: ?>
<!-- ── TEACHERS TAB ── -->
<div class="admin-stats" style="grid-template-columns:repeat(2,1fr);margin-bottom:1.5rem">
  <div class="admin-stat-card">
    <div class="admin-stat-header"><span class="admin-stat-label">Tổng giáo viên</span><div class="admin-stat-icon" style="background:#ede9fe">🧑‍🏫</div></div>
    <div class="admin-stat-value"><?= number_format($total_teachers) ?></div>
    <div class="admin-stat-trend">Tài khoản đang hoạt động</div>
  </div>
  <div class="admin-stat-card">
    <div class="admin-stat-header"><span class="admin-stat-label">Quyền hạn</span><div class="admin-stat-icon" style="background:#dcfce7">✎</div></div>
    <div class="admin-stat-value" style="font-size:1rem;color:#059669">Chấm điểm</div>
    <div class="admin-stat-trend">Bài tập &amp; Báo cáo</div>
  </div>
</div>

<form method="get" class="admin-filters" style="margin-bottom:1rem">
  <input type="hidden" name="tab" value="teachers">
  <div class="admin-search-wrap">
    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
    <input class="admin-input" name="tq" type="text" placeholder="Tìm theo tên, email, tên đăng nhập…" value="<?= h($tq) ?>" />
  </div>
</form>

<div class="admin-card">
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead>
        <tr><th>#</th><th>Giáo viên</th><th>Email</th><th>Tên đăng nhập</th><th>Ngày tạo</th><th>Thao tác</th></tr>
      </thead>
      <tbody>
      <?php if (empty($teachers)): ?>
      <tr><td colspan="6" style="text-align:center;padding:3rem;color:#78716c">📭 Chưa có giáo viên nào.</td></tr>
      <?php endif; ?>
      <?php foreach ($teachers as $i => $t): ?>
      <tr>
        <td style="color:#78716c;font-size:13px"><?= $i + 1 ?></td>
        <td>
          <div class="student-cell">
            <div class="student-avatar" style="background:linear-gradient(135deg,#059669,#047857)"><?= h(get_initials($t['full_name'])) ?></div>
            <div class="student-info">
              <div class="student-name"><?= h($t['full_name']) ?></div>
              <div class="student-id" style="color:#059669">Giáo viên</div>
            </div>
          </div>
        </td>
        <td style="font-size:13px;color:#78716c"><?= h($t['email']) ?></td>
        <td><code style="background:#f5f3ef;padding:2px 8px;border-radius:6px;font-size:12px"><?= h($t['username']) ?></code></td>
        <td style="font-size:13px;color:#78716c;white-space:nowrap"><?= date('d/m/Y', strtotime($t['created_at'])) ?></td>
        <td>
          <div class="table-actions">
            <button type="button" class="action-btn edit" title="Sửa"
                    onclick="openEditTeacher(<?= $t['id'] ?>, '<?= h(addslashes($t['full_name'])) ?>', '<?= h(addslashes($t['email'])) ?>', '<?= h(addslashes($t['username'])) ?>')">✎</button>
            <form method="post" style="display:inline"
                  onsubmit="return confirm('Chuyển <?= h(addslashes($t['full_name'])) ?> thành Học sinh?')">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="change_role">
              <input type="hidden" name="user_id" value="<?= $t['id'] ?>">
              <input type="hidden" name="new_role" value="student">
              <button type="submit" class="action-btn view" title="Chuyển thành Học sinh" style="font-size:12px;padding:4px 8px">HS</button>
            </form>
            <form method="post" style="display:inline"
                  onsubmit="return confirm('Xoá giáo viên <?= h(addslashes($t['full_name'])) ?>?')">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_teacher">
              <input type="hidden" name="teacher_id" value="<?= $t['id'] ?>">
              <button type="submit" class="action-btn delete" title="Xoá">🗑</button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Teacher Modal -->
<div class="reply-modal" id="addTeacherModal">
  <div class="reply-box" style="max-width:460px">
    <div class="reply-head"><h2>🧑‍🏫 Thêm giáo viên</h2><button class="close-btn" id="addTeacherClose">✕</button></div>
    <div class="reply-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_teacher">

        <div style="margin-bottom:.75rem">
          <label class="admin-field-label">Họ và tên <span style="color:#dc2626">*</span></label>
          <input class="admin-input" type="text" name="full_name" placeholder="Nguyễn Văn A" required />
        </div>
        <div style="margin-bottom:.75rem">
          <label class="admin-field-label">Email <span style="color:#dc2626">*</span></label>
          <input class="admin-input" type="email" name="email" placeholder="giaovien@school.edu.vn" required />
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-bottom:.75rem">
          <div>
            <label class="admin-field-label">Tên đăng nhập <span style="color:#dc2626">*</span></label>
            <input class="admin-input" type="text" name="username" placeholder="giaovienb" required />
          </div>
          <div>
            <label class="admin-field-label">Mật khẩu <span style="color:#dc2626">*</span></label>
            <input class="admin-input" type="password" name="password" placeholder="Tối thiểu 8 ký tự" required />
          </div>
        </div>
        <button type="submit" class="btn-save" style="width:100%">+ Tạo tài khoản giáo viên</button>
      </form>
    </div>
  </div>
</div>

<!-- Edit Teacher Modal -->
<div class="reply-modal" id="editTeacherModal">
  <div class="reply-box" style="max-width:460px">
    <div class="reply-head"><h2>✎ Sửa thông tin giáo viên</h2><button class="close-btn" id="editTeacherClose">✕</button></div>
    <div class="reply-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="edit_teacher">
        <input type="hidden" name="user_id" id="editTeacherId">
        <div style="margin-bottom:.75rem">
          <label class="admin-field-label">Họ và tên <span style="color:#dc2626">*</span></label>
          <input class="admin-input" type="text" name="full_name" id="editTeacherName" required />
        </div>
        <div style="margin-bottom:.75rem">
          <label class="admin-field-label">Email <span style="color:#dc2626">*</span></label>
          <input class="admin-input" type="email" name="email" id="editTeacherEmail" required />
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-bottom:.75rem">
          <div>
            <label class="admin-field-label">Tên đăng nhập <span style="color:#dc2626">*</span></label>
            <input class="admin-input" type="text" name="username" id="editTeacherUsername" required />
          </div>
          <div>
            <label class="admin-field-label">Mật khẩu mới</label>
            <input class="admin-input" type="password" name="password" id="editTeacherPassword" placeholder="Để trống nếu không đổi" />
          </div>
        </div>
        <button type="submit" class="btn-save" style="width:100%">💾 Lưu thay đổi</button>
      </form>
    </div>
  </div>
</div>

<script>
(function () {
  const btn   = document.getElementById('openAddTeacher');
  const modal = document.getElementById('addTeacherModal');
  const close = document.getElementById('addTeacherClose');
  if (btn)   btn.addEventListener('click',  () => modal.classList.add('open'));
  if (close) close.addEventListener('click', () => modal.classList.remove('open'));
  modal?.addEventListener('click', e => { if (e.target === modal) modal.classList.remove('open'); });

  const editModal = document.getElementById('editTeacherModal');
  document.getElementById('editTeacherClose').addEventListener('click', () => editModal.classList.remove('open'));
  editModal.addEventListener('click', e => { if (e.target === editModal) editModal.classList.remove('open'); });
})();

function openEditTeacher(id, name, email, username) {
  document.getElementById('editTeacherId').value       = id;
  document.getElementById('editTeacherName').value     = name;
  document.getElementById('editTeacherEmail').value    = email;
  document.getElementById('editTeacherUsername').value = username;
  document.getElementById('editTeacherPassword').value = '';
  document.getElementById('editTeacherModal').classList.add('open');
}
</script>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
