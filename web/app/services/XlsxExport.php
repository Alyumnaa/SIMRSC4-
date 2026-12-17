<?php
declare(strict_types=1);

if (!defined('IGD_BOOTSTRAPPED') && PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

final class XlsxExport
{
    /** @param list<list<mixed>> $rows */
    public static function bytes(array $rows): string
    {
        $sheetRows = [];
        foreach ($rows as $rowIndex => $row) {
            $cells = [];
            foreach (array_values($row) as $columnIndex => $value) {
                $reference = self::columnName($columnIndex + 1) . ($rowIndex + 1);
                if (is_int($value) || is_float($value)) {
                    $cells[] = '<c r="' . $reference . '"><v>' . (string) $value . '</v></c>';
                } else {
                    $text = self::xmlText((string) $value);
                    $cells[] = '<c r="' . $reference . '" t="inlineStr"><is><t xml:space="preserve">'
                        . $text . '</t></is></c>';
                }
            }
            $sheetRows[] = '<row r="' . ($rowIndex + 1) . '">' . implode('', $cells) . '</row>';
        }

        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                . '</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
                . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                . '<sheets><sheet name="Laporan IGD" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                . '</Relationships>',
            'xl/worksheets/sheet1.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
                . implode('', $sheetRows) . '</sheetData></worksheet>',
        ];

        return self::zip($files);
    }

    private static function xmlText(string $value): string
    {
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? '';
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function columnName(int $number): string
    {
        $name = '';
        while ($number > 0) {
            $number--;
            $name = chr(65 + ($number % 26)) . $name;
            $number = intdiv($number, 26);
        }
        return $name;
    }

    /** @param array<string,string> $files */
    private static function zip(array $files): string
    {
        if (!function_exists('gzdeflate')) {
            throw new RuntimeException('Ekstensi zlib diperlukan untuk membuat file XLSX.');
        }
        $body = '';
        $central = '';
        foreach ($files as $name => $contents) {
            $compressed = gzdeflate($contents, 6);
            if ($compressed === false) {
                throw new RuntimeException('File XLSX tidak dapat dikompresi.');
            }
            $crc = crc32($contents);
            $nameLength = strlen($name);
            $bodyOffset = strlen($body);
            $body .= pack(
                'VvvvvvVVVvv',
                0x04034b50, 20, 0, 8, 0, 33, $crc, strlen($compressed), strlen($contents), $nameLength, 0
            ) . $name . $compressed;
            $central .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50, 20, 20, 0, 8, 0, 33, $crc, strlen($compressed), strlen($contents),
                $nameLength, 0, 0, 0, 0, 0, $bodyOffset
            ) . $name;
        }
        $centralOffset = strlen($body);
        $entryCount = count($files);
        return $body . $central . pack(
            'VvvvvVVv',
            0x06054b50, 0, 0, $entryCount, $entryCount, strlen($central), $centralOffset, 0
        );
    }
}
