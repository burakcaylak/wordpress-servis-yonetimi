<?php
if ( ! defined('ABSPATH') ) exit;

// Kullanıcı bilgileri
$user_id = is_user_logged_in() ? get_current_user_id() : 0;
$user_name = '';
$user_email = '';
$user_phone = '';

if ( $user_id ) {
	$user = get_userdata($user_id);
	if ( $user ) {
		$user_name = $user->display_name;
		$user_email = $user->user_email;
		$user_phone = get_user_meta($user_id, 'phone', true) ?: '';
	}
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
?>
<div class="talep-form-container">
	<h2 style="margin-top: 0; color: var(--servis-primary); font-size: 20px; margin-bottom: 20px;"><?php esc_html_e('Servis Kayıt Talebi', 'servis-yonetimi'); ?></h2>
	<form id="talep-form-servis-kayit" class="talep-form">
		<?php wp_nonce_field('servis_yonetimi_nonce', 'nonce'); ?>
		<input type="hidden" name="action" value="servis_talep_kaydet">
		<input type="hidden" name="talep_tipi" value="servis_kayit">
		<input type="hidden" name="kayit_tipi" value="surekli">
		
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
		$user_address = '';
		if ( $user_id ) {
			$user_address = get_user_meta($user_id, 'address', true) ?: '';
		}
		if ( empty($user_address) ): ?>
			<div class="talep-form-group">
				<label for="kullanici_adres"><?php esc_html_e('Adres', 'servis-yonetimi'); ?> *</label>
				<textarea id="kullanici_adres" name="kullanici_adres" rows="3" placeholder="<?php esc_attr_e('Adresinizi yazın', 'servis-yonetimi'); ?>" required></textarea>
			</div>
		<?php else: ?>
			<input type="hidden" name="kullanici_adres" value="<?php echo esc_attr($user_address); ?>">
		<?php endif; ?>
		
		<div class="talep-form-group">
			<label for="servis_id"><?php esc_html_e('Kaydolmak İstediğiniz Servis', 'servis-yonetimi'); ?> *</label>
			<select id="servis_id" name="servis_id" required>
				<option value=""><?php esc_html_e('Seçiniz...', 'servis-yonetimi'); ?></option>
				<?php foreach ( $servisler as $servis ): ?>
					<option value="<?php echo esc_attr($servis->id); ?>">
						<?php echo esc_html($servis->servis_no . ' - ' . $servis->hizmet_bolgesi); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>
		
		<div class="talep-form-group">
			<label for="bindi_nokta"><?php esc_html_e('Bineceğiniz Nokta', 'servis-yonetimi'); ?> *</label>
			<input type="text" id="bindi_nokta" name="bindi_nokta" placeholder="<?php esc_attr_e('Bineceğiniz noktayı yazın', 'servis-yonetimi'); ?>" required>
		</div>
		
		<?php if ( $user_id ): ?>
			<input type="hidden" name="user_id" value="<?php echo esc_attr($user_id); ?>">
		<?php endif; ?>
		
		<div class="talep-form-actions">
			<button type="button" class="talep-form-geri"><?php esc_html_e('Geri', 'servis-yonetimi'); ?></button>
			<button type="submit" class="talep-form-gonder"><?php esc_html_e('Talep Gönder', 'servis-yonetimi'); ?></button>
		</div>
	</form>
</div>

