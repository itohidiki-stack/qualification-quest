<?php
declare(strict_types=1);

/**
 * 問題の静的URL（SEO用）に関する共通処理。
 *
 * URL設計:
 *   /questions/                                   問題一覧（資格別ハブ）
 *   /questions/{qual}/                            資格別の試験回一覧
 *   /questions/{qual}/{session}/                  試験回別の問題一覧
 *   /questions/{qual}/{session}/{question_number}/ 問題個別ページ（問題文・選択肢・正解・解説）
 *
 * {qual}    : qqQualificationSlug() のスラッグ（it-passport / fe-a / fe-b / applied-information）
 * {session} : qqExamSessionSlug() のスラッグ（heisei21-spring など。資格内で一意になることを検証済み）
 *
 * 実体は questions.php で、.htaccess の RewriteRule がこの形のURLを questions.php に割り当てる。
 * DBの questions.id はURLに使わない（試験回＋問番号の方が検索クエリと一致しやすく、人にも読めるため）。
 */

require_once __DIR__ . '/question_image_store.php';

/** 資格ID => URLスラッグ */
function qqQualificationSlugs(): array
{
    return [
        1 => 'it-passport',
        2 => 'fe-a',
        3 => 'fe-b',
        5 => 'applied-information',
        6 => 'db-specialist', // 第48弾：IPA データベーススペシャリスト試験（登録後のIDが6であることを確認すること）
    ];
}

/** 資格ID => 短い表示名（タイトル等で使う） */
function qqQualificationShortNames(): array
{
    return [
        1 => 'ITパスポート',
        2 => '基本情報技術者試験 科目A',
        3 => '基本情報技術者試験 科目B',
        5 => '応用情報技術者試験 科目A',
        6 => 'データベーススペシャリスト試験', // 第48弾
    ];
}

function qqQualificationSlug(int $qualificationId): ?string
{
    $map = qqQualificationSlugs();
    return $map[$qualificationId] ?? null;
}

function qqQualificationIdFromSlug(string $slug): ?int
{
    $id = array_search($slug, qqQualificationSlugs(), true);
    return $id === false ? null : (int)$id;
}

/**
 * 試験回名（例:「平成21年度 春期分」「令和5年6月修了」「令和5年公開問題」）からURLスラッグを作る。
 * 同じ資格の中では一意になる（全151試験回で衝突なしを確認済み）。
 * 元号が取れない名前は session-{id} にフォールバックする。
 */
function qqExamSessionSlug(string $name, int $sessionId = 0): string
{
    $era = null;
    $year = null;
    if (preg_match('/(平成|令和)(元|[0-9]+)/u', $name, $m)) {
        $era = $m[1] === '平成' ? 'heisei' : 'reiwa';
        $year = $m[2] === '元' ? '1' : (string)(int)$m[2];
    }
    if ($era === null) {
        return $sessionId > 0 ? 'session-' . $sessionId : 'session';
    }
    $parts = [$era . $year];
    if (str_contains($name, '春期')) {
        $parts[] = 'spring';
    } elseif (str_contains($name, '秋期')) {
        $parts[] = 'autumn';
    }
    if (str_contains($name, '特別')) {
        $parts[] = 'special';
    }
    if (str_contains($name, '公開問題')) {
        $parts[] = 'public';
    }
    if (preg_match('/([0-9]+)月/u', $name, $mm)) {
        $parts[] = 'month' . (int)$mm[1];
    }
    if (str_contains($name, '修了')) {
        $parts[] = 'completion';
    }
    return implode('-', $parts);
}

/** 相対パス（サイトルート基準）で問題まわりのURLを組み立てる。末尾スラッシュ付きが正規形。 */
function qqQuestionsIndexPath(): string
{
    return 'questions/';
}

function qqQualificationQuestionsPath(int $qualificationId): ?string
{
    $slug = qqQualificationSlug($qualificationId);
    return $slug === null ? null : 'questions/' . $slug . '/';
}

function qqExamSessionPath(int $qualificationId, string $sessionName, int $sessionId = 0): ?string
{
    $base = qqQualificationQuestionsPath($qualificationId);
    if ($base === null) return null;
    return $base . qqExamSessionSlug($sessionName, $sessionId) . '/';
}

function qqQuestionPath(int $qualificationId, string $sessionName, int $sessionId, int $questionNumber): ?string
{
    $base = qqExamSessionPath($qualificationId, $sessionName, $sessionId);
    if ($base === null) return null;
    return $base . $questionNumber . '/';
}

/** questions.choices（JSON配列）を文字列の配列にする。壊れたJSONは空配列。 */
function qqDecodeChoices(?string $json): array
{
    if ($json === null || trim($json) === '') return [];
    $items = json_decode($json, true);
    if (!is_array($items)) return [];
    $choices = [];
    foreach ($items as $item) {
        if (is_string($item) || is_numeric($item)) {
            $choices[] = (string)$item;
        }
    }
    return $choices;
}

/** 選択肢のラベル（ア・イ・ウ・エ…）。5つ以上は数字にフォールバック。 */
function qqChoiceLabel(int $index): string
{
    $labels = ['ア', 'イ', 'ウ', 'エ', 'オ', 'カ', 'キ', 'ク'];
    return $labels[$index] ?? (string)($index + 1);
}

/**
 * questions.images（JSON）を表示用に整える。
 * student_practice.php の decodeQuestionImages() と同じ検証（形式・サイズ上限）を行う。
 * 新形式（第45弾の移行後）の file 参照は実ファイルがあれば uploads/ のURLを返し、
 * 実ファイルが無い場合だけ旧形式の data URI にフォールバックする。
 */
function qqDecodeQuestionImages(?string $json): array
{
    if ($json === null || trim($json) === '') return [];
    $items = json_decode($json, true);
    if (!is_array($items)) return [];
    if (isset($items['data']) || isset($items['src']) || isset($items['base64'])) $items = [$items];
    $images = [];
    foreach ($items as $item) {
        if (is_string($item)) {
            $dataUri = $item;
            $alt = '';
            $figureLabel = '図' . (count($images) + 1);
        } elseif (is_array($item)) {
            $alt = trim((string)($item['alt'] ?? ''));
            $figureLabel = trim((string)($item['figure_label'] ?? ''));
            if ($figureLabel === '') $figureLabel = '図' . (count($images) + 1);
            // 新形式（第45弾の移行後）：file 参照。実ファイルがあれば uploads/ のURLを使う。
            $fileSrc = function_exists('qqImageItemSrc') ? qqImageItemSrc($item) : null;
            if (is_string($fileSrc) && str_starts_with($fileSrc, 'uploads/')) {
                $images[] = ['src' => $fileSrc, 'alt' => $alt, 'label' => $figureLabel];
                if (count($images) >= 8) break;
                continue;
            }
            $dataUri = trim((string)($item['data'] ?? $item['src'] ?? ''));
            if ($dataUri === '' && !empty($item['base64'])) {
                $mime = strtolower(trim((string)($item['mime_type'] ?? 'image/png')));
                if (in_array($mime, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true)) {
                    $dataUri = 'data:' . $mime . ';base64,' . preg_replace('/\s+/', '', (string)$item['base64']);
                }
            }
        } else {
            continue;
        }
        if (!preg_match('/^data:(image\/(?:png|jpeg|gif|webp));base64,([A-Za-z0-9+\/=]+)$/i', $dataUri, $matches)) continue;
        $binary = base64_decode($matches[2], true);
        if ($binary === false || $binary === '' || strlen($binary) > 8 * 1024 * 1024) continue;
        $images[] = ['src' => 'data:' . strtolower($matches[1]) . ';base64,' . base64_encode($binary), 'alt' => $alt, 'label' => $figureLabel];
        if (count($images) >= 8) break;
    }
    return $images;
}

/**
 * questions.source を「表示テキスト」と「出典URL」に分ける。
 * 形式は主に Markdownリンク形式: [URL](URL)\n試験回: ...\n問題番号: N
 * （student_practice.php の renderQuestionSource() と同じ前提）
 */
function qqParseQuestionSource(?string $source): array
{
    $source = trim((string)$source);
    if ($source === '') return ['text' => '', 'url' => ''];
    $url = '';
    if (preg_match('~\((https?://[^)\s]+)\)~i', $source, $m)) {
        $url = trim($m[1]);
    } elseif (preg_match('~(https?://[^\s]+)~i', $source, $m)) {
        $url = trim($m[1]);
    }
    $text = (string)preg_replace('~\[[^\]]*\]\(\s*https?://[^)\s]+\s*\)~i', '', $source);
    $text = (string)preg_replace('~https?://[^\s]+~i', '', $text);
    $text = trim((string)preg_replace('/\n{2,}/', "\n", $text));
    if ($text === '') $text = $url !== '' ? 'IPA公式問題ページ' : $source;
    return ['text' => $text, 'url' => $url];
}

/** 問題文をメタ説明・一覧の抜粋用に短くする（改行・連続空白を畳む）。 */
function qqExcerpt(string $text, int $maxChars): string
{
    $text = trim((string)preg_replace('/\s+/u', ' ', $text));
    if (mb_strlen($text, 'UTF-8') <= $maxChars) return $text;
    return mb_substr($text, 0, $maxChars, 'UTF-8') . '…';
}

/** 大分類（category_major）名 => URLスラッグ。未知の名前は major-{id}。 */
function qqMajorCategorySlugs(): array
{
    return [
        'ストラテジ系' => 'strategy',
        'マネジメント系' => 'management',
        'テクノロジ系' => 'technology',
        '基礎理論' => 'basic-theory',
        'コンピュータシステム' => 'computer-system',
        '技術要素' => 'technology-elements',
        '開発技術' => 'development',
        'プロジェクトマネジメント' => 'project-management',
        'サービスマネジメント' => 'service-management',
        'システム戦略' => 'system-strategy',
        '経営戦略' => 'business-strategy',
        '企業と法務' => 'business-and-law',
    ];
}

function qqMajorCategorySlug(string $name, int $majorId): string
{
    $map = qqMajorCategorySlugs();
    return $map[trim($name)] ?? 'major-' . $majorId;
}

/** 分野別（大分類）ページの相対パス */
function qqMajorCategoryPath(int $qualificationId, string $majorName, int $majorId): ?string
{
    $base = qqQualificationQuestionsPath($qualificationId);
    if ($base === null) return null;
    return $base . 'category/' . qqMajorCategorySlug($majorName, $majorId) . '/';
}

/** 問題の図の実URL（相対パス）。$index は1始まり。 */
function qqQuestionImagePath(int $questionId, int $index): string
{
    return 'questions/img/' . $questionId . '/' . $index . '/';
}

/** questions.images の画像枚数だけを数える（本文のデコードはしない）。 */
function qqCountQuestionImages(?string $json): int
{
    if ($json === null || trim($json) === '') return 0;
    $items = json_decode($json, true);
    if (!is_array($items)) return 0;
    if (isset($items['data']) || isset($items['src']) || isset($items['base64'])) return 1;
    return min(count($items), 8);
}
