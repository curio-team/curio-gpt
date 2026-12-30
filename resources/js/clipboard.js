const COPIED_FEEDBACK_MS = 2000;

/**
 * Briefly replace the contents of a copy button with a confirmation.
 */
export function flashCopied(btn) {
    const original = btn.innerHTML;
    btn.innerHTML = document.getElementById('tpl-copied').innerHTML;
    btn.disabled = true;

    setTimeout(() => {
        btn.innerHTML = original;
        btn.disabled = false;
    }, COPIED_FEEDBACK_MS);
}
