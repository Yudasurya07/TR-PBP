import { useState } from 'react'
import { api } from '../lib/api.js'

export default function AdminSupportTickets({ data, onRefresh, onStatus }) {
  const [replies, setReplies] = useState({})
  const [statuses, setStatuses] = useState({})
  const [busyId, setBusyId] = useState(null)
  const tickets = data?.tickets ?? []

  async function submitReply(ticket) {
    setBusyId(ticket.id_tiket)
    onStatus('', '')
    try {
      const response = await api(`/admin/support/tickets/${ticket.id_tiket}/reply`, undefined, {
        method: 'POST',
        body: JSON.stringify({
          pesan: replies[ticket.id_tiket] || '',
          status: statuses[ticket.id_tiket] || ticket.status,
        }),
      })
      setReplies((current) => ({ ...current, [ticket.id_tiket]: '' }))
      onStatus('', response.message)
      await onRefresh()
    } catch (reason) {
      onStatus(reason instanceof Error ? reason.message : 'Tindak lanjut tiket gagal disimpan.', '')
    } finally {
      setBusyId(null)
    }
  }

  return (
    <section className="panel table-panel">
      <div className="panel-heading">
        <div><h2>Tiket bantuan</h2><p>{tickets.length} tiket terbaru · tanggapi pesan dan perbarui status tindak lanjut.</p></div>
      </div>
      {tickets.length === 0 ? <p className="text-muted">Belum ada tiket bantuan.</p> : (
        <div className="d-grid gap-3">
          {tickets.map((ticket) => (
            <article className="border rounded-3 p-3" key={ticket.id_tiket}>
              <div className="d-flex flex-wrap justify-content-between gap-2">
                <div>
                  <strong>{ticket.subjek}</strong>
                  <div className="small text-muted">{ticket.username} · {ticket.email} · {ticket.kategori} · {ticket.created_at}</div>
                </div>
                <span className="status-pill">{ticket.status.replaceAll('_', ' ')}</span>
              </div>
              <p className="mt-3 mb-2">{ticket.pesan}</p>
              <div className="border-start ps-3 mb-3">
                {(ticket.history ?? []).map((entry) => (
                  <p className="small mb-2" key={entry.id_riwayat}>
                    <strong>{entry.username ?? (entry.status === 'open' ? 'Pengguna' : 'Petugas')}</strong>
                    <span className="text-muted"> · {entry.created_at}</span><br />
                    {entry.pesan}
                  </p>
                ))}
              </div>
              <div className="d-flex flex-wrap gap-2 align-items-end">
                <label className="flex-grow-1">
                  Balasan
                  <textarea className="form-control" rows="2" maxLength="2000" value={replies[ticket.id_tiket] ?? ''} onChange={(event) => setReplies((current) => ({ ...current, [ticket.id_tiket]: event.target.value }))} />
                </label>
                <label>
                  Status
                  <select className="form-select" value={statuses[ticket.id_tiket] ?? ticket.status} onChange={(event) => setStatuses((current) => ({ ...current, [ticket.id_tiket]: event.target.value }))}>
                    <option value="open">Terbuka</option>
                    <option value="in_progress">Diproses</option>
                    <option value="resolved">Selesai</option>
                  </select>
                </label>
                <button className="btn btn-primary" type="button" disabled={busyId === ticket.id_tiket || !(replies[ticket.id_tiket] ?? '').trim()} onClick={() => submitReply(ticket)}>
                  {busyId === ticket.id_tiket ? 'Menyimpan…' : 'Kirim tindak lanjut'}
                </button>
              </div>
            </article>
          ))}
        </div>
      )}
    </section>
  )
}
