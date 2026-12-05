import { useEffect, useState } from 'react'
import { api, readQueryParam, syncQueryParam } from '../lib/api.js'
import LecturerTeaching from './LecturerTeaching.jsx'
import LecturerThesis from './LecturerThesis.jsx'
import LecturerKrsRequests from './LecturerKrsRequests.jsx'
import LecturerAdvising from './LecturerAdvising.jsx'
import LecturerAttendanceCorrections from './LecturerAttendanceCorrections.jsx'
import StaffDashboardShell from '../components/StaffDashboardShell.jsx'
import ProfilePage from '../components/ProfilePage.jsx'

const sections = [
  { id: 'krs', title: 'Persetujuan KRS', icon: 'bi-journal-check' },
  { id: 'advising', title: 'Perwalian', icon: 'bi-people' },
  { id: 'classes', title: 'Perkuliahan', icon: 'bi-easel' },
  { id: 'attendance', title: 'Presensi', icon: 'bi-calendar2-check' },
  { id: 'grades', title: 'Nilai', icon: 'bi-bar-chart' },
  { id: 'thesis', title: 'Bimbingan TA', icon: 'bi-mortarboard' },
  { id: 'profile', title: 'Profil & Akun', icon: 'bi-person-circle' },
]

const lecturerSectionIds = sections.map((item) => item.id)

const sectionDescriptions = {
  krs: 'Tinjau pilihan kelas serta perubahan KRS mahasiswa bimbingan sebelum menyetujuinya.',
  advising: 'Pantau ringkasan akademik mahasiswa perwalian dan catat tindak lanjut konsultasi.',
  classes: 'Lihat kelas yang Anda ampu dan pilih tindakan yang diperlukan.',
  attendance: 'Catat pertemuan dan kelola kehadiran mahasiswa per kelas.',
  grades: 'Masukkan nilai untuk mahasiswa yang KRS-nya telah disetujui.',
  thesis: 'Lihat mahasiswa bimbingan, perbarui status, nilai sidang, dan catatan konsultasi TA.',
  profile: 'Perbarui kontak dan kata sandi akun dosen Anda.',
}

export default function LecturerDashboard({ user, onLogout }) {
  const [section, setSection] = useState(() => readQueryParam('section', lecturerSectionIds, 'krs'))
  const [sectionHistory, setSectionHistory] = useState([])
  const [requests, setRequests] = useState([])
  const [kprsRequests, setKprsRequests] = useState([])
  const [classes, setClasses] = useState([])
  const [projects, setProjects] = useState([])
  const [advisees, setAdvisees] = useState([])
  const [attendanceCorrections, setAttendanceCorrections] = useState([])
  const [comments, setComments] = useState({})
  const [loading, setLoading] = useState(true)
  const [workflowLoading, setWorkflowLoading] = useState(() => !['krs', 'profile'].includes(readQueryParam('section', lecturerSectionIds, 'krs')))
  const [busyId, setBusyId] = useState(null)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')
  const [logoutError, setLogoutError] = useState('')

  function navigate(nextSection, { pushHistory = true } = {}) {
    if (nextSection !== section && pushHistory) {
      setSectionHistory((history) => [...history.slice(-9), section])
    }
    setSection(nextSection)
    setWorkflowLoading(!['krs', 'profile'].includes(nextSection))
    setError('')
    setMessage('')
    syncQueryParam('section', nextSection)
  }

  function navigateBack() {
    if (sectionHistory.length > 0) {
      const previous = sectionHistory[sectionHistory.length - 1]
      setSectionHistory((history) => history.slice(0, -1))
      navigate(previous, { pushHistory: false })
      return
    }
    if (section === 'attendance' || section === 'grades') {
      navigate('classes', { pushHistory: false })
      return
    }
    navigate('krs', { pushHistory: false })
  }

  useEffect(() => {
    function handlePopState() {
      const target = readQueryParam('section', lecturerSectionIds, 'krs')
      setSection(target)
      setWorkflowLoading(!['krs', 'profile'].includes(target))
      setError('')
      setMessage('')
    }

    window.addEventListener('popstate', handlePopState)
    return () => window.removeEventListener('popstate', handlePopState)
  }, [])

  useEffect(() => {
    let active = true
    Promise.all([api('/krs/review'), api('/dosen/kprs')])
      .then(([krsResponse, kprsResponse]) => {
        if (!active) return
        setRequests(krsResponse.requests ?? [])
        setKprsRequests(kprsResponse.requests ?? [])
      })
      .catch((reason) => {
        if (active) setError(reason instanceof Error ? reason.message : 'Pengajuan KRS gagal dimuat.')
      })
      .finally(() => {
        if (active) setLoading(false)
      })

    return () => { active = false }
  }, [])

  useEffect(() => {
    if (section === 'krs' || section === 'profile') return undefined

    let active = true
    const isThesis = section === 'thesis'
    const isAdvising = section === 'advising'
    const loadData = section === 'attendance'
      ? Promise.all([api('/dosen/classes'), api('/dosen/attendance-corrections')])
      : api(isThesis ? '/dosen/thesis' : isAdvising ? '/dosen/perwalian' : '/dosen/classes')
    loadData
      .then((response) => {
        if (!active) return
        if (section === 'attendance') {
          setClasses(response[0].classes)
          setAttendanceCorrections(response[1].corrections ?? [])
        } else if (isThesis) setProjects(response.projects)
        else if (isAdvising) setAdvisees(response.students ?? [])
        else setClasses(response.classes)
      })
      .catch((reason) => {
        if (active) setError(reason instanceof Error ? reason.message : 'Data dosen gagal dimuat.')
      })
      .finally(() => {
        if (active) setWorkflowLoading(false)
      })

    return () => { active = false }
  }, [section])

  async function refreshWorkflow() {
    const isThesis = section === 'thesis'
    const isAdvising = section === 'advising'
    if (section === 'attendance') {
      const [classResponse, correctionResponse] = await Promise.all([
        api('/dosen/classes'),
        api('/dosen/attendance-corrections'),
      ])
      setClasses(classResponse.classes)
      setAttendanceCorrections(correctionResponse.corrections ?? [])
      return
    }

    const response = await api(isThesis ? '/dosen/thesis' : isAdvising ? '/dosen/perwalian' : '/dosen/classes')
    if (isThesis) setProjects(response.projects)
    else if (isAdvising) setAdvisees(response.students ?? [])
    else setClasses(response.classes)
  }

  async function reviewAttendanceCorrection(correction, decision, comment) {
    setBusyId(correction.id_koreksi_presensi)
    setError('')
    setMessage('')

    try {
      const response = await api(`/dosen/attendance-corrections/${correction.id_koreksi_presensi}/review`, undefined, {
        method: 'POST',
        body: JSON.stringify({ decision, comment: comment || null }),
      })
      await refreshWorkflow()
      setMessage(response.message)
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Koreksi presensi gagal diproses.')
    } finally {
      setBusyId(null)
    }
  }

  async function review(request, decision) {
    setBusyId(request.id_krs)
    setError('')
    setMessage('')

    try {
      const response = await api(`/krs/${request.id_krs}/review`, undefined, {
        method: 'POST',
        body: JSON.stringify({
          decision,
          comment: comments[request.id_krs] || null,
        }),
      })
      setRequests((current) => current.filter((item) => item.id_krs !== request.id_krs))
      setMessage(response.message)
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Pengajuan KRS gagal diproses.')
    } finally {
      setBusyId(null)
    }
  }

  async function reviewKprs(change, decision) {
    setBusyId(`kprs-${change.id_kprs}`)
    setError('')
    setMessage('')

    try {
      const response = await api(`/dosen/kprs/${change.id_kprs}/review`, undefined, {
        method: 'POST',
        body: JSON.stringify({ decision }),
      })
      setKprsRequests((current) => current.filter((item) => item.id_kprs !== change.id_kprs))
      setMessage(response.message)
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Perubahan KRS gagal diproses.')
    } finally {
      setBusyId(null)
    }
  }

  async function logout() {
    setLogoutError('')
    if (await onLogout() === false) setLogoutError('Sesi belum dapat ditutup. Coba lagi.')
  }

  const previousSectionId = sectionHistory[sectionHistory.length - 1]
  const fallbackBackId = section === 'attendance' || section === 'grades' ? 'classes' : 'krs'
  const backTargetId = previousSectionId && previousSectionId !== section ? previousSectionId : fallbackBackId
  const backLabel = `Kembali ke ${sections.find((item) => item.id === backTargetId)?.title ?? 'Persetujuan KRS'}`

  return (
    <StaffDashboardShell
      roleLabel="Portal dosen"
      user={user}
      title={sections.find((item) => item.id === section)?.title}
      subtitle={sectionDescriptions[section]}
      badge={section === 'krs' ? `${requests.length + kprsRequests.length} menunggu` : null}
      navigation={sections}
      activeSection={section}
      onNavigate={navigate}
      onBack={section !== 'krs' ? navigateBack : undefined}
      backLabel={backLabel}
      onLogout={logout}
    >
        {error && <div className="alert alert-warning" role="alert">{error}</div>}
        {message && <div className="alert alert-success" role="status">{message}</div>}
        {logoutError && <div className="alert alert-warning" role="alert">{logoutError}</div>}

        {section === 'krs' && (loading ? (
          <div className="loading-panel"><div className="spinner-border text-primary" role="status" /><span>Memuat pengajuan KRS…</span></div>
        ) : (
          <LecturerKrsRequests
            requests={requests}
            kprsRequests={kprsRequests}
            comments={comments}
            busyId={busyId}
            onComment={(id, value) => setComments((current) => ({ ...current, [id]: value }))}
            onReview={review}
            onReviewKprs={reviewKprs}
          />
        ))}
        {section === 'profile' && <ProfilePage />}
        {section !== 'krs' && section !== 'profile' && (workflowLoading ? (
          <div className="loading-panel"><div className="spinner-border text-primary" role="status" /><span>Memuat data dosen…</span></div>
        ) : ['classes', 'attendance', 'grades'].includes(section) ? (
          <>
            {section === 'attendance' && (
              <LecturerAttendanceCorrections
                corrections={attendanceCorrections}
                busyId={busyId}
                onReview={reviewAttendanceCorrection}
              />
            )}
            <LecturerTeaching mode={section} classes={classes} onRefresh={refreshWorkflow} onNavigate={navigate} />
          </>
        ) : section === 'advising' ? (
          <LecturerAdvising students={advisees} onRefresh={refreshWorkflow} />
        ) : (
          <LecturerThesis projects={projects} onRefresh={refreshWorkflow} />
        ))}
    </StaffDashboardShell>
  )
}
