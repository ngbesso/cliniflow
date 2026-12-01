import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router'
import { describe, expect, it } from 'vitest'
import type { Ability } from '../../auth/api/authApi'
import { currentUserQueryKey } from '../../auth/hooks/useCurrentUser'
import { TriageHistoryLink } from './TriageHistoryLink'

const julie = { id: 'p1', firstName: 'Julie', lastName: 'Tremblay' }

function renderLink(abilities: Ability[], beforeTriageId?: string) {
  const queryClient = new QueryClient()
  queryClient.setQueryData(currentUserQueryKey, {
    id: 1,
    name: 'Test',
    email: 'test@cliniflow.test',
    role: 'doctor',
    roleLabel: 'Médecin',
    abilities,
  })
  render(
    <QueryClientProvider client={queryClient}>
      <MemoryRouter>
        <TriageHistoryLink
          patient={julie}
          beforeTriageId={beforeTriageId}
          from="/patients"
        />
      </MemoryRouter>
    </QueryClientProvider>,
  )
}

describe('TriageHistoryLink', () => {
  it('stops the history before the current visit', () => {
    renderLink(['view-triage-history'], 't1')

    expect(
      screen.getByRole('link', { name: 'Historique des triages de Julie Tremblay' }),
    ).toHaveAttribute('href', '/patients/p1/triages?before=t1')
  })

  it('opens the whole history without a current visit', () => {
    renderLink(['view-triage-history'])

    expect(screen.getByRole('link')).toHaveAttribute('href', '/patients/p1/triages')
  })

  it('is hidden from users who may not see the history', () => {
    renderLink(['search-patients', 'perform-triage'])

    expect(screen.queryByRole('link')).not.toBeInTheDocument()
  })
})
