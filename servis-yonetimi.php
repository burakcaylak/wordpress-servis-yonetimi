<?php
/**
 * Plugin Name: Servis Yönetimi
 * Description: Kapsamlı servis yönetim sistemi - Servis listesi, kullanıcı atamaları, güzergah yönetimi, değerlendirmeler ve raporlama
 * Version: 1.0.0
 * Author: Ahmet Burak Çaylak
 * Text Domain: servis-yonetimi
 */

if ( ! defined('ABSPATH') ) exit;

/* -------------------------------------------------
 * Sabitler (ÖNCE!)
 * ------------------------------------------------- */
if ( ! defined('SERVIS_YONETIMI_VERSION') ) define('SERVIS_YONETIMI_VERSION', '1.0.0');
if ( ! defined('SERVIS_YONETIMI_PATH') )    define('SERVIS_YONETIMI_PATH', plugin_dir_path(__FILE__));
if ( ! defined('SERVIS_YONETIMI_URL') )     define('SERVIS_YONETIMI_URL',  plugin_dir_url(__FILE__));
if ( ! defined('SERVIS_YONETIMI_FILE') )    define('SERVIS_YONETIMI_FILE', __FILE__);

/**
 * Menü konumu:
 *  - 'index.php'  → Başlangıç (Dashboard) altında alt menüler
 *  - 'servis-yonetimi' → ayrı üst menü
 */
if ( ! defined('SERVIS_YONETIMI_MENU_PARENT') ) define('SERVIS_YONETIMI_MENU_PARENT', 'index.php');

/* -------------------------------------------------
 * Dil dosyası
 * ------------------------------------------------- */
add_action('plugins_loaded', function () {
	load_plugin_textdomain(
		'servis-yonetimi',
		false,
		dirname(plugin_basename(__FILE__)) . '/languages'
	);
});

/* -------------------------------------------------
 * Aktivasyon: Veritabanı tabloları ve capability'ler
 * ------------------------------------------------- */
register_activation_hook(__FILE__, 'servis_yonetimi_activate');
function servis_yonetimi_activate() {
	require_once SERVIS_YONETIMI_PATH . 'inc/db.php';
	servis_yonetimi_create_tables();
	
	require_once SERVIS_YONETIMI_PATH . 'inc/capabilities.php';
	servis_yonetimi_add_capabilities();
	
	// Permalink flush
	flush_rewrite_rules();
}

/* -------------------------------------------------
 * Deaktivasyon: Permalink flush
 * ------------------------------------------------- */
register_deactivation_hook(__FILE__, function() {
	flush_rewrite_rules();
});

/* -------------------------------------------------
 * Yardımcı: Bu eklentinin admin ekranı mı?
 * ------------------------------------------------- */
function servis_yonetimi_is_plugin_page() {
	if ( ! isset($_GET['page']) ) return false; // phpcs:ignore
	$page = sanitize_text_field( wp_unslash($_GET['page']) );
	return in_array($page, array(
		'servis-yonetimi',           // Ana sayfa
		'servis-listeler',           // Servis listesi
		'servis-yonetim',            // Servis ekleme/düzenleme
		'servis-talepler',           // Talepler
		'servis-degerlendirmeler',   // Değerlendirmeler
		'servis-raporlar',           // Raporlar
		'servis-dashboard',          // Dashboard
		'servis-araclar',            // Araçlar
		'servis-arac-yonetim',       // Araç yönetim
		'servis-suruculer',          // Sürücüler
		'servis-surucu-yonetim',     // Sürücü yönetim
		'servis-hizmet-bolgeleri',   // Hizmet Bölgeleri
		'servis-yolcu-tipleri',      // Yolcu Tipleri
		'servis-yolcu-listesi',      // Yolcu Listesi
		'servis-iller',              // İller
		'servis-ilceler',            // İlçeler
		'servis-semtler',            // Semtler
		'servis-veritabani',         // Veritabanı
		'servis-ayarlar',            // Ayarlar
	), true);
}

/* -------------------------------------------------
 * Modüller (dosya yapısı ayrık)
 * ------------------------------------------------- */
	// Veritabanı ve yardımcılar
	require_once SERVIS_YONETIMI_PATH . 'inc/db.php';
	require_once SERVIS_YONETIMI_PATH . 'inc/helpers.php';
require_once SERVIS_YONETIMI_PATH . 'inc/helpers-arac.php';
require_once SERVIS_YONETIMI_PATH . 'inc/helpers-surucu.php';
require_once SERVIS_YONETIMI_PATH . 'inc/helpers-hizmet-bolgesi.php';
require_once SERVIS_YONETIMI_PATH . 'inc/helpers-yolcu-tipi.php';
require_once SERVIS_YONETIMI_PATH . 'inc/helpers-yolcu.php';
require_once SERVIS_YONETIMI_PATH . 'inc/helpers-il.php';
require_once SERVIS_YONETIMI_PATH . 'inc/helpers-ilce.php';
require_once SERVIS_YONETIMI_PATH . 'inc/helpers-semt.php';
	require_once SERVIS_YONETIMI_PATH . 'inc/capabilities.php';

// Custom Post Type
require_once SERVIS_YONETIMI_PATH . 'inc/cpt.php';

// Form ve Ajax
require_once SERVIS_YONETIMI_PATH . 'inc/forms.php';
require_once SERVIS_YONETIMI_PATH . 'inc/ajax.php';

// Harita ve güzergah
require_once SERVIS_YONETIMI_PATH . 'inc/maps.php';
require_once SERVIS_YONETIMI_PATH . 'inc/maps-polyline.php';

// Bildirim sistemi
require_once SERVIS_YONETIMI_PATH . 'inc/notifications.php';

// Değerlendirme modülü
require_once SERVIS_YONETIMI_PATH . 'inc/rate/db.php';
require_once SERVIS_YONETIMI_PATH . 'inc/rate/ajax.php';
require_once SERVIS_YONETIMI_PATH . 'inc/rate/frontend.php';
require_once SERVIS_YONETIMI_PATH . 'inc/rate/reports.php';

// REST API
require_once SERVIS_YONETIMI_PATH . 'inc/rest-api.php';

// Shortcode'lar
require_once SERVIS_YONETIMI_PATH . 'inc/shortcode.php';

// BuddyPress / profil sekmesi
require_once SERVIS_YONETIMI_PATH . 'inc/buddypress.php';

// Admin
require_once SERVIS_YONETIMI_PATH . 'admin/menu.php';
require_once SERVIS_YONETIMI_PATH . 'admin/admin-listeler.php';
require_once SERVIS_YONETIMI_PATH . 'admin/admin-yonetim.php';
require_once SERVIS_YONETIMI_PATH . 'admin/admin-talepler.php';
require_once SERVIS_YONETIMI_PATH . 'admin/admin-degerlendirmeler.php';
require_once SERVIS_YONETIMI_PATH . 'admin/admin-raporlar.php';
require_once SERVIS_YONETIMI_PATH . 'admin/admin-dashboard.php';
require_once SERVIS_YONETIMI_PATH . 'admin/admin-araclar.php';
require_once SERVIS_YONETIMI_PATH . 'admin/admin-arac-yonetim.php';
	require_once SERVIS_YONETIMI_PATH . 'admin/admin-suruculer.php';
	require_once SERVIS_YONETIMI_PATH . 'admin/admin-surucu-yonetim.php';
require_once SERVIS_YONETIMI_PATH . 'admin/admin-hizmet-bolgeleri.php';
require_once SERVIS_YONETIMI_PATH . 'admin/admin-yolcu-tipleri.php';
require_once SERVIS_YONETIMI_PATH . 'admin/admin-yolcu-listesi.php';
require_once SERVIS_YONETIMI_PATH . 'admin/admin-iller.php';
require_once SERVIS_YONETIMI_PATH . 'admin/admin-ilceler.php';
require_once SERVIS_YONETIMI_PATH . 'admin/admin-semtler.php';
require_once SERVIS_YONETIMI_PATH . 'admin/admin-veritabani.php';
	require_once SERVIS_YONETIMI_PATH . 'admin/admin-ayarlar.php';

/* -------------------------------------------------
 * ADMIN: Ortak asset'ler (yalnızca ilgili ekranlarda)
 * ------------------------------------------------- */
add_action('admin_enqueue_scripts', function ($hook) {
	if ( ! servis_yonetimi_is_plugin_page() ) return;

	// Ortak admin temel stil
	wp_enqueue_style(
		'servis-yonetimi-admin',
		SERVIS_YONETIMI_URL . 'assets/css/admin.css',
		array(),
		SERVIS_YONETIMI_VERSION
	);

	// Filtre bar stili (aylik-yemek-listesi stili)
	wp_enqueue_style(
		'servis-yonetimi-admin-filters',
		SERVIS_YONETIMI_URL . 'assets/css/admin-filters.css',
		array('servis-yonetimi-admin'),
		SERVIS_YONETIMI_VERSION
	);

	// Liste kartları stili
	wp_enqueue_style(
		'servis-yonetimi-admin-listeler',
		SERVIS_YONETIMI_URL . 'assets/css/admin-listeler.css',
		array('servis-yonetimi-admin-filters'),
		SERVIS_YONETIMI_VERSION
	);

	// WordPress Media Uploader için gerekli
	wp_enqueue_media();

	// Admin JavaScript
	wp_enqueue_script(
		'servis-yonetimi-admin',
		SERVIS_YONETIMI_URL . 'assets/js/admin.js',
		array('jquery', 'media-upload', 'media-views'),
		SERVIS_YONETIMI_VERSION,
		true
	);

	// Google Maps API (ayarlardan alınacak)
	$maps_key = get_option('servis_yonetimi_maps_api_key', '');
	if ( ! empty($maps_key) ) {
		// Google Maps API sadece bir kez yüklensin (async yükleme ile)
		if ( ! wp_script_is('google-maps', 'enqueued') && ! wp_script_is('google-maps', 'registered') ) {
			wp_enqueue_script(
				'google-maps',
				'https://maps.googleapis.com/maps/api/js?key=' . esc_attr($maps_key) . '&libraries=places,geometry&language=tr&loading=async',
				array(),
				null,
				true
			);
		}
		wp_enqueue_script(
			'servis-yonetimi-maps',
			SERVIS_YONETIMI_URL . 'assets/js/maps.js',
			array('jquery', 'google-maps'),
			SERVIS_YONETIMI_VERSION,
			true
		);
		wp_enqueue_style(
			'servis-yonetimi-maps',
			SERVIS_YONETIMI_URL . 'assets/css/maps.css',
			array('servis-yonetimi-admin'),
			SERVIS_YONETIMI_VERSION
		);
	}

	// Chart.js (raporlar ve dashboard için)
	if ( isset($_GET['page']) && in_array($_GET['page'], array('servis-raporlar', 'servis-dashboard'), true) ) { // phpcs:ignore
		wp_enqueue_script(
			'chartjs',
			'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js',
			array(),
			'4.4.0',
			true
		);
	}

	// Lokalizasyon
	$kriter_nonce = wp_create_nonce('servis_degerlendirme_kriter');
	wp_localize_script('servis-yonetimi-admin', 'servisYonetimi', array(
		'ajax_url' => admin_url('admin-ajax.php'),
		'nonce' => wp_create_nonce('servis_yonetimi_nonce'),
		'kriter_nonce' => $kriter_nonce,
		'maps_api_key' => $maps_key,
		'i18n' => array(
			'confirm_delete' => __('Bu servisi silmek istediğinizden emin misiniz?', 'servis-yonetimi'),
			'confirm_cancel' => __('İptal etmek istediğinizden emin misiniz?', 'servis-yonetimi'),
			'success' => __('İşlem başarılı', 'servis-yonetimi'),
			'error' => __('Bir hata oluştu', 'servis-yonetimi'),
		),
	));
}, 20);

/* -------------------------------------------------
 * FRONTEND asset'ler
 * ------------------------------------------------- */
add_action('wp_enqueue_scripts', function () {
	// Futura PT fontunu ekle (Türkçe karakter desteği ile)
	if ( ! has_action('wp_head', 'servis_yonetimi_add_futura_font') ) {
		add_action('wp_head', function() {
			echo '<link rel="preconnect" href="https://fonts.googleapis.com">';
			echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
			echo '<link href="https://fonts.googleapis.com/css2?family=Futura+PT:wght@400;500;600;700&subset=cyrillic,cyrillic-ext,latin,latin-ext&display=swap" rel="stylesheet">';
		}, 1);
	}
	
	// Dashicons (ikonlar için)
	wp_enqueue_style('dashicons');
	
	// Frontend CSS - Tüm sayfalarda yükle
	wp_enqueue_style(
		'servis-yonetimi-frontend',
		SERVIS_YONETIMI_URL . 'assets/css/frontend.css',
		array('dashicons'),
		SERVIS_YONETIMI_VERSION . '.' . time() // Cache busting için
	);

	// Lottie kütüphanesi (Lottie animasyonları için)
	wp_enqueue_script(
		'lottie',
		'https://cdnjs.cloudflare.com/ajax/libs/lottie-web/5.12.2/lottie.min.js',
		array(),
		'5.12.2',
		true
	);

	wp_enqueue_script(
		'servis-yonetimi-frontend',
		SERVIS_YONETIMI_URL . 'assets/js/frontend.js',
		array('jquery', 'lottie'),
		SERVIS_YONETIMI_VERSION,
		true
	);

	wp_enqueue_script(
		'servis-yonetimi-ajax-search',
		SERVIS_YONETIMI_URL . 'assets/js/ajax-search.js',
		array('jquery'),
		SERVIS_YONETIMI_VERSION,
		true
	);

	// Google Maps API (async yükleme ile)
	$maps_key = get_option('servis_yonetimi_maps_api_key', '');
	if ( ! empty($maps_key) ) {
		wp_enqueue_script(
			'google-maps',
			'https://maps.googleapis.com/maps/api/js?key=' . esc_attr($maps_key) . '&libraries=places,geometry&loading=async',
			array(),
			null,
			true
		);
		wp_enqueue_script(
			'servis-yonetimi-maps',
			SERVIS_YONETIMI_URL . 'assets/js/maps.js',
			array('jquery', 'google-maps'),
			SERVIS_YONETIMI_VERSION,
			true
		);
		wp_enqueue_style(
			'servis-yonetimi-maps',
			SERVIS_YONETIMI_URL . 'assets/css/maps.css',
			array('servis-yonetimi-frontend'),
			SERVIS_YONETIMI_VERSION
		);
	}

	// Servis detay sayfası URL'i
	$servis_detay_sayfasi_id = get_option('servis_yonetimi_page_servis_listesi', 0);
	$servis_detay_url = $servis_detay_sayfasi_id ? get_permalink($servis_detay_sayfasi_id) : '';
	
	wp_localize_script('servis-yonetimi-frontend', 'servisYonetimi', array(
		'ajax_url' => admin_url('admin-ajax.php'),
		'nonce' => wp_create_nonce('servis_yonetimi_nonce'),
		'maps_api_key' => $maps_key,
		'detay_url' => $servis_detay_url,
		'lottie_json_url' => SERVIS_YONETIMI_URL . 'assets/search-box-ikon.json',
	));
});

