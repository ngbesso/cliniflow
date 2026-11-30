import { screen, within } from '@testing-library/react'
import { http, HttpResponse } from 'msw'
import { describe, expect, it } from 'vitest'
import { renderWithProviders } from '../../../test/renderWithProviders'
import { server } from '../../../test/server'
import type { WaitingPatient } from '../api/queueApi'
import { QueuePage } from './QueuePage'

function entry(
  overrides: Partial<WaitingPatient> & { lastName: string },
): WaitingPatient {
  const { lastName, ...rest } = overrides
  return {
    triageId: `t-${lastName}`,
    patient: { id: `p-${lastName}`, lastName, firstName: 'Test', age: 40 },
    priority: 3,
    priorityLabel: 'Urgent',
    targetMinutes: 30,
    validatedAt: '2026-11-30T15:00:00Z',
    waitingMinutes: 12,
    ...rest,
  }
}

function serveQueue(entries: WaitingPatient[]) {
  server.use(
    http.get('*/api/queue', () =>
      HttpResponse.json({ data: entries, meta: { count: entries.length } }),
    ),
  )
}

describe('QueuePage', () => {
  it('lists the patients in the order of the queue, with name, age, priority and waiting time', async () => {
    serveQueue([
      entry({
        lastName: 'Tremblay',
        priority: 1,
        priorityLabel: 'Réanimation',
        targetMinutes: 0,
        waitingMinutes: 2,
        patient: { id: 'p1', lastName: 'Tremblay', firstName: 'Julie', age: 40 },
      }),
      entry({ lastName: 'Gagnon', priority: 3, waitingMinutes: 75 }),
    ])
    renderWithProviders(<QueuePage />)

    const list = await screen.findByRole('list', { name: 'Patients en attente' })
    const rows = within(list).getAllByRole('listitem')

    expect(rows).toHaveLength(2)
    expect(rows[0]).toHaveTextContent('Tremblay, Julie')
    expect(rows[0]).toHaveTextContent('40 ans · Réanimation')
    expect(within(rows[0]).getByText('P1')).toBeInTheDocument()
    expect(rows[0]).toHaveTextContent('Attend depuis 2 min')
    expect(rows[1]).toHaveTextContent('Gagnon, Test')
    expect(rows[1]).toHaveTextContent('Attend depuis 1 h 15')
    expect(screen.getByText('2 patients en attente')).toBeInTheDocument()
  })

  it('flags a patient waiting longer than the target delay', async () => {
    serveQueue([entry({ lastName: 'Gagnon', targetMinutes: 30, waitingMinutes: 31 })])
    renderWithProviders(<QueuePage />)

    expect(await screen.findByText(/délai cible dépassé/)).toBeInTheDocument()
  })

  it('says so when nobody is waiting', async () => {
    serveQueue([])
    renderWithProviders(<QueuePage />)

    expect(await screen.findByText('Aucun patient en attente')).toBeInTheDocument()
  })

  it('announces the automatic refresh', async () => {
    serveQueue([])
    renderWithProviders(<QueuePage />)

    expect(
      await screen.findByText(/Mise à jour automatique toutes les 30 s/),
    ).toBeInTheDocument()
  })
})
