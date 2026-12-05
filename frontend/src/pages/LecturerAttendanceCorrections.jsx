import { useState } from 'react'

export default function LecturerAttendanceCorrections({ corrections, busyId, onReview }) {
  const [comments, setComments] = useState({})

  return (
    <section className="panel table-panel mb-3">
      <div className="panel-heading">
        <div>
          <h2>Pengajuan koreksi presensi</h2>
          <p>Tinjau permintaan mahasiswa sebelum mengubah catatan kehadiran.</p>
        </div>
        <span className="result-count">{corrections.length} menunggu</span>
      </div>
      {corrections.length === 0 ? (
        <div className="empty-state"><strong>Tidak ada koreksi yang menunggu.</strong></div>
      ) : (
        <div className="table-responsive">
          <table className="table academic-table align-middle mb-0">
            <thead><tr><th>MAHASISWA</th><th>KELAS</th><th>PERUBAHAN</th><th>ALASAN</th><th>TINDAKAN</th></tr></thead>
            <tbody>
              {corrections.map((correction) => (
                <tr key={correction.id_koreksi_presensi}>
                  <td>
                    <strong>{correction.student?.nama_lengkap || 'Mahasiswa'}</strong>
                    <span>{correction.student?.nim || '—'}</span>
                  </td>
                  <td>
                    <strong>{correction.nama_matkul || 'Mata kuliah'}</strong>
                    <span>{correction.kode_matkul || ''} · Pertemuan {correction.pertemuan_ke} · Kelas {correction.nama_kelas}</span>
                  </td>
                  <td>{correction.current_status} → {correction.status_diminta}</td>
                  <td>{correction.alasan}</td>
                  <td>
                    <div className="d-flex flex-column gap-2">
                      <input
                        className="form-control form-control-sm"
                        aria-label={`Catatan untuk koreksi ${correction.id_koreksi_presensi}`}
                        maxLength="500"
                        placeholder="Catatan penolakan (wajib saat menolak)"
                        value={comments[correction.id_koreksi_presensi] ?? ''}
                        onChange={(event) => setComments((current) => ({
                          ...current,
                          [correction.id_koreksi_presensi]: event.target.value,
                        }))}
                      />
                      <div className="d-flex gap-2">
                        <button
                          type="button"
                          className="btn btn-sm btn-success"
                          disabled={busyId === correction.id_koreksi_presensi}
                          onClick={() => onReview(correction, 'approve', '')}
                        >
                          Setujui
                        </button>
                        <button
                          type="button"
                          className="btn btn-sm btn-outline-danger"
                          disabled={busyId === correction.id_koreksi_presensi || !comments[correction.id_koreksi_presensi]?.trim()}
                          onClick={() => onReview(correction, 'reject', comments[correction.id_koreksi_presensi])}
                        >
                          {busyId === correction.id_koreksi_presensi ? 'Memproses…' : 'Tolak'}
                        </button>
                      </div>
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </section>
  )
}
