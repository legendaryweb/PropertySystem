import { useId, type InputHTMLAttributes } from 'react'
import { HintedField } from './FieldHint'

export interface InputProps extends InputHTMLAttributes<HTMLInputElement> {
  label?: string
  error?: string
  helperText?: string
  tooltip?: string
}

export function Input({
  label,
  error,
  helperText,
  tooltip,
  className = '',
  id,
  ...props
}: InputProps) {
  const fallbackId = useId()
  // Never derive id from the label: list rows share labels, and a shared id
  // makes the second row's label edit the first row's field.
  const inputId = id ?? fallbackId

  const inputClasses = [
    'w-full rounded-lg border bg-slate-850 px-3 py-2.5 text-sm text-white',
    'placeholder-slate-500 transition-colors',
    'focus:outline-none focus:ring-1',
    error
      ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
      : 'border-slate-700 focus:border-accent focus:ring-accent',
    'disabled:cursor-not-allowed disabled:opacity-50',
    props.type === 'date'
      ? '[color-scheme:dark] [&::-webkit-calendar-picker-indicator]:cursor-pointer [&::-webkit-calendar-picker-indicator]:opacity-100 [&::-webkit-calendar-picker-indicator]:invert'
      : '',
    className,
  ]
    .filter(Boolean)
    .join(' ')

  const field = (
    <div className="space-y-1.5">
      {label && (
        <div className="flex items-center gap-1.5">
          <label htmlFor={inputId} className="text-sm font-medium text-slate-300">
            {label}
          </label>
          {tooltip && (
            <span
              data-tooltip-anchor
              aria-hidden
              className="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full border border-slate-600 text-[10px] font-semibold leading-none text-slate-400"
            >
              ?
            </span>
          )}
        </div>
      )}
      <input id={inputId} className={inputClasses} {...props} />
      {error && <p className="text-xs text-red-400">{error}</p>}
      {helperText && !error && <p className="text-xs text-slate-500">{helperText}</p>}
    </div>
  )

  if (!tooltip) return field
  return <HintedField text={tooltip}>{field}</HintedField>
}
