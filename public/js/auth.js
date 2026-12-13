/**
 * auth.js — Frontend authentication client backed by Express JWT cookies.
 */
const auth = (() => {
  function current() {
    return window.__CURRENT_USER__ || null;
  }

  return {
    current,
    isLoggedIn:   () => !!current(),
    role:         () => current()?.role || null,
    isAdmin:      () => current()?.role === ROLES.ADMIN,
    isInstructor: () => current()?.role === ROLES.INSTRUCTOR,
    isStudent:    () => current()?.role === ROLES.STUDENT,

    async login(identifier, password, expectedRole = null) {
      const res = await api.post('/api/auth/login', { identifier, password, expectedRole });
      if (res.ok && res.user) {
        window.__CURRENT_USER__ = res.user;
      }
      return res;
    },

    async register(data) {
      return api.post('/api/auth/register', data);
    },

    async updateProfile(patch) {
      const res = await api.patch('/api/auth/profile', patch);
      if (res.ok && res.user) {
        window.__CURRENT_USER__ = res.user;
      }
      return res;
    },

    async logout() {
      await api.post('/api/auth/logout');
      window.__CURRENT_USER__ = null;
      window.location.href = appUrl('/');
    },
  };
})();
