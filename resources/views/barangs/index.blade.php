@extends('layouts.app')

@section('title', 'Kelola Laporan')
@section('meta_description', 'Kelola dan cari laporan barang hilang atau ditemukan yang tersimpan di NEMU.')
@section('robots', 'noindex, nofollow')

@section('content')
    <style>
        #reportApiManager [hidden] { display: none !important; }
        .report-api-filters { display: grid; grid-template-columns: minmax(180px, 1fr) 190px 190px auto; gap: 12px; align-items: end; margin-bottom: 16px; }
        .report-api-filters .field { margin: 0; }
        @media (max-width: 760px) { .report-api-filters { grid-template-columns: 1fr; } }
    </style>

    <section class="section">
        <header class="section-heading">
            <div>
                <p class="eyebrow">Database · Laporan barang</p>
                <h1>Kelola Laporan</h1>
            </div>
            <div class="actions" style="margin-top: 0">
                <a class="button secondary" href="{{ route('home') }}">Kembali ke NEMU</a>
                <a class="button" href="{{ route('laporan.lost.create') }}">＋ Laporan hilang</a>
                <a class="button gold" href="{{ route('laporan.found.create') }}">＋ Laporan temuan</a>
            </div>
        </header>
        <div id="reportApiManager"
             data-api-url="{{ url('/api/items') }}"
             data-api-token="{{ $apiToken }}"
             data-api-nim="{{ auth()->user()->nim }}"
             data-edit-base="{{ url('/laporan') }}">
            <div class="notice error-notice" id="reportApiError" role="alert" hidden></div>
            <div class="notice" id="reportApiNotice" role="status" hidden></div>

            <form action="{{ route('laporan.index') }}" method="GET" class="panel report-api-filters" id="reportApiFilters">
                <div class="field">
                    <label for="reportQuery">Kata kunci</label>
                    <input id="reportQuery" name="q" type="search" value="{{ request('q') }}" placeholder="Nama, kategori, lokasi...">
                </div>
                <div class="field">
                    <label for="reportStatus">Status</label>
                    <select id="reportStatus" name="status">
                        <option value="">Semua status</option>
                        <option value="Hilang" @selected(request('status') === 'Hilang')>Hilang</option>
                        <option value="Ditemukan" @selected(request('status') === 'Ditemukan')>Ditemukan</option>
                    </select>
                </div>
                <div class="field">
                    <label for="reportCategory">Kategori</label>
                    <select id="reportCategory" name="kategori">
                        <option value="">Semua kategori</option>
                        @foreach (['Elektronik', 'Dokumen', 'Aksesoris', 'Tas', 'Pakaian', 'Lainnya'] as $kategori)
                            <option value="{{ $kategori }}" @selected(request('kategori') === $kategori)>{{ $kategori }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="button gold" type="submit">Cari</button>
            </form>

            <section class="panel" aria-labelledby="report-list-heading">
                <h2 class="visually-hidden" id="report-list-heading">Daftar laporan</h2>
                <p class="muted" id="reportApiStatus" role="status" aria-live="polite">Daftar laporan dimuat dari API.</p>
                <p class="empty" id="reportApiEmpty" @unless ($barangs->isEmpty()) hidden @endunless>Belum ada laporan barang.</p>
                <div class="manage-table-wrap" id="reportApiTable" @if ($barangs->isEmpty()) hidden @endif>
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Barang</th>
                                <th scope="col">Status</th>
                                <th scope="col">Kategori</th>
                                <th scope="col">Lokasi</th>
                                <th scope="col">Tanggal</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="reportApiRows">
                            @foreach ($barangs as $barang)
                                <tr data-item-id="{{ $barang->id }}">
                                    <td><strong>{{ $barang->nama }}</strong><br>{{ $barang->nama_pelapor }}</td>
                                    <td>{{ $barang->status }}</td>
                                    <td>{{ $barang->kategori }}</td>
                                    <td>{{ $barang->lokasi }}</td>
                                    <td>{{ $barang->tanggal->format('d M Y') }}</td>
                                    <td>
                                        <div class="table-actions">
                                            <a class="button secondary" href="{{ route('laporan.edit', $barang) }}">Edit</a>
                                            <form action="{{ route('laporan.destroy', $barang) }}" method="POST" data-api-delete-form data-item-id="{{ $barang->id }}">
                                                @csrf
                                                @method('DELETE')
                                                <button class="button danger" type="submit">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </section>
    <script src="{{ asset('assets/report-api.js') }}" defer></script>
@endsection
