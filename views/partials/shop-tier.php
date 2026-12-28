<?php // $tierName comes from shop_plans, including custom plans created by administrators. ?>
<span class="shop-tier" data-tier="<?= e($tierName) ?>">
    <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="currentColor">
        <path d="M2 6.5 7.5 11 12 3l4.5 8L22 6.5 19.8 17H4.2L2 6.5ZM5 19h14v2H5z"/>
    </svg><span><?= e($tierName) ?></span>
</span>
