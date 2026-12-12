<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- ==================== UNIFIED PRINT STUDIO SECTION ==================== -->
<section id="section-print-studio" class="app-section" aria-label="استودیو چاپ">
  <div class="ps-shell">
    <!-- Top Studio Header -->
    <div class="ps-head">
      <div class="ps-head-title">
        <h1>استودیو چاپ</h1>
      </div>

      <!-- 3-in-1 Document Switcher -->
      <div class="ps-doc-switcher" id="psDocSwitcher" role="tablist" aria-label="انتخاب نوع سند چاپی">
        <button type="button" class="ps-doc-btn active" role="tab" aria-selected="true" data-ps-doc="thermal">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M5 3v18l2.5-1.5L10 21l2-1.5L14 21l2.5-1.5L19 21V3l-2.5 1.5L14 3l-2 1.5L10 3 7.5 4.5 5 3z"/><path d="M9 8h6M9 12h6M9 16h4"/></svg>
          <span>فیش حرارتی</span>
          <span class="ps-dirty-dot" data-dirty-doc="thermal" hidden></span>
        </button>
        <button type="button" class="ps-doc-btn" role="tab" aria-selected="false" data-ps-doc="label">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 9h6M7 13h10M7 16h4"/></svg>
          <span>برچسب پستی</span>
          <span class="ps-dirty-dot" data-dirty-doc="label" hidden></span>
        </button>
        <button type="button" class="ps-doc-btn" role="tab" aria-selected="false" data-ps-doc="invoice">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h4"/></svg>
          <span>فاکتور فروش</span>
          <span class="ps-dirty-dot" data-dirty-doc="invoice" hidden></span>
        </button>
        <button type="button" class="ps-doc-btn" role="tab" aria-selected="false" data-ps-doc="certificate">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>
          <span>گواهی ارسال تصویری</span>
          <span class="ps-dirty-dot" data-dirty-doc="certificate" hidden></span>
        </button>
      </div>

      <!-- Studio Actions -->
      <div class="ps-head-acts">
        <button type="button" class="btn ps-icon-btn" id="psExportJsonBtn" title="خروجی JSON تنظیمات چاپ" aria-label="خروجی JSON">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12M8 11l4 4 4-4M4 20h16"/></svg>
        </button>
        <button type="button" class="btn ps-icon-btn" id="psImportJsonBtn" title="ورودی JSON تنظیمات چاپ" aria-label="ورودی JSON">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15V3M8 7l4-4 4 4M4 20h16"/></svg>
        </button>
        <input type="file" id="psImportFileInput" accept="application/json,.json" hidden>
        <button type="button" class="btn" id="psResetBtn" title="بازگردانی تب فعلی به پیش‌فرض">بازگردانی</button>
        <button type="button" class="btn" id="psDownloadCertBtn" hidden>
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          پیش‌نمایش و دانلود PNG
        </button>
        <button type="button" class="btn" id="psTestPrintBtn">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2"/><rect x="7" y="14" width="10" height="7" rx="1"/></svg>
          چاپ آزمایشی
        </button>
        <button type="button" class="btn primary" id="psSaveBtn">
          <span>ذخیره تغییرات</span>
        </button>
      </div>
    </div>

    <!-- Main 2-Pane Workspace -->
    <div class="ps-workspace">
      <!-- Right Pane: Categorized Inspector -->
      <aside class="card ps-inspector" aria-label="تنظیمات قالب چاپ">
        <!-- Quick Starter Presets -->
        <div class="ps-preset-wrap">
          <div class="ps-preset-lbl">قالب‌های آماده:</div>
          <div class="ps-preset-strip" id="psPresetStrip"></div>
        </div>

        <!-- 4 Consistent Inspector Tabs -->
        <div class="ps-insp-tabs" id="psInspTabs" role="tablist">
          <button type="button" class="ps-insp-tab active" role="tab" aria-selected="true" data-ps-tab="paper">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h8M8 11h8M8 15h5"/></svg>
            <span>کاغذ</span>
          </button>
          <button type="button" class="ps-insp-tab" role="tab" aria-selected="false" data-ps-tab="brand">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-6 9 6v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><path d="M9 22V12h6v10"/></svg>
            <span>برند</span>
          </button>
          <button type="button" class="ps-insp-tab" role="tab" aria-selected="false" data-ps-tab="blocks">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="4" rx="1"/><rect x="3" y="10" width="18" height="4" rx="1"/><rect x="3" y="16" width="18" height="4" rx="1"/></svg>
            <span>بلوک‌ها</span>
          </button>
          <button type="button" class="ps-insp-tab" role="tab" aria-selected="false" data-ps-tab="style">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.93 0 1.65-.75 1.65-1.69 0-.43-.18-.83-.44-1.12-.29-.29-.44-.65-.44-1.13a1.64 1.64 0 011.67-1.67h1.99c3.05 0 5.55-2.5 5.55-5.55C21.97 6.01 17.46 2 12 2z"/></svg>
            <span>ظاهر</span>
          </button>
        </div>

        <!-- Scrollable Dynamic Controls -->
        <div class="ps-insp-body" id="psInspectorBody"></div>
      </aside>

      <!-- Left Pane: Interactive Live Preview Canvas -->
      <div class="card ps-canvas-pane">
        <!-- Canvas Toolbar -->
        <div class="ps-canvas-bar">
          <div class="ps-canvas-data">
            <select id="psOrderPicker" class="rh-ctl-input ps-order-select" aria-label="انتخاب سفارش پیش‌نمایش">
              <option value="sample">سفارش نمونه پیش‌فرض (#۴۸۲۱)</option>
            </select>
            <label class="ps-pill-chk" title="شبیه‌سازی سفارش پس‌کرایه (پرداخت در محل)">
              <input type="checkbox" id="psToggleCod">
              <span>پس‌کرایه (COD)</span>
            </label>
            <label class="ps-pill-chk" title="نمایش پیش‌نمایش چاپ گروهی چند سفارش">
              <input type="checkbox" id="psToggleBatch">
              <span>چندبرگی</span>
            </label>
            <label class="ps-pill-chk" title="نمایش خطوط حاشیه امن چاپ">
              <input type="checkbox" id="psToggleGuides">
              <span>حاشیه امن</span>
            </label>
          </div>

          <div class="ps-zoom-ctl" role="group" aria-label="بزرگ‌نمایی پیش‌نمایش">
            <button type="button" class="ps-zoom-btn" id="psZoomOutBtn" title="کوچک‌نمایی">−</button>
            <span class="ps-zoom-val num" id="psZoomVal">۱۰۰٪</span>
            <button type="button" class="ps-zoom-btn" id="psZoomInBtn" title="بزرگ‌نمایی">+</button>
            <button type="button" class="ps-zoom-btn fit" id="psZoomFitBtn" title="تناسب با صفحه">تناسب</button>
          </div>
        </div>

        <!-- Interactive Drafting Stage -->
        <div class="ps-canvas-viewport" id="psCanvasViewport">
          <div class="ps-canvas-hint">
            <span>برای ویرایش سریع هر بخش، مستقیماً روی آن در پیش‌نمایش کلیک کنید</span>
            <span class="ps-paper-dim-pill num" id="psPaperDimBadge">۸۰mm</span>
          </div>
          <div class="ps-stage-scaler" id="psStageScaler">
            <div class="ps-paper-frame" id="psPaperFrame">
              <style id="psPreviewStyle"></style>
              <div id="psPreviewMount"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
