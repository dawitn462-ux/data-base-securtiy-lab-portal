/**
 * NQAT-CTF Frontend — Lab controls, terminal interaction, flag validation, and GOLD LAB SOLVED overlay.
 */
const NQAT = {
    csrf: '',
    slug: '',

    init(csrf, slug) {
        this.csrf = csrf;
        this.slug = slug;
        this.refreshStatus();
    },

    async api(action, extra = {}) {
        const body = new URLSearchParams({ action, slug: this.slug, csrf: this.csrf, ...extra });
        try {
            const res = await fetch('nqat_api.php', { method: 'POST', body });
            return await res.json();
        } catch (e) {
            return { ok: false, message: 'Network error. Try again.' };
        }
    },

    // ── Lab controls ─────────────────────────────────────────
    async startLab() {
        this.termLog('Provisioning isolated lab environment...', 'info');
        this.setBtnLoading('startBtn', true);
        const r = await this.api('start');
        this.setBtnLoading('startBtn', false);
        if (r.ok) {
            this.termLog('✓ ' + r.message + (r.session ? ' (' + r.session.db_name + ')' : ''), 'success');
            this.refreshStatus();
        } else {
            this.termLog('✗ ' + (r.message || 'Failed to start environment'), 'error');
        }
    },

    async stopLab() {
        this.termLog('Stopping and destroying isolated environment...', 'info');
        this.setBtnLoading('stopBtn', true);
        const r = await this.api('stop');
        this.setBtnLoading('stopBtn', false);
        if (r.ok) {
            this.termLog('✓ ' + r.message, 'success');
            this.refreshStatus();
        } else {
            this.termLog('✗ ' + (r.message || 'Failed to stop environment'), 'error');
        }
    },

    async resetLab() {
        this.termLog('Resetting isolated environment to clean seed state...', 'info');
        this.setBtnLoading('resetBtn', true);
        const r = await this.api('reset');
        this.setBtnLoading('resetBtn', false);
        if (r.ok) {
            this.termLog('✓ Environment reset complete', 'success');
            this.refreshStatus();
        } else {
            this.termLog('✗ ' + (r.message || 'Failed to reset environment'), 'error');
        }
    },

    // ── Flag submission ──────────────────────────────────────
    async submitFlag() {
        const input = document.getElementById('flagInput');
        const msgBox = document.getElementById('flagFeedback');
        if (!input) return;
        const flag = input.value.trim();
        if (!flag) {
            this.setFlagFeedback(msgBox, 'Enter a flag (e.g. NQAT{...}) before submitting.', false);
            return;
        }

        this.termLog('Validating flag on backend...', 'info');
        this.setBtnLoading('submitBtn', true);
        const r = await this.api('submit', { flag });
        this.setBtnLoading('submitBtn', false);

        if (r.correct) {
            this.termLog('✓ ' + r.message, 'success');
            if (!r.already_solved) {
                this.setFlagFeedback(msgBox, 'LAB SOLVED! +' + r.points + ' points awarded.', true);
                this.showSolvedOverlay(r);
            } else {
                this.setFlagFeedback(msgBox, 'Correct flag — already solved (no duplicate points awarded).', true);
            }
            this.refreshStatus();
        } else {
            const errMsg = r.message || 'Incorrect flag. Try again.';
            this.termLog('✗ ' + errMsg, 'error');
            this.setFlagFeedback(msgBox, 'Incorrect flag. Please investigate further and try again.', false);
            input.focus();
            input.select();
        }
    },

    setFlagFeedback(el, text, isSuccess) {
        if (!el) return;
        el.style.display = 'block';
        el.className = isSuccess ? 'success' : 'alert';
        el.textContent = text;
    },

    // ── Lab interaction ──────────────────────────────────────
    async interact(extra = {}) {
        return await this.api('interact', extra);
    },

    // Lab 01: SQL audit query
    async lab01Query(presetQuery = null) {
        const input = document.getElementById('lab01Input');
        const query = (presetQuery !== null ? presetQuery : (input ? input.value : '')).trim();
        if (!query) return;

        this.termLog('auditor@nexus-db ~$ ' + query, 'prompt');
        const r = await this.interact({ query });
        if (r.ok && r.rows) {
            this.renderTable(r.rows);
        } else {
            this.termLog('✗ ' + (r.error || r.message || 'Query failed'), 'error');
        }
        if (presetQuery === null && input) {
            input.value = '';
            input.focus();
        }
    },

    // Lab 02: SecureNote API explorer
    async lab02ListNotes() {
        this.termLog('analyst@securenote ~$ GET /api/notes (authenticated as analyst, user_id=3)', 'prompt');
        const r = await this.interact({ query: 'list_notes' });
        if (r.ok && r.rows) {
            this.renderTable(r.rows);
        } else {
            this.termLog('✗ ' + (r.error || r.message || 'No notes found'), 'error');
        }
    },

    async lab02ViewNote(presetId = null) {
        const noteInput = document.getElementById('lab02NoteId');
        const noteId = presetId !== null ? String(presetId) : (noteInput ? noteInput.value.trim() : '');
        if (!noteId) return;

        this.termLog('analyst@securenote ~$ GET /api/notes/' + noteId, 'prompt');
        const r = await this.interact({ query: 'view_note', note_id: noteId });
        if (r.ok && r.rows && r.rows.length > 0) {
            const note = r.rows[0];
            this.termLog('── Note #' + note.note_id + ' (Owner User ID: ' + note.user_id + ') ──', 'info');
            this.termLog('Title: ' + note.title + ' [' + note.classification + ']', 'success');
            this.termLog(note.content, '');
        } else {
            this.termLog('✗ ' + (r.error || r.message || 'Note not found'), 'error');
        }
    },

    // Lab 03: Product search (vulnerable vs parameterized)
    async lab03Search(mode = 'vulnerable', presetTerm = null) {
        const input = document.getElementById('lab03Search');
        const search = presetTerm !== null ? presetTerm : (input ? input.value : '');
        if (search === '') return;

        this.termLog('bytemart@' + mode + ' ~$ SEARCH "' + search + '"', 'prompt');
        const r = await this.interact({ search, mode });
        if (r.query) {
            this.termLog('Executed SQL: ' + r.query, 'info');
        }
        if (r.ok && r.rows) {
            if (r.rows.length > 0) {
                this.renderTable(r.rows);
            } else {
                this.termLog('No matching products returned.', 'info');
            }
        } else {
            this.termLog('SQL Error: ' + (r.error || r.message), 'error');
        }
    },

    // ── UI helpers ────────────────────────────────────────────
    termLog(text, cls = '') {
        const body = document.getElementById('terminalBody');
        if (!body) return;
        const line = document.createElement('div');
        if (cls) line.className = cls;
        line.textContent = text;
        body.appendChild(line);
        body.scrollTop = body.scrollHeight;
    },

    renderTable(rows) {
        if (!rows || rows.length === 0) {
            this.termLog('(0 rows returned)', 'info');
            return;
        }
        const body = document.getElementById('terminalBody');
        if (!body) return;
        const table = document.createElement('table');
        const thead = document.createElement('thead');
        const headerRow = document.createElement('tr');
        Object.keys(rows[0]).forEach(key => {
            const th = document.createElement('th');
            th.textContent = key;
            headerRow.appendChild(th);
        });
        thead.appendChild(headerRow);
        table.appendChild(thead);
        const tbody = document.createElement('tbody');
        rows.forEach(row => {
            const tr = document.createElement('tr');
            Object.values(row).forEach(val => {
                const td = document.createElement('td');
                td.textContent = val === null ? 'NULL' : String(val);
                tr.appendChild(td);
            });
            tbody.appendChild(tr);
        });
        table.appendChild(tbody);
        body.appendChild(table);
        body.scrollTop = body.scrollHeight;
    },

    setBtnLoading(id, loading) {
        const btn = document.getElementById(id);
        if (!btn) return;
        btn.disabled = loading;
        if (loading) {
            btn.dataset.origText = btn.textContent;
            btn.textContent = 'Working...';
        } else if (btn.dataset.origText) {
            btn.textContent = btn.dataset.origText;
        }
    },

    async refreshStatus() {
        const r = await this.api('status');
        if (!r.ok) return;

        const dot = document.getElementById('statusDot');
        const label = document.getElementById('statusLabel');
        const envInfo = document.getElementById('envMetaInfo');
        const startBtn = document.getElementById('startBtn');
        const stopBtn = document.getElementById('stopBtn');
        const resetBtn = document.getElementById('resetBtn');
        const solvedBadge = document.getElementById('headerSolvedBadge');

        if (r.solved && !r.running) {
            if (dot) dot.className = 'nqat-status-dot solved';
            if (label) { label.textContent = 'SOLVED'; label.style.color = '#F5D76E'; }
        } else if (r.running) {
            if (dot) dot.className = 'nqat-status-dot running';
            if (label) {
                label.textContent = r.solved ? 'RUNNING (SOLVED)' : 'RUNNING';
                label.style.color = '#4ade80';
            }
        } else {
            if (dot) dot.className = 'nqat-status-dot stopped';
            if (label) { label.textContent = 'STOPPED'; label.style.color = '#8a8a8a'; }
        }

        if (solvedBadge) {
            solvedBadge.style.display = r.solved ? 'inline-flex' : 'none';
        }

        if (envInfo) {
            if (r.running && r.session) {
                envInfo.innerHTML = 'Isolated DB: <strong>' + this.escapeHtml(r.session.db_name) +
                    '</strong><br>Read-only User: <strong>' + this.escapeHtml(r.session.db_user || 'scoped') +
                    '</strong><br>Auto-cleanup: <strong>' + this.escapeHtml(r.session.expires_at || '2h TTL') + '</strong>';
            } else {
                envInfo.textContent = 'Click START LAB to provision an isolated per-player database.';
            }
        }

        if (startBtn) startBtn.disabled = r.running;
        if (stopBtn) stopBtn.disabled = !r.running;
        if (resetBtn) resetBtn.disabled = !r.running;
    },

    escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[m]));
    },

    showSolvedOverlay(data) {
        const overlay = document.getElementById('solvedOverlay');
        if (!overlay) return;
        const titleEl = overlay.querySelector('.nqat-solved-title');
        const pointsEl = overlay.querySelector('.nqat-solved-points');
        const timeEl = overlay.querySelector('.nqat-solved-time');
        if (titleEl) titleEl.textContent = data.lab_title || 'Lab Completed';
        if (pointsEl) pointsEl.innerHTML = '+' + data.points + ' <small>POINTS</small>';
        if (timeEl) {
            if (data.solve_time) {
                const h = Math.floor(data.solve_time / 3600);
                const m = Math.floor((data.solve_time % 3600) / 60);
                const s = data.solve_time % 60;
                timeEl.textContent = 'Completion time: ' + (h > 0 ? h + 'h ' : '') + m + 'm ' + s + 's';
            } else {
                timeEl.textContent = 'Completion recorded';
            }
        }
        overlay.classList.add('show');
    },

    closeSolved() {
        const overlay = document.getElementById('solvedOverlay');
        if (overlay) overlay.classList.remove('show');
    }
};

document.addEventListener('keydown', e => {
    if (e.key !== 'Enter') return;
    if (e.target.id === 'lab01Input') { e.preventDefault(); NQAT.lab01Query(); }
    if (e.target.id === 'lab02NoteId') { e.preventDefault(); NQAT.lab02ViewNote(); }
    if (e.target.id === 'lab03Search') { e.preventDefault(); NQAT.lab03Search('vulnerable'); }
    if (e.target.id === 'flagInput') { e.preventDefault(); NQAT.submitFlag(); }
});
