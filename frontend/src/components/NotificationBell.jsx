import { useEffect, useRef, useState } from 'react'
import { api } from '../lib/api.js'

export default function NotificationBell({ onNavigateTarget }) {
  const [open, setOpen] = useState(false)
  const [items, setItems] = useState([])
  const [loaded, setLoaded] = useState(false)
  const wrapRef = useRef(null)

  useEffect(() => {
    let active = true
    api('/notifications')
      .then((response) => {
        if (active) {
          setItems(response.items ?? [])
          setLoaded(true)
        }
      })
      .catch(() => {
        if (active) setLoaded(true)
      })

    return () => { active = false }
  }, [])

  useEffect(() => {
    if (!open) return undefined

    function handleClickOutside(event) {
      if (wrapRef.current && !wrapRef.current.contains(event.target)) {
        setOpen(false)
      }
    }

    document.addEventListener('mousedown', handleClickOutside)
    return () => document.removeEventListener('mousedown', handleClickOutside)
  }, [open])

  function handleSelect(item) {
    setOpen(false)
    if (!item.target) return
    if (item.target.type === 'href') {
      window.location.assign(item.target.value)
      return
    }
    onNavigateTarget?.(item.target.value)
  }

  return (
    <div className="notif-wrap" ref={wrapRef}>
      <button
        type="button"
        className="icon-button notif-button"
        aria-label="Notifikasi akademik"
        aria-expanded={open}
        onClick={() => setOpen((current) => !current)}
      >
        <i className="bi bi-bell" />
        {items.length > 0 && <span className="notif-badge">{items.length}</span>}
      </button>

      {open && (
        <section className="notif-dropdown" aria-label="Daftar notifikasi">
          <div className="notif-header">
            <strong>Notifikasi</strong>
            <span>{items.length} item</span>
          </div>
          {!loaded ? (
            <div className="notif-empty">Memuat notifikasi…</div>
          ) : items.length === 0 ? (
            <div className="notif-empty">Tidak ada pemberitahuan terbaru.</div>
          ) : (
            <div className="notif-list">
              {items.map((item) => (
                <button
                  key={item.id}
                  type="button"
                  className={`notif-item notif-${item.tone ?? 'info'}`}
                  onClick={() => handleSelect(item)}
                >
                  <strong>{item.title}</strong>
                  <span>{item.detail}</span>
                </button>
              ))}
            </div>
          )}
        </section>
      )}
    </div>
  )
}
