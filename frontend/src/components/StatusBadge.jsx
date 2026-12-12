// Report status with text + icon (never colour alone).
const STYLES = {
  pending: { icon: '⏳', className: 'bg-amber-100 text-amber-950 ring-amber-300' },
  approved: { icon: '✅', className: 'bg-green-100 text-green-950 ring-green-300' },
  rejected: { icon: '✖️', className: 'bg-slate-200 text-slate-900 ring-slate-400' },
}

export default function StatusBadge({ status, label }) {
  const style = STYLES[status] || STYLES.pending

  return (
    <span className={`inline-flex items-center gap-1 rounded-full px-3 py-1 font-semibold ring-1 ${style.className}`}>
      <span aria-hidden="true">{style.icon}</span>
      {label}
    </span>
  )
}
