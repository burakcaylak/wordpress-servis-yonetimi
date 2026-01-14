<?php
if ( ! defined('ABSPATH') ) exit;

// Servis bilgisi
$servis = servis_get_by_id($servis_id);
if ( ! $servis || $servis->durum !== 'aktif' ) {
	echo '<div class="servis-taleplerim-container"><p style="text-align: center; padding: 40px; color: #dc2626;">' . esc_html__('Servis bulunamadı veya aktif değil.', 'servis-yonetimi') . '</p></div>';
	return;
}

// Servis listesi sayfası URL'i (geri dönüş için)
$servis_listesi_sayfasi_id = get_option('servis_yonetimi_page_servis_listesi', 0);
$servis_listesi_url = $servis_listesi_sayfasi_id ? get_permalink($servis_listesi_sayfasi_id) : remove_query_arg('servis_id');
?>
<div class="servis-talep-page-container">
	<div class="servis-talep-page-header">
		<a href="<?php echo esc_url($servis_listesi_url); ?>" class="servis-geri-buton">
			<span class="servis-geri-ikon">←</span>
			<span class="servis-geri-text"><?php esc_html_e('Servisler', 'servis-yonetimi'); ?></span>
		</a>
		<h1 style="margin: 0; color: var(--servis-primary);"><?php esc_html_e('Talep Oluştur', 'servis-yonetimi'); ?></h1>
	</div>
	
	<div class="servis-talep-page-content">
		<!-- Talep tipi seçim sayfası -->
		<?php include SERVIS_YONETIMI_PATH . 'templates/frontend/talep-tip-secim.php'; ?>
	</div>
</div>

<!-- Talep Oluştur Modal (sayfa içinde de çalışması için) -->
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


