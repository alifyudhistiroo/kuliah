<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\ProductModel;
use App\Models\TransactionModel;
use App\Models\TransactionDetailModel;
use Config\Services;

class TransaksiController extends BaseController
{
    protected $productModel;
    protected $transactionModel;
    protected $transactionDetailModel;
    protected $cart;

    public function __construct()
    {
        helper(['form', 'number']);
        require_once APPPATH . 'Helpers/TransaksiHelper.php';

        $this->productModel            = new ProductModel();
        $this->transactionModel        = new TransactionModel();
        $this->transactionDetailModel  = new TransactionDetailModel();
        $this->cart                    = \CodeIgniterCart\Config\Services::cart();
    }

    // =========================================================================
    // KERANJANG (CART)
    // =========================================================================

    public function index()
    {
        $items = $this->cart->contents();
        $total = $this->cart->total();

        return view('v_keranjang', [
            'items' => $items,
            'total' => $total,
        ]);
    }

    public function cart_add()
    {
        $id    = $this->request->getPost('id');
        $nama  = $this->request->getPost('nama');
        $harga = $this->request->getPost('harga');
        $foto  = $this->request->getPost('foto');

        $this->cart->insert([
            'id'      => $id,
            'qty'     => 1,
            'price'   => $harga,
            'name'    => $nama,
            'options' => ['foto' => $foto],
        ]);

        session()->setFlashdata('success', 'Produk berhasil ditambahkan ke keranjang');

        return redirect()->to(base_url('keranjang'));
    }

    public function cart_edit()
    {
        $items = $this->cart->contents();

        $i = 1;
        foreach ($items as $rowid => $item) {
            $qty = $this->request->getPost('qty' . $i);

            if ($qty !== null) {
                $this->cart->update([
                    'rowid' => $rowid,
                    'qty'   => (int) $qty,
                ]);
            }

            $i++;
        }

        session()->setFlashdata('success', 'Keranjang berhasil diperbarui');

        return redirect()->to(base_url('keranjang'));
    }

    public function cart_delete($rowid)
    {
        $this->cart->remove($rowid);

        session()->setFlashdata('success', 'Produk berhasil dihapus dari keranjang');

        return redirect()->to(base_url('keranjang'));
    }

    public function cart_clear()
    {
        $this->cart->destroy();

        return redirect()->to(base_url('keranjang'));
    }

    // =========================================================================
    // CHECKOUT & PERHITUNGAN TAMBAHAN (PPN, BIAYA ADMIN, KUPON PROMO)
    // =========================================================================

    public function checkout()
    {
        $items = $this->cart->contents();
        $total = $this->cart->total();

        if (empty($items)) {
            return redirect()->to(base_url('keranjang'));
        }

        return view('v_checkout', [
            'items' => $items,
            'total' => $total,
        ]);
    }

    public function buy()
    {
        $items = $this->cart->contents();

        if (empty($items)) {
            return redirect()->to(base_url('keranjang'));
        }

        // Total harga dihitung ulang di server (tidak hanya percaya input client)
        $total_harga = $this->cart->total();

        $username   = $this->request->getPost('username') ?? session()->get('username');
        $alamat     = $this->request->getPost('alamat');
        $ongkir     = (float) ($this->request->getPost('ongkir') ?? 0);
        $kuponInput = $this->request->getPost('kupon_code');

        // --- 1. Diskon kupon (dari total harga, sebelum PPN & biaya admin) ---
        $diskon_kupon = hitung_diskon_kupon($total_harga, $kuponInput);
        $kupon_valid  = $diskon_kupon > 0;
        $kupon_code   = $kupon_valid ? strtoupper(trim($kuponInput)) : null;

        // --- 2. PPN 12% dari total harga pembelian ---
        $ppn = hitung_ppn($total_harga);

        // --- 3. Biaya admin berjenjang dari total harga pembelian ---
        $biaya_admin = hitung_biaya_admin($total_harga);

        // --- Grand total = total harga - diskon kupon + PPN + biaya admin + ongkir ---
        $grand_total = $total_harga - $diskon_kupon + $ppn + $biaya_admin + $ongkir;

        // Simpan transaksi utama
        $transactionId = $this->transactionModel->insert([
            'username'     => $username,
            'total_harga'  => $total_harga,
            'alamat'       => $alamat,
            'ongkir'       => $ongkir,
            'status'       => 0,
            'ppn'          => $ppn,
            'biaya_admin'  => $biaya_admin,
            'kupon_code'   => $kupon_code,
            'diskon_kupon' => $diskon_kupon,
        ]);

        // Simpan detail transaksi per produk & kurangi stok
        foreach ($items as $item) {
            $this->transactionDetailModel->insert([
                'transaction_id' => $transactionId,
                'product_id'     => $item['id'],
                'jumlah'         => $item['qty'],
                'diskon'         => 0,
                'subtotal_harga' => $item['price'] * $item['qty'],
            ]);

            $produk = $this->productModel->find($item['id']);

            if ($produk) {
                $stokBaru = max(0, ($produk['jumlah'] ?? 0) - $item['qty']);
                $this->productModel->update($item['id'], ['jumlah' => $stokBaru]);
            }
        }

        $this->cart->destroy();

        session()->setFlashdata('success', 'Pesanan berhasil dibuat. Grand total: ' . number_to_currency($grand_total, 'IDR'));

        return redirect()->to(base_url('history'));
    }

    public function history()
    {
        $username = session()->get('username');

        $transactions = $this->transactionModel
            ->where('username', $username)
            ->orderBy('created_at', 'DESC')
            ->findAll();

        $transactionIds = array_column($transactions, 'id');
        $products       = [];

        if (!empty($transactionIds)) {
            $products = $this->transactionDetailModel->getProductsByTransactionIds($transactionIds);
        }

        return view('v_history', [
            'username'     => $username,
            'transactions' => $transactions,
            'products'     => $products,
        ]);
    }

    // =========================================================================
    // AJAX: RAJAONGKIR (KOMERCE) - PENCARIAN TUJUAN & PERHITUNGAN ONGKIR
    // =========================================================================

    // =========================================================================
    // ALAT BANTU: CARI ID LOKASI TOKO (untuk diisi ke RAJAONGKIR_ORIGIN_ID)
    // =========================================================================

    public function cariLokasi()
    {
        return view('v_cari_lokasi');
    }

    public function destinations()
    {
        $keyword = $this->request->getGet('q');

        if (empty($keyword)) {
            return $this->response->setJSON(['results' => []]);
        }

        $apiKey  = env('RAJAONGKIR_API_KEY');
        $baseUrl = rtrim(env('RAJAONGKIR_BASE_URL'), '/');

        $client = Services::curlrequest(['timeout' => 10]);

        try {
            $response = $client->get($baseUrl . '/destination/domestic-destination', [
                'query'   => ['search' => $keyword, 'limit' => 10, 'offset' => 0],
                'headers' => ['key' => $apiKey],
            ]);

            $body = json_decode($response->getBody(), true);
            $data = $body['data'] ?? [];

            $results = [];
            foreach ($data as $row) {
                $results[] = [
                    'id'   => $row['id'],
                    'text' => $row['label'],
                ];
            }

            return $this->response->setJSON(['results' => $results]);
        } catch (\Throwable $e) {
            log_message('error', 'RajaOngkir destinations() gagal: ' . $e->getMessage());

            if (ENVIRONMENT === 'development') {
                return $this->response->setJSON(['results' => [], 'debug_error' => $e->getMessage()]);
            }

            return $this->response->setJSON(['results' => []]);
        }
    }

    public function costs()
    {
        $destination = $this->request->getGet('destination');

        if (empty($destination)) {
            return $this->response->setJSON([]);
        }

        $apiKey  = env('RAJAONGKIR_API_KEY');
        $baseUrl = rtrim(env('RAJAONGKIR_BASE_URL'), '/');
        $origin  = env('RAJAONGKIR_ORIGIN_ID'); // ID lokasi asal toko, atur di .env

        if (empty($origin)) {
            log_message('error', 'RajaOngkir costs() gagal: RAJAONGKIR_ORIGIN_ID belum diisi di .env');

            if (ENVIRONMENT === 'development') {
                return $this->response->setJSON(['debug_error' => 'RAJAONGKIR_ORIGIN_ID kosong di .env. Isi dulu dengan id subdistrict asal toko.']);
            }

            return $this->response->setJSON([]);
        }

        $client = Services::curlrequest(['timeout' => 10]);

        try {
            $response = $client->post($baseUrl . '/calculate/domestic-cost', [
                'headers' => [
                    'key'          => $apiKey,
                    'Content-Type' => 'application/x-www-form-urlencoded',
                ],
                'form_params' => [
                    'origin'      => $origin,
                    'destination' => $destination,
                    'weight'      => 1000,
                    'courier'     => 'jne:jnt:sicepat',
                    'price'       => 'lowest',
                ],
            ]);

            $rawBody = (string) $response->getBody();
            $body    = json_decode($rawBody, true);
            $results = $body['data'] ?? [];

            // Kalau API balas error (misal origin/destination tidak valid),
            // tampilkan pesannya waktu development supaya gampang di-debug.
            if (empty($results) && ENVIRONMENT === 'development') {
                return $this->response->setJSON([
                    'debug_error'    => $body['meta']['message'] ?? 'Response kosong dari RajaOngkir',
                    'debug_raw_body' => $rawBody,
                ]);
            }

            return $this->response->setJSON($results);
        } catch (\Throwable $e) {
            log_message('error', 'RajaOngkir costs() gagal: ' . $e->getMessage());

            if (ENVIRONMENT === 'development') {
                return $this->response->setJSON(['debug_error' => $e->getMessage()]);
            }

            return $this->response->setJSON([]);
        }
    }
}
