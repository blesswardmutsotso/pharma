<?php

namespace Tests\Feature\Pharma;

use App\Models\Client;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotationPdfTest extends TestCase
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

    public function test_quotation_notes_are_printed_on_the_pdf(): void
    {
        $this->actingAsAdmin();
        $client = Client::create(['name' => 'PDF Notes Client']);

        $quotation = Quotation::create([
            'quote_number' => Quotation::generateQuoteNumber(),
            'client_id' => $client->id,
            'currency' => 'USD',
            'quote_date' => now()->toDateString(),
            'status' => Quotation::STATUS_DRAFT,
            'notes' => 'Delivery within 48 hours of order confirmation.',
            'created_by' => auth()->id(),
        ]);

        QuotationItem::create([
            'quotation_id' => $quotation->id,
            'product_code' => 'PDF-1',
            'product_description' => 'PDF Test Item',
            'qty' => 1,
            'unit_price' => 10,
            'discount' => 0,
            'line_total' => 10,
        ]);

        $response = $this->get(route('quotations.pdf', $quotation));
        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');

        // The route only proves DomPDF didn't error — render the underlying
        // Blade view directly to confirm the notes text actually appears in
        // the HTML DomPDF converts to PDF.
        $quotation->load('items');
        $html = view('pdf.quotation', ['quotation' => $quotation, 'isDuplicate' => false])->render();
        $this->assertStringContainsString('Delivery within 48 hours of order confirmation.', $html);
    }
}
