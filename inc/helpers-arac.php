<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Araç yardımcı fonksiyonlar
 */

/**
 * mb_ucfirst - Çok baytlı string için ucfirst
 */
if ( ! function_exists('mb_ucfirst') ) {
	function mb_ucfirst($str, $encoding = 'UTF-8') {
		if ( empty($str) ) return $str;
		$first = mb_substr($str, 0, 1, $encoding);
		$rest = mb_substr($str, 1, null, $encoding);
		return mb_strtoupper($first, $encoding) . $rest;
	}
}

/**
 * Plaka formatla (34LCK983 -> 34 LCK 983)
 */
function arac_format_plaka($plaka) {
	if ( empty($plaka) ) {
		return '';
	}
	
	// Türk plaka formatı: 2 rakam - 2-3 karakter - 2-4 rakam
	// Örnek: 34LCK983 -> 34 LCK 983
	// Örnek: 06ABC123 -> 06 ABC 123
	// Örnek: 34AB12 -> 34 AB 12
	
	$plaka = trim($plaka);
	
	// İlk 2 rakamı al
	if ( preg_match('/^(\d{2})([A-Z]{2,3})(\d{2,4})$/', strtoupper($plaka), $matches) ) {
		return $matches[1] . ' ' . $matches[2] . ' ' . $matches[3];
	}
	
	// Eğer format uymuyorsa, orijinali döndür
	return $plaka;
}

/**
 * Araç bilgilerini getir
 */
function arac_get_by_id($id) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_araclar';
	
	// Tablo yoksa oluştur
	$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table}'") === $table;
	if ( ! $table_exists ) {
		require_once SERVIS_YONETIMI_PATH . 'inc/db.php';
		servis_yonetimi_create_tables();
	}
	
	return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id));
}

/**
 * Plakaya göre araç getir
 */
function arac_get_by_plaka($plaka) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_araclar';
	return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE plaka = %s", $plaka));
}

/**
 * Tüm araçları getir
 */
function arac_get_all($durum = null, $args = array()) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_araclar';
	
	$where = array('1=1');
	$where_values = array();
	
	if ( $durum ) {
		$where[] = 'durum = %s';
		$where_values[] = $durum;
	}
	
	if ( ! empty($args['search']) ) {
		$where[] = '(plaka LIKE %s OR marka LIKE %s OR model LIKE %s)';
		$search_term = '%' . $wpdb->esc_like($args['search']) . '%';
		$where_values[] = $search_term;
		$where_values[] = $search_term;
		$where_values[] = $search_term;
	}
	
	$where_sql = implode(' AND ', $where);
	$order_by = ! empty($args['orderby']) ? sanitize_sql_orderby($args['orderby']) : 'plaka ASC';
	$limit = ! empty($args['limit']) ? intval($args['limit']) : 0;
	$offset = ! empty($args['offset']) ? intval($args['offset']) : 0;
	
	$sql = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY {$order_by}";
	
	if ( $limit > 0 ) {
		$sql .= $wpdb->prepare(" LIMIT %d OFFSET %d", $limit, $offset);
	}
	
	if ( ! empty($where_values) ) {
		$sql = $wpdb->prepare($sql, $where_values);
	}
	
	return $wpdb->get_results($sql);
}

/**
 * Araç sayısını getir
 */
function arac_get_count($durum = null) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_araclar';
	
	$where = '1=1';
	if ( $durum ) {
		$where = $wpdb->prepare("durum = %s", $durum);
	}
	
	return (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE {$where}");
}

/**
 * Araç toplam kapasitesi
 */
function arac_get_toplam_kapasite($arac_id) {
	$arac = arac_get_by_id($arac_id);
	if ( ! $arac ) {
		return 0;
	}
	return (int) $arac->kapasite_asil + (int) $arac->kapasite_yedek;
}

