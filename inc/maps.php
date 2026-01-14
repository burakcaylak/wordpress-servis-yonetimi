<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Google Maps ve Güzergah Yönetimi
 */

/**
 * Harita üzerinde güzergah çiz
 */
function servis_yonetimi_draw_route($servis_id) {
	$duraklar = servis_get_duraklari($servis_id);
	if ( empty($duraklar) ) {
		return null;
	}

	$coordinates = array();
	foreach ( $duraklar as $durak ) {
		$coordinates[] = array(
			'lat' => floatval($durak->lat),
			'lng' => floatval($durak->lng),
			'title' => $durak->durak_adi,
		);
	}

	return $coordinates;
}

/**
 * Google Maps Directions API ile rota optimizasyonu
 */
function servis_yonetimi_optimize_route($coordinates, $api_key = null) {
	if ( empty($api_key) ) {
		$api_key = get_option('servis_yonetimi_maps_api_key', '');
	}

	if ( empty($api_key) || empty($coordinates) || count($coordinates) < 2 ) {
		return $coordinates;
	}

	// Directions API kullanarak en kısa rotayı hesapla
	$waypoints = array();
	for ( $i = 1; $i < count($coordinates) - 1; $i++ ) {
		$waypoints[] = $coordinates[$i]['lat'] . ',' . $coordinates[$i]['lng'];
	}

	$origin = $coordinates[0]['lat'] . ',' . $coordinates[0]['lng'];
	$destination = $coordinates[count($coordinates) - 1]['lat'] . ',' . $coordinates[count($coordinates) - 1]['lng'];

	$url = add_query_arg(array(
		'origin' => $origin,
		'destination' => $destination,
		'waypoints' => 'optimize:true|' . implode('|', $waypoints),
		'key' => $api_key,
		'language' => 'tr',
	), 'https://maps.googleapis.com/maps/api/directions/json');

	$response = wp_remote_get($url);
	if ( is_wp_error($response) ) {
		return $coordinates;
	}

	$body = wp_remote_retrieve_body($response);
	$data = json_decode($body, true);

	if ( isset($data['status']) && $data['status'] === 'OK' && ! empty($data['routes']) ) {
		$route = $data['routes'][0];
		$optimized_waypoint_order = $route['waypoint_order'] ?? array();

		// Optimize edilmiş sıraya göre koordinatları yeniden düzenle
		$optimized = array($coordinates[0]); // Origin
		foreach ( $optimized_waypoint_order as $index ) {
			$optimized[] = $coordinates[$index + 1];
		}
		$optimized[] = $coordinates[count($coordinates) - 1]; // Destination

		return $optimized;
	}

	return $coordinates;
}

/**
 * İki nokta arası mesafe hesapla (Haversine formülü)
 */
function servis_yonetimi_calculate_distance($lat1, $lng1, $lat2, $lng2) {
	$earth_radius = 6371; // km

	$d_lat = deg2rad($lat2 - $lat1);
	$d_lng = deg2rad($lng2 - $lng1);

	$a = sin($d_lat / 2) * sin($d_lat / 2) +
		cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
		sin($d_lng / 2) * sin($d_lng / 2);

	$c = 2 * atan2(sqrt($a), sqrt(1 - $a));
	$distance = $earth_radius * $c;

	return round($distance, 2);
}

/**
 * Güzergah araması - belirli bir konuma yakın servisleri bul
 */
function servis_yonetimi_find_nearby_services($lat, $lng, $radius_km = 5, $limit = 10) {
	global $wpdb;
	$table_servisler = $wpdb->prefix . 'servisler';
	$table_guzergah = $wpdb->prefix . 'servis_guzergah_noktalari';

	// Tüm servislerin duraklarını kontrol et
	$servisler = servis_get_all('aktif');
	$results = array();

	foreach ( $servisler as $servis ) {
		$duraklar = servis_get_duraklari($servis->id);
		$min_distance = null;
		$closest_durak = null;

		foreach ( $duraklar as $durak ) {
			$distance = servis_yonetimi_calculate_distance($lat, $lng, floatval($durak->lat), floatval($durak->lng));
			if ( $distance <= $radius_km ) {
				if ( $min_distance === null || $distance < $min_distance ) {
					$min_distance = $distance;
					$closest_durak = $durak;
				}
			}
		}

		if ( $min_distance !== null ) {
			$results[] = array(
				'servis' => $servis,
				'distance' => $min_distance,
				'closest_durak' => $closest_durak,
			);
		}
	}

	// Mesafeye göre sırala
	usort($results, function($a, $b) {
		return $a['distance'] <=> $b['distance'];
	});

	// Limit uygula
	return array_slice($results, 0, $limit);
}

