<?php
if ( ! defined('ABSPATH') ) exit;

// İl/İlçe/Semt bilgileri
require_once SERVIS_YONETIMI_PATH . 'inc/helpers-il.php';
require_once SERVIS_YONETIMI_PATH . 'inc/helpers-ilce.php';
require_once SERVIS_YONETIMI_PATH . 'inc/helpers-semt.php';
$il = $servis->il_id ? il_get_by_id($servis->il_id) : null;
$ilce = $servis->ilce_id ? ilce_get_by_id($servis->ilce_id) : null;
$semt = $servis->semt_id ? semt_get_by_id($servis->semt_id) : null;

// Araç bilgileri
require_once SERVIS_YONETIMI_PATH . 'inc/helpers-arac.php';
require_once SERVIS_YONETIMI_PATH . 'inc/helpers-surucu.php';

// Gidiş/Dönüş araç ve şoför bilgileri
$servis_tipi = $servis->servis_tipi ?? 'gidis';
$gidis_arac_id = isset($servis->gidis_arac_id) && $servis->gidis_arac_id ? $servis->gidis_arac_id : ($servis->arac_id ?? null);
$gidis_surucu_id = isset($servis->gidis_surucu_id) && $servis->gidis_surucu_id ? $servis->gidis_surucu_id : ($servis->surucu_id ?? null);
$donus_arac_id = isset($servis->donus_arac_id) && $servis->donus_arac_id ? $servis->donus_arac_id : null;
$donus_surucu_id = isset($servis->donus_surucu_id) && $servis->donus_surucu_id ? $servis->donus_surucu_id : null;

$gidis_arac = $gidis_arac_id ? arac_get_by_id($gidis_arac_id) : null;
$gidis_surucu = $gidis_surucu_id ? surucu_get_by_id($gidis_surucu_id) : null;
$donus_arac = $donus_arac_id ? arac_get_by_id($donus_arac_id) : null;
$donus_surucu = $donus_surucu_id ? surucu_get_by_id($donus_surucu_id) : null;

// Geriye dönük uyumluluk için
$arac = $gidis_arac;
$surucu = $gidis_surucu;

// Servis görseli
$servis_gorsel = '';
if ( $arac && isset($arac->gorsel) && $arac->gorsel ) {
	$servis_gorsel = wp_get_attachment_image_url($arac->gorsel, 'medium');
}
if ( ! $servis_gorsel ) {
	$default_gorsel = get_option('servis_yonetimi_arac_default_gorsel', 0);
	if ( $default_gorsel ) {
		$servis_gorsel = wp_get_attachment_image_url($default_gorsel, 'medium');
	}
}

// Sürücü görseli
$surucu_gorsel = '';
if ( $surucu && isset($surucu->gorsel) && $surucu->gorsel ) {
	$surucu_gorsel = wp_get_attachment_image_url($surucu->gorsel, 'medium');
}
if ( ! $surucu_gorsel ) {
	$default_gorsel = get_option('servis_yonetimi_surucu_default_gorsel', 0);
	if ( $default_gorsel ) {
		$surucu_gorsel = wp_get_attachment_image_url($default_gorsel, 'medium');
	}
}

// Kapasite bilgisi
$kapasite_text = '';
if ( $arac ) {
	$kapasite_asil = intval($arac->kapasite_asil);
	$kapasite_yedek = intval($arac->kapasite_yedek);
	$kapasite_toplam = $kapasite_asil + $kapasite_yedek;
	
	// Mevcut kapasite durumu
	require_once SERVIS_YONETIMI_PATH . 'inc/helpers-yolcu.php';
	$yolcu_detay = servis_get_yolcu_sayilari_detay($servis->id);
	$gidis_yolcu = $yolcu_detay['gidis']['toplam'];
	$donus_yolcu = $yolcu_detay['donus']['toplam'];
	$maks_yolcu = max($gidis_yolcu, $donus_yolcu);
	
	$kapasite_durum = '';
	if ( $maks_yolcu >= $kapasite_toplam ) {
		$kapasite_durum = ' (Dolu)';
	} elseif ( $maks_yolcu > 0 ) {
		$kapasite_durum = ' (' . $maks_yolcu . '/' . $kapasite_toplam . ')';
	}
	
	$kapasite_text = $kapasite_asil . '+' . $kapasite_yedek . $kapasite_durum;
}

// Güzergah polyline
$guzergah_polyline = $servis->guzergah_polyline;
$guzergah_noktalari = $servis->guzergah_noktalari ? json_decode($servis->guzergah_noktalari, true) : array();

// Talep sayfası URL'i
$talep_sayfasi_id = get_option('servis_yonetimi_page_talep', 0);
$talep_sayfasi_url = $talep_sayfasi_id ? get_permalink($talep_sayfasi_id) . '?servis_id=' . $servis->id : '#';

// Servis listesi sayfası URL'i (geri dönüş için)
$servis_listesi_sayfasi_id = get_option('servis_yonetimi_page_servis_listesi', 0);
$servis_listesi_url = $servis_listesi_sayfasi_id ? get_permalink($servis_listesi_sayfasi_id) : remove_query_arg('servis_id');
?>
<div class="servis-detay-frontend">
	<!-- Üst Butonlar -->
	<div class="servis-detay-header">
		<a href="<?php echo esc_url($servis_listesi_url); ?>" class="servis-geri-buton">
			<span class="servis-geri-ikon">←</span>
			<span class="servis-geri-text"><?php esc_html_e('Servisler', 'servis-yonetimi'); ?></span>
		</a>
		<div id="servis-header-lottie" class="servis-header-lottie"></div>
		<?php 
		$talep_yonetimi_aktif = get_option('servis_yonetimi_talep_yonetimi_aktif', 1);
		if ( $talep_yonetimi_aktif ): ?>
			<button type="button" class="servis-talep-buton" id="talep-olustur-buton-detay">
				<span class="dashicons dashicons-plus-alt"></span>
				<span><?php esc_html_e('Talep Oluştur', 'servis-yonetimi'); ?></span>
			</button>
		<?php endif; ?>
	</div>

	<!-- İki Grid: Sol - Servis Bilgileri, Sağ - Güzergah Haritası -->
	<div class="servis-detay-grid-ust">
		<!-- Sol Grid -->
		<div class="servis-detay-sol">
			<div class="servis-detay-bilgi-item">
				<strong><?php esc_html_e('Servis Adı:', 'servis-yonetimi'); ?></strong>
				<span><?php echo esc_html($servis->servis_no . ' - ' . $servis->hizmet_bolgesi); ?></span>
			</div>
			<div class="servis-detay-bilgi-item">
				<strong><?php esc_html_e('İl - İlçe - Semt:', 'servis-yonetimi'); ?></strong>
				<span>
					<?php 
					$lokasyon_parts = array();
					if ( $il ) $lokasyon_parts[] = $il->adi;
					if ( $ilce ) $lokasyon_parts[] = $ilce->adi;
					if ( $semt ) $lokasyon_parts[] = $semt->adi;
					echo esc_html(implode(' - ', $lokasyon_parts));
					?>
				</span>
			</div>
			<div class="servis-detay-bilgi-item">
				<strong><?php esc_html_e('Hareket Saati:', 'servis-yonetimi'); ?></strong>
				<span><?php echo esc_html(substr($servis->hareket_saati, 0, 5)); ?></span>
			</div>
			<?php if ( $servis->notlar ): ?>
				<div class="servis-detay-bilgi-item">
					<strong><?php esc_html_e('Notlar:', 'servis-yonetimi'); ?></strong>
					<span><?php echo esc_html($servis->notlar); ?></span>
				</div>
			<?php endif; ?>
			
			<?php 
			// Google Maps URL'i oluştur - Güzergah rotasını kullan
			$google_maps_url = '';
			$route_points = array();
			
			// Önce güzergah noktalarını kullan (rota)
			if ( ! empty($guzergah_noktalari) && is_array($guzergah_noktalari) && count($guzergah_noktalari) >= 2 ) {
				$route_points = $guzergah_noktalari;
			}
			// Güzergah noktaları yoksa durakları kullan
			elseif ( ! empty($duraklar) && count($duraklar) >= 2 ) {
				// Durakları nokta_no'ya göre sırala
				$sorted_duraklar = $duraklar;
				usort($sorted_duraklar, function($a, $b) {
					$a_no = isset($a->nokta_no) ? intval($a->nokta_no) : 0;
					$b_no = isset($b->nokta_no) ? intval($b->nokta_no) : 0;
					return $a_no - $b_no;
				});
				
				// Durakları route_points'e çevir
				foreach ( $sorted_duraklar as $durak ) {
					if ( isset($durak->lat) && isset($durak->lng) ) {
						$route_points[] = array(
							'lat' => floatval($durak->lat),
							'lng' => floatval($durak->lng)
						);
					}
				}
			}
			
			// Route points varsa Google Maps URL'i oluştur
			if ( ! empty($route_points) && count($route_points) >= 2 ) {
				// İlk ve son noktaları al
				$origin = $route_points[0];
				$destination = $route_points[count($route_points) - 1];
				
				// Google Maps Directions API'de waypoint limiti 25, bu yüzden çok fazla nokta varsa örnekleme yap
				$waypoints = array();
				$max_waypoints = 23; // 25 limit - origin ve destination
				
				if ( count($route_points) > 2 ) {
					// Ara noktaları waypoint olarak ekle
					$middle_points = array_slice($route_points, 1, -1);
					
					if ( count($middle_points) <= $max_waypoints ) {
						// Tüm noktaları ekle
						foreach ( $middle_points as $point ) {
							$waypoints[] = $point['lat'] . ',' . $point['lng'];
						}
					} else {
						// Çok fazla nokta varsa eşit aralıklarla örnekleme yap
						$step = count($middle_points) / $max_waypoints;
						for ( $i = 0; $i < $max_waypoints; $i++ ) {
							$index = round($i * $step);
							if ( $index < count($middle_points) ) {
								$point = $middle_points[$index];
								$waypoints[] = $point['lat'] . ',' . $point['lng'];
							}
						}
					}
				}
				
				// Google Maps Directions URL oluştur
				$origin_coords = $origin['lat'] . ',' . $origin['lng'];
				$destination_coords = $destination['lat'] . ',' . $destination['lng'];
				
				$url_params = array(
					'api' => '1',
					'origin' => $origin_coords,
					'destination' => $destination_coords,
					'travelmode' => 'driving',
					'language' => 'tr'
				);
				
				if ( ! empty($waypoints) ) {
					$url_params['waypoints'] = implode('|', $waypoints);
				}
				
				$google_maps_url = 'https://www.google.com/maps/dir/?' . http_build_query($url_params);
			}
			?>
			
			<?php if ( ! empty($google_maps_url) ): ?>
				<div class="servis-detay-bilgi-item" style="margin-top: 15px;">
					<a href="<?php echo esc_url($google_maps_url); ?>" target="_blank" rel="noopener noreferrer" class="servis-google-maps-buton">
						<span class="servis-google-maps-icon">🗺️</span>
						<?php esc_html_e('Güzergahı Google Harita\'da Görüntüle', 'servis-yonetimi'); ?>
					</a>
				</div>
			<?php endif; ?>
		</div>

		<!-- Sağ Grid - Güzergah Haritası -->
		<div class="servis-detay-sag">
			<div id="servis-detay-harita" style="width: 100%; height: 300px; border-radius: 8px; overflow: hidden;"></div>
			
			<!-- Duraklar -->
			<?php if ( ! empty($duraklar) ): ?>
				<div class="servis-duraklar-yatay">
					<div class="durak-cizgi-ust"></div>
					<?php foreach ( $duraklar as $index => $durak ): ?>
						<div class="durak-item-yatay" data-lat="<?php echo esc_attr($durak->lat); ?>" data-lng="<?php echo esc_attr($durak->lng); ?>">
							<div class="durak-nokta-wrapper">
								<div class="durak-nokta" title="<?php echo esc_attr($durak->durak_adi); ?>"></div>
								<div class="durak-adi-rotated"><?php echo esc_html($durak->durak_adi); ?></div>
								<?php if ( $durak->tahmini_saat_gidis ): ?>
									<div class="durak-saat"><?php echo esc_html($durak->tahmini_saat_gidis); ?></div>
								<?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<!-- Alt İki Grid: Sol - Sürücü ve Araç, Sağ - Değerlendirme -->
	<?php 
	$degerlendirme_aktif = get_option('servis_yonetimi_degerlendirme_aktif', 0);
	$grid_alt_class = $degerlendirme_aktif ? '' : 'degerlendirme-kapali';
	
	// Görselleri hazırla
	$gidis_arac_gorsel = '';
	if ( $gidis_arac && isset($gidis_arac->gorsel) && $gidis_arac->gorsel ) {
		$gidis_arac_gorsel = wp_get_attachment_image_url($gidis_arac->gorsel, 'medium');
	}
	if ( ! $gidis_arac_gorsel ) {
		$default_gorsel = get_option('servis_yonetimi_arac_default_gorsel', 0);
		if ( $default_gorsel ) {
			$gidis_arac_gorsel = wp_get_attachment_image_url($default_gorsel, 'medium');
		}
	}
	
	$gidis_surucu_gorsel = '';
	if ( $gidis_surucu && isset($gidis_surucu->gorsel) && $gidis_surucu->gorsel ) {
		$gidis_surucu_gorsel = wp_get_attachment_image_url($gidis_surucu->gorsel, 'medium');
	}
	if ( ! $gidis_surucu_gorsel ) {
		$default_gorsel = get_option('servis_yonetimi_surucu_default_gorsel', 0);
		if ( $default_gorsel ) {
			$gidis_surucu_gorsel = wp_get_attachment_image_url($default_gorsel, 'medium');
		}
	}
	
	$donus_arac_gorsel = '';
	if ( $donus_arac && isset($donus_arac->gorsel) && $donus_arac->gorsel ) {
		$donus_arac_gorsel = wp_get_attachment_image_url($donus_arac->gorsel, 'medium');
	}
	if ( ! $donus_arac_gorsel ) {
		$default_gorsel = get_option('servis_yonetimi_arac_default_gorsel', 0);
		if ( $default_gorsel ) {
			$donus_arac_gorsel = wp_get_attachment_image_url($default_gorsel, 'medium');
		}
	}
	
	$donus_surucu_gorsel = '';
	if ( $donus_surucu && isset($donus_surucu->gorsel) && $donus_surucu->gorsel ) {
		$donus_surucu_gorsel = wp_get_attachment_image_url($donus_surucu->gorsel, 'medium');
	}
	if ( ! $donus_surucu_gorsel ) {
		$default_gorsel = get_option('servis_yonetimi_surucu_default_gorsel', 0);
		if ( $default_gorsel ) {
			$donus_surucu_gorsel = wp_get_attachment_image_url($default_gorsel, 'medium');
		}
	}
	
	// Gidiş ve dönüş aynı mı kontrol et
	$gidis_donus_ayni = false;
	if ( $gidis_arac_id && $donus_arac_id && $gidis_arac_id == $donus_arac_id && 
		 $gidis_surucu_id && $donus_surucu_id && $gidis_surucu_id == $donus_surucu_id ) {
		$gidis_donus_ayni = true;
	}
	
	// Kapasite bilgisi (gidiş için)
	$kapasite_text = '';
	if ( $gidis_arac ) {
		$kapasite_asil = intval($gidis_arac->kapasite_asil);
		$kapasite_yedek = intval($gidis_arac->kapasite_yedek);
		$kapasite_toplam = $kapasite_asil + $kapasite_yedek;
		
		require_once SERVIS_YONETIMI_PATH . 'inc/helpers-yolcu.php';
		$yolcu_detay = servis_get_yolcu_sayilari_detay($servis->id);
		$gidis_yolcu = $yolcu_detay['gidis']['toplam'];
		$donus_yolcu = $yolcu_detay['donus']['toplam'];
		$maks_yolcu = max($gidis_yolcu, $donus_yolcu);
		
		$kapasite_durum = '';
		if ( $maks_yolcu >= $kapasite_toplam ) {
			$kapasite_durum = ' (Dolu)';
		} elseif ( $maks_yolcu > 0 ) {
			$kapasite_durum = ' (' . $maks_yolcu . '/' . $kapasite_toplam . ')';
		}
		
		$kapasite_text = $kapasite_asil . '+' . $kapasite_yedek . $kapasite_durum;
	}
	
	// Kapasite bilgisi (dönüş için)
	$donus_kapasite_text = '';
	if ( $donus_arac ) {
		$donus_kapasite_asil = intval($donus_arac->kapasite_asil);
		$donus_kapasite_yedek = intval($donus_arac->kapasite_yedek);
		$donus_kapasite_toplam = $donus_kapasite_asil + $donus_kapasite_yedek;
		
		require_once SERVIS_YONETIMI_PATH . 'inc/helpers-yolcu.php';
		$yolcu_detay = servis_get_yolcu_sayilari_detay($servis->id);
		$donus_yolcu = $yolcu_detay['donus']['toplam'];
		
		$donus_kapasite_durum = '';
		if ( $donus_yolcu >= $donus_kapasite_toplam ) {
			$donus_kapasite_durum = ' (Dolu)';
		} elseif ( $donus_yolcu > 0 ) {
			$donus_kapasite_durum = ' (' . $donus_yolcu . '/' . $donus_kapasite_toplam . ')';
		}
		
		$donus_kapasite_text = $donus_kapasite_asil . '+' . $donus_kapasite_yedek . $donus_kapasite_durum;
	}
	?>
	<div class="servis-detay-grid-alt <?php echo esc_attr($grid_alt_class); ?>">
		<?php if ( $degerlendirme_aktif ): ?>
		<!-- Sol Grid -->
		<div class="servis-detay-sol-alt">
			<?php if ( $servis_tipi === 'gidis' || $servis_tipi === 'cift' || $gidis_donus_ayni ): ?>
			<!-- Gidiş Sürücü Bölümü (veya Gidiş-Dönüş Aynı) -->
			<div class="servis-detay-bolum servis-detay-bolum-yatay">
				<?php if ( $gidis_surucu_gorsel ): ?>
					<div class="servis-gorsel-kucuk">
						<img src="<?php echo esc_url($gidis_surucu_gorsel); ?>" alt="<?php esc_attr_e('Gidiş Sürücü', 'servis-yonetimi'); ?>">
					</div>
				<?php endif; ?>
				<div class="servis-detay-bilgi-yatay">
					<h4 style="margin: 0 0 10px 0; color: var(--servis-primary); font-weight: 600;">
						<?php 
						if ( $gidis_donus_ayni ) {
							esc_html_e('Sürücü', 'servis-yonetimi');
						} else {
							esc_html_e('Gidiş Sürücü', 'servis-yonetimi');
						}
						?>
					</h4>
					<?php if ( $gidis_surucu ): ?>
						<div class="servis-detay-bilgi-item">
							<strong><?php esc_html_e('Sürücü Adı:', 'servis-yonetimi'); ?></strong>
							<span><?php echo esc_html($gidis_surucu->adi); ?></span>
						</div>
						<?php if ( isset($gidis_surucu->telefon) && $gidis_surucu->telefon ): ?>
							<div class="servis-detay-bilgi-item">
								<strong><?php esc_html_e('Cep Telefonu:', 'servis-yonetimi'); ?></strong>
								<span><?php echo esc_html($gidis_surucu->telefon); ?></span>
							</div>
						<?php endif; ?>
					<?php else: ?>
						<div class="servis-detay-bilgi-item">
							<span><?php esc_html_e('Gidiş sürücü bilgisi bulunamadı.', 'servis-yonetimi'); ?></span>
						</div>
					<?php endif; ?>
				</div>
			</div>

			<!-- Gidiş Araç Bölümü -->
			<div class="servis-detay-bolum servis-detay-bolum-yatay">
				<?php if ( $gidis_arac_gorsel ): ?>
					<div class="servis-gorsel-kucuk">
						<img src="<?php echo esc_url($gidis_arac_gorsel); ?>" alt="<?php esc_attr_e('Gidiş Araç', 'servis-yonetimi'); ?>">
					</div>
				<?php endif; ?>
				<?php if ( $gidis_arac ): ?>
					<div class="servis-detay-bilgi-yatay">
						<h4 style="margin: 0 0 10px 0; color: var(--servis-primary); font-weight: 600;">
							<?php 
							if ( $gidis_donus_ayni ) {
								esc_html_e('Araç', 'servis-yonetimi');
							} else {
								esc_html_e('Gidiş Araç', 'servis-yonetimi');
							}
							?>
						</h4>
						<div class="servis-detay-bilgi-grid">
							<div class="servis-detay-bilgi-item">
								<strong><?php esc_html_e('Araç Plakası:', 'servis-yonetimi'); ?></strong>
								<span><?php echo esc_html($gidis_arac->plaka); ?></span>
							</div>
							<div class="servis-detay-bilgi-item">
								<strong><?php esc_html_e('Araç Marka - Model:', 'servis-yonetimi'); ?></strong>
								<span><?php echo esc_html(ucwords(strtolower($gidis_arac->marka)) . ' - ' . ucwords(strtolower($gidis_arac->model))); ?></span>
							</div>
						</div>
						<div class="servis-detay-bilgi-grid">
							<div class="servis-detay-bilgi-item">
								<strong><?php esc_html_e('Araç Yılı:', 'servis-yonetimi'); ?></strong>
								<span><?php echo esc_html($gidis_arac->yil); ?></span>
							</div>
							<div class="servis-detay-bilgi-item">
								<strong><?php esc_html_e('Araç Kapasite:', 'servis-yonetimi'); ?></strong>
								<span><?php echo esc_html($kapasite_text); ?></span>
							</div>
						</div>
					</div>
				<?php else: ?>
					<p><?php esc_html_e('Gidiş araç bilgisi bulunamadı.', 'servis-yonetimi'); ?></p>
				<?php endif; ?>
			</div>
			<?php endif; ?>
			
			<?php if ( ($servis_tipi === 'donus' || $servis_tipi === 'cift') && ($donus_arac || $donus_surucu) && ! $gidis_donus_ayni ): ?>
			<!-- Dönüş Sürücü Bölümü -->
			<div class="servis-detay-bolum servis-detay-bolum-yatay">
				<?php if ( $donus_surucu_gorsel ): ?>
					<div class="servis-gorsel-kucuk">
						<img src="<?php echo esc_url($donus_surucu_gorsel); ?>" alt="<?php esc_attr_e('Dönüş Sürücü', 'servis-yonetimi'); ?>">
					</div>
				<?php endif; ?>
				<div class="servis-detay-bilgi-yatay">
					<h4 style="margin: 0 0 10px 0; color: var(--servis-primary); font-weight: 600;"><?php esc_html_e('Dönüş Sürücü', 'servis-yonetimi'); ?></h4>
					<?php if ( $donus_surucu ): ?>
						<div class="servis-detay-bilgi-item">
							<strong><?php esc_html_e('Sürücü Adı:', 'servis-yonetimi'); ?></strong>
							<span><?php echo esc_html($donus_surucu->adi); ?></span>
						</div>
						<?php if ( isset($donus_surucu->telefon) && $donus_surucu->telefon ): ?>
							<div class="servis-detay-bilgi-item">
								<strong><?php esc_html_e('Cep Telefonu:', 'servis-yonetimi'); ?></strong>
								<span><?php echo esc_html($donus_surucu->telefon); ?></span>
							</div>
						<?php endif; ?>
					<?php else: ?>
						<div class="servis-detay-bilgi-item">
							<span><?php esc_html_e('Dönüş sürücü bilgisi bulunamadı.', 'servis-yonetimi'); ?></span>
						</div>
					<?php endif; ?>
				</div>
			</div>

			<!-- Dönüş Araç Bölümü -->
			<div class="servis-detay-bolum servis-detay-bolum-yatay">
				<?php if ( $donus_arac_gorsel ): ?>
					<div class="servis-gorsel-kucuk">
						<img src="<?php echo esc_url($donus_arac_gorsel); ?>" alt="<?php esc_attr_e('Dönüş Araç', 'servis-yonetimi'); ?>">
					</div>
				<?php endif; ?>
				<?php if ( $donus_arac ): ?>
					<div class="servis-detay-bilgi-yatay">
						<h4 style="margin: 0 0 10px 0; color: var(--servis-primary); font-weight: 600;"><?php esc_html_e('Dönüş Araç', 'servis-yonetimi'); ?></h4>
						<div class="servis-detay-bilgi-grid">
							<div class="servis-detay-bilgi-item">
								<strong><?php esc_html_e('Araç Plakası:', 'servis-yonetimi'); ?></strong>
								<span><?php echo esc_html($donus_arac->plaka); ?></span>
							</div>
							<div class="servis-detay-bilgi-item">
								<strong><?php esc_html_e('Araç Marka - Model:', 'servis-yonetimi'); ?></strong>
								<span><?php echo esc_html(ucwords(strtolower($donus_arac->marka)) . ' - ' . ucwords(strtolower($donus_arac->model))); ?></span>
							</div>
						</div>
						<div class="servis-detay-bilgi-grid">
							<div class="servis-detay-bilgi-item">
								<strong><?php esc_html_e('Araç Yılı:', 'servis-yonetimi'); ?></strong>
								<span><?php echo esc_html($donus_arac->yil); ?></span>
							</div>
							<div class="servis-detay-bilgi-item">
								<strong><?php esc_html_e('Araç Kapasite:', 'servis-yonetimi'); ?></strong>
								<span><?php echo esc_html($donus_kapasite_text); ?></span>
							</div>
						</div>
					</div>
				<?php else: ?>
					<p><?php esc_html_e('Dönüş araç bilgisi bulunamadı.', 'servis-yonetimi'); ?></p>
				<?php endif; ?>
			</div>
			<?php endif; ?>
		</div>
		<?php else: ?>
		<!-- Değerlendirme kapalıyken yan yana iki grid -->
		<div class="servis-detay-sol-alt">
			<!-- Sürücü Bölümü -->
			<div class="servis-detay-bolum servis-detay-bolum-yatay">
				<?php if ( $surucu_gorsel ): ?>
					<div class="servis-gorsel-kucuk">
						<img src="<?php echo esc_url($surucu_gorsel); ?>" alt="<?php esc_attr_e('Sürücü', 'servis-yonetimi'); ?>">
					</div>
				<?php endif; ?>
				<div class="servis-detay-bilgi-yatay">
					<?php if ( $surucu ): ?>
						<div class="servis-detay-bilgi-item">
							<strong><?php esc_html_e('Sürücü Adı:', 'servis-yonetimi'); ?></strong>
							<span><?php echo esc_html($surucu->adi); ?></span>
						</div>
						<?php if ( isset($surucu->telefon) && $surucu->telefon ): ?>
							<div class="servis-detay-bilgi-item">
								<strong><?php esc_html_e('Cep Telefonu:', 'servis-yonetimi'); ?></strong>
								<span><?php echo esc_html($surucu->telefon); ?></span>
							</div>
						<?php endif; ?>
					<?php else: ?>
						<div class="servis-detay-bilgi-item">
							<span><?php esc_html_e('Sürücü bilgisi bulunamadı.', 'servis-yonetimi'); ?></span>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<div class="servis-detay-sag-alt">
			<!-- Araç Bölümü -->
			<div class="servis-detay-bolum servis-detay-bolum-yatay">
				<?php if ( $servis_gorsel ): ?>
					<div class="servis-gorsel-kucuk">
						<img src="<?php echo esc_url($servis_gorsel); ?>" alt="<?php esc_attr_e('Araç', 'servis-yonetimi'); ?>">
					</div>
				<?php endif; ?>
				<?php if ( $arac ): ?>
					<div class="servis-detay-bilgi-yatay">
						<div class="servis-detay-bilgi-grid">
							<div class="servis-detay-bilgi-item">
								<strong><?php esc_html_e('Araç Plakası:', 'servis-yonetimi'); ?></strong>
								<span><?php echo esc_html($arac->plaka); ?></span>
							</div>
							<div class="servis-detay-bilgi-item">
								<strong><?php esc_html_e('Araç Marka - Model:', 'servis-yonetimi'); ?></strong>
								<span><?php echo esc_html(ucwords(strtolower($arac->marka)) . ' - ' . ucwords(strtolower($arac->model))); ?></span>
							</div>
						</div>
						<div class="servis-detay-bilgi-grid">
							<div class="servis-detay-bilgi-item">
								<strong><?php esc_html_e('Araç Yılı:', 'servis-yonetimi'); ?></strong>
								<span><?php echo esc_html($arac->yil); ?></span>
							</div>
							<div class="servis-detay-bilgi-item">
								<strong><?php esc_html_e('Araç Kapasite:', 'servis-yonetimi'); ?></strong>
								<span><?php echo esc_html($kapasite_text); ?></span>
							</div>
						</div>
					</div>
				<?php else: ?>
					<p><?php esc_html_e('Araç bilgisi bulunamadı.', 'servis-yonetimi'); ?></p>
				<?php endif; ?>
			</div>
		</div>
		<?php endif; ?>

		<!-- Sağ Grid - Değerlendirme -->
		<?php if ( $degerlendirme_aktif ): 
			global $wpdb;
			$table_kriterler = $wpdb->prefix . 'servis_degerlendirme_kriterleri';
			$kriterler = $wpdb->get_results("SELECT * FROM {$table_kriterler} WHERE durum = 'aktif' ORDER BY sira ASC, id ASC");
			
			$degerlendirme_gorusler = get_option('servis_yonetimi_degerlendirme_gorusler', 1);
			$degerlendirme_giris_gereksinimi = get_option('servis_yonetimi_degerlendirme_giris_gereksinimi', 'herkes');
			$degerlendirme_bucuklu_oylama = get_option('servis_yonetimi_degerlendirme_bucuklu_oylama', 0);
			$degerlendirme_sadece_atanan = get_option('servis_yonetimi_degerlendirme_sadece_atanan', 0);
			
			$user_id = get_current_user_id();
			$kullanici_atanmis = false;
			$kullanici_aylik_degerlendirme_yapti = false;
			$oylama_ayi = date('Y-m');
			
			if ( $user_id > 0 ) {
				$kullanici_atanmis = servis_kullanici_atanmis_mi($user_id, $servis->id);
				$kullanici_aylik_degerlendirme_yapti = servis_kullanici_aylik_degerlendirme_yapti_mi($user_id, $servis->id, $oylama_ayi);
			}
			
			$degerlendirme_yapabilir = false;
			
			// "Oylama Sadece Atanan Kullanıcıya Ait" ayarı aktifse
			if ( $degerlendirme_sadece_atanan ) {
				// Sadece giriş yapmış ve servis yolcu listesinde kayıtlı kullanıcılar formu görebilir
				if ( $user_id > 0 ) {
					// Giriş yapmış kullanıcı için servis_kullanicilar tablosunda kayıt kontrolü
					global $wpdb;
					$table_kullanicilar = $wpdb->prefix . 'servis_kullanicilar';
					$kullanici_kaydi = $wpdb->get_row($wpdb->prepare(
						"SELECT * FROM {$table_kullanicilar} 
						 WHERE user_id = %d 
						 AND (gidis_servis_id = %d OR donus_servis_id = %d)
						 AND talep_durumu = 'onaylandi'
						 AND kayit_tipi = 'surekli'
						 LIMIT 1",
						$user_id,
						$servis->id,
						$servis->id
					));
					
					if ( $kullanici_kaydi ) {
						// WordPress kullanıcı e-postası ile yolcu listesindeki e-posta eşleşiyor mu kontrolü
						$user_data = get_userdata($user_id);
						$user_email_from_wp = $user_data ? $user_data->user_email : '';
						
						if ( ! empty($kullanici_kaydi->kullanici_email) && ! empty($user_email_from_wp) ) {
							if ( strtolower(trim($kullanici_kaydi->kullanici_email)) === strtolower(trim($user_email_from_wp)) ) {
								$degerlendirme_yapabilir = true;
								$kullanici_atanmis = true; // Atanmış olarak işaretle
							} else {
								// E-posta eşleşmiyor - form gösterilmez
								$degerlendirme_yapabilir = false;
								$kullanici_atanmis = false;
							}
						} else {
							// E-posta bilgisi eksik - form gösterilmez
							$degerlendirme_yapabilir = false;
							$kullanici_atanmis = false;
						}
					}
				}
				// Misafir kullanıcılar için form gösterilmez (e-posta alanı olmadığı için kontrol edilemez)
			} else {
				// Normal mantık
				if ( $degerlendirme_giris_gereksinimi === 'herkes' ) {
					$degerlendirme_yapabilir = true;
				} elseif ( $degerlendirme_giris_gereksinimi === 'uye' && $user_id > 0 ) {
					$degerlendirme_yapabilir = true;
					// Sadece üye girişi gerektiğinde atanma kontrolü yap
					if ( $degerlendirme_yapabilir && ! $kullanici_atanmis ) {
						$degerlendirme_yapabilir = false;
					}
				}
			}
			
			$ortalama_puan = servis_degerlendirme_ortalama($servis->id);
		?>
		<style>
		@keyframes spin {
			from { transform: rotate(0deg); }
			to { transform: rotate(360deg); }
		}
		.degerlendirme-form-container {
			position: relative;
		}
		</style>
		
		<div class="servis-detay-sag-alt">
			<div class="servis-degerlendirme-alani">
				<h3 style="margin: 0 0 15px 0; color: #374151; font-size: 18px; font-weight: 600;"><?php esc_html_e('Servis Değerlendirmesi', 'servis-yonetimi'); ?></h3>
				
				<?php if ( $ortalama_puan > 0 ): ?>
					<div class="degerlendirme-ortalama" style="margin-bottom: 20px; padding: 15px; background: #f9fafb; border-radius: 6px; border: 1px solid #e3e7f4;">
						<div style="display: flex; align-items: center; gap: 10px;">
							<span style="font-size: 24px; font-weight: 600; color: var(--servis-primary);"><?php echo esc_html(number_format($ortalama_puan, 1)); ?></span>
							<div class="yildiz-gosterim" data-puan="<?php echo esc_attr($ortalama_puan); ?>" style="display: inline-flex; gap: 2px;">
								<?php
								$tam_yildiz = floor($ortalama_puan);
								$yarim_yildiz = ($ortalama_puan - $tam_yildiz) >= 0.5 ? 1 : 0;
								$bos_yildiz = 5 - $tam_yildiz - $yarim_yildiz;
								
								for ( $i = 0; $i < $tam_yildiz; $i++ ) {
									echo '<span class="yildiz yildiz-dolu">★</span>';
								}
								if ( $yarim_yildiz ) {
									echo '<span class="yildiz yildiz-yarim">★</span>';
								}
								for ( $i = 0; $i < $bos_yildiz; $i++ ) {
									echo '<span class="yildiz yildiz-bos">☆</span>';
								}
								?>
							</div>
							<span style="color: #6b7280; font-size: 14px;"><?php esc_html_e('Ortalama', 'servis-yonetimi'); ?></span>
						</div>
					</div>
				<?php endif; ?>
				
				<?php 
				// Eğer değerlendirme az önce kaydedildiyse, mesajı gösterme (sadece frontend sayfalarında)
				$degerlendirme_az_once_kaydedildi = false;
				if ( ! is_admin() && isset($_GET['degerlendirme_kaydedildi']) && $_GET['degerlendirme_kaydedildi'] == '1' ) {
					$degerlendirme_az_once_kaydedildi = true;
				}
				?>
				
				<?php if ( $degerlendirme_az_once_kaydedildi ): ?>
					<div class="degerlendirme-basarili-mesaj" style="padding: 15px; background: #d1fae5; border: 1px solid #10b981; border-radius: 6px; color: #065f46; margin-bottom: 20px;">
						<p style="margin: 0; font-weight: 600;"><?php esc_html_e('✓ Değerlendirmeniz başarıyla kaydedildi. Teşekkür ederiz!', 'servis-yonetimi'); ?></p>
					</div>
				<?php endif; ?>
				
				<?php if ( $degerlendirme_yapabilir && ! $kullanici_aylik_degerlendirme_yapti && ( ! empty($kriterler) || $degerlendirme_gorusler ) && ! $degerlendirme_az_once_kaydedildi ): ?>
					<div class="degerlendirme-form-container">
						<form id="servis-degerlendirme-form" class="servis-degerlendirme-form">
							<input type="hidden" name="servis_id" value="<?php echo esc_attr($servis->id); ?>">
							<input type="hidden" name="action" value="servis_frontend_degerlendirme_kaydet">
							<input type="hidden" name="nonce" value="<?php echo wp_create_nonce('servis_degerlendirme_kaydet'); ?>">
							
							<?php if ( ! empty($kriterler) ): ?>
								<?php foreach ( $kriterler as $kriter ): ?>
									<div class="degerlendirme-kriter-item" style="margin-bottom: 15px; display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
										<label style="flex: 1; min-width: 150px; font-weight: 600; color: #374151; margin: 0;">
											<?php echo esc_html($kriter->kriter_adi); ?>
											<?php if ( $kriter->aciklama ): ?>
												<span style="display: block; font-weight: normal; color: #6b7280; font-size: 12px; margin-top: 2px;"><?php echo esc_html($kriter->aciklama); ?></span>
											<?php endif; ?>
										</label>
										<div class="yildiz-rating" data-kriter-id="<?php echo esc_attr($kriter->id); ?>">
											<input type="hidden" name="kriter_puan[<?php echo esc_attr($kriter->id); ?>]" class="kriter-puan-input" value="0">
											<div class="yildizlar">
												<?php for ( $i = 1; $i <= 5; $i++ ): ?>
													<span class="yildiz" data-puan="<?php echo esc_attr($i); ?>" data-yarim="<?php echo esc_attr($i - 0.5); ?>">
														<span class="yildiz-ikon bos">★</span>
													</span>
												<?php endfor; ?>
											</div>
											<span class="puan-gosterim">0.0</span>
										</div>
									</div>
								<?php endforeach; ?>
							<?php endif; ?>
							
							<?php if ( $degerlendirme_gorusler ): ?>
								<div class="degerlendirme-yorum" style="margin-bottom: 20px; <?php echo empty($kriterler) ? 'margin-top: 0;' : ''; ?>">
									<label for="degerlendirme-yorum" style="display: block; margin-bottom: 8px; font-weight: 600; color: #374151;">
										<?php esc_html_e('Görüşünüz', 'servis-yonetimi'); ?>
										<?php if ( ! empty($kriterler) ): ?>
											<span style="font-weight: normal; color: #6b7280; font-size: 13px;"> (<?php esc_html_e('İsteğe Bağlı', 'servis-yonetimi'); ?>)</span>
										<?php else: ?>
											<span style="font-weight: normal; color: #6b7280; font-size: 13px;"> *</span>
										<?php endif; ?>
									</label>
									<textarea id="degerlendirme-yorum" name="yorum" rows="4" <?php echo empty($kriterler) ? 'required' : ''; ?> style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 4px; box-sizing: border-box; resize: vertical; font-family: inherit;"></textarea>
								</div>
							<?php endif; ?>
							
							<button type="submit" class="servis-buton servis-buton-primary" style="width: 100%; padding: 12px; font-size: 16px;">
								<?php esc_html_e('Değerlendirmeyi Gönder', 'servis-yonetimi'); ?>
							</button>
						</form>
					</div>
				<?php elseif ( $kullanici_aylik_degerlendirme_yapti && ! $degerlendirme_az_once_kaydedildi ): ?>
					<div class="degerlendirme-bilgi" style="padding: 15px; background: #fef3c7; border: 1px solid #fbbf24; border-radius: 6px; color: #92400e;">
						<p style="margin: 0;"><?php esc_html_e('Bu ay için değerlendirme yaptınız. Bir sonraki ay tekrar değerlendirme yapabilirsiniz.', 'servis-yonetimi'); ?></p>
					</div>
				<?php elseif ( $degerlendirme_sadece_atanan && $user_id === 0 ): ?>
					<div class="degerlendirme-bilgi" style="padding: 15px; background: #fee2e2; border: 1px solid #f87171; border-radius: 6px; color: #991b1b;">
						<p style="margin: 0;"><?php esc_html_e('Değerlendirme yapmak için giriş yapmanız ve servis yolcu listesinde kayıtlı olmanız gerekmektedir.', 'servis-yonetimi'); ?></p>
					</div>
				<?php elseif ( $degerlendirme_sadece_atanan && $user_id > 0 && ! $kullanici_atanmis ): 
					// E-posta eşleşme kontrolü için detaylı mesaj
					global $wpdb;
					$table_kullanicilar = $wpdb->prefix . 'servis_kullanicilar';
					$kullanici_kaydi = $wpdb->get_row($wpdb->prepare(
						"SELECT * FROM {$table_kullanicilar} 
						 WHERE user_id = %d 
						 AND (gidis_servis_id = %d OR donus_servis_id = %d)
						 AND talep_durumu = 'onaylandi'
						 AND kayit_tipi = 'surekli'
						 LIMIT 1",
						$user_id,
						$servis->id,
						$servis->id
					));
					
					$user_data = get_userdata($user_id);
					$user_email_from_wp = $user_data ? $user_data->user_email : '';
					$email_eslesmiyor = false;
					
					if ( $kullanici_kaydi && ! empty($kullanici_kaydi->kullanici_email) && ! empty($user_email_from_wp) ) {
						if ( strtolower(trim($kullanici_kaydi->kullanici_email)) !== strtolower(trim($user_email_from_wp)) ) {
							$email_eslesmiyor = true;
						}
					}
				?>
					<div class="degerlendirme-bilgi" style="padding: 15px; background: #fee2e2; border: 1px solid #f87171; border-radius: 6px; color: #991b1b;">
						<?php if ( $email_eslesmiyor ): ?>
							<p style="margin: 0;"><?php esc_html_e('Kayıtlı e-posta adresiniz bu servisin yolcu listesindeki e-posta ile eşleşmiyor. Lütfen yöneticinizle iletişime geçin.', 'servis-yonetimi'); ?></p>
						<?php else: ?>
							<p style="margin: 0;"><?php esc_html_e('Bu servise atanmış değilsiniz. Sadece servis yolcu listesinde kayıtlı kullanıcılar değerlendirme yapabilir.', 'servis-yonetimi'); ?></p>
						<?php endif; ?>
					</div>
				<?php elseif ( $degerlendirme_giris_gereksinimi === 'uye' && ! $kullanici_atanmis && $user_id > 0 ): ?>
					<div class="degerlendirme-bilgi" style="padding: 15px; background: #fee2e2; border: 1px solid #f87171; border-radius: 6px; color: #991b1b;">
						<p style="margin: 0;"><?php esc_html_e('Bu servise atanmış değilsiniz. Sadece atandığınız servisleri değerlendirebilirsiniz.', 'servis-yonetimi'); ?></p>
					</div>
				<?php elseif ( $degerlendirme_giris_gereksinimi === 'uye' && $user_id === 0 ): ?>
					<div class="degerlendirme-bilgi" style="padding: 15px; background: #dbeafe; border: 1px solid #60a5fa; border-radius: 6px; color: #1e40af;">
						<p style="margin: 0;"><?php esc_html_e('Değerlendirme yapmak için giriş yapmanız gerekmektedir.', 'servis-yonetimi'); ?></p>
					</div>
				<?php elseif ( empty($kriterler) ): ?>
					<div class="degerlendirme-bilgi" style="padding: 15px; background: #f3f4f6; border: 1px solid #d1d5db; border-radius: 6px; color: #374151;">
						<p style="margin: 0;"><?php esc_html_e('Değerlendirme kriterleri henüz ayarlanmamış.', 'servis-yonetimi'); ?></p>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<?php endif; ?>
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

<script>
jQuery(document).ready(function($) {
	// Buçuklu oylama ayarı
	var bucukluOylamaAktif = <?php echo $degerlendirme_bucuklu_oylama ? 'true' : 'false'; ?>;
	
	// Değerlendirme Yıldız Sistemi - Klasik
	$(document).on('click', '.yildiz', function(e) {
		var $yildiz = $(this);
		var $rating = $yildiz.closest('.yildiz-rating');
		var $input = $rating.find('.kriter-puan-input');
		var $gosterim = $rating.find('.puan-gosterim');
		var mevcutPuan = parseFloat($input.val()) || 0;
		
		var puan = parseFloat($yildiz.data('puan'));
		if (bucukluOylamaAktif) {
			// Buçuklu oylama: Yıldızın sol yarısına tıklanırsa yarım, sağ yarısına tıklanırsa tam
			var offsetX = e.offsetX || (e.pageX - $yildiz.offset().left);
			var width = $yildiz.width();
			if (offsetX < width / 2) {
				puan = parseFloat($yildiz.data('yarim'));
			}
		}
		
		// Aynı puana tekrar tıklanırsa sıfırla
		if (Math.abs(mevcutPuan - puan) < 0.01) {
			puan = 0;
		}
		
		updateYildizlar($rating, puan);
		$input.val(puan);
		$gosterim.text(puan > 0 ? puan.toFixed(1) : '0.0');
	});
	
	// Yıldız üzerine gelince hover efekti
	$(document).on('mouseenter', '.yildiz', function(e) {
		var $yildiz = $(this);
		var $rating = $yildiz.closest('.yildiz-rating');
		var puan = parseFloat($yildiz.data('puan'));
		
		if (bucukluOylamaAktif) {
			var offsetX = e.offsetX || (e.pageX - $yildiz.offset().left);
			var width = $yildiz.width();
			if (offsetX < width / 2) {
				puan = parseFloat($yildiz.data('yarim'));
			}
		}
		
		updateYildizlar($rating, puan, true);
	});
	
	// Yıldız alanından çıkınca mevcut değeri göster
	$(document).on('mouseleave', '.yildiz-rating', function(e) {
		var $rating = $(this);
		var mevcutPuan = parseFloat($rating.find('.kriter-puan-input').val()) || 0;
		updateYildizlar($rating, mevcutPuan, false);
	});
	
	function updateYildizlar($rating, puan, isHover) {
		isHover = isHover || false;
		$rating.find('.yildiz').each(function() {
			var $yildiz = $(this);
			var yildizPuan = parseFloat($yildiz.data('puan'));
			var yildizYarim = parseFloat($yildiz.data('yarim'));
			var $ikon = $yildiz.find('.yildiz-ikon');
			
			if (bucukluOylamaAktif && puan > 0) {
				if (yildizPuan < Math.floor(puan)) {
					// Tam dolu
					$ikon.removeClass('yarim bos').addClass('dolu');
				} else if (Math.abs(puan - yildizYarim) < 0.01) {
					// Yarım dolu
					$ikon.removeClass('dolu bos').addClass('yarim');
				} else if (yildizPuan <= Math.floor(puan)) {
					// Tam dolu
					$ikon.removeClass('yarim bos').addClass('dolu');
				} else {
					// Boş
					$ikon.removeClass('dolu yarim').addClass('bos');
				}
			} else {
				// Buçuklu oylama kapalı
				if (puan > 0 && yildizPuan <= puan) {
					$ikon.removeClass('yarim bos').addClass('dolu');
				} else {
					$ikon.removeClass('dolu yarim').addClass('bos');
				}
			}
		});
	}
	
	// Değerlendirme formu gönder
	var degerlendirmeFormSubmitting = false;
	$('#servis-degerlendirme-form').on('submit', function(e) {
		e.preventDefault();
		
		// Çift submit'i engelle
		if (degerlendirmeFormSubmitting) {
			return false;
		}
		
		var $form = $(this);
		var $submitBtn = $form.find('button[type="submit"]');
		var formData = $form.serialize();
		
		// Kriterler varsa en az bir kriter puanı zorunlu, yoksa görüş zorunlu
		var kriterlerVar = $form.find('.degerlendirme-kriter-item').length > 0;
		var yorum = $form.find('textarea[name="yorum"]').val().trim();
		var goruslerAktif = $form.find('textarea[name="yorum"]').length > 0;
		
		if (kriterlerVar) {
			// En az bir kriter puanı kontrolü
			var kriterPuanlariVar = false;
			$form.find('.kriter-puan-input').each(function() {
				var puan = parseFloat($(this).val()) || 0;
				if (puan > 0) {
					kriterPuanlariVar = true;
					return false; // break
				}
			});
			
			if (!kriterPuanlariVar) {
				alert('Lütfen en az bir kriter için puan verin.');
				return;
			}
		}
		
		if (!kriterlerVar && goruslerAktif && !yorum) {
			alert('Lütfen görüşünüzü yazın.');
			return;
		}
		
		degerlendirmeFormSubmitting = true;
		
		// Form container'ı bul
		var $formContainer = $form.closest('.degerlendirme-form-container');
		if ($formContainer.length === 0) {
			$formContainer = $form.parent();
		}
		
		// Loading overlay ekle
		var $loadingOverlay = $('<div class="degerlendirme-loading-overlay" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(255, 255, 255, 0.9); z-index: 1000; display: flex; align-items: center; justify-content: center; border-radius: 8px;"><div class="degerlendirme-spinner" style="width: 40px; height: 40px; border: 4px solid #f3f4f6; border-top-color: #3b82f6; border-radius: 50%; animation: spin 0.8s linear infinite;"></div></div>');
		
		// Form container'a position relative ekle ve overlay ekle
		$formContainer.css('position', 'relative');
		$formContainer.append($loadingOverlay);
		
		// Formu blur efekti ile disable et
		$form.css({
			'filter': 'blur(2px)',
			'opacity': '0.6',
			'pointer-events': 'none'
		});
		
		// Butonu güncelle
		$submitBtn.prop('disabled', true).html('<span class="dashicons dashicons-update" style="animation: spin 1s linear infinite; display: inline-block; vertical-align: middle;"></span> Gönderiliyor...');
		
		// Formu tamamen disable et (çift submit önleme)
		$form.find('input, textarea, button, select').prop('disabled', true);
		
		// Form data'ya action ekle
		var ajaxData = formData + '&action=servis_frontend_degerlendirme_kaydet';
		
		var ajaxStartTime = Date.now();
		// Form referansını sakla (closure için)
		var $formRef = $form;
		var $submitBtnRef = $submitBtn;
		
		$.ajax({
			url: '<?php echo admin_url('admin-ajax.php'); ?>',
			type: 'POST',
			data: ajaxData,
			timeout: 20000, // 20 saniye timeout
			success: function(response) {
				// Timeout sonrası gelen response'ları görmezden gel
				var elapsed = Date.now() - ajaxStartTime;
				if (elapsed > 20000) {
					return; // Timeout oldu, bu response'u görmezden gel
				}
				
				if (response && response.success) {
					// Loading overlay'i kaldır
					$('.degerlendirme-loading-overlay').fadeOut(200, function() {
						$(this).remove();
					});
					
					// Formu gizle ve başarı mesajını göster (sayfa yenilemeden)
					var $formContainer = $formRef.closest('.degerlendirme-form-container');
					if ($formContainer.length === 0) {
						$formContainer = $formRef.parent();
					}
					
					if ($formContainer.length > 0) {
						var successMsg = '<div class="degerlendirme-basarili-mesaj" style="padding: 20px; background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%); border: 2px solid #10b981; border-radius: 8px; color: #065f46; margin-bottom: 20px; box-shadow: 0 4px 6px rgba(16, 185, 129, 0.1);"><p style="margin: 0; font-weight: 600; font-size: 16px; display: flex; align-items: center; gap: 10px;"><span style="font-size: 24px;">✓</span> ' + (response.data && response.data.message ? response.data.message : 'Değerlendirmeniz başarıyla kaydedildi. Teşekkür ederiz!') + '</p></div>';
						
						$formContainer.fadeOut(300, function() {
							$(this).replaceWith(successMsg);
							successMsg = $(successMsg);
							successMsg.hide().fadeIn(300);
						});
					} else {
						// Form bulunamazsa sadece mesaj göster
						alert(response.data && response.data.message ? response.data.message : 'Değerlendirmeniz başarıyla kaydedildi. Teşekkür ederiz!');
						location.reload();
					}
					
					// Form submit flag'ini sıfırla
					degerlendirmeFormSubmitting = false;
				} else {
					// Loading overlay'i kaldır
					$('.degerlendirme-loading-overlay').fadeOut(200, function() {
						$(this).remove();
					});
					
					var errorMsg = (response && response.data && response.data.message) ? response.data.message : 'Değerlendirme kaydedilemedi.';
					alert(errorMsg);
					degerlendirmeFormSubmitting = false;
					
					if ($formRef && $formRef.length > 0) {
						// Blur ve opacity'yi kaldır
						$formRef.css({
							'filter': 'none',
							'opacity': '1',
							'pointer-events': 'auto'
						});
						$formRef.find('input, textarea, button, select').prop('disabled', false);
					}
					if ($submitBtnRef && $submitBtnRef.length > 0) {
						$submitBtnRef.prop('disabled', false).html('Değerlendirmeyi Gönder');
					}
				}
			},
			error: function(xhr, status, error) {
				var errorMsg = 'Bir hata oluştu. Lütfen tekrar deneyin.';
				if (status === 'timeout') {
					errorMsg = 'İstek zaman aşımına uğradı. Lütfen sayfayı yenileyip tekrar deneyin.';
					// Timeout olduysa, sunucu tarafında işlem tamamlanmış olabilir
					// Kullanıcıya bilgi ver ve sayfayı yenilemesini söyle
					if (confirm(errorMsg + '\n\nSayfayı yenilemek ister misiniz?')) {
						location.reload();
					}
				} else if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
					errorMsg = xhr.responseJSON.data.message;
					alert(errorMsg);
				} else {
					alert(errorMsg);
				}
				
				// Loading overlay'i kaldır
				$('.degerlendirme-loading-overlay').fadeOut(200, function() {
					$(this).remove();
				});
				
				degerlendirmeFormSubmitting = false;
				if ($formRef && $formRef.length > 0) {
					// Blur ve opacity'yi kaldır
					$formRef.css({
						'filter': 'none',
						'opacity': '1',
						'pointer-events': 'auto'
					});
					$formRef.find('input, textarea, button, select').prop('disabled', false);
				}
				if ($submitBtnRef && $submitBtnRef.length > 0) {
					$submitBtnRef.prop('disabled', false).html('Değerlendirmeyi Gönder');
				}
				console.error('AJAX Error:', status, error, xhr);
			}
		});
	});
	
	// Harita başlatma
	var mapsApiKey = '<?php echo esc_js(get_option('servis_yonetimi_maps_api_key', '')); ?>';
	var guzergahPolyline = '<?php echo esc_js($guzergah_polyline ?: ''); ?>';
	var guzergahNoktalari = <?php echo json_encode($guzergah_noktalari ?: array()); ?>;
	
	// Harita ve marker'ları global değişkenlerde tut
	var servisDetayMap = null;
	var servisDetayMarkers = [];
	
	// Google Maps API yüklenmesini bekle
	function initMap() {
		if (typeof google === 'undefined' || !google.maps || !google.maps.Map || !mapsApiKey) {
			console.warn('Google Maps API yüklenemedi veya API key bulunamadı');
			return;
		}
		
		var mapElement = document.getElementById('servis-detay-harita');
		if (!mapElement) {
			console.warn('Harita elementi bulunamadı');
			return;
		}
		
		// Harita merkezi (ilk durak veya varsayılan)
		var mapCenter = { lat: 41.0082, lng: 28.9784 };
		if (guzergahNoktalari && guzergahNoktalari.length > 0) {
			mapCenter = { lat: parseFloat(guzergahNoktalari[0].lat), lng: parseFloat(guzergahNoktalari[0].lng) };
		}
		
		try {
			servisDetayMap = new google.maps.Map(mapElement, {
				center: mapCenter,
				zoom: 12,
				mapTypeControl: false,
				streetViewControl: false
			});
		} catch (e) {
			console.error('Harita oluşturma hatası:', e);
			return;
		}
		
		// Polyline çiz
		if (guzergahPolyline && google.maps.geometry && google.maps.geometry.encoding) {
			try {
				var decodedPath = google.maps.geometry.encoding.decodePath(guzergahPolyline);
				var polyline = new google.maps.Polyline({
					path: decodedPath,
					geodesic: true,
					strokeColor: '<?php echo esc_js(get_option('servis_yonetimi_maps_rota_rengi', '#FF0000')); ?>',
					strokeOpacity: 1.0,
					strokeWeight: <?php echo intval(get_option('servis_yonetimi_maps_rota_kalinlik', 6)); ?>
				});
				polyline.setMap(servisDetayMap);
				
				// Haritayı rota boyunca fit et
				var bounds = new google.maps.LatLngBounds();
				decodedPath.forEach(function(point) {
					bounds.extend(point);
				});
				servisDetayMap.fitBounds(bounds);
			} catch (e) {
				console.warn('Polyline decode hatası:', e);
			}
		} else if (guzergahNoktalari && guzergahNoktalari.length > 0) {
			// Polyline yoksa noktalardan çiz
			var path = guzergahNoktalari.map(function(nokta) {
				return { lat: parseFloat(nokta.lat), lng: parseFloat(nokta.lng) };
			});
			var polyline = new google.maps.Polyline({
				path: path,
				geodesic: true,
				strokeColor: '<?php echo esc_js(get_option('servis_yonetimi_maps_rota_rengi', '#FF0000')); ?>',
				strokeOpacity: 1.0,
				strokeWeight: <?php echo intval(get_option('servis_yonetimi_maps_rota_kalinlik', 6)); ?>
			});
			polyline.setMap(servisDetayMap);
			
			// Haritayı rota boyunca fit et
			var bounds = new google.maps.LatLngBounds();
			path.forEach(function(point) {
				bounds.extend(point);
			});
			servisDetayMap.fitBounds(bounds);
		}
		
		// Durak marker'ları
		<?php if ( ! empty($duraklar) ): ?>
			servisDetayMarkers = [];
			<?php 
			// Marker görseli ayarlardan al
			$maps_marker_gorsel = get_option('servis_yonetimi_maps_marker_gorsel', 0);
			$maps_marker_boyut = get_option('servis_yonetimi_maps_marker_boyut', 50);
			$marker_icon_url = '';
			if ( $maps_marker_gorsel ) {
				$marker_icon_url = wp_get_attachment_image_url($maps_marker_gorsel, 'full');
			}
			?>
			<?php foreach ( $duraklar as $index => $durak ): ?>
				var markerIcon<?php echo $index; ?> = null;
				<?php if ( $marker_icon_url ): ?>
					markerIcon<?php echo $index; ?> = {
						url: '<?php echo esc_js($marker_icon_url); ?>',
						scaledSize: new google.maps.Size(<?php echo intval($maps_marker_boyut); ?>, <?php echo intval($maps_marker_boyut); ?>),
						anchor: new google.maps.Point(<?php echo intval($maps_marker_boyut / 2); ?>, <?php echo intval($maps_marker_boyut); ?>)
					};
				<?php endif; ?>
				var marker<?php echo $index; ?> = new google.maps.Marker({
					position: { lat: <?php echo floatval($durak->lat); ?>, lng: <?php echo floatval($durak->lng); ?> },
					map: servisDetayMap,
					title: '<?php echo esc_js($durak->durak_adi); ?>',
					animation: null,
					icon: markerIcon<?php echo $index; ?>
				});
				servisDetayMarkers.push({
					marker: marker<?php echo $index; ?>,
					lat: <?php echo floatval($durak->lat); ?>,
					lng: <?php echo floatval($durak->lng); ?>
				});
			<?php endforeach; ?>
		<?php endif; ?>
	}
	
	// Google Maps API yüklenmesini bekle
	function waitForGoogleMaps() {
		if (typeof google !== 'undefined' && google.maps && google.maps.Map) {
			initMap();
		} else {
			// API henüz yüklenmediyse, yüklenmesini bekle
			var checkGoogleMaps = setInterval(function() {
				if (typeof google !== 'undefined' && google.maps && google.maps.Map) {
					clearInterval(checkGoogleMaps);
					initMap();
				}
			}, 100);
			
			// 10 saniye sonra timeout
			setTimeout(function() {
				clearInterval(checkGoogleMaps);
				if (typeof google === 'undefined' || !google.maps || !google.maps.Map) {
					console.warn('Google Maps API 10 saniye içinde yüklenemedi');
				}
			}, 10000);
		}
	}
	
	// Sayfa yüklendiğinde veya Google Maps callback'i çağrıldığında
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', waitForGoogleMaps);
	} else {
		waitForGoogleMaps();
	}
	
	// Google Maps callback'i için global fonksiyon
	window.initServisDetayMap = function() {
		waitForGoogleMaps();
	};
	
	// Durak noktalarına tıklama
	$(document).on('click', '.durak-nokta, .durak-item-yatay', function(e) {
		e.preventDefault();
		e.stopPropagation();
		var $target = $(e.target);
		var $item = $target.closest('.durak-item-yatay');
		if ($item.length === 0) {
			$item = $target.hasClass('durak-item-yatay') ? $target : null;
		}
		if ($item && $item.length > 0) {
			var lat = parseFloat($item.data('lat'));
			var lng = parseFloat($item.data('lng'));
			if (lat && lng && servisDetayMap && servisDetayMarkers.length > 0) {
				// Haritada marker'ı bul ve salla
				var clickedMarker = null;
				for (var i = 0; i < servisDetayMarkers.length; i++) {
					if (Math.abs(servisDetayMarkers[i].lat - lat) < 0.0001 && 
						Math.abs(servisDetayMarkers[i].lng - lng) < 0.0001) {
						clickedMarker = servisDetayMarkers[i].marker;
						break;
					}
				}
				
				if (clickedMarker && typeof google !== 'undefined' && google.maps && google.maps.Animation) {
					// Marker'ı salla
					clickedMarker.setAnimation(google.maps.Animation.BOUNCE);
					setTimeout(function() {
						if (clickedMarker) {
							clickedMarker.setAnimation(null);
						}
					}, 2000);
					
					// Haritayı marker'a odakla
					servisDetayMap.setCenter({ lat: lat, lng: lng });
					servisDetayMap.setZoom(15);
				}
			}
		}
	});
	
	// Header'a Lottie animasyonu ekle
	if (typeof lottie !== 'undefined' && typeof servisYonetimi !== 'undefined' && servisYonetimi.lottie_json_url) {
		var lottieContainer = document.getElementById('servis-header-lottie');
		if (lottieContainer) {
			lottie.loadAnimation({
				container: lottieContainer,
				renderer: 'svg',
				loop: true,
				autoplay: true,
				path: servisYonetimi.lottie_json_url
			});
		}
	}
	
	// Duraklar alanının yüksekliğini en uzun durak adına göre ayarla
	setTimeout(function() {
		var durakAdlari = document.querySelectorAll('.durak-adi-rotated');
		if (durakAdlari.length > 0) {
			var maxYukseklik = 0;
			var maxGenislik = 0;
			durakAdlari.forEach(function(durakAdi) {
				// Geçici olarak görünür yap ve boyutlarını ölç
				var orijinalTransform = durakAdi.style.transform;
				var orijinalVisibility = durakAdi.style.visibility;
				var orijinalDisplay = durakAdi.style.display;
				durakAdi.style.visibility = 'visible';
				durakAdi.style.display = 'block';
				durakAdi.style.transform = 'translateX(-50%) rotate(-46deg)';
				var yukseklik = durakAdi.offsetHeight;
				var genislik = durakAdi.offsetWidth;
				if (yukseklik > maxYukseklik) {
					maxYukseklik = yukseklik;
				}
				if (genislik > maxGenislik) {
					maxGenislik = genislik;
				}
				durakAdi.style.transform = orijinalTransform;
				durakAdi.style.visibility = orijinalVisibility;
				durakAdi.style.display = orijinalDisplay;
			});
			
			if (maxYukseklik > 0) {
				var durakAlani = document.querySelector('.servis-duraklar-yatay');
				if (durakAlani) {
					// En uzun durak adının yüksekliğine göre padding ekle
					// Dönüş açısı nedeniyle daha fazla alan gerekebilir
					var paddingTop = Math.max(120, maxYukseklik + 60);
					durakAlani.style.paddingTop = paddingTop + 'px';
					durakAlani.style.minHeight = (paddingTop + 60) + 'px';
				}
			}
		}
	}, 100);
});
</script>
