<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Admin: Veritabanı Yönetimi (Tablo oluşturma/güncelleme)
 */

function servis_yonetimi_veritabani_sayfa() {
	if ( ! current_user_can('manage_options') ) {
		wp_die(__('Bu sayfaya erişim yetkiniz yok.', 'servis-yonetimi'));
	}

	$message = '';
	$message_type = '';

	// Tablo oluşturma işlemi
	if ( isset($_POST['create_tables']) && check_admin_referer('servis_yonetimi_create_tables', 'servis_yonetimi_nonce') ) {
		require_once SERVIS_YONETIMI_PATH . 'inc/db.php';
		servis_yonetimi_create_tables();
		
		$message = __('Veritabanı tabloları başarıyla oluşturuldu/güncellendi.', 'servis-yonetimi');
		$message_type = 'success';
	}

	// Tablo kontrolü
	global $wpdb;
	$tables = array(
		'servis_araclar' => $wpdb->prefix . 'servis_araclar',
		'servis_suruculer' => $wpdb->prefix . 'servis_suruculer',
		'servisler' => $wpdb->prefix . 'servisler',
		'servis_kullanicilar' => $wpdb->prefix . 'servis_kullanicilar',
		'servis_guzergah_noktalari' => $wpdb->prefix . 'servis_guzergah_noktalari',
		'servis_degerlendirmeler' => $wpdb->prefix . 'servis_degerlendirmeler',
		'servis_durum_log' => $wpdb->prefix . 'servis_durum_log',
		'servis_bildirimler' => $wpdb->prefix . 'servis_bildirimler',
	);

	$table_status = array();
	foreach ( $tables as $name => $table ) {
		$table_status[$name] = $wpdb->get_var("SHOW TABLES LIKE '{$table}'") === $table;
	}

	?>
	<div class="wrap">
		<h1><?php esc_html_e('Veritabanı Yönetimi', 'servis-yonetimi'); ?></h1>

		<?php if ( $message ): ?>
			<div class="notice notice-<?php echo esc_attr($message_type); ?> is-dismissible">
				<p><?php echo esc_html($message); ?></p>
			</div>
		<?php endif; ?>

		<div class="card">
			<h2><?php esc_html_e('Tablo Durumu', 'servis-yonetimi'); ?></h2>
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th><?php esc_html_e('Tablo Adı', 'servis-yonetimi'); ?></th>
						<th><?php esc_html_e('Durum', 'servis-yonetimi'); ?></th>
						<th><?php esc_html_e('Kayıt Sayısı', 'servis-yonetimi'); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $table_status as $name => $exists ): ?>
						<tr>
							<td><strong><?php echo esc_html($tables[$name]); ?></strong></td>
							<td>
								<?php if ( $exists ): ?>
									<span style="color: green;">✓ <?php esc_html_e('Mevcut', 'servis-yonetimi'); ?></span>
								<?php else: ?>
									<span style="color: red;">✗ <?php esc_html_e('Yok', 'servis-yonetimi'); ?></span>
								<?php endif; ?>
							</td>
							<td>
								<?php if ( $exists ): ?>
									<?php echo esc_html($wpdb->get_var("SELECT COUNT(*) FROM {$tables[$name]}")); ?>
								<?php else: ?>
									-
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<div class="card" style="margin-top: 20px;">
			<h2><?php esc_html_e('Tablo Oluştur/Güncelle', 'servis-yonetimi'); ?></h2>
			<p><?php esc_html_e('Aşağıdaki butona tıklayarak tüm veritabanı tablolarını oluşturabilir veya güncelleyebilirsiniz.', 'servis-yonetimi'); ?></p>
			<form method="post" action="">
				<?php wp_nonce_field('servis_yonetimi_create_tables', 'servis_yonetimi_nonce'); ?>
				<input type="hidden" name="create_tables" value="1">
				<p class="submit">
					<button type="submit" class="button button-primary button-large"><?php esc_html_e('Tabloları Oluştur/Güncelle', 'servis-yonetimi'); ?></button>
				</p>
			</form>
		</div>
	</div>
	<?php
}


