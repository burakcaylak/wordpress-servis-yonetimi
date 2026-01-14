<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * REST API
 */

add_action('rest_api_init', 'servis_yonetimi_register_rest_routes');
function servis_yonetimi_register_rest_routes() {
	register_rest_route('servis-yonetimi/v1', '/servisler', array(
		'methods' => 'GET',
		'callback' => 'servis_yonetimi_rest_servisler',
		'permission_callback' => '__return_true',
	));

	register_rest_route('servis-yonetimi/v1', '/servisler/(?P<id>\d+)', array(
		'methods' => 'GET',
		'callback' => 'servis_yonetimi_rest_servis_detay',
		'permission_callback' => '__return_true',
	));

	register_rest_route('servis-yonetimi/v1', '/arama', array(
		'methods' => 'GET',
		'callback' => 'servis_yonetimi_rest_arama',
		'permission_callback' => '__return_true',
	));
}

function servis_yonetimi_rest_servisler($request) {
	$durum = $request->get_param('durum');
	$hizmet_bolgesi = $request->get_param('hizmet_bolgesi');
	
	$args = array();
	if ( $hizmet_bolgesi ) {
		$args['hizmet_bolgesi'] = $hizmet_bolgesi;
	}
	
	$servisler = servis_get_all($durum, $args);
	$formatted = array();
	
	foreach ( $servisler as $servis ) {
		$formatted[] = array(
			'id' => $servis->id,
			'servis_no' => $servis->servis_no,
			'hizmet_bolgesi' => $servis->hizmet_bolgesi,
			'lokasyon' => $servis->lokasyon,
			'durum' => $servis->durum,
		);
	}
	
	return new WP_REST_Response($formatted, 200);
}

function servis_yonetimi_rest_servis_detay($request) {
	$id = intval($request->get_param('id'));
	$servis = servis_get_by_id($id);
	
	if ( ! $servis ) {
		return new WP_Error('not_found', __('Servis bulunamadı.', 'servis-yonetimi'), array('status' => 404));
	}
	
	$duraklar = servis_get_duraklari($id);
	$ortalama = servis_get_ortalama_puan($id);
	
	return new WP_REST_Response(array(
		'servis' => $servis,
		'duraklar' => $duraklar,
		'ortalama_puan' => $ortalama,
	), 200);
}

function servis_yonetimi_rest_arama($request) {
	$query = $request->get_param('q');
	$lat = $request->get_param('lat');
	$lng = $request->get_param('lng');
	
	if ( $lat && $lng ) {
		$results = servis_yonetimi_find_nearby_services(floatval($lat), floatval($lng), 10, 20);
	} else {
		$servisler = servis_get_all('aktif', array('search' => $query));
		$results = array();
		foreach ( $servisler as $servis ) {
			$results[] = array('servis' => $servis);
		}
	}
	
	return new WP_REST_Response($results, 200);
}

