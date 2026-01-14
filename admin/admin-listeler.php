<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Admin: Servis Listesi Sayfası
 */

// Export işlemi - admin_init hook'unda çalıştır
add_action('admin_init', 'servis_yonetimi_handle_servis_export');
function servis_yonetimi_handle_servis_export() {
	if ( isset($_GET['page']) && $_GET['page'] === 'servis-yonetimi' && isset($_GET['export']) && in_array($_GET['export'], array('excel', 'pdf')) ) {
		servis_yonetimi_servis_export($_GET['export']);
		exit;
	}
}

/**
 * Servis listesi export fonksiyonu
 */
function servis_yonetimi_servis_export($format = 'excel') {
	if ( ! servis_yonetimi_current_user_can('view_servisler') ) {
		wp_die(__('Bu işlem için yetkiniz yok.', 'servis-yonetimi'));
	}
	
	global $wpdb;
	$table = $wpdb->prefix . 'servisler';
	
	// Filtreleme parametreleri
	$durum = isset($_GET['durum']) ? sanitize_text_field($_GET['durum']) : '';
	$hizmet_bolgesi = isset($_GET['hizmet_bolgesi']) ? sanitize_text_field($_GET['hizmet_bolgesi']) : '';
	$search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
	
	// Servisleri getir
	$args = array();
	if ( $durum ) $args['durum'] = $durum;
	if ( $hizmet_bolgesi ) $args['hizmet_bolgesi'] = $hizmet_bolgesi;
	if ( $search ) $args['search'] = $search;
	
	$servisler = servis_get_all($durum, $args);
	
	// Hizmet bölgesine göre grupla ve her grup içinde servis no'ya göre sırala
	$grouped_servisler = array();
	foreach ( $servisler as $servis ) {
		$bolge = $servis->hizmet_bolgesi;
		if ( ! isset($grouped_servisler[$bolge]) ) {
			$grouped_servisler[$bolge] = array();
		}
		$grouped_servisler[$bolge][] = $servis;
	}
	
	foreach ( $grouped_servisler as $bolge => $servisler_list ) {
		usort($grouped_servisler[$bolge], function($a, $b) {
			return strnatcmp($a->servis_no, $b->servis_no);
		});
	}
	
	$servisler = array();
	ksort($grouped_servisler);
	foreach ( $grouped_servisler as $bolge_servisler ) {
		$servisler = array_merge($servisler, $bolge_servisler);
	}
	
	// Servis bilgilerini hazırla
	require_once SERVIS_YONETIMI_PATH . 'inc/helpers.php';
	require_once SERVIS_YONETIMI_PATH . 'inc/helpers-arac.php';
	require_once SERVIS_YONETIMI_PATH . 'inc/helpers-surucu.php';
	foreach ( $servisler as $servis ) {
		// Gidiş araç ve şoför bilgileri
		$gidis_arac_id = isset($servis->gidis_arac_id) && $servis->gidis_arac_id ? $servis->gidis_arac_id : ($servis->arac_id ?? null);
		$gidis_surucu_id = isset($servis->gidis_surucu_id) && $servis->gidis_surucu_id ? $servis->gidis_surucu_id : ($servis->surucu_id ?? null);
		$gidis_arac = $gidis_arac_id ? arac_get_by_id($gidis_arac_id) : null;
		$gidis_surucu = $gidis_surucu_id ? surucu_get_by_id($gidis_surucu_id) : null;
		
		// Dönüş araç ve şoför bilgileri
		$donus_arac_id = isset($servis->donus_arac_id) && $servis->donus_arac_id ? $servis->donus_arac_id : null;
		$donus_surucu_id = isset($servis->donus_surucu_id) && $servis->donus_surucu_id ? $servis->donus_surucu_id : null;
		$donus_arac = $donus_arac_id ? arac_get_by_id($donus_arac_id) : null;
		$donus_surucu = $donus_surucu_id ? surucu_get_by_id($donus_surucu_id) : null;
		
		// Geriye dönük uyumluluk için
		$arac = $gidis_arac;
		$surucu = $gidis_surucu;
		
		$il = $servis->il_id ? il_get_by_id($servis->il_id) : null;
		$ilce = $servis->ilce_id ? ilce_get_by_id($servis->ilce_id) : null;
		$semt = $servis->semt_id ? semt_get_by_id($servis->semt_id) : null;
		
		// Gidiş araç bilgileri
		$gidis_arac_text = '';
		if ( $gidis_arac ) {
			$marka = mb_ucfirst(mb_strtolower($gidis_arac->marka ?: ''));
			$model = mb_ucfirst(mb_strtolower($gidis_arac->model ?: ''));
			$gidis_arac_text = arac_format_plaka($gidis_arac->plaka) . ' - ' . trim($marka . ' ' . $model) . ' (Gidiş)';
		}
		
		// Dönüş araç bilgileri
		$donus_arac_text = '';
		if ( $donus_arac ) {
			$marka = mb_ucfirst(mb_strtolower($donus_arac->marka ?: ''));
			$model = mb_ucfirst(mb_strtolower($donus_arac->model ?: ''));
			$donus_arac_text = arac_format_plaka($donus_arac->plaka) . ' - ' . trim($marka . ' ' . $model) . ' (Dönüş)';
		}
		
		// Araç plaka (gidiş ve dönüş birleşik)
		$arac_plaka_parts = array();
		if ( $gidis_arac_text ) $arac_plaka_parts[] = $gidis_arac_text;
		if ( $donus_arac_text ) $arac_plaka_parts[] = $donus_arac_text;
		$servis->arac_plaka = ! empty($arac_plaka_parts) ? implode('<br>', $arac_plaka_parts) : '';
		
		// Gidiş sürücü bilgileri
		$gidis_surucu_text = '';
		if ( $gidis_surucu ) {
			$gidis_surucu_text = $gidis_surucu->adi . ' - ' . $gidis_surucu->telefon . ' (Gidiş)';
		}
		
		// Dönüş sürücü bilgileri
		$donus_surucu_text = '';
		if ( $donus_surucu ) {
			$donus_surucu_text = $donus_surucu->adi . ' - ' . $donus_surucu->telefon . ' (Dönüş)';
		}
		
		// Sürücü adı (gidiş ve dönüş birleşik)
		$surucu_adi_parts = array();
		if ( $gidis_surucu_text ) $surucu_adi_parts[] = $gidis_surucu_text;
		if ( $donus_surucu_text ) $surucu_adi_parts[] = $donus_surucu_text;
		$servis->surucu_adi = ! empty($surucu_adi_parts) ? implode('<br>', $surucu_adi_parts) : '';
		
		// Geriye dönük uyumluluk için eski alanlar
		$servis->arac_marka = $arac ? mb_ucfirst(mb_strtolower($arac->marka ?: '')) : '';
		$servis->arac_model = $arac ? mb_ucfirst(mb_strtolower($arac->model ?: '')) : '';
		$servis->arac_yil = $arac ? $arac->yil : '';
		$servis->arac_kapasite = $arac ? ($arac->kapasite_asil . '+' . $arac->kapasite_yedek) : '';
		$servis->surucu_telefon = $surucu ? $surucu->telefon : '';
		$servis->il_adi = $il ? $il->adi : '';
		$servis->ilce_adi = $ilce ? $ilce->adi : '';
		$servis->semt_adi = $semt ? $semt->adi : '';
		
		// Servis tipi
		$servis_tipi_labels = array(
			'gidis' => __('Gidiş', 'servis-yonetimi'),
			'donus' => __('Dönüş', 'servis-yonetimi'),
			'cift' => __('Çift', 'servis-yonetimi'),
		);
		$servis->servis_tipi_text = $servis_tipi_labels[$servis->servis_tipi] ?? $servis->servis_tipi;
		
		// Güzergah bilgisi (durak adları)
		$guzergah_text = '';
		$duraklar = servis_get_duraklari($servis->id, 'her_ikisi');
		if ( ! empty($duraklar) ) {
			$durak_adlari = array();
			foreach ( $duraklar as $durak ) {
				if ( ! empty($durak->durak_adi) ) {
					$durak_adlari[] = $durak->durak_adi;
				}
			}
			if ( ! empty($durak_adlari) ) {
				$guzergah_text = implode(' - ', $durak_adlari);
			}
		}
		$servis->guzergah_text = $guzergah_text;
		
		// Google Maps URL
		$maps_url = '';
		if ( ! empty($servis->guzergah_noktalari) ) {
			$noktalar = json_decode($servis->guzergah_noktalari, true);
			if ( is_array($noktalar) && count($noktalar) >= 2 ) {
				$origin = $noktalar[0];
				$destination = $noktalar[count($noktalar) - 1];
				$maps_url = 'https://www.google.com/maps/dir/?api=1' .
					'&origin=' . urlencode($origin['lat'] . ',' . $origin['lng']) .
					'&destination=' . urlencode($destination['lat'] . ',' . $destination['lng']) .
					'&travelmode=driving';
				
				// Waypoints
				if ( count($noktalar) > 2 ) {
					$waypoints = array();
					for ( $i = 1; $i < count($noktalar) - 1; $i++ ) {
						$waypoints[] = $noktalar[$i]['lat'] . ',' . $noktalar[$i]['lng'];
					}
					if ( ! empty($waypoints) ) {
						$maps_url .= '&waypoints=' . urlencode(implode('|', $waypoints));
					}
				}
			}
		}
		$servis->maps_url = $maps_url;
	}
	
	if ( $format === 'excel' ) {
		// Excel (CSV formatında)
		$filename = 'servis-listesi-' . date('Y-m-d') . '.csv';
		
		header('Content-Type: text/csv; charset=UTF-8');
		header('Content-Disposition: attachment; filename=' . $filename);
		header('Pragma: no-cache');
		header('Expires: 0');
		
		// UTF-8 BOM ekle (Excel için)
		echo "\xEF\xBB\xBF";
		
		$output = fopen('php://output', 'w');
		
		// Başlıklar
		fputcsv($output, array(
			__('Servis Numarası', 'servis-yonetimi'),
			__('Hizmet Bölgesi', 'servis-yonetimi'),
			__('il', 'servis-yonetimi'),
			__('İlçe', 'servis-yonetimi'),
			__('Semt', 'servis-yonetimi'),
			__('Servis Tipi', 'servis-yonetimi'),
			__('Hareket Saati', 'servis-yonetimi'),
			__('Dönüş Saati', 'servis-yonetimi'),
			__('Araç Plakası', 'servis-yonetimi'),
			__('Marka', 'servis-yonetimi'),
			__('Model', 'servis-yonetimi'),
			__('Yıl', 'servis-yonetimi'),
			__('Kapasite', 'servis-yonetimi'),
			__('Sürücü Adı', 'servis-yonetimi'),
			__('Telefon', 'servis-yonetimi'),
			__('Güzergah', 'servis-yonetimi'),
			__('Harita URL', 'servis-yonetimi'),
			__('Notlar', 'servis-yonetimi'),
		), ';');
		
		// Veriler
		foreach ( $servisler as $servis ) {
			// CSV için HTML <br> tag'lerini yeni satır karakterine çevir
			$arac_plaka_csv = str_replace('<br>', "\n", $servis->arac_plaka);
			$surucu_adi_csv = str_replace('<br>', "\n", $servis->surucu_adi);
			
			fputcsv($output, array(
				$servis->servis_no,
				$servis->hizmet_bolgesi,
				$servis->il_adi,
				$servis->ilce_adi,
				$servis->semt_adi,
				$servis->servis_tipi_text,
				substr($servis->hareket_saati, 0, 5),
				$servis->donus_saati ? substr($servis->donus_saati, 0, 5) : '',
				$arac_plaka_csv,
				$servis->arac_marka,
				$servis->arac_model,
				$servis->arac_yil,
				$servis->arac_kapasite,
				$surucu_adi_csv,
				$servis->surucu_telefon,
				$servis->guzergah_text,
				$servis->maps_url,
				$servis->notlar ?: '',
			), ';');
		}
		
		fclose($output);
		exit;
		
	} elseif ( $format === 'pdf' ) {
		// PDF (HTML tabanlı - yatay A4 formatında)
		$filename = 'servis-listesi-' . date('Y-m-d') . '.html';
		
		header('Content-Type: text/html; charset=UTF-8');
		header('Content-Disposition: inline; filename=' . $filename);
		
		echo '<!DOCTYPE html>
<html>
<head>
	<meta charset="UTF-8">
	<title>' . esc_html__('Servis Listesi', 'servis-yonetimi') . '</title>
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
		tr:nth-child(even) { 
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
		}
	</style>
</head>
<body>
	<h1>' . esc_html__('Servis Listesi', 'servis-yonetimi') . '</h1>
	<div class="header-info">' . esc_html__('Tarih:', 'servis-yonetimi') . ' ' . date('d.m.Y H:i') . '</div>
	<table>
		<thead>
			<tr>
				<th>' . esc_html__('Servis Numarası', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Hizmet Bölgesi', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('il', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('İlçe', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Semt', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Servis Tipi', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Hareket Saati', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Dönüş Saati', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Araç Plakası', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Marka', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Model', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Yıl', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Kapasite', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Sürücü Adı', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Telefon', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Güzergah', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Harita URL', 'servis-yonetimi') . '</th>
				<th>' . esc_html__('Notlar', 'servis-yonetimi') . '</th>
			</tr>
		</thead>
		<tbody>';
		
		foreach ( $servisler as $servis ) {
			echo '<tr>
				<td>' . esc_html($servis->servis_no) . '</td>
				<td>' . esc_html($servis->hizmet_bolgesi) . '</td>
				<td>' . esc_html($servis->il_adi ?: '-') . '</td>
				<td>' . esc_html($servis->ilce_adi ?: '-') . '</td>
				<td>' . esc_html($servis->semt_adi ?: '-') . '</td>
				<td>' . esc_html($servis->servis_tipi_text) . '</td>
				<td>' . esc_html(substr($servis->hareket_saati, 0, 5)) . '</td>
				<td>' . esc_html($servis->donus_saati ? substr($servis->donus_saati, 0, 5) : '-') . '</td>
				<td>' . ($servis->arac_plaka ? wp_kses($servis->arac_plaka, array('br' => array())) : '-') . '</td>
				<td>' . esc_html($servis->arac_marka ?: '-') . '</td>
				<td>' . esc_html($servis->arac_model ?: '-') . '</td>
				<td>' . esc_html($servis->arac_yil ?: '-') . '</td>
				<td>' . esc_html($servis->arac_kapasite ?: '-') . '</td>
				<td>' . ($servis->surucu_adi ? wp_kses($servis->surucu_adi, array('br' => array())) : '-') . '</td>
				<td>' . esc_html($servis->surucu_telefon ?: '-') . '</td>
				<td>' . esc_html($servis->guzergah_text ?: '-') . '</td>
				<td>' . ($servis->maps_url ? '<a href="' . esc_url($servis->maps_url) . '" target="_blank">' . esc_html($servis->maps_url) . '</a>' : '-') . '</td>
				<td>' . esc_html($servis->notlar ?: '-') . '</td>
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

function servis_yonetimi_listeler_sayfa() {
	if ( ! servis_yonetimi_current_user_can('view_servisler') ) {
		wp_die(__('Bu sayfaya erişim yetkiniz yok.', 'servis-yonetimi'));
	}

	global $wpdb;
	$table = $wpdb->prefix . 'servisler';

	// Filtreleme ve arama
	$durum = isset($_GET['durum']) ? sanitize_text_field($_GET['durum']) : '';
	$hizmet_bolgesi = isset($_GET['hizmet_bolgesi']) ? sanitize_text_field($_GET['hizmet_bolgesi']) : '';
	$search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
	$paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;

	// Servisleri getir (limit/offset kaldırıldı - tüm servisler alınacak, sıralama için)
	$args = array();
	if ( $durum ) $args['durum'] = $durum;
	if ( $hizmet_bolgesi ) $args['hizmet_bolgesi'] = $hizmet_bolgesi;
	if ( $search ) $args['search'] = $search;

	// Tüm servisleri getir (hizmet bölgesine göre gruplu sıralama için)
	$all_servisler = servis_get_all($durum, $args);
	$total = servis_get_count($durum, $args);
	
	// Hizmet bölgesine göre grupla ve her grup içinde servis no'ya göre sırala
	$grouped_servisler = array();
	foreach ( $all_servisler as $servis ) {
		$bolge = $servis->hizmet_bolgesi;
		if ( ! isset($grouped_servisler[$bolge]) ) {
			$grouped_servisler[$bolge] = array();
		}
		$grouped_servisler[$bolge][] = $servis;
	}
	
	// Her grup içinde servis no'ya göre sırala
	foreach ( $grouped_servisler as $bolge => $servisler ) {
		usort($grouped_servisler[$bolge], function($a, $b) {
			return strnatcmp($a->servis_no, $b->servis_no);
		});
	}
	
	// Hizmet bölgeleri sırasına göre düzleştir
	$servisler = array();
	ksort($grouped_servisler); // Bölge adlarına göre sırala
	foreach ( $grouped_servisler as $bolge_servisler ) {
		$servisler = array_merge($servisler, $bolge_servisler);
	}
	
	// Sayfalama (DEVRE DIŞI) - tüm servisler tek sayfada listelenecek
	$total_pages = 1;

	// Hizmet bölgeleri listesi (filtreleme için - kategori tablosundan)
	$hizmet_bolgeleri = hizmet_bolgesi_get_all('aktif');
	
	// Özet sayılar - Her zaman gerçek servis sayısını kullan
	// $all_servisler zaten filtrelenmiş servisleri içeriyor (filtre yoksa tüm servisler)
	$toplam = count($all_servisler);
	$aktif_count = servis_get_count('aktif');
	$pasif_count = servis_get_count('pasif');
	$bakimda_count = servis_get_count('bakimda');

	?>
	<div class="wrap" style="margin-top: 20px;">
		<h1 class="wp-heading-inline servis-page-title"><?php esc_html_e('Servisler', 'servis-yonetimi'); ?></h1>
		<a href="<?php echo admin_url('admin.php?page=servis-yonetim'); ?>" class="page-title-action"><?php esc_html_e('Yeni Ekle', 'servis-yonetimi'); ?></a>
		<hr class="wp-header-end" style="margin-bottom: 20px;">

		<!-- Özet -->
		<div class="servis-list-summary">
			<div class="servis-summary-item">
				<span class="servis-summary-label"><?php esc_html_e('Toplam', 'servis-yonetimi'); ?></span>
				<span class="servis-count-pill servis-count-pill-primary"><?php echo esc_html($toplam); ?></span>
			</div>
			<div class="servis-summary-item">
				<span class="servis-summary-label"><?php esc_html_e('Aktif', 'servis-yonetimi'); ?></span>
				<span class="servis-count-pill servis-count-pill-success"><?php echo esc_html($aktif_count); ?></span>
			</div>
			<div class="servis-summary-item">
				<span class="servis-summary-label"><?php esc_html_e('Pasif', 'servis-yonetimi'); ?></span>
				<span class="servis-count-pill servis-count-pill-warning"><?php echo esc_html($pasif_count); ?></span>
			</div>
			<div class="servis-summary-item">
				<span class="servis-summary-label"><?php esc_html_e('Bakımda', 'servis-yonetimi'); ?></span>
				<span class="servis-count-pill servis-count-pill-info"><?php echo esc_html($bakimda_count); ?></span>
			</div>
		</div>

		<!-- Filtreleme -->
		<form method="get" action="">
			<input type="hidden" name="page" value="servis-listeler">
			<div class="servis-filters-bar" style="margin-bottom: 20px;">
				<div class="servis-filter-item">
					<label for="durum"><?php esc_html_e('Durum', 'servis-yonetimi'); ?></label>
					<select name="durum" id="durum" onchange="this.form.submit()">
						<option value=""><?php esc_html_e('Tümü', 'servis-yonetimi'); ?></option>
						<option value="aktif" <?php selected($durum, 'aktif'); ?>><?php esc_html_e('Aktif', 'servis-yonetimi'); ?></option>
						<option value="pasif" <?php selected($durum, 'pasif'); ?>><?php esc_html_e('Pasif', 'servis-yonetimi'); ?></option>
						<option value="bakimda" <?php selected($durum, 'bakimda'); ?>><?php esc_html_e('Bakımda', 'servis-yonetimi'); ?></option>
					</select>
				</div>
				<div class="servis-filter-item">
					<label for="hizmet_bolgesi"><?php esc_html_e('Hizmet Bölgesi', 'servis-yonetimi'); ?></label>
					<select name="hizmet_bolgesi" id="hizmet_bolgesi" onchange="this.form.submit()">
						<option value=""><?php esc_html_e('Tümü', 'servis-yonetimi'); ?></option>
						<?php foreach ( $hizmet_bolgeleri as $bolge ): ?>
							<option value="<?php echo esc_attr($bolge->adi); ?>" <?php selected($hizmet_bolgesi, $bolge->adi); ?>><?php echo esc_html($bolge->adi); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="servis-filter-item">
					<label for="s"><?php esc_html_e('Ara', 'servis-yonetimi'); ?></label>
					<input type="search" name="s" id="s" value="<?php echo esc_attr($search); ?>" placeholder="<?php esc_attr_e('Servis no, bölge, lokasyon...', 'servis-yonetimi'); ?>">
				</div>
				<div class="servis-filter-item servis-filter-button">
					<button type="submit" class="button"><?php esc_html_e('Filtrele', 'servis-yonetimi'); ?></button>
					<?php if ( $durum || $hizmet_bolgesi || $search ): ?>
						<a href="<?php echo admin_url('admin.php?page=servis-listeler'); ?>" class="button"><?php esc_html_e('Temizle', 'servis-yonetimi'); ?></a>
					<?php endif; ?>
				</div>
			</div>
		</form>

		<!-- Export Butonları -->
		<div style="display: flex; gap: 8px; margin-bottom: 20px;">
			<?php
			$export_url_params = array(
				'page' => 'servis-yonetimi',
				'export' => 'excel'
			);
			if ( $durum ) $export_url_params['durum'] = $durum;
			if ( $hizmet_bolgesi ) $export_url_params['hizmet_bolgesi'] = $hizmet_bolgesi;
			if ( $search ) $export_url_params['s'] = $search;
			?>
			<a href="<?php echo admin_url('admin.php?' . http_build_query($export_url_params)); ?>" class="button button-primary" style="background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;"><?php esc_html_e('Excel Aktar', 'servis-yonetimi'); ?></a>
			<?php
			$export_url_params['export'] = 'pdf';
			?>
			<a href="<?php echo admin_url('admin.php?' . http_build_query($export_url_params)); ?>" class="button button-primary" style="background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;"><?php esc_html_e('PDF Aktar', 'servis-yonetimi'); ?></a>
		</div>

		<!-- Kart Grid -->
		<?php if ( empty($servisler) ): ?>
			<div class="servis-empty"><?php esc_html_e('Servis bulunamadı.', 'servis-yonetimi'); ?></div>
		<?php else: ?>
			<div class="servis-list-grid">
				<?php foreach ( $servisler as $servis ): 
					// Gidiş araç ve şoför bilgileri
					$gidis_arac_id = isset($servis->gidis_arac_id) && $servis->gidis_arac_id ? $servis->gidis_arac_id : ($servis->arac_id ?? null);
					$gidis_surucu_id = isset($servis->gidis_surucu_id) && $servis->gidis_surucu_id ? $servis->gidis_surucu_id : ($servis->surucu_id ?? null);
					$gidis_arac = $gidis_arac_id ? arac_get_by_id($gidis_arac_id) : null;
					$gidis_surucu = $gidis_surucu_id ? surucu_get_by_id($gidis_surucu_id) : null;
					
					// Dönüş araç ve şoför bilgileri
					$donus_arac_id = isset($servis->donus_arac_id) && $servis->donus_arac_id ? $servis->donus_arac_id : null;
					$donus_surucu_id = isset($servis->donus_surucu_id) && $servis->donus_surucu_id ? $servis->donus_surucu_id : null;
					$donus_arac = $donus_arac_id ? arac_get_by_id($donus_arac_id) : null;
					$donus_surucu = $donus_surucu_id ? surucu_get_by_id($donus_surucu_id) : null;
					
					// Geriye dönük uyumluluk için
					$arac = $gidis_arac;
					$surucu = $gidis_surucu;
					
					$kapasite = servis_kapasite_kontrol($servis->id);
					
					// Gidiş/Dönüş yolcu sayıları ve tipleri
					require_once SERVIS_YONETIMI_PATH . 'inc/helpers-yolcu.php';
					$yolcu_detay = servis_get_yolcu_sayilari_detay($servis->id);
					
					// İl/İlçe/Semt bilgilerini al
					$il = $servis->il_id ? il_get_by_id($servis->il_id) : null;
					$ilce = $servis->ilce_id ? ilce_get_by_id($servis->ilce_id) : null;
					$semt = $servis->semt_id ? semt_get_by_id($servis->semt_id) : null;
				?>
					<div class="servis-list-card">
						<!-- Durum Badge - Sağ Üst Köşe -->
						<span class="servis-durum servis-durum-<?php echo esc_attr($servis->durum); ?> servis-durum-badge">
							<?php
							$durum_labels = array(
								'aktif' => __('Aktif', 'servis-yonetimi'),
								'pasif' => __('Pasif', 'servis-yonetimi'),
								'bakimda' => __('Bakımda', 'servis-yonetimi'),
							);
							echo esc_html($durum_labels[$servis->durum] ?? $servis->durum);
							?>
						</span>
						<div class="servis-list-card-content">
							<!-- Bilgiler -->
							<div class="servis-list-card-info">
								<h3><?php echo esc_html($servis->servis_no . ' - ' . $servis->hizmet_bolgesi); ?></h3>
								<div class="servis-list-meta">
									<?php if ( $il ): ?>
										<div class="row">
											<strong><?php esc_html_e('İl:', 'servis-yonetimi'); ?></strong>
											<span><?php echo esc_html($il->adi); ?></span>
										</div>
									<?php endif; ?>
									<?php if ( $ilce ): ?>
										<div class="row">
											<strong><?php esc_html_e('İlçe:', 'servis-yonetimi'); ?></strong>
											<span><?php echo esc_html($ilce->adi); ?></span>
										</div>
									<?php endif; ?>
									<?php if ( $semt ): ?>
										<div class="row">
											<strong><?php esc_html_e('Semt:', 'servis-yonetimi'); ?></strong>
											<span><?php echo esc_html($semt->adi); ?></span>
										</div>
									<?php endif; ?>
									<div class="row">
										<strong><?php esc_html_e('Hareket Saati:', 'servis-yonetimi'); ?></strong>
										<span><?php echo esc_html(substr($servis->hareket_saati, 0, 5)); ?></span>
									</div>
									<div class="row">
										<strong><?php esc_html_e('Kapasite:', 'servis-yonetimi'); ?></strong>
										<span style="display: block; margin-top: 5px;">
											<?php 
											// Gidiş araç kapasitesi
											$gidis_kapasite_asil = $gidis_arac ? intval($gidis_arac->kapasite_asil) : 0;
											$gidis_kapasite_yedek = $gidis_arac ? intval($gidis_arac->kapasite_yedek) : 0;
											$gidis_kapasite_toplam = $gidis_kapasite_asil + $gidis_kapasite_yedek;
											
											// Dönüş araç kapasitesi (varsa, yoksa gidiş aracının kapasitesi)
											$donus_kapasite_asil = $donus_arac ? intval($donus_arac->kapasite_asil) : $gidis_kapasite_asil;
											$donus_kapasite_yedek = $donus_arac ? intval($donus_arac->kapasite_yedek) : $gidis_kapasite_yedek;
											$donus_kapasite_toplam = $donus_kapasite_asil + $donus_kapasite_yedek;
											
											// Gidiş yolcu detayları
											$gidis_toplam = $yolcu_detay['gidis']['toplam'];
											$gidis_detay = '';
											if ( ! empty($yolcu_detay['gidis']['tipleri']) ) {
												$gidis_tip_detaylari = array();
												foreach ( $yolcu_detay['gidis']['tipleri'] as $tip ) {
													$gidis_tip_detaylari[] = $tip['sayi'] . ' ' . $tip['adi'];
												}
												$gidis_detay = ' (' . implode(' - ', $gidis_tip_detaylari) . ')';
											}
											
											// Gidiş kapasite durumu
											$gidis_durum = '';
											if ( $gidis_kapasite_toplam > 0 ) {
												if ( $gidis_toplam > $gidis_kapasite_toplam ) {
													$gidis_durum = ' <span style="color: #dc2626; font-weight: 600;">- Fazla Kapasite</span>';
												} elseif ( $gidis_toplam == $gidis_kapasite_toplam ) {
													$gidis_durum = ' <span style="color: #f59e0b; font-weight: 600;">- Dolu</span>';
												}
											}
											
											// Dönüş yolcu detayları
											$donus_toplam = $yolcu_detay['donus']['toplam'];
											$donus_detay = '';
											if ( ! empty($yolcu_detay['donus']['tipleri']) ) {
												$donus_tip_detaylari = array();
												foreach ( $yolcu_detay['donus']['tipleri'] as $tip ) {
													$donus_tip_detaylari[] = $tip['sayi'] . ' ' . $tip['adi'];
												}
												$donus_detay = ' (' . implode(' - ', $donus_tip_detaylari) . ')';
											}
											
											// Dönüş kapasite durumu
											$donus_durum = '';
											if ( $donus_kapasite_toplam > 0 ) {
												if ( $donus_toplam > $donus_kapasite_toplam ) {
													$donus_durum = ' <span style="color: #dc2626; font-weight: 600;">- Fazla Kapasite</span>';
												} elseif ( $donus_toplam == $donus_kapasite_toplam ) {
													$donus_durum = ' <span style="color: #f59e0b; font-weight: 600;">- Dolu</span>';
												}
											}
											
											// Gidiş kapasite gösterimi
											if ( $gidis_arac ) {
												echo esc_html('Gidiş: ' . $gidis_toplam . $gidis_detay . ' / (' . $gidis_kapasite_asil . '+' . $gidis_kapasite_yedek . ')');
												echo $gidis_durum;
											} else {
												echo esc_html('Gidiş: ' . $gidis_toplam . $gidis_detay . ' / ' . $gidis_kapasite_toplam);
												echo $gidis_durum;
											}
											
											echo '<br>';
											
											// Dönüş kapasite gösterimi
											if ( $donus_arac ) {
												echo esc_html('Dönüş: ' . $donus_toplam . $donus_detay . ' / (' . $donus_kapasite_asil . '+' . $donus_kapasite_yedek . ')');
												echo $donus_durum;
											} elseif ( $gidis_arac ) {
												// Dönüş aracı yoksa gidiş aracının kapasitesini göster
												echo esc_html('Dönüş: ' . $donus_toplam . $donus_detay . ' / (' . $gidis_kapasite_asil . '+' . $gidis_kapasite_yedek . ')');
												echo $donus_durum;
											} else {
												echo esc_html('Dönüş: ' . $donus_toplam . $donus_detay . ' / ' . $donus_kapasite_toplam);
												echo $donus_durum;
											}
											?>
										</span>
									</div>
									<?php 
									// Araç bilgileri (gidiş ve dönüş)
									$arac_parts = array();
									if ( $gidis_arac ) {
										$marka = mb_ucfirst(mb_strtolower($gidis_arac->marka ?: ''));
										$model = mb_ucfirst(mb_strtolower($gidis_arac->model ?: ''));
										$arac_parts[] = esc_html(arac_format_plaka($gidis_arac->plaka) . ' - ' . trim($marka . ' ' . $model) . ' (Gidiş)');
									}
									if ( $donus_arac ) {
										$marka = mb_ucfirst(mb_strtolower($donus_arac->marka ?: ''));
										$model = mb_ucfirst(mb_strtolower($donus_arac->model ?: ''));
										$arac_parts[] = esc_html(arac_format_plaka($donus_arac->plaka) . ' - ' . trim($marka . ' ' . $model) . ' (Dönüş)');
									}
									if ( ! empty($arac_parts) ): ?>
										<div class="row">
											<strong><?php esc_html_e('Araç Plaka:', 'servis-yonetimi'); ?></strong>
											<span><?php echo implode('<br>', $arac_parts); ?></span>
										</div>
									<?php endif; ?>
									<?php 
									// Sürücü bilgileri (gidiş ve dönüş)
									$surucu_parts = array();
									if ( $gidis_surucu ) {
										$surucu_parts[] = esc_html($gidis_surucu->adi . ' - ' . $gidis_surucu->telefon . ' (Gidiş)');
									}
									if ( $donus_surucu ) {
										$surucu_parts[] = esc_html($donus_surucu->adi . ' - ' . $donus_surucu->telefon . ' (Dönüş)');
									}
									if ( ! empty($surucu_parts) ): ?>
										<div class="row">
											<strong><?php esc_html_e('Sürücü:', 'servis-yonetimi'); ?></strong>
											<span><?php echo implode('<br>', $surucu_parts); ?></span>
										</div>
									<?php endif; ?>
									<?php if ( ! empty($servis->notlar) ): ?>
										<div class="row">
											<strong><?php esc_html_e('Notlar:', 'servis-yonetimi'); ?></strong>
											<span style="white-space: pre-wrap; word-wrap: break-word;"><?php echo esc_html($servis->notlar); ?></span>
										</div>
									<?php endif; ?>
								</div>
								<div class="servis-list-actions">
									<a href="<?php echo admin_url('admin.php?page=servis-yonetim&id=' . $servis->id); ?>" class="button button-small"><?php esc_html_e('Düzenle', 'servis-yonetimi'); ?></a>
									<?php if ( servis_yonetimi_current_user_can('delete_servisler') ): ?>
										<button type="button" class="button button-small servis-sil" data-id="<?php echo esc_attr($servis->id); ?>" data-nonce="<?php echo wp_create_nonce('servis_sil_' . $servis->id); ?>"><?php esc_html_e('Sil', 'servis-yonetimi'); ?></button>
									<?php endif; ?>
								</div>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<!-- Sayfalama -->
		<?php if ( $total_pages > 1 ): ?>
			<div class="tablenav" style="margin-top: 20px;">
				<div class="tablenav-pages">
					<?php
					echo paginate_links(array(
						'base' => add_query_arg('paged', '%#%'),
						'format' => '',
						'prev_text' => '&laquo;',
						'next_text' => '&raquo;',
						'total' => $total_pages,
						'current' => $paged,
					));
					?>
				</div>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

