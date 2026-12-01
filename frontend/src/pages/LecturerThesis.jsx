import { useState } from 'react'
import { api } from '../lib/api.js'

function localDate() {
  const date = new Date()
  return new Date(date.getTime() - date.getTimezoneOffset() * 60_000).toISOString().slice(0, 10)
}

const thesisStatuses = [
  ['pengajuan', 'Pengajuan'],
  ['bimbingan', 'Bimbingan'],
  ['siap_sidang', 'Siap sidang'],
  ['selesai', 'Selesai'],
]

const defenseResults = [
  ['lulus', 'Lulus'],
  ['lulus_revisi', 'Lulus dengan revisi'],
  ['tidak_lulus', 'Tidak lulus'],
]

export default function LecturerThesis({ projects, onRefresh }) {
  const [forms, setForms] = useState({})
  const [statusDrafts, setStatusDrafts] = useState({})
  const [defenseDrafts, setDefenseDrafts] = useState({})
  const [busyId, setBusyId] = useState(null)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')

  function formFor(project) {
    return forms[project.id_tugas_akhir] ?? {
      tgl_bimbingan: localDate(),
      catatan_revisi: '',
      status_acc: 'revisi',
    }
  }

  function updateForm(projectId, key, value) {
    setForms((current) => ({
      ...current,
      [projectId]: {
        ...(current[projectId] ?? { tgl_bimbingan: localDate(), catatan_revisi: '', status_acc: 'revisi' }),
        [key]: value,
      },
    }))
  }

  async function addConsultation(event, project) {
    event.preventDefault()
    setBusyId(project.id_tugas_akhir)
    setError('')
    setMessage('')

    try {
      const response = await api(`/dosen/thesis/${project.id_tugas_akhir}/consultations`, undefined, {
        method: 'POST',
        body: JSON.stringify(formFor(project)),
      })
      setMessage(response.message)
      setForms((current) => ({
        ...current,
        [project.id_tugas_akhir]: { ...formFor(project), catatan_revisi: '' },
      }))
      await onRefresh()
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Catatan bimbingan gagal disimpan.')
    } finally {
      setBusyId(null)
    }
  }

  async function updateStatus(project) {
    const nextStatus = statusDrafts[project.id_tugas_akhir] ?? project.status_ta ?? 'pengajuan'
    setBusyId(`status-${project.id_tugas_akhir}`)
    setError('')
    setMessage('')

    try {
      const response = await api(`/dosen/thesis/${project.id_tugas_akhir}/status`, undefined, {
        method: 'PATCH',
        body: JSON.stringify({ status_ta: nextStatus }),
      })
      setMessage(response.message)
      await onRefresh()
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Status tugas akhir gagal diperbarui.')
    } finally {
      setBusyId(null)
    }
  }

  function defenseDraftFor(project) {
    return defenseDrafts[project.id_tugas_akhir] ?? {
      nilai_sidang: project.defense?.nilai_sidang ?? '',
      status_kelulusan: project.defense?.status_kelulusan && project.defense.status_kelulusan !== 'terjadwal'
        ? project.defense.status_kelulusan
        : 'lulus',
    }
  }

  async function saveDefense(event, project) {
    event.preventDefault()
    const draft = defenseDraftFor(project)
    setBusyId(`defense-${project.id_tugas_akhir}`)
    setError('')
    setMessage('')

    try {
      const response = await api(`/dosen/thesis/${project.id_tugas_akhir}/defense`, undefined, {
        method: 'PATCH',
        body: JSON.stringify({
          nilai_sidang: Number(draft.nilai_sidang),
          status_kelulusan: draft.status_kelulusan,
        }),
      })
      setMessage(response.message)
      await onRefresh()
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Nilai sidang gagal disimpan.')
    } finally {
      setBusyId(null)
    }
  }

  return (
    <div className="lecturer-workspace">
      {error && <div className="alert alert-warning" role="alert">{error}</div>}
      {message && <div className="alert alert-success" role="status">{message}</div>}
      {projects.length === 0 ? (
        <section className="panel lecturer-empty"><div className="empty-state"><div><i className="bi bi-mortarboard" /></div><strong>Belum ada mahasiswa bimbingan TA</strong><span>Mahasiswa yang menugaskan Anda sebagai pembimbing akan tercatat di sini.</span></div></section>
      ) : projects.map((project) => (
        <article className="panel lecturer-project" key={project.id_tugas_akhir}>
          <div className="lecturer-class-heading">
            <div><span className="eyebrow">TUGAS AKHIR #{project.id_tugas_akhir} · {project.student?.nim ?? 'NIM belum tersedia'}</span><h2>{project.student?.nama_lengkap ?? 'Mahasiswa tidak ditemukan'}</h2><p>{project.judul_ta}</p></div>
            <span className={`status-pill status-${project.status_ta}`}>{String(project.status_ta ?? 'status belum diatur').replaceAll('_', ' ')}</span>
          </div>
          <div className="thesis-status-bar">
            <label>
              Tahap tugas akhir
              <select
                className="form-select"
                value={statusDrafts[project.id_tugas_akhir] ?? project.status_ta ?? 'pengajuan'}
                onChange={(event) => setStatusDrafts((current) => ({ ...current, [project.id_tugas_akhir]: event.target.value }))}
              >
                {thesisStatuses.map(([value, label]) => (
                  <option key={value} value={value}>{label}</option>
                ))}
              </select>
            </label>
            <button
              className="btn btn-outline-primary btn-sm"
              type="button"
              disabled={busyId !== null}
              onClick={() => updateStatus(project)}
            >
              {busyId === `status-${project.id_tugas_akhir}` ? 'Menyimpan…' : 'Perbarui status'}
            </button>
          </div>
          {project.defense && (
            <form className="thesis-status-bar" onSubmit={(event) => saveDefense(event, project)}>
              <div>
                <span className="eyebrow">SIDANG TUGAS AKHIR</span>
                <p className="mb-0 staff-muted">
                  Jadwal: {project.defense.tgl_sidang || '—'} · Ruang: {project.defense.nama_ruangan || '—'}
                </p>
              </div>
              <label>
                Nilai sidang
                <input
                  className="form-control"
                  type="number"
                  min="0"
                  max="100"
                  step="0.01"
                  required
                  value={defenseDraftFor(project).nilai_sidang}
                  onChange={(event) => setDefenseDrafts((current) => ({
                    ...current,
                    [project.id_tugas_akhir]: { ...defenseDraftFor(project), nilai_sidang: event.target.value },
                  }))}
                />
              </label>
              <label>
                Hasil kelulusan
                <select
                  className="form-select"
                  value={defenseDraftFor(project).status_kelulusan}
                  onChange={(event) => setDefenseDrafts((current) => ({
                    ...current,
                    [project.id_tugas_akhir]: { ...defenseDraftFor(project), status_kelulusan: event.target.value },
                  }))}
                >
                  {defenseResults.map(([value, label]) => (
                    <option key={value} value={value}>{label}</option>
                  ))}
                </select>
              </label>
              <button className="btn btn-primary btn-sm" type="submit" disabled={busyId !== null}>
                {busyId === `defense-${project.id_tugas_akhir}` ? 'Menyimpan…' : 'Simpan nilai sidang'}
              </button>
            </form>
          )}
          <div className="lecturer-consultations">
            <div className="panel-heading"><div><h3>Riwayat bimbingan</h3><p>Riwayat ini hanya menampilkan catatan Anda untuk mahasiswa tersebut.</p></div></div>
            {project.consultations.length === 0 ? <p className="staff-muted">Belum ada catatan konsultasi.</p> : (
              <div className="consultation-list">{project.consultations.map((item) => (
                <div className="consultation-item" key={item.id_bimbingan}>
                  <div className="consultation-marker"><i className={`bi ${item.status_acc === 'acc' ? 'bi-check2' : 'bi-pencil'}`} /></div>
                  <div className="consultation-copy"><div><strong>{item.tgl_bimbingan}</strong><span className={`status-pill status-${item.status_acc}`}>{item.status_acc === 'acc' ? 'Disetujui' : 'Perlu revisi'}</span></div><p>{item.catatan_revisi}</p></div>
                </div>
              ))}</div>
            )}
          </div>
          <details className="lecturer-details">
            <summary><i className="bi bi-journal-plus" />Tambah catatan bimbingan</summary>
            <form className="lecturer-consultation-form" onSubmit={(event) => addConsultation(event, project)}>
              <label>Tanggal bimbingan<input className="form-control" type="date" required value={formFor(project).tgl_bimbingan} onChange={(event) => updateForm(project.id_tugas_akhir, 'tgl_bimbingan', event.target.value)} /></label>
              <label>Hasil konsultasi dan tindak lanjut<textarea className="form-control" rows="3" maxLength="2000" required value={formFor(project).catatan_revisi} onChange={(event) => updateForm(project.id_tugas_akhir, 'catatan_revisi', event.target.value)} placeholder="Catat hal yang dibahas dan revisi yang perlu dilakukan." /></label>
              <label>Status pembahasan<select className="form-select" value={formFor(project).status_acc} onChange={(event) => updateForm(project.id_tugas_akhir, 'status_acc', event.target.value)}><option value="revisi">Perlu revisi</option><option value="acc">Disetujui</option></select></label>
              <button className="btn btn-primary" type="submit" disabled={busyId !== null}>{busyId === project.id_tugas_akhir ? 'Menyimpan…' : 'Simpan catatan'}</button>
            </form>
          </details>
        </article>
      ))}
    </div>
  )
}
