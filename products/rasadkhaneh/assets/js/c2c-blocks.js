/* WooCommerce Checkout Blocks registration for Rasadkhaneh Card-to-Card */
(() => {
  'use strict';
  if (!window.wc || !window.wc.wcBlocksRegistry || !window.wc.wcSettings || !window.wp || !window.wp.element) return;
  const { registerPaymentMethod } = window.wc.wcBlocksRegistry;
  const { getSetting } = window.wc.wcSettings;
  const { createElement } = window.wp.element;
  const { decodeEntities } = window.wp.htmlEntities || { decodeEntities: s => s };

  const data = getSetting('rasadkhaneh_c2c_data', {});
  const label = decodeEntities(data.title || 'پرداخت کارت‌به‌کارت');

  const Content = () => createElement(
    'p',
    { className: 'rh-checkout-c2c-desc', dir: 'rtl', style: { textAlign: 'right', margin: 0 } },
    decodeEntities(data.description || 'پس از ثبت سفارش، شماره کارت و فرم ارسال تصویر فیش واریزی برای شما نمایش داده می‌شود.')
  );

  registerPaymentMethod({
    name: 'rasadkhaneh_c2c',
    label,
    content: createElement(Content, null),
    edit: createElement(Content, null),
    canMakePayment: () => true,
    ariaLabel: label,
    supports: { features: ['products'] },
  });
})();
