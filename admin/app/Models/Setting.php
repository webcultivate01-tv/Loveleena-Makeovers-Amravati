<?php
namespace App\Models;

use App\Core\Model;

/**
 * Site-wide settings kept as key/value rows in the `settings` table
 * (notification preferences, social links, public contact details).
 * The table is created on first use, so no manual migration is needed.
 */
class Setting extends Model
{
    public const SOCIAL = ['instagram', 'facebook', 'whatsapp', 'linkedin', 'youtube', 'x'];
    public const CONTACT = ['phone', 'email', 'address', 'hours'];

    public const DEFAULTS = [
        'notify_admins'      => '1',
        'notify_extra'       => '',
        'notify_visitor_ack' => '1',
        'social_instagram'   => '',
        'social_facebook'    => '',
        'social_whatsapp'    => '',
        'social_linkedin'    => '',
        'social_youtube'     => '',
        'social_x'           => '',
        'contact_phone'      => '',
        'contact_email'      => '',
        'contact_address'    => '',
        'contact_hours'      => '',
    ];

    private static ?array $cache = null;

    public function __construct()
    {
        parent::__construct();
        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS settings (
                setting_key varchar(60) NOT NULL,
                setting_value text NULL,
                updated_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (setting_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
    }

    /** Every setting, with defaults filled in for anything not saved yet. */
    public function all_(): array
    {
        if (self::$cache === null) {
            $out = self::DEFAULTS;
            foreach ($this->all('SELECT setting_key, setting_value FROM settings') as $row) {
                if (array_key_exists($row['setting_key'], $out)) {
                    $out[$row['setting_key']] = (string) $row['setting_value'];
                }
            }
            self::$cache = $out;
        }
        return self::$cache;
    }

    public function get(string $key): string
    {
        return $this->all_()[$key] ?? '';
    }

    public function flag(string $key): bool
    {
        return $this->get($key) === '1';
    }

    /** Save several settings at once. Unknown keys are ignored. */
    public function saveMany(array $values): void
    {
        foreach ($values as $key => $value) {
            if (!array_key_exists($key, self::DEFAULTS)) {
                continue;
            }
            $this->run(
                'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
                [$key, (string) $value]
            );
        }
        self::$cache = null;
    }

    /** Public, non-secret subset used by the website (footer icons, contact details). */
    public function publicData(): array
    {
        $s = $this->all_();
        $social = [];
        foreach (self::SOCIAL as $k) {
            $social[$k] = $s['social_' . $k];
        }
        $contact = [];
        foreach (self::CONTACT as $k) {
            $contact[$k] = $s['contact_' . $k];
        }
        return ['social' => $social, 'contact' => $contact];
    }

    /** Emails of everyone who should be alerted about a new enquiry (de-duplicated). */
    public function enquiryRecipients(): array
    {
        $emails = [];
        if ($this->flag('notify_admins')) {
            foreach ($this->all("SELECT email FROM users WHERE role = 'admin'") as $r) {
                $emails[] = $r['email'];
            }
        }
        foreach (self::parseEmails($this->get('notify_extra')) as $x) {
            $emails[] = $x;
        }
        $seen = [];
        foreach ($emails as $m) {
            $m = mb_strtolower(trim($m));
            if (filter_var($m, FILTER_VALIDATE_EMAIL)) {
                $seen[$m] = true;
            }
        }
        return array_keys($seen);
    }

    /** Split "a@x.com, b@y.com" into a list of valid addresses. */
    public static function parseEmails(string $raw): array
    {
        $out = [];
        foreach (preg_split('/[\s,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $m) {
            if (filter_var($m, FILTER_VALIDATE_EMAIL)) {
                $out[] = mb_strtolower($m);
            }
        }
        return array_values(array_unique($out));
    }
}
