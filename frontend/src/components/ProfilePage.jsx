import { useEffect, useState } from 'react'
import { api, readableStatus } from '../lib/api.js'
import PasswordInput from './PasswordInput.jsx'

export default function ProfilePage({ onUserUpdated }) {
  const [data, setData] = useState(null)
  const [email, setEmail] = useState('')
  const [phone, setPhone] = useState('')
  const [address, setAddress] = useState('')
  const [currentPassword, setCurrentPassword] = useState('')
  const [newPassword, setNewPassword] = useState('')
  const [confirmPassword, setConfirmPassword] = useState('')
  const [loading, setLoading] = useState(true)
  const [busy, setBusy] = useState('')
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')

  useEffect(() => {
    let active = true
    api('/profile')
      .then((response) => {
        if (!active) return
        setData(response)
        setEmail(response.user?.email ?? '')
        setPhone(response.profile?.no_hp ?? '')
        setAddress(response.profile?.alamat ?? '')
      })
      .catch((reason) => {
        if (active) setError(reason instanceof Error ? reason.message : 'Profil gagal dimuat.')
      })
      .finally(() => {
        if (active) setLoading(false)
      })

    return () => { active = false }
  }, [])

  async function saveProfile(event) {
    event.preventDefault()
    setBusy('profile')
    setError('')
    setMessage('')

    try {
      const response = await api('/profile', undefined, {
        method: 'PATCH',
        body: JSON.stringify({
          email,
          no_hp: phone,
          ...(data?.user?.role === 'mahasiswa' ? { alamat: address } : {}),
        }),
      })
      setData({ user: response.user, profile: response.profile })
      onUserUpdated?.(response.user)
      setMessage(response.message)
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Profil gagal diperbarui.')
    } finally {
      setBusy('')
    }
  }

  async function savePassword(event) {
    event.preventDefault()
    setBusy('password')
    setError('')
    setMessage('')

    try {
      const response = await api('/profile/password', undefined, {
        method: 'PUT',
        body: JSON.stringify({
          current_password: currentPassword,
          password: newPassword,
          password_confirmation: confirmPassword,
        }),
      })
      setCurrentPassword('')
      setNewPassword('')
      setConfirmPassword('')
      setMessage(response.message)
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Kata sandi gagal diperbarui.')
    } finally {
      setBusy('')
    }
  }

  if (loading) {
    return <div className="loading-panel"><div className="spinner-border text-primary" role="status" /><span>Memuat profil akun…</span></div>
  }

  const user = data?.user
  const profile = data?.profile

  return (
    <section>
      <div className="page-heading">
        <div>
          <p className="eyebrow">AKUN PENGGUNA</p>
          <h1>Profil &amp; keamanan</h1>
          <p className="heading-subtitle">Perbarui informasi kontak dan kata sandi akun Anda.</p>
        </div>
      </div>

      {error && <div className="alert alert-warning" role="alert">{error}</div>}
      {message && <div className="alert alert-success" role="status">{message}</div>}

      <div className="profile-grid">
        <section className="panel table-panel">
          <div className="panel-heading">
            <div>
              <h2>Informasi akun</h2>
              <p>Username: <strong>{user?.username}</strong> · Role: <strong>{readableStatus(user?.role)}</strong></p>
            </div>
          </div>

          <div className="profile-summary-rows">
            <div><span>Nama lengkap</span><strong>{profile?.nama_lengkap ?? user?.username}</strong></div>
            {profile?.nim && <div><span>NIM</span><strong>{profile.nim}</strong></div>}
            {profile?.nidn && <div><span>NIDN</span><strong>{profile.nidn}</strong></div>}
            {profile?.jabatan && <div><span>Jabatan</span><strong>{profile.jabatan}</strong></div>}
          </div>

          <form className="profile-form" onSubmit={saveProfile}>
            <label>
              Email
              <input className="form-control" type="email" required value={email} onChange={(event) => setEmail(event.target.value)} />
            </label>
            <label>
              Nomor HP
              <input className="form-control" maxLength="25" value={phone} onChange={(event) => setPhone(event.target.value)} placeholder="08..." />
            </label>
            {user?.role === 'mahasiswa' && (
              <label>
                Alamat
                <textarea className="form-control" rows="2" maxLength="255" value={address} onChange={(event) => setAddress(event.target.value)} />
              </label>
            )}
            <div className="lecturer-row-actions">
              <button className="btn btn-primary btn-sm" type="submit" disabled={busy !== ''}>
                {busy === 'profile' ? 'Menyimpan…' : 'Simpan profil'}
              </button>
            </div>
          </form>
        </section>

        <section className="panel table-panel">
          <div className="panel-heading">
            <div>
              <h2>Ubah kata sandi</h2>
              <p>Gunakan minimal 6 karakter untuk kata sandi baru.</p>
            </div>
          </div>
          <form className="profile-form" onSubmit={savePassword}>
            <label>
              Kata sandi saat ini
              <PasswordInput
                value={currentPassword}
                onChange={(event) => setCurrentPassword(event.target.value)}
                autoComplete="current-password"
                required
              />
            </label>
            <label>
              Kata sandi baru
              <PasswordInput
                value={newPassword}
                onChange={(event) => setNewPassword(event.target.value)}
                autoComplete="new-password"
                minLength="6"
                required
              />
            </label>
            <label>
              Konfirmasi kata sandi baru
              <PasswordInput
                value={confirmPassword}
                onChange={(event) => setConfirmPassword(event.target.value)}
                autoComplete="new-password"
                minLength="6"
                required
              />
            </label>
            <div className="lecturer-row-actions">
              <button className="btn btn-outline-primary btn-sm" type="submit" disabled={busy !== ''}>
                {busy === 'password' ? 'Memperbarui…' : 'Ubah kata sandi'}
              </button>
            </div>
          </form>
        </section>
      </div>
    </section>
  )
}
