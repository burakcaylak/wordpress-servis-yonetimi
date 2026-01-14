<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Veritabanı tablo oluşturma fonksiyonları
 */

function servis_yonetimi_create_tables() {
	global $wpdb;
	$charset_collate = $wpdb->get_charset_collate();
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	// 1. Araçlar Tablosu
	$table_araclar = $wpdb->prefix . 'servis_araclar';
	$sql_araclar = "CREATE TABLE {$table_araclar} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		plaka varchar(20) NOT NULL,
		marka varchar(50) NULL,
		model varchar(50) NULL,
		yil int(4) NULL,
		kapasite_asil int(4) NOT NULL DEFAULT 0,
		kapasite_yedek int(4) NOT NULL DEFAULT 0,
		gorsel bigint(20) unsigned NULL,
		stajyer tinyint(1) NOT NULL DEFAULT 0,
		taseron tinyint(1) NOT NULL DEFAULT 0,
		durum enum('aktif','pasif','bakimda') NOT NULL DEFAULT 'aktif',
		created_at datetime DEFAULT CURRENT_TIMESTAMP,
		updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		UNIQUE KEY plaka (plaka),
		KEY durum (durum)
	) {$charset_collate};";
	dbDelta($sql_araclar);

	// 2. Sürücüler Tablosu
	$table_suruculer = $wpdb->prefix . 'servis_suruculer';
	$sql_suruculer = "CREATE TABLE {$table_suruculer} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		adi varchar(100) NOT NULL,
		telefon varchar(20) NOT NULL,
		gorsel bigint(20) unsigned NULL,
		durum enum('aktif','pasif') NOT NULL DEFAULT 'aktif',
		created_at datetime DEFAULT CURRENT_TIMESTAMP,
		updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		KEY durum (durum)
	) {$charset_collate};";
	dbDelta($sql_suruculer);

	// 3. Ana Servis Tablosu (güncellenmiş - il/ilçe/semt yapısı)
	$table_servisler = $wpdb->prefix . 'servisler';
	$sql_servisler = "CREATE TABLE {$table_servisler} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		servis_no varchar(50) NOT NULL,
		hizmet_bolgesi varchar(100) NOT NULL,
		lokasyon varchar(100) NULL,
		semt varchar(100) NULL,
		il_id bigint(20) unsigned NULL,
		ilce_id bigint(20) unsigned NULL,
		semt_id bigint(20) unsigned NULL,
		hareket_saati time NOT NULL,
		donus_saati time NULL,
		arac_id bigint(20) unsigned NULL,
		surucu_id bigint(20) unsigned NULL,
		guzergah_polyline text NULL,
		guzergah_polygon text NULL,
		maps_embed_url text NULL,
		mevcut_yolcu_sayisi int(4) NOT NULL DEFAULT 0,
		durum enum('aktif','pasif','bakimda') NOT NULL DEFAULT 'aktif',
		servis_tipi enum('gidis','donus','cift') NOT NULL DEFAULT 'gidis',
		anahtar_kelimeler text NULL,
		created_at datetime DEFAULT CURRENT_TIMESTAMP,
		updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		UNIQUE KEY servis_no (servis_no),
		KEY hizmet_bolgesi (hizmet_bolgesi),
		KEY durum (durum),
		KEY lokasyon (lokasyon),
		KEY il_id (il_id),
		KEY ilce_id (ilce_id),
		KEY semt_id (semt_id),
		KEY arac_id (arac_id),
		KEY surucu_id (surucu_id)
	) {$charset_collate};";
	dbDelta($sql_servisler);
	
	// Anahtar kelimeler kolonunu ekle (eğer yoksa)
	$columns = $wpdb->get_col("DESC {$table_servisler}", 0);
	if ( ! in_array('anahtar_kelimeler', $columns) ) {
		$wpdb->query("ALTER TABLE {$table_servisler} ADD COLUMN anahtar_kelimeler text NULL AFTER servis_tipi");
	}
	
	// Güzergah noktaları kolonunu ekle (eğer yoksa)
	$columns = $wpdb->get_col("DESC {$table_servisler}", 0);
	if ( ! in_array('guzergah_noktalari', $columns) ) {
		$wpdb->query("ALTER TABLE {$table_servisler} ADD COLUMN guzergah_noktalari text NULL AFTER guzergah_polyline");
	}
	
	// Notlar kolonunu ekle (eğer yoksa)
	$columns = $wpdb->get_col("DESC {$table_servisler}", 0);
	if ( ! in_array('notlar', $columns) ) {
		$wpdb->query("ALTER TABLE {$table_servisler} ADD COLUMN notlar text NULL AFTER anahtar_kelimeler");
	}
	
	// Gidiş/Dönüş araç ve şoför kolonlarını ekle (eğer yoksa)
	$columns = $wpdb->get_col("DESC {$table_servisler}", 0);
	if ( ! in_array('gidis_arac_id', $columns) ) {
		$wpdb->query("ALTER TABLE {$table_servisler} ADD COLUMN gidis_arac_id bigint(20) unsigned NULL AFTER surucu_id");
		$wpdb->query("ALTER TABLE {$table_servisler} ADD INDEX gidis_arac_id (gidis_arac_id)");
	}
	if ( ! in_array('gidis_surucu_id', $columns) ) {
		$wpdb->query("ALTER TABLE {$table_servisler} ADD COLUMN gidis_surucu_id bigint(20) unsigned NULL AFTER gidis_arac_id");
		$wpdb->query("ALTER TABLE {$table_servisler} ADD INDEX gidis_surucu_id (gidis_surucu_id)");
	}
	if ( ! in_array('donus_arac_id', $columns) ) {
		$wpdb->query("ALTER TABLE {$table_servisler} ADD COLUMN donus_arac_id bigint(20) unsigned NULL AFTER gidis_surucu_id");
		$wpdb->query("ALTER TABLE {$table_servisler} ADD INDEX donus_arac_id (donus_arac_id)");
	}
	if ( ! in_array('donus_surucu_id', $columns) ) {
		$wpdb->query("ALTER TABLE {$table_servisler} ADD COLUMN donus_surucu_id bigint(20) unsigned NULL AFTER donus_arac_id");
		$wpdb->query("ALTER TABLE {$table_servisler} ADD INDEX donus_surucu_id (donus_surucu_id)");
	}
	
	// Mevcut arac_id ve surucu_id değerlerini gidiş için kullan (migration)
	$wpdb->query("UPDATE {$table_servisler} SET gidis_arac_id = arac_id WHERE gidis_arac_id IS NULL AND arac_id IS NOT NULL");
	$wpdb->query("UPDATE {$table_servisler} SET gidis_surucu_id = surucu_id WHERE gidis_surucu_id IS NULL AND surucu_id IS NOT NULL");

	// 4. Kullanıcı Atamaları Tablosu (güncellenmiş - gidiş/dönüş servis desteği)
	$table_kullanicilar = $wpdb->prefix . 'servis_kullanicilar';
	$sql_kullanicilar = "CREATE TABLE {$table_kullanicilar} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		gidis_servis_id bigint(20) unsigned NULL,
		donus_servis_id bigint(20) unsigned NULL,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		kayit_tipi enum('surekli','gunluk','degisiklik_talebi') NOT NULL DEFAULT 'surekli',
		gidis_bindi_durak_id bigint(20) unsigned NULL,
		gidis_bindi_durak_adi varchar(200) NULL,
		gidis_bindi_durak_no int(4) NULL,
		gidis_bindi_saat time NULL,
		gidis_indi_durak_id bigint(20) unsigned NULL,
		gidis_indi_durak_adi varchar(200) NULL,
		gidis_indi_durak_no int(4) NULL,
		gidis_indi_saat time NULL,
		donus_bindi_durak_id bigint(20) unsigned NULL,
		donus_bindi_durak_adi varchar(200) NULL,
		donus_bindi_durak_no int(4) NULL,
		donus_bindi_saat time NULL,
		donus_indi_durak_id bigint(20) unsigned NULL,
		donus_indi_durak_adi varchar(200) NULL,
		donus_indi_durak_no int(4) NULL,
		donus_indi_saat time NULL,
		kullanim_tarihi date NULL,
		kullanici_adi varchar(100) NULL,
		kullanici_email varchar(100) NULL,
		kullanici_telefon varchar(20) NULL,
		talep_durumu enum('beklemede','onaylandi','reddedildi','iptal') NOT NULL DEFAULT 'beklemede',
		talep_notu text NULL,
		onaylayan_user_id bigint(20) unsigned NULL,
		onay_tarihi datetime NULL,
		atama_tarihi datetime DEFAULT CURRENT_TIMESTAMP,
		created_at datetime DEFAULT CURRENT_TIMESTAMP,
		updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		KEY gidis_servis_id (gidis_servis_id),
		KEY donus_servis_id (donus_servis_id),
		KEY user_id (user_id),
		KEY kayit_tipi (kayit_tipi),
		KEY talep_durumu (talep_durumu),
		KEY kullanim_tarihi (kullanim_tarihi)
	) {$charset_collate};";
	dbDelta($sql_kullanicilar);
	
	// Kullanıcı adresi kolonunu ekle (eğer yoksa)
	$columns = $wpdb->get_col("DESC {$table_kullanicilar}", 0);
	if ( ! in_array('kullanici_adres', $columns) ) {
		$wpdb->query("ALTER TABLE {$table_kullanicilar} ADD COLUMN kullanici_adres text NULL AFTER kullanici_telefon");
	}
	
	// Haftalık servis değişimi için tarih aralığı kolonlarını ekle (eğer yoksa)
	$columns = $wpdb->get_col("DESC {$table_kullanicilar}", 0);
	if ( ! in_array('kullanim_baslangic_tarihi', $columns) ) {
		$wpdb->query("ALTER TABLE {$table_kullanicilar} ADD COLUMN kullanim_baslangic_tarihi date NULL AFTER kullanim_tarihi");
	}
	if ( ! in_array('kullanim_bitis_tarihi', $columns) ) {
		$wpdb->query("ALTER TABLE {$table_kullanicilar} ADD COLUMN kullanim_bitis_tarihi date NULL AFTER kullanim_baslangic_tarihi");
	}
	
	// Servis değişikliği için eski_servis_id kolonunu ekle (eğer yoksa)
	$columns = $wpdb->get_col("DESC {$table_kullanicilar}", 0);
	if ( ! in_array('eski_servis_id', $columns) ) {
		$wpdb->query("ALTER TABLE {$table_kullanicilar} ADD COLUMN eski_servis_id bigint(20) unsigned NULL AFTER gidis_servis_id");
		$wpdb->query("ALTER TABLE {$table_kullanicilar} ADD INDEX eski_servis_id (eski_servis_id)");
	}
	
	// Migration'ı manuel olarak tetikle (eğer kolonlar yoksa)
	$columns_check = $wpdb->get_col("DESC {$table_kullanicilar}", 0);
	if ( ! in_array('kullanim_baslangic_tarihi', $columns_check) || ! in_array('kullanim_bitis_tarihi', $columns_check) ) {
		// Tekrar dene
		if ( ! in_array('kullanim_baslangic_tarihi', $columns_check) ) {
			$wpdb->query("ALTER TABLE {$table_kullanicilar} ADD COLUMN kullanim_baslangic_tarihi date NULL");
		}
		if ( ! in_array('kullanim_bitis_tarihi', $columns_check) ) {
			$wpdb->query("ALTER TABLE {$table_kullanicilar} ADD COLUMN kullanim_bitis_tarihi date NULL");
		}
	}
	
	// 5. Güzergah Noktaları Tablosu (metro tarzı numaralandırma)
	$table_guzergah = $wpdb->prefix . 'servis_guzergah_noktalari';
	$sql_guzergah = "CREATE TABLE {$table_guzergah} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		servis_id bigint(20) unsigned NOT NULL,
		nokta_no int(4) NOT NULL,
		durak_adi varchar(200) NOT NULL,
		lat decimal(10,8) NOT NULL,
		lng decimal(11,8) NOT NULL,
		adres text NULL,
		aciklama text NULL,
		tahmini_saat time NULL,
		tahmini_saat_gidis time NULL,
		tahmini_saat_donus time NULL,
		yon enum('gidis','donus','her_ikisi') NOT NULL DEFAULT 'her_ikisi',
		created_at datetime DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		KEY servis_id (servis_id),
		KEY nokta_no (nokta_no),
		KEY yon (yon)
	) {$charset_collate};";
	dbDelta($sql_guzergah);
	
	// Kolonları ekle (eğer yoksa)
	$columns = $wpdb->get_col("DESC {$table_guzergah}", 0);
	if ( ! in_array('tahmini_saat_gidis', $columns) ) {
		$wpdb->query("ALTER TABLE {$table_guzergah} ADD COLUMN tahmini_saat_gidis time NULL AFTER tahmini_saat");
	}
	if ( ! in_array('tahmini_saat_donus', $columns) ) {
		$wpdb->query("ALTER TABLE {$table_guzergah} ADD COLUMN tahmini_saat_donus time NULL AFTER tahmini_saat_gidis");
	}

	// 6. Değerlendirme Kriterleri Tablosu (dinamik kriterler)
	$table_degerlendirme_kriterleri = $wpdb->prefix . 'servis_degerlendirme_kriterleri';
	$sql_degerlendirme_kriterleri = "CREATE TABLE {$table_degerlendirme_kriterleri} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		kriter_adi varchar(200) NOT NULL,
		aciklama text NULL,
		sira int(4) NOT NULL DEFAULT 0,
		durum enum('aktif','pasif') NOT NULL DEFAULT 'aktif',
		created_at datetime DEFAULT CURRENT_TIMESTAMP,
		updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		KEY durum (durum),
		KEY sira (sira)
	) {$charset_collate};";
	dbDelta($sql_degerlendirme_kriterleri);

	// 7. Değerlendirmeler Tablosu (güncellenmiş - dinamik kriterler)
	$table_degerlendirmeler = $wpdb->prefix . 'servis_degerlendirmeler';
	$sql_degerlendirmeler = "CREATE TABLE {$table_degerlendirmeler} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		servis_id bigint(20) unsigned NOT NULL,
		user_id bigint(20) unsigned NULL,
		user_ip varchar(64) NULL,
		kullanici_adi varchar(100) NULL,
		kullanici_email varchar(100) NULL,
		puan_genel decimal(2,1) NOT NULL,
		yorum text NULL,
		oylama_ayi varchar(7) NOT NULL,
		created_at datetime DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		KEY servis_id (servis_id),
		KEY user_id (user_id),
		KEY oylama_ayi (oylama_ayi),
		KEY user_ip (user_ip),
		KEY idx_servis_oylama_user (servis_id, oylama_ayi, user_id),
		KEY idx_servis_oylama_ip (servis_id, oylama_ayi, user_ip)
	) {$charset_collate};";
	dbDelta($sql_degerlendirmeler);

	// Değerlendirme kriter puanları tablosu
	$table_degerlendirme_puanlari = $wpdb->prefix . 'servis_degerlendirme_puanlari';
	$sql_degerlendirme_puanlari = "CREATE TABLE {$table_degerlendirme_puanlari} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		degerlendirme_id bigint(20) unsigned NOT NULL,
		kriter_id bigint(20) unsigned NOT NULL,
		puan decimal(2,1) NOT NULL,
		PRIMARY KEY  (id),
		KEY degerlendirme_id (degerlendirme_id),
		KEY kriter_id (kriter_id),
		UNIQUE KEY unique_degerlendirme_kriter (degerlendirme_id, kriter_id)
	) {$charset_collate};";
	dbDelta($sql_degerlendirme_puanlari);

	// Eski kolonları kontrol et ve gerekirse kaldır (migration)
	$columns = $wpdb->get_col("DESC {$table_degerlendirmeler}", 0);
	$old_columns = array('surucu_id', 'arac_id', 'puan_zamaninda_kalkis', 'puan_zamaninda_varis', 'puan_surucu_davranis', 'puan_arac_konfor', 'puan_guzergah_memnuniyet', 'tarih');
	foreach ( $old_columns as $old_col ) {
		if ( in_array($old_col, $columns) ) {
			// Eski kolonları kaldırmak yerine, yeni kolonları ekleyelim
			break;
		}
	}
	
	// Yeni kolonları ekle (eğer yoksa)
	if ( ! in_array('user_ip', $columns) ) {
		$wpdb->query("ALTER TABLE {$table_degerlendirmeler} ADD COLUMN user_ip varchar(64) NULL AFTER user_id");
	}
	if ( ! in_array('oylama_ayi', $columns) ) {
		$wpdb->query("ALTER TABLE {$table_degerlendirmeler} ADD COLUMN oylama_ayi varchar(7) NOT NULL DEFAULT '' AFTER yorum");
		$wpdb->query("ALTER TABLE {$table_degerlendirmeler} ADD INDEX oylama_ayi (oylama_ayi)");
		// Composite index'leri ekle (performans için)
		$wpdb->query("ALTER TABLE {$table_degerlendirmeler} ADD INDEX idx_servis_oylama_user (servis_id, oylama_ayi, user_id)");
		$wpdb->query("ALTER TABLE {$table_degerlendirmeler} ADD INDEX idx_servis_oylama_ip (servis_id, oylama_ayi, user_ip)");
	} else {
		// Index'lerin var olup olmadığını kontrol et
		$indexes = $wpdb->get_results("SHOW INDEX FROM {$table_degerlendirmeler}");
		$has_composite_user = false;
		$has_composite_ip = false;
		if ( $indexes ) {
			foreach ( $indexes as $index ) {
				if ( isset($index->Key_name) && $index->Key_name === 'idx_servis_oylama_user' ) {
					$has_composite_user = true;
				}
				if ( isset($index->Key_name) && $index->Key_name === 'idx_servis_oylama_ip' ) {
					$has_composite_ip = true;
				}
			}
		}
		if ( ! $has_composite_user ) {
			$wpdb->query("ALTER TABLE {$table_degerlendirmeler} ADD INDEX idx_servis_oylama_user (servis_id, oylama_ayi, user_id)");
		}
		if ( ! $has_composite_ip ) {
			$wpdb->query("ALTER TABLE {$table_degerlendirmeler} ADD INDEX idx_servis_oylama_ip (servis_id, oylama_ayi, user_ip)");
		}
	}
	if ( ! in_array('puan_genel', $columns) || $wpdb->get_col("DESC {$table_degerlendirmeler}", 1)[array_search('puan_genel', $columns)] !== 'decimal(2,1)') {
		// puan_genel'i decimal(2,1) yap
		$wpdb->query("ALTER TABLE {$table_degerlendirmeler} MODIFY COLUMN puan_genel decimal(2,1) NOT NULL");
	}
	// Eski unique index'i kontrol et ve gerekirse kaldır
	$indexes = $wpdb->get_results("SHOW INDEX FROM {$table_degerlendirmeler}");
	$has_unique_user_servis_ay = false;
	if ( $indexes ) {
		foreach ( $indexes as $index ) {
			if ( isset($index->Key_name) && $index->Key_name === 'unique_user_servis_ay' ) {
				$has_unique_user_servis_ay = true;
				break;
			}
		}
	}
	if ( $has_unique_user_servis_ay ) {
		// Eski index'i kaldırmaya çalış (hata verirse yok say)
		$wpdb->query("ALTER TABLE {$table_degerlendirmeler} DROP INDEX unique_user_servis_ay");
	}
	// Değerlendirme yapıldığında servisin bağlı olduğu araç ve sürücü bilgilerini kaydet (gidiş)
	if ( ! in_array('arac_id', $columns) ) {
		$wpdb->query("ALTER TABLE {$table_degerlendirmeler} ADD COLUMN arac_id bigint(20) unsigned NULL AFTER servis_id");
		$wpdb->query("ALTER TABLE {$table_degerlendirmeler} ADD INDEX arac_id (arac_id)");
	}
	if ( ! in_array('surucu_id', $columns) ) {
		$wpdb->query("ALTER TABLE {$table_degerlendirmeler} ADD COLUMN surucu_id bigint(20) unsigned NULL AFTER arac_id");
		$wpdb->query("ALTER TABLE {$table_degerlendirmeler} ADD INDEX surucu_id (surucu_id)");
	}
	
	// Dönüş araç ve sürücü kolonlarını ekle (eğer yoksa)
	if ( ! in_array('donus_arac_id', $columns) ) {
		$wpdb->query("ALTER TABLE {$table_degerlendirmeler} ADD COLUMN donus_arac_id bigint(20) unsigned NULL AFTER surucu_id");
		$wpdb->query("ALTER TABLE {$table_degerlendirmeler} ADD INDEX donus_arac_id (donus_arac_id)");
	}
	if ( ! in_array('donus_surucu_id', $columns) ) {
		$wpdb->query("ALTER TABLE {$table_degerlendirmeler} ADD COLUMN donus_surucu_id bigint(20) unsigned NULL AFTER donus_arac_id");
		$wpdb->query("ALTER TABLE {$table_degerlendirmeler} ADD INDEX donus_surucu_id (donus_surucu_id)");
	}

	// 5. Durum Log Tablosu
	$table_durum_log = $wpdb->prefix . 'servis_durum_log';
	$sql_durum_log = "CREATE TABLE {$table_durum_log} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		servis_id bigint(20) unsigned NOT NULL,
		eski_durum varchar(50) NULL,
		yeni_durum varchar(50) NOT NULL,
		degistiren_user_id bigint(20) unsigned NULL,
		aciklama text NULL,
		created_at datetime DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		KEY servis_id (servis_id),
		KEY created_at (created_at)
	) {$charset_collate};";
	dbDelta($sql_durum_log);

	// 6. Bildirimler Tablosu
	$table_bildirimler = $wpdb->prefix . 'servis_bildirimler';
	$sql_bildirimler = "CREATE TABLE {$table_bildirimler} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		servis_id bigint(20) unsigned NOT NULL,
		bildirim_tipi enum('gecikme','kapasite_dolu','surucu_degisikligi','servis_iptal','servis_degisiklik') NOT NULL,
		baslik varchar(200) NOT NULL,
		mesaj text NOT NULL,
		hedef_kullanicilar text NULL,
		gonderildi tinyint(1) NOT NULL DEFAULT 0,
		gonderim_tarihi datetime NULL,
		created_at datetime DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		KEY servis_id (servis_id),
		KEY bildirim_tipi (bildirim_tipi),
		KEY gonderildi (gonderildi)
	) {$charset_collate};";
	dbDelta($sql_bildirimler);

	// 7. Hizmet Bölgeleri Tablosu (kategori gibi)
	$table_hizmet_bolgeleri = $wpdb->prefix . 'servis_hizmet_bolgeleri';
	$sql_hizmet_bolgeleri = "CREATE TABLE {$table_hizmet_bolgeleri} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		adi varchar(100) NOT NULL,
		aciklama text NULL,
		sira int(4) NOT NULL DEFAULT 0,
		durum enum('aktif','pasif') NOT NULL DEFAULT 'aktif',
		created_at datetime DEFAULT CURRENT_TIMESTAMP,
		updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		UNIQUE KEY adi (adi),
		KEY durum (durum),
		KEY sira (sira)
	) {$charset_collate};";
	dbDelta($sql_hizmet_bolgeleri);

	// 8. İller Tablosu
	$table_iller = $wpdb->prefix . 'servis_iller';
	$sql_iller = "CREATE TABLE {$table_iller} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		adi varchar(100) NOT NULL,
		aciklama text NULL,
		sira int(4) NOT NULL DEFAULT 0,
		durum enum('aktif','pasif') NOT NULL DEFAULT 'aktif',
		created_at datetime DEFAULT CURRENT_TIMESTAMP,
		updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		UNIQUE KEY adi (adi),
		KEY durum (durum),
		KEY sira (sira)
	) {$charset_collate};";
	dbDelta($sql_iller);

	// 9. İlçeler Tablosu
	$table_ilceler = $wpdb->prefix . 'servis_ilceler';
	$sql_ilceler = "CREATE TABLE {$table_ilceler} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		il_id bigint(20) unsigned NOT NULL,
		adi varchar(100) NOT NULL,
		aciklama text NULL,
		sira int(4) NOT NULL DEFAULT 0,
		durum enum('aktif','pasif') NOT NULL DEFAULT 'aktif',
		created_at datetime DEFAULT CURRENT_TIMESTAMP,
		updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		KEY il_id (il_id),
		KEY durum (durum),
		KEY sira (sira)
	) {$charset_collate};";
	dbDelta($sql_ilceler);

	// 10. Semtler Tablosu
	$table_semtler = $wpdb->prefix . 'servis_semtler';
	$sql_semtler = "CREATE TABLE {$table_semtler} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		ilce_id bigint(20) unsigned NOT NULL,
		adi varchar(100) NOT NULL,
		aciklama text NULL,
		sira int(4) NOT NULL DEFAULT 0,
		durum enum('aktif','pasif') NOT NULL DEFAULT 'aktif',
		created_at datetime DEFAULT CURRENT_TIMESTAMP,
		updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		KEY ilce_id (ilce_id),
		KEY durum (durum),
		KEY sira (sira)
	) {$charset_collate};";
	dbDelta($sql_semtler);

	// 10. Yolcu Tipleri Tablosu (Hizmet Bölgeleri mantığı ile)
	$table_yolcu_tipleri = $wpdb->prefix . 'servis_yolcu_tipleri';
	$sql_yolcu_tipleri = "CREATE TABLE {$table_yolcu_tipleri} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		adi varchar(100) NOT NULL,
		aciklama text NULL,
		sira int(4) NOT NULL DEFAULT 0,
		durum enum('aktif','pasif') NOT NULL DEFAULT 'aktif',
		created_at datetime DEFAULT CURRENT_TIMESTAMP,
		updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		UNIQUE KEY adi (adi),
		KEY durum (durum),
		KEY sira (sira)
	) {$charset_collate};";
	dbDelta($sql_yolcu_tipleri);

	// 11. Yolcular Tablosu
	$table_yolcular = $wpdb->prefix . 'servis_yolcular';
	$sql_yolcular = "CREATE TABLE {$table_yolcular} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NULL,
		sirket varchar(200) NULL,
		adi_soyadi varchar(200) NOT NULL,
		ise_giris_tarihi date NULL,
		direktorluk varchar(200) NULL,
		bolum varchar(200) NULL,
		departman varchar(200) NULL,
		gorev varchar(200) NULL,
		unvan varchar(200) NULL,
		adres text NULL,
		adres_lat decimal(10,8) NULL,
		adres_lng decimal(11,8) NULL,
		iletisim varchar(200) NULL,
		yolcu_tipi_id bigint(20) unsigned NULL,
		notlar text NULL,
		created_at datetime DEFAULT CURRENT_TIMESTAMP,
		updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		KEY user_id (user_id),
		KEY yolcu_tipi_id (yolcu_tipi_id),
		KEY adi_soyadi (adi_soyadi)
	) {$charset_collate};";
	dbDelta($sql_yolcular);
	
	// Yeni kolonları ekle (eğer yoksa)
	$columns = $wpdb->get_col("DESC {$table_yolcular}", 0);
	if ( ! in_array('departman', $columns) ) {
		$wpdb->query("ALTER TABLE {$table_yolcular} ADD COLUMN departman varchar(200) NULL AFTER bolum");
	}
	if ( ! in_array('gorev', $columns) ) {
		$wpdb->query("ALTER TABLE {$table_yolcular} ADD COLUMN gorev varchar(200) NULL AFTER departman");
	}
	if ( ! in_array('unvan', $columns) ) {
		$wpdb->query("ALTER TABLE {$table_yolcular} ADD COLUMN unvan varchar(200) NULL AFTER gorev");
	}

	// 12. Yolcu-Servis Atamaları Tablosu
	$table_yolcu_servis_atamalari = $wpdb->prefix . 'servis_yolcu_servis_atamalari';
	$sql_yolcu_servis_atamalari = "CREATE TABLE {$table_yolcu_servis_atamalari} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		yolcu_id bigint(20) unsigned NOT NULL,
		gidis_servis_id bigint(20) unsigned NULL,
		donus_servis_id bigint(20) unsigned NULL,
		indi_nokta varchar(500) NULL,
		bindi_nokta varchar(500) NULL,
		notlar text NULL,
		created_at datetime DEFAULT CURRENT_TIMESTAMP,
		updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		KEY yolcu_id (yolcu_id),
		KEY gidis_servis_id (gidis_servis_id),
		KEY donus_servis_id (donus_servis_id)
	) {$charset_collate};";
	dbDelta($sql_yolcu_servis_atamalari);
	
	// Talep Mesajları/Açıklamaları Tablosu
	$table_talep_mesajlari = $wpdb->prefix . 'servis_talep_mesajlari';
	$sql_talep_mesajlari = "CREATE TABLE {$table_talep_mesajlari} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		talep_id bigint(20) unsigned NOT NULL,
		mesaj text NOT NULL,
		gonderici_user_id bigint(20) unsigned NOT NULL,
		created_at datetime DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		KEY talep_id (talep_id),
		KEY gonderici_user_id (gonderici_user_id),
		KEY created_at (created_at)
	) {$charset_collate};";
	dbDelta($sql_talep_mesajlari);
}

