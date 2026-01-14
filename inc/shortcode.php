<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Frontend Shortcode'lar
 */

// Servis listesi
add_shortcode('servis_listesi', 'servis_yonetimi_shortcode_liste');
function servis_yonetimi_shortcode_liste($atts) {
	// Eğer servis_id parametresi varsa, detay sayfasını göster
	$servis_id = isset($_GET['servis_id']) ? intval($_GET['servis_id']) : 0;
	if ( $servis_id > 0 ) {
		$servis = servis_get_by_id($servis_id);
		if ( $servis && $servis->durum === 'aktif' ) {
			$duraklar = servis_get_duraklari($servis->id);
			$degerlendirmeler = servis_get_degerlendirmeler($servis->id);
			ob_start();
			include SERVIS_YONETIMI_PATH . 'templates/frontend/servis-detay.php';
			return ob_get_clean();
		}
	}
	
	$atts = shortcode_atts(array(
		'hizmet_bolgesi' => '',
		'durum' => 'aktif',
		'view' => 'grid', // grid veya list
		'limit' => 0,
	), $atts);

	$args = array();
	if ( ! empty($atts['hizmet_bolgesi']) ) {
		$args['hizmet_bolgesi'] = $atts['hizmet_bolgesi'];
	}
	if ( $atts['limit'] > 0 ) {
		$args['limit'] = intval($atts['limit']);
	}

	$servisler = servis_get_all($atts['durum'], $args);
	// Servis numarasına göre sırala
	usort($servisler, function($a, $b) {
		return strnatcmp($a->servis_no, $b->servis_no);
	});

	ob_start();
	include SERVIS_YONETIMI_PATH . 'templates/frontend/servis-listesi.php';
	return ob_get_clean();
}

// Servis detay
add_shortcode('servis_detay', 'servis_yonetimi_shortcode_detay');
function servis_yonetimi_shortcode_detay($atts) {
	$atts = shortcode_atts(array(
		'id' => 0,
		'servis_no' => '',
	), $atts);

	$servis = null;
	if ( ! empty($atts['id']) ) {
		$servis = servis_get_by_id(intval($atts['id']));
	} elseif ( ! empty($atts['servis_no']) ) {
		$servis = servis_get_by_no(sanitize_text_field($atts['servis_no']));
	}

	if ( ! $servis ) {
		return '<p>' . esc_html__('Servis bulunamadı.', 'servis-yonetimi') . '</p>';
	}

	$duraklar = servis_get_duraklari($servis->id);
	$degerlendirmeler = servis_get_degerlendirmeler($servis->id);

	ob_start();
	include SERVIS_YONETIMI_PATH . 'templates/frontend/servis-detay.php';
	return ob_get_clean();
}

// Servis arama
add_shortcode('servis_arama', 'servis_yonetimi_shortcode_arama');
function servis_yonetimi_shortcode_arama($atts) {
	ob_start();
	include SERVIS_YONETIMI_PATH . 'templates/frontend/servis-arama.php';
	return ob_get_clean();
}

// Taleplerim sayfası
add_shortcode('servis_taleplerim', 'servis_yonetimi_shortcode_taleplerim');
function servis_yonetimi_shortcode_taleplerim($atts) {
	ob_start();
	include SERVIS_YONETIMI_PATH . 'templates/frontend/taleplerim.php';
	return ob_get_clean();
}

// Güzergah Arama sayfası
add_shortcode('servis_guzergah_arama', 'servis_yonetimi_shortcode_guzergah_arama');
function servis_yonetimi_shortcode_guzergah_arama($atts) {
	ob_start();
	include SERVIS_YONETIMI_PATH . 'templates/frontend/guzergah-arama.php';
	return ob_get_clean();
}

/**
 * Değerlendirmeleri getir
 */
function servis_get_degerlendirmeler($servis_id, $limit = 10) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_degerlendirmeler';
	
	return $wpdb->get_results($wpdb->prepare(
		"SELECT * FROM {$table} WHERE servis_id = %d ORDER BY created_at DESC LIMIT %d",
		$servis_id,
		$limit
	));
}

