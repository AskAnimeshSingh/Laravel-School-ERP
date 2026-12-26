<details class="cms-panel" data-entry @if ($open) open @endif>
    <summary>
        <span class="min-w-0 flex-1 truncate">{{ $item['title'] ?? 'New entry' }}</span>
        <button type="button" class="cms-icon" data-entry-up aria-label="Move up">↑</button>
        <button type="button" class="cms-icon" data-entry-down aria-label="Move down">↓</button>
    </summary>
    <div class="space-y-3 p-4 pt-0">
        <label class="block text-sm">{{ $titleLabel }}<input name="items[{{ $i }}][title]" value="{{ old("items.$i.title", $item['title'] ?? '') }}" class="erp-input"></label>
        <label class="block text-sm">{{ $textLabel }}<textarea name="items[{{ $i }}][text]" rows="2" class="erp-input">{{ old("items.$i.text", $item['text'] ?? '') }}</textarea></label>
        @if ($section->type === 'slider')
            <div class="grid gap-3 md:grid-cols-2">
                <label class="block text-sm">Button text<input name="items[{{ $i }}][link_label]" value="{{ old("items.$i.link_label", $item['link_label'] ?? '') }}" class="erp-input"></label>
                <label class="block text-sm">Button link (e.g. admissions)<input name="items[{{ $i }}][link_url]" value="{{ old("items.$i.link_url", $item['link_url'] ?? '') }}" class="erp-input"></label>
            </div>
        @endif
        @if (in_array($section->type, ['cards', 'slider'], true))
            <label class="block text-sm">Picture<input type="file" name="items[{{ $i }}][image]" accept="image/jpeg,image/png,image/webp" class="erp-input"></label>
            @if (! empty($item['image']))
                <div class="flex flex-wrap items-center gap-3">
                    <img src="{{ asset($item['image']) }}" alt="" class="h-16 rounded-lg border">
                    <label class="flex items-center gap-2 text-sm text-rose-700"><input type="checkbox" name="items[{{ $i }}][remove_image]" value="1"> Remove picture</label>
                </div>
            @endif
        @endif
        <label class="flex items-center gap-2 text-sm text-rose-700"><input type="checkbox" name="items[{{ $i }}][delete]" value="1"> Delete this entry when I save</label>
    </div>
</details>
