/** Heure locale d'une date ISO, par exemple « 10 h 45 ». */
export function formatTime(iso: string): string {
  return new Intl.DateTimeFormat('fr-CA', { hour: '2-digit', minute: '2-digit' }).format(
    new Date(iso),
  )
}
