// Client-side checks for evidence images (the backend validates again).
export const MAX_FILES = 3
export const MAX_SIZE = 5 * 1024 * 1024
export const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp']

/** Returns an error message for files that cannot be uploaded, or '' when all are fine. */
export function validateFiles(files) {
  if (files.length > MAX_FILES) return `Maksimal ${MAX_FILES} gambar bukti.`
  if (files.some((f) => !ALLOWED_TYPES.includes(f.type))) return 'Bukti harus berupa gambar JPG, PNG, atau WEBP.'
  if (files.some((f) => f.size > MAX_SIZE)) return 'Ukuran setiap gambar maksimal 5 MB.'
  return ''
}
