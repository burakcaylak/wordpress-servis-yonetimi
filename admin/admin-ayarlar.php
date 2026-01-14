<?php
if ( ! defined('ABSPATH') ) exit;

function servis_yonetimi_ayarlar_sayfa() {
	if ( ! servis_yonetimi_current_user_can('manage_servisler') ) {
		wp_die(__('Bu sayfaya erişim yetkiniz yok.', 'servis-yonetimi'));
	}

	if ( isset($_POST['servis_yonetimi_ayarlar_kaydet']) ) {
		check_admin_referer('servis_yonetimi_ayarlar', 'servis_yonetimi_ayarlar_nonce');

		update_option('servis_yonetimi_maps_api_key', sanitize_text_field($_POST['maps_api_key'] ?? ''));
		update_option('servis_yonetimi_gunluk_onay_modu', sanitize_text_field($_POST['gunluk_onay_modu'] ?? 'manuel'));
		update_option('servis_yonetimi_degisiklik_onay_modu', sanitize_text_field($_POST['degisiklik_onay_modu'] ?? 'manuel'));
		update_option('servis_yonetimi_degerlendirme_aktif', isset($_POST['degerlendirme_aktif']) ? 1 : 0);
		update_option('servis_yonetimi_talep_yonetimi_aktif', isset($_POST['talep_yonetimi_aktif']) ? 1 : 0);
		update_option('servis_yonetimi_talep_email_adresleri', sanitize_textarea_field($_POST['talep_email_adresleri'] ?? ''));
		
		// Değerlendirme ayarları
		update_option('servis_yonetimi_degerlendirme_gorusler', isset($_POST['degerlendirme_gorusler']) ? 1 : 0);
		update_option('servis_yonetimi_degerlendirme_giris_gereksinimi', sanitize_text_field($_POST['degerlendirme_giris_gereksinimi'] ?? 'herkes'));
		update_option('servis_yonetimi_degerlendirme_bucuklu_oylama', isset($_POST['degerlendirme_bucuklu_oylama']) ? 1 : 0);
		update_option('servis_yonetimi_degerlendirme_sadece_atanan', isset($_POST['degerlendirme_sadece_atanan']) ? 1 : 0);
		
		// Kriter yönetimi (AJAX ile ayrı işlenecek, burada sadece ayarları kaydet)
		update_option('servis_yonetimi_arac_default_gorsel', intval($_POST['arac_default_gorsel'] ?? 0));
		update_option('servis_yonetimi_surucu_default_gorsel', intval($_POST['surucu_default_gorsel'] ?? 0));
		
		// Harita ayarları
		update_option('servis_yonetimi_maps_marker_gorsel', intval($_POST['maps_marker_gorsel'] ?? 0));
		update_option('servis_yonetimi_maps_marker_boyut', intval($_POST['maps_marker_boyut'] ?? 50));
		update_option('servis_yonetimi_maps_calisan_marker_gorsel', intval($_POST['maps_calisan_marker_gorsel'] ?? 0));
		update_option('servis_yonetimi_maps_calisan_marker_boyut', intval($_POST['maps_calisan_marker_boyut'] ?? 50));
		update_option('servis_yonetimi_maps_rota_rengi', sanitize_text_field($_POST['maps_rota_rengi'] ?? '#FF0000'));
		update_option('servis_yonetimi_maps_rota_kalinlik', intval($_POST['maps_rota_kalinlik'] ?? 6));
		update_option('servis_yonetimi_maps_varsayilan_zoom', intval($_POST['maps_varsayilan_zoom'] ?? 12));
		update_option('servis_yonetimi_maps_varsayilan_lat', floatval($_POST['maps_varsayilan_lat'] ?? 41.0082));
		update_option('servis_yonetimi_maps_varsayilan_lng', floatval($_POST['maps_varsayilan_lng'] ?? 28.9784));
		
		// Sayfa ayarları
		update_option('servis_yonetimi_page_talep', intval($_POST['page_talep'] ?? 0));
		update_option('servis_yonetimi_page_servis_listesi', intval($_POST['page_servis_listesi'] ?? 0));
		update_option('servis_yonetimi_page_guzergah_arama', intval($_POST['page_guzergah_arama'] ?? 0));

		echo '<div class="notice notice-success"><p>' . esc_html__('Ayarlar kaydedildi.', 'servis-yonetimi') . '</p></div>';
	}

	// Cache temizleme işlemi
	$cache_message = '';
	$cache_message_type = '';
	if ( isset($_POST['clear_cache']) && check_admin_referer('servis_yonetimi_clear_cache', 'servis_yonetimi_cache_nonce') ) {
		if ( current_user_can('manage_options') ) {
			global $wpdb;
			
			// Tüm servis plugin cache'lerini temizle
			$cache_patterns = array(
				'_transient_servis_ilceler_%',
				'_transient_timeout_servis_ilceler_%',
				'_transient_servis_semtler_%',
				'_transient_timeout_servis_semtler_%',
			);
			
			$deleted_count = 0;
			foreach ( $cache_patterns as $pattern ) {
				$cache_keys = $wpdb->get_col(
					$wpdb->prepare(
						"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
						$pattern
					)
				);
				
				foreach ( $cache_keys as $key ) {
					// Transient adını çıkar
					$transient_name = str_replace(array('_transient_', '_transient_timeout_'), '', $key);
					if ( delete_transient($transient_name) ) {
						$deleted_count++;
					}
					// Timeout kaydını da sil
					delete_option($key);
				}
			}
			
			// WordPress object cache temizle (varsa)
			if ( function_exists('wp_cache_flush') ) {
				wp_cache_flush();
			}
			
			if ( $deleted_count > 0 ) {
				$cache_message = sprintf(__('Cache başarıyla temizlendi. %d cache kaydı silindi.', 'servis-yonetimi'), $deleted_count);
			} else {
				$cache_message = __('Cache temizlendi. Silinecek cache kaydı bulunamadı.', 'servis-yonetimi');
			}
			$cache_message_type = 'success';
		} else {
			$cache_message = __('Bu işlem için yetkiniz yok.', 'servis-yonetimi');
			$cache_message_type = 'error';
		}
	}

	// Veritabanı tablo oluşturma işlemi
	$veritabani_message = '';
	$veritabani_message_type = '';
	if ( isset($_POST['create_tables']) && check_admin_referer('servis_yonetimi_create_tables', 'servis_yonetimi_veritabani_nonce') ) {
		if ( current_user_can('manage_options') ) {
			require_once SERVIS_YONETIMI_PATH . 'inc/db.php';
			servis_yonetimi_create_tables();
			
			$veritabani_message = __('Veritabanı tabloları başarıyla oluşturuldu/güncellendi.', 'servis-yonetimi');
			$veritabani_message_type = 'success';
		} else {
			$veritabani_message = __('Bu işlem için yetkiniz yok.', 'servis-yonetimi');
			$veritabani_message_type = 'error';
		}
	}

	// Veritabanı tablo kontrolü
	global $wpdb;
	$veritabani_tables = array(
		'servis_araclar' => $wpdb->prefix . 'servis_araclar',
		'servis_suruculer' => $wpdb->prefix . 'servis_suruculer',
		'servisler' => $wpdb->prefix . 'servisler',
		'servis_kullanicilar' => $wpdb->prefix . 'servis_kullanicilar',
		'servis_guzergah_noktalari' => $wpdb->prefix . 'servis_guzergah_noktalari',
		'servis_degerlendirmeler' => $wpdb->prefix . 'servis_degerlendirmeler',
		'servis_durum_log' => $wpdb->prefix . 'servis_durum_log',
		'servis_bildirimler' => $wpdb->prefix . 'servis_bildirimler',
	);

	$veritabani_table_status = array();
	foreach ( $veritabani_tables as $name => $table ) {
		$veritabani_table_status[$name] = $wpdb->get_var("SHOW TABLES LIKE '{$table}'") === $table;
	}

	$maps_api_key = get_option('servis_yonetimi_maps_api_key', '');
	$gunluk_onay_modu = get_option('servis_yonetimi_gunluk_onay_modu', 'manuel');
	$degisiklik_onay_modu = get_option('servis_yonetimi_degisiklik_onay_modu', 'manuel');
	$degerlendirme_aktif = get_option('servis_yonetimi_degerlendirme_aktif', 0);
	$arac_default_gorsel = get_option('servis_yonetimi_arac_default_gorsel', 0);
	$surucu_default_gorsel = get_option('servis_yonetimi_surucu_default_gorsel', 0);
	
	// Harita ayarları
	$maps_marker_gorsel = get_option('servis_yonetimi_maps_marker_gorsel', 0);
	$maps_marker_boyut = get_option('servis_yonetimi_maps_marker_boyut', 50);
	$maps_calisan_marker_gorsel = get_option('servis_yonetimi_maps_calisan_marker_gorsel', 0);
	$maps_calisan_marker_boyut = get_option('servis_yonetimi_maps_calisan_marker_boyut', 50);
	$maps_rota_rengi = get_option('servis_yonetimi_maps_rota_rengi', '#FF0000');
	$maps_rota_kalinlik = get_option('servis_yonetimi_maps_rota_kalinlik', 6);
	$maps_varsayilan_zoom = get_option('servis_yonetimi_maps_varsayilan_zoom', 12);
	$maps_varsayilan_lat = get_option('servis_yonetimi_maps_varsayilan_lat', 41.0082);
	$maps_varsayilan_lng = get_option('servis_yonetimi_maps_varsayilan_lng', 28.9784);
	
	// Sayfa ayarları
	$page_talep = get_option('servis_yonetimi_page_talep', 0);
	$page_servis_listesi = get_option('servis_yonetimi_page_servis_listesi', 0);
	$page_guzergah_arama = get_option('servis_yonetimi_page_guzergah_arama', 0);

	?>
	<div class="wrap" style="margin-top: 20px;">
		<h1 style="margin-bottom: 20px;"><?php esc_html_e('Ayarlar', 'servis-yonetimi'); ?></h1>
		
		<form method="post" action="" enctype="multipart/form-data">
			<?php wp_nonce_field('servis_yonetimi_ayarlar', 'servis_yonetimi_ayarlar_nonce'); ?>
			
			<div id="poststuff">
				<div id="post-body" class="metabox-holder columns-2">
					<div id="post-body-content">
						<!-- Genel Ayarlar -->
						<div class="postbox" style="box-shadow: 0 1px 3px rgba(0,0,0,.05); border: 1px solid #e3e7f4;">
							<h2 class="hndle" style="padding: 12px 15px; background: #f9fafb; border-bottom: 1px solid #e3e7f4;">
								<span style="color: var(--servis-primary); font-weight: 600;"><?php esc_html_e('Genel Ayarlar', 'servis-yonetimi'); ?></span>
							</h2>
							<div class="inside" style="padding: 20px;">
								<table class="form-table" style="margin-top: 0;">
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="gunluk_onay_modu" style="font-weight: 600; color: #374151;"><?php esc_html_e('Haftalık Servis Değişimi Onay Modu', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<select id="gunluk_onay_modu" name="gunluk_onay_modu" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; min-width: 200px;">
												<option value="otomatik" <?php selected($gunluk_onay_modu, 'otomatik'); ?>><?php esc_html_e('Otomatik', 'servis-yonetimi'); ?></option>
												<option value="manuel" <?php selected($gunluk_onay_modu, 'manuel'); ?>><?php esc_html_e('Manuel', 'servis-yonetimi'); ?></option>
											</select>
											<p class="description" style="margin-top: 8px; color: #6b7280;"><?php esc_html_e('Haftalık servis değişimi taleplerinin onay modu.', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="degisiklik_onay_modu" style="font-weight: 600; color: #374151;"><?php esc_html_e('Servis Değiştirme Onay Modu', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<select id="degisiklik_onay_modu" name="degisiklik_onay_modu" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; min-width: 200px;">
												<option value="otomatik" <?php selected($degisiklik_onay_modu, 'otomatik'); ?>><?php esc_html_e('Otomatik', 'servis-yonetimi'); ?></option>
												<option value="manuel" <?php selected($degisiklik_onay_modu, 'manuel'); ?>><?php esc_html_e('Manuel', 'servis-yonetimi'); ?></option>
											</select>
											<p class="description" style="margin-top: 8px; color: #6b7280;"><?php esc_html_e('Servis değiştirme taleplerinin onay modu.', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="talep_email_adresleri" style="font-weight: 600; color: #374151;"><?php esc_html_e('Talep Bildirim E-postaları', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<?php
											$talep_email_adresleri = get_option('servis_yonetimi_talep_email_adresleri', '');
											?>
											<textarea id="talep_email_adresleri" name="talep_email_adresleri" rows="4" style="width: 100%; max-width: 500px; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; font-family: monospace; font-size: 13px;" placeholder="ornek1@email.com&#10;ornek2@email.com&#10;ornek3@email.com"><?php echo esc_textarea($talep_email_adresleri); ?></textarea>
											<p class="description" style="margin-top: 8px; color: #6b7280;"><?php esc_html_e('Talep oluşturulduğunda bildirim gönderilecek e-posta adresleri. Her satıra bir e-posta adresi yazın.', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="degerlendirme_aktif" style="font-weight: 600; color: #374151;"><?php esc_html_e('Değerlendirme Sistemi', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<label style="display: flex; align-items: center; gap: 8px;">
												<input type="checkbox" id="degerlendirme_aktif" name="degerlendirme_aktif" value="1" <?php checked($degerlendirme_aktif, 1); ?> style="width: 18px; height: 18px; cursor: pointer;">
												<span style="color: #374151;"><?php esc_html_e('Değerlendirme sistemini aktif et', 'servis-yonetimi'); ?></span>
											</label>
											<p class="description" style="margin-top: 8px; color: #6b7280;"><?php esc_html_e('Servis detay sayfasında değerlendirme alanının gösterilip gösterilmeyeceğini belirler.', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="talep_yonetimi_aktif" style="font-weight: 600; color: #374151;"><?php esc_html_e('Talep Yönetimi', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<label style="display: flex; align-items: center; gap: 8px;">
												<input type="checkbox" id="talep_yonetimi_aktif" name="talep_yonetimi_aktif" value="1" <?php checked(get_option('servis_yonetimi_talep_yonetimi_aktif', 1), 1); ?> style="width: 18px; height: 18px; cursor: pointer;">
												<span style="color: #374151;"><?php esc_html_e('Talep yönetimi sistemini aktif et', 'servis-yonetimi'); ?></span>
											</label>
											<p class="description" style="margin-top: 8px; color: #6b7280;"><?php esc_html_e('Talep Oluştur ve Taleplerim butonlarının görünürlüğünü ve fonksiyonlarını kontrol eder.', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
								</table>
							</div>
						</div>

						<!-- Değerlendirme Ayarları -->
						<?php
						$degerlendirme_gorusler = get_option('servis_yonetimi_degerlendirme_gorusler', 1);
						$degerlendirme_giris_gereksinimi = get_option('servis_yonetimi_degerlendirme_giris_gereksinimi', 'herkes');
						?>
						<div class="postbox" style="box-shadow: 0 1px 3px rgba(0,0,0,.05); border: 1px solid #e3e7f4; margin-top: 20px;">
							<h2 class="hndle" style="padding: 12px 15px; background: #f9fafb; border-bottom: 1px solid #e3e7f4;">
								<span style="color: var(--servis-primary); font-weight: 600;"><?php esc_html_e('Değerlendirme Ayarları', 'servis-yonetimi'); ?></span>
							</h2>
							<div class="inside" style="padding: 20px;">
								<table class="form-table" style="margin-top: 0;">
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label style="font-weight: 600; color: #374151;"><?php esc_html_e('Görüşler', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<label style="display: flex; align-items: center; gap: 8px;">
												<input type="checkbox" id="degerlendirme_gorusler" name="degerlendirme_gorusler" value="1" <?php checked($degerlendirme_gorusler, 1); ?> style="width: 18px; height: 18px; cursor: pointer;">
												<span style="color: #374151;"><?php esc_html_e('Değerlendirmelerde görüş/yorum alanı aktif olsun', 'servis-yonetimi'); ?></span>
											</label>
											<p class="description" style="margin-top: 8px; color: #6b7280;"><?php esc_html_e('Kullanıcıların değerlendirme yaparken yorum yazıp yazamayacağını belirler.', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="degerlendirme_giris_gereksinimi" style="font-weight: 600; color: #374151;"><?php esc_html_e('Giriş Gereksinimi', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<select id="degerlendirme_giris_gereksinimi" name="degerlendirme_giris_gereksinimi" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; min-width: 200px;">
												<option value="herkes" <?php selected($degerlendirme_giris_gereksinimi, 'herkes'); ?>><?php esc_html_e('Herkes oylayabilir', 'servis-yonetimi'); ?></option>
												<option value="uye" <?php selected($degerlendirme_giris_gereksinimi, 'uye'); ?>><?php esc_html_e('Sadece üye girişi yapanlar', 'servis-yonetimi'); ?></option>
											</select>
											<p class="description" style="margin-top: 8px; color: #6b7280;"><?php esc_html_e('Değerlendirme yapabilmek için giriş gereksinimini belirler.', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label style="font-weight: 600; color: #374151;"><?php esc_html_e('Buçuklu Oylama', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<?php
											$degerlendirme_bucuklu_oylama = get_option('servis_yonetimi_degerlendirme_bucuklu_oylama', 0);
											?>
											<label style="display: flex; align-items: center; gap: 8px;">
												<input type="checkbox" id="degerlendirme_bucuklu_oylama" name="degerlendirme_bucuklu_oylama" value="1" <?php checked($degerlendirme_bucuklu_oylama, 1); ?> style="width: 18px; height: 18px; cursor: pointer;">
												<span style="color: #374151;"><?php esc_html_e('Buçuklu oylama yapılabilsin (0.5, 1.5, 2.5, vb.)', 'servis-yonetimi'); ?></span>
											</label>
											<p class="description" style="margin-top: 8px; color: #6b7280;"><?php esc_html_e('Açık olduğunda kullanıcılar yarım puan verebilir (örn: 3.5 yıldız). Kapalı olduğunda sadece tam puan verilebilir (1, 2, 3, 4, 5).', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label style="font-weight: 600; color: #374151;"><?php esc_html_e('Oylama Sadece Atanan Kullanıcıya Ait', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<?php
											$degerlendirme_sadece_atanan = get_option('servis_yonetimi_degerlendirme_sadece_atanan', 0);
											?>
											<label style="display: flex; align-items: center; gap: 8px;">
												<input type="checkbox" id="degerlendirme_sadece_atanan" name="degerlendirme_sadece_atanan" value="1" <?php checked($degerlendirme_sadece_atanan, 1); ?> style="width: 18px; height: 18px; cursor: pointer;">
												<span style="color: #374151;"><?php esc_html_e('Oylama sadece servis yolcu listesine kayıtlı kullanıcılar tarafından yapılabilir (E-posta doğrulaması ile)', 'servis-yonetimi'); ?></span>
											</label>
											<p class="description" style="margin-top: 8px; color: #6b7280;"><?php esc_html_e('Aktif olduğunda, değerlendirme yapmak için kullanıcının servis yolcu listesine kayıtlı olması ve e-posta adresinin doğrulanması gerekir.', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
								</table>

								<!-- Kriter Yönetimi -->
								<div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #e3e7f4;">
									<h3 style="margin: 0 0 15px 0; color: #374151; font-size: 16px; font-weight: 600;"><?php esc_html_e('Değerlendirme Kriterleri', 'servis-yonetimi'); ?></h3>
									<p class="description" style="margin-bottom: 15px; color: #6b7280;"><?php esc_html_e('Değerlendirme yapılırken kullanılacak kriterleri buradan yönetebilirsiniz. Kriterler sıralanabilir ve aktif/pasif yapılabilir.', 'servis-yonetimi'); ?></p>
									
									<div id="degerlendirme-kriterler-listesi" style="margin-bottom: 20px;">
										<?php
										global $wpdb;
										$table_kriterler = $wpdb->prefix . 'servis_degerlendirme_kriterleri';
										$kriterler = $wpdb->get_results("SELECT * FROM {$table_kriterler} ORDER BY sira ASC, id ASC");
										
										if ( empty($kriterler) ) {
											echo '<p style="color: #6b7280; font-style: italic;">' . esc_html__('Henüz kriter eklenmemiş.', 'servis-yonetimi') . '</p>';
										} else {
											echo '<div style="display: flex; flex-direction: column; gap: 10px;">';
											foreach ( $kriterler as $kriter ) {
												$aktif_class = $kriter->durum === 'aktif' ? 'background: #f0fdf4; border-color: #86efac;' : 'background: #fef2f2; border-color: #fca5a5;';
												echo '<div class="kriter-item" data-kriter-id="' . esc_attr($kriter->id) . '" style="' . $aktif_class . ' border: 1px solid; border-radius: 6px; padding: 12px 15px; display: flex; align-items: center; justify-content: space-between;">';
												echo '<div style="flex: 1;">';
												echo '<div style="font-weight: 600; color: #374151; margin-bottom: 4px;">' . esc_html($kriter->kriter_adi) . '</div>';
												if ( $kriter->aciklama ) {
													echo '<div style="font-size: 13px; color: #6b7280;">' . esc_html($kriter->aciklama) . '</div>';
												}
												echo '</div>';
												echo '<div style="display: flex; gap: 8px; align-items: center;">';
												echo '<span style="font-size: 12px; color: #6b7280;">Sıra: ' . intval($kriter->sira) . '</span>';
												echo '<button type="button" class="button kriter-duzenle" data-kriter-id="' . esc_attr($kriter->id) . '" style="padding: 4px 12px; font-size: 13px;">' . esc_html__('Düzenle', 'servis-yonetimi') . '</button>';
												echo '<button type="button" class="button kriter-sil" data-kriter-id="' . esc_attr($kriter->id) . '" style="padding: 4px 12px; font-size: 13px; background: #ef4444; border-color: #ef4444; color: #fff;">' . esc_html__('Sil', 'servis-yonetimi') . '</button>';
												echo '</div>';
												echo '</div>';
											}
											echo '</div>';
										}
										?>
									</div>

									<button type="button" id="yeni-kriter-ekle" class="button button-primary" style="background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;">
										<span class="dashicons dashicons-plus-alt" style="vertical-align: middle; margin-right: 4px;"></span>
										<?php esc_html_e('Yeni Kriter Ekle', 'servis-yonetimi'); ?>
									</button>
								</div>
							</div>
						</div>

						<!-- Harita Ayarları -->
						<div class="postbox" style="box-shadow: 0 1px 3px rgba(0,0,0,.05); border: 1px solid #e3e7f4; margin-top: 20px;">
							<h2 class="hndle" style="padding: 12px 15px; background: #f9fafb; border-bottom: 1px solid #e3e7f4;">
								<span style="color: var(--servis-primary); font-weight: 600;"><?php esc_html_e('Harita Ayarları', 'servis-yonetimi'); ?></span>
							</h2>
							<div class="inside" style="padding: 20px;">
								<table class="form-table" style="margin-top: 0;">
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="maps_api_key" style="font-weight: 600; color: #374151;"><?php esc_html_e('Google Maps API Key', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<input type="text" id="maps_api_key" name="maps_api_key" value="<?php echo esc_attr($maps_api_key); ?>" class="regular-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100%; max-width: 400px;">
											<p class="description" style="margin-top: 8px; color: #6b7280;"><?php esc_html_e('Harita özellikleri için Google Maps API anahtarı.', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="maps_marker_gorsel" style="font-weight: 600; color: #374151;"><?php esc_html_e('Marker Görseli', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<div id="maps-marker-gorsel-preview" style="margin-bottom: 12px;">
												<?php
												if ( $maps_marker_gorsel ) {
													$marker_gorsel_url = wp_get_attachment_image_url($maps_marker_gorsel, 'medium');
													if ( $marker_gorsel_url ) {
														echo '<img src="' . esc_url($marker_gorsel_url) . '" style="max-width: 100px; height: auto; display: block; border-radius: 6px; border: 2px solid #e3e7f4; box-shadow: 0 2px 4px rgba(0,0,0,.1);" alt="Marker görseli">';
													}
												}
												?>
											</div>
											<input type="hidden" id="maps_marker_gorsel" name="maps_marker_gorsel" value="<?php echo esc_attr($maps_marker_gorsel); ?>">
											<div style="display: flex; gap: 8px;">
												<button type="button" class="button servis-media-upload" data-target="maps_marker_gorsel" style="background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;"><?php esc_html_e('Görsel Seç', 'servis-yonetimi'); ?></button>
												<button type="button" class="button servis-media-remove" data-target="maps_marker_gorsel" style="<?php echo $maps_marker_gorsel ? '' : 'display:none;'; ?>"><?php esc_html_e('Kaldır', 'servis-yonetimi'); ?></button>
											</div>
											<p class="description" style="margin-top: 8px; color: #6b7280;"><?php esc_html_e('Harita üzerinde gösterilecek marker görseli. PNG formatında şeffaf arka planlı görsel önerilir.', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="maps_marker_boyut" style="font-weight: 600; color: #374151;"><?php esc_html_e('Marker Boyutu', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<input type="number" id="maps_marker_boyut" name="maps_marker_boyut" value="<?php echo esc_attr($maps_marker_boyut); ?>" min="20" max="200" step="5" class="small-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100px;">
											<span style="margin-left: 8px; color: #6b7280;">px</span>
											<p class="description" style="margin-top: 8px; color: #6b7280;"><?php esc_html_e('Marker görselinin boyutu (20-200 piksel arası).', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="maps_calisan_marker_gorsel" style="font-weight: 600; color: #374151;"><?php esc_html_e('Çalışan Marker Görseli', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<div id="maps-calisan-marker-gorsel-preview" style="margin-bottom: 12px;">
												<?php
												if ( $maps_calisan_marker_gorsel ) {
													$calisan_marker_gorsel_url = wp_get_attachment_image_url($maps_calisan_marker_gorsel, 'medium');
													if ( $calisan_marker_gorsel_url ) {
														echo '<img src="' . esc_url($calisan_marker_gorsel_url) . '" style="max-width: 100px; height: auto; display: block; border-radius: 6px; border: 2px solid #e3e7f4; box-shadow: 0 2px 4px rgba(0,0,0,.1);" alt="Çalışan marker görseli">';
													}
												}
												?>
											</div>
											<input type="hidden" id="maps_calisan_marker_gorsel" name="maps_calisan_marker_gorsel" value="<?php echo esc_attr($maps_calisan_marker_gorsel); ?>">
											<div style="display: flex; gap: 8px;">
												<button type="button" class="button servis-media-upload" data-target="maps_calisan_marker_gorsel" style="background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;"><?php esc_html_e('Görsel Seç', 'servis-yonetimi'); ?></button>
												<button type="button" class="button servis-media-remove" data-target="maps_calisan_marker_gorsel" style="<?php echo $maps_calisan_marker_gorsel ? '' : 'display:none;'; ?>"><?php esc_html_e('Kaldır', 'servis-yonetimi'); ?></button>
											</div>
											<p class="description" style="margin-top: 8px; color: #6b7280;"><?php esc_html_e('Yolcu adreslerinde gösterilecek marker görseli. PNG formatında şeffaf arka planlı görsel önerilir.', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="maps_calisan_marker_boyut" style="font-weight: 600; color: #374151;"><?php esc_html_e('Çalışan Marker Boyutu', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<input type="number" id="maps_calisan_marker_boyut" name="maps_calisan_marker_boyut" value="<?php echo esc_attr($maps_calisan_marker_boyut); ?>" min="20" max="200" step="5" class="small-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100px;">
											<span style="margin-left: 8px; color: #6b7280;">px</span>
											<p class="description" style="margin-top: 8px; color: #6b7280;"><?php esc_html_e('Çalışan marker görselinin boyutu (20-200 piksel arası).', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="maps_rota_rengi" style="font-weight: 600; color: #374151;"><?php esc_html_e('Rota Rengi', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<input type="color" id="maps_rota_rengi" name="maps_rota_rengi" value="<?php echo esc_attr($maps_rota_rengi); ?>" style="width: 80px; height: 40px; border: 1px solid #d1d5db; border-radius: 4px; cursor: pointer;">
											<input type="text" id="maps_rota_rengi_text" value="<?php echo esc_attr($maps_rota_rengi); ?>" style="margin-left: 8px; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100px; font-family: monospace;" readonly>
											<p class="description" style="margin-top: 8px; color: #6b7280;"><?php esc_html_e('Harita üzerinde çizilecek rota çizgisinin rengi.', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="maps_rota_kalinlik" style="font-weight: 600; color: #374151;"><?php esc_html_e('Rota Kalınlığı', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<input type="number" id="maps_rota_kalinlik" name="maps_rota_kalinlik" value="<?php echo esc_attr($maps_rota_kalinlik); ?>" min="2" max="20" step="1" class="small-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100px;">
											<span style="margin-left: 8px; color: #6b7280;">px</span>
											<p class="description" style="margin-top: 8px; color: #6b7280;"><?php esc_html_e('Rota çizgisinin kalınlığı (2-20 piksel arası).', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="maps_varsayilan_zoom" style="font-weight: 600; color: #374151;"><?php esc_html_e('Varsayılan Zoom Seviyesi', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<input type="number" id="maps_varsayilan_zoom" name="maps_varsayilan_zoom" value="<?php echo esc_attr($maps_varsayilan_zoom); ?>" min="1" max="20" step="1" class="small-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 100px;">
											<p class="description" style="margin-top: 8px; color: #6b7280;"><?php esc_html_e('Harita açıldığında varsayılan zoom seviyesi (1-20 arası).', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label style="font-weight: 600; color: #374151;"><?php esc_html_e('Varsayılan Harita Merkezi', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<div style="display: flex; gap: 8px; align-items: center;">
												<label for="maps_varsayilan_lat" style="color: #6b7280; font-size: 13px;">Enlem:</label>
												<input type="number" id="maps_varsayilan_lat" name="maps_varsayilan_lat" value="<?php echo esc_attr($maps_varsayilan_lat); ?>" step="0.0001" class="small-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 120px;">
												<label for="maps_varsayilan_lng" style="color: #6b7280; font-size: 13px; margin-left: 12px;">Boylam:</label>
												<input type="number" id="maps_varsayilan_lng" name="maps_varsayilan_lng" value="<?php echo esc_attr($maps_varsayilan_lng); ?>" step="0.0001" class="small-text" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; width: 120px;">
											</div>
											<p class="description" style="margin-top: 8px; color: #6b7280;"><?php esc_html_e('Harita açıldığında varsayılan merkez koordinatları (İstanbul: 41.0082, 28.9784).', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
								</table>
							</div>
						</div>

						<!-- Sayfa Ayarları -->
						<div class="postbox" style="box-shadow: 0 1px 3px rgba(0,0,0,.05); border: 1px solid #e3e7f4; margin-top: 20px;">
							<h2 class="hndle" style="padding: 12px 15px; background: #f9fafb; border-bottom: 1px solid #e3e7f4;">
								<span style="color: var(--servis-primary); font-weight: 600;"><?php esc_html_e('Sayfalar', 'servis-yonetimi'); ?></span>
							</h2>
							<div class="inside" style="padding: 20px;">
								<table class="form-table" style="margin-top: 0;">
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="page_talep" style="font-weight: 600; color: #374151;"><?php esc_html_e('Talep Sayfası', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<?php
											wp_dropdown_pages(array(
												'name' => 'page_talep',
												'id' => 'page_talep',
												'selected' => $page_talep,
												'show_option_none' => __('-- Sayfa Seçiniz --', 'servis-yonetimi'),
												'option_none_value' => '0',
												'style' => 'padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; min-width: 300px; width: 100%; max-width: 400px;'
											));
											?>
											<p class="description" style="margin-top: 8px; color: #6b7280;"><?php esc_html_e('Frontend tarafında talep formunun gösterileceği sayfa.', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="page_servis_listesi" style="font-weight: 600; color: #374151;"><?php esc_html_e('Servis Listesi Sayfası', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<?php
											wp_dropdown_pages(array(
												'name' => 'page_servis_listesi',
												'id' => 'page_servis_listesi',
												'selected' => $page_servis_listesi,
												'show_option_none' => __('-- Sayfa Seçiniz --', 'servis-yonetimi'),
												'option_none_value' => '0',
												'style' => 'padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; min-width: 300px; width: 100%; max-width: 400px;'
											));
											?>
											<p class="description" style="margin-top: 8px; color: #6b7280;"><?php esc_html_e('Frontend tarafında servis listesinin gösterileceği sayfa.', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="page_guzergah_arama" style="font-weight: 600; color: #374151;"><?php esc_html_e('Servis Güzergah Arama Sayfası', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<?php
											wp_dropdown_pages(array(
												'name' => 'page_guzergah_arama',
												'id' => 'page_guzergah_arama',
												'selected' => $page_guzergah_arama,
												'show_option_none' => __('-- Sayfa Seçiniz --', 'servis-yonetimi'),
												'option_none_value' => '0',
												'style' => 'padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; min-width: 300px; width: 100%; max-width: 400px;'
											));
											?>
											<p class="description" style="margin-top: 8px; color: #6b7280;"><?php esc_html_e('Frontend tarafında servis güzergah arama sayfası.', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
								</table>
							</div>
						</div>

						<!-- Görsel Ayarları -->
						<div class="postbox" style="box-shadow: 0 1px 3px rgba(0,0,0,.05); border: 1px solid #e3e7f4; margin-top: 20px;">
							<h2 class="hndle" style="padding: 12px 15px; background: #f9fafb; border-bottom: 1px solid #e3e7f4;">
								<span style="color: var(--servis-primary); font-weight: 600;"><?php esc_html_e('Görsel Ayarları', 'servis-yonetimi'); ?></span>
							</h2>
							<div class="inside" style="padding: 20px;">
								<table class="form-table" style="margin-top: 0;">
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="arac_default_gorsel" style="font-weight: 600; color: #374151;"><?php esc_html_e('Araç Default Görseli', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<div id="arac-default-gorsel-preview" style="margin-bottom: 12px;">
												<?php
												if ( $arac_default_gorsel ) {
													$gorsel_url = wp_get_attachment_image_url($arac_default_gorsel, 'medium');
													if ( $gorsel_url ) {
														echo '<img src="' . esc_url($gorsel_url) . '" style="max-width: 200px; height: auto; display: block; border-radius: 6px; border: 2px solid #e3e7f4; box-shadow: 0 2px 4px rgba(0,0,0,.1);" alt="Araç default görseli">';
													}
												}
												?>
											</div>
											<input type="hidden" id="arac_default_gorsel" name="arac_default_gorsel" value="<?php echo esc_attr($arac_default_gorsel); ?>">
											<div style="display: flex; gap: 8px;">
												<button type="button" class="button servis-media-upload" data-target="arac_default_gorsel" style="background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;"><?php esc_html_e('Görsel Seç', 'servis-yonetimi'); ?></button>
												<button type="button" class="button servis-media-remove" data-target="arac_default_gorsel" style="<?php echo $arac_default_gorsel ? '' : 'display:none;'; ?>"><?php esc_html_e('Kaldır', 'servis-yonetimi'); ?></button>
											</div>
											<p class="description" style="margin-top: 8px; color: #6b7280;"><?php esc_html_e('Araç görseli yüklenmediğinde bu görsel gösterilecektir.', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row" style="padding: 12px 0;">
											<label for="surucu_default_gorsel" style="font-weight: 600; color: #374151;"><?php esc_html_e('Şoför Default Görseli', 'servis-yonetimi'); ?></label>
										</th>
										<td style="padding: 12px 0;">
											<div id="surucu-default-gorsel-preview" style="margin-bottom: 12px;">
												<?php
												if ( $surucu_default_gorsel ) {
													$surucu_default_gorsel_url = wp_get_attachment_image_url($surucu_default_gorsel, 'medium');
													if ( $surucu_default_gorsel_url ) {
														echo '<img src="' . esc_url($surucu_default_gorsel_url) . '" style="max-width: 200px; height: auto; display: block; border-radius: 6px; border: 2px solid #e3e7f4; box-shadow: 0 2px 4px rgba(0,0,0,.1);" alt="Şoför default görseli">';
													}
												}
												?>
											</div>
											<input type="hidden" id="surucu_default_gorsel" name="surucu_default_gorsel" value="<?php echo esc_attr($surucu_default_gorsel); ?>">
											<div style="display: flex; gap: 8px;">
												<button type="button" class="button servis-media-upload" data-target="surucu_default_gorsel" style="background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;"><?php esc_html_e('Görsel Seç', 'servis-yonetimi'); ?></button>
												<button type="button" class="button servis-media-remove" data-target="surucu_default_gorsel" style="<?php echo $surucu_default_gorsel ? '' : 'display:none;'; ?>"><?php esc_html_e('Kaldır', 'servis-yonetimi'); ?></button>
											</div>
											<p class="description" style="margin-top: 8px; color: #6b7280;"><?php esc_html_e('Şoför görseli yüklenmediğinde bu görsel gösterilecektir.', 'servis-yonetimi'); ?></p>
										</td>
									</tr>
								</table>
							</div>
						</div>

						<!-- Cache Temizleme -->
						<?php if ( current_user_can('manage_options') ): ?>
						<div class="postbox" style="box-shadow: 0 1px 3px rgba(0,0,0,.05); border: 1px solid #e3e7f4; margin-top: 20px;">
							<h2 class="hndle" style="padding: 12px 15px; background: #f9fafb; border-bottom: 1px solid #e3e7f4;">
								<span style="color: var(--servis-primary); font-weight: 600;"><?php esc_html_e('Cache Temizleme', 'servis-yonetimi'); ?></span>
							</h2>
							<div class="inside" style="padding: 20px;">
								<?php if ( $cache_message ): ?>
									<div class="notice notice-<?php echo esc_attr($cache_message_type); ?> is-dismissible" style="margin-bottom: 15px;">
										<p><?php echo esc_html($cache_message); ?></p>
									</div>
								<?php endif; ?>

								<p class="description" style="margin-bottom: 15px;"><?php esc_html_e('Plugin cache\'lerini temizlemek için aşağıdaki butona tıklayın. Bu işlem ilçe ve semt cache\'lerini temizleyecektir.', 'servis-yonetimi'); ?></p>
								<form method="post" action="" style="margin-top: 15px;">
									<?php wp_nonce_field('servis_yonetimi_clear_cache', 'servis_yonetimi_cache_nonce'); ?>
									<input type="hidden" name="clear_cache" value="1">
									<p class="submit" style="margin: 0;">
										<button type="submit" class="button button-secondary" onclick="return confirm('<?php esc_attr_e('Cache temizlemek istediğinize emin misiniz?', 'servis-yonetimi'); ?>');"><?php esc_html_e('Cache Temizle', 'servis-yonetimi'); ?></button>
									</p>
								</form>
							</div>
						</div>
						<?php endif; ?>

						<!-- Veritabanı Yönetimi -->
						<?php if ( current_user_can('manage_options') ): ?>
						<div class="postbox" style="box-shadow: 0 1px 3px rgba(0,0,0,.05); border: 1px solid #e3e7f4; margin-top: 20px;">
							<h2 class="hndle" style="padding: 12px 15px; background: #f9fafb; border-bottom: 1px solid #e3e7f4;">
								<span style="color: var(--servis-primary); font-weight: 600;"><?php esc_html_e('Veritabanı Yönetimi', 'servis-yonetimi'); ?></span>
							</h2>
							<div class="inside" style="padding: 20px;">
								<?php if ( $veritabani_message ): ?>
									<div class="notice notice-<?php echo esc_attr($veritabani_message_type); ?> is-dismissible" style="margin-bottom: 15px;">
										<p><?php echo esc_html($veritabani_message); ?></p>
									</div>
								<?php endif; ?>

								<h3 style="margin-top: 0;"><?php esc_html_e('Tablo Durumu', 'servis-yonetimi'); ?></h3>
								<table class="wp-list-table widefat fixed striped" style="margin-bottom: 20px;">
									<thead>
										<tr>
											<th><?php esc_html_e('Tablo Adı', 'servis-yonetimi'); ?></th>
											<th><?php esc_html_e('Durum', 'servis-yonetimi'); ?></th>
											<th><?php esc_html_e('Kayıt Sayısı', 'servis-yonetimi'); ?></th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ( $veritabani_table_status as $name => $exists ): ?>
											<tr>
												<td><strong><?php echo esc_html($veritabani_tables[$name]); ?></strong></td>
												<td>
													<?php if ( $exists ): ?>
														<span style="color: green;">✓ <?php esc_html_e('Mevcut', 'servis-yonetimi'); ?></span>
													<?php else: ?>
														<span style="color: red;">✗ <?php esc_html_e('Yok', 'servis-yonetimi'); ?></span>
													<?php endif; ?>
												</td>
												<td>
													<?php if ( $exists ): ?>
														<?php echo esc_html($wpdb->get_var("SELECT COUNT(*) FROM {$veritabani_tables[$name]}")); ?>
													<?php else: ?>
														-
													<?php endif; ?>
												</td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>

								<h3><?php esc_html_e('Tablo Oluştur/Güncelle', 'servis-yonetimi'); ?></h3>
								<p class="description" style="margin-bottom: 15px;"><?php esc_html_e('Aşağıdaki butona tıklayarak tüm veritabanı tablolarını oluşturabilir veya güncelleyebilirsiniz.', 'servis-yonetimi'); ?></p>
								<form method="post" action="" style="margin-top: 15px;">
									<?php wp_nonce_field('servis_yonetimi_create_tables', 'servis_yonetimi_veritabani_nonce'); ?>
									<input type="hidden" name="create_tables" value="1">
									<p class="submit" style="margin: 0;">
										<button type="submit" class="button button-primary"><?php esc_html_e('Tabloları Oluştur/Güncelle', 'servis-yonetimi'); ?></button>
									</p>
								</form>
							</div>
						</div>
						<?php endif; ?>
					</div>

					<div id="postbox-container-1" class="postbox-container">
						<!-- Kaydet Butonu -->
						<div class="postbox" style="box-shadow: 0 1px 3px rgba(0,0,0,.05); border: 1px solid #e3e7f4; position: sticky; top: 20px;">
							<div class="inside" style="padding: 20px;">
								<p class="submit" style="margin: 0;">
									<button type="submit" name="servis_yonetimi_ayarlar_kaydet" class="button button-primary button-large" style="width: 100%; padding: 12px; font-size: 14px; font-weight: 600; background: var(--servis-primary); border-color: var(--servis-primary); color: #fff; box-shadow: 0 2px 4px rgba(0,0,0,.1);">
										<?php esc_html_e('Kaydet', 'servis-yonetimi'); ?>
									</button>
								</p>
							</div>
						</div>
					</div>
				</div>
			</div>
		</form>
	</div>
	
	<script>
	jQuery(document).ready(function($) {
		// Color picker senkronizasyonu
		$('#maps_rota_rengi').on('input', function() {
			$('#maps_rota_rengi_text').val($(this).val());
		});
		$('#maps_rota_rengi_text').on('input', function() {
			var color = $(this).val();
			if ( /^#[0-9A-F]{6}$/i.test(color) ) {
				$('#maps_rota_rengi').val(color);
			}
		});
	});
	</script>
	<?php
}

