import { cn } from '../../../shared/ui/cn'

const styles: Record<number, string> = {
  1: 'bg-red-600 text-white ring-red-700',
  2: 'bg-orange-500 text-white ring-orange-600',
  3: 'bg-amber-300 text-amber-950 ring-amber-400',
  4: 'bg-emerald-500 text-white ring-emerald-600',
  5: 'bg-sky-500 text-white ring-sky-600',
}

type Props = {
  priority: number
  size?: 'md' | 'lg'
}

export function PriorityBadge({ priority, size = 'md' }: Props) {
  return (
    <span
      className={cn(
        'inline-flex items-center justify-center rounded-xl font-bold tracking-tight ring-1',
        size === 'lg' ? 'size-20 text-3xl' : 'h-7 px-2.5 text-sm',
        styles[priority],
      )}
    >
      P{priority}
    </span>
  )
}
