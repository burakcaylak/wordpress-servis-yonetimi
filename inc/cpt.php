<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Custom Post Type: Servis
 */

add_action('init', 'servis_yonetimi_register_post_type');
function servis_yonetimi_register_post_type() {
	$labels = array(
		'name'                  => __('Servisler', 'servis-yonetimi'),
		'singular_name'         => __('Servis', 'servis-yonetimi'),
		'menu_name'             => __('Servisler', 'servis-yonetimi'),
		'add_new'               => __('Yeni Ekle', 'servis-yonetimi'),
		'add_new_item'          => __('Yeni Servis Ekle', 'servis-yonetimi'),
		'edit_item'             => __('Servisi Düzenle', 'servis-yonetimi'),
		'new_item'              => __('Yeni Servis', 'servis-yonetimi'),
		'view_item'             => __('Servisi Görüntüle', 'servis-yonetimi'),
		'search_items'          => __('Servis Ara', 'servis-yonetimi'),
		'not_found'             => __('Servis bulunamadı', 'servis-yonetimi'),
		'not_found_in_trash'    => __('Çöp kutusunda servis bulunamadı', 'servis-yonetimi'),
		'all_items'             => __('Tüm Servisler', 'servis-yonetimi'),
	);

	$args = array(
		'labels'             => $labels,
		'public'             => true,
		'publicly_queryable' => true,
		'show_ui'            => false, // Admin panelinde gösterilmez, kendi admin sayfamız var
		'show_in_menu'       => false,
		'query_var'          => true,
		'rewrite'            => array('slug' => 'servisler'),
		'capability_type'    => 'post',
		'has_archive'        => true,
		'hierarchical'       => false,
		'supports'           => array('title', 'editor', 'thumbnail'),
		'show_in_rest'       => true,
	);

	register_post_type('servis', $args);
}

/**
 * Permalink yapısı: /servisler/[servis-no]/
 */
add_filter('post_type_link', 'servis_yonetimi_custom_permalink', 10, 2);
function servis_yonetimi_custom_permalink($post_link, $post) {
	if ( $post->post_type === 'servis' ) {
		$servis_id = get_post_meta($post->ID, '_servis_id', true);
		if ( $servis_id ) {
			$servis = servis_get_by_id($servis_id);
			if ( $servis ) {
				return home_url('/servisler/' . $servis->servis_no . '/');
			}
		}
	}
	return $post_link;
}

/**
 * Rewrite rules
 */
add_action('init', 'servis_yonetimi_add_rewrite_rules');
function servis_yonetimi_add_rewrite_rules() {
	add_rewrite_rule(
		'^servisler/([^/]+)/?$',
		'index.php?post_type=servis&servis_no=$matches[1]',
		'top'
	);
}

/**
 * Query vars
 */
add_filter('query_vars', 'servis_yonetimi_add_query_vars');
function servis_yonetimi_add_query_vars($vars) {
	$vars[] = 'servis_no';
	return $vars;
}

/**
 * Template yükleme
 */
add_filter('template_include', 'servis_yonetimi_template_loader');
function servis_yonetimi_template_loader($template) {
	if ( is_post_type_archive('servis') ) {
		$custom_template = SERVIS_YONETIMI_PATH . 'templates/frontend/archive-servis.php';
		if ( file_exists($custom_template) ) {
			return $custom_template;
		}
	}
	
	if ( is_singular('servis') ) {
		$custom_template = SERVIS_YONETIMI_PATH . 'templates/frontend/single-servis.php';
		if ( file_exists($custom_template) ) {
			return $custom_template;
		}
	}
	
	// Servis listesi sayfası kontrolü
	$servis_listesi_sayfasi_id = get_option('servis_yonetimi_page_servis_listesi', 0);
	if ( $servis_listesi_sayfasi_id && is_page($servis_listesi_sayfasi_id) ) {
		$custom_template = SERVIS_YONETIMI_PATH . 'templates/frontend/page-servis-listesi.php';
		if ( file_exists($custom_template) ) {
			return $custom_template;
		}
	}
	
	// Servis talep sayfası kontrolü
	$talep_sayfasi_id = get_option('servis_yonetimi_page_talep', 0);
	if ( $talep_sayfasi_id && is_page($talep_sayfasi_id) ) {
		$custom_template = SERVIS_YONETIMI_PATH . 'templates/frontend/page-talep.php';
		if ( file_exists($custom_template) ) {
			return $custom_template;
		}
	}
	
	// Güzergah arama sayfası kontrolü
	$guzergah_arama_sayfasi_id = get_option('servis_yonetimi_page_guzergah_arama', 0);
	if ( $guzergah_arama_sayfasi_id && is_page($guzergah_arama_sayfasi_id) ) {
		$custom_template = SERVIS_YONETIMI_PATH . 'templates/frontend/page-guzergah-arama.php';
		if ( file_exists($custom_template) ) {
			return $custom_template;
		}
	}
	
	return $template;
}

