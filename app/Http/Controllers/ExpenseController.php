<?php

namespace App\Http\Controllers;

use App\Actions\RecordExpense;
use App\Enums\PaymentMethod;
use App\Http\Requests\StoreExpenseRequest;
use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $category = $request->integer('category') ?: null;

        return view('expenses.index', [
            'expenses' => Expense::query()
                ->with(['category', 'order:id,reference'])
                ->when($category, fn ($q) => $q->where('expense_category_id', $category))
                ->orderByDesc('spent_on')->orderByDesc('id')
                ->paginate(20)
                ->withQueryString(),
            'categories' => ExpenseCategory::query()->orderBy('name')->get(),
            'orders' => Order::query()->orderByDesc('event_date')->limit(100)->get(['id', 'reference', 'customer_name']),
            'methods' => PaymentMethod::cases(),
            'category' => $category,
            'prefillOrder' => $request->integer('order') ?: null,
        ]);
    }

    public function store(StoreExpenseRequest $request, RecordExpense $record): RedirectResponse
    {
        $record->handle($request->user(), $request->validated());

        return redirect()->route('expenses.index')->with('status', 'Expense recorded.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:60', 'unique:expense_categories,name']]);

        $category = ExpenseCategory::create($data);
        ActivityLog::record('expense_category.created', $category, "Added expense category {$category->name}");

        return redirect()->route('expenses.index')->with('status', "Category \"{$category->name}\" added.");
    }
}
