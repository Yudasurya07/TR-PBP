import { useState } from 'react'
import NotificationBell from './NotificationBell.jsx'
import SupportAssistant from './SupportAssistant.jsx'

export default function StaffDashboardShell({
  roleLabel,
  user,
  title,
  subtitle,
  badge,
  navigation,
  activeSection,
  onNavigate,
  onBack,
  backLabel = 'Kembali',
  onLogout,
  children,
}) {
  const [menuOpen, setMenuOpen] = useState(false)
  const [currentYear] = useState(() => new Date().getFullYear())
  const homeSectionId = navigation.find((item) => !item.href)?.id

  function navigate(item) {
    if (item.href) {
      window.location.assign(item.href)
      return
    }

    onNavigate(item.id)
    setMenuOpen(false)
  }

  return (
    <div className="app-shell">
      {menuOpen && <button className="sidebar-backdrop" aria-label="Tutup menu" onClick={() => setMenuOpen(false)} />}
      <aside className={`sidebar ${menuOpen ? 'sidebar-open' : ''}`}>
        <div className="sidebar-brand">
          <div className="brand-mark">S</div>
          <div>
            <div className="brand-title">SIAKAD</div>
            <div className="brand-caption">{roleLabel}</div>
          </div>
          <button className="sidebar-close" aria-label="Tutup menu" onClick={() => setMenuOpen(false)}>
            <i className="bi bi-x-lg" />
          </button>
        </div>

        <div className="nav-section-label">MENU UTAMA</div>
        <nav className="main-navigation" aria-label={`Menu ${roleLabel}`}>
          {navigation.map((item) => (
            <button
              key={item.id}
              type="button"
              className={`nav-item ${activeSection === item.id ? 'active' : ''}`}
              aria-current={activeSection === item.id ? 'page' : undefined}
              onClick={() => navigate(item)}
            >
              <i className={`bi ${item.icon}`} />
              <span>{item.title}</span>
              {item.badge > 0 && <span className="nav-dot" />}
            </button>
          ))}
        </nav>

        <div className="sidebar-help">
          <div className="help-icon"><i className="bi bi-headset" /></div>
          <strong>Butuh bantuan?</strong>
          <p>Hubungi bagian akademik untuk pertanyaan seputar layanan SIAKAD.</p>
          <a href="mailto:akademik@kampus.ac.id">Hubungi kami <i className="bi bi-arrow-up-right" /></a>
        </div>

        <div className="profile-menu">
          <div className="avatar">{(user.nama_lengkap || user.username || 'S').charAt(0)}</div>
          <div className="profile-copy">
            <strong>{user.nama_lengkap || user.username}</strong>
            <span>{roleLabel}</span>
          </div>
        </div>
        <button className="logout-button" type="button" onClick={onLogout}>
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
            <span>{roleLabel}</span><i className="bi bi-chevron-right" /><strong>{title}</strong>
          </div>
          <div className="topbar-right">
            <div className="semester-chip">
              <span className="status-indicator" />
              {roleLabel}
            </div>
            <NotificationBell onNavigateTarget={onNavigate} />
            <button
              type="button"
              className="topbar-avatar topbar-avatar-btn"
              title="Profil & Akun"
              aria-label="Buka profil akun"
              onClick={() => onNavigate('profile')}
            >
              {(user.nama_lengkap || user.username || 'S').charAt(0)}
            </button>
          </div>
        </header>

        <nav className="section-quicknav" aria-label={`Pindah bagian ${roleLabel}`}>
          {navigation.map((item) => (
            <button
              key={item.id}
              type="button"
              className={`quicknav-pill ${activeSection === item.id ? 'active' : ''}`}
              onClick={() => navigate(item)}
            >
              <i className={`bi ${item.icon}`} />
              <span>{item.title}</span>
            </button>
          ))}
        </nav>

        <div className="page-container">
          <div className="page-heading">
            <div>
              <p className="eyebrow">{roleLabel.toUpperCase()}</p>
              <h1>{title}</h1>
              <p className="heading-subtitle">{subtitle}</p>
            </div>
            {badge && <div className="heading-badge"><i className="bi bi-hourglass-split" />{badge}</div>}
          </div>
          {(onBack || activeSection !== homeSectionId) && (
            <div className="page-nav-bar">
              <button
                className="dashboard-back"
                type="button"
                onClick={() => (onBack ? onBack() : onNavigate(homeSectionId))}
              >
                <i className="bi bi-arrow-left" /> {backLabel}
              </button>
              {activeSection !== homeSectionId && onBack && (
                <button
                  className="dashboard-back"
                  type="button"
                  onClick={() => onNavigate(homeSectionId)}
                >
                  <i className="bi bi-grid-1x2" /> {navigation.find((item) => item.id === homeSectionId)?.title ?? 'Beranda'}
                </button>
              )}
            </div>
          )}
          {children}
          <footer className="page-footer">
            <span>© {currentYear} SIAKAD</span>
            <span>Informasi akademik dalam satu portal</span>
          </footer>
        </div>
      </main>
      <SupportAssistant roleLabel={roleLabel} />
    </div>
  )
}
