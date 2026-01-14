<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Değerlendirme Modülü - Veritabanı
 */

/**
 * Değerlendirme ekle
 */
function servis_degerlendirme_ekle($servis_id, $user_id, $puan, $yorum = '', $kullanici_adi = '', $kullanici_email = '') {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_degerlendirmeler';

	$data = array(
		'servis_id' => $servis_id,
		'user_id' => $user_id ? $user_id : null,
		'kullanici_adi' => $kullanici_adi,
		'kullanici_email' => $kullanici_email,
		'puan' => max(1, min(5, intval($puan))),
		'yorum' => sanitize_textarea_field($yorum),
		'tarih' => current_time('Y-m-d'),
	);

	return $wpdb->insert($table, $data);
}

/**
 * Servis ortalama puanı
 */
function servis_get_ortalama_puan($servis_id) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_degerlendirmeler';

	$result = $wpdb->get_row($wpdb->prepare(
		"SELECT AVG(puan) as ortalama, COUNT(*) as sayi FROM {$table} WHERE servis_id = %d",
		$servis_id
	));

	return array(
		'ortalama' => $result ? round(floatval($result->ortalama), 1) : 0,
		'sayi' => $result ? intval($result->sayi) : 0,
	);
}

