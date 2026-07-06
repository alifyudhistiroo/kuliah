<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<h4>Cari ID Lokasi Toko (untuk RAJAONGKIR_ORIGIN_ID)</h4>
<p class="text-muted">
    Ketik nama kota/kecamatan/kelurahan lokasi tokomu (contoh: <em>pudakpayung</em> atau <em>semarang</em>),
    lalu klik Cari. Copy nilai <strong>ID</strong> dari baris yang paling cocok, lalu tempel ke
    <code>RAJAONGKIR_ORIGIN_ID</code> di file <code>.env</code>.
</p>

<div class="row g-2 mb-3">
    <div class="col-auto">
        <input type="text" id="q" class="form-control" placeholder="cth: pudakpayung" style="min-width:250px">
    </div>
    <div class="col-auto">
        <button id="btnCari" class="btn btn-primary">Cari</button>
    </div>
</div>

<div id="status" class="text-muted mb-2"></div>

<table class="table table-bordered" id="hasilTable" style="display:none">
    <thead>
        <tr>
            <th style="width:120px">ID</th>
            <th>Label / Nama Lokasi</th>
            <th style="width:100px">Aksi</th>
        </tr>
    </thead>
    <tbody id="hasilBody"></tbody>
</table>

<?= $this->endSection() ?>
<?= $this->section('script') ?>
<script>
$(document).ready(function () {
    function cari() {
        let q = $('#q').val().trim();
        if (q.length < 3) {
            $('#status').text('Ketik minimal 3 huruf.');
            return;
        }

        $('#status').text('Mencari...');
        $('#hasilTable').hide();
        $('#hasilBody').empty();

        $.ajax({
            url: '<?= site_url('ajax/destinations') ?>',
            dataType: 'json',
            data: { q: q },
            success: function (data) {
                if (data && data.debug_error) {
                    $('#status').text('Error: ' + data.debug_error);
                    return;
                }
                let results = (data && data.results) ? data.results : [];
                if (results.length === 0) {
                    $('#status').text('Tidak ada hasil. Coba kata kunci lain.');
                    return;
                }
                $('#status').text('Ditemukan ' + results.length + ' hasil:');
                results.forEach(function (item) {
                    $('#hasilBody').append(
                        `<tr>
                            <td><code>${item.id}</code></td>
                            <td>${item.text}</td>
                            <td><button class="btn btn-sm btn-outline-secondary btn-copy" data-id="${item.id}">Copy ID</button></td>
                        </tr>`
                    );
                });
                $('#hasilTable').show();
            },
            error: function (xhr) {
                $('#status').text('Ajax gagal: ' + xhr.status + ' - ' + xhr.responseText);
            }
        });
    }

    $('#btnCari').on('click', cari);
    $('#q').on('keypress', function (e) {
        if (e.which === 13) cari();
    });

    $(document).on('click', '.btn-copy', function () {
        let id = $(this).data('id');
        navigator.clipboard.writeText(id).then(function () {
            alert('ID disalin: ' + id + '\nTempel ke .env sebagai RAJAONGKIR_ORIGIN_ID=' + id);
        });
    });
});
</script>
<?= $this->endSection() ?>
