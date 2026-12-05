import { useEffect, useState } from 'react'
import { api, readQueryParam, syncQueryParam } from '../lib/api.js'
import StaffDashboardShell from '../components/StaffDashboardShell.jsx'
import AdminAccounts from './AdminAccounts.jsx'
import AdminAcademicSetup from './AdminAcademicSetup.jsx'
import AdminLeaveRequests from './AdminLeaveRequests.jsx'
import AdminOverview from './AdminOverview.jsx'
import ProfilePage from '../components/ProfilePage.jsx'
import AdminReports from './AdminReports.jsx'
import AdminSupportTickets from './AdminSupportTickets.jsx'
import AdminAuditLogs from './AdminAuditLogs.jsx'

const sections = [
  { id: 'overview', label: 'Ikhtisar', icon: 'bi-grid-1x2' },
  { id: 'accounts', label: 'Akun pengguna', icon: 'bi-people' },
  { id: 'academic', label: 'Data akademik', icon: 'bi-calendar3' },
  { id: 'leave', label: 'Pengajuan cuti', icon: 'bi-calendar2-minus' },
  { id: 'reports', label: 'Ekspor laporan', icon: 'bi-file-earmark-spreadsheet' },
  { id: 'support', label: 'Tiket bantuan', icon: 'bi-chat-square-text' },
  { id: 'audit', label: 'Audit log', icon: 'bi-journal-text' },
  { id: 'profile', label: 'Profil & Akun', icon: 'bi-person-circle' },
]

const adminSectionIds = sections.map((item) => item.id)

export default function AdminDashboard({ user, onLogout }) {
  const [section, setSection] = useState(() => readQueryParam('section', adminSectionIds, 'overview'))
  const [sectionHistory, setSectionHistory] = useState([])
  const [data, setData] = useState(null)
  const [loading, setLoading] = useState(() => readQueryParam('section', adminSectionIds, 'overview') !== 'profile')
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')
  const [comments, setComments] = useState({})
  const [busyId, setBusyId] = useState(null)

  function navigate(nextSection, { pushHistory = true } = {}) {
    if (nextSection !== section && pushHistory) {
      setSectionHistory((history) => [...history.slice(-9), section])
    }
    setSection(nextSection)
    setLoading(nextSection !== 'profile')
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
    navigate('overview', { pushHistory: false })
  }

  useEffect(() => {
    function handlePopState() {
      const target = readQueryParam('section', adminSectionIds, 'overview')
      setSection(target)
      setLoading(target !== 'profile')
      setError('')
      setMessage('')
    }

    window.addEventListener('popstate', handlePopState)
    return () => window.removeEventListener('popstate', handlePopState)
  }, [])

  useEffect(() => {
    if (section === 'profile') return undefined

    let active = true
    const endpoint = {
      overview: '/admin/dashboard',
      accounts: '/admin/accounts',
      academic: '/admin/academic-data',
      leave: '/admin/leave-requests',
      reports: '/admin/reports/filters',
      support: '/admin/support/tickets',
      audit: '/admin/audit-logs',
    }[section]

    api(endpoint)
      .then((response) => {
        if (active) setData(response)
      })
      .catch((reason) => {
        if (active) setError(reason instanceof Error ? reason.message : 'Data administrasi gagal dimuat.')
      })
      .finally(() => {
        if (active) setLoading(false)
      })

    return () => { active = false }
  }, [section])

  async function reviewLeave(request, decision) {
    setBusyId(request.id_cuti)
    setError('')
    setMessage('')

    try {
      const response = await api(`/admin/leave-requests/${request.id_cuti}/review`, undefined, {
        method: 'POST',
        body: JSON.stringify({ decision, comment: comments[request.id_cuti] || null }),
      })
      setData((current) => ({
        ...current,
        requests: current.requests.filter((item) => item.id_cuti !== request.id_cuti),
      }))
      setMessage(response.message)
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Pengajuan cuti gagal diproses.')
    } finally {
      setBusyId(null)
    }
  }

  async function toggleAccount(account) {
    setBusyId(account.id_user)
    setError('')
    setMessage('')

    try {
      const response = await api(`/admin/accounts/${account.id_user}`, undefined, {
        method: 'PATCH',
        body: JSON.stringify({ is_active: !account.is_active }),
      })
      setData((current) => (Array.isArray(current)
        ? current.map((item) => item.id_user === account.id_user
          ? { ...item, is_active: !item.is_active }
          : item)
        : current))
      setMessage(response.message)
      return true
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Status akun gagal diperbarui.')
      return false
    } finally {
      setBusyId(null)
    }
  }

  async function refreshAcademic() {
    const response = await api('/admin/academic-data')
    setData(response)
  }

  async function refreshSupportTickets() {
    const response = await api('/admin/support/tickets')
    setData(response)
  }

  async function logout() {
    if (await onLogout() === false) setError('Sesi belum dapat ditutup. Coba lagi.')
  }

  const previousSectionId = sectionHistory[sectionHistory.length - 1]
  const backLabel = previousSectionId && previousSectionId !== section
    ? `Kembali ke ${sections.find((item) => item.id === previousSectionId)?.label ?? 'ikhtisar'}`
    : 'Kembali ke ikhtisar'

  return (
    <StaffDashboardShell
      roleLabel="Portal admin"
      user={user}
      title={sections.find((item) => item.id === section)?.label}
      subtitle="Pantau proses akademik dan tindak lanjuti hal yang membutuhkan verifikasi."
      badge={section === 'leave' ? `${data?.requests?.length ?? 0} pengajuan menunggu` : null}
      navigation={[
        ...sections.map((item) => ({ ...item, title: item.label })),
        { id: 'payments', title: 'Pembayaran', icon: 'bi-wallet2', href: '/admin/pembayaran' },
      ]}
      activeSection={section}
      onNavigate={navigate}
      onBack={section !== 'overview' ? navigateBack : undefined}
      backLabel={backLabel}
      onLogout={logout}
    >
        {error && <div className="alert alert-warning" role="alert">{error}</div>}
        {message && <div className="alert alert-success" role="status">{message}</div>}
        {section === 'profile' ? (
          <ProfilePage />
        ) : loading ? (
          <div className="loading-panel"><div className="spinner-border text-primary" role="status" /><span>Memuat data administrasi…</span></div>
        ) : (
          <>
            {section === 'overview' && <AdminOverview data={data} onNavigate={navigate} />}
            {section === 'accounts' && (
              <AdminAccounts
                accounts={Array.isArray(data) ? data : []}
                busyId={busyId}
                currentUserId={user.id_user}
                onToggle={toggleAccount}
                onCreated={(account, nextMessage) => {
                  setData((current) => (Array.isArray(current) ? [...current, account] : [account]))
                  setMessage(nextMessage)
                }}
                onUpdated={(account, nextMessage) => {
                  setData((current) => (Array.isArray(current)
                    ? current.map((item) => String(item.id_user) === String(account.id_user) ? account : item)
                    : current))
                  setMessage(nextMessage)
                }}
              />
            )}
            {section === 'academic' && <AdminAcademicSetup data={data} onRefresh={refreshAcademic} />}
            {section === 'reports' && <AdminReports data={data} onStatus={(nextError, nextMessage) => {
              setError(nextError)
              setMessage(nextMessage)
            }} />}
            {section === 'support' && <AdminSupportTickets data={data} onRefresh={refreshSupportTickets} onStatus={(nextError, nextMessage) => {
              setError(nextError)
              setMessage(nextMessage)
            }} />}
            {section === 'audit' && <AdminAuditLogs data={data} />}
            {section === 'leave' && (
              <AdminLeaveRequests
                requests={data?.requests ?? []}
                comments={comments}
                busyId={busyId}
                onComment={(id, value) => setComments((current) => ({ ...current, [id]: value }))}
                onReview={reviewLeave}
              />
            )}
          </>
        )}
    </StaffDashboardShell>
  )
}
