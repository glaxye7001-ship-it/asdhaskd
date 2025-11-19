document.addEventListener("DOMContentLoaded", function () {

    // ===== 1. MOBİL MENU AÇMA/KAPATMA =====
    const mobilMenuAcButon = document.getElementById('mobil-menu-ac');
    const mobilMenuKapatButon = document.getElementById('mobil-menu-kapat');
    const mobilMenuPanel = document.getElementById('mobil-menu-panel');

    if (mobilMenuAcButon) {
        mobilMenuAcButon.addEventListener('click', () => mobilMenuPanel.classList.add('aktif'));
    }
    if (mobilMenuKapatButon) {
        mobilMenuKapatButon.addEventListener('click', () => mobilMenuPanel.classList.remove('aktif'));
    }

    // ===== 2. HERO SLIDER İŞLEVSELLİĞİ =====
    const slides = document.querySelectorAll('.slide');
    const prevButon = document.getElementById('prev-slide');
    const nextButon = document.getElementById('next-slide');

    let mevcutSlide = 0;
    const toplamSlide = slides.length;
    let slideInterval;

    function slideGoster(index) {
        slides.forEach(slide => slide.classList.remove('aktif-slide'));
        if (slides[index]) {
            slides[index].classList.add('aktif-slide');
        }
    }
    function sonrakiSlide() {
        mevcutSlide = (mevcutSlide + 1) % toplamSlide;
        slideGoster(mevcutSlide);
    }
    function oncekiSlide() {
        mevcutSlide = (mevcutSlide - 1 + toplamSlide) % toplamSlide;
        slideGoster(mevcutSlide);
    }
    function otomatikOynat() {
        clearInterval(slideInterval);
        slideInterval = setInterval(sonrakiSlide, 7000);
    }

    if (nextButon) {
        nextButon.addEventListener('click', () => { sonrakiSlide(); otomatikOynat(); });
    }
    if (prevButon) {
        prevButon.addEventListener('click', () => { oncekiSlide(); otomatikOynat(); });
    }
    if (slides.length > 0) {
        slideGoster(mevcutSlide);
        otomatikOynat();
    }

    // ===== 3. MOBİL MENU DROPDOWN TIKLAMASI =====
    document.querySelectorAll('.mobil-dropdown-tetikleyici').forEach(tetikleyici => {
        tetikleyici.addEventListener('click', function (e) {
            e.preventDefault();
            this.parentElement.classList.toggle('aktif');
        });
    });


    // ===== 4. ÇOKLU GERİ SAYIM SAYACI YÖNETİCİSİ =====
    function geriSayimBaslat(sayacElementi, hedefTarihString) {
        const hedefTarih = new Date(hedefTarihString).getTime();
        const gunEl = sayacElementi.querySelector('.gun');
        const saatEl = sayacElementi.querySelector('.saat');
        const dakikaEl = sayacElementi.querySelector('.dakika');
        const saniyeEl = sayacElementi.querySelector('.saniye');

        if (isNaN(hedefTarih)) {
            console.error("Geçersiz hedef tarih:", sayacElementi);
            return;
        }
        if (!saatEl || !dakikaEl || !saniyeEl) {
            console.error("Sayaç elementleri eksik:", sayacElementi);
            return;
        }

        const sayacInterval = setInterval(() => {
            const simdi = new Date().getTime();
            const kalanSure = hedefTarih - simdi;

            // -------- GÜNCELLEME BURADA --------
            if (kalanSure < 0) {
                clearInterval(sayacInterval);

                // 1. Sayaç metnini "Fırsat Bitti" olarak ayarla
                sayacElementi.innerHTML = "<span style='color:var(--indirim-etiket-rengi); font-weight:600;'>Fırsat Bitti!</span>";

                // 2. Sayacın ait olduğu ana ürün kartını bul
                const urunKarti = sayacElementi.closest('.urun-kart-yeni');

                if (urunKarti) {
                    // 3. Kartın içindeki "Fırsatı Yakala" butonunu bul
                    const sepetButonu = urunKarti.querySelector('.buton-sepet-kart');

                    if (sepetButonu) {
                        // 4. Butonu devre dışı bırak ve metnini değiştir
                        sepetButonu.disabled = true;
                        sepetButonu.innerText = 'Fırsat Bitti';
                        // Butonun stilini de soluklaştırabiliriz:
                        sepetButonu.style.backgroundColor = '#aaa';
                        sepetButonu.style.cursor = 'not-allowed';
                    }

                    // 5. (Opsiyonel) Karttan özel kampanya stilini kaldır
                    urunKarti.classList.remove('urun-kart-kampanya');
                }

                return; // interval'i durdur
            }
            // -------- GÜNCELLEME SONU --------

            const gun = Math.floor(kalanSure / (1000 * 60 * 60 * 24));
            let saat = Math.floor((kalanSure % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const dakika = Math.floor((kalanSure % (1000 * 60 * 60)) / (1000 * 60));
            const saniye = Math.floor((kalanSure % (1000 * 60)) / 1000);

            if (gunEl) {
                gunEl.innerText = String(gun).padStart(2, '0');
                saatEl.innerText = String(saat).padStart(2, '0');
            } else {
                saat = saat + (gun * 24);
                saatEl.innerText = String(saat).padStart(2, '0');
            }

            dakikaEl.innerText = String(dakika).padStart(2, '0');
            saniyeEl.innerText = String(saniye).padStart(2, '0');

        }, 1000);
    }

    // --- Tüm Sayaçları Başlat ---
    const anaSayac = document.getElementById('ana-geri-sayim');
    if (anaSayac && anaSayac.dataset.hedefTarih) {
        geriSayimBaslat(anaSayac, anaSayac.dataset.hedefTarih);
    }
    const kartSayacları = document.querySelectorAll('.kart-geri-sayim');
    kartSayacları.forEach(sayac => {
        if (sayac.dataset.hedefTarih) {
            geriSayimBaslat(sayac, sayac.dataset.hedefTarih);
        }
    });


    // ===== 5. HIZLI BAKIŞ (MODAL) İŞLEVSELLİĞİ =====
    function hizliBakisModalIslemleri() {
        const modalArkaplan = document.getElementById('hizli-bakis-modal');
        const modalKapatButon = document.getElementById('modal-kapat-buton');
        const hizliBakisTetikleyiciler = document.querySelectorAll('.hizli-bakis-tetikleyici');

        if (!modalArkaplan) return;

        hizliBakisTetikleyiciler.forEach(buton => {
            buton.addEventListener('click', (e) => {
                e.preventDefault();
                modalArkaplan.classList.add('modal-goster');
            });
        });

        if (modalKapatButon) {
            modalKapatButon.addEventListener('click', () => {
                modalArkaplan.classList.remove('modal-goster');
            });
        }
        modalArkaplan.addEventListener('click', (e) => {
            if (e.target === modalArkaplan) {
                modalArkaplan.classList.remove('modal-goster');
            }
        });
    }

    // ===== 6. YUKARI ÇIK BUTONU İŞLEVSELLİĞİ =====
    function yukariCikButonIslemleri() {
        const yukariCikButon = document.getElementById('yukari-cik-buton');
        if (!yukariCikButon) return;

        window.onscroll = () => {
            if (document.body.scrollTop > 100 || document.documentElement.scrollTop > 100) {
                yukariCikButon.classList.add('goster');
            } else {
                yukariCikButon.classList.remove('goster');
            }
        };

        yukariCikButon.addEventListener('click', () => {
            document.body.scrollTop = 0;
            document.documentElement.scrollTop = 0;
        });
    }

    // ===== 7. MOBİL FİLTRE PANELİ AÇ/KAPAT (urunler.html için) =====
    function mobilFiltrePaneli() {
        const filtreAcButon = document.getElementById('filtre-ac-buton');
        const filtreKapatButon = document.getElementById('filtre-kapat-buton');
        const filtrePanel = document.getElementById('filtre-panel');
        const filtreArkaplan = document.getElementById('filtre-arkaplan-id');

        if (filtreAcButon) {
            filtreAcButon.addEventListener('click', () => {
                filtrePanel.classList.add('aktif');
                filtreArkaplan.classList.add('aktif');
            });
        }
        if (filtreKapatButon) {
            filtreKapatButon.addEventListener('click', () => {
                filtrePanel.classList.remove('aktif');
                filtreArkaplan.classList.remove('aktif');
            });
        }
        if (filtreArkaplan) {
            filtreArkaplan.addEventListener('click', () => {
                filtrePanel.classList.remove('aktif');
                filtreArkaplan.classList.remove('aktif');
            });
        }
    }

    // ===== 8. FİLTRE GRUBU AÇILIR/KAPANIR (urunler.html için) =====
    function filtreGrubuToggle() {
        const filtreBasliklari = document.querySelectorAll('.filtre-baslik');

        filtreBasliklari.forEach(baslik => {
            baslik.addEventListener('click', () => {
                const filtreGrubu = baslik.parentElement;
                filtreGrubu.classList.toggle('aktif');
            });
        });
    }

    // ===== 9. ÜRÜN GALERİSİ (urun-detay.html için) =====
    function urunGalerisi() {
        const anaGorsel = document.getElementById('ana-gorsel-img');
        const secenekler = document.querySelectorAll('.galeri-secenek');

        if (!anaGorsel || secenekler.length === 0) return;

        secenekler.forEach(secenek => {
            secenek.addEventListener('click', function () {
                anaGorsel.src = this.dataset.buyukResim;
                secenekler.forEach(s => s.classList.remove('aktif'));
                this.classList.add('aktif');
            });
        });
    }

    // ===== 10. MİKTAR SEÇİCİ (urun-detay.html için) =====
    function miktarSecici() {
        const miktarButonlari = document.querySelectorAll('.miktar-btn');
        const miktarInput = document.getElementById('miktar-input');

        if (!miktarInput || miktarButonlari.length === 0) return;

        miktarButonlari.forEach(buton => {
            buton.addEventListener('click', function () {
                const aksiyon = this.dataset.aksiyon;
                let mevcutDeger = parseInt(miktarInput.value);

                if (aksiyon === 'arttir') {
                    mevcutDeger++;
                } else if (aksiyon === 'azalt' && mevcutDeger > 1) {
                    mevcutDeger--;
                }

                miktarInput.value = mevcutDeger;
            });
        });
    }

    // ===== 11. TAB SEKMELERİ (Detay sayfaları için) =====
    function detayTablari() {
        const tabLinkler = document.querySelectorAll('.tab-link');
        const tabIcerikleri = document.querySelectorAll('.tab-icerik-paneli');

        if (tabLinkler.length === 0) return;

        tabLinkler.forEach(link => {
            link.addEventListener('click', function (e) {
                e.preventDefault();
                const hedefTab = this.dataset.tab;

                tabLinkler.forEach(l => l.classList.remove('aktif'));
                tabIcerikleri.forEach(p => p.classList.remove('aktif'));

                this.classList.add('aktif');
                const hedefIcerik = document.getElementById('tab-' + hedefTab);
                if (hedefIcerik) {
                    hedefIcerik.classList.add('aktif');
                }
            });
        });
    }

    // ===== 12. RESİM YAKINLAŞTIRMA (urun-detay.html için) =====
    function resimYakinlastirma() {
        const anaGorselKapsayici = document.querySelector('.ana-gorsel');
        const anaGorsel = document.getElementById('ana-gorsel-img');
        const lens = document.getElementById('buyutec-lens');

        if (!anaGorselKapsayici || !anaGorsel || !lens) return;

        const zoomRatio = 2;

        const updateLens = () => {
            lens.style.backgroundImage = `url(${anaGorsel.src})`;
            lens.style.backgroundSize = `${anaGorsel.width * zoomRatio}px ${anaGorsel.height * zoomRatio}px`;
        };

        anaGorselKapsayici.addEventListener('mouseenter', () => {
            updateLens();
            lens.style.display = 'block';
        });

        anaGorselKapsayici.addEventListener('mouseleave', () => {
            lens.style.display = 'none';
        });

        anaGorselKapsayici.addEventListener('mousemove', (e) => {
            const rect = anaGorselKapsayici.getBoundingClientRect();
            let x = e.clientX - rect.left;
            let y = e.clientY - rect.top;

            let lensX = x - lens.offsetWidth / 2;
            let lensY = y - lens.offsetHeight / 2;

            if (lensX < 0) lensX = 0;
            if (lensY < 0) lensY = 0;
            if (lensX > anaGorsel.width - lens.offsetWidth) lensX = anaGorsel.width - lens.offsetWidth;
            if (lensY > anaGorsel.height - lens.offsetHeight) lensY = anaGorsel.height - lens.offsetHeight;

            lens.style.left = `${lensX}px`;
            lens.style.top = `${lensY}px`;

            let bgX = -(x * zoomRatio - lens.offsetWidth / 2);
            let bgY = -(y * zoomRatio - lens.offsetHeight / 2);

            lens.style.backgroundPosition = `${bgX}px ${bgY}px`;
        });

        document.querySelectorAll('.galeri-secenek').forEach(secenek => {
            secenek.addEventListener('click', () => {
                setTimeout(updateLens, 50);
            });
        });
    }

    // ===== 13. RESİM LIGHTBOX (urun-detay.html için) =====
    function resimLightbox() {
        const tetikleyiciResim = document.getElementById('ana-gorsel-img');
        const lightbox = document.getElementById('urun-lightbox');
        const lightboxResim = document.getElementById('lightbox-resim');
        const kapatButon = document.getElementById('lightbox-kapat-buton');

        if (!tetikleyiciResim || !lightbox || !lightboxResim || !kapatButon) return;

        tetikleyiciResim.addEventListener('click', function () {
            lightboxResim.src = this.src;
            lightbox.classList.add('aktif');
        });

        kapatButon.addEventListener('click', function () {
            lightbox.classList.remove('aktif');
        });

        lightbox.addEventListener('click', function (e) {
            if (e.target === lightbox) {
                lightbox.classList.remove('aktif');
            }
        });
    }

    // ===== 14. YENİ: HİZMET EK PAKET FİYAT GÜNCELLEME =====
    function ekPaketFiyatGuncelle() {
        const fiyatPaneli = document.querySelector('.hizmet-fiyat-paneli');
        const toplamFiyatGosterge = document.getElementById('guncel-toplam-fiyat');
        const ekPaketler = document.querySelectorAll('.ek-paket-checkbox');

        if (!fiyatPaneli || !toplamFiyatGosterge || ekPaketler.length === 0) return;

        // Fiyatı hesaplayan ana fonksiyon
        const hesapla = () => {
            // 1. Ana Fiyatı al
            let toplamFiyat = parseFloat(fiyatPaneli.dataset.anaFiyat);

            // 2. Seçili olan tüm ek paketleri bul
            document.querySelectorAll('.ek-paket-checkbox:checked').forEach(paket => {
                // 3. Her birinin fiyatını toplama ekle
                toplamFiyat += parseFloat(paket.dataset.fiyat);
            });

            // 4. Fiyatı formatla ve göstergeye yaz
            // (1234.5 -> 1.234,50 ₺) - Şimdilik basit format
            toplamFiyatGosterge.innerText = `${toplamFiyat.toFixed(2).replace('.', ',')} ₺`;
        };

        // Her bir checkbox'a tıklama (değişme) olayı ekle
        ekPaketler.forEach(checkbox => {
            checkbox.addEventListener('change', hesapla);
        });

        // Sayfa yüklendiğinde de ilk hesaplamayı yap (ana fiyatı göstermek için)
        hesapla();
    }


    // --- Tüm Fonksiyonları Çağır ---
    hizliBakisModalIslemleri();
    yukariCikButonIslemleri();
    mobilFiltrePaneli();
    filtreGrubuToggle();
    urunGalerisi();
    miktarSecici();
    detayTablari();
    resimYakinlastirma();
    resimLightbox();
    ekPaketFiyatGuncelle(); // Yeni eklendi
});