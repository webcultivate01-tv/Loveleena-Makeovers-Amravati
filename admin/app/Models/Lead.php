<?php
namespace App\Models;

use App\Core\Model;

/**
 * Enquiries from the public contact form (stored in the `leads` table).
 *
 * Beyond the dashboard summary counts, this model backs the Enquiry
 * Management module: listing, filtering, and the Important / Client flags
 * that admins toggle.
 */
class Lead extends Model
{
    /** Statuses an enquiry can move through. */
    public const STATUSES = ['new', 'contacted', 'quoted', 'won', 'lost', 'spam', 'learner', 'lead', 'not_interested'];

    /** The customer asked not to be called. */
    public const NOT_INTERESTED = 'not_interested';

    /** 'not_interested' -> 'Not interested', for screens. */
    public static function label(string $status): string
    {
        return ucfirst(str_replace('_', ' ', $status));
    }

    /** Subject options = the "Solution Required" choices on the website contact form. */
    public const SUBJECTS = ['General Inquiry', 'Service Information', 'Appointment Request', 'Feedback', 'Other'];

    // ---------- Dashboard summaries ----------

    public function totalCount(): int
    {
        $row = $this->one('SELECT COUNT(*) AS c FROM leads');
        return (int) ($row['c'] ?? 0);
    }

    public function countByStatus(string $status): int
    {
        $row = $this->one('SELECT COUNT(*) AS c FROM leads WHERE status = ?', [$status]);
        return (int) ($row['c'] ?? 0);
    }

    /** Every status count in one query, always keyed by all STATUSES (0 when empty). */
    public function countsByStatus(): array
    {
        $out = array_fill_keys(self::STATUSES, 0);
        foreach ($this->all('SELECT status, COUNT(*) AS c FROM leads GROUP BY status') as $row) {
            if (isset($out[$row['status']])) {
                $out[$row['status']] = (int) $row['c'];
            }
        }
        return $out;
    }

    /** How many enquiries are flagged important / from clients. */
    public function countFlag(string $flag): int
    {
        $flag = $flag === 'is_client' ? 'is_client' : 'is_important';
        $row  = $this->one("SELECT COUNT(*) AS c FROM leads WHERE $flag = 1");
        return (int) ($row['c'] ?? 0);
    }

    public function recent(int $limit = 5): array
    {
        // LIMIT can't be a bound param in MySQL prepared statements, so cast to int.
        $limit = max(1, min(50, $limit));
        return $this->all(
            "SELECT id, name, email, phone, subject, status, is_important, is_client, is_read, created_at
             FROM leads ORDER BY created_at DESC, id DESC LIMIT $limit"
        );
    }

    /** Enquiries per day for the current calendar month (1st to last day), zero-filled. */
    public function currentMonthCounts(): array
    {
        $first = date('Y-m-01');
        $days  = (int) date('t');
        $map   = [];
        foreach ($this->all('SELECT DATE(created_at) AS d, COUNT(*) AS c FROM leads WHERE created_at >= ? GROUP BY DATE(created_at)', [$first . ' 00:00:00']) as $r) {
            $map[$r['d']] = (int) $r['c'];
        }
        $out = [];
        for ($i = 1; $i <= $days; $i++) {
            $d     = date('Y-m-', strtotime($first)) . sprintf('%02d', $i);
            $v     = $map[$d] ?? 0;
            $out[] = ['label' => (string) $i, 'value' => $v,
                      'tip' => date('l, j M', strtotime($d)) . ': ' . $v . ' enquir' . ($v === 1 ? 'y' : 'ies')];
        }
        return $out;
    }

    /** Enquiries per month for the current calendar year (Jan to Dec), zero-filled. */
    public function currentYearCounts(): array
    {
        $year = date('Y');
        $map  = [];
        foreach ($this->all('SELECT MONTH(created_at) AS m, COUNT(*) AS c FROM leads WHERE created_at >= ? AND created_at < ? GROUP BY MONTH(created_at)', [$year . '-01-01 00:00:00', ($year + 1) . '-01-01 00:00:00']) as $r) {
            $map[(int) $r['m']] = (int) $r['c'];
        }
        $out = [];
        for ($m = 1; $m <= 12; $m++) {
            $v     = $map[$m] ?? 0;
            $name  = date('M', mktime(0, 0, 0, $m, 1));
            $out[] = ['label' => $name, 'value' => $v,
                      'tip' => date('F', mktime(0, 0, 0, $m, 1)) . " $year: " . $v . ' enquir' . ($v === 1 ? 'y' : 'ies')];
        }
        return $out;
    }

    /** Enquiries received per day for the current week, Monday to Sunday, zero-filled. */
    public function currentWeekCounts(): array
    {
        $monday = strtotime('monday this week');
        $from   = date('Y-m-d', $monday);
        $map    = [];
        foreach ($this->all('SELECT DATE(created_at) AS d, COUNT(*) AS c FROM leads WHERE created_at >= ? GROUP BY DATE(created_at)', [$from . ' 00:00:00']) as $r) {
            $map[$r['d']] = (int) $r['c'];
        }
        $out = [];
        for ($i = 0; $i < 7; $i++) {
            $d     = date('Y-m-d', strtotime("+$i days", $monday));
            $out[] = ['label' => date('D', strtotime($d)), 'value' => $map[$d] ?? 0,
                      'tip' => date('l, j M', strtotime($d)) . ': ' . ($map[$d] ?? 0) . ' enquir' . (($map[$d] ?? 0) === 1 ? 'y' : 'ies')];
        }
        return $out;
    }

    /** How many enquiries have never been opened yet (the red-dot count). */
    public function countUnread(): int
    {
        $row = $this->one('SELECT COUNT(*) AS c FROM leads WHERE is_read = 0 AND status = \'new\'');
        return (int) ($row['c'] ?? 0);
    }

    // ---------- Enquiry management ----------

    /**
     * List enquiries, newest first, with an optional filter, subject and date range.
     * $filter: 'all' | 'important' | 'client' | one of STATUSES.
     * $subject: one of SUBJECTS, or null/'' to leave unfiltered.
     * $dateFrom / $dateTo: 'YYYY-MM-DD' strings, or null to leave that bound open.
     */
    public function list(string $filter = 'all', ?string $dateFrom = null, ?string $dateTo = null, ?string $subject = null): array
    {
        $conditions = [];
        $params     = [];

        if ($filter === 'important') {
            $conditions[] = 'is_important = 1';
        } elseif ($filter === 'client') {
            $conditions[] = 'is_client = 1';
        } elseif ($filter === 'unread') {
            // Unread = brand-new enquiries nobody has triaged yet.
            $conditions[] = "is_read = 0 AND status = 'new'";
        } elseif (in_array($filter, self::STATUSES, true)) {
            $conditions[] = 'status = ?';
            $params[]     = $filter;
        }

        if ($subject !== null && $subject !== '') {
            $conditions[] = 'subject = ?';
            $params[]     = $subject;
        }

        if ($dateFrom !== null && $dateFrom !== '') {
            $conditions[] = 'created_at >= ?';
            $params[]     = $dateFrom . ' 00:00:00';
        }
        if ($dateTo !== null && $dateTo !== '') {
            $conditions[] = 'created_at <= ?';
            $params[]     = $dateTo . ' 23:59:59';
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        return $this->all(
            "SELECT id, name, email, phone, subject, message, status, is_important, is_client, client_requested_at, is_read, notes, created_at
             FROM leads $where
             ORDER BY id ASC",
            $params
        );
    }

    /** A single enquiry (or null). */
    public function find(int $id): ?array
    {
        return $this->one(
            'SELECT id, name, email, phone, subject, message, status, is_important, is_client, client_requested_at, client_requested_by, is_read, notes, created_at
             FROM leads WHERE id = ? LIMIT 1',
            [$id]
        );
    }

    /** Mark an enquiry as opened — clears its red "new" dot. */
    public function markRead(int $id): void
    {
        $this->run('UPDATE leads SET is_read = 1 WHERE id = ? AND is_read = 0', [$id]);
    }

    /** Flip the Important star on/off and return the new state. */
    public function toggleImportant(int $id): void
    {
        $this->run('UPDATE leads SET is_important = 1 - is_important WHERE id = ?', [$id]);
    }

    /** Flip the "this is a client" flag (green) on/off. */
    public function toggleClient(int $id): void
    {
        $this->run('UPDATE leads SET is_client = 1 - is_client WHERE id = ?', [$id]);
    }

    /**
     * Move an enquiry to a new status. Triaging it counts as handling it, so it
     * also leaves the Unread list (is_read = 1) and shows up under its category.
     * Used when an admin changes the status.
     *
     */
    public function updateStatus(int $id, string $status, string $by = 'System'): void
    {
        $status = in_array($status, self::STATUSES, true) ? $status : 'new';
        $this->run('UPDATE leads SET status = ?, is_read = 1 WHERE id = ?', [$status, $id]);
    }

    /** Permanently remove an enquiry. */
    public function delete(int $id): void
    {
        $this->run('DELETE FROM leads WHERE id = ?', [$id]);
    }

    // ---------- Public capture ----------

    /** Save a new enquiry coming from the public contact form. */
    public function create(string $name, string $email, string $phone, string $subject, string $message): int
    {
        $this->run(
            'INSERT INTO leads (name, email, phone, subject, message, status, is_read) VALUES (?, ?, ?, ?, ?, ?, 0)',
            [$name, $email, $phone, $subject, $message, 'new']
        );
        $id = (int) $this->db->lastInsertId();

        return $id;
    }
}
