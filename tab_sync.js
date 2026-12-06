(function () {
  function getSid() {
    var sid = sessionStorage.getItem('cafe_tab_sid');
    if (!sid && window.CAFE_SID) sid = window.CAFE_SID;
    if (!sid) {
      sid = (window.crypto && crypto.randomUUID)
        ? crypto.randomUUID().replace(/-/g, '').slice(0, 32)
        : String(Date.now()) + Math.random().toString(16).slice(2);
    }
    sessionStorage.setItem('cafe_tab_sid', sid);
    window.CAFE_SID = sid;
    return sid;
  }

  function addSidToUrl(urlStr, sid) {
    try {
      var u = new URL(urlStr, window.location.href);
      if (u.origin !== window.location.origin) return urlStr;
      if (!/\.php($|\?)/i.test(u.pathname + u.search) && !/\/cafeteria_project\/?$/.test(u.pathname)) {
        // still allow php pages; skip non-php assets
      }
      if (!u.searchParams.get('sid')) u.searchParams.set('sid', sid);
      return u.pathname + u.search + u.hash;
    } catch (e) {
      return urlStr;
    }
  }

  var sid = getSid();

  // Ensure current URL carries sid (so refresh/bookmark/share within tab keeps this tab session)
  try {
    var cur = new URL(window.location.href);
    if (!cur.searchParams.get('sid')) {
      cur.searchParams.set('sid', sid);
      window.location.replace(cur.pathname + cur.search + cur.hash);
      return;
    } else {
      // If URL has sid, make it the tab's sid (source of truth for this tab)
      sid = cur.searchParams.get('sid');
      sessionStorage.setItem('cafe_tab_sid', sid);
      window.CAFE_SID = sid;
    }
  } catch (e) {}

  // Rewrite internal links so navigation stays in same tab session
  function rewriteLinks() {
    var links = document.querySelectorAll('a[href]');
    links.forEach(function (a) {
      var href = a.getAttribute('href');
      if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) return;
      try {
        var u = new URL(href, window.location.href);
        if (u.origin !== window.location.origin) return;
        if (!/\.php$/i.test(u.pathname)) return;
        if (!u.searchParams.get('sid')) {
          u.searchParams.set('sid', sid);
          a.setAttribute('href', u.pathname + u.search + u.hash);
        }
      } catch (e) {}
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', rewriteLinks);
  } else {
    rewriteLinks();
  }

  // Also patch form submissions to include sid
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || form.tagName !== 'FORM') return;
    try {
      var action = form.getAttribute('action') || window.location.href;
      var u = new URL(action, window.location.href);
      if (u.origin !== window.location.origin) return;
      if (!/\.php$/i.test(u.pathname)) return;
      if (!form.querySelector('input[name="sid"]')) {
        var inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = 'sid';
        inp.value = sid;
        form.appendChild(inp);
      }
    } catch (err) {}
  }, true);

  // Helper for JS redirects
  window.cafeUrl = function (path) {
    return addSidToUrl(path, sid);
  };

  // Patch fetch() so API calls stay in this tab session
  if (window.fetch) {
    var _fetch = window.fetch.bind(window);
    window.fetch = function (input, init) {
      try {
        var url = (typeof input === 'string') ? input : (input && input.url);
        if (typeof url === 'string') {
          var u = new URL(url, window.location.href);
          if (u.origin === window.location.origin && /\.php(\?|$)/i.test(u.pathname)) {
            if (!u.searchParams.get('sid')) u.searchParams.set('sid', sid);
            var newUrl = u.pathname + u.search + u.hash;
            if (typeof input === 'string') input = newUrl;
            else if (input && input.url) input = new Request(newUrl, input);
          }
        }
      } catch (e) {}
      return _fetch(input, init);
    };
  }

  // Patch window.open so exports/downloads keep the tab session
  if (window.open) {
    var _open = window.open.bind(window);
    window.open = function (url, target, features) {
      if (typeof url === 'string') url = addSidToUrl(url, sid);
      return _open(url, target, features);
    };
  }
})();
