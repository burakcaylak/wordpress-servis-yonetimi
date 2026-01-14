<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Değerlendirme Modülü - Ajax
 */

add_action('wp_ajax_servis_degerlendirme', 'servis_yonetimi_ajax_degerlendirme');
add_action('wp_ajax_nopriv_servis_degerlendirme', 'servis_yonetimi_ajax_degerlendirme');
function servis_yonetimi_ajax_degerlendirme() {
	check_ajax_referer('servis_yonetimi_nonce', 'nonce');

	$servis_id = intval($_POST['servis_id']);
	$puan = intval($_POST['puan']);
	$yorum = sanitize_textarea_field($_POST['yorum'] ?? '');
	$user_id = is_user_logged_in() ? get_current_user_id() : 0;
	$kullanici_adi = '';
	$kullanici_email = '';

	if ( ! $user_id ) {
		$kullanici_adi = sanitize_text_field($_POST['kullanici_adi'] ?? '');
		$kullanici_email = sanitize_email($_POST['kullanici_email'] ?? '');
	}

	$result = servis_degerlendirme_ekle($servis_id, $user_id, $puan, $yorum, $kullanici_adi, $kullanici_email);

	if ( $result ) {
		$ortalama = servis_get_ortalama_puan($servis_id);
		wp_send_json_success(array(
			'message' => __('Değerlendirmeniz kaydedildi.', 'servis-yonetimi'),
			'ortalama' => $ortalama,
		));
	} else {
		wp_send_json_error(array('message' => __('Kayıt sırasında bir hata oluştu.', 'servis-yonetimi')));
	}
}

