<?php
/**
 * @var string $userName @var array $needsAttention
 * @var int $totalLeads @var array $leadStatusCounts @var array $recentLeads
 */
$enqColors = [
    'new' => '#6366f1', 'contacted' => '#d97706', 'quoted' => '#3b82f6',
    'won' => '#059669', 'lost' => '#dc2626', 'spam' => '#64748b',
    'learner' => '#0891b2', 'lead' => '#a855f7',
];
$enqSegments = [];
foreach (['new', 'contacted', 'won', 'lost'] as $status) {
    $count = $leadStatusCounts[$status] ?? 0;
    $enqSegments[] = ['value' => $count, 'color' => $enqColors[$status] ?? '#94a3b8', 'label' => ucfirst($status)];
}


// Media: photos per category (top 4 + Others)
$palette = ['#6366f1', '#d97706', '#059669', '#0891b2', '#94a3b8'];
$totalPhotos = array_sum($photoCounts);
arsort($photoCounts);
$mediaSegments = []; $others = 0; $i = 0;
foreach ($photoCounts as $key => $n) {
    if ($n <= 0) { continue; }
    if ($i < 4) { $mediaSegments[] = ['value' => $n, 'color' => $palette[$i], 'label' => $catLabels[$key] ?? $key]; $i++; }
    else { $others += $n; }
}
if ($others > 0) { $mediaSegments[] = ['value' => $others, 'color' => $palette[4], 'label' => 'Others']; }

// Categories: with photos vs empty
$totalCats = count($catLabels);
$withPhotos = count(array_filter($photoCounts, static fn($n) => $n > 0));
$catSegments = [
    ['value' => $withPhotos, 'color' => '#059669', 'label' => 'With photos'],
    ['value' => $totalCats - $withPhotos, 'color' => '#94a3b8', 'label' => 'Empty'],
];
?>
<header class="page-head">
  <div>
    <h1 class="page-head__title">Dashboard</h1>
    <p class="page-head__sub">Welcome back, <?= e($userName) ?>. Here's how your enquiries look right now.</p>
  </div>
</header>

<?php if (!empty($needsAttention)): ?>
  <div class="alert-strip">
    <?php foreach ($needsAttention as $item): ?>
      <a class="alert-chip alert-chip--<?= e($item['tone']) ?>" href="<?= e($item['url']) ?>"><?= e($item['label']) ?></a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<h2 class="dash-section__title">Overview</h2>
<section class="overview-grid">
  <!-- Enquiries -->
  <div class="ov-card">
    <div class="ov-card__head">
      <h2 class="ov-card__title">Enquiries</h2>
      <a class="ov-card__link" href="<?= url('/enquiries') ?>">View &rarr;</a>
    </div>
    <div class="ov-card__body">
      <?= donut_svg($enqSegments, '<span class="donut__value">' . (int) $totalLeads . '</span><span class="donut__label">Total</span>') ?>
      <ul class="ov-legend">
        <?php foreach ($enqSegments as $seg): ?>
          <li><span class="ov-dot" style="background:<?= e($seg['color']) ?>"></span><?= e($seg['label']) ?><b><?= (int) $seg['value'] ?></b></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>

  <!-- Media -->
  <div class="ov-card">
    <div class="ov-card__head">
      <h2 class="ov-card__title">Media</h2>
      <a class="ov-card__link" href="<?= url('/media') ?>">View &rarr;</a>
    </div>
    <div class="ov-card__body">
      <?= donut_svg($mediaSegments, '<span class="donut__value">' . (int) $totalPhotos . '</span><span class="donut__label">Photos</span>') ?>
      <ul class="ov-legend">
        <?php foreach ($mediaSegments as $seg): ?>
          <li><span class="ov-dot" style="background:<?= e($seg['color']) ?>"></span><?= e($seg['label']) ?><b><?= (int) $seg['value'] ?></b></li>
        <?php endforeach; ?>
        <?php if (!$mediaSegments): ?><li>No photos yet</li><?php endif; ?>
      </ul>
    </div>
  </div>

  <!-- Categories -->
  <div class="ov-card">
    <div class="ov-card__head">
      <h2 class="ov-card__title">Categories</h2>
      <a class="ov-card__link" href="<?= url('/categories') ?>">View &rarr;</a>
    </div>
    <div class="ov-card__body">
      <?= donut_svg($catSegments, '<span class="donut__value">' . (int) $totalCats . '</span><span class="donut__label">Total</span>') ?>
      <ul class="ov-legend">
        <?php foreach ($catSegments as $seg): ?>
          <li><span class="ov-dot" style="background:<?= e($seg['color']) ?>"></span><?= e($seg['label']) ?><b><?= (int) $seg['value'] ?></b></li>
        <?php endforeach; ?>
        <?php if (!$catSegments): ?><li>No photos yet</li><?php endif; ?>
      </ul>
    </div>
  </div>

</section>

<?php
$trendTotals = [
    'week'  => array_sum(array_column($trendWeek, 'value')),
    'month' => array_sum(array_column($trendMonth, 'value')),
    'year'  => array_sum(array_column($trendYear, 'value')),
];
$trendNames = ['week' => 'this week', 'month' => 'this month', 'year' => 'this year'];
?>
<section class="ov-card trend-card" id="trendCard" style="margin-bottom:26px">
  <div class="ov-card__head">
    <h2 class="ov-card__title">Enquiry trend <span class="muted" id="trendSub" style="font-weight:500;font-size:12.5px">· <?= e(date('D j M', strtotime('monday this week'))) ?> – <?= e(date('D j M', strtotime('sunday this week'))) ?></span></h2>
    <div class="trend-right">
      <span class="muted" style="font-size:12.5px"><b id="trendTotal"><?= (int) $trendTotals['week'] ?></b> <span id="trendTotalLbl">this week</span></span>
      <div class="range-toggle" role="tablist" aria-label="Trend range">
        <button type="button" class="is-active" data-range="week" role="tab" aria-selected="true">This week</button>
        <button type="button" data-range="month" role="tab" aria-selected="false">This month</button>
        <button type="button" data-range="year" role="tab" aria-selected="false">This year</button>
      </div>
    </div>
  </div>
  <div class="trend-pane" data-pane="week"><?= bars_svg($trendWeek, '#6366f1', 700, 150) ?></div>
  <div class="trend-pane" data-pane="month" hidden><?= line_svg($trendMonth, '#6366f1') ?></div>
  <div class="trend-pane" data-pane="year" hidden><?= bars_svg($trendYear, '#6366f1', 700, 150) ?></div>
</section>
<script>
(function(){
  var card = document.getElementById('trendCard'); if(!card) return;
  var totals = <?= json_encode($trendTotals) ?>;
  var names  = <?= json_encode($trendNames) ?>;
  var subs   = {week: <?= json_encode('· ' . date('D j M', strtotime('monday this week')) . ' – ' . date('D j M', strtotime('sunday this week'))) ?>,
                month: <?= json_encode('· ' . date('F Y')) ?>, year: <?= json_encode('· ' . date('Y')) ?>};
  var btns = card.querySelectorAll('[data-range]'), panes = card.querySelectorAll('[data-pane]');
  btns.forEach(function(b){
    b.addEventListener('click', function(){
      var r = b.getAttribute('data-range');
      btns.forEach(function(x){ var on = x === b; x.classList.toggle('is-active', on); x.setAttribute('aria-selected', on); });
      panes.forEach(function(p){ p.hidden = p.getAttribute('data-pane') !== r; });
      document.getElementById('trendTotal').textContent = totals[r];
      document.getElementById('trendTotalLbl').textContent = names[r];
      document.getElementById('trendSub').textContent = subs[r];
    });
  });
})();
</script>

<section class="panel">
  <div class="panel__head">
    <h2 class="panel__title">Recent enquiries</h2>
    <a class="panel__count" href="<?= url('/enquiries') ?>">View all &rarr;</a>
  </div>

  <?php if (empty($recentLeads)): ?>
    <p class="empty">
      No enquiries yet. When someone submits the contact form on your website,
      their message will appear here and under <a href="<?= url('/enquiries') ?>">Enquiries</a>.
    </p>
  <?php else: ?>
    <table class="table">
      <thead>
        <tr><th>No</th><th>Name</th><th>Mobile</th><th>Email</th><th>Status</th><th>When</th><th></th></tr>
      </thead>
      <tbody>
        <?php $no = 0; foreach ($recentLeads as $lead): $no++; ?>
          <tr class="<?= (int) $lead['is_client'] === 1 ? 'row--client' : '' ?>" style="cursor:pointer"
              onclick="if(!event.target.closest('a'))window.location='<?= url('/enquiries/view') ?>?id=<?= (int) $lead['id'] ?>'">
            <td class="muted"><?= $no ?></td>
            <td>
              <a class="enq-from__name" href="<?= url('/enquiries/view') ?>?id=<?= (int) $lead['id'] ?>">
                <?php if ((int) $lead['is_read'] === 0): ?><span class="unread-dot" title="New — not yet opened"></span><?php endif; ?>
                <?php if ((int) $lead['is_important'] === 1): ?><span title="Important" style="color:#f59e0b">★</span> <?php endif; ?>
                <?= e($lead['name']) ?>
                <?php if ((int) $lead['is_client'] === 1): ?><span class="client-tag">Client</span><?php endif; ?>
              </a>
            </td>
            <td><?= e($lead['phone'] ?? '') ?: '—' ?></td>
            <td><?= e($lead['email']) ?></td>
            <td><span class="badge badge--<?= e($lead['status']) ?>"><?= e(\App\Models\Lead::label($lead['status'])) ?></span></td>
            <td class="muted" style="white-space:nowrap"><?= e(date('M j, Y, g:i A', strtotime($lead['created_at']))) ?></td>
            <td><a class="btn btn--primary btn--sm" href="<?= url('/enquiries/view') ?>?id=<?= (int) $lead['id'] ?>">View</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</section>
