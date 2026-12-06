<?php

namespace App\Support;

use ZipArchive;

/**
 * Minimal Excel (.xlsx) writer: one sheet, bold header row frozen with auto-filter, numbers stored as numbers
 * (money with 2 decimals), text as inline strings (Gujarati safe). No external library needed (uses PHP zip).
 */
class XlsxWriter
{
    /**
     * @param  array<int, array{0:string,1:string}>  $headers  [label, type] - type: text / money / number / date
     * @param  iterable<array<int, mixed>>  $rows
     * @param  array<int, string>  $titleLines  printed above the table (title, filters)
     */
    public static function write(string $path, string $sheetName, array $headers, iterable $rows, array $titleLines = [], ?\ArrayObject $classes = null): void
    {
        $sheet = tempnam(sys_get_temp_dir(), 'xl');
        $fh = fopen($sheet, 'w');
        $cols = count($headers);
        $widths = array_map(fn ($h) => max(10, min(60, mb_strlen($h[0]) + 2)), $headers);
        $r = 0;
        $body = '';
        foreach ($titleLines as $i => $line) {
            $r++;
            $body .= '<row r="'.$r.'">'.self::cell(0, $r, $line, $i === 0 ? 1 : 0).'</row>';
        }
        if ($titleLines) {
            $r++;
        }
        $headerRow = ++$r;
        $body .= '<row r="'.$r.'">';
        foreach ($headers as $c => $h) {
            $body .= self::cell($c, $r, $h[0], 4);
        }
        $body .= '</row>';
        fwrite($fh, $body);
        $i = -1;
        foreach ($rows as $row) {
            $r++;
            $i++;
            $bold = ! empty($classes[$i]) ? 3 : 0;   // subtotal / grand total rows: bold + shaded styles (6 text, 7 money, 8 number)
            $line = '<row r="'.$r.'">';
            foreach (array_values($row) as $c => $v) {
                if ($c >= $cols) {
                    break;
                }
                $type = $headers[$c][1] ?? 'text';
                if ($v !== null && $v !== '' && ($type === 'money' || $type === 'number') && is_numeric($v)) {
                    $line .= '<c r="'.self::ref($c, $r).'" s="'.($type === 'money' ? 2 + 5 * ($bold ? 1 : 0) : 5 + 3 * ($bold ? 1 : 0)).'"><v>'.(0 + $v).'</v></c>';
                } else {
                    $line .= ($v === null || $v === '') ? '<c r="'.self::ref($c, $r).'" s="'.($bold ? 6 : 3).'"/>' : self::cell($c, $r, $v, $bold ? 6 : 3);
                    $widths[$c] = max($widths[$c], min(60, mb_strlen((string) $v) + 2));
                }
            }
            fwrite($fh, $line.'</row>');
        }
        fclose($fh);

        $last = self::ref($cols - 1, max($r, $headerRow));
        $colsXml = '<cols>';
        foreach ($widths as $c => $w) {
            $colsXml .= '<col min="'.($c + 1).'" max="'.($c + 1).'" width="'.$w.'" customWidth="1"/>';
        }
        $colsXml .= '</cols>';
        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr><sheetViews><sheetView workbookViewId="0"><pane ySplit="'.$headerRow.'" topLeftCell="A'.($headerRow + 1).'" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .$colsXml.'<sheetData>';
        $tail = '</sheetData><autoFilter ref="A'.$headerRow.':'.$last.'"/>'
            .'<pageMargins left="0.3" right="0.3" top="0.4" bottom="0.5" header="0.2" footer="0.2"/><pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/></worksheet>';

        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="'.self::esc(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $sheetName), 0, 31)).'" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        // styles: 0 plain, 1 bold, 2 money (Indian grouping 12,34,567.00, bordered), 3 text (bordered), 4 header (bold, shaded, bordered, centred), 5 number (bordered)
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1"><numFmt numFmtId="164" formatCode="[&gt;=10000000]##\,##\,##\,##0.00;[&gt;=100000]##\,##\,##0.00;##,##0.00"/></numFmts>'
            .'<fonts count="2"><font><sz val="10"/><name val="Calibri"/><family val="2"/></font><font><b/><sz val="10"/><name val="Calibri"/><family val="2"/></font></fonts>'
            .'<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE8EEF5"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFDCE6F1"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FF333333"/></left><right style="thin"><color rgb="FF333333"/></right><top style="thin"><color rgb="FF333333"/></top><bottom style="thin"><color rgb="FF333333"/></bottom><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="9"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>'
            .'<xf numFmtId="0" fontId="1" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="164" fontId="1" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>'
            .'<xf numFmtId="0" fontId="1" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/></cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $head.file_get_contents($sheet).$tail);
        $zip->close();
        @unlink($sheet);
    }

    private static function cell(int $c, int $r, mixed $v, int $style): string
    {
        if ($v === null || $v === '') {
            return '';
        }

        return '<c r="'.self::ref($c, $r).'" t="inlineStr"'.($style ? ' s="'.$style.'"' : '').'><is><t xml:space="preserve">'.self::esc((string) $v).'</t></is></c>';
    }

    private static function ref(int $c, int $r): string
    {
        $s = '';
        for ($n = $c + 1; $n > 0; $n = intdiv($n - 1, 26)) {
            $s = chr(65 + ($n - 1) % 26).$s;
        }

        return $s.$r;
    }

    private static function esc(string $v): string
    {
        // XML 1.0 forbids most control characters
        return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $v) ?? '', ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
