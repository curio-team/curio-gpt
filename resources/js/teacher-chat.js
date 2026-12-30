import { flashCopied } from './clipboard';
import { renderMarkdown } from './markdown';

// ─── Bootstrap ───────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    // Render any markdown blocks
    document.querySelectorAll('[data-md-source]').forEach((el) => {
        const rawText = el.textContent ?? '';
        el.innerHTML = renderMarkdown(rawText);
    });

    // Copy buttons for code blocks
    document.body.addEventListener('click', (e) => {
        const btn = e.target.closest('.copy-code-btn');
        if (!btn) { return; }
        const code = decodeURIComponent(btn.dataset.code || '');
        if (!navigator.clipboard) { return; }
        navigator.clipboard.writeText(code).then(() => flashCopied(btn));
    });
});
