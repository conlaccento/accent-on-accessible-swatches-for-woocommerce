<?php

namespace IVSW;

defined( 'ABSPATH' ) || exit;

class Plugin {

	private static ?Plugin $instance = null;

	public static function get_instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function init(): void {
		require_once IVSW_DIR . 'includes/Utils.php';
		require_once IVSW_DIR . 'includes/AttributeMeta.php';
		require_once IVSW_DIR . 'includes/Settings.php';

		require_once IVSW_DIR . 'includes/Frontend.php';
		( new Frontend() )->init();

		if ( is_admin() ) {
			require_once IVSW_DIR . 'includes/Admin.php';
			( new Admin() )->init();
			( new Settings() )->init();
		}
	}
}
