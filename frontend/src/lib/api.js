export async function api(path, token, init) {
  const activeToken = token ?? sessionStorage.getItem('siasat_token')
  const response = await fetch(`/api${path}`, {
    credentials: 'same-origin',
    ...init,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      ...(activeToken ? { Authorization: `Bearer ${activeToken}` } : {}),
      ...init?.headers,
    },
  })

  if (!response.ok) {
    const body = await response.json().catch(() => ({}))
    const validationMessage = Object.values(body.errors ?? {})[0]?.[0]
    throw new Error(validationMessage ?? body.message ?? 'Terjadi kesalahan. Silakan coba kembali.')
  }

  return response.json()
}

export function readQueryParam(key, allowedValues, fallback) {
  const value = new URLSearchParams(window.location.search).get(key)
  return value && allowedValues.includes(value) ? value : fallback
}

export function syncQueryParam(key, value) {
  const url = new URL(window.location.href)
  if (url.searchParams.get(key) === value) return
  url.searchParams.set(key, value)
  window.history.pushState({ [key]: value }, '', url)
}

export function currency(value) {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(value)
}

export function readableStatus(value) {
  if (typeof value === 'boolean') return value ? 'Aktif' : 'Tidak aktif'
  if (value === null || value === undefined || value === '') return '—'
  return String(value).replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase())
}