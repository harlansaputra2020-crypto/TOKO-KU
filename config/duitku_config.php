<?php
// ======================================================
// config/duitku_config.php
// Pengaturan Duitku. ISI sendiri dari dashboard Duitku (menu Project).
// JANGAN kirim API key ke siapa pun dan jangan unggah file ini ke tempat publik.
// ======================================================
return [
    // Kode merchant dari dashboard Duitku, contoh: D1234
    'merchant_code' => 'DS38608',

    // API key dari dashboard Duitku (sandbox dan production berbeda)
    'api_key'       => '90eb9a8305512a56d75f524e205a32eb',

    // 'sandbox' untuk uji coba (uang tidak sungguhan), 'production' untuk transaksi asli
    'mode'          => 'sandbox',

    // Alamat web Anda yang bisa dibuka dari internet, tanpa garis miring di akhir.
    // Contoh: https://tokoku.contoh.com/tokoku
    // Kosongkan di localhost. Callback dari Duitku tidak bisa masuk ke localhost,
    // tapi status tetap bisa dicek lewat halaman "Cek status".
    'base_url'      => '',

    // Email bawaan jika pembeli tidak mengisi email (wajib ada di permintaan Duitku)
    'email_default' => 'kasir@tokokita.local',

    // Lama pembayaran berlaku (menit)
    'expiry_menit'  => 60,

    // Biarkan true. Ubah ke false HANYA jika di XAMPP muncul error sertifikat SSL (cURL error 60)
    // dan hanya untuk uji coba di komputer sendiri.
    'ssl_verify'    => true,
];