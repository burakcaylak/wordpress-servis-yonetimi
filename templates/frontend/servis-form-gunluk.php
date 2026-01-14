<?php
if ( ! defined('ABSPATH') ) exit;
?>
<div class="servis-form-gunluk">
	<h2><?php esc_html_e('Haftalık Servis Değişimi Talebi', 'servis-yonetimi'); ?></h2>
	<form id="servis-gunluk-talep-form">
		<?php wp_nonce_field('servis_yonetimi_nonce', 'nonce'); ?>
		<input type="hidden" name="action" value="servis_gunluk_talep">
		<?php if ( $servis ): ?>
			<input type="hidden" name="servis_id" value="<?php echo esc_attr($servis->id); ?>">
		<?php else: ?>
			<p>
				<label><?php esc_html_e('Servis Seçin', 'servis-yonetimi'); ?> *</label>
				<select name="servis_id" id="servis-select" required>
					<option value=""><?php esc_html_e('Seçiniz...', 'servis-yonetimi'); ?></option>
					<?php
					$servisler = servis_get_all('aktif');
					foreach ( $servisler as $s ) {
						echo '<option value="' . esc_attr($s->id) . '">' . esc_html($s->servis_no . ' - ' . $s->hizmet_bolgesi) . '</option>';
					}
					?>
				</select>
			</p>
		<?php endif; ?>
		
		<p>
			<label><?php esc_html_e('Kullanım Tarihi', 'servis-yonetimi'); ?> *</label>
			<input type="date" name="kullanim_tarihi" required min="<?php echo date('Y-m-d'); ?>">
		</p>

		<?php if ( is_user_logged_in() ): ?>
			<input type="hidden" name="user_id" value="<?php echo get_current_user_id(); ?>">
		<?php else: ?>
			<p>
				<label><?php esc_html_e('Ad Soyad', 'servis-yonetimi'); ?> *</label>
				<input type="text" name="kullanici_adi" required>
			</p>
			<p>
				<label><?php esc_html_e('E-posta', 'servis-yonetimi'); ?> *</label>
				<input type="email" name="kullanici_email" required>
			</p>
		<?php endif; ?>

		<p>
			<label><?php esc_html_e('Bindiği Durak', 'servis-yonetimi'); ?> *</label>
			<select name="bindi_durak_id" id="bindi-durak" required></select>
			<input type="hidden" name="bindi_durak_adi" id="bindi-durak-adi">
		</p>
		<p>
			<label><?php esc_html_e('İndiği Durak', 'servis-yonetimi'); ?> *</label>
			<select name="indi_durak_id" id="indi-durak" required></select>
			<input type="hidden" name="indi_durak_adi" id="indi-durak-adi">
		</p>

		<p>
			<button type="submit" class="button button-primary"><?php esc_html_e('Talep Gönder', 'servis-yonetimi'); ?></button>
		</p>
	</form>
</div>

