<?php
if ( ! defined('ABSPATH') ) exit;

// Eğer servis_id parametresi varsa, detay sayfasını göster
$servis_id = isset($_GET['servis_id']) ? intval($_GET['servis_id']) : 0;
if ( $servis_id > 0 ) {
	$servis = servis_get_by_id($servis_id);
	if ( $servis && $servis->durum === 'aktif' ) {
		$duraklar = servis_get_duraklari($servis->id);
		$degerlendirmeler = servis_get_degerlendirmeler($servis->id);
		include SERVIS_YONETIMI_PATH . 'templates/frontend/servis-detay.php';
		return;
	}
}

// Servis detay sayfası URL'i (ayarlardan seçilen sayfa veya mevcut sayfa)
$servis_detay_sayfasi_id = get_option('servis_yonetimi_page_servis_listesi', 0);
$servis_detay_base_url = $servis_detay_sayfasi_id ? get_permalink($servis_detay_sayfasi_id) : get_permalink();

// Hizmet bölgeleri
require_once SERVIS_YONETIMI_PATH . 'inc/helpers-hizmet-bolgesi.php';
$hizmet_bolgeleri = hizmet_bolgesi_get_all('aktif');

// İl/İlçe/Semt listeleri
require_once SERVIS_YONETIMI_PATH . 'inc/helpers-il.php';
require_once SERVIS_YONETIMI_PATH . 'inc/helpers-ilce.php';
require_once SERVIS_YONETIMI_PATH . 'inc/helpers-semt.php';
$iller = il_get_all('aktif');

// Talep sayfası URL'i
$talep_sayfasi_id = get_option('servis_yonetimi_page_talep', 0);
$talep_sayfasi_url = $talep_sayfasi_id ? get_permalink($talep_sayfasi_id) : '#';

// Taleplerim sayfası (ayarlardan seçilen sayfa)
$taleplerim_sayfasi_id = get_option('servis_yonetimi_page_talep', 0);
$taleplerim_url = $taleplerim_sayfasi_id ? get_permalink($taleplerim_sayfasi_id) : '#';

// Seçili hizmet bölgesi - eğer yoksa ilk hizmet bölgesini seç (sıra no 1)
$selected_bolge = isset($_GET['bolge']) ? sanitize_text_field($_GET['bolge']) : '';
if ( empty($selected_bolge) && ! empty($hizmet_bolgeleri) ) {
	// Sıra numarasına göre sıralanmış hizmet bölgelerinden ilkini al
	$selected_bolge = $hizmet_bolgeleri[0]->adi;
}

// İlk yüklemede TÜM servisleri getir (JavaScript tarafında filtreleme yapılacak)
// Hizmet bölgesi filtresi JavaScript tarafında yapılacak, bu yüzden PHP'de tüm servisleri getir
$args = array();
// $selected_bolge filtresini kaldırdık - tüm servisleri getir
$servisler = servis_get_all('aktif', $args);
// Servis numarasına göre sırala
usort($servisler, function($a, $b) {
	return strnatcmp($a->servis_no, $b->servis_no);
});
?>
<div class="servis-listesi-frontend">
	<!-- Tabs (Hizmet Bölgeleri) -->
	<div class="servis-tabs">
		<?php foreach ( $hizmet_bolgeleri as $bolge ): ?>
			<button class="servis-tab <?php echo $selected_bolge === $bolge->adi ? 'active' : ''; ?>" data-bolge="<?php echo esc_attr($bolge->adi); ?>">
				<span class="servis-tab-icon">📍</span>
				<?php echo esc_html($bolge->adi); ?>
			</button>
		<?php endforeach; ?>
	</div>

	<!-- Arama Bölümü -->
	<div class="servis-arama-bolumu">
		<form id="servis-frontend-arama-form" class="servis-arama-form">
			<div class="arama-satir">
				<div class="arama-ikon-container" id="arama-ikon-container">
					<div id="arama-lottie-ikon"></div>
				</div>
				<div class="arama-alan arama-alan-full">
					<input type="text" id="servis-arama-query" name="query" placeholder="<?php esc_attr_e('Gitmek İstediğiniz Yer', 'servis-yonetimi'); ?>" autocomplete="off">
				</div>
				<div class="arama-buton">
					<button type="submit" class="servis-arama-buton">
						<span class="dashicons dashicons-search"></span>
						<?php esc_html_e('Ara', 'servis-yonetimi'); ?>
					</button>
					<?php 
					$guzergah_arama_sayfasi_id = get_option('servis_yonetimi_page_guzergah_arama', 0);
					if ( $guzergah_arama_sayfasi_id ): 
						$guzergah_arama_url = get_permalink($guzergah_arama_sayfasi_id);
					?>
						<a href="<?php echo esc_url($guzergah_arama_url); ?>" class="servis-buton servis-buton-secondary servis-harita-arama-buton">
							<span class="dashicons dashicons-location"></span>
							<?php esc_html_e('Haritadan Ara!', 'servis-yonetimi'); ?>
						</a>
					<?php endif; ?>
					<button type="button" class="servis-arama-temizle" style="display:none;"><?php esc_html_e('Temizle', 'servis-yonetimi'); ?></button>
				</div>
			</div>
		</form>
	</div>

	<!-- Butonlar -->
	<?php 
	$talep_yonetimi_aktif = get_option('servis_yonetimi_talep_yonetimi_aktif', 1);
	if ( $talep_yonetimi_aktif ): ?>
		<div class="servis-aksiyon-butonlari">
			<button type="button" class="servis-buton servis-buton-primary" id="talep-olustur-buton">
				<span class="dashicons dashicons-plus-alt"></span>
				<?php esc_html_e('Talep Oluştur', 'servis-yonetimi'); ?>
			</button>
			<?php if ( is_user_logged_in() ): ?>
				<a href="<?php echo esc_url($taleplerim_url); ?>" class="servis-buton servis-buton-secondary">
					<span class="dashicons dashicons-list-view"></span>
					<?php esc_html_e('Taleplerim', 'servis-yonetimi'); ?>
				</a>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<!-- Servis Grid -->
	<div id="servis-grid-container" class="servis-grid-container">
		<div class="servis-grid" id="servis-grid">
			<?php if ( empty($servisler) ): ?>
				<div class="servis-bos-mesaj">
					<p><?php esc_html_e('Servis bulunamadı.', 'servis-yonetimi'); ?></p>
				</div>
			<?php else: ?>
				<?php 
				// PHP'den gelen servisleri JavaScript'e aktar
				$servisler_js = array();
				foreach ( $servisler as $servis ) {
					$duraklar = servis_get_duraklari($servis->id);
					$guzergah_isimleri = array();
					foreach ( $duraklar as $durak ) {
						$guzergah_isimleri[] = $durak->durak_adi;
					}
					
					$servis_gorsel = '';
					if ( $servis->arac_id ) {
						require_once SERVIS_YONETIMI_PATH . 'inc/helpers-arac.php';
						$arac = arac_get_by_id($servis->arac_id);
						if ( $arac && isset($arac->gorsel) && $arac->gorsel ) {
							$servis_gorsel = wp_get_attachment_image_url($arac->gorsel, 'medium');
						}
					}
					if ( ! $servis_gorsel ) {
						$default_gorsel = get_option('servis_yonetimi_arac_default_gorsel', 0);
						if ( $default_gorsel ) {
							$servis_gorsel = wp_get_attachment_image_url($default_gorsel, 'medium');
						}
					}
					
					// İl/İlçe/Semt bilgileri
					require_once SERVIS_YONETIMI_PATH . 'inc/helpers-il.php';
					require_once SERVIS_YONETIMI_PATH . 'inc/helpers-ilce.php';
					require_once SERVIS_YONETIMI_PATH . 'inc/helpers-semt.php';
					
					$il_adi = '';
					$ilce_adi = '';
					$semt_adi = '';
					if ( $servis->il_id ) {
						$il = il_get_by_id($servis->il_id);
						if ( $il ) {
							$il_adi = $il->adi;
						}
					}
					if ( $servis->ilce_id ) {
						$ilce = ilce_get_by_id($servis->ilce_id);
						if ( $ilce ) {
							$ilce_adi = $ilce->adi;
						}
					}
					if ( $servis->semt_id ) {
						$semt = semt_get_by_id($servis->semt_id);
						if ( $semt ) {
							$semt_adi = $semt->adi;
						}
					}
					
					$servisler_js[] = array(
						'id' => $servis->id,
						'servis_no' => $servis->servis_no,
						'hizmet_bolgesi' => $servis->hizmet_bolgesi,
						'lokasyon' => $servis->lokasyon,
						'il_adi' => $il_adi,
						'ilce_adi' => $ilce_adi,
						'semt_adi' => $semt_adi,
						'hareket_saati' => $servis->hareket_saati,
						'notlar' => $servis->notlar,
						'anahtar_kelimeler' => $servis->anahtar_kelimeler,
						'guzergah_isimleri' => $guzergah_isimleri,
						'gorsel' => $servis_gorsel,
					);
				}
				?>
				<script>
				var phpServisler = <?php echo json_encode($servisler_js, JSON_UNESCAPED_UNICODE); ?>;
				</script>
				<?php foreach ( $servisler as $servis ): ?>
					<?php
					// Güzergah isimlerini al
					$duraklar = servis_get_duraklari($servis->id);
					$guzergah_isimleri = array();
					foreach ( $duraklar as $durak ) {
						$guzergah_isimleri[] = $durak->durak_adi;
					}
					
					// Servis görseli
					$servis_gorsel = '';
					if ( $servis->arac_id ) {
						require_once SERVIS_YONETIMI_PATH . 'inc/helpers-arac.php';
						$arac = arac_get_by_id($servis->arac_id);
						if ( $arac && isset($arac->gorsel) && $arac->gorsel ) {
							$servis_gorsel = wp_get_attachment_image_url($arac->gorsel, 'medium');
						}
					}
					if ( ! $servis_gorsel ) {
						$default_gorsel = get_option('servis_yonetimi_arac_default_gorsel', 0);
						if ( $default_gorsel ) {
							$servis_gorsel = wp_get_attachment_image_url($default_gorsel, 'medium');
						}
					}
					
					// İl/İlçe/Semt bilgileri (her servis için)
					$il_adi = '';
					$ilce_adi = '';
					$semt_adi = '';
					if ( $servis->il_id ) {
						$il = il_get_by_id($servis->il_id);
						if ( $il ) {
							$il_adi = $il->adi;
						}
					}
					if ( $servis->ilce_id ) {
						$ilce = ilce_get_by_id($servis->ilce_id);
						if ( $ilce ) {
							$ilce_adi = $ilce->adi;
						}
					}
					if ( $servis->semt_id ) {
						$semt = semt_get_by_id($servis->semt_id);
						if ( $semt ) {
							$semt_adi = $semt->adi;
						}
					}
					
					// Arama metni oluştur
					$search_text_parts = array();
					if ( ! empty($servis->anahtar_kelimeler) ) {
						$search_text_parts[] = $servis->anahtar_kelimeler;
					}
					if ( ! empty($il_adi) ) {
						$search_text_parts[] = $il_adi;
					}
					if ( ! empty($ilce_adi) ) {
						$search_text_parts[] = $ilce_adi;
					}
					if ( ! empty($semt_adi) ) {
						$search_text_parts[] = $semt_adi;
					}
					foreach ( $guzergah_isimleri as $guzergah_adi ) {
						$search_text_parts[] = $guzergah_adi;
					}
					$search_text = implode(' ', $search_text_parts);
					?>
					<div class="servis-grid-item" data-servis-id="<?php echo esc_attr($servis->id); ?>" data-bolge="<?php echo esc_attr($servis->hizmet_bolgesi); ?>" data-search-text="<?php echo esc_attr(strtolower($search_text)); ?>">
						<?php if ( $servis_gorsel ): ?>
							<div class="servis-gorsel">
								<img src="<?php echo esc_url($servis_gorsel); ?>" alt="<?php echo esc_attr($servis->servis_no); ?>">
							</div>
						<?php endif; ?>
						<div class="servis-bilgi">
							<h3 class="servis-adi"><?php echo esc_html($servis->servis_no); ?></h3>
							<?php if ( ! empty($ilce_adi) || ! empty($semt_adi) ): ?>
								<div class="servis-lokasyon" style="font-size: 13px; color: #6b7280; margin-bottom: 8px;">
									<?php 
									$lokasyon_parts = array();
									if ( ! empty($ilce_adi) ) {
										$lokasyon_parts[] = $ilce_adi;
									}
									if ( ! empty($semt_adi) ) {
										$lokasyon_parts[] = $semt_adi;
									}
									echo esc_html(implode(' - ', $lokasyon_parts));
									?>
								</div>
							<?php endif; ?>
							<?php if ( ! empty($guzergah_isimleri) ): ?>
								<div class="servis-guzergah">
									<?php echo esc_html(implode(' - ', $guzergah_isimleri)); ?>
								</div>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
	</div>
</div>

<!-- Servis Detay Modal -->
<div id="servis-detay-modal" class="servis-modal" style="display:none;">
	<div class="servis-modal-overlay"></div>
	<div class="servis-modal-content">
		<div class="servis-modal-header">
			<button class="servis-modal-close">&times;</button>
		</div>
		<div class="servis-modal-body" id="servis-detay-icerik">
			<!-- AJAX ile yüklenecek -->
		</div>
	</div>
</div>

<!-- Talep Oluştur Modal -->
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
