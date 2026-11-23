<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\StockMovement;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use SimpleXMLElement;
use ZipArchive;

class ProductSpreadsheetImporter
{
    private const HEADERS = [
        'nama' => 'name', 'sku' => 'sku', 'kategori' => 'category', 'barcode' => 'barcode',
        'deskripsi' => 'description', 'harga_beli' => 'purchase_price', 'harga_jual' => 'selling_price',
        'satuan' => 'unit', 'stok_awal' => 'initial_stock', 'stok_minimum' => 'minimum_stock',
    ];

    /** @return array{imported: int} */
    public function import(Business $business, int $userId, UploadedFile $file): array
    {
        $rows = $this->readRows($file);
        if (count($rows) < 2) {
            throw ValidationException::withMessages(['file' => 'File Excel belum memiliki baris produk.']);
        }

        $headers = array_map(fn (mixed $header): string => $this->normalizeHeader((string) $header), array_shift($rows));
        $positions = [];
        foreach ($headers as $index => $header) {
            if (isset(self::HEADERS[$header])) {
                $positions[self::HEADERS[$header]] = $index;
            }
        }
        foreach (['name', 'sku', 'category', 'purchase_price', 'selling_price'] as $required) {
            if (! array_key_exists($required, $positions)) {
                throw ValidationException::withMessages(['file' => 'Kolom wajib tidak ditemukan: '.$this->displayHeader($required).'. Gunakan template impor produk.']);
            }
        }

        $categories = Category::query()
            ->whereNull('business_id')
            ->get()
            ->keyBy(fn (Category $category): string => mb_strtolower(trim($category->name)));
        $prepared = [];
        $errors = [];
        $seenSkus = [];

        foreach ($rows as $offset => $row) {
            $line = $offset + 2;
            if (collect($row)->every(fn (mixed $value): bool => trim((string) $value) === '')) {
                continue;
            }

            $data = [];
            foreach ($positions as $field => $position) {
                $data[$field] = trim((string) ($row[$position] ?? ''));
            }
            $data['sku'] = strtoupper($data['sku'] ?? '');
            $data['name'] = $data['name'] ?? '';

            $validator = Validator::make($data, [
                'name' => ['required', 'string', 'max:150'], 'sku' => ['required', 'string', 'max:80'],
                'category' => ['required', 'string', 'max:150'], 'barcode' => ['nullable', 'string', 'max:100'],
                'description' => ['nullable', 'string'], 'purchase_price' => ['required', 'numeric', 'min:0'],
                'selling_price' => ['required', 'numeric', 'min:0'], 'unit' => ['nullable', 'string', 'max:30'],
                'initial_stock' => ['nullable', 'integer', 'min:0'], 'minimum_stock' => ['nullable', 'integer', 'min:0'],
            ]);
            if ($validator->fails()) {
                $errors[] = 'Baris '.$line.': '.$validator->errors()->first();

                continue;
            }
            $skuKey = mb_strtolower($data['sku']);
            if (isset($seenSkus[$skuKey]) || $business->products()->where('sku', $data['sku'])->exists()) {
                $errors[] = 'Baris '.$line.': SKU "'.$data['sku'].'" sudah digunakan.';

                continue;
            }
            $seenSkus[$skuKey] = true;
            $categoryKey = mb_strtolower(trim($data['category']));
            if (! $categories->has($categoryKey)) {
                $errors[] = 'Baris '.$line.': Kategori "'.$data['category'].'" tidak tersedia. Pilih kategori yang telah dibuat oleh Super Admin.';

                continue;
            }
            $prepared[] = [
                'category' => trim($data['category']), 'sku' => $data['sku'], 'barcode' => ($data['barcode'] ?? '') ?: null,
                'name' => $data['name'], 'description' => ($data['description'] ?? '') ?: null,
                'purchase_price' => $data['purchase_price'], 'selling_price' => $data['selling_price'],
                'unit' => ($data['unit'] ?? '') ?: 'pcs', 'initial_stock' => (int) ($data['initial_stock'] ?? 0),
                'minimum_stock' => (int) ($data['minimum_stock'] ?? 0),
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['file' => array_slice($errors, 0, 20)]);
        }
        if ($prepared === []) {
            throw ValidationException::withMessages(['file' => 'Tidak ada baris produk yang dapat diimpor.']);
        }

        DB::transaction(function () use ($business, $prepared, $userId, $categories): void {
            foreach ($prepared as $row) {
                $initialStock = $row['initial_stock'];
                $minimumStock = $row['minimum_stock'];
                $categoryKey = mb_strtolower(trim($row['category']));
                $category = $categories->get($categoryKey);
                $row['category_id'] = $category->id;
                unset($row['initial_stock'], $row['minimum_stock']);
                unset($row['category']);
                $product = $business->products()->create($row);
                $inventory = Inventory::create([
                    'product_id' => $product->id, 'business_id' => $business->id,
                    'stock' => $initialStock, 'minimum_stock' => $minimumStock,
                ]);
                if ($initialStock > 0) {
                    StockMovement::create([
                        'inventory_id' => $inventory->id, 'user_id' => $userId, 'type' => 'adjustment',
                        'quantity' => $initialStock, 'stock_before' => 0, 'stock_after' => $initialStock,
                        'notes' => 'Stok awal melalui impor Excel',
                    ]);
                }
            }
        });

        return ['imported' => count($prepared)];
    }

    /** @return array<int, array<int, string>> */
    private function readRows(UploadedFile $file): array
    {
        if (strtolower($file->getClientOriginalExtension()) === 'csv') {
            $handle = fopen($file->getRealPath(), 'rb');
            if (! $handle) {
                throw ValidationException::withMessages(['file' => 'File tidak dapat dibaca.']);
            }
            $rows = [];
            while (($row = fgetcsv($handle)) !== false) {
                $rows[] = array_map(fn (mixed $value): string => trim((string) $value), $row);
                if (count($rows) > 501) {
                    fclose($handle);
                    throw ValidationException::withMessages(['file' => 'Maksimal impor adalah 500 baris produk per file.']);
                }
            }
            fclose($handle);
            if (isset($rows[0][0])) {
                $rows[0][0] = preg_replace('/^\xEF\xBB\xBF/', '', $rows[0][0]) ?? $rows[0][0];
            }

            return $rows;
        }

        if (! class_exists(ZipArchive::class)) {
            throw ValidationException::withMessages(['file' => 'Server belum mendukung pembacaan .xlsx.']);
        }
        $archive = new ZipArchive;
        if ($archive->open($file->getRealPath()) !== true) {
            throw ValidationException::withMessages(['file' => 'File .xlsx tidak valid atau rusak.']);
        }
        try {
            $shared = $this->readSharedStrings($archive);
            $xml = $archive->getFromName('xl/worksheets/sheet1.xml');
            if ($xml === false) {
                throw ValidationException::withMessages(['file' => 'Sheet pertama tidak ditemukan.']);
            }
            $worksheet = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
            if (! $worksheet) {
                throw ValidationException::withMessages(['file' => 'Data worksheet tidak dapat dibaca.']);
            }
            $namespace = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
            $sheetData = $worksheet->children($namespace)->sheetData;
            $rows = [];
            foreach ($sheetData->children($namespace)->row as $xmlRow) {
                $values = [];
                foreach ($xmlRow->children($namespace)->c as $cell) {
                    $attributes = $cell->attributes();
                    $column = preg_replace('/\d+/', '', (string) ($attributes['r'] ?? 'A'));
                    $index = $this->columnIndex($column);
                    $type = (string) ($attributes['t'] ?? '');
                    $children = $cell->children($namespace);
                    $value = $type === 'inlineStr' ? $this->inlineStringValue($children->is) : (string) ($children->v ?? '');
                    if ($type === 's') {
                        $value = $shared[(int) $value] ?? '';
                    }
                    $values[$index] = trim($value);
                }
                if ($values !== []) {
                    ksort($values);
                    $rowValues = array_fill(0, max(array_keys($values)) + 1, '');
                    foreach ($values as $index => $value) {
                        $rowValues[$index] = $value;
                    }
                    $rows[] = $rowValues;
                }
                if (count($rows) > 501) {
                    throw ValidationException::withMessages(['file' => 'Maksimal impor adalah 500 baris produk per file.']);
                }
            }

            return $rows;
        } finally {
            $archive->close();
        }
    }

    /** @return array<int, string> */
    private function readSharedStrings(ZipArchive $archive): array
    {
        $xml = $archive->getFromName('xl/sharedStrings.xml');
        if ($xml === false) {
            return [];
        }
        $document = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        if (! $document) {
            return [];
        }
        $strings = [];
        foreach ($document->children('http://schemas.openxmlformats.org/spreadsheetml/2006/main')->si as $item) {
            $item->registerXPathNamespace('main', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $parts = [];
            foreach ($item->xpath('.//main:t') ?: [] as $text) {
                $parts[] = (string) $text;
            }
            $strings[] = implode('', $parts);
        }

        return $strings;
    }

    private function inlineStringValue(SimpleXMLElement $element): string
    {
        $element->registerXPathNamespace('main', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $parts = [];
        foreach ($element->xpath('.//main:t') ?: [] as $text) {
            $parts[] = (string) $text;
        }

        return implode('', $parts);
    }

    private function columnIndex(string $column): int
    {
        $index = 0;
        foreach (str_split(strtoupper($column)) as $letter) {
            $index = ($index * 26) + ord($letter) - 64;
        }

        return max(0, $index - 1);
    }

    private function normalizeHeader(string $header): string
    {
        $header = mb_strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? $header));
        $header = str_replace([' ', '-'], '_', $header);

        return match ($header) {
            'nama_produk' => 'nama', 'kategori_produk' => 'kategori', 'harga_beli_rp' => 'harga_beli',
            'harga_jual_rp' => 'harga_jual', 'stok' => 'stok_awal', 'minimum_stok' => 'stok_minimum',
            default => $header,
        };
    }

    private function displayHeader(string $header): string
    {
        return match ($header) {
            'name' => 'Nama', 'sku' => 'SKU', 'category' => 'Kategori',
            'purchase_price' => 'Harga Beli', 'selling_price' => 'Harga Jual', default => $header,
        };
    }
}
