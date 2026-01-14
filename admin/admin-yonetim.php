<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Admin: Servis Yönetim Sayfası (Ekleme/Düzenleme)
 */

function servis_yonetimi_yonetim_sayfa() {
	if ( ! servis_yonetimi_current_user_can('edit_servisler') ) {
		wp_die(__('Bu sayfaya erişim yetkiniz yok.', 'servis-yonetimi'));
	}

	// POST işleme (form submit)
	if ( isset($_POST['action']) && $_POST['action'] === 'servis_kaydet' && check_admin_referer('servis_yonetim_save', 'servis_yonetim_nonce') ) {
		global $wpdb;
		$table = $wpdb->prefix . 'servisler';

		$servis_id = isset($_POST['servis_id']) ? intval($_POST['servis_id']) : 0;
		$is_edit = $servis_id > 0;

		// Gidiş/Dönüş araç ve şoför bilgileri
		$servis_tipi = sanitize_text_field($_POST['servis_tipi'] ?? 'gidis');
		$gidis_arac_id = ! empty($_POST['gidis_arac_id']) ? intval($_POST['gidis_arac_id']) : null;
		$gidis_surucu_id = ! empty($_POST['gidis_surucu_id']) ? intval($_POST['gidis_surucu_id']) : null;
		$donus_arac_id = ! empty($_POST['donus_arac_id']) ? intval($_POST['donus_arac_id']) : null;
		$donus_surucu_id = ! empty($_POST['donus_surucu_id']) ? intval($_POST['donus_surucu_id']) : null;
		
		// Geriye dönük uyumluluk için arac_id ve surucu_id (gidiş için kullan)
		$arac_id = $gidis_arac_id;
		$surucu_id = $gidis_surucu_id;

		$data = array(
			'servis_no' => sanitize_text_field($_POST['servis_no']),
			'hizmet_bolgesi' => sanitize_text_field($_POST['hizmet_bolgesi']),
			'il_id' => ! empty($_POST['il_id']) ? intval($_POST['il_id']) : null,
			'ilce_id' => ! empty($_POST['ilce_id']) ? intval($_POST['ilce_id']) : null,
			'semt_id' => ! empty($_POST['semt_id']) ? intval($_POST['semt_id']) : null,
			'hareket_saati' => sanitize_text_field($_POST['hareket_saati']),
			'donus_saati' => sanitize_text_field($_POST['donus_saati'] ?? ''),
			'arac_id' => $arac_id,
			'surucu_id' => $surucu_id,
			'gidis_arac_id' => $gidis_arac_id,
			'gidis_surucu_id' => $gidis_surucu_id,
			'donus_arac_id' => $donus_arac_id,
			'donus_surucu_id' => $donus_surucu_id,
			'durum' => sanitize_text_field($_POST['durum'] ?? 'aktif'),
			'servis_tipi' => $servis_tipi,
			'anahtar_kelimeler' => sanitize_textarea_field($_POST['anahtar_kelimeler'] ?? ''),
			'notlar' => sanitize_textarea_field($_POST['notlar'] ?? ''),
		);

		$format = array('%s', '%s', '%d', '%d', '%d', '%s', '%s', '%d', '%d', '%d', '%d', '%d', '%d', '%s', '%s', '%s', '%s');

		if ( $is_edit ) {
			$result = $wpdb->update($table, $data, array('id' => $servis_id), $format, array('%d'));
		} else {
			$result = $wpdb->insert($table, $data, $format);
			$servis_id = $wpdb->insert_id;
		}

		if ( $result !== false ) {
			$message = $is_edit ? __('Servis güncellendi.', 'servis-yonetimi') : __('Servis eklendi.', 'servis-yonetimi');
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html($message) . '</p></div>';
			// Başarılı kayıt sonrası sayfayı düzenleme sayfasına yönlendir (verilerin doğru yüklenmesi için)
			if ( ! $is_edit ) {
				echo '<script>setTimeout(function(){ window.location.href = "' . admin_url('admin.php?page=servis-yonetim&id=' . $servis_id) . '"; }, 500);</script>';
			}
		} else {
			$error = __('Kayıt sırasında bir hata oluştu.', 'servis-yonetimi');
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html($error) . '</p></div>';
		}
	}

	$servis_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
	$is_edit = ( $servis_id > 0 );
	$servis = $is_edit ? servis_get_by_id($servis_id) : null;

	// Duraklar
	$duraklar = $servis_id ? servis_get_duraklari($servis_id) : array();

	// Araç ve sürücü listeleri
	$araclar = arac_get_all('aktif');
	$suruculer = surucu_get_all('aktif');
	$hizmet_bolgeleri = hizmet_bolgesi_get_all('aktif');
	
	// İl/İlçe/Semt listeleri
	$iller = il_get_all('aktif');
	$ilceler = $servis && $servis->il_id ? ilce_get_all($servis->il_id, 'aktif') : array();
	$semtler = $servis && $servis->ilce_id ? semt_get_all($servis->ilce_id, 'aktif') : array();
	
	// Tüm ilçe ve semt verilerini JavaScript'e gönder (AJAX yerine client-side kullanım için)
	$tum_ilceler = ilce_get_all(null, 'aktif');
	$tum_semtler = semt_get_all(null, 'aktif');
	
	$ilceler_data = array();
	foreach ( $tum_ilceler as $ilce_item ) {
		if ( ! isset($ilceler_data[$ilce_item->il_id]) ) {
			$ilceler_data[$ilce_item->il_id] = array();
		}
		$ilceler_data[$ilce_item->il_id][] = array(
			'id' => $ilce_item->id,
			'adi' => $ilce_item->adi,
		);
	}
	
	$semtler_data = array();
	foreach ( $tum_semtler as $semt_item ) {
		if ( ! isset($semtler_data[$semt_item->ilce_id]) ) {
			$semtler_data[$semt_item->ilce_id] = array();
		}
		$semtler_data[$semt_item->ilce_id][] = array(
			'id' => $semt_item->id,
			'adi' => $semt_item->adi,
		);
	}

	// Seçili araç ve sürücü bilgileri (geriye dönük uyumluluk için)
	$arac = $servis && $servis->arac_id ? arac_get_by_id($servis->arac_id) : null;
	$surucu = $servis && $servis->surucu_id ? surucu_get_by_id($servis->surucu_id) : null;
	
	// Gidiş/Dönüş araç ve şoför bilgileri
	$gidis_arac = null;
	$gidis_surucu = null;
	$donus_arac = null;
	$donus_surucu = null;
	
	if ( $servis ) {
		// Önce yeni kolonları kontrol et, yoksa eski kolonları kullan
		$gidis_arac_id = isset($servis->gidis_arac_id) && $servis->gidis_arac_id ? $servis->gidis_arac_id : ($servis->arac_id ?? null);
		$gidis_surucu_id = isset($servis->gidis_surucu_id) && $servis->gidis_surucu_id ? $servis->gidis_surucu_id : ($servis->surucu_id ?? null);
		$donus_arac_id = isset($servis->donus_arac_id) && $servis->donus_arac_id ? $servis->donus_arac_id : null;
		$donus_surucu_id = isset($servis->donus_surucu_id) && $servis->donus_surucu_id ? $servis->donus_surucu_id : null;
		
		$gidis_arac = $gidis_arac_id ? arac_get_by_id($gidis_arac_id) : null;
		$gidis_surucu = $gidis_surucu_id ? surucu_get_by_id($gidis_surucu_id) : null;
		$donus_arac = $donus_arac_id ? arac_get_by_id($donus_arac_id) : null;
		$donus_surucu = $donus_surucu_id ? surucu_get_by_id($donus_surucu_id) : null;
	}

	// Google Maps API Key
	$maps_api_key = get_option('servis_yonetimi_maps_api_key', '');
	
	// Harita ayarları
	$maps_marker_gorsel = get_option('servis_yonetimi_maps_marker_gorsel', 0);
	$maps_marker_boyut = get_option('servis_yonetimi_maps_marker_boyut', 50);
	$maps_rota_rengi = get_option('servis_yonetimi_maps_rota_rengi', '#FF0000');
	$maps_rota_kalinlik = get_option('servis_yonetimi_maps_rota_kalinlik', 6);
	$maps_varsayilan_zoom = get_option('servis_yonetimi_maps_varsayilan_zoom', 12);
	$maps_varsayilan_lat = get_option('servis_yonetimi_maps_varsayilan_lat', 41.0082);
	$maps_varsayilan_lng = get_option('servis_yonetimi_maps_varsayilan_lng', 28.9784);
	
	// Marker görsel URL'i
	$maps_marker_gorsel_url = '';
	if ( $maps_marker_gorsel ) {
		$maps_marker_gorsel_url = wp_get_attachment_image_url($maps_marker_gorsel, 'full');
	}
	
	// Kaydedilen güzergah polyline
	$guzergah_polyline = $servis && isset($servis->guzergah_polyline) ? $servis->guzergah_polyline : '';
	$guzergah_noktalari = $servis && isset($servis->guzergah_noktalari) && !empty($servis->guzergah_noktalari) ? json_decode($servis->guzergah_noktalari, true) : array();

	// Tüm araç ve sürücü bilgilerini JavaScript'e gönder (AJAX yerine client-side kullanım için)
	$araclar_data = array();
	foreach ( $araclar as $arac_item ) {
		$araclar_data[$arac_item->id] = array(
			'plaka' => arac_format_plaka($arac_item->plaka),
			'marka' => mb_ucfirst(mb_strtolower($arac_item->marka ?: '')),
			'model' => mb_ucfirst(mb_strtolower($arac_item->model ?: '')),
			'yil' => $arac_item->yil ?: '-',
			'kapasite_asil' => $arac_item->kapasite_asil,
			'kapasite_yedek' => $arac_item->kapasite_yedek,
		);
	}

	$suruculer_data = array();
	foreach ( $suruculer as $surucu_item ) {
		$suruculer_data[$surucu_item->id] = array(
			'adi' => $surucu_item->adi,
			'telefon' => $surucu_item->telefon,
		);
	}

	?>
	<div class="wrap" style="margin-top: 20px;">
		<h1 style="margin-bottom: 20px;"><?php echo $is_edit ? esc_html__('Servisi Düzenle', 'servis-yonetimi') : esc_html__('Yeni Servis Ekle', 'servis-yonetimi'); ?></h1>
		
		<form id="servis-yonetim-form" method="post" action="" enctype="multipart/form-data">
			<?php wp_nonce_field('servis_yonetim_save', 'servis_yonetim_nonce'); ?>
			<input type="hidden" name="action" value="servis_kaydet">
			<input type="hidden" name="servis_id" value="<?php echo esc_attr($servis_id); ?>">

			<div id="poststuff">
				<div id="post-body" class="metabox-holder columns-2">
					<div id="post-body-content">
						<!-- Temel Bilgiler -->
						<div class="postbox" style="box-shadow: 0 1px 3px rgba(0,0,0,.05); border: 1px solid #e3e7f4; margin-bottom: 20px;">
							<h2 class="hndle" style="padding: 12px 15px; background: #f9fafb; border-bottom: 1px solid #e3e7f4;">
								<span style="color: var(--servis-primary); font-weight: 600;"><?php esc_html_e('Temel Bilgiler', 'servis-yonetimi'); ?></span>
							</h2>
							<div class="inside" style="padding: 20px;">
								<table class="form-table" style="margin-top: 0;">
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="servis_no" style="font-weight: 600; color: #374151;"><?php esc_html_e('Servis Numarası', 'servis-yonetimi'); ?> <span class="required" style="color: #dc2626;">*</span></label>
										</th>
										<td style="padding: 12px 0;">
											<input type="text" id="servis_no" name="servis_no" value="<?php echo esc_attr($servis->servis_no ?? ''); ?>" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;" required>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="hizmet_bolgesi" style="font-weight: 600; color: #374151;"><?php esc_html_e('Hizmet Bölgesi', 'servis-yonetimi'); ?> <span class="required" style="color: #dc2626;">*</span></label>
										</th>
										<td style="padding: 12px 0;">
											<select id="hizmet_bolgesi" name="hizmet_bolgesi" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;" required>
												<option value=""><?php esc_html_e('-- Hizmet Bölgesi Seçin --', 'servis-yonetimi'); ?></option>
												<?php foreach ( $hizmet_bolgeleri as $bolge ): ?>
													<option value="<?php echo esc_attr($bolge->adi); ?>" <?php selected($servis->hizmet_bolgesi ?? '', $bolge->adi); ?>>
														<?php echo esc_html($bolge->adi); ?>
													</option>
												<?php endforeach; ?>
											</select>
											<a href="<?php echo admin_url('admin.php?page=servis-hizmet-bolgeleri'); ?>" target="_blank" class="button button-small" style="margin-left: 8px; background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;"><?php esc_html_e('Yeni Bölge Ekle', 'servis-yonetimi'); ?></a>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="il_id" style="font-weight: 600; color: #374151;"><?php esc_html_e('İl', 'servis-yonetimi'); ?> <span class="required" style="color: #dc2626;">*</span></label>
										</th>
										<td style="padding: 12px 0;">
											<select id="il_id" name="il_id" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;" required>
												<option value=""><?php esc_html_e('-- İl Seçin --', 'servis-yonetimi'); ?></option>
												<?php foreach ( $iller as $il ): ?>
													<option value="<?php echo esc_attr($il->id); ?>" <?php selected($servis->il_id ?? 0, $il->id); ?>><?php echo esc_html($il->adi); ?></option>
												<?php endforeach; ?>
											</select>
											<a href="<?php echo admin_url('admin.php?page=servis-iller'); ?>" target="_blank" class="button button-small" style="margin-left: 8px; background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;"><?php esc_html_e('Yeni İl Ekle', 'servis-yonetimi'); ?></a>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="ilce_id" style="font-weight: 600; color: #374151;"><?php esc_html_e('İlçe', 'servis-yonetimi'); ?> <span class="required" style="color: #dc2626;">*</span></label>
										</th>
										<td style="padding: 12px 0;">
											<select id="ilce_id" name="ilce_id" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;" required>
												<option value=""><?php esc_html_e('-- Önce İl Seçin --', 'servis-yonetimi'); ?></option>
												<?php foreach ( $ilceler as $ilce ): ?>
													<option value="<?php echo esc_attr($ilce->id); ?>" <?php selected($servis->ilce_id ?? 0, $ilce->id); ?>><?php echo esc_html($ilce->adi); ?></option>
												<?php endforeach; ?>
											</select>
											<a href="<?php echo admin_url('admin.php?page=servis-ilceler'); ?>" target="_blank" class="button button-small" style="margin-left: 8px; background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;"><?php esc_html_e('Yeni İlçe Ekle', 'servis-yonetimi'); ?></a>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="semt_id" style="font-weight: 600; color: #374151;"><?php esc_html_e('Semt', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<select id="semt_id" name="semt_id" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;">
												<option value=""><?php esc_html_e('-- Semt Seçmek İsteğe Bağlı --', 'servis-yonetimi'); ?></option>
												<?php foreach ( $semtler as $semt ): ?>
													<option value="<?php echo esc_attr($semt->id); ?>" <?php selected($servis->semt_id ?? 0, $semt->id); ?>><?php echo esc_html($semt->adi); ?></option>
												<?php endforeach; ?>
											</select>
											<a href="<?php echo admin_url('admin.php?page=servis-semtler'); ?>" target="_blank" class="button button-small" style="margin-left: 8px; background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;"><?php esc_html_e('Yeni Semt Ekle', 'servis-yonetimi'); ?></a>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="servis_tipi" style="font-weight: 600; color: #374151;"><?php esc_html_e('Servis Tipi', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<select id="servis_tipi" name="servis_tipi" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; min-width: 200px;">
												<option value="gidis" <?php selected($servis->servis_tipi ?? 'gidis', 'gidis'); ?>><?php esc_html_e('Gidiş', 'servis-yonetimi'); ?></option>
												<option value="donus" <?php selected($servis->servis_tipi ?? 'gidis', 'donus'); ?>><?php esc_html_e('Dönüş', 'servis-yonetimi'); ?></option>
												<option value="cift" <?php selected($servis->servis_tipi ?? 'gidis', 'cift'); ?>><?php esc_html_e('Çift (Gidiş-Dönüş)', 'servis-yonetimi'); ?></option>
											</select>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="hareket_saati" style="font-weight: 600; color: #374151;"><?php esc_html_e('Hareket Saati', 'servis-yonetimi'); ?> <span class="required" style="color: #dc2626;">*</span></label>
										</th>
										<td style="padding: 12px 0;">
											<input type="time" id="hareket_saati" name="hareket_saati" value="<?php echo esc_attr($servis->hareket_saati ?? ''); ?>" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 200px;" required>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="donus_saati" style="font-weight: 600; color: #374151;"><?php esc_html_e('Dönüş Saati', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<input type="time" id="donus_saati" name="donus_saati" value="<?php echo esc_attr($servis->donus_saati ?? ''); ?>" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 200px;">
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="durum" style="font-weight: 600; color: #374151;"><?php esc_html_e('Durum', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<select id="durum" name="durum" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; min-width: 200px;">
												<option value="aktif" <?php selected($servis->durum ?? 'aktif', 'aktif'); ?>><?php esc_html_e('Aktif', 'servis-yonetimi'); ?></option>
												<option value="pasif" <?php selected($servis->durum ?? 'aktif', 'pasif'); ?>><?php esc_html_e('Pasif', 'servis-yonetimi'); ?></option>
												<option value="bakimda" <?php selected($servis->durum ?? 'aktif', 'bakimda'); ?>><?php esc_html_e('Bakımda', 'servis-yonetimi'); ?></option>
											</select>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="anahtar_kelimeler" style="font-weight: 600; color: #374151;"><?php esc_html_e('Anahtar Kelimeler', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<textarea id="anahtar_kelimeler" name="anahtar_kelimeler" rows="4" class="large-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 600px;" placeholder="<?php esc_attr_e('Frontend araması için anahtar kelimeler (virgülle ayırabilirsiniz)', 'servis-yonetimi'); ?>"><?php echo esc_textarea($servis->anahtar_kelimeler ?? ''); ?></textarea>
											<p class="description" style="margin-top: 8px; color: #6b7280; font-size: 13px;"><?php esc_html_e('Kullanıcı tarafında Servis güzergâhı aramak için konum veya durak isimlerini yazın. Örnek: İstanbul, Kağıthane, 4. Levent, Güneşli (virgülle ayırabilirsiniz).', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="notlar" style="font-weight: 600; color: #374151;"><?php esc_html_e('Notlar', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<textarea id="notlar" name="notlar" rows="6" class="large-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 600px;" placeholder="<?php esc_attr_e('Servis hakkında notlar, özel bilgiler veya hatırlatmalar...', 'servis-yonetimi'); ?>"><?php echo esc_textarea($servis->notlar ?? ''); ?></textarea>
											<p class="description" style="margin-top: 8px; color: #6b7280; font-size: 13px;"><?php esc_html_e('Servis hakkında özel notlar, hatırlatmalar veya ek bilgiler buraya yazılabilir.', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
								</table>
							</div>
						</div>

						<!-- Araç ve Sürücü Bilgileri -->
						<?php 
						$servis_tipi = $servis->servis_tipi ?? 'gidis';
						$gidis_arac_id = isset($servis->gidis_arac_id) && $servis->gidis_arac_id ? $servis->gidis_arac_id : ($servis->arac_id ?? null);
						$gidis_surucu_id = isset($servis->gidis_surucu_id) && $servis->gidis_surucu_id ? $servis->gidis_surucu_id : ($servis->surucu_id ?? null);
						$donus_arac_id = isset($servis->donus_arac_id) && $servis->donus_arac_id ? $servis->donus_arac_id : null;
						$donus_surucu_id = isset($servis->donus_surucu_id) && $servis->donus_surucu_id ? $servis->donus_surucu_id : null;
						?>
						
						<!-- Gidiş Araç ve Sürücü -->
						<div class="postbox" id="gidis-arac-surucu-box" style="box-shadow: 0 1px 3px rgba(0,0,0,.05); border: 1px solid #e3e7f4; margin-bottom: 20px; <?php echo ($servis_tipi === 'donus') ? 'display: none;' : ''; ?>">
							<h2 class="hndle" style="padding: 12px 15px; background: #f9fafb; border-bottom: 1px solid #e3e7f4;">
								<span style="color: var(--servis-primary); font-weight: 600;"><?php esc_html_e('Gidiş Araç ve Sürücü Bilgileri', 'servis-yonetimi'); ?></span>
							</h2>
							<div class="inside" style="padding: 20px;">
								<table class="form-table" style="margin-top: 0;">
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="gidis_arac_id" style="font-weight: 600; color: #374151;"><?php esc_html_e('Gidiş Araç Seç', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<select id="gidis_arac_id" name="gidis_arac_id" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;">
												<option value=""><?php esc_html_e('-- Araç Seçin --', 'servis-yonetimi'); ?></option>
												<?php foreach ( $araclar as $arac_item ): 
													$marka = $arac_item->marka ? mb_ucfirst(mb_strtolower($arac_item->marka)) : '';
													$model = $arac_item->model ? mb_ucfirst(mb_strtolower($arac_item->model)) : '';
												?>
													<option value="<?php echo esc_attr($arac_item->id); ?>" <?php selected($gidis_arac_id ?? 0, $arac_item->id); ?>>
														<?php echo esc_html(arac_format_plaka($arac_item->plaka) . ' - ' . trim($marka . ' ' . $model)); ?>
													</option>
												<?php endforeach; ?>
											</select>
											<a href="<?php echo admin_url('admin.php?page=servis-arac-yonetim'); ?>" target="_blank" class="button button-small" style="margin-left: 8px; background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;"><?php esc_html_e('Yeni Araç Ekle', 'servis-yonetimi'); ?></a>
										</td>
									</tr>
									<tr id="gidis-arac-bilgileri-row" style="<?php echo $gidis_arac ? '' : 'display: none;'; ?>">
										<th scope="row" style="padding: 12px 0;">
											<span style="font-weight: 600; color: #374151;"><?php esc_html_e('Seçili Gidiş Araç Bilgileri', 'servis-yonetimi'); ?></span>
										</th>
										<td style="padding: 12px 0;">
											<div id="gidis-arac-bilgileri-container" style="background: #f9fafb; padding: 15px; border-radius: 4px; border: 1px solid #e3e7f4;">
												<?php if ( $gidis_arac ): ?>
													<p style="margin: 0 0 8px 0;"><strong><?php esc_html_e('Plaka:', 'servis-yonetimi'); ?></strong> <?php echo esc_html(arac_format_plaka($gidis_arac->plaka)); ?></p>
													<p style="margin: 0 0 8px 0;"><strong><?php esc_html_e('Marka:', 'servis-yonetimi'); ?></strong> <?php echo esc_html(mb_ucfirst(mb_strtolower($gidis_arac->marka ?: ''))); ?></p>
													<p style="margin: 0 0 8px 0;"><strong><?php esc_html_e('Model:', 'servis-yonetimi'); ?></strong> <?php echo esc_html(mb_ucfirst(mb_strtolower($gidis_arac->model ?: ''))); ?></p>
													<p style="margin: 0 0 8px 0;"><strong><?php esc_html_e('Yıl:', 'servis-yonetimi'); ?></strong> <?php echo esc_html($gidis_arac->yil ?: '-'); ?></p>
													<p style="margin: 0;"><strong><?php esc_html_e('Kapasite:', 'servis-yonetimi'); ?></strong> <?php echo esc_html($gidis_arac->kapasite_asil . ' ' . __('Asil', 'servis-yonetimi') . ' + ' . $gidis_arac->kapasite_yedek . ' ' . __('Yedek', 'servis-yonetimi')); ?></p>
												<?php endif; ?>
											</div>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="gidis_surucu_id" style="font-weight: 600; color: #374151;"><?php esc_html_e('Gidiş Sürücü Seç', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<select id="gidis_surucu_id" name="gidis_surucu_id" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;">
												<option value=""><?php esc_html_e('-- Sürücü Seçin --', 'servis-yonetimi'); ?></option>
												<?php foreach ( $suruculer as $surucu_item ): ?>
													<option value="<?php echo esc_attr($surucu_item->id); ?>" <?php selected($gidis_surucu_id ?? 0, $surucu_item->id); ?>>
														<?php echo esc_html($surucu_item->adi . ' - ' . $surucu_item->telefon); ?>
													</option>
												<?php endforeach; ?>
											</select>
											<a href="<?php echo admin_url('admin.php?page=servis-surucu-yonetim'); ?>" target="_blank" class="button button-small" style="margin-left: 8px; background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;"><?php esc_html_e('Yeni Sürücü Ekle', 'servis-yonetimi'); ?></a>
										</td>
									</tr>
									<tr id="gidis-surucu-bilgileri-row" style="<?php echo $gidis_surucu ? '' : 'display: none;'; ?>">
										<th scope="row" style="padding: 12px 0;">
											<span style="font-weight: 600; color: #374151;"><?php esc_html_e('Seçili Gidiş Sürücü Bilgileri', 'servis-yonetimi'); ?></span>
										</th>
										<td style="padding: 12px 0;">
											<div id="gidis-surucu-bilgileri-container" style="background: #f9fafb; padding: 15px; border-radius: 4px; border: 1px solid #e3e7f4;">
												<?php if ( $gidis_surucu ): ?>
													<p style="margin: 0 0 8px 0;"><strong><?php esc_html_e('Ad:', 'servis-yonetimi'); ?></strong> <?php echo esc_html($gidis_surucu->adi); ?></p>
													<p style="margin: 0;"><strong><?php esc_html_e('Telefon:', 'servis-yonetimi'); ?></strong> <?php echo esc_html($gidis_surucu->telefon); ?></p>
												<?php endif; ?>
											</div>
										</td>
									</tr>
								</table>
							</div>
						</div>
						
						<!-- Dönüş Araç ve Sürücü -->
						<div class="postbox" id="donus-arac-surucu-box" style="box-shadow: 0 1px 3px rgba(0,0,0,.05); border: 1px solid #e3e7f4; margin-bottom: 20px; <?php echo ($servis_tipi === 'gidis') ? 'display: none;' : ''; ?>">
							<h2 class="hndle" style="padding: 12px 15px; background: #f9fafb; border-bottom: 1px solid #e3e7f4;">
								<span style="color: var(--servis-primary); font-weight: 600;"><?php esc_html_e('Dönüş Araç ve Sürücü Bilgileri', 'servis-yonetimi'); ?></span>
							</h2>
							<div class="inside" style="padding: 20px;">
								<table class="form-table" style="margin-top: 0;">
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="donus_arac_id" style="font-weight: 600; color: #374151;"><?php esc_html_e('Dönüş Araç Seç', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<select id="donus_arac_id" name="donus_arac_id" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;">
												<option value=""><?php esc_html_e('-- Araç Seçin --', 'servis-yonetimi'); ?></option>
												<?php foreach ( $araclar as $arac_item ): 
													$marka = $arac_item->marka ? mb_ucfirst(mb_strtolower($arac_item->marka)) : '';
													$model = $arac_item->model ? mb_ucfirst(mb_strtolower($arac_item->model)) : '';
												?>
													<option value="<?php echo esc_attr($arac_item->id); ?>" <?php selected($donus_arac_id ?? 0, $arac_item->id); ?>>
														<?php echo esc_html(arac_format_plaka($arac_item->plaka) . ' - ' . trim($marka . ' ' . $model)); ?>
													</option>
												<?php endforeach; ?>
											</select>
											<a href="<?php echo admin_url('admin.php?page=servis-arac-yonetim'); ?>" target="_blank" class="button button-small" style="margin-left: 8px; background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;"><?php esc_html_e('Yeni Araç Ekle', 'servis-yonetimi'); ?></a>
										</td>
									</tr>
									<tr id="donus-arac-bilgileri-row" style="<?php echo $donus_arac ? '' : 'display: none;'; ?>">
										<th scope="row" style="padding: 12px 0;">
											<span style="font-weight: 600; color: #374151;"><?php esc_html_e('Seçili Dönüş Araç Bilgileri', 'servis-yonetimi'); ?></span>
										</th>
										<td style="padding: 12px 0;">
											<div id="donus-arac-bilgileri-container" style="background: #f9fafb; padding: 15px; border-radius: 4px; border: 1px solid #e3e7f4;">
												<?php if ( $donus_arac ): ?>
													<p style="margin: 0 0 8px 0;"><strong><?php esc_html_e('Plaka:', 'servis-yonetimi'); ?></strong> <?php echo esc_html(arac_format_plaka($donus_arac->plaka)); ?></p>
													<p style="margin: 0 0 8px 0;"><strong><?php esc_html_e('Marka:', 'servis-yonetimi'); ?></strong> <?php echo esc_html(mb_ucfirst(mb_strtolower($donus_arac->marka ?: ''))); ?></p>
													<p style="margin: 0 0 8px 0;"><strong><?php esc_html_e('Model:', 'servis-yonetimi'); ?></strong> <?php echo esc_html(mb_ucfirst(mb_strtolower($donus_arac->model ?: ''))); ?></p>
													<p style="margin: 0 0 8px 0;"><strong><?php esc_html_e('Yıl:', 'servis-yonetimi'); ?></strong> <?php echo esc_html($donus_arac->yil ?: '-'); ?></p>
													<p style="margin: 0;"><strong><?php esc_html_e('Kapasite:', 'servis-yonetimi'); ?></strong> <?php echo esc_html($donus_arac->kapasite_asil . ' ' . __('Asil', 'servis-yonetimi') . ' + ' . $donus_arac->kapasite_yedek . ' ' . __('Yedek', 'servis-yonetimi')); ?></p>
												<?php endif; ?>
											</div>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="donus_surucu_id" style="font-weight: 600; color: #374151;"><?php esc_html_e('Dönüş Sürücü Seç', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<select id="donus_surucu_id" name="donus_surucu_id" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;">
												<option value=""><?php esc_html_e('-- Sürücü Seçin --', 'servis-yonetimi'); ?></option>
												<?php foreach ( $suruculer as $surucu_item ): ?>
													<option value="<?php echo esc_attr($surucu_item->id); ?>" <?php selected($donus_surucu_id ?? 0, $surucu_item->id); ?>>
														<?php echo esc_html($surucu_item->adi . ' - ' . $surucu_item->telefon); ?>
													</option>
												<?php endforeach; ?>
											</select>
											<a href="<?php echo admin_url('admin.php?page=servis-surucu-yonetim'); ?>" target="_blank" class="button button-small" style="margin-left: 8px; background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;"><?php esc_html_e('Yeni Sürücü Ekle', 'servis-yonetimi'); ?></a>
										</td>
									</tr>
									<tr id="donus-surucu-bilgileri-row" style="<?php echo $donus_surucu ? '' : 'display: none;'; ?>">
										<th scope="row" style="padding: 12px 0;">
											<span style="font-weight: 600; color: #374151;"><?php esc_html_e('Seçili Dönüş Sürücü Bilgileri', 'servis-yonetimi'); ?></span>
										</th>
										<td style="padding: 12px 0;">
											<div id="donus-surucu-bilgileri-container" style="background: #f9fafb; padding: 15px; border-radius: 4px; border: 1px solid #e3e7f4;">
												<?php if ( $donus_surucu ): ?>
													<p style="margin: 0 0 8px 0;"><strong><?php esc_html_e('Ad:', 'servis-yonetimi'); ?></strong> <?php echo esc_html($donus_surucu->adi); ?></p>
													<p style="margin: 0;"><strong><?php esc_html_e('Telefon:', 'servis-yonetimi'); ?></strong> <?php echo esc_html($donus_surucu->telefon); ?></p>
												<?php endif; ?>
											</div>
										</td>
									</tr>
								</table>
							</div>
						</div>

						<!-- Güzergah -->
						<?php if ( $is_edit ): ?>
						<div class="postbox" style="box-shadow: 0 1px 3px rgba(0,0,0,.05); border: 1px solid #e3e7f4; margin-bottom: 20px;">
							<h2 class="hndle" style="padding: 12px 15px; background: #f9fafb; border-bottom: 1px solid #e3e7f4;">
								<span style="color: var(--servis-primary); font-weight: 600;"><?php esc_html_e('Güzergah', 'servis-yonetimi'); ?></span>
							</h2>
							<div class="inside" style="padding: 20px;">
								<div id="guzergah-duraklar">
									<h3 style="margin-top: 0;"><?php esc_html_e('Duraklar', 'servis-yonetimi'); ?></h3>
									<ul id="durak-listesi" style="list-style: none; padding: 0; margin: 0 0 15px 0;">
										<?php if ( ! empty($duraklar) ): ?>
											<?php foreach ( $duraklar as $durak ): 
												$tahmini_saat_gidis = $durak->tahmini_saat_gidis ?? '';
												$tahmini_saat_donus = $durak->tahmini_saat_donus ?? '';
												$yon = $durak->yon ?? 'her_ikisi';
												$saat_bilgisi = '';
												if ( $yon === 'her_ikisi' ) {
													if ( $tahmini_saat_gidis || $tahmini_saat_donus ) {
														$saat_bilgisi = '';
														if ( $tahmini_saat_gidis ) {
															$saat_gidis = $tahmini_saat_gidis;
															if ( strlen($saat_gidis) > 5 ) $saat_gidis = substr($saat_gidis, 0, 5);
															$saat_bilgisi .= 'Gidiş: ' . $saat_gidis;
														}
														if ( $tahmini_saat_gidis && $tahmini_saat_donus ) $saat_bilgisi .= ' | ';
														if ( $tahmini_saat_donus ) {
															$saat_donus = $tahmini_saat_donus;
															if ( strlen($saat_donus) > 5 ) $saat_donus = substr($saat_donus, 0, 5);
															$saat_bilgisi .= 'Dönüş: ' . $saat_donus;
														}
													}
												} elseif ( $yon === 'gidis' && $tahmini_saat_gidis ) {
													$saat_gidis = $tahmini_saat_gidis;
													if ( strlen($saat_gidis) > 5 ) $saat_gidis = substr($saat_gidis, 0, 5);
													$saat_bilgisi = 'Gidiş: ' . $saat_gidis;
												} elseif ( $yon === 'donus' && $tahmini_saat_donus ) {
													$saat_donus = $tahmini_saat_donus;
													if ( strlen($saat_donus) > 5 ) $saat_donus = substr($saat_donus, 0, 5);
													$saat_bilgisi = 'Dönüş: ' . $saat_donus;
												}
												$konum_url = 'https://www.google.com/maps?q=' . urlencode(floatval($durak->lat) . ',' . floatval($durak->lng));
											?>
												<li data-id="<?php echo esc_attr($durak->id); ?>" data-nokta-no="<?php echo esc_attr($durak->nokta_no); ?>" data-durak-adi="<?php echo esc_attr($durak->durak_adi); ?>" data-adres="<?php echo esc_attr($durak->adres ?? ''); ?>" data-aciklama="<?php echo esc_attr($durak->aciklama ?? ''); ?>" data-tahmini-saat-gidis="<?php echo esc_attr($tahmini_saat_gidis); ?>" data-tahmini-saat-donus="<?php echo esc_attr($tahmini_saat_donus); ?>" data-yon="<?php echo esc_attr($yon); ?>" data-lat="<?php echo esc_attr($durak->lat); ?>" data-lng="<?php echo esc_attr($durak->lng); ?>" style="padding: 12px; margin-bottom: 8px; background: #f9fafb; border: 1px solid #e3e7f4; border-radius: 4px; cursor: move;">
													<div style="display: flex; align-items: flex-start; gap: 10px;">
														<span style="color: #9ca3af; font-size: 18px; cursor: move; flex-shrink: 0;">☰</span>
														<div style="flex: 1;">
															<strong style="display: block; margin-bottom: 6px; color: #111827;"><?php echo esc_html($durak->nokta_no ?? $durak->sira ?? ''); ?>. Durak: <?php echo esc_html($durak->durak_adi); ?></strong>
															<?php if ( $durak->adres ): ?>
																<div style="color: #6b7280; font-size: 13px; margin-bottom: 4px;"><?php echo esc_html($durak->adres); ?></div>
															<?php endif; ?>
															<?php if ( $durak->aciklama ): ?>
																<div style="color: #6b7280; font-size: 13px; margin-bottom: 4px;"><?php echo esc_html($durak->aciklama); ?></div>
															<?php endif; ?>
															<?php if ( $saat_bilgisi ): ?>
																<div style="color: #6b7280; font-size: 13px; margin-bottom: 4px;"><?php echo esc_html($saat_bilgisi); ?></div>
															<?php endif; ?>
															<?php if ( $durak->lat && $durak->lng ): ?>
																<a href="<?php echo esc_url($konum_url); ?>" target="_blank" style="color: var(--servis-primary); text-decoration: none; font-size: 13px; font-weight: 500;">📍 Konum</a>
															<?php endif; ?>
														</div>
														<div style="display: flex; gap: 8px; flex-shrink: 0;">
															<button type="button" class="button button-primary button-small durak-duzenle" data-id="<?php echo esc_attr($durak->id); ?>" style="background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;"><?php esc_html_e('Düzenle', 'servis-yonetimi'); ?></button>
															<button type="button" class="button button-small durak-sil" data-id="<?php echo esc_attr($durak->id); ?>" data-nonce="<?php echo wp_create_nonce('durak_sil_' . $durak->id); ?>"><?php esc_html_e('Sil', 'servis-yonetimi'); ?></button>
														</div>
													</div>
												</li>
											<?php endforeach; ?>
										<?php else: ?>
											<li style="padding: 12px; color: #9ca3af; background: #f9fafb; border: 1px solid #e3e7f4; border-radius: 4px;"><?php esc_html_e('Henüz durak eklenmedi.', 'servis-yonetimi'); ?></li>
										<?php endif; ?>
									</ul>
									<button type="button" id="durak-ekle" class="button" style="background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;"><?php esc_html_e('Yeni Durak Ekle', 'servis-yonetimi'); ?></button>
			</div>
		</div>
	</div>
	<?php endif; ?>
	
	<!-- Güzergah Haritası Modal -->
	<?php if ( $is_edit && ! empty($maps_api_key) ): ?>
	<div id="guzergah-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,.5); z-index: 100000; overflow-y: auto; padding: 20px;">
		<div class="guzergah-modal-content" style="background: #fff; padding: 30px; border-radius: 8px; max-width: 1200px; margin: 20px auto; box-shadow: 0 4px 20px rgba(0,0,0,.2);">
			<h2 style="margin-top: 0; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid var(--servis-primary); color: var(--servis-primary); font-size: 20px; font-weight: 600;"><?php esc_html_e('Güzergah Çiz', 'servis-yonetimi'); ?></h2>
			
			<div style="margin-bottom: 15px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
				<button type="button" id="guzergah-rota-ciz-modu" class="button button-primary button-small">
					<span class="modu-kapali"><?php esc_html_e('Rota Çizme Modunu Aç', 'servis-yonetimi'); ?></span>
					<span class="modu-acik" style="display: none;"><?php esc_html_e('Rota Çizme Modu: AÇIK', 'servis-yonetimi'); ?></span>
				</button>
				<button type="button" id="guzergah-rota-temizle" class="button button-secondary button-small" style="display: none;">
					<?php esc_html_e('Rotayı Temizle', 'servis-yonetimi'); ?>
				</button>
			</div>
			
			<div id="guzergah-rota-ciz-bilgi" style="display: none; margin-bottom: 12px; padding: 10px 12px; background: #f0f9ff; border: 1px solid #bae6fd; border-left: 4px solid var(--servis-primary); border-radius: 4px;">
				<div style="color: #0369a1; font-size: 13px; line-height: 1.5;">
					<strong style="display: block; margin-bottom: 4px; color: #0c4a6e; font-size: 13px;"><?php esc_html_e('Nasıl Kullanılır?', 'servis-yonetimi'); ?></strong>
					<ul style="margin: 0; padding-left: 18px; color: #075985;">
						<li style="margin-bottom: 2px;"><?php esc_html_e('Haritaya tıklayarak rota noktaları ekleyebilirsiniz', 'servis-yonetimi'); ?></li>
						<li style="margin-bottom: 2px;"><?php esc_html_e('Noktaları sürükleyerek konumlarını değiştirebilirsiniz', 'servis-yonetimi'); ?></li>
						<li style="margin-bottom: 2px;"><?php esc_html_e('Noktalara sağ tıklayarak silebilirsiniz', 'servis-yonetimi'); ?></li>
						<li><?php esc_html_e('En az 2 nokta ekledikten sonra rota otomatik olarak çizilecektir', 'servis-yonetimi'); ?></li>
					</ul>
				</div>
			</div>
			
			<div id="guzergah-map-modal" style="width: 100%; height: 600px; border: 1px solid #e3e7f4; border-radius: 4px; margin-bottom: 15px;"></div>
			
			<div style="text-align: right;">
				<button type="button" class="button button-secondary guzergah-modal-kapat">
					<?php esc_html_e('İptal', 'servis-yonetimi'); ?>
				</button>
				<button type="button" id="guzergah-kaydet" class="button button-primary">
					<?php esc_html_e('Kaydet', 'servis-yonetimi'); ?>
				</button>
			</div>
		</div>
	</div>
	<?php endif; ?>

						<!-- Güzergah Haritası Önizleme -->
						<?php if ( $is_edit ): ?>
						<div class="postbox" style="box-shadow: 0 1px 3px rgba(0,0,0,.05); border: 1px solid #e3e7f4; margin-bottom: 20px;">
							<h2 class="hndle" style="padding: 12px 15px; background: #f9fafb; border-bottom: 1px solid #e3e7f4;">
								<span style="color: var(--servis-primary); font-weight: 600;"><?php esc_html_e('Güzergah Haritası', 'servis-yonetimi'); ?></span>
							</h2>
							<div class="inside" style="padding: 20px;">
								<?php if ( ! empty($maps_api_key) ): ?>
									<div style="margin-bottom: 15px; display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
										<button type="button" id="guzergah-ciz-butonu" class="button button-primary">
											<?php esc_html_e('Rota Çiz/Düzenle', 'servis-yonetimi'); ?>
										</button>
										<button type="button" id="guzergah-google-maps-goruntule-onizleme" class="button button-secondary" style="display: none;">
											<?php esc_html_e('Google Haritalarda Görüntüle', 'servis-yonetimi'); ?>
										</button>
									</div>
									<div id="guzergah-onizleme-map" style="width: 100%; height: 400px; border: 1px solid #e3e7f4; border-radius: 4px; margin-bottom: 15px;"></div>
									<p class="description" style="margin-top: 12px; padding: 12px; background: #f9fafb; border-left: 3px solid var(--servis-primary); border-radius: 4px; color: #374151; font-size: 13px; line-height: 1.7;">
										<strong style="color: var(--servis-primary);"><?php esc_html_e('Bilgi:', 'servis-yonetimi'); ?></strong> 
										<?php esc_html_e('"Güzergah Çiz" butonuna tıklayarak güzergah haritasını açabilir ve rota çizebilirsiniz. Kaydedilen güzergah bu önizleme haritasında görüntülenecektir.', 'servis-yonetimi'); ?>
									</p>
								<?php else: ?>
									<p style="padding: 20px; background: #fff3cd; border: 1px solid #ffc107; border-radius: 4px; color: #856404;">
										<strong><?php esc_html_e('Uyarı:', 'servis-yonetimi'); ?></strong> <?php esc_html_e('Google Maps API Key ayarlanmadığı için harita görüntülenemiyor. Lütfen ayarlar sayfasından API Key ekleyin.', 'servis-yonetimi'); ?>
									</p>
								<?php endif; ?>
							</div>
						</div>
						<?php endif; ?>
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
									<a href="<?php echo admin_url('admin.php?page=servis-yonetim'); ?>" class="button button-large" style="width: 100%; padding: 12px; font-size: 14px; margin-top: 10px; text-align: center; display: block; box-sizing: border-box; background: #28a745; border-color: #28a745; color: #fff;">
										<?php esc_html_e('Yeni Ekle', 'servis-yonetimi'); ?>
									</a>
									<?php endif; ?>
									<a href="<?php echo admin_url('admin.php?page=servis-yonetimi'); ?>" class="button button-large" style="width: 100%; margin-top: 10px; text-align: center; display: block; padding: 12px; box-sizing: border-box;">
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

	<!-- Durak Ekleme/Düzenleme Modal -->
	<div id="durak-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,.5); z-index: 100000; overflow-y: auto; padding: 20px;">
		<div class="durak-modal-content" style="background: #fff; padding: 30px; border-radius: 8px; max-width: 600px; margin: 50px auto; box-shadow: 0 4px 20px rgba(0,0,0,.2);">
			<h2 style="margin-top: 0;"><?php esc_html_e('Durak Bilgileri', 'servis-yonetimi'); ?></h2>
			<form id="durak-form">
				<input type="hidden" id="durak-id" name="durak_id" value="">
				<input type="hidden" id="durak-servis-id" name="servis_id" value="<?php echo esc_attr($servis_id); ?>">
				<table class="form-table" style="margin-top: 0;">
					<tr>
						<th scope="row" style="padding: 12px 0;">
							<label for="durak-no" style="font-weight: 600; color: #374151;"><?php esc_html_e('Nokta No', 'servis-yonetimi'); ?></label>
						</th>
						<td style="padding: 12px 0;">
							<input type="number" id="durak-no" name="nokta_no" class="small-text" min="1" readonly style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 200px; background: #f3f4f6;" title="<?php esc_attr_e('Nokta No otomatik olarak atanır. Sıralamayı sürükle-bırak ile değiştirebilirsiniz.', 'servis-yonetimi'); ?>">
							<p class="description" style="margin-top: 4px; color: #6b7280; font-size: 12px;"><?php esc_html_e('Otomatik atanır. Sıralamayı sürükle-bırak ile değiştirebilirsiniz.', 'servis-yonetimi'); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row" style="padding: 12px 0;">
							<label for="durak-adi" style="font-weight: 600; color: #374151;"><?php esc_html_e('Durak Adı', 'servis-yonetimi'); ?> <span class="required" style="color: #dc2626;">*</span></label>
						</th>
						<td style="padding: 12px 0;">
							<input type="text" id="durak-adi" name="durak_adi" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;" required>
						</td>
					</tr>
					<tr>
						<th scope="row" style="padding: 12px 0;">
							<label for="durak-adres" style="font-weight: 600; color: #374151;"><?php esc_html_e('Adres', 'servis-yonetimi'); ?></label>
						</th>
						<td style="padding: 12px 0;">
							<textarea id="durak-adres" name="adres" rows="3" class="large-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;"></textarea>
						</td>
					</tr>
					<tr>
						<th scope="row" style="padding: 12px 0;">
							<label for="durak-aciklama" style="font-weight: 600; color: #374151;"><?php esc_html_e('Açıklama', 'servis-yonetimi'); ?></label>
						</th>
						<td style="padding: 12px 0;">
							<textarea id="durak-aciklama" name="aciklama" rows="2" class="large-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;"></textarea>
						</td>
					</tr>
					<tr>
						<th scope="row" style="padding: 12px 0;">
							<label for="durak-yon" style="font-weight: 600; color: #374151;"><?php esc_html_e('Yön', 'servis-yonetimi'); ?></label>
						</th>
						<td style="padding: 12px 0;">
							<select id="durak-yon" name="yon" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 200px;">
								<option value="her_ikisi"><?php esc_html_e('Her İkisi', 'servis-yonetimi'); ?></option>
								<option value="gidis"><?php esc_html_e('Gidiş', 'servis-yonetimi'); ?></option>
								<option value="donus"><?php esc_html_e('Dönüş', 'servis-yonetimi'); ?></option>
							</select>
						</td>
					</tr>
					<tr id="durak-saat-gidis-row" style="display: none;">
						<th scope="row" style="padding: 12px 0;">
							<label for="durak-saat-gidis" style="font-weight: 600; color: #374151;"><?php esc_html_e('Tahmini Saat Gidiş', 'servis-yonetimi'); ?></label>
						</th>
						<td style="padding: 12px 0;">
							<input type="time" id="durak-saat-gidis" name="tahmini_saat_gidis" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 200px;">
						</td>
					</tr>
					<tr id="durak-saat-donus-row" style="display: none;">
						<th scope="row" style="padding: 12px 0;">
							<label for="durak-saat-donus" style="font-weight: 600; color: #374151;"><?php esc_html_e('Tahmini Saat Dönüş', 'servis-yonetimi'); ?></label>
						</th>
						<td style="padding: 12px 0;">
							<input type="time" id="durak-saat-donus" name="tahmini_saat_donus" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 200px;">
						</td>
					</tr>
					<tr>
						<th scope="row" style="padding: 12px 0;">
							<label style="font-weight: 600; color: #374151;"><?php esc_html_e('Konum', 'servis-yonetimi'); ?></label>
						</th>
						<td style="padding: 12px 0;">
							<div style="display: flex; gap: 8px; margin-bottom: 8px;">
								<input type="text" id="durak-lat" name="lat" placeholder="Enlem" class="small-text" readonly style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; flex: 1; max-width: 200px;">
								<input type="text" id="durak-lng" name="lng" placeholder="Boylam" class="small-text" readonly style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; flex: 1; max-width: 200px;">
							</div>
							<?php if ( ! empty($maps_api_key) ): ?>
								<div id="durak-harita" style="width: 100%; height: 300px; border: 1px solid #d1d5db; border-radius: 4px; margin-top: 10px;"></div>
								<p class="description" style="margin-top: 8px;"><?php esc_html_e('Haritada tıklayarak konum seçin', 'servis-yonetimi'); ?></p>
							<?php else: ?>
								<p class="description"><?php esc_html_e('Google Maps API Key ayarlanmadığı için harita görüntülenemiyor.', 'servis-yonetimi'); ?></p>
							<?php endif; ?>
						</td>
					</tr>
				</table>
				<p class="submit" style="margin-top: 20px; margin-bottom: 0;">
					<button type="submit" class="button button-primary" style="background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;"><?php esc_html_e('Kaydet', 'servis-yonetimi'); ?></button>
					<button type="button" class="button durak-modal-kapat"><?php esc_html_e('İptal', 'servis-yonetimi'); ?></button>
				</p>
			</form>
		</div>
	</div>

	<?php if ( $is_edit ): ?>
	<?php wp_enqueue_script('jquery-ui-sortable'); ?>
	<?php endif; ?>
	<?php 
	// Google Maps API zaten servis-yonetimi.php'de yükleniyor, burada tekrar yüklemeye gerek yok
	?>
	<script>
	// Tüm araç ve sürücü bilgilerini JavaScript'e gönder (AJAX yerine client-side kullanım için)
	var servisAraclarData = <?php echo json_encode($araclar_data); ?>;
	var servisSuruculerData = <?php echo json_encode($suruculer_data); ?>;
	
	// Tüm ilçe ve semt verilerini JavaScript'e gönder (AJAX yerine client-side kullanım için)
	// Hem yeni ekleme hem de düzenleme modunda kullanılabilir olmalı
	var servisIlcelerData = <?php echo json_encode($ilceler_data); ?>;
	var servisSemtlerData = <?php echo json_encode($semtler_data); ?>;
	
	// Google Maps API Key (Routes API için)
	var mapsApiKey = <?php echo json_encode($maps_api_key); ?>;
	
	<?php if ( $is_edit ): ?>
	// Harita ayarları (sadece düzenleme modunda)
	var mapsMarkerGorsel = <?php echo json_encode($maps_marker_gorsel_url); ?>;
	var mapsMarkerBoyut = <?php echo intval($maps_marker_boyut); ?>;
	var mapsRotaRengi = <?php echo json_encode($maps_rota_rengi); ?>;
	var mapsRotaKalinlik = <?php echo intval($maps_rota_kalinlik); ?>;
	var mapsVarsayilanZoom = <?php echo intval($maps_varsayilan_zoom); ?>;
	var mapsVarsayilanLat = <?php echo floatval($maps_varsayilan_lat); ?>;
	var mapsVarsayilanLng = <?php echo floatval($maps_varsayilan_lng); ?>;
	
	// Kaydedilen güzergah polyline
	var kaydedilenGuzergahPolyline = <?php echo !empty($guzergah_polyline) ? json_encode($guzergah_polyline) : '""'; ?>;
	var kaydedilenGuzergahNoktalari = <?php echo !empty($guzergah_noktalari) ? json_encode($guzergah_noktalari) : '[]'; ?>;
	<?php endif; ?>
	
	
	<?php if ( $is_edit ): ?>
	jQuery(document).ready(function($) {
		var map, routePolyline, markers = [];
		var duraklar = <?php echo json_encode(array_map(function($d) { return array('id' => $d->id, 'nokta_no' => $d->nokta_no, 'durak_adi' => $d->durak_adi, 'lat' => floatval($d->lat), 'lng' => floatval($d->lng)); }, $duraklar)); ?>;

		// Haritaya tıklama ile rota çizme modu
		var haritaRotaCizModu = false;
		var rotaNoktalari = []; // Haritada çizilen rota noktaları
		var rotaMarkers = []; // Rota noktalarının marker'ları
		var rotaPolyline = null; // Rota polyline'ı

		// Rota noktası ekleme fonksiyonu
		function rotaNoktasiEkle(lat, lng) {
			console.log('rotaNoktasiEkle çağrıldı:', lat, lng, 'mod:', haritaRotaCizModu);
			
			if ( ! haritaRotaCizModu ) {
				console.log('Mod kapalı, işlem yapılmıyor');
				return; // Mod kapalıysa işlem yapma
			}
			
			// Rota noktası ekle
			var nokta = {lat: lat, lng: lng};
			rotaNoktalari.push(nokta);
			console.log('Rota noktası eklendi, toplam nokta sayısı:', rotaNoktalari.length);
			
			// Marker ekle - basit ve görünür icon kullan
			console.log('Marker oluşturuluyor, map:', map, 'position:', lat, lng);
			
			// Önce haritayı marker'ın olduğu bölgeye pan yap
			map.setCenter({lat: lat, lng: lng});
			map.setZoom(15);
			
			var marker = new google.maps.Marker({
				position: {lat: lat, lng: lng},
				map: map,
				draggable: true,
				title: 'Rota Noktası ' + rotaNoktalari.length,
				label: {
					text: rotaNoktalari.length.toString(),
					color: '#FFFFFF',
					fontSize: '16px',
					fontWeight: 'bold'
				},
				icon: {
					path: google.maps.SymbolPath.CIRCLE,
					scale: 20,
					fillColor: '#FF0000',
					fillOpacity: 1.0,
					strokeColor: '#FFFFFF',
					strokeWeight: 4
				},
				zIndex: 10000 + rotaNoktalari.length,
				optimized: false,
				visible: true,
				animation: google.maps.Animation.DROP
			});
			
			// Marker'ı haritada görmek için pan yap
			setTimeout(function() {
				map.panTo({lat: lat, lng: lng});
			}, 100);
			
			// Marker'ın gerçekten görünür olduğunu kontrol et
			setTimeout(function() {
				console.log('Marker kontrol:', {
					visible: marker.getVisible(),
					map: marker.getMap(),
					position: marker.getPosition() ? marker.getPosition().toUrlValue() : 'null',
					icon: marker.getIcon()
				});
			}, 100);
			
			// Marker sürüklendiğinde güncelle
			marker.addListener('dragend', function(e) {
				var newLat = e.latLng.lat();
				var newLng = e.latLng.lng();
				var index = rotaMarkers.indexOf(marker);
				if ( index !== -1 ) {
					rotaNoktalari[index] = {lat: newLat, lng: newLng};
					rotaCiz();
				}
			});
			
			// Marker'a sağ tık ile silme özelliği ekle
			marker.addListener('rightclick', function() {
				var index = rotaMarkers.indexOf(marker);
				if ( index !== -1 ) {
					marker.setMap(null);
					rotaMarkers.splice(index, 1);
					rotaNoktalari.splice(index, 1);
					// Marker numaralarını güncelle
					rotaMarkers.forEach(function(m, i) {
						m.setLabel((i + 1).toString());
					});
					rotaCiz();
				}
			});
			
			rotaMarkers.push(marker);
			console.log('Marker eklendi, toplam marker sayısı:', rotaMarkers.length);
			
			// İlk marker eklendiğinde haritayı o noktaya zoom yap
			if ( rotaNoktalari.length === 1 ) {
				map.setCenter({lat: lat, lng: lng});
				map.setZoom(15);
				console.log('Harita ilk noktaya zoom yapıldı, center:', lat, lng, 'zoom:', 15);
				
				// Marker'ın gerçekten görünür olduğunu test et
				setTimeout(function() {
					var markerPos = marker.getPosition();
					var mapCenter = map.getCenter();
					console.log('Marker position:', markerPos ? markerPos.toUrlValue() : 'null');
					console.log('Map center:', mapCenter ? mapCenter.toUrlValue() : 'null');
					console.log('Map zoom:', map.getZoom());
					
					// Marker'ı haritada görmek için pan yap
					if ( markerPos ) {
						map.panTo(markerPos);
					}
				}, 500);
			}
			
			// Rota çiz
			rotaCiz();
		}
		
		// Rota çizme fonksiyonu (Routes API v2 ile)
		function rotaCiz() {
			console.log('rotaCiz çağrıldı, nokta sayısı:', rotaNoktalari.length);
			
			// Eski polyline'ı kaldır
			if ( rotaPolyline ) {
				rotaPolyline.setMap(null);
				rotaPolyline = null;
			}
			
			// En az 2 nokta varsa Routes API ile rota çiz
			if ( rotaNoktalari.length >= 2 && mapsApiKey ) {
				console.log('Routes API v2 ile rota çiziliyor...');
				var sortedNoktalar = rotaNoktalari.slice();
				var origin = sortedNoktalar[0];
				var destination = sortedNoktalar[sortedNoktalar.length - 1];
				
				// Google Routes API intermediate waypoints limiti: 25
				// Eğer 25'ten fazla ara nokta varsa, kritik noktaları seç veya böl
				var MAX_INTERMEDIATES = 25;
				var intermediates = [];
				
				if ( sortedNoktalar.length > 2 ) {
					var araNoktalar = sortedNoktalar.slice(1, -1); // İlk ve son hariç
					
					if ( araNoktalar.length <= MAX_INTERMEDIATES ) {
						// 25 veya daha az ara nokta varsa hepsini ekle
						intermediates = araNoktalar;
					} else {
						// 25'ten fazla ara nokta varsa, eşit aralıklarla örnekle
						// İlk ve son noktaları her zaman dahil et, aradakileri örnekle
						var step = Math.ceil(araNoktalar.length / MAX_INTERMEDIATES);
						intermediates = [];
						for ( var i = 0; i < araNoktalar.length; i += step ) {
							intermediates.push(araNoktalar[i]);
						}
						// Son noktayı her zaman ekle (eğer eklenmediyse)
						if ( intermediates[intermediates.length - 1] !== araNoktalar[araNoktalar.length - 1] ) {
							intermediates.push(araNoktalar[araNoktalar.length - 1]);
						}
						console.log('Ara nokta sayısı fazla (' + araNoktalar.length + '), örnekleme yapıldı: ' + intermediates.length + ' nokta');
					}
				}
				
				// Routes API request body oluştur
				var requestBody = {
					origin: {
						location: {
							latLng: {
								latitude: origin.lat,
								longitude: origin.lng
							}
						}
					},
					destination: {
						location: {
							latLng: {
								latitude: destination.lat,
								longitude: destination.lng
							}
						}
					},
					travelMode: 'DRIVE',
					routingPreference: 'TRAFFIC_AWARE',
					computeAlternativeRoutes: false,
					languageCode: 'tr',
					units: 'METRIC'
				};
				
				// Ara noktaları intermediate waypoints olarak ekle
				if ( intermediates.length > 0 ) {
					requestBody.intermediates = intermediates.map(function(nokta) {
						return {
							location: {
								latLng: {
									latitude: nokta.lat,
									longitude: nokta.lng
								}
							}
						};
					});
				}
				
				// Routes API REST çağrısı
				fetch('https://routes.googleapis.com/directions/v2:computeRoutes', {
					method: 'POST',
					headers: {
						'Content-Type': 'application/json',
						'X-Goog-Api-Key': mapsApiKey,
						'X-Goog-FieldMask': 'routes.duration,routes.distanceMeters,routes.polyline.encodedPolyline'
					},
					body: JSON.stringify(requestBody)
				})
				.then(function(response) {
					if ( !response.ok ) {
						throw new Error('Routes API hatası: ' + response.status);
					}
					return response.json();
				})
				.then(function(data) {
					console.log('Routes API yanıtı:', data);
					if ( data.routes && data.routes.length > 0 ) {
						var route = data.routes[0];
						var encodedPolyline = route.polyline.encodedPolyline;
						
						// Polyline'ı decode et ve haritada çiz
						if ( encodedPolyline && typeof google !== 'undefined' && google.maps && google.maps.geometry && google.maps.geometry.encoding ) {
							var path = google.maps.geometry.encoding.decodePath(encodedPolyline);
							rotaPolyline = new google.maps.Polyline({
								path: path,
								geodesic: true,
								strokeColor: mapsRotaRengi,
								strokeOpacity: 1.0,
								strokeWeight: mapsRotaKalinlik
							});
							rotaPolyline.setMap(map);
							console.log('Rota başarıyla çizildi (Routes API)');
							
							// Haritayı tüm noktalara sığdır
							setTimeout(function() {
								if ( rotaNoktalari.length > 0 ) {
									var bounds = new google.maps.LatLngBounds();
									rotaNoktalari.forEach(function(nokta) {
										bounds.extend(new google.maps.LatLng(nokta.lat, nokta.lng));
									});
									rotaMarkers.forEach(function(marker) {
										if ( marker.getPosition() ) {
											bounds.extend(marker.getPosition());
										}
									});
									map.fitBounds(bounds, {padding: 100});
									console.log('Harita zoom yapıldı');
								}
							}, 200);
						} else {
							console.error('Polyline decode edilemedi - geometry library yüklenmemiş olabilir');
							// Fallback: Basit polyline çiz
							drawSimplePolyline();
						}
					} else {
						console.error('Routes API: Rota bulunamadı');
						drawSimplePolyline();
					}
				})
				.catch(function(error) {
					console.error('Routes API hatası:', error);
					// Fallback: Basit polyline çiz
					drawSimplePolyline();
				});
			} else if ( rotaNoktalari.length >= 2 ) {
				// Routes API yoksa basit polyline çiz
				drawSimplePolyline();
			}
		}
		
		// Basit polyline çiz (fallback)
		function drawSimplePolyline() {
			if ( rotaPolyline ) {
				rotaPolyline.setMap(null);
			}
			
			var path = rotaNoktalari.map(function(nokta) {
				return {lat: nokta.lat, lng: nokta.lng};
			});
			
			if ( path.length > 1 ) {
				rotaPolyline = new google.maps.Polyline({
					path: path,
					geodesic: true,
					strokeColor: mapsRotaRengi,
					strokeOpacity: 1.0,
					strokeWeight: mapsRotaKalinlik
				});
				rotaPolyline.setMap(map);
			}
		}

		// Haritayı başlat
		function initMap() {
			if ( $('#guzergah-map').length === 0 ) return;
			
			// Harita merkezini belirle
			var initialCenter = {lat: 41.0082, lng: 28.9784}; // İstanbul varsayılan
			if ( duraklar.length > 0 ) {
				initialCenter = {lat: duraklar[0].lat, lng: duraklar[0].lng};
			}
			
			map = new google.maps.Map(document.getElementById('guzergah-map'), {
				zoom: 12,
				center: initialCenter,
				mapTypeId: 'roadmap',
				mapTypeControl: false,
				streetViewControl: false,
				fullscreenControl: false
			});
			
			console.log('Harita oluşturuldu, center:', initialCenter.lat, initialCenter.lng);

			// OverlayView kullanarak doğru koordinat dönüşümü yap
			var overlay = new google.maps.OverlayView();
			overlay.draw = function() {};
			overlay.setMap(map);
			
			// jQuery ile click event ekle (rota çizme için)
			$('#guzergah-map').on('click', function(e) {
				if ( ! haritaRotaCizModu ) {
					return;
				}
				
				// Marker'lara tıklanırsa işlem yapma
				if ( $(e.target).closest('img[src*="marker"], img[src*="icon"]').length > 0 ) {
					return;
				}
				
				// OverlayView'in projection'ı hazır mı kontrol et
				if ( ! overlay.getProjection() ) {
					console.log('Overlay projection henüz hazır değil');
					return;
				}
				
				// Tıklanan pixel koordinatını al
				var mapDiv = document.getElementById('guzergah-map');
				var rect = mapDiv.getBoundingClientRect();
				var x = e.offsetX !== undefined ? e.offsetX : (e.clientX - rect.left);
				var y = e.offsetY !== undefined ? e.offsetY : (e.clientY - rect.top);
				
				// OverlayView'in projection'ını kullan
				var projection = overlay.getProjection();
				var point = new google.maps.Point(x, y);
				var latLng = projection.fromContainerPixelToLatLng(point);
				
				if ( latLng ) {
					console.log('Koordinat bulundu:', latLng.lat(), latLng.lng());
					rotaNoktasiEkle(latLng.lat(), latLng.lng());
				}
			});
			
			// Google Maps click event'i çalışmadığı için sadece jQuery kullanıyoruz
			console.log('Harita hazır, jQuery click event aktif');

			// Durakları haritaya ekle ve rota çiz
			// TEST: Marker'ları geçici olarak devre dışı bırak
			if ( false && duraklar.length > 0 ) {
				// Durakları sıralı olarak ekle
				duraklar.sort(function(a, b) {
					return (a.nokta_no || 0) - (b.nokta_no || 0);
				});

				// Özel marker'lar ekle
				duraklar.forEach(function(durak, index) {
					var position = {lat: durak.lat, lng: durak.lng};
					
					var marker = new google.maps.Marker({
						position: position,
						map: map,
						label: {
							text: (durak.nokta_no || (index + 1)).toString(),
							color: '#fff',
							fontSize: '12px',
							fontWeight: 'bold'
						},
						title: durak.durak_adi,
						icon: {
							path: google.maps.SymbolPath.CIRCLE,
							scale: 8,
							fillColor: '#19468D',
							fillOpacity: 1,
							strokeColor: '#fff',
							strokeWeight: 2
						},
						draggable: true, // Durakları sürükleyebilme
						zIndex: 1000 + index
					});

					// Marker sürüklendiğinde güncelle
					marker.addListener('dragend', function(e) {
						var newLat = e.latLng.lat();
						var newLng = e.latLng.lng();
						
						// Durak koordinatlarını güncelle (AJAX ile)
						$.ajax({
							url: ajaxurl,
							type: 'POST',
							data: {
								action: 'durak_konum_guncelle',
								durak_id: durak.id,
								lat: newLat,
								lng: newLng,
								nonce: '<?php echo wp_create_nonce('servis_yonetimi_nonce'); ?>'
							},
							success: function(response) {
								if ( response.success ) {
									// Rota yeniden çiz
									drawRoute();
								}
							}
						});
					});

					// InfoWindow ekle
					var infoWindow = new google.maps.InfoWindow({
						content: '<div style="padding: 8px;"><strong>' + (durak.nokta_no || (index + 1)) + '. ' + durak.durak_adi + '</strong></div>'
					});

					marker.addListener('click', function(e) {
						// Marker tıklaması harita click event'ini engellemesin
						// Google Maps API'de stopPropagation yok, ama marker click'i harita click'ini engelliyor
						// Bu yüzden marker'a tıklanınca harita click event'i tetiklenmiyor (bu normal)
						if ( e && e.stop ) e.stop();
						infoWindow.open(map, marker);
					});

					// Marker'a durak ID'sini ekle (silme işlemi için)
					marker.durakId = durak.id;
					markers.push(marker);
				});

				// Rota çiz (Directions API ile) - TEST: Geçici olarak devre dışı
				// drawRoute();
				// TEST: Basit polyline çiz - TEST: Geçici olarak devre dışı
				// drawSimplePolyline();
				console.log('TEST: Marker ve polyline devre dışı - sadece boş haritaya tıklayın');

				// Haritayı tüm işaretlere sığdır
				if ( markers.length > 0 ) {
					var bounds = new google.maps.LatLngBounds();
					markers.forEach(function(marker) {
						bounds.extend(marker.getPosition());
					});
					map.fitBounds(bounds);
				}
			}
		}

		// Routes API ile rota çiz (eski duraklar için)
		function drawRoute() {
			if ( duraklar.length < 2 || !mapsApiKey ) {
				// Eğer yeterli durak yoksa veya API key yoksa basit polyline çiz
				drawSimplePolyline();
				return;
			}

			// Durakları sıralı olarak al
			var sortedDuraklar = duraklar.slice().sort(function(a, b) {
				return (a.nokta_no || 0) - (b.nokta_no || 0);
			});

			var origin = sortedDuraklar[0];
			var destination = sortedDuraklar[sortedDuraklar.length - 1];
			var waypoints = [];

			// Ara durakları waypoint olarak ekle
			for ( var i = 1; i < sortedDuraklar.length - 1; i++ ) {
				waypoints.push({
					location: {lat: sortedDuraklar[i].lat, lng: sortedDuraklar[i].lng},
					stopover: true
				});
			}

			// Routes API request body oluştur
			var requestBody = {
				origin: {
					location: {
						latLng: {
							latitude: origin.lat,
							longitude: origin.lng
						}
					}
				},
				destination: {
					location: {
						latLng: {
							latitude: destination.lat,
							longitude: destination.lng
						}
					}
				},
				travelMode: 'DRIVE',
				routingPreference: 'TRAFFIC_AWARE',
				computeAlternativeRoutes: false,
				languageCode: 'tr',
				units: 'METRIC'
			};
			
			// Ara durakları intermediate waypoints olarak ekle
			// Google Routes API intermediate waypoints limiti: 25
			var MAX_INTERMEDIATES = 25;
			if ( waypoints.length > 0 ) {
				var intermediates = waypoints;
				if ( waypoints.length > MAX_INTERMEDIATES ) {
					// 25'ten fazla waypoint varsa, eşit aralıklarla örnekle
					var step = Math.ceil(waypoints.length / MAX_INTERMEDIATES);
					intermediates = [];
					for ( var i = 0; i < waypoints.length; i += step ) {
						intermediates.push(waypoints[i]);
					}
					// Son waypoint'i her zaman ekle (eğer eklenmediyse)
					if ( intermediates[intermediates.length - 1] !== waypoints[waypoints.length - 1] ) {
						intermediates.push(waypoints[waypoints.length - 1]);
					}
					console.log('Waypoint sayısı fazla (' + waypoints.length + '), örnekleme yapıldı: ' + intermediates.length + ' waypoint');
				}
				requestBody.intermediates = intermediates.map(function(wp) {
					return {
						location: {
							latLng: {
								latitude: wp.location.lat,
								longitude: wp.location.lng
							}
						}
					};
				});
			}
			
			// Routes API REST çağrısı
			if ( mapsApiKey ) {
				fetch('https://routes.googleapis.com/directions/v2:computeRoutes', {
					method: 'POST',
					headers: {
						'Content-Type': 'application/json',
						'X-Goog-Api-Key': mapsApiKey,
						'X-Goog-FieldMask': 'routes.duration,routes.distanceMeters,routes.polyline.encodedPolyline'
					},
					body: JSON.stringify(requestBody)
				})
				.then(function(response) {
					if ( !response.ok ) {
						throw new Error('Routes API hatası: ' + response.status);
					}
					return response.json();
				})
				.then(function(data) {
					if ( data.routes && data.routes.length > 0 ) {
						var route = data.routes[0];
						var encodedPolyline = route.polyline.encodedPolyline;
						
						// Polyline'ı decode et ve haritada çiz
						if ( encodedPolyline && typeof google !== 'undefined' && google.maps && google.maps.geometry && google.maps.geometry.encoding ) {
							var path = google.maps.geometry.encoding.decodePath(encodedPolyline);
							if ( routePolyline ) {
								routePolyline.setMap(null);
							}
							routePolyline = new google.maps.Polyline({
								path: path,
								geodesic: true,
								strokeColor: mapsRotaRengi,
								strokeOpacity: 1.0,
								strokeWeight: mapsRotaKalinlik
							});
							routePolyline.setMap(map);
							
							// Özel marker'ları her zaman göster
							markers.forEach(function(marker) {
								marker.setMap(map);
							});
							
							// Haritayı tüm işaretlere sığdır
							if ( markers.length > 0 ) {
								var bounds = new google.maps.LatLngBounds();
								markers.forEach(function(marker) {
									bounds.extend(marker.getPosition());
								});
								map.fitBounds(bounds);
							}
						} else {
							console.warn('Polyline decode edilemedi');
							drawSimplePolyline();
						}
					} else {
						console.warn('Routes API: Rota bulunamadı');
						drawSimplePolyline();
					}
				})
				.catch(function(error) {
					console.warn('Routes API hatası:', error);
					drawSimplePolyline();
				});
			} else {
				drawSimplePolyline();
			}
		}

		// Basit polyline çiz (fallback)
		function drawSimplePolyline() {
			if ( routePolyline ) {
				routePolyline.setMap(null);
			}

			var sortedDuraklar = duraklar.slice().sort(function(a, b) {
				return (a.nokta_no || 0) - (b.nokta_no || 0);
			});

			var path = sortedDuraklar.map(function(durak) {
				return {lat: durak.lat, lng: durak.lng};
			});

			if ( path.length > 1 ) {
				routePolyline = new google.maps.Polyline({
					path: path,
					geodesic: true,
					strokeColor: '#19468D',
					strokeOpacity: 1.0,
					strokeWeight: 3
				});
				routePolyline.setMap(map);
			}
		}

		// Güzergah Önizleme Haritası (Sayfa içinde - sadece gösterim)
		var guzergahOnizlemeMap, guzergahOnizlemePolyline = null;
		var guzergahOnizlemeMarkers = []; // Başlangıç ve bitiş marker'ları
		
		function initGuzergahOnizlemeMap() {
			if ( $('#guzergah-onizleme-map').length === 0 ) return;
			
			// Harita merkezini ayarlardan al
			var initialCenter = {lat: mapsVarsayilanLat, lng: mapsVarsayilanLng};
			
			guzergahOnizlemeMap = new google.maps.Map(document.getElementById('guzergah-onizleme-map'), {
				zoom: mapsVarsayilanZoom,
				center: initialCenter,
				mapTypeId: 'roadmap',
				mapTypeControl: false,
				streetViewControl: false,
				fullscreenControl: false
			});
			
			
			// Kaydedilen güzergahı yükle - Routes API ile road-snapped route çiz
			// Önce kaydedilen noktaları kullan, yoksa polyline'dan çıkar
			var onizlemeNoktalari = [];
			if ( kaydedilenGuzergahNoktalari && kaydedilenGuzergahNoktalari.length > 0 ) {
				// Orijinal noktaları kullan
				onizlemeNoktalari = kaydedilenGuzergahNoktalari.map(function(nokta) {
					return {lat: parseFloat(nokta.lat), lng: parseFloat(nokta.lng)};
				});
			} else if ( kaydedilenGuzergahPolyline && typeof google !== 'undefined' && google.maps && google.maps.geometry && google.maps.geometry.encoding ) {
				// Fallback: Polyline'dan noktaları çıkar (sadece ilk ve son nokta)
				try {
					var path = google.maps.geometry.encoding.decodePath(kaydedilenGuzergahPolyline);
					if ( path.length > 0 ) {
						onizlemeNoktalari.push({lat: path[0].lat(), lng: path[0].lng()});
						if ( path.length > 1 ) {
							var lastPoint = path[path.length - 1];
							if ( lastPoint.lat() !== path[0].lat() || lastPoint.lng() !== path[0].lng() ) {
								onizlemeNoktalari.push({lat: lastPoint.lat(), lng: lastPoint.lng()});
							}
						}
					}
				} catch (e) {
					console.error('Polyline decode hatasi:', e);
				}
			}
			
			// Routes API ile rota çiz (modal haritası gibi)
			if ( onizlemeNoktalari.length >= 2 && mapsApiKey ) {
				var origin = onizlemeNoktalari[0];
				var destination = onizlemeNoktalari[onizlemeNoktalari.length - 1];
				
				var requestBody = {
					origin: {
						location: {
							latLng: {
								latitude: origin.lat,
								longitude: origin.lng
							}
						}
					},
					destination: {
						location: {
							latLng: {
								latitude: destination.lat,
								longitude: destination.lng
							}
						}
					},
					travelMode: 'DRIVE',
					routingPreference: 'TRAFFIC_AWARE',
					computeAlternativeRoutes: false,
					languageCode: 'tr',
					units: 'METRIC'
				};
				
				// Tüm ara noktaları intermediate waypoints olarak ekle
				// Google Routes API intermediate waypoints limiti: 25
				var MAX_INTERMEDIATES = 25;
				if ( onizlemeNoktalari.length > 2 ) {
					var araNoktalar = onizlemeNoktalari.slice(1, -1);
					var intermediates = araNoktalar;
					if ( araNoktalar.length > MAX_INTERMEDIATES ) {
						// 25'ten fazla ara nokta varsa, eşit aralıklarla örnekle
						var step = Math.ceil(araNoktalar.length / MAX_INTERMEDIATES);
						intermediates = [];
						for ( var i = 0; i < araNoktalar.length; i += step ) {
							intermediates.push(araNoktalar[i]);
						}
						// Son noktayı her zaman ekle (eğer eklenmediyse)
						if ( intermediates[intermediates.length - 1] !== araNoktalar[araNoktalar.length - 1] ) {
							intermediates.push(araNoktalar[araNoktalar.length - 1]);
						}
						console.log('Ara nokta sayısı fazla (' + araNoktalar.length + '), örnekleme yapıldı: ' + intermediates.length + ' nokta');
					}
					requestBody.intermediates = intermediates.map(function(nokta) {
						return {
							location: {
								latLng: {
									latitude: nokta.lat,
									longitude: nokta.lng
								}
							}
						};
					});
				}
				
				// Routes API REST çağrısı
				fetch('https://routes.googleapis.com/directions/v2:computeRoutes', {
					method: 'POST',
					headers: {
						'Content-Type': 'application/json',
						'X-Goog-Api-Key': mapsApiKey,
						'X-Goog-FieldMask': 'routes.polyline.encodedPolyline'
					},
					body: JSON.stringify(requestBody)
				})
				.then(function(response) {
					if ( !response.ok ) {
						throw new Error('Routes API hatası: ' + response.status);
					}
					return response.json();
				})
				.then(function(data) {
					if ( data.routes && data.routes.length > 0 ) {
						var route = data.routes[0];
						var encodedPolyline = route.polyline.encodedPolyline;
						
						// Polyline'ı decode et ve haritada çiz (road-snapped route)
						if ( encodedPolyline && typeof google !== 'undefined' && google.maps && google.maps.geometry && google.maps.geometry.encoding ) {
							var path = google.maps.geometry.encoding.decodePath(encodedPolyline);
							guzergahOnizlemePolyline = new google.maps.Polyline({
								path: path,
								geodesic: true,
								strokeColor: mapsRotaRengi,
								strokeOpacity: 1.0,
								strokeWeight: mapsRotaKalinlik
							});
							guzergahOnizlemePolyline.setMap(guzergahOnizlemeMap);
							
							// Eski marker'ları temizle
							guzergahOnizlemeMarkers.forEach(function(marker) {
								marker.setMap(null);
							});
							guzergahOnizlemeMarkers = [];
							
							// Başlangıç ve bitiş marker'larını ekle
							if ( onizlemeNoktalari.length >= 2 ) {
								var baslangicNoktasi = onizlemeNoktalari[0];
								var bitisNoktasi = onizlemeNoktalari[onizlemeNoktalari.length - 1];
								
								// Marker icon'u ayarlardan al
								var markerIcon = null;
								if ( mapsMarkerGorsel ) {
									markerIcon = {
										url: mapsMarkerGorsel,
										scaledSize: new google.maps.Size(mapsMarkerBoyut, mapsMarkerBoyut),
										anchor: new google.maps.Point(mapsMarkerBoyut / 2, mapsMarkerBoyut)
									};
								} else {
									markerIcon = {
										path: google.maps.SymbolPath.CIRCLE,
										scale: 25,
										fillColor: '#FF0000',
										fillOpacity: 1.0,
										strokeColor: '#FFFFFF',
										strokeWeight: 4
									};
								}
								
								// Başlangıç marker'ı
								var baslangicMarker = new google.maps.Marker({
									position: {lat: baslangicNoktasi.lat, lng: baslangicNoktasi.lng},
									map: guzergahOnizlemeMap,
									icon: markerIcon,
									label: mapsMarkerGorsel ? null : {
										text: '1',
										color: '#FFFFFF',
										fontSize: '16px',
										fontWeight: 'bold'
									},
									title: 'Başlangıç Noktası',
									zIndex: 2000
								});
								guzergahOnizlemeMarkers.push(baslangicMarker);
								
								// Bitiş marker'ı (eğer başlangıçtan farklıysa)
								if ( baslangicNoktasi.lat !== bitisNoktasi.lat || baslangicNoktasi.lng !== bitisNoktasi.lng ) {
									var bitisMarker = new google.maps.Marker({
										position: {lat: bitisNoktasi.lat, lng: bitisNoktasi.lng},
										map: guzergahOnizlemeMap,
										icon: markerIcon,
										label: mapsMarkerGorsel ? null : {
											text: onizlemeNoktalari.length.toString(),
											color: '#FFFFFF',
											fontSize: '16px',
											fontWeight: 'bold'
										},
										title: 'Bitiş Noktası',
										zIndex: 2000
									});
									guzergahOnizlemeMarkers.push(bitisMarker);
								}
							}
							
							// Haritayı rotaya göre zoom yap
							var bounds = new google.maps.LatLngBounds();
							path.forEach(function(point) {
								bounds.extend(point);
							});
							guzergahOnizlemeMap.fitBounds(bounds, {padding: 100});
							
							// Google Maps görüntüle butonunu göster
							$('#guzergah-google-maps-goruntule-onizleme').show();
						}
					}
				})
				.catch(function(error) {
					console.error('Routes API hatasi (onizleme):', error);
					// Fallback: Kaydedilen polyline'ı çiz
					if ( kaydedilenGuzergahPolyline && typeof google !== 'undefined' && google.maps && google.maps.geometry && google.maps.geometry.encoding ) {
						try {
							var path = google.maps.geometry.encoding.decodePath(kaydedilenGuzergahPolyline);
							guzergahOnizlemePolyline = new google.maps.Polyline({
								path: path,
								geodesic: true,
								strokeColor: mapsRotaRengi,
								strokeOpacity: 1.0,
								strokeWeight: mapsRotaKalinlik
							});
							guzergahOnizlemePolyline.setMap(guzergahOnizlemeMap);
							
							// Eski marker'ları temizle
							guzergahOnizlemeMarkers.forEach(function(marker) {
								marker.setMap(null);
							});
							guzergahOnizlemeMarkers = [];
							
							// Başlangıç ve bitiş marker'larını ekle (polyline'dan ilk ve son nokta)
							if ( path.length >= 2 ) {
								var baslangicNoktasi = {lat: path[0].lat(), lng: path[0].lng()};
								var bitisNoktasi = {lat: path[path.length - 1].lat(), lng: path[path.length - 1].lng()};
								
								// Marker icon'u ayarlardan al
								var markerIcon = null;
								if ( mapsMarkerGorsel ) {
									markerIcon = {
										url: mapsMarkerGorsel,
										scaledSize: new google.maps.Size(mapsMarkerBoyut, mapsMarkerBoyut),
										anchor: new google.maps.Point(mapsMarkerBoyut / 2, mapsMarkerBoyut)
									};
								} else {
									markerIcon = {
										path: google.maps.SymbolPath.CIRCLE,
										scale: 25,
										fillColor: '#FF0000',
										fillOpacity: 1.0,
										strokeColor: '#FFFFFF',
										strokeWeight: 4
									};
								}
								
								// Başlangıç marker'ı
								var baslangicMarker = new google.maps.Marker({
									position: baslangicNoktasi,
									map: guzergahOnizlemeMap,
									icon: markerIcon,
									label: mapsMarkerGorsel ? null : {
										text: '1',
										color: '#FFFFFF',
										fontSize: '16px',
										fontWeight: 'bold'
									},
									title: 'Başlangıç Noktası',
									zIndex: 2000
								});
								guzergahOnizlemeMarkers.push(baslangicMarker);
								
								// Bitiş marker'ı (eğer başlangıçtan farklıysa)
								if ( baslangicNoktasi.lat !== bitisNoktasi.lat || baslangicNoktasi.lng !== bitisNoktasi.lng ) {
									var bitisMarker = new google.maps.Marker({
										position: bitisNoktasi,
										map: guzergahOnizlemeMap,
										icon: markerIcon,
										label: mapsMarkerGorsel ? null : {
											text: '2',
											color: '#FFFFFF',
											fontSize: '16px',
											fontWeight: 'bold'
										},
										title: 'Bitiş Noktası',
										zIndex: 2000
									});
									guzergahOnizlemeMarkers.push(bitisMarker);
								}
							}
							
							var bounds = new google.maps.LatLngBounds();
							path.forEach(function(point) {
								bounds.extend(point);
							});
							guzergahOnizlemeMap.fitBounds(bounds, {padding: 100});
							$('#guzergah-google-maps-goruntule-onizleme').show();
						} catch (e) {
							console.error('Fallback polyline hatasi:', e);
						}
					}
				});
			} else if ( kaydedilenGuzergahPolyline && typeof google !== 'undefined' && google.maps && google.maps.geometry && google.maps.geometry.encoding ) {
				// Fallback: Kaydedilen polyline'ı direkt çiz (API key yoksa veya nokta yoksa)
				try {
					var path = google.maps.geometry.encoding.decodePath(kaydedilenGuzergahPolyline);
					guzergahOnizlemePolyline = new google.maps.Polyline({
						path: path,
						geodesic: true,
						strokeColor: mapsRotaRengi,
						strokeOpacity: 1.0,
						strokeWeight: mapsRotaKalinlik
					});
					guzergahOnizlemePolyline.setMap(guzergahOnizlemeMap);
					
					// Eski marker'ları temizle
					guzergahOnizlemeMarkers.forEach(function(marker) {
						marker.setMap(null);
					});
					guzergahOnizlemeMarkers = [];
					
					// Başlangıç ve bitiş marker'larını ekle
					if ( path.length >= 2 ) {
						var baslangicNoktasi = {lat: path[0].lat(), lng: path[0].lng()};
						var bitisNoktasi = {lat: path[path.length - 1].lat(), lng: path[path.length - 1].lng()};
						
						// Marker icon'u ayarlardan al
						var markerIcon = null;
						if ( mapsMarkerGorsel ) {
							markerIcon = {
								url: mapsMarkerGorsel,
								scaledSize: new google.maps.Size(mapsMarkerBoyut, mapsMarkerBoyut),
								anchor: new google.maps.Point(mapsMarkerBoyut / 2, mapsMarkerBoyut)
							};
						} else {
							markerIcon = {
								path: google.maps.SymbolPath.CIRCLE,
								scale: 25,
								fillColor: '#FF0000',
								fillOpacity: 1.0,
								strokeColor: '#FFFFFF',
								strokeWeight: 4
							};
						}
						
						// Başlangıç marker'ı
						var baslangicMarker = new google.maps.Marker({
							position: baslangicNoktasi,
							map: guzergahOnizlemeMap,
							icon: markerIcon,
							label: mapsMarkerGorsel ? null : {
								text: '1',
								color: '#FFFFFF',
								fontSize: '16px',
								fontWeight: 'bold'
							},
							title: 'Başlangıç Noktası',
							zIndex: 2000
						});
						guzergahOnizlemeMarkers.push(baslangicMarker);
						
						// Bitiş marker'ı (eğer başlangıçtan farklıysa)
						if ( baslangicNoktasi.lat !== bitisNoktasi.lat || baslangicNoktasi.lng !== bitisNoktasi.lng ) {
							var bitisMarker = new google.maps.Marker({
								position: bitisNoktasi,
								map: guzergahOnizlemeMap,
								icon: markerIcon,
								label: mapsMarkerGorsel ? null : {
									text: '2',
									color: '#FFFFFF',
									fontSize: '16px',
									fontWeight: 'bold'
								},
								title: 'Bitiş Noktası',
								zIndex: 2000
							});
							guzergahOnizlemeMarkers.push(bitisMarker);
						}
					}
					
					var bounds = new google.maps.LatLngBounds();
					path.forEach(function(point) {
						bounds.extend(point);
					});
					guzergahOnizlemeMap.fitBounds(bounds, {padding: 100});
					$('#guzergah-google-maps-goruntule-onizleme').show();
				} catch (e) {
					console.error('Polyline decode hatasi:', e);
				}
			}
		}
		
		// Güzergah Modal Haritası (Modal içinde - çizim için)
		var guzergahModalMap, guzergahModalMarkers = [], guzergahModalPolyline = null;
		var guzergahRotaNoktalari = [];
		var guzergahRotaCizModu = false;
		var guzergahEncodedPolyline = '';
		
		function initGuzergahModalMap() {
			if ( $('#guzergah-map-modal').length === 0 ) {
				console.error('Modal harita elementi bulunamadi');
				return;
			}
			
			// Eğer harita zaten oluşturulmuşsa, tekrar oluşturma
			if ( guzergahModalMap ) {
				console.log('Modal harita zaten olusturulmus');
				return;
			}
			
			// Harita merkezini ayarlardan al
			var initialCenter = {lat: mapsVarsayilanLat, lng: mapsVarsayilanLng};
			
			guzergahModalMap = new google.maps.Map(document.getElementById('guzergah-map-modal'), {
				zoom: mapsVarsayilanZoom,
				center: initialCenter,
				mapTypeId: 'roadmap',
				mapTypeControl: false,
				streetViewControl: false,
				fullscreenControl: false
			});
			
			
			// Kaydedilen güzergahı modal'da yükle - marker'lara çevir ve Routes API ile rota çiz
			// Önce kaydedilen noktaları yükle
			if ( kaydedilenGuzergahNoktalari && kaydedilenGuzergahNoktalari.length > 0 ) {
				// Orijinal noktaları kullan
				guzergahRotaNoktalari = kaydedilenGuzergahNoktalari.map(function(nokta) {
					return {lat: parseFloat(nokta.lat), lng: parseFloat(nokta.lng)};
				});
				
				// Encoded polyline'ı sakla (kaydetme için)
				if ( kaydedilenGuzergahPolyline ) {
					guzergahEncodedPolyline = kaydedilenGuzergahPolyline;
				}
			} else if ( kaydedilenGuzergahPolyline && typeof google !== 'undefined' && google.maps && google.maps.geometry && google.maps.geometry.encoding ) {
				// Fallback: Polyline'dan noktaları çıkar (sadece ilk ve son nokta)
				try {
					var path = google.maps.geometry.encoding.decodePath(kaydedilenGuzergahPolyline);
					if ( path.length > 0 ) {
						var firstPoint = path[0];
						guzergahRotaNoktalari.push({lat: firstPoint.lat(), lng: firstPoint.lng()});
						
						if ( path.length > 1 ) {
							var lastPoint = path[path.length - 1];
							if ( lastPoint.lat() !== firstPoint.lat() || lastPoint.lng() !== firstPoint.lng() ) {
								guzergahRotaNoktalari.push({lat: lastPoint.lat(), lng: lastPoint.lng()});
							}
						}
						guzergahEncodedPolyline = kaydedilenGuzergahPolyline;
					}
				} catch (e) {
					console.error('Polyline decode hatasi:', e);
				}
			}
			
			// Noktalar yüklendiyse marker'ları oluştur ve rota çiz
			if ( guzergahRotaNoktalari.length > 0 ) {
				try {
					// Marker'ları oluştur
					guzergahRotaNoktalari.forEach(function(nokta, index) {
							var markerIcon = null;
							if ( mapsMarkerGorsel ) {
								markerIcon = {
									url: mapsMarkerGorsel,
									scaledSize: new google.maps.Size(mapsMarkerBoyut, mapsMarkerBoyut),
									anchor: new google.maps.Point(mapsMarkerBoyut / 2, mapsMarkerBoyut)
								};
							} else {
								markerIcon = {
									path: google.maps.SymbolPath.CIRCLE,
									scale: 25,
									fillColor: '#FF0000',
									fillOpacity: 1.0,
									strokeColor: '#FFFFFF',
									strokeWeight: 4
								};
							}
							
							var marker = new google.maps.Marker({
								position: {lat: nokta.lat, lng: nokta.lng},
								map: guzergahModalMap,
								draggable: true,
								label: mapsMarkerGorsel ? null : {
									text: (index + 1).toString(),
									color: '#FFFFFF',
									fontSize: '16px',
									fontWeight: 'bold'
								},
								icon: markerIcon,
								zIndex: 1000 + index
							});
							
							// Marker sürüklendiğinde güncelle
							marker.addListener('dragend', function(e) {
								var newLat = e.latLng.lat();
								var newLng = e.latLng.lng();
								var idx = guzergahModalMarkers.indexOf(marker);
								if ( idx !== -1 ) {
									guzergahRotaNoktalari[idx] = {lat: newLat, lng: newLng};
									guzergahModalRotaCiz();
								}
							});
							
							// Marker'a sağ tık ile silme
							marker.addListener('rightclick', function() {
								var idx = guzergahModalMarkers.indexOf(marker);
								if ( idx !== -1 ) {
									marker.setMap(null);
									guzergahModalMarkers.splice(idx, 1);
									guzergahRotaNoktalari.splice(idx, 1);
									// Marker numaralarını güncelle
									guzergahModalMarkers.forEach(function(m, i) {
										if ( !mapsMarkerGorsel && m.setLabel ) {
											m.setLabel((i + 1).toString());
										}
									});
									guzergahModalRotaCiz();
								}
							});
							
							guzergahModalMarkers.push(marker);
						});
					
					// Marker'lar oluşturulduktan sonra Routes API ile rota çiz
					if ( guzergahRotaNoktalari.length >= 2 ) {
						// Routes API ile rota çiz
						guzergahModalRotaCiz();
					} else if ( guzergahRotaNoktalari.length > 0 ) {
						// Tek nokta varsa haritayı o noktaya zoom yap
						var bounds = new google.maps.LatLngBounds();
						guzergahRotaNoktalari.forEach(function(nokta) {
							bounds.extend(new google.maps.LatLng(nokta.lat, nokta.lng));
						});
						guzergahModalMap.fitBounds(bounds, {padding: 100});
					}
				} catch (e) {
					console.error('Guzergah yuklenirken hata:', e);
				}
			}
			
			// Haritaya tıklama ile nokta ekle
			guzergahModalMap.addListener('click', function(e) {
				if ( ! guzergahRotaCizModu ) return;
				
				var lat = e.latLng.lat();
				var lng = e.latLng.lng();
				
				// Nokta ekle
				guzergahRotaNoktalari.push({lat: lat, lng: lng});
				
				// Marker ekle
				var markerIcon = null;
				if ( mapsMarkerGorsel ) {
					markerIcon = {
						url: mapsMarkerGorsel,
						scaledSize: new google.maps.Size(mapsMarkerBoyut, mapsMarkerBoyut),
						anchor: new google.maps.Point(mapsMarkerBoyut / 2, mapsMarkerBoyut)
					};
				} else {
					markerIcon = {
						path: google.maps.SymbolPath.CIRCLE,
						scale: 25,
						fillColor: '#FF0000',
						fillOpacity: 1.0,
						strokeColor: '#FFFFFF',
						strokeWeight: 4
					};
				}
				
				var marker = new google.maps.Marker({
					position: {lat: lat, lng: lng},
					map: guzergahModalMap,
					draggable: true,
					label: mapsMarkerGorsel ? null : {
						text: guzergahRotaNoktalari.length.toString(),
						color: '#FFFFFF',
						fontSize: '16px',
						fontWeight: 'bold'
					},
					icon: markerIcon,
					zIndex: 1000 + guzergahRotaNoktalari.length
				});
				
				// Marker sürüklendiğinde güncelle
				marker.addListener('dragend', function(e) {
					var newLat = e.latLng.lat();
					var newLng = e.latLng.lng();
					var index = guzergahModalMarkers.indexOf(marker);
					if ( index !== -1 ) {
						guzergahRotaNoktalari[index] = {lat: newLat, lng: newLng};
						guzergahModalRotaCiz();
					}
				});
				
				// Marker'a sağ tık ile silme
				marker.addListener('rightclick', function() {
					var index = guzergahModalMarkers.indexOf(marker);
					if ( index !== -1 ) {
						marker.setMap(null);
						guzergahModalMarkers.splice(index, 1);
						guzergahRotaNoktalari.splice(index, 1);
						// Marker numaralarını güncelle
						guzergahModalMarkers.forEach(function(m, i) {
							if ( !mapsMarkerGorsel && m.setLabel ) {
								m.setLabel((i + 1).toString());
							}
						});
						guzergahModalRotaCiz();
					}
				});
				
				guzergahModalMarkers.push(marker);
				
				// Rota çiz
				guzergahModalRotaCiz();
			});
		}
		
		// Modal rota çizme fonksiyonu
		function guzergahModalRotaCiz() {
			// Eski polyline'ı kaldır
			if ( guzergahModalPolyline ) {
				guzergahModalPolyline.setMap(null);
				guzergahModalPolyline = null;
			}
			
			// En az 2 nokta olmalı
			if ( guzergahRotaNoktalari.length < 2 ) return;
			
			// Routes API ile road-snapped route çiz (tüm noktaları waypoint olarak kullan)
			if ( mapsApiKey && guzergahRotaNoktalari.length >= 2 ) {
				var origin = guzergahRotaNoktalari[0];
				var destination = guzergahRotaNoktalari[guzergahRotaNoktalari.length - 1];
				
				var requestBody = {
					origin: {
						location: {
							latLng: {
								latitude: origin.lat,
								longitude: origin.lng
							}
						}
					},
					destination: {
						location: {
							latLng: {
								latitude: destination.lat,
								longitude: destination.lng
							}
						}
					},
					travelMode: 'DRIVE',
					routingPreference: 'TRAFFIC_AWARE',
					computeAlternativeRoutes: false,
					languageCode: 'tr',
					units: 'METRIC'
				};
				
				// Tüm ara noktaları intermediate waypoints olarak ekle (kullanıcının çizdiği tüm noktalar)
				// Google Routes API intermediate waypoints limiti: 25
				var MAX_INTERMEDIATES = 25;
				if ( guzergahRotaNoktalari.length > 2 ) {
					var araNoktalar = guzergahRotaNoktalari.slice(1, -1);
					var intermediates = araNoktalar;
					if ( araNoktalar.length > MAX_INTERMEDIATES ) {
						// 25'ten fazla ara nokta varsa, eşit aralıklarla örnekle
						var step = Math.ceil(araNoktalar.length / MAX_INTERMEDIATES);
						intermediates = [];
						for ( var i = 0; i < araNoktalar.length; i += step ) {
							intermediates.push(araNoktalar[i]);
						}
						// Son noktayı her zaman ekle (eğer eklenmediyse)
						if ( intermediates[intermediates.length - 1] !== araNoktalar[araNoktalar.length - 1] ) {
							intermediates.push(araNoktalar[araNoktalar.length - 1]);
						}
						console.log('Ara nokta sayısı fazla (' + araNoktalar.length + '), örnekleme yapıldı: ' + intermediates.length + ' nokta');
					}
					requestBody.intermediates = intermediates.map(function(nokta) {
						return {
							location: {
								latLng: {
									latitude: nokta.lat,
									longitude: nokta.lng
								}
							}
						};
					});
				}
				
				// Routes API REST çağrısı
				fetch('https://routes.googleapis.com/directions/v2:computeRoutes', {
					method: 'POST',
					headers: {
						'Content-Type': 'application/json',
						'X-Goog-Api-Key': mapsApiKey,
						'X-Goog-FieldMask': 'routes.duration,routes.distanceMeters,routes.polyline.encodedPolyline'
					},
					body: JSON.stringify(requestBody)
				})
				.then(function(response) {
					if ( !response.ok ) {
						throw new Error('Routes API hatası: ' + response.status);
					}
					return response.json();
				})
				.then(function(data) {
					if ( data.routes && data.routes.length > 0 ) {
						var route = data.routes[0];
						var encodedPolyline = route.polyline.encodedPolyline;
						
						// Encoded polyline'ı sakla (kaydetme için)
						guzergahEncodedPolyline = encodedPolyline;
						
						// Polyline'ı decode et ve haritada çiz (road-snapped route)
						if ( encodedPolyline && typeof google !== 'undefined' && google.maps && google.maps.geometry && google.maps.geometry.encoding ) {
							var path = google.maps.geometry.encoding.decodePath(encodedPolyline);
							guzergahModalPolyline = new google.maps.Polyline({
								path: path,
								geodesic: true,
								strokeColor: mapsRotaRengi,
								strokeOpacity: 1.0,
								strokeWeight: mapsRotaKalinlik
							});
							guzergahModalPolyline.setMap(guzergahModalMap);
							
							// Haritayı tüm noktalara sığdır
							if ( guzergahRotaNoktalari.length > 0 ) {
								var bounds = new google.maps.LatLngBounds();
								guzergahRotaNoktalari.forEach(function(nokta) {
									bounds.extend(new google.maps.LatLng(nokta.lat, nokta.lng));
								});
								guzergahModalMap.fitBounds(bounds, {padding: 100});
							}
						}
					}
				})
				.catch(function(error) {
					console.error('Routes API hatası:', error);
					// Fallback: Basit polyline çiz (API hatası durumunda)
					if ( guzergahRotaNoktalari.length >= 2 ) {
						var path = guzergahRotaNoktalari.map(function(nokta) {
							return {lat: nokta.lat, lng: nokta.lng};
						});
						guzergahModalPolyline = new google.maps.Polyline({
							path: path,
							geodesic: true,
							strokeColor: mapsRotaRengi,
							strokeOpacity: 1.0,
							strokeWeight: mapsRotaKalinlik
						});
						guzergahModalPolyline.setMap(guzergahModalMap);
					}
				});
			} else {
				// API key yoksa basit polyline çiz
				var path = guzergahRotaNoktalari.map(function(nokta) {
					return {lat: nokta.lat, lng: nokta.lng};
				});
				guzergahModalPolyline = new google.maps.Polyline({
					path: path,
					geodesic: true,
					strokeColor: mapsRotaRengi,
					strokeOpacity: 1.0,
					strokeWeight: mapsRotaKalinlik
				});
				guzergahModalPolyline.setMap(guzergahModalMap);
			}
		}
		
		// Güzergah Çiz butonu - Modal'ı aç
		$(document).on('click', '#guzergah-ciz-butonu', function(e) {
			e.preventDefault();
			$('#guzergah-modal').css('display', 'block');
			// Modal haritasını başlat
			setTimeout(function() {
				if ( typeof google !== 'undefined' && google.maps && google.maps.Map ) {
					initGuzergahModalMap();
				} else {
					console.error('Google Maps API henuz yuklenmedi');
				}
			}, 300);
		});
		
		// Modal kapat (loading sırasında kapatma)
		$(document).on('click', '.guzergah-modal-kapat', function(e) {
			e.preventDefault();
			e.stopPropagation();
			// Loading sırasında modal'ı kapatma
			if ( $('#guzergah-kaydet').prop('disabled') ) {
				return;
			}
			$('#guzergah-modal').css('display', 'none');
		});
		
		// Modal dışına tıklanınca kapat (loading sırasında kapatma)
		$(document).on('click', '#guzergah-modal', function(e) {
			if ( $(e.target).is('#guzergah-modal') ) {
				// Loading sırasında modal'ı kapatma
				if ( $('#guzergah-kaydet').prop('disabled') ) {
					return;
				}
				$('#guzergah-modal').css('display', 'none');
			}
		});
		
		// Rota çizme modu butonu (Modal içinde)
		$(document).on('click', '#guzergah-rota-ciz-modu', function() {
			guzergahRotaCizModu = !guzergahRotaCizModu;
			
			if ( guzergahRotaCizModu ) {
				$(this).removeClass('button-secondary').addClass('button-primary');
				$('#guzergah-rota-ciz-modu .modu-kapali').hide();
				$('#guzergah-rota-ciz-modu .modu-acik').show();
				$('#guzergah-rota-ciz-bilgi').show();
				$('#guzergah-rota-temizle').show();
				if ( guzergahModalMap ) {
					guzergahModalMap.setOptions({draggableCursor: 'crosshair'});
				}
			} else {
				$(this).removeClass('button-primary').addClass('button-secondary');
				$('#guzergah-rota-ciz-modu .modu-kapali').show();
				$('#guzergah-rota-ciz-modu .modu-acik').hide();
				$('#guzergah-rota-ciz-bilgi').hide();
				$('#guzergah-rota-temizle').hide();
				if ( guzergahModalMap ) {
					guzergahModalMap.setOptions({draggableCursor: null});
				}
			}
		});
		
		// Google Haritalarda Görüntüle butonu (Önizleme)
		function guzergahGoogleMapsGoruntule() {
			// Kaydedilen güzergah noktalarını kullan (tüm noktalar dahil)
			var noktalar = [];
			
			// Önce kaydedilen noktaları kullan
			if ( kaydedilenGuzergahNoktalari && kaydedilenGuzergahNoktalari.length > 0 ) {
				noktalar = kaydedilenGuzergahNoktalari.map(function(nokta) {
					return {lat: parseFloat(nokta.lat), lng: parseFloat(nokta.lng)};
				});
			} else if ( kaydedilenGuzergahPolyline && typeof google !== 'undefined' && google.maps && google.maps.geometry && google.maps.geometry.encoding ) {
				// Fallback: Polyline'dan tüm noktaları çıkar
				try {
					var path = google.maps.geometry.encoding.decodePath(kaydedilenGuzergahPolyline);
					path.forEach(function(point) {
						noktalar.push({lat: point.lat(), lng: point.lng()});
					});
				} catch (e) {
					console.error('Polyline decode hatasi:', e);
				}
			}
			
			if ( noktalar.length < 2 ) {
				alert('Goruntulenecek rota bulunamadi');
				return;
			}
			
			var origin = noktalar[0];
			var destination = noktalar[noktalar.length - 1];
			
			// Google Maps Directions URL oluştur
			var mapsUrl = 'https://www.google.com/maps/dir/?api=1' +
				'&origin=' + encodeURIComponent(origin.lat + ',' + origin.lng) +
				'&destination=' + encodeURIComponent(destination.lat + ',' + destination.lng) +
				'&travelmode=driving';
			
			// Ara noktaları waypoints olarak ekle
			if ( noktalar.length > 2 ) {
				var waypoints = [];
				for ( var i = 1; i < noktalar.length - 1; i++ ) {
					waypoints.push(noktalar[i].lat + ',' + noktalar[i].lng);
				}
				if ( waypoints.length > 0 ) {
					mapsUrl += '&waypoints=' + encodeURIComponent(waypoints.join('|'));
				}
			}
			
			window.open(mapsUrl, '_blank');
		}
		
		$(document).on('click', '#guzergah-google-maps-goruntule-onizleme', function() {
			guzergahGoogleMapsGoruntule();
		});
		
		// Rotayı temizle butonu (Modal içinde)
		$(document).on('click', '#guzergah-rota-temizle', function() {
			if ( !confirm('Rotayi ve tum noktalari temizlemek istediginize emin misiniz?') ) return;
			
			// Tüm marker'ları kaldır
			guzergahModalMarkers.forEach(function(marker) {
				marker.setMap(null);
			});
			guzergahModalMarkers = [];
			guzergahRotaNoktalari = [];
			guzergahEncodedPolyline = '';
			
			// Polyline'ı kaldır
			if ( guzergahModalPolyline ) {
				guzergahModalPolyline.setMap(null);
				guzergahModalPolyline = null;
			}
			
			// Google Maps görüntüle butonunu gizle
			$('#guzergah-google-maps-goruntule').hide();
		});
		
		// Güzergah kaydet butonu
		$(document).on('click', '#guzergah-kaydet', function() {
			if ( guzergahRotaNoktalari.length < 2 ) {
				alert('En az 2 nokta eklemelisiniz');
				return;
			}
			
			// Servis ID'yi al
			var servisId = <?php echo intval($servis_id ?? 0); ?>;
			if ( ! servisId ) {
				alert('Servis ID bulunamadi');
				return;
			}
			
			// Routes API'den gelen encoded polyline'ı kullan (road-snapped route)
			// Eğer Routes API çağrısı henüz tamamlanmadıysa, şimdi çağır
			var encodedPolyline = guzergahEncodedPolyline;
			if ( ! encodedPolyline && guzergahRotaNoktalari.length >= 2 && mapsApiKey ) {
				// Routes API ile route hesapla ve kaydet
				var origin = guzergahRotaNoktalari[0];
				var destination = guzergahRotaNoktalari[guzergahRotaNoktalari.length - 1];
				
				var requestBody = {
					origin: {
						location: {
							latLng: {
								latitude: origin.lat,
								longitude: origin.lng
							}
						}
					},
					destination: {
						location: {
							latLng: {
								latitude: destination.lat,
								longitude: destination.lng
							}
						}
					},
					travelMode: 'DRIVE',
					routingPreference: 'TRAFFIC_AWARE',
					computeAlternativeRoutes: false,
					languageCode: 'tr',
					units: 'METRIC'
				};
				
				// Tüm ara noktaları intermediate waypoints olarak ekle
				// Google Routes API intermediate waypoints limiti: 25
				var MAX_INTERMEDIATES = 25;
				if ( guzergahRotaNoktalari.length > 2 ) {
					var araNoktalar = guzergahRotaNoktalari.slice(1, -1);
					var intermediates = araNoktalar;
					if ( araNoktalar.length > MAX_INTERMEDIATES ) {
						// 25'ten fazla ara nokta varsa, eşit aralıklarla örnekle
						var step = Math.ceil(araNoktalar.length / MAX_INTERMEDIATES);
						intermediates = [];
						for ( var i = 0; i < araNoktalar.length; i += step ) {
							intermediates.push(araNoktalar[i]);
						}
						// Son noktayı her zaman ekle (eğer eklenmediyse)
						if ( intermediates[intermediates.length - 1] !== araNoktalar[araNoktalar.length - 1] ) {
							intermediates.push(araNoktalar[araNoktalar.length - 1]);
						}
						console.log('Ara nokta sayısı fazla (' + araNoktalar.length + '), örnekleme yapıldı: ' + intermediates.length + ' nokta');
					}
					requestBody.intermediates = intermediates.map(function(nokta) {
						return {
							location: {
								latLng: {
									latitude: nokta.lat,
									longitude: nokta.lng
								}
							}
						};
					});
				}
				
				// Routes API çağrısı yap ve encoded polyline'ı al
				$('#guzergah-kaydet').prop('disabled', true).html('<span class="guzergah-loading-spinner"></span>Rota hesaplanıyor...');
				$('.guzergah-modal-kapat').prop('disabled', true).css('opacity', '0.6').css('cursor', 'not-allowed');
				fetch('https://routes.googleapis.com/directions/v2:computeRoutes', {
					method: 'POST',
					headers: {
						'Content-Type': 'application/json',
						'X-Goog-Api-Key': mapsApiKey,
						'X-Goog-FieldMask': 'routes.polyline.encodedPolyline'
					},
					body: JSON.stringify(requestBody)
				})
				.then(function(response) {
					if ( !response.ok ) {
						throw new Error('Routes API hatası: ' + response.status);
					}
					return response.json();
				})
				.then(function(data) {
					if ( data.routes && data.routes.length > 0 ) {
						encodedPolyline = data.routes[0].polyline.encodedPolyline;
						guzergahEncodedPolyline = encodedPolyline;
						
						// Şimdi kaydet
						guzergahKaydet(encodedPolyline, servisId);
					} else {
						alert('Rota hesaplanamadi. Lutfen noktalari kontrol edin.');
						$('#guzergah-kaydet').prop('disabled', false).html('Kaydet');
						$('.guzergah-modal-kapat').prop('disabled', false).css('opacity', '1').css('cursor', 'pointer');
					}
				})
				.catch(function(error) {
					console.error('Routes API hatası:', error);
					alert('Rota hesaplanirken bir hata olustu. Lutfen tekrar deneyin.');
					$('#guzergah-kaydet').prop('disabled', false).html('Kaydet');
					$('.guzergah-modal-kapat').prop('disabled', false).css('opacity', '1').css('cursor', 'pointer');
				});
				
				return; // Routes API çağrısı tamamlanana kadar bekle
			}
			
			// Encoded polyline varsa kaydet
			if ( encodedPolyline ) {
				guzergahKaydet(encodedPolyline, servisId);
			} else {
				alert('Rota hesaplanamadi. Lutfen noktalari kontrol edin.');
				$('#guzergah-kaydet').prop('disabled', false).html('Kaydet');
				$('.guzergah-modal-kapat').prop('disabled', false).css('opacity', '1').css('cursor', 'pointer');
			}
		});
		
		// Güzergah kaydetme fonksiyonu
		function guzergahKaydet(encodedPolyline, servisId) {
			
			// AJAX ile kaydet
			var ajaxUrl = typeof ajaxurl !== 'undefined' ? ajaxurl : '<?php echo admin_url('admin-ajax.php'); ?>';
			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: {
					action: 'guzergah_kaydet',
					servis_id: servisId,
					rota_noktalari: JSON.stringify(guzergahRotaNoktalari),
					encoded_polyline: encodedPolyline,
					nonce: '<?php echo wp_create_nonce('servis_yonetimi_nonce'); ?>'
				},
				beforeSend: function() {
					$('#guzergah-kaydet').prop('disabled', true).html('<span class="guzergah-loading-spinner"></span>Kaydediliyor...');
					$('.guzergah-modal-kapat').prop('disabled', true).css('opacity', '0.6').css('cursor', 'not-allowed');
				},
				success: function(response) {
					if ( response.success ) {
						alert(response.data.message || 'Guzergah basariyla kaydedildi');
						$('#guzergah-modal').css('display', 'none');
						// Sayfayı yenile (güzergah görünsün)
						location.reload();
					} else {
						var errorMsg = response.data && response.data.message ? response.data.message : 'Guzergah kaydedilirken bir hata olustu';
						console.error('Guzergah kaydetme hatasi:', response);
						alert(errorMsg);
						$('#guzergah-kaydet').prop('disabled', false).html('Kaydet');
						$('.guzergah-modal-kapat').prop('disabled', false).css('opacity', '1').css('cursor', 'pointer');
					}
				},
				error: function(xhr, status, error) {
					console.error('AJAX hatasi:', status, error, xhr.responseText);
					alert('Bir hata olustu. Lutfen konsolu kontrol edin ve tekrar deneyin.');
					$('#guzergah-kaydet').prop('disabled', false).html('Kaydet');
					$('.guzergah-modal-kapat').prop('disabled', false).css('opacity', '1').css('cursor', 'pointer');
				}
			});
		}

		// Durak modal haritası
		var durakMap, durakMarker;
		function initDurakMap() {
			if ( $('#durak-harita').length === 0 ) return;
			
			durakMap = new google.maps.Map(document.getElementById('durak-harita'), {
				zoom: 15,
				center: {lat: 41.0082, lng: 28.9784},
				mapTypeId: 'roadmap',
				mapTypeControl: false,
				streetViewControl: false,
				fullscreenControl: false
			});

			durakMap.addListener('click', function(e) {
				var lat = e.latLng.lat();
				var lng = e.latLng.lng();
				$('#durak-lat').val(lat.toFixed(8));
				$('#durak-lng').val(lng.toFixed(8));
				
				// Marker icon'u ayarlardan al
				var markerIcon = null;
				if ( mapsMarkerGorsel ) {
					markerIcon = {
						url: mapsMarkerGorsel,
						scaledSize: new google.maps.Size(mapsMarkerBoyut, mapsMarkerBoyut),
						anchor: new google.maps.Point(mapsMarkerBoyut / 2, mapsMarkerBoyut)
					};
				} else {
					markerIcon = {
						path: google.maps.SymbolPath.CIRCLE,
						scale: 25,
						fillColor: '#FF0000',
						fillOpacity: 1.0,
						strokeColor: '#FFFFFF',
						strokeWeight: 4
					};
				}
				
				if ( durakMarker ) {
					durakMarker.setPosition(e.latLng);
					durakMarker.setIcon(markerIcon);
				} else {
					durakMarker = new google.maps.Marker({
						position: e.latLng,
						map: durakMap,
						draggable: true,
						icon: markerIcon
					});
					durakMarker.addListener('dragend', function(e) {
						$('#durak-lat').val(e.latLng.lat().toFixed(8));
						$('#durak-lng').val(e.latLng.lng().toFixed(8));
					});
				}
			});
		}

		// Haritaları yükle
		<?php if ( ! empty($maps_api_key) ): ?>
		function initMapsWhenReady() {
			if ( typeof google !== 'undefined' && google.maps && google.maps.Map ) {
				initDurakMap();
				initGuzergahOnizlemeMap();
			} else {
				setTimeout(initMapsWhenReady, 100);
			}
		}
		
		// API yüklendiğinde haritaları başlat
		if ( typeof google !== 'undefined' && google.maps ) {
			initMapsWhenReady();
		} else {
			// API henüz yüklenmemişse bekle
			$(window).on('load', function() {
				initMapsWhenReady();
			});
		}
		<?php endif; ?>

		// Durak ekle/düzenle modal
		$(document).on('click', '#durak-ekle', function(e) {
			e.preventDefault();
			if ( ! <?php echo esc_js($servis_id); ?> ) {
				alert('<?php echo esc_js(__('Önce servisi kaydedin, sonra durak ekleyebilirsiniz.', 'servis-yonetimi')); ?>');
				return;
			}
			$('#durak-modal').css('display', 'block');
			$('#durak-form')[0].reset();
			$('#durak-id').val('');
			$('#durak-servis-id').val('<?php echo esc_js($servis_id); ?>');
			
			// Nokta No'yu otomatik ata (en yüksek + 1)
			var maxNoktaNo = 0;
			$('#durak-listesi li[data-nokta-no]').each(function() {
				var noktaNo = parseInt($(this).attr('data-nokta-no')) || 0;
				if (noktaNo > maxNoktaNo) {
					maxNoktaNo = noktaNo;
				}
			});
			$('#durak-no').val(maxNoktaNo + 1);
			
			// Yön seçimini sıfırla ve saat alanlarını göster
			$('#durak-yon').val('her_ikisi').trigger('change');
			
			if ( durakMarker ) {
				durakMarker.setMap(null);
				durakMarker = null;
			}
			if ( typeof google !== 'undefined' && google.maps && durakMap ) {
				durakMap.setCenter({lat: 41.0082, lng: 28.9784});
			}
		});
		
		// Yön seçimine göre saat alanlarını göster/gizle
		$(document).on('change', '#durak-yon', function() {
			var yon = $(this).val();
			if (yon === 'her_ikisi') {
				$('#durak-saat-gidis-row').show();
				$('#durak-saat-donus-row').show();
			} else if (yon === 'gidis') {
				$('#durak-saat-gidis-row').show();
				$('#durak-saat-donus-row').hide();
			} else if (yon === 'donus') {
				$('#durak-saat-gidis-row').hide();
				$('#durak-saat-donus-row').show();
			}
		});

		$(document).on('click', '.durak-duzenle', function() {
			var durakId = $(this).data('id');
			var $li = $(this).closest('li');
			
			// DOM'dan veriyi al (daha hızlı)
			var durak = {
				id: durakId,
				nokta_no: $li.attr('data-nokta-no') || '',
				durak_adi: $li.attr('data-durak-adi') || '',
				adres: $li.attr('data-adres') || '',
				aciklama: $li.attr('data-aciklama') || '',
				tahmini_saat_gidis: $li.attr('data-tahmini-saat-gidis') || '',
				tahmini_saat_donus: $li.attr('data-tahmini-saat-donus') || '',
				yon: $li.attr('data-yon') || 'her_ikisi',
				lat: $li.attr('data-lat') || '',
				lng: $li.attr('data-lng') || ''
			};
			
			loadDurakToModal(durak);
		});

		function loadDurakToModal(durak) {
			$('#durak-modal').css('display', 'block');
			$('#durak-id').val(durak.id || '');
			$('#durak-no').val(durak.nokta_no || '');
			$('#durak-adi').val(durak.adi || durak.durak_adi || '');
			$('#durak-adres').val(durak.adres || '');
			$('#durak-aciklama').val(durak.aciklama || '');
			$('#durak-yon').val(durak.yon || 'her_ikisi').trigger('change');
			$('#durak-saat-gidis').val(durak.tahmini_saat_gidis || '');
			$('#durak-saat-donus').val(durak.tahmini_saat_donus || '');
			$('#durak-lat').val(durak.lat || '');
			$('#durak-lng').val(durak.lng || '');
			
			<?php if ( ! empty($maps_api_key) ): ?>
			if ( typeof google !== 'undefined' && google.maps && durakMap && durak.lat && durak.lng ) {
				var position = {lat: parseFloat(durak.lat), lng: parseFloat(durak.lng)};
				durakMap.setCenter(position);
				
				// Marker icon'u ayarlardan al
				var markerIcon = null;
				if ( mapsMarkerGorsel ) {
					markerIcon = {
						url: mapsMarkerGorsel,
						scaledSize: new google.maps.Size(mapsMarkerBoyut, mapsMarkerBoyut),
						anchor: new google.maps.Point(mapsMarkerBoyut / 2, mapsMarkerBoyut)
					};
				} else {
					markerIcon = {
						path: google.maps.SymbolPath.CIRCLE,
						scale: 25,
						fillColor: '#FF0000',
						fillOpacity: 1.0,
						strokeColor: '#FFFFFF',
						strokeWeight: 4
					};
				}
				
				if ( durakMarker ) {
					durakMarker.setPosition(position);
					durakMarker.setIcon(markerIcon);
				} else {
					durakMarker = new google.maps.Marker({
						position: position,
						map: durakMap,
						draggable: true,
						icon: markerIcon
					});
					durakMarker.addListener('dragend', function(e) {
						$('#durak-lat').val(e.latLng.lat().toFixed(8));
						$('#durak-lng').val(e.latLng.lng().toFixed(8));
					});
				}
			}
			<?php endif; ?>
		}

		$(document).on('click', '.durak-modal-kapat', function() {
			$('#durak-modal').css('display', 'none');
		});

		// Modal dışına tıklanınca kapat
		$(document).on('click', '#durak-modal', function(e) {
			if ( $(e.target).is('#durak-modal') ) {
				$('#durak-modal').css('display', 'none');
			}
		});

		// Durak form submit
		var durakKaydetmeDevamEdiyor = false;
		$(document).on('submit', '#durak-form', function(e) {
			e.preventDefault();
			
			// Çoklu tıklama önleme
			if (durakKaydetmeDevamEdiyor) {
				return false;
			}
			
			var $form = $(this);
			var $submitBtn = $form.find('button[type="submit"]');
			var originalText = $submitBtn.text();
			
			// Butonu disable et ve loading göster
			$submitBtn.prop('disabled', true).text('<?php echo esc_js(__('Kaydediliyor...', 'servis-yonetimi')); ?>');
			durakKaydetmeDevamEdiyor = true;
			
			var formData = $form.serialize();
			formData += '&action=durak_kaydet&servis_id=' + $('#durak-servis-id').val();
			
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: formData,
				success: function(response) {
					if ( response.success ) {
						// DOM'u güncelle (sayfa yenilemeden) - önce DOM güncelle, sonra modal kapat
						if ( response.data.durak ) {
							var durak = response.data.durak;
							var durakId = durak.id;
							var $existingLi = $('#durak-listesi li[data-id="' + durakId + '"]');
							
							// Saat bilgisi formatla
							var saat_bilgisi = '';
							if ( durak.yon === 'her_ikisi' ) {
								if ( durak.tahmini_saat_gidis || durak.tahmini_saat_donus ) {
									if ( durak.tahmini_saat_gidis ) {
										var saat_gidis = durak.tahmini_saat_gidis;
										if ( saat_gidis.length > 5 ) saat_gidis = saat_gidis.substring(0, 5);
										saat_bilgisi += 'Gidiş: ' + saat_gidis;
									}
									if ( durak.tahmini_saat_gidis && durak.tahmini_saat_donus ) saat_bilgisi += ' | ';
									if ( durak.tahmini_saat_donus ) {
										var saat_donus = durak.tahmini_saat_donus;
										if ( saat_donus.length > 5 ) saat_donus = saat_donus.substring(0, 5);
										saat_bilgisi += 'Dönüş: ' + saat_donus;
									}
								}
							} else if ( durak.yon === 'gidis' && durak.tahmini_saat_gidis ) {
								var saat_gidis = durak.tahmini_saat_gidis;
								if ( saat_gidis.length > 5 ) saat_gidis = saat_gidis.substring(0, 5);
								saat_bilgisi = 'Gidiş: ' + saat_gidis;
							} else if ( durak.yon === 'donus' && durak.tahmini_saat_donus ) {
								var saat_donus = durak.tahmini_saat_donus;
								if ( saat_donus.length > 5 ) saat_donus = saat_donus.substring(0, 5);
								saat_bilgisi = 'Dönüş: ' + saat_donus;
							}
							
							var konum_url = 'https://www.google.com/maps?q=' + encodeURIComponent(durak.lat + ',' + durak.lng);
							
							var liHtml = '<li data-id="' + durak.id + '" data-nokta-no="' + durak.nokta_no + '" data-durak-adi="' + (durak.durak_adi || '').replace(/"/g, '&quot;') + '" data-adres="' + (durak.adres || '').replace(/"/g, '&quot;') + '" data-aciklama="' + (durak.aciklama || '').replace(/"/g, '&quot;') + '" data-tahmini-saat-gidis="' + (durak.tahmini_saat_gidis || '') + '" data-tahmini-saat-donus="' + (durak.tahmini_saat_donus || '') + '" data-yon="' + (durak.yon || 'her_ikisi') + '" data-lat="' + durak.lat + '" data-lng="' + durak.lng + '" style="padding: 12px; margin-bottom: 8px; background: #f9fafb; border: 1px solid #e3e7f4; border-radius: 4px; cursor: move;">' +
								'<div style="display: flex; align-items: flex-start; gap: 10px;">' +
									'<span style="color: #9ca3af; font-size: 18px; cursor: move; flex-shrink: 0;">☰</span>' +
									'<div style="flex: 1;">' +
										'<strong style="display: block; margin-bottom: 6px; color: #111827;">' + durak.nokta_no + '. Durak: ' + (durak.durak_adi || '') + '</strong>';
							
							if ( durak.adres ) {
								liHtml += '<div style="color: #6b7280; font-size: 13px; margin-bottom: 4px;">' + (durak.adres || '') + '</div>';
							}
							if ( durak.aciklama ) {
								liHtml += '<div style="color: #6b7280; font-size: 13px; margin-bottom: 4px;">' + (durak.aciklama || '') + '</div>';
							}
							if ( saat_bilgisi ) {
								liHtml += '<div style="color: #6b7280; font-size: 13px; margin-bottom: 4px;">' + saat_bilgisi + '</div>';
							}
							if ( durak.lat && durak.lng ) {
								liHtml += '<a href="' + konum_url + '" target="_blank" style="color: var(--servis-primary); text-decoration: none; font-size: 13px; font-weight: 500;">📍 Konum</a>';
							}
							
							// Nonce'u response'tan al (AJAX çağrısı yapmadan)
							var nonce = response.data.nonce || '';
							
							liHtml += '</div>' +
								'<div style="display: flex; gap: 8px; flex-shrink: 0;">' +
									'<button type="button" class="button button-primary button-small durak-duzenle" data-id="' + durak.id + '" style="background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;">Düzenle</button>' +
									'<button type="button" class="button button-small durak-sil" data-id="' + durak.id + '" data-nonce="' + nonce + '">Sil</button>' +
								'</div>' +
							'</div>' +
							'</li>';
							
							if ( $existingLi.length > 0 ) {
								// Güncelleme: Mevcut öğeyi değiştir
								$existingLi.replaceWith(liHtml);
							} else {
								// Yeni ekleme: Listeye ekle
								if ( $('#durak-listesi li[data-id]').length === 0 ) {
									$('#durak-listesi').html(liHtml);
								} else {
									$('#durak-listesi').append(liHtml);
								}
								
								// Sıralamayı yeniden başlat
								if ( $('#durak-listesi').hasClass('ui-sortable') ) {
									$('#durak-listesi').sortable('destroy');
								}
								initDurakSortable();
							}
							
							// Duraklar dizisini güncelle
							if ( typeof duraklar !== 'undefined' ) {
								var index = duraklar.findIndex(function(d) { return d.id == durakId; });
								if ( index >= 0 ) {
									duraklar[index] = durak;
								} else {
									duraklar.push(durak);
								}
								
								// Durakları sırala
								duraklar.sort(function(a, b) {
									return (a.nokta_no || 0) - (b.nokta_no || 0);
								});
								
								// Haritayı yeniden çiz
								if ( typeof drawRoute === 'function' && typeof map !== 'undefined' && map ) {
									// Eski marker'ları kaldır
									markers.forEach(function(m) { m.setMap(null); });
									markers = [];
									
									// Yeni marker'lar ekle
									duraklar.forEach(function(d, idx) {
										var position = {lat: parseFloat(d.lat), lng: parseFloat(d.lng)};
										var marker = new google.maps.Marker({
											position: position,
											map: map,
											label: {
												text: (d.nokta_no || (idx + 1)).toString(),
												color: '#fff',
												fontSize: '12px',
												fontWeight: 'bold'
											},
											title: d.durak_adi,
											icon: {
												path: google.maps.SymbolPath.CIRCLE,
												scale: 8,
												fillColor: '#19468D',
												fillOpacity: 1,
												strokeColor: '#fff',
												strokeWeight: 2
											},
											draggable: true,
											zIndex: 1000 + idx
										});
										
										marker.addListener('dragend', function(e) {
											var newLat = e.latLng.lat();
											var newLng = e.latLng.lng();
											$.ajax({
												url: ajaxurl,
												type: 'POST',
												data: {
													action: 'durak_konum_guncelle',
													durak_id: d.id,
													lat: newLat,
													lng: newLng,
													nonce: '<?php echo wp_create_nonce('servis_yonetimi_nonce'); ?>'
												},
												success: function(response) {
													if ( response.success ) {
														drawRoute();
													}
												}
											});
										});
										
										var infoWindow = new google.maps.InfoWindow({
											content: '<div style="padding: 8px;"><strong>' + (d.nokta_no || (idx + 1)) + '. ' + d.durak_adi + '</strong></div>'
										});
										marker.addListener('click', function() {
											infoWindow.open(map, marker);
										});
										
										marker.durakId = d.id;
										markers.push(marker);
									});
									
									drawRoute();
								}
							}
							
							// Modal'ı kapat (DOM güncellemesi sonrası)
							$('#durak-modal').css('display', 'none');
							$form[0].reset();
						} else {
							// Veri yoksa sayfayı yenile
							location.reload();
						}
						
						// Butonu tekrar aktif et
						$submitBtn.prop('disabled', false).text(originalText);
						durakKaydetmeDevamEdiyor = false;
					} else {
						alert(response.data.message || '<?php echo esc_js(__('Bir hata oluştu.', 'servis-yonetimi')); ?>');
						$submitBtn.prop('disabled', false).text(originalText);
						durakKaydetmeDevamEdiyor = false;
					}
				},
				error: function() {
					alert('<?php echo esc_js(__('Bir hata oluştu.', 'servis-yonetimi')); ?>');
					$submitBtn.prop('disabled', false).text(originalText);
					durakKaydetmeDevamEdiyor = false;
				}
			});
		});

		// Durak sil
		$(document).on('click', '.durak-sil', function() {
			if ( ! confirm('<?php echo esc_js(__('Bu durağı silmek istediğinize emin misiniz?', 'servis-yonetimi')); ?>') ) return;
			var durakId = $(this).data('id');
			var nonce = $(this).data('nonce');
			var $btn = $(this);
			
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'durak_sil',
					durak_id: durakId,
					nonce: nonce
				},
				success: function(response) {
					if ( response.success ) {
						// DOM'dan sil (alert'ten önce)
						$('#durak-listesi li[data-id="' + durakId + '"]').remove();
						
						// Duraklar dizisinden sil
						if ( typeof duraklar !== 'undefined' ) {
							duraklar = duraklar.filter(function(d) { return d.id != durakId; });
						}
						
						// Marker'ı haritadan kaldır
						if ( typeof markers !== 'undefined' ) {
							var markerIndex = markers.findIndex(function(m) { return m.durakId == durakId; });
							if ( markerIndex >= 0 ) {
								markers[markerIndex].setMap(null);
								markers.splice(markerIndex, 1);
							}
						}
						
						// Rota yeniden çiz
						if ( typeof drawRoute === 'function' ) {
							drawRoute();
						}
						
						// Eğer liste boşaldıysa mesaj göster
						if ( $('#durak-listesi li[data-id]').length === 0 ) {
							$('#durak-listesi').html('<li style="padding: 12px; color: #9ca3af; background: #f9fafb; border: 1px solid #e3e7f4; border-radius: 4px;"><?php echo esc_js(__('Henüz durak eklenmedi.', 'servis-yonetimi')); ?></li>');
						}
					} else {
						alert(response.data.message || '<?php echo esc_js(__('Bir hata oluştu.', 'servis-yonetimi')); ?>');
					}
				},
				error: function() {
					alert('<?php echo esc_js(__('Bir hata oluştu.', 'servis-yonetimi')); ?>');
				}
			});
		});

		// Sürükle-bırak ile sıralama fonksiyonu
		function initDurakSortable() {
			if ($('#durak-listesi li[data-id]').length === 0) return;
			
			$('#durak-listesi').sortable({
				handle: 'span', // Sadece ☰ ikonu ile sürüklenebilir
				axis: 'y',
				placeholder: 'durak-placeholder',
				helper: function(e, tr) {
					var $originals = tr.children();
					var $helper = tr.clone();
					$helper.children().each(function(index) {
						$(this).width($originals.eq(index).width());
					});
					return $helper;
				},
				update: function(event, ui) {
					// Sıralama değiştiğinde nokta_no değerlerini güncelle
					var durakIds = [];
					$('#durak-listesi li[data-id]').each(function(index) {
						var durakId = $(this).data('id');
						var yeniNoktaNo = index + 1;
						durakIds.push({
							id: durakId,
							nokta_no: yeniNoktaNo
						});
					});

					// AJAX ile güncelle
					$.ajax({
						url: ajaxurl,
						type: 'POST',
						data: {
							action: 'durak_sirala',
							servis_id: <?php echo esc_js($servis_id); ?>,
							duraklar: JSON.stringify(durakIds),
							nonce: '<?php echo wp_create_nonce('servis_yonetimi_nonce'); ?>'
						},
						success: function(response) {
							if (response.success) {
								// Başarılı - nokta_no değerlerini güncelle
								$('#durak-listesi li[data-id]').each(function(index) {
									var yeniNoktaNo = index + 1;
									$(this).attr('data-nokta-no', yeniNoktaNo);
									var durakAdi = $(this).find('strong').first().text().replace(/^\d+\.\s*/, '');
									$(this).find('strong').first().html(yeniNoktaNo + '. ' + durakAdi);
								});
							} else {
								alert(response.data.message || '<?php echo esc_js(__('Sıralama güncellenirken bir hata oluştu.', 'servis-yonetimi')); ?>');
								location.reload();
							}
						},
						error: function() {
							alert('<?php echo esc_js(__('Sıralama güncellenirken bir hata oluştu.', 'servis-yonetimi')); ?>');
							location.reload();
						}
					});
				}
			});
		}
		
		// İlk yüklemede sıralamayı başlat
		initDurakSortable();
	});
	<?php endif; ?>
	</script>
	<style>
		.durak-placeholder {
			background: #e3e7f4 !important;
			border: 2px dashed var(--servis-primary) !important;
			height: 50px;
			margin-bottom: 8px;
		}
		#durak-listesi.ui-sortable-helper {
			box-shadow: 0 4px 12px rgba(0,0,0,.15);
		}
		#durak-listesi li {
			cursor: move;
		}
		#durak-listesi li span {
			cursor: move;
		}
	</style>
<?php
}
