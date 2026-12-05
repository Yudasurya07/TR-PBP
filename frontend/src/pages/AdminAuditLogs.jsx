export default function AdminAuditLogs({ data }) {
  const logs = data?.logs ?? []

  return (
    <section className="panel table-panel">
      <div className="panel-heading">
        <div><h2>Audit log</h2><p>{logs.length} perubahan terbaru · tersimpan untuk penelusuran tindakan administrasi dan akademik.</p></div>
      </div>
      {logs.length === 0 ? <p className="text-muted">Belum ada tindakan yang tercatat.</p> : (
        <div className="table-responsive">
          <table className="table academic-table align-middle mb-0">
            <thead><tr><th>WAKTU</th><th>AKTOR</th><th>TINDAKAN</th><th>ENTITAS</th><th>PERUBAHAN</th></tr></thead>
            <tbody>
              {logs.map((log) => (
                <tr key={log.id_audit}>
                  <td>{log.created_at}</td>
                  <td>{log.actor ?? `ID ${log.id_user}`}<span>{log.role}</span></td>
                  <td>{log.action}</td>
                  <td>{log.entity}<span>ID {log.entity_id}</span></td>
                  <td>
                    <details>
                      <summary>Lihat sebelum/sesudah</summary>
                      <div className="d-grid gap-2 mt-2">
                        <div><strong>Sebelum</strong><pre className="small mb-0">{JSON.stringify(log.before ?? {}, null, 2)}</pre></div>
                        <div><strong>Sesudah</strong><pre className="small mb-0">{JSON.stringify(log.after ?? {}, null, 2)}</pre></div>
                      </div>
                    </details>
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
