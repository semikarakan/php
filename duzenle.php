<?php
require_once 'yardimci.php';
giris_kontrol();

$id = trim($_GET['id'] ?? $_POST['id'] ?? '');
if ($id === '') {
    mesaj_ekle('hata', 'Düzenlenecek kayıt kimliği belirtilmedi.');
    header('Location: index.php');
    exit;
}

$okuma = kayitlari_oku();
if (!$okuma['ok']) {
    mesaj_ekle('hata', $okuma['hata']);
    header('Location: index.php');
    exit;
}

$kayitlar = $okuma['veri'];
$bulunan_indeks = kayit_indeksi_bul($kayitlar, $id);

if ($bulunan_indeks === -1) {
    mesaj_ekle('hata', 'Düzenlenmek istenen kayıt bulunamadı.');
    header('Location: index.php');
    exit;
}

$hatalar = [];
$mevcut = $kayitlar[$bulunan_indeks];
$form = [
    'musteri_adi' => $mevcut['musteri_adi'] ?? '',
    'telefon' => $mevcut['telefon'] ?? '',
    'cihaz_turu' => $mevcut['cihaz_turu'] ?? 'Laptop',
    'cihaz' => $mevcut['cihaz'] ?? '',
    'ariza' => $mevcut['ariza'] ?? '',
    'oncelik' => $mevcut['oncelik'] ?? 'Normal',
    'ucret' => (string)($mevcut['ucret'] ?? '0'),
    'musteri_onayi' => $mevcut['musteri_onayi'] ?? 'Beklemede',
    'durum' => $mevcut['durum'] ?? 'Arıza Tespiti',
    'tarih' => $mevcut['tarih'] ?? date('Y-m-d'),
    'teknisyen_notu' => $mevcut['teknisyen_notu'] ?? ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = [
        'musteri_adi' => $_POST['musteri_adi'] ?? '',
        'telefon' => $_POST['telefon'] ?? '',
        'cihaz_turu' => $_POST['cihaz_turu'] ?? '',
        'cihaz' => $_POST['cihaz'] ?? '',
        'ariza' => $_POST['ariza'] ?? '',
        'oncelik' => $_POST['oncelik'] ?? '',
        'ucret' => $_POST['ucret'] ?? '',
        'musteri_onayi' => $_POST['musteri_onayi'] ?? '',
        'durum' => $_POST['durum'] ?? '',
        'tarih' => $_POST['tarih'] ?? '',
        'teknisyen_notu' => $_POST['teknisyen_notu'] ?? ''
    ];

    $kontrol = kayit_dogrula($form, $DURUMLAR, $ONAY_DURUMLARI, $CIHAZ_TURLERI, $ONCELIKLER);
    $hatalar = $kontrol['hatalar'];

    if (count($hatalar) === 0) {
        $guncel = $kontrol['temiz'];
        $guncel['id'] = $id;
        $kayitlar[$bulunan_indeks] = $guncel;

        if (kayitlari_yaz($kayitlar)) {
            mesaj_ekle('basari', 'Servis kaydı güncellendi.');
            header('Location: index.php');
            exit;
        } else {
            $hatalar[] = 'Güncelleme dosyaya yazılamadı.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kayıt Düzenle - Teknik Servis Takip</title>
    <link rel="stylesheet" href="stil.css">
</head>
<body>
    <header class="ust-bar">
        <div class="kapsayici ust-bar-ic">
            <h1>Servis Kaydını Düzenle</h1>
            <div class="ust-islemler">
                <button type="button" id="temaBtn" class="btn btn-ikincil">Koyu Tema</button>
                <a href="detay.php?id=<?php echo urlencode($id); ?>" class="btn btn-ikincil">Detaya Dön</a>
                <a href="index.php" class="btn btn-ikincil">Listeye Dön</a>
            </div>
        </div>
    </header>

    <main class="kapsayici dar-kapsayici">
        <section class="kart">
            <?php if (count($hatalar) > 0): ?>
                <div class="mesaj mesaj-hata">
                    <ul class="hata-listesi">
                        <?php foreach ($hatalar as $hata): ?>
                            <li><?php echo temizle($hata); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="duzenle.php?id=<?php echo urlencode($id); ?>" class="form-alani">
                <input type="hidden" name="id" value="<?php echo temizle($id); ?>">

                <div class="form-iki-kolon">
                    <div class="form-grup">
                        <label for="musteri_adi">Müşteri Adı Soyadı</label>
                        <input type="text" id="musteri_adi" name="musteri_adi" value="<?php echo temizle($form['musteri_adi']); ?>" required>
                    </div>

                    <div class="form-grup">
                        <label for="telefon">Telefon</label>
                        <input type="text" id="telefon" name="telefon" value="<?php echo temizle($form['telefon']); ?>" required>
                    </div>
                </div>

                <div class="form-iki-kolon">
                    <div class="form-grup">
                        <label for="cihaz_turu">Cihaz Türü</label>
                        <select id="cihaz_turu" name="cihaz_turu">
                            <?php foreach ($CIHAZ_TURLERI as $tur): ?>
                                <option value="<?php echo temizle($tur); ?>" <?php echo $form['cihaz_turu'] === $tur ? 'selected' : ''; ?>>
                                    <?php echo temizle($tur); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-grup">
                        <label for="oncelik">Öncelik</label>
                        <select id="oncelik" name="oncelik">
                            <?php foreach ($ONCELIKLER as $oncelik): ?>
                                <option value="<?php echo temizle($oncelik); ?>" <?php echo $form['oncelik'] === $oncelik ? 'selected' : ''; ?>>
                                    <?php echo temizle($oncelik); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-grup">
                    <label for="cihaz">Cihaz Marka / Model</label>
                    <input type="text" id="cihaz" name="cihaz" value="<?php echo temizle($form['cihaz']); ?>" required>
                </div>

                <div class="form-grup">
                    <label for="ariza">Arıza Tespiti ve Yapılacak İşlem</label>
                    <textarea id="ariza" name="ariza" rows="3" required><?php echo temizle($form['ariza']); ?></textarea>
                </div>

                <div class="form-iki-kolon">
                    <div class="form-grup">
                        <label for="ucret">Fiyat Teklifi (TL)</label>
                        <input type="text" id="ucret" name="ucret" inputmode="decimal" value="<?php echo temizle($form['ucret']); ?>" required>
                    </div>

                    <div class="form-grup">
                        <label for="tarih">Kabul Tarihi</label>
                        <input type="date" id="tarih" name="tarih" value="<?php echo temizle($form['tarih']); ?>" required>
                    </div>
                </div>

                <div class="form-iki-kolon">
                    <div class="form-grup">
                        <label for="musteri_onayi">Müşteri Onayı</label>
                        <select id="musteri_onayi" name="musteri_onayi">
                            <?php foreach ($ONAY_DURUMLARI as $onay): ?>
                                <option value="<?php echo temizle($onay); ?>" <?php echo $form['musteri_onayi'] === $onay ? 'selected' : ''; ?>>
                                    <?php echo temizle($onay); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-grup">
                        <label for="durum">Onarım Durumu</label>
                        <select id="durum" name="durum">
                            <?php foreach ($DURUMLAR as $durum): ?>
                                <option value="<?php echo temizle($durum); ?>" <?php echo $form['durum'] === $durum ? 'selected' : ''; ?>>
                                    <?php echo temizle($durum); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-grup">
                    <label for="teknisyen_notu">Teknisyen Notu (İsteğe bağlı)</label>
                    <textarea id="teknisyen_notu" name="teknisyen_notu" rows="2"><?php echo temizle($form['teknisyen_notu']); ?></textarea>
                </div>

                <div class="form-butonlar">
                    <button type="submit" class="btn btn-ana">Değişiklikleri Kaydet</button>
                    <a href="index.php" class="btn btn-ikincil">Vazgeç</a>
                </div>
            </form>
        </section>
    </main>

    <script src="uygulama.js"></script>
</body>
</html>