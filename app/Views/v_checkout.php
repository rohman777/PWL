<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<div class="row">
    <div class="col-lg-6">
        <?= form_open('buy', 'class="row g-3"', ['username' => session()->get('username')]) ?>

        <input type="hidden" name="total_harga" id="total_harga" value="<?= $total ?>">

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
                'class' => 'form-control',
                'required' => true]) ?>
        </div> 
        <div class="col-12"> 
            <?= form_label('Kelurahan', 'kelurahan', ['class' => 'form-label']) ?>
            <?= form_dropdown('kelurahan', [], '', ['id' => 'kelurahan', 'class' => 'form-control', 'required' => true]) ?>
        </div>
        <div class="col-12"> 
            <?= form_label('Layanan', 'layanan', ['class' => 'form-label']) ?> 
            <select name="layanan" id="layanan" class="form-control" required>
                <option value="">-- Pilih Layanan Ongkir --</option>
            </select>
        </div>
        <div class="col-12">
            <?= form_label('Ongkir', 'ongkir', ['class' => 'form-label']) ?>
            <?= form_input([
                'name'     => 'ongkir',
                'id'       => 'ongkir',
                'class'    => 'form-control',
                'value'    => '0',
                'readonly' => true]) ?>
        </div>
        <div class="col-12">
            <?= form_label('Kode Voucher', 'voucher_code', ['class' => 'form-label']) ?>
            <?= form_input([
                'name'        => 'voucher_code',
                'id'          => 'voucher_code',
                'class'       => 'form-control',
                'placeholder' => 'Masukkan kode voucher (opsional)']) ?>
            <small class="text-muted">Tersedia: PROMO2025 (10%), PROMO2026 (15%), AKHIRTAHUN (25%)</small>
        </div>
        <div class="col-12">
            <?= form_submit('submit', 'Buat Pesanan', ['class' => 'btn btn-primary w-100']) ?>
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
                <?php if (!empty($items)) : foreach ($items as $item) : ?>
                <tr>
                    <td><?= $item['name'] ?></td>
                    <td><?= number_to_currency($item['price'], 'IDR') ?></td>
                    <td><?= $item['qty'] ?></td>
                    <td><?= number_to_currency($item['price'] * $item['qty'], 'IDR') ?></td>
                </tr>
                <?php endforeach; endif; ?>
                <tr>
                    <td colspan="3">Subtotal</td>
                    <td><?= number_to_currency($total, 'IDR') ?></td>
                </tr>
                <tr>
                    <td colspan="3" class="text-success">Diskon Voucher</td>
                    <td id="diskon_voucher" class="text-success">-IDR 0</td>
                </tr>
                <tr>
                    <td colspan="3">Biaya Jasa</td>
                    <td id="biaya_jasa">IDR 0</td>
                </tr>
                <tr>
                    <td colspan="3" class="text-success">Free Mouse</td>
                    <td id="free_mouse" class="text-success">IDR 0</td>
                </tr>
                <tr>
                    <td colspan="3" class="fw-bold">Subtotal (+Jasa-Voucher-Free Mouse)</td>
                    <td id="subtotal_akhir" class="fw-bold">IDR 0</td>
                </tr>
                <tr>
                    <td colspan="3" class="fw-bold text-primary">Grand Total (incl. Ongkir)</td>
                    <td><span id="grand_total" class="fw-bold text-primary">IDR 0</span></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('script') ?>
<script>
$(document).ready(function() {
    let ongkir = 0;
    const subtotal = parseInt(<?= $total ?>);

    const voucherRates = {
        'PROMO2025': 0.10,
        'PROMO2026': 0.15,
        'AKHIRTAHUN': 0.25
    };

    function formatIDR(num) {
        return `IDR ${Math.round(num).toLocaleString('id-ID')}`;
    }

    function hitungSemua() {
        let voucherInput = $('#voucher_code').val().toUpperCase().trim();
        let voucherRate = voucherRates[voucherInput] || 0;

        let biayaJasaRate = subtotal <= 10000000 ? 0.01 : 0.02;
        let biayaJasa = subtotal * biayaJasaRate;
        let diskonVoucher = subtotal * voucherRate;
        let freeMouse = subtotal > 15000000 ? 150000 : 0;

        let subtotalAkhir = subtotal + biayaJasa - diskonVoucher - freeMouse;
        let grandTotal = subtotalAkhir + ongkir;

        $('#biaya_jasa').text(formatIDR(biayaJasa));
        $('#diskon_voucher').text(diskonVoucher > 0 ? `-${formatIDR(diskonVoucher)}` : formatIDR(0));
        $('#free_mouse').text(freeMouse > 0 ? `-${formatIDR(freeMouse)}` : formatIDR(0));
        $('#subtotal_akhir').text(formatIDR(subtotalAkhir));
        $('#grand_total').text(formatIDR(grandTotal));
        $('#ongkir').val(ongkir);
        $('#total_harga').val(Math.round(grandTotal));
    }

    $('#kelurahan').select2({
        placeholder: 'Cari daerah tujuan',
        minimumInputLength: 3, 
        ajax: {
            url: '<?= site_url('ajax/destinations') ?>',
            dataType: 'json',
            delay: 300,
            data: function(params) {
                return { q: params.term };
            },
            processResults: function(data) {
                return data;
            },
            cache: true
        }
    });

    $("#kelurahan").on('change', function () {
        let id_kelurahan = $(this).val();
        $("#layanan").html('<option value="">-- Loading Layanan --</option>');
        ongkir = 0;
        hitungSemua(); 

        $.ajax({
            url: "<?= site_url('ajax/costs') ?>", 
            dataType: "json",
            data: { destination: id_kelurahan },
            success: function (data) { 
                $("#layanan").html('<option value="">-- Pilih Layanan Ongkir --</option>');
                data.forEach(function (item) {
                    $("#layanan").append(
                        $('<option>', {
                            value: item.cost,
                            text: `${item.description} (${item.service}) : estimasi ${item.etd}`
                        })
                    );
                });
            }
        });
    });

    $("#layanan").on('change', function() {
        let val = $(this).val();
        ongkir = val ? parseInt(val) : 0;
        hitungSemua();
    });

    $("#voucher_code").on('keyup change', function() {
        hitungSemua();
    });

    hitungSemua();
});
</script>
<?= $this->endSection() ?>