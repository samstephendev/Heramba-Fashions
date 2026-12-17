<?php
/**
 * Admin Customer Detail — Heramba Fashion
 * ========================================
 * Shows customer account details, spend metrics, saved addresses,
 * and complete order history.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/config/bootstrap.php';

Session::requireAdmin();

$userModel  = new UserModel();
$orderModel = new OrderModel();
$adminId    = (int) Session::userId();

$customerId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$customer   = $userModel->findById($customerId);

if (!$customer) {
    Session::flash('error', 'Customer not found.');
    header('Location: ' . url('/admin/customers.php'));
    exit;
}

// ── Reset login PIN (customer forgot it and asked on WhatsApp) ─────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset_pin') {
    csrf_verify();
    $newPin = $userModel->adminResetPin($customerId, $adminId);
    if ($newPin === null) {
        Session::flash('error', 'Only customer accounts can have their PIN reset here.');
    } else {
        $_SESSION['hf_reset_pin'] = ['id' => $customerId, 'pin' => $newPin];
    }
    header('Location: ' . url('/admin/customer-detail.php?id=' . $customerId));
    exit;
}
// Show a freshly reset PIN once, then forget it
$resetPin = null;
if (($_SESSION['hf_reset_pin']['id'] ?? 0) === $customerId) {
    $resetPin = (string) $_SESSION['hf_reset_pin']['pin'];
}
unset($_SESSION['hf_reset_pin']);

$pageTitle   = 'Customer: ' . $customer['full_name'];
$topbarTitle = 'Customer Profile';

$stats       = $userModel->getCustomerStats($customerId);
$addresses   = $userModel->getAddresses($customerId);
$ordersData  = $orderModel->getUserOrders($customerId, 1, 50);
$orders      = $ordersData['orders'] ?? [];

$cleanPhone = preg_replace('/\D/', '', $customer['phone'] ?? '');
$waLink = $cleanPhone ? "https://wa.me/" . $cleanPhone . "?text=" . rawurlencode("Hello " . $customer['full_name'] . "! 🌸 Greetings from Heramba Fashion.") : null;

require_once APP_ROOT . '/includes/admin-header.php';
?>

<div style="margin-bottom: 1.5rem;">
    <a href="<?= e(url('/admin/customers.php')) ?>" style="color:var(--admin-maroon);text-decoration:none;font-weight:600;font-size:0.9rem;">
        ← Back to Customers List
    </a>
</div>

<div class="admin-split" style="display:grid;grid-template-columns:1fr 2fr;gap:1.5rem;">

    <!-- Left Column: Profile Card -->
    <div>
        <div class="card">
            <h2 class="card-title" style="margin-bottom:1rem;">Account Info</h2>

            <div style="font-size:1.15rem;font-weight:700;color:var(--admin-maroon);">
                <?= e($customer['full_name']) ?>
            </div>
            <div style="font-size:0.85rem;color:#666;margin:0.25rem 0 1rem;">
                📞 <?= e($customer['phone'] ?? 'No mobile number') ?>
            </div>

            <div style="display:flex;gap:0.5rem;margin-bottom:1.25rem;">
                <?php if ((int)$customer['is_blocked'] === 1): ?>
                    <span class="badge" style="background:#fbebee;color:#c0392b;">Suspended</span>
                <?php else: ?>
                    <span class="badge" style="background:#e8f8f0;color:#27ae60;">Active Account</span>
                <?php endif; ?>
                <span class="badge" style="background:#f5eef3;color:var(--admin-maroon);"><?= e(ucfirst($customer['role'])) ?></span>
            </div>

            <div style="font-size:0.82rem;color:#777;border-top:1px solid #f0eaee;padding-top:0.75rem;line-height:1.6;">
                Joined: <strong><?= e(date('d M Y', strtotime($customer['created_at']))) ?></strong><br>
                Last Login: <strong><?= !empty($customer['last_login_at']) ? e(date('d M Y, h:i A', strtotime($customer['last_login_at']))) : 'Never' ?></strong>
            </div>

            <?php if ($customer['role'] === 'customer'): ?>
            <div style="margin-top:1.25rem;border-top:1px solid #f0eaee;padding-top:1rem;">
                <?php if ($resetPin !== null): ?>
                    <?php $pinWa = $cleanPhone ? 'https://wa.me/' . (strlen($cleanPhone) === 10 ? '91' . $cleanPhone : $cleanPhone) . '?text=' . rawurlencode('Hello ' . $customer['full_name'] . '! Your new Heramba Fashion login PIN is ' . $resetPin . '. Log in with your mobile number and this PIN, then change it in My Account > Profile.') : null; ?>
                    <div style="background:#fff8e6;border:1px solid #f0d9a0;border-radius:10px;padding:0.85rem;margin-bottom:0.75rem;font-size:0.88rem;">
                        New temporary PIN: <strong style="font-size:1.3rem;letter-spacing:0.2em;color:var(--admin-maroon);"><?= e($resetPin) ?></strong><br>
                        <span style="color:#777;">Shown only once. Send it to the customer.</span>
                        <?php if ($pinWa): ?>
                            <a href="<?= e($pinWa) ?>" target="_blank" rel="noopener" class="btn btn-sm" style="background:#25D366;color:#fff;width:100%;justify-content:center;margin-top:0.6rem;">💬 Send PIN on WhatsApp</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <form method="POST" action="<?= e(url('/admin/customer-detail.php?id=' . $customerId)) ?>"
                      onsubmit="return confirm('Give this customer a new temporary login PIN? Their old PIN will stop working.');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="reset_pin">
                    <button type="submit" class="btn btn-sm" style="width:100%;justify-content:center;background:#f5eef3;color:var(--admin-maroon);">🔑 Reset login PIN</button>
                </form>
                <p style="font-size:0.75rem;color:#999;margin:0.4rem 0 0;">Use when the customer forgot their PIN and messaged you.</p>
            </div>
            <?php endif; ?>

            <?php if ($waLink): ?>
            <div style="margin-top:1.25rem;">
                <a href="<?= e($waLink) ?>" target="_blank" rel="noopener" class="btn btn-sm" style="background:#25D366;color:#fff;width:100%;justify-content:center;">
                    💬 Chat on WhatsApp
                </a>
            </div>
            <?php endif; ?>
        </div>

        <!-- Spend Metrics Card -->
        <div class="card">
            <h3 class="card-title" style="font-size:1.05rem;margin-bottom:1rem;">Customer Value</h3>
            <div style="display:flex;justify-content:space-between;margin-bottom:0.5rem;font-size:0.9rem;">
                <span>Total Orders Placed:</span>
                <strong><?= $stats['total_orders'] ?></strong>
            </div>
            <div style="display:flex;justify-content:space-between;margin-bottom:0.5rem;font-size:0.9rem;">
                <span>Total Lifetime Spend:</span>
                <strong style="color:var(--admin-maroon);font-size:1.05rem;">₹<?= number_format($stats['total_spend'], 2) ?></strong>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:0.82rem;color:#777;">
                <span>Last Order:</span>
                <span><?= !empty($stats['last_order_at']) ? e(date('d M Y', strtotime($stats['last_order_at']))) : 'None' ?></span>
            </div>
        </div>

        <!-- Saved Addresses -->
        <div class="card">
            <h3 class="card-title" style="font-size:1.05rem;margin-bottom:0.75rem;">Saved Addresses (<?= count($addresses) ?>)</h3>
            <?php if (empty($addresses)): ?>
                <div style="font-size:0.85rem;color:#888;">No saved addresses in address book.</div>
            <?php else: ?>
                <?php foreach ($addresses as $addr): ?>
                <div style="font-size:0.82rem;line-height:1.5;margin-bottom:0.75rem;padding-bottom:0.75rem;border-bottom:1px solid #f0eaee;">
                    <strong><?= e($addr['recipient_name']) ?></strong> <?= !empty($addr['is_default']) ? '<span style="color:var(--admin-maroon);font-weight:700;">(Default)</span>' : '' ?><br>
                    <?= e($addr['line1']) ?><?= $addr['line2'] ? ', ' . e($addr['line2']) : '' ?><br>
                    <?= e($addr['city']) ?>, <?= e($addr['state']) ?> — <?= e($addr['pincode']) ?><br>
                    <?= e($addr['country']) ?> · 📞 <?= e($addr['phone']) ?>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right Column: Order History -->
    <div>
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Order History (<?= count($orders) ?>)</h2>
            </div>

            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Date</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Order Status</th>
                            <th>Payment</th>
                            <th style="text-align:right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="7" style="text-align:center;color:#888;padding:2rem;">
                                This customer has not placed any orders yet.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $ord): ?>
                        <tr>
                            <td>
                                <a href="<?= e(url('/admin/order-detail.php?id=' . (int)$ord['id'])) ?>" style="color:var(--admin-maroon);font-weight:700;text-decoration:none;">
                                    <?= e($ord['public_order_id']) ?>
                                </a>
                            </td>
                            <td style="font-size:0.8rem;color:#666;white-space:nowrap;">
                                <?= e(date('d M Y', strtotime($ord['created_at']))) ?>
                            </td>
                            <td><?= (int)($ord['item_count'] ?? 1) ?> item<?= (int)($ord['item_count'] ?? 1) !== 1 ? 's' : '' ?></td>
                            <td><strong>₹<?= number_format((float)$ord['total'], 2) ?></strong></td>
                            <td><span class="badge badge-<?= e($ord['status']) ?>"><?= e($ord['status']) ?></span></td>
                            <td><span class="badge badge-<?= e($ord['payment_status']) ?>"><?= e($ord['payment_status']) ?></span></td>
                            <td style="text-align:right;">
                                <a href="<?= e(url('/admin/order-detail.php?id=' . (int)$ord['id'])) ?>" class="btn btn-outline btn-sm">
                                    View Order →
                                </a>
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
