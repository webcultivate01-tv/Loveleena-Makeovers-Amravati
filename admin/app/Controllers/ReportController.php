<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\XlsxWriter;
use App\Models\Report;
use App\Models\Lead;

/**
 * Reports — pick a report, narrow it with filters, print or save it as a PDF.
 *
 * Nothing here writes, so every action is a plain GET.
 *
 * Generating produces a clean, print-ready page (no panel chrome) that opens in
 * a new tab and goes straight to the browser's print dialog — "Save as PDF"
 * there gives the downloadable file, so no PDF library is needed.
 */
class ReportController extends Controller
{
    /** Every report on offer. */
    private const REPORTS = [
        'enquiries' => [
            'label' => 'Enquiries Report',
            'blurb' => 'Every enquiry from the website contact form, by status, subject, flag or date.',
        ],
    ];

    /** The picker page: choose a report, set its filters, generate. */
    public function index(): void
    {
        $this->requireAuth();

        $type = (string) ($_GET['type'] ?? 'enquiries');
        if (!isset(self::REPORTS[$type])) {
            $type = 'enquiries';
        }

        $this->view('reports/index', [
            'title'       => 'Reports',
            'active'      => 'reports',
            'csrf'        => $this->csrfToken(),
            'base'        => url('/reports'),
            'reports'     => self::REPORTS,
            'type'        => $type,
            'filters'     => $this->readFilters($type),
            'statuses'    => Lead::STATUSES,
            'subjects'    => Lead::SUBJECTS,
            'flags'       => Report::ENQUIRY_FLAGS,
        ]);
    }

    /** Build one report and render it print-ready (no layout). */
    public function generate(): void
    {
        $this->requireAuth();

        $type = (string) ($_GET['type'] ?? '');
        if (!isset(self::REPORTS[$type])) {
            $this->flash('error', 'Unknown report.');
            $this->redirect('/reports');
        }
        $filters = $this->readFilters($type);
        $spec    = $this->buildReport($type, $filters);

        $this->view('reports/pdf', [
            'title'          => self::REPORTS[$type]['label'],
            'reportLabel'    => self::REPORTS[$type]['label'],
            'columns'        => $spec['columns'],
            'rows'           => $spec['rows'],
            'summary'        => $spec['summary'],
            'appliedFilters' => $spec['applied'],
            'generatedAt'    => date('M j, Y \a\t g:ia'),
            'generatedBy'    => Auth::name(),
            'base'           => url('/reports'),
            // ?print=1 (what the Generate button sends) opens the print dialog
            // on load; opening the same URL by hand just shows the report.
            'autoPrint'      => isset($_GET['print']),
            // Same type + filters, so the Excel link on this page re-runs
            // exactly what is on screen.
            'excelUrl'       => url('/reports') . '/export?' . http_build_query(['type' => $type] + $filters),
        ], null);
    }

    /** Same report, same filters, as a CSV that Excel opens directly. */
    public function exportExcel(): void
    {
        $this->requireAuth();

        $type = (string) ($_GET['type'] ?? '');
        if (!isset(self::REPORTS[$type])) {
            http_response_code(403);
            $this->flash('error', 'You do not have permission to run that report.');
            $this->redirect('/reports');
        }

        $filters = $this->readFilters($type);
        $spec    = $this->buildReport($type, $filters);

        $headers = array_map(static fn(array $c): string => $c['label'], $spec['columns']);
        $data    = [];
        foreach ($spec['rows'] as $row) {
            $data[] = array_map(fn(array $c) => $this->plainCell($c, $row), $spec['columns']);
        }
        $file = $type . '-report-' . date('Y-m-d');

        if (($_GET['format'] ?? 'xlsx') === 'csv') {
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $file . '.csv"');
            $out = fopen('php://output', 'w');
            // BOM so Excel detects UTF-8 instead of guessing the system codepage.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, ',', '"', '\\');
            foreach ($data as $r) {
                // Spreadsheets run cells starting with these as formulas.
                $r = array_map(static fn(string $v): string => preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, $r);
                fputcsv($out, $r, ',', '"', '\\');
            }
            fclose($out);
            exit;
        }

        $bytes = XlsxWriter::build(self::REPORTS[$type]['label'], $headers, $data);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $file . '.xlsx"');
        header('Content-Length: ' . strlen($bytes));
        echo $bytes;
        exit;
    }

    /** A column's value as plain text, for the CSV export. */
    private function plainCell(array $col, array $row): string
    {
        $key   = $col['key'];
        $value = $row[$key] ?? '';

        switch ($col['format'] ?? 'text') {
            case 'date':
                return ($value === null || $value === '' || $value === '0000-00-00')
                    ? ''
                    : date('Y-m-d', strtotime((string) $value));

            case 'money':
                return ($value === null || $value === '') ? '' : number_format((float) $value, 2);

            case 'status':
                $text = (string) ($row[$col['text_key'] ?? $key] ?? $value);
                return ucwords(str_replace('_', ' ', $text));

            case 'label':
                return ucwords(str_replace('_', ' ', (string) $value));

            default:
                return (string) ($value ?? '');
        }
    }

    // ---------------- report definitions ----------------

    private function buildReport(string $type, array $f): array
    {
        $report = new Report();

        switch ($type) {
            default:          return $this->enquiriesReport($report, $f);
        }
    }

    private function enquiriesReport(Report $report, array $f): array
    {
        $rows = $report->enquiries($f);

        foreach ($rows as $i => $row) {
            $flags = [];
            if ((int) $row['is_important'] === 1) { $flags[] = 'Important'; }
            if ((int) $row['is_client'] === 1)    { $flags[] = 'Client'; }
            if ((int) $row['is_read'] === 0)      { $flags[] = 'Unread'; }
            $rows[$i]['flags_label'] = $flags ? implode(' · ', $flags) : '—';
            $rows[$i]['subject']     = ($row['subject'] ?? '') !== '' ? $row['subject'] : '(no subject)';
        }

        $byStatus = [];
        foreach ($rows as $row) {
            $byStatus[$row['status']] = ($byStatus[$row['status']] ?? 0) + 1;
        }

        return [
            'columns' => [
                ['label' => 'Received', 'key' => 'created_at', 'format' => 'date'],
                ['label' => 'From',     'key' => 'name',       'sub' => 'email'],
                ['label' => 'Phone',    'key' => 'phone',      'format' => 'text'],
                ['label' => 'Subject',  'key' => 'subject'],
                ['label' => 'Status',   'key' => 'status',     'format' => 'status'],
                ['label' => 'Flags',    'key' => 'flags_label'],
            ],
            'rows'    => $rows,
            'summary' => [
                'Enquiries' => (string) count($rows),
                'Won'       => (string) ($byStatus['won'] ?? 0),
                'Lost'      => (string) ($byStatus['lost'] ?? 0),
                'New'       => (string) ($byStatus['new'] ?? 0),
            ],
            'applied' => array_filter([
                'Status'      => $this->labelFor($f['status'] ?? ''),
                'Flag'        => $this->labelFor($f['flag'] ?? ''),
                'Subject'     => $f['subject'] ?? '',
                'Search'      => $f['q'] ?? '',
                'Date range'  => $this->rangeLabel($f),
            ]),
        ];
    }

    // ---------------- input + formatting helpers ----------------

    /**
     * Read this report's filters off the query string. Values are only
     * whitelisted/validated inside the model, so an unknown value simply
     * drops out and the report comes back unfiltered rather than erroring.
     */
    private function readFilters(string $type): array
    {
        $get = static fn(string $key): string => trim((string) ($_GET[$key] ?? ''));

        $common = [
            'q'    => $get('q'),
            'from' => $this->validDate($get('from')),
            'to'   => $this->validDate($get('to')),
        ];

        return $common + [
            'status'  => $get('status'),
            'flag'    => $get('flag'),
            'subject' => $get('subject'),
        ];
    }

    /** '' unless the value is a real 'YYYY-MM-DD' date. */
    private function validDate(string $value): string
    {
        if ($value === '') {
            return '';
        }
        $d = \DateTime::createFromFormat('Y-m-d', $value);
        return ($d !== false && $d->format('Y-m-d') === $value) ? $value : '';
    }

    /** 'in_progress' -> 'In Progress', for the "filters applied" line. */
    private function labelFor(string $value): string
    {
        return $value === '' ? '' : ucwords(str_replace('_', ' ', $value));
    }

    /** A human date range for the "filters applied" line, or '' when unbounded. */
    private function rangeLabel(array $f): string
    {
        $from = (string) ($f['from'] ?? '');
        $to   = (string) ($f['to'] ?? '');

        if ($from !== '' && $to !== '') {
            return date('M j, Y', strtotime($from)) . ' – ' . date('M j, Y', strtotime($to));
        }
        if ($from !== '') {
            return 'From ' . date('M j, Y', strtotime($from));
        }
        if ($to !== '') {
            return 'Up to ' . date('M j, Y', strtotime($to));
        }
        return '';
    }

}
