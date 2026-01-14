<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * BuddyPress / Youzify entegrasyonu
 * Kullanıcı profilinde "Servisim" sekmesi
 */

// Youzify sekme ikonu
add_filter('youzify_profile_tabs', function($tabs) {
	if ( ! is_array($tabs) ) {
		$tabs = array();
	}
	$tabs['servisim'] = array(
		'icon' => 'fas fa-bus'
	);
	return $tabs;
});

// BuddyPress profil navigasyonu
add_action('bp_setup_nav', 'servis_yonetimi_add_bp_tab', 110);
function servis_yonetimi_add_bp_tab() {
	if ( ! function_exists('bp_displayed_user_id') || ! function_exists('bp_core_new_nav_item') ) {
		return;
	}

	$user_id = bp_displayed_user_id();
	if ( ! $user_id ) {
		return;
	}

	// Sadece kendi profilinde göster
	if ( function_exists('bp_is_my_profile') && ! bp_is_my_profile() ) {
		return;
	}

	if ( ! function_exists('servis_get_kullanici_servis_detayi') ) {
		return;
	}

	$servis_detay = servis_get_kullanici_servis_detayi($user_id);
	if ( ! $servis_detay ) {
		return;
	}

	bp_core_new_nav_item(array(
		'name'                    => __('Servisim', 'servis-yonetimi'),
		'slug'                    => 'servisim',
		'screen_function'         => 'servis_yonetimi_bp_tab_screen',
		'position'                => 30, // Araç Bilgilerim'den sonra (25'ten sonra)
		'default_subnav_slug'     => 'servisim',
		'show_for_displayed_user' => false,
	));
}

function servis_yonetimi_bp_tab_screen() {
	add_action('bp_template_content', 'servis_yonetimi_bp_tab_content');
	bp_core_load_template('buddypress/members/single/plugins');
}

function servis_yonetimi_bp_tab_content() {
	$user_id = function_exists('bp_displayed_user_id') ? bp_displayed_user_id() : get_current_user_id();

	if ( ! $user_id ) {
		echo '<p>' . esc_html__('Kullanıcı bulunamadı.', 'servis-yonetimi') . '</p>';
		return;
	}

	if ( ! function_exists('servis_get_kullanici_servis_detayi') ) {
		echo '<p>' . esc_html__('Servis bilgileri yüklenemedi.', 'servis-yonetimi') . '</p>';
		return;
	}

	$servis_detay = servis_get_kullanici_servis_detayi($user_id);

	if ( ! $servis_detay ) {
		echo '<p>' . esc_html__('Size atanmış bir servis bulunamadı.', 'servis-yonetimi') . '</p>';
		return;
	}

	// Araç ve sürücü helper'larını yükle
	if ( file_exists(SERVIS_YONETIMI_PATH . 'inc/helpers-arac.php') ) {
		require_once SERVIS_YONETIMI_PATH . 'inc/helpers-arac.php';
	}
	if ( file_exists(SERVIS_YONETIMI_PATH . 'inc/helpers-surucu.php') ) {
		require_once SERVIS_YONETIMI_PATH . 'inc/helpers-surucu.php';
	}

	// CSS/JS yüklü olduğundan emin ol
	wp_enqueue_style('servis-yonetimi-frontend');
	wp_enqueue_script('servis-yonetimi-frontend');

	$servis_listesi_sayfasi_id = get_option('servis_yonetimi_page_servis_listesi', 0);
	$servis_listesi_url = $servis_listesi_sayfasi_id ? get_permalink($servis_listesi_sayfasi_id) : '';

	include SERVIS_YONETIMI_PATH . 'templates/frontend/profil-servisim.php';
}


