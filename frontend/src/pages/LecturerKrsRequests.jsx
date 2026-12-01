import { readableStatus } from '../lib/api.js'

export default function LecturerKrsRequests({
  requests,
  kprsRequests = [],
  comments,
  busyId,
  onComment,
  onReview,
  onReviewKprs,
}) {
  if (requests.length === 0 && kprsRequests.length === 0) {
    return (
      <div className="panel lecturer-empty">
        <div className="empty-state">
          <div><i className="bi bi-check2-circle" /></div>
          <strong>Tidak ada pengajuan yang menunggu</strong>
          <span>Pengajuan KRS dan perubahan KRS mahasiswa bimbingan akan muncul di halaman ini.</span>
        </div>
      </div>
    )
  }

  return (
    <div className="lecturer-request-list">
      {requests.map((request) => (
        <article className="panel lecturer-request" key={request.id_krs}>
          <div className="lecturer-request-heading">
            <div>
              <span className="eyebrow">PENGAJUAN KRS #{request.id_krs}</span>
              <h2>{request.student.nama_lengkap}</h2>
              <p>{request.student.nim} · Diajukan {request.tgl_pengajuan}</p>
            </div>
            <span className="status-pill status-pending">{request.total_sks} SKS</span>
          </div>
          <div className="table-responsive">
            <table className="table academic-table align-middle mb-0">
              <thead><tr><th>MATA KULIAH</th><th>KELAS</th><th>JADWAL</th><th>SKS</th></tr></thead>
              <tbody>
                {request.classes.map((item, index) => (
                  <tr key={`${request.id_krs}-${index}`}>
                    <td><strong>{item.nama_matkul}</strong><span>{item.kode_matkul}</span></td>
                    <td>{item.nama_kelas}</td>
                    <td>{item.hari}, {item.jam_mulai}–{item.jam_selesai}</td>
                    <td>{item.sks}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <label className="form-label lecturer-comment-label" htmlFor={`comment-${request.id_krs}`}>
            Catatan untuk mahasiswa <span>(opsional)</span>
          </label>
          <textarea
            id={`comment-${request.id_krs}`}
            className="form-control lecturer-comment"
            rows="2"
            maxLength="500"
            value={comments[request.id_krs] || ''}
            onChange={(event) => onComment(request.id_krs, event.target.value)}
            disabled={busyId === request.id_krs}
          />
          <div className="lecturer-review-actions">
            <button className="btn btn-outline-danger" type="button" disabled={busyId !== null} onClick={() => onReview(request, 'ditolak')}>
              {busyId === request.id_krs ? 'Memproses…' : 'Tolak'}
            </button>
            <button className="btn btn-primary" type="button" disabled={busyId !== null} onClick={() => onReview(request, 'disetujui')}>
              {busyId === request.id_krs ? 'Memproses…' : 'Setujui KRS'}
            </button>
          </div>
        </article>
      ))}

      {kprsRequests.map((change) => (
        <article className="panel lecturer-request" key={`kprs-${change.id_kprs}`}>
          <div className="lecturer-request-heading">
            <div>
              <span className="eyebrow">PERUBAHAN KRS (KPRS) #{change.id_kprs}</span>
              <h2>{change.student?.nama_lengkap ?? 'Mahasiswa'}</h2>
              <p>{change.student?.nim ?? '—'} · Diajukan {change.tgl_pengajuan ?? '—'}</p>
            </div>
            <span className={`status-pill ${change.jenis_perubahan === 'drop' ? 'status-ditolak' : 'status-disetujui'}`}>
              {readableStatus(change.jenis_perubahan)} kelas
            </span>
          </div>
          {change.course && (
            <p className="mb-2">
              <strong>{change.course.kode_matkul} · {change.course.nama_matkul}</strong>
              {' '}({change.course.sks} SKS · Kelas {change.course.nama_kelas} · {change.course.hari}, {change.course.jam_mulai}–{change.course.jam_selesai})
            </p>
          )}
          <p className="staff-leave-reason">{change.alasan}</p>
          <div className="lecturer-review-actions">
            <button
              className="btn btn-outline-danger"
              type="button"
              disabled={busyId !== null}
              onClick={() => onReviewKprs?.(change, 'ditolak')}
            >
              {busyId === `kprs-${change.id_kprs}` ? 'Memproses…' : 'Tolak KPRS'}
            </button>
            <button
              className="btn btn-primary"
              type="button"
              disabled={busyId !== null}
              onClick={() => onReviewKprs?.(change, 'disetujui')}
            >
              {busyId === `kprs-${change.id_kprs}` ? 'Memproses…' : 'Setujui KPRS'}
            </button>
          </div>
        </article>
      ))}
    </div>
  )
}
