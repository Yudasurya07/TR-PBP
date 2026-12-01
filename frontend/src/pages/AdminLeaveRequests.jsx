export default function AdminLeaveRequests({ requests, comments, busyId, onComment, onReview }) {
  if (requests.length === 0) {
    return (
      <section className="panel lecturer-empty">
        <div className="empty-state">
          <div><i className="bi bi-check2-circle" /></div>
          <strong>Tidak ada pengajuan cuti</strong>
          <span>Pengajuan mahasiswa akan tampil di sini untuk diverifikasi.</span>
        </div>
      </section>
    )
  }

  return (
    <div className="lecturer-request-list">
      {requests.map((request) => (
        <article className="panel lecturer-request" key={request.id_cuti}>
          <div className="lecturer-request-heading">
            <div>
              <span className="eyebrow">PENGAJUAN CUTI #{request.id_cuti}</span>
              <h2>{request.student?.nama_lengkap ?? 'Profil mahasiswa tidak ditemukan'}</h2>
              <p>{request.student?.nim ?? '—'} · {request.academic_year ?? 'Tahun akademik tidak diketahui'}</p>
            </div>
            <span className="status-pill status-pending">Menunggu</span>
          </div>
          <p className="staff-leave-reason">{request.alasan_cuti}</p>
          <label className="form-label lecturer-comment-label" htmlFor={`leave-comment-${request.id_cuti}`}>
            Catatan keputusan <span>(opsional)</span>
          </label>
          <textarea
            id={`leave-comment-${request.id_cuti}`}
            className="form-control lecturer-comment"
            rows="2"
            maxLength="500"
            value={comments[request.id_cuti] || ''}
            disabled={busyId === request.id_cuti}
            onChange={(event) => onComment(request.id_cuti, event.target.value)}
          />
          <div className="lecturer-review-actions">
            <button type="button" className="btn btn-outline-danger" disabled={busyId !== null} onClick={() => onReview(request, 'ditolak')}>
              Tolak
            </button>
            <button type="button" className="btn btn-primary" disabled={busyId !== null} onClick={() => onReview(request, 'disetujui')}>
              Setujui cuti
            </button>
          </div>
        </article>
      ))}
    </div>
  )
}
