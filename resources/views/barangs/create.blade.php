@extends('layouts.app')

@section('title', 'Buat Laporan')

@section('content')
    <section class="section">
        <div class="page-heading">
            <p class="eyebrow">Lapor barang {{ strtolower($status) }}</p>
            <h1>{{ $status === 'Hilang' ? 'Apa yang hilang?' : 'Apa yang kamu temukan?' }}</h1>
            <p class="hero-copy" style="margin-left: 0">Isi informasi barang agar mahasiswa lain dapat melihat dan membantu.</p>
        </div>
        <div class="panel form-panel">
            <div class="notice error-notice" id="barangApiError" role="alert" hidden></div>
            <form action="{{ route('laporan.store') }}" method="POST" enctype="multipart/form-data"
                  data-api-form data-api-mode="create" data-api-url="{{ url('/api/items') }}"
                  data-api-token="{{ $apiToken }}" data-api-nim="{{ auth()->user()->nim }}"
                  data-return-url="{{ route('laporan.index') }}">
                @csrf
                <input type="hidden" name="status" value="{{ $status }}">
                @include('barangs._form', ['submitLabel' => 'Kirim laporan'])
            </form>
        </div>
    </section>
    <script src="{{ asset('assets/report-api.js') }}" defer></script>
@endsection
