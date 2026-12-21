<?php
/**
 * Admin Offers & Coupons Management — Heramba Fashion
 * ====================================================
 * Modules:
 *   - Create and manage discount coupons and promotional offers
 *   - Percentage, Fixed Amount, and Free Shipping types
 *   - Start/End validity dates and minimum order values
 *   - Confirmation dialogs for deletion
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/config/bootstrap.php';

Session::requireAdmin();

$pageTitle = 'Offers & Coupons';
$topbarTitle = 'Discounts & Promotions';

$offerModel = new OfferModel();
$adminId    = (int) Session::userId();

// ── POST Handlers ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = trim($_POST['action'] ?? '');

    if ($action === 'create_offer' || $action === 'update_offer') {
        $offerId = (int)($_POST['offer_id'] ?? 0);
        $isEdit  = ($action === 'update_offer' && $offerId > 0);

        [$data, $errors] = $offerModel->validateForm($_POST, $isEdit ? $offerId : null);

        if (!empty($errors)) {
            Session::flash('error', implode(' ', $errors));
            $_SESSION['_offer_form'] = $_POST; // keep what the admin typed
            header('Location: ' . url('/admin/offers.php' . ($isEdit ? '?edit=' . $offerId : '')));
            exit;
        }

        try {
            if ($isEdit) {
                $offerModel->updateOffer($offerId, $data, $adminId);
                Session::flash('success', 'Offer updated.');
            } else {
                $offerModel->createOffer($data, $adminId);
                Session::flash('success', 'Offer created successfully.');
            }
        } catch (PDOException $e) {
            error_log('[admin/offers] save failed: ' . $e->getMessage());
            Session::flash('error', 'Could not save the offer. Please try again.');
        }
        header('Location: ' . url('/admin/offers.php'));
        exit;
    }

    if ($action === 'toggle_offer') {
        $offerId = (int)($_POST['offer_id'] ?? 0);
        $state   = $offerId > 0 ? $offerModel->toggleActive($offerId, $adminId) : null;
        if ($state === null) {
            Session::flash('error', 'Offer not found.');
        } else {
            Session::flash('success', $state ? 'Offer resumed.' : 'Offer paused.');
        }
        header('Location: ' . url('/admin/offers.php'));
        exit;
    }

    if ($action === 'delete_offer') {
        $offerId = (int)($_POST['offer_id'] ?? 0);
        if ($offerId > 0) {
            $offerModel->deleteOffer($offerId, $adminId);
            Session::flash('success', 'Offer removed.');
        }
        header('Location: ' . url('/admin/offers.php'));
        exit;
    }
}

// ── Edit mode: prefill the form ───────────────────────────────────────────────
$editOffer = null;
$editId    = (int)($_GET['edit'] ?? 0);
if ($editId > 0) {
    $editOffer = $offerModel->findById($editId);
    if (!$editOffer) {
        Session::flash('error', 'Offer not found.');
        header('Location: ' . url('/admin/offers.php'));
        exit;
    }
}

// Values shown in the form: last failed submission > offer being edited > defaults
$old = $_SESSION['_offer_form'] ?? null;
unset($_SESSION['_offer_form']);
$formVal = static function (string $key, string $default = '') use ($old, $editOffer): string {
    if (is_array($old) && array_key_exists($key, $old)) {
        return is_string($old[$key]) ? $old[$key] : $default;
    }
    if ($editOffer !== null) {
        return match ($key) {
            'starts_at', 'ends_at' => !empty($editOffer[$key]) ? substr((string)$editOffer[$key], 0, 10) : '',
            'target'      => ($editOffer['applies_to'] ?? 'all') === 'all' || empty($editOffer['applies_to_id'])
                                 ? 'all' : $editOffer['applies_to'] . ':' . (int)$editOffer['applies_to_id'],
            'value', 'min_order_value', 'max_discount' => $editOffer[$key] === null ? ''
                                 : (str_contains((string)$editOffer[$key], '.') ? rtrim(rtrim((string)$editOffer[$key], '0'), '.') : (string)$editOffer[$key]),
            'usage_limit' => $editOffer['usage_limit'] !== null ? (string)(int)$editOffer['usage_limit'] : '',
            default       => (string)($editOffer[$key] ?? $default),
        };
    }
    return $default;
};
$formActive = is_array($old) ? !empty($old['is_active']) : ($editOffer === null || (int)$editOffer['is_active'] === 1);
$targets    = $offerModel->targetOptions();
$selTarget  = $formVal('target', 'all');

$offers = $offerModel->adminList();

require_once APP_ROOT . '/includes/admin-header.php';
?>

<div class="admin-split" style="display:grid;grid-template-columns:1fr 2fr;gap:1.5rem;">

    <!-- Left: Create Offer Form -->
    <div>
        <div class="card">
            <h2 class="card-title" style="margin-bottom:1rem;"><?= $editOffer ? 'Edit Offer' : 'Create New Offer' ?></h2>
            <form method="POST" action="<?= e(url('/admin/offers.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $editOffer ? 'update_offer' : 'create_offer' ?>">
                <?php if ($editOffer): ?>
                    <input type="hidden" name="offer_id" value="<?= (int)$editOffer['id'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label class="form-label">Offer Title *</label>
                    <input type="text" name="title" class="form-control" required placeholder="e.g. Festive Launch 15% Off" value="<?= e($formVal('title')) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Coupon Code (optional)</label>
                    <input type="text" name="code" class="form-control" placeholder="e.g. HERAMBA15" style="text-transform:uppercase;" value="<?= e($formVal('code')) ?>">
                    <div style="font-size:0.75rem;color:#777;margin-top:0.25rem;">Leave empty for an offer that applies automatically at checkout.</div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Discount Type *</label>
                        <?php $selType = $formVal('type', 'percent'); ?>
                        <select name="type" class="form-control">
                            <option value="percent" <?= $selType === 'percent' ? 'selected' : '' ?>>Percentage (%)</option>
                            <option value="fixed_amount" <?= $selType === 'fixed_amount' ? 'selected' : '' ?>>Fixed Amount (₹)</option>
                            <option value="free_shipping" <?= $selType === 'free_shipping' ? 'selected' : '' ?>>Free Shipping</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Discount Value</label>
                        <input type="number" step="0.01" min="0" name="value" class="form-control" placeholder="e.g. 15 or 500" value="<?= e($formVal('value')) ?>">
                        <div style="font-size:0.75rem;color:#777;margin-top:0.25rem;">Not needed for Free Shipping.</div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Applies To</label>
                    <select name="target" class="form-control">
                        <option value="all" <?= $selTarget === 'all' ? 'selected' : '' ?>>Whole order (all products)</option>
                        <?php if (!empty($targets['categories'])): ?>
                        <optgroup label="Category">
                            <?php foreach ($targets['categories'] as $cat): $v = 'category:' . (int)$cat['id']; ?>
                                <option value="<?= e($v) ?>" <?= $selTarget === $v ? 'selected' : '' ?>>
                                    <?= e(!empty($cat['parent_name']) ? $cat['parent_name'] . ' › ' . $cat['name'] : $cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                        <?php endif; ?>
                        <?php if (!empty($targets['products'])): ?>
                        <optgroup label="Product">
                            <?php foreach ($targets['products'] as $prod): $v = 'product:' . (int)$prod['id']; ?>
                                <option value="<?= e($v) ?>" <?= $selTarget === $v ? 'selected' : '' ?>><?= e($prod['name']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <?php endif; ?>
                    </select>
                    <div style="font-size:0.75rem;color:#777;margin-top:0.25rem;">Only matching items in the cart are discounted.</div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Minimum order amount (₹)</label>
                        <input type="number" step="0.01" min="0" name="min_order_value" class="form-control" value="<?= e($formVal('min_order_value', '0')) ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Maximum discount (₹, optional)</label>
                        <input type="number" step="0.01" min="0" name="max_discount" class="form-control" placeholder="No limit" value="<?= e($formVal('max_discount')) ?>">
                        <div style="font-size:0.75rem;color:#777;margin-top:0.25rem;">Percentage offers only.</div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">How many orders can use it (optional)</label>
                    <input type="number" step="1" min="1" name="usage_limit" class="form-control" placeholder="Unlimited" value="<?= e($formVal('usage_limit')) ?>">
                    <div style="font-size:0.75rem;color:#777;margin-top:0.25rem;">Total number of orders that can use this offer, e.g. 50.</div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Starts On</label>
                        <input type="date" name="starts_at" class="form-control" value="<?= e($formVal('starts_at')) ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Expires On</label>
                        <input type="date" name="ends_at" class="form-control" value="<?= e($formVal('ends_at')) ?>">
                    </div>
                </div>

                <div class="form-group" style="display:flex;align-items:center;gap:0.6rem;margin-top:0.5rem;">
                    <input type="checkbox" id="is_active_offer" name="is_active" value="1" <?= $formActive ? 'checked' : '' ?> style="width:auto;">
                    <label for="is_active_offer" style="margin:0;font-weight:600;font-size:0.88rem;">Active</label>
                </div>

                <button type="submit" class="btn btn-maroon" style="width:100%;justify-content:center;margin-top:0.5rem;">
                    <?= $editOffer ? 'Save Changes' : 'Save Discount Offer' ?>
                </button>
                <?php if ($editOffer): ?>
                    <a href="<?= e(url('/admin/offers.php')) ?>" class="btn btn-outline btn-sm" style="width:100%;justify-content:center;margin-top:0.5rem;">Cancel Editing</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Right: Offers List -->
    <div>
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Active & Scheduled Offers (<?= count($offers) ?>)</h2>
            </div>

            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Title & Code</th>
                            <th>Benefit</th>
                            <th>Applies To</th>
                            <th>Min Order</th>
                            <th>Used</th>
                            <th>Validity</th>
                            <th>Status</th>
                            <th style="text-align:right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($offers)): ?>
                        <tr>
                            <td colspan="8" style="text-align:center;color:#888;padding:2rem;">
                                No discount offers configured.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($offers as $off): ?>
                        <tr>
                            <td>
                                <strong><?= e($off['title']) ?></strong>
                                <?php if (!empty($off['code'])): ?>
                                    <div><code style="background:#fdf2f5;color:var(--admin-maroon);padding:2px 6px;border-radius:4px;"><?= e($off['code']) ?></code></div>
                                <?php else: ?>
                                    <div style="font-size:0.75rem;color:#888;">Auto-Applied</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong>
                                    <?php if ($off['type'] === 'percent'): ?>
                                        <?= (float)$off['value'] ?>% Off
                                    <?php elseif ($off['type'] === 'fixed_amount'): ?>
                                        ₹<?= number_format((float)$off['value'], 2) ?> Off
                                    <?php else: ?>
                                        Free Shipping
                                    <?php endif; ?>
                                </strong>
                            </td>
                            <td style="font-size:0.8rem;"><?= e($offerModel->targetLabel($off)) ?></td>
                            <td>₹<?= number_format((float)$off['min_order_value'], 2) ?></td>
                            <td style="font-size:0.8rem;white-space:nowrap;">
                                <?= (int)$off['usage_count'] ?><?= $off['usage_limit'] !== null ? ' / ' . (int)$off['usage_limit'] : '' ?>
                            </td>
                            <td style="font-size:0.78rem;color:#666;">
                                <?= !empty($off['starts_at']) ? date('d M', strtotime($off['starts_at'])) : 'Anytime' ?> — 
                                <?= !empty($off['ends_at']) ? date('d M Y', strtotime($off['ends_at'])) : 'No expiry' ?>
                            </td>
                            <td>
                                <span class="badge <?= (int)$off['is_active'] === 1 ? 'badge-active' : 'badge-inactive' ?>">
                                    <?= (int)$off['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td style="text-align:right;white-space:nowrap;">
                                <a href="<?= e(url('/admin/offers.php?edit=' . (int)$off['id'])) ?>" class="btn btn-outline btn-sm">Edit</a>
                                <form method="POST" action="<?= e(url('/admin/offers.php')) ?>" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_offer">
                                    <input type="hidden" name="offer_id" value="<?= (int)$off['id'] ?>">
                                    <button type="submit" class="btn btn-outline btn-sm"><?= (int)$off['is_active'] === 1 ? 'Pause' : 'Resume' ?></button>
                                </form>
                                <button type="button" class="btn btn-danger btn-sm"
                                        onclick="openConfirmModal({
                                            title: 'Delete Offer?',
                                            message: 'Are you sure you want to remove &quot;<?= e(addslashes($off['title'])) ?>&quot;?',
                                            action: '<?= e(url('/admin/offers.php')) ?>',
                                            confirmText: 'Delete Offer',
                                            btnClass: 'btn-danger',
                                            params: { action: 'delete_offer', offer_id: '<?= (int)$off['id'] ?>' }
                                        })">
                                    Delete
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<?php require_once APP_ROOT . '/includes/admin-footer.php'; ?>
