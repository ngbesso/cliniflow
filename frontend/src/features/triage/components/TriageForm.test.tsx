import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw'
import { describe, expect, it, vi } from 'vitest'
import { renderWithProviders } from '../../../test/renderWithProviders'
import { server } from '../../../test/server'
import { TriageForm } from './TriageForm'

const PATIENT_ID = 'aaaaaaaa-0000-4000-8000-000000000001'

const triage = {
  id: 'tttttttt-0000-4000-8000-000000000001',
  patientId: PATIENT_ID,
  nurseId: 1,
  priority: 1,
  priorityLabel: 'Réanimation',
  targetMinutes: 0,
  reasons: ['SpO2 88 % → P1'],
  vitals: {
    spo2: 88,
    heartRate: 80,
    respiratoryRate: 16,
    systolicBloodPressure: 120,
    temperature: 37,
    pain: 0,
    consciousness: 'alert',
  },
  symptoms: [],
  status: 'in_progress',
  recordedAt: '2026-11-30T10:15:00-05:00',
}

const normal = {
  SpO2: '98',
  'Fréquence cardiaque': '80',
  'Fréquence respiratoire': '16',
  'Tension systolique': '120',
  Température: '37.0',
  'Douleur (0 à 10)': '0',
}

async function fill(values: Partial<Record<keyof typeof normal, string>> = {}) {
  const user = userEvent.setup()
  for (const [label, value] of Object.entries({ ...normal, ...values })) {
    const input = screen.getByLabelText(label)
    await user.clear(input)
    if (value !== '') await user.type(input, value)
  }
  return user
}

function renderForm() {
  const onRecorded = vi.fn()
  renderWithProviders(<TriageForm patientId={PATIENT_ID} onRecorded={onRecorded} />)
  return onRecorded
}

describe('TriageForm', () => {
  it('requires every vital sign without calling the API', async () => {
    let called = false
    server.use(
      http.post('*/api/patients/:id/triages', () => {
        called = true
        return HttpResponse.json({ data: triage }, { status: 201 })
      }),
    )
    renderForm()

    await userEvent
      .setup()
      .click(screen.getByRole('button', { name: 'Enregistrer le triage' }))

    expect(await screen.findByText('La SpO2 est obligatoire.')).toBeInTheDocument()
    expect(screen.getByText('La température est obligatoire.')).toBeInTheDocument()
    expect(called).toBe(false)
  })

  it('refuses a SpO2 of 120 under the field', async () => {
    renderForm()

    const user = await fill({ SpO2: '120' })
    await user.click(screen.getByRole('button', { name: 'Enregistrer le triage' }))

    expect(
      await screen.findByText('La SpO2 doit être comprise entre 50 et 100 %.'),
    ).toBeInTheDocument()
    expect(screen.getByLabelText('SpO2')).toHaveAttribute('aria-invalid', 'true')
  })

  it('sends the vital signs and the ticked symptoms', async () => {
    let sent: unknown = null
    server.use(
      http.post('*/api/patients/:id/triages', async ({ request, params }) => {
        expect(params.id).toBe(PATIENT_ID)
        sent = await request.json()
        return HttpResponse.json({ data: triage }, { status: 201 })
      }),
    )
    const onRecorded = renderForm()

    const user = await fill({ SpO2: '88' })
    await user.click(screen.getByLabelText('Réagit à la voix'))
    await user.click(screen.getByLabelText('Douleur thoracique'))
    await user.click(screen.getByRole('button', { name: 'Enregistrer le triage' }))

    await vi.waitFor(() => expect(onRecorded).toHaveBeenCalledWith(triage))
    expect(sent).toEqual({
      spo2: 88,
      heartRate: 80,
      respiratoryRate: 16,
      systolicBloodPressure: 120,
      temperature: 37,
      pain: 0,
      consciousness: 'voice',
      symptoms: ['chest-pain'],
    })
  })

  it('warns when a triage is already in progress', async () => {
    server.use(
      http.post('*/api/patients/:id/triages', () =>
        HttpResponse.json(
          {
            message: 'Un triage est déjà en cours pour ce patient.',
            existingTriage: { ...triage, priority: 2, priorityLabel: 'Très urgent' },
          },
          { status: 409 },
        ),
      ),
    )
    const onRecorded = renderForm()

    const user = await fill()
    await user.click(screen.getByRole('button', { name: 'Enregistrer le triage' }))

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Un triage est déjà en cours pour ce patient.',
    )
    expect(screen.getByText('P2')).toBeInTheDocument()
    expect(onRecorded).not.toHaveBeenCalled()
  })
})
