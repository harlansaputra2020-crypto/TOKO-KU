<?php
require_once __DIR__.'/../config/database.php';require_once __DIR__.'/../config/functions.php';
try{$a=$_POST['action']??'';
if($a==='create'||$a==='update'){$n=trim($_POST['nama_kategori']??'');$d=trim($_POST['deskripsi']??'');if($n==='')throw new Exception('Nama kategori wajib diisi.');
if($a==='create'){$s=$pdo->prepare("INSERT INTO tbl_kategori(nama_kategori,deskripsi) VALUES(?,?)");$s->execute([$n,$d]);}
else{$s=$pdo->prepare("UPDATE tbl_kategori SET nama_kategori=?,deskripsi=? WHERE id_kategori=?");$s->execute([$n,$d,(int)$_POST['id']]);}
log_activity($pdo,"Menyimpan kategori: {$n}");set_flash('success','Kategori berhasil disimpan.');
}elseif($a==='delete'){$s=$pdo->prepare("DELETE FROM tbl_kategori WHERE id_kategori=?");$s->execute([(int)$_POST['id']]);log_activity($pdo,'Menghapus kategori');set_flash('success','Kategori berhasil dihapus.');}
}catch(Throwable $e){set_flash('danger','Gagal memproses kategori: '.$e->getMessage());}
redirect('../index.php?page=kategori');
