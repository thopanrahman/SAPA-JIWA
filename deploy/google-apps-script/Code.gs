/**
 * SAPA JIWA V2 — Email Gateway Google Apps Script + Gmail
 *
 * Hanya bertugas mengirim email transaksional (verifikasi & reset password)
 * yang sudah ditandatangani HMAC-SHA256 oleh backend Laravel SAPA JIWA V2.
 *
 * KONFIGURASI WAJIB DI PROJECT SETTINGS -> SCRIPT PROPERTIES:
 * - GATEWAY_SECRET    : Rahasia bersama minimal 32 karakter (sama dengan GOOGLE_APPS_SCRIPT_SECRET di Railway).
 * - ALLOWED_APP_URL   : (Disarankan) Awalan URL aplikasi yang sah, bisa satu URL atau beberapa URL dipisahkan koma,
 *                       mis. https://sapa-jiwa-v2.up.railway.app,http://127.0.0.1:8000,http://localhost:8000
 * - DEFAULT_FROM_NAME : (Opsional) Nama pengirim, default "SAPA JIWA".
 *
 * DEPLOYMENT WEB APP:
 * - Execute as        : Me (akun Gmail pengirim)
 * - Who has access    : Anyone (akses publik dilindungi oleh verifikasi HMAC-SHA256 + timestamp + nonce)
 */

var MAX_CLOCK_SKEW_SECONDS = 300; // +/- 5 menit
var NONCE_TTL_SECONDS = 600;      // 10 menit anti-replay
var MAX_SUBJECT_LENGTH = 200;
var MAX_BODY_BYTES = 200000;      // 200 KB

function doGet() {
  return jsonResponse({
    ok: false,
    code: 'METHOD_NOT_ALLOWED',
    message: 'Gunakan POST JSON bertanda tangan.'
  });
}

function doPost(e) {
  try {
    var props = PropertiesService.getScriptProperties();
    var secret = (props.getProperty('GATEWAY_SECRET') || '').trim();
    var rawAllowedAppUrl = (props.getProperty('ALLOWED_APP_URL') || '').trim();
    var allowedAppUrls = parseAllowedAppUrls(rawAllowedAppUrl);
    var defaultFromName = (props.getProperty('DEFAULT_FROM_NAME') || 'SAPA JIWA').trim();

    if (secret.length < 32) {
      return jsonResponse({
        ok: false,
        code: 'MISCONFIGURED',
        message: 'GATEWAY_SECRET belum dikonfigurasi dengan aman (minimal 32 karakter).'
      });
    }

    if (!e || !e.postData || !e.postData.contents) {
      return jsonResponse({
        ok: false,
        code: 'BAD_REQUEST',
        message: 'Body JSON tidak ditemukan.'
      });
    }

    var payload;
    try {
      payload = JSON.parse(e.postData.contents);
    } catch (parseErr) {
      return jsonResponse({
        ok: false,
        code: 'INVALID_JSON',
        message: 'Format JSON tidak valid.'
      });
    }

    var to = String(payload.to || '').trim();
    var subject = String(payload.subject || '').trim();
    var html = String(payload.html || '');
    var text = String(payload.text || '');
    var fromName = String(payload.from_name || defaultFromName).trim() || defaultFromName;
    var replyTo = payload.reply_to ? String(payload.reply_to).trim() : '';
    var timestamp = Number(payload.timestamp || 0);
    var nonce = String(payload.nonce || '').trim();
    var signature = String(payload.signature || '').trim().toLowerCase();

    // 1. Validasi timestamp (anti-replay)
    var nowSec = Math.floor(Date.now() / 1000);
    if (!timestamp || Math.abs(nowSec - timestamp) > MAX_CLOCK_SKEW_SECONDS) {
      return jsonResponse({
        ok: false,
        code: 'EXPIRED_TIMESTAMP',
        message: 'Permintaan kedaluwarsa atau selisih waktu terlalu besar.'
      });
    }

    // 2. Validasi nonce format & replay cache
    if (!/^[a-f0-9]{16,64}$/i.test(nonce)) {
      return jsonResponse({
        ok: false,
        code: 'INVALID_NONCE',
        message: 'Nonce tidak valid.'
      });
    }

    // 3. Verifikasi tanda tangan HMAC-SHA256 sebelum menyentuh kuota/email
    var canonical = [
      'v1',
      String(timestamp),
      nonce,
      to.toLowerCase(),
      subject,
      sha256Hex(html),
      sha256Hex(text)
    ].join('\n');

    var expectedSignature = hmacSha256Hex(canonical, secret);
    if (!constantTimeEquals(expectedSignature, signature)) {
      return jsonResponse({
        ok: false,
        code: 'UNAUTHORIZED',
        message: 'Tanda tangan autentikasi tidak valid.'
      });
    }

    // 4. Anti-replay nonce (setelah signature valid agar tidak bisa di-DoS oleh pihak tak sah)
    var cache = CacheService.getScriptCache();
    var nonceKey = 'nonce_' + nonce;
    if (cache.get(nonceKey)) {
      return jsonResponse({
        ok: false,
        code: 'REPLAY_DETECTED',
        message: 'Permintaan duplikat ditolak.'
      });
    }
    cache.put(nonceKey, '1', NONCE_TTL_SECONDS);

    // 5. Validasi ketat penerima, subjek, dan isi (anti header injection & open relay)
    if (!isValidSingleEmail(to)) {
      return jsonResponse({
        ok: false,
        code: 'INVALID_RECIPIENT',
        message: 'Alamat email penerima tidak valid.'
      });
    }

    if (replyTo && !isValidSingleEmail(replyTo)) {
      return jsonResponse({
        ok: false,
        code: 'INVALID_REPLY_TO',
        message: 'Alamat reply-to tidak valid.'
      });
    }

    if (!subject || subject.length > MAX_SUBJECT_LENGTH || /[\r\n]/.test(subject)) {
      return jsonResponse({
        ok: false,
        code: 'INVALID_SUBJECT',
        message: 'Subjek email tidak valid.'
      });
    }

    if (/[\r\n]/.test(fromName) || fromName.length > 80) {
      fromName = defaultFromName;
    }

    if ((!html && !text) || (html.length + text.length) > MAX_BODY_BYTES) {
      return jsonResponse({
        ok: false,
        code: 'INVALID_BODY',
        message: 'Isi email kosong atau melebihi batas ukuran.'
      });
    }

    if (rawAllowedAppUrl) {
      if (allowedAppUrls.length === 0) {
        return jsonResponse({
          ok: false,
          code: 'MISCONFIGURED',
          message: 'ALLOWED_APP_URL tidak memuat URL aplikasi yang valid.'
        });
      }

      var combined = html + '\n' + text;
      var hasAllowedUrl = allowedAppUrls.some(function (allowedUrl) {
        return combined.indexOf(allowedUrl) !== -1;
      });

      if (!hasAllowedUrl) {
        return jsonResponse({
          ok: false,
          code: 'DISALLOWED_CONTENT',
          message: 'Konten email tidak memuat tautan aplikasi yang diizinkan.'
        });
      }
    }

    // 6. Cek sisa kuota harian Gmail Apps Script sebelum mengirim
    var remainingBefore = MailApp.getRemainingDailyQuota();
    if (remainingBefore < 1) {
      return jsonResponse({
        ok: false,
        code: 'QUOTA_EXCEEDED',
        message: 'Kuota pengiriman harian Gmail Apps Script telah habis.'
      });
    }

    // 7. Kirim email melalui Gmail (MailApp)
    var options = {
      name: fromName,
      htmlBody: html || undefined
    };
    if (replyTo) {
      options.replyTo = replyTo;
    }

    MailApp.sendEmail(to, subject, text || 'Silakan buka email ini pada klien yang mendukung HTML.', options);

    return jsonResponse({
      ok: true,
      remaining_quota: MailApp.getRemainingDailyQuota()
    });
  } catch (err) {
    return jsonResponse({
      ok: false,
      code: 'INTERNAL_ERROR',
      message: 'Terjadi kesalahan internal pada email gateway.'
    });
  }
}

/**
 * Jalankan fungsi ini SEKALI secara manual dari Apps Script Editor
 * untuk memberikan izin (OAuth consent) MailApp & memeriksa konfigurasi.
 */
function setupCheck() {
  var props = PropertiesService.getScriptProperties();
  var secret = (props.getProperty('GATEWAY_SECRET') || '').trim();
  var rawAllowedAppUrl = (props.getProperty('ALLOWED_APP_URL') || '').trim();
  var allowedAppUrls = parseAllowedAppUrls(rawAllowedAppUrl);
  var remaining = MailApp.getRemainingDailyQuota();

  Logger.log('GATEWAY_SECRET configured (>=32 chars): ' + (secret.length >= 32));
  Logger.log('ALLOWED_APP_URL count: ' + allowedAppUrls.length);
  Logger.log('ALLOWED_APP_URL: ' + (allowedAppUrls.length ? allowedAppUrls.join(', ') : '(not set)'));
  Logger.log('Remaining daily Gmail quota: ' + remaining);
}

function parseAllowedAppUrls(rawValue) {
  if (!rawValue) {
    return [];
  }

  return String(rawValue)
    .split(',')
    .map(function (item) {
      return item.trim().replace(/\/+$/, '');
    })
    .filter(function (item) {
      return /^https?:\/\/[^\s]+$/i.test(item);
    });
}

function isValidSingleEmail(value) {
  if (!value || value.length > 254 || /[\r\n,;\s<>]/.test(value)) {
    return false;
  }
  return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value);
}

function sha256Hex(input) {
  var bytes = Utilities.computeDigest(Utilities.DigestAlgorithm.SHA_256, input, Utilities.Charset.UTF_8);
  return bytesToHex(bytes);
}

function hmacSha256Hex(input, secret) {
  var bytes = Utilities.computeHmacSha256Signature(input, secret, Utilities.Charset.UTF_8);
  return bytesToHex(bytes);
}

function bytesToHex(bytes) {
  var hex = [];
  for (var i = 0; i < bytes.length; i++) {
    var v = (bytes[i] < 0 ? bytes[i] + 256 : bytes[i]).toString(16);
    hex.push(v.length === 1 ? '0' + v : v);
  }
  return hex.join('');
}

function constantTimeEquals(a, b) {
  if (typeof a !== 'string' || typeof b !== 'string' || a.length !== b.length || a.length === 0) {
    return false;
  }
  var diff = 0;
  for (var i = 0; i < a.length; i++) {
    diff |= a.charCodeAt(i) ^ b.charCodeAt(i);
  }
  return diff === 0;
}

function jsonResponse(obj) {
  return ContentService
    .createTextOutput(JSON.stringify(obj))
    .setMimeType(ContentService.MimeType.JSON);
}
