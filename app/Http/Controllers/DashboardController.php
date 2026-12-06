<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Task;
use App\Reports\FinanceReport;
use App\Reports\Period;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->can('manage-finance')) {
            return redirect()->route($user->plansEvents() ? 'orders.index' : 'tasks.index');
        }

        $period = $this->period($request);
        $report = new FinanceReport($period);
        $today = CarbonImmutable::today();

        return view('dashboard', [
            'period' => $period,
            'summary' => $report->summary(),
            'trend' => $report->trend(),
            'revenueByCategory' => $report->revenueByCategory(),
            'expensesByCategory' => $report->expensesByCategory(),
            'topEvents' => $report->mostProfitableEvents(),
            'upcoming' => Order::query()
                ->whereBetween('event_date', [$today->toDateString(), $today->addDays(14)->toDateString()])
                ->where('status', '!=', OrderStatus::Cancelled->value)
                ->withCount(['tasks', 'tasks as finished_tasks_count' => fn ($q) => $q->whereIn('status', Order::finishedTaskStatuses())])
                ->orderBy('event_date')->orderBy('setup_time')
                ->limit(6)->get(),
            'openTasks' => Task::query()->whereNotIn('status', Order::finishedTaskStatuses())->count(),
            'lateTasks' => Task::query()
                ->whereNotIn('status', Order::finishedTaskStatuses())
                ->whereHas('order', fn ($q) => $q->where('event_date', '<', $today->toDateString()))
                ->count(),
            'overdueInvoices' => Invoice::query()->withBalance()
                ->where('due_date', '<', $today->toDateString())
                ->orderBy('due_date')->limit(5)->get(),
            'recentPayments' => Payment::query()->with('invoice')->latest('id')->limit(5)->get(),
            'activity' => ActivityLog::query()->with('user')->latest('id')->limit(7)->get(),
        ]);
    }

    private function period(Request $request): Period
    {
        $validated = $request->validate([
            'range' => ['nullable', 'in:month,quarter,year,12m,custom'],
            'from' => ['nullable', 'required_if:range,custom', 'date'],
            'to' => ['nullable', 'required_if:range,custom', 'date', 'after_or_equal:from'],
        ]);

        if (($validated['range'] ?? null) === 'custom') {
            return new Period(CarbonImmutable::parse($validated['from']), CarbonImmutable::parse($validated['to']));
        }

        return Period::fromPreset($validated['range'] ?? '12m');
    }
}
