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
	
	// Mevcut servis bilgisi (gidiş ve dönüş)
	require_once SERVIS_YONETIMI_PATH . 'inc/helpers.php';
	$mevcut_gidis_servis_id = 0;
	$mevcut_gidis_servis_no = '';
	$mevcut_donus_servis_id = 0;
	$mevcut_donus_servis_no = '';
	
	// Önce servis_kullanicilar tablosundan kontrol et
	$mevcut_kayit = servis_get_user_kayit($user_id, 'surekli');
	if ( $mevcut_kayit ) {
		if ( $mevcut_kayit->gidis_servis_id ) {
			$mevcut_gidis_servis = servis_get_by_id($mevcut_kayit->gidis_servis_id);
			if ( $mevcut_gidis_servis ) {
				$mevcut_gidis_servis_id = $mevcut_gidis_servis->id;
				$mevcut_gidis_servis_no = $mevcut_gidis_servis->servis_no . ' - ' . $mevcut_gidis_servis->hizmet_bolgesi;
			}
		}
		if ( $mevcut_kayit->donus_servis_id ) {
			$mevcut_donus_servis = servis_get_by_id($mevcut_kayit->donus_servis_id);
			if ( $mevcut_donus_servis ) {
				$mevcut_donus_servis_id = $mevcut_donus_servis->id;
				$mevcut_donus_servis_no = $mevcut_donus_servis->servis_no . ' - ' . $mevcut_donus_servis->hizmet_bolgesi;
			}
		}
	}
	
	// Eğer servis_kullanicilar'da yoksa, yolcu atamalarından kontrol et
	if ( ! $mevcut_gidis_servis_id && $user_id ) {
		$servis_detay = servis_get_kullanici_servis_detayi($user_id);
		if ( $servis_detay ) {
			if ( $servis_detay['gidis_servis'] ) {
				$mevcut_gidis_servis_id = $servis_detay['gidis_servis']->id;
				$mevcut_gidis_servis_no = $servis_detay['gidis_servis']->servis_no . ' - ' . $servis_detay['gidis_servis']->hizmet_bolgesi;
			}
			if ( $servis_detay['donus_servis'] ) {
				$mevcut_donus_servis_id = $servis_detay['donus_servis']->id;
				$mevcut_donus_servis_no = $servis_detay['donus_servis']->servis_no . ' - ' . $servis_detay['donus_servis']->hizmet_bolgesi;
			}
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
	<h2 style="margin-top: 0; color: var(--servis-primary); font-size: 20px; margin-bottom: 20px;"><?php esc_html_e('Servis Değişikliği Talebi', 'servis-yonetimi'); ?></h2>
	<form id="talep-form-servis-degisiklik" class="talep-form">
		<?php wp_nonce_field('servis_yonetimi_nonce', 'nonce'); ?>
		<input type="hidden" name="action" value="servis_talep_kaydet">
		<input type="hidden" name="talep_tipi" value="servis_degisiklik">
		<input type="hidden" name="kayit_tipi" value="degisiklik_talebi">
		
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
		
		<?php if ( $mevcut_gidis_servis_id || $mevcut_donus_servis_id ): ?>
			<div class="talep-form-group">
				<label><?php esc_html_e('Mevcut Servisiniz', 'servis-yonetimi'); ?></label>
				<?php if ( $mevcut_gidis_servis_id ): ?>
					<div style="margin-bottom: 8px;">
						<label style="display: block; font-size: 12px; color: #6b7280; margin-bottom: 4px;"><?php esc_html_e('Gidiş Servisi', 'servis-yonetimi'); ?></label>
						<input type="text" value="<?php echo esc_attr($mevcut_gidis_servis_no); ?>" readonly style="background: #f3f4f6; cursor: not-allowed; width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px;">
						<input type="hidden" name="eski_gidis_servis_id" value="<?php echo esc_attr($mevcut_gidis_servis_id); ?>">
					</div>
				<?php endif; ?>
				<?php if ( $mevcut_donus_servis_id ): ?>
					<div>
						<label style="display: block; font-size: 12px; color: #6b7280; margin-bottom: 4px;"><?php esc_html_e('Dönüş Servisi', 'servis-yonetimi'); ?></label>
						<input type="text" value="<?php echo esc_attr($mevcut_donus_servis_no); ?>" readonly style="background: #f3f4f6; cursor: not-allowed; width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px;">
						<input type="hidden" name="eski_donus_servis_id" value="<?php echo esc_attr($mevcut_donus_servis_id); ?>">
					</div>
				<?php endif; ?>
				<!-- Geriye dönük uyumluluk için eski_servis_id -->
				<input type="hidden" name="eski_servis_id" value="<?php echo esc_attr($mevcut_gidis_servis_id); ?>">
			</div>
		<?php else: ?>
			<div class="talep-form-group">
				<label for="eski_servis_id"><?php esc_html_e('Mevcut Servisiniz', 'servis-yonetimi'); ?> *</label>
				<select id="eski_servis_id" name="eski_servis_id" required>
					<option value=""><?php esc_html_e('Seçiniz...', 'servis-yonetimi'); ?></option>
					<?php foreach ( $servisler as $servis ): ?>
						<option value="<?php echo esc_attr($servis->id); ?>">
							<?php echo esc_html($servis->servis_no . ' - ' . $servis->hizmet_bolgesi); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
		<?php endif; ?>
		
		<div class="talep-form-group">
			<label for="yeni_gidis_servis_id"><?php esc_html_e('Değiştirmek İstediğiniz Geliş Servisi', 'servis-yonetimi'); ?> *</label>
			<select id="yeni_gidis_servis_id" name="yeni_gidis_servis_id" required>
				<option value=""><?php esc_html_e('Seçiniz...', 'servis-yonetimi'); ?></option>
				<?php foreach ( $servisler as $servis ): ?>
					<option value="<?php echo esc_attr($servis->id); ?>">
						<?php echo esc_html($servis->servis_no . ' - ' . $servis->hizmet_bolgesi); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>
		
		<div class="talep-form-group">
			<label for="yeni_donus_servis_id"><?php esc_html_e('Değiştirmek İstediğiniz Dönüş Servisi', 'servis-yonetimi'); ?></label>
			<select id="yeni_donus_servis_id" name="yeni_donus_servis_id">
				<option value=""><?php esc_html_e('Seçiniz...', 'servis-yonetimi'); ?></option>
				<?php foreach ( $servisler as $servis ): ?>
					<option value="<?php echo esc_attr($servis->id); ?>">
						<?php echo esc_html($servis->servis_no . ' - ' . $servis->hizmet_bolgesi); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<p style="margin-top: 8px; font-size: 12px; color: #6b7280;"><?php esc_html_e('Dönüş servisi değiştirmek istemiyorsanız boş bırakabilirsiniz.', 'servis-yonetimi'); ?></p>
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

