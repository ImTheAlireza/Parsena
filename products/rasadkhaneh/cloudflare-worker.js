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

async function createGroupToken(chatId, threadId, groupTitle, secret, platform = 'tg') {
  const prefix = platform === 'bale' ? 'SBB1' : 'SBT1';
  const payload = JSON.stringify({
    c: chatId,
    t: platform === 'tg' ? (threadId || 0) : 0,
    g: String(groupTitle || (platform === 'bale' ? 'گروه بله' : 'گروه تلگرام')).slice(0, 80),
    p: platform
  });
  const b64 = toBase64Url(payload);
  const sig = (await hmacHex(b64, secret)).slice(0, 32);
  return `${prefix}.${b64}.${sig}`;
}

async function verifyGroupToken(token, secret) {
  if (!token || (!token.startsWith('SBT1.') && !token.startsWith('SBB1.'))) return null;
  const parts = token.split('.');
  if (parts.length !== 3) return null;
  const expected = (await hmacHex(parts[1], secret)).slice(0, 32);
  if (parts[2] !== expected) return null;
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

async function callBotApi(platform, botToken, method, body) {
  const base = platform === 'bale'
    ? `https://tapi.bale.ai/bot${botToken}`
    : `https://api.telegram.org/bot${botToken}`;
  const res = await fetch(`${base}/${method}`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(body)
  });
  const text = await res.text();
  try {
    return JSON.parse(text);
  } catch {
    return { ok: false, error_code: res.status, description: text.slice(0, 200) };
  }
}

async function sendOrEditMessage(platform, botToken, method, payload) {
  // Bale does not parse parse_mode=HTML (silently renders literal <b>/<code> tags),
  // and natively formats Markdown (*bold*, `code`, [label](url)). Convert proactively!
  if (platform === 'bale') {
    const baleBody = { ...payload, text: htmlToBaleMarkdown(payload.text) };
    delete baleBody.parse_mode;
    delete baleBody.disable_web_page_preview;
    let res = await callBotApi('bale', botToken, method, baleBody);
    if (res && res.ok) return res;

    const plainBody = { ...baleBody, text: htmlToPlainText(payload.text) };
    return callBotApi('bale', botToken, method, plainBody);
  }

  let res = await callBotApi(platform, botToken, method, payload);
  if (res && res.ok) return res;

  // Telegram fallback if HTML entity parsing fails
  if (res && res.description && /entit|can't parse|unsupported start tag|can't find end tag/i.test(res.description)) {
    const plainBody = { ...payload, text: htmlToPlainText(payload.text) };
    delete plainBody.parse_mode;
    return callBotApi(platform, botToken, method, plainBody);
  }
  return res;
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

async function handleWebhookUpdate(update, env, ctx) {
  const { platform, botToken, label, tokenPrefix } = ctx;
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
      const groupToken = await createGroupToken(
        msg.chat.id,
        threadId,
        msg.chat.title || `گروه ${label} فروشگاه`,
        env.HUB_SECRET,
        platform
      );
      const sendBody = {
        chat_id: msg.chat.id,
        parse_mode: 'HTML',
        text:
          `🔑 <b>توکن اختصاصی اتصال این گروه ${label} به رصدخانه:</b>\n\n` +
          `<code>${groupToken}</code>\n\n` +
          `☝️ کد بالا را کپی کرده و در پنل وردپرس خود در بخش <b>سفارش‌ها ← پیام‌رسان‌ها ← تب ${label}</b> قرار دهید و دکمه «سینک و ارسال پیام تست» را بزنید.`
      };
      if (threadId > 0) sendBody.message_thread_id = threadId;
      await sendOrEditMessage(platform, botToken, 'sendMessage', sendBody);
      return;
    }

    // Interactive Group Slash Commands (/help, /today, /pending, /lowstock, /order 123)
    if (chatType === 'group' || chatType === 'supergroup') {
      const replyToGroup = async (text, buttons) => {
        const body = {
          chat_id: msg.chat.id,
          text,
          parse_mode: 'HTML',
          disable_web_page_preview: true
        };
        if (threadId > 0) body.message_thread_id = threadId;
        if (Array.isArray(buttons) && buttons.length) body.reply_markup = { inline_keyboard: buttons };
        return sendOrEditMessage(platform, botToken, 'sendMessage', body);
      };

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

        let site = null;
        try { site = JSON.parse(rawChatSite); } catch { site = null; }
        if (!site || !site.url || !site.sec) {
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
        const sig = await hmacHex(reqBody, site.sec);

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
  if (cb && cb.data && cb.data.startsWith('sb_noop:')) {
    const curLbl = cb.data.slice(8);
    await callBotApi(platform, botToken, 'answerCallbackQuery', {
      callback_query_id: cb.id,
      text: `این سفارش هم‌اکنون در وضعیت «${curLbl}» قرار دارد.`
    });
    return;
  }

  if (cb && cb.data && cb.data.startsWith('sb:')) {
    const [, siteId, orderId, nextStatus] = cb.data.split(':');
    if (!env.RASADKHANEH_KV) {
      await callBotApi(platform, botToken, 'answerCallbackQuery', {
        callback_query_id: cb.id,
        text: 'برای فعال‌سازی دکمه‌های شیشه‌ای، فضای KV را در کلودفلر متصل کنید.',
        show_alert: true
      });
      return;
    }

    const rawSite = await env.RASADKHANEH_KV.get(`site:${siteId}`);
    if (!rawSite) {
      await callBotApi(platform, botToken, 'answerCallbackQuery', {
        callback_query_id: cb.id,
        text: 'این فروشگاه در حافظه KV پیدا نشد. یک‌بار دکمه «سینک و ارسال پیام تست» را در پنل رصدخانه بزنید.',
        show_alert: true
      });
      return;
    }

    let site = null;
    try { site = JSON.parse(rawSite); } catch { site = null; }
    if (!site || !site.url || !site.sec) {
      await callBotApi(platform, botToken, 'answerCallbackQuery', {
        callback_query_id: cb.id,
        text: 'اطلاعات اتصال فروشگاه ناقص است. یک‌بار دکمه سینک را بزنید.',
        show_alert: true
      });
      return;
    }

    if (isLocalSiteUrl(site.url)) {
      await callBotApi(platform, botToken, 'answerCallbackQuery', {
        callback_query_id: cb.id,
        text: '⚠️ سایت شما روی لوکال‌هاست (Local) است و از اینترنت قابل دسترس نیست. روی هاست آنلاین این دکمه وضعیت سفارش را درجا تغییر می‌دهد!',
        show_alert: true
      });
      return;
    }

    const actor = cb.from?.username ? `@${cb.from.username}` : (cb.from?.first_name || label);
    const reqBody = JSON.stringify({
      order_id: Number(orderId),
      status: nextStatus,
      actor,
      platform,
      platform_label: label
    });
    const sig = await hmacHex(reqBody, site.sec);

    try {
      const wpRes = await fetch(site.url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'User-Agent': 'Mozilla/5.0 (compatible; RasadkhanehBot/2.0)',
          'X-Rasadkhaneh-Signature': sig
        },
        body: reqBody
      });
      const wpJson = await wpRes.json();

      if (wpJson && wpJson.success && wpJson.data) {
        if (cb.message && wpJson.data.updatedText) {
          await sendOrEditMessage(platform, botToken, 'editMessageText', {
            chat_id: cb.message.chat.id,
            message_id: cb.message.message_id,
            text: wpJson.data.updatedText,
            parse_mode: 'HTML',
            disable_web_page_preview: true,
            reply_markup: Array.isArray(wpJson.data.buttons) && wpJson.data.buttons.length
              ? { inline_keyboard: wpJson.data.buttons }
              : undefined
          });
        }
        await callBotApi(platform, botToken, 'answerCallbackQuery', {
          callback_query_id: cb.id,
          text: `✅ وضعیت سفارش #${orderId} به «${wpJson.data.statusLabel}» تغییر کرد.`
        });
      } else {
        await callBotApi(platform, botToken, 'answerCallbackQuery', {
          callback_query_id: cb.id,
          text: 'خطا در تغییر وضعیت سفارش در سایت.',
          show_alert: true
        });
      }
    } catch {
      await callBotApi(platform, botToken, 'answerCallbackQuery', {
        callback_query_id: cb.id,
        text: 'عدم دسترسی موقت به وب‌سایت فروشگاه.',
        show_alert: true
      });
    }
  }
}

export default {
  async fetch(request, env) {
    const url = new URL(request.url);

    if (request.method === 'OPTIONS') {
      return new Response(null, { status: 204 });
    }

    // Helper endpoint to register Telegram & Bale Webhooks in 1 click: GET /setup-webhook?key=HUB_SECRET
    if (request.method === 'GET' && url.pathname === '/setup-webhook') {
      if (!env.HUB_SECRET || url.searchParams.get('key') !== env.HUB_SECRET) {
        return Response.json({ ok: false, error: 'Unauthorized' }, { status: 403 });
      }
      const out = { ok: true };
      if (env.BOT_TOKEN) {
        const tgPayload = {
          url: `${url.origin}/webhook`,
          allowed_updates: ['message', 'callback_query', 'my_chat_member']
        };
        if (env.TG_WEBHOOK_SECRET) tgPayload.secret_token = env.TG_WEBHOOK_SECRET;
        out.telegram = await callBotApi('tg', env.BOT_TOKEN, 'setWebhook', tgPayload);
      }
      if (env.BALE_BOT_TOKEN) {
        out.bale = await callBotApi('bale', env.BALE_BOT_TOKEN, 'setWebhook', {
          url: `${url.origin}/bale-webhook`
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

      // Save site webhook credentials in KV (if bound) so Inline Keyboard buttons & Group Commands work 2-way
      if (env.RASADKHANEH_KV && body.site && body.site.id && body.site.callback_url && body.site.callback_secret) {
        const siteRecord = JSON.stringify({
          url: body.site.callback_url,
          sec: body.site.callback_secret,
          name: body.site.name || ''
        });
        await env.RASADKHANEH_KV.put(`site:${body.site.id}`, siteRecord);
        await env.RASADKHANEH_KV.put(`${platform}:chat:${decoded.c}`, siteRecord);
        if (platform === 'tg') {
          await env.RASADKHANEH_KV.put(`chat:${decoded.c}`, siteRecord);
        }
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

      const sendRes = await sendOrEditMessage(platform, botToken, 'sendMessage', msgPayload);
      if (!sendRes || !sendRes.ok) {
        return Response.json({
          ok: false,
          error: `خطای ${platLbl}: ${(sendRes && sendRes.description) || `ارسال پیام به گروه ${platLbl} ناموفق بود (مطمئن شوید ربات هنوز عضو و ادمین گروه است).`}`
        }, { status: 400 });
      }

      return Response.json({
        ok: true,
        platform,
        group_title: decoded.g || `گروه ${platLbl}`,
        message_id: sendRes.result?.message_id || 0
      });
    }

    // 2A. Telegram Bot Webhook (/webhook)
    if (request.method === 'POST' && (url.pathname === '/webhook' || url.pathname === '/tg-webhook')) {
      if (env.TG_WEBHOOK_SECRET) {
        const hdr = request.headers.get('X-Telegram-Bot-Api-Secret-Token');
        if (hdr !== env.TG_WEBHOOK_SECRET) {
          return new Response('Forbidden', { status: 403 });
        }
      }
      const update = await request.json();
      await handleWebhookUpdate(update, env, {
        platform: 'tg',
        botToken: env.BOT_TOKEN,
        label: 'تلگرام',
        tokenPrefix: 'SBT1'
      });
      return Response.json({ ok: true });
    }

    // 2B. Bale Bot Webhook (/bale-webhook)
    if (request.method === 'POST' && url.pathname === '/bale-webhook') {
      const update = await request.json();
      await handleWebhookUpdate(update, env, {
        platform: 'bale',
        botToken: env.BALE_BOT_TOKEN,
        label: 'بله',
        tokenPrefix: 'SBB1'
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
