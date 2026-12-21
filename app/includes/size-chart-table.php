<?php
/**
 * Size chart table (shared).
 * Optional before include:
 *   $sizeChartGroup  'baby' (0-24 months), 'kids' (1-10 years) or null for all rows
 */
declare(strict_types=1);

$sizeChartOnly = $sizeChartGroup ?? null;
$sizeChartRows = array_filter(catalog_size_chart(), static function (array $row) use ($sizeChartOnly): bool {
    $isBaby = str_ends_with($row['size'], 'M');
    return match ($sizeChartOnly) {
        'baby'  => $isBaby,
        'kids'  => !$isBaby,
        default => true,
    };
});
$sizeChartGroup = null;
?>
<div class="size-table-wrap">
    <table class="size-table">
        <thead>
            <tr>
                <th>Size</th>
                <th>Age</th>
                <th>Chest (in)</th>
                <th>Waist (in)</th>
                <th>Length (in)</th>
                <th>Height (cm)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($sizeChartRows as $row): ?>
                <tr>
                    <td><strong><?= e($row['size']) ?></strong></td>
                    <td><?= e($row['age']) ?></td>
                    <td><?= e($row['chest']) ?></td>
                    <td><?= e($row['waist']) ?></td>
                    <td><?= e($row['length']) ?></td>
                    <td><?= e($row['height']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
