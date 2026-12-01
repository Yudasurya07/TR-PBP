import { useState } from 'react'
import { api } from '../lib/api.js'

const emptyClass = {
  id_matkul: '',
  id_dosen: '',
  id_tahun_akademik: '',
  id_ruangan: '',
  nama_kelas: '',
  hari: 'Senin',
  jam_mulai: '',
  jam_selesai: '',
  kuota: '',
}

export default function AdminClassOfferings({ data, onRefresh, onStatus }) {
  const [form, setForm] = useState(emptyClass)
  const [busy, setBusy] = useState(false)

  function updateForm(key, value) {
    setForm((current) => ({ ...current, [key]: value }))
  }

  async function createClass(event) {
    event.preventDefault()
    setBusy(true)
    onStatus('', '')

    try {
      const response = await api('/admin/classes', undefined, {
        method: 'POST',
        body: JSON.stringify(form),
      })
      onStatus('', response.message)
      setForm((current) => ({ ...current, nama_kelas: '', jam_mulai: '', jam_selesai: '', kuota: '' }))
      await onRefresh()
    } catch (reason) {
      onStatus(reason instanceof Error ? reason.message : 'Kelas gagal ditambahkan.', '')
    } finally {
      setBusy(false)
    }
  }

  return (
    <section className="panel table-panel">
      <div className="panel-heading">
        <div>
          <h2>Penawaran kelas</h2>
          <p>Pemeriksaan otomatis mencegah bentrok jadwal dosen/ruangan dan kuota di atas kapasitas.</p>
        </div>
      </div>

      <form className="staff-form-grid staff-class-form" onSubmit={createClass}>
        <label>
          Mata kuliah
          <select className="form-select" required value={form.id_matkul} onChange={(event) => updateForm('id_matkul', event.target.value)}>
            <option value="">Pilih mata kuliah</option>
            {(data?.courses ?? []).map((course) => <option key={course.id_matkul} value={course.id_matkul}>{course.kode_matkul} · {course.nama_matkul}</option>)}
          </select>
        </label>
        <label>
          Dosen pengampu
          <select className="form-select" required value={form.id_dosen} onChange={(event) => updateForm('id_dosen', event.target.value)}>
            <option value="">Pilih dosen</option>
            {(data?.lecturers ?? []).map((lecturer) => <option key={lecturer.id_dosen} value={lecturer.id_dosen}>{lecturer.nama_lengkap}</option>)}
          </select>
        </label>
        <label>
          Tahun akademik
          <select className="form-select" required value={form.id_tahun_akademik} onChange={(event) => updateForm('id_tahun_akademik', event.target.value)}>
            <option value="">Pilih periode</option>
            {(data?.years ?? []).map((year) => <option key={year.id_tahun_akademik} value={year.id_tahun_akademik}>{year.nama_tahun} · {year.semester}{year.is_aktif ? ' (aktif)' : ''}</option>)}
          </select>
        </label>
        <label>
          Ruangan
          <select className="form-select" required value={form.id_ruangan} onChange={(event) => updateForm('id_ruangan', event.target.value)}>
            <option value="">Pilih ruangan</option>
            {(data?.rooms ?? []).map((room) => <option key={room.id_ruangan} value={room.id_ruangan}>{room.nama_ruangan} · kapasitas {room.kapasitas}</option>)}
          </select>
        </label>
        <label>
          Kelas
          <input className="form-control" maxLength="10" required value={form.nama_kelas} onChange={(event) => updateForm('nama_kelas', event.target.value)} placeholder="A" />
        </label>
        <label>
          Hari
          <select className="form-select" value={form.hari} onChange={(event) => updateForm('hari', event.target.value)}>
            {['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'].map((day) => <option key={day}>{day}</option>)}
          </select>
        </label>
        <label>
          Mulai
          <input className="form-control" type="time" required value={form.jam_mulai} onChange={(event) => updateForm('jam_mulai', event.target.value)} />
        </label>
        <label>
          Selesai
          <input className="form-control" type="time" required value={form.jam_selesai} onChange={(event) => updateForm('jam_selesai', event.target.value)} />
        </label>
        <label>
          Kuota
          <input className="form-control" type="number" min="1" max="1000" required value={form.kuota} onChange={(event) => updateForm('kuota', event.target.value)} />
        </label>
        <button className="btn btn-primary" type="submit" disabled={busy}>
          {busy ? 'Menyimpan…' : 'Buat kelas'}
        </button>
      </form>

      <div className="table-responsive staff-class-list">
        <table className="table academic-table align-middle mb-0">
          <thead>
            <tr><th>MATA KULIAH</th><th>PERIODE</th><th>DOSEN</th><th>JADWAL</th><th>RUANGAN</th><th>KUOTA</th></tr>
          </thead>
          <tbody>
            {(data?.classes ?? []).map((classItem) => (
              <tr key={classItem.id_kelas}>
                <td><strong>{classItem.nama_matkul ?? 'Mata kuliah'}</strong><span>Kelas {classItem.nama_kelas}</span></td>
                <td>{classItem.nama_tahun ?? '—'}</td>
                <td>{classItem.nama_dosen ?? '—'}</td>
                <td>{classItem.hari}, {classItem.jam_mulai}–{classItem.jam_selesai}</td>
                <td>{classItem.nama_ruangan ?? '—'}</td>
                <td>{classItem.kuota}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </section>
  )
}
