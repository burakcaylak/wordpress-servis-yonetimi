jQuery(document).ready(function($) {
	if (typeof google === 'undefined' || !google.maps) {
		console.warn('Google Maps API yüklenemedi.');
		return;
	}

	var map;
	var markers = [];
	var routePolyline = null;

	// Harita başlat
	function initMap(elementId, center, zoom) {
		var mapElement = document.getElementById(elementId);
		if (!mapElement) return;

		map = new google.maps.Map(mapElement, {
			center: center || { lat: 41.0082, lng: 28.9784 }, // İstanbul
			zoom: zoom || 12
		});

		// Haritaya tıklama
		map.addListener('click', function(e) {
			if (window.durakEklemeModu) {
				addDurakMarker(e.latLng);
			}
		});
	}

	// Durak marker ekle
	function addDurakMarker(location) {
		var marker = new google.maps.Marker({
			position: location,
			map: map,
			draggable: true
		});

		markers.push(marker);
		return marker;
	}

	// Rota çiz
	function drawRoute(coordinates) {
		if (routePolyline) {
			routePolyline.setMap(null);
		}

		var path = coordinates.map(function(c) {
			return { lat: c.lat, lng: c.lng };
		});

		routePolyline = new google.maps.Polyline({
			path: path,
			geodesic: true,
			strokeColor: '#FF0000',
			strokeOpacity: 1.0,
			strokeWeight: 2
		});

		routePolyline.setMap(map);
	}

	// Güzergah haritası başlat
	if ($('#guzergah-map').length) {
		initMap('guzergah-map');
	}

	// Servis detay haritası
	if ($('#servis-harita').length) {
		// Durakları yükle ve haritada göster
		var servisId = $('#servis-harita').data('servis-id');
		if (servisId) {
			$.ajax({
				url: servisYonetimi.ajax_url,
				type: 'POST',
				data: {
					action: 'get_servis_duraklari',
					servis_id: servisId,
					nonce: servisYonetimi.nonce
				},
				success: function(response) {
					if (response.success && response.data.length > 0) {
						var coordinates = [];
						response.data.forEach(function(durak) {
							coordinates.push({ lat: durak.lat, lng: durak.lng });
							addDurakMarker({ lat: durak.lat, lng: durak.lng });
						});
						if (coordinates.length > 1) {
							drawRoute(coordinates);
						}
					}
				}
			});
		}
	}

	// Global fonksiyonlar
	window.initServisMap = initMap;
	window.addDurakMarker = addDurakMarker;
	window.drawRoute = drawRoute;
});

