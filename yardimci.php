<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('KAYIT_DOSYASI', __DIR__ . '/veri/kayitlar.json');
define('KULLANICI_DOSYASI', __DIR__ . '/veri/kullanicilar.json');

$CIHAZ_TURLERI = [
    'Laptop',
    'Masaüstü',
    'Monitör',
    'Telefon / Tablet',
    'Diğer'
];

$ONCELIKLER = [
    'Normal',
    'Acil'
];

$DURUMLAR = [
    'Arıza Tespiti',
    'Teklif Bekliyor',
    'Onarımda',
    'Tamamlandı',
    'Teslim Edildi'
];

$ONAY_DURUMLARI = [
    'Beklemede',
    'Onaylandı',
    'Reddedildi'
];

function temizle($metin) {
    return htmlspecialchars((string)$metin, ENT_QUOTES, 'UTF-8');
}

function para_yaz($tutar) {
    return number_format((float)$tutar, 2, ',', '.') . ' TL';
}

// cikis sonrasi geri tusunda eski sayfa acilmasin diye onbellegi kapatiyoruz
function giris_kontrol() {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    if (empty($_SESSION['kullanici_adi'])) {
        header('Location: giris.php');
        exit;
    }
}

function mesaj_ekle($tip, $metin) {
    $_SESSION['bildirim'] = [
        'tip' => $tip,
        'metin' => $metin
    ];
}

function mesaj_al() {
    if (!isset($_SESSION['bildirim'])) {
        return null;
    }
    $bildirim = $_SESSION['bildirim'];
    unset($_SESSION['bildirim']);
    return $bildirim;
}

// json bozuksa bos dizi donup dosyayi ezmemek icin durumu ayri donduruyoruz
function kayitlari_oku() {
    if (!file_exists(KAYIT_DOSYASI)) {
        return ['ok' => false, 'hata' => 'Kayıt dosyası bulunamadı.'];
    }

    if (!is_readable(KAYIT_DOSYASI)) {
        return ['ok' => false, 'hata' => 'Kayıt dosyası okunamıyor.'];
    }

    $icerik = file_get_contents(KAYIT_DOSYASI);
    if ($icerik === false) {
        return ['ok' => false, 'hata' => 'Kayıt dosyası okunurken hata oluştu.'];
    }

    $veri = json_decode($icerik, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($veri)) {
        return ['ok' => false, 'hata' => 'JSON dosyası bozuk olduğu için mevcut veri korundu ve işlem durduruldu.'];
    }

    return ['ok' => true, 'veri' => $veri];
}

function kayitlari_yaz($kayitlar) {
    $json = json_encode(array_values($kayitlar), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        return false;
    }

    return file_put_contents(KAYIT_DOSYASI, $json, LOCK_EX) !== false;
}

function kayit_indeksi_bul($kayitlar, $id) {
    foreach ($kayitlar as $indeks => $kayit) {
        if (($kayit['id'] ?? '') === $id) {
            return $indeks;
        }
    }
    return -1;
}

// ilk acilista kullanicilar.json yoksa demo hesabi hashleyip olusturuyoruz
function kullanicilari_oku() {
    if (!file_exists(KULLANICI_DOSYASI)) {
        if (!is_dir(__DIR__ . '/veri')) {
            mkdir(__DIR__ . '/veri', 0755, true);
        }

        $varsayilan = [
            [
                'kullanici_adi' => 'teknisyen',
                'ad_soyad' => 'Servis Görevlisi',
                'parola_hash' => password_hash('servis123', PASSWORD_DEFAULT)
            ]
        ];

        $json = json_encode($varsayilan, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        file_put_contents(KULLANICI_DOSYASI, $json, LOCK_EX);
    }

    $icerik = file_get_contents(KULLANICI_DOSYASI);
    if ($icerik === false) {
        return ['ok' => false, 'hata' => 'Kullanıcı dosyası okunamadı.'];
    }

    $veri = json_decode($icerik, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($veri)) {
        return ['ok' => false, 'hata' => 'Kullanıcı dosyası bozuk.'];
    }

    return ['ok' => true, 'veri' => $veri];
}

function tarih_gecerli_mi($tarih) {
    $parcalar = explode('-', $tarih);
    if (count($parcalar) !== 3) {
        return false;
    }

    if (!ctype_digit($parcalar[0]) || !ctype_digit($parcalar[1]) || !ctype_digit($parcalar[2])) {
        return false;
    }

    $yil = (int)$parcalar[0];
    $ay = (int)$parcalar[1];
    $gun = (int)$parcalar[2];

    if ($yil < 2020 || $yil > 2035) {
        return false;
    }

    return checkdate($ay, $gun, $yil);
}

function telefon_gecerli_mi($telefon) {
    $temiz = str_replace([' ', '-', '(', ')'], '', $telefon);
    if (!ctype_digit($temiz)) {
        return false;
    }
    $uzunluk = strlen($temiz);
    return $uzunluk === 10 || $uzunluk === 11;
}

function kayit_dogrula($girdi, $durumlar, $onay_durumlari, $cihaz_turleri, $oncelikler) {
    $hatalar = [];

    $musteri_adi = trim($girdi['musteri_adi'] ?? '');
    $telefon = trim($girdi['telefon'] ?? '');
    $cihaz_turu = trim($girdi['cihaz_turu'] ?? '');
    $cihaz = trim($girdi['cihaz'] ?? '');
    $ariza = trim($girdi['ariza'] ?? '');
    $oncelik = trim($girdi['oncelik'] ?? '');
    $ucret_ham = trim($girdi['ucret'] ?? '');
    $musteri_onayi = trim($girdi['musteri_onayi'] ?? '');
    $durum = trim($girdi['durum'] ?? '');
    $tarih = trim($girdi['tarih'] ?? '');
    $teknisyen_notu = trim($girdi['teknisyen_notu'] ?? '');

    if ($musteri_adi === '') {
        $hatalar[] = 'Müşteri adı boş bırakılamaz.';
    } elseif (mb_strlen($musteri_adi) > 80) {
        $hatalar[] = 'Müşteri adı en fazla 80 karakter olabilir.';
    }

    if ($telefon === '') {
        $hatalar[] = 'Telefon numarası boş bırakılamaz.';
    } elseif (!telefon_gecerli_mi($telefon)) {
        $hatalar[] = 'Geçerli bir telefon numarası girin.';
    }

    if (!in_array($cihaz_turu, $cihaz_turleri, true)) {
        $hatalar[] = 'Geçerli bir cihaz türü seçin.';
    }

    if ($cihaz === '') {
        $hatalar[] = 'Cihaz marka ve model bilgisi boş bırakılamaz.';
    } elseif (mb_strlen($cihaz) > 100) {
        $hatalar[] = 'Cihaz bilgisi en fazla 100 karakter olabilir.';
    }

    if ($ariza === '') {
        $hatalar[] = 'Arıza açıklaması boş bırakılamaz.';
    } elseif (mb_strlen($ariza) > 250) {
        $hatalar[] = 'Arıza açıklaması en fazla 250 karakter olabilir.';
    }

    if (!in_array($oncelik, $oncelikler, true)) {
        $hatalar[] = 'Geçerli bir öncelik düzeyi seçin.';
    }

    $ucret_duzenli = str_replace(',', '.', $ucret_ham);
    $ucret_sayi = 0;
    if ($ucret_duzenli === '') {
        $hatalar[] = 'Fiyat teklifi boş bırakılamaz.';
    } elseif (!is_numeric($ucret_duzenli)) {
        $hatalar[] = 'Fiyat teklifi sayısal bir değer olmalıdır.';
    } else {
        $ucret_sayi = (float)$ucret_duzenli;
        if ($ucret_sayi < 0) {
            $hatalar[] = 'Fiyat teklifi negatif olamaz.';
        }
    }

    if (!in_array($musteri_onayi, $onay_durumlari, true)) {
        $hatalar[] = 'Geçerli bir müşteri onay durumu seçin.';
    }

    if (!in_array($durum, $durumlar, true)) {
        $hatalar[] = 'Geçerli bir onarım durumu seçin.';
    }

    if ($tarih === '') {
        $hatalar[] = 'Kabul tarihi boş bırakılamaz.';
    } elseif (!tarih_gecerli_mi($tarih)) {
        $hatalar[] = 'Geçerli bir kabul tarihi girin.';
    }

    if (mb_strlen($teknisyen_notu) > 300) {
        $hatalar[] = 'Teknisyen notu en fazla 300 karakter olabilir.';
    }

    return [
        'hatalar' => $hatalar,
        'temiz' => [
            'musteri_adi' => $musteri_adi,
            'telefon' => $telefon,
            'cihaz_turu' => $cihaz_turu,
            'cihaz' => $cihaz,
            'ariza' => $ariza,
            'oncelik' => $oncelik,
            'ucret' => $ucret_sayi,
            'musteri_onayi' => $musteri_onayi,
            'durum' => $durum,
            'tarih' => $tarih,
            'teknisyen_notu' => $teknisyen_notu
        ]
    ];
}