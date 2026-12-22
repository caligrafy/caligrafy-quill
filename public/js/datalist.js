/*
 * datalist.js (Caligrafy Quill 2.40.0): the lists of +datalist (application/views/default/modules/datalist.pug)
 * The quick filters stay on one row: those that do not fit go in More, in their order (All and the chosen one stay on
 * the row while they fit). The search follows each key: the page is asked again for the words typed and its results
 * and filters replace these, without leaving the page; an emptied field shows every record again.
 * Without this script the list still works: the filters scroll sideways and the search is a form.
 */
(function () {
  'use strict'

  function setUp(list) {
    var tools = list.querySelector('.cq-list-tools')
    var results = list.querySelector('[data-list-results]')
    if (!tools || !results) return
    var bar = tools.querySelector('.cq-filter-bar'), more = tools.querySelector('.cq-filter-more')
    var menu = more ? more.querySelector('.cq-filter-more-menu') : null
    var chips = bar ? Array.prototype.slice.call(bar.children) : []

    function fit() {
      if (!bar || !more) return
      bar.classList.add('is-fitted')
      chips.forEach(function (c) { bar.appendChild(c) })
      bar.hidden = false
      more.hidden = true
      if (bar.scrollWidth <= bar.clientWidth) return
      more.hidden = false
      var movable = chips.filter(function (c, i) { return i > 0 && !c.classList.contains('active') })
      while (bar.scrollWidth > bar.clientWidth && movable.length) menu.insertBefore(movable.pop(), menu.firstChild)
      // still too narrow (a phone, a long name): the chosen filter goes in the menu too, and its name on the button
      var active = bar.querySelector('a.active'), label = more.querySelector('.cq-filter-more-label')
      if (bar.scrollWidth > bar.clientWidth && active && active !== chips[0]) {
        menu.insertBefore(active, Array.prototype.find.call(menu.children, function (c) { return chips.indexOf(c) > chips.indexOf(active) }) || null)
      }
      // narrower still (a phone with the search open): every filter goes in the menu, the button names the one shown
      if (bar.scrollWidth > bar.clientWidth) {
        Array.prototype.slice.call(bar.children).reverse().forEach(function (c) { menu.insertBefore(c, menu.firstChild) })
        bar.hidden = true
      }
      var chosen = menu.querySelector('a.active')
      more.classList.toggle('has-active', !!chosen)
      label.textContent = chosen ? chosen.firstChild.textContent.trim() : 'More'
      more.querySelector('summary').setAttribute('aria-label', (chosen ? label.textContent + ', chosen. ' : '') + 'More filters, ' + menu.children.length)
    }

    if (bar && more) {
      fit()
      // fitted again when the page or the search field changes width
      if (window.ResizeObserver) {
        var ro = new ResizeObserver(fit)
        ro.observe(tools)
        var box = tools.querySelector('.cq-list-search')
        if (box) ro.observe(box)
      } else {
        window.addEventListener('resize', fit)
      }
      document.addEventListener('click', function (e) { if (more.open && !more.contains(e.target)) more.open = false })
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && more.open) { more.open = false; more.querySelector('summary').focus() } })
    }

    var form = tools.querySelector('.cq-list-search'), field = form && form.querySelector('input[name=q]')
    if (!field || !window.fetch || !window.DOMParser) return
    var index = Array.prototype.indexOf.call(document.querySelectorAll('[data-list]'), list)
    var timer = null, pending = null, sent = field.value.trim()

    function show() {
      var q = field.value.trim()
      if (q === sent) return
      sent = q
      var params = new URLSearchParams()
      if (q) params.set('q', q)
      Array.prototype.forEach.call(form.querySelectorAll('input[type=hidden]'), function (h) { if (h.value) params.set(h.name, h.value) })
      var url = form.getAttribute('action')
      url += params.toString() ? (url.indexOf('?') === -1 ? '?' : '&') + params : ''
      if (pending) pending.abort()
      pending = window.AbortController ? new AbortController() : null
      fetch(url, { headers: { Accept: 'text/html' }, credentials: 'same-origin', signal: pending ? pending.signal : undefined })
        .then(function (r) { if (!r.ok) throw new Error(r.status); return r.text() })
        .then(function (html) {
          var doc = new DOMParser().parseFromString(html, 'text/html')
          var theirs = doc.querySelectorAll('[data-list]')[index]
          var newResults = theirs && theirs.querySelector('[data-list-results]'), newBar = theirs && theirs.querySelector('.cq-filter-bar')
          if (!newResults || (bar && !newBar)) { location.href = url; return }
          results.innerHTML = newResults.innerHTML
          if (bar) {
            if (menu) menu.innerHTML = ''
            bar.innerHTML = ''
            chips = Array.prototype.slice.call(newBar.children).map(function (c) { return document.importNode(c, true) })
            if (more) fit()
            else chips.forEach(function (c) { bar.appendChild(c) })
          }
          history.replaceState(null, '', url)
        })
        .catch(function (e) { if (e.name !== 'AbortError') location.href = url })
    }

    field.addEventListener('input', function () {
      clearTimeout(timer)
      // an emptied field (its x included) shows every record at once; a word waits for a short pause in the typing
      timer = setTimeout(show, field.value.trim() === '' ? 0 : 250)
    })
    form.addEventListener('submit', function (e) { e.preventDefault(); clearTimeout(timer); show() })
    // Clear the search: the same as emptying the field, without leaving the page
    results.addEventListener('click', function (e) {
      var link = e.target.closest && e.target.closest('.cq-list-result a')
      if (!link) return
      e.preventDefault()
      field.value = ''
      clearTimeout(timer)
      show()
    })
  }

  function start() { Array.prototype.forEach.call(document.querySelectorAll('[data-list]'), setUp) }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start)
  else start()
})()
