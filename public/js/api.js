/**
 * api.js — URL helper and fetch() wrapper for JSON backend endpoints.
 */
function appUrl(path) {
  const base = window.__BASE_URL__ || '';
  const clean = '/' + String(path || '').replace(/^\/+/, '');
  return base + (clean === '/' ? '/' : clean);
}

const api = (() => {
  async function request(method, url, body) {
    const opts = {
      method,
      credentials: 'same-origin',
      headers: { Accept: 'application/json' },
    };
    if (body !== undefined) {
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(body);
    }

    try {
      const res = await fetch(appUrl(url), opts);
      let data = {};
      try {
        data = await res.json();
      } catch {
        data = {};
      }
      return {
        ok: res.ok && data.ok !== false,
        status: res.status,
        ...data,
      };
    } catch {
      return {
        ok: false,
        status: 0,
        msg: 'Network error. Please check that Apache and MySQL are running in XAMPP.',
      };
    }
  }

  return {
    get:   url => request('GET', url),
    post:  (url, body) => request('POST', url, body),
    put:   (url, body) => request('PUT', url, body),
    patch: (url, body) => request('PATCH', url, body),
    del:   url => request('DELETE', url),
  };
})();
