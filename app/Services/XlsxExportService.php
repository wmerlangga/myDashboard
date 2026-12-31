<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

// Small .xlsx writer: borders, yellow header, filter, frozen header, fitted column widths
class XlsxExportService
{
    // cellXfs index in buildStyles()
    private const STYLE_HEADER = 1;
    private const STYLES = ['text' => 2, 'money' => 3, 'number' => 4, 'date' => 5];
    private const STYLE_TOTAL_LABEL = 6;
    private const STYLE_TOTAL_MONEY = 7;

    private const MIN_WIDTH = 8;

    // $columns: key => [label, type (text|money|number|date), max width, has total]
    // Returns the path of a temporary file
    public function createFile(array $columns, array $rows, string $sheetName): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Aktifkan extension=zip di php.ini untuk export Excel.');
        }

        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive();

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('File Excel tidak bisa dibuat.');
        }

        $lastColumn = $this->getColumnName(count($columns));
        $lastDataRow = count($rows) + 1;
        $sheet = $this->escape($sheetName);

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.$sheet.'" sheetId="1" r:id="rId1"/></sheets>'
            .'<definedNames><definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">\''.$sheet.'\'!$A$1:$'.$lastColumn.'$'.$lastDataRow.'</definedName></definedNames>'
            .'</workbook>');
        $zip->addFromString('xl/styles.xml', $this->buildStyles());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->buildSheet($columns, $rows));
        $zip->close();

        return $path;
    }

    private function buildSheet(array $columns, array $rows): string
    {
        $widths = $this->getColumnWidths($columns, $rows);
        $lastColumn = $this->getColumnName(count($columns));
        $lastDataRow = count($rows) + 1;

        $cols = '';
        $header = '';
        $index = 0;
        foreach ($columns as $key => [$label]) {
            $index++;
            $cols .= '<col min="'.$index.'" max="'.$index.'" width="'.$widths[$key].'" customWidth="1"/>';
            $header .= $this->buildTextCell($this->getColumnName($index).'1', $label, self::STYLE_HEADER);
        }

        $data = '<row r="1">'.$header.'</row>';
        $number = 1;

        foreach ($rows as $row) {
            $number++;
            $cells = '';
            $lines = 1;
            $index = 0;

            foreach ($columns as $key => [, $type]) {
                $reference = $this->getColumnName(++$index).$number;
                $value = $row[$key] ?? null;
                $style = self::STYLES[$type];

                if ($value === null || $value === '') {
                    $cells .= '<c r="'.$reference.'" s="'.$style.'"/>';
                } elseif ($type === 'money' || $type === 'number') {
                    $cells .= '<c r="'.$reference.'" s="'.$style.'"><v>'.(float) $value.'</v></c>';
                } elseif ($type === 'date') {
                    $cells .= '<c r="'.$reference.'" s="'.$style.'"><v>'.$this->getDateSerial($value).'</v></c>';
                } else {
                    // Always written as text, so long numbers and "1 - 30" stay as they are
                    $cells .= $this->buildTextCell($reference, (string) $value, $style);
                    $lines = max($lines, $this->countLines((string) $value, $widths[$key]));
                }
            }

            $height = $lines > 1 ? ' ht="'.($lines * 15).'" customHeight="1"' : '';
            $data .= '<row r="'.$number.'"'.$height.'>'.$cells.'</row>';
        }

        if ($rows) {
            $number++;
            $cells = $this->buildTextCell('A'.$number, 'TOTAL', self::STYLE_TOTAL_LABEL);
            $index = 0;

            foreach ($columns as $key => $column) {
                $name = $this->getColumnName(++$index);

                if ($index === 1) {
                    continue;
                }

                if (empty($column[3])) {
                    $cells .= '<c r="'.$name.$number.'" s="'.self::STYLE_TOTAL_LABEL.'"/>';
                    continue;
                }

                // SUBTOTAL follows the filter
                $cells .= '<c r="'.$name.$number.'" s="'.self::STYLE_TOTAL_MONEY.'">'
                    .'<f>SUBTOTAL(9,'.$name.'2:'.$name.$lastDataRow.')</f>'
                    .'<v>'.array_sum(array_column($rows, $key)).'</v></c>';
            }

            $data .= '<row r="'.$number.'">'.$cells.'</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="15"/>'
            .'<cols>'.$cols.'</cols>'
            .'<sheetData>'.$data.'</sheetData>'
            .'<autoFilter ref="A1:'.$lastColumn.$lastDataRow.'"/>'
            .'</worksheet>';
    }

    private function buildStyles(): string
    {
        $top = '<alignment vertical="top"/>';
        $wrap = '<alignment vertical="top" wrapText="1"/>';
        $xf = function (int $format, int $font, int $fill, string $alignment) {
            return '<xf numFmtId="'.$format.'" fontId="'.$font.'" fillId="'.$fill.'" borderId="1" xfId="0"'
                .' applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">'.$alignment.'</xf>';
        };
        $side = '<left style="thin"/><right style="thin"/><top style="thin"/><bottom style="thin"/><diagonal/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="2"><numFmt numFmtId="164" formatCode="#,##0.00"/><numFmt numFmtId="165" formatCode="dd/mm/yyyy"/></numFmts>'
            .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFFFF00"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border>'.$side.'</border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="8">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .$xf(0, 1, 2, '<alignment horizontal="center" vertical="center" wrapText="1"/>')
            .$xf(0, 0, 0, $wrap)
            .$xf(164, 0, 0, $top)
            .$xf(1, 0, 0, $top)
            .$xf(165, 0, 0, $top)
            .$xf(0, 1, 0, $top)
            .$xf(164, 1, 0, $top)
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    // Fits the longest value, limited by the maximum width of the column
    private function getColumnWidths(array $columns, array $rows): array
    {
        $widths = [];

        foreach ($columns as $key => [$label, $type, $maxWidth]) {
            $longest = mb_strlen($label);

            foreach ($rows as $row) {
                $value = $row[$key] ?? '';
                $text = $type === 'money' && $value !== '' ? number_format((float) $value, 2) : (string) $value;
                $longest = max($longest, mb_strlen($text));
            }

            if (! empty($columns[$key][3])) {
                $longest = max($longest, mb_strlen(number_format(array_sum(array_column($rows, $key)), 2)));
            }

            $widths[$key] = max(self::MIN_WIDTH, min($maxWidth, $longest + 4));
        }

        return $widths;
    }

    private function countLines(string $text, int $width): int
    {
        $lines = 0;

        foreach (preg_split('/\r\n|\r|\n/', $text) as $part) {
            $lines += max(1, (int) ceil(mb_strlen($part) / max(1, $width - 2)));
        }

        return $lines;
    }

    private function buildTextCell(string $reference, string $value, int $style): string
    {
        return '<c r="'.$reference.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.$this->escape($value).'</t></is></c>';
    }

    // dd/mm/yyyy to the Excel day number
    private function getDateSerial(string $date): int
    {
        [$day, $month, $year] = array_map('intval', explode('/', $date));

        return (int) round((gmmktime(0, 0, 0, $month, $day, $year) - gmmktime(0, 0, 0, 12, 30, 1899)) / 86400);
    }

    private function getColumnName(int $index): string
    {
        $name = '';

        while ($index > 0) {
            $index--;
            $name = chr(65 + $index % 26).$name;
            $index = intdiv($index, 26);
        }

        return $name;
    }

    private function escape(string $value): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value);

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
