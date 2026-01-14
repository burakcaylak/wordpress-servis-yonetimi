<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Eklenti aktifleştirme işlemleri
 * Veritabanı tablolarını oluşturur
 */

// Eğer doğrudan çağrılırsa, WordPress'i yükle
if ( ! function_exists('add_action') ) {
	require_once('../../../wp-load.php');
}

// Veritabanı tablolarını oluştur
require_once SERVIS_YONETIMI_PATH . 'inc/db.php';
servis_yonetimi_create_tables();

// Varsayılan yetenekler (capabilities)
$role = get_role('administrator');
if ( $role ) {
	$role->add_cap('manage_servisler');
	$role->add_cap('edit_servisler');
	$role->add_cap('view_servisler');
	$role->add_cap('delete_servisler');
	$role->add_cap('manage_servis_talepleri');
	$role->add_cap('manage_servis_degerlendirmeleri');
	$role->add_cap('view_servis_raporlari');
	$role->add_cap('manage_servis_ayarlari');
}

// Varsayılan ayarlar
add_option('servis_yonetimi_gunluk_onay_modu', 'manuel');
add_option('servis_yonetimi_degisiklik_onay_modu', 'manuel');

echo "Veritabanı tabloları oluşturuldu!";


