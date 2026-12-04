import { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { ApiError } from '../api/client'
import { sendEmailCode, verifyEmail } from '../api/me'

const ERRORS = {
  400: 'รหัสไม่ถูกต้องหรือหมดอายุ ถ้ากรอกผิดหลายครั้งให้ขอรหัสใหม่',
  429: 'เพิ่งส่งรหัสไป รอสักครู่แล้วค่อยขอใหม่',
  503: 'ส่งอีเมลไม่สำเร็จในตอนนี้ กรุณาลองใหม่ภายหลัง',
}

export default function VerifyEmailPage({ user, onVerified }) {
  const navigate = useNavigate()
  const [code, setCode] = useState('')
  const [message, setMessage] = useState('')
  const [notice, setNotice] = useState('')
  const [busy, setBusy] = useState(false)
  const [cooldown, setCooldown] = useState(0)

  useEffect(() => {
    if (cooldown <= 0) return undefined
    const timer = setTimeout(() => setCooldown(cooldown - 1), 1000)
    return () => clearTimeout(timer)
  }, [cooldown])

  if (user?.email_verified) {
    return (
      <main className="shell page-shell">
        <section className="card">
          <h1>ยืนยันอีเมลแล้ว</h1>
          <p>โพสต์หาทีมและสมัครเข้าทีมได้เลย</p>
        </section>
      </main>
    )
  }

  async function resend() {
    setMessage('')
    setNotice('')
    try {
      const result = await sendEmailCode()
      setNotice('ส่งรหัสใหม่แล้ว ตรวจกล่องจดหมาย (และโฟลเดอร์สแปม)')
      setCooldown(result.resend_after)
    } catch (error) {
      setMessage(ERRORS[error instanceof ApiError ? error.status : 0] ?? 'ขอรหัสไม่สำเร็จ กรุณาลองใหม่')
      if (error instanceof ApiError && error.status === 429) setCooldown(60)
    }
  }

  async function submit(event) {
    event.preventDefault()
    setBusy(true)
    setMessage('')
    try {
      const updated = await verifyEmail(code)
      onVerified(updated)
      navigate('/')
    } catch (error) {
      setMessage(ERRORS[error instanceof ApiError ? error.status : 0] ?? 'ยืนยันไม่สำเร็จ กรุณาลองใหม่')
    } finally {
      setBusy(false)
    }
  }

  return (
    <main className="shell page-shell">
      <section className="card">
        <h1>ยืนยันอีเมล</h1>
        <p>เราส่งรหัส 6 หลักไปที่ {user?.email ?? 'อีเมลของคุณ'} แล้ว รหัสใช้ได้ 15 นาที</p>
        {message && <div className="alert" role="alert">{message}</div>}
        {notice && <div className="alert alert-success" role="status">{notice}</div>}
        <form onSubmit={submit}>
          <label className="field">
            <span>รหัสยืนยัน</span>
            <input
              name="code"
              value={code}
              onChange={(event) => setCode(event.target.value.replace(/\D/g, '').slice(0, 6))}
              inputMode="numeric"
              autoComplete="one-time-code"
              pattern="\d{6}"
              required
            />
          </label>
          <div className="form-actions">
            <button className="button" type="submit" disabled={busy || code.length !== 6}>
              {busy ? 'กำลังตรวจสอบ…' : 'ยืนยัน'}
            </button>
            <button className="button secondary" type="button" onClick={resend} disabled={cooldown > 0}>
              {cooldown > 0 ? `ขอรหัสใหม่ได้ใน ${cooldown} วินาที` : 'ส่งรหัสอีกครั้ง'}
            </button>
          </div>
        </form>
      </section>
    </main>
  )
}
