<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PublicUploadService
{
    /**
     * Store an upload under public/uploads and return the public-relative path.
     *
     * @param  list<string>  $allowedMimes
     */
    public function store(
        UploadedFile $file,
        string $directory,
        array $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'],
        int $maxKb = 5120,
    ): string {
        if ($file->getSize() > $maxKb * 1024) {
            throw ValidationException::withMessages(['file' => "File exceeds {$maxKb} KB limit."]);
        }

        $mime = $file->getMimeType() ?: '';

        if (! in_array($mime, $allowedMimes, true)) {
            throw ValidationException::withMessages(['file' => 'Only JPG, PNG, WEBP or PDF files are allowed.']);
        }

        $directory = trim(str_replace(['..', '\\'], ['', '/'], $directory), '/');
        $absoluteDir = public_path('uploads/'.$directory);

        File::ensureDirectoryExists($absoluteDir);

        // Derived from the file contents, never from the client's file name.
        $extension = $file->guessExtension() ?: 'bin';
        $filename = Str::uuid()->toString().'.'.$extension;
        $file->move($absoluteDir, $filename);

        return 'uploads/'.$directory.'/'.$filename;
    }

    public function delete(?string $relativePath): void
    {
        if (! $relativePath || ! str_starts_with($relativePath, 'uploads/')) {
            return;
        }

        $absolute = public_path($relativePath);

        if (is_file($absolute)) {
            File::delete($absolute);
        }
    }
}
