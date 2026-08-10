<?php
		
	/**
	 * Initiate and load dotenv
	 */
	$root_dir   = dirname( __DIR__ );

	$dotenv = Dotenv\Dotenv::createImmutable( $root_dir );
	if( file_exists( $root_dir . '/.env' ) ){
	    $dotenv->load();
	    $dotenv->required( [ 'DB_NAME', 'DB_USER', 'DB_PASSWORD', 'WP_HOME', 'WP_SITEURL' ] );
	}

	// Web-root: `public` (Herd) of `public_html` (server), via WEB_ROOT in .env.
	$web_dir = $root_dir . '/' . ( $_ENV['WEB_ROOT'] ?? ( getenv('WEB_ROOT') ?: 'public' ) );

	/**
	 * Set environment type
	 */
	define( 'WP_ENV', $_ENV['WP_ENV'] ?: 'production' );
	define( 'WP_ENVIRONMENT_TYPE', $_ENV['WP_ENV'] ?: 'production');

	/**
	 * Error handling on development environment
	 */
	if( WP_ENV == 'development' ) {
		define( 'WP_DEBUG_DISPLAY', true );
		define( 'WP_DEBUG_LOG', true );
		define( 'WP_DEBUG', true );
	} else {
		define( 'WP_DEBUG_DISPLAY', false );
		define( 'WP_DEBUG_LOG', false );
		define( 'WP_DEBUG', false );
	}

	error_reporting(E_ALL);
	ini_set('display_errors', 'on');

	/**
	 * Set ABSPATH to correct directory
	 */
	if (!defined('ABSPATH')) {
	    define('ABSPATH', $web_dir . '/wp/');
	}
	
	/**
	 * Set correct paths
	 */
	define( 'WP_CONTENT_DIR',   $web_dir . '/content' );
	define( 'WP_CONTENT_URL',   $_ENV['WP_HOME'] . '/content' );
	define( 'WP_HOME',          $_ENV['WP_HOME'] );
	define( 'WP_SITEURL',       $_ENV['WP_SITEURL'] );
	
	/**
	 * Database settings
	 */
	define('DB_NAME',       $_ENV['DB_NAME']);
	define('DB_USER',       $_ENV['DB_USER']);
	define('DB_PASSWORD',   $_ENV['DB_PASSWORD']);
	define('DB_HOST',       $_ENV['DB_HOST'] ?: 'localhost');
	define('DB_CHARSET',    'utf8mb4');
	define('DB_COLLATE',    '');
	$table_prefix  =        $_ENV['DB_PREFIX'] ?: 'vmst_';
	
	/**
	 * Auth keys and Salts
	 */
	define('AUTH_KEY',          $_ENV['AUTH_KEY']);
	define('SECURE_AUTH_KEY',   $_ENV['SECURE_AUTH_KEY']);
	define('LOGGED_IN_KEY',     $_ENV['LOGGED_IN_KEY']);
	define('NONCE_KEY',         $_ENV['NONCE_KEY']);
	define('AUTH_SALT',         $_ENV['AUTH_SALT']);
	define('SECURE_AUTH_SALT',  $_ENV['SECURE_AUTH_SALT']);
	define('LOGGED_IN_SALT',    $_ENV['LOGGED_IN_SALT']);
	define('NONCE_SALT',        $_ENV['NONCE_SALT']);
	
	/**
	 * Set transfer method for plugins and updates
	 */
	if( !defined('FS_METHOD') ) 
	{
		define('FS_METHOD', 'direct');
	}
	
	/**
	 * Force a SSL connection
	 */
	$_SERVER['HTTPS'] = 'on';
	if( !defined('FORCE_SSL_ADMIN') )
	{
		define( 'FORCE_SSL_ADMIN', true );
	}
	
	/**
	 * Set the CDN location
	 */
	if( !defined('MANAGEDWPHOSTING_MEDIA') && isset($_ENV['CDN_MEDIA']) )
	{
		define( 'MANAGEDWPHOSTING_MEDIA', $_ENV['CDN_MEDIA'] );
	}

    /**
     * Disable default theme installs
     */
    define('CORE_UPGRADE_SKIP_NEW_BUNDLED', true);

	/**
	 * Disable default cron, gets triggered by server directly
	 */
	define('DISABLE_WP_CRON', true);
