<?php
/**
 * Admin Product Add/Edit Form — Heramba Fashion
 * ===============================================
 * Features:
 *   - Create or edit product details
 *   - Category selection
 *   - Price & discount
 *   - Multiple image upload (JPG/PNG/WEBP, real MIME check, random filename, size limit)
 *   - Set primary image & delete images
 *   - Manage variants: add every size × colour pair at once, edit stock in place
 *   - Tag each gallery photo with its colour (the product page switches photo on colour pick)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/config/bootstrap.php';

Session::requireAdmin();

$productModel = new ProductModel();
$adminId      = (int) Session::userId();

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$product   = null;
$images    = [];
$variants  = [];

if ($productId > 0) {
    $product = $productModel->findById($productId);
    if (!$product) {
        Session::flash('error', 'Product not found.');
        header('Location: ' . url('/admin/products.php'));
        exit;
    }
    $images   = $productModel->getProductImages($productId);
    $variants = $productModel->getProductVariants($productId);
}

$pageTitle   = $productId > 0 ? 'Edit Product: ' . $product['name'] : 'Add New Product';
$topbarTitle = $productId > 0 ? 'Edit Product' : 'Create Product';

// ── POST Handling ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $subAction = trim($_POST['sub_action'] ?? 'save_product');

    // ── 1. Set Primary Image ──────────────────────────────────────────────────
    if ($subAction === 'set_primary_image' && $productId > 0) {
        $imgId = (int)($_POST['image_id'] ?? 0);
        if ($imgId > 0) {
            $productModel->setPrimaryImage($imgId, $productId, $adminId);
            Session::flash('success', 'Primary image updated.');
        }
        header('Location: ' . url('/admin/product-form.php?id=' . $productId));
        exit;
    }

    // ── 2. Delete Image ───────────────────────────────────────────────────────
    if ($subAction === 'delete_image' && $productId > 0) {
        $imgId = (int)($_POST['image_id'] ?? 0);
        if ($imgId > 0) {
            $productModel->deleteImage($imgId, $adminId);
            Session::flash('success', 'Image deleted.');
        }
        header('Location: ' . url('/admin/product-form.php?id=' . $productId));
        exit;
    }

    // ── 3. Add Variants (every ticked size × every colour) ─────────────────────
    if ($subAction === 'add_variants' && $productId > 0) {
        $sizes = array_map('strval', (array)($_POST['sizes'] ?? []));
        foreach (preg_split('/[,\n\r]+/', (string)($_POST['custom_sizes'] ?? '')) ?: [] as $extra) {
            $sizes[] = $extra;
        }
        $sizes = array_map(static fn ($l) => mb_substr(trim(preg_replace('/\s+/', ' ', $l) ?? ''), 0, 30), $sizes);
        $sizes = catalog_sort_sizes($sizes);
        $colors   = catalog_parse_colors((string)($_POST['colors'] ?? ''));
        $stockQty = max(0, (int)($_POST['stock_qty'] ?? 0));
        $skuPref  = mb_substr((string)($_POST['sku_prefix'] ?? ''), 0, 40);

        if (empty($sizes)) {
            Session::flash('error', 'Tick at least one size (or type one in "Other sizes").');
        } else {
            $res = $productModel->addVariantsBulk($productId, $sizes, $colors, $stockQty, $skuPref, $adminId);
            $msg = $res['added'] . ' variant' . ($res['added'] === 1 ? '' : 's') . ' added.';
            if ($res['skipped'] > 0) {
                $msg .= ' ' . $res['skipped'] . ' already existed and were left as they were.';
            }
            Session::flash('success', $msg);
        }
        header('Location: ' . url('/admin/product-form.php?id=' . $productId) . '#variants');
        exit;
    }

    // ── 3b. Update one variant's stock ─────────────────────────────────────────
    if ($subAction === 'update_variant_stock' && $productId > 0) {
        $variantId = (int)($_POST['variant_id'] ?? 0);
        if ($variantId > 0) {
            $productModel->setProductVariantStock($variantId, $productId, (int)($_POST['stock_qty'] ?? 0), $adminId);
            Session::flash('success', 'Stock updated.');
        }
        header('Location: ' . url('/admin/product-form.php?id=' . $productId) . '#variants');
        exit;
    }

    // ── 3c. Tag a photo with its colour ────────────────────────────────────────
    if ($subAction === 'set_image_color' && $productId > 0) {
        $imgId = (int)($_POST['image_id'] ?? 0);
        $color = trim((string)($_POST['color'] ?? ''));
        if ($imgId > 0) {
            if ($productModel->setImageColor($imgId, $productId, $color !== '' ? mb_substr($color, 0, 60) : null, $adminId)) {
                Session::flash('success', $color !== '' ? "Photo linked to {$color}." : 'Photo colour cleared.');
            } else {
                Session::flash('error', 'Photo colours need a one-time database update: run sql/updates/add-category-and-colour-photos.sql.');
            }
        }
        header('Location: ' . url('/admin/product-form.php?id=' . $productId) . '#gallery');
        exit;
    }

    // ── 4. Delete Variant ─────────────────────────────────────────────────────
    if ($subAction === 'delete_variant' && $productId > 0) {
        $variantId = (int)($_POST['variant_id'] ?? 0);
        if ($variantId > 0) {
            $productModel->deleteVariant($variantId, $adminId);
            Session::flash('success', 'Variant removed.');
        }
        header('Location: ' . url('/admin/product-form.php?id=' . $productId));
        exit;
    }

    // ── 5. Main Save Product (Create or Update) ───────────────────────────────
    if ($subAction === 'save_product') {
        $name        = trim($_POST['name'] ?? '');
        $categoryId  = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $basePrice   = (float)($_POST['base_price'] ?? 0);
        $comparePrice= !empty($_POST['compare_price']) ? (float)$_POST['compare_price'] : null;
        $shortDesc   = trim($_POST['short_desc'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $material    = trim($_POST['material'] ?? '');
        $design      = trim($_POST['design'] ?? '');
        $neck        = trim($_POST['neck'] ?? '');
        $sleeves     = trim($_POST['sleeves'] ?? '');
        $closure     = trim($_POST['closure'] ?? '');
        $isNew       = !empty($_POST['is_new']) ? 1 : 0;
        $isFeatured  = !empty($_POST['is_featured']) ? 1 : 0;
        $isActive    = !empty($_POST['is_active']) ? 1 : 0;
        $metaTitle   = trim($_POST['meta_title'] ?? '');
        $metaDesc    = trim($_POST['meta_desc'] ?? '');

        // Calculate discount percentage if compare price provided
        $discountPct = null;
        if ($comparePrice !== null && $comparePrice > $basePrice && $comparePrice > 0) {
            $discountPct = (int) round((($comparePrice - $basePrice) / $comparePrice) * 100);
        }

        // Generate slug
        $slug = trim($_POST['slug'] ?? '');
        if ($slug === '') {
            $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $name));
            $slug = trim($slug, '-');
        }

        $data = [
            'category_id'   => $categoryId,
            'name'          => $name,
            'slug'          => $slug,
            'description'   => $description,
            'short_desc'    => $shortDesc,
            'base_price'    => $basePrice,
            'compare_price' => $comparePrice,
            'discount_pct'  => $discountPct,
            'material'      => $material,
            'design'        => $design,
            'neck'          => $neck,
            'sleeves'       => $sleeves,
            'closure'       => $closure,
            'is_new'        => $isNew,
            'is_featured'   => $isFeatured,
            'is_active'     => $isActive,
            'meta_title'    => $metaTitle,
            'meta_desc'     => $metaDesc,
            'sort_order'    => (int)($_POST['sort_order'] ?? 0),
        ];

        $targetId = $productId;
        if ($productId > 0) {
            $productModel->adminUpdate($productId, $data);
            Session::flash('success', 'Product details updated successfully.');
        } else {
            $targetId = $productModel->adminCreate($data);
            Session::flash('success', 'Product created successfully! You can now add variants and gallery images.');
        }

        // ── Handle Multiple Image Uploads ──
        if (!empty($_FILES['images']['name'][0])) {
            $uploadErrors = [];
            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
            $maxBytes     = 5 * 1024 * 1024; // 5 MB

            if (!is_dir(UPLOAD_DIR)) {
                @mkdir(UPLOAD_DIR, 0755, true);
            }

            $count = count($_FILES['images']['name']);
            for ($i = 0; $i < $count; $i++) {
                $uploadErr = $_FILES['images']['error'][$i];
                if ($uploadErr === UPLOAD_ERR_INI_SIZE || $uploadErr === UPLOAD_ERR_FORM_SIZE) {
                    // Previously skipped silently, so the photo just never appeared
                    $uploadErrors[] = "File {$_FILES['images']['name'][$i]} is larger than the server allows ("
                        . ini_get('upload_max_filesize') . '). Please resize it and upload again.';
                    continue;
                }
                if ($uploadErr !== UPLOAD_ERR_OK && $uploadErr !== UPLOAD_ERR_NO_FILE) {
                    $uploadErrors[] = "File {$_FILES['images']['name'][$i]} could not be uploaded. Please try again.";
                    continue;
                }
                if ($uploadErr === UPLOAD_ERR_OK) {
                    $tmpPath  = $_FILES['images']['tmp_name'][$i];
                    $fileSize = $_FILES['images']['size'][$i];

                    if ($fileSize > $maxBytes) {
                        $uploadErrors[] = "File {$_FILES['images']['name'][$i]} exceeds 5MB limit.";
                        continue;
                    }

                    // Check real MIME type
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime  = finfo_file($finfo, $tmpPath);
                    finfo_close($finfo);

                    if (!in_array($mime, $allowedMimes, true)) {
                        $uploadErrors[] = "File {$_FILES['images']['name'][$i]} is not a valid JPG, PNG, or WebP image.";
                        continue;
                    }

                    // Map extension safely
                    $ext = match ($mime) {
                        'image/jpeg' => 'jpg',
                        'image/png'  => 'png',
                        'image/webp' => 'webp',
                    };

                    $randomName = 'prod_' . bin2hex(random_bytes(10)) . '.' . $ext;
                    $destPath   = rtrim(UPLOAD_DIR, '/\\') . DIRECTORY_SEPARATOR . $randomName;

                    // Keep the image in the database (Render's disk is wiped on restart);
                    // fall back to the uploads folder if the image_blobs table is missing.
                    if (ImageStore::save($randomName, $mime, $tmpPath) || move_uploaded_file($tmpPath, $destPath)) {
                        // If it's the very first image for the product, make it primary
                        $existingCount = count($productModel->getProductImages($targetId));
                        $isPrimary     = ($existingCount === 0);
                        $productModel->addImage($targetId, $randomName, $name, $isPrimary);
                    } else {
                        $uploadErrors[] = "Failed to save {$_FILES['images']['name'][$i]} to disk.";
                    }
                }
            }

            if (!empty($uploadErrors)) {
                Session::flash('error', implode(' ', $uploadErrors));
            }
        }

        header('Location: ' . url('/admin/product-form.php?id=' . $targetId));
        exit;
    }
}

$categoryTree = $productModel->getCategoryTree(true);

// Colours already used by this product's variants (for the photo colour picker)
$variantColors = [];
foreach ($variants as $v) {
    $c = trim((string)($v['color'] ?? ''));
    if ($c !== '' && !in_array($c, $variantColors, true)) {
        $variantColors[] = $c;
    }
}

// Size tick-boxes: the usual sizes plus any odd ones already used on the site
$sizeOptions = catalog_sort_sizes(array_merge(catalog_size_presets(), $productModel->getSizeLabelsInUse()));

require_once APP_ROOT . '/includes/admin-header.php';
?>

<div style="margin-bottom: 1.5rem;">
    <a href="<?= e(url('/admin/products.php')) ?>" style="color:var(--admin-maroon);text-decoration:none;font-weight:600;font-size:0.9rem;">
        ← Back to Products List
    </a>
</div>

<form method="POST" action="<?= e(url('/admin/product-form.php' . ($productId > 0 ? '?id=' . $productId : ''))) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="sub_action" value="save_product">

    <div class="admin-split" style="display:grid;grid-template-columns:2fr 1fr;gap:1.5rem;">

        <!-- Left Column: Primary Details -->
        <div>
            <div class="card">
                <h2 class="card-title" style="margin-bottom:1.25rem;">General Information</h2>

                <div class="form-group">
                    <label class="form-label" for="prod_name">Product Name *</label>
                    <input type="text" id="prod_name" name="name" class="form-control" required
                           value="<?= e($product['name'] ?? '') ?>" placeholder="e.g. Royal Maroon Silk Anarkali Frock">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="prod_cat">Category *</label>
                        <select id="prod_cat" name="category_id" class="form-control" required>
                            <option value="">Select a category</option>
                            <?php $selCat = (int)($product['category_id'] ?? 0); ?>
                            <?php foreach ($categoryTree as $top): ?>
                                <optgroup label="<?= e($top['name']) ?>">
                                    <option value="<?= (int)$top['id'] ?>" <?= $selCat === (int)$top['id'] ? 'selected' : '' ?>>
                                        <?= e($top['name']) ?> (general)
                                    </option>
                                    <?php foreach ($top['children'] as $sub): ?>
                                        <option value="<?= (int)$sub['id'] ?>" <?= $selCat === (int)$sub['id'] ? 'selected' : '' ?>>
                                            <?= e($top['name']) ?> › <?= e($sub['name']) ?><?= (int)$sub['is_active'] === 1 ? '' : ' (hidden)' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                        <a href="<?= e(url('/admin/categories.php')) ?>" style="font-size:0.75rem;color:var(--admin-maroon);">+ Add or rename categories</a>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="prod_slug">Slug (URL identifier)</label>
                        <input type="text" id="prod_slug" name="slug" class="form-control"
                               value="<?= e($product['slug'] ?? '') ?>" placeholder="leave empty to auto-generate">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="prod_short">Short Summary / Tagline</label>
                    <input type="text" id="prod_short" name="short_desc" class="form-control"
                           value="<?= e($product['short_desc'] ?? '') ?>" placeholder="Brief 1-line highlight">
                </div>

                <div class="form-group">
                    <label class="form-label" for="prod_desc">Full Description</label>
                    <textarea id="prod_desc" name="description" class="form-control" style="min-height:120px;"><?= e($product['description'] ?? '') ?></textarea>
                </div>
            </div>

            <!-- Pricing & Fabric Specifications -->
            <div class="card">
                <h2 class="card-title" style="margin-bottom:1.25rem;">Pricing & Fabric Specifications</h2>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="base_price">Selling Price (₹) *</label>
                        <input type="number" step="0.01" id="base_price" name="base_price" class="form-control" required
                               value="<?= e($product['base_price'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="compare_price">Original / Compare Price (₹)</label>
                        <input type="number" step="0.01" id="compare_price" name="compare_price" class="form-control"
                               value="<?= e($product['compare_price'] ?? '') ?>" placeholder="Crossed-out price">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Material / Fabric</label>
                        <input type="text" name="material" class="form-control" value="<?= e($product['material'] ?? '') ?>" placeholder="e.g. Pure Chanderi Silk">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Design / Pattern</label>
                        <input type="text" name="design" class="form-control" value="<?= e($product['design'] ?? '') ?>" placeholder="e.g. Floral Embroidery">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Neck Style</label>
                        <input type="text" name="neck" class="form-control" value="<?= e($product['neck'] ?? '') ?>" placeholder="e.g. Round Neck with Zari">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Sleeves</label>
                        <input type="text" name="sleeves" class="form-control" value="<?= e($product['sleeves'] ?? '') ?>" placeholder="e.g. Flutter Sleeves">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Closure</label>
                        <input type="text" name="closure" class="form-control" value="<?= e($product['closure'] ?? '') ?>" placeholder="e.g. Back Zipper & Tie-up">
                    </div>
                </div>
            </div>

            <!-- Image Upload Section -->
            <div class="card" id="gallery">
                <h2 class="card-title" style="margin-bottom:0.5rem;">Product Gallery Images</h2>
                <p style="font-size:0.85rem;color:#777;margin:0 0 1.25rem;">
                    Upload high quality photos. Supported formats: JPG, PNG, WebP (max 5MB each).
                    <?php if (!empty($variantColors)): ?>
                        Pick the colour each photo shows, so the shop switches to it when a customer picks that colour.
                    <?php endif; ?>
                </p>

                <div class="form-group">
                    <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" class="form-control">
                </div>

                <?php if (!empty($images)): ?>
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(min(120px,100%),1fr));gap:1rem;margin-top:1.5rem;">
                    <?php foreach ($images as $img): ?>
                    <div style="border:1.5px solid <?= $img['is_primary'] ? 'var(--admin-maroon)' : '#e0d4dd' ?>;border-radius:8px;padding:0.5rem;text-align:center;background:#fff;position:relative;">
                        <?php if ($img['is_primary']): ?>
                            <span style="position:absolute;top:4px;left:4px;background:var(--admin-maroon);color:#fff;font-size:0.65rem;font-weight:700;padding:2px 6px;border-radius:4px;">PRIMARY</span>
                        <?php endif; ?>
                        <img src="<?= e(image_url($img['image_path'])) ?>" alt="" 
                             style="width:100%;aspect-ratio:1/1;object-fit:cover;border-radius:4px;"
                             onerror="this.src='<?= e(asset('/assets/images/placeholder.svg')) ?>'">

                        <?php if (!empty($variantColors) || !empty($img['color'])): ?>
                        <select form="form-imgcolor-<?= (int)$img['id'] ?>" name="color" class="form-control js-autosubmit"
                                style="margin-top:0.4rem;font-size:0.75rem;padding:0.25rem;height:auto;" aria-label="Colour shown in this photo">
                            <option value="">Colour: any</option>
                            <?php foreach (array_unique(array_merge($variantColors, array_filter([(string)($img['color'] ?? '')]))) as $vc): ?>
                                <option value="<?= e($vc) ?>" <?= ($img['color'] ?? '') === $vc ? 'selected' : '' ?>><?= e($vc) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php endif; ?>

                        <div style="margin-top:0.5rem;display:flex;justify-content:center;gap:0.35rem;">
                            <?php if (!$img['is_primary']): ?>
                            <button type="submit" form="form-primary-<?= (int)$img['id'] ?>" class="btn btn-outline btn-sm" style="font-size:0.7rem;padding:0.2rem 0.5rem;" title="Set as primary image">
                                ⭐ Primary
                            </button>
                            <?php endif; ?>
                            <button type="button" class="btn btn-danger btn-sm" style="font-size:0.7rem;padding:0.2rem 0.5rem;" title="Delete image"
                                    onclick="openConfirmModal({
                                        title: 'Delete Image?',
                                        message: 'Are you sure you want to remove this photo from the gallery?',
                                        action: '<?= e(url('/admin/product-form.php?id=' . $productId)) ?>',
                                        confirmText: 'Delete',
                                        btnClass: 'btn-danger',
                                        params: { sub_action: 'delete_image', image_id: '<?= (int)$img['id'] ?>' }
                                    })">
                                🗑️
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Variants & Stock Management (if product created) -->
            <?php if ($productId > 0): ?>
            <div class="card" id="variants">
                <div class="card-header">
                    <h2 class="card-title">Size & Colour Variants</h2>
                    <span style="font-size:0.8rem;color:#888;"><?= count($variants) ?> variant<?= count($variants) === 1 ? '' : 's' ?></span>
                </div>
                <p style="font-size:0.85rem;color:#777;margin:0 0 1rem;">
                    One product, many variants: each colour in each size is one variant with its own stock.
                    Don't add the same design again as a separate product for another colour.
                </p>

                <div class="table-responsive" style="margin-bottom:1.5rem;">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Colour</th>
                                <th>Age / Size</th>
                                <th>SKU</th>
                                <th>Stock Qty</th>
                                <th style="text-align:right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($variants)): ?>
                            <tr>
                                <td colspan="5" style="text-align:center;color:#888;padding:1rem;">
                                    No variants yet. Tick the sizes and type the colours below.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php
                            $sizeOrder = array_flip(catalog_sort_sizes(array_column($variants, 'age_label')));
                            $colorOrder = [];
                            foreach ($variants as $v) { $colorOrder[(string)($v['color'] ?? '')] ??= count($colorOrder); }
                            $sortedVariants = $variants;
                            usort($sortedVariants, static fn ($a, $b) =>
                                [$colorOrder[(string)($a['color'] ?? '')], $sizeOrder[trim((string)$a['age_label'])] ?? 0]
                                <=> [$colorOrder[(string)($b['color'] ?? '')], $sizeOrder[trim((string)$b['age_label'])] ?? 0]);
                            ?>
                            <?php foreach ($sortedVariants as $v): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($v['color'])): ?>
                                        <span style="display:inline-block;width:12px;height:12px;border-radius:50%;border:1px solid #ccc;vertical-align:middle;background:<?= e(catalog_color_hex((string)$v['color'])) ?>;"></span>
                                    <?php endif; ?>
                                    <?= e($v['color'] ?? '—') ?>
                                </td>
                                <td><strong><?= e($v['age_label']) ?></strong></td>
                                <td><code><?= e($v['sku'] ?? '—') ?></code></td>
                                <td>
                                    <div style="display:flex;gap:0.35rem;align-items:center;">
                                        <input type="number" form="form-stock-<?= (int)$v['id'] ?>" name="stock_qty" min="0"
                                               value="<?= (int)$v['stock_qty'] ?>" class="form-control"
                                               style="width:80px;padding:0.25rem 0.4rem;height:auto;<?= (int)$v['stock_qty'] <= 5 ? 'color:#c0392b;font-weight:700;' : '' ?>"
                                               aria-label="Stock for <?= e(trim(($v['color'] ?? '') . ' ' . $v['age_label'])) ?>">
                                        <button type="submit" form="form-stock-<?= (int)$v['id'] ?>" class="btn btn-outline btn-sm" style="font-size:0.7rem;padding:0.2rem 0.5rem;">Save</button>
                                    </div>
                                </td>
                                <td style="text-align:right;">
                                    <button type="button" class="btn btn-danger btn-sm"
                                            onclick="openConfirmModal({
                                                title: 'Delete Variant?',
                                                message: 'Remove <?= e(trim(($v['color'] ?? '') . ' ' . $v['age_label'])) ?> permanently?',
                                                action: '<?= e(url('/admin/product-form.php?id=' . $productId)) ?>',
                                                confirmText: 'Delete Variant',
                                                btnClass: 'btn-danger',
                                                params: { sub_action: 'delete_variant', variant_id: '<?= (int)$v['id'] ?>' }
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

                <!-- Add Variants Sub-form -->
                <div style="background:#fdf9fa;border:1.5px dashed var(--admin-border);padding:1rem;border-radius:8px;">
                    <h3 style="font-size:0.95rem;margin:0 0 0.25rem;color:var(--admin-maroon);font-family:var(--font-heading);">+ Add Variants</h3>
                    <p style="font-size:0.8rem;color:#777;margin:0 0 0.75rem;">
                        Every ticked size is created in every colour. For 4 sizes and 5 colours that's 20 variants in one click.
                        Pairs that already exist are skipped.
                    </p>

                    <label class="form-label" style="font-size:0.75rem;">Sizes *</label>
                    <div style="display:flex;flex-wrap:wrap;gap:0.4rem;margin-bottom:0.5rem;">
                        <?php foreach ($sizeOptions as $sz): ?>
                            <label style="display:inline-flex;align-items:center;gap:0.3rem;border:1px solid #e0d4dd;border-radius:6px;padding:0.2rem 0.5rem;font-size:0.8rem;background:#fff;cursor:pointer;margin:0;">
                                <input type="checkbox" form="add-variant-form" name="sizes[]" value="<?= e($sz) ?>" style="width:auto;margin:0;"> <?= e($sz) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(160px,100%),1fr));gap:0.75rem;align-items:flex-end;">
                        <div>
                            <label class="form-label" style="font-size:0.75rem;">Other sizes</label>
                            <input type="text" form="add-variant-form" name="custom_sizes" class="form-control" placeholder="e.g. Free Size">
                        </div>
                        <div style="grid-column:span 2;">
                            <label class="form-label" style="font-size:0.75rem;">Colours (separate with commas)</label>
                            <input type="text" form="add-variant-form" name="colors" class="form-control"
                                   placeholder="e.g. Cream, Lavender Grey, Aqua, Oatmeal, Rose Pink"
                                   value="<?= e(implode(', ', $variantColors)) ?>">
                        </div>
                        <div>
                            <label class="form-label" style="font-size:0.75rem;">Stock for each *</label>
                            <input type="number" form="add-variant-form" name="stock_qty" class="form-control" value="5" min="0" required>
                        </div>
                        <div>
                            <label class="form-label" style="font-size:0.75rem;">SKU start (optional)</label>
                            <input type="text" form="add-variant-form" name="sku_prefix" class="form-control" placeholder="e.g. HF-PEP">
                        </div>
                        <div>
                            <button type="submit" form="add-variant-form" class="btn btn-maroon btn-sm" style="height:38px;">
                                Add Variants
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        </div>

        <!-- Right Column: Settings & Visibility -->
        <div>
            <div class="card" style="position:sticky;top:80px;">
                <h2 class="card-title" style="margin-bottom:1rem;">Publishing & Flags</h2>

                <div class="form-group" style="display:flex;align-items:center;gap:0.6rem;">
                    <input type="checkbox" id="is_active" name="is_active" value="1" <?= (!isset($product) || !empty($product['is_active'])) ? 'checked' : '' ?> style="width:auto;">
                    <label for="is_active" style="margin:0;font-weight:600;font-size:0.9rem;">Visible in Store</label>
                </div>

                <div class="form-group" style="display:flex;align-items:center;gap:0.6rem;">
                    <input type="checkbox" id="is_new" name="is_new" value="1" <?= (!isset($product) || !empty($product['is_new'])) ? 'checked' : '' ?> style="width:auto;">
                    <label for="is_new" style="margin:0;font-weight:500;font-size:0.85rem;">Mark as "New Arrival"</label>
                </div>

                <div class="form-group" style="display:flex;align-items:center;gap:0.6rem;">
                    <input type="checkbox" id="is_featured" name="is_featured" value="1" <?= (!empty($product['is_featured'])) ? 'checked' : '' ?> style="width:auto;">
                    <label for="is_featured" style="margin:0;font-weight:500;font-size:0.85rem;">Featured Collection</label>
                </div>

                <div class="form-group">
                    <label class="form-label">Sort Order</label>
                    <input type="number" name="sort_order" class="form-control" value="<?= e($product['sort_order'] ?? '0') ?>">
                </div>

                <hr style="border:none;border-top:1px solid #f0eaee;margin:1.5rem 0;">

                <button type="submit" class="btn btn-maroon" style="width:100%;justify-content:center;padding:0.75rem;">
                    <?= $productId > 0 ? 'Save Product Changes' : 'Create Product' ?>
                </button>
            </div>
        </div>

    </div>
</form>

<!-- Separate forms for primary image toggle & variant additions -->
<?php if (!empty($images)): ?>
    <?php foreach ($images as $img): ?>
    <form id="form-primary-<?= (int)$img['id'] ?>" method="POST" action="<?= e(url('/admin/product-form.php?id=' . $productId)) ?>" style="display:none;">
        <?= csrf_field() ?>
        <input type="hidden" name="sub_action" value="set_primary_image">
        <input type="hidden" name="image_id" value="<?= (int)$img['id'] ?>">
    </form>
    <?php endforeach; ?>
<?php endif; ?>

<?php if ($productId > 0): ?>
<form id="add-variant-form" method="POST" action="<?= e(url('/admin/product-form.php?id=' . $productId)) ?>" style="display:none;">
    <?= csrf_field() ?>
    <input type="hidden" name="sub_action" value="add_variants">
</form>
<?php foreach ($variants as $v): ?>
<form id="form-stock-<?= (int)$v['id'] ?>" method="POST" action="<?= e(url('/admin/product-form.php?id=' . $productId)) ?>" style="display:none;">
    <?= csrf_field() ?>
    <input type="hidden" name="sub_action" value="update_variant_stock">
    <input type="hidden" name="variant_id" value="<?= (int)$v['id'] ?>">
</form>
<?php endforeach; ?>
<?php foreach ($images as $img): ?>
<form id="form-imgcolor-<?= (int)$img['id'] ?>" method="POST" action="<?= e(url('/admin/product-form.php?id=' . $productId)) ?>" style="display:none;">
    <?= csrf_field() ?>
    <input type="hidden" name="sub_action" value="set_image_color">
    <input type="hidden" name="image_id" value="<?= (int)$img['id'] ?>">
</form>
<?php endforeach; ?>
<script>
document.querySelectorAll('.js-autosubmit').forEach(function (el) {
    el.addEventListener('change', function () {
        var f = el.form;
        if (f) { f.requestSubmit ? f.requestSubmit() : f.submit(); }
    });
});
</script>
<?php endif; ?>

<?php require_once APP_ROOT . '/includes/admin-footer.php'; ?>
