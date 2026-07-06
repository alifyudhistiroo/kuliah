<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<div class="row">
    <div class="col-lg-6">
        <?= form_open('buy', 'class="row g-3"') ?>

<?= form_hidden('username', session()->get('username')) ?>

<?= form_input([
    'type' => 'hidden',
    'name' => 'total_harga',
    'id' => 'total_harga',
    'value' => '']) ?>

<div class="col-12">
    <?= form_label('Nama', 'nama', ['class' => 'form-label']) ?>
    <?= form_input([
        'name'     => 'nama',
        'id'       => 'nama',
        'class'    => 'form-control',
        'value'    => session()->get('username'),
        'readonly' => true]) ?>
</div>

<div class="col-12">
    <?= form_label('Alamat', 'alamat', ['class' => 'form-label']) ?>
    <?= form_input([
        'name'  => 'alamat',
        'id'    => 'alamat',
        'class' => 'form-control']) ?>
</div> 

<div class="col-12"> 
    <?= form_label('Kelurahan', 'kelurahan', ['class' => 'form-label']) ?>
    <?= form_dropdown('kelurahan', [], '', ['id' => 'kelurahan', 'class' => 'form-control']) ?>
</div>

<div class="col-12"> 
    <?= form_label('Layanan', 'layanan', ['class' => 'form-label']) ?> 
    <?= form_dropdown('layanan', [], '', ['id' => 'layanan', 'class' => 'form-control']) ?>
</div>

<div class="col-12">
    <?= form_label('Ongkir', 'ongkir', ['class' => 'form-label']) ?>
    <?= form_input([
        'name'     => 'ongkir',
        'id'       => 'ongkir',
        'class'    => 'form-control',
        'readonly' => true]) ?>
</div>

<div class="col-12">
    <?= form_label('Kode Kupon', 'kupon_code', ['class' => 'form-label']) ?>
    <?= form_input([
        'name'        => 'kupon_code',
        'id'          => 'kupon_code',
        'class'       => 'form-control',
        'placeholder' => 'Contoh: HEMAT20']) ?>
    <small class="text-muted">Tersedia: HEMAT20, HEMAT30, MEMBER25</small>
</div>

<div class="col-12">
    <?= form_submit(
        'submit',
        'Buat Pesanan',
        ['class' => 'btn btn-primary']) ?>
</div>

<?= form_close() ?> 
    </div>
    <div class="col-lg-6">
    <table class="table">
  <thead>
      <tr>
          <th scope="col">Nama</th>
          <th scope="col">Harga</th>
          <th scope="col">Jumlah</th>
          <th scope="col">Sub Total</th>
      </tr>
  </thead>
  <tbody>
      <?php 
      if (!empty($items)) :
          foreach ($items as $index => $item) :
      ?>
              <tr>
                  <td><?= $item['name'] ?></td>
                  <td><?= number_to_currency($item['price'], 'IDR') ?></td>
                  <td><?= $item['qty'] ?></td>
                  <td><?= number_to_currency($item['price'] * $item['qty'], 'IDR') ?></td>
              </tr>
      <?php
          endforeach;
      endif;
      ?>
      <tr>
          <td colspan="2"></td>
          <td>Subtotal</td>
          <td><?= number_to_currency($total, 'IDR') ?></td>
      </tr>
      <tr>
          <td colspan="2"></td>
          <td class="text-danger">Diskon Kupon</td>
          <td class="text-danger"><span id="diskon_kupon_text">-IDR 0 (0%)</span></td>
      </tr>
      <tr>
          <td colspan="2"></td>
          <td>PPN (12%)</td>
          <td><span id="ppn_text"><?= number_to_currency(0, 'IDR') ?></span></td>
      </tr>
      <tr>
          <td colspan="2"></td>
          <td>Biaya Admin</td>
          <td><span id="admin_text"><?= number_to_currency(0, 'IDR') ?></span></td>
      </tr>
      <tr>
          <td colspan="2"></td>
          <td>Subtotal (+PPN+Admin-Kupon)</td>
          <td><strong><span id="subtotal_adjusted_text"><?= number_to_currency($total, 'IDR') ?></span></strong></td>
      </tr>
      <tr>
          <td colspan="2"></td>
          <td>Grand Total (incl. Ongkir)</td>
          <td><strong><span id="total"><?= number_to_currency($total, 'IDR') ?></span></strong></td>
      </tr>
  </tbody>
</table>
</div>

<?= $this->endSection() ?>
<?= $this->section('script') ?>
<script>
$(document).ready(function() {
    let ongkir = 0;
    let subtotal = <?= $total ?>;

    // Tarif tetap sesuai ketentuan soal
    const TARIF_PPN = 0.12;
    const KUPON = {
        'HEMAT20': 0.20,
        'HEMAT30': 0.30,
        'MEMBER25': 0.25
    };

    function hitungBiayaAdmin(total) {
        if (total <= 15000000) return total * 0.005;
        if (total <= 35000000) return total * 0.007;
        return total * 0.009;
    }

    function hitungDiskonKupon(total, kode) {
        kode = (kode || '').toUpperCase().trim();
        if (KUPON.hasOwnProperty(kode)) {
            return { nilai: total * KUPON[kode], persen: KUPON[kode] * 100 };
        }
        return { nilai: 0, persen: 0 };
    }

    function formatIDR(num) {
        return `IDR ${Math.round(num).toLocaleString('id-ID')}`;
    }

    function hitungTotal() {
        let kodeKupon = $('#kupon_code').val();
        let diskon = hitungDiskonKupon(subtotal, kodeKupon);
        let ppn = subtotal * TARIF_PPN;
        let admin = hitungBiayaAdmin(subtotal);

        let subtotalAdjusted = subtotal - diskon.nilai + ppn + admin;
        let grandTotal = subtotalAdjusted + ongkir;

        $("#ongkir").val(ongkir);
        $("#diskon_kupon_text").text(`-${formatIDR(diskon.nilai)} (${diskon.persen}%)`);
        $("#ppn_text").text(formatIDR(ppn));
        $("#admin_text").text(formatIDR(admin));
        $("#subtotal_adjusted_text").text(formatIDR(subtotalAdjusted));
        $("#total").text(formatIDR(grandTotal));
        $("#total_harga").val(subtotal);
    }

    hitungTotal();

    $('#kupon_code').on('input', function () {
        hitungTotal();
    });

	$('#kelurahan').select2({
	    placeholder: 'Cari daerah tujuan',
	    minimumInputLength: 3, 
        ajax: {
    url: '<?= site_url('ajax/destinations') ?>',
    dataType: 'json',
    delay: 300,
    data: function(params) {
        return {
            q: params.term
        };
    },
    processResults: function(data) {
        return data;
    },
    cache: true
}
    });

    $("#kelurahan").on('change', function () {
    let id_kelurahan = $(this).val();

    $("#layanan").empty();
    ongkir = 0;
    hitungTotal(); 

    $.ajax({
    url: "<?= site_url('ajax/costs') ?>", 
    dataType: "json",
    data: {
        destination: id_kelurahan
    },
    success: function (data) { 
        if (data && data.debug_error) {
            console.error('RajaOngkir error:', data.debug_error, data.debug_raw_body || '');
            return;
        }
        if (!Array.isArray(data) || data.length === 0) {
            console.warn('RajaOngkir: tidak ada layanan pengiriman yang didapat', data);
            return;
        }
        data.forEach(function (item) {
            $("#layanan").append(
                $('<option>', {
                    value: item.cost,
                    text: `${item.description} (${item.service}) : estimasi ${item.etd}`
                })
            );
        });
    },
    error: function (xhr) {
        console.error('RajaOngkir ajax gagal:', xhr.status, xhr.responseText);
    }
});
});

$("#layanan").on('change', function() {
    ongkir = parseInt($(this).val());
    hitungTotal();
}); 
}); 
</script>
<?= $this->endSection() ?>
