/*
 * Avatar API mengirim path relatif (mis. /storage/avatars/x.jpg). Resolve ke
 * origin API; Vite dev tidak mem-proxy /storage dari origin frontend.
 */
export function resolveAvatarUrl(path) {
  if (!path) {
    return null
  }
  if (/^https?:\/\//i.test(path)) {
    return path
  }
  const base = import.meta.env.VITE_APP_API_BASE ?? ''
  return `${base}${path}`
}
