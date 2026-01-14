<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Değerlendirme Modülü - Raporlar
 */

/**
 * Tüm servislerin ortalama puanlarını getir
 */
function servis_get_tum_ortalama_puanlar() {
	global $wpdb;
	$table_degerlendirmeler = $wpdb->prefix . 'servis_degerlendirmeler';
	$table_servisler = $wpdb->prefix . 'servisler';

	return $wpdb->get_results(
		"SELECT s.id, s.servis_no, s.hizmet_bolgesi, 
			AVG(d.puan) as ortalama, COUNT(d.id) as degerlendirme_sayisi
		 FROM {$table_servisler} s
		 LEFT JOIN {$table_degerlendirmeler} d ON s.id = d.servis_id
		 GROUP BY s.id
		 ORDER BY ortalama DESC, degerlendirme_sayisi DESC"
	);
}

