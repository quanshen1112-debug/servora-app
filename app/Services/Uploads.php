<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Saves chat files and refund evidence on the private disk (never public).
 * Files are served only through AttachmentController, which checks who is asking.
 */
class Uploads
{
    public const MAX_KB     = 2048;                              // 2 MB per file (fits the default PHP upload limit)
    public const MIMES      = 'jpg,jpeg,png,webp,pdf';
    public const IMAGE_EXTS = ['jpg', 'jpeg', 'png', 'webp'];

    /** Validation rules for one uploaded file. */
    public static function rules(): array
    {
        return ['file', 'mimes:' . self::MIMES, 'max:' . self::MAX_KB];
    }

    public static function messages(string $field): array
    {
        return [
            "{$field}.mimes"    => 'Only JPG, PNG, WEBP photos or PDF files can be uploaded.',
            "{$field}.max"      => 'Each file must be 2 MB or smaller.',
            "{$field}.uploaded" => 'The file could not be uploaded. It may be bigger than 2 MB.',
            "{$field}.file"     => 'The file could not be uploaded. It may be bigger than 2 MB.',
        ];
    }

    /** Stores the file and returns [path, original name]. */
    public static function store(UploadedFile $file, string $dir): array
    {
        $ext  = strtolower($file->extension() ?: $file->getClientOriginalExtension());
        $path = $file->storeAs($dir, Str::random(40) . '.' . $ext, 'local');

        $name = preg_replace('/[\x00-\x1F\x7F\/\\\\]+/u', '', (string) $file->getClientOriginalName());
        $name = mb_substr(trim($name) !== '' ? trim($name) : 'file.' . $ext, -120);

        return [$path, $name];
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('local')->delete($path);
        }
    }

    public static function isImage(string $path): bool
    {
        return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::IMAGE_EXTS, true);
    }

    public static function mimeFor(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png'         => 'image/png',
            'webp'        => 'image/webp',
            'pdf'         => 'application/pdf',
            default       => 'application/octet-stream',
        };
    }
}
