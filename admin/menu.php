<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Admin Menü (üstte "Servis Yönetimi")
 * - Pozisyon: Dashboard'un hemen altı
 * - Alt menüler: Servisler, Yeni Servis, Talepler, Değerlendirmeler, Raporlar, Dashboard, Ayarlar
 */

/** Menü konumu */
if ( ! defined('SERVIS_YONETIMI_MENU_POS') ) {
	define('SERVIS_YONETIMI_MENU_POS', 2.9);
}

/** Eksik modül uyarısı */
if ( ! function_exists('servis_yonetimi_missing_module_notice') ) {
	function servis_yonetimi_missing_module_notice($func_name) {
		echo '<div class="wrap"><div class="notice notice-error"><p>';
		printf(
			esc_html__('Sayfa yüklenemedi. Eksik callback: %s. İlgili modül dosyasının yüklendiğinden emin olun.', 'servis-yonetimi'),
			'<code>' . esc_html($func_name) . '</code>'
		);
		echo '</p></div></div>';
	}
}

/** Güvenli sarmalayıcılar */
if ( ! function_exists('servis_yonetimi_cb_listeler') ) {
	function servis_yonetimi_cb_listeler() {
		if ( function_exists('servis_yonetimi_listeler_sayfa') ) {
			servis_yonetimi_listeler_sayfa();
		} else {
			servis_yonetimi_missing_module_notice('servis_yonetimi_listeler_sayfa');
		}
	}
}

if ( ! function_exists('servis_yonetimi_cb_yonetim') ) {
	function servis_yonetimi_cb_yonetim() {
		if ( function_exists('servis_yonetimi_yonetim_sayfa') ) {
			servis_yonetimi_yonetim_sayfa();
		} else {
			servis_yonetimi_missing_module_notice('servis_yonetimi_yonetim_sayfa');
		}
	}
}

if ( ! function_exists('servis_yonetimi_cb_talepler') ) {
	function servis_yonetimi_cb_talepler() {
		if ( function_exists('servis_yonetimi_talepler_sayfa') ) {
			servis_yonetimi_talepler_sayfa();
		} else {
			servis_yonetimi_missing_module_notice('servis_yonetimi_talepler_sayfa');
		}
	}
}

if ( ! function_exists('servis_yonetimi_cb_degerlendirmeler') ) {
	function servis_yonetimi_cb_degerlendirmeler() {
		if ( function_exists('servis_yonetimi_degerlendirmeler_sayfa') ) {
			servis_yonetimi_degerlendirmeler_sayfa();
		} else {
			servis_yonetimi_missing_module_notice('servis_yonetimi_degerlendirmeler_sayfa');
		}
	}
}

if ( ! function_exists('servis_yonetimi_cb_raporlar') ) {
	function servis_yonetimi_cb_raporlar() {
		if ( function_exists('servis_yonetimi_raporlar_sayfa') ) {
			servis_yonetimi_raporlar_sayfa();
		} else {
			servis_yonetimi_missing_module_notice('servis_yonetimi_raporlar_sayfa');
		}
	}
}

if ( ! function_exists('servis_yonetimi_cb_dashboard') ) {
	function servis_yonetimi_cb_dashboard() {
		if ( function_exists('servis_yonetimi_dashboard_sayfa') ) {
			servis_yonetimi_dashboard_sayfa();
		} else {
			servis_yonetimi_missing_module_notice('servis_yonetimi_dashboard_sayfa');
		}
	}
}

if ( ! function_exists('servis_yonetimi_cb_ayarlar') ) {
	function servis_yonetimi_cb_ayarlar() {
		if ( function_exists('servis_yonetimi_ayarlar_sayfa') ) {
			servis_yonetimi_ayarlar_sayfa();
		} else {
			servis_yonetimi_missing_module_notice('servis_yonetimi_ayarlar_sayfa');
		}
	}
}

/** Menü kayıt */
add_action('admin_menu', 'servis_yonetimi_register_admin_menu');
function servis_yonetimi_register_admin_menu() {
	$cap = 'manage_servisler';

	// ÜST MENÜ
	add_menu_page(
		__('Servis Yönetimi', 'servis-yonetimi'),
		__('Servis Yönetimi', 'servis-yonetimi'),
		$cap,
		'servis-yonetimi',
		'servis_yonetimi_cb_dashboard',
		'dashicons-car',
		SERVIS_YONETIMI_MENU_POS
	);

	// ALT: Yönetim (Dashboard) - İlk sıra
	add_submenu_page(
		'servis-yonetimi',
		__('Yönetim', 'servis-yonetimi'),
		__('Yönetim', 'servis-yonetimi'),
		$cap,
		'servis-yonetimi',
		'servis_yonetimi_cb_dashboard'
	);

	// ALT: Yolcu Listesi - İkinci sıra
	add_submenu_page(
		'servis-yonetimi',
		__('Yolcu Listesi', 'servis-yonetimi'),
		__('Yolcu Listesi', 'servis-yonetimi'),
		$cap,
		'servis-yolcu-listesi',
		'servis_yonetimi_cb_yolcu_listesi'
	);

	// ALT: Servisler (Liste) - İkinci sıra
	add_submenu_page(
		'servis-yonetimi',
		__('Servisler', 'servis-yonetimi'),
		__('Servisler', 'servis-yonetimi'),
		$cap,
		'servis-listeler',
		'servis_yonetimi_cb_listeler'
	);
	
	// Servisler menüsü - servis-yonetim sayfasına bağlı (gizli)
	add_submenu_page(
		'servis-yonetimi',
		__('Servisler', 'servis-yonetimi'),
		__('Servisler', 'servis-yonetimi'),
		'edit_servisler',
		'servis-yonetim',
		'servis_yonetimi_cb_yonetim'
	);

	// ALT: Araçlar - İkinci sıra
	add_submenu_page(
		'servis-yonetimi',
		__('Araçlar', 'servis-yonetimi'),
		__('Araçlar', 'servis-yonetimi'),
		$cap,
		'servis-araclar',
		'servis_yonetimi_cb_araclar'
	);

	// ALT: Sürücüler - Üçüncü sıra
	add_submenu_page(
		'servis-yonetimi',
		__('Sürücüler', 'servis-yonetimi'),
		__('Sürücüler', 'servis-yonetimi'),
		$cap,
		'servis-suruculer',
		'servis_yonetimi_cb_suruculer'
	);

	// ALT: Talepler
	add_submenu_page(
		'servis-yonetimi',
		__('Talepler', 'servis-yonetimi'),
		__('Talepler', 'servis-yonetimi'),
		'manage_servis_talepler',
		'servis-talepler',
		'servis_yonetimi_cb_talepler'
	);

	// ALT: Değerlendirmeler
	add_submenu_page(
		'servis-yonetimi',
		__('Değerlendirmeler', 'servis-yonetimi'),
		__('Değerlendirmeler', 'servis-yonetimi'),
		$cap,
		'servis-degerlendirmeler',
		'servis_yonetimi_cb_degerlendirmeler'
	);

	// ALT: Raporlar & Analiz
	add_submenu_page(
		'servis-yonetimi',
		__('Raporlar & Analiz', 'servis-yonetimi'),
		__('Raporlar', 'servis-yonetimi'),
		'view_servis_raporlar',
		'servis-raporlar',
		'servis_yonetimi_cb_raporlar'
	);

	// ALT: Hizmet Bölgeleri
	add_submenu_page(
		'servis-yonetimi',
		__('Hizmet Bölgeleri', 'servis-yonetimi'),
		__('Hizmet Bölgeleri', 'servis-yonetimi'),
		'edit_servisler',
		'servis-hizmet-bolgeleri',
		'servis_yonetimi_cb_hizmet_bolgeleri'
	);

	// ALT: Yolcu Tipleri
	add_submenu_page(
		'servis-yonetimi',
		__('Yolcu Tipleri', 'servis-yonetimi'),
		__('Yolcu Tipleri', 'servis-yonetimi'),
		'edit_servisler',
		'servis-yolcu-tipleri',
		'servis_yonetimi_cb_yolcu_tipleri'
	);

	// ALT: İller
	add_submenu_page(
		'servis-yonetimi',
		__('İller', 'servis-yonetimi'),
		__('İller', 'servis-yonetimi'),
		'edit_servisler',
		'servis-iller',
		'servis_yonetimi_cb_iller'
	);

	// ALT: İlçeler
	add_submenu_page(
		'servis-yonetimi',
		__('İlçeler', 'servis-yonetimi'),
		__('İlçeler', 'servis-yonetimi'),
		'edit_servisler',
		'servis-ilceler',
		'servis_yonetimi_cb_ilceler'
	);

	// ALT: Semtler
	add_submenu_page(
		'servis-yonetimi',
		__('Semtler', 'servis-yonetimi'),
		__('Semtler', 'servis-yonetimi'),
		'edit_servisler',
		'servis-semtler',
		'servis_yonetimi_cb_semtler'
	);

	// ALT: Ayarlar
	add_submenu_page(
		'servis-yonetimi',
		__('Ayarlar', 'servis-yonetimi'),
		__('Ayarlar', 'servis-yonetimi'),
		$cap,
		'servis-ayarlar',
		'servis_yonetimi_cb_ayarlar'
	);
	
	// Gizli sayfalar (menüde görünmez ama erişilebilir - ana menüye bağlı)
	// servis-yonetim sayfası (yukarıdaki Servisler menüsüne bağlı)
	add_submenu_page(
		'servis-yonetimi',
		__('Servisler', 'servis-yonetimi'),
		__('Servisler', 'servis-yonetimi'),
		'edit_servisler',
		'servis-yonetim',
		'servis_yonetimi_cb_yonetim'
	);
	
	// Yeni Araç
	add_submenu_page(
		'servis-yonetimi', // Ana menüye bağlı (filtreler çalışsın diye)
		__('Yeni Araç', 'servis-yonetimi'),
		__('Yeni Araç', 'servis-yonetimi'),
		'edit_servisler',
		'servis-arac-yonetim',
		'servis_yonetimi_cb_arac_yonetim'
	);
	
	// Yeni Sürücü
	add_submenu_page(
		'servis-yonetimi', // Ana menüye bağlı (filtreler çalışsın diye)
		__('Yeni Sürücü', 'servis-yonetimi'),
		__('Yeni Sürücü', 'servis-yonetimi'),
		'edit_servisler',
		'servis-surucu-yonetim',
		'servis_yonetimi_cb_surucu_yonetim'
	);
}

// Menüden gizli sayfaları CSS ile gizle
add_action('admin_head', 'servis_yonetimi_hide_menu_items');
function servis_yonetimi_hide_menu_items() {
	?>
	<style>
		/* Menüden gizli sayfaları gizle */
		#toplevel_page_servis-yonetimi .wp-submenu li a[href*="page=servis-yonetim"]:not([href*="page=servis-yonetimi"]),
		#toplevel_page_servis-yonetimi .wp-submenu li a[href*="page=servis-arac-yonetim"],
		#toplevel_page_servis-yonetimi .wp-submenu li a[href*="page=servis-surucu-yonetim"] {
			display: none !important;
		}
	</style>
	<script>
		jQuery(document).ready(function($) {
			// Menüden gizli sayfaları gizle (JavaScript fallback)
			$('#toplevel_page_servis-yonetimi .wp-submenu li').each(function() {
				var $link = $(this).find('a');
				var href = $link.attr('href');
				if (href && (
					(href.indexOf('page=servis-yonetim') !== -1 && href.indexOf('page=servis-yonetimi') === -1) ||
					href.indexOf('page=servis-arac-yonetim') !== -1 ||
					href.indexOf('page=servis-surucu-yonetim') !== -1
				)) {
					$(this).hide();
				}
			});
		});
	</script>
	<?php
}

// Düzenleme/yeni ekleme sayfalarındayken ilgili ana menüyü aktif göster
add_filter('parent_file', 'servis_yonetimi_set_active_menu');
add_filter('submenu_file', 'servis_yonetimi_set_active_submenu', 10, 2);

function servis_yonetimi_set_active_menu($parent_file) {
	$current_page = isset($_GET['page']) ? $_GET['page'] : '';
	
	// Düzenleme/yeni ekleme sayfalarındayken ana menüyü aktif göster
	if ( $current_page === 'servis-yonetim' || $current_page === 'servis-arac-yonetim' || $current_page === 'servis-surucu-yonetim' ) {
		return 'servis-yonetimi';
	}
	
	return $parent_file;
}

function servis_yonetimi_set_active_submenu($submenu_file, $parent_file) {
	$current_page = isset($_GET['page']) ? $_GET['page'] : '';
	
	// Düzenleme/yeni ekleme sayfalarındayken ilgili alt menüyü aktif göster
	if ( $parent_file === 'servis-yonetimi' ) {
		if ( $current_page === 'servis-yonetim' ) {
			return 'servis-yonetimi'; // Servisler menüsü aktif (liste sayfası)
		} elseif ( $current_page === 'servis-arac-yonetim' ) {
			return 'servis-araclar'; // Araçlar menüsü aktif
		} elseif ( $current_page === 'servis-surucu-yonetim' ) {
			return 'servis-suruculer'; // Sürücüler menüsü aktif
		}
	}
	
	return $submenu_file;
}

// Sayfa başlığını düzelt (admin_title filtresi)
add_filter('admin_title', 'servis_yonetimi_fix_page_title', 10, 2);
function servis_yonetimi_fix_page_title($admin_title, $title) {
	$current_page = isset($_GET['page']) ? $_GET['page'] : '';
	
	// servis-yonetim sayfası için başlığı düzelt
	if ( $current_page === 'servis-yonetim' ) {
		$servis_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
		if ( $servis_id > 0 ) {
			// Düzenleme modunda
			$new_title = __('Servisi Düzenle', 'servis-yonetimi');
		} else {
			// Yeni ekleme modunda
			$new_title = __('Yeni Servis Ekle', 'servis-yonetimi');
		}
		
		// Başlığı değiştir
		$admin_title = str_replace($title, $new_title, $admin_title);
	}
	
	// servis-arac-yonetim sayfası için başlığı düzelt
	if ( $current_page === 'servis-arac-yonetim' ) {
		$arac_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
		if ( $arac_id > 0 ) {
			// Düzenleme modunda
			$new_title = __('Aracı Düzenle', 'servis-yonetimi');
		} else {
			// Yeni ekleme modunda
			$new_title = __('Yeni Araç Ekle', 'servis-yonetimi');
		}
		
		// Başlığı değiştir
		$admin_title = str_replace($title, $new_title, $admin_title);
	}
	
	// servis-surucu-yonetim sayfası için başlığı düzelt
	if ( $current_page === 'servis-surucu-yonetim' ) {
		$surucu_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
		if ( $surucu_id > 0 ) {
			// Düzenleme modunda
			$new_title = __('Sürücüyü Düzenle', 'servis-yonetimi');
		} else {
			// Yeni ekleme modunda
			$new_title = __('Yeni Sürücü Ekle', 'servis-yonetimi');
		}
		
		// Başlığı değiştir
		$admin_title = str_replace($title, $new_title, $admin_title);
	}
	
	return $admin_title;
}

if ( ! function_exists('servis_yonetimi_cb_veritabani') ) {
	function servis_yonetimi_cb_veritabani() {
		if ( function_exists('servis_yonetimi_veritabani_sayfa') ) {
			servis_yonetimi_veritabani_sayfa();
		} else {
			servis_yonetimi_missing_module_notice('servis_yonetimi_veritabani_sayfa');
		}
	}
}

if ( ! function_exists('servis_yonetimi_cb_araclar') ) {
	function servis_yonetimi_cb_araclar() {
		if ( function_exists('servis_yonetimi_araclar_sayfa') ) {
			servis_yonetimi_araclar_sayfa();
		} else {
			servis_yonetimi_missing_module_notice('servis_yonetimi_araclar_sayfa');
		}
	}
}

if ( ! function_exists('servis_yonetimi_cb_arac_yonetim') ) {
	function servis_yonetimi_cb_arac_yonetim() {
		if ( function_exists('servis_yonetimi_arac_yonetim_sayfa') ) {
			servis_yonetimi_arac_yonetim_sayfa();
		} else {
			servis_yonetimi_missing_module_notice('servis_yonetimi_arac_yonetim_sayfa');
		}
	}
}

if ( ! function_exists('servis_yonetimi_cb_suruculer') ) {
	function servis_yonetimi_cb_suruculer() {
		if ( function_exists('servis_yonetimi_suruculer_sayfa') ) {
			servis_yonetimi_suruculer_sayfa();
		} else {
			servis_yonetimi_missing_module_notice('servis_yonetimi_suruculer_sayfa');
		}
	}
}

if ( ! function_exists('servis_yonetimi_cb_surucu_yonetim') ) {
	function servis_yonetimi_cb_surucu_yonetim() {
		if ( function_exists('servis_yonetimi_surucu_yonetim_sayfa') ) {
			servis_yonetimi_surucu_yonetim_sayfa();
		} else {
			servis_yonetimi_missing_module_notice('servis_yonetimi_surucu_yonetim_sayfa');
		}
	}
}

if ( ! function_exists('servis_yonetimi_cb_hizmet_bolgeleri') ) {
	function servis_yonetimi_cb_hizmet_bolgeleri() {
		if ( function_exists('servis_yonetimi_hizmet_bolgeleri_sayfa') ) {
			servis_yonetimi_hizmet_bolgeleri_sayfa();
		} else {
			servis_yonetimi_missing_module_notice('servis_yonetimi_hizmet_bolgeleri_sayfa');
		}
	}
}

if ( ! function_exists('servis_yonetimi_cb_iller') ) {
	function servis_yonetimi_cb_iller() {
		if ( function_exists('servis_yonetimi_iller_sayfa') ) {
			servis_yonetimi_iller_sayfa();
		} else {
			servis_yonetimi_missing_module_notice('servis_yonetimi_iller_sayfa');
		}
	}
}

if ( ! function_exists('servis_yonetimi_cb_ilceler') ) {
	function servis_yonetimi_cb_ilceler() {
		if ( function_exists('servis_yonetimi_ilceler_sayfa') ) {
			servis_yonetimi_ilceler_sayfa();
		} else {
			servis_yonetimi_missing_module_notice('servis_yonetimi_ilceler_sayfa');
		}
	}
}

if ( ! function_exists('servis_yonetimi_cb_semtler') ) {
	function servis_yonetimi_cb_semtler() {
		if ( function_exists('servis_yonetimi_semtler_sayfa') ) {
			servis_yonetimi_semtler_sayfa();
		} else {
			servis_yonetimi_missing_module_notice('servis_yonetimi_semtler_sayfa');
		}
	}
}

if ( ! function_exists('servis_yonetimi_cb_yolcu_listesi') ) {
	function servis_yonetimi_cb_yolcu_listesi() {
		if ( function_exists('servis_yonetimi_yolcu_listesi_sayfa') ) {
			servis_yonetimi_yolcu_listesi_sayfa();
		} else {
			servis_yonetimi_missing_module_notice('servis_yonetimi_yolcu_listesi_sayfa');
		}
	}
}

if ( ! function_exists('servis_yonetimi_cb_yolcu_tipleri') ) {
	function servis_yonetimi_cb_yolcu_tipleri() {
		if ( function_exists('servis_yonetimi_yolcu_tipleri_sayfa') ) {
			servis_yonetimi_yolcu_tipleri_sayfa();
		} else {
			servis_yonetimi_missing_module_notice('servis_yonetimi_yolcu_tipleri_sayfa');
		}
	}
}

/**
 * Menü sırasını Dashboard altına sabitle
 */
add_filter('custom_menu_order', '__return_true', 999);
add_filter('menu_order', function($menu_order) {
	if ( ! is_array($menu_order) ) return $menu_order;
	$slug = 'servis-yonetimi';
	$dash = 'index.php';

	if ( ! in_array($slug, $menu_order, true) ) return $menu_order;

	$menu_order = array_values(array_diff($menu_order, array($slug)));
	$idx = array_search($dash, $menu_order, true);
	if ($idx === false) {
		array_unshift($menu_order, $slug);
	} else {
		array_splice($menu_order, $idx+1, 0, array($slug));
	}
	return $menu_order;
}, 999);

