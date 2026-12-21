<?php
/**
 * Admin Categories — Heramba Fashion
 * ====================================
 *   - See every main section (Girls Wear, Boys Wear, ...) with its subcategories
 *   - Add a subcategory (e.g. Girls Wear › Co-ord Sets); it appears in the menu
 *     and the collection page tiles automatically
 *   - Rename, reorder, or hide categories, then save them all with one button
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/config/bootstrap.php';

Session::requireAdmin();

$pageTitle   = 'Categories';
$topbarTitle = 'Product Categories';

$productModel = new ProductModel();
$adminId      = (int) Session::userId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = trim($_POST['action'] ?? '');
    $name   = trim(preg_replace('/\s+/', ' ', (string) ($_POST['name'] ?? '')) ?? '');
    $name   = mb_substr($name, 0, 100);
    $sort   = (int) ($_POST['sort_order'] ?? 0);

    if ($action === 'create_category') {
        $parentId = (int) ($_POST['parent_id'] ?? 0);
        if ($name === '' || $parentId <= 0) {
            Session::flash('error', 'Choose a main section and type a name for the new category.');
        } else {
            try {
                $productModel->adminCreateCategory($name, $parentId, $sort, $adminId);
                Session::flash('success', "Category \"{$name}\" added. You can now pick it in the product form.");
            } catch (Throwable $e) {
                Session::flash('error', 'Could not add the category. Please try again.');
            }
        }
    } elseif ($action === 'save_all_categories') {
        // One Save button for every subcategory on the page.
        // Unticked "Show" boxes are not sent, so the list of ids on the page comes separately.
        $rows    = is_array($_POST['cats'] ?? null) ? $_POST['cats'] : [];
        $ids     = array_map('intval', (array) ($_POST['category_ids'] ?? []));
        $current = [];
        foreach ($productModel->getCategoryTree(true) as $top) {
            foreach ($top['children'] ?? [] as $sub) {
                $current[(int) $sub['id']] = $sub;
            }
        }

        $changed = 0;
        $blank   = 0;
        foreach ($ids as $id) {
            if ($id <= 0 || !isset($current[$id])) {
                continue;
            }
            $row      = is_array($rows[$id] ?? null) ? $rows[$id] : [];
            $rowName  = mb_substr(trim(preg_replace('/\s+/', ' ', (string) ($row['name'] ?? '')) ?? ''), 0, 100);
            $rowSort  = (int) ($row['sort_order'] ?? 0);
            $rowShow  = !empty($row['is_active']);
            if ($rowName === '') {
                $blank++;
                continue;
            }
            $old = $current[$id];
            if ($rowName === (string) $old['name']
                && $rowSort === (int) $old['sort_order']
                && $rowShow === ((int) $old['is_active'] === 1)) {
                continue; // nothing changed on this row
            }
            $productModel->adminUpdateCategory($id, $rowName, $rowSort, $rowShow, $adminId);
            $changed++;
        }

        if ($blank > 0) {
            Session::flash('error', $blank === 1
                ? 'One category had an empty name, so it was left as it was.'
                : "{$blank} categories had an empty name, so they were left as they were.");
        }
        Session::flash('success', $changed === 0
            ? 'No changes to save.'
            : ($changed === 1 ? '1 category saved.' : "{$changed} categories saved."));
    }
    header('Location: ' . url('/admin/categories.php'));
    exit;
}

$tree = $productModel->getCategoryTree(true);

require_once APP_ROOT . '/includes/admin-header.php';
?>

<div class="card">
    <h2 class="card-title" style="margin-bottom:0.5rem;">+ Add a Category</h2>
    <p style="font-size:0.85rem;color:#777;margin:0 0 1rem;">
        Add a type of garment under a main section, for example <strong>Girls Wear › Co-ord Sets</strong>.
        It appears on that section's collection page straight away, and in the top menu for Girls Wear and Boys Wear.
    </p>
    <form method="POST" action="<?= e(url('/admin/categories.php')) ?>"
          style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(180px,100%),1fr));gap:0.75rem;align-items:flex-end;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create_category">
        <div>
            <label class="form-label" for="new_parent">Main section *</label>
            <select id="new_parent" name="parent_id" class="form-control" required>
                <?php foreach ($tree as $top): ?>
                    <option value="<?= (int) $top['id'] ?>"><?= e($top['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label" for="new_name">Category name *</label>
            <input type="text" id="new_name" name="name" class="form-control" maxlength="100" required placeholder="e.g. Co-ord Sets">
        </div>
        <div>
            <label class="form-label" for="new_sort">Position in menu</label>
            <input type="number" id="new_sort" name="sort_order" class="form-control" value="10">
        </div>
        <div>
            <button type="submit" class="btn btn-maroon" style="height:40px;">Add Category</button>
        </div>
    </form>
</div>

<form method="POST" action="<?= e(url('/admin/categories.php')) ?>" id="categories-form">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_all_categories">

<?php foreach ($tree as $top): ?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title"><?= e($top['name']) ?></h2>
        <span style="font-size:0.8rem;color:#888;"><?= (int) $top['product_count'] ?> products directly in this section</span>
    </div>

    <?php if (empty($top['children'])): ?>
        <p style="color:#888;font-size:0.9rem;margin:0;">No subcategories yet.</p>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:0.5rem;">
            <div style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:0.75rem;font-size:0.75rem;font-weight:700;color:#888;text-transform:uppercase;">
                <span>Name</span><span>Position</span><span>Products</span><span>Visible</span>
            </div>
            <?php foreach ($top['children'] as $sub): ?>
                <?php $cid = (int) $sub['id']; ?>
                <div style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:0.75rem;align-items:center;border-top:1px solid #f0eaee;padding-top:0.5rem;">
                    <input type="hidden" name="category_ids[]" value="<?= $cid ?>">
                    <input type="text" name="cats[<?= $cid ?>][name]" class="form-control" maxlength="100" required value="<?= e($sub['name']) ?>" aria-label="Category name">
                    <input type="number" name="cats[<?= $cid ?>][sort_order]" class="form-control" value="<?= (int) $sub['sort_order'] ?>" aria-label="Position in menu">
                    <span style="font-size:0.9rem;"><?= (int) $sub['product_count'] ?></span>
                    <label style="display:flex;align-items:center;gap:0.4rem;font-size:0.85rem;margin:0;">
                        <input type="checkbox" name="cats[<?= $cid ?>][is_active]" value="1" style="width:auto;" <?= (int) $sub['is_active'] === 1 ? 'checked' : '' ?>> Show
                    </label>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php endforeach; ?>

    <div style="position:sticky;bottom:0;z-index:5;background:#fff;border-top:1px solid #f0eaee;padding:0.75rem 0;display:flex;justify-content:flex-end;gap:0.75rem;align-items:center;">
        <span style="font-size:0.8rem;color:#888;">Saves every name, position and "Show" box above.</span>
        <button type="submit" class="btn btn-maroon">Save All Changes</button>
    </div>
</form>

<?php require_once APP_ROOT . '/includes/admin-footer.php'; ?>
