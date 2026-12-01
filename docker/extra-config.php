// Public address of the site, supplied by Render. Falls back to the address stored in the database.
if ( getenv( 'RENDER_EXTERNAL_URL' ) ) {
	define( 'WP_HOME', getenv( 'RENDER_EXTERNAL_URL' ) );
	define( 'WP_SITEURL', getenv( 'RENDER_EXTERNAL_URL' ) );
}
// Render ends HTTPS at its proxy.
if ( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && 'https' === $_SERVER['HTTP_X_FORWARDED_PROTO'] ) {
	$_SERVER['HTTPS'] = 'on';
}
define( 'DISALLOW_FILE_EDIT', true );
define( 'WP_AUTO_UPDATE_CORE', false );
