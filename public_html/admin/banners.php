<?php
/**
 * Admin Banners & Hero Slider Management — Heramba Fashion
 * ==========================================================
 * Modules:
 *   - Manage homepage hero slider banners & promo cards
 *   - Upload banner images or select vector graphics
 *   - Sort ordering and active toggling
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/config/bootstrap.php';

Session::requireAdmin();

$pageTitle = 'Banners & Slides';
$topbarTitle = 'Promotional Banners';

$bannerModel = new BannerModel();
$adminId     = (int) Session::userId();

// ── Plain-language choices (so staff never type links or colour codes) ──────
// Where the banner's button can send shoppers: link => label.
$bannerDestinations = ['Main pages' => [
    '/collection.php'    => 'All products',
    '/new-arrivals.php'  => 'New arrivals',
    '/offers.php'        => 'Offers & discounts',
]];
// collection.php understands these four sections. Unisex items have no page of
// their own (they show under Girls and Boys), so only their sub-categories are offered.
$sectionParam = ['girls-wear' => 'girls', 'boys-wear' => 'boys', 'infant-wear' => 'infant', 'festive-wear' => 'festive', 'unisex-wear' => 'girls'];
foreach ((new ProductModel())->getCategoryTree(false) as $top) {
    $param = $sectionParam[$top['slug']] ?? null;
    if ($param === null) {
        continue;
    }
    $group = $top['slug'] === 'unisex-wear' ? [] : [('/collection.php?cat=' . $param) => 'All ' . $top['name']];
    foreach ($top['children'] as $sub) {
        $group['/collection.php?cat=' . $param . '&sub=' . rawurlencode((string) $sub['slug'])] = $top['name'] . ' › ' . $sub['name'];
    }
    if ($group) {
        $bannerDestinations[$top['name']] = $group;
    }
}
$destinationLabel = static function (string $link) use ($bannerDestinations): string {
    foreach ($bannerDestinations as $group) {
        if (isset($group[$link])) {
            return $group[$link];
        }
    }
    return 'Shop page';
};

$bannerColours = [
    '#FAF4EB' => 'Cream',
    '#FBEFF1' => 'Blush pink',
    '#FDF1E7' => 'Peach',
    '#EEF6F1' => 'Mint',
    '#EEF3FA' => 'Sky blue',
    '#F3EFF8' => 'Lavender',
];

$readyMadeDesigns = [
    '/assets/images/banner1.svg' => 'Design 1',
    '/assets/images/banner2.svg' => 'Design 2',
    '/assets/images/banner3.svg' => 'Design 3',
];

// ── POST Handlers ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = trim($_POST['action'] ?? '');

    if ($action === 'create_banner') {
        $title      = trim($_POST['title'] ?? '');
        $subtitle   = trim($_POST['subtitle'] ?? '');
        $badgeText  = trim($_POST['badge_text'] ?? '');
        $buttonText = trim($_POST['button_text'] ?? 'Shop Now');
        $buttonUrl  = trim($_POST['button_url'] ?? '');
        $bgColor    = strtoupper(trim($_POST['bg_color'] ?? ''));
        $sortOrder  = (int)($_POST['sort_order'] ?? 0);
        $isActive   = !empty($_POST['is_active']) ? 1 : 0;
        $imageUrl   = trim($_POST['image_url'] ?? '');

        // Only accept the choices offered on the form.
        if ($destinationLabel($buttonUrl) === 'Shop page') {
            $buttonUrl = '/collection.php';
        }
        if (!isset($bannerColours[$bgColor])) {
            $bgColor = '#FAF4EB';
        }
        if (!isset($readyMadeDesigns[$imageUrl])) {
            $imageUrl = '/assets/images/banner1.svg';
        }
        if ($buttonText === '') {
            $buttonText = 'Shop Now';
        }

        // Handle uploaded file if present
        if (!empty($_FILES['banner_file']['name']) && $_FILES['banner_file']['error'] === UPLOAD_ERR_OK) {
            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'];
            $tmpPath = $_FILES['banner_file']['tmp_name'];
            $finfo   = finfo_open(FILEINFO_MIME_TYPE);
            $mime    = finfo_file($finfo, $tmpPath);
            finfo_close($finfo);

            if (in_array($mime, $allowedMimes, true)) {
                $ext = match ($mime) {
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp',
                    'image/svg+xml' => 'svg',
                };
                $newName = 'banner_' . bin2hex(random_bytes(8)) . '.' . $ext;
                $dest    = rtrim(UPLOAD_DIR, '/\\') . DIRECTORY_SEPARATOR . $newName;
                if (ImageStore::save($newName, $mime, $tmpPath)) {
                    $imageUrl = '/media.php?f=' . $newName;   // kept in the database (Render's disk is wiped on restart)
                } elseif (move_uploaded_file($tmpPath, $dest)) {
                    $imageUrl = '/uploads/' . $newName;
                }
            }
        }

        if ($title === '') {
            Session::flash('error', 'Banner title is required.');
        } else {
            $bannerModel->createBanner([
                'title'       => $title,
                'subtitle'    => $subtitle ?: null,
                'badge_text'  => $badgeText ?: null,
                'button_text' => $buttonText,
                'button_url'  => $buttonUrl,
                'image_url'   => $imageUrl,
                'bg_color'    => $bgColor,
                'sort_order'  => $sortOrder,
                'is_active'   => $isActive,
            ], $adminId);
            Session::flash('success', 'Banner created successfully.');
        }
        header('Location: ' . url('/admin/banners.php'));
        exit;
    }

    if ($action === 'delete_banner') {
        $bannerId = (int)($_POST['banner_id'] ?? 0);
        if ($bannerId > 0) {
            $bannerModel->deleteBanner($bannerId, $adminId);
            Session::flash('success', 'Banner deleted.');
        }
        header('Location: ' . url('/admin/banners.php'));
        exit;
    }
}

$banners = $bannerModel->adminList();

require_once APP_ROOT . '/includes/admin-header.php';
?>

<div class="admin-split" style="display:grid;grid-template-columns:1fr 2fr;gap:1.5rem;">

    <!-- Left: Add Banner Form -->
    <div>
        <div class="card">
            <h2 class="card-title" style="margin-bottom:1rem;">Add New Banner / Slide</h2>
            <form method="POST" action="<?= e(url('/admin/banners.php')) ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create_banner">

                <div class="form-group">
                    <label class="form-label">Main Heading / Title *</label>
                    <input type="text" name="title" class="form-control" required placeholder="e.g. Adorable Styles for Little Princesses">
                </div>

                <div class="form-group">
                    <label class="form-label">Subtitle / Description</label>
                    <textarea name="subtitle" class="form-control" style="min-height:70px;" placeholder="Brief promotional narrative..."></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Small label above heading</label>
                        <input type="text" name="badge_text" class="form-control" placeholder="e.g. NEW ARRIVALS">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Button words</label>
                        <input type="text" name="button_text" class="form-control" value="Shop Now">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="b_dest">When shoppers tap the button, show them</label>
                    <select id="b_dest" name="button_url" class="form-control">
                        <?php foreach ($bannerDestinations as $groupName => $group): ?>
                            <optgroup label="<?= e($groupName) ?>">
                                <?php foreach ($group as $link => $label): ?>
                                    <option value="<?= e($link) ?>"><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <span class="form-label" style="display:block;">Background colour</span>
                    <div style="display:flex;flex-wrap:wrap;gap:0.5rem;">
                        <?php $firstColour = true; foreach ($bannerColours as $hex => $name): ?>
                            <label style="display:inline-flex;align-items:center;gap:0.35rem;border:1px solid #e0d4dd;border-radius:6px;padding:0.25rem 0.5rem;font-size:0.8rem;background:#fff;cursor:pointer;margin:0;">
                                <input type="radio" name="bg_color" value="<?= e($hex) ?>" <?= $firstColour ? 'checked' : '' ?> style="width:auto;margin:0;">
                                <span style="width:16px;height:16px;border-radius:50%;border:1px solid #ccc;background:<?= e($hex) ?>;"></span>
                                <?= e($name) ?>
                            </label>
                        <?php $firstColour = false; endforeach; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Banner photo</label>
                    <input type="file" name="banner_file" accept="image/*" class="form-control">
                    <div style="font-size:0.75rem;color:#777;margin-top:0.25rem;">Optional. If you don't upload a photo, the design picked below is used.</div>
                </div>

                <div class="form-group">
                    <span class="form-label" style="display:block;">No photo? Pick a ready-made design</span>
                    <div style="display:flex;gap:0.5rem;">
                        <?php $firstDesign = true; foreach ($readyMadeDesigns as $path => $name): ?>
                            <label style="flex:1;text-align:center;border:1px solid #e0d4dd;border-radius:6px;padding:0.3rem;font-size:0.75rem;background:#fff;cursor:pointer;margin:0;">
                                <img src="<?= e(asset($path)) ?>" alt="" style="width:100%;height:48px;object-fit:cover;border-radius:4px;display:block;margin-bottom:0.25rem;">
                                <input type="radio" name="image_url" value="<?= e($path) ?>" <?= $firstDesign ? 'checked' : '' ?> style="width:auto;margin:0;"> <?= e($name) ?>
                            </label>
                        <?php $firstDesign = false; endforeach; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="b_pos">Position in slider</label>
                    <input type="number" id="b_pos" name="sort_order" class="form-control" value="<?= count($banners) + 1 ?>" min="0">
                    <div style="font-size:0.75rem;color:#777;margin-top:0.25rem;">1 shows first, 2 second, and so on.</div>
                </div>

                <div class="form-group" style="display:flex;align-items:center;gap:0.6rem;">
                    <input type="checkbox" id="is_active_b" name="is_active" value="1" checked style="width:auto;">
                    <label for="is_active_b" style="margin:0;font-weight:600;font-size:0.88rem;">Show on the homepage</label>
                </div>

                <button type="submit" class="btn btn-maroon" style="width:100%;justify-content:center;margin-top:0.5rem;">
                    Create Banner
                </button>
            </form>
        </div>
    </div>

    <!-- Right: Banners Listing -->
    <div>
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Your banners (<?= count($banners) ?>)</h2>
            </div>

            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th style="width:70px;">Preview</th>
                            <th>Title & Details</th>
                            <th>Button</th>
                            <th>Position</th>
                            <th>Status</th>
                            <th style="text-align:right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($banners)): ?>
                        <tr>
                            <td colspan="6" style="text-align:center;color:#888;padding:2rem;">
                                No custom banners created. The homepage uses default promotional slides.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($banners as $b): ?>
                        <tr>
                            <td>
                                <img src="<?= e(image_url($b['image_url'])) ?>" alt="" 
                                     style="width:60px;height:45px;object-fit:cover;border-radius:6px;border:1px solid #ddd;"
                                     onerror="this.src='<?= e(asset('/assets/images/placeholder.svg')) ?>'">
                            </td>
                            <td>
                                <strong><?= e($b['title']) ?></strong>
                                <?php if (!empty($b['badge_text'])): ?>
                                    <div style="font-size:0.75rem;color:var(--admin-gold);font-weight:700;"><?= e($b['badge_text']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span style="font-size:0.8rem;background:#f5edf2;padding:2px 8px;border-radius:4px;color:var(--admin-maroon);">
                                    <?= e($b['button_text']) ?> → <?= e($destinationLabel((string) $b['button_url'])) ?>
                                </span>
                            </td>
                            <td><?= (int)$b['sort_order'] ?></td>
                            <td>
                                <span class="badge <?= (int)$b['is_active'] === 1 ? 'badge-active' : 'badge-inactive' ?>">
                                    <?= (int)$b['is_active'] === 1 ? 'Active' : 'Hidden' ?>
                                </span>
                            </td>
                            <td style="text-align:right;">
                                <button type="button" class="btn btn-danger btn-sm"
                                        onclick="openConfirmModal({
                                            title: 'Delete Banner?',
                                            message: 'Are you sure you want to remove &quot;<?= e(addslashes($b['title'])) ?>&quot;?',
                                            action: '<?= e(url('/admin/banners.php')) ?>',
                                            confirmText: 'Delete Banner',
                                            btnClass: 'btn-danger',
                                            params: { action: 'delete_banner', banner_id: '<?= (int)$b['id'] ?>' }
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
