import { useState } from 'react'
import PasswordInput from './PasswordInput.jsx'
import { api } from '../lib/api.js'

export default function LoginPage({ onLogin }) {
  const [resetToken] = useState(() => new URLSearchParams(window.location.search).get('token') || '')
  const [mode, setMode] = useState(() => (new URLSearchParams(window.location.search).has('token') ? 'reset' : 'login'))
  const [username, setUsername] = useState('2310101001')
  const [password, setPassword] = useState('password')
  const [email, setEmail] = useState('')
  const [newPassword, setNewPassword] = useState('')
  const [passwordConfirmation, setPasswordConfirmation] = useState('')
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')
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

  async function requestReset(event) {
    event.preventDefault()
    setBusy(true)
    setError('')
    setMessage('')
    try {
      const response = await api('/password/forgot', undefined, {
        method: 'POST',
        body: JSON.stringify({ email }),
      })
      setMessage(response.message)
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Permintaan reset kata sandi gagal.')
    } finally {
      setBusy(false)
    }
  }

  async function resetPassword(event) {
    event.preventDefault()
    setBusy(true)
    setError('')
    setMessage('')
    try {
      const response = await api('/password/reset', undefined, {
        method: 'POST',
        body: JSON.stringify({
          token: resetToken,
          password: newPassword,
          password_confirmation: passwordConfirmation,
        }),
      })
      setMessage(response.message)
      setMode('login')
      window.history.replaceState(null, '', window.location.pathname)
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Kata sandi gagal direset.')
    } finally {
      setBusy(false)
    }
  }

  return (
    <main className="login-shell">
      <section className="login-card">
        <div className="brand-mark brand-mark-large">S</div>
        <p className="eyebrow mt-4 mb-2">PORTAL AKADEMIK</p>
        <h1>{mode === 'reset' ? 'Atur kata sandi baru' : mode === 'forgot' ? 'Lupa kata sandi?' : 'Selamat datang'}</h1>
        <p className="text-secondary mb-4">
          {mode === 'reset'
            ? 'Buat kata sandi baru untuk akun Anda.'
            : mode === 'forgot'
              ? 'Masukkan email akun. Jika terdaftar, instruksi reset akan dikirim.'
              : 'Masuk untuk melihat informasi akademik Anda.'}
        </p>
        {mode === 'login' && (
          <form onSubmit={submit}>
            <label className="form-label" htmlFor="username">Nama pengguna atau email</label>
            <input id="username" className="form-control mb-3" autoComplete="username" value={username} onChange={(event) => setUsername(event.target.value)} required />
            <label className="form-label" htmlFor="password">Kata sandi</label>
            <PasswordInput id="password" className="form-control" containerClassName="mb-3" autoComplete="current-password" value={password} onChange={(event) => setPassword(event.target.value)} required />
            {error && <div className="alert alert-danger py-2" role="alert">{error}</div>}
            {message && <div className="alert alert-success py-2" role="status">{message}</div>}
            <button className="btn btn-primary w-100 login-button" disabled={busy}>{busy ? 'Memeriksa akun…' : 'Masuk'}</button>
            <button className="btn btn-link w-100 mt-2" type="button" onClick={() => { setMode('forgot'); setError(''); setMessage('') }}>Lupa kata sandi?</button>
          </form>
        )}
        {mode === 'forgot' && (
          <form onSubmit={requestReset}>
            <label className="form-label" htmlFor="reset-email">Email akun</label>
            <input id="reset-email" className="form-control mb-3" type="email" autoComplete="email" value={email} onChange={(event) => setEmail(event.target.value)} required />
            {error && <div className="alert alert-danger py-2" role="alert">{error}</div>}
            {message && <div className="alert alert-success py-2" role="status">{message}</div>}
            <button className="btn btn-primary w-100 login-button" disabled={busy}>{busy ? 'Mengirim…' : 'Kirim instruksi reset'}</button>
            <button className="btn btn-link w-100 mt-2" type="button" onClick={() => { setMode('login'); setError(''); setMessage('') }}>Kembali ke login</button>
          </form>
        )}
        {mode === 'reset' && (
          <form onSubmit={resetPassword}>
            <label className="form-label" htmlFor="new-password">Kata sandi baru</label>
            <PasswordInput id="new-password" className="form-control" containerClassName="mb-3" autoComplete="new-password" minLength="6" value={newPassword} onChange={(event) => setNewPassword(event.target.value)} required />
            <label className="form-label" htmlFor="password-confirmation">Ulangi kata sandi baru</label>
            <PasswordInput id="password-confirmation" className="form-control" containerClassName="mb-3" autoComplete="new-password" minLength="6" value={passwordConfirmation} onChange={(event) => setPasswordConfirmation(event.target.value)} required />
            {error && <div className="alert alert-danger py-2" role="alert">{error}</div>}
            <button className="btn btn-primary w-100 login-button" disabled={busy || !resetToken}>{busy ? 'Menyimpan…' : 'Simpan kata sandi baru'}</button>
            {!resetToken && <div className="alert alert-warning mt-3" role="alert">Tautan reset tidak valid. Minta tautan baru.</div>}
          </form>
        )}
        {mode === 'login' && (
          <div className="login-note">
            <i className="bi bi-info-circle" />
            <div>
              <div>Mahasiswa: <strong>2310101001</strong> / <strong>password</strong></div>
              <div>Mahasiswa KRS: <strong>2310101002</strong> / <strong>password</strong></div>
              <div>Dosen: <strong>dosen</strong> / <strong>dosen12345</strong></div>
              <div>Admin: <strong>admin</strong> / <strong>admin12345</strong></div>
            </div>
          </div>
        )}
      </section>
      <div className="login-footer">Sistem Informasi Akademik · SIAKAD</div>
    </main>
  )
}