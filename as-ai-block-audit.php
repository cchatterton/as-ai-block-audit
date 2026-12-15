<?php
/**
 * Plugin Name: AS AI Block Audit
 * Description: Find inline styles, hard-coded colours and pixel values in page blocks.
 * Version: 0.1.10
 * Author: AlphaSys
 * Author URI: https://alphasys.com.au
 * Update URI: https://github.com/cchatterton/as-ai-block-audit
 * AlphaSys Controller API: 1
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: as-ai-block-audit
 */

defined( 'ABSPATH' ) || exit;

define( 'ASABA_VERSION', '0.1.10' );
define( 'ASABA_SCANNER_VERSION', '0.1.10' );
define( 'ASABA_FILE', __FILE__ );

require_once __DIR__ . '/includes/controller-client.php';
require_once __DIR__ . '/includes/class-asaba-audit.php';
asuc_client_register( __FILE__, 'as-ai-block-audit' );
ASABA_Audit::init();
