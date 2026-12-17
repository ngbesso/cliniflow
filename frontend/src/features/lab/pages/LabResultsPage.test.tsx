import { screen, within } from '@testing-library/react'
import { http, HttpResponse } from 'msw'
import { MemoryRouter } from 'react-router'
import { describe, expect, it } from 'vitest'
import { renderWithProviders } from '../../../test/renderWithProviders'
import { server } from '../../../test/server'
import type { PendingLabResult } from '../api/labApi'
import { LabResultsPage } from './LabResultsPage'

function pending(overrides: Partial<PendingLabResult> = {}): PendingLabResult {
  return {
    id: 'p1',
    externalId: 'lab-0010',
    maskedNam: '•••• •••• 0000',
    code: '2823-3',
    label: 'Potassium',
    value: 5.8,
    unit: 'mmol/L',
    referenceLow: 3.5,
    referenceHigh: 5,
    observedAt: '2026-12-13T14:20:00Z',
    receivedAt: '2026-12-15T12:00:00Z',
    ...overrides,
  }
}

function serve(response: Response | (() => Response)) {
  server.use(
    http.get('*/api/lab-results/pending', () =>
      typeof response === 'function' ? response() : response,
    ),
  )
  renderWithProviders(
    <MemoryRouter>
      <LabResultsPage />
    </MemoryRouter>,
  )
}

describe('LabResultsPage', () => {
  it('lists the results to match with their masked NAM', async () => {
    serve(
      HttpResponse.json({
        data: [
          pending(),
          pending({
            id: 'p2',
            label: 'Troponine I',
            referenceLow: null,
            referenceHigh: null,
          }),
        ],
        meta: { total: 2 },
      }),
    )

    const table = await screen.findByRole('table', { name: 'Résultats à rapprocher' })
    const potassium = within(table).getByRole('row', { name: /Potassium/ })
    expect(within(potassium).getByText('•••• •••• 0000')).toBeInTheDocument()
    expect(within(potassium).getByText('5,8 mmol/L')).toBeInTheDocument()
    expect(within(potassium).getByText('3,5 – 5')).toBeInTheDocument()
    expect(within(table).getByRole('row', { name: /Troponine I/ })).toHaveTextContent('—')
    expect(screen.queryByText(/les plus récents/)).not.toBeInTheDocument()
  })

  it('says how many are not shown', async () => {
    serve(HttpResponse.json({ data: [pending()], meta: { total: 120 } }))

    expect(
      await screen.findByText('Les 1 résultats les plus récents sur 120.'),
    ).toBeInTheDocument()
  })

  it('says so when every result found its record', async () => {
    serve(HttpResponse.json({ data: [], meta: { total: 0 } }))

    expect(await screen.findByText('Aucun résultat à rapprocher')).toBeInTheDocument()
    expect(screen.queryByRole('table')).not.toBeInTheDocument()
  })

  it('warns when the list cannot be loaded', async () => {
    serve(() => new HttpResponse(null, { status: 500 }))

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Impossible de charger les résultats à rapprocher.',
    )
  })
})
