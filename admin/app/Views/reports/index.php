<?php
/**
 * Reports — pick a report on the left, set its filters, then generate.
 * The form is a plain GET to /reports/generate opened in a new tab, so a
 * generated report has a shareable URL and the back button never re-runs it.
 *
 * @var string $type @var array $reports @var array $filters
 * @var string $base @var array $statuses @var array $subjects @var array $flags
 */
$f = $filters;

/** Value of a filter, '' when it isn't set for this report. */
$val = static fn(string $key): string => (string) ($f[$key] ?? '');

/** 'selected' when $key currently holds $value. */
$sel = static fn(string $key, string $value): string => $val($key) === $value ? ' selected' : '';

/** 'in_progress' -> 'In Progress' */
$label = static fn(string $v): string => ucwords(str_replace('_', ' ', $v));

/** The date range label changes per report — that is what the range filters. */
$dateLabels = [
    'enquiries' => 'Received between',
];
$searchPlaceholders = [
    'enquiries' => 'Search name, email, phone, subject or message…',
];
?>
<header class="page-head">
  <div>
    <h1 class="page-head__title">Reports</h1>
    <p class="page-head__sub">Pick a report, narrow it down with the filters, and download it as a PDF. Every report opens in a new tab, print-ready.</p>
  </div>
</header>

<section class="report-cards">
  <?php foreach ($reports as $key => $r): ?>
    <a class="report-card<?= $type === $key ? ' is-active' : '' ?>" href="<?= $base ?>?type=<?= e($key) ?>">
      <span class="report-card__title"><?= e($r['label']) ?></span>
      <span class="report-card__blurb"><?= e($r['blurb']) ?></span>
    </a>
  <?php endforeach; ?>
</section>

<section class="panel panel--pad">
  <div class="panel__head panel__head--plain">
    <h2 class="panel__title"><?= e($reports[$type]['label']) ?> — filters</h2>
    <span class="panel__count">All filters optional</span>
  </div>

  <form class="form-grid" method="get" action="<?= $base . '/generate' ?>" target="_blank" rel="noopener">
    <input type="hidden" name="type" value="<?= e($type) ?>">

    <?php if ($type === 'enquiries'): ?>
      <div class="field">
        <label class="form__label" for="status">Status</label>
        <select class="form__input" id="status" name="status">
          <option value="">Any status</option>
          <?php foreach ($statuses as $s): ?>
            <option value="<?= e($s) ?>"<?= $sel('status', $s) ?>><?= e($label($s)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label class="form__label" for="flag">Flag</label>
        <select class="form__input" id="flag" name="flag">
          <option value="">Any</option>
          <?php foreach ($flags as $fl): ?>
            <option value="<?= e($fl) ?>"<?= $sel('flag', $fl) ?>><?= e($label($fl)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label class="form__label" for="subject">Subject</label>
        <select class="form__input" id="subject" name="subject">
          <option value="">Any subject</option>
          <?php foreach ($subjects as $s): ?>
            <option value="<?= e($s) ?>"<?= $sel('subject', $s) ?>><?= e($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

    <?php endif; ?>

    <div class="field">
      <label class="form__label" for="from"><?= e($dateLabels[$type]) ?></label>
      <input class="form__input" type="date" id="from" name="from" value="<?= e($val('from')) ?>">
    </div>
    <div class="field">
      <label class="form__label" for="to">and</label>
      <input class="form__input" type="date" id="to" name="to" value="<?= e($val('to')) ?>">
    </div>

    <div class="field field--wide">
      <label class="form__label" for="q">Search</label>
      <input class="form__input" type="search" id="q" name="q" value="<?= e($val('q')) ?>"
             placeholder="<?= e($searchPlaceholders[$type]) ?>">
    </div>

    <div class="field field--action">
      <button type="submit" class="btn btn--primary" name="print" value="1">⬇ Generate &amp; download PDF</button>
      <button type="submit" class="btn btn--ghost">Preview in new tab</button>
      <button type="submit" class="btn btn--ghost" formaction="<?= $base . '/export' ?>" formtarget="_self">⬇ Download Excel (.xlsx)</button>
      <a class="btn btn--ghost" href="<?= $base ?>?type=<?= e($type) ?>">Reset filters</a>
    </div>
  </form>

  <p class="form-intro">
    “Download PDF” opens the report and goes straight to your browser’s print dialog — choose
    <strong>Save as PDF</strong> as the destination to keep the file. “Download Excel” saves the same
    filtered rows as an .xlsx file that opens directly in Excel or Google Sheets.
  </p>
</section>
