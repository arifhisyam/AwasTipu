import { AlertTriangleIcon, CheckCircleIcon, StopIcon } from './icons'

// Colour is never the only signal: every level has its own icon, label, and headline.
// Class names are written out in full so Tailwind can find them.
const LEVELS = {
  high: {
    Icon: StopIcon,
    headline: 'Kemungkinan besar penipuan',
    card: 'border-risk-high bg-red-50',
    badge: 'bg-risk-high text-white',
    icon: 'text-risk-high',
    text: 'text-red-950',
  },
  medium: {
    Icon: AlertTriangleIcon,
    headline: 'Perlu waspada',
    card: 'border-risk-medium bg-amber-50',
    badge: 'bg-risk-medium text-slate-950',
    icon: 'text-amber-600',
    text: 'text-amber-950',
  },
  low: {
    Icon: CheckCircleIcon,
    headline: 'Tidak ditemukan tanda kuat penipuan',
    card: 'border-risk-low bg-green-50',
    badge: 'bg-risk-low text-white',
    icon: 'text-risk-low',
    text: 'text-green-950',
  },
}

export default function RiskCard({ level, label, sourceLabel }) {
  const style = LEVELS[level] || LEVELS.medium

  return (
    <section aria-labelledby="risk-label" className={`rounded-2xl border-4 p-5 ${style.card}`}>
      <div className="flex items-center gap-4">
        <style.Icon className={`h-14 w-14 shrink-0 ${style.icon}`} />
        <div>
          <p id="risk-label">
            <span className={`inline-block rounded-lg px-3 py-1 text-2xl font-extrabold ${style.badge}`}>
              {label}
            </span>
          </p>
          <p className={`mt-2 text-xl font-semibold ${style.text}`}>{style.headline}</p>
        </div>
      </div>
      {sourceLabel && (
        <p className={`mt-4 border-t border-black/10 pt-3 ${style.text}`}>
          <span className="font-semibold">Sumber penilaian:</span> {sourceLabel}
        </p>
      )}
    </section>
  )
}
