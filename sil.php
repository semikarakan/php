<?php
require_once 'yardimci.php';
giris_kontrol();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = trim($_POST['id'] ?? '');
if ($id === '') {
    mesaj_ekle('hata', 'Silinecek kayıt kimliği geçersiz.');
    header('Location: index.php');
    exit;
}

$okuma = kayitlari_oku();
if (!$okuma['ok']) {
    mesaj_ekle('hata', $okuma['hata']);
    header('Location: index.php');
    exit;
}

$kalanlar = [];
$bulundu = false;

foreach ($okuma['veri'] as $kayit) {
    if (($kayit['id'] ?? '') === $id) {
        $bulundu = true;
        continue;
    }
    $kalanlar[] = $kayit;
}

if (!$bulundu) {
    mesaj_ekle('hata', 'Silinmek istenen kayıt bulunamadı.');
    header('Location: index.php');
    exit;
}

if (kayitlari_yaz($kalanlar)) {
    mesaj_ekle('basari', 'Servis kaydı silindi.');
} else {
    mesaj_ekle('hata', 'Kayıt silinirken dosya yazılamadı.');
}

header('Location: index.php');
exit;