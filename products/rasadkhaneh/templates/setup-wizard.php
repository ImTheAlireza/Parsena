<?php
/**
 * Quick Setup Wizard Modal Template for Rasadkhaneh.
 * Rendered only for users with 'rh_manage_settings'.
 *
 * @package Rasadkhaneh
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="rh-wiz-modal" id="rhWizardModal" role="dialog" aria-modal="true" aria-labelledby="rhWizTitle" hidden>
  <div class="rh-wiz-backdrop" data-wiz-close></div>
  <div class="rh-wiz-dialog">
    <!-- Top Header -->
    <div class="rh-wiz-head">
      <div class="rh-wiz-brand">
        <div class="rh-wiz-ic">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
        </div>
        <div>
          <h2 id="rhWizTitle">ویزارد راه‌اندازی سریع رصدخانه</h2>
          <p>تنظیمات کلیدی فروشگاه را در کمتر از ۲ دقیقه آماده کنید</p>
        </div>
      </div>
      <button type="button" class="icon-btn" id="rhWizCloseBtn" data-wiz-close aria-label="بستن ویزارد">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
      </button>
    </div>

    <!-- 5-Step Progress Rail -->
    <div class="rh-wiz-steps" id="rhWizSteps" role="tablist" aria-label="مراحل راه‌اندازی">
      <button type="button" class="rh-wiz-step active" data-wiz-step="1" role="tab" aria-selected="true">
        <span class="rh-wiz-num num">۱</span>
        <span class="rh-wiz-lbl">هویت فروشگاه</span>
      </button>
      <button type="button" class="rh-wiz-step" data-wiz-step="2" role="tab" aria-selected="false">
        <span class="rh-wiz-num num">۲</span>
        <span class="rh-wiz-lbl">پیگیری و میز کار</span>
      </button>
      <button type="button" class="rh-wiz-step" data-wiz-step="3" role="tab" aria-selected="false">
        <span class="rh-wiz-num num">۳</span>
        <span class="rh-wiz-lbl">پیام‌رسان و پیامک</span>
      </button>
      <button type="button" class="rh-wiz-step" data-wiz-step="4" role="tab" aria-selected="false">
        <span class="rh-wiz-num num">۴</span>
        <span class="rh-wiz-lbl">چاپ و فیش</span>
      </button>
      <button type="button" class="rh-wiz-step" data-wiz-step="5" role="tab" aria-selected="false">
        <span class="rh-wiz-num num">۵</span>
        <span class="rh-wiz-lbl">جمع‌بندی</span>
      </button>
    </div>

    <!-- Body Panes -->
    <div class="rh-wiz-body">
      <!-- STEP 1: Store Identity -->
      <div class="rh-wiz-pane active" data-wiz-pane="1">
        <div class="rh-wiz-pane-head">
          <h3>هویت و اطلاعات فرستنده فروشگاه</h3>
          <p>این اطلاعات به صورت خودکار روی فاکتور فروش، برچسب پستی و فیش حرارتی نمایش داده می‌شود.</p>
        </div>

        <div class="rh-wiz-logo-row">
          <div class="rh-wiz-logo-preview" id="wizLogoPreview">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>
          </div>
          <div class="rh-wiz-logo-meta">
            <b>لوگوی فروشگاه</b>
            <span>فرمت PNG یا SVG با پس‌زمینه شفاف بهترین خروجی چاپی را دارد</span>
            <div class="rh-wiz-logo-acts">
              <button type="button" class="btn" id="wizPickLogoBtn">انتخاب از کتابخانه رسانه</button>
              <button type="button" class="btn" id="wizRemoveLogoBtn" hidden>حذف لوگو</button>
            </div>
          </div>
          <input type="hidden" id="wizLogoId" value="0">
          <input type="hidden" id="wizLogoUrl" value="">
        </div>

        <div class="rh-wiz-grid-2">
          <div class="rh-wiz-field">
            <label for="wizStoreName">نام فروشگاه</label>
            <input type="text" id="wizStoreName" class="rh-ctl-input" placeholder="مثلاً فروشگاه آنلاین آشنا">
          </div>
          <div class="rh-wiz-field">
            <label for="wizPhone">تلفن پشتیبانی / فرستنده</label>
            <input type="text" id="wizPhone" class="rh-ctl-input num" dir="ltr" style="text-align:right" placeholder="021-88001234 یا 0912...">
          </div>
          <div class="rh-wiz-field">
            <label for="wizPostcode">کد پستی فرستنده</label>
            <input type="text" id="wizPostcode" class="rh-ctl-input num" dir="ltr" style="text-align:right" placeholder="۱۰ رقمی (اختیاری)">
          </div>
          <div class="rh-wiz-field rh-wiz-span-2">
            <label for="wizAddress">آدرس کامل فرستنده (جهت درج روی برچسب پستی و فاکتور)</label>
            <textarea id="wizAddress" class="rh-ctl-input" rows="2" placeholder="استان، شهر، خیابان، پلاک، واحد..."></textarea>
          </div>
        </div>
      </div>

      <!-- STEP 2: Tracking Page & Workspace -->
      <div class="rh-wiz-pane" data-wiz-pane="2">
        <div class="rh-wiz-pane-head">
          <h3>برگه پیگیری سفارش و تجربه میز کار</h3>
          <p>برگه پیگیری اختصاصی برای مشتریان بسازید و نحوه باز شدن سفارش‌ها در پنل را انتخاب کنید.</p>
        </div>

        <div class="rh-wiz-card-box">
          <div class="rh-wiz-card-top">
            <div>
              <b>برگه پیگیری سفارش مشتری</b>
              <p>مشتری با شماره سفارش و موبایل می‌تواند وضعیت و کد رهگیری مرسوله را ببیند.</p>
            </div>
            <button type="button" class="btn primary" id="wizCreateTrackPageBtn">ساخت خودکار برگه</button>
          </div>
          <div class="rh-wiz-track-row">
            <select id="wizTrackingPageId" class="rh-ctl-input"></select>
            <a href="#" target="_blank" rel="noopener noreferrer" class="btn" id="wizTrackPageLink" hidden>مشاهده برگه ↗</a>
          </div>
          <div class="rh-wiz-toggles">
            <label class="rh-wiz-chk">
              <input type="checkbox" id="wizTrackingMyAccount" checked>
              <span>نمایش باکس پیگیری و کد رهگیری در صفحه «حساب کاربری» مشتری</span>
            </label>
            <label class="rh-wiz-chk">
              <input type="checkbox" id="wizTrackingInvoice" checked>
              <span>اجازه مشاهده و چاپ فاکتور توسط مشتری در برگه پیگیری</span>
            </label>
          </div>
        </div>

        <div class="rh-wiz-grid-2" style="margin-top:12px">
          <div class="rh-wiz-field">
            <label for="wizClickMode">نحوه باز شدن جزئیات سفارش با کلیک</label>
            <select id="wizClickMode" class="rh-ctl-input">
              <option value="drawer">کشوی سریع کنار صفحه (پیشنهادی)</option>
              <option value="page">صفحه کامل جزئیات سفارش</option>
            </select>
          </div>
          <div class="rh-wiz-field" style="justify-content:flex-end">
            <label class="rh-wiz-chk" style="margin-top:22px">
              <input type="checkbox" id="wizSoundAlert" checked>
              <span>پخش صدای اعلان هنگام ثبت سفارش جدید</span>
            </label>
          </div>
        </div>
      </div>

      <!-- STEP 3: Messengers & SMS -->
      <div class="rh-wiz-pane" data-wiz-pane="3">
        <div class="rh-wiz-pane-head">
          <h3>اعلان تیمی در پیام‌رسان و پیامک مشتری <span class="rh-wiz-opt-badge">اختیاری</span></h3>
          <p>در صورت تمایل، کانال اطلاع‌رسانی سفارش‌های جدید را وصل کنید یا این مرحله را رد کنید.</p>
        </div>

        <div class="rh-wiz-field">
          <label>پیام‌رسان تیم فروش</label>
          <div class="rh-wiz-pills" id="wizMessengerPills">
            <button type="button" class="rh-wiz-pill active" data-wiz-ms="none">فعلاً غیرفعال</button>
            <button type="button" class="rh-wiz-pill" data-wiz-ms="telegram">تلگرام</button>
            <button type="button" class="rh-wiz-pill" data-wiz-ms="bale">بله</button>
            <button type="button" class="rh-wiz-pill" data-wiz-ms="eitaa">ایتا</button>
            <button type="button" class="rh-wiz-pill" data-wiz-ms="rubika">روبیکا</button>
          </div>
        </div>

        <div class="rh-wiz-ms-box" id="wizMsFields" hidden>
          <div class="rh-wiz-field" data-wiz-ms-group="telegram" hidden>
            <label for="wizTgToken">توکن گروه تلگرام (دریافتی با دستور <code>/token</code>)</label>
            <input type="text" id="wizTgToken" class="rh-ctl-input num" dir="ltr" style="text-align:left;font-family:monospace" placeholder="SBT1....">
          </div>
          <div class="rh-wiz-field" data-wiz-ms-group="bale" hidden>
            <label for="wizBaleToken">توکن گروه بله (دریافتی با دستور <code>/token</code>)</label>
            <input type="text" id="wizBaleToken" class="rh-ctl-input num" dir="ltr" style="text-align:left;font-family:monospace" placeholder="SBB1....">
          </div>
          <div class="rh-wiz-grid-2" data-wiz-ms-group="eitaa" hidden>
            <div class="rh-wiz-field">
              <label for="wizEitaaToken">توکن ایتایار</label>
              <input type="text" id="wizEitaaToken" class="rh-ctl-input num" dir="ltr" style="text-align:left;font-family:monospace" placeholder="bot...">
            </div>
            <div class="rh-wiz-field">
              <label for="wizEitaaChat">شناسه کانال / Chat ID</label>
              <input type="text" id="wizEitaaChat" class="rh-ctl-input num" dir="ltr" style="text-align:left" placeholder="بدون @">
            </div>
          </div>
          <div class="rh-wiz-grid-2" data-wiz-ms-group="rubika" hidden>
            <div class="rh-wiz-field">
              <label for="wizRubikaToken">توکن ربات روبیکا</label>
              <input type="text" id="wizRubikaToken" class="rh-ctl-input num" dir="ltr" style="text-align:left;font-family:monospace" placeholder="توکن ربات">
            </div>
            <div class="rh-wiz-field">
              <label for="wizRubikaChat">شناسه چت (b0...)</label>
              <input type="text" id="wizRubikaChat" class="rh-ctl-input num" dir="ltr" style="text-align:left" placeholder="b0...">
            </div>
          </div>
          <p class="rh-wiz-hint">تنظیمات پیشرفته (تاپیک‌ها، گزارش روزانه و هشدار موجودی) بعداً از بخش «پیام‌رسان‌ها» قابل ویرایش است.</p>
        </div>

        <div class="rh-wiz-card-box" style="margin-top:12px">
          <div class="rh-wiz-grid-2">
            <div class="rh-wiz-field">
              <label for="wizSmsDriver">سرویس پیامک به مشتری (کد رهگیری و وضعیت فیش)</label>
              <select id="wizSmsDriver" class="rh-ctl-input">
                <option value="none">غیرفعال</option>
                <option value="pwoosms">افزونه پیامک ووکامرس فارسی (پیشنهادی)</option>
                <option value="ippanel">IPPanel / فراز اس‌ام‌اس</option>
                <option value="kavenegar">کاوه‌نگار</option>
                <option value="melipayamak">ملی‌پیامک</option>
                <option value="webhook">وب‌هوک اختصاصی</option>
              </select>
            </div>
            <div class="rh-wiz-field" id="wizSmsSenderWrap" hidden>
              <label for="wizSmsSender">شماره خط ارسال‌کننده</label>
              <input type="text" id="wizSmsSender" class="rh-ctl-input num" dir="ltr" style="text-align:left" placeholder="3000...">
            </div>
          </div>
          <div class="rh-wiz-field" id="wizSmsKeyWrap" style="margin-top:8px" hidden>
            <label for="wizSmsApiKey">کلید API پیامک</label>
            <input type="text" id="wizSmsApiKey" class="rh-ctl-input num" dir="ltr" style="text-align:left;font-family:monospace" placeholder="API Key">
          </div>
        </div>
      </div>

      <!-- STEP 4: Print & Card-to-Card -->
      <div class="rh-wiz-pane" data-wiz-pane="4">
        <div class="rh-wiz-pane-head">
          <h3>قالب چاپ پیش‌فرض و پرداخت کارت‌به‌کارت</h3>
          <p>نوع چاپ پرکاربرد روزانه را انتخاب کنید تا دکمه چاپ سریع در لیست سفارش‌ها با آن هماهنگ شود.</p>
        </div>

        <div class="rh-wiz-print-grid" id="wizPrintGrid">
          <button type="button" class="rh-wiz-print-card active" data-wiz-print="invoice">
            <b>فاکتور فروش A4 / A5</b>
            <span>مناسب پرینترهای اداری و فاکتور رسمی</span>
          </button>
          <button type="button" class="rh-wiz-print-card" data-wiz-print="thermal_80">
            <b>فیش حرارتی ۸۰ میلی‌متری</b>
            <span>مناسب پرینترهای فیش‌زن رومیزی</span>
          </button>
          <button type="button" class="rh-wiz-print-card" data-wiz-print="thermal_58">
            <b>فیش حرارتی ۵۸ میلی‌متری</b>
            <span>مناسب فیش‌زن‌های جمع‌وجور</span>
          </button>
          <button type="button" class="rh-wiz-print-card" data-wiz-print="label">
            <b>برچسب پستی ۱۰×۱۵</b>
            <span>مناسب لیبل‌زن بسته‌بندی و ارسال</span>
          </button>
        </div>

        <div class="rh-wiz-card-box" style="margin-top:12px">
          <div class="rh-wiz-toggles" style="margin-top:0">
            <label class="rh-wiz-chk">
              <input type="checkbox" id="wizAutoMarkPrinted" checked>
              <span>علامت‌گذاری خودکار سفارش به عنوان «چاپ‌شده» پس از چاپ</span>
            </label>
            <label class="rh-wiz-chk">
              <input type="checkbox" id="wizC2cEnabled">
              <span>فعال‌سازی درگاه پرداخت کارت‌به‌کارت و بررسی فیش واریزی در رصدخانه</span>
            </label>
          </div>
          <p class="rh-wiz-hint" id="wizC2cHint" hidden>شماره کارت‌ها و متن راهنما را می‌توانید پس از اتمام ویزارد در بخش «تنظیمات ← کارت‌به‌کارت» اضافه کنید.</p>
        </div>
      </div>

      <!-- STEP 5: Summary & Finish -->
      <div class="rh-wiz-pane" data-wiz-pane="5">
        <div class="rh-wiz-done-hero">
          <div class="rh-wiz-done-ic">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
          </div>
          <h3>همه‌چیز آماده است!</h3>
          <p>خلاصه تنظیمات انتخابی شما را بررسی کنید و برای ذخیره نهایی، روی «تکمیل راه‌اندازی» بزنید.</p>
        </div>

        <div class="rh-wiz-summary" id="wizSummaryList"></div>

        <div class="rh-wiz-next-links" id="wizNextLinks">
          <button type="button" class="btn" id="wizGoRolesBtn">مدیریت اعضای تیم و سطوح دسترسی</button>
          <button type="button" class="btn" id="wizGoPrintBtn">سفارشی‌سازی دقیق‌تر در استودیو چاپ</button>
        </div>
      </div>
    </div>

    <!-- Bottom Footer -->
    <div class="rh-wiz-foot">
      <button type="button" class="btn" id="wizSkipBtn">فعلاً رد شود</button>
      <span class="rh-wiz-counter num" id="wizStepCounter">مرحله ۱ از ۵</span>
      <div class="rh-wiz-foot-acts">
        <button type="button" class="btn" id="wizPrevBtn" hidden>مرحله قبل</button>
        <button type="button" class="btn primary" id="wizNextBtn">مرحله بعد</button>
        <button type="button" class="btn primary" id="wizFinishBtn" hidden>تکمیل راه‌اندازی و ذخیره</button>
      </div>
    </div>
  </div>
</div>
