// @ts-check
/**
 * Small, safe Markdown renderer for pages, issue descriptions and comments.
 *
 * Safety: every piece of text is HTML-escaped before any markup is added, and link targets are
 * limited to http(s), mailto, site-relative and #anchors, so stored text can never inject HTML.
 *
 * Supported: # headings, paragraphs, **bold**, *italic*, `code`, [links](url), - / 1. lists,
 * > quotes, --- rules, | tables |, and ``` fenced code blocks (rendered with line numbers).
 */

/** @type {Record<string, string>} */
const ENTITIES = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };

/** @param {string} text */
export function escapeHtml(text) {
    return text.replace(/[&<>"']/g, c => ENTITIES[c]);
}

/** @param {string} url  already HTML-escaped */
function safeUrl(url) {
    return /^(https?:\/\/|mailto:|\/(?!\/)|#)/i.test(url) ? url : '#';
}

/** Inline markup for one line of text. @param {string} text */
function inline(text) {
    return text.split(/(`[^`]+`)/g).map((part) => {
        if (/^`[^`]+`$/.test(part)) return `<code>${escapeHtml(part.slice(1, -1))}</code>`;
        return escapeHtml(part)
            .replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, (_, label, url) => {
                const href = safeUrl(url);
                const external = /^https?:/i.test(href) ? ' target="_blank" rel="noopener noreferrer"' : '';
                return `<a href="${href}"${external}>${label}</a>`;
            })
            .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
            .replace(/(^|[^*\w])\*([^*\s][^*]*)\*/g, '$1<em>$2</em>');
    }).join('');
}

/** @param {string} lang @param {string[]} lines */
function codeBlock(lang, lines) {
    const numbers = lines.map((_, i) => i + 1).join('\n');
    const label = lang ? `<span class="md-code-lang">${escapeHtml(lang)}</span>` : '';
    return `<div class="md-code">${label}<pre class="md-code-gutter" aria-hidden="true">${numbers}</pre>`
        + `<pre class="md-code-body"><code>${escapeHtml(lines.join('\n'))}</code></pre></div>`;
}

/** @param {string} row */
function cells(row) {
    return row.trim().replace(/^\||\|$/g, '').split('|').map(c => c.trim());
}

/** @param {string[]} rows */
function table(rows) {
    const [head, , ...body] = rows;
    const th = cells(head).map(c => `<th>${inline(c)}</th>`).join('');
    const tr = body.map(r => `<tr>${cells(r).map(c => `<td>${inline(c)}</td>`).join('')}</tr>`).join('');
    return `<div class="md-table"><table><thead><tr>${th}</tr></thead><tbody>${tr}</tbody></table></div>`;
}

const FENCE = /^```\s*([\w+-]*)\s*$/;
const HEADING = /^(#{1,4})\s+(.*)$/;
const UL = /^\s*[-*]\s+(.*)$/;
const OL = /^\s*\d+[.)]\s+(.*)$/;
const QUOTE = /^>\s?(.*)$/;
const RULE = /^(-{3,}|\*{3,})\s*$/;
const TABLE_SEPARATOR = /^\|?\s*:?-{2,}:?\s*(\|\s*:?-{2,}:?\s*)*\|?\s*$/;

/** @param {string} line @param {string|undefined} next */
function startsBlock(line, next) {
    return FENCE.test(line) || HEADING.test(line) || UL.test(line) || OL.test(line) || QUOTE.test(line)
        || RULE.test(line) || (line.trim().startsWith('|') && !!next && TABLE_SEPARATOR.test(next));
}

/**
 * Markdown -> HTML string (safe to bind with v-html).
 * @param {string|null|undefined} source
 */
export function renderMarkdown(source) {
    const lines = String(source || '').replace(/\r\n?/g, '\n').split('\n');
    /** @type {string[]} */
    const out = [];
    let i = 0;

    while (i < lines.length) {
        const line = lines[i];
        let m;

        if (!line.trim()) {
            i++;
        } else if ((m = line.match(FENCE))) {
            const code = [];
            i++;
            while (i < lines.length && !/^```\s*$/.test(lines[i])) code.push(lines[i++]);
            i++; // closing fence (or end of text)
            out.push(codeBlock(m[1], code));
        } else if ((m = line.match(HEADING))) {
            const level = m[1].length + 1; // "#" renders as h2: the page title is the h1
            out.push(`<h${level}>${inline(m[2])}</h${level}>`);
            i++;
        } else if (RULE.test(line)) {
            out.push('<hr>');
            i++;
        } else if (line.trim().startsWith('|') && TABLE_SEPARATOR.test(lines[i + 1] || '')) {
            const rows = [];
            while (i < lines.length && lines[i].trim().startsWith('|')) rows.push(lines[i++]);
            out.push(table(rows));
        } else if (QUOTE.test(line)) {
            const quote = [];
            while (i < lines.length && (m = lines[i].match(QUOTE))) { quote.push(inline(m[1])); i++; }
            out.push(`<blockquote>${quote.join('<br>')}</blockquote>`);
        } else if (UL.test(line) || OL.test(line)) {
            const ordered = OL.test(line);
            const pattern = ordered ? OL : UL;
            const items = [];
            while (i < lines.length && (m = lines[i].match(pattern))) { items.push(`<li>${inline(m[1])}</li>`); i++; }
            out.push(ordered ? `<ol>${items.join('')}</ol>` : `<ul>${items.join('')}</ul>`);
        } else {
            const paragraph = [];
            while (i < lines.length && lines[i].trim() && !startsBlock(lines[i], lines[i + 1])) paragraph.push(inline(lines[i++]));
            if (!paragraph.length) paragraph.push(inline(lines[i++])); // a line no block rule accepted
            out.push(`<p>${paragraph.join('<br>')}</p>`);
        }
    }

    return out.join('\n');
}
