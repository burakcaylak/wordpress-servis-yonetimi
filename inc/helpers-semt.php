<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Semt yardımcı fonksiyonlar
 */

/**
 * Tüm semtleri getir
 */
function semt_get_all($ilce_id = null, $durum = null) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_semtler';
	
	// Tablo yoksa oluştur
	$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table}'") === $table;
	if ( ! $table_exists ) {
		require_once SERVIS_YONETIMI_PATH . 'inc/db.php';
		servis_yonetimi_create_tables();
	}
	
	$where = array('1=1');
	$where_values = array();
	
	if ( $ilce_id ) {
		$where[] = 'ilce_id = %d';
		$where_values[] = $ilce_id;
	}
	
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
 * Semt getir
 */
function semt_get_by_id($id) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_semtler';
	
	// Tablo yoksa oluştur
	$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table}'") === $table;
	if ( ! $table_exists ) {
		require_once SERVIS_YONETIMI_PATH . 'inc/db.php';
		servis_yonetimi_create_tables();
	}
	
	return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id));
}

/**
 * Semt ekle
 */
function semt_add($ilce_id, $adi, $aciklama = '', $sira = 0, $durum = 'aktif') {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_semtler';
	
	$result = $wpdb->insert($table, array(
		'ilce_id' => intval($ilce_id),
		'adi' => sanitize_text_field($adi),
		'aciklama' => sanitize_textarea_field($aciklama),
		'sira' => intval($sira),
		'durum' => sanitize_text_field($durum),
	), array('%d', '%s', '%s', '%d', '%s'));
	
	// Cache temizle
	if ( $result !== false ) {
		delete_transient('servis_semtler_' . intval($ilce_id));
	}
	
	return $result !== false ? $wpdb->insert_id : false;
}

/**
 * Semt güncelle
 */
function semt_update($id, $ilce_id, $adi, $aciklama = '', $sira = 0, $durum = 'aktif') {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_semtler';
	
	// Eski ilce_id'yi al (cache temizlemek için)
	$old_semt = semt_get_by_id($id);
	$old_ilce_id = $old_semt ? $old_semt->ilce_id : null;
	
	$result = $wpdb->update($table, array(
		'ilce_id' => intval($ilce_id),
		'adi' => sanitize_text_field($adi),
		'aciklama' => sanitize_textarea_field($aciklama),
		'sira' => intval($sira),
		'durum' => sanitize_text_field($durum),
	), array('id' => $id), array('%d', '%s', '%s', '%d', '%s'), array('%d'));
	
	// Cache temizle
	if ( $result !== false ) {
		if ( $old_ilce_id ) {
			delete_transient('servis_semtler_' . intval($old_ilce_id));
		}
		delete_transient('servis_semtler_' . intval($ilce_id));
	}
	
	return $result;
}

/**
 * Semt sil
 */
function semt_delete($id) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_semtler';
	
	// İlce_id'yi al (cache temizlemek için)
	$semt = semt_get_by_id($id);
	$ilce_id = $semt ? $semt->ilce_id : null;
	
	$result = $wpdb->delete($table, array('id' => $id), array('%d'));
	
	// Cache temizle
	if ( $result !== false && $ilce_id ) {
		delete_transient('servis_semtler_' . intval($ilce_id));
	}
	
	return $result;
}

/**
 * Semt sayısını getir
 */
function semt_get_count($ilce_id = null, $durum = null) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_semtler';
	
	$where = array('1=1');
	$where_values = array();
	
	if ( $ilce_id ) {
		$where[] = 'ilce_id = %d';
		$where_values[] = $ilce_id;
	}
	
	if ( $durum ) {
		$where[] = 'durum = %s';
		$where_values[] = $durum;
	}
	
	$where_sql = implode(' AND ', $where);
	$sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";
	
	if ( ! empty($where_values) ) {
		$sql = $wpdb->prepare($sql, $where_values);
	}
	
	return (int) $wpdb->get_var($sql);
}

