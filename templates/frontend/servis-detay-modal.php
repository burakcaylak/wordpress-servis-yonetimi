<?php
if ( ! defined('ABSPATH') ) exit;
?>
<div class="servis-detay-modal-wrapper">
	<!-- Üst Butonlar -->
	<div class="servis-detay-header">
		<button class="servis-geri-buton" onclick="$('#servis-detay-modal').hide();">
			← <?php esc_html_e('Servisler', 'servis-yonetimi'); ?>
		</button>
		<a href="<?php echo esc_url($talep_sayfasi_url); ?>" class="servis-talep-buton">
			<?php esc_html_e('Talep Oluştur', 'servis-yonetimi'); ?>
		</a>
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
					<?php foreach ( $duraklar as $index => $durak ): ?>
						<div class="durak-item-yatay" data-lat="<?php echo esc_attr($durak->lat); ?>" data-lng="<?php echo esc_attr($durak->lng); ?>">
							<?php if ( $index > 0 ): ?>
								<div class="durak-cizgi"></div>
							<?php endif; ?>
							<div class="durak-nokta" title="<?php echo esc_attr($durak->durak_adi); ?>"></div>
							<div class="durak-bilgi">
								<div class="durak-adi"><?php echo esc_html($durak->durak_adi); ?></div>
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
	<div class="servis-detay-grid-alt">
		<!-- Sol Grid -->
		<div class="servis-detay-sol-alt">
			<!-- Sürücü Bölümü -->
			<div class="servis-detay-bolum">
				<?php if ( $surucu_gorsel ): ?>
					<div class="servis-gorsel-kucuk">
						<img src="<?php echo esc_url($surucu_gorsel); ?>" alt="<?php esc_attr_e('Sürücü', 'servis-yonetimi'); ?>">
					</div>
				<?php endif; ?>
				<div class="servis-detay-bilgi-item">
					<strong><?php esc_html_e('Sürücü Adı:', 'servis-yonetimi'); ?></strong>
					<span><?php echo $surucu ? esc_html($surucu->adi_soyadi) : '-'; ?></span>
				</div>
				<?php if ( $surucu && $surucu->cep_telefonu ): ?>
					<div class="servis-detay-bilgi-item">
						<strong><?php esc_html_e('Cep Telefonu:', 'servis-yonetimi'); ?></strong>
						<span><?php echo esc_html($surucu->cep_telefonu); ?></span>
					</div>
				<?php endif; ?>
			</div>

			<!-- Araç Bölümü -->
			<div class="servis-detay-bolum">
				<?php if ( $servis_gorsel ): ?>
					<div class="servis-gorsel-kucuk">
						<img src="<?php echo esc_url($servis_gorsel); ?>" alt="<?php esc_attr_e('Araç', 'servis-yonetimi'); ?>">
					</div>
				<?php endif; ?>
				<?php if ( $arac ): ?>
					<div class="servis-detay-bilgi-item">
						<strong><?php esc_html_e('Araç Plakası:', 'servis-yonetimi'); ?></strong>
						<span><?php echo esc_html($arac->plaka); ?></span>
					</div>
					<div class="servis-detay-bilgi-item">
						<strong><?php esc_html_e('Araç Marka - Model:', 'servis-yonetimi'); ?></strong>
						<span><?php echo esc_html($arac->marka . ' - ' . $arac->model); ?></span>
					</div>
					<div class="servis-detay-bilgi-item">
						<strong><?php esc_html_e('Araç Yılı:', 'servis-yonetimi'); ?></strong>
						<span><?php echo esc_html($arac->yil); ?></span>
					</div>
					<div class="servis-detay-bilgi-item">
						<strong><?php esc_html_e('Araç Kapasite:', 'servis-yonetimi'); ?></strong>
						<span><?php echo esc_html($kapasite_text); ?></span>
					</div>
				<?php else: ?>
					<p><?php esc_html_e('Araç bilgisi bulunamadı.', 'servis-yonetimi'); ?></p>
				<?php endif; ?>
			</div>
		</div>

		<!-- Sağ Grid - Değerlendirme (Sonra yapılacak) -->
		<div class="servis-detay-sag-alt">
			<div class="servis-degerlendirme-placeholder">
				<p><?php esc_html_e('Servis Değerlendirme alanı yakında eklenecek.', 'servis-yonetimi'); ?></p>
			</div>
		</div>
	</div>
</div>

<script>
jQuery(document).ready(function($) {
	// Harita başlatma
	var mapsApiKey = '<?php echo esc_js(get_option('servis_yonetimi_maps_api_key', '')); ?>';
	var guzergahPolyline = '<?php echo esc_js($guzergah_polyline ?: ''); ?>';
	var guzergahNoktalari = <?php echo json_encode($guzergah_noktalari ?: array()); ?>;
	
	if (typeof google !== 'undefined' && google.maps && mapsApiKey) {
		// Harita merkezi (ilk durak veya varsayılan)
		var mapCenter = { lat: 41.0082, lng: 28.9784 };
		if (guzergahNoktalari && guzergahNoktalari.length > 0) {
			mapCenter = { lat: parseFloat(guzergahNoktalari[0].lat), lng: parseFloat(guzergahNoktalari[0].lng) };
		}
		
		var map = new google.maps.Map(document.getElementById('servis-detay-harita'), {
			center: mapCenter,
			zoom: 12,
			mapTypeControl: false,
			streetViewControl: false
		});
		
		// Polyline çiz
		if (guzergahPolyline && typeof google !== 'undefined' && google.maps && google.maps.geometry && google.maps.geometry.encoding) {
			try {
				var decodedPath = google.maps.geometry.encoding.decodePath(guzergahPolyline);
				var polyline = new google.maps.Polyline({
					path: decodedPath,
					geodesic: true,
					strokeColor: '<?php echo esc_js(get_option('servis_yonetimi_maps_rota_rengi', '#FF0000')); ?>',
					strokeOpacity: 1.0,
					strokeWeight: <?php echo intval(get_option('servis_yonetimi_maps_rota_kalinlik', 6)); ?>
				});
				polyline.setMap(map);
				
				// Haritayı rota boyunca fit et
				var bounds = new google.maps.LatLngBounds();
				decodedPath.forEach(function(point) {
					bounds.extend(point);
				});
				map.fitBounds(bounds);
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
			polyline.setMap(map);
			
			// Haritayı rota boyunca fit et
			var bounds = new google.maps.LatLngBounds();
			path.forEach(function(point) {
				bounds.extend(point);
			});
			map.fitBounds(bounds);
		}
		
		// Durak marker'ları
		<?php if ( ! empty($duraklar) ): ?>
			<?php foreach ( $duraklar as $durak ): ?>
				var marker = new google.maps.Marker({
					position: { lat: <?php echo floatval($durak->lat); ?>, lng: <?php echo floatval($durak->lng); ?> },
					map: map,
					title: '<?php echo esc_js($durak->durak_adi); ?>'
				});
			<?php endforeach; ?>
		<?php endif; ?>
	}
	
	// Durak noktalarına tıklama
	$('.durak-nokta').on('click', function() {
		var lat = $(this).closest('.durak-item-yatay').data('lat');
		var lng = $(this).closest('.durak-item-yatay').data('lng');
		if (lat && lng) {
			var url = 'https://www.google.com/maps?q=' + lat + ',' + lng;
			window.open(url, '_blank');
		}
	});
});
</script>

