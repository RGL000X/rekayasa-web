<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

/** Penulis XLSX minimal tanpa dependency eksternal; mendukung styling, formula, filter, freeze, conditional formatting, dan print. */
class XlsxWriter
{
    /**
     * @param  array<int, array{name: string, rows: array<int, array<int, int|float|string|null>>, widths?: array<int, int|float>, header_rows?: array<int, int>, title_rows?: array<int, int>, subtitle_rows?: array<int, int>, total_rows?: array<int, int>, money_columns?: array<int, int>, date_columns?: array<int, int>, integer_columns?: array<int, int>, freeze_row?: int, auto_filter_range?: string, conditional_formatting?: array<int, array{range: string, equals: string, dxfId?: int}>}>  $sheets
     */
    public function create(array $sheets, string $path): string
    {
        if ($sheets === []) {
            throw new RuntimeException('Dokumen Excel membutuhkan minimal satu sheet.');
        }

        $zip = new ZipArchive;
        $result = $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        if ($result !== true) {
            throw new RuntimeException('Gagal membuat file Excel.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypes(count($sheets)));
        $zip->addFromString('_rels/.rels', $this->rootRelationships());
        $zip->addFromString('xl/workbook.xml', $this->workbook($sheets));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelationships(count($sheets)));
        $zip->addFromString('xl/styles.xml', $this->styles());

        foreach ($sheets as $index => $sheet) {
            $zip->addFromString('xl/worksheets/sheet'.($index + 1).'.xml', $this->worksheet($sheet));
        }

        $zip->close();

        return $path;
    }

    /** @param array<int, array{name: string}> $sheets */
    private function workbook(array $sheets): string
    {
        $sheetXml = '';

        foreach ($sheets as $index => $sheet) {
            $name = $this->xml($this->sheetName($sheet['name'] ?? 'Sheet '.($index + 1)));
            $id = $index + 1;
            $sheetXml .= '<sheet name="'.$name.'" sheetId="'.$id.'" r:id="rId'.$id.'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$sheetXml.'</sheets><calcPr calcId="191029" fullCalcOnLoad="1"/></workbook>';
    }

    /** @param array{name?: string, rows: array<int, array<int, int|float|string|null>>, widths?: array<int, int|float>, header_rows?: array<int, int>, title_rows?: array<int, int>, subtitle_rows?: array<int, int>, total_rows?: array<int, int>, money_columns?: array<int, int>, date_columns?: array<int, int>, integer_columns?: array<int, int>, freeze_row?: int, auto_filter_range?: string, conditional_formatting?: array<int, array{range: string, equals: string, dxfId?: int}>} $sheet */
    private function worksheet(array $sheet): string
    {
        $rows = $sheet['rows'];
        $maxColumns = 1;
        foreach ($rows as $row) {
            $maxColumns = max($maxColumns, count($row));
        }
        $maxRows = max(1, count($rows));
        $lastCell = $this->columnLetter($maxColumns).$maxRows;

        $rowsXml = '';
        foreach ($rows as $rowIndex => $row) {
            $rowNumber = $rowIndex + 1;
            $cellsXml = '';
            $cellCount = count($row);

            // Cell count kosong tetap aman; kolom tidak perlu diisi dummy.
            for ($columnIndex = 0; $columnIndex < $cellCount; $columnIndex++) {
                $cellReference = $this->columnLetter($columnIndex + 1).$rowNumber;
                $value = $row[$columnIndex];
                $style = $this->cellStyle($rowNumber, $columnIndex + 1, $value, $sheet);
                $cellsXml .= $this->cell($cellReference, $value, $style);
            }

            $rowsXml .= '<row r="'.$rowNumber.'">'.$cellsXml.'</row>';
        }

        $colsXml = '<cols>';
        $providedWidths = $sheet['widths'] ?? [];
        for ($columnIndex = 0; $columnIndex < $maxColumns; $columnIndex++) {
            $col = $columnIndex + 1;
            $maxContentLength = 1;
            foreach ($rows as $row) {
                if (! isset($row[$columnIndex]) || ! is_string($row[$columnIndex])) {
                    if (is_int($row[$columnIndex] ?? null) || is_float($row[$columnIndex] ?? null)) {
                        $maxContentLength = max($maxContentLength, strlen((string) $row[$columnIndex]));
                    }

                    continue;
                }

                $cellText = preg_replace('/\s+/u', ' ', $row[$columnIndex]) ?? $row[$columnIndex];
                $maxContentLength = max($maxContentLength, mb_strlen($cellText));
            }

            $providedWidth = (float) ($providedWidths[$columnIndex] ?? 0);
            $widthValue = max(1, $providedWidth, min(45, $maxContentLength + 2));
            $colsXml .= '<col min="'.$col.'" max="'.$col.'" width="'.$widthValue.'" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $freezeRow = max(0, (int) ($sheet['freeze_row'] ?? 0));
        $paneXml = '';
        if ($freezeRow > 0) {
            $topLeftCell = 'A'.($freezeRow + 1);
            $paneXml = '<pane ySplit="'.$freezeRow.'" topLeftCell="'.$topLeftCell.'" activePane="bottomLeft" state="frozen"/>';
        }

        $autoFilterXml = '';
        if (isset($sheet['auto_filter_range']) && $sheet['auto_filter_range'] !== '') {
            $autoFilterXml = '<autoFilter ref="'.$this->xml($sheet['auto_filter_range']).'"/>';
        }

        $conditionalXml = '';
        $conditionalRules = $sheet['conditional_formatting'] ?? [];
        $priority = 1;
        foreach ($conditionalRules as $rule) {
            $formulaValue = '"'.str_replace('"', '""', (string) $rule['equals']).'"';
            $dxfId = max(0, (int) ($rule['dxfId'] ?? 0));
            $conditionalXml .= '<conditionalFormatting sqref="'.$this->xml($rule['range']).'">'
                .'<cfRule type="cellIs" dxfId="'.$dxfId.'" priority="'.$priority.'" operator="equal"><formula>'.$this->xml($formulaValue).'</formula></cfRule>'
                .'</conditionalFormatting>';
            $priority++;
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            .'<dimension ref="A1:'.$lastCell.'"/>'
            .'<sheetViews><sheetView workbookViewId="0">'.$paneXml.'</sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="18"/>'
            .$colsXml
            .'<sheetData>'.$rowsXml.'</sheetData>'
            .$autoFilterXml
            .$conditionalXml
            .'<printOptions horizontalCentered="1" headings="0" gridLines="0"/>'
            .'<pageMargins left="0.3" right="0.3" top="0.45" bottom="0.55" header="0.2" footer="0.25"/>'
            .'<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0" horizontalDpi="300" verticalDpi="300"/>'
            .'<headerFooter>'
            .'<oddHeader>'.$this->xml('&C&"Calibri,Bold"LAPORAN KEUANGAN E-M-KOST').'</oddHeader>'
            .'<oddFooter>'.$this->xml('&C&P dari &N').'</oddFooter>'
            .'</headerFooter>'
            .'</worksheet>';
    }

    /** @param array{header_rows?: array<int, int>, title_rows?: array<int, int>, subtitle_rows?: array<int, int>, total_rows?: array<int, int>, money_columns?: array<int, int>, date_columns?: array<int, int>, integer_columns?: array<int, int>} $sheet */
    private function cellStyle(int $rowNumber, int $columnNumber, int|float|string|null $value, array $sheet): int
    {
        $isFormula = is_string($value) && str_starts_with($value, '=');
        $isNumeric = is_int($value) || is_float($value) || $isFormula;
        $isBlank = $value === null || $value === '';
        $isTotal = in_array($rowNumber, $sheet['total_rows'] ?? [], true);
        $isAlt = $rowNumber % 2 === 0;
        $moneyColumns = $sheet['money_columns'] ?? [];
        $dateColumns = $sheet['date_columns'] ?? [];
        $integerColumns = $sheet['integer_columns'] ?? [];

        if (in_array($rowNumber, $sheet['title_rows'] ?? [], true)) {
            return 1;
        }
        if (in_array($rowNumber, $sheet['subtitle_rows'] ?? [], true)) {
            return 2;
        }
        if (in_array($rowNumber, $sheet['header_rows'] ?? [], true)) {
            return 3;
        }
        if ($isTotal) {
            if (in_array($columnNumber, $moneyColumns, true)) {
                return 13;
            }

            return 12;
        }
        if ($isBlank) {
            return $isAlt ? 5 : 4;
        }
        if (in_array($columnNumber, $moneyColumns, true)) {
            if ($isNumeric) {
                return $isAlt ? 7 : 6;
            }
        }
        if (in_array($columnNumber, $dateColumns, true)) {
            return $isAlt ? 11 : 10;
        }
        if (in_array($columnNumber, $integerColumns, true) && $isNumeric) {
            return $isAlt ? 9 : 8;
        }
        if ($isNumeric) {
            return $isAlt ? 9 : 8;
        }

        return $isAlt ? 5 : 4;
    }

    private function cell(string $reference, int|float|string|null $value, int $style = 0): string
    {
        $styleAttribute = ' s="'.$style.'"';

        if ($value === null || $value === '') {
            return '<c r="'.$reference.'"'.$styleAttribute.'/>';
        }

        if (is_string($value) && str_starts_with($value, '=')) {
            $formula = substr($value, 1);

            return '<c r="'.$reference.'"'.$styleAttribute.'><f>'.$this->xml($formula).'</f><v>0</v></c>';
        }

        if (is_int($value) || is_float($value)) {
            return '<c r="'.$reference.'"'.$styleAttribute.'><v>'.$this->number($value).'</v></c>';
        }

        return '<c r="'.$reference.'"'.$styleAttribute.' t="inlineStr"><is><t xml:space="preserve">'.$this->xml($value).'</t></is></c>';
    }

    private function number(int|float $value): string
    {
        if (is_int($value)) {
            return (string) $value;
        }

        return rtrim(rtrim(number_format($value, 10, '.', ''), '0'), '.') ?: '0';
    }

    private function columnLetter(int $number): string
    {
        $letter = '';

        while ($number > 0) {
            $number--;
            $letter = chr(65 + ($number % 26)).$letter;
            $number = intdiv($number, 26);
        }

        return $letter;
    }

    private function contentTypes(int $sheetCount): string
    {
        $overrides = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .$overrides.'</Types>';
    }

    private function rootRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbookRelationships(int $sheetCount): string
    {
        $relationships = '';

        for ($i = 1; $i <= $sheetCount; $i++) {
            $relationships .= '<Relationship Id="rId'.$i.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
        }

        $relationships .= '<Relationship Id="rId'.($sheetCount + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$relationships.'</Relationships>';
    }

    private function styles(): string
    {
        $fonts = [
            '<font><sz val="11"/><color rgb="FF1E293B"/><name val="Calibri"/></font>',
            '<font><b/><sz val="16"/><color rgb="FF144272"/><name val="Calibri"/></font>',
            '<font><b/><sz val="12"/><color rgb="FF144272"/><name val="Calibri"/></font>',
            '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>',
            '<font><b/><sz val="11"/><color rgb="FF1E293B"/><name val="Calibri"/></font>',
        ];

        $fills = [
            '<fill><patternFill patternType="none"/></fill>',
            '<fill><patternFill patternType="gray125"/></fill>',
            '<fill><patternFill patternType="solid"><fgColor rgb="FF144272"/><bgColor indexed="64"/></patternFill></fill>',
            '<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>',
            '<fill><patternFill patternType="solid"><fgColor rgb="FFE2E8F0"/><bgColor indexed="64"/></patternFill></fill>',
        ];

        $border = '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>';

        $xfs = [
            ['numFmtId' => 0, 'fontId' => 0, 'fillId' => 0, 'borderId' => 0, 'alignment' => 'vertical="center"'],
            ['numFmtId' => 0, 'fontId' => 1, 'fillId' => 0, 'borderId' => 0, 'alignment' => 'vertical="center" wrapText="1"'],
            ['numFmtId' => 0, 'fontId' => 2, 'fillId' => 0, 'borderId' => 0, 'alignment' => 'vertical="center"'],
            ['numFmtId' => 0, 'fontId' => 3, 'fillId' => 2, 'borderId' => 1, 'alignment' => 'horizontal="center" vertical="center" wrapText="1"'],
            ['numFmtId' => 0, 'fontId' => 0, 'fillId' => 0, 'borderId' => 1, 'alignment' => 'vertical="top" wrapText="1"'],
            ['numFmtId' => 0, 'fontId' => 0, 'fillId' => 3, 'borderId' => 1, 'alignment' => 'vertical="top" wrapText="1"'],
            ['numFmtId' => 164, 'fontId' => 0, 'fillId' => 0, 'borderId' => 1, 'alignment' => 'horizontal="right" vertical="center"'],
            ['numFmtId' => 164, 'fontId' => 0, 'fillId' => 3, 'borderId' => 1, 'alignment' => 'horizontal="right" vertical="center"'],
            ['numFmtId' => 0, 'fontId' => 0, 'fillId' => 0, 'borderId' => 1, 'alignment' => 'horizontal="right" vertical="center"'],
            ['numFmtId' => 0, 'fontId' => 0, 'fillId' => 3, 'borderId' => 1, 'alignment' => 'horizontal="right" vertical="center"'],
            ['numFmtId' => 165, 'fontId' => 0, 'fillId' => 0, 'borderId' => 1, 'alignment' => 'vertical="center"'],
            ['numFmtId' => 165, 'fontId' => 0, 'fillId' => 3, 'borderId' => 1, 'alignment' => 'vertical="center"'],
            ['numFmtId' => 0, 'fontId' => 4, 'fillId' => 4, 'borderId' => 1, 'alignment' => 'vertical="top" wrapText="1"'],
            ['numFmtId' => 164, 'fontId' => 4, 'fillId' => 4, 'borderId' => 1, 'alignment' => 'horizontal="right" vertical="center"'],
        ];

        $xfsXml = '';
        foreach ($xfs as $xf) {
            $xfsXml .= '<xf numFmtId="'.$xf['numFmtId'].'" fontId="'.$xf['fontId'].'" fillId="'.$xf['fillId'].'" borderId="'.$xf['borderId'].'" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment '.$xf['alignment'].'/></xf>';
        }

        $dxfs = [
            '<dxf><font><b/><color rgb="FFB91C1C"/></font><fill><patternFill patternType="solid"><bgColor rgb="FFFEE2E2"/></patternFill></fill></dxf>',
            '<dxf><font><b/><color rgb="FFB45309"/></font><fill><patternFill patternType="solid"><bgColor rgb="FFFEF3C7"/></patternFill></fill></dxf>',
            '<dxf><font><b/><color rgb="FF15803D"/></font><fill><patternFill patternType="solid"><bgColor rgb="FFDCFCE7"/></patternFill></fill></dxf>',
        ];

        $moneyFormat = '"Rp" #,##0';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="2"><numFmt numFmtId="164" formatCode="'.$this->xml($moneyFormat).'"/><numFmt numFmtId="165" formatCode="DD-MM-YYYY"/></numFmts>'
            .'<fonts count="'.count($fonts).'">'.implode('', $fonts).'</fonts>'
            .'<fills count="'.count($fills).'">'.implode('', $fills).'</fills>'
            .'<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'.$border.'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="'.count($xfs).'">'.$xfsXml.'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'<dxfs count="'.count($dxfs).'">'.implode('', $dxfs).'</dxfs>'
            .'</styleSheet>';
    }

    private function sheetName(string $name): string
    {
        $name = str_replace(['*', ':', '/', '\\', '?', '[', ']'], ' ', $name);

        return mb_substr($name, 0, 31);
    }

    private function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
