// Labelled text input with help text and an error message wired up for screen readers.
export default function FormField({ id, label, help, error, className = '', ...inputProps }) {
  const describedBy = [help && `${id}-help`, error && `${id}-error`].filter(Boolean).join(' ') || undefined

  return (
    <div className={`flex flex-col gap-1 ${className}`}>
      <label htmlFor={id} className="text-lg font-semibold">
        {label}
      </label>
      {help && (
        <p id={`${id}-help`} className="text-slate-800">
          {help}
        </p>
      )}
      <input
        id={id}
        aria-invalid={error ? 'true' : undefined}
        aria-describedby={describedBy}
        className={`min-h-12 w-full rounded-xl border-2 bg-white px-4 py-3 text-lg focus:outline-none focus:ring-4 ${
          error ? 'border-risk-high focus:ring-red-200' : 'border-slate-400 focus:border-blue-700 focus:ring-blue-200'
        }`}
        {...inputProps}
      />
      {error && (
        <p id={`${id}-error`} className="font-semibold text-red-800">
          {error}
        </p>
      )}
    </div>
  )
}
