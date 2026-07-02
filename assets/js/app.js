/* 
   AssignmentHub – Main JavaScript
    */

/* ── Sample data (overridden by window.__PHP_ASSIGNMENTS when running on PHP backend) ── */
const ASSIGNMENTS = window.__PHP_ASSIGNMENTS || [
  {
    id: 1,
    title: 'Chương 5 – Phương trình bậc 2',
    subject: 'Toán học',
    fileName: 'bai-tap-toan-c5.pdf',
    fileSize: '1.2 MB',
    fileExt: 'pdf',
    status: 'graded',
    grade: '9/10',
    date: '15/01/2025',
    description: 'Bài tập chương 5 về phương trình bậc 2 và ứng dụng thực tế.',
  },
  {
    id: 2,
    title: 'Thí nghiệm vật lý – Lực ma sát',
    subject: 'Vật lý',
    fileName: 'thi-nghiem-vl.docx',
    fileSize: '856 KB',
    fileExt: 'docx',
    status: 'submitted',
    grade: null,
    date: '18/01/2025',
    description: 'Báo cáo thí nghiệm đo lực ma sát trên các bề mặt khác nhau.',
  },
  {
    id: 3,
    title: 'Phân tích tác phẩm Truyện Kiều',
    subject: 'Ngữ văn',
    fileName: 'phan-tich-kieu.pdf',
    fileSize: '2.1 MB',
    fileExt: 'pdf',
    status: 'late',
    grade: null,
    date: '10/01/2025',
    description: 'Phân tích nhân vật Thúy Kiều trong tác phẩm của Nguyễn Du.',
  },
  {
    id: 4,
    title: 'Project Web Design – HTML/CSS',
    subject: 'Tin học',
    fileName: 'web-project.zip',
    fileSize: '4.5 MB',
    fileExt: 'zip',
    status: 'graded',
    grade: '10/10',
    date: '12/01/2025',
    description: 'Dự án thiết kế trang web cá nhân sử dụng HTML và CSS thuần.',
  },
  {
    id: 5,
    title: 'Bản đồ địa lý Đông Nam Á',
    subject: 'Địa lý',
    fileName: 'ban-do-dna.png',
    fileSize: '3.2 MB',
    fileExt: 'png',
    status: 'submitted',
    grade: null,
    date: '20/01/2025',
    description: '',
  },
  {
    id: 6,
    title: 'Bài tập Hóa học – Phản ứng oxi hoá khử',
    subject: 'Hóa học',
    fileName: 'hoa-hoc-oxi-hoa-khu.pdf',
    fileSize: '980 KB',
    fileExt: 'pdf',
    status: 'draft',
    grade: null,
    date: '22/01/2025',
    description: 'Bài tập về phản ứng oxi hoá - khử và cân bằng phương trình.',
  },
];

/* ── Helpers ── */
const $ = id => document.getElementById(id);
const $$ = sel => document.querySelectorAll(sel);

function escapeHtml(str) {
  const d = document.createElement('div');
  d.textContent = str;
  return d.innerHTML;
}

function formatFileSize(bytes) {
  if (bytes >= 1048576) return (bytes / 1048576).toFixed(1) + ' MB';
  if (bytes >= 1024)    return (bytes / 1024).toFixed(0)    + ' KB';
  return bytes + ' B';
}

/* Toast notifications */
function showToast(msg, type = 'default') {
  const container = $('toastContainer');
  if (!container) return;

  const toast = document.createElement('div');
  toast.className = `toast ${type === 'success' ? 'toast-success' : type === 'error' ? 'toast-error' : ''}`;
  toast.innerHTML = `<span>${type === 'success' ? '✓' : type === 'error' ? '✕' : 'ℹ'}</span> ${escapeHtml(msg)}`;
  container.appendChild(toast);

  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transform = 'translateY(10px)';
    toast.style.transition = 'all 0.3s ease';
    setTimeout(() => toast.remove(), 320);
  }, 3000);
}

/* File type helpers */
const FILE_ICONS = {
  pdf: { icon: '📄', bg: '#fee2e2' },
  doc: { icon: '📝', bg: '#dbeafe' }, docx: { icon: '📝', bg: '#dbeafe' },
  xls: { icon: '📊', bg: '#dcfce7' }, xlsx: { icon: '📊', bg: '#dcfce7' },
  ppt: { icon: '📽', bg: '#fef9c3' }, pptx: { icon: '📽', bg: '#fef9c3' },
  jpg: { icon: '🖼', bg: '#ede9fe' }, jpeg: { icon: '🖼', bg: '#ede9fe' },
  png: { icon: '🖼', bg: '#ede9fe' }, gif: { icon: '🖼', bg: '#ede9fe' },
  zip: { icon: '📦', bg: '#f0fdf4' }, rar: { icon: '📦', bg: '#f0fdf4' },
};

function getFileInfo(ext) {
  return FILE_ICONS[ext?.toLowerCase()] || { icon: '📎', bg: '#e8e5de' };
}

const STATUS_MAP = {
  submitted: { label: 'Đã nộp',  cls: 'badge-blue',  icon: '✓' },
  graded:    { label: 'Đã chấm', cls: 'badge-green', icon: '★' },
  late:      { label: 'Trễ hạn', cls: 'badge-red',   icon: '⚠' },
  draft:     { label: 'Nháp',    cls: 'badge-gray',  icon: '○' },
};

/*Build assignment card HTML */
function buildCard(a) {
  const fi   = getFileInfo(a.fileExt);
  const st   = STATUS_MAP[a.status] || { label: a.status, cls: 'badge-gray', icon: '•' };
  const grade = a.grade
    ? `<span class="grade-badge">★ ${escapeHtml(a.grade)}</span>`
    : '';

  const teacherLine = a.teacherName
    ? `<div class="sub-file">🧑‍🏫 ${escapeHtml(a.teacherName)}${a.teacherSubject ? ' · ' + escapeHtml(a.teacherSubject) : ''}</div>`
    : '';

  return `
    <div class="sub-card" data-status="${a.status}" data-subject="${escapeHtml(a.subject)}"
         onclick="location.href='/student/assignment-detail.php?id=${a.id}'" role="button" tabindex="0"
         onkeydown="if(event.key==='Enter') location.href='/student/assignment-detail.php?id=${a.id}'">
      <div class="file-icon-box" style="background:${fi.bg}">${fi.icon}</div>
      <div class="sub-body">
        <div class="sub-top">
          <div class="sub-title">${escapeHtml(a.title)}</div>
          ${grade}
        </div>
        <div class="sub-file">📎 ${escapeHtml(a.fileName)} · ${a.fileSize}</div>
        ${teacherLine}
        <div class="sub-meta">
          <span class="badge badge-gray">${escapeHtml(a.subject)}</span>
          <span class="badge ${st.cls}">${st.icon} ${st.label}</span>
          <span class="sub-date">📅 ${a.date}</span>
        </div>
      </div>
    </div>`;
}

/* Render & filter assignments */
function renderAssignments() {
  const list  = $('submissions');
  const empty = $('empty');
  if (!list) return;

  const q       = ($('search')?.value || '').toLowerCase();
  const subject = $('subjectFilter')?.value || 'Tất cả';
  const status  = document.querySelector('.tab-btn.active')?.dataset.status || 'all';

  const filtered = ASSIGNMENTS.filter(a => {
    const matchQ = !q || a.title.toLowerCase().includes(q) || a.subject.toLowerCase().includes(q);
    const matchS = subject === 'Tất cả' || a.subject === subject;
    const matchT = status === 'all' || a.status === status;
    return matchQ && matchS && matchT;
  });

  list.innerHTML = filtered.map(buildCard).join('');

  if (empty) {
    empty.classList.toggle('show', filtered.length === 0);
  }

  /* Update stats */
  updateStats();
}

function updateStats() {
  const total     = ASSIGNMENTS.length;
  const submitted = ASSIGNMENTS.filter(a => a.status === 'submitted').length;
  const graded    = ASSIGNMENTS.filter(a => a.status === 'graded').length;
  const late      = ASSIGNMENTS.filter(a => a.status === 'late').length;

  const setVal = (id, v) => { const el = $(id); if (el) el.textContent = v; };
  setVal('statTotal',     total);
  setVal('statSubmitted', submitted);
  setVal('statGraded',    graded);
  setVal('statLate',      late);
}

/* ── Upload modal ── */
const MAX_FILE_BYTES = 50 * 1024 * 1024; // 50 MB
const ALLOWED_EXT = ['pdf','doc','docx','ppt','pptx','xls','xlsx','jpg','jpeg','png','gif','zip','rar','txt'];

function initModal() {
  const overlay    = $('modalOverlay');
  const openBtn    = $('openModal');
  const closeBtn   = $('closeModal');
  const fileInput  = $('fileInput');
  const dropzone   = $('dropzone');
  const dzDefault  = $('dropzoneDefault');
  const filePreview = $('filePreview');
  const submitBtn  = $('submitBtn');
  const titleInput = $('titleInput');
  const subjectInput = $('subjectInput');

  if (!overlay) return;

  const openModal  = () => overlay.classList.add('open');
  const closeModal = () => {
    overlay.classList.remove('open');
    resetForm();
  };

  openBtn?.addEventListener('click', openModal);
  closeBtn?.addEventListener('click', closeModal);
  overlay.addEventListener('click', e => { if (e.target === overlay) closeModal(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

  function resetForm() {
    if (titleInput)   titleInput.value  = '';
    if (subjectInput) subjectInput.value = '';
    if (fileInput)    fileInput.value   = '';
    if (dropzone)     dropzone.classList.remove('has-file');
    if (dzDefault)    dzDefault.style.display = '';
    if (filePreview)  filePreview.style.display = 'none';
    if (submitBtn)    submitBtn.disabled = true;
    currentFile = null;
  }

  let currentFile = null;

  function checkSubmit() {
    if (!submitBtn) return;
    const titleOk   = titleInput?.value.trim().length > 0;
    const subjectOk = subjectInput?.value !== '';
    const fileOk    = currentFile !== null;
    submitBtn.disabled = !(titleOk && subjectOk && fileOk);
  }

  titleInput?.addEventListener('input',  checkSubmit);
  subjectInput?.addEventListener('change', checkSubmit);

  function handleFile(file) {
    if (!file) return;

    const ext = file.name.split('.').pop().toLowerCase();
    if (!ALLOWED_EXT.includes(ext)) {
      showToast('Loại file không được phép. Chỉ chấp nhận: ' + ALLOWED_EXT.join(', '), 'error');
      return;
    }
    if (file.size > MAX_FILE_BYTES) {
      showToast('File quá lớn. Tối đa 50 MB.', 'error');
      return;
    }

    currentFile = file;

    if (dzDefault)   dzDefault.style.display = 'none';
    if (filePreview) {
      const fi = getFileInfo(ext);
      filePreview.style.display = 'flex';
      filePreview.innerHTML = `
        <span style="font-size:2rem">${fi.icon}</span>
        <div class="file-info">
          <div class="file-name">${escapeHtml(file.name)}</div>
          <div class="file-size">${formatFileSize(file.size)}</div>
        </div>`;
    }
    dropzone?.classList.add('has-file');
    checkSubmit();
  }

  fileInput?.addEventListener('change', () => handleFile(fileInput.files[0]));

  /* Drag and drop */
  dropzone?.addEventListener('click', () => fileInput?.click());
  dropzone?.addEventListener('dragover', e => { e.preventDefault(); dropzone.classList.add('drag-over'); });
  dropzone?.addEventListener('dragleave', () => dropzone.classList.remove('drag-over'));
  dropzone?.addEventListener('drop', e => {
    e.preventDefault();
    dropzone.classList.remove('drag-over');
    handleFile(e.dataTransfer.files[0]);
  });

  /* Submit — PHP mode: submit real form; demo mode: update JS array */
  submitBtn?.addEventListener('click', () => {
    if (submitBtn.disabled) return;

    const phpForm = document.getElementById('uploadForm');
    if (phpForm) {
      phpForm.submit();   /* PHP handles upload + DB insert */
      return;
    }

    /* Demo mode (static HTML) */
    const newAssignment = {
      id:       ASSIGNMENTS.length + 1,
      title:    titleInput.value.trim(),
      subject:  subjectInput.value,
      fileName: currentFile.name,
      fileSize: formatFileSize(currentFile.size),
      fileExt:  currentFile.name.split('.').pop().toLowerCase(),
      status:   'submitted',
      grade:    null,
      date:     new Date().toLocaleDateString('vi-VN'),
      description: ($('descInput')?.value || ''),
    };

    ASSIGNMENTS.unshift(newAssignment);
    closeModal();
    renderAssignments();
    showToast('Nộp bài thành công!', 'success');
  });
}

/* ── Tab buttons ── */
function initTabs() {
  $$('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      $$('.tab-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      renderAssignments();
    });
  });
}

/* ── Avatar dropdown ── */
function initDropdown() {
  const pill = document.querySelector('.avatar-pill');
  const menu = document.querySelector('.dropdown-menu');
  if (!pill || !menu) return;

  pill.addEventListener('click', e => {
    e.stopPropagation();
    menu.classList.toggle('show');
  });

  document.addEventListener('click', () => menu.classList.remove('show'));
}

/* ── Character counter ── */
function initCharCounter() {
  $$('[data-maxlength]').forEach(el => {
    const max = parseInt(el.dataset.maxlength);
    const counterId = el.dataset.counter;
    const counter = counterId ? $(counterId) : null;
    if (!counter) return;

    el.addEventListener('input', () => {
      const len = el.value.length;
      counter.textContent = `${len}/${max}`;
      counter.className = 'char-counter' + (len > max * 0.9 ? (len > max ? ' over' : ' warn') : '');
      if (len > max) el.value = el.value.slice(0, max);
    });
  });
}

/* ── User storage (localStorage – replaced by PHP sessions in production) ── */
const AH_USERS_KEY = 'ah_users';

const DEFAULT_USERS = [
  { id: 1, username: 'longnguyen', password: 'Student@123',
    fullName: 'Nguyễn Thế Hoàng Long', studentId: 'HS001', class: '12A1',
    email: 'long0410@school.edu.vn', registeredAt: '05/01/2025', submissions: 4 },
  { id: 2, username: 'minhpham', password: 'Student@123',
    fullName: 'Phạm Hoàng Minh', studentId: 'HS002', class: '12A1',
    email: 'minhJen@school.edu.vn', registeredAt: '07/01/2025', submissions: 2 },
  { id: 3, username: 'thuyle', password: 'Student@123',
    fullName: 'Lê Thị Thùy', studentId: 'HS003', class: '12A2',
    email: 'thuy1107@school.edu.vn', registeredAt: '08/01/2025', submissions: 2 },
];

function getStoredUsers() {
  try {
    const raw = localStorage.getItem(AH_USERS_KEY);
    if (raw) return JSON.parse(raw);
  } catch (e) {}
  localStorage.setItem(AH_USERS_KEY, JSON.stringify(DEFAULT_USERS));
  return DEFAULT_USERS;
}

function saveUsers(users) {
  localStorage.setItem(AH_USERS_KEY, JSON.stringify(users));
}

/* ── Login form ── */
function initLoginForm() {
  const form   = $('loginForm');
  const errBox = $('loginError');
  if (!form) return;

  form.addEventListener('submit', e => {
    e.preventDefault();
    const user = $('username')?.value.trim();
    const pass = $('password')?.value;

    const users = getStoredUsers();
    const found = users.find(u => u.username === user && u.password === pass);

    if (found) {
      sessionStorage.setItem('ah_current_user', JSON.stringify(found));
      showToast('Đăng nhập thành công! Đang chuyển hướng...', 'success');
      setTimeout(() => { location.href = 'assignments.html'; }, 1200);
    } else {
      if (errBox) {
        errBox.style.display = 'flex';
        errBox.textContent = '✕  Tên đăng nhập hoặc mật khẩu không đúng.';
      }
    }
  });

  $$('#username, #password').forEach(el => {
    el.addEventListener('input', () => {
      if (errBox) errBox.style.display = 'none';
    });
  });
}

/* ── Register form ── */
function initRegisterForm() {
  const form = $('registerForm');
  if (!form) return;

  form.addEventListener('submit', e => {
    e.preventDefault();
    const errBox = $('registerError');

    const fullName  = $('fullName')?.value.trim();
    const studentId = $('studentId')?.value.trim();
    const cls       = $('class')?.value.trim();
    const email     = $('email')?.value.trim();
    const username  = $('username')?.value.trim();
    const pass      = $('password')?.value;
    const confirm   = $('confirmPassword')?.value;

    const showErr = msg => {
      if (errBox) { errBox.style.display = 'flex'; errBox.textContent = '✕  ' + msg; }
    };

    if (!fullName || !studentId || !cls || !email || !username || !pass) {
      return showErr('Vui lòng điền đầy đủ tất cả thông tin.');
    }
    if (pass.length < 8)  return showErr('Mật khẩu phải có ít nhất 8 ký tự.');
    if (pass !== confirm) return showErr('Mật khẩu xác nhận không khớp.');

    const users = getStoredUsers();
    if (users.find(u => u.username === username))   return showErr('Tên đăng nhập đã tồn tại.');
    if (users.find(u => u.email === email))         return showErr('Email đã được sử dụng.');
    if (users.find(u => u.studentId === studentId)) return showErr('Mã số học sinh đã tồn tại.');

    const newUser = {
      id: Date.now(),
      username, password: pass, fullName, studentId,
      class: cls, email,
      registeredAt: new Date().toLocaleDateString('vi-VN'),
      submissions: 0,
    };
    users.push(newUser);
    saveUsers(users);

    showToast('Đăng ký thành công! Vui lòng đăng nhập.', 'success');
    setTimeout(() => { location.href = 'login.html'; }, 1400);
  });

  $$('#registerForm input').forEach(el => {
    el.addEventListener('input', () => {
      const errBox = $('registerError');
      if (errBox) errBox.style.display = 'none';
    });
  });
}

/* Report form  */
function initReportForm() {
  const form = $('reportForm');
  if (!form) return;

  form.addEventListener('submit', e => {
    e.preventDefault();
    showToast('Báo cáo đã được gửi. Chúng tôi sẽ phản hồi sớm nhất!', 'success');
    setTimeout(() => {
      form.reset();
      const dropzone = form.querySelector('.dropzone');
      if (dropzone) {
        const dzDefault = dropzone.querySelector('#dropzoneDefault');
        const filePreview = dropzone.querySelector('#filePreview');
        if (dzDefault) dzDefault.style.display = '';
        if (filePreview) filePreview.style.display = 'none';
        dropzone.classList.remove('has-file');
      }
    }, 500);
  });

  /* File input for report */
  const fileInput = $('reportFileInput');
  const dropzone  = document.querySelector('.report-dropzone');
  const dzDefault = $('reportDropzoneDefault');
  const filePreview = $('reportFilePreview');

  if (fileInput && dropzone) {
    dropzone.addEventListener('click', () => fileInput.click());
    dropzone.addEventListener('dragover', e => { e.preventDefault(); dropzone.classList.add('drag-over'); });
    dropzone.addEventListener('dragleave', () => dropzone.classList.remove('drag-over'));
    dropzone.addEventListener('drop', e => {
      e.preventDefault();
      dropzone.classList.remove('drag-over');
      const file = e.dataTransfer.files[0];
      if (file) showReportFile(file);
    });

    fileInput.addEventListener('change', () => {
      if (fileInput.files[0]) showReportFile(fileInput.files[0]);
    });
  }

  function showReportFile(file) {
    const ALLOWED = ['jpg','jpeg','png','pdf','doc','docx'];
    const ext = file.name.split('.').pop().toLowerCase();
    if (!ALLOWED.includes(ext)) {
      showToast('Chỉ chấp nhận: JPG, PNG, PDF, DOC, DOCX', 'error');
      return;
    }
    if (file.size > 10 * 1024 * 1024) {
      showToast('File quá lớn. Tối đa 10 MB.', 'error');
      return;
    }
    if (dzDefault)   dzDefault.style.display = 'none';
    if (filePreview) {
      filePreview.style.display = 'flex';
      const fi = getFileInfo(ext);
      filePreview.innerHTML = `
        <span style="font-size:2rem">${fi.icon}</span>
        <div class="file-info">
          <div class="file-name">${escapeHtml(file.name)}</div>
          <div class="file-size">${formatFileSize(file.size)}</div>
        </div>`;
    }
    dropzone?.classList.add('has-file');
  }
}

/* ── Detail page ── */
function initDetailPage() {
  if (!$('assignmentDetail')) return;

  const params = new URLSearchParams(location.search);
  const id = parseInt(params.get('id'));
  const a  = ASSIGNMENTS.find(x => x.id === id) || ASSIGNMENTS[0];

  if (!a) return;

  const fi = getFileInfo(a.fileExt);
  const st = STATUS_MAP[a.status] || { label: a.status, cls: 'badge-gray', icon: '•' };

  $('detailTitle').textContent   = a.title;
  $('detailSubject').textContent = a.subject;
  $('detailDate').textContent    = a.date;
  $('detailFileName').textContent = a.fileName;
  $('detailFileSize').textContent = a.fileSize;
  $('detailStatus').innerHTML    = `<span class="badge ${st.cls}">${st.icon} ${st.label}</span>`;
  $('detailGrade').textContent   = a.grade || '—';
  $('detailDescription').textContent = a.description || 'Không có mô tả.';
  $('detailFileIcon').textContent   = fi.icon;
  $('detailFileIcon').style.background = fi.bg;
}

/* ── Comments (static demo) ── */
const DEMO_COMMENTS = [
  {
    name: 'Hoàng Long', initials: 'HL', isAdmin: false,
    text: 'Mình đã nộp bài nhưng không thấy phản hồi từ thầy/cô?',
    time: '2 giờ trước',
  },
  {
    name: 'GV. Nguyễn Văn A', initials: 'GV', isAdmin: true,
    text: 'Bài của em rất tốt! Thầy đã chấm điểm. Em xem lại nhé.',
    time: '1 giờ trước',
  },
];

function initComments() {
  const list = $('commentsList');
  const form = $('commentForm');
  const input = $('commentInput');
  const sendBtn = $('commentSend');
  if (!list) return;

  function renderComments(comments) {
    list.innerHTML = comments.map(c => `
      <div class="comment-item">
        <div class="comment-avatar ${c.isAdmin ? 'admin-av' : ''}">${escapeHtml(c.initials)}</div>
        <div class="comment-bubble">
          <div class="comment-author">${escapeHtml(c.name)}</div>
          <div class="comment-text">${escapeHtml(c.text)}</div>
          <div class="comment-time">${escapeHtml(c.time)}</div>
        </div>
      </div>`).join('');
  }

  renderComments(DEMO_COMMENTS);

  sendBtn?.addEventListener('click', () => {
    const text = input?.value.trim();
    if (!text) return;

    DEMO_COMMENTS.push({
      name: 'Hoàng Long', initials: 'HL', isAdmin: false,
      text, time: 'Vừa xong',
    });
    renderComments(DEMO_COMMENTS);
    if (input) input.value = '';
    showToast('Đã gửi bình luận', 'success');
  });

  input?.addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      sendBtn?.click();
    }
  });
}

/* ── Init ── */
document.addEventListener('DOMContentLoaded', () => {
  renderAssignments();
  initModal();
  initTabs();
  initDropdown();
  initCharCounter();
  initLoginForm();
  initRegisterForm();
  initReportForm();
  initDetailPage();
  initComments();

  /* Search & filter live update */
  $('search')?.addEventListener('input', renderAssignments);
  $('subjectFilter')?.addEventListener('change', renderAssignments);
});
