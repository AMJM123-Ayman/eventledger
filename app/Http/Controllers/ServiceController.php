<?php

namespace App\Http\Controllers;

use App\Enums\Team;
use App\Enums\VatTreatment;
use App\Http\Requests\SaveServiceRequest;
use App\Models\ActivityLog;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(): View
    {
        return view('services.index', [
            'services' => Service::query()->orderByDesc('is_active')->orderBy('name')->get(),
            'service' => new Service(['vat_treatment' => VatTreatment::Standard, 'is_active' => true]),
            'teams' => Team::cases(),
            'treatments' => VatTreatment::cases(),
        ]);
    }

    public function store(SaveServiceRequest $request): RedirectResponse
    {
        $service = Service::create($request->validated() + ['is_active' => true]);
        ActivityLog::record('service.created', $service, "Added {$service->name} to the catalog");

        return redirect()->route('services.index')->with('status', "{$service->name} added. It is available on new orders and invoices now.");
    }

    public function edit(Service $service): View
    {
        return view('services.edit', [
            'service' => $service,
            'teams' => Team::cases(),
            'treatments' => VatTreatment::cases(),
        ]);
    }

    public function update(SaveServiceRequest $request, Service $service): RedirectResponse
    {
        $service->update($request->validated() + ['is_active' => $request->boolean('is_active')]);
        ActivityLog::record('service.updated', $service, "Updated {$service->name}");

        return redirect()->route('services.index')->with('status', "{$service->name} saved. Orders already placed keep their old price.");
    }
}
