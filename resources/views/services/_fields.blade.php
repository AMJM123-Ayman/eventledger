<div class="field">
    <label for="name">Name</label>
    <input id="name" name="name" value="{{ old('name', $service->name) }}" required>
    @error('name')<span class="error">{{ $message }}</span>@enderror
</div>
<div class="form-grid">
    <div class="field">
        <label for="unit_price">Price excl. VAT</label>
        <input id="unit_price" class="num" name="unit_price" inputmode="decimal" value="{{ old('unit_price', $service->unit_price) }}" required>
        @error('unit_price')<span class="error">{{ $message }}</span>@enderror
    </div>
    <div class="field">
        <label for="vat_treatment">VAT</label>
        <select id="vat_treatment" name="vat_treatment">
            @foreach ($treatments as $t)
                <option value="{{ $t->value }}" @selected(old('vat_treatment', $service->vat_treatment?->value) === $t->value)>{{ $t->label() }}</option>
            @endforeach
        </select>
    </div>
</div>
<div class="field">
    <label for="revenue_category">Revenue category</label>
    <input id="revenue_category" name="revenue_category" value="{{ old('revenue_category', $service->revenue_category) }}" list="revenue-categories" required>
    <datalist id="revenue-categories">
        @foreach (['Event bookings', 'Room decorations', 'Wedding packages', 'Corporate events', 'Add-on services', 'Other income'] as $c)
            <option value="{{ $c }}">
        @endforeach
    </datalist>
    <span class="hint">Used to group revenue on the dashboard.</span>
</div>
<div class="form-grid">
    <div class="field">
        <label for="task_team">Creates a task for</label>
        <select id="task_team" name="task_team">
            <option value="">No task</option>
            @foreach ($teams as $team)
                <option value="{{ $team->value }}" @selected(old('task_team', $service->task_team?->value) === $team->value)>{{ $team->label() }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="task_title">Task</label>
        <input id="task_title" name="task_title" value="{{ old('task_title', $service->task_title) }}" placeholder="e.g. Prepare flowers">
        @error('task_title')<span class="error">{{ $message }}</span>@enderror
    </div>
</div>
