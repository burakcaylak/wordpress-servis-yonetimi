<?php
if ( ! defined('ABSPATH') ) exit;
?>
<div class="servis-arama">
	<h2><?php esc_html_e('Servis Ara', 'servis-yonetimi'); ?></h2>
	<form id="servis-arama-form">
		<input type="text" id="servis-arama-input" placeholder="<?php esc_attr_e('Güzergah veya lokasyon ara...', 'servis-yonetimi'); ?>" class="regular-text">
		<button type="submit" class="button"><?php esc_html_e('Ara', 'servis-yonetimi'); ?></button>
	</form>
	<div id="servis-arama-sonuclari"></div>
	<div id="servis-arama-harita" style="width: 100%; height: 400px; margin-top: 20px;"></div>
</div>

