import { FlaskConical, LoaderCircle, SearchCheck } from 'lucide-react'
import { formatDateTime } from '../../../shared/formatDateTime'
import { formatLabNumber, formatReferenceRange } from '../../../shared/formatLabValue'
import { Alert } from '../../../shared/ui/Alert'
import { Card } from '../../../shared/ui/Card'
import { usePendingLabResults } from '../hooks/usePendingLabResults'

export function LabResultsPage() {
  const { data, isPending, isError } = usePendingLabResults()

  return (
    <div className="mx-auto max-w-5xl space-y-6 animate-fade-in">
      <div className="flex items-center gap-4">
        <span className="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-linear-to-br from-brand-500 to-brand-700 text-white shadow-glow">
          <FlaskConical aria-hidden="true" className="size-6" />
        </span>
        <div>
          <h1 className="text-2xl font-semibold tracking-tight text-slate-900">
            Résultats de laboratoire
          </h1>
          <p className="text-sm text-slate-500">
            Les résultats de chaque patient sont dans son dossier.
          </p>
        </div>
      </div>

      <Card className="p-6">
        <section aria-labelledby="pending-title">
          <h2 id="pending-title" className="text-lg font-semibold text-slate-900">
            Résultats à rapprocher
          </h2>
          <p className="mt-1 text-sm text-slate-500">
            Reçus du DME sans dossier au même NAM. Ils rejoignent leur dossier
            automatiquement, au prochain import, dès que le patient est inscrit.
          </p>

          <div className="mt-5">
            {isPending && (
              <p className="flex items-center gap-2 text-sm text-slate-500">
                <LoaderCircle
                  aria-hidden="true"
                  className="size-4 animate-spin text-brand-600"
                />
                Chargement des résultats à rapprocher…
              </p>
            )}

            {isError && !data && (
              <Alert tone="danger" role="alert">
                Impossible de charger les résultats à rapprocher.
              </Alert>
            )}

            {data && data.total === 0 && (
              <div className="flex flex-col items-center py-8 text-center">
                <span className="flex size-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                  <SearchCheck aria-hidden="true" className="size-6" />
                </span>
                <p className="mt-4 font-medium text-slate-900">
                  Aucun résultat à rapprocher
                </p>
                <p className="text-sm text-slate-500">
                  Tous les résultats reçus sont dans leur dossier.
                </p>
              </div>
            )}

            {data && data.total > 0 && (
              <>
                <div className="overflow-x-auto">
                  <table className="w-full text-left text-sm">
                    <caption className="sr-only">Résultats à rapprocher</caption>
                    <thead className="text-xs uppercase tracking-wide text-slate-400">
                      <tr>
                        <th scope="col" className="py-2 pr-4 font-medium">
                          NAM
                        </th>
                        <th scope="col" className="py-2 pr-4 font-medium">
                          Analyse
                        </th>
                        <th scope="col" className="py-2 pr-4 text-right font-medium">
                          Valeur
                        </th>
                        <th scope="col" className="py-2 pr-4 font-medium">
                          Intervalle de référence
                        </th>
                        <th scope="col" className="py-2 pr-4 font-medium">
                          Prélevé le
                        </th>
                        <th scope="col" className="py-2 font-medium">
                          Reçu le
                        </th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100">
                      {data.results.map((result) => (
                        <tr key={result.id}>
                          <td className="py-2.5 pr-4 font-mono text-slate-700">
                            {result.maskedNam}
                          </td>
                          <th
                            scope="row"
                            className="py-2.5 pr-4 font-medium text-slate-900"
                          >
                            {result.label}
                          </th>
                          <td className="py-2.5 pr-4 text-right tabular-nums text-slate-900">
                            {formatLabNumber(result.value)} {result.unit}
                          </td>
                          <td className="py-2.5 pr-4 tabular-nums text-slate-500">
                            {formatReferenceRange(result)}
                          </td>
                          <td className="py-2.5 pr-4 text-slate-500">
                            <time dateTime={result.observedAt}>
                              {formatDateTime(result.observedAt)}
                            </time>
                          </td>
                          <td className="py-2.5 text-slate-500">
                            <time dateTime={result.receivedAt}>
                              {formatDateTime(result.receivedAt)}
                            </time>
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
                {data.total > data.results.length && (
                  <p className="mt-3 text-sm text-slate-500">
                    Les {data.results.length} résultats les plus récents sur {data.total}.
                  </p>
                )}
              </>
            )}
          </div>
        </section>
      </Card>
    </div>
  )
}
