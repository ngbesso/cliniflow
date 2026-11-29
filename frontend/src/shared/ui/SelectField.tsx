import { ChevronDown } from 'lucide-react'
import type { ReactNode, Ref, SelectHTMLAttributes } from 'react'
import { cn } from './cn'

type Props = SelectHTMLAttributes<HTMLSelectElement> & {
  id: string
  label: string
  error?: string
  children: ReactNode
  ref?: Ref<HTMLSelectElement>
}

export function SelectField({
  id,
  label,
  error,
  className,
  children,
  ref,
  ...selectProps
}: Props) {
  return (
    <div className={className}>
      <label htmlFor={id} className="block text-sm font-medium text-slate-700">
        {label}
      </label>
      <div className="relative mt-1.5">
        <select
          ref={ref}
          id={id}
          aria-invalid={error ? true : undefined}
          aria-describedby={error ? `${id}-error` : undefined}
          className={cn(
            'block w-full appearance-none rounded-xl border bg-white py-2.5 pr-10 pl-3.5 text-slate-900 shadow-xs transition duration-150',
            'focus:ring-4 focus:outline-none',
            error
              ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
              : 'border-slate-200 hover:border-slate-300 focus:border-brand-500 focus:ring-brand-100',
          )}
          {...selectProps}
        >
          {children}
        </select>
        <ChevronDown
          aria-hidden="true"
          className="pointer-events-none absolute inset-y-0 right-3.5 my-auto size-4 text-slate-400"
        />
      </div>
      {error && (
        <p id={`${id}-error`} className="mt-1.5 text-sm font-medium text-red-600">
          {error}
        </p>
      )}
    </div>
  )
}
