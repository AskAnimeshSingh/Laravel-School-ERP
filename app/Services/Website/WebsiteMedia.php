<?php

namespace App\Services\Website;

use App\Services\PublicUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class WebsiteMedia
{
    public const IMAGE_RULES = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];

    public function __construct(private PublicUploadService $uploads) {}

    public function store(UploadedFile $file, string $folder): string
    {
        return $this->uploads->store(
            $file,
            'website/'.$folder,
            ['image/jpeg', 'image/png', 'image/webp', 'application/pdf', 'video/mp4'],
            51200,
        );
    }

    /**
     * Apply an upload or "remove" checkbox for one file field and return the new path.
     */
    public function replace(Request $request, string $field, ?string $current, string $folder): ?string
    {
        if ($request->hasFile($field)) {
            $path = $this->store($request->file($field), $folder);
            $this->delete($current);

            return $path;
        }

        if ($request->boolean('remove_'.$field)) {
            $this->delete($current);

            return null;
        }

        return $current;
    }

    /**
     * Delete a CMS upload. The bundled brand and sample files are kept,
     * because several records can point to the same one.
     */
    public function delete(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/website/') && ! str_starts_with($path, 'uploads/website/brand/') && ! str_starts_with($path, 'uploads/website/demo/')) {
            $this->uploads->delete($path);
        }
    }
}
