<?php
declare(strict_types=1);

/**
 * SQL練習レッスン定義（SELECT専用・全30問）。
 * 初級10問（20 EXP）・中級10問（30 EXP）・上級10問（50 EXP）。
 * 採点はSQL文字列の一致ではなく、解答例の実行結果とユーザーの実行結果の
 * 比較（行順不同・列順と値は一致）で行う。書き方が違っても正解になる。
 */

function qqSqlLessons(): array
{
    return [
        // ================= 初級（20 EXP） =================
        [
            'id' => 1,
            'tier' => '初級',
            'xp' => 20,
            'title' => 'テーブルを全部見る',
            'level' => 'SELECTの基本',
            'task' => 'employees テーブルの全列・全行を表示してください。',
            'hint' => 'SELECT * FROM テーブル名',
            'solution' => 'SELECT * FROM employees',
        ],
        [
            'id' => 2,
            'tier' => '初級',
            'xp' => 20,
            'title' => 'ほしい列だけ選ぶ',
            'level' => 'SELECTの基本',
            'task' => 'employees テーブルから、名前（name）と給与（salary）だけを、name, salary の順で表示してください。',
            'hint' => 'SELECT 列名, 列名 FROM テーブル名',
            'solution' => 'SELECT name, salary FROM employees',
        ],
        [
            'id' => 3,
            'tier' => '初級',
            'xp' => 20,
            'title' => '条件で絞る',
            'level' => 'WHERE',
            'task' => 'employees テーブルから、給与（salary）が 350000 以上の社員を、全列で表示してください。',
            'hint' => 'WHERE salary >= 350000',
            'solution' => 'SELECT * FROM employees WHERE salary >= 350000',
        ],
        [
            'id' => 4,
            'tier' => '初級',
            'xp' => 20,
            'title' => '並べ替える',
            'level' => 'ORDER BY',
            'task' => 'employees テーブルから名前と給与を表示し、給与が高い順に並べてください。列の順は name, salary です。',
            'hint' => 'ORDER BY salary DESC',
            'solution' => 'SELECT name, salary FROM employees ORDER BY salary DESC',
        ],
        [
            'id' => 5,
            'tier' => '初級',
            'xp' => 20,
            'title' => '条件を2つ組み合わせる',
            'level' => 'WHERE',
            'task' => 'employees テーブルから、開発部（department_id = 2）で、給与が 350000 以上の社員を全列で表示してください。',
            'hint' => 'WHERE department_id = 2 AND salary >= 350000',
            'solution' => 'SELECT * FROM employees WHERE department_id = 2 AND salary >= 350000',
        ],
        [
            'id' => 6,
            'tier' => '初級',
            'xp' => 20,
            'title' => 'あいまい検索',
            'level' => 'LIKE',
            'task' => 'employees テーブルから、名前に「田」を含む社員を全列で表示してください。',
            'hint' => "WHERE name LIKE '%田%'",
            'solution' => "SELECT * FROM employees WHERE name LIKE '%田%'",
        ],
        [
            'id' => 7,
            'tier' => '初級',
            'xp' => 20,
            'title' => '部署ごとの人数を数える',
            'level' => 'GROUP BY',
            'task' => 'employees テーブルを部署（department_id）ごとに集計し、部署と人数（COUNT(*)）を、department_id, 人数 の順で表示してください。人数の列には AS を付けて「人数」という名前にしてください。',
            'hint' => 'SELECT department_id, COUNT(*) AS 人数 FROM employees GROUP BY department_id',
            'solution' => 'SELECT department_id, COUNT(*) AS 人数 FROM employees GROUP BY department_id',
        ],
        [
            'id' => 8,
            'tier' => '初級',
            'xp' => 20,
            'title' => '部署ごとの平均給与',
            'level' => 'GROUP BY',
            'task' => 'employees テーブルを部署ごとに集計し、部署と平均給与（AVG(salary)）を、department_id, 平均給与 の順で表示してください。平均給与の列名は「平均給与」にしてください。',
            'hint' => 'SELECT department_id, AVG(salary) AS 平均給与 FROM employees GROUP BY department_id',
            'solution' => 'SELECT department_id, AVG(salary) AS 平均給与 FROM employees GROUP BY department_id',
        ],
        [
            'id' => 9,
            'tier' => '初級',
            'xp' => 20,
            'title' => 'テーブルをつなげる（JOIN）',
            'level' => 'JOIN',
            'task' => 'employees と departments を部署IDでつなげ、社員の名前と部署名を、name, 部署名 の順で表示してください。部署名の列名は「部署名」にしてください。',
            'hint' => 'FROM employees JOIN departments ON employees.department_id = departments.id',
            'solution' => 'SELECT employees.name AS name, departments.name AS 部署名 FROM employees JOIN departments ON employees.department_id = departments.id',
        ],
        [
            'id' => 10,
            'tier' => '初級',
            'xp' => 20,
            'title' => '部署ごとの売上合計',
            'level' => 'JOIN + GROUP BY',
            'task' => 'orders と products を商品IDでつなげ、商品ごとに「単価 × 数量」の合計を計算してください。商品名と合計金額を、name, 合計金額 の順で、合計金額が高い順に表示してください。',
            'hint' => 'SUM(products.price * orders.quantity) AS 合計金額 … GROUP BY products.name … ORDER BY 合計金額 DESC',
            'solution' => 'SELECT products.name AS name, SUM(products.price * orders.quantity) AS 合計金額 FROM orders JOIN products ON orders.product_id = products.id GROUP BY products.name ORDER BY 合計金額 DESC',
        ],
        // ================= 中級（30 EXP） =================
        [
            'id' => 11,
            'tier' => '中級',
            'xp' => 30,
            'title' => '重複をなくす',
            'level' => 'DISTINCT',
            'task' => 'employees テーブルから、社員がいる部署のID（department_id）を、重複なしで表示してください。',
            'hint' => 'SELECT DISTINCT department_id FROM employees',
            'solution' => 'SELECT DISTINCT department_id FROM employees',
        ],
        [
            'id' => 12,
            'tier' => '中級',
            'xp' => 30,
            'title' => '範囲で絞る',
            'level' => 'BETWEEN',
            'task' => 'employees テーブルから、給与（salary）が 300000 以上 350000 以下の社員を、全列で表示してください。',
            'hint' => 'WHERE salary BETWEEN 300000 AND 350000',
            'solution' => 'SELECT * FROM employees WHERE salary BETWEEN 300000 AND 350000',
        ],
        [
            'id' => 13,
            'tier' => '中級',
            'xp' => 30,
            'title' => 'いくつかの値に一致する',
            'level' => 'IN',
            'task' => 'employees テーブルから、営業部（department_id = 1）または総務部（department_id = 3）の社員を、全列で表示してください。',
            'hint' => 'WHERE department_id IN (1, 3)',
            'solution' => 'SELECT * FROM employees WHERE department_id IN (1, 3)',
        ],
        [
            'id' => 14,
            'tier' => '中級',
            'xp' => 30,
            'title' => '条件に合うものを数える',
            'level' => 'COUNT + WHERE',
            'task' => 'products テーブルから、在庫数（stock）が 50 以上の商品の数を数えてください。数の列名は「商品数」にしてください。',
            'hint' => 'SELECT COUNT(*) AS 商品数 FROM products WHERE stock >= 50',
            'solution' => 'SELECT COUNT(*) AS 商品数 FROM products WHERE stock >= 50',
        ],
        [
            'id' => 15,
            'tier' => '中級',
            'xp' => 30,
            'title' => '集計結果で絞る',
            'level' => 'HAVING',
            'task' => 'employees テーブルを部署ごとに集計し、平均給与が 330000 以上の部署だけを表示してください。列は department_id, 平均給与 の順で、平均給与の列名は「平均給与」にしてください。',
            'hint' => 'GROUP BY のあとに HAVING AVG(salary) >= 330000',
            'solution' => 'SELECT department_id, AVG(salary) AS 平均給与 FROM employees GROUP BY department_id HAVING AVG(salary) >= 330000',
        ],
        [
            'id' => 16,
            'tier' => '中級',
            'xp' => 30,
            'title' => '平均より給与が高い社員',
            'level' => '副問合せ',
            'task' => 'employees テーブルから、全体の平均給与より給与が高い社員を、全列で表示してください。平均給与は副問合せ（SELECT の中の SELECT）で求めてください。',
            'hint' => 'WHERE salary > (SELECT AVG(salary) FROM employees)',
            'solution' => 'SELECT * FROM employees WHERE salary > (SELECT AVG(salary) FROM employees)',
        ],
        [
            'id' => 17,
            'tier' => '中級',
            'xp' => 30,
            'title' => '条件で値を変える',
            'level' => 'CASE',
            'task' => 'employees テーブルの社員に、給与でランクを付けてください。給与が 350000 以上は「高」、300000 以上は「中」、それ以外は「低」です。名前とランクを、name, 給与ランク の順で表示してください。',
            'hint' => "CASE WHEN salary >= 350000 THEN '高' WHEN salary >= 300000 THEN '中' ELSE '低' END AS 給与ランク",
            'solution' => "SELECT name, CASE WHEN salary >= 350000 THEN '高' WHEN salary >= 300000 THEN '中' ELSE '低' END AS 給与ランク FROM employees",
        ],
        [
            'id' => 18,
            'tier' => '中級',
            'xp' => 30,
            'title' => '3つのテーブルをつなげる',
            'level' => 'JOIN × 2',
            'task' => 'orders と customers と products をつなげ、注文ごとに顧客名・商品名・数量を表示してください。列は 顧客名, 商品名, 数量 の順です。',
            'hint' => 'FROM orders JOIN customers ON orders.customer_id = customers.id JOIN products ON orders.product_id = products.id',
            'solution' => 'SELECT customers.name AS 顧客名, products.name AS 商品名, orders.quantity AS 数量 FROM orders JOIN customers ON orders.customer_id = customers.id JOIN products ON orders.product_id = products.id',
        ],
        [
            'id' => 19,
            'tier' => '中級',
            'xp' => 30,
            'title' => '注文を担当していない社員',
            'level' => 'NOT EXISTS',
            'task' => 'employees テーブルから、orders に1件も担当した注文がない社員の名前を表示してください。列名は name のままにしてください。',
            'hint' => 'WHERE NOT EXISTS (SELECT 1 FROM orders WHERE orders.employee_id = employees.id)',
            'solution' => 'SELECT name FROM employees WHERE NOT EXISTS (SELECT 1 FROM orders WHERE orders.employee_id = employees.id)',
        ],
        [
            'id' => 20,
            'tier' => '中級',
            'xp' => 30,
            'title' => '入社年だけ取り出す',
            'level' => '日付関数',
            'task' => 'employees テーブルから、社員の名前と入社年を表示してください。入社年は hire_date（例：2021-04-01）から年の部分だけを取り出します。列は name, 入社年 の順です。',
            'hint' => "strftime('%Y', hire_date) AS 入社年（または substr(hire_date, 1, 4)）",
            'solution' => "SELECT name, strftime('%Y', hire_date) AS 入社年 FROM employees",
        ],
        // ================= 上級（50 EXP） =================
        [
            'id' => 21,
            'tier' => '上級',
            'xp' => 50,
            'title' => '給与の順位を付ける',
            'level' => 'ウィンドウ関数',
            'task' => 'employees テーブルの社員に、給与が高い順の順位を付けてください。名前・給与・順位を、name, salary, 順位 の順で表示してください。',
            'hint' => 'RANK() OVER (ORDER BY salary DESC) AS 順位',
            'solution' => 'SELECT name, salary, RANK() OVER (ORDER BY salary DESC) AS 順位 FROM employees',
        ],
        [
            'id' => 22,
            'tier' => '上級',
            'xp' => 50,
            'title' => '集計を名前付きで使い回す',
            'level' => 'WITH（共通テーブル式）',
            'task' => 'WITH で「部署ごとの平均給与」を dept_avg という名前付きの集計にし、そこから平均給与が 330000 以上の部署だけを表示してください。列は department_id, 平均給与 の順です。',
            'hint' => 'WITH dept_avg AS (SELECT department_id, AVG(salary) AS 平均給与 FROM employees GROUP BY department_id) SELECT department_id, 平均給与 FROM dept_avg WHERE 平均給与 >= 330000',
            'solution' => 'WITH dept_avg AS (SELECT department_id, AVG(salary) AS 平均給与 FROM employees GROUP BY department_id) SELECT department_id, 平均給与 FROM dept_avg WHERE 平均給与 >= 330000',
        ],
        [
            'id' => 23,
            'tier' => '上級',
            'xp' => 50,
            'title' => '自分の部署の平均より高い社員',
            'level' => '相関副問合せ',
            'task' => 'employees テーブルから、自分の部署の平均給与より給与が高い社員を、全列で表示してください。副問合せの中で、外側の社員の部署（department_id）を使ってください。',
            'hint' => 'WHERE salary > (SELECT AVG(salary) FROM employees WHERE department_id = e.department_id) のように、外側に e という別名を付けます',
            'solution' => 'SELECT * FROM employees e WHERE salary > (SELECT AVG(salary) FROM employees WHERE department_id = e.department_id)',
        ],
        [
            'id' => 24,
            'tier' => '上級',
            'xp' => 50,
            'title' => '売上のトップ3',
            'level' => 'GROUP BY + LIMIT',
            'task' => 'orders と products を商品IDでつなげ、商品ごとの「単価 × 数量」の合計を計算し、合計金額が高い上位3商品だけを表示してください。列は name, 合計金額 の順で、合計金額が高い順です。',
            'hint' => 'GROUP BY products.name … ORDER BY 合計金額 DESC LIMIT 3',
            'solution' => 'SELECT products.name AS name, SUM(products.price * orders.quantity) AS 合計金額 FROM orders JOIN products ON orders.product_id = products.id GROUP BY products.name ORDER BY 合計金額 DESC LIMIT 3',
        ],
        [
            'id' => 25,
            'tier' => '上級',
            'xp' => 50,
            'title' => '0件の社員も表示する',
            'level' => 'LEFT JOIN',
            'task' => 'employees と orders をつなげ、社員ごとに担当した注文の件数を表示してください。注文が0件の社員も表示されるようにしてください。列は name, 注文件数 の順です。',
            'hint' => 'FROM employees LEFT JOIN orders ON orders.employee_id = employees.id … COUNT(orders.id) AS 注文件数 … GROUP BY employees.name',
            'solution' => 'SELECT employees.name AS name, COUNT(orders.id) AS 注文件数 FROM employees LEFT JOIN orders ON orders.employee_id = employees.id GROUP BY employees.name',
        ],
        [
            'id' => 26,
            'tier' => '上級',
            'xp' => 50,
            'title' => '2つの名簿を1つにする',
            'level' => 'UNION',
            'task' => 'employees の名前と customers の名前を、1つの一覧にまとめて表示してください。列名は「名前」にしてください。',
            'hint' => "SELECT name AS 名前 FROM employees UNION SELECT name AS 名前 FROM customers",
            'solution' => 'SELECT name AS 名前 FROM employees UNION SELECT name AS 名前 FROM customers',
        ],
        [
            'id' => 27,
            'tier' => '上級',
            'xp' => 50,
            'title' => '部署の給与合計を並べる',
            'level' => 'ウィンドウ関数',
            'task' => 'employees テーブルの社員ごとに、自分の部署の給与合計を並べて表示してください。名前・給与・部署給与合計を、name, salary, 部署給与合計 の順で表示してください。',
            'hint' => 'SUM(salary) OVER (PARTITION BY department_id) AS 部署給与合計',
            'solution' => 'SELECT name, salary, SUM(salary) OVER (PARTITION BY department_id) AS 部署給与合計 FROM employees',
        ],
        [
            'id' => 28,
            'tier' => '上級',
            'xp' => 50,
            'title' => '給与ランク別の人数',
            'level' => 'CASE + GROUP BY',
            'task' => 'employees テーブルを給与ランク別に集計してください。ランクは 350000 以上が「高」、300000 以上が「中」、それ以外が「低」です。ランクと人数を、給与ランク, 人数 の順で表示してください。',
            'hint' => "CASE WHEN salary >= 350000 THEN '高' WHEN salary >= 300000 THEN '中' ELSE '低' END AS 給与ランク … GROUP BY 給与ランク",
            'solution' => "SELECT CASE WHEN salary >= 350000 THEN '高' WHEN salary >= 300000 THEN '中' ELSE '低' END AS 給与ランク, COUNT(*) AS 人数 FROM employees GROUP BY 給与ランク",
        ],
        [
            'id' => 29,
            'tier' => '上級',
            'xp' => 50,
            'title' => '部署で一番給与が高い社員',
            'level' => '副問合せ + 集計',
            'task' => 'employees テーブルから、部署ごとに一番給与が高い社員の名前と給与を表示してください。列は name, salary の順です。',
            'hint' => 'WHERE (department_id, salary) IN (SELECT department_id, MAX(salary) FROM employees GROUP BY department_id)',
            'solution' => 'SELECT name, salary FROM employees WHERE (department_id, salary) IN (SELECT department_id, MAX(salary) FROM employees GROUP BY department_id)',
        ],
        [
            'id' => 30,
            'tier' => '上級',
            'xp' => 50,
            'title' => '100000円以上買った顧客',
            'level' => 'JOIN + GROUP BY + HAVING',
            'task' => 'orders と customers と products をつなげ、顧客ごとに「単価 × 数量」の合計を計算し、合計金額が 100000 以上の顧客だけを表示してください。列は 顧客名, 合計金額 の順で、合計金額が高い順です。',
            'hint' => 'GROUP BY customers.name … HAVING SUM(products.price * orders.quantity) >= 100000 … ORDER BY 合計金額 DESC',
            'solution' => 'SELECT customers.name AS 顧客名, SUM(products.price * orders.quantity) AS 合計金額 FROM orders JOIN customers ON orders.customer_id = customers.id JOIN products ON orders.product_id = products.id GROUP BY customers.name HAVING SUM(products.price * orders.quantity) >= 100000 ORDER BY 合計金額 DESC',
        ],
    ];
}

function qqSqlLessonById(int $id): ?array
{
    foreach (qqSqlLessons() as $lesson) {
        if ((int)$lesson['id'] === $id) {
            return $lesson;
        }
    }
    return null;
}

/** レッスンのEXP（初級20・中級30・上級50）。見つからなければ20。 */
function qqSqlLessonXp(int $id): int
{
    $lesson = qqSqlLessonById($id);
    return $lesson === null ? 20 : (int)$lesson['xp'];
}

/** レベル別の並び（左側の折りたたみ一覧で使う）。 */
function qqSqlTiers(): array
{
    return [
        ['tier' => '初級', 'xp' => 20, 'label' => '初級（20 EXP / 問）'],
        ['tier' => '中級', 'xp' => 30, 'label' => '中級（30 EXP / 問）'],
        ['tier' => '上級', 'xp' => 50, 'label' => '上級（50 EXP / 問）'],
    ];
}

/** スキーマ表示用のテーブル一覧（画面の「使えるテーブル」欄で使う）。 */
function qqSqlSchemaText(): string
{
    return <<<'TEXT'
departments（部署）
  id … 部署ID / name … 部署名

employees（社員）
  id … 社員ID / name … 名前 / department_id … 部署ID
  salary … 給与 / hire_date … 入社日

customers（顧客）
  id … 顧客ID / name … 会社名 / prefecture … 都道府県

products（商品）
  id … 商品ID / name … 商品名 / price … 単価 / stock … 在庫数

orders（注文）
  id … 注文ID / customer_id … 顧客ID / product_id … 商品ID
  employee_id … 担当社員ID / quantity … 数量 / order_date … 注文日
TEXT;
}
