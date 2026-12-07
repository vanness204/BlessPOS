<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm text-slate-500">Administrasi Bless POS</p>
            <h1 class="text-2xl font-black text-slate-900">Paket Langganan</h1>
        </div>
    </x-slot>

    @if($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-inside list-disc">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-black text-slate-900">Tambah Paket</h2>
        <form method="POST" action="{{ route('subscription-plans.store') }}" class="mt-5 grid gap-4 md:grid-cols-2">
            @csrf
            <label class="text-sm font-semibold text-slate-700">
                Nama paket
                <input name="name" required maxlength="150" value="{{ old('name') }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
            </label>
            <label class="text-sm font-semibold text-slate-700">
                Harga (Rp)
                <input name="price" type="number" min="0" step="1" required value="{{ old('price') }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
            </label>
            <label class="text-sm font-semibold text-slate-700">
                Periode tagihan
                <select name="billing_period" required class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                    <option value="monthly">Bulanan</option>
                    <option value="yearly">Tahunan</option>
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700">
                Deskripsi
                <input name="description" maxlength="2000" value="{{ old('description') }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
            </label>
            <label class="text-sm font-semibold text-slate-700 md:col-span-2">
                Fitur (satu fitur per baris)
                <textarea name="features" rows="4" class="mt-1 w-full rounded-lg border-slate-300 text-sm">{{ old('features') }}</textarea>
            </label>
            <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-violet-700">
                Tampilkan sebagai paket aktif
            </label>
            <div class="md:col-span-2">
                <button class="rounded-lg bg-violet-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-violet-800">Simpan Paket</button>
            </div>
        </form>
    </section>

    <section class="space-y-4">
        @forelse($plans as $plan)
            <form method="POST" action="{{ route('subscription-plans.update', $plan) }}" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                @csrf
                @method('PUT')
                <div class="grid gap-4 md:grid-cols-2">
                    <label class="text-sm font-semibold text-slate-700">
                        Nama paket
                        <input name="name" required maxlength="150" value="{{ $plan->name }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                    </label>
                    <label class="text-sm font-semibold text-slate-700">
                        Harga (Rp)
                        <input name="price" type="number" min="0" step="1" required value="{{ $plan->price }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                    </label>
                    <label class="text-sm font-semibold text-slate-700">
                        Periode tagihan
                        <select name="billing_period" required class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                            <option value="monthly" @selected($plan->billing_period === 'monthly')>Bulanan</option>
                            <option value="yearly" @selected($plan->billing_period === 'yearly')>Tahunan</option>
                        </select>
                    </label>
                    <label class="text-sm font-semibold text-slate-700">
                        Deskripsi
                        <input name="description" maxlength="2000" value="{{ $plan->description }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                    </label>
                    <label class="text-sm font-semibold text-slate-700 md:col-span-2">
                        Fitur (satu fitur per baris)
                        <textarea name="features" rows="4" class="mt-1 w-full rounded-lg border-slate-300 text-sm">{{ implode("\n", $plan->features ?? []) }}</textarea>
                    </label>
                    <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                        <input type="checkbox" name="is_active" value="1" @checked($plan->is_active) class="rounded border-slate-300 text-violet-700">
                        Tampilkan sebagai paket aktif
                    </label>
                    <div class="md:col-span-2">
                        <button class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-bold text-white hover:bg-slate-700">Simpan Perubahan</button>
                    </div>
                </div>
            </form>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-6 text-sm text-slate-500">
                Belum ada paket langganan.
            </div>
        @endforelse
    </section>

    <div class="mt-5">{{ $plans->links() }}</div>
</x-app-layout>
