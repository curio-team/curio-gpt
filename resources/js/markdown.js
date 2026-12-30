import { marked } from 'marked';
import hljs from 'highlight.js';
import { cloneTemplate } from './templates';

// ─── Shared, XSS-safe markdown rendering ─────────────────────────────────────
// Chat content is written by students and by the AI (which students can steer),
// so the rendered HTML must never contain raw HTML or script-capable URLs.

const SAFE_URL_PROTOCOLS = ['http', 'https', 'mailto'];

export function escapeHtml(text) {
    return String(text)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

/**
 * Only allow relative URLs and an allowlist of protocols (blocks javascript:, data:, vbscript:, ...).
 */
export function isSafeUrl(href) {
    if (typeof href !== 'string') {
        return false;
    }

    // Browsers ignore whitespace and control characters when parsing the scheme (e.g. "java\tscript:").
    const normalized = href.replace(/[\u0000- \u007f-\u009f]/g, '');
    const scheme = normalized.match(/^([a-z][a-z0-9+.-]*):/i);

    if (!scheme) {
        return true;
    }

    return SAFE_URL_PROTOCOLS.includes(scheme[1].toLowerCase());
}

function titleAttribute(title) {
    return title ? ` title="${escapeHtml(title)}"` : '';
}

// Matches an HTML entity whose ampersand was escaped, so it can be restored instead of shown literally.
const ESCAPED_ENTITY = /&amp;(#\d{1,7}|#[Xx][a-fA-F0-9]{1,6}|\w+);/g;

const renderer = {
    // marked outputs text inside <code>, <pre>, <kbd> and <script> unescaped, because it expects
    // the surrounding raw HTML to be kept. That HTML is escaped here, so the text must be as well.
    text(token) {
        if (token.tokens) {
            return this.parser.parseInline(token.tokens);
        }

        return escapeHtml(token.text).replace(ESCAPED_ENTITY, '&$1;');
    },
    html({ text }) {
        return escapeHtml(text);
    },
    link({ href, title, tokens }) {
        const text = this.parser.parseInline(tokens);

        if (!isSafeUrl(href)) {
            return text;
        }

        return `<a href="${escapeHtml(href)}"${titleAttribute(title)}>${text}</a>`;
    },
    image({ href, title, text }) {
        if (!isSafeUrl(href)) {
            return escapeHtml(text);
        }

        return `<img src="${escapeHtml(href)}" alt="${escapeHtml(text)}"${titleAttribute(title)}>`;
    },
    code({ text, lang }) {
        const validLang = lang && hljs.getLanguage(lang) ? lang : 'plaintext';
        const highlighted = hljs.highlight(text, { language: validLang }).value;

        try {
            const el = cloneTemplate('tpl-code-block');
            const langEl = el.querySelector('[data-slot="lang"]');
            const codeEl = el.querySelector('[data-slot="code"]');
            const copyBtn = el.querySelector('.copy-code-btn');

            if (langEl) { langEl.textContent = lang || 'text'; }
            if (copyBtn) { copyBtn.dataset.code = encodeURIComponent(text); }
            if (codeEl) {
                codeEl.classList.add(`language-${validLang}`);
                codeEl.innerHTML = highlighted;
            }

            return el.outerHTML;
        } catch (e) {
            // Fallback minimal HTML if template missing
            return `<pre><code class="hljs language-${validLang}">${highlighted}</code></pre>`;
        }
    },
};

marked.use({ renderer, breaks: true, gfm: true });

export function renderMarkdown(text) {
    return marked.parse(text ?? '');
}
