<?php
/**
 * Logistics Center & Multi-Provider Bridge Section Template.
 *
 * @package Rasadkhaneh
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
      <!-- ==================== LOGISTICS CENTER & MULTI-PROVIDER BRIDGE ==================== -->
      <section id="section-logistics" class="app-section" aria-label="مرکز لجستیک">
        <div class="pagehead">
          <div>
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
              <h1>مرکز لجستیک و پل‌های ارسال</h1>
              <span class="logi-mode-badge" id="logiModeBadge">در حال بررسی…</span>
            </div>
            <p>صف آماده‌سازی سفارش‌ها، صدور آنی و دسته‌ای بارکد (تاپین، ای‌تیپاکس، پستکس، سورناپست)، هماهنگی با آمادست، چاپ مانیفست و پایش مرسولات</p>
          </div>
          <div class="acts">
            <button type="button" class="btn" id="logiRefreshBtn">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 11a8 8 0 10-2.3 5.7M20 5v6h-6"/></svg>
              به‌روزرسانی
            </button>
            <button type="button" class="btn" id="logiPrintManifestBtn">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2"/><rect x="7" y="14" width="10" height="7" rx="1"/></svg>
              چاپ مانیفست تحویل
            </button>
            <button type="button" class="btn" id="logiExportCsvBtn">خروجی CSV مانیفست</button>
          </div>
        </div>

        <div class="logi-kpis">
          <div class="logi-kpi">
            <span>صف صدور بارکد (بدون مرسوله)</span>
            <b class="num" id="logiKpiQueue">—</b>
          </div>
          <div class="logi-kpi is-ok">
            <span>بارکد صادرشده امروز</span>
            <b class="num" id="logiKpiToday">—</b>
          </div>
          <div class="logi-kpi">
            <span>مرسوله‌های در مسیر</span>
            <b class="num" id="logiKpiTransit">—</b>
          </div>
          <div class="logi-kpi">
            <span>تحویل‌شده به مشتری</span>
            <b class="num" id="logiKpiDelivered">—</b>
          </div>
        </div>

        <div class="card logi-card">
          <div class="logi-bar">
            <div class="logi-tabs" id="logiTabs" role="tablist">
              <button type="button" class="logi-tab active" data-logi-tab="queue" role="tab" aria-selected="true">صف صدور بارکد</button>
              <button type="button" class="logi-tab" data-logi-tab="shipments" role="tab" aria-selected="false">پایش مرسوله‌ها و مانیفست</button>
              <button type="button" class="logi-tab" data-logi-tab="finance" role="tab" aria-selected="false">مالی و تعرفه ارسال</button>
              <button type="button" class="logi-tab" data-logi-tab="bridge" id="logiTabBridgeBtn" role="tab" aria-selected="false">تنظیمات پل‌های ارسال</button>
            </div>
            <div class="logi-search-wrap" id="logiSearchWrap">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/></svg>
              <input type="search" id="logiSearchInput" class="rh-ctl-input" placeholder="جستجوی شماره سفارش، مشتری، شهر یا بارکد…" autocomplete="off">
            </div>
          </div>

          <!-- TAB 1: Dispatch Queue -->
          <div class="logi-pane active" data-logi-pane="queue">
            <div class="logi-bulk-bar" id="logiBulkBar" hidden>
              <span><b class="num" id="logiSelCount">۰</b> سفارش انتخاب شده</span>
              <button type="button" class="btn primary" id="logiBatchIssueBtn">صدور بارکد دسته‌ای</button>
            </div>
            <div class="logi-tbl-wrap">
              <table class="logi-tbl">
                <thead>
                  <tr>
                    <th style="width:36px"><input type="checkbox" id="logiCheckAll" aria-label="انتخاب همه"></th>
                    <th>سفارش</th>
                    <th>مشتری و مقصد</th>
                    <th>وزن بسته (گرم)</th>
                    <th>سرویس ارسال</th>
                    <th>کرایه دریافتی / تخمینی</th>
                    <th style="text-align:left">عملیات</th>
                  </tr>
                </thead>
                <tbody id="logiQueueBody">
                  <tr><td colspan="7" class="logi-empty">در حال بارگذاری صف ارسال…</td></tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- TAB 2: Shipments & Live Tracking -->
          <div class="logi-pane" data-logi-pane="shipments">
            <div class="logi-tbl-wrap">
              <table class="logi-tbl">
                <thead>
                  <tr>
                    <th>سفارش</th>
                    <th>گیرنده و مقصد</th>
                    <th>پل / سرویس و بارکد رهگیری</th>
                    <th>وزن</th>
                    <th>وضعیت مرسوله</th>
                    <th style="text-align:left">عملیات</th>
                  </tr>
                </thead>
                <tbody id="logiShipmentsBody">
                  <tr><td colspan="6" class="logi-empty">هنوز مرسوله‌ای ثبت نشده است.</td></tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- TAB 3: Shipping Finance -->
          <div class="logi-pane" data-logi-pane="finance">
            <div class="logi-fin-summary" id="logiFinSummary"></div>
            <div class="logi-tbl-wrap">
              <table class="logi-tbl">
                <thead>
                  <tr>
                    <th>سفارش</th>
                    <th>گیرنده و شهر</th>
                    <th>سرویس</th>
                    <th>وزن</th>
                    <th>دریافتی از مشتری</th>
                    <th>هزینه ارسال</th>
                    <th>تراز ارسال</th>
                  </tr>
                </thead>
                <tbody id="logiFinanceBody">
                  <tr><td colspan="7" class="logi-empty">داده‌ای برای نمایش وجود ندارد.</td></tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- TAB 4: Multi-Provider Bridge Settings -->
          <div class="logi-pane" data-logi-pane="bridge">
            <form id="logiBridgeForm" class="logi-bridge-form">
              <div class="logi-plugins-bar" id="logiPluginsBar">
                <span class="logi-plugins-title">افزونه‌های حمل‌ونقل شناسایی‌شده روی سایت:</span>
                <div class="logi-plugins-chips" id="logiPluginsChips"></div>
              </div>

              <div class="logi-bridge-cols">
                <div class="logi-bridge-col">
                  <div class="logi-settings-card">
                <div class="logi-field">
                  <label for="logiProvider">پل / سرویس‌دهنده فعال صدور بارکد</label>
                  <select id="logiProvider" class="rh-ctl-input">
                    <option value="sandbox">حالت آزمایشی (Sandbox — تست صدور بارکد، مانیفست و رهگیری بدون وب‌سرویس)</option>
                    <option value="tapin">تاپین (پیشخوان مجازی پست — وب‌سرویس رسمی REST بدون نیاز به قرارداد پست)</option>
                    <option value="tipax">ای‌تیپاکس (سامانه رسمی تیپاکس — API v3 با احراز هویت JWT)</option>
                    <option value="postex">پستکس (تجمیع‌کننده پست، تیپاکس و چاپار — API v1 با x-api-key)</option>
                    <option value="sorenapost">سورناپست (اتصال مستقیم گیت‌وی پست یا آداپتور افزونه سورناپست)</option>
                  </select>
                </div>
                <div class="logi-form-grid-3">
                  <div class="logi-field">
                    <label for="logiDefaultService">سرویس ارسال پیش‌فرض</label>
                    <select id="logiDefaultService" class="rh-ctl-input">
                      <option value="pishtaz">پست پیشتاز</option>
                      <option value="sefareshi">پست سفارشی</option>
                      <option value="tipax">تیپاکس</option>
                      <option value="chapar">چاپار</option>
                    </select>
                  </div>
                  <div class="logi-field">
                    <label for="logiOriginCity" title="برای تطبیق کد شهر در تیپاکس و پستکس">شهر مبدأ فروشگاه</label>
                    <input type="text" id="logiOriginCity" class="rh-ctl-input" value="تهران" placeholder="مثلاً: تهران">
                  </div>
                  <div class="logi-field">
                    <label for="logiDefaultWeight" title="برای محصولات بدون وزن">وزن پیش‌فرض بسته (گرم)</label>
                    <input type="number" id="logiDefaultWeight" class="rh-ctl-input num" min="50" max="30000" value="500">
                  </div>
                </div>
              </div>

                  <div class="logi-checks">
                    <label class="rh-wiz-chk"><input type="checkbox" id="logiEnableInsurance" checked> <span>فعال‌سازی بیمه مرسولات</span></label>
                    <label class="rh-wiz-chk"><input type="checkbox" id="logiEnableCod"> <span>پشتیبانی از ارسال پس‌کرایه / پرداخت در محل (COD)</span></label>
                    <label class="rh-wiz-chk"><input type="checkbox" id="logiNotifyCustomer" checked> <span>ارسال خودکار کد رهگیری برای مشتری (یادداشت + پیامک) پس از صدور</span></label>
                    <label class="rh-wiz-chk"><input type="checkbox" id="logiAutoComplete"> <span>تغییر خودکار وضعیت سفارش به «تکمیل‌شده» پس از صدور بارکد</span></label>
                  </div>
                </div>

                <div class="logi-bridge-col">
                  <!-- SANDBOX PANEL -->
                  <div class="logi-api-box" id="logiBoxSandbox">
                    <h4>حالت آزمایشی (Sandbox) فعال است</h4>
                    <p class="logi-hint" style="margin-bottom:0">در این حالت صدور بارکد، ثبت مانیفست و استعلام وضعیت به‌صورت شبیه‌سازی‌شده انجام می‌شود و نیازی به کلید وب‌سرویس یا کسر اعتبار از پنل پستی نیست. برای اتصال به درگاه واقعی، از کادر سمت راست پل مورد نظر خود (تاپین، ای‌تیپاکس، پستکس یا سورناپست) را انتخاب کنید.</p>
                  </div>

                  <!-- TAPIN PANEL -->
              <div class="logi-api-box" id="logiBoxTapin" hidden>
                <h4>تنظیمات وب‌سرویس تاپین (api.tapin.ir)</h4>
                <p class="logi-hint">توکن وب‌سرویس و شناسه فروشگاه (<code>shop_id</code>) را از پنل پیشخوان مجازی تاپین ← بخش تنظیمات API دریافت کنید. بارکد ۲۴ رقمی رسمی پست بلافاصله پس از ثبت صادر می‌شود.</p>
                <div class="logi-form-grid">
                  <div class="logi-field logi-span-2">
                    <label for="logiTapinToken">توکن وب‌سرویس تاپین (Authorization Token)</label>
                    <input type="password" id="logiTapinToken" class="rh-ctl-input" dir="ltr" style="text-align:left;font-family:monospace" placeholder="توکن وب‌سرویس تاپین را وارد کنید" autocomplete="new-password">
                  </div>
                  <div class="logi-field">
                    <label for="logiTapinShopId">شناسه فروشگاه در تاپین (shop_id)</label>
                    <input type="text" id="logiTapinShopId" class="rh-ctl-input" dir="ltr" style="text-align:left;font-family:monospace" placeholder="مثلاً: a1b2c3d4-...">
                  </div>
                  <div class="logi-field">
                    <label for="logiTapinBoxId">شناسه سایز کارتن پیش‌فرض (box_id)</label>
                    <input type="number" id="logiTapinBoxId" class="rh-ctl-input num" min="1" max="20" value="1">
                  </div>
                </div>
              </div>

              <!-- E-TIPAX PANEL -->
              <div class="logi-api-box" id="logiBoxTipax" hidden>
                <h4>تنظیمات وب‌سرویس رسمی ای‌تیپاکس (API v3)</h4>
                <p class="logi-hint">نام کاربری، رمز عبور و API Key اختصاصی را از پنل حقوقی/تجاری ای‌تیپاکس دریافت کنید. توکن JWT به‌صورت خودکار کش و در صورت انقضا تمدید می‌شود.</p>
                <div class="logi-form-grid">
                  <div class="logi-field">
                    <label for="logiTipaxEnv">محیط وب‌سرویس تیپاکس</label>
                    <select id="logiTipaxEnv" class="rh-ctl-input">
                      <option value="production">عملیاتی (omapi.tipax.ir)</option>
                      <option value="sandbox">تست / سندباکس (omtestapi.tipax.ir)</option>
                    </select>
                  </div>
                  <div class="logi-field">
                    <label for="logiTipaxUser">نام کاربری ای‌تیپاکس</label>
                    <input type="text" id="logiTipaxUser" class="rh-ctl-input" dir="ltr" style="text-align:left" autocomplete="off">
                  </div>
                  <div class="logi-field">
                    <label for="logiTipaxPass">رمز عبور ای‌تیپاکس</label>
                    <input type="password" id="logiTipaxPass" class="rh-ctl-input" dir="ltr" style="text-align:left" placeholder="رمز عبور حساب تیپاکس" autocomplete="new-password">
                  </div>
                  <div class="logi-field">
                    <label for="logiTipaxApiKey">کلید اختصاصی (API Key)</label>
                    <input type="password" id="logiTipaxApiKey" class="rh-ctl-input" dir="ltr" style="text-align:left;font-family:monospace" placeholder="API Key تیپاکس" autocomplete="new-password">
                  </div>
                  <div class="logi-field">
                    <label for="logiTipaxPackType">نوع بسته‌بندی پیش‌فرض</label>
                    <select id="logiTipaxPackType" class="rh-ctl-input">
                      <option value="20">بسته / کارتن (PackType 20)</option>
                      <option value="10">پاکت (PackType 10)</option>
                    </select>
                  </div>
                  <div class="logi-field">
                    <label for="logiTipaxPayType">نحوه تسویه کرایه تیپاکس</label>
                    <select id="logiTipaxPayType" class="rh-ctl-input">
                      <option value="10">اعتباری فرستنده (کسر از کیف پول)</option>
                      <option value="20">پس‌کرایه (پرداخت توسط گیرنده)</option>
                      <option value="40">نقدی در مبدأ (فرستنده)</option>
                      <option value="30">پرداخت در محل (COD)</option>
                    </select>
                  </div>
                </div>
              </div>

              <!-- POSTEX PANEL -->
              <div class="logi-api-box" id="logiBoxPostex" hidden>
                <h4>تنظیمات وب‌سرویس پستکس (API v1)</h4>
                <p class="logi-hint">کلید دسترسی <code>x-api-key</code> را از پنل پستکس ← بخش توسعه‌دهندگان دریافت کنید. پستکس امکان ثبت مرسوله روی پست، تیپاکس و چاپار همراه با لینک مستقیم برچسب PDF را فراهم می‌کند.</p>
                <div class="logi-form-grid">
                  <div class="logi-field">
                    <label for="logiPostexEnv">محیط وب‌سرویس پستکس</label>
                    <select id="logiPostexEnv" class="rh-ctl-input">
                      <option value="production">عملیاتی (api.postex.ir)</option>
                      <option value="staging">آزمایشی (staging.api.postex.ir)</option>
                    </select>
                  </div>
                  <div class="logi-field">
                    <label for="logiPostexCourier">کوریر پیش‌فرض در پستکس</label>
                    <select id="logiPostexCourier" class="rh-ctl-input">
                      <option value="IRAN_POST">شرکت ملی پست (پیشتاز / سفارشی)</option>
                      <option value="TIPAX">تیپاکس</option>
                      <option value="CHAPAR">چاپار</option>
                    </select>
                  </div>
                  <div class="logi-field logi-span-2">
                    <label for="logiPostexApiKey">کلید دسترسی پستکس (x-api-key)</label>
                    <input type="password" id="logiPostexApiKey" class="rh-ctl-input" dir="ltr" style="text-align:left;font-family:monospace" placeholder="کلید x-api-key پستکس را وارد کنید" autocomplete="new-password">
                  </div>
                </div>
              </div>

              <!-- SORENAPOST PANEL -->
              <div class="logi-api-box" id="logiBoxSorenapost" hidden>
                <h4>تنظیمات پل سورناپست (گیت‌وی پست)</h4>
                <div class="logi-ip-banner" style="margin-bottom:12px">
                  <div>
                    <b>آدرس IP سرور شما جهت ثبت (Whitelist) در پیشخوان پستی سورناپست:</b>
                    <span class="muted">در زمان فعال‌سازی وب‌سرویس تولید بارکد، این IP را در اختیار کارشناس سورناپست قرار دهید.</span>
                  </div>
                  <div class="logi-ip-chip">
                    <code id="logiServerIp">—</code>
                    <button type="button" class="btn" id="logiCopyIpBtn">کپی IP</button>
                  </div>
                </div>

                <div class="logi-form-grid" style="margin-bottom:12px">
                  <div class="logi-field">
                    <label for="logiMode">نحوه اتصال سورناپست</label>
                    <select id="logiMode" class="rh-ctl-input">
                      <option value="direct_api">اتصال مستقیم وب‌سرویس گیت‌وی سورناپست (API)</option>
                      <option value="plugin_adapter">اتصال خودکار به افزونه نصب‌شده سورناپست</option>
                    </select>
                  </div>
                  <div class="logi-field">
                    <label for="logiPostOfficeCode">کد دفتر / مرکز پستی مبدأ</label>
                    <input type="text" id="logiPostOfficeCode" class="rh-ctl-input num" dir="ltr" style="text-align:left" placeholder="اختیاری">
                  </div>
                </div>

                <div id="logiDirectApiBox">
                  <div class="logi-form-grid">
                    <div class="logi-field logi-span-2">
                      <label for="logiApiBaseUrl">آدرس پایه وب‌سرویس (Gateway Endpoint URL)</label>
                      <input type="url" id="logiApiBaseUrl" class="rh-ctl-input" dir="ltr" style="text-align:left;font-family:monospace" placeholder="https://gateway.post.ir/api">
                    </div>
                    <div class="logi-field">
                      <label for="logiApiUser">نام کاربری تولید بارکد</label>
                      <input type="text" id="logiApiUser" class="rh-ctl-input" dir="ltr" style="text-align:left" autocomplete="off">
                    </div>
                    <div class="logi-field">
                      <label for="logiApiPass">رمز عبور وب‌سرویس</label>
                      <input type="password" id="logiApiPass" class="rh-ctl-input" dir="ltr" style="text-align:left" placeholder="در صورت عدم تغییر خالی بگذارید" autocomplete="new-password">
                    </div>
                    <div class="logi-field logi-span-2">
                      <label for="logiApiToken">توکن Bearer / کلید API (در صورت نیاز گیت‌وی)</label>
                      <input type="password" id="logiApiToken" class="rh-ctl-input" dir="ltr" style="text-align:left;font-family:monospace" placeholder="اختیاری — در صورت عدم تغییر خالی بگذارید" autocomplete="new-password">
                    </div>
                  </div>
                </div>

                <div class="logi-plugin-note" id="logiPluginBox" hidden style="margin-top:10px">
                  <b id="logiPluginStatus">در حال بررسی افزونه سورناپست…</b>
                  <p>در این حالت، رصدخانه به‌صورت خودکار بارکدهای ثبت‌شده توسط افزونه سورناپست را همگام‌سازی می‌کند و از طریق هوک <code>rasadkhaneh_sorenapost_plugin_issue</code> امکان صدور مستقیم دارد.</p>
                </div>
              </div>

                </div>
              </div>

              <div class="logi-form-acts">
                <button type="button" class="btn" id="logiTestConnBtn">تست اتصال پل فعال</button>
                <button type="submit" class="btn primary" id="logiSaveBridgeBtn">ذخیره تنظیمات پل ارسال</button>
              </div>
            </form>
          </div>
        </div>
      </section>
