<?php

namespace Tests\Feature\Pharma;

use App\Models\GoodsReceivedNote;
use App\Models\GoodsReceivedNoteItem;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierStatementReportTest extends TestCase
{
    use RefreshDatabase;

    protected function actingAsAdmin(): User
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'is_active' => true,
            'role' => User::ROLE_ADMIN,
        ]);
        $this->actingAs($user);

        return $user;
    }

    protected function makeGrn(Supplier $supplier, string $grnNumber, string $date, int $qty, float $unitCost): GoodsReceivedNote
    {
        $grn = GoodsReceivedNote::create([
            'grn_number' => $grnNumber,
            'supplier_id' => $supplier->id,
            'received_date' => $date,
            'status' => 'received',
        ]);

        GoodsReceivedNoteItem::create([
            'goods_received_note_id' => $grn->id,
            'product_code' => 'SUP-STMT-1',
            'product_description' => 'Supplier Statement Test Product',
            'qty_received' => $qty,
            'unit_cost' => $unitCost,
            'status' => 'accepted',
        ]);

        return $grn;
    }

    public function test_supplier_statement_requires_picking_a_supplier(): void
    {
        $this->actingAsAdmin();

        $response = $this->get('/reports/supplier-statement');

        $response->assertOk();
        $response->assertSeeText('Select a supplier');
    }

    public function test_supplier_statement_shows_grns_and_running_total_for_the_chosen_supplier(): void
    {
        $this->actingAsAdmin();

        $supplier = Supplier::factory()->create(['name' => 'Statement Test Supplier', 'status' => 'active']);
        $otherSupplier = Supplier::factory()->create(['name' => 'Other Supplier', 'status' => 'active']);

        $this->makeGrn($supplier, 'GRN-STMT-1', now()->subDays(5)->toDateString(), 10, 2.00);
        $this->makeGrn($supplier, 'GRN-STMT-2', now()->toDateString(), 5, 3.00);
        $this->makeGrn($otherSupplier, 'GRN-OTHER-1', now()->toDateString(), 100, 50.00);

        $response = $this->get("/reports/supplier-statement?supplier_id={$supplier->id}");

        $response->assertOk();
        $response->assertSeeText('GRN-STMT-1');
        $response->assertSeeText('GRN-STMT-2');
        $response->assertDontSeeText('GRN-OTHER-1');

        // 10 @ 2.00 = 20.00, then +5 @ 3.00 = 15.00 -> running total 35.00.
        $response->assertSeeText('20.00');
        $response->assertSeeText('35.00');
    }
}
