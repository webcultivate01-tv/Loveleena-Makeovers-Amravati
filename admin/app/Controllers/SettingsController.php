<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Setting;

/**
 * Settings: new-enquiry email alerts, the website's social
 * links and its public contact details.
 */
class SettingsController extends Controller
{
    public function index(): void
    {
        $this->requireAuth();

        $settings = new Setting();
        $this->view('settings/index', [
            'title'  => 'Settings',
            'active' => 'settings',
            'csrf'   => $this->csrfToken(),
            's'      => $settings->all_(),
            'count'  => count($settings->enquiryRecipients()),
        ]);
    }

    public function save(): void
    {
        $this->requireAuth();
        $this->verifyCsrf();

        $section = $this->input('section');
        $values  = [];

        $done = 'Settings saved.';
        if ($section === 'notifications') {
            $raw   = $this->input('notify_add'); // new address(es) to add
            $valid = Setting::parseEmails($raw);
            $bad   = array_filter(preg_split('/[\s,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [],
                static fn($m) => !filter_var($m, FILTER_VALIDATE_EMAIL));
            if ($bad) {
                $this->flash('error', 'Not a valid email address: ' . implode(', ', array_slice($bad, 0, 3)));
                $this->redirect('/settings');
            }
            // Saved list + newly typed ones - the one whose Remove button was pressed.
            $remove = mb_strtolower($this->input('remove'));
            $saved  = Setting::parseEmails((new Setting())->get('notify_extra'));
            $list   = array_values(array_diff(array_unique(array_merge($saved, $valid)), [$remove]));
            if ($remove !== '') {
                $done = 'Removed ' . $remove . '.';
            } elseif (array_diff($valid, $saved)) {
                $done = 'Added ' . implode(', ', array_diff($valid, $saved)) . '.';
            }
            $values = [
                'notify_admins'      => isset($_POST['notify_admins']) ? '1' : '0',
                'notify_visitor_ack' => isset($_POST['notify_visitor_ack']) ? '1' : '0',
                'notify_extra'       => implode(', ', $list),
            ];
        } elseif ($section === 'social') {
            foreach (Setting::SOCIAL as $k) {
                $v = $this->input('social_' . $k);
                if ($k === 'whatsapp') {
                    $v = preg_replace('/\D+/', '', $v); // number only, the site builds wa.me/<number>
                } elseif ($v !== '' && !preg_match('#^https?://#i', $v)) {
                    $v = 'https://' . $v;
                }
                if ($k !== 'whatsapp' && $v !== '' && !filter_var($v, FILTER_VALIDATE_URL)) {
                    $this->flash('error', ucfirst($k) . ' link is not a valid URL.');
                    $this->redirect('/settings');
                }
                $values['social_' . $k] = mb_substr($v, 0, 250);
            }
        } elseif ($section === 'contact') {
            $email = mb_strtolower($this->input('contact_email'));
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->flash('error', 'Contact email is not valid.');
                $this->redirect('/settings');
            }
            $values = [
                'contact_phone'   => mb_substr($this->input('contact_phone'), 0, 30),
                'contact_email'   => $email,
                'contact_address' => mb_substr($this->input('contact_address'), 0, 300),
                'contact_hours'   => mb_substr($this->input('contact_hours'), 0, 100),
            ];
        } else {
            $this->redirect('/settings');
        }

        (new Setting())->saveMany($values);
        $this->flash('success', $done);
        $this->redirect('/settings#' . $section);
    }
}
