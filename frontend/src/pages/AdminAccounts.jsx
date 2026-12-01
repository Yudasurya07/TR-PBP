import { useEffect, useMemo, useState } from 'react'
import { api } from '../lib/api.js'
import PasswordInput from '../components/PasswordInput.jsx'

const emptyAccount = {
  role: 'mahasiswa',
  username: '',
  email: '',
  password: '',
  nama_lengkap: '',
  no_hp: '',
  id_prodi: '1',
  id_dosen_wali: '',
  angkatan: String(new Date().getFullYear()),
  jenis_kelamin: 'L',
  nidn: '',
  nip: '',
  jabatan: '',
}

export default function AdminAccounts({ accounts, busyId, currentUserId, onToggle, onCreated }) {
  const [search, setSearch] = useState('')
  const [roleFilter, setRoleFilter] = useState('all')
  const [showCreate, setShowCreate] = useState(false)
  const [form, setForm] = useState(emptyAccount)
  const [options, setOptions] = useState({ programs: [], lecturers: [] })
  const [creating, setCreating] = useState(false)
  const [formError, setFormError] = useState('')

  useEffect(() => {
    if (!showCreate || options.programs.length > 0) return undefined

    let active = true
    api('/admin/academic-data')
      .then((response) => {
        if (!active) return
        setOptions({
          programs: response.programs ?? [],
          lecturers: response.lecturers ?? [],
        })
        if (response.programs?.length) {
          setForm((current) => ({ ...current, id_prodi: String(response.programs[0].id_prodi) }))
        }
      })
      .catch(() => {})

    return () => { active = false }
  }, [showCreate, options.programs.length])

  async function createAccount(event) {
    event.preventDefault()
    setCreating(true)
    setFormError('')

    try {
      const response = await api('/admin/accounts', undefined, {
        method: 'POST',
        body: JSON.stringify({
          ...form,
          id_prodi: form.id_prodi ? Number(form.id_prodi) : null,
          id_dosen_wali: form.id_dosen_wali ? Number(form.id_dosen_wali) : null,
          angkatan: form.angkatan ? Number(form.angkatan) : null,
        }),
      })
      setForm(emptyAccount)
      setShowCreate(false)
      onCreated?.(response.account, response.message)
    } catch (reason) {
      setFormError(reason instanceof Error ? reason.message : 'Akun baru gagal dibuat.')
    } finally {
      setCreating(false)
    }
  }

  const filteredAccounts = useMemo(() => {
    const query = search.trim().toLowerCase()
    return accounts.filter((account) => {
      if (roleFilter !== 'all' && account.role !== roleFilter) return false
      if (!query) return true
      return `${account.nama_lengkap ?? ''} ${account.username} ${account.email}`.toLowerCase().includes(query)
    })
  }, [accounts, search, roleFilter])

  return (
    <section className="panel table-panel">
      <div className="panel-heading">
        <div>
          <h2>Akun pengguna</h2>
          <p>Tambah akun baru atau aktif/nonaktifkan akses tanpa menghapus riwayat akademik.</p>
        </div>
        <button type="button" className="btn btn-primary btn-sm" onClick={() => setShowCreate((open) => !open)}>
          <i className={`bi ${showCreate ? 'bi-x-lg' : 'bi-person-plus'} me-1`} />
          {showCreate ? 'Tutup form' : 'Tambah akun'}
        </button>
      </div>

      {showCreate && (
        <form className="staff-form-grid account-create-form mb-3 pb-3 border-bottom" onSubmit={createAccount}>
          {formError && <div className="alert alert-warning mb-0" style={{ gridColumn: '1 / -1' }} role="alert">{formError}</div>}
          <label>
            Role
            <select className="form-select" value={form.role} onChange={(e) => setForm((c) => ({ ...c, role: e.target.value }))}>
              <option value="mahasiswa">Mahasiswa</option>
              <option value="dosen">Dosen</option>
              <option value="admin">Admin</option>
            </select>
          </label>
          <label>
            {form.role === 'mahasiswa' ? 'NIM / Username' : 'Username'}
            <input className="form-control" required minLength="3" maxLength="60" value={form.username} onChange={(e) => setForm((c) => ({ ...c, username: e.target.value }))} />
          </label>
          <label>
            Nama lengkap
            <input className="form-control" required maxLength="120" value={form.nama_lengkap} onChange={(e) => setForm((c) => ({ ...c, nama_lengkap: e.target.value }))} />
          </label>
          <label>
            Email
            <input className="form-control" type="email" required value={form.email} onChange={(e) => setForm((c) => ({ ...c, email: e.target.value }))} />
          </label>
          <label>
            Kata sandi awal
            <PasswordInput
              value={form.password}
              onChange={(event) => setForm((current) => ({ ...current, password: event.target.value }))}
              autoComplete="new-password"
              required
              minLength="6"
            />
          </label>
          <label>
            Nomor HP
            <input className="form-control" maxLength="25" value={form.no_hp} onChange={(e) => setForm((c) => ({ ...c, no_hp: e.target.value }))} />
          </label>

          {form.role !== 'admin' && (
            <label>
              Program studi
              <select className="form-select" required value={form.id_prodi} onChange={(e) => setForm((c) => ({ ...c, id_prodi: e.target.value }))}>
                {options.programs.map((prodi) => (
                  <option key={prodi.id_prodi} value={prodi.id_prodi}>{prodi.jenjang} {prodi.nama_prodi}</option>
                ))}
                {options.programs.length === 0 && <option value="1">Program Studi 1</option>}
              </select>
            </label>
          )}

          {form.role === 'mahasiswa' && (
            <>
              <label>
                Angkatan
                <input className="form-control" type="number" min="2000" max="2100" required value={form.angkatan} onChange={(e) => setForm((c) => ({ ...c, angkatan: e.target.value }))} />
              </label>
              <label>
                Dosen wali
                <select className="form-select" value={form.id_dosen_wali} onChange={(e) => setForm((c) => ({ ...c, id_dosen_wali: e.target.value }))}>
                  <option value="">Belum ditetapkan</option>
                  {options.lecturers.map((lecturer) => (
                    <option key={lecturer.id_dosen} value={lecturer.id_dosen}>{lecturer.nama_lengkap}</option>
                  ))}
                </select>
              </label>
            </>
          )}

          {form.role === 'dosen' && (
            <label>
              NIDN
              <input className="form-control" maxLength="30" value={form.nidn} onChange={(e) => setForm((c) => ({ ...c, nidn: e.target.value }))} />
            </label>
          )}

          {form.role === 'admin' && (
            <label>
              Jabatan
              <input className="form-control" maxLength="80" value={form.jabatan} onChange={(e) => setForm((c) => ({ ...c, jabatan: e.target.value }))} placeholder="Administrator Akademik" />
            </label>
          )}

          <button className="btn btn-primary" type="submit" disabled={creating}>
            {creating ? 'Menyimpan…' : 'Buat akun'}
          </button>
        </form>
      )}

      <div className="section-toolbar accounts-toolbar">
        <div className="search-field">
          <i className="bi bi-search" />
          <input
            value={search}
            onChange={(event) => setSearch(event.target.value)}
            placeholder="Cari nama, username, atau email"
            aria-label="Cari akun pengguna"
          />
        </div>
        <div className="role-filter-group" role="group" aria-label="Filter role akun">
          {[
            ['all', 'Semua'],
            ['mahasiswa', 'Mahasiswa'],
            ['dosen', 'Dosen'],
            ['admin', 'Admin'],
          ].map(([key, label]) => (
            <button
              key={key}
              type="button"
              className={`quicknav-pill ${roleFilter === key ? 'active' : ''}`}
              onClick={() => setRoleFilter(key)}
            >
              {label}
            </button>
          ))}
        </div>
        <span className="result-count">{filteredAccounts.length} akun</span>
      </div>

      {filteredAccounts.length === 0 ? (
        <div className="empty-state"><strong>Tidak ada akun yang sesuai.</strong></div>
      ) : (
        <div className="table-responsive">
          <table className="table academic-table align-middle mb-0">
            <thead>
              <tr><th>PENGGUNA</th><th>ROLE</th><th>EMAIL</th><th>STATUS</th><th /></tr>
            </thead>
            <tbody>
              {filteredAccounts.map((account) => (
                <tr key={account.id_user}>
                  <td>
                    <strong>{account.nama_lengkap || account.username}</strong>
                    <span>{account.username}</span>
                  </td>
                  <td>{account.role}</td>
                  <td>{account.email}</td>
                  <td>
                    <span className={`status-pill ${account.is_active ? 'status-aktif' : 'status-nonaktif'}`}>
                      {account.is_active ? 'Aktif' : 'Nonaktif'}
                    </span>
                  </td>
                  <td className="text-end">
                    <button
                      type="button"
                      className={`btn btn-sm ${account.is_active ? 'btn-outline-danger' : 'btn-outline-success'}`}
                      disabled={busyId === account.id_user || (Number(account.id_user) === Number(currentUserId) && account.is_active)}
                      title={Number(account.id_user) === Number(currentUserId) ? 'Akun yang sedang digunakan tidak dapat dinonaktifkan.' : undefined}
                      onClick={() => onToggle(account)}
                    >
                      {busyId === account.id_user ? 'Menyimpan…' : account.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                    </button>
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
