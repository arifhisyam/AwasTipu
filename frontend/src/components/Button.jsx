import { Link } from 'react-router'

// Large, easy-to-tap buttons (min. ~48px tall) for elderly users.
const VARIANTS = {
  primary: 'bg-blue-700 text-white hover:bg-blue-800 disabled:bg-blue-400',
  danger: 'bg-risk-high text-white hover:bg-red-800 disabled:bg-red-400',
  success: 'bg-green-700 text-white hover:bg-green-800 disabled:bg-green-400',
  dark: 'bg-slate-800 text-white hover:bg-slate-900 disabled:bg-slate-500',
  secondary: 'border-2 border-slate-400 bg-white text-slate-900 hover:bg-slate-100 disabled:text-slate-500',
}

const BASE =
  'inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl px-5 py-3 text-lg font-semibold ' +
  'transition-colors focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-300 disabled:cursor-not-allowed sm:w-auto'

export function Button({ variant = 'primary', className = '', type = 'button', ...props }) {
  return <button type={type} className={`${BASE} ${VARIANTS[variant]} ${className}`} {...props} />
}

export function ButtonLink({ variant = 'primary', className = '', ...props }) {
  return <Link className={`${BASE} ${VARIANTS[variant]} ${className}`} {...props} />
}
