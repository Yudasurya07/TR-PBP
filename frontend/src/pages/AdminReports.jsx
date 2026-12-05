import { useState } from 'react'

const reports = [
  { value: 'accounts', label: 'Akun mahasiswa dan dosen' },
  { value: 'krs', label: 'KRS dan mata kuliah' },
  { value: 'leave', label: 'Pengajuan cuti' },
  { value: 'invoices', label: 'Tagihan kuliah' },
  { value: 'payments', label: 'Pembayaran' },
]

export default function AdminReports({ data, onStatus }) {
  const [report, setReport] = useState('accounts')
  const [yearId, setYearId] = useState('')
  const [role, setRole] = useState('all')
  const [busy, setBusy] = useState(false)

  async function exportReport(event) {
    event.preventDefault()
    setBusy(true)
    onStatus('', '')
    const params = new URLSearchParams()
    if (yearId && report !== 'accounts') params.set('year_id', yearId)
    if (report === 'accounts') params.set('role', role)

    try {
      const token = sessionStorage.getItem('siasat_token')
      const response = await fetch(`/api/admin/reports/${report}/export?${params}`, {
        headers: { Accept: 'text/csv', ...(token ? { Authorization: `Bearer ${token}` } : {}) },
        credentials: 'same-origin',
      })
      if (!response.ok) {
        const body = await response.json().catch(() => ({}))
        throw new Error(body.message ?? 'Laporan gagal diunduh.')
      }

      const blob = await response.blob()
      const disposition = response.headers.get('Content-Disposition') ?? ''
      const filename = disposition.match(/filename="?([^";]+)"?/i)?.[1] ?? `laporan-${report}.csv`
      const url = URL.createObjectURL(blob)
      const anchor = document.createElement('a')
      anchor.href = url
      anchor.download = filename
      document.body.append(anchor)
      anchor.click()
      anchor.remove()
      URL.revokeObjectURL(url)
      onStatus('', 'File CSV berhasil diunduh.')
    } catch (reason) {
      onStatus(reason instanceof Error ? reason.message : 'Laporan gagal diunduh.', '')
    } finally {
      setBusy(false)
    }
  }

  return (
    <section className="panel table-panel">
      <div className="panel-heading">
        <div>
          <h2>Ekspor laporan</h2>
          <p>Unduh data akademik dalam CSV untuk dibuka di Excel atau aplikasi spreadsheet.</p>
        </div>
      </div>
      <form className="staff-form-grid staff-year-form" onSubmit={exportReport}>
        <label>
          Jenis laporan
          <select className="form-select" value={report} onChange={(event) => setReport(event.target.value)}>
            {reports.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
          </select>
        </label>
        {report !== 'accounts' && (
          <label>
            Tahun akademik
            <select className="form-select" value={yearId} onChange={(event) => setYearId(event.target.value)}>
              <option value="">Semua periode</option>
              {(data?.years ?? []).map((year) => (
                <option key={year.id_tahun_akademik} value={year.id_tahun_akademik}>{year.nama_tahun} · {year.semester}</option>
              ))}
            </select>
          </label>
        )}
        {report === 'accounts' && (
          <label>
            Peran akun
            <select className="form-select" value={role} onChange={(event) => setRole(event.target.value)}>
              <option value="all">Semua peran</option>
              <option value="mahasiswa">Mahasiswa</option>
              <option value="dosen">Dosen</option>
              <option value="admin">Admin</option>
            </select>
          </label>
        )}
        <button className="btn btn-primary" type="submit" disabled={busy}>
          {busy ? 'Menyiapkan…' : 'Unduh CSV'}
        </button>
      </form>
    </section>
  )
}
