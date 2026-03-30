<?php
declare(strict_types=1);

$requested = $_GET['file'] ?? '';
$requested = is_string($requested) ? $requested : '';
$requested = str_replace(["\0"], '', $requested);
$requested = str_replace('\\', '/', $requested);
$requested = ltrim($requested, '/');

$uploadsRoot = realpath(__DIR__ . '/../../uploads');
if ($uploadsRoot === false) {
    http_response_code(500);
    echo 'Uploads directory not found.';
    exit;
}

if ($requested === '') {
    http_response_code(400);
    echo 'Missing file parameter.';
    exit;
}

$targetPath = realpath($uploadsRoot . DIRECTORY_SEPARATOR . $requested);
if ($targetPath === false || strpos($targetPath, $uploadsRoot) !== 0 || !is_file($targetPath)) {
    http_response_code(404);
    echo 'Attachment not found.';
    exit;
}

$mimeType = mime_content_type($targetPath) ?: 'application/octet-stream';
$fileName = basename($targetPath);
$relativePath = str_replace('\\', '/', substr($targetPath, strlen($uploadsRoot) + 1));
$encodedSegments = array_map('rawurlencode', explode('/', $relativePath));
$publicUrl = '../../uploads/' . implode('/', $encodedSegments);
$isImage = strpos($mimeType, 'image/') === 0;
$isPdf = $mimeType === 'application/pdf';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($fileName) ?> - Attachment Preview</title>
    <link rel="icon" href="../../favicon.ico" type="image/x-icon">
    <style>
        :root {
            color-scheme: light dark;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", sans-serif;
        }
        body {
            margin: 0;
            background: #0f172a;
            color: #e2e8f0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 1.5rem;
            padding: 1.5rem;
        }
        .preview-frame {
            max-width: min(95vw, 960px);
            max-height: 80vh;
            background: rgba(15, 23, 42, 0.75);
            border-radius: 0.75rem;
            padding: 1rem;
            box-shadow: 0 20px 45px -26px rgba(15,23,42,.8);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border: 1px solid rgba(148, 163, 184, 0.15);
        }
        .preview-frame img,
        .preview-frame iframe {
            max-width: 100%;
            max-height: 100%;
            border: none;
            border-radius: 0.5rem;
            background: rgba(15, 23, 42, 0.6);
        }
        .meta {
            text-align: center;
            font-size: 0.9rem;
            line-height: 1.5;
            color: #cbd5f5;
        }
        .actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            justify-content: center;
            font-size: 0.9rem;
        }
        .actions a {
            color: #38bdf8;
            text-decoration: none;
            border: 1px solid rgba(56, 189, 248, 0.4);
            padding: 0.45rem 1.2rem;
            border-radius: 999px;
            transition: background 0.2s ease, color 0.2s ease, border 0.2s ease;
        }
        .actions a:hover {
            background: rgba(56, 189, 248, 0.08);
            border-color: rgba(56, 189, 248, 0.8);
        }
        .no-preview {
            font-size: 1rem;
            color: rgba(226, 232, 240, 0.85);
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="meta">
        <div><strong><?= htmlspecialchars($fileName) ?></strong></div>
        <div><?= htmlspecialchars($mimeType) ?></div>
    </div>

    <div class="preview-frame">
        <?php if ($isImage): ?>
            <img src="<?= htmlspecialchars($publicUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Attachment preview">
        <?php elseif ($isPdf): ?>
            <iframe src="<?= htmlspecialchars($publicUrl, ENT_QUOTES, 'UTF-8') ?>" title="PDF preview"></iframe>
        <?php else: ?>
            <div class="no-preview">
                No inline preview available for this file type.
            </div>
        <?php endif; ?>
    </div>

    <div class="actions">
        <a href="<?= htmlspecialchars($publicUrl, ENT_QUOTES, 'UTF-8') ?>" download="<?= htmlspecialchars($fileName) ?>">Download</a>
        <a href="<?= htmlspecialchars($publicUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">Open Raw File</a>
    </div>
</body>
</html>
