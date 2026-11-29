import { UserX } from 'lucide-react'
import { useState } from 'react'
import { Alert } from '../../../shared/ui/Alert'
import { Avatar } from '../../../shared/ui/Avatar'
import { Button } from '../../../shared/ui/Button'
import { cn } from '../../../shared/ui/cn'
import { AccountActionError, type Account, type Role } from '../api/accountsApi'
import { useDeactivateAccount } from '../hooks/useAccounts'

const roleBadge: Record<Role, string> = {
  nurse: 'bg-brand-50 text-brand-800 ring-brand-200',
  doctor: 'bg-indigo-50 text-indigo-800 ring-indigo-200',
  admin: 'bg-amber-50 text-amber-900 ring-amber-200',
}

type Props = {
  accounts: Account[]
  currentUserId: number
}

export function AccountsTable({ accounts, currentUserId }: Props) {
  const [confirmingId, setConfirmingId] = useState<number | null>(null)
  const deactivateMutation = useDeactivateAccount()

  const refusal =
    deactivateMutation.error instanceof AccountActionError
      ? deactivateMutation.error.message
      : deactivateMutation.error
        ? 'Une erreur est survenue. Réessayez plus tard.'
        : null

  return (
    <div className="space-y-4">
      {refusal && (
        <Alert tone="danger" role="alert">
          {refusal}
        </Alert>
      )}

      <ul className="divide-y divide-slate-100">
        {accounts.map((account) => {
          const isConfirming = confirmingId === account.id

          return (
            <li key={account.id} className="flex flex-wrap items-center gap-4 py-4">
              <Avatar
                name={account.name}
                className={cn(!account.isActive && 'grayscale')}
              />
              <div className="min-w-0 flex-1">
                <p className="truncate font-medium text-slate-900">
                  {account.name}
                  {account.id === currentUserId && (
                    <span className="ml-2 text-xs font-normal text-slate-500">
                      (vous)
                    </span>
                  )}
                </p>
                <p className="truncate text-sm text-slate-500">{account.email}</p>
              </div>
              <span
                className={cn(
                  'rounded-full px-2.5 py-0.5 text-xs font-medium ring-1',
                  roleBadge[account.role],
                )}
              >
                {account.roleLabel}
              </span>
              <span
                className={cn(
                  'inline-flex items-center gap-1.5 text-xs font-medium',
                  account.isActive ? 'text-emerald-700' : 'text-slate-400',
                )}
              >
                <span
                  aria-hidden="true"
                  className={cn(
                    'size-1.5 rounded-full',
                    account.isActive ? 'bg-emerald-500' : 'bg-slate-300',
                  )}
                />
                {account.isActive ? 'Actif' : 'Désactivé'}
              </span>

              <div className="flex w-full justify-end gap-2 sm:w-auto">
                {account.isActive && !isConfirming && (
                  <Button
                    variant="dangerGhost"
                    className="px-3 py-1.5"
                    icon={<UserX aria-hidden="true" className="size-4" />}
                    onClick={() => {
                      deactivateMutation.reset()
                      setConfirmingId(account.id)
                    }}
                    aria-label={`Désactiver ${account.name}`}
                  >
                    Désactiver
                  </Button>
                )}
                {isConfirming && (
                  <>
                    <Button
                      variant="secondary"
                      className="px-3 py-1.5"
                      onClick={() => setConfirmingId(null)}
                    >
                      Annuler
                    </Button>
                    <Button
                      variant="danger"
                      className="px-3 py-1.5"
                      loading={deactivateMutation.isPending}
                      onClick={() =>
                        deactivateMutation.mutate(account.id, {
                          onSettled: () => setConfirmingId(null),
                        })
                      }
                    >
                      Confirmer la désactivation
                    </Button>
                  </>
                )}
              </div>
            </li>
          )
        })}
      </ul>
    </div>
  )
}
