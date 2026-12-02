<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$success = $_SESSION['retailer_flash'] ?? '';
unset($_SESSION['retailer_flash']);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submissionId = filter_var($_POST['submission_id'] ?? null, FILTER_VALIDATE_INT);
    $response = trim($_POST['retailer_response'] ?? '');
    if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Your session token is invalid. Refresh the page and try again.';
    } elseif (!$submissionId || $submissionId < 1 || $response === '') {
        $error = 'Enter a response to the verifier before resubmitting.';
    } else {
        try {
            $pdo->beginTransaction();
            $update = $pdo->prepare("
                UPDATE product_submissions
                SET retailer_response = ?, status = 'pending', reviewer_id = NULL, reviewed_at = NULL
                WHERE id = ? AND retailer_id = ? AND status = 'requested_info'
            ");
            $update->execute([$response, $submissionId, $_SESSION['user_id']]);
            if ($update->rowCount() === 1) {
                $audit = $pdo->prepare("
                    INSERT INTO user_activity_logs
                        (user_id, action, entity_type, entity_id, ip_address, user_agent, created_at)
                    VALUES (?, 'submission_info_provided', 'product_submission', ?, ?, ?, NOW())
                ");
                $audit->execute([
                    $_SESSION['user_id'],
                    $submissionId,
                    $_SERVER['REMOTE_ADDR'] ?? null,
                    $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
                ]);
                $pdo->commit();
                $_SESSION['retailer_flash'] = 'Your additional information was sent for review.';
                header('Location: my-submissions.php');
                exit();
            }
            $pdo->rollBack();
            $error = 'This submission is no longer waiting for additional information.';
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Retailer submission response failed: ' . $e->getMessage());
            $error = 'Your response could not be saved. Please try again.';
        }
    }
}

$stmt = $pdo->prepare("
    SELECT s.*, b.name AS brand_name, reviewer.username AS reviewer_name
    FROM product_submissions s
    JOIN brands b ON b.id = s.brand_id
    LEFT JOIN users reviewer ON reviewer.id = s.reviewer_id
    WHERE s.retailer_id = ?
    ORDER BY s.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$submissions = $stmt->fetchAll();
renderRetailerHeader('My Submissions', 'Track verification decisions and reviewer requests', 'submissions');
?>
<?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<section class="card"><div class="card-body">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Product</th><th>Brand</th><th>Serial</th><th>Barcode</th><th>Submitted</th><th>Status</th><th>Reviewer notes / response</th></tr></thead>
            <tbody>
            <?php foreach ($submissions as $submission): ?>
                <?php $badge = ['pending' => 'warning', 'requested_info' => 'info', 'approved' => 'success', 'rejected' => 'danger'][$submission['status']]; ?>
                <tr>
                    <td><?php echo htmlspecialchars($submission['name']); ?></td>
                    <td><?php echo htmlspecialchars($submission['brand_name']); ?></td>
                    <td><code><?php echo htmlspecialchars($submission['serial_code']); ?></code></td>
                    <td><code><?php echo htmlspecialchars($submission['barcode']); ?></code></td>
                    <td><?php echo htmlspecialchars($submission['created_at']); ?></td>
                    <td><span class="badge text-bg-<?php echo $badge; ?>"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $submission['status']))); ?></span></td>
                    <td>
                        <?php if ($submission['reviewer_notes']): ?><p class="mb-2"><strong>Verifier:</strong> <?php echo nl2br(htmlspecialchars($submission['reviewer_notes'])); ?></p><?php endif; ?>
                        <?php if ($submission['status'] === 'requested_info'): ?>
                            <form method="post" class="mt-2">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken()); ?>">
                                <input type="hidden" name="submission_id" value="<?php echo (int)$submission['id']; ?>">
                                <textarea class="form-control form-control-sm mb-2" name="retailer_response" rows="2" placeholder="Provide the requested information" required><?php echo htmlspecialchars($submission['retailer_response'] ?? ''); ?></textarea>
                                <button class="btn btn-sm btn-primary" type="submit">Send response</button>
                            </form>
                        <?php elseif ($submission['retailer_response']): ?>
                            <p class="mb-0"><strong>Your response:</strong> <?php echo nl2br(htmlspecialchars($submission['retailer_response'])); ?></p>
                        <?php elseif (!$submission['reviewer_notes']): ?>—<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$submissions): ?><tr><td colspan="7" class="text-center text-muted py-4">You have not submitted any products yet. <a href="submit-product.php">Submit a product</a>.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div></section>
<?php renderRetailerFooter(); ?>