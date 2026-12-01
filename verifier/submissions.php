<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$stmt = $pdo->query("
    SELECT s.id, s.name, s.serial_code, s.barcode, s.status, s.created_at,
           b.name AS brand_name, u.username AS retailer_name
    FROM product_submissions s
    JOIN brands b ON b.id = s.brand_id
    JOIN users u ON u.id = s.retailer_id
    ORDER BY FIELD(s.status, 'pending', 'requested_info', 'approved', 'rejected'), s.created_at DESC
");
$submissions = $stmt->fetchAll();

renderVerifierHeader('Product Submissions', 'Review and track products submitted by retailers', 'submissions');
?>
<section class="card"><div class="card-body">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Product</th><th>Brand</th><th>Serial code</th><th>Barcode</th><th>Retailer</th><th>Submitted</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($submissions as $submission): ?>
                <?php $badge = ['pending' => 'warning', 'requested_info' => 'info', 'approved' => 'success', 'rejected' => 'danger'][$submission['status']]; ?>
                <tr>
                    <td><?php echo htmlspecialchars($submission['name']); ?></td>
                    <td><?php echo htmlspecialchars($submission['brand_name']); ?></td>
                    <td><code><?php echo htmlspecialchars($submission['serial_code']); ?></code></td>
                    <td><code><?php echo htmlspecialchars($submission['barcode']); ?></code></td>
                    <td><?php echo htmlspecialchars($submission['retailer_name']); ?></td>
                    <td><?php echo htmlspecialchars($submission['created_at']); ?></td>
                    <td><span class="badge text-bg-<?php echo $badge; ?>"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $submission['status']))); ?></span></td>
                    <td><?php if (in_array($submission['status'], ['pending', 'requested_info'], true)): ?><a class="btn btn-sm btn-outline-primary" href="review.php?id=<?php echo (int)$submission['id']; ?>">Review</a><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$submissions): ?><tr><td colspan="8" class="text-center text-muted py-4">No product submissions yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div></section>
<?php renderVerifierFooter(); ?>