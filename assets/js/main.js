/* =========================================================
   LearnSphere — Client-side enhancements
   ========================================================= */

const T = (window.LS && window.LS.t) || {};

/* ---------- Toast notifications ---------- */
const TOAST_ICONS = {
    success: 'bi-check-circle-fill',
    error:   'bi-x-circle-fill',
    warning: 'bi-exclamation-triangle-fill',
    info:    'bi-info-circle-fill'
};

window.showToast = function (type, message, timeout = 3500) {
    const stack = document.getElementById('toastStack');
    if (!stack) return;
    type = TOAST_ICONS[type] ? type : 'info';
    const el = document.createElement('div');
    el.className = `toast-stack-item ${type}`;
    el.innerHTML = `
        <span class="ic"><i class="bi ${TOAST_ICONS[type]}"></i></span>
        <span class="flex-grow-1 small">${message}</span>
        <button class="btn btn-sm btn-ghost p-1" aria-label="Close"><i class="bi bi-x"></i></button>
    `;
    stack.appendChild(el);
    const close = () => {
        el.style.transition = 'opacity .25s ease, transform .25s ease';
        el.style.opacity = '0';
        el.style.transform = 'translateY(-6px)';
        setTimeout(() => el.remove(), 260);
    };
    el.querySelector('button').addEventListener('click', close);
    setTimeout(close, timeout);
};

/* ---------- Theme toggle (persists in localStorage) ---------- */
(function () {
    const KEY = 'ls-theme';
    const saved = localStorage.getItem(KEY);
    if (saved) document.documentElement.setAttribute('data-bs-theme', saved);

    function refreshIcon() {
        const btn = document.getElementById('themeToggle');
        if (!btn) return;
        const dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        btn.innerHTML = dark ? '<i class="bi bi-sun"></i>' : '<i class="bi bi-moon-stars"></i>';
    }

    document.addEventListener('DOMContentLoaded', () => {
        refreshIcon();
        const btn = document.getElementById('themeToggle');
        if (btn) {
            btn.addEventListener('click', () => {
                const cur = document.documentElement.getAttribute('data-bs-theme') || 'light';
                const next = cur === 'dark' ? 'light' : 'dark';
                document.documentElement.setAttribute('data-bs-theme', next);
                localStorage.setItem(KEY, next);
                refreshIcon();
            });
        }
    });
})();

/* ---------- Initial flash-message → toast ---------- */
document.addEventListener('DOMContentLoaded', () => {
    if (window.__INITIAL_TOAST__) {
        const t = window.__INITIAL_TOAST__;
        showToast(t.type || 'info', t.msg || '');
    }
});

/* ---------- Fade-up on scroll ---------- */
document.addEventListener('DOMContentLoaded', () => {
    const els = document.querySelectorAll('.fade-up');
    if (!('IntersectionObserver' in window) || !els.length) {
        els.forEach(el => el.classList.add('in'));
        return;
    }
    const io = new IntersectionObserver((entries) => {
        entries.forEach(en => {
            if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
        });
    }, { threshold: 0.12 });
    els.forEach(el => io.observe(el));
});

/* ---------- AJAX: mark lesson complete ---------- */
window.toggleLessonComplete = async function (lessonId, btn) {
    if (!btn) return;
    const original = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>…';

    try {
        const res = await fetch(btn.dataset.url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({
                lesson_id: lessonId,
                csrf: btn.dataset.csrf
            })
        });
        const data = await res.json();
        if (!data.ok) throw new Error(data.error || T.something_wrong || 'Error');

        // Update UI
        const row = document.querySelector(`.lesson-row[data-lesson-id="${lessonId}"]`);
        if (row) row.classList.toggle('done', !!data.completed);

        const bar = document.getElementById('courseProgressBar');
        const lab = document.getElementById('courseProgressLabel');
        if (bar && data.progress) {
            bar.style.width = data.progress.percent + '%';
            if (lab) {
                // {done} / {total} lessons · {pct}%  — simple recompute respecting current digits
                lab.textContent = `${data.progress.done} / ${data.progress.total} · ${data.progress.percent}%`;
            }
        }

        if (data.completed) {
            btn.innerHTML = '<i class="bi bi-check2-circle me-2"></i>' + (T.completed || 'Completed');
            btn.classList.remove('btn-primary');
            btn.classList.add('btn-outline-primary');

            // Auto-advance if enabled
            const auto = document.getElementById('autoAdvanceToggle');
            const next = document.getElementById('nextLessonLink');
            if (auto && auto.checked && next) {
                showToast('success', T.lesson_complete || 'Done!');
                setTimeout(() => { window.location.href = next.href; }, 800);
                return;
            }
        } else {
            btn.innerHTML = '<i class="bi bi-circle me-2"></i>' + (T.mark_complete || 'Mark as complete');
            btn.classList.add('btn-primary');
            btn.classList.remove('btn-outline-primary');
        }
        showToast('success', data.completed ? (T.lesson_complete || 'Marked complete') : (T.lesson_reset || 'Reset'));
    } catch (err) {
        showToast('error', err.message || (T.something_wrong || 'Error'));
        btn.innerHTML = original;
    } finally {
        btn.disabled = false;
    }
};

/* ---------- AJAX: bookmark ---------- */
window.toggleBookmark = async function (courseId, btn) {
    if (!btn) return;
    btn.disabled = true;
    try {
        const res = await fetch(btn.dataset.url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ course_id: courseId, csrf: btn.dataset.csrf })
        });
        const data = await res.json();
        if (!data.ok) throw new Error(data.error || T.something_wrong || 'Error');
        btn.classList.toggle('active', !!data.bookmarked);
        const ic = btn.querySelector('i');
        if (ic) ic.className = data.bookmarked ? 'bi bi-bookmark-fill' : 'bi bi-bookmark';
        showToast(
            data.bookmarked ? 'success' : 'info',
            data.bookmarked ? (T.bookmark_saved || 'Saved') : (T.bookmark_removed || 'Removed')
        );
    } catch (err) {
        showToast('error', err.message);
    } finally {
        btn.disabled = false;
    }
};

/* ---------- Confirm-delete inline pattern ---------- */
document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-confirm]');
    if (t && !confirm(t.dataset.confirm)) e.preventDefault();
});

/* ---------- Lesson notes (localStorage) ---------- */
document.addEventListener('DOMContentLoaded', () => {
    const ta = document.getElementById('lessonNotes');
    if (!ta) return;
    const key = ta.dataset.key;
    if (!key) return;
    try {
        const saved = localStorage.getItem(key);
        if (saved !== null) ta.value = saved;
    } catch (_) { /* ignore */ }

    let timer;
    ta.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            try { localStorage.setItem(key, ta.value); } catch (_) {}
        }, 350);
    });

    // Manual save on Ctrl/Cmd + S inside the textarea
    ta.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key === 's') {
            e.preventDefault();
            try { localStorage.setItem(key, ta.value); } catch (_) {}
            showToast('success', T.notes_saved || 'Saved');
        }
    });
});

/* ---------- Auto-advance preference (persists) ---------- */
document.addEventListener('DOMContentLoaded', () => {
    const auto = document.getElementById('autoAdvanceToggle');
    if (!auto) return;
    const KEY = 'ls-auto-advance';
    auto.checked = localStorage.getItem(KEY) === '1';
    auto.addEventListener('change', () => {
        localStorage.setItem(KEY, auto.checked ? '1' : '0');
    });
});

/* ---------- Keyboard shortcuts on the learn page ---------- */
document.addEventListener('keydown', (e) => {
    const player = document.getElementById('lessonPlayer');
    if (!player) return;
    // Don't intercept while typing in an input/textarea
    const tag = (e.target && e.target.tagName) || '';
    if (/^(INPUT|TEXTAREA|SELECT)$/.test(tag) || e.target.isContentEditable) return;

    if (e.key === ' ' || e.code === 'Space') {
        e.preventDefault();
        if (player.paused) player.play(); else player.pause();
    } else if (e.key === 'ArrowRight') {
        player.currentTime = Math.min(player.duration || 0, player.currentTime + 5);
    } else if (e.key === 'ArrowLeft') {
        player.currentTime = Math.max(0, player.currentTime - 5);
    } else if (e.key === 'n' || e.key === 'N') {
        const next = document.getElementById('nextLessonLink');
        if (next) window.location.href = next.href;
    } else if (e.key === 'p' || e.key === 'P') {
        const prev = document.querySelector('.lesson-nav .nav-card:not(.next):not(.disabled)');
        if (prev && prev.tagName === 'A') window.location.href = prev.href;
    } else if (e.key === 'm' || e.key === 'M') {
        player.muted = !player.muted;
    }
});

/* ---------- Search autocomplete (navbar) ---------- */
(function () {
    const input  = document.getElementById('navSearchInput');
    const panel  = document.getElementById('navSearchSuggest');
    if (!input || !panel) return;

    const url    = (window.LS && window.LS.urls && window.LS.urls.search)  || null;
    const cBase  = (window.LS && window.LS.urls && window.LS.urls.course)  || null;
    if (!url || !cBase) return;

    let abort, timer, items = [], activeIdx = -1;

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, m => ({
            '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;'
        }[m]));
    }

    function render(results, q) {
        items = results || [];
        if (!items.length) {
            panel.innerHTML = `<div class="suggest-empty">—</div>`;
            panel.hidden = false;
            return;
        }
        panel.innerHTML = items.map((r, i) => `
            <a class="suggest-item" data-idx="${i}" href="${cBase}?id=${r.id}">
                <img class="suggest-thumb" src="${escapeHtml(r.thumbnail || '')}" alt="" loading="lazy">
                <div class="flex-grow-1 min-width-0">
                    <div class="fw-semibold text-truncate">${escapeHtml(r.title)}</div>
                    <div class="suggest-meta text-truncate">${escapeHtml(r.category)} · ${escapeHtml(r.instructor)}</div>
                </div>
            </a>
        `).join('');
        panel.hidden = false;
        activeIdx = -1;
    }

    function close() { panel.hidden = true; activeIdx = -1; }

    async function fetchSuggest(q) {
        if (abort) abort.abort();
        abort = new AbortController();
        try {
            const res = await fetch(`${url}?q=${encodeURIComponent(q)}`, { signal: abort.signal });
            const data = await res.json();
            if (data.ok) render(data.results, q);
        } catch (e) { /* aborted or network */ }
    }

    input.addEventListener('input', () => {
        const q = input.value.trim();
        clearTimeout(timer);
        if (q.length < 2) { close(); return; }
        timer = setTimeout(() => fetchSuggest(q), 180);
    });

    input.addEventListener('keydown', (e) => {
        if (panel.hidden) return;
        if (e.key === 'ArrowDown') { e.preventDefault(); activeIdx = Math.min(items.length - 1, activeIdx + 1); paint(); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); activeIdx = Math.max(-1, activeIdx - 1); paint(); }
        else if (e.key === 'Enter' && activeIdx >= 0) {
            e.preventDefault();
            const a = panel.querySelector(`[data-idx="${activeIdx}"]`);
            if (a) window.location.href = a.href;
        } else if (e.key === 'Escape') {
            close();
        }
    });

    function paint() {
        panel.querySelectorAll('.suggest-item').forEach((el, i) => {
            el.classList.toggle('is-active', i === activeIdx);
        });
    }

    document.addEventListener('click', (e) => {
        if (!panel.contains(e.target) && e.target !== input) close();
    });

    input.addEventListener('focus', () => {
        if (input.value.trim().length >= 2 && items.length) panel.hidden = false;
    });
})();
