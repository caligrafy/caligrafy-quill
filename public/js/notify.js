// notify.js: turn notifications on in a page of a Caligrafy app (2.15.0, Caligrafy\Notify)
// <script src="{$home}public/js/notify.js"></script>, with Route::capabilities() and Route::notifications() in web.php.
// Notify.status()   unsupported, install-needed (iPhone and iPad outside the Home Screen app), denied, off or on
// Notify.enable()   asks permission (call it from a click), subscribes this browser, saves it; returns the new status.
//                   On an iPhone or iPad outside the Home Screen app it shows the guide below and returns 'install-needed'
//                   (2.42.0); Notify.enable({ guide: false }) returns it without showing anything
// Notify.guide({ name, text })  the steps to add the site to the Home Screen, where Apple allows web push (G208), in the
//                   words of the browser it runs in (2.42.1): Safari 26 (the ⋯ button, Open as Web App), older Safari,
//                   Chrome, Edge or Firefox, or an app's own browser (open it in Safari first, with a Copy the link button).
//                   name: the app's name in the last step (default: apple-mobile-web-app-title, og:site_name or the title);
//                   text: { title, lead, more, share, other, add, webapp, open, inapp, copy, copied, close } replace the
//                   words ({name} in open, {device} iPhone or iPad in title and lead); browser: 'safari', 'other' or 'inapp' (and version) to show one case
// Notify.disable()  unsubscribes this browser
// Notify.test()     sends a test message to the signed-in user
// Notify.email(address), Notify.channel('email', false): the email channel; Notify.info(): what notify_status says
// Notify.inbox({ limit, before })   the signed-in user's notifications inside the app (2.32.0): items, unread, more
// Notify.read(ids)                  marks these ids read (a list), or every one with Notify.read('all'); answers unread
(function () {
  var script = document.currentScript && document.currentScript.src
  var base = script ? script.replace(/public\/js\/notify\.js(\?.*)?$/, '') : '/'
  var csrf = null

  function request (method, path, body) {
    var headers = { Accept: 'application/json' }
    var ready = method === 'GET' ? Promise.resolve() : token().then(function (t) { headers['X-CSRF-Token'] = t })
    return ready.then(function () {
      if (body !== undefined) headers['Content-Type'] = 'application/json'
      return fetch(base + 'capabilities' + path, { method: method, headers: headers, credentials: 'same-origin', body: body === undefined ? undefined : JSON.stringify(body) })
    }).then(function (response) {
      return response.json().catch(function () { return null }).then(function (json) {
        if (!response.ok) { var e = new Error((json && json.error && json.error.message) || 'Request failed'); e.status = response.status; throw e }
        return json
      })
    })
  }
  function token () {
    if (csrf !== null) return Promise.resolve(csrf)
    return request('GET', '').then(function (json) { csrf = json.csrf || ''; return csrf })
  }
  function call (name, input) { return request('POST', '/' + name, input || {}).then(function (json) { return json.data }) }

  function supported () { return 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window }
  function iosOutsideApp () {
    var ios = /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)
    var standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true
    return ios && !standalone
  }
  function worker () {
    return navigator.serviceWorker.getRegistration(base).then(function (registration) {
      return registration || navigator.serviceWorker.register(base + 'public/sw.js', { scope: base })
    }).then(function () { return navigator.serviceWorker.ready })
  }
  function key (base64) {
    var padded = (base64 + '===='.slice(base64.length % 4)).replace(/-/g, '+').replace(/_/g, '/')
    var raw = atob(padded), out = new Uint8Array(raw.length)
    for (var i = 0; i < raw.length; i++) out[i] = raw.charCodeAt(i)
    return out
  }

  function status () {
    if (iosOutsideApp() && !('PushManager' in window)) return Promise.resolve('install-needed')
    if (!supported()) return Promise.resolve('unsupported')
    if (Notification.permission === 'denied') return Promise.resolve('denied')
    return navigator.serviceWorker.getRegistration(base).then(function (registration) {
      return registration ? registration.pushManager.getSubscription() : null
    }).then(function (subscription) { return subscription && Notification.permission === 'granted' ? 'on' : 'off' })
  }

  // The words of the steps, by the browser the page runs in (2.42.1): Safari 26 hides Share under the round ⋯ button
  // next to the address, older Safari shows it in its bar, Chrome, Edge and Firefox in their own bar or menu, and an app's
  // own browser (Gmail, Instagram...) cannot add to the Home Screen at all: the page has to be opened in Safari first
  var WORDS = {
    title: 'Alerts on an {device}',
    lead: 'Apple lets a site send alerts once it is on your Home Screen. It takes a moment:',
    more: 'Tap the round button with three dots next to the address, then Share.',
    share: 'Tap Share in Safari\u2019s bar.',
    other: 'Tap Share in the address bar (or in the browser\u2019s menu).',
    add: 'Tap Add to Home Screen. Not in the list? Tap + or View More at the end of the list, then Add to Home Screen.',
    webapp: 'Keep Open as Web App on, then tap Add.',
    open: 'Open {name} from its new icon on your Home Screen, and turn alerts on again there.',
    inapp: 'This page is open inside another app, which cannot add it to your Home Screen. Open it in Safari: copy its link, paste it in Safari, then turn alerts on again there.',
    copy: 'Copy the link',
    copied: 'Copied',
    close: 'Got it'
  }
  // Apple's own symbols, drawn in the text's color: ellipsis.circle, square.and.arrow.up, plus.app
  var ICON = '<svg viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-4px;margin-left:2px">'
  var MORE = ICON + '<circle cx="10" cy="10" r="8.2"/><circle cx="6.2" cy="10" r=".9" fill="currentColor" stroke="none"/><circle cx="10" cy="10" r=".9" fill="currentColor" stroke="none"/><circle cx="13.8" cy="10" r=".9" fill="currentColor" stroke="none"/></svg>'
  var SHARE = ICON + '<path d="M7 7.5H5.5A1.5 1.5 0 0 0 4 9v7a1.5 1.5 0 0 0 1.5 1.5h9A1.5 1.5 0 0 0 16 16V9a1.5 1.5 0 0 0-1.5-1.5H13"/><path d="M10 12V1.8M7 4.6l3-2.8 3 2.8"/></svg>'
  var PLUS = ICON + '<rect x="2.5" y="2.5" width="15" height="15" rx="4"/><path d="M10 6.5v7M6.5 10h7"/></svg>'
  function appName () {
    var meta = document.querySelector('meta[name="apple-mobile-web-app-title"]') || document.querySelector('meta[property="og:site_name"]')
    return (meta && meta.content) || document.title.split(/[·|–-]/)[0].trim() || 'the app'
  }
  function escape (text) { return String(text).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c] }) }

  // Which browser of an iPhone or iPad: 'safari' (its version: Safari 26 reports an older iOS in its user agent, never
  // its own version), 'other' (Chrome, Edge, Firefox, Opera, DuckDuckGo: their own Share) or 'inapp' (an app's own browser)
  function browser () {
    var ua = navigator.userAgent
    if (/CriOS|EdgiOS|FxiOS|OPiOS|OPT\/|DuckDuckGo|Brave/.test(ua)) return { kind: 'other' }
    if (/FBAN|FBAV|Instagram|GSA\/|Line\/|Snapchat|LinkedInApp|Twitter|MicroMessenger|GmailApp|Pinterest|TikTok|musical_ly/.test(ua) || !/Safari\//.test(ua)) return { kind: 'inapp' }
    var v = ua.match(/Version\/(\d+)/)
    return { kind: 'safari', version: v ? +v[1] : 0 }
  }

  // The steps to the Home Screen: a dialog in the page's colors (the look's variables, plain colors without them)
  function guide (options) {
    options = options || {}
    var w = {}; for (var k in WORDS) w[k] = (options.text && options.text[k]) || WORDS[k]
    var where = options.browser ? { kind: options.browser, version: options.version || 0 } : browser()
    var old = document.getElementById('caligrafy-notify-guide'); if (old) old.remove()
    var box = document.createElement('dialog')
    box.id = 'caligrafy-notify-guide'
    box.setAttribute('aria-labelledby', 'caligrafy-notify-guide-title')
    box.setAttribute('data-browser', where.kind)
    box.style.cssText = 'max-width:380px;width:calc(100% - 32px);padding:22px;border:0;border-radius:var(--radius,14px);background:var(--canvas,#fff);color:var(--ink,#1c1b2e);box-shadow:0 12px 40px rgba(0,0,0,.25);font:inherit;line-height:1.45'
    var n = 0
    var step = function (text, icons) {
      return '<li style="display:flex;gap:12px;align-items:flex-start;margin:0 0 12px"><b style="flex:0 0 26px;height:26px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;background:var(--primary,#111);color:var(--on-primary,#fff);font-size:.85rem">' + (++n) + '</b><span>' + escape(text) + (icons ? ' <span style="white-space:nowrap">' + icons + '</span>' : '') + '</span></li>'
    }
    var name = options.name || appName(), steps
    var device = /iPad/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1) ? 'iPad' : 'iPhone'
    w.title = w.title.replace('{device}', device); w.lead = w.lead.replace('{device}', device)
    if (where.kind === 'inapp') {
      steps = '<p style="margin:0 0 14px">' + escape(w.inapp) + '</p>' +
        '<p style="margin:0 0 14px"><button type="button" class="btn btn-secondary" data-copy style="min-height:44px;padding:0 16px">' + escape(w.copy) + '</button></p>'
    } else {
      steps = '<p style="margin:0 0 14px">' + escape(w.lead) + '</p><ol style="list-style:none;margin:0 0 8px;padding:0">' +
        (where.kind === 'other' ? step(w.other, SHARE) : where.version >= 26 ? step(w.more, MORE + ' ' + SHARE) : step(w.share, SHARE)) +
        step(w.add, PLUS) + (where.kind === 'safari' && where.version >= 26 ? step(w.webapp) : '') + step(w.open.replace('{name}', name)) + '</ol>'
    }
    box.innerHTML = '<h2 id="caligrafy-notify-guide-title" style="margin:0 0 6px;font-size:1.2rem">' + escape(w.title) + '</h2>' + steps +
      '<form method="dialog" style="margin:0;text-align:right"><button type="submit" class="btn btn-primary" style="min-height:44px;padding:0 20px">' + escape(w.close) + '</button></form>'
    var copy = box.querySelector('[data-copy]')
    if (copy) {
      copy.addEventListener('click', function () {
        var done = function () { copy.textContent = w.copied }
        if (navigator.clipboard) navigator.clipboard.writeText(location.href).then(done, function () { window.prompt(w.copy, location.href) })
        else window.prompt(w.copy, location.href)
      })
    }
    box.addEventListener('close', function () { box.remove() })
    document.body.appendChild(box)
    if (box.showModal) box.showModal(); else box.setAttribute('open', '')
    return box
  }

  function enable (options) {
    options = options || {}
    return status().then(function (now) {
      if (now === 'install-needed' && options.guide !== false) guide(options)
      if (now === 'unsupported' || now === 'install-needed' || now === 'denied') return now
      return Notification.requestPermission().then(function (permission) {
        if (permission !== 'granted') return permission === 'denied' ? 'denied' : 'off'
        return Promise.all([worker(), call('notify_status')]).then(function (both) {
          var info = both[1]
          if (!info.push.configured) throw new Error('Push notifications are not set up on this app (php caligrafer.php notify keys)')
          return both[0].pushManager.getSubscription().then(function (existing) {
            return existing || both[0].pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: key(info.push.public_key) })
          })
        }).then(function (subscription) {
          return call('notify_subscribe', subscription.toJSON()).then(function () { return 'on' })
        })
      })
    })
  }

  function disable () {
    if (!supported()) return Promise.resolve('unsupported')
    return navigator.serviceWorker.getRegistration(base).then(function (registration) {
      return registration ? registration.pushManager.getSubscription() : null
    }).then(function (subscription) {
      if (!subscription) return 'off'
      return call('notify_unsubscribe', { endpoint: subscription.endpoint }).then(function () { return subscription.unsubscribe() }).then(function () { return 'off' })
    })
  }

  window.Notify = {
    status: status,
    enable: enable,
    guide: guide,
    disable: disable,
    test: function () { return call('notify_test') },
    info: function () { return call('notify_status') },
    email: function (address) { return call('notify_email_set', { email: address }) },
    channel: function (channel, enabled) { return call('notify_preferences', { channel: channel, enabled: enabled }) },
    inbox: function (options) { return call('notify_inbox', options || {}) },
    read: function (ids) { return call('notify_read', ids === 'all' ? { all: true } : { ids: [].concat(ids).join(',') }) }
  }
})()
