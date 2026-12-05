import { useState } from 'react'
import { api } from '../lib/api.js'
import AcademicRecordActions from './AcademicRecordActions.jsx'

const emptyYear = {
  kode_tahun: '',
  nama_tahun: '',
  semester: 'Ganjil',
  tgl_mulai_krs: '',
  tgl_selesai_krs: '',
}

export default function AdminAcademicYears({ data, onRefresh, onStatus }) {
  const [form, setForm] = useState(emptyYear)
  const [busy, setBusy] = useState('')

  function updateForm(key, value) {
    setForm((current) => ({ ...current, [key]: value }))
  }

  async function createYear(event) {
    event.preventDefault()
    setBusy('create')
    onStatus('', '')

    try {
      const response = await api('/admin/academic-years', undefined, {
        method: 'POST',
        body: JSON.stringify(form),
      })
      onStatus('', response.message)
      setForm(emptyYear)
      await onRefresh()
    } catch (reason) {
      onStatus(reason instanceof Error ? reason.message : 'Tahun akademik gagal ditambahkan.', '')
    } finally {
      setBusy('')
    }
  }

  async function activateYear(year) {
    setBusy(String(year.id_tahun_akademik))
    onStatus('', '')

    try {
      const response = await api(`/admin/academic-years/${year.id_tahun_akademik}/activate`, undefined, { method: 'POST' })
      onStatus('', response.message)
      await onRefresh()
    } catch (reason) {
      onStatus(reason instanceof Error ? reason.message : 'Periode gagal diaktifkan.', '')
    } finally {
      setBusy('')
    }
  }

  return (
    <section className="panel table-panel">
      <div className="panel-heading">
        <div>
          <h2>Tahun akademik</h2>
          <p>Periode aktif menjadi acuan mahasiswa untuk pengisian KRS.</p>
        </div>
      </div>
      <div className="table-responsive">
        <table className="table academic-table align-middle mb-0">
          <thead>
            <tr><th>PERIODE</th><th>SEMESTER</th><th>JADWAL KRS</th><th>STATUS</th><th /></tr>
          </thead>
          <tbody>
            {(data?.years ?? []).map((year) => (
              <tr key={year.id_tahun_akademik}>
                <td><strong>{year.nama_tahun}</strong><span>{year.kode_tahun}</span></td>
                <td>{year.semester}</td>
                <td>{year.tgl_mulai_krs} – {year.tgl_selesai_krs}</td>
                <td><span className={`status-pill ${year.is_aktif ? 'status-aktif' : ''}`}>{year.is_arsip ? 'Arsip' : year.is_aktif ? 'Aktif' : 'Nonaktif'}</span></td>
                <td className="text-end">
                  {!year.is_aktif && !year.is_arsip && (
                    <button
                      className="btn btn-sm btn-outline-success"
                      type="button"
                      disabled={busy !== ''}
                      onClick={() => activateYear(year)}
                    >
                      {busy === String(year.id_tahun_akademik) ? 'Mengaktifkan…' : 'Aktifkan'}
                    </button>
                  )}
                  <AcademicRecordActions
                    resource="years"
                    id={year.id_tahun_akademik}
                    record={year}
                    canArchive={!year.is_aktif}
                    fields={[
                      { name: 'kode_tahun', label: 'Kode periode', maxLength: 30 },
                      { name: 'nama_tahun', label: 'Tahun akademik', maxLength: 20 },
                      { name: 'semester', label: 'Semester', options: ['Ganjil', 'Genap', 'Antara'].map((value) => ({ value, label: value })) },
                      { name: 'tgl_mulai_krs', label: 'KRS mulai', type: 'date' },
                      { name: 'tgl_selesai_krs', label: 'KRS selesai', type: 'date' },
                    ]}
                    onRefresh={onRefresh}
                    onStatus={onStatus}
                  />
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      <form className="staff-form-grid staff-year-form" onSubmit={createYear}>
        <label>
          Kode periode
          <input className="form-control" maxLength="30" required value={form.kode_tahun} onChange={(event) => updateForm('kode_tahun', event.target.value)} placeholder="2027/2028-G" />
        </label>
        <label>
          Tahun akademik
          <input className="form-control" maxLength="20" required value={form.nama_tahun} onChange={(event) => updateForm('nama_tahun', event.target.value)} placeholder="2027/2028" />
        </label>
        <label>
          Semester
          <select className="form-select" value={form.semester} onChange={(event) => updateForm('semester', event.target.value)}>
            <option>Ganjil</option><option>Genap</option><option>Antara</option>
          </select>
        </label>
        <label>
          KRS mulai
          <input className="form-control" type="date" required value={form.tgl_mulai_krs} onChange={(event) => updateForm('tgl_mulai_krs', event.target.value)} />
        </label>
        <label>
          KRS selesai
          <input className="form-control" type="date" required value={form.tgl_selesai_krs} onChange={(event) => updateForm('tgl_selesai_krs', event.target.value)} />
        </label>
        <button className="btn btn-primary" type="submit" disabled={busy !== ''}>
          {busy === 'create' ? 'Menyimpan…' : 'Tambah periode'}
        </button>
      </form>
    </section>
  )
}
