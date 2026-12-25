<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Expense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesSupplyChainData;
use Tests\TestCase;

class F19ExpensesTest extends TestCase
{
    use CreatesSupplyChainData;
    use RefreshDatabase;

    // ---------- F19 ----------
    public function test_expense_report_totals_filters_and_export(): void
    {
        $admin = $this->user(UserRole::Administrator);
        $wh = $this->warehouse();

        $this->actingAs($admin)->post(route('admin.expenses.store'), ['category' => 'transport', 'amount' => '250.50', 'incurred_on' => now()->toDateString(), 'warehouse_id' => $wh->id, 'description' => 'Fuel'])
            ->assertRedirect(route('admin.expenses'));
        $this->actingAs($admin)->post(route('admin.expenses.store'), ['category' => 'utilities', 'amount' => '100', 'incurred_on' => now()->toDateString()]);
        $this->actingAs($admin)->post(route('admin.expenses.store'), ['category' => 'bogus', 'amount' => '1', 'incurred_on' => now()->toDateString()])->assertSessionHasErrors('category');

        $this->assertSame(2, Expense::query()->count());
        $this->actingAs($admin)->get(route('admin.expenses'))->assertOk()->assertSee('350.50');
        $this->actingAs($admin)->get(route('admin.expenses', ['category' => 'transport']))->assertSee('250.50')->assertDontSee('350.50');

        $csv = $this->actingAs($admin)->get(route('admin.expenses.export'));
        $csv->assertOk()->assertDownload();
        $this->assertStringContainsString('Fuel', $csv->streamedContent());
    }
}
