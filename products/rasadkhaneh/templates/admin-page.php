<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$current_user = wp_get_current_user();
$user_name    = $current_user ? $current_user->display_name : '';
$user_initial = '';
if ( '' !== $user_name ) {
	$user_initial = function_exists( 'mb_substr' ) ? mb_substr( $user_name, 0, 1 ) : preg_replace( '/^(.).*$/us', '$1', $user_name );
}
if ( '' === $user_initial ) {
	$user_initial = 'م';
}
$user_role_label = __( 'کاربر پنل', 'rasadkhaneh' );
if ( $current_user && is_array( $current_user->roles ) && ! empty( $current_user->roles ) ) {
	$primary_role_slug = array_values( $current_user->roles )[0];
	if ( function_exists( 'wp_roles' ) && isset( wp_roles()->role_names[ $primary_role_slug ] ) ) {
		$user_role_label = translate_user_role( wp_roles()->role_names[ $primary_role_slug ] );
	}
}
$currency_sym = function_exists( 'get_woocommerce_currency_symbol' )
	? trim( wp_strip_all_tags( html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) ) )
	: __( 'تومان', 'rasadkhaneh' );
if ( '' === $currency_sym ) {
	$currency_sym = __( 'تومان', 'rasadkhaneh' );
}
$rh_caps = class_exists( 'Rasadkhaneh_Roles' ) ? Rasadkhaneh_Roles::current_user_caps() : array();
$rh_can  = static function ( $cap ) use ( $rh_caps ) {
	if ( empty( $rh_caps ) ) {
		return current_user_can( 'manage_woocommerce' );
	}
	return ! empty( $rh_caps[ $cap ] );
};
$rh_hide = static function ( $allowed ) {
	return $allowed ? '' : ' style="display:none"';
};
?>
<div class="rasadkhaneh-wrap">
<div class="rasadkhaneh-root wp-exclude-emoji" data-theme="light" data-density="comfortable" id="rasadkhanehRoot" dir="rtl" lang="fa">
<script>
(function(){
  try {
    var r = document.getElementById('rasadkhanehRoot');
    if (!r) return;
    if (localStorage.getItem('woo-theme') === 'dark') r.dataset.theme = 'dark';
    if (localStorage.getItem('woo-density') === 'compact') r.dataset.density = 'compact';
    var h = (window.location.hash || '').replace(/^#/, '');
    var s = localStorage.getItem('rh-active-section') || '';
    var target = h || s;
    var hasOrdersCap = <?php echo $rh_can( 'rh_view_orders' ) ? 'true' : 'false'; ?>;
    if (!hasOrdersCap || (target && target !== 'orders' && ['customers','products','warehouse','logistics','reports','tracking','telegram','messages','print-studio','activity-log','settings'].indexOf(target) !== -1)) {
      r.classList.add('rh-booting');
    }
  } catch (e) {}
})();
</script>
<div class="app">
  <!-- ===== sidebar ===== -->
  <aside class="sidebar">
    <div class="brand">
      <div class="brand-mark">س</div>
      <div class="brand-txt">
        <b>رصدخانه</b>
        <span>مدیریت سفارشات · نسخه <?php echo esc_html( RASADKHANEH_VERSION ); ?></span>
      </div>
    </div>

    <div class="nav-label" id="navLabelSales"<?php echo $rh_hide( $rh_can( 'rh_view_orders' ) || $rh_can( 'rh_manage_products' ) || $rh_can( 'rh_manage_warehouse' ) || $rh_can( 'rh_view_customers' ) || $rh_can( 'rh_manage_shipments' ) || $rh_can( 'rh_manage_settings' ) ); ?>>فروش و عملیات</div>
    <nav class="nav" aria-label="ناوبری اصلی">
      <a href="#orders" data-section="orders" aria-current="page"<?php echo $rh_hide( $rh_can( 'rh_view_orders' ) ); ?>>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h9l4 4v14H6z"/><path d="M9 12h6M9 16h4"/></svg>
        <span>سفارش‌ها</span>
        <span class="count num" id="navOrdersCount">…</span>
      </a>
      <a href="#products" data-section="products"<?php echo $rh_hide( $rh_can( 'rh_manage_products' ) ); ?>>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3.3 8.3L12 13l8.7-4.7M12 21v-8"/></svg>
        <span>محصولات</span>
      </a>
      <a href="#warehouse" data-section="warehouse"<?php echo $rh_hide( $rh_can( 'rh_manage_warehouse' ) || $rh_can( 'rh_manage_products' ) || $rh_can( 'rh_manage_shipments' ) ); ?>>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 012-2h2M17 3h2a2 2 0 012 2v2M21 17v2a2 2 0 01-2 2h-2M7 21H5a2 2 0 01-2-2v-2"/><path d="M7 8v8M11 8v8M15 8v8M17 8v8"/></svg>
        <span>میز انبار</span>
      </a>
      <a href="#customers" data-section="customers"<?php echo $rh_hide( $rh_can( 'rh_view_customers' ) ); ?>>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.2"/><path d="M3 20c0-3.3 2.7-5.5 6-5.5s6 2.2 6 5.5"/><path d="M16 5.2a3.2 3.2 0 010 6"/></svg>
        <span>مشتریان</span>
      </a>
      <a href="#logistics" data-section="logistics"<?php echo $rh_hide( $rh_can( 'rh_manage_shipments' ) ); ?>>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="2"/><path d="M16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
        <span>مرکز لجستیک</span>
      </a>
      <a href="#tracking" data-section="tracking"<?php echo $rh_hide( $rh_can( 'rh_manage_settings' ) ); ?>>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/><path d="M11 8v3l2 1.5"/></svg>
        <span>پیگیری سفارش</span>
      </a>

      <div class="nav-label" id="navLabelAnalytics"<?php echo $rh_hide( $rh_can( 'rh_view_reports' ) || $rh_can( 'rh_manage_settings' ) ); ?>>گزارش و پایش</div>
      <a href="#reports" data-section="reports"<?php echo $rh_hide( $rh_can( 'rh_view_reports' ) ); ?>>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19V9M10 19V5M16 19v-6M22 19H2"/></svg>
        <span>گزارش‌ها</span>
      </a>
      <a href="#activity-log" data-section="activity-log"<?php echo $rh_hide( $rh_can( 'rh_manage_settings' ) ); ?>>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
        <span>گزارش فعالیت‌ها</span>
      </a>

      <div class="nav-label" id="navLabelComms"<?php echo $rh_hide( $rh_can( 'rh_manage_messages' ) || $rh_can( 'rh_manage_print' ) ); ?>>ارتباطات و چاپ</div>
      <a href="#telegram" data-section="telegram"<?php echo $rh_hide( $rh_can( 'rh_manage_messages' ) ); ?>>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M21.5 3.5L2.5 11l7 2.8L18 7l-5.8 8.3.3 5.2 3.3-3.2 4.2 3.2z"/></svg>
        <span>پیام‌رسان‌ها</span>
      </a>
      <a href="#messages" data-section="messages"<?php echo $rh_hide( $rh_can( 'rh_manage_messages' ) ); ?>>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><path d="M8 9h8M8 13h5"/></svg>
        <span>مدیریت پیام‌ها</span>
      </a>
      <a href="#print-studio" data-section="print-studio"<?php echo $rh_hide( $rh_can( 'rh_manage_print' ) ); ?>>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2"/><rect x="7" y="14" width="10" height="7" rx="1"/></svg>
        <span>استودیو چاپ</span>
      </a>

      <div class="nav-label" id="navLabelConfig"<?php echo $rh_hide( $rh_can( 'rh_manage_settings' ) || $rh_can( 'rh_manage_roles' ) ); ?>>پیکربندی</div>
      <a href="#settings" data-section="settings"<?php echo $rh_hide( $rh_can( 'rh_manage_settings' ) || $rh_can( 'rh_manage_roles' ) ); ?>>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 00.3 1.9 2 2 0 11-2.8 2.8 1.7 1.7 0 00-1.9-.3 1.7 1.7 0 00-1 1.5 2 2 0 11-4 0 1.7 1.7 0 00-1.1-1.5 1.7 1.7 0 00-1.9.3 2 2 0 11-2.8-2.8 1.7 1.7 0 00.3-1.9 1.7 1.7 0 00-1.5-1 2 2 0 110-4 1.7 1.7 0 001.5-1.1 1.7 1.7 0 00-.3-1.9 2 2 0 112.8-2.8 1.7 1.7 0 001.9.3 1.7 1.7 0 001-1.5 2 2 0 114 0 1.7 1.7 0 001 1.5 1.7 1.7 0 001.9-.3 2 2 0 112.8 2.8 1.7 1.7 0 00-.3 1.9 1.7 1.7 0 001.5 1 2 2 0 110 4 1.7 1.7 0 00-1.5 1z"/></svg>
        <span>تنظیمات</span>
      </a>
    </nav>


  </aside>

  <!-- ===== main ===== -->
  <div class="main">
    <header class="topbar">
      <div class="crumbs"><b><?php echo esc_html( get_bloginfo( 'name' ) ?: __( 'فروشگاه', 'rasadkhaneh' ) ); ?></b><span>/</span><span class="crumb-text">سفارش‌ها</span></div>
      <div class="tb-orders-pill" id="topbarOrdersStatus"<?php echo $rh_hide( $rh_can( 'rh_view_orders' ) ); ?>>
        <span class="tb-orders-dot" aria-hidden="true"></span>
        <b>در حال بررسی…</b>
        <span class="tb-orders-sub">وضعیت سفارش‌های نیازمند اقدام</span>
        <button type="button" data-go="pending">بررسی سفارش‌ها</button>
      </div>
      <div class="tools">
        <button type="button" class="circle" id="soundBtn" title="اعلان صوتی سفارش جدید" aria-label="اعلان صوتی سفارش جدید" aria-pressed="true">
          <svg id="soundIcon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 00-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
        </button>
        <button type="button" class="circle" id="themeBtn" title="حالت روشن / تاریک" aria-label="تغییر پوسته">
          <svg id="themeIcon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A8.5 8.5 0 1111.2 3a6.6 6.6 0 009.8 9.8z"/></svg>
        </button>
        <button type="button" class="circle rh-snow-toggle" id="rh-snow-toggle" aria-label="حالت زمستانی و بارش برف" title="حالت زمستانی و بارش برف (روشن/خاموش)" aria-pressed="true">
          <svg class="rh-snow-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242"/><path d="M8 15h.01"/><path d="M8 19h.01"/><path d="M12 17h.01"/><path d="M12 21h.01"/><path d="M16 15h.01"/><path d="M16 19h.01"/></svg>
          <span class="rh-snow-dot" aria-hidden="true"></span>
        </button>
        <button type="button" class="circle" id="densityBtn" title="چگالی جدول (راحت / فشرده)" aria-label="چگالی جدول" aria-pressed="false">
          <svg id="densityIcon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <button type="button" class="circle accent" id="newOrderBtn" title="ثبت سفارش سریع (تلفنی / دستی)" aria-label="ثبت سفارش جدید"<?php echo $rh_hide( $rh_can( 'rh_view_orders' ) ); ?>>
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
        </button>
        <div class="me">
          <div class="av" id="rhUserInitial"><?php echo esc_html( $user_initial ); ?></div>
          <div><b id="rhUserName"><?php echo esc_html( $user_name ); ?></b><span id="rhUserRole"><?php echo esc_html( $user_role_label ); ?></span></div>
        </div>
      </div>
    </header>

    <main class="content">
      <div class="wrap">

      <!-- ==================== ORDERS SECTION ==================== -->
      <section id="section-orders" class="app-section active">
        <div class="pagehead">
          <div>
            <h1>سفارش‌ها</h1>
            <p>پیگیری لحظه‌ای سفارش‌ها، وضعیت پرداخت، کد رهگیری و ارسال</p>
          </div>
          <div class="acts">
            <button type="button" class="btn" id="exportBtn">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12M8 11l4 4 4-4M4 20h16"/></svg>
              خروجی اکسل / پستی
            </button>
            <div class="pop-wrap">
              <button type="button" class="btn" id="moreBtn" aria-expanded="false" aria-haspopup="menu">
                اقدامات بیشتر
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
              </button>
              <div class="pop-menu" id="moreMenu" role="menu">
                <button type="button" role="menuitem" data-more-action="quick-order">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                  ثبت سفارش سریع (تلفنی)
                </button>
                <button type="button" role="menuitem" data-more-action="new-order-wc">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M12 18v-6M9 15h6"/></svg>
                  فرم سفارش پیش‌فرض ووکامرس
                </button>
                <button type="button" role="menuitem" data-more-action="native-wc">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><path d="M15 3h6v6M10 14L21 3"/></svg>
                  لیست پیش‌فرض ووکامرس
                </button>
                <button type="button" role="menuitem" data-more-action="refresh-all">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 11a8 8 0 10-2.3 5.7M20 5v6h-6"/></svg>
                  به‌روزرسانی داده‌ها
                </button>
                <hr>
                <button type="button" role="menuitem" data-more-action="go-reports">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round"><path d="M4 19V9M10 19V5M16 19v-6M22 19H2"/></svg>
                  مشاهده گزارش‌های فروش
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- KPI -->
        <section class="kpis" aria-label="شاخص‌ها">
          <article class="kpi" data-tone="rose">
            <div class="kpi-label">
              <span class="chip-ic" aria-hidden="true">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M8 3v4M16 3v4M3 10h18"/></svg>
              </span>
              امروز
              <span class="kpi-tag"><span class="live-dot" aria-hidden="true"></span>۷ روز اخیر</span>
            </div>
            <div class="kpi-main">
              <div class="kpi-metrics">
                <div class="kpi-value num">— <small>سفارش</small></div>
                <div class="kpi-foot">
                  <span class="delta up">…</span>
                  <span>نسبت به دیروز</span>
                </div>
              </div>
            </div>
            <div class="kpi-chart" id="chartOrders">
              <div class="viz-tip num" aria-hidden="true"></div>
            </div>
          </article>

          <article class="kpi" data-tone="emerald">
            <div class="kpi-label">
              <span class="chip-ic" aria-hidden="true">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/></svg>
              </span>
              فروش امروز
              <span class="kpi-tag" title="جمع مبلغ سفارش‌های پرداخت‌شده امروز">روند ۷ روزه</span>
            </div>
            <div class="kpi-main">
              <div class="kpi-metrics">
                <div class="kpi-value num">— <small><?php echo esc_html( $currency_sym ); ?></small></div>
                <div class="kpi-foot">
                  <span class="delta up">…</span>
                  <span id="salesFootLabel">نسبت به دیروز</span>
                </div>
              </div>
            </div>
            <div class="kpi-chart" id="chartSales">
              <div class="viz-tip num" aria-hidden="true"></div>
            </div>
          </article>

          <article class="kpi" data-tone="amber">
            <div class="kpi-label">
              <span class="chip-ic" aria-hidden="true">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
              </span>
              در انتظار انجام
              <span class="kpi-tag" title="سفارش‌های در انتظار اقدام">۷ روز اخیر</span>
            </div>
            <div class="kpi-main">
              <div class="kpi-metrics">
                <div class="kpi-value num">— <small>سفارش</small></div>
                <div class="kpi-foot">
                  <span class="delta warn">…</span>
                  <span>نیازمند بررسی</span>
                </div>
              </div>
            </div>
            <div class="kpi-chart" id="chartPending">
              <div class="viz-tip num" aria-hidden="true"></div>
            </div>
          </article>

          <article class="kpi" data-tone="indigo">
            <div class="kpi-label">
              <span class="chip-ic" aria-hidden="true">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8h12l-1 12H7L6 8z"/><path d="M9 8V6a3 3 0 016 0v2"/></svg>
              </span>
              میانگین ارزش سفارش
              <span class="kpi-tag" title="میانگین مبلغ سفارش در ۳۰ روز گذشته">۳۰ روزه</span>
            </div>
            <div class="kpi-main">
              <div class="kpi-metrics">
                <div class="kpi-value num">— <small><?php echo esc_html( $currency_sym ); ?></small></div>
                <div class="kpi-foot">
                  <span class="delta up" id="aovDelta">…</span>
                  <span>۳۰ روز گذشته</span>
                </div>
              </div>
            </div>
            <div class="kpi-chart" id="chartAov">
              <div class="viz-tip num" aria-hidden="true"></div>
            </div>
          </article>
        </section>

        <!-- section head -->
        <div class="sec-head">
          <div>
            <h2>خلاصه سفارش‌ها</h2>
            <p>برای تغییر سریع وضعیت، مستقیماً روی برچسب وضعیت در جدول کلیک کنید</p>
          </div>
          <div class="sec-tools" role="search" aria-label="جست‌وجو و ابزار سفارش‌ها">
            <div class="quick-dates" id="quickDateBar" role="group" aria-label="فیلتر سریع تاریخ">
              <button type="button" class="qd-btn active" data-qdate="all">همه</button>
              <button type="button" class="qd-btn" data-qdate="today">امروز</button>
              <button type="button" class="qd-btn" data-qdate="yesterday">دیروز</button>
              <button type="button" class="qd-btn" data-qdate="7d">۷ روز</button>
              <button type="button" class="qd-btn" data-qdate="this_month">این ماه</button>
            </div>

            <label class="search" for="q">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.6-3.6"/></svg>
              <input id="q" name="q" type="search" placeholder="شماره سفارش، نام، موبایل، رهگیری…" autocomplete="off" autocorrect="off" autocapitalize="none" spellcheck="false" enterkeyhint="search">
            </label>

            <button type="button" class="circle has-badge" id="filterBtn" title="فیلتر پیشرفته (تاریخ شمسی، شهر، روش ارسال…)" aria-label="فیلتر پیشرفته" aria-expanded="false" style="width:34px;height:34px">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16M7 12h10M10 18h4"/></svg>
              <span class="filter-dot" id="filterDot" hidden></span>
            </button>

            <div class="pop-wrap">
              <button type="button" class="circle" id="colToggleBtn" title="تنظیم ستون‌های جدول" aria-label="ستون‌های جدول" aria-expanded="false" style="width:34px;height:34px">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16M15 4v16"/></svg>
              </button>
              <div class="pop-menu col-menu" id="colToggleMenu" role="menu">
                <div class="col-menu-title">نمایش ستون‌های جدول</div>
                <label class="col-chk"><input type="checkbox" data-col-toggle="customer" checked> مشتری</label>
                <label class="col-chk"><input type="checkbox" data-col-toggle="location"> شهر / استان</label>
                <label class="col-chk"><input type="checkbox" data-col-toggle="date" checked> تاریخ ثبت</label>
                <label class="col-chk"><input type="checkbox" data-col-toggle="status" checked> وضعیت سفارش</label>
                <label class="col-chk"><input type="checkbox" data-col-toggle="payment" checked> روش پرداخت</label>
                <label class="col-chk"><input type="checkbox" data-col-toggle="shipping"> روش ارسال</label>
                <label class="col-chk"><input type="checkbox" data-col-toggle="tracking"> کد رهگیری مرسوله</label>
                <label class="col-chk"><input type="checkbox" data-col-toggle="items" checked> اقلام سفارش</label>
                <label class="col-chk"><input type="checkbox" data-col-toggle="total" checked> مبلغ کل</label>
              </div>
            </div>

            <div class="orders-view-switch" role="group" aria-label="نمای نمایش سفارش‌ها">
              <button type="button" class="ovs-btn active" data-orders-view="table" aria-pressed="true" title="نمای جدول">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M9 10v10"/></svg>
                <span>جدول</span>
              </button>
              <button type="button" class="ovs-btn" data-orders-view="kanban" aria-pressed="false" title="نمای کانبان (ستونی)">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="5" height="16" rx="1.5"/><rect x="10" y="4" width="5" height="11" rx="1.5"/><rect x="17" y="4" width="4" height="14" rx="1.5"/></svg>
                <span>کانبان</span>
              </button>
            </div>

            <button type="button" class="orders-st-btn" id="openStatusModalBtn" title="ساخت و مدیریت وضعیت‌های سفارشی سفارشات">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
              <span>وضعیت‌ها</span>
            </button>

            <button type="button" class="circle" id="expandBtn" title="تازه‌سازی" aria-label="تازه‌سازی" style="width:34px;height:34px">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 11a8 8 0 10-2.3 5.7M20 5v6h-6"/></svg>
            </button>
          </div>
        </div>

        <!-- Advanced filter panel -->
        <div class="adv-filters" id="advFilters" hidden>
          <div class="adv-grid">
            <div class="adv-field">
              <label for="fltDateFromDisplay">از تاریخ (شمسی)</label>
              <input type="text" id="fltDateFromDisplay" class="jalali-input" placeholder="انتخاب از تقویم…" readonly autocomplete="off">
              <input type="hidden" id="fltDateFrom">
            </div>
            <div class="adv-field">
              <label for="fltDateToDisplay">تا تاریخ (شمسی)</label>
              <input type="text" id="fltDateToDisplay" class="jalali-input" placeholder="انتخاب از تقویم…" readonly autocomplete="off">
              <input type="hidden" id="fltDateTo">
            </div>
            <div class="adv-field">
              <label for="fltPayment">روش پرداخت</label>
              <select id="fltPayment">
                <option value="">همه درگاه‌ها / روش‌ها</option>
              </select>
            </div>
            <div class="adv-field">
              <label for="fltShipping">روش ارسال</label>
              <input type="text" id="fltShipping" list="rhShippingList" placeholder="مثلاً پیشتاز، تیپاکس، پیک…">
              <datalist id="rhShippingList"></datalist>
            </div>
            <div class="adv-field">
              <label for="fltState">استان</label>
              <select id="fltState">
                <option value="">همه استان‌ها</option>
              </select>
            </div>
            <div class="adv-field">
              <label for="fltCity">شهر</label>
              <input type="text" id="fltCity" placeholder="مثلاً تهران، شیراز…">
            </div>
            <div class="adv-field">
              <label for="fltMinTotal">حداقل مبلغ (<?php echo esc_html( $currency_sym ); ?>)</label>
              <input type="number" id="fltMinTotal" min="0" step="1000" placeholder="مثلاً ۱۰۰۰۰۰">
            </div>
            <div class="adv-field">
              <label for="fltMaxTotal">حداکثر مبلغ (<?php echo esc_html( $currency_sym ); ?>)</label>
              <input type="number" id="fltMaxTotal" min="0" step="1000" placeholder="بدون محدودیت">
            </div>
          </div>
          <div class="adv-bottom">
            <div class="adv-checks">
              <label class="note-type-lbl"><input type="checkbox" id="fltOnlyWithNote"> فقط دارای یادداشت مشتری</label>
              <label class="note-type-lbl"><input type="checkbox" id="fltOnlyDelayed"> فقط سفارش‌های دارای تأخیر (+۲۴ ساعت)</label>
            </div>
            <div class="adv-actions">
              <button type="button" class="btn" id="resetAdvFilters">پاک‌سازی همه</button>
              <button type="button" class="btn primary" id="applyAdvFilters">اعمال فیلترها</button>
            </div>
          </div>
        </div>

        <!-- chips -->
        <div class="chips" role="tablist" aria-label="فیلتر وضعیت" id="chips"></div>

        <!-- table -->
        <section class="card rh-loadable" id="ordersCard">
          <div class="rh-loader-bar" aria-hidden="true"></div>
          <div class="rh-loader-pill" aria-hidden="true"><span class="rh-spin"></span><span class="rh-loader-txt">در حال بارگذاری…</span></div>
          <div class="table-scroll">
            <table id="tbl" class="hide-col-location hide-col-shipping hide-col-tracking">
              <thead>
                <tr>
                  <th class="col-check"><input type="checkbox" id="checkAll" aria-label="انتخاب همه"></th>
                  <th class="sortable" data-sort="id" data-col="id">شماره سفارش
                    <span class="sicons"><svg class="u" viewBox="0 0 8 5"><path d="M4 0l4 5H0z"/></svg><svg class="d" viewBox="0 0 8 5"><path d="M4 5L0 0h8z"/></svg></span>
                  </th>
                  <th class="sortable" data-sort="name" data-col="customer">مشتری
                    <span class="sicons"><svg class="u" viewBox="0 0 8 5"><path d="M4 0l4 5H0z"/></svg><svg class="d" viewBox="0 0 8 5"><path d="M4 5L0 0h8z"/></svg></span>
                  </th>
                  <th data-col="location">شهر / استان</th>
                  <th class="sortable c-date" data-sort="date" data-col="date">تاریخ
                    <span class="sicons"><svg class="u" viewBox="0 0 8 5"><path d="M4 0l4 5H0z"/></svg><svg class="d" viewBox="0 0 8 5"><path d="M4 5L0 0h8z"/></svg></span>
                  </th>
                  <th data-col="status">وضعیت</th>
                  <th class="hide-sm" data-col="payment">روش پرداخت</th>
                  <th data-col="shipping">روش ارسال</th>
                  <th data-col="tracking">کد رهگیری</th>
                  <th class="c-items" data-col="items">اقلام</th>
                  <th class="sortable" data-sort="total" data-col="total">مبلغ
                    <span class="sicons"><svg class="u" viewBox="0 0 8 5"><path d="M4 0l4 5H0z"/></svg><svg class="d" viewBox="0 0 8 5"><path d="M4 5L0 0h8z"/></svg></span>
                  </th>
                  <th class="col-actions"><span class="sr">عملیات</span></th>
                </tr>
              </thead>
              <tbody id="tbody">
                <tr><td colspan="12" class="muted" style="padding:28px;text-align:center">در حال بارگذاری سفارش‌ها…</td></tr>
              </tbody>
            </table>
            <div class="empty" id="empty">
              <div class="ic">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.6-3.6"/></svg>
              </div>
              <h3>سفارشی پیدا نشد</h3>
              <p>عبارت جست‌وجو یا فیلترهای انتخاب‌شده را تغییر دهید.</p>
              <button type="button" class="btn" id="clearFilters">پاک‌کردن فیلترها</button>
            </div>
          </div>

          <div class="pager">
            <div class="info">
              <label for="perPage">تعداد در صفحه</label>
              <select id="perPage">
                <option value="8" selected>۸</option>
                <option value="12">۱۲</option>
                <option value="20">۲۰</option>
                <option value="50">۵۰</option>
                <option value="100">۱۰۰</option>
                <option value="custom">دلخواه…</option>
              </select>
              <span class="perpage-custom-wrap" id="perPageCustomWrap" hidden>
                <input type="number" id="perPageCustom" class="rh-ctl-input num" min="1" max="1000" placeholder="مثلاً ۲۰۰" aria-label="تعداد دلخواه در صفحه">
                <button type="button" class="btn" id="perPageCustomApply">اعمال</button>
              </span>
              <span class="num" id="pagerInfo"></span>
            </div>
            <div class="pages" id="pages"></div>
          </div>
        </section>

        <!-- Kanban Board View -->
        <section class="kb-board-wrap rh-loadable" id="ordersKanbanWrap" hidden aria-label="نمای کانبان سفارش‌ها">
          <div class="rh-loader-bar" aria-hidden="true"></div>
          <div class="rh-loader-pill" aria-hidden="true"><span class="rh-spin"></span><span class="rh-loader-txt">در حال بارگذاری نمای کانبان…</span></div>
          <div class="kb-toolbar">
            <div class="kb-toolbar-hint">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 9l-3 3 3 3M9 5l3-3 3 3M15 19l-3 3-3-3M19 9l3 3-3 3M2 12h20M12 2v20"/></svg>
              <span>برای تغییر وضعیت هر سفارش، کارت آن را بکشید و در ستون دلخواه رها کنید؛ برای جزئیات روی کارت کلیک کنید.</span>
            </div>
            <div class="kb-toolbar-acts">
              <div class="pop-wrap">
                <button type="button" class="btn" id="kbColsBtn" aria-expanded="false">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16M15 4v16"/></svg>
                  ستون‌های کانبان
                </button>
                <div class="pop-menu col-menu" id="kbColsMenu" role="menu"></div>
              </div>
            </div>
          </div>
          <div class="kb-board" id="ordersKanbanBoard"></div>
        </section>

      </section>

      <!-- ==================== DEDICATED SINGLE ORDER PAGE ==================== -->
      <section id="section-order-detail" class="app-section" aria-label="صفحه اختصاصی سفارش">
        <div id="orderPageHost"></div>
      </section>

      <!-- ==================== CUSTOMERS SECTION ==================== -->
      <section id="section-customers" class="app-section">
        <div class="pagehead">
          <div>
            <h1>مشتریان</h1>
            <p>لیست خریداران، تعداد سفارش‌ها و مجموع خرید هر مشتری</p>
          </div>
          <div class="acts">
            <button type="button" class="btn" id="refreshCustomersBtn">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 11a8 8 0 10-2.3 5.7M20 5v6h-6"/></svg>
              به‌روزرسانی
            </button>
            <button type="button" class="btn" id="exportCustomersCsvBtn">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12M8 11l4 4 4-4M4 20h16"/></svg>
              خروجی CSV
            </button>
          </div>
        </div>

        <div class="kpis" style="margin-bottom:14px" id="customersKpis">
          <article class="kpi" data-tone="indigo">
            <div class="kpi-label"><span class="chip-ic"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0113 0"/><path d="M16 4.5a3.5 3.5 0 010 7M18 14a6 6 0 013.5 6"/></svg></span>کل مشتریان</div>
            <div class="kpi-main"><div class="kpi-metrics"><div class="kpi-value num" id="custKpiTotal">—</div><div class="kpi-foot"><span id="custKpiRegGuestSub">عضو: — · مهمان: —</span></div></div></div>
          </article>
          <article class="kpi" data-tone="emerald">
            <div class="kpi-label"><span class="chip-ic"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><path d="M20 11a8 8 0 10-2.3 5.7M20 5v6h-6"/></svg></span>نرخ بازگشت مشتری</div>
            <div class="kpi-main"><div class="kpi-metrics"><div class="kpi-value num" id="custKpiRepeatRate">—</div><div class="kpi-foot"><span id="custKpiRepeatSub">مشتریان تکراری: —</span></div></div></div>
          </article>
          <article class="kpi" data-tone="amber">
            <div class="kpi-label"><span class="chip-ic"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><path d="M12 3l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.4 6.8 19.1l1-5.8-4.3-4.1 5.9-.9z"/></svg></span>میانگین ارزش طول عمر (LTV)</div>
            <div class="kpi-main"><div class="kpi-metrics"><div class="kpi-value num" id="custKpiLtv">—</div><div class="kpi-foot"><span id="custKpiVipSub">مشتریان VIP: —</span></div></div></div>
          </article>
          <article class="kpi" data-tone="rose">
            <div class="kpi-label"><span class="chip-ic"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><circle cx="10" cy="8" r="3.5"/><path d="M3.5 20a6.5 6.5 0 0113 0"/><path d="M19 8v6M16 11h6"/></svg></span>مشتریان جدید ۳۰ روزه</div>
            <div class="kpi-main"><div class="kpi-metrics"><div class="kpi-value num" id="custKpiNew">—</div><div class="kpi-foot"><span id="custKpiAtRiskSub">در معرض ریزش: —</span></div></div></div>
          </article>
        </div>

        <div class="chips" id="customerSegmentTabs" role="tablist" aria-label="بخش‌بندی مشتریان">
          <button type="button" class="chip" data-cust-seg="all" aria-selected="true">همه <span class="count num">۰</span></button>
          <button type="button" class="chip" data-cust-seg="vip" aria-selected="false">VIP <span class="count num">۰</span></button>
          <button type="button" class="chip" data-cust-seg="repeat" aria-selected="false">مشتریان وفادار <span class="count num">۰</span></button>
          <button type="button" class="chip" data-cust-seg="new" aria-selected="false">جدید <span class="count num">۰</span></button>
          <button type="button" class="chip" data-cust-seg="at_risk" aria-selected="false">در معرض ریزش <span class="count num">۰</span></button>
          <button type="button" class="chip" data-cust-seg="registered" aria-selected="false">عضو <span class="count num">۰</span></button>
          <button type="button" class="chip" data-cust-seg="guest" aria-selected="false">مهمان <span class="count num">۰</span></button>
        </div>

        <div class="sec-head" style="margin-bottom:10px">
          <div class="muted num" id="customersTotalInfo"></div>
          <div class="sec-tools cust-tools-bar" role="search" aria-label="جست‌وجو و فیلتر مشتریان">
            <label class="search" for="customerSearch">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.6-3.6"/></svg>
              <input id="customerSearch" type="search" placeholder="جست‌وجوی نام، موبایل، ایمیل یا شهر…" autocomplete="off">
            </label>
            <div class="select cust-select">
              <select id="customerCityFilter" aria-label="فیلتر شهر">
                <option value="">همه شهرها</option>
              </select>
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
            </div>
            <div class="select cust-select">
              <select id="customerSortBy" aria-label="مرتب‌سازی">
                <option value="total:desc">بیشترین خرید</option>
                <option value="orders:desc">بیشترین سفارش</option>
                <option value="recent:desc">جدیدترین خرید</option>
                <option value="total:asc">کمترین خرید</option>
              </select>
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
            </div>
          </div>
        </div>
        <section class="card rh-loadable" id="customersCard">
          <div class="rh-loader-bar" aria-hidden="true"></div>
          <div class="rh-loader-pill" aria-hidden="true"><span class="rh-spin"></span><span class="rh-loader-txt">در حال بارگذاری مشتریان…</span></div>
          <div class="table-scroll">
            <table>
              <thead><tr>
                <th>مشتری</th><th>راه‌های ارتباطی</th><th>شهر</th><th>وضعیت / برچسب‌ها</th><th>آخرین فعالیت</th><th>سفارش‌ها</th><th>جمع خرید (LTV)</th><th class="col-actions"><span class="sr">عملیات</span></th>
              </tr></thead>
              <tbody id="customersBody"><tr><td colspan="8" class="muted" style="padding:24px;text-align:center">در حال بارگذاری…</td></tr></tbody>
            </table>
          </div>
          <div class="pager" id="customersPagerWrap">
            <div class="info"><span class="num" id="customersPagerInfo"></span></div>
            <div class="pages" id="customersPages"></div>
          </div>
        </section>
      </section>

      <!-- ==================== PRODUCTS SECTION ==================== -->
      <section id="section-products" class="app-section">
        <div class="pagehead">
          <div>
            <h1>محصولات</h1>
            <p>مدیریت سریع، بررسی موجودی و آمار فروش محصولات فروشگاه</p>
          </div>
          <div class="acts">
            <button type="button" class="btn" id="refreshProductsBtn">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 11a8 8 0 10-2.3 5.7M20 5v6h-6"/></svg>
              به‌روزرسانی
            </button>
            <button type="button" class="btn" id="exportProductsCsvBtn">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v11M7 10l5 5 5-5M5 20h14"/></svg>
              خروجی CSV
            </button>
            <button type="button" class="btn primary" id="newProductBtn">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
              محصول جدید
            </button>
          </div>
        </div>
        <div class="chips" id="productSegmentTabs" role="tablist" aria-label="بخش‌بندی محصولات">
          <button type="button" class="chip" data-prod-seg="all" aria-selected="true">همه <span class="count num">۰</span></button>
          <button type="button" class="chip" data-prod-seg="outofstock" aria-selected="false">ناموجود <span class="count num">۰</span></button>
          <button type="button" class="chip" data-prod-seg="low_stock" aria-selected="false">رو به اتمام <span class="count num">۰</span></button>
          <button type="button" class="chip" data-prod-seg="on_sale" aria-selected="false">تخفیف‌دار <span class="count num">۰</span></button>
          <button type="button" class="chip" data-prod-seg="variable" aria-selected="false">متغیر <span class="count num">۰</span></button>
          <button type="button" class="chip" data-prod-seg="draft" aria-selected="false">پیش‌نویس <span class="count num">۰</span></button>
        </div>

        <div class="sec-head" style="margin-bottom:10px">
          <div class="muted num" id="productsTotalInfo"></div>
          <div class="sec-tools prod-tools-bar" role="search" aria-label="جست‌وجو و فیلتر محصولات">
            <label class="search" for="productSearch">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.6-3.6"/></svg>
              <input id="productSearch" type="search" placeholder="جست‌وجوی نام محصول یا SKU…" autocomplete="off">
            </label>
            <div class="select prod-select">
              <select id="productCatFilter" aria-label="فیلتر دسته‌بندی">
                <option value="">همه دسته‌ها</option>
              </select>
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
            </div>
            <div class="select prod-select">
              <select id="productSortBy" aria-label="مرتب‌سازی">
                <option value="date:desc">جدیدترین</option>
                <option value="sales:desc">پرفروش‌ترین</option>
                <option value="stock:asc">کمترین موجودی</option>
                <option value="price:desc">گران‌ترین</option>
                <option value="price:asc">ارزان‌ترین</option>
              </select>
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
            </div>
          </div>
        </div>

        <div class="bulkbar" id="prodBulkBar" hidden>
          <span class="num" id="prodBulkCount">۰ مورد انتخاب شده</span>
          <div class="select prod-select">
            <select id="prodBulkOpSelect" aria-label="عملیات گروهی">
              <option value="price_set">تنظیم قیمت ثابت (تومان)</option>
              <option value="price_add">افزایش مبلغی قیمت (+ تومان)</option>
              <option value="price_sub">کاهش مبلغی قیمت (− تومان)</option>
              <option value="price_pct_up">افزایش درصدی قیمت (+ ٪)</option>
              <option value="price_pct_down">کاهش درصدی قیمت (− ٪)</option>
              <option value="sale_pct_off">اعمال تخفیف (٪)</option>
              <option value="clear_sale">حذف تخفیف</option>
              <option value="stock_set">تنظیم موجودی</option>
              <option value="stock_instock">موجود</option>
              <option value="stock_outofstock">ناموجود</option>
              <option value="status_publish">انتشار</option>
              <option value="status_draft">پیش‌نویس</option>
            </select>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
          </div>
          <input type="number" id="prodBulkValInput" class="rh-ctl-input" placeholder="مقدار / ٪">
          <button type="button" class="btn primary" id="prodBulkApplyBtn">اعمال</button>
          <button type="button" class="btn" id="prodBulkClearBtn">لغو انتخاب</button>
        </div>
        <section class="card rh-loadable" id="productsCard">
          <div class="rh-loader-bar" aria-hidden="true"></div>
          <div class="rh-loader-pill" aria-hidden="true"><span class="rh-spin"></span><span class="rh-loader-txt">در حال بارگذاری محصولات…</span></div>
          <div class="table-scroll">
            <table>
              <thead><tr>
                <th class="col-check"><input type="checkbox" id="prodCheckAll" aria-label="انتخاب همه"></th><th>محصول</th><th>دسته‌بندی</th><th>قیمت</th><th>موجودی</th><th>وضعیت</th><th>فروش</th><th class="col-actions"><span class="sr">عملیات</span></th>
              </tr></thead>
              <tbody id="productsBody"><tr><td colspan="8" class="muted" style="padding:24px;text-align:center">در حال بارگذاری…</td></tr></tbody>
            </table>
          </div>
          <div class="pager" id="productsPagerWrap">
            <div class="info"><span class="num" id="productsPagerInfo"></span></div>
            <div class="pages" id="productsPages"></div>
          </div>
        </section>
      </section>

      <!-- ==================== REPORTS SECTION (v2.3.0 BENTO) ==================== -->
      <section id="section-reports" class="app-section">
        <div class="pagehead">
          <div>
            <h1>آمار و گزارش‌های فروش</h1>
            <p>پایش یکپارچه درآمد، نرخ موفقیت سفارش‌ها، درگاه‌های پرداخت و عملکرد محصولات</p>
          </div>
          <div class="acts">
            <button type="button" class="btn" id="repRefreshBtn" title="به‌روزرسانی">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 11a8 8 0 10-2.3 5.7M20 5v6h-6"/></svg>
              به‌روزرسانی
            </button>
            <button type="button" class="btn primary" id="repExportCsvBtn">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12M8 11l4 4 4-4M4 20h16"/></svg>
              خروجی CSV
            </button>
          </div>
        </div>

        <!-- Unified Time Control Strip -->
        <div class="rep-control-bar">
          <div class="rep-seg" id="reportRangeTabs" role="tablist" aria-label="بازه زمانی">
            <button type="button" class="rep-seg-btn" data-rep-days="7" aria-selected="false">۷ روز اخیر</button>
            <button type="button" class="rep-seg-btn" data-rep-days="30" aria-selected="true">۳۰ روز اخیر</button>
            <button type="button" class="rep-seg-btn" data-rep-days="90" aria-selected="false">۹۰ روز اخیر</button>
            <button type="button" class="rep-seg-btn" data-rep-days="365" aria-selected="false">یک سال اخیر</button>
          </div>
          <div class="rep-range-box">
            <input type="text" id="repDateFromDisplay" class="rep-date-in jalali-input num" placeholder="از تاریخ…" aria-label="از تاریخ (شمسی)" readonly autocomplete="off">
            <input type="hidden" id="repDateFrom">
            <span style="font-size:12px;color:var(--muted)">تا</span>
            <input type="text" id="repDateToDisplay" class="rep-date-in jalali-input num" placeholder="تا تاریخ…" aria-label="تا تاریخ (شمسی)" readonly autocomplete="off">
            <input type="hidden" id="repDateTo">
            <button type="button" class="btn rep-apply-btn" id="repApplyCustomRangeBtn">اعمال بازه</button>
          </div>
        </div>

        <!-- Hero Executive Revenue & Interactive Chart Card -->
        <section class="card rep-card rep-hero rh-loadable" id="repMainChartCard">
          <div class="rh-loader-bar" aria-hidden="true"></div>
          <div class="rh-loader-pill" aria-hidden="true"><span class="rh-spin"></span><span class="rh-loader-txt">در حال تحلیل گزارش…</span></div>

          <div class="rep-hero-metrics" id="reportsKpis">
            <div class="rep-m-cell is-primary">
              <div class="rep-m-lbl">
                <span>فروش ناخالص بازه</span>
                <span class="rep-m-ic">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/></svg>
                </span>
              </div>
              <div class="rep-m-val num" id="repGrossSales">—</div>
              <div class="rep-m-foot">
                <span class="delta" id="repGrossDelta"></span>
                <span id="repNetSalesSub">خالص: —</span>
              </div>
            </div>

            <div class="rep-m-cell">
              <div class="rep-m-lbl">
                <span>سفارش‌های موفق</span>
                <span class="rep-m-ic">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20 6L9 17l-5-5"/></svg>
                </span>
              </div>
              <div class="rep-m-val num" id="repPaidOrders">—</div>
              <div class="rep-m-foot">
                <span class="delta" id="repPaidDelta"></span>
                <span class="rep-pill-soft num" id="repSuccessRateSub">—</span>
                <span id="repAllOrdersSub" style="display:none"></span>
              </div>
            </div>

            <div class="rep-m-cell">
              <div class="rep-m-lbl">
                <span>میانگین ارزش سفارش</span>
                <span class="rep-m-ic">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 8h12l-1 12H7L6 8z"/><path d="M9 8V6a3 3 0 016 0v2"/></svg>
                </span>
              </div>
              <div class="rep-m-val num" id="repAov">—</div>
              <div class="rep-m-foot">
                <span class="delta" id="repAovDelta"></span>
                <span id="repItemsSoldSub">اقلام فروخته‌شده: —</span>
              </div>
            </div>

            <div class="rep-m-cell">
              <div class="rep-m-lbl">
                <span>ارسال، تخفیف و استرداد</span>
                <span class="rep-m-ic">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="1" y="3" width="15" height="13" rx="2"/><path d="M16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                </span>
              </div>
              <div class="rep-m-val num" id="repShippingTotal">—</div>
              <div class="rep-m-foot">
                <span id="repDiscountSub">تخفیف: —</span>
                <span id="repRefundSub"></span>
              </div>
            </div>
          </div>

          <div class="rep-chart-head">
            <div class="rep-chart-stats">
              <span class="rep-stat-chip"><span class="dot"></span><span id="repChartAvgPill">میانگین روزانه: —</span></span>
              <span class="rep-stat-chip" id="repChartPeakPill">اوج فروش: —</span>
              <span id="repChartSubtitle" style="display:none"></span>
            </div>
            <div class="rep-chart-tools">
              <div class="rep-seg" id="repChartMetricTabs" role="tablist">
                <button type="button" class="rep-seg-btn" role="tab" data-rep-metric="sales" aria-selected="true">مبلغ فروش</button>
                <button type="button" class="rep-seg-btn" role="tab" data-rep-metric="count" aria-selected="false">تعداد سفارش</button>
              </div>
              <div class="rep-seg" id="repChartTypeTabs" role="tablist">
                <button type="button" class="rep-seg-btn" role="tab" data-rep-ctype="area" aria-selected="true">منحنی</button>
                <button type="button" class="rep-seg-btn" role="tab" data-rep-ctype="bar" aria-selected="false">ستونی</button>
              </div>
            </div>
          </div>

          <div class="rep-chart-stage" id="repMainChart">
            <div class="rep-y-gutter" id="repYAxisGutter" aria-hidden="true"></div>
            <div class="rep-svg-wrap"><svg class="rep-chart-svg" id="repMainSvg" preserveAspectRatio="none"></svg></div>
            <div class="rep-tooltip" id="repChartTooltip">
              <div class="rep-tt-date num" id="repTtDate">—</div>
              <div class="rep-tt-row"><span>فروش:</span><b class="num" id="repTtSales">—</b></div>
              <div class="rep-tt-row"><span>تعداد سفارش:</span><b class="num" id="repTtOrders">—</b></div>
            </div>
          </div>
        </section>

        <!-- Bento Row 2: Order Statuses & Payment Gateways -->
        <div class="rep-bento-2">
          <section class="card rep-card rep-b-card rh-loadable">
            <div class="rh-loader-bar" aria-hidden="true"></div>
            <div class="rep-b-head">
              <div>
                <h3>تفکیک وضعیت سفارش‌ها</h3>
                <p>سهم نسبی هر وضعیت در بازه انتخابی (کلیک برای مشاهده سفارش‌ها)</p>
              </div>
              <span class="rep-pill-soft num" id="repStatusTotalBadge">—</span>
            </div>
            <div class="st-stack" id="repStatusStack"></div>
            <div class="st-rows" id="repStatusList">
              <div class="muted" style="padding:16px 0">در حال بارگذاری…</div>
            </div>
          </section>

          <section class="card rep-card rep-b-card rh-loadable">
            <div class="rh-loader-bar" aria-hidden="true"></div>
            <div class="rep-b-head">
              <div>
                <h3>روش‌های پرداخت</h3>
                <p>سهم هر درگاه از مجموع تراکنش‌های موفق</p>
              </div>
            </div>
            <div class="gw-layout">
              <div class="gw-donut-wrap">
                <svg class="gw-donut-svg" viewBox="0 0 160 160" id="repGatewayDonut"></svg>
                <div class="gw-center">
                  <div class="gw-center-lbl" id="repGwCenterLbl">کل تراکنش‌ها</div>
                  <div class="gw-center-val num" id="repGwCenterVal">—</div>
                  <div class="gw-center-sub num" id="repGwCenterSub">—</div>
                </div>
              </div>
              <div class="gw-list" id="repGatewayList">
                <div class="muted" style="padding:16px 0">در حال بارگذاری…</div>
              </div>
            </div>
          </section>
        </div>

        <!-- Bento Row 3: Top Products & Top Cities -->
        <div class="rep-bento-eq">
          <section class="card rep-card rep-b-card rh-loadable">
            <div class="rh-loader-bar" aria-hidden="true"></div>
            <div class="rep-b-head">
              <div>
                <h3>پرفروش‌ترین محصولات</h3>
                <p>کالاهایی که بیشترین سهم را در فروش بازه داشته‌اند</p>
              </div>
              <div class="rep-seg" id="repProdSortTabs" role="tablist">
                <button type="button" class="rep-seg-btn" role="tab" data-rep-psort="revenue" aria-selected="true">بر اساس درآمد</button>
                <button type="button" class="rep-seg-btn" role="tab" data-rep-psort="qty" aria-selected="false">بر اساس تعداد</button>
              </div>
            </div>
            <div class="lb-list" id="repTopProducts">
              <div class="muted" style="padding:16px 0">در حال بارگذاری…</div>
            </div>
          </section>

          <section class="card rep-card rep-b-card rh-loadable">
            <div class="rh-loader-bar" aria-hidden="true"></div>
            <div class="rep-b-head">
              <div>
                <h3>شهرهای برتر</h3>
                <p>توزیع جغرافیایی سفارش‌ها به تفکیک شهر</p>
              </div>
            </div>
            <div class="lb-list" id="repTopCities">
              <div class="muted" style="padding:16px 0">در حال بارگذاری…</div>
            </div>
          </section>
        </div>
      </section>

      <!-- ==================== CUSTOMER TRACKING DESIGN & TECH SECTION (COMPACT) ==================== -->
      <section id="section-tracking" class="app-section">
        <div class="pagehead">
          <div>
            <h1>پیگیری سفارش</h1>
            <p>اتصال برگه و تنظیم ظاهر فرم پیگیری مشتری در سایت</p>
          </div>
          <div class="acts">
            <button type="button" class="btn" id="copyTrackingShortcodeBtn" title="کپی شورت‌کد [rasadkhaneh_tracking]">
              کپی شورت‌کد
            </button>
            <a id="viewTrackingPageHeadBtn" href="#" target="_blank" rel="noopener" class="btn" hidden>
              مشاهده برگه ↗
            </a>
            <button type="submit" form="rhTrackingSettingsForm" class="btn primary">
              ذخیره تنظیمات
            </button>
          </div>
        </div>

        <form id="rhTrackingSettingsForm" class="trk-admin-layout trk-compact">
          <!-- Right Column: Compact Integration & Visual Settings -->
          <div class="stg-col">
            <!-- Card 1: Connection & Display Toggles -->
            <section class="card stg-card">
              <div class="stg-card-head">
                <div class="stg-ic" data-tone="indigo">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/></svg>
                </div>
                <div style="display:flex;align-items:center;gap:6px">
                  <h3>اتصال برگه و امکانات</h3>
                  <span class="rh-tip" tabindex="0" data-tip="فرم پیگیری دقیقاً با فونت و استایل پوسته خود سایت رندر می‌شود.">؟</span>
                </div>
              </div>

              <div class="stg-body">
                <div class="stg-block">
                  <label class="stg-lbl" for="setTrackingPageId">برگه پیگیری در وردپرس</label>
                  <div class="stg-inline-bar">
                    <select id="setTrackingPageId" class="rh-ctl-input">
                      <option value="0">— انتخاب برگه (یا ساخت خودکار) —</option>
                    </select>
                    <button type="button" class="btn primary" id="createTrackingPageBtn">ساخت خودکار</button>
                  </div>

                  <div id="trackingPageStatusBox" class="trk-url-banner" hidden>
                    <div>
                      <span class="trk-dot"></span>
                      <span id="trackingPageUrlTxt" dir="ltr"></span>
                    </div>
                    <a id="viewTrackingPageLink" href="#" target="_blank" rel="noopener" class="btn">باز کردن ↗</a>
                  </div>
                </div>

                <div class="trk-toggles-grid">
                  <label class="trk-toggle-tile">
                    <span>حساب کاربری &gt; سفارش‌ها</span>
                    <label class="rh-switch"><input type="checkbox" id="setTrackingInMyAccount" checked><span></span></label>
                  </label>

                  <label class="trk-toggle-tile">
                    <span>دانلود / چاپ فاکتور مشتری</span>
                    <label class="rh-switch"><input type="checkbox" id="setTrackingAllowInvoice" checked><span></span></label>
                  </label>

                  <label class="trk-toggle-tile">
                    <span>نمایش لیست اقلام سفارش</span>
                    <label class="rh-switch"><input type="checkbox" id="setTrackingShowItems" checked><span></span></label>
                  </label>

                  <div class="trk-toggle-tile">
                    <span style="display:inline-flex;align-items:center;gap:6px">
                      <span>یادداشت‌های عمومی مشتری</span>
                      <span class="rh-tip" tabindex="0" data-tip="فقط یادداشت‌هایی که با تیک «ارسال به مشتری» ثبت شده باشند نمایش داده می‌شوند؛ یادداشت‌های خصوصی ادمین مخفی می‌مانند.">؟</span>
                    </span>
                    <label class="rh-switch"><input type="checkbox" id="setTrackingShowNotes" checked><span></span></label>
                  </div>
                </div>
              </div>
            </section>

            <!-- Card 2: Visual Appearance & Form Copy -->
            <section class="card stg-card">
              <div class="stg-card-head">
                <div class="stg-ic" data-tone="rose">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.93 0 1.65-.75 1.65-1.69 0-.43-.18-.83-.44-1.12-.29-.29-.44-.65-.44-1.13a1.64 1.64 0 011.67-1.67h1.99c3.05 0 5.55-2.5 5.55-5.55C21.97 6.01 17.46 2 12 2z"/></svg>
                </div>
                <h3>ظاهر و متن‌های فرم</h3>
              </div>

              <div class="stg-body">
                <div class="stg-grid-2">
                  <div class="stg-field">
                    <label class="stg-lbl" for="setTrackingTitle">عنوان فرم</label>
                    <input type="text" id="setTrackingTitle" class="rh-ctl-input" placeholder="پیگیری وضعیت سفارش">
                  </div>
                  <div class="stg-field">
                    <label class="stg-lbl" for="setTrackingBtnText">متن دکمه</label>
                    <input type="text" id="setTrackingBtnText" class="rh-ctl-input" placeholder="بررسی وضعیت سفارش">
                  </div>
                </div>

                <div class="stg-block">
                  <label class="stg-lbl" for="setTrackingSubtitle">متن راهنمای زیر عنوان</label>
                  <textarea id="setTrackingSubtitle" class="rh-ctl-input stg-textarea" rows="2" placeholder="برای مشاهده آخرین وضعیت پردازش و کد رهگیری پستی، شماره سفارش و شماره موبایل ثبت‌شده هنگام خرید را وارد نمایید."></textarea>
                </div>

                <div class="stg-grid-2">
                  <div class="stg-field">
                    <label class="stg-lbl" for="setTrackingColorMode">رنگ اصلی نوار مراحل</label>
                    <select id="setTrackingColorMode" class="rh-ctl-input">
                      <option value="auto">خودکار (از رنگ قالب)</option>
                      <option value="custom">رنگ اختصاصی</option>
                    </select>
                  </div>
                  <div class="stg-field">
                    <label class="stg-lbl" for="setTrackingRadius">گردی گوشه‌ها</label>
                    <select id="setTrackingRadius" class="rh-ctl-input">
                      <option value="6">کلاسیک (۶ پیکسل)</option>
                      <option value="12">نرم (۱۲ پیکسل)</option>
                      <option value="16" selected>مدرن (۱۶ پیکسل)</option>
                      <option value="22">گرد (۲۲ پیکسل)</option>
                    </select>
                  </div>
                </div>

                <div class="trk-color-palette" id="trkCustomColorRow" hidden>
                  <span class="stg-lbl" style="margin:0">رنگ انتخابی:</span>
                  <input type="color" id="setTrackingAccent" value="#2563eb" aria-label="انتخاب رنگ">
                  <div class="trk-swatches">
                    <button type="button" class="trk-swatch" data-trk-swatch="#2563eb" style="background:#2563eb" title="آبی کلاسیک"></button>
                    <button type="button" class="trk-swatch" data-trk-swatch="#e01b48" style="background:#e01b48" title="قرمز یاقوتی"></button>
                    <button type="button" class="trk-swatch" data-trk-swatch="#059669" style="background:#059669" title="سبز زمردی"></button>
                    <button type="button" class="trk-swatch" data-trk-swatch="#7c3aed" style="background:#7c3aed" title="بنفش مدرن"></button>
                    <button type="button" class="trk-swatch" data-trk-swatch="#d97706" style="background:#d97706" title="کهربایی"></button>
                    <button type="button" class="trk-swatch" data-trk-swatch="#0f172a" style="background:#0f172a" title="مشکی مینیمال"></button>
                  </div>
                </div>
              </div>

              <div class="stg-foot">
                <span id="rhTrackingSettingsMsg" class="muted"></span>
                <button type="submit" class="btn primary">ذخیره تنظیمات</button>
              </div>
            </section>
          </div>

          <!-- Left Column: Live Interactive Customer Preview -->
          <aside class="trk-preview-pane">
            <section class="card stg-card trk-preview-card rh-loadable" id="trkLivePreviewCard">
              <div class="rh-loader-bar" aria-hidden="true"></div>
              <div class="rh-loader-pill" aria-hidden="true"><span class="rh-spin"></span><span class="rh-loader-txt">در حال بارگذاری استایل سایت…</span></div>
              <div class="stg-card-head" style="justify-content:space-between">
                <h3>پیش‌نمایش زنده مشتری</h3>
                <div class="trk-prev-tabs" role="tablist">
                  <button type="button" class="active" data-trk-prev-tab="form">فرم جست‌وجو</button>
                  <button type="button" data-trk-prev-tab="result">نتیجه و مراحل</button>
                </div>
              </div>
              <div class="trk-preview-stage" id="trkPreviewStage"></div>
            </section>
          </aside>
        </form>
      </section>

      <!-- ==================== UNIFIED MESSENGERS HUB SECTION (COMPACT BENTO) ==================== -->
      <section id="section-telegram" class="app-section">
        <div class="pagehead">
          <div>
            <h1>پیام‌رسان‌ها</h1>
            <p>اتصال تلگرام، بله، ایتا و روبیکا برای دریافت سفارش‌ها، هشدار موجودی و گزارش‌های فروش</p>
          </div>
          <div class="acts">
            <span id="rhTelegramSettingsMsg" class="muted"></span>
            <button type="submit" form="rhTelegramSettingsForm" class="btn primary">ذخیره تنظیمات</button>
          </div>
        </div>

        <form id="rhTelegramSettingsForm" class="stg-bento">
          <!-- Full-Width Card: 4-Channel Connection Hub -->
          <section class="card stg-card stg-bento-full">

              <!-- Platform Switcher Tabs with Live Status Dots & Official Offline Brand Logos -->
              <div class="msg-tabs" role="tablist" aria-label="انتخاب پیام‌رسان">
                <button type="button" class="msg-tab is-active" data-msg-tab="telegram" role="tab" aria-selected="true">
                  <span class="msg-dot" id="msgPillDotTg"></span>
                  <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10.5" fill="#fff"/><path fill="#26A5E4" d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg>
                  <span>تلگرام</span>
                  <small>توکن گروه</small>
                </button>
                <button type="button" class="msg-tab" data-msg-tab="bale" role="tab" aria-selected="false">
                  <span class="msg-dot" id="msgPillDotBale"></span>
                  <svg width="20" height="20" viewBox="0 0 40 40" fill="none" aria-hidden="true"><path d="M27.6 38.4905C34.88 35.5016 40 28.3441 40 19.997C40 19.937 40 19.877 40 19.8171C40 19.6971 40 19.5871 40 19.4672C39.96 18.0877 39.79 16.7182 39.47 15.3686C38.11 9.49069 33.97 4.39247 28.47 1.85336C26.24 0.823722 23.91 0.143957 21.44 0.0539883C21.31 0.0539883 21.17 0.0439875 21.04 0.033991C20.84 0.0239946 20.64 0.014009 20.44 0.014009C19.72 -0.00598396 19 -0.00599189 18.28 0.0839766C16.35 0.243921 14.5 0.683771 12.77 1.35354C12.7 1.38353 12.62 1.40352 12.55 1.43351C12 1.63344 11.47 1.89335 10.94 2.15326C10.08 2.58311 9.25 3.04294 8.48 3.60275C8.26 3.76269 8.31 3.77269 8.07 3.60275C7.11 2.883 6.14 2.17325 5.16 1.49349C4.51 1.04364 3.86 0.593792 3.14 0.233918C2.24 -0.205928 1.21 -0.015989 0.55 0.723752C0.16 1.1636 0 1.67343 0 2.26322C0 5.38213 0 8.50104 0 11.6199C0 14.379 0 17.138 0 19.897C0 19.927 0 19.957 0 19.997C0 20.027 0 20.057 0 20.087C0 20.2069 0 20.3169 0 20.4368C0 20.4668 0 20.4868 0 20.5168C0.03 21.9063 0.2 23.2759 0.52 24.6254C2.23 31.8229 7.72 37.4809 14.88 39.3802C16.27 39.7501 17.68 39.99 19.12 40C20.24 40 21.35 40 22.46 39.8601C23.33 39.7501 24.19 39.5901 25.03 39.3702C25.82 39.1703 26.58 38.9104 27.33 38.6105C27.4 38.5805 27.48 38.5505 27.55 38.5205C27.57 38.5205 27.58 38.5105 27.6 38.5005V38.4905Z" fill="#00B894"/><path d="M32.5483 14.342C32.5483 15.012 32.1383 15.942 31.3583 16.722C29.7483 18.322 28.1483 19.922 26.5483 21.522C24.3083 23.762 22.0583 25.992 19.8183 28.232C19.0183 29.032 18.0583 29.422 16.9283 29.372C15.9283 29.332 15.0383 28.962 14.3283 28.252C12.2483 26.182 10.1783 24.102 8.12832 22.002C6.20832 20.032 6.82832 16.812 9.30832 15.702C10.7683 15.052 12.4883 15.362 13.6283 16.492C14.7083 17.562 15.7883 18.642 16.8583 19.722C16.9083 19.772 16.9583 19.822 17.0083 19.872C17.0683 19.932 17.1183 19.952 17.1883 19.872C17.2483 19.812 17.3083 19.762 17.3583 19.702C20.1983 16.862 23.0283 14.022 25.8683 11.182C26.6183 10.432 27.5083 10.032 28.5583 10.002C30.7783 9.93201 32.5583 11.692 32.5483 14.332V14.342Z" fill="#fff"/></svg>
                  <span>بله (Bale)</span>
                  <small>توکن گروه · بدون فیلتر</small>
                </button>
                <button type="button" class="msg-tab" data-msg-tab="eitaa" role="tab" aria-selected="false">
                  <span class="msg-dot" id="msgPillDotEitaa"></span>
                  <svg width="20" height="20" viewBox="0 0 40 40" fill="none" aria-hidden="true"><rect x="2" y="2" width="36" height="36" rx="9" fill="#fff"/><path d="M9.71945 39.9069C8.31945 39.6968 6.96945 39.2268 5.74944 38.5266C2.98944 36.9764 0.929445 34.2059 0.269445 31.1454C0.00944513 29.9552 -0.0205549 28.4449 0.00944512 19.1333C0.0394451 9.12159 0.00944513 9.63168 0.509445 7.9814C0.749445 7.16126 1.41945 5.75101 1.90945 5.04089C3.70944 2.42044 6.34945 0.740155 9.62945 0.130051C10.2794 0.0100302 11.2294 0 19.9494 0C30.5994 0 30.2494 -0.01 31.9894 0.520118C35.4094 1.6003 38.1294 4.18075 39.3394 7.49131C39.8994 9.05158 39.9294 9.30162 39.9694 13.4123L39.9994 17.133L39.3294 17.583C38.3794 18.2132 37.1294 19.3533 35.3794 21.1637C33.3694 23.254 31.3294 25.1943 30.2994 26.0045C28.0694 27.7548 26.0294 28.755 23.9494 29.115C22.8694 29.2951 21.0794 29.225 20.0294 28.955C19.0894 28.715 19.1494 28.6749 18.7894 29.7251C18.4994 30.5553 18.3194 31.4254 18.2494 32.3056L18.1994 32.9857L17.9494 32.9357C15.8794 32.5356 13.8294 30.7953 13.0394 28.765C12.7694 28.1149 12.6194 27.4347 12.5994 26.7346L12.5694 26.1645L12.0394 25.6944C10.9394 24.7143 10.2294 23.5041 9.99945 22.2638C9.63945 20.2735 10.5794 18.0231 12.6194 16.0028C14.7694 13.8624 17.9494 12.1821 21.0594 11.532C22.1794 11.302 24.1594 11.242 25.1494 11.412C27.0894 11.742 28.6694 12.7022 29.6594 14.1425C29.9694 14.5925 29.9894 14.6625 29.9594 15.0626C29.9594 15.3627 29.8394 15.6527 29.6494 15.8828C28.8594 16.9629 26.4994 18.1331 23.9694 18.6832C19.4994 19.6534 16.6494 18.4432 17.0994 15.7527C17.1394 15.4827 17.1694 15.2426 17.1494 15.2326C17.0994 15.1826 16.6494 15.4027 16.1694 15.7327C15.3494 16.2928 14.6294 17.373 14.3794 18.4132C14.3194 18.6732 14.2894 19.0933 14.3194 19.4934C14.3494 20.0435 14.4094 20.2535 14.6494 20.7236C14.8094 21.0336 15.1194 21.4737 15.3494 21.7038L15.7594 22.1238L15.5994 22.3239C15.1194 22.944 14.7294 23.6241 14.4494 24.3542C14.1294 25.3344 14.0694 26.3746 14.2694 27.3747C14.4494 28.1449 14.9894 29.195 15.5294 29.8251C15.9394 30.2952 16.8894 31.0954 17.0394 31.0954C17.0794 31.0954 17.1094 31.0153 17.1094 30.9153C17.1094 30.5353 17.4194 29.2951 17.6694 28.705C18.3894 26.9447 19.9694 25.4344 22.4694 24.1342C22.8894 23.9141 24.0894 23.354 25.1494 22.874C27.4694 21.8238 28.7294 21.1837 29.4294 20.7036C31.4294 19.3133 32.6694 17.263 33.0794 14.6625C33.2294 13.7124 33.2294 11.9421 33.0794 10.9819C32.4494 6.92122 29.3394 4.15074 24.8694 3.70066C19.8894 3.19058 13.5394 6.95122 9.62945 12.7422C7.72944 15.5627 6.43945 18.6832 5.89945 21.8138C5.68945 23.024 5.60945 25.2844 5.73945 26.3946C6.06945 29.235 7.13945 31.5254 8.97945 33.3257C9.89945 34.2359 10.9794 34.976 12.1694 35.5161C16.1994 37.3964 20.6694 37.4364 24.5994 35.6361C26.2994 34.856 27.9594 33.6458 29.7494 31.8855C31.4894 30.1752 32.6594 28.755 35.8694 24.4542C37.6394 22.0838 39.0494 20.5035 39.7394 20.1135L39.9994 19.9735L39.9694 25.1243C39.9394 30.1152 39.9294 30.3052 39.7594 31.0554C38.7394 35.5161 35.4294 38.7867 30.9094 39.7969L30.1094 39.9769L20.2694 39.9969C12.1994 40.0069 10.2994 39.9969 9.71945 39.9069Z" fill="#E37600"/></svg>
                  <span>ایتا (ایتایار)</span>
                  <small>داخلی</small>
                </button>
                <button type="button" class="msg-tab" data-msg-tab="rubika" role="tab" aria-selected="false">
                  <span class="msg-dot" id="msgPillDotRubika"></span>
                  <svg width="20" height="20" viewBox="0 0 40 40" fill="none" aria-hidden="true"><path d="M38.0001 20V28.03C38.0001 28.73 37.8101 29.41 37.4701 30C34.6801 28.4 31.9001 26.81 29.1101 25.22C32.0701 23.48 35.0401 21.74 38.0001 20Z" fill="#E64B50"/><path d="M38.0001 20C35.0401 21.74 32.0701 23.48 29.1101 25.22V14.79C32.0701 16.53 35.0401 18.27 38.0001 20.01V20Z" fill="#4C3682"/><path d="M38.0001 11.97V20C35.0401 18.26 32.0701 16.52 29.1101 14.78C31.9001 13.19 34.6801 11.59 37.4701 10C37.8101 10.59 38.0001 11.27 38.0001 11.97Z" fill="#784387"/><path d="M37.47 10C34.68 11.6 31.9 13.19 29.11 14.78C29.07 11.37 29.04 7.95001 29 4.54001L36.01 8.55001C36.62 8.90001 37.12 9.40001 37.46 9.99001L37.47 10Z" fill="#59D5BC"/><path d="M29 4.55C26 6.23 23 7.89999 20 9.57999V0.00999451C20.69 0.00999451 21.37 0.189997 21.99 0.539997L29 4.55Z" fill="#7DB326"/><path d="M20 0V9.57C17 7.9 14 6.22 11 4.54L18.01 0.529999C18.62 0.179999 19.31 0 20 0Z" fill="#B8CD02"/><path d="M11 4.55C10.96 7.96 10.93 11.38 10.89 14.79C8.10003 13.2 5.32003 11.6 2.53003 10.01C2.87003 9.42 3.37003 8.92 3.98003 8.57L10.99 4.56001L11 4.55Z" fill="#EE7415"/><path d="M10.89 14.79C7.93 16.53 4.96 18.27 2 20.01V11.98C2 11.28 2.19 10.6 2.53 10.01C5.32 11.61 8.1 13.2 10.89 14.79Z" fill="#E64B50"/><path d="M10.89 25.22C8.1 26.81 5.32 28.41 2.53 30C2.19 29.41 2 28.73 2 28.03V20C4.96 21.74 7.93 23.48 10.89 25.22Z" fill="#4C3683"/><path d="M11 35.46L3.99004 31.45C3.38004 31.1 2.88004 30.6 2.54004 30.01C5.33004 28.41 8.11004 26.82 10.9 25.23L11.01 35.47L11 35.46Z" fill="#1068A0"/><path d="M20 30.43V40C19.33 40 18.65 39.83 18.04 39.49L11.01 35.48C14.01 33.81 17.01 32.13 20.01 30.45L20 30.43Z" fill="#7DB326"/><path d="M29 35.46L21.99 39.47C21.36 39.83 20.68 40 20 40V30.43C23 32.1 26 33.78 29 35.46Z" fill="#B8CD02"/><path d="M37.47 30C37.13 30.59 36.63 31.09 36.02 31.44L29.01 35.45C29.05 32.04 29.08 28.62 29.12 25.21C31.91 26.8 34.69 28.4 37.48 29.99L37.47 30Z" fill="#EE7415"/><path d="M29.1099 14.79C26.0699 16.53 23.0399 18.27 19.9999 20.01C16.9599 18.27 13.9299 16.53 10.8899 14.8L15.4399 12.19L19.9899 9.57999L24.5399 12.19L29.0899 14.8L29.1099 14.79Z" fill="#FEFEFE"/><path d="M29.11 14.79V25.22L24.56 27.83L20.01 30.44V20.01C23.05 18.27 26.08 16.53 29.12 14.8L29.11 14.79Z" fill="#F0F0F0"/><path d="M19.9999 20V30.43L15.4499 27.82L10.8999 25.21V14.78C13.9399 16.52 16.9699 18.26 20.0099 19.99L19.9999 20Z" fill="#E3E2E3"/><path d="M10.89 14.79V25.22C7.93 23.48 4.96 21.74 2 20C4.96 18.26 7.93 16.52 10.89 14.79Z" fill="#794386"/><path d="M29.11 14.79L24.56 12.18L20.01 9.57001C23.01 7.90001 26.01 6.22001 29.01 4.54001C29.05 7.95001 29.08 11.37 29.12 14.78L29.11 14.79Z" fill="#35AC9D"/><path d="M10.9999 35.46L10.8899 25.22L15.4399 27.83L19.9899 30.44C16.9899 32.12 13.9899 33.79 10.9899 35.47L10.9999 35.46Z" fill="#49BCC9"/><path d="M19.9999 9.57L15.4499 12.18L10.8999 14.79C10.9399 11.38 10.9699 7.96 11.0099 4.55C14.0099 6.23 17.0099 7.9 20.0099 9.58L19.9999 9.57Z" fill="#F5A825"/><path d="M29.11 25.22C29.07 28.63 29.04 32.05 29 35.46C26 33.78 23 32.11 20 30.43L24.55 27.82L29.1 25.21L29.11 25.22Z" fill="#F5A825"/></svg>
                  <span>روبیکا</span>
                  <small>داخلی</small>
                </button>
              </div>

              <div class="stg-body">
                <!-- Panel 1: Telegram (Central Worker) -->
                <div class="msg-panel" data-msg-panel="telegram">
                  <div class="stg-row">
                    <div class="stg-info-inline">
                      <b>اتصال گروه تلگرام</b>
                      <span class="rh-tip" tabindex="0" data-tip="ربات رصدخانه را در گروه ادمین کنید، دستور /token را بفرستید و کد SBT1 را اینجا وارد کنید.">؟</span>
                    </div>
                    <label class="rh-switch"><input type="checkbox" id="setTgEnabled"><span></span></label>
                  </div>

                  <div class="stg-block">
                    <div id="tgConnStatusBanner" class="trk-url-banner" style="margin-top:0;margin-bottom:10px">
                      <div>
                        <span class="trk-dot" id="tgConnDot" style="background:var(--ink-3);box-shadow:none"></span>
                        <b id="tgConnStatusTxt" style="font-size:12px">گروهی متصل نشده است</b>
                      </div>
                      <span class="muted num" id="tgConnTimeTxt" style="font-size:11px"></span>
                    </div>

                    <div class="stg-inline-bar">
                      <input type="text" id="setTgGroupToken" class="rh-ctl-input num" dir="ltr" style="flex:1;min-width:220px;text-align:left;font-family:monospace" placeholder="SBT1.... (دریافتی با دستور /token در گروه)" autocomplete="off">
                      <button type="button" class="btn primary" id="tgSyncTestBtn">سینک و تست</button>
                    </div>

                    <div style="margin-top:8px">
                      <button type="button" class="link-btn" id="toggleTgHubAdvBtn" style="font-size:11.5px">تنظیمات پیشرفته Worker و تاپیک‌ها ▾</button>
                      <div id="tgHubAdvBox" hidden style="margin-top:8px;padding:12px;border-radius:10px;background:var(--surface-2);border:1px solid var(--border-soft);display:flex;flex-direction:column;gap:10px">
                        <div>
                          <label class="stg-lbl-tip" for="setTgHubUrl">
                            <span>آدرس Worker مرکزی</span>
                            <span class="rh-tip" tabindex="0" data-tip="فقط در صورت استفاده از Worker اختصاصی خودتان پر کنید؛ خالی = سرور پیش‌فرض رصدخانه.">؟</span>
                          </label>
                          <input type="url" id="setTgHubUrl" class="rh-ctl-input" dir="ltr" style="text-align:left" placeholder="<?php echo esc_attr( RASADKHANEH_TG_HUB_URL ); ?>">
                        </div>
                        <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px">
                          <div>
                            <label class="stg-lbl" for="setTgTopicOrders">تاپیک سفارش‌ها</label>
                            <input type="number" id="setTgTopicOrders" class="rh-ctl-input num" dir="ltr" min="0" placeholder="مثلاً 2">
                          </div>
                          <div>
                            <label class="stg-lbl" for="setTgTopicStock">تاپیک انبار</label>
                            <input type="number" id="setTgTopicStock" class="rh-ctl-input num" dir="ltr" min="0" placeholder="مثلاً 5">
                          </div>
                          <div>
                            <label class="stg-lbl" for="setTgTopicReports">تاپیک گزارش‌ها</label>
                            <input type="number" id="setTgTopicReports" class="rh-ctl-input num" dir="ltr" min="0" placeholder="مثلاً 8">
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Panel 2: Bale (Central Worker) -->
                <div class="msg-panel" data-msg-panel="bale" hidden>
                  <div class="stg-row">
                    <div class="stg-info-inline">
                      <b>اتصال گروه بله (Bale)</b>
                      <span class="rh-tip" tabindex="0" data-tip="ربات رصدخانه در بله را به گروه اضافه و ادمین کنید، سپس دستور /token را بزنید تا توکن SBB1 دریافت شود.">؟</span>
                    </div>
                    <label class="rh-switch"><input type="checkbox" id="setBaleEnabled"><span></span></label>
                  </div>

                  <div class="stg-block">
                    <div id="baleConnStatusBanner" class="trk-url-banner" style="margin-top:0;margin-bottom:10px">
                      <div>
                        <span class="trk-dot" id="baleConnDot" style="background:var(--ink-3);box-shadow:none"></span>
                        <b id="baleConnStatusTxt" style="font-size:12px">گروه بله متصل نشده است</b>
                      </div>
                      <span class="muted num" id="baleConnTimeTxt" style="font-size:11px"></span>
                    </div>

                    <div class="stg-inline-bar">
                      <input type="text" id="setBaleGroupToken" class="rh-ctl-input num" dir="ltr" style="flex:1;min-width:220px;text-align:left;font-family:monospace" placeholder="SBB1.... (دریافتی با دستور /token در گروه بله)" autocomplete="off">
                      <button type="button" class="btn primary" id="baleSyncTestBtn">سینک و تست بله</button>
                    </div>
                  </div>
                </div>

                <!-- Panel 3: Eitaa (Eitaayar API) -->
                <div class="msg-panel" data-msg-panel="eitaa" hidden>
                  <div class="stg-row">
                    <div class="stg-info-inline">
                      <b>اتصال پیام‌رسان ایتا</b>
                      <span class="rh-tip" tabindex="0" data-tip="در سایت eitaayar.ir توکن بسازید و ربات ایتایار را در کانال یا گروه مقصد ادمین کنید.">؟</span>
                    </div>
                    <label class="rh-switch"><input type="checkbox" id="setEitaaEnabled"><span></span></label>
                  </div>

                  <div class="stg-block">
                    <div id="eitaaConnStatusBanner" class="trk-url-banner" style="margin-top:0;margin-bottom:10px">
                      <div>
                        <span class="trk-dot" id="eitaaConnDot" style="background:var(--ink-3);box-shadow:none"></span>
                        <b id="eitaaConnStatusTxt" style="font-size:12px">ایتا پیکربندی نشده است</b>
                      </div>
                      <span class="muted num" id="eitaaConnTimeTxt" style="font-size:11px"></span>
                    </div>

                    <div class="stg-inline-bar">
                      <input type="text" id="setEitaaToken" class="rh-ctl-input num" dir="ltr" style="flex:1.2;min-width:190px;text-align:left;font-family:monospace" placeholder="توکن ایتایار (bot...)" autocomplete="off">
                      <input type="text" id="setEitaaChatId" class="rh-ctl-input num" dir="ltr" style="flex:1;min-width:160px;text-align:left" placeholder="آیدی کانال بدون @ یا chat_id">
                      <button type="button" class="btn primary" id="eitaaTestBtn">تست ایتا</button>
                    </div>
                  </div>
                </div>

                <!-- Panel 4: Rubika (Bot API v3) -->
                <div class="msg-panel" data-msg-panel="rubika" hidden>
                  <div class="stg-row">
                    <div class="stg-info-inline">
                      <b>اتصال پیام‌رسان روبیکا</b>
                      <span class="rh-tip" tabindex="0" data-tip="توکن را از @BotFather روبیکا بگیرید، ربات را در گروه اضافه کنید و برای یافتن chat_id دکمه «دریافت خودکار» را بزنید.">؟</span>
                    </div>
                    <label class="rh-switch"><input type="checkbox" id="setRubikaEnabled"><span></span></label>
                  </div>

                  <div class="stg-block">
                    <div id="rubikaConnStatusBanner" class="trk-url-banner" style="margin-top:0;margin-bottom:10px">
                      <div>
                        <span class="trk-dot" id="rubikaConnDot" style="background:var(--ink-3);box-shadow:none"></span>
                        <b id="rubikaConnStatusTxt" style="font-size:12px">روبیکا پیکربندی نشده است</b>
                      </div>
                      <span class="muted num" id="rubikaConnTimeTxt" style="font-size:11px"></span>
                    </div>

                    <div class="stg-inline-bar">
                      <input type="text" id="setRubikaToken" class="rh-ctl-input num" dir="ltr" style="flex:1.2;min-width:190px;text-align:left;font-family:monospace" placeholder="توکن ربات روبیکا" autocomplete="off">
                      <input type="text" id="setRubikaChatId" class="rh-ctl-input num" dir="ltr" style="flex:1;min-width:150px;text-align:left" placeholder="شناسه چت (b0...)">
                      <button type="button" class="btn" id="rubikaDetectChatBtn">دریافت خودکار</button>
                      <button type="button" class="btn primary" id="rubikaTestBtn">تست روبیکا</button>
                    </div>
                  </div>
                </div>
              </div>
            </section>

          <!-- Column 1: Order Notifications & Manual Test -->
          <div class="stg-bento-col">
            <section class="card stg-card">
              <div class="stg-card-head" style="justify-content:space-between">
                <div style="display:flex;align-items:center;gap:10px">
                  <div class="stg-ic" data-tone="emerald">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h9l4 4v14H6z"/><path d="M9 12h6M9 16h4"/></svg>
                  </div>
                  <h3>ارسال آنی سفارش‌ها</h3>
                </div>
                <label class="rh-switch"><input type="checkbox" id="setTgNotifyOrders" checked><span></span></label>
              </div>

              <div class="stg-body">
                <div class="stg-block">
                  <span class="stg-lbl" style="margin-bottom:8px">ارسال خودکار در وضعیت‌های:</span>
                  <div class="exp-cols-grid" id="tgOrderStatusesGrid"></div>
                </div>

                <div class="stg-row">
                  <div class="stg-info-inline">
                    <b>دکمه‌های شیشه‌ای تغییر وضعیت</b>
                    <span class="rh-tip" tabindex="0" data-tip="زیر پیام‌های تلگرام و بله دکمه‌های تغییر فوری وضعیت و لینک سفارش نمایش داده می‌شود.">؟</span>
                  </div>
                  <label class="rh-switch"><input type="checkbox" id="setTgInlineButtons" checked><span></span></label>
                </div>

                <div class="stg-row">
                  <div class="stg-info-inline"><b>ارسال ریز اقلام و متغیرها</b></div>
                  <label class="rh-switch"><input type="checkbox" id="setTgOrderShowItems" checked><span></span></label>
                </div>

                <div class="stg-row">
                  <div class="stg-info-inline"><b>ارسال نشانی کامل و کد پستی</b></div>
                  <label class="rh-switch"><input type="checkbox" id="setTgOrderShowAddress" checked><span></span></label>
                </div>

                <div class="stg-row">
                  <div class="stg-info-inline">
                    <b id="tgReplyTrackingLabel">ثبت کد رهگیری با Reply در گروه</b>
                    <span class="rh-tip" tabindex="0" data-tip="در پاسخ به پیام سفارش، کد رهگیری یا تصویر بارکد آن را بفرستید.">؟</span>
                  </div>
                  <label class="rh-switch"><input type="checkbox" id="setTgReplyTracking" aria-labelledby="tgReplyTrackingLabel" checked><span></span></label>
                </div>

                <div class="stg-row">
                  <div class="stg-info-inline"><b id="tgReplyCompleteLabel">تکمیل خودکار سفارش پس از Reply کد رهگیری</b></div>
                  <label class="rh-switch"><input type="checkbox" id="setTgReplyComplete" aria-labelledby="tgReplyCompleteLabel" checked><span></span></label>
                </div>

                <div class="stg-row">
                  <div class="stg-info-inline">
                    <b id="tgReceiptEnabledLabel">ارسال فیش کارت‌به‌کارت به گروه با دکمه تایید/رد</b>
                    <span class="rh-tip" tabindex="0" data-tip="فیش و اطلاعات پرداخت به گروه متصل تلگرام ارسال می‌شود. با خاموش کردن این گزینه همچنان می‌توانید فیش را از کشوی سفارش بررسی کنید.">؟</span>
                  </div>
                  <label class="rh-switch"><input type="checkbox" id="setTgReceiptEnabled" aria-labelledby="tgReceiptEnabledLabel" checked><span></span></label>
                </div>

                <div class="stg-row">
                  <div class="stg-info-inline">
                    <b id="tgReceiptUploaderLabel">فرم آپلود فیش در صفحه تکمیل خرید</b>
                    <span class="rh-tip" tabindex="0" data-tip="گزینه پشتیبان برای فروشگاه‌هایی که درگاه «کارت‌به‌کارت رصدخانه» را فعال نکرده‌اند؛ با روشن کردن این گزینه، فرم آپلود فیش برای سفارش‌های در انتظار پرداخت (مثل انتقال بانکی پیش‌فرض ووکامرس) در صفحه تشکر نمایش داده می‌شود.">؟</span>
                  </div>
                  <label class="rh-switch"><input type="checkbox" id="setTgReceiptUploader" aria-labelledby="tgReceiptUploaderLabel"><span></span></label>
                </div>

                <div class="stg-row">
                  <label class="stg-lbl" for="setTgReceiptApproveStatus">وضعیت سفارش پس از تایید فیش</label>
                  <div class="select">
                    <select id="setTgReceiptApproveStatus">
                      <?php foreach ( wc_get_order_statuses() as $status => $label ) : ?>
                        <option value="<?php echo esc_attr( substr( $status, 3 ) ); ?>" <?php selected( 'wc-processing', $status ); ?>><?php echo esc_html( $label ); ?></option>
                      <?php endforeach; ?>
                    </select>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                  </div>
                </div>
              </div>
            </section>

            <!-- Compact Manual Dispatch & Test Card -->
            <section class="card stg-card">
              <div class="stg-card-head">
                <div class="stg-ic" data-tone="rose">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/></svg>
                </div>
                <h3>تست و ارسال دستی فوری</h3>
              </div>
              <div class="stg-body">
                <div class="stg-block" style="display:flex;flex-direction:column;gap:10px">
                  <div class="stg-inline-bar">
                    <select id="tgManualChannel" class="rh-ctl-input" style="flex:1;min-width:150px">
                      <option value="all">همه پیام‌رسان‌های فعال</option>
                      <option value="telegram">فقط تلگرام</option>
                      <option value="bale">فقط بله</option>
                      <option value="eitaa">فقط ایتا</option>
                      <option value="rubika">فقط روبیکا</option>
                    </select>
                    <button type="button" class="btn primary" id="tgSendSampleOrderBtn">ارسال آخرین سفارش</button>
                  </div>
                  <div class="stg-inline-bar">
                    <select id="tgManualReportPeriod" class="rh-ctl-input" style="flex:1;min-width:150px">
                      <option value="daily">گزارش امروز (روزانه)</option>
                      <option value="weekly">گزارش ۷ روز اخیر</option>
                      <option value="monthly">گزارش ۳۰ روز اخیر</option>
                    </select>
                    <button type="button" class="btn" id="tgSendReportNowBtn">ارسال فوری گزارش ↗</button>
                  </div>
                </div>
              </div>
            </section>
          </div>

          <!-- Column 2: Stock Radar & Scheduled Reports -->
          <div class="stg-bento-col">
            <section class="card stg-card">
              <div class="stg-card-head" style="justify-content:space-between">
                <div style="display:flex;align-items:center;gap:10px">
                  <div class="stg-ic" data-tone="amber">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                  </div>
                  <h3>رادار موجودی انبار</h3>
                </div>
                <label class="rh-switch"><input type="checkbox" id="setTgStockAlerts" checked><span></span></label>
              </div>

              <div class="stg-body">
                <div class="stg-row">
                  <div class="stg-info-inline">
                    <b>آستانه کمبود موجودی</b>
                    <span class="rh-tip" tabindex="0" data-tip="وقتی موجودی محصول ساده یا متغیر به کمتر از این تعداد برسد، هشدار کمبود ارسال می‌شود.">؟</span>
                  </div>
                  <div class="stg-ctl" style="min-width:95px">
                    <input type="number" id="setTgLowStockThreshold" class="rh-ctl-input num" min="1" max="999" value="5" style="text-align:center;font-weight:700">
                  </div>
                </div>

                <div class="stg-row">
                  <div class="stg-info-inline"><b>هشدار کمبود موجودی</b></div>
                  <label class="rh-switch"><input type="checkbox" id="setTgAlertLowStock" checked><span></span></label>
                </div>

                <div class="stg-row">
                  <div class="stg-info-inline"><b>هشدار اتمام موجودی (صفر)</b></div>
                  <label class="rh-switch"><input type="checkbox" id="setTgAlertOutOfStock" checked><span></span></label>
                </div>
              </div>
            </section>

            <section class="card stg-card" style="flex:1">
              <div class="stg-card-head">
                <div class="stg-ic" data-tone="indigo">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19V9M10 19V5M16 19v-6M22 19H2"/></svg>
                </div>
                <h3>گزارش‌های دوره‌ای فروش</h3>
              </div>

              <div class="stg-body">
                <div class="stg-row">
                  <div class="stg-info-inline"><b>گزارش روزانه</b></div>
                  <label class="rh-switch"><input type="checkbox" id="setTgRepDaily"><span></span></label>
                </div>

                <div class="stg-row">
                  <div class="stg-info-inline"><b>گزارش هفتگی (جمعه‌ها)</b></div>
                  <label class="rh-switch"><input type="checkbox" id="setTgRepWeekly"><span></span></label>
                </div>

                <div class="stg-row">
                  <div class="stg-info-inline"><b>گزارش ماهانه (پایان ماه شمسی)</b></div>
                  <label class="rh-switch"><input type="checkbox" id="setTgRepMonthly"><span></span></label>
                </div>

                <div class="stg-row">
                  <div class="stg-info-inline"><b>ساعت ارسال گزارش</b></div>
                  <div class="stg-ctl" style="min-width:130px">
                    <select id="setTgRepHour" class="rh-ctl-input num">
                      <?php for ( $h = 0; $h <= 23; $h++ ) : ?>
                        <option value="<?php echo (int) $h; ?>" <?php echo 22 === $h ? 'selected' : ''; ?>>ساعت <?php echo esc_html( sprintf( '%02d:00', $h ) ); ?></option>
                      <?php endfor; ?>
                    </select>
                  </div>
                </div>
              </div>
            </section>
          </div>
        </form>

        <!-- SMS Logs & Resend Card -->
        <section class="card stg-card sms-log-card" id="smsLogsCard" style="margin-top:16px">
          <div class="stg-card-head" style="justify-content:space-between;gap:12px">
            <div style="display:flex;align-items:center;gap:10px">
              <div class="stg-ic" data-tone="indigo">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
              </div>
              <div>
                <h3>گزارش و لاگ پیامک‌های ارسالی</h3>
                <p>پایش وضعیت ارسال پیامک‌ها، مشاهده دلیل خطا و ارسال مجدد تکی یا گروهی</p>
              </div>
            </div>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
              <span class="stg-acc-pill" id="smsLogsSummaryPill">۰ پیامک</span>
              <button type="button" class="btn" id="smsLogRefreshBtn">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 11-2.12-9.36L23 10"/></svg>
                <span>به‌روزرسانی</span>
              </button>
              <button type="button" class="btn primary" id="smsLogResendFailedBtn" hidden>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/></svg>
                <span>ارسال مجدد ناموفق‌ها</span>
              </button>
              <button type="button" class="btn" id="smsLogClearBtn">پاکسازی لاگ</button>
            </div>
          </div>

          <div class="sms-unconf-banner" id="smsNotConfiguredBanner" hidden>
            <div class="sms-unconf-txt">
              <strong>سرویس پیامک هنوز تنظیم نشده است.</strong>
              <span>برای ارسال خودکار و دستی پیامک‌ها (کد رهگیری، تایید/رد فیش و ارسال مجدد)، ابتدا سرویس پیامکی فروشگاه را تنظیم کنید.</span>
            </div>
            <button type="button" class="btn primary" data-go-sms-settings style="height:32px;padding:0 12px;font-size:12px">تنظیم سرویس پیامک ↗</button>
          </div>

          <div class="sms-log-toolbar">
            <div class="trk-prev-tabs sms-log-tabs" role="tablist" aria-label="فیلتر وضعیت پیامک">
              <button type="button" class="active" data-sms-status="all" role="tab" aria-selected="true">همه <span class="num" id="smsCntAll">(۰)</span></button>
              <button type="button" data-sms-status="failed" role="tab" aria-selected="false">ناموفق <span class="num" id="smsCntFailed">(۰)</span></button>
              <button type="button" data-sms-status="sent" role="tab" aria-selected="false">ارسال‌شده <span class="num" id="smsCntSent">(۰)</span></button>
            </div>

            <div class="sms-log-filters">
              <select id="smsLogEventFilter" class="rh-ctl-input" aria-label="نوع پیامک">
                <option value="all">همه رویدادها</option>
                <option value="tracking">کد رهگیری مرسوله</option>
                <option value="receipt_ok">تایید فیش واریزی</option>
                <option value="receipt_reject">رد فیش واریزی</option>
                <option value="test">پیامک آزمایشی</option>
              </select>
              <input type="search" id="smsLogSearch" class="rh-ctl-input" placeholder="جستجو شماره موبایل یا سفارش…">
            </div>
          </div>

          <div class="sms-log-table-wrap">
            <table class="sms-log-table">
              <thead>
                <tr>
                  <th>زمان</th>
                  <th>سفارش</th>
                  <th>گیرنده</th>
                  <th>رویداد و درگاه</th>
                  <th>متن پیام</th>
                  <th>وضعیت</th>
                  <th>عملیات</th>
                </tr>
              </thead>
              <tbody id="smsLogsBody">
                <tr><td colspan="7" class="sms-log-empty">در حال بارگذاری…</td></tr>
              </tbody>
            </table>
          </div>

          <div class="sms-log-foot" id="smsLogsPag"></div>
        </section>
      </section>

      <?php require RASADKHANEH_PATH . 'templates/print-studio.php'; ?>
      <?php require RASADKHANEH_PATH . 'templates/messages-studio.php'; ?>

      <!-- ==================== SETTINGS SECTION (CLEAN ACCORDION UX) ==================== -->
      <?php include RASADKHANEH_PATH . 'templates/logistics-center.php'; ?>
      <?php include RASADKHANEH_PATH . 'templates/warehouse-desk.php'; ?>

      <section id="section-activity-log" class="app-section" aria-label="گزارش فعالیت‌ها">
        <div class="pagehead">
          <div>
            <h1>گزارش فعالیت‌ها</h1>
            <p>ثبت لحظه‌ای تمامی تغییرات تیم روی سفارش‌ها، محصولات، مرسوله‌ها، تنظیمات و سطوح دسترسی</p>
          </div>
          <div class="acts">
            <button type="button" class="btn" id="actRefreshBtn">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 11a8 8 0 10-2.3 5.7M20 5v6h-6"/></svg>
              به‌روزرسانی
            </button>
            <button type="button" class="btn" id="actExportBtn">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12M8 11l4 4 4-4M4 20h16"/></svg>
              خروجی CSV
            </button>
            <button type="button" class="btn" id="actClearOldBtn" style="color:var(--danger)">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg>
              پاک‌سازی لاگ‌ها
            </button>
          </div>
        </div>

        <div class="act-kpis">
          <div class="act-kpi">
            <span>فعالیت‌های امروز</span>
            <b class="num" id="actStatToday">—</b>
          </div>
          <div class="act-kpi">
            <span>اعضای فعال امروز</span>
            <b class="num" id="actStatActors">—</b>
          </div>
          <div class="act-kpi is-warn">
            <span>عملیات حساس امروز</span>
            <b class="num" id="actStatSensitive">—</b>
          </div>
          <div class="act-kpi">
            <span>کل رکوردهای ثبت‌شده</span>
            <b class="num" id="actStatTotal">—</b>
          </div>
        </div>

        <div class="card act-card">
          <div class="act-toolbar">
            <div class="act-search-wrap">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/></svg>
              <input type="search" id="actSearchInput" class="rh-ctl-input" placeholder="جستجو در شرح، شماره سفارش، نام کاربر یا IP…" autocomplete="off">
            </div>
            <select id="actCategoryFilter" class="rh-ctl-input" aria-label="فیلتر بخش">
              <option value="all">همه بخش‌ها</option>
              <option value="orders">سفارش‌ها</option>
              <option value="shipments">مرسوله و چاپ</option>
              <option value="receipts">فیش واریزی</option>
              <option value="products">محصولات</option>
              <option value="customers">مشتریان</option>
              <option value="messages">پیام‌رسان و پیامک</option>
              <option value="print">استودیو چاپ</option>
              <option value="settings">تنظیمات</option>
              <option value="roles">سطوح دسترسی</option>
            </select>
            <select id="actUserFilter" class="rh-ctl-input" aria-label="فیلتر کاربر">
              <option value="0">همه کاربران</option>
            </select>
            <select id="actSeverityFilter" class="rh-ctl-input" aria-label="سطح اهمیت">
              <option value="all">همه سطوح</option>
              <option value="info">اطلاع‌رسانی</option>
              <option value="success">موفق / ثبت</option>
              <option value="warning">تغییر مهم</option>
              <option value="danger">حذف / حساس</option>
            </select>
            <select id="actDaysFilter" class="rh-ctl-input" aria-label="بازه زمانی">
              <option value="all">همه زمان‌ها</option>
              <option value="today">امروز</option>
              <option value="7">۷ روز اخیر</option>
              <option value="30">۳۰ روز اخیر</option>
              <option value="90">۹۰ روز اخیر</option>
            </select>
          </div>

          <div id="activityLogList" class="act-list">
            <div class="act-empty">در حال بارگذاری گزارش فعالیت‌ها…</div>
          </div>

          <div id="activityLogPager" class="act-pager" hidden>
            <span class="muted num" id="actPagerInfo"></span>
            <div class="act-pager-btns">
              <button type="button" class="btn" id="actPrevBtn">صفحه قبل</button>
              <button type="button" class="btn" id="actNextBtn">صفحه بعد</button>
            </div>
          </div>
        </div>
      </section>

      <section id="section-settings" class="app-section">
        <div class="pagehead">
          <div>
            <h1>تنظیمات</h1>
            <p>روی هر بخش کلیک کنید تا باز یا بسته شود؛ تنظیمات پرکاربرد دم دست و بخش‌های پیشرفته منظم در آکاردئون</p>
          </div>
          <div class="acts">
            <span id="rhSettingsMsg" class="muted"></span>
            <button type="button" id="rhOpenWizardBtn" class="btn"<?php echo $rh_hide( $rh_can( 'rh_manage_settings' ) ); ?>><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg> ویزارد راه‌اندازی سریع</button>
            <button type="button" id="stgToggleAllBtn" class="btn">باز کردن همه</button>
            <button type="submit" form="rhSettingsForm" class="btn primary">ذخیره تنظیمات</button>
          </div>
        </div>

        <form id="rhSettingsForm" class="stg-stack">
          <!-- 1. Workspace & Orders Table (Open by default) -->
          <section class="card stg-card stg-acc is-open is-settled" data-stg-acc="workspace">
            <div class="stg-acc-trigger" data-stg-acc-toggle role="button" tabindex="0" aria-expanded="true">
              <div class="stg-acc-title">
                <div class="stg-ic" data-tone="rose">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M9 10v10"/></svg>
                </div>
                <div class="stg-acc-meta">
                  <h3>میز کار و جدول سفارش‌ها</h3>
                  <p>تعداد ردیف در هر صفحه، نحوه باز شدن سفارش‌ها و جایگزینی منوی ووکامرس</p>
                </div>
              </div>
              <div class="stg-acc-right">
                <span class="stg-acc-pill" id="stgPillWorkspace">۲۰ سفارش</span>
                <span class="stg-acc-chev" aria-hidden="true">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                </span>
              </div>
            </div>

            <div class="stg-acc-panel">
              <div class="stg-acc-inner">
                <div class="stg-body">
                  <div class="stg-grid-2">
                    <div class="stg-field">
                      <label class="stg-lbl-tip" for="setPerPage">
                        <span>تعداد سفارش در هر صفحه</span>
                      </label>
                      <select id="setPerPage" class="rh-ctl-input">
                        <option value="8">۸ سفارش</option>
                        <option value="12">۱۲ سفارش</option>
                        <option value="20">۲۰ سفارش</option>
                        <option value="50">۵۰ سفارش</option>
                      </select>
                    </div>
                    <div class="stg-field">
                      <label class="stg-lbl-tip" for="setOrderClickMode">
                        <span>رفتار کلیک روی هر سفارش</span>
                      </label>
                      <select id="setOrderClickMode" class="rh-ctl-input">
                        <option value="drawer">منوی کناری (خلاصه سریع)</option>
                        <option value="page">صفحه اختصاصی سفارش</option>
                      </select>
                    </div>
                  </div>

                  <div class="stg-row">
                    <div class="stg-info-inline">
                      <b>تراکم فشرده جدول به‌صورت پیش‌فرض</b>
                    </div>
                    <label class="rh-switch"><input type="checkbox" id="setCompact"><span></span></label>
                  </div>

                  <div class="stg-row">
                    <div class="stg-info-inline">
                      <b>جایگزینی خودکار صفحه سفارشات ووکامرس</b>
                      <span class="rh-tip" tabindex="0" data-tip="لینک‌های صفحه سفارش‌های پیش‌فرض ووکامرس را به‌صورت خودکار به محیط رصدخانه هدایت می‌کند.">؟</span>
                    </div>
                    <label class="rh-switch"><input type="checkbox" id="setReplaceWcMenu" checked><span></span></label>
                  </div>
                </div>
              </div>
            </div>
          </section>

          <!-- 2. Live Sync & Sound Alert -->
          <section class="card stg-card stg-acc" data-stg-acc="live">
            <div class="stg-acc-trigger" data-stg-acc-toggle role="button" tabindex="0" aria-expanded="false">
              <div class="stg-acc-title">
                <div class="stg-ic" data-tone="amber">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 00-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
                </div>
                <div class="stg-acc-meta">
                  <h3>پایش زنده و اعلان صوتی</h3>
                  <p>به‌روزرسانی خودکار لیست سفارش‌ها هر ۶۰ ثانیه و پخش زنگ هنگام سفارش جدید</p>
                </div>
              </div>
              <div class="stg-acc-right">
                <span class="stg-acc-pill" id="stgPillLive">زنگ فعال</span>
                <span class="stg-acc-chev" aria-hidden="true">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                </span>
              </div>
            </div>

            <div class="stg-acc-panel">
              <div class="stg-acc-inner">
                <div class="stg-body">
                  <div class="stg-row">
                    <div class="stg-info-inline">
                      <b>به‌روزرسانی خودکار لیست (هر ۶۰ ثانیه)</b>
                    </div>
                    <label class="rh-switch"><input type="checkbox" id="setAutoRefresh"><span></span></label>
                  </div>

                  <div class="stg-row">
                    <div class="stg-info-inline">
                      <b>زنگ اعلان سفارش تازه و چشمک تب مرورگر</b>
                      <span class="rh-tip" tabindex="0" data-tip="هنگام دریافت سفارش جدید در حالت به‌روزرسانی خودکار، صدای ملایم پخش می‌شود.">؟</span>
                    </div>
                    <div class="stg-ctl-inline">
                      <button type="button" class="btn" id="testSoundBtn" style="height:28px;padding:0 10px;font-size:11.5px">تست صدا ♪</button>
                      <label class="rh-switch"><input type="checkbox" id="setSoundAlert" checked><span></span></label>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </section>

          <!-- 3. Sender Info for Print -->
          <section class="card stg-card stg-acc" data-stg-acc="sender">
            <div class="stg-acc-trigger" data-stg-acc-toggle role="button" tabindex="0" aria-expanded="false">
              <div class="stg-acc-title">
                <div class="stg-ic" data-tone="emerald">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 9h6M7 13h10"/></svg>
                </div>
                <div class="stg-acc-meta">
                  <h3>مشخصات فرستنده در چاپ</h3>
                  <p>شماره تماس و نشانی فروشگاه روی فاکتور و برچسب پستی</p>
                </div>
              </div>
              <div class="stg-acc-right">
                <span class="stg-acc-pill" id="stgPillSender">از ووکامرس</span>
                <button type="button" class="btn stg-acc-quick" data-go-section="print-studio">استودیو چاپ ↗</button>
                <span class="stg-acc-chev" aria-hidden="true">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                </span>
              </div>
            </div>

            <div class="stg-acc-panel">
              <div class="stg-acc-inner">
                <div class="stg-body">
                  <div class="stg-grid-2">
                    <div class="stg-field">
                      <label class="stg-lbl-tip" for="setSenderPhone">
                        <span>شماره تماس فروشگاه</span>
                      </label>
                      <input type="text" id="setSenderPhone" class="rh-ctl-input num" dir="ltr" style="text-align:right" placeholder="مثلاً ۰۲۱۸۸۰۰۰۰۰۰">
                    </div>
                    <div class="stg-field">
                      <label class="stg-lbl-tip" for="setSenderAddress">
                        <span>نشانی فرستنده</span>
                      </label>
                      <input type="text" id="setSenderAddress" class="rh-ctl-input" placeholder="خالی = خواندن از ووکامرس">
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </section>

          <!-- 4. Quick Note Templates -->
          <section class="card stg-card stg-acc" data-stg-acc="notes">
            <div class="stg-acc-trigger" data-stg-acc-toggle role="button" tabindex="0" aria-expanded="false">
              <div class="stg-acc-title">
                <div class="stg-ic" data-tone="indigo">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
                </div>
                <div class="stg-acc-meta">
                  <h3>الگوهای یادداشت سریع</h3>
                  <p>جملات پرتکرار برای درج یک‌کلیکی در یادداشت سفارش‌ها (هر سطر یک الگو)</p>
                </div>
              </div>
              <div class="stg-acc-right">
                <span class="stg-acc-pill" id="stgPillNotes">الگوهای آماده</span>
                <span class="stg-acc-chev" aria-hidden="true">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                </span>
              </div>
            </div>

            <div class="stg-acc-panel">
              <div class="stg-acc-inner">
                <div class="stg-body">
                  <div class="stg-block" style="border-bottom:0">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px">
                      <label class="stg-lbl" for="setQuickNotes" style="margin:0">فهرست الگوهای آماده (هر خط یک یادداشت)</label>
                      <button type="button" class="btn" id="resetQuickNotesBtn" style="height:28px;padding:0 10px;font-size:11.5px">بازگردانی پیش‌فرض</button>
                    </div>
                    <textarea id="setQuickNotes" class="rh-ctl-input stg-textarea" rows="4" placeholder="هر الگوی آماده را در یک خط جداگانه بنویسید…"></textarea>
                  </div>
                </div>
              </div>
            </div>
          </section>

          <!-- 5. Universal SMS Gateway Settings (Moved from Messengers to Settings) -->
          <section class="card stg-card stg-acc" data-stg-acc="sms" id="stgSmsAccordion">
            <div class="stg-acc-trigger" data-stg-acc-toggle role="button" tabindex="0" aria-expanded="false">
              <div class="stg-acc-title">
                <div class="stg-ic" data-tone="indigo">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H8l-5 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2zM8 8h8m-8 4h5"/></svg>
                </div>
                <div class="stg-acc-meta">
                  <h3>سرویس پیامک همگانی (کد رهگیری و فیش)</h3>
                  <p>تنظیم درگاه پیامک یکپارچه فروشگاه؛ تمام پیامک‌های خودکار، آزمایشی و ارسال مجدد از این سرویس استفاده می‌کنند</p>
                </div>
              </div>
              <div class="stg-acc-right">
                <span class="stg-acc-pill is-off" id="stgPillSms">غیرفعال</span>
                <span class="stg-acc-chev" aria-hidden="true">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                </span>
              </div>
            </div>

            <div class="stg-acc-panel">
              <div class="stg-acc-inner">
                <div class="stg-body">
                  <div class="stg-row">
                    <label class="stg-lbl" for="setSmsDriver" style="margin:0">سرویس پیامک</label>
                    <div class="select" style="min-width:220px">
                      <select id="setSmsDriver">
                        <option value="none">غیرفعال</option>
                        <option value="pwoosms">پیامک ووکامرس فارسی</option>
                        <option value="ippanel">IPPanel</option>
                        <option value="kavenegar">کاوه‌نگار</option>
                        <option value="melipayamak">ملی‌پیامک</option>
                        <option value="webhook">وب‌هوک HTTPS</option>
                      </select>
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                    </div>
                  </div>
                  <div class="stg-grid-2" id="smsProviderFields" hidden>
                    <?php
                    $sms_fields = array(
                      'sms_api_key'                => array( 'setSmsApiKey', 'کلید API', 'password', 'ippanel kavenegar webhook' ),
                      'sms_username'               => array( 'setSmsUsername', 'نام کاربری', 'text', 'melipayamak' ),
                      'sms_password'               => array( 'setSmsPassword', 'رمز عبور', 'password', 'melipayamak' ),
                      'sms_webhook_url'            => array( 'setSmsWebhookUrl', 'نشانی وب‌هوک HTTPS', 'url', 'webhook' ),
                      'sms_sender'                 => array( 'setSmsSender', 'خط فرستنده', 'text', 'ippanel kavenegar melipayamak webhook' ),
                      'sms_pattern_tracking'       => array( 'setSmsPatternTracking', 'الگوی کد رهگیری', 'text', 'ippanel kavenegar melipayamak webhook' ),
                      'sms_pattern_receipt_ok'     => array( 'setSmsPatternReceiptOk', 'الگوی تایید فیش', 'text', 'ippanel kavenegar melipayamak webhook' ),
                      'sms_pattern_receipt_reject' => array( 'setSmsPatternReceiptReject', 'الگوی رد فیش', 'text', 'ippanel kavenegar melipayamak webhook' ),
                    );
                    foreach ( $sms_fields as $key => list( $id, $label, $type, $drivers ) ) :
                      ?>
                      <label data-sms-drivers="<?php echo esc_attr( $drivers ); ?>" hidden>
                        <span class="stg-lbl"><?php echo esc_html( $label ); ?></span>
                        <input class="rh-ctl-input" dir="ltr" id="<?php echo esc_attr( $id ); ?>" type="<?php echo esc_attr( $type ); ?>" data-sms-key="<?php echo esc_attr( $key ); ?>"
                          <?php if ( in_array( $key, Rasadkhaneh_Admin::SMS_SECRETS, true ) ) : ?> data-sms-secret autocomplete="new-password" placeholder="خالی = حفظ مقدار همین سرویس"<?php endif; ?> disabled>
                      </label>
                    <?php endforeach; ?>
                  </div>
                  <div class="stg-block" id="smsTestTools" hidden>
                    <label class="stg-lbl" for="testSmsPhone">شماره گیرنده آزمایشی</label>
                    <div class="stg-inline-bar">
                      <input type="tel" id="testSmsPhone" class="rh-ctl-input num" dir="ltr" placeholder="09123456789">
                      <button type="button" class="btn" id="testSmsBtn">ارسال پیامک آزمایشی</button>
                    </div>
                    <small class="stg-hint">ابتدا «ذخیره تنظیمات» بالای صفحه را بزنید. پیامک آزمایشی با تنظیمات ذخیره‌شده ارسال می‌شود.</small>
                  </div>
                </div>
              </div>
            </div>
          </section>
        </form>

        <!-- 5. Dedicated Card-to-Card Payment Gateway & Receipt Upload Settings (Collapsed by default) -->
        <form id="rhC2cSettingsForm" class="stg-stack" style="margin-top:12px">
          <section class="card stg-card stg-acc" data-stg-acc="c2c">
            <div class="stg-acc-trigger" data-stg-acc-toggle role="button" tabindex="0" aria-expanded="false">
              <div class="stg-acc-title">
                <div class="stg-ic" data-tone="emerald">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M6 15h4"/></svg>
                </div>
                <div class="stg-acc-meta">
                  <h3>درگاه پرداخت کارت‌به‌کارت و آپلود فیش واریزی</h3>
                  <p>مدیریت شماره کارت‌ها، فرم آپلود فیش مشتری، ظاهر صفحه تکمیل خرید و اتصال به ووکامرس</p>
                </div>
              </div>
              <div class="stg-acc-right">
                <span class="stg-acc-pill" id="c2cStatusPill">در حال بررسی…</span>
                <span class="stg-acc-chev" aria-hidden="true">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                </span>
              </div>
            </div>

            <div class="stg-acc-panel">
              <div class="stg-acc-inner">
                <div class="stg-body">
                  <!-- Sub-group 1: Core & Bank Cards -->
                  <div class="stg-sub-label">عمومی و کارت‌های بانکی</div>

                  <div class="stg-row">
                    <div class="stg-info-inline">
                      <b>فعال‌سازی درگاه پرداخت کارت‌به‌کارت رصدخانه</b>
                      <span class="rh-tip" tabindex="0" data-tip="به‌صورت خودکار درگاه «پرداخت کارت‌به‌کارت» را در صفحه تسویه‌حساب ووکامرس (کلاسیک و بلوکی) فعال می‌کند.">؟</span>
                    </div>
                    <label class="rh-switch"><input type="checkbox" id="c2cEnabled"><span></span></label>
                  </div>

                  <div class="stg-grid-2">
                    <div class="stg-field">
                      <label class="stg-lbl" for="c2cTitle">عنوان درگاه در تسویه‌حساب</label>
                      <input type="text" id="c2cTitle" class="rh-ctl-input" placeholder="پرداخت کارت‌به‌کارت">
                    </div>
                    <div class="stg-field">
                      <label class="stg-lbl" for="c2cDeadline">مهلت نمایشی ارسال فیش</label>
                      <select id="c2cDeadline" class="rh-ctl-input">
                        <option value="0">بدون محدودیت</option>
                        <option value="2">۲ ساعت</option>
                        <option value="6">۶ ساعت</option>
                        <option value="12">۱۲ ساعت</option>
                        <option value="24">۲۴ ساعت (پیشنهادی)</option>
                        <option value="48">۴۸ ساعت</option>
                        <option value="72">۷۲ ساعت</option>
                      </select>
                    </div>
                  </div>

                  <div class="stg-grid-2">
                    <div class="stg-field">
                      <label class="stg-lbl" for="c2cDesc">توضیح کوتاه در صفحه تسویه‌حساب</label>
                      <textarea id="c2cDesc" class="rh-ctl-input" rows="2" placeholder="مبلغ سفارش را به یکی از کارت‌های زیر واریز کرده و تصویر فیش را بارگذاری کنید."></textarea>
                    </div>
                    <div class="stg-field">
                      <label class="stg-lbl" for="c2cInstructions">راهنمای نمایش‌داده‌شده در ویجت آپلود فیش</label>
                      <textarea id="c2cInstructions" class="rh-ctl-input" rows="2" placeholder="پس از واریز وجه، تصویر فیش را در کادر زیر بارگذاری کنید…"></textarea>
                    </div>
                  </div>

                  <div class="stg-block">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:10px">
                      <b style="font-size:13px">کارت‌های بانکی فروشگاه (حداکثر ۶ کارت)</b>
                      <button type="button" class="btn" id="c2cAddCardBtn" style="height:30px;padding:0 12px;font-size:12px">+ افزودن کارت بانکی</button>
                    </div>
                    <div id="c2cCardsList" class="rh-c2c-admin-cards"></div>
                  </div>

                  <!-- Sub-group 2: Visibility & Form Fields -->
                  <div class="stg-sub-label">محل نمایش و فیلدهای فرم آپلود</div>

                  <div class="stg-grid-2 stg-grid-switches">
                    <div>
                      <div class="stg-row">
                        <div class="stg-info-inline"><b>نمایش فیلد کد پیگیری بانکی و ۴ رقم آخر کارت</b></div>
                        <label class="rh-switch"><input type="checkbox" id="c2cShowRef" checked><span></span></label>
                      </div>
                      <div class="stg-row">
                        <div class="stg-info-inline"><b>الزامی کردن کد پیگیری بانکی هنگام ارسال فیش</b></div>
                        <label class="rh-switch"><input type="checkbox" id="c2cRequireRef"><span></span></label>
                      </div>
                      <div class="stg-row">
                        <div class="stg-info-inline"><b>فعال‌سازی فرم جدید برای درگاه انتقال بانکی (BACS)</b></div>
                        <label class="rh-switch"><input type="checkbox" id="c2cShowBacs" checked><span></span></label>
                      </div>
                    </div>
                    <div>
                      <div class="stg-row">
                        <div class="stg-info-inline"><b>نمایش در صفحه تکمیل خرید (Thank You)</b></div>
                        <label class="rh-switch"><input type="checkbox" id="c2cShowThankyou" checked><span></span></label>
                      </div>
                      <div class="stg-row">
                        <div class="stg-info-inline"><b>نمایش در صفحه پیگیری سفارش رصدخانه</b></div>
                        <label class="rh-switch"><input type="checkbox" id="c2cShowTracking" checked><span></span></label>
                      </div>
                      <div class="stg-row">
                        <div class="stg-info-inline"><b>نمایش در حساب کاربری مشتری (مشاهده سفارش)</b></div>
                        <label class="rh-switch"><input type="checkbox" id="c2cShowMyaccount" checked><span></span></label>
                      </div>
                    </div>
                  </div>

                  <!-- Sub-group 3: Nested Mini-Accordion for Thank You Page & Color Customization -->
                  <div class="stg-sub-acc stg-acc" data-stg-acc="c2c-custom" data-stg-nested="1">
                    <div class="stg-acc-trigger stg-sub-trigger" data-stg-acc-toggle role="button" tabindex="0" aria-expanded="false">
                      <div class="stg-acc-title">
                        <div class="stg-acc-meta">
                          <h4>شخصی‌سازی ظاهر و صفحه تکمیل خرید</h4>
                          <p>مخفی کردن مشخصات سفارش پیش از آپلود فیش، تیترها، متن در دست بررسی و رنگ ویجت</p>
                        </div>
                      </div>
                      <div class="stg-acc-right">
                        <span class="stg-acc-chev" aria-hidden="true">
                          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                        </span>
                      </div>
                    </div>

                    <div class="stg-acc-panel">
                      <div class="stg-acc-inner">
                        <div class="stg-block" style="border-bottom:0">
                          <div class="stg-row" style="padding:0 0 12px;margin-bottom:12px">
                            <div class="stg-info-inline">
                              <b>مخفی کردن مشخصات سفارش تا قبل از ارسال موفق فیش</b>
                              <span class="rh-tip" tabindex="0" data-tip="در صفحه تکمیل خرید، ابتدا فقط باکس کارت‌به‌کارت و آپلود فیش نمایش داده می‌شود و پس از ارسال موفق فیش، مشخصات سفارش زیر پیام «در دست بررسی» نمایان می‌شود.">؟</span>
                            </div>
                            <label class="rh-switch"><input type="checkbox" id="c2cHideDetails" checked><span></span></label>
                          </div>

                          <div class="stg-grid-2" style="padding:0 0 12px;border-bottom:0">
                            <div class="stg-field">
                              <label class="stg-lbl" for="c2cAwaitingTitle">تیتر صفحه پیش از ارسال فیش (جایگزین «سفارش دریافت شد»)</label>
                              <input type="text" id="c2cAwaitingTitle" class="rh-ctl-input" placeholder="تکمیل پرداخت کارت‌به‌کارت">
                            </div>
                            <div class="stg-field">
                              <label class="stg-lbl" for="c2cPendingTitle">تیتر صفحه و باکس پس از ارسال موفق فیش</label>
                              <input type="text" id="c2cPendingTitle" class="rh-ctl-input" placeholder="رسید شما ثبت شد و در دست بررسی است">
                            </div>
                          </div>

                          <div class="stg-grid-2" style="padding:0;border-bottom:0">
                            <div class="stg-field">
                              <label class="stg-lbl" for="c2cPendingMsg">متن توضیحی وضعیت «در دست بررسی»</label>
                              <textarea id="c2cPendingMsg" class="rh-ctl-input" rows="2" placeholder="سفارش شما هنوز نهایی نشده است. پس از بررسی و تأیید واریز توسط فروشگاه، وضعیت سفارش به‌روزرسانی خواهد شد."></textarea>
                            </div>
                            <div class="stg-field">
                              <label class="stg-lbl" for="c2cAccentColor">رنگ اصلی ویجت و دکمه‌ها (خالی = ارث‌بری خودکار از قالب سایت)</label>
                              <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                                <input type="color" id="c2cAccentPicker" value="#ea580c" style="width:42px;height:36px;padding:2px;border-radius:8px;border:1px solid var(--line);background:transparent;cursor:pointer">
                                <input type="text" id="c2cAccentColor" class="rh-ctl-input" dir="ltr" placeholder="خودکار از قالب" style="flex:1;min-width:120px">
                                <button type="button" class="btn" id="c2cAccentResetBtn" style="height:34px;padding:0 10px;font-size:11.5px">خودکار (رنگ قالب)</button>
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Dedicated C2C Footer inside expanded panel -->
                <div class="stg-acc-foot">
                  <a class="btn" id="c2cWcLink" href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout&section=rasadkhaneh_c2c' ) ); ?>" style="height:34px;padding:0 12px;font-size:12px">تنظیمات ووکامرس ↗</a>
                  <div style="display:flex;align-items:center;gap:10px">
                    <span id="c2cSaveMsg" class="muted" style="font-size:12px"></span>
                    <button type="submit" class="btn primary" id="c2cSaveBtn">ذخیره تنظیمات کارت‌به‌کارت</button>
                  </div>
                </div>
              </div>
            </div>
          </section>
        </form>

        <!-- Accordion: User Roles & Permissions -->
        <section class="card stg-card stg-acc" data-stg-acc="roles" id="stgRolesAccordion" style="margin-top:14px">
          <div class="stg-acc-trigger" data-stg-acc-toggle role="button" tabindex="0" aria-expanded="false">
            <div class="stg-acc-title">
              <div class="stg-ic" data-tone="indigo">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
              </div>
              <div class="stg-acc-meta">
                <h3>نقش‌های کاربری و سطوح دسترسی</h3>
                <p>تعریف نقش‌های تیمی در وردپرس (انباردار، اپراتور، حسابدار)، تنظیم مجوز هر بخش و انتساب به کاربران</p>
              </div>
            </div>
            <div class="stg-acc-right">
              <span class="stg-acc-pill" id="stgPillRoles">مدیریت تیم</span>
              <span class="stg-acc-chev" aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
              </span>
            </div>
          </div>

          <div class="stg-acc-panel">
            <div class="stg-acc-inner">
              <div class="rh-roles-body">
                <div class="rh-roles-topbar">
                  <div class="rh-roles-sec-head">
                    <b>ماتریس نقش‌ها و مجوزها</b>
                    <span>هر نقش جدید به‌طور خودکار در وردپرس هم ثبت می‌شود</span>
                  </div>
                  <form id="rhNewRoleForm" class="rh-new-role-form">
                    <input type="text" id="rhNewRoleName" class="rh-ctl-input" placeholder="نام نقش جدید (مثلاً: پشتیبان شب)" maxlength="60" required>
                    <button type="submit" class="btn primary" id="rhNewRoleBtn">+ ساخت نقش</button>
                  </form>
                </div>

                <div id="rhRolesMatrixWrap" class="muted" style="font-size:12.5px;padding:8px 0">در حال بارگذاری نقش‌ها…</div>

                <div class="rh-roles-users-sec">
                  <div class="rh-roles-topbar">
                    <div class="rh-roles-sec-head">
                      <div class="rh-roles-title-row">
                        <b>اعضای تیم و انتساب نقش</b>
                        <span class="rh-team-count-pill" id="rhTeamCountPill">…</span>
                      </div>
                      <span>اعضای دارای نقش غیراز «مشتری» به‌صورت خودکار اینجا لیست می‌شوند؛ برای افزودن عضو جدید از کادر جستجو استفاده کنید</span>
                    </div>
                    <div class="rh-role-tools">
                      <div class="rh-role-search-box">
                        <svg class="rh-role-search-ic" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/></svg>
                        <input type="search" id="rhRoleUserSearch" class="rh-ctl-input" placeholder="جستجو و افزودن کاربر (نام، موبایل، ایمیل…)" autocomplete="off">
                        <button type="button" id="rhRoleUserSearchClear" class="rh-role-search-clear" title="پاک کردن جستجو" aria-label="پاک کردن جستجو" hidden>×</button>
                      </div>
                      <a class="btn" href="<?php echo esc_url( admin_url( 'users.php' ) ); ?>" target="_blank" rel="noopener" style="height:36px;padding:0 12px;font-size:12px">کاربران وردپرس ↗</a>
                    </div>
                  </div>

                  <div id="rhRoleSearchPanel" class="rh-role-search-panel" hidden>
                    <div class="rh-role-search-head">
                      <b id="rhRoleSearchTitle">نتایج جستجو</b>
                      <button type="button" class="copy-btn" id="rhRoleSearchCloseBtn">بستن نتایج</button>
                    </div>
                    <div id="rhRoleSearchResults" class="rh-roles-users"></div>
                  </div>

                  <div id="rhRoleFilterChips" class="rh-role-filter-chips"></div>

                  <div id="rhRoleUsersWrap" class="rh-roles-users">
                    <div class="rh-role-empty">در حال بارگذاری اعضای تیم…</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>
      </section>

      </div>
    </main>
  </div>
</div>

<!-- ==================== FLOATING PORTALS, MODALS & DRAWERS ==================== -->


<!-- Bulk Chunked Progress Modal -->
<div class="scrim" id="bulkProgScrim"></div>
<div class="modal bulk-prog-modal" id="bulkProgressModal" role="dialog" aria-modal="true" aria-labelledby="bulkProgTitle" hidden>
  <div class="bulk-prog-head">
    <div style="display:flex;align-items:center;gap:10px">
      <span class="rh-spin" id="bulkProgSpin"></span>
      <h3 id="bulkProgTitle" style="margin:0;font-size:15px;font-weight:800">در حال پردازش سفارش‌ها…</h3>
    </div>
    <span class="bulk-prog-pct num" id="bulkProgPct">۰٪</span>
  </div>
  <div class="bulk-prog-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" id="bulkProgTrack">
    <div class="bulk-prog-fill" id="bulkProgFill" style="width:0%"></div>
  </div>
  <div class="bulk-prog-meta">
    <span class="num" id="bulkProgCount">۰ از ۰ سفارش پردازش شد</span>
    <span class="muted num" id="bulkProgSub"></span>
  </div>
  <div class="bulk-prog-foot">
    <button type="button" class="btn" id="bulkProgCancelBtn">توقف عملیات</button>
  </div>
</div>

<!-- Bulk Action Bar -->
<div class="bulk" id="bulk" role="status">
  <span class="sel num" id="bulkCount">۰ سفارش</span>
  <button type="button" class="bulk-match-btn" id="bulkSelectAllMatching" hidden></button>
  <span class="sep"></span>
  <div class="bulk-normal-acts" id="bulkNormalActs">
    <button type="button" data-bulk="status">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><path d="M20 6L9 17l-5-5"/></svg>
      تغییر وضعیت
    </button>
    <button type="button" data-bulk="print">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2"/><rect x="7" y="14" width="10" height="7" rx="1"/></svg>
      چاپ فاکتور
    </button>
    <button type="button" data-bulk="thermal">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 3v18l2.5-1.5L10 21l2-1.5L14 21l2.5-1.5L19 21V3l-2.5 1.5L14 3l-2 1.5L10 3 7.5 4.5 5 3z"/><path d="M9 8h6M9 12h6M9 16h4"/></svg>
      فیش حرارتی
    </button>
    <button type="button" data-bulk="label">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 9h6M7 13h10"/></svg>
      برچسب پستی
    </button>
    <button type="button" data-bulk="export">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12M8 11l4 4 4-4M4 20h16"/></svg>
      خروجی CSV
    </button>
    <button type="button" data-bulk="delete" style="color:#ffb3c0">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg>
      زباله‌دان
    </button>
  </div>
  <div class="bulk-trash-acts" id="bulkTrashActs" hidden>
    <button type="button" data-bulk="restore" style="color:#7ef0b5">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 109-9 9.75 9.75 0 00-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
      بازیابی سفارش‌ها
    </button>
    <button type="button" data-bulk="force-delete" style="color:#ffb3c0">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg>
      حذف دائمی
    </button>
  </div>
  <button type="button" class="close" data-bulk="clear" aria-label="لغو انتخاب">
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
  </button>
</div>

<!-- Inline Status Change Popover -->
<div class="floating-pop" id="inlineStatusMenu" role="menu" hidden></div>

<!-- Items Preview Floating Tooltip -->
<div class="floating-pop items-preview-pop" id="itemsPreviewPop" hidden></div>

<!-- Jalali Calendar Date Picker Popover -->
<div class="floating-pop jalali-pop" id="jalaliPickerPop" hidden></div>

<!-- Custom Order Statuses Modal -->
<div class="scrim" id="rhStatusModalScrim"></div>
<div class="rh-modal rh-modal-lg" id="rhStatusModal" role="dialog" aria-modal="true" aria-labelledby="rhStatusModalTitle" hidden>
  <div class="rh-modal-head">
    <h3 id="rhStatusModalTitle">مدیریت وضعیت‌های سفارشی سفارشات</h3>
    <button type="button" class="circle" data-close-status-modal aria-label="بستن" style="width:30px;height:30px">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
    </button>
  </div>
  <div class="rh-modal-body">
    <div class="cs-grid">
      <div>
        <div class="cs-pane-title">
          <span>وضعیت‌های سفارشی ثبت‌شده</span>
        </div>
        <div class="cs-list" id="csList"></div>
      </div>
      <div id="csFormWrap">
        <div class="cs-pane-title">
          <span id="csFormTitle">افزودن وضعیت سفارشی جدید</span>
        </div>
        <form class="cs-form" id="csForm">
          <div class="cs-field">
            <label for="csLabelInput">عنوان فارسی وضعیت</label>
            <input type="text" id="csLabelInput" placeholder="مثلاً: در حال بسته‌بندی" maxlength="40" required>
          </div>
          <div class="cs-field">
            <label for="csSlugInput">شناسه انگلیسی (Slug)</label>
            <input type="text" id="csSlugInput" dir="ltr" placeholder="packing" maxlength="17" required>
            <span class="cs-hint">فقط حروف کوچک انگلیسی، عدد و خط تیره (حداکثر ۱۷ کاراکتر؛ با پیشوند wc- ذخیره می‌شود).</span>
          </div>
          <div class="cs-field">
            <label>رنگ برچسب و ستون کانبان</label>
            <div class="cs-colors">
              <button type="button" class="cs-cbtn active" data-cs-color="#8b5cf6" style="background:#8b5cf6" aria-label="بنفش"></button>
              <button type="button" class="cs-cbtn" data-cs-color="#ec4899" style="background:#ec4899" aria-label="صورتی"></button>
              <button type="button" class="cs-cbtn" data-cs-color="#e01b48" style="background:#e01b48" aria-label="قرمز"></button>
              <button type="button" class="cs-cbtn" data-cs-color="#f59e0b" style="background:#f59e0b" aria-label="نارنجی"></button>
              <button type="button" class="cs-cbtn" data-cs-color="#10b981" style="background:#10b981" aria-label="سبز"></button>
              <button type="button" class="cs-cbtn" data-cs-color="#06b6d4" style="background:#06b6d4" aria-label="فیروزه‌ای"></button>
              <button type="button" class="cs-cbtn" data-cs-color="#3b82f6" style="background:#3b82f6" aria-label="آبی"></button>
              <button type="button" class="cs-cbtn" data-cs-color="#6366f1" style="background:#6366f1" aria-label="نیلی"></button>
              <input type="color" class="cs-color-pick" id="csColorInput" value="#8b5cf6" title="انتخاب رنگ دلخواه">
            </div>
          </div>
          <div class="cs-preview-row">
            <span>پیش‌نمایش برچسب:</span>
            <span class="badge" id="csPreviewBadge">پیش‌نمایش وضعیت</span>
          </div>
          <label class="note-type-lbl" style="font-size:12px">
            <input type="checkbox" id="csPaidInput" checked>
            جزو سفارش‌های پرداخت‌شده و آمار فروش محسوب شود
          </label>
          <div style="display:flex;align-items:center;gap:8px;justify-content:flex-end">
            <button type="button" class="btn" id="csCancelEditBtn" hidden>انصراف از ویرایش</button>
            <button type="submit" class="btn primary" id="csSaveBtn">ایجاد وضعیت</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- Bulk Status Modal -->
<div class="scrim" id="bulkModalScrim"></div>
<div class="rh-modal" id="bulkStatusModal" role="dialog" aria-modal="true" aria-labelledby="bulkModalTitle" hidden>
  <div class="rh-modal-head">
    <h3 id="bulkModalTitle">تغییر گروهی وضعیت سفارش‌ها</h3>
    <button type="button" class="circle" data-close-bulk-modal aria-label="بستن" style="width:30px;height:30px">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
    </button>
  </div>
  <div class="rh-modal-body">
    <p class="muted" id="bulkModalDesc" style="margin:0 0 10px">وضعیت جدید را برای سفارش‌های انتخاب‌شده مشخص کنید:</p>
    <div class="select">
      <select id="bulkStatusSelect" aria-label="وضعیت جدید"></select>
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
    </div>
  </div>
  <div class="rh-modal-foot">
    <button type="button" class="btn" data-close-bulk-modal>انصراف</button>
    <button type="button" class="btn primary" id="confirmBulkStatusBtn">اعمال تغییر وضعیت</button>
  </div>
</div>

<!-- Configurable CSV & Postal Export Modal -->
<div class="scrim" id="exportModalScrim"></div>
<div class="rh-modal rh-modal-lg" id="exportModal" role="dialog" aria-modal="true" aria-labelledby="exportModalTitle" hidden>
  <div class="rh-modal-head">
    <h3 id="exportModalTitle">خروجی اکسل / CSV سفارش‌ها</h3>
    <button type="button" class="circle" data-close-export-modal aria-label="بستن" style="width:30px;height:30px">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
    </button>
  </div>
  <div class="rh-modal-body">
    <p class="muted" id="exportScopeDesc" style="margin:0 0 12px">خروجی بر اساس فیلترهای فعلی آماده می‌شود.</p>
    <div class="export-mode-cards">
      <label class="exp-card active" id="expCardStandard">
        <input type="radio" name="rhExportFormat" value="standard" checked>
        <div>
          <b>خروجی استاندارد و قابل تنظیم</b>
          <span>مناسب حسابداری، گزارش‌گیری اکسل و بایگانی با ستون‌های دلخواه</span>
        </div>
      </label>
      <label class="exp-card" id="expCardPostal">
        <input type="radio" name="rhExportFormat" value="postal">
        <div>
          <b>فرمت آماده پنل‌های پستی و لجستیک</b>
          <span>مناسب تاپین، پستکس، پادرو و تیپاکس (شامل مبلغ COD، کد پستی، استان/شهر و محتویات)</span>
        </div>
      </label>
    </div>

    <div id="exportColsBox" style="margin-top:14px">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
        <b style="font-size:12px">انتخاب ستون‌های خروجی استاندارد:</b>
        <button type="button" class="link-btn" id="expSelectAllCols">انتخاب همه</button>
      </div>
      <div class="exp-cols-grid" id="exportColsGrid">
        <label class="col-chk"><input type="checkbox" value="order_number" checked> شماره سفارش</label>
        <label class="col-chk"><input type="checkbox" value="name" checked> نام مشتری</label>
        <label class="col-chk"><input type="checkbox" value="phone" checked> تلفن همراه</label>
        <label class="col-chk"><input type="checkbox" value="email"> ایمیل</label>
        <label class="col-chk"><input type="checkbox" value="state" checked> استان</label>
        <label class="col-chk"><input type="checkbox" value="city" checked> شهر</label>
        <label class="col-chk"><input type="checkbox" value="address"> آدرس کامل</label>
        <label class="col-chk"><input type="checkbox" value="postcode" checked> کد پستی</label>
        <label class="col-chk"><input type="checkbox" value="date" checked> تاریخ ثبت (شمسی)</label>
        <label class="col-chk"><input type="checkbox" value="status" checked> وضعیت</label>
        <label class="col-chk"><input type="checkbox" value="payment" checked> روش پرداخت</label>
        <label class="col-chk"><input type="checkbox" value="shipping"> روش ارسال</label>
        <label class="col-chk"><input type="checkbox" value="tracking" checked> کد رهگیری</label>
        <label class="col-chk"><input type="checkbox" value="items" checked> نام اقلام</label>
        <label class="col-chk"><input type="checkbox" value="qty" checked> تعداد اقلام</label>
        <label class="col-chk"><input type="checkbox" value="shipping_cost"> هزینه ارسال</label>
        <label class="col-chk"><input type="checkbox" value="discount"> مبلغ تخفیف</label>
        <label class="col-chk"><input type="checkbox" value="total" checked> مبلغ کل</label>
        <label class="col-chk"><input type="checkbox" value="customer_note"> یادداشت مشتری</label>
      </div>
    </div>
  </div>
  <div class="rh-modal-foot">
    <button type="button" class="btn" data-close-export-modal>انصراف</button>
    <button type="button" class="btn primary" id="confirmExportBtn">دانلود فایل CSV</button>
  </div>
</div>

<!-- Quick Phone/Manual Order Creation Drawer -->
<div class="scrim" id="quickOrderScrim"></div>
<aside class="drawer drawer-wide" id="quickOrderDrawer" role="dialog" aria-modal="true" aria-labelledby="qoTitle">
  <div class="d-head">
    <div>
      <div class="t1" id="qoTitle">ثبت سفارش سریع (تلفنی / دستی)</div>
      <div class="t2">ثبت آنی سفارش در ووکامرس · <a href="#" id="openNativeNewOrderLink" style="color:var(--accent);text-decoration:none;font-weight:600">فرم کامل ووکامرس ↗</a></div>
    </div>
    <button type="button" class="circle" data-close-qo aria-label="بستن">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
    </button>
  </div>
  <form id="quickOrderForm" class="d-body" style="display:flex;flex-direction:column;gap:0">
    <section class="d-sec" style="padding-top:6px">
      <div class="d-label">۱. انتخاب اقلام سفارش</div>
      <div class="qo-search-wrap">
        <input type="search" id="qoProductSearch" class="rh-ctl-input" placeholder="جست‌وجوی نام محصول یا کد SKU برای افزودن…" autocomplete="off">
        <div class="qo-prod-results" id="qoProdResults" hidden></div>
      </div>
      <div class="qo-cart-list" id="qoCartList">
        <div class="muted" style="padding:10px 0;text-align:center">هنوز محصولی به سفارش اضافه نشده است.</div>
      </div>
    </section>

    <section class="d-sec">
      <div class="d-label">۲. اطلاعات خریدار و نشانی ارسال</div>
      <div class="qo-grid-2">
        <div>
          <label class="qo-lbl" for="qoName">نام و نام خانوادگی *</label>
          <input type="text" id="qoName" class="rh-ctl-input" placeholder="مثلاً علی محمدی" required>
        </div>
        <div>
          <label class="qo-lbl" for="qoPhone">شماره موبایل *</label>
          <input type="tel" id="qoPhone" class="rh-ctl-input num" dir="ltr" style="text-align:right" placeholder="0912..." required>
        </div>
        <div>
          <label class="qo-lbl" for="qoState">استان</label>
          <select id="qoState" class="rh-ctl-input"><option value="">انتخاب استان…</option></select>
        </div>
        <div>
          <label class="qo-lbl" for="qoCity">شهر</label>
          <input type="text" id="qoCity" class="rh-ctl-input" placeholder="نام شهر">
        </div>
        <div class="qo-span-2">
          <label class="qo-lbl" for="qoAddress">نشانی پستی</label>
          <input type="text" id="qoAddress" class="rh-ctl-input" placeholder="خیابان، کوچه، پلاک، واحد…">
        </div>
        <div>
          <label class="qo-lbl" for="qoPostcode">کد پستی</label>
          <input type="text" id="qoPostcode" class="rh-ctl-input num" dir="ltr" style="text-align:right" placeholder="۱۰ رقمی">
        </div>
        <div>
          <label class="qo-lbl" for="qoEmail">ایمیل (اختیاری)</label>
          <input type="email" id="qoEmail" class="rh-ctl-input" dir="ltr" style="text-align:right" placeholder="customer@mail.com">
        </div>
        <div class="qo-span-2">
          <label class="qo-lbl" for="qoNote">توضیحات سفارش / یادداشت مشتری</label>
          <input type="text" id="qoNote" class="rh-ctl-input" placeholder="مثلاً ارسال در نوبت عصر…">
        </div>
      </div>
    </section>

    <section class="d-sec">
      <div class="d-label">۳. حمل‌ونقل، تخفیف و وضعیت</div>
      <div class="qo-grid-2">
        <div>
          <label class="qo-lbl" for="qoShipTitle">عنوان روش ارسال</label>
          <input type="text" id="qoShipTitle" class="rh-ctl-input" list="rhShippingList" value="ارسال پستی">
        </div>
        <div>
          <label class="qo-lbl" for="qoShipCost">هزینه ارسال (<?php echo esc_html( $currency_sym ); ?>)</label>
          <input type="number" id="qoShipCost" class="rh-ctl-input num" min="0" step="1000" value="0">
        </div>
        <div>
          <label class="qo-lbl" for="qoDiscount">تخفیف دستی (<?php echo esc_html( $currency_sym ); ?>)</label>
          <input type="number" id="qoDiscount" class="rh-ctl-input num" min="0" step="1000" value="0">
        </div>
        <div>
          <label class="qo-lbl" for="qoPayment">روش پرداخت</label>
          <select id="qoPayment" class="rh-ctl-input"><option value="">انتخاب روش پرداخت…</option></select>
        </div>
        <div class="qo-span-2">
          <label class="qo-lbl" for="qoStatus">وضعیت اولیه سفارش</label>
          <select id="qoStatus" class="rh-ctl-input"></select>
        </div>
      </div>
      <div class="totals" style="margin-top:14px;background:var(--surface-2);padding:10px 14px;border-radius:12px">
        <div class="r grand" style="margin:0;padding:0;border:0">
          <span>مبلغ نهایی قابل پرداخت:</span>
          <b class="num" id="qoGrandTotal">۰ <?php echo esc_html( $currency_sym ); ?></b>
        </div>
      </div>
    </section>
  </form>
  <div class="d-foot">
    <button type="button" class="btn" data-close-qo>انصراف</button>
    <button type="submit" form="quickOrderForm" class="btn primary" id="qoSubmitBtn">ثبت نهایی سفارش</button>
  </div>
</aside>

<!-- Order Detail Drawer -->
<div class="scrim" id="scrim"></div>
<aside class="drawer" id="drawer" role="dialog" aria-modal="true" aria-labelledby="drawerTitle"></aside>

<!-- Product Detail Drawer -->
<div class="scrim" id="productScrim"></div>
<aside class="drawer" id="productDrawer" role="dialog" aria-modal="true" aria-labelledby="productDrawerTitle"></aside>
<div class="scrim" id="customerScrim"></div>
<aside class="drawer drawer-wide" id="customerDrawer" role="dialog" aria-modal="true" aria-labelledby="custDrawerTitle"></aside>

<!-- Share Public Invoice Modal -->
<div class="rh-share-modal" id="rhShareInvoiceModal" role="dialog" aria-modal="true" aria-labelledby="rhShareModalTitle" hidden>
  <div class="rh-share-backdrop" data-close-share-modal></div>
  <div class="rh-share-dialog">
    <div class="rh-share-head">
      <div class="rh-share-title-wrap">
        <span class="rh-share-icon" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
        </span>
        <div>
          <h3 id="rhShareModalTitle">لینک اشتراک فاکتور <span id="rhShareOrderNum" class="num"></span></h3>
          <p class="rh-share-sub">مشتری بدون نیاز به ورود به سایت می‌تواند فاکتور این سفارش را ببیند و چاپ کند.</p>
        </div>
      </div>
      <button type="button" class="icon-btn" data-close-share-modal aria-label="بستن">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
      </button>
    </div>

    <div class="rh-share-body">
      <div class="rh-share-url-row">
        <input type="text" id="rhShareUrlInput" class="rh-share-url-input" dir="ltr" readonly placeholder="در حال آماده‌سازی لینک…">
        <button type="button" class="btn primary" id="rhShareCopyBtn">کپی لینک</button>
        <a class="btn" id="rhShareOpenLink" href="#" target="_blank" rel="noopener noreferrer" title="باز کردن فاکتور در تب جدید">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><path d="M15 3h6v6"/><path d="M10 14L21 3"/></svg>
        </a>
      </div>

      <div class="rh-share-controls">
        <div class="rh-share-ttl">
          <label for="rhShareTtlSelect">مدت اعتبار لینک</label>
          <div class="select rh-share-select">
            <select id="rhShareTtlSelect" aria-label="مدت اعتبار لینک">
              <option value="0">دائمی (بدون انقضا)</option>
              <option value="7">۷ روز</option>
              <option value="30">۳۰ روز</option>
              <option value="90">۹۰ روز</option>
            </select>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
          </div>
        </div>
        <div class="rh-share-meta" id="rhShareMetaText"></div>
      </div>
    </div>

    <div class="rh-share-foot">
      <button type="button" class="btn" id="rhShareRegenBtn" title="ساخت لینک جدید و ابطال لینک قبلی">ساخت لینک جدید</button>
      <button type="button" class="btn rh-share-danger" id="rhShareRevokeBtn">ابطال لینک</button>
      <button type="button" class="btn" data-close-share-modal style="margin-inline-start:auto">بستن</button>
    </div>
  </div>
</div>

<!-- Receipt Image Lightbox Modal -->
<div class="rh-lightbox" id="rhReceiptLightbox" role="dialog" aria-modal="true" aria-label="مشاهده تصویر فیش واریزی" hidden>
  <div class="rh-lightbox-backdrop" data-close-lightbox></div>
  <div class="rh-lightbox-box">
    <div class="rh-lightbox-bar">
      <b id="rhLightboxTitle">تصویر فیش واریزی</b>
      <div class="rh-lightbox-acts">
        <button type="button" class="btn" id="rhLightboxZoomBtn">بزرگنمایی</button>
        <a class="btn" id="rhLightboxExtLink" href="#" target="_blank" rel="noopener noreferrer">باز کردن در تب جدید ↗</a>
        <button type="button" class="icon-btn" data-close-lightbox aria-label="بستن">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>
      </div>
    </div>
    <div class="rh-lightbox-stage" id="rhLightboxStage">
      <img id="rhLightboxImg" src="" alt="تصویر فیش واریزی" referrerpolicy="no-referrer">
    </div>
  </div>
</div>

<?php if ( $rh_can( 'rh_manage_settings' ) ) { include RASADKHANEH_PATH . 'templates/setup-wizard.php'; } ?>

<div class="toast" id="toast" role="status" aria-live="polite">
  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
  <span id="toastMsg"></span>
</div>
</div>
</div>
