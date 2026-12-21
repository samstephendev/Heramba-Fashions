<?php
/**
 * Admin Store Settings — Heramba Fashion
 * ========================================
 * Modules:
 *   - WhatsApp Number and UPI ID
 *   - Announcement bar texts (editable in settings table)
 *   - Shipping rates and free shipping threshold
 *   - Low-stock threshold
 *   - Contact information
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/config/bootstrap.php';

Session::requireAdmin();

$pageTitle = 'Settings';
$topbarTitle = 'Store Configuration';

$settingModel = new SettingModel();
$adminId      = (int) Session::userId();

// ── POST Handling ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    // Mapping of editable settings keys
    $keys = [
        'whatsapp_number',
        'upi_id',
        'announcement_bar_left',
        'announcement_bar_right',
        'free_shipping_threshold_india',
        'shipping_india',
        'shipping_uae',
        'low_stock_threshold',
        'store_email',
        'store_phone',
        'store_address',
    ];

    // Accept the WhatsApp number however it is typed ("+91 98765 43210", "98765-43210", ...)
    // and store it as digits with the country code, which wa.me links need.
    if (isset($_POST['whatsapp_number'])) {
        $digits = preg_replace('/\D+/', '', (string) $_POST['whatsapp_number']) ?? '';
        $digits = ltrim($digits, '0');
        if (strlen($digits) === 10) {
            $digits = '91' . $digits;   // an Indian mobile typed without the country code
        }
        $_POST['whatsapp_number'] = $digits;
    }

    foreach ($keys as $k) {
        if (isset($_POST[$k])) {
            $settingModel->set($k, trim($_POST[$k]), $adminId);
        }
    }

    Session::flash('success', 'Store settings updated successfully.');
    header('Location: ' . url('/admin/settings.php'));
    exit;
}

$all = $settingModel->all();

require_once APP_ROOT . '/includes/admin-header.php';
?>

<form method="POST" action="<?= e(url('/admin/settings.php')) ?>">
    <?= csrf_field() ?>

    <div class="admin-split" style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;">

        <!-- Left: Payment & Communication -->
        <div>
            <!-- Payment & WhatsApp Details -->
            <div class="card">
                <h2 class="card-title" style="margin-bottom:1.25rem;">Payment & WhatsApp</h2>

                <div class="form-group">
                    <label class="form-label">WhatsApp Contact Number *</label>
                    <input type="text" name="whatsapp_number" class="form-control" required
                           value="<?= e($settingModel->get('whatsapp_number', '919876543210')) ?>"
                           placeholder="e.g. +91 98765 43210">
                    <div style="font-size:0.75rem;color:#777;margin-top:0.25rem;">
                        Type it any way you like. Indian numbers get +91 added automatically. This number receives all customer order messages and WhatsApp chats.
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">UPI ID customers pay to *</label>
                    <input type="text" name="upi_id" class="form-control" required
                           value="<?= e($settingModel->get('upi_id', 'yourname@upi')) ?>"
                           placeholder="e.g. yourname@upi">
                    <div style="font-size:0.75rem;color:#777;margin-top:0.25rem;">
                        Displayed on checkout and confirmation pages ("Online Payment Only, No COD").
                    </div>
                </div>
            </div>

            <!-- Announcement Bar Customization -->
            <div class="card">
                <h2 class="card-title" style="margin-bottom:1.25rem;">Message strip at the top of the website</h2>

                <div class="form-group">
                    <label class="form-label">Left message</label>
                    <input type="text" name="announcement_bar_left" class="form-control"
                           value="<?= e($settingModel->get('announcement_bar_left', 'Pan-India Shipping | International Dispatch to UAE / Dubai')) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Right message</label>
                    <input type="text" name="announcement_bar_right" class="form-control"
                           value="<?= e($settingModel->get('announcement_bar_right', 'No COD | Ready to Ship in 0-3 Days')) ?>">
                </div>
            </div>
        </div>

        <!-- Right: Shipping Rates & Inventory -->
        <div>
            <!-- Shipping Rates -->
            <div class="card">
                <h2 class="card-title" style="margin-bottom:1.25rem;">Delivery charges</h2>

                <div class="form-group">
                    <label class="form-label">Free delivery in India for orders above (₹)</label>
                    <input type="number" step="0.01" name="free_shipping_threshold_india" class="form-control"
                           value="<?= e($settingModel->get('free_shipping_threshold_india', '999.00')) ?>">
                    <div style="font-size:0.75rem;color:#777;margin-top:0.25rem;">
                        Orders equal to or above this amount receive free Pan-India delivery.
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Delivery charge in India (₹)</label>
                        <input type="number" step="0.01" name="shipping_india" class="form-control"
                               value="<?= e($settingModel->get('shipping_india', '99.00')) ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Delivery charge to UAE / abroad (₹)</label>
                        <input type="number" step="0.01" name="shipping_uae" class="form-control"
                               value="<?= e($settingModel->get('shipping_uae', '1499.00')) ?>">
                    </div>
                </div>
            </div>

            <!-- Inventory Alerts & Store Info -->
            <div class="card">
                <h2 class="card-title" style="margin-bottom:1.25rem;">Stock Alerts & Boutique Details</h2>

                <div class="form-group">
                    <label class="form-label">Warn me when stock falls to (pieces)</label>
                    <input type="number" name="low_stock_threshold" class="form-control" min="1" max="100"
                           value="<?= e($settingModel->get('low_stock_threshold', '5')) ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Contact Email</label>
                        <input type="email" name="store_email" class="form-control"
                               value="<?= e($settingModel->get('store_email', 'contact@yourdomain.com')) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Contact Phone</label>
                        <input type="text" name="store_phone" class="form-control"
                               value="<?= e($settingModel->get('store_phone', '+91 98765 43210')) ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Shop address</label>
                    <textarea name="store_address" class="form-control" style="min-height:60px;"><?= e($settingModel->get('store_address', "Heramba Fashion Boutique\n124 Fashion Heritage Avenue\nBangalore, Karnataka 560001\nIndia")) ?></textarea>
                </div>

                <button type="submit" class="btn btn-maroon" style="width:100%;justify-content:center;padding:0.75rem;margin-top:0.5rem;">
                    Save Store Settings
                </button>
            </div>
        </div>

    </div>
</form>

<?php require_once APP_ROOT . '/includes/admin-footer.php'; ?>
