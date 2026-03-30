<?php
include_once('header.php');

if (!isset($_SESSION['user_role']) || !in_array($_SESSION['user_role'], ['Admin', 'Manager'])) {
    header('Location: ../dashboard/dashboard.php');
    exit;
}

require_once __DIR__ . '/../../classes/Database.php';

$db = new Database();

// Fetch all certificates with user info
try {
    $db->query("
        SELECT 
            c.*,
            u.first_name,
            u.last_name
        FROM certificates c
        JOIN users u ON u.userID = c.userID
        ORDER BY 
            CASE WHEN c.expiryDate IS NULL THEN 1 ELSE 0 END, 
            c.expiryDate ASC
    ");
    $certs = $db->resultSet();
} catch (Exception $e) {
    error_log('viewcertificates.php: error fetching certificates - ' . $e->getMessage());
    $certs = [];
}

// Helpers
function h($s) {
    return htmlspecialchars((string)$s ?? '', ENT_QUOTES, 'UTF-8');
}

function cert_status($expiryDate) {
    if (empty($expiryDate)) {
        return ['label' => 'No expiry', 'class' => 'badge bg-secondary-lt'];
    }
    $today = new DateTime('today');
    $exp = new DateTime($expiryDate);
    if ($exp < $today) {
        return ['label' => 'Expired', 'class' => 'badge bg-danger-lt'];
    }
    $in30 = (clone $today)->modify('+30 days');
    if ($exp <= $in30) {
        return ['label' => 'Expiring', 'class' => 'badge bg-warning-lt'];
    }
    // Default for non-expiring-soon and not expired
    return ['label' => 'Valid', 'class' => 'badge bg-success-lt'];
}

function resolveCertificateUrl($row) {
    // Prefer the certificateImage filename saved by CertificateService/add/update
    $img = $row->certificateImage ?? null;

    // If certificateImage is present:
    if (!empty($img)) {
        // Absolute URL
        if (preg_match('#^https?://#i', $img)) {
            return $img;
        }
        // Site-absolute path
        if (substr($img, 0, 1) === '/') {
            return $img;
        }
        // Stored as filename only -> point to uploads relative to this view
        return '../../uploads/certificates/' . $img;
    }

    // Backward-compatibility with other possible file path fields
    $fallback = $row->file_path ?? $row->file ?? $row->document_path ?? null;
    return $fallback ?: null;
}

// Initial filter from query (?filter=expired|expiring)
$initialFilterParam = strtolower(trim($_GET['filter'] ?? ''));
$initialStatusLabel = $initialFilterParam === 'expired' ? 'Expired'
    : ($initialFilterParam === 'expiring' ? 'Expiring' : '');
$pageTitle = $initialStatusLabel ? "{$initialStatusLabel} Certificates" : "All Employees' Certificates";
?>
    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <div class="page-pretitle">Certificates</div>
                    <h2 class="page-title"><?= h($pageTitle) ?></h2>
                </div>
                <div class="col-auto ms-auto">
                    <a href="dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
                </div>
            </div>
        </div>
    </div>

    <div class="page-body">
        <div class="container-xl">
            <div class="row row-cards">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex flex-wrap align-items-center gap-2">
                            <h3 class="card-title mb-0">Certificates</h3>
                            <div class="ms-auto d-flex gap-2 flex-wrap">
                                <div class="input-icon">
                                <span class="input-icon-addon">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="20" height="20" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                        <path d="M10 10m-7 0a7 7 0 1 0 14 0a7 7 0 1 0 -14 0" />
                                        <path d="M21 21l-6 -6" />
                                    </svg>
                                </span>
                                    <input type="text" id="search" class="form-control" placeholder="Search">
                                </div>
                                <select id="statusFilter" class="form-select">
                                    <option value="" <?= $initialStatusLabel === '' ? 'selected' : '' ?>>All statuses</option>
                                    <option value="Expired" <?= $initialStatusLabel === 'Expired' ? 'selected' : '' ?>>Expired</option>
                                    <option value="Expiring" <?= $initialStatusLabel === 'Expiring' ? 'selected' : '' ?>>Expiring</option>
                                </select>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table card-table table-vcenter">
                                <thead>
                                <tr>
                                    <th style="width: 1%;">#</th>
                                    <th>Employee</th>
                                    <th>Certificate Type</th>
                                    <th>Category</th>
                                    <th>Expiry</th>
                                    <th>Status</th>
                                    <th class="w-1">Certificates</th>
                                </tr>
                                </thead>
                                <tbody id="certBody">
                                <?php if (!empty($certs)): ?>
                                    <?php foreach ($certs as $i => $c):
                                        // Resolve common column name variants
                                        $certName = $c->certificate_name ?? $c->certificate_type ?? $c->certificateType ?? $c->name ?? 'Certificate';
                                        // Show CATEGORY in the "Type" column
                                        $category = $c->certificateCategory ?? $c->certificate_category ?? $c->category ?? '';
                                        $expiry = $c->expiryDate ?? $c->expiry_date ?? null;
                                        $status = cert_status($expiry);

                                        $fileUrl = resolveCertificateUrl($c);

                                        $searchHaystack = strtolower(trim(($c->first_name ?? '') . ' ' . ($c->last_name ?? '') . ' ' . $certName . ' ' . $category));
                                        ?>
                                        <tr data-search="<?= h($searchHaystack) ?>" data-status="<?= h($status['label']) ?>">
                                            <td><?= h($i + 1) ?></td>
                                            <td class="fw-semibold"><?= h(($c->first_name ?? '') . ' ' . ($c->last_name ?? '')) ?></td>
                                            <td><?= h($certName) ?></td>
                                            <td><?= $category ? h($category) : '<span class="text-muted">-</span>' ?></td>
                                            <td><?= $expiry ? h(date('Y-m-d', strtotime($expiry))) : '<span class="text-muted">-</span>' ?></td>
                                            <td><span class="<?= h($status['class']) ?>"><?= h($status['label']) ?></span></td>
                                            <td>
                                                <?php if ($fileUrl): ?>
                                                    <button type="button"
                                                            class="btn btn-sm btn-outline-primary btn-view-file"
                                                            data-file-url="<?= h($fileUrl) ?>"
                                                            title="View certificate">
                                                        View
                                                    </button>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">No certificates found.</td>
                                    </tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="card-footer d-flex align-items-center">
                            <span class="text-muted" id="visibleCount">Showing <?= h(count($certs)) ?> certificate(s).</span>
                            <div class="ms-auto"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Preview Modal -->
    <div class="modal fade" id="filePreviewModal" tabindex="-1" aria-labelledby="filePreviewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="filePreviewModalLabel">Certificate Preview</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <img id="previewImage" src="" alt="Certificate" style="display:none; max-width:100%; height:auto;" />
                    <iframe id="previewFrame" src="" style="display:none; width:100%; min-height:70vh; border:0;"></iframe>
                    <div id="previewFallback" class="text-muted" style="display:none;">Preview not available.</div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Client-side search and status filter + file preview modal
        document.addEventListener('DOMContentLoaded', () => {
            const q = document.getElementById('search');
            const statusFilter = document.getElementById('statusFilter');
            const rows = Array.from(document.querySelectorAll('#certBody tr'));
            const visibleCount = document.getElementById('visibleCount');

            function updateCount() {
                const visible = rows.filter(tr => tr.style.display !== 'none').length;
                if (visibleCount) {
                    visibleCount.textContent = `Showing ${visible} certificate(s).`;
                }
            }

            function applyFilters() {
                const term = (q.value || '').trim().toLowerCase();
                const status = statusFilter.value;

                rows.forEach(tr => {
                    const hay = tr.getAttribute('data-search') || '';
                    const st = tr.getAttribute('data-status') || '';
                    const matchesTerm = !term || hay.includes(term);
                    const matchesStatus = !status || st === status;
                    tr.style.display = (matchesTerm && matchesStatus) ? '' : 'none';
                });
                updateCount();
            }

            q.addEventListener('input', applyFilters);
            statusFilter.addEventListener('change', applyFilters);

            // Apply initial filter from URL (?filter=expired|expiring)
            const params = new URLSearchParams(window.location.search);
            const rawFilter = (params.get('filter') || '').toLowerCase();
            const initialMap = { expired: 'Expired', expiring: 'Expiring' };
            if (initialMap[rawFilter]) {
                statusFilter.value = initialMap[rawFilter];
            }

            // Initial render
            applyFilters();

            // Modal preview
            const modalEl = document.getElementById('filePreviewModal');
            const previewImage = document.getElementById('previewImage');
            const previewFrame = document.getElementById('previewFrame');
            const previewFallback = document.getElementById('previewFallback');
            const ModalClass = window.bootstrap && window.bootstrap.Modal ? window.bootstrap.Modal : null;
            const modal = ModalClass ? new ModalClass(modalEl) : null;

            function showPreview(url) {
                let path;
                try {
                    path = (new URL(url, window.location.href)).pathname || '';
                } catch (_) {
                    path = url || '';
                }
                const ext = (path.split('.').pop() || '').toLowerCase();

                // Reset
                previewImage.style.display = 'none';
                previewFrame.style.display = 'none';
                previewFallback.style.display = 'none';
                previewImage.src = '';
                previewFrame.src = '';

                if (['jpg','jpeg','png','gif','webp','bmp','svg'].includes(ext)) {
                    previewImage.src = url;
                    previewImage.style.display = '';
                } else if (['pdf'].includes(ext)) {
                    // Add PDF viewer params to improve inline viewing
                    previewFrame.src = url + (url.includes('#') ? '' : '#') + 'toolbar=1&navpanes=0&scrollbar=1';
                    previewFrame.style.display = '';
                } else {
                    // Best-effort attempt to preview other file types
                    previewFrame.src = url;
                    previewFrame.style.display = '';
                }

                if (modal) {
                    modal.show();
                } else {
                    // Fallback if Bootstrap modal is unavailable
                    window.open(url, '_blank', 'noopener,noreferrer');
                }
            }

            // Clear sources when modal is hidden to stop network/CPU
            if (modalEl) {
                modalEl.addEventListener('hidden.bs.modal', () => {
                    previewImage.src = '';
                    previewFrame.src = '';
                });
            }

            document.querySelectorAll('.btn-view-file').forEach(btn => {
                btn.addEventListener('click', () => {
                    const url = btn.getAttribute('data-file-url');
                    if (url) {
                        showPreview(url);
                    }
                });
            });
        });
    </script>

<?php include_once('../components/footer.php'); ?>