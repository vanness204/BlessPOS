<?php

namespace Tests\Feature;

use App\Models\Foodcourt;
use App\Models\Tenant;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class SalesReportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_can_download_excel_and_pdf_for_only_its_sales(): void
    {
        $this->seed();
        $tenantUser = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $this->createTransaction($tenantUser->tenant_id, 'INV-OWN-REPORT');
        $otherFoodcourt = Foodcourt::create([
            'name' => 'Foodcourt Lain',
            'slug' => 'report-foodcourt-lain',
            'is_active' => true,
        ]);
        $otherTenant = Tenant::create([
            'foodcourt_id' => $otherFoodcourt->id,
            'name' => 'Tenant Lain',
            'slug' => 'report-tenant-lain',
            'is_active' => true,
        ]);
        $this->createTransaction($otherTenant->id, 'INV-OTHER-REPORT');
        $date = now()->toDateString();

        $excelResponse = $this->actingAs($tenantUser)
            ->get(route('reports.export.excel', ['date_from' => $date, 'date_to' => $date]))
            ->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $excelResponse->headers->get('Content-Type')
        );

        $temporaryFile = tempnam(sys_get_temp_dir(), 'blesspos-report-');
        try {
            file_put_contents($temporaryFile, $excelResponse->streamedContent());
            $spreadsheet = IOFactory::load($temporaryFile);
            $rows = $spreadsheet->getActiveSheet()->toArray();
            $this->assertSame('INV-OWN-REPORT', $rows[1][1]);
            $this->assertStringNotContainsString('INV-OTHER-REPORT', json_encode($rows));
            $spreadsheet->disconnectWorksheets();
        } finally {
            unlink($temporaryFile);
        }

        $pdfResponse = $this->get(route('reports.export.pdf', ['date_from' => $date, 'date_to' => $date]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        $this->get(route('reports.export.excel', ['tenant_id' => $otherTenant->id]))
            ->assertSessionHasErrors('tenant_id');
    }

    private function createTransaction(int $tenantId, string $invoiceNumber): Transaction
    {
        return Transaction::create([
            'tenant_id' => $tenantId,
            'invoice_number' => $invoiceNumber,
            'subtotal' => 100,
            'discount' => 0,
            'tax' => 0,
            'service_fee' => 0,
            'total' => 100,
            'paid_amount' => 100,
            'change_amount' => 0,
            'payment_method' => 'cash',
            'status' => 'completed',
        ]);
    }
}
