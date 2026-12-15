// ---------------------------------------------------------------
// Faux DME (dossier médical électronique) de style FHIR R4.
// Sert des résultats de laboratoire FICTIFS, sans aucune dépendance :
// Node lit observations.json et répond comme le ferait un vrai DME.
//
//   GET /fhir/Observation                    tous les résultats
//   GET /fhir/Observation?_lastUpdated=gt<date ISO>
//                                            seulement ceux modifiés après
//   GET /fhir/Observation?_count=2&_offset=2 pagination (lien « next »)
//   GET /health                              état du service
// ---------------------------------------------------------------
import { readFileSync } from 'node:fs'
import { createServer } from 'node:http'

const port = Number(process.env.PORT ?? 8090)
const observations = JSON.parse(
  readFileSync(new URL('./observations.json', import.meta.url), 'utf8'),
)
// Petites pages par défaut : l'application doit suivre les liens « next ».
const defaultCount = Number(process.env.PAGE_SIZE ?? 4)
const maxCount = 100

function json(response, status, body) {
  response.writeHead(status, { 'Content-Type': 'application/fhir+json; charset=utf-8' })
  response.end(JSON.stringify(body))
}

function operationOutcome(diagnostics) {
  return {
    resourceType: 'OperationOutcome',
    issue: [{ severity: 'error', code: 'invalid', diagnostics }],
  }
}

/** « gt2026-12-13T14:00:00Z » → la date, ou null si le filtre est absent. */
function parseLastUpdated(value) {
  if (value === null) {
    return null
  }
  const match = /^gt(.+)$/.exec(value)
  const date = match ? new Date(match[1]) : null

  if (!date || Number.isNaN(date.getTime())) {
    throw new Error('_lastUpdated doit être de la forme gt<date ISO 8601>.')
  }
  return date
}

function integer(value, fallback, min, max) {
  if (value === null) {
    return fallback
  }
  const number = Number(value)
  if (!Number.isInteger(number) || number < min || number > max) {
    throw new Error(`Valeur invalide : ${value}.`)
  }
  return number
}

function searchObservations(url) {
  const since = parseLastUpdated(url.searchParams.get('_lastUpdated'))
  const count = integer(url.searchParams.get('_count'), defaultCount, 1, maxCount)
  const offset = integer(url.searchParams.get('_offset'), 0, 0, Number.MAX_SAFE_INTEGER)

  const matching = observations
    .filter((obs) => since === null || new Date(obs.meta.lastUpdated) > since)
    .sort((a, b) => a.meta.lastUpdated.localeCompare(b.meta.lastUpdated))
  const page = matching.slice(offset, offset + count)

  const link = [{ relation: 'self', url: url.toString() }]
  if (offset + count < matching.length) {
    const next = new URL(url)
    next.searchParams.set('_count', String(count))
    next.searchParams.set('_offset', String(offset + count))
    link.push({ relation: 'next', url: next.toString() })
  }

  return {
    resourceType: 'Bundle',
    type: 'searchset',
    total: matching.length,
    link,
    entry: page.map((resource) => ({
      fullUrl: new URL(`/fhir/Observation/${resource.id}`, url).toString(),
      resource,
      search: { mode: 'match' },
    })),
  }
}

createServer((request, response) => {
  // Les liens « next » pointent vers l'adresse utilisée par le client.
  const url = new URL(request.url ?? '/', `http://${request.headers.host ?? `localhost:${port}`}`)

  if (request.method !== 'GET') {
    return json(response, 405, operationOutcome('Méthode non prise en charge.'))
  }
  if (url.pathname === '/health') {
    return json(response, 200, { status: 'ok', observations: observations.length })
  }
  if (url.pathname !== '/fhir/Observation') {
    return json(response, 404, operationOutcome('Ressource inconnue.'))
  }

  try {
    return json(response, 200, searchObservations(url))
  } catch (error) {
    return json(response, 400, operationOutcome(error.message))
  }
}).listen(port, () => {
  console.log(`Faux DME prêt sur le port ${port} (${observations.length} résultats fictifs)`)
})
