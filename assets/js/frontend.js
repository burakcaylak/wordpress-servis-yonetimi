jQuery(document).ready(function($) {
	// Lottie animasyon ikonu - arama kutusu boş olduğunda göster
	var aramaLottieAnim = null;
	var aramaIkonContainer = document.getElementById('arama-ikon-container');
	var aramaInput = document.getElementById('servis-arama-query');
	
	// Lottie animasyonunu yükle
	function initAramaIkon() {
		if (!aramaIkonContainer || typeof lottie === 'undefined') {
			return;
		}
		
		// Lottie animasyonunu başlat
		aramaLottieAnim = lottie.loadAnimation({
			container: document.getElementById('arama-lottie-ikon'),
			renderer: 'svg',
			loop: true,
			autoplay: true,
			path: servisYonetimi.lottie_json_url
		});
		
		// İlk durumu kontrol et
		updateAramaIkonVisibility();
	}
	
	// İkon görünürlüğünü güncelle
	function updateAramaIkonVisibility() {
		if (!aramaIkonContainer || !aramaInput) {
			return;
		}
		
		var queryValue = aramaInput.value.trim();
		if (queryValue === '') {
			// Arama kutusu boş - ikonu göster
			aramaIkonContainer.style.display = 'flex';
			if (aramaLottieAnim) {
				aramaLottieAnim.play();
			}
		} else {
			// Arama kutusu dolu - ikonu gizle
			aramaIkonContainer.style.display = 'none';
			if (aramaLottieAnim) {
				aramaLottieAnim.pause();
			}
		}
	}
	
	// Lottie yüklendiğinde animasyonu başlat
	if (typeof lottie !== 'undefined') {
		initAramaIkon();
	} else {
		// Lottie henüz yüklenmediyse bekle
		$(window).on('load', function() {
			if (typeof lottie !== 'undefined') {
				initAramaIkon();
			}
		});
	}
	
	// Arama input değiştiğinde ikon görünürlüğünü güncelle
	if (aramaInput) {
		aramaInput.addEventListener('input', updateAramaIkonVisibility);
		aramaInput.addEventListener('focus', updateAramaIkonVisibility);
		aramaInput.addEventListener('blur', updateAramaIkonVisibility);
	}
	// Günlük talep formu
	$('#servis-gunluk-talep-form').on('submit', function(e) {
		e.preventDefault();
		var formData = $(this).serialize();

		$.ajax({
			url: servisYonetimi.ajax_url,
			type: 'POST',
			data: formData,
			success: function(response) {
				if (response.success) {
					alert(response.data.message);
					$('#servis-gunluk-talep-form')[0].reset();
				} else {
					alert(response.data.message);
				}
			}
		});
	});

	// Servis değiştirme formu
	$('#servis-degistir-form').on('submit', function(e) {
		e.preventDefault();
		var formData = $(this).serialize();

		$.ajax({
			url: servisYonetimi.ajax_url,
			type: 'POST',
			data: formData,
			success: function(response) {
				if (response.success) {
					alert(response.data.message);
				} else {
					alert(response.data.message);
				}
			}
		});
	});

	// Servis seçildiğinde durakları yükle
	$('#servis-select, #yeni-servis-select').on('change', function() {
		var servisId = $(this).val();
		if (servisId) {
			loadDuraklar(servisId);
		}
	});

	function loadDuraklar(servisId) {
		$.ajax({
			url: servisYonetimi.ajax_url,
			type: 'POST',
			data: {
				action: 'get_servis_duraklari',
				servis_id: servisId,
				nonce: servisYonetimi.nonce
			},
			success: function(response) {
				if (response.success) {
					var options = '<option value="">Seçiniz...</option>';
					$.each(response.data, function(i, durak) {
						options += '<option value="' + durak.id + '" data-adi="' + durak.adi + '">' + durak.adi + '</option>';
					});
					$('#bindi-durak, #indi-durak').html(options);
				}
			}
		});
	}

	// Durak seçildiğinde adı güncelle
	$('#bindi-durak, #indi-durak').on('change', function() {
		var selected = $(this).find('option:selected');
		var durakAdi = selected.data('adi');
		var fieldId = $(this).attr('id');
		
		if (fieldId === 'bindi-durak') {
			$('#bindi-durak-adi').val(durakAdi);
		} else if (fieldId === 'indi-durak') {
			$('#indi-durak-adi').val(durakAdi);
		}
	});

	// Değerlendirme formu
	$('#servis-degerlendirme-form').on('submit', function(e) {
		e.preventDefault();
		var formData = $(this).serialize();

		$.ajax({
			url: servisYonetimi.ajax_url,
			type: 'POST',
			data: formData,
			success: function(response) {
				if (response.success) {
					alert(response.data.message);
					$('#servis-degerlendirme-form')[0].reset();
				} else {
					alert(response.data.message);
				}
			}
		});
	});

	// Tüm servisleri önceden yükle (performans için)
	var tumServisler = [];
	var servislerYuklendi = false;
	
	// Tab geçişleri için global değişken
	var currentTabBolge = ''; // Mevcut aktif tab'ın bölgesi
	
	// İlk yüklemede aktif tab'ı kontrol et
	var activeTab = $('.servis-tab.active');
	var initialBolge = activeTab.length ? activeTab.data('bolge') : '';
	
	// Eğer aktif tab yoksa, ilk tab'ı aktif et
	if (!activeTab.length) {
		var firstTab = $('.servis-tab').first();
		if (firstTab.length) {
			firstTab.addClass('active');
			initialBolge = firstTab.data('bolge');
		}
	}
	
	// İlk bölge değerini sakla
	if (initialBolge) {
		currentTabBolge = String(initialBolge).trim();
	}
	
	// PHP'den gelen servisleri hemen kullan (AJAX beklemeden)
	if (typeof phpServisler !== 'undefined' && phpServisler && phpServisler.length > 0) {
		// PHP'den gelen servisleri tüm servisler olarak kullan (AJAX çağrısı yapmadan)
		tumServisler = phpServisler;
		servislerYuklendi = true;
		
		// Servis numarasına göre sırala
		tumServisler.sort(function(a, b) {
			var aNo = String(a.servis_no || '');
			var bNo = String(b.servis_no || '');
			return aNo.localeCompare(bNo, 'tr', {numeric: true});
		});
		
		// TÜM servisleri DOM'a ekle (CSS filtreleme için - tüm bölgeler)
		displayServisler(tumServisler);
		
		// Sonra CSS ile aktif tab'a göre filtrele (anında)
		if (initialBolge) {
			filterServislerCSS(initialBolge, '');
		}
	} else {
		// PHP'den servis gelmediyse, AJAX ile yükle (fallback)
		var ajaxRequest = $.ajax({
			url: servisYonetimi.ajax_url,
			type: 'POST',
			cache: false, // Cache'i devre dışı bırak
			timeout: 15000, // 15 saniye timeout (daha uzun)
			data: {
				action: 'servis_frontend_arama',
				query: '',
				il_id: 0,
				ilce_id: 0,
				semt_id: 0,
				nonce: servisYonetimi.nonce,
				_t: Date.now() // Cache bypass için timestamp
			},
			success: function(response) {
				if (response && response.success && response.data && response.data.servisler) {
					tumServisler = response.data.servisler;
					servislerYuklendi = true;
					
					// Servis numarasına göre sırala
					if (tumServisler && tumServisler.length > 0) {
						tumServisler.sort(function(a, b) {
							var aNo = String(a.servis_no || '');
							var bNo = String(b.servis_no || '');
							return aNo.localeCompare(bNo, 'tr', {numeric: true});
						});
						
						// TÜM servisleri DOM'a ekle (CSS filtreleme için)
						displayServisler(tumServisler);
						
						// Sonra CSS ile aktif tab'a göre filtrele (anında)
						if (initialBolge) {
							filterServislerCSS(initialBolge, '');
						}
					} else {
						$('#servis-grid').html('<div class="servis-bos-mesaj"><p>Servis bulunamadı.</p></div>');
					}
				} else {
					$('#servis-grid').html('<div class="servis-bos-mesaj"><p>Servisler yüklenemedi.</p></div>');
				}
			},
			error: function(xhr, status, error) {
				if (status === 'timeout') {
					$('#servis-grid').html('<div class="servis-bos-mesaj"><p>Yükleme zaman aşımına uğradı. Sayfayı yenileyin.</p></div>');
				} else {
					$('#servis-grid').html('<div class="servis-bos-mesaj"><p>Bir hata oluştu.</p></div>');
				}
			}
		});
	}

	// Tab geçişleri - anında CSS ile göster/gizle (maksimum hız)
	var isTabProcessing = false;
	
	// Frontend Servis Listesi - Tabs
	$(document).on('click', '.servis-tab', function(e) {
		e.preventDefault();
		e.stopPropagation();
		
		var $tab = $(this);
		var bolge = $tab.data('bolge');
		if (bolge === undefined || bolge === null) {
			bolge = '';
		}
		
		// Zaten aktifse ve aynı bölgeyse, işlem yapma
		if ($tab.hasClass('active') && currentTabBolge === bolge) {
			return false;
		}
		
		// Eğer zaten işlem yapılıyorsa, yeni tıklamayı yok say
		if (isTabProcessing) {
			return false;
		}
		
		// İşlem başladı
		isTabProcessing = true;
		
		// Bölge değerini sakla (closure için)
		var targetBolge = String(bolge || '').trim();
		currentTabBolge = targetBolge;
		
		// Tab'ı hemen aktif et (görsel geri bildirim)
		$('.servis-tab').removeClass('active');
		$tab.addClass('active');
		
		// Tab değiştiğinde arama sorgusunu temizle
		var queryInput = document.getElementById('servis-arama-query');
		if (queryInput) {
			queryInput.value = '';
		}
		$('.servis-arama-temizle').hide();
		
		// HEMEN CSS ile filtrele (DOM manipülasyonu yok, sadece style değişikliği)
		// Anında filtrele - görsellerin kaybolmaması için tek döngüde işlem yap
		var grid = document.getElementById('servis-grid');
		if (grid) {
			var items = grid.querySelectorAll('.servis-grid-item');
			var bolgeLower = targetBolge ? String(targetBolge).trim().toLowerCase() : '';
			var visibleCount = 0;
			
			// Tek döngüde hem kontrol et hem göster/gizle (görseller kaybolmaz)
			for (var i = 0; i < items.length; i++) {
				var item = items[i];
				if (!item) continue;
				
				var itemBolge = item.getAttribute('data-bolge') || '';
				var itemBolgeLower = itemBolge ? String(itemBolge).trim().toLowerCase() : '';
				var shouldShow = !bolgeLower || itemBolgeLower === bolgeLower;
				
				// Sadece durum değiştiyse style'ı güncelle (performans için)
				var currentDisplay = item.style.display;
				if (shouldShow) {
					if (currentDisplay === 'none') {
						item.style.display = '';
					}
					visibleCount++;
				} else {
					if (currentDisplay !== 'none') {
						item.style.display = 'none';
					}
				}
			}
			
			// Boş mesaj kontrolü
			var bosMesaj = grid.querySelector('.servis-bos-mesaj');
			if (visibleCount === 0) {
				if (!bosMesaj) {
					var mesajDiv = document.createElement('div');
					mesajDiv.className = 'servis-bos-mesaj';
					mesajDiv.innerHTML = '<p>Servis bulunamadı.</p>';
					grid.appendChild(mesajDiv);
				} else {
					bosMesaj.style.display = '';
				}
			} else {
				if (bosMesaj) {
					bosMesaj.style.display = 'none';
				}
			}
		}
		
		// İşlem bitti
		isTabProcessing = false;
		
		// URL'i güncelle (asenkron - performans için)
		setTimeout(function() {
			var url = new URL(window.location);
			if (targetBolge) {
				url.searchParams.set('bolge', targetBolge);
			} else {
				url.searchParams.delete('bolge');
			}
			url.searchParams.delete('query');
			window.history.pushState({}, '', url);
		}, 0);
	});
	
	// CSS ile filtreleme (en hızlı - DOM manipülasyonu yok, sadece style değişikliği)
	function filterServislerCSS(bolge, query) {
		var grid = document.getElementById('servis-grid');
		if (!grid) return;
		
		var items = grid.querySelectorAll('.servis-grid-item');
		if (items.length === 0) return; // Eğer item yoksa çık
		
		// Bölge ve query değerlerini normalize et
		var bolgeLower = bolge ? String(bolge).trim().toLowerCase() : '';
		var queryLower = query ? String(query).toLowerCase().trim() : '';
		var visibleCount = 0;
		
		// Her item'ı kontrol et ve göster/gizle
		for (var i = 0; i < items.length; i++) {
			var item = items[i];
			if (!item) continue;
			
			var itemBolge = item.getAttribute('data-bolge') || '';
			var itemBolgeLower = itemBolge ? String(itemBolge).trim().toLowerCase() : '';
			var shouldShow = true;
			
			// Bölge filtresi - eğer bölge belirtilmişse ve eşleşmiyorsa gizle
			if (bolgeLower) {
				if (itemBolgeLower !== bolgeLower) {
					shouldShow = false;
				}
			}
			
			// Arama filtresi - eğer arama varsa ve eşleşmiyorsa gizle
			if (shouldShow && queryLower) {
				var itemText = item.getAttribute('data-search-text') || '';
				var itemTextLower = itemText ? String(itemText).toLowerCase() : '';
				if (itemTextLower.indexOf(queryLower) === -1) {
					shouldShow = false;
				}
			}
			
			// Göster/gizle (CSS ile - çok hızlı)
			if (shouldShow) {
				if (item.style.display === 'none') {
					item.style.display = '';
				}
				visibleCount++;
			} else {
				if (item.style.display !== 'none') {
					item.style.display = 'none';
				}
			}
		}
		
		// Eğer hiç görünür item yoksa mesaj göster
		var bosMesaj = grid.querySelector('.servis-bos-mesaj');
		if (visibleCount === 0) {
			if (!bosMesaj) {
				var mesajDiv = document.createElement('div');
				mesajDiv.className = 'servis-bos-mesaj';
				mesajDiv.innerHTML = '<p>Servis bulunamadı.</p>';
				grid.appendChild(mesajDiv);
			} else {
				bosMesaj.style.display = '';
			}
		} else {
			if (bosMesaj) {
				bosMesaj.style.display = 'none';
			}
		}
	}
	
	// Client-side filtreleme (AJAX sonrası DOM oluşturma için)
	function filterServislerClientSide(bolge) {
		// Eğer DOM'da item'lar varsa, CSS ile filtrele (çok daha hızlı - öncelikli)
		var grid = document.getElementById('servis-grid');
		if (grid && grid.querySelectorAll('.servis-grid-item').length > 0) {
			var queryInput = document.getElementById('servis-arama-query');
			var query = queryInput ? queryInput.value : '';
			filterServislerCSS(bolge, query);
			return;
		}
		
		// Eğer henüz yüklenmediyse ve DOM'da item yoksa, AJAX ile yükle
		if (!tumServisler || tumServisler.length === 0) {
			filterServisler(bolge);
			return;
		}
		
		// DOM'da yoksa, oluştur
		var filtered = [];
		var bolgeLower = '';
		var query = '';
		var queryLower = '';
		
		// Bölge kontrolü
		if (bolge && bolge !== '' && bolge !== null && bolge !== undefined) {
			bolgeLower = String(bolge).trim().toLowerCase();
		}
		
		// Arama sorgusu
		var queryInput = document.getElementById('servis-arama-query');
		if (queryInput) {
			query = queryInput.value || '';
			if (query) {
				queryLower = query.toLowerCase().trim();
			}
		}
		
		// Tek döngüde hem bölge hem arama filtresi uygula (daha hızlı)
		var servis, servisBolge, servisNo, match;
		for (var i = 0; i < tumServisler.length; i++) {
			servis = tumServisler[i];
			if (!servis) continue;
			
			// Bölge filtresi
			if (bolgeLower) {
				servisBolge = servis.hizmet_bolgesi ? String(servis.hizmet_bolgesi).trim().toLowerCase() : '';
				if (servisBolge !== bolgeLower) {
					continue; // Bölge eşleşmiyorsa atla
				}
			}
			
			// Arama filtresi
			if (queryLower) {
				match = false;
				
				// Hızlı kontroller (en yaygın alanlar önce)
				servisNo = servis.servis_no ? String(servis.servis_no).toLowerCase() : '';
				if (servisNo.indexOf(queryLower) > -1) {
					filtered.push(servis);
					continue;
				}
				
				// Diğer alanlar
				if ((servis.hizmet_bolgesi && String(servis.hizmet_bolgesi).toLowerCase().indexOf(queryLower) > -1) ||
					(servis.lokasyon && String(servis.lokasyon).toLowerCase().indexOf(queryLower) > -1) ||
					(servis.il_adi && String(servis.il_adi).toLowerCase().indexOf(queryLower) > -1) ||
					(servis.ilce_adi && String(servis.ilce_adi).toLowerCase().indexOf(queryLower) > -1) ||
					(servis.semt_adi && String(servis.semt_adi).toLowerCase().indexOf(queryLower) > -1) ||
					(servis.anahtar_kelimeler && String(servis.anahtar_kelimeler).toLowerCase().indexOf(queryLower) > -1)) {
					filtered.push(servis);
					continue;
				}
				
				// Güzergah kontrolü (en yavaş, en son)
				if (servis.guzergah_isimleri && Array.isArray(servis.guzergah_isimleri)) {
					for (var j = 0; j < servis.guzergah_isimleri.length; j++) {
						if (String(servis.guzergah_isimleri[j] || '').toLowerCase().indexOf(queryLower) > -1) {
							filtered.push(servis);
							match = true;
							break;
						}
					}
				}
				
				if (!match) continue; // Hiçbir alanda eşleşme yoksa atla
			} else {
				// Sadece bölge filtresi varsa direkt ekle
				filtered.push(servis);
			}
		}
		
		// Servis numarasına göre sırala (sadece gerekirse)
		if (filtered.length > 0) {
			filtered.sort(function(a, b) {
				var aNo = String(a.servis_no || '');
				var bNo = String(b.servis_no || '');
				return aNo.localeCompare(bNo, 'tr', {numeric: true});
			});
		}
		
		// Sonuçları göster
		displayServisler(filtered);
	}


	// Frontend Arama - Canlı arama (CSS filtreleme ile çok hızlı)
	var searchTimeout;
	$('#servis-arama-query').on('input', function() {
		clearTimeout(searchTimeout);
		searchTimeout = setTimeout(function() {
			performSearch();
		}, 150); // Debounce azaltıldı (CSS filtreleme çok hızlı)
	});

	$('#servis-frontend-arama-form').on('submit', function(e) {
		e.preventDefault();
		clearTimeout(searchTimeout);
		performSearch();
	});

	$('.servis-arama-temizle').on('click', function() {
		$('#servis-frontend-arama-form')[0].reset();
		$('.servis-arama-temizle').hide();
		performSearch();
	});

	function performSearch() {
		var query = $('#servis-arama-query').val();
		
		// İkon görünürlüğünü güncelle
		updateAramaIkonVisibility();
		
		if (query) {
			$('.servis-arama-temizle').show();
		} else {
			$('.servis-arama-temizle').hide();
		}

		// Aktif tab'ı al
		var activeTab = $('.servis-tab.active');
		var bolge = activeTab.length ? activeTab.data('bolge') : '';
		
		// DOM'da item'lar varsa CSS ile filtrele (çok daha hızlı - anında)
		var grid = document.getElementById('servis-grid');
		if (grid && grid.querySelectorAll('.servis-grid-item').length > 0) {
			filterServislerCSS(bolge, query);
			return;
		}

		// Eğer tüm servisler yüklendiyse ama DOM'da yoksa, client-side filtrele
		if (tumServisler.length > 0) {
			filterServislerClientSide(bolge);
			return;
		}

		// Değilse AJAX ile ara
		$.ajax({
			url: servisYonetimi.ajax_url,
			type: 'POST',
			cache: false, // Cache'i devre dışı bırak
			timeout: 10000, // 10 saniye timeout
			data: {
				action: 'servis_frontend_arama',
				query: query || '',
				il_id: 0,
				ilce_id: 0,
				semt_id: 0,
				nonce: servisYonetimi.nonce,
				_t: Date.now() // Cache bypass için timestamp
			},
			beforeSend: function() {
				$('#servis-grid').html('<div class="servis-bos-mesaj"><p>Aranıyor...</p></div>');
			},
			success: function(response) {
				if (response && response.success && response.data && response.data.servisler) {
					// Servis numarasına göre sırala
					var servisler = response.data.servisler;
					if (servisler && servisler.length > 0) {
						servisler.sort(function(a, b) {
							var aNo = String(a.servis_no || '');
							var bNo = String(b.servis_no || '');
							return aNo.localeCompare(bNo, 'tr', {numeric: true});
						});
						displayServisler(servisler);
					} else {
						$('#servis-grid').html('<div class="servis-bos-mesaj"><p>Servis bulunamadı.</p></div>');
					}
				} else {
					$('#servis-grid').html('<div class="servis-bos-mesaj"><p>Servis bulunamadı.</p></div>');
				}
			},
			error: function(xhr, status, error) {
				if (status === 'timeout') {
					$('#servis-grid').html('<div class="servis-bos-mesaj"><p>Arama zaman aşımına uğradı.</p></div>');
				} else {
					$('#servis-grid').html('<div class="servis-bos-mesaj"><p>Arama sırasında bir hata oluştu.</p></div>');
				}
			}
		});
	}

	function filterServisler(bolge) {
		// AJAX ile filtreleme (fallback - sadece PHP'den servis gelmediyse)
		// Artık PHP'den tüm servisler geldiği için bu fonksiyon çok nadiren çağrılacak
		var query = $('#servis-arama-query').val();
		
		$.ajax({
			url: servisYonetimi.ajax_url,
			type: 'POST',
			cache: false, // Cache'i devre dışı bırak
			timeout: 15000, // 15 saniye timeout (daha uzun)
			data: {
				action: 'servis_frontend_arama',
				query: query || '',
				il_id: 0,
				ilce_id: 0,
				semt_id: 0,
				nonce: servisYonetimi.nonce,
				_t: Date.now() // Cache bypass için timestamp
			},
			beforeSend: function() {
				$('#servis-grid').html('<div class="servis-bos-mesaj"><p>Yükleniyor...</p></div>');
			},
			success: function(response) {
				if (response && response.success && response.data && response.data.servisler) {
					// Tüm servisleri cache'le
					tumServisler = response.data.servisler;
					servislerYuklendi = true;
					
					// Servis numarasına göre sırala
					if (tumServisler && tumServisler.length > 0) {
						tumServisler.sort(function(a, b) {
							var aNo = String(a.servis_no || '');
							var bNo = String(b.servis_no || '');
							return aNo.localeCompare(bNo, 'tr', {numeric: true});
						});
						
						// TÜM servisleri DOM'a ekle (CSS filtreleme için)
						displayServisler(tumServisler);
						
						// Sonra CSS ile bölgeye göre filtrele
						if (bolge) {
							filterServislerCSS(bolge, query || '');
						}
					} else {
						$('#servis-grid').html('<div class="servis-bos-mesaj"><p>Servis bulunamadı.</p></div>');
					}
				} else {
					$('#servis-grid').html('<div class="servis-bos-mesaj"><p>Servis bulunamadı.</p></div>');
				}
			},
			error: function(xhr, status, error) {
				if (status === 'timeout') {
					$('#servis-grid').html('<div class="servis-bos-mesaj"><p>Yükleme zaman aşımına uğradı.</p></div>');
				} else {
					$('#servis-grid').html('<div class="servis-bos-mesaj"><p>Bir hata oluştu.</p></div>');
				}
			}
		});
	}

	function displayServisler(servisler) {
		if (servisler.length === 0) {
			var grid = document.getElementById('servis-grid');
			if (grid) {
				grid.innerHTML = '<div class="servis-bos-mesaj"><p>Servis bulunamadı.</p></div>';
			}
			return;
		}

		// Maksimum performans için innerHTML kullan (jQuery'den daha hızlı)
		var grid = document.getElementById('servis-grid');
		if (!grid) return;
		
		var html = '';
		var servis, guzergahText, lokasyonText, gorselHtml, searchText;
		
		// Döngü ile HTML string oluştur (en hızlı yöntem)
		for (var i = 0; i < servisler.length; i++) {
			servis = servisler[i];
			
			// Güzergah isimlerinin hepsi
			guzergahText = '';
			if (servis.guzergah_isimleri && servis.guzergah_isimleri.length > 0) {
				guzergahText = servis.guzergah_isimleri.join(' - ');
			}
			
			// İlçe - Semt bilgisi
			lokasyonText = '';
			if (servis.ilce_adi && servis.semt_adi) {
				lokasyonText = servis.ilce_adi + ' - ' + servis.semt_adi;
			} else if (servis.ilce_adi) {
				lokasyonText = servis.ilce_adi;
			} else if (servis.lokasyon) {
				lokasyonText = servis.lokasyon;
			}
			
			// Arama için metin (data attribute'da saklanacak)
			searchText = [
				servis.servis_no || '',
				servis.hizmet_bolgesi || '',
				servis.lokasyon || '',
				servis.il_adi || '',
				servis.ilce_adi || '',
				servis.semt_adi || '',
				servis.anahtar_kelimeler || '',
				guzergahText
			].join(' ').toLowerCase();
			
			// Görsel HTML
			gorselHtml = servis.gorsel 
				? '<div class="servis-gorsel"><img src="' + servis.gorsel + '" alt="' + (servis.servis_no || '') + '"></div>'
				: '';
			
			// HTML string oluştur - data attribute'lar ile bölge ve arama metni ekle
			html += '<div class="servis-grid-item" data-servis-id="' + servis.id + '" data-bolge="' + (servis.hizmet_bolgesi || '') + '" data-search-text="' + searchText.replace(/"/g, '&quot;') + '">';
			html += gorselHtml;
			html += '<div class="servis-bilgi">';
			html += '<h3 class="servis-adi">' + (servis.servis_no || '') + ' - ' + (servis.hizmet_bolgesi || '') + '</h3>';
			if (lokasyonText) {
				html += '<div class="servis-lokasyon">' + lokasyonText + '</div>';
			}
			if (guzergahText) {
				html += '<div class="servis-guzergah">' + guzergahText + '</div>';
			}
			html += '</div></div>';
		}
		
		// Tek seferde DOM'a ekle (en hızlı)
		grid.innerHTML = html;
	}


	$('.servis-modal-close, .servis-modal-overlay').on('click', function() {
		$('#servis-detay-modal, #talep-olustur-modal').hide();
	});

	// Talep Oluştur Modal - Hızlı yükleme için cache
	var talepFormCache = null;
	var talepFormCaches = {}; // Tüm form tipleri için cache
	var currentTalepTipi = '';
	var talepFormLoading = false;
	var talepFormPreloading = {}; // Hangi formlar yükleniyor

	// Sayfa yüklendiğinde form tiplerini önceden yükle (arka planda)
	// Tip seçim sayfası artık HTML'de gömülü, sadece form tiplerini yükle
	$(document).ready(function() {
		// Sadece modal varsa form tiplerini önceden yükle
		if ( $('#talep-olustur-modal').length > 0 ) {
			// Tip seçim sayfasını cache'le (HTML'de zaten var)
			var tipSecimHTML = $('#talep-olustur-icerik').html();
			if ( tipSecimHTML && tipSecimHTML.indexOf('talep-tip-secim') !== -1 ) {
				talepFormCache = tipSecimHTML;
			}
			// Form tiplerini önceden yükle
			preloadAllTalepForms();
		}
	});

	// Tüm form tiplerini önceden yükle
	function preloadAllTalepForms() {
		// Tip seçim sayfası
		if ( !talepFormCache && !talepFormLoading ) {
			preloadTalepForm('');
		}
		
		// Tüm form tipleri
		var formTipleri = ['servis_kayit', 'servis_degisiklik', 'gunluk_servis', 'diger'];
		formTipleri.forEach(function(tip) {
			if ( !talepFormCaches[tip] && !talepFormPreloading[tip] ) {
				preloadTalepForm(tip);
			}
		});
	}

	// Önceden yükleme fonksiyonu (arka planda, kullanıcı görmez)
	function preloadTalepForm(talepTipi) {
		var cacheKey = talepTipi || 'tip_secim';
		
		// Zaten yükleniyorsa veya cache'de varsa atla
		if ( talepTipi ) {
			if ( talepFormPreloading[talepTipi] || talepFormCaches[talepTipi] ) {
				return;
			}
			talepFormPreloading[talepTipi] = true;
		} else {
			if ( talepFormLoading || talepFormCache ) {
				return;
			}
			talepFormLoading = true;
		}
		
		$.ajax({
			url: servisYonetimi.ajax_url,
			type: 'POST',
			data: {
				action: 'servis_frontend_talep_form',
				nonce: servisYonetimi.nonce,
				talep_tipi: talepTipi || '',
				_t: Date.now()
			},
			timeout: 10000, // 10 saniye timeout (backend işlemleri için yeterli süre)
			cache: false,
			success: function(response) {
				if (response && response.success) {
					if ( talepTipi ) {
						talepFormCaches[talepTipi] = response.data.html;
					} else {
						talepFormCache = response.data.html;
					}
				}
				if ( talepTipi ) {
					talepFormPreloading[talepTipi] = false;
				} else {
					talepFormLoading = false;
				}
			},
			error: function() {
				if ( talepTipi ) {
					talepFormPreloading[talepTipi] = false;
				} else {
					talepFormLoading = false;
				}
			}
		});
	}

	$('#talep-olustur-buton, #talep-olustur-buton-detay').on('click', function() {
		// Tip seçim sayfası zaten HTML'de gömülü, sadece modal'ı göster
		$('#talep-olustur-modal').show();
		// Tip seçim sayfasına geri dön (eğer form açıksa)
		if ( currentTalepTipi ) {
			loadTalepForm(''); // Boş string = tip seçim sayfası
		}
		initTalepFormHandlers();
	});

	function loadTalepForm(talepTipi) {
		// Tip seçim sayfası için - zaten HTML'de var, sadece göster
		if ( !talepTipi ) {
			// Tip seçim sayfasını göster (HTML'de zaten var)
			var tipSecimHTML = $('#talep-olustur-icerik').html();
			// Eğer tip seçim sayfası değilse, geri yükle
			if ( tipSecimHTML.indexOf('talep-tip-secim') === -1 ) {
				// Sayfadan tip seçim HTML'ini al (ilk yüklemede)
				if ( !talepFormCache ) {
					talepFormCache = $('#talep-olustur-icerik').html();
				}
				$('#talep-olustur-icerik').html(talepFormCache);
			}
			currentTalepTipi = '';
			initTalepFormHandlers();
			return;
		}
		
		// Önce sayfada gizli olarak yüklenmiş formu kontrol et
		var $cachedForm = $('#talep-form-cache [data-form-type="' + talepTipi + '"]');
		if ( $cachedForm.length > 0 ) {
			// Gizli formdan içeriği al ve göster
			var formHTML = $cachedForm.html();
			$('#talep-olustur-icerik').html(formHTML);
			currentTalepTipi = talepTipi;
			
			// Cache'e kaydet
			talepFormCaches[talepTipi] = formHTML;
			
			initTalepFormHandlers();
			return;
		}
		
		// Sayfada yoksa cache'den yükle
		if ( talepFormCaches[talepTipi] ) {
			$('#talep-olustur-icerik').html(talepFormCaches[talepTipi]);
			currentTalepTipi = talepTipi;
			initTalepFormHandlers();
			return;
		}
		
		// Cache yoksa AJAX ile yükle (fallback)
		// Hızlı yükleme için minimal loading göstergesi
		$('#talep-olustur-icerik').html('<div style="text-align: center; padding: 40px;"><div style="display: inline-block; width: 40px; height: 40px; border: 4px solid #f3f4f6; border-top-color: var(--servis-primary); border-radius: 50%; animation: spin 0.8s linear infinite;"></div></div>');

		// AJAX isteği
		var ajaxData = {
			action: 'servis_frontend_talep_form',
			nonce: servisYonetimi.nonce,
			talep_tipi: talepTipi || '',
			_t: Date.now()
		};

		$.ajax({
			url: servisYonetimi.ajax_url,
			type: 'POST',
			data: ajaxData,
			timeout: 20000, // 20 saniye timeout (artırıldı)
			cache: false,
			success: function(response) {
				if (response && response.success) {
					var html = response.data.html;
					$('#talep-olustur-icerik').html(html);
					
					// Cache'le
					if ( talepTipi ) {
						talepFormCaches[talepTipi] = html;
					} else {
						talepFormCache = html;
					}
					
					currentTalepTipi = talepTipi || '';
					
					// Form submit handler'larını ekle
					initTalepFormHandlers();
				} else {
					var errorMsg = (response && response.data && response.data.message) ? response.data.message : 'Form yüklenemedi.';
					$('#talep-olustur-icerik').html('<p style="color: #dc2626; text-align: center; padding: 20px;">' + errorMsg + '</p>');
				}
			},
			error: function(xhr, status, error) {
				var errorMsg = 'Bir hata oluştu. Lütfen tekrar deneyin.';
				if (status === 'timeout') {
					errorMsg = 'İstek zaman aşımına uğradı. Lütfen tekrar deneyin.';
				} else if (xhr.status === 403) {
					errorMsg = 'Güvenlik kontrolü başarısız. Sayfayı yenileyip tekrar deneyin.';
				} else if (xhr.status === 500) {
					errorMsg = 'Sunucu hatası. Lütfen daha sonra tekrar deneyin.';
				}
				$('#talep-olustur-icerik').html('<p style="color: #dc2626; text-align: center; padding: 20px;">' + errorMsg + '</p>');
			}
		});
	}

	// Talep tipi seçimi (hem modal hem sayfa içinde çalışır)
	$(document).on('click', '.talep-tip-option', function(e) {
		// Radio button'u işaretle
		var $radio = $(this).find('input[type="radio"]');
		$radio.prop('checked', true);
		
		var tip = $(this).data('tip');
		if (tip) {
			// Eğer modal varsa modal'da göster, yoksa sayfa içinde göster
			if ($('#talep-olustur-modal').length > 0) {
				loadTalepForm(tip);
			} else {
				// Sayfa içinde direkt formu yükle
				loadTalepFormPage(tip);
			}
		}
	});
	
	// Radio button değişikliği
	$(document).on('change', '.talep-tip-option input[type="radio"]', function() {
		var tip = $(this).val();
		if (tip) {
			if ($('#talep-olustur-modal').length > 0) {
				loadTalepForm(tip);
			} else {
				loadTalepFormPage(tip);
			}
		}
	});
	
	// Sayfa içinde form yükleme (modal olmadan)
	function loadTalepFormPage(talepTipi) {
		var $content = $('.servis-talep-page-content');
		$content.html('<div style="text-align: center; padding: 40px;"><div style="display: inline-block; width: 40px; height: 40px; border: 4px solid #f3f4f6; border-top-color: var(--servis-primary); border-radius: 50%; animation: spin 0.8s linear infinite;"></div></div>');
		
		$.ajax({
			url: servisYonetimi.ajax_url,
			type: 'POST',
			data: {
				action: 'servis_frontend_talep_form',
				nonce: servisYonetimi.nonce,
				talep_tipi: talepTipi || '',
				_t: Date.now()
			},
			timeout: 5000,
			success: function(response) {
				if (response.success) {
					$content.html(response.data.html);
					initTalepFormHandlers();
				} else {
					$content.html('<p style="color: #dc2626; text-align: center; padding: 20px;">Form yüklenemedi.</p>');
				}
			},
			error: function() {
				$content.html('<p style="color: #dc2626; text-align: center; padding: 20px;">Bir hata oluştu. Lütfen tekrar deneyin.</p>');
			}
		});
	}

	// Geri butonu
	$(document).on('click', '.talep-form-geri', function() {
		loadTalepForm(); // Tip seçim sayfasına dön
	});

	// Form submit handler'ları
	function initTalepFormHandlers() {
		// Servis Kayıt
		$('#talep-form-servis-kayit').off('submit').on('submit', function(e) {
			e.preventDefault();
			submitTalepForm($(this));
		});

		// Servis Değişikliği
		$('#talep-form-servis-degisiklik').off('submit').on('submit', function(e) {
			e.preventDefault();
			submitTalepForm($(this));
		});

		// Günlük Servis
		$('#talep-form-gunluk-servis').off('submit').on('submit', function(e) {
			e.preventDefault();
			
			// Tarih validasyonu
			var baslangicTarihi = $('#kullanim_baslangic_tarihi').val();
			var bitisTarihi = $('#kullanim_bitis_tarihi').val();
			
			if ( baslangicTarihi && bitisTarihi ) {
				var baslangic = new Date(baslangicTarihi);
				var bitis = new Date(bitisTarihi);
				
				if ( bitis < baslangic ) {
					alert('Bitiş tarihi başlangıç tarihinden önce olamaz.');
					return;
				}
			}
			
			submitTalepForm($(this));
		});
		
		// Tarih değiştiğinde bitiş tarihinin minimum değerini güncelle
		$(document).on('change', '#kullanim_baslangic_tarihi', function() {
			var baslangicTarihi = $(this).val();
			if ( baslangicTarihi ) {
				$('#kullanim_bitis_tarihi').attr('min', baslangicTarihi);
			}
		});

		// Diğer
		$('#talep-form-diger').off('submit').on('submit', function(e) {
			e.preventDefault();
			submitTalepForm($(this));
		});

		// Düzenleme formu
		$('#talep-form-duzenle').off('submit').on('submit', function(e) {
			e.preventDefault();
			submitTalepGuncelle($(this));
		});

		// İptal butonu (düzenleme formunda)
		$('.talep-form-iptal-btn').off('click').on('click', function() {
			$('#talep-olustur-modal').hide();
		});
	}

	// Form gönderme
	function submitTalepForm($form) {
		// Form kontrolü
		if ( ! $form || $form.length === 0 ) {
			alert('Form bulunamadı. Lütfen sayfayı yenileyip tekrar deneyin.');
			return;
		}
		
		var $submitBtn = $form.find('button[type="submit"]');
		var originalText = $submitBtn.text();
		var $formContainer = $form.closest('.talep-form-container, .servis-modal-body');
		
		// ÖNEMLİ: Form verilerini serialize etmeden ÖNCE al (disabled olmadan)
		var formData = $form.serialize();
		
		// Form verisi boşsa hata ver
		if ( ! formData || formData.trim() === '' ) {
			alert('Form verileri alınamadı. Lütfen tüm alanları doldurup tekrar deneyin.');
			return;
		}
		
		// Butonu devre dışı bırak
		$submitBtn.prop('disabled', true).text('Gönderiliyor...');
		
		// Tüm form alanlarını devre dışı bırak (serialize'dan SONRA)
		$form.find('input, select, textarea, button').prop('disabled', true);
		
		// Loading overlay ekle
		var $loadingOverlay = $('<div class="talep-loading-overlay" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(255, 255, 255, 0.9); z-index: 1000; display: flex; align-items: center; justify-content: center; border-radius: 8px;"><div class="talep-spinner" style="width: 40px; height: 40px; border: 4px solid #f3f4f6; border-top-color: var(--servis-primary, #19468D); border-radius: 50%; animation: spin 0.8s linear infinite;"></div></div>');
		
		// Form container'a position relative ekle ve overlay ekle
		$formContainer.css('position', 'relative');
		$formContainer.append($loadingOverlay);
		
		// Formu blur efekti ile disable et
		$form.css({
			'filter': 'blur(2px)',
			'opacity': '0.6',
			'pointer-events': 'none'
		});
		
		$.ajax({
			url: servisYonetimi.ajax_url,
			type: 'POST',
			data: formData,
			timeout: 30000,
			dataType: 'json',
			success: function(response) {
				// Loading overlay'i kaldır
				$('.talep-loading-overlay').fadeOut(200, function() {
					$(this).remove();
				});
				
				// Response kontrolü
				if ( ! response ) {
					// Blur ve opacity'yi kaldır
					$form.css({
						'filter': 'none',
						'opacity': '1',
						'pointer-events': 'auto'
					});
					
					// Form alanlarını tekrar aktif et
					$form.find('input, select, textarea, button').prop('disabled', false);
					
					alert('Sunucudan geçersiz yanıt alındı. Lütfen tekrar deneyin.');
					$submitBtn.prop('disabled', false).text(originalText);
					return;
				}
				
				if (response && response.success) {
					$('#talep-olustur-icerik').html(
						'<div style="text-align: center; padding: 40px 20px;">' +
						'<div style="color: #059669; font-size: 48px; margin-bottom: 20px;">✓</div>' +
						'<h3 style="color: #059669; margin-bottom: 10px;">' + (response.data && response.data.message ? response.data.message : 'Talebiniz alındı.') + '</h3>' +
						'<p style="color: #6b7280; margin-bottom: 20px;">Talebiniz alındı. En kısa sürede değerlendirilecektir.</p>' +
						'<button type="button" class="talep-form-kapat" style="background: var(--servis-primary); color: #fff; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer;">Kapat</button>' +
						'</div>'
					);
					
					// Cache'i temizle
					talepFormCache = null;
					currentTalepTipi = '';
				} else {
					// Blur ve opacity'yi kaldır
					$form.css({
						'filter': 'none',
						'opacity': '1',
						'pointer-events': 'auto'
					});
					
					// Form alanlarını tekrar aktif et
					$form.find('input, select, textarea, button').prop('disabled', false);
					
					var errorMsg = 'Bir hata oluştu.';
					if (response && response.data && response.data.message) {
						errorMsg = response.data.message;
					} else if (response && response.message) {
						errorMsg = response.message;
					}
					
					alert(errorMsg);
					$submitBtn.prop('disabled', false).text(originalText);
				}
			},
			error: function(xhr, status, error) {
				// Loading overlay'i kaldır
				$('.talep-loading-overlay').fadeOut(200, function() {
					$(this).remove();
				});
				
				// Blur ve opacity'yi kaldır
				$form.css({
					'filter': 'none',
					'opacity': '1',
					'pointer-events': 'auto'
				});
				
				// Form alanlarını tekrar aktif et
				$form.find('input, select, textarea, button').prop('disabled', false);
				
				// Daha detaylı hata mesajı
				var errorMsg = 'Talebiniz gönderilirken bir hata oluştu. Lütfen tekrar deneyin.';
				
				if (status === 'timeout') {
					errorMsg = 'İstek zaman aşımına uğradı. Lütfen tekrar deneyin.';
				} else if (xhr.status === 403) {
					errorMsg = 'Güvenlik kontrolü başarısız. Sayfayı yenileyip tekrar deneyin.';
				} else if (xhr.status === 500) {
					errorMsg = 'Sunucu hatası. Lütfen daha sonra tekrar deneyin.';
					// PHP hatası varsa göster
					if (xhr.responseText && xhr.responseText.indexOf('Parse error') !== -1) {
						errorMsg = 'Sunucu hatası: Parse error. Lütfen yöneticiye bildirin.';
					}
				} else if (xhr.status === 0) {
					errorMsg = 'Sunucuya bağlanılamadı. İnternet bağlantınızı kontrol edin.';
				} else if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
					errorMsg = xhr.responseJSON.data.message;
				} else if (xhr.responseText) {
					// PHP hatası varsa göster
					try {
						var response = JSON.parse(xhr.responseText);
						if (response.data && response.data.message) {
							errorMsg = response.data.message;
						}
					} catch(e) {
						// JSON parse edilemezse, HTML response olabilir (PHP fatal error)
						if (xhr.responseText.indexOf('Fatal error') !== -1 || xhr.responseText.indexOf('Parse error') !== -1) {
							errorMsg = 'Sunucu hatası tespit edildi. Lütfen yöneticiye bildirin.';
						}
					}
				}
				
				alert(errorMsg);
				$submitBtn.prop('disabled', false).text(originalText);
			}
		});
	}

	// Kapat butonu
	$(document).on('click', '.talep-form-kapat', function() {
		$('#talep-olustur-modal').hide();
		talepFormCache = null;
		currentTalepTipi = '';
	});

	// Talep güncelleme
	function submitTalepGuncelle($form) {
		var $submitBtn = $form.find('button[type="submit"]');
		var originalText = $submitBtn.text();
		$submitBtn.prop('disabled', true).text('Güncelleniyor...');

		$.ajax({
			url: servisYonetimi.ajax_url,
			type: 'POST',
			data: $form.serialize(),
			timeout: 30000,
			success: function(response) {
				if (response.success) {
					alert(response.data.message);
					location.reload();
				} else {
					alert(response.data.message || 'Bir hata oluştu.');
					$submitBtn.prop('disabled', false).text(originalText);
				}
			},
			error: function() {
				alert('Talebiniz güncellenirken bir hata oluştu. Lütfen tekrar deneyin.');
				$submitBtn.prop('disabled', false).text(originalText);
			}
		});
	}

	// Servis detay - sayfaya yönlendir
	$(document).on('click', '.servis-grid-item', function(e) {
		e.preventDefault();
		e.stopPropagation();
		
		var $item = $(this);
		var servisId = $item.data('servis-id');
		
		if (!servisId) {
			console.warn('Servis ID bulunamadı');
			return;
		}
		
		// Servis detay sayfasına git
		var baseUrl = '';
		if (typeof servisYonetimi !== 'undefined' && servisYonetimi.detay_url) {
			baseUrl = servisYonetimi.detay_url;
		} else {
			// Mevcut sayfanın URL'ini kullan (query string olmadan)
			var currentUrl = window.location.href;
			baseUrl = currentUrl.split('?')[0].split('#')[0];
		}
		
		// URL'den mevcut query string'i temizle ve yeni servis_id ekle
		var detayUrl = baseUrl;
		// Eğer baseUrl zaten query string içeriyorsa, sadece servis_id ekle
		if (detayUrl.indexOf('?') > -1) {
			detayUrl += '&servis_id=' + encodeURIComponent(servisId);
		} else {
			detayUrl += '?servis_id=' + encodeURIComponent(servisId);
		}
		
		// Yönlendir
		window.location.href = detayUrl;
	});

	// Taleplerim sayfası - İptal ve Düzenle
	$(document).on('click', '.servis-talep-iptal', function() {
		if ( !confirm('Talebinizi iptal etmek istediğinizden emin misiniz?') ) {
			return;
		}

		var $btn = $(this);
		var talepId = $btn.data('talep-id');
		var nonce = $btn.data('nonce');
		var originalText = $btn.text();
		$btn.prop('disabled', true).text('İptal ediliyor...');

		$.ajax({
			url: servisYonetimi.ajax_url,
			type: 'POST',
			data: {
				action: 'servis_talep_iptal',
				talep_id: talepId,
				nonce: nonce
			},
			success: function(response) {
				if (response.success) {
					alert(response.data.message);
					location.reload();
				} else {
					alert(response.data.message || 'Bir hata oluştu.');
					$btn.prop('disabled', false).text(originalText);
				}
			},
			error: function() {
				alert('İşlem sırasında bir hata oluştu.');
				$btn.prop('disabled', false).text(originalText);
			}
		});
	});

	$(document).on('click', '.servis-talep-duzenle', function() {
		var $btn = $(this);
		var talepId = $btn.data('talep-id');
		$btn.prop('disabled', true).text('Yükleniyor...');

		$.ajax({
			url: servisYonetimi.ajax_url,
			type: 'POST',
			data: {
				action: 'servis_talep_duzenle_form',
				talep_id: talepId,
				nonce: servisYonetimi.nonce
			},
			success: function(response) {
				if (response.success) {
					// Modal aç ve formu göster
					$('#talep-olustur-modal').show();
					$('#talep-olustur-icerik').html(response.data.html);
					initTalepFormHandlers();
				} else {
					alert(response.data.message || 'Form yüklenemedi.');
					$btn.prop('disabled', false).text('Düzenle');
				}
			},
			error: function() {
				alert('Form yüklenirken bir hata oluştu.');
				$btn.prop('disabled', false).text('Düzenle');
			}
		});
	});
});

