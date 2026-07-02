/* 
   AssignmentHub – Admin Panel JavaScript
    */

const $ = id => document.getElementById(id);
const $$ = sel => document.querySelectorAll(sel);

/* ── admin ── */
function showAdminToast(msg, type = 'default') {
  const container = $('adminToastContainer');
  if (!container) return;
  const t = document.createElement('div');
  t.className = `toast ${type === 'success' ? 'toast-success' : type === 'error' ? 'toast-error' : ''}`;
  const icon = document.createElement('span');
  icon.textContent = type === 'success' ? '✓' : type === 'error' ? '✕' : 'ℹ';
  t.appendChild(icon);
  t.append(' ' + String(msg));
  container.appendChild(t);
  setTimeout(() => {
    t.style.opacity = '0';
    t.style.transform = 'translateY(8px)';
    t.style.transition = 'all 0.3s ease';
    setTimeout(() => t.remove(), 320);
  }, 3000);
}

/* ── Sidebar mobile toggle ── */
function initSidebar() {
  const toggle  = $('sidebarToggle');
  const sidebar = $('adminSidebar');
  const overlay = $('sidebarOverlay');
  if (!toggle || !sidebar) return;

  toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
  overlay?.addEventListener('click', () => sidebar.classList.remove('open'));
}

/* ── Confirm delete modal ── */
let pendingDeleteHref = null;

function initConfirmDelete() {
  const overlay  = $('confirmOverlay');
  const cancelBtn   = $('confirmCancel');
  const deleteBtn   = $('confirmDelete');
  if (!overlay) return;

  $$('[data-confirm-delete]').forEach(btn => {
    btn.addEventListener('click', e => {
      e.preventDefault();
      pendingDeleteHref = btn.dataset.href || btn.getAttribute('href') || null;
      overlay.classList.add('open');
      const label = $('confirmItemLabel');
      if (label) label.textContent = btn.dataset.confirmDelete || 'mục này';
    });
  });

  cancelBtn?.addEventListener('click', () => {
    overlay.classList.remove('open');
    pendingDeleteHref = null;
  });

  deleteBtn?.addEventListener('click', () => {
    if (pendingDeleteHref) {
      /*submit a form or fetch DELETE request */
      showAdminToast('Đã xoá thành công.', 'success');
      overlay.classList.remove('open');

      /* Remove the row from DOM (demo) */
      const rows = $$('[data-delete-row]');
      rows.forEach(row => {
        if (row.dataset.deleteHref === pendingDeleteHref) {
          row.style.opacity = '0';
          row.style.transform = 'translateX(20px)';
          row.style.transition = 'all 0.3s ease';
          setTimeout(() => row.remove(), 320);
        }
      });
      pendingDeleteHref = null;
    }
  });

  overlay.addEventListener('click', e => {
    if (e.target === overlay) {
      overlay.classList.remove('open');
      pendingDeleteHref = null;
    }
  });
}

/*  Admin table search filter  */
function initTableFilter() {
  const searchInput = $('tableSearch');
  const statusFilter = $('statusFilter');
  const subjectFilter = $('subjectFilter');
  const rows = $$('.filterable-row');
  if (!searchInput && !statusFilter && !subjectFilter) return;

  function filter() {
    const q       = (searchInput?.value || '').toLowerCase();
    const status  = statusFilter?.value  || '';
    const subject = subjectFilter?.value || '';

    rows.forEach(row => {
      const text    = row.textContent.toLowerCase();
      const rowSt   = row.dataset.status  || '';
      const rowSubj = row.dataset.subject || '';

      const matchQ = !q       || text.includes(q);
      const matchSt = !status  || rowSt === status;
      const matchSubj = !subject || rowSubj === subject;

      row.style.display = (matchQ && matchSt && matchSubj) ? '' : 'none';
    });

    /* Empty state */
    const emptyRow = $('tableEmpty');
    if (emptyRow) {
      const visible = [...rows].filter(r => r.style.display !== 'none').length;
      emptyRow.style.display = visible === 0 ? '' : 'none';
    }
  }

  searchInput?.addEventListener('input', filter);
  statusFilter?.addEventListener('change', filter);
  subjectFilter?.addEventListener('change', filter);
}

/* ── Inline grade save (demo) ── */
function initGradeSave() {
  $$('.grade-save-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const row   = btn.closest('tr');
      const input = row?.querySelector('.grade-input');
      if (!input) return;
      const grade = input.value.trim();
      if (!grade) { showAdminToast('Nhập điểm trước!', 'error'); return; }

      /* Update badge in row */
      const statusCell = row.querySelector('.status-cell');
      if (statusCell) {
        statusCell.innerHTML = `<span class="status-badge status-graded">★ Đã chấm</span>`;
      }

      showAdminToast(`Đã lưu điểm: ${grade}`, 'success');
      input.value = grade;
    });
  });
}

/* ── Reply modal ── */
function initReplyModal() {
  const modal    = $('replyModal');
  const closeBtn = $('replyClose');
  const sendBtn  = $('replySend');
  if (!modal) return;

  $$('[data-reply-id]').forEach(btn => {
    btn.addEventListener('click', () => {
      modal.classList.add('open');
      const nameEl = $('replyTargetName');
      if (nameEl) nameEl.textContent = btn.dataset.replyName || '';
    });
  });

  closeBtn?.addEventListener('click', () => modal.classList.remove('open'));
  modal.addEventListener('click', e => { if (e.target === modal) modal.classList.remove('open'); });

  sendBtn?.addEventListener('click', () => {
    const text = $('replyText')?.value.trim();
    if (!text) { showAdminToast('Nhập nội dung phản hồi!', 'error'); return; }
    showAdminToast('Đã gửi phản hồi thành công.', 'success');
    modal.classList.remove('open');
    if ($('replyText')) $('replyText').value = '';

    /* Update status badge in table (demo) */
    const activeRow = document.querySelector('[data-reply-id].active-reply');
    if (activeRow) {
      const badge = activeRow.closest('tr')?.querySelector('.status-cell');
      if (badge) badge.innerHTML = `<span class="status-badge status-in_progress">⟳ Đang xử lý</span>`;
    }
  });
}

/* ── Status update select ── */
function initStatusSelect() {
  $$('.status-select').forEach(sel => {
    sel.addEventListener('change', () => {
      showAdminToast('Đã cập nhật trạng thái.', 'success');
    });
  });
}

/* ── Grade form (detail page) ── */
function initGradeForm() {
  const form = $('gradeForm');
  if (!form) return;
  form.addEventListener('submit', e => {
    e.preventDefault();
    showAdminToast('Đã lưu điểm và nhận xét!', 'success');
  });
}

/* ── Admin login form ── */
function initAdminLogin() {
  const form = $('adminLoginForm');
  if (!form) return;

  if (form.method && form.method.toLowerCase() === 'post') {
    return;
  }

  form.addEventListener('submit', e => {
    e.preventDefault();
    const err  = $('adminLoginError');
    if (err) {
      err.style.display = 'flex';
      err.textContent = 'Static admin login is disabled. Use the PHP login page.';
    }
  });
}

/* ── Add Assignment modal (admin) ── */
function initAddAssignment() {
  const modal     = $('addAssignmentModal');
  const openBtn   = $('openAddAssignment');
  const closeBtn  = $('addAssignmentClose');
  const form      = $('addAssignmentForm');
  if (!modal || !openBtn) return;

  openBtn.addEventListener('click', () => modal.classList.add('open'));
  closeBtn?.addEventListener('click', () => modal.classList.remove('open'));
  modal.addEventListener('click', e => { if (e.target === modal) modal.classList.remove('open'); });

  const STUDENT_MAP = {
    'HS001': { name: 'Nguyễn Thế Hoàng Long', initials: 'HL', cls: '12A1' },
    'HS002': { name: 'Phạm Hoàng Minh',       initials: 'MP', cls: '12A1', color: 'linear-gradient(135deg,#10b981,#059669)' },
    'HS003': { name: 'Lê Thị Thùy',           initials: 'TL', cls: '12A2', color: 'linear-gradient(135deg,#f59e0b,#d97706)' },
  };

  const STATUS_LABEL = {
    submitted: '✓ Đã nộp',  graded: '★ Đã chấm',
    late:      '⚠ Trễ hạn', draft:  '○ Nháp',
  };
  const STATUS_CSS = {
    submitted: 'status-submitted', graded: 'status-graded',
    late:      'status-late',      draft:  'status-draft',
  };

  form?.addEventListener('submit', e => {
    e.preventDefault();
    const title    = $('addTitle')?.value.trim();
    const subject  = $('addSubject')?.value;
    const studentId = $('addStudent')?.value;
    const fileName = $('addFileName')?.value.trim();
    const status   = $('addStatus')?.value || 'submitted';
    const grade    = $('addGrade')?.value.trim();

    if (!title || !subject || !studentId || !fileName) {
      showAdminToast('Vui lòng điền đầy đủ thông tin bắt buộc.', 'error');
      return;
    }

    const st = STUDENT_MAP[studentId] || { name: studentId, initials: 'HS', cls: '' };
    const tbody = document.querySelector('.admin-table tbody');
    const rowCount = tbody ? tbody.querySelectorAll('.filterable-row').length + 1 : 1;
    const ext = fileName.split('.').pop().toUpperCase();
    const today = new Date().toLocaleDateString('vi-VN');

    const row = document.createElement('tr');
    row.className = 'filterable-row';
    row.dataset.status  = status;
    row.dataset.subject = subject;
    row.innerHTML = `
      <td style="color:#78716c;font-size:13px">${rowCount}</td>
      <td>
        <div class="student-cell">
          <div class="student-avatar" style="${st.color ? 'background:' + st.color : ''}">${escapeAdminHtml(st.initials)}</div>
          <div class="student-info">
            <div class="student-name">${escapeAdminHtml(st.name)}</div>
            <div class="student-id">${escapeAdminHtml(studentId)} · ${escapeAdminHtml(st.cls)}</div>
          </div>
        </div>
      </td>
      <td>${escapeAdminHtml(title)}</td>
      <td><span class="status-badge" style="background:#ede9fe;color:#7c3aed">${escapeAdminHtml(subject)}</span></td>
      <td style="font-size:13px">📎 ${escapeAdminHtml(ext)}</td>
      <td class="status-cell"><span class="status-badge ${STATUS_CSS[status]}">${STATUS_LABEL[status]}</span></td>
      <td>
        <div class="grade-form">
          <input class="grade-input" type="text" value="${escapeAdminHtml(grade)}" placeholder="—" />
          <button class="grade-save-btn">Lưu</button>
        </div>
      </td>
      <td style="color:#78716c;font-size:13px;white-space:nowrap">${today}</td>
      <td>
        <div class="table-actions">
          <a href="assignment-view.html" class="action-btn view" title="Xem">👁</a>
          <a href="assignment-view.html" class="action-btn edit" title="Chấm điểm">✎</a>
          <button class="action-btn delete" title="Xoá"
                  data-confirm-delete="${escapeAdminHtml(title)}"
                  data-href="/delete/new">🗑</button>
        </div>
      </td>`;

    /* Insert before empty-state row */
    const emptyRow = $('tableEmpty');
    if (tbody && emptyRow) tbody.insertBefore(row, emptyRow);
    else if (tbody) tbody.appendChild(row);

    /* Re-init grade save on new row */
    row.querySelector('.grade-save-btn')?.addEventListener('click', function() {
      const inp = this.closest('tr')?.querySelector('.grade-input');
      if (!inp?.value.trim()) { showAdminToast('Nhập điểm trước!', 'error'); return; }
      this.closest('tr')?.querySelector('.status-cell')?.replaceChildren(
        Object.assign(document.createElement('span'), {
          className: 'status-badge status-graded',
          textContent: '★ Đã chấm',
        })
      );
      showAdminToast('Đã lưu điểm: ' + inp.value.trim(), 'success');
    });

    /* Re-init delete on new row */
    row.querySelector('[data-confirm-delete]')?.addEventListener('click', e => {
      e.preventDefault();
      pendingDeleteHref = '/delete/new';
      $('confirmOverlay')?.classList.add('open');
      const lbl = $('confirmItemLabel');
      if (lbl) lbl.textContent = title;
    });

    form.reset();
    modal.classList.remove('open');
    showAdminToast('Đã thêm bài tập thành công!', 'success');
  });
}

/* ── Student list (reads from localStorage set by register form) ── */
function escapeAdminHtml(str) {
  if (str === null || str === undefined) return '';
  const d = document.createElement('div');
  d.textContent = String(str);
  return d.innerHTML;
}

function initStudentsList() {
  const tbody = $('studentsTableBody');
  if (!tbody) return;

  const AH_USERS_KEY = 'ah_users';
  const DEFAULT_USERS = [
    { id: 1, fullName: 'Nguyễn Thế Hoàng Long', studentId: 'HS001', class: '12A1',
      email: 'long0410@school.edu.vn', registeredAt: '05/01/2025', submissions: 4 },
    { id: 2, fullName: 'Phạm Hoàng Minh', studentId: 'HS002', class: '12A1',
      email: 'minhJen@school.edu.vn', registeredAt: '07/01/2025', submissions: 2 },
    { id: 3, fullName: 'Lê Thị Thùy', studentId: 'HS003', class: '12A2',
      email: 'thuy1107@school.edu.vn', registeredAt: '08/01/2025', submissions: 2 },
  ];

  let users = DEFAULT_USERS;
  try {
    const raw = localStorage.getItem(AH_USERS_KEY);
    if (raw) users = JSON.parse(raw);
  } catch (e) {}

  /* Seed localStorage with defaults if empty */
  if (!localStorage.getItem(AH_USERS_KEY)) {
    localStorage.setItem(AH_USERS_KEY, JSON.stringify(DEFAULT_USERS));
  }

  /* Update stat cards */
  const active   = users.filter(u => (u.submissions || 0) > 0).length;
  const inactive = users.filter(u => (u.submissions || 0) === 0).length;
  const setV = (id, v) => { const el = $(id); if (el) el.textContent = v; };
  setV('statStudentTotal',    users.length);
  setV('statStudentActive',   active);
  setV('statStudentInactive', inactive);

  const AVATAR_COLORS = [
    'linear-gradient(135deg,#4f46e5,#7c3aed)',
    'linear-gradient(135deg,#10b981,#059669)',
    'linear-gradient(135deg,#f59e0b,#d97706)',
    'linear-gradient(135deg,#ec4899,#db2777)',
    'linear-gradient(135deg,#06b6d4,#0891b2)',
    'linear-gradient(135deg,#8b5cf6,#7c3aed)',
  ];

  const CLASS_STYLE = {
    '12A1': 'background:#ede9fe;color:#5b21b6',
    '12A2': 'background:#dbeafe;color:#1d4ed8',
    '12A3': 'background:#dcfce7;color:#166534',
    '11B1': 'background:#fce7f3;color:#9d174d',
    '11B2': 'background:#ecfeff;color:#164e63',
  };

  function initials(name) {
    return (name || '').split(' ').filter(Boolean).slice(-2).map(w => w[0].toUpperCase()).join('');
  }

  tbody.innerHTML = users.map((u, i) => {
    const ini    = initials(u.fullName);
    const color  = AVATAR_COLORS[i % AVATAR_COLORS.length];
    const sub    = u.submissions || 0;
    const barPct = Math.min(sub * 20, 100);
    const barClr = sub === 0 ? '#dc2626' : '#4f46e5';
    const clsSt  = CLASS_STYLE[u.class] || 'background:#f5f3ef;color:#78716c';

    return `
      <tr class="filterable-row" data-subject="${escapeAdminHtml(u.class)}">
        <td style="color:#78716c;font-size:13px">${i + 1}</td>
        <td>
          <div class="student-cell">
            <div class="student-avatar" style="background:${color}">${ini}</div>
            <div class="student-info">
              <div class="student-name">${escapeAdminHtml(u.fullName)}</div>
              <div class="student-id">${escapeAdminHtml(u.email)}</div>
            </div>
          </div>
        </td>
        <td><code style="background:#f5f3ef;padding:2px 8px;border-radius:6px;font-size:12px">${escapeAdminHtml(u.studentId || '—')}</code></td>
        <td><span class="status-badge" style="${clsSt}">${escapeAdminHtml(u.class || '—')}</span></td>
        <td style="font-size:13px;color:#78716c">${escapeAdminHtml(u.email)}</td>
        <td>
          <div style="display:flex;align-items:center;gap:6px">
            <span style="font-family:'Nunito',sans-serif;font-weight:700">${sub}</span>
            <div style="flex:1;max-width:80px;background:#e8e5de;border-radius:4px;height:6px">
              <div style="width:${barPct}%;background:${barClr};height:6px;border-radius:4px"></div>
            </div>
            ${sub === 0 ? '<span style="font-size:11px;color:#dc2626">Chưa nộp</span>' : ''}
          </div>
        </td>
        <td style="font-size:13px;color:#78716c;white-space:nowrap">${escapeAdminHtml(u.registeredAt || '—')}</td>
        <td>
          <div class="table-actions">
            <a href="#" class="action-btn view" title="Xem hồ sơ">👁</a>
            <button class="action-btn delete" title="Xoá tài khoản"
                    data-confirm-delete="${escapeAdminHtml(u.fullName)}"
                    data-href="/student/delete/${u.id}">🗑</button>
          </div>
        </td>
      </tr>`;
  }).join('');

  /* Re-init interactive features after DOM injection */
  initConfirmDelete();
  initTableFilter();
}

/* ── Chart (dashboard stats sparkline – CSS only, no library) ── */
function initDashboardCharts() {
  /* Simple bar chart via inline CSS — no external library */
  const bars = $$('.mini-bar');
  bars.forEach(bar => {
    const pct = bar.dataset.pct || '50';
    bar.style.setProperty('--pct', pct + '%');
  });
}

/* ── Init ── */
document.addEventListener('DOMContentLoaded', () => {
  initSidebar();
  initAddAssignment();
  initStudentsList(); /* must run before initConfirmDelete/initTableFilter on students page */
  initConfirmDelete();
  initTableFilter();
  initGradeSave();
  initReplyModal();
  initStatusSelect();
  initGradeForm();
  initAdminLogin();
  initDashboardCharts();
});
