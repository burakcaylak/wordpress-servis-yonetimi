jQuery(document).ready(function($) {
	var searchTimeout;
	var autocomplete;

	// Autocomplete
	if ($('#servis-arama-input').length && typeof google !== 'undefined' && google.maps) {
		autocomplete = new google.maps.places.Autocomplete(
			document.getElementById('servis-arama-input'),
			{ types: ['geocode'] }
		);

		autocomplete.addListener('place_changed', function() {
			var place = autocomplete.getPlace();
			if (place.geometry) {
				searchByLocation(place.geometry.location.lat(), place.geometry.location.lng());
			}
		});
	}

	// Arama formu
	$('#servis-arama-form').on('submit', function(e) {
		e.preventDefault();
		var query = $('#servis-arama-input').val();
		if (query) {
			searchByQuery(query);
		}
	});

	// Metin araması
	function searchByQuery(query) {
		clearTimeout(searchTimeout);
		searchTimeout = setTimeout(function() {
			$.ajax({
				url: servisYonetimi.ajax_url,
				type: 'POST',
				data: {
					action: 'servis_guzergah_arama',
					query: query,
					nonce: servisYonetimi.nonce
				},
				success: function(response) {
					if (response.success) {
						displayResults(response.data);
					}
				}
			});
		}, 300);
	}

	// Konum araması
	function searchByLocation(lat, lng) {
		$.ajax({
			url: servisYonetimi.ajax_url,
			type: 'POST',
			data: {
				action: 'servis_guzergah_arama',
				lat: lat,
				lng: lng,
				nonce: servisYonetimi.nonce
			},
			success: function(response) {
				if (response.success) {
					displayResults(response.data);
					displayOnMap(response.data, lat, lng);
				}
			}
		});
	}

	// Sonuçları göster
	function displayResults(results) {
		var html = '<div class="arama-sonuclari">';
		if (results.length === 0) {
			html += '<p>Sonuç bulunamadı.</p>';
		} else {
			html += '<ul>';
			results.forEach(function(item) {
				var servis = item.servis || item;
				html += '<li>';
				html += '<strong>' + servis.servis_no + '</strong> - ' + servis.hizmet_bolgesi;
				if (item.distance) {
					html += ' (' + item.distance.toFixed(2) + ' km)';
				}
				html += '</li>';
			});
			html += '</ul>';
		}
		html += '</div>';
		$('#servis-arama-sonuclari').html(html);
	}

	// Haritada göster
	function displayOnMap(results, centerLat, centerLng) {
		if (!$('#servis-arama-harita').length) return;
		if (typeof google === 'undefined' || !google.maps) return;

		var map = new google.maps.Map(document.getElementById('servis-arama-harita'), {
			center: { lat: centerLat, lng: centerLng },
			zoom: 12
		});

		results.forEach(function(item) {
			var servis = item.servis || item;
			var marker = new google.maps.Marker({
				position: { lat: item.closest_durak ? item.closest_durak.lat : centerLat, lng: item.closest_durak ? item.closest_durak.lng : centerLng },
				map: map,
				title: servis.servis_no
			});
		});
	}
});

