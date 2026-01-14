<?php
/**
 * Template Name: Servis Güzergah Arama Sayfası
 * 
 * Bu template ayarlardan seçilen "Servis Güzergah Arama Sayfası" için kullanılır.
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
$maps_key = get_option('servis_yonetimi_maps_api_key', '');
if ( ! empty($maps_key) ) {
	wp_enqueue_script(
		'google-maps',
		'https://maps.googleapis.com/maps/api/js?key=' . esc_attr($maps_key) . '&libraries=places,geometry&loading=async',
		array(),
		null,
		true
	);
	wp_enqueue_script(
		'servis-yonetimi-maps',
		SERVIS_YONETIMI_URL . 'assets/js/maps.js',
		array('jquery', 'google-maps'),
		SERVIS_YONETIMI_VERSION,
		true
	);
	wp_enqueue_style(
		'servis-yonetimi-maps',
		SERVIS_YONETIMI_URL . 'assets/css/maps.css',
		array('servis-yonetimi-frontend'),
		SERVIS_YONETIMI_VERSION
	);
}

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
		
		// Güzergah arama shortcode
		echo do_shortcode('[servis_guzergah_arama]');
		?>
	</div>
</main>

<?php
get_footer();
?>

