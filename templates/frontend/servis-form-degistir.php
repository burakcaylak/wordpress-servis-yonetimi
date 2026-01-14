<?php
if ( ! defined('ABSPATH') ) exit;
?>
<div class="servis-form-degistir">
	<h2><?php esc_html_e('Servis Değiştirme Talebi', 'servis-yonetimi'); ?></h2>
	<form id="servis-degistir-form">
		<?php wp_nonce_field('servis_yonetimi_nonce', 'nonce'); ?>
		<input type="hidden" name="action" value="servis_degistir">
		<input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
		<input type="hidden" name="eski_servis_id" value="<?php echo $mevcut_kayit->servis_id; ?>">

		<p><strong><?php esc_html_e('Mevcut Servis:', 'servis-yonetimi'); ?></strong> <?php echo esc_html($mevcut_kayit->servis_no . ' - ' . $mevcut_kayit->hizmet_bolgesi); ?></p>

		<p>
			<label><?php esc_html_e('Yeni Servis Seçin', 'servis-yonetimi'); ?> *</label>
			<select name="yeni_servis_id" id="yeni-servis-select" required>
				<option value=""><?php esc_html_e('Seçiniz...', 'servis-yonetimi'); ?></option>
				<?php
				$servisler = servis_get_all('aktif');
				foreach ( $servisler as $s ) {
					if ( $s->id == $mevcut_kayit->servis_id ) continue;
					echo '<option value="' . esc_attr($s->id) . '">' . esc_html($s->servis_no . ' - ' . $s->hizmet_bolgesi) . '</option>';
				}
				?>
			</select>
		</p>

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
			<label><?php esc_html_e('Değişiklik Nedeni', 'servis-yonetimi'); ?> *</label>
			<textarea name="talep_notu" rows="3" required></textarea>
		</p>

		<p>
			<button type="submit" class="button button-primary"><?php esc_html_e('Talep Gönder', 'servis-yonetimi'); ?></button>
		</p>
	</form>
</div>

