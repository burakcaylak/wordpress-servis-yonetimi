<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Admin: Yolcu Listesi Sayfası
 */

// POST işleme (admin_init hook'unda - sayfa render edilmeden önce)
add_action('admin_init', 'servis_yonetimi_yolcu_listesi_process_post');

if ( ! function_exists('servis_yonetimi_title_tr') ) {
	/**
	 * Türkçe karakterleri koruyarak title-case dönüşümü.
	 * Örn: "DURAĞI" -> "Durağı"
	 */
	function servis_yonetimi_title_tr($text) {
		if ( ! is_string($text) ) {
			return '';
		}

		$text = trim($text);
		if ( $text === '' ) {
			return '';
		}

		$map_lower = array(
			'İ' => 'i',
			'I' => 'ı',
			'Ğ' => 'ğ',
			'Ü' => 'ü',
			'Ş' => 'ş',
			'Ö' => 'ö',
			'Ç' => 'ç',
		);

		$map_upper = array(
			'i' => 'İ',
			'ı' => 'I',
			'ğ' => 'Ğ',
			'ü' => 'Ü',
			'ş' => 'Ş',
			'ö' => 'Ö',
			'ç' => 'Ç',
		);

		// Önce Türkçe büyük harfleri küçült, sonra genel lowercase
		$lowered = mb_strtolower(strtr($text, $map_lower), 'UTF-8');

		// Kelimeleri koruyarak böl (boşlukları da sakla)
		$parts = preg_split('/(\s+)/u', $lowered, -1, PREG_SPLIT_DELIM_CAPTURE);
		foreach ( $parts as $i => $part ) {
			// Kelime olmayan (boşluk vs) parçalar atlanır
			if ( trim($part) === '' ) {
				continue;
			}
			$first = mb_substr($part, 0, 1, 'UTF-8');
			$rest  = mb_substr($part, 1, null, 'UTF-8');
			$first = isset($map_upper[$first]) ? $map_upper[$first] : mb_strtoupper($first, 'UTF-8');
			$parts[$i] = $first . $rest;
		}

		return implode('', $parts);
	}
}
function servis_yonetimi_yolcu_listesi_process_post() {
	// Sadece ilgili sayfada çalışsın
	if ( ! isset($_GET['page']) || $_GET['page'] !== 'servis-yolcu-listesi' ) {
		return;
	}

	if ( ! servis_yonetimi_current_user_can('edit_servisler') ) {
		return;
	}
	
	// Export işlemi
	if ( isset($_GET['export']) && in_array($_GET['export'], array('excel', 'pdf')) ) {
		servis_yonetimi_yolcu_export($_GET['export']);
		exit;
	}

	// POST işleme (form submit sonrası redirect) - EN BAŞTA, hiçbir çıktı yapılmadan önce
	if ( isset($_POST['action']) && check_admin_referer('yolcu_save', 'yolcu_nonce') ) {
		if ( $_POST['action'] === 'yolcu_kaydet' ) {
			$id = isset($_POST['yolcu_id']) ? intval($_POST['yolcu_id']) : 0;
			
			// E-posta ile user eşleştirmesi yap
			$user_id_from_post = ! empty($_POST['user_id']) ? intval($_POST['user_id']) : null;
			$yolcu_email = isset($_POST['yolcu_email']) ? sanitize_email($_POST['yolcu_email']) : '';
			
			// Eğer user_id yoksa ama e-posta varsa, e-posta ile user bul
			if ( empty($user_id_from_post) && ! empty($yolcu_email) && is_email($yolcu_email) ) {
				$user_by_email = get_user_by('email', $yolcu_email);
				if ( $user_by_email ) {
					$user_id_from_post = $user_by_email->ID;
				}
			}
			
			$data = array(
				'user_id' => $user_id_from_post,
				'sirket' => sanitize_text_field($_POST['sirket'] ?? ''),
				'adi_soyadi' => sanitize_text_field($_POST['adi_soyadi'] ?? ''),
				'ise_giris_tarihi' => ! empty($_POST['ise_giris_tarihi']) ? sanitize_text_field($_POST['ise_giris_tarihi']) : null,
				'departman' => sanitize_text_field($_POST['departman'] ?? ''),
				'bolum' => sanitize_text_field($_POST['bolum'] ?? ''),
				'gorev' => sanitize_text_field($_POST['gorev'] ?? ''),
				'unvan' => sanitize_text_field($_POST['unvan'] ?? ''),
				'adres' => sanitize_textarea_field($_POST['adres'] ?? ''),
				'adres_lat' => ! empty($_POST['adres_lat']) ? floatval($_POST['adres_lat']) : null,
				'adres_lng' => ! empty($_POST['adres_lng']) ? floatval($_POST['adres_lng']) : null,
				'iletisim' => sanitize_text_field($_POST['iletisim'] ?? ''),
				'yolcu_tipi_id' => ! empty($_POST['yolcu_tipi_id']) ? intval($_POST['yolcu_tipi_id']) : null,
				'notlar' => sanitize_textarea_field($_POST['notlar'] ?? ''),
			);
			
			// E-posta bilgisini data'ya ekle (LDAP senaryosu için)
			if ( ! empty($yolcu_email) && is_email($yolcu_email) ) {
				$data['email'] = $yolcu_email;
			}
			
			if ( $id > 0 ) {
				$result = yolcu_update($id, $data);
			} else {
				$result = yolcu_add($data);
				$id = $result; // Yeni eklenen yolcu ID'si
			}
			
			// Servis atamalarını kaydet (servis ID'leri olsun ya da olmasın, tüm alanlar güncellenmeli)
			if ( $result !== false && $id > 0 ) {
				$gidis_servis_id = ! empty($_POST['gidis_servis_id']) ? intval($_POST['gidis_servis_id']) : null;
				$donus_servis_id = ! empty($_POST['donus_servis_id']) ? intval($_POST['donus_servis_id']) : null;
				$indi_nokta = sanitize_text_field($_POST['indi_nokta'] ?? '');
				$bindi_nokta = sanitize_text_field($_POST['bindi_nokta'] ?? '');
				$atama_notlar = sanitize_textarea_field($_POST['atama_notlar'] ?? '');
				
				// Servis atamalarını her zaman kaydet (servis ID'leri olsun ya da olmasın)
				// Çünkü bindi_nokta, indi_nokta, atama_notlar gibi alanlar da güncellenebilmeli
				yolcu_servis_atama_save($id, $gidis_servis_id, $donus_servis_id, $indi_nokta, $bindi_nokta, $atama_notlar);
				
				// Cache temizle (profil sayfası için)
				if ( function_exists('wp_cache_delete') ) {
					$yolcu_user_id = $user_id_from_post ? intval($user_id_from_post) : 0;
					if ( $yolcu_user_id > 0 ) {
						wp_cache_delete('servis_user_info_v2_' . $yolcu_user_id);
					}
				}
				
				// E-posta bilgisini servis_kullanicilar tablosuna kaydet/güncelle (sadece servis ID'leri varsa)
				if ( $gidis_servis_id || $donus_servis_id ) {
					if ( ! empty($yolcu_email) && is_email($yolcu_email) ) {
						global $wpdb;
						$table_kullanicilar = $wpdb->prefix . 'servis_kullanicilar';
						$user_id = $user_id_from_post ? intval($user_id_from_post) : 0;
						$adi_soyadi = sanitize_text_field($_POST['adi_soyadi'] ?? '');
						
						// Mevcut kaydı bul veya yeni kayıt oluştur
						$where_conditions = array();
						$where_params = array();
						
						if ( $gidis_servis_id ) {
							$where_conditions[] = "gidis_servis_id = %d";
							$where_params[] = $gidis_servis_id;
						}
						if ( $donus_servis_id ) {
							if ( ! empty($where_conditions) ) {
								$where_conditions[] = "OR donus_servis_id = %d";
							} else {
								$where_conditions[] = "donus_servis_id = %d";
							}
							$where_params[] = $donus_servis_id;
						}
						
						if ( ! empty($where_conditions) ) {
							$where_sql = '(' . implode(' ', $where_conditions) . ')';
							
							if ( $user_id > 0 ) {
								$where_sql .= " AND user_id = %d";
								$where_params[] = $user_id;
							} else {
								$where_sql .= " AND kullanici_adi = %s";
								$where_params[] = $adi_soyadi;
							}
							
							$where_sql .= " AND talep_durumu = 'onaylandi' AND kayit_tipi = 'surekli'";
							
							$existing = $wpdb->get_row($wpdb->prepare(
								"SELECT id FROM {$table_kullanicilar} WHERE {$where_sql} LIMIT 1",
								$where_params
							));
							
							if ( $existing ) {
								// Güncelle
								$wpdb->update(
									$table_kullanicilar,
									array('kullanici_email' => $yolcu_email),
									array('id' => $existing->id),
									array('%s'),
									array('%d')
								);
							} else {
								// Yeni kayıt oluştur
								$insert_data = array(
									'gidis_servis_id' => $gidis_servis_id,
									'donus_servis_id' => $donus_servis_id,
									'user_id' => $user_id > 0 ? $user_id : 0,
									'kullanici_adi' => $adi_soyadi,
									'kullanici_email' => $yolcu_email,
									'kayit_tipi' => 'surekli',
									'talep_durumu' => 'onaylandi'
								);
								$wpdb->insert($table_kullanicilar, $insert_data);
							}
						}
					}
				}
			}
			
			if ( $result !== false ) {
				// Başarılı ise listeye yönlendir
				wp_safe_redirect(admin_url('admin.php?page=servis-yolcu-listesi&updated=1'));
				exit;
			} else {
				// Hata varsa hata parametresi ile yönlendir
				wp_safe_redirect(admin_url('admin.php?page=servis-yolcu-listesi&error=1'));
				exit;
			}
		} elseif ( $_POST['action'] === 'yolcu_sil' ) {
			$id = intval($_POST['yolcu_id']);
			$result = yolcu_delete($id);
			if ( $result !== false ) {
				wp_safe_redirect(admin_url('admin.php?page=servis-yolcu-listesi&deleted=1'));
				exit;
			} else {
				wp_safe_redirect(admin_url('admin.php?page=servis-yolcu-listesi&error=1'));
				exit;
			}
		}
	}
}

/**
 * Yolcu listesi export fonksiyonu
 */
function servis_yonetimi_yolcu_export($format = 'excel') {
	if ( ! servis_yonetimi_current_user_can('edit_servisler') ) {
		wp_die(__('Bu işlem için yetkiniz yok.', 'servis-yonetimi'));
	}
	
	global $wpdb;
	$table_yolcular = $wpdb->prefix . 'servis_yolcular';
	$table_atamalar = $wpdb->prefix . 'servis_yolcu_servis_atamalari';
	
	// Filtreleme parametreleri
	$servis_id_filter = isset($_GET['servis_id']) ? intval($_GET['servis_id']) : 0;
	$hizmet_bolgesi_filter = isset($_GET['hizmet_bolgesi']) ? sanitize_text_field($_GET['hizmet_bolgesi']) : '';
	$yolcu_tipi_id = isset($_GET['yolcu_tipi_id']) ? sanitize_text_field($_GET['yolcu_tipi_id']) : '';
	$search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
	
	// Yolcuları getir
	$args = array();
	if ( $servis_id_filter > 0 ) {
		$yolcular = yolcu_get_by_servis($servis_id_filter, 'her_ikisi');
	} elseif ( ! empty($hizmet_bolgesi_filter) ) {
		// Hizmet bölgesi filtresi: O bölgedeki tüm servislere atanan yolcuları getir
		global $wpdb;
		$table_servisler = $wpdb->prefix . 'servisler';
		$table_atamalar = $wpdb->prefix . 'servis_yolcu_servis_atamalari';
		$table_yolcular = $wpdb->prefix . 'servis_yolcular';
		
		// Hizmet bölgesindeki servisleri bul
		$servis_ids = $wpdb->get_col($wpdb->prepare(
			"SELECT id FROM {$table_servisler} WHERE hizmet_bolgesi = %s AND durum = 'aktif'",
			$hizmet_bolgesi_filter
		));
		
		if ( ! empty($servis_ids) ) {
			// Bu servislere atanan yolcuları getir
			$placeholders = implode(',', array_fill(0, count($servis_ids), '%d'));
			$sql = "SELECT DISTINCT y.*, a.gidis_servis_id, a.donus_servis_id, a.indi_nokta, a.bindi_nokta, a.notlar as atama_notlar
					FROM {$table_yolcular} y
					INNER JOIN {$table_atamalar} a ON y.id = a.yolcu_id
					WHERE (a.gidis_servis_id IN ($placeholders) OR a.donus_servis_id IN ($placeholders))
					ORDER BY y.adi_soyadi ASC";
			$sql = $wpdb->prepare($sql, array_merge($servis_ids, $servis_ids));
			$yolcular = $wpdb->get_results($sql);
			
			// Yolcu tipi ve arama filtresini uygula
			if ( $yolcu_tipi_id !== '' || $search ) {
				$filtered_yolcular = array();
				foreach ( $yolcular as $y ) {
					// Yolcu tipi filtresi
					if ( $yolcu_tipi_id !== '' ) {
						if ( $yolcu_tipi_id === '-1' ) {
							// Belirsiz: yolcu_tipi_id NULL veya 0 olanlar
							if ( ! empty($y->yolcu_tipi_id) && intval($y->yolcu_tipi_id) > 0 ) {
								continue;
							}
						} elseif ( intval($yolcu_tipi_id) > 0 ) {
							// Belirli bir yolcu tipi
							if ( empty($y->yolcu_tipi_id) || intval($y->yolcu_tipi_id) != intval($yolcu_tipi_id) ) {
								continue;
							}
						}
					}
					// Arama filtresi
					if ( $search ) {
						$match = false;
						if ( stripos($y->adi_soyadi, $search) !== false ) {
							$match = true;
						}
						if ( stripos($y->sirket, $search) !== false ) {
							$match = true;
						}
						if ( stripos($y->iletisim, $search) !== false ) {
							$match = true;
						}
						if ( ! $match ) {
							continue;
						}
					}
					$filtered_yolcular[] = $y;
				}
				$yolcular = $filtered_yolcular;
			}
		} else {
			$yolcular = array();
		}
	} else {
		if ( $search ) {
			$args['search'] = $search;
		}
		if ( $yolcu_tipi_id === '-1' ) {
			// Belirsiz: yolcu_tipi_id NULL veya 0 olanlar
			$args['yolcu_tipi_id'] = 'belirsiz';
		} elseif ( $yolcu_tipi_id !== '' && intval($yolcu_tipi_id) > 0 ) {
			$args['yolcu_tipi_id'] = intval($yolcu_tipi_id);
		}
		$yolcular = yolcu_get_all($args);
	}
	
	// Yolcu tipi helper'ı dahil et
	require_once SERVIS_YONETIMI_PATH . 'inc/helpers-yolcu-tipi.php';
	
	// Servis bilgilerini al
	$no = 1;
	foreach ( $yolcular as $y ) {
		$a = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_atamalar} WHERE yolcu_id = %d LIMIT 1", $y->id));
		$gidis_servis = $a && $a->gidis_servis_id ? servis_get_by_id($a->gidis_servis_id) : null;
		$donus_servis = $a && $a->donus_servis_id ? servis_get_by_id($a->donus_servis_id) : null;
		
		$y->no = $no++;
		$y->gidis_servis_no = $gidis_servis ? $gidis_servis->servis_no : '';
		$y->donus_servis_no = $donus_servis ? $donus_servis->servis_no : '';
		$y->hizmet_bolgesi = $gidis_servis ? $gidis_servis->hizmet_bolgesi : ($donus_servis ? $donus_servis->hizmet_bolgesi : '');
		$y->bindi_nokta = $a && $a->bindi_nokta ? servis_yonetimi_title_tr($a->bindi_nokta) : '';
		$y->indi_nokta = $a && $a->indi_nokta ? servis_yonetimi_title_tr($a->indi_nokta) : '';
		$y->atama_notlar = $a && $a->notlar ? servis_yonetimi_title_tr($a->notlar) : '';
		
		// Yolcu tipi adı
		$yolcu_tipi = $y->yolcu_tipi_id ? yolcu_tipi_get_by_id($y->yolcu_tipi_id) : null;
		$y->yolcu_tipi_adi = $yolcu_tipi ? $yolcu_tipi->adi : '';
		
		// Tarih formatı (m/d/Y)
		$y->ise_giris_tarihi_formatted = $y->ise_giris_tarihi ? date('m/d/Y', strtotime($y->ise_giris_tarihi)) : '';
	}
	
	if ( $format === 'excel' ) {
		// Excel (CSV formatında)
		$filename = 'yolcu-listesi-' . date('Y-m-d') . '.csv';
		
		header('Content-Type: text/csv; charset=UTF-8');
		header('Content-Disposition: attachment; filename=' . $filename);
		header('Pragma: no-cache');
		header('Expires: 0');
		
		// UTF-8 BOM ekle (Excel için)
		echo "\xEF\xBB\xBF";
		
		$output = fopen('php://output', 'w');
		
		// Başlıklar
		fputcsv($output, array(
			__('NO.', 'servis-yonetimi'),
			__('Gidiş Servis', 'servis-yonetimi'),
			__('Dönüş Servisi', 'servis-yonetimi'),
			__('Şirketi', 'servis-yonetimi'),
			__('Hizmet Bölgesi', 'servis-yonetimi'),
			__('Adı Soyadı', 'servis-yonetimi'),
			__('Telefon', 'servis-yonetimi'),
			__('İşe Giriş Tarihi', 'servis-yonetimi'),
			__('Departman', 'servis-yonetimi'),
			__('Bölüm', 'servis-yonetimi'),
			__('Görev', 'servis-yonetimi'),
			__('Unvan', 'servis-yonetimi'),
			__('Adres', 'servis-yonetimi'),
			__('Yolcu Tipi', 'servis-yonetimi'),
			__('Bindi Noktası', 'servis-yonetimi'),
			__('İndi Noktası', 'servis-yonetimi'),
			__('Atama Notları', 'servis-yonetimi'),
		), ';');
		
		// Veriler
		foreach ( $yolcular as $y ) {
			fputcsv($output, array(
				$y->no,
				$y->gidis_servis_no,
				$y->donus_servis_no,
				$y->sirket ?: '',
				$y->hizmet_bolgesi,
				$y->adi_soyadi,
				$y->iletisim ?: '',
				$y->ise_giris_tarihi_formatted,
				$y->departman ?: '',
				$y->bolum ?: '',
				$y->gorev ?: '',
				$y->unvan ?: '',
				$y->adres ?: '',
				$y->yolcu_tipi_adi,
				$y->bindi_nokta,
				$y->indi_nokta,
				$y->atama_notlar,
			), ';');
		}
		
		fclose($output);
		exit;
		
	} elseif ( $format === 'pdf' ) {
		// PDF (HTML tabanlı - yatay A4 formatında)
		$filename = 'yolcu-listesi-' . date('Y-m-d') . '.html';
		
		header('Content-Type: text/html; charset=UTF-8');
		header('Content-Disposition: inline; filename=' . $filename);
		
		echo '<!DOCTYPE html>
<html>
<head>
	<meta charset="UTF-8">
	<title>' . esc_html__('Yolcu Listesi', 'servis-yonetimi') . '</title>
	<style>
		@font-face {
			font-family: "Futura LT W02 Book";
			src: url("/font/futura-pt-w02-book.woff2") format("woff2"),
				 url("/font/futura-pt-w02-book.woff") format("woff"),
				 url("/font/futura-pt-w02-book.ttf") format("truetype"),
				 url("/font/futura-pt-w02-book.otf") format("opentype"),
				 url("/font/futura-pt-w02-book.eot") format("embedded-opentype"),
				 url("/font/futura-pt-w02-book.svg#futura-pt-w02-book") format("svg");
			font-weight: 400;
			font-style: normal;
			font-display: swap;
		}
		@page {
			size: A4 landscape;
			margin: 15mm 10mm;
		}
		body { 
			font-family: "Futura LT W02 Book", "Futura PT W02 Book", "Futura PT", "Futura", Arial, sans-serif; 
			font-size: 8px; 
			margin: 0;
			padding: 0;
		}
		table { 
			width: 100%; 
			border-collapse: collapse; 
			margin-top: 10px;
			table-layout: fixed;
		}
		th { 
			background-color: #4A90E2; 
			color: #fff; 
			padding: 6px 3px; 
			text-align: left; 
			border: 1px solid #ddd; 
			font-weight: 600;
			font-size: 8px;
			word-wrap: break-word;
		}
		td { 
			padding: 4px 3px; 
			border: 1px solid #ddd; 
			vertical-align: top;
			font-size: 7px;
			word-wrap: break-word;
			overflow: hidden;
		}
		td.bindi-indi-notlar { 
			background-color: #E8F5E9; 
		}
		tr:nth-child(even) td:not(.bindi-indi-notlar) { 
			background-color: #f9fafb; 
		}
		h1 { 
			color: #19468D; 
			margin: 0 0 5px 0;
			font-size: 14px;
		}
		.header-info {
			margin-bottom: 8px;
			font-size: 9px;
		}
		/* Sütun genişlikleri */
		th:nth-child(1), td:nth-child(1) { width: 3%; } /* NO */
		th:nth-child(2), td:nth-child(2) { width: 4%; } /* Gidiş Servis */
		th:nth-child(3), td:nth-child(3) { width: 4%; } /* Dönüş Servisi */
		th:nth-child(4), td:nth-child(4) { width: 8%; } /* Şirketi */
		th:nth-child(5), td:nth-child(5) { width: 5%; } /* Hizmet Bölgesi */
		th:nth-child(6), td:nth-child(6) { width: 7%; } /* Adı Soyadı */
		th:nth-child(7), td:nth-child(7) { width: 5%; } /* İŞE GİRİŞ TARİHİ */
		th:nth-child(8), td:nth-child(8) { width: 8%; } /* Departman */
		th:nth-child(9), td:nth-child(9) { width: 6%; } /* Bölüm */
		th:nth-child(10), td:nth-child(10) { width: 6%; } /* Görev */
		th:nth-child(11), td:nth-child(11) { width: 5%; } /* Unvan */
		th:nth-child(12), td:nth-child(12) { width: 10%; } /* Adres */
		th:nth-child(13), td:nth-child(13) { width: 6%; } /* Telefon */
		th:nth-child(14), td:nth-child(14) { width: 5%; } /* Yolcu Tipi */
		th:nth-child(15), td:nth-child(15) { width: 8%; } /* Bindi Noktası */
		th:nth-child(16), td:nth-child(16) { width: 6%; } /* İndi Noktası */
		th:nth-child(17), td:nth-child(17) { width: 8%; } /* Atama Notları */
		
		@media print {
			body { 
				margin: 0;
				padding: 0;
			}
			table { 
				page-break-inside: auto; 
			}
			tr { 
				page-break-inside: avoid; 
				page-break-after: auto; 
			}
			thead { 
				display: table-header-group; 
			}
			tfoot { 
				display: table-footer-group; 
			}
		}
	</style>
</head>
<body>
	<h1>' . esc_html__('Yolcu Listesi', 'servis-yonetimi') . '</h1>
	<div class="header-info">' . esc_html__('Tarih:', 'servis-yonetimi') . ' ' . date('d.m.Y H:i') . '</div>
	<table>
		<thead>
			<tr>
				<th>' . esc_html__('NO.', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Gidiş Servis', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Dönüş Servisi', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Şirketi', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Hizmet Bölgesi', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Adı Soyadı', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('İŞE GİRİŞ TARİHİ', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Departman', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Bölüm', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Görev', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Unvan', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Adres', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Telefon', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Yolcu Tipi', 'servis-yonetimi') . '</th>
				<th class="bindi-indi-notlar">' . esc_html__('Bindi Noktası', 'servis-yonetimi') . '</th>
				<th class="bindi-indi-notlar">' . esc_html__('İndi Noktası', 'servis-yonetimi') . '</th>
				<th class="bindi-indi-notlar">' . esc_html__('Atama Notları', 'servis-yonetimi') . '</th>
			</tr>
		</thead>
		<tbody>';
		
		foreach ( $yolcular as $y ) {
			echo '<tr>
				<td>' . esc_html($y->no) . '</td>
				<td>' . esc_html($y->gidis_servis_no ?: '-') . '</td>
				<td>' . esc_html($y->donus_servis_no ?: '-') . '</td>
				<td>' . esc_html($y->sirket ?: '-') . '</td>
				<td>' . esc_html($y->hizmet_bolgesi ?: '-') . '</td>
				<td>' . esc_html($y->adi_soyadi) . '</td>
				<td>' . esc_html($y->ise_giris_tarihi_formatted ?: '-') . '</td>
				<td>' . esc_html($y->departman ?: '-') . '</td>
				<td>' . esc_html($y->bolum ?: '-') . '</td>
				<td>' . esc_html($y->gorev ?: '-') . '</td>
				<td>' . esc_html($y->unvan ?: '-') . '</td>
				<td>' . esc_html($y->adres ?: '-') . '</td>
				<td>' . esc_html($y->iletisim ?: '-') . '</td>
				<td>' . esc_html($y->yolcu_tipi_adi ?: '-') . '</td>
				<td class="bindi-indi-notlar">' . esc_html($y->bindi_nokta ?: '-') . '</td>
				<td class="bindi-indi-notlar">' . esc_html($y->indi_nokta ?: '-') . '</td>
				<td class="bindi-indi-notlar">' . esc_html($y->atama_notlar ?: '-') . '</td>
			</tr>';
		}
		
		echo '</tbody>
	</table>
	<script>
		window.onload = function() { 
			window.print(); 
		}
	</script>
</body>
</html>';
		exit;
	}
}

function servis_yonetimi_yolcu_listesi_sayfa() {
	if ( ! servis_yonetimi_current_user_can('edit_servisler') ) {
		wp_die(__('Bu sayfaya erişim yetkiniz yok.', 'servis-yonetimi'));
	}

	// Verileri getir (önce GET parametresini kontrol et)
	$yolcu_id_param = isset($_GET['id']) ? sanitize_text_field($_GET['id']) : '';
	$yolcu_id = ($yolcu_id_param === 'new' || $yolcu_id_param === '0' || $yolcu_id_param === '') ? 0 : intval($yolcu_id_param);
	$is_edit = $yolcu_id > 0;
	$show_form = $is_edit || $yolcu_id_param === 'new' || $yolcu_id_param === '0';
	
	// Servis ID ile filtreleme
	$servis_id_filter = isset($_GET['servis_id']) ? intval($_GET['servis_id']) : 0;
	
	// Hizmet bölgesi ile filtreleme
	$hizmet_bolgesi_filter = isset($_GET['hizmet_bolgesi']) ? sanitize_text_field($_GET['hizmet_bolgesi']) : '';

	// Başarı/Hata mesajları
	if ( isset($_GET['updated']) && $_GET['updated'] == '1' ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Yolcu kaydedildi.', 'servis-yonetimi') . '</p></div>';
	}
	if ( isset($_GET['deleted']) && $_GET['deleted'] == '1' ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Yolcu silindi.', 'servis-yonetimi') . '</p></div>';
	}
	if ( isset($_GET['error']) && $_GET['error'] == '1' ) {
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__('İşlem sırasında bir hata oluştu.', 'servis-yonetimi') . '</p></div>';
	}

	// Verileri getir
	$yolcu = $is_edit ? yolcu_get_by_id($yolcu_id) : null;
	
	// Yolcu-servis ataması
	$atama = null;
	if ( $yolcu ) {
		global $wpdb;
		$table_atamalar = $wpdb->prefix . 'servis_yolcu_servis_atamalari';
		$atama = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_atamalar} WHERE yolcu_id = %d LIMIT 1", $yolcu_id));
	}
	
	// Sıralama parametreleri
	$orderby = isset($_GET['orderby']) ? sanitize_text_field($_GET['orderby']) : 'gidis_servis';
	$order = isset($_GET['order']) && strtoupper($_GET['order']) === 'DESC' ? 'DESC' : 'ASC';
	
	// Liste görünümü için
	$args = array();
	if ( $servis_id_filter > 0 ) {
		$yolcular = yolcu_get_by_servis($servis_id_filter, 'her_ikisi');
	} elseif ( ! empty($hizmet_bolgesi_filter) ) {
		// Hizmet bölgesi filtresi: O bölgedeki tüm servislere atanan yolcuları getir
		global $wpdb;
		$table_servisler = $wpdb->prefix . 'servisler';
		$table_atamalar = $wpdb->prefix . 'servis_yolcu_servis_atamalari';
		$table_yolcular = $wpdb->prefix . 'servis_yolcular';
		
		// Hizmet bölgesindeki servisleri bul
		$servis_ids = $wpdb->get_col($wpdb->prepare(
			"SELECT id FROM {$table_servisler} WHERE hizmet_bolgesi = %s AND durum = 'aktif'",
			$hizmet_bolgesi_filter
		));
		
		if ( ! empty($servis_ids) ) {
			// Bu servislere atanan yolcuları getir
			$placeholders = implode(',', array_fill(0, count($servis_ids), '%d'));
			$sql = "SELECT DISTINCT y.*, a.gidis_servis_id, a.donus_servis_id, a.indi_nokta, a.bindi_nokta, a.notlar as atama_notlar
					FROM {$table_yolcular} y
					INNER JOIN {$table_atamalar} a ON y.id = a.yolcu_id
					WHERE (a.gidis_servis_id IN ($placeholders) OR a.donus_servis_id IN ($placeholders))
					ORDER BY y.adi_soyadi ASC";
			$sql = $wpdb->prepare($sql, array_merge($servis_ids, $servis_ids));
			$yolcular = $wpdb->get_results($sql);
			
			// Yolcu tipi ve arama filtresini uygula
			$search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
			
			if ( $yolcu_tipi_id !== '' || $search ) {
				$filtered_yolcular = array();
				foreach ( $yolcular as $y ) {
					// Yolcu tipi filtresi
					if ( $yolcu_tipi_id !== '' ) {
						if ( $yolcu_tipi_id === '-1' ) {
							// Belirsiz: yolcu_tipi_id NULL veya 0 olanlar
							if ( ! empty($y->yolcu_tipi_id) && intval($y->yolcu_tipi_id) > 0 ) {
								continue;
							}
						} elseif ( intval($yolcu_tipi_id) > 0 ) {
							// Belirli bir yolcu tipi
							if ( empty($y->yolcu_tipi_id) || intval($y->yolcu_tipi_id) != intval($yolcu_tipi_id) ) {
								continue;
							}
						}
					}
					// Arama filtresi
					if ( $search ) {
						$search_lower = mb_strtolower($search, 'UTF-8');
						$match = false;
						if ( stripos($y->adi_soyadi, $search) !== false ) {
							$match = true;
						}
						if ( stripos($y->sirket, $search) !== false ) {
							$match = true;
						}
						if ( stripos($y->iletisim, $search) !== false ) {
							$match = true;
						}
						if ( ! $match ) {
							continue;
						}
					}
					$filtered_yolcular[] = $y;
				}
				$yolcular = $filtered_yolcular;
			}
		} else {
			$yolcular = array();
		}
	} else {
		$search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
		if ( $search ) {
			$args['search'] = $search;
		}
		$yolcu_tipi_id = isset($_GET['yolcu_tipi_id']) ? sanitize_text_field($_GET['yolcu_tipi_id']) : '';
		if ( $yolcu_tipi_id === '-1' ) {
			// Belirsiz: yolcu_tipi_id NULL veya 0 olanlar
			$args['yolcu_tipi_id'] = 'belirsiz';
		} elseif ( $yolcu_tipi_id !== '' && intval($yolcu_tipi_id) > 0 ) {
			$args['yolcu_tipi_id'] = intval($yolcu_tipi_id);
		}
		$yolcular = yolcu_get_all($args);
	}
	
	// Sıralama işlemi (PHP tarafında)
	if ( ! empty($yolcular) ) {
		global $wpdb;
		$table_atamalar = $wpdb->prefix . 'servis_yolcu_servis_atamalari';
		$table_servisler = $wpdb->prefix . 'servisler';
		
		// Her yolcu için servis bilgilerini al
		foreach ( $yolcular as $y ) {
			$a = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_atamalar} WHERE yolcu_id = %d LIMIT 1", $y->id));
			$gidis_servis = $a && $a->gidis_servis_id ? $wpdb->get_row($wpdb->prepare("SELECT servis_no, hizmet_bolgesi FROM {$table_servisler} WHERE id = %d", $a->gidis_servis_id)) : null;
			$y->gidis_servis_no = $gidis_servis ? $gidis_servis->servis_no : '';
			$y->gidis_hizmet_bolgesi = $gidis_servis ? $gidis_servis->hizmet_bolgesi : '';
		}
		
		// Sıralama
		usort($yolcular, function($a, $b) use ($orderby, $order) {
			if ( $orderby === 'gidis_servis' ) {
				// Önce gidiş servis no'ya göre, sonra adı soyadına göre
				$cmp1 = strnatcasecmp($a->gidis_servis_no ?: 'zzz', $b->gidis_servis_no ?: 'zzz');
				if ( $cmp1 !== 0 ) {
					return $order === 'ASC' ? $cmp1 : -$cmp1;
				}
				$cmp2 = strnatcasecmp($a->adi_soyadi, $b->adi_soyadi);
				return $order === 'ASC' ? $cmp2 : -$cmp2;
			} elseif ( $orderby === 'adi_soyadi' ) {
				$cmp = strnatcasecmp($a->adi_soyadi, $b->adi_soyadi);
				return $order === 'ASC' ? $cmp : -$cmp;
			}
			return 0;
		});
	}
	
	$yolcu_tipleri = yolcu_tipi_get_all('aktif');
	$servisler = servis_get_all('aktif');
	$toplam = yolcu_get_count();
	
	// Hizmet bölgeleri listesi (filtreleme için)
	require_once SERVIS_YONETIMI_PATH . 'inc/helpers-hizmet-bolgesi.php';
	$hizmet_bolgeleri = hizmet_bolgesi_get_all('aktif');
	
	// WordPress kullanıcıları (select için)
	$wp_users = get_users(array('orderby' => 'display_name'));
	
	// Servislere göre yolcu sayılarını hesapla (accordion için)
	global $wpdb;
	$table_atamalar = $wpdb->prefix . 'servis_yolcu_servis_atamalari';
	$servis_yolcu_sayilari = array();
	
	// Tüm servisler için yolcu sayılarını toplu olarak çek (N+1 problemini önlemek için)
	if ( ! empty($servisler) ) {
		$servis_ids = array_map(function($s) { return $s->id; }, $servisler);
		$placeholders = implode(',', array_fill(0, count($servis_ids), '%d'));
		
		// Gidiş ve dönüş yolcu sayılarını ayrı ayrı çek
		$gidis_sayilari = $wpdb->get_results($wpdb->prepare(
			"SELECT gidis_servis_id as servis_id, COUNT(DISTINCT yolcu_id) as sayi 
			FROM {$table_atamalar} 
			WHERE gidis_servis_id IN ($placeholders) 
			GROUP BY gidis_servis_id",
			$servis_ids
		));
		
		$donus_sayilari = $wpdb->get_results($wpdb->prepare(
			"SELECT donus_servis_id as servis_id, COUNT(DISTINCT yolcu_id) as sayi 
			FROM {$table_atamalar} 
			WHERE donus_servis_id IN ($placeholders) 
			GROUP BY donus_servis_id",
			$servis_ids
		));
		
		// Sonuçları birleştir
		foreach ( $servisler as $servis ) {
			$gidis_sayi = 0;
			$donus_sayi = 0;
			
			foreach ( $gidis_sayilari as $g ) {
				if ( $g->servis_id == $servis->id ) {
					$gidis_sayi = intval($g->sayi);
					break;
				}
			}
			
			foreach ( $donus_sayilari as $d ) {
				if ( $d->servis_id == $servis->id ) {
					$donus_sayi = intval($d->sayi);
					break;
				}
			}
			
			$servis_yolcu_sayilari[$servis->id] = array(
				'gidis' => $gidis_sayi,
				'donus' => $donus_sayi,
				'toplam' => $gidis_sayi + $donus_sayi
			);
		}
	}

	?>
	<div class="wrap" style="margin-top: 20px;">
		<?php if ( ! $show_form ): ?>
			<h1 class="wp-heading-inline"><?php esc_html_e('Yolcu Listesi', 'servis-yonetimi'); ?></h1>
			<a href="<?php echo admin_url('admin.php?page=servis-yolcu-listesi&id=new'); ?>" class="page-title-action"><?php esc_html_e('Yeni Yolcu Ekle', 'servis-yonetimi'); ?></a>
			<hr class="wp-header-end" style="margin-bottom: 20px;">
		<?php else: ?>
			<h1 style="margin-bottom: 20px;"><?php echo $is_edit ? esc_html__('Yolcuyu Düzenle', 'servis-yonetimi') : esc_html__('Yeni Yolcu Ekle', 'servis-yonetimi'); ?></h1>
		<?php endif; ?>
		
		<?php if ( $show_form ): ?>
			<!-- Düzenleme/Ekleme Formu -->
			<form id="yolcu-yonetim-form" method="post" action="" enctype="multipart/form-data">
				<?php wp_nonce_field('yolcu_save', 'yolcu_nonce'); ?>
				<input type="hidden" name="action" value="yolcu_kaydet">
				<input type="hidden" name="yolcu_id" value="<?php echo esc_attr($yolcu_id); ?>">

				<div id="poststuff">
					<div id="post-body" class="metabox-holder columns-2">
						<div id="post-body-content">
							<!-- Temel Bilgiler -->
							<div class="postbox" style="box-shadow: 0 1px 3px rgba(0,0,0,.05); border: 1px solid #e3e7f4; margin-bottom: 20px;">
								<h2 class="hndle">
									<span><?php esc_html_e('Temel Bilgiler', 'servis-yonetimi'); ?></span>
								</h2>
								<div class="inside" style="padding: 20px;">
									<table class="form-table" style="margin-top: 0;">
										<tr>
											<th scope="row" style="padding: 12px 0;">
												<label for="calisan_ara" style="font-weight: 600; color: #374151;"><?php esc_html_e('Çalışan Ara', 'servis-yonetimi'); ?></label>
											</th>
											<td style="padding: 12px 0; position: relative;">
												<input type="text" id="calisan_ara" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;" placeholder="<?php esc_attr_e('Çalışan adı veya e-posta ile ara...', 'servis-yonetimi'); ?>" autocomplete="off">
												<input type="hidden" id="user_id" name="user_id" value="<?php echo $yolcu ? esc_attr($yolcu->user_id) : ''; ?>">
												<div id="calisan_ara_sonuclari" style="position: absolute; z-index: 1000; background: #fff; border: 1px solid #d1d5db; border-radius: 4px; max-width: 400px; max-height: 300px; overflow-y: auto; display: none; margin-top: 5px; box-shadow: 0 4px 6px rgba(0,0,0,.1); width: 100%;"></div>
												<p class="description"><?php esc_html_e('Çalışan seçerseniz bilgiler otomatik gelecektir, eksik bilgilerini doldurabilirsiniz.', 'servis-yonetimi'); ?></p>
											</td>
										</tr>
										<tr>
											<th scope="row" style="padding: 12px 0;">
												<label for="adi_soyadi" style="font-weight: 600; color: #374151;"><?php esc_html_e('Adı Soyadı', 'servis-yonetimi'); ?> <span class="required" style="color: #dc2626;">*</span></label>
											</th>
											<td style="padding: 12px 0;">
												<input type="text" id="adi_soyadi" name="adi_soyadi" value="<?php echo $yolcu ? esc_attr($yolcu->adi_soyadi) : ''; ?>" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;" required>
											</td>
										</tr>
										<tr>
											<th scope="row" style="padding: 12px 0;">
												<label for="sirket" style="font-weight: 600; color: #374151;"><?php esc_html_e('Şirketi', 'servis-yonetimi'); ?></label>
											</th>
											<td style="padding: 12px 0;">
												<input type="text" id="sirket" name="sirket" value="<?php echo $yolcu ? esc_attr($yolcu->sirket) : ''; ?>" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;">
											</td>
										</tr>
										<tr>
											<th scope="row" style="padding: 12px 0;">
												<label for="ise_giris_tarihi" style="font-weight: 600; color: #374151;"><?php esc_html_e('İşe Giriş Tarihi', 'servis-yonetimi'); ?></label>
											</th>
											<td style="padding: 12px 0;">
												<input type="date" id="ise_giris_tarihi" name="ise_giris_tarihi" value="<?php echo $yolcu && $yolcu->ise_giris_tarihi ? esc_attr($yolcu->ise_giris_tarihi) : ''; ?>" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;">
											</td>
										</tr>
										<tr>
											<th scope="row" style="padding: 12px 0;">
												<label for="departman" style="font-weight: 600; color: #374151;"><?php esc_html_e('Departman', 'servis-yonetimi'); ?></label>
											</th>
											<td style="padding: 12px 0;">
												<input type="text" id="departman" name="departman" value="<?php echo $yolcu ? esc_attr($yolcu->departman ?? '') : ''; ?>" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;">
											</td>
										</tr>
										<tr>
											<th scope="row" style="padding: 12px 0;">
												<label for="bolum" style="font-weight: 600; color: #374151;"><?php esc_html_e('Bölüm', 'servis-yonetimi'); ?></label>
											</th>
											<td style="padding: 12px 0;">
												<input type="text" id="bolum" name="bolum" value="<?php echo $yolcu ? esc_attr($yolcu->bolum ?? '') : ''; ?>" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;">
											</td>
										</tr>
										<tr>
											<th scope="row" style="padding: 12px 0;">
												<label for="gorev" style="font-weight: 600; color: #374151;"><?php esc_html_e('Görev', 'servis-yonetimi'); ?></label>
											</th>
											<td style="padding: 12px 0;">
												<input type="text" id="gorev" name="gorev" value="<?php echo $yolcu ? esc_attr($yolcu->gorev ?? '') : ''; ?>" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;">
											</td>
										</tr>
										<tr>
											<th scope="row" style="padding: 12px 0;">
												<label for="unvan" style="font-weight: 600; color: #374151;"><?php esc_html_e('Unvan', 'servis-yonetimi'); ?></label>
											</th>
											<td style="padding: 12px 0;">
												<input type="text" id="unvan" name="unvan" value="<?php echo $yolcu ? esc_attr($yolcu->unvan ?? '') : ''; ?>" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;">
											</td>
										</tr>
										<tr>
											<th scope="row" style="padding: 12px 0;">
												<label for="iletisim" style="font-weight: 600; color: #374151;"><?php esc_html_e('Telefon', 'servis-yonetimi'); ?></label>
											</th>
											<td style="padding: 12px 0;">
												<input type="tel" id="iletisim" name="iletisim" value="<?php echo $yolcu ? esc_attr($yolcu->iletisim) : ''; ?>" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;" placeholder="+90 523 000 00 00">
											</td>
										</tr>
										<tr>
											<th scope="row" style="padding: 12px 0;">
												<label for="yolcu_email" style="font-weight: 600; color: #374151;"><?php esc_html_e('E-posta', 'servis-yonetimi'); ?></label>
											</th>
											<td style="padding: 12px 0;">
												<?php
												// E-posta bilgisini al
												$yolcu_email_value = '';
												if ( $yolcu && $yolcu->user_id && $yolcu->user_id > 0 ) {
													$user = get_userdata($yolcu->user_id);
													if ( $user && ! empty($user->user_email) ) {
														$yolcu_email_value = $user->user_email;
													}
												}
												
												// E-posta bulunamadıysa servis_kullanicilar tablosundan al
												if ( empty($yolcu_email_value) && $yolcu && $yolcu->id ) {
													global $wpdb;
													$table_kullanicilar = $wpdb->prefix . 'servis_kullanicilar';
													$table_atamalar = $wpdb->prefix . 'servis_yolcu_servis_atamalari';
													$a = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_atamalar} WHERE yolcu_id = %d LIMIT 1", $yolcu->id));
													
													if ( $a && ($a->gidis_servis_id || $a->donus_servis_id) ) {
														$servis_ids = array();
														if ( $a->gidis_servis_id ) $servis_ids[] = $a->gidis_servis_id;
														if ( $a->donus_servis_id ) $servis_ids[] = $a->donus_servis_id;
														
														if ( ! empty($servis_ids) ) {
															$servis_where = array();
															$servis_params = array();
															foreach ( $servis_ids as $servis_id ) {
																$servis_where[] = "(gidis_servis_id = %d OR donus_servis_id = %d)";
																$servis_params[] = $servis_id;
																$servis_params[] = $servis_id;
															}
															
															$servis_where_sql = '(' . implode(' OR ', $servis_where) . ')';
															
															if ( $yolcu->user_id && $yolcu->user_id > 0 ) {
																$kullanici_kaydi = $wpdb->get_row($wpdb->prepare(
																	"SELECT kullanici_email FROM {$table_kullanicilar} 
																	 WHERE {$servis_where_sql} 
																	 AND user_id = %d
																	 AND talep_durumu = 'onaylandi'
																	 LIMIT 1",
																	array_merge($servis_params, array($yolcu->user_id))
																));
															} else {
																$kullanici_kaydi = $wpdb->get_row($wpdb->prepare(
																	"SELECT kullanici_email FROM {$table_kullanicilar} 
																	 WHERE {$servis_where_sql} 
																	 AND kullanici_adi = %s
																	 AND talep_durumu = 'onaylandi'
																	 LIMIT 1",
																	array_merge($servis_params, array($yolcu->adi_soyadi))
																));
															}
															
															if ( $kullanici_kaydi && ! empty($kullanici_kaydi->kullanici_email) ) {
																$yolcu_email_value = $kullanici_kaydi->kullanici_email;
															}
														}
													}
												}
												?>
												<input type="email" id="yolcu_email" name="yolcu_email" value="<?php echo esc_attr($yolcu_email_value); ?>" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;" placeholder="ornek@email.com">
												<p class="description" style="margin-top: 8px; color: #6b7280;"><?php esc_html_e('E-posta adresi servis yolcu listesinde kayıtlı olmalıdır. Değerlendirme yapmak için gereklidir.', 'servis-yonetimi'); ?></p>
											</td>
										</tr>
										<tr>
											<th scope="row" style="padding: 12px 0;">
												<label for="yolcu_tipi_id" style="font-weight: 600; color: #374151;"><?php esc_html_e('Yolcu Tipi', 'servis-yonetimi'); ?></label>
											</th>
											<td style="padding: 12px 0;">
												<select id="yolcu_tipi_id" name="yolcu_tipi_id" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; min-width: 200px;">
													<option value=""><?php esc_html_e('-- Seçiniz --', 'servis-yonetimi'); ?></option>
													<?php foreach ( $yolcu_tipleri as $tip ): ?>
														<option value="<?php echo esc_attr($tip->id); ?>" <?php selected($yolcu->yolcu_tipi_id ?? 0, $tip->id); ?>>
															<?php echo esc_html($tip->adi); ?>
														</option>
													<?php endforeach; ?>
												</select>
												<a href="<?php echo admin_url('admin.php?page=servis-yolcu-tipleri'); ?>" target="_blank" class="button button-small" style="margin-left: 8px; background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;"><?php esc_html_e('Yolcu Tipleri', 'servis-yonetimi'); ?></a>
											</td>
										</tr>
										<tr>
											<th scope="row" style="padding: 12px 0;">
												<label for="adres" style="font-weight: 600; color: #374151;"><?php esc_html_e('Adres', 'servis-yonetimi'); ?></label>
											</th>
											<td style="padding: 12px 0;">
												<textarea id="adres" name="adres" rows="3" class="large-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;"><?php echo $yolcu ? esc_textarea($yolcu->adres) : ''; ?></textarea>
												<input type="hidden" id="adres_lat" name="adres_lat" value="<?php echo $yolcu ? esc_attr($yolcu->adres_lat) : ''; ?>">
												<input type="hidden" id="adres_lng" name="adres_lng" value="<?php echo $yolcu ? esc_attr($yolcu->adres_lng) : ''; ?>">
												<div id="yolcu-adres-map" style="width: 100%; max-width: 400px; height: 200px; margin-top: 10px; border: 1px solid #d1d5db; border-radius: 4px;"></div>
												<p class="description"><?php esc_html_e('Adresi girince otomatik haritada işaretleme yapar. İşaretçinin yerini değiştirebilirsiniz.', 'servis-yonetimi'); ?></p>
											</td>
										</tr>
										<tr>
											<th scope="row" style="padding: 12px 0;">
												<label for="notlar" style="font-weight: 600; color: #374151;"><?php esc_html_e('Notlar', 'servis-yonetimi'); ?></label>
											</th>
											<td style="padding: 12px 0;">
												<textarea id="notlar" name="notlar" rows="4" class="large-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;"><?php echo $yolcu ? esc_textarea($yolcu->notlar) : ''; ?></textarea>
											</td>
										</tr>
									</table>
								</div>
							</div>

							<!-- Servis Atamaları -->
							<div class="postbox" style="box-shadow: 0 1px 3px rgba(0,0,0,.05); border: 1px solid #e3e7f4; margin-bottom: 20px;">
								<h2 class="hndle">
									<span><?php esc_html_e('Servis Atamaları', 'servis-yonetimi'); ?></span>
								</h2>
								<div class="inside" style="padding: 20px;">
									<table class="form-table" style="margin-top: 0;">
										<tr>
											<th scope="row" style="padding: 12px 0;">
												<label for="gidis_servis_id" style="font-weight: 600; color: #374151;"><?php esc_html_e('Gidiş Servisi', 'servis-yonetimi'); ?></label>
											</th>
											<td style="padding: 12px 0;">
												<select id="gidis_servis_id" name="gidis_servis_id" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;">
													<option value=""><?php esc_html_e('-- Seçiniz --', 'servis-yonetimi'); ?></option>
													<?php 
													foreach ( $servisler as $servis ): 
														// Araç kapasitesi
														$arac = $servis->arac_id ? arac_get_by_id($servis->arac_id) : null;
														$kapasite_asil = $arac ? intval($arac->kapasite_asil) : 0;
														$kapasite_yedek = $arac ? intval($arac->kapasite_yedek) : 0;
														$kapasite_toplam = $kapasite_asil + $kapasite_yedek;
														
														// Gidiş yolcu sayısı
														$yolcu_detay = servis_get_yolcu_sayilari_detay($servis->id);
														$gidis_yolcu_sayisi = $yolcu_detay['gidis']['toplam'];
														
														// Kalan kapasite (gidiş için) - negatif olabilir
														$kalan_kapasite = $kapasite_toplam - $gidis_yolcu_sayisi;
														
														$kapasite_bilgisi = '';
														if ( $kapasite_toplam > 0 ) {
															$kapasite_bilgisi = ' (Kalan: ' . $kalan_kapasite . '/' . $kapasite_toplam . ')';
														}
													?>
														<option value="<?php echo esc_attr($servis->id); ?>" <?php selected($atama->gidis_servis_id ?? 0, $servis->id); ?>>
															<?php echo esc_html($servis->servis_no . ' - ' . $servis->hizmet_bolgesi . $kapasite_bilgisi); ?>
														</option>
													<?php endforeach; ?>
												</select>
											</td>
										</tr>
										<tr>
											<th scope="row" style="padding: 12px 0;">
												<label for="donus_servis_id" style="font-weight: 600; color: #374151;"><?php esc_html_e('Dönüş Servisi', 'servis-yonetimi'); ?></label>
											</th>
											<td style="padding: 12px 0;">
												<select id="donus_servis_id" name="donus_servis_id" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;">
													<option value=""><?php esc_html_e('-- Seçiniz --', 'servis-yonetimi'); ?></option>
													<?php 
													foreach ( $servisler as $servis ): 
														// Araç kapasitesi
														$arac = $servis->arac_id ? arac_get_by_id($servis->arac_id) : null;
														$kapasite_asil = $arac ? intval($arac->kapasite_asil) : 0;
														$kapasite_yedek = $arac ? intval($arac->kapasite_yedek) : 0;
														$kapasite_toplam = $kapasite_asil + $kapasite_yedek;
														
														// Dönüş yolcu sayısı
														$yolcu_detay = servis_get_yolcu_sayilari_detay($servis->id);
														$donus_yolcu_sayisi = $yolcu_detay['donus']['toplam'];
														
														// Kalan kapasite (dönüş için) - negatif olabilir
														$kalan_kapasite = $kapasite_toplam - $donus_yolcu_sayisi;
														
														$kapasite_bilgisi = '';
														if ( $kapasite_toplam > 0 ) {
															$kapasite_bilgisi = ' (Kalan: ' . $kalan_kapasite . '/' . $kapasite_toplam . ')';
														}
													?>
														<option value="<?php echo esc_attr($servis->id); ?>" <?php selected($atama->donus_servis_id ?? 0, $servis->id); ?>>
															<?php echo esc_html($servis->servis_no . ' - ' . $servis->hizmet_bolgesi . $kapasite_bilgisi); ?>
														</option>
													<?php endforeach; ?>
												</select>
												<p class="description"><?php esc_html_e('Gidiş ve dönüş için farklı servisler seçebilirsiniz.', 'servis-yonetimi'); ?></p>
											</td>
										</tr>
										<tr>
											<th scope="row" style="padding: 12px 0;">
												<label for="bindi_nokta" style="font-weight: 600; color: #374151;"><?php esc_html_e('Bindi Noktası', 'servis-yonetimi'); ?></label>
											</th>
											<td style="padding: 12px 0;">
												<input type="text" id="bindi_nokta" name="bindi_nokta" value="<?php echo $atama ? esc_attr($atama->bindi_nokta) : ''; ?>" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;">
												<p class="description"><?php esc_html_e('Yolcunun bindiği nokta.', 'servis-yonetimi'); ?></p>
											</td>
										</tr>
										<tr>
											<th scope="row" style="padding: 12px 0;">
												<label for="indi_nokta" style="font-weight: 600; color: #374151;"><?php esc_html_e('İndi Noktası', 'servis-yonetimi'); ?></label>
											</th>
											<td style="padding: 12px 0;">
												<input type="text" id="indi_nokta" name="indi_nokta" value="<?php echo $atama ? esc_attr($atama->indi_nokta) : ''; ?>" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;">
												<p class="description"><?php esc_html_e('Yolcunun indiği nokta.', 'servis-yonetimi'); ?></p>
											</td>
										</tr>
										<tr>
											<th scope="row" style="padding: 12px 0;">
												<label for="atama_notlar" style="font-weight: 600; color: #374151;"><?php esc_html_e('Atama Notları', 'servis-yonetimi'); ?></label>
											</th>
											<td style="padding: 12px 0;">
												<textarea id="atama_notlar" name="atama_notlar" rows="3" class="large-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;"><?php echo $atama ? esc_textarea($atama->notlar) : ''; ?></textarea>
											</td>
										</tr>
									</table>
							</div>
						</div>
					</div>

					<div id="postbox-container-1" class="postbox-container">
						<!-- Kaydet Butonu -->
						<div class="postbox" style="box-shadow: 0 1px 3px rgba(0,0,0,.05); border: 1px solid #e3e7f4; position: sticky; top: 20px;">
							<div class="inside" style="padding: 20px;">
								<p class="submit" style="margin: 0;">
									<button type="submit" class="button button-primary button-large">
										<?php echo $is_edit ? esc_html__('Güncelle', 'servis-yonetimi') : esc_html__('Kaydet', 'servis-yonetimi'); ?>
									</button>
									<a href="<?php echo admin_url('admin.php?page=servis-yolcu-listesi'); ?>" class="button button-large" style="width: 100%; padding: 12px; font-size: 14px; margin-top: 10px; text-align: center; display: block; box-sizing: border-box; background: #f3f4f6; border-color: #d1d5db; color: #374151; font-weight: 500;">
										<?php esc_html_e('İptal', 'servis-yonetimi'); ?>
									</a>
								</p>
							</div>
						</div>
					</div>
				</div>
			</div>
			</form>
			
			<script>
			jQuery(document).ready(function($) {
				// Çalışan arama AJAX
				var calisanAramaTimeout;
				$('#calisan_ara').on('input', function() {
					var arama = $(this).val().trim();
					clearTimeout(calisanAramaTimeout);
					
					if ( arama.length < 3 ) {
						$('#calisan_ara_sonuclari').hide().empty();
						$('#user_id').val('');
						if ( arama.length > 0 ) {
							$('#calisan_ara_sonuclari').html('<div style="padding: 10px; color: #6b7280; text-align: center;">En az 3 karakter giriniz...</div>').show();
						}
						return;
					}
					
					calisanAramaTimeout = setTimeout(function() {
						$('#calisan_ara_sonuclari').html('<div style="padding: 10px; color: #6b7280; text-align: center;">Aranıyor...</div>').show();
						
						$.ajax({
							url: ajaxurl,
							type: 'POST',
							data: {
								action: 'calisan_ara',
								arama: arama,
								nonce: '<?php echo wp_create_nonce('calisan_ara'); ?>'
							},
							timeout: 30000, // 30 saniye timeout (2000 kullanıcı için)
							success: function(response) {
								// WordPress AJAX response yapısı: {success: true, data: {...}}
								// data içinde tekrar data var: {success: true, data: {data: [...]}}
								var users = null;
								if ( response && response.success ) {
									if ( response.data && response.data.data && Array.isArray(response.data.data) ) {
										users = response.data.data;
									} else if ( response.data && Array.isArray(response.data) ) {
										users = response.data;
									}
								}
								
								if ( users && users.length > 0 ) {
									var html = '';
									users.forEach(function(user) {
										var displayText = user.display_name || user.user_login || '';
										var emailText = user.user_email || '';
										var loginText = user.user_login ? ' (' + user.user_login + ')' : '';
										
										html += '<div class="calisan-ara-item" data-user-id="' + user.id + '" style="padding: 10px; cursor: pointer; border-bottom: 1px solid #e5e7eb;" onmouseover="this.style.background=\'#f3f4f6\'" onmouseout="this.style.background=\'#fff\'">';
										html += '<strong>' + displayText + loginText + '</strong><br>';
										if ( emailText ) {
											html += '<small style="color: #6b7280;">' + emailText + '</small>';
										}
										html += '</div>';
									});
									$('#calisan_ara_sonuclari').html(html).show();
								} else {
									$('#calisan_ara_sonuclari').html('<div style="padding: 10px; color: #6b7280;">Sonuç bulunamadı.</div>').show();
								}
							},
							error: function(xhr, status, error) {
								// Timeout durumunda response'u kontrol et
								if ( status === 'timeout' && xhr.responseJSON ) {
									var response = xhr.responseJSON;
									var users = null;
									if ( response && response.success ) {
										if ( response.data && response.data.data && Array.isArray(response.data.data) ) {
											users = response.data.data;
										} else if ( response.data && Array.isArray(response.data) ) {
											users = response.data;
										}
									}
									
									if ( users && users.length > 0 ) {
										var html = '';
										users.forEach(function(user) {
											var displayText = user.display_name || user.user_login || '';
											var emailText = user.user_email || '';
											var loginText = user.user_login ? ' (' + user.user_login + ')' : '';
											
											html += '<div class="calisan-ara-item" data-user-id="' + user.id + '" style="padding: 10px; cursor: pointer; border-bottom: 1px solid #e5e7eb;" onmouseover="this.style.background=\'#f3f4f6\'" onmouseout="this.style.background=\'#fff\'">';
											html += '<strong>' + displayText + loginText + '</strong><br>';
											if ( emailText ) {
												html += '<small style="color: #6b7280;">' + emailText + '</small>';
											}
											html += '</div>';
										});
										$('#calisan_ara_sonuclari').html(html).show();
										return;
									}
								}
								
								var errorMsg = 'Arama sırasında bir hata oluştu.';
								if ( xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message ) {
									errorMsg = xhr.responseJSON.data.message;
								} else if ( status === 'timeout' ) {
									errorMsg = 'Arama zaman aşımına uğradı. Lütfen tekrar deneyin.';
								}
								$('#calisan_ara_sonuclari').html('<div style="padding: 10px; color: #dc2626;">' + errorMsg + '</div>').show();
							}
						});
					}, 500); // Debounce süresini 500ms'ye çıkardık
				});
				
				// Çalışan seçildiğinde
				$(document).on('click', '.calisan-ara-item', function() {
					var $item = $(this);
					var userId = $item.data('user-id');
					var userName = $item.find('strong').text().replace(/\s*\([^)]*\)\s*$/, ''); // Parantez içindeki kullanıcı adını kaldır
					var userEmail = $item.find('small').text().trim();
					
					// Hemen input alanlarını doldur (AJAX'tan önce)
					$('#user_id').val(userId);
					$('#calisan_ara').val(userName.trim());
					$('#calisan_ara_sonuclari').hide();
					
					// Eğer adı soyadı boşsa, seçilen ismi hemen doldur
					if ( ! $('#adi_soyadi').val() ) {
						$('#adi_soyadi').val(userName.trim());
					}
					
					// E-posta alanını doldur
					if ( userEmail ) {
						$('#yolcu_email').val(userEmail);
					}
					
					// Kullanıcı bilgilerini arka planda getir (güncelleme için)
					$.ajax({
							url: ajaxurl,
							type: 'POST',
							data: {
								action: 'get_wp_user_info',
								user_id: userId,
								nonce: '<?php echo wp_create_nonce('get_wp_user_info'); ?>'
							},
							success: function(response) {
								if ( response.success && response.data ) {
									// Sadece boş alanları doldur, kullanıcı zaten değer girmişse değiştirme
									if ( ! $('#adi_soyadi').val() ) {
										$('#adi_soyadi').val(response.data.display_name || '');
									}
									// E-posta alanını güncelle (eğer boşsa veya AJAX'tan gelen e-posta daha güncel ise)
									if ( response.data.user_email && ( ! $('#yolcu_email').val() || $('#yolcu_email').val() !== response.data.user_email ) ) {
										$('#yolcu_email').val(response.data.user_email);
									}
									
									// AD/LDAP veya BuddyPress'ten gelen alanları doldur (boşsa)
									if ( response.data.sirket && ! $('#sirket').val() ) {
										$('#sirket').val(response.data.sirket);
									}
									if ( response.data.departman && ! $('#departman').val() ) {
										$('#departman').val(response.data.departman);
									}
									if ( response.data.bolum && ! $('#bolum').val() ) {
										$('#bolum').val(response.data.bolum);
									}
									if ( response.data.gorev && ! $('#gorev').val() ) {
										$('#gorev').val(response.data.gorev);
									}
									if ( response.data.unvan && ! $('#unvan').val() ) {
										$('#unvan').val(response.data.unvan);
									}
								}
							}
						});
				});
				
				// Dışarı tıklandığında sonuçları gizle
				$(document).on('click', function(e) {
					if ( !$(e.target).closest('#calisan_ara, #calisan_ara_sonuclari').length ) {
						$('#calisan_ara_sonuclari').hide();
					}
				});
				
				// Telefon formatı (+90 523 000 00 00)
				$('#iletisim').on('input', function() {
					var value = $(this).val().replace(/\D/g, '');
					if ( value.length > 0 ) {
						if ( value.startsWith('90') ) {
							value = value.substring(2);
						}
						if ( value.length > 0 ) {
							var formatted = '+90';
							if ( value.length > 0 ) {
								formatted += ' ' + value.substring(0, 3);
							}
							if ( value.length > 3 ) {
								formatted += ' ' + value.substring(3, 6);
							}
							if ( value.length > 6 ) {
								formatted += ' ' + value.substring(6, 8);
							}
							if ( value.length > 8 ) {
								formatted += ' ' + value.substring(8, 10);
							}
							$(this).val(formatted);
						}
					}
				});
				
				// Harita başlatma fonksiyonu
				function initYolcuAdresMap() {
					if ( typeof google === 'undefined' || ! google.maps || ! google.maps.Map ) {
						// API henüz yüklenmemiş, tekrar dene
						setTimeout(initYolcuAdresMap, 100);
						return;
					}
					
					var mapCenter = {lat: 41.0082, lng: 28.9784}; // İstanbul
					<?php if ( $yolcu && $yolcu->adres_lat && $yolcu->adres_lng ): ?>
					mapCenter = {lat: <?php echo floatval($yolcu->adres_lat); ?>, lng: <?php echo floatval($yolcu->adres_lng); ?>};
					<?php endif; ?>
					
					var map = new google.maps.Map(document.getElementById('yolcu-adres-map'), {
						zoom: 15,
						center: mapCenter,
						mapTypeId: 'roadmap',
						mapTypeControl: false,
						streetViewControl: false,
						fullscreenControl: false
					});
					
					var marker = null;
					var calisanMarkerGorsel = <?php 
						$calisan_marker_gorsel = get_option('servis_yonetimi_maps_calisan_marker_gorsel', 0);
						$calisan_marker_gorsel_url = $calisan_marker_gorsel ? wp_get_attachment_image_url($calisan_marker_gorsel, 'full') : '';
						echo json_encode($calisan_marker_gorsel_url); 
					?>;
					var calisanMarkerBoyut = <?php echo intval(get_option('servis_yonetimi_maps_calisan_marker_boyut', 50)); ?>;
					
					function createMarker(position) {
						var markerIcon = null;
						if ( calisanMarkerGorsel ) {
							markerIcon = {
								url: calisanMarkerGorsel,
								scaledSize: new google.maps.Size(calisanMarkerBoyut, calisanMarkerBoyut),
								anchor: new google.maps.Point(calisanMarkerBoyut / 2, calisanMarkerBoyut)
							};
						}
						return new google.maps.Marker({
							position: position,
							map: map,
							draggable: true,
							icon: markerIcon
						});
					}
					
					<?php if ( $yolcu && $yolcu->adres_lat && $yolcu->adres_lng ): ?>
					marker = createMarker(mapCenter);
					<?php endif; ?>
					
					// Harita tıklama ile marker ekle
					map.addListener('click', function(e) {
						if ( marker ) {
							marker.setPosition(e.latLng);
						} else {
							marker = createMarker(e.latLng);
						}
						$('#adres_lat').val(e.latLng.lat());
						$('#adres_lng').val(e.latLng.lng());
					});
					
					// Marker sürüklendiğinde koordinatları güncelle
					if ( marker ) {
						marker.addListener('dragend', function(e) {
							$('#adres_lat').val(e.latLng.lat());
							$('#adres_lng').val(e.latLng.lng());
						});
					}
					
					// Adres geocoding (adres yazıldığında otomatik pin at)
					var geocoder = new google.maps.Geocoder();
					var geocodeTimeout;
					$('#adres').on('input', function() {
						clearTimeout(geocodeTimeout);
						var address = $(this).val();
						if ( address && address.length > 5 ) {
							geocodeTimeout = setTimeout(function() {
								geocoder.geocode({address: address}, function(results, status) {
									if ( status === 'OK' && results[0] ) {
										var location = results[0].geometry.location;
										map.setCenter(location);
										map.setZoom(15);
										if ( marker ) {
											marker.setPosition(location);
										} else {
											marker = createMarker(location);
											marker.addListener('dragend', function(e) {
												$('#adres_lat').val(e.latLng.lat());
												$('#adres_lng').val(e.latLng.lng());
											});
										}
										$('#adres_lat').val(location.lat());
										$('#adres_lng').val(location.lng());
									}
								});
							}, 500); // 500ms bekle
						}
					});
				}
				
				// Harita başlatmayı dene
				initYolcuAdresMap();
			});
			</script>
		<?php else: ?>
			<!-- Liste Görünümü -->
			<form method="get" action="" style="margin-bottom: 20px;">
				<input type="hidden" name="page" value="servis-yolcu-listesi">
				<div class="servis-filters-bar">
					<div class="servis-filter-item">
						<label for="hizmet_bolgesi"><?php esc_html_e('Hizmet Bölgesi', 'servis-yonetimi'); ?></label>
						<select id="hizmet_bolgesi" name="hizmet_bolgesi">
							<option value=""><?php esc_html_e('-- Tümü --', 'servis-yonetimi'); ?></option>
							<?php foreach ( $hizmet_bolgeleri as $bolge ): ?>
								<option value="<?php echo esc_attr($bolge->adi); ?>" <?php selected($hizmet_bolgesi_filter, $bolge->adi); ?>>
									<?php echo esc_html($bolge->adi); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="servis-filter-item">
						<label for="servis_id"><?php esc_html_e('Servis', 'servis-yonetimi'); ?></label>
						<select id="servis_id" name="servis_id">
							<option value=""><?php esc_html_e('-- Tümü --', 'servis-yonetimi'); ?></option>
							<?php foreach ( $servisler as $servis ): ?>
								<option value="<?php echo esc_attr($servis->id); ?>" <?php selected($servis_id_filter, $servis->id); ?>>
									<?php echo esc_html($servis->servis_no . ' - ' . $servis->hizmet_bolgesi); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="servis-filter-item">
						<label for="yolcu_tipi_id"><?php esc_html_e('Yolcu Tipi', 'servis-yonetimi'); ?></label>
						<select id="yolcu_tipi_id" name="yolcu_tipi_id">
							<option value=""><?php esc_html_e('-- Tümü --', 'servis-yonetimi'); ?></option>
							<option value="-1" <?php selected(isset($_GET['yolcu_tipi_id']) && $_GET['yolcu_tipi_id'] === '-1', true); ?>><?php esc_html_e('Belirsiz', 'servis-yonetimi'); ?></option>
							<?php foreach ( $yolcu_tipleri as $tip ): ?>
								<option value="<?php echo esc_attr($tip->id); ?>" <?php selected(isset($_GET['yolcu_tipi_id']) ? intval($_GET['yolcu_tipi_id']) : 0, $tip->id); ?>>
									<?php echo esc_html($tip->adi); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="servis-filter-item">
						<label for="s"><?php esc_html_e('Ara', 'servis-yonetimi'); ?></label>
						<input type="text" id="s" name="s" value="<?php echo isset($_GET['s']) ? esc_attr($_GET['s']) : ''; ?>" placeholder="<?php esc_attr_e('Ad, Soyad, Şirket, İletişim...', 'servis-yonetimi'); ?>">
					</div>
					<div class="servis-filter-item servis-filter-button">
						<div style="display: flex; gap: 8px;">
							<button type="submit" class="button"><?php esc_html_e('Filtrele', 'servis-yonetimi'); ?></button>
							<?php if ( $hizmet_bolgesi_filter || $servis_id_filter || (isset($_GET['yolcu_tipi_id']) && intval($_GET['yolcu_tipi_id']) > 0) || (isset($_GET['s']) && !empty($_GET['s'])) ): ?>
								<a href="<?php echo admin_url('admin.php?page=servis-yolcu-listesi'); ?>" class="button" style="background: #f3f4f6; border-color: #d1d5db; color: #374151; text-decoration: none;"><?php esc_html_e('Temizle', 'servis-yonetimi'); ?></a>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</form>

			<!-- Accordion Yapısı -->
			<div class="yolcu-accordion-wrapper" style="margin-top: 20px;">
				<?php if ( empty($servisler) ): ?>
					<div style="text-align: center; padding: 40px; background: #fff; border: 1px solid #e3e7f4; border-radius: 8px;">
						<p style="color: #6b7280; font-size: 16px;"><?php esc_html_e('Servis bulunamadı.', 'servis-yonetimi'); ?></p>
					</div>
				<?php else: ?>
					<?php 
					// Servisleri hizmet bölgesine göre grupla
					$grouped_servisler = array();
					foreach ( $servisler as $servis ) {
						$bolge = $servis->hizmet_bolgesi ?: __('Belirsiz', 'servis-yonetimi');
						if ( ! isset($grouped_servisler[$bolge]) ) {
							$grouped_servisler[$bolge] = array();
						}
						$grouped_servisler[$bolge][] = $servis;
					}
					
					// Hizmet bölgelerine göre sırala
					ksort($grouped_servisler);
					
					foreach ( $grouped_servisler as $bolge => $bolge_servisleri ): 
						// Servis numarasına göre sırala
						usort($bolge_servisleri, function($a, $b) {
							return strnatcmp($a->servis_no, $b->servis_no);
						});
					?>
						<div class="yolcu-accordion-bolge" style="margin-bottom: 20px;">
							<h2 style="margin: 0 0 10px 0; padding: 12px 16px; background: #f3f4f6; border: 1px solid #e3e7f4; border-radius: 6px; font-size: 16px; font-weight: 600; color: #374151;">
								<?php echo esc_html($bolge); ?>
							</h2>
							
							<?php foreach ( $bolge_servisleri as $servis ): 
								$yolcu_sayisi = isset($servis_yolcu_sayilari[$servis->id]) ? $servis_yolcu_sayilari[$servis->id] : array('gidis' => 0, 'donus' => 0, 'toplam' => 0);
								$accordion_id = 'servis-' . $servis->id;
							?>
								<div class="yolcu-accordion-item" style="margin-bottom: 8px; border: 1px solid #e3e7f4; border-radius: 6px; background: #fff;">
									<div class="yolcu-accordion-header" data-servis-id="<?php echo esc_attr($servis->id); ?>" style="padding: 14px 16px; cursor: pointer; display: flex; justify-content: space-between; align-items: center; transition: background-color 0.2s;" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background='#fff'">
										<div style="flex: 1;">
											<strong style="font-size: 15px; color: #111827;"><?php echo esc_html($servis->servis_no); ?></strong>
											<span style="margin-left: 12px; color: #6b7280; font-size: 14px;"><?php echo esc_html($servis->hizmet_bolgesi); ?></span>
										</div>
										<div style="display: flex; align-items: center; gap: 16px;">
											<span style="color: #6b7280; font-size: 13px;">
												<?php 
												if ( $yolcu_sayisi['toplam'] > 0 ) {
													printf(__('Gidiş: %d, Dönüş: %d', 'servis-yonetimi'), $yolcu_sayisi['gidis'], $yolcu_sayisi['donus']);
												} else {
													esc_html_e('Yolcu yok', 'servis-yonetimi');
												}
												?>
											</span>
											<span class="yolcu-accordion-icon" style="font-size: 18px; color: #6b7280; transition: transform 0.3s;">▼</span>
										</div>
									</div>
									<div class="yolcu-accordion-content" id="<?php echo esc_attr($accordion_id); ?>" style="display: none; padding: 0; border-top: 1px solid #e3e7f4;">
										<div class="yolcu-accordion-loading" style="padding: 40px; text-align: center; color: #6b7280;">
											<span style="display: inline-block; width: 20px; height: 20px; border: 3px solid #e3e7f4; border-top-color: var(--servis-primary, #0033A1); border-radius: 50%; animation: spin 0.8s linear infinite;"></span>
											<span style="margin-left: 12px;"><?php esc_html_e('Yükleniyor...', 'servis-yonetimi'); ?></span>
										</div>
										<div class="yolcu-accordion-table" style="display: none;"></div>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
			
			<div style="display: flex; gap: 8px; margin-top: 20px;">
				<?php
				$export_url_params = array(
					'page' => 'servis-yolcu-listesi',
					'export' => 'excel'
				);
				if ( $hizmet_bolgesi_filter ) $export_url_params['hizmet_bolgesi'] = $hizmet_bolgesi_filter;
				if ( $servis_id_filter ) $export_url_params['servis_id'] = $servis_id_filter;
				if ( isset($_GET['yolcu_tipi_id']) && $_GET['yolcu_tipi_id'] !== '' ) $export_url_params['yolcu_tipi_id'] = sanitize_text_field($_GET['yolcu_tipi_id']);
				if ( isset($_GET['s']) && !empty($_GET['s']) ) $export_url_params['s'] = sanitize_text_field($_GET['s']);
				?>
				<a href="<?php echo admin_url('admin.php?' . http_build_query($export_url_params)); ?>" class="button button-primary" style="background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;"><?php esc_html_e('Excel Aktar', 'servis-yonetimi'); ?></a>
				<?php
				$export_url_params['export'] = 'pdf';
				?>
				<a href="<?php echo admin_url('admin.php?' . http_build_query($export_url_params)); ?>" class="button button-primary" style="background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;"><?php esc_html_e('PDF Aktar', 'servis-yonetimi'); ?></a>
			</div>
		<?php endif; ?>
	</div>
	
	<?php if ( ! $show_form ): ?>
	<style>
		@keyframes spin {
			to { transform: rotate(360deg); }
		}
		.yolcu-accordion-item.active .yolcu-accordion-icon {
			transform: rotate(180deg);
		}
		.yolcu-accordion-table table {
			width: 100%;
			border-collapse: collapse;
		}
		.yolcu-accordion-table table th,
		.yolcu-accordion-table table td {
			padding: 10px 12px;
			text-align: left;
			border-bottom: 1px solid #e3e7f4;
		}
		.yolcu-accordion-table table th {
			background: #f9fafb;
			font-weight: 600;
			color: #374151;
			font-size: 13px;
		}
		.yolcu-accordion-table table tbody tr:hover {
			background: #f9fafb;
		}
	</style>
	<script>
	jQuery(document).ready(function($) {
		var yuklenenServisler = {}; // Cache için
		
		// Accordion header tıklama
		$('.yolcu-accordion-header').on('click', function() {
			var $header = $(this);
			var $item = $header.closest('.yolcu-accordion-item');
			var $content = $item.find('.yolcu-accordion-content');
			var servisId = $header.data('servis-id');
			
			// Aç/kapa
			if ( $item.hasClass('active') ) {
				$item.removeClass('active');
				$content.slideUp(300);
			} else {
				// Diğer açık itemları kapat
				$('.yolcu-accordion-item.active').removeClass('active').find('.yolcu-accordion-content').slideUp(300);
				
				$item.addClass('active');
				$content.slideDown(300);
				
				// Yolcuları yükle (eğer daha önce yüklenmemişse)
				if ( ! yuklenenServisler[servisId] ) {
					loadServisYolculari(servisId, $content);
				}
			}
		});
		
		// Servis yolcularını yükle
		function loadServisYolculari(servisId, $content) {
			var $loading = $content.find('.yolcu-accordion-loading');
			var $table = $content.find('.yolcu-accordion-table');
			
			$loading.show();
			$table.hide().empty();
			
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'servis_yolcular_getir',
					servis_id: servisId,
					yon: 'her_ikisi',
					nonce: '<?php echo wp_create_nonce('servis_yonetimi_nonce'); ?>'
				},
				success: function(response) {
					$loading.hide();
					
					if ( response.success && response.data && response.data.yolcular ) {
						var yolcular = response.data.yolcular;
						
						if ( yolcular.length === 0 ) {
							$table.html('<div style="padding: 40px; text-align: center; color: #6b7280;"><?php esc_html_e('Bu serviste yolcu bulunmamaktadır.', 'servis-yonetimi'); ?></div>').show();
						} else {
							var html = '<table class="wp-list-table widefat fixed striped">';
							html += '<thead><tr>';
							html += '<th><?php esc_html_e('Adı Soyadı', 'servis-yonetimi'); ?></th>';
							html += '<th><?php esc_html_e('Telefon', 'servis-yonetimi'); ?></th>';
							html += '<th><?php esc_html_e('E-posta', 'servis-yonetimi'); ?></th>';
							html += '<th><?php esc_html_e('Gidiş Servisi', 'servis-yonetimi'); ?></th>';
							html += '<th><?php esc_html_e('Dönüş Servisi', 'servis-yonetimi'); ?></th>';
							html += '<th><?php esc_html_e('Bindi Noktası', 'servis-yonetimi'); ?></th>';
							html += '<th><?php esc_html_e('İndi Noktası', 'servis-yonetimi'); ?></th>';
							html += '<th><?php esc_html_e('Atama Notları', 'servis-yonetimi'); ?></th>';
							html += '<th style="width: 150px;"><?php esc_html_e('İşlemler', 'servis-yonetimi'); ?></th>';
							html += '</tr></thead>';
							html += '<tbody>';
							
							yolcular.forEach(function(y) {
								html += '<tr>';
								html += '<td><strong>' + escapeHtml(y.adi_soyadi) + '</strong></td>';
								html += '<td>' + (y.iletisim ? escapeHtml(y.iletisim) : '-') + '</td>';
								html += '<td>' + (y.email ? escapeHtml(y.email) : '-') + '</td>';
								html += '<td>' + (y.gidis_servis_no ? escapeHtml(y.gidis_servis_no) : '-') + '</td>';
								html += '<td>' + (y.donus_servis_no ? escapeHtml(y.donus_servis_no) : '-') + '</td>';
								html += '<td>' + (y.bindi_nokta ? escapeHtml(y.bindi_nokta) : '-') + '</td>';
								html += '<td>' + (y.indi_nokta ? escapeHtml(y.indi_nokta) : '-') + '</td>';
								html += '<td>' + (y.atama_notlar ? escapeHtml(y.atama_notlar) : '-') + '</td>';
								html += '<td>';
								html += '<div style="display: flex; gap: 8px;">';
								html += '<a href="<?php echo admin_url('admin.php?page=servis-yolcu-listesi&id='); ?>' + y.id + '" class="button button-small" style="background: var(--servis-primary); border-color: var(--servis-primary); color: #fff; box-shadow: none;"><?php esc_html_e('Düzenle', 'servis-yonetimi'); ?></a>';
								html += '<form method="post" action="" style="display: inline; margin: 0;" onsubmit="return confirm(\'<?php esc_attr_e('Bu yolcuyu silmek istediğinizden emin misiniz?', 'servis-yonetimi'); ?>\');">';
								html += '<?php wp_nonce_field('yolcu_save', 'yolcu_nonce'); ?>';
								html += '<input type="hidden" name="action" value="yolcu_sil">';
								html += '<input type="hidden" name="yolcu_id" value="' + y.id + '">';
								html += '<button type="submit" class="button button-small yolcu-sil"><?php esc_html_e('Sil', 'servis-yonetimi'); ?></button>';
								html += '</form>';
								html += '</div>';
								html += '</td>';
								html += '</tr>';
							});
							
							html += '</tbody></table>';
							$table.html(html).show();
						}
						
						// Cache'e kaydet
						yuklenenServisler[servisId] = true;
					} else {
						$table.html('<div style="padding: 40px; text-align: center; color: #dc2626;"><?php esc_html_e('Yolcular yüklenirken bir hata oluştu.', 'servis-yonetimi'); ?></div>').show();
					}
				},
				error: function() {
					$loading.hide();
					$table.html('<div style="padding: 40px; text-align: center; color: #dc2626;"><?php esc_html_e('Yolcular yüklenirken bir hata oluştu.', 'servis-yonetimi'); ?></div>').show();
				}
			});
		}
		
		// HTML escape fonksiyonu
		function escapeHtml(text) {
			var map = {
				'&': '&amp;',
				'<': '&lt;',
				'>': '&gt;',
				'"': '&quot;',
				"'": '&#039;'
			};
			return (text || '').replace(/[&<>"']/g, function(m) { return map[m]; });
		}
	});
	</script>
	<?php endif; ?>
	</div>
	<?php
}

