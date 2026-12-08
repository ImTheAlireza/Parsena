<?php
/**
 * Dedicated compact RTL License & SHA1 Integrity Guard.
 *
 * This lightweight file is the single place holding the expected RTL-Theme
 * license file SHA1 hash and activation check so you can encode ONLY this
 * small file (e.g. via ionCube Encoder) while keeping the rest of Ashna
 * fast and modular.
 *
 * @package Ashna
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Ashna_License_Guard {

	private const EXPECTED_HASH    = '9552b673b2377c68fa3025e19b17993b38b66d1e';
	private const LICENSE_CLASS    = 'RTL_License_c1595a7238d64f3a';
	private const LICENSE_FILENAME = 'RTL_License_c1595a7238d64f3a.php';

	/** @var array<string, mixed>|null */
	private static $result = null;

	/**
	 * Validate official RTL license file existence, SHA1 hash, class origin, and isActive().
	 *
	 * @param string $plugin_root Absolute plugin root path (defaults to parent of includes/).
	 * @return array{ok:bool,code:string,message:string,diagnostic?:string}
	 */
	public static function check( $plugin_root = '' ) {
		if ( is_array( self::$result ) ) {
			return self::$result;
		}

		$root = is_string( $plugin_root ) && '' !== $plugin_root
			? rtrim( $plugin_root, "/\\" )
			: dirname( __DIR__ );
		$license_path = $root . DIRECTORY_SEPARATOR . self::LICENSE_FILENAME;

		if ( ! is_file( $license_path ) || ! is_readable( $license_path ) ) {
			self::$result = array(
				'ok'      => false,
				'code'    => 'license_file_missing',
				'message' => 'فایل لایسنس راست‌چین موجود یا قابل خواندن نیست. فایل معتبر RTL_License_c1595a7238d64f3a.php را کنار ashna.php قرار دهید.',
			);
			return self::$result;
		}

		$file_hash = @sha1_file( $license_path );
		if ( ! is_string( $file_hash ) || ! hash_equals( self::EXPECTED_HASH, $file_hash ) ) {
			self::$result = array(
				'ok'      => false,
				'code'    => 'license_hash_mismatch',
				'message' => 'هش فایل لایسنس با نسخهٔ مورد انتظار افزونه مطابقت ندارد. از فایل اصلی متناظر با همین نسخه استفاده کنید.',
			);
			return self::$result;
		}

		$head = @file_get_contents( $license_path, false, null, 0, 512 );
		if ( is_string( $head )
			&& preg_match( '/<\?php\s*\/\/(?:ICB0|[0-9A-F]{5})\b/i', $head )
			&& ! extension_loaded( 'ionCube Loader' ) ) {
			self::$result = array(
				'ok'      => false,
				'code'    => 'license_loader_missing',
				'message' => 'فایل لایسنس ionCube است و ionCube Loader روی این نسخه از PHP وب فعال نیست. لودر را روی همان PHP وب فعال کنید و صفحه را دوباره بارگذاری کنید.',
			);
			return self::$result;
		}

		$expected_real = realpath( $license_path );
		$class_name    = self::LICENSE_CLASS;

		try {
			if ( class_exists( $class_name, false ) ) {
				$ref  = new \ReflectionClass( $class_name );
				$file = $ref->getFileName();
				if ( ! $file || ! $expected_real || realpath( $file ) !== $expected_real ) {
					self::$result = array(
						'ok'      => false,
						'code'    => 'license_class_conflict',
						'message' => 'کلاس هم‌نام لایسنس از فایل دیگری بارگذاری شده است. فعال‌بودن هم‌زمان نسخه‌های دیگر آشنا را بررسی کنید.',
					);
					return self::$result;
				}
			}

			require_once $license_path;

			if ( ! class_exists( $class_name, false ) ) {
				self::$result = array(
					'ok'      => false,
					'code'    => 'license_class_missing',
					'message' => 'فایل لایسنس، کلاس مورد انتظار را تعریف نکرده است. نسخهٔ فایل لایسنس را بررسی کنید.',
				);
				return self::$result;
			}

			$ref  = new \ReflectionClass( $class_name );
			$file = $ref->getFileName();
			if ( ! $file || ! $expected_real || realpath( $file ) !== $expected_real ) {
				self::$result = array(
					'ok'      => false,
					'code'    => 'license_class_conflict',
					'message' => 'کلاس هم‌نام لایسنس از فایل دیگری بارگذاری شده است. فعال‌بودن هم‌زمان نسخه‌های دیگر آشنا را بررسی کنید.',
				);
				return self::$result;
			}

			if ( ! method_exists( $class_name, 'isActive' ) || ! ( new \ReflectionMethod( $class_name, 'isActive' ) )->isPublic() ) {
				self::$result = array(
					'ok'      => false,
					'code'    => 'license_method_invalid',
					'message' => 'متد عمومی isActive در کلاس لایسنس در دسترس نیست. فایل لایسنس با این نسخه سازگار نیست.',
				);
				return self::$result;
			}

			$license_obj = new $class_name();
			if ( true !== $license_obj->{'isActive'}() ) {
				self::$result = array(
					'ok'      => false,
					'code'    => 'license_inactive',
					'message' => 'لایسنس محصول فعال نیست یا بررسی فایل آن ناموفق بود. آن را از طریق افزونهٔ مدیریت راست‌چین فعال کنید.',
				);
				return self::$result;
			}
		} catch ( \Throwable $error ) {
			self::$result = array(
				'ok'         => false,
				'code'       => 'license_runtime_error',
				'message'    => 'اجرای فایل یا بررسی لایسنس با خطا مواجه شد. سازگاری فایل لایسنس، PHP و افزونهٔ مدیریت راست‌چین را بررسی کنید.',
				'diagnostic' => sprintf( '%s @ %s:%d', get_class( $error ), basename( $error->getFile() ), $error->getLine() ),
			);
			return self::$result;
		}

		self::$result = array(
			'ok'      => true,
			'code'    => 'active',
			'message' => '',
		);
		return self::$result;
	}

	/**
	 * Strict boolean verifier called by Ashna bootstrap, autoloader, and core runtime.
	 *
	 * @param string $plugin_root Absolute plugin root path.
	 * @return bool
	 */
	public static function is_active( $plugin_root = '' ) {
		$res = self::check( $plugin_root );
		return is_array( $res ) && ! empty( $res['ok'] ) && 'active' === ( $res['code'] ?? '' );
	}
}
