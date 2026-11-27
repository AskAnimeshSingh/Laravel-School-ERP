<div data-global-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4" style="display:none">
    <div class="w-full max-w-md rounded-2xl bg-white p-5 shadow-xl">
        <h3 data-modal-title class="font-[family-name:var(--font-display)] text-lg text-slate-900">Confirm</h3>
        <p data-modal-body class="mt-2 text-sm text-slate-600">Are you sure?</p>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" data-modal-cancel class="erp-btn-secondary">Cancel</button>
            <button type="button" data-modal-confirm class="erp-btn bg-rose-600 text-white hover:bg-rose-700">Confirm</button>
        </div>
    </div>
</div>

<script>
    // Ensure flex display when opened via classList
    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.querySelector('[data-global-modal]');
        if (!modal) return;
        const originalRemove = modal.classList.remove.bind(modal.classList);
        const originalAdd = modal.classList.add.bind(modal.classList);
        modal.classList.remove = (...tokens) => {
            originalRemove(...tokens);
            if (tokens.includes('hidden')) modal.style.display = 'flex';
        };
        modal.classList.add = (...tokens) => {
            originalAdd(...tokens);
            if (tokens.includes('hidden')) modal.style.display = 'none';
        };
    });
</script>
