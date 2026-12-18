<?php
declare(strict_types=1);

/**
 * 実績条件を評価して、達成した実績を付与する。
 * achievement_conditions の各行を条件として扱い、AND/OR で評価する。
 */
function evaluateAchievementRules(PDO $pdo, int $studentId, ?int $qualificationId = null): array
{
    // v6: 新規に達成した実績名だけを返す（トースト表示用、最大2件）。ゲストや条件なしの場合は空配列。
    // ゲストまたは学生認証のないリクエストからは、実績の読み取り・書き込み処理自体を開始しない。
    if (!empty($_SESSION['is_guest']) || ($_SESSION['user_role'] ?? '') !== 'student'
        || !isset($_SESSION['user_id']) || !ctype_digit((string)$_SESSION['user_id'])
        || (int)$_SESSION['user_id'] !== $studentId || $studentId < 1) {
        return [];
    }
    try {
        $tableCheck = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
        $tableCheck->execute(['achievement_conditions']);
        if ((int)$tableCheck->fetchColumn() < 1) return [];
        $columnCheck = $pdo->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
        $columnCheck->execute(['achievements']);
        $achievementColumns = $columnCheck->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('condition_operator', $achievementColumns, true)) return [];

        $sql = 'SELECT id, qualification_id, condition_operator FROM achievements WHERE 1=1';
        $params = [];
        if ($qualificationId !== null && $qualificationId > 0) { $sql .= ' AND (qualification_id IS NULL OR qualification_id = ?)'; $params[] = $qualificationId; }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rules = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$rules) return [];

        // v6: 評価前の獲得済みIDを控え、評価後に増えた分だけを新規達成とする。
        $beforeStmt = $pdo->prepare('SELECT achievement_id FROM student_achievements WHERE student_id = ?');
        $beforeStmt->execute([$studentId]);
        $beforeIds = array_map('intval', $beforeStmt->fetchAll(PDO::FETCH_COLUMN));

        $conditionStmt = $pdo->prepare('SELECT condition_type, condition_target FROM achievement_conditions WHERE achievement_id = ? ORDER BY sort_order, id');
        $insert = $pdo->prepare('INSERT IGNORE INTO student_achievements (student_id, achievement_id, earned_at, progress_value) VALUES (?, ?, NOW(), ?)');
        $metricCache = [];

        foreach ($rules as $rule) {
            $achievementId = (int)$rule['id'];
            $scopeId = $rule['qualification_id'] === null ? null : (int)$rule['qualification_id'];
            if ($scopeId !== null && $qualificationId !== null && $scopeId !== $qualificationId) continue;
            $conditionStmt->execute([$achievementId]);
            $conditions = $conditionStmt->fetchAll(PDO::FETCH_ASSOC);
            if (!$conditions) continue; // 条件なしは手動付与
            $operator = strtoupper((string)($rule['condition_operator'] ?? 'AND')) === 'OR' ? 'OR' : 'AND';
            $results = [];
            $progressValues = [];
            foreach ($conditions as $condition) {
                $type = (string)$condition['condition_type'];
                $target = max(1, (int)$condition['condition_target']);
                $cacheKey = $type . ':' . ($scopeId === null ? 'all' : (string)$scopeId);
                if (!array_key_exists($cacheKey, $metricCache)) $metricCache[$cacheKey] = qqAchievementMetric($pdo, $studentId, $scopeId, $type);
                $metric = (int)$metricCache[$cacheKey];
                $met = $type === 'speed_best_time_ms' ? ($metric > 0 && $metric <= $target) : ($metric >= $target);
                $results[] = $met;
                $progressValues[] = $metric;
            }
            $earned = $operator === 'OR' ? in_array(true, $results, true) : !in_array(false, $results, true);
            if ($earned) $insert->execute([$studentId, $achievementId, max($progressValues ?: [0])]);
        }
        // v6: 今回の評価で増えた実績だけを名前で返す（トースト用、最大2件）。
        $afterStmt = $pdo->prepare('SELECT achievement_id FROM student_achievements WHERE student_id = ?');
        $afterStmt->execute([$studentId]);
        $newIds = array_values(array_diff(array_map('intval', $afterStmt->fetchAll(PDO::FETCH_COLUMN)), $beforeIds));
        if ($newIds === []) return [];
        $nameStmt = $pdo->prepare('SELECT name FROM achievements WHERE id IN (' . implode(',', array_fill(0, count($newIds), '?')) . ') ORDER BY id');
        $nameStmt->execute($newIds);
        return array_values(array_slice(array_map('strval', $nameStmt->fetchAll(PDO::FETCH_COLUMN)), 0, 2));
    } catch (Throwable $e) {
        error_log('Qualification Quest achievement evaluation error: ' . $e->getMessage());
    }
    return [];
}

function qqAchievementMetric(PDO $pdo, int $studentId, ?int $qualificationId, string $type): int
{
    $historyWhere = 'ah.student_id = ? AND ah.selected_answer > 0';
    $historyParams = [$studentId];
    $join = ' INNER JOIN questions q ON q.id = ah.question_id';
    if ($qualificationId !== null) { $historyWhere .= ' AND q.qualification_id = ?'; $historyParams[] = $qualificationId; }

    $simpleExpressions = [
        'answer_count' => 'COUNT(*)',
        'correct_count' => 'COALESCE(SUM(ah.is_correct = 1), 0)',
        'study_days' => 'COUNT(DISTINCT DATE(ah.answered_at))',
        'total_xp' => 'COALESCE(SUM(ah.xp_gained), 0)',
        'unique_questions' => 'COUNT(DISTINCT ah.question_id)',
    ];
    if (isset($simpleExpressions[$type])) {
        $sql = 'SELECT ' . $simpleExpressions[$type] . ' FROM answer_history ah' . $join . ' WHERE ' . $historyWhere;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($historyParams);
        return (int)$stmt->fetchColumn();
    }

    if ($type === 'correct_streak' || $type === 'endless_best_streak') {
        $questFilter = $type === 'endless_best_streak' ? " AND ah.quest_code = 'ENDLESS'" : '';
        $order = $type === 'endless_best_streak' ? 'ASC, ah.id ASC' : 'DESC, ah.id DESC';
        $sql = 'SELECT ah.is_correct FROM answer_history ah' . $join . ' WHERE ' . $historyWhere . $questFilter . ' ORDER BY ah.answered_at ' . $order;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($historyParams);
        $streak = 0;
        $best = 0;
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if ((int)$row['is_correct'] === 1) { $streak++; $best = max($best, $streak); }
            else $streak = 0;
        }
        return $type === 'correct_streak' ? $streak : $best;
    }

    $questTypes = [
        'ghost_answer_count' => 'GHOST',
        'practice_answer_count' => 'PRACTICE',
        'weakness_answer_count' => 'WEAKNESS',
        'endless_answer_count' => 'ENDLESS',
        'speed_answer_count' => 'SPEED',
    ];
    if (isset($questTypes[$type])) {
        $sql = 'SELECT COUNT(*) FROM answer_history ah' . $join . ' WHERE ' . $historyWhere . ' AND ah.quest_code = ?';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge($historyParams, [$questTypes[$type]]));
        return (int)$stmt->fetchColumn();
    }

    if ($type === 'speed_best_time_ms') {
        $sql = "SELECT COALESCE(MIN(ah.duration_ms), 0) FROM answer_history ah" . $join . " WHERE " . $historyWhere . " AND ah.quest_code = 'SPEED' AND ah.duration_ms > 0";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($historyParams);
        return (int)$stmt->fetchColumn();
    }

    if ($type === 'ghost_rating' || $type === 'ghost_win_streak') {
        $column = $type === 'ghost_rating' ? 'rating' : 'win_streak';
        $sql = 'SELECT COALESCE(MAX(' . $column . '), 0) FROM student_ghost_ratings WHERE student_id = ?';
        $params = [$studentId];
        if ($qualificationId !== null) { $sql .= ' AND qualification_id = ?'; $params[] = $qualificationId; }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }
    return 0;
}
