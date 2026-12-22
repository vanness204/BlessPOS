<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Foodcourt;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class EmployeeExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_page_provides_tenant_scoped_pdf_and_excel_exports(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        Employee::create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Karyawan Sendiri',
            'position' => 'Kasir',
            'phone' => '08123456789',
            'hire_date' => today()->toDateString(),
            'employment_status' => 'contract',
            'is_active' => true,
        ]);
        Employee::create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Barista Sendiri',
            'position' => 'Barista',
            'is_active' => true,
        ]);
        $otherFoodcourt = Foodcourt::create([
            'name' => 'Foodcourt Ekspor Lain',
            'slug' => 'foodcourt-ekspor-lain',
            'is_active' => true,
        ]);
        $otherTenant = Tenant::create([
            'foodcourt_id' => $otherFoodcourt->id,
            'name' => 'Tenant Ekspor Lain',
            'slug' => 'tenant-ekspor-lain',
            'is_active' => true,
        ]);
        Employee::create([
            'tenant_id' => $otherTenant->id,
            'name' => 'Tidak Boleh Diekspor',
            'position' => 'Kasir',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('employees.index'))
            ->assertOk()
            ->assertSee(route('employees.export.excel'))
            ->assertSee(route('employees.export.pdf'))
            ->assertSee('bg-emerald-100 text-emerald-800')
            ->assertSee('bg-sky-100 text-sky-800');

        $excelResponse = $this->get(route('employees.export.excel'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $downloadPath = $excelResponse->baseResponse->getFile()->getPathname();
        $spreadsheet = IOFactory::load($downloadPath);
        $fileBytes = file_get_contents($downloadPath);
        try {
            $rows = $spreadsheet->getActiveSheet()->toArray();
            $this->assertStringContainsString('Karyawan Sendiri', json_encode($rows));
            $this->assertStringContainsString('Barista Sendiri', json_encode($rows));
            $this->assertStringNotContainsString('Tidak Boleh Diekspor', json_encode($rows));
            $employeeRows = [];
            foreach ($rows as $index => $row) {
                $employeeRows[$row[1]] = $index + 1;
            }
            $sheet = $spreadsheet->getActiveSheet();
            $cashierRow = $employeeRows['Karyawan Sendiri'];
            $baristaRow = $employeeRows['Barista Sendiri'];
            $this->assertSame('Kasir', $sheet->getCell('C'.$cashierRow)->getValue());
            $this->assertSame('Mulai Kerja', $sheet->getCell('E1')->getValue());
            $this->assertSame('Terakhir Kerja', $sheet->getCell('F1')->getValue());
            $this->assertSame('Kontrak', $sheet->getCell('G'.$cashierRow)->getValue());
            $this->assertSame('D1FAE5', $sheet->getStyle('A'.$cashierRow)->getFill()->getStartColor()->getRGB());
            $this->assertSame('D1FAE5', $sheet->getStyle('F'.$cashierRow)->getFill()->getStartColor()->getRGB());
            $this->assertSame('Barista', $sheet->getCell('C'.$baristaRow)->getValue());
            $this->assertSame('E0F2FE', $sheet->getStyle('A'.$baristaRow)->getFill()->getStartColor()->getRGB());
            $this->assertSame('E0F2FE', $sheet->getStyle('F'.$baristaRow)->getFill()->getStartColor()->getRGB());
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

        $pdfResponse = $this->get(route('employees.export.pdf'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());
    }
}
