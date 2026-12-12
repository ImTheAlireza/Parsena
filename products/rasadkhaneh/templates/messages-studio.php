<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- ==================== SECTION: ADVANCED MESSAGE EDITOR ==================== -->
<section class="app-section" id="section-messages" aria-label="مدیریت پیام‌ها">
  <div class="msg-studio-shell">
    <!-- Top Studio Header (Matches Print Studio Polish) -->
    <div class="msg-head">
      <div class="msg-head-title">
        <h1>مدیریت پیام‌ها</h1>
        <p>ویرایش و شخصی‌سازی متن پیام‌های پیام‌رسان‌ها و پیامک‌های خودکار مشتری با پیش‌نمایش زنده</p>
      </div>

      <!-- Segmented Category Switcher (Unified with Print Studio) -->
      <div class="msg-seg-switcher" role="tablist" aria-label="فیلتر دسته پیام‌ها">
        <button type="button" class="msg-seg-btn is-active" data-msg-group="all" role="tab" aria-selected="true">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
          <span>همه قالب‌ها</span>
        </button>
        <button type="button" class="msg-seg-btn" data-msg-group="messenger" role="tab" aria-selected="false">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/></svg>
          <span>پیام‌رسان‌ها</span>
        </button>
        <button type="button" class="msg-seg-btn" data-msg-group="sms" role="tab" aria-selected="false">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
          <span>پیامک مشتری</span>
        </button>
      </div>

      <!-- Studio Actions -->
      <div class="msg-head-acts">
        <button type="button" class="btn" id="msgResetBtn" title="بازگردانی قالب فعلی به متن پیش‌فرض">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 109-9 9.75 9.75 0 00-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
          <span>بازگردانی پیش‌فرض</span>
        </button>
        <button type="button" class="btn primary" id="msgSaveBtn">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
          <span>ذخیره تغییرات</span>
        </button>
      </div>
    </div>

    <!-- Main 3-Part Workspace: Template List | Editor | Live Preview -->
    <div class="msg-studio-grid is-loading" id="msgStudioGrid">
      <div class="msg-loading-overlay" id="msgLoadingOverlay" aria-live="polite">
        <div class="msg-loading-box">
          <span class="msg-loading-spinner" aria-hidden="true"></span>
          <b>در حال بارگذاری قالب‌های پیام…</b>
          <span>لطفاً چند لحظه صبر کنید</span>
        </div>
      </div>
      <!-- Right Column: Template Picker -->
      <aside class="card msg-list-card" aria-label="فهرست قالب‌های پیام">
        <div class="msg-list-head">
          <span>قالب‌های پیام</span>
          <span class="msg-list-count" id="msgListCount">۷ قالب</span>
        </div>
        <div class="msg-tpl-list" id="msgTplList"></div>
      </aside>

      <!-- Middle Column: Editor & Variable Chips -->
      <div class="card msg-editor-card">
        <div class="msg-editor-head">
          <div>
            <h3 id="msgEditorTitle">در حال بارگذاری…</h3>
            <p id="msgEditorDesc">متن پیش‌فرض قالب به‌صورت خودکار بارگذاری می‌شود.</p>
          </div>
          <span class="msg-state-pill" id="msgCustomBadge" hidden>شخصی‌سازی‌شده</span>
        </div>

        <!-- Formatting & Emoji Toolbar -->
        <div class="msg-toolbar" id="msgToolbar">
          <div class="msg-tb-group" id="msgHtmlTools">
            <button type="button" class="msg-tb-btn" data-wrap-open="<b>" data-wrap-close="</b>" title="ضخیم (Bold)"><b>B</b></button>
            <button type="button" class="msg-tb-btn" data-wrap-open="<i>" data-wrap-close="</i>" title="کج (Italic)"><i>I</i></button>
            <button type="button" class="msg-tb-btn" data-wrap-open="<code>" data-wrap-close="</code>" title="کد / کپی آسان">&lt;/&gt;</button>
            <button type="button" class="msg-tb-btn" data-insert="--------------------------&#10;" title="خط جداکننده">—</button>
            <button type="button" class="msg-tb-btn" data-wrap-open="{{#if customer_note}}" data-wrap-close="{{/if}}" title="بلوک شرطی (نمایش در صورت داشتن مقدار)">شرط if</button>
          </div>
          <div class="msg-tb-emojis" aria-label="ایموجی‌های پرکاربرد">
            <button type="button" class="msg-em-btn" data-insert="🛍️ ">🛍️</button>
            <button type="button" class="msg-em-btn" data-insert="📦 ">📦</button>
            <button type="button" class="msg-em-btn" data-insert="🧾 ">🧾</button>
            <button type="button" class="msg-em-btn" data-insert="💳 ">💳</button>
            <button type="button" class="msg-em-btn" data-insert="📍 ">📍</button>
            <button type="button" class="msg-em-btn" data-insert="📞 ">📞</button>
            <button type="button" class="msg-em-btn" data-insert="✅ ">✅</button>
            <button type="button" class="msg-em-btn" data-insert="⚠️ ">⚠️</button>
            <button type="button" class="msg-em-btn" data-insert="🚚 ">🚚</button>
          </div>
        </div>

        <!-- Dynamic Variable Chips -->
        <div class="msg-vars-box">
          <div class="msg-vars-lbl">متغیرهای پویا (با کلیک در محل مکان‌نما درج می‌شود):</div>
          <div class="msg-vars-chips" id="msgVarChips"></div>
        </div>

        <!-- Textarea -->
        <div class="msg-textarea-wrap">
          <textarea id="msgEditorTextarea" class="rh-ctl-input msg-textarea" rows="13" spellcheck="false" placeholder="متن پیام را اینجا ویرایش کنید…"></textarea>
        </div>

        <div class="msg-editor-foot">
          <div class="msg-stats-bar" id="msgStatsBar"></div>
          <span class="msg-hint-inline">در ایتا، روبیکا و پیامک، تگ‌های HTML به‌طور خودکار به متن ساده تمیز تبدیل می‌شوند.</span>
        </div>
      </div>

      <!-- Left Column: Live Preview & Test Dispatch -->
      <div class="card msg-preview-card">
        <div class="msg-preview-head">
          <h4>پیش‌نمایش زنده</h4>
          <div class="msg-preview-modes" id="msgPreviewModes">
            <button type="button" class="msg-pm-btn is-active" data-preview-mode="html">تلگرام / بله</button>
            <button type="button" class="msg-pm-btn" data-preview-mode="plain">ایتا / روبیکا</button>
          </div>
        </div>

        <div class="msg-order-bar">
          <label for="msgPreviewOrderSelect">پیش‌نمایش با:</label>
          <select id="msgPreviewOrderSelect" class="rh-ctl-input"></select>
        </div>

        <div class="msg-preview-stage" id="msgPreviewStage">
          <div class="msg-bubble-wrap">
            <div class="msg-bubble-sender" id="msgPreviewSender">تلگرام / بله</div>
            <div class="msg-bubble" id="msgPreviewBubble"></div>
            <div class="msg-bubble-time">الان ✓✓</div>
          </div>
        </div>

        <div class="msg-test-box">
          <div class="msg-test-row" id="msgSmsTestRow" hidden>
            <input type="tel" id="msgTestPhone" class="rh-ctl-input" dir="ltr" placeholder="09123456789" style="flex:1">
          </div>
          <button type="button" class="btn" id="msgSendTestBtn" style="width:100%">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/></svg>
            <span>ارسال آزمایشی با این متن</span>
          </button>
          <div class="msg-test-feedback" id="msgTestFeedback"></div>
        </div>
      </div>
    </div>
  </div>
</section>
