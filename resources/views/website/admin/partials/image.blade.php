<div>
    <label for="f-{{ $name }}" class="mb-1 block text-sm font-medium">{{ $label }}</label>
    <input id="f-{{ $name }}" type="file" name="{{ $name }}" accept="image/jpeg,image/png,image/webp" class="erp-input">
    @if ($path)
        <div class="mt-2 flex flex-wrap items-center gap-3">
            <img src="{{ asset($path) }}" alt="" class="h-20 max-w-full rounded-lg border bg-slate-100 object-contain">
            <label class="flex items-center gap-2 text-sm text-rose-700"><input type="checkbox" name="remove_{{ $name }}" value="1"> Remove</label>
        </div>
    @endif
    <p class="mt-1 text-xs text-slate-500">JPG, PNG or WebP. Server upload limit: {{ ini_get('upload_max_filesize') }}.</p>
</div>
