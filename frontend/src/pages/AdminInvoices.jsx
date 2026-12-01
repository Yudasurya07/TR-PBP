import { useEffect, useState } from 'react'
import { api, currency, readableStatus } from '../lib/api.js'

export default function AdminInvoices({ onStatus }) {
  const [data, setData] = useState(null)
  const [loading, setLoading] = useState(true)
  const [target, setTarget] = useState('single')
  const [studentId, setStudentId] = useState('')
  const [yearId, setYearId] = useState('')
  const [amount, setAmount] = useState('4500000')
  const [dueDate, setDueDate] = useState('')
  const [busy, setBusy] = useState(false)

  async function loadInvoices() {
    const response = await api('/admin/invoices')
    setData(response)
    if (!yearId && response.years?.length) {
      const active = response.years.find((y) => y.is_aktif) ?? response.years[0]
      setYearId(String(active.id_tahun_akademik))
    }
  }

  useEffect(() => {
    let active = true
    api('/admin/invoices')
      .then((response) => {
        if (!active) return
        setData(response)
        const activeYear = response.years?.find((y) => y.is_aktif) ?? response.years?.[0]
        if (activeYear) setYearId(String(activeYear.id_tahun_akademik))
      })
      .catch((reason) => {
        if (active) onStatus(reason instanceof Error ? reason.message : 'Data tagihan gagal dimuat.', '')
      })
      .finally(() => {
        if (active) setLoading(false)
      })

    return () => { active = false }
  }, [onStatus])

  async function issueInvoices(event) {
    event.preventDefault()
    setBusy(true)
    onStatus('', '')

    try {
      const response = await api('/admin/invoices', undefined, {
        method: 'POST',
        body: JSON.stringify({
          target,
          id_mahasiswa: target === 'single' ? Number(studentId) : null,
          id_tahun_akademik: Number(yearId),
          nominal_tagihan: Number(amount),
          batas_pembayaran: dueDate,
        }),
      })
      onStatus('', response.message)
      await loadInvoices()
    } catch (reason) {
      onStatus(reason instanceof Error ? reason.message : 'Tagihan gagal diterbitkan.', '')
    } finally {
      setBusy(false)
    }
  }

  if (loading) {
    return <div className="loading-panel"><div className="spinner-border text-primary" role="status" /><span>Memuat daftar tagihan…</span></div>
  }

  return (
    <section className="panel table-panel">
      <div className="panel-heading">
        <div>
          <h2>Penerbitan tagihan kuliah</h2>
          <p>Buat tagihan per mahasiswa atau massal untuk seluruh mahasiswa aktif.</p>
        </div>
      </div>

      <form className="staff-form-grid staff-year-form" onSubmit={issueInvoices}>
        <label>
          Sasaran
          <select className="form-select" value={target} onChange={(e) => setTarget(e.target.value)}>
            <option value="single">Satu mahasiswa</option>
            <option value="all_active">Semua mahasiswa aktif</option>
          </select>
        </label>
        {target === 'single' && (
          <label>
            Mahasiswa
            <select className="form-select" required value={studentId} onChange={(e) => setStudentId(e.target.value)}>
              <option value="">Pilih mahasiswa</option>
              {(data?.students ?? []).map((student) => (
                <option key={student.id_mahasiswa} value={student.id_mahasiswa}>
                  {student.nim} · {student.nama_lengkap}
                </option>
              ))}
            </select>
          </label>
        )}
        <label>
          Tahun akademik
          <select className="form-select" required value={yearId} onChange={(e) => setYearId(e.target.value)}>
            {(data?.years ?? []).map((year) => (
              <option key={year.id_tahun_akademik} value={year.id_tahun_akademik}>
                {year.nama_tahun} · {year.semester}
              </option>
            ))}
          </select>
        </label>
        <label>
          Nominal (Rp)
          <input className="form-control" type="number" min="1000" step="1000" required value={amount} onChange={(e) => setAmount(e.target.value)} />
        </label>
        <label>
          Batas bayar
          <input className="form-control" type="date" required value={dueDate} onChange={(e) => setDueDate(e.target.value)} />
        </label>
        <button className="btn btn-primary" type="submit" disabled={busy}>
          {busy ? 'Menerbitkan…' : 'Terbitkan tagihan'}
        </button>
      </form>

      <div className="table-responsive staff-class-list">
        <table className="table academic-table align-middle mb-0">
          <thead><tr><th>INVOICE</th><th>MAHASISWA</th><th>PERIODE</th><th>NOMINAL</th><th>BATAS</th><th>STATUS</th></tr></thead>
          <tbody>
            {(data?.invoices ?? []).map((invoice) => (
              <tr key={invoice.id_tagihan}>
                <td><strong>{invoice.no_invoice}</strong><span>#{invoice.id_tagihan}</span></td>
                <td><strong>{invoice.nama_lengkap ?? '—'}</strong><span>{invoice.nim ?? '—'}</span></td>
                <td>{invoice.academic_year ?? '—'}</td>
                <td><strong>{currency(Number(invoice.nominal_tagihan ?? 0))}</strong></td>
                <td>{invoice.batas_pembayaran || '—'}</td>
                <td><span className={`status-pill status-${String(invoice.status_bayar).toLowerCase()}`}>{readableStatus(invoice.status_bayar)}</span></td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </section>
  )
}
