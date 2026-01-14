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
?>
<div class="talep-form-container">
	<h2 style="margin-top: 0; color: var(--servis-primary); font-size: 20px; margin-bottom: 20px;"><?php esc_html_e('Diğer Talep', 'servis-yonetimi'); ?></h2>
	<form id="talep-form-diger" class="talep-form">
		<?php wp_nonce_field('servis_yonetimi_nonce', 'nonce'); ?>
		<input type="hidden" name="action" value="servis_talep_kaydet">
		<input type="hidden" name="talep_tipi" value="diger">
		<input type="hidden" name="kayit_tipi" value="gunluk">
		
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
		
		<div class="talep-form-group">
			<label for="talep_notu"><?php esc_html_e('Talebiniz', 'servis-yonetimi'); ?> *</label>
			<textarea id="talep_notu" name="talep_notu" rows="6" placeholder="<?php esc_attr_e('Talebinizi detaylı olarak yazın...', 'servis-yonetimi'); ?>" required></textarea>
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

