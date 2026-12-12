document.addEventListener('DOMContentLoaded', function () {
    const temaBtn = document.getElementById('temaBtn');
    const kayitliTema = localStorage.getItem('servis_tema');

    function temayiUygula(tema) {
        if (tema === 'koyu') {
            document.body.classList.add('koyu');
            if (temaBtn) {
                temaBtn.textContent = 'Açık Tema';
            }
        } else {
            document.body.classList.remove('koyu');
            if (temaBtn) {
                temaBtn.textContent = 'Koyu Tema';
            }
        }
    }

    temayiUygula(kayitliTema === 'koyu' ? 'koyu' : 'acik');

    if (temaBtn) {
        temaBtn.addEventListener('click', function () {
            const yeniTema = document.body.classList.contains('koyu') ? 'acik' : 'koyu';
            localStorage.setItem('servis_tema', yeniTema);
            temayiUygula(yeniTema);
        });
    }

    const durumFiltre = document.getElementById('durumFiltre');
    const turFiltre = document.getElementById('turFiltre');
    const siralamaSecim = document.getElementById('siralamaSecim');
    const aramaKutusu = document.getElementById('aramaKutusu');
    const filtreTemizle = document.getElementById('filtreTemizle');
    const kayitGovde = document.getElementById('kayitGovde');
    const tabloSarici = document.getElementById('tabloSarici');
    const filtreBosMesaj = document.getElementById('filtreBosMesaj');
    const gorunenBilgi = document.getElementById('gorunenBilgi');

    function secenekGecerliMi(selectElemani, deger) {
        return Array.from(selectElemani.options).some(function (opt) {
            return opt.value === deger;
        });
    }

    // once satirlari secilen kurala gore siralayip sonra filtreliyoruz
    function tabloyuGuncelle() {
        if (!kayitGovde) {
            return;
        }

        const satirlar = Array.from(kayitGovde.querySelectorAll('.kayit-satiri'));
        const sira = siralamaSecim ? siralamaSecim.value : 'yeni';

        satirlar.sort(function (a, b) {
            const tarihA = a.getAttribute('data-tarih') || '';
            const tarihB = b.getAttribute('data-tarih') || '';
            const ucretA = parseFloat(a.getAttribute('data-ucret') || '0');
            const ucretB = parseFloat(b.getAttribute('data-ucret') || '0');

            if (sira === 'eski') {
                return tarihA.localeCompare(tarihB);
            }
            if (sira === 'ucret_artan') {
                return ucretA - ucretB;
            }
            if (sira === 'ucret_azalan') {
                return ucretB - ucretA;
            }
            return tarihB.localeCompare(tarihA);
        });

        const seciliDurum = durumFiltre ? durumFiltre.value : 'Tümü';
        const seciliTur = turFiltre ? turFiltre.value : 'Tümü';
        const aranan = aramaKutusu ? aramaKutusu.value.trim().toLocaleLowerCase('tr-TR') : '';
        let gorunenSayisi = 0;

        satirlar.forEach(function (satir) {
            kayitGovde.appendChild(satir);

            const satirDurum = satir.getAttribute('data-durum') || '';
            const satirTur = satir.getAttribute('data-tur') || '';
            const satirArama = satir.getAttribute('data-arama') || '';

            const durumUygun = seciliDurum === 'Tümü' || satirDurum === seciliDurum;
            const turUygun = seciliTur === 'Tümü' || satirTur === seciliTur;
            const aramaUygun = aranan === '' || satirArama.includes(aranan);

            if (durumUygun && turUygun && aramaUygun) {
                satir.style.display = '';
                gorunenSayisi++;
            } else {
                satir.style.display = 'none';
            }
        });

        if (gorunenBilgi) {
            gorunenBilgi.textContent = 'Gösterilen kayıt: ' + gorunenSayisi;
        }

        if (tabloSarici && filtreBosMesaj) {
            if (gorunenSayisi === 0) {
                tabloSarici.classList.add('gizli');
                filtreBosMesaj.classList.remove('gizli');
            } else {
                tabloSarici.classList.remove('gizli');
                filtreBosMesaj.classList.add('gizli');
            }
        }
    }

    if (durumFiltre) {
        const kayitliDurum = localStorage.getItem('servis_durum_filtresi');
        if (kayitliDurum && secenekGecerliMi(durumFiltre, kayitliDurum)) {
            durumFiltre.value = kayitliDurum;
        }

        durumFiltre.addEventListener('change', function () {
            localStorage.setItem('servis_durum_filtresi', durumFiltre.value);
            tabloyuGuncelle();
        });
    }

    if (turFiltre) {
        const kayitliTur = localStorage.getItem('servis_tur_filtresi');
        if (kayitliTur && secenekGecerliMi(turFiltre, kayitliTur)) {
            turFiltre.value = kayitliTur;
        }

        turFiltre.addEventListener('change', function () {
            localStorage.setItem('servis_tur_filtresi', turFiltre.value);
            tabloyuGuncelle();
        });
    }

    if (siralamaSecim) {
        const kayitliSira = localStorage.getItem('servis_siralama');
        if (kayitliSira && secenekGecerliMi(siralamaSecim, kayitliSira)) {
            siralamaSecim.value = kayitliSira;
        }

        siralamaSecim.addEventListener('change', function () {
            localStorage.setItem('servis_siralama', siralamaSecim.value);
            tabloyuGuncelle();
        });
    }

    if (aramaKutusu) {
        aramaKutusu.addEventListener('input', tabloyuGuncelle);
    }

    if (filtreTemizle) {
        filtreTemizle.addEventListener('click', function () {
            if (durumFiltre) {
                durumFiltre.value = 'Tümü';
                localStorage.setItem('servis_durum_filtresi', 'Tümü');
            }
            if (turFiltre) {
                turFiltre.value = 'Tümü';
                localStorage.setItem('servis_tur_filtresi', 'Tümü');
            }
            if (siralamaSecim) {
                siralamaSecim.value = 'yeni';
                localStorage.setItem('servis_siralama', 'yeni');
            }
            if (aramaKutusu) {
                aramaKutusu.value = '';
            }
            tabloyuGuncelle();
        });
    }

    tabloyuGuncelle();
});