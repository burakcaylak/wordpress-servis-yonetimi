<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * İlçe yardımcı fonksiyonlar
 */

/**
 * Tüm ilçeleri getir
 */
function ilce_get_all($il_id = null, $durum = null) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_ilceler';
	
	// Tablo yoksa oluştur
	$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table}'") === $table;
	if ( ! $table_exists ) {
		require_once SERVIS_YONETIMI_PATH . 'inc/db.php';
		servis_yonetimi_create_tables();
	}
	
	$where = array('1=1');
	$where_values = array();
	
	if ( $il_id ) {
		$where[] = 'il_id = %d';
		$where_values[] = $il_id;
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
 * İlçe getir
 */
function ilce_get_by_id($id) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_ilceler';
	
	// Tablo yoksa oluştur
	$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table}'") === $table;
	if ( ! $table_exists ) {
		require_once SERVIS_YONETIMI_PATH . 'inc/db.php';
		servis_yonetimi_create_tables();
	}
	
	return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id));
}

/**
 * İlçe ekle
 */
function ilce_add($il_id, $adi, $aciklama = '', $sira = 0, $durum = 'aktif') {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_ilceler';
	
	$result = $wpdb->insert($table, array(
		'il_id' => intval($il_id),
		'adi' => sanitize_text_field($adi),
		'aciklama' => sanitize_textarea_field($aciklama),
		'sira' => intval($sira),
		'durum' => sanitize_text_field($durum),
	), array('%d', '%s', '%s', '%d', '%s'));
	
	// Cache temizle
	if ( $result !== false ) {
		delete_transient('servis_ilceler_' . intval($il_id));
	}
	
	return $result !== false ? $wpdb->insert_id : false;
}

/**
 * İlçe güncelle
 */
function ilce_update($id, $il_id, $adi, $aciklama = '', $sira = 0, $durum = 'aktif') {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_ilceler';
	
	// Eski il_id'yi al (cache temizlemek için)
	$old_ilce = ilce_get_by_id($id);
	$old_il_id = $old_ilce ? $old_ilce->il_id : null;
	
	$result = $wpdb->update($table, array(
		'il_id' => intval($il_id),
		'adi' => sanitize_text_field($adi),
		'aciklama' => sanitize_textarea_field($aciklama),
		'sira' => intval($sira),
		'durum' => sanitize_text_field($durum),
	), array('id' => $id), array('%d', '%s', '%s', '%d', '%s'), array('%d'));
	
	// Cache temizle
	if ( $result !== false ) {
		if ( $old_il_id ) {
			delete_transient('servis_ilceler_' . intval($old_il_id));
		}
		delete_transient('servis_ilceler_' . intval($il_id));
	}
	
	return $result;
}

/**
 * İlçe sil
 */
function ilce_delete($id) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_ilceler';
	
	// İl_id'yi al (cache temizlemek için)
	$ilce = ilce_get_by_id($id);
	$il_id = $ilce ? $ilce->il_id : null;
	
	$result = $wpdb->delete($table, array('id' => $id), array('%d'));
	
	// Cache temizle
	if ( $result !== false && $il_id ) {
		delete_transient('servis_ilceler_' . intval($il_id));
		// Bu ilçeye bağlı semtlerin cache'ini de temizle
		$semtler = semt_get_all($id);
		foreach ( $semtler as $semt ) {
			delete_transient('servis_semtler_' . $semt->id);
		}
	}
	
	return $result;
}

/**
 * İlçe sayısını getir
 */
function ilce_get_count($il_id = null, $durum = null) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_ilceler';
	
	$where = array('1=1');
	$where_values = array();
	
	if ( $il_id ) {
		$where[] = 'il_id = %d';
		$where_values[] = $il_id;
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

