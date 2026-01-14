<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Yolcu yardımcı fonksiyonlar
 */

/**
 * Tüm yolcuları getir
 */
function yolcu_get_all($args = array()) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_yolcular';
	
	// Tablo yoksa oluştur
	$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table}'") === $table;
	if ( ! $table_exists ) {
		require_once SERVIS_YONETIMI_PATH . 'inc/db.php';
		servis_yonetimi_create_tables();
	}
	
	$where = array('1=1');
	$where_values = array();
	
	if ( isset($args['user_id']) && $args['user_id'] ) {
		$where[] = 'user_id = %d';
		$where_values[] = intval($args['user_id']);
	}
	
	if ( isset($args['yolcu_tipi_id']) && $args['yolcu_tipi_id'] ) {
		if ( $args['yolcu_tipi_id'] === 'belirsiz' ) {
			// Belirsiz: yolcu_tipi_id NULL veya 0 olanlar
			$where[] = '(yolcu_tipi_id IS NULL OR yolcu_tipi_id = 0)';
		} else {
			$where[] = 'yolcu_tipi_id = %d';
			$where_values[] = intval($args['yolcu_tipi_id']);
		}
	}
	
	if ( isset($args['search']) && $args['search'] ) {
		$where[] = '(adi_soyadi LIKE %s OR sirket LIKE %s OR iletisim LIKE %s)';
		$search_term = '%' . $wpdb->esc_like($args['search']) . '%';
		$where_values[] = $search_term;
		$where_values[] = $search_term;
		$where_values[] = $search_term;
	}
	
	$where_sql = implode(' AND ', $where);
	$sql = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY adi_soyadi ASC";
	
	if ( ! empty($where_values) ) {
		$sql = $wpdb->prepare($sql, $where_values);
	}
	
	return $wpdb->get_results($sql);
}

/**
 * Yolcu getir
 */
function yolcu_get_by_id($id) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_yolcular';
	
	return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id));
}

/**
 * Yolcu ekle
 * LDAP senaryosu: Eğer user_id varsa ve aynı e-posta ile user_id NULL olan bir yolcu kaydı varsa,
 * o yolcu kaydını güncelle (eski bilgileri koru)
 */
function yolcu_add($data) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_yolcular';
	
	// LDAP senaryosu: Eğer user_id varsa ve aynı e-posta ile user_id NULL olan bir yolcu kaydı varsa, o kaydı güncelle
	if ( ! empty($data['user_id']) && ! empty($data['email']) && is_email($data['email']) ) {
		$user = get_user_by('id', intval($data['user_id']));
		if ( $user && strtolower($user->user_email) === strtolower($data['email']) ) {
			// Aynı e-posta ile user_id NULL olan yolcu kaydını bul
			$existing_yolcu = $wpdb->get_row($wpdb->prepare(
				"SELECT * FROM {$table} WHERE user_id IS NULL AND adi_soyadi = %s LIMIT 1",
				sanitize_text_field($data['adi_soyadi'] ?? '')
			));
			
			if ( $existing_yolcu ) {
				// Mevcut yolcu kaydını güncelle (eski bilgileri koru, sadece user_id'yi ekle)
				$update_data = array(
					'user_id' => intval($data['user_id']),
				);
				
				// Boş alanları mevcut değerlerle doldur
				if ( empty($data['sirket']) && ! empty($existing_yolcu->sirket) ) {
					$update_data['sirket'] = $existing_yolcu->sirket;
				}
				if ( empty($data['departman']) && ! empty($existing_yolcu->departman) ) {
					$update_data['departman'] = $existing_yolcu->departman;
				}
				if ( empty($data['bolum']) && ! empty($existing_yolcu->bolum) ) {
					$update_data['bolum'] = $existing_yolcu->bolum;
				}
				if ( empty($data['gorev']) && ! empty($existing_yolcu->gorev) ) {
					$update_data['gorev'] = $existing_yolcu->gorev;
				}
				if ( empty($data['unvan']) && ! empty($existing_yolcu->unvan) ) {
					$update_data['unvan'] = $existing_yolcu->unvan;
				}
				if ( empty($data['adres']) && ! empty($existing_yolcu->adres) ) {
					$update_data['adres'] = $existing_yolcu->adres;
				}
				if ( empty($data['adres_lat']) && ! empty($existing_yolcu->adres_lat) ) {
					$update_data['adres_lat'] = $existing_yolcu->adres_lat;
				}
				if ( empty($data['adres_lng']) && ! empty($existing_yolcu->adres_lng) ) {
					$update_data['adres_lng'] = $existing_yolcu->adres_lng;
				}
				if ( empty($data['iletisim']) && ! empty($existing_yolcu->iletisim) ) {
					$update_data['iletisim'] = $existing_yolcu->iletisim;
				}
				
				// Yeni verilerle birleştir
				$final_data = array_merge(array(
					'user_id' => intval($data['user_id']),
					'sirket' => sanitize_text_field($data['sirket'] ?? $existing_yolcu->sirket ?? ''),
					'adi_soyadi' => sanitize_text_field($data['adi_soyadi'] ?? $existing_yolcu->adi_soyadi ?? ''),
					'ise_giris_tarihi' => ! empty($data['ise_giris_tarihi']) ? sanitize_text_field($data['ise_giris_tarihi']) : ($existing_yolcu->ise_giris_tarihi ?? null),
					'departman' => sanitize_text_field($data['departman'] ?? $existing_yolcu->departman ?? ''),
					'bolum' => sanitize_text_field($data['bolum'] ?? $existing_yolcu->bolum ?? ''),
					'gorev' => sanitize_text_field($data['gorev'] ?? $existing_yolcu->gorev ?? ''),
					'unvan' => sanitize_text_field($data['unvan'] ?? $existing_yolcu->unvan ?? ''),
					'adres' => sanitize_textarea_field($data['adres'] ?? $existing_yolcu->adres ?? ''),
					'adres_lat' => ! empty($data['adres_lat']) ? floatval($data['adres_lat']) : ($existing_yolcu->adres_lat ?? null),
					'adres_lng' => ! empty($data['adres_lng']) ? floatval($data['adres_lng']) : ($existing_yolcu->adres_lng ?? null),
					'iletisim' => sanitize_text_field($data['iletisim'] ?? $existing_yolcu->iletisim ?? ''),
					'yolcu_tipi_id' => ! empty($data['yolcu_tipi_id']) ? intval($data['yolcu_tipi_id']) : ($existing_yolcu->yolcu_tipi_id ?? null),
					'notlar' => sanitize_textarea_field($data['notlar'] ?? $existing_yolcu->notlar ?? ''),
				), $update_data);
				
				$format = array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%f', '%f', '%s', '%d', '%s');
				$result = $wpdb->update($table, $final_data, array('id' => intval($existing_yolcu->id)), $format, array('%d'));
				
				return $result !== false ? intval($existing_yolcu->id) : false;
			}
		}
	}
	
	$insert_data = array(
		'user_id' => ! empty($data['user_id']) ? intval($data['user_id']) : null,
		'sirket' => sanitize_text_field($data['sirket'] ?? ''),
		'adi_soyadi' => sanitize_text_field($data['adi_soyadi'] ?? ''),
		'ise_giris_tarihi' => ! empty($data['ise_giris_tarihi']) ? sanitize_text_field($data['ise_giris_tarihi']) : null,
		'departman' => sanitize_text_field($data['departman'] ?? ''),
		'bolum' => sanitize_text_field($data['bolum'] ?? ''),
		'gorev' => sanitize_text_field($data['gorev'] ?? ''),
		'unvan' => sanitize_text_field($data['unvan'] ?? ''),
		'adres' => sanitize_textarea_field($data['adres'] ?? ''),
		'adres_lat' => ! empty($data['adres_lat']) ? floatval($data['adres_lat']) : null,
		'adres_lng' => ! empty($data['adres_lng']) ? floatval($data['adres_lng']) : null,
		'iletisim' => sanitize_text_field($data['iletisim'] ?? ''),
		'yolcu_tipi_id' => ! empty($data['yolcu_tipi_id']) ? intval($data['yolcu_tipi_id']) : null,
		'notlar' => sanitize_textarea_field($data['notlar'] ?? ''),
	);
	
	$format = array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%f', '%f', '%s', '%d', '%s');
	
	$result = $wpdb->insert($table, $insert_data, $format);
	
	return $result !== false ? $wpdb->insert_id : false;
}

/**
 * Yolcu güncelle
 */
function yolcu_update($id, $data) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_yolcular';
	
	$update_data = array(
		'user_id' => ! empty($data['user_id']) ? intval($data['user_id']) : null,
		'sirket' => sanitize_text_field($data['sirket'] ?? ''),
		'adi_soyadi' => sanitize_text_field($data['adi_soyadi'] ?? ''),
		'ise_giris_tarihi' => ! empty($data['ise_giris_tarihi']) ? sanitize_text_field($data['ise_giris_tarihi']) : null,
		'departman' => sanitize_text_field($data['departman'] ?? ''),
		'bolum' => sanitize_text_field($data['bolum'] ?? ''),
		'gorev' => sanitize_text_field($data['gorev'] ?? ''),
		'unvan' => sanitize_text_field($data['unvan'] ?? ''),
		'adres' => sanitize_textarea_field($data['adres'] ?? ''),
		'adres_lat' => ! empty($data['adres_lat']) ? floatval($data['adres_lat']) : null,
		'adres_lng' => ! empty($data['adres_lng']) ? floatval($data['adres_lng']) : null,
		'iletisim' => sanitize_text_field($data['iletisim'] ?? ''),
		'yolcu_tipi_id' => ! empty($data['yolcu_tipi_id']) ? intval($data['yolcu_tipi_id']) : null,
		'notlar' => sanitize_textarea_field($data['notlar'] ?? ''),
	);
	
	$format = array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%f', '%f', '%s', '%d', '%s');
	
	$result = $wpdb->update($table, $update_data, array('id' => intval($id)), $format, array('%d'));
	
	return $result !== false;
}

/**
 * Yolcu sil
 * LDAP senaryosu: Eğer user_id varsa, yolcu kaydını silmek yerine user_id'yi NULL yap
 * Böylece LDAP'tan tekrar gelen user için eski yolcu bilgileri korunur
 */
function yolcu_delete($id) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_yolcular';
	$table_atamalar = $wpdb->prefix . 'servis_yolcu_servis_atamalari';
	
	// Yolcu bilgisini al (user_id için)
	$yolcu = $wpdb->get_row($wpdb->prepare("SELECT user_id FROM {$table} WHERE id = %d", intval($id)));
	
	// Önce atamaları sil (gidiş ve dönüş servis atamalarının her ikisini de sil)
	$wpdb->delete($table_atamalar, array('yolcu_id' => intval($id)), array('%d'));
	
	// Eğer yolcunun user_id'si varsa, user bilgilerini korumak için yolcu kaydını silmek yerine user_id'yi NULL yap
	// Böylece LDAP'tan tekrar gelen user için eski yolcu bilgileri korunur
	if ( $yolcu && $yolcu->user_id ) {
		// user_id'yi NULL yap, yolcu kaydını koru (LDAP'tan tekrar gelen user için bilgiler korunsun)
		$result = $wpdb->update(
			$table,
			array('user_id' => null),
			array('id' => intval($id)),
			array('%d'),
			array('%d')
		);
		
		// servis_kullanicilar tablosundaki kayıtları sil (ama user_id WordPress'te kalacak)
		$table_kullanicilar = $wpdb->prefix . 'servis_kullanicilar';
		$wpdb->delete($table_kullanicilar, array('user_id' => intval($yolcu->user_id)), array('%d'));
		
		// Cache temizle
		if ( function_exists('wp_cache_delete') ) {
			wp_cache_delete('servis_user_info_v2_' . $yolcu->user_id);
		}
		
		return $result !== false;
	} else {
		// user_id yoksa, yolcu kaydını tamamen sil
		$result = $wpdb->delete($table, array('id' => intval($id)), array('%d'));
		
		return $result !== false;
	}
}

/**
 * Yolcu sayısını getir
 */
function yolcu_get_count($args = array()) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_yolcular';
	
	$where = array('1=1');
	$where_values = array();
	
	if ( isset($args['user_id']) && $args['user_id'] ) {
		$where[] = 'user_id = %d';
		$where_values[] = intval($args['user_id']);
	}
	
	if ( isset($args['yolcu_tipi_id']) && $args['yolcu_tipi_id'] ) {
		$where[] = 'yolcu_tipi_id = %d';
		$where_values[] = intval($args['yolcu_tipi_id']);
	}
	
	$where_sql = implode(' AND ', $where);
	$sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";
	
	if ( ! empty($where_values) ) {
		$sql = $wpdb->prepare($sql, $where_values);
	}
	
	return (int) $wpdb->get_var($sql);
}

/**
 * Servise atanan yolcuları getir
 */
function yolcu_get_by_servis($servis_id, $yon = 'her_ikisi') {
	global $wpdb;
	$table_atamalar = $wpdb->prefix . 'servis_yolcu_servis_atamalari';
	$table_yolcular = $wpdb->prefix . 'servis_yolcular';
	
	$where = array();
	$where_values = array();
	
	if ( $yon === 'gidis' || $yon === 'her_ikisi' ) {
		$where[] = 'gidis_servis_id = %d';
		$where_values[] = intval($servis_id);
	}
	
	if ( $yon === 'donus' || $yon === 'her_ikisi' ) {
		if ( ! empty($where) ) {
			$where[] = 'OR donus_servis_id = %d';
		} else {
			$where[] = 'donus_servis_id = %d';
		}
		$where_values[] = intval($servis_id);
	}
	
	$where_sql = '(' . implode(' ', $where) . ')';
	$sql = "SELECT y.*, a.gidis_servis_id, a.donus_servis_id, a.indi_nokta, a.bindi_nokta, a.notlar as atama_notlar
			FROM {$table_yolcular} y
			INNER JOIN {$table_atamalar} a ON y.id = a.yolcu_id
			WHERE {$where_sql}
			ORDER BY y.adi_soyadi ASC";
	
	$sql = $wpdb->prepare($sql, $where_values);
	
	return $wpdb->get_results($sql);
}

/**
 * Yolcu-servis ataması ekle/güncelle
 */
function yolcu_servis_atama_save($yolcu_id, $gidis_servis_id, $donus_servis_id, $indi_nokta = '', $bindi_nokta = '', $notlar = '') {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_yolcu_servis_atamalari';
	
	// Mevcut atama var mı kontrol et - sadece yolcu_id'ye göre (her yolcunun sadece bir atama kaydı olmalı)
	$existing = $wpdb->get_row($wpdb->prepare(
		"SELECT * FROM {$table} WHERE yolcu_id = %d LIMIT 1",
		$yolcu_id
	));
	
	// Eğer birden fazla kayıt varsa (eski bug nedeniyle), tüm eski kayıtları sil
	$all_existing = $wpdb->get_results($wpdb->prepare(
		"SELECT id FROM {$table} WHERE yolcu_id = %d",
		$yolcu_id
	));
	
	if ( count($all_existing) > 1 ) {
		// Tüm eski kayıtları sil
		$wpdb->delete($table, array('yolcu_id' => intval($yolcu_id)), array('%d'));
		$existing = null; // Yeni kayıt oluşturulacak
	}
	
	$data = array(
		'yolcu_id' => intval($yolcu_id),
		'gidis_servis_id' => ! empty($gidis_servis_id) ? intval($gidis_servis_id) : null,
		'donus_servis_id' => ! empty($donus_servis_id) ? intval($donus_servis_id) : null,
		'indi_nokta' => sanitize_text_field($indi_nokta),
		'bindi_nokta' => sanitize_text_field($bindi_nokta),
		'notlar' => sanitize_textarea_field($notlar),
	);
	
	$format = array('%d', '%d', '%d', '%s', '%s', '%s');
	
	if ( $existing ) {
		// Güncelle - updated_at alanını manuel olarak güncelle (MySQL'in ON UPDATE CURRENT_TIMESTAMP'i bazen çalışmayabilir)
		$data['updated_at'] = current_time('mysql');
		$format[] = '%s';
		$result = $wpdb->update($table, $data, array('id' => $existing->id), $format, array('%d'));
		
		// Yolcu bilgisini al (user_id için)
		$yolcu = $wpdb->get_row($wpdb->prepare("SELECT user_id FROM {$wpdb->prefix}servis_yolcular WHERE id = %d", intval($yolcu_id)));
		
		// servis_kullanicilar tablosunu da güncelle (profil sayfası için)
		if ( $result !== false && $yolcu && $yolcu->user_id ) {
			$table_kullanicilar = $wpdb->prefix . 'servis_kullanicilar';
			// Mevcut kaydı bul
			$kullanici_kayit = $wpdb->get_row($wpdb->prepare(
				"SELECT * FROM {$table_kullanicilar} WHERE user_id = %d AND kayit_tipi = 'surekli' AND talep_durumu = 'onaylandi' ORDER BY created_at DESC LIMIT 1",
				$yolcu->user_id
			));
			
			if ( $kullanici_kayit ) {
				// Güncelle
				$wpdb->update(
					$table_kullanicilar,
					array(
						'gidis_servis_id' => ! empty($gidis_servis_id) ? intval($gidis_servis_id) : null,
						'donus_servis_id' => ! empty($donus_servis_id) ? intval($donus_servis_id) : null,
						'updated_at' => current_time('mysql')
					),
					array('id' => $kullanici_kayit->id),
					array('%d', '%d', '%s'),
					array('%d')
				);
			} else {
				// Yeni kayıt oluştur
				$wpdb->insert(
					$table_kullanicilar,
					array(
						'user_id' => $yolcu->user_id,
						'gidis_servis_id' => ! empty($gidis_servis_id) ? intval($gidis_servis_id) : null,
						'donus_servis_id' => ! empty($donus_servis_id) ? intval($donus_servis_id) : null,
						'kayit_tipi' => 'surekli',
						'talep_durumu' => 'onaylandi',
						'created_at' => current_time('mysql'),
						'updated_at' => current_time('mysql')
					),
					array('%d', '%d', '%d', '%s', '%s', '%s', '%s')
				);
			}
			
			// Cache temizle
			if ( function_exists('wp_cache_delete') ) {
				wp_cache_delete('servis_user_info_v2_' . $yolcu->user_id);
			}
		}
		
		return $result !== false ? $existing->id : false;
	} else {
		// Ekle
		$result = $wpdb->insert($table, $data, $format);
		
		// Yolcu bilgisini al (user_id için)
		if ( $result !== false ) {
			$yolcu = $wpdb->get_row($wpdb->prepare("SELECT user_id FROM {$wpdb->prefix}servis_yolcular WHERE id = %d", intval($yolcu_id)));
			
			// servis_kullanicilar tablosunu da güncelle (profil sayfası için)
			if ( $yolcu && $yolcu->user_id ) {
				$table_kullanicilar = $wpdb->prefix . 'servis_kullanicilar';
				// Mevcut kaydı bul
				$kullanici_kayit = $wpdb->get_row($wpdb->prepare(
					"SELECT * FROM {$table_kullanicilar} WHERE user_id = %d AND kayit_tipi = 'surekli' AND talep_durumu = 'onaylandi' ORDER BY created_at DESC LIMIT 1",
					$yolcu->user_id
				));
				
				if ( $kullanici_kayit ) {
					// Güncelle
					$wpdb->update(
						$table_kullanicilar,
						array(
							'gidis_servis_id' => ! empty($gidis_servis_id) ? intval($gidis_servis_id) : null,
							'donus_servis_id' => ! empty($donus_servis_id) ? intval($donus_servis_id) : null,
							'updated_at' => current_time('mysql')
						),
						array('id' => $kullanici_kayit->id),
						array('%d', '%d', '%s'),
						array('%d')
					);
				} else {
					// Yeni kayıt oluştur
					$wpdb->insert(
						$table_kullanicilar,
						array(
							'user_id' => $yolcu->user_id,
							'gidis_servis_id' => ! empty($gidis_servis_id) ? intval($gidis_servis_id) : null,
							'donus_servis_id' => ! empty($donus_servis_id) ? intval($donus_servis_id) : null,
							'kayit_tipi' => 'surekli',
							'talep_durumu' => 'onaylandi',
							'created_at' => current_time('mysql'),
							'updated_at' => current_time('mysql')
						),
						array('%d', '%d', '%d', '%s', '%s', '%s', '%s')
					);
				}
				
				// Cache temizle
				if ( function_exists('wp_cache_delete') ) {
					wp_cache_delete('servis_user_info_v2_' . $yolcu->user_id);
				}
			}
		}
		
		return $result !== false ? $wpdb->insert_id : false;
	}
}

/**
 * Yolcu-servis ataması sil
 */
function yolcu_servis_atama_delete($atama_id) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_yolcu_servis_atamalari';
	
	$result = $wpdb->delete($table, array('id' => intval($atama_id)), array('%d'));
	
	return $result !== false;
}

/**
 * Servise atanan yolcu sayısını getir (gidiş/dönüş ayrı, yolcu tiplerine göre)
 */
function servis_get_yolcu_sayilari_detay($servis_id) {
	global $wpdb;
	$table_yolcular = $wpdb->prefix . 'servis_yolcular';
	$table_atamalar = $wpdb->prefix . 'servis_yolcu_servis_atamalari';
	$table_yolcu_tipleri = $wpdb->prefix . 'servis_yolcu_tipleri';
	
	// Gidiş yolcuları (yolcu tiplerine göre)
	$gidis_yolcular = $wpdb->get_results($wpdb->prepare(
		"SELECT y.yolcu_tipi_id, yt.adi as yolcu_tipi_adi, COUNT(*) as sayi
		FROM {$table_yolcular} y
		INNER JOIN {$table_atamalar} a ON y.id = a.yolcu_id
		LEFT JOIN {$table_yolcu_tipleri} yt ON y.yolcu_tipi_id = yt.id
		WHERE a.gidis_servis_id = %d
		GROUP BY y.yolcu_tipi_id, yt.adi
		ORDER BY yt.adi ASC",
		$servis_id
	));
	
	// Dönüş yolcuları (yolcu tiplerine göre)
	$donus_yolcular = $wpdb->get_results($wpdb->prepare(
		"SELECT y.yolcu_tipi_id, yt.adi as yolcu_tipi_adi, COUNT(*) as sayi
		FROM {$table_yolcular} y
		INNER JOIN {$table_atamalar} a ON y.id = a.yolcu_id
		LEFT JOIN {$table_yolcu_tipleri} yt ON y.yolcu_tipi_id = yt.id
		WHERE a.donus_servis_id = %d
		GROUP BY y.yolcu_tipi_id, yt.adi
		ORDER BY yt.adi ASC",
		$servis_id
	));
	
	$gidis_toplam = 0;
	$gidis_tipleri = array();
	foreach ( $gidis_yolcular as $yolcu ) {
		$gidis_toplam += intval($yolcu->sayi);
		$tip_adi = $yolcu->yolcu_tipi_adi ? $yolcu->yolcu_tipi_adi : __('Belirsiz', 'servis-yonetimi');
		$gidis_tipleri[] = array(
			'adi' => $tip_adi,
			'sayi' => intval($yolcu->sayi)
		);
	}
	
	$donus_toplam = 0;
	$donus_tipleri = array();
	foreach ( $donus_yolcular as $yolcu ) {
		$donus_toplam += intval($yolcu->sayi);
		$tip_adi = $yolcu->yolcu_tipi_adi ? $yolcu->yolcu_tipi_adi : __('Belirsiz', 'servis-yonetimi');
		$donus_tipleri[] = array(
			'adi' => $tip_adi,
			'sayi' => intval($yolcu->sayi)
		);
	}
	
	return array(
		'gidis' => array(
			'toplam' => $gidis_toplam,
			'tipleri' => $gidis_tipleri
		),
		'donus' => array(
			'toplam' => $donus_toplam,
			'tipleri' => $donus_tipleri
		)
	);
}

