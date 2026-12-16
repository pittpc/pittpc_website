/* PittPC — pittpc.com
   Four small things: the phone menu, the contact form, the year in the footer and the
   price estimate. The page reads fine with scripts off; the estimate isn't shown and the
   form asks people to call. */
(function () {
  'use strict';

  /* ---------- Menu on small screens ---------- */

  var toggle = document.querySelector('.nav-toggle');
  var nav = document.getElementById('site-nav');
  function setMenu(open) {
    toggle.setAttribute('aria-expanded', String(open));
    toggle.textContent = open ? 'Close' : 'Menu';
    nav.classList.toggle('open', open);
  }
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      setMenu(toggle.getAttribute('aria-expanded') !== 'true');
    });
    nav.addEventListener('click', function (e) {
      if (e.target.closest('a')) setMenu(false);
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
        setMenu(false);
        toggle.focus();
      }
    });
  }

  /* ---------- Contact form ----------
     Sent to contact.php in the background, so the visitor stays on the page.
     contact.php first hands out a signed start time (it refuses forms that come
     back too fast, as bots do), then takes the message and emails it. */

  var form = document.getElementById('contact-form');
  if (form && window.fetch && window.FormData) {
    var statusBox = form.querySelector('.form-status');
    var sendButton = form.querySelector('button[type="submit"]');
    var CALL = 'Please call (412) 500-9434.';
    var started = null;      // the request for a start time, once made
    var earliest = 0;        // when the server will accept the form

    var say = function (text, kind) {
      statusBox.textContent = text;
      statusBox.className = 'form-status' + (kind ? ' ' + kind : '');
    };
    var start = function () {
      if (!started) {
        started = fetch(form.getAttribute('action') + '?start=1', { headers: { Accept: 'application/json' }, cache: 'no-store' })
          .then(function (r) { return r.json(); })
          .then(function (t) {
            form.elements.ts.value = t.ts;
            form.elements.sig.value = t.sig;
            earliest = Date.now() + (Number(t.wait) || 0) * 1000 + 500;
          });
        started.catch(function () { started = null; });
      }
      return started;
    };
    var restart = function () {
      started = null;
      form.elements.ts.value = '';
      form.elements.sig.value = '';
    };

    form.addEventListener('focusin', function () { start().catch(function () {}); });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      sendButton.disabled = true;
      say('Sending...');
      start()
        .then(function () {
          var wait = Math.max(0, earliest - Date.now());
          return new Promise(function (go) { setTimeout(go, wait); });
        })
        .then(function () {
          return fetch(form.getAttribute('action'), { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
        })
        .then(function (r) { return r.json(); })
        .then(function (answer) {
          if (answer.ok) {
            form.reset();
            restart();
            say(answer.message, 'is-ok');
          } else {
            if (answer.restart) restart();
            say(answer.message, 'is-error');
          }
        })
        .catch(function () {
          restart();
          say('We could not send that just now. ' + CALL, 'is-error');
        })
        .then(function () { sendButton.disabled = false; });
    });
  }

  /* ---------- Footer year ---------- */

  var year = document.getElementById('year');
  if (year) year.textContent = new Date().getFullYear();

  /* ---------- Price estimate ----------
     Prices live in the page itself: each priced row carries data-price (dollars),
     data-period (month or year), an optional data-onboard (one-time fee per unit)
     and an optional data-min (smallest number billed). Rows marked data-managed count
     toward the included support hour. Change a price in index.html and the estimate
     follows. */

  var panel = document.getElementById('estimate');
  var rows = Array.prototype.slice.call(document.querySelectorAll('.row[data-key]'));
  if (!panel || !rows.length) return;

  var EXAMPLE = { workstations: 8, sites: 1 };   // what the estimate shows before anyone touches it
  var MAX = 999;
  var touched = false;

  function money(n) {
    return '$' + Math.round(n).toLocaleString('en-US');
  }

  var items = rows.map(function (row) {
    var name = row.querySelector('h4').textContent.trim();
    var item = {
      row: row,
      key: row.dataset.key,
      name: name,
      price: Number(row.dataset.price),
      period: row.dataset.period,
      onboard: Number(row.dataset.onboard || 0),
      min: Number(row.dataset.min || 0),
      managed: row.hasAttribute('data-managed'),
      one: row.dataset.one,
      many: row.dataset.many,
      count: EXAMPLE[row.dataset.key] || 0
    };

    var box = document.createElement('div');
    box.className = 'qty';
    box.innerHTML =
      '<button type="button" data-step="-1" aria-label="' + name + ': one fewer">&minus;</button>' +
      '<input type="number" inputmode="numeric" min="0" max="' + MAX + '" step="1" value="' + item.count + '" aria-label="' + name + ': how many">' +
      '<button type="button" data-step="1" aria-label="' + name + ': one more">+</button>';
    row.appendChild(box);
    item.input = box.querySelector('input');

    if (item.min) {
      item.note = document.createElement('p');
      item.note.className = 'qty-note';
      item.note.hidden = true;
      row.appendChild(item.note);
    }

    box.addEventListener('click', function (e) {
      var btn = e.target.closest('button');
      if (!btn) return;
      set(item, item.count + Number(btn.dataset.step));
    });
    item.input.addEventListener('input', function () {
      var n = parseInt(item.input.value, 10);
      set(item, isNaN(n) ? 0 : n, true);
    });
    item.input.addEventListener('blur', function () {
      item.input.value = item.count;
    });
    item.input.addEventListener('focus', function () {
      item.input.select();
    });
    return item;
  });

  function set(item, n, typing) {
    item.count = Math.max(0, Math.min(MAX, n));
    if (!typing) item.input.value = item.count;
    touched = true;
    render();
  }

  function billed(item) {
    return item.count > 0 ? Math.max(item.count, item.min) : 0;
  }

  function out(name) {
    return Array.prototype.slice.call(document.querySelectorAll('[data-out="' + name + '"]'));
  }

  function render() {
    var monthly = 0, yearly = 0, onboard = 0, managed = 0;
    var lines = [], mail = [];

    items.forEach(function (item) {
      var n = billed(item);
      var cost = n * item.price;
      item.row.classList.toggle('is-on', item.count > 0);
      if (item.note) {
        item.note.hidden = !(item.count > 0 && item.count < item.min);
        item.note.textContent = 'Billed as ' + item.min + ', the minimum.';
      }
      if (!item.count) return;

      if (item.period === 'year') yearly += cost; else monthly += cost;
      onboard += item.count * item.onboard;
      if (item.managed) managed += item.count;

      var label = item.count + ' ' + (item.count === 1 ? item.one : item.many);
      if (n !== item.count) label += ' (billed as ' + n + ')';
      var amount = money(cost) + (item.period === 'year' ? ' a year' : '');
      lines.push('<li><span>' + label + '</span><span>' + amount + '</span></li>');
      mail.push('- ' + label + ': ' + amount + (item.period === 'year' ? '' : ' a month'));
    });

    out('monthly').forEach(function (el) { el.textContent = money(monthly); });
    out('yearly').forEach(function (el) { el.textContent = money(yearly) + ' a year'; });
    out('onboard').forEach(function (el) { el.textContent = money(onboard); });
    // The included hour of basic remote support: 5 or more managed devices (data-support-min on the estimate)
    var supportMin = Number(panel.dataset.supportMin || 0);
    var support = supportMin > 0 && managed >= supportMin;
    panel.querySelector('[data-row="support"]').hidden = !support;
    panel.querySelector('[data-row="yearly"]').hidden = !yearly;
    panel.querySelector('[data-row="onboard"]').hidden = !onboard;
    out('title').forEach(function (el) {
      el.textContent = touched ? 'Your estimate' : 'Example: an office with 8 computers';
    });
    out('lines').forEach(function (el) {
      el.innerHTML = lines.length ? lines.join('') : '<li class="empty">Add a count next to any service and it shows up here.</li>';
    });

    // The same thing as text, for the contact form's message box
    var text = ['Here is my estimate from your website:'];
    if (mail.length) {
      text = text.concat(mail, ['', 'Monthly: ' + money(monthly)]);
      if (yearly) text.push('Yearly services: ' + money(yearly));
      if (onboard) text.push('One-time setup: ' + money(onboard));
      if (support) text.push('Included: 1 hour of free help each month');
    } else {
      text = ['I would like a quote.'];
    }
    estimateText = text.join('\n');
  }

  // "Send us this estimate": put it in the contact form's message box, then go there
  var estimateText = '';
  var estimateSent = '';
  panel.querySelector('[data-act="send-estimate"]').addEventListener('click', function () {
    var box = document.getElementById('f-message');
    if (!box) return;
    var rest = box.value;
    if (estimateSent && rest.indexOf(estimateSent) === 0) rest = rest.slice(estimateSent.length).replace(/^\n+/, '');
    box.value = estimateText + (rest ? '\n\n' + rest : '');
    estimateSent = estimateText;
    var first = document.getElementById('f-name');
    if (first) setTimeout(function () { first.focus({ preventScroll: true }); }, 0);
  });

  panel.querySelector('[data-act="clear"]').addEventListener('click', function () {
    items.forEach(function (item) {
      item.count = 0;
      item.input.value = 0;
    });
    touched = true;
    render();
  });

  Array.prototype.forEach.call(document.querySelectorAll('.js-only[hidden]'), function (el) {
    el.hidden = false;
  });
  render();
})();
