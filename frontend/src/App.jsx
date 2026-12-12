import { Route, Routes } from 'react-router'
import Layout from './components/Layout'
import RequireAdmin from './components/RequireAdmin'
import RequireAuth from './components/RequireAuth'
import ScrollToTop from './components/ScrollToTop'
import AdminDashboard from './pages/admin/AdminDashboard'
import AdminReportDetail from './pages/admin/AdminReportDetail'
import Cek from './pages/Cek'
import Daftar from './pages/Daftar'
import Darurat from './pages/Darurat'
import Hasil from './pages/Hasil'
import Lapor from './pages/Lapor'
import LaporanSaya from './pages/LaporanSaya'
import Masuk from './pages/Masuk'
import NotFound from './pages/NotFound'

function App() {
  return (
    <Layout>
      <ScrollToTop />
      <Routes>
        <Route path="/" element={<Cek />} />
        <Route path="/hasil/:id" element={<Hasil />} />
        <Route path="/darurat" element={<Darurat />} />
        <Route path="/masuk" element={<Masuk />} />
        <Route path="/daftar" element={<Daftar />} />
        <Route path="/lapor" element={<RequireAuth><Lapor /></RequireAuth>} />
        <Route path="/laporan-saya" element={<RequireAuth><LaporanSaya /></RequireAuth>} />
        <Route path="/admin" element={<RequireAdmin><AdminDashboard /></RequireAdmin>} />
        <Route path="/admin/laporan/:id" element={<RequireAdmin><AdminReportDetail /></RequireAdmin>} />
        <Route path="*" element={<NotFound />} />
      </Routes>
    </Layout>
  )
}

export default App
