<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$error = '';
$success = $_SESSION['verifier_flash'] ?? '';
unset($_SESSION['verifier_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Your session token is invalid. Refresh the page and try again.';
    } elseif (!in_array($action, ['add', 'edit', 'delete'], true)) {
        $error = 'Choose a valid code action.';
    } else {
        try {
            $pdo->beginTransaction();
            $userId = (int)$_SESSION['user_id'];
            $codeId = filter_var($_POST['code_id'] ?? null, FILTER_VALIDATE_INT);

            if ($action === 'add' || $action === 'edit') {
                $serial = trim($_POST['serial_code'] ?? '');
                $brandId = filter_var($_POST['brand_id'] ?? null, FILTER_VALIDATE_INT);
                $sourceReference = trim($_POST['source_reference'] ?? '');
                $status = $_POST['status'] ?? 'unused';

                if ($serial === '' || strlen($serial) > 50 || !$brandId || $sourceReference === '') {
                    throw new RuntimeException('Serial code, brand, and source reference are required.');
                }
                if ($action === 'edit' && !in_array($status, ['unused', 'revoked'], true)) {
                    throw new RuntimeException('Select a valid code status.');
                }

                if ($action === 'add') {
                    $insert = $pdo->prepare("
                        INSERT INTO manufacturer_codes (serial_code, brand_id, created_by, source_reference)
                        VALUES (?, ?, ?, ?)
                    ");
                    $insert->execute([$serial, $brandId, $userId, $sourceReference]);
                    $codeId = (int)$pdo->lastInsertId();
                    $auditAction = 'manufacturer_code_created';
                } else {
                    if (!$codeId || $codeId < 1) {
                        throw new RuntimeException('A valid code ID is required.');
                    }
                    $lock = $pdo->prepare('SELECT status FROM manufacturer_codes WHERE id = ? FOR UPDATE');
                    $lock->execute([$codeId]);
                    $existingCode = $lock->fetch();
                    if (!$existingCode || $existingCode['status'] === 'claimed') {
                        throw new RuntimeException('This code no longer exists or has already been claimed.');
                    }
                    $update = $pdo->prepare("
                        UPDATE manufacturer_codes
                        SET serial_code = ?, brand_id = ?, status = ?, source_reference = ?, updated_at = NOW()
                        WHERE id = ?
                    ");
                    $update->execute([$serial, $brandId, $status, $sourceReference, $codeId]);
                    $auditAction = 'manufacturer_code_updated';
                }
            } else {
                if (!$codeId || $codeId < 1) {
                    throw new RuntimeException('A valid code ID is required.');
                }
                $lock = $pdo->prepare('SELECT status FROM manufacturer_codes WHERE id = ? FOR UPDATE');
                $lock->execute([$codeId]);
                $existingCode = $lock->fetch();
                if (!$existingCode) {
                    throw new RuntimeException('Manufacturer code not found.');
                }
                if ($existingCode['status'] === 'claimed') {
                    $delete = $pdo->prepare("
                        UPDATE manufacturer_codes SET status = 'revoked', updated_at = NOW() WHERE id = ?
                    ");
                    $delete->execute([$codeId]);
                    $auditAction = 'manufacturer_code_revoked';
                } else {
                    $delete = $pdo->prepare('DELETE FROM manufacturer_codes WHERE id = ?');
                    $delete->execute([$codeId]);
                    $auditAction = 'manufacturer_code_deleted';
                }
            }

            $audit = $pdo->prepare("
                INSERT INTO user_activity_logs
                    (user_id, action, entity_type, entity_id, ip_address, user_agent, created_at)
                VALUES (?, ?, 'manufacturer_code', ?, ?, ?, NOW())
            ");
            $audit->execute([
                $userId,
                $auditAction,
                $codeId,
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
            ]);
            $pdo->commit();
            $_SESSION['verifier_flash'] = $action === 'delete' && isset($existingCode) && $existingCode['status'] === 'claimed'
                ? 'Claimed code revoked. Its history has been retained.'
                : 'Manufacturer code saved successfully.';
            header('Location: codes.php');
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
            error_log('Manufacturer code update failed: ' . $e->getMessage());
            $error = 'The code could not be saved. Check that the serial code is unique and the selected brand exists.';
        }
    }
}

$brands = $pdo->query('SELECT id, name FROM brands ORDER BY name')->fetchAll();
$codes = $pdo->query("
    SELECT c.*, b.name AS brand_name, u.username AS creator_name
    FROM manufacturer_codes c
    JOIN brands b ON b.id = c.brand_id
    JOIN users u ON u.id = c.created_by
    ORDER BY c.created_at DESC
")->fetchAll();
renderVerifierHeader('Manufacturer Codes', 'Register, edit, revoke, and audit manufacturer serial codes', 'codes');
?>
<?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
<section class="card"><div class="card-body">
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
        <h5 class="mb-0">Code register</h5>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addCodeModal"><i class="fas fa-plus me-1"></i> Add code</button>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Serial code</th><th>Brand</th><th>Status</th><th>Source reference</th><th>Created by</th><th>Added</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($codes as $code): ?>
                <?php
                    $codeData = htmlspecialchars(json_encode([
                        'id' => $code['id'],
                        'serial_code' => $code['serial_code'],
                        'brand_id' => $code['brand_id'],
                        'status' => $code['status'],
                        'source_reference' => $code['source_reference']
                    ]), ENT_QUOTES, 'UTF-8');
                    $statusBadge = ['unused' => 'success', 'claimed' => 'primary', 'revoked' => 'secondary'][$code['status']];
                ?>
                <tr>
                    <td><code><?php echo htmlspecialchars($code['serial_code']); ?></code></td>
                    <td><?php echo htmlspecialchars($code['brand_name']); ?></td>
                    <td><span class="badge text-bg-<?php echo $statusBadge; ?>"><?php echo htmlspecialchars(ucfirst($code['status'])); ?></span></td>
                    <td><?php echo htmlspecialchars($code['source_reference']); ?></td>
                    <td><?php echo htmlspecialchars($code['creator_name']); ?></td>
                    <td><?php echo htmlspecialchars($code['created_at']); ?></td>
                    <td class="text-nowrap">
                        <?php if ($code['status'] !== 'claimed'): ?>
                            <button class="btn btn-sm btn-outline-primary edit-code" data-code="<?php echo $codeData; ?>" data-bs-toggle="modal" data-bs-target="#editCodeModal" aria-label="Edit code"><i class="fas fa-edit"></i></button>
                        <?php endif; ?>
                        <button class="btn btn-sm btn-outline-danger delete-code" data-id="<?php echo (int)$code['id']; ?>" data-serial="<?php echo htmlspecialchars($code['serial_code'], ENT_QUOTES, 'UTF-8'); ?>" data-status="<?php echo htmlspecialchars($code['status']); ?>" data-bs-toggle="modal" data-bs-target="#deleteCodeModal" aria-label="Delete or revoke code"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$codes): ?><tr><td colspan="7" class="text-center text-muted py-4">No manufacturer codes have been registered.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div></section>

<div class="modal fade" id="addCodeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Add manufacturer code</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form method="post"><div class="modal-body">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken()); ?>">
            <input type="hidden" name="action" value="add">
            <label class="form-label" for="add_serial">Serial code</label><input class="form-control mb-3" id="add_serial" name="serial_code" maxlength="50" required>
            <label class="form-label" for="add_brand">Brand</label><select class="form-select mb-3" id="add_brand" name="brand_id" required>
                <option value="">Select a brand</option><?php foreach ($brands as $brand): ?><option value="<?php echo (int)$brand['id']; ?>"><?php echo htmlspecialchars($brand['name']); ?></option><?php endforeach; ?>
            </select>
            <label class="form-label" for="add_source">Source reference</label><input class="form-control" id="add_source" name="source_reference" maxlength="255" placeholder="Manufacturer batch/reference" required>
        </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Add code</button></div></form>
    </div></div>
</div>
<div class="modal fade" id="editCodeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Edit manufacturer code</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form method="post"><div class="modal-body">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken()); ?>">
            <input type="hidden" name="action" value="edit"><input type="hidden" name="code_id" id="edit_code_id">
            <label class="form-label" for="edit_serial">Serial code</label><input class="form-control mb-3" id="edit_serial" name="serial_code" maxlength="50" required>
            <label class="form-label" for="edit_brand">Brand</label><select class="form-select mb-3" id="edit_brand" name="brand_id" required>
                <?php foreach ($brands as $brand): ?><option value="<?php echo (int)$brand['id']; ?>"><?php echo htmlspecialchars($brand['name']); ?></option><?php endforeach; ?>
            </select>
            <label class="form-label" for="edit_status">Status</label><select class="form-select mb-3" id="edit_status" name="status"><option value="unused">Unused</option><option value="revoked">Revoked</option></select>
            <label class="form-label" for="edit_source">Source reference</label><input class="form-control" id="edit_source" name="source_reference" maxlength="255" required>
        </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Save changes</button></div></form>
    </div></div>
</div>
<div class="modal fade" id="deleteCodeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Delete or revoke code</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form method="post"><div class="modal-body">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken()); ?>">
            <input type="hidden" name="action" value="delete"><input type="hidden" name="code_id" id="delete_code_id">
            <p id="delete_code_message" class="mb-0"></p>
        </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger" type="submit">Confirm</button></div></form>
    </div></div>
</div>
<script>
document.querySelectorAll('.edit-code').forEach(function (button) {
    button.addEventListener('click', function () {
        const code = JSON.parse(button.dataset.code);
        document.getElementById('edit_code_id').value = code.id;
        document.getElementById('edit_serial').value = code.serial_code;
        document.getElementById('edit_brand').value = code.brand_id;
        document.getElementById('edit_status').value = code.status;
        document.getElementById('edit_source').value = code.source_reference;
    });
});
document.querySelectorAll('.delete-code').forEach(function (button) {
    button.addEventListener('click', function () {
        document.getElementById('delete_code_id').value = button.dataset.id;
        const willRevoke = button.dataset.status === 'claimed';
        document.getElementById('delete_code_message').textContent = willRevoke
            ? 'Code ' + button.dataset.serial + ' is claimed; it will be revoked so its history is retained.'
            : 'Delete unused or revoked code ' + button.dataset.serial + '?';
    });
});
</script>
<?php renderVerifierFooter(); ?>