<?php
if ( ! defined('ABSPATH') ) exit;

// $talep_data değişkeni AJAX handler'dan geliyor
$talep = $talep_data;

// Kullanıcı bilgileri
$user_id = is_user_logged_in() ? get_current_user_id() : 0;
$user_name = $talep->kullanici_adi ?: '';
$user_email = $talep->kullanici_email ?: '';
$user_phone = $talep->kullanici_telefon ?: '';

if ( $user_id && ! $user_name ) {
	$user = get_userdata($user_id);
	if ( $user ) {
		$user_name = $user->display_name;
		$user_email = $user->user_email;
		$user_phone = get_user_meta($user_id, 'phone', true) ?: '';
	}
}

// Talep tipine göre formu göster
$talep_tipi = '';
if ( $talep->kayit_tipi === 'surekli' ) {
	$talep_tipi = 'servis_kayit';
} elseif ( $talep->kayit_tipi === 'degisiklik_talebi' ) {
	$talep_tipi = 'servis_degisiklik';
} elseif ( $talep->kayit_tipi === 'gunluk' ) {
	$talep_tipi = 'gunluk_servis';
}

// Aktif servisler (sadece gerekli alanlar - performans için)
global $wpdb;
$table_servisler = $wpdb->prefix . 'servisler';
$servisler = $wpdb->get_results(
	"SELECT id, servis_no, hizmet_bolgesi 
	 FROM {$table_servisler} 
	 WHERE durum = 'aktif' 
	 ORDER BY hizmet_bolgesi ASC, servis_no ASC"
);

// Mevcut servis bilgisi
$mevcut_servis_id = $talep->gidis_servis_id ?: 0;
$mevcut_servis_no = '';
if ( $mevcut_servis_id ) {
	$mevcut_servis = servis_get_by_id($mevcut_servis_id);
	if ( $mevcut_servis ) {
		$mevcut_servis_no = $mevcut_servis->servis_no . ' - ' . $mevcut_servis->hizmet_bolgesi;
	}
}
?>
<div class="talep-form-container">
	<h2 style="margin-top: 0; color: var(--servis-primary); font-size: 20px; margin-bottom: 20px;"><?php esc_html_e('Talebi Düzenle', 'servis-yonetimi'); ?></h2>
	<form id="talep-form-duzenle" class="talep-form">
		<?php wp_nonce_field('servis_yonetimi_nonce', 'nonce'); ?>
		<input type="hidden" name="action" value="servis_talep_guncelle">
		<input type="hidden" name="talep_id" value="<?php echo esc_attr($talep->id); ?>">
		
		<div class="talep-form-group">
			<label for="kullanici_adi"><?php esc_html_e('Ad Soyad', 'servis-yonetimi'); ?> *</label>
			<input type="text" id="kullanici_adi" name="kullanici_adi" value="<?php echo esc_attr($user_name); ?>" required>
		</div>
		
		<div class="talep-form-group">
			<label for="kullanici_email"><?php esc_html_e('E-posta', 'servis-yonetimi'); ?> *</label>
			<input type="email" id="kullanici_email" name="kullanici_email" value="<?php echo esc_attr($user_email); ?>" required>
		</div>
		
		<div class="talep-form-group">
			<label for="kullanici_telefon"><?php esc_html_e('Telefon', 'servis-yonetimi'); ?></label>
			<input type="tel" id="kullanici_telefon" name="kullanici_telefon" value="<?php echo esc_attr($user_phone); ?>" placeholder="+90 523 000 00 00">
		</div>
		
		<?php
		// Kullanıcı adresi (sistemde yoksa)
		$user_address = $talep->kullanici_adres ?: '';
		if ( $user_id && empty($user_address) ) {
			$user_address = get_user_meta($user_id, 'address', true) ?: '';
		}
		if ( empty($user_address) && ($talep_tipi === 'servis_kayit' || $talep_tipi === 'servis_degisiklik') ): ?>
			<div class="talep-form-group">
				<label for="kullanici_adres"><?php esc_html_e('Adres', 'servis-yonetimi'); ?> *</label>
				<textarea id="kullanici_adres" name="kullanici_adres" rows="3" placeholder="<?php esc_attr_e('Adresinizi yazın', 'servis-yonetimi'); ?>" required><?php echo esc_textarea($user_address); ?></textarea>
			</div>
		<?php else: ?>
			<input type="hidden" name="kullanici_adres" value="<?php echo esc_attr($user_address); ?>">
		<?php endif; ?>
		
		<?php if ( $talep_tipi === 'servis_kayit' ): ?>
			<?php if ( $mevcut_servis_id ): ?>
				<div class="talep-form-group">
					<label><?php esc_html_e('Mevcut Servis', 'servis-yonetimi'); ?></label>
					<input type="text" value="<?php echo esc_attr($mevcut_servis_no); ?>" readonly style="background: #f3f4f6; cursor: not-allowed;">
				</div>
			<?php endif; ?>
			<div class="talep-form-group">
				<label for="servis_id"><?php esc_html_e('Kaydolmak İstediğiniz Servis', 'servis-yonetimi'); ?> *</label>
				<select id="servis_id" name="servis_id" required>
					<option value=""><?php esc_html_e('Seçiniz...', 'servis-yonetimi'); ?></option>
					<?php foreach ( $servisler as $servis ): ?>
						<option value="<?php echo esc_attr($servis->id); ?>" <?php selected($mevcut_servis_id, $servis->id); ?>>
							<?php echo esc_html($servis->servis_no . ' - ' . $servis->hizmet_bolgesi); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="talep-form-group">
				<label for="bindi_nokta"><?php esc_html_e('Bineceğiniz Nokta', 'servis-yonetimi'); ?> *</label>
				<input type="text" id="bindi_nokta" name="bindi_nokta" value="<?php echo esc_attr($talep->gidis_bindi_durak_adi ?: ''); ?>" placeholder="<?php esc_attr_e('Bineceğiniz noktayı yazın', 'servis-yonetimi'); ?>" required>
			</div>
		
		<?php elseif ( $talep_tipi === 'servis_degisiklik' ): ?>
			<?php if ( $mevcut_servis_id ): ?>
				<div class="talep-form-group">
					<label><?php esc_html_e('Mevcut Servisiniz', 'servis-yonetimi'); ?></label>
					<input type="text" value="<?php echo esc_attr($mevcut_servis_no); ?>" readonly style="background: #f3f4f6; cursor: not-allowed;">
					<input type="hidden" name="eski_servis_id" value="<?php echo esc_attr($mevcut_servis_id); ?>">
				</div>
			<?php endif; ?>
			<div class="talep-form-group">
				<label for="yeni_servis_id"><?php esc_html_e('Değiştirmek İstediğiniz Servis', 'servis-yonetimi'); ?> *</label>
				<select id="yeni_servis_id" name="yeni_servis_id" required>
					<option value=""><?php esc_html_e('Seçiniz...', 'servis-yonetimi'); ?></option>
					<?php foreach ( $servisler as $servis ): ?>
						<?php if ( $servis->id != $mevcut_servis_id ): ?>
							<option value="<?php echo esc_attr($servis->id); ?>">
								<?php echo esc_html($servis->servis_no . ' - ' . $servis->hizmet_bolgesi); ?>
							</option>
						<?php endif; ?>
					<?php endforeach; ?>
				</select>
			</div>
		
		<?php elseif ( $talep_tipi === 'gunluk_servis' ): ?>
			<?php if ( $mevcut_servis_id ): ?>
				<div class="talep-form-group">
					<label><?php esc_html_e('Mevcut Servisiniz', 'servis-yonetimi'); ?></label>
					<input type="text" value="<?php echo esc_attr($mevcut_servis_no); ?>" readonly style="background: #f3f4f6; cursor: not-allowed;">
				</div>
			<?php endif; ?>
			<div class="talep-form-group">
				<label for="servis_id"><?php esc_html_e('Kullanmak İstediğiniz Servis', 'servis-yonetimi'); ?> *</label>
				<select id="servis_id" name="servis_id" required>
					<option value=""><?php esc_html_e('Seçiniz...', 'servis-yonetimi'); ?></option>
					<?php foreach ( $servisler as $servis ): ?>
						<option value="<?php echo esc_attr($servis->id); ?>" <?php selected($mevcut_servis_id, $servis->id); ?>>
							<?php echo esc_html($servis->servis_no . ' - ' . $servis->hizmet_bolgesi); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="talep-form-group">
				<label for="kullanim_tarihi"><?php esc_html_e('Kullanım Tarihi', 'servis-yonetimi'); ?> *</label>
				<input type="date" id="kullanim_tarihi" name="kullanim_tarihi" value="<?php echo esc_attr($talep->kullanim_tarihi ?: date('Y-m-d')); ?>" required min="<?php echo date('Y-m-d'); ?>">
			</div>
		<?php endif; ?>
		
		<?php if ( $talep->talep_notu || $talep_tipi === 'diger' ): ?>
			<div class="talep-form-group">
				<label for="talep_notu"><?php esc_html_e('Talebiniz', 'servis-yonetimi'); ?> *</label>
				<textarea id="talep_notu" name="talep_notu" rows="6" placeholder="<?php esc_attr_e('Talebinizi detaylı olarak yazın...', 'servis-yonetimi'); ?>" required><?php echo esc_textarea($talep->talep_notu ?: ''); ?></textarea>
			</div>
		<?php endif; ?>
		
		<?php if ( $user_id ): ?>
			<input type="hidden" name="user_id" value="<?php echo esc_attr($user_id); ?>">
		<?php endif; ?>
		
		<div class="talep-form-actions">
			<button type="button" class="talep-form-iptal-btn"><?php esc_html_e('İptal', 'servis-yonetimi'); ?></button>
			<button type="submit" class="talep-form-gonder"><?php esc_html_e('Güncelle', 'servis-yonetimi'); ?></button>
		</div>
	</form>
</div>

