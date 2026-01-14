<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Admin: İlçeler Sayfası
 */

// POST işleme (admin_init hook'unda - sayfa render edilmeden önce)
add_action('admin_init', 'servis_yonetimi_ilceler_process_post');
function servis_yonetimi_ilceler_process_post() {
	// Sadece ilgili sayfada çalışsın
	if ( ! isset($_GET['page']) || $_GET['page'] !== 'servis-ilceler' ) {
		return;
	}

	if ( ! servis_yonetimi_current_user_can('edit_servisler') ) {
		return;
	}

	// POST işleme (form submit sonrası redirect) - EN BAŞTA, hiçbir çıktı yapılmadan önce
	if ( isset($_POST['action']) && check_admin_referer('ilce_save', 'ilce_nonce') ) {
		if ( $_POST['action'] === 'ilce_kaydet' ) {
			$id = isset($_POST['ilce_id']) ? intval($_POST['ilce_id']) : 0;
			$il_id = intval($_POST['il_id']);
			$adi = sanitize_text_field($_POST['adi']);
			$aciklama = sanitize_textarea_field($_POST['aciklama'] ?? '');
			$sira = intval($_POST['sira'] ?? 0);
			$durum = sanitize_text_field($_POST['durum'] ?? 'aktif');

			if ( $id > 0 ) {
				$result = ilce_update($id, $il_id, $adi, $aciklama, $sira, $durum);
			} else {
				$result = ilce_add($il_id, $adi, $aciklama, $sira, $durum);
			}
			
			if ( $result !== false ) {
				// Başarılı ise listeye yönlendir
				wp_safe_redirect(admin_url('admin.php?page=servis-ilceler&updated=1'));
				exit;
			} else {
				// Hata varsa hata parametresi ile yönlendir
				wp_safe_redirect(admin_url('admin.php?page=servis-ilceler&error=1'));
				exit;
			}
		} elseif ( $_POST['action'] === 'ilce_sil' ) {
			$id = intval($_POST['ilce_id']);
			$result = ilce_delete($id);
			if ( $result !== false ) {
				wp_safe_redirect(admin_url('admin.php?page=servis-ilceler&deleted=1'));
				exit;
			} else {
				wp_safe_redirect(admin_url('admin.php?page=servis-ilceler&error=1'));
				exit;
			}
		}
	}
}

function servis_yonetimi_ilceler_sayfa() {
	if ( ! servis_yonetimi_current_user_can('edit_servisler') ) {
		wp_die(__('Bu sayfaya erişim yetkiniz yok.', 'servis-yonetimi'));
	}

	// Verileri getir (önce GET parametresini kontrol et)
	$ilce_id_param = isset($_GET['id']) ? sanitize_text_field($_GET['id']) : '';
	$ilce_id = ($ilce_id_param === 'new' || $ilce_id_param === '0' || $ilce_id_param === '') ? 0 : intval($ilce_id_param);
	$is_edit = $ilce_id > 0;
	$show_form = $is_edit || $ilce_id_param === 'new' || $ilce_id_param === '0';

	// Başarı/Hata mesajları
	if ( isset($_GET['updated']) && $_GET['updated'] == '1' ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('İlçe kaydedildi.', 'servis-yonetimi') . '</p></div>';
	}
	if ( isset($_GET['deleted']) && $_GET['deleted'] == '1' ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('İlçe silindi.', 'servis-yonetimi') . '</p></div>';
	}
	if ( isset($_GET['error']) && $_GET['error'] == '1' ) {
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__('İşlem sırasında bir hata oluştu.', 'servis-yonetimi') . '</p></div>';
	}

	// Verileri getir
	$ilce = $is_edit ? ilce_get_by_id($ilce_id) : null;
	$ilceler = ilce_get_all();
	$iller = il_get_all('aktif');
	$toplam = ilce_get_count();
	$aktif = ilce_get_count(null, 'aktif');
	$pasif = ilce_get_count(null, 'pasif');

	?>
	<div class="wrap" style="margin-top: 20px;">
		<?php if ( ! $show_form ): ?>
			<h1 class="wp-heading-inline"><?php esc_html_e('İlçeler', 'servis-yonetimi'); ?></h1>
			<a href="<?php echo admin_url('admin.php?page=servis-ilceler&id=new'); ?>" class="page-title-action"><?php esc_html_e('Yeni Ekle', 'servis-yonetimi'); ?></a>
			<hr class="wp-header-end" style="margin-bottom: 20px;">
		<?php else: ?>
			<h1 style="margin-bottom: 20px;"><?php echo $is_edit ? esc_html__('İlçeyi Düzenle', 'servis-yonetimi') : esc_html__('Yeni İlçe Ekle', 'servis-yonetimi'); ?></h1>
		<?php endif; ?>
		
		<?php if ( $show_form ): ?>
			<!-- Düzenleme/Ekleme Formu -->
			<form id="ilce-yonetim-form" method="post" action="" enctype="multipart/form-data">
				<?php wp_nonce_field('ilce_save', 'ilce_nonce'); ?>
				<input type="hidden" name="action" value="ilce_kaydet">
				<input type="hidden" name="ilce_id" value="<?php echo esc_attr($ilce_id); ?>">

				<div id="poststuff">
					<div id="post-body" class="metabox-holder columns-2">
						<div id="post-body-content">
							<!-- Temel Bilgiler -->
							<div class="postbox" style="box-shadow: 0 1px 3px rgba(0,0,0,.05); border: 1px solid #e3e7f4;">
								<h2 class="hndle">
									<span><?php esc_html_e('Temel Bilgiler', 'servis-yonetimi'); ?></span>
								</h2>
								<div class="inside" style="padding: 20px;">
									<table class="form-table" style="margin-top: 0;">
										<tr>
											<th scope="row" style="padding: 12px 0;">
												<label for="il_id" style="font-weight: 600; color: #374151;"><?php esc_html_e('İl', 'servis-yonetimi'); ?> <span class="required" style="color: #dc2626;">*</span></label>
											</th>
											<td style="padding: 12px 0;">
												<select id="il_id" name="il_id" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;" required>
													<option value=""><?php esc_html_e('İl Seçin', 'servis-yonetimi'); ?></option>
													<?php foreach ( $iller as $il ): ?>
														<option value="<?php echo esc_attr($il->id); ?>" <?php selected($ilce->il_id ?? 0, $il->id); ?>><?php echo esc_html($il->adi); ?></option>
													<?php endforeach; ?>
												</select>
												<a href="<?php echo admin_url('admin.php?page=servis-iller'); ?>" target="_blank" class="button button-small" style="margin-left: 8px; background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;"><?php esc_html_e('Yeni İl Ekle', 'servis-yonetimi'); ?></a>
											</td>
										</tr>
										<tr>
											<th scope="row" style="padding: 12px 0;">
												<label for="adi" style="font-weight: 600; color: #374151;"><?php esc_html_e('İlçe Adı', 'servis-yonetimi'); ?> <span class="required" style="color: #dc2626;">*</span></label>
											</th>
											<td style="padding: 12px 0;">
												<input type="text" id="adi" name="adi" value="<?php echo esc_attr($ilce->adi ?? ''); ?>" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;" required>
											</td>
										</tr>
										<tr>
											<th scope="row" style="padding: 12px 0;">
												<label for="aciklama" style="font-weight: 600; color: #374151;"><?php esc_html_e('Açıklama', 'servis-yonetimi'); ?></label>
											</th>
											<td style="padding: 12px 0;">
												<textarea id="aciklama" name="aciklama" rows="3" class="large-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;"><?php echo esc_textarea($ilce->aciklama ?? ''); ?></textarea>
											</td>
										</tr>
										<tr>
											<th scope="row" style="padding: 12px 0;">
												<label for="sira" style="font-weight: 600; color: #374151;"><?php esc_html_e('Sıra', 'servis-yonetimi'); ?></label>
											</th>
											<td style="padding: 12px 0;">
												<input type="number" id="sira" name="sira" value="<?php echo esc_attr($ilce->sira ?? 0); ?>" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;" min="0">
												<p class="description"><?php esc_html_e('Listeleme sırası (küçük sayılar önce görünür).', 'servis-yonetimi'); ?></p>
											</td>
										</tr>
										<tr>
											<th scope="row" style="padding: 12px 0;">
												<label for="durum" style="font-weight: 600; color: #374151;"><?php esc_html_e('Durum', 'servis-yonetimi'); ?></label>
											</th>
											<td style="padding: 12px 0;">
												<select id="durum" name="durum" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; min-width: 200px;">
													<option value="aktif" <?php selected($ilce->durum ?? 'aktif', 'aktif'); ?>><?php esc_html_e('Aktif', 'servis-yonetimi'); ?></option>
													<option value="pasif" <?php selected($ilce->durum ?? 'aktif', 'pasif'); ?>><?php esc_html_e('Pasif', 'servis-yonetimi'); ?></option>
												</select>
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
										<a href="<?php echo admin_url('admin.php?page=servis-ilceler'); ?>" class="button button-large" style="width: 100%; padding: 12px; font-size: 14px; margin-top: 10px; text-align: center; display: block; box-sizing: border-box; background: #f3f4f6; border-color: #d1d5db; color: #374151; font-weight: 500;">
											<?php esc_html_e('İptal', 'servis-yonetimi'); ?>
										</a>
									</p>
								</div>
							</div>
						</div>
					</div>
				</div>
			</form>
		<?php else: ?>
			<!-- Liste -->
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

			<!-- Tablo -->
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th style="width: 50px;"><?php esc_html_e('Sıra', 'servis-yonetimi'); ?></th>
						<th><?php esc_html_e('İl', 'servis-yonetimi'); ?></th>
						<th><?php esc_html_e('İlçe Adı', 'servis-yonetimi'); ?></th>
						<th><?php esc_html_e('Açıklama', 'servis-yonetimi'); ?></th>
						<th style="width: 100px;"><?php esc_html_e('Durum', 'servis-yonetimi'); ?></th>
						<th style="width: 150px;"><?php esc_html_e('İşlemler', 'servis-yonetimi'); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty($ilceler) ): ?>
						<tr>
							<td colspan="6" style="text-align: center; padding: 20px;">
								<?php esc_html_e('İlçe bulunamadı.', 'servis-yonetimi'); ?>
							</td>
						</tr>
					<?php else: ?>
						<?php foreach ( $ilceler as $ilce_item ): 
							$il_item = il_get_by_id($ilce_item->il_id);
						?>
							<tr>
								<td><?php echo esc_html($ilce_item->sira); ?></td>
								<td><strong><?php echo esc_html($il_item ? $il_item->adi : '-'); ?></strong></td>
								<td><strong><?php echo esc_html($ilce_item->adi); ?></strong></td>
								<td><?php echo esc_html($ilce_item->aciklama ?: '-'); ?></td>
								<td>
									<span class="servis-durum servis-durum-<?php echo esc_attr($ilce_item->durum); ?>">
										<?php
										$durum_labels = array(
											'aktif' => __('Aktif', 'servis-yonetimi'),
											'pasif' => __('Pasif', 'servis-yonetimi'),
										);
										echo esc_html($durum_labels[$ilce_item->durum] ?? $ilce_item->durum);
										?>
									</span>
								</td>
								<td>
									<div style="display: flex; gap: 8px;">
										<a href="<?php echo admin_url('admin.php?page=servis-ilceler&id=' . $ilce_item->id); ?>" class="button button-small" style="background: var(--servis-primary); border-color: var(--servis-primary); color: #fff; box-shadow: none;"><?php esc_html_e('Düzenle', 'servis-yonetimi'); ?></a>
										<form method="post" action="" style="display: inline; margin: 0;" onsubmit="return confirm('<?php esc_attr_e('Bu ilçeyi silmek istediğinizden emin misiniz?', 'servis-yonetimi'); ?>');">
											<?php wp_nonce_field('ilce_save', 'ilce_nonce'); ?>
											<input type="hidden" name="action" value="ilce_sil">
											<input type="hidden" name="ilce_id" value="<?php echo esc_attr($ilce_item->id); ?>">
											<button type="submit" class="button button-small" style="background: var(--servis-primary); border-color: var(--servis-primary); color: #fff; box-shadow: none;"><?php esc_html_e('Sil', 'servis-yonetimi'); ?></button>
										</form>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}

