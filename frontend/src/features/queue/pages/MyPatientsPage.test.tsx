import { screen, within } from '@testing-library/react'
import { http, HttpResponse } from 'msw'
import { MemoryRouter } from 'react-router'
import { describe, expect, it } from 'vitest'
import { renderWithProviders } from '../../../test/renderWithProviders'
import { server } from '../../../test/server'
import type { MyPatient } from '../api/queueApi'
import { MyPatientsPage } from './MyPatientsPage'

function renderWith(data: MyPatient[]) {
  server.use(
    http.get('*/api/my-patients', () =>
      HttpResponse.json({ data, meta: { count: data.length } }),
    ),
  )
  renderWithProviders(
    <MemoryRouter>
      <MyPatientsPage />
    </MemoryRouter>,
  )
}

describe('MyPatientsPage', () => {
  it('lists the patients taken in charge by the doctor', async () => {
    renderWith([
      {
        triageId: 't1',
        patient: { id: 'p1', lastName: 'Tremblay', firstName: 'Julie', age: 40 },
        priority: 2,
        priorityLabel: 'Très urgent',
        takenInChargeAt: '2026-11-30T16:00:00Z',
      },
    ])

    const list = await screen.findByRole('list', { name: 'Mes patients' })
    expect(within(list).getByText('Tremblay, Julie')).toBeInTheDocument()
    expect(within(list).getByText('40 ans · Très urgent')).toBeInTheDocument()
    expect(within(list).getByText('P2')).toBeInTheDocument()
    expect(within(list).getByText(/Prise en charge à/)).toBeInTheDocument()
  })

  it('sends the doctor to the queue when the list is empty', async () => {
    renderWith([])

    expect(await screen.findByText('Aucun patient pris en charge')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: "Voir la file d'attente" })).toHaveAttribute(
      'href',
      '/file-attente',
    )
  })
})
