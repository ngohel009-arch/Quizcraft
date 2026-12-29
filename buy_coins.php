<?php
/**
 * QuizCraft - Buy Coins & AI Subscriptions via UPI / Payment Request
 * Handles coin package purchases, AI subscriptions, avatars & frames,
 * creating payment requests that route to the Admin for approval before fulfillment.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/ai.php';
require_once __DIR__ . '/includes/gamification.php';
require_once __DIR__ . '/includes/notifications.php';
require_once __DIR__ . '/includes/functions.php';

$isAjax = !empty($_POST['ajax']) || !empty($_GET['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

if ($isAjax && !is_logged_in()) {
    header('Content-Type: application/json');
    echo json_encode(['ok' => false, 'error' => 'Your login session has expired. Please refresh the page and log in.']);
    exit;
}

require_login();

$user = current_user();
$userId = (int)$user['id'];

$upiId = defined('UPI_PAYMENT_ID') ? UPI_PAYMENT_ID : '';
$payeeName = defined('UPI_PAYEE_NAME') ? UPI_PAYEE_NAME : 'QuizCraft';
$passPrice = defined('AI_UNLIMITED_PASS_PRICE') ? (int) AI_UNLIMITED_PASS_PRICE : 5;

$coinPacks = [
    'pass_1day' => [
        'key'        => 'pass_1day',
        'name'       => '1-Day Unlimited AI Pass',
        'type'       => 'ai_subscription',
        'coins'      => 0,
        'days'       => 1,
        'price_inr'  => $passPrice,
        'badge'      => "🔥 Best Deal (₹{$passPrice} / Day)",
        'badge_cls'  => 'bg-danger text-white',
        'icon'       => 'bi-infinity',
        'desc'       => 'Ask unlimited AI study questions all day long!'
    ],
    'pass_7days' => [
        'key'        => 'pass_7days',
        'name'       => '7-Day AI Tutor Pro Pass',
        'type'       => 'ai_subscription',
        'coins'      => 0,
        'days'       => 7,
        'price_inr'  => 29,
        'badge'      => 'Weekly Pro',
        'badge_cls'  => 'bg-primary text-white',
        'icon'       => 'bi-calendar-week',
        'desc'       => '7 Days of unlimited AI study assistance & exam prep'
    ],
    'pass_30days' => [
        'key'        => 'pass_30days',
        'name'       => '30-Day AI Tutor Master Pass',
        'type'       => 'ai_subscription',
        'coins'      => 0,
        'days'       => 30,
        'price_inr'  => 99,
        'badge'      => 'Monthly VIP',
        'badge_cls'  => 'bg-success text-white',
        'icon'       => 'bi-stars',
        'desc'       => 'Full 30-day unlimited AI guidance with priority response'
    ],
    'pack_100' => [
        'key'        => 'pack_100',
        'name'       => 'Starter Coin Bag',
        'type'       => 'coins',
        'coins'      => 100,
        'days'       => 0,
        'price_inr'  => 19,
        'badge'      => 'Starter',
        'badge_cls'  => 'bg-info text-dark',
        'icon'       => 'bi-coin',
        'desc'       => 'Ideal for 5 quick AI question refills'
    ],
    'pack_500' => [
        'key'        => 'pack_500',
        'name'       => 'Scholar Chest',
        'type'       => 'coins',
        'coins'      => 500,
        'days'       => 0,
        'price_inr'  => 49,
        'badge'      => 'Most Popular',
        'badge_cls'  => 'bg-warning text-dark',
        'icon'       => 'bi-box2-heart-fill',
        'desc'       => 'Best balance for AI refills & store rewards'
    ],
    'pack_1200' => [
        'key'        => 'pack_1200',
        'name'       => 'Master Vault',
        'type'       => 'coins',
        'coins'      => 1200,
        'days'       => 0,
        'price_inr'  => 99,
        'badge'      => 'Best Value (+20% Extra)',
        'badge_cls'  => 'bg-success text-white',
        'icon'       => 'bi-gem',
        'desc'       => 'Massive pack for unlimited study & cosmetics'
    ]
];

$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
if ($isAjax) {
    header('Content-Type: application/json');
}

// Action: Get package list
if ($action === 'list') {
    if ($isAjax) {
        echo json_encode([
            'ok'        => true,
            'upi_id'    => $upiId,
            'packages'  => array_values($coinPacks),
            'user_coins'=> (int)($user['coins'] ?? 0)
        ]);
        exit;
    }
}

// Action: Fetch Student's Payment Requests History
if ($action === 'my_requests') {
    ensure_payment_requests_schema($conn);
    $requests = db_all($conn, '
        SELECT id, item_type, item_title, amount, payment_method, transaction_ref, status, admin_notes, created_at, reviewed_at
        FROM payment_requests
        WHERE user_id = ?
        ORDER BY created_at DESC
        LIMIT 20', 'i', [$userId]);

    echo json_encode([
        'ok'       => true,
        'requests' => $requests
    ]);
    exit;
}

// Action: Check if any payment request was approved for current student (for real-time popup)
if ($action === 'check_approved') {
    ensure_payment_requests_schema($conn);
    $approved = db_one($conn, "
        SELECT pr.*, COALESCE(p.coins, 0) AS current_coins 
        FROM payment_requests pr
        LEFT JOIN user_profiles p ON p.user_id = pr.user_id
        WHERE pr.user_id = ? 
          AND pr.status = 'approved' 
          AND (pr.popup_seen = 0 OR pr.popup_seen IS NULL)
        ORDER BY pr.reviewed_at DESC, pr.id DESC 
        LIMIT 1
    ", 'i', [$userId]);

    if ($approved) {
        db_exec($conn, 'UPDATE payment_requests SET popup_seen = 1 WHERE id = ?', 'i', [(int)$approved['id']]);
        echo json_encode([
            'ok'       => true,
            'approved' => true,
            'request'  => [
                'id'            => (int)$approved['id'],
                'item_title'    => $approved['item_title'],
                'amount'        => number_format((float)$approved['amount'], 2),
                'tx_ref'        => $approved['transaction_ref'],
                'current_coins' => (int)$approved['current_coins']
            ]
        ]);
        exit;
    }

    echo json_encode(['ok' => true, 'approved' => false]);
    exit;
}

// Action: Initiate Checkout Details (QR code, UPI link)
if ($action === 'initiate_qr') {
    $packageKey = trim($_POST['package'] ?? '');
    $itemId = (int)($_POST['item_id'] ?? 0);

    $pack = null;
    $amount = 0;
    $title = '';
    $itemType = 'coins';

    if (!empty($packageKey) && isset($coinPacks[$packageKey])) {
        $pack = $coinPacks[$packageKey];
        $amount = (float)$pack['price_inr'];
        $title = $pack['name'];
        $itemType = ($pack['type'] === 'ai_subscription') ? 'ai_subscription' : 'coins';
    } elseif ($itemId > 0) {
        // Cosmetic item from shop
        $item = db_one($conn, 'SELECT * FROM shop_items WHERE id = ?', 'i', [$itemId]);
        if ($item) {
            $itemType = in_array($item['item_type'], ['avatar', 'frame', 'badge']) ? $item['item_type'] : 'avatar';
            $title = $item['name'] . ' (' . ucfirst($item['item_type']) . ')';
            // Cash price: approximately ₹29 - ₹49 or proportional to cost
            $cost = (int)$item['cost'];
            $amount = max(19, min(99, round($cost / 10)));
        }
    }

    if (!$pack && $amount <= 0) {
        if ($isAjax) {
            echo json_encode(['ok' => false, 'error' => 'Invalid package or item selected.']);
            exit;
        }
        set_flash('danger', 'Invalid package selected.');
        redirect(base_url('shop.php'));
    }

    $txId = 'QC' . date('YmdHis') . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    $cleanTitle = preg_replace('/[^a-zA-Z0-9_-]/', '', str_replace(' ', '_', $title));
    $tn = 'QuizCraft_' . substr($cleanTitle, 0, 25);
    $upiPayUrl = "upi://pay?pa={$upiId}&pn=QuizCraft&am={$amount}&cu=INR&tn={$tn}";
    $qrApiUrl = "https://api.qrserver.com/v1/create-qr-code/?size=260x260&margin=10&data=" . urlencode($upiPayUrl);

    $_SESSION['pending_qr_payment'] = [
        'tx_id'      => $txId,
        'package'    => $packageKey,
        'item_id'    => $itemId,
        'amount'     => $amount,
        'title'      => $title,
        'item_type'  => $itemType,
        'created_at' => time()
    ];

    if ($isAjax) {
        echo json_encode([
            'ok'           => true,
            'tx_id'        => $txId,
            'title'        => $title,
            'amount_inr'   => $amount,
            'item_type'    => $itemType,
            'upi_id'       => $upiId,
            'upi_url'      => $upiPayUrl,
            'qr_image'     => $qrApiUrl
        ]);
        exit;
    }
}

// Action: Submit Payment Confirmation Request (Sent to Super Admin for Approval)
if ($action === 'confirm_payment' || $action === 'submit_payment') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        if ($isAjax) {
            echo json_encode(['ok' => false, 'error' => 'Session expired or security token mismatch. Please refresh the page.']);
            exit;
        }
        set_flash('danger', 'Session expired.');
        redirect(base_url('shop.php'));
    }

    $packageKey = trim($_POST['package'] ?? '');
    $itemId = (int)($_POST['item_id'] ?? 0);
    $paymentMethod = clean_input($_POST['payment_method'] ?? 'UPI');
    $userTxRef = trim($_POST['tx_id'] ?? $_POST['transaction_ref'] ?? '');

    if (mb_strlen($userTxRef) < 3) {
        $userTxRef = 'QC' . date('YmdHis') . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
    }

    $itemType = 'coins';
    $itemTitle = '';
    $amountPaid = 0.0;
    $metadata = [];

    if (!empty($packageKey) && isset($coinPacks[$packageKey])) {
        $pack = $coinPacks[$packageKey];
        $itemType = ($pack['type'] === 'ai_subscription') ? 'ai_subscription' : 'coins';
        $itemTitle = $pack['name'];
        $amountPaid = (float)$pack['price_inr'];
        $metadata = [
            'package_key' => $packageKey,
            'coins'       => (int)($pack['coins'] ?? 0),
            'days'        => (int)($pack['days'] ?? 0)
        ];
    } elseif ($itemId > 0) {
        $item = db_one($conn, 'SELECT * FROM shop_items WHERE id = ?', 'i', [$itemId]);
        if ($item) {
            $itemType = in_array($item['item_type'], ['avatar', 'frame', 'badge']) ? $item['item_type'] : 'avatar';
            $itemTitle = $item['name'];
            $cost = (int)$item['cost'];
            $amountPaid = max(19.0, min(99.0, round($cost / 10)));
            $metadata = [
                'shop_item_id' => $itemId,
                'item_type'    => $item['item_type'],
                'item_value'   => $item['item_value']
            ];
        }
    }

    if ($amountPaid <= 0 || empty($itemTitle)) {
        if ($isAjax) {
            echo json_encode(['ok' => false, 'error' => 'Could not determine the purchased item. Please re-select from shop.']);
            exit;
        }
        set_flash('danger', 'Invalid item selected.');
        redirect(base_url('shop.php'));
    }

    // Handle optional receipt upload
    $receiptImagePath = null;
    if (!empty($_FILES['receipt_image']['name']) && $_FILES['receipt_image']['error'] === UPLOAD_ERR_OK) {
        try { $receiptImagePath = qc_store_upload($_FILES['receipt_image'], 'receipts', true); }
        catch (InvalidArgumentException $ex) { set_flash('danger', $ex->getMessage()); redirect(base_url('buy_coins.php')); }
    }

    // Create payment request with status 'pending'
    $reqId = create_payment_request(
        $conn,
        $userId,
        $itemType,
        $itemId > 0 ? $itemId : null,
        $itemTitle,
        $amountPaid,
        $paymentMethod,
        $userTxRef,
        $receiptImagePath,
        $metadata
    );

    if (!$reqId) {
        if ($isAjax) {
            echo json_encode(['ok' => false, 'error' => 'Unable to record payment request. Please try again.']);
            exit;
        }
        set_flash('danger', 'Failed to submit payment request.');
        redirect(base_url('shop.php'));
    }

    $successMessage = "Payment confirmation request submitted successfully! Your transaction reference (Ref: {$userTxRef}) has been sent to the Administrator for verification. Your {$itemTitle} will be credited immediately once approved.";

    if ($isAjax) {
        echo json_encode([
            'ok'           => true,
            'status'       => 'pending',
            'request_id'   => $reqId,
            'tx_id'        => $userTxRef,
            'item_title'   => $itemTitle,
            'amount_paid'  => $amountPaid,
            'message'      => $successMessage
        ]);
        exit;
    }

    set_flash('success', $successMessage);
    redirect(base_url('shop.php'));
}
