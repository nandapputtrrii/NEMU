@extends('layouts.app')

@section('title', 'Edit Laporan')
@section('meta_description', 'Perbarui detail laporan barang di NEMU agar informasi yang ditampilkan tetap akurat.')
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="section">
        <p class="eyebrow">Kelola laporan · Edit</p>
        <h1>Edit Laporan Barang</h1>
        <p class="hero-copy" style="margin-left: 0">Perbarui informasi laporan di bawah ini.</p>
        <div class="panel form-panel" style="margin-top: 24px">
            <div class="notice error-notice" id="barangApiError" role="alert" hidden></div>
            <form action="{{ route('laporan.update', $barang) }}" method="POST" enctype="multipart/form-data"
                  data-api-form data-api-mode="update" data-api-url="{{ url('/api/items/'.$barang->id) }}"
                  data-api-token="{{ $apiToken }}" data-api-nim="{{ auth()->user()->nim }}"
                  data-return-url="{{ route('laporan.index') }}">
                @csrf
                @method('PUT')
                @include('barangs._form', ['submitLabel' => 'Simpan perubahan'])
            </form>
        </div>
    </section>
    <script src="{{ asset('assets/report-api.js') }}" defer></script>
@endsection
