import { ButtonLink } from '../components/Button'
import EmergencyLink from '../components/EmergencyLink'
import useDocumentTitle from '../hooks/useDocumentTitle'

export default function NotFound() {
  useDocumentTitle('Halaman tidak ditemukan')

  return (
    <div className="flex flex-col gap-5">
      <div className="flex flex-col gap-2">
        <p className="text-lg font-semibold text-slate-700">Kode 404</p>
        <h1 className="text-3xl font-bold">Halaman tidak ditemukan</h1>
        <p className="text-lg">
          Alamat yang Anda buka tidak ada atau sudah dipindahkan. Mungkin ada salah ketik pada alamatnya.
        </p>
      </div>
      <div className="flex flex-col gap-3 sm:flex-row">
        <ButtonLink to="/">Cek pesan sekarang</ButtonLink>
        <ButtonLink to="/lapor" variant="secondary">
          Laporkan penipuan
        </ButtonLink>
      </div>
      <EmergencyLink />
    </div>
  )
}
