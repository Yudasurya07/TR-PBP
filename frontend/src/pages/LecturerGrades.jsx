function gradeForm(grade) {
  return {
    nilai_tugas: grade?.nilai_tugas ?? '',
    nilai_uts: grade?.nilai_uts ?? '',
    nilai_uas: grade?.nilai_uas ?? '',
    nilai_akhir: grade?.nilai_akhir ?? '',
    nilai_huruf: grade?.nilai_huruf ?? '',
    bobot_mutu: grade?.bobot_mutu ?? '',
    is_terkunci: Boolean(grade?.is_terkunci),
  }
}

function convertScoreToLetter(score) {
  if (score >= 85) return { letter: 'A', weight: '4.00' }
  if (score >= 80) return { letter: 'A-', weight: '3.70' }
  if (score >= 75) return { letter: 'B+', weight: '3.30' }
  if (score >= 70) return { letter: 'B', weight: '3.00' }
  if (score >= 65) return { letter: 'B-', weight: '2.70' }
  if (score >= 60) return { letter: 'C+', weight: '2.30' }
  if (score >= 55) return { letter: 'C', weight: '2.00' }
  if (score >= 40) return { letter: 'D', weight: '1.00' }
  return { letter: 'E', weight: '0.00' }
}

export default function LecturerGrades({ classItem, grades, setGrades, saveGrade, busy }) {
  function updateGrade(detailId, key, value, grade) {
    setGrades((current) => ({
      ...current,
      [detailId]: { ...gradeForm(grade), ...current[detailId], [key]: value },
    }))
  }

  function autoCalculate(detailId, grade) {
    const base = grades[detailId] ?? gradeForm(grade)
    const tugas = Number(base.nilai_tugas || 0)
    const uts = Number(base.nilai_uts || 0)
    const uas = Number(base.nilai_uas || 0)
    const finalScore = Number((tugas * 0.3 + uts * 0.35 + uas * 0.35).toFixed(2))
    const { letter, weight } = convertScoreToLetter(finalScore)
    setGrades((current) => ({
      ...current,
      [detailId]: {
        ...base,
        nilai_akhir: String(finalScore),
        nilai_huruf: letter,
        bobot_mutu: weight,
      },
    }))
  }

  return (
    <div className="lecturer-grade-section">
      <div className="panel-heading">
        <div><h3>Nilai mahasiswa</h3><p>Nilai akhir, huruf, dan bobot mutu diisi mengikuti pedoman program studi.</p></div>
      </div>
      {classItem.students.length === 0 ? <p className="staff-muted">Belum ada KRS yang disetujui untuk kelas ini.</p> : (
        <div className="lecturer-grade-list">
          {classItem.students.map((student) => {
            const form = grades[student.id_krs_detail] ?? gradeForm(student.grade)
            const locked = Boolean(student.grade?.is_terkunci)
            return (
              <details className="lecturer-grade-row" key={student.id_krs_detail}>
                <summary>
                  <span><strong>{student.nama_lengkap}</strong><small>{student.nim}</small></span>
                  <span className={locked ? 'status-pill status-disetujui' : 'status-pill'}>
                    {locked ? `Terkunci · ${student.grade.nilai_huruf}` : student.grade ? `Draft · ${student.grade.nilai_huruf}` : 'Belum ada nilai'}
                  </span>
                </summary>
                <div className="lecturer-grade-fields">
                  {[
                    ['nilai_tugas', 'Tugas'],
                    ['nilai_uts', 'UTS'],
                    ['nilai_uas', 'UAS'],
                    ['nilai_akhir', 'Nilai akhir'],
                    ['bobot_mutu', 'Bobot mutu'],
                  ].map(([key, label]) => (
                    <label key={key}>
                      {label}
                      <input
                        className="form-control"
                        type="number"
                        min="0"
                        max={key === 'bobot_mutu' ? '4' : '100'}
                        step="0.01"
                        required
                        disabled={locked}
                        value={form[key]}
                        onChange={(event) => updateGrade(student.id_krs_detail, key, event.target.value, student.grade)}
                      />
                    </label>
                  ))}
                  <label>
                    Nilai huruf
                    <input
                      className="form-control"
                      maxLength="2"
                      required
                      disabled={locked}
                      value={form.nilai_huruf}
                      onChange={(event) => updateGrade(student.id_krs_detail, 'nilai_huruf', event.target.value, student.grade)}
                      placeholder="A, B+"
                    />
                  </label>
                </div>
                <label className="lecturer-lock-option">
                  <input type="checkbox" checked={form.is_terkunci} disabled={locked} onChange={(event) => updateGrade(student.id_krs_detail, 'is_terkunci', event.target.checked, student.grade)} />
                  Kunci nilai setelah disimpan
                </label>
                <div className="lecturer-row-actions gap-2">
                  {!locked && (
                    <button className="btn btn-outline-secondary btn-sm" type="button" disabled={busy !== ''} onClick={() => autoCalculate(student.id_krs_detail, student.grade)}>
                      Hitung otomatis
                    </button>
                  )}
                  <button className="btn btn-primary btn-sm" type="button" disabled={locked || busy !== ''} onClick={() => saveGrade(student)}>
                    {busy === `grade-${student.id_krs_detail}` ? 'Menyimpan…' : locked ? 'Nilai terkunci' : 'Simpan nilai'}
                  </button>
                </div>
              </details>
            )
          })}
        </div>
      )}
    </div>
  )
}
