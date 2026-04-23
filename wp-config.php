<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the
 * installation. You don't have to use the web site, you can
 * copy this file to "wp-config.php" and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * MySQL settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://codex.wordpress.org/Editing_wp-config.php
 *
 * @package WordPress
 */

// ** MySQL settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'hostipesp' );

/** MySQL database username */
define( 'DB_USER', 'hostipesp' );

/** MySQL database password */
define( 'DB_PASSWORD', 'NovaSenha2026!' );

/** MySQL hostname */
define( 'DB_HOST', 'hostipesp.mysql.dbaas.com.br' );

/** Database Charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8' );

/** The Database Collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**
 * Authentication Unique Keys and Salts.
 *
 * Change these to different unique phrases!
 * You can generate these using the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}
 * You can change these at any point in time to invalidate all existing cookies. This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',          '@u?fx<q=*hd9&/0hK2Yj4f5HM1sU,,djzHj,UZ7fzlg?QOZzz+!9lY;7he[?5Obf' );
define( 'SECURE_AUTH_KEY',   'NUR;aW|!|ff/fnF?B,Vm-|Z(:I4K{@;>/(GR$8|-XKzSro15Rn[^~03Yz{K[XEnT' );
define( 'LOGGED_IN_KEY',     '#*B9i><-{UX3$fsjpLtL!U@a!4B-iin_PetG%p?SZxoTAz/TSOa -X`*jl/o4lSo' );
define( 'NONCE_KEY',         '^vWx8jJEh`me4nHD.FP|uGJl(ClmC&UjSYGxM5Tca9})i}bw5%PoirUnA&@,i~4c' );
define( 'AUTH_SALT',         'TCS;g%1M&l?F^Cad1{AiXL5p.M$^%cugPx|Z!zthHe&y]7Y!Xk=Va6Z_]d U$sYE' );
define( 'SECURE_AUTH_SALT',  'o~&}q7/TO.vauZ)J~Oi;1Gn)505<[,(}+&ruhb&{::I|$EkSt:w(i]Q2<cr0mqkl' );
define( 'LOGGED_IN_SALT',    'RKQRS@?j7K k9ZrWsF=BLuHU-X0GDMK476Cjq<Kd?+N ov8&]8RCi&o9lWF4L4Ut' );
define( 'NONCE_SALT',        'a|d:]Vt+x-G~Mq2ZNR;]NnTO%{9#fqOsGoe{CZ3&*?$h{P0BlewbgQJ<H</f}[0z' );
define( 'WP_CACHE_KEY_SALT', ',YU}TPIg[?nzSOfQ7K;{_TYnI9}UL~*P#m9*U?=hnC9ed<Ok9l`Nt%~Jw>2b.PkF' );

/**
 * WordPress Database Table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 */
$table_prefix = 'wordpress_';

/**
 * Debug Settings
 * 
 * WP_DEBUG - Controls the display of errors
 * WP_DEBUG_DISPLAY - Controls whether errors are displayed on screen
 * WP_DEBUG_LOG - Logs errors to wp-content/debug.log file
 * WP_DISABLE_FATAL_ERROR_HANDLER - Disables WordPress fatal error handler
 * 
 * @since 2026-04-01 - Updated for PHP 8.3 compatibility
 */
// Disable debug display on live site
define( 'WP_DEBUG', false );
define( 'WP_DEBUG_DISPLAY', false );

// Enable error logging (optional - can be enabled for troubleshooting)
// define( 'WP_DEBUG_LOG', true );

// Disable WordPress fatal error handler to allow proper error display
define( 'WP_DISABLE_FATAL_ERROR_HANDLER', false );

/**
 * Increase PHP memory limit (optional - helps with memory issues)
 */
// define( 'WP_MEMORY_LIMIT', '256M' );
// define( 'WP_MAX_MEMORY_LIMIT', '512M' );
define('WP_HOME', 'https://ipesp.edu.br');
define('WP_SITEURL', 'https://ipesp.edu.br');

define('WP_ALLOW_REPAIR', true);

/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __FILE__ ) . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';