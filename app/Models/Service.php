<?php

namespace App\Models;

use App\Enums\Team;
use App\Enums\VatTreatment;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'revenue_category', 'unit_price', 'vat_treatment', 'task_team', 'task_title', 'is_active'])]
class Service extends Model
{
    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'vat_treatment' => VatTreatment::class,
            'task_team' => Team::class,
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function createsTask(): bool
    {
        return $this->task_team !== null && filled($this->task_title);
    }
}
