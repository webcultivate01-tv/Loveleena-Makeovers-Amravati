<?php /** @var string $csrf @var array $cats @var array $counts */ ?>
<header class="page-head">
  <div>
    <h1 class="page-head__title">Categories</h1>
    <p class="page-head__sub">The groups your Gallery photos are sorted into. Each category becomes a filter on the website.</p>
  </div>
  <a class="btn btn--ghost" href="<?= url('/media') ?>">Go to Media</a>
</header>

<div class="media-top">
  <div class="media-box media-cats">
    <h2 class="panel__title">All categories</h2>
    <ul class="media-cats__list">
      <?php foreach ($cats as $key => $label): $n = (int) ($counts[$key] ?? 0); ?>
        <li>
          <form method="post" action="<?= url('/categories/rename') ?>">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="category" value="<?= e($key) ?>">
            <input class="form__input" type="text" name="name" value="<?= e($label) ?>" maxlength="40" aria-label="Category name">
            <button type="submit" class="btn btn--sm">Rename</button>
          </form>
          <a class="media-cats__n" href="<?= url('/media?cat=' . rawurlencode($key)) ?>" title="View photos"><?= $n ?> photo<?= $n === 1 ? '' : 's' ?></a>
          <?php if ($key !== \App\Models\Media::AWARDS): ?>
            <form method="post" action="<?= url('/categories/delete') ?>" onsubmit="return confirm('Remove the category &quot;<?= e($label) ?>&quot;?');">
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
              <input type="hidden" name="category" value="<?= e($key) ?>">
              <button type="submit" class="btn btn--sm btn--danger"<?= $n > 0 ? ' disabled title="Delete its photos first"' : '' ?>>Remove</button>
            </form>
          <?php else: ?>
            <span class="media-cats__lock" title="Feeds the Awards &amp; Recognition slider">Awards slider</span>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>

  <form class="media-box media-cats" method="post" action="<?= url('/categories/add') ?>">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <h2 class="panel__title">Add a category</h2>
    <div class="media-cats__add">
      <input class="form__input" type="text" name="name" maxlength="40" placeholder="e.g. Party Looks" required aria-label="New category name">
      <button type="submit" class="btn btn--primary btn--sm">Add</button>
    </div>
    <span class="field__hint">A category can only be removed once it has no photos. &ldquo;Awards &amp; Recognition&rdquo; feeds the awards slider and stays.</span>
  </form>
</div>
