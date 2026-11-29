import { useState } from 'react'
import { Link } from 'react-router'
import type { Patient } from '../api/patientsApi'
import { RegisterPatientForm } from '../components/RegisterPatientForm'

export function RegisterPatientPage() {
  const [registered, setRegistered] = useState<Patient | null>(null)
  const [formKey, setFormKey] = useState(0)

  return (
    <main className="min-h-screen bg-slate-100">
      <div className="mx-auto max-w-2xl space-y-6 px-6 py-8">
        <Link to="/" className="text-sm font-medium text-teal-700 hover:underline">
          ← Retour à l'accueil
        </Link>

        <section className="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
          <h1 className="mb-6 text-xl font-semibold text-slate-900">
            Enregistrer un patient
          </h1>

          {registered ? (
            <div role="status" className="space-y-4">
              <p className="rounded-md bg-teal-50 px-3 py-2 text-sm text-teal-900 ring-1 ring-teal-200">
                Dossier créé pour {registered.lastName}, {registered.firstName}.
              </p>
              <button
                type="button"
                onClick={() => {
                  setRegistered(null)
                  setFormKey((key) => key + 1)
                }}
                className="rounded-md px-3 py-1.5 text-sm font-medium text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50"
              >
                Enregistrer un autre patient
              </button>
            </div>
          ) : (
            <RegisterPatientForm key={formKey} onRegistered={setRegistered} />
          )}
        </section>
      </div>
    </main>
  )
}
