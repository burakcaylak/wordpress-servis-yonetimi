<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Değerlendirme Modülü - Frontend
 */

/**
 * Değerlendirme formu göster
 */
function servis_yonetimi_degerlendirme_formu($servis_id) {
	ob_start();
	?>
	<div class="servis-degerlendirme-form">
		<h3><?php esc_html_e('Servisi Değerlendir', 'servis-yonetimi'); ?></h3>
		<form id="servis-degerlendirme-form">
			<?php wp_nonce_field('servis_yonetimi_nonce', 'nonce'); ?>
			<input type="hidden" name="action" value="servis_degerlendirme">
			<input type="hidden" name="servis_id" value="<?php echo esc_attr($servis_id); ?>">

			<?php if ( ! is_user_logged_in() ): ?>
				<p>
					<label><?php esc_html_e('Ad Soyad', 'servis-yonetimi'); ?></label>
					<input type="text" name="kullanici_adi" required>
				</p>
				<p>
					<label><?php esc_html_e('E-posta', 'servis-yonetimi'); ?></label>
					<input type="email" name="kullanici_email" required>
				</p>
			<?php endif; ?>

			<p>
				<label><?php esc_html_e('Puan', 'servis-yonetimi'); ?></label>
				<select name="puan" required>
					<option value=""><?php esc_html_e('Seçiniz', 'servis-yonetimi'); ?></option>
					<option value="1">1 <?php esc_html_e('Yıldız', 'servis-yonetimi'); ?></option>
					<option value="2">2 <?php esc_html_e('Yıldız', 'servis-yonetimi'); ?></option>
					<option value="3">3 <?php esc_html_e('Yıldız', 'servis-yonetimi'); ?></option>
					<option value="4">4 <?php esc_html_e('Yıldız', 'servis-yonetimi'); ?></option>
					<option value="5">5 <?php esc_html_e('Yıldız', 'servis-yonetimi'); ?></option>
				</select>
			</p>

			<p>
				<label><?php esc_html_e('Yorum', 'servis-yonetimi'); ?></label>
				<textarea name="yorum" rows="4" class="large-text"></textarea>
			</p>

			<p>
				<button type="submit" class="button button-primary"><?php esc_html_e('Gönder', 'servis-yonetimi'); ?></button>
			</p>
		</form>
	</div>
	<?php
	return ob_get_clean();
}

