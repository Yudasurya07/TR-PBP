import { Fragment, useEffect, useMemo, useState } from 'react'
import { api, currency, readableStatus } from '../lib/api.js'

export function PageHeading({ title, subtitle, badge }) {
  return (
    <div className="page-heading">
      <div>
        <p className="eyebrow">PORTAL MAHASISWA</p>
        <h1>{title}</h1>
        <p className="heading-subtitle">{subtitle}</p>
      </div>
      {badge && <div className="heading-badge"><i className="bi bi-calendar3" />{badge}</div>}
    </div>
  )
}

export function EmptyState({ title, detail }) {
  return (
    <div className="empty-state">
      <div><i className="bi bi-inbox" /></div>
      <strong>{title}</strong>
      <span>{detail}</span>
    </div>
  )
}

function StatCard({ icon, label, value, detail, tone, onClick }) {
  const Tag = onClick ? 'button' : 'article'
  return (
    <Tag
      className={`stat-card ${onClick ? 'stat-card-link' : ''}`}
      {...(onClick ? { type: 'button', onClick } : {})}
    >
      <div className={`stat-icon stat-${tone}`}><i className={`bi ${icon}`} /></div>
      <span className="stat-label">{label}</span>
      <strong className="stat-value">{value}</strong>
      <span className="stat-detail">{detail}</span>
    </Tag>
  )
}

function ScheduleCard({ schedule }) {
  return (
    <section className="panel schedule-panel">
      <div className="panel-heading">
        <div><h2>Jadwal perkuliahan</h2><p>Jadwal kelas semester berjalan.</p></div>
        <div className="schedule-label"><span className="status-indicator" />Semester aktif</div>
      </div>
      {schedule.length ? (
        <div className="schedule-list">
          {schedule.slice(0, 5).map((item) => (
            <div className="schedule-row" key={item.id_kelas}>
              <div className="schedule-time"><strong>{item.jam_mulai}</strong><span>{item.jam_selesai}</span></div>
              <div className="schedule-track"><i /></div>
              <div className="schedule-course">
                <strong>{item.nama_matkul}</strong>
                <span>{item.hari} · Kelas {item.nama_kelas} · {item.ruangan || 'Ruangan belum ditentukan'}</span>
              </div>
              <span className="schedule-sks">{item.sks} SKS</span>
            </div>
          ))}
        </div>
      ) : <EmptyState title="Jadwal belum tersedia" detail="Jadwal akan muncul setelah KRS disetujui." />}
    </section>
  )
}

export function OverviewPage({ dashboard, outstanding, pageDataStatus, canRegisterCourses, onNavigate }) {
  const student = dashboard.student
  const [hour] = useState(() => new Date().getHours())
  const greeting = hour < 11 ? 'Selamat pagi' : hour < 15 ? 'Selamat siang' : hour < 18 ? 'Selamat sore' : 'Selamat malam'
  const days = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab']

  return (
    <section>
      <PageHeading title={`${greeting}, ${student.nama_lengkap.split(' ')[0]}`} subtitle="Berikut ringkasan aktivitas akademik Anda." />
      <div className="welcome-strip">
        <div className="welcome-copy">
          <span className="welcome-label"><i className="bi bi-mortarboard" /> INFORMASI MAHASISWA</span>
          <h2>{student.nama_lengkap}</h2>
          <p>{student.nim} · {dashboard.program_study?.jenjang} {dashboard.program_study?.nama_prodi} · Angkatan {student.angkatan}</p>
        </div>
        <div className="semester-summary">
          <span>Semester berjalan</span>
          <strong>{dashboard.academic_year?.semester || '—'} {dashboard.academic_year?.nama_tahun || ''}</strong>
          <span className={`status-pill status-${dashboard.krs?.status_persetujuan || 'pending'}`}>
            {readableStatus(dashboard.krs?.status_persetujuan || 'Belum ada KRS')}
          </span>
        </div>
      </div>

      <section className="panel my-3" aria-labelledby="student-adviser-heading">
        <div className="panel-heading">
          <div>
            <h2 id="student-adviser-heading">Dosen wali dan perwalian</h2>
            <p>Identitas dosen wali dan tindak lanjut konsultasi terakhir.</p>
          </div>
        </div>
        {dashboard.academic_advisor ? (
          <div className="row g-3">
            <div className="col-md-4">
              <strong>{dashboard.academic_advisor.nama_lengkap}</strong>
              <div>NIDN {dashboard.academic_advisor.nidn || '—'}</div>
              {dashboard.academic_advisor.no_hp && <small>{dashboard.academic_advisor.no_hp}</small>}
            </div>
            <div className="col-md-4">
              <strong>Status tindak lanjut</strong>
              <div>
                {dashboard.advising
                  ? readableStatus(dashboard.advising.status_tindak_lanjut)
                  : 'Belum ada catatan perwalian'}
              </div>
              {dashboard.advising?.tanggal && <small>{dashboard.advising.tanggal}</small>}
            </div>
            <div className="col-md-4">
              <strong>{dashboard.advising?.topik || 'Catatan terbaru'}</strong>
              <div>{dashboard.advising?.catatan || 'Belum ada catatan dari dosen wali.'}</div>
            </div>
          </div>
        ) : (
          <p className="mb-0">Dosen wali belum ditetapkan. Hubungi administrator akademik.</p>
        )}
      </section>

      <div className="stats-grid">
        <StatCard icon="bi-journal-bookmark" label="Mata kuliah" value={String(dashboard.stats.course_count)} detail={`${dashboard.stats.total_sks} SKS semester ini`} tone="blue" onClick={() => onNavigate('courses')} />
        <StatCard icon="bi-award" label="Indeks prestasi" value={dashboard.stats.gpa?.toFixed(2) || '—'} detail="Berdasarkan nilai yang tersedia" tone="green" onClick={() => onNavigate('grades')} />
        <StatCard icon="bi-calendar2-check" label="Kehadiran" value={`${dashboard.stats.attendance_rate}%`} detail={`${dashboard.attendance.length} pertemuan tercatat`} tone="amber" onClick={() => onNavigate('attendance')} />
        <StatCard
          icon="bi-wallet2"
          label="Tagihan tersisa"
          value={outstanding === null ? (pageDataStatus === 'error' ? 'Gagal dimuat' : 'Memuat…') : currency(outstanding)}
          detail={dashboard.invoice?.no_invoice || 'Tidak ada tagihan'}
          tone="rose"
          onClick={() => onNavigate('billing')}
        />
      </div>

      <div className="content-grid">
        <ScheduleCard schedule={dashboard.schedule} />
        <aside className="panel attention-panel">
          <div className="panel-heading">
            <div><h2>Perlu diperhatikan</h2><p>Informasi yang mungkin perlu tindak lanjut.</p></div>
            <i className="bi bi-three-dots" />
          </div>
          {canRegisterCourses && (
            <button className="attention-item" type="button" onClick={() => onNavigate('course-registration')}>
              <div className="attention-icon attention-green"><i className="bi bi-pencil-square" /></div>
              <div className="attention-copy">
                <strong>Pengisian KRS dibuka</strong>
                <span>Pilih kelas untuk semester berjalan</span>
              </div>
              <i className="bi bi-chevron-right attention-arrow" />
            </button>
          )}
          <button className="attention-item" type="button" onClick={() => onNavigate('billing')}>
            <div className="attention-icon attention-amber"><i className="bi bi-receipt" /></div>
            <div className="attention-copy">
              <strong>{outstanding === null ? 'Tagihan kuliah' : outstanding > 0 ? 'Sisa tagihan kuliah' : 'Tagihan kuliah'}</strong>
              <span>
                {outstanding === null
                  ? pageDataStatus === 'error' ? 'Riwayat pembayaran gagal dimuat' : 'Memuat riwayat pembayaran…'
                  : outstanding > 0 ? currency(outstanding) : 'Tidak ada tagihan tertunda'}
              </span>
            </div>
            <i className="bi bi-chevron-right attention-arrow" />
          </button>
          {(dashboard.final_project || dashboard.eligibility.final_project.eligible) && (
            <button className="attention-item" type="button" onClick={() => onNavigate('final-project')}>
              <div className="attention-icon attention-blue"><i className="bi bi-journal-text" /></div>
              <div className="attention-copy">
                <strong>Bimbingan tugas akhir</strong>
                <span>{dashboard.final_project ? readableStatus(dashboard.final_project.status_ta) : 'Syarat pengajuan terpenuhi'}</span>
              </div>
              <i className="bi bi-chevron-right attention-arrow" />
            </button>
          )}
          <button className="attention-item" type="button" onClick={() => onNavigate('leave')}>
            <div className="attention-icon attention-blue"><i className="bi bi-calendar2-minus" /></div>
            <div className="attention-copy">
              <strong>Pengajuan cuti kuliah</strong>
              <span>Ajukan cuti atau pantau status persetujuan</span>
            </div>
            <i className="bi bi-chevron-right attention-arrow" />
          </button>
          <button className="text-link" type="button" onClick={() => onNavigate('grades')}>Lihat hasil studi <i className="bi bi-arrow-right" /></button>
        </aside>
      </div>

      <div className="content-grid lower-grid">
        <section className="panel">
          <div className="panel-heading">
            <div><h2>Aktivitas minggu ini</h2><p>Jadwal kelas untuk semester berjalan.</p></div>
            <button className="subtle-button" onClick={() => onNavigate('courses')}>Lihat jadwal <i className="bi bi-arrow-up-right" /></button>
          </div>
          <div className="week-activity">
            {days.map((day) => {
              const todayClasses = dashboard.schedule.filter((item) => item.hari.startsWith(day))
              return (
                <div className={`activity-day ${todayClasses.length ? 'has-activity' : ''}`} key={day}>
                  <span>{day}</span>
                  <div className="activity-dots">{todayClasses.slice(0, 3).map((item) => <i key={item.id_kelas} />)}</div>
                </div>
              )
            })}
          </div>
          <div className="activity-legend"><span><i /> Jadwal perkuliahan</span><span>Senin – Sabtu</span></div>
        </section>

        <section className="panel grade-summary-panel">
          <div className="panel-heading">
            <div><h2>Hasil studi terbaru</h2><p>Nilai mata kuliah yang sudah diterbitkan.</p></div>
            <button className="icon-button" aria-label="Lihat nilai" onClick={() => onNavigate('grades')}><i className="bi bi-arrow-up-right" /></button>
          </div>
          {dashboard.grades.length ? (
            <div className="grade-summary-list">
              {dashboard.grades.slice(0, 3).map((grade, index) => {
                const course = dashboard.courses.find((item) => item.id_krs_detail === grade.id_krs_detail)
                return (
                  <div className="grade-summary-row" key={grade.id_nilai || index}>
                    <div className="grade-subject-icon"><i className="bi bi-journal-text" /></div>
                    <div className="grade-summary-name"><strong>{course?.nama_matkul || `Mata kuliah ${index + 1}`}</strong><span>Nilai akhir</span></div>
                    <span className="grade-letter">{grade.nilai_huruf || '—'}</span>
                  </div>
                )
              })}
            </div>
          ) : <EmptyState title="Nilai belum tersedia" detail="Nilai akan tampil setelah diterbitkan." />}
        </section>
      </div>
    </section>
  )
}

export function CoursesPage({ dashboard }) {
  const [search, setSearch] = useState('')
  const [kprsData, setKprsData] = useState(null)
  const [kprsType, setKprsType] = useState('tambah')
  const [kprsClassId, setKprsClassId] = useState('')
  const [kprsReason, setKprsReason] = useState('')
  const [kprsBusy, setKprsBusy] = useState(false)
  const [kprsError, setKprsError] = useState('')
  const [kprsMessage, setKprsMessage] = useState('')

  const courses = useMemo(() => {
    const query = search.trim().toLowerCase()
    return dashboard.courses.filter((course) =>
      `${course.nama_matkul} ${course.kode_matkul}`.toLowerCase().includes(query),
    )
  }, [dashboard.courses, search])

  useEffect(() => {
    let active = true
    api('/kprs')
      .then((response) => {
        if (active) setKprsData(response)
      })
      .catch(() => {})

    return () => { active = false }
  }, [])

  async function submitKprs(event) {
    event.preventDefault()
    setKprsBusy(true)
    setKprsError('')
    setKprsMessage('')

    try {
      const response = await api('/kprs', undefined, {
        method: 'POST',
        body: JSON.stringify({
          id_kelas: Number(kprsClassId),
          jenis_perubahan: kprsType,
          alasan: kprsReason,
        }),
      })
      setKprsMessage(response.message)
      setKprsClassId('')
      setKprsReason('')
      const updated = await api('/kprs')
      setKprsData(updated)
    } catch (reason) {
      setKprsError(reason instanceof Error ? reason.message : 'Pengajuan perubahan KRS gagal dikirim.')
    } finally {
      setKprsBusy(false)
    }
  }

  const kprsClassOptions = kprsType === 'drop'
    ? (kprsData?.current_classes ?? [])
    : (kprsData?.addable_classes ?? [])

  return (
    <section>
      <PageHeading
        title="Perkuliahan"
        subtitle="Mata kuliah dan jadwal kuliah semester berjalan."
        badge={dashboard.academic_year ? `${dashboard.academic_year.nama_tahun} · ${dashboard.academic_year.semester}` : undefined}
      />
      <div className="section-toolbar">
        <div className="search-field">
          <i className="bi bi-search" />
          <input value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Cari mata kuliah" aria-label="Cari mata kuliah" />
        </div>
        <div className="toolbar-actions">
          <span className="result-count">{courses.length} mata kuliah · {dashboard.stats.total_sks} SKS</span>
          {dashboard.krs && (
            <a className="btn btn-outline-success btn-sm" href={`/dokumen/krs/${dashboard.krs.id_krs}/pdf`}>
              <i className="bi bi-download me-1" /> Unduh KRS (PDF)
            </a>
          )}
        </div>
      </div>
      <div className="course-grid">
        {courses.map((course) => (
          <article className="course-card" key={course.id_matkul}>
            <div className="course-icon"><i className="bi bi-journal-text" /></div>
            <div className="course-code">{course.kode_matkul} <span>{course.sks} SKS</span></div>
            <h3>{course.nama_matkul}</h3>
            <div className="course-time"><i className="bi bi-clock" /> {course.hari}, {course.jam_mulai} · Kelas {course.nama_kelas}</div>
          </article>
        ))}
        {courses.length === 0 && <EmptyState title="Mata kuliah tidak ditemukan" detail="Coba gunakan kata kunci yang berbeda." />}
      </div>
      <ScheduleCard schedule={dashboard.schedule} />

      {kprsData && (
        <section className="panel table-panel mt-3">
          <div className="panel-heading">
            <div>
              <h2>Perubahan KRS (KPRS)</h2>
              <p>Ajukan tambah atau drop kelas setelah KRS disetujui dosen wali.</p>
            </div>
          </div>
          {kprsError && <div className="alert alert-warning" role="alert">{kprsError}</div>}
          {kprsMessage && <div className="alert alert-success" role="status">{kprsMessage}</div>}

          {kprsData.can_request ? (
            <form className="staff-form-grid kprs-form" onSubmit={submitKprs}>
              <label>
                Jenis perubahan
                <select
                  className="form-select"
                  value={kprsType}
                  onChange={(event) => {
                    setKprsType(event.target.value)
                    setKprsClassId('')
                  }}
                >
                  <option value="tambah">Tambah kelas</option>
                  <option value="drop">Drop kelas</option>
                </select>
              </label>
              <label>
                Pilih kelas
                <select className="form-select" required value={kprsClassId} onChange={(event) => setKprsClassId(event.target.value)}>
                  <option value="">Pilih kelas</option>
                  {kprsClassOptions.map((item) => (
                    <option key={item.id_kelas} value={item.id_kelas}>
                      {item.kode_matkul} · {item.nama_matkul} ({item.nama_kelas} · {item.hari} {item.jam_mulai})
                    </option>
                  ))}
                </select>
              </label>
              <label>
                Alasan perubahan
                <input
                  className="form-control"
                  minLength="5"
                  maxLength="500"
                  required
                  value={kprsReason}
                  onChange={(event) => setKprsReason(event.target.value)}
                  placeholder="Contoh: Menyesuaikan jadwal atau beban SKS"
                />
              </label>
              <button className="btn btn-primary" type="submit" disabled={kprsBusy || !kprsClassId}>
                {kprsBusy ? 'Mengirim…' : 'Ajukan KPRS'}
              </button>
            </form>
          ) : (
            <p className="staff-muted mb-3">
              Perubahan KRS hanya tersedia saat status mahasiswa aktif dan KRS semester berjalan sudah disetujui.
            </p>
          )}

          {kprsData.changes?.length > 0 && (
            <div className="table-responsive mt-3">
              <table className="table academic-table align-middle mb-0">
                <thead><tr><th>MATA KULIAH</th><th>JENIS</th><th>ALASAN</th><th>TANGGAL</th><th>STATUS</th></tr></thead>
                <tbody>
                  {kprsData.changes.map((item) => (
                    <tr key={item.id_kprs}>
                      <td><strong>{item.nama_matkul || 'Kelas'}</strong><span>{item.kode_matkul || '—'} · Kelas {item.nama_kelas || '—'}</span></td>
                      <td>{readableStatus(item.jenis_perubahan)}</td>
                      <td>{item.alasan}</td>
                      <td>{item.tgl_pengajuan || '—'}</td>
                      <td><span className={`status-pill status-${String(item.status_persetujuan).toLowerCase()}`}>{readableStatus(item.status_persetujuan)}</span></td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </section>
      )}
    </section>
  )
}

export function ClassmatesPage() {
  const [classes, setClasses] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  useEffect(() => {
    let active = true
    api('/classmates')
      .then((response) => {
        if (active) setClasses(response.classes ?? [])
      })
      .catch((reason) => {
        if (active) setError(reason instanceof Error ? reason.message : 'Daftar teman sekelas gagal dimuat.')
      })
      .finally(() => {
        if (active) setLoading(false)
      })

    return () => { active = false }
  }, [])

  return (
    <section>
      <PageHeading title="Teman sekelas" subtitle="Lihat peserta yang terdaftar pada kelas yang sama dengan Anda." />
      {error && <div className="alert alert-warning" role="alert">{error}</div>}
      {loading ? (
        <div className="loading-panel"><div className="spinner-border text-primary" role="status" /><span>Memuat daftar teman sekelas…</span></div>
      ) : classes.length ? (
        <div className="classmates-grid">
          {classes.map((classroom) => (
            <section className="panel classmates-card" key={classroom.id_kelas}>
              <div className="panel-heading">
                <div>
                  <h2>{classroom.nama_matkul}</h2>
                  <p>{classroom.kode_matkul} · Kelas {classroom.nama_kelas} · {classroom.hari}, {classroom.jam_mulai}–{classroom.jam_selesai}</p>
                </div>
                <span className="status-pill">{classroom.participants_count} peserta</span>
              </div>
              <ul className="classmates-list list-unstyled mb-0">
                {classroom.participants.map((participant) => (
                  <li key={participant.nim}>
                    <span className="classmates-avatar">{participant.nama_lengkap.charAt(0)}</span>
                    <span className="classmates-identity">
                      <strong>{participant.nama_lengkap}</strong>
                      <small>{participant.nim}</small>
                    </span>
                    {participant.is_me && <span className="classmates-self">Anda</span>}
                  </li>
                ))}
              </ul>
            </section>
          ))}
        </div>
      ) : (
        <EmptyState title="Belum ada kelas disetujui" detail="Daftar peserta akan muncul setelah KRS semester aktif disetujui." />
      )}
    </section>
  )
}

export function GradesPage({ dashboard }) {
  const [tab, setTab] = useState('current')
  const [transcript, setTranscript] = useState(null)
  const [selectedKrsId, setSelectedKrsId] = useState('')
  const courseFor = (grade) => dashboard.courses.find((course) => course.id_krs_detail === grade.id_krs_detail)

  useEffect(() => {
    if (tab !== 'transcript' || transcript !== null) return undefined

    let active = true
    api('/transcript')
      .then((response) => {
        if (!active) return
        setTranscript(response)
        if (response.semesters?.length) {
          setSelectedKrsId(String(response.semesters[0].id_krs))
        }
      })
      .catch(() => {
        if (active) setTranscript({ semesters: [], cumulative: { total_sks: 0, graded_sks: 0, ipk: null } })
      })

    return () => { active = false }
  }, [tab, transcript])

  const loadingTranscript = tab === 'transcript' && transcript === null

  const activeSemester = transcript?.semesters?.find((item) => String(item.id_krs) === String(selectedKrsId))
    ?? transcript?.semesters?.[0]

  return (
    <section>
      <PageHeading title="Hasil studi" subtitle="Nilai per semester, transkrip kumulatif, dan unduh KHS PDF." badge={dashboard.academic_year ? `${dashboard.academic_year.nama_tahun} · ${dashboard.academic_year.semester}` : undefined} />
      <nav className="staff-tabs" aria-label="Tampilan hasil studi">
        <button type="button" className={`staff-tab ${tab === 'current' ? 'active' : ''}`} onClick={() => setTab('current')}>
          Semester ini (KHS)
        </button>
        <button type="button" className={`staff-tab ${tab === 'transcript' ? 'active' : ''}`} onClick={() => setTab('transcript')}>
          Semua semester &amp; Transkrip
        </button>
        {dashboard.krs && (
          <a className="staff-tab staff-tab-link" href={`/dokumen/khs/${dashboard.krs.id_krs}/pdf`}>
            <i className="bi bi-download" /> Unduh KHS PDF
          </a>
        )}
      </nav>

      {tab === 'current' ? (
        <>
          <div className="stats-grid compact-stats">
            <StatCard icon="bi-award" label="Indeks prestasi" value={dashboard.stats.gpa?.toFixed(2) || '—'} detail="Nilai yang sudah diterbitkan" tone="green" />
            <StatCard icon="bi-journal-check" label="Nilai terbit" value={String(dashboard.grades.length)} detail={`Dari ${dashboard.stats.course_count} mata kuliah`} tone="blue" />
            <StatCard icon="bi-book" label="Total SKS" value={String(dashboard.stats.total_sks)} detail="Semester berjalan" tone="amber" />
            <StatCard icon="bi-check2-circle" label="Status KRS" value={readableStatus(dashboard.krs?.status_persetujuan)} detail="Persetujuan dosen wali" tone="rose" />
          </div>
          <div className="panel table-panel">
            <div className="panel-heading"><div><h2>Daftar nilai</h2><p>Komponen nilai mata kuliah semester ini.</p></div></div>
            {dashboard.grades.length ? (
              <div className="table-responsive">
                <table className="table academic-table align-middle mb-0">
                  <thead><tr><th>MATA KULIAH</th><th>TUGAS</th><th>UTS</th><th>UAS</th><th>NILAI AKHIR</th><th>HURUF</th></tr></thead>
                  <tbody>{dashboard.grades.map((grade, index) => {
                    const course = courseFor(grade)
                    return (
                      <tr key={grade.id_nilai || index}>
                        <td><strong>{course?.nama_matkul || 'Mata kuliah'}</strong><span>{course?.kode_matkul || '—'}</span></td>
                        <td>{grade.nilai_tugas ?? '—'}</td><td>{grade.nilai_uts ?? '—'}</td><td>{grade.nilai_uas ?? '—'}</td>
                        <td><strong>{grade.nilai_akhir ?? '—'}</strong></td>
                        <td><span className="grade-letter">{grade.nilai_huruf || '—'}</span></td>
                      </tr>
                    )
                  })}</tbody>
                </table>
              </div>
            ) : <EmptyState title="Nilai belum tersedia" detail="Nilai mata kuliah akan tampil setelah diterbitkan." />}
          </div>
        </>
      ) : loadingTranscript ? (
        <div className="loading-panel"><div className="spinner-border text-primary" role="status" /><span>Memuat transkrip akademik…</span></div>
      ) : transcript?.semesters?.length ? (
        <>
          <div className="stats-grid compact-stats">
            <StatCard icon="bi-award" label="IPK Kumulatif" value={transcript.cumulative?.ipk?.toFixed(2) || '—'} detail={`${transcript.cumulative?.graded_sks ?? 0} SKS bernilai`} tone="green" />
            <StatCard icon="bi-book" label="Total SKS disetujui" value={String(transcript.cumulative?.total_sks ?? 0)} detail="Lintas semester" tone="blue" />
            <StatCard icon="bi-calendar3" label="Jumlah semester" value={String(transcript.semesters.length)} detail="Riwayat KRS tercatat" tone="amber" />
            <StatCard icon="bi-graph-up" label="IPS terpilih" value={activeSemester?.ips?.toFixed(2) || '—'} detail={activeSemester?.academic_year || '—'} tone="rose" />
          </div>
          <div className="panel table-panel">
            <div className="section-toolbar accounts-toolbar">
              <label className="lecturer-class-select">
                Pilih semester
                <select className="form-select" value={activeSemester?.id_krs ?? ''} onChange={(event) => setSelectedKrsId(event.target.value)}>
                  {transcript.semesters.map((sem) => (
                    <option key={sem.id_krs} value={sem.id_krs}>
                      {sem.academic_year} ({readableStatus(sem.status_persetujuan)})
                    </option>
                  ))}
                </select>
              </label>
              {activeSemester && (
                <a className="btn btn-outline-success btn-sm" href={`/dokumen/khs/${activeSemester.id_krs}/pdf`}>
                  <i className="bi bi-download me-1" /> Unduh KHS semester ini (PDF)
                </a>
              )}
            </div>
            {activeSemester?.items?.length ? (
              <div className="table-responsive">
                <table className="table academic-table align-middle mb-0">
                  <thead><tr><th>MATA KULIAH</th><th>SKS</th><th>TUGAS</th><th>UTS</th><th>UAS</th><th>AKHIR</th><th>HURUF</th></tr></thead>
                  <tbody>
                    {activeSemester.items.map((item) => (
                      <tr key={item.id_krs_detail}>
                        <td><strong>{item.nama_matkul || 'Mata kuliah'}</strong><span>{item.kode_matkul || '—'} · Kelas {item.nama_kelas || '—'}</span></td>
                        <td>{item.sks}</td>
                        <td>{item.nilai_tugas ?? '—'}</td>
                        <td>{item.nilai_uts ?? '—'}</td>
                        <td>{item.nilai_uas ?? '—'}</td>
                        <td><strong>{item.nilai_akhir ?? '—'}</strong></td>
                        <td><span className="grade-letter">{item.nilai_huruf || '—'}</span></td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            ) : <EmptyState title="Belum ada mata kuliah" detail="Semester ini belum memiliki daftar mata kuliah." />}
          </div>
        </>
      ) : <EmptyState title="Transkrip belum tersedia" detail="Belum ada riwayat KRS yang tercatat." />}
    </section>
  )
}

export function AttendancePage({ dashboard }) {
  const [courseFilter, setCourseFilter] = useState('all')
  const [corrections, setCorrections] = useState([])
  const [correctionsLoading, setCorrectionsLoading] = useState(true)
  const [correctionError, setCorrectionError] = useState('')
  const [correctionMessage, setCorrectionMessage] = useState('')
  const [requestingId, setRequestingId] = useState(null)
  const [requestedStatus, setRequestedStatus] = useState('Hadir')
  const [reason, setReason] = useState('')
  const [submitting, setSubmitting] = useState(false)

  useEffect(() => {
    let active = true
    api('/attendance/corrections')
      .then((response) => {
        if (active) setCorrections(response.corrections ?? [])
      })
      .catch((error) => {
        if (active) setCorrectionError(error instanceof Error ? error.message : 'Riwayat koreksi presensi gagal dimuat.')
      })
      .finally(() => {
        if (active) setCorrectionsLoading(false)
      })

    return () => { active = false }
  }, [])

  async function submitCorrection(event, attendance) {
    event.preventDefault()
    setSubmitting(true)
    setCorrectionError('')
    setCorrectionMessage('')
    try {
      const response = await api('/attendance/corrections', undefined, {
        method: 'POST',
        body: JSON.stringify({
          id_presensi: Number(attendance.id_presensi),
          status_diminta: requestedStatus,
          alasan: reason,
        }),
      })
      setCorrections((current) => [response.correction, ...current])
      setCorrectionMessage(response.message)
      setRequestingId(null)
      setReason('')
    } catch (error) {
      setCorrectionError(error instanceof Error ? error.message : 'Pengajuan koreksi presensi gagal dikirim.')
    } finally {
      setSubmitting(false)
    }
  }

  const courseOptions = useMemo(() => {
    const map = new Map()
    dashboard.attendance.forEach((record) => {
      if (record.kode_matkul && !map.has(record.kode_matkul)) {
        map.set(record.kode_matkul, record.nama_matkul || record.kode_matkul)
      }
    })
    return Array.from(map.entries())
  }, [dashboard.attendance])

  const filteredAttendance = useMemo(() => (
    courseFilter === 'all'
      ? dashboard.attendance
      : dashboard.attendance.filter((record) => record.kode_matkul === courseFilter)
  ), [dashboard.attendance, courseFilter])

  const attended = filteredAttendance.filter((record) => record.status_kehadiran === 'Hadir').length
  const rate = filteredAttendance.length ? Math.round((attended / filteredAttendance.length) * 100) : 0
  const eligibleUas = filteredAttendance.length === 0 || rate >= 75

  return (
    <section>
      <PageHeading title="Rekap presensi" subtitle="Pantau kehadiran, materi pertemuan, dan kelayakan UAS per mata kuliah." />
      <div className="attendance-banner">
        <div className="attendance-ring"><strong>{rate}%</strong><span>Hadir</span></div>
        <div className="attendance-copy">
          <h2>{courseFilter === 'all' ? 'Kehadiran semester ini' : `Kehadiran ${courseOptions.find(([code]) => code === courseFilter)?.[1] ?? courseFilter}`}</h2>
          <p>Anda tercatat hadir pada {attended} dari {filteredAttendance.length} pertemuan.</p>
          {filteredAttendance.length > 0 && (
            <span className={`status-pill mt-2 ${eligibleUas ? 'status-hadir' : 'status-alpa'}`}>
              {eligibleUas ? 'Memenuhi syarat kehadiran UAS (>= 75%)' : 'Peringatan: kehadiran di bawah 75%'}
            </span>
          )}
        </div>
        <div className="attendance-total"><strong>{filteredAttendance.length}</strong><span>Total pertemuan</span></div>
      </div>
      <div className="panel table-panel">
        <div className="section-toolbar">
          <div>
            <h2 className="h6 mb-1">Riwayat presensi</h2>
            <p className="staff-muted mb-0">Catatan kehadiran beserta materi pembahasan setiap pertemuan.</p>
          </div>
          {courseOptions.length > 0 && (
            <select className="form-select attendance-course-select" aria-label="Filter mata kuliah presensi" value={courseFilter} onChange={(event) => setCourseFilter(event.target.value)}>
              <option value="all">Semua mata kuliah</option>
              {courseOptions.map(([code, name]) => (
                <option key={code} value={code}>{code} · {name}</option>
              ))}
            </select>
          )}
        </div>
        {correctionError && <div className="alert alert-warning mx-3" role="alert">{correctionError}</div>}
        {correctionMessage && <div className="alert alert-success mx-3" role="status">{correctionMessage}</div>}
        {correctionsLoading && <p className="staff-muted mx-3">Memuat riwayat pengajuan koreksi…</p>}
        {filteredAttendance.length ? (
          <div className="table-responsive">
            <table className="table academic-table align-middle mb-0">
              <thead><tr><th>MATA KULIAH &amp; PERTEMUAN</th><th>MATERI</th><th>TANGGAL</th><th>STATUS</th><th>KETERANGAN</th><th>KOREKSI</th></tr></thead>
              <tbody>{filteredAttendance.map((record, index) => (
                <Fragment key={record.id_presensi || index}>
                  <tr>
                    <td>
                      <strong>{record.nama_matkul || `Pertemuan ${record.pertemuan_ke ?? record.id_pertemuan}`}</strong>
                      <span>
                        {record.kode_matkul ? `${record.kode_matkul} · ` : ''}Pertemuan {record.pertemuan_ke ?? record.id_pertemuan}{record.metode ? ` · ${record.metode}` : ''}
                      </span>
                    </td>
                    <td>{record.materi_pembahasan || '—'}</td>
                    <td>{record.tanggal || '—'}</td>
                    <td><span className={`status-pill status-${String(record.status_kehadiran).toLowerCase()}`}>{readableStatus(record.status_kehadiran)}</span></td>
                    <td>{record.keterangan || '—'}</td>
                    <td>
                      {(() => {
                        const latest = corrections.find((item) => String(item.id_presensi) === String(record.id_presensi))
                        if (latest && latest.status !== 'ditolak') {
                          return (
                            <span>
                              <span className={`status-pill status-${latest.status}`}>{readableStatus(latest.status)}</span>
                              <small className="d-block mt-1">{latest.status_awal} → {latest.status_diminta}</small>
                            </span>
                          )
                        }
                        return (
                          <button
                            type="button"
                            className="btn btn-sm btn-outline-primary"
                            disabled={correctionsLoading}
                            onClick={() => {
                              setRequestingId(requestingId === record.id_presensi ? null : record.id_presensi)
                              setRequestedStatus(record.status_kehadiran === 'Hadir' ? 'Izin' : 'Hadir')
                              setReason('')
                            }}
                          >
                            {latest ? 'Ajukan lagi' : 'Ajukan koreksi'}
                          </button>
                        )
                      })()}
                    </td>
                  </tr>
                  {requestingId === record.id_presensi && (
                    <tr>
                      <td colSpan="6">
                        <form className="staff-form-grid account-create-form py-3" onSubmit={(event) => submitCorrection(event, record)}>
                          <label>
                            Status yang benar
                            <select className="form-select" value={requestedStatus} onChange={(event) => setRequestedStatus(event.target.value)}>
                              {['Hadir', 'Izin', 'Sakit', 'Alpa'].map((status) => <option key={status} value={status}>{readableStatus(status)}</option>)}
                            </select>
                          </label>
                          <label style={{ gridColumn: 'span 2' }}>
                            Alasan koreksi
                            <input className="form-control" required minLength="10" maxLength="500" value={reason} onChange={(event) => setReason(event.target.value)} />
                          </label>
                          <div className="d-flex gap-2 align-items-end">
                            <button className="btn btn-primary" type="submit" disabled={submitting}>
                              {submitting ? 'Mengirim…' : 'Kirim pengajuan'}
                            </button>
                            <button className="btn btn-outline-secondary" type="button" onClick={() => setRequestingId(null)}>Batal</button>
                          </div>
                        </form>
                      </td>
                    </tr>
                  )}
                  {corrections.filter((item) => String(item.id_presensi) === String(record.id_presensi) && item.status === 'ditolak').slice(0, 1).map((item) => (
                    <tr key={`correction-${item.id_koreksi_presensi}`}>
                      <td colSpan="6"><small className="text-danger">Pengajuan sebelumnya ditolak: {item.catatan_review || 'Hubungi dosen untuk informasi lebih lanjut.'}</small></td>
                    </tr>
                  ))}
                </Fragment>
              ))}</tbody>
            </table>
          </div>
        ) : <EmptyState title="Belum ada catatan presensi" detail="Presensi akan tampil setelah pertemuan dimulai." />}
      </div>
    </section>
  )
}

export function BillingPage({ dashboard, payments, outstanding, pageDataStatus }) {
  return (
    <section>
      <PageHeading title="Keuangan" subtitle="Informasi tagihan dan riwayat pembayaran kuliah." />
      <div className="billing-summary">
        <div className="billing-total">
          <span>Sisa tagihan</span>
          <strong>
            {outstanding === null
              ? pageDataStatus === 'error' ? 'Gagal dimuat' : 'Memuat…'
              : currency(outstanding)}
          </strong>
          <span>{dashboard.invoice?.no_invoice || 'Tidak ada invoice aktif'}</span>
          {dashboard.invoice && outstanding > 0 && (
            <a className="payment-action" href="/pembayaran">Lanjutkan pembayaran <i className="bi bi-arrow-up-right" /></a>
          )}
          {dashboard.invoice && (
            <a className="payment-action invoice-action" href={`/pembayaran/${dashboard.invoice.id_tagihan}/nota`}>
              Unduh nota invoice (PDF) <i className="bi bi-download" />
            </a>
          )}
        </div>
        <div className="billing-info">
          <i className="bi bi-info-circle" />
          <p>Untuk konfirmasi pembayaran atau pertanyaan mengenai tagihan, silakan hubungi bagian keuangan kampus.</p>
        </div>
      </div>
      <div className="panel table-panel">
        <div className="panel-heading"><div><h2>Riwayat pembayaran</h2><p>Pembayaran yang tercatat pada akun Anda.</p></div></div>
        {pageDataStatus === 'loading' ? (
          <div className="loading-panel"><div className="spinner-border text-primary" role="status" /><span>Memuat riwayat pembayaran…</span></div>
        ) : pageDataStatus === 'error' ? (
          <div className="alert alert-warning mb-0" role="alert">Riwayat pembayaran gagal dimuat.</div>
        ) : payments.length ? (
          <div className="table-responsive">
            <table className="table academic-table align-middle mb-0">
              <thead><tr><th>TANGGAL</th><th>INVOICE</th><th>METODE</th><th>JUMLAH</th><th>STATUS</th></tr></thead>
              <tbody>{payments.map((payment, index) => (
                <tr key={payment.id_pembayaran || index}>
                  <td>{payment.tgl_bayar || '—'}</td>
                  <td>{dashboard.invoice?.no_invoice || '—'}</td>
                  <td>{payment.metode_bayar || '—'}</td>
                  <td><strong>{currency(Number(payment.jumlah_bayar || 0))}</strong></td>
                  <td><span className={`status-pill status-${String(payment.status_verifikasi).toLowerCase()}`}>{readableStatus(payment.status_verifikasi)}</span></td>
                </tr>
              ))}</tbody>
            </table>
          </div>
        ) : <EmptyState title="Belum ada pembayaran" detail="Riwayat pembayaran akan tampil di sini." />}
      </div>
    </section>
  )
}

export function LeaveRequestPage() {
  const [data, setData] = useState(null)
  const [reasonText, setReasonText] = useState('')
  const [loading, setLoading] = useState(true)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')

  async function loadRequests() {
    const response = await api('/leave-requests')
    setData(response)
  }

  useEffect(() => {
    let active = true
    api('/leave-requests')
      .then((response) => {
        if (active) setData(response)
      })
      .catch((reason) => {
        if (active) setError(reason instanceof Error ? reason.message : 'Data pengajuan cuti gagal dimuat.')
      })
      .finally(() => {
        if (active) setLoading(false)
      })

    return () => { active = false }
  }, [])

  async function submitLeave(event) {
    event.preventDefault()
    setBusy(true)
    setError('')
    setMessage('')

    try {
      const response = await api('/leave-requests', undefined, {
        method: 'POST',
        body: JSON.stringify({ alasan_cuti: reasonText }),
      })
      setReasonText('')
      setMessage(response.message)
      await loadRequests()
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Pengajuan cuti gagal dikirim.')
    } finally {
      setBusy(false)
    }
  }

  return (
    <section>
      <PageHeading
        title="Pengajuan cuti kuliah"
        subtitle="Ajukan cuti akademik resmi dan pantau status persetujuan administrator."
        badge={data?.active_year ? `${data.active_year.nama_tahun} · ${data.active_year.semester}` : undefined}
      />
      {error && <div className="alert alert-warning" role="alert">{error}</div>}
      {message && <div className="alert alert-success" role="status">{message}</div>}

      {loading ? (
        <div className="loading-panel"><div className="spinner-border text-primary" role="status" /><span>Memuat pengajuan cuti…</span></div>
      ) : (
        <>
          <section className="panel table-panel">
            <div className="panel-heading">
              <div>
                <h2>Formulir pengajuan cuti</h2>
                <p>Status mahasiswa saat ini: <strong>{readableStatus(data?.student_status)}</strong></p>
              </div>
            </div>
            {data?.can_submit ? (
              <form className="leave-form" onSubmit={submitLeave}>
                <label className="form-label" htmlFor="alasan-cuti">Alasan pengajuan cuti</label>
                <textarea
                  id="alasan-cuti"
                  className="form-control"
                  rows="3"
                  minLength="10"
                  maxLength="1000"
                  required
                  value={reasonText}
                  onChange={(event) => setReasonText(event.target.value)}
                  placeholder="Jelaskan alasan pengajuan cuti (minimal 10 karakter)…"
                />
                <div className="lecturer-row-actions">
                  <button className="btn btn-primary btn-sm" type="submit" disabled={busy || reasonText.trim().length < 10}>
                    {busy ? 'Mengirim…' : 'Kirim pengajuan cuti'}
                  </button>
                </div>
              </form>
            ) : (
              <div className="alert alert-info mb-0">
                {data?.student_status !== 'aktif'
                  ? 'Pengajuan cuti hanya tersedia untuk mahasiswa berstatus aktif.'
                  : 'Anda sudah memiliki pengajuan cuti yang sedang diproses atau disetujui pada periode aktif ini.'}
              </div>
            )}
          </section>

          <section className="panel table-panel">
            <div className="panel-heading">
              <div><h2>Riwayat pengajuan cuti</h2><p>Daftar pengajuan cuti yang pernah Anda kirim.</p></div>
            </div>
            {data?.requests?.length ? (
              <div className="table-responsive">
                <table className="table academic-table align-middle mb-0">
                  <thead><tr><th>PERIODE</th><th>TANGGAL</th><th>ALASAN</th><th>CATATAN ADMIN</th><th>STATUS</th></tr></thead>
                  <tbody>
                    {data.requests.map((item) => (
                      <tr key={item.id_cuti}>
                        <td><strong>{item.academic_year || '—'}</strong><span>#{item.id_cuti}</span></td>
                        <td>{item.tgl_pengajuan || '—'}</td>
                        <td>{item.alasan_cuti}</td>
                        <td>{item.catatan_approval || '—'}</td>
                        <td><span className={`status-pill status-${String(item.status_persetujuan).toLowerCase()}`}>{readableStatus(item.status_persetujuan)}</span></td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            ) : <EmptyState title="Belum ada pengajuan cuti" detail="Riwayat pengajuan cuti Anda akan tampil di sini." />}
          </section>
        </>
      )}
    </section>
  )
}

export function FinalProjectPage({ dashboard, consultations, eligibility, onSubmitted }) {
  const project = dashboard.final_project
  const defense = dashboard.thesis_defense
  const [lecturers, setLecturers] = useState([])
  const [titleInput, setTitleInput] = useState('')
  const [advisor1, setAdvisor1] = useState('')
  const [advisor2, setAdvisor2] = useState('')
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')

  useEffect(() => {
    if (project || !eligibility.eligible) return undefined

    let active = true
    api('/thesis/options')
      .then((response) => {
        if (active) setLecturers(response.lecturers ?? [])
      })
      .catch((reason) => {
        if (active) setError(reason instanceof Error ? reason.message : 'Daftar dosen pembimbing gagal dimuat.')
      })

    return () => { active = false }
  }, [project, eligibility.eligible])

  async function submitThesis(event) {
    event.preventDefault()
    setBusy(true)
    setError('')

    try {
      const response = await api('/thesis', undefined, {
        method: 'POST',
        body: JSON.stringify({
          judul_ta: titleInput,
          id_dosen_pembimbing_1: Number(advisor1),
          id_dosen_pembimbing_2: advisor2 ? Number(advisor2) : null,
        }),
      })
      setTitleInput('')
      await onSubmitted?.(response.message)
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Pengajuan tugas akhir gagal dikirim.')
    } finally {
      setBusy(false)
    }
  }

  return (
    <section>
      <PageHeading title="Tugas akhir" subtitle="Pantau pengajuan dan catatan bimbingan tugas akhir." />
      {error && <div className="alert alert-warning" role="alert">{error}</div>}
      {project ? (
        <>
          <div className="project-card">
            <div className="project-icon"><i className="bi bi-journal-richtext" /></div>
            <div className="project-content">
              <span className="eyebrow">PROYEK TUGAS AKHIR</span>
              <h2>{project.judul_ta}</h2>
              <p>Pengajuan {project.tgl_pengajuan || '—'}</p>
            </div>
            <span className={`status-pill status-${project.status_ta}`}>{readableStatus(project.status_ta)}</span>
          </div>
          {defense && (
            <div className="panel table-panel">
              <div className="panel-heading">
                <div>
                  <h2>Jadwal sidang &amp; yudisium</h2>
                  <p>Informasi pelaksanaan sidang tugas akhir dan kelulusan.</p>
                </div>
                <span className={`status-pill status-${defense.status_kelulusan || 'pending'}`}>
                  {readableStatus(defense.status_kelulusan || 'terjadwal')}
                </span>
              </div>
              <div className="defense-grid">
                <div><span>Tanggal sidang</span><strong>{defense.tgl_sidang || '—'}</strong></div>
                <div><span>Ruangan</span><strong>{defense.nama_ruangan ? `${defense.nama_ruangan}${defense.gedung ? ` (${defense.gedung})` : ''}` : '—'}</strong></div>
                <div><span>Nilai sidang</span><strong>{defense.nilai_sidang ?? 'Belum dinilai'}</strong></div>
                <div><span>SK Yudisium</span><strong>{defense.no_sk_yudisium ? `${defense.no_sk_yudisium}${defense.tgl_yudisium ? ` · ${defense.tgl_yudisium}` : ''}` : 'Belum terbit'}</strong></div>
              </div>
            </div>
          )}
          <div className="panel table-panel">
            <div className="panel-heading"><div><h2>Riwayat bimbingan</h2><p>Catatan dan tindak lanjut dari dosen pembimbing.</p></div></div>
            {consultations.length ? (
              <div className="consultation-list">
                {consultations.map((item, index) => (
                  <article className="consultation-item" key={item.id_bimbingan || index}>
                    <div className="consultation-marker"><i className="bi bi-chat-left-text" /></div>
                    <div className="consultation-copy">
                      <div><strong>Bimbingan {index + 1}</strong><span>{item.tgl_bimbingan || '—'}</span></div>
                      <p>{item.catatan_revisi || 'Tidak ada catatan.'}</p>
                    </div>
                    <span className={`status-pill status-${String(item.status_acc).toLowerCase()}`}>{readableStatus(item.status_acc)}</span>
                  </article>
                ))}
              </div>
            ) : <EmptyState title="Belum ada catatan bimbingan" detail="Catatan bimbingan akan tercatat setelah konsultasi." />}
          </div>
        </>
      ) : eligibility.eligible ? (
        <div className="panel table-panel">
          <div className="panel-heading">
            <div>
              <h2>Ajukan judul tugas akhir</h2>
              <p>
                Syarat terpenuhi ({eligibility.completed_credits} SKS · IPK {eligibility.gpa?.toFixed(2)}).
                Ajukan judul dan pilih dosen pembimbing Anda.
              </p>
            </div>
          </div>
          <form className="thesis-proposal-form" onSubmit={submitThesis}>
            <label className="form-label" htmlFor="judul-ta">Judul tugas akhir</label>
            <input
              id="judul-ta"
              className="form-control mb-3"
              minLength="10"
              maxLength="255"
              required
              value={titleInput}
              onChange={(event) => setTitleInput(event.target.value)}
              placeholder="Contoh: Sistem Informasi Akademik Berbasis Web…"
            />
            <div className="thesis-advisor-grid">
              <label>
                Pembimbing 1
                <select className="form-select" required value={advisor1} onChange={(event) => setAdvisor1(event.target.value)}>
                  <option value="">Pilih dosen pembimbing 1</option>
                  {lecturers.map((lecturer) => (
                    <option key={lecturer.id_dosen} value={lecturer.id_dosen}>{lecturer.nama_lengkap}</option>
                  ))}
                </select>
              </label>
              <label>
                Pembimbing 2 (opsional)
                <select className="form-select" value={advisor2} onChange={(event) => setAdvisor2(event.target.value)}>
                  <option value="">Tidak ada pembimbing 2</option>
                  {lecturers
                    .filter((lecturer) => String(lecturer.id_dosen) !== String(advisor1))
                    .map((lecturer) => (
                      <option key={lecturer.id_dosen} value={lecturer.id_dosen}>{lecturer.nama_lengkap}</option>
                    ))}
                </select>
              </label>
            </div>
            <div className="lecturer-row-actions">
              <button className="btn btn-primary btn-sm" type="submit" disabled={busy || !advisor1 || titleInput.trim().length < 10}>
                {busy ? 'Mengirim…' : 'Ajukan tugas akhir'}
              </button>
            </div>
          </form>
        </div>
      ) : <EmptyState title="Belum memenuhi syarat tugas akhir" detail={eligibility.message} />}
    </section>
  )
}