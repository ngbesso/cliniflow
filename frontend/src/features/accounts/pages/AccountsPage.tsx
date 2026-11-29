import { LoaderCircle, UserCog } from 'lucide-react'
import { useState } from 'react'
import { Alert } from '../../../shared/ui/Alert'
import { Card } from '../../../shared/ui/Card'
import { useCurrentUser } from '../../auth/hooks/useCurrentUser'
import type { Account } from '../api/accountsApi'
import { AccountsTable } from '../components/AccountsTable'
import { CreateAccountForm } from '../components/CreateAccountForm'
import { useAccounts } from '../hooks/useAccounts'

export function AccountsPage() {
  const { data: user } = useCurrentUser()
  const { data: accounts, isPending, isError } = useAccounts()
  const [created, setCreated] = useState<Account | null>(null)

  return (
    <div className="space-y-6 animate-fade-in">
      <div className="flex items-center gap-4">
        <span className="flex size-12 items-center justify-center rounded-2xl bg-linear-to-br from-brand-500 to-brand-700 text-white shadow-glow">
          <UserCog aria-hidden="true" className="size-6" />
        </span>
        <div>
          <h1 className="text-2xl font-semibold tracking-tight text-slate-900">
            Comptes
          </h1>
          <p className="text-sm text-slate-500">
            Créez les comptes du personnel et contrôlez qui utilise l'application.
          </p>
        </div>
      </div>

      <div className="grid items-start gap-6 lg:grid-cols-[1fr_22rem]">
        <Card className="p-6">
          <h2 className="font-semibold text-slate-900">Personnel</h2>
          {isPending && (
            <p className="mt-4 flex items-center gap-2 text-sm text-slate-500">
              <LoaderCircle
                aria-hidden="true"
                className="size-4 animate-spin text-brand-600"
              />
              Chargement des comptes…
            </p>
          )}
          {isError && (
            <Alert tone="danger" role="alert" className="mt-4">
              Impossible de charger les comptes.
            </Alert>
          )}
          {accounts && user && (
            <div className="mt-2">
              <AccountsTable accounts={accounts} currentUserId={user.id} />
            </div>
          )}
        </Card>

        <Card className="p-6">
          <h2 className="font-semibold text-slate-900">Nouveau compte</h2>
          <p className="mt-1 text-sm text-slate-500">
            La personne reçoit un courriel pour choisir son mot de passe.
          </p>
          {created && (
            <Alert tone="success" role="status" className="mt-4">
              Compte créé pour {created.name}. Un lien pour définir le mot de passe a été
              envoyé à {created.email}.
            </Alert>
          )}
          <div className="mt-5">
            <CreateAccountForm onCreated={setCreated} />
          </div>
        </Card>
      </div>
    </div>
  )
}
