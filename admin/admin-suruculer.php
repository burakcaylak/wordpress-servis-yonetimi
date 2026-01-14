<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Admin: Sürücüler Sayfası (Kart görünümü - aylik-yemek-listesi stili)
 */

function servis_yonetimi_suruculer_sayfa() {
	if ( ! servis_yonetimi_current_user_can('view_servisler') ) {
		wp_die(__('Bu sayfaya erişim yetkiniz yok.', 'servis-yonetimi'));
	}

	// Filtreleme
	$durum = isset($_GET['durum']) ? sanitize_text_field($_GET['durum']) : '';
	$search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';

	$args = array();
	if ( $durum ) $args['durum'] = $durum;
	if ( $search ) $args['search'] = $search;

	$suruculer = surucu_get_all($durum, $args);
	$toplam = surucu_get_count($durum);
	$aktif = surucu_get_count('aktif');
	$pasif = surucu_get_count('pasif');

	?>
	<div class="wrap" style="margin-top: 20px;">
		<h1 class="wp-heading-inline servis-page-title"><?php esc_html_e('Sürücüler', 'servis-yonetimi'); ?></h1>
		<a href="<?php echo admin_url('admin.php?page=servis-surucu-yonetim'); ?>" class="page-title-action"><?php esc_html_e('Yeni Ekle', 'servis-yonetimi'); ?></a>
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
		</div>

		<!-- Filtreleme -->
		<form method="get" action="">
			<input type="hidden" name="page" value="servis-suruculer">
			<div class="servis-filters-bar" style="margin-bottom: 20px;">
				<div class="servis-filter-item">
					<label for="durum"><?php esc_html_e('Durum', 'servis-yonetimi'); ?></label>
					<select name="durum" id="durum" onchange="this.form.submit()">
						<option value=""><?php esc_html_e('Tümü', 'servis-yonetimi'); ?></option>
						<option value="aktif" <?php selected($durum, 'aktif'); ?>><?php esc_html_e('Aktif', 'servis-yonetimi'); ?></option>
						<option value="pasif" <?php selected($durum, 'pasif'); ?>><?php esc_html_e('Pasif', 'servis-yonetimi'); ?></option>
					</select>
				</div>
				<div class="servis-filter-item">
					<label for="s"><?php esc_html_e('Ara', 'servis-yonetimi'); ?></label>
					<input type="search" name="s" id="s" value="<?php echo esc_attr($search); ?>" placeholder="<?php esc_attr_e('Ad, telefon...', 'servis-yonetimi'); ?>">
				</div>
				<div class="servis-filter-item servis-filter-button">
					<button type="submit" class="button"><?php esc_html_e('Filtrele', 'servis-yonetimi'); ?></button>
				</div>
			</div>
		</form>

		<!-- Kart Grid -->
		<?php if ( empty($suruculer) ): ?>
			<div class="servis-empty"><?php esc_html_e('Sürücü bulunamadı.', 'servis-yonetimi'); ?></div>
		<?php else: ?>
			<div class="servis-list-grid">
				<?php foreach ( $suruculer as $surucu ): 
					// Bu sürücünün bağlı olduğu servis ve araç bilgilerini al
					global $wpdb;
					$servis = $wpdb->get_row($wpdb->prepare(
						"SELECT s.*, a.plaka as arac_plaka, a.marka as arac_marka, a.model as arac_model
						 FROM {$wpdb->prefix}servisler s
						 LEFT JOIN {$wpdb->prefix}servis_araclar a ON s.arac_id = a.id
						 WHERE s.surucu_id = %d AND s.durum = 'aktif'
						 LIMIT 1",
						$surucu->id
					));
					$arac = $servis && $servis->arac_id ? arac_get_by_id($servis->arac_id) : null;
				?>
					<div class="servis-list-card">
						<!-- Durum Badge - Sağ Üst Köşe -->
						<span class="servis-durum servis-durum-<?php echo esc_attr($surucu->durum); ?> servis-durum-badge">
							<?php
							$durum_labels = array(
								'aktif' => __('Aktif', 'servis-yonetimi'),
								'pasif' => __('Pasif', 'servis-yonetimi'),
							);
							echo esc_html($durum_labels[$surucu->durum] ?? $surucu->durum);
							?>
						</span>
						<div class="servis-list-card-content">
							<!-- Sol: Görsel -->
							<div class="servis-list-card-image">
								<?php
								// Önce şoförün kendi görselini kontrol et
								$gorsel_id = $surucu->gorsel;
								
								// Eğer görsel yoksa, default görseli kontrol et
								if ( ! $gorsel_id ) {
									$gorsel_id = get_option('servis_yonetimi_surucu_default_gorsel', 0);
								}
								
								if ( $gorsel_id ) {
									echo wp_get_attachment_image($gorsel_id, 'thumbnail', false, array('style' => 'width: 80px; height: 80px; object-fit: cover; border-radius: 4px;'));
								} else {
									?>
									<div class="servis-list-card-placeholder">
										<span class="dashicons dashicons-admin-users"></span>
									</div>
									<?php
								}
								?>
							</div>
							<!-- Sağ: Bilgiler -->
							<div class="servis-list-card-info">
								<h3><?php echo esc_html($surucu->adi); ?></h3>
								<div class="servis-list-meta">
									<div class="row">
										<span><?php echo esc_html($surucu->telefon); ?></span>
									</div>
									<?php if ( $servis && $servis->id ): ?>
										<div class="row">
											<strong><?php esc_html_e('Bağlı Servis:', 'servis-yonetimi'); ?></strong>
											<span><?php echo esc_html($servis->servis_no . ' - ' . $servis->hizmet_bolgesi); ?></span>
										</div>
									<?php endif; ?>
									<?php if ( $arac ): ?>
										<div class="row">
											<strong><?php esc_html_e('Bağlı Araç:', 'servis-yonetimi'); ?></strong>
											<span><?php echo esc_html(arac_format_plaka($arac->plaka)); ?></span>
										</div>
									<?php endif; ?>
								</div>
								<div class="servis-list-actions">
									<a href="<?php echo admin_url('admin.php?page=servis-surucu-yonetim&id=' . $surucu->id); ?>" class="button button-small"><?php esc_html_e('Düzenle', 'servis-yonetimi'); ?></a>
									<?php if ( servis_yonetimi_current_user_can('delete_servisler') ): ?>
										<button type="button" class="button button-small surucu-sil" data-id="<?php echo esc_attr($surucu->id); ?>" data-nonce="<?php echo wp_create_nonce('surucu_sil_' . $surucu->id); ?>"><?php esc_html_e('Sil', 'servis-yonetimi'); ?></button>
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

