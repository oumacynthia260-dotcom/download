<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$error = '';
$brands = $pdo->query('SELECT id, name FROM brands WHERE is_active = 1 ORDER BY name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $brandId = filter_var($_POST['brand_id'] ?? null, FILTER_VALIDATE_INT);
    $serial = trim($_POST['serial_code'] ?? '');
    $barcode = trim($_POST['barcode'] ?? '');
    $batchNumber = trim($_POST['batch_number'] ?? '');
    $priceInput = trim($_POST['price'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Your session token is invalid. Refresh the page and try again.';
    } elseif ($name === '' || strlen($name) > 200 || !$brandId || $serial === '' || strlen($serial) > 50 || $barcode === '' || strlen($barcode) > 50) {
        $error = 'Enter a product name, valid brand, serial code, and separate barcode.';
    } elseif ($priceInput !== '' && (!is_numeric($priceInput) || (float)$priceInput < 0)) {
        $error = 'Price must be a non-negative number.';
    } else {
        $brandCheck = $pdo->prepare('SELECT id FROM brands WHERE id = ? AND is_active = 1');
        $brandCheck->execute([$brandId]);
        if (!$brandCheck->fetch()) {
            $error = 'Select an active brand.';
        } else {
            try {
                $pdo->beginTransaction();
                $insert = $pdo->prepare("
                    INSERT INTO product_submissions
                        (retailer_id, brand_id, name, serial_code, barcode, batch_number, price, description, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $insert->execute([
                    $_SESSION['user_id'],
                    $brandId,
                    $name,
                    $serial,
                    $barcode,
                    $batchNumber !== '' ? $batchNumber : null,
                    $priceInput !== '' ? $priceInput : null,
                    $description !== '' ? $description : null
                ]);
                $submissionId = (int)$pdo->lastInsertId();
                $audit = $pdo->prepare("
                    INSERT INTO user_activity_logs
                        (user_id, action, entity_type, entity_id, ip_address, user_agent, created_at)
                    VALUES (?, 'product_submitted', 'product_submission', ?, ?, ?, NOW())
                ");
                $audit->execute([
                    $_SESSION['user_id'],
                    $submissionId,
                    $_SERVER['REMOTE_ADDR'] ?? null,
                    $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
                ]);
                $pdo->commit();
                $_SESSION['retailer_flash'] = 'Product submitted for verification.';
                header('Location: my-submissions.php');
                exit();
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Retailer product submission failed: ' . $e->getMessage());
                $error = 'The submission could not be saved. Please try again.';
            }
        }
    }
}

renderRetailerHeader('Submit Product', 'Send a product and its unique manufacturer serial for review', 'submit');
?>
<?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<section class="card"><div class="card-body">
    <?php if (!$brands): ?>
        <div class="alert alert-warning mb-0">No active brands are available. Contact an administrator.</div>
    <?php else: ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken()); ?>">
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label" for="name">Product name *</label><input class="form-control" id="name" name="name" maxlength="200" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required></div>
                <div class="col-md-6"><label class="form-label" for="brand_id">Brand *</label><select class="form-select" id="brand_id" name="brand_id" required><option value="">Select a brand</option><?php foreach ($brands as $brand): ?><option value="<?php echo (int)$brand['id']; ?>" <?php echo (string)($_POST['brand_id'] ?? '') === (string)$brand['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($brand['name']); ?></option><?php endforeach; ?></select></div>
                <div class="col-md-6"><label class="form-label" for="serial_code">Manufacturer serial code *</label><input class="form-control" id="serial_code" name="serial_code" maxlength="50" value="<?php echo htmlspecialchars($_POST['serial_code'] ?? ''); ?>" required><div class="form-text">This must match a registered manufacturer code.</div></div>
                <div class="col-md-6"><label class="form-label" for="barcode">Barcode *</label><input class="form-control" id="barcode" name="barcode" maxlength="50" value="<?php echo htmlspecialchars($_POST['barcode'] ?? ''); ?>" required><div class="form-text">Enter the product barcode separately from its serial code.</div></div>
                <div class="col-md-6"><label class="form-label" for="batch_number">Batch number</label><input class="form-control" id="batch_number" name="batch_number" maxlength="50" value="<?php echo htmlspecialchars($_POST['batch_number'] ?? ''); ?>"></div>
                <div class="col-md-6"><label class="form-label" for="price">Price (KES)</label><input class="form-control" id="price" name="price" type="number" min="0" step="0.01" value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>"></div>
                <div class="col-12"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="4"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea></div>
                <div class="col-12"><button class="btn btn-primary" type="submit"><i class="fas fa-paper-plane me-1"></i> Submit for review</button></div>
            </div>
        </form>
    <?php endif; ?>
</div></section>
<?php renderRetailerFooter(); ?>