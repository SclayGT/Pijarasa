// Run before the stylesheet so saved preferences apply on the first render.
(() => {
  const allowed = {
    textScale: ['normal', 'large', 'xl'],
    contrast: ['normal', 'high', 'max'],
    colorMode: ['light', 'dark'],
  };
  const prefix = 'pijarasa:display:v1:';
  const validScope = (scope) => scope === 'guest' || /^[a-f0-9]{64}$/.test(scope || '');

  function sanitize(value) {
    const clean = {};
    if (!value || typeof value !== 'object' || Array.isArray(value)) return clean;
    for (const [key, options] of Object.entries(allowed)) {
      if (options.includes(value[key])) clean[key] = value[key];
    }
    return clean;
  }

  function read(scope) {
    if (!validScope(scope)) return {};
    for (const name of ['sessionStorage', 'localStorage']) {
      try {
        const raw = window[name].getItem(prefix + scope);
        if (raw !== null) return sanitize(JSON.parse(raw));
      } catch {
        // A restricted browser or invalid record must not prevent navigation.
      }
    }
    return {};
  }

  function apply(scope = document.documentElement.dataset.displayScope) {
    const saved = read(scope);
    Object.assign(document.documentElement.dataset, saved);
    return saved;
  }

  function save(key, value) {
    const scope = document.documentElement.dataset.displayScope;
    if (!validScope(scope) || !allowed[key]?.includes(value)) return false;
    const saved = { ...read(scope), [key]: value };
    for (const name of ['localStorage', 'sessionStorage']) {
      try {
        window[name].setItem(prefix + scope, JSON.stringify(saved));
        if (name === 'localStorage') {
          try { window.sessionStorage.removeItem(prefix + scope); } catch {}
        }
        return true;
      } catch {
        // Try session storage when persistent storage is unavailable.
      }
    }
    return false;
  }

  window.PijarasaDisplay = { apply, save };
  apply();
})();
