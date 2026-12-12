import { Link } from 'react-router'
import { ButtonLink } from '../components/Button'
import { AlertTriangleIcon } from '../components/icons'
import useDocumentTitle from '../hooks/useDocumentTitle'

// Official bank call centres. Users should still double-check the number on the
// back of their ATM card or in the bank's official app; never use a number sent by chat.
const BANKS = [
  { name: 'BCA (Halo BCA)', phone: '1500888' },
  { name: 'BRI', phone: '1500017' },
  { name: 'Mandiri', phone: '14000' },
  { name: 'BNI', phone: '1500046' },
  { name: 'BSI', phone: '14040' },
]

const OFFICIAL_CHANNELS = [
  {
    name: 'Indonesia Anti-Scam Centre (OJK)',
    url: 'https://iasc.ojk.go.id',
    desc: 'Pusat laporan penipuan keuangan. Membantu bank menelusuri dan memblokir dana. Kontak OJK: telepon 157.',
  },
  {
    name: 'Patroli Siber (Bareskrim Polri)',
    url: 'https://patrolisiber.id',
    desc: 'Laporkan penipuan online ke polisi. Anda juga bisa datang ke kantor polisi terdekat dengan membawa bukti.',
  },
  {
    name: 'Cek Rekening (Komdigi)',
    url: 'https://cekrekening.id',
    desc: 'Laporkan nomor rekening penipu supaya orang lain bisa mengeceknya.',
  },
  {
    name: 'Aduan Nomor (Komdigi)',
    url: 'https://aduannomor.id',
    desc: 'Laporkan nomor HP yang dipakai untuk menipu agar bisa diblokir.',
  },
]

function Step({ number, title, children }) {
  return (
    <li className="flex gap-4 rounded-xl bg-white p-4 ring-1 ring-slate-200 sm:p-5">
      <span
        aria-hidden="true"
        className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-risk-high text-xl font-bold text-white"
      >
        {number}
      </span>
      <div className="flex min-w-0 flex-col gap-2">
        <h2 className="text-xl font-bold">
          <span className="sr-only">Langkah {number}: </span>
          {title}
        </h2>
        {children}
      </div>
    </li>
  )
}

const externalLink =
  'font-semibold text-blue-800 underline underline-offset-2 hover:text-blue-950 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-300 rounded'

export default function Darurat() {
  useDocumentTitle('Panduan darurat: sudah terlanjur transfer')

  return (
    <div className="flex flex-col gap-6">
      <div className="flex flex-col gap-3">
        <h1 className="text-3xl font-bold leading-tight">Sudah terlanjur transfer atau memberi kode OTP?</h1>
        <p className="text-lg">
          Tetap tenang. Ini bukan salah Anda. Penipu memang pandai membuat pesan yang meyakinkan.{' '}
          <strong>Semakin cepat Anda bertindak, semakin besar peluang uang bisa diselamatkan.</strong> Ikuti langkah di
          bawah ini secara berurutan.
        </p>
      </div>

      <ol className="flex flex-col gap-4">
        <Step number={1} title="Segera hubungi bank Anda">
          <p className="text-lg">
            Telepon call center <strong>resmi</strong> bank pengirim (bank Anda). Ceritakan bahwa Anda tertipu, lalu minta
            bank <strong>memblokir rekening tujuan</strong> dan menahan dana. Siapkan nomor rekening tujuan, jumlah,
            dan waktu transfer.
          </p>
          <ul className="grid gap-2 sm:grid-cols-2">
            {BANKS.map((bank) => (
              <li key={bank.name}>
                <a
                  href={`tel:${bank.phone}`}
                  className="flex min-h-12 items-center justify-between gap-2 rounded-xl border-2 border-slate-300 bg-slate-50 px-4 py-2 hover:bg-slate-100 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-300"
                >
                  <span className="font-semibold">{bank.name}</span>
                  <span className="font-mono text-lg font-bold text-blue-800">{bank.phone}</span>
                </a>
              </li>
            ))}
          </ul>
          <p className="text-slate-800">
            Bank lain: lihat nomor di balik kartu ATM atau di aplikasi resmi bank Anda. Jangan memakai nomor
            &quot;call center&quot; yang dikirim lewat chat atau ditemukan di komentar media sosial.
          </p>
        </Step>

        <Step number={2} title="Amankan akun Anda">
          <ul className="list-disc space-y-1 pl-5 text-lg">
            <li>Jika memberi kode OTP, PIN, atau kata sandi: minta bank memblokir kartu/m-banking, lalu ganti PIN dan kata sandi.</li>
            <li>Jika memasang aplikasi dari link (file .apk): hapus aplikasinya, matikan internet, dan beri tahu bank.</li>
            <li>
              Aktifkan <strong>verifikasi dua langkah</strong> di WhatsApp (Setelan → Akun → Verifikasi dua langkah).
            </li>
          </ul>
        </Step>

        <Step number={3} title="Simpan semua bukti">
          <p className="text-lg">Jangan hapus chat, walaupun ingin melupakannya. Simpan:</p>
          <ul className="list-disc space-y-1 pl-5 text-lg">
            <li>tangkapan layar percakapan dan profil penipu,</li>
            <li>bukti transfer (struk, mutasi rekening, notifikasi),</li>
            <li>nomor HP, nomor rekening, nama penerima, dan link yang dipakai,</li>
            <li>tanggal dan jam kejadian.</li>
          </ul>
        </Step>

        <Step number={4} title="Laporkan ke kanal resmi">
          <ul className="flex flex-col gap-3">
            {OFFICIAL_CHANNELS.map((channel) => (
              <li key={channel.url} className="rounded-xl bg-slate-50 p-3 ring-1 ring-slate-200">
                <a href={channel.url} target="_blank" rel="noopener noreferrer" className={externalLink}>
                  {channel.name}
                  <span className="sr-only"> (membuka tab baru)</span>
                </a>
                <p className="mt-1 text-slate-800">{channel.desc}</p>
              </li>
            ))}
          </ul>
          <p className="text-lg">
            Laporkan juga di AwasTipu agar orang lain yang mengecek nomor atau rekening yang sama ikut waspada.
          </p>
          <ButtonLink to="/lapor" className="sm:self-start">
            Laporkan di AwasTipu
          </ButtonLink>
        </Step>
      </ol>

      <section
        aria-labelledby="warning-title"
        className="flex gap-3 rounded-xl border-2 border-risk-medium bg-amber-50 p-4 text-amber-950"
      >
        <AlertTriangleIcon className="mt-1 h-6 w-6 shrink-0" />
        <div>
          <h2 id="warning-title" className="text-lg font-bold">
            Awas penipuan kedua
          </h2>
          <p className="mt-1">
            Setelah tertipu, sering muncul orang yang mengaku bisa <strong>mengembalikan uang Anda</strong>, misalnya
            mengaku dari polisi, bank, atau &quot;jasa pemulihan dana&quot;, lalu meminta biaya. Itu juga penipuan.
            Pengembalian dana resmi tidak pernah meminta Anda transfer lagi.
          </p>
        </div>
      </section>

      <p className="text-slate-800">
        Ingin memastikan sebuah pesan lain?{' '}
        <Link to="/" className={externalLink}>
          Cek pesan di AwasTipu
        </Link>
        .
      </p>
    </div>
  )
}
