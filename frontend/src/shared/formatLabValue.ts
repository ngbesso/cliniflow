const numberFormat = new Intl.NumberFormat('fr-CA', { maximumFractionDigits: 4 })

/** Valeur d'analyse à la française, par exemple « 5,8 ». */
export function formatLabNumber(value: number): string {
  return numberFormat.format(value)
}

/** Intervalle de référence, borne absente comprise : « 3,5 – 5 », « ≤ 10 », « — ». */
export function formatReferenceRange({
  referenceLow: low,
  referenceHigh: high,
}: {
  referenceLow: number | null
  referenceHigh: number | null
}): string {
  if (low === null && high === null) {
    return '—'
  }
  if (low === null) {
    return `≤ ${formatLabNumber(high as number)}`
  }
  if (high === null) {
    return `≥ ${formatLabNumber(low)}`
  }
  return `${formatLabNumber(low)} – ${formatLabNumber(high)}`
}
