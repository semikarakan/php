<?php
require_once 'yardimci.php';
giris_kontrol();

$bildirim = mesaj_al();
$okuma = kayitlari_oku();
$dosya_hatasi = '';
$kayitlar = [];

if (!$okuma['ok']) {
    $dosya_hatasi = $okuma['hata'];
} else {
    $kayitlar = $okuma['veri'];
}

$toplam_is = count($kayitlar);
$onarimda_sayisi = 0;
$bekleyen_sayisi = 0;
$onayli_toplam = 0;

foreach ($kayitlar as $k) {
    $durum = $k['durum'] ?? '';
    if ($durum === 'Onarımda') {
        $onarimda_sayisi++;
    }
    if ($durum === 'Arıza Tespiti' || $durum === 'Teklif Bekliyor') {
        $bekleyen_sayisi++;
    }
    if (($k['musteri_onayi'] ?? '') === 'Onaylandı') {
        $onayli_toplam += (float)($k['ucret'] ?? 0);
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teknik Servis İş Takibi</title>
    <link rel="stylesheet" href="stil.css">
</head>
<body>
    <header class="ust-bar">
        <div class="kapsayici ust-bar-ic">
            <div>
                <h1>Teknik Servis İş Takibi</h1>
                <span class="kullanici-bilgi">Oturum: <?php echo temizle($_SESSION['ad_soyad'] ?? $_SESSION['kullanici_adi']); ?></span>
            </div>
            <div class="ust-islemler">
                <button type="button" id="temaBtn" class="btn btn-ikincil">Koyu Tema</button>
                <a href="ekle.php" class="btn btn-ana">Yeni Kayıt Ekle</a>
                <a href="cikis.php" class="btn btn-tehlike">Çıkış Yap</a>
            </div>
        </div>
    </header>

    <main class="kapsayici">
        <?php if ($bildirim !== null): ?>
            <div class="mesaj <?php echo $bildirim['tip'] === 'basari' ? 'mesaj-basari' : 'mesaj-hata'; ?>">
                <?php echo temizle($bildirim['metin']); ?>
            </div>
        <?php endif; ?>

        <?php if ($dosya_hatasi !== ''): ?>
            <div class="mesaj mesaj-hata"><?php echo temizle($dosya_hatasi); ?></div>
        <?php else: ?>
            <section class="ozet-cubugu">
                <div class="ozet-kart">
                    <span class="ozet-etiket">Toplam Kayıt</span>
                    <strong class="ozet-sayi"><?php echo $toplam_is; ?></strong>
                </div>
                <div class="ozet-kart">
                    <span class="ozet-etiket">Onarımda</span>
                    <strong class="ozet-sayi"><?php echo $onarimda_sayisi; ?></strong>
                </div>
                <div class="ozet-kart">
                    <span class="ozet-etiket">Tespit / Teklif Bekleyen</span>
                    <strong class="ozet-sayi"><?php echo $bekleyen_sayisi; ?></strong>
                </div>
                <div class="ozet-kart">
                    <span class="ozet-etiket">Onaylı İş Tutarı</span>
                    <strong class="ozet-sayi"><?php echo para_yaz($onayli_toplam); ?></strong>
                </div>
            </section>

            <section class="filtre-alani kart">
                <div class="filtre-grup">
                    <label for="durumFiltre">Durum</label>
                    <select id="durumFiltre">
                        <option value="Tümü">Tümü</option>
                        <?php foreach ($DURUMLAR as $durum): ?>
                            <option value="<?php echo temizle($durum); ?>"><?php echo temizle($durum); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filtre-grup">
                    <label for="turFiltre">Cihaz Türü</label>
                    <select id="turFiltre">
                        <option value="Tümü">Tümü</option>
                        <?php foreach ($CIHAZ_TURLERI as $tur): ?>
                            <option value="<?php echo temizle($tur); ?>"><?php echo temizle($tur); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filtre-grup">
                    <label for="siralamaSecim">Sıralama</label>
                    <select id="siralamaSecim">
                        <option value="yeni">Tarih: Yeniden Eskiye</option>
                        <option value="eski">Tarih: Eskiden Yeniye</option>
                        <option value="ucret_azalan">Ücret: Yüksekten Düşüğe</option>
                        <option value="ucret_artan">Ücret: Düşükten Yükseğe</option>
                    </select>
                </div>

                <div class="filtre-grup filtre-buyuk">
                    <label for="aramaKutusu">Ara</label>
                    <input type="text" id="aramaKutusu" placeholder="Müşteri, cihaz, arıza veya telefon...">
                </div>

                <div class="filtre-buton">
                    <button type="button" id="filtreTemizle" class="btn btn-ikincil">Sıfırla</button>
                </div>
            </section>

            <section class="kart">
                <?php if (count($kayitlar) === 0): ?>
                    <p class="bos-mesaj">Henüz kayıt eklenmedi.</p>
                <?php else: ?>
                    <div class="tablo-ust">
                        <span id="gorunenBilgi" class="alt-yazi">Gösterilen kayıt: <?php echo $toplam_is; ?></span>
                    </div>
                    <div class="tablo-sarici" id="tabloSarici">
                        <table>
                            <thead>
                                <tr>
                                    <th>Tarih</th>
                                    <th>Müşteri</th>
                                    <th>Cihaz</th>
                                    <th>Arıza Özeti</th>
                                    <th>Öncelik</th>
                                    <th>Teklif</th>
                                    <th>Durum</th>
                                    <th>İşlemler</th>
                                </tr>
                            </thead>
                            <tbody id="kayitGovde">
                                <?php foreach ($kayitlar as $kayit): ?>
                                    <?php
                                        $arama_metni = mb_strtolower(
                                            ($kayit['musteri_adi'] ?? '') . ' ' .
                                            ($kayit['telefon'] ?? '') . ' ' .
                                            ($kayit['cihaz'] ?? '') . ' ' .
                                            ($kayit['cihaz_turu'] ?? '') . ' ' .
                                            ($kayit['ariza'] ?? ''),
                                            'UTF-8'
                                        );
                                        $oncelik = $kayit['oncelik'] ?? 'Normal';
                                    ?>
                                    <tr class="kayit-satiri"
                                        data-durum="<?php echo temizle($kayit['durum'] ?? ''); ?>"
                                        data-tur="<?php echo temizle($kayit['cihaz_turu'] ?? ''); ?>"
                                        data-tarih="<?php echo temizle($kayit['tarih'] ?? ''); ?>"
                                        data-ucret="<?php echo temizle((string)($kayit['ucret'] ?? 0)); ?>"
                                        data-arama="<?php echo temizle($arama_metni); ?>">
                                        <td class="tek-satir"><?php echo temizle($kayit['tarih'] ?? ''); ?></td>
                                        <td>
                                            <strong><?php echo temizle($kayit['musteri_adi'] ?? ''); ?></strong>
                                            <div class="kucuk-yazi"><?php echo temizle($kayit['telefon'] ?? ''); ?></div>
                                        </td>
                                        <td>
                                            <?php echo temizle($kayit['cihaz'] ?? ''); ?>
                                            <div class="kucuk-yazi"><?php echo temizle($kayit['cihaz_turu'] ?? ''); ?></div>
                                        </td>
                                        <td><?php echo temizle($kayit['ariza'] ?? ''); ?></td>
                                        <td>
                                            <span class="etiket <?php echo $oncelik === 'Acil' ? 'etiket-acil' : ''; ?>">
                                                <?php echo temizle($oncelik); ?>
                                            </span>
                                        </td>
                                        <td class="tek-satir">
                                            <?php echo para_yaz($kayit['ucret'] ?? 0); ?>
                                            <div class="kucuk-yazi"><?php echo temizle($kayit['musteri_onayi'] ?? ''); ?></div>
                                        </td>
                                        <td><span class="etiket"><?php echo temizle($kayit['durum'] ?? ''); ?></span></td>
                                        <td class="islem-hucre">
                                            <a href="detay.php?id=<?php echo urlencode($kayit['id']); ?>" class="btn btn-kucuk btn-ikincil">Detay</a>
                                            <a href="duzenle.php?id=<?php echo urlencode($kayit['id']); ?>" class="btn btn-kucuk btn-ikincil">Düzenle</a>
                                            <form method="post" action="sil.php" class="satir-ici-form" onsubmit="return confirm('Bu kaydı silmek istediğinize emin misiniz?');">
                                                <input type="hidden" name="id" value="<?php echo temizle($kayit['id']); ?>">
                                                <button type="submit" class="btn btn-kucuk btn-tehlike">Sil</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p id="filtreBosMesaj" class="bos-mesaj gizli">Uygun kayıt bulunamadı.</p>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>

    <script src="uygulama.js"></script>
</body>
</html>