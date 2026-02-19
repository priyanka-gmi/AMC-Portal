const API_BASE = import.meta.env.VITE_API_URL || '/amc-ops/api/index.php';

export async function apiGet(route, params = {}) {
  const url = new URL(API_BASE, window.location.origin);
  url.searchParams.set('route', route);
  Object.entries(params).forEach(([key, value]) => {
    if (value !== undefined && value !== null) {
      url.searchParams.set(key, String(value));
    }
  });

  const response = await fetch(url);
  return response.json();
}

export async function apiPost(route, body = {}) {
  const url = new URL(API_BASE, window.location.origin);
  url.searchParams.set('route', route);

  const response = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(body),
  });

  return response.json();
}
