<?php
/**
 * Template Name: Servis Listesi Sayfası
 * 
 * Bu template ayarlardan seçilen "Servis Listesi Sayfası" için kullanılır.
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
		
		// Servis listesi shortcode
		echo do_shortcode('[servis_listesi]');
		?>
	</div>
</main>

<?php
get_footer();
?>

