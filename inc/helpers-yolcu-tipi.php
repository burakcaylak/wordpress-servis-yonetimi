<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Yolcu Tipi yardımcı fonksiyonlar
 */

/**
 * Tüm yolcu tiplerini getir
 */
function yolcu_tipi_get_all($durum = null) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_yolcu_tipleri';
	
	// Tablo yoksa oluştur
	$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table}'") === $table;
	if ( ! $table_exists ) {
		require_once SERVIS_YONETIMI_PATH . 'inc/db.php';
		servis_yonetimi_create_tables();
	}
	
	$where = array('1=1');
	$where_values = array();
	
	if ( $durum ) {
		$where[] = 'durum = %s';
		$where_values[] = $durum;
	}
	
	$where_sql = implode(' AND ', $where);
	$sql = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY sira ASC, adi ASC";
	
	if ( ! empty($where_values) ) {
		$sql = $wpdb->prepare($sql, $where_values);
	}
	
	return $wpdb->get_results($sql);
}

/**
 * Yolcu tipi getir
 */
function yolcu_tipi_get_by_id($id) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_yolcu_tipleri';
	
	// Tablo yoksa oluştur
	$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table}'") === $table;
	if ( ! $table_exists ) {
		require_once SERVIS_YONETIMI_PATH . 'inc/db.php';
		servis_yonetimi_create_tables();
	}
	
	return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id));
}

/**
 * Yolcu tipi ekle
 */
function yolcu_tipi_add($adi, $aciklama = '', $sira = 0, $durum = 'aktif') {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_yolcu_tipleri';
	
	$result = $wpdb->insert($table, array(
		'adi' => sanitize_text_field($adi),
		'aciklama' => sanitize_textarea_field($aciklama),
		'sira' => intval($sira),
		'durum' => sanitize_text_field($durum),
	), array('%s', '%s', '%d', '%s'));
	
	return $result !== false ? $wpdb->insert_id : false;
}

/**
 * Yolcu tipi güncelle
 */
function yolcu_tipi_update($id, $adi, $aciklama = '', $sira = 0, $durum = 'aktif') {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_yolcu_tipleri';
	
	$result = $wpdb->update($table, array(
		'adi' => sanitize_text_field($adi),
		'aciklama' => sanitize_textarea_field($aciklama),
		'sira' => intval($sira),
		'durum' => sanitize_text_field($durum),
	), array('id' => intval($id)), array('%s', '%s', '%d', '%s'), array('%d'));
	
	return $result !== false;
}

/**
 * Yolcu tipi sil
 */
function yolcu_tipi_delete($id) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_yolcu_tipleri';
	
	// Bu tipi kullanan yolcu var mı kontrol et
	$table_yolcular = $wpdb->prefix . 'servis_yolcular';
	$kullanim = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table_yolcular} WHERE yolcu_tipi_id = %d", $id));
	
	if ( $kullanim > 0 ) {
		return false; // Kullanımda olduğu için silinemez
	}
	
	$result = $wpdb->delete($table, array('id' => intval($id)), array('%d'));
	
	return $result !== false;
}

/**
 * Yolcu tipi sayısını getir
 */
function yolcu_tipi_get_count($durum = null) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_yolcu_tipleri';
	
	$where = '';
	if ( $durum ) {
		$where = $wpdb->prepare(" WHERE durum = %s", $durum);
	}
	
	return (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table}{$where}");
}

