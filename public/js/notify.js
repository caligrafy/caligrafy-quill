// notify.js: turn notifications on in a page of a Caligrafy app (2.15.0, Caligrafy\Notify)
// <script src="{$home}public/js/notify.js"></script>, with Route::capabilities() and Route::notifications() in web.php.
// Notify.status()   unsupported, install-needed (iPhone and iPad outside the Home Screen app), denied, off or on
// Notify.enable()   asks permission (call it from a click), subscribes this browser, saves it; returns the new status.
//                   On an iPhone or iPad outside the Home Screen app it shows the guide below and returns 'install-needed'
//                   (2.42.0); Notify.enable({ guide: false }) returns it without showing anything
// Notify.guide({ name, text })  the three steps to add the site to the Home Screen, where Apple allows web push (G208).
//                   name: the app's name in step 3 (default: the page's apple-mobile-web-app-title or og:site_name);
//                   text: { title, lead, share, add, open, close } to replace the words ({name} is replaced in open)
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

  var WORDS = {
    title: 'Alerts on an iPhone',
    lead: 'Apple lets a site send alerts once it is on your Home Screen. It takes a moment:',
    share: 'Tap Share in the browser\u2019s bar.',
    add: 'Choose Add to Home Screen, then Add.',
    open: 'Open {name} from its new icon, and turn alerts on again there.',
    close: 'Got it'
  }
  var SHARE = '<svg viewBox="0 0 16 16" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" style="vertical-align:-3px"><path d="M8 1.5v9M4.75 4.75 8 1.5l3.25 3.25M5 7H3.5v7.5h9V7H11"/></svg>'
  var PLUS = '<svg viewBox="0 0 16 16" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" style="vertical-align:-3px"><rect x="2" y="2" width="12" height="12" rx="3"/><path d="M8 5v6M5 8h6"/></svg>'
  function appName () {
    var meta = document.querySelector('meta[name="apple-mobile-web-app-title"]') || document.querySelector('meta[property="og:site_name"]')
    return (meta && meta.content) || 'the app'
  }
  function escape (text) { return String(text).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c] }) }

  // The steps to the Home Screen: a dialog in the page's colors (the look's variables, plain colors without them)
  function guide (options) {
    options = options || {}
    var w = {}; for (var k in WORDS) w[k] = (options.text && options.text[k]) || WORDS[k]
    var old = document.getElementById('caligrafy-notify-guide'); if (old) old.remove()
    var box = document.createElement('dialog')
    box.id = 'caligrafy-notify-guide'
    box.setAttribute('aria-labelledby', 'caligrafy-notify-guide-title')
    box.style.cssText = 'max-width:360px;width:calc(100% - 32px);padding:22px;border:0;border-radius:var(--radius,14px);background:var(--canvas,#fff);color:var(--ink,#1c1b2e);box-shadow:0 12px 40px rgba(0,0,0,.25);font:inherit;line-height:1.45'
    var step = function (n, icon, text) {
      return '<li style="display:flex;gap:12px;align-items:flex-start;margin:0 0 12px"><b style="flex:0 0 26px;height:26px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;background:var(--primary,#111);color:var(--on-primary,#fff);font-size:.85rem">' + n + '</b><span>' + escape(text) + (icon ? ' ' + icon : '') + '</span></li>'
    }
    box.innerHTML = '<h2 id="caligrafy-notify-guide-title" style="margin:0 0 6px;font-size:1.2rem">' + escape(w.title) + '</h2>' +
      '<p style="margin:0 0 14px">' + escape(w.lead) + '</p>' +
      '<ol style="list-style:none;margin:0 0 8px;padding:0">' + step(1, SHARE, w.share) + step(2, PLUS, w.add) + step(3, '', w.open.replace('{name}', options.name || appName())) + '</ol>' +
      '<form method="dialog" style="margin:0;text-align:right"><button type="submit" class="btn btn-primary" style="min-height:44px;padding:0 20px">' + escape(w.close) + '</button></form>'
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
