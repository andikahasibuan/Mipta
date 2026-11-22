@props([
    'edit' => null,
    'delete' => null,
    'confirm' => 'Yakin ingin menghapus data ini?',
    'confirmTitle' => 'Konfirmasi Penghapusan',
])

<details data-row-actions class="relative inline-block text-left">
    <summary
        aria-label="Aksi"
        title="Aksi"
        class="flex h-9 w-9 cursor-pointer list-none items-center justify-center rounded-lg bg-white text-slate-600 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#018F98]/50 [&::-webkit-details-marker]:hidden"
    >
        <x-heroicon-o-ellipsis-vertical class="h-5 w-5" />
    </summary>

    <div
        data-row-actions-menu
        class="absolute right-0 top-full z-[70] mt-1 w-40 overflow-hidden rounded-lg border border-slate-200 bg-white py-1 text-left shadow-lg"
    >
        @if ($edit)
            <a
                href="{{ $edit }}"
                aria-label="Edit"
                title="Edit"
                class="flex items-center gap-2 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
            >
                <x-heroicon-o-pencil-square class="h-4 w-4 text-[#018F98]" />
                Edit
            </a>
        @endif

        @if ($delete)
            <form
                method="POST"
                action="{{ $delete }}"
                data-confirm-form
                data-confirm-title="{{ $confirmTitle }}"
                data-confirm-message="{{ $confirm }}"
            >
                @csrf
                @method('DELETE')

                <button
                    type="submit"
                    aria-label="Hapus"
                    title="Hapus"
                    class="flex w-full cursor-pointer items-center gap-2 px-3 py-2 text-left text-sm font-medium text-red-600 transition hover:bg-red-50"
                >
                    <x-heroicon-o-trash class="h-4 w-4" />
                    Hapus
                </button>
            </form>
        @endif
    </div>
</details>
