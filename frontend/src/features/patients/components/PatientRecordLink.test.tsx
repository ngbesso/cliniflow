import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router'
import { describe, expect, it } from 'vitest'
import type { Ability } from '../../auth/api/authApi'
import { currentUserQueryKey } from '../../auth/hooks/useCurrentUser'
import { PatientRecordLink } from './PatientRecordLink'

function renderLink(abilities: Ability[]) {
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
        <PatientRecordLink
          patient={{ id: 'p1', firstName: 'Julie', lastName: 'Tremblay' }}
          from="/file-attente"
        />
      </MemoryRouter>
    </QueryClientProvider>,
  )
}

describe('PatientRecordLink', () => {
  it('opens the record of the patient', () => {
    renderLink(['view-patient-record'])

    expect(
      screen.getByRole('link', { name: 'Dossier : Julie Tremblay' }),
    ).toHaveAttribute('href', '/patients/p1')
  })

  it('is hidden from users who may not see the record', () => {
    renderLink(['view-queue', 'take-charge-of-patient'])

    expect(screen.queryByRole('link')).not.toBeInTheDocument()
  })
})
