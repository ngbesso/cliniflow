import { LoaderCircle, Search, SearchX, UserPlus } from 'lucide-react'
import { useState } from 'react'
import { Link } from 'react-router'
import { useDebouncedValue } from '../../../shared/hooks/useDebouncedValue'
import { Alert } from '../../../shared/ui/Alert'
import { Card } from '../../../shared/ui/Card'
import { TextField } from '../../../shared/ui/TextField'
import { PatientSearchResults } from '../components/PatientSearchResults'
import { SEARCH_MINIMUM_LENGTH, useSearchPatients } from '../hooks/useSearchPatients'

export function SearchPatientsPage() {
  const [term, setTerm] = useState('')
  const debouncedTerm = useDebouncedValue(term)
  const { data, isFetching, isError } = useSearchPatients(debouncedTerm)

  const tooShort = term.trim().length < SEARCH_MINIMUM_LENGTH
  const showResults = !tooShort && data !== undefined

  return (
    <div className="mx-auto max-w-3xl space-y-6 animate-fade-in">
      <div className="flex items-center gap-4">
        <span className="flex size-12 items-center justify-center rounded-2xl bg-linear-to-br from-brand-500 to-brand-700 text-white shadow-glow">
          <Search aria-hidden="true" className="size-6" />
        </span>
        <div>
          <h1 className="text-2xl font-semibold tracking-tight text-slate-900">
            Rechercher un patient
          </h1>
          <p className="text-sm text-slate-500">Par nom, prénom ou NAM complet.</p>
        </div>
      </div>

      <Card className="p-6 sm:p-8">
        <div role="search">
          <TextField
            id="patient-search"
            label="Nom ou NAM"
            type="search"
            autoComplete="off"
            autoFocus
            placeholder="Ex. Tremblay, Julie ou TREJ 8512 0112"
            icon={isFetching ? <LoaderCircle className="animate-spin" /> : <Search />}
            hint={
              tooShort
                ? `Saisissez au moins ${SEARCH_MINIMUM_LENGTH} caractères.`
                : undefined
            }
            value={term}
            onChange={(event) => setTerm(event.target.value)}
          />
        </div>

        <div aria-live="polite" className="mt-6">
          {isError && !tooShort && (
            <Alert tone="danger" role="alert">
              La recherche a échoué. Réessayez plus tard.
            </Alert>
          )}

          {showResults && data.patients.length > 0 && (
            <>
              <p className="mb-2 text-sm text-slate-500">
                {data.patients.length === 1
                  ? '1 patient trouvé'
                  : `${data.patients.length} patients trouvés`}
                {data.patients.length === 20 &&
                  ' (les 20 premiers, précisez la recherche)'}
              </p>
              <PatientSearchResults
                patients={data.patients}
                exactMatch={data.exactMatch}
              />
            </>
          )}

          {showResults && data.patients.length === 0 && !isFetching && (
            <div className="flex flex-col items-center py-8 text-center">
              <span className="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                <SearchX aria-hidden="true" className="size-6" />
              </span>
              <p className="mt-4 font-medium text-slate-900">
                Aucun patient trouvé pour « {debouncedTerm.trim()} ».
              </p>
              <p className="mt-1 text-sm text-slate-500">
                Vérifiez l'orthographe, ou enregistrez le patient s'il arrive pour la
                première fois.
              </p>
              <Link
                to="/patients/nouveau"
                className="mt-6 inline-flex items-center gap-2 rounded-xl bg-linear-to-b from-brand-600 to-brand-700 px-4 py-2.5 text-sm font-semibold text-white shadow-glow hover:from-brand-500"
              >
                <UserPlus aria-hidden="true" className="size-4" />
                Enregistrer un patient
              </Link>
            </div>
          )}
        </div>
      </Card>
    </div>
  )
}
