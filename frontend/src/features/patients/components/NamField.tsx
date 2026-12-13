import { useMutation } from '@tanstack/react-query'
import { Eye, EyeOff } from 'lucide-react'
import { useState } from 'react'
import { Button } from '../../../shared/ui/Button'
import { revealNam } from '../api/patientRecordApi'

type Props = {
  patientId: string
  maskedNam: string
}

/** « TREJ85061512 » → « TREJ 8506 1512 », comme sur la carte. */
function formatNam(nam: string): string {
  return nam.replace(/^(.{4})(.{4})(.{4})$/, '$1 $2 $3')
}

export function NamField({ patientId, maskedNam }: Props) {
  const [nam, setNam] = useState<string | null>(null)
  const reveal = useMutation({ mutationFn: () => revealNam(patientId) })

  return (
    <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
      <span aria-live="polite" className="font-mono tabular-nums text-slate-900">
        {nam === null ? <span aria-label="NAM masqué">{maskedNam}</span> : formatNam(nam)}
      </span>
      {nam === null ? (
        <Button
          variant="ghost"
          className="px-2 py-1"
          loading={reveal.isPending}
          icon={<Eye aria-hidden="true" className="size-4" />}
          onClick={() => reveal.mutate(undefined, { onSuccess: setNam })}
        >
          Révéler
        </Button>
      ) : (
        <Button
          variant="ghost"
          className="px-2 py-1"
          icon={<EyeOff aria-hidden="true" className="size-4" />}
          onClick={() => {
            setNam(null)
            reveal.reset()
          }}
        >
          Masquer
        </Button>
      )}
      {reveal.isError && (
        <p role="alert" className="w-full text-sm text-red-700">
          Impossible de révéler le NAM. Réessayez plus tard.
        </p>
      )}
    </div>
  )
}
