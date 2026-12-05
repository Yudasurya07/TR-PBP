import { useState } from 'react'
import { api, readableStatus } from '../lib/api.js'

const emptyDraft = {
  topik: '',
  catatan: '',
  status_tindak_lanjut: 'perlu_tindak_lanjut',
}

export default function LecturerAdvising({ students, onRefresh }) {
  const [drafts, setDrafts] = useState({})
  const [busyId, setBusyId] = useState(null)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')

  function draftFor(student) {
    return drafts[student.id_mahasiswa] ?? emptyDraft
  }

  function updateDraft(studentId, key, value) {
    setDrafts((current) => ({
      ...current,
      [studentId]: { ...(current[studentId] ?? emptyDraft), [key]: value },
    }))
  }

  async function saveConsultation(event, student) {
    event.preventDefault()
    setBusyId(student.id_mahasiswa)
    setError('')
    setMessage('')

    try {
      const response = await api(`/dosen/perwalian/${student.id_mahasiswa}/consultations`, undefined, {
        method: 'POST',
        body: JSON.stringify(draftFor(student)),
      })
      setMessage(response.message)
      setDrafts((current) => ({ ...current, [student.id_mahasiswa]: emptyDraft }))

      try {
        await onRefresh()
      } catch (reason) {
        setError(reason instanceof Error ? reason.message : 'Catatan tersimpan, tetapi ringkasan gagal diperbarui.')
      }
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Catatan perwalian gagal disimpan.')
    } finally {
      setBusyId(null)
    }
  }

  return (
    <section className="d-grid gap-3">
      {error && <div className="alert alert-warning mb-0" role="alert">{error}</div>}
      {message && <div className="alert alert-success mb-0" role="status">{message}</div>}
      {students.length === 0 ? (
        <div className="empty-state"><strong>Belum ada mahasiswa perwalian.</strong></div>
      ) : students.map((student) => {
        const draft = draftFor(student)
        const adviserNote = student.latest_consultation

        return (
          <article className="panel" key={student.id_mahasiswa}>
            <div className="panel-heading">
              <div>
                <h2>{student.nama_lengkap}</h2>
                <p>{student.nim} · {student.program_study || 'Program studi belum tersedia'} · Angkatan {student.angkatan}</p>
              </div>
              <span className={`status-pill status-${student.status_mahasiswa || 'pending'}`}>
                {readableStatus(student.status_mahasiswa)}
              </span>
            </div>

            <div className="row g-3 mb-3">
              <div className="col-md-4"><strong>KRS</strong><div>{student.krs ? `${readableStatus(student.krs.status)} · ${student.krs.total_sks} SKS` : 'Belum ada KRS'}</div><small>{student.krs?.academic_year || '—'}</small></div>
              <div className="col-md-4"><strong>Nilai</strong><div>IPK {student.grades.gpa?.toFixed(2) || '—'} · {student.grades.count} mata kuliah</div></div>
              <div className="col-md-4"><strong>Presensi</strong><div>{student.attendance.rate}% · {student.attendance.count} pertemuan</div></div>
              <div className="col-md-4"><strong>Cuti</strong><div>{student.leave ? readableStatus(student.leave.status) : 'Tidak ada pengajuan'}</div></div>
              <div className="col-md-4"><strong>Tagihan</strong><div>{student.invoice ? `${readableStatus(student.invoice.status)} · ${student.invoice.no_invoice}` : 'Tidak ada tagihan'}</div></div>
              <div className="col-md-4"><strong>Tindak lanjut terakhir</strong><div>{adviserNote ? readableStatus(adviserNote.status_tindak_lanjut) : 'Belum ada catatan'}</div><small>{adviserNote?.tanggal || '—'}</small></div>
            </div>

            {adviserNote && (
              <div className="alert alert-light border">
                <strong>{adviserNote.topik || 'Catatan perwalian'}</strong>
                <p className="mb-0 mt-1">{adviserNote.catatan}</p>
              </div>
            )}

            <form className="staff-form-grid" onSubmit={(event) => saveConsultation(event, student)}>
              <label>
                Topik konsultasi
                <input
                  className="form-control"
                  maxLength="120"
                  value={draft.topik}
                  onChange={(event) => updateDraft(student.id_mahasiswa, 'topik', event.target.value)}
                />
              </label>
              <label>
                Status tindak lanjut
                <select
                  className="form-select"
                  value={draft.status_tindak_lanjut}
                  onChange={(event) => updateDraft(student.id_mahasiswa, 'status_tindak_lanjut', event.target.value)}
                >
                  <option value="perlu_tindak_lanjut">Perlu tindak lanjut</option>
                  <option value="selesai">Selesai</option>
                </select>
              </label>
              <label className="w-100">
                Catatan pertemuan
                <textarea
                  className="form-control"
                  rows="3"
                  maxLength="2000"
                  required
                  value={draft.catatan}
                  onChange={(event) => updateDraft(student.id_mahasiswa, 'catatan', event.target.value)}
                />
              </label>
              <button className="btn btn-primary" type="submit" disabled={busyId === student.id_mahasiswa}>
                {busyId === student.id_mahasiswa ? 'Menyimpan…' : 'Simpan catatan'}
              </button>
            </form>
          </article>
        )
      })}
    </section>
  )
}
