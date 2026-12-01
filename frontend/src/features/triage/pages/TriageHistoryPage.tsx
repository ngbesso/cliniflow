import { ArrowLeft, ChevronLeft, ChevronRight, History, LoaderCircle } from 'lucide-react'
import { Link, useLocation, useParams, useSearchParams } from 'react-router'
import { Alert } from '../../../shared/ui/Alert'
import { Button } from '../../../shared/ui/Button'
import { Card } from '../../../shared/ui/Card'
import { PriorityBadge } from '../components/PriorityBadge'
import { useTriageHistory } from '../hooks/useTriageHistory'

const backLabels: Record<string, string> = {
  '/file-attente': "Retour à la file d'attente",
  '/mes-patients': 'Retour à mes patients',
  '/patients': 'Retour à la recherche',
}

function backTarget(state: unknown): string {
  const from = (state as { from?: unknown } | null)?.from

  return typeof from === 'string' && from in backLabels ? from : '/patients'
}

function pageNumber(value: string | null): number {
  const page = Number(value)

  return Number.isInteger(page) && page >= 1 ? page : 1
}

function formatDateTime(iso: string): string {
  return new Intl.DateTimeFormat('fr-CA', {
    dateStyle: 'long',
    timeStyle: 'short',
  }).format(new Date(iso))
}

export function TriageHistoryPage() {
  const { patientId = '' } = useParams()
  const location = useLocation()
  const [searchParams, setSearchParams] = useSearchParams()
  const requestedPage = pageNumber(searchParams.get('page'))
  const { data, isPending, isError, isPlaceholderData } = useTriageHistory(
    patientId,
    searchParams.get('before'),
    requestedPage,
  )

  const back = backTarget(location.state)
  const goToPage = (page: number) =>
    setSearchParams(
      (current) => {
        const next = new URLSearchParams(current)
        next.set('page', String(page))
        return next
      },
      { state: location.state },
    )

  return (
    <div className="mx-auto max-w-3xl space-y-6 animate-fade-in">
      <Link
        to={back}
        className="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700"
      >
        <ArrowLeft aria-hidden="true" className="size-4" />
        {backLabels[back]}
      </Link>

      <div className="flex items-center gap-4">
        <span className="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-linear-to-br from-brand-500 to-brand-700 text-white shadow-glow">
          <History aria-hidden="true" className="size-6" />
        </span>
        <div>
          <h1 className="text-2xl font-semibold tracking-tight text-slate-900">
            Historique des triages
          </h1>
          {data && (
            <p className="text-sm text-slate-500">
              {data.meta.patient.lastName}, {data.meta.patient.firstName}
            </p>
          )}
        </div>
      </div>

      <Card className="p-6">
        {isPending && (
          <p className="flex items-center gap-2 text-sm text-slate-500">
            <LoaderCircle
              aria-hidden="true"
              className="size-4 animate-spin text-brand-600"
            />
            Chargement de l'historique…
          </p>
        )}

        {isError && (
          <Alert tone="danger" role="alert">
            Impossible de charger l'historique des triages.
          </Alert>
        )}

        {data === null && (
          <Alert tone="warning" role="alert">
            Ce patient ou ce triage est introuvable.
          </Alert>
        )}

        {data && data.meta.total === 0 && (
          <p className="py-8 text-center font-medium text-slate-900">
            Aucun triage antérieur
          </p>
        )}

        {data && data.meta.total > 0 && data.data.length === 0 && (
          <div className="flex flex-col items-center gap-4 py-8">
            <p className="font-medium text-slate-900">Cette page n'existe pas.</p>
            <Button variant="secondary" onClick={() => goToPage(1)}>
              Revenir à la première page
            </Button>
          </div>
        )}

        {data && data.data.length > 0 && (
          <>
            <p className="text-sm text-slate-500">
              {data.meta.total === 1 ? '1 triage' : `${data.meta.total} triages`}
            </p>
            <ol
              aria-label="Triages antérieurs"
              aria-busy={isPlaceholderData}
              className="mt-2 divide-y divide-slate-100"
            >
              {data.data.map((triage) => (
                <li
                  key={triage.triageId}
                  className="flex flex-wrap items-center gap-x-4 gap-y-1 py-4"
                >
                  <PriorityBadge priority={triage.priority} />
                  <div className="min-w-0 flex-1">
                    <p className="font-medium text-slate-900">
                      <time dateTime={triage.recordedAt}>
                        {formatDateTime(triage.recordedAt)}
                      </time>
                    </p>
                    <p className="text-sm text-slate-500">{triage.priorityLabel}</p>
                  </div>
                  <p className="w-full text-sm text-slate-500 sm:w-auto">
                    Triage par {triage.nurseName}
                  </p>
                </li>
              ))}
            </ol>

            {data.meta.lastPage > 1 && (
              <nav
                aria-label="Pages de l'historique"
                className="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4"
              >
                <Button
                  variant="secondary"
                  className="px-3 py-1.5"
                  icon={<ChevronLeft aria-hidden="true" className="size-4" />}
                  disabled={isPlaceholderData || data.meta.page <= 1}
                  onClick={() => goToPage(data.meta.page - 1)}
                >
                  Précédente
                </Button>
                <p
                  aria-live="polite"
                  className="order-first w-full text-center text-sm text-slate-500 sm:order-none sm:w-auto"
                >
                  Page {data.meta.page} sur {data.meta.lastPage}
                </p>
                <Button
                  variant="secondary"
                  className="px-3 py-1.5"
                  icon={<ChevronRight aria-hidden="true" className="size-4" />}
                  disabled={isPlaceholderData || data.meta.page >= data.meta.lastPage}
                  onClick={() => goToPage(data.meta.page + 1)}
                >
                  Suivante
                </Button>
              </nav>
            )}
          </>
        )}
      </Card>
    </div>
  )
}
