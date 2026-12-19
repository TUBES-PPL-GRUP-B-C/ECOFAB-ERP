@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-page-header title="Edit Draft Eco-Passport">
        <x-slot:actions>
            <a href="{{ route('passport.show', $passport) }}" class="text-sm font-semibold text-brand-800 hover:underline">Kembali ke detail</a>
        </x-slot:actions>
    </x-page-header>

    <x-card title="Work Order / batch">
        @include('passport._work_order_search', ['searchAction' => route('passport.edit', $passport)])
        <form method="POST" action="{{ route('passport.update', $passport) }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="work_order_id" class="mb-1.5 block text-sm font-medium text-slate-700">Work Order selesai</label>
                <select id="work_order_id" name="work_order_id" required
                    class="block w-full rounded-lg border-slate-300 text-sm focus:border-brand-700 focus:ring-brand-700 sm:max-w-lg"
                    @error('work_order_id') aria-invalid="true" aria-describedby="work_order_id_error" @enderror>
                    <option value="">Pilih Work Order</option>
                    @foreach ($workOrders as $workOrder)
                        <option value="{{ $workOrder->id }}" @selected(in_array(old('work_order_id', $passport->work_order_id), [$workOrder->id, (string) $workOrder->id], true))>
                            {{ $workOrder->wo_number }} — {{ $workOrder->product_name }}
                        </option>
                    @endforeach
                </select>
                @error('work_order_id')
                    <p id="work_order_id_error" class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="rounded-lg bg-brand-800 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-900">Simpan perubahan</button>
        </form>
    </x-card>
</div>
@endsection
