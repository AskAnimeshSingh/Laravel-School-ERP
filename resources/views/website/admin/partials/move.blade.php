{{-- Up and down arrows. --}}
<form method="POST" action="{{ $action }}" class="flex gap-1">
    @csrf
    <button name="direction" value="up" class="cms-icon" aria-label="Move {{ $label }} up" @disabled($first)>↑</button>
    <button name="direction" value="down" class="cms-icon" aria-label="Move {{ $label }} down" @disabled($last)>↓</button>
</form>
