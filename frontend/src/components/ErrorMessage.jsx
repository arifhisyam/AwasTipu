import { AlertTriangleIcon } from './icons'
import { Button } from './Button'

export default function ErrorMessage({ title = 'Maaf, terjadi kendala', message, onRetry }) {
  return (
    <div role="alert" className="rounded-xl border-2 border-risk-high bg-red-50 p-4">
      <div className="flex items-start gap-3">
        <AlertTriangleIcon className="mt-0.5 h-6 w-6 shrink-0 text-risk-high" />
        <div className="flex-1">
          <p className="text-lg font-semibold text-red-900">{title}</p>
          {message && <p className="mt-1 text-red-900">{message}</p>}
          {onRetry && (
            <Button variant="secondary" className="mt-3" onClick={onRetry}>
              Coba lagi
            </Button>
          )}
        </div>
      </div>
    </div>
  )
}
