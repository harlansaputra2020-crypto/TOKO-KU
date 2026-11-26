<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../config/functions.php';
try {
    $action=$_POST['action']??'';
    if($action==='create'||$action==='update'){
        $nama=trim($_POST['nama_pelanggan']??'');$kota=trim($_POST['kota']??'');
        if($nama==='') throw new Exception('Nama pelanggan wajib diisi.');
        if($action==='create'){$s=$pdo->prepare("INSERT INTO tbl_pelanggan(nama_pelanggan,kota) VALUES(?,?)");$s->execute([$nama,$kota]);log_activity($pdo,"Menambahkan pelanggan: {$nama}");}
        else{$s=$pdo->prepare("UPDATE tbl_pelanggan SET nama_pelanggan=?,kota=? WHERE id_pelanggan=?");$s->execute([$nama,$kota,(int)$_POST['id']]);log_activity($pdo,"Memperbarui pelanggan: {$nama}");}
        set_flash('success','Data pelanggan berhasil disimpan.');
    } elseif($action==='delete'){
        $s=$pdo->prepare("DELETE FROM tbl_pelanggan WHERE id_pelanggan=?");$s->execute([(int)$_POST['id']]);log_activity($pdo,'Menghapus data pelanggan');set_flash('success','Pelanggan berhasil dihapus.');
    }
} catch(Throwable $e){set_flash('danger','Gagal memproses pelanggan: '.$e->getMessage());}
redirect('../index.php?page=pelanggan');
