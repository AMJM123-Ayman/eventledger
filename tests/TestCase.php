<?php

namespace Tests;

use App\Actions\IssueInvoice;
use App\Actions\SaveDraftInvoice;
use App\Enums\Role;
use App\Enums\Team;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function owner(): User
    {
        return User::factory()->create(['role' => Role::Owner]);
    }

    protected function coordinator(): User
    {
        return User::factory()->create(['role' => Role::Coordinator]);
    }

    protected function staff(Team $team): User
    {
        return User::factory()->create(['role' => Role::Staff, 'team' => $team]);
    }

    /** @param array<int, array<string, mixed>> $lines */
    protected function draftInvoice(User $user, array $lines, array $header = []): Invoice
    {
        return app(SaveDraftInvoice::class)->handle($user, [
            'customer_name' => 'Test Customer',
            'issue_date' => '2026-11-01',
            'due_date' => '2026-11-15',
            ...$header,
            'lines' => $lines,
        ]);
    }

    protected function issuedInvoice(User $user, string $unitPrice = '1000.00', array $header = []): Invoice
    {
        $draft = $this->draftInvoice($user, [
            ['description' => 'Setup', 'quantity' => '1', 'unit_price' => $unitPrice, 'vat_treatment' => 'standard'],
        ], $header);

        return app(IssueInvoice::class)->handle($user, $draft);
    }
}
