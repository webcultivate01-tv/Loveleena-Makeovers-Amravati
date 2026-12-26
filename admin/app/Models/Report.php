<?php
namespace App\Models;

use App\Core\Model;

/**
 * Reporting queries — one filtered read per report offered in the Reports module.
 *
 * Every method here returns plain rows in the order they should print; the
 * headline numbers on each report are worked out in PHP from those same rows
 * (see ReportController::summarise), so a summary can never disagree with the
 * table printed underneath it.
 *
 */
class Report extends Model
{
    /** Flag filters offered on the enquiry report, on top of the status filter. */
    public const ENQUIRY_FLAGS = ['important', 'client', 'unread', 'read'];

    /**
     * Enquiries, newest first.
     *
     * @param array $f  status, flag, subject, q, from, to
     */
    public function enquiries(array $f = []): array
    {
        $where  = [];
        $params = [];

        $status = (string) ($f['status'] ?? '');
        if (in_array($status, Lead::STATUSES, true)) {
            $where[]  = 'status = ?';
            $params[] = $status;
        }

        switch ((string) ($f['flag'] ?? '')) {
            case 'important': $where[] = 'is_important = 1'; break;
            case 'client':    $where[] = 'is_client = 1';    break;
            case 'unread':    $where[] = "is_read = 0 AND status = 'new'"; break;
            case 'read':      $where[] = 'is_read = 1';      break;
        }

        $subject = (string) ($f['subject'] ?? '');
        if (in_array($subject, Lead::SUBJECTS, true)) {
            $where[]  = 'subject = ?';
            $params[] = $subject;
        }

        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(name LIKE ? OR email LIKE ? OR phone LIKE ? OR subject LIKE ? OR message LIKE ?)';
            $like    = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $this->dateRange($where, $params, 'created_at', $f, true);

        return $this->all(
            'SELECT id, name, email, phone, subject, status, is_important, is_client, is_read, created_at
             FROM leads' . $this->whereSql($where) . '
             ORDER BY created_at DESC, id DESC',
            $params
        );
    }

    // ---------------- helpers ----------------

    /**
     * Append a 'YYYY-MM-DD' from/to range on $column to the WHERE parts.
     * $isDateTime widens the bounds to cover the whole day on a TIMESTAMP column.
     */
    private function dateRange(array &$where, array &$params, string $column, array $f, bool $isDateTime): void
    {
        $from = (string) ($f['from'] ?? '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $where[]  = $column . ' >= ?';
            $params[] = $isDateTime ? $from . ' 00:00:00' : $from;
        }

        $to = (string) ($f['to'] ?? '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $where[]  = $column . ' <= ?';
            $params[] = $isDateTime ? $to . ' 23:59:59' : $to;
        }
    }

    /** ' WHERE a AND b' from a list of conditions, or '' when there are none. */
    private function whereSql(array $where): string
    {
        return $where ? ' WHERE ' . implode(' AND ', $where) : '';
    }
}
