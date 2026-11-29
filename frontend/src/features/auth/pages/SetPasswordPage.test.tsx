import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw'
import { MemoryRouter, Route, Routes } from 'react-router'
import { beforeEach, describe, expect, it } from 'vitest'
import { renderWithProviders } from '../../../test/renderWithProviders'
import { server } from '../../../test/server'
import { SetPasswordPage } from './SetPasswordPage'

function renderPage(
  url = '/definir-mot-de-passe?token=jeton&email=sophie%40cliniflow.test',
) {
  renderWithProviders(
    <MemoryRouter initialEntries={[url]}>
      <Routes>
        <Route path="/definir-mot-de-passe" element={<SetPasswordPage />} />
        <Route path="/login" element={<p>Page de connexion</p>} />
      </Routes>
    </MemoryRouter>,
  )
}

async function submit(password: string, confirmation = password) {
  const user = userEvent.setup()
  await user.type(screen.getByLabelText('Nouveau mot de passe'), password)
  await user.type(screen.getByLabelText('Confirmer le mot de passe'), confirmation)
  await user.click(screen.getByRole('button', { name: 'Définir mon mot de passe' }))
}

describe('SetPasswordPage', () => {
  beforeEach(() => {
    server.use(
      http.get('*/sanctum/csrf-cookie', () => new HttpResponse(null, { status: 204 })),
    )
  })

  it('shows the account the link belongs to', () => {
    renderPage()

    expect(screen.getByText('sophie@cliniflow.test')).toBeInTheDocument()
  })

  it('checks the password rules before calling the API', async () => {
    renderPage()

    await submit('court1')
    expect(
      await screen.findByText('Le mot de passe doit contenir au moins 12 caractères.'),
    ).toBeInTheDocument()
  })

  it('checks that both passwords match', async () => {
    renderPage()

    await submit('cliniflow2026', 'cliniflow2027')

    expect(
      await screen.findByText('Les deux mots de passe ne correspondent pas.'),
    ).toBeInTheDocument()
  })

  it('sets the password and offers to log in', async () => {
    let sent: unknown = null
    server.use(
      http.post('*/api/password/set', async ({ request }) => {
        sent = await request.json()
        return new HttpResponse(null, { status: 204 })
      }),
    )
    renderPage()

    await submit('cliniflow2026')

    expect(await screen.findByText('Mot de passe enregistré')).toBeInTheDocument()
    expect(sent).toEqual({
      token: 'jeton',
      email: 'sophie@cliniflow.test',
      password: 'cliniflow2026',
      password_confirmation: 'cliniflow2026',
    })
    await userEvent.setup().click(screen.getByRole('link', { name: 'Se connecter' }))
    expect(screen.getByText('Page de connexion')).toBeInTheDocument()
  })

  it('explains that an expired link no longer works', async () => {
    server.use(
      http.post('*/api/password/set', () =>
        HttpResponse.json(
          {
            message: 'Ce lien est invalide ou a expiré.',
            errors: { token: ['Ce lien est invalide ou a expiré.'] },
          },
          { status: 422 },
        ),
      ),
    )
    renderPage()

    await submit('cliniflow2026')

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Ce lien est invalide ou a expiré.',
    )
  })

  it('refuses a link without token', () => {
    renderPage('/definir-mot-de-passe')

    expect(screen.getByRole('alert')).toHaveTextContent(
      'Ce lien est invalide ou a expiré.',
    )
    expect(screen.queryByLabelText('Nouveau mot de passe')).not.toBeInTheDocument()
  })
})
