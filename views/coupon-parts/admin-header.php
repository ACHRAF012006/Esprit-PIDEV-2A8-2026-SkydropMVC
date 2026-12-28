<?php
// S1 Achref - Top of every admin coupon page: <head>, sidebar, top bar, messages and the page title.
// Included at the start of a page with:  require VIEW_PATH . '/coupon-parts/admin-header.php';
// Needs: $title (browser tab) and $pageTitle (big title of the page).
$office = 'admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require VIEW_PATH . '/partials/head.php'; ?>
</head>

<body
    class="office-back"
    x-data="{ page: '', 'loaded': true, 'darkMode': false, 'stickyMenu': false, 'sidebarToggle': false, 'scrollTop': false }"
    x-init="
        darkMode = JSON.parse(localStorage.getItem('darkMode')) ?? false;
        $watch('darkMode', value => localStorage.setItem('darkMode', JSON.stringify(value)))"
    :class="{'dark bg-gray-900': darkMode === true}"
>
    <?php require VIEW_PATH . '/partials/spinner.php'; ?>

    <div class="flex h-screen overflow-hidden">
        <?php require VIEW_PATH . '/partials/sidebar.php'; ?>

        <div class="relative flex flex-1 flex-col overflow-x-hidden overflow-y-auto">
            <?php require VIEW_PATH . '/partials/header.php'; ?>

            <main id="main-content">
                <div class="mx-auto max-w-(--breakpoint-2xl) p-4 pb-20 md:p-6 md:pb-6">

                    <?php $message = flash('error'); ?>
                    <?php if ($message) { ?>
                        <div class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-600"><?= e($message) ?></div>
                    <?php } ?>
                    <?php $message = flash('success'); ?>
                    <?php if ($message) { ?>
                        <div class="mb-4 rounded-lg bg-green-50 p-3 text-sm text-green-600"><?= e($message) ?></div>
                    <?php } ?>

                    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90"><?= e($pageTitle) ?></h2>
                        <a class="text-sm text-gray-500 dark:text-gray-400" href="<?= e(route('admin-dashboard')) ?>">Home / <?= e($pageTitle) ?></a>
                    </div>
