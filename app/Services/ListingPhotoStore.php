<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ListingPhotoStore
{
    public function store(UploadedFile $upload): array
    {
        $image = @imagecreatefromstring($upload->getContent());
        if ($image === false) {
            throw ValidationException::withMessages(['photos' => 'Une photo ne peut pas être décodée.']);
        }

        $reference = (string) Str::ulid();
        $paths = [];
        try {
            foreach (['display' => 1440, 'thumb' => 440] as $version => $edge) {
                $ratio = min(1, $edge / max(imagesx($image), imagesy($image)));
                $output = imagescale($image, max(1, (int) round(imagesx($image) * $ratio)), max(1, (int) round(imagesy($image) * $ratio)));
                if ($output === false) {
                    throw new RuntimeException('Photo resize failed.');
                }

                ob_start();
                try {
                    $encoded = imagewebp($output, null, 82);
                    $contents = ob_get_contents();
                } finally {
                    ob_end_clean();
                }

                $path = "listing-images/{$reference}-{$version}.webp";
                $paths[] = $path;
                if (! $encoded || $contents === false || $contents === '' || ! Storage::disk('local')->put($path, $contents)) {
                    throw new RuntimeException('Photo storage failed.');
                }
            }
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($paths);
            throw $exception;
        }

        return ['reference' => $reference, 'path' => $paths[0]];
    }

    public function thumbnail(string $path): string
    {
        return str_replace('-display.webp', '-thumb.webp', $path);
    }

    public function delete(string $path): void
    {
        Storage::disk('local')->delete([$path, $this->thumbnail($path)]);
    }
}
