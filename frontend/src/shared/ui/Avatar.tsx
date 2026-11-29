import { cn } from './cn'

function initials(name: string): string {
  return name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0]?.toUpperCase())
    .join('')
}

type Props = {
  name: string
  className?: string
}

export function Avatar({ name, className }: Props) {
  return (
    <span
      aria-hidden="true"
      className={cn(
        'flex size-9 shrink-0 items-center justify-center rounded-full bg-linear-to-br from-brand-400 to-indigo-500 text-sm font-semibold text-white ring-2 ring-white',
        className,
      )}
    >
      {initials(name)}
    </span>
  )
}
