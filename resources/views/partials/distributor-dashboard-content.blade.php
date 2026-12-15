@php
    $formatNumber = fn (int $value): string => number_format($value, 0, ',', '.');
    $titleOrDash = fn (?string $value): string => filled($value)
        ? \Illuminate\Support\Str::title($value)
        : '—';
@endphp

<div class="min-w-0">
    <x-ui.flash-messages />

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="flex h-28 flex-col justify-center rounded-xl bg-[#018F98] px-6 py-2.5 text-white shadow-sm sm:col-span-2 sm:px-8">
            <p class="text-[11px] font-semibold uppercase tracking-widest text-[#E6F7F8]">
                Periode {{ $summary['month_label'] }}
            </p>
            <h2 class="mt-1 text-xl font-semibold sm:text-2xl">
                {{ $distributor->name }}
            </h2>
            <p class="mt-1 max-w-3xl text-sm text-[#E6F7F8]">
                Pastikan setiap penyaluran Minyakita tercatat sesuai toko penerima.
            </p>
        </div>

        <div class="flex h-28 flex-col justify-center gap-1 rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-[11px] font-semibold uppercase tracking-widest text-slate-500">Total Laporan</p>
            <p class="text-4xl font-bold text-[#018F98]">{{ $formatNumber($summary['reports']) }}</p>
        </div>

        <div class="flex h-28 flex-col justify-center gap-1 rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-[11px] font-semibold uppercase tracking-widest text-slate-500">Jumlah Penyaluran</p>
            <p class="text-4xl font-bold text-[#018F98]">{{ $formatNumber($summary['cartons']) }}</p>
            <p class="text-xs text-slate-500">{{ $formatNumber($summary['liters']) }} liter</p>
        </div>
    </div>

    <div class="mt-4 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="px-5 pt-5">
            <h3 class="text-lg font-semibold text-slate-900">Laporan Penyaluran</h3>
        </div>

        <form
            method="GET"
            action="{{ route('distributor.dashboard') }}"
            class="mt-4 flex flex-col gap-3 px-5 lg:flex-row lg:items-center"
        >
            <div class="relative min-w-0 flex-1">
                <x-heroicon-o-magnifying-glass class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                <input
                    type="search"
                    name="q"
                    value="{{ $filters['search'] }}"
                    placeholder="Cari nama toko..."
                    class="w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#018F98] focus:outline-none focus:ring-2 focus:ring-[#018F98]/30"
                >
            </div>

            <div class="relative shrink-0">
                <label for="filter-month" class="sr-only">Bulan</label>
                <select
                    id="filter-month"
                    name="month"
                    class="w-full cursor-pointer appearance-none rounded-lg border border-slate-300 bg-white py-2.5 pl-3.5 pr-11 text-sm text-slate-800 focus:border-[#018F98] focus:outline-none focus:ring-2 focus:ring-[#018F98]/30"
                >
                    @foreach ($months as $option)
                        <option value="{{ $option['value'] }}" @selected($filters['month'] === $option['value'])>
                            {{ $option['label'] }}
                        </option>
                    @endforeach
                </select>
                <x-heroicon-o-chevron-down class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            </div>

            <button
                type="submit"
                class="shrink-0 cursor-pointer rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-[#018F98] hover:bg-[#018F98] hover:text-white active:border-[#018F98] active:bg-[#018F98] active:text-white focus:outline-none focus:ring-2 focus:ring-[#018F98]/30"
            >
                Terapkan Filter
            </button>
        </form>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[72rem] table-fixed divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-200 text-[11px] uppercase tracking-widest text-slate-700">
                    <tr>
                        <th scope="col" class="w-[5%] px-3 py-3 text-center align-middle font-semibold">NO</th>
                        <th scope="col" class="w-[14%] px-5 py-3 align-middle font-semibold">Tanggal Penyaluran</th>
                        <th scope="col" class="w-[17%] px-5 py-3 align-middle font-semibold">Nama Toko</th>
                        <th scope="col" class="w-[14%] px-5 py-3 text-center align-middle font-semibold">Jumlah Disalurkan (Karton)</th>
                        <th scope="col" class="w-[9%] px-5 py-3 text-center align-middle font-semibold">Kemasan</th>
                        <th scope="col" class="w-[10%] px-5 py-3 text-center align-middle font-semibold">Total Liter</th>
                        <th scope="col" class="w-[21%] px-5 py-3 align-middle font-semibold">Alamat</th>
                        <th scope="col" class="w-[10%] px-5 py-3 text-center align-middle font-semibold">Nomor NIB</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($reports as $report)
                        <tr>
                            <td class="whitespace-nowrap px-3 py-4 text-center align-middle font-mono text-xs text-slate-500">
                                {{ $loop->iteration }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 align-middle text-slate-600">
                                {{ $report->distribution_date->format('d/m/Y') }}
                            </td>
                            <td class="break-words px-5 py-4 align-middle text-slate-900">
                                {{ $titleOrDash($report->store?->name) }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-center align-middle text-slate-700">
                                {{ $formatNumber($report->cartons) }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-center align-middle text-slate-700">
                                {{ $report->package_size?->value ?? 'Belum tercatat' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-center align-middle text-slate-700">
                                {{ $formatNumber($report->total_liters) }} L
                            </td>
                            <td class="break-words px-5 py-4 align-middle text-slate-700">
                                {{ $titleOrDash($report->store?->alamat_lengkap) }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-center align-middle text-slate-600">
                                {{ $report->store?->nib ?: '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-8 text-center text-sm text-slate-500">
                                Belum ada laporan penyaluran pada periode ini
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($reports->isNotEmpty())
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-5 py-3">
                <p class="text-xs text-slate-500">
                    Menampilkan {{ $formatNumber($reports->count()) }} dari {{ $formatNumber($reports->total()) }} laporan
                </p>

                @if ($reports->hasPages())
                    {{ $reports->links() }}
                @endif
            </div>
        @endif
    </div>
</div>
