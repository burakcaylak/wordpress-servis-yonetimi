<?php
if ( ! defined('ABSPATH') ) exit;

// Sadece giriş yapmış kullanıcılar görebilir
if ( ! is_user_logged_in() ) {
	echo '<div class="servis-taleplerim-container"><p style="text-align: center; padding: 40px;">' . esc_html__('Bu sayfayı görüntülemek için giriş yapmalısınız.', 'servis-yonetimi') . '</p></div>';
	return;
}

$user_id = get_current_user_id();
global $wpdb;
$table = $wpdb->prefix . 'servis_kullanicilar';

// Kullanıcının taleplerini getir
$talepler = $wpdb->get_results($wpdb->prepare(
	"SELECT sk.*, s.servis_no, s.hizmet_bolgesi 
	 FROM {$table} sk 
	 LEFT JOIN {$wpdb->prefix}servisler s ON sk.gidis_servis_id = s.id 
	 WHERE sk.user_id = %d 
	 ORDER BY sk.created_at DESC",
	$user_id
));

// Talep tipi etiketleri
$tip_labels = array(
	'surekli' => __('Servis Kayıt', 'servis-yonetimi'),
	'gunluk' => __('Haftalık Servis Değişimi', 'servis-yonetimi'),
	'degisiklik_talebi' => __('Servis Değişikliği', 'servis-yonetimi'),
);

// Durum etiketleri
$durum_labels = array(
	'beklemede' => __('Beklemede', 'servis-yonetimi'),
	'onaylandi' => __('Onaylandı', 'servis-yonetimi'),
	'reddedildi' => __('Reddedildi', 'servis-yonetimi'),
	'iptal' => __('İptal', 'servis-yonetimi'),
);

// Durum renkleri
$durum_colors = array(
	'beklemede' => '#856404',
	'onaylandi' => '#155724',
	'reddedildi' => '#721c24',
	'iptal' => '#383d41',
);

$durum_bg_colors = array(
	'beklemede' => '#fff3cd',
	'onaylandi' => '#d4edda',
	'reddedildi' => '#f8d7da',
	'iptal' => '#e2e3e5',
);
// Talep oluştur butonu
$talep_yonetimi_aktif = get_option('servis_yonetimi_talep_yonetimi_aktif', 1);
?>
<div class="servis-taleplerim-container" style="padding-top: 20px; padding-bottom: 20px;">
	<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
		<h1 style="margin: 0; color: var(--servis-primary);"><?php esc_html_e('Taleplerim', 'servis-yonetimi'); ?></h1>
		<?php if ( $talep_yonetimi_aktif ): ?>
			<button type="button" class="servis-buton servis-buton-primary" id="talep-olustur-buton">
				<span class="dashicons dashicons-plus-alt"></span>
				<?php esc_html_e('Talep Oluştur', 'servis-yonetimi'); ?>
			</button>
		<?php endif; ?>
	</div>
	
	<!-- Talep Oluştur Modal -->
	<?php if ( $talep_yonetimi_aktif ): ?>
		<div id="talep-olustur-modal" class="servis-modal" style="display:none;">
			<div class="servis-modal-overlay"></div>
			<div class="servis-modal-content">
				<div class="servis-modal-header">
					<h2><?php esc_html_e('Talep Oluştur', 'servis-yonetimi'); ?></h2>
					<button class="servis-modal-close">&times;</button>
				</div>
				<div class="servis-modal-body" id="talep-olustur-icerik">
					<?php
					// Tip seçim sayfasını direkt HTML olarak göm (anında açılması için)
					include SERVIS_YONETIMI_PATH . 'templates/frontend/talep-tip-secim.php';
					?>
				</div>
				<!-- Tüm form tipleri gizli olarak yüklensin (AJAX timeout önlemek için) -->
				<div style="display: none;" id="talep-form-cache">
					<div data-form-type="servis_kayit">
						<?php include SERVIS_YONETIMI_PATH . 'templates/frontend/talep-form-servis-kayit.php'; ?>
					</div>
					<div data-form-type="servis_degisiklik">
						<?php include SERVIS_YONETIMI_PATH . 'templates/frontend/talep-form-servis-degisiklik.php'; ?>
					</div>
					<div data-form-type="gunluk_servis">
						<?php include SERVIS_YONETIMI_PATH . 'templates/frontend/talep-form-gunluk-servis.php'; ?>
					</div>
					<div data-form-type="diger">
						<?php include SERVIS_YONETIMI_PATH . 'templates/frontend/talep-form-diger.php'; ?>
					</div>
				</div>
			</div>
		</div>
	<?php endif; ?>
	
	<?php if ( empty($talepler) ): ?>
		<div class="servis-empty-state" style="text-align: center; padding: 60px 20px; background: #f9fafb; border-radius: 8px; border: 1px solid var(--servis-border);">
			<div style="font-size: 48px; margin-bottom: 20px;">📋</div>
			<h3 style="color: var(--servis-text); margin-bottom: 10px;"><?php esc_html_e('Henüz talep oluşturmadınız', 'servis-yonetimi'); ?></h3>
			<p style="color: var(--servis-muted); margin-bottom: 20px;"><?php esc_html_e('Yeni bir talep oluşturmak için "Talep Oluştur" butonunu kullanabilirsiniz.', 'servis-yonetimi'); ?></p>
		</div>
	<?php else: ?>
		<div class="servis-talepler-grid">
			<?php foreach ( $talepler as $talep ): ?>
				<div class="servis-talep-kart">
					<div class="servis-talep-header">
						<div class="servis-talep-tip">
							<?php echo esc_html($tip_labels[$talep->kayit_tipi] ?? $talep->kayit_tipi); ?>
						</div>
						<div class="servis-talep-durum" style="background: <?php echo esc_attr($durum_bg_colors[$talep->talep_durumu] ?? '#f3f4f6'); ?>; color: <?php echo esc_attr($durum_colors[$talep->talep_durumu] ?? '#374151'); ?>;">
							<?php echo esc_html($durum_labels[$talep->talep_durumu] ?? $talep->talep_durumu); ?>
						</div>
					</div>
					
					<div class="servis-talep-body">
						<?php if ( $talep->servis_no ): ?>
							<div class="servis-talep-bilgi">
								<strong><?php esc_html_e('Servis:', 'servis-yonetimi'); ?></strong>
								<span><?php echo esc_html($talep->servis_no . ' - ' . $talep->hizmet_bolgesi); ?></span>
							</div>
						<?php endif; ?>
						
						<?php if ( $talep->kullanim_tarihi ): ?>
							<div class="servis-talep-bilgi">
								<strong><?php esc_html_e('Kullanım Tarihi:', 'servis-yonetimi'); ?></strong>
								<span><?php echo esc_html(date_i18n('d.m.Y', strtotime($talep->kullanim_tarihi))); ?></span>
							</div>
						<?php endif; ?>
						
						<?php if ( $talep->gidis_bindi_durak_adi ): ?>
							<div class="servis-talep-bilgi">
								<strong><?php esc_html_e('Bindiği Nokta:', 'servis-yonetimi'); ?></strong>
								<span><?php echo esc_html($talep->gidis_bindi_durak_adi); ?></span>
							</div>
						<?php endif; ?>
						
						<?php if ( $talep->talep_notu ): ?>
							<div class="servis-talep-bilgi">
								<strong><?php esc_html_e('Not:', 'servis-yonetimi'); ?></strong>
								<span><?php echo esc_html($talep->talep_notu); ?></span>
							</div>
						<?php endif; ?>
						
						<div class="servis-talep-bilgi">
							<strong><?php esc_html_e('Oluşturulma Tarihi:', 'servis-yonetimi'); ?></strong>
							<span><?php echo esc_html(date_i18n('d.m.Y H:i', strtotime($talep->created_at))); ?></span>
						</div>
						
						<?php if ( $talep->onay_tarihi ): ?>
							<div class="servis-talep-bilgi">
								<strong><?php esc_html_e('Onay Tarihi:', 'servis-yonetimi'); ?></strong>
								<span><?php echo esc_html(date_i18n('d.m.Y H:i', strtotime($talep->onay_tarihi))); ?></span>
							</div>
						<?php endif; ?>
					</div>
					
					<?php if ( $talep->talep_durumu === 'beklemede' ): ?>
						<div class="servis-talep-actions">
							<button type="button" class="servis-talep-duzenle" data-talep-id="<?php echo esc_attr($talep->id); ?>">
								<?php esc_html_e('Düzenle', 'servis-yonetimi'); ?>
							</button>
							<button type="button" class="servis-talep-iptal" data-talep-id="<?php echo esc_attr($talep->id); ?>" data-nonce="<?php echo wp_create_nonce('servis_yonetimi_nonce'); ?>">
								<?php esc_html_e('İptal Et', 'servis-yonetimi'); ?>
							</button>
						</div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>

