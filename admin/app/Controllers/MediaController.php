<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Media;

/**
 * Media management: upload, caption and delete gallery photos. (The
 * categories themselves are managed by CategoryController.) Files live in <site root>/uploads/<category>/.
 */
class MediaController extends Controller
{
    public function index(): void
    {
        $this->requireAuth();

        $media = new Media();
        $cats  = Media::categories();
        $cat   = (string) ($_GET['cat'] ?? 'all');
        if ($cat !== 'all' && !isset($cats[$cat])) {
            $cat = 'all';
        }

        $this->view('media/index', [
            'title'  => 'Media',
            'active' => 'media',
            'csrf'   => $this->csrfToken(),
            'cats'   => $cats,
            'cat'    => $cat,
            'counts' => $media->counts(),
            'items'  => $media->all($cat === 'all' ? null : $cat),
            'maxMb'  => (int) (Media::MAX_BYTES / 1048576),
            'limitBytes' => $this->phpLimitBytes(),
            'phpMax' => $this->phpUploadLimit(),
            'gd'     => Media::gdAvailable(),
        ]);
    }

    public function upload(): void
    {
        $this->requireAuth();

        // A file bigger than post_max_size arrives as an empty request.
        if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $this->flash('error', 'Those photos are too big to upload at once (server limit ' . $this->phpUploadLimit() . '). Try fewer photos.');
            $this->redirect('/media');
        }
        $this->verifyCsrf();

        $cat = $this->input('category');
        if (!Media::isCategory($cat)) {
            $this->flash('error', 'Choose a category for the photos.');
            $this->redirect('/media');
        }

        $files = $_FILES['photos'] ?? null;
        $names = is_array($files['name'] ?? null) ? $files['name'] : [];
        $media = new Media();
        $ok    = 0;
        $bad   = [];
        $caption = $this->input('caption');

        foreach ($names as $i => $name) {
            $err = (int) $files['error'][$i];
            if ($err === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $label = mb_substr((string) $name, 0, 40);
            if ($err !== UPLOAD_ERR_OK) {
                $bad[] = $label . ' (' . ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE
                    ? 'larger than the server limit of ' . $this->phpUploadLimit() : 'upload failed') . ')';
                continue;
            }
            try {
                // One caption typed for several photos is applied to all of them.
                $media->store($cat, (string) $files['tmp_name'][$i], $caption);
                $ok++;
            } catch (\RuntimeException $e) {
                $bad[] = $label . ' (' . $e->getMessage() . ')';
            }
        }

        // Batches sent by the browser (after it compressed big photos): report as JSON.
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
            header('Content-Type: application/json');
            echo json_encode(['ok' => $ok, 'bad' => $bad]);
            exit;
        }

        if ($ok > 0) {
            $this->flash('success', $ok . ' photo' . ($ok === 1 ? '' : 's') . ' added to ' . Media::categories()[$cat] . '.');
        }
        if ($bad) {
            $this->flash('error', 'Not uploaded: ' . implode(', ', array_slice($bad, 0, 4)) . (count($bad) > 4 ? ' and ' . (count($bad) - 4) . ' more' : '') . '.');
        }
        if ($ok === 0 && !$bad) {
            $this->flash('error', 'Pick at least one photo.');
        }
        $this->redirect('/media?cat=' . rawurlencode($cat));
    }

    /** Called once by the browser after all compressed batches are uploaded: queue the summary messages. */
    public function uploadDone(): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        $cat = $this->input('category');
        $ok  = max(0, (int) $this->input('ok'));
        $bad = array_filter(array_map('trim', explode('|', mb_substr($this->input('bad'), 0, 400))));
        if ($ok > 0 && Media::isCategory($cat)) {
            $this->flash('success', $ok . ' photo' . ($ok === 1 ? '' : 's') . ' added to ' . Media::categories()[$cat] . '.');
        }
        if ($bad) {
            $this->flash('error', 'Not uploaded: ' . implode(', ', array_slice($bad, 0, 4)) . '.');
        }
        header('Content-Type: application/json');
        echo '{}';
        exit;
    }

    public function caption(): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        $cat  = $this->input('category');
        $file = $this->input('file');
        $media = new Media();
        if ($media->exists($cat, $file)) {
            $media->setCaption($cat, $file, $this->input('caption'));
            $this->flash('success', 'Caption saved.');
        }
        $this->redirectBackOr('/media');
    }

    public function delete(): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        $ok = (new Media())->delete($this->input('category'), $this->input('file'));
        $this->flash($ok ? 'success' : 'error', $ok ? 'Photo deleted.' : 'Could not delete that photo.');
        $this->redirectBackOr('/media');
    }

    /** Smaller of upload_max_filesize and post_max_size, readable ("8 MB"). */
    private function phpUploadLimit(): string
    {
        $limit = $this->phpLimitBytes();
        return $limit >= 1048576 ? round($limit / 1048576, 1) . ' MB' : round($limit / 1024) . ' KB';
    }

    private function phpLimitBytes(): int
    {
        $bytes = static function (string $v): int {
            $n = (int) $v;
            return match (strtolower(substr(trim($v), -1))) {
                'g' => $n * 1073741824,
                'm' => $n * 1048576,
                'k' => $n * 1024,
                default => $n,
            };
        };
        return min($bytes((string) ini_get('upload_max_filesize')), $bytes((string) ini_get('post_max_size')));
    }
}
