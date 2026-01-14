<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Sürücü yardımcı fonksiyonlar
 */

/**
 * Sürücü bilgilerini getir
 */
function surucu_get_by_id($id) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_suruculer';
	
	// Tablo yoksa oluştur
	$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table}'") === $table;
	if ( ! $table_exists ) {
		require_once SERVIS_YONETIMI_PATH . 'inc/db.php';
		servis_yonetimi_create_tables();
	}
	
	return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id));
}

/**
 * Tüm sürücüleri getir
 */
function surucu_get_all($durum = null, $args = array()) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_suruculer';
	
	$where = array('1=1');
	$where_values = array();
	
	if ( $durum ) {
		$where[] = 'durum = %s';
		$where_values[] = $durum;
	}
	
	if ( ! empty($args['search']) ) {
		$where[] = '(adi LIKE %s OR telefon LIKE %s)';
		$search_term = '%' . $wpdb->esc_like($args['search']) . '%';
		$where_values[] = $search_term;
		$where_values[] = $search_term;
	}
	
	$where_sql = implode(' AND ', $where);
	$order_by = ! empty($args['orderby']) ? sanitize_sql_orderby($args['orderby']) : 'adi ASC';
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
 * Sürücü sayısını getir
 */
function surucu_get_count($durum = null) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_suruculer';
	
	$where = '1=1';
	if ( $durum ) {
		$where = $wpdb->prepare("durum = %s", $durum);
	}
	
	return (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE {$where}");
}

