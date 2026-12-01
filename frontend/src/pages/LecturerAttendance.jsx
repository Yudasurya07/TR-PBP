const attendanceOptions = ['Hadir', 'Izin', 'Sakit', 'Alpa']

export default function LecturerAttendance({
  classItem,
  meetingForm,
  updateMeeting,
  createMeeting,
  selectedMeeting,
  onOpenAttendance,
  onCloseAttendance,
  onMarkAllPresent,
  attendance,
  setAttendance,
  saveAttendance,
  busy,
}) {
  return (
    <>
      <details className="lecturer-details">
        <summary><i className="bi bi-calendar-plus" />Catat pertemuan</summary>
        <form className="lecturer-meeting-form" onSubmit={(event) => createMeeting(event, classItem)}>
          <label>
            Pertemuan
            <input className="form-control" type="number" min="1" max="32" required value={meetingForm(classItem).pertemuan_ke} onChange={(event) => updateMeeting(classItem, 'pertemuan_ke', event.target.value)} />
          </label>
          <label>
            Tanggal
            <input className="form-control" type="date" required value={meetingForm(classItem).tanggal} onChange={(event) => updateMeeting(classItem, 'tanggal', event.target.value)} />
          </label>
          <label>
            Metode
            <select className="form-select" value={meetingForm(classItem).metode} onChange={(event) => updateMeeting(classItem, 'metode', event.target.value)}>
              <option>Luring</option><option>Daring</option><option>Hybrid</option>
            </select>
          </label>
          <label className="lecturer-meeting-topic">
            Materi
            <input className="form-control" maxLength="500" required value={meetingForm(classItem).materi_pembahasan} onChange={(event) => updateMeeting(classItem, 'materi_pembahasan', event.target.value)} placeholder="Topik yang dibahas" />
          </label>
          <button className="btn btn-primary" type="submit" disabled={busy !== ''}>
            {busy === `meeting-${classItem.id_kelas}` ? 'Menyimpan…' : 'Simpan pertemuan'}
          </button>
        </form>
      </details>

      <div className="lecturer-meetings">
        <div className="panel-heading">
          <div><h3>Daftar pertemuan</h3><p>Pilih pertemuan untuk mengisi atau memperbarui presensi.</p></div>
        </div>
        {classItem.meetings.length === 0 ? <p className="staff-muted">Belum ada pertemuan yang tercatat.</p> : classItem.meetings.map((meeting) => (
          <div className="lecturer-meeting" key={meeting.id_pertemuan}>
            <div className="lecturer-meeting-summary">
              <div>
                <strong>Pertemuan {meeting.pertemuan_ke}</strong>
                <span>{meeting.tanggal} · {meeting.metode} · {meeting.materi_pembahasan}</span>
              </div>
              <button
                className="btn btn-sm btn-outline-secondary"
                type="button"
                onClick={() => (selectedMeeting === meeting.id_pertemuan ? onCloseAttendance() : onOpenAttendance(classItem, meeting))}
              >
                {selectedMeeting === meeting.id_pertemuan ? 'Tutup' : 'Isi presensi'}
              </button>
            </div>
            {selectedMeeting === meeting.id_pertemuan && (
              <div className="table-responsive lecturer-attendance-table">
                <div className="lecturer-meeting-actions">
                  <button className="btn btn-outline-success btn-sm" type="button" onClick={onMarkAllPresent} disabled={busy !== ''}>
                    Tandai semua hadir
                  </button>
                </div>
                <table className="table academic-table align-middle mb-0">
                  <thead><tr><th>MAHASISWA</th><th>STATUS</th><th>KETERANGAN</th></tr></thead>
                  <tbody>
                    {classItem.students.map((student) => (
                      <tr key={student.id_mahasiswa}>
                        <td><strong>{student.nama_lengkap}</strong><span>{student.nim}</span></td>
                        <td>
                          <select
                            className="form-select"
                            value={attendance[student.id_mahasiswa]?.status_kehadiran ?? ''}
                            onChange={(event) => setAttendance((current) => ({
                              ...current,
                              [student.id_mahasiswa]: { ...current[student.id_mahasiswa], status_kehadiran: event.target.value },
                            }))}
                          >
                            <option value="">Pilih status</option>
                            {attendanceOptions.map((option) => <option key={option}>{option}</option>)}
                          </select>
                        </td>
                        <td>
                          <input
                            className="form-control"
                            maxLength="255"
                            value={attendance[student.id_mahasiswa]?.keterangan ?? ''}
                            onChange={(event) => setAttendance((current) => ({
                              ...current,
                              [student.id_mahasiswa]: { ...current[student.id_mahasiswa], keterangan: event.target.value },
                            }))}
                            placeholder="Opsional"
                          />
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
                <div className="lecturer-row-actions">
                  <button
                    className="btn btn-primary btn-sm"
                    type="button"
                    disabled={busy !== '' || classItem.students.some((student) => !attendance[student.id_mahasiswa]?.status_kehadiran)}
                    onClick={() => saveAttendance(classItem, meeting)}
                  >
                    {busy === `attendance-${meeting.id_pertemuan}` ? 'Menyimpan…' : 'Simpan presensi'}
                  </button>
                </div>
              </div>
            )}
          </div>
        ))}
      </div>
    </>
  )
}
