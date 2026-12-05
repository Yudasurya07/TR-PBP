import { useState } from 'react'
import { api } from '../lib/api.js'

export default function AcademicRecordActions({ resource, id, record, fields, onRefresh, onStatus, canArchive = true }) {
  const [values, setValues] = useState(() => Object.fromEntries(
    fields.map((field) => [field.name, String(record[field.name] ?? '')]),
  ))
  const [busy, setBusy] = useState(false)

  if (record.is_arsip) {
    return <span className="text-secondary">Diarsipkan</span>
  }

  async function save(event) {
    event.preventDefault()
    if (!window.confirm('Simpan perubahan data akademik ini?')) return
    setBusy(true)
    onStatus('', '')

    try {
      const payload = Object.fromEntries(fields.map((field) => [
        field.name,
        field.type === 'number' ? Number(values[field.name]) : values[field.name],
      ]))
      const response = await api(`/admin/academic-data/${resource}/${id}`, undefined, {
        method: 'PATCH',
        body: JSON.stringify(payload),
      })
      onStatus('', response.message)
      await onRefresh()
    } catch (reason) {
      onStatus(reason instanceof Error ? reason.message : 'Data akademik gagal diperbarui.', '')
    } finally {
      setBusy(false)
    }
  }

  async function archive() {
    if (!window.confirm('Arsipkan data ini? Data historis tetap disimpan dan data tidak dapat dipakai untuk transaksi baru.')) return
    setBusy(true)
    onStatus('', '')

    try {
      const response = await api(`/admin/academic-data/${resource}/${id}/archive`, undefined, { method: 'POST' })
      onStatus('', response.message)
      await onRefresh()
    } catch (reason) {
      onStatus(reason instanceof Error ? reason.message : 'Data akademik gagal diarsipkan.', '')
    } finally {
      setBusy(false)
    }
  }

  return (
    <details>
      <summary className="btn btn-sm btn-outline-secondary">Kelola</summary>
      <form className="staff-form-grid account-create-form py-3" onSubmit={save}>
        {fields.map((field) => (
          <label key={field.name}>
            {field.label}
            {field.options ? (
              <select className="form-select" required value={values[field.name]} onChange={(event) => setValues((current) => ({ ...current, [field.name]: event.target.value }))}>
                <option value="">Pilih {field.label.toLowerCase()}</option>
                {field.options.map((option) => <option key={option.value} value={option.value}>{option.label}</option>)}
              </select>
            ) : (
              <input
                className="form-control"
                type={field.type ?? 'text'}
                required
                min={field.min}
                max={field.max}
                maxLength={field.maxLength}
                value={values[field.name]}
                onChange={(event) => setValues((current) => ({ ...current, [field.name]: event.target.value }))}
              />
            )}
          </label>
        ))}
        <div className="d-flex gap-2 align-items-end">
          <button className="btn btn-primary btn-sm" type="submit" disabled={busy}>{busy ? 'Menyimpan…' : 'Simpan edit'}</button>
          {canArchive && !record.is_arsip && (
            <button className="btn btn-outline-danger btn-sm" type="button" disabled={busy} onClick={archive}>{busy ? 'Memproses…' : 'Arsipkan'}</button>
          )}
        </div>
      </form>
    </details>
  )
}
