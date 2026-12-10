/**
 * Rasadkhaneh Unified Central Messenger Hub (Cloudflare Worker)
 * Supports both Telegram & Bale with 1-click Group Tokens + 2-way Inline Keyboards.
 *
 * Environment Variables (Settings -> Variables and Secrets in Cloudflare):
 * - BOT_TOKEN          : Telegram Bot Token from @BotFather
 * - BALE_BOT_TOKEN     : (Optional) Bale Bot Token from @BotFather on Bale
 * - HUB_SECRET         : Random strong secret string (e.g. 32+ chars) for signing Group Tokens
 * - TG_WEBHOOK_SECRET  : (Optional) Secret token set on Telegram setWebhook
 *
 * KV Namespace Binding (for Inline Keyboard 2-way status updates & group commands):
 * - RASADKHANEH_KV     : Cloudflare KV namespace binding
 */

const enc = new TextEncoder();

function toBase64Url(str) {
  const bytes = enc.encode(str);
  let bin = '';
  for (const b of bytes) bin += String.fromCharCode(b);
  return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
}

function fromBase64Url(b64u) {
  let b64 = b64u.replace(/-/g, '+').replace(/_/g, '/');
  while (b64.length % 4) b64 += '=';
  const bin = atob(b64);
  const bytes = new Uint8Array(bin.length);
  for (let i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
  return new TextDecoder().decode(bytes);
}

async function hmacHex(message, secret) {
  const key = await crypto.subtle.importKey(
    'raw',
    enc.encode(secret),
    { name: 'HMAC', hash: 'SHA-256' },
    false,
    ['sign']
  );
  const sig = await crypto.subtle.sign('HMAC', key, enc.encode(message));
  return [...new Uint8Array(sig)].map(b => b.toString(16).padStart(2, '0')).join('');
}

// Each issued token carries a random nonce (n). Only the nonce stored in KV for the group is accepted,
// so issuing a new token revokes every earlier one.
function groupTokenRevKey(platform, chatId) {
  return `grev:${platform}:${chatId}`;
}

function newTokenNonce() {
  const bytes = crypto.getRandomValues(new Uint8Array(16));
  return [...bytes].map(b => b.toString(16).padStart(2, '0')).join('');
}

async function createGroupToken(chatId, threadId, groupTitle, secret, platform = 'tg', nonce = '') {
  const prefix = platform === 'bale' ? 'SBB1' : 'SBT1';
  const payload = JSON.stringify({
    c: chatId,
    t: platform === 'tg' ? (threadId || 0) : 0,
    g: String(groupTitle || (platform === 'bale' ? 'گروه بله' : 'گروه تلگرام')).slice(0, 80),
    p: platform,
    n: nonce
  });
  const b64 = toBase64Url(payload);
  const sig = (await hmacHex(b64, secret)).slice(0, 32);
  return `${prefix}.${b64}.${sig}`;
}

// Constant-time string comparison for secrets and MAC values.
function safeEqual(a, b) {
  const x = String(a ?? '');
  const y = String(b ?? '');
  if (x.length !== y.length) return false;
  let diff = 0;
  for (let i = 0; i < x.length; i++) diff |= x.charCodeAt(i) ^ y.charCodeAt(i);
  return diff === 0;
}

async function verifyGroupToken(token, secret) {
  if (!token || (!token.startsWith('SBT1.') && !token.startsWith('SBB1.'))) return null;
  const parts = token.split('.');
  if (parts.length !== 3) return null;
  const expected = (await hmacHex(parts[1], secret)).slice(0, 32);
  if (!safeEqual(parts[2], expected)) return null;
  try {
    const parsed = JSON.parse(fromBase64Url(parts[1]));
    if (!parsed || typeof parsed !== 'object') return null;
    parsed.platform = parts[0] === 'SBB1' ? 'bale' : 'tg';
    return parsed;
  } catch {
    return null;
  }
}

function decodeHtmlEntities(str) {
  return String(str || '')
    .replace(/&amp;/g, '&')
    .replace(/&lt;/g, '<')
    .replace(/&gt;/g, '>')
    .replace(/&quot;/g, '"')
    .replace(/&#0*39;/g, "'");
}

function htmlToPlainText(html) {
  return decodeHtmlEntities(
    String(html || '')
      .replace(/<a\s+href=["']([^"']+)["'][^>]*>([\s\S]*?)<\/a>/gi, '$2 ($1)')
      .replace(/<[^>]*>/g, '')
  );
}

function htmlToBaleMarkdown(html) {
  const wrapTrim = (marker, raw) => {
    const clean = decodeHtmlEntities(raw);
    const m = clean.match(/^(\s*)([\s\S]*?)(\s*)$/);
    if (!m || !m[2]) return clean;
    return `${m[1]}${marker}${m[2]}${marker}${m[3]}`;
  };
  const md = String(html || '')
    .replace(/<a\s+href=["']([^"']+)["'][^>]*>([\s\S]*?)<\/a>/gi, (_, url, txt) => {
      const lbl = decodeHtmlEntities(txt).replace(/[\[\]]/g, '').trim();
      const href = decodeHtmlEntities(url).trim();
      return lbl ? `[${lbl}](${href})` : href;
    })
    .replace(/<(?:b|strong)>([\s\S]*?)<\/(?:b|strong)>/gi, (_, txt) => wrapTrim('*', txt))
    .replace(/<(?:i|em)>([\s\S]*?)<\/(?:i|em)>/gi, (_, txt) => wrapTrim('_', txt))
    .replace(/<code>([\s\S]*?)<\/code>/gi, (_, txt) => wrapTrim('`', txt))
    .replace(/<[^>]*>/g, '');
  return decodeHtmlEntities(md);
}

function botApiOrigin(platform) {
  return platform === 'bale' ? 'https://tapi.bale.ai' : 'https://api.telegram.org';
}

async function callBotApi(platform, botToken, method, body) {
  // FormData is used for multipart uploads (receipt bytes); everything else is JSON.
  const isForm = body instanceof FormData;
  const res = await fetch(`${botApiOrigin(platform)}/bot${botToken}/${method}`, {
    method: 'POST',
    ...(isForm ? {} : { headers: { 'Content-Type': 'application/json' } }),
    body: isForm ? body : JSON.stringify(body)
  });
  const text = await res.text();
  try {
    return JSON.parse(text);
  } catch {
    return { ok: false, error_code: res.status, description: text.slice(0, 200) };
  }
}

const MAX_UPLOAD_BYTES = 5 * 1024 * 1024;
const UPLOAD_MIME = new Set(['image/jpeg', 'image/png', 'image/webp']);

function base64ToBytes(b64) {
  const bin = atob(b64);
  const out = new Uint8Array(bin.length);
  for (let i = 0; i < bin.length; i++) out[i] = bin.charCodeAt(i);
  return out;
}

// Sends a photo whose bytes are uploaded by the hub (private receipts). Mirrors the caption handling of sendOrEditMessage.
async function sendPhotoUpload(platform, botToken, params, caption, bytes, mime) {
  const attempt = (cap, fields) => {
    const form = new FormData();
    for (const [k, v] of Object.entries({ ...fields, caption: cap })) {
      if (v === undefined || v === null) continue;
      form.append(k, typeof v === 'object' ? JSON.stringify(v) : String(v));
    }
    form.append('photo', new Blob([bytes], { type: mime }), `receipt.${mime.split('/')[1]}`);
    return callBotApi(platform, botToken, 'sendPhoto', form);
  };
  if (platform === 'bale') {
    const { parse_mode, ...fields } = params;
    const res = await attempt(htmlToBaleMarkdown(caption), fields);
    return res?.ok ? res : attempt(htmlToPlainText(caption), fields);
  }
  const res = await attempt(caption, params);
  if (res?.ok) return res;
  const { parse_mode, ...plainFields } = params;
  return attempt(htmlToPlainText(caption), plainFields);
}

async function sendOrEditMessage(platform, botToken, method, payload) {
  const field = method === 'sendPhoto' || method === 'editMessageCaption' ? 'caption' : 'text';
  // Bale renders HTML tags literally and formats Markdown natively.
  if (platform === 'bale') {
    const baleBody = { ...payload, [field]: htmlToBaleMarkdown(payload[field]) };
    delete baleBody.parse_mode;
    delete baleBody.disable_web_page_preview;
    const res = await callBotApi('bale', botToken, method, baleBody);
    if (res?.ok) return res;

    return callBotApi('bale', botToken, method, { ...baleBody, [field]: htmlToPlainText(payload[field]) });
  }

  const res = await callBotApi(platform, botToken, method, payload);
  if (res?.ok) return res;

  // Telegram fallback if HTML entity parsing fails.
  if (res?.description && /entit|can't parse|unsupported start tag|can't find end tag/i.test(res.description)) {
    const plainBody = { ...payload, [field]: htmlToPlainText(payload[field]) };
    delete plainBody.parse_mode;
    return callBotApi(platform, botToken, method, plainBody);
  }
  return res;
}

function editOrderMessage(platform, botToken, chatId, message, text, replyMarkup) {
  const hasPhoto = message.photo?.length > 0;
  return sendOrEditMessage(platform, botToken, hasPhoto ? 'editMessageCaption' : 'editMessageText', {
    chat_id: chatId,
    message_id: message.message_id,
    parse_mode: 'HTML',
    reply_markup: replyMarkup,
    ...(hasPhoto ? { caption: text } : { text, disable_web_page_preview: true })
  });
}

function isLocalSiteUrl(siteUrl) {
  return /^https?:\/\/(localhost|127\.0\.0\.1|[^/]+\.(local|test|internal))(?::\d+)?\b/i.test(String(siteUrl || ''));
}

async function getChatSiteRecord(kv, platform, chatId) {
  const namespaced = await kv.get(`${platform}:chat:${chatId}`);
  if (namespaced) return namespaced;
  if (platform === 'tg') {
    return kv.get(`chat:${chatId}`);
  }
  return null;
}

function parseSiteRecord(raw) {
  try { return JSON.parse(raw); } catch { return null; }
}

function messengerActor(from, label) {
  return from?.username ? `@${from.username}` : (from?.first_name || label);
}

async function postSiteCallback(site, payload) {
  const body = JSON.stringify(payload);
  const ts = String(Math.floor(Date.now() / 1000));
  const ctrl = new AbortController();
  const timer = setTimeout(() => ctrl.abort(), 20000);
  try {
    const res = await fetch(site.url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'User-Agent': 'Mozilla/5.0 (compatible; RasadkhanehBot/2.0)',
        'X-Rasadkhaneh-Timestamp': ts,
        // The timestamp is signed too, so WordPress can reject old or replayed requests.
        'X-Rasadkhaneh-Signature': await hmacHex(`${ts}.${body}`, site.sec)
      },
      body,
      redirect: 'manual',
      signal: ctrl.signal
    });
    if (res.status >= 300 && res.status < 400) {
      throw new Error(`Unexpected redirect (${res.status})`);
    }
    return res;
  } finally {
    clearTimeout(timer);
  }
}

function webhookKey(platform, secret) {
  return hmacHex(`webhook:${platform}`, secret);
}

function trackingPhotoKey(platform, path, expires, secret) {
  return hmacHex(`tracking-photo:${platform}:${expires}:${path}`, secret);
}

async function getTrackingPhotoUrl(photos, { platform, botToken, origin }, secret) {
  const size = photo => photo.width * photo.height || photo.file_size || 0;
  const largest = photos.reduce((best, photo) =>
    photo?.file_id && (!best || size(photo) >= size(best)) ? photo : best, null);
  if (!largest) return '';

  const file = await callBotApi(platform, botToken, 'getFile', { file_id: largest.file_id });
  const path = file?.ok && file.result?.file_path;
  if (typeof path !== 'string' || !path) return '';

  // WordPress receives a short-lived link, never the shared bot token.
  const expires = String(Date.now() + 5 * 60_000);
  const key = await trackingPhotoKey(platform, path, expires, secret);
  return `${origin}/tracking-photo?${new URLSearchParams({ platform, path, expires, key })}`;
}

function escapeHtmlText(value) {
  return String(value).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

async function getChatRole(platform, botToken, chatId, userId) {
  if (!userId) return '';
  const res = await callBotApi(platform, botToken, 'getChatMember', { chat_id: chatId, user_id: userId }).catch(() => null);
  return res?.ok ? (res.result?.status || '') : '';
}

const isGroupAdminRole = role => role === 'creator' || role === 'administrator';

// Posts a group message with a button only admins can use. The token itself is never posted in the group.
async function sendGroupTokenPrompt(platform, botToken, chatId, threadId, label) {
  const body = {
    chat_id: chatId,
    parse_mode: 'HTML',
    text: `🔑 <b>توکن اتصال این گروه ${label} به رصدخانه</b>\n\n` +
      'فقط مدیران گروه می‌توانند با دکمه زیر توکن را دریافت کنند. توکن در پیوی همان مدیر ارسال می‌شود. هر بار دریافت توکن جدید صادر می‌شود و توکن قبلی باطل می‌شود.',
    reply_markup: {
      inline_keyboard: [[{ text: '🔑 دریافت توکن (فقط مدیران)', callback_data: `gtok:${chatId}:${threadId || 0}` }]]
    }
  };
  if (threadId > 0) body.message_thread_id = threadId;
  return sendOrEditMessage(platform, botToken, 'sendMessage', body);
}

async function handleWebhookUpdate(update, env, ctx) {
  const { platform, botToken, label, tokenPrefix, verifiedWebhook } = ctx;
  if (!botToken) return;

  const msg = update.message;
  if (msg && msg.chat) {
    const chatType = msg.chat.type;
    const txt = String(msg.text || '').trim();
    const threadId = platform === 'tg' ? (msg.message_thread_id || 0) : 0;

    if (chatType === 'private' && (txt.startsWith('/start') || txt.startsWith('/token'))) {
      await sendOrEditMessage(platform, botToken, 'sendMessage', {
        chat_id: msg.chat.id,
        parse_mode: 'HTML',
        text:
          `👋 <b>به ربات رسمی «رصدخانه» در ${label} خوش آمدید!</b>\n\n` +
          'برای اتصال فروشگاه ووکامرس خود:\n' +
          `۱. این ربات را به <b>گروه ${label}</b> خود اضافه کنید و دسترسی ادمین بدهید.\n` +
          '۲. داخل گروه دستور <code>/token</code> را ارسال کنید.\n' +
          `۳. توکن دریافتی (شروع با <code>${tokenPrefix}.</code>) را در پیشخوان وردپرس ← <b>سفارش‌ها ← پیام‌رسان‌ها</b> وارد نمایید.`
      });
      return;
    }

    const isBotAdded =
      (Array.isArray(msg.new_chat_members) && msg.new_chat_members.some(m => m && m.is_bot)) ||
      !!(msg.new_chat_participant && msg.new_chat_participant.is_bot);
    const isTokenCmd = /^\/(token|connect|start)(@\S+)?$/i.test(txt);

    if ((chatType === 'group' || chatType === 'supergroup') && (isTokenCmd || isBotAdded)) {
      // Non-admins may not even trigger the prompt; the token itself is released only by the admin-only button.
      if (isTokenCmd && !isBotAdded && !isGroupAdminRole(await getChatRole(platform, botToken, msg.chat.id, msg.from?.id))) {
        await sendOrEditMessage(platform, botToken, 'sendMessage', {
          chat_id: msg.chat.id,
          text: '⛔ فقط مدیران گروه می‌توانند توکن اتصال را دریافت کنند.',
          ...(threadId > 0 ? { message_thread_id: threadId } : {})
        });
        return;
      }
      await sendGroupTokenPrompt(platform, botToken, msg.chat.id, threadId, label);
      return;
    }

    if (chatType === 'group' || chatType === 'supergroup') {
      const replyToGroup = (text, buttons, replyId) => {
        const body = {
          chat_id: msg.chat.id,
          text,
          parse_mode: 'HTML',
          disable_web_page_preview: true
        };
        if (threadId > 0) body.message_thread_id = threadId;
        if (replyId) body.reply_to_message_id = replyId;
        if (Array.isArray(buttons) && buttons.length) body.reply_markup = { inline_keyboard: buttons };
        return sendOrEditMessage(platform, botToken, 'sendMessage', body);
      };

      const replied = msg.reply_to_message;
      const rawText = String(msg.text || msg.caption || '').trim();
      if (verifiedWebhook && replied && !rawText.startsWith('/') && env.RASADKHANEH_KV) {
        const normText = rawText.replace(/[۰-۹٠-٩]/g, digit => '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩'.indexOf(digit) % 10);
        const trackingCode = (
          normText.match(/\b((?:TPX|CHP|TIPAX|CHAPAR)[A-Z0-9-]{6,26}|\d{15,30})\b/i)?.[1]
          || normText.replace(/(?<=\d)[\s-]+(?=\d)/g, '').match(/\b(\d{15,30})\b/)?.[1]
          || ''
        ).toUpperCase();
        const photos = Array.isArray(msg.photo) ? msg.photo : [];
        if (trackingCode || photos.length) {
          const site = parseSiteRecord(await getChatSiteRecord(env.RASADKHANEH_KV, platform, msg.chat.id));
          if (!site?.url || !site.sec || isLocalSiteUrl(site.url)) return;

          const photoUrl = photos.length && env.HUB_SECRET
            ? await getTrackingPhotoUrl(photos, ctx, env.HUB_SECRET).catch(() => '')
            : '';
          if (!trackingCode && !photoUrl) return;

          let wpJson = null;
          let wpStatus = 0;
          try {
            const wpRes = await postSiteCallback(site, {
              action: 'reply_tracking',
              tracking_code: trackingCode,
              raw_text: rawText,
              photo_url: photoUrl,
              reply_to_message_id: replied.message_id,
              reply_message_id: replied.message_id,
              replied_text: String(replied.text || replied.caption || '').slice(0, 800),
              actor: messengerActor(msg.from, label),
              platform,
              platform_label: label
            });
            wpStatus = wpRes.status;
            const rawWp = await wpRes.text();
            try { wpJson = JSON.parse(rawWp); } catch { wpJson = null; }
          } catch (e) {
            if (trackingCode) {
              const reason = e?.name === 'AbortError' ? 'Timeout' : String(e?.message || 'Network').slice(0, 60);
              await replyToGroup(`⚠️ اتصال به فروشگاه برای ثبت کد رهگیری برقرار نشد (${reason}).`, null, msg.message_id).catch(() => {});
            }
            return;
          }

          if (!wpJson) {
            if (trackingCode) {
              await replyToGroup(`⚠️ پاسخ فروشگاه برای ثبت کد رهگیری معتبر نبود (HTTP ${wpStatus}).`, null, msg.message_id).catch(() => {});
            }
            return;
          }

          const data = wpJson?.data;
          if (wpJson?.success && data) {
            if (data.replyText) await replyToGroup(data.replyText, null, msg.message_id).catch(() => {});
            if (data.updatedOrderText) {
              const markup = Array.isArray(data.buttons) ? { inline_keyboard: data.buttons } : replied.reply_markup;
              await editOrderMessage(platform, botToken, msg.chat.id, replied, data.updatedOrderText, markup).catch(() => {});
            }
          }
          return;
        }
      }

      // Interactive Group Slash Commands (/help, /today, /pending, /lowstock, /order 123)
      if (/^\/help(@\S+)?$/i.test(txt)) {
        await replyToGroup(
          `🤖 <b>دستورات هوشمند ربات رصدخانه در گروه (${label}):</b>\n` +
          '--------------------------\n' +
          '🔹 <code>/today</code> — گزارش فروش و آمار امروز\n' +
          '🔹 <code>/pending</code> — لیست سفارش‌های منتظر اقدام\n' +
          '🔹 <code>/lowstock</code> — کالاها و متغیرهای رو به اتمام\n' +
          '🔹 <code>/order 123</code> — مشاهده جزئیات کامل سفارش با کد\n' +
          '🔹 <code>/token</code> — دریافت مجدد توکن اتصال گروه'
        );
        return;
      }

      const cmdMatch = txt.match(/^\/(today|pending|lowstock|order)(?:@\S+)?(?:\s+(.+))?$/i);
      if (cmdMatch) {
        const cmd = cmdMatch[1].toLowerCase();
        const arg = (cmdMatch[2] || '').trim();

        // /order returns customer name, phone and address. Only group admins may read it.
        if (cmd === 'order' && !isGroupAdminRole(await getChatRole(platform, botToken, msg.chat.id, msg.from?.id))) {
          await replyToGroup('⛔ نمایش جزئیات سفارش (شامل اطلاعات مشتری) فقط برای مدیران گروه مجاز است.', null, msg.message_id).catch(() => {});
          return;
        }

        if (!env.RASADKHANEH_KV) {
          await replyToGroup(
            '⚠️ <b>دستور در گروه فعال نشده است.</b>\n\n' +
            'فضای ذخیره‌سازی <code>KV</code> به این Worker متصل نیست، بنابراین ربات نمی‌داند این گروه به کدام فروشگاه وصل است.\n\n' +
            'یک‌بار دستور <code>/token</code> را در همین گروه بزنید و توکن را در پنل وردپرس (رصدخانه ← پیام‌رسان‌ها) ذخیره کنید.'
          );
          return;
        }

        const rawChatSite = await getChatSiteRecord(env.RASADKHANEH_KV, platform, msg.chat.id);
        if (!rawChatSite) {
          await replyToGroup(
            '⚠️ <b>این گروه به هیچ فروشگاهی متصل نیست.</b>\n\n' +
            `در پنل وردپرس وارد «رصدخانه ← پیام‌رسان‌ها ← تب ${label}» شوید و یک‌بار دکمه <b>«سینک و ارسال پیام تست»</b> را بزنید.`
          );
          return;
        }

        const site = parseSiteRecord(rawChatSite);
        if (!site?.url || !site.sec) {
          await replyToGroup(
            '⚠️ <b>اطلاعات اتصال این گروه در حافظه KV ناقص است.</b>\n\n' +
            'یک‌بار دکمه «سینک و ارسال پیام تست» را در پنل رصدخانه بزنید تا دوباره ذخیره شود.'
          );
          return;
        }

        if (isLocalSiteUrl(site.url)) {
          await replyToGroup(
            '⚠️ <b>سایت شما روی لوکال‌هاست (Local) است.</b>\n\n' +
            'در حالت لوکال ارسال پیام از سایت به گروه انجام می‌شود، اما سرور کلودفلر برای پاسخ به دستورات دوطرفه باید بتواند از اینترنت به دامنه آنلاین سایت دسترسی داشته باشد.'
          );
          return;
        }

        const reqBody = JSON.stringify({ cmd, arg, platform });
        const ts = String(Math.floor(Date.now() / 1000));
        const sig = await hmacHex(`${ts}.${reqBody}`, site.sec);

        let wpJson = null;
        let httpInfo = '';
        try {
          const ctrl = new AbortController();
          const timer = setTimeout(() => ctrl.abort(), 20000);
          const wpRes = await fetch(site.url, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'User-Agent': 'Mozilla/5.0 (compatible; RasadkhanehBot/2.0)',
              'X-Rasadkhaneh-Timestamp': ts,
              'X-Rasadkhaneh-Signature': sig
            },
            body: reqBody,
            signal: ctrl.signal
          });
          clearTimeout(timer);
          httpInfo = 'HTTP ' + wpRes.status;
          const rawWp = await wpRes.text();
          try { wpJson = JSON.parse(rawWp); } catch { wpJson = null; }
        } catch (e) {
          const isTimeout = (e && e.name === 'AbortError');
          await replyToGroup(
            (isTimeout
              ? '⏱ <b>پاسخ سایت فروشگاه بیش از حد طول کشید (Timeout).</b>\n\n'
              : '🔌 <b>اتصال Worker به سایت فروشگاه برقرار نشد.</b>\n\n') +
            'آدرس ثبت‌شده برای این گروه: <code>' + String(site.url || '-') + '</code>\n' +
            'دلیل: ' + String((e && e.message) || e) + '\n\n' +
            'اگر دامنه سایت، هاست یا SSL را اخیراً عوض کرده‌اید، یک‌بار دکمه «سینک» را در پنل رصدخانه بزنید تا آدرس به‌روز شود.'
          );
          return;
        }

        if (wpJson && wpJson.success && wpJson.data && wpJson.data.text) {
          await replyToGroup(wpJson.data.text, wpJson.data.buttons);
        } else if (wpJson && wpJson.success === false && wpJson.data && wpJson.data.message) {
          await replyToGroup(
            '⚠️ <b>سایت فروشگاه درخواست دستور را نپذیرفت.</b>\n\n' +
            'پیام سایت: ' + String(wpJson.data.message) + '\n' +
            'کد پاسخ: <code>' + httpInfo + '</code>\n\n' +
            'دلیل رایج: کلید امنیتی سایت با توکنی که در Worker ذخیره شده هم‌خوان نیست. یک‌بار دکمه «سینک و ارسال پیام تست» را بزنید.'
          );
        } else if (wpJson && wpJson.code) {
          await replyToGroup(
            '⚠️ <b>سایت به‌جای پاسخ ربات، خطای وردپرس برگرداند.</b>\n\n' +
            'کد: <code>' + httpInfo + '</code>\n' +
            'متن: ' + String(wpJson.message || '').replace(/<[^>]*>/g, '').slice(0, 300)
          );
        } else {
          await replyToGroup(
            '⚠️ <b>پاسخ سایت فروشگاه قابل خواندن نبود.</b>\n\n' +
            'کد پاسخ: <code>' + httpInfo + '</code>\n\n' +
            'دلیل رایج: درخواست به آدرس اشتباه رفته و پاسخ JSON برنگشته است. یک‌بار دکمه «سینک» را بزنید تا آدرس صحیح ذخیره شود.'
          );
        }
        return;
      }
    }
  }

  // Handle Inline Keyboard Button Clicks
  const cb = update.callback_query;
  const callbackData = typeof cb?.data === 'string' ? cb.data : '';
  const answerCallback = (text, showAlert = false) => callBotApi(platform, botToken, 'answerCallbackQuery', {
    callback_query_id: cb.id,
    text,
    show_alert: showAlert
  });

  if (callbackData.startsWith('gtok:')) {
    const [, chatIdPart, threadPart] = callbackData.split(':');
    const chatId = cb.message?.chat?.id;
    if (!chatId || String(chatId) !== chatIdPart) {
      await answerCallback('این دکمه معتبر نیست.', true);
      return;
    }
    if (!isGroupAdminRole(await getChatRole(platform, botToken, chatId, cb.from?.id))) {
      await answerCallback('فقط مدیران گروه می‌توانند توکن را دریافت کنند.', true);
      return;
    }
    if (!env.HUB_SECRET) {
      await answerCallback('توکن اتصال در Worker تنظیم نشده است (HUB_SECRET).', true);
      return;
    }
    if (!env.RASADKHANEH_KV) {
      await answerCallback('برای صدور توکن، فضای KV باید به Worker متصل باشد (باطل‌سازی توکن قبلی به KV نیاز دارد).', true);
      return;
    }
    const nonce = newTokenNonce();
    const token = await createGroupToken(chatId, Number(threadPart) || 0, cb.message.chat.title, env.HUB_SECRET, platform, nonce);
    const dm = {
      chat_id: cb.from.id,
      parse_mode: 'HTML',
      text: `🔑 <b>توکن اتصال گروه «${escapeHtmlText(cb.message.chat.title || label)}» (${label}):</b>\n\n` +
        `<code>${token}</code>\n\nآن را در پنل وردپرس، بخش سفارش‌ها ← پیام‌رسان‌ها ← تب ${label} قرار دهید.\n` +
        '⚠️ توکن قبلی این گروه باطل شد و دیگر کار نمی‌کند.'
    };
    // Telegram can copy this text with one tap from the button. Bale only supports tap-to-copy on the code block.
    if (platform === 'tg') dm.reply_markup = { inline_keyboard: [[{ text: '📋 کپی توکن', copy_text: { text: token } }]] };
    const sent = await sendOrEditMessage(platform, botToken, 'sendMessage', dm);
    if (!sent?.ok) {
      // The old token stays valid: revocation is committed only after the new token has been delivered.
      await answerCallback('ابتدا ربات را در پیوی خود استارت کنید (/start) و دوباره دکمه را بزنید.', true);
      return;
    }
    await env.RASADKHANEH_KV.put(groupTokenRevKey(platform, chatId), nonce);
    await answerCallback('توکن در پیوی شما ارسال شد ✓');
    return;
  }

  if (callbackData.startsWith('sb_noop:')) {
    await answerCallback(`این سفارش هم‌اکنون در وضعیت «${callbackData.slice(8)}» قرار دارد.`);
    return;
  }

  const isReceipt = callbackData.startsWith('sb_rcpt:');
  if (isReceipt || callbackData.startsWith('sb:')) {
    if (isReceipt && !verifiedWebhook) return;

    const [, siteId, orderId, value, extra] = callbackData.split(':');
    const id = Number(orderId);
    const messageId = cb.message?.message_id;
    if (isReceipt && (!siteId || !/^\d+$/.test(orderId) || !Number.isSafeInteger(id) || id < 1 ||
        !Number.isSafeInteger(messageId) || messageId < 1 ||
        (value !== 'approve' && value !== 'reject') || extra !== undefined)) {
      await answerCallback('دکمه رسید نامعتبر است.', true);
      return;
    }

    if (!env.RASADKHANEH_KV) {
      await answerCallback('برای فعال‌سازی دکمه‌های شیشه‌ای، فضای KV را در کلودفلر متصل کنید.', true);
      return;
    }

    const rawSite = await env.RASADKHANEH_KV.get(`site:${siteId}`);
    if (!rawSite) {
      await answerCallback('این فروشگاه در حافظه KV پیدا نشد. یک‌بار دکمه «سینک و ارسال پیام تست» را در پنل رصدخانه بزنید.', true);
      return;
    }

    const site = parseSiteRecord(rawSite);
    if (!site?.url || !site.sec) {
      await answerCallback('اطلاعات اتصال فروشگاه ناقص است. یک‌بار دکمه سینک را بزنید.', true);
      return;
    }

    if (isLocalSiteUrl(site.url)) {
      await answerCallback('⚠️ سایت شما روی لوکال‌هاست (Local) است و از اینترنت قابل دسترس نیست.', true);
      return;
    }

    if (isReceipt) {
      const chatId = cb.message?.chat?.id;
      const chatSite = chatId && parseSiteRecord(await getChatSiteRecord(env.RASADKHANEH_KV, platform, chatId));
      if (chatSite?.url !== site.url || chatSite?.sec !== site.sec) {
        await answerCallback('این گروه به فروشگاه این رسید متصل نیست.', true);
        return;
      }
    }

    let wpJson = null;
    let wpStatus = 0;
    try {
      const wpRes = await postSiteCallback(site, {
        ...(isReceipt ? {
          action: 'receipt_decision',
          decision: value,
          message_id: String(messageId),
          chat_id: String(cb.message.chat.id)
        } : { status: value }),
        order_id: id,
        actor: messengerActor(cb.from, label),
        platform,
        platform_label: label
      });
      wpStatus = wpRes.status;
      const rawWp = await wpRes.text();
      try { wpJson = JSON.parse(rawWp); } catch { wpJson = null; }
    } catch (e) {
      const reason = e?.name === 'AbortError' ? 'Timeout' : String(e?.message || '').slice(0, 70);
      await answerCallback(`عدم دسترسی موقت به وب‌سایت فروشگاه.${reason ? `\n(${reason})` : ''}`, true);
      return;
    }

    if (!wpJson) {
      await answerCallback(`پاسخ سایت فروشگاه قابل خواندن نبود (HTTP ${wpStatus}).`, true);
      return;
    }

    const data = wpJson?.data;
    const toast = isReceipt && typeof data?.toast === 'string' ? data.toast : '';
    if (!wpJson?.success || !data) {
      await answerCallback(toast || (isReceipt ? 'خطا در ثبت تصمیم رسید در سایت.' : 'خطا در تغییر وضعیت سفارش در سایت.'), true);
      return;
    }

    if (cb.message?.chat && data.updatedText) {
      const buttons = Array.isArray(data.buttons) ? data.buttons : [];
      const markup = isReceipt || buttons.length ? { inline_keyboard: buttons } : undefined;
      await editOrderMessage(platform, botToken, cb.message.chat.id, cb.message, data.updatedText, markup).catch(() => {});
    }
    await answerCallback(toast || (isReceipt
      ? '✅ تصمیم رسید ثبت شد.'
      : `✅ وضعیت سفارش #${orderId} به «${data.statusLabel}» تغییر کرد.`));
  }
}

export default {
  async fetch(request, env) {
    const url = new URL(request.url);

    if (request.method === 'OPTIONS') {
      return new Response(null, { status: 204 });
    }

    // Helper endpoint to register Telegram & Bale webhooks: POST /setup-webhook with header
    // "Authorization: Bearer <HUB_SECRET>". The secret is not accepted in the URL, where it would end up in logs.
    if (request.method === 'POST' && url.pathname === '/setup-webhook') {
      const authHeader = request.headers.get('Authorization') || '';
      const presented = authHeader.startsWith('Bearer ') ? authHeader.slice(7) : '';
      if (!env.HUB_SECRET || !safeEqual(presented, env.HUB_SECRET)) {
        return Response.json({ ok: false, error: 'Unauthorized' }, { status: 403 });
      }
      const out = { ok: true };
      if (env.BOT_TOKEN) {
        const tgPayload = {
          url: `${url.origin}/webhook`,
          allowed_updates: ['message', 'callback_query', 'my_chat_member']
        };
        if (env.TG_WEBHOOK_SECRET) {
          tgPayload.secret_token = env.TG_WEBHOOK_SECRET;
        } else {
          tgPayload.url += `?key=${await webhookKey('tg', env.HUB_SECRET)}`;
        }
        out.telegram = await callBotApi('tg', env.BOT_TOKEN, 'setWebhook', tgPayload);
      }
      if (env.BALE_BOT_TOKEN) {
        out.bale = await callBotApi('bale', env.BALE_BOT_TOKEN, 'setWebhook', {
          url: `${url.origin}/bale-webhook?key=${await webhookKey('bale', env.HUB_SECRET)}`
        });
      }
      return Response.json(out);
    }

    // 1. Dispatch endpoint called by Rasadkhaneh WordPress Plugin (Telegram SBT1.* or Bale SBB1.*)
    if (request.method === 'POST' && url.pathname === '/dispatch') {
      let body;
      try {
        body = await request.json();
      } catch {
        return Response.json({ ok: false, error: 'فرمت درخواست نامعتبر است.' }, { status: 400 });
      }

      const decoded = await verifyGroupToken(body.group_token, env.HUB_SECRET);
      if (!decoded || !decoded.c) {
        return Response.json({ ok: false, error: 'توکن اختصاصی گروه نامعتبر است. مجدداً دستور /token را در گروه بزنید.' }, { status: 401 });
      }

      const platform = decoded.platform === 'bale' ? 'bale' : 'tg';

      // Revocation: only the newest token issued for this group is accepted.
      // Tokens without a nonce were issued before rotation existed; they stop working once any token is re-issued.
      const currentNonce = env.RASADKHANEH_KV ? await env.RASADKHANEH_KV.get(groupTokenRevKey(platform, decoded.c)) : null;
      const revoked = decoded.n
        ? !env.RASADKHANEH_KV || !currentNonce || !safeEqual(decoded.n, currentNonce)
        : !!currentNonce;
      if (revoked) {
        return Response.json({ ok: false, error: 'این توکن باطل شده است. توکن جدید را با دستور /token در گروه دریافت و در وردپرس جایگزین کنید.' }, { status: 401 });
      }
      const botToken = platform === 'bale' ? env.BALE_BOT_TOKEN : env.BOT_TOKEN;
      const platLbl = platform === 'bale' ? 'بله' : 'تلگرام';

      if (!botToken) {
        return Response.json({
          ok: false,
          error: platform === 'bale'
            ? 'توکن ربات مرکزی بله (BALE_BOT_TOKEN) روی Worker کلودفلر تنظیم نشده است.'
            : 'توکن ربات مرکزی تلگرام (BOT_TOKEN) روی Worker کلودفلر تنظیم نشده است.'
        }, { status: 500 });
      }

      let siteBindingSkipped = false;
      // Save site webhook credentials in KV (if bound) so Inline Keyboard buttons & Group Commands work 2-way.
      // The site id is a public hash of the site URL, so an existing record may only be replaced when the caller
      // proves it: either it presents the record's current callback_secret, or this chat is already bound to that record.
      // Otherwise a token holder from another group could redirect a site's callbacks to its own server.
      if (env.RASADKHANEH_KV && body.site && body.site.id && body.site.callback_url && body.site.callback_secret) {
        const siteRecord = JSON.stringify({
          url: body.site.callback_url,
          sec: body.site.callback_secret,
          name: body.site.name || ''
        });
        const existingSite = parseSiteRecord(await env.RASADKHANEH_KV.get(`site:${body.site.id}`));
        const chatSite = parseSiteRecord(await getChatSiteRecord(env.RASADKHANEH_KV, platform, decoded.c));
        const proven = !existingSite
          || existingSite.sec === body.site.callback_secret
          || (chatSite && chatSite.url === existingSite.url && chatSite.sec === existingSite.sec);
        if (proven) {
          await env.RASADKHANEH_KV.put(`site:${body.site.id}`, siteRecord);
          await env.RASADKHANEH_KV.put(`${platform}:chat:${decoded.c}`, siteRecord);
          if (platform === 'tg') {
            await env.RASADKHANEH_KV.put(`chat:${decoded.c}`, siteRecord);
          }
        }
        siteBindingSkipped = !proven;
      }

      const msgPayload = {
        chat_id: decoded.c,
        text: String(body.text || ''),
        parse_mode: body.parse_mode || 'HTML',
        disable_web_page_preview: true
      };

      const topicId = platform === 'tg' ? (Number(body.topic_id) || Number(decoded.t) || 0) : 0;
      if (topicId > 0) {
        msgPayload.message_thread_id = topicId;
      }

      if (Array.isArray(body.buttons) && body.buttons.length > 0) {
        msgPayload.reply_markup = { inline_keyboard: body.buttons };
      }

      const mediaUrl = typeof body.media_url === 'string' ? body.media_url.trim() : '';
      const mediaB64 = typeof body.media_b64 === 'string' ? body.media_b64 : '';
      const mediaMime = typeof body.media_mime === 'string' ? body.media_mime : '';
      let mediaBytes = null;
      if (mediaB64) {
        if (!UPLOAD_MIME.has(mediaMime)) {
          return Response.json({ ok: false, error: 'نوع فایل تصویر مجاز نیست.' }, { status: 400 });
        }
        try { mediaBytes = base64ToBytes(mediaB64); } catch { mediaBytes = null; }
        if (!mediaBytes || mediaBytes.length === 0 || mediaBytes.length > MAX_UPLOAD_BYTES) {
          return Response.json({ ok: false, error: 'تصویر ارسالی نامعتبر یا بزرگ‌تر از حد مجاز است.' }, { status: 400 });
        }
      }
      let sendRes;
      if (mediaBytes) {
        const { text: caption, disable_web_page_preview, ...photoPayload } = msgPayload;
        sendRes = await sendPhotoUpload(platform, botToken, photoPayload, caption, mediaBytes, mediaMime).catch(() => null);
      } else if (mediaUrl) {
        const { text: caption, disable_web_page_preview, ...photoPayload } = msgPayload;
        sendRes = await sendOrEditMessage(platform, botToken, 'sendPhoto', {
          ...photoPayload,
          photo: mediaUrl,
          caption
        }).catch(() => null);
      }
      if (!sendRes?.ok) sendRes = await sendOrEditMessage(platform, botToken, 'sendMessage', msgPayload);
      if (!sendRes?.ok) {
        return Response.json({
          ok: false,
          error: `خطای ${platLbl}: ${(sendRes && sendRes.description) || `ارسال پیام به گروه ${platLbl} ناموفق بود (مطمئن شوید ربات هنوز عضو و ادمین گروه است).`}`
        }, { status: 400 });
      }

      return Response.json({
        ok: true,
        platform,
        group_title: decoded.g || `گروه ${platLbl}`,
        message_id: sendRes.result?.message_id || 0,
        site_binding_skipped: siteBindingSkipped
      });
    }

    if (request.method === 'GET' && url.pathname === '/tracking-photo') {
      const platform = url.searchParams.get('platform');
      const path = url.searchParams.get('path');
      const expires = url.searchParams.get('expires');
      const key = url.searchParams.get('key');
      if (!env.HUB_SECRET || (platform !== 'tg' && platform !== 'bale') || !path || !key ||
          !/^\d+$/.test(expires || '') || Number(expires) <= Date.now() ||
          !safeEqual(key, await trackingPhotoKey(platform, path, expires, env.HUB_SECRET))) {
        return new Response('Forbidden', { status: 403 });
      }

      const segments = path.split('/');
      if (segments.some(segment => !segment || segment === '.' || segment === '..')) {
        return new Response('Forbidden', { status: 403 });
      }
      const botToken = platform === 'bale' ? env.BALE_BOT_TOKEN : env.BOT_TOKEN;
      if (botToken) {
        const fileUrl = `${botApiOrigin(platform)}/file/bot${botToken}/${segments.map(encodeURIComponent).join('/')}`;
        try {
          const photo = await fetch(fileUrl, { redirect: 'manual' });
          if (photo.ok) {
            return new Response(photo.body, { headers: {
              'Content-Type': photo.headers.get('Content-Type') || 'application/octet-stream',
              'Cache-Control': 'private, no-store',
              'X-Content-Type-Options': 'nosniff'
            } });
          }
        } catch { /* Do not expose the upstream URL in the error. */ }
      }
      return new Response('Photo unavailable', { status: 502 });
    }

    // 2. Bot webhooks: legacy URLs still handle commands and status buttons.
    const isTgWebhook = url.pathname === '/webhook' || url.pathname === '/tg-webhook';
    const isBaleWebhook = url.pathname === '/bale-webhook';
    if (request.method === 'POST' && (isTgWebhook || isBaleWebhook)) {
      const platform = isBaleWebhook ? 'bale' : 'tg';
      const telegramSecret = isTgWebhook && env.TG_WEBHOOK_SECRET;
      const key = url.searchParams.get('key');
      // Fail closed: every webhook request must prove it comes from Telegram/Bale
      // (secret token header) or from the hub-issued ?key= for this platform.
      const headerOk = !!telegramSecret &&
        request.headers.get('X-Telegram-Bot-Api-Secret-Token') === telegramSecret;
      const keyOk = !!env.HUB_SECRET && key !== null &&
        safeEqual(key, await webhookKey(platform, env.HUB_SECRET));
      if ((telegramSecret && !headerOk) || (key !== null && !keyOk) || (!headerOk && !keyOk)) {
        return new Response('Forbidden', { status: 403 });
      }
      let update;
      try {
        update = await request.json();
      } catch {
        return Response.json({ ok: false, error: 'Bad request' }, { status: 400 });
      }
      await handleWebhookUpdate(update, env, {
        platform,
        botToken: isBaleWebhook ? env.BALE_BOT_TOKEN : env.BOT_TOKEN,
        label: isBaleWebhook ? 'بله' : 'تلگرام',
        tokenPrefix: isBaleWebhook ? 'SBB1' : 'SBT1',
        verifiedWebhook: true,
        origin: url.origin
      });
      return Response.json({ ok: true });
    }

    return Response.json({
      ok: true,
      service: 'Rasadkhaneh Unified Messenger Hub',
      platforms: {
        telegram: !!env.BOT_TOKEN,
        bale: !!env.BALE_BOT_TOKEN
      }
    });
  }
};
