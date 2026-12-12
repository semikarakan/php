<?php
require_once 'yardimci.php';
giris_kontrol();

$id = trim($_GET['id'] ?? $_POST['id'] ?? '');
if ($id === '') {
    mesaj_ekle('hata', 'Görüntülenecek kayıt kimliği belirtilmedi.');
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
$indeks = kayit_indeksi_bul($kayitlar, $id);

if ($indeks === -1) {
    mesaj_ekle('hata', 'İstenen servis kaydı bulunamadı.');
    header('Location: index.php');
    exit;
}

$bildirim = mesaj_al();
$hata = '';
$kayit = $kayitlar[$indeks];

// detay sayfasindan hizli durum ve not guncelleme
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $yeni_durum = trim($_POST['durum'] ?? '');
    $yeni_onay = trim($_POST['musteri_onayi'] ?? '');
    $yeni_not = trim($_POST['teknisyen_notu'] ?? '');

    if (!in_array($yeni_durum, $DURUMLAR, true)) {
        $hata = 'Geçerli bir onarım durumu seçin.';
    } elseif (!in_array($yeni_onay, $ONAY_DURUMLARI, true)) {
        $hata = 'Geçerli bir müşteri onay durumu seçin.';
    } elseif (mb_strlen($yeni_not) > 300) {
        $hata = 'Teknisyen notu en fazla 300 karakter olabilir.';
    } else {
        $kayitlar[$indeks]['durum'] = $yeni_durum;
        $kayitlar[$indeks]['musteri_onayi'] = $yeni_onay;
        $kayitlar[$indeks]['teknisyen_notu'] = $yeni_not;

        if (kayitlari_yaz($kayitlar)) {
            mesaj_ekle('basari', 'Durum ve teknisyen notu güncellendi.');
            header('Location: detay.php?id=' . urlencode($id));
            exit;
        } else {
            $hata = 'Güncelleme dosyaya yazılamadı.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Servis Kaydı Detayı - Teknik Servis Takip</title>
    <link rel="stylesheet" href="stil.css">
</head>
<body>
    <header class="ust-bar yazdirma-gizle">
        <div class="kapsayici ust-bar-ic">
            <h1>Servis Kaydı Detayı</h1>
            <div class="ust-islemler">
                <button type="button" id="temaBtn" class="btn btn-ikincil">Koyu Tema</button>
                <button type="button" onclick="window.print()" class="btn btn-ikincil">Fiş Yazdır</button>
                <a href="index.php" class="btn btn-ikincil">Listeye Dön</a>
            </div>
        </div>
    </header>

    <main class="kapsayici dar-kapsayici">
        <?php if ($bildirim !== null): ?>
            <div class="mesaj yazdirma-gizle <?php echo $bildirim['tip'] === 'basari' ? 'mesaj-basari' : 'mesaj-hata'; ?>">
                <?php echo temizle($bildirim['metin']); ?>
            </div>
        <?php endif; ?>

        <?php if ($hata !== ''): ?>
            <div class="mesaj mesaj-hata yazdirma-gizle"><?php echo temizle($hata); ?></div>
        <?php endif; ?>

        <section class="kart">
            <div class="detay-baslik">
                <div>
                    <h2><?php echo temizle($kayit['cihaz'] ?? ''); ?></h2>
                    <span class="kucuk-yazi">Kayıt Kimliği: <?php echo temizle($kayit['id']); ?></span>
                </div>
                <span class="etiket <?php echo ($kayit['oncelik'] ?? '') === 'Acil' ? 'etiket-acil' : ''; ?>">
                    <?php echo temizle($kayit['oncelik'] ?? 'Normal'); ?>
                </span>
            </div>

            <div class="detay-izgara">
                <div class="detay-kutu">
                    <span class="detay-etiket">Müşteri Adı</span>
                    <strong><?php echo temizle($kayit['musteri_adi'] ?? ''); ?></strong>
                </div>
                <div class="detay-kutu">
                    <span class="detay-etiket">Telefon</span>
                    <strong><?php echo temizle($kayit['telefon'] ?? '-'); ?></strong>
                </div>
                <div class="detay-kutu">
                    <span class="detay-etiket">Cihaz Türü</span>
                    <strong><?php echo temizle($kayit['cihaz_turu'] ?? '-'); ?></strong>
                </div>
                <div class="detay-kutu">
                    <span class="detay-etiket">Kabul Tarihi</span>
                    <strong><?php echo temizle($kayit['tarih'] ?? ''); ?></strong>
                </div>
                <div class="detay-kutu">
                    <span class="detay-etiket">Fiyat Teklifi</span>
                    <strong><?php echo para_yaz($kayit['ucret'] ?? 0); ?></strong>
                </div>
                <div class="detay-kutu">
                    <span class="detay-etiket">Müşteri Onayı</span>
                    <strong><?php echo temizle($kayit['musteri_onayi'] ?? ''); ?></strong>
                </div>
                <div class="detay-kutu">
                    <span class="detay-etiket">Onarım Durumu</span>
                    <strong><?php echo temizle($kayit['durum'] ?? ''); ?></strong>
                </div>
            </div>

            <div class="detay-bolum">
                <span class="detay-etiket">Arıza Tespiti ve Yapılacak İşlem</span>
                <p><?php echo temizle($kayit['ariza'] ?? ''); ?></p>
            </div>

            <div class="detay-bolum">
                <span class="detay-etiket">Teknisyen Notu</span>
                <p><?php echo ($kayit['teknisyen_notu'] ?? '') !== '' ? temizle($kayit['teknisyen_notu']) : 'Henüz not eklenmedi.'; ?></p>
            </div>

            <div class="form-butonlar yazdirma-gizle">
                <a href="duzenle.php?id=<?php echo urlencode($kayit['id']); ?>" class="btn btn-ana">Tüm Bilgileri Düzenle</a>
                <form method="post" action="sil.php" class="satir-ici-form" onsubmit="return confirm('Bu kaydı silmek istediğinize emin misiniz?');">
                    <input type="hidden" name="id" value="<?php echo temizle($kayit['id']); ?>">
                    <button type="submit" class="btn btn-tehlike">Kaydı Sil</button>
                </form>
            </div>
        </section>

        <section class="kart yazdirma-gizle">
            <h3 class="alt-baslik">Hızlı Durum Güncelle</h3>
            <form method="post" action="detay.php?id=<?php echo urlencode($id); ?>" class="form-alani">
                <input type="hidden" name="id" value="<?php echo temizle($id); ?>">

                <div class="form-iki-kolon">
                    <div class="form-grup">
                        <label for="durum">Onarım Durumu</label>
                        <select id="durum" name="durum">
                            <?php foreach ($DURUMLAR as $durum): ?>
                                <option value="<?php echo temizle($durum); ?>" <?php echo ($kayit['durum'] ?? '') === $durum ? 'selected' : ''; ?>>
                                    <?php echo temizle($durum); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-grup">
                        <label for="musteri_onayi">Müşteri Onayı</label>
                        <select id="musteri_onayi" name="musteri_onayi">
                            <?php foreach ($ONAY_DURUMLARI as $onay): ?>
                                <option value="<?php echo temizle($onay); ?>" <?php echo ($kayit['musteri_onayi'] ?? '') === $onay ? 'selected' : ''; ?>>
                                    <?php echo temizle($onay); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-grup">
                    <label for="teknisyen_notu">Teknisyen Notu</label>
                    <textarea id="teknisyen_notu" name="teknisyen_notu" rows="2"><?php echo temizle($kayit['teknisyen_notu'] ?? ''); ?></textarea>
                </div>

                <div>
                    <button type="submit" class="btn btn-ana">Durumu Kaydet</button>
                </div>
            </form>
        </section>
    </main>

    <script src="uygulama.js"></script>
</body>
</html>