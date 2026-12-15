import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw'
import { MemoryRouter } from 'react-router'
import { describe, expect, it } from 'vitest'
import { renderWithProviders } from '../../../test/renderWithProviders'
import type { Ability } from '../../auth/api/authApi'
import { currentUserQueryKey } from '../../auth/hooks/useCurrentUser'
import { server } from '../../../test/server'
import { SearchPatientsPage } from './SearchPatientsPage'

const julie = {
  id: 'b1d2c3e4-0000-4000-8000-000000000001',
  lastName: 'Tremblay',
  firstName: 'Julie',
  birthDate: '1985-12-01',
}

function renderPage(abilities: Ability[] = ['search-patients', 'view-patient-record']) {
  const { queryClient } = renderWithProviders(
    <MemoryRouter>
      <SearchPatientsPage />
    </MemoryRouter>,
  )
  queryClient.setQueryData(currentUserQueryKey, {
    id: 1,
    name: 'Test',
    email: 'test@cliniflow.test',
    role: 'doctor',
    roleLabel: 'Médecin',
    abilities,
  })
}

async function search(term: string) {
  await userEvent.setup().type(screen.getByLabelText('Nom ou NAM'), term)
}

describe('SearchPatientsPage', () => {
  it('waits for 2 characters before searching', async () => {
    let called = false
    server.use(
      http.get('*/api/patients', () => {
        called = true
        return HttpResponse.json({ data: [], meta: { exactMatch: false } })
      }),
    )
    renderPage()

    await search('t')
    await new Promise((resolve) => setTimeout(resolve, 400))

    expect(screen.getByText('Saisissez au moins 2 caractères.')).toBeInTheDocument()
    expect(called).toBe(false)
  })

  it('shows the matching patients', async () => {
    let query: string | null = null
    server.use(
      http.get('*/api/patients', ({ request }) => {
        query = new URL(request.url).searchParams.get('q')
        return HttpResponse.json({ data: [julie], meta: { exactMatch: false } })
      }),
    )
    renderPage()

    await search('trem')

    expect(await screen.findByText('Tremblay, Julie')).toBeInTheDocument()
    expect(screen.getByText('1 patient trouvé')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: /Tremblay, Julie/ })).toHaveAttribute(
      'href',
      `/patients/${julie.id}`,
    )
    expect(query).toBe('trem')
    expect(screen.queryByText('Trouvé par NAM')).not.toBeInTheDocument()
  })

  it('opens the record only for users who may see it', async () => {
    server.use(
      http.get('*/api/patients', () =>
        HttpResponse.json({ data: [julie], meta: { exactMatch: false } }),
      ),
    )
    renderPage(['search-patients', 'perform-triage'])

    await search('trem')

    expect(await screen.findByText('Tremblay, Julie')).toBeInTheDocument()
    expect(
      screen.queryByRole('link', { name: /Tremblay, Julie/ }),
    ).not.toBeInTheDocument()
  })

  it('flags a patient found by complete NAM', async () => {
    server.use(
      http.get('*/api/patients', () =>
        HttpResponse.json({ data: [julie], meta: { exactMatch: true } }),
      ),
    )
    renderPage()

    await search('TREJ 8512 0112')

    expect(await screen.findByText('Trouvé par NAM')).toBeInTheDocument()
  })

  it('offers to register the patient when nothing is found', async () => {
    server.use(
      http.get('*/api/patients', () =>
        HttpResponse.json({ data: [], meta: { exactMatch: false } }),
      ),
    )
    renderPage()

    await search('inconnu')

    expect(
      await screen.findByText('Aucun patient trouvé pour « inconnu ».'),
    ).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Enregistrer un patient' })).toHaveAttribute(
      'href',
      '/patients/nouveau',
    )
  })
})
