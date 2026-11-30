/**
 * Rasadkhaneh Unified Central Telegram Bot Hub (Cloudflare Worker)
 *
 * Environment Variables (Settings -> Variables and Secrets in Cloudflare):
 * - BOT_TOKEN          : Telegram Bot Token from @BotFather
 * - HUB_SECRET         : Random strong secret string (e.g. 32+ chars) for signing Group Tokens
 * - TG_WEBHOOK_SECRET  : (Optional) Secret token set on Telegram setWebhook
 *
 * Optional KV Namespace Binding (for Inline Keyboard 2-way status updates):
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

async function createGroupToken(chatId, threadId, groupTitle, secret) {
  const payload = JSON.stringify({
    c: chatId,
    t: threadId || 0,
    g: String(groupTitle || 'گروه تلگرام').slice(0, 80)
  });
  const b64 = toBase64Url(payload);
  const sig = (await hmacHex(b64, secret)).slice(0, 32);
  return `SBT1.${b64}.${sig}`;
}

async function verifyGroupToken(token, secret) {
  if (!token || !token.startsWith('SBT1.')) return null;
  const parts = token.split('.');
  if (parts.length !== 3) return null;
  const expected = (await hmacHex(parts[1], secret)).slice(0, 32);
  if (parts[2] !== expected) return null;
  try {
    return JSON.parse(fromBase64Url(parts[1]));
  } catch {
    return null;
  }
}

async function tgApi(botToken, method, body) {
  const res = await fetch(`https://api.telegram.org/bot${botToken}/${method}`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(body)
  });
  return res.json();
}

export default {
  async fetch(request, env) {
    const url = new URL(request.url);

    if (request.method === 'OPTIONS') {
      return new Response(null, { status: 204 });
    }

    // Helper endpoint to register Telegram Webhook in 1 click: GET /setup-webhook?key=HUB_SECRET
    if (request.method === 'GET' && url.pathname === '/setup-webhook') {
      if (!env.HUB_SECRET || url.searchParams.get('key') !== env.HUB_SECRET) {
        return Response.json({ ok: false, error: 'Unauthorized' }, { status: 403 });
      }
      const webhookUrl = `${url.origin}/webhook`;
      const payload = { url: webhookUrl, allowed_updates: ['message', 'callback_query', 'my_chat_member'] };
      if (env.TG_WEBHOOK_SECRET) payload.secret_token = env.TG_WEBHOOK_SECRET;
      const res = await tgApi(env.BOT_TOKEN, 'setWebhook', payload);
      return Response.json(res);
    }

    // 1. Dispatch endpoint called by Rasadkhaneh WordPress Plugin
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

      // Save site webhook credentials in KV (if bound) so Inline Keyboard buttons & Group Commands work 2-way
      if (env.RASADKHANEH_KV && body.site && body.site.id && body.site.callback_url && body.site.callback_secret) {
        const siteRecord = JSON.stringify({
          url: body.site.callback_url,
          sec: body.site.callback_secret,
          name: body.site.name || ''
        });
        await env.RASADKHANEH_KV.put(`site:${body.site.id}`, siteRecord);
        await env.RASADKHANEH_KV.put(`chat:${decoded.c}`, siteRecord);
      }

      const msgPayload = {
        chat_id: decoded.c,
        text: String(body.text || ''),
        parse_mode: body.parse_mode || 'HTML',
        disable_web_page_preview: true
      };

      const topicId = Number(body.topic_id) || Number(decoded.t) || 0;
      if (topicId > 0) {
        msgPayload.message_thread_id = topicId;
      }

      if (Array.isArray(body.buttons) && body.buttons.length > 0) {
        msgPayload.reply_markup = { inline_keyboard: body.buttons };
      }

      const tgRes = await tgApi(env.BOT_TOKEN, 'sendMessage', msgPayload);
      if (!tgRes.ok) {
        return Response.json({
          ok: false,
          error: `خطای تلگرام: ${tgRes.description || 'ارسال پیام به گروه ناموفق بود (مطمئن شوید ربات هنوز عضو و ادمین گروه است).'}`
        }, { status: 400 });
      }

      return Response.json({
        ok: true,
        group_title: decoded.g || 'گروه تلگرام',
        message_id: tgRes.result?.message_id || 0
      });
    }

    // 2. Telegram Bot Webhook (/webhook)
    if (request.method === 'POST' && url.pathname === '/webhook') {
      if (env.TG_WEBHOOK_SECRET) {
        const hdr = request.headers.get('X-Telegram-Bot-Api-Secret-Token');
        if (hdr !== env.TG_WEBHOOK_SECRET) {
          return new Response('Forbidden', { status: 403 });
        }
      }

      const update = await request.json();

      // Handle /token or /connect command inside Groups & Supergroups
      const msg = update.message;
      if (msg && msg.chat) {
        const chatType = msg.chat.type;
        const txt = String(msg.text || '').trim();

        if (chatType === 'private' && (txt.startsWith('/start') || txt.startsWith('/token'))) {
          await tgApi(env.BOT_TOKEN, 'sendMessage', {
            chat_id: msg.chat.id,
            parse_mode: 'HTML',
            text:
              '👋 <b>به ربات رسمی «رصدخانه» خوش آمدید!</b>\n\n' +
              'برای اتصال فروشگاه ووکامرس خود:\n' +
              '۱. این ربات را به <b>گروه تلگرام</b> خود اضافه کنید و دسترسی ادمین بدهید.\n' +
              '۲. داخل گروه دستور <code>/token</code> را ارسال کنید.\n' +
              '۳. توکن دریافتی را در پیشخوان وردپرس &gt; <b>سفارش‌ها &gt; ربات تلگرام</b> وارد نمایید.'
          });
          return Response.json({ ok: true });
        }

        const isBotAdded = Array.isArray(msg.new_chat_members) && msg.new_chat_members.some(m => m.is_bot);
        const isTokenCmd = /^\/(token|connect|start)(@\S+)?$/i.test(txt);

        if ((chatType === 'group' || chatType === 'supergroup') && (isTokenCmd || isBotAdded)) {
          const threadId = msg.message_thread_id || 0;
          const groupToken = await createGroupToken(msg.chat.id, threadId, msg.chat.title || 'گروه فروشگاه', env.HUB_SECRET);
          const sendBody = {
            chat_id: msg.chat.id,
            parse_mode: 'HTML',
            text:
              `🔑 <b>توکن اختصاصی اتصال این گروه به رصدخانه:</b>\n\n` +
              `<code>${groupToken}</code>\n\n` +
              `☝️ روی کد بالا بزنید تا کپی شود، سپس آن را در پنل وردپرس خود در بخش <b>سفارش‌ها &gt; ربات تلگرام</b> قرار داده و دکمه «سینک و ارسال پیام تست» را بزنید.`
          };
          if (threadId > 0) sendBody.message_thread_id = threadId;
          await tgApi(env.BOT_TOKEN, 'sendMessage', sendBody);
          return Response.json({ ok: true });
        }

        // Interactive Group Slash Commands (/help, /today, /pending, /lowstock, /order 123)
        if (chatType === 'group' || chatType === 'supergroup') {
          const threadId = msg.message_thread_id || 0;
          if (/^\/help(@\S+)?$/i.test(txt)) {
            const helpBody = {
              chat_id: msg.chat.id,
              parse_mode: 'HTML',
              text:
                '🤖 <b>دستورات هوشمند ربات رصدخانه در گروه:</b>\n' +
                '--------------------------\n' +
                '🔹 <code>/today</code> — گزارش فروش و آمار امروز\n' +
                '🔹 <code>/pending</code> — لیست سفارش‌های منتظر اقدام\n' +
                '🔹 <code>/lowstock</code> — کالاها و متغیرهای رو به اتمام\n' +
                '🔹 <code>/order 123</code> — مشاهده جزئیات کامل سفارش با کد\n' +
                '🔹 <code>/token</code> — دریافت مجدد توکن اتصال گروه'
            };
            if (threadId > 0) helpBody.message_thread_id = threadId;
            await tgApi(env.BOT_TOKEN, 'sendMessage', helpBody);
            return Response.json({ ok: true });
          }

          const cmdMatch = txt.match(/^\/(today|pending|lowstock|order)(?:@\S+)?(?:\s+(.+))?$/i);
          if (cmdMatch) {
            const threadId = msg.message_thread_id || 0;
            const cmd = cmdMatch[1].toLowerCase();
            const arg = (cmdMatch[2] || '').trim();

            // Reply helper with automatic fallback if Telegram rejects the HTML markup
            const replyToGroup = async (text, buttons) => {
              const body = {
                chat_id: msg.chat.id,
                text,
                parse_mode: 'HTML',
                disable_web_page_preview: true
              };
              if (threadId > 0) body.message_thread_id = threadId;
              if (Array.isArray(buttons) && buttons.length) body.reply_markup = { inline_keyboard: buttons };
              let res = await tgApi(env.BOT_TOKEN, 'sendMessage', body);
              if (!res.ok && res.description && /entit|can't parse|unsupported start tag|can't find end tag/i.test(res.description)) {
                delete body.parse_mode;
                body.text = String(text).replace(/<[^>]*>/g, '');
                res = await tgApi(env.BOT_TOKEN, 'sendMessage', body);
              }
              return res;
            };

            // Never fail silently: report the exact broken link in the chain
            if (!env.RASADKHANEH_KV) {
              await replyToGroup(
                '⚠️ <b>دستور در گروه فعال نشده است.</b>\n\n' +
                'فضای ذخیره‌سازی <code>KV</code> به این Worker متصل نیست، بنابراین ربات نمی‌داند این گروه به کدام فروشگاه وصل است.\n\n' +
                'یک‌بار دستور <code>/token</code> را در همین گروه بزنید و توکن را در پنل وردپرس (رصدخانه ← ربات تلگرام) ذخیره کنید.'
              );
              return Response.json({ ok: true });
            }

            const rawChatSite = await env.RASADKHANEH_KV.get(`chat:${msg.chat.id}`);
            if (!rawChatSite) {
              await replyToGroup(
                '⚠️ <b>این گروه به هیچ فروشگاهی متصل نیست.</b>\n\n' +
                'دلیل رایج: پیش از تغییر نام Worker، اتصال انجام شده و اطلاعات سایت در فضای KV ذخیره نشده است.\n\n' +
                'راه‌حل: در پنل وردپرس وارد «رصدخانه ← ربات تلگرام» شوید و یک‌بار دکمه <b>«سینک و ارسال پیام تست»</b> را بزنید.'
              );
              return Response.json({ ok: true });
            }

            let site = null;
            try { site = JSON.parse(rawChatSite); } catch { site = null; }
            if (!site || !site.url || !site.sec) {
              await replyToGroup(
                '⚠️ <b>اطلاعات اتصال این گروه در حافظه KV ناقص است.</b>\n\n' +
                'یک‌بار دکمه «سینک و ارسال پیام تست» را در پنل رصدخانه بزنید تا دوباره ذخیره شود.'
              );
              return Response.json({ ok: true });
            }

            const reqBody = JSON.stringify({ cmd, arg });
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
              return Response.json({ ok: true });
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
            return Response.json({ ok: true });
          }
        }
      }

      // Handle No-op click on already-active status button
      const cb = update.callback_query;
      if (cb && cb.data && cb.data.startsWith('sb_noop:')) {
        const curLbl = cb.data.slice(8);
        await tgApi(env.BOT_TOKEN, 'answerCallbackQuery', {
          callback_query_id: cb.id,
          text: `این سفارش هم‌اکنون در وضعیت «${curLbl}» قرار دارد.`
        });
        return Response.json({ ok: true });
      }

      // Handle Inline Keyboard Button Clicks (sb:<siteId>:<orderId>:<status>)
      if (cb && cb.data && cb.data.startsWith('sb:')) {
        const [, siteId, orderId, nextStatus] = cb.data.split(':');
        if (!env.RASADKHANEH_KV) {
          await tgApi(env.BOT_TOKEN, 'answerCallbackQuery', {
            callback_query_id: cb.id,
            text: 'برای فعال‌سازی دکمه‌های شیشه‌ای، فضای KV را در کلودفلر متصل کنید.',
            show_alert: true
          });
          return Response.json({ ok: true });
        }

        const rawSite = await env.RASADKHANEH_KV.get(`site:${siteId}`);
        if (!rawSite) {
          await tgApi(env.BOT_TOKEN, 'answerCallbackQuery', {
            callback_query_id: cb.id,
            text: 'این فروشگاه در حافظه KV پیدا نشد (معمولاً بعد از تغییر نام binding). یک‌بار دکمه «سینک و ارسال پیام تست» را در پنل رصدخانه بزنید.',
            show_alert: true
          });
          return Response.json({ ok: true });
        }

        const site = JSON.parse(rawSite);
        if (/^https?:\/\/(localhost|127\.0\.0\.1|[^/]+\.(local|test|internal))(?::\d+)?\b/i.test(site.url || '')) {
          await tgApi(env.BOT_TOKEN, 'answerCallbackQuery', {
            callback_query_id: cb.id,
            text: '⚠️ سایت شما روی لوکال‌هاست (Local) است و از اینترنت قابل دسترس نیست. روی هاست آنلاین این دکمه وضعیت سفارش را درجا تغییر می‌دهد!',
            show_alert: true
          });
          return Response.json({ ok: true });
        }

        const actor = cb.from?.username ? `@${cb.from.username}` : (cb.from?.first_name || 'تلگرام');
        const reqBody = JSON.stringify({ order_id: Number(orderId), status: nextStatus, actor });
        const sig = await hmacHex(reqBody, site.sec);

        try {
          const wpRes = await fetch(site.url, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'User-Agent': 'Mozilla/5.0 (compatible; RasadkhanehBot/1.6)',
              'X-Rasadkhaneh-Signature': sig
            },
            body: reqBody
          });
          const wpJson = await wpRes.json();

          if (wpJson && wpJson.success && wpJson.data) {
            if (cb.message && wpJson.data.updatedText) {
              await tgApi(env.BOT_TOKEN, 'editMessageText', {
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
            await tgApi(env.BOT_TOKEN, 'answerCallbackQuery', {
              callback_query_id: cb.id,
              text: `✅ وضعیت سفارش #${orderId} به «${wpJson.data.statusLabel}» تغییر کرد.`
            });
          } else {
            await tgApi(env.BOT_TOKEN, 'answerCallbackQuery', {
              callback_query_id: cb.id,
              text: 'خطا در تغییر وضعیت سفارش در سایت.',
              show_alert: true
            });
          }
        } catch {
          await tgApi(env.BOT_TOKEN, 'answerCallbackQuery', {
            callback_query_id: cb.id,
            text: 'عدم دسترسی موقت به وب‌سایت فروشگاه.',
            show_alert: true
          });
        }
        return Response.json({ ok: true });
      }

      return Response.json({ ok: true });
    }

    return Response.json({ ok: true, service: 'Rasadkhaneh Telegram Hub' });
  }
};
