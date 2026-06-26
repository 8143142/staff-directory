// Мгновенное прикрепление файла (до сохранения формы)
function escapeHtml(s) {
    return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function showPendingFile(input) {
    if (!input?.files?.[0]) return;
    const file = input.files[0];
    const field = input.closest('.doc-upload-field') || input.closest('.diploma-edu-block') || input.closest('.form-group');
    if (!field) return;
    let list = field.querySelector('.doc-attachments-list');
    if (!list) {
        list = document.createElement('div');
        list.className = 'doc-attachments-list';
        input.closest('.upload-group')?.before(list);
    }
    let pending = list.querySelector('.doc-pending');
    if (!pending) {
        pending = document.createElement('div');
        pending.className = 'doc-pending diploma-existing';
        list.appendChild(pending);
    }
    const docLabel = input.dataset.docLabel || 'Документ';
    pending.innerHTML =
        '<span class="diploma-existing-label">' + escapeHtml(docLabel) + '</span>' +
        '<span class="doc-pending-name">' + escapeHtml(file.name) + '</span>' +
        '<button type="button" class="btn btn-sm btn-danger doc-pending-clear" title="Убрать">×</button>';
    input.closest('.upload-group')?.classList.add('has-pending');
}

function clearPendingFile(input) {
    if (!input) return;
    input.value = '';
    const field = input.closest('.doc-upload-field') || input.closest('.diploma-edu-block') || input.closest('.form-group');
    field?.querySelector('.doc-pending')?.remove();
    input.closest('.upload-group')?.classList.remove('has-pending');
}

function wireUploadRow(uploadGroup) {
    if (!uploadGroup || uploadGroup.dataset.wired) return;
    uploadGroup.dataset.wired = '1';
    const input = uploadGroup.querySelector('.file-input-hidden, .doc-file-input, .doc-diploma-input');
    const pickLabel = uploadGroup.querySelector('.btn-pick-file');
    const cam = uploadGroup.querySelector('.camera-input');
    if (input && pickLabel && !pickLabel.getAttribute('for')) {
        if (!input.id) input.id = 'file_' + Date.now() + '_' + Math.random().toString(36).slice(2, 7);
        pickLabel.setAttribute('for', input.id);
    }
    if (input && cam && !cam.dataset.target) {
        cam.dataset.target = input.id;
    }
}

document.getElementById('employeeForm')?.querySelectorAll('.upload-group').forEach(wireUploadRow);

document.getElementById('employeeForm')?.addEventListener('change', (e) => {
    const t = e.target;
    if (t.matches('.file-input-hidden, .doc-file-input, .doc-diploma-input')) {
        showPendingFile(t);
    }
});

document.getElementById('employeeForm')?.addEventListener('click', (e) => {
    const clearBtn = e.target.closest('.doc-pending-clear');
    if (!clearBtn) return;
    const pending = clearBtn.closest('.doc-pending');
    const field = pending?.closest('.doc-upload-field, .diploma-edu-block, .form-group');
    const input = field?.querySelector('.file-input-hidden, .doc-file-input, .doc-diploma-input');
    clearPendingFile(input);
});

function empAdditionalUploadHtml(idx) {
    return `<div class="form-group"><label>Файл</label>
        <div class="doc-upload-field">
            <div class="doc-attachments-list"></div>
            <div class="upload-group">
                <input type="file" class="file-input-hidden doc-file-input" name="emp_${idx}_additional[]" accept="image/*,application/pdf,.pdf" data-doc-label="Доп. документ">
                <div class="upload-buttons">
                    <label class="btn btn-file btn-pick-file">📁 Файл</label>
                    <label class="btn btn-camera">📷 Камера<input type="file" accept="image/*" capture="environment" class="camera-input" hidden></label>
                </div>
            </div>
        </div></div>`;
}

function confirmDelete(id) {
    if (confirm('Удалить сотрудника? Это действие нельзя отменить.')) {
        document.getElementById('deleteId').value = id;
        document.getElementById('deleteForm').submit();
    }
}

// Живой поиск
const searchInput = document.querySelector('.search-input');
const filterForm  = document.getElementById('filterForm');
let searchTimer;
if (searchInput && filterForm) {
    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => filterForm.submit(), 600);
    });
}

// Зарплата и статус — по карточкам ТОО
function calcEmploymentSalary(card) {
    if (!card) return;
    const sum = ['emp-salary-2', 'emp-salary-premium', 'emp-salary-extra']
        .reduce((t, cls) => t + (parseFloat(card.querySelector('.' + cls)?.value) || 0), 0);
    const el = card.querySelector('.emp-salary-total');
    if (el) el.value = sum ? sum.toLocaleString('ru-RU') : '';
}

function toggleEmploymentStatus(card) {
    if (!card) return;
    const status = card.querySelector('.employment-status-select')?.value;
    const list = document.getElementById('employmentsList');
    const labels = list?.dataset.statusLabels ? JSON.parse(list.dataset.statusLabels) : {};
    const badge = card.querySelector('.employment-status-badge');
    if (badge && status) {
        badge.textContent = labels[status] || status;
        badge.className = 'badge badge-' + status + ' employment-status-badge';
    }
    card.querySelectorAll('.employment-dismissal-only').forEach(el => {
        el.classList.toggle('is-visible', status === 'dismissed');
    });
    card.querySelectorAll('.employment-vacation-only').forEach(el => {
        el.classList.toggle('is-visible', status === 'on_leave');
    });
}

function reindexEmployments() {
    const list = document.getElementById('employmentsList');
    if (!list) return;
    list.querySelectorAll('.employment-card').forEach((card, idx) => {
        card.dataset.empIndex = String(idx);
        card.querySelectorAll('[name]').forEach(el => {
            const n = el.name;
            if (n.startsWith('employments[')) {
                el.name = n.replace(/employments\[\d+\]/g, `employments[${idx}]`);
            } else if (n.startsWith('emp_additional_label[')) {
                el.name = `emp_additional_label[${idx}][]`;
            } else if (n.startsWith('emp_')) {
                el.name = n.replace(/^emp_\d+_/, `emp_${idx}_`);
            }
        });
        card.querySelectorAll('.doc-file-input, .file-input-hidden').forEach(input => {
            if (!input.name.startsWith('emp_')) return;
            const baseId = 'file_' + input.name.replace(/[\[\]]/g, '_');
            input.id = baseId;
            const group = input.closest('.upload-group');
            group?.querySelector('.btn-pick-file')?.setAttribute('for', baseId);
            const cam = group?.querySelector('.camera-input');
            if (cam) cam.dataset.target = baseId;
        });
        card.querySelectorAll('.upload-group').forEach(wireUploadRow);
        card.querySelector('.btn-add-emp-doc')?.setAttribute('data-emp-idx', String(idx));
        card.querySelector('.employment-additional-docs')?.setAttribute('data-emp-idx', String(idx));
    });
}

const employmentsList = document.getElementById('employmentsList');
if (employmentsList) {
    employmentsList.querySelectorAll('.employment-card').forEach(card => {
        toggleEmploymentStatus(card);
        calcEmploymentSalary(card);
    });

    employmentsList.addEventListener('input', (e) => {
        const card = e.target.closest('.employment-card');
        if (!card) return;
        if (e.target.classList.contains('employment-too-input')) {
            const title = card.querySelector('.employment-card-title');
            if (title) title.textContent = e.target.value.trim() || 'Новое ТОО';
        }
        if (e.target.matches('.emp-salary-2, .emp-salary-premium, .emp-salary-extra')) {
            calcEmploymentSalary(card);
        }
        if (e.target.matches('[name*="[hire_date]"], [name*="[dismissal_date]"]')) {
            updateNsKuzetTenurePreview();
        }
    });

    employmentsList.addEventListener('change', (e) => {
        const card = e.target.closest('.employment-card');
        if (card && e.target.classList.contains('employment-status-select')) {
            toggleEmploymentStatus(card);
            updateNsKuzetTenurePreview();
        }
        if (card && e.target.classList.contains('bonus-doc-type-select')) {
            const note = card.querySelector('.bonus-other-note');
            if (note) {
                note.style.display = e.target.value === 'other' ? '' : 'none';
            }
        }
        if (e.target.matches('[name*="[hire_date]"], [name*="[dismissal_date]"]')) {
            updateNsKuzetTenurePreview();
        }
    });

    employmentsList.addEventListener('click', (e) => {
        const removeBtn = e.target.closest('.employment-remove');
        if (removeBtn) {
            const cards = employmentsList.querySelectorAll('.employment-card');
            if (cards.length <= 1) {
                alert('Должна остаться хотя бы одна запись ТОО');
                return;
            }
            removeBtn.closest('.employment-card')?.remove();
            reindexEmployments();
            updateNsKuzetTenurePreview();
            return;
        }
        const addDocBtn = e.target.closest('.btn-add-emp-doc');
        if (addDocBtn) {
            const idx = addDocBtn.dataset.empIdx;
            const wrap = addDocBtn.previousElementSibling;
            if (!wrap || idx === undefined) return;
            const row = document.createElement('div');
            row.className = 'form-row additional-doc-row';
            row.innerHTML = `
                <div class="form-group"><label>Название</label>
                    <input type="text" name="emp_additional_label[${idx}][]" placeholder="Доплата, перевод..."></div>
                ${empAdditionalUploadHtml(idx)}`;
            wrap.appendChild(row);
            row.querySelectorAll('.upload-group').forEach(wireUploadRow);
        }
    });
}

document.getElementById('employeeForm')?.addEventListener('submit', () => {
    reindexEmployments();
});

document.getElementById('addEmployment')?.addEventListener('click', () => {
    const list = document.getElementById('employmentsList');
    if (!list) return;
    const cards = list.querySelectorAll('.employment-card');
    if (!cards.length) return;
    const clone = cards[cards.length - 1].cloneNode(true);
    const title = clone.querySelector('.employment-card-title');
    if (title) title.textContent = 'Новое ТОО';
    clone.querySelectorAll('input, textarea, select').forEach(el => {
        if (el.type === 'hidden' && el.name.includes('[id]')) {
            el.value = '';
            return;
        }
        if (el.tagName === 'SELECT') {
            el.selectedIndex = 0;
        } else if (el.type === 'checkbox') {
            el.checked = false;
        } else if (el.type !== 'file') {
            el.value = '';
        } else {
            el.value = '';
        }
    });
    clone.querySelectorAll('.doc-existing, .doc-pending').forEach(el => el.remove());
    clone.querySelectorAll('.upload-group').forEach(g => {
        g.classList.remove('has-pending');
        delete g.dataset.wired;
    });
    const badge = clone.querySelector('.employment-status-badge');
    if (badge) {
        badge.textContent = 'Работает';
        badge.className = 'badge badge-active employment-status-badge';
    }
    list.appendChild(clone);
    reindexEmployments();
    clone.querySelectorAll('.upload-group').forEach(wireUploadRow);
    toggleEmploymentStatus(clone);
    calcEmploymentSalary(clone);
    updateNsKuzetTenurePreview();
});

// Права / авто — условные поля
function toggleLicenseFields() {
    const show = document.getElementById('hasLicenseSelect')?.value === 'yes';
    document.getElementById('licenseCategoryWrap')?.classList.toggle('is-visible', show);
}
document.getElementById('hasLicenseSelect')?.addEventListener('change', toggleLicenseFields);
toggleLicenseFields();

function toggleCarFields() {
    const show = document.getElementById('hasCarSelect')?.value === 'yes';
    document.getElementById('carFuelWrap')?.classList.toggle('is-visible', show);
}
document.getElementById('hasCarSelect')?.addEventListener('change', toggleCarFields);
toggleCarFields();

// Дети — поле "другое"
function toggleChildrenOther() {
    const val = document.getElementById('childrenCount')?.value;
    const wrap = document.getElementById('childrenOtherWrap');
    if (wrap) wrap.classList.toggle('is-visible', val === 'other');
}
document.getElementById('childrenCount')?.addEventListener('change', toggleChildrenOther);
toggleChildrenOther();

// Родственники
document.getElementById('addRelative')?.addEventListener('click', () => {
    const tpl = document.getElementById('relativeTemplate');
    if (tpl) document.getElementById('relativesList')?.appendChild(tpl.content.cloneNode(true));
});

// Дипломы — полный блок полей на каждый диплом
function reindexDiplomaBlocks() {
    const list = document.getElementById('diplomaDocs');
    if (!list) return;
    list.querySelectorAll('.diploma-edu-block').forEach((block, idx) => {
        block.dataset.eduIndex = String(idx);
        block.querySelectorAll('[name]').forEach(el => {
            const n = el.name;
            if (n.startsWith('educations[')) {
                el.name = n.replace(/educations\[\d+\]/, `educations[${idx}]`);
            }
        });
        const head = block.querySelector('.diploma-edu-head .sub-heading');
        if (head && idx > 0) {
            head.textContent = 'Диплом ' + (idx + 1);
        }
        const input = block.querySelector('.doc-diploma-input');
        if (input) {
            const id = 'file_diploma_' + idx;
            input.id = id;
            block.querySelector('.btn-pick-file')?.setAttribute('for', id);
            const cam = block.querySelector('.camera-input');
            if (cam) cam.dataset.target = id;
        }
    });
}

document.getElementById('addDiplomaDoc')?.addEventListener('click', () => {
    const tpl = document.getElementById('diplomaDocTemplate');
    if (!tpl) return;
    const row = tpl.content.cloneNode(true);
    document.getElementById('diplomaDocs')?.appendChild(row);
    reindexDiplomaBlocks();
    document.getElementById('diplomaDocs')?.querySelectorAll('.diploma-edu-block:last-child .upload-group').forEach(wireUploadRow);
});

document.getElementById('diplomaDocs')?.addEventListener('click', (e) => {
    const btn = e.target.closest('.diploma-remove');
    if (!btn) return;
    const block = btn.closest('.diploma-edu-block');
    if (!block || block.dataset.eduIndex === '0') return;
    block.remove();
    reindexDiplomaBlocks();
});

// Доп. документы (личные — если остались на форме)
document.getElementById('addAdditionalDoc')?.addEventListener('click', () => {
    const tpl = document.getElementById('additionalDocTemplate');
    if (tpl) document.getElementById('additionalDocs')?.appendChild(tpl.content.cloneNode(true));
});

// Lightbox для фото
const lightbox = document.getElementById('lightbox');
const lightboxImg = document.getElementById('lightboxImg');
document.querySelectorAll('[data-lightbox]').forEach(el => {
    el.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        const src = el.getAttribute('data-lightbox');
        if (src && lightbox && lightboxImg) {
            lightboxImg.src = src;
            lightbox.classList.add('open');
            document.body.style.overflow = 'hidden';
        }
    });
});
lightbox?.addEventListener('click', () => {
    lightbox.classList.remove('open');
    document.body.style.overflow = '';
});
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') lightbox?.classList.remove('open');
});

// Мобильное меню
(function () {
    const toggle = document.getElementById('navToggle');
    const menu = document.getElementById('headerMenu');
    if (!toggle || !menu) return;

    function closeMenu() {
        document.body.classList.remove('nav-open');
        document.body.style.overflow = '';
        toggle.setAttribute('aria-expanded', 'false');
        toggle.textContent = '☰';
    }

    toggle.addEventListener('click', () => {
        const open = document.body.classList.toggle('nav-open');
        document.body.style.overflow = open ? 'hidden' : '';
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.textContent = open ? '✕' : '☰';
    });

    menu.querySelectorAll('a').forEach((a) => a.addEventListener('click', closeMenu));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeMenu();
    });
    window.matchMedia('(min-width: 769px)').addEventListener('change', (e) => {
        if (e.matches) closeMenu();
    });
})();

// Viewer mode — мобильный список / карточка
(function () {
    const layout = document.getElementById('viewerLayout');
    const backBtn = document.getElementById('viewerMobileBack');
    if (!layout) return;

    const mq = window.matchMedia('(max-width: 768px)');
    const hasDetail = () => new URLSearchParams(location.search).has('id');

    function syncView() {
        if (mq.matches && hasDetail()) {
            layout.classList.add('viewer-show-detail');
        } else {
            layout.classList.remove('viewer-show-detail');
        }
    }
    syncView();
    mq.addEventListener('change', syncView);

    backBtn?.addEventListener('click', () => {
        const params = new URLSearchParams(location.search);
        params.delete('id');
        location.search = params.toString();
    });

    const viewerSearch = document.querySelector('.viewer-search-input');
    if (viewerSearch?.form) {
        let t;
        viewerSearch.addEventListener('input', () => {
            clearTimeout(t);
            t = setTimeout(() => viewerSearch.form.submit(), 500);
        });
    }
})();

const enforcementSelect = document.getElementById('hasEnforcementProceeding');
const enforcementDebtWrap = document.querySelector('.enforcement-debt-wrap');
if (enforcementSelect && enforcementDebtWrap) {
    enforcementSelect.addEventListener('change', () => {
        enforcementDebtWrap.style.display = enforcementSelect.value === 'yes' ? '' : 'none';
    });
}

function ruPlural(n, one, few, many) {
    n = Math.abs(n) % 100;
    const n1 = n % 10;
    if (n > 10 && n < 20) return many;
    if (n1 > 1 && n1 < 5) return few;
    if (n1 === 1) return one;
    return many;
}

function formatTenureDuration(years, months) {
    const parts = [];
    if (years > 0) parts.push(`${years} ${ruPlural(years, 'год', 'года', 'лет')}`);
    if (months > 0 || !parts.length) parts.push(`${months} ${ruPlural(months, 'месяц', 'месяца', 'месяцев')}`);
    return parts.join(' ');
}

function formatDateRu(iso) {
    if (!iso) return '';
    const [y, m, d] = iso.split('-');
    return `${d}.${m}.${y}`;
}

function updateNsKuzetTenurePreview() {
    const el = document.getElementById('nsKuzetTenurePreview');
    const list = document.getElementById('employmentsList');
    if (!el || !list) return;

    const employments = [];
    list.querySelectorAll('.employment-card').forEach(card => {
        employments.push({
            hire_date: card.querySelector('[name*="[hire_date]"]')?.value || '',
            dismissal_date: card.querySelector('[name*="[dismissal_date]"]')?.value || '',
            status: card.querySelector('.employment-status-select')?.value || 'active',
        });
    });

    const starts = employments.map(e => e.hire_date).filter(Boolean).sort();
    if (!starts.length) {
        el.textContent = '— (укажите дату приёма в блоке ТОО)';
        return;
    }

    const fromDate = starts[0];
    const active = employments.some(e => ['active', 'probation', 'on_leave'].includes(e.status));
    let toDate;
    if (active) {
        toDate = new Date().toISOString().slice(0, 10);
    } else {
        const ends = employments.map(e => e.dismissal_date || e.hire_date).filter(Boolean).sort();
        toDate = ends[ends.length - 1] || new Date().toISOString().slice(0, 10);
    }

    const start = new Date(`${fromDate}T00:00:00`);
    const end = new Date(`${toDate}T00:00:00`);
    if (end < start) {
        el.textContent = '— (укажите дату приёма в блоке ТОО)';
        return;
    }

    let years = end.getFullYear() - start.getFullYear();
    let months = end.getMonth() - start.getMonth();
    if (end.getDate() < start.getDate()) months--;
    if (months < 0) {
        years--;
        months += 12;
    }

    el.textContent = `${formatTenureDuration(years, months)} (с ${formatDateRu(fromDate)})`;
}

if (document.getElementById('employmentsList')) {
    updateNsKuzetTenurePreview();
}
