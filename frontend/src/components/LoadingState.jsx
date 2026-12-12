import { SpinnerIcon } from './icons'

export default function LoadingState({ message = 'Memuat…' }) {
  return (
    <div role="status" aria-live="polite" className="flex items-center justify-center gap-3 py-16 text-lg">
      <SpinnerIcon className="h-7 w-7 text-blue-700" />
      <span>{message}</span>
    </div>
  )
}
