<?php
/**
 * QuizCraft - Gamification Engine
 * Manages XP, coins, levels, and achievements.
 */

/**
 * Defines the XP required for each level.
 * @return array XP thresholds indexed by level number.
 */
function get_level_map() {
    return [
        1 => 0,       // Rookie
        5 => 2500,    // Explorer
        10 => 8000,   // Scholar
        20 => 25000,  // Expert
        30 => 60000,  // Master
        50 => 150000, // Grand Scholar
    ];
}

/**
 * Awards XP to a user and checks for level-ups.
 * @param mysqli $conn
 * @param int $userId
 * @param int $xpGained
 */
function award_xp(mysqli $conn, int $userId, int $xpGained) {
    if ($xpGained <= 0) return;

    // Add XP
    db_exec($conn, 'UPDATE user_profiles SET xp = xp + ? WHERE user_id = ?', 'ii', [$xpGained, $userId]);

    // Check for level up
    $user = db_one($conn, 'SELECT level, xp FROM user_profiles WHERE user_id = ?', 'i', [$userId]);
    $levelMap = get_level_map();
    $currentLevel = (int) ($user['level'] ?? 1);
    $currentXp = (int) ($user['xp'] ?? 0);
    
    // Find the highest level the user has achieved based on their XP
    $newLevel = $currentLevel;
    foreach ($levelMap as $level => $xpThreshold) {
        if ($currentXp >= $xpThreshold && $level > $newLevel) {
            $newLevel = $level;
        }
    }
    
    // If their new calculated level is higher than their current one, update it
    if ($newLevel > $currentLevel) {
        db_exec($conn, 'UPDATE user_profiles SET level = ? WHERE user_id = ?', 'ii', [$newLevel, $userId]);
        notify_user(
            $conn,
            $userId,
            '🎉 Level Up!',
            'Congratulations, you have reached Level ' . $newLevel . '!',
            base_url('achievements.php'),
            'success'
        );
    }
}

/**
 * Awards coins to a user.
 * @param mysqli $conn
 * @param int $userId
 * @param int $coinsGained
 */
function award_coins(mysqli $conn, int $userId, int $coinsGained) {
    if ($coinsGained <= 0) return;
    db_exec($conn, 'UPDATE user_profiles SET coins = coins + ? WHERE user_id = ?', 'ii', [$coinsGained, $userId]);
}

/**
 * Deducts XP from a user (never drops below 0) and recalibrates level.
 * @param mysqli $conn
 * @param int $userId
 * @param int $xpLost
 */
function deduct_xp(mysqli $conn, int $userId, int $xpLost) {
    if ($xpLost <= 0) return;

    db_exec($conn, 'UPDATE user_profiles SET xp = GREATEST(0, xp - ?) WHERE user_id = ?', 'ii', [$xpLost, $userId]);

    $user = db_one($conn, 'SELECT level, xp FROM user_profiles WHERE user_id = ?', 'i', [$userId]);
    $levelMap = get_level_map();
    $currentXp = (int) ($user['xp'] ?? 0);
    $currentLevel = (int) ($user['level'] ?? 1);
    
    $newLevel = 1;
    foreach ($levelMap as $level => $xpThreshold) {
        if ($currentXp >= $xpThreshold && $level > $newLevel) {
            $newLevel = $level;
        }
    }
    if ($newLevel !== $currentLevel) {
        db_exec($conn, 'UPDATE user_profiles SET level = ? WHERE user_id = ?', 'ii', [$newLevel, $userId]);
    }
}

/**
 * Deducts coins from a user (never drops below 0).
 * @param mysqli $conn
 * @param int $userId
 * @param int $coinsLost
 */
function deduct_coins(mysqli $conn, int $userId, int $coinsLost) {
    if ($coinsLost <= 0) return;
    db_exec($conn, 'UPDATE user_profiles SET coins = GREATEST(0, coins - ?) WHERE user_id = ?', 'ii', [$coinsLost, $userId]);
}

/**
 * Checks for and grants achievements to a user.
 * @param mysqli $conn
 * @param int $userId
 * @param string $triggerKey The key for the event that triggered this check (e.g., 'quiz_passed').
 * @param array $context Additional data related to the trigger (e.g., ['result_id' => 123]).
 */
function check_and_grant_achievements(mysqli $conn, int $userId, string $triggerKey, array $context = []) {
    if ($triggerKey === 'quiz_completed') {
        $attemptCount = (int)db_scalar($conn, 'SELECT COUNT(*) FROM results WHERE user_id = ?', 'i', [$userId]);
        
        // First Victory
        if ($attemptCount === 1) {
            grant_achievement($conn, $userId, 'first_victory');
        }

        // Consistency Award (5 quizzes)
        if ($attemptCount === 5) {
            grant_achievement($conn, $userId, 'consistency_award');
        }

        // Perfect Accuracy
        if (isset($context['percentage']) && $context['percentage'] >= 100) {
            grant_achievement($conn, $userId, 'perfect_accuracy');
        }

        // 7-Day Streak
        $streak = current_streak($conn, $userId);
        if ($streak >= 7) {
            grant_achievement($conn, $userId, '7_day_streak');
        }

        // Knowledge Explorer (3 categories)
        $categories_count = (int)db_scalar($conn, 'SELECT COUNT(DISTINCT q.category_id) FROM results r JOIN quizzes q ON q.id = r.quiz_id WHERE r.user_id = ?', 'i', [$userId]);
        if ($categories_count >= 3) {
            grant_achievement($conn, $userId, 'knowledge_explorer');
        }

        // Skill-based rewards: speed is only rewarded when paired with accuracy.
        $resultId = (int)($context['result_id'] ?? 0);
        $timeSpent = (int)($context['time_spent_minutes'] ?? 0);
        $questionCount = (int)($context['total_questions'] ?? 0);
        if (isset($context['percentage']) && $context['percentage'] >= 90 && $timeSpent > 0 && $questionCount > 0 && $timeSpent <= max(2, (int)ceil($questionCount / 2))) {
            grant_achievement($conn, $userId, 'speed_solver');
        }

        if ($resultId > 0 && isset($context['percentage'])) {
            $previousPercentage = db_scalar($conn, 'SELECT percentage FROM results WHERE user_id = ? AND id < ? ORDER BY id DESC LIMIT 1', 'ii', [$userId, $resultId]);
            if ($previousPercentage !== null && (float)$context['percentage'] >= (float)$previousPercentage + 25) {
                grant_achievement($conn, $userId, 'comeback_achievement');
            }
        }

        $revisionCount = (int)db_scalar($conn, 'SELECT COUNT(*) FROM results WHERE user_id = ? AND quiz_id = ?', 'ii', [$userId, (int)($context['quiz_id'] ?? 0)]);
        if ($revisionCount >= 3) {
            grant_achievement($conn, $userId, 'revision_master');
        }

        $masteredTopics = (int)db_scalar($conn, 'SELECT COUNT(*) FROM user_mastery WHERE user_id = ? AND mastery_percentage >= 80', 'i', [$userId]);
        if ($masteredTopics >= 1) grant_achievement($conn, $userId, 'concept_mastery');
        if ($masteredTopics >= 3) grant_achievement($conn, $userId, 'mastery_collector');
    }

    if ($triggerKey === 'battle_won') {
        grant_achievement($conn, $userId, 'first_battle_win');
    }

    if ($triggerKey === 'tournament_champion') {
        grant_achievement($conn, $userId, 'tournament_champion');
    }

    if ($triggerKey === 'tournament_match_won') {
        grant_achievement($conn, $userId, 'tournament_fighter');
    }
}

/**
 * Updates a user's mastery level for a specific category.
 * Mastery is calculated as the average percentage of the last 5 attempts in that category.
 * @param mysqli $conn
 * @param int $userId
 * @param int $categoryId
 */
function update_mastery(mysqli $conn, int $userId, int $categoryId) {
    if ($userId <= 0 || $categoryId <= 0) return;

    $recent_results = db_all($conn, '
        SELECT percentage FROM results 
        WHERE user_id = ? AND quiz_id IN (SELECT id FROM quizzes WHERE category_id = ?)
        ORDER BY attempted_at DESC 
        LIMIT 5
    ', 'ii', [$userId, $categoryId]);

    if (!empty($recent_results)) {
        $percentages = array_column($recent_results, 'percentage');
        $new_mastery = array_sum($percentages) / count($percentages);

        db_exec($conn, 'INSERT INTO user_mastery (user_id, category_id, mastery_percentage) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE mastery_percentage = ?', 'iidd', [$userId, $categoryId, $new_mastery, $new_mastery]);
    }
}

/**
 * Grants an achievement to a user if not already earned.
 */
function grant_achievement(mysqli $conn, int $userId, string $achievementKey) {
    $achievement = db_one($conn, 'SELECT * FROM achievements WHERE achievement_key = ?', 's', [$achievementKey]);
    if (!$achievement) return;

    $achievementId = (int)$achievement['id'];
    $alreadyGranted = db_scalar($conn, 'SELECT COUNT(*) FROM user_achievements WHERE user_id = ? AND achievement_id = ?', 'ii', [$userId, $achievementId]);

    if (!$alreadyGranted) {
        db_exec($conn, 'INSERT INTO user_achievements (user_id, achievement_id) VALUES (?, ?)', 'ii', [$userId, $achievementId]);
        award_xp($conn, $userId, (int)$achievement['xp_reward']);
        award_coins($conn, $userId, (int)$achievement['coin_reward']);

        notify_user(
            $conn,
            $userId,
            '🏆 Achievement Unlocked!',
            'You earned the "' . $achievement['title'] . '" achievement.',
            base_url('achievements.php'),
            'success'
        );
    }
}

/** Consecutive-day practice streak ending today or yesterday. */
function current_streak(mysqli $conn, $userId)
{
    $days = db_all($conn, '
        SELECT DISTINCT DATE(attempted_at) AS d FROM results
        WHERE user_id = ? ORDER BY d DESC LIMIT 60', 'i', [(int) $userId]);
    if (!$days) {
        return 0;
    }
    $today  = new DateTime('today');
    $first  = new DateTime($days[0]['d']);
    $gap    = (int) $today->diff($first)->days;
    if ($gap > 1) {
        return 0;
    }
    $streak = 1;
    for ($i = 1; $i < count($days); $i++) {
        $prev = new DateTime($days[$i - 1]['d']);
        $cur  = new DateTime($days[$i]['d']);
        if ((int) $prev->diff($cur)->days === 1) {
            $streak++;
        } else {
            break;
        }
    }
    return $streak;
}

/**
 * Calculates a user's progress towards the next level.
 * @param array $user The user array, must contain 'level' and 'xp'.
 * @return array An array containing [current_level, next_level, progress_percent, xp_for_next_level].
 */
function get_level_progress(array $user): array
{
    $levelMap = get_level_map();
    $currentLevel = (int)$user['level'];
    $currentXp = (int)$user['xp'];

    $levelKeys = array_keys($levelMap);
    sort($levelKeys);

    $currentLevelXp = 0;
    $nextLevel = 0;
    $nextLevelXp = 0;

    foreach ($levelKeys as $level) {
        if ($level <= $currentLevel) {
            $currentLevelXp = $levelMap[$level];
        }
        if ($level > $currentLevel) {
            $nextLevel = $level;
            $nextLevelXp = $levelMap[$level];
            break;
        }
    }

    $xpForNextLevel = $nextLevelXp - $currentLevelXp;
    $xpIntoLevel = $currentXp - $currentLevelXp;
    $levelProgress = ($nextLevel > 0 && $xpForNextLevel > 0) ? round(($xpIntoLevel / $xpForNextLevel) * 100) : 100;

    return [$currentLevel, $nextLevel, $levelProgress, $nextLevelXp];
}
?>
