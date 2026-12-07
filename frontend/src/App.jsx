import { useEffect, useState } from 'react'
import './App.css'
import LoginPage from './components/LoginPage.jsx'
import { api, readQueryParam, syncQueryParam } from './lib/api'
import {
  AttendancePage,
  BillingPage,
  ClassmatesPage,
  CoursesPage,
  EmptyState,
  FinalProjectPage,
  GradesPage,
  LeaveRequestPage,
  OverviewPage,
} from './pages/AcademicPages.jsx'
import CourseRegistrationPage from './pages/CourseRegistrationPage.jsx'
import AdminDashboard from './pages/AdminDashboard.jsx'
import LecturerDashboard from './pages/LecturerDashboard.jsx'
import SupportAssistant from './components/SupportAssistant.jsx'
import NotificationBell from './components/NotificationBell.jsx'
import ProfilePage from './components/ProfilePage.jsx'

const navigation = [
  { id: 'overview', title: 'Ringkasan', icon: 'bi-grid-1x2' },
  { id: 'courses', title: 'Perkuliahan', icon: 'bi-journal-bookmark' },
  { id: 'classmates', title: 'Teman sekelas', icon: 'bi-people' },
  { id: 'course-registration', title: 'Ambil mata kuliah', icon: 'bi-pencil-square' },
  { id: 'grades', title: 'Nilai', icon: 'bi-bar-chart' },
  { id: 'attendance', title: 'Presensi', icon: 'bi-calendar2-check' },
  { id: 'billing', title: 'Keuangan', icon: 'bi-wallet2' },
  { id: 'leave', title: 'Cuti kuliah', icon: 'bi-calendar2-minus' },
  { id: 'final-project', title: 'Tugas akhir', icon: 'bi-mortarboard' },
  { id: 'profile', title: 'Profil & Akun', icon: 'bi-person-circle' },
]

const pageTitles = {
  overview: 'Ringkasan akademik',
  courses: 'Perkuliahan',
  classmates: 'Teman sekelas',
  'course-registration': 'Ambil mata kuliah',
  grades: 'Hasil studi',
  attendance: 'Rekap presensi',
  billing: 'Keuangan',
  leave: 'Cuti kuliah',
  'final-project': 'Tugas akhir',
  profile: 'Profil & Akun',
}

const studentPageIds = navigation.map((item) => item.id)

function App() {
  const [token, setToken] = useState(() => sessionStorage.getItem('siasat_token'))
  const [user, setUser] = useState(null)
  const [dashboard, setDashboard] = useState(null)
  const [pageData, setPageData] = useState({
    payments: [],
    consultations: [],
  })
  const [activePage, setActivePage] = useState(() => readQueryParam('page', studentPageIds, 'overview'))
  const [pageHistory, setPageHistory] = useState([])
  const [visitedPages, setVisitedPages] = useState(() => new Set(['overview', readQueryParam('page', studentPageIds, 'overview')]))
  const [submittedKrs, setSubmittedKrs] = useState(false)
  const [actionMessage, setActionMessage] = useState('')
  const [loading, setLoading] = useState(true)
  const [loadError, setLoadError] = useState('')
  const [menuOpen, setMenuOpen] = useState(false)
  const [currentYear] = useState(() => new Date().getFullYear())

  useEffect(() => {
    if (!token) return

    let active = true
    api('/me', token)
      .then((profile) => {
        if (active) setUser(profile)
      })
      .catch(() => {
        sessionStorage.removeItem('siasat_token')
        setToken(null)
        setUser(null)
        setLoading(false)
      })

    return () => { active = false }
  }, [token])

  async function refreshStudentData() {
    const [summary, payments, consultations] = await Promise.all([
      api('/dashboard'),
      api('/records/pembayaran'),
      api('/records/bimbingan_ta'),
    ])
    setDashboard({ ...summary, payments, consultations })
    setPageData({ payments, consultations })
  }

  useEffect(() => {
    if (!user || user.role !== 'mahasiswa') return

    let active = true
    Promise.all([
      api('/dashboard'),
      api('/records/pembayaran'),
      api('/records/bimbingan_ta'),
    ])
      .then(([summary, payments, consultations]) => {
        if (!active) return
        setDashboard({ ...summary, payments, consultations })
        setPageData({ payments, consultations })
      })
      .catch((reason) => {
        if (active) setLoadError(reason instanceof Error ? reason.message : 'Data akademik gagal dimuat.')
      })
      .finally(() => {
        if (active) setLoading(false)
      })

    return () => { active = false }
  }, [user])

  useEffect(() => {
    if (!user || user.role !== 'mahasiswa') return undefined

    function handlePopState() {
      const target = readQueryParam('page', studentPageIds, 'overview')
      setVisitedPages((visited) => new Set(visited).add(target))
      setActivePage(target)
      setMenuOpen(false)
    }

    window.addEventListener('popstate', handlePopState)
    return () => window.removeEventListener('popstate', handlePopState)
  }, [user])

  async function login(username, password) {
    setLoading(true)
    setLoadError('')
    const response = await api('/login', undefined, {
      method: 'POST',
      body: JSON.stringify({ identifier: username, password }),
    })
    sessionStorage.setItem('siasat_token', response.token)
    setToken(response.token)
    setUser(response.user)
  }

  async function logout() {
    try {
      await api('/logout', '', { method: 'POST' })
    } catch (reason) {
      setLoadError(reason instanceof Error ? reason.message : 'Sesi tidak dapat ditutup.')
      return false
    }

    sessionStorage.removeItem('siasat_token')
    setToken(null)
    setUser(null)
    setDashboard(null)
    setPageData({ payments: [], consultations: [] })
    setActivePage('overview')
    setPageHistory([])
    setVisitedPages(new Set(['overview']))
    setSubmittedKrs(false)
    setActionMessage('')
    return true
  }

  function navigateTo(page, { pushHistory = true } = {}) {
    if (page !== activePage && pushHistory) {
      setPageHistory((history) => [...history.slice(-9), activePage])
    }
    setVisitedPages((visited) => new Set(visited).add(page))
    setActivePage(page)
    setMenuOpen(false)
    syncQueryParam('page', page)
  }

  function navigateBack() {
    if (pageHistory.length > 0) {
      const previous = pageHistory[pageHistory.length - 1]
      setPageHistory((history) => history.slice(0, -1))
      navigateTo(previous, { pushHistory: false })
      return
    }
    navigateTo('overview', { pushHistory: false })
  }

  if (token && !user && loading) {
    return (
      <main className="login-shell">
        <div className="loading-panel">
          <div className="spinner-border text-primary" role="status" />
          <span>Memeriksa sesi portal…</span>
        </div>
      </main>
    )
  }

  if (!token || !user) {
    return (
      <>
        <LoginPage onLogin={login} />
        <SupportAssistant roleLabel="Portal akademik" />
      </>
    )
  }
  if (user.role === 'dosen') return <LecturerDashboard user={user} onLogout={logout} />
  if (user.role === 'admin') return <AdminDashboard user={user} onLogout={logout} />

  const student = dashboard?.student
  const visibleNavigation = navigation.filter((item) => {
    if (item.id === 'course-registration') {
      return dashboard?.eligibility.course_registration.eligible && !submittedKrs
    }

    if (item.id === 'final-project') {
      return dashboard?.eligibility.final_project.eligible
        || dashboard?.eligibility.final_project.has_project
    }

    return true
  })
  const previousPageId = pageHistory[pageHistory.length - 1]
  const backButtonLabel = previousPageId && previousPageId !== activePage
    ? `Kembali ke ${pageTitles[previousPageId] ?? 'sebelumnya'}`
    : 'Kembali ke ringkasan'
  const outstanding = dashboard?.invoice
    ? Math.max(
      dashboard.invoice.nominal_tagihan -
        pageData.payments
          .filter((payment) =>
            payment.id_tagihan === dashboard.invoice?.id_tagihan
              && ['pending', 'valid'].includes(String(payment.status_verifikasi)),
          )
          .reduce((sum, payment) => sum + Number(payment.jumlah_bayar ?? 0), 0),
      0,
    )
    : 0

  return (
    <div className="app-shell">
      {menuOpen && <button className="sidebar-backdrop" aria-label="Tutup menu" onClick={() => setMenuOpen(false)} />}
      <aside className={`sidebar ${menuOpen ? 'sidebar-open' : ''}`}>
        <div className="sidebar-brand">
          <div className="brand-mark">S</div>
          <div>
            <div className="brand-title">SIAKAD</div>
            <div className="brand-caption">Portal akademik</div>
          </div>
          <button className="sidebar-close" aria-label="Tutup menu" onClick={() => setMenuOpen(false)}>
            <i className="bi bi-x-lg" />
          </button>
        </div>

        <div className="nav-section-label">MENU UTAMA</div>
        <nav className="main-navigation">
          {visibleNavigation.map((item) => (
            <button
              key={item.id}
              className={`nav-item ${activePage === item.id ? 'active' : ''}`}
              onClick={() => navigateTo(item.id)}
            >
              <i className={`bi ${item.icon}`} />
              <span>{item.title}</span>
              {item.id === 'billing' && outstanding > 0 && <span className="nav-dot" />}
            </button>
          ))}
        </nav>

        <div className="sidebar-help">
          <div className="help-icon"><i className="bi bi-headset" /></div>
          <strong>Butuh bantuan?</strong>
          <p>Hubungi bagian akademik untuk pertanyaan seputar perkuliahan.</p>
          <a href="mailto:akademik@kampus.ac.id">Hubungi kami <i className="bi bi-arrow-up-right" /></a>
        </div>

        <div className="profile-menu">
          <div className="avatar">{student?.nama_lengkap?.charAt(0) ?? user.username.charAt(0)}</div>
          <div className="profile-copy">
            <strong>{student?.nama_lengkap ?? user.username}</strong>
            <span>{student?.nim ?? user.email}</span>
          </div>
        </div>
        <button className="logout-button" type="button" onClick={logout}>
          <i className="bi bi-box-arrow-right" />
          <span>Keluar</span>
        </button>
      </aside>

      <main className="main-content">
        <header className="topbar">
          <button className="menu-toggle" aria-label="Buka menu" onClick={() => setMenuOpen(true)}>
            <i className="bi bi-list" />
          </button>
          <div className="breadcrumb-line">
            <span>Akademik</span><i className="bi bi-chevron-right" /><strong>{pageTitles[activePage]}</strong>
          </div>
          <div className="topbar-right">
            <div className="semester-chip">
              <span className="status-indicator" />
              {dashboard?.academic_year?.nama_tahun ?? 'Tahun akademik'} · {dashboard?.academic_year?.semester ?? 'Semester'}
            </div>
            <NotificationBell onNavigateTarget={navigateTo} />
            <button
              type="button"
              className="topbar-avatar topbar-avatar-btn"
              title="Profil & Akun"
              aria-label="Buka profil akun"
              onClick={() => navigateTo('profile')}
            >
              {student?.nama_lengkap?.charAt(0) ?? 'M'}
            </button>
          </div>
        </header>

        <nav className="section-quicknav" aria-label="Pindah bagian portal mahasiswa">
          {visibleNavigation.map((item) => (
            <button
              key={item.id}
              type="button"
              className={`quicknav-pill ${activePage === item.id ? 'active' : ''}`}
              onClick={() => navigateTo(item.id)}
            >
              <i className={`bi ${item.icon}`} />
              <span>{item.title}</span>
            </button>
          ))}
        </nav>

        <div className="page-container">
          {loadError && (
            <div className="alert alert-warning d-flex align-items-center justify-content-between" role="alert">
              <span>{loadError}</span>
              <button className="btn btn-sm btn-outline-dark" onClick={() => window.location.reload()}>Muat ulang</button>
            </div>
          )}
          {actionMessage && <div className="alert alert-success" role="status">{actionMessage}</div>}
          {activePage !== 'overview' && (
            <div className="page-nav-bar">
              <button className="dashboard-back" type="button" onClick={navigateBack}>
                <i className="bi bi-arrow-left" /> {backButtonLabel}
              </button>
              {previousPageId && previousPageId !== 'overview' && (
                <button className="dashboard-back" type="button" onClick={() => navigateTo('overview')}>
                  <i className="bi bi-grid-1x2" /> Ringkasan
                </button>
              )}
            </div>
          )}

          {loading && !dashboard ? (
            <div className="loading-panel"><div className="spinner-border text-primary" role="status" /><span>Memuat data akademik…</span></div>
          ) : dashboard ? (
            <>
              {visitedPages.has('overview') && (
                <div hidden={activePage !== 'overview'}>
                  <OverviewPage
                    dashboard={dashboard}
                    outstanding={outstanding}
                    canRegisterCourses={Boolean(dashboard?.eligibility.course_registration.eligible && !submittedKrs)}
                    onNavigate={navigateTo}
                  />
                </div>
              )}
              {visitedPages.has('courses') && (
                <div hidden={activePage !== 'courses'}><CoursesPage dashboard={dashboard} /></div>
              )}
              {visitedPages.has('classmates') && (
                <div hidden={activePage !== 'classmates'}><ClassmatesPage /></div>
              )}
              {visitedPages.has('course-registration') && (
                <div hidden={activePage !== 'course-registration'}>
                  <CourseRegistrationPage
                    onNavigate={navigateTo}
                    onSubmitted={async () => {
                      setSubmittedKrs(true)
                      setActionMessage('Pengajuan KRS berhasil dikirim dan menunggu persetujuan dosen wali.')
                      navigateTo('courses')
                      try {
                        await refreshStudentData()
                      } catch (reason) {
                        setLoadError(reason instanceof Error ? reason.message : 'Data akademik gagal dimuat.')
                      }
                    }}
                  />
                </div>
              )}
              {visitedPages.has('grades') && (
                <div hidden={activePage !== 'grades'}><GradesPage dashboard={dashboard} /></div>
              )}
              {visitedPages.has('attendance') && (
                <div hidden={activePage !== 'attendance'}><AttendancePage dashboard={dashboard} /></div>
              )}
              {visitedPages.has('billing') && (
                <div hidden={activePage !== 'billing'}>
                  <BillingPage dashboard={dashboard} payments={pageData.payments} outstanding={outstanding} />
                </div>
              )}
              {visitedPages.has('leave') && (
                <div hidden={activePage !== 'leave'}>
                  <LeaveRequestPage />
                </div>
              )}
              {visitedPages.has('final-project') && (
                <div hidden={activePage !== 'final-project'}>
                  <FinalProjectPage
                    dashboard={dashboard}
                    consultations={pageData.consultations}
                    eligibility={dashboard.eligibility.final_project}
                    onSubmitted={async (nextMessage) => {
                      setActionMessage(nextMessage)
                      try {
                        await refreshStudentData()
                      } catch (reason) {
                        setLoadError(reason instanceof Error ? reason.message : 'Data akademik gagal dimuat.')
                      }
                    }}
                  />
                </div>
              )}
              {visitedPages.has('profile') && (
                <div hidden={activePage !== 'profile'}>
                  <ProfilePage
                    onUserUpdated={async (updatedUser) => {
                      setUser(updatedUser)
                      try {
                        await refreshStudentData()
                      } catch {
                        // Ignore secondary refresh errors
                      }
                    }}
                  />
                </div>
              )}
            </>
          ) : (
            <EmptyState title="Data belum tersedia" detail="Hubungi administrator akademik untuk bantuan." />
          )}
          <footer className="page-footer">
            <span>© {currentYear} SIAKAD</span>
            <span>Informasi akademik dalam satu portal</span>
          </footer>
        </div>
      </main>
      <SupportAssistant roleLabel="Portal mahasiswa" />
    </div>
  )
}

export default App