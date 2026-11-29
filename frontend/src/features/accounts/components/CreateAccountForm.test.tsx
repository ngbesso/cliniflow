import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw'
import { describe, expect, it, vi } from 'vitest'
import { renderWithProviders } from '../../../test/renderWithProviders'
import { server } from '../../../test/server'
import { CreateAccountForm } from './CreateAccountForm'

const sophie = {
  id: 7,
  name: 'Sophie Gagnon',
  email: 'sophie@cliniflow.test',
  role: 'doctor',
  roleLabel: 'Médecin',
  isActive: true,
}

async function fillAndSubmit(name: string, email: string, role = 'doctor') {
  const user = userEvent.setup()
  if (name) await user.type(screen.getByLabelText('Nom complet'), name)
  if (email) await user.type(screen.getByLabelText('Courriel'), email)
  await user.selectOptions(screen.getByLabelText('Rôle'), role)
  await user.click(screen.getByRole('button', { name: 'Créer le compte' }))
}

describe('CreateAccountForm', () => {
  it('shows errors without calling the API', async () => {
    let called = false
    server.use(
      http.post('*/api/accounts', () => {
        called = true
        return HttpResponse.json({ data: sophie }, { status: 201 })
      }),
    )
    renderWithProviders(<CreateAccountForm onCreated={vi.fn()} />)

    await fillAndSubmit('', 'pas-un-courriel')

    expect(await screen.findByText('Le nom est obligatoire.')).toBeInTheDocument()
    expect(screen.getByText('Saisissez un courriel valide.')).toBeInTheDocument()
    expect(called).toBe(false)
  })

  it('creates the account with the chosen role', async () => {
    let sent: unknown = null
    server.use(
      http.post('*/api/accounts', async ({ request }) => {
        sent = await request.json()
        return HttpResponse.json({ data: sophie }, { status: 201 })
      }),
    )
    const onCreated = vi.fn()
    renderWithProviders(<CreateAccountForm onCreated={onCreated} />)

    await fillAndSubmit('Sophie Gagnon', 'sophie@cliniflow.test', 'doctor')

    await vi.waitFor(() => expect(onCreated).toHaveBeenCalledWith(sophie))
    expect(sent).toEqual({
      name: 'Sophie Gagnon',
      email: 'sophie@cliniflow.test',
      role: 'doctor',
    })
    expect(screen.getByLabelText('Nom complet')).toHaveValue('')
  })

  it('shows under the field that the email is already used', async () => {
    server.use(
      http.post('*/api/accounts', () =>
        HttpResponse.json(
          {
            message: 'Ce courriel est déjà utilisé.',
            errors: { email: ['Ce courriel est déjà utilisé.'] },
          },
          { status: 422 },
        ),
      ),
    )
    renderWithProviders(<CreateAccountForm onCreated={vi.fn()} />)

    await fillAndSubmit('Sophie Gagnon', 'sophie@cliniflow.test')

    expect(await screen.findByText('Ce courriel est déjà utilisé.')).toBeInTheDocument()
    expect(screen.getByLabelText('Courriel')).toHaveAttribute('aria-invalid', 'true')
  })
})
