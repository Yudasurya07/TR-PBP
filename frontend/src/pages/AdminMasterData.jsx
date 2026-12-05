import { useState } from 'react'
import { api } from '../lib/api.js'
import AcademicRecordActions from './AcademicRecordActions.jsx'

const emptyCourse = { kode_matkul: '', nama_matkul: '', sks: '3', semester_paket: '1', jenis: 'Wajib' }
const emptyRoom = { kode_ruangan: '', nama_ruangan: '', gedung: '', kapasitas: '40' }

export default function AdminMasterData({ data, onRefresh, onStatus }) {
  const [courseForm, setCourseForm] = useState(emptyCourse)
  const [roomForm, setRoomForm] = useState(emptyRoom)
  const [busy, setBusy] = useState('')

  async function createCourse(event) {
    event.preventDefault()
    setBusy('course')
    onStatus('', '')

    try {
      const response = await api('/admin/courses', undefined, {
        method: 'POST',
        body: JSON.stringify({
          ...courseForm,
          sks: Number(courseForm.sks),
          semester_paket: Number(courseForm.semester_paket),
        }),
      })
      onStatus('', response.message)
      setCourseForm(emptyCourse)
      await onRefresh()
    } catch (reason) {
      onStatus(reason instanceof Error ? reason.message : 'Mata kuliah gagal ditambahkan.', '')
    } finally {
      setBusy('')
    }
  }

  async function createRoom(event) {
    event.preventDefault()
    setBusy('room')
    onStatus('', '')

    try {
      const response = await api('/admin/rooms', undefined, {
        method: 'POST',
        body: JSON.stringify({
          ...roomForm,
          kapasitas: Number(roomForm.kapasitas),
        }),
      })
      onStatus('', response.message)
      setRoomForm(emptyRoom)
      await onRefresh()
    } catch (reason) {
      onStatus(reason instanceof Error ? reason.message : 'Ruangan gagal ditambahkan.', '')
    } finally {
      setBusy('')
    }
  }

  return (
    <div className="academic-admin-workspace">
      <section className="panel table-panel">
        <div className="panel-heading">
          <div>
            <h2>Mata kuliah</h2>
            <p>Daftar mata kuliah yang tersedia untuk penawaran kelas.</p>
          </div>
          <span className="status-pill">{(data?.courses ?? []).length} mata kuliah</span>
        </div>

        <form className="staff-form-grid staff-year-form" onSubmit={createCourse}>
          <label>
            Kode
            <input className="form-control" maxLength="20" required value={courseForm.kode_matkul} onChange={(e) => setCourseForm((c) => ({ ...c, kode_matkul: e.target.value }))} placeholder="TI301" />
          </label>
          <label>
            Nama mata kuliah
            <input className="form-control" maxLength="120" required value={courseForm.nama_matkul} onChange={(e) => setCourseForm((c) => ({ ...c, nama_matkul: e.target.value }))} placeholder="Pemrograman Web" />
          </label>
          <label>
            SKS
            <input className="form-control" type="number" min="1" max="12" required value={courseForm.sks} onChange={(e) => setCourseForm((c) => ({ ...c, sks: e.target.value }))} />
          </label>
          <label>
            Semester paket
            <input className="form-control" type="number" min="1" max="14" required value={courseForm.semester_paket} onChange={(e) => setCourseForm((c) => ({ ...c, semester_paket: e.target.value }))} />
          </label>
          <label>
            Jenis
            <select className="form-select" value={courseForm.jenis} onChange={(e) => setCourseForm((c) => ({ ...c, jenis: e.target.value }))}>
              <option>Wajib</option><option>Pilihan</option>
            </select>
          </label>
          <button className="btn btn-primary" type="submit" disabled={busy !== ''}>
            {busy === 'course' ? 'Menyimpan…' : 'Tambah matkul'}
          </button>
        </form>

        <div className="table-responsive staff-class-list">
          <table className="table academic-table align-middle mb-0">
            <thead><tr><th>MATA KULIAH</th><th>SKS</th><th>SEMESTER</th><th>JENIS</th><th>STATUS</th><th>AKSI</th></tr></thead>
            <tbody>
              {(data?.courses ?? []).map((course) => (
                <tr key={course.id_matkul}>
                  <td><strong>{course.nama_matkul}</strong><span>{course.kode_matkul}</span></td>
                  <td>{course.sks}</td>
                  <td>Semester {course.semester_paket}</td>
                  <td>{course.jenis}</td>
                  <td>{course.is_arsip ? 'Arsip' : 'Aktif'}</td>
                  <td>
                    <AcademicRecordActions
                      resource="courses"
                      id={course.id_matkul}
                      record={course}
                      fields={[
                        { name: 'kode_matkul', label: 'Kode', maxLength: 20 },
                        { name: 'nama_matkul', label: 'Nama mata kuliah', maxLength: 120 },
                        { name: 'sks', label: 'SKS', type: 'number', min: 1, max: 12 },
                        { name: 'semester_paket', label: 'Semester paket', type: 'number', min: 1, max: 14 },
                        { name: 'jenis', label: 'Jenis', options: [{ value: 'Wajib', label: 'Wajib' }, { value: 'Pilihan', label: 'Pilihan' }] },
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
      </section>

      <section className="panel table-panel">
        <div className="panel-heading">
          <div>
            <h2>Ruangan kuliah &amp; sidang</h2>
            <p>Kapasitas ruangan dipakai untuk memvalidasi kuota kelas.</p>
          </div>
          <span className="status-pill">{(data?.rooms ?? []).length} ruangan</span>
        </div>

        <form className="staff-form-grid master-room-form" onSubmit={createRoom}>
          <label>
            Kode ruangan
            <input className="form-control" maxLength="20" required value={roomForm.kode_ruangan} onChange={(e) => setRoomForm((c) => ({ ...c, kode_ruangan: e.target.value }))} placeholder="R301" />
          </label>
          <label>
            Nama ruangan
            <input className="form-control" maxLength="80" required value={roomForm.nama_ruangan} onChange={(e) => setRoomForm((c) => ({ ...c, nama_ruangan: e.target.value }))} placeholder="Lab Komputer 1" />
          </label>
          <label>
            Gedung
            <input className="form-control" maxLength="80" required value={roomForm.gedung} onChange={(e) => setRoomForm((c) => ({ ...c, gedung: e.target.value }))} placeholder="Gedung FTI" />
          </label>
          <label>
            Kapasitas
            <input className="form-control" type="number" min="1" max="1000" required value={roomForm.kapasitas} onChange={(e) => setRoomForm((c) => ({ ...c, kapasitas: e.target.value }))} />
          </label>
          <button className="btn btn-primary" type="submit" disabled={busy !== ''}>
            {busy === 'room' ? 'Menyimpan…' : 'Tambah ruangan'}
          </button>
        </form>

        <div className="table-responsive staff-class-list">
          <table className="table academic-table align-middle mb-0">
            <thead><tr><th>RUANGAN</th><th>GEDUNG</th><th>KAPASITAS</th><th>STATUS</th><th>AKSI</th></tr></thead>
            <tbody>
              {(data?.rooms ?? []).map((room) => (
                <tr key={room.id_ruangan}>
                  <td><strong>{room.nama_ruangan}</strong><span>{room.kode_ruangan}</span></td>
                  <td>{room.gedung}</td>
                  <td>{room.kapasitas} orang</td>
                  <td>{room.is_arsip ? 'Arsip' : 'Aktif'}</td>
                  <td>
                    <AcademicRecordActions
                      resource="rooms"
                      id={room.id_ruangan}
                      record={room}
                      fields={[
                        { name: 'kode_ruangan', label: 'Kode ruangan', maxLength: 20 },
                        { name: 'nama_ruangan', label: 'Nama ruangan', maxLength: 80 },
                        { name: 'gedung', label: 'Gedung', maxLength: 80 },
                        { name: 'kapasitas', label: 'Kapasitas', type: 'number', min: 1, max: 1000 },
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
      </section>
    </div>
  )
}
