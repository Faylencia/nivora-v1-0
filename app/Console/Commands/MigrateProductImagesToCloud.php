<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Signature('products:migrate-images-to-cloud')]
#[Description('Copy existing local product photos to the configured S3-compatible product media disk.')]
class MigrateProductImagesToCloud extends Command
{
    public function handle(): int
    {
        if (config('filesystems.disks.product_media.driver') !== 's3') {
            $this->error('Set PRODUCT_MEDIA_DRIVER=s3 and configure the bucket before running this command.');

            return self::FAILURE;
        }

        $migrated = 0;
        $failed = 0;
        Product::query()
            ->whereNotNull('image')
            ->where(function ($query): void {
                $query->whereNull('image_disk')->orWhere('image_disk', '!=', 'product_media');
            })
            ->orderBy('id')
            ->chunkById(100, function ($products) use (&$migrated, &$failed): void {
                foreach ($products as $product) {
                    if (Str::startsWith($product->image, ['http://', 'https://', '/'])) {
                        continue;
                    }

                    if (($product->image_disk ?: 'public') !== 'public'
                        || ! Storage::disk('public')->exists($product->image)) {
                        $this->warn('Foto produk '.$product->id.' tidak ditemukan di disk lokal; dilewati.');
                        $failed++;

                        continue;
                    }

                    $stream = Storage::disk('public')->readStream($product->image);
                    if (! is_resource($stream)) {
                        $this->warn('Foto produk '.$product->id.' tidak dapat dibaca; dilewati.');
                        $failed++;

                        continue;
                    }

                    try {
                        $stored = Storage::disk('product_media')->put($product->image, $stream, ['visibility' => 'public']);
                    } finally {
                        fclose($stream);
                    }

                    if (! $stored) {
                        $this->warn('Foto produk '.$product->id.' gagal diunggah; dilewati.');
                        $failed++;

                        continue;
                    }

                    $product->forceFill(['image_disk' => 'product_media'])->save();
                    $migrated++;
                }
            });

        $this->info($migrated.' foto produk berhasil disalin ke storage bersama.');
        if ($failed > 0) {
            $this->warn($failed.' foto tidak berhasil dipindahkan; file lokal asli tetap dipertahankan.');
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
