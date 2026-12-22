<?php

namespace Tests\Feature\Dashboard;

use App\Models\Admin;
use App\Models\FeeInvoice;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFinanceControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $admin = Admin::where('email', 'admin@noon.test')->firstOrFail();
        $admin->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->actingAs($admin);
    }

    public function test_admin_can_record_payment_and_set_invoice_as_paid(): void
    {
        $invoice = FeeInvoice::where('invoice_number', 'INV-2026-001')->firstOrFail();

        $response = $this->post(route('dashboard.admin.finance.payments.store', $invoice), [
            'amount_paid' => '3000.00',
            'payment_date' => today()->toDateString(),
            'payment_method' => 'cash',
            'reference_number' => 'PAY-TEST-001',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('fee_invoices', [
            'id' => $invoice->id,
            'paid_amount' => '6000.00',
            'status' => 'paid',
        ]);
        $this->assertDatabaseHas('fee_payments', [
            'fee_invoice_id' => $invoice->id,
            'amount_paid' => '3000.00',
            'reference_number' => 'PAY-TEST-001',
            'received_by' => auth()->id(),
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'fee_payment_received',
            'model_id' => $invoice->payments()->where('reference_number', 'PAY-TEST-001')->value('id'),
        ]);
    }

    public function test_admin_cannot_overpay_an_invoice(): void
    {
        $invoice = FeeInvoice::where('invoice_number', 'INV-2026-001')->firstOrFail();

        $response = $this->from(route('dashboard.admin.finance.index'))
            ->post(route('dashboard.admin.finance.payments.store', $invoice), [
                'amount_paid' => '3001.00',
                'payment_date' => today()->toDateString(),
                'payment_method' => 'cash',
                'reference_number' => 'PAY-OVERPAY',
            ]);

        $response->assertRedirect(route('dashboard.admin.finance.index'));
        $response->assertSessionHasErrors('amount_paid');
        $this->assertDatabaseHas('fee_invoices', [
            'id' => $invoice->id,
            'paid_amount' => '3000.00',
            'status' => 'partial',
        ]);
        $this->assertDatabaseMissing('fee_payments', ['reference_number' => 'PAY-OVERPAY']);
    }
}
