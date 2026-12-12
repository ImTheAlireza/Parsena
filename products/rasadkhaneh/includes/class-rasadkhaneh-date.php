<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared date, timezone and digit helpers (Jalali calendar, Persian digits).
 *
 * Single source for the logic that was previously repeated in the API,
 * Telegram and Tracking classes. Requires WordPress 5.3+ for wp_timezone(),
 * which the plugin already requires (6.0+).
 */
final class Rasadkhaneh_Date {

	const MONTHS = array(
		1  => 'فروردین',
		2  => 'اردیبهشت',
		3  => 'خرداد',
		4  => 'تیر',
		5  => 'مرداد',
		6  => 'شهریور',
		7  => 'مهر',
		8  => 'آبان',
		9  => 'آذر',
		10 => 'دی',
		11 => 'بهمن',
		12 => 'اسفند',
	);

	const WEEKDAYS = array(
		'Sat' => 'شنبه',
		'Sun' => 'یکشنبه',
		'Mon' => 'دوشنبه',
		'Tue' => 'سه‌شنبه',
		'Wed' => 'چهارشنبه',
		'Thu' => 'پنج‌شنبه',
		'Fri' => 'جمعه',
	);

	const EN_DIGITS = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
	const FA_DIGITS = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
	const AR_DIGITS = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' );

	/**
	 * Site timezone (wp_timezone, then timezone_string, then gmt_offset).
	 *
	 * @return DateTimeZone
	 */
	public static function timezone() {
		if ( function_exists( 'wp_timezone' ) ) {
			return wp_timezone();
		}
		$tz_string = get_option( 'timezone_string' );
		if ( $tz_string ) {
			try {
				return new DateTimeZone( $tz_string );
			} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
			}
		}
		$offset  = (float) get_option( 'gmt_offset', 0 );
		$hours   = (int) $offset;
		$minutes = abs( ( $offset - $hours ) * 60 );
		$sign    = $offset < 0 ? '-' : '+';
		return new DateTimeZone( sprintf( '%s%02d:%02d', $sign, abs( $hours ), $minutes ) );
	}

	/**
	 * Convert ASCII digits to Persian digits.
	 *
	 * @param mixed $str Value to convert.
	 * @return string
	 */
	public static function to_fa_digits( $str ) {
		return str_replace( self::EN_DIGITS, self::FA_DIGITS, (string) $str );
	}

	/**
	 * Convert Persian and Arabic-Indic digits to ASCII digits.
	 *
	 * @param mixed $str Value to convert.
	 * @return string
	 */
	public static function to_en_digits( $str ) {
		return str_replace( self::AR_DIGITS, self::EN_DIGITS, str_replace( self::FA_DIGITS, self::EN_DIGITS, (string) $str ) );
	}

	/**
	 * Pure Gregorian to Jalali (Shamsi) conversion.
	 *
	 * @return array{0:int,1:int,2:int} Jalali year, month, day.
	 */
	public static function gregorian_to_jalali( $gy, $gm, $gd ) {
		$gy    = (int) $gy;
		$gm    = (int) $gm;
		$gd    = (int) $gd;
		$g_d_m = array( 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 );
		$gy2   = ( $gm > 2 ) ? ( $gy + 1 ) : $gy;
		$days  = 355666 + ( 365 * $gy ) + intdiv( $gy2 + 3, 4 ) - intdiv( $gy2 + 99, 100 ) + intdiv( $gy2 + 399, 400 ) + $gd + $g_d_m[ $gm - 1 ];
		$jy    = -1595 + ( 33 * intdiv( $days, 12053 ) );
		$days %= 12053;
		$jy   += 4 * intdiv( $days, 1461 );
		$days %= 1461;
		if ( $days > 365 ) {
			$jy   += intdiv( $days - 1, 365 );
			$days  = ( $days - 1 ) % 365;
		}
		if ( $days < 186 ) {
			$jm = 1 + intdiv( $days, 31 );
			$jd = 1 + ( $days % 31 );
		} else {
			$jm = 7 + intdiv( $days - 186, 30 );
			$jd = 1 + ( ( $days - 186 ) % 30 );
		}
		return array( $jy, $jm, $jd );
	}

	/**
	 * Format a Unix timestamp as a Jalali date/time in the site timezone.
	 *
	 * Modes:
	 *  - date     : "5 دی 1405"
	 *  - short    : "5 دی"
	 *  - month    : "دی 1405"
	 *  - time     : "14:30"
	 *  - full     : "5 دی 1405 — 14:30"
	 *  - weekday  : "یکشنبه"
	 *  - ymd_hm   : "1405-10-05 14:30" (zero-padded)
	 *
	 * @param int    $ts         Unix timestamp.
	 * @param string $mode       One of the modes above. Unknown values use 'date'.
	 * @param bool   $fa_digits  Convert digits to Persian. Tracking uses false.
	 * @return string
	 */
	public static function format( $ts, $mode = 'date', $fa_digits = true ) {
		$dt = ( new DateTimeImmutable( '@' . (int) $ts ) )->setTimezone( self::timezone() );

		if ( 'weekday' === $mode ) {
			return self::WEEKDAYS[ $dt->format( 'D' ) ] ?? '';
		}

		list( $jy, $jm, $jd ) = self::gregorian_to_jalali( (int) $dt->format( 'Y' ), (int) $dt->format( 'n' ), (int) $dt->format( 'j' ) );
		$m_name               = self::MONTHS[ $jm ] ?? '';
		$hm                   = $dt->format( 'H:i' );

		switch ( $mode ) {
			case 'short':
				$out = $jd . ' ' . $m_name;
				break;
			case 'month':
				$out = $m_name . ' ' . $jy;
				break;
			case 'time':
				$out = $hm;
				break;
			case 'full':
				$out = $jd . ' ' . $m_name . ' ' . $jy . ' — ' . $hm;
				break;
			case 'ymd_hm':
				$out = sprintf( '%04d-%02d-%02d %s', $jy, $jm, $jd, $hm );
				break;
			default:
				$out = $jd . ' ' . $m_name . ' ' . $jy;
				break;
		}

		return $fa_digits ? self::to_fa_digits( $out ) : $out;
	}

	/**
	 * Backwards-compatible alias for formatting a timestamp in Jalali.
	 */
	public static function format_jalali( $ts, $mode = 'full', $fa_digits = true ) {
		if ( false !== strpos( (string) $mode, 'Y' ) ) {
			$mode = 'ymd_hm';
		}
		return self::format( $ts, $mode, $fa_digits );
	}
}
