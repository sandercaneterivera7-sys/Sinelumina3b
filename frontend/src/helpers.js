export function rowsOf(d) {
  return Array.isArray(d) ? d : (d.data ?? [])
}

export function pagesOf(d) {
  return d.total_pages ?? 1
}
export function withQuery(file, params) {
  const qs = new URLSearchParams()
  for (const [k, v] of Object.entries(params)) {
    if (v !== '' && v !== undefined && v !== null) qs.set(k, v)
  }
  const s = qs.toString()
  return s ? `${file}?${s}` : file
}