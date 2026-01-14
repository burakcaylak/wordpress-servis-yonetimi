<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Hizmet Bölgesi yardımcı fonksiyonlar
 */

/**
 * Tüm hizmet bölgelerini getir
 */
function hizmet_bolgesi_get_all($durum = null) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_hizmet_bolgeleri';
	
	// Tablo yoksa oluştur
	$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table}'") === $table;
	if ( ! $table_exists ) {
		require_once SERVIS_YONETIMI_PATH . 'inc/db.php';
		servis_yonetimi_create_tables();
	}
	
	$where = '1=1';
	if ( $durum ) {
		$where = $wpdb->prepare("durum = %s", $durum);
	}
	
	return $wpdb->get_results("SELECT * FROM {$table} WHERE {$where} ORDER BY sira ASC, adi ASC");
}

/**
 * Hizmet bölgesi getir
 */
function hizmet_bolgesi_get_by_id($id) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_hizmet_bolgeleri';
	
	// Tablo yoksa oluştur
	$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table}'") === $table;
	if ( ! $table_exists ) {
		require_once SERVIS_YONETIMI_PATH . 'inc/db.php';
		servis_yonetimi_create_tables();
	}
	
	return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id));
}

/**
 * Hizmet bölgesi ekle
 */
function hizmet_bolgesi_add($adi, $aciklama = '', $sira = 0, $durum = 'aktif') {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_hizmet_bolgeleri';
	
	$result = $wpdb->insert($table, array(
		'adi' => sanitize_text_field($adi),
		'aciklama' => sanitize_textarea_field($aciklama),
		'sira' => intval($sira),
		'durum' => sanitize_text_field($durum),
	), array('%s', '%s', '%d', '%s'));
	
	return $result !== false ? $wpdb->insert_id : false;
}

/**
 * Hizmet bölgesi güncelle
 */
function hizmet_bolgesi_update($id, $adi, $aciklama = '', $sira = 0, $durum = 'aktif') {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_hizmet_bolgeleri';
	
	return $wpdb->update($table, array(
		'adi' => sanitize_text_field($adi),
		'aciklama' => sanitize_textarea_field($aciklama),
		'sira' => intval($sira),
		'durum' => sanitize_text_field($durum),
	), array('id' => $id), array('%s', '%s', '%d', '%s'), array('%d'));
}

/**
 * Hizmet bölgesi sil
 */
function hizmet_bolgesi_delete($id) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_hizmet_bolgeleri';
	return $wpdb->delete($table, array('id' => $id), array('%d'));
}

/**
 * Hizmet bölgesi sayısını getir
 */
function hizmet_bolgesi_get_count($durum = null) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_hizmet_bolgeleri';
	
	$where = '1=1';
	if ( $durum ) {
		$where = $wpdb->prepare("durum = %s", $durum);
	}
	
	return (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE {$where}");
}

