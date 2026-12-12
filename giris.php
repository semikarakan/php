<?php
require_once 'yardimci.php';

if (!empty($_SESSION['kullanici_adi'])) {
    header('Location: index.php');
    exit;
}

$hata = '';
$bilgi = '';$kullanici_adi = '';

if (isset($_GET['cikis']) && $_GET['cikis'] === '1') {$bilgi = 'Oturum güvenli şekilde kapatıldı.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kullanici_adi = trim($_POST['kullanici_adi'] ?? '');
    $parola =$_POST['parola'] ?? '';

    if ($kullanici_adi === '' || $parola === '') {$hata = 'Kullanıcı adı ve parola alanları boş bırakılamaz.';
    } else {
        $sonuc = kullanicilari_oku();

        if (!$sonuc['ok']) {
            $hata =$sonuc['hata'];
        } else {
            $eslesti = null;
            foreach ($sonuc['veri'] as$kullanici) {
                if ($kullanici['kullanici_adi'] ===$kullanici_adi && password_verify($parola,$kullanici['parola_hash'])) {
                    $eslesti =$kullanici;
                    break;
                }
            }

            if ($eslesti !== null) {
                session_regenerate_id(true);
                $_SESSION['kullanici_adi'] =$eslesti['kullanici_adi'];
                $_SESSION['ad_soyad'] =$eslesti['ad_soyad'];
                mesaj_ekle('basari', 'Hoş geldiniz, ' . $eslesti['ad_soyad'] . '.');
                header('Location: index.php');
                exit;
            } else {
                $hata = 'Kullanıcı adı veya parola hatalı.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap - Teknik Servis Takip</title>
    <link rel="stylesheet" href="stil.css">
</head>
<body>
    <div class="giris-kapsayici">
        <div class="kart">
            <div class="giris-ust">
                <h1>Teknik Servis Takip</h1>
                
            </div>
            <p class="alt-yazi">Atölye iş kayıtlarını yönetmek için personel hesabınızla giriş yapın.</p>

            <?php if ($bilgi !== ''): ?>
                <div class="mesaj mesaj-basari"><?php echo temizle($bilgi); ?></div>
            <?php endif; ?>

            <?php if ($hata !== ''): ?>
                <div class="mesaj mesaj-hata"><?php echo temizle($hata); ?></div>
            <?php endif; ?>

            <form method="post" action="giris.php" class="form-alani">
                <div class="form-grup">
                    <label for="kullanici_adi">Kullanıcı Adı</label>
                    <input type="text" id="kullanici_adi" name="kullanici_adi" value="<?php echo temizle($kullanici_adi); ?>" required>
                </div>

                <div class="form-grup">
                    <label for="parola">Parola</label>
                    <input type="password" id="parola" name="parola" required>
                </div>

                <button type="submit" class="btn btn-ana tam-genislik">Giriş Yap</button>
            </form>

            
        </div>
    </div>

    <script src="uygulama.js"></script>
</body>
</html>