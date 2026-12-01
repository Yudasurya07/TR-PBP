export default function AdminOverview({ data, onNavigate }) {
  const counts = data?.counts
  const stats = [
    { label: 'Mahasiswa', value: counts?.mahasiswa ?? 0, icon: 'bi-mortarboard', color: 'stat-blue', action: () => onNavigate('accounts') },
    { label: 'Dosen', value: counts?.dosen ?? 0, icon: 'bi-person-workspace', color: 'stat-green', action: () => onNavigate('accounts') },
    { label: 'Pengajuan cuti', value: counts?.cuti_pending ?? 0, icon: 'bi-calendar2-minus', color: 'stat-amber', action: () => onNavigate('leave') },
    { label: 'Pembayaran menunggu', value: counts?.pembayaran_pending ?? 0, icon: 'bi-wallet2', color: 'stat-rose', href: '/admin/pembayaran' },
  ]

  return (
    <>
      <section className="staff-year panel">
        <div>
          <span className="eyebrow">PERIODE AKADEMIK AKTIF</span>
          <strong>{data?.academic_year?.nama_tahun ?? 'Belum ada periode aktif'}</strong>
        </div>
        <span className="status-pill">{data?.academic_year?.semester ?? 'Perlu ditetapkan'}</span>
      </section>

      <div className="stats-grid staff-stats">
        {stats.map((stat) => stat.href ? (
          <a className="stat-card stat-card-link" key={stat.label} href={stat.href}>
            <span className={`stat-icon ${stat.color}`}><i className={`bi ${stat.icon}`} /></span>
            <span className="stat-label">{stat.label}</span>
            <strong className="stat-value">{stat.value}</strong>
          </a>
        ) : (
          <button type="button" className="stat-card stat-card-link" key={stat.label} onClick={stat.action}>
            <span className={`stat-icon ${stat.color}`}><i className={`bi ${stat.icon}`} /></span>
            <span className="stat-label">{stat.label}</span>
            <strong className="stat-value">{stat.value}</strong>
          </button>
        ))}
      </div>

      <section className="panel staff-attention">
        <div className="panel-heading">
          <div>
            <h2>Menu cepat & tindak lanjut</h2>
            <p>Masuk ke antrean verifikasi atau kelola data master akademik.</p>
          </div>
        </div>
        <button type="button" className="attention-item" onClick={() => onNavigate('leave')}>
          <span className="attention-icon attention-amber"><i className="bi bi-calendar2-minus" /></span>
          <span className="attention-copy">
            <strong>Pengajuan cuti</strong>
            <span>{counts?.cuti_pending ?? 0} pengajuan menunggu verifikasi</span>
          </span>
          <i className="bi bi-chevron-right attention-arrow" />
        </button>
        <a className="attention-item staff-attention-link" href="/admin/pembayaran">
          <span className="attention-icon attention-blue"><i className="bi bi-wallet2" /></span>
          <span className="attention-copy">
            <strong>Pembayaran</strong>
            <span>{counts?.pembayaran_pending ?? 0} bukti pembayaran menunggu pemeriksaan</span>
          </span>
          <i className="bi bi-chevron-right attention-arrow" />
        </a>
        <button type="button" className="attention-item" onClick={() => onNavigate('accounts')}>
          <span className="attention-icon attention-blue"><i className="bi bi-people" /></span>
          <span className="attention-copy">
            <strong>Akun pengguna</strong>
            <span>Kelola akses akun mahasiswa, dosen, dan administrator</span>
          </span>
          <i className="bi bi-chevron-right attention-arrow" />
        </button>
        <button type="button" className="attention-item" onClick={() => onNavigate('academic')}>
          <span className="attention-icon attention-green"><i className="bi bi-calendar3" /></span>
          <span className="attention-copy">
            <strong>Data akademik</strong>
            <span>Atur periode tahun akademik dan penawaran kelas</span>
          </span>
          <i className="bi bi-chevron-right attention-arrow" />
        </button>
      </section>
    </>
  )
}
