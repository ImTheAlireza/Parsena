/**
 * Sandbox network adapter: jQuery.ajax is answered locally, so the product
 * console code runs exactly as shipped without a WordPress backend.
 * Only OTP 12345 is simulated; nothing is saved or sent.
 */
// Demo adapter: no network, backend or credentials. Only OTP 12345 is simulated.
var ashnaAdminParams={ajaxUrl:'demo://ajax',nonce:'demo'};
// A local file chooser replaces the WordPress media library for visual previews.
var wp={media:function(){var selected,callback;return {on:function(event,fn){if(event==='select')callback=fn},open:function(){var input=document.createElement('input');input.type='file';input.accept='image/*';input.onchange=function(){if(!input.files[0])return;selected=URL.createObjectURL(input.files[0]);if(callback)callback()};input.click()},state:function(){return {get:function(){return {first:function(){return {toJSON:function(){return {url:selected}}}}}}}}}}};
(function($){
 function respond(opts){var d=$.Deferred(), data=opts.data||{};
  if(typeof data==='string'){data=Object.fromEntries(new URLSearchParams(data));}
  var a=data.action||'', msg='این عملیات در دمو شبیه‌سازی نمی‌شود و به سرور متصل نیست.';
  var r={success:false,data:{message:msg}};
  if(a==='ashna_refresh_session')r={success:true,data:{logged_in:false,nonce:'demo'}};
  if(a==='ashna_request_otp')r={success:true,data:{identifier:data.identifier,masked:data.identifier,message:'این فقط یک نمایش است؛ پیامی ارسال نشده.',debug_code:'12345',cooldown:30,is_new_user:false}};
  if(a==='ashna_verify_otp')r=data.code==='12345'?{success:true,data:{message:'تأیید نمایشی انجام شد؛ ورود واقعی انجام نشده است.'}}:{success:false,data:{message:'کد آزمایشی صحیح نیست. کد دمو 12345 است.'}};
  setTimeout(function(){if(opts.success)opts.success(r,'success',{});d.resolve(r,'success',{});if(opts.complete)opts.complete({},'success');},350);return d.promise();
 }
 $.ajax=function(a,b){return respond(typeof a==='string'?$.extend({url:a},b||{}):a||{});};
 $.post=function(url,data,cb){return respond({url:url,data:data,success:cb});};
})(jQuery);
