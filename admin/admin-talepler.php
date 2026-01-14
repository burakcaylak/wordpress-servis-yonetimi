<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Admin: Talepler Sayfası
 */

function servis_yonetimi_talepler_sayfa() {
	if ( ! servis_yonetimi_current_user_can('manage_servis_talepler') ) {
		wp_die(__('Bu sayfaya erişim yetkiniz yok.', 'servis-yonetimi'));
	}

	global $wpdb;
	$table = $wpdb->prefix . 'servis_kullanicilar';

	// Filtreleme
	$durum = isset($_GET['durum']) ? sanitize_text_field($_GET['durum']) : 'beklemede';
	$tip = isset($_GET['tip']) ? sanitize_text_field($_GET['tip']) : '';
	$paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
	$per_page = 20;
	$offset = ($paged - 1) * $per_page;

	$where = array('1=1');
	$where_values = array();

	if ( $durum ) {
		$where[] = 'talep_durumu = %s';
		$where_values[] = $durum;
	}

	if ( $tip ) {
		$where[] = 'kayit_tipi = %s';
		$where_values[] = $tip;
	}

	$where_sql = implode(' AND ', $where);
	$sql = "SELECT sk.*, 
			s.servis_no, s.hizmet_bolgesi,
			eski_servis.servis_no as eski_servis_no, eski_servis.hizmet_bolgesi as eski_hizmet_bolgesi
			FROM {$table} sk 
			LEFT JOIN {$wpdb->prefix}servisler s ON sk.gidis_servis_id = s.id 
			LEFT JOIN {$wpdb->prefix}servisler eski_servis ON sk.eski_servis_id = eski_servis.id 
			WHERE {$where_sql} 
			ORDER BY sk.created_at DESC 
			LIMIT %d OFFSET %d";

	$where_values[] = $per_page;
	$where_values[] = $offset;

	$talepler = $wpdb->get_results($wpdb->prepare($sql, $where_values));

	$total_sql = "SELECT COUNT(*) FROM {$table} sk WHERE {$where_sql}";
	$total = (int) $wpdb->get_var($wpdb->prepare($total_sql, array_slice($where_values, 0, -2)));
	$total_pages = ceil($total / $per_page);

	?>
	<div class="wrap servis-yonetimi-admin">
		<h1><?php esc_html_e('Talepler', 'servis-yonetimi'); ?></h1>

		<!-- Filtreleme -->
		<form method="get" action="">
			<input type="hidden" name="page" value="servis-talepler">
			<div class="servis-filters-bar" style="margin-bottom: 20px;">
				<div class="servis-filter-item">
					<label for="durum"><?php esc_html_e('Durum', 'servis-yonetimi'); ?></label>
					<select name="durum" id="durum">
						<option value=""><?php esc_html_e('Tümü', 'servis-yonetimi'); ?></option>
						<option value="beklemede" <?php selected($durum, 'beklemede'); ?>><?php esc_html_e('Beklemede', 'servis-yonetimi'); ?></option>
						<option value="onaylandi" <?php selected($durum, 'onaylandi'); ?>><?php esc_html_e('Onaylandı', 'servis-yonetimi'); ?></option>
						<option value="reddedildi" <?php selected($durum, 'reddedildi'); ?>><?php esc_html_e('Reddedildi', 'servis-yonetimi'); ?></option>
					</select>
				</div>
				<div class="servis-filter-item">
					<label for="tip"><?php esc_html_e('Tip', 'servis-yonetimi'); ?></label>
					<select name="tip" id="tip">
						<option value=""><?php esc_html_e('Tümü', 'servis-yonetimi'); ?></option>
						<option value="surekli" <?php selected($tip, 'surekli'); ?>><?php esc_html_e('Servis Kayıt Talebi', 'servis-yonetimi'); ?></option>
						<option value="gunluk" <?php selected($tip, 'gunluk'); ?>><?php esc_html_e('Haftalık Servis Değişimi', 'servis-yonetimi'); ?></option>
						<option value="degisiklik_talebi" <?php selected($tip, 'degisiklik_talebi'); ?>><?php esc_html_e('Servis Değişikliği', 'servis-yonetimi'); ?></option>
					</select>
				</div>
				<div class="servis-filter-item servis-filter-button">
					<button type="submit" class="button"><?php esc_html_e('Filtrele', 'servis-yonetimi'); ?></button>
				</div>
			</div>
		</form>

		<!-- Grid Tasarım -->
		<style>
		.servis-talepler-grid {
			display: grid;
			grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
			gap: 20px;
			margin-top: 20px;
		}
		.servis-talep-card {
			background: #fff;
			border: 1px solid #ddd;
			border-radius: 8px;
			padding: 20px;
			box-shadow: 0 2px 4px rgba(0,0,0,0.1);
			display: flex;
			flex-direction: column;
		}
		.servis-talep-card-header {
			border-bottom: 2px solid #f0f0f0;
			padding-bottom: 15px;
			margin-bottom: 15px;
			display: flex;
			justify-content: space-between;
			align-items: center;
		}
		.servis-talep-id {
			font-size: 12px;
			color: #666;
		}
		.servis-talep-durum {
			display: inline-block;
			padding: 4px 12px;
			border-radius: 12px;
			font-size: 12px;
			font-weight: 600;
		}
		.servis-talep-durum-beklemede {
			background: #fff3cd;
			color: #856404;
		}
		.servis-talep-durum-onaylandi {
			background: #d4edda;
			color: #155724;
		}
		.servis-talep-durum-reddedildi {
			background: #f8d7da;
			color: #721c24;
		}
		.servis-talep-durum-iptal {
			background: #e2e3e5;
			color: #383d41;
		}
		.servis-talep-body {
			flex: 1;
		}
		.servis-talep-field {
			margin-bottom: 12px;
		}
		.servis-talep-field-label {
			font-size: 12px;
			color: #666;
			font-weight: 600;
			margin-bottom: 4px;
			text-transform: uppercase;
		}
		.servis-talep-field-value {
			font-size: 14px;
			color: #333;
		}
		.servis-talep-actions {
			margin-top: 20px;
			padding-top: 15px;
			border-top: 1px solid #f0f0f0;
			display: flex;
			gap: 8px;
		}
		.servis-talep-actions .button {
			flex: 1;
			text-align: center;
		}
		.servis-talep-actions .button-danger {
			background: #dc3545;
			border-color: #dc3545;
			color: #fff;
		}
		.servis-talep-actions .button-danger:hover {
			background: #c82333;
			border-color: #bd2130;
		}
		.servis-empty-state {
			grid-column: 1 / -1;
			text-align: center;
			padding: 60px 20px;
			color: #666;
		}
		</style>

		<?php if ( empty($talepler) ): ?>
			<div class="servis-empty-state">
				<?php esc_html_e('Talep bulunamadı.', 'servis-yonetimi'); ?>
			</div>
		<?php else: ?>
			<div class="servis-talepler-grid">
				<?php foreach ( $talepler as $talep ): 
					// Talep tipini belirle
					$talep_tipi = '';
					if ( ! empty($talep->eski_servis_id) ) {
						$talep_tipi = 'servis_degisiklik';
					} elseif ( ! empty($talep->talep_notu) && empty($talep->gidis_servis_id) ) {
						$talep_tipi = 'diger';
					} elseif ( $talep->kayit_tipi === 'gunluk' || ! empty($talep->kullanim_baslangic_tarihi) ) {
						$talep_tipi = 'gunluk_servis';
					} elseif ( $talep->kayit_tipi === 'surekli' ) {
						$talep_tipi = 'servis_kayit';
					} else {
						$talep_tipi = $talep->kayit_tipi;
					}

					// Talep tipi etiketleri
					$tip_labels = array(
						'servis_kayit' => __('Servis Kayıt Talebi', 'servis-yonetimi'),
						'servis_degisiklik' => __('Servis Değişikliği Talebi', 'servis-yonetimi'),
						'gunluk_servis' => __('Haftalık Servis Değişimi Talebi', 'servis-yonetimi'),
						'diger' => __('İstek/Şikayet/Öneri/Diğer', 'servis-yonetimi'),
					);

					// Durum etiketleri
					$durum_labels = array(
						'beklemede' => __('Beklemede', 'servis-yonetimi'),
						'onaylandi' => __('Onaylandı', 'servis-yonetimi'),
						'reddedildi' => __('Reddedildi', 'servis-yonetimi'),
						'iptal' => __('İptal', 'servis-yonetimi'),
					);

					// Kullanıcı bilgisi
					$kullanici_adi = '-';
					if ( $talep->user_id ) {
						$user = get_userdata($talep->user_id);
						$kullanici_adi = $user ? $user->display_name : '-';
					} else {
						$kullanici_adi = $talep->kullanici_adi ?: '-';
					}

					// Durak bilgisi
					$durak = '-';
					if ( ! empty($talep->gidis_bindi_durak_adi) ) {
						$durak = $talep->gidis_bindi_durak_adi;
					}

					// Tarih veya Tarih Aralığı
					$tarih_bilgisi = '-';
					if ( ! empty($talep->kullanim_baslangic_tarihi) && ! empty($talep->kullanim_bitis_tarihi) ) {
						$tarih_bilgisi = date_i18n('d.m.Y', strtotime($talep->kullanim_baslangic_tarihi)) . ' - ' . date_i18n('d.m.Y', strtotime($talep->kullanim_bitis_tarihi));
					} elseif ( ! empty($talep->kullanim_baslangic_tarihi) ) {
						$tarih_bilgisi = date_i18n('d.m.Y', strtotime($talep->kullanim_baslangic_tarihi));
					} elseif ( ! empty($talep->kullanim_tarihi) ) {
						$tarih_bilgisi = date_i18n('d.m.Y', strtotime($talep->kullanim_tarihi));
					} elseif ( ! empty($talep->created_at) ) {
						$tarih_bilgisi = date_i18n('d.m.Y', strtotime($talep->created_at));
					}

					// Not
					$not = $talep->talep_notu ?: '-';
				?>
					<div class="servis-talep-card">
						<div class="servis-talep-card-header">
							<div class="servis-talep-id"><?php echo esc_html__('ID', 'servis-yonetimi'); ?>: #<?php echo esc_html($talep->id); ?></div>
							<span class="servis-talep-durum servis-talep-durum-<?php echo esc_attr($talep->talep_durumu); ?>">
								<?php echo esc_html($durum_labels[$talep->talep_durumu] ?? $talep->talep_durumu); ?>
							</span>
						</div>
						
						<div class="servis-talep-body">
							<div class="servis-talep-field">
								<div class="servis-talep-field-label"><?php esc_html_e('Tarih', 'servis-yonetimi'); ?></div>
								<div class="servis-talep-field-value"><?php echo esc_html($tarih_bilgisi); ?></div>
							</div>

							<div class="servis-talep-field">
								<div class="servis-talep-field-label"><?php esc_html_e('Kullanıcı', 'servis-yonetimi'); ?></div>
								<div class="servis-talep-field-value"><?php echo esc_html($kullanici_adi); ?></div>
							</div>

							<div class="servis-talep-field">
								<div class="servis-talep-field-label"><?php esc_html_e('Talep Tipi', 'servis-yonetimi'); ?></div>
								<div class="servis-talep-field-value"><?php echo esc_html($tip_labels[$talep_tipi] ?? $talep_tipi); ?></div>
							</div>

							<?php if ( $talep_tipi === 'servis_degisiklik' && ! empty($talep->eski_servis_no) ): ?>
								<div class="servis-talep-field">
									<div class="servis-talep-field-label"><?php esc_html_e('Mevcut Servis', 'servis-yonetimi'); ?></div>
									<div class="servis-talep-field-value"><?php echo esc_html($talep->eski_servis_no . ' - ' . $talep->eski_hizmet_bolgesi); ?></div>
								</div>
								<div class="servis-talep-field">
									<div class="servis-talep-field-label"><?php esc_html_e('Yeni Servis', 'servis-yonetimi'); ?></div>
									<div class="servis-talep-field-value"><?php echo esc_html($talep->servis_no . ' - ' . $talep->hizmet_bolgesi); ?></div>
								</div>
							<?php elseif ( ! empty($talep->servis_no) ): ?>
								<div class="servis-talep-field">
									<div class="servis-talep-field-label"><?php esc_html_e('Servis', 'servis-yonetimi'); ?></div>
									<div class="servis-talep-field-value"><?php echo esc_html($talep->servis_no . ' - ' . $talep->hizmet_bolgesi); ?></div>
								</div>
							<?php endif; ?>

							<?php if ( $durak !== '-' ): ?>
								<div class="servis-talep-field">
									<div class="servis-talep-field-label"><?php esc_html_e('Durak', 'servis-yonetimi'); ?></div>
									<div class="servis-talep-field-value"><?php echo esc_html($durak); ?></div>
								</div>
							<?php endif; ?>

							<?php if ( $talep_tipi === 'gunluk_servis' || $talep_tipi === 'servis_kayit' || $talep_tipi === 'servis_degisiklik' ): ?>
								<div class="servis-talep-field">
									<div class="servis-talep-field-label"><?php esc_html_e('Tarih veya Tarih Aralığı', 'servis-yonetimi'); ?></div>
									<div class="servis-talep-field-value"><?php echo esc_html($tarih_bilgisi); ?></div>
								</div>
							<?php endif; ?>

							<?php if ( $not !== '-' ): ?>
								<div class="servis-talep-field">
									<div class="servis-talep-field-label"><?php esc_html_e('Not', 'servis-yonetimi'); ?></div>
									<div class="servis-talep-field-value"><?php echo esc_html($not); ?></div>
								</div>
							<?php endif; ?>
							
							<!-- Açıklama Gönderme Bölümü -->
							<div class="servis-talep-field" style="margin-top: 20px; padding-top: 20px; border-top: 2px solid #e5e7eb;">
								<div class="servis-talep-field-label" style="margin-bottom: 10px;"><?php esc_html_e('Kullanıcıya Mesaj Gönder', 'servis-yonetimi'); ?></div>
								<div style="display: flex; gap: 8px; margin-bottom: 10px;">
									<textarea id="talep_mesaj_<?php echo esc_attr($talep->id); ?>" rows="3" style="flex: 1; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; font-size: 14px;" placeholder="<?php esc_attr_e('Mesajınızı yazın...', 'servis-yonetimi'); ?>"></textarea>
									<button type="button" class="button button-primary talep-mesaj-gonder" data-id="<?php echo esc_attr($talep->id); ?>" data-nonce="<?php echo wp_create_nonce('servis_yonetimi_nonce'); ?>" style="white-space: nowrap; padding: 8px 16px;"><?php esc_html_e('Gönder', 'servis-yonetimi'); ?></button>
								</div>
								
								<!-- Mesaj Geçmişi -->
								<?php
								$table_mesajlari = $wpdb->prefix . 'servis_talep_mesajlari';
								$mesajlar = $wpdb->get_results($wpdb->prepare(
									"SELECT tm.*, u.display_name as gonderici_adi 
									 FROM {$table_mesajlari} tm 
									 LEFT JOIN {$wpdb->prefix}users u ON tm.gonderici_user_id = u.ID 
									 WHERE tm.talep_id = %d 
									 ORDER BY tm.created_at DESC 
									 LIMIT 10",
									$talep->id
								));
								?>
								<div style="margin-top: 15px;" id="talep_mesaj_gecmisi_<?php echo esc_attr($talep->id); ?>">
									<div class="servis-talep-field-label" style="margin-bottom: 8px; font-size: 11px;"><?php esc_html_e('Geçmiş Mesajlar', 'servis-yonetimi'); ?></div>
									<div style="max-height: 200px; overflow-y: auto; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 4px; padding: 10px;">
										<?php if ( ! empty($mesajlar) ): ?>
											<?php foreach ( $mesajlar as $mesaj ): ?>
												<div style="margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #e5e7eb; font-size: 13px;">
													<div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
														<strong style="color: #374151;"><?php echo esc_html($mesaj->gonderici_adi ?: __('Admin', 'servis-yonetimi')); ?></strong>
														<span style="color: #6b7280; font-size: 11px;"><?php echo esc_html(date_i18n('d.m.Y H:i', strtotime($mesaj->created_at))); ?></span>
													</div>
													<div style="color: #4b5563; white-space: pre-wrap;"><?php echo esc_html($mesaj->mesaj); ?></div>
												</div>
											<?php endforeach; ?>
										<?php else: ?>
											<div style="text-align: center; color: #9ca3af; font-size: 12px; padding: 20px;">
												<?php esc_html_e('Henüz mesaj gönderilmemiş.', 'servis-yonetimi'); ?>
											</div>
										<?php endif; ?>
									</div>
								</div>
							</div>
						</div>

						<div class="servis-talep-actions">
							<?php if ( $talep->talep_durumu === 'beklemede' ): ?>
								<button type="button" class="button button-primary talep-onayla" data-id="<?php echo esc_attr($talep->id); ?>" data-nonce="<?php echo wp_create_nonce('servis_yonetimi_nonce'); ?>"><?php esc_html_e('Onayla', 'servis-yonetimi'); ?></button>
								<button type="button" class="button talep-reddet" data-id="<?php echo esc_attr($talep->id); ?>" data-nonce="<?php echo wp_create_nonce('servis_yonetimi_nonce'); ?>"><?php esc_html_e('Reddet', 'servis-yonetimi'); ?></button>
							<?php endif; ?>
							<button type="button" class="button button-danger talep-sil" data-id="<?php echo esc_attr($talep->id); ?>" data-nonce="<?php echo wp_create_nonce('servis_yonetimi_nonce'); ?>"><?php esc_html_e('Sil', 'servis-yonetimi'); ?></button>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<!-- Sayfalama -->
		<?php if ( $total_pages > 1 ): ?>
			<div class="tablenav" style="margin-top: 30px;">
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

