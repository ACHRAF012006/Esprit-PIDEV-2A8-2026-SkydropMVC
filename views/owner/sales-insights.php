<?php // S2 Mili · Sales report. $report is scoped to the signed-in shop owner. ?>
<section class="shop-insights" aria-label="Sales analytics">
  <form class="insight-filters" id="salesFilters" method="get" action="<?= e(route('owner-sales')) ?>" novalidate>
    <input type="hidden" name="page" value="owner-sales">
    <input type="hidden" name="period" value="<?= e($report['period']) ?>">
    <?php foreach (['from' => 'From', 'to' => 'Through'] as $key => $label) : ?>
      <label><?= e($label) ?><input type="date" name="<?= e($key) ?>" max="<?= e($report['end']) ?>" value="<?= e($report[$key]) ?>" required></label>
    <?php endforeach; ?>
    <label>Product
      <select name="product">
        <option value="">All products</option>
        <?php foreach ($products as $product) : ?>
          <option value="<?= e((string) $product['id']) ?>" <?= (string) $product['id'] === $report['product'] ? 'selected' : '' ?>><?= e($product['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Min. order (TND)
      <input name="minimum" inputmode="decimal" size="12" placeholder="0.000" value="<?= e($report['minimum']) ?>" data-amount-error="<?= e($report['minimumMessage']) ?>">
    </label>
    <button class="<?= e($ui['primary']) ?>" type="submit">Apply filters</button>
    <div class="insight-shortcuts">
      <button type="button" data-period="week" data-start="<?= e($report['weekStart']) ?>">This week</button>
      <button type="button" data-period="month" data-start="<?= e($report['monthStart']) ?>">This month</button>
      <?php foreach ([7, 30, 90] as $days) : ?>
        <button type="button" data-days="<?= e((string) $days) ?>">Last <?= e((string) $days) ?> days</button>
      <?php endforeach; ?>
      <a href="<?= e(route('owner-sales')) ?>">Reset</a>
    </div>
    <span role="alert" data-range-error="<?= e($report['rangeMessage']) ?>"><?= e($report['error']) ?></span>
  </form>
  <div class="insight-cards">
    <div>
      <span>Revenue · <?= e((string) $report['orders']) ?> order<?= $report['orders'] === 1 ? '' : 's' ?></span>
      <strong><?= e(money($report['revenue'])) ?></strong>
      <small><b><?= e($report['change']) ?></b> vs <?= e(money($report['prior'])) ?> from <?= e($report['previous']) ?> to <?= e($report['previousEnd']) ?></small>
    </div>
    <div>
      <span>Forecast · <?= e($report['month']) ?></span>
      <strong><?= e($report['forecast'] === null ? 'No sales history' : money($report['forecast'])) ?></strong>
      <small><?= $report['sample'] < 10 ? 'Limited data. ' : '' ?>Based on <?= e((string) $report['sample']) ?> order<?= $report['sample'] === 1 ? '' : 's' ?> over the last <?= e((string) $report['historyDays']) ?> complete days, scaled to next month.</small>
    </div>
    <div>
      <span>Busiest weekdays and hours</span>
      <strong><?= e($report['peak']) ?></strong>
      <small>Counted separately by order time. Ties are shown together.</small>
    </div>
  </div>
  <div class="insight-plots" data-sales="<?= e(json_encode($report['chart'], JSON_THROW_ON_ERROR)) ?>">
    <section>
      <header><h3>Sales trend</h3>
        <select id="salesMetric" aria-label="Sales measure">
          <option value="revenue">Revenue (TND)</option><option value="orders">Orders</option><option value="units">Units sold</option>
        </select>
      </header>
      <div class="sales-plot"><canvas id="salesTrend" role="img" aria-label="Daily sales for the selected period"></canvas></div>
    </section>
    <section>
      <header><h3>Order activity</h3>
        <select id="salesInterval" aria-label="Group orders by"><option value="hours">Hour of day</option><option value="weekdays">Weekday</option></select>
      </header>
      <div class="sales-plot"><canvas id="salesPeak" role="img" aria-label="Order counts by hour or weekday"></canvas></div>
    </section>
  </div>
  <p><?= !$report['orders'] ? 'No orders match these filters. ' : '' ?>Cancelled orders are excluded. <?= $report['product'] !== '' ? 'Product revenue includes its share of each discount. ' : '' ?>The forecast uses recent history with the same product and minimum order filters.</p>
</section>
