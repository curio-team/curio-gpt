// ─── Blade-rendered <template> elements ──────────────────────────────────────
// Markup and translations live in Blade, the scripts only clone and fill them.

export function cloneTemplate(id) {
    const tpl = document.getElementById(id);
    if (!tpl || !tpl.content || !tpl.content.firstElementChild) {
        throw new Error(`Missing template: ${id}`);
    }
    return tpl.content.firstElementChild.cloneNode(true);
}

export function templateText(id) {
    return document.getElementById(id)?.content.textContent.trim() ?? '';
}
