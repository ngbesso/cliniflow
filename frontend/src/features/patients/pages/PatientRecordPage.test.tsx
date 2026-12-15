import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw'
import { MemoryRouter, Route, Routes } from 'react-router'
import { describe, expect, it } from 'vitest'
import { renderWithProviders } from '../../../test/renderWithProviders'
import { server } from '../../../test/server'
import type { PatientRecord } from '../api/patientRecordApi'
import { PatientRecordPage } from './PatientRecordPage'

function pastTriage(index: number) {
  return {
    triageId: `past-${index}`,
    recordedAt: '2026-09-01T16:30:00Z',
    priority: 4,
    priorityLabel: 'Moins urgent',
    nurseName: `Infirmière ${index}`,
  }
}

function record(overrides: Partial<PatientRecord> = {}): PatientRecord {
  return {
    id: 'p1',
    lastName: 'Tremblay',
    firstName: 'Julie',
    birthDate: '1985-06-15',
    age: 41,
    maskedNam: '•••• •••• 1512',
    currentTriage: {
      id: 'current',
      status: 'taken_in_charge',
      priority: 1,
      priorityLabel: 'Réanimation',
      reasons: ['Douleur thoracique → P1'],
      vitals: {
        spo2: 98,
        heartRate: 80,
        respiratoryRate: 16,
        systolicBloodPressure: 120,
        temperature: 37.2,
        pain: 6,
        consciousness: 'voice',
      },
      symptoms: ['chest-pain'],
      recordedAt: '2026-12-13T14:00:00Z',
      nurseName: 'Sophie Infirmière',
      validatedAt: '2026-12-13T14:05:00Z',
      takenInChargeAt: '2026-12-13T14:30:00Z',
      doctorName: 'Marc Médecin',
    },
    pastTriages: { data: [pastTriage(1)], total: 1 },
    labResults: { data: [], total: 0 },
    ...overrides,
  }
}

function serveRecord(body: PatientRecord) {
  server.use(http.get('*/api/patients/:id', () => HttpResponse.json({ data: body })))
}

function renderPage(state?: unknown) {
  renderWithProviders(
    <MemoryRouter initialEntries={[{ pathname: '/patients/p1', state }]}>
      <Routes>
        <Route path="/patients/:patientId" element={<PatientRecordPage />} />
      </Routes>
    </MemoryRouter>,
  )
}

describe('PatientRecordPage', () => {
  it('shows the identity with a masked NAM', async () => {
    serveRecord(record())
    renderPage({ from: '/mes-patients' })

    const identity = await screen.findByRole('region', { name: 'Identité' })
    expect(within(identity).getByText('Tremblay')).toBeInTheDocument()
    expect(within(identity).getByText('15 juin 1985 (41 ans)')).toBeInTheDocument()
    expect(within(identity).getByText('•••• •••• 1512')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Retour à mes patients' })).toHaveAttribute(
      'href',
      '/mes-patients',
    )
  })

  it('reveals the NAM on request, then hides it again', async () => {
    let reveals = 0
    serveRecord(record())
    server.use(
      http.post('*/api/patients/p1/nam/reveal', () => {
        reveals++
        return HttpResponse.json({ data: { nam: 'TREJ85061512' } })
      }),
    )
    renderPage()
    const user = userEvent.setup()

    await user.click(await screen.findByRole('button', { name: 'Révéler' }))

    expect(await screen.findByText('TREJ 8506 1512')).toBeInTheDocument()
    expect(reveals).toBe(1)

    await user.click(screen.getByRole('button', { name: 'Masquer' }))

    expect(screen.queryByText('TREJ 8506 1512')).not.toBeInTheDocument()
    expect(screen.getByText('•••• •••• 1512')).toBeInTheDocument()
  })

  it('says so when the NAM cannot be revealed', async () => {
    serveRecord(record())
    server.use(
      http.post('*/api/patients/p1/nam/reveal', () =>
        HttpResponse.json({ message: 'Erreur' }, { status: 500 }),
      ),
    )
    renderPage()

    await userEvent.setup().click(await screen.findByRole('button', { name: 'Révéler' }))

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Impossible de révéler le NAM.',
    )
    expect(screen.getByText('•••• •••• 1512')).toBeInTheDocument()
  })

  it('shows the current triage in full', async () => {
    serveRecord(record())
    renderPage()

    const triage = await screen.findByRole('region', { name: 'Triage en cours' })
    expect(within(triage).getByText('P1')).toBeInTheDocument()
    expect(within(triage).getByText('Pris en charge')).toBeInTheDocument()
    expect(within(triage).getByText('98 %')).toBeInTheDocument()
    expect(within(triage).getByText('37,2 °C')).toBeInTheDocument()
    expect(within(triage).getByText('Réagit à la voix')).toBeInTheDocument()
    expect(within(triage).getByText('• Douleur thoracique')).toBeInTheDocument()
    expect(within(triage).getByText('• Douleur thoracique → P1')).toBeInTheDocument()
    expect(within(triage).getByText(/par Sophie Infirmière$/)).toBeInTheDocument()
    expect(within(triage).getByText(/par Marc Médecin$/)).toBeInTheDocument()
  })

  it('shows a triage still waiting for a doctor', async () => {
    const base = record()
    serveRecord(
      record({
        currentTriage: base.currentTriage && {
          ...base.currentTriage,
          status: 'validated',
          takenInChargeAt: null,
          doctorName: null,
        },
      }),
    )
    renderPage()

    const triage = await screen.findByRole('region', { name: 'Triage en cours' })
    expect(within(triage).getByText("En attente d'un médecin")).toBeInTheDocument()
    expect(within(triage).queryByText(/Pris en charge le/)).not.toBeInTheDocument()
  })

  it('lists the recent past triages and links to the whole history', async () => {
    serveRecord(
      record({
        pastTriages: { data: [1, 2, 3, 4, 5].map(pastTriage), total: 8 },
      }),
    )
    renderPage()

    const list = await screen.findByRole('list', { name: 'Triages passés' })
    expect(within(list).getAllByText(/^Triage par/)).toHaveLength(5)
    expect(
      screen.getByRole('link', { name: 'Voir les 8 triages passés' }),
    ).toHaveAttribute('href', '/patients/p1/triages?before=current')
  })

  it('has no history link when every past triage is shown', async () => {
    serveRecord(record())
    renderPage()

    expect(await screen.findByText('Triage par Infirmière 1')).toBeInTheDocument()
    expect(screen.queryByRole('link', { name: /triages passés/ })).not.toBeInTheDocument()
  })

  it('shows an empty record for a patient never triaged', async () => {
    serveRecord(record({ currentTriage: null, pastTriages: { data: [], total: 0 } }))
    renderPage()

    expect(await screen.findByText("Ce patient n'a jamais été trié.")).toBeInTheDocument()
    expect(screen.getByText('Aucun triage antérieur.')).toBeInTheDocument()
    expect(screen.getByText('Aucun résultat de laboratoire.')).toBeInTheDocument()
  })

  it('lists the lab results with their reference range', async () => {
    serveRecord(
      record({
        labResults: {
          data: [
            {
              id: 'r1',
              observedAt: '2026-12-13T14:20:00Z',
              code: '2823-3',
              label: 'Potassium',
              value: 5.8,
              unit: 'mmol/L',
              referenceLow: 3.5,
              referenceHigh: 5,
            },
            {
              id: 'r2',
              observedAt: '2026-12-13T14:20:00Z',
              code: '1988-5',
              label: 'Protéine C réactive',
              value: 4,
              unit: 'mg/L',
              referenceLow: null,
              referenceHigh: 10,
            },
            {
              id: 'r3',
              observedAt: '2026-12-13T14:20:00Z',
              code: '10839-9',
              label: 'Troponine I',
              value: 0.03,
              unit: 'ug/L',
              referenceLow: null,
              referenceHigh: null,
            },
          ],
          total: 25,
        },
      }),
    )
    renderPage()

    const table = await screen.findByRole('table', { name: 'Résultats de laboratoire' })
    const potassium = within(table).getByRole('row', { name: /Potassium/ })
    expect(within(potassium).getByText('5,8 mmol/L')).toBeInTheDocument()
    expect(within(potassium).getByText('3,5 – 5')).toBeInTheDocument()
    expect(within(table).getByText('≤ 10')).toBeInTheDocument()
    expect(within(table).getByText('0,03 ug/L')).toBeInTheDocument()
    expect(within(table).getByText('—')).toBeInTheDocument()
    expect(
      screen.getByText('Les 3 résultats les plus récents sur 25.'),
    ).toBeInTheDocument()
  })

  it('says so when the patient does not exist', async () => {
    server.use(
      http.get('*/api/patients/:id', () =>
        HttpResponse.json({ message: 'Patient introuvable.' }, { status: 404 }),
      ),
    )
    renderPage()

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Ce patient est introuvable.',
    )
    expect(screen.queryByRole('region', { name: 'Identité' })).not.toBeInTheDocument()
  })
})
