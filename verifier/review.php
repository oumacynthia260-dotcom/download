<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$submissionId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$submissionId || $submissionId < 1) {
    http_response_code(400);
    exit('A valid submission ID is required.');
}

$error = '';
$success = $_SESSION['verifier_flash'] ?? '';
unset($_SESSION['verifier_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $notes = trim($_POST['notes'] ?? '');

    if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Your session token is invalid. Refresh the page and try again.';
    } elseif (!in_array($action, ['approve', 'reject', 'request_info'], true)) {
        $error = 'Choose a valid review action.';
    } elseif ($notes === '') {
        $error = 'Please provide reviewer notes for this decision.';
    } else {
        try {
            $pdo->beginTransaction();
            $lockSubmission = $pdo->prepare('SELECT * FROM product_submissions WHERE id = ? FOR UPDATE');
            $lockSubmission->execute([$submissionId]);
            $sub = $lockSubmission->fetch();

            if (!$sub || !in_array($sub['status'], ['pending', 'requested_info'], true)) {
                throw new RuntimeException('This submission is no longer available for review.');
            }

            if ($action === 'approve') {
                $lockCode = $pdo->prepare("
                    SELECT * FROM manufacturer_codes
                    WHERE serial_code = ? AND brand_id = ?
                    FOR UPDATE
                ");
                $lockCode->execute([$sub['serial_code'], $sub['brand_id']]);
                $code = $lockCode->fetch();

                if (!$code || $code['status'] !== 'unused') {
                    throw new RuntimeException('This serial code is not available for approval.');
                }

                $slugBase = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $sub['name']), '-'));
                $slug = substr($slugBase ?: 'product', 0, 180) . '-' . substr(hash('sha256', $sub['serial_code']), 0, 12);
                $insertProduct = $pdo->prepare("
                    INSERT INTO products
                        (product_code, barcode, name, slug, brand_id, batch_number, price,
                         description, is_active, retailer_id, created_by, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, NOW())
                ");
                $insertProduct->execute([
                    $sub['serial_code'],
                    $sub['barcode'],
                    $sub['name'],
                    $slug,
                    $sub['brand_id'],
                    $sub['batch_number'],
                    $sub['price'],
                    $sub['description'],
                    $sub['retailer_id'],
                    $_SESSION['user_id']
                ]);
                $productId = (int)$pdo->lastInsertId();

                $claimCode = $pdo->prepare("
                    UPDATE manufacturer_codes
                    SET status = 'claimed', claimed_product_id = ?, updated_at = NOW()
                    WHERE id = ? AND status = 'unused'
                ");
                $claimCode->execute([$productId, $code['id']]);
                if ($claimCode->rowCount() !== 1) {
                    throw new RuntimeException('This serial code was claimed by another review.');
                }

                $updateSubmission = $pdo->prepare("
                    UPDATE product_submissions
                    SET status = 'approved', reviewer_id = ?, matched_code_id = ?,
                        reviewer_notes = ?, reviewed_at = NOW()
                    WHERE id = ?
                ");
                $updateSubmission->execute([$_SESSION['user_id'], $code['id'], $notes, $submissionId]);
                $notificationMessage = 'Your product "' . $sub['name'] . '" was approved.';
                $auditAction = 'submission_approved';
            } elseif ($action === 'reject') {
                $updateSubmission = $pdo->prepare("
                    UPDATE product_submissions
                    SET status = 'rejected', reviewer_id = ?, reviewer_notes = ?, reviewed_at = NOW()
                    WHERE id = ?
                ");
                $updateSubmission->execute([$_SESSION['user_id'], $notes, $submissionId]);
                $notificationMessage = 'Your product "' . $sub['name'] . '" was rejected.';
                $auditAction = 'submission_rejected';
            } else {
                $updateSubmission = $pdo->prepare("
                    UPDATE product_submissions
                    SET status = 'requested_info', reviewer_id = ?, reviewer_notes = ?, reviewed_at = NOW()
                    WHERE id = ?
                ");
                $updateSubmission->execute([$_SESSION['user_id'], $notes, $submissionId]);
                $notificationMessage = 'More information is needed for your product "' . $sub['name'] . '".';
                $auditAction = 'submission_info_requested';
            }

            if ($notes !== '') {
                $notificationMessage .= ' Reviewer notes: ' . $notes;
            }
            $notifyRetailer = $pdo->prepare("
                INSERT INTO notifications (user_id, type, title, message, created_at)
                VALUES (?, 'submission_update', 'Product submission update', ?, NOW())
            ");
            $notifyRetailer->execute([$sub['retailer_id'], $notificationMessage]);

            $audit = $pdo->prepare("
                INSERT INTO user_activity_logs
                    (user_id, action, entity_type, entity_id, ip_address, user_agent, created_at)
                VALUES (?, ?, 'product_submission', ?, ?, ?, NOW())
            ");
            $audit->execute([
                $_SESSION['user_id'],
                $auditAction,
                $submissionId,
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
            ]);

            $pdo->commit();
            $_SESSION['verifier_flash'] = 'Review action saved successfully.';
            header('Location: review.php?id=' . $submissionId);
            exit();
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Submission review failed: ' . $e->getMessage());
            $error = 'The review could not be saved. Check that the serial code and barcode are unique, then try again.';
        }
    }
}

$stmt = $pdo->prepare("
    SELECT s.*, b.name AS brand_name, u.username AS retailer_name, u.email AS retailer_email
    FROM product_submissions s
    JOIN brands b ON b.id = s.brand_id
    JOIN users u ON u.id = s.retailer_id
    WHERE s.id = ?
");
$stmt->execute([$submissionId]);
$sub = $stmt->fetch();
if (!$sub) {
    http_response_code(404);
    exit('Submission not found.');
}

$codeStmt = $pdo->prepare('SELECT * FROM manufacturer_codes WHERE serial_code = ? AND brand_id = ?');
$codeStmt->execute([$sub['serial_code'], $sub['brand_id']]);
$code = $codeStmt->fetch();
if (!$code) {
    $verdict = 'NO MATCH - likely counterfeit';
} elseif ($code['status'] === 'claimed') {
    $verdict = 'ALREADY USED - possible duplicate/counterfeit';
} elseif ($code['status'] === 'revoked') {
    $verdict = 'REVOKED code';
} else {
    $verdict = 'MATCH - can be approved';
}

renderVerifierHeader('Review Submission', 'Compare the submitted product with the manufacturer code register', 'submissions');
?>
<?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
<div class="row g-3">
    <div class="col-lg-6">
        <section class="card h-100"><div class="card-body">
            <h5 class="mb-3">Retailer submission</h5>
            <dl class="row mb-0">
                <dt class="col-sm-4">Product</dt><dd class="col-sm-8"><?php echo htmlspecialchars($sub['name']); ?></dd>
                <dt class="col-sm-4">Brand</dt><dd class="col-sm-8"><?php echo htmlspecialchars($sub['brand_name']); ?></dd>
                <dt class="col-sm-4">Serial code</dt><dd class="col-sm-8"><code><?php echo htmlspecialchars($sub['serial_code']); ?></code></dd>
                <dt class="col-sm-4">Barcode</dt><dd class="col-sm-8"><code><?php echo htmlspecialchars($sub['barcode']); ?></code></dd>
                <dt class="col-sm-4">Batch</dt><dd class="col-sm-8"><?php echo htmlspecialchars($sub['batch_number'] ?: 'Not provided'); ?></dd>
                <dt class="col-sm-4">Price</dt><dd class="col-sm-8"><?php echo $sub['price'] !== null ? 'KES ' . htmlspecialchars($sub['price']) : 'Not provided'; ?></dd>
                <dt class="col-sm-4">Retailer</dt><dd class="col-sm-8"><?php echo htmlspecialchars($sub['retailer_name'] . ' (' . $sub['retailer_email'] . ')'); ?></dd>
                <dt class="col-sm-4">Description</dt><dd class="col-sm-8"><?php echo nl2br(htmlspecialchars($sub['description'] ?: 'Not provided')); ?></dd>
                <?php if ($sub['retailer_response']): ?>
                    <dt class="col-sm-4">Retailer response</dt><dd class="col-sm-8"><?php echo nl2br(htmlspecialchars($sub['retailer_response'])); ?></dd>
                <?php endif; ?>
            </dl>
        </div></section>
    </div>
    <div class="col-lg-6">
        <section class="card h-100"><div class="card-body">
            <h5 class="mb-3">Manufacturer pre-check</h5>
            <p class="fs-5 fw-semibold"><?php echo htmlspecialchars($verdict); ?></p>
            <?php if ($code): ?>
                <dl class="row mb-0">
                    <dt class="col-sm-4">Registered serial</dt><dd class="col-sm-8"><code><?php echo htmlspecialchars($code['serial_code']); ?></code></dd>
                    <dt class="col-sm-4">Code status</dt><dd class="col-sm-8"><?php echo htmlspecialchars(ucfirst($code['status'])); ?></dd>
                    <dt class="col-sm-4">Source reference</dt><dd class="col-sm-8"><?php echo htmlspecialchars($code['source_reference']); ?></dd>
                </dl>
            <?php endif; ?>
        </div></section>
    </div>
</div>
<section class="card"><div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0">Decision</h5>
        <span class="badge text-bg-secondary"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $sub['status']))); ?></span>
    </div>
    <?php if (in_array($sub['status'], ['pending', 'requested_info'], true)): ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken()); ?>">
            <label for="notes" class="form-label">Reviewer notes (required)</label>
            <textarea class="form-control mb-3" id="notes" name="notes" rows="4" required><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
            <div class="d-flex flex-wrap gap-2">
                <?php if ($code && $code['status'] === 'unused'): ?><button class="btn btn-success" name="action" value="approve" type="submit"><i class="fas fa-check me-1"></i> Approve</button><?php endif; ?>
                <button class="btn btn-danger" name="action" value="reject" type="submit"><i class="fas fa-times me-1"></i> Reject (counterfeit)</button>
                <button class="btn btn-outline-primary" name="action" value="request_info" type="submit"><i class="fas fa-question-circle me-1"></i> Request info</button>
                <a class="btn btn-outline-secondary" href="submissions.php">Back</a>
            </div>
        </form>
    <?php else: ?>
        <p><strong>Reviewer notes:</strong> <?php echo nl2br(htmlspecialchars($sub['reviewer_notes'] ?: 'None')); ?></p>
        <a class="btn btn-outline-secondary" href="submissions.php">Back to submissions</a>
    <?php endif; ?>
</div></section>
<?php renderVerifierFooter(); ?>