<?php if(!isset($u)){http_response_code(403);exit;}

$topics = ql_topics($conn, $u);
$search = trim((string)($_GET['search'] ?? ''));
$filterTopic = (int)($_GET['topic'] ?? 0);
$filterType = trim((string)($_GET['type'] ?? ''));
$filterUploader = (int)($_GET['uploader'] ?? 0);

$isYouTube = static function (?string $url): bool {
    if (!$url) return false;
    $host = strtolower((string)(parse_url($url, PHP_URL_HOST) ?? ''));
    return str_contains($host, 'youtube.com') || str_contains($host, 'youtu.be') || str_contains($host, 'youtube-nocookie.com');
};
$isPdf = static function (array $row): bool {
    if (empty($row['stored_file'])) return false;
    return ($row['mime'] ?? '') === 'application/pdf' || str_ends_with(strtolower((string)$row['stored_file']), '.pdf');
};
$formatBytes = static function (?int $bytes): string {
    if (!$bytes || $bytes <= 0) return '';
    if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
    return max(1, (int)round($bytes / 1024)) . ' KB';
};

if (ql_staff($u)) {
    $nonce = bin2hex(random_bytes(16));
    $_SESSION['learning_forms'][$nonce] = time();
    foreach ($_SESSION['learning_forms'] as $k => $v) {
        if ($v < time() - 7200) unset($_SESSION['learning_forms'][$k]);
    }
    if (count($_SESSION['learning_forms']) > 500) array_shift($_SESSION['learning_forms']);
    ?>
    <details class="ql-card ql-res-publish">
        <summary>
            <div class="d-flex align-items-center gap-3">
                <span class="ql-res-logo ql-res-logo-note"><i class="bi bi-cloud-arrow-up-fill"></i></span>
                <div>
                    <h2 class="mb-0">Publish Learning Resource</h2>
                    <div class="ql-meta small">Share PDFs, text notes, or YouTube &amp; website links with students.</div>
                </div>
            </div>
            <span class="btn btn-sm btn-outline-light"><i class="bi bi-plus-lg me-1"></i> Add Resource</span>
        </summary>
        <form method="post" action="<?= e(base_url('learning/index.php')) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="resource_add">
            <input type="hidden" name="request_token" value="<?= e($nonce) ?>">
            <input type="hidden" name="tab" value="resources">
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label" for="resTopic">Topic *</label>
                    <select required class="form-select" id="resTopic" name="category_id">
                        <?php foreach ($topics as $t): ?>
                            <option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-7">
                    <label class="form-label" for="resTitle">Resource Title *</label>
                    <input class="form-control" id="resTitle" name="title" type="text" required maxlength="180" placeholder="e.g., Unit 2 Lecture Notes or OS Scheduling Video">
                </div>
                <div class="col-12">
                    <label class="form-label" for="resNotes">Description / Notes (optional)</label>
                    <textarea class="form-control" id="resNotes" name="notes" rows="3" maxlength="5000" placeholder="Briefly describe what this resource covers..."></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="resUrl"><i class="bi bi-youtube text-danger me-1"></i>YouTube or Website Link (optional)</label>
                    <input class="form-control" id="resUrl" name="url" type="url" maxlength="2048" placeholder="https://www.youtube.com/watch?v=...">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="resFile"><i class="bi bi-file-earmark-pdf text-danger me-1"></i>PDF or Plain Text (optional, up to 5 MB)</label>
                    <input class="form-control" id="resFile" name="resource" type="file" accept=".pdf,.txt">
                </div>
                <div class="col-12">
                    <button class="btn btn-primary" type="submit"><i class="bi bi-send-check me-1"></i> Publish Resource</button>
                </div>
            </div>
        </form>
    </details>
    <?php
}

$like = '%' . $search . '%';
$allRows = db_all(
    $conn,
    'SELECT r.*, c.name AS topic, COALESCE(u.name, "Faculty") AS teacher_name
     FROM learning_resources r
     JOIN categories c ON c.id = r.category_id
     LEFT JOIN users u ON u.id = r.teacher_id
     WHERE r.active = 1
       AND (r.title LIKE ? OR COALESCE(r.notes, "") LIKE ? OR c.name LIKE ? OR COALESCE(u.name, "") LIKE ?)
     ORDER BY r.id DESC LIMIT 500',
    'ssss',
    [$like, $like, $like, $like]
);
$allowedRows = array_values(array_filter($allRows, fn($r) => ql_resource_allowed($conn, $u, $r)));

$uploaders = [];
foreach ($allowedRows as $r) {
    $tid = (int)$r['teacher_id'];
    if ($tid > 0 && !isset($uploaders[$tid])) {
        $uploaders[$tid] = $r['teacher_name'];
    }
}
asort($uploaders);

$rows = array_values(array_filter($allowedRows, static function ($r) use ($filterTopic, $filterType, $filterUploader, $isPdf, $isYouTube) {
    if ($filterTopic > 0 && (int)$r['category_id'] !== $filterTopic) return false;
    if ($filterUploader > 0 && (int)$r['teacher_id'] !== $filterUploader) return false;
    if ($filterType !== '') {
        $hasPdf = $isPdf($r);
        $hasYt = $isYouTube($r['url'] ?? null);
        $hasTxt = !empty($r['stored_file']) && !$hasPdf;
        $hasLink = !empty($r['url']) && !$hasYt;
        if ($filterType === 'pdf' && !$hasPdf) return false;
        if ($filterType === 'youtube' && !$hasYt) return false;
        if ($filterType === 'link' && !$hasLink) return false;
        if ($filterType === 'text' && !$hasTxt) return false;
    }
    return true;
}));

$hasActiveFilters = ($search !== '' || $filterTopic > 0 || $filterType !== '' || $filterUploader > 0);
?>
<section class="ql-card">
    <form method="get" class="ql-res-filters">
        <input type="hidden" name="tab" value="resources">
        <div>
            <label class="form-label small mb-1" for="search">Search</label>
            <input class="form-control" id="search" name="search" value="<?= e($search) ?>" placeholder="Title, description, topic, or teacher...">
        </div>
        <div>
            <label class="form-label small mb-1" for="filterTopic">Topic</label>
            <select class="form-select" id="filterTopic" name="topic">
                <option value="0">All Topics</option>
                <?php foreach ($topics as $t): ?>
                    <option value="<?= (int)$t['id'] ?>" <?= $filterTopic === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label small mb-1" for="filterType">Resource Type</label>
            <select class="form-select" id="filterType" name="type">
                <option value="">All Types</option>
                <option value="pdf" <?= $filterType === 'pdf' ? 'selected' : '' ?>>PDF Document</option>
                <option value="youtube" <?= $filterType === 'youtube' ? 'selected' : '' ?>>YouTube Video</option>
                <option value="link" <?= $filterType === 'link' ? 'selected' : '' ?>>Web Link</option>
                <option value="text" <?= $filterType === 'text' ? 'selected' : '' ?>>Text File</option>
            </select>
        </div>
        <div>
            <label class="form-label small mb-1" for="filterUploader">Uploaded By</label>
            <select class="form-select" id="filterUploader" name="uploader">
                <option value="0">All Uploaders</option>
                <?php foreach ($uploaders as $tid => $tname): ?>
                    <option value="<?= (int)$tid ?>" <?= $filterUploader === (int)$tid ? 'selected' : '' ?>><?= e($tname) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary" type="submit"><i class="bi bi-funnel me-1"></i> Filter</button>
            <?php if ($hasActiveFilters): ?>
                <a class="btn btn-outline-light" href="?tab=resources">Reset</a>
            <?php endif; ?>
        </div>
    </form>
    <div class="ql-meta small mt-3">
        Showing <strong><?= count($rows) ?></strong> resource<?= count($rows) === 1 ? '' : 's' ?>
    </div>
</section>

<?php
$page = max(1, (int)($_GET['page'] ?? 1));
$pagedRows = array_slice($rows, ($page - 1) * 12, 12);
?>
<div class="ql-res-grid">
    <?php foreach ($pagedRows as $r):
        $hasPdf = $isPdf($r);
        $hasYt = $isYouTube($r['url'] ?? null);
        $hasTxt = !empty($r['stored_file']) && !$hasPdf;
        $hasLink = !empty($r['url']) && !$hasYt;

        if ($hasPdf) {
            $logoClass = 'ql-res-logo-pdf';
            $logoIcon = 'bi-file-earmark-pdf-fill';
        } elseif ($hasYt) {
            $logoClass = 'ql-res-logo-yt';
            $logoIcon = 'bi-youtube';
        } elseif ($hasTxt) {
            $logoClass = 'ql-res-logo-txt';
            $logoIcon = 'bi-file-earmark-text-fill';
        } elseif ($hasLink) {
            $logoClass = 'ql-res-logo-link';
            $logoIcon = 'bi-link-45deg';
        } else {
            $logoClass = 'ql-res-logo-note';
            $logoIcon = 'bi-journal-text';
        }
        $sizeLabel = $formatBytes(isset($r['file_size']) ? (int)$r['file_size'] : null);
    ?>
        <article class="ql-card ql-res-card">
            <div>
                <div class="ql-res-head">
                    <span class="ql-res-logo <?= $logoClass ?>" aria-hidden="true">
                        <i class="bi <?= $logoIcon ?>"></i>
                    </span>
                    <div class="flex-grow-1 min-w-0">
                        <div class="ql-res-badges">
                            <span class="ql-eyebrow"><?= e($r['topic']) ?></span>
                            <?php if ($hasPdf): ?>
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">
                                    <i class="bi bi-file-earmark-pdf-fill me-1"></i>PDF<?= $sizeLabel ? ' · ' . e($sizeLabel) : '' ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($hasYt): ?>
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">
                                    <i class="bi bi-youtube me-1"></i>YouTube
                                </span>
                            <?php endif; ?>
                            <?php if ($hasTxt): ?>
                                <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25">
                                    <i class="bi bi-file-earmark-text-fill me-1"></i>TXT<?= $sizeLabel ? ' · ' . e($sizeLabel) : '' ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($hasLink): ?>
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">
                                    <i class="bi bi-link-45deg me-1"></i>Link
                                </span>
                            <?php endif; ?>
                        </div>
                        <h3 class="ql-res-title"><?= e($r['title']) ?></h3>
                    </div>
                </div>

                <?php if (trim((string)($r['notes'] ?? '')) !== ''): ?>
                    <p class="ql-res-desc"><?= nl2br(e($r['notes'])) ?></p>
                <?php endif; ?>
            </div>

            <div>
                <div class="ql-res-meta">
                    <span><i class="bi bi-person-circle me-1"></i>Uploaded by <strong><?= e($r['teacher_name']) ?></strong></span>
                    <?php if (!empty($r['created_at'])): ?>
                        <span><i class="bi bi-calendar3 me-1"></i><?= e(date('d M Y', strtotime($r['created_at']))) ?></span>
                    <?php endif; ?>
                </div>

                <div class="ql-res-actions">
                    <?php if ($hasYt): ?>
                        <a class="btn btn-sm btn-danger" target="_blank" rel="noopener noreferrer" href="<?= e($r['url']) ?>">
                            <i class="bi bi-youtube me-1"></i> Watch on YouTube
                        </a>
                    <?php elseif ($hasLink): ?>
                        <a class="btn btn-sm btn-outline-light" target="_blank" rel="noopener noreferrer" href="<?= e($r['url']) ?>">
                            <i class="bi bi-box-arrow-up-right me-1"></i> Open Link
                        </a>
                    <?php endif; ?>

                    <?php if (!empty($r['stored_file'])): ?>
                        <a class="btn btn-sm btn-primary" href="download.php?id=<?= (int)$r['id'] ?>">
                            <i class="bi <?= $hasPdf ? 'bi-file-earmark-pdf' : 'bi-download' ?> me-1"></i>
                            <?= $hasPdf ? 'Download PDF' : 'Download File' ?>
                        </a>
                    <?php endif; ?>

                    <?php if (ql_staff($u) && ((int)$u['role_id'] === 1 || (int)$r['teacher_id'] === (int)$u['id'])): ?>
                        <form method="post" action="<?= e(base_url('learning/index.php')) ?>" class="ql-form ms-auto" onsubmit="return confirm('Archive this resource?')">
                            <?= csrf_field() ?>
                            <?php
                            $hideNonce = bin2hex(random_bytes(16));
                            $_SESSION['learning_forms'][$hideNonce] = time();
                            ?>
                            <input type="hidden" name="action" value="resource_hide">
                            <input type="hidden" name="request_token" value="<?= e($hideNonce) ?>">
                            <input type="hidden" name="tab" value="resources">
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit" title="Archive resource">
                                <i class="bi bi-archive me-1"></i> Archive
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<?php if (!$rows): ?>
    <div class="ql-card mt-3">
        <?php ql_empty($hasActiveFilters ? 'No resources match your selected filters.' : 'No resources available yet. Teachers can publish PDFs, notes, or YouTube links above.'); ?>
    </div>
<?php endif; ?>

<?php
$totalPages = (int)ceil(count($rows) / 12);
if ($totalPages > 1):
    $baseQuery = http_build_query([
        'tab' => 'resources',
        'search' => $search,
        'topic' => $filterTopic,
        'type' => $filterType,
        'uploader' => $filterUploader,
    ]);
?>
    <nav class="mt-4" aria-label="Resource pages">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a class="btn <?= $i === $page ? 'btn-primary' : 'btn-outline-light' ?> m-1" href="?<?= e($baseQuery . '&page=' . $i) ?>"><?= $i ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
