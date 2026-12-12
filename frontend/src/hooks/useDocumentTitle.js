import { useEffect } from 'react'

export default function useDocumentTitle(title) {
  useEffect(() => {
    document.title = title ? `${title} · AwasTipu` : 'AwasTipu — Cek dulu sebelum klik atau transfer'
  }, [title])
}
