<?php

namespace App\Support;

/**
 * Pembangun berkas OpenXML SpreadsheetML (.xlsx) multi-lembar kerja standar ISO/IEC 29500.
 * Menggunakan ekstensi ZipArchive bila aktif, atau penulis PKZIP murni berbasis zlib (gzdeflate + crc32)
 * sehingga tetap berfungsi penuh meskipun ext-zip belum diaktifkan di php.ini.
 */
class SimpleXlsxBuilder
{
    /** @var list<array{title: string, rows: list<list<string|int|float|null>>}> */
    private array $sheets = [];

    /**
     * @param  list<list<string|int|float|null>>  $rows
     */
    public function addSheet(string $title, array $rows): self
    {
        $cleanTitle = preg_replace('/[\\\\\\/?*\\[\\]:]/', ' ', trim($title)) ?: 'Sheet';
        $cleanTitle = mb_substr($cleanTitle, 0, 31, 'UTF-8');

        $this->sheets[] = [
            'title' => $cleanTitle,
            'rows' => $rows,
        ];

        return $this;
    }

    public function toBinary(): string
    {
        if ($this->sheets === []) {
            $this->addSheet('Data', [['Kosong']]);
        }

        $entries = [
            '[Content_Types].xml' => $this->buildContentTypesXml(),
            '_rels/.rels' => $this->buildRootRelsXml(),
            'xl/workbook.xml' => $this->buildWorkbookXml(),
            'xl/_rels/workbook.xml.rels' => $this->buildWorkbookRelsXml(),
            'xl/styles.xml' => $this->buildStylesXml(),
        ];

        foreach ($this->sheets as $index => $sheet) {
            $sheetNum = $index + 1;
            $entries["xl/worksheets/sheet{$sheetNum}.xml"] = $this->buildWorksheetXml($sheet['rows']);
        }

        return $this->buildZipArchive($entries);
    }

    private function buildContentTypesXml(): string
    {
        $overrides = '';
        foreach ($this->sheets as $index => $_) {
            $sheetNum = $index + 1;
            $overrides .= '<Override PartName="/xl/worksheets/sheet'.$sheetNum.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .$overrides
            .'</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function buildWorkbookXml(): string
    {
        $sheetsXml = '';
        foreach ($this->sheets as $index => $sheet) {
            $sheetNum = $index + 1;
            $name = $this->escapeXml($sheet['title']);
            $sheetsXml .= '<sheet name="'.$name.'" sheetId="'.$sheetNum.'" r:id="rId'.$sheetNum.'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$sheetsXml.'</sheets>'
            .'</workbook>';
    }

    private function buildWorkbookRelsXml(): string
    {
        $rels = '';
        foreach ($this->sheets as $index => $_) {
            $sheetNum = $index + 1;
            $rels .= '<Relationship Id="rId'.$sheetNum.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$sheetNum.'.xml"/>';
        }
        $stylesId = count($this->sheets) + 1;
        $rels .= '<Relationship Id="rId'.$stylesId.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$rels
            .'</Relationships>';
    }

    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="2">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'</cellXfs>'
            .'</styleSheet>';
    }

    /**
     * @param  list<list<string|int|float|null>>  $rows
     */
    private function buildWorksheetXml(array $rows): string
    {
        $sheetData = '';

        foreach (array_values($rows) as $rowIdx => $row) {
            $excelRow = $rowIdx + 1;
            $styleAttr = $excelRow === 1 ? ' s="1"' : '';
            $cellsXml = '';

            foreach (array_values($row) as $colIdx => $value) {
                $cellRef = $this->columnLetter($colIdx).$excelRow;

                if ($value === null || $value === '') {
                    continue;
                }

                if (is_int($value) || is_float($value)) {
                    if (is_finite((float) $value)) {
                        $cellsXml .= '<c r="'.$cellRef.'"'.$styleAttr.'><v>'.$value.'</v></c>';
                    }
                } else {
                    $escaped = $this->escapeXml((string) $value);
                    $cellsXml .= '<c r="'.$cellRef.'" t="inlineStr"'.$styleAttr.'><is><t xml:space="preserve">'.$escaped.'</t></is></c>';
                }
            }

            $sheetData .= '<row r="'.$excelRow.'">'.$cellsXml.'</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetData>'.$sheetData.'</sheetData>'
            .'</worksheet>';
    }

    private function columnLetter(int $zeroBasedIndex): string
    {
        $index = $zeroBasedIndex;
        $letter = '';
        while ($index >= 0) {
            $letter = chr(($index % 26) + 65).$letter;
            $index = intdiv($index, 26) - 1;
        }

        return $letter;
    }

    private function escapeXml(string $value): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? '';

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /**
     * @param  array<string, string>  $entries
     */
    private function buildZipArchive(array $entries): string
    {
        if (class_exists(\ZipArchive::class)) {
            $tmpFile = tempnam(sys_get_temp_dir(), 'deapu_xlsx_');
            if ($tmpFile !== false) {
                $zip = new \ZipArchive();
                if ($zip->open($tmpFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
                    foreach ($entries as $path => $content) {
                        $zip->addFromString($path, $content);
                    }
                    $zip->close();
                    $bytes = (string) file_get_contents($tmpFile);
                    @unlink($tmpFile);

                    return $bytes;
                }
                @unlink($tmpFile);
            }
        }

        // Penulis PKZIP murni berbasis zlib (bekerja tanpa ext-zip)
        $localChunks = '';
        $centralChunks = '';
        $offset = 0;
        $entryCount = 0;

        foreach ($entries as $filename => $content) {
            $entryCount++;
            $uncompressedSize = strlen($content);
            $crc = crc32($content);
            if ($crc < 0) {
                $crc += 4294967296;
            }
            $compressed = (string) gzdeflate($content, 6);
            $compressedSize = strlen($compressed);
            $nameLen = strlen($filename);

            // Waktu DOS statis valid (2026-12-15 12:00:00)
            $dosTime = (12 << 11) | (0 << 5) | 0;
            $dosDate = ((2026 - 1980) << 9) | (12 << 5) | 15;

            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50,
                20,
                0,
                8,
                $dosTime,
                $dosDate,
                (int) $crc,
                $compressedSize,
                $uncompressedSize,
                $nameLen,
                0
            ).$filename.$compressed;

            $centralChunks .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                20,
                20,
                0,
                8,
                $dosTime,
                $dosDate,
                (int) $crc,
                $compressedSize,
                $uncompressedSize,
                $nameLen,
                0,
                0,
                0,
                0,
                32,
                $offset
            ).$filename;

            $localChunks .= $localHeader;
            $offset += strlen($localHeader);
        }

        $eocd = pack(
            'VvvvvVVv',
            0x06054B50,
            0,
            0,
            $entryCount,
            $entryCount,
            strlen($centralChunks),
            $offset,
            0
        );

        return $localChunks.$centralChunks.$eocd;
    }
}
