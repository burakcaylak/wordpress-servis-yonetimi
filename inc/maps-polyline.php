<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Polyline/Polygon encoding/decoding
 * Google Maps Polyline Encoding Algorithm
 */

/**
 * Polyline encode (lat/lng array'den encoded string'e)
 */
function servis_polyline_encode($points) {
	if ( empty($points) || ! is_array($points) ) {
		return '';
	}

	$encoded = '';
	$prev_lat = 0;
	$prev_lng = 0;

	foreach ( $points as $point ) {
		$lat = isset($point['lat']) ? floatval($point['lat']) : 0;
		$lng = isset($point['lng']) ? floatval($point['lng']) : 0;

		$lat = round($lat * 1e5);
		$lng = round($lng * 1e5);

		$d_lat = $lat - $prev_lat;
		$d_lng = $lng - $prev_lng;

		$encoded .= servis_polyline_encode_value($d_lat);
		$encoded .= servis_polyline_encode_value($d_lng);

		$prev_lat = $lat;
		$prev_lng = $lng;
	}

	return $encoded;
}

/**
 * Polyline encode single value
 */
function servis_polyline_encode_value($value) {
	$value = ($value < 0) ? ~($value << 1) : ($value << 1);
	$encoded = '';

	while ( $value >= 0x20 ) {
		$encoded .= chr((0x20 | ($value & 0x1f)) + 63);
		$value >>= 5;
	}

	$encoded .= chr($value + 63);
	return $encoded;
}

/**
 * Polyline decode (encoded string'den lat/lng array'e)
 */
function servis_polyline_decode($encoded) {
	$points = array();
	$index = 0;
	$len = strlen($encoded);
	$lat = 0;
	$lng = 0;

	while ( $index < $len ) {
		$b = 0;
		$shift = 0;
		$result = 0;

		do {
			$b = ord($encoded[$index++]) - 63;
			$result |= ($b & 0x1f) << $shift;
			$shift += 5;
		} while ( $b >= 0x20 );

		$d_lat = (($result & 1) ? ~($result >> 1) : ($result >> 1));
		$lat += $d_lat;

		$shift = 0;
		$result = 0;

		do {
			$b = ord($encoded[$index++]) - 63;
			$result |= ($b & 0x1f) << $shift;
			$shift += 5;
		} while ( $b >= 0x20 );

		$d_lng = (($result & 1) ? ~($result >> 1) : ($result >> 1));
		$lng += $d_lng;

		$points[] = array(
			'lat' => $lat * 1e-5,
			'lng' => $lng * 1e-5,
		);
	}

	return $points;
}


