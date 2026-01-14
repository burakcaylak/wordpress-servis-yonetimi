<?php
if ( ! defined('ABSPATH') ) exit;

// Export işlemleri - admin_init hook'unda (header gönderilmeden önce)
add_action('admin_init', 'servis_yonetimi_handle_raporlar_export');
function servis_yonetimi_handle_raporlar_export() {
	if ( isset($_GET['page']) && $_GET['page'] === 'servis-raporlar' && isset($_GET['export']) ) {
		if ( ! servis_yonetimi_current_user_can('view_servis_raporlar') ) {
			wp_die(__('Bu işlem için yetkiniz yok.', 'servis-yonetimi'));
		}
		
		if ( $_GET['export'] === 'excel' ) {
			servis_yonetimi_raporlar_export_excel();
			exit;
		}
		if ( $_GET['export'] === 'pdf' ) {
			servis_yonetimi_raporlar_export_pdf();
			exit;
		}
	}
}

function servis_yonetimi_raporlar_sayfa() {
	if ( ! servis_yonetimi_current_user_can('view_servis_raporlar') ) {
		wp_die(__('Bu sayfaya erişim yetkiniz yok.', 'servis-yonetimi'));
	}

	global $wpdb;
	$table_kriterler = $wpdb->prefix . 'servis_degerlendirme_kriterleri';
	$table_puanlar = $wpdb->prefix . 'servis_degerlendirme_puanlari';
	$table_degerlendirmeler = $wpdb->prefix . 'servis_degerlendirmeler';

	// Filtreleme parametreleri
	$servis_id_filter = isset($_GET['servis_id']) ? intval($_GET['servis_id']) : 0;
	$ay_filter = isset($_GET['ay']) ? sanitize_text_field($_GET['ay']) : '';
	
	// Tüm servisleri getir (filtre için)
	$tum_servisler = $wpdb->get_results(
		"SELECT id, servis_no, hizmet_bolgesi 
		 FROM {$wpdb->prefix}servisler 
		 WHERE durum = 'aktif' 
		 ORDER BY hizmet_bolgesi ASC, servis_no ASC"
	);

	// Tüm aktif kriterleri getir
	$kriterler = $wpdb->get_results(
		"SELECT * FROM {$table_kriterler} WHERE durum = 'aktif' ORDER BY sira ASC, id ASC"
	);

	// Aylık veri için son 6 ayı hazırla
	$aylar = array();
	for ( $i = 5; $i >= 0; $i-- ) {
		$ay_tarih = date('Y-m', strtotime("-$i months"));
		$aylar[] = array(
			'ay' => $ay_tarih,
			'label' => date_i18n('F Y', strtotime($ay_tarih . '-01'))
		);
	}

	// Her ay için her kriterin ortalamasını hesapla
	$kriter_labels = array();
	foreach ( $kriterler as $kriter ) {
		$kriter_labels[] = $kriter->kriter_adi;
	}
	
	$aylik_veriler = array();
	foreach ( $aylar as $ay_bilgi ) {
		$ay_tarih = $ay_bilgi['ay'];
		$ay_veriler = array();
		
		// Her kriter için bu ayın ortalaması
		foreach ( $kriterler as $kriter ) {
			$where_conditions = array("DATE_FORMAT(d.created_at, '%%Y-%%m') = %s", "p.kriter_id = %d");
			$where_params = array($ay_tarih, $kriter->id);
			
			if ( $servis_id_filter > 0 ) {
				$where_conditions[] = 'd.servis_id = %d';
				$where_params[] = $servis_id_filter;
			}
			
			$where_sql = implode(' AND ', $where_conditions);
			
			$ortalama = $wpdb->get_var($wpdb->prepare(
				"SELECT AVG(p.puan) 
				 FROM {$table_puanlar} p
				 INNER JOIN {$table_degerlendirmeler} d ON p.degerlendirme_id = d.id
				 WHERE {$where_sql}",
				$where_params
			));
			
			$ay_veriler[] = $ortalama ? round((float)$ortalama, 2) : 0;
		}
		
		$aylik_veriler[] = $ay_veriler;
	}

	// Genel ortalama ve değerlendirme sayısı
	$where_conditions = array('1=1');
	$where_params = array();
	
	if ( $servis_id_filter > 0 ) {
		$where_conditions[] = 'd.servis_id = %d';
		$where_params[] = $servis_id_filter;
	}
	
	if ( $ay_filter && $ay_filter !== 'all' ) {
		$where_conditions[] = "DATE_FORMAT(d.created_at, '%%Y-%%m') = %s";
		$where_params[] = $ay_filter;
	}
	
	$where_sql = implode(' AND ', $where_conditions);
	
	$genel_ortalama_query = "SELECT AVG(p.puan) 
							 FROM {$table_puanlar} p
							 INNER JOIN {$table_degerlendirmeler} d ON p.degerlendirme_id = d.id
							 WHERE {$where_sql}";
	
	$genel_sayi_query = "SELECT COUNT(DISTINCT d.id) 
						 FROM {$table_degerlendirmeler} d
						 WHERE {$where_sql}";
	
	if ( ! empty($where_params) ) {
		$genel_ortalama = $wpdb->get_var($wpdb->prepare($genel_ortalama_query, $where_params));
		$genel_sayi = $wpdb->get_var($wpdb->prepare($genel_sayi_query, $where_params));
	} else {
		$genel_ortalama = $wpdb->get_var($genel_ortalama_query);
		$genel_sayi = $wpdb->get_var($genel_sayi_query);
	}

	// Chart.js kütüphanesini yükle
	wp_enqueue_script('chart-js', 'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js', array(), '4.4.0', true);

	?>
	<div class="wrap servis-yonetimi-admin">
		<h1><?php esc_html_e('Raporlar & Analiz', 'servis-yonetimi'); ?></h1>
		
		<!-- Filtreleme -->
		<form method="get" action="">
			<input type="hidden" name="page" value="servis-raporlar">
			<div class="servis-filters-bar" style="margin-bottom: 20px;">
				<div class="servis-filter-item">
					<label for="servis_id"><?php esc_html_e('Servis', 'servis-yonetimi'); ?></label>
					<select name="servis_id" id="servis_id">
						<option value="0"><?php esc_html_e('Tümü', 'servis-yonetimi'); ?></option>
						<?php foreach ( $tum_servisler as $servis ): ?>
							<option value="<?php echo esc_attr($servis->id); ?>" <?php selected($servis_id_filter, $servis->id); ?>>
								<?php echo esc_html($servis->servis_no . ' - ' . $servis->hizmet_bolgesi); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="servis-filter-item">
					<label for="ay"><?php esc_html_e('Ay', 'servis-yonetimi'); ?></label>
					<select name="ay" id="ay">
						<option value="all"><?php esc_html_e('Tümü', 'servis-yonetimi'); ?></option>
						<?php
						$aylar_filtre = array(
							date('Y-m', strtotime('-5 months')) => date_i18n('F Y', strtotime('-5 months')),
							date('Y-m', strtotime('-4 months')) => date_i18n('F Y', strtotime('-4 months')),
							date('Y-m', strtotime('-3 months')) => date_i18n('F Y', strtotime('-3 months')),
							date('Y-m', strtotime('-2 months')) => date_i18n('F Y', strtotime('-2 months')),
							date('Y-m', strtotime('-1 month')) => date_i18n('F Y', strtotime('-1 month')),
							date('Y-m') => date_i18n('F Y'),
						);
						foreach ( $aylar_filtre as $ay_deger => $ay_label ):
						?>
							<option value="<?php echo esc_attr($ay_deger); ?>" <?php selected($ay_filter, $ay_deger); ?>>
								<?php echo esc_html($ay_label); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="servis-filter-item servis-filter-button">
					<button type="submit" class="button"><?php esc_html_e('Filtrele', 'servis-yonetimi'); ?></button>
				</div>
				<div class="servis-filter-item servis-filter-button">
					<a href="<?php echo esc_url(add_query_arg(array('export' => 'excel', 'servis_id' => $servis_id_filter, 'ay' => $ay_filter), admin_url('admin.php?page=servis-raporlar'))); ?>" class="button button-secondary">
						<span class="dashicons dashicons-media-spreadsheet" style="vertical-align: middle;"></span>
						<?php esc_html_e('Excel Aktar', 'servis-yonetimi'); ?>
					</a>
				</div>
				<div class="servis-filter-item servis-filter-button">
					<a href="<?php echo esc_url(add_query_arg(array('export' => 'pdf', 'servis_id' => $servis_id_filter, 'ay' => $ay_filter), admin_url('admin.php?page=servis-raporlar'))); ?>" class="button button-secondary">
						<span class="dashicons dashicons-media-document" style="vertical-align: middle;"></span>
						<?php esc_html_e('PDF Aktar', 'servis-yonetimi'); ?>
					</a>
				</div>
			</div>
		</form>

		<div class="servis-raporlar-container">
			<div class="servis-rapor-ana">
				<div class="servis-rapor-kart">
					<div class="rapor-baslik">
						<h2><?php esc_html_e('Aylık Kriter Ortalamaları', 'servis-yonetimi'); ?></h2>
						<div class="rapor-istatistik-sag">
							<div class="istatistik-item">
								<span class="istatistik-label"><?php esc_html_e('Genel Ortalama', 'servis-yonetimi'); ?></span>
								<span class="istatistik-deger"><?php echo esc_html(number_format($genel_ortalama ?: 0, 2)); ?></span>
							</div>
							<div class="istatistik-item">
								<span class="istatistik-label"><?php esc_html_e('Değerlendirme Sayısı', 'servis-yonetimi'); ?></span>
								<span class="istatistik-deger"><?php echo esc_html($genel_sayi); ?></span>
							</div>
						</div>
					</div>
					<div class="chart-container-large">
						<canvas id="rapor-chart"></canvas>
					</div>
				</div>
			</div>
		</div>
	</div>

	<style>
	.servis-raporlar-container {
		margin-top: 20px;
	}

	.servis-rapor-ana {
		width: 100%;
	}

	.servis-rapor-kart {
		background: #fff;
		border: 1px solid #e3e7f4;
		border-radius: 8px;
		padding: 20px;
		box-shadow: 0 2px 4px rgba(0,0,0,0.05);
	}

	.rapor-baslik {
		display: flex;
		justify-content: space-between;
		align-items: center;
		margin-bottom: 20px;
		padding-bottom: 15px;
		border-bottom: 2px solid var(--servis-primary, #3b82f6);
	}

	.rapor-baslik h2 {
		margin: 0;
		color: #374151;
		font-size: 18px;
	}

	.rapor-istatistik-sag {
		display: flex;
		gap: 30px;
		align-items: center;
	}

	.istatistik-item {
		display: flex;
		flex-direction: column;
		align-items: flex-end;
		gap: 5px;
	}

	.istatistik-label {
		font-size: 12px;
		color: #6b7280;
		text-transform: uppercase;
		font-weight: 600;
	}

	.istatistik-deger {
		font-size: 24px;
		font-weight: 700;
		color: var(--servis-primary, #3b82f6);
	}

	.chart-container-large {
		position: relative;
		height: 400px;
		width: 100%;
	}
	</style>

	<script>
	jQuery(document).ready(function($) {
		if (typeof Chart === 'undefined') {
			console.error('Chart.js yüklenemedi');
			return;
		}

		// Aylık Kriter Ortalamaları Chart
		var aylar = <?php echo json_encode(array_column($aylar, 'label')); ?>;
		var kriterler = <?php echo json_encode($kriter_labels); ?>;
		var aylikVeriler = <?php echo json_encode($aylik_veriler); ?>;
		
		// Her kriter için dataset oluştur
		var datasets = [];
		var colors = [
			'rgba(59, 130, 246, 0.8)',   // Mavi
			'rgba(16, 185, 129, 0.8)',  // Yeşil
			'rgba(245, 158, 11, 0.8)',  // Sarı
			'rgba(239, 68, 68, 0.8)',   // Kırmızı
			'rgba(139, 92, 246, 0.8)',  // Mor
			'rgba(236, 72, 153, 0.8)',  // Pembe
		];
		
		kriterler.forEach(function(kriter, index) {
			var kriterData = [];
			aylikVeriler.forEach(function(ayVeriler) {
				kriterData.push(ayVeriler[index] || 0);
			});
			
			datasets.push({
				label: kriter,
				data: kriterData,
				backgroundColor: colors[index % colors.length],
				borderColor: colors[index % colors.length].replace('0.8', '1'),
				borderWidth: 2
			});
		});
		
		var ctx = document.getElementById('rapor-chart');
		if (ctx) {
			new Chart(ctx, {
				type: 'bar',
				data: {
					labels: aylar,
					datasets: datasets
				},
				options: {
					responsive: true,
					maintainAspectRatio: false,
					scales: {
						y: {
							beginAtZero: true,
							max: 5,
							ticks: {
								stepSize: 0.5
							}
						}
					},
					plugins: {
						legend: {
							display: true,
							position: 'top'
						}
					}
				}
			});
		}
	});
	</script>
	<?php
}

function servis_yonetimi_raporlar_export_excel() {
	header('Content-Type: text/csv; charset=utf-8');
	header('Content-Disposition: attachment; filename="raporlar_' . date('Y-m-d') . '.csv"');
	
	global $wpdb;
	$table_kriterler = $wpdb->prefix . 'servis_degerlendirme_kriterleri';
	$table_puanlar = $wpdb->prefix . 'servis_degerlendirme_puanlari';
	$table_degerlendirmeler = $wpdb->prefix . 'servis_degerlendirmeler';
	
	// Filtreleme parametreleri
	$servis_id_filter = isset($_GET['servis_id']) ? intval($_GET['servis_id']) : 0;
	$ay_filter = isset($_GET['ay']) ? sanitize_text_field($_GET['ay']) : '';
	
	$kriterler = $wpdb->get_results(
		"SELECT * FROM {$table_kriterler} WHERE durum = 'aktif' ORDER BY sira ASC, id ASC"
	);
	
	// Ayları belirle
	$aylar = array();
	if ( $ay_filter && $ay_filter !== 'all' ) {
		$aylar[] = $ay_filter;
	} else {
		// Son 6 ay
		for ( $i = 5; $i >= 0; $i-- ) {
			$aylar[] = date('Y-m', strtotime("-$i months"));
		}
	}
	
	$output = fopen('php://output', 'w');
	fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
	
	// Her ay için ayrı bölüm
	foreach ( $aylar as $ay_tarih ) {
		$where_conditions = array("DATE_FORMAT(d.created_at, '%%Y-%%m') = %s");
		$where_params = array($ay_tarih);
		
		if ( $servis_id_filter > 0 ) {
			$where_conditions[] = 'd.servis_id = %d';
			$where_params[] = $servis_id_filter;
		}
		
		$where_sql = implode(' AND ', $where_conditions);
		
		// Ay başlığı
		fputcsv($output, array(date_i18n('F Y', strtotime($ay_tarih . '-01'))), ';');
		fputcsv($output, array(''), ';'); // Boş satır
		
		// Header
		fputcsv($output, array('Kriter', 'Ortalama Puan', 'Değerlendirme Sayısı'), ';');
		
		$kriter_ortalamalari = array();
		foreach ( $kriterler as $kriter ) {
			$ortalama = $wpdb->get_var($wpdb->prepare(
				"SELECT AVG(p.puan) 
				 FROM {$table_puanlar} p
				 INNER JOIN {$table_degerlendirmeler} d ON p.degerlendirme_id = d.id
				 WHERE p.kriter_id = %d AND {$where_sql}",
				array_merge(array($kriter->id), $where_params)
			));
			$sayi = $wpdb->get_var($wpdb->prepare(
				"SELECT COUNT(*) 
				 FROM {$table_puanlar} p
				 INNER JOIN {$table_degerlendirmeler} d ON p.degerlendirme_id = d.id
				 WHERE p.kriter_id = %d AND {$where_sql}",
				array_merge(array($kriter->id), $where_params)
			));
			
			fputcsv($output, array(
				$kriter->kriter_adi,
				number_format($ortalama ? round((float)$ortalama, 2) : 0, 2),
				(int)$sayi
			), ';');
		}
		
		$genel_ortalama = $wpdb->get_var($wpdb->prepare(
			"SELECT AVG(p.puan) 
			 FROM {$table_puanlar} p
			 INNER JOIN {$table_degerlendirmeler} d ON p.degerlendirme_id = d.id
			 WHERE {$where_sql}",
			$where_params
		));
		
		fputcsv($output, array('Genel Ortalama', number_format($genel_ortalama ?: 0, 2), ''), ';');
		fputcsv($output, array(''), ';'); // Boş satır
		fputcsv($output, array(''), ';'); // Boş satır
	}
	
	fclose($output);
}

function servis_yonetimi_raporlar_export_pdf() {
	// PDF (HTML tabanlı - yatay A4 formatında, aylık ayrılmış)
	global $wpdb;
	$table_kriterler = $wpdb->prefix . 'servis_degerlendirme_kriterleri';
	$table_puanlar = $wpdb->prefix . 'servis_degerlendirme_puanlari';
	$table_degerlendirmeler = $wpdb->prefix . 'servis_degerlendirmeler';
	
	// Filtreleme parametreleri
	$servis_id_filter = isset($_GET['servis_id']) ? intval($_GET['servis_id']) : 0;
	$ay_filter = isset($_GET['ay']) ? sanitize_text_field($_GET['ay']) : '';
	
	$kriterler = $wpdb->get_results(
		"SELECT * FROM {$table_kriterler} WHERE durum = 'aktif' ORDER BY sira ASC, id ASC"
	);
	
	// Ayları belirle
	$aylar = array();
	if ( $ay_filter && $ay_filter !== 'all' ) {
		$aylar[] = $ay_filter;
	} else {
		// Son 6 ay
		for ( $i = 5; $i >= 0; $i-- ) {
			$aylar[] = date('Y-m', strtotime("-$i months"));
		}
	}
	
	$filename = 'raporlar-' . date('Y-m-d') . '.html';
	
	header('Content-Type: text/html; charset=UTF-8');
	header('Content-Disposition: inline; filename=' . $filename);
	
	echo '<!DOCTYPE html>
<html>
<head>
	<meta charset="UTF-8">
	<title>' . esc_html__('Raporlar & Analiz', 'servis-yonetimi') . '</title>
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
			font-size: 9px; 
			margin: 0;
			padding: 0;
		}
		.ay-bolumu {
			margin-bottom: 30px;
			page-break-after: auto;
		}
		.ay-baslik {
			font-size: 14px;
			font-weight: bold;
			color: #19468D;
			margin: 20px 0 10px 0;
			padding-bottom: 5px;
			border-bottom: 2px solid #4A90E2;
		}
		.genel-bilgi {
			background-color: #E8F5E9;
			padding: 8px;
			margin: 10px 0;
			border-radius: 4px;
			font-weight: 600;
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
			padding: 6px 4px; 
			text-align: left; 
			border: 1px solid #ddd; 
			font-weight: 600;
			font-size: 8px;
			word-wrap: break-word;
		}
		td { 
			padding: 4px 4px; 
			border: 1px solid #ddd; 
			vertical-align: top;
			font-size: 7px;
			word-wrap: break-word;
			overflow: hidden;
		}
		tr:nth-child(even) td { 
			background-color: #f9fafb; 
		}
		h1 { 
			color: #19468D; 
			margin: 0 0 5px 0;
			font-size: 16px;
		}
		.header-info {
			margin-bottom: 8px;
			font-size: 10px;
		}
		/* Sütun genişlikleri */
		th:nth-child(1), td:nth-child(1) { width: 50%; } /* Kriter */
		th:nth-child(2), td:nth-child(2) { width: 25%; } /* Ortalama Puan */
		th:nth-child(3), td:nth-child(3) { width: 25%; } /* Değerlendirme Sayısı */
		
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
			.ay-bolumu {
				page-break-after: always;
			}
			.ay-bolumu:last-child {
				page-break-after: auto;
			}
		}
	</style>
</head>
<body>
	<h1>' . esc_html__('Raporlar & Analiz', 'servis-yonetimi') . '</h1>
	<div class="header-info">' . esc_html__('Tarih:', 'servis-yonetimi') . ' ' . date('d.m.Y H:i') . '</div>';
	
	// Her ay için ayrı bölüm
	foreach ( $aylar as $ay_tarih ) {
		$where_conditions = array("DATE_FORMAT(d.created_at, '%%Y-%%m') = %s");
		$where_params = array($ay_tarih);
		
		if ( $servis_id_filter > 0 ) {
			$where_conditions[] = 'd.servis_id = %d';
			$where_params[] = $servis_id_filter;
		}
		
		$where_sql = implode(' AND ', $where_conditions);
		
		$genel_ortalama = $wpdb->get_var($wpdb->prepare(
			"SELECT AVG(p.puan) 
			 FROM {$table_puanlar} p
			 INNER JOIN {$table_degerlendirmeler} d ON p.degerlendirme_id = d.id
			 WHERE {$where_sql}",
			$where_params
		));
		
		$toplam_degerlendirme = $wpdb->get_var($wpdb->prepare(
			"SELECT COUNT(DISTINCT d.id) 
			 FROM {$table_degerlendirmeler} d
			 WHERE {$where_sql}",
			$where_params
		));
		
		echo '<div class="ay-bolumu">
			<div class="ay-baslik">' . esc_html(date_i18n('F Y', strtotime($ay_tarih . '-01'))) . '</div>
			<div class="genel-bilgi">
				' . esc_html__('Genel Ortalama:', 'servis-yonetimi') . ' ' . number_format($genel_ortalama ?: 0, 2) . ' / 5 | 
				' . esc_html__('Toplam Değerlendirme:', 'servis-yonetimi') . ' ' . (int)$toplam_degerlendirme . '
			</div>
			<table>
				<thead>
					<tr>
						<th>' . esc_html__('Kriter', 'servis-yonetimi') . '</th>
						<th>' . esc_html__('Ortalama Puan', 'servis-yonetimi') . '</th>
						<th>' . esc_html__('Değerlendirme Sayısı', 'servis-yonetimi') . '</th>
					</tr>
				</thead>
				<tbody>';
		
		if ( empty($kriterler) ) {
			echo '<tr><td colspan="3" style="text-align: center; padding: 10px;">' . esc_html__('Kriter bulunamadı.', 'servis-yonetimi') . '</td></tr>';
		} else {
			foreach ( $kriterler as $kriter ) {
				$ortalama = $wpdb->get_var($wpdb->prepare(
					"SELECT AVG(p.puan) 
					 FROM {$table_puanlar} p
					 INNER JOIN {$table_degerlendirmeler} d ON p.degerlendirme_id = d.id
					 WHERE p.kriter_id = %d AND {$where_sql}",
					array_merge(array($kriter->id), $where_params)
				));
				$sayi = $wpdb->get_var($wpdb->prepare(
					"SELECT COUNT(*) 
					 FROM {$table_puanlar} p
					 INNER JOIN {$table_degerlendirmeler} d ON p.degerlendirme_id = d.id
					 WHERE p.kriter_id = %d AND {$where_sql}",
					array_merge(array($kriter->id), $where_params)
				));
				
				echo '<tr>
					<td>' . esc_html($kriter->kriter_adi) . '</td>
					<td>' . number_format($ortalama ? round((float)$ortalama, 2) : 0, 2) . '</td>
					<td>' . (int)$sayi . '</td>
				</tr>';
			}
		}
		
		echo '</tbody>
			</table>
		</div>';
	}
	
	echo '<script>
		window.onload = function() { 
			window.print(); 
		}
	</script>
</body>
</html>';
	exit;
}

