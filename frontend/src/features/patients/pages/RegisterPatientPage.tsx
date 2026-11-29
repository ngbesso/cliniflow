import { ArrowLeft, CircleCheck, UserPlus } from 'lucide-react'
import { useState } from 'react'
import { Link } from 'react-router'
import { Button } from '../../../shared/ui/Button'
import { Card } from '../../../shared/ui/Card'
import type { Patient } from '../api/patientsApi'
import { RegisterPatientForm } from '../components/RegisterPatientForm'

export function RegisterPatientPage() {
  const [registered, setRegistered] = useState<Patient | null>(null)
  const [formKey, setFormKey] = useState(0)

  return (
    <div className="mx-auto max-w-3xl space-y-6 animate-fade-in">
      <Link
        to="/"
        className="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700"
      >
        <ArrowLeft aria-hidden="true" className="size-4" />
        Retour à l'accueil
      </Link>

      <div className="flex items-center gap-4">
        <span className="flex size-12 items-center justify-center rounded-2xl bg-linear-to-br from-brand-500 to-brand-700 text-white shadow-glow">
          <UserPlus aria-hidden="true" className="size-6" />
        </span>
        <div>
          <h1 className="text-2xl font-semibold tracking-tight text-slate-900">
            Enregistrer un patient
          </h1>
          <p className="text-sm text-slate-500">
            Ouvrez le dossier d'un patient qui arrive pour commencer son triage.
          </p>
        </div>
      </div>

      <Card className="p-6 sm:p-8">
        {registered ? (
          <div
            role="status"
            className="flex flex-col items-center py-6 text-center animate-fade-in"
          >
            <span className="flex size-14 items-center justify-center rounded-full bg-emerald-50 text-emerald-600 ring-8 ring-emerald-50/60">
              <CircleCheck aria-hidden="true" className="size-7" />
            </span>
            <p className="mt-5 text-lg font-semibold text-slate-900">
              Dossier créé pour {registered.lastName}, {registered.firstName}.
            </p>
            <p className="mt-1 text-sm text-slate-500">Né(e) le {registered.birthDate}</p>
            <Button
              variant="secondary"
              className="mt-6"
              icon={<UserPlus aria-hidden="true" className="size-4" />}
              onClick={() => {
                setRegistered(null)
                setFormKey((key) => key + 1)
              }}
            >
              Enregistrer un autre patient
            </Button>
          </div>
        ) : (
          <RegisterPatientForm key={formKey} onRegistered={setRegistered} />
        )}
      </Card>
    </div>
  )
}
