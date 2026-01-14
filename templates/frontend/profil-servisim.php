<?php
/**
 * Profil - Servisim sekmesi
 */
if ( ! defined('ABSPATH') ) exit;

$user_id = isset($user_id) ? intval($user_id) : 0;
if ( ! $user_id ) {
	$user_id = function_exists('bp_displayed_user_id') ? intval(bp_displayed_user_id()) : get_current_user_id();
}

$servis_detay = $servis_detay ?? null;
if ( ! $servis_detay && function_exists('servis_get_kullanici_servis_detayi') && $user_id ) {
	$servis_detay = servis_get_kullanici_servis_detayi($user_id);
}

$kayit_raw = $servis_detay['kayit'] ?? null;
$kayit      = is_object($kayit_raw) ? $kayit_raw : (object) array();
$atama_kayit_raw = $servis_detay['atama'] ?? null;
$atama_kayit     = is_object($atama_kayit_raw) ? $atama_kayit_raw : null;

if ( ! $servis_detay ) {
	echo '<p>' . esc_html__('Size atanmış bir servis bulunamadı.', 'servis-yonetimi') . '</p>';
	return;
}

$gidis_arac = $gidis_surucu = $donus_arac = $donus_surucu = null;
if ( function_exists('arac_get_by_id') && function_exists('surucu_get_by_id') ) {
	if ( $servis_detay['gidis_servis'] ?? null ) {
		$gidis_servis = $servis_detay['gidis_servis'];
		$gidis_arac = $gidis_servis->gidis_arac_id ? arac_get_by_id($gidis_servis->gidis_arac_id) : ( $gidis_servis->arac_id ? arac_get_by_id($gidis_servis->arac_id) : null );
		$gidis_surucu = $gidis_servis->gidis_surucu_id ? surucu_get_by_id($gidis_servis->gidis_surucu_id) : ( $gidis_servis->surucu_id ? surucu_get_by_id($gidis_servis->surucu_id) : null );
	}
	if ( $servis_detay['donus_servis'] ?? null ) {
		$donus_servis = $servis_detay['donus_servis'];
		$donus_arac = $donus_servis->donus_arac_id ? arac_get_by_id($donus_servis->donus_arac_id) : null;
		$donus_surucu = $donus_servis->donus_surucu_id ? surucu_get_by_id($donus_servis->donus_surucu_id) : null;
	}
}

$kaynak       = $servis_detay['kaynak'] ?? '';
$yolcu        = $servis_detay['yolcu'] ?? null;
$gidis_servis = $servis_detay['gidis_servis'] ?? null;
$donus_servis = $servis_detay['donus_servis'] ?? null;
$servis_listesi_url = $servis_listesi_url ?? '';

$format_saat = function($value) {
	if ( empty($value) ) {
		return '';
	}
	return substr((string) $value, 0, 5);
};

$format_tarih = function($value) {
	if ( empty($value) ) {
		return '';
	}
	$ts = strtotime($value);
	return $ts ? date_i18n('d.m.Y', $ts) : $value;
};

$atama_tarihi = '';
if ( $kayit ) {
	if ( ! empty($kayit->onay_tarihi) ) {
		$atama_tarihi = $kayit->onay_tarihi;
	} elseif ( ! empty($kayit->atama_tarihi) ) {
		$atama_tarihi = $kayit->atama_tarihi;
	} elseif ( ! empty($kayit->created_at) ) {
		$atama_tarihi = $kayit->created_at;
	}
}

$durak_bilgisi = function($primary, $fallback_atama_field = '', $default = '') use ($atama_kayit) {
	if ( ! empty($primary) ) {
		return $primary;
	}
	if ( $atama_kayit && $fallback_atama_field && ! empty($atama_kayit->{$fallback_atama_field}) ) {
		return $atama_kayit->{$fallback_atama_field};
	}
	return $default;
};

$gidis_binis = array(
	'durak' => $durak_bilgisi($kayit->gidis_bindi_durak_adi ?? '', 'bindi_nokta'),
	'saat'  => $durak_bilgisi($kayit->gidis_bindi_saat ?? '', ''),
	'no'    => $durak_bilgisi($kayit->gidis_bindi_durak_no ?? '', ''),
);
$gidis_inis = array(
	'durak' => $durak_bilgisi($kayit->gidis_indi_durak_adi ?? '', 'indi_nokta'),
	'saat'  => $durak_bilgisi($kayit->gidis_indi_saat ?? '', ''),
	'no'    => $durak_bilgisi($kayit->gidis_indi_durak_no ?? '', ''),
);
$donus_binis = array(
	'durak' => $durak_bilgisi($kayit->donus_bindi_durak_adi ?? '', 'bindi_nokta'),
	'saat'  => $durak_bilgisi($kayit->donus_bindi_saat ?? '', ''),
	'no'    => $durak_bilgisi($kayit->donus_bindi_durak_no ?? '', ''),
);
$donus_inis = array(
	'durak' => $durak_bilgisi($kayit->donus_indi_durak_adi ?? '', 'indi_nokta'),
	'saat'  => $durak_bilgisi($kayit->donus_indi_saat ?? '', ''),
	'no'    => $durak_bilgisi($kayit->donus_indi_durak_no ?? '', ''),
);
?>

<div class="servis-profil-card">
	<div class="servis-profil-head">
		<div>
			<h3 class="servis-profil-title"><?php esc_html_e('Servisim', 'servis-yonetimi'); ?></h3>
			<?php if ( $yolcu && isset($yolcu->adi_soyadi) ): ?>
				<p class="servis-profil-sub"><?php echo esc_html($yolcu->adi_soyadi); ?></p>
			<?php endif; ?>
		</div>
		<div class="servis-profil-meta">
			<?php if ( $atama_tarihi ): ?>
				<span class="servis-profil-tag servis-profil-tag-muted"><?php printf(esc_html__('Atama: %s', 'servis-yonetimi'), esc_html($format_tarih($atama_tarihi))); ?></span>
			<?php endif; ?>
		</div>
	</div>

	<div class="servis-profil-grid">
		<div class="servis-profil-panel">
			<div class="servis-profil-panel-head">
				<span class="servis-profil-chip"><?php esc_html_e('Gidiş Servisi', 'servis-yonetimi'); ?></span>
				<?php if ( $gidis_servis && $servis_listesi_url ): ?>
					<?php $gidis_detay_url = add_query_arg('servis_id', $gidis_servis->id, $servis_listesi_url); ?>
					<a class="servis-profil-link" href="<?php echo esc_url($gidis_detay_url); ?>">
						<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
						<?php esc_html_e('Detay', 'servis-yonetimi'); ?>
					</a>
				<?php endif; ?>
			</div>
			<?php if ( $gidis_servis ): ?>
				<p class="servis-profil-servis-no"><?php echo esc_html($gidis_servis->servis_no); ?></p>
				<p class="servis-profil-meta-line"><?php echo esc_html($gidis_servis->hizmet_bolgesi); ?></p>
				<?php if ( ! empty($gidis_servis->hareket_saati) ): ?>
					<p class="servis-profil-meta-line"><?php printf(esc_html__('Hareket: %s', 'servis-yonetimi'), esc_html($format_saat($gidis_servis->hareket_saati))); ?></p>
				<?php endif; ?>
				<?php if ( $gidis_arac ): ?>
					<p class="servis-profil-meta-line"><?php printf(esc_html__('Araç: %s - %s %s', 'servis-yonetimi'), esc_html($gidis_arac->plaka), esc_html($gidis_arac->marka), esc_html($gidis_arac->model)); ?></p>
				<?php endif; ?>
				<?php if ( $gidis_surucu ): ?>
					<p class="servis-profil-meta-line"><?php printf(esc_html__('Sürücü: %s%s', 'servis-yonetimi'), esc_html($gidis_surucu->adi), $gidis_surucu->telefon ? ' (' . esc_html($gidis_surucu->telefon) . ')' : ''); ?></p>
				<?php endif; ?>
			<?php else: ?>
				<p class="servis-profil-empty"><?php esc_html_e('Gidiş servisi atanmadı.', 'servis-yonetimi'); ?></p>
			<?php endif; ?>

			<div class="servis-profil-stops">
				<div class="servis-profil-stop">
					<span class="servis-profil-stop-label"><?php esc_html_e('Bindiği durak', 'servis-yonetimi'); ?></span>
					<div class="servis-profil-stop-value">
						<strong><?php echo esc_html($gidis_binis['durak'] ?: __('Bilgi yok', 'servis-yonetimi')); ?></strong>
						<?php if ( $gidis_binis['saat'] ): ?>
							<small><?php echo esc_html($format_saat($gidis_binis['saat'])); ?></small>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>

		<div class="servis-profil-panel">
			<div class="servis-profil-panel-head">
				<span class="servis-profil-chip"><?php esc_html_e('Dönüş Servisi', 'servis-yonetimi'); ?></span>
				<?php if ( $donus_servis && $servis_listesi_url ): ?>
					<?php $donus_detay_url = add_query_arg('servis_id', $donus_servis->id, $servis_listesi_url); ?>
					<a class="servis-profil-link" href="<?php echo esc_url($donus_detay_url); ?>">
						<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
						<?php esc_html_e('Detay', 'servis-yonetimi'); ?>
					</a>
				<?php endif; ?>
			</div>
			<?php if ( $donus_servis ): ?>
				<p class="servis-profil-servis-no"><?php echo esc_html($donus_servis->servis_no); ?></p>
				<p class="servis-profil-meta-line"><?php echo esc_html($donus_servis->hizmet_bolgesi); ?></p>
				<?php if ( ! empty($donus_servis->donus_saati) ): ?>
					<p class="servis-profil-meta-line"><?php printf(esc_html__('Hareket: %s', 'servis-yonetimi'), esc_html($format_saat($donus_servis->donus_saati))); ?></p>
				<?php elseif ( ! empty($donus_servis->hareket_saati) ): ?>
					<p class="servis-profil-meta-line"><?php printf(esc_html__('Hareket: %s', 'servis-yonetimi'), esc_html($format_saat($donus_servis->hareket_saati))); ?></p>
				<?php endif; ?>
				<?php if ( $donus_arac ): ?>
					<p class="servis-profil-meta-line"><?php printf(esc_html__('Araç: %s - %s %s', 'servis-yonetimi'), esc_html($donus_arac->plaka), esc_html($donus_arac->marka), esc_html($donus_arac->model)); ?></p>
				<?php endif; ?>
				<?php if ( $donus_surucu ): ?>
					<p class="servis-profil-meta-line"><?php printf(esc_html__('Sürücü: %s%s', 'servis-yonetimi'), esc_html($donus_surucu->adi), $donus_surucu->telefon ? ' (' . esc_html($donus_surucu->telefon) . ')' : ''); ?></p>
				<?php endif; ?>
			<?php else: ?>
				<p class="servis-profil-empty"><?php esc_html_e('Dönüş servisi atanmadı.', 'servis-yonetimi'); ?></p>
			<?php endif; ?>

			<div class="servis-profil-stops">
				<div class="servis-profil-stop">
					<span class="servis-profil-stop-label"><?php esc_html_e('İndiği durak', 'servis-yonetimi'); ?></span>
					<div class="servis-profil-stop-value">
						<strong><?php echo esc_html($donus_inis['durak'] ?: __('Bilgi yok', 'servis-yonetimi')); ?></strong>
						<?php if ( $donus_inis['saat'] ): ?>
							<small><?php echo esc_html($format_saat($donus_inis['saat'])); ?></small>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>


