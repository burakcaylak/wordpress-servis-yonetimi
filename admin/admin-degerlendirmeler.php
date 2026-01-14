<?php
if ( ! defined('ABSPATH') ) exit;

// Export işlemleri - admin_init hook'unda (header gönderilmeden önce)
add_action('admin_init', 'servis_yonetimi_handle_degerlendirmeler_export');
function servis_yonetimi_handle_degerlendirmeler_export() {
	if ( isset($_GET['page']) && $_GET['page'] === 'servis-degerlendirmeler' && isset($_GET['export']) ) {
		if ( ! servis_yonetimi_current_user_can('view_servisler') ) {
			wp_die(__('Bu işlem için yetkiniz yok.', 'servis-yonetimi'));
		}
		
		if ( $_GET['export'] === 'excel' ) {
			servis_yonetimi_degerlendirmeler_export_excel();
			exit;
		}
		if ( $_GET['export'] === 'pdf' ) {
			servis_yonetimi_degerlendirmeler_export_pdf();
			exit;
		}
	}
}

function servis_yonetimi_degerlendirmeler_sayfa() {
	if ( ! servis_yonetimi_current_user_can('view_servisler') ) {
		wp_die(__('Bu sayfaya erişim yetkiniz yok.', 'servis-yonetimi'));
	}

	global $wpdb;
	$table_degerlendirmeler = $wpdb->prefix . 'servis_degerlendirmeler';
	$table_puanlar = $wpdb->prefix . 'servis_degerlendirme_puanlari';
	$table_kriterler = $wpdb->prefix . 'servis_degerlendirme_kriterleri';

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

	// SQL sorgusu oluştur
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
	
	$paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
	$per_page = 20;
	$offset = ($paged - 1) * $per_page;

	// Toplam sayı
	$total_query = "SELECT COUNT(*) FROM {$table_degerlendirmeler} d WHERE {$where_sql}";
	if ( ! empty($where_params) ) {
		$total = (int) $wpdb->get_var($wpdb->prepare($total_query, $where_params));
	} else {
		$total = (int) $wpdb->get_var($total_query);
	}

	// Değerlendirmeleri getir
	$query = "SELECT d.*, s.servis_no, s.hizmet_bolgesi 
			  FROM {$table_degerlendirmeler} d
			  JOIN {$wpdb->prefix}servisler s ON d.servis_id = s.id
			  WHERE {$where_sql}
			  ORDER BY d.created_at DESC
			  LIMIT %d OFFSET %d";
	
	$query_params = array_merge($where_params, array($per_page, $offset));
	
	if ( ! empty($where_params) ) {
		$degerlendirmeler = $wpdb->get_results($wpdb->prepare($query, $query_params));
	} else {
		$degerlendirmeler = $wpdb->get_results($wpdb->prepare($query, $per_page, $offset));
	}

	// Helper fonksiyonları yükle
	require_once SERVIS_YONETIMI_PATH . 'inc/helpers-arac.php';
	require_once SERVIS_YONETIMI_PATH . 'inc/helpers-surucu.php';

	// Her değerlendirme için kriter puanlarını, araç/sürücü ve güncel servis bilgilerini çek
	foreach ( $degerlendirmeler as $deger ) {
		$deger->kriter_puanlari = $wpdb->get_results($wpdb->prepare(
			"SELECT p.kriter_id, p.puan, k.kriter_adi 
			 FROM {$table_puanlar} p
			 LEFT JOIN {$table_kriterler} k ON p.kriter_id = k.id
			 WHERE p.degerlendirme_id = %d",
			$deger->id
		));
		
		// Gidiş araç bilgileri (değerlendirme yapıldığında bağlı olan araç)
		$deger->arac = null;
		if ( $deger->arac_id ) {
			$deger->arac = arac_get_by_id($deger->arac_id);
		}
		
		// Gidiş sürücü bilgileri (değerlendirme yapıldığında bağlı olan sürücü)
		$deger->surucu = null;
		if ( $deger->surucu_id ) {
			$deger->surucu = surucu_get_by_id($deger->surucu_id);
		}
		
		// Dönüş araç bilgileri (değerlendirme yapıldığında bağlı olan araç)
		$deger->donus_arac = null;
		if ( isset($deger->donus_arac_id) && $deger->donus_arac_id ) {
			$deger->donus_arac = arac_get_by_id($deger->donus_arac_id);
		}
		
		// Dönüş sürücü bilgileri (değerlendirme yapıldığında bağlı olan sürücü)
		$deger->donus_surucu = null;
		if ( isset($deger->donus_surucu_id) && $deger->donus_surucu_id ) {
			$deger->donus_surucu = surucu_get_by_id($deger->donus_surucu_id);
		}
	}

	$total = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table_degerlendirmeler}");
	$total_pages = ceil($total / $per_page);

	?>
	<div class="wrap servis-yonetimi-admin">
		<h1><?php esc_html_e('Değerlendirmeler', 'servis-yonetimi'); ?></h1>
		
		<!-- Filtreleme -->
		<form method="get" action="">
			<input type="hidden" name="page" value="servis-degerlendirmeler">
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
						$aylar = array(
							date('Y-m', strtotime('-5 months')) => date_i18n('F Y', strtotime('-5 months')),
							date('Y-m', strtotime('-4 months')) => date_i18n('F Y', strtotime('-4 months')),
							date('Y-m', strtotime('-3 months')) => date_i18n('F Y', strtotime('-3 months')),
							date('Y-m', strtotime('-2 months')) => date_i18n('F Y', strtotime('-2 months')),
							date('Y-m', strtotime('-1 month')) => date_i18n('F Y', strtotime('-1 month')),
							date('Y-m') => date_i18n('F Y'),
						);
						foreach ( $aylar as $ay_deger => $ay_label ):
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
					<a href="<?php echo esc_url(add_query_arg(array('export' => 'excel', 'servis_id' => $servis_id_filter, 'ay' => $ay_filter), admin_url('admin.php?page=servis-degerlendirmeler'))); ?>" class="button button-secondary">
						<span class="dashicons dashicons-media-spreadsheet" style="vertical-align: middle;"></span>
						<?php esc_html_e('Excel Aktar', 'servis-yonetimi'); ?>
					</a>
				</div>
				<div class="servis-filter-item servis-filter-button">
					<a href="<?php echo esc_url(add_query_arg(array('export' => 'pdf', 'servis_id' => $servis_id_filter, 'ay' => $ay_filter), admin_url('admin.php?page=servis-degerlendirmeler'))); ?>" class="button button-secondary">
						<span class="dashicons dashicons-media-document" style="vertical-align: middle;"></span>
						<?php esc_html_e('PDF Aktar', 'servis-yonetimi'); ?>
					</a>
				</div>
			</div>
		</form>

		<?php if ( empty($degerlendirmeler) ): ?>
			<div class="servis-admin-empty">
				<p><?php esc_html_e('Değerlendirme bulunamadı.', 'servis-yonetimi'); ?></p>
			</div>
		<?php else: ?>
			<div class="servis-degerlendirmeler-grid">
				<?php foreach ( $degerlendirmeler as $deger ): ?>
					<div class="servis-degerlendirme-kart">
						<div class="degerlendirme-header">
							<div class="degerlendirme-tarih">
								<strong><?php esc_html_e('Tarih:', 'servis-yonetimi'); ?></strong>
								<span><?php echo esc_html(date_i18n('d.m.Y H:i', strtotime($deger->created_at))); ?></span>
							</div>
							<div class="degerlendirme-kullanici">
								<strong><?php esc_html_e('Kullanıcı:', 'servis-yonetimi'); ?></strong>
								<span>
									<?php
									if ( $deger->user_id ) {
										$user = get_userdata($deger->user_id);
										echo esc_html($user ? $user->display_name : '-');
									} else {
										echo esc_html($deger->kullanici_adi ?: __('Misafir', 'servis-yonetimi'));
									}
									?>
								</span>
							</div>
						</div>
						
						<div class="degerlendirme-servis">
							<strong><?php esc_html_e('Servis:', 'servis-yonetimi'); ?></strong>
							<span><?php echo esc_html($deger->servis_no . ' - ' . $deger->hizmet_bolgesi); ?></span>
							
							<?php if ( $deger->arac || $deger->surucu || ($deger->donus_arac_id && $deger->donus_arac) || ($deger->donus_surucu_id && $deger->donus_surucu) ): ?>
							<div class="degerlendirme-servis-detay" style="margin-top: 8px; padding-top: 8px; border-top: 1px solid #f3f4f6;">
								<?php if ( $deger->arac || $deger->surucu ): ?>
									<div style="margin-bottom: 6px;">
										<strong style="font-size: 12px; color: #4b5563;"><?php esc_html_e('Gidiş Araç/Sürücü', 'servis-yonetimi'); ?></strong>
										<?php if ( $deger->arac && isset($deger->arac->plaka) ): ?>
											<div style="margin-top: 2px;">
												<strong style="font-size: 12px; color: #6b7280;"><?php esc_html_e('Plaka:', 'servis-yonetimi'); ?></strong>
												<span style="font-size: 13px;"><?php echo esc_html($deger->arac->plaka); ?></span>
											</div>
										<?php endif; ?>
										<?php if ( $deger->surucu && isset($deger->surucu->adi) ): ?>
											<div>
												<strong style="font-size: 12px; color: #6b7280;"><?php esc_html_e('Sürücü Adı:', 'servis-yonetimi'); ?></strong>
												<span style="font-size: 13px;"><?php echo esc_html($deger->surucu->adi); ?></span>
											</div>
										<?php endif; ?>
									</div>
								<?php endif; ?>
								
								<?php if ( ($deger->donus_arac_id && $deger->donus_arac) || ($deger->donus_surucu_id && $deger->donus_surucu) ): ?>
									<div style="margin-top: 6px;">
										<strong style="font-size: 12px; color: #4b5563;"><?php esc_html_e('Dönüş Araç/Sürücü', 'servis-yonetimi'); ?></strong>
										<?php if ( $deger->donus_arac && isset($deger->donus_arac->plaka) ): ?>
											<div style="margin-top: 2px;">
												<strong style="font-size: 12px; color: #6b7280;"><?php esc_html_e('Plaka:', 'servis-yonetimi'); ?></strong>
												<span style="font-size: 13px;"><?php echo esc_html($deger->donus_arac->plaka); ?></span>
											</div>
										<?php endif; ?>
										<?php if ( $deger->donus_surucu && isset($deger->donus_surucu->adi) ): ?>
											<div>
												<strong style="font-size: 12px; color: #6b7280;"><?php esc_html_e('Sürücü Adı:', 'servis-yonetimi'); ?></strong>
												<span style="font-size: 13px;"><?php echo esc_html($deger->donus_surucu->adi); ?></span>
											</div>
										<?php endif; ?>
									</div>
								<?php endif; ?>
							</div>
							<?php endif; ?>
						</div>

						<?php if ( ! empty($deger->kriter_puanlari) ): ?>
							<div class="degerlendirme-kriterler">
								<strong><?php esc_html_e('Kriter Puanları:', 'servis-yonetimi'); ?></strong>
								<ul>
									<?php foreach ( $deger->kriter_puanlari as $kriter_puan ): ?>
										<li>
											<span class="kriter-adi"><?php echo esc_html($kriter_puan->kriter_adi); ?>:</span>
											<span class="kriter-puan"><?php echo esc_html(number_format($kriter_puan->puan, 1)); ?> / 5</span>
										</li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>

						<?php if ( $deger->puan_genel > 0 ): ?>
							<div class="degerlendirme-genel-puan">
								<strong><?php esc_html_e('Genel Puan:', 'servis-yonetimi'); ?></strong>
								<span class="puan-deger"><?php echo esc_html(number_format($deger->puan_genel, 1)); ?> / 5</span>
							</div>
						<?php endif; ?>

						<?php if ( ! empty($deger->yorum) ): ?>
							<div class="degerlendirme-gorus">
								<strong><?php esc_html_e('Görüş:', 'servis-yonetimi'); ?></strong>
								<p><?php echo esc_html($deger->yorum); ?></p>
							</div>
						<?php endif; ?>
						
						<div class="degerlendirme-actions" style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #e3e7f4;">
							<button type="button" class="button button-link-delete degerlendirme-sil-btn" data-degerlendirme-id="<?php echo esc_attr($deger->id); ?>" style="color: #b32d2e;">
								<span class="dashicons dashicons-trash" style="vertical-align: middle;"></span>
								<?php esc_html_e('Sil', 'servis-yonetimi'); ?>
							</button>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<?php if ( $total_pages > 1 ): ?>
				<div class="servis-admin-pagination">
					<?php
					echo paginate_links(array(
						'total' => $total_pages,
						'current' => $paged,
						'prev_text' => '&laquo;',
						'next_text' => '&raquo;'
					));
					?>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>

	<script>
	jQuery(document).ready(function($) {
		// Değerlendirme silme
		$('.degerlendirme-sil-btn').on('click', function(e) {
			e.preventDefault();
			
			if (!confirm('<?php echo esc_js(__('Bu değerlendirmeyi silmek istediğinizden emin misiniz?', 'servis-yonetimi')); ?>')) {
				return;
			}
			
			var $btn = $(this);
			var degerlendirmeId = $btn.data('degerlendirme-id');
			var $kart = $btn.closest('.servis-degerlendirme-kart');
			
			$btn.prop('disabled', true).text('<?php echo esc_js(__('Siliniyor...', 'servis-yonetimi')); ?>');
			
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'servis_admin_degerlendirme_sil',
					degerlendirme_id: degerlendirmeId,
					nonce: '<?php echo wp_create_nonce('servis_degerlendirme_sil'); ?>'
				},
				success: function(response) {
					if (response && response.success) {
						$kart.fadeOut(300, function() {
							$(this).remove();
							// Eğer kart kalmadıysa sayfayı yenile
							if ($('.servis-degerlendirme-kart').length === 0) {
								location.reload();
							}
						});
					} else {
						var errorMsg = (response && response.data && response.data.message) ? response.data.message : '<?php echo esc_js(__('Değerlendirme silinemedi.', 'servis-yonetimi')); ?>';
						alert(errorMsg);
						$btn.prop('disabled', false).html('<span class="dashicons dashicons-trash" style="vertical-align: middle;"></span> <?php echo esc_js(__('Sil', 'servis-yonetimi')); ?>');
					}
				},
				error: function() {
					alert('<?php echo esc_js(__('Bir hata oluştu. Lütfen tekrar deneyin.', 'servis-yonetimi')); ?>');
					$btn.prop('disabled', false).html('<span class="dashicons dashicons-trash" style="vertical-align: middle;"></span> <?php echo esc_js(__('Sil', 'servis-yonetimi')); ?>');
				}
			});
		});
	});
	</script>

	<style>
	.servis-degerlendirmeler-grid {
		display: grid;
		grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
		gap: 20px;
		margin-top: 20px;
	}

	.servis-degerlendirme-kart {
		background: #fff;
		border: 1px solid #e3e7f4;
		border-radius: 8px;
		padding: 20px;
		box-shadow: 0 2px 4px rgba(0,0,0,0.05);
		transition: box-shadow 0.2s ease;
	}

	.servis-degerlendirme-kart:hover {
		box-shadow: 0 4px 8px rgba(0,0,0,0.1);
	}

	.degerlendirme-header {
		display: flex;
		justify-content: space-between;
		margin-bottom: 15px;
		padding-bottom: 15px;
		border-bottom: 1px solid #e3e7f4;
	}

	.degerlendirme-tarih,
	.degerlendirme-kullanici {
		display: flex;
		flex-direction: column;
		gap: 5px;
	}

	.degerlendirme-tarih strong,
	.degerlendirme-kullanici strong {
		font-size: 12px;
		color: #6b7280;
		text-transform: uppercase;
	}

	.degerlendirme-servis {
		margin-bottom: 15px;
		padding-bottom: 15px;
		border-bottom: 1px solid #e3e7f4;
	}

	.degerlendirme-servis strong {
		display: block;
		margin-bottom: 5px;
		color: #374151;
	}

	.degerlendirme-kriterler {
		margin-bottom: 15px;
		padding-bottom: 15px;
		border-bottom: 1px solid #e3e7f4;
	}

	.degerlendirme-kriterler strong {
		display: block;
		margin-bottom: 10px;
		color: #374151;
	}

	.degerlendirme-kriterler ul {
		list-style: none;
		margin: 0;
		padding: 0;
	}

	.degerlendirme-kriterler li {
		display: flex;
		justify-content: space-between;
		padding: 8px 0;
		border-bottom: 1px solid #f3f4f6;
	}

	.degerlendirme-kriterler li:last-child {
		border-bottom: none;
	}

	.kriter-adi {
		color: #6b7280;
	}

	.kriter-puan {
		font-weight: 600;
		color: var(--servis-primary, #3b82f6);
	}

	.degerlendirme-genel-puan {
		margin-bottom: 15px;
		padding-bottom: 15px;
		border-bottom: 1px solid #e3e7f4;
		display: flex;
		justify-content: space-between;
		align-items: center;
	}

	.degerlendirme-genel-puan strong {
		color: #374151;
	}

	.puan-deger {
		font-size: 18px;
		font-weight: 700;
		color: var(--servis-primary, #3b82f6);
	}

	.degerlendirme-gorus {
		margin-top: 15px;
	}

	.degerlendirme-gorus strong {
		display: block;
		margin-bottom: 10px;
		color: #374151;
	}

	.degerlendirme-gorus p {
		margin: 0;
		padding: 12px;
		background: #f9fafb;
		border-radius: 6px;
		color: #374151;
		line-height: 1.6;
	}

	.servis-admin-pagination {
		margin-top: 30px;
		text-align: center;
	}
	</style>
	<?php
}

function servis_yonetimi_degerlendirmeler_export_excel() {
	// Excel export için aylık ayrılmış CSV formatı
	header('Content-Type: text/csv; charset=utf-8');
	header('Content-Disposition: attachment; filename="degerlendirmeler_' . date('Y-m-d') . '.csv"');
	
	global $wpdb;
	$table_degerlendirmeler = $wpdb->prefix . 'servis_degerlendirmeler';
	$table_puanlar = $wpdb->prefix . 'servis_degerlendirme_puanlari';
	$table_kriterler = $wpdb->prefix . 'servis_degerlendirme_kriterleri';
	
	// Filtreleme parametreleri
	$servis_id_filter = isset($_GET['servis_id']) ? intval($_GET['servis_id']) : 0;
	$ay_filter = isset($_GET['ay']) ? sanitize_text_field($_GET['ay']) : '';
	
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
		
		$query = "SELECT d.*, s.servis_no, s.hizmet_bolgesi 
				  FROM {$table_degerlendirmeler} d
				  JOIN {$wpdb->prefix}servisler s ON d.servis_id = s.id
				  WHERE {$where_sql}
				  ORDER BY d.created_at DESC";
		
		$degerlendirmeler = $wpdb->get_results($wpdb->prepare($query, $where_params));
		
		// Helper fonksiyonları yükle
		require_once SERVIS_YONETIMI_PATH . 'inc/helpers-arac.php';
		require_once SERVIS_YONETIMI_PATH . 'inc/helpers-surucu.php';
		
		// Ay başlığı
		fputcsv($output, array(date_i18n('F Y', strtotime($ay_tarih . '-01'))), ';');
		fputcsv($output, array(''), ';'); // Boş satır
		
		// Header
		fputcsv($output, array('Tarih', 'Kullanıcı', 'Servis', 'Kriter Puanları', 'Genel Puan', 'Görüş'), ';');
		
		foreach ( $degerlendirmeler as $deger ) {
			$kullanici = '-';
			if ( $deger->user_id ) {
				$user = get_userdata($deger->user_id);
				$kullanici = $user ? $user->display_name : '-';
			} else {
				$kullanici = $deger->kullanici_adi ?: 'Misafir';
			}
			
			$kriter_puanlari = $wpdb->get_results($wpdb->prepare(
				"SELECT k.kriter_adi, p.puan 
				 FROM {$table_puanlar} p
				 LEFT JOIN {$table_kriterler} k ON p.kriter_id = k.id
				 WHERE p.degerlendirme_id = %d",
				$deger->id
			));
			
			$kriter_text = '';
			foreach ( $kriter_puanlari as $kp ) {
				$kriter_text .= $kp->kriter_adi . ': ' . number_format($kp->puan, 1) . ' / 5; ';
			}
			$kriter_text = rtrim($kriter_text, '; ');
			
			// Araç ve sürücü bilgileri
			$arac_plaka = '-';
			$surucu_adi = '-';
			if ( $deger->arac_id ) {
				$arac = arac_get_by_id($deger->arac_id);
				if ( $arac && isset($arac->plaka) ) {
					$arac_plaka = $arac->plaka;
				}
			}
			if ( $deger->surucu_id ) {
				$surucu = surucu_get_by_id($deger->surucu_id);
				if ( $surucu && isset($surucu->adi) ) {
					$surucu_adi = $surucu->adi;
				}
			}
			
			fputcsv($output, array(
				date_i18n('d.m.Y H:i', strtotime($deger->created_at)),
				$kullanici,
				$deger->servis_no . ' - ' . $deger->hizmet_bolgesi . ' (Plaka: ' . $arac_plaka . ', Sürücü: ' . $surucu_adi . ')',
				$kriter_text,
				$deger->puan_genel > 0 ? number_format($deger->puan_genel, 1) : '-',
				$deger->yorum ?: '-'
			), ';');
		}
		
		fputcsv($output, array(''), ';'); // Boş satır
		fputcsv($output, array(''), ';'); // Boş satır
	}
	
	fclose($output);
}

function servis_yonetimi_degerlendirmeler_export_pdf() {
	// PDF (HTML tabanlı - yatay A4 formatında, aylık ayrılmış)
	global $wpdb;
	$table_degerlendirmeler = $wpdb->prefix . 'servis_degerlendirmeler';
	$table_puanlar = $wpdb->prefix . 'servis_degerlendirme_puanlari';
	$table_kriterler = $wpdb->prefix . 'servis_degerlendirme_kriterleri';
	
	// Filtreleme parametreleri
	$servis_id_filter = isset($_GET['servis_id']) ? intval($_GET['servis_id']) : 0;
	$ay_filter = isset($_GET['ay']) ? sanitize_text_field($_GET['ay']) : '';
	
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
	
	$filename = 'degerlendirmeler-' . date('Y-m-d') . '.html';
	
	header('Content-Type: text/html; charset=UTF-8');
	header('Content-Disposition: inline; filename=' . $filename);
	
	echo '<!DOCTYPE html>
<html>
<head>
	<meta charset="UTF-8">
	<title>' . esc_html__('Değerlendirmeler', 'servis-yonetimi') . '</title>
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
		th:nth-child(1), td:nth-child(1) { width: 8%; } /* Tarih */
		th:nth-child(2), td:nth-child(2) { width: 10%; } /* Kullanıcı */
		th:nth-child(3), td:nth-child(3) { width: 12%; } /* Servis */
		th:nth-child(4), td:nth-child(4) { width: 35%; } /* Kriter Puanları */
		th:nth-child(5), td:nth-child(5) { width: 8%; } /* Genel Puan */
		th:nth-child(6), td:nth-child(6) { width: 27%; } /* Görüş */
		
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
	<h1>' . esc_html__('Değerlendirmeler Raporu', 'servis-yonetimi') . '</h1>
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
		
		$query = "SELECT d.*, s.servis_no, s.hizmet_bolgesi 
				  FROM {$table_degerlendirmeler} d
				  JOIN {$wpdb->prefix}servisler s ON d.servis_id = s.id
				  WHERE {$where_sql}
				  ORDER BY d.created_at DESC";
		
		$degerlendirmeler = $wpdb->get_results($wpdb->prepare($query, $where_params));
		
		// Helper fonksiyonları yükle
		require_once SERVIS_YONETIMI_PATH . 'inc/helpers-arac.php';
		require_once SERVIS_YONETIMI_PATH . 'inc/helpers-surucu.php';
		
		echo '<div class="ay-bolumu">
			<div class="ay-baslik">' . esc_html(date_i18n('F Y', strtotime($ay_tarih . '-01'))) . '</div>
			<table>
				<thead>
					<tr>
						<th>' . esc_html__('Tarih', 'servis-yonetimi') . '</th>
						<th>' . esc_html__('Kullanıcı', 'servis-yonetimi') . '</th>
						<th>' . esc_html__('Servis', 'servis-yonetimi') . '</th>
						<th>' . esc_html__('Kriter Puanları', 'servis-yonetimi') . '</th>
						<th>' . esc_html__('Genel Puan', 'servis-yonetimi') . '</th>
						<th>' . esc_html__('Görüş', 'servis-yonetimi') . '</th>
					</tr>
				</thead>
				<tbody>';
		
		if ( empty($degerlendirmeler) ) {
			echo '<tr><td colspan="6" style="text-align: center; padding: 10px;">' . esc_html__('Bu ay için değerlendirme bulunamadı.', 'servis-yonetimi') . '</td></tr>';
		} else {
			foreach ( $degerlendirmeler as $deger ) {
				$kullanici = '-';
				if ( $deger->user_id ) {
					$user = get_userdata($deger->user_id);
					$kullanici = $user ? $user->display_name : '-';
				} else {
					$kullanici = $deger->kullanici_adi ?: 'Misafir';
				}
				
				$kriter_puanlari = $wpdb->get_results($wpdb->prepare(
					"SELECT k.kriter_adi, p.puan 
					 FROM {$table_puanlar} p
					 LEFT JOIN {$table_kriterler} k ON p.kriter_id = k.id
					 WHERE p.degerlendirme_id = %d",
					$deger->id
				));
				
				$kriter_text = '';
				foreach ( $kriter_puanlari as $kp ) {
					$kriter_text .= esc_html($kp->kriter_adi) . ': ' . number_format($kp->puan, 1) . ' / 5<br>';
				}
				if ( empty($kriter_text) ) {
					$kriter_text = '-';
				}
				
				// Araç ve sürücü bilgileri
				$arac_plaka = '-';
				$surucu_adi = '-';
				if ( $deger->arac_id ) {
					$arac = arac_get_by_id($deger->arac_id);
					if ( $arac && isset($arac->plaka) ) {
						$arac_plaka = $arac->plaka;
					}
				}
				if ( $deger->surucu_id ) {
					$surucu = surucu_get_by_id($deger->surucu_id);
					if ( $surucu && isset($surucu->adi) ) {
						$surucu_adi = $surucu->adi;
					}
				}
				
				echo '<tr>
					<td>' . esc_html(date_i18n('d.m.Y H:i', strtotime($deger->created_at))) . '</td>
					<td>' . esc_html($kullanici) . '</td>
					<td>' . esc_html($deger->servis_no . ' - ' . $deger->hizmet_bolgesi) . '<br><small style="color: #6b7280;">Plaka: ' . esc_html($arac_plaka) . ', Sürücü: ' . esc_html($surucu_adi) . '</small></td>
					<td>' . $kriter_text . '</td>
					<td>' . esc_html($deger->puan_genel > 0 ? number_format($deger->puan_genel, 1) : '-') . '</td>
					<td>' . esc_html($deger->yorum ?: '-') . '</td>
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

