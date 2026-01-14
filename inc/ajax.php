<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Ajax İşlemleri
 */

// Çalışan arama AJAX
add_action('wp_ajax_calisan_ara', 'servis_yonetimi_ajax_calisan_ara');
function servis_yonetimi_ajax_calisan_ara() {
	// Nonce kontrolü
	if ( ! isset($_POST['nonce']) || ! wp_verify_nonce($_POST['nonce'], 'calisan_ara') ) {
		wp_send_json_error(array('message' => __('Güvenlik kontrolü başarısız.', 'servis-yonetimi')));
	}
	
	if ( ! servis_yonetimi_current_user_can('edit_servisler') ) {
		wp_send_json_error(array('message' => __('Yetkiniz yok.', 'servis-yonetimi')));
	}
	
	$arama = isset($_POST['arama']) ? trim(sanitize_text_field($_POST['arama'])) : '';
	
	if ( strlen($arama) < 3 ) {
		wp_send_json_success(array('data' => array()));
	}
	
	global $wpdb;
	
	// WordPress kullanıcılarını ara (user_login, display_name, user_email)
	$search_term = '%' . $wpdb->esc_like($arama) . '%';
	
	// Daha hızlı sorgu için index kullanımını optimize ediyoruz
	$users = $wpdb->get_results($wpdb->prepare(
		"SELECT ID, user_login, display_name, user_email 
		FROM {$wpdb->users} 
		WHERE user_login LIKE %s 
		   OR display_name LIKE %s 
		   OR user_email LIKE %s 
		ORDER BY 
			CASE 
				WHEN user_login LIKE %s THEN 1
				WHEN display_name LIKE %s THEN 2
				WHEN user_email LIKE %s THEN 3
				ELSE 4
			END,
			display_name ASC 
		LIMIT 20",
		$search_term,
		$search_term,
		$search_term,
		$wpdb->esc_like($arama) . '%', // Başta eşleşenler önce
		$wpdb->esc_like($arama) . '%',
		$wpdb->esc_like($arama) . '%'
	));
	
	$results = array();
	if ( $users && is_array($users) ) {
		foreach ( $users as $user ) {
			$results[] = array(
				'id' => intval($user->ID),
				'user_login' => $user->user_login ? $user->user_login : '',
				'display_name' => $user->display_name ? $user->display_name : '',
				'user_email' => $user->user_email ? $user->user_email : ''
			);
		}
	}
	
	wp_send_json_success(array('data' => $results));
}

// Servis kaydetme
add_action('wp_ajax_servis_kaydet', 'servis_yonetimi_ajax_kaydet');
function servis_yonetimi_ajax_kaydet() {
	check_ajax_referer('servis_yonetim_save', 'servis_yonetim_nonce');

	if ( ! servis_yonetimi_current_user_can('edit_servisler') ) {
		wp_send_json_error(array('message' => __('Yetkiniz yok.', 'servis-yonetimi')));
	}

	global $wpdb;
	$table = $wpdb->prefix . 'servisler';

	$servis_id = isset($_POST['servis_id']) ? intval($_POST['servis_id']) : 0;
	$is_edit = $servis_id > 0;

	// Veri hazırla (gidiş/dönüş araç ve şoför desteği)
	$servis_tipi = sanitize_text_field($_POST['servis_tipi'] ?? 'gidis');
	
	// Gidiş araç ve şoför
	$gidis_arac_id = ! empty($_POST['gidis_arac_id']) ? intval($_POST['gidis_arac_id']) : null;
	$gidis_surucu_id = ! empty($_POST['gidis_surucu_id']) ? intval($_POST['gidis_surucu_id']) : null;
	
	// Dönüş araç ve şoför
	$donus_arac_id = ! empty($_POST['donus_arac_id']) ? intval($_POST['donus_arac_id']) : null;
	$donus_surucu_id = ! empty($_POST['donus_surucu_id']) ? intval($_POST['donus_surucu_id']) : null;
	
	// Geriye dönük uyumluluk için arac_id ve surucu_id (gidiş için kullan)
	$arac_id = $gidis_arac_id;
	$surucu_id = $gidis_surucu_id;
	
	$data = array(
		'servis_no' => sanitize_text_field($_POST['servis_no']),
		'hizmet_bolgesi' => sanitize_text_field($_POST['hizmet_bolgesi']),
		'il_id' => ! empty($_POST['il_id']) ? intval($_POST['il_id']) : null,
		'ilce_id' => ! empty($_POST['ilce_id']) ? intval($_POST['ilce_id']) : null,
		'semt_id' => ! empty($_POST['semt_id']) ? intval($_POST['semt_id']) : null,
		'hareket_saati' => sanitize_text_field($_POST['hareket_saati']),
		'donus_saati' => sanitize_text_field($_POST['donus_saati'] ?? ''),
		'arac_id' => $arac_id,
		'surucu_id' => $surucu_id,
		'gidis_arac_id' => $gidis_arac_id,
		'gidis_surucu_id' => $gidis_surucu_id,
		'donus_arac_id' => $donus_arac_id,
		'donus_surucu_id' => $donus_surucu_id,
		'durum' => sanitize_text_field($_POST['durum'] ?? 'aktif'),
		'servis_tipi' => $servis_tipi,
		'anahtar_kelimeler' => sanitize_textarea_field($_POST['anahtar_kelimeler'] ?? ''),
		'notlar' => sanitize_textarea_field($_POST['notlar'] ?? ''),
	);

	$format = array('%s', '%s', '%d', '%d', '%d', '%s', '%s', '%d', '%d', '%d', '%d', '%d', '%d', '%s', '%s', '%s', '%s');

	if ( $is_edit ) {
		$result = $wpdb->update($table, $data, array('id' => $servis_id), $format, array('%d'));
	} else {
		$result = $wpdb->insert($table, $data, $format);
		$servis_id = $wpdb->insert_id;
	}

	if ( $result !== false ) {
		wp_send_json_success(array(
			'message' => $is_edit ? __('Servis güncellendi.', 'servis-yonetimi') : __('Servis eklendi.', 'servis-yonetimi'),
			'servis_id' => $servis_id,
			'redirect' => admin_url('admin.php?page=servis-yonetim&id=' . $servis_id),
		));
	} else {
		wp_send_json_error(array('message' => __('Kayıt sırasında bir hata oluştu.', 'servis-yonetimi')));
	}
}

// Servis silme
add_action('wp_ajax_servis_sil', 'servis_yonetimi_ajax_sil');
function servis_yonetimi_ajax_sil() {
	$servis_id = isset($_POST['id']) ? intval($_POST['id']) : 0;
	check_ajax_referer('servis_sil_' . $servis_id, 'nonce');

	if ( ! servis_yonetimi_current_user_can('delete_servisler') ) {
		wp_send_json_error(array('message' => __('Yetkiniz yok.', 'servis-yonetimi')));
	}

	global $wpdb;
	$table = $wpdb->prefix . 'servisler';

	$result = $wpdb->delete($table, array('id' => $servis_id), array('%d'));

	if ( $result !== false ) {
		wp_send_json_success(array('message' => __('Servis silindi.', 'servis-yonetimi')));
	} else {
		wp_send_json_error(array('message' => __('Silme sırasında bir hata oluştu.', 'servis-yonetimi')));
	}
}

// Durakları getir
add_action('wp_ajax_get_servis_duraklari', 'servis_yonetimi_ajax_get_duraklari');
add_action('wp_ajax_nopriv_get_servis_duraklari', 'servis_yonetimi_ajax_get_duraklari');
function servis_yonetimi_ajax_get_duraklari() {
	check_ajax_referer('servis_yonetimi_nonce', 'nonce');

	$servis_id = isset($_POST['servis_id']) ? intval($_POST['servis_id']) : 0;
	$yon = isset($_POST['yon']) ? sanitize_text_field($_POST['yon']) : 'her_ikisi';

	if ( ! $servis_id ) {
		wp_send_json_error(array('message' => __('Servis ID gerekli.', 'servis-yonetimi')));
	}

	$duraklar = servis_get_duraklari($servis_id, $yon);
	$formatted = array();

	foreach ( $duraklar as $durak ) {
		$formatted[] = array(
			'id' => $durak->id,
			'nokta_no' => $durak->nokta_no,
			'adi' => $durak->durak_adi,
			'lat' => floatval($durak->lat),
			'lng' => floatval($durak->lng),
			'adres' => $durak->adres,
			'aciklama' => $durak->aciklama ?? '',
			'saat' => $durak->tahmini_saat,
			'tahmini_saat_gidis' => $durak->tahmini_saat_gidis ?? '',
			'tahmini_saat_donus' => $durak->tahmini_saat_donus ?? '',
			'yon' => $durak->yon,
		);
	}

	wp_send_json_success($formatted);
}

// Güzergah araması
add_action('wp_ajax_servis_guzergah_arama', 'servis_yonetimi_ajax_guzergah_arama');
add_action('wp_ajax_nopriv_servis_guzergah_arama', 'servis_yonetimi_ajax_guzergah_arama');
function servis_yonetimi_ajax_guzergah_arama() {
	check_ajax_referer('servis_yonetimi_nonce', 'nonce');

	$query = isset($_POST['query']) ? sanitize_text_field($_POST['query']) : '';
	$lat = isset($_POST['lat']) ? floatval($_POST['lat']) : null;
	$lng = isset($_POST['lng']) ? floatval($_POST['lng']) : null;

	if ( empty($query) && ( $lat === null || $lng === null ) ) {
		wp_send_json_error(array('message' => __('Arama terimi veya konum gerekli.', 'servis-yonetimi')));
	}

	$results = array();

	if ( $lat !== null && $lng !== null ) {
		// Konum bazlı arama
		$nearby = servis_yonetimi_find_nearby_services($lat, $lng, 10, 20);
		foreach ( $nearby as $item ) {
			$results[] = array(
				'servis_id' => $item['servis']->id,
				'servis_no' => $item['servis']->servis_no,
				'hizmet_bolgesi' => $item['servis']->hizmet_bolgesi,
				'lokasyon' => $item['servis']->lokasyon,
				'distance' => $item['distance'],
				'closest_durak' => $item['closest_durak']->durak_adi,
			);
		}
	} else {
		// Metin bazlı arama
		$servisler = servis_get_all('aktif', array('search' => $query));
		foreach ( $servisler as $servis ) {
			$results[] = array(
				'servis_id' => $servis->id,
				'servis_no' => $servis->servis_no,
				'hizmet_bolgesi' => $servis->hizmet_bolgesi,
				'lokasyon' => $servis->lokasyon,
			);
		}
	}

	wp_send_json_success($results);
}

// Frontend servis arama (il/ilçe/semt/anahtar kelimeler/duraklar)
add_action('wp_ajax_servis_frontend_arama', 'servis_yonetimi_ajax_frontend_arama');
add_action('wp_ajax_nopriv_servis_frontend_arama', 'servis_yonetimi_ajax_frontend_arama');
function servis_yonetimi_ajax_frontend_arama() {
	check_ajax_referer('servis_yonetimi_nonce', 'nonce');

	$query = isset($_POST['query']) ? sanitize_text_field($_POST['query']) : '';
	$il_id = isset($_POST['il_id']) ? intval($_POST['il_id']) : 0;
	$ilce_id = isset($_POST['ilce_id']) ? intval($_POST['ilce_id']) : 0;
	$semt_id = isset($_POST['semt_id']) ? intval($_POST['semt_id']) : 0;

	// Query boş olsa bile tüm servisleri döndür (tab filtreleme için)

	global $wpdb;
	$table_servisler = $wpdb->prefix . 'servisler';
	$table_duraklar = $wpdb->prefix . 'servis_guzergah_noktalari';
	
	$where = array('s.durum = %s');
	$where_values = array('aktif');
	
	// İl/İlçe/Semt filtreleme
	if ( $il_id > 0 ) {
		$where[] = 's.il_id = %d';
		$where_values[] = $il_id;
	}
	if ( $ilce_id > 0 ) {
		$where[] = 's.ilce_id = %d';
		$where_values[] = $ilce_id;
	}
	if ( $semt_id > 0 ) {
		$where[] = 's.semt_id = %d';
		$where_values[] = $semt_id;
	}
	
	// Metin araması (anahtar kelimeler, servis no, hizmet bölgesi, lokasyon, il, ilçe, semt, durak adları)
	if ( ! empty($query) ) {
		require_once SERVIS_YONETIMI_PATH . 'inc/helpers-il.php';
		require_once SERVIS_YONETIMI_PATH . 'inc/helpers-ilce.php';
		require_once SERVIS_YONETIMI_PATH . 'inc/helpers-semt.php';
		
		$search_term = '%' . $wpdb->esc_like($query) . '%';
		
		// İl/İlçe/Semt ID'lerini bul
		$il_ids = $wpdb->get_col($wpdb->prepare(
			"SELECT id FROM {$wpdb->prefix}servis_iller WHERE adi LIKE %s",
			$search_term
		));
		$ilce_ids = $wpdb->get_col($wpdb->prepare(
			"SELECT id FROM {$wpdb->prefix}servis_ilceler WHERE adi LIKE %s",
			$search_term
		));
		$semt_ids = $wpdb->get_col($wpdb->prepare(
			"SELECT id FROM {$wpdb->prefix}servis_semtler WHERE adi LIKE %s",
			$search_term
		));
		
		$il_where = '';
		if ( ! empty($il_ids) ) {
			$il_placeholders = implode(',', array_fill(0, count($il_ids), '%d'));
			$il_where = " OR s.il_id IN ($il_placeholders)";
			$where_values = array_merge($where_values, $il_ids);
		}
		
		$ilce_where = '';
		if ( ! empty($ilce_ids) ) {
			$ilce_placeholders = implode(',', array_fill(0, count($ilce_ids), '%d'));
			$ilce_where = " OR s.ilce_id IN ($ilce_placeholders)";
			$where_values = array_merge($where_values, $ilce_ids);
		}
		
		$semt_where = '';
		if ( ! empty($semt_ids) ) {
			$semt_placeholders = implode(',', array_fill(0, count($semt_ids), '%d'));
			$semt_where = " OR s.semt_id IN ($semt_placeholders)";
			$where_values = array_merge($where_values, $semt_ids);
		}
		
		$where[] = '(s.servis_no LIKE %s OR s.hizmet_bolgesi LIKE %s OR s.lokasyon LIKE %s OR s.anahtar_kelimeler LIKE %s' . $il_where . $ilce_where . $semt_where . ' OR EXISTS (
			SELECT 1 FROM ' . $table_duraklar . ' d 
			WHERE d.servis_id = s.id AND d.durak_adi LIKE %s
		))';
		$where_values[] = $search_term;
		$where_values[] = $search_term;
		$where_values[] = $search_term;
		$where_values[] = $search_term;
		$where_values[] = $search_term;
	}
	
	$where_sql = implode(' AND ', $where);
	$sql = "SELECT DISTINCT s.* FROM {$table_servisler} s WHERE {$where_sql} ORDER BY s.servis_no ASC";
	
	if ( ! empty($where_values) ) {
		$sql = $wpdb->prepare($sql, $where_values);
	}
	
	$servisler = $wpdb->get_results($sql);
	
	// İl/İlçe/Semt helper'ları
	require_once SERVIS_YONETIMI_PATH . 'inc/helpers-il.php';
	require_once SERVIS_YONETIMI_PATH . 'inc/helpers-ilce.php';
	require_once SERVIS_YONETIMI_PATH . 'inc/helpers-semt.php';
	
	$results = array();
	foreach ( $servisler as $servis ) {
		// Güzergah isimlerini al (durak adları)
		$duraklar = servis_get_duraklari($servis->id);
		$guzergah_isimleri = array();
		foreach ( $duraklar as $durak ) {
			$guzergah_isimleri[] = $durak->durak_adi;
		}
		
		// İl/İlçe/Semt bilgileri
		$il_adi = '';
		$ilce_adi = '';
		$semt_adi = '';
		if ( $servis->il_id ) {
			$il = il_get_by_id($servis->il_id);
			if ( $il ) {
				$il_adi = $il->adi;
			}
		}
		if ( $servis->ilce_id ) {
			$ilce = ilce_get_by_id($servis->ilce_id);
			if ( $ilce ) {
				$ilce_adi = $ilce->adi;
			}
		}
		if ( $servis->semt_id ) {
			$semt = semt_get_by_id($servis->semt_id);
			if ( $semt ) {
				$semt_adi = $semt->adi;
			}
		}
		
		// Servis görseli
		$servis_gorsel = '';
		if ( $servis->arac_id ) {
			require_once SERVIS_YONETIMI_PATH . 'inc/helpers-arac.php';
			$arac = arac_get_by_id($servis->arac_id);
			if ( $arac && isset($arac->gorsel) && $arac->gorsel ) {
				$servis_gorsel = wp_get_attachment_image_url($arac->gorsel, 'medium');
			}
		}
		if ( ! $servis_gorsel ) {
			$default_gorsel = get_option('servis_yonetimi_arac_default_gorsel', 0);
			if ( $default_gorsel ) {
				$servis_gorsel = wp_get_attachment_image_url($default_gorsel, 'medium');
			}
		}
		
		$results[] = array(
			'id' => $servis->id,
			'servis_no' => $servis->servis_no,
			'hizmet_bolgesi' => $servis->hizmet_bolgesi,
			'lokasyon' => $servis->lokasyon,
			'il_adi' => $il_adi,
			'ilce_adi' => $ilce_adi,
			'semt_adi' => $semt_adi,
			'hareket_saati' => $servis->hareket_saati,
			'notlar' => $servis->notlar,
			'anahtar_kelimeler' => $servis->anahtar_kelimeler,
			'guzergah_isimleri' => $guzergah_isimleri,
			'gorsel' => $servis_gorsel,
		);
	}
	
	wp_send_json_success(array('servisler' => $results));
}

// Frontend servis detay
add_action('wp_ajax_servis_frontend_detay', 'servis_yonetimi_ajax_frontend_detay');
add_action('wp_ajax_nopriv_servis_frontend_detay', 'servis_yonetimi_ajax_frontend_detay');
function servis_yonetimi_ajax_frontend_detay() {
	check_ajax_referer('servis_yonetimi_nonce', 'nonce');

	$servis_id = isset($_POST['servis_id']) ? intval($_POST['servis_id']) : 0;
	
	if ( ! $servis_id ) {
		wp_send_json_error(array('message' => __('Servis ID gerekli.', 'servis-yonetimi')));
	}

	$servis = servis_get_by_id($servis_id);
	if ( ! $servis || $servis->durum !== 'aktif' ) {
		wp_send_json_error(array('message' => __('Servis bulunamadı.', 'servis-yonetimi')));
	}

	// Duraklar
	$duraklar = servis_get_duraklari($servis->id);
	
	// İl/İlçe/Semt bilgileri
	require_once SERVIS_YONETIMI_PATH . 'inc/helpers-il.php';
	require_once SERVIS_YONETIMI_PATH . 'inc/helpers-ilce.php';
	require_once SERVIS_YONETIMI_PATH . 'inc/helpers-semt.php';
	$il = $servis->il_id ? il_get_by_id($servis->il_id) : null;
	$ilce = $servis->ilce_id ? ilce_get_by_id($servis->ilce_id) : null;
	$semt = $servis->semt_id ? semt_get_by_id($servis->semt_id) : null;
	
	// Gidiş/Dönüş araç ve şoför bilgileri
	$servis_tipi = $servis->servis_tipi ?? 'gidis';
	$gidis_arac_id = isset($servis->gidis_arac_id) && $servis->gidis_arac_id ? $servis->gidis_arac_id : ($servis->arac_id ?? null);
	$gidis_surucu_id = isset($servis->gidis_surucu_id) && $servis->gidis_surucu_id ? $servis->gidis_surucu_id : ($servis->surucu_id ?? null);
	$donus_arac_id = isset($servis->donus_arac_id) && $servis->donus_arac_id ? $servis->donus_arac_id : null;
	$donus_surucu_id = isset($servis->donus_surucu_id) && $servis->donus_surucu_id ? $servis->donus_surucu_id : null;
	
	// Araç bilgileri
	require_once SERVIS_YONETIMI_PATH . 'inc/helpers-arac.php';
	require_once SERVIS_YONETIMI_PATH . 'inc/helpers-surucu.php';
	
	$gidis_arac = $gidis_arac_id ? arac_get_by_id($gidis_arac_id) : null;
	$gidis_surucu = $gidis_surucu_id ? surucu_get_by_id($gidis_surucu_id) : null;
	$donus_arac = $donus_arac_id ? arac_get_by_id($donus_arac_id) : null;
	$donus_surucu = $donus_surucu_id ? surucu_get_by_id($donus_surucu_id) : null;
	
	// Geriye dönük uyumluluk için
	$arac = $gidis_arac;
	$surucu = $gidis_surucu;
	
	// Gidiş ve dönüş aynı mı kontrol et
	$gidis_donus_ayni = false;
	if ( $gidis_arac_id && $donus_arac_id && $gidis_arac_id == $donus_arac_id && 
		 $gidis_surucu_id && $donus_surucu_id && $gidis_surucu_id == $donus_surucu_id ) {
		$gidis_donus_ayni = true;
	}
	
	// Servis görseli
	$servis_gorsel = '';
	if ( $arac && isset($arac->gorsel) && $arac->gorsel ) {
		$servis_gorsel = wp_get_attachment_image_url($arac->gorsel, 'medium');
	}
	if ( ! $servis_gorsel ) {
		$default_gorsel = get_option('servis_yonetimi_arac_default_gorsel', 0);
		if ( $default_gorsel ) {
			$servis_gorsel = wp_get_attachment_image_url($default_gorsel, 'medium');
		}
	}
	
	// Sürücü görseli
	$surucu_gorsel = '';
	if ( $surucu && isset($surucu->gorsel) && $surucu->gorsel ) {
		$surucu_gorsel = wp_get_attachment_image_url($surucu->gorsel, 'medium');
	}
	if ( ! $surucu_gorsel ) {
		$default_gorsel = get_option('servis_yonetimi_surucu_default_gorsel', 0);
		if ( $default_gorsel ) {
			$surucu_gorsel = wp_get_attachment_image_url($default_gorsel, 'medium');
		}
	}
	
	// Kapasite bilgisi
	$kapasite_text = '';
	if ( $arac ) {
		$kapasite_asil = intval($arac->kapasite_asil);
		$kapasite_yedek = intval($arac->kapasite_yedek);
		$kapasite_toplam = $kapasite_asil + $kapasite_yedek;
		
		// Mevcut kapasite durumu
		require_once SERVIS_YONETIMI_PATH . 'inc/helpers-yolcu.php';
		$yolcu_detay = servis_get_yolcu_sayilari_detay($servis_id);
		$gidis_yolcu = $yolcu_detay['gidis']['toplam'];
		$donus_yolcu = $yolcu_detay['donus']['toplam'];
		$maks_yolcu = max($gidis_yolcu, $donus_yolcu);
		
		$kapasite_durum = '';
		if ( $maks_yolcu >= $kapasite_toplam ) {
			$kapasite_durum = ' (Dolu)';
		} elseif ( $maks_yolcu > 0 ) {
			$kapasite_durum = ' (' . $maks_yolcu . '/' . $kapasite_toplam . ')';
		}
		
		$kapasite_text = $kapasite_asil . '+' . $kapasite_yedek . $kapasite_durum;
	}
	
	// Güzergah polyline
	$guzergah_polyline = $servis->guzergah_polyline;
	$guzergah_noktalari = $servis->guzergah_noktalari ? json_decode($servis->guzergah_noktalari, true) : array();
	
	// Talep sayfası URL'i
	$talep_sayfasi_id = get_option('servis_yonetimi_page_talep', 0);
	$talep_sayfasi_url = $talep_sayfasi_id ? get_permalink($talep_sayfasi_id) . '?servis_id=' . $servis_id : '#';
	
	ob_start();
	include SERVIS_YONETIMI_PATH . 'templates/frontend/servis-detay-modal.php';
	$html = ob_get_clean();
	
	wp_send_json_success(array('html' => $html));
}

// Frontend talep formu - Tip seçim sayfası (hızlı yükleme için cache'lenmiş)
add_action('wp_ajax_servis_frontend_talep_form', 'servis_yonetimi_ajax_frontend_talep_form');
add_action('wp_ajax_nopriv_servis_frontend_talep_form', 'servis_yonetimi_ajax_frontend_talep_form');
function servis_yonetimi_ajax_frontend_talep_form() {
	// Nonce kontrolü
	if ( ! isset($_POST['nonce']) || ! wp_verify_nonce($_POST['nonce'], 'servis_yonetimi_nonce') ) {
		wp_send_json_error(array('message' => __('Güvenlik kontrolü başarısız.', 'servis-yonetimi')));
		return;
	}

	$talep_tipi = isset($_POST['talep_tipi']) ? sanitize_text_field($_POST['talep_tipi']) : '';
	
	// Timeout artır (PHP tarafında)
	@set_time_limit(15); // 15 saniye
	
	// Hata yakalama için try-catch
	try {
		ob_start();
		
		if ( empty($talep_tipi) ) {
			// İlk açılışta tip seçim sayfasını göster
			include SERVIS_YONETIMI_PATH . 'templates/frontend/talep-tip-secim.php';
		} else {
			// Seçilen tipe göre formu göster
			switch ( $talep_tipi ) {
				case 'servis_kayit':
					include SERVIS_YONETIMI_PATH . 'templates/frontend/talep-form-servis-kayit.php';
					break;
				case 'servis_degisiklik':
					include SERVIS_YONETIMI_PATH . 'templates/frontend/talep-form-servis-degisiklik.php';
					break;
				case 'gunluk_servis':
					include SERVIS_YONETIMI_PATH . 'templates/frontend/talep-form-gunluk-servis.php';
					break;
				case 'diger':
					include SERVIS_YONETIMI_PATH . 'templates/frontend/talep-form-diger.php';
					break;
				default:
					include SERVIS_YONETIMI_PATH . 'templates/frontend/talep-tip-secim.php';
			}
		}
		
		$html = ob_get_clean();
		
		if ( empty($html) ) {
			wp_send_json_error(array('message' => __('Form içeriği oluşturulamadı.', 'servis-yonetimi')));
			return;
		}
		
		wp_send_json_success(array('html' => $html));
		
	} catch ( Exception $e ) {
		ob_end_clean();
		wp_send_json_error(array('message' => __('Bir hata oluştu: ', 'servis-yonetimi') . $e->getMessage()));
	}
}

// Durak kaydetme
add_action('wp_ajax_durak_kaydet', 'servis_yonetimi_ajax_durak_kaydet');
function servis_yonetimi_ajax_durak_kaydet() {
	if ( ! servis_yonetimi_current_user_can('edit_servisler') ) {
		wp_send_json_error(array('message' => __('Yetkiniz yok.', 'servis-yonetimi')));
	}

	global $wpdb;
	$table = $wpdb->prefix . 'servis_guzergah_noktalari';

	$durak_id = isset($_POST['durak_id']) ? intval($_POST['durak_id']) : 0;
	$servis_id = isset($_POST['servis_id']) ? intval($_POST['servis_id']) : 0;
	$is_edit = $durak_id > 0;

	if ( ! $servis_id ) {
		wp_send_json_error(array('message' => __('Servis ID gerekli.', 'servis-yonetimi')));
	}

	// Nokta No otomatik ata (eğer yoksa veya 0 ise)
	$nokta_no = ! empty($_POST['nokta_no']) ? intval($_POST['nokta_no']) : 0;
	if ( $nokta_no <= 0 ) {
		// En yüksek nokta_no'yu bul
		$max_nokta = $wpdb->get_var($wpdb->prepare(
			"SELECT MAX(nokta_no) FROM {$table} WHERE servis_id = %d",
			$servis_id
		));
		$nokta_no = ($max_nokta ? intval($max_nokta) : 0) + 1;
	}

	$data = array(
		'servis_id' => $servis_id,
		'nokta_no' => $nokta_no,
		'durak_adi' => sanitize_text_field($_POST['durak_adi']),
		'lat' => floatval($_POST['lat']),
		'lng' => floatval($_POST['lng']),
		'adres' => sanitize_textarea_field($_POST['adres'] ?? ''),
		'aciklama' => sanitize_textarea_field($_POST['aciklama'] ?? ''),
		'tahmini_saat' => ! empty($_POST['tahmini_saat']) ? sanitize_text_field($_POST['tahmini_saat']) : null,
		'tahmini_saat_gidis' => ! empty($_POST['tahmini_saat_gidis']) ? sanitize_text_field($_POST['tahmini_saat_gidis']) : null,
		'tahmini_saat_donus' => ! empty($_POST['tahmini_saat_donus']) ? sanitize_text_field($_POST['tahmini_saat_donus']) : null,
		'yon' => sanitize_text_field($_POST['yon'] ?? 'her_ikisi'),
	);

	$format = array('%d', '%d', '%s', '%f', '%f', '%s', '%s', '%s', '%s', '%s', '%s');

	if ( $is_edit ) {
		$result = $wpdb->update($table, $data, array('id' => $durak_id), $format, array('%d'));
	} else {
		$result = $wpdb->insert($table, $data, $format);
		$durak_id = $wpdb->insert_id;
	}

	if ( $result !== false ) {
		// Güncellenen/eklenen durağı döndür (SELECT yerine mevcut veriyi kullan)
		wp_send_json_success(array(
			'message' => $is_edit ? __('Durak güncellendi.', 'servis-yonetimi') : __('Durak eklendi.', 'servis-yonetimi'),
			'durak_id' => $durak_id,
			'durak' => array(
				'id' => $durak_id,
				'nokta_no' => $nokta_no,
				'durak_adi' => sanitize_text_field($_POST['durak_adi']),
				'adres' => sanitize_textarea_field($_POST['adres'] ?? ''),
				'aciklama' => sanitize_textarea_field($_POST['aciklama'] ?? ''),
				'tahmini_saat_gidis' => ! empty($_POST['tahmini_saat_gidis']) ? sanitize_text_field($_POST['tahmini_saat_gidis']) : '',
				'tahmini_saat_donus' => ! empty($_POST['tahmini_saat_donus']) ? sanitize_text_field($_POST['tahmini_saat_donus']) : '',
				'yon' => sanitize_text_field($_POST['yon'] ?? 'her_ikisi'),
				'lat' => floatval($_POST['lat']),
				'lng' => floatval($_POST['lng']),
			),
			'nonce' => wp_create_nonce('durak_sil_' . $durak_id),
		));
	} else {
		wp_send_json_error(array('message' => __('Kayıt sırasında bir hata oluştu.', 'servis-yonetimi') . ' ' . $wpdb->last_error));
	}
}

// Durak sıralama
add_action('wp_ajax_durak_sirala', 'servis_yonetimi_ajax_durak_sirala');
function servis_yonetimi_ajax_durak_sirala() {
	if ( ! isset($_POST['nonce']) || ! wp_verify_nonce($_POST['nonce'], 'servis_yonetimi_nonce') ) {
		wp_send_json_error(array('message' => __('Güvenlik kontrolü başarısız.', 'servis-yonetimi')));
		return;
	}
	
	if ( ! servis_yonetimi_current_user_can('edit_servisler') ) {
		wp_send_json_error(array('message' => __('Yetkiniz yok.', 'servis-yonetimi')));
		return;
	}

	global $wpdb;
	$table = $wpdb->prefix . 'servis_guzergah_noktalari';

	$servis_id = isset($_POST['servis_id']) ? intval($_POST['servis_id']) : 0;
	$duraklar_json = isset($_POST['duraklar']) ? wp_unslash($_POST['duraklar']) : '';
	
	if ( ! $servis_id || ! $duraklar_json ) {
		wp_send_json_error(array('message' => __('Geçersiz veri.', 'servis-yonetimi')));
		return;
	}

	$duraklar = json_decode($duraklar_json, true);
	
	if ( ! is_array($duraklar) ) {
		wp_send_json_error(array('message' => __('Geçersiz veri formatı.', 'servis-yonetimi')));
		return;
	}

	// Tüm durakların nokta_no değerlerini güncelle
	$wpdb->query('START TRANSACTION');
	
	foreach ( $duraklar as $durak ) {
		$durak_id = intval($durak['id']);
		$nokta_no = intval($durak['nokta_no']);
		
		$result = $wpdb->update(
			$table,
			array('nokta_no' => $nokta_no),
			array('id' => $durak_id, 'servis_id' => $servis_id),
			array('%d'),
			array('%d', '%d')
		);
		
		if ( $result === false ) {
			$wpdb->query('ROLLBACK');
			wp_send_json_error(array('message' => __('Sıralama güncellenirken bir hata oluştu.', 'servis-yonetimi')));
			return;
		}
	}
	
	$wpdb->query('COMMIT');
	wp_send_json_success(array('message' => __('Sıralama güncellendi.', 'servis-yonetimi')));
}

// Durak silme
add_action('wp_ajax_durak_sil', 'servis_yonetimi_ajax_durak_sil');
function servis_yonetimi_ajax_durak_sil() {
	$durak_id = isset($_POST['durak_id']) ? intval($_POST['durak_id']) : 0;
	check_ajax_referer('durak_sil_' . $durak_id, 'nonce');

	if ( ! servis_yonetimi_current_user_can('edit_servisler') ) {
		wp_send_json_error(array('message' => __('Yetkiniz yok.', 'servis-yonetimi')));
	}

	global $wpdb;
	$table = $wpdb->prefix . 'servis_guzergah_noktalari';

	$result = $wpdb->delete($table, array('id' => $durak_id), array('%d'));

	if ( $result !== false ) {
		wp_send_json_success(array('message' => __('Durak silindi.', 'servis-yonetimi')));
	} else {
		wp_send_json_error(array('message' => __('Silme sırasında bir hata oluştu.', 'servis-yonetimi')));
	}
}

// Günlük kullanım talebi
add_action('wp_ajax_servis_gunluk_talep', 'servis_yonetimi_ajax_gunluk_talep');
add_action('wp_ajax_nopriv_servis_gunluk_talep', 'servis_yonetimi_ajax_gunluk_talep');
function servis_yonetimi_ajax_gunluk_talep() {
	check_ajax_referer('servis_yonetimi_nonce', 'nonce');

	global $wpdb;
	$table = $wpdb->prefix . 'servis_kullanicilar';

	$servis_id = intval($_POST['servis_id']);
	$user_id = is_user_logged_in() ? get_current_user_id() : 0;
	$kullanim_tarihi = sanitize_text_field($_POST['kullanim_tarihi']);

	// Kapasite kontrolü
	$kapasite_kontrol = servis_kapasite_kontrol($servis_id, $kullanim_tarihi);
	if ( $kapasite_kontrol['dolu'] ) {
		wp_send_json_error(array('message' => __('Bu tarih için servis kapasitesi dolmuş.', 'servis-yonetimi')));
	}

	// Onay modu kontrolü
	$onay_modu = get_option('servis_yonetimi_gunluk_onay_modu', 'manuel');
	$talep_durumu = ($onay_modu === 'otomatik') ? 'onaylandi' : 'beklemede';

	$data = array(
		'gidis_servis_id' => $servis_id,
		'user_id' => $user_id,
		'kayit_tipi' => 'gunluk',
		'kullanim_tarihi' => $kullanim_tarihi,
		'gidis_bindi_durak_id' => intval($_POST['bindi_durak_id'] ?? 0),
		'gidis_bindi_durak_adi' => sanitize_text_field($_POST['bindi_durak_adi'] ?? ''),
		'gidis_bindi_saat' => sanitize_text_field($_POST['bindi_saat'] ?? ''),
		'gidis_indi_durak_id' => intval($_POST['indi_durak_id'] ?? 0),
		'gidis_indi_durak_adi' => sanitize_text_field($_POST['indi_durak_adi'] ?? ''),
		'gidis_indi_saat' => sanitize_text_field($_POST['indi_saat'] ?? ''),
		'talep_durumu' => $talep_durumu,
		'talep_notu' => sanitize_textarea_field($_POST['talep_notu'] ?? ''),
	);

	if ( ! empty($_POST['donus_istiyor']) ) {
		$data['donus_bindi_durak_id'] = intval($_POST['donus_bindi_durak_id'] ?? 0);
		$data['donus_bindi_durak_adi'] = sanitize_text_field($_POST['donus_bindi_durak_adi'] ?? '');
		$data['donus_bindi_saat'] = sanitize_text_field($_POST['donus_bindi_saat'] ?? '');
		$data['donus_indi_durak_id'] = intval($_POST['donus_indi_durak_id'] ?? 0);
		$data['donus_indi_durak_adi'] = sanitize_text_field($_POST['donus_indi_durak_adi'] ?? '');
		$data['donus_indi_saat'] = sanitize_text_field($_POST['donus_indi_saat'] ?? '');
	}

	if ( ! $user_id ) {
		$data['kullanici_adi'] = sanitize_text_field($_POST['kullanici_adi']);
		$data['kullanici_email'] = sanitize_email($_POST['kullanici_email']);
		$data['kullanici_telefon'] = sanitize_text_field($_POST['kullanici_telefon'] ?? '');
	}

	$result = $wpdb->insert($table, $data);

	if ( $result ) {
		$talep_id = $wpdb->insert_id;
		
		// Bildirim gönder
		if ( function_exists('servis_send_notification') ) {
			servis_send_notification('gunluk_talep', $servis_id, $data);
		}
		
		// E-posta bildirimi gönder
		servis_yonetimi_talep_email_gonder($talep_id, 'gunluk_servis', $data);

		wp_send_json_success(array('message' => __('Talebiniz alındı.', 'servis-yonetimi')));
	} else {
		wp_send_json_error(array('message' => __('Kayıt sırasında bir hata oluştu.', 'servis-yonetimi')));
	}
}

// Servis değiştirme talebi (eski - yeni sistemde servis_talep_kaydet kullanılacak)
add_action('wp_ajax_servis_degistir', 'servis_yonetimi_ajax_degistir');
function servis_yonetimi_ajax_degistir() {
	check_ajax_referer('servis_yonetimi_nonce', 'nonce');

	if ( ! is_user_logged_in() ) {
		wp_send_json_error(array('message' => __('Giriş yapmalısınız.', 'servis-yonetimi')));
	}

	global $wpdb;
	$table = $wpdb->prefix . 'servis_kullanicilar';

	$user_id = get_current_user_id();
	$eski_servis_id = intval($_POST['eski_servis_id']);
	$yeni_servis_id = intval($_POST['yeni_servis_id']);

	// Onay modu kontrolü
	$onay_modu = get_option('servis_yonetimi_degisiklik_onay_modu', 'manuel');
	$talep_durumu = ($onay_modu === 'otomatik') ? 'onaylandi' : 'beklemede';

	$data = array(
		'gidis_servis_id' => $yeni_servis_id,
		'user_id' => $user_id,
		'kayit_tipi' => 'degisiklik_talebi',
		'gidis_bindi_durak_id' => intval($_POST['bindi_durak_id'] ?? 0),
		'gidis_bindi_durak_adi' => sanitize_text_field($_POST['bindi_durak_adi'] ?? ''),
		'gidis_bindi_saat' => sanitize_text_field($_POST['bindi_saat'] ?? ''),
		'gidis_indi_durak_id' => intval($_POST['indi_durak_id'] ?? 0),
		'gidis_indi_durak_adi' => sanitize_text_field($_POST['indi_durak_adi'] ?? ''),
		'gidis_indi_saat' => sanitize_text_field($_POST['indi_saat'] ?? ''),
		'talep_durumu' => $talep_durumu,
		'talep_notu' => sanitize_textarea_field($_POST['talep_notu'] ?? ''),
	);

	$result = $wpdb->insert($table, $data);

	if ( $result ) {
		$talep_id = $wpdb->insert_id;
		
		// Eski kaydı iptal et
		$wpdb->update(
			$table,
			array('talep_durumu' => 'iptal'),
			array('gidis_servis_id' => $eski_servis_id, 'user_id' => $user_id, 'kayit_tipi' => 'surekli'),
			array('%s'),
			array('%d', '%d', '%s')
		);
		
		// E-posta bildirimi gönder
		servis_yonetimi_talep_email_gonder($talep_id, 'servis_degisiklik', $data);

		wp_send_json_success(array('message' => __('Değişiklik talebiniz alındı.', 'servis-yonetimi')));
	} else {
		wp_send_json_error(array('message' => __('Kayıt sırasında bir hata oluştu.', 'servis-yonetimi')));
	}
}

// Yeni talep kaydetme (tüm tipler için)
add_action('wp_ajax_servis_talep_kaydet', 'servis_yonetimi_ajax_talep_kaydet');
add_action('wp_ajax_nopriv_servis_talep_kaydet', 'servis_yonetimi_ajax_talep_kaydet');
function servis_yonetimi_ajax_talep_kaydet() {
	// Output buffering başlat (PHP warning/notice'ları yakalamak için)
	ob_start();
	
	// Hata yakalama
	try {
		// Nonce kontrolü (daha esnek)
		if ( ! isset($_POST['nonce']) ) {
			ob_end_clean();
			wp_send_json_error(array('message' => __('Nonce bulunamadı. Sayfayı yenileyip tekrar deneyin.', 'servis-yonetimi')));
		}
		
		if ( ! wp_verify_nonce($_POST['nonce'], 'servis_yonetimi_nonce') ) {
			ob_end_clean();
			wp_send_json_error(array('message' => __('Güvenlik kontrolü başarısız. Sayfayı yenileyip tekrar deneyin.', 'servis-yonetimi')));
		}

		global $wpdb;
		$table = $wpdb->prefix . 'servis_kullanicilar';
		
		// Veritabanı migration kontrolü (kullanim_baslangic_tarihi, kullanim_bitis_tarihi ve eski_servis_id kolonları)
		try {
			$columns = $wpdb->get_col("DESC {$table}", 0);
			if ( ! in_array('kullanim_baslangic_tarihi', $columns) ) {
				$wpdb->query("ALTER TABLE {$table} ADD COLUMN kullanim_baslangic_tarihi date NULL");
			}
			if ( ! in_array('kullanim_bitis_tarihi', $columns) ) {
				$wpdb->query("ALTER TABLE {$table} ADD COLUMN kullanim_bitis_tarihi date NULL");
			}
			if ( ! in_array('eski_servis_id', $columns) ) {
				$wpdb->query("ALTER TABLE {$table} ADD COLUMN eski_servis_id int(11) NULL AFTER gidis_servis_id");
			}
		} catch ( Exception $e ) {
			// Migration hatası kaydı engellemez, sadece log
			error_log('Servis Yönetimi - Migration hatası: ' . $e->getMessage());
		}

		// Gerekli alanları kontrol et
		if ( ! isset($_POST['talep_tipi']) || empty($_POST['talep_tipi']) ) {
			ob_end_clean();
			wp_send_json_error(array('message' => __('Talep tipi belirtilmedi.', 'servis-yonetimi')));
		}
		
		if ( ! isset($_POST['kayit_tipi']) || empty($_POST['kayit_tipi']) ) {
			ob_end_clean();
			wp_send_json_error(array('message' => __('Kayıt tipi belirtilmedi.', 'servis-yonetimi')));
		}
		
		$talep_tipi = sanitize_text_field($_POST['talep_tipi']);
		$kayit_tipi = sanitize_text_field($_POST['kayit_tipi']);
		$user_id = is_user_logged_in() ? get_current_user_id() : 0;
		
		// Onay modu kontrolü
		$onay_modu = get_option('servis_yonetimi_gunluk_onay_modu', 'manuel');
		if ( $talep_tipi === 'servis_degisiklik' ) {
			$onay_modu = get_option('servis_yonetimi_degisiklik_onay_modu', 'manuel');
		}
		$talep_durumu = ($onay_modu === 'otomatik') ? 'onaylandi' : 'beklemede';

		$data = array(
			'user_id' => $user_id,
			'kayit_tipi' => $kayit_tipi,
			'talep_durumu' => $talep_durumu,
		);

		// Kullanıcı bilgileri
		if ( ! $user_id ) {
			$data['kullanici_adi'] = sanitize_text_field($_POST['kullanici_adi']);
			$data['kullanici_email'] = sanitize_email($_POST['kullanici_email']);
			$data['kullanici_telefon'] = sanitize_text_field($_POST['kullanici_telefon'] ?? '');
			if ( isset($_POST['kullanici_adres']) ) {
				$data['kullanici_adres'] = sanitize_textarea_field($_POST['kullanici_adres']);
			}
		} else {
			// Giriş yapmış kullanıcı için de formdan gelen bilgileri kullan (güncelleme için)
			if ( isset($_POST['kullanici_adi']) ) {
				$data['kullanici_adi'] = sanitize_text_field($_POST['kullanici_adi']);
			}
			if ( isset($_POST['kullanici_email']) ) {
				$data['kullanici_email'] = sanitize_email($_POST['kullanici_email']);
			}
			if ( isset($_POST['kullanici_telefon']) ) {
				$data['kullanici_telefon'] = sanitize_text_field($_POST['kullanici_telefon']);
			}
			if ( isset($_POST['kullanici_adres']) ) {
				$data['kullanici_adres'] = sanitize_textarea_field($_POST['kullanici_adres']);
			}
		}

		// Açıklama alanını kaydet (eğer varsa)
		if ( isset($_POST['aciklama']) && ! empty($_POST['aciklama']) ) {
			$data['talep_notu'] = sanitize_textarea_field($_POST['aciklama']);
		}
		
		// Talep tipine göre veri hazırla
		switch ( $talep_tipi ) {
			case 'servis_kayit':
				$data['gidis_servis_id'] = intval($_POST['servis_id']);
				$data['gidis_bindi_durak_adi'] = sanitize_text_field($_POST['bindi_nokta']);
				break;
			
			case 'servis_degisiklik':
				// Yeni gidiş servis ID'si (geriye dönük uyumluluk için yeni_servis_id de kontrol et)
				$yeni_gidis_servis_id = isset($_POST['yeni_gidis_servis_id']) && ! empty($_POST['yeni_gidis_servis_id']) 
					? intval($_POST['yeni_gidis_servis_id']) 
					: (isset($_POST['yeni_servis_id']) ? intval($_POST['yeni_servis_id']) : 0);
				$data['gidis_servis_id'] = $yeni_gidis_servis_id;
				
				// Yeni dönüş servis ID'si
				if ( isset($_POST['yeni_donus_servis_id']) && ! empty($_POST['yeni_donus_servis_id']) ) {
					$data['donus_servis_id'] = intval($_POST['yeni_donus_servis_id']);
				}
				
				// Eski servis ID'leri (geriye dönük uyumluluk için eski_servis_id de kontrol et)
				$eski_gidis_servis_id = isset($_POST['eski_gidis_servis_id']) && ! empty($_POST['eski_gidis_servis_id']) 
					? intval($_POST['eski_gidis_servis_id']) 
					: (isset($_POST['eski_servis_id']) ? intval($_POST['eski_servis_id']) : 0);
				$eski_donus_servis_id = isset($_POST['eski_donus_servis_id']) && ! empty($_POST['eski_donus_servis_id']) 
					? intval($_POST['eski_donus_servis_id']) : 0;
				
				// Eski servis bilgisini kaydet (e-posta için - geriye dönük uyumluluk)
				if ( $eski_gidis_servis_id > 0 ) {
					$data['eski_servis_id'] = $eski_gidis_servis_id;
				}
				break;
			
			case 'gunluk_servis':
				$data['gidis_servis_id'] = intval($_POST['servis_id']);
				// Tarih aralığı kontrolü
				if ( isset($_POST['kullanim_baslangic_tarihi']) && isset($_POST['kullanim_bitis_tarihi']) ) {
					$baslangic_tarihi = sanitize_text_field($_POST['kullanim_baslangic_tarihi']);
					$bitis_tarihi = sanitize_text_field($_POST['kullanim_bitis_tarihi']);
					
					// Validasyon: Bitiş tarihi başlangıç tarihinden önce olamaz
					if ( ! empty($baslangic_tarihi) && ! empty($bitis_tarihi) ) {
						if ( strtotime($bitis_tarihi) < strtotime($baslangic_tarihi) ) {
							ob_end_clean();
							wp_send_json_error(array('message' => __('Bitiş tarihi başlangıç tarihinden önce olamaz.', 'servis-yonetimi')));
						}
					}
					
					$data['kullanim_baslangic_tarihi'] = $baslangic_tarihi;
					$data['kullanim_bitis_tarihi'] = $bitis_tarihi;
					// Geriye dönük uyumluluk için kullanim_tarihi'ni de kaydet (başlangıç tarihi)
					$data['kullanim_tarihi'] = $baslangic_tarihi;
				} elseif ( isset($_POST['kullanim_tarihi']) ) {
					// Eski formdan gelen tek tarih desteği (geriye dönük uyumluluk)
					$data['kullanim_tarihi'] = sanitize_text_field($_POST['kullanim_tarihi']);
				}
				break;
			
			case 'diger':
				$data['talep_notu'] = sanitize_textarea_field($_POST['talep_notu']);
				break;
		}

		// Veri validasyonu
		if ( empty($data['gidis_servis_id']) && in_array($talep_tipi, array('servis_kayit', 'servis_degisiklik', 'gunluk_servis')) ) {
			ob_end_clean();
			wp_send_json_error(array('message' => __('Servis seçimi gereklidir.', 'servis-yonetimi')));
		}
		
		if ( $talep_tipi === 'servis_degisiklik' ) {
			$yeni_gidis_servis_id = isset($_POST['yeni_gidis_servis_id']) && ! empty($_POST['yeni_gidis_servis_id']) 
				? intval($_POST['yeni_gidis_servis_id']) 
				: (isset($_POST['yeni_servis_id']) ? intval($_POST['yeni_servis_id']) : 0);
			if ( empty($yeni_gidis_servis_id) ) {
			ob_end_clean();
				wp_send_json_error(array('message' => __('Değiştirmek istediğiniz gidiş servisini seçmelisiniz.', 'servis-yonetimi')));
			}
		}
		
		// Veritabanı işlemi
		$result = $wpdb->insert($table, $data);

		if ( $result === false ) {
			ob_end_clean();
			$error_message = __('Kayıt sırasında bir hata oluştu.', 'servis-yonetimi');
			if ( $wpdb->last_error ) {
				$error_message .= ' ' . $wpdb->last_error;
			}
			wp_send_json_error(array('message' => $error_message));
		}
		
		$talep_id = $wpdb->insert_id;
		
		// Servis değişikliği ise eski kaydı iptal et
		if ( $talep_tipi === 'servis_degisiklik' && isset($eski_servis_id) && $eski_servis_id > 0 && $user_id > 0 ) {
			$wpdb->update(
				$table,
				array('talep_durumu' => 'iptal'),
				array('gidis_servis_id' => $eski_servis_id, 'user_id' => $user_id, 'kayit_tipi' => 'surekli'),
				array('%s'),
				array('%d', '%d', '%s')
			);
		}

		// Bildirim gönder
		if ( function_exists('servis_send_notification') ) {
			servis_send_notification('talep', $data['gidis_servis_id'] ?? 0, $data);
		}
		
		// E-posta bildirimi gönder (hata olsa bile devam et)
		try {
			servis_yonetimi_talep_email_gonder($talep_id, $talep_tipi, $data);
		} catch ( Exception $e ) {
			// E-posta hatası kaydı engellemez
			error_log('Servis Yönetimi - E-posta gönderme hatası: ' . $e->getMessage());
		}

		ob_end_clean();
		wp_send_json_success(array('message' => __('Talebiniz alındı.', 'servis-yonetimi')));
		
	} catch ( Exception $e ) {
		if ( defined('WP_DEBUG') && WP_DEBUG ) {
			error_log('Servis Yönetimi - Exception: ' . $e->getMessage());
		}
		ob_end_clean();
		wp_send_json_error(array('message' => __('Bir hata oluştu: ', 'servis-yonetimi') . $e->getMessage()));
	} catch ( Error $e ) {
		// PHP 7+ fatal error yakalama
		if ( defined('WP_DEBUG') && WP_DEBUG ) {
			error_log('Servis Yönetimi - Error: ' . $e->getMessage());
		}
		ob_end_clean();
		wp_send_json_error(array('message' => __('Bir hata oluştu: ', 'servis-yonetimi') . $e->getMessage()));
	} catch ( Throwable $e ) {
		// PHP 7+ için genel hata yakalama
		if ( defined('WP_DEBUG') && WP_DEBUG ) {
			error_log('Servis Yönetimi - Throwable: ' . $e->getMessage());
		}
		ob_end_clean();
		wp_send_json_error(array('message' => __('Bir hata oluştu: ', 'servis-yonetimi') . $e->getMessage()));
	}
}

// Talep onaylama
add_action('wp_ajax_talep_onayla', 'servis_yonetimi_ajax_talep_onayla');
function servis_yonetimi_ajax_talep_onayla() {
	check_ajax_referer('servis_yonetimi_nonce', 'nonce');

	if ( ! servis_yonetimi_current_user_can('manage_servis_talepler') ) {
		wp_send_json_error(array('message' => __('Yetkiniz yok.', 'servis-yonetimi')));
	}

	global $wpdb;
	$table = $wpdb->prefix . 'servis_kullanicilar';

	$talep_id = intval($_POST['talep_id']);
	$user_id = get_current_user_id();

	// Talep bilgilerini al
	$talep = $wpdb->get_row($wpdb->prepare(
		"SELECT sk.*, s.servis_no, s.hizmet_bolgesi,
		 eski_servis.servis_no as eski_servis_no, eski_servis.hizmet_bolgesi as eski_hizmet_bolgesi
		 FROM {$table} sk 
		 LEFT JOIN {$wpdb->prefix}servisler s ON sk.gidis_servis_id = s.id 
		 LEFT JOIN {$wpdb->prefix}servisler eski_servis ON sk.eski_servis_id = eski_servis.id 
		 WHERE sk.id = %d",
		$talep_id
	));

	if ( ! $talep ) {
		wp_send_json_error(array('message' => __('Talep bulunamadı.', 'servis-yonetimi')));
	}

	$result = $wpdb->update(
		$table,
		array(
			'talep_durumu' => 'onaylandi',
			'onaylayan_user_id' => $user_id,
			'onay_tarihi' => current_time('mysql'),
		),
		array('id' => $talep_id),
		array('%s', '%d', '%s'),
		array('%d')
	);

	if ( $result !== false ) {
		// Servis değişikliği talebi onaylandığında yolcu servis atamalarını güncelle
		if ( $talep->kayit_tipi === 'degisiklik_talebi' && $talep->gidis_servis_id ) {
			// Yolcu bilgisini bul (user_id veya kullanici_adi ile)
			$yolcu = null;
			if ( $talep->user_id && $talep->user_id > 0 ) {
				$yolcu = $wpdb->get_row($wpdb->prepare(
					"SELECT * FROM {$wpdb->prefix}servis_yolcular WHERE user_id = %d LIMIT 1",
					$talep->user_id
				));
			} elseif ( ! empty($talep->kullanici_adi) ) {
				$yolcu = $wpdb->get_row($wpdb->prepare(
					"SELECT * FROM {$wpdb->prefix}servis_yolcular WHERE adi_soyadi = %s LIMIT 1",
					$talep->kullanici_adi
				));
			}
			
			if ( $yolcu && function_exists('yolcu_servis_atama_save') ) {
				// Mevcut atamayı al
				$table_atamalar = $wpdb->prefix . 'servis_yolcu_servis_atamalari';
				$mevcut_atama = $wpdb->get_row($wpdb->prepare(
					"SELECT * FROM {$table_atamalar} WHERE yolcu_id = %d LIMIT 1",
					$yolcu->id
				));
				
				// Gidiş ve dönüş servis ID'lerini belirle
				$gidis_servis_id = $talep->gidis_servis_id;
				// Dönüş servis ID'si talep kaydında varsa onu kullan, yoksa mevcut atamadan al, yoksa null
				$donus_servis_id = null;
				if ( ! empty($talep->donus_servis_id) ) {
					$donus_servis_id = $talep->donus_servis_id;
				} elseif ( $mevcut_atama && $mevcut_atama->donus_servis_id ) {
					$donus_servis_id = $mevcut_atama->donus_servis_id;
				}
				
				// Yolcu servis atamasını güncelle
				yolcu_servis_atama_save(
					$yolcu->id,
					$gidis_servis_id,
					$donus_servis_id,
					$mevcut_atama ? $mevcut_atama->indi_nokta : '',
					$mevcut_atama ? $mevcut_atama->bindi_nokta : '',
					$mevcut_atama ? $mevcut_atama->notlar : ''
				);
				
				// Cache temizle (profil sayfası için)
				if ( function_exists('wp_cache_delete') && $talep->user_id && $talep->user_id > 0 ) {
					wp_cache_delete('servis_user_info_v2_' . $talep->user_id);
				}
			}
		}
		
		// Kullanıcıya e-posta gönder
		servis_yonetimi_talep_durum_email_gonder($talep, 'onaylandi');
		
		wp_send_json_success(array('message' => __('Talep onaylandı.', 'servis-yonetimi')));
	} else {
		wp_send_json_error(array('message' => __('Onaylama sırasında bir hata oluştu.', 'servis-yonetimi')));
	}
}

// Talep mesaj gönderme
add_action('wp_ajax_talep_mesaj_gonder', 'servis_yonetimi_ajax_talep_mesaj_gonder');
function servis_yonetimi_ajax_talep_mesaj_gonder() {
	check_ajax_referer('servis_yonetimi_nonce', 'nonce');

	if ( ! servis_yonetimi_current_user_can('manage_servis_talepler') ) {
		wp_send_json_error(array('message' => __('Yetkiniz yok.', 'servis-yonetimi')));
	}

	global $wpdb;
	$table = $wpdb->prefix . 'servis_kullanicilar';
	$table_mesajlari = $wpdb->prefix . 'servis_talep_mesajlari';

	$talep_id = intval($_POST['talep_id']);
	$mesaj = isset($_POST['mesaj']) ? sanitize_textarea_field($_POST['mesaj']) : '';

	if ( empty($mesaj) ) {
		wp_send_json_error(array('message' => __('Mesaj boş olamaz.', 'servis-yonetimi')));
	}

	// Talep bilgilerini al
	$talep = $wpdb->get_row($wpdb->prepare(
		"SELECT * FROM {$table} WHERE id = %d",
		$talep_id
	));

	if ( ! $talep ) {
		wp_send_json_error(array('message' => __('Talep bulunamadı.', 'servis-yonetimi')));
	}

	// Mesajı kaydet
	$gonderici_user_id = get_current_user_id();
	$result = $wpdb->insert(
		$table_mesajlari,
		array(
			'talep_id' => $talep_id,
			'mesaj' => $mesaj,
			'gonderici_user_id' => $gonderici_user_id,
			'created_at' => current_time('mysql')
		),
		array('%d', '%s', '%d', '%s')
	);

	if ( $result === false ) {
		wp_send_json_error(array('message' => __('Mesaj kaydedilemedi.', 'servis-yonetimi')));
	}

	// Kullanıcıya e-posta gönder
	$user_email = '';
	$user_name = '';
	
	if ( $talep->user_id && $talep->user_id > 0 ) {
		$user = get_userdata($talep->user_id);
		if ( $user ) {
			$user_email = $user->user_email;
			$user_name = $user->display_name;
		}
	} else {
		$user_email = $talep->kullanici_email;
		$user_name = $talep->kullanici_adi ?: '';
	}

	if ( ! empty($user_email) && is_email($user_email) ) {
		$gonderici = get_userdata($gonderici_user_id);
		$gonderici_adi = $gonderici ? $gonderici->display_name : __('Admin', 'servis-yonetimi');
		
		// E-posta konusu
		$subject = sprintf(__('Talebiniz Hakkında Mesaj', 'servis-yonetimi')) . ' - ' . get_bloginfo('name');
		
		// E-posta içeriği
		$message = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body style="margin: 0; padding: 0; font-family: \'Futura LT W02 Book\', \'Futura PT W02 Book\', \'Futura PT\', \'Futura\', -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif; background: #f3f4f6;">';
		$message .= '<div style="max-width: 600px; margin: 40px auto; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">';
		$message .= '<div style="background: var(--servis-primary, #19468D); padding: 30px; text-align: center;">';
		$message .= '<h1 style="margin: 0; color: #fff; font-size: 24px;">' . esc_html__('Talebiniz Hakkında Mesaj', 'servis-yonetimi') . '</h1>';
		$message .= '</div>';
		$message .= '<div style="padding: 30px;">';
		$message .= '<p style="color: #374151; font-size: 16px; line-height: 1.6; margin: 0 0 20px 0;">';
		$message .= sprintf(__('Merhaba %s,', 'servis-yonetimi'), esc_html($user_name)) . '<br><br>';
		$message .= sprintf(__('Talebiniz (#%d) hakkında size bir mesaj gönderilmiştir:', 'servis-yonetimi'), $talep_id);
		$message .= '</p>';
		$message .= '<div style="background: #f9fafb; padding: 20px; border-radius: 4px; border-left: 4px solid var(--servis-primary, #19468D); margin: 20px 0;">';
		$message .= '<p style="margin: 0; white-space: pre-wrap; color: #4b5563; font-size: 14px; line-height: 1.6;">' . esc_html($mesaj) . '</p>';
		$message .= '</div>';
		$message .= '<p style="color: #6b7280; font-size: 12px; margin-top: 20px;">';
		$message .= sprintf(__('Gönderen: %s', 'servis-yonetimi'), esc_html($gonderici_adi));
		$message .= '</p>';
		$message .= '</div>';
		$message .= '<div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #e5e7eb; text-align: center; color: #6b7280; font-size: 12px; padding: 20px;">';
		$message .= '<p style="margin: 0;">' . __('Bu e-posta otomatik olarak gönderilmiştir.', 'servis-yonetimi') . '</p>';
		$message .= '</div>';
		$message .= '</div>';
		$message .= '</body></html>';
		
		$headers = array('Content-Type: text/html; charset=UTF-8');
		wp_mail($user_email, $subject, $message, $headers);
	}

	// Yeni mesaj HTML'ini oluştur
	$gonderici = get_userdata($gonderici_user_id);
	$gonderici_adi = $gonderici ? $gonderici->display_name : __('Admin', 'servis-yonetimi');
	$mesaj_html = '<div style="margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #e5e7eb; font-size: 13px;">';
	$mesaj_html .= '<div style="display: flex; justify-content: space-between; margin-bottom: 6px;">';
	$mesaj_html .= '<strong style="color: #374151;">' . esc_html($gonderici_adi) . '</strong>';
	$mesaj_html .= '<span style="color: #6b7280; font-size: 11px;">' . esc_html(date_i18n('d.m.Y H:i', current_time('timestamp'))) . '</span>';
	$mesaj_html .= '</div>';
	$mesaj_html .= '<div style="color: #4b5563; white-space: pre-wrap;">' . esc_html($mesaj) . '</div>';
	$mesaj_html .= '</div>';

	wp_send_json_success(array(
		'message' => __('Mesaj gönderildi.', 'servis-yonetimi'),
		'html' => $mesaj_html
	));
}

// Talep reddetme
add_action('wp_ajax_talep_reddet', 'servis_yonetimi_ajax_talep_reddet');
function servis_yonetimi_ajax_talep_reddet() {
	check_ajax_referer('servis_yonetimi_nonce', 'nonce');

	if ( ! servis_yonetimi_current_user_can('manage_servis_talepler') ) {
		wp_send_json_error(array('message' => __('Yetkiniz yok.', 'servis-yonetimi')));
	}

	global $wpdb;
	$table = $wpdb->prefix . 'servis_kullanicilar';

	$talep_id = intval($_POST['talep_id']);

	// Talep bilgilerini al
	$talep = $wpdb->get_row($wpdb->prepare(
		"SELECT sk.*, s.servis_no, s.hizmet_bolgesi,
		 eski_servis.servis_no as eski_servis_no, eski_servis.hizmet_bolgesi as eski_hizmet_bolgesi
		 FROM {$table} sk 
		 LEFT JOIN {$wpdb->prefix}servisler s ON sk.gidis_servis_id = s.id 
		 LEFT JOIN {$wpdb->prefix}servisler eski_servis ON sk.eski_servis_id = eski_servis.id 
		 WHERE sk.id = %d",
		$talep_id
	));

	if ( ! $talep ) {
		wp_send_json_error(array('message' => __('Talep bulunamadı.', 'servis-yonetimi')));
	}

	$result = $wpdb->update(
		$table,
		array('talep_durumu' => 'reddedildi'),
		array('id' => $talep_id),
		array('%s'),
		array('%d')
	);

	if ( $result !== false ) {
		// Kullanıcıya e-posta gönder
		servis_yonetimi_talep_durum_email_gonder($talep, 'reddedildi');
		
		wp_send_json_success(array('message' => __('Talep reddedildi.', 'servis-yonetimi')));
	} else {
		wp_send_json_error(array('message' => __('Reddetme sırasında bir hata oluştu.', 'servis-yonetimi')));
	}
}

// Talep silme (admin)
add_action('wp_ajax_talep_sil', 'servis_yonetimi_ajax_talep_sil');
function servis_yonetimi_ajax_talep_sil() {
	check_ajax_referer('servis_yonetimi_nonce', 'nonce');

	if ( ! servis_yonetimi_current_user_can('manage_servis_talepler') ) {
		wp_send_json_error(array('message' => __('Yetkiniz yok.', 'servis-yonetimi')));
	}

	global $wpdb;
	$table = $wpdb->prefix . 'servis_kullanicilar';

	$talep_id = intval($_POST['talep_id']);

	$result = $wpdb->delete(
		$table,
		array('id' => $talep_id),
		array('%d')
	);

	if ( $result !== false ) {
		wp_send_json_success(array('message' => __('Talep silindi.', 'servis-yonetimi')));
	} else {
		wp_send_json_error(array('message' => __('Silme sırasında bir hata oluştu.', 'servis-yonetimi')));
	}
}

// Kullanıcı talebi iptal etme
add_action('wp_ajax_servis_talep_iptal', 'servis_yonetimi_ajax_talep_iptal');
function servis_yonetimi_ajax_talep_iptal() {
	check_ajax_referer('servis_yonetimi_nonce', 'nonce');

	if ( ! is_user_logged_in() ) {
		wp_send_json_error(array('message' => __('Giriş yapmalısınız.', 'servis-yonetimi')));
	}

	global $wpdb;
	$table = $wpdb->prefix . 'servis_kullanicilar';

	$talep_id = intval($_POST['talep_id']);
	$user_id = get_current_user_id();

	// Kullanıcının kendi talebi olduğunu kontrol et
	$talep = $wpdb->get_row($wpdb->prepare(
		"SELECT * FROM {$table} WHERE id = %d AND user_id = %d",
		$talep_id,
		$user_id
	));

	if ( ! $talep ) {
		wp_send_json_error(array('message' => __('Talep bulunamadı veya yetkiniz yok.', 'servis-yonetimi')));
	}

	if ( $talep->talep_durumu !== 'beklemede' ) {
		wp_send_json_error(array('message' => __('Sadece beklemede olan talepler iptal edilebilir.', 'servis-yonetimi')));
	}

	$result = $wpdb->update(
		$table,
		array('talep_durumu' => 'iptal'),
		array('id' => $talep_id),
		array('%s'),
		array('%d')
	);

	if ( $result !== false ) {
		wp_send_json_success(array('message' => __('Talebiniz iptal edildi.', 'servis-yonetimi')));
	} else {
		wp_send_json_error(array('message' => __('İptal sırasında bir hata oluştu.', 'servis-yonetimi')));
	}
}

// Kullanıcı talebi düzenleme formu
add_action('wp_ajax_servis_talep_duzenle_form', 'servis_yonetimi_ajax_talep_duzenle_form');
function servis_yonetimi_ajax_talep_duzenle_form() {
	check_ajax_referer('servis_yonetimi_nonce', 'nonce');

	if ( ! is_user_logged_in() ) {
		wp_send_json_error(array('message' => __('Giriş yapmalısınız.', 'servis-yonetimi')));
	}

	global $wpdb;
	$table = $wpdb->prefix . 'servis_kullanicilar';

	$talep_id = intval($_POST['talep_id']);
	$user_id = get_current_user_id();

	// Kullanıcının kendi talebi olduğunu kontrol et
	$talep = $wpdb->get_row($wpdb->prepare(
		"SELECT * FROM {$table} WHERE id = %d AND user_id = %d",
		$talep_id,
		$user_id
	));

	if ( ! $talep ) {
		wp_send_json_error(array('message' => __('Talep bulunamadı veya yetkiniz yok.', 'servis-yonetimi')));
	}

	if ( $talep->talep_durumu !== 'beklemede' ) {
		wp_send_json_error(array('message' => __('Sadece beklemede olan talepler düzenlenebilir.', 'servis-yonetimi')));
	}

	// Talep tipine göre formu göster
	ob_start();
	$talep_tipi = '';
	if ( $talep->kayit_tipi === 'surekli' ) {
		$talep_tipi = 'servis_kayit';
	} elseif ( $talep->kayit_tipi === 'degisiklik_talebi' ) {
		$talep_tipi = 'servis_degisiklik';
	} elseif ( $talep->kayit_tipi === 'gunluk' ) {
		$talep_tipi = 'gunluk_servis';
	}
	
	// Talep verisini template'e aktar
	$talep_data = $talep;
	include SERVIS_YONETIMI_PATH . 'templates/frontend/talep-form-duzenle.php';
	$html = ob_get_clean();
	
	wp_send_json_success(array('html' => $html));
}

// Kullanıcı talebi güncelleme
add_action('wp_ajax_servis_talep_guncelle', 'servis_yonetimi_ajax_talep_guncelle');
function servis_yonetimi_ajax_talep_guncelle() {
	check_ajax_referer('servis_yonetimi_nonce', 'nonce');

	if ( ! is_user_logged_in() ) {
		wp_send_json_error(array('message' => __('Giriş yapmalısınız.', 'servis-yonetimi')));
	}

	global $wpdb;
	$table = $wpdb->prefix . 'servis_kullanicilar';

	$talep_id = intval($_POST['talep_id']);
	$user_id = get_current_user_id();

	// Kullanıcının kendi talebi olduğunu kontrol et
	$talep = $wpdb->get_row($wpdb->prepare(
		"SELECT * FROM {$table} WHERE id = %d AND user_id = %d",
		$talep_id,
		$user_id
	));

	if ( ! $talep ) {
		wp_send_json_error(array('message' => __('Talep bulunamadı veya yetkiniz yok.', 'servis-yonetimi')));
	}

	if ( $talep->talep_durumu !== 'beklemede' ) {
		wp_send_json_error(array('message' => __('Sadece beklemede olan talepler güncellenebilir.', 'servis-yonetimi')));
	}

	$data = array();

	// Kullanıcı bilgileri
	if ( isset($_POST['kullanici_adi']) ) {
		$data['kullanici_adi'] = sanitize_text_field($_POST['kullanici_adi']);
	}
	if ( isset($_POST['kullanici_email']) ) {
		$data['kullanici_email'] = sanitize_email($_POST['kullanici_email']);
	}
	if ( isset($_POST['kullanici_telefon']) ) {
		$data['kullanici_telefon'] = sanitize_text_field($_POST['kullanici_telefon']);
	}
	if ( isset($_POST['kullanici_adres']) ) {
		$data['kullanici_adres'] = sanitize_textarea_field($_POST['kullanici_adres']);
	}

	// Talep tipine göre veri güncelle
	if ( $talep->kayit_tipi === 'surekli' && isset($_POST['servis_id']) ) {
		$data['gidis_servis_id'] = intval($_POST['servis_id']);
		$data['gidis_bindi_durak_adi'] = sanitize_text_field($_POST['bindi_nokta'] ?? '');
	} elseif ( $talep->kayit_tipi === 'degisiklik_talebi' && isset($_POST['yeni_servis_id']) ) {
		$data['gidis_servis_id'] = intval($_POST['yeni_servis_id']);
	} elseif ( $talep->kayit_tipi === 'gunluk' ) {
		if ( isset($_POST['servis_id']) ) {
			$data['gidis_servis_id'] = intval($_POST['servis_id']);
		}
		if ( isset($_POST['kullanim_tarihi']) ) {
			$data['kullanim_tarihi'] = sanitize_text_field($_POST['kullanim_tarihi']);
		}
	}

	if ( isset($_POST['talep_notu']) ) {
		$data['talep_notu'] = sanitize_textarea_field($_POST['talep_notu']);
	}

	if ( empty($data) ) {
		wp_send_json_error(array('message' => __('Güncellenecek veri bulunamadı.', 'servis-yonetimi')));
	}

	$result = $wpdb->update(
		$table,
		$data,
		array('id' => $talep_id),
		null,
		array('%d')
	);

	if ( $result !== false ) {
		wp_send_json_success(array('message' => __('Talebiniz güncellendi.', 'servis-yonetimi')));
	} else {
		wp_send_json_error(array('message' => __('Güncelleme sırasında bir hata oluştu.', 'servis-yonetimi')));
	}
}

// Araç kaydetme
add_action('wp_ajax_arac_kaydet', 'servis_yonetimi_ajax_arac_kaydet');
function servis_yonetimi_ajax_arac_kaydet() {
	check_ajax_referer('arac_yonetim_save', 'arac_yonetim_nonce');

	if ( ! servis_yonetimi_current_user_can('edit_servisler') ) {
		wp_send_json_error(array('message' => __('Yetkiniz yok.', 'servis-yonetimi')));
	}

	global $wpdb;
	$table = $wpdb->prefix . 'servis_araclar';

	$arac_id = isset($_POST['arac_id']) ? intval($_POST['arac_id']) : 0;
	$is_edit = $arac_id > 0;

	// Plaka kontrolü (benzersiz olmalı)
	$plaka = sanitize_text_field($_POST['plaka']);
	$existing = arac_get_by_plaka($plaka);
	if ( $existing && $existing->id != $arac_id ) {
		wp_send_json_error(array('message' => __('Bu plaka zaten kayıtlı.', 'servis-yonetimi')));
	}

	$data = array(
		'plaka' => $plaka,
		'marka' => sanitize_text_field($_POST['marka'] ?? ''),
		'model' => sanitize_text_field($_POST['model'] ?? ''),
		'yil' => ! empty($_POST['yil']) ? intval($_POST['yil']) : null,
		'kapasite_asil' => intval($_POST['kapasite_asil']),
		'kapasite_yedek' => intval($_POST['kapasite_yedek'] ?? 0),
		'gorsel' => ! empty($_POST['gorsel']) ? intval($_POST['gorsel']) : null,
		'stajyer' => isset($_POST['stajyer']) ? 1 : 0,
		'taseron' => isset($_POST['taseron']) ? 1 : 0,
		'durum' => sanitize_text_field($_POST['durum'] ?? 'aktif'),
	);

	$format = array('%s', '%s', '%s', '%d', '%d', '%d', '%d', '%d', '%d', '%s');

	if ( $is_edit ) {
		$result = $wpdb->update($table, $data, array('id' => $arac_id), $format, array('%d'));
	} else {
		$result = $wpdb->insert($table, $data, $format);
		$arac_id = $wpdb->insert_id;
	}

	if ( $result !== false ) {
		wp_send_json_success(array(
			'message' => $is_edit ? __('Araç güncellendi.', 'servis-yonetimi') : __('Araç eklendi.', 'servis-yonetimi'),
			'arac_id' => $arac_id,
			'redirect' => admin_url('admin.php?page=servis-arac-yonetim&id=' . $arac_id),
		));
	} else {
		wp_send_json_error(array('message' => __('Kayıt sırasında bir hata oluştu.', 'servis-yonetimi')));
	}
}

// Güzergah kaydetme
add_action('wp_ajax_guzergah_kaydet', 'servis_yonetimi_ajax_guzergah_kaydet');
function servis_yonetimi_ajax_guzergah_kaydet() {
	check_ajax_referer('servis_yonetimi_nonce', 'nonce');

	if ( ! servis_yonetimi_current_user_can('edit_servisler') ) {
		wp_send_json_error(array('message' => __('Yetkiniz yok.', 'servis-yonetimi')));
	}

	global $wpdb;
	$table = $wpdb->prefix . 'servisler';

	$servis_id = isset($_POST['servis_id']) ? intval($_POST['servis_id']) : 0;
	$rota_noktalari = isset($_POST['rota_noktalari']) ? json_decode(stripslashes($_POST['rota_noktalari']), true) : array();
	$encoded_polyline = isset($_POST['encoded_polyline']) ? sanitize_text_field($_POST['encoded_polyline']) : '';

	if ( ! $servis_id ) {
		wp_send_json_error(array('message' => __('Servis ID gerekli.', 'servis-yonetimi')));
	}

	// Servis var mı kontrol et
	$servis = $wpdb->get_row($wpdb->prepare("SELECT id FROM {$table} WHERE id = %d", $servis_id));
	if ( ! $servis ) {
		wp_send_json_error(array('message' => __('Servis bulunamadı.', 'servis-yonetimi')));
	}

	// Güzergah polyline ve noktaları kaydet
	$rota_noktalari_json = ! empty($rota_noktalari) ? json_encode($rota_noktalari, JSON_UNESCAPED_UNICODE) : '';
	
	// Kolonun varlığını kontrol et, yoksa ekle
	$columns = $wpdb->get_col("DESC {$table}", 0);
	if ( ! in_array('guzergah_noktalari', $columns) ) {
		$wpdb->query("ALTER TABLE {$table} ADD COLUMN guzergah_noktalari text NULL AFTER guzergah_polyline");
		// Tekrar kontrol et
		$columns = $wpdb->get_col("DESC {$table}", 0);
	}
	
	$update_data = array('guzergah_polyline' => $encoded_polyline);
	$update_format = array('%s');
	
	// Eğer kolon varsa noktaları da ekle
	if ( in_array('guzergah_noktalari', $columns) ) {
		$update_data['guzergah_noktalari'] = $rota_noktalari_json;
		$update_format[] = '%s';
	}
	
	$result = $wpdb->update(
		$table,
		$update_data,
		array('id' => $servis_id),
		$update_format,
		array('%d')
	);

	if ( $result !== false ) {
		wp_send_json_success(array(
			'message' => __('Güzergah başarıyla kaydedildi.', 'servis-yonetimi'),
			'servis_id' => $servis_id
		));
	} else {
		$error_message = __('Güzergah kaydedilirken bir hata oluştu.', 'servis-yonetimi');
		if ( $wpdb->last_error ) {
			$error_message .= ' ' . $wpdb->last_error;
		}
		wp_send_json_error(array('message' => $error_message));
	}
}

// Araç silme
add_action('wp_ajax_arac_sil', 'servis_yonetimi_ajax_arac_sil');
function servis_yonetimi_ajax_arac_sil() {
	$arac_id = isset($_POST['id']) ? intval($_POST['id']) : 0;
	check_ajax_referer('arac_sil_' . $arac_id, 'nonce');

	if ( ! servis_yonetimi_current_user_can('delete_servisler') ) {
		wp_send_json_error(array('message' => __('Yetkiniz yok.', 'servis-yonetimi')));
	}

	global $wpdb;
	$table = $wpdb->prefix . 'servis_araclar';

	$result = $wpdb->delete($table, array('id' => $arac_id), array('%d'));

	if ( $result !== false ) {
		wp_send_json_success(array('message' => __('Araç silindi.', 'servis-yonetimi')));
	} else {
		wp_send_json_error(array('message' => __('Silme sırasında bir hata oluştu.', 'servis-yonetimi')));
	}
}

// Sürücü kaydetme
add_action('wp_ajax_surucu_kaydet', 'servis_yonetimi_ajax_surucu_kaydet');
function servis_yonetimi_ajax_surucu_kaydet() {
	check_ajax_referer('surucu_yonetim_save', 'surucu_yonetim_nonce');

	if ( ! servis_yonetimi_current_user_can('edit_servisler') ) {
		wp_send_json_error(array('message' => __('Yetkiniz yok.', 'servis-yonetimi')));
	}

	global $wpdb;
	$table = $wpdb->prefix . 'servis_suruculer';

	$surucu_id = isset($_POST['surucu_id']) ? intval($_POST['surucu_id']) : 0;
	$is_edit = $surucu_id > 0;

	$data = array(
		'adi' => sanitize_text_field($_POST['adi']),
		'telefon' => sanitize_text_field($_POST['telefon']),
		'gorsel' => ! empty($_POST['gorsel']) ? intval($_POST['gorsel']) : null,
		'durum' => sanitize_text_field($_POST['durum'] ?? 'aktif'),
	);

	$format = array('%s', '%s', '%d', '%s');

	if ( $is_edit ) {
		$result = $wpdb->update($table, $data, array('id' => $surucu_id), $format, array('%d'));
	} else {
		$result = $wpdb->insert($table, $data, $format);
		$surucu_id = $wpdb->insert_id;
	}

	if ( $result !== false ) {
		wp_send_json_success(array(
			'message' => $is_edit ? __('Sürücü güncellendi.', 'servis-yonetimi') : __('Sürücü eklendi.', 'servis-yonetimi'),
			'surucu_id' => $surucu_id,
			'redirect' => admin_url('admin.php?page=servis-surucu-yonetim&id=' . $surucu_id),
		));
	} else {
		wp_send_json_error(array('message' => __('Kayıt sırasında bir hata oluştu.', 'servis-yonetimi')));
	}
}

// Sürücü silme
add_action('wp_ajax_surucu_sil', 'servis_yonetimi_ajax_surucu_sil');

// Araç bilgilerini getir
add_action('wp_ajax_get_arac_bilgileri', 'servis_yonetimi_ajax_get_arac_bilgileri');
function servis_yonetimi_ajax_get_arac_bilgileri() {
	if ( ! servis_yonetimi_current_user_can('view_servisler') ) {
		wp_send_json_error(array('message' => __('Yetkiniz yok.', 'servis-yonetimi')));
	}

	$arac_id = isset($_POST['arac_id']) ? intval($_POST['arac_id']) : 0;
	
	if ( ! $arac_id ) {
		wp_send_json_success(array('html' => ''));
	}

	// Doğrudan veritabanı sorgusu (tablo kontrolü olmadan - daha hızlı)
	global $wpdb;
	$table = $wpdb->prefix . 'servis_araclar';
	$arac = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $arac_id));
	
	if ( ! $arac ) {
		wp_send_json_error(array('message' => __('Araç bulunamadı.', 'servis-yonetimi')));
	}

	$html = '<div style="background: #f9fafb; padding: 15px; border-radius: 4px; border: 1px solid #e3e7f4;">';
	$html .= '<p style="margin: 0 0 8px 0;"><strong>' . esc_html__('Plaka:', 'servis-yonetimi') . '</strong> ' . esc_html(arac_format_plaka($arac->plaka)) . '</p>';
	$html .= '<p style="margin: 0 0 8px 0;"><strong>' . esc_html__('Marka:', 'servis-yonetimi') . '</strong> ' . esc_html(mb_ucfirst(mb_strtolower($arac->marka ?: ''))) . '</p>';
	$html .= '<p style="margin: 0 0 8px 0;"><strong>' . esc_html__('Model:', 'servis-yonetimi') . '</strong> ' . esc_html(mb_ucfirst(mb_strtolower($arac->model ?: ''))) . '</p>';
	$html .= '<p style="margin: 0 0 8px 0;"><strong>' . esc_html__('Yıl:', 'servis-yonetimi') . '</strong> ' . esc_html($arac->yil ?: '-') . '</p>';
	$html .= '<p style="margin: 0;"><strong>' . esc_html__('Kapasite:', 'servis-yonetimi') . '</strong> ' . esc_html($arac->kapasite_asil . ' ' . __('Asil', 'servis-yonetimi') . ' + ' . $arac->kapasite_yedek . ' ' . __('Yedek', 'servis-yonetimi')) . '</p>';
	$html .= '</div>';

	wp_send_json_success(array('html' => $html));
}

// Sürücü bilgilerini getir
add_action('wp_ajax_get_surucu_bilgileri', 'servis_yonetimi_ajax_get_surucu_bilgileri');
function servis_yonetimi_ajax_get_surucu_bilgileri() {
	if ( ! servis_yonetimi_current_user_can('view_servisler') ) {
		wp_send_json_error(array('message' => __('Yetkiniz yok.', 'servis-yonetimi')));
	}

	$surucu_id = isset($_POST['surucu_id']) ? intval($_POST['surucu_id']) : 0;
	
	if ( ! $surucu_id ) {
		wp_send_json_success(array('html' => ''));
	}

	// Doğrudan veritabanı sorgusu (tablo kontrolü olmadan - daha hızlı)
	global $wpdb;
	$table = $wpdb->prefix . 'servis_suruculer';
	$surucu = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $surucu_id));
	
	if ( ! $surucu ) {
		wp_send_json_error(array('message' => __('Sürücü bulunamadı.', 'servis-yonetimi')));
	}

	$html = '<div style="background: #f9fafb; padding: 15px; border-radius: 4px; border: 1px solid #e3e7f4;">';
	$html .= '<p style="margin: 0 0 8px 0;"><strong>' . esc_html__('Ad:', 'servis-yonetimi') . '</strong> ' . esc_html($surucu->adi) . '</p>';
	$html .= '<p style="margin: 0;"><strong>' . esc_html__('Telefon:', 'servis-yonetimi') . '</strong> ' . esc_html($surucu->telefon) . '</p>';
	$html .= '</div>';

	wp_send_json_success(array('html' => $html));
}

// İlçeleri getir (il'e göre)
add_action('wp_ajax_get_ilceler', 'servis_yonetimi_ajax_get_ilceler');
function servis_yonetimi_ajax_get_ilceler() {
	// Nonce kontrolü (hata durumunda sessizce devam et, sadece log)
	if ( ! isset($_POST['nonce']) || ! wp_verify_nonce($_POST['nonce'], 'servis_yonetimi_nonce') ) {
		wp_send_json_error(array('message' => __('Güvenlik kontrolü başarısız.', 'servis-yonetimi')));
		return;
	}
	
	if ( ! servis_yonetimi_current_user_can('view_servisler') ) {
		wp_send_json_error(array('message' => __('Yetkiniz yok.', 'servis-yonetimi')));
		return;
	}

	$il_id = isset($_POST['il_id']) ? intval($_POST['il_id']) : 0;
	
	if ( ! $il_id ) {
		wp_send_json_success(array('ilceler' => array()));
		return;
	}

	// Cache kontrolü (transient kullan)
	$cache_key = 'servis_ilceler_' . $il_id;
	$cached = get_transient($cache_key);
	
	if ( $cached !== false ) {
		wp_send_json_success(array('ilceler' => $cached));
		return;
	}

	$ilceler = ilce_get_all($il_id, 'aktif');
	$formatted = array();
	
	foreach ( $ilceler as $ilce ) {
		$formatted[] = array(
			'id' => $ilce->id,
			'adi' => $ilce->adi,
		);
	}

	// 1 saat cache
	set_transient($cache_key, $formatted, HOUR_IN_SECONDS);

	wp_send_json_success(array('ilceler' => $formatted));
}

// Semtleri getir (ilçe'ye göre)
add_action('wp_ajax_get_semtler', 'servis_yonetimi_ajax_get_semtler');
function servis_yonetimi_ajax_get_semtler() {
	// Nonce kontrolü (hata durumunda sessizce devam et, sadece log)
	if ( ! isset($_POST['nonce']) || ! wp_verify_nonce($_POST['nonce'], 'servis_yonetimi_nonce') ) {
		wp_send_json_error(array('message' => __('Güvenlik kontrolü başarısız.', 'servis-yonetimi')));
		return;
	}
	
	if ( ! servis_yonetimi_current_user_can('view_servisler') ) {
		wp_send_json_error(array('message' => __('Yetkiniz yok.', 'servis-yonetimi')));
		return;
	}

	$ilce_id = isset($_POST['ilce_id']) ? intval($_POST['ilce_id']) : 0;
	
	if ( ! $ilce_id ) {
		wp_send_json_success(array('semtler' => array()));
		return;
	}

	// Cache kontrolü (transient kullan)
	$cache_key = 'servis_semtler_' . $ilce_id;
	$cached = get_transient($cache_key);
	
	if ( $cached !== false ) {
		wp_send_json_success(array('semtler' => $cached));
		return;
	}

	$semtler = semt_get_all($ilce_id, 'aktif');
	$formatted = array();
	
	foreach ( $semtler as $semt ) {
		$formatted[] = array(
			'id' => $semt->id,
			'adi' => $semt->adi,
		);
	}

	// 1 saat cache
	set_transient($cache_key, $formatted, HOUR_IN_SECONDS);

	wp_send_json_success(array('semtler' => $formatted));
}

function servis_yonetimi_ajax_surucu_sil() {
	$surucu_id = isset($_POST['id']) ? intval($_POST['id']) : 0;
	check_ajax_referer('surucu_sil_' . $surucu_id, 'nonce');

	if ( ! servis_yonetimi_current_user_can('delete_servisler') ) {
		wp_send_json_error(array('message' => __('Yetkiniz yok.', 'servis-yonetimi')));
	}

	global $wpdb;
	$table = $wpdb->prefix . 'servis_suruculer';

	$result = $wpdb->delete($table, array('id' => $surucu_id), array('%d'));

	if ( $result !== false ) {
		wp_send_json_success(array('message' => __('Sürücü silindi.', 'servis-yonetimi')));
	} else {
		wp_send_json_error(array('message' => __('Silme sırasında bir hata oluştu.', 'servis-yonetimi')));
	}
}

// WordPress kullanıcı bilgilerini getir
add_action('wp_ajax_get_wp_user_info', 'servis_yonetimi_ajax_get_wp_user_info');
function servis_yonetimi_ajax_get_wp_user_info() {
	// Nonce kontrolü
	if ( ! isset($_POST['nonce']) || ! wp_verify_nonce($_POST['nonce'], 'get_wp_user_info') ) {
		wp_send_json_error(array('message' => __('Güvenlik kontrolü başarısız.', 'servis-yonetimi')));
	}
	
	if ( ! servis_yonetimi_current_user_can('edit_servisler') ) {
		wp_send_json_error(array('message' => __('Yetkiniz yok.', 'servis-yonetimi')));
	}
	
	$user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
	
	if ( ! $user_id ) {
		wp_send_json_error(array('message' => __('Kullanıcı ID gerekli.', 'servis-yonetimi')));
	}
	
	// Cache kullanarak hızlandırma
	$cache_key = 'servis_user_info_v2_' . $user_id;
	$cached_data = wp_cache_get($cache_key);
	
	if ( $cached_data !== false ) {
		wp_send_json_success($cached_data);
	}
	
	$user = get_userdata($user_id);
	
	if ( ! $user ) {
		wp_send_json_error(array('message' => __('Kullanıcı bulunamadı.', 'servis-yonetimi')));
	}
	
	$user_data = array(
		'display_name' => $user->display_name ? $user->display_name : '',
		'user_email' => $user->user_email ? $user->user_email : '',
		'first_name' => get_user_meta($user_id, 'first_name', true),
		'last_name' => get_user_meta($user_id, 'last_name', true),
		'sirket' => '',
		'departman' => '',
		'bolum' => '',
		'gorev' => '',
		'unvan' => '',
	);
	
	// 1. LDAP/AD user_meta'dan verileri çek (gorev ve unvan hariç - onları BuddyPress'ten çekeceğiz)
	// MiniOrange LDAP eklentisi meta anahtarları
	$ldap_meta_mappings = array(
		'sirket' => array('mo_ldap_user_company', 'company', 'o', 'organizationname'),
		'departman' => array('mo_ldap_user_department', 'department', 'departmentnumber'),
		'bolum' => array('mo_ldap_user_division', 'division', 'ou', 'organizationalunit'),
	);
	
	foreach ( $ldap_meta_mappings as $field => $meta_keys ) {
		foreach ( $meta_keys as $meta_key ) {
			$value = get_user_meta($user_id, $meta_key, true);
			if ( ! empty($value) ) {
				$user_data[$field] = $value;
				break;
			}
		}
	}
	
	// 2. BuddyPress xprofile alanlarından verileri çek (önce BuddyPress, sonra LDAP)
	// Görev = Görevi alanından, Unvan = Unvan alanından çekilmeli
	if ( function_exists('xprofile_get_field_data') ) {
		// Önce alan adı ile dene (daha güvenilir)
		$bp_field_mappings = array(
			'sirket' => array('Company', 'Şirket', 'Firma', 'Organization', 'Kurum'),
			'departman' => array('Department', 'Departman', 'Birim'),
			'bolum' => array('Division', 'Bölüm', 'Section', 'Müdürlük'),
			'gorev' => array('Görevi', 'Görev'), // Görev için "Görevi" alanını kullan
			'unvan' => array('Unvan'), // Unvan için "Unvan" alanını kullan
		);
		
		foreach ( $bp_field_mappings as $field => $field_names ) {
			// Sadece boşsa çek (LDAP'tan gelen verileri override etme)
			if ( ! empty($user_data[$field]) && $field !== 'gorev' && $field !== 'unvan' ) {
				continue;
			}
			
			foreach ( $field_names as $field_name ) {
				$value = xprofile_get_field_data($field_name, $user_id);
				if ( ! empty($value) ) {
					$user_data[$field] = $value;
					break;
				}
			}
		}
		
		// Eğer hala boşsa, field ID'leri ile dene
		// Field ID 7 = Görevi, Field ID 8 = Unvan
		if ( empty($user_data['gorev']) ) {
			$value = xprofile_get_field_data(7, $user_id); // Field ID 7 = Görevi
			if ( ! empty($value) ) {
				$user_data['gorev'] = $value;
			}
		}
		if ( empty($user_data['unvan']) ) {
			$value = xprofile_get_field_data(8, $user_id); // Field ID 8 = Unvan
			if ( ! empty($value) ) {
				$user_data['unvan'] = $value;
			}
		}
	}
	
	// 3. LDAP'tan gorev ve unvan çek (eğer BuddyPress'ten gelmemişse)
	$ldap_gorev_unvan_mappings = array(
		'gorev' => array('gorev', 'job_title', 'mo_ldap_user_jobtitle'),
		'unvan' => array('unvan', 'title', 'jobtitle', 'mo_ldap_user_title'),
	);
	
	foreach ( $ldap_gorev_unvan_mappings as $field => $meta_keys ) {
		if ( ! empty($user_data[$field]) ) {
			continue; // BuddyPress'ten gelmişse LDAP'ı atla
		}
		
		foreach ( $meta_keys as $meta_key ) {
			$value = get_user_meta($user_id, $meta_key, true);
			if ( ! empty($value) ) {
				$user_data[$field] = $value;
				break;
			}
		}
	}
	
	// 3. BuddyPress xprofile alanlarından ID ile çek (eğer hala boşsa)
	if ( function_exists('xprofile_get_field_data') && class_exists('BP_XProfile_Field') ) {
		global $wpdb;
		$bp_prefix = $wpdb->prefix . 'bp_';
		
		// xprofile_fields tablosundan alanları çek
		$fields = $wpdb->get_results("SELECT id, name FROM {$bp_prefix}xprofile_fields WHERE parent_id = 0");
		
		if ( $fields ) {
			foreach ( $fields as $field ) {
				$field_name_lower = strtolower($field->name);
				
				// Şirket alanını kontrol et
				if ( empty($user_data['sirket']) && (
					strpos($field_name_lower, 'company') !== false ||
					strpos($field_name_lower, 'şirket') !== false ||
					strpos($field_name_lower, 'sirket') !== false ||
					strpos($field_name_lower, 'firma') !== false ||
					strpos($field_name_lower, 'kurum') !== false
				)) {
					$value = xprofile_get_field_data($field->id, $user_id);
					if ( ! empty($value) ) {
						$user_data['sirket'] = $value;
					}
				}
				
				// Departman alanını kontrol et
				if ( empty($user_data['departman']) && (
					strpos($field_name_lower, 'department') !== false ||
					strpos($field_name_lower, 'departman') !== false
				)) {
					$value = xprofile_get_field_data($field->id, $user_id);
					if ( ! empty($value) ) {
						$user_data['departman'] = $value;
					}
				}
				
				// Bölüm alanını kontrol et
				if ( empty($user_data['bolum']) && (
					strpos($field_name_lower, 'division') !== false ||
					strpos($field_name_lower, 'bölüm') !== false ||
					strpos($field_name_lower, 'bolum') !== false ||
					strpos($field_name_lower, 'müdürlük') !== false ||
					strpos($field_name_lower, 'mudurluk') !== false
				)) {
					$value = xprofile_get_field_data($field->id, $user_id);
					if ( ! empty($value) ) {
						$user_data['bolum'] = $value;
					}
				}
				
				// Görev alanını kontrol et - Görevi alanından çek
				if ( empty($user_data['gorev']) && (
					strpos($field_name_lower, 'görevi') !== false ||
					strpos($field_name_lower, 'gorevi') !== false ||
					(strpos($field_name_lower, 'görev') !== false && strpos($field_name_lower, 'unvan') === false) ||
					(strpos($field_name_lower, 'gorev') !== false && strpos($field_name_lower, 'unvan') === false)
				)) {
					$value = xprofile_get_field_data($field->id, $user_id);
					if ( ! empty($value) ) {
						$user_data['gorev'] = $value;
					}
				}
				
				// Unvan alanını kontrol et - Unvan alanından çek
				if ( empty($user_data['unvan']) && (
					strpos($field_name_lower, 'unvan') !== false ||
					strpos($field_name_lower, 'rank') !== false ||
					strpos($field_name_lower, 'rütbe') !== false ||
					strpos($field_name_lower, 'rutbe') !== false
				)) {
					$value = xprofile_get_field_data($field->id, $user_id);
					if ( ! empty($value) ) {
						$user_data['unvan'] = $value;
					}
				}
			}
		}
	}
	
	// 5 dakika cache
	wp_cache_set($cache_key, $user_data, '', 300);
	
	wp_send_json_success($user_data);
}

// Değerlendirme kriteri ekle/düzenle
add_action('wp_ajax_servis_degerlendirme_kriter_save', 'servis_yonetimi_ajax_degerlendirme_kriter_save');
function servis_yonetimi_ajax_degerlendirme_kriter_save() {
	if ( ! isset($_POST['nonce']) || ! wp_verify_nonce($_POST['nonce'], 'servis_degerlendirme_kriter') ) {
		wp_send_json_error(array('message' => __('Güvenlik kontrolü başarısız.', 'servis-yonetimi')));
	}
	
	if ( ! servis_yonetimi_current_user_can('manage_servisler') ) {
		wp_send_json_error(array('message' => __('Yetkiniz yok.', 'servis-yonetimi')));
	}
	
	global $wpdb;
	$table = $wpdb->prefix . 'servis_degerlendirme_kriterleri';
	
	$kriter_id = isset($_POST['kriter_id']) ? intval($_POST['kriter_id']) : 0;
	$kriter_adi = isset($_POST['kriter_adi']) ? sanitize_text_field($_POST['kriter_adi']) : '';
	$aciklama = isset($_POST['aciklama']) ? sanitize_textarea_field($_POST['aciklama']) : '';
	$sira = isset($_POST['sira']) ? intval($_POST['sira']) : 0;
	$durum = isset($_POST['durum']) && in_array($_POST['durum'], array('aktif', 'pasif')) ? $_POST['durum'] : 'aktif';
	
	if ( empty($kriter_adi) ) {
		wp_send_json_error(array('message' => __('Kriter adı gereklidir.', 'servis-yonetimi')));
	}
	
	$data = array(
		'kriter_adi' => $kriter_adi,
		'aciklama' => $aciklama,
		'sira' => $sira,
		'durum' => $durum
	);
	
	if ( $kriter_id > 0 ) {
		// Güncelle
		$result = $wpdb->update($table, $data, array('id' => $kriter_id));
		if ( $result !== false ) {
			wp_send_json_success(array('message' => __('Kriter güncellendi.', 'servis-yonetimi'), 'kriter_id' => $kriter_id));
		} else {
			wp_send_json_error(array('message' => __('Kriter güncellenemedi.', 'servis-yonetimi')));
		}
	} else {
		// Yeni ekle
		$result = $wpdb->insert($table, $data);
		if ( $result ) {
			wp_send_json_success(array('message' => __('Kriter eklendi.', 'servis-yonetimi'), 'kriter_id' => $wpdb->insert_id));
		} else {
			wp_send_json_error(array('message' => __('Kriter eklenemedi.', 'servis-yonetimi')));
		}
	}
}

// Değerlendirme kriteri sil
add_action('wp_ajax_servis_degerlendirme_kriter_delete', 'servis_yonetimi_ajax_degerlendirme_kriter_delete');
function servis_yonetimi_ajax_degerlendirme_kriter_delete() {
	if ( ! isset($_POST['nonce']) || ! wp_verify_nonce($_POST['nonce'], 'servis_degerlendirme_kriter') ) {
		wp_send_json_error(array('message' => __('Güvenlik kontrolü başarısız.', 'servis-yonetimi')));
	}
	
	if ( ! servis_yonetimi_current_user_can('manage_servisler') ) {
		wp_send_json_error(array('message' => __('Yetkiniz yok.', 'servis-yonetimi')));
	}
	
	global $wpdb;
	$table = $wpdb->prefix . 'servis_degerlendirme_kriterleri';
	
	$kriter_id = isset($_POST['kriter_id']) ? intval($_POST['kriter_id']) : 0;
	
	if ( $kriter_id <= 0 ) {
		wp_send_json_error(array('message' => __('Geçersiz kriter ID.', 'servis-yonetimi')));
	}
	
	$result = $wpdb->delete($table, array('id' => $kriter_id));
	
	if ( $result !== false ) {
		wp_send_json_success(array('message' => __('Kriter silindi.', 'servis-yonetimi')));
	} else {
		wp_send_json_error(array('message' => __('Kriter silinemedi.', 'servis-yonetimi')));
	}
}

// Değerlendirme kriterlerini getir
add_action('wp_ajax_servis_degerlendirme_kriterler_get', 'servis_yonetimi_ajax_degerlendirme_kriterler_get');
add_action('wp_ajax_nopriv_servis_degerlendirme_kriterler_get', 'servis_yonetimi_ajax_degerlendirme_kriterler_get');
function servis_yonetimi_ajax_degerlendirme_kriterler_get() {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_degerlendirme_kriterleri';
	
	$kriterler = $wpdb->get_results("SELECT * FROM {$table} WHERE durum = 'aktif' ORDER BY sira ASC, id ASC");
	
	wp_send_json_success(array('kriterler' => $kriterler));
}

// Frontend değerlendirme kaydet
add_action('wp_ajax_servis_frontend_degerlendirme_kaydet', 'servis_yonetimi_ajax_frontend_degerlendirme_kaydet');
add_action('wp_ajax_nopriv_servis_frontend_degerlendirme_kaydet', 'servis_yonetimi_ajax_frontend_degerlendirme_kaydet');
function servis_yonetimi_ajax_frontend_degerlendirme_kaydet() {
	// PHP execution time'ı artır (uzun süren işlemler için)
	set_time_limit(30);
	
	if ( ! isset($_POST['nonce']) || ! wp_verify_nonce($_POST['nonce'], 'servis_degerlendirme_kaydet') ) {
		wp_send_json_error(array('message' => __('Güvenlik kontrolü başarısız.', 'servis-yonetimi')));
	}
	
	global $wpdb;
	
	$servis_id = isset($_POST['servis_id']) ? intval($_POST['servis_id']) : 0;
	$puan_genel = isset($_POST['puan_genel']) ? floatval($_POST['puan_genel']) : 0;
	$yorum = isset($_POST['yorum']) ? sanitize_textarea_field($_POST['yorum']) : '';
	$kriter_puan = isset($_POST['kriter_puan']) && is_array($_POST['kriter_puan']) ? $_POST['kriter_puan'] : array();
	
	if ( $servis_id <= 0 ) {
		wp_send_json_error(array('message' => __('Geçersiz servis ID.', 'servis-yonetimi')));
	}
	
	// Kriterler varsa en az bir kriter puanı zorunlu, yoksa görüş zorunlu
	$degerlendirme_gorusler = get_option('servis_yonetimi_degerlendirme_gorusler', 1);
	$table_kriterler = $wpdb->prefix . 'servis_degerlendirme_kriterleri';
	
	// Cache kullanarak kriterlerin varlığını hızlıca kontrol et (sadece sayı)
	$cache_key = 'servis_degerlendirme_kriterleri_count';
	$kriterler_count = wp_cache_get($cache_key);
	if ( $kriterler_count === false ) {
		$kriterler_count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table_kriterler} WHERE durum = 'aktif'");
		wp_cache_set($cache_key, $kriterler_count, '', 300); // 5 dakika cache
	}
	$kriterler = $kriterler_count > 0 ? array('has_kriterler' => true) : array();
	
	if ( ! empty($kriterler) ) {
		// Kriterler varsa en az bir kriter puanı kontrolü
		$kriterPuanlariVar = false;
		foreach ( $kriter_puan as $kriter_id => $puan ) {
			$puan = floatval($puan);
			if ( $puan > 0 && $puan <= 5 ) {
				$kriterPuanlariVar = true;
				break;
			}
		}
		
		if ( ! $kriterPuanlariVar ) {
			wp_send_json_error(array('message' => __('Lütfen en az bir kriter için puan verin.', 'servis-yonetimi')));
		}
		
		// Genel puanı kriterlerin ortalaması olarak hesapla
		$toplamPuan = 0;
		$puanSayisi = 0;
		foreach ( $kriter_puan as $kriter_id => $puan ) {
			$puan = floatval($puan);
			if ( $puan > 0 && $puan <= 5 ) {
				$toplamPuan += $puan;
				$puanSayisi++;
			}
		}
		$puan_genel = $puanSayisi > 0 ? round($toplamPuan / $puanSayisi, 1) : 0;
	} else {
		// Kriterler yoksa görüş zorunlu
		if ( $degerlendirme_gorusler && empty($yorum) ) {
			wp_send_json_error(array('message' => __('Lütfen görüşünüzü yazın.', 'servis-yonetimi')));
		}
		// Genel puan yoksa 0 olarak kaydet
		$puan_genel = 0;
	}
	
	// Ayarları kontrol et
	$degerlendirme_giris_gereksinimi = get_option('servis_yonetimi_degerlendirme_giris_gereksinimi', 'herkes');
	$degerlendirme_sadece_atanan = get_option('servis_yonetimi_degerlendirme_sadece_atanan', 0);
	$user_id = get_current_user_id();
	$user_ip = $_SERVER['REMOTE_ADDR'] ?? '';
	
	// Kullanıcı bilgileri
	$kullanici_adi = '';
	$kullanici_email = '';
	if ( $user_id > 0 ) {
		$user = get_userdata($user_id);
		if ( $user ) {
			$kullanici_adi = $user->display_name;
			$kullanici_email = $user->user_email;
		}
	} else {
		// Misafir kullanıcı için e-posta formdan alınabilir
		$kullanici_email = isset($_POST['kullanici_email']) ? sanitize_email($_POST['kullanici_email']) : '';
		$kullanici_adi = isset($_POST['kullanici_adi']) ? sanitize_text_field($_POST['kullanici_adi']) : '';
	}
	
	// "Oylama Sadece Atanan Kullanıcıya ait" kontrolü
	// Not: Form gösterilmeden önce kontrol yapıldığı için burada sadece güvenlik kontrolü yapıyoruz
	if ( $degerlendirme_sadece_atanan ) {
		// Sadece giriş yapmış kullanıcılar değerlendirme yapabilir (form zaten sadece onlara gösteriliyor)
		if ( $user_id === 0 ) {
			wp_send_json_error(array('message' => __('Değerlendirme yapmak için giriş yapmanız ve servis yolcu listesinde kayıtlı olmanız gerekmektedir.', 'servis-yonetimi')));
		}
		
		// Kullanıcının servise atanıp atanmadığını kontrol et (güvenlik için)
		$table_kullanicilar = $wpdb->prefix . 'servis_kullanicilar';
		$kullanici_kaydi = $wpdb->get_row($wpdb->prepare(
			"SELECT * FROM {$table_kullanicilar} 
			 WHERE user_id = %d 
			 AND (gidis_servis_id = %d OR donus_servis_id = %d)
			 AND talep_durumu = 'onaylandi'
			 AND kayit_tipi = 'surekli'
			 LIMIT 1",
			$user_id,
			$servis_id,
			$servis_id
		));
		
		if ( ! $kullanici_kaydi ) {
			wp_send_json_error(array('message' => __('Bu servise atanmış değilsiniz. Sadece servis yolcu listesinde kayıtlı kullanıcılar değerlendirme yapabilir.', 'servis-yonetimi')));
		}
		
		// Giriş yapmış kullanıcının e-postası ile yolcu listesindeki e-posta eşleşiyor mu kontrolü (güvenlik için)
		$user_data = get_userdata($user_id);
		$user_email_from_wp = $user_data ? $user_data->user_email : '';
		
		if ( ! empty($kullanici_kaydi->kullanici_email) && ! empty($user_email_from_wp) ) {
			if ( strtolower(trim($kullanici_kaydi->kullanici_email)) !== strtolower(trim($user_email_from_wp)) ) {
				wp_send_json_error(array('message' => __('Kayıtlı e-posta adresiniz bu servisin yolcu listesindeki e-posta ile eşleşmiyor. Lütfen yöneticinizle iletişime geçin.', 'servis-yonetimi')));
			}
		}
	}
	
	if ( $degerlendirme_giris_gereksinimi === 'uye' && $user_id === 0 ) {
		wp_send_json_error(array('message' => __('Değerlendirme yapmak için giriş yapmanız gerekmektedir.', 'servis-yonetimi')));
	}
	
	// Kullanıcının servise atanıp atanmadığını kontrol et (sadece üye girişi gerektiğinde ve sadece_atanan kapalıysa)
	if ( $degerlendirme_giris_gereksinimi === 'uye' && $user_id > 0 && ! $degerlendirme_sadece_atanan ) {
		if ( ! function_exists('servis_kullanici_atanmis_mi') ) {
			require_once SERVIS_YONETIMI_PATH . 'inc/helpers.php';
		}
		if ( ! servis_kullanici_atanmis_mi($user_id, $servis_id) ) {
			wp_send_json_error(array('message' => __('Bu servise atanmış değilsiniz. Sadece atandığınız servisleri değerlendirebilirsiniz.', 'servis-yonetimi')));
		}
	}
	
	// Transaction başlat (performans ve çift kayıt önleme)
	$wpdb->query('START TRANSACTION');
	
	try {
		$oylama_ayi = date('Y-m');
		$table_degerlendirmeler = $wpdb->prefix . 'servis_degerlendirmeler';
		
		// Hızlı duplicate kontrolü: Önce sadece servis_id + oylama_ayi + user_id kontrolü (index kullanarak)
		if ( $user_id > 0 ) {
			$quick_check = $wpdb->get_var($wpdb->prepare(
				"SELECT COUNT(*) FROM {$table_degerlendirmeler} 
				 WHERE servis_id = %d AND oylama_ayi = %s AND user_id = %d
				 LIMIT 1",
				$servis_id,
				$oylama_ayi,
				$user_id
			));
		} else {
			$quick_check = $wpdb->get_var($wpdb->prepare(
				"SELECT COUNT(*) FROM {$table_degerlendirmeler} 
				 WHERE servis_id = %d AND oylama_ayi = %s AND user_id = 0 AND user_ip = %s
				 LIMIT 1",
				$servis_id,
				$oylama_ayi,
				$user_ip
			));
		}
		
		// Eğer hızlı kontrol sonucu varsa, detaylı kontrol yap (araç/sürücü kombinasyonu)
		if ( $quick_check > 0 ) {
			// Servisin o anki araç ve sürücü bilgilerini al
			$servis = $wpdb->get_row($wpdb->prepare(
				"SELECT gidis_arac_id, gidis_surucu_id, donus_arac_id, donus_surucu_id, arac_id, surucu_id 
				 FROM {$wpdb->prefix}servisler 
				 WHERE id = %d",
				$servis_id
			));
			
			$arac_id = null;
			$surucu_id = null;
			$donus_arac_id = null;
			$donus_surucu_id = null;
			if ( $servis ) {
				$arac_id = isset($servis->gidis_arac_id) && $servis->gidis_arac_id ? intval($servis->gidis_arac_id) : ($servis->arac_id ? intval($servis->arac_id) : null);
				$surucu_id = isset($servis->gidis_surucu_id) && $servis->gidis_surucu_id ? intval($servis->gidis_surucu_id) : ($servis->surucu_id ? intval($servis->surucu_id) : null);
				$donus_arac_id = isset($servis->donus_arac_id) && $servis->donus_arac_id ? intval($servis->donus_arac_id) : null;
				$donus_surucu_id = isset($servis->donus_surucu_id) && $servis->donus_surucu_id ? intval($servis->donus_surucu_id) : null;
			}
			
			// Detaylı kontrol: Aynı araç/sürücü kombinasyonu var mı?
			$where_conditions = array("servis_id = %d", "oylama_ayi = %s");
			$where_params = array($servis_id, $oylama_ayi);
			
			if ( $user_id > 0 ) {
				$where_conditions[] = "user_id = %d";
				$where_params[] = $user_id;
			} else {
				$where_conditions[] = "user_id = 0 AND user_ip = %s";
				$where_params[] = $user_ip;
			}
			
			// Araç/sürücü kombinasyonu kontrolü
			if ( is_null($arac_id) ) {
				$where_conditions[] = "arac_id IS NULL";
			} else {
				$where_conditions[] = "arac_id = %d";
				$where_params[] = $arac_id;
			}
			
			if ( is_null($surucu_id) ) {
				$where_conditions[] = "surucu_id IS NULL";
			} else {
				$where_conditions[] = "surucu_id = %d";
				$where_params[] = $surucu_id;
			}
			
			if ( is_null($donus_arac_id) ) {
				$where_conditions[] = "donus_arac_id IS NULL";
			} else {
				$where_conditions[] = "donus_arac_id = %d";
				$where_params[] = $donus_arac_id;
			}
			
			if ( is_null($donus_surucu_id) ) {
				$where_conditions[] = "donus_surucu_id IS NULL";
			} else {
				$where_conditions[] = "donus_surucu_id = %d";
				$where_params[] = $donus_surucu_id;
			}
			
			$where_sql = implode(' AND ', $where_conditions);
			$duplicate_check = $wpdb->get_var($wpdb->prepare(
				"SELECT COUNT(*) FROM {$table_degerlendirmeler} 
				 WHERE {$where_sql}
				 LIMIT 1",
				$where_params
			));
			
			if ( $duplicate_check > 0 ) {
				$wpdb->query('ROLLBACK');
				wp_send_json_error(array('message' => __('Bu ay için aynı araç/sürücü kombinasyonu ile zaten değerlendirme yaptınız. Bir sonraki ay veya farklı bir araç/sürücü kombinasyonu ile tekrar değerlendirme yapabilirsiniz.', 'servis-yonetimi')));
			}
		} else {
			// Hızlı kontrol sonucu yoksa, servis bilgilerini al (kayıt için gerekli)
			$servis = $wpdb->get_row($wpdb->prepare(
				"SELECT gidis_arac_id, gidis_surucu_id, donus_arac_id, donus_surucu_id, arac_id, surucu_id 
				 FROM {$wpdb->prefix}servisler 
				 WHERE id = %d",
				$servis_id
			));
			
			$arac_id = null;
			$surucu_id = null;
			$donus_arac_id = null;
			$donus_surucu_id = null;
			if ( $servis ) {
				$arac_id = isset($servis->gidis_arac_id) && $servis->gidis_arac_id ? intval($servis->gidis_arac_id) : ($servis->arac_id ? intval($servis->arac_id) : null);
				$surucu_id = isset($servis->gidis_surucu_id) && $servis->gidis_surucu_id ? intval($servis->gidis_surucu_id) : ($servis->surucu_id ? intval($servis->surucu_id) : null);
				$donus_arac_id = isset($servis->donus_arac_id) && $servis->donus_arac_id ? intval($servis->donus_arac_id) : null;
				$donus_surucu_id = isset($servis->donus_surucu_id) && $servis->donus_surucu_id ? intval($servis->donus_surucu_id) : null;
			}
		}
		
		// Değerlendirme kaydet
		$data = array(
			'servis_id' => $servis_id,
			'arac_id' => $arac_id,
			'surucu_id' => $surucu_id,
			'donus_arac_id' => $donus_arac_id,
			'donus_surucu_id' => $donus_surucu_id,
			'user_id' => $user_id > 0 ? $user_id : null,
			'user_ip' => $user_id === 0 ? $user_ip : null,
			'kullanici_adi' => $kullanici_adi ?: null,
			'kullanici_email' => $kullanici_email ?: null,
			'puan_genel' => $puan_genel,
			'yorum' => $yorum ?: null,
			'oylama_ayi' => $oylama_ayi
		);
		
		// INSERT IGNORE kullanarak duplicate hatasını yakala
		$result = $wpdb->insert($table_degerlendirmeler, $data);
		
		if ( ! $result ) {
			// Duplicate key hatası kontrolü
			if ( $wpdb->last_error && (strpos($wpdb->last_error, 'Duplicate') !== false || strpos($wpdb->last_error, '1062') !== false) ) {
				$wpdb->query('ROLLBACK');
				wp_send_json_error(array('message' => __('Bu ay için zaten değerlendirme yaptınız. Bir sonraki ay tekrar değerlendirme yapabilirsiniz.', 'servis-yonetimi')));
			}
			$wpdb->query('ROLLBACK');
			wp_send_json_error(array('message' => __('Değerlendirme kaydedilemedi.', 'servis-yonetimi')));
		}
		
		$degerlendirme_id = $wpdb->insert_id;
		
		// Kriter puanlarını toplu kaydet (performans için)
		if ( ! empty($kriter_puan) ) {
			$table_puanlar = $wpdb->prefix . 'servis_degerlendirme_puanlari';
			$values_to_insert = array();
			$placeholders = array();
			
			foreach ( $kriter_puan as $kriter_id => $puan ) {
				$kriter_id = intval($kriter_id);
				$puan = floatval($puan);
				
				if ( $kriter_id > 0 && $puan > 0 && $puan <= 5 ) {
					$placeholders[] = "(%d, %d, %f)";
					$values_to_insert[] = $degerlendirme_id;
					$values_to_insert[] = $kriter_id;
					$values_to_insert[] = $puan;
				}
			}
			
			if ( ! empty($placeholders) ) {
				$query = "INSERT INTO {$table_puanlar} (degerlendirme_id, kriter_id, puan) VALUES " . implode(', ', $placeholders);
				$wpdb->query($wpdb->prepare($query, $values_to_insert));
			}
		}
		
		// Transaction'ı commit et
		$wpdb->query('COMMIT');
		
	} catch ( Exception $e ) {
		$wpdb->query('ROLLBACK');
		wp_send_json_error(array('message' => __('Değerlendirme kaydedilirken bir hata oluştu.', 'servis-yonetimi')));
	}
	
	wp_send_json_success(array('message' => __('Değerlendirmeniz kaydedildi. Teşekkür ederiz!', 'servis-yonetimi')));
}

// Admin: Değerlendirme silme
add_action('wp_ajax_servis_admin_degerlendirme_sil', 'servis_yonetimi_ajax_admin_degerlendirme_sil');
function servis_yonetimi_ajax_admin_degerlendirme_sil() {
	if ( ! servis_yonetimi_current_user_can('manage_servisler') ) {
		wp_send_json_error(array('message' => __('Bu işlem için yetkiniz yok.', 'servis-yonetimi')));
	}
	
	if ( ! isset($_POST['nonce']) || ! wp_verify_nonce($_POST['nonce'], 'servis_degerlendirme_sil') ) {
		wp_send_json_error(array('message' => __('Güvenlik kontrolü başarısız.', 'servis-yonetimi')));
	}
	
	global $wpdb;
	
	$degerlendirme_id = isset($_POST['degerlendirme_id']) ? intval($_POST['degerlendirme_id']) : 0;
	
	if ( $degerlendirme_id <= 0 ) {
		wp_send_json_error(array('message' => __('Geçersiz değerlendirme ID.', 'servis-yonetimi')));
	}
	
	$table_degerlendirmeler = $wpdb->prefix . 'servis_degerlendirmeler';
	$table_puanlar = $wpdb->prefix . 'servis_degerlendirme_puanlari';
	
	// Önce kriter puanlarını sil
	$wpdb->delete($table_puanlar, array('degerlendirme_id' => $degerlendirme_id), array('%d'));
	
	// Sonra değerlendirmeyi sil
	$result = $wpdb->delete($table_degerlendirmeler, array('id' => $degerlendirme_id), array('%d'));
	
	if ( $result === false ) {
		wp_send_json_error(array('message' => __('Değerlendirme silinemedi.', 'servis-yonetimi')));
	}
	
	wp_send_json_success(array('message' => __('Değerlendirme başarıyla silindi.', 'servis-yonetimi')));
}

/**
 * Talep e-posta bildirimi gönder
 */
function servis_yonetimi_talep_email_gonder($talep_id, $talep_tipi, $data) {
	// Ayarlardan e-posta adreslerini al
	$email_adresleri_text = get_option('servis_yonetimi_talep_email_adresleri', '');
	
	if ( empty($email_adresleri_text) ) {
		return; // E-posta adresi yoksa gönderme
	}
	
	// E-posta adreslerini parse et (her satırdan bir e-posta)
	$email_adresleri = array_filter(array_map('trim', explode("\n", $email_adresleri_text)));
	$valid_emails = array();
	
	foreach ( $email_adresleri as $email ) {
		$email = sanitize_email($email);
		if ( is_email($email) ) {
			$valid_emails[] = $email;
		}
	}
	
	if ( empty($valid_emails) ) {
		return; // Geçerli e-posta yoksa gönderme
	}
	
	// Talep tipi etiketleri
	$talep_tipi_labels = array(
		'servis_kayit' => __('Servis Kayıt', 'servis-yonetimi'),
		'servis_degisiklik' => __('Servis Değişikliği', 'servis-yonetimi'),
		'gunluk_servis' => __('Haftalık Servis Değişimi', 'servis-yonetimi'),
		'diger' => __('İstek/Şikayet/Öneri/Diğer', 'servis-yonetimi'),
	);
	
	$talep_tipi_label = $talep_tipi_labels[$talep_tipi] ?? $talep_tipi;
	
	// Kullanıcı bilgileri
	$kullanici_adi = '';
	$kullanici_email = '';
	$kullanici_telefon = '';
	
	if ( ! empty($data['user_id']) && $data['user_id'] > 0 ) {
		$user = get_userdata($data['user_id']);
		if ( $user ) {
			$kullanici_adi = $user->display_name;
			$kullanici_email = $user->user_email;
		}
	}
	
	if ( ! empty($data['kullanici_adi']) ) {
		$kullanici_adi = $data['kullanici_adi'];
	}
	if ( ! empty($data['kullanici_email']) ) {
		$kullanici_email = $data['kullanici_email'];
	}
	if ( ! empty($data['kullanici_telefon']) ) {
		$kullanici_telefon = $data['kullanici_telefon'];
	}
	
	// Servis bilgileri
	$servis_bilgisi = '';
	$servis_id_for_email = ! empty($data['gidis_servis_id']) ? $data['gidis_servis_id'] : (! empty($data['servis_id']) ? $data['servis_id'] : 0);
	if ( $servis_id_for_email > 0 ) {
		require_once SERVIS_YONETIMI_PATH . 'inc/helpers.php';
		$servis = servis_get_by_id($servis_id_for_email);
		if ( $servis ) {
			$servis_bilgisi = $servis->servis_no . ' - ' . $servis->hizmet_bolgesi;
		}
	}
	
	// Durum etiketi
	$durum_labels = array(
		'beklemede' => __('Beklemede', 'servis-yonetimi'),
		'onaylandi' => __('Onaylandı', 'servis-yonetimi'),
		'reddedildi' => __('Reddedildi', 'servis-yonetimi'),
		'iptal' => __('İptal', 'servis-yonetimi'),
	);
	$durum_label = $durum_labels[$data['talep_durumu']] ?? $data['talep_durumu'];
	
	// E-posta konusu
	$subject = sprintf(__('[%s] Yeni Talep: %s', 'servis-yonetimi'), get_bloginfo('name'), $talep_tipi_label);
	
	// E-posta içeriği
	$message = '<html><body style="font-family: \'Futura LT W02 Book\', \'Futura PT W02 Book\', \'Futura PT\', \'Futura\', -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; line-height: 1.6; color: #333;">';
	$message .= '<div style="max-width: 600px; margin: 0 auto; padding: 20px; background: #f9fafb; border-radius: 8px;">';
	$message .= '<h2 style="color: var(--servis-primary, #19468D); margin-top: 0;">' . esc_html($talep_tipi_label) . ' ' . __('Talebi', 'servis-yonetimi') . '</h2>';
	$message .= '<div style="background: #fff; padding: 20px; border-radius: 6px; margin-top: 20px;">';
	
	$message .= '<h3 style="color: #374151; margin-top: 0; border-bottom: 2px solid #e5e7eb; padding-bottom: 10px;">' . __('Talep Bilgileri', 'servis-yonetimi') . '</h3>';
	$message .= '<table style="width: 100%; border-collapse: collapse;">';
	$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280; width: 150px;">' . __('Talep Tipi:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;">' . esc_html($talep_tipi_label) . '</td></tr>';
	$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280;">' . __('Talep ID:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;">#' . esc_html($talep_id) . '</td></tr>';
	$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280;">' . __('Durum:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;"><span style="background: #fef3c7; color: #92400e; padding: 4px 8px; border-radius: 4px; font-size: 12px;">' . esc_html($durum_label) . '</span></td></tr>';
	$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280;">' . __('Tarih:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;">' . esc_html(date_i18n('d.m.Y H:i')) . '</td></tr>';
	$message .= '</table>';
	
	$message .= '<h3 style="color: #374151; margin-top: 20px; border-bottom: 2px solid #e5e7eb; padding-bottom: 10px;">' . __('Kullanıcı Bilgileri', 'servis-yonetimi') . '</h3>';
	$message .= '<table style="width: 100%; border-collapse: collapse;">';
	$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280; width: 150px;">' . __('Ad Soyad:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;">' . esc_html($kullanici_adi ?: '-') . '</td></tr>';
	$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280;">' . __('E-posta:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;">' . esc_html($kullanici_email ?: '-') . '</td></tr>';
	if ( $kullanici_telefon ) {
		$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280;">' . __('Telefon:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;">' . esc_html($kullanici_telefon) . '</td></tr>';
	}
	$message .= '</table>';
	
	// Servis Değişikliği için özel işlem
	if ( $talep_tipi === 'servis_degisiklik' ) {
		require_once SERVIS_YONETIMI_PATH . 'inc/helpers.php';
		$eski_servis = null;
		$yeni_servis = $servis_id_for_email > 0 ? servis_get_by_id($servis_id_for_email) : null;
		
		// Eski servis bilgisini al (formdan gelen veya data'dan)
		if ( ! empty($data['eski_servis_id']) ) {
			$eski_servis = servis_get_by_id($data['eski_servis_id']);
		}
		
		$message .= '<h3 style="color: #374151; margin-top: 20px; border-bottom: 2px solid #e5e7eb; padding-bottom: 10px;">' . __('Servis Bilgileri', 'servis-yonetimi') . '</h3>';
		$message .= '<table style="width: 100%; border-collapse: collapse;">';
		
		if ( $eski_servis ) {
			$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280; width: 150px;">' . __('Mevcut Servis:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;">' . esc_html($eski_servis->servis_no . ' - ' . $eski_servis->hizmet_bolgesi) . '</td></tr>';
		}
		if ( $yeni_servis ) {
			$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280;">' . __('Değiştirmek İstediği Servis:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;">' . esc_html($yeni_servis->servis_no . ' - ' . $yeni_servis->hizmet_bolgesi) . '</td></tr>';
		}
		
		$message .= '</table>';
	} elseif ( $servis_bilgisi ) {
		$message .= '<h3 style="color: #374151; margin-top: 20px; border-bottom: 2px solid #e5e7eb; padding-bottom: 10px;">' . __('Servis Bilgileri', 'servis-yonetimi') . '</h3>';
		$message .= '<table style="width: 100%; border-collapse: collapse;">';
		$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280; width: 150px;">' . __('Servis:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;">' . esc_html($servis_bilgisi) . '</td></tr>';
		
		if ( ! empty($data['gidis_bindi_durak_adi']) ) {
			$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280;">' . __('Bindiği Nokta:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;">' . esc_html($data['gidis_bindi_durak_adi']) . '</td></tr>';
		}
		if ( ! empty($data['gidis_indi_durak_adi']) ) {
			$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280;">' . __('İndiği Nokta:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;">' . esc_html($data['gidis_indi_durak_adi']) . '</td></tr>';
		}
		
		// Haftalık servis değişimi için tarih aralığı
		if ( $talep_tipi === 'gunluk_servis' ) {
			if ( ! empty($data['kullanim_baslangic_tarihi']) && ! empty($data['kullanim_bitis_tarihi']) ) {
				$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280;">' . __('Kullanım Tarih Aralığı:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;">' . esc_html(date_i18n('d.m.Y', strtotime($data['kullanim_baslangic_tarihi']))) . ' - ' . esc_html(date_i18n('d.m.Y', strtotime($data['kullanim_bitis_tarihi']))) . '</td></tr>';
			} elseif ( ! empty($data['kullanim_tarihi']) ) {
				$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280;">' . __('Kullanım Tarihi:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;">' . esc_html(date_i18n('d.m.Y', strtotime($data['kullanim_tarihi']))) . '</td></tr>';
			}
		} elseif ( ! empty($data['kullanim_tarihi']) ) {
			$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280;">' . __('Kullanım Tarihi:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;">' . esc_html(date_i18n('d.m.Y', strtotime($data['kullanim_tarihi']))) . '</td></tr>';
		}
		
		$message .= '</table>';
	}
	
	if ( ! empty($data['talep_notu']) ) {
		// Diğer talep tipi için özel başlık
		$not_baslik = ($talep_tipi === 'diger') ? __('İstek/Şikayet/Öneri/Diğer Talebi', 'servis-yonetimi') : __('Not', 'servis-yonetimi');
		$message .= '<h3 style="color: #374151; margin-top: 20px; border-bottom: 2px solid #e5e7eb; padding-bottom: 10px;">' . $not_baslik . '</h3>';
		$message .= '<div style="background: #f9fafb; padding: 15px; border-radius: 4px; border-left: 4px solid var(--servis-primary, #19468D);">';
		$message .= '<p style="margin: 0; white-space: pre-wrap;">' . esc_html($data['talep_notu']) . '</p>';
		$message .= '</div>';
	}
	
	$message .= '</div>';
	$message .= '<div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #e5e7eb; text-align: center; color: #6b7280; font-size: 12px;">';
	$message .= '<p style="margin: 0;">' . __('Bu e-posta otomatik olarak gönderilmiştir.', 'servis-yonetimi') . '</p>';
	$message .= '<p style="margin: 5px 0 0 0;">' . sprintf(__('Talep detaylarını görüntülemek için: %s', 'servis-yonetimi'), '<a href="' . admin_url('admin.php?page=servis-talepler') . '" style="color: var(--servis-primary, #19468D);">' . __('Talepler Sayfası', 'servis-yonetimi') . '</a>') . '</p>';
	$message .= '</div>';
	$message .= '</div>';
	$message .= '</body></html>';
	
	// E-posta başlıkları
	$headers = array(
		'Content-Type: text/html; charset=UTF-8',
		'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>'
	);
	
	// Tüm e-posta adreslerine gönder
	foreach ( $valid_emails as $to_email ) {
		wp_mail($to_email, $subject, $message, $headers);
	}
}

// Talep durum değişikliği e-posta gönderme (onaylandı/reddedildi)
function servis_yonetimi_talep_durum_email_gonder($talep, $durum) {
	// Kullanıcı e-posta adresini al
	$user_email = '';
	$user_name = '';
	
	if ( $talep->user_id ) {
		$user = get_userdata($talep->user_id);
		if ( $user ) {
			$user_email = $user->user_email;
			$user_name = $user->display_name;
		}
	} else {
		$user_email = $talep->kullanici_email;
		$user_name = $talep->kullanici_adi;
	}
	
	if ( empty($user_email) || ! is_email($user_email) ) {
		return; // Geçerli e-posta yoksa gönderme
	}
	
	// Durum etiketleri
	$durum_labels = array(
		'onaylandi' => __('Onaylandı', 'servis-yonetimi'),
		'reddedildi' => __('Reddedildi', 'servis-yonetimi'),
	);
	
	$durum_label = $durum_labels[$durum] ?? $durum;
	
	// Talep tipini belirle
	$talep_tipi = '';
	if ( ! empty($talep->eski_servis_id) ) {
		$talep_tipi = 'servis_degisiklik';
	} elseif ( ! empty($talep->talep_notu) && empty($talep->gidis_servis_id) ) {
		$talep_tipi = 'diger';
	} elseif ( $talep->kayit_tipi === 'gunluk' || ! empty($talep->kullanim_baslangic_tarihi) ) {
		$talep_tipi = 'gunluk_servis';
	} elseif ( $talep->kayit_tipi === 'surekli' ) {
		$talep_tipi = 'servis_kayit';
	}
	
	// Talep tipi etiketleri
	$tip_labels = array(
		'servis_kayit' => __('Servis Kayıt Talebi', 'servis-yonetimi'),
		'servis_degisiklik' => __('Servis Değişikliği Talebi', 'servis-yonetimi'),
		'gunluk_servis' => __('Haftalık Servis Değişimi Talebi', 'servis-yonetimi'),
		'diger' => __('İstek/Şikayet/Öneri/Diğer', 'servis-yonetimi'),
	);
	
	$tip_label = $tip_labels[$talep_tipi] ?? $talep->kayit_tipi;
	
	// E-posta konusu
	$subject = sprintf(__('Talebiniz %s', 'servis-yonetimi'), $durum_label) . ' - ' . get_bloginfo('name');
	
	// E-posta içeriği
	$message = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body style="margin: 0; padding: 0; font-family: \'Futura LT W02 Book\', \'Futura PT W02 Book\', \'Futura PT\', \'Futura\', -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif; background: #f3f4f6;">';
	$message .= '<div style="max-width: 600px; margin: 0 auto; background: #ffffff; padding: 0;">';
	
	// Başlık (duruma göre renk)
	$header_color = ($durum === 'onaylandi') ? '#10b981' : '#ef4444';
	$message .= '<div style="background: ' . $header_color . '; padding: 30px 20px; text-align: center;">';
	$message .= '<h1 style="color: #ffffff; margin: 0; font-size: 24px; font-weight: 600;">' . sprintf(__('Talebiniz %s', 'servis-yonetimi'), $durum_label) . '</h1>';
	$message .= '</div>';
	
	$message .= '<div style="padding: 30px 20px;">';
	$message .= '<p style="color: #374151; font-size: 16px; line-height: 1.6; margin: 0 0 20px 0;">';
	$message .= sprintf(__('Sayın %s,', 'servis-yonetimi'), esc_html($user_name));
	$message .= '</p>';
	
	$message .= '<p style="color: #374151; font-size: 16px; line-height: 1.6; margin: 0 0 20px 0;">';
	if ( $durum === 'onaylandi' ) {
		$message .= __('Talebiniz incelendi ve onaylandı. Aşağıda talep detaylarınızı bulabilirsiniz.', 'servis-yonetimi');
	} else {
		$message .= __('Talebiniz incelendi ancak reddedildi. Aşağıda talep detaylarınızı bulabilirsiniz.', 'servis-yonetimi');
	}
	$message .= '</p>';
	
	$message .= '<div style="background: #f9fafb; border-radius: 8px; padding: 20px; margin: 20px 0;">';
	$message .= '<h3 style="color: #374151; margin-top: 0; border-bottom: 2px solid #e5e7eb; padding-bottom: 10px;">' . __('Talep Detayları', 'servis-yonetimi') . '</h3>';
	$message .= '<table style="width: 100%; border-collapse: collapse;">';
	$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280; width: 150px;">' . __('Talep ID:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;">#' . esc_html($talep->id) . '</td></tr>';
	$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280;">' . __('Talep Tipi:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;">' . esc_html($tip_label) . '</td></tr>';
	
	if ( $talep_tipi === 'servis_degisiklik' && ! empty($talep->eski_servis_no) ) {
		$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280;">' . __('Mevcut Servis:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;">' . esc_html($talep->eski_servis_no . ' - ' . $talep->eski_hizmet_bolgesi) . '</td></tr>';
		$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280;">' . __('Yeni Servis:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;">' . esc_html($talep->servis_no . ' - ' . $talep->hizmet_bolgesi) . '</td></tr>';
	} elseif ( ! empty($talep->servis_no) ) {
		$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280;">' . __('Servis:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;">' . esc_html($talep->servis_no . ' - ' . $talep->hizmet_bolgesi) . '</td></tr>';
	}
	
	if ( ! empty($talep->gidis_bindi_durak_adi) ) {
		$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280;">' . __('Durak:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;">' . esc_html($talep->gidis_bindi_durak_adi) . '</td></tr>';
	}
	
	// Tarih bilgisi
	if ( ! empty($talep->kullanim_baslangic_tarihi) && ! empty($talep->kullanim_bitis_tarihi) ) {
		$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280;">' . __('Tarih Aralığı:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;">' . esc_html(date_i18n('d.m.Y', strtotime($talep->kullanim_baslangic_tarihi)) . ' - ' . date_i18n('d.m.Y', strtotime($talep->kullanim_bitis_tarihi))) . '</td></tr>';
	} elseif ( ! empty($talep->kullanim_tarihi) ) {
		$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280;">' . __('Tarih:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;">' . esc_html(date_i18n('d.m.Y', strtotime($talep->kullanim_tarihi))) . '</td></tr>';
	} elseif ( ! empty($talep->created_at) ) {
		$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280;">' . __('Tarih:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;">' . esc_html(date_i18n('d.m.Y', strtotime($talep->created_at))) . '</td></tr>';
	}
	
	if ( ! empty($talep->talep_notu) ) {
		$message .= '<tr><td style="padding: 8px 0; font-weight: 600; color: #6b7280; vertical-align: top;">' . __('Not:', 'servis-yonetimi') . '</td><td style="padding: 8px 0;">' . esc_html($talep->talep_notu) . '</td></tr>';
	}
	
	$message .= '</table>';
	$message .= '</div>';
	
	$message .= '<p style="color: #6b7280; font-size: 14px; line-height: 1.6; margin: 20px 0 0 0;">';
	$message .= __('Sorularınız için lütfen yöneticinizle iletişime geçin.', 'servis-yonetimi');
	$message .= '</p>';
	
	$message .= '</div>';
	$message .= '<div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #e5e7eb; text-align: center; color: #6b7280; font-size: 12px; padding: 20px;">';
	$message .= '<p style="margin: 0;">' . __('Bu e-posta otomatik olarak gönderilmiştir.', 'servis-yonetimi') . '</p>';
	$message .= '</div>';
	$message .= '</div>';
	$message .= '</body></html>';
	
	// E-posta gönder
	$headers = array('Content-Type: text/html; charset=UTF-8');
	wp_mail($user_email, $subject, $message, $headers);
}

// Servise göre yolcuları getir (Accordion için)
add_action('wp_ajax_servis_yolcular_getir', 'servis_yonetimi_ajax_servis_yolcular_getir');
function servis_yonetimi_ajax_servis_yolcular_getir() {
	check_ajax_referer('servis_yonetimi_nonce', 'nonce');
	
	if ( ! servis_yonetimi_current_user_can('edit_servisler') ) {
		wp_send_json_error(array('message' => __('Yetkiniz yok.', 'servis-yonetimi')));
	}
	
	$servis_id = isset($_POST['servis_id']) ? intval($_POST['servis_id']) : 0;
	$yon = isset($_POST['yon']) ? sanitize_text_field($_POST['yon']) : 'her_ikisi'; // gidis, donus, her_ikisi
	
	if ( $servis_id <= 0 ) {
		wp_send_json_error(array('message' => __('Geçersiz servis ID.', 'servis-yonetimi')));
	}
	
	require_once SERVIS_YONETIMI_PATH . 'inc/helpers-yolcu.php';
	require_once SERVIS_YONETIMI_PATH . 'inc/helpers-yolcu-tipi.php';
	
	// Yolcuları getir
	$yolcular = yolcu_get_by_servis($servis_id, $yon);
	
	global $wpdb;
	$table_atamalar = $wpdb->prefix . 'servis_yolcu_servis_atamalari';
	$table_servisler = $wpdb->prefix . 'servisler';
	
	// Yolcu bilgilerini hazırla
	$yolcu_listesi = array();
	foreach ( $yolcular as $y ) {
		$a = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_atamalar} WHERE yolcu_id = %d LIMIT 1", $y->id));
		
		$gidis_servis = null;
		$donus_servis = null;
		
		if ( $a && $a->gidis_servis_id ) {
			$gidis_servis = $wpdb->get_row($wpdb->prepare("SELECT servis_no, hizmet_bolgesi FROM {$table_servisler} WHERE id = %d", $a->gidis_servis_id));
		}
		if ( $a && $a->donus_servis_id ) {
			$donus_servis = $wpdb->get_row($wpdb->prepare("SELECT servis_no, hizmet_bolgesi FROM {$table_servisler} WHERE id = %d", $a->donus_servis_id));
		}
		
		// E-posta bilgisi
		$yolcu_email = '';
		if ( $y->user_id && $y->user_id > 0 ) {
			$user = get_userdata($y->user_id);
			if ( $user && ! empty($user->user_email) ) {
				$yolcu_email = $user->user_email;
			}
		}
		
		// Yolcu tipi
		$yolcu_tipi_adi = '';
		if ( $y->yolcu_tipi_id ) {
			$yolcu_tipi = yolcu_tipi_get_by_id($y->yolcu_tipi_id);
			if ( $yolcu_tipi ) {
				$yolcu_tipi_adi = $yolcu_tipi->adi;
			}
		}
		
		$yolcu_listesi[] = array(
			'id' => $y->id,
			'adi_soyadi' => $y->adi_soyadi,
			'iletisim' => $y->iletisim,
			'email' => $yolcu_email,
			'gidis_servis_no' => $gidis_servis ? $gidis_servis->servis_no : '',
			'donus_servis_no' => $donus_servis ? $donus_servis->servis_no : '',
			'bindi_nokta' => $a && $a->bindi_nokta ? $a->bindi_nokta : '',
			'indi_nokta' => $a && $a->indi_nokta ? $a->indi_nokta : '',
			'atama_notlar' => $a && $a->notlar ? $a->notlar : '',
			'yolcu_tipi' => $yolcu_tipi_adi,
		);
	}
	
	wp_send_json_success(array('yolcular' => $yolcu_listesi));
}

