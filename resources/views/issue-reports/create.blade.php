@extends($layout)

@section('title', 'Laporkan Kendala Aplikasi | SAPA JIWA')
@section('header_title', 'Laporkan Kendala Aplikasi')
@section('header_subtitle', 'Laporkan gangguan teknis agar dapat diperiksa dan diperbaiki.')

@php
    use App\Models\SystemAlert;

    $statusBadge = static fn (string $st): string => match ($st) {
        SystemAlert::STATUS_NEW => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200 dark:bg-rose-950/50 dark:text-rose-300',
        SystemAlert::STATUS_INVESTIGATING => 'bg-sky-50 text-sky-700 ring-1 ring-sky-200 dark:bg-sky-950/50 dark:text-sky-300',
        SystemAlert::STATUS_IN_PROGRESS => 'bg-amber-50 text-amber-800 ring-1 ring-amber-200 dark:bg-amber-950/50 dark:text-amber-300',
        SystemAlert::STATUS_RESOLVED => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300',
        default => 'bg-slate-100 text-slate-600 ring-1 ring-slate-200 dark:bg-[#27273A] dark:text-slate-300',
    };
@endphp

@section('content')
<div class="mx-auto max-w-6xl space-y-6">
    {{-- Header --}}
    <div class="rounded-3xl border border-purple-100/90 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <span class="inline-flex items-center rounded-full bg-[#EDE5FA] px-3 py-1 text-xs font-semibold text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200">
                    Dukungan Teknis Aplikasi
                </span>
                <h1 class="font-heading mt-2 text-xl font-bold text-slate-900 sm:text-2xl dark:text-white">
                    Laporkan Kendala Aplikasi
                </h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                    Mengalami pesan gagal terkirim, lampiran tidak dapat diunggah, halaman error, atau fitur tidak berjalan semestinya? Kirim laporan kendala di sini.
                </p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Formulir Laporan Manual --}}
        <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs lg:col-span-7 dark:border-slate-800 dark:bg-[#1C1C2A]">
            {{-- Identitas Otomatis --}}
            <div class="rounded-2xl border border-purple-100 bg-purple-50/70 p-4 text-xs text-purple-950 dark:border-purple-900/60 dark:bg-purple-950/30 dark:text-purple-100">
                <p class="font-semibold">Identitas Pelapor Tercatat Otomatis</p>
                <p class="mt-1 text-purple-900/90 dark:text-purple-200">
                    Pelapor: <strong>{{ $user->name }}</strong>
                    | Peran: <strong>{{ $user->roleLabel() }}</strong>
                    | Waktu: <strong>{{ now()->format('d/m/Y H:i') }}</strong>
                </p>
            </div>

            {{-- Pengingat Privasi --}}
            <div class="mt-4 rounded-2xl border border-amber-200 bg-amber-50/80 p-4 text-xs text-amber-950 dark:border-amber-800/60 dark:bg-amber-950/30 dark:text-amber-200">
                <p class="font-semibold">Catatan Privasi</p>
                <p class="mt-1">
                    Laporan ini dicatat sebagai kendala teknis aplikasi. <strong>Jangan menuliskan isi percakapan konseling, keluhan pribadi, atau kata sandi Anda di formulir ini.</strong>
                </p>
            </div>

            <form method="POST" action="{{ route('issue-reports.store') }}" class="mt-5 space-y-4">
                @csrf

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="report-category" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                            Kategori Kendala <span class="text-rose-600">*</span>
                        </label>
                        <select id="report-category"
                                name="category"
                                required
                                class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-purple-500/20 dark:border-slate-700 dark:bg-[#11111B] dark:text-white">
                            <option value="">Pilih kategori...</option>
                            @foreach ($categories as $key => $label)
                                <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('category')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="report-feature" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                            Halaman / Fitur Terdampak <span class="text-rose-600">*</span>
                        </label>
                        <select id="report-feature"
                                name="feature_name"
                                required
                                class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-purple-500/20 dark:border-slate-700 dark:bg-[#11111B] dark:text-white">
                            <option value="">Pilih halaman atau fitur...</option>
                            @foreach ($featureOptions as $option)
                                <option value="{{ $option }}" @selected(old('feature_name') === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                        @error('feature_name')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="report-impact" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                            Dampak Kendala <span class="text-rose-600">*</span>
                        </label>
                        <select id="report-impact"
                                name="impact"
                                required
                                class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-purple-500/20 dark:border-slate-700 dark:bg-[#11111B] dark:text-white">
                            <option value="low" @selected(old('impact') === 'low')>Ringan (fitur masih bisa digunakan)</option>
                            <option value="medium" @selected(old('impact', 'medium') === 'medium')>Sedang (sebagian fitur terkendala)</option>
                            <option value="high" @selected(old('impact') === 'high')>Tinggi (fungsi penting tidak dapat digunakan)</option>
                        </select>
                        @error('impact')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="report-page-url" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                            Alamat Halaman (Opsional)
                        </label>
                        <input id="report-page-url"
                               type="text"
                               name="page_url"
                               value="{{ old('page_url', $defaultPagePath) }}"
                               maxlength="200"
                               placeholder="/siswa/percakapan"
                               class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-mono text-xs text-slate-900 placeholder:text-slate-400 focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-purple-500/20 dark:border-slate-700 dark:bg-[#11111B] dark:text-white">
                        @error('page_url')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="report-title" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                        Judul / Ringkasan Masalah <span class="text-rose-600">*</span>
                    </label>
                    <input id="report-title"
                           type="text"
                           name="title"
                           value="{{ old('title') }}"
                           required
                           minlength="5"
                           maxlength="150"
                           placeholder="Contoh: Tombol kirim lampiran gambar tidak merespons"
                           class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-purple-500/20 dark:border-slate-700 dark:bg-[#11111B] dark:text-white">
                    @error('title')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="report-description" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                        Deskripsi Kendala <span class="text-rose-600">*</span>
                    </label>
                    <textarea id="report-description"
                              name="description"
                              rows="5"
                              required
                              minlength="10"
                              maxlength="2000"
                              placeholder="Ceritakan langkah apa yang sedang dilakukan saat kendala muncul dan pesan error yang terlihat di layar..."
                              class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-purple-500/20 dark:border-slate-700 dark:bg-[#11111B] dark:text-white">{{ old('description') }}</textarea>
                    @error('description')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-2">
                    <button type="submit"
                            class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-2xl bg-[#7C3AED] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#6D28D9] focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-400 sm:w-auto">
                        <span>Kirim Laporan Kendala</span>
                    </button>
                </div>
            </form>
        </section>

        {{-- Riwayat Laporan Pengguna Sendiri --}}
        <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs lg:col-span-5 dark:border-slate-800 dark:bg-[#1C1C2A]">
            <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">
                Riwayat Laporan Anda
            </h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Pantau status penanganan laporan kendala yang pernah Anda kirimkan.
            </p>

            <div class="mt-4 space-y-3">
                @forelse ($myReports as $report)
                    <article class="rounded-2xl border border-slate-100 bg-slate-50/70 p-4 text-xs dark:border-slate-800 dark:bg-[#11111B]">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-mono text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                                {{ $report->reference_code }}
                            </span>
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-semibold {{ $statusBadge($report->status) }}">
                                {{ $report->statusLabel() }}
                            </span>
                        </div>
                        <p class="mt-1.5 text-sm font-semibold text-slate-900 dark:text-white">{{ $report->title }}</p>
                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            {{ $report->categoryLabel() }} | {{ $report->feature_name }}
                        </p>
                        <p class="mt-1 font-mono text-[10px] text-slate-400">
                            Dikirim: {{ $report->created_at?->format('d/m/Y H:i') }}
                        </p>
                        @if ($report->resolution_notes)
                            <div class="mt-2.5 rounded-xl border border-emerald-200/80 bg-emerald-50/70 p-2.5 text-[11px] text-emerald-950 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-200">
                                <span class="font-semibold">Catatan Tindak Lanjut:</span>
                                <p class="mt-0.5">{{ $report->resolution_notes }}</p>
                            </div>
                        @endif
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-200 p-6 text-center text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400">
                        Anda belum pernah mengirimkan laporan kendala aplikasi.
                    </div>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
