<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Models\Lead;
use App\Models\Media;

/**
 * Admin dashboard — enquiries at a glance.
 */
class DashboardController extends Controller
{
    public function index(): void
    {
        $this->requireAuth();

        $leads = new Lead();

        $needsAttention = [];
        $unread = $leads->countUnread();
        if ($unread > 0) {
            $needsAttention[] = [
                'label' => $unread . ' unread enquir' . ($unread === 1 ? 'y' : 'ies'),
                'url'   => url('/enquiries'),
                'tone'  => 'brand',
            ];
        }

        // Photos per gallery category (for the Media / Categories cards)
        $cats = Media::categories();
        $photoCounts = array_fill_keys(array_keys($cats), 0);
        foreach ((new Media())->all() as $m) {
            $photoCounts[$m['cat']] = ($photoCounts[$m['cat']] ?? 0) + 1;
        }

        $this->view('dashboard/index', [
            'catLabels'        => $cats,
            'photoCounts'      => $photoCounts,
            'title'            => 'Dashboard',
            'active'           => 'dashboard',
            'userName'         => Auth::name(),
            'csrf'             => $this->csrfToken(),
            'needsAttention'   => $needsAttention,
            'totalLeads'       => $leads->totalCount(),
            'leadStatusCounts' => $leads->countsByStatus(),
            'recentLeads'      => $leads->recent(5),
            'trendWeek'        => $leads->currentWeekCounts(),
            'trendMonth'       => $leads->currentMonthCounts(),
            'trendYear'        => $leads->currentYearCounts(),
        ]);
    }
}
