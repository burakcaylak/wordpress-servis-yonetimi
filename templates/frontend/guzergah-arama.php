<?php
if ( ! defined('ABSPATH') ) exit;

// Hizmet bölgeleri
require_once SERVIS_YONETIMI_PATH . 'inc/helpers-hizmet-bolgesi.php';
$hizmet_bolgeleri = hizmet_bolgesi_get_all('aktif');

// Tüm aktif servisleri getir (güzergah polyline'ları ile)
require_once SERVIS_YONETIMI_PATH . 'inc/helpers.php';
$servisler = servis_get_all('aktif');
$guzergah_data = array();

// Harita ayarları
$maps_rota_rengi = get_option('servis_yonetimi_maps_rota_rengi', '#FF0000');
$maps_rota_kalinlik = get_option('servis_yonetimi_maps_rota_kalinlik', 6);

// Renk paleti (her servis için farklı renk)
$renk_paleti = array(
	'#FF0000', '#00FF00', '#0000FF', '#FFFF00', '#FF00FF', '#00FFFF',
	'#FF6B6B', '#4ECDC4', '#45B7D1', '#FFA07A', '#98D8C8', '#F7DC6F',
	'#BB8FCE', '#85C1E2', '#F8B739', '#E74C3C', '#3498DB', '#2ECC71',
	'#9B59B6', '#1ABC9C', '#F39C12', '#E67E22', '#34495E', '#16A085'
);

foreach ( $servisler as $servis ) {
	// Servis detay sayfasındaki gibi tam olarak aynı şekilde al
	// Servis detay sayfasında: $guzergah_polyline = $servis->guzergah_polyline;
	// Servis detay sayfasında: $guzergah_noktalari = $servis->guzergah_noktalari ? json_decode($servis->guzergah_noktalari, true) : array();
	$guzergah_polyline = $servis->guzergah_polyline;
	$guzergah_noktalari = $servis->guzergah_noktalari ? json_decode($servis->guzergah_noktalari, true) : array();
	
	// Polyline veya noktalar varsa ekle (servis detay sayfasındaki gibi)
	// Servis detay sayfasında: if (guzergahPolyline && ...) veya else if (guzergahNoktalari && ...)
	if ( ! empty($guzergah_polyline) || ! empty($guzergah_noktalari) ) {
		// Debug: İlk servisin polyline ve noktalarını kontrol et
		if ( $servis->id === $servisler[0]->id ) {
			error_log('Güzergah Arama - İlk servis polyline: ' . substr($guzergah_polyline, 0, 100));
			if ( ! empty($guzergah_noktalari) && count($guzergah_noktalari) > 0 ) {
				error_log('Güzergah Arama - İlk servis noktaları: ' . json_encode(array_slice($guzergah_noktalari, 0, 2)));
			}
		}
		
		$guzergah_data[] = array(
			'id' => $servis->id,
			'servis_no' => $servis->servis_no,
			'hizmet_bolgesi' => $servis->hizmet_bolgesi,
			'polyline' => $guzergah_polyline ?: '', // Servis detay sayfasındaki gibi boş string kontrolü
			'noktalari' => $guzergah_noktalari ?: array(),
		);
	}
}

// Harita ayarları
$maps_api_key = get_option('servis_yonetimi_maps_api_key', '');
$maps_marker_gorsel = get_option('servis_yonetimi_maps_marker_gorsel', 0);
$maps_marker_boyut = get_option('servis_yonetimi_maps_marker_boyut', 50);
$maps_varsayilan_zoom = get_option('servis_yonetimi_maps_varsayilan_zoom', 12);
$maps_varsayilan_lat = get_option('servis_yonetimi_maps_varsayilan_lat', 41.0082);
$maps_varsayilan_lng = get_option('servis_yonetimi_maps_varsayilan_lng', 28.9784);

// Marker görsel URL'i
$maps_marker_gorsel_url = '';
if ( $maps_marker_gorsel ) {
	$maps_marker_gorsel_url = wp_get_attachment_image_url($maps_marker_gorsel, 'full');
}

// Seçili hizmet bölgesi
$selected_bolge = isset($_GET['bolge']) ? sanitize_text_field($_GET['bolge']) : '';
if ( empty($selected_bolge) && ! empty($hizmet_bolgeleri) ) {
	$selected_bolge = $hizmet_bolgeleri[0]->adi;
}

// Renk paleti artık kullanılmıyor - ayarlardan alınan renk kullanılıyor
?>

<div class="servis-guzergah-arama-container">
	<!-- Hizmet Bölgesi Tabları -->
	<?php if ( ! empty($hizmet_bolgeleri) ): ?>
		<div class="servis-guzergah-tabs">
			<?php foreach ( $hizmet_bolgeleri as $bolge ): ?>
				<button type="button" class="servis-buton servis-buton-secondary servis-guzergah-tab <?php echo ($selected_bolge === $bolge->adi) ? 'active' : ''; ?>" data-bolge="<?php echo esc_attr($bolge->adi); ?>">
					<span class="servis-tab-icon">📍</span>
					<span><?php echo esc_html($bolge->adi); ?></span>
				</button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<!-- Arama Bölümü -->
	<div class="servis-guzergah-arama-section">
		<div class="servis-guzergah-arama-box">
			<input type="text" id="guzergah-adres-arama" class="guzergah-adres-input" placeholder="<?php esc_attr_e('Adres ara...', 'servis-yonetimi'); ?>">
			<button type="button" id="guzergah-arama-buton" class="servis-buton servis-buton-primary">
				<span class="dashicons dashicons-search"></span>
				<?php esc_html_e('Ara', 'servis-yonetimi'); ?>
			</button>
		</div>
	</div>

	<!-- Harita -->
	<div id="guzergah-arama-harita" style="width: 100%; height: 600px; margin-top: 20px; border-radius: var(--servis-radius); overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1);"></div>
</div>

<script>
jQuery(document).ready(function($) {
	// Harita ayarları
	var mapsApiKey = <?php echo json_encode($maps_api_key); ?>;
	var mapsMarkerGorsel = <?php echo json_encode($maps_marker_gorsel_url); ?>;
	var mapsMarkerBoyut = <?php echo intval($maps_marker_boyut); ?>;
	var mapsVarsayilanZoom = <?php echo intval($maps_varsayilan_zoom); ?>;
	var mapsVarsayilanLat = <?php echo floatval($maps_varsayilan_lat); ?>;
	var mapsVarsayilanLng = <?php echo floatval($maps_varsayilan_lng); ?>;
	
	// Güzergah verileri (servis detay sayfasındaki gibi)
	// ÖNEMLİ: Servis detay sayfasında polyline esc_js ile aktarılıyor, burada json_encode kullanıyoruz
	// Polyline string'leri JSON encode edilirken escape ediliyor, bu sorun olabilir
	var guzergahData = <?php echo json_encode($guzergah_data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
	var renkPaleti = <?php echo json_encode($renk_paleti); ?>;
	var selectedBolge = <?php echo json_encode($selected_bolge); ?>;
	var mapsRotaKalinlik = <?php echo intval($maps_rota_kalinlik); ?>;
	
	
	// Harita ve marker'lar
	var map = null;
	var aramaMarker = null;
	var guzergahPolylines = [];
	var guzergahMarkers = [];
	
	// Haritayı başlat
	function initMap() {
		var mapElement = document.getElementById('guzergah-arama-harita');
		if ( !mapElement ) {
			return;
		}
		
		if ( typeof google === 'undefined' || !google.maps || !google.maps.Map ) {
			return;
		}
		
		try {
			// Haritayı başlat (servis detay sayfasındaki gibi basit merkez ile)
			// Merkez ve zoom güzergahlar çizildikten sonra fitBounds ile ayarlanacak
			map = new google.maps.Map(mapElement, {
				center: {lat: mapsVarsayilanLat, lng: mapsVarsayilanLng},
				zoom: mapsVarsayilanZoom,
				mapTypeId: 'roadmap',
				mapTypeControl: false,
				streetViewControl: false
			});
			
			// Harita tamamen yüklendikten sonra güzergahları çiz (idle event)
			// Bu, haritanın tamamen hazır olduğundan emin olmak için
			google.maps.event.addListenerOnce(map, 'idle', function() {
				drawGuzergahlar();
			});
		} catch (e) {
			// Harita başlatma hatası
		}
	}
	
	// Güzergahları haritada çiz (farklı renklerde)
	function drawGuzergahlar() {
		if ( !map ) {
			return;
		}
		
		// Önceki polyline'ları ve marker'ları temizle
		guzergahPolylines.forEach(function(polyline) {
			polyline.setMap(null);
		});
		guzergahPolylines = [];
		
		guzergahMarkers.forEach(function(marker) {
			marker.setMap(null);
		});
		guzergahMarkers = [];
		
		// Seçili bölgeye göre filtrele
		var filteredGuzergahlar = guzergahData.filter(function(guzergah) {
			return !selectedBolge || guzergah.hizmet_bolgesi === selectedBolge;
		});
		
		if ( filteredGuzergahlar.length === 0 ) {
			return;
		}
		
		var bounds = new google.maps.LatLngBounds();
		var renkIndex = 0;
		
		// Önce tüm güzergahları işle (polyline varsa decode et, yoksa noktalardan path oluştur)
		var guzergahPaths = [];
		filteredGuzergahlar.forEach(function(guzergah) {
			var path = null;
			
			// Servis detay sayfasındaki mantık: Önce polyline varsa onu kullan (yolları takip eder)
			// Servis detay sayfasında: if (guzergahPolyline && google.maps.geometry && google.maps.geometry.encoding)
			if ( guzergah.polyline && guzergah.polyline.trim() !== '' && google.maps.geometry && google.maps.geometry.encoding ) {
				try {
					// JSON encode edilirken escape edilen karakterleri düzelt
					// Özellikle backslash karakterleri çift escape edilmiş olabilir
					var polylineString = guzergah.polyline;
					// Çift backslash'leri tek backslash'e çevir (JSON encode edilirken \\ olmuş olabilir)
					polylineString = polylineString.replace(/\\\\/g, '\\');
					
					// Servis detay sayfasındaki gibi direkt decode et (tam olarak aynı)
					// Servis detay sayfasında: var decodedPath = google.maps.geometry.encoding.decodePath(guzergahPolyline);
					var decodedPath = google.maps.geometry.encoding.decodePath(polylineString);
					
					if ( decodedPath && decodedPath.length > 0 ) {
						path = decodedPath;
					} else {
						path = null;
					}
				} catch (e) {
					path = null;
				}
			}
			
			// Polyline yoksa veya decode edilemediyse noktalardan path oluştur (fallback)
			// Servis detay sayfasında: else if (guzergahNoktalari && guzergahNoktalari.length > 0)
			if ( !path && guzergah.noktalari && guzergah.noktalari.length > 0 ) {
				// Servis detay sayfasındaki gibi parseFloat kullan (tam olarak aynı)
				// Servis detay sayfasında: var path = guzergahNoktalari.map(function(nokta) { return { lat: parseFloat(nokta.lat), lng: parseFloat(nokta.lng) }; });
				path = guzergah.noktalari.map(function(nokta) {
					return { lat: parseFloat(nokta.lat), lng: parseFloat(nokta.lng) };
				});
			}
			
			// Path varsa sakla
			if ( path && path.length > 0 ) {
				guzergahPaths.push({
					guzergah: guzergah,
					path: path
				});
			}
		});
		
		// Şimdi tüm path'leri çiz
		guzergahPaths.forEach(function(item) {
			var guzergah = item.guzergah;
			var path = item.path;
			var polyline = null;
			
			// Her servis için farklı renk seç
			var renk = renkPaleti[renkIndex % renkPaleti.length];
			renkIndex++;
			
			// Path formatını kontrol et ve düzelt (servis detay sayfasındaki gibi)
			// Path LatLng objeleri veya {lat, lng} objeleri olabilir
			var polylinePath = path.map(function(point) {
				if ( point instanceof google.maps.LatLng ) {
					return point;
				} else {
					return new google.maps.LatLng(point.lat, point.lng);
				}
			});
			
			// Polyline oluştur (servis detay sayfasındaki gibi - aynı stil)
			// Servis detay sayfasında: var polyline = new google.maps.Polyline({ path: decodedPath, ... });
			polyline = new google.maps.Polyline({
				path: polylinePath,
				geodesic: true,
				strokeColor: renk,
				strokeOpacity: 1.0,
				strokeWeight: mapsRotaKalinlik,
				map: map,
				clickable: true,
				cursor: 'pointer'
			});
			
				
				// Polyline'a tıklama eventi ekle
				polyline.addListener('click', function(event) {
					// Önceki info window'u kapat
					if ( window.guzergahInfoWindow ) {
						window.guzergahInfoWindow.close();
					}
					
					var infoWindow = new google.maps.InfoWindow({
						content: '<div style="padding: 8px; font-size: 14px;"><strong>' + guzergah.servis_no + '</strong></div>',
						position: event.latLng
					});
					infoWindow.open(map);
					
					// Global değişkende tut
					window.guzergahInfoWindow = infoWindow;
					
					// 5 saniye sonra kapat
					setTimeout(function() {
						if ( window.guzergahInfoWindow ) {
							window.guzergahInfoWindow.close();
							window.guzergahInfoWindow = null;
						}
					}, 5000);
				});
				
			guzergahPolylines.push(polyline);
			
			// Bounds'a ekle (servis detay sayfasındaki gibi)
			// Servis detay sayfasında: decodedPath.forEach(function(point) { bounds.extend(point); });
			polylinePath.forEach(function(point) {
				bounds.extend(point);
			});
		});
		
		// Haritayı tüm güzergahlara sığdır (servis detay sayfasındaki gibi)
		// Servis detay sayfasında: servisDetayMap.fitBounds(bounds);
		if ( !bounds.isEmpty() ) {
			// Servis detay sayfasındaki gibi fitBounds kullan (padding yok)
			// Harita idle event'inde olduğumuz için direkt fitBounds yapabiliriz
			map.fitBounds(bounds);
		} else {
			// Eğer bounds boşsa varsayılan merkez ve zoom kullan
			map.setCenter({lat: mapsVarsayilanLat, lng: mapsVarsayilanLng});
			map.setZoom(mapsVarsayilanZoom);
		}
	}
	
	// Tab değişimi
	$('.servis-guzergah-tab').on('click', function() {
		$('.servis-guzergah-tab').removeClass('active');
		$(this).addClass('active');
		selectedBolge = $(this).data('bolge');
		drawGuzergahlar();
	});
	
	// Adres arama (Places API)
	function initAutocomplete() {
		var inputElement = document.getElementById('guzergah-adres-arama');
		if ( !inputElement ) {
			return;
		}
		
		if ( typeof google === 'undefined' || !google.maps || !google.maps.places ) {
			setTimeout(initAutocomplete, 300);
			return;
		}
		
		try {
			var autocomplete = new google.maps.places.Autocomplete(
				inputElement,
				{types: ['geocode'], componentRestrictions: {country: 'tr'}}
			);
			
			autocomplete.addListener('place_changed', function() {
				var place = autocomplete.getPlace();
				if ( !place.geometry ) {
					console.error('Adres bulunamadı');
					return;
				}
				
				// Harita hazır olmasa bile marker eklemeyi dene (içeride kontrol var)
				addAramaMarker(place.geometry.location, place.formatted_address);
			});
		} catch (e) {
			console.error('Autocomplete oluşturma hatası:', e);
		}
	}
	
	// Arama marker'ı ekle
	function addAramaMarker(position, address) {
		// Harita hazır değilse bekle
		if ( !map ) {
			setTimeout(function() {
				addAramaMarker(position, address);
			}, 500);
			return;
		}
		
		// Önceki marker'ı temizle (birden fazla marker eklenmesini önle)
		if ( aramaMarker ) {
			aramaMarker.setMap(null);
			aramaMarker = null;
		}
		
		// Yeni marker ekle
		var markerIcon = null;
		if ( mapsMarkerGorsel ) {
			markerIcon = {
				url: mapsMarkerGorsel,
				scaledSize: new google.maps.Size(mapsMarkerBoyut, mapsMarkerBoyut),
				anchor: new google.maps.Point(mapsMarkerBoyut / 2, mapsMarkerBoyut / 2)
			};
		}
		
		try {
			aramaMarker = new google.maps.Marker({
				position: position,
				map: map,
				title: address,
				icon: markerIcon,
				animation: google.maps.Animation.DROP
			});
			
			// Haritayı marker'a odakla
			map.setCenter(position);
			map.setZoom(15);
			
			// Info window göster
			var infoWindow = new google.maps.InfoWindow({
				content: '<div style="padding: 8px;"><strong>' + address + '</strong></div>'
			});
			infoWindow.open(map, aramaMarker);
		} catch (e) {
			// Marker ekleme hatası
		}
	}
	
	// Autocomplete'i başlat (harita yüklendikten sonra)
	function startAutocomplete() {
		var inputElement = document.getElementById('guzergah-adres-arama');
		if ( !inputElement ) {
			return;
		}
		
		if ( typeof google === 'undefined' || !google.maps || !google.maps.places ) {
			setTimeout(startAutocomplete, 300);
			return;
		}
		
		if ( !map ) {
			setTimeout(startAutocomplete, 300);
			return;
		}
		
		// Autocomplete zaten başlatılmış mı kontrol et
		if ( inputElement.hasAttribute('data-autocomplete-initialized') ) {
			return;
		}
		
		initAutocomplete();
		inputElement.setAttribute('data-autocomplete-initialized', 'true');
	}
	
	// Harita yüklendikten sonra autocomplete'i başlat
	var originalInitMap = initMap;
	initMap = function() {
		originalInitMap();
		// Harita başlatıldıktan sonra autocomplete'i başlat
		setTimeout(startAutocomplete, 1000);
	};
	
	// Arama butonu
	$('#guzergah-arama-buton').on('click', function() {
		var query = $('#guzergah-adres-arama').val();
		if ( !query ) {
			return;
		}
		
		// Google Geocoder ile arama
		if ( typeof google !== 'undefined' && google.maps && google.maps.Geocoder ) {
			var geocoder = new google.maps.Geocoder();
			geocoder.geocode({address: query, region: 'tr'}, function(results, status) {
				if ( status === 'OK' && results[0] ) {
					var place = results[0];
					addAramaMarker(place.geometry.location, place.formatted_address);
				} else {
					alert('Adres bulunamadı. Lütfen farklı bir adres deneyin.');
				}
			});
		}
	});
	
	// Enter tuşu ile arama
	$('#guzergah-adres-arama').on('keypress', function(e) {
		if ( e.which === 13 ) {
			e.preventDefault();
			$('#guzergah-arama-buton').click();
		}
	});
	
	// Google Maps API yüklendiğinde haritayı başlat
	function checkAndInitMap() {
		var mapElement = document.getElementById('guzergah-arama-harita');
		if ( !mapElement ) {
			setTimeout(checkAndInitMap, 200);
			return;
		}
		
		if ( typeof google === 'undefined' || !google.maps ) {
			setTimeout(checkAndInitMap, 200);
			return;
		}
		
		if ( !google.maps.Map ) {
			setTimeout(checkAndInitMap, 200);
			return;
		}
		
		// Geometry library'nin yüklendiğini kontrol et
		if ( !google.maps.geometry || !google.maps.geometry.encoding ) {
			setTimeout(checkAndInitMap, 200);
			return;
		}
		
		// Tüm kontroller geçti, haritayı başlat
		try {
			initMap();
		} catch (e) {
			console.error('Harita başlatma hatası:', e);
			setTimeout(checkAndInitMap, 500);
		}
	}
	
	// Sayfa yüklendiğinde kontrol et
	jQuery(document).ready(function() {
		// İlk kontrolü biraz geciktir (API yüklenmesi için zaman tanı)
		setTimeout(checkAndInitMap, 1000);
	});
});
</script>

