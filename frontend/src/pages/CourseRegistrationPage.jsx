import { useEffect, useMemo, useState } from 'react'
import { api } from '../lib/api.js'
import { EmptyState, PageHeading } from './AcademicPages.jsx'

function schedulesOverlap(a, b) {
  if (a.hari !== b.hari) return false
  return a.jam_mulai < b.jam_selesai && b.jam_mulai < a.jam_selesai
}

export default function CourseRegistrationPage({ onSubmitted, onNavigate }) {
  const [classes, setClasses] = useState([])
  const [selected, setSelected] = useState([])
  const [search, setSearch] = useState('')
  const [period, setPeriod] = useState('')
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    let active = true
    api('/krs/options')
      .then((response) => {
        if (!active) return
        setClasses(response.classes)
        const { tgl_mulai_krs: start, tgl_selesai_krs: end } = response.eligibility
        if (start && end) setPeriod(`${start} – ${end}`)
        if (!response.eligibility.eligible) setError(response.eligibility.message)
      })
      .catch((reason) => {
        if (active) setError(reason instanceof Error ? reason.message : 'Daftar mata kuliah gagal dimuat.')
      })
      .finally(() => {
        if (active) setLoading(false)
      })

    return () => { active = false }
  }, [])

  const selectedClasses = useMemo(
    () => classes.filter((item) => selected.includes(item.id_kelas)),
    [classes, selected],
  )
  const totalSks = selectedClasses.reduce((total, item) => total + item.sks, 0)
  const filteredClasses = useMemo(() => {
    const query = search.trim().toLowerCase()
    if (!query) return classes
    return classes.filter((item) =>
      `${item.kode_matkul} ${item.nama_matkul} ${item.dosen ?? ''} ${item.hari}`.toLowerCase().includes(query),
    )
  }, [classes, search])

  function conflictWith(item) {
    return selectedClasses.find((chosen) => chosen.id_kelas !== item.id_kelas && schedulesOverlap(chosen, item))
  }

  function toggleClass(item) {
    setError('')
    if (selected.includes(item.id_kelas)) {
      setSelected((current) => current.filter((id) => id !== item.id_kelas))
      return
    }

    const anotherSectionSelected = classes.some((candidate) =>
      candidate.id_matkul === item.id_matkul
        && candidate.id_kelas !== item.id_kelas
        && selected.includes(candidate.id_kelas),
    )
    if (anotherSectionSelected) {
      setError(`Pilih satu kelas untuk ${item.nama_matkul}.`)
      return
    }
    const conflict = conflictWith(item)
    if (conflict) {
      setError(`Jadwal ${item.nama_matkul} bentrok dengan ${conflict.nama_matkul} (${conflict.hari} ${conflict.jam_mulai}–${conflict.jam_selesai}).`)
      return
    }
    if (totalSks + item.sks > 24) {
      setError('Total pengambilan tidak boleh melebihi 24 SKS.')
      return
    }
    setSelected((current) => [...current, item.id_kelas])
  }

  async function submit(event) {
    event.preventDefault()
    if (selected.length === 0) {
      setError('Pilih minimal satu mata kuliah.')
      return
    }

    setBusy(true)
    setError('')
    try {
      await api('/krs', undefined, {
        method: 'POST',
        body: JSON.stringify({ class_ids: selected }),
      })
      onSubmitted()
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Pengajuan KRS gagal dikirim.')
    } finally {
      setBusy(false)
    }
  }

  return (
    <section>
      <PageHeading
        title="Ambil mata kuliah"
        subtitle="Pilih kelas untuk semester berjalan. Pengajuan akan dikirim ke dosen wali untuk ditinjau."
        badge={period || undefined}
      />
      {error && <div className="alert alert-warning" role="alert">{error}</div>}
      {loading ? (
        <div className="loading-panel"><div className="spinner-border text-primary" role="status" /><span>Memuat kelas yang tersedia…</span></div>
      ) : classes.length === 0 ? (
        <div className="panel table-panel">
          <EmptyState title="Belum ada kelas tersedia" detail="Kelas untuk periode ini belum dibuka atau kuotanya sudah penuh." />
          {onNavigate && (
            <div className="text-center mt-2">
              <button className="btn btn-outline-secondary btn-sm" type="button" onClick={() => onNavigate('courses')}>
                Lihat perkuliahan saat ini
              </button>
            </div>
          )}
        </div>
      ) : (
        <form onSubmit={submit}>
          <div className="section-toolbar">
            <div className="search-field">
              <i className="bi bi-search" />
              <input
                value={search}
                onChange={(event) => setSearch(event.target.value)}
                placeholder="Cari mata kuliah, dosen, atau hari"
                aria-label="Cari kelas KRS"
              />
            </div>
            <span className="result-count">{selected.length} kelas dipilih · {totalSks} dari 24 SKS</span>
          </div>
          <div className="course-grid">
            {filteredClasses.map((item) => {
              const isSelected = selected.includes(item.id_kelas)
              const isFull = item.terisi >= item.kuota
              const conflict = !isSelected ? conflictWith(item) : null
              const remainingSeats = Math.max(item.kuota - item.terisi, 0)
              return (
                <label className={`course-card registration-card ${isSelected ? 'selected' : ''} ${isFull ? 'full' : ''} ${conflict ? 'conflict' : ''}`} key={item.id_kelas}>
                  <input type="checkbox" checked={isSelected} disabled={isFull || busy} onChange={() => toggleClass(item)} />
                  <div className="course-code">{item.kode_matkul} <span>{item.sks} SKS</span></div>
                  <h3>{item.nama_matkul}</h3>
                  <div className="course-time">{item.hari}, {item.jam_mulai}–{item.jam_selesai} · Kelas {item.nama_kelas}</div>
                  <div className="course-time">{item.dosen || 'Dosen belum ditentukan'} · {item.ruangan || 'Ruangan belum ditentukan'}</div>
                  <div className="registration-badges">
                    <span className={`seat-count ${isFull ? 'seat-full' : ''}`}>
                      {isFull ? 'Kuota penuh' : `Sisa ${remainingSeats} kursi`}
                    </span>
                    {conflict && <span className="seat-count seat-conflict">Bentrok jadwal</span>}
                  </div>
                </label>
              )
            })}
            {filteredClasses.length === 0 && (
              <EmptyState title="Kelas tidak ditemukan" detail="Coba kata kunci mata kuliah, dosen, atau hari lain." />
            )}
          </div>
          <div className="registration-submit">
            <span>{totalSks} SKS dipilih</span>
            <button className="btn btn-primary" type="submit" disabled={busy || selected.length === 0}>
              {busy ? 'Mengirim pengajuan…' : 'Ajukan KRS'}
            </button>
          </div>
        </form>
      )}
    </section>
  )
}