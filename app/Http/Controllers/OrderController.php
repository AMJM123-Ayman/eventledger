<?php

namespace App\Http\Controllers;

use App\Actions\CreateOrder;
use App\Enums\HotelApproval;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Models\Service;
use App\Reports\EventProfitability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q'));
        $when = $request->query('when', 'upcoming');

        $orders = Order::query()
            ->when(! $user->plansEvents(), fn ($q) => $q->whereHas('tasks', fn ($t) => $t->where('team', $user->team?->value)))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('reference', 'like', "%{$search}%")
                ->orWhere('customer_name', 'like', "%{$search}%")
                ->orWhere('venue', 'like', "%{$search}%")))
            ->when($when === 'upcoming', fn ($q) => $q->whereDate('event_date', '>=', today())->orderBy('event_date'))
            ->when($when === 'past', fn ($q) => $q->whereDate('event_date', '<', today())->orderByDesc('event_date'))
            ->withCount(['tasks', 'tasks as finished_tasks_count' => fn ($q) => $q->whereIn('status', Order::finishedTaskStatuses())])
            ->paginate(15)
            ->withQueryString();

        return view('orders.index', compact('orders', 'search', 'when'));
    }

    public function create(): View
    {
        Gate::authorize('create', Order::class);

        return view('orders.create', [
            'services' => Service::query()->active()->orderBy('name')->get(),
            'emirates' => StoreOrderRequest::EMIRATES,
            'eventTypes' => StoreOrderRequest::EVENT_TYPES,
            'approvals' => HotelApproval::cases(),
        ]);
    }

    public function store(StoreOrderRequest $request, CreateOrder $createOrder): RedirectResponse
    {
        $order = $createOrder->handle($request->user(), $request->validated());

        return redirect()->route('orders.show', $order)
            ->with('status', "{$order->reference} created with {$order->tasks->count()} tasks.");
    }

    public function show(Request $request, Order $order): View
    {
        Gate::authorize('view', $order);

        $user = $request->user();
        $order->load(['items', 'creator', 'tasks' => fn ($q) => $q->orderBy('id')]);

        $tasks = $user->plansEvents()
            ? $order->tasks
            : $order->tasks->where('team', $user->team);

        return view('orders.show', [
            'order' => $order,
            'tasks' => $tasks,
            'canSeeMoney' => $user->can('manage-finance'),
            'invoices' => $user->can('manage-finance') ? $order->invoices()->latest('id')->get() : collect(),
        ]);
    }

    public function profit(Order $order): View
    {
        return view('orders.profit', [
            'order' => $order,
            'p' => (new EventProfitability($order))->build(),
        ]);
    }
}
