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
$currency_sym = function_exists( 'get_woocommerce_currency_symbol' )
	? trim( wp_strip_all_tags( html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) ) )
	: __( 'تومان', 'rasadkhaneh' );
if ( '' === $currency_sym ) {
	$currency_sym = __( 'تومان', 'rasadkhaneh' );
}
?>
<div class="rasadkhaneh-wrap">
<div class="rasadkhaneh-root" data-theme="light" data-density="comfortable" id="rasadkhanehRoot" dir="rtl" lang="fa">
<div class="app">
  <!-- ===== sidebar ===== -->
  <aside class="sidebar">
    <div class="brand">
      <div class="brand-mark">س</div>
      <div class="brand-txt">
        <b>رصدخانه</b>
        <span>مدیریت سفارشات ووکامرس</span>
      </div>
    </div>

    <div class="nav-label">منوی اصلی</div>
    <nav class="nav" aria-label="ناوبری اصلی">
      <a href="#orders" data-section="orders" aria-current="page">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h9l4 4v14H6z"/><path d="M9 12h6M9 16h4"/></svg>
        <span>سفارش‌ها</span>
        <span class="count num" id="navOrdersCount">…</span>
      </a>
      <a href="#products" data-section="products">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3.3 8.3L12 13l8.7-4.7M12 21v-8"/></svg>
        <span>محصولات</span>
      </a>
      <a href="#customers" data-section="customers">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.2"/><path d="M3 20c0-3.3 2.7-5.5 6-5.5s6 2.2 6 5.5"/><path d="M16 5.2a3.2 3.2 0 010 6"/></svg>
        <span>مشتریان</span>
      </a>
      <a href="#reports" data-section="reports">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19V9M10 19V5M16 19v-6M22 19H2"/></svg>
        <span>گزارش‌ها</span>
      </a>
      <a href="#tracking" data-section="tracking">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/><path d="M11 8v3l2 1.5"/></svg>
        <span>پیگیری سفارش</span>
      </a>
      <a href="#telegram" data-section="telegram">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M21.5 3.5L2.5 11l7 2.8L18 7l-5.8 8.3.3 5.2 3.3-3.2 4.2 3.2z"/></svg>
        <span>ربات تلگرام</span>
      </a>

      <div class="nav-label">پیکربندی</div>
      <a href="#settings" data-section="settings">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 00.3 1.9 2 2 0 11-2.8 2.8 1.7 1.7 0 00-1.9-.3 1.7 1.7 0 00-1 1.5 2 2 0 11-4 0 1.7 1.7 0 00-1.1-1.5 1.7 1.7 0 00-1.9.3 2 2 0 11-2.8-2.8 1.7 1.7 0 00.3-1.9 1.7 1.7 0 00-1.5-1 2 2 0 110-4 1.7 1.7 0 001.5-1.1 1.7 1.7 0 00-.3-1.9 2 2 0 112.8-2.8 1.7 1.7 0 001.9.3 1.7 1.7 0 001-1.5 2 2 0 114 0 1.7 1.7 0 001 1.5 1.7 1.7 0 001.9-.3 2 2 0 112.8 2.8 1.7 1.7 0 00-.3 1.9 1.7 1.7 0 001.5 1 2 2 0 110 4 1.7 1.7 0 00-1.5 1z"/></svg>
        <span>تنظیمات</span>
      </a>
    </nav>

    <div class="promo" id="sidebarPromo">
      <b>در حال بررسی سفارش‌ها…</b>
      <p>وضعیت سفارش‌های نیازمند اقدام بررسی می‌شود.</p>
      <button type="button" data-go="pending">بررسی سفارش‌ها</button>
    </div>
  </aside>

  <!-- ===== main ===== -->
  <div class="main">
    <header class="topbar">
      <div class="crumbs"><b><?php echo esc_html( get_bloginfo( 'name' ) ?: __( 'فروشگاه', 'rasadkhaneh' ) ); ?></b><span>/</span><span class="crumb-text">سفارش‌ها</span></div>
      <div class="tools">
        <button type="button" class="circle" id="soundBtn" title="اعلان صوتی سفارش جدید" aria-label="اعلان صوتی سفارش جدید" aria-pressed="true">
          <svg id="soundIcon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 00-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
        </button>
        <button type="button" class="circle" id="themeBtn" title="حالت روشن / تاریک" aria-label="تغییر پوسته">
          <svg id="themeIcon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A8.5 8.5 0 1111.2 3a6.6 6.6 0 009.8 9.8z"/></svg>
        </button>
        <button type="button" class="circle" id="densityBtn" title="چگالی جدول (راحت / فشرده)" aria-label="چگالی جدول" aria-pressed="false">
          <svg id="densityIcon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <button type="button" class="circle accent" id="newOrderBtn" title="ثبت سفارش سریع (تلفنی / دستی)" aria-label="ثبت سفارش جدید">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
        </button>
        <div class="me">
          <div class="av" id="rhUserInitial"><?php echo esc_html( $user_initial ); ?></div>
          <div><b id="rhUserName"><?php echo esc_html( $user_name ); ?></b><span><?php esc_html_e( 'مدیر فروشگاه', 'rasadkhaneh' ); ?></span></div>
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
              </select>
              <span class="num" id="pagerInfo"></span>
            </div>
            <div class="pages" id="pages"></div>
          </div>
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
          </div>
        </div>
        <div class="sec-head" style="margin-bottom:10px">
          <div class="muted num" id="customersTotalInfo"></div>
          <div class="sec-tools" role="search" aria-label="جست‌وجوی مشتریان">
            <label class="search" for="customerSearch">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.6-3.6"/></svg>
              <input id="customerSearch" type="search" placeholder="جست‌وجوی نام، موبایل، ایمیل یا شهر…" autocomplete="off">
            </label>
          </div>
        </div>
        <section class="card rh-loadable" id="customersCard">
          <div class="rh-loader-bar" aria-hidden="true"></div>
          <div class="rh-loader-pill" aria-hidden="true"><span class="rh-spin"></span><span class="rh-loader-txt">در حال بارگذاری مشتریان…</span></div>
          <div class="table-scroll">
            <table>
              <thead><tr>
                <th>مشتری</th><th>ایمیل</th><th>تلفن</th><th>شهر</th><th>آخرین سفارش</th><th>تعداد سفارش</th><th>جمع خرید</th><th class="col-actions"><span class="sr">مشاهده</span></th>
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
            <button type="button" class="btn primary" id="newProductBtn">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
              محصول جدید
            </button>
          </div>
        </div>
        <div class="sec-head" style="margin-bottom:10px">
          <div class="muted num" id="productsTotalInfo"></div>
          <div class="sec-tools" role="search" aria-label="جست‌وجوی محصولات">
            <label class="search" for="productSearch">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.6-3.6"/></svg>
              <input id="productSearch" type="search" placeholder="جست‌وجوی نام محصول یا SKU…" autocomplete="off">
            </label>
          </div>
        </div>
        <section class="card rh-loadable" id="productsCard">
          <div class="rh-loader-bar" aria-hidden="true"></div>
          <div class="rh-loader-pill" aria-hidden="true"><span class="rh-spin"></span><span class="rh-loader-txt">در حال بارگذاری محصولات…</span></div>
          <div class="table-scroll">
            <table>
              <thead><tr>
                <th>محصول</th><th>قیمت</th><th>موجودی</th><th>وضعیت</th><th>تعداد فروش</th><th class="col-actions"><span class="sr">عملیات</span></th>
              </tr></thead>
              <tbody id="productsBody"><tr><td colspan="6" class="muted" style="padding:24px;text-align:center">در حال بارگذاری…</td></tr></tbody>
            </table>
          </div>
          <div class="pager" id="productsPagerWrap">
            <div class="info"><span class="num" id="productsPagerInfo"></span></div>
            <div class="pages" id="productsPages"></div>
          </div>
        </section>
      </section>

      <!-- ==================== REPORTS SECTION ==================== -->
      <section id="section-reports" class="app-section">
        <div class="pagehead">
          <div>
            <h1>گزارش‌ها</h1>
            <p>تحلیل جامع فروش، وضعیت سفارشات، محصولات پرفروش و درگاه‌های پرداخت</p>
          </div>
          <div class="acts">
            <div class="chips" id="reportRangeTabs" style="margin-bottom:0">
              <button type="button" class="chip" data-rep-days="7" aria-selected="false">۷ روز اخیر</button>
              <button type="button" class="chip" data-rep-days="30" aria-selected="true">۳۰ روز اخیر</button>
              <button type="button" class="chip" data-rep-days="90" aria-selected="false">۹۰ روز اخیر</button>
              <button type="button" class="chip" data-rep-days="365" aria-selected="false">یک سال اخیر</button>
            </div>
          </div>
        </div>

        <div class="kpis" style="margin-bottom:14px" id="reportsKpis">
          <article class="kpi" data-tone="emerald">
            <div class="kpi-label"><span class="chip-ic"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/></svg></span>فروش ناخالص</div>
            <div class="kpi-main"><div class="kpi-metrics"><div class="kpi-value num" id="repGrossSales">—</div><div class="kpi-foot"><span id="repNetSalesSub">خالص: —</span></div></div></div>
          </article>
          <article class="kpi" data-tone="rose">
            <div class="kpi-label"><span class="chip-ic"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><path d="M6 3h9l4 4v14H6z"/><path d="M9 12h6M9 16h4"/></svg></span>سفارش‌های موفق</div>
            <div class="kpi-main"><div class="kpi-metrics"><div class="kpi-value num" id="repPaidOrders">—</div><div class="kpi-foot"><span id="repAllOrdersSub">کل ثبت‌شده: —</span></div></div></div>
          </article>
          <article class="kpi" data-tone="indigo">
            <div class="kpi-label"><span class="chip-ic"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><path d="M6 8h12l-1 12H7L6 8z"/><path d="M9 8V6a3 3 0 016 0v2"/></svg></span>میانگین ارزش سفارش</div>
            <div class="kpi-main"><div class="kpi-metrics"><div class="kpi-value num" id="repAov">—</div><div class="kpi-foot"><span id="repItemsSoldSub">اقلام فروخته‌شده: —</span></div></div></div>
          </article>
          <article class="kpi" data-tone="amber">
            <div class="kpi-label"><span class="chip-ic"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><path d="M21 10H3M21 6H3M21 14H3M21 18H3"/></svg></span>ارسال و تخفیف‌ها</div>
            <div class="kpi-main"><div class="kpi-metrics"><div class="kpi-value num" id="repShippingTotal">—</div><div class="kpi-foot"><span id="repDiscountSub">تخفیف داده‌شده: —</span></div></div></div>
          </article>
        </div>

        <div class="reports-grid">
          <section class="card rep-card rep-span-2 rh-loadable" id="repMainChartCard">
            <div class="rh-loader-bar" aria-hidden="true"></div>
            <div class="rh-loader-pill" aria-hidden="true"><span class="rh-spin"></span><span class="rh-loader-txt">در حال تحلیل گزارش…</span></div>
            <div class="rep-card-head">
              <div>
                <h3>روند فروش و درآمد</h3>
                <p id="repChartSubtitle">نمودار فروش بازه انتخاب‌شده</p>
              </div>
            </div>
            <div class="rep-chart-box" id="repMainChart">
              <div class="viz-tip num" aria-hidden="true"></div>
            </div>
          </section>

          <section class="card rep-card">
            <div class="rep-card-head">
              <div>
                <h3>تفکیک وضعیت سفارش‌ها</h3>
                <p>سهم هر وضعیت در بازه انتخابی</p>
              </div>
            </div>
            <div class="rep-list" id="repStatusList">
              <div class="muted" style="padding:16px 0">در حال بارگذاری…</div>
            </div>
          </section>

          <section class="card rep-card">
            <div class="rep-card-head">
              <div>
                <h3>روش‌های پرداخت</h3>
                <p>میزان تراکنش به تفکیک درگاه پرداخت</p>
              </div>
            </div>
            <div class="rep-list" id="repGatewayList">
              <div class="muted" style="padding:16px 0">در حال بارگذاری…</div>
            </div>
          </section>

          <section class="card rep-card">
            <div class="rep-card-head">
              <div>
                <h3>پرفروش‌ترین محصولات</h3>
                <p>بر اساس مجموع مبلغ فروش در این بازه</p>
              </div>
            </div>
            <div class="rep-list" id="repTopProducts">
              <div class="muted" style="padding:16px 0">در حال بارگذاری…</div>
            </div>
          </section>

          <section class="card rep-card full-if-odd">
            <div class="rep-card-head">
              <div>
                <h3>شهرهای برتر</h3>
                <p>بیشترین سفارش‌های ثبت‌شده بر اساس شهر</p>
              </div>
            </div>
            <div class="rep-list" id="repTopCities">
              <div class="muted" style="padding:16px 0">در حال بارگذاری…</div>
            </div>
          </section>
        </div>
      </section>

      <!-- ==================== CUSTOMER TRACKING DESIGN & TECH SECTION ==================== -->
      <section id="section-tracking" class="app-section">
        <div class="pagehead">
          <div>
            <h1>پیگیری سفارش مشتری</h1>
            <p>تنظیمات فنی، یکپارچه‌سازی با ووکامرس و شخصی‌سازی ظاهری فرم پیگیری که مشتری در سایت می‌بیند</p>
          </div>
          <div class="acts">
            <button type="button" class="btn" id="copyTrackingShortcodeBtn" title="کپی شورت‌کد برای قرار دادن در المنتور یا هر برگه دلخواه">
              کپی شورت‌کد [rasadkhaneh_tracking]
            </button>
            <a id="viewTrackingPageHeadBtn" href="#" target="_blank" rel="noopener" class="btn" hidden>
              مشاهده برگه در سایت ↗
            </a>
            <button type="submit" form="rhTrackingSettingsForm" class="btn primary">
              ذخیره تنظیمات پیگیری
            </button>
          </div>
        </div>

        <form id="rhTrackingSettingsForm" class="trk-admin-layout">
          <!-- Right Column: Technical & Visual Cards -->
          <div class="stg-col">
            <!-- Card 1: Technical & Integration -->
            <section class="card stg-card">
              <div class="stg-card-head">
                <div class="stg-ic" data-tone="indigo">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/></svg>
                </div>
                <div>
                  <h3>تنظیمات فنی و یکپارچه‌سازی</h3>
                  <p>اتصال برگه پیگیری، لینک مستقیم اختصاصی و تعامل با حساب کاربری ووکامرس</p>
                </div>
              </div>

              <div class="stg-body">
                <div class="stg-block">
                  <label class="stg-lbl" for="setTrackingPageId">برگه پیگیری سفارش در وردپرس</label>
                  <div class="stg-inline-bar">
                    <select id="setTrackingPageId" class="rh-ctl-input">
                      <option value="0">— انتخاب برگه (یا ساخت خودکار با دکمه روبه‌رو) —</option>
                    </select>
                    <button type="button" class="btn primary" id="createTrackingPageBtn">ساخت خودکار برگه</button>
                  </div>
                  <span class="stg-hint">فرم پیگیری به‌صورت ۱۰۰٪ سازگار با فونت و استایل قالب سایت شما در این برگه رندر می‌شود.</span>

                  <div id="trackingPageStatusBox" class="trk-url-banner" hidden>
                    <div>
                      <span class="trk-dot"></span>
                      <span id="trackingPageUrlTxt" dir="ltr"></span>
                    </div>
                    <a id="viewTrackingPageLink" href="#" target="_blank" rel="noopener" class="btn">باز کردن در سایت ↗</a>
                  </div>
                </div>

                <div class="stg-row">
                  <div class="stg-info">
                    <b>نمایش در «حساب کاربری من &gt; سفارش‌ها» ووکامرس</b>
                    <span>افزودن خودکار نوار مراحل سفارش، باکس کد رهگیری و دکمه رهگیری مرسوله در پنل کاربری مشتریان</span>
                  </div>
                  <label class="rh-switch"><input type="checkbox" id="setTrackingInMyAccount" checked><span></span></label>
                </div>

                <div class="stg-row">
                  <div class="stg-info">
                    <b>امکان دانلود و چاپ فاکتور رسمی توسط مشتری</b>
                    <span>نمایش دکمه «دانلود / چاپ فاکتور» در بالای نتیجه پیگیری و صفحه سفارش در حساب کاربری</span>
                  </div>
                  <label class="rh-switch"><input type="checkbox" id="setTrackingAllowInvoice" checked><span></span></label>
                </div>

                <div class="stg-row">
                  <div class="stg-info">
                    <b>نمایش لیست اقلام سفارش در نتیجه پیگیری</b>
                    <span>نمایش جدول محصولات خریداری‌شده همراه با تصویر و قیمت در صفحه پیگیری</span>
                  </div>
                  <label class="rh-switch"><input type="checkbox" id="setTrackingShowItems" checked><span></span></label>
                </div>

                <div class="stg-row">
                  <div class="stg-info">
                    <b>نمایش پیام‌ها و یادداشت‌های مشتری</b>
                    <span>نمایش یادداشت‌هایی که با تیک «ارسال به مشتری» ثبت شده‌اند در تایم‌لاین پیگیری (یادداشت‌های خصوصی ادمین هرگز نمایش داده نمی‌شوند)</span>
                  </div>
                  <label class="rh-switch"><input type="checkbox" id="setTrackingShowNotes" checked><span></span></label>
                </div>
              </div>
            </section>

            <!-- Card 2: Visual Appearance & Form Copy -->
            <section class="card stg-card">
              <div class="stg-card-head">
                <div class="stg-ic" data-tone="rose">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.93 0 1.65-.75 1.65-1.69 0-.43-.18-.83-.44-1.12-.29-.29-.44-.65-.44-1.13a1.64 1.64 0 011.67-1.67h1.99c3.05 0 5.55-2.5 5.55-5.55C21.97 6.01 17.46 2 12 2z"/></svg>
                </div>
                <div>
                  <h3>ظاهر، رنگ‌بندی و متن‌های فرم پیگیری</h3>
                  <p>عنوان‌ها، رنگ اصلی نوار مراحل و فرم گوشه‌های باکس پیگیری</p>
                </div>
              </div>

              <div class="stg-body">
                <div class="stg-grid-2">
                  <div class="stg-field">
                    <label class="stg-lbl" for="setTrackingTitle">عنوان اصلی فرم پیگیری</label>
                    <input type="text" id="setTrackingTitle" class="rh-ctl-input" placeholder="پیگیری وضعیت سفارش">
                  </div>
                  <div class="stg-field">
                    <label class="stg-lbl" for="setTrackingBtnText">متن دکمه جست‌وجو</label>
                    <input type="text" id="setTrackingBtnText" class="rh-ctl-input" placeholder="بررسی وضعیت سفارش">
                  </div>
                </div>

                <div class="stg-block">
                  <label class="stg-lbl" for="setTrackingSubtitle">متن راهنمای زیر عنوان فرم</label>
                  <textarea id="setTrackingSubtitle" class="rh-ctl-input stg-textarea" rows="2" placeholder="برای مشاهده آخرین وضعیت پردازش و کد رهگیری پستی، شماره سفارش و شماره موبایل ثبت‌شده هنگام خرید را وارد نمایید."></textarea>
                </div>

                <div class="stg-grid-2">
                  <div class="stg-field">
                    <label class="stg-lbl" for="setTrackingColorMode">رنگ اصلی نوار مراحل و آیکون‌ها</label>
                    <select id="setTrackingColorMode" class="rh-ctl-input">
                      <option value="auto">تشخیص خودکار از رنگ قالب سایت</option>
                      <option value="custom">انتخاب رنگ اختصاصی</option>
                    </select>
                  </div>
                  <div class="stg-field">
                    <label class="stg-lbl" for="setTrackingRadius">گردی گوشه‌های کادر و کارت‌ها</label>
                    <select id="setTrackingRadius" class="rh-ctl-input">
                      <option value="6">کلاسیک و رسمی (۶ پیکسل)</option>
                      <option value="12">نرم و استاندارد (۱۲ پیکسل)</option>
                      <option value="16" selected>مدرن پیش‌فرض (۱۶ پیکسل)</option>
                      <option value="22">کاملاً گرد (۲۲ پیکسل)</option>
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
                <button type="submit" class="btn primary">ذخیره تنظیمات پیگیری</button>
              </div>
            </section>
          </div>

          <!-- Left Column: Live Interactive Customer Preview -->
          <aside class="trk-preview-pane">
            <section class="card stg-card trk-preview-card" id="trkLivePreviewCard">
              <div class="stg-card-head" style="justify-content:space-between">
                <div>
                  <h3>پیش‌نمایش زنده نمای مشتری</h3>
                  <p>تغییرات ظاهری شما به‌صورت آنی نمایش داده می‌شود</p>
                </div>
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

      <!-- ==================== TELEGRAM BOT & GROUP HUB SECTION ==================== -->
      <section id="section-telegram" class="app-section">
        <div class="pagehead">
          <div>
            <h1>بازوی هوشمند تلگرام</h1>
            <p>اتصال گروه به ربات مرکزی رصدخانه، اعلان آنی سفارش‌ها، دکمه‌های شیشه‌ای، رادار موجودی و گزارش‌های زمان‌بندی‌شده</p>
          </div>
          <div class="acts">
            <span id="rhTelegramSettingsMsg" class="muted"></span>
            <button type="submit" form="rhTelegramSettingsForm" class="btn primary">ذخیره تنظیمات تلگرام</button>
          </div>
        </div>

        <form id="rhTelegramSettingsForm" class="stg-layout">
          <div class="stg-col">
            <!-- Card 1: Group Token Connection & Forum Topics -->
            <section class="card stg-card">
              <div class="stg-card-head" style="justify-content:space-between">
                <div style="display:flex;align-items:center;gap:12px">
                  <div class="stg-ic" style="background:rgba(2,132,199,.12);color:#0284c7">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.5 3.5L2.5 11l7 2.8L18 7l-5.8 8.3.3 5.2 3.3-3.2 4.2 3.2z"/></svg>
                  </div>
                  <div>
                    <h3>اتصال گروه تلگرام با توکن اختصاصی</h3>
                    <p>ربات رسمی رصدخانه را به گروه خود اضافه کنید و توکن دریافتی را اینجا وارد نمایید</p>
                  </div>
                </div>
                <label class="rh-switch" title="فعال / غیرفعال‌سازی کلی بازوی تلگرام">
                  <input type="checkbox" id="setTgEnabled"><span></span>
                </label>
              </div>

              <div class="stg-body">
                <div class="stg-block">
                  <div id="tgConnStatusBanner" class="trk-url-banner" style="margin-top:0;margin-bottom:12px">
                    <div>
                      <span class="trk-dot" id="tgConnDot" style="background:var(--ink-3);box-shadow:none"></span>
                      <b id="tgConnStatusTxt" style="font-size:12.5px">گروهی متصل نشده است</b>
                    </div>
                    <span class="muted num" id="tgConnTimeTxt" style="font-size:11.5px"></span>
                  </div>

                  <label class="stg-lbl" for="setTgGroupToken">توکن اختصاصی گروه (دریافتی از ربات در گروه)</label>
                  <div class="stg-inline-bar">
                    <input type="text" id="setTgGroupToken" class="rh-ctl-input num" dir="ltr" style="flex:1;min-width:220px;text-align:left;font-family:monospace" placeholder="SBT1.eyJjIjotMTAwMTIzNDU2Nzg5MC..." autocomplete="off">
                    <button type="button" class="btn primary" id="tgSyncTestBtn">سینک و ارسال پیام تست</button>
                  </div>
                  <span class="stg-hint">در گروه تلگرام خود دستور <code dir="ltr">/token</code> را ارسال کنید تا ربات توکن اختصاصی گروه را تحویل دهد.</span>

                  <div style="margin-top:10px">
                    <button type="button" class="link-btn" id="toggleTgHubAdvBtn" style="font-size:11.5px">تنظیمات پیشرفته سرور ربات و تاپیک‌های سوپرگروه ▾</button>
                    <div id="tgHubAdvBox" hidden style="margin-top:10px;padding:12px;border-radius:10px;background:var(--surface-2);border:1px solid var(--border-soft);display:flex;flex-direction:column;gap:10px">
                      <div>
                        <label class="stg-lbl" for="setTgHubUrl">آدرس وب‌سرویس ربات مرکزی (اختیاری — ویژه توسعه‌دهنده)</label>
                        <input type="url" id="setTgHubUrl" class="rh-ctl-input" dir="ltr" style="text-align:left" placeholder="<?php echo esc_attr( RASADKHANEH_TG_HUB_URL ); ?>">
                        <span class="stg-hint">در صورت خالی بودن از آدرس پیش‌فرض ربات مرکزی افزونه استفاده می‌شود.</span>
                      </div>
                      <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(150px, 1fr));gap:10px">
                        <div>
                          <label class="stg-lbl" for="setTgTopicOrders">شناسه تاپیک سفارش‌ها</label>
                          <input type="number" id="setTgTopicOrders" class="rh-ctl-input num" dir="ltr" min="0" placeholder="مثلاً 2 (اختیاری)">
                        </div>
                        <div>
                          <label class="stg-lbl" for="setTgTopicStock">شناسه تاپیک انبار</label>
                          <input type="number" id="setTgTopicStock" class="rh-ctl-input num" dir="ltr" min="0" placeholder="مثلاً 5 (اختیاری)">
                        </div>
                        <div>
                          <label class="stg-lbl" for="setTgTopicReports">شناسه تاپیک گزارش‌ها</label>
                          <input type="number" id="setTgTopicReports" class="rh-ctl-input num" dir="ltr" min="0" placeholder="مثلاً 8 (اختیاری)">
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </section>

            <!-- Card 2: Instant Order Alerts + Inline Keyboard (Items 1 & 2) -->
            <section class="card stg-card">
              <div class="stg-card-head">
                <div class="stg-ic" data-tone="emerald">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h9l4 4v14H6z"/><path d="M9 12h6M9 16h4"/></svg>
                </div>
                <div>
                  <h3>۱ و ۲. ارسال آنی سفارش‌ها و دکمه‌های شیشه‌ای تلگرام</h3>
                  <p>ارسال خودکار جزئیات سفارش به گروه بر اساس وضعیت و تغییر وضعیت مستقیم از داخل تلگرام</p>
                </div>
              </div>

              <div class="stg-body">
                <div class="stg-row">
                  <div class="stg-info">
                    <b>ارسال خودکار سفارش‌ها به گروه تلگرام</b>
                    <span>به‌محض ورود سفارش به وضعیت‌های انتخاب‌شده در زیر، اطلاعات کامل سفارش در گروه منتشر می‌شود</span>
                  </div>
                  <label class="rh-switch"><input type="checkbox" id="setTgNotifyOrders" checked><span></span></label>
                </div>

                <div class="stg-block">
                  <span class="stg-lbl">ارسال پیام هنگام ورود سفارش به کدام وضعیت‌ها انجام شود؟</span>
                  <div class="exp-cols-grid" id="tgOrderStatusesGrid" style="margin-top:8px"></div>
                </div>

                <div class="stg-row">
                  <div class="stg-info">
                    <b>دکمه‌های شیشه‌ای عملیاتی زیر پیام سفارش (Inline Keyboard)</b>
                    <span>نمایش دکمه‌های «در حال انجام»، «تکمیل و ارسال شد» و «باز کردن در رصدخانه» زیر پیام تلگرام برای مدیریت سریع از موبایل</span>
                  </div>
                  <label class="rh-switch"><input type="checkbox" id="setTgInlineButtons" checked><span></span></label>
                </div>

                <div class="stg-row">
                  <div class="stg-info">
                    <b>نمایش ریز اقلام و ویژگی متغیرها در پیام</b>
                    <span>شامل نام کالا، ویژگی‌ها (رنگ، سایز و...) و تعداد هر ردیف</span>
                  </div>
                  <label class="rh-switch"><input type="checkbox" id="setTgOrderShowItems" checked><span></span></label>
                </div>

                <div class="stg-row">
                  <div class="stg-info">
                    <b>نمایش نشانی کامل و کد پستی گیرنده در پیام</b>
                    <span>مناسب گروه‌های واحد بسته‌بندی و ارسال مرسولات</span>
                  </div>
                  <label class="rh-switch"><input type="checkbox" id="setTgOrderShowAddress" checked><span></span></label>
                </div>
              </div>
            </section>

            <!-- Card 3: Low-Stock & Out-of-Stock Radar (Item 3) -->
            <section class="card stg-card">
              <div class="stg-card-head">
                <div class="stg-ic" data-tone="amber">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                </div>
                <div>
                  <h3>۳. رادار هوشمند کمبود و اتمام موجودی انبار</h3>
                  <p>پایش خودکار موجودی محصولات ساده و تک‌تک متغیرها پس از هر سفارش</p>
                </div>
              </div>

              <div class="stg-body">
                <div class="stg-row">
                  <div class="stg-info">
                    <b>فعال‌سازی رادار هشدار موجودی در تلگرام</b>
                    <span>بررسی لحظه‌ای موجودی محصولات و متغیرها در زمان ثبت سفارش و تغییرات انبار</span>
                  </div>
                  <label class="rh-switch"><input type="checkbox" id="setTgStockAlerts" checked><span></span></label>
                </div>

                <div class="stg-row">
                  <div class="stg-info">
                    <b>آستانه هشدار کمبود موجودی (تعداد)</b>
                    <span>اگر موجودی محصول یا متغیر به کمتر از این عدد برسد هشدار «رو به اتمام» ارسال می‌شود (مثلاً ۵ عدد)</span>
                  </div>
                  <div class="stg-ctl" style="min-width:120px">
                    <input type="number" id="setTgLowStockThreshold" class="rh-ctl-input num" min="1" max="999" value="5" style="text-align:center;font-weight:700">
                  </div>
                </div>

                <div class="stg-row">
                  <div class="stg-info">
                    <b>ارسال پیام «⚠️ هشدار کمبود موجودی» (زیر حد آستانه)</b>
                    <span>اعلان زودهنگام پیش از تمام شدن کامل کالا یا سایز/رنگ پرفروش</span>
                  </div>
                  <label class="rh-switch"><input type="checkbox" id="setTgAlertLowStock" checked><span></span></label>
                </div>

                <div class="stg-row">
                  <div class="stg-info">
                    <b>ارسال پیام «🚨 هشدار اتمام موجودی» (رسیدن به صفر)</b>
                    <span>اعلان فوری ناموجود شدن محصول یا متغیر همراه با لینک ویرایش مستقیم موجودی</span>
                  </div>
                  <label class="rh-switch"><input type="checkbox" id="setTgAlertOutOfStock" checked><span></span></label>
                </div>
              </div>
            </section>

            <!-- Card 4: Scheduled Daily / Weekly / Monthly Reports (Item 4) -->
            <section class="card stg-card">
              <div class="stg-card-head">
                <div class="stg-ic" data-tone="indigo">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19V9M10 19V5M16 19v-6M22 19H2"/></svg>
                </div>
                <div>
                  <h3>۴. گزارش‌های خودکار فروش در تلگرام (روزانه / هفتگی / ماهانه)</h3>
                  <p>می‌توانید هر یک از بازه‌ها را به‌تنهایی، دوتایی یا هر سه را هم‌زمان فعال کنید</p>
                </div>
              </div>

              <div class="stg-body">
                <div class="stg-row">
                  <div class="stg-info">
                    <b>📊 گزارش روزانه فروش</b>
                    <span>ارسال خلاصه عملکرد هر روز در ساعت مشخص‌شده</span>
                  </div>
                  <label class="rh-switch"><input type="checkbox" id="setTgRepDaily"><span></span></label>
                </div>

                <div class="stg-row">
                  <div class="stg-info">
                    <b>📈 گزارش هفتگی فروش (جمعه‌ها)</b>
                    <span>ارسال جمع‌بندی ۷ روز گذشته در پایان هر هفته شمسی</span>
                  </div>
                  <label class="rh-switch"><input type="checkbox" id="setTgRepWeekly"><span></span></label>
                </div>

                <div class="stg-row">
                  <div class="stg-info">
                    <b>🗓 گزارش ماهانه فروش (پایان هر ماه شمسی)</b>
                    <span>ارسال کارنامه کامل فروش، میانگین سبد و پرفروش‌ترین کالاهای ماه</span>
                  </div>
                  <label class="rh-switch"><input type="checkbox" id="setTgRepMonthly"><span></span></label>
                </div>

                <div class="stg-row">
                  <div class="stg-info">
                    <b>ساعت ارسال خودکار گزارش‌ها</b>
                    <span>بر اساس ساعت محلی تنظیم‌شده در وردپرس (تهران)</span>
                  </div>
                  <div class="stg-ctl" style="min-width:150px">
                    <select id="setTgRepHour" class="rh-ctl-input num">
                      <?php for ( $h = 0; $h <= 23; $h++ ) : ?>
                        <option value="<?php echo (int) $h; ?>" <?php echo 22 === $h ? 'selected' : ''; ?>>ساعت <?php echo esc_html( sprintf( '%02d:00', $h ) ); ?></option>
                      <?php endfor; ?>
                    </select>
                  </div>
                </div>
              </div>

              <div class="stg-foot">
                <span class="muted">تمام بخش‌های ربات تلگرام با یک کلیک ذخیره می‌شوند.</span>
                <button type="submit" class="btn primary">ذخیره تنظیمات تلگرام</button>
              </div>
            </section>
          </div>

          <!-- Side Column: Quick Guide, Instant Senders & Group Commands -->
          <aside class="stg-side">
            <section class="card stg-card">
              <div class="stg-card-head">
                <div>
                  <h3>ارسال دستی و تست فوری</h3>
                  <p>تست فرمت پیام سفارش یا ارسال فوری گزارش به گروه</p>
                </div>
              </div>
              <div class="stg-body">
                <div class="stg-block" style="display:flex;flex-direction:column;gap:8px">
                  <span class="stg-lbl" style="margin:0">تست فرمت پیام سفارش جدید:</span>
                  <button type="button" class="btn primary" id="tgSendSampleOrderBtn" style="width:100%;justify-content:center">
                    ارسال آخرین سفارش به تلگرام ✈️
                  </button>
                </div>
                <div class="stg-block" style="display:flex;flex-direction:column;gap:8px">
                  <span class="stg-lbl" style="margin:0">ارسال کارنامه فروش:</span>
                  <select id="tgManualReportPeriod" class="rh-ctl-input">
                    <option value="daily">گزارش امروز (روزانه)</option>
                    <option value="weekly">گزارش ۷ روز اخیر (هفتگی)</option>
                    <option value="monthly">گزارش ۳۰ روز اخیر (ماهانه)</option>
                  </select>
                  <button type="button" class="btn" id="tgSendReportNowBtn" style="width:100%;justify-content:center">
                    ارسال فوری گزارش به تلگرام ↗
                  </button>
                </div>
              </div>
            </section>

            <section class="card stg-card">
              <div class="stg-card-head">
                <div>
                  <h3>دستورات تعاملی ربات در گروه</h3>
                  <p>اعضای گروه می‌توانند مستقیماً این دستورات را بفرستند</p>
                </div>
              </div>
              <div class="stg-body stg-shortcuts">
                <div><span>آمار و فروش امروز</span><kbd dir="ltr">/today</kbd></div>
                <div><span>سفارش‌های منتظر اقدام</span><kbd dir="ltr">/pending</kbd></div>
                <div><span>کالاهای کم‌موجود / ناموجود</span><kbd dir="ltr">/lowstock</kbd></div>
                <div><span>مشاهده سفارش با کد</span><kbd dir="ltr">/order 123</kbd></div>
                <div><span>راهنمای دستورات ربات</span><kbd dir="ltr">/help</kbd></div>
              </div>
            </section>

            <section class="card stg-card">
              <div class="stg-card-head">
                <div>
                  <h3>راهنمای اتصال در ۳ گام</h3>
                  <p>بدون نیاز به ساخت ربات برای هر سایت</p>
                </div>
              </div>
              <div class="stg-body">
                <div class="stg-block muted" style="display:flex;flex-direction:column;gap:8px;line-height:1.7">
                  <div><b style="color:var(--ink)">۱.</b> ربات رسمی رصدخانه را به گروه تلگرام تیم خود اضافه کنید و دسترسی ادمین بدهید.</div>
                  <div><b style="color:var(--ink)">۲.</b> داخل گروه دستور <code dir="ltr" style="color:var(--accent-ink);font-weight:700">/token</code> را بفرستید تا ربات توکن اختصاصی گروه را بسازد.</div>
                  <div><b style="color:var(--ink)">۳.</b> توکن را در کادر بالا قرار داده و دکمه <b>«سینک و ارسال پیام تست»</b> را بزنید.</div>
                </div>
              </div>
            </section>
          </aside>
        </form>
      </section>

      <!-- ==================== SETTINGS SECTION ==================== -->
      <section id="section-settings" class="app-section">
        <div class="pagehead">
          <div>
            <h1>تنظیمات</h1>
            <p>پیکربندی میز کار رصدخانه، اعلان‌ها، برچسب پستی و الگوهای یادداشت</p>
          </div>
          <div class="acts">
            <span id="rhSettingsMsg" class="muted"></span>
            <button type="submit" form="rhSettingsForm" class="btn primary">ذخیره تنظیمات</button>
          </div>
        </div>

        <form id="rhSettingsForm" class="stg-layout">
          <!-- Main Settings Column -->
          <div class="stg-col">
            <!-- Group 1: Workspace & Table Behavior -->
            <section class="card stg-card">
              <div class="stg-card-head">
                <div class="stg-ic" data-tone="rose">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M9 10v10"/></svg>
                </div>
                <div>
                  <h3>میز کار و جدول سفارش‌ها</h3>
                  <p>نحوه نمایش لیست سفارش‌ها، رفتار کلیک و یکپارچگی با منوی پیشخوان</p>
                </div>
              </div>

              <div class="stg-body">
                <div class="stg-row">
                  <div class="stg-info">
                    <b>تعداد پیش‌فرض سفارش در هر صفحه</b>
                    <span>مشخص می‌کند در هر صفحه از جدول خلاصه سفارش‌ها چند ردیف بارگذاری شود</span>
                  </div>
                  <div class="stg-ctl">
                    <select id="setPerPage" class="rh-ctl-input">
                      <option value="8">۸ سفارش</option>
                      <option value="12">۱۲ سفارش</option>
                      <option value="20">۲۰ سفارش</option>
                      <option value="50">۵۰ سفارش</option>
                    </select>
                  </div>
                </div>

                <div class="stg-row">
                  <div class="stg-info">
                    <b>رفتار کلیک روی ردیف سفارش</b>
                    <span>انتخاب کنید با کلیک روی هر سفارش ابتدا کشوی خلاصه سریع باز شود یا صفحه کامل سفارش</span>
                  </div>
                  <div class="stg-ctl">
                    <select id="setOrderClickMode" class="rh-ctl-input">
                      <option value="drawer">باز شدن منوی کناری (خلاصه سریع)</option>
                      <option value="page">باز شدن صفحه اختصاصی سفارش</option>
                    </select>
                  </div>
                </div>

                <div class="stg-row">
                  <div class="stg-info">
                    <b>تراکم فشرده جدول به‌صورت پیش‌فرض</b>
                    <span>فاصله عمودی ردیف‌ها را کمتر می‌کند تا سفارش‌های بیشتری بدون اسکرول در صفحه جا شوند</span>
                  </div>
                  <label class="rh-switch"><input type="checkbox" id="setCompact"><span></span></label>
                </div>

                <div class="stg-row">
                  <div class="stg-info">
                    <b>جایگزینی خودکار صفحه سفارشات ووکامرس</b>
                    <span>هدایت خودکار لینک‌های سفارشات پیش‌فرض ووکامرس به محیط مدرن رصدخانه</span>
                  </div>
                  <label class="rh-switch"><input type="checkbox" id="setReplaceWcMenu" checked><span></span></label>
                </div>
              </div>
            </section>

            <!-- Group 2: Live Sync & Notifications -->
            <section class="card stg-card">
              <div class="stg-card-head">
                <div class="stg-ic" data-tone="amber">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 00-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
                </div>
                <div>
                  <h3>پایش زنده و اعلان سفارش جدید</h3>
                  <p>به‌روزرسانی خودکار فهرست سفارش‌ها و هشدار صوتی هنگام ثبت خرید جدید</p>
                </div>
              </div>

              <div class="stg-body">
                <div class="stg-row">
                  <div class="stg-info">
                    <b>به‌روزرسانی خودکار در پس‌زمینه (هر ۶۰ ثانیه)</b>
                    <span>زمانی که پنل رصدخانه باز است، سفارش‌ها و آمار جدید را بدون نیاز به رفرش صفحه دریافت می‌کند</span>
                  </div>
                  <label class="rh-switch"><input type="checkbox" id="setAutoRefresh"><span></span></label>
                </div>

                <div class="stg-row">
                  <div class="stg-info">
                    <b>اعلان صوتی و چشمک عنوان تب مرورگر</b>
                    <span>پخش زنگ ملایم هنگام ثبت سفارش تازه (در حالت رفرش خودکار)</span>
                  </div>
                  <div class="stg-ctl-inline">
                    <button type="button" class="btn" id="testSoundBtn" style="height:30px;padding:0 11px;font-size:11.5px">تست صدا ♪</button>
                    <label class="rh-switch"><input type="checkbox" id="setSoundAlert" checked><span></span></label>
                  </div>
                </div>
              </div>
            </section>

            <!-- Group 3: Shipping Label & Sender Info -->
            <section class="card stg-card">
              <div class="stg-card-head">
                <div class="stg-ic" data-tone="emerald">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 9h6M7 13h10"/></svg>
                </div>
                <div>
                  <h3>مشخصات فرستنده در چاپ فاکتور و برچسب پستی</h3>
                  <p>اطلاعات فروشگاه شما که در بخش «فرستنده» روی برچسب مرسوله و فاکتور چاپ می‌شود</p>
                </div>
              </div>

              <div class="stg-body">
                <div class="stg-grid-2">
                  <div class="stg-field">
                    <label class="stg-lbl" for="setSenderPhone">شماره تماس فرستنده (فروشگاه)</label>
                    <input type="text" id="setSenderPhone" class="rh-ctl-input num" dir="ltr" style="text-align:right" placeholder="مثلاً ۰۲۱۸۸۰۰۰۰۰۰">
                  </div>
                  <div class="stg-field">
                    <label class="stg-lbl" for="setSenderAddress">نشانی فرستنده</label>
                    <input type="text" id="setSenderAddress" class="rh-ctl-input" placeholder="خالی بگذارید تا از آدرس ووکامرس خوانده شود…">
                  </div>
                </div>
              </div>
            </section>

            <!-- Group 4: Quick Note Templates -->
            <section class="card stg-card">
              <div class="stg-card-head" style="justify-content:space-between">
                <div style="display:flex;align-items:center;gap:12px">
                  <div class="stg-ic" data-tone="indigo">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
                  </div>
                  <div>
                    <h3>الگوهای آماده یادداشت سریع</h3>
                    <p>جملات پرتکرار برای درج یک‌کلیکی در بخش یادداشت‌های صفحه سفارش (هر سطر یک الگو)</p>
                  </div>
                </div>
                <button type="button" class="btn" id="resetQuickNotesBtn" style="height:30px;font-size:11.5px">بازگردانی پیش‌فرض</button>
              </div>

              <div class="stg-body">
                <div class="stg-block">
                  <textarea id="setQuickNotes" class="rh-ctl-input stg-textarea" rows="5" placeholder="هر الگوی آماده را در یک خط جداگانه بنویسید…"></textarea>
                </div>
              </div>

              <div class="stg-foot">
                <span class="muted">تغییرات بلافاصله در کل پنل اعمال می‌شوند.</span>
                <button type="submit" class="btn primary">ذخیره تمام تنظیمات</button>
              </div>
            </section>
          </div>

          <!-- Side Info & Shortcuts Column -->
          <aside class="stg-side">
            <section class="card stg-card">
              <div class="stg-card-head">
                <div>
                  <h3>فرم پیگیری مشتری</h3>
                  <p>تنظیمات ظاهری و فنی پیگیری سفارش به تب اختصاصی منتقل شده است</p>
                </div>
              </div>
              <div class="stg-body">
                <div class="stg-block">
                  <button type="button" class="btn" data-go-section="tracking" style="width:100%;justify-content:center">
                    باز کردن تنظیمات پیگیری سفارش ←
                  </button>
                </div>
              </div>
            </section>

            <section class="card stg-card">
              <div class="stg-card-head">
                <div>
                  <h3>میانبرهای صفحه‌کلید</h3>
                  <p>افزایش سرعت کار روزمره اپراتور</p>
                </div>
              </div>
              <div class="stg-body stg-shortcuts">
                <div><span>جست‌وجوی سریع در صفحه فعال</span><kbd>/</kbd></div>
                <div><span>بستن کشو، مودال یا تقویم باز</span><kbd>Esc</kbd></div>
              </div>
            </section>

            <section class="card stg-card">
              <div class="stg-card-head">
                <div>
                  <h3>درباره رصدخانه</h3>
                  <p>نسخه <?php echo esc_html( RASADKHANEH_VERSION ); ?></p>
                </div>
              </div>
              <div class="stg-body">
                <div class="stg-block muted" style="line-height:1.75">
                  سازگار با جداول پرسرعت سفارشات ووکامرس (HPOS)، حالت سنتی وردپرس، فونت وزیرمتن آفلاین و موتور تاریخ شمسی داخلی بدون وابستگی خارجی.
                </div>
              </div>
            </section>
          </aside>
        </form>
      </section>

      </div>
    </main>
  </div>
</div>

<!-- ==================== FLOATING PORTALS, MODALS & DRAWERS ==================== -->

<!-- Bulk Action Bar -->
<div class="bulk" id="bulk" role="status">
  <span class="sel num" id="bulkCount">۰ سفارش</span>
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

<div class="toast" id="toast" role="status" aria-live="polite">
  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
  <span id="toastMsg"></span>
</div>
</div>
</div>
