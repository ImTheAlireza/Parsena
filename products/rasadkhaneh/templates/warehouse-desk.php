<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
      <!-- ==================== SECTION: WAREHOUSE DESK & SCANNER ==================== -->
      <section class="app-section" id="section-warehouse">
        <div class="pagehead">
          <div>
            <h1>میز انبار و اسکنر</h1>
            <p>اسکن سریع بارکد، انبارگردانی، بسته‌بندی سفارش‌ها و دفتر کل موجودی</p>
          </div>
          <div class="acts">
            <button type="button" class="btn is-active" id="whSoundToggleBtn" aria-pressed="true" title="بوق تایید و خطای اسکنر">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 010 7.07"/><path d="M19.07 4.93a10 10 0 010 14.14"/></svg>
              <span>صدای بوق: روشن</span>
            </button>
            <button type="button" class="btn" id="whRefreshBtn">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 11-2.64-6.36"/><polyline points="21 3 21 9 15 9"/></svg>
              بروزرسانی
            </button>
          </div>
        </div>

        <!-- Centered Scanner Command Hub -->
        <div class="card wh-hero" id="whHero" data-mode="in">
          <div class="wh-hero-inner">
            <div class="wh-hero-top">
              <div class="wh-modes" role="tablist" aria-label="حالت اسکنر">
                <button type="button" class="wh-mode-btn active" data-wh-mode="in"><span class="wh-dot is-in"></span>ورود کالا (+)</button>
                <button type="button" class="wh-mode-btn" data-wh-mode="out"><span class="wh-dot is-out"></span>خروج کالا (−)</button>
                <button type="button" class="wh-mode-btn" data-wh-mode="set"><span class="wh-dot is-set"></span>شمارش دقیق (=)</button>
                <button type="button" class="wh-mode-btn" data-wh-mode="lookup"><span class="wh-dot is-look"></span>فقط استعلام</button>
              </div>
              <button type="button" class="wh-ready-pill" id="whFocusScannerBtn" title="فوکوس فوری روی اسکنر (F2)">
                <span class="wh-pulse"></span>
                <span>اسکنر آماده · کلید میانبر F2</span>
              </button>
            </div>

            <form id="whScanForm" class="wh-dock" autocomplete="off">
              <div class="wh-dock-ico" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 5v14M7 5v14M11 5v14M15 5v14M19 5v14M21 5v14"/></svg>
              </div>

              <input type="text" id="whScanInput" class="wh-dock-input" dir="rtl" placeholder="بارکد، SKU یا کد کالا را اسکن یا وارد کنید و Enter بزنید…">

              <div class="wh-dock-qty" id="whScanQtyWrap">
                <span id="whScanQtyLabel">تعداد</span>
                <button type="button" class="wh-qbtn" id="whQtyMinus" aria-label="کاهش تعداد">−</button>
                <input type="number" id="whScanQty" class="wh-qin num" min="0" max="99999" value="1" aria-label="تعداد اسکن">
                <button type="button" class="wh-qbtn" id="whQtyPlus" aria-label="افزایش تعداد">+</button>
              </div>

              <button type="button" class="wh-dock-cam" id="whCamToggleBtn" title="اسکن بارکد با دوربین موبایل یا وب‌کم">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"/><circle cx="12" cy="13" r="4"/></svg>
                <span>دوربین</span>
              </button>

              <button type="submit" class="wh-dock-go" id="whScanSubmitBtn">ثبت ورود (+)</button>
            </form>

            <div class="wh-hero-foot">
              <div class="wh-hero-tools">
                <input type="text" id="whScanNote" class="wh-note-mini" placeholder="توضیح اختیاری (مثلاً: فاکتور خرید ۴۲)">
                <label class="wh-autolock">
                  <input type="checkbox" id="whAutoFocusChk" checked>
                  <span>قفل خودکار فوکوس روی اسکنر</span>
                </label>
              </div>
              <span class="wh-today-hint">تراکنش‌های امروز: <b class="num" id="whKpiToday">۰</b></span>
            </div>

            <!-- Camera Scanner Panel -->
            <div class="wh-cam-box" id="whCamBox" hidden>
              <div class="wh-cam-head">
                <div style="display:flex;align-items:center;gap:8px">
                  <span class="wh-cam-live-dot"></span>
                  <b>اسکنر دوربین زنده</b>
                  <span class="wh-cam-status" id="whCamStatus">در حال آماده‌سازی دوربین…</span>
                </div>
                <div style="display:flex;align-items:center;gap:6px">
                  <button type="button" class="btn" id="whCamFlipBtn">تغییر دوربین</button>
                  <button type="button" class="btn" id="whCamCloseBtn">بستن دوربین</button>
                </div>
              </div>
              <div class="wh-cam-stage">
                <video id="whCamVideo" playsinline muted autoplay></video>
                <div class="wh-cam-reticle" aria-hidden="true"><span></span></div>
              </div>
            </div>

            <!-- Last Scanned Spotlight / Variation Picker -->
            <div class="wh-spotlight" id="whSpotlight" hidden></div>
          </div>
        </div>

        <!-- Main Workspace Card -->
        <div class="card wh-main-card">
          <div class="wh-bar">
            <div class="wh-tabs" role="tablist">
              <button type="button" class="wh-tab active" data-wh-tab="inventory">
                موجودی و انبارگردانی <span class="wh-tab-cnt num" id="whTabInvCnt">—</span>
              </button>
              <button type="button" class="wh-tab" data-wh-tab="pack">
                بسته‌بندی سفارش <span class="wh-tab-cnt num" id="whTabPackCnt">—</span>
              </button>
              <button type="button" class="wh-tab" data-wh-tab="ledger">
                دفتر کل انبار <span class="wh-tab-cnt num" id="whTabLedgerCnt">—</span>
              </button>
            </div>

            <div class="wh-bar-right">
              <div class="wh-controls" id="whInvControls">
                <div class="wh-search-wrap">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
                  <input type="search" id="whSearchInput" class="rh-ctl-input" placeholder="جستجو نام کالا، SKU، بارکد…">
                </div>
              </div>

              <div class="wh-controls" id="whPackControls" hidden>
                <div class="wh-search-wrap">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
                  <input type="search" id="whPackSearch" class="rh-ctl-input" placeholder="شماره سفارش، نام مشتری یا موبایل…">
                </div>
                <button type="button" class="btn" id="whPackRefreshBtn">بروزرسانی صف</button>
              </div>

              <div class="wh-controls" id="whLedgerControls" hidden>
                <div class="wh-search-wrap">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
                  <input type="search" id="whLedgerSearch" class="rh-ctl-input" placeholder="جستجو در تراکنش‌ها…">
                </div>
                <button type="button" class="btn" id="whLedgerCsvBtn">خروجی CSV</button>
              </div>
            </div>
          </div>

          <!-- Dedicated Sub-bar for Inventory Filters -->
          <div class="wh-subbar" id="whInvSubbar">
            <div class="wh-filter-pills" id="whFilterPills">
              <button type="button" class="wh-pill active" data-wh-filter="all">همه (<span class="num" id="whKpiTotal">—</span>)</button>
              <button type="button" class="wh-pill" data-wh-filter="instock">موجود</button>
              <button type="button" class="wh-pill" data-wh-filter="low"><span class="wh-pill-dot is-warn"></span>کم‌موجود (<span class="num" id="whKpiLow">—</span>)</button>
              <button type="button" class="wh-pill" data-wh-filter="outofstock"><span class="wh-pill-dot is-danger"></span>ناموجود (<span class="num" id="whKpiOut">—</span>)</button>
              <button type="button" class="wh-pill" data-wh-filter="unmanaged">نامحدود</button>
            </div>
            <select id="whCatSelect" class="rh-ctl-input wh-cat-sel" aria-label="فیلتر دسته‌بندی">
              <option value="0">همه دسته‌بندی‌ها</option>
            </select>
          </div>

          <!-- Dedicated Sub-bar for Ledger Filters -->
          <div class="wh-subbar" id="whLedgerSubbar" hidden>
            <select id="whLedgerReason" class="rh-ctl-input wh-cat-sel" aria-label="فیلتر نوع عملیات">
              <option value="all">همه عملیات‌ها</option>
              <option value="scan_in">اسکن ورود</option>
              <option value="scan_out">اسکن خروج</option>
              <option value="audit">انبارگردانی</option>
              <option value="manual">ویرایش دستی</option>
              <option value="pack">بسته‌بندی سفارش</option>
              <option value="undo">بازگشت عملیات</option>
            </select>
            <span class="wh-today-hint">کل موجودی انبار: <b class="num" id="whKpiUnits">—</b></span>
          </div>

          <!-- TAB 1: Inventory Table -->
          <div class="wh-pane active" data-wh-pane="inventory">
            <div class="wh-batch-bar" id="whBatchAuditBar" hidden>
              <span><b class="num" id="whBatchDirtyCount">۰</b> ردیف ویرایش‌شده آماده ثبت انبارگردانی است</span>
              <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                <input type="text" id="whBatchAuditNote" class="rh-ctl-input" placeholder="توضیح انبارگردانی (اختیاری)" style="height:32px;width:220px;font-size:12px">
                <button type="button" class="btn" id="whBatchDiscardBtn">لغو تغییرات</button>
                <button type="button" class="btn primary" id="whBatchSaveBtn">ثبت یکجای انبارگردانی</button>
              </div>
            </div>
            <div class="wh-tbl-wrap">
              <table class="wh-tbl">
                <thead>
                  <tr>
                    <th>محصول / متغیر</th>
                    <th>SKU و بارکد</th>
                    <th>قیمت</th>
                    <th>وضعیت</th>
                    <th style="text-align:center">موجودی و اصلاح سریع</th>
                    <th style="text-align:left">عملیات</th>
                  </tr>
                </thead>
                <tbody id="whInventoryBody">
                  <tr><td colspan="6" class="wh-empty">در حال بارگذاری موجودی انبار…</td></tr>
                </tbody>
              </table>
            </div>
            <div class="wh-pager" id="whInvPager"></div>
          </div>

          <!-- TAB 2: Pick & Pack -->
          <div class="wh-pane" data-wh-pane="pack">
            <div class="wh-pack-grid">
              <div class="wh-pack-queue">
                <div class="wh-pack-col-head">
                  <b>صف سفارش‌های آماده بسته‌بندی</b>
                  <span class="num" id="whPackQueueCount">۰ سفارش</span>
                </div>
                <div class="wh-pack-list" id="whPackQueueList">
                  <div class="wh-empty">در حال بارگذاری صف بسته‌بندی…</div>
                </div>
              </div>
              <div class="wh-pack-bench" id="whPackBench">
                <div class="wh-pack-placeholder">
                  <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3.3 8.3L12 13l8.7-4.7M12 21v-8"/></svg>
                  <b>یک سفارش را از لیست سمت راست انتخاب کنید</b>
                  <p>یا شماره سفارش را در نوار اسکنر بالا وارد / اسکن کنید تا اقلام آن برای کنترل بسته‌بندی باز شود.</p>
                </div>
              </div>
            </div>
          </div>

          <!-- TAB 3: Stock Ledger -->
          <div class="wh-pane" data-wh-pane="ledger">
            <div class="wh-tbl-wrap">
              <table class="wh-tbl">
                <thead>
                  <tr>
                    <th>تاریخ و ساعت</th>
                    <th>محصول</th>
                    <th>نوع عملیات</th>
                    <th>موجودی قبلی ← جدید</th>
                    <th>تغییر</th>
                    <th>کاربر و توضیح</th>
                  </tr>
                </thead>
                <tbody id="whLedgerBody">
                  <tr><td colspan="6" class="wh-empty">تراکنشی ثبت نشده است.</td></tr>
                </tbody>
              </table>
            </div>
            <div class="wh-pager" id="whLedgerPager"></div>
          </div>
        </div>

        <!-- Barcode Label Print Modal -->
        <div class="wh-modal-backdrop" id="whLabelModal" hidden>
          <div class="wh-modal" role="dialog" aria-modal="true" aria-labelledby="whLabelModalTitle">
            <div class="wh-modal-head">
              <b id="whLabelModalTitle">چاپ لیبل بارکد محصول</b>
              <button type="button" class="btn wh-ic-btn" id="whLabelCloseBtn" aria-label="بستن">✕</button>
            </div>
            <div class="wh-modal-body">
              <div class="wh-label-preview-stage" id="whLabelPreview"></div>
              <div class="wh-label-opts">
                <div class="wh-field">
                  <label for="whLabelSize">اندازه لیبل</label>
                  <select id="whLabelSize" class="rh-ctl-input">
                    <option value="50x30">رول حرارتی ۵۰×۳۰ میلی‌متر (استاندارد)</option>
                    <option value="40x20">رول حرارتی ۴۰×۲۰ میلی‌متر (کوچک)</option>
                    <option value="60x40">رول حرارتی ۶۰×۴۰ میلی‌متر (بزرگ)</option>
                    <option value="a4">برگه A4 (شبکه ۳ ستونه)</option>
                  </select>
                </div>
                <div class="wh-field">
                  <label for="whLabelCopies">تعداد چاپ (نسخه)</label>
                  <input type="number" id="whLabelCopies" class="rh-ctl-input num" min="1" max="100" value="1">
                </div>
              </div>
              <div class="wh-label-chks">
                <label class="wh-autolock"><input type="checkbox" id="whLabelShowStore" checked><span>نام فروشگاه</span></label>
                <label class="wh-autolock"><input type="checkbox" id="whLabelShowPrice" checked><span>قیمت محصول</span></label>
                <label class="wh-autolock"><input type="checkbox" id="whLabelShowVar" checked><span>مشخصات متغیر</span></label>
              </div>
            </div>
            <div class="wh-modal-foot">
              <button type="button" class="btn" id="whLabelCancelBtn">انصراف</button>
              <button type="button" class="btn primary" id="whLabelPrintBtn">چاپ لیبل‌ها</button>
            </div>
          </div>
        </div>
      </section>
