@extends('layouts.app')

@section('title', 'Pratinjau Impor Roster | SAPA JIWA')
@section('topbar_title', 'Pratinjau Validasi Impor')

@section('content')
<div class="space-y-6" x-data="adminRosterPreviewPage" @keydown.escape.window="closeConfirm">
    <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
        <a href="{{ route('admin.dashboard') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Ringkasan Sistem</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('admin.rosters.index') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Roster Siswa</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('admin.rosters.import') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Impor Berkas</a>
        <span aria-hidden="true">/</span>
        <span class="font-semibold text-slate-800 dark:text-slate-200">Pratinjau</span>
    </nav>

    <section class="rounded-xl border border-slate-200/80 bg-white p-6 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="flex flex-col gap-4 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between dark:border-[#27273A]">
            <div>
                <h1 class="font-heading text-xl font-bold text-slate-900 dark:text-white">
                    Hasil Pemeriksaan: <span class="font-mono text-base">{{ $filename }}</span>
                </h1>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Total <strong>{{ $total }}</strong> baris diperiksa |
                    <span class="font-semibold text-emerald-700 dark:text-emerald-300">{{ count($valid) }} valid</span> |
                    <span class="font-semibold text-rose-700 dark:text-rose-300">{{ count($rowErrors) }} bermasalah</span>.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.rosters.import') }}"
                   class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-[#2D2D3F] dark:text-slate-300 dark:hover:bg-[#27273A]">
                    Unggah Berkas Lain
                </a>

                @if (count($valid) > 0)
                    <button type="button"
                            @click="openConfirm"
                            class="inline-flex min-h-[40px] items-center rounded-xl bg-[#7138D3] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#5B21B6]">
                        Konfirmasi &amp; Simpan {{ count($valid) }} Baris Valid
                    </button>
                @else
                    <button type="button"
                            disabled
                            class="inline-flex min-h-[40px] cursor-not-allowed items-center rounded-xl bg-slate-300 px-4 py-2 text-xs font-semibold text-slate-600 dark:bg-[#27273A] dark:text-slate-400">
                        Tidak Ada Baris Valid
                    </button>
                @endif
            </div>
        </div>

        @if (count($rowErrors) > 0)
            <div class="mt-5 rounded-lg border border-amber-200 bg-amber-50 p-4 text-xs dark:border-amber-800/60 dark:bg-amber-950/40" role="alert">
                <p class="font-semibold text-amber-900 dark:text-amber-200">
                    Baris bermasalah berikut tidak akan disimpan ke database:
                </p>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-amber-900 dark:text-amber-300">
                    @foreach ($rowErrors as $error)
                        <li>Baris {{ $error['row'] }}: {{ $error['message'] }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>

    <section class="overflow-hidden rounded-xl border border-slate-200/80 bg-white dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5 dark:border-[#27273A]">
            <h2 class="font-heading text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                Daftar Baris Valid yang Siap Disimpan
            </h2>
            <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                {{ count($valid) }} baris
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#14121F]/60 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3">Baris</th>
                        <th class="px-4 py-3">NIS</th>
                        <th class="px-4 py-3">Nama Resmi</th>
                        <th class="px-4 py-3">Kelas &amp; Tahun Ajaran</th>
                        <th class="px-5 py-3 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                    @forelse ($valid as $row)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-[#252538]/60">
                            <td class="px-5 py-3 font-mono text-slate-500 dark:text-slate-400">{{ $row['row'] }}</td>
                            <td class="px-4 py-3 font-mono font-semibold text-[#7138D3] dark:text-purple-300">{{ $row['nis'] }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900 dark:text-white">{{ $row['student_name'] }}</td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $row['class_label'] }}</td>
                            <td class="px-5 py-3 text-right">
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] text-slate-700 dark:bg-[#27273A] dark:text-slate-200">
                                    {{ $row['student_status'] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500 dark:text-slate-400">
                                Tidak ada baris valid pada berkas yang diunggah.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Modal Konfirmasi Simpan Impor Massal --}}
    @if (count($valid) > 0)
        <div x-show="confirmApply"
             x-cloak
             role="dialog"
             aria-modal="true"
             aria-labelledby="confirm-import-title"
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 p-4 backdrop-blur-xs">
            <div @click.away="closeConfirm"
                 class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-xl dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                <h2 id="confirm-import-title" class="font-heading text-lg font-bold text-slate-900 dark:text-white">
                    Konfirmasi Impor Massal Roster
                </h2>
                <p class="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                    Sebanyak <strong>{{ count($valid) }} baris valid</strong> dari berkas <code class="font-mono">{{ $filename }}</code> akan diterapkan ke database roster siswa.
                </p>
                <div class="mt-3 rounded-lg border border-slate-100 bg-slate-50 p-3 text-xs text-slate-600 dark:border-[#27273A] dark:bg-[#14121F] dark:text-slate-300">
                    Siswa berstatus <code class="font-mono">graduated</code> atau <code class="font-mono">inactive</code> yang sudah punya akun akan dinonaktifkan akses loginnya. Seluruh proses impor dicatat dalam Audit Log.
                </div>
                <div class="mt-5 flex items-center justify-end gap-2">
                    <button type="button"
                            @click="closeConfirm"
                            class="min-h-[40px] rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-[#2D2D3F] dark:text-slate-300">
                        Batal
                    </button>
                    <form method="POST" action="{{ route('admin.rosters.import.confirm') }}" @submit="startSubmit">
                        @csrf
                        <button type="submit"
                                :disabled="submitting"
                                class="min-h-[40px] rounded-xl bg-[#7138D3] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#5B21B6] disabled:opacity-60">
                            <span x-text="buttonLabel">Ya, Terapkan Impor</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
