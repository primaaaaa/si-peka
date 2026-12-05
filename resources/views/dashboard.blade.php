<x-layouts.app title="SiPeka – Sistem Prediksi Volume Sampah Badan Air DKI Jakarta">
    <!-- ==================== VIEW MODULAR: PETUGAS UPK BA ==================== -->
    @include('petugas.ringkasan')
    @include('petugas.prediksi')
    @include('petugas.titik-pantau')
    @include('petugas.cek-rute')
    @include('petugas.laporan')

    <!-- ==================== VIEW MODULAR: ADMINISTRATOR ==================== -->
    @include('admin.master-lokasi')
    @include('admin.data-laporan')
    @include('admin.master-petugas')

    @push('scripts')
        <script type="application/json" id="sipeka-ml-data" data-var="SIPEKA_ML">@json($sipekaMlConfig ?? [])</script>
        <script src="{{ asset('js/sipeka.js') }}?v={{ file_exists(public_path('js/sipeka.js')) ? filemtime(public_path('js/sipeka.js')) : time() }}"></script>
    @endpush
</x-layouts.app>
