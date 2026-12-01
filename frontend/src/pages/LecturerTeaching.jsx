import { useState } from 'react'
import { api } from '../lib/api.js'
import LecturerAttendance from './LecturerAttendance.jsx'
import LecturerClassList from './LecturerClassList.jsx'
import LecturerGrades from './LecturerGrades.jsx'

function localDate() {
  const date = new Date()
  const offset = date.getTimezoneOffset()
  return new Date(date.getTime() - offset * 60_000).toISOString().slice(0, 10)
}

function emptyMeeting(number) {
  return { pertemuan_ke: number, tanggal: localDate(), materi_pembahasan: '', metode: 'Luring' }
}

export default function LecturerTeaching({ mode, classes, onRefresh, onNavigate }) {
  const [meetingForms, setMeetingForms] = useState({})
  const [selectedClassId, setSelectedClassId] = useState(null)
  const [selectedMeeting, setSelectedMeeting] = useState(null)
  const [attendance, setAttendance] = useState({})
  const [grades, setGrades] = useState({})
  const [busy, setBusy] = useState('')
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')
  const selectedClass = classes.find((item) => String(item.id_kelas) === String(selectedClassId)) ?? classes[0]

  function meetingForm(classItem) {
    return meetingForms[classItem.id_kelas]
      ?? emptyMeeting(Math.max(0, ...classItem.meetings.map((item) => Number(item.pertemuan_ke))) + 1)
  }

  function updateMeeting(classItem, key, value) {
    setMeetingForms((current) => ({
      ...current,
      [classItem.id_kelas]: {
        ...(current[classItem.id_kelas] ?? emptyMeeting(Math.max(0, ...classItem.meetings.map((item) => Number(item.pertemuan_ke))) + 1)),
        [key]: value,
      },
    }))
  }

  async function createMeeting(event, classItem) {
    event.preventDefault()
    setBusy(`meeting-${classItem.id_kelas}`)
    setError('')
    setMessage('')

    try {
      const currentMeeting = meetingForm(classItem)
      const response = await api(`/dosen/classes/${classItem.id_kelas}/meetings`, undefined, {
        method: 'POST',
        body: JSON.stringify(currentMeeting),
      })
      setMessage(response.message)
      setMeetingForms((current) => ({
        ...current,
        [classItem.id_kelas]: emptyMeeting(Number(currentMeeting.pertemuan_ke) + 1),
      }))
      await onRefresh()
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Pertemuan gagal disimpan.')
    } finally {
      setBusy('')
    }
  }

  function openAttendance(classItem, meeting) {
    const records = new Map(meeting.attendance.map((item) => [String(item.id_mahasiswa), item]))
    setAttendance(Object.fromEntries(classItem.students.map((student) => {
      const record = records.get(String(student.id_mahasiswa))
      return [student.id_mahasiswa, {
        status_kehadiran: record?.status_kehadiran ?? '',
        keterangan: record?.keterangan ?? '',
      }]
    })))
    setSelectedMeeting(meeting.id_pertemuan)
  }

  async function saveAttendance(classItem, meeting) {
    setBusy(`attendance-${meeting.id_pertemuan}`)
    setError('')
    setMessage('')

    try {
      const response = await api(`/dosen/meetings/${meeting.id_pertemuan}/attendance`, undefined, {
        method: 'PUT',
        body: JSON.stringify({
          attendance: classItem.students.map((student) => ({
            id_mahasiswa: student.id_mahasiswa,
            ...attendance[student.id_mahasiswa],
          })),
        }),
      })
      setMessage(response.message)
      await onRefresh()
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Presensi gagal disimpan.')
    } finally {
      setBusy('')
    }
  }

  async function saveGrade(student) {
    const form = grades[student.id_krs_detail] ?? {
      nilai_tugas: student.grade?.nilai_tugas ?? '',
      nilai_uts: student.grade?.nilai_uts ?? '',
      nilai_uas: student.grade?.nilai_uas ?? '',
      nilai_akhir: student.grade?.nilai_akhir ?? '',
      nilai_huruf: student.grade?.nilai_huruf ?? '',
      bobot_mutu: student.grade?.bobot_mutu ?? '',
      is_terkunci: Boolean(student.grade?.is_terkunci),
    }
    setBusy(`grade-${student.id_krs_detail}`)
    setError('')
    setMessage('')

    try {
      const response = await api(`/dosen/grades/${student.id_krs_detail}`, undefined, {
        method: 'PUT',
        body: JSON.stringify(form),
      })
      setMessage(response.message)
      await onRefresh()
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Nilai gagal disimpan.')
    } finally {
      setBusy('')
    }
  }

  function markAllPresent(classItem) {
    setAttendance((current) => Object.fromEntries(classItem.students.map((student) => [
      student.id_mahasiswa,
      { ...current[student.id_mahasiswa], status_kehadiran: 'Hadir' },
    ])))
  }

  return (
    <div className="lecturer-workspace">
      {error && <div className="alert alert-warning" role="alert">{error}</div>}
      {message && <div className="alert alert-success" role="status">{message}</div>}
      {classes.length > 0 && (
        <nav className="staff-tabs" aria-label="Navigasi pengajaran">
          {[
            ['classes', 'Daftar kelas'],
            ['attendance', 'Presensi'],
            ['grades', 'Nilai'],
          ].map(([key, label]) => (
            <button
              key={key}
              type="button"
              className={`staff-tab ${mode === key ? 'active' : ''}`}
              onClick={() => onNavigate(key)}
            >
              {label}
            </button>
          ))}
        </nav>
      )}
      {classes.length === 0 ? (
        <section className="panel lecturer-empty">
          <div className="empty-state">
            <div><i className="bi bi-easel" /></div>
            <strong>Belum ada kelas yang diampu</strong>
            <span>Kelas pada tahun akademik yang tersedia akan muncul di sini.</span>
          </div>
        </section>
      ) : mode === 'classes' ? (
        <LecturerClassList
          classes={classes}
          onNavigate={(nextMode, classId) => {
            setSelectedClassId(classId)
            onNavigate(nextMode)
          }}
        />
      ) : selectedClass && (
        <>
          <div className="lecturer-class-bar">
            <label className="lecturer-class-select">
              Pilih kelas
              <select className="form-select" value={selectedClass.id_kelas} onChange={(event) => setSelectedClassId(event.target.value)}>
                {classes.map((classItem) => (
                  <option key={classItem.id_kelas} value={classItem.id_kelas}>
                    {classItem.kode_matkul} · {classItem.nama_matkul} · {classItem.nama_kelas}
                  </option>
                ))}
              </select>
            </label>
            <button className="dashboard-back mb-0" type="button" onClick={() => onNavigate('classes')}>
              <i className="bi bi-arrow-left" /> Daftar kelas
            </button>
          </div>
          <article className="panel lecturer-class">
            <div className="lecturer-class-heading">
              <div>
                <span className="eyebrow">{selectedClass.kode_matkul} · KELAS {selectedClass.nama_kelas}</span>
                <h2>{selectedClass.nama_matkul}</h2>
                <p>{selectedClass.hari}, {selectedClass.jam_mulai}–{selectedClass.jam_selesai} · {selectedClass.ruangan ?? 'Ruangan belum ditentukan'}</p>
              </div>
              <span className="status-pill">{selectedClass.students.length} mahasiswa</span>
            </div>
            {mode === 'attendance' && (
              <LecturerAttendance
                classItem={selectedClass}
                meetingForm={meetingForm}
                updateMeeting={updateMeeting}
                createMeeting={createMeeting}
                selectedMeeting={selectedMeeting}
                onOpenAttendance={openAttendance}
                onCloseAttendance={() => setSelectedMeeting(null)}
                onMarkAllPresent={() => markAllPresent(selectedClass)}
                attendance={attendance}
                setAttendance={setAttendance}
                saveAttendance={saveAttendance}
                busy={busy}
              />
            )}
            {mode === 'grades' && (
              <LecturerGrades
                classItem={selectedClass}
                grades={grades}
                setGrades={setGrades}
                saveGrade={saveGrade}
                busy={busy}
              />
            )}
          </article>
        </>
      )}
    </div>
  )
}
