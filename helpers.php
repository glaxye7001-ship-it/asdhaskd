<?php
// Doğrudan erişimi engelle
if (!defined('APP_RUNNING')) { die('Access Forbidden'); }

/**
 * XSS saldırılarına karşı HTML çıktısını güvenli hale getirir.
 */
function e(?string $string): string
{
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Belirtilen yola yönlendirme yapar.
 * GÜNCELLENDİ: Artık $path'in tam bir URL olup olmadığını kontrol ediyor.
 */
function redirect(string $path): void
{
    // HATA DÜZELTMESİ:
    // Eğer $path zaten 'http://' veya 'https://' ile başlıyorsa,
    // (yani tam bir URL ise), APP_URL'i başına TEKRAR EKLEME.
    if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) {
        header("Location: " . $path);
    } else {
        // Eğer $path göreceli bir yol ise (örn: /panel, /sepet, /),
        // o zaman APP_URL'i başına ekle.
        header("Location: " . APP_URL . $path);
    }
    exit();
}

function format_turkce_tarih($datetimeStr): string
{
    if (empty($datetimeStr)) return 'N/A';
    
    try {
        $tarih = new DateTime($datetimeStr);
        $gun = $tarih->format('d');
        $ay = $tarih->format('F'); // 'F' ay adını verir (örn: November)
        $yil = $tarih->format('Y');
        $saat = $tarih->format('H:i');
        
        // Sunucu dili İngilizce olsa bile Türkçeye çevir
        $ingilizce_aylar = [
            'January', 'February', 'March', 'April', 'May', 'June', 
            'July', 'August', 'September', 'October', 'November', 'December'
        ];
        $turkce_aylar = [
            'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 
            'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'
        ];
        
        $ay_turkce = str_replace($ingilizce_aylar, $turkce_aylar, $ay);
        
        return "$gun $ay_turkce $yil, $saat";
    } catch (Exception $e) {
        return $datetimeStr; // Hata olursa orijinalini döndür
    }
}