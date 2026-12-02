<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$counts = $pdo->query("
    SELECT
        SUM(status IN ('pending', 'requested_info')) AS open_submissions,
        SUM(status = 'approved') AS approved_submissions,
        SUM(status = 'rejected') AS rejected_submissions
    FROM product_submissions
")->fetch();
$codeCounts = $pdo->query("
    SELECT
        SUM(status = 'unused') AS unused_codes,
        SUM(status = 'claimed') AS claimed_codes,
        SUM(status = 'revoked') AS revoked_codes
    FROM manufacturer_codes
")->fetch();
$stmt = $pdo->query("
    SELECT s.id, s.name, s.serial_code, s.status, s.created_at, b.name AS brand_name,
           u.username AS retailer_name
    FROM product_submissions s
    JOIN brands b ON b.id = s.brand_id
    JOIN users u ON u.id = s.retailer_id
    WHERE s.status IN ('pending', 'requested_info')
    ORDER BY s.created_at ASC
    LIMIT 10
");
$submissions = $stmt->fetchAll();

$pageTitle = 'Verifier Dashboard';
renderVerifierHeader($pageTitle, 'Review retailer product submissions and manage manufacturer codes', 'dashboard');
?>
<div class="row g-3 mb-3">
    <?php foreach ([
        ['Open submissions', $counts['open_submissions'] ?? 0, 'fa-inbox', 'warning'],
        ['Approved', $counts['approved_submissions'] ?? 0, 'fa-check-circle', 'success'],
        ['Rejected', $counts['rejected_submissions'] ?? 0, 'fa-times-circle', 'danger'],
        ['Unused codes', $codeCounts['unused_codes'] ?? 0, 'fa-key', 'info']
    ] as $stat): ?>
        <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body d-flex align-items-center gap-3">
            <div class="rounded-circle bg-<?php echo $stat[3]; ?> bg-opacity-10 text-<?php echo $stat[3]; ?> p-3"><i class="fas <?php echo $stat[2]; ?> fa-lg"></i></div>
            <div><div class="text-muted small"><?php echo htmlspecialchars($stat[0]); ?></div><strong class="fs-4"><?php echo (int)$stat[1]; ?></strong></div>
        </div></div></div>
    <?php endforeach; ?>
</div>
<section class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Submissions awaiting review</h5>
            <a class="btn btn-primary btn-sm" href="submissions.php">All submissions</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Product</th><th>Brand</th><th>Serial</th><th>Retailer</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($submissions as $submission): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($submission['name']); ?></td>
                        <td><?php echo htmlspecialchars($submission['brand_name']); ?></td>
                        <td><code><?php echo htmlspecialchars($submission['serial_code']); ?></code></td>
                        <td><?php echo htmlspecialchars($submission['retailer_name']); ?></td>
                        <td><span class="badge text-bg-warning"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $submission['status']))); ?></span></td>
                        <td><a class="btn btn-sm btn-outline-primary" href="review.php?id=<?php echo (int)$submission['id']; ?>">Review</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$submissions): ?><tr><td colspan="6" class="text-center text-muted py-4">No submissions are waiting for review.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php renderVerifierFooter(); ?>