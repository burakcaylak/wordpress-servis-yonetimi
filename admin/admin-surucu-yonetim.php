<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Admin: Sürücü Yönetim Sayfası (Ekleme/Düzenleme)
 */

function servis_yonetimi_surucu_yonetim_sayfa() {
	if ( ! servis_yonetimi_current_user_can('edit_servisler') ) {
		wp_die(__('Bu sayfaya erişim yetkiniz yok.', 'servis-yonetimi'));
	}

	// Veritabanı tablosu kontrolü - yoksa oluştur
	global $wpdb;
	$table = $wpdb->prefix . 'servis_suruculer';
	$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table}'") === $table;
	if ( ! $table_exists ) {
		require_once SERVIS_YONETIMI_PATH . 'inc/db.php';
		servis_yonetimi_create_tables();
	}

	// POST işleme (form submit)
	if ( isset($_POST['action']) && $_POST['action'] === 'surucu_kaydet' && check_admin_referer('surucu_yonetim_save', 'surucu_yonetim_nonce') ) {
		global $wpdb;
		$table = $wpdb->prefix . 'servis_suruculer';

		// Tablo yoksa oluştur (POST işleme sırasında da kontrol et)
		$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table}'") === $table;
		if ( ! $table_exists ) {
			require_once SERVIS_YONETIMI_PATH . 'inc/db.php';
			servis_yonetimi_create_tables();
			// Tekrar kontrol et
			$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table}'") === $table;
			if ( ! $table_exists ) {
				echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__('Veritabanı tablosu oluşturulamadı. Lütfen Servis Yönetimi > Veritabanı sayfasından tabloları oluşturun.', 'servis-yonetimi') . '</p></div>';
				return;
			}
		}

		$surucu_id = isset($_POST['surucu_id']) ? intval($_POST['surucu_id']) : 0;
		$is_edit = $surucu_id > 0;

		// Veritabanı sütun sırasına göre: adi, telefon, gorsel, durum
		$data = array();
		$format = array();
		
		$data['adi'] = sanitize_text_field($_POST['adi']);
		$format[] = '%s';
		
		$data['telefon'] = sanitize_text_field($_POST['telefon']);
		$format[] = '%s';
		
		// Görsel null olabilir - POST'tan gelen değeri kontrol et
		$gorsel_value = isset($_POST['gorsel']) ? trim($_POST['gorsel']) : '';
		if ( ! empty($gorsel_value) && is_numeric($gorsel_value) ) {
			$data['gorsel'] = intval($gorsel_value);
			$format[] = '%d';
		} else {
			// Görsel kaldırıldıysa null yap
			$data['gorsel'] = null;
			$format[] = '%s'; // NULL için %s kullanılır
		}
		
		$data['durum'] = sanitize_text_field($_POST['durum'] ?? 'aktif');
		$format[] = '%s';

		if ( $is_edit ) {
			$result = $wpdb->update($table, $data, array('id' => $surucu_id), $format, array('%d'));
		} else {
			$result = $wpdb->insert($table, $data, $format);
			$surucu_id = $wpdb->insert_id;
		}

		if ( $result !== false ) {
			$message = $is_edit ? __('Sürücü güncellendi.', 'servis-yonetimi') : __('Sürücü eklendi.', 'servis-yonetimi');
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html($message) . '</p></div>';
			// Başarılı kayıt sonrası sayfayı düzenleme sayfasına yönlendir (verilerin doğru yüklenmesi için)
			if ( ! $is_edit ) {
				echo '<script>setTimeout(function(){ window.location.href = "' . admin_url('admin.php?page=servis-surucu-yonetim&id=' . $surucu_id) . '"; }, 500);</script>';
			}
		} else {
			$error = __('Kayıt sırasında bir hata oluştu.', 'servis-yonetimi');
			if ( $wpdb->last_error ) {
				$error .= ' ' . __('Hata:', 'servis-yonetimi') . ' ' . esc_html($wpdb->last_error);
			}
			// Tablo yoksa tekrar oluşturmayı dene
			$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table}'") === $table;
			if ( ! $table_exists ) {
				$error .= ' ' . __('Tablo bulunamadı. Lütfen Servis Yönetimi > Veritabanı sayfasından tabloları oluşturun.', 'servis-yonetimi');
			}
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html($error) . '</p></div>';
		}
	}

	$surucu_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
	$is_edit = ( $surucu_id > 0 );
	$surucu = $is_edit ? surucu_get_by_id($surucu_id) : null;

	?>
	<div class="wrap" style="margin-top: 20px;">
		<h1 style="margin-bottom: 20px;"><?php echo $is_edit ? esc_html__('Sürücüyü Düzenle', 'servis-yonetimi') : esc_html__('Yeni Sürücü Ekle', 'servis-yonetimi'); ?></h1>
		
		<form id="surucu-yonetim-form" method="post" action="" enctype="multipart/form-data">
			<?php wp_nonce_field('surucu_yonetim_save', 'surucu_yonetim_nonce'); ?>
			<input type="hidden" name="action" value="surucu_kaydet">
			<input type="hidden" name="surucu_id" value="<?php echo esc_attr($surucu_id); ?>">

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
											<label for="adi" style="font-weight: 600; color: #374151;"><?php esc_html_e('Sürücü Adı', 'servis-yonetimi'); ?> <span class="required" style="color: #dc2626;">*</span></label>
										</th>
										<td style="padding: 12px 0;">
											<input type="text" id="adi" name="adi" value="<?php echo esc_attr($surucu->adi ?? ''); ?>" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;" required>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="telefon" style="font-weight: 600; color: #374151;"><?php esc_html_e('Cep Telefonu', 'servis-yonetimi'); ?> <span class="required" style="color: #dc2626;">*</span></label>
										</th>
										<td style="padding: 12px 0;">
											<input type="tel" id="telefon" name="telefon" value="<?php echo esc_attr($surucu->telefon ?? ''); ?>" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;" required>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="gorsel" style="font-weight: 600; color: #374151;"><?php esc_html_e('Sürücü Görseli', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<div id="gorsel-preview" style="margin-bottom: 12px;">
												<?php
												$gorsel_id = $surucu->gorsel ?? 0;
												if ( $gorsel_id ) {
													$gorsel_url = wp_get_attachment_image_url($gorsel_id, 'medium');
													if ( $gorsel_url ) {
														echo '<img src="' . esc_url($gorsel_url) . '" style="max-width: 200px; height: auto; display: block; border-radius: 6px; border: 2px solid #e3e7f4; box-shadow: 0 2px 4px rgba(0,0,0,.1);" alt="Sürücü görseli">';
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
												<option value="aktif" <?php selected($surucu->durum ?? 'aktif', 'aktif'); ?>><?php esc_html_e('Aktif', 'servis-yonetimi'); ?></option>
												<option value="pasif" <?php selected($surucu->durum ?? 'aktif', 'pasif'); ?>><?php esc_html_e('Pasif', 'servis-yonetimi'); ?></option>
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
									<a href="<?php echo admin_url('admin.php?page=servis-surucu-yonetim'); ?>" class="button button-large" style="width: 100%; padding: 12px; font-size: 14px; margin-top: 10px; text-align: center; display: block; box-sizing: border-box; background: #28a745; border-color: #28a745; color: #fff;">
										<?php esc_html_e('Yeni Ekle', 'servis-yonetimi'); ?>
									</a>
									<?php endif; ?>
									<a href="<?php echo admin_url('admin.php?page=servis-suruculer'); ?>" class="button button-large" style="width: 100%; padding: 12px; font-size: 14px; margin-top: 10px; text-align: center; display: block; box-sizing: border-box;">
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

