<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Yardımcı fonksiyonlar
 */

/**
 * Servis bilgilerini getir
 */
function servis_get_by_id($id) {
	global $wpdb;
	$table = $wpdb->prefix . 'servisler';
	return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id));
}

/**
 * Servis numarasına göre getir
 */
function servis_get_by_no($servis_no) {
	global $wpdb;
	$table = $wpdb->prefix . 'servisler';
	return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE servis_no = %s", $servis_no));
}

/**
 * Tüm servisleri getir
 */
function servis_get_all($durum = null, $args = array()) {
	global $wpdb;
	$table = $wpdb->prefix . 'servisler';
	
	$where = array('1=1');
	$where_values = array();
	
	if ( $durum ) {
		$where[] = 'durum = %s';
		$where_values[] = $durum;
	}
	
	if ( ! empty($args['hizmet_bolgesi']) ) {
		$where[] = 'hizmet_bolgesi = %s';
		$where_values[] = $args['hizmet_bolgesi'];
	}
	
	if ( ! empty($args['lokasyon']) ) {
		$where[] = 'lokasyon = %s';
		$where_values[] = $args['lokasyon'];
	}
	
	if ( ! empty($args['search']) ) {
		$where[] = '(servis_no LIKE %s OR hizmet_bolgesi LIKE %s OR lokasyon LIKE %s OR semt LIKE %s OR anahtar_kelimeler LIKE %s)';
		$search_term = '%' . $wpdb->esc_like($args['search']) . '%';
		$where_values[] = $search_term;
		$where_values[] = $search_term;
		$where_values[] = $search_term;
		$where_values[] = $search_term;
		$where_values[] = $search_term;
	}
	
	if ( ! empty($args['il_id']) ) {
		$where[] = 'il_id = %d';
		$where_values[] = intval($args['il_id']);
	}
	
	if ( ! empty($args['ilce_id']) ) {
		$where[] = 'ilce_id = %d';
		$where_values[] = intval($args['ilce_id']);
	}
	
	if ( ! empty($args['semt_id']) ) {
		$where[] = 'semt_id = %d';
		$where_values[] = intval($args['semt_id']);
	}
	
	$where_sql = implode(' AND ', $where);
	// Hizmet bölgesine göre gruplayıp, her grup içinde servis no'ya göre sırala
	$order_by = ! empty($args['orderby']) ? sanitize_sql_orderby($args['orderby']) : 'hizmet_bolgesi ASC, servis_no ASC';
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
 * Servis sayısını getir
 */
function servis_get_count($durum = null, $args = array()) {
	global $wpdb;
	$table = $wpdb->prefix . 'servisler';
	
	$where = array('1=1');
	$where_values = array();
	
	if ( $durum ) {
		$where[] = 'durum = %s';
		$where_values[] = $durum;
	}
	
	if ( ! empty($args['hizmet_bolgesi']) ) {
		$where[] = 'hizmet_bolgesi = %s';
		$where_values[] = $args['hizmet_bolgesi'];
	}
	
	if ( ! empty($args['search']) ) {
		$where[] = '(servis_no LIKE %s OR hizmet_bolgesi LIKE %s OR lokasyon LIKE %s)';
		$search_term = '%' . $wpdb->esc_like($args['search']) . '%';
		$where_values[] = $search_term;
		$where_values[] = $search_term;
		$where_values[] = $search_term;
	}
	
	$where_sql = implode(' AND ', $where);
	$sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";
	
	if ( ! empty($where_values) ) {
		$sql = $wpdb->prepare($sql, $where_values);
	}
	
	return (int) $wpdb->get_var($sql);
}

/**
 * Kullanıcının servis kaydını getir (gidiş/dönüş desteği)
 */
function servis_get_user_kayit($user_id, $kayit_tipi = 'surekli') {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_kullanicilar';
	return $wpdb->get_row($wpdb->prepare(
		"SELECT sk.*, 
			s1.servis_no as gidis_servis_no, s1.hizmet_bolgesi as gidis_hizmet_bolgesi,
			s2.servis_no as donus_servis_no, s2.hizmet_bolgesi as donus_hizmet_bolgesi
		 FROM {$table} sk 
		 LEFT JOIN {$wpdb->prefix}servisler s1 ON sk.gidis_servis_id = s1.id
		 LEFT JOIN {$wpdb->prefix}servisler s2 ON sk.donus_servis_id = s2.id
		 WHERE sk.user_id = %d AND sk.kayit_tipi = %s AND sk.talep_durumu = 'onaylandi' 
		 ORDER BY sk.created_at DESC
		 LIMIT 1",
		$user_id,
		$kayit_tipi
	));
}

/**
 * Kullanıcının atanmış servis bilgisini getir (kayıtlar tablosu öncelikli).
 *
 * Öncelik sırası:
 * 1) Onaylanmış ve sürekli kayıt (servis_kullanicilar)
 * 2) Yolcu tablosu + yolcu-servis atamaları
 *
 * @param int $user_id
 * @return array|null
 */
function servis_get_kullanici_servis_detayi($user_id) {
	$user_id = intval($user_id);
	if ( $user_id <= 0 ) {
		return null;
	}

	global $wpdb;
	$table_atamalar = $wpdb->prefix . 'servis_yolcu_servis_atamalari';
	$table_yolcular = $wpdb->prefix . 'servis_yolcular';

	// Son yolcu-servis atamasını kullanıcı ID üzerinden getir
	$latest_atama = $wpdb->get_row($wpdb->prepare(
		"SELECT a.*, y.id as yolcu_id, y.adi_soyadi, y.sirket 
		 FROM {$table_atamalar} a
		 INNER JOIN {$table_yolcular} y ON a.yolcu_id = y.id
		 WHERE y.user_id = %d
		 ORDER BY a.updated_at DESC, a.created_at DESC
		 LIMIT 1",
		$user_id
	));

	// 1) Onaylanmış sürekli kayıt (servis_kullanicilar)
	$kayit = servis_get_user_kayit($user_id, 'surekli');
	if ( $kayit ) {
		return array(
			'kaynak'        => 'kullanicilar',
			'kayit'         => $kayit,
			'atama'         => $latest_atama ?: null,
			'gidis_servis'  => $kayit->gidis_servis_id ? servis_get_by_id($kayit->gidis_servis_id) : null,
			'donus_servis'  => $kayit->donus_servis_id ? servis_get_by_id($kayit->donus_servis_id) : null,
		);
	}

	// 2) Yolcu tablosu + servis atamaları (user_id eşleşmesi)
	if ( function_exists('yolcu_get_all') && $latest_atama ) {
		$yolcu = (object) array(
			'id'         => $latest_atama->yolcu_id ?? 0,
			'adi_soyadi' => $latest_atama->adi_soyadi ?? '',
			'sirket'     => $latest_atama->sirket ?? '',
			'user_id'    => $user_id,
		);

		return array(
			'kaynak'        => 'yolcu_atama',
			'kayit'         => $latest_atama,
			'atama'         => $latest_atama,
			'yolcu'         => $yolcu,
			'gidis_servis'  => $latest_atama->gidis_servis_id ? servis_get_by_id($latest_atama->gidis_servis_id) : null,
			'donus_servis'  => $latest_atama->donus_servis_id ? servis_get_by_id($latest_atama->donus_servis_id) : null,
		);
	}

	return null;
}

/**
 * Güzergah duraklarını getir (metro tarzı numaralandırma)
 */
function servis_get_duraklari($servis_id, $yon = 'her_ikisi') {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_guzergah_noktalari';
	
	$where = $wpdb->prepare("servis_id = %d", $servis_id);
	if ( $yon !== 'her_ikisi' ) {
		$where .= $wpdb->prepare(" AND (yon = %s OR yon = 'her_ikisi')", $yon);
	}
	
	return $wpdb->get_results(
		"SELECT * FROM {$table} WHERE {$where} ORDER BY nokta_no ASC"
	);
}

/**
 * Günlük yolcu sayısını getir
 */
function servis_get_gunluk_yolcu_sayisi($servis_id, $tarih) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_kullanicilar';
	
	return (int) $wpdb->get_var($wpdb->prepare(
		"SELECT COUNT(*) FROM {$table} 
		 WHERE servis_id = %d 
		 AND kullanim_tarihi = %s 
		 AND talep_durumu IN ('onaylandi', 'beklemede')",
		$servis_id,
		$tarih
	));
}

/**
 * Servise atanmış kullanıcı sayısını getir (servis yolcu listesinden)
 */
function servis_get_yolcu_sayisi($servis_id) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_kullanicilar';
	
	// Gidiş veya dönüş servisi olarak atanmış kullanıcıları say
	// Sadece onaylanmış ve sürekli kayıtları say
	return (int) $wpdb->get_var($wpdb->prepare(
		"SELECT COUNT(DISTINCT user_id) FROM {$table} 
		 WHERE (gidis_servis_id = %d OR donus_servis_id = %d)
		 AND talep_durumu = 'onaylandi'
		 AND kayit_tipi = 'surekli'",
		$servis_id,
		$servis_id
	));
}

/**
 * Servis kapasitesi kontrolü
 */
function servis_kapasite_kontrol($servis_id, $tarih = null) {
	$servis = servis_get_by_id($servis_id);
	if ( ! $servis ) {
		return false;
	}
	
	if ( $tarih ) {
		// Günlük kullanım için
		$mevcut = servis_get_gunluk_yolcu_sayisi($servis_id, $tarih);
	} else {
		// Sürekli kullanım için - servis yolcu listesinden say
		$mevcut = servis_get_yolcu_sayisi($servis_id);
	}
	
	// Araç kapasitesini araç tablosundan al
	$kapasite = 0;
	if ( $servis->arac_id ) {
		$kapasite = arac_get_toplam_kapasite($servis->arac_id);
	}
	
	return array(
		'kapasite' => $kapasite,
		'mevcut' => $mevcut,
		'bos' => max(0, $kapasite - $mevcut),
		'dolu' => $kapasite > 0 && $mevcut >= $kapasite,
	);
}

/**
 * Hizmet bölgelerini getir
 */
function servis_get_hizmet_bolgeleri() {
	global $wpdb;
	$table = $wpdb->prefix . 'servisler';
	
	return $wpdb->get_col(
		"SELECT DISTINCT hizmet_bolgesi FROM {$table} WHERE hizmet_bolgesi != '' ORDER BY hizmet_bolgesi ASC"
	);
}

/**
 * Lokasyonları getir
 */
function servis_get_lokasyonlar() {
	global $wpdb;
	$table = $wpdb->prefix . 'servisler';
	
	return $wpdb->get_col(
		"SELECT DISTINCT lokasyon FROM {$table} WHERE lokasyon != '' ORDER BY lokasyon ASC"
	);
}

/**
 * Kullanıcının servise atanıp atanmadığını kontrol et
 */
function servis_kullanici_atanmis_mi($user_id, $servis_id) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_kullanicilar';
	
	$result = $wpdb->get_var($wpdb->prepare(
		"SELECT COUNT(*) FROM {$table} 
		 WHERE user_id = %d 
		 AND (gidis_servis_id = %d OR donus_servis_id = %d)
		 AND talep_durumu = 'onaylandi'
		 AND kayit_tipi = 'surekli'",
		$user_id,
		$servis_id,
		$servis_id
	));
	
	return (int) $result > 0;
}

/**
 * Kullanıcının bu ay için değerlendirme yapıp yapmadığını kontrol et
 *
 * Yeni kural:
 * - Aynı ay içinde, aynı servis için ama farklı gidiş/dönüş araç veya sürücü varsa tekrar oylama yapılabilsin.
 * - Hem gidiş hem dönüş araç/sürücü kombinasyonu kontrol edilir.
 */
function servis_kullanici_aylik_degerlendirme_yapti_mi($user_id, $servis_id, $oylama_ayi = null) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_degerlendirmeler';

	if ( ! $oylama_ayi ) {
		$oylama_ayi = date('Y-m'); // YYYY-MM
	}

	// Servisin GÜNCEL gidiş ve dönüş araç/sürücü bilgilerini al
	$current_gidis_arac_id = null;
	$current_gidis_surucu_id = null;
	$current_donus_arac_id = null;
	$current_donus_surucu_id = null;

	if ( function_exists('servis_get_by_id') ) {
		$current_servis = servis_get_by_id($servis_id);

		if ( $current_servis ) {
			// Gidiş
			if ( ! empty($current_servis->gidis_arac_id) ) {
				$current_gidis_arac_id = (int) $current_servis->gidis_arac_id;
			} elseif ( ! empty($current_servis->arac_id) ) {
				$current_gidis_arac_id = (int) $current_servis->arac_id;
			}

			if ( ! empty($current_servis->gidis_surucu_id) ) {
				$current_gidis_surucu_id = (int) $current_servis->gidis_surucu_id;
			} elseif ( ! empty($current_servis->surucu_id) ) {
				$current_gidis_surucu_id = (int) $current_servis->surucu_id;
			}
			
			// Dönüş
			if ( ! empty($current_servis->donus_arac_id) ) {
				$current_donus_arac_id = (int) $current_servis->donus_arac_id;
			}
			if ( ! empty($current_servis->donus_surucu_id) ) {
				$current_donus_surucu_id = (int) $current_servis->donus_surucu_id;
			}
		}
	}

	// Eğer hiç araç/sürücü yoksa: kilitlemek yerine serbest bırak
	if ( is_null($current_gidis_arac_id) && is_null($current_gidis_surucu_id) && 
		 is_null($current_donus_arac_id) && is_null($current_donus_surucu_id) ) {
		return false;
	}

	// Bu ay içinde, aynı servis + aynı gidiş araç/sürücü + aynı dönüş araç/sürücü kombinasyonu için değerlendirme var mı?
	$where = "user_id = %d AND servis_id = %d AND oylama_ayi = %s";
	$params = array($user_id, $servis_id, $oylama_ayi);

	// Gidiş araç
	if ( is_null($current_gidis_arac_id) ) {
		$where .= " AND arac_id IS NULL";
	} else {
		$where .= " AND arac_id = %d";
		$params[] = $current_gidis_arac_id;
	}

	// Gidiş sürücü
	if ( is_null($current_gidis_surucu_id) ) {
		$where .= " AND surucu_id IS NULL";
	} else {
		$where .= " AND surucu_id = %d";
		$params[] = $current_gidis_surucu_id;
	}

	// Dönüş araç
	if ( is_null($current_donus_arac_id) ) {
		$where .= " AND donus_arac_id IS NULL";
	} else {
		$where .= " AND donus_arac_id = %d";
		$params[] = $current_donus_arac_id;
	}

	// Dönüş sürücü
	if ( is_null($current_donus_surucu_id) ) {
		$where .= " AND donus_surucu_id IS NULL";
	} else {
		$where .= " AND donus_surucu_id = %d";
		$params[] = $current_donus_surucu_id;
	}

	$sql = "SELECT COUNT(*) FROM {$table} WHERE {$where}";
	$result = $wpdb->get_var($wpdb->prepare($sql, $params));

	// Aynı kombinasyon için zaten kayıt varsa: bu ay tekrar değerlendirme YASAK
	return (int) $result > 0;
}

/**
 * Servis değerlendirme ortalamasını getir
 */
function servis_degerlendirme_ortalama($servis_id) {
	global $wpdb;
	$table = $wpdb->prefix . 'servis_degerlendirmeler';
	
	$ortalama = $wpdb->get_var($wpdb->prepare(
		"SELECT AVG(puan_genel) FROM {$table} WHERE servis_id = %d",
		$servis_id
	));
	
	return $ortalama ? round((float) $ortalama, 1) : 0;
}

/**
 * Servis durumunu değiştir ve log kaydet
 */
function servis_durum_degistir($servis_id, $yeni_durum, $user_id = null, $aciklama = null) {
	global $wpdb;
	
	$servis = servis_get_by_id($servis_id);
	if ( ! $servis ) {
		return false;
	}
	
	$eski_durum = $servis->durum;
	
	// Durum değiştir
	$result = $wpdb->update(
		$wpdb->prefix . 'servisler',
		array('durum' => $yeni_durum),
		array('id' => $servis_id),
		array('%s'),
		array('%d')
	);
	
	if ( $result !== false ) {
		// Log kaydet
		$wpdb->insert(
			$wpdb->prefix . 'servis_durum_log',
			array(
				'servis_id' => $servis_id,
				'eski_durum' => $eski_durum,
				'yeni_durum' => $yeni_durum,
				'degistiren_user_id' => $user_id ? $user_id : get_current_user_id(),
				'aciklama' => $aciklama,
			),
			array('%d', '%s', '%s', '%d', '%s')
		);
		
		return true;
	}
	
	return false;
}

