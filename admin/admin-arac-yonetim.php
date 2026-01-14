<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Admin: Araç Yönetim Sayfası (Ekleme/Düzenleme)
 */

function servis_yonetimi_arac_yonetim_sayfa() {
	if ( ! servis_yonetimi_current_user_can('edit_servisler') ) {
		wp_die(__('Bu sayfaya erişim yetkiniz yok.', 'servis-yonetimi'));
	}

	// Veritabanı tablosu kontrolü - yoksa oluştur
	global $wpdb;
	$table = $wpdb->prefix . 'servis_araclar';
	$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table}'") === $table;
	if ( ! $table_exists ) {
		require_once SERVIS_YONETIMI_PATH . 'inc/db.php';
		servis_yonetimi_create_tables();
	}

	// POST işleme (form submit)
	if ( isset($_POST['action']) && $_POST['action'] === 'arac_kaydet' && check_admin_referer('arac_yonetim_save', 'arac_yonetim_nonce') ) {
		global $wpdb;
		$table = $wpdb->prefix . 'servis_araclar';

		$arac_id = isset($_POST['arac_id']) ? intval($_POST['arac_id']) : 0;
		$is_edit = $arac_id > 0;

		// Plaka kontrolü
		$plaka = sanitize_text_field($_POST['plaka']);
		$existing = arac_get_by_plaka($plaka);
		if ( $existing && $existing->id != $arac_id ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__('Bu plaka zaten kayıtlı.', 'servis-yonetimi') . '</p></div>';
		} else {
			// Veritabanı sütun sırasına göre: plaka, marka, model, yil, kapasite_asil, kapasite_yedek, gorsel, stajyer, taseron, durum
			$data = array();
			$format = array();
			
			$data['plaka'] = $plaka;
			$format[] = '%s';
			
			$data['marka'] = sanitize_text_field($_POST['marka'] ?? '');
			$format[] = '%s';
			
			$data['model'] = sanitize_text_field($_POST['model'] ?? '');
			$format[] = '%s';
			
			if ( ! empty($_POST['yil']) ) {
				$data['yil'] = intval($_POST['yil']);
				$format[] = '%d';
			}
			
			$data['kapasite_asil'] = intval($_POST['kapasite_asil']);
			$format[] = '%d';
			
			$data['kapasite_yedek'] = intval($_POST['kapasite_yedek'] ?? 0);
			$format[] = '%d';
			
			if ( ! empty($_POST['gorsel']) ) {
				$data['gorsel'] = intval($_POST['gorsel']);
				$format[] = '%d';
			}
			
			// Stajyer ve Taşeron kaldırıldı - başka yerde kullanılacak
			// Varsayılan değerler olarak 0 bırakıyoruz
			$data['stajyer'] = 0;
			$format[] = '%d';
			
			$data['taseron'] = 0;
			$format[] = '%d';
			
			$data['durum'] = sanitize_text_field($_POST['durum'] ?? 'aktif');
			$format[] = '%s';

			if ( $is_edit ) {
				$result = $wpdb->update($table, $data, array('id' => $arac_id), $format, array('%d'));
			} else {
				$result = $wpdb->insert($table, $data, $format);
				$arac_id = $wpdb->insert_id;
			}

			if ( $result !== false ) {
				$message = $is_edit ? __('Araç güncellendi.', 'servis-yonetimi') : __('Araç eklendi.', 'servis-yonetimi');
				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html($message) . '</p></div>';
				// Başarılı kayıt sonrası sayfayı düzenleme sayfasına yönlendir (verilerin doğru yüklenmesi için)
				if ( ! $is_edit ) {
					echo '<script>setTimeout(function(){ window.location.href = "' . admin_url('admin.php?page=servis-arac-yonetim&id=' . $arac_id) . '"; }, 500);</script>';
				}
			} else {
				$error = __('Kayıt sırasında bir hata oluştu.', 'servis-yonetimi');
				echo '<div class="notice notice-error is-dismissible"><p>' . esc_html($error) . '</p></div>';
			}
		}
	}

	$arac_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
	$is_edit = ( $arac_id > 0 );
	$arac = $is_edit ? arac_get_by_id($arac_id) : null;

	?>
	<div class="wrap" style="margin-top: 20px;">
		<h1 style="margin-bottom: 20px;"><?php echo $is_edit ? esc_html__('Aracı Düzenle', 'servis-yonetimi') : esc_html__('Yeni Araç Ekle', 'servis-yonetimi'); ?></h1>
		
		<form id="arac-yonetim-form" method="post" action="" enctype="multipart/form-data">
			<?php wp_nonce_field('arac_yonetim_save', 'arac_yonetim_nonce'); ?>
			<input type="hidden" name="action" value="arac_kaydet">
			<input type="hidden" name="arac_id" value="<?php echo esc_attr($arac_id); ?>">

			<div id="poststuff">
				<div id="post-body" class="metabox-holder columns-2">
					<div id="post-body-content">
						<!-- Temel Bilgiler -->
						<div class="postbox" style="box-shadow: 0 1px 3px rgba(0,0,0,.05); border: 1px solid #e3e7f4;">
							<h2 class="hndle" style="padding: 12px 15px; background: #f9fafb; border-bottom: 1px solid #e3e7f4;">
								<span style="color: var(--servis-primary); font-weight: 600;"><?php esc_html_e('Temel Bilgiler', 'servis-yonetimi'); ?></span>
							</h2>
							<div class="inside" style="padding: 20px;">
								<table class="form-table" style="margin-top: 0;">
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="plaka" style="font-weight: 600; color: #374151;"><?php esc_html_e('Araç Plakası', 'servis-yonetimi'); ?> <span class="required" style="color: #dc2626;">*</span></label>
										</th>
										<td style="padding: 12px 0;">
											<input type="text" id="plaka" name="plaka" value="<?php echo esc_attr($arac->plaka ?? ''); ?>" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;" required>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="marka" style="font-weight: 600; color: #374151;"><?php esc_html_e('Araç Marka', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<input type="text" id="marka" name="marka" value="<?php echo esc_attr($arac->marka ?? ''); ?>" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;">
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="model" style="font-weight: 600; color: #374151;"><?php esc_html_e('Araç Model', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<input type="text" id="model" name="model" value="<?php echo esc_attr($arac->model ?? ''); ?>" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;">
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="yil" style="font-weight: 600; color: #374151;"><?php esc_html_e('Araç Yılı', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<input type="number" id="yil" name="yil" value="<?php echo esc_attr($arac->yil ?? ''); ?>" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;" min="1900" max="<?php echo date('Y') + 1; ?>">
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="kapasite_asil" style="font-weight: 600; color: #374151;"><?php esc_html_e('Kapasite (Asıl)', 'servis-yonetimi'); ?> <span class="required" style="color: #dc2626;">*</span></label>
										</th>
										<td style="padding: 12px 0;">
											<input type="number" id="kapasite_asil" name="kapasite_asil" value="<?php echo esc_attr($arac->kapasite_asil ?? ''); ?>" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;" min="1" required>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="kapasite_yedek" style="font-weight: 600; color: #374151;"><?php esc_html_e('Kapasite (Yedek)', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<input type="number" id="kapasite_yedek" name="kapasite_yedek" value="<?php echo esc_attr($arac->kapasite_yedek ?? 0); ?>" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;" min="0">
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="gorsel" style="font-weight: 600; color: #374151;"><?php esc_html_e('Araç Görseli', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<div id="gorsel-preview" style="margin-bottom: 12px;">
												<?php
												$gorsel_id = $arac->gorsel ?? 0;
												if ( $gorsel_id ) {
													$gorsel_url = wp_get_attachment_image_url($gorsel_id, 'medium');
													if ( $gorsel_url ) {
														echo '<img src="' . esc_url($gorsel_url) . '" style="max-width: 200px; height: auto; display: block; border-radius: 6px; border: 2px solid #e3e7f4; box-shadow: 0 2px 4px rgba(0,0,0,.1);" alt="Araç görseli">';
													}
												}
												?>
											</div>
											<input type="hidden" id="gorsel" name="gorsel" value="<?php echo esc_attr($gorsel_id); ?>">
											<div style="display: flex; gap: 8px;">
												<button type="button" class="button servis-media-upload" data-target="gorsel" style="background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;"><?php esc_html_e('Görsel Seç', 'servis-yonetimi'); ?></button>
												<button type="button" class="button servis-media-remove" data-target="gorsel" style="<?php echo $gorsel_id ? '' : 'display:none;'; ?>"><?php esc_html_e('Kaldır', 'servis-yonetimi'); ?></button>
											</div>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="durum" style="font-weight: 600; color: #374151;"><?php esc_html_e('Durum', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<select id="durum" name="durum" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; min-width: 200px;">
												<option value="aktif" <?php selected($arac->durum ?? 'aktif', 'aktif'); ?>><?php esc_html_e('Aktif', 'servis-yonetimi'); ?></option>
												<option value="pasif" <?php selected($arac->durum ?? 'aktif', 'pasif'); ?>><?php esc_html_e('Pasif', 'servis-yonetimi'); ?></option>
												<option value="bakimda" <?php selected($arac->durum ?? 'aktif', 'bakimda'); ?>><?php esc_html_e('Bakımda', 'servis-yonetimi'); ?></option>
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
									<button type="submit" class="button button-primary button-large" style="width: 100%; padding: 12px; font-size: 14px; font-weight: 600; background: var(--servis-primary); border-color: var(--servis-primary); color: #fff; box-shadow: 0 2px 4px rgba(0,0,0,.1);">
										<?php echo $is_edit ? esc_html__('Güncelle', 'servis-yonetimi') : esc_html__('Kaydet', 'servis-yonetimi'); ?>
									</button>
									<?php if ( $is_edit ) : ?>
									<a href="<?php echo admin_url('admin.php?page=servis-arac-yonetim'); ?>" class="button button-large" style="width: 100%; padding: 12px; font-size: 14px; margin-top: 10px; text-align: center; display: block; box-sizing: border-box; background: #28a745; border-color: #28a745; color: #fff;">
										<?php esc_html_e('Yeni Ekle', 'servis-yonetimi'); ?>
									</a>
									<?php endif; ?>
									<a href="<?php echo admin_url('admin.php?page=servis-araclar'); ?>" class="button button-large" style="width: 100%; padding: 12px; font-size: 14px; margin-top: 10px; text-align: center; display: block; box-sizing: border-box;">
										<?php esc_html_e('İptal', 'servis-yonetimi'); ?>
									</a>
								</p>
							</div>
						</div>
					</div>
				</div>
			</div>
		</form>
	</div>
	<?php
}

