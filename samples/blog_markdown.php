<?php
declare(strict_types=1);

/**
 * Qualification Quest ブログ用 Markdown → HTML（軽量・依存なし）
 * サーバに Composer 等を入れられない前提の自前パーサ。対応する記法：
 * 見出し #〜####、太字 ** / __、斜体 * / _、取消 ~~、リンク [x](url)、
 * 画像 ![alt](url)、インラインコード `x`、コードブロック ```、引用 >、
 * 箇条書き - / *、番号付き 1.、水平線 ---、表（| 区切り）、段落・改行。
 * HTMLはすべてエスケープしてから変換する（script 等は出ない）。
 * 管理画面のライブプレビュー（blog_admin_edit.php 内のJS）も同じ記法に合わせる。
 */

function blog_markdown_escape(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function blog_markdown_inline(string $text): string
{
    // $text は呼び出し側で一度だけエスケープ済みの前提。ここでは再エスケープしない。
    // コードを先に退避する（中の * 等を変換しないため）
    $codes = [];
    $text = (string)preg_replace_callback(
        '/`([^`\n]+)`/',
        static function ($m) use (&$codes) {
            $i = count($codes);
            $codes[$i] = '<code>' . $m[1] . '</code>';
            return "\x00CODE{$i}\x00";
        },
        $text
    );
    // 画像 ![alt](url)
    $text = (string)preg_replace_callback(
        '/!\[([^\]]*)\]\(([^)\s]+)(?:\s+"[^"]*")?\)/',
        static function ($m) {
            $url = trim($m[2]);
            if (!blog_markdown_is_safe_url($url)) {
                return $m[0];
            }
            return '<img src="' . $url . '" alt="' . $m[1] . '" loading="lazy">';
        },
        $text
    );
    // リンク [text](url)
    $text = (string)preg_replace_callback(
        '/\[([^\]]+)\]\(([^)\s]+)(?:\s+"[^"]*")?\)/',
        static function ($m) {
            $url = trim($m[2]);
            if (!blog_markdown_is_safe_url($url)) {
                return $m[0];
            }
            $ext = str_starts_with($url, 'http://') || str_starts_with($url, 'https://');
            $rel = $ext ? ' rel="noopener noreferrer" target="_blank"' : '';
            return '<a href="' . $url . '"' . $rel . '>' . $m[1] . '</a>';
        },
        $text
    );
    // 太字・取消・斜体（順序に注意）
    $text = (string)preg_replace('/\*\*([^\*]+)\*\*/', '<strong>$1</strong>', $text);
    $text = (string)preg_replace('/__([^_]+)__/', '<strong>$1</strong>', $text);
    $text = (string)preg_replace('/~~([^~]+)~~/', '<del>$1</del>', $text);
    $text = (string)preg_replace('/\*([^\*\n]+)\*/', '<em>$1</em>', $text);
    $text = (string)preg_replace('/(?<!\w)_([^_\n]+)_(?!\w)/', '<em>$1</em>', $text);
    // コードを戻す
    foreach ($codes as $i => $code) {
        $text = str_replace("\x00CODE{$i}\x00", $code, $text);
    }
    return $text;
}

function blog_markdown_is_safe_url(string $url): bool
{
    if ($url === '' || str_contains($url, ' ') || str_contains($url, '"') || str_contains($url, "'")) {
        return false;
    }
    $lower = mb_strtolower($url, 'UTF-8');
    if (str_starts_with($lower, 'javascript:') || str_starts_with($lower, 'data:') || str_starts_with($lower, 'vbscript:')) {
        return false;
    }
    return (bool)preg_match('~^(https?://|/|blog_image\.php\?|#)~', $url);
}

/** Markdown → プレーンテキスト（抜粋・検索表示用）。 */
function blog_markdown_to_text(string $md): string
{
    $text = $md;
    $text = (string)preg_replace('/```[^\n]*\n.*?```/s', ' ', $text);
    // 見出し行と表の区切り行は抜粋に含めない（本文の書き出しから始める）
    $textLines = explode("\n", $text);
    $keptLines = [];
    foreach ($textLines as $textLine) {
        if (preg_match('/^#{1,4}\s+/', $textLine)) continue;
        if (str_contains($textLine, '-') && preg_match('/^\s*\|?[\s:|-]+\|?\s*$/', $textLine)) continue;
        $keptLines[] = $textLine;
    }
    $text = implode("\n", $keptLines);
    $text = (string)preg_replace('/!\[([^\]]*)\]\([^)]+\)/', '$1', $text);
    $text = (string)preg_replace('/\[([^\]]+)\]\([^)]+\)/', '$1', $text);
    $text = (string)preg_replace('/^[#>\-\*\d\. ]+/m', '', $text);
    $text = (string)preg_replace('/[*_`~|]/', '', $text);
    $text = (string)preg_replace('/\s+/u', ' ', $text);
    return trim($text);
}

function blog_markdown_to_html(string $md): string
{
    $md = str_replace(["\r\n", "\r"], "\n", $md);
    $lines = explode("\n", $md);
    $html = '';
    $inCode = false;
    $codeLang = '';
    $codeBuf = [];
    $para = [];
    $listType = null; // 'ul' | 'ol' | null
    $inQuote = false;

    $flushPara = static function () use (&$html, &$para): void {
        if ($para === []) {
            return;
        }
        $joined = implode("\n", $para);
        $html .= '<p>' . nl2br(blog_markdown_inline(blog_markdown_escape($joined)), false) . "</p>\n";
        $para = [];
    };
    $closeList = static function () use (&$html, &$listType): void {
        if ($listType !== null) {
            $html .= "</{$listType}>\n";
            $listType = null;
        }
    };
    $closeQuote = static function () use (&$html, &$inQuote): void {
        if ($inQuote) {
            $html .= "</blockquote>\n";
            $inQuote = false;
        }
    };

    $n = count($lines);
    for ($i = 0; $i < $n; $i++) {
        $line = $lines[$i];
        // コードブロック
        if (preg_match('/^```(\S*)\s*$/', $line, $m)) {
            if ($inCode) {
                $html .= '<pre><code>' . blog_markdown_escape(implode("\n", $codeBuf)) . "</code></pre>\n";
                $codeBuf = [];
                $inCode = false;
            } else {
                $flushPara();
                $closeList();
                $closeQuote();
                $inCode = true;
                $codeLang = $m[1];
                $codeBuf = [];
            }
            continue;
        }
        if ($inCode) {
            $codeBuf[] = $line;
            continue;
        }
        // 表（ヘッダ行 + 区切り行）
        if (str_contains($line, '|') && $i + 1 < $n && preg_match('/^\s*\|?[\s:|-]+\|?\s*$/', $lines[$i + 1]) && str_contains($lines[$i + 1], '-')) {
            $flushPara();
            $closeList();
            $closeQuote();
            $head = array_map('trim', explode('|', trim($line, " \t|")));
            $html .= "<table>\n<thead><tr>";
            foreach ($head as $cell) {
                $html .= '<th>' . blog_markdown_inline(blog_markdown_escape($cell)) . '</th>';
            }
            $html .= "</tr></thead>\n<tbody>\n";
            $i += 2;
            while ($i < $n && str_contains($lines[$i], '|') && trim($lines[$i]) !== '') {
                $cells = array_map('trim', explode('|', trim($lines[$i], " \t|")));
                $html .= '<tr>';
                foreach ($cells as $cell) {
                    $html .= '<td>' . blog_markdown_inline(blog_markdown_escape($cell)) . '</td>';
                }
                $html .= "</tr>\n";
                $i++;
            }
            $html .= "</tbody>\n</table>\n";
            $i--;
            continue;
        }
        // 見出し（# は h2 にする。記事タイトルが h1 のため）
        if (preg_match('/^(#{1,4})\s+(.+)$/', $line, $m)) {
            $flushPara();
            $closeList();
            $closeQuote();
            $level = min(4, strlen($m[1]) + 1);
            $html .= "<h{$level}>" . blog_markdown_inline(blog_markdown_escape(trim($m[2]))) . "</h{$level}>\n";
            continue;
        }
        // 水平線
        if (preg_match('/^\s*(---|\*\*\*|___)\s*$/', $line)) {
            $flushPara();
            $closeList();
            $closeQuote();
            $html .= "<hr>\n";
            continue;
        }
        // 引用
        if (preg_match('/^>\s?(.*)$/', $line, $m)) {
            $flushPara();
            $closeList();
            if (!$inQuote) {
                $html .= "<blockquote>\n";
                $inQuote = true;
            }
            $html .= '<p>' . blog_markdown_inline(blog_markdown_escape($m[1])) . "</p>\n";
            continue;
        }
        $closeQuote();
        // 箇条書き・番号付き
        if (preg_match('/^[-*]\s+(.+)$/', $line, $m) || preg_match('/^\d+[.)]\s+(.+)$/', $line, $m)) {
            $flushPara();
            $type = str_starts_with($line, '-') || str_starts_with($line, '*') ? 'ul' : 'ol';
            if ($listType !== $type) {
                $closeList();
                $html .= "<{$type}>\n";
                $listType = $type;
            }
            $html .= '<li>' . blog_markdown_inline(blog_markdown_escape($m[1])) . "</li>\n";
            continue;
        }
        if (trim($line) === '') {
            $flushPara();
            $closeList();
            continue;
        }
        $closeList();
        $para[] = $line;
    }
    $flushPara();
    $closeList();
    $closeQuote();
    if ($inCode) {
        $html .= '<pre><code>' . blog_markdown_escape(implode("\n", $codeBuf)) . "</code></pre>\n";
    }
    return $html;
}
