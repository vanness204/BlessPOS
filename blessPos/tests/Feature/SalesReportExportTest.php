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

    public function test_route_files_do_not_prefix_binary_downloads_with_whitespace(): void
    {
        foreach (['routes/web.php', 'routes/auth.php'] as $routeFile) {
            $this->assertStringStartsWith('<?php', file_get_contents(base_path($routeFile)));
        }
    }

    public function test_report_page_displays_high_contrast_pdf_and_excel_download_links(): void
    {
        $this->seed();
        $tenantUser = User::where('email', 'tenant@blesspos.test')->firstOrFail();

        $this->actingAs($tenantUser)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee(route('reports.export.excel'), false)
            ->assertSee(route('reports.export.pdf'), false)
            ->assertSee('Excel')
            ->assertSee('PDF');
    }

    public function test_tenant_can_download_excel_and_pdf_for_only_its_sales(): void
    {
        $this->seed();
        $tenantUser = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $this->createTransaction($tenantUser->tenant_id, 'INV-OWN-REPORT');
        $this->createTransaction($tenantUser->tenant_id, 'INV-QRIS-REPORT', 'qris');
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

        $downloadPath = $excelResponse->baseResponse->getFile()->getPathname();
        $spreadsheet = IOFactory::load($downloadPath);
        $fileBytes = file_get_contents($downloadPath);
        try {
            $rows = $spreadsheet->getActiveSheet()->toArray();
            $this->assertContains('INV-OWN-REPORT', array_column($rows, 1));
            $this->assertContains('INV-QRIS-REPORT', array_column($rows, 1));
            $this->assertStringNotContainsString('INV-OTHER-REPORT', json_encode($rows));
            $invoiceRows = [];
            foreach ($rows as $index => $row) {
                $invoiceRows[$row[1]] = $index + 1;
            }
            $sheet = $spreadsheet->getActiveSheet();
            $cashRow = $invoiceRows['INV-OWN-REPORT'];
            $qrisRow = $invoiceRows['INV-QRIS-REPORT'];
            $this->assertSame('Tunai', $sheet->getCell('E'.$cashRow)->getValue());
            $this->assertSame('D1FAE5', $sheet->getStyle('A'.$cashRow)->getFill()->getStartColor()->getRGB());
            $this->assertSame('D1FAE5', $sheet->getStyle('M'.$cashRow)->getFill()->getStartColor()->getRGB());
            $this->assertSame('QRIS', $sheet->getCell('E'.$qrisRow)->getValue());
            $this->assertSame('E0F2FE', $sheet->getStyle('A'.$qrisRow)->getFill()->getStartColor()->getRGB());
            $this->assertSame('E0F2FE', $sheet->getStyle('M'.$qrisRow)->getFill()->getStartColor()->getRGB());
            ob_start();
            try {
                $excelResponse->baseResponse->sendContent();
                $downloadedBytes = ob_get_contents();
            } finally {
                ob_end_clean();
            }
            $this->assertSame($fileBytes, $downloadedBytes);
            $this->assertStringStartsWith("PK\x03\x04", $downloadedBytes);
        } finally {
            $spreadsheet->disconnectWorksheets();
            if (file_exists($downloadPath)) {
                unlink($downloadPath);
            }
        }

        $pdfResponse = $this->get(route('reports.export.pdf', ['date_from' => $date, 'date_to' => $date]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        $this->get(route('reports.export.excel', ['tenant_id' => $otherTenant->id]))
            ->assertSessionHasErrors('tenant_id');
    }

    private function createTransaction(int $tenantId, string $invoiceNumber, string $paymentMethod = 'cash'): Transaction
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
            'payment_method' => $paymentMethod,
            'status' => 'completed',
        ]);
    }
}
