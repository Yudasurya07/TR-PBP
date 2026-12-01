import { useState } from 'react'
import PasswordInput from './PasswordInput.jsx'

export default function LoginPage({ onLogin }) {
  const [username, setUsername] = useState('2310101001')
  const [password, setPassword] = useState('password')
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  async function submit(event) {
    event.preventDefault()
    setBusy(true)
    setError('')
    try {
      await onLogin(username, password)
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Tidak dapat masuk.')
    } finally {
      setBusy(false)
    }
  }

  return (
    <main className="login-shell">
      <section className="login-card">
        <div className="brand-mark brand-mark-large">S</div>
        <p className="eyebrow mt-4 mb-2">PORTAL AKADEMIK</p>
        <h1>Selamat datang</h1>
        <p className="text-secondary mb-4">Masuk untuk melihat informasi akademik Anda.</p>
        <form onSubmit={submit}>
          <label className="form-label" htmlFor="username">Nama pengguna atau email</label>
          <input
            id="username"
            className="form-control mb-3"
            autoComplete="username"
            value={username}
            onChange={(event) => setUsername(event.target.value)}
            required
          />
          <label className="form-label" htmlFor="password">Kata sandi</label>
          <PasswordInput
            id="password"
            className="form-control"
            containerClassName="mb-3"
            autoComplete="current-password"
            value={password}
            onChange={(event) => setPassword(event.target.value)}
            required
          />
          {error && <div className="alert alert-danger py-2" role="alert">{error}</div>}
          <button className="btn btn-primary w-100 login-button" disabled={busy}>
            {busy ? 'Memeriksa akun…' : 'Masuk'}
          </button>
        </form>
        <div className="login-note">
          <i className="bi bi-info-circle" />
          <div>
            <div>Mahasiswa: <strong>2310101001</strong> / <strong>password</strong></div>
            <div>Mahasiswa KRS: <strong>2310101002</strong> / <strong>password</strong></div>
            <div>Dosen: <strong>dosen</strong> / <strong>dosen12345</strong></div>
            <div>Admin: <strong>admin</strong> / <strong>admin12345</strong></div>
          </div>
        </div>
      </section>
      <div className="login-footer">Sistem Informasi Akademik · SIAKAD</div>
    </main>
  )
}