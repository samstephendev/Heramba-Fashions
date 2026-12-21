<?php
/**
 * Heramba Fashion — Size Guide
 * ===============================
 * Age-to-size charts for kids (1-10 years) and babies (0-24 months).
 */
declare(strict_types=1);

require_once __DIR__ . '/../app/config/bootstrap.php';

$pageTitle = 'Kidswear Size Guide — Heramba Fashion';
$pageDesc  = 'Find the perfect fit for your child. Comprehensive size charts for kids and babies aged 0-10 years.';
$bodyClass = 'page-static page-sizeguide';

require_once APP_ROOT . '/includes/header.php';
?>

<div class="collection-hero">
    <div class="container">
        <h1 class="collection-hero__title">Kidswear Size Guide</h1>
        <p class="collection-hero__tagline">Find the Perfect, Comfortable Fit for Your Little One</p>
    </div>
</div>

<div class="container" style="max-width:920px; padding-bottom: 4rem;">
    <div style="background:#FFFFFF; border-radius:18px; padding: clamp(1.75rem, 5vw, 3rem); border:1px solid var(--color-border); box-shadow:var(--shadow-sm); line-height:1.7;">
        
        <p style="font-size:0.95rem; color:var(--color-dark-muted); margin-bottom:2rem; text-align:center;">
            If your child falls between two sizes, we recommend sizing up for comfortable movement and room to grow. Need help choosing? Contact us on WhatsApp!
        </p>

        <!-- Kids Size Chart (1-10 years) -->
        <h2 style="font-family:var(--font-serif); color:var(--color-maroon); font-size:1.4rem; margin-bottom:0.25rem;">Kids (1 - 10 Years)</h2>
        <p style="font-size:0.88rem; color:var(--color-dark-muted); margin-bottom:0.75rem;">Frocks, co-ord sets, lehengas, shirts, kurta sets and more, for girls and boys. Length is the garment length from shoulder to hem.</p>
        <div style="margin-bottom:2.5rem;">
            <?php $sizeChartGroup = 'kids'; require APP_ROOT . '/includes/size-chart-table.php'; ?>
        </div>

        <!-- Baby Size Chart (0-24 months) -->
        <h2 style="font-family:var(--font-serif); color:var(--color-maroon); font-size:1.4rem; margin-bottom:0.25rem;">Babies (0 - 24 Months)</h2>
        <p style="font-size:0.88rem; color:var(--color-dark-muted); margin-bottom:0.75rem;">Rompers, onesies, jhablas and baby sets.</p>
        <div style="margin-bottom:2rem;">
            <?php $sizeChartGroup = 'baby'; require APP_ROOT . '/includes/size-chart-table.php'; ?>
        </div>

        <!-- How to Measure Tips -->
        <div style="background:var(--color-blush-card); border-radius:14px; padding:1.5rem; border:1px solid var(--color-border-subtle);">
            <h3 style="font-family:var(--font-serif); color:var(--color-maroon); font-size:1.2rem; margin-bottom:0.5rem;">How to Measure Your Child</h3>
            <ul style="list-style:disc; padding-left:1.5rem; font-size:0.9rem; color:var(--color-dark-muted); line-height:1.7;">
                <li><strong>Chest:</strong> Measure around the fullest part of your child’s chest, keeping the tape comfortably relaxed under the armpits.</li>
                <li><strong>Waist:</strong> Measure around the natural waistline, just above the belly button.</li>
                <li><strong>Length:</strong> Measure from the top of the shoulder down to where you desire the frock or kurta hem to fall.</li>
            </ul>
        </div>
    </div>
</div>

<?php require_once APP_ROOT . '/includes/footer.php'; ?>
