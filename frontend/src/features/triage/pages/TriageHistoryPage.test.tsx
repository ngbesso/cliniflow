import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { delay, http, HttpResponse } from 'msw'
import { Link, MemoryRouter, Route, Routes } from 'react-router'
import { beforeEach, describe, expect, it } from 'vitest'
import { renderWithProviders } from '../../../test/renderWithProviders'
import { server } from '../../../test/server'
import { TriageHistoryPage } from './TriageHistoryPage'

const names: Record<string, string> = { p1: 'Tremblay', p2: 'Roy' }

function historyResponse(patientId: string, total: number, page: number) {
  const ids = Array.from({ length: total }, (_, i) => i + 1).slice(
    (page - 1) * 10,
    page * 10,
  )

  return HttpResponse.json({
    data: ids.map((id) => ({
      triageId: `${patientId}-t${id}`,
      recordedAt: '2026-09-01T16:30:00Z',
      priority: 3,
      priorityLabel: 'Urgent',
      nurseName: `Infirmière ${patientId}-${id}`,
    })),
    meta: {
      patient: { id: patientId, lastName: names[patientId], firstName: 'Julie' },
      page,
      lastPage: Math.max(1, Math.ceil(total / 10)),
      perPage: 10,
      total,
    },
  })
}

describe('TriageHistoryPage', () => {
  let requests: URL[]

  beforeEach(() => {
    requests = []
  })

  function serveHistory(total: number) {
    server.use(
      http.get('*/api/patients/:id/triages', ({ request, params }) => {
        const url = new URL(request.url)
        requests.push(url)
        return historyResponse(
          String(params.id),
          total,
          Number(url.searchParams.get('page')),
        )
      }),
    )
  }

  function renderPage(search = '', state?: unknown) {
    renderWithProviders(
      <MemoryRouter
        initialEntries={[{ pathname: '/patients/p1/triages', search, state }]}
      >
        <Link to="/patients/p2/triages">Autre patient</Link>
        <Routes>
          <Route path="/patients/:patientId/triages" element={<TriageHistoryPage />} />
        </Routes>
      </MemoryRouter>,
    )
  }

  it('shows the date, the priority and the nurse of each triage', async () => {
    serveHistory(1)
    renderPage('?before=t-courant')

    const list = await screen.findByRole('list', { name: 'Triages antérieurs' })
    expect(within(list).getByText(/1 septembre 2026/)).toBeInTheDocument()
    expect(within(list).getByText('P3')).toBeInTheDocument()
    expect(within(list).getByText('Urgent')).toBeInTheDocument()
    expect(within(list).getByText('Triage par Infirmière p1-1')).toBeInTheDocument()
    expect(screen.getByText('Tremblay, Julie')).toBeInTheDocument()
    expect(requests[0].searchParams.get('before')).toBe('t-courant')
    expect(screen.queryByRole('navigation')).not.toBeInTheDocument()
  })

  it('says so when there is no past triage', async () => {
    serveHistory(0)
    renderPage()

    expect(await screen.findByText('Aucun triage antérieur')).toBeInTheDocument()
  })

  it('moves between pages, keeping the current visit and the way back', async () => {
    serveHistory(12)
    renderPage('?before=t-courant', { from: '/file-attente' })
    const user = userEvent.setup()

    expect(await screen.findByText('Page 1 sur 2')).toBeInTheDocument()
    expect(screen.getAllByText(/^Triage par/)).toHaveLength(10)
    expect(screen.getByRole('button', { name: 'Précédente' })).toBeDisabled()

    await user.click(screen.getByRole('button', { name: 'Suivante' }))

    expect(await screen.findByText('Page 2 sur 2')).toBeInTheDocument()
    expect(screen.getAllByText(/^Triage par/)).toHaveLength(2)
    expect(screen.getByRole('button', { name: 'Suivante' })).toBeDisabled()
    expect(requests.at(-1)?.searchParams.get('before')).toBe('t-courant')
    expect(
      screen.getByRole('link', { name: "Retour à la file d'attente" }),
    ).toHaveAttribute('href', '/file-attente')
  })

  it('never shows the history of another patient while loading', async () => {
    server.use(
      http.get('*/api/patients/:id/triages', async ({ params }) => {
        if (params.id === 'p2') {
          await delay('infinite')
        }
        return historyResponse(String(params.id), 1, 1)
      }),
    )
    renderPage()
    expect(await screen.findByText('Tremblay, Julie')).toBeInTheDocument()

    await userEvent.setup().click(screen.getByRole('link', { name: 'Autre patient' }))

    expect(await screen.findByText(/Chargement de l'historique/)).toBeInTheDocument()
    expect(screen.queryByText('Tremblay, Julie')).not.toBeInTheDocument()
    expect(screen.queryByText(/^Triage par/)).not.toBeInTheDocument()
  })

  it('offers to go back to the first page when the page does not exist', async () => {
    serveHistory(1)
    renderPage('?page=9')

    await userEvent
      .setup()
      .click(await screen.findByRole('button', { name: 'Revenir à la première page' }))

    expect(await screen.findByText('Triage par Infirmière p1-1')).toBeInTheDocument()
  })

  it.each(['?page=abc', '?page=0', '?page=1.5', ''])(
    'falls back to the first page for « %s »',
    async (search) => {
      serveHistory(1)
      renderPage(search)

      await screen.findByRole('list', { name: 'Triages antérieurs' })
      expect(requests[0].searchParams.get('page')).toBe('1')
    },
  )

  it('explains that the patient cannot be found', async () => {
    server.use(
      http.get('*/api/patients/:id/triages', () =>
        HttpResponse.json({ message: 'Patient introuvable.' }, { status: 404 }),
      ),
    )
    renderPage()

    expect(await screen.findByRole('alert')).toHaveTextContent('introuvable')
  })

  it('reports a loading error', async () => {
    server.use(
      http.get('*/api/patients/:id/triages', () =>
        HttpResponse.json({ message: 'Server Error' }, { status: 500 }),
      ),
    )
    renderPage()

    expect(await screen.findByRole('alert')).toHaveTextContent(
      "Impossible de charger l'historique des triages.",
    )
  })

  it('goes back to the search when the origin is unknown', async () => {
    serveHistory(0)
    renderPage('', { from: 'https://exemple.test' })

    expect(
      await screen.findByRole('link', { name: 'Retour à la recherche' }),
    ).toHaveAttribute('href', '/patients')
  })
})
