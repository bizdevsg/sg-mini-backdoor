<form action="{{ $action }}" method="POST" class="inline">
    @csrf
    @method('DELETE')
    <button type="submit" data-confirm-submit data-confirm-intent="delete" data-confirm-title="{{ $title }}"
        data-confirm-message="{{ $message }}" data-confirm-action-label="Ya, hapus"
        class="inline-flex items-center gap-1.5 rounded-lg border border-red-400/25 bg-red-500/8 px-3 py-1.5 text-xs font-medium text-red-700/80 hover:border-red-400/40 hover:bg-red-500/16 hover:text-red-800">
        <i class="fa-solid fa-trash text-[10px]"></i>
        Hapus
    </button>
</form>
