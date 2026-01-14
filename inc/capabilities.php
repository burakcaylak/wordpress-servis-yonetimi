<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Capability yönetimi
 * WordPress rolleri + özel capability'ler
 */

function servis_yonetimi_add_capabilities() {
	// Administrator rolüne tüm yetkileri ver
	$admin_role = get_role('administrator');
	if ( $admin_role ) {
		$admin_role->add_cap('manage_servisler');
		$admin_role->add_cap('edit_servisler');
		$admin_role->add_cap('delete_servisler');
		$admin_role->add_cap('view_servisler');
		$admin_role->add_cap('manage_servis_talepler');
		$admin_role->add_cap('view_servis_raporlar');
	}

	// Editor rolüne düzenleme yetkisi ver
	$editor_role = get_role('editor');
	if ( $editor_role ) {
		$editor_role->add_cap('edit_servisler');
		$editor_role->add_cap('view_servisler');
		$editor_role->add_cap('manage_servis_talepler');
		$editor_role->add_cap('view_servis_raporlar');
	}

	// Author rolüne görüntüleme yetkisi ver
	$author_role = get_role('author');
	if ( $author_role ) {
		$author_role->add_cap('view_servisler');
	}
}

function servis_yonetimi_remove_capabilities() {
	$roles = array('administrator', 'editor', 'author');
	$caps = array('manage_servisler', 'edit_servisler', 'delete_servisler', 'view_servisler', 'manage_servis_talepler', 'view_servis_raporlar');

	foreach ( $roles as $role_name ) {
		$role = get_role($role_name);
		if ( $role ) {
			foreach ( $caps as $cap ) {
				$role->remove_cap($cap);
			}
		}
	}
}

/**
 * Kullanıcının servis yönetimi yetkisi var mı kontrol et
 */
function servis_yonetimi_current_user_can($capability) {
	return current_user_can($capability);
}

