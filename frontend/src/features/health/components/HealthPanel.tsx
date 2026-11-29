import { LoaderCircle } from 'lucide-react'
import { Alert } from '../../../shared/ui/Alert'
import { Card } from '../../../shared/ui/Card'
import { useHealth } from '../hooks/useHealth'
import { HealthStatus } from './HealthStatus'

export function HealthPanel() {
  const { data, isPending, isError } = useHealth()

  if (isPending) {
    return (
      <Card className="flex items-center gap-2 p-5 text-sm text-slate-500">
        <LoaderCircle aria-hidden="true" className="size-4 animate-spin text-brand-600" />
        Vérification en cours…
      </Card>
    )
  }

  if (isError) {
    return (
      <Alert tone="danger" role="alert">
        Impossible de joindre l'API.
      </Alert>
    )
  }

  return <HealthStatus health={data} />
}
