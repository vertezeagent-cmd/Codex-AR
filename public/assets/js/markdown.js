(function (global) {
    'use strict';

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function renderInline(text) {
        const inlineCodes = [];
        let processed = text.replace(/`([^`\n]+)`/g, function (_, code) {
            const idx = inlineCodes.length;
            inlineCodes.push('<code>' + escapeHtml(code) + '</code>');
            return '\x00IC' + idx + '\x00';
        });

        processed = escapeHtml(processed);

        processed = processed.replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, function (_, label, url) {
            return '<a href="' + url + '" target="_blank" rel="noopener noreferrer">' + label + '</a>';
        });

        processed = processed.replace(/\*\*\*([^*\n]+)\*\*\*/g, '<strong><em>$1</em></strong>');
        processed = processed.replace(/\*\*([^*\n]+)\*\*/g, '<strong>$1</strong>');
        processed = processed.replace(/__([^_\n]+)__/g, '<strong>$1</strong>');
        processed = processed.replace(/(^|[^*])\*([^*\n]+)\*(?!\*)/g, '$1<em>$2</em>');
        processed = processed.replace(/~~([^~\n]+)~~/g, '<del>$1</del>');

        processed = processed.replace(/\x00IC(\d+)\x00/g, function (_, idx) {
            return inlineCodes[Number(idx)] || '';
        });

        return processed;
    }

    function buildCodeBlock(lang, code) {
        const cleanLang = (lang || 'text').trim() || 'text';
        return (
            '<div class="code-block-wrap">' +
            '<div class="code-block-header">' +
            '<span>' + escapeHtml(cleanLang) + '</span>' +
            '<button type="button" class="copy-code-btn">Copy</button>' +
            '</div>' +
            '<pre><code>' + escapeHtml(code) + '</code></pre>' +
            '</div>'
        );
    }

    function renderTable(lines) {
        if (lines.length < 2) {
            return lines.map(function (l) { return '<p dir="auto">' + renderInline(l) + '</p>'; }).join('');
        }
        const splitRow = function (row) {
            return row.trim().replace(/^\|/, '').replace(/\|$/, '').split('|').map(function (c) {
                return c.trim();
            });
        };

        const headers = splitRow(lines[0]);
        const bodyRows = lines.slice(2);
        let html = '<table><thead><tr>';
        headers.forEach(function (h) {
            html += '<th dir="auto">' + renderInline(h) + '</th>';
        });
        html += '</tr></thead><tbody>';
        bodyRows.forEach(function (r) {
            const cells = splitRow(r);
            html += '<tr>';
            headers.forEach(function (_, idx) {
                html += '<td dir="auto">' + renderInline(cells[idx] || '') + '</td>';
            });
            html += '</tr>';
        });
        html += '</tbody></table>';
        return html;
    }

    function renderMarkdown(markdown) {
        if (!markdown) {
            return '';
        }

        const source = String(markdown).replace(/\r\n?/g, '\n');
        const codeBlocks = [];

        let text = source.replace(/```([a-zA-Z0-9_+#.-]*)\n([\s\S]*?)```/g, function (_, lang, code) {
            const idx = codeBlocks.length;
            codeBlocks.push(buildCodeBlock(lang, code.replace(/\n$/, '')));
            return '\n\x00CB' + idx + '\x00\n';
        });

        // Handle unclosed fenced code block during live streaming
        const unclosedMatch = text.match(/```([a-zA-Z0-9_+#.-]*)\n([\s\S]*)$/);
        if (unclosedMatch) {
            const idx = codeBlocks.length;
            codeBlocks.push(buildCodeBlock(unclosedMatch[1], unclosedMatch[2]));
            text = text.slice(0, unclosedMatch.index) + '\n\x00CB' + idx + '\x00\n';
        }

        const lines = text.split('\n');
        const out = [];
        let i = 0;

        while (i < lines.length) {
            const line = lines[i];
            const trimmed = line.trim();

            if (trimmed === '') {
                i++;
                continue;
            }

            const cbMatch = trimmed.match(/^\x00CB(\d+)\x00$/);
            if (cbMatch) {
                out.push(codeBlocks[Number(cbMatch[1])] || '');
                i++;
                continue;
            }

            const headingMatch = trimmed.match(/^(#{1,4})\s+(.+)$/);
            if (headingMatch) {
                const level = headingMatch[1].length;
                out.push('<h' + level + ' dir="auto">' + renderInline(headingMatch[2]) + '</h' + level + '>');
                i++;
                continue;
            }

            if (/^(-{3,}|\*{3,}|_{3,})$/.test(trimmed)) {
                out.push('<hr />');
                i++;
                continue;
            }

            if (trimmed.startsWith('>')) {
                const quoteLines = [];
                while (i < lines.length && lines[i].trim().startsWith('>')) {
                    quoteLines.push(lines[i].trim().replace(/^>\s?/, ''));
                    i++;
                }
                out.push('<blockquote dir="auto">' + quoteLines.map(renderInline).join('<br />') + '</blockquote>');
                continue;
            }

            if (
                trimmed.includes('|') &&
                i + 1 < lines.length &&
                /^\s*\|?[\s:-]+\|[\s|:-]*$/.test(lines[i + 1])
            ) {
                const tableLines = [lines[i], lines[i + 1]];
                i += 2;
                while (i < lines.length && lines[i].trim().includes('|') && lines[i].trim() !== '') {
                    tableLines.push(lines[i]);
                    i++;
                }
                out.push(renderTable(tableLines));
                continue;
            }

            if (/^[-*+]\s+/.test(trimmed)) {
                const items = [];
                while (i < lines.length && /^[-*+]\s+/.test(lines[i].trim())) {
                    items.push('<li dir="auto">' + renderInline(lines[i].trim().replace(/^[-*+]\s+/, '')) + '</li>');
                    i++;
                }
                out.push('<ul>' + items.join('') + '</ul>');
                continue;
            }

            if (/^\d+\.\s+/.test(trimmed)) {
                const items = [];
                while (i < lines.length && /^\d+\.\s+/.test(lines[i].trim())) {
                    items.push('<li dir="auto">' + renderInline(lines[i].trim().replace(/^\d+\.\s+/, '')) + '</li>');
                    i++;
                }
                out.push('<ol>' + items.join('') + '</ol>');
                continue;
            }

            const paraLines = [];
            while (
                i < lines.length &&
                lines[i].trim() !== '' &&
                !/^\x00CB\d+\x00$/.test(lines[i].trim()) &&
                !/^#{1,4}\s+/.test(lines[i].trim()) &&
                !/^[-*+]\s+/.test(lines[i].trim()) &&
                !/^\d+\.\s+/.test(lines[i].trim()) &&
                !lines[i].trim().startsWith('>')
            ) {
                paraLines.push(lines[i]);
                i++;
            }
            out.push('<p dir="auto">' + paraLines.map(renderInline).join('<br />') + '</p>');
        }

        return out.join('\n');
    }

    global.CodexMarkdown = {
        render: renderMarkdown,
        escapeHtml: escapeHtml,
    };
})(window);
