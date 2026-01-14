jQuery(document).ready(function($) {
	// Servis silme
	$(document).on('click', '.servis-sil', function(e) {
		e.preventDefault();
		if (!confirm(servisYonetimi.i18n.confirm_delete)) return;

		var $btn = $(this);
		var id = $btn.data('id');
		var nonce = $btn.data('nonce');

		$.ajax({
			url: servisYonetimi.ajax_url,
			type: 'POST',
			data: {
				action: 'servis_sil',
				id: id,
				nonce: nonce
			},
			success: function(response) {
				if (response.success) {
					$btn.closest('tr').fadeOut(function() {
						$(this).remove();
					});
				} else {
					alert(response.data.message || servisYonetimi.i18n.error);
				}
			}
		});
	});

	// Talep onaylama
	$(document).on('click', '.talep-onayla', function(e) {
		e.preventDefault();
		var $btn = $(this);
		var id = $btn.data('id');
		var nonce = $btn.data('nonce');

		$.ajax({
			url: servisYonetimi.ajax_url,
			type: 'POST',
			data: {
				action: 'talep_onayla',
				talep_id: id,
				nonce: nonce
			},
			success: function(response) {
				if (response.success) {
					location.reload();
				} else {
					alert(response.data.message || servisYonetimi.i18n.error);
				}
			}
		});
	});

	// Talep reddetme
	$(document).on('click', '.talep-reddet', function(e) {
		e.preventDefault();
		if (!confirm(servisYonetimi.i18n.confirm_cancel)) return;

		var $btn = $(this);
		var id = $btn.data('id');
		var nonce = $btn.data('nonce');

		$.ajax({
			url: servisYonetimi.ajax_url,
			type: 'POST',
			data: {
				action: 'talep_reddet',
				talep_id: id,
				nonce: nonce
			},
			success: function(response) {
				if (response.success) {
					location.reload();
				} else {
					alert(response.data.message || servisYonetimi.i18n.error);
				}
			}
		});
	});

	// Talep silme
	$(document).on('click', '.talep-sil', function(e) {
		e.preventDefault();
		if (!confirm('Bu talebi silmek istediğinizden emin misiniz? Bu işlem geri alınamaz.')) return;

		var $btn = $(this);
		var id = $btn.data('id');
		var nonce = $btn.data('nonce');

		$btn.prop('disabled', true).text('Siliniyor...');

		$.ajax({
			url: servisYonetimi.ajax_url,
			type: 'POST',
			data: {
				action: 'talep_sil',
				talep_id: id,
				nonce: nonce
			},
			success: function(response) {
				if (response.success) {
					// Kartı kaldır
					$btn.closest('.servis-talep-card').fadeOut(300, function() {
						$(this).remove();
					});
				} else {
					alert(response.data.message || servisYonetimi.i18n.error);
					$btn.prop('disabled', false).text('Sil');
				}
			},
			error: function() {
				alert('Bir hata oluştu. Lütfen tekrar deneyin.');
				$btn.prop('disabled', false).text('Sil');
			}
		});
	});

	// Talep mesaj gönderme
	$(document).on('click', '.talep-mesaj-gonder', function(e) {
		e.preventDefault();
		var $btn = $(this);
		var talepId = $btn.data('id');
		var nonce = $btn.data('nonce');
		var $textarea = $('#talep_mesaj_' + talepId);
		var mesaj = $.trim($textarea.val());

		if (!mesaj) {
			alert('Lütfen mesaj giriniz.');
			return;
		}

		var originalText = $btn.text();
		$btn.prop('disabled', true).text('Gönderiliyor...');

		$.ajax({
			url: servisYonetimi.ajax_url,
			type: 'POST',
			data: {
				action: 'talep_mesaj_gonder',
				talep_id: talepId,
				mesaj: mesaj,
				nonce: nonce
			},
			success: function(response) {
				if (response.success) {
					$textarea.val('');
					// Mesaj geçmişini güncelle
					if (response.data && response.data.html) {
						var $gecmisContainer = $('#talep_mesaj_gecmisi_' + talepId).find('div[style*="max-height"]');
						if ($gecmisContainer.length) {
							// Boş durum mesajını kaldır
							$gecmisContainer.find('div[style*="text-align: center"]').remove();
							// Yeni mesajı en üste ekle
							var $newMessage = $(response.data.html);
							$gecmisContainer.prepend($newMessage);
							// Scroll'u en üste al
							$gecmisContainer.scrollTop(0);
						} else {
							// Geçmiş container yoksa, sayfayı yenile
							location.reload();
						}
					} else {
						location.reload();
					}
				} else {
					alert(response.data.message || 'Mesaj gönderilemedi.');
					$btn.prop('disabled', false).text(originalText);
				}
			},
			error: function() {
				alert('Bir hata oluştu. Lütfen tekrar deneyin.');
				$btn.prop('disabled', false).text(originalText);
			}
		});
	});

	// Media upload
	$(document).on('click', '.servis-media-upload', function(e) {
		e.preventDefault();
		var $btn = $(this);
		var target = $btn.data('target');
		if (!target) {
			console.error('Target bulunamadi');
			return;
		}
		
		var $targetInput = $('#' + target);
		if (!$targetInput.length) {
			console.error('Input bulunamadi:', target);
			return;
		}
		
		// Eğer wp.media yüklenmemişse, yükle
		if (typeof wp === 'undefined' || typeof wp.media === 'undefined') {
			alert('Medya kütüphanesi yüklenemedi. Sayfayı yenileyin.');
			return;
		}

		var frame = wp.media({
			title: 'Görsel Seç',
			button: { text: 'Seç' },
			library: { type: 'image' },
			multiple: false
		});

		// Mevcut görsel varsa seçili göster
		var currentId = $targetInput.val();
		if (currentId) {
			frame.on('open', function() {
				var selection = frame.state().get('selection');
				var attachment = wp.media.attachment(currentId);
				if (attachment && attachment.fetch) {
					attachment.fetch().done(function() {
						selection.add(attachment);
					});
				} else {
					selection.add(wp.media.attachment(currentId));
				}
			});
		}

		frame.on('select', function() {
			var selection = frame.state().get('selection');
			if (!selection || !selection.first) {
				console.error('Selection bulunamadi');
				return;
			}
			
			var attachment = selection.first().toJSON();
			if (!attachment || !attachment.id) {
				console.error('Attachment bulunamadi');
				return;
			}
			
			var attachmentId = attachment.id;
			
			// Input'a ID'yi yaz
			$targetInput.val(attachmentId);
			
			// Preview container'ı bul - tüm _ karakterlerini - ile değiştir
			var targetId = target.replace(/_/g, '-');
			var $previewContainer = $('#' + target + '-preview, #' + targetId + '-preview');
			
			// Önceki görseli kaldır
			if ($previewContainer && $previewContainer.length) {
				$previewContainer.empty();
			} else {
				// TD içindeki img'leri kaldır
				var $td = $targetInput.closest('td');
				if ($td && $td.length) {
					$td.find('img').remove();
				}
			}
			
			// Yeni görseli ekle
			var imageUrl = attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium.url : (attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url);
			var img = $('<img>').attr('src', imageUrl)
				.attr('alt', attachment.alt || '')
				.css({
					'max-width': '200px',
					'height': 'auto',
					'display': 'block',
					'margin-bottom': '12px',
					'border-radius': '6px',
					'border': '2px solid #e3e7f4',
					'box-shadow': '0 2px 4px rgba(0,0,0,.1)'
				});
			
			// Preview container'a ekle
			if ($previewContainer && $previewContainer.length) {
				$previewContainer.append(img);
			} else {
				// TD içine ekle
				var $td = $targetInput.closest('td');
				if ($td && $td.length) {
					// Preview div'i varsa oraya, yoksa input'tan önce ekle
					var $existingPreview = $td.find('div[id*="preview"]');
					if ($existingPreview.length) {
						$existingPreview.append(img);
					} else {
						$targetInput.before(img);
					}
				}
			}
			
			// Kaldır butonunu göster
			$btn.siblings('.servis-media-remove').show();
		});

		frame.open();
	});

	$(document).on('click', '.servis-media-remove', function(e) {
		e.preventDefault();
		var $btn = $(this);
		var target = $btn.data('target');
		var $targetInput = $('#' + target);
		var $previewContainer = $targetInput.closest('td');
		
		$targetInput.val('');
		
		// Görsel önizlemesini kaldır - tüm _ karakterlerini - ile değiştir
		var targetId = target.replace(/_/g, '-');
		var $preview = $('#' + target + '-preview, #' + targetId + '-preview, #gorsel-preview');
		if ($preview.length) {
			$preview.empty();
		} else {
			$previewContainer.find('img').remove();
		}
		
		$btn.hide();
	});

	// Araç ve sürücü silme
	$(document).on('click', '.arac-sil, .surucu-sil', function(e) {
		e.preventDefault();
		if (!confirm('Bu kaydı silmek istediğinizden emin misiniz?')) return;

		var $btn = $(this);
		var id = $btn.data('id');
		var nonce = $btn.data('nonce');
		var action = $btn.hasClass('arac-sil') ? 'arac_sil' : 'surucu_sil';

		$.ajax({
			url: servisYonetimi.ajax_url,
			type: 'POST',
			data: {
				action: action,
				id: id,
				nonce: nonce
			},
			success: function(response) {
				if (response.success) {
					$btn.closest('.servis-list-card').fadeOut(function() {
						$(this).remove();
					});
				} else {
					alert(response.data.message || 'Bir hata oluştu.');
				}
			},
			error: function() {
				alert('Bir hata oluştu.');
			}
		});
	});

	// Servis tipi değiştiğinde gidiş/dönüş alanlarını göster/gizle
	function updateServisTipiAlanlari() {
		var servis_tipi = $('#servis_tipi').val();
		// Yeni ID'ler ile doğrudan seçim yap
		var $gidisBox = $('#gidis-arac-surucu-box');
		var $donusBox = $('#donus-arac-surucu-box');
		
		// Fallback olarak eski yöntemi de dene
		if (!$gidisBox.length) {
			$gidisBox = $('#gidis_arac_id').closest('.postbox');
		}
		if (!$donusBox.length) {
			$donusBox = $('#donus_arac_id').closest('.postbox');
		}
		
		if (servis_tipi === 'gidis') {
			if ($gidisBox.length) $gidisBox.show();
			if ($donusBox.length) $donusBox.hide();
			// Gidiş bilgilerini güncelle
			if (typeof updateGidisAracBilgileri === 'function') updateGidisAracBilgileri();
			if (typeof updateGidisSurucuBilgileri === 'function') updateGidisSurucuBilgileri();
		} else if (servis_tipi === 'donus') {
			if ($gidisBox.length) $gidisBox.hide();
			if ($donusBox.length) $donusBox.show();
			// Dönüş bilgilerini güncelle
			if (typeof updateDonusAracBilgileri === 'function') updateDonusAracBilgileri();
			if (typeof updateDonusSurucuBilgileri === 'function') updateDonusSurucuBilgileri();
		} else if (servis_tipi === 'cift') {
			if ($gidisBox.length) $gidisBox.show();
			if ($donusBox.length) $donusBox.show();
			// Her ikisini de güncelle
			if (typeof updateGidisAracBilgileri === 'function') updateGidisAracBilgileri();
			if (typeof updateGidisSurucuBilgileri === 'function') updateGidisSurucuBilgileri();
			if (typeof updateDonusAracBilgileri === 'function') updateDonusAracBilgileri();
			if (typeof updateDonusSurucuBilgileri === 'function') updateDonusSurucuBilgileri();
		}
	}
	
	$(document).on('change', '#servis_tipi', updateServisTipiAlanlari);
	// Sayfa yüklendiğinde de çalıştır
	$(document).ready(function() {
		updateServisTipiAlanlari();
	});

	// Gidiş araç seçimi değiştiğinde bilgileri anında güncelle
	function updateGidisAracBilgileri() {
		var arac_id = $('#gidis_arac_id').val();
		var $row = $('#gidis-arac-bilgileri-row');
		var $container = $('#gidis-arac-bilgileri-container');

		if (!arac_id) {
			$row.hide();
			$container.html('');
			return;
		}

		if (typeof servisAraclarData !== 'undefined' && servisAraclarData[arac_id]) {
			var arac = servisAraclarData[arac_id];
			var html = '<p style="margin: 0 0 8px 0;"><strong>Plaka:</strong> ' + arac.plaka + '</p>';
			html += '<p style="margin: 0 0 8px 0;"><strong>Marka:</strong> ' + arac.marka + '</p>';
			html += '<p style="margin: 0 0 8px 0;"><strong>Model:</strong> ' + arac.model + '</p>';
			html += '<p style="margin: 0 0 8px 0;"><strong>Yıl:</strong> ' + arac.yil + '</p>';
			html += '<p style="margin: 0;"><strong>Kapasite:</strong> ' + arac.kapasite_asil + ' Asil + ' + arac.kapasite_yedek + ' Yedek</p>';
			$container.html(html);
			$row.show();
		} else {
			$row.hide();
			$container.html('');
		}
	}

	$(document).on('change', '#gidis_arac_id', updateGidisAracBilgileri);

	// Dönüş araç seçimi değiştiğinde bilgileri anında güncelle
	function updateDonusAracBilgileri() {
		var arac_id = $('#donus_arac_id').val();
		var $row = $('#donus-arac-bilgileri-row');
		var $container = $('#donus-arac-bilgileri-container');

		if (!arac_id) {
			$row.hide();
			$container.html('');
			return;
		}

		if (typeof servisAraclarData !== 'undefined' && servisAraclarData[arac_id]) {
			var arac = servisAraclarData[arac_id];
			var html = '<p style="margin: 0 0 8px 0;"><strong>Plaka:</strong> ' + arac.plaka + '</p>';
			html += '<p style="margin: 0 0 8px 0;"><strong>Marka:</strong> ' + arac.marka + '</p>';
			html += '<p style="margin: 0 0 8px 0;"><strong>Model:</strong> ' + arac.model + '</p>';
			html += '<p style="margin: 0 0 8px 0;"><strong>Yıl:</strong> ' + arac.yil + '</p>';
			html += '<p style="margin: 0;"><strong>Kapasite:</strong> ' + arac.kapasite_asil + ' Asil + ' + arac.kapasite_yedek + ' Yedek</p>';
			$container.html(html);
			$row.show();
		} else {
			$row.hide();
			$container.html('');
		}
	}

	$(document).on('change', '#donus_arac_id', updateDonusAracBilgileri);

	// Gidiş sürücü seçimi değiştiğinde bilgileri anında güncelle
	function updateGidisSurucuBilgileri() {
		var surucu_id = $('#gidis_surucu_id').val();
		var $row = $('#gidis-surucu-bilgileri-row');
		var $container = $('#gidis-surucu-bilgileri-container');

		if (!surucu_id) {
			$row.hide();
			$container.html('');
			return;
		}

		if (typeof servisSuruculerData !== 'undefined' && servisSuruculerData[surucu_id]) {
			var surucu = servisSuruculerData[surucu_id];
			var html = '<p style="margin: 0 0 8px 0;"><strong>Ad:</strong> ' + surucu.adi + '</p>';
			html += '<p style="margin: 0;"><strong>Telefon:</strong> ' + surucu.telefon + '</p>';
			$container.html(html);
			$row.show();
		} else {
			$row.hide();
			$container.html('');
		}
	}

	$(document).on('change', '#gidis_surucu_id', updateGidisSurucuBilgileri);

	// Dönüş sürücü seçimi değiştiğinde bilgileri anında güncelle
	function updateDonusSurucuBilgileri() {
		var surucu_id = $('#donus_surucu_id').val();
		var $row = $('#donus-surucu-bilgileri-row');
		var $container = $('#donus-surucu-bilgileri-container');

		if (!surucu_id) {
			$row.hide();
			$container.html('');
			return;
		}

		if (typeof servisSuruculerData !== 'undefined' && servisSuruculerData[surucu_id]) {
			var surucu = servisSuruculerData[surucu_id];
			var html = '<p style="margin: 0 0 8px 0;"><strong>Ad:</strong> ' + surucu.adi + '</p>';
			html += '<p style="margin: 0;"><strong>Telefon:</strong> ' + surucu.telefon + '</p>';
			$container.html(html);
			$row.show();
		} else {
			$row.hide();
			$container.html('');
		}
	}

	$(document).on('change', '#donus_surucu_id', updateDonusSurucuBilgileri);

	// İl seçildiğinde ilçeleri yükle (client-side, anında)
	function loadIlceler(il_id, selected_ilce_id, selected_semt_id) {
		var $ilceSelect = $('#ilce_id');
		var $semtSelect = $('#semt_id');

		// Semt ID'sini sakla (dropdown temizlenmeden önce)
		if (selected_semt_id === undefined) {
			selected_semt_id = $semtSelect.val();
		}

		// İlçe ve semt dropdown'larını temizle
		$ilceSelect.html('<option value="">-- Önce İl Seçin --</option>');
		$semtSelect.html('<option value="">-- Semt Seçmek İsteğe Bağlı --</option>');

		if (!il_id) {
			return;
		}

		// Client-side verilerden ilçeleri filtrele
		if (typeof servisIlcelerData !== 'undefined' && servisIlcelerData[il_id]) {
			$ilceSelect.html('<option value="">-- İlçe Seçin --</option>');
			$.each(servisIlcelerData[il_id], function(index, ilce) {
				var selected = (selected_ilce_id && ilce.id == selected_ilce_id) ? ' selected' : '';
				$ilceSelect.append('<option value="' + ilce.id + '"' + selected + '>' + ilce.adi + '</option>');
			});
			
			// İlçe seçiliyse semtleri yükle
			if (selected_ilce_id) {
				loadSemtler(selected_ilce_id, selected_semt_id);
			}
		} else {
			$ilceSelect.html('<option value="">-- İlçe bulunamadı --</option>');
		}
	}

	// İlçe seçildiğinde semtleri yükle (client-side, anında)
	function loadSemtler(ilce_id, selected_semt_id) {
		var $semtSelect = $('#semt_id');

		// Semt dropdown'ını temizle
		$semtSelect.html('<option value="">-- Semt Seçmek İsteğe Bağlı --</option>');

		if (!ilce_id) {
			return;
		}

		// Client-side verilerden semtleri filtrele
		if (typeof servisSemtlerData !== 'undefined' && servisSemtlerData[ilce_id]) {
			$semtSelect.html('<option value="">-- Semt Seçmek İsteğe Bağlı --</option>');
			$.each(servisSemtlerData[ilce_id], function(index, semt) {
				var selected = (selected_semt_id && semt.id == selected_semt_id) ? ' selected' : '';
				$semtSelect.append('<option value="' + semt.id + '"' + selected + '>' + semt.adi + '</option>');
			});
		} else {
			$semtSelect.html('<option value="">-- Semt bulunamadı --</option>');
		}
	}

	// İl değiştiğinde
	$(document).on('change', '#il_id', function() {
		var il_id = $(this).val();
		loadIlceler(il_id, null);
	});

	// İlçe değiştiğinde
	$(document).on('change', '#ilce_id', function() {
		var ilce_id = $(this).val();
		loadSemtler(ilce_id, null);
	});

	// Sayfa yüklendiğinde seçili değerleri göster
	$(document).ready(function() {
		// Servis tipine göre ilgili fonksiyonları çağır (fonksiyonlar tanımlandıktan sonra)
		setTimeout(function() {
			var servis_tipi = $('#servis_tipi').val();
			if (servis_tipi === 'gidis' || servis_tipi === 'cift') {
				if (typeof updateGidisAracBilgileri === 'function') updateGidisAracBilgileri();
				if (typeof updateGidisSurucuBilgileri === 'function') updateGidisSurucuBilgileri();
			}
			if (servis_tipi === 'donus' || servis_tipi === 'cift') {
				if (typeof updateDonusAracBilgileri === 'function') updateDonusAracBilgileri();
				if (typeof updateDonusSurucuBilgileri === 'function') updateDonusSurucuBilgileri();
			}
		}, 100);
		
		// İl seçiliyse ilçeleri yükle (seçili ilçe ve semt ID'lerini koru)
		var il_id = $('#il_id').val();
		var ilce_id = $('#ilce_id').val();
		var semt_id = $('#semt_id').val();
		
		if (il_id) {
			loadIlceler(il_id, ilce_id, semt_id);
		}
	});

	// Değerlendirme Kriter Yönetimi
	var kriterModal = null;
	
	// Yeni kriter ekle
	$(document).on('click', '#yeni-kriter-ekle', function(e) {
		e.preventDefault();
		showKriterModal();
	});
	
	// Kriter düzenle
	$(document).on('click', '.kriter-duzenle', function(e) {
		e.preventDefault();
		var kriterId = $(this).data('kriter-id');
		showKriterModal(kriterId);
	});
	
	// Kriter sil
	$(document).on('click', '.kriter-sil', function(e) {
		e.preventDefault();
		if (!confirm('Bu kriteri silmek istediğinizden emin misiniz? Bu işlem geri alınamaz.')) {
			return;
		}
		
		var $btn = $(this);
		var kriterId = $btn.data('kriter-id');
		var nonce = servisYonetimi.kriter_nonce || '';
		
		$.ajax({
			url: servisYonetimi.ajax_url,
			type: 'POST',
			data: {
				action: 'servis_degerlendirme_kriter_delete',
				kriter_id: kriterId,
				nonce: nonce
			},
			success: function(response) {
				if (response.success) {
					$btn.closest('.kriter-item').fadeOut(function() {
						$(this).remove();
					});
					alert(response.data.message || 'Kriter silindi.');
				} else {
					alert(response.data.message || 'Kriter silinemedi.');
				}
			},
			error: function() {
				alert('Bir hata oluştu.');
			}
		});
	});
	
	function showKriterModal(kriterId) {
		var title = kriterId ? 'Kriter Düzenle' : 'Yeni Kriter Ekle';
		var kriterData = null;
		
		if (kriterId) {
			// Mevcut kriter verilerini al
			var $item = $('.kriter-item[data-kriter-id="' + kriterId + '"]');
			if (!$item.length) {
				alert('Kriter bulunamadı.');
				return;
			}
			// Burada AJAX ile kriter detaylarını çekebiliriz, şimdilik basit tutuyoruz
		}
		
		var modalHtml = '<div id="kriter-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center;">';
		modalHtml += '<div style="background: #fff; border-radius: 8px; padding: 30px; max-width: 600px; width: 90%; max-height: 90vh; overflow-y: auto;">';
		modalHtml += '<h2 style="margin: 0 0 20px 0; color: #374151; font-size: 20px;">' + title + '</h2>';
		modalHtml += '<form id="kriter-form">';
		modalHtml += '<input type="hidden" name="kriter_id" value="' + (kriterId || '') + '">';
		modalHtml += '<div style="margin-bottom: 15px;">';
		modalHtml += '<label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151;">Kriter Adı *</label>';
		modalHtml += '<input type="text" name="kriter_adi" required style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; box-sizing: border-box;">';
		modalHtml += '</div>';
		modalHtml += '<div style="margin-bottom: 15px;">';
		modalHtml += '<label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151;">Açıklama</label>';
		modalHtml += '<textarea name="aciklama" rows="3" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px; box-sizing: border-box; resize: vertical;"></textarea>';
		modalHtml += '</div>';
		modalHtml += '<div style="margin-bottom: 15px;">';
		modalHtml += '<label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151;">Sıra</label>';
		modalHtml += '<input type="number" name="sira" value="0" min="0" style="width: 100px; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 4px;">';
		modalHtml += '</div>';
		modalHtml += '<div style="margin-bottom: 20px;">';
		modalHtml += '<label style="display: flex; align-items: center; gap: 8px;">';
		modalHtml += '<input type="checkbox" name="durum" value="aktif" checked style="width: 18px; height: 18px;">';
		modalHtml += '<span style="color: #374151;">Aktif</span>';
		modalHtml += '</label>';
		modalHtml += '</div>';
		modalHtml += '<div style="display: flex; gap: 10px; justify-content: flex-end;">';
		modalHtml += '<button type="button" class="button kriter-modal-iptal" style="padding: 8px 16px;">İptal</button>';
		modalHtml += '<button type="submit" class="button button-primary" style="padding: 8px 16px; background: var(--servis-primary); border-color: var(--servis-primary); color: #fff;">Kaydet</button>';
		modalHtml += '</div>';
		modalHtml += '</form>';
		modalHtml += '</div>';
		modalHtml += '</div>';
		
		$('body').append(modalHtml);
		$('#kriter-modal').css('display', 'flex');
		
		// Kriter verilerini yükle
		if (kriterId) {
			// AJAX ile kriter detaylarını çek (basit tutuyoruz, şimdilik)
			// Burada kriter verilerini form'a doldurabiliriz
		}
		
		// Modal kapat
		$(document).on('click', '#kriter-modal, .kriter-modal-iptal', function(e) {
			if (e.target === this || $(e.target).hasClass('kriter-modal-iptal')) {
				$('#kriter-modal').remove();
			}
		});
		
		// Form submit
		$('#kriter-form').on('submit', function(e) {
			e.preventDefault();
			var formData = $(this).serialize();
			var nonce = servisYonetimi.kriter_nonce || '';
			
			formData += '&action=servis_degerlendirme_kriter_save&nonce=' + encodeURIComponent(nonce);
			
			$.ajax({
				url: servisYonetimi.ajax_url,
				type: 'POST',
				data: formData,
				success: function(response) {
					if (response.success) {
						alert(response.data.message || 'Kriter kaydedildi.');
						$('#kriter-modal').remove();
						location.reload(); // Basit çözüm, sayfayı yenile
					} else {
						alert(response.data.message || 'Kriter kaydedilemedi.');
					}
				},
				error: function() {
					alert('Bir hata oluştu.');
				}
			});
		});
	}
});

