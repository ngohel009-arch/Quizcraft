<?php
/**
 * QuizCraft - AI helper (OpenAI-compatible chat completions)
 */
require_once __DIR__ . '/../config/ai.php';

/** Is a live model configured? */
function ai_configured()
{
    return defined('AI_API_KEY') && trim(AI_API_KEY) !== '';
}

/**
 * Sends a JSON POST request using cURL when loaded, or PHP stream context as fallback.
 * @return array ['body'=>string|false, 'status'=>int, 'error'=>string]
 */
function ai_http_post_json(string $url, array $payload, int $timeout = 30): array
{
    $jsonBody = json_encode($payload);
    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . AI_API_KEY,
    ];
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_POSTFIELDS     => $jsonBody,
        ]);
        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        return ['body' => $body, 'status' => $status, 'error' => $err];
    }

    $ctx = stream_context_create([
        'http' => [
            'method'        => 'POST',
            'header'        => implode("\r\n", $headers) . "\r\n",
            'content'       => $jsonBody,
            'timeout'       => $timeout,
            'ignore_errors' => true,
        ],
        'ssl' => [
            'verify_peer'      => true,
            'verify_peer_name' => true,
        ],
    ]);
    $body = @file_get_contents($url, false, $ctx);
    $status = 0;
    $respHeaders = function_exists('http_get_last_response_headers')
        ? http_get_last_response_headers()
        : ($http_response_header ?? []);
    if (is_array($respHeaders)) {
        foreach ($respHeaders as $hdr) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $hdr, $m)) {
                $status = (int)$m[1];
                break;
            }
        }
    }
    $err = ($body === false) ? (error_get_last()['message'] ?? 'HTTP stream request failed') : '';
    return ['body' => $body, 'status' => $status, 'error' => $err];
}

/**
 * Generate MCQ Questions using AI
 *
 * @param string $topic
 * @param int    $count
 * @param string $difficulty
 * @return array|null
 */
function ai_generate_mcqs($topic, $count = 5, $difficulty = 'medium')
{
    if (!defined('AI_API_KEY') || AI_API_KEY == '') {
        return null;
    }

    $prompt = "
Generate {$count} multiple choice questions.

Topic: {$topic}
Difficulty: {$difficulty}

Rules:
- Return ONLY valid JSON.
- No markdown.
- No explanation outside JSON.
- Exactly {$count} questions.

JSON Format:

[
 {
   \"question\":\"Question text\",
   \"options\":[
      \"Option A\",
      \"Option B\",
      \"Option C\",
      \"Option D\"
   ],
   \"correct_index\":0,
   \"explanation\":\"Short explanation\"
 }
]

correct_index must be 0,1,2 or 3.
";

    $postData = [
        "model" => AI_MODEL,
        "messages" => [
            [
                "role" => "system",
                "content" => "You are an expert quiz generator."
            ],
            [
                "role" => "user",
                "content" => $prompt
            ]
        ],
        "temperature" => 0.7
    ];

    $resp = ai_http_post_json(AI_API_URL, $postData, 60);
    if ($resp['body'] === false || $resp['status'] >= 400) {
        return null;
    }
    $response = $resp['body'];

    $result = json_decode($response, true);

    if (!isset($result['choices'][0]['message']['content'])) {
        return null;
    }

    $content = trim($result['choices'][0]['message']['content']);

    // Remove markdown if AI returns it
    $content = preg_replace('/^```json/i', '', $content);
    $content = preg_replace('/^```/i', '', $content);
    $content = preg_replace('/```$/', '', $content);
    $content = trim($content);

    $questions = json_decode($content, true);

    if (!is_array($questions)) {
        return null;
    }

    return $questions;
}

/**
 * Send a chat request.
 * @param array $messages [['role'=>'user','content'=>'...'], ...]
 * @return array ['ok'=>bool, 'text'=>string, 'error'=>string|null, 'demo'=>bool]
 */
function ai_chat(array $messages)
{
    if (!ai_configured()) {
        return ['ok' => true, 'demo' => true, 'error' => null, 'text' => ai_demo_answer($messages)];
    }

    $payload = [
        'model'    => AI_MODEL,
        'messages' => $messages,
    ];
    /* GPT-5 family on chat-completions must disable reasoning explicitly. */
    if (stripos(AI_MODEL, 'gpt-5') !== false) {
        $payload['reasoning_effort'] = 'none';
    }

    $httpRes = ai_http_post_json(AI_API_URL, $payload, (int)AI_TIMEOUT);
    $body   = $httpRes['body'];
    $status = $httpRes['status'];
    $curlEr = $httpRes['error'];

    if ($body === false) {
        return ['ok' => false, 'demo' => false, 'text' => '', 'error' => 'Network error: ' . $curlEr];
    }
    if ($status === 429) {
        return ['ok' => false, 'demo' => false, 'text' => '', 'error' => 'AI rate limit reached. Please try again in a minute.'];
    }
    if ($status === 402) {
        return ['ok' => false, 'demo' => false, 'text' => '', 'error' => 'AI credits exhausted. Add credits to your AI account.'];
    }
    $json = json_decode($body, true);
    if ($status >= 400 || !isset($json['choices'][0]['message']['content'])) {
        $msg = $json['error']['message'] ?? ('AI request failed with status ' . $status);
        return ['ok' => false, 'demo' => false, 'text' => '', 'error' => $msg];
    }

    return ['ok' => true, 'demo' => false, 'error' => null, 'text' => trim($json['choices'][0]['message']['content'])];
}

/** Offline study guide used when no API key is configured. */
function ai_demo_answer(array $messages)
{
    $last = '';
    foreach (array_reverse($messages) as $m) {
        if (($m['role'] ?? '') === 'user') {
            $last = trim($m['content']);
            break;
        }
    }
    $topic = $last !== '' ? $last : 'this topic';
    if (mb_strlen($topic) > 90) {
        $topic = mb_substr($topic, 0, 90) . '...';
    }
    return "**Offline study mode**\n\n"
        . "A live AI key is not configured yet, so here is a structured way to work through **" . $topic . "**:\n\n"
        . "1. **Define it** - write the concept in one sentence in your own words.\n"
        . "2. **Break it down** - list the 3-4 sub-ideas it depends on.\n"
        . "3. **Worked example** - solve one textbook example slowly, writing every step.\n"
        . "4. **Self-test** - attempt the related QuizCraft quiz and review the wrong answers.\n"
        . "5. **Teach it back** - explain the idea aloud without notes; gaps show up instantly.\n\n"
        . "_Add your API key in `config/ai.php` to get full AI answers._";
}

/** Very small markdown -> safe HTML renderer for AI output. */
function ai_markdown($text)
{
    $out = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    $out = preg_replace('/```(.*?)```/s', '<pre class="qc-ai-pre">$1</pre>', $out);
    $out = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $out);
    $out = preg_replace('/(?<!\*)\*([^*\n]+)\*(?!\*)/', '<em>$1</em>', $out);
    $out = preg_replace('/`([^`\n]+)`/', '<code>$1</code>', $out);
    return nl2br($out);
}

/** Ensure daily AI usage tracking table exists */
function ai_ensure_usage_table(mysqli $conn)
{
    // Schema is provisioned by database/quizcraft_final.sql or the explicit upgrade.
    return;
}

/** Get AI limit and usage details for a user today */
function ai_get_usage_info(mysqli $conn, $userId)
{
    ai_ensure_usage_table($conn);
    $userId = (int) $userId;
    $baseLimit = defined('AI_DAILY_LIMIT') ? (int) AI_DAILY_LIMIT : 40;

    $used = 0;
    $bonus = 0;
    $isUnlimited = false;

    try {
        $row = db_one($conn, 'SELECT questions_used, bonus_questions, is_unlimited FROM ai_daily_usage WHERE user_id = ? AND usage_date = CURDATE()', 'i', [$userId]);
        if ($row) {
            $used = (int) $row['questions_used'];
            $bonus = (int) $row['bonus_questions'];
            $isUnlimited = !empty($row['is_unlimited']);
        } else {
            // Check legacy chat count for today if no record in ai_daily_usage yet
            $legacyCount = (int) db_scalar(
                $conn,
                'SELECT COUNT(*) FROM ai_chats WHERE user_id = ? AND role = "user" AND DATE(created_at) = CURDATE()',
                'i',
                [$userId]
            );
            if ($legacyCount > 0) {
                $used = $legacyCount;
                db_exec($conn, 'INSERT INTO ai_daily_usage (user_id, usage_date, questions_used, bonus_questions, is_unlimited) VALUES (?, CURDATE(), ?, 0, 0) ON DUPLICATE KEY UPDATE questions_used = GREATEST(questions_used, ?)', 'iii', [$userId, $legacyCount, $legacyCount]);
            }
        }
    } catch (Throwable $e) {
        $used = 0;
    }

    $coins = 0;
    try {
        $userRow = db_one($conn, 'SELECT coins FROM user_profiles WHERE user_id = ?', 'i', [$userId]);
        $coins = (int) ($userRow['coins'] ?? 0);
    } catch (Throwable $e) {}

    $totalLimit = ($baseLimit === 0 || $isUnlimited) ? 0 : ($baseLimit + $bonus);
    $canAsk = ($baseLimit === 0 || $isUnlimited) || ($used < $totalLimit);
    $remaining = ($baseLimit === 0 || $isUnlimited) ? 999999 : max(0, $totalLimit - $used);

    return [
        'used'         => $used,
        'bonus'        => $bonus,
        'is_unlimited' => $isUnlimited,
        'base_limit'   => $baseLimit,
        'total_limit'  => $totalLimit,
        'remaining'    => $remaining,
        'can_ask'      => $canAsk,
        'coins'        => $coins
    ];
}

/** Grant unlimited AI questions for today */
function ai_grant_unlimited_today(mysqli $conn, $userId)
{
    ai_ensure_usage_table($conn);
    $userId = (int) $userId;
    try {
        db_exec(
            $conn,
            'INSERT INTO ai_daily_usage (user_id, usage_date, questions_used, bonus_questions, is_unlimited)
             VALUES (?, CURDATE(), 0, 0, 1)
             ON DUPLICATE KEY UPDATE is_unlimited = 1',
            'i',
            [$userId]
        );
    } catch (Throwable $e) {}
    return ai_get_usage_info($conn, $userId);
}

/** Count today's AI messages for a user (persisted across chat clear/history deletions) */
function ai_used_today(mysqli $conn, $userId)
{
    $info = ai_get_usage_info($conn, $userId);
    return (int) $info['used'];
}

/** Record one AI usage persistently (never reset on clearing chat or refreshing) */
function ai_record_usage(mysqli $conn, $userId)
{
    ai_ensure_usage_table($conn);
    $userId = (int) $userId;
    try {
        db_exec(
            $conn,
            'INSERT INTO ai_daily_usage (user_id, usage_date, questions_used, bonus_questions) 
             VALUES (?, CURDATE(), 1, 0) 
             ON DUPLICATE KEY UPDATE questions_used = questions_used + 1',
            'i',
            [$userId]
        );
    } catch (Throwable $e) {}
    return ai_get_usage_info($conn, $userId);
}

/** Defined coin refill packages */
function ai_get_coin_packages()
{
    return [
        'pack_5' => [
            'key'         => 'pack_5',
            'name'        => 'Starter Boost',
            'questions'   => 5,
            'cost'        => 20,
            'badge'       => 'Quick Refill',
            'badge_color' => 'bg-info text-dark',
            'desc'        => '+5 extra questions for today',
            'icon'        => 'bi-lightning-charge-fill'
        ],
        'pack_15' => [
            'key'         => 'pack_15',
            'name'        => 'Study Sprint',
            'questions'   => 15,
            'cost'        => 50,
            'badge'       => 'Popular',
            'badge_color' => 'bg-warning text-dark',
            'desc'        => '+15 extra questions for deep study',
            'icon'        => 'bi-fire'
        ],
        'pack_30' => [
            'key'         => 'pack_30',
            'name'        => 'Exam Master',
            'questions'   => 30,
            'cost'        => 90,
            'badge'       => 'Best Value',
            'badge_color' => 'bg-success text-white',
            'desc'        => '+30 extra questions for exam prep',
            'icon'        => 'bi-stars'
        ]
    ];
}

/** Buy bonus AI questions using user\'s coins */
function ai_buy_bonus_limit(mysqli $conn, $userId, $packageKey)
{
    ai_ensure_usage_table($conn);
    $userId = (int) $userId;
    $packages = ai_get_coin_packages();

    if (!isset($packages[$packageKey])) {
        return ['ok' => false, 'error' => 'Invalid recharge package selected.'];
    }

    $pkg = $packages[$packageKey];
    $cost = (int) $pkg['cost'];
    $extraQuestions = (int) $pkg['questions'];

    // Check user coins
    $user = db_one($conn, 'SELECT u.name, COALESCE(p.coins, 0) AS coins FROM users u LEFT JOIN user_profiles p ON p.user_id = u.id WHERE u.id = ?', 'i', [$userId]);
    if (!$user) {
        return ['ok' => false, 'error' => 'User not found.'];
    }

    $userCoins = (int) ($user['coins'] ?? 0);
    if ($userCoins < $cost) {
        return [
            'ok' => false,
            'error' => "Not enough coins. You need {$cost} coins, but you currently have {$userCoins} coins."
        ];
    }

    // Deduct coins
    db_exec($conn, 'UPDATE user_profiles SET coins = coins - ? WHERE user_id = ?', 'ii', [$cost, $userId]);

    // Add bonus questions to ai_daily_usage for today
    db_exec(
        $conn,
        'INSERT INTO ai_daily_usage (user_id, usage_date, questions_used, bonus_questions)
         VALUES (?, CURDATE(), 0, ?)
         ON DUPLICATE KEY UPDATE bonus_questions = bonus_questions + ?',
        'iii',
        [$userId, $extraQuestions, $extraQuestions]
    );

    // Fetch updated usage info
    $updatedInfo = ai_get_usage_info($conn, $userId);

    // Create a student notification
    if (function_exists('notify_user')) {
        notify_user(
            $conn,
            $userId,
            '⚡ AI Limit Extended',
            "You unlocked +{$extraQuestions} AI questions for {$cost} coins.",
            base_url('ai_tutor.php'),
            'success'
        );
    }

    return [
        'ok'           => true,
        'message'      => "Successfully unlocked +{$extraQuestions} questions for {$cost} coins!",
        'package'      => $pkg,
        'bonus_added'  => $extraQuestions,
        'coins_spent'  => $cost,
        'coins_left'   => $updatedInfo['coins'],
        'used'         => $updatedInfo['used'],
        'total_limit'  => $updatedInfo['total_limit'],
        'remaining'    => $updatedInfo['remaining']
    ];
}

/** Persist one message of a tutor conversation. */
function ai_log(mysqli $conn, $userId, $role, $content, $topic = '')
{
    try {
        db_exec(
            $conn,
            'INSERT INTO ai_chats (user_id, role, content, topic) VALUES (?,?,?,?)',
            'isss',
            [(int) $userId, $role, $content, $topic]
        );
    } catch (Throwable $e) {
        /* logging is best-effort */
    }
}

/**
 * AI Cosmetic Item Generator (Avatars, Frames, Badges)
 * Generates structured cosmetic metadata based on natural language prompts
 *
 * @param string $prompt Natural language description
 * @param array  $options ['item_type' => 'auto|avatar|frame|badge', 'department_name' => string, 'college_name' => string]
 * @return array
 */
function ai_generate_cosmetic(string $prompt, array $options = []): array
{
    $requestedType = strtolower(trim($options['item_type'] ?? 'auto'));
    $deptName = trim($options['department_name'] ?? '');
    $collegeName = trim($options['college_name'] ?? '');

    $systemInstruction = "You are an expert game designer & UI artist for QuizCraft, an academic quiz platform for students.
Your task is to design a unique, exciting, and high-quality student reward (Avatar, Glowing Animated Frame, or Cosmetic Badge) based on the user's prompt.

Available Frame Presets:
- frame-department-tech: Cyan/emerald glowing matrix circuit (ideal for Tech, CS, Coding, Cyber, Robotics, Engineering)
- frame-department-gold: Gold glowing academic laurel crest (ideal for Honors, Valedictorian, Top Ranks, Awards)
- frame-neon-blue: Electric neon cyan pulse glow
- frame-cyber-purple: Cyberpunk violet/magenta synthwave glow
- frame-gold-legend: 24K gold radiant shimmer
- frame-emerald-fire: Intense emerald/lime fire glow
- frame-crimson-flame: Blazing crimson/amber inferno
- frame-cosmic-galaxy: Purple-blue cosmic starfield glow
- frame-rainbow-chroma: RGB gamer animated rainbow border
- frame-diamond-frost: Icy blue-white sparkling diamond shimmer

Available Badge Color Themes:
- cyber, cyan, gold, emerald, ruby, diamond, amber, indigo, purple

Available Avatar Styles (for DiceBear SVG):
- bottts, pixel-art, adventurer, lorelei, notionists, big-smile, identicon, avataaars

Available Bootstrap Icons:
- bi-laptop, bi-code-slash, bi-cpu, bi-robot, bi-stars, bi-award, bi-shield-check, bi-terminal, bi-fire, bi-gem, bi-trophy, bi-lightning-charge, bi-mortarboard, bi-check-circle, bi-magic, bi-rocket-takeoff

RULES:
1. Return ONLY valid, raw JSON (no markdown formatting, no code fences, no extra text).
2. Follow this exact JSON schema:
{
  \"name\": \"Creative Item Name (max 35 chars)\",
  \"item_type\": \"avatar|frame|badge\",
  \"description\": \"Inspiring and crisp description (max 120 chars)\",
  \"cost\": 50 to 350,
  \"rarity\": \"common|rare|epic|legendary\",
  \"item_value\": \"frame-class-name OR badge-color-name OR dicebear-url\",
  \"icon\": \"bi-icon-name\"
}";

    $userContent = "Create a cosmetic reward based on this prompt: \"{$prompt}\"\n";
    if ($requestedType !== 'auto' && in_array($requestedType, ['avatar', 'frame', 'badge'], true)) {
        $userContent .= "Enforce Item Type: {$requestedType}\n";
    }
    if ($deptName !== '') {
        $userContent .= "Context Department: {$deptName}\n";
    }
    if ($collegeName !== '') {
        $userContent .= "Context College: {$collegeName}\n";
    }

    $result = null;

    if (ai_configured()) {
        $messages = [
            ['role' => 'system', 'content' => $systemInstruction],
            ['role' => 'user', 'content' => $userContent]
        ];

        $payload = [
            'model' => AI_MODEL,
            'messages' => $messages,
            'temperature' => 0.75,
        ];
        if (stripos(AI_MODEL, 'gpt-5') !== false) {
            $payload['reasoning_effort'] = 'none';
        }

        $httpRes = ai_http_post_json(AI_API_URL, $payload, 30);
        $response = $httpRes['body'];
        $status = $httpRes['status'];

        if ($response !== false && $status === 200) {
            $jsonResp = json_decode($response, true);
            $rawContent = trim($jsonResp['choices'][0]['message']['content'] ?? '');
            
            // Clean markdown code blocks
            $cleanJson = preg_replace('/^```(?:json)?/i', '', $rawContent);
            $cleanJson = preg_replace('/```$/', '', $cleanJson);
            $cleanJson = trim($cleanJson);

            $parsed = json_decode($cleanJson, true);
            if (is_array($parsed) && !empty($parsed['name']) && !empty($parsed['item_type'])) {
                $result = $parsed;
            }
        }
    }

    // Smart heuristic fallback if AI API is unreachable or returned invalid JSON
    if ($result === null) {
        $result = ai_heuristic_cosmetic_fallback($prompt, $requestedType, $deptName);
    }

    // Normalize & validate the returned cosmetic data
    $type = in_array($result['item_type'] ?? '', ['avatar', 'frame', 'badge'], true) ? $result['item_type'] : 'frame';
    if ($requestedType !== 'auto' && in_array($requestedType, ['avatar', 'frame', 'badge'], true)) {
        $type = $requestedType;
    }

    $rarity = in_array($result['rarity'] ?? '', ['common', 'rare', 'epic', 'legendary'], true) ? $result['rarity'] : 'rare';
    $cost = max(30, min(500, (int)($result['cost'] ?? 120)));
    $name = mb_substr(trim($result['name'] ?? 'Custom Reward'), 0, 50);
    $desc = mb_substr(trim($result['description'] ?? 'Exclusive academic cosmetic reward.'), 0, 200);
    $icon = trim($result['icon'] ?? 'bi-stars');
    if (!str_starts_with($icon, 'bi-')) {
        $icon = 'bi-' . ltrim($icon, 'bi-');
    }

    // Validate item_value for each type
    $itemValue = trim($result['item_value'] ?? '');
    if ($type === 'frame') {
        $validFrames = [
            'frame-department-tech', 'frame-department-gold', 'frame-neon-blue',
            'frame-cyber-purple', 'frame-gold-legend', 'frame-emerald-fire',
            'frame-crimson-flame', 'frame-cosmic-galaxy', 'frame-rainbow-chroma', 'frame-diamond-frost'
        ];
        if (!in_array($itemValue, $validFrames, true)) {
            $itemValue = 'frame-department-tech';
        }
    } elseif ($type === 'badge') {
        $validBadgeThemes = ['cyber', 'cyan', 'gold', 'emerald', 'ruby', 'diamond', 'amber', 'indigo', 'purple'];
        if (!in_array($itemValue, $validBadgeThemes, true)) {
            $itemValue = 'cyber';
        }
    } else { // avatar
        if (!str_starts_with($itemValue, 'http://') && !str_starts_with($itemValue, 'https://')) {
            $seed = urlencode(preg_replace('/[^a-zA-Z0-9]/', '', $name ?: 'Student'));
            $itemValue = "https://api.dicebear.com/7.x/bottts/svg?seed={$seed}";
        }
    }

    return [
        'name' => $name,
        'item_type' => $type,
        'description' => $desc,
        'cost' => $cost,
        'rarity' => $rarity,
        'item_value' => $itemValue,
        'icon' => $icon,
        'is_ai' => 1
    ];
}

/**
 * High-intelligence algorithmic keyword fallback generator
 */
function ai_heuristic_cosmetic_fallback(string $prompt, string $requestedType, string $deptName): array
{
    $p = strtolower($prompt);
    
    // 1. Determine Type
    $type = 'frame';
    if ($requestedType !== 'auto') {
        $type = $requestedType;
    } else {
        if (str_contains($p, 'badge') || str_contains($p, 'medal') || str_contains($p, 'trophy') || str_contains($p, 'insignia') || str_contains($p, 'emblem') || str_contains($p, 'crest')) {
            $type = 'badge';
        } elseif (str_contains($p, 'avatar') || str_contains($p, 'profile') || str_contains($p, 'bot') || str_contains($p, 'character') || str_contains($p, 'portrait')) {
            $type = 'avatar';
        } else {
            $type = 'frame';
        }
    }

    // 2. Keyword Analysis
    $isTech = str_contains($p, 'tech') || str_contains($p, 'code') || str_contains($p, 'matrix') || str_contains($p, 'cyber') || str_contains($p, 'python') || str_contains($p, 'computer') || str_contains($p, 'ai') || str_contains($p, 'robot') || str_contains($p, 'circuit') || str_contains($p, 'hacker');
    $isGold = str_contains($p, 'gold') || str_contains($p, 'champion') || str_contains($p, 'master') || str_contains($p, 'crown') || str_contains($p, 'legend') || str_contains($p, 'honor') || str_contains($p, 'valedictorian');
    $isFire = str_contains($p, 'fire') || str_contains($p, 'flame') || str_contains($p, 'blaze') || str_contains($p, 'crimson') || str_contains($p, 'inferno') || str_contains($p, 'dragon');
    $isDiamond = str_contains($p, 'diamond') || str_contains($p, 'frost') || str_contains($p, 'ice') || str_contains($p, 'crystal') || str_contains($p, 'glacier');
    $isCosmic = str_contains($p, 'cosmic') || str_contains($p, 'galaxy') || str_contains($p, 'space') || str_contains($p, 'star') || str_contains($p, 'nebula') || str_contains($p, 'quantum');

    if ($type === 'frame') {
        if ($isTech) {
            $name = $deptName ? "{$deptName} Neural Matrix Frame" : "Cyber Matrix Circuit Frame";
            $val = "frame-department-tech";
            $rarity = "epic";
            $cost = 140;
            $desc = "Pulsating neon circuit traces engineered for elite technologists.";
            $icon = "bi-laptop";
        } elseif ($isGold) {
            $name = "24K Gold Valedictorian Frame";
            $val = "frame-gold-legend";
            $rarity = "legendary";
            $cost = 280;
            $desc = "A prestigious radiant gold border awarded to top academic scholars.";
            $icon = "bi-award";
        } elseif ($isFire) {
            $name = "Crimson Inferno Flame Frame";
            $val = "frame-crimson-flame";
            $rarity = "epic";
            $cost = 180;
            $desc = "Blazing crimson flames signifying unmatched quiz passion and speed.";
            $icon = "bi-fire";
        } elseif ($isDiamond) {
            $name = "Diamond Frost Shimmer Frame";
            $val = "frame-diamond-frost";
            $rarity = "epic";
            $cost = 220;
            $desc = "Gleaming arctic frost crystals radiating pure intellect.";
            $icon = "bi-gem";
        } elseif ($isCosmic) {
            $name = "Cosmic Nebula Stellar Frame";
            $val = "frame-cosmic-galaxy";
            $rarity = "legendary";
            $cost = 320;
            $desc = "A mesmerizing intergalactic swirling galaxy aura.";
            $icon = "bi-stars";
        } else {
            $name = "Neon Cyber Pulse Frame";
            $val = "frame-neon-blue";
            $rarity = "rare";
            $cost = 110;
            $desc = "Electrifying cyan border with keyframe animated energy pulses.";
            $icon = "bi-lightning-charge";
        }
    } elseif ($type === 'badge') {
        if ($isTech) {
            $name = $deptName ? "{$deptName} Code Archon" : "Quantum Code Wizard";
            $val = "cyber";
            $rarity = "epic";
            $cost = 90;
            $desc = "Master of algorithms, clean architectures, and flawless problem-solving.";
            $icon = "bi-code-slash";
        } elseif ($isGold) {
            $name = "Academic Grandmaster";
            $val = "gold";
            $rarity = "legendary";
            $cost = 220;
            $desc = "Recognized among the highest echelon of quiz champions.";
            $icon = "bi-trophy";
        } elseif ($isFire) {
            $name = "Blitz Streak Conqueror";
            $val = "ruby";
            $rarity = "rare";
            $cost = 100;
            $desc = "For students with unstoppable quiz velocity and burning determination.";
            $icon = "bi-fire";
        } elseif ($isDiamond) {
            $name = "Diamond Mind Prodigy";
            $val = "diamond";
            $rarity = "legendary";
            $cost = 250;
            $desc = "Flawless accuracy under pressure with razor-sharp analytical genius.";
            $icon = "bi-gem";
        } else {
            $name = "Academic Star Scholar";
            $val = "cyan";
            $rarity = "rare";
            $cost = 80;
            $desc = "Awarded for exceptional curiosity and consistent academic excellence.";
            $icon = "bi-stars";
        }
    } else { // avatar
        $seed = urlencode(trim(preg_replace('/[^a-zA-Z0-9]/', '', $prompt)) ?: 'Scholar');
        if ($isTech) {
            $name = "Cyber Neural Android";
            $val = "https://api.dicebear.com/7.x/bottts/svg?seed=" . $seed;
            $rarity = "epic";
            $cost = 160;
            $desc = "A futuristic neural-linked cyborg scholar equipped for AI challenges.";
            $icon = "bi-robot";
        } elseif ($isCosmic) {
            $name = "Lorelei Cosmos Voyager";
            $val = "https://api.dicebear.com/7.x/lorelei/svg?seed=" . $seed;
            $rarity = "legendary";
            $cost = 250;
            $desc = "An ethereal voyager exploring the frontiers of knowledge.";
            $icon = "bi-stars";
        } else {
            $name = "Pixel Quest Champion";
            $val = "https://api.dicebear.com/7.x/pixel-art/svg?seed=" . $seed;
            $rarity = "rare";
            $cost = 120;
            $desc = "Retro 8-bit warrior ready to conquer any academic leaderboard.";
            $icon = "bi-controller";
        }
    }

    return [
        'name' => $name,
        'item_type' => $type,
        'description' => $desc,
        'cost' => $cost,
        'rarity' => $rarity,
        'item_value' => $val,
        'icon' => $icon,
        'is_ai' => 1
    ];
}
