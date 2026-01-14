<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Bildirim Sistemi
 */

/**
 * Bildirim gönder
 */
function servis_send_notification($tip, $servis_id, $data = array()) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_bildirimler';

	$servis = servis_get_by_id($servis_id);
	if ( ! $servis ) {
		return false;
	}

	$baslik = '';
	$mesaj = '';
	$hedef_kullanicilar = 'tumu';

	switch ( $tip ) {
		case 'gecikme':
			$baslik = sprintf(__('Servis %s Gecikme Bildirimi', 'servis-yonetimi'), $servis->servis_no);
			$mesaj = sprintf(__('Servis %s gecikmeli olarak hareket edecektir.', 'servis-yonetimi'), $servis->servis_no);
			break;

		case 'kapasite_dolu':
			$baslik = sprintf(__('Servis %s Kapasite Dolu', 'servis-yonetimi'), $servis->servis_no);
			$mesaj = sprintf(__('Servis %s için kapasite dolmuştur.', 'servis-yonetimi'), $servis->servis_no);
			break;

		case 'surucu_degisikligi':
			$baslik = sprintf(__('Servis %s Sürücü Değişikliği', 'servis-yonetimi'), $servis->servis_no);
			$mesaj = sprintf(__('Servis %s için sürücü değişikliği yapılmıştır.', 'servis-yonetimi'), $servis->servis_no);
			break;

		case 'gunluk_talep':
			$baslik = __('Yeni Günlük Kullanım Talebi', 'servis-yonetimi');
			$mesaj = sprintf(__('Servis %s için yeni bir günlük kullanım talebi alındı.', 'servis-yonetimi'), $servis->servis_no);
			$hedef_kullanicilar = json_encode(array()); // Admin'lere gönderilecek
			break;
	}

	// Bildirimi kaydet
	$wpdb->insert($table, array(
		'servis_id' => $servis_id,
		'bildirim_tipi' => $tip,
		'baslik' => $baslik,
		'mesaj' => $mesaj,
		'hedef_kullanicilar' => $hedef_kullanicilar,
		'gonderildi' => 0,
	));

	// Email gönder (admin'lere)
	$admin_email = get_option('admin_email');
	wp_mail($admin_email, $baslik, $mesaj);

	return true;
}

