<?php
/** @var string $csrf @var array $cats @var string $cat @var array $counts @var array $items @var int $maxMb @var string $phpMax @var bool $gd @var int $limitBytes */
$total = array_sum($counts);
?>
<header class="page-head">
  <div>
    <h1 class="page-head__title">Media</h1>
    <p class="page-head__sub">Photos you add here appear on the website Gallery page, under their category.</p>
  </div>
  <a class="btn btn--ghost" href="<?= url('/categories') ?>">Manage categories</a>
</header>

<nav class="set-tabs media-tabs" aria-label="Categories">
  <a class="set-tab<?= $cat === 'all' ? ' is-active' : '' ?>" href="<?= url('/media') ?>">All <span class="media-count"><?= (int) $total ?></span></a>
  <?php foreach ($cats as $key => $label): ?>
    <a class="set-tab<?= $cat === $key ? ' is-active' : '' ?>" href="<?= url('/media?cat=' . rawurlencode($key)) ?>"><?= e($label) ?> <span class="media-count"><?= (int) ($counts[$key] ?? 0) ?></span></a>
  <?php endforeach; ?>
</nav>

<div class="media-top media-top--single">
  <form class="media-box media-upload" id="mediaForm" method="post" action="<?= url('/media/upload') ?>" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <h2 class="panel__title">Upload photos</h2>
    <div class="media-upload__row">
      <div class="field">
        <label class="form__label" for="m-cat">Category</label>
        <select class="form__input" id="m-cat" name="category" required>
          <?php foreach ($cats as $key => $label): ?>
            <option value="<?= e($key) ?>"<?= $cat === $key ? ' selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label class="form__label" for="m-cap">Caption <small>(optional)</small></label>
        <input class="form__input" type="text" id="m-cap" name="caption" maxlength="120" placeholder="e.g. Bridal makeup">
      </div>
    </div>
    <label class="media-drop" id="mediaDrop">
      <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required>
      <span class="media-drop__text"><b>Choose photos</b> or drop them here</span>
      <span class="media-drop__files" id="mediaFiles"></span>
    </label>
    <span class="field__hint">JPG, PNG or WebP, any size .Photos over 2 MB are compressed to WebP automatically.</span>
    <div class="media-upload__foot"><button type="submit" class="btn btn--primary">Upload</button></div>
  </form>

</div>

<?php if (!$items): ?>
  <div class="media-box media-empty">
    <p><b>No photos <?= $cat === 'all' ? 'yet' : 'in ' . e($cats[$cat]) ?>.</b></p>
    <p class="field__hint">Upload photos above. Until you add some, the website keeps showing its sample photos.</p>
  </div>
<?php else: ?>
  <div class="media-grid">
    <?php foreach ($items as $it): ?>
      <figure class="media-card">
        <a class="media-card__img" href="<?= e($it['url']) ?>" target="_blank" rel="noopener">
          <img src="<?= e($it['thumb']) ?>" alt="<?= e($it['caption'] ?: $cats[$it['cat']]) ?>" loading="lazy">
        </a>
        <figcaption>
          <span class="media-card__cat"><?= e($cats[$it['cat']]) ?></span>
          <form class="media-card__cap" method="post" action="<?= url('/media/caption') ?>">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="category" value="<?= e($it['cat']) ?>">
            <input type="hidden" name="file" value="<?= e($it['file']) ?>">
            <input class="form__input" type="text" name="caption" value="<?= e($it['caption']) ?>" maxlength="120" placeholder="Add a caption" aria-label="Caption">
            <button type="submit" class="btn btn--sm">Save</button>
          </form>
          <form method="post" action="<?= url('/media/delete') ?>" onsubmit="return confirm('Delete this photo? It will disappear from the website.');">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="category" value="<?= e($it['cat']) ?>">
            <input type="hidden" name="file" value="<?= e($it['file']) ?>">
            <button type="submit" class="btn btn--sm btn--danger">Delete</button>
          </form>
        </figcaption>
      </figure>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<script>
  (function () {
    var input = document.querySelector('#mediaDrop input'), out = document.getElementById('mediaFiles'),
        drop = document.getElementById('mediaDrop');
    function show() {
      out.textContent = input.files.length ? input.files.length + ' photo' + (input.files.length === 1 ? '' : 's') + ' selected' : '';
    }
    input.addEventListener('change', show);
    ['dragenter', 'dragover'].forEach(function (t) { drop.addEventListener(t, function (e) { e.preventDefault(); drop.classList.add('is-over'); }); });
    ['dragleave', 'drop'].forEach(function (t) { drop.addEventListener(t, function () { drop.classList.remove('is-over'); }); });
  })();
(function () {
  var form = document.getElementById('mediaForm'), input = form.querySelector('input[type=file]');
  var LIMIT = <?= (int) $limitBytes ?>, TARGET = Math.min(2097152, Math.floor(LIMIT * 0.75)), MAXSIDE = 1800;
  var btn = form.querySelector('button[type=submit]'), status = document.getElementById('mediaFiles');
  var csrf = form.querySelector('[name=csrf]').value;

  function toBlob(c, type, q) { return new Promise(function (r) { c.toBlob(r, type, q); }); }

  // Shrink a big photo into a WebP that fits TARGET bytes.
  async function compress(file) {
    var bmp = await createImageBitmap(file, { imageOrientation: 'from-image' });
    var scale = Math.min(1, MAXSIDE / Math.max(bmp.width, bmp.height));
    var w = Math.max(1, Math.round(bmp.width * scale)), h = Math.max(1, Math.round(bmp.height * scale));
    var blob = null;
    for (var round = 0; round < 6; round++) {
      var c = document.createElement('canvas'); c.width = w; c.height = h;
      c.getContext('2d').drawImage(bmp, 0, 0, w, h);
      var qs = round === 0 ? [0.82, 0.72, 0.62, 0.52] : [0.6];
      for (var i = 0; i < qs.length; i++) {
        blob = await toBlob(c, 'image/webp', qs[i]);
        if (!blob) { throw new Error('no webp'); }
        if (blob.size <= TARGET) { return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.webp', { type: blob.type }); }
      }
      w = Math.max(1, Math.round(w * 0.85)); h = Math.max(1, Math.round(h * 0.85));
    }
    return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.webp', { type: blob.type });
  }

  async function post(url, fd) {
    var r = await fetch(url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } });
    return r.json();
  }

  form.addEventListener('submit', async function (e) {
    if (!window.createImageBitmap || !window.fetch || !input.files.length) { return; } // plain upload fallback
    e.preventDefault();
    btn.disabled = true;
    var files = Array.prototype.slice.call(input.files), prepared = [], bad = [], ok = 0;
    for (var i = 0; i < files.length; i++) {
      status.textContent = 'Preparing photo ' + (i + 1) + ' of ' + files.length + '…';
      var f = files[i];
      if (f.size > TARGET) {
        try { f = await compress(f); } catch (err) { bad.push(files[i].name + ' (could not compress)'); continue; }
      }
      prepared.push(f);
    }
    // Group into requests that stay under the server limit.
    var batches = [], cur = [], size = 0;
    prepared.forEach(function (f) {
      if (cur.length && size + f.size > LIMIT * 0.75) { batches.push(cur); cur = []; size = 0; }
      cur.push(f); size += f.size;
    });
    if (cur.length) { batches.push(cur); }
    var done = 0;
    for (var b = 0; b < batches.length; b++) {
      status.textContent = 'Uploading… ' + done + ' of ' + prepared.length;
      var fd = new FormData();
      fd.append('csrf', csrf);
      fd.append('category', form.category.value);
      fd.append('caption', form.caption.value);
      batches[b].forEach(function (f) { fd.append('photos[]', f, f.name); });
      try {
        var res = await post(form.action, fd);
        ok += res.ok || 0; bad = bad.concat(res.bad || []);
      } catch (err) { bad = bad.concat(batches[b].map(function (f) { return f.name + ' (upload failed)'; })); }
      done += batches[b].length;
    }
    var fd2 = new FormData();
    fd2.append('csrf', csrf); fd2.append('category', form.category.value);
    fd2.append('ok', ok); fd2.append('bad', bad.join('|'));
    try { await post(form.action.replace(/upload$/, 'upload-done'), fd2); } catch (err) {}
    window.location = '<?= url('/media') ?>?cat=' + encodeURIComponent(form.category.value);
  });
})();
</script>
