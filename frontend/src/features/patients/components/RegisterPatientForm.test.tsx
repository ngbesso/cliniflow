import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw'
import { MemoryRouter } from 'react-router'
import { describe, expect, it, vi } from 'vitest'
import { renderWithProviders } from '../../../test/renderWithProviders'
import { server } from '../../../test/server'
import { RegisterPatientForm } from './RegisterPatientForm'

const julie = {
  id: '6f1c2a4e-8b1d-4c3e-9f20-1a2b3c4d5e6f',
  lastName: 'Tremblay',
  firstName: 'Julie',
  birthDate: '1985-12-01',
}

function renderForm() {
  const onRegistered = vi.fn()
  renderWithProviders(
    <MemoryRouter>
      <RegisterPatientForm onRegistered={onRegistered} />
    </MemoryRouter>,
  )

  return onRegistered
}

async function fillAndSubmit(values: Partial<Record<string, string>> = {}) {
  const user = userEvent.setup()
  const filled = {
    Nom: 'Tremblay',
    Prénom: 'Julie',
    'Date de naissance': '1985-12-01',
    NAM: 'trej 8512 0112',
    ...values,
  }

  for (const [label, value] of Object.entries(filled)) {
    if (value) {
      await user.type(screen.getByLabelText(label), value)
    }
  }
  await user.click(screen.getByRole('button', { name: 'Enregistrer le patient' }))
}

describe('RegisterPatientForm', () => {
  it('shows an error under each empty field without calling the API', async () => {
    let called = false
    server.use(
      http.post('*/api/patients', () => {
        called = true
        return HttpResponse.json({ data: julie }, { status: 201 })
      }),
    )
    renderForm()

    await userEvent
      .setup()
      .click(screen.getByRole('button', { name: 'Enregistrer le patient' }))

    expect(await screen.findByText('Le nom est obligatoire.')).toBeInTheDocument()
    expect(screen.getByText('Le prénom est obligatoire.')).toBeInTheDocument()
    expect(screen.getByText('La date de naissance est obligatoire.')).toBeInTheDocument()
    expect(screen.getByText('Le NAM est obligatoire.')).toBeInTheDocument()
    expect(called).toBe(false)
  })

  it('rejects a badly formatted NAM under the field', async () => {
    renderForm()

    await fillAndSubmit({ NAM: 'ABC123' })

    expect(
      await screen.findByText('Le NAM doit contenir 4 lettres suivies de 8 chiffres.'),
    ).toBeInTheDocument()
    expect(screen.getByLabelText('NAM')).toHaveAttribute('aria-invalid', 'true')
  })

  it('rejects a birth date in the future', async () => {
    renderForm()

    await fillAndSubmit({ 'Date de naissance': '2999-01-01' })

    expect(
      await screen.findByText('La date de naissance ne peut pas être dans le futur.'),
    ).toBeInTheDocument()
  })

  it('sends the normalized NAM and reports the new record', async () => {
    let sent: unknown = null
    server.use(
      http.post('*/api/patients', async ({ request }) => {
        sent = await request.json()
        return HttpResponse.json({ data: julie }, { status: 201 })
      }),
    )
    const onRegistered = renderForm()

    await fillAndSubmit()

    await vi.waitFor(() => expect(onRegistered).toHaveBeenCalledWith(julie))
    expect(sent).toEqual({
      lastName: 'Tremblay',
      firstName: 'Julie',
      birthDate: '1985-12-01',
      nam: 'TREJ85120112',
    })
  })

  it('shows a server validation error under the right field', async () => {
    server.use(
      http.post('*/api/patients', () =>
        HttpResponse.json(
          {
            message: 'La date de naissance est invalide.',
            errors: { birthDate: ['La date de naissance est invalide.'] },
          },
          { status: 422 },
        ),
      ),
    )
    renderForm()

    await fillAndSubmit()

    expect(
      await screen.findByText('La date de naissance est invalide.'),
    ).toBeInTheDocument()
    expect(screen.getByLabelText('Date de naissance')).toHaveAttribute(
      'aria-invalid',
      'true',
    )
  })

  it('offers to open the existing record when the NAM is already known', async () => {
    server.use(
      http.post('*/api/patients', () =>
        HttpResponse.json(
          { message: 'Un dossier existe déjà pour ce NAM.', existingPatient: julie },
          { status: 409 },
        ),
      ),
    )
    const onRegistered = renderForm()

    await fillAndSubmit()

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Un dossier existe déjà pour ce NAM : Tremblay, Julie',
    )
    expect(
      screen.getByRole('link', { name: 'Ouvrir le dossier existant' }),
    ).toHaveAttribute('href', `/patients/${julie.id}`)
    expect(onRegistered).not.toHaveBeenCalled()
  })
})
