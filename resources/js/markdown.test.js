import { describe, expect, test } from 'vitest';
import { isSafeUrl, renderMarkdown } from './markdown';

/**
 * The names of every tag the browser would create from the given HTML.
 * An escaped tag (&lt;img&gt;) is text and is not listed.
 */
function tagNames(html) {
    return [...html.matchAll(/<([a-z][a-z0-9]*)/gi)].map((match) => match[1].toLowerCase());
}

/**
 * The attribute names of every tag in the given HTML.
 */
function attributeNames(html) {
    return [...html.matchAll(/<[a-z][^>]*>/gi)]
        .flatMap((tag) => [...tag[0].matchAll(/\s([a-z-]+)=/gi)])
        .map((match) => match[1].toLowerCase());
}

describe('raw HTML is never rendered', () => {
    test.each([
        ['a block tag', '<img src=x onerror=alert(1)>'],
        ['an inline tag', 'hi <b onclick=alert(1)>there</b>'],
        ['a script block', '<script>alert(1)</script>'],
        ['a link tag', '<a href="javascript:alert(1)">x</a>'],
        ['an unclosed tag', 'hi <img src=x onerror=alert(1) there'],
    ])('%s', (_, markdown) => {
        expect(tagNames(renderMarkdown(markdown)).filter((tag) => tag !== 'p')).toEqual([]);
    });

    // marked leaves text after these tags unescaped, expecting the tags themselves to be kept as HTML.
    test.each(['code', 'pre', 'kbd', 'script'])('an unclosed tag inside <%s>', (rawTag) => {
        const html = renderMarkdown(`hi <${rawTag}>x <img src=x onerror=alert(1) </${rawTag}> there`);

        expect(tagNames(html)).toEqual(['p']);
        expect(html).toContain('&lt;img src=x onerror=alert(1)');
    });

    test('an unclosed tag after a raw tag that is never closed', () => {
        expect(tagNames(renderMarkdown('x <script> <svg onload=alert(1) '))).toEqual(['p']);
    });

    test('a tag in the language of a code block', () => {
        const html = renderMarkdown('```"><img src=x onerror=alert(1)>\ncode\n```');

        expect(tagNames(html)).not.toContain('img');
    });
});

describe('attributes cannot be injected', () => {
    test.each([
        ['an image description', '![a"onerror="alert(1)](x)', ['src', 'alt']],
        ['a link title', '[a](x "t\\"onmouseover=\\"alert(1)")', ['href', 'title']],
        ['an autolink', '<https://x.com/"onmouseover="alert(1)>', ['href']],
    ])('through %s', (_, markdown, expectedAttributes) => {
        expect(attributeNames(renderMarkdown(markdown))).toEqual(expectedAttributes);
    });
});

describe('script-capable URLs are not linked', () => {
    test.each([
        '[a](javascript:alert(1))',
        '[a](JaVaScRiPt:alert(1))',
        '[a](vbscript:alert(1))',
        '[a](data:text/html,<script>alert(1)</script>)',
        '![a](javascript:alert(1))',
    ])('%s', (markdown) => {
        expect(tagNames(renderMarkdown(markdown)).filter((tag) => tag !== 'p')).toEqual([]);
    });

    test.each(['java\tscript:alert(1)', ' javascript:alert(1)', 'java\nscript:alert(1)', 'data:text/html,x'])(
        'isSafeUrl rejects %j',
        (url) => {
            expect(isSafeUrl(url)).toBe(false);
        },
    );

    test.each(['https://example.com', 'http://example.com', 'mailto:a@example.com', '/chat/1', '#top'])(
        'isSafeUrl accepts %j',
        (url) => {
            expect(isSafeUrl(url)).toBe(true);
        },
    );

    test('an encoded scheme stays encoded', () => {
        expect(renderMarkdown('[a](&#106;avascript:alert(1))')).toContain('href="&amp;#106;avascript:alert(1)"');
    });
});

describe('ordinary markdown still renders', () => {
    test('nothing for an empty message', () => {
        expect(renderMarkdown('')).toBe('');
        expect(renderMarkdown(null)).toBe('');
        expect(renderMarkdown(undefined)).toBe('');
    });

    test('paragraphs', () => {
        expect(renderMarkdown('first\n\nsecond')).toBe('<p>first</p>\n<p>second</p>\n');
    });

    test('a single line break', () => {
        expect(renderMarkdown('first\nsecond')).toBe('<p>first<br>second</p>\n');
    });

    test('headings', () => {
        const html = renderMarkdown('# One\n\n## Two\n\n### Three');

        expect(html).toContain('<h1>One</h1>');
        expect(html).toContain('<h2>Two</h2>');
        expect(html).toContain('<h3>Three</h3>');
    });

    test('emphasis', () => {
        const html = renderMarkdown('**bold** *italic* ***both*** ~~gone~~');

        expect(html).toContain('<strong>bold</strong>');
        expect(html).toContain('<em>italic</em>');
        expect(html).toContain('<em><strong>both</strong></em>');
        expect(html).toContain('<del>gone</del>');
    });

    test('unordered and ordered lists', () => {
        expect(renderMarkdown('- one\n- two')).toBe('<ul>\n<li>one</li>\n<li>two</li>\n</ul>\n');
        expect(renderMarkdown('1. one\n2. two')).toBe('<ol>\n<li>one</li>\n<li>two</li>\n</ol>\n');
    });

    test('nested lists with formatting', () => {
        const html = renderMarkdown('- one\n  - **inner**\n- two');

        expect(tagNames(html)).toEqual(['ul', 'li', 'ul', 'li', 'strong', 'li']);
    });

    test('task lists', () => {
        const html = renderMarkdown('- [x] done\n- [ ] todo');

        expect(html).toContain('done');
        expect(html).toContain('todo');
        expect(tagNames(html).filter((tag) => tag === 'input')).toHaveLength(2);
    });

    test('blockquotes', () => {
        expect(renderMarkdown('> quoted')).toBe('<blockquote>\n<p>quoted</p>\n</blockquote>\n');
    });

    test('tables', () => {
        const html = renderMarkdown('| a | b |\n|---|---|\n| 1 | **2** |');

        expect(html).toContain('<th>a</th>');
        expect(html).toContain('<td>1</td>');
        expect(html).toContain('<td><strong>2</strong></td>');
    });

    test('horizontal rules', () => {
        expect(renderMarkdown('a\n\n---\n\nb')).toContain('<hr>');
    });

    test('links', () => {
        expect(renderMarkdown('[link](https://example.com)')).toBe('<p><a href="https://example.com">link</a></p>\n');
        expect(renderMarkdown('[mail](mailto:a@example.com)')).toContain('<a href="mailto:a@example.com">mail</a>');
        expect(renderMarkdown('[page](/chat/1?a=1&b=2#top)')).toContain('<a href="/chat/1?a=1&amp;b=2#top">page</a>');
    });

    test('links with a title and formatted text', () => {
        expect(renderMarkdown('[**link**](https://example.com "A title")')).toBe(
            '<p><a href="https://example.com" title="A title"><strong>link</strong></a></p>\n',
        );
    });

    test('bare URLs', () => {
        expect(renderMarkdown('see https://example.com/a?b=1')).toContain(
            '<a href="https://example.com/a?b=1">https://example.com/a?b=1</a>',
        );
    });

    test('images', () => {
        expect(renderMarkdown('![A cat](https://example.com/cat.png "Cat")')).toBe(
            '<p><img src="https://example.com/cat.png" alt="A cat" title="Cat"></p>\n',
        );
    });

    test('inline code', () => {
        expect(renderMarkdown('use `a<b && c` here')).toContain('<code>a&lt;b &amp;&amp; c</code>');
    });

    test('code blocks are highlighted in their language', () => {
        const html = renderMarkdown('```js\nconst a = "<b>";\n```');

        expect(html).toContain('language-js');
        expect(html).toContain('<span class="hljs-keyword">const</span>');
        expect(html).toContain('&lt;b&gt;');
        expect(tagNames(html)).not.toContain('b');
    });

    test('code blocks without a known language are plain text', () => {
        expect(renderMarkdown('```\n<b>x</b>\n```')).toContain('language-plaintext">&lt;b&gt;x&lt;/b&gt;</code>');
        expect(renderMarkdown('```nonsense\nx\n```')).toContain('language-plaintext">x</code>');
    });

    test('markdown inside a code block is left alone', () => {
        expect(renderMarkdown('```\n**not bold** [no](link)\n```')).toContain('**not bold** [no](link)');
    });

    test('special characters are escaped once', () => {
        expect(renderMarkdown('a & b < c > d "e" \'f\'')).toBe('<p>a &amp; b &lt; c &gt; d &quot;e&quot; &#39;f&#39;</p>\n');
    });

    test('comparisons and generics read as text', () => {
        expect(renderMarkdown('if a < b and List<String> x')).toBe(
            '<p>if a &lt; b and List&lt;String&gt; x</p>\n',
        );
    });

    test('HTML entities are kept', () => {
        expect(renderMarkdown('&amp; &copy; &#169; &#xA9;')).toBe('<p>&amp; &copy; &#169; &#xA9;</p>\n');
    });

    test('backslash escapes', () => {
        expect(renderMarkdown('\\*not italic\\* \\<b\\>')).toBe('<p>*not italic* &lt;b&gt;</p>\n');
    });

    test('other scripts and emoji', () => {
        expect(renderMarkdown('héllo 你好 🎉')).toBe('<p>héllo 你好 🎉</p>\n');
    });

    test('a partial message while streaming', () => {
        expect(renderMarkdown('**bold and `code')).toBe('<p>**bold and `code</p>\n');
        expect(tagNames(renderMarkdown('```js\nconst a'))).toContain('pre');
    });
});
