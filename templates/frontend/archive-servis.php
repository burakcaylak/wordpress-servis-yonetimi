<?php
/**
 * Archive Template for Servis Post Type
 * 
 * This template is used when viewing the servis post type archive page.
 * It loads the servis-listesi.php template which contains all the custom design.
 */

if ( ! defined('ABSPATH') ) exit;

get_header();
?>

<main id="content" class="site-main">
	<div class="page-content servis-archive-wrapper">
		<?php
		// Load the servis listesi template
		require_once SERVIS_YONETIMI_PATH . 'templates/frontend/servis-listesi.php';
		?>
	</div>
</main>

<?php
get_footer();
