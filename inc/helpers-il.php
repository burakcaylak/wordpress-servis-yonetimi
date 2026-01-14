<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * İl yardımcı fonksiyonlar
 */

/**
 * Tüm illeri getir
 */
function il_get_all($durum = null) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_iller';
	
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
 * İl getir
 */
function il_get_by_id($id) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_iller';
	
	// Tablo yoksa oluştur
	$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table}'") === $table;
	if ( ! $table_exists ) {
		require_once SERVIS_YONETIMI_PATH . 'inc/db.php';
		servis_yonetimi_create_tables();
	}
	
	return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id));
}

/**
 * İl ekle
 */
function il_add($adi, $aciklama = '', $sira = 0, $durum = 'aktif') {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_iller';
	
	$result = $wpdb->insert($table, array(
		'adi' => sanitize_text_field($adi),
		'aciklama' => sanitize_textarea_field($aciklama),
		'sira' => intval($sira),
		'durum' => sanitize_text_field($durum),
	), array('%s', '%s', '%d', '%s'));
	
	return $result !== false ? $wpdb->insert_id : false;
}

/**
 * İl güncelle
 */
function il_update($id, $adi, $aciklama = '', $sira = 0, $durum = 'aktif') {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_iller';
	
	return $wpdb->update($table, array(
		'adi' => sanitize_text_field($adi),
		'aciklama' => sanitize_textarea_field($aciklama),
		'sira' => intval($sira),
		'durum' => sanitize_text_field($durum),
	), array('id' => $id), array('%s', '%s', '%d', '%s'), array('%d'));
}

/**
 * İl sil
 */
function il_delete($id) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_iller';
	return $wpdb->delete($table, array('id' => $id), array('%d'));
}

/**
 * İl sayısını getir
 */
function il_get_count($durum = null) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_iller';
	
	$where = '1=1';
	if ( $durum ) {
		$where = $wpdb->prepare("durum = %s", $durum);
	}
	
	return (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE {$where}");
}

