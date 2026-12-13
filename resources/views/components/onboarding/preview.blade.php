@props([
    'label' => 'SAPA JIWA',
])

{{-- Bingkai pratinjau halaman untuk panduan visual. Aman untuk CSP: hanya HTML + Tailwind. --}}
<div class="overflow-hidden rounded-2xl border border-purple-200/80 bg-white shadow-sm dark:border-purple-900/50 dark:bg-[#151022]">
    <div class="flex items-center gap-1.5 border-b border-purple-100 bg-[#faf7ff] px-3 py-2 dark:border-purple-900/40 dark:bg-[#1c1530]">
        <span class="h-2 w-2 rounded-full bg-rose-300 dark:bg-rose-400/80" aria-hidden="true"></span>
        <span class="h-2 w-2 rounded-full bg-amber-300 dark:bg-amber-400/80" aria-hidden="true"></span>
        <span class="h-2 w-2 rounded-full bg-emerald-300 dark:bg-emerald-400/80" aria-hidden="true"></span>
        <span class="ml-1.5 truncate rounded-md bg-white px-2 py-0.5 text-[9px] font-semibold text-slate-400 ring-1 ring-purple-100 dark:bg-[#241b3a] dark:text-slate-400 dark:ring-purple-900/50">
            {{ $label }}
        </span>
    </div>

    <div class="p-2.5 sm:p-3">
        {{ $slot }}
    </div>
</div>
