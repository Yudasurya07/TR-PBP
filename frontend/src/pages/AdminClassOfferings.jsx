import { useRef, useState } from 'react'
import { api } from '../lib/api.js'
import AcademicRecordActions from './AcademicRecordActions.jsx'

function emptyClassSection(key) {
  return {
    key,
    id_dosen: '',
    id_ruangan: '',
    nama_kelas: '',
    hari: 'Senin',
    jam_mulai: '',
    jam_selesai: '',
    kuota: '',
  }
}

export default function AdminClassOfferings({ data, onRefresh, onStatus }) {
  const nextKey = useRef(2)
  const [courseId, setCourseId] = useState('')
  const [yearId, setYearId] = useState('')
  const [sections, setSections] = useState(() => [emptyClassSection(1)])
  const [busy, setBusy] = useState(false)

  function updateSection(index, key, value) {
    setSections((current) => current.map((section, sectionIndex) => (
      sectionIndex === index ? { ...section, [key]: value } : section
    )))
  }

  async function createClasses(event) {
    event.preventDefault()
    setBusy(true)
    onStatus('', '')

    try {
      let response
      try {
        response = await api('/admin/classes/batch', undefined, {
          method: 'POST',
          body: JSON.stringify({
            id_matkul: courseId,
            id_tahun_akademik: yearId,
            classes: sections.map(({ key: _key, ...section }) => section),
          }),
        })
      } catch (reason) {
        onStatus(reason instanceof Error ? reason.message : 'Penawaran kelas gagal disimpan.', '')
        return
      }

      onStatus('', response.message)
      setSections([emptyClassSection(nextKey.current++)])
      try {
        await onRefresh()
      } catch (reason) {
        const detail = reason instanceof Error ? reason.message : 'terjadi kesalahan.'
        onStatus(`Kelas berhasil dibuat, tetapi daftar gagal dimuat ulang: ${detail}`, '')
      }
    } finally {
      setBusy(false)
    }
  }

  function addSection() {
    if (sections.length >= 20) return
    setSections((current) => [...current, emptyClassSection(nextKey.current++)])
  }

  function removeSection(index) {
    setSections((current) => current.filter((_, sectionIndex) => sectionIndex !== index))
  }

  return (
    <section className="panel table-panel">
      <div className="panel-heading">
        <div>
          <h2>Penawaran kelas</h2>
          <p>Satu mata kuliah dapat dibuka dalam beberapa kelas. Atur dosen, ruang, dan jadwal untuk setiap kelas.</p>
        </div>
      </div>

      <form className="d-grid gap-3" onSubmit={createClasses}>
        <div className="row g-3">
          <label className="col-md-6">
            Mata kuliah
            <select className="form-select" required value={courseId} onChange={(event) => setCourseId(event.target.value)}>
              <option value="">Pilih mata kuliah</option>
              {(data?.courses ?? []).filter((course) => !course.is_arsip).map((course) => (
                <option key={course.id_matkul} value={course.id_matkul}>{course.kode_matkul} · {course.nama_matkul}</option>
              ))}
            </select>
          </label>
          <label className="col-md-6">
            Tahun akademik
            <select className="form-select" required value={yearId} onChange={(event) => setYearId(event.target.value)}>
              <option value="">Pilih periode</option>
              {(data?.years ?? []).filter((year) => !year.is_arsip).map((year) => (
                <option key={year.id_tahun_akademik} value={year.id_tahun_akademik}>
                  {year.nama_tahun} · {year.semester}{year.is_aktif ? ' (Aktif)' : ''}
                </option>
              ))}
            </select>
          </label>
        </div>

        {sections.map((section, index) => (
          <fieldset className="border rounded-3 p-3" key={section.key}>
            <div className="d-flex justify-content-between align-items-center gap-2 mb-3">
              <legend className="float-none w-auto px-1 mb-0 fs-6">Kelas {section.nama_kelas || index + 1}</legend>
              {sections.length > 1 && (
                <button className="btn btn-sm btn-outline-danger" type="button" onClick={() => removeSection(index)}>
                  Hapus kelas
                </button>
              )}
            </div>
            <div className="row g-3">
              <label className="col-md-4">
                Nama kelas
                <input
                  className="form-control"
                  maxLength="10"
                  required
                  value={section.nama_kelas}
                  onChange={(event) => updateSection(index, 'nama_kelas', event.target.value)}
                  placeholder="A"
                />
              </label>
              <label className="col-md-4">
                Dosen pengampu
                <select className="form-select" required value={section.id_dosen} onChange={(event) => updateSection(index, 'id_dosen', event.target.value)}>
                  <option value="">Pilih dosen</option>
                  {(data?.lecturers ?? []).map((lecturer) => (
                    <option key={lecturer.id_dosen} value={lecturer.id_dosen}>{lecturer.nama_lengkap}</option>
                  ))}
                </select>
              </label>
              <label className="col-md-4">
                Ruangan
                <select className="form-select" required value={section.id_ruangan} onChange={(event) => updateSection(index, 'id_ruangan', event.target.value)}>
                  <option value="">Pilih ruangan</option>
                  {(data?.rooms ?? []).filter((room) => !room.is_arsip).map((room) => (
                    <option key={room.id_ruangan} value={room.id_ruangan}>{room.nama_ruangan} · kapasitas {room.kapasitas}</option>
                  ))}
                </select>
              </label>
              <label className="col-md-4">
                Hari
                <select className="form-select" value={section.hari} onChange={(event) => updateSection(index, 'hari', event.target.value)}>
                  {['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'].map((day) => <option key={day}>{day}</option>)}
                </select>
              </label>
              <label className="col-md-4">
                Mulai
                <input className="form-control" type="time" required value={section.jam_mulai} onChange={(event) => updateSection(index, 'jam_mulai', event.target.value)} />
              </label>
              <label className="col-md-4">
                Selesai
                <input className="form-control" type="time" required value={section.jam_selesai} onChange={(event) => updateSection(index, 'jam_selesai', event.target.value)} />
              </label>
              <label className="col-md-4">
                Kuota
                <input className="form-control" type="number" min="1" max="1000" required value={section.kuota} onChange={(event) => updateSection(index, 'kuota', event.target.value)} />
              </label>
            </div>
          </fieldset>
        ))}

        <div className="d-flex flex-wrap gap-2">
          <button className="btn btn-outline-secondary" type="button" disabled={busy || sections.length >= 20} onClick={addSection}>
            Tambah kelas ({sections.length}/20)
          </button>
          <button className="btn btn-primary" type="submit" disabled={busy}>
            {busy ? 'Menyimpan…' : `Buat ${sections.length} kelas`}
          </button>
        </div>
      </form>

      <div className="table-responsive staff-class-list mt-4">
        <table className="table academic-table align-middle mb-0">
          <thead>
            <tr><th>MATA KULIAH</th><th>PERIODE</th><th>DOSEN</th><th>JADWAL</th><th>RUANGAN</th><th>KUOTA</th><th>STATUS</th><th>AKSI</th></tr>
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
                <td>{classItem.is_arsip ? 'Arsip' : 'Aktif'}</td>
                <td>
                  <AcademicRecordActions
                    resource="classes"
                    id={classItem.id_kelas}
                    record={classItem}
                    fields={[
                      { name: 'id_matkul', label: 'Mata kuliah', options: (data?.courses ?? []).filter((course) => !course.is_arsip).map((course) => ({ value: course.id_matkul, label: `${course.kode_matkul} · ${course.nama_matkul}` })) },
                      { name: 'id_dosen', label: 'Dosen pengampu', options: (data?.lecturers ?? []).map((lecturer) => ({ value: lecturer.id_dosen, label: lecturer.nama_lengkap })) },
                      { name: 'id_tahun_akademik', label: 'Tahun akademik', options: (data?.years ?? []).filter((year) => !year.is_arsip).map((year) => ({ value: year.id_tahun_akademik, label: `${year.nama_tahun} · ${year.semester}` })) },
                      { name: 'id_ruangan', label: 'Ruangan', options: (data?.rooms ?? []).filter((room) => !room.is_arsip).map((room) => ({ value: room.id_ruangan, label: room.nama_ruangan })) },
                      { name: 'nama_kelas', label: 'Kelas', maxLength: 10 },
                      { name: 'hari', label: 'Hari', options: ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'].map((value) => ({ value, label: value })) },
                      { name: 'jam_mulai', label: 'Mulai', type: 'time' },
                      { name: 'jam_selesai', label: 'Selesai', type: 'time' },
                      { name: 'kuota', label: 'Kuota', type: 'number', min: 1, max: 1000 },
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
  )
}
