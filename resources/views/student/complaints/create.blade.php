@extends('layouts.app')

@section('title', 'Tulis Keluhan — SAPA JIWA')

@section('content')
    <a href="{{ route('student.complaints.index') }}" class="text-sm font-medium text-teal-700 hover:underline">&larr; Kembali ke keluhan saya</a>

    <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">Tulis keluhan</h1>
    <p class="mt-1 text-sm text-slate-500">
        Keluhan hanya dapat dibaca Anda dan Guru BK. Setelah dikirim, isinya tidak dapat diubah atau dihapus.
    </p>

    <form method="POST" action="{{ route('student.complaints.store') }}" class="mt-6 space-y-6">
        @csrf

        <fieldset class="rounded-xl border border-slate-200 bg-white p-5">
            <legend class="px-1 text-sm font-semibold text-slate-900">Bagaimana perasaan Anda sekarang?</legend>
            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ($feelings as $value => $feeling)
                    <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm transition hover:bg-slate-50 has-[:checked]:border-teal-500 has-[:checked]:bg-teal-50">
                        <input type="radio" name="feeling" value="{{ $value }}" class="h-4 w-4 text-teal-600 focus:ring-teal-300"
                               @checked(old('feeling') === $value) required>
                        <span class="text-lg" aria-hidden="true">{{ $feeling['emoji'] }}</span>
                        <span class="font-medium text-slate-700">{{ $feeling['label'] }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <fieldset class="rounded-xl border border-slate-200 bg-white p-5">
            <legend class="px-1 text-sm font-semibold text-slate-900">Kategori keluhan</legend>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach ($categories as $value => $category)
                    <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-300 px-3 py-2.5 text-sm transition hover:bg-slate-50 has-[:checked]:border-teal-500 has-[:checked]:bg-teal-50">
                        <input type="radio" name="category" value="{{ $value }}" class="h-4 w-4 text-teal-600 focus:ring-teal-300"
                               @checked(old('category') === $value) required>
                        <span class="h-3 w-3 rounded-full" style="background-color: {{ $category['color'] }}"></span>
                        <span class="font-medium text-slate-700">{{ $category['label'] }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <label for="content" class="block text-sm font-semibold text-slate-900">Ceritakan keluhan Anda</label>
            <textarea id="content" name="content" rows="7" required maxlength="5000"
                      class="mt-3 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200"
                      placeholder="Tuliskan apa yang terjadi dan bagaimana perasaan Anda.">{{ old('content') }}</textarea>
            <p class="mt-1 text-xs text-slate-500">Maksimal 5.000 karakter.</p>
        </div>

        <div class="rounded-xl border border-rose-200 bg-rose-50 p-5">
            <label class="flex items-start gap-3 text-sm text-rose-900">
                <input type="checkbox" name="is_urgent" value="1" @checked(old('is_urgent'))
                       class="mt-0.5 h-4 w-4 rounded border-rose-300 text-rose-600 focus:ring-rose-300">
                <span>
                    <strong>Tandai sebagai prioritas.</strong>
                    Gunakan hanya untuk ancaman, kekerasan, perundungan, atau risiko menyakiti diri.
                    Ini bukan kategori keluhan, dan sistem tidak menjanjikan respons seketika.
                </span>
            </label>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit"
                    class="rounded-lg bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700">
                Kirim keluhan
            </button>
            <a href="{{ route('student.complaints.index') }}" class="text-sm font-medium text-slate-600 hover:underline">
                Batal
            </a>
        </div>
    </form>

    <p class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
        Jika Anda dalam bahaya saat ini, segera temui orang dewasa tepercaya atau petugas sekolah. SAPA JIWA bukan layanan darurat.
    </p>
@endsection
