import { useCallback, useState } from 'react'
import AdminAcademicYears from './AdminAcademicYears.jsx'
import AdminClassOfferings from './AdminClassOfferings.jsx'
import AdminMasterData from './AdminMasterData.jsx'
import AdminThesisDefenses from './AdminThesisDefenses.jsx'
import AdminInvoices from './AdminInvoices.jsx'

export default function AdminAcademicSetup({ data, onRefresh }) {
  const [panel, setPanel] = useState('years')
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')

  const updateStatus = useCallback((nextError, nextMessage) => {
    setError(nextError)
    setMessage(nextMessage)
  }, [])

  return (
    <div className="academic-admin-workspace">
      {error && <div className="alert alert-warning" role="alert">{error}</div>}
      {message && <div className="alert alert-success" role="status">{message}</div>}
      <nav className="staff-tabs academic-setup-tabs" aria-label="Pengaturan akademik">
        {[
          ['years', 'Tahun akademik'],
          ['classes', 'Penawaran kelas'],
          ['master', 'Mata kuliah & Ruangan'],
          ['defenses', 'Sidang & Yudisium'],
          ['invoices', 'Tagihan kuliah'],
        ].map(([key, label]) => (
          <button
            key={key}
            type="button"
            className={`staff-tab ${panel === key ? 'active' : ''}`}
            onClick={() => setPanel(key)}
          >
            {label}
          </button>
        ))}
      </nav>

      <div hidden={panel !== 'years'}>
        <AdminAcademicYears data={data} onRefresh={onRefresh} onStatus={updateStatus} />
      </div>
      <div hidden={panel !== 'classes'}>
        <AdminClassOfferings data={data} onRefresh={onRefresh} onStatus={updateStatus} />
      </div>
      <div hidden={panel !== 'master'}>
        <AdminMasterData data={data} onRefresh={onRefresh} onStatus={updateStatus} />
      </div>
      {panel === 'defenses' && <AdminThesisDefenses onStatus={updateStatus} />}
      {panel === 'invoices' && <AdminInvoices onStatus={updateStatus} />}
    </div>
  )
}
