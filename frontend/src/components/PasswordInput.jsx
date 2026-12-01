import { useState } from 'react'

export default function PasswordInput({
  id,
  value,
  onChange,
  autoComplete = 'current-password',
  minLength,
  required = false,
  className = 'form-control',
  containerClassName = '',
}) {
  const [visible, setVisible] = useState(false)

  return (
    <div className={`password-field ${containerClassName}`.trim()}>
      <input
        id={id}
        className={className}
        type={visible ? 'text' : 'password'}
        autoComplete={autoComplete}
        minLength={minLength}
        required={required}
        value={value}
        onChange={onChange}
      />
      <button
        className="password-toggle"
        type="button"
        aria-label={visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
        aria-pressed={visible}
        onClick={() => setVisible((current) => !current)}
      >
        <i className={`bi ${visible ? 'bi-eye-slash' : 'bi-eye'}`} aria-hidden="true" />
      </button>
    </div>
  )
}
