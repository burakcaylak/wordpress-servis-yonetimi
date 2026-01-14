<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Admin: Araçlar Sayfası (Kart görünümü - aylik-yemek-listesi stili)
 */

function servis_yonetimi_araclar_sayfa() {
	if ( ! servis_yonetimi_current_user_can('view_servisler') ) {
		wp_die(__('Bu sayfaya erişim yetkiniz yok.', 'servis-yonetimi'));
	}

	// Filtreleme
	$durum = isset($_GET['durum']) ? sanitize_text_field($_GET['durum']) : '';
	$search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';

	$args = array();
	if ( $durum ) $args['durum'] = $durum;
	if ( $search ) $args['search'] = $search;

	$araclar = arac_get_all($durum, $args);
	$toplam = arac_get_count($durum);
	$aktif = arac_get_count('aktif');
	$pasif = arac_get_count('pasif');
	$bakimda = arac_get_count('bakimda');

	?>
	<div class="wrap" style="margin-top: 20px;">
		<h1 class="wp-heading-inline servis-page-title"><?php esc_html_e('Araçlar', 'servis-yonetimi'); ?></h1>
		<a href="<?php echo admin_url('admin.php?page=servis-arac-yonetim'); ?>" class="page-title-action"><?php esc_html_e('Yeni Ekle', 'servis-yonetimi'); ?></a>
		<hr class="wp-header-end" style="margin-bottom: 20px;">

		<!-- Özet -->
		<div class="servis-list-summary">
			<div class="servis-summary-item">
				<span class="servis-summary-label"><?php esc_html_e('Toplam', 'servis-yonetimi'); ?></span>
				<span class="servis-count-pill servis-count-pill-primary"><?php echo esc_html($toplam); ?></span>
			</div>
			<div class="servis-summary-item">
				<span class="servis-summary-label"><?php esc_html_e('Aktif', 'servis-yonetimi'); ?></span>
				<span class="servis-count-pill servis-count-pill-success"><?php echo esc_html($aktif); ?></span>
			</div>
			<div class="servis-summary-item">
				<span class="servis-summary-label"><?php esc_html_e('Pasif', 'servis-yonetimi'); ?></span>
				<span class="servis-count-pill servis-count-pill-warning"><?php echo esc_html($pasif); ?></span>
			</div>
			<div class="servis-summary-item">
				<span class="servis-summary-label"><?php esc_html_e('Bakımda', 'servis-yonetimi'); ?></span>
				<span class="servis-count-pill servis-count-pill-info"><?php echo esc_html($bakimda); ?></span>
			</div>
		</div>

		<!-- Filtreleme -->
		<form method="get" action="">
			<input type="hidden" name="page" value="servis-araclar">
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
					<label for="s"><?php esc_html_e('Ara', 'servis-yonetimi'); ?></label>
					<input type="search" name="s" id="s" value="<?php echo esc_attr($search); ?>" placeholder="<?php esc_attr_e('Plaka, marka, model...', 'servis-yonetimi'); ?>">
				</div>
				<div class="servis-filter-item servis-filter-button">
					<button type="submit" class="button"><?php esc_html_e('Filtrele', 'servis-yonetimi'); ?></button>
				</div>
			</div>
		</form>

		<!-- Kart Grid -->
		<?php if ( empty($araclar) ): ?>
			<div class="servis-empty"><?php esc_html_e('Araç bulunamadı.', 'servis-yonetimi'); ?></div>
		<?php else: ?>
			<div class="servis-list-grid">
				<?php foreach ( $araclar as $arac ): 
					// Bu aracın bağlı olduğu servis bilgilerini al
					global $wpdb;
					$servis = $wpdb->get_row($wpdb->prepare(
						"SELECT s.*, sur.adi as surucu_adi, sur.telefon as surucu_telefon
						 FROM {$wpdb->prefix}servisler s
						 LEFT JOIN {$wpdb->prefix}servis_suruculer sur ON s.surucu_id = sur.id
						 WHERE s.arac_id = %d AND s.durum = 'aktif'
						 LIMIT 1",
						$arac->id
					));
				?>
					<div class="servis-list-card">
						<!-- Durum Badge - Sağ Üst Köşe -->
						<span class="servis-durum servis-durum-<?php echo esc_attr($arac->durum); ?> servis-durum-badge">
							<?php
							$durum_labels = array(
								'aktif' => __('Aktif', 'servis-yonetimi'),
								'pasif' => __('Pasif', 'servis-yonetimi'),
								'bakimda' => __('Bakımda', 'servis-yonetimi'),
							);
							echo esc_html($durum_labels[$arac->durum] ?? $arac->durum);
							?>
						</span>
						<div class="servis-list-card-content">
							<!-- Sol: Görseller -->
							<div class="servis-list-card-image">
								<?php 
								$arac_gorsel_id = $arac->gorsel;
								if ( ! $arac_gorsel_id ) {
									// Default görsel kontrolü
									$arac_gorsel_id = get_option('servis_yonetimi_arac_default_gorsel', 0);
								}
								if ( $arac_gorsel_id ): ?>
									<?php echo wp_get_attachment_image($arac_gorsel_id, 'medium', false, array('style' => 'width: 120px; height: 120px; object-fit: cover; border-radius: 4px;')); ?>
								<?php else: ?>
									<div style="width: 120px; height: 120px; background: #f3f4f6; border-radius: 4px; display: flex; align-items: center; justify-content: center;">
										<span class="dashicons dashicons-car" style="font-size: 48px; width: 48px; height: 48px; color: #9ca3af;"></span>
									</div>
								<?php endif; ?>
							</div>
							<!-- Sağ: Bilgiler -->
							<div class="servis-list-card-info">
								<h3><?php echo esc_html(arac_format_plaka($arac->plaka)); ?></h3>
								<div class="servis-list-meta">
									<div class="row">
										<span><?php 
											$marka = $arac->marka ? mb_ucfirst(mb_strtolower($arac->marka)) : '';
											$model = $arac->model ? mb_ucfirst(mb_strtolower($arac->model)) : '';
											echo esc_html(trim($marka . ' ' . $model));
										?></span>
									</div>
									<div class="row">
										<span><?php echo esc_html($arac->yil ?: '-'); ?></span>
									</div>
									<div class="row">
										<span><?php echo esc_html($arac->kapasite_asil . ' Asil + ' . $arac->kapasite_yedek . ' Yedek'); ?></span>
									</div>
									<?php if ( $servis && $servis->id ): ?>
										<div class="row">
											<strong><?php esc_html_e('Servis:', 'servis-yonetimi'); ?></strong>
											<span><?php echo esc_html($servis->servis_no . ' - ' . $servis->hizmet_bolgesi); ?></span>
										</div>
										<div class="row">
											<strong><?php esc_html_e('Şoför:', 'servis-yonetimi'); ?></strong>
											<span><?php echo esc_html($servis->surucu_adi ?: '-'); ?></span>
										</div>
									<?php endif; ?>
								</div>
								<div class="servis-list-actions">
									<a href="<?php echo admin_url('admin.php?page=servis-arac-yonetim&id=' . $arac->id); ?>" class="button button-small"><?php esc_html_e('Düzenle', 'servis-yonetimi'); ?></a>
									<?php if ( servis_yonetimi_current_user_can('delete_servisler') ): ?>
										<button type="button" class="button button-small arac-sil" data-id="<?php echo esc_attr($arac->id); ?>" data-nonce="<?php echo wp_create_nonce('arac_sil_' . $arac->id); ?>"><?php esc_html_e('Sil', 'servis-yonetimi'); ?></button>
									<?php endif; ?>
								</div>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

