<?php
if ( ! defined('ABSPATH') ) exit;

// Kullanıcı bilgileri
$user_id = is_user_logged_in() ? get_current_user_id() : 0;
$user_name = '';
$user_email = '';
$user_phone = '';
$mevcut_servis_id = 0;
$mevcut_servis_no = '';

if ( $user_id ) {
	$user = get_userdata($user_id);
	if ( $user ) {
		$user_name = $user->display_name;
		$user_email = $user->user_email;
		$user_phone = get_user_meta($user_id, 'phone', true) ?: '';
	}
	
	// Mevcut servis bilgisi
	require_once SERVIS_YONETIMI_PATH . 'inc/helpers.php';
	$mevcut_kayit = servis_get_user_kayit($user_id, 'surekli');
	if ( $mevcut_kayit && $mevcut_kayit->gidis_servis_id ) {
		$mevcut_servis = servis_get_by_id($mevcut_kayit->gidis_servis_id);
		if ( $mevcut_servis ) {
			$mevcut_servis_id = $mevcut_servis->id;
			$mevcut_servis_no = $mevcut_servis->servis_no . ' - ' . $mevcut_servis->hizmet_bolgesi;
		}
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
	<h2 style="margin-top: 0; color: var(--servis-primary); font-size: 20px; margin-bottom: 20px;"><?php esc_html_e('Haftalık Servis Değişimi Talebi', 'servis-yonetimi'); ?></h2>
	<form id="talep-form-gunluk-servis" class="talep-form">
		<?php wp_nonce_field('servis_yonetimi_nonce', 'nonce'); ?>
		<input type="hidden" name="action" value="servis_talep_kaydet">
		<input type="hidden" name="talep_tipi" value="gunluk_servis">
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
					<option value="<?php echo esc_attr($servis->id); ?>">
						<?php echo esc_html($servis->servis_no . ' - ' . $servis->hizmet_bolgesi); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>
		
		<div class="talep-form-group">
			<label><?php esc_html_e('Kullanım Tarih Aralığı', 'servis-yonetimi'); ?> *</label>
			<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
				<div>
					<label for="kullanim_baslangic_tarihi" style="display: block; margin-bottom: 5px; font-size: 13px; color: #6b7280;"><?php esc_html_e('Başlangıç Tarihi', 'servis-yonetimi'); ?></label>
					<input type="date" id="kullanim_baslangic_tarihi" name="kullanim_baslangic_tarihi" required min="<?php echo date('Y-m-d'); ?>" style="width: 100%;">
				</div>
				<div>
					<label for="kullanim_bitis_tarihi" style="display: block; margin-bottom: 5px; font-size: 13px; color: #6b7280;"><?php esc_html_e('Bitiş Tarihi', 'servis-yonetimi'); ?></label>
					<input type="date" id="kullanim_bitis_tarihi" name="kullanim_bitis_tarihi" required min="<?php echo date('Y-m-d'); ?>" style="width: 100%;">
				</div>
			</div>
			<p style="margin-top: 8px; font-size: 12px; color: #6b7280;"><?php esc_html_e('Haftalık servis değişimi için başlangıç ve bitiş tarihlerini seçin.', 'servis-yonetimi'); ?></p>
		</div>
		
		<div class="talep-form-group">
			<label for="aciklama"><?php esc_html_e('Açıklama', 'servis-yonetimi'); ?></label>
			<textarea id="aciklama" name="aciklama" rows="3" placeholder="<?php esc_attr_e('Sebep - Açıklama belirtiniz', 'servis-yonetimi'); ?>"></textarea>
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

