/**
 * OCR + камера: автозаполнение из всех документов формы.
 */
(function () {
    const PDF_MAX_PAGES = 3;
    const PDF_SCALE = 2.5;

    function isImage(file) {
        return /^image\//i.test(file.type) || /\.(jpe?g|png|webp|bmp|gif)$/i.test(file.name);
    }

    function isPdf(file) {
        return file.type === 'application/pdf' || /\.pdf$/i.test(file.name);
    }

    function isOcrSupported(file) {
        return isImage(file) || isPdf(file);
    }

    function mergeData(...objects) {
        return Object.assign({}, ...objects);
    }

    function setInScope(scope, fieldSuffix, value, onlyIfEmpty = false) {
        if (!value || !scope) return false;
        const el = scope.querySelector(`[name$="[${fieldSuffix}]"]`) || scope.querySelector(`[name="${fieldSuffix}"]`);
        if (!el) return false;
        if (onlyIfEmpty && String(el.value || '').trim()) return false;
        el.value = value;
        el.dispatchEvent(new Event('input', { bubbles: true }));
        return true;
    }

    function setIfEmpty(name, value) {
        if (!value) return false;
        const el = document.querySelector(`[name="${name}"]`);
        if (el && !String(el.value || '').trim()) {
            el.value = value;
            el.dispatchEvent(new Event('input', { bubbles: true }));
            return true;
        }
        return false;
    }

    function setField(name, value) {
        if (!value) return false;
        const el = document.querySelector(`[name="${name}"]`);
        if (!el) return false;
        el.value = value;
        el.dispatchEvent(new Event('input', { bubbles: true }));
        return true;
    }

    function setLabelInRow(fileInput, value) {
        if (!value || !fileInput) return false;
        const row = fileInput.closest('.additional-doc-row, .additional-upload');
        const label = row?.querySelector('input[name="additional_label[]"]');
        if (label && !label.value.trim()) {
            label.value = value;
            return true;
        }
        return false;
    }

    function showOcrStatus(msg, type = 'info') {
        let box = document.getElementById('ocrStatus');
        if (!box) {
            box = document.createElement('div');
            box.id = 'ocrStatus';
            document.getElementById('employeeForm')?.prepend(box);
        }
        box.className = 'alert alert-' + (type === 'error' ? 'error' : type === 'success' ? 'success' : 'info');
        box.textContent = msg;
        box.style.display = 'block';
    }

    function setupPdfJs() {
        if (typeof pdfjsLib !== 'undefined') {
            pdfjsLib.GlobalWorkerOptions.workerSrc =
                'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
        }
    }

    function extractDates(text) {
        const dates = [];
        for (const m of text.matchAll(/\b(\d{2})[.\-/](\d{2})[.\-/](\d{4})\b/g)) {
            dates.push(`${m[3]}-${m[2]}-${m[1]}`);
        }
        for (const m of text.matchAll(/\b(\d{4})[.\-/](\d{2})[.\-/](\d{2})\b/g)) {
            dates.push(`${m[1]}-${m[2]}-${m[3]}`);
        }
        return dates;
    }

    /** Дата выдачи с оборота: первая дата из диапазона 06.05.2019-15.09.2029 */
    function extractIdIssueDate(text) {
        const range = text.match(
            /(\d{2})[.\-/](\d{2})[.\-/](\d{4})\s*[-–—‑]\s*(\d{2})[.\-/](\d{2})[.\-/](\d{4})/
        );
        if (range) return `${range[3]}-${range[2]}-${range[1]}`;

        const spaced = text.match(
            /(\d{2})[.\-/](\d{2})[.\-/](\d{4})\s+(\d{2})[.\-/](\d{2})[.\-/](\d{4})/
        );
        if (spaced) return `${spaced[3]}-${spaced[2]}-${spaced[1]}`;

        const labeled = text.match(
            /(?:выдан|берген|выдачи|берілген|берілді|date of issue)[^\d]{0,50}(\d{2})[.\-/](\d{2})[.\-/](\d{4})/i
        );
        if (labeled) return `${labeled[3]}-${labeled[2]}-${labeled[1]}`;

        for (const m of text.matchAll(/\b(\d{2})[.\-/](\d{2})[.\-/](\d{4})\b/g)) {
            const before = text.slice(Math.max(0, m.index - 55), m.index).toLowerCase();
            if (/родил|birth|туылған|туған|рождения|date of birth/.test(before)) continue;
            const tail = text.slice(m.index, m.index + 22);
            if (/^\d{2}[.\-/]\d{2}[.\-/]\d{4}\s*[-–—‑]/.test(tail)) {
                return `${m[3]}-${m[2]}-${m[1]}`;
            }
        }
        return null;
    }

    function extractDocNumber(text, keywords) {
        const pattern = new RegExp(
            '(?:' + keywords.join('|') + ')[^\\d№]{0,25}(?:№|N[o°]?\\.?|№)\\s*([A-Za-zА-ЯЁа-яё0-9\\-\\/]+)',
            'i'
        );
        const m = text.match(pattern);
        return m ? m[1].trim() : null;
    }

    function parseIdFromFilename(filename) {
        // ИИН в имени файла eGov (12 цифр) — не путать с номером удостоверения (9 цифр)
        const data = {};
        const base = filename.replace(/\.[^.]+$/, '');
        const twelve = base.match(/(?<!\d)(\d{12})(?!\d)/);
        const nine = base.match(/(?<!\d)(\d{9})(?!\d)/);
        if (nine && (!twelve || nine[1] !== twelve[1].slice(0, 9))) {
            data.id_number = nine[1];
        } else if (nine && twelve && nine[1] === twelve[1].slice(0, 9)) {
            // 9 цифр — начало ИИН, не номер удостоверения
        } else if (nine) {
            data.id_number = nine[1];
        }
        return data;
    }

    function parseIdCardFront(text) {
        const data = parseFio(text);
        const birth = text.match(/(?:родился|родилась|туған|туылған|Date of birth|дата рождения)[^\d]{0,40}(\d{2})[.\-/](\d{2})[.\-/](\d{4})/i);
        if (birth) data.birth_date = `${birth[3]}-${birth[2]}-${birth[1]}`;
        return data;
    }

    /** Оборотная сторона: № 9 цифр, кем выдано, дата выдачи */
    function parseIdCardBack(text) {
        const raw = text;
        const t = text.replace(/\s+/g, ' ');
        const data = {};

        const numLabeled = raw.match(/(?:№|N[o°]?\.?|номер|нөмір|No)[:\s]*(\d{9})/i);
        if (numLabeled) {
            data.id_number = numLabeled[1];
        } else {
            const nines = [...raw.matchAll(/(?<!\d)(\d{9})(?!\d)/g)].map(m => m[1]);
            const twelves = new Set([...raw.matchAll(/(?<!\d)(\d{12})(?!\d)/g)].map(m => m[1]));
            const candidates = nines.filter(n => {
                for (const iin of twelves) {
                    if (iin.startsWith(n) || iin.includes(n)) return false;
                }
                return true;
            });
            if (candidates.length) data.id_number = candidates[candidates.length - 1];
        }

        const issued = t.match(/(?:выдан|берген|issued|орган)[^\n]{0,30}[:\s,]*([А-ЯЁA-ZІҚӨҮҰҢҒ][А-ЯЁа-яёіїқөңғүұA-Za-z\s«»""\-,.]{8,150})/i)
            || t.match(/(Министерство внутренних дел[\s\S]{0,120}?)(?:\d{2}[.\-/]|$)/i)
            || t.match(/(МВД\s*РК[^.\n]{0,100})/i)
            || t.match(/(Ішкі істер министрлігі[^.\n]{0,120})/i)
            || t.match(/(MINISTRY OF INTERNAL AFFAIRS[^.\n]{0,100})/i);
        if (issued) {
            let v = issued[1].replace(/\s+/g, ' ').trim();
            v = v.replace(/\d{2}[.\-/]\d{2}[.\-/]\d{4}.*$/, '').trim();
            data.id_issued_by = v.slice(0, 150);
        }

        const issueDate = extractIdIssueDate(raw);
        if (issueDate) data.id_issued_date = issueDate;

        return data;
    }

    function parseFio(text) {
        const data = {};
        const fio = text.match(/(?:ФИО|Т\.А\.Ә\.|Full name|Аты-жөні)[:\s]+([А-ЯЁ][а-яё]+\s+[А-ЯЁ][а-яё]+(?:\s+[А-ЯЁ][а-яё]+)?)/i);
        if (fio) {
            const p = fio[1].trim().split(/\s+/);
            if (p[0]) data.last_name = p[0];
            if (p[1]) data.first_name = p[1];
            if (p[2]) data.middle_name = p[2];
        }
        return data;
    }

    function parseDiploma(text) {
        const t = text.replace(/\s+/g, ' ');
        const data = {};
        const dip = t.match(/(?:диплом|ДИПЛОМ|diploma)[^\d]*(?:№|N[o°]?\.?|No\.?)\s*([A-ZА-ЯЁ0-9][\wА-ЯЁа-яё\-\/\.]{2,30})/i)
            || t.match(/(?:регистрационн(?:ый|ого)\s+)?(?:№|N[o°]?\.?)\s*([A-ZА-ЯЁ0-9][\wА-ЯЁа-яё\-\/\.]{2,30})/i);
        if (dip) data.diploma_number = dip[1].trim();

        const uniPatterns = [
            /(?:высшее учебное заведение|учебное заведение|ВУЗ)[:\s]+([^.;]{5,120})/i,
            /([«""][^»""]{5,80}[»""]\s*(?:университет|институт|академия|колледж))/i,
            /([А-ЯЁA-Z][А-ЯЁа-яёA-Za-z\-\s]{5,100}(?:университет|институт|академия|колледж|University|Institute))/i,
        ];
        for (const re of uniPatterns) {
            const m = t.match(re);
            if (m) {
                data.edu_university = m[1].replace(/\s+/g, ' ').trim();
                break;
            }
        }

        const spec = t.match(/(?:специальност[ьи]|мамандық|specialty|по специальности)[:\s]+([А-ЯЁа-яёA-Za-z0-9\-\s,\.«»""]{3,120})/i)
            || t.match(/(?:присвоена квалификация|квалификаци[ия] по специальности)[:\s]+([А-ЯЁа-яёA-Za-z0-9\-\s]{3,80})/i);
        if (spec) {
            data.edu_specialty = spec[1].split(/квалификац|с присвоением/i)[0].replace(/\s+/g, ' ').trim();
        }

        const qual = t.match(/(?:квалификац[ия]|білім дәрежесі|degree)[:\s]+([А-ЯЁа-яёA-Za-z0-9\-\s]{3,80})/i)
            || t.match(/(?:присвоена квалификация)[:\s]+([А-ЯЁа-яёA-Za-z0-9\-\s]{3,80})/i);
        if (qual) data.edu_qualification = qual[1].replace(/\s+/g, ' ').trim();

        const yearRange = t.match(/\b((19|20)\d{2})\s*[-–—]\s*((19|20)\d{2})\b/);
        if (yearRange) {
            data.edu_start_year = yearRange[1];
            data.edu_end_year = yearRange[3];
        } else {
            const years = [...t.matchAll(/\b(19|20)\d{2}\b/g)].map(m => m[0]);
            if (years.length >= 2) {
                data.edu_start_year = years[years.length - 2];
                data.edu_end_year = years[years.length - 1];
            } else if (years.length === 1) {
                data.edu_end_year = years[0];
            }
        }
        return mergeData(data, parseFio(text));
    }

    function parseLaborContract(text) {
        const data = {};
        const num = extractDocNumber(text, ['договор', 'трудов', 'contract', 'шарт', 'еңбек']);
        if (num) data.contract_number = num;
        const dates = extractDates(text);
        if (dates.length) data.contract_date = dates[0];
        if (dates.length > 1) data.hire_date = dates[0];
        return mergeData(data, parseFio(text));
    }

    function parseMaterialResp(text) {
        const data = {};
        const num = extractDocNumber(text, ['ответственност', 'material', 'материал']);
        if (num) data.material_resp_number = num;
        const dates = extractDates(text);
        if (dates.length) data.material_resp_date = dates[0];
        return data;
    }

    function parseNda(text) {
        const data = {};
        const dates = extractDates(text);
        if (dates.length) data.nda_date = dates[0];
        return data;
    }

    function parseHireOrder(text) {
        const data = {};
        const num = extractDocNumber(text, ['приказ', 'бұйрық', 'order', 'прием', 'приёме', 'қабылдау']);
        if (num) data.hire_order_number = num;
        const dates = extractDates(text);
        if (dates.length) {
            data.hire_order_date = dates[0];
            data.hire_date = dates[0];
        }
        return mergeData(data, parseFio(text));
    }

    function parseHireApplication(text) {
        const data = parseHireOrder(text);
        const dates = extractDates(text);
        if (dates.length && !data.hire_date) data.hire_date = dates[0];
        return mergeData(data, parseFio(text));
    }

    function parseDismissalOrder(text) {
        const data = {};
        const num = extractDocNumber(text, ['приказ', 'бұйрық', 'увольнен', 'босату']);
        if (num) data.dismissal_order_number = num;
        const dates = extractDates(text);
        if (dates.length) {
            data.dismissal_order_date = dates[0];
            data.dismissal_date = dates[0];
        }
        return mergeData(data, parseFio(text));
    }

    function parseDismissalApplication(text) {
        return parseDismissalOrder(text);
    }

    function parseCertificate(text) {
        const dates = extractDates(text);
        const data = {};
        if (dates.length) {
            const note = `Справка от ${dates[0].split('-').reverse().join('.')}`;
            const notes = document.querySelector('[name="notes"]');
            if (notes && !notes.value.includes(note)) {
                data.notes = (notes.value ? notes.value + '\n' : '') + note;
            }
        }
        return data;
    }

    function parseAdditional(text) {
        const t = text.toLowerCase();
        if (/доплат|надбавк|bonus/i.test(t)) return { _label: 'Доплата' };
        if (/перевод|transfer/i.test(t)) return { _label: 'Перевод' };
        if (/соглашен|agreement/i.test(t)) return { _label: 'Доп. соглашение' };
        const num = extractDocNumber(text, ['приказ', 'бұйрық', 'соглашен']);
        if (num) return { _label: 'Приказ №' + num };
        return {};
    }

    function parseByKind(kind, text, filename) {
        let parsed = {};
        if (kind === 'id_card_back') parsed = mergeData(parsed, parseIdFromFilename(filename));
        switch (kind) {
            case 'diploma': return mergeData(parsed, parseDiploma(text));
            case 'id_card': return mergeData(parsed, parseIdCardFront(text));
            case 'id_card_back': return mergeData(parsed, parseIdCardBack(text));
            case 'labor_contract': return mergeData(parsed, parseLaborContract(text));
            case 'material_responsibility': return mergeData(parsed, parseMaterialResp(text));
            case 'nda': return mergeData(parsed, parseNda(text));
            case 'hire_application': return mergeData(parsed, parseHireApplication(text));
            case 'dismissal_application': return mergeData(parsed, parseDismissalApplication(text));
            case 'dismissal_order': return mergeData(parsed, parseDismissalOrder(text));
            case 'criminal_record':
            case 'narc_registry':
            case 'psych_registry': return mergeData(parsed, parseCertificate(text));
            case 'additional_order': return parseAdditional(text);
            default: return parsed;
        }
    }

    async function ocrCanvas(canvas) {
        const { data: { text } } = await Tesseract.recognize(canvas, 'rus+kaz+eng', { logger: () => {} });
        return text;
    }

    async function pageToText(page, pageNum, total) {
        try {
            const tc = await page.getTextContent();
            const pageText = tc.items.map(i => i.str).join(' ').trim();
            if (pageText.length > 40) {
                showOcrStatus(`PDF стр. ${pageNum}/${total}: текст извлечён`, 'info');
                return pageText;
            }
        } catch (_) {}
        showOcrStatus(`PDF стр. ${pageNum}/${total}: OCR скана…`, 'info');
        const viewport = page.getViewport({ scale: PDF_SCALE });
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        canvas.width = viewport.width;
        canvas.height = viewport.height;
        await page.render({ canvasContext: ctx, viewport }).promise;
        return ocrCanvas(canvas);
    }

    async function extractTextFromPdf(file) {
        if (typeof pdfjsLib === 'undefined') throw new Error('PDF.js не загружен. Нужен интернет.');
        setupPdfJs();
        const pdf = await pdfjsLib.getDocument({ data: await file.arrayBuffer() }).promise;
        const pages = Math.min(pdf.numPages, PDF_MAX_PAGES);
        let combined = '';
        for (let p = 1; p <= pages; p++) {
            combined += '\n' + await pageToText(await pdf.getPage(p), p, pages);
        }
        return combined.trim();
    }

    async function extractText(file) {
        if (isImage(file)) {
            const { data: { text } } = await Tesseract.recognize(file, 'rus+kaz+eng', { logger: () => {} });
            return text;
        }
        if (isPdf(file)) return extractTextFromPdf(file);
        throw new Error('Формат не поддерживается');
    }

    function applyParsed(parsed, fileInput, kind) {
        const forceOnBack = new Set(['id_number', 'id_issued_by', 'id_issued_date']);
        const eduFields = new Set(['edu_university', 'edu_specialty', 'edu_qualification', 'diploma_number', 'edu_start_year', 'edu_end_year']);
        const empKinds = new Set(['nda', 'labor_contract', 'material_responsibility', 'hire_application', 'dismissal_application', 'dismissal_order']);
        const eduScope = kind === 'diploma' ? fileInput?.closest('.diploma-edu-block') : null;
        const empScope = empKinds.has(kind) ? fileInput?.closest('.employment-card') : null;
        let filled = 0;
        if (parsed._label && fileInput) {
            if (setLabelInRow(fileInput, parsed._label)) filled++;
            delete parsed._label;
        }
        Object.entries(parsed).forEach(([k, v]) => {
            if (k === '_label') return;
            if (eduScope && eduFields.has(k)) {
                if (setInScope(eduScope, k, v, false)) filled++;
                return;
            }
            if (empScope) {
                if (setInScope(empScope, k, v, false)) filled++;
                return;
            }
            const force = kind === 'id_card_back' && forceOnBack.has(k);
            if (force ? setField(k, v) : setIfEmpty(k, v)) filled++;
            if (k === 'notes') {
                const notes = document.querySelector('[name="notes"]');
                if (notes && v) { notes.value = v; filled++; }
            }
        });
        return filled;
    }

    function previewAvatar(file) {
        const reader = new FileReader();
        reader.onload = (e) => {
            const img = document.querySelector('.avatar-row .avatar-img');
            const wrap = document.querySelector('.avatar-row .avatar');
            if (img) img.src = e.target.result;
            else if (wrap) {
                wrap.innerHTML = `<img class="avatar-img" src="${e.target.result}" alt="">`;
                wrap.classList.add('avatar-clickable');
                wrap.dataset.lightbox = e.target.result;
            }
        };
        reader.readAsDataURL(file);
    }

    function copyFileToInput(file, mainInput) {
        if (!mainInput || !file) return;
        try {
            const dt = new DataTransfer();
            dt.items.add(file);
            mainInput.files = dt.files;
            mainInput.dispatchEvent(new Event('change', { bubbles: true }));
        } catch (_) {}
    }

    async function runOcrWithFile(file, kind, fileInput) {
        if (!file || !isOcrSupported(file)) {
            showOcrStatus('Поддерживаются JPG, PNG, PDF.', 'info');
            return;
        }
        if (typeof Tesseract === 'undefined') {
            showOcrStatus('OCR не загружен. Нужен интернет.', 'error');
            return;
        }

        showOcrStatus(isPdf(file) ? 'Обработка PDF…' : 'Распознавание…', 'info');

        try {
            let parsed = {};
            if (kind === 'id_card_back') parsed = mergeData(parsed, parseIdFromFilename(file.name));

            const text = await extractText(file);
            if (text && text.length > 5) {
                parsed = mergeData(parsed, parseByKind(kind, text, file.name));
            }

            const filled = applyParsed(parsed, fileInput, kind);
            if (filled > 0) {
                showOcrStatus(`Готово! Заполнено полей: ${filled}. Проверьте данные.`, 'success');
            } else if (Object.keys(parsed).length) {
                showOcrStatus('Данные найдены, но поля уже заполнены или не сопоставлены.', 'info');
            } else {
                showOcrStatus('Текст не распознан. Попробуйте чёткое фото или заполните вручную.', 'info');
            }
        } catch (e) {
            console.error(e);
            if (kind === 'id_card_back') {
                const fromName = parseIdFromFilename(file.name);
                const filled = applyParsed(fromName, fileInput, kind);
                if (filled) {
                    showOcrStatus(`Из имени файла заполнено: ${filled} полей.`, 'success');
                    return;
                }
            }
            showOcrStatus('Ошибка: ' + (e.message || e), 'error');
        }
    }

    function runOcr(input, kind) {
        const file = input.files?.[0];
        if (file) runOcrWithFile(file, kind, input);
    }

    function handleCamera(cameraInput) {
        const file = cameraInput.files?.[0];
        if (!file) return;

        let main = null;
        if (cameraInput.dataset.target) {
            main = document.getElementById(cameraInput.dataset.target);
        }
        if (!main) {
            main = cameraInput.closest('.upload-group')?.querySelector('.file-input-hidden, .doc-additional-input');
        }

        copyFileToInput(file, main);

        const kind = cameraInput.dataset.ocrKind;
        if (main?.name === 'avatar') {
            previewAvatar(file);
            showOcrStatus('Фото с камеры добавлено.', 'success');
            return;
        }
        if (kind) runOcrWithFile(file, kind, main);
        cameraInput.value = '';
    }

    function wireAdditionalRow(row) {
        const fileInput = row.querySelector('.file-input-hidden, .doc-additional-input');
        const pickLabel = row.querySelector('.btn-pick-file');
        if (fileInput && pickLabel && !fileInput.id) {
            const id = 'file_add_' + Date.now() + Math.random().toString(36).slice(2, 6);
            fileInput.id = id;
            pickLabel.setAttribute('for', id);
            const cam = row.querySelector('.camera-input');
            if (cam) cam.dataset.target = id;
        }
    }

    function init() {
        setupPdfJs();

        document.addEventListener('change', (e) => {
            const t = e.target;
            if (t.matches('.file-input-hidden[data-ocr-kind]')) {
                runOcr(t, t.dataset.ocrKind);
            }
            if (t.matches('.camera-input')) {
                handleCamera(t);
            }
        });

        const addBtn = document.getElementById('addAdditionalDoc');
        if (addBtn) {
            addBtn.addEventListener('click', () => {
                setTimeout(() => {
                    document.querySelectorAll('#additionalDocs .additional-doc-row').forEach(wireAdditionalRow);
                }, 0);
            });
        }

        document.querySelectorAll('#additionalDocs .additional-doc-row').forEach(wireAdditionalRow);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
