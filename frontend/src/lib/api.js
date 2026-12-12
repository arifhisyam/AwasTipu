// The single place in the frontend that talks to the backend API.
const API_URL = (import.meta.env.VITE_API_URL || 'http://localhost:8000').replace(/\/+$/, '')

async function request(path, options = {}) {
  const response = await fetch(`${API_URL}/api${path}`, {
    ...options,
    headers: {
      Accept: 'application/json',
      ...(options.body ? { 'Content-Type': 'application/json' } : {}),
      ...options.headers,
    },
  })

  const data = await response.json().catch(() => null)

  if (!response.ok) {
    const error = new Error(data?.message || 'Terjadi kesalahan. Silakan coba lagi.')
    error.status = response.status
    error.errors = data?.errors || {}
    throw error
  }

  return data
}

export function getHealth() {
  return request('/health')
}
