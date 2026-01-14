<?php
if ( ! defined('ABSPATH') ) exit;

function servis_yonetimi_dashboard_sayfa() {
	if ( ! servis_yonetimi_current_user_can('view_servisler') ) {
		wp_die(__('Bu sayfaya erişim yetkiniz yok.', 'servis-yonetimi'));
	}

	global $wpdb;
	$table_servisler = $wpdb->prefix . 'servisler';
	$table_kullanicilar = $wpdb->prefix . 'servis_kullanicilar';
	$table_yolcular = $wpdb->prefix . 'servis_yolcular';
	$table_yolcu_atamalari = $wpdb->prefix . 'servis_yolcu_servis_atamalari';
	
	require_once SERVIS_YONETIMI_PATH . 'inc/helpers-hizmet-bolgesi.php';
	
	// Genel toplamlar
	$genel_toplam_servis = servis_get_count();
	$genel_toplam_yolcu = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table_yolcular}");
	
	// Hizmet bölgelerine göre servis sayıları
	$hizmet_bolgeleri = hizmet_bolgesi_get_all('aktif');
	$servis_bolge_sayilari = array();
	foreach ( $hizmet_bolgeleri as $bolge ) {
		$servis_bolge_sayilari[$bolge->adi] = (int) $wpdb->get_var($wpdb->prepare(
			"SELECT COUNT(*) FROM {$table_servisler} WHERE hizmet_bolgesi = %s",
			$bolge->adi
		));
	}
	
	// Hizmet bölgelerine göre yolcu sayıları (yolcu tiplerine göre detaylı)
	require_once SERVIS_YONETIMI_PATH . 'inc/helpers-yolcu-tipi.php';
	$table_yolcu_tipleri = $wpdb->prefix . 'servis_yolcu_tipleri';
	
	$yolcu_bolge_sayilari = array();
	$yolcu_bolge_tipleri = array();
	
	foreach ( $hizmet_bolgeleri as $bolge ) {
		// Toplam yolcu sayısı
		$toplam = (int) $wpdb->get_var($wpdb->prepare(
			"SELECT COUNT(DISTINCT y.id) 
			FROM {$table_yolcular} y
			INNER JOIN {$table_yolcu_atamalari} a ON y.id = a.yolcu_id
			INNER JOIN {$table_servisler} s1 ON a.gidis_servis_id = s1.id
			LEFT JOIN {$table_servisler} s2 ON a.donus_servis_id = s2.id
			WHERE (s1.hizmet_bolgesi = %s OR s2.hizmet_bolgesi = %s)",
			$bolge->adi,
			$bolge->adi
		));
		
		// Yolcu tiplerine göre sayılar
		$tipler = $wpdb->get_results($wpdb->prepare(
			"SELECT yt.id, yt.adi, COUNT(DISTINCT y.id) as sayi
			FROM {$table_yolcular} y
			INNER JOIN {$table_yolcu_atamalari} a ON y.id = a.yolcu_id
			INNER JOIN {$table_servisler} s1 ON a.gidis_servis_id = s1.id
			LEFT JOIN {$table_servisler} s2 ON a.donus_servis_id = s2.id
			LEFT JOIN {$table_yolcu_tipleri} yt ON y.yolcu_tipi_id = yt.id
			WHERE (s1.hizmet_bolgesi = %s OR s2.hizmet_bolgesi = %s)
			GROUP BY yt.id, yt.adi
			ORDER BY yt.adi ASC",
			$bolge->adi,
			$bolge->adi
		));
		
		$yolcu_bolge_sayilari[$bolge->adi] = $toplam;
		$yolcu_bolge_tipleri[$bolge->adi] = array();
		
		foreach ( $tipler as $tip ) {
			$tip_adi = $tip->adi ? $tip->adi : __('Belirsiz', 'servis-yonetimi');
			$yolcu_bolge_tipleri[$bolge->adi][] = array(
				'adi' => $tip_adi,
				'sayi' => intval($tip->sayi)
			);
		}
	}
	
	// Talepler (beklemede, onaylandi, reddedildi)
	$talepler_beklemede = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table_kullanicilar} WHERE talep_durumu = 'beklemede'");
	$talepler_onaylandi = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table_kullanicilar} WHERE talep_durumu = 'onaylandi'");
	$talepler_reddedildi = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table_kullanicilar} WHERE talep_durumu = 'reddedildi'");
	$talepler_toplam = $talepler_beklemede + $talepler_onaylandi + $talepler_reddedildi;

	?>
	<div class="wrap">
		<h1><?php esc_html_e('Yönetim', 'servis-yonetimi'); ?></h1>
		
		<div class="servis-dashboard-widgets" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-top: 20px;">
			<!-- Toplam Servis -->
			<div class="postbox" style="box-shadow: 0 1px 3px rgba(0,0,0,.05); border: 1px solid #e3e7f4;">
				<h2 class="hndle" style="padding: 12px 15px; background: #f9fafb; border-bottom: 1px solid #e3e7f4;">
					<span style="color: var(--servis-primary); font-weight: 600;"><?php esc_html_e('Toplam Servis', 'servis-yonetimi'); ?></span>
				</h2>
				<div class="inside" style="padding: 20px;">
					<div style="font-size: 36px; font-weight: bold; text-align: center; color: var(--servis-primary); margin-bottom: 15px;">
						<?php echo esc_html($genel_toplam_servis); ?>
					</div>
					<div style="font-size: 12px; color: #6b7280; text-align: center; margin-bottom: 15px; font-weight: 600;">
						<?php esc_html_e('Genel Toplam', 'servis-yonetimi'); ?>
					</div>
					<?php if ( ! empty($servis_bolge_sayilari) ): ?>
						<div style="border-top: 1px solid #e5e7eb; padding-top: 15px;">
							<?php foreach ( $servis_bolge_sayilari as $bolge_adi => $sayi ): ?>
								<div style="display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid #f3f4f6;">
									<span style="color: #374151; font-size: 14px;"><?php echo esc_html($bolge_adi); ?></span>
									<span style="font-weight: 600; color: var(--servis-primary); font-size: 16px;"><?php echo esc_html($sayi); ?></span>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			</div>
			
			<!-- Toplam Yolcu -->
			<div class="postbox" style="box-shadow: 0 1px 3px rgba(0,0,0,.05); border: 1px solid #e3e7f4;">
				<h2 class="hndle" style="padding: 12px 15px; background: #f9fafb; border-bottom: 1px solid #e3e7f4;">
					<span style="color: var(--servis-primary); font-weight: 600;"><?php esc_html_e('Toplam Yolcu', 'servis-yonetimi'); ?></span>
				</h2>
				<div class="inside" style="padding: 20px;">
					<div style="font-size: 36px; font-weight: bold; text-align: center; color: var(--servis-primary); margin-bottom: 15px;">
						<?php echo esc_html($genel_toplam_yolcu); ?>
					</div>
					<div style="font-size: 12px; color: #6b7280; text-align: center; margin-bottom: 15px; font-weight: 600;">
						<?php esc_html_e('Genel Toplam', 'servis-yonetimi'); ?>
					</div>
					<?php if ( ! empty($yolcu_bolge_sayilari) ): ?>
						<div style="border-top: 1px solid #e5e7eb; padding-top: 15px;">
							<?php foreach ( $yolcu_bolge_sayilari as $bolge_adi => $sayi ): ?>
								<div style="padding: 8px 0; border-bottom: 1px solid #f3f4f6;">
									<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
										<span style="color: #374151; font-size: 14px; font-weight: 600;"><?php echo esc_html($bolge_adi); ?></span>
										<span style="font-weight: 600; color: var(--servis-primary); font-size: 16px;"><?php echo esc_html($sayi); ?></span>
									</div>
									<?php if ( ! empty($yolcu_bolge_tipleri[$bolge_adi]) ): ?>
										<div style="padding-left: 12px; font-size: 12px; color: #6b7280; margin-top: 4px;">
											<?php 
											foreach ( $yolcu_bolge_tipleri[$bolge_adi] as $tip ) {
												echo '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2px;">';
												echo '<span>' . esc_html($tip['adi']) . '</span>';
												echo '<span style="font-weight: 600;">' . esc_html($tip['sayi']) . '</span>';
												echo '</div>';
											}
											?>
										</div>
									<?php endif; ?>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			</div>
			
			<!-- Talepler -->
			<div class="postbox" style="box-shadow: 0 1px 3px rgba(0,0,0,.05); border: 1px solid #e3e7f4;">
				<h2 class="hndle" style="padding: 12px 15px; background: #f9fafb; border-bottom: 1px solid #e3e7f4;">
					<span style="color: var(--servis-primary); font-weight: 600;"><?php esc_html_e('Talepler', 'servis-yonetimi'); ?></span>
				</h2>
				<div class="inside" style="padding: 20px;">
					<div style="font-size: 36px; font-weight: bold; text-align: center; color: var(--servis-primary); margin-bottom: 15px;">
						<?php echo esc_html($talepler_toplam); ?>
					</div>
					<div style="font-size: 12px; color: #6b7280; text-align: center; margin-bottom: 15px; font-weight: 600;">
						<?php esc_html_e('Genel Toplam', 'servis-yonetimi'); ?>
					</div>
					<div style="border-top: 1px solid #e5e7eb; padding-top: 15px;">
						<div style="display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid #f3f4f6;">
							<span style="color: #374151; font-size: 14px;"><?php esc_html_e('Beklenen', 'servis-yonetimi'); ?></span>
							<span style="font-weight: 600; color: #f59e0b; font-size: 16px;"><?php echo esc_html($talepler_beklemede); ?></span>
						</div>
						<div style="display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid #f3f4f6;">
							<span style="color: #374151; font-size: 14px;"><?php esc_html_e('Onaylanan', 'servis-yonetimi'); ?></span>
							<span style="font-weight: 600; color: #10b981; font-size: 16px;"><?php echo esc_html($talepler_onaylandi); ?></span>
						</div>
						<div style="display: flex; justify-content: space-between; align-items: center; padding: 8px 0;">
							<span style="color: #374151; font-size: 14px;"><?php esc_html_e('Reddedilen', 'servis-yonetimi'); ?></span>
							<span style="font-weight: 600; color: #ef4444; font-size: 16px;"><?php echo esc_html($talepler_reddedildi); ?></span>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	<?php
}

