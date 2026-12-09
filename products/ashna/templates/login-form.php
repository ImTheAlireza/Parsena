<?php
/**
 * Ashna Login / Register Form Template
 *
 * Can be overridden by copying to yourtheme/ashna/login-form.php
 *
 * @package Ashna
 * @var array $args Template arguments.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$login_mode       = Ashna_Helper::get_option( 'login_mode', 'phone_and_email' );
$otp_length       = absint( Ashna_Helper::get_option( 'otp_length', 5 ) );
$primary_color    = ! empty( $args['primary_color'] ) ? $args['primary_color'] : Ashna_Helper::get_option( 'primary_color', '#2563eb' );
$secondary_color  = ! empty( $args['secondary_color'] ) ? $args['secondary_color'] : Ashna_Helper::get_option( 'secondary_color', '#4f46e5' );
$button_bg_mode   = ! empty( $args['button_bg_mode'] ) ? $args['button_bg_mode'] : Ashna_Helper::get_option( 'button_bg_mode', 'solid' );
$card_bg_color    = ! empty( $args['card_bg_color'] ) ? $args['card_bg_color'] : Ashna_Helper::get_option( 'card_bg_color', '#ffffff' );
$text_color       = ! empty( $args['text_color'] ) ? $args['text_color'] : Ashna_Helper::get_option( 'text_color', '#111827' );
$border_radius    = isset( $args['border_radius'] ) && null !== $args['border_radius'] ? absint( $args['border_radius'] ) : absint( Ashna_Helper::get_option( 'border_radius', 16 ) );
$digit_box_style  = ! empty( $args['digit_box_style'] ) ? $args['digit_box_style'] : Ashna_Helper::get_option( 'digit_box_style', 'box' );
$glassmorphism    = isset( $args['glassmorphism'] ) && null !== $args['glassmorphism'] ? (bool) $args['glassmorphism'] : (bool) Ashna_Helper::get_option( 'glassmorphism', 0 );
$card_bg_opacity  = isset( $args['card_bg_opacity'] ) && null !== $args['card_bg_opacity'] ? absint( $args['card_bg_opacity'] ) : absint( Ashna_Helper::get_option( 'card_bg_opacity', 85 ) );
$backdrop_blur    = isset( $args['backdrop_blur'] ) && null !== $args['backdrop_blur'] ? absint( $args['backdrop_blur'] ) : absint( Ashna_Helper::get_option( 'backdrop_blur', 16 ) );
$card_shadow      = ! empty( $args['card_shadow'] ) ? $args['card_shadow'] : Ashna_Helper::get_option( 'card_shadow', 'medium' );
$card_border      = ! empty( $args['card_border_style'] ) ? $args['card_border_style'] : Ashna_Helper::get_option( 'card_border_style', 'subtle' );
$card_glow_color  = ! empty( $args['card_glow_color'] ) ? $args['card_glow_color'] : Ashna_Helper::get_option( 'card_glow_color', $primary_color );
$card_padding     = isset( $args['card_padding'] ) && null !== $args['card_padding'] ? absint( $args['card_padding'] ) : absint( Ashna_Helper::get_option( 'card_padding', 32 ) );
$font_family      = ! empty( $args['font_family'] ) ? $args['font_family'] : Ashna_Helper::get_option( 'font_family', 'vazirmatn' );
$title_size       = isset( $args['title_font_size'] ) && null !== $args['title_font_size'] ? absint( $args['title_font_size'] ) : absint( Ashna_Helper::get_option( 'title_font_size', 20 ) );
$subtitle_size    = isset( $args['subtitle_font_size'] ) && null !== $args['subtitle_font_size'] ? absint( $args['subtitle_font_size'] ) : absint( Ashna_Helper::get_option( 'subtitle_font_size', 14 ) );
$btn_size         = isset( $args['btn_font_size'] ) && null !== $args['btn_font_size'] ? absint( $args['btn_font_size'] ) : absint( Ashna_Helper::get_option( 'btn_font_size', 15 ) );
$input_style      = ! empty( $args['input_style'] ) ? $args['input_style'] : Ashna_Helper::get_option( 'input_style', 'filled' );
$input_height     = isset( $args['input_height'] ) && null !== $args['input_height'] ? absint( $args['input_height'] ) : absint( Ashna_Helper::get_option( 'input_height', 48 ) );
$input_bg_color   = ! empty( $args['input_bg_color'] ) ? $args['input_bg_color'] : Ashna_Helper::get_option( 'input_bg_color', '#f8fafc' );
$input_border_col = ! empty( $args['input_border_color'] ) ? $args['input_border_color'] : Ashna_Helper::get_option( 'input_border_color', '#d1d5db' );
$input_addon      = ! empty( $args['input_addon_style'] ) ? $args['input_addon_style'] : Ashna_Helper::get_option( 'input_addon_style', 'icon' );
$digit_box_size   = isset( $args['digit_box_size'] ) && null !== $args['digit_box_size'] ? absint( $args['digit_box_size'] ) : absint( Ashna_Helper::get_option( 'digit_box_size', 48 ) );
$digit_box_gap    = isset( $args['digit_box_gap'] ) && null !== $args['digit_box_gap'] ? absint( $args['digit_box_gap'] ) : absint( Ashna_Helper::get_option( 'digit_box_gap', 8 ) );
$timer_style      = ! empty( $args['timer_style'] ) ? $args['timer_style'] : Ashna_Helper::get_option( 'timer_style', 'progress_bar' );
$form_animation   = ! empty( $args['form_animation'] ) ? $args['form_animation'] : Ashna_Helper::get_option( 'form_animation', 'fade_up' );
$otp_auto_submit  = isset( $args['otp_auto_submit'] ) && null !== $args['otp_auto_submit'] ? (bool) $args['otp_auto_submit'] : (bool) Ashna_Helper::get_option( 'otp_auto_submit', 1 );
$error_shake      = isset( $args['error_shake_effect'] ) && null !== $args['error_shake_effect'] ? (bool) $args['error_shake_effect'] : (bool) Ashna_Helper::get_option( 'error_shake_effect', 1 );
$logo_url         = trim( (string) Ashna_Helper::get_option( 'logo_url', '' ) );
$raw_max_width    = isset( $args['max_width'] ) && null !== $args['max_width'] ? absint( $args['max_width'] ) : absint( Ashna_Helper::get_option( 'form_max_width', 420 ) );
$max_width        = max( 320, min( 640, $raw_max_width ) );
$allow_password   = (bool) Ashna_Helper::get_option( 'allow_password_login', 0 );
$enable_passkey   = (bool) Ashna_Helper::get_option( 'enable_passkey', 1 );
$passkey_prompt   = (bool) Ashna_Helper::get_option( 'passkey_prompt_after_otp', 1 );
$passkey_btn_text = Ashna_Helper::get_option( 'passkey_btn_text', 'ورود سریع با اثر انگشت / چهره (Passkey)' );
$show_terms       = (bool) Ashna_Helper::get_option( 'show_terms_checkbox', 0 );
$terms_text       = Ashna_Helper::get_option( 'terms_text', 'ورود و ثبت‌نام شما به معنای پذیرش قوانین و مقررات سایت است.' );
$terms_url        = trim( (string) Ashna_Helper::get_option( 'terms_url', '' ) );
$captcha_type     = Ashna_Helper::get_option( 'captcha_type', 'none' );
$captcha_site_key = trim( (string) Ashna_Helper::get_option( 'captcha_site_key', '' ) );
$vendor_mode      = ! empty( $args['vendor_mode'] ) && 'only' === $args['vendor_mode'] ? 'only' : '';
$vendor_signup    = class_exists( 'Ashna_Integration_Dokan' ) && Ashna_Integration_Dokan::vendor_signup_allowed( 'only' === $vendor_mode );
$effective_cap    = Ashna_Security::effective_captcha_type();
$is_local_cap     = in_array( $effective_cap, array( 'math', 'text' ), true );
$math_captcha     = $is_local_cap ? Ashna_Security::generate_local_captcha() : null;

$allow_intl   = ! empty( Ashna_Helper::get_option( 'allow_international_phones', 0 ) );
$smart_active = Ashna_Helper::is_smart_routing_active();
if ( 'phone_only' === $login_mode ) {
	$input_label       = 'شماره موبایل';
	$input_placeholder = 'ir_flag' === $input_addon
		? 'مثلاً: 9123456789'
		: ( $allow_intl ? 'مثلاً: 09123456789 یا +1415...' : 'مثلاً: 09123456789' );
	$input_type        = 'tel';
	$input_mode        = 'tel';
} elseif ( 'email_only' === $login_mode ) {
	$input_label       = 'آدرس ایمیل';
	$input_placeholder = 'مثلاً: info@example.com';
	$input_type        = 'email';
	$input_mode        = 'email';
} else {
	$input_label       = 'شماره موبایل یا ایمیل';
	$input_placeholder = 'ir_flag' === $input_addon
		? 'شماره موبایل (912...) یا ایمیل'
		: ( $allow_intl || $smart_active ? 'شماره موبایل (0912... / +...) یا ایمیل' : 'شماره موبایل (0912...) یا ایمیل' );
	$input_type        = 'text';
	$input_mode        = 'text';
}

$form_heading  = ! empty( $args['title'] ) ? $args['title'] : Ashna_Helper::get_option( 'form_title', 'ورود / ثبت‌نام' );
$subtitle      = ! empty( $args['subtitle'] ) ? $args['subtitle'] : Ashna_Helper::get_option( 'form_subtitle', 'برای ادامه، شماره موبایل یا ایمیل خود را وارد کنید.' );
$btn_text      = ! empty( $args['button_text'] ) ? $args['button_text'] : Ashna_Helper::get_option( 'button_text', 'دریافت کد تایید' );
$verify_text   = ! empty( $args['verify_button_text'] ) ? $args['verify_button_text'] : Ashna_Helper::get_option( 'verify_button_text', 'تایید و ورود به حساب' );
$redirect_to   = ! empty( $args['redirect'] ) ? $args['redirect'] : '';
$context       = ! empty( $args['context'] ) ? $args['context'] : 'shortcode';
// On the wp-login.php takeover, staff accounts can always use their password (see Ashna_Auth::ajax_password_login()).
$staff_password_only = ! $allow_password && 'wp-login' === $context && Ashna_Auth::login_takeover_active();
$show_password       = $allow_password || $staff_password_only;

$sso_providers = ( Ashna_Helper::get_option( 'sso_show_on_forms', 1 ) && ! is_user_logged_in() )
	? Ashna_SSO::enabled_providers()
	: array();
$sso_error     = Ashna_SSO::current_error();
$form_layout   = ! empty( $args['form_layout'] ) ? $args['form_layout'] : Ashna_Helper::get_option( 'form_layout', 'card' );
$card_position = ! empty( $args['card_position'] ) ? $args['card_position'] : Ashna_Helper::get_option( 'card_position', 'center' );
$modal_style   = Ashna_Helper::get_option( 'modal_style', 'center' );

// In narrow slide-over drawers or checkout banner, force compact single-card layout
$is_narrow_ctx    = ( 'wc-checkout' === $context ) || ( 'modal' === $context && in_array( $modal_style, array( 'drawer_left', 'drawer_right', 'bottom_sheet' ), true ) );
$effective_layout = $is_narrow_ctx ? 'card' : $form_layout;
$is_split_layout  = in_array( $effective_layout, array( 'split_right', 'split_left' ), true );
$wrapper_max_w    = $is_split_layout ? max( 820, $max_width * 2 ) : $max_width;

$split_bg_color   = Ashna_Helper::get_option( 'split_bg_color', '#1e3a8a' );
$split_image_url  = trim( (string) Ashna_Helper::get_option( 'split_image_url', '' ) );
$split_badge_text = Ashna_Helper::get_option( 'split_badge_text', 'احراز هویت سریع و امن' );
$split_title      = Ashna_Helper::get_option( 'split_title', 'ورود آسان و بدون فراموشی رمز عبور' );
$split_subtitle   = Ashna_Helper::get_option( 'split_subtitle', '' );
$split_features   = array_filter( array_map( 'trim', explode( "\n", (string) Ashna_Helper::get_option( 'split_features', '' ) ) ) );

$primary_color     = Ashna_Helper::sanitize_hex( $primary_color, '#2563eb' );
$secondary_color   = Ashna_Helper::sanitize_hex( $secondary_color, '#4f46e5' );
$card_bg_color     = Ashna_Helper::sanitize_hex( $card_bg_color, '#ffffff' );
$card_glow_color   = Ashna_Helper::sanitize_hex( $card_glow_color, $primary_color );
$text_color        = Ashna_Helper::sanitize_hex( $text_color, '#111827' );
$split_bg_color    = Ashna_Helper::sanitize_hex( $split_bg_color, '#1e3a8a' );
$input_bg_color    = Ashna_Helper::sanitize_hex( $input_bg_color, '#f8fafc' );
$input_border_col  = Ashna_Helper::sanitize_hex( $input_border_col, '#d1d5db' );
$effective_card_bg = $glassmorphism ? Ashna_Helper::hex_to_rgba( $card_bg_color, $card_bg_opacity ) : $card_bg_color;

// Smart Automatic Dark/Light Surface & Image Luminance Detection (v2.7.5)
// Only standalone pages render the canvas backdrop behind the form; embedded site forms sit directly on the live page/theme background.
$is_standalone   = ! empty( $args['standalone'] );
$card_lum        = Ashna_Helper::color_luminance( $card_bg_color );
$canvas_bg_style = Ashna_Helper::get_option( 'canvas_bg_style', 'mesh_dark' );
$canvas_bg_col   = Ashna_Helper::sanitize_hex( Ashna_Helper::get_option( 'canvas_bg_color', '#0f172a' ), '#0f172a' );
$canvas_bg_img   = trim( (string) Ashna_Helper::get_option( 'canvas_bg_image', '' ) );

if ( ! $is_standalone ) {
	$canvas_lum = 0.95;
} elseif ( 'mesh_dark' === $canvas_bg_style ) {
	$canvas_lum = 0.08;
} elseif ( 'custom_image' === $canvas_bg_style && ! empty( $canvas_bg_img ) ) {
	$canvas_lum = 0.25;
} elseif ( 'solid' === $canvas_bg_style ) {
	$canvas_lum = Ashna_Helper::color_luminance( $canvas_bg_col );
} else {
	$canvas_lum = ( Ashna_Helper::color_luminance( $canvas_bg_col ) * 0.65 ) + 0.30;
}

$alpha           = $glassmorphism ? max( 0.15, min( 1.0, $card_bg_opacity / 100 ) ) : 1.0;
$effective_lum   = $glassmorphism ? ( ( $card_lum * $alpha ) + ( $canvas_lum * ( 1.0 - $alpha ) ) ) : $card_lum;
$is_dark_surface = ( $card_lum < 0.48 ) || ( $glassmorphism && $effective_lum < 0.48 );
$text_lum        = Ashna_Helper::color_luminance( $text_color );

if ( $is_dark_surface && $text_lum < 0.5 ) {
	$text_color = '#f8fafc';
} elseif ( ! $is_dark_surface && $text_lum > 0.72 ) {
	$text_color = '#111827';
}

$input_lum = Ashna_Helper::color_luminance( $input_bg_color );
if ( ! $is_dark_surface && $input_lum < 0.35 && '#1e293b' === strtolower( $input_bg_color ) ) {
	$input_bg_color = '#f8fafc';
	if ( '#475569' === strtolower( $input_border_col ) ) {
		$input_border_col = '#d1d5db';
	}
} elseif ( $is_dark_surface && $input_lum > 0.8 ) {
	$input_bg_color = '#1e293b';
	if ( '#d1d5db' === strtolower( $input_border_col ) ) {
		$input_border_col = '#475569';
	}
}

$standalone_canvas_img = ( $is_standalone && 'custom_image' === $canvas_bg_style && ! empty( $canvas_bg_img ) ) ? $canvas_bg_img : '';

$btn_bg_css        = ( 'gradient' === $button_bg_mode )
	? sprintf( 'linear-gradient(135deg, %s, %s)', $primary_color, $secondary_color )
	: $primary_color;
$glow_shadow_rgba  = Ashna_Helper::hex_to_rgba( $card_glow_color, 45 );
$glow_border_rgba  = Ashna_Helper::hex_to_rgba( $card_glow_color, 65 );
$font_stack_css    = Ashna_Helper::get_font_stack( $font_family );

$inline_vars = sprintf(
	'--ashna-primary:%s;--ashna-secondary:%s;--ashna-btn-bg:%s;--ashna-bg:%s;--ashna-text:%s;--ashna-radius:%dpx;--ashna-split-bg:%s;--ashna-blur:%dpx;--ashna-card-pad:%dpx;--ashna-glow-shadow:%s;--ashna-glow-border:%s;--ashna-font:%s;--ashna-title-size:%dpx;--ashna-subtitle-size:%dpx;--ashna-btn-size:%dpx;--ashna-input-h:%dpx;--ashna-input-bg:%s;--ashna-border:%s;--ashna-digit-size:%dpx;--ashna-digit-gap:%dpx;max-width:%dpx;',
	esc_attr( $primary_color ),
	esc_attr( $secondary_color ),
	esc_attr( $btn_bg_css ),
	esc_attr( $effective_card_bg ),
	esc_attr( $text_color ),
	$border_radius,
	esc_attr( $split_bg_color ),
	$backdrop_blur,
	$card_padding,
	esc_attr( $glow_shadow_rgba ),
	esc_attr( $glow_border_rgba ),
	esc_attr( $font_stack_css ),
	$title_size,
	$subtitle_size,
	$btn_size,
	$input_height,
	esc_attr( $input_bg_color ),
	esc_attr( $input_border_col ),
	$digit_box_size,
	$digit_box_gap,
	$wrapper_max_w
);

$wrapper_classes = sprintf(
	'ashna-otp-wrapper ashna-digit-style-%s ashna-layout-%s ashna-pos-%s ashna-shadow-%s ashna-border-%s ashna-btn-mode-%s ashna-input-style-%s ashna-addon-%s ashna-timer-%s ashna-anim-%s %s%s',
	esc_attr( $digit_box_style ),
	esc_attr( $effective_layout ),
	esc_attr( $card_position ),
	esc_attr( $card_shadow ),
	esc_attr( $card_border ),
	esc_attr( $button_bg_mode ),
	esc_attr( $input_style ),
	esc_attr( $input_addon ),
	esc_attr( $timer_style ),
	esc_attr( $form_animation ),
	$is_dark_surface ? 'ashna-theme-dark' : 'ashna-theme-light',
	$glassmorphism ? ' ashna-glassmorphism' : ''
);
?>
<div class="<?php echo esc_attr( $wrapper_classes ); ?>" dir="rtl" style="<?php echo esc_attr( $inline_vars ); ?>" data-otp-length="<?php echo esc_attr( (string) $otp_length ); ?>" data-redirect="<?php echo esc_url( $redirect_to ); ?>" data-context="<?php echo esc_attr( $context ); ?>" data-standalone="<?php echo $is_standalone ? '1' : '0'; ?>" data-login-mode="<?php echo esc_attr( $login_mode ); ?>" data-addon-style="<?php echo esc_attr( $input_addon ); ?>" data-smart-routing="<?php echo $smart_active ? '1' : '0'; ?>" data-passkey-prompt="<?php echo $enable_passkey && $passkey_prompt ? '1' : '0'; ?>" data-auto-submit="<?php echo $otp_auto_submit ? '1' : '0'; ?>" data-error-shake="<?php echo $error_shake ? '1' : '0'; ?>" data-timer-style="<?php echo esc_attr( $timer_style ); ?>" data-canvas-img="<?php echo esc_url( $standalone_canvas_img ); ?>" data-split-img="<?php echo esc_url( $split_image_url ); ?>" data-base-input-bg="<?php echo esc_attr( $input_bg_color ); ?>" data-base-input-border="<?php echo esc_attr( $input_border_col ); ?>">
	<div class="ashna-otp-card">
		<div class="ashna-otp-header">
			<?php if ( ! empty( $logo_url ) ) : ?>
				<div class="ashna-otp-custom-logo">
					<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" loading="lazy" />
				</div>
			<?php else : ?>
				<div class="ashna-otp-icon-badge" aria-hidden="true">
					<img src="<?php echo esc_url( ASHNA_OTP_URL . 'assets/images/ashna-icon.svg' ); ?>" width="44" height="44" alt="" />
				</div>
			<?php endif; ?>
			<h3 class="ashna-otp-title" data-default-title="<?php echo esc_attr( $form_heading ); ?>"><?php echo esc_html( $form_heading ); ?></h3>
			<p class="ashna-otp-subtitle" data-default-subtitle="<?php echo esc_attr( $subtitle ); ?>">
				<?php echo esc_html( $subtitle ); ?>
			</p>
		</div>

		<div class="ashna-otp-alert" role="alert" style="display:none;"></div>

		<!-- Step 1: Request OTP -->
		<form class="ashna-otp-form ashna-step-request" novalidate>
			<div class="ashna-field-group">
				<label class="ashna-label ashna-identifier-label" data-default-label="<?php echo esc_attr( $input_label ); ?>"><?php echo esc_html( $input_label ); ?></label>
				<div class="ashna-input-wrap">
					<input
						type="<?php echo esc_attr( $input_type ); ?>"
						inputmode="<?php echo esc_attr( $input_mode ); ?>"
						name="identifier"
						class="ashna-input ashna-identifier-input"
						placeholder="<?php echo esc_attr( $input_placeholder ); ?>"
						data-default-type="<?php echo esc_attr( $input_type ); ?>"
						data-default-inputmode="<?php echo esc_attr( $input_mode ); ?>"
						data-default-placeholder="<?php echo esc_attr( $input_placeholder ); ?>"
						dir="rtl"
						autocomplete="username webauthn"
						required
					/>
					<?php if ( 'ir_flag' === $input_addon && 'email_only' !== $login_mode ) : ?>
						<span class="ashna-input-addon is-flag" dir="ltr" aria-hidden="true"><span>🇮🇷</span><strong>+98</strong></span>
					<?php elseif ( 'icon' === $input_addon ) : ?>
						<span class="ashna-input-addon is-icon" aria-hidden="true">
							<?php if ( 'email_only' === $login_mode ) : ?>
								<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
							<?php else : ?>
								<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
							<?php endif; ?>
						</span>
					<?php endif; ?>
				</div>
			</div>

			<div class="ashna-smart-route-banner" hidden role="status" aria-live="polite">
				<span class="ashna-smart-route-icon" aria-hidden="true">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
				</span>
				<div class="ashna-smart-route-body">
					<span class="ashna-smart-route-text"></span>
					<button type="button" class="ashna-btn-link ashna-smart-revert-btn" hidden>بازگشت به شماره موبایل</button>
				</div>
			</div>

			<?php if ( $is_local_cap && $math_captcha ) : ?>
				<?php $has_cap_img = ! empty( $math_captcha['image'] ); ?>
				<div class="ashna-field-group ashna-captcha-box is-math is-active<?php echo $has_cap_img ? ' is-text' : ''; ?>">
					<label class="ashna-label ashna-captcha-question"><?php echo esc_html( $math_captcha['question'] ); ?></label>
					<div class="ashna-captcha-visual" style="<?php echo $has_cap_img ? '' : 'display:none;'; ?>">
						<img class="ashna-captcha-img" src="<?php echo $has_cap_img ? esc_attr( $math_captcha['image'] ) : ''; ?>" alt="تصویر کد امنیتی" />
						<button type="button" class="ashna-captcha-refresh" title="دریافت تصویر جدید" aria-label="دریافت تصویر جدید">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
						</button>
					</div>
					<input type="text" inputmode="<?php echo 'text' === $effective_cap ? 'text' : 'numeric'; ?>" name="captcha_answer" class="ashna-input ashna-captcha-answer" placeholder="<?php echo 'text' === $effective_cap ? 'حروف و اعداد تصویر را وارد کنید...' : 'پاسخ عدد را وارد کنید...'; ?>" dir="<?php echo 'text' === $effective_cap ? 'ltr' : 'rtl'; ?>" autocomplete="off" autocorrect="off" autocapitalize="characters" spellcheck="false" required />
					<input type="hidden" name="captcha_token" class="ashna-captcha-token" value="<?php echo esc_attr( $math_captcha['token'] ); ?>" />
				</div>
			<?php elseif ( 'none' === $effective_cap ) : ?>
				<!-- Shown only if the site switches to attack mode (captcha for everyone) -->
				<div class="ashna-field-group ashna-captcha-box is-math" style="display:none;">
					<label class="ashna-label ashna-captcha-question"></label>
					<div class="ashna-captcha-visual" style="display:none;">
						<img class="ashna-captcha-img" src="" alt="تصویر کد امنیتی" />
						<button type="button" class="ashna-captcha-refresh" title="دریافت تصویر جدید" aria-label="دریافت تصویر جدید">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
						</button>
					</div>
					<input type="text" inputmode="numeric" name="captcha_answer" class="ashna-input ashna-captcha-answer" placeholder="پاسخ عدد را وارد کنید..." dir="rtl" autocomplete="off" />
					<input type="hidden" name="captcha_token" class="ashna-captcha-token" value="" />
				</div>
			<?php elseif ( 'arcaptcha' === $effective_cap && ! empty( $captcha_site_key ) ) : ?>
				<div class="ashna-field-group ashna-captcha-box" style="display:flex;justify-content:center;">
					<div class="arcaptcha" data-site-key="<?php echo esc_attr( $captcha_site_key ); ?>" data-lang="fa"></div>
				</div>
			<?php elseif ( 'turnstile' === $effective_cap && ! empty( $captcha_site_key ) ) : ?>
				<div class="ashna-field-group ashna-captcha-box" style="display:flex;justify-content:center;">
					<div class="cf-turnstile" data-sitekey="<?php echo esc_attr( $captcha_site_key ); ?>"></div>
				</div>
			<?php endif; ?>

			<?php if ( $show_terms && ! empty( $terms_text ) ) : ?>
				<div class="ashna-terms-row">
					<?php if ( ! empty( $terms_url ) ) : ?>
						<a href="<?php echo esc_url( $terms_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $terms_text ); ?></a>
					<?php else : ?>
						<span><?php echo esc_html( $terms_text ); ?></span>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="ashna-hp" aria-hidden="true">
				<label>اگر انسان هستید این فیلد را خالی بگذارید <input type="text" name="ashna_website" class="ashna-hp-input" value="" tabindex="-1" autocomplete="off" /></label>
			</div>

			<button type="submit" class="ashna-btn ashna-btn-primary ashna-submit-request">
				<span class="ashna-btn-text"><?php echo esc_html( $btn_text ); ?></span>
				<span class="ashna-spinner" style="display:none;"></span>
			</button>

			<?php if ( '' !== $sso_error ) : ?>
				<div class="ashna-form-notice ashna-form-notice-error" role="alert"><?php echo esc_html( $sso_error ); ?></div>
			<?php endif; ?>

			<?php if ( ! empty( $sso_providers ) ) : ?>
				<div class="ashna-sso">
					<div class="ashna-sso-divider"><span>یا ادامه با</span></div>
					<div class="ashna-sso-buttons">
						<?php foreach ( $sso_providers as $sso_id => $sso_provider ) : ?>
							<a class="ashna-sso-btn ashna-sso-<?php echo esc_attr( $sso_id ); ?>" href="<?php echo esc_url( Ashna_SSO::start_url( $sso_id, $redirect_to ) ); ?>" rel="nofollow">
								<?php if ( 'google' === $sso_id ) : ?>
									<svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true"><path fill="#4285F4" d="M45.12 24.5c0-1.56-.14-3.06-.4-4.5H24v8.51h11.84c-.51 2.75-2.06 5.08-4.39 6.64v5.52h7.11c4.16-3.83 6.56-9.47 6.56-16.17z"/><path fill="#34A853" d="M24 46c5.94 0 10.92-1.97 14.56-5.33l-7.11-5.52c-1.97 1.32-4.49 2.1-7.45 2.1-5.73 0-10.58-3.87-12.31-9.07H4.34v5.7C7.96 41.07 15.4 46 24 46z"/><path fill="#FBBC05" d="M11.69 28.18C11.25 26.86 11 25.45 11 24s.25-2.86.69-4.18v-5.7H4.34C2.85 17.09 2 20.45 2 24s.85 6.91 2.34 9.88l7.35-5.7z"/><path fill="#EA4335" d="M24 10.75c3.23 0 6.13 1.11 8.41 3.29l6.31-6.31C34.91 4.18 29.93 2 24 2 15.4 2 7.96 6.93 4.34 14.12l7.35 5.7c1.73-5.2 6.58-9.07 12.31-9.07z"/></svg>
								<?php else : ?>
									<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="#229ED9" d="M23.91 3.79 20.3 20.84c-.25 1.21-.98 1.5-1.99.94l-5.5-4.07-2.66 2.57c-.3.3-.55.56-1.1.56l.39-5.6L19.4 6.6c.44-.39-.1-.61-.69-.22L6.1 13.63l-5.44-1.7c-1.18-.37-1.2-1.2.25-1.77l21.27-8.2c.99-.36 1.85.24 1.73 1.83z"/></svg>
								<?php endif; ?>
								<span>ورود با <?php echo esc_html( $sso_provider['label'] ); ?></span>
							</a>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( $enable_passkey ) : ?>
				<div class="ashna-passkey-login-wrap" style="display:none;">
					<div class="ashna-passkey-divider"><span>یا ورود بدون پیامک</span></div>
					<button type="button" class="ashna-btn ashna-btn-passkey ashna-trigger-passkey-login">
						<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12C2 6.5 6.5 2 12 2a10 10 0 0 1 8 4"/><path d="M5 19.5C5.5 18 6 15 6 12c0-.7.12-1.37.34-2"/><path d="M17.29 21.02c.12-.6.43-2.3.5-3.02"/><path d="M12 10a2 2 0 0 0-2 2c0 1.02-.1 2.51-.26 4"/><path d="M8.65 22c.21-.66.45-1.32.57-2"/><path d="M14 13.12c0 2.38 0 6.38-1 8.88"/><path d="M21.8 16c.2-2 .131-5.354 0-6"/><path d="M9 6.8a6 6 0 0 1 9 5.2c0 .47 0 1.17-.02 2"/></svg>
						<span class="ashna-btn-text"><?php echo esc_html( $passkey_btn_text ); ?></span>
						<span class="ashna-spinner" style="display:none;"></span>
					</button>
				</div>
			<?php endif; ?>

			<?php if ( $show_password ) : ?>
				<div class="ashna-alt-action">
					<button type="button" class="ashna-btn-link ashna-switch-to-password">
						<?php echo esc_html( $staff_password_only ? 'ورود مدیران سایت با رمز عبور' : 'ورود با رمز عبور ثابت' ); ?>
					</button>
				</div>
			<?php endif; ?>
		</form>

		<!-- Step 2: Verify OTP (+ Optional New User Profile Fields) -->
		<form class="ashna-otp-form ashna-step-verify" style="display:none;" novalidate>
			<div class="ashna-recipient-bar">
				<div class="ashna-recipient-meta">
					<span class="ashna-channel-pill">کد ارسالی به:</span>
					<span class="ashna-recipient-display" dir="ltr"></span>
				</div>
				<button type="button" class="ashna-btn-link ashna-change-identifier">
					ویرایش
				</button>
			</div>

			<!-- New User Extra Registration Fields (Shown dynamically if user is new) -->
			<div class="ashna-new-user-fields" style="display:none;">
				<div class="ashna-field-group ashna-reg-name-group" style="display:none;">
					<label class="ashna-label">نام و نام خانوادگی <span class="ashna-req-badge"></span></label>
					<input type="text" name="full_name" class="ashna-input ashna-reg-fullname" placeholder="مثلاً: علی محمدی" dir="rtl" />
				</div>
				<div class="ashna-field-group ashna-reg-email-group" style="display:none;">
					<label class="ashna-label">آدرس ایمیل <span class="ashna-req-badge"></span></label>
					<input type="email" name="user_email" class="ashna-input ashna-reg-email" placeholder="مثلاً: name@example.com" dir="rtl" />
				</div>
			</div>

			<?php if ( $vendor_signup ) : ?>
				<!-- Dokan: sign up as a vendor (shown to new users only) -->
				<div class="ashna-vendor-signup" data-mode="<?php echo esc_attr( 'only' === $vendor_mode ? 'only' : 'optional' ); ?>" style="display:none;">
					<?php if ( 'only' === $vendor_mode ) : ?>
						<input type="hidden" name="account_type" value="seller" />
						<input type="hidden" name="vendor_form_nonce" value="<?php echo esc_attr( wp_create_nonce( Ashna_Integration_Dokan::VENDOR_FORM_ACTION ) ); ?>" />
						<div class="ashna-vendor-title">ثبت‌نام فروشنده</div>
					<?php else : ?>
						<div class="ashna-account-type" role="radiogroup" aria-label="نوع حساب">
							<label class="ashna-account-choice"><input type="radio" name="account_type" value="customer" checked /><span>خریدار هستم</span></label>
							<label class="ashna-account-choice"><input type="radio" name="account_type" value="seller" /><span>فروشنده هستم</span></label>
						</div>
					<?php endif; ?>
					<div class="ashna-vendor-fields"<?php echo 'only' === $vendor_mode ? '' : ' style="display:none;"'; ?>>
						<div class="ashna-field-row-2">
							<div class="ashna-field-group">
								<label class="ashna-label">نام</label>
								<input type="text" name="fname" class="ashna-input" autocomplete="given-name" dir="rtl" />
							</div>
							<div class="ashna-field-group">
								<label class="ashna-label">نام خانوادگی</label>
								<input type="text" name="lname" class="ashna-input" autocomplete="family-name" dir="rtl" />
							</div>
						</div>
						<div class="ashna-field-group">
							<label class="ashna-label">نام فروشگاه</label>
							<input type="text" name="shopname" class="ashna-input ashna-shopname" dir="rtl" />
						</div>
						<div class="ashna-field-group">
							<label class="ashna-label">آدرس فروشگاه (حروف انگلیسی)</label>
							<input type="text" name="shopurl" class="ashna-input ashna-shopurl" dir="ltr" placeholder="my-shop" autocomplete="off" />
							<small class="ashna-shopurl-preview" dir="ltr"><?php echo esc_html( Ashna_Integration_Dokan::store_url_base() ); ?><span class="ashna-shopurl-slug"></span></small>
							<small class="ashna-shopurl-status" aria-live="polite"></small>
						</div>
						<div class="ashna-field-group ashna-vendor-phone-group" style="display:none;">
							<label class="ashna-label">شماره موبایل فروشگاه</label>
							<input type="tel" name="phone" class="ashna-input" dir="ltr" placeholder="09123456789" />
						</div>
					</div>
				</div>
				<?php if ( 'only' === $vendor_mode ) : ?>
					<div class="ashna-form-notice ashna-form-notice-info ashna-vendor-existing-notice" style="display:none;" role="status">
						این شماره یا ایمیل قبلاً در سایت ثبت شده است؛ با تایید کد یکبارمصرف وارد حساب فعلی خود می‌شوید (ثبت‌نام فروشگاه فقط برای کاربران جدید است).
					</div>
				<?php endif; ?>
			<?php endif; ?>

			<div class="ashna-field-group">
				<label class="ashna-label" style="text-align:center;">کد تایید <?php echo esc_html( (string) $otp_length ); ?> رقمی را وارد کنید</label>
				<div class="ashna-otp-digits" dir="ltr">
					<?php for ( $i = 0; $i < $otp_length; $i++ ) : ?>
						<input
							type="text"
							inputmode="numeric"
							pattern="[0-9]*"
							maxlength="<?php echo esc_attr( (string) ( 0 === $i ? $otp_length : 1 ) ); ?>"
							class="ashna-digit-box"
							data-index="<?php echo esc_attr( (string) $i ); ?>"
							<?php echo 0 === $i ? 'autocomplete="one-time-code"' : 'autocomplete="off"'; ?>
							aria-label="<?php echo esc_attr( sprintf( 'رقم %d کد تایید', $i + 1 ) ); ?>"
						/>
					<?php endfor; ?>
				</div>
				<div class="ashna-webotp-status" hidden role="status" aria-live="polite">
					<span class="ashna-webotp-dot" aria-hidden="true"></span>
					<span class="ashna-webotp-text"></span>
				</div>
				<input type="hidden" name="code" class="ashna-otp-hidden-code" value="" />
			</div>

			<div class="ashna-resend-row">
				<div class="ashna-timer-wrap">
					<div class="ashna-timer-head">
						<?php if ( 'circular_ring' === $timer_style ) : ?>
							<svg class="ashna-timer-ring-svg" width="22" height="22" viewBox="0 0 24 24" aria-hidden="true">
								<circle class="ashna-ring-bg" cx="12" cy="12" r="9" fill="none" stroke-width="2.5"></circle>
								<circle class="ashna-ring-fg" cx="12" cy="12" r="9" fill="none" stroke-width="2.5" stroke-dasharray="56.55" stroke-dashoffset="0" stroke-linecap="round"></circle>
							</svg>
						<?php elseif ( 'minimal_badge' === $timer_style ) : ?>
							<svg class="ashna-timer-badge-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
						<?php endif; ?>
						<span>ارسال مجدد کد تا </span>
						<strong class="ashna-timer-countdown" dir="ltr">01:00</strong>
						<span> دیگر</span>
					</div>
					<?php if ( 'progress_bar' === $timer_style ) : ?>
						<div class="ashna-timer-progress-track" aria-hidden="true">
							<div class="ashna-timer-progress-fill" style="width:100%;"></div>
						</div>
					<?php endif; ?>
				</div>
				<button type="button" class="ashna-btn-link ashna-resend-btn" style="display:none;">
					↻ ارسال مجدد کد تایید
				</button>
			</div>

			<button type="submit" class="ashna-btn ashna-btn-primary ashna-submit-verify">
				<span class="ashna-btn-text"><?php echo esc_html( $verify_text ); ?></span>
				<span class="ashna-spinner" style="display:none;"></span>
			</button>

			<div class="ashna-alt-delivery-row" hidden>
				<span class="ashna-alt-delivery-label">کد پیامکی نرسید؟</span>
				<div class="ashna-alt-delivery-actions">
					<button type="button" class="ashna-btn-link ashna-alt-delivery-btn" data-prefer-channel="messenger" hidden>ارسال با پیام‌رسان</button>
					<button type="button" class="ashna-btn-link ashna-alt-delivery-btn" data-prefer-channel="email" hidden>دریافت با ایمیل</button>
				</div>
			</div>
		</form>

		<?php
		$ashna_reg_fields    = class_exists( 'Ashna_Reg_Fields' ) ? Ashna_Reg_Fields::get_fields( true ) : array();
		$ashna_reg_title     = Ashna_Helper::get_option( 'reg_completion_title', 'تکمیل اطلاعات ثبت‌نام' );
		$ashna_reg_subtitle  = Ashna_Helper::get_option( 'reg_completion_subtitle', 'برای ساخت حساب کاربری خود، مشخصات زیر را وارد کنید.' );
		$ashna_reg_btn_text  = Ashna_Helper::get_option( 'reg_completion_btn_text', 'تکمیل ثبت‌نام و ورود' );
		$ashna_reg_can_skip  = class_exists( 'Ashna_Reg_Fields' ) ? ! Ashna_Reg_Fields::has_required_fields() : true;
		$ashna_reg_id_prefix = wp_unique_id( 'ashna-rf-' ) . '-';
		?>
		<!-- Step 3: Post-OTP Custom Registration Fields -->
		<form class="ashna-otp-form ashna-step-complete-reg" style="display:none;" data-reg-title="<?php echo esc_attr( $ashna_reg_title ); ?>" data-reg-subtitle="<?php echo esc_attr( $ashna_reg_subtitle ); ?>" novalidate>
			<div class="ashna-reg-fields-grid">
				<?php foreach ( $ashna_reg_fields as $ashna_rf_item ) : ?>
					<?php
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ashna_Reg_Fields::render_frontend_field().
					echo Ashna_Reg_Fields::render_frontend_field( $ashna_rf_item, $ashna_reg_id_prefix );
					?>
				<?php endforeach; ?>
			</div>

			<button type="submit" class="ashna-btn ashna-btn-primary ashna-submit-complete-reg">
				<span class="ashna-btn-text"><?php echo esc_html( $ashna_reg_btn_text ); ?></span>
				<span class="ashna-spinner" style="display:none;"></span>
			</button>

			<div class="ashna-alt-action ashna-skip-complete-reg-wrap" style="margin-top:12px;<?php echo $ashna_reg_can_skip ? '' : 'display:none;'; ?>">
				<button type="button" class="ashna-btn-link ashna-skip-complete-reg">
					تکمیل بعداً و ورود به سایت &larr;
				</button>
			</div>
		</form>

		<?php if ( $show_password ) : ?>
			<!-- Optional Step 3: Password Login Fallback -->
			<form class="ashna-otp-form ashna-step-password" style="display:none;" novalidate>
				<div class="ashna-field-group">
					<?php $ashna_pw_id = wp_unique_id( 'ashna-pw-' ); ?>
					<label class="ashna-label" for="<?php echo esc_attr( $ashna_pw_id ); ?>-user">شماره موبایل، ایمیل یا نام کاربری</label>
					<input type="text" id="<?php echo esc_attr( $ashna_pw_id ); ?>-user" name="pw_identifier" class="ashna-input ashna-pw-identifier" placeholder="شماره موبایل یا نام کاربری" dir="rtl" autocomplete="username" required />
				</div>
				<div class="ashna-field-group">
					<label class="ashna-label" for="<?php echo esc_attr( $ashna_pw_id ); ?>-pass">رمز عبور</label>
					<input type="password" id="<?php echo esc_attr( $ashna_pw_id ); ?>-pass" name="password" class="ashna-input ashna-pw-input" placeholder="رمز عبور خود را وارد کنید" dir="rtl" autocomplete="current-password" required />
				</div>
				<button type="submit" class="ashna-btn ashna-btn-primary ashna-submit-password">
					<span class="ashna-btn-text">ورود به حساب</span>
					<span class="ashna-spinner" style="display:none;"></span>
				</button>
				<div class="ashna-alt-action">
					<button type="button" class="ashna-btn-link ashna-switch-to-otp">
						ورود با کد یکبارمصرف (OTP)
					</button>
				</div>
			</form>
		<?php endif; ?>

		<?php if ( $enable_passkey && $passkey_prompt ) : ?>
			<!-- Optional Step 4: Post-Login 1-Click Biometric Passkey Enrollment Prompt -->
			<div class="ashna-otp-form ashna-step-passkey-enroll" style="display:none;text-align:center;">
				<div class="ashna-pk-enroll-icon">
					<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12C2 6.5 6.5 2 12 2a10 10 0 0 1 8 4"/><path d="M5 19.5C5.5 18 6 15 6 12c0-.7.12-1.37.34-2"/><path d="M17.29 21.02c.12-.6.43-2.3.5-3.02"/><path d="M12 10a2 2 0 0 0-2 2c0 1.02-.1 2.51-.26 4"/><path d="M8.65 22c.21-.66.45-1.32.57-2"/><path d="M14 13.12c0 2.38 0 6.38-1 8.88"/><path d="M21.8 16c.2-2 .131-5.354 0-6"/><path d="M9 6.8a6 6 0 0 1 9 5.2c0 .47 0 1.17-.02 2"/></svg>
				</div>
				<h4 style="margin:8px 0 6px 0;font-size:16px;font-weight:800;">ورود بعدی فقط با اثر انگشت یا چهره!</h4>
				<p style="margin:0 0 16px 0;font-size:13px;opacity:0.8;line-height:1.6;">
					می‌خواهید این دستگاه را ثبت کنید تا دفعات بعد بدون صبر کردن برای پیامک، در ۱ ثانیه وارد شوید؟
				</p>
				<button type="button" class="ashna-btn ashna-btn-primary ashna-enroll-passkey-now">
					<span class="ashna-btn-text">فعال‌سازی ورود بیومتریک (Passkey)</span>
					<span class="ashna-spinner" style="display:none;"></span>
				</button>
				<div class="ashna-alt-action" style="margin-top:12px;">
					<button type="button" class="ashna-btn-link ashna-skip-passkey-enroll">
						فعلاً نه، ادامه و ورود به سایت &larr;
					</button>
				</div>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( $is_split_layout ) : ?>
		<?php
		$banner_bg_style = ! empty( $split_image_url )
			? sprintf( 'background-color:%1$s;background-image:linear-gradient(135deg, rgba(15,23,42,0.72), rgba(30,58,138,0.78)), url(%2$s);background-size:cover;background-position:center;', esc_attr( $split_bg_color ), esc_url( $split_image_url ) )
			: sprintf( 'background-color:%1$s;background-image:radial-gradient(circle at top left, rgba(255,255,255,0.16), transparent 65%%);', esc_attr( $split_bg_color ) );
		?>
		<div class="ashna-otp-side-banner" style="<?php echo esc_attr( $banner_bg_style ); ?>">
			<div class="ashna-side-banner-top">
				<?php if ( ! empty( $split_badge_text ) ) : ?>
					<span class="ashna-side-banner-badge"><?php echo esc_html( $split_badge_text ); ?></span>
				<?php endif; ?>
				<?php if ( ! empty( $split_title ) ) : ?>
					<h3 class="ashna-side-banner-title"><?php echo esc_html( $split_title ); ?></h3>
				<?php endif; ?>
				<?php if ( ! empty( $split_subtitle ) ) : ?>
					<p class="ashna-side-banner-subtitle"><?php echo esc_html( $split_subtitle ); ?></p>
				<?php endif; ?>
			</div>

			<?php if ( ! empty( $split_features ) ) : ?>
				<ul class="ashna-side-banner-features">
					<?php foreach ( $split_features as $feature_item ) : ?>
						<li>
							<span class="ashna-side-feature-icon" aria-hidden="true">
								<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
							</span>
							<span><?php echo esc_html( $feature_item ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>
