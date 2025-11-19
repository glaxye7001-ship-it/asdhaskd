<?php

// Uygulamanın sadece bu dosya üzerinden çalıştığını belirten güvenlik sabiti
define('APP_RUNNING', true);

// Projenin ana dizin yolu
define('BASE_PATH', __DIR__);

// Gerekli dosyaları dahil et
require_once BASE_PATH . '/config.php';
require_once BASE_PATH . '/helpers.php';

// Güvenlik Başlıkları
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');

// Otomatik Sınıf Yükleyici (Autoloader)
spl_autoload_register(function ($class) {
    $classFile = BASE_PATH . '/' . str_replace('\\', '/', $class) . '.php';
    if (file_exists($classFile)) {
        require_once $classFile;
    }
});

// Gerekli Modelleri "use" ile bildir (Otomatik giriş için)
use App\Models\AuthToken;
use App\Models\User;
use App\Core\Session; // Session'ı da use ile bildirmek iyi bir pratiktir

// Güvenli Oturum Başlatma
Session::start();


// ==========================================================
// === YENİ: "BENİ HATIRLA" OTOMATİK GİRİŞ KONTROLÜ ===
// ==========================================================
// Kullanıcı zaten giriş yapmadıysa VE "Beni Hatırla" çerezi varsa
if (!Session::has('kullanici_id') && isset($_COOKIE['remember_token'])) {

    // Çerezi güvenli bir şekilde ayır
    @list($secici, $dogrulayici) = explode(':', $_COOKIE['remember_token'], 2);

    if ($secici && $dogrulayici) {
        $authTokenModel = new AuthToken();

        // Veritabanından token'ı doğrula
        $kullaniciId = $authTokenModel->validateToken($secici, $dogrulayici);

        if ($kullaniciId) {
            // Token geçerli! Kullanıcıyı bul
            $userModel = new User();
            $kullanici = $userModel->findById($kullaniciId);

            if ($kullanici) {
                // Kullanıcı bulundu. Otomatik giriş yaptır (Silent Login)

                // 1. Session'ı yenile (Güvenlik)
                Session::regenerate();

                // 2. Session verilerini ayarla
                Session::set('kullanici_id', $kullanici['id']);
                Session::set('kullanici_ad', $kullanici['ad_soyad']);
                Session::set('kullanici_rol', $kullanici['rol']);

                // 3. Son giriş tarihini güncelle
                $userModel->updateLoginTimestamp($kullanici['id']);

                // TODO: Token'ı yeniden oluşturmak (daha yüksek güvenlik)
                // Şimdilik bu haliyle devam edelim.
            } else {
                // Token geçerli ama kullanıcı silinmiş. Çerezi temizle.
                $authTokenModel->deleteToken($secici);
                setcookie('remember_token', '', time() - 3600, '/');
            }
        } else {
            // Token geçersiz (kurcalanmış). Çerezi temizle.
            setcookie('remember_token', '', time() - 3600, '/');
        }
    }
}
// === OTOMATİK GİRİŞ KONTROLÜ BİTTİ ===
// ==========================================================


// Yönlendiriciyi Başlat
$router = new App\Core\Router();

// Anasayfa Rotası
$router->get('/', [App\Controllers\HomeController::class, 'home']);


// Ürün Listeleme Sayfası (GET /urunler)
$router->get('/urunler', [App\Controllers\UrunController::class, 'index']);

// Ürün Detay Sayfası (GET /urun/slug-buraya-gelecek)
$router->get('/urun/{slug}', [App\Controllers\UrunController::class, 'show']);
$router->post('/urun/{id}/degerlendir', [App\Controllers\UrunController::class, 'handleReview']);


// Sepet sayfasını göster (GET)
$router->get('/sepet', [App\Controllers\SepetController::class, 'index']);
// Sepete ürün ekle (POST)
$router->post('/sepet/ekle', [App\Controllers\SepetController::class, 'add']);
// Sepetteki ürünü güncelle (POST)
$router->post('/sepet/guncelle', [App\Controllers\SepetController::class, 'update']);
// Sepetten ürünü kaldır (POST)
$router->post('/sepet/kaldir', [App\Controllers\SepetController::class, 'remove']);
// Sepeti tamamen boşalt (POST)
$router->post('/sepet/bosalt', [App\Controllers\SepetController::class, 'clear']);


// Kuponu uygula (POST)
$router->post('/sepet/kupon-uygula', [App\Controllers\SepetController::class, 'kuponUygula']);
// Kuponu kaldır (POST)
$router->post('/sepet/kupon-kaldir', [App\Controllers\SepetController::class, 'kuponKaldir']);



// --- Ödeme Akışı ---
// --- Ödeme Akışı (SİPAY SMART 3D İÇİN GÜNCELLENDİ) ---
$router->get('/odeme', [App\Controllers\OdemeController::class, 'index'], 'auth');

// Sipariş verme ve Sipay'e yönlendirme (POST)
$router->post('/siparis-ver', [App\Controllers\OdemeController::class, 'placeOrder']);

// Sipay 3D Secure BAŞARILI dönüş rotası (GET)
$router->get('/odeme-onay', [App\Controllers\OdemeController::class, 'handleSipaySuccess']);

// Sipay 3D Secure BAŞARISIZ dönüş rotası (GET)
$router->get('/odeme-hata', [App\Controllers\OdemeController::class, 'handleSipayFailure']);

// "Teşekkürler" sayfası (Kullanıcı buraya yönlendirilir)
$router->get('/siparis-basarili', [App\Controllers\OdemeController::class, 'success']);

// "Tekrar Dene" sayfası (Kullanıcı buraya yönlendirilir)
$router->get('/odeme-basarisiz', [App\Controllers\OdemeController::class, 'failure']);

// Hizmet Listeleme Sayfası (GET /hizmetler)
$router->get('/hizmetler', [App\Controllers\HizmetController::class, 'index']);
// Hizmet Detay Sayfası (GET /hizmet/slug-buraya-gelecek)
$router->get('/hizmet/{slug}', [App\Controllers\HizmetController::class, 'show']);


// --- Blog Rotaları (Müşteri Tarafı) ---
$router->get('/blog', [App\Controllers\BlogController::class, 'index']);
$router->get('/blog/{slug}', [App\Controllers\BlogController::class, 'show']);
$router->post('/blog/{slug}/yorum', [App\Controllers\BlogController::class, 'storeComment']);


$router->get('/iletisim', [App\Controllers\ContactController::class, 'index']);
$router->post('/iletisim-gonder', [App\Controllers\ContactController::class, 'submit']);


// === YENİ: HALKA AÇIK RANDEVU ROTALARI ===
$router->get('/randevu-al', [App\Controllers\RandevuController::class, 'index']);
$router->post('/randevu-gonder', [App\Controllers\RandevuController::class, 'store']);
$router->get('/randevu-basarili', [App\Controllers\RandevuController::class, 'success']);
$router->post('/panel/randevu-iptal/{id}', [App\Controllers\PanelController::class, 'cancelRandevu'], 'auth');
$router->post('/api/uygun-saatler', [App\Controllers\RandevuController::class, 'getAvailableSlots']);
// 'guest' kuralı EKLENMİŞ OLMALI:
$router->get('/giris-yap', [App\Controllers\AuthController::class, 'showAuthForm'], 'guest');
$router->post('/giris-yap', [App\Controllers\AuthController::class, 'handleLogin'], 'guest');
$router->post('/kayit-ol', [App\Controllers\AuthController::class, 'handleRegister'], 'guest');

// Çıkış (Bu kural gerektirmez)
$router->get('/cikis-yap', [App\Controllers\AuthController::class, 'logout']);

// 'auth' kuralı EKLENMİŞ OLMALI:
$router->get('/panel', [App\Controllers\PanelController::class, 'index'], 'auth');

$router->post('/panel/profil-guncelle', [App\Controllers\PanelController::class, 'updateProfile'], 'auth');
$router->post('/panel/sifre-guncelle', [App\Controllers\PanelController::class, 'updatePassword'], 'auth');


$router->post('/panel/adres-kaydet', [App\Controllers\PanelController::class, 'saveAddress'], 'auth');
$router->post('/panel/adres-sil/{id}', [App\Controllers\PanelController::class, 'deleteAddress'], 'auth');


$router->get('/admin', [App\Controllers\Admin\DashboardController::class, 'index'], 'admin');

// Kategori Listesi (GET)
$router->get('/admin/kategoriler', [App\Controllers\Admin\KategoriController::class, 'index'], 'admin');

// Kategori Ekleme Formu (GET)
$router->get('/admin/kategori-ekle', [App\Controllers\Admin\KategoriController::class, 'create'], 'admin');
// Kategori Ekleme İşlemi (POST)
$router->post('/admin/kategori-ekle', [App\Controllers\Admin\KategoriController::class, 'store'], 'admin');

// Kategori Düzenleme Formu (GET) - {id} parametresi
$router->get('/admin/kategori-duzenle/{id}', [App\Controllers\Admin\KategoriController::class, 'edit'], 'admin');
// Kategori Düzenleme İşlemi (POST)
$router->post('/admin/kategori-duzenle/{id}', [App\Controllers\Admin\KategoriController::class, 'update'], 'admin');

// Kategori Silme İşlemi (POST)
$router->post('/admin/kategori-sil/{id}', [App\Controllers\Admin\KategoriController::class, 'destroy'], 'admin');
// Ürün Listesi (GET)
$router->get('/admin/urunler', [App\Controllers\Admin\UrunController::class, 'index'], 'admin');

// Ürün Ekleme Formu (GET)
$router->get('/admin/urun-ekle', [App\Controllers\Admin\UrunController::class, 'create'], 'admin');
// Ürün Ekleme İşlemi (POST)
$router->post('/admin/urun-ekle', [App\Controllers\Admin\UrunController::class, 'store'], 'admin');

// Ürün Düzenleme Formu (GET)
$router->get('/admin/urun-duzenle/{id}', [App\Controllers\Admin\UrunController::class, 'edit'], 'admin');
// Ürün Düzenleme İşlemi (POST)
$router->post('/admin/urun-duzenle/{id}', [App\Controllers\Admin\UrunController::class, 'update'], 'admin');

// Ürün Silme İşlemi (POST)
$router->post('/admin/urun-sil/{id}', [App\Controllers\Admin\UrunController::class, 'destroy'], 'admin');





$router->get('/admin/hizmet-kategorileri', [App\Controllers\Admin\HizmetKategoriController::class, 'index'], 'admin');
$router->get('/admin/hizmet-kategori-ekle', [App\Controllers\Admin\HizmetKategoriController::class, 'create'], 'admin');
$router->post('/admin/hizmet-kategori-ekle', [App\Controllers\Admin\HizmetKategoriController::class, 'store'], 'admin');
$router->get('/admin/hizmet-kategori-duzenle/{id}', [App\Controllers\Admin\HizmetKategoriController::class, 'edit'], 'admin');
$router->post('/admin/hizmet-kategori-duzenle/{id}', [App\Controllers\Admin\HizmetKategoriController::class, 'update'], 'admin');
$router->post('/admin/hizmet-kategori-sil/{id}', [App\Controllers\Admin\HizmetKategoriController::class, 'destroy'], 'admin');


// Hizmet Listesi (GET)
$router->get('/admin/hizmetler', [App\Controllers\Admin\HizmetController::class, 'index'], 'admin');
// Hizmet Ekleme Formu (GET)
$router->get('/admin/hizmet-ekle', [App\Controllers\Admin\HizmetController::class, 'create'], 'admin');
// Hizmet Ekleme İşlemi (POST)
$router->post('/admin/hizmet-ekle', [App\Controllers\Admin\HizmetController::class, 'store'], 'admin');
// Hizmet Düzenleme Formu (GET)
$router->get('/admin/hizmet-duzenle/{id}', [App\Controllers\Admin\HizmetController::class, 'edit'], 'admin');
// Hizmet Düzenleme İşlemi (POST)
$router->post('/admin/hizmet-duzenle/{id}', [App\Controllers\Admin\HizmetController::class, 'update'], 'admin');
// Hizmet Silme İşlemi (POST)
$router->post('/admin/hizmet-sil/{id}', [App\Controllers\Admin\HizmetController::class, 'destroy'], 'admin');
// 'auth' kuralı eklendi: Sadece GİRİŞ YAPMIŞ kullanıcılar görebilir.


// Randevu Taleplerini Listele (GET)
$router->get('/admin/randevular', [App\Controllers\Admin\RandevuController::class, 'index'], 'admin');

// Manuel Randevu Ekleme Formunu Göster (GET)
$router->get('/admin/randevu-ekle', [App\Controllers\Admin\RandevuController::class, 'create'], 'admin');
// Manuel Randevu Ekleme İşlemi (POST)
$router->post('/admin/randevu-ekle', [App\Controllers\Admin\RandevuController::class, 'store'], 'admin');

// YENİ: Randevu Düzenleme Formunu Göster (GET)
$router->get('/admin/randevu-duzenle/{id}', [App\Controllers\Admin\RandevuController::class, 'edit'], 'admin');
// YENİ: Randevu Düzenleme İşlemi (POST)
$router->post('/admin/randevu-duzenle/{id}', [App\Controllers\Admin\RandevuController::class, 'update'], 'admin');

// Randevu Durumunu Güncelle (Onayla/İptal Et) (POST)
$router->post('/admin/randevu-guncelle/{id}', [App\Controllers\Admin\RandevuController::class, 'updateStatus'], 'admin');


// === YENİ: Admin: Sipariş Rotaları ===
// Sipariş Listesi (GET)
$router->get('/admin/siparisler', [App\Controllers\Admin\SiparisController::class, 'index'], 'admin');
// Sipariş Detayı (GET)
$router->get('/admin/siparis-detay/{id}', [App\Controllers\Admin\SiparisController::class, 'show'], 'admin');
// Sipariş Durumunu Güncelle (POST)
$router->post('/admin/siparis-durum-guncelle/{id}', [App\Controllers\Admin\SiparisController::class, 'updateStatus'], 'admin');


// === YENİ: Admin: Kullanıcı Rotaları ===
// Kullanıcı Listesi (GET)
$router->get('/admin/kullanicilar', [App\Controllers\Admin\UserController::class, 'index'], 'admin');
// Kullanıcı Düzenleme Formu (GET)
$router->get('/admin/kullanici-duzenle/{id}', [App\Controllers\Admin\UserController::class, 'edit'], 'admin');
// Kullanıcı Düzenleme İşlemi (POST)
$router->post('/admin/kullanici-duzenle/{id}', [App\Controllers\Admin\UserController::class, 'update'], 'admin');
// Kullanıcı Silme İşlemi (POST)
$router->post('/admin/kullanici-sil/{id}', [App\Controllers\Admin\UserController::class, 'destroy'], 'admin');

// YENİ ROTA:
$router->get('/admin/kullanici-detay/{id}', [App\Controllers\Admin\UserController::class, 'show'], 'admin');


// Slider Yönetimi
$router->get('/admin/slider', [App\Controllers\Admin\SliderController::class, 'index'], 'admin');
$router->get('/admin/slider-ekle', [App\Controllers\Admin\SliderController::class, 'create'], 'admin');
$router->post('/admin/slider-ekle', [App\Controllers\Admin\SliderController::class, 'store'], 'admin');
$router->get('/admin/slider-duzenle/{id}', [App\Controllers\Admin\SliderController::class, 'edit'], 'admin');
$router->post('/admin/slider-duzenle/{id}', [App\Controllers\Admin\SliderController::class, 'update'], 'admin');
$router->post('/admin/slider-sil/{id}', [App\Controllers\Admin\SliderController::class, 'destroy'], 'admin');


// YENİ: Blog Yönetimi Rotaları
$router->get('/admin/blog-yazilari', [App\Controllers\Admin\BlogPostController::class, 'index'], 'admin');
$router->get('/admin/blog-yazi-ekle', [App\Controllers\Admin\BlogPostController::class, 'create'], 'admin');
$router->post('/admin/blog-yazi-ekle', [App\Controllers\Admin\BlogPostController::class, 'store'], 'admin');
$router->get('/admin/blog-yazi-duzenle/{id}', [App\Controllers\Admin\BlogPostController::class, 'edit'], 'admin');
$router->post('/admin/blog-yazi-duzenle/{id}', [App\Controllers\Admin\BlogPostController::class, 'update'], 'admin');
$router->post('/admin/blog-yazi-sil/{id}', [App\Controllers\Admin\BlogPostController::class, 'destroy'], 'admin');

// YENİ: Blog Kategori Yönetimi
$router->get('/admin/blog-kategorileri', [App\Controllers\Admin\BlogCategoryController::class, 'index'], 'admin');
$router->get('/admin/blog-kategori-ekle', [App\Controllers\Admin\BlogCategoryController::class, 'create'], 'admin');
$router->post('/admin/blog-kategori-ekle', [App\Controllers\Admin\BlogCategoryController::class, 'store'], 'admin');
$router->get('/admin/blog-kategori-duzenle/{id}', [App\Controllers\Admin\BlogCategoryController::class, 'edit'], 'admin');
$router->post('/admin/blog-kategori-duzenle/{id}', [App\Controllers\Admin\BlogCategoryController::class, 'update'], 'admin');
$router->post('/admin/blog-kategori-sil/{id}', [App\Controllers\Admin\BlogCategoryController::class, 'destroy'], 'admin');

// YENİ: Blog Yorum Yönetimi
$router->get('/admin/blog-yorumlar', [App\Controllers\Admin\BlogCommentController::class, 'index'], 'admin');
$router->post('/admin/blog-yorum-guncelle/{id}', [App\Controllers\Admin\BlogCommentController::class, 'updateStatus'], 'admin');
$router->post('/admin/blog-yorum-sil/{id}', [App\Controllers\Admin\BlogCommentController::class, 'destroy'], 'admin');

// --- Admin Rotaları (Admin bloğunun içine) ---
$router->get('/admin/mesajlar', [App\Controllers\Admin\MessageController::class, 'index'], 'admin');
$router->get('/admin/mesajlar/detay/{id}', [App\Controllers\Admin\MessageController::class, 'show'], 'admin');
$router->post('/admin/mesajlar/durum-guncelle/{id}', [App\Controllers\Admin\MessageController::class, 'updateStatus'], 'admin');
$router->post('/admin/mesajlar/sil/{id}', [App\Controllers\Admin\MessageController::class, 'destroy'], 'admin');



// GÜNCELLENMİŞ: Site Ayarları Modülü (Artık 3'lü yapıyı yönetiyor)
$router->get('/admin/ayarlar', [App\Controllers\Admin\SettingsController::class, 'index'], 'admin');
$router->post('/admin/ayarlar-genel-kaydet', [App\Controllers\Admin\SettingsController::class, 'saveGeneral'], 'admin');
$router->post('/admin/ayarlar-saatler-kaydet', [App\Controllers\Admin\SettingsController::class, 'saveHours'], 'admin');
$router->post('/admin/ayarlar-sosyal-ekle', [App\Controllers\Admin\SettingsController::class, 'saveSocial'], 'admin');
$router->get('/admin/ayarlar-sosyal-sil/{id}', [App\Controllers\Admin\SettingsController::class, 'deleteSocial'], 'admin'); // CSRF için POST daha iyi olur
// YENİ/GÜNCELLENMİŞ ROTALAR:
$router->post('/admin/ayarlar-iletisim-kaydet', [App\Controllers\Admin\SettingsController::class, 'saveContact'], 'admin');
$router->post('/admin/ayarlar-hizmet-saatleri-kaydet', [App\Controllers\Admin\SettingsController::class, 'saveTimeSlots'], 'admin');
$router->post('/admin/ayarlar-hizmet-saati-ekle', [App\Controllers\Admin\SettingsController::class, 'addTimeSlot'], 'admin');
$router->get('/admin/ayarlar-hizmet-saati-sil/{id}', [App\Controllers\Admin\SettingsController::class, 'deleteTimeSlot'], 'admin');

$router->post('/admin/ayarlar-sosyal-ekle', [App\Controllers\Admin\SettingsController::class, 'saveSocial'], 'admin');



// YENİ: Kupon Yönetimi Rotaları
$router->get('/admin/kuponlar', [App\Controllers\Admin\KuponController::class, 'index'], 'admin');
$router->get('/admin/kupon-ekle', [App\Controllers\Admin\KuponController::class, 'create'], 'admin');
$router->post('/admin/kupon-ekle', [App\Controllers\Admin\KuponController::class, 'store'], 'admin');
$router->get('/admin/kupon-duzenle/{id}', [App\Controllers\Admin\KuponController::class, 'edit'], 'admin');
$router->post('/admin/kupon-duzenle/{id}', [App\Controllers\Admin\KuponController::class, 'update'], 'admin');
$router->post('/admin/kupon-sil/{id}', [App\Controllers\Admin\KuponController::class, 'destroy'], 'admin');
$router->get('/panel', [App\Controllers\PanelController::class, 'index'], 'auth');


// İsteği İşle ve Yönlendir
$router->dispatch();
