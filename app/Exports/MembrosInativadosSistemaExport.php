<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MembrosInativadosSistemaExport extends DefaultValueBinder implements FromArray, WithHeadings, ShouldAutoSize, WithStyles, WithCustomValueBinder, WithStrictNullComparison
{
    public function __construct(private Collection $linhas, private string $inicio, private string $fim,
        private string $regiao, private string $pesquisa = '')
    {
    }

    public function headings(): array
    {
        return [
            ['Membros inativados - Detalhamento por igreja'],
            ['Período: '.Carbon::parse($this->inicio)->format('d/m/Y').' a '.Carbon::parse($this->fim)->format('d/m/Y')],
            ['Região: '.$this->regiao],
            ['Pesquisa na tabela: '.($this->pesquisa !== '' ? $this->pesquisa : 'Sem pesquisa adicional')],
            [],
            ['Região', 'Distrito', 'Igreja', 'Membros inativados'],
        ];
    }

    public function array(): array
    {
        $linhas = $this->linhas->map(fn ($linha) => [$linha->regiao, $linha->distrito, $linha->igreja, (int) $linha->quantidade])->all();
        $linhas[] = ['Total geral', '', '', (int) $this->linhas->sum('quantidade')];
        return $linhas;
    }

    public function bindValue(Cell $cell, $value): bool
    {
        if ($cell->getColumn() === 'D' && $cell->getRow() >= 7 && is_numeric($value)) {
            $cell->setValueExplicit((int) $value, DataType::TYPE_NUMERIC);
            return true;
        }
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);
            return true;
        }
        return parent::bindValue($cell, $value);
    }

    public function styles(Worksheet $sheet)
    {
        $fim = 7 + $this->linhas->count();
        $sheet->getStyle('D7:D'.$fim)->getNumberFormat()->setFormatCode('#,##0');
        return [1 => ['font' => ['bold' => true]], 6 => ['font' => ['bold' => true]], $fim => ['font' => ['bold' => true]]];
    }
}
