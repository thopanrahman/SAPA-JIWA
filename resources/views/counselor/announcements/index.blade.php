@extends('layouts.bk-dashboard')

@section('title', 'Pengumuman — SAPA JIWA')
@section('header_title', 'Pengumuman')
@section('header_subtitle', 'Pengumuman yang Anda buat untuk siswa. Diterbitkan atau disimpan sebagai draf.')

@section('content')
    <div class="space-y-5">
        {{-- Baris aksi --}}
        <section class="flex flex-wrap items-center justify-between gap-4 rounded-[1.75rem] border border-purple-100 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/70 dark:text-purple-300">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.388.07-.765.17-1.13.3-.28.1-.53.25-.75.44l-2.02 1.76a.75.75 0 01-1.24-.56V6.22a.75.75 0 011.24-.56l2.02 1.76c.22.19.47.34.75.44.365.13.742.23 1.13.3m0 7.68v-7.68m0 7.68c1.39-.24 2.72-.75 3.91-1.48a12.008 12.008 0 005.25-6.36.75.75 0 00-.7-.98h-8.46m0 8.82V7.02m0 8.82c0 2.21-1.79 4-4 4s-4-1.79-4-4" />
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-extrabold tracking-tight text-slate-900 font-heading dark:text-white">Daftar Pengumuman</h2>
                        <span class="rounded-full bg-[#EDE5FA] px-2.5 py-0.5 text-[11px] font-bold text-[#7C3AED] dark:bg-purple-950/70 dark:text-purple-300">
                            {{ $announcements->total() }} pengumuman
                        </span>
                    </div>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        Hanya pengumuman yang berstatus terbit yang ditampilkan di portal siswa.
                    </p>
                </div>
            </div>

            <a href="{{ route('counselor.announcements.create') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-[#7C3AED] px-4 py-2.5 text-xs font-bold text-white shadow-sm shadow-purple-900/20 transition hover:bg-[#6D28D9]">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Buat pengumuman</span>
            </a>
        </section>

        {{-- Tabel pengumuman --}}
        <section class="overflow-hidden rounded-[1.75rem] border border-purple-100 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[580px] text-left text-xs">
                    <thead>
                        <tr class="rounded-xl bg-[#F7F4FC] text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:bg-[#11111B] dark:text-slate-400">
                            <th class="rounded-l-xl px-4 py-3">Judul</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Dibuat</th>
                            <th class="rounded-r-xl px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        @forelse ($announcements as $announcement)
                            <tr class="transition-colors hover:bg-[#F7F4FC]/70 dark:hover:bg-white/[0.02]">
                                <td class="px-4 py-3.5 font-bold text-slate-900 dark:text-white">{{ $announcement->title }}</td>
                                <td class="px-4 py-3.5">
                                    @if ($announcement->published_at)
                                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:ring-emerald-900">
                                            Terbit {{ $announcement->published_at->format('d/m/Y H:i') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600 ring-1 ring-slate-200 dark:bg-[#11111B] dark:text-slate-300 dark:ring-slate-700">
                                            Draf
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300">{{ $announcement->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3.5">
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        <a href="{{ route('counselor.announcements.edit', $announcement) }}"
                                           class="inline-flex items-center rounded-xl border border-purple-200 bg-white px-3 py-1.5 text-[11px] font-bold text-[#7C3AED] transition hover:bg-purple-50 dark:border-purple-800/60 dark:bg-[#11111B] dark:text-purple-300 dark:hover:bg-purple-950/40">
                                            Ubah
                                        </a>
                                        <form method="POST" action="{{ route('counselor.announcements.destroy', $announcement) }}"
                                              data-confirm="Hapus pengumuman ini?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="inline-flex items-center rounded-xl border border-rose-200 bg-rose-50/70 px-3 py-1.5 text-[11px] font-bold text-rose-700 transition hover:bg-rose-100 dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-300">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                                    Belum ada pengumuman.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @if ($announcements->hasPages())
            <div>{{ $announcements->links() }}</div>
        @endif
    </div>
@endsection
