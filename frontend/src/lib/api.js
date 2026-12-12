// The single place in the frontend that talks to the backend API.
const API_URL = (import.meta.env.VITE_API_URL || 'http://localhost:8000').replace(/\/+$/, '')
const TOKEN_KEY = 'awastipu_token'

const FRIENDLY_ERRORS = {
  401: 'Silakan masuk terlebih dahulu.',
  403: 'Anda tidak punya akses ke halaman ini.',
  404: 'Data tidak ditemukan.',
  413: 'Ukuran file terlalu besar.',
  429: 'Terlalu banyak permintaan. Silakan tunggu sebentar lalu coba lagi.',
  500: 'Terjadi gangguan di server kami. Silakan coba lagi beberapa saat lagi.',
}

export class ApiError extends Error {
  constructor(message, { status = 0, errors = {} } = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.errors = errors
  }
}

// --- Login token (Sanctum personal access token) ---------------------------
let onUnauthorized = () => {}

export function getToken() {
  try {
    return localStorage.getItem(TOKEN_KEY)
  } catch {
    return null
  }
}

function setToken(token) {
  try {
    if (token) localStorage.setItem(TOKEN_KEY, token)
    else localStorage.removeItem(TOKEN_KEY)
  } catch {
    // Storage unavailable (private mode): the user just stays logged out.
  }
}

/** Called when the server says the token is no longer valid (expired / revoked). */
export function setUnauthorizedHandler(handler) {
  onUnauthorized = handler
}

// --- Core request ------------------------------------------------------------
async function request(path, { responseType = 'json', ...options } = {}) {
  const token = getToken()
  const isForm = options.body instanceof FormData

  let response
  try {
    response = await fetch(`${API_URL}/api${path}`, {
      ...options,
      headers: {
        Accept: 'application/json',
        ...(options.body && !isForm ? { 'Content-Type': 'application/json' } : {}),
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
        ...options.headers,
      },
    })
  } catch {
    throw new ApiError('Tidak bisa terhubung ke server. Periksa koneksi internet Anda lalu coba lagi.')
  }

  if (response.ok && responseType === 'blob') {
    return response.blob()
  }

  const data = await response.json().catch(() => null)

  if (!response.ok) {
    if (response.status === 401 && token) {
      setToken(null)
      onUnauthorized()
    }
    const message =
      data?.message && response.status < 500
        ? data.message
        : FRIENDLY_ERRORS[response.status] || FRIENDLY_ERRORS[500]
    throw new ApiError(message, { status: response.status, errors: data?.errors || {} })
  }

  return data
}

const json = (body) => JSON.stringify(body)

// --- Health ------------------------------------------------------------------
export function getHealth() {
  return request('/health')
}

// --- Checks ------------------------------------------------------------------
/** Check a pasted message. Returns the result object (`data` of the API response). */
export async function createCheck(text) {
  const response = await request('/checks', { method: 'POST', body: json({ text }) })
  return response.data
}

/** Load a saved check result by its public id. */
export async function getCheck(id) {
  const response = await request(`/checks/${encodeURIComponent(id)}`)
  return response.data
}

// --- Auth --------------------------------------------------------------------
export async function register({ name, email, password, passwordConfirmation }) {
  const response = await request('/auth/register', {
    method: 'POST',
    body: json({ name, email, password, password_confirmation: passwordConfirmation }),
  })
  setToken(response.data.token)
  return response.data.user
}

export async function login({ email, password }) {
  const response = await request('/auth/login', { method: 'POST', body: json({ email, password }) })
  setToken(response.data.token)
  return response.data.user
}

export async function logout() {
  try {
    await request('/auth/logout', { method: 'POST' })
  } finally {
    setToken(null)
  }
}

export async function getMe() {
  const response = await request('/me')
  return response.data
}

// --- Reports -----------------------------------------------------------------
/**
 * Send a fraud report with evidence images.
 * @param {{entityType: string, entityValue: string, bankName?: string, modus: string, description: string, evidences: File[]}} report
 */
export async function createReport({ entityType, entityValue, bankName, modus, description, evidences }) {
  const form = new FormData()
  form.append('entity_type', entityType)
  form.append('entity_value', entityValue)
  if (bankName) form.append('bank_name', bankName)
  form.append('modus', modus)
  form.append('description', description)
  evidences.forEach((file) => form.append('evidences[]', file))

  const response = await request('/reports', { method: 'POST', body: form })
  return response.data
}

export async function getMyReports() {
  const response = await request('/me/reports')
  return response.data
}

// --- Admin ---------------------------------------------------------------------
/** @param {'pending'|'approved'|'rejected'} status */
export async function getAdminReports(status = 'pending', page = 1) {
  const params = new URLSearchParams({ status, page: String(page) })
  return request(`/admin/reports?${params}`) // { data, meta, links }
}

export async function getAdminReport(id) {
  const response = await request(`/admin/reports/${encodeURIComponent(id)}`)
  return response.data
}

/**
 * Evidence images live on private storage and need the login token, so they
 * cannot be used as a plain <img src>. Returns an object URL; the caller must
 * call URL.revokeObjectURL() when done.
 */
export async function getEvidenceUrl(evidenceId) {
  const blob = await request(`/admin/evidences/${encodeURIComponent(evidenceId)}`, { responseType: 'blob' })
  return URL.createObjectURL(blob)
}

export async function approveReport(id) {
  const response = await request(`/admin/reports/${encodeURIComponent(id)}/approve`, { method: 'PATCH' })
  return response.data
}

export async function rejectReport(id, reason) {
  const response = await request(`/admin/reports/${encodeURIComponent(id)}/reject`, {
    method: 'PATCH',
    body: json({ reason }),
  })
  return response.data
}

export async function getAdminStats() {
  const response = await request('/admin/stats')
  return response.data
}
