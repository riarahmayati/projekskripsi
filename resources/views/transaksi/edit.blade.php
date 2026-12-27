@extends('layouts.app')

@section('title', 'Ubah Transaksi Penebusan')

@section('content')
    @php
        $kuota = $transaksi->kuotaResmi;
    @endphp

    <div class="mb-4 max-w-3xl rounded-lg border border-stone-200 bg-white px-5 py-4 text-sm">
        <p class="font-semibold">{{ $kuota->petani->nama }}</p>
        <p class="text-stone-600">{{ $kuota->label() }} · kuota {{ $kuota->jumlah_kg }} kg · sisa {{ $kuota->sisaKuota() }} kg</p>
    </div>

    <form method="POST" action="{{ route('transaksi.update', $transaksi) }}" class="max-w-3xl space-y-5 rounded-lg border border-stone-200 bg-white p-5">
        @csrf
        @method('PUT')

        @include('transaksi._form')

        <div class="flex gap-2">
            <button type="submit" class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Simpan</button>
            <a href="{{ route('transaksi.index', ['petani_id' => $kuota->petani_id]) }}" class="rounded-md border border-stone-300 px-4 py-2 text-sm hover:bg-stone-50">Batal</a>
        </div>
    </form>
@endsection