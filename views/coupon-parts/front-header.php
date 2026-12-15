<?php
// S1 Achref - Top of every customer coupon page: <head>, navigation bar and messages.
// Included at the start of a page with:  require VIEW_PATH . '/coupon-parts/front-header.php';
// Needs: $title (browser tab).
$office = 'front';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require VIEW_PATH . '/partials/head.php'; ?>
</head>

<body class="office-front">
    <?php require VIEW_PATH . '/partials/spinner.php'; ?>
    <?php require VIEW_PATH . '/partials/front-navbar.php'; ?>

    <?php $message = flash('error'); ?>
    <?php if ($message) { ?>
        <div class="container pt-3"><div class="alert alert-danger ds-message mb-0" role="alert"><span><?= e($message) ?></span></div></div>
    <?php } ?>
    <?php $message = flash('success'); ?>
    <?php if ($message) { ?>
        <div class="container pt-3"><div class="alert alert-success ds-message mb-0" role="status"><span><?= e($message) ?></span></div></div>
    <?php } ?>

    <main id="main">
