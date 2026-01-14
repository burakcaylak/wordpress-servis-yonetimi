<?php
if ( ! defined('ABSPATH') ) exit;
?>
<div class="talep-tip-secim">
	<div class="talep-tip-options">
		<label class="talep-tip-option" data-tip="servis_kayit">
			<input type="radio" name="talep_tipi" value="servis_kayit" />
			<span class="option-icon">🚌</span>
			<span class="option-text">
				<span class="option-baslik"><?php esc_html_e('Servis Kayıt', 'servis-yonetimi'); ?></span>
				<span class="option-aciklama"><?php esc_html_e('Yeni servis kaydı oluşturmak için', 'servis-yonetimi'); ?></span>
			</span>
		</label>
		<label class="talep-tip-option" data-tip="servis_degisiklik">
			<input type="radio" name="talep_tipi" value="servis_degisiklik" />
			<span class="option-icon">🔄</span>
			<span class="option-text">
				<span class="option-baslik"><?php esc_html_e('Servis Değişikliği', 'servis-yonetimi'); ?></span>
				<span class="option-aciklama"><?php esc_html_e('Mevcut servisinizi değiştirmek için', 'servis-yonetimi'); ?></span>
			</span>
		</label>
		<label class="talep-tip-option" data-tip="gunluk_servis">
			<input type="radio" name="talep_tipi" value="gunluk_servis" />
			<span class="option-icon">📅</span>
			<span class="option-text">
				<span class="option-baslik"><?php esc_html_e('Haftalık Servis Değişimi', 'servis-yonetimi'); ?></span>
				<span class="option-aciklama"><?php esc_html_e('Tek seferlik servis kullanımı için', 'servis-yonetimi'); ?></span>
			</span>
		</label>
		<label class="talep-tip-option" data-tip="diger">
			<input type="radio" name="talep_tipi" value="diger" />
			<span class="option-icon">💬</span>
			<span class="option-text">
				<span class="option-baslik"><?php esc_html_e('İstek/Şikayet/Öneri/Diğer', 'servis-yonetimi'); ?></span>
				<span class="option-aciklama"><?php esc_html_e('Diğer talepleriniz için', 'servis-yonetimi'); ?></span>
			</span>
		</label>
	</div>
</div>

