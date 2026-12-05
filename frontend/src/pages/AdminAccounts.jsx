import { Fragment, useEffect, useState } from 'react'
import { api } from '../lib/api.js'
import PasswordInput from '../components/PasswordInput.jsx'

const emptyAccount = {
  role: 'mahasiswa',
  username: '',
  email: '',
  password: '',
  nama_lengkap: '',
  no_hp: '',
  id_prodi: '',
  id_dosen_wali: '',
  angkatan: String(new Date().getFullYear()),
  jenis_kelamin: 'L',
  nidn: '',
  nip: '',
  jabatan: '',
}

export default function AdminAccounts({ accounts, busyId, currentUserId, onToggle, onCreated, onUpdated }) {
  const [search, setSearch] = useState('')
  const [roleFilter, setRoleFilter] = useState('all')
  const [showCreate, setShowCreate] = useState(false)
  const [form, setForm] = useState(emptyAccount)
  const [options, setOptions] = useState({ programs: [], lecturers: [] })
  const [optionsLoaded, setOptionsLoaded] = useState(false)
  const [optionsError, setOptionsError] = useState('')
  const [creating, setCreating] = useState(false)
  const [formError, setFormError] = useState('')
  const [editingId, setEditingId] = useState(null)
  const [editForm, setEditForm] = useState(null)
  const [editError, setEditError] = useState('')
  const [savingEdit, setSavingEdit] = useState(false)
  const [serverAccounts, setServerAccounts] = useState(accounts)
  const [pagination, setPagination] = useState({ current_page: 1, per_page: 25, total: accounts.length, last_page: 1 })
  const [accountsLoading, setAccountsLoading] = useState(true)
  const [accountsError, setAccountsError] = useState('')
  const [page, setPage] = useState(1)
  const [perPage, setPerPage] = useState(25)
  const [listVersion, setListVersion] = useState(0)

  useEffect(() => {
    if ((!showCreate && editingId === null) || optionsLoaded) return undefined

    let active = true
    api('/admin/academic-data')
      .then((response) => {
        if (!active) return
        if (!Array.isArray(response.programs) || !Array.isArray(response.lecturers)) {
          throw new Error('Pilihan program studi dan dosen wali tidak tersedia.')
        }

        setOptions({
          programs: response.programs,
          lecturers: response.lecturers,
        })
        if (showCreate) {
          setForm((current) => ({
            ...current,
            id_prodi: response.programs.some((program) => String(program.id_prodi) === current.id_prodi)
              ? current.id_prodi
              : String(response.programs[0]?.id_prodi ?? ''),
          }))
        }
      })
      .catch((reason) => {
        if (active) {
          setOptionsError(reason instanceof Error ? reason.message : 'Pilihan program studi dan dosen wali gagal dimuat.')
        }
      })
      .finally(() => {
        if (active) {
          setOptionsLoaded(true)
        }
      })

    return () => { active = false }
  }, [showCreate, editingId, optionsLoaded])

  useEffect(() => {
    let active = true
    const query = new URLSearchParams({
      page: String(page),
      per_page: String(perPage),
      search,
      role: roleFilter,
    })
    const timer = window.setTimeout(() => {
      api(`/admin/accounts?${query}`)
        .then((response) => {
          if (!Array.isArray(response.data) || !response.pagination) {
            throw new Error('Daftar akun memiliki format yang tidak valid.')
          }
          if (active) {
            setServerAccounts(response.data)
            setPagination(response.pagination)
            setPage(response.pagination.current_page)
            setAccountsError('')
          }
        })
        .catch((reason) => {
          if (active) setAccountsError(reason instanceof Error ? reason.message : 'Daftar akun gagal dimuat.')
        })
        .finally(() => {
          if (active) setAccountsLoading(false)
        })
    }, 200)

    return () => {
      active = false
      window.clearTimeout(timer)
    }
  }, [page, perPage, search, roleFilter, listVersion])

  const optionsLoading = (showCreate || editingId !== null) && !optionsLoaded && !optionsError

  function retryOptions() {
    setOptions({ programs: [], lecturers: [] })
    setOptionsError('')
    setOptionsLoaded(false)
  }

  function beginEdit(account) {
    const profile = account.student_profile
    if (!profile) {
      setEditingId(account.id_user)
      setEditForm(null)
      setEditError('Data profil mahasiswa tidak tersedia. Muat ulang daftar akun lalu coba lagi.')
      return
    }

    setShowCreate(false)
    setEditingId(account.id_user)
    setEditError('')
    setEditForm({
      email: account.email ?? '',
      no_hp: profile.no_hp ?? '',
      alamat: profile.alamat ?? '',
      id_prodi: String(profile.id_prodi ?? ''),
      id_dosen_wali: profile.id_dosen_wali ? String(profile.id_dosen_wali) : '',
      angkatan: String(profile.angkatan ?? ''),
      jenis_kelamin: profile.jenis_kelamin ?? 'L',
    })
  }

  async function saveStudentProfile(event) {
    event.preventDefault()
    if (!editForm || editingId === null) return
    if (!window.confirm('Simpan perubahan profil mahasiswa dan penugasan dosen wali?')) return

    setSavingEdit(true)
    setEditError('')
    try {
      const response = await api(`/admin/accounts/${editingId}/profile`, undefined, {
        method: 'PATCH',
        body: JSON.stringify({
          ...editForm,
          id_prodi: Number(editForm.id_prodi),
          id_dosen_wali: editForm.id_dosen_wali ? Number(editForm.id_dosen_wali) : null,
          angkatan: Number(editForm.angkatan),
        }),
      })
      onUpdated?.(response.account, response.message)
      setEditingId(null)
      setEditForm(null)
      setAccountsLoading(true)
      setListVersion((version) => version + 1)
    } catch (reason) {
      setEditError(reason instanceof Error ? reason.message : 'Profil mahasiswa gagal diperbarui.')
    } finally {
      setSavingEdit(false)
    }
  }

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
      setAccountsLoading(true)
      setPage(1)
      setListVersion((version) => version + 1)
    } catch (reason) {
      setFormError(reason instanceof Error ? reason.message : 'Akun baru gagal dibuat.')
    } finally {
      setCreating(false)
    }
  }

  const canCreateAccount = form.role === 'admin'
    || (optionsLoaded && !optionsLoading && !optionsError && options.programs.length > 0)

  return (
    <section className="panel table-panel">
      <div className="panel-heading">
        <div>
          <h2>Akun pengguna</h2>
          <p>Tambah akun baru atau aktif/nonaktifkan akses tanpa menghapus riwayat akademik.</p>
        </div>
        <button type="button" className="btn btn-primary btn-sm" onClick={() => {
          setEditingId(null)
          setEditForm(null)
          setShowCreate((open) => !open)
        }}>
          <i className={`bi ${showCreate ? 'bi-x-lg' : 'bi-person-plus'} me-1`} />
          {showCreate ? 'Tutup form' : 'Tambah akun'}
        </button>
      </div>

      {showCreate && (
        <form className="staff-form-grid account-create-form mb-3 pb-3 border-bottom" onSubmit={createAccount}>
          {formError && <div className="alert alert-warning mb-0" style={{ gridColumn: '1 / -1' }} role="alert">{formError}</div>}
          {form.role !== 'admin' && optionsError && (
            <div className="alert alert-warning mb-0" style={{ gridColumn: '1 / -1' }} role="alert">
              <span>{optionsError}</span>
              <button type="button" className="btn btn-sm btn-outline-warning ms-2" onClick={retryOptions}>
                Coba muat ulang
              </button>
            </div>
          )}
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
              <select
                className="form-select"
                required
                value={form.id_prodi}
                disabled={optionsLoading || Boolean(optionsError) || options.programs.length === 0}
                onChange={(e) => setForm((c) => ({ ...c, id_prodi: e.target.value }))}
              >
                <option value="">{optionsLoading ? 'Memuat program studi…' : 'Pilih program studi'}</option>
                {options.programs.map((prodi) => (
                  <option key={prodi.id_prodi} value={prodi.id_prodi}>{prodi.jenjang} {prodi.nama_prodi}</option>
                ))}
              </select>
              {optionsLoaded && !optionsLoading && !optionsError && options.programs.length === 0 && (
                <small className="text-danger">Belum ada program studi. Tambahkan data program studi sebelum membuat akun.</small>
              )}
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
                  {optionsLoaded && !optionsError && options.lecturers.length === 0 && (
                    <option value="" disabled>Tidak ada dosen aktif tersedia</option>
                  )}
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

          <button className="btn btn-primary" type="submit" disabled={creating || !canCreateAccount}>
            {creating ? 'Menyimpan…' : 'Buat akun'}
          </button>
        </form>
      )}

      <div className="section-toolbar accounts-toolbar">
        <div className="search-field">
          <i className="bi bi-search" />
          <input
            value={search}
            onChange={(event) => { setAccountsLoading(true); setSearch(event.target.value); setPage(1) }}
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
              onClick={() => { setAccountsLoading(true); setRoleFilter(key); setPage(1) }}
            >
              {label}
            </button>
          ))}
        </div>
        <label className="result-count">
          <span className="visually-hidden">Jumlah akun per halaman</span>
          <select className="form-select form-select-sm d-inline-block ms-2" style={{ width: 'auto' }} value={perPage} onChange={(event) => { setAccountsLoading(true); setPerPage(Number(event.target.value)); setPage(1) }}>
            {[10, 25, 50, 100].map((count) => <option key={count} value={count}>{count} per halaman</option>)}
          </select>
        </label>
        <span className="result-count">{pagination.total} akun</span>
      </div>

      {accountsError && <div className="alert alert-warning" role="alert">{accountsError}</div>}
      {accountsLoading ? (
        <div className="loading-panel"><div className="spinner-border text-primary" role="status" /><span>Memuat akun…</span></div>
      ) : serverAccounts.length === 0 ? (
        <div className="empty-state"><strong>Tidak ada akun yang sesuai.</strong></div>
      ) : (
        <div className="table-responsive">
          <table className="table academic-table align-middle mb-0">
            <thead>
              <tr><th>PENGGUNA</th><th>ROLE</th><th>EMAIL</th><th>STATUS</th><th /></tr>
            </thead>
            <tbody>
              {serverAccounts.map((account) => (
                <Fragment key={account.id_user}>
                  <tr>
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
                      {account.role === 'mahasiswa' && (
                        <button
                          type="button"
                          className="btn btn-sm btn-outline-primary me-2"
                          onClick={() => editingId === account.id_user
                            ? (setEditingId(null), setEditForm(null))
                            : beginEdit(account)}
                        >
                          {editingId === account.id_user ? 'Tutup edit' : 'Edit profil'}
                        </button>
                      )}
                      <button
                        type="button"
                        className={`btn btn-sm ${account.is_active ? 'btn-outline-danger' : 'btn-outline-success'}`}
                        disabled={busyId === account.id_user || (Number(account.id_user) === Number(currentUserId) && account.is_active)}
                        title={Number(account.id_user) === Number(currentUserId) ? 'Akun yang sedang digunakan tidak dapat dinonaktifkan.' : undefined}
                        onClick={async () => {
                          const updated = await onToggle(account)
                          if (updated) {
                            setAccountsLoading(true)
                            setListVersion((version) => version + 1)
                          }
                        }}
                      >
                        {busyId === account.id_user ? 'Menyimpan…' : account.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                      </button>
                    </td>
                  </tr>
                  {editingId === account.id_user && (
                    <tr>
                      <td colSpan="5">
                        <form className="staff-form-grid account-create-form py-3" onSubmit={saveStudentProfile}>
                          {editError && <div className="alert alert-warning mb-0" style={{ gridColumn: '1 / -1' }} role="alert">{editError}</div>}
                          {optionsError && (
                            <div className="alert alert-warning mb-0" style={{ gridColumn: '1 / -1' }} role="alert">
                              <span>{optionsError}</span>
                              <button type="button" className="btn btn-sm btn-outline-warning ms-2" onClick={retryOptions}>Coba muat ulang</button>
                            </div>
                          )}
                          {editForm && (
                            <>
                              <label>
                                Email
                                <input className="form-control" type="email" required maxLength="120" value={editForm.email} onChange={(event) => setEditForm((current) => ({ ...current, email: event.target.value }))} />
                              </label>
                              <label>
                                Nomor HP
                                <input className="form-control" maxLength="25" value={editForm.no_hp} onChange={(event) => setEditForm((current) => ({ ...current, no_hp: event.target.value }))} />
                              </label>
                              <label>
                                Alamat
                                <input className="form-control" maxLength="255" value={editForm.alamat} onChange={(event) => setEditForm((current) => ({ ...current, alamat: event.target.value }))} />
                              </label>
                              <label>
                                Program studi
                                <select className="form-select" required value={editForm.id_prodi} disabled={optionsLoading || Boolean(optionsError)} onChange={(event) => setEditForm((current) => ({ ...current, id_prodi: event.target.value }))}>
                                  <option value="">Pilih program studi</option>
                                  {options.programs.map((program) => (
                                    <option key={program.id_prodi} value={program.id_prodi}>{program.jenjang} {program.nama_prodi}</option>
                                  ))}
                                </select>
                              </label>
                              <label>
                                Angkatan
                                <input className="form-control" type="number" min="2000" max="2100" required value={editForm.angkatan} onChange={(event) => setEditForm((current) => ({ ...current, angkatan: event.target.value }))} />
                              </label>
                              <label>
                                Dosen wali
                                <select className="form-select" value={editForm.id_dosen_wali} disabled={optionsLoading || Boolean(optionsError)} onChange={(event) => setEditForm((current) => ({ ...current, id_dosen_wali: event.target.value }))}>
                                  <option value="">Belum ditetapkan</option>
                                  {options.lecturers.map((lecturer) => (
                                    <option key={lecturer.id_dosen} value={lecturer.id_dosen}>{lecturer.nama_lengkap}</option>
                                  ))}
                                </select>
                              </label>
                              <label>
                                Jenis kelamin
                                <select className="form-select" required value={editForm.jenis_kelamin} onChange={(event) => setEditForm((current) => ({ ...current, jenis_kelamin: event.target.value }))}>
                                  <option value="L">Laki-laki</option>
                                  <option value="P">Perempuan</option>
                                </select>
                              </label>
                            </>
                          )}
                          <div className="d-flex gap-2 align-items-end">
                            <button className="btn btn-primary" type="submit" disabled={!editForm || savingEdit || optionsLoading || Boolean(optionsError) || options.programs.length === 0}>
                              {savingEdit ? 'Menyimpan…' : 'Simpan perubahan'}
                            </button>
                            <button className="btn btn-outline-secondary" type="button" onClick={() => { setEditingId(null); setEditForm(null) }}>Batal</button>
                          </div>
                        </form>
                      </td>
                    </tr>
                  )}
                </Fragment>
              ))}
            </tbody>
          </table>
        </div>
      )}
      <div className="d-flex justify-content-between align-items-center mt-3">
        <span className="result-count">Halaman {pagination.current_page} dari {pagination.last_page}</span>
        <div className="d-flex gap-2">
          <button type="button" className="btn btn-sm btn-outline-secondary" disabled={accountsLoading || page <= 1} onClick={() => { setAccountsLoading(true); setPage((current) => current - 1) }}>Sebelumnya</button>
          <button type="button" className="btn btn-sm btn-outline-secondary" disabled={accountsLoading || page >= pagination.last_page} onClick={() => { setAccountsLoading(true); setPage((current) => current + 1) }}>Berikutnya</button>
        </div>
      </div>
    </section>
  )
}
