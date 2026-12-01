import { useEffect, useState } from 'react'
import { api, readableStatus } from '../lib/api.js'

export default function AdminThesisDefenses({ onStatus }) {
  const [data, setData] = useState(null)
  const [loading, setLoading] = useState(true)
  const [drafts, setDrafts] = useState({})
  const [busyId, setBusyId] = useState(null)

  async function loadDefenses() {
    const response = await api('/admin/thesis-defenses')
    setData(response)
  }

  useEffect(() => {
    let active = true
    api('/admin/thesis-defenses')
      .then((response) => {
        if (active) setData(response)
      })
      .catch((reason) => {
        if (active) onStatus(reason instanceof Error ? reason.message : 'Data sidang TA gagal dimuat.', '')
      })
      .finally(() => {
        if (active) setLoading(false)
      })

    return () => { active = false }
  }, [onStatus])

  function draftFor(project) {
    return drafts[project.id_tugas_akhir] ?? {
      id_ruangan: project.defense?.id_ruangan ? String(project.defense.id_ruangan) : '',
      tgl_sidang: project.defense?.tgl_sidang ?? '',
      nilai_sidang: project.defense?.nilai_sidang ?? '',
      status_kelulusan: project.defense?.status_kelulusan ?? 'terjadwal',
      no_sk_yudisium: project.defense?.no_sk_yudisium ?? '',
      tgl_yudisium: project.defense?.tgl_yudisium ?? '',
    }
  }

  function updateDraft(project, key, value) {
    setDrafts((current) => ({
      ...current,
      [project.id_tugas_akhir]: { ...draftFor(project), [key]: value },
    }))
  }

  async function saveDefense(event, project) {
    event.preventDefault()
    const draft = draftFor(project)
    setBusyId(project.id_tugas_akhir)
    onStatus('', '')

    try {
      const response = await api('/admin/thesis-defenses', undefined, {
        method: 'POST',
        body: JSON.stringify({
          id_tugas_akhir: project.id_tugas_akhir,
          id_ruangan: Number(draft.id_ruangan),
          tgl_sidang: draft.tgl_sidang,
          nilai_sidang: draft.nilai_sidang !== '' ? Number(draft.nilai_sidang) : null,
          status_kelulusan: draft.status_kelulusan,
          no_sk_yudisium: draft.no_sk_yudisium || null,
          tgl_yudisium: draft.tgl_yudisium || null,
        }),
      })
      onStatus('', response.message)
      await loadDefenses()
    } catch (reason) {
      onStatus(reason instanceof Error ? reason.message : 'Jadwal sidang gagal disimpan.', '')
    } finally {
      setBusyId(null)
    }
  }

  if (loading) {
    return <div className="loading-panel"><div className="spinner-border text-primary" role="status" /><span>Memuat data tugas akhir &amp; sidang…</span></div>
  }

  const projects = data?.projects ?? []
  const rooms = data?.rooms ?? []

  return (
    <section className="panel table-panel">
      <div className="panel-heading">
        <div>
          <h2>Sidang Tugas Akhir &amp; Yudisium</h2>
          <p>Jadwalkan sidang, tetapkan ruangan, dan catat nomor SK yudisium.</p>
        </div>
      </div>

      {projects.length === 0 ? (
        <div className="empty-state"><strong>Belum ada data tugas akhir.</strong></div>
      ) : (
        <div className="lecturer-request-list">
          {projects.map((project) => {
            const draft = draftFor(project)
            return (
              <article className="panel lecturer-request" key={project.id_tugas_akhir}>
                <div className="lecturer-request-heading">
                  <div>
                    <span className="eyebrow">TA #{project.id_tugas_akhir} · {project.student?.nim ?? '—'}</span>
                    <h2>{project.student?.nama_lengkap ?? 'Mahasiswa'}</h2>
                    <p>{project.judul_ta} · Pembimbing: {project.advisor ?? '—'}</p>
                  </div>
                  <span className={`status-pill status-${project.status_ta}`}>{readableStatus(project.status_ta)}</span>
                </div>

                <form className="staff-form-grid defense-admin-form" onSubmit={(event) => saveDefense(event, project)}>
                  <label>
                    Ruangan sidang
                    <select className="form-select" required value={draft.id_ruangan} onChange={(e) => updateDraft(project, 'id_ruangan', e.target.value)}>
                      <option value="">Pilih ruangan</option>
                      {rooms.map((room) => (
                        <option key={room.id_ruangan} value={room.id_ruangan}>{room.nama_ruangan}</option>
                      ))}
                    </select>
                  </label>
                  <label>
                    Tanggal sidang
                    <input className="form-control" type="date" required value={draft.tgl_sidang} onChange={(e) => updateDraft(project, 'tgl_sidang', e.target.value)} />
                  </label>
                  <label>
                    Status kelulusan
                    <select className="form-select" value={draft.status_kelulusan} onChange={(e) => updateDraft(project, 'status_kelulusan', e.target.value)}>
                      <option value="terjadwal">Terjadwal</option>
                      <option value="lulus">Lulus</option>
                      <option value="lulus_revisi">Lulus revisi</option>
                      <option value="tidak_lulus">Tidak lulus</option>
                    </select>
                  </label>
                  <label>
                    Nilai sidang
                    <input className="form-control" type="number" min="0" max="100" step="0.01" value={draft.nilai_sidang} onChange={(e) => updateDraft(project, 'nilai_sidang', e.target.value)} placeholder="Opsional" />
                  </label>
                  <label>
                    No. SK Yudisium
                    <input className="form-control" maxLength="80" value={draft.no_sk_yudisium} onChange={(e) => updateDraft(project, 'no_sk_yudisium', e.target.value)} placeholder="SK-YUD/..." />
                  </label>
                  <label>
                    Tanggal yudisium
                    <input className="form-control" type="date" value={draft.tgl_yudisium} onChange={(e) => updateDraft(project, 'tgl_yudisium', e.target.value)} />
                  </label>
                  <button className="btn btn-primary" type="submit" disabled={busyId !== null}>
                    {busyId === project.id_tugas_akhir ? 'Menyimpan…' : 'Simpan jadwal'}
                  </button>
                </form>
              </article>
            )
          })}
        </div>
      )}
    </section>
  )
}
