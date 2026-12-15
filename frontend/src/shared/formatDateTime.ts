/** Date et heure locales d'une date ISO, par exemple « 13 décembre 2026, 09 h 20 ». */
export function formatDateTime(iso: string): string {
  return new Intl.DateTimeFormat('fr-CA', {
    dateStyle: 'long',
    timeStyle: 'short',
  }).format(new Date(iso))
}
