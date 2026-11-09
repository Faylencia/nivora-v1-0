<?php

namespace App\Http\Controllers\Api;

use App\Models\Category;
use App\Services\ProductSpreadsheetImporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\StreamedResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class ProductImportController extends ApiController
{
    public function import(Request $request, ProductSpreadsheetImporter $importer): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'file' => ['required', 'file', 'max:5120', 'extensions:xlsx,csv'],
        ], [
            'file.extensions' => 'File harus menggunakan format .xlsx atau .csv.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $result = $importer->import($this->business($request), $request->user()->id, $request->file('file'));

        return $this->success($result, $result['imported'].' produk berhasil diimpor.');
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Nama', 'SKU', 'Kategori', 'Barcode', 'Deskripsi', 'Harga Beli', 'Harga Jual', 'Satuan', 'Stok Awal', 'Stok Minimum']);
            fclose($output);
        }, 'template-impor-produk.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function sample(Request $request): StreamedResponse
    {
        $business = $this->business($request);
        $categories = Category::query()
            ->where(fn ($query) => $query->whereNull('business_id')->orWhere('business_id', $business->id))
            ->orderBy('name')
            ->get();

        if ($categories->isEmpty()) {
            throw ValidationException::withMessages(['file' => 'Buat setidaknya satu kategori produk sebelum mengunduh data contoh.']);
        }

        return response()->streamDownload(function () use ($business, $categories): void {
            $rows = [[
                'Nama', 'SKU', 'Kategori', 'Barcode', 'Deskripsi', 'Harga Beli', 'Harga Jual', 'Satuan', 'Stok Awal', 'Stok Minimum',
            ]];
            $existingSkus = $business->products()->pluck('sku')->map(fn (string $sku): string => mb_strtolower($sku))->all();
            $skuSuffix = strtoupper(bin2hex(random_bytes(3)));
            for ($index = 1; $index <= 10; $index++) {
                $sku = sprintf('DEMO-%d-%s-%02d', $business->id, $skuSuffix, $index);
                while (in_array(mb_strtolower($sku), $existingSkus, true)) {
                    $sku = sprintf('DEMO-%d-%s-%02d', $business->id, strtoupper(bin2hex(random_bytes(3))), $index);
                }
                $rows[] = [
                    sprintf('Produk Contoh %02d', $index),
                    $sku,
                    $categories[($index - 1) % $categories->count()]->name,
                    '',
                    'Data contoh dari file seeder Excel; silakan ubah sebelum digunakan.',
                    5000 + ($index * 1000),
                    8000 + ($index * 1500),
                    'pcs',
                    10 + $index,
                    2,
                ];
            }

            $archivePath = tempnam(sys_get_temp_dir(), 'nivora-product-sample-');
            if ($archivePath === false) {
                throw new \RuntimeException('File contoh Excel gagal dibuat.');
            }

            try {
                $archive = new ZipArchive;
                if ($archive->open($archivePath, ZipArchive::OVERWRITE) !== true) {
                    throw new \RuntimeException('File contoh Excel gagal dikompres.');
                }
                $archive->addFromString('[Content_Types].xml', $this->contentTypesXml());
                $archive->addFromString('_rels/.rels', $this->rootRelationshipsXml());
                $archive->addFromString('xl/workbook.xml', $this->workbookXml());
                $archive->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelationshipsXml());
                $archive->addFromString('xl/worksheets/sheet1.xml', $this->worksheetXml($rows));
                $archive->close();
                readfile($archivePath);
            } finally {
                @unlink($archivePath);
            }
        }, 'contoh-seeder-10-produk.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>';
    }

    private function rootRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Data Produk" sheetId="1" r:id="rId1"/></sheets></workbook>';
    }

    private function workbookRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'</Relationships>';
    }

    /** @param array<int, array<int, mixed>> $rows */
    private function worksheetXml(array $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        foreach ($rows as $rowIndex => $row) {
            $excelRow = $rowIndex + 1;
            $xml .= '<row r="'.$excelRow.'">';
            foreach ($row as $columnIndex => $value) {
                $column = '';
                $number = $columnIndex + 1;
                while ($number > 0) {
                    $remainder = ($number - 1) % 26;
                    $column = chr(65 + $remainder).$column;
                    $number = intdiv($number - 1, 26);
                }
                $reference = $column.$excelRow;
                if (is_int($value) || is_float($value)) {
                    $xml .= '<c r="'.$reference.'"><v>'.$value.'</v></c>';
                } else {
                    $text = htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $xml .= '<c r="'.$reference.'" t="inlineStr"><is><t xml:space="preserve">'.$text.'</t></is></c>';
                }
            }
            $xml .= '</row>';
        }

        return $xml.'</sheetData></worksheet>';
    }
}
