/*! ui_audit.js v1 (2026-11-20) — in-page layout audit for agent UI tests (ROBIS).
 * Canonical copy: /projects/LLM.Minas.ToolsMethods/tools/web/ui_audit.js  ·  Guide: UI.Layout.Quality.md
 * Load it ONLY when the URL contains ?uiaudit=1 (outlines + panel in the screenshot) or ?uiaudit=quiet (no overlay).
 * Results: document.title = "UIAUDIT v1 fail=N warn=M … | F:CODE selector … ; W:…" (the Playwright service returns
 * page_title) and console.warn("UIAUDIT_JSON {…}") with every finding (the service returns only
 * warning/error console lines, verified 2026-11-20).
 * It finds what the service's overflow_elements cannot: text spilling out of or clipped by its box, unequal or
 * misaligned controls in a row, inconsistent form fields, almost-aligned edges, overlaps, small targets, low contrast,
 * placeholder leaks and AM/PM times. Read-only: it never changes the page except for the overlay.
 */
(function () {
  'use strict';
  if (window.__UIAUDIT_LOADED__) return;
  window.__UIAUDIT_LOADED__ = true;

  var VERSION = 1;
  var qs = new URLSearchParams(location.search);
  var MODE = qs.get('uiaudit') || 'quiet';   // overlay only when asked for with ?uiaudit=1
  var OVERLAY = MODE !== 'quiet' && MODE !== '0';
  var ORIGINAL_TITLE = document.title;
  var MAX_ELEMENTS = 6000;
  var CONTROL_SEL = 'button, input:not([type=hidden]), select, textarea, a[href], [role=button], [role=link], ' +
    '[role=tab], [role=menuitem], [role=checkbox], [role=switch], summary, [tabindex]:not([tabindex="-1"])';
  var BUTTONLIKE_SEL = 'button, input[type=submit], input[type=button], input[type=reset], [role=button], ' +
    'a.btn, a.button, a[class*="btn"], a[class*="button"]';
  var FIELD_SEL = 'input:not([type=hidden]):not([type=checkbox]):not([type=radio]):not([type=range])' +
    ':not([type=color]):not([type=file]):not([type=submit]):not([type=button]):not([type=reset]):not([type=image]), select';

  var findings, flagged;

  // ---------- helpers ----------
  function inOverlay(el) { return !!(el.closest && el.closest('[data-uiaudit]')); }
  function cs(el) { return getComputedStyle(el); }
  function rect(el) { return el.getBoundingClientRect(); }
  function visible(el) {
    if (!el.getClientRects().length) return false;
    var s = cs(el);
    if (s.visibility === 'hidden' || s.visibility === 'collapse' || parseFloat(s.opacity) === 0) return false;
    var r = rect(el);
    return r.width > 0 && r.height > 0;
  }
  function sel(el) {
    if (!el || el.nodeType !== 1) return '(page)';
    var parts = [];
    for (var i = 0; el && el.nodeType === 1 && i < 4; i++, el = el.parentElement) {
      var s = el.tagName.toLowerCase();
      if (el.id) { parts.unshift(s + '#' + el.id); break; }
      var cls = (el.getAttribute('class') || '').trim().split(/\s+/).filter(function (c) {
        return c && !/^uiaudit/.test(c);
      }).slice(0, 2);
      if (cls.length) s += '.' + cls.join('.');
      var p = el.parentElement;
      if (p && !cls.length) {
        var same = Array.prototype.filter.call(p.children, function (c) { return c.tagName === el.tagName; });
        if (same.length > 1) s += ':nth-of-type(' + (same.indexOf(el) + 1) + ')';
      }
      parts.unshift(s);
      if (el.tagName === 'BODY') break;
    }
    return parts.join('>');
  }
  function snip(el) {
    if (!el || el.nodeType !== 1) return '';
    var t = (el.value && typeof el.value === 'string' ? el.value : '') || el.innerText || el.getAttribute('aria-label') ||
      el.getAttribute('placeholder') || el.getAttribute('alt') || '';
    t = t.replace(/\s+/g, ' ').trim();
    return t.length > 32 ? t.slice(0, 31) + '…' : t;
  }
  function add(sev, code, el, msg, data) {
    findings.push({ sev: sev, code: code, sel: el ? sel(el) : '(page)', text: snip(el), msg: msg, data: data || null,
      el: el || null });
  }
  function px(v) { return Math.round(v); }
  function directText(el) {
    var t = '';
    for (var n = el.firstChild; n; n = n.nextSibling) if (n.nodeType === 3) t += n.nodeValue;
    return t.replace(/\s+/g, ' ').trim();
  }
  function hasBoxLook(el, s) {
    if (el.matches(BUTTONLIKE_SEL + ', input, select, textarea, label, td, th, li, .card, [class*="card"], ' +
      '[class*="badge"], [class*="chip"], [class*="tag"], [class*="pill"], [class*="tile"], [class*="box"]')) return true;
    if (s.overflowX !== 'visible' || s.overflowY !== 'visible') return true;
    if (s.backgroundColor && !/rgba\(0, 0, 0, 0\)|transparent/.test(s.backgroundColor)) return true;
    if (s.backgroundImage && s.backgroundImage !== 'none') return true;
    if (parseFloat(s.borderTopWidth) + parseFloat(s.borderRightWidth) + parseFloat(s.borderBottomWidth) +
      parseFloat(s.borderLeftWidth) > 0 && s.borderStyle !== 'none') return true;
    if (s.boxShadow && s.boxShadow !== 'none') return true;
    return false;
  }
  function isScroller(s) {
    return /(auto|scroll)/.test(s.overflowX) || /(auto|scroll)/.test(s.overflowY);
  }
  function positionedBetween(node, boxEl) {
    // true if the node lives in an absolutely/fixed positioned descendant of boxEl (tooltip, dropdown, badge)
    for (var p = node.nodeType === 1 ? node : node.parentElement; p && p !== boxEl; p = p.parentElement) {
      var pos = cs(p).position;
      if (pos === 'absolute' || pos === 'fixed') return true;
    }
    return false;
  }
  function parseColor(c) {
    var m = c && c.match(/rgba?\(([^)]+)\)/);
    if (!m) return null;
    var p = m[1].split(/[\s,\/]+/).filter(Boolean).map(parseFloat);
    return { r: p[0], g: p[1], b: p[2], a: p.length > 3 ? p[3] : 1 };
  }
  function blend(top, bottom) {
    var a = top.a + bottom.a * (1 - top.a);
    if (a === 0) return { r: 255, g: 255, b: 255, a: 0 };
    return {
      r: (top.r * top.a + bottom.r * bottom.a * (1 - top.a)) / a,
      g: (top.g * top.a + bottom.g * bottom.a * (1 - top.a)) / a,
      b: (top.b * top.a + bottom.b * bottom.a * (1 - top.a)) / a, a: a
    };
  }
  function effectiveBg(el) {
    var layers = [];
    for (var p = el; p && p.nodeType === 1; p = p.parentElement) {
      var s = cs(p);
      if (s.backgroundImage && s.backgroundImage !== 'none') return null;  // gradient/image: cannot judge
      var c = parseColor(s.backgroundColor);
      if (c && c.a > 0) { layers.push(c); if (c.a >= 1) break; }
    }
    var bg = { r: 255, g: 255, b: 255, a: 1 };
    for (var i = layers.length - 1; i >= 0; i--) bg = blend(layers[i], bg);
    return bg;
  }
  function lum(c) {
    function ch(v) { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }
    return 0.2126 * ch(c.r) + 0.7152 * ch(c.g) + 0.0722 * ch(c.b);
  }
  function contrast(a, b) {
    var l1 = lum(a), l2 = lum(b);
    return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
  }
  function intersect(a, b) {
    var w = Math.min(a.right, b.right) - Math.max(a.left, b.left);
    var h = Math.min(a.bottom, b.bottom) - Math.max(a.top, b.top);
    return w > 0 && h > 0 ? { w: w, h: h } : null;
  }
  function rowsOf(items) {
    // cluster elements whose vertical ranges overlap by > 50 % of the smaller height
    var rows = [];
    items.forEach(function (it) {
      var r = it.r, placed = false;
      for (var i = 0; i < rows.length && !placed; i++) {
        var q = rows[i][0].r;
        var ov = Math.min(r.bottom, q.bottom) - Math.max(r.top, q.top);
        if (ov > 0.5 * Math.min(r.height, q.height)) { rows[i].push(it); placed = true; }
      }
      if (!placed) rows.push([it]);
    });
    rows.forEach(function (row) { row.sort(function (a, b) { return a.r.left - b.r.left; }); });
    return rows;
  }
  function distinct(vals, tol) {
    var out = [];
    vals.slice().sort(function (a, b) { return a - b; }).forEach(function (v) {
      if (!out.length || v - out[out.length - 1] > tol) out.push(v);
    });
    return out;
  }
  function rowContainer(el) {
    // climb through single-child wrappers so <form><button></form><form><button></form> still form one group
    var p = el.parentElement;
    for (var i = 0; i < 3 && p && p.parentElement && p.children.length === 1; i++) p = p.parentElement;
    return p;
  }

  // ---------- checks ----------
  function checkViewportMeta() {
    var vm = document.querySelector('meta[name=viewport]');
    var c = vm ? vm.getAttribute('content') || '' : '';
    if (!/width\s*=\s*device-width/i.test(c))
      add('fail', 'VIEWPORT_META', null, 'missing <meta name="viewport" content="width=device-width, initial-scale=1">');
    if (/user-scalable\s*=\s*(no|0)|maximum-scale\s*=\s*1(\.0)?\b/i.test(c))
      add('warn', 'ZOOM_BLOCKED', null, 'viewport meta blocks pinch zoom (WCAG 1.4.4): ' + c);
  }

  function checkPageOverflow(all) {
    var vw = document.documentElement.clientWidth;
    var sw = Math.max(document.documentElement.scrollWidth, document.body ? document.body.scrollWidth : 0);
    if (sw <= vw + 1) return;
    var off = all.filter(function (el) {
      var r = rect(el);
      if (!(r.right > vw + 1 || r.left < -1) || r.width === 0) return false;
      for (var p = el.parentElement; p && p !== document.body; p = p.parentElement) {
        var s = cs(p);
        if (s.overflowX !== 'visible' && rect(p).right <= vw + 1) return false;   // clipped by a scroller
        if (s.position === 'fixed') return false;
      }
      return true;
    });
    var deepest = off.filter(function (el) { return !off.some(function (o) { return o !== el && el.contains(o); }); });
    if (!deepest.length) {
      // the boxes fit but their text does not (nowrap line, long URL/word): find the elements whose content is wider
      var wide = all.filter(function (el) {
        return el.scrollWidth > el.clientWidth + 1 && el.clientWidth > 0 && cs(el).overflowX === 'visible' &&
          rect(el).left + el.scrollWidth > vw + 1;
      });
      deepest = wide.filter(function (el) { return !wide.some(function (o) { return o !== el && el.contains(o); }); });
    }
    add('fail', 'PAGE_HSCROLL', null, 'page is ' + sw + ' px wide in a ' + vw + ' px viewport (horizontal scroll)',
      { causes: deepest.slice(0, 6).map(function (e) { return sel(e) + ' right=' + px(rect(e).right); }) });
    deepest.slice(0, 6).forEach(function (e) {
      var right = Math.max(rect(e).right, rect(e).left + e.scrollWidth);
      add('fail', 'OFFSCREEN', e, 'box or content sticks out of the viewport: left=' + px(rect(e).left) + ' right=' +
        px(right) + ' (viewport ' + vw + ')');
    });
  }

  function checkBoxOverflow(all) {
    var hits = [];
    all.forEach(function (el) {
      var tag = el.tagName;
      if (/^(HTML|BODY|svg|SVG|CANVAS|IMG|VIDEO|IFRAME|SELECT|TEXTAREA|INPUT|OPTION|PICTURE|MAP|OBJECT|EMBED)$/.test(tag)) return;
      if (el.closest('svg')) return;
      var s = cs(el);
      if (s.display === 'inline' || s.display === 'contents' || s.display === 'table-row-group') return;
      var dx = el.scrollWidth - el.clientWidth, dy = el.scrollHeight - el.clientHeight;
      if (dx <= 1 && dy <= 1) return;
      if (isScroller(s) && !el.matches(BUTTONLIKE_SEL)) return;   // intended scroll container
      if (!hasBoxLook(el, s)) return;
      // confirm with real content: text or replaced elements outside the padding box
      var r = rect(el);
      var bl = parseFloat(s.borderLeftWidth), br = parseFloat(s.borderRightWidth);
      var bt = parseFloat(s.borderTopWidth), bb = parseFloat(s.borderBottomWidth);
      var box = { left: r.left + bl, right: r.right - br, top: r.top + bt, bottom: r.bottom - bb };
      var over = 0, sample = '', axis = '';
      var walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null);
      var n, count = 0, range = document.createRange();
      while ((n = walker.nextNode()) && count < 300) {
        if (!n.nodeValue.trim()) continue;
        count++;
        if (positionedBetween(n, el)) continue;
        var ps = cs(n.parentElement);
        if (ps.visibility === 'hidden' || ps.display === 'none') continue;
        range.selectNodeContents(n);
        var rs = range.getClientRects();
        for (var i = 0; i < rs.length; i++) {
          var q = rs[i];
          var ox = Math.max(q.right - box.right, box.left - q.left, 0);
          var oy = Math.max(q.bottom - box.bottom, box.top - q.top, 0);
          if (ox > over || oy > over) { over = Math.max(ox, oy); sample = n.nodeValue.trim().slice(0, 30); axis = ox >= oy ? 'x' : 'y'; }
        }
      }
      Array.prototype.forEach.call(el.querySelectorAll('img, svg, button, input, select, a, canvas, video'), function (c) {
        if (positionedBetween(c, el) || !visible(c)) return;
        var q = rect(c);
        var ox = Math.max(q.right - box.right, box.left - q.left, 0);
        var oy = Math.max(q.bottom - box.bottom, box.top - q.top, 0);
        if (ox > over || oy > over) { over = Math.max(ox, oy); sample = '<' + c.tagName.toLowerCase() + '> ' + snip(c); axis = ox >= oy ? 'x' : 'y'; }
      });
      if (over <= 1.5) return;
      var clipped = (axis === 'x' ? s.overflowX : s.overflowY) !== 'visible';
      if (clipped && axis === 'x' && s.textOverflow === 'ellipsis') {
        var full = (el.getAttribute('title') || el.getAttribute('aria-label') || '');
        if (!full) hits.push({ el: el, sev: 'warn', code: 'ELLIPSIS_NO_TITLE',
          msg: 'text truncated with … and no title/aria-label: the full text is unreachable' });
        return;
      }
      if (clipped && s.webkitLineClamp && s.webkitLineClamp !== 'none') return;   // deliberate line clamp
      hits.push({ el: el, sev: 'fail', code: clipped ? 'TEXT_CLIPPED' : 'TEXT_SPILL',
        msg: (clipped ? 'content cut off by its box' : 'content spills outside its box') + ' by ' + px(over) + ' px (' +
          axis + ') — "' + sample + '"' });
    });
    // keep the innermost box of nested hits with the same code (overflow propagates to ancestors)
    hits.filter(function (h) {
      return !hits.some(function (o) { return o !== h && o.code === h.code && h.el.contains(o.el); });
    }).forEach(function (h) { add(h.sev, h.code, h.el, h.msg); flagged.add(h.el); });
  }

  function checkButtonWrap(buttons) {
    buttons.forEach(function (el) {
      var s = cs(el), lh = parseFloat(s.lineHeight) || parseFloat(s.fontSize) * 1.2;
      var inner = el.clientHeight - parseFloat(s.paddingTop) - parseFloat(s.paddingBottom);
      if (directText(el).length > 0 || el.innerText.trim()) {
        if (inner > lh * 1.8 && el.innerText.trim().indexOf('\n') < 0)
          add('warn', 'BUTTON_WRAP', el, 'button label wraps onto ' + Math.round(inner / lh) + ' lines (' +
            px(rect(el).width) + ' px wide): shorten the label or let the row stack');
      }
    });
  }

  function checkControlRows(buttons, fields) {
    var groups = new Map();
    buttons.concat(fields).forEach(function (el) {
      var k = rowContainer(el);
      if (!k) return;
      if (!groups.has(k)) groups.set(k, []);
      groups.get(k).push({ el: el, r: rect(el) });
    });
    groups.forEach(function (items, container) {
      if (items.length < 2) return;
      rowsOf(items).forEach(function (row) {
        if (row.length < 2) return;
        var hs = row.map(function (it) { return it.r.height; });
        var hd = distinct(hs, 2);
        if (hd.length > 1)
          add('fail', 'ROW_HEIGHT', container, 'controls in one row have different heights: ' +
            row.map(function (it) { return (snip(it.el) || it.el.tagName.toLowerCase()) + '=' + px(it.r.height); }).join(', '));
        var cy = row.map(function (it) { return it.r.top + it.r.height / 2; });
        var spread = Math.max.apply(null, cy) - Math.min.apply(null, cy);
        if (spread > 2 && hd.length === 1)
          add('fail', 'ROW_ALIGN', container, 'controls in one row are not vertically aligned (centres differ by ' +
            px(spread) + ' px)');
        var btns = row.filter(function (it) { return it.el.matches(BUTTONLIKE_SEL); });
        if (btns.length > 1) {
          var famSet = {}, sizeSet = {}, radSet = {};
          btns.forEach(function (it) {
            var s = cs(it.el);
            famSet[s.fontFamily.split(',')[0].replace(/["']/g, '').trim()] = 1;
            sizeSet[s.fontSize] = 1;
            radSet[s.borderTopLeftRadius] = 1;
          });
          if (Object.keys(famSet).length > 1)
            add('fail', 'ROW_FONT', container, 'buttons in one row use different fonts: ' + Object.keys(famSet).join(' / '));
          if (Object.keys(sizeSet).length > 1)
            add('warn', 'ROW_FONTSIZE', container, 'buttons in one row use different font sizes: ' + Object.keys(sizeSet).join(' / '));
          if (Object.keys(radSet).length > 1)
            add('warn', 'ROW_RADIUS', container, 'buttons in one row have different corner radii: ' + Object.keys(radSet).join(' / '));
        }
        if (row.length >= 3) {
          var gaps = [];
          for (var i = 1; i < row.length; i++) gaps.push(row[i].r.left - row[i - 1].r.right);
          var g = Math.max.apply(null, gaps) - Math.min.apply(null, gaps);
          if (g > 4) add('warn', 'ROW_GAP', container, 'uneven gaps between controls in one row: ' + gaps.map(px).join('/') + ' px');
        }
        if (window.matchMedia('(pointer: coarse)').matches) {
          for (var j = 1; j < row.length; j++) {
            var gap = row[j].r.left - row[j - 1].r.right;
            if (gap >= 0 && gap < 8) { add('warn', 'TARGET_SPACING', container, 'touch targets only ' + px(gap) + ' px apart (want ≥ 8 px)'); break; }
          }
        }
      });
    });
  }

  function checkFieldConsistency(fields) {
    var scopes = new Map();
    fields.forEach(function (el) {
      var k = el.closest('form, fieldset, [role=search], dialog, section, main') || document.body;
      if (!scopes.has(k)) scopes.set(k, []);
      scopes.get(k).push(el);
    });
    scopes.forEach(function (els, scope) {
      if (els.length < 2) return;
      var hs = els.map(function (e) { return rect(e).height; });
      var hd = distinct(hs, 2);
      if (hd.length > 1)
        add('fail', 'FIELD_HEIGHT', scope, 'form fields have ' + hd.length + ' different heights: ' +
          els.map(function (e) { return (e.name || e.id || e.tagName.toLowerCase()) + '=' + px(rect(e).height); }).slice(0, 8).join(', '));
      var fs = {}, ff = {}, pl = {};
      els.forEach(function (e) {
        var s = cs(e);
        fs[s.fontSize] = 1; ff[s.fontFamily.split(',')[0].replace(/["']/g, '').trim()] = 1; pl[s.paddingLeft] = 1;
      });
      if (Object.keys(ff).length > 1) add('fail', 'FIELD_FONT', scope, 'form fields use different fonts: ' + Object.keys(ff).join(' / '));
      if (Object.keys(fs).length > 1) add('warn', 'FIELD_FONTSIZE', scope, 'form fields use different font sizes: ' + Object.keys(fs).join(' / '));
      if (Object.keys(pl).length > 1) add('warn', 'FIELD_PADDING', scope, 'form fields use different inner padding: ' + Object.keys(pl).join(' / '));
    });
  }

  function checkFontInherit(buttons, fields) {
    var bodyFam = cs(document.body).fontFamily.split(',')[0].replace(/["']/g, '').trim();
    var bad = buttons.concat(fields).filter(function (e) {
      return cs(e).fontFamily.split(',')[0].replace(/["']/g, '').trim() !== bodyFam;
    });
    if (bad.length)
      add('warn', 'FONT_INHERIT', bad[0], bad.length + ' controls do not use the page font "' + bodyFam + '" (e.g. ' +
        cs(bad[0]).fontFamily.split(',')[0] + ') — add button,input,select,textarea{font:inherit}');
  }

  function checkStackAlignment(all) {
    var seen = new Set();
    all.forEach(function (el) {
      var p = el.parentElement;
      if (!p || seen.has(p)) return;
      seen.add(p);
      var kids = Array.prototype.filter.call(p.children, function (c) {
        if (!visible(c) || inOverlay(c)) return false;
        var s = cs(c);
        return s.position !== 'absolute' && s.position !== 'fixed' && s.display !== 'inline' && s.float === 'none';
      });
      if (kids.length < 3) return;
      var rs = kids.map(rect);
      for (var i = 1; i < rs.length; i++) if (rs[i].top < rs[i - 1].bottom - 1) return;   // not a vertical stack
      var lefts = rs.map(function (r) { return Math.round(r.left); });
      var counts = {};
      lefts.forEach(function (l) { counts[l] = (counts[l] || 0) + 1; });
      var mode = +Object.keys(counts).sort(function (a, b) { return counts[b] - counts[a]; })[0];
      var odd = kids.filter(function (k, i) { var d = Math.abs(lefts[i] - mode); return d >= 1 && d <= 6; });
      if (odd.length)
        add('warn', 'ALIGN_ALMOST', odd[0], odd.length + ' stacked element(s) start 1–6 px off the common left edge (' +
          mode + ' px) of ' + sel(p) + ' — almost-aligned edges look like a mistake');
    });
  }

  function checkCardRows(all) {
    var groups = new Map();
    all.forEach(function (el) {
      var p = el.parentElement;
      if (!p) return;
      var s = cs(el);
      if (!hasBoxLook(el, s) || el.matches(BUTTONLIKE_SEL + ', input, select, textarea, label, li, td, th')) return;
      var key = p;
      if (!groups.has(key)) groups.set(key, []);
      groups.get(key).push(el);
    });
    groups.forEach(function (els, parent) {
      if (els.length < 2) return;
      var byClass = {};
      els.forEach(function (e) { var k = e.tagName + '.' + (e.getAttribute('class') || ''); (byClass[k] = byClass[k] || []).push(e); });
      Object.keys(byClass).forEach(function (k) {
        var list = byClass[k];
        if (list.length < 2) return;
        rowsOf(list.map(function (e) { return { el: e, r: rect(e) }; })).forEach(function (row) {
          if (row.length < 2) return;
          var hd = distinct(row.map(function (it) { return it.r.height; }), 4);
          if (hd.length > 1)
            add('warn', 'CARD_HEIGHT', parent, 'cards in one row have different heights (' +
              row.map(function (it) { return px(it.r.height); }).join('/') + ' px) — stretch them (grid, align-items:stretch)');
          var acts = row.map(function (it) {
            var b = it.el.querySelectorAll(BUTTONLIKE_SEL);
            return b.length ? rect(b[b.length - 1]).top : null;
          });
          if (acts.every(function (a) { return a !== null; })) {
            var sp = Math.max.apply(null, acts) - Math.min.apply(null, acts);
            if (sp > 4) add('fail', 'CARD_ACTIONS', parent, 'action buttons of cards in one row sit at different heights (' +
              px(sp) + ' px apart) — make the card a flex column and give the actions margin-top:auto');
          }
        });
      });
    });
  }

  function checkOverlap(controls) {
    var list = controls.slice(0, 500).map(function (el) { return { el: el, r: rect(el) }; });
    var count = 0;
    for (var i = 0; i < list.length && count < 8; i++) {
      for (var j = i + 1; j < list.length && count < 8; j++) {
        var a = list[i], b = list[j];
        if (a.el.contains(b.el) || b.el.contains(a.el)) continue;
        if (a.el.tagName === 'LABEL' || b.el.tagName === 'LABEL') continue;
        if ((a.el.htmlFor && a.el.htmlFor === b.el.id) || (b.el.htmlFor && b.el.htmlFor === a.el.id)) continue;
        var x = intersect(a.r, b.r);
        if (x && x.w > 2 && x.h > 2) {
          add('fail', 'OVERLAP', a.el, 'overlaps another control ' + sel(b.el) + ' "' + snip(b.el) + '" by ' + px(x.w) + '×' + px(x.h) + ' px');
          count++;
        }
      }
    }
  }

  function checkTextOverlap(textEls) {
    var list = textEls.slice(0, 800).map(function (el) { return { el: el, r: rect(el) }; })
      .sort(function (a, b) { return a.r.top - b.r.top; });
    var count = 0;
    for (var i = 0; i < list.length && count < 6; i++) {
      for (var j = i + 1; j < list.length && list[j].r.top < list[i].r.bottom && count < 6; j++) {
        var a = list[i], b = list[j];
        if (a.el.contains(b.el) || b.el.contains(a.el)) continue;
        var x = intersect(a.r, b.r);
        if (x && x.w > 4 && x.h > 4) {
          add('fail', 'TEXT_OVERLAP', a.el, 'text overlaps other text ' + sel(b.el) + ' "' + snip(b.el) + '" by ' + px(x.w) + '×' + px(x.h) + ' px');
          count++;
        }
      }
    }
  }

  function checkTargets(controls) {
    var coarse = window.matchMedia('(pointer: coarse)').matches;
    var small = [], tiny = [];
    controls.forEach(function (el) {
      if (el.tagName === 'A' && cs(el).display === 'inline') {
        var p = el.parentElement;
        if (p && (p.innerText || '').trim().length > (el.innerText || '').trim().length + 10) return;  // link in running text
      }
      var r = rect(el);
      if ((el.type === 'checkbox' || el.type === 'radio')) {
        var lab = el.closest('label') || (el.id && document.querySelector('label[for="' + CSS.escape(el.id) + '"]'));
        if (lab) r = rect(lab);
      }
      if (r.width < 24 || r.height < 24) tiny.push(el);
      else if (coarse && (r.height < 44 || r.width < 44)) small.push(el);
    });
    if (tiny.length) add('fail', 'TARGET_24', tiny[0], tiny.length + ' controls smaller than 24×24 px (WCAG 2.5.8), e.g. ' +
      tiny.slice(0, 4).map(function (e) { var r = rect(e); return sel(e) + ' ' + px(r.width) + '×' + px(r.height); }).join(', '));
    if (small.length) add('warn', 'TARGET_44', small[0], small.length + ' touch targets below 44 px, e.g. ' +
      small.slice(0, 4).map(function (e) { var r = rect(e); return sel(e) + ' ' + px(r.width) + '×' + px(r.height); }).join(', '));
    if (coarse) {
      var zoom = Array.prototype.filter.call(document.querySelectorAll(FIELD_SEL + ', textarea'), function (e) {
        return visible(e) && parseFloat(cs(e).fontSize) < 16;
      });
      if (zoom.length) add('warn', 'INPUT_FONT_16', zoom[0], zoom.length + ' inputs with font-size < 16 px: iOS zooms the page on focus');
    }
  }

  function checkText(textEls) {
    var smalls = [], lows = [], pairs = {};
    textEls.forEach(function (el) {
      var s = cs(el), size = parseFloat(s.fontSize);
      if (size < 12) smalls.push(el);
      if (el.matches(':disabled, [aria-disabled=true]') || el.closest('[aria-hidden=true]')) return;
      var fg = parseColor(s.color), bg = effectiveBg(el);
      if (!fg || !bg) return;
      var c = contrast(blend(fg, bg), bg);
      var large = size >= 24 || (size >= 18.66 && parseInt(s.fontWeight, 10) >= 700);
      var need = large ? 3 : 4.5;
      if (c < need) {
        var key = s.color + '|' + JSON.stringify([Math.round(bg.r), Math.round(bg.g), Math.round(bg.b)]);
        if (!pairs[key]) { pairs[key] = 1; lows.push({ el: el, c: c, need: need }); }
      }
    });
    if (smalls.length) add('warn', 'TEXT_SMALL', smalls[0], smalls.length + ' text elements below 12 px');
    lows.slice(0, 6).forEach(function (l) {
      add('fail', 'CONTRAST', l.el, 'contrast ' + l.c.toFixed(2) + ':1 < ' + l.need + ':1 (' + cs(l.el).color + ' on computed background)');
    });
  }

  function checkContentLeaks() {
    var leak = /\bundefined\b|\bNaN\b|\[object Object\]|\{\{[^}]*\}\}|\bnull\s*(€|%|px)|Lorem ipsum/;
    var ampm = /\b\d{1,2}:\d{2}(?::\d{2})?\s?(?:AM|PM|am|pm|a\.m\.|p\.m\.|π\.μ\.|μ\.μ\.|πμ|μμ)(?![A-Za-zΑ-Ωα-ωάέήίόύώ])/;
    var w = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, null), n, nl = 0, na = 0;
    while ((n = w.nextNode())) {
      var p = n.parentElement;
      if (!p || inOverlay(p) || /^(SCRIPT|STYLE|NOSCRIPT|TEMPLATE|CODE|PRE|KBD|SAMP)$/.test(p.tagName) || !visible(p)) continue;
      var t = n.nodeValue;
      if (nl < 5 && leak.test(t)) { add('fail', 'PLACEHOLDER_LEAK', p, 'raw placeholder in the UI: "' + t.trim().slice(0, 40) + '"'); nl++; }
      if (na < 5 && ampm.test(t)) { add('fail', 'TIME_12H', p, '12-hour time in the UI (house rule: 24 h): "' + t.trim().slice(0, 40) + '"'); na++; }
    }
  }

  function checkHiddenShown() {
    Array.prototype.forEach.call(document.querySelectorAll('[hidden]'), function (el) {
      if (cs(el).display !== 'none' && !inOverlay(el))
        add('fail', 'HIDDEN_SHOWN', el, 'has the hidden attribute but CSS shows it — add [hidden]{display:none!important}');
    });
  }

  function checkSticky(all) {
    var vh = window.innerHeight, cover = 0, els = [];
    all.forEach(function (el) {
      var s = cs(el);
      if (s.position !== 'fixed' && s.position !== 'sticky') return;
      var r = rect(el);
      if (r.bottom <= 0 || r.top >= vh || r.width < window.innerWidth * 0.5) return;
      if (els.some(function (o) { return o.contains(el); })) return;
      cover += Math.min(r.bottom, vh) - Math.max(r.top, 0);
      els.push(el);
    });
    if (cover > vh * 0.35)
      add('warn', 'STICKY_COVER', els[0], 'fixed/sticky bars cover ' + Math.round(100 * cover / vh) + ' % of the viewport height');
  }

  function checkImagesAndLabels() {
    var noalt = Array.prototype.filter.call(document.images, function (i) { return visible(i) && !i.hasAttribute('alt'); });
    if (noalt.length) add('warn', 'IMG_ALT', noalt[0], noalt.length + ' visible images without an alt attribute');
    var unl = Array.prototype.filter.call(document.querySelectorAll(FIELD_SEL + ', textarea'), function (e) {
      if (!visible(e)) return false;
      if (e.getAttribute('aria-label') || e.getAttribute('aria-labelledby') || e.closest('label')) return false;
      return !(e.id && document.querySelector('label[for="' + CSS.escape(e.id) + '"]'));
    });
    if (unl.length) add('warn', 'FIELD_NO_LABEL', unl[0], unl.length + ' form fields without a label (a placeholder is not a label)');
  }

  function checkFontCount(textEls) {
    var fams = {};
    textEls.forEach(function (el) { fams[cs(el).fontFamily.split(',')[0].replace(/["']/g, '').trim()] = 1; });
    var k = Object.keys(fams);
    if (k.length > 3) add('warn', 'FONTS_MANY', null, k.length + ' font families on one page: ' + k.join(', '));
  }

  // ---------- overlay & report ----------
  function clearOverlay() {
    Array.prototype.forEach.call(document.querySelectorAll('[data-uiaudit]'), function (e) { e.remove(); });
    Array.prototype.forEach.call(document.querySelectorAll('.uiaudit-flag'), function (e) {
      e.classList.remove('uiaudit-flag', 'uiaudit-fail', 'uiaudit-warn');
    });
  }

  function drawOverlay(list) {
    var style = document.createElement('style');
    style.setAttribute('data-uiaudit', '');
    style.textContent = '.uiaudit-fail{outline:3px solid #e00000!important;outline-offset:1px!important}' +
      '.uiaudit-warn{outline:2px dashed #e07000!important;outline-offset:1px!important}' +
      '[data-uiaudit].uiaudit-badge{position:absolute;z-index:2147483646;font:700 11px/16px monospace;color:#fff;' +
      'padding:0 4px;border-radius:3px;pointer-events:none}' +
      '[data-uiaudit].uiaudit-panel{position:fixed;left:8px;bottom:8px;z-index:2147483647;max-width:min(760px,calc(100vw - 16px));' +
      'max-height:38vh;overflow:hidden;background:rgba(15,15,15,.88);color:#fff;font:12px/1.35 monospace;padding:6px 8px;' +
      'border-radius:6px;pointer-events:none;white-space:pre-wrap;word-break:break-word}';
    document.head.appendChild(style);
    var vw = document.documentElement.clientWidth;
    list.forEach(function (f, i) {
      if (!f.el || !f.el.classList) return;
      f.el.classList.add('uiaudit-flag', f.sev === 'fail' ? 'uiaudit-fail' : 'uiaudit-warn');
      var r = rect(f.el), b = document.createElement('div');
      b.setAttribute('data-uiaudit', '');
      b.className = 'uiaudit-badge';
      b.style.background = f.sev === 'fail' ? '#c00000' : '#b85c00';
      b.style.left = Math.max(0, Math.min(r.left + scrollX, vw - 40)) + 'px';
      b.style.top = Math.max(0, r.top + scrollY - 16) + 'px';
      b.textContent = String(i + 1);
      document.body.appendChild(b);
    });
    var p = document.createElement('div');
    p.setAttribute('data-uiaudit', '');
    p.className = 'uiaudit-panel';
    var nf = list.filter(function (f) { return f.sev === 'fail'; }).length;
    p.textContent = 'UIAUDIT v' + VERSION + ' · fail=' + nf + ' warn=' + (list.length - nf) + ' · ' +
      document.documentElement.clientWidth + 'px\n' + list.slice(0, 14).map(function (f, i) {
        return (i + 1) + ' ' + (f.sev === 'fail' ? 'F' : 'W') + ':' + f.code + ' ' + f.sel + ' — ' + f.msg;
      }).join('\n') + (list.length > 14 ? '\n… +' + (list.length - 14) + ' more (see console UIAUDIT_JSON)' : '');
    document.body.appendChild(p);
  }

  function run() {
    clearOverlay();
    findings = [];
    flagged = new Set();
    var all = Array.prototype.slice.call(document.body.getElementsByTagName('*'), 0, MAX_ELEMENTS)
      .filter(function (el) { return !inOverlay(el) && visible(el); });
    // visually hidden on purpose (.sr-only: 1 px box with overflow hidden / clip): ignore it and its content
    var srOnly = all.filter(function (el) {
      var r = rect(el), s = cs(el);
      return r.width <= 2 && r.height <= 2 && (s.overflow !== 'visible' || (s.clip && s.clip !== 'auto'));
    });
    if (srOnly.length) all = all.filter(function (el) { return !srOnly.some(function (h) { return h.contains(el); }); });
    var controls = all.filter(function (el) { return el.matches(CONTROL_SEL) && !el.disabled; });
    var buttons = all.filter(function (el) { return el.matches(BUTTONLIKE_SEL); });
    var fields = all.filter(function (el) { return el.matches(FIELD_SEL); });
    var textEls = all.filter(function (el) {
      var d = cs(el).display;
      return d !== 'inline' && directText(el).length > 0;
    });
    var checks = [checkViewportMeta, function () { checkPageOverflow(all); }, function () { checkBoxOverflow(all); },
      function () { checkButtonWrap(buttons); }, function () { checkControlRows(buttons, fields); },
      function () { checkFieldConsistency(fields); }, function () { checkFontInherit(buttons, fields); },
      function () { checkStackAlignment(all); }, function () { checkCardRows(all); },
      function () { checkOverlap(controls); }, function () { checkTextOverlap(textEls); },
      function () { checkTargets(controls); }, function () { checkText(textEls); }, checkContentLeaks, checkHiddenShown,
      function () { checkSticky(all); }, checkImagesAndLabels, function () { checkFontCount(textEls); }];
    checks.forEach(function (fn) {
      try { fn(); } catch (e) { findings.push({ sev: 'warn', code: 'AUDIT_ERROR', sel: '(audit)', text: '', msg: String(e), el: null }); }
    });
    findings.sort(function (a, b) { return (a.sev === 'fail' ? 0 : 1) - (b.sev === 'fail' ? 0 : 1); });
    var nf = findings.filter(function (f) { return f.sev === 'fail'; }).length;
    var report = {
      version: VERSION, url: location.href, viewport: [document.documentElement.clientWidth, window.innerHeight],
      dpr: window.devicePixelRatio, coarse: window.matchMedia('(pointer: coarse)').matches,
      elements: all.length, fail: nf, warn: findings.length - nf, original_title: ORIGINAL_TITLE,
      findings: findings.map(function (f) { return { sev: f.sev, code: f.code, sel: f.sel, text: f.text, msg: f.msg, data: f.data }; })
    };
    window.__UIAUDIT__ = report;
    var summary = 'UIAUDIT v' + VERSION + ' fail=' + nf + ' warn=' + (findings.length - nf) + ' vw=' + report.viewport[0] +
      ' coarse=' + (report.coarse ? 1 : 0) + ' | ' + findings.map(function (f) {
        return (f.sev === 'fail' ? 'F:' : 'W:') + f.code + ' ' + f.sel;
      }).join(' ; ');
    document.title = summary.length > 1800 ? summary.slice(0, 1797) + '…' : summary;
    // console.warn, not info/log: the Playwright service returns only warning/error console lines
    try { console.warn('UIAUDIT_JSON ' + JSON.stringify(report)); } catch (e) { /* ignore */ }
    if (OVERLAY) drawOverlay(findings);
    return report;
  }

  window.uiAudit = run;
  function schedule() {
    var fonts = document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve();
    fonts.then(function () {
      setTimeout(run, 600);      // first pass after fonts and initial layout
      setTimeout(run, 2500);     // second pass catches content rendered by async fetches
    });
  }
  if (document.readyState === 'complete') schedule(); else window.addEventListener('load', schedule);
})();
