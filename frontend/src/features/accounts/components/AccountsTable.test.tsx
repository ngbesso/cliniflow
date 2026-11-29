import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw'
import { describe, expect, it, vi } from 'vitest'
import { renderWithProviders } from '../../../test/renderWithProviders'
import { server } from '../../../test/server'
import type { Account } from '../api/accountsApi'
import { AccountsTable } from './AccountsTable'

const accounts: Account[] = [
  {
    id: 1,
    name: 'Marc Admin',
    email: 'admin@cliniflow.test',
    role: 'admin',
    roleLabel: 'Administrateur',
    isActive: true,
  },
  {
    id: 2,
    name: 'Julie Infirmière',
    email: 'julie@cliniflow.test',
    role: 'nurse',
    roleLabel: 'Infirmière',
    isActive: true,
  },
  {
    id: 3,
    name: 'Paul Ancien',
    email: 'paul@cliniflow.test',
    role: 'doctor',
    roleLabel: 'Médecin',
    isActive: false,
  },
]

function rowOf(name: string) {
  return screen.getByText(name).closest('li') as HTMLElement
}

describe('AccountsTable', () => {
  it('shows each account with its role and status', () => {
    renderWithProviders(<AccountsTable accounts={accounts} currentUserId={1} />)

    expect(within(rowOf('Julie Infirmière')).getByText('Infirmière')).toBeInTheDocument()
    expect(within(rowOf('Julie Infirmière')).getByText('Actif')).toBeInTheDocument()
    expect(within(rowOf('Paul Ancien')).getByText('Désactivé')).toBeInTheDocument()
    expect(within(rowOf('Paul Ancien')).queryByRole('button')).not.toBeInTheDocument()
    expect(screen.getByText('(vous)')).toBeInTheDocument()
  })

  it('asks for confirmation before deactivating', async () => {
    let deactivatedId: string | null = null
    server.use(
      http.patch('*/api/accounts/:id/deactivate', ({ params }) => {
        deactivatedId = String(params.id)
        return new HttpResponse(null, { status: 204 })
      }),
      http.get('*/api/accounts', () => HttpResponse.json({ data: accounts })),
    )
    renderWithProviders(<AccountsTable accounts={accounts} currentUserId={1} />)
    const user = userEvent.setup()

    await user.click(screen.getByRole('button', { name: 'Désactiver Julie Infirmière' }))
    expect(deactivatedId).toBeNull()

    await user.click(screen.getByRole('button', { name: 'Confirmer la désactivation' }))

    await vi.waitFor(() => expect(deactivatedId).toBe('2'))
  })

  it('lets the administrator cancel', async () => {
    renderWithProviders(<AccountsTable accounts={accounts} currentUserId={1} />)
    const user = userEvent.setup()

    await user.click(screen.getByRole('button', { name: 'Désactiver Julie Infirmière' }))
    await user.click(screen.getByRole('button', { name: 'Annuler' }))

    expect(
      screen.getByRole('button', { name: 'Désactiver Julie Infirmière' }),
    ).toBeInTheDocument()
  })

  it('explains why the last administrator cannot be deactivated', async () => {
    server.use(
      http.patch('*/api/accounts/:id/deactivate', () =>
        HttpResponse.json(
          { message: 'Impossible de désactiver le dernier administrateur actif.' },
          { status: 422 },
        ),
      ),
    )
    renderWithProviders(<AccountsTable accounts={accounts} currentUserId={1} />)
    const user = userEvent.setup()

    await user.click(screen.getByRole('button', { name: 'Désactiver Marc Admin' }))
    await user.click(screen.getByRole('button', { name: 'Confirmer la désactivation' }))

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Impossible de désactiver le dernier administrateur actif.',
    )
  })
})
