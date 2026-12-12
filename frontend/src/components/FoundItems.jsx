// Phone numbers, accounts, and links found in the message, with their report status.
export default function FoundItems({ entities }) {
  if (!entities?.length) {
    return (
      <p className="rounded-xl bg-white p-4 ring-1 ring-slate-200">
        Tidak ada nomor HP, nomor rekening, atau link di pesan ini.
      </p>
    )
  }

  return (
    <ul className="divide-y divide-slate-200 rounded-xl bg-white ring-1 ring-slate-200">
      {entities.map((item) => (
        <li key={`${item.type}-${item.value}`} className="flex flex-col gap-1 p-4">
          <span className="text-sm font-semibold text-slate-700">
            {item.type_label}
            {item.bank_name ? ` · ${item.bank_name}` : ''}
          </span>
          <span className="break-all text-lg font-semibold">{item.display}</span>
          {item.verified ? (
            <span className="font-semibold text-red-800">
              ⚠️ Sudah dilaporkan {item.verified_report_count} orang dan diverifikasi admin
            </span>
          ) : (
            <span className="text-slate-800">Belum pernah dilaporkan</span>
          )}
        </li>
      ))}
    </ul>
  )
}
