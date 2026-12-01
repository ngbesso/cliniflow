import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw'
import { MemoryRouter } from 'react-router'
import { beforeEach, describe, expect, it } from 'vitest'
import { server } from '../../../test/server'
import type { Ability } from '../../auth/api/authApi'
import { currentUserQueryKey } from '../../auth/hooks/useCurrentUser'
import type { WaitingPatient } from '../api/queueApi'
import { QueuePage } from './QueuePage'

const julie: WaitingPatient = {
  triageId: 't1',
  patient: { id: 'p1', lastName: 'Tremblay', firstName: 'Julie', age: 40 },
  priority: 3,
  priorityLabel: 'Urgent',
  targetMinutes: 30,
  validatedAt: '2026-11-30T15:00:00Z',
  waitingMinutes: 12,
}

const button = { name: 'Prendre en charge Julie Tremblay' }

describe('QueuePage — prise en charge', () => {
  let waiting: WaitingPatient[]

  beforeEach(() => {
    waiting = [julie]
    server.use(
      http.get('*/api/queue', () =>
        HttpResponse.json({ data: waiting, meta: { count: waiting.length } }),
      ),
    )
  })

  function renderQueue(abilities: Ability[] = ['view-queue', 'take-charge-of-patient']) {
    const queryClient = new QueryClient({
      defaultOptions: { queries: { retry: false, staleTime: Infinity } },
    })
    queryClient.setQueryData(currentUserQueryKey, {
      id: 20,
      name: 'Dr Roy',
      email: 'medecin@cliniflow.test',
      role: 'doctor',
      roleLabel: 'Médecin',
      abilities,
    })
    render(
      <QueryClientProvider client={queryClient}>
        <MemoryRouter>
          <QueuePage />
        </MemoryRouter>
      </QueryClientProvider>,
    )
  }

  it('takes the patient out of the queue and links to « Mes patients »', async () => {
    let takenId: string | null = null
    server.use(
      http.post('*/api/triages/:id/take-charge', ({ params }) => {
        takenId = String(params.id)
        waiting = []
        return HttpResponse.json({ data: {} })
      }),
    )
    renderQueue()

    await userEvent.setup().click(await screen.findByRole('button', button))

    expect(
      await screen.findByText(/Julie Tremblay fait maintenant partie de vos patients/),
    ).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Voir mes patients' })).toHaveAttribute(
      'href',
      '/mes-patients',
    )
    expect(await screen.findByText('Aucun patient en attente')).toBeInTheDocument()
    expect(takenId).toBe('t1')
  })

  it('explains that a colleague was faster and refreshes the queue', async () => {
    server.use(
      http.post('*/api/triages/:id/take-charge', () => {
        waiting = []
        return HttpResponse.json(
          { message: 'Ce patient est déjà pris en charge.' },
          { status: 409 },
        )
      }),
    )
    renderQueue()

    await userEvent.setup().click(await screen.findByRole('button', button))

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Ce patient est déjà pris en charge.',
    )
    expect(await screen.findByText('Aucun patient en attente')).toBeInTheDocument()
  })

  it('reports an unexpected failure and keeps the patient in the queue', async () => {
    server.use(
      http.post('*/api/triages/:id/take-charge', () =>
        HttpResponse.json({ message: 'Server Error' }, { status: 500 }),
      ),
    )
    renderQueue()

    await userEvent.setup().click(await screen.findByRole('button', button))

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'La prise en charge de Julie Tremblay a échoué. Réessayez.',
    )
    expect(await screen.findByRole('button', button)).toBeEnabled()
  })

  it('hides the button from a user who may only view the queue', async () => {
    renderQueue(['view-queue'])

    expect(await screen.findByText('Tremblay, Julie')).toBeInTheDocument()
    expect(screen.queryByRole('button', button)).not.toBeInTheDocument()
  })
})
