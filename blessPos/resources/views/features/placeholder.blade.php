<x-app-layout>
    <x-slot name="header"><div><p class="text-xs text-slate-500">Fitur Tambahan Bless POS</p><h1 class="text-xl font-black text-slate-900">{{ $title }}</h1></div></x-slot>
    <div class="grid gap-4 sm:grid-cols-3">@foreach($stats as [$label, $value])<div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs text-slate-500">{{ $label }}</p><p class="mt-2 text-2xl font-black text-violet-800">{{ $value }}</p></div>@endforeach</div>
    <div class="mt-5 rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center shadow-sm">
        <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-slate-100 text-xl font-black text-slate-400">—</span>
        <h2 class="mt-4 text-lg font-black text-slate-700">{{ $title }}</h2>
        <p class="mx-auto mt-2 max-w-lg text-sm text-slate-500">{{ $description }}</p>
        <p class="mt-5 text-xs font-semibold text-slate-400">Belum ada data {{ strtolower($title) }}.</p>
    </div>
</x-app-layout>
