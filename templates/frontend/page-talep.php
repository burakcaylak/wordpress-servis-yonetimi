<?php
/**
 * Template Name: Servis Talep Sayfası
 * 
 * Bu template ayarlardan seçilen "Servis Talep Sayfası" için kullanılır.
 */

if ( ! defined('ABSPATH') ) exit;

// CSS ve JS dosyalarını yükle
wp_enqueue_style('dashicons');
wp_enqueue_style(
	'servis-yonetimi-frontend',
	SERVIS_YONETIMI_URL . 'assets/css/frontend.css',
	array('dashicons'),
	SERVIS_YONETIMI_VERSION
);
wp_enqueue_script('jquery');
wp_enqueue_script(
	'lottie',
	'https://cdnjs.cloudflare.com/ajax/libs/lottie-web/5.12.2/lottie.min.js',
	array(),
	'5.12.2',
	true
);
wp_enqueue_script(
	'servis-yonetimi-frontend',
	SERVIS_YONETIMI_URL . 'assets/js/frontend.js',
	array('jquery', 'lottie'),
	SERVIS_YONETIMI_VERSION,
	true
);
wp_enqueue_script(
	'servis-yonetimi-ajax-search',
	SERVIS_YONETIMI_URL . 'assets/js/ajax-search.js',
	array('jquery'),
	SERVIS_YONETIMI_VERSION,
	true
);

get_header();
?>

<main id="content" class="site-main">
	<div class="page-content">
		<?php
		// Elementor uyumluluğu için the_content çağrısı
		while ( have_posts() ) :
			the_post();
			the_content();
		endwhile;
		
		// Eğer servis_id parametresi varsa, talep oluşturma formunu göster
		$servis_id = isset($_GET['servis_id']) ? intval($_GET['servis_id']) : 0;

		// Talep yönetimi aktif mi kontrol et
		$talep_yonetimi_aktif = get_option('servis_yonetimi_talep_yonetimi_aktif', 1);

		if ( ! $talep_yonetimi_aktif ) {
			echo '<div class="servis-taleplerim-container" style="padding-top: 20px; padding-bottom: 20px;"><p style="text-align: center; padding: 40px;">' . esc_html__('Talep yönetimi şu anda kapalı.', 'servis-yonetimi') . '</p></div>';
		} else {
			// Her zaman taleplerim listesini göster (servis_id varsa da aynı sayfada gösterilebilir)
			echo do_shortcode('[servis_taleplerim]');
		}
		?>
	</div>
</main>

<?php
get_footer();
?>

