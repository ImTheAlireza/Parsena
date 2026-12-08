<?php
/**
 * Plugin Name:       آشنا | ورود و ثبت‌نام با کد یکبارمصرف
 * Plugin URI:        https://parsena.ir/ashna
 * Description:       پلاگین جامع ورود و ثبت‌نام یکپارچه با کد یکبارمصرف (OTP)، ورود با گوگل و تلگرام و ورود بیومتریک بدون رمز (Passkey / WebAuthn) از طریق پیامک، پیام‌رسان بله و ایمیل همراه با یکپارچگی کامل ووکامرس و ویجت اختصاصی المنتور.
 * Version:           3.2.0
 * Requires at least: 5.8
 * Requires PHP:      8.2
 * Author:            پارسنا
 * Author URI:        https://parsena.ir
 * Text Domain:       ashna-otp
 * Domain Path:       /languages
 * License:           GPL v2 or later
 */


if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'ASHNA_OTP_VERSION' ) ) {
	define( 'ASHNA_OTP_VERSION', '3.2.0' );
}
if ( ! defined( 'ASHNA_OTP_FILE' ) ) {
	define( 'ASHNA_OTP_FILE', __FILE__ );
}
if ( ! defined( 'ASHNA_OTP_PATH' ) ) {
	define( 'ASHNA_OTP_PATH', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'ASHNA_OTP_URL' ) ) {
	define( 'ASHNA_OTP_URL', plugin_dir_url( __FILE__ ) );
}
if ( ! defined( 'ASHNA_OTP_BASENAME' ) ) {
	define( 'ASHNA_OTP_BASENAME', plugin_basename( __FILE__ ) );
}

// WooCommerce feature compatibility: Ashna never reads or writes orders (safe with HPOS), and its
// checkout sign-in box is rendered on the block checkout as well as the classic one.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', ASHNA_OTP_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', ASHNA_OTP_FILE, true );
		}
	}
);

final class Ashna_License_Bootstrap {

	/** No service is booted unless the verifier explicitly returns true. */
	private static $status = 'pending';

	/** Read-only diagnostic status; does not re-run the verifier. */
	public static function get_status() {
		return self::$status;
	}

	/**
	 * Run after plugin files and WordPress pluggable functions are available.
	 * During the activation sandbox plugins_loaded has already fired, so this
	 * method is called immediately to register activation hooks in time.
	 */
	public static function run() {
		if ( 'pending' !== self::$status ) {
			return;
		}
		self::$status = 'checking';

		$guard_class = 'Ashna_License_Guard';
		$guard_path  = ASHNA_OTP_PATH . 'includes' . DIRECTORY_SEPARATOR . 'class-ashna-license-guard.php';

		if ( ! is_file( $guard_path ) || ! is_readable( $guard_path ) ) {
			self::fail( 'license_guard_missing', 'فایل بررسی لایسنس آشنا (includes/class-ashna-license-guard.php) موجود یا قابل خواندن نیست.' );
			return;
		}

		try {
			// Detect ionCube-encoded guard before inclusion so missing Loader fails with a safe notice.
			$guard_head = @file_get_contents( $guard_path, false, null, 0, 512 );
			if ( is_string( $guard_head )
				&& preg_match( '/<\?php\s*\/\/(?:ICB0|[0-9A-F]{5})\b/i', $guard_head )
				&& ! extension_loaded( 'ionCube Loader' ) ) {
				self::fail( 'license_loader_missing', 'فایل بررسی لایسنس ionCube است و ionCube Loader روی این نسخه از PHP وب فعال نیست. لودر را روی همان PHP وب فعال کنید و صفحه را دوباره بارگذاری کنید.' );
				return;
			}

			// Avoid accepting a spoofed predeclared guard class from another path.
			if ( class_exists( $guard_class, false ) ) {
				$reflection = new ReflectionClass( $guard_class );
				$class_file = $reflection->getFileName();
				if ( ! $class_file || realpath( $class_file ) !== realpath( $guard_path ) ) {
					self::fail( 'license_class_conflict', 'کلاس بررسی لایسنس از فایل دیگری بارگذاری شده است. فعال‌بودن هم‌زمان نسخه‌های دیگر آشنا را بررسی کنید.' );
					return;
				}
			}

			require_once $guard_path;

			if ( ! class_exists( $guard_class, false ) || ! method_exists( $guard_class, 'check' ) || ! method_exists( $guard_class, 'is_active' ) ) {
				self::fail( 'license_guard_invalid', 'فایل بررسی لایسنس ساختار معتبر ندارد. فایل‌های کامل نسخهٔ ۳.۲.۰ را بررسی کنید.' );
				return;
			}

			$reflection = new ReflectionClass( $guard_class );
			$class_file = $reflection->getFileName();
			if ( ! $class_file || realpath( $class_file ) !== realpath( $guard_path ) ) {
				self::fail( 'license_class_conflict', 'کلاس بررسی لایسنس از فایل دیگری بارگذاری شده است. فعال‌بودن هم‌زمان نسخه‌های دیگر آشنا را بررسی کنید.' );
				return;
			}

			$license_check = Ashna_License_Guard::check( ASHNA_OTP_PATH );
			if ( ! is_array( $license_check ) || empty( $license_check['ok'] ) || true !== Ashna_License_Guard::is_active( ASHNA_OTP_PATH ) ) {
				$err_code = is_array( $license_check ) && ! empty( $license_check['code'] ) ? (string) $license_check['code'] : 'license_inactive';
				$err_msg  = is_array( $license_check ) && ! empty( $license_check['message'] ) ? (string) $license_check['message'] : 'لایسنس محصول فعال نیست یا بررسی فایل آن ناموفق بود.';
				$err_diag = is_array( $license_check ) && ! empty( $license_check['diagnostic'] ) ? (string) $license_check['diagnostic'] : '';
				self::fail( $err_code, $err_msg, $err_diag );
				return;
			}

			// Verify the core runtime file before autoloading plugin services.
			$core_path = ASHNA_OTP_PATH . 'includes/class-ashna-protected-core.php';
			if ( ! is_file( $core_path ) || ! is_readable( $core_path ) ) {
				self::fail( 'license_runtime_error', 'فایل هستهٔ افزونه موجود یا قابل خواندن نیست. فایل‌های کامل این نسخه را دوباره نصب کنید.' );
				return;
			}
			// If the core is also ionCube-encoded, ensure Loader is present before loading it.
			$core_head = @file_get_contents( $core_path, false, null, 0, 512 );
			if ( is_string( $core_head )
				&& preg_match( '/<\?php\s*\/\/(?:ICB0|[0-9A-F]{5})\b/i', $core_head )
				&& ! extension_loaded( 'ionCube Loader' ) ) {
				self::fail( 'license_loader_missing', 'فایل محافظت‌شدهٔ آشنا به ionCube Loader سازگار روی PHP وب نیاز دارد. لودر را فعال کنید و صفحه را دوباره بارگذاری کنید.' );
				return;
			}
		} catch ( Throwable $error ) {
			// Do not print exception messages or traces, which may contain secrets.
			$diagnostic = sprintf( '%s @ %s:%d', get_class( $error ), basename( $error->getFile() ), $error->getLine() );
			self::fail( 'license_runtime_error', 'اجرای فایل یا بررسی لایسنس با خطا مواجه شد. سازگاری فایل لایسنس، PHP و افزونهٔ مدیریت راست‌چین را بررسی کنید.', $diagnostic );
			return;
		}

		// Execute the protected core outside the license catch so errors in
		// plugin services are never hidden or mislabeled as licensing failures.
		require_once ASHNA_OTP_PATH . 'includes/class-ashna-autoloader.php';
		Ashna_Autoloader::register();

		// The distribution core independently verifies RTL License before declaring Ashna_Plugin.
		if ( ! class_exists( 'Ashna_Plugin' ) ) {
			self::fail( 'license_inactive', 'بررسی مستقل هستهٔ محافظت‌شده ناموفق بود؛ فعال‌بودن لایسنس و فایل‌های همین نسخه را بررسی کنید.' );
			return;
		}

		if ( ! function_exists( 'ashna_otp' ) ) {
			/** @return Ashna_Plugin */
			function ashna_otp() {
				return Ashna_Plugin::instance();
			}
		}

		ashna_otp();
		self::$status = 'active';
	}

	/** Fail closed with a capability-restricted, escaped diagnostic notice. */
	private static function fail( $code, $message, $diagnostic = '' ) {
		self::$status = $code;
		if ( $diagnostic && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( '[Ashna] ' . $code . ': ' . $diagnostic ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}

		$notice = static function () use ( $code, $message, $diagnostic ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}
			?>
			<div class="notice notice-error" dir="rtl">
				<p><strong>افزونهٔ آشنا فعال نیست:</strong> <?php echo esc_html( $message ); ?></p>
				<p><code dir="ltr"><?php echo esc_html( $code ); ?></code><?php if ( $diagnostic ) : ?> — <code dir="ltr"><?php echo esc_html( $diagnostic ); ?></code><?php endif; ?></p>
			</div>
			<?php
		};
		add_action( 'admin_notices', $notice );
		add_action( 'network_admin_notices', $notice );
	}
}

if ( did_action( 'plugins_loaded' ) ) {
	Ashna_License_Bootstrap::run();
} else {
	add_action( 'plugins_loaded', array( 'Ashna_License_Bootstrap', 'run' ), 20 );
}
