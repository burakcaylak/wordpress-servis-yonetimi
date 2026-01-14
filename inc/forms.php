<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Form Modülleri
 */

// Günlük servis kullanım formu
add_shortcode('servis_gunluk_talep', 'servis_yonetimi_form_gunluk_talep');
function servis_yonetimi_form_gunluk_talep($atts) {
	$atts = shortcode_atts(array(
		'servis_id' => '',
		'redirect' => '',
	), $atts);

	$servis = null;
	if ( ! empty($atts['servis_id']) ) {
		$servis = servis_get_by_id(intval($atts['servis_id']));
		if ( ! $servis ) {
			return '<p>' . esc_html__('Servis bulunamadı.', 'servis-yonetimi') . '</p>';
		}
	}

	ob_start();
	include SERVIS_YONETIMI_PATH . 'templates/frontend/servis-form-gunluk.php';
	return ob_get_clean();
}

// Servis değiştirme formu
add_shortcode('servis_degistir', 'servis_yonetimi_form_degistir');
function servis_yonetimi_form_degistir($atts) {
	if ( ! is_user_logged_in() ) {
		return '<p>' . esc_html__('Bu formu kullanmak için giriş yapmalısınız.', 'servis-yonetimi') . '</p>';
	}

	$user_id = get_current_user_id();
	$mevcut_kayit = servis_get_user_kayit($user_id);

	if ( ! $mevcut_kayit ) {
		return '<p>' . esc_html__('Henüz bir servise kayıtlı değilsiniz.', 'servis-yonetimi') . '</p>';
	}

	ob_start();
	include SERVIS_YONETIMI_PATH . 'templates/frontend/servis-form-degistir.php';
	return ob_get_clean();
}

