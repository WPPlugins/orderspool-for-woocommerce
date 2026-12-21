<?php
/**
 * Capability helper for PrintFlow admin access.
 *
 * @package PrintFlow\Core
 */

declare(strict_types=1);

namespace PrintFlow\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Capabilities {

	public const MANAGE_CAP = 'manage_woocommerce';

	/**
	 * Whether the current user can manage PrintFlow settings and print orders.
	 */
	public static function can_manage(): bool {
		return current_user_can( self::MANAGE_CAP );
	}
}
