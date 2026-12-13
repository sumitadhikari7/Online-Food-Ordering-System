(function () {
  'use strict';
  const script = document.currentScript;
  const region = document.querySelector('[data-live-orders]');
  if (!region || !window.fetch) return;

  const url = new URL(location.href);
  url.hash = '';
  url.searchParams.delete('lang');
  url.searchParams.delete('theme');
  const pendingBadge = document.querySelector('[data-live-pending]');
  const subscriptions = new Map();
  let pusher;
  let inFlight = false;
  let queued = false;
  let timer;
  let offline = false;
  let deferredUpdate = false;

  function schedule() {
    clearTimeout(timer);
    if (document.hidden || offline) return;
    const ready = subscriptions.size > 0 && [...subscriptions.values()].every(channel => channel.subscribed);
    timer = setTimeout(refresh, ready ? 120000 : 30000);
  }

  function syncChannels(names) {
    if (!script.dataset.key || !window.Pusher) return;
    const wanted = new Set(names.split(' ').filter(Boolean));
    if (!pusher && wanted.size) {
      pusher = new Pusher(script.dataset.key, {
        cluster: script.dataset.cluster,
        forceTLS: true,
        channelAuthorization: {
          endpoint: script.dataset.auth,
          params: { csrf: script.dataset.csrf },
        },
      });
      pusher.connection.bind('state_change', schedule);
    }
    if (!pusher) return;
    for (const name of subscriptions.keys()) {
      if (wanted.has(name)) continue;
      pusher.unsubscribe(name);
      subscriptions.delete(name);
    }
    for (const name of wanted) {
      if (subscriptions.has(name)) continue;
      const channel = pusher.subscribe(name);
      subscriptions.set(name, channel);
      channel.bind('orders-changed', refresh);
      channel.bind('pusher:subscription_succeeded', refresh);
      channel.bind('pusher:subscription_error', schedule);
    }
  }

  async function refresh() {
    if (document.hidden || offline) return;
    if (inFlight) {
      queued = true;
      return;
    }
    inFlight = true;
    clearTimeout(timer);
    try {
      const response = await fetch(url, {
        cache: 'no-store',
        headers: { 'X-Bhokluma-Orders': 'refresh' },
      });
      if (!response.ok) return;
      const updated = new DOMParser().parseFromString(await response.text(), 'text/html')
        .querySelector('[data-live-orders]');
      if (!updated) {
        // A redirected admin session has ended.
        if (response.redirected && new URL(response.url).pathname.endsWith('/login.php')) {
          offline = true;
          if (pusher) pusher.disconnect();
        }
        return;
      }
      deferredUpdate = updated.innerHTML !== region.innerHTML && region.contains(document.activeElement);
      if (!deferredUpdate && updated.innerHTML !== region.innerHTML) {
        region.replaceChildren(...updated.childNodes);
      }
      if (pendingBadge) {
        pendingBadge.textContent = updated.dataset.pendingCount;
        pendingBadge.hidden = updated.dataset.pendingCount === '0';
      }
      syncChannels(updated.dataset.channels);
    } catch (_) {
      // Retry on the normal interval after a temporary network error.
    } finally {
      inFlight = false;
      if (queued) {
        queued = false;
        refresh();
      } else {
        schedule();
      }
    }
  }

  document.addEventListener('visibilitychange', () => {
    if (document.hidden) clearTimeout(timer);
    else refresh();
  });
  region.addEventListener('focusout', event => {
    if (deferredUpdate && !region.contains(event.relatedTarget)) setTimeout(refresh, 0);
  });
  syncChannels(region.dataset.channels);
  schedule();
})();
