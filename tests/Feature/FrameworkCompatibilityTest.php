<?php

namespace Tests\Feature;

use App\Exports\PatrimonioRelatorioExport;
use App\Models\Patrimonio\BemMovel;
use App\Services\Patrimonio\DepreciacaoService;
use App\Services\ServiceDistritoRelatorios\SaldoIgrejasService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Excel;
use Tests\TestCase;
use Yajra\DataTables\Facades\DataTables;

class FrameworkCompatibilityTest extends TestCase
{
    public function test_depreciation_counts_whole_days_across_leap_year(): void
    {
        $bem = new BemMovel();
        $bem->setRawAttributes([
            'data_aquisicao' => '2024-01-01',
            'valor_aquisicao' => '3750.00',
            'valor_residual' => '100.00',
            'vida_util' => 10,
        ]);

        $service = new DepreciacaoService();
        $before = $service->calcular($bem, Carbon::parse('2023-12-31'));
        $after = $service->calcular($bem, Carbon::parse('2025-01-01 18:00'));

        $this->assertEquals(0, $before['depreciacao_acumulada']);
        $this->assertEquals(366, $after['depreciacao_acumulada']);
        $this->assertEquals(3384, $after['valor_contabil_atual']);
    }

    public function test_district_balance_uses_a_sql_string_and_month_year_bindings(): void
    {
        $this->travelTo(Carbon::parse('2026-12-29'));
        session(['session_perfil' => (object) ['instituicao_id' => 42]]);
        DB::shouldReceive('select')->once()
            ->with(\Mockery::type('string'), ['ano' => 2026, 'mes' => 12, 'instituicaoPaiId' => 42])
            ->andReturn([]);

        $this->assertSame(['lancamentos' => []], (new SaldoIgrejasService())->execute(null));
    }

    public function test_report_can_be_exported_as_excel(): void
    {
        $report = new PatrimonioRelatorioExport(['Bem', 'Valor'], [['Mesa', 150]]);
        $output = app(Excel::class)->raw($report, Excel::XLSX);

        $this->assertStringStartsWith("PK\x03\x04", $output);
    }

    public function test_dompdf_generates_a_pdf(): void
    {
        $output = Pdf::loadHTML('<p>Relatório de teste</p>')->output();

        $this->assertStringStartsWith('%PDF-', $output);
    }

    public function test_datatables_preserves_the_listing_response(): void
    {
        $response = DataTables::of(collect([['nome' => 'São Paulo']]))->make(true);
        $data = $response->getData(true);

        $this->assertSame(1, $data['recordsTotal']);
        $this->assertSame('São Paulo', $data['data'][0]['nome']);
    }
}
