/**
 * Polling & Surveys Plugin - Admin Interface Engine
 */

let gspsQuestionStore = [];
let editingQuestionIdx = -1;
let dragSourceIdx = null;

document.addEventListener('DOMContentLoaded', function () {
    const jsonField = document.getElementById('gsps-questions-json');
    if (jsonField && jsonField.value) {
        try {
            gspsQuestionStore = JSON.parse(jsonField.value);
            gspsRenderQuestionList();
        } catch (e) {
            gspsQuestionStore = [];
        }
    }

    gspsCloseQuestionModal();

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' || e.keyCode === 27) {
            gspsCloseQuestionModal();
        }
    });
});

function gspsCopyCode(el) {
    const text = el.innerText.trim();
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(function () {
            const orig = el.style.background;
            el.style.background = '#bbf7d0';
            setTimeout(() => el.style.background = orig, 600);
        });
    } else {
        const ta = document.createElement('textarea');
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
        const orig = el.style.background;
        el.style.background = '#bbf7d0';
        setTimeout(() => el.style.background = orig, 600);
    }
}

function gspsAddOptionRow() {
    const container = document.getElementById('gsps-poll-options-box');
    if (!container) return;

    const row = document.createElement('div');
    row.className = 'gsps-option-row';
    row.innerHTML = `
        <span class="gsps-drag-handle">&#9776;</span>
        <input type="text" name="options[]" class="gsps-input" placeholder="Option text" required style="flex:1;">
        <button type="button" class="gsps-btn gsps-btn-danger gsps-btn-sm" onclick="gspsRemoveOptionRow(this)">&times;</button>
    `;
    container.appendChild(row);
}

function gspsRemoveOptionRow(btn) {
    const rows = document.querySelectorAll('.gsps-option-row');
    if (rows.length <= 2) {
        alert('Polls require at least two answer options.');
        return;
    }
    btn.closest('.gsps-option-row').remove();
}

function gspsRenderQuestionList() {
    const container = document.getElementById('gsps-questions-container');
    if (!container) return;

    container.innerHTML = '';
    if (gspsQuestionStore.length === 0) {
        container.innerHTML = '<div style="color:#94a3b8;padding:16px;text-align:center;border:1px dashed #cbd5e1;border-radius:6px;font-size:0.9rem;">No questions added yet. Click "+ Add Question" above.</div>';
        return;
    }

    gspsQuestionStore.forEach((q, idx) => {
        const item = document.createElement('div');
        item.className = 'gsps-q-item';
        item.setAttribute('draggable', 'true');
        item.dataset.index = idx;

        item.innerHTML = `
            <div style="display:flex;align-items:center;gap:10px;flex:1;min-width:0;">
                <span class="gsps-drag-handle" title="Drag to reorder">&#9776;</span>
                <div style="flex:1;min-width:0;margin-right:12px;">
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <strong style="color:#0f172a;font-size:0.95rem;">#${idx + 1}. ${escapeHtml(q.text)}</strong>
                        <span class="gsps-badge" style="background:#f1f5f9;color:#475569;border:1px solid #e2e8f0;">${escapeHtml(q.type)}</span>
                        ${q.required ? '<span style="color:#dc2626;font-size:0.8rem;font-weight:700;">* Required</span>' : ''}
                    </div>
                    ${q.help_text ? `<div style="font-size:0.82rem;color:#64748b;margin-top:4px;">${escapeHtml(q.help_text)}</div>` : ''}
                </div>
            </div>
            <div style="display:flex;gap:6px;flex-shrink:0;">
                <button type="button" class="gsps-btn gsps-btn-secondary gsps-btn-sm" onclick="gspsEditQuestion(${idx})">Edit</button>
                <button type="button" class="gsps-btn gsps-btn-danger gsps-btn-sm" onclick="gspsDeleteQuestion(${idx})">&times;</button>
            </div>
        `;

        item.addEventListener('dragstart', function(e) {
            dragSourceIdx = idx;
            e.dataTransfer.effectAllowed = 'move';
            item.classList.add('gsps-dragging');
        });

        item.addEventListener('dragover', function(e) {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            item.classList.add('gsps-drag-over');
        });

        item.addEventListener('dragleave', function() {
            item.classList.remove('gsps-drag-over');
        });

        item.addEventListener('drop', function(e) {
            e.stopPropagation();
            item.classList.remove('gsps-drag-over');
            if (dragSourceIdx !== null && dragSourceIdx !== idx) {
                const movedItem = gspsQuestionStore.splice(dragSourceIdx, 1)[0];
                gspsQuestionStore.splice(idx, 0, movedItem);
                gspsRenderQuestionList();
            }
        });

        item.addEventListener('dragend', function() {
            item.classList.remove('gsps-dragging');
            document.querySelectorAll('.gsps-q-item').forEach(el => el.classList.remove('gsps-drag-over'));
            dragSourceIdx = null;
        });

        container.appendChild(item);
    });

    const jsonField = document.getElementById('gsps-questions-json');
    if (jsonField) {
        jsonField.value = JSON.stringify(gspsQuestionStore);
    }
}

function gspsOpenAddQuestionModal() {
    editingQuestionIdx = -1;
    document.getElementById('gsps-q-modal-title').innerText = 'Add Question';
    document.getElementById('gsps-qtype-select').value = 'radio';
    document.getElementById('gsps-qtext-input').value = '';
    document.getElementById('gsps-qhelp-input').value = '';
    document.getElementById('gsps-qreq-input').checked = false;
    document.getElementById('gsps-qoptions-input').value = '';
    document.getElementById('gsps-qminval-input').value = '';
    document.getElementById('gsps-qmaxval-input').value = '';
    document.getElementById('gsps-qminlen-input').value = '';
    document.getElementById('gsps-qmaxlen-input').value = '';
    document.getElementById('gsps-qscale-steps').value = '5';
    document.getElementById('gsps-qscale-low').value = '';
    document.getElementById('gsps-qscale-high').value = '';

    gspsHandleQTypeChange('radio');
    const modal = document.getElementById('gsps-q-modal');
    if (modal) {
        modal.classList.add('gsps-modal-open');
    }
}

function gspsEditQuestion(idx) {
    editingQuestionIdx = idx;
    const q = gspsQuestionStore[idx];
    document.getElementById('gsps-q-modal-title').innerText = 'Edit Question';
    document.getElementById('gsps-qtype-select').value = q.type;
    document.getElementById('gsps-qtext-input').value = q.text;
    document.getElementById('gsps-qhelp-input').value = q.help_text || '';
    document.getElementById('gsps-qreq-input').checked = !!q.required;
    document.getElementById('gsps-qoptions-input').value = (q.options || []).join('\n');
    document.getElementById('gsps-qminval-input').value = q.min_val !== null ? q.min_val : '';
    document.getElementById('gsps-qmaxval-input').value = q.max_val !== null ? q.max_val : '';
    document.getElementById('gsps-qminlen-input').value = q.min_length || '';
    document.getElementById('gsps-qmaxlen-input').value = q.max_length || '';
    document.getElementById('gsps-qscale-steps').value = q.rating_steps || '5';
    document.getElementById('gsps-qscale-low').value = q.rating_low_label || '';
    document.getElementById('gsps-qscale-high').value = q.rating_high_label || '';

    gspsHandleQTypeChange(q.type);
    const modal = document.getElementById('gsps-q-modal');
    if (modal) {
        modal.classList.add('gsps-modal-open');
    }
}

function gspsCloseQuestionModal() {
    const modal = document.getElementById('gsps-q-modal');
    if (modal) {
        modal.classList.remove('gsps-modal-open');
        modal.style.display = 'none';
    }
}

function gspsHandleQTypeChange(type) {
    const optWrap = document.getElementById('gsps-qmodal-options-wrap');
    const numWrap = document.getElementById('gsps-qmodal-numeric-wrap');
    const lenWrap = document.getElementById('gsps-qmodal-length-wrap');
    const scaWrap = document.getElementById('gsps-qmodal-scale-wrap');

    const showOpts = ['radio', 'checkbox', 'select'].includes(type);
    const showNum  = (type === 'numeric');
    const showLen  = ['text', 'textarea'].includes(type);
    const showSca  = ['rating', 'star', 'linear_scale'].includes(type);

    if (optWrap) {
        optWrap.classList.toggle('gsps-field-hidden', !showOpts);
        optWrap.style.display = showOpts ? 'block' : 'none';
    }
    if (numWrap) {
        numWrap.classList.toggle('gsps-field-hidden', !showNum);
        numWrap.style.display = showNum ? 'flex' : 'none';
    }
    if (lenWrap) {
        lenWrap.classList.toggle('gsps-field-hidden', !showLen);
        lenWrap.style.display = showLen ? 'flex' : 'none';
    }
    if (scaWrap) {
        scaWrap.classList.toggle('gsps-field-hidden', !showSca);
        scaWrap.style.display = showSca ? 'flex' : 'none';
    }
}

function gspsSaveQuestionFromModal() {
    const text = document.getElementById('gsps-qtext-input').value.trim();
    if (!text) {
        alert('Question text is mandatory.');
        return;
    }

    const type = document.getElementById('gsps-qtype-select').value;
    const rawOpts = document.getElementById('gsps-qoptions-input').value.split('\n');
    const cleanOpts = rawOpts.map(s => s.trim()).filter(s => s.length > 0);

    if (['radio', 'checkbox', 'select'].includes(type) && cleanOpts.length < 2) {
        alert('Choice questions require at least two answer options.');
        return;
    }

    const qData = {
        type: type,
        text: text,
        help_text: document.getElementById('gsps-qhelp-input').value.trim(),
        required: document.getElementById('gsps-qreq-input').checked,
        options: cleanOpts,
        min_val: document.getElementById('gsps-qminval-input').value || null,
        max_val: document.getElementById('gsps-qmaxval-input').value || null,
        min_length: parseInt(document.getElementById('gsps-qminlen-input').value, 10) || 0,
        max_length: parseInt(document.getElementById('gsps-qmaxlen-input').value, 10) || 0,
        rating_steps: parseInt(document.getElementById('gsps-qscale-steps').value, 10) || 5,
        rating_low_label: document.getElementById('gsps-qscale-low').value.trim(),
        rating_high_label: document.getElementById('gsps-qscale-high').value.trim()
    };

    if (editingQuestionIdx >= 0) {
        gspsQuestionStore[editingQuestionIdx] = qData;
    } else {
        gspsQuestionStore.push(qData);
    }

    gspsCloseQuestionModal();
    gspsRenderQuestionList();
}

function gspsDeleteQuestion(idx) {
    if (confirm('Delete this question?')) {
        gspsQuestionStore.splice(idx, 1);
        gspsRenderQuestionList();
    }
}

function escapeHtml(str) {
    return String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}