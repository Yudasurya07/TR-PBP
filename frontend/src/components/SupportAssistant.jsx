import { useEffect, useRef, useState } from 'react'

const suggestedQuestionsByRole = {
  umum: [
    'Saya tidak bisa masuk, harus bagaimana?',
    'Bagaimana cara ambil mata kuliah?',
    'Cara melihat tagihan dan mengunduh nota?',
  ],
  mahasiswa: [
    'Syarat ambil KRS apa?',
    'Mau tambah atau drop kelas, lewat mana?',
    'Cara cek tagihan dan pembayaran?',
    'Gimana unduh nota PDF?',
    'Cara lihat transkrip nilai?',
    'Bagaimana mengajukan cuti kuliah?',
  ],
  dosen: [
    'Bagaimana menyetujui pengajuan KRS?',
    'Cara mengajukan perubahan KRS?',
    'Bagaimana mengisi nilai mahasiswa?',
    'Cara mencatat presensi kelas?',
    'Di mana melihat bimbingan TA?',
    'Bagaimana mengatur jadwal sidang?',
  ],
  admin: [
    'Bagaimana mengaktifkan atau menonaktifkan akun?',
    'Cara membuka periode KRS?',
    'Bagaimana menambah penawaran kelas?',
    'Di mana memproses pengajuan cuti?',
    'Cara memeriksa bukti pembayaran?',
    'Bagaimana menjadwalkan sidang TA?',
  ],
}

function normalizeQuestion(question) {
  return question
    .toLocaleLowerCase('id-ID')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/[^a-z0-9\s]/g, ' ')
    .replace(/\s+/g, ' ')
    .trim()
}

function followUpQuestions(question, roleLabel) {
  const text = normalizeQuestion(question)

  if (/krs|mata kuliah|ambil kelas|kelas/.test(text)) {
    return roleLabel === 'Portal dosen'
      ? ['Bagaimana cara menolak pengajuan?', 'Di mana dosen melihat mahasiswa bimbingan?', 'Perubahan KRS bisa dikirim mahasiswa?']
      : ['Apa syarat pengajuan KRS?', 'Bagaimana cara tambah atau drop kelas?', 'Kapan periode KRS ditutup?']
  }
  if (/bayar|pembayaran|tagihan|nota|invoice|rekening|virtual account|qr/.test(text)) {
    return ['Berapa tagihan yang tersisa?', 'Bagaimana cara mengunggah bukti?', 'Di mana unduh nota PDF?', 'Apakah rekening ini nyata?']
  }
  if (/nilai|khs|transkrip|ipk/.test(text)) {
    return roleLabel === 'Portal dosen'
      ? ['Bagaimana mengunci nilai?', 'Cara menghitung nilai otomatis?', 'Nilai siapa saja yang sudah selesai?']
      : ['Cara melihat transkrip?', 'Nilai mana yang sudah diterbitkan?', 'Bagaimana cara unduh KHS?']
  }
  if (/presensi|absen|kehadiran/.test(text)) {
    return roleLabel === 'Portal dosen'
      ? ['Cara membuat pertemuan?', 'Bagaimana mengisi daftar hadir?', 'Apakah kehadiran bisa diedit?']
      : ['Berapa persentase kehadiran saya?', 'Syarat kehadiran UAS?', 'Di mana materi pertemuan?']
  }
  if (/cuti/.test(text)) {
    return roleLabel === 'Portal admin'
      ? ['Bagaimana menolak pengajuan cuti?', 'Di mana status cuti mahasiswa?', 'Apakah dosen wali ikut menyetujui?']
      : ['Dokumen apa yang diperlukan?', 'Berapa lama cuti diproses?', 'Bagaimana memantau status cuti?']
  }
  if (/tugas akhir|skripsi|bimbingan|sidang|yudisium/.test(text)) {
    return roleLabel === 'Portal dosen'
      ? ['Di mana daftar mahasiswa bimbingan?', 'Cara mencatat catatan konsultasi?', 'Bagaimana jadwal sidang diatur?']
      : ['Apa syarat mengajukan TA?', 'Siapa dosen pembimbing saya?', 'Bagaimana melihat jadwal sidang?']
  }
  if (/akun|profil|password|kata sandi|login/.test(text)) {
    return roleLabel === 'Portal admin'
      ? ['Cara menambah akun baru?', 'Bagaimana menonaktifkan akun?', 'Siapa yang bisa membuat akun dosen?']
      : ['Cara ganti kata sandi?', 'Bagaimana memperbarui nomor HP?', 'Kalau lupa password, ke mana?']
  }

  return roleLabel === 'Portal admin'
    ? ['Cara mengatur periode akademik?', 'Bagaimana menambah kelas?', 'Di mana memproses pembayaran?']
    : ['Pertanyaan lain tentang KRS?', 'Tanya tagihan atau pembayaran', 'Tanya nilai atau presensi']
}

function answerQuestion(question, roleLabel) {
  const text = normalizeQuestion(question)

  if (/(nota|invoice|kwitansi|kuitansi|struk)/.test(text)) {
    return 'Bisa. Buka menu Keuangan, lalu pilih “Unduh nota invoice (PDF)” di tagihan yang ingin Anda simpan. File PDF hanya bisa diakses oleh pemilik tagihan.'
  }

  if (/(profil|data diri|ubah email|ganti email|nomor hp|nomor telepon|ganti password|ubah password|ganti kata sandi)/.test(text)) {
    return 'Kalau sudah masuk, buka menu Profil & Akun untuk memperbarui email, nomor HP, atau kata sandi. Perubahan data akun akan tersimpan setelah Anda menekan tombol simpan.'
  }

  if (/(password|kata sandi|lupa login|lupa password|lupa kata sandi|gagal masuk|tidak bisa login|tidak bisa masuk|akun terkunci|reset password)/.test(text)) {
    return 'Wah, kalau belum bisa masuk, pastikan nama pengguna dan kata sandinya sudah benar. Kalau Anda lupa kata sandi atau akun tetap tidak bisa dibuka, hubungi administrator akademik untuk dibantu.'
  }

  if (/(bayar|pembayaran|transfer|virtual account|rekening|qr|tagihan|cicilan|konfirmasi bayar)/.test(text)) {
    return 'Untuk melihat tagihan dan riwayat pembayaran, buka menu Keuangan. Pilih “Lanjutkan pembayaran” untuk mengirim pembayaran beserta bukti transfer. Catatan: rekening, VA, dan QR di aplikasi ini masih simulasi, jadi jangan dipakai untuk transfer sungguhan.'
  }

  if (/(kprs|perubahan krs|tambah kelas|drop kelas|hapus kelas|ganti kelas)/.test(text)) {
    return roleLabel === 'Portal dosen'
      ? 'Pengajuan perubahan KRS mahasiswa bimbingan ada di bagian Persetujuan KRS. Buka pengajuannya, periksa kelas dan alasannya, lalu setujui atau tolak dengan catatan.'
      : 'Kalau KRS Anda sudah disetujui, buka menu Perkuliahan lalu bagian Perubahan KRS (KPRS). Di sana Anda bisa mengajukan tambah atau drop kelas selama pengajuan masih diizinkan.'
  }

  if (/(krs|ambil mata kuliah|ambil kelas|registrasi mata kuliah|pilih mata kuliah|isi krs)/.test(text)) {
    return roleLabel === 'Portal dosen'
      ? 'Buka Persetujuan KRS untuk melihat pengajuan mahasiswa bimbingan. Pilih pengajuan, tinjau kelasnya, lalu berikan keputusan dan catatan.'
      : 'Coba cek menu Ambil mata kuliah. Menu itu tersedia saat status Anda aktif, periode KRS sedang dibuka, dan belum ada pengajuan untuk semester tersebut. Setelah memilih kelas, kirim pengajuan agar ditinjau dosen wali.'
  }

  if (/(nilai|grade|hasil studi|ipk|khs|transkrip|nilai saya|kartu hasil studi)/.test(text)) {
    return roleLabel === 'Portal dosen'
      ? 'Buka menu Nilai, pilih kelas, lalu isi nilai mahasiswa. Anda juga bisa memakai Hitung otomatis sebelum menyimpan. Nilai yang sudah dikunci tidak dapat diubah.'
      : 'Buka menu Nilai untuk melihat hasil studi semester ini. Untuk melihat nilai dari semester lain, pilih tab Transkrip; KHS semester juga tersedia untuk diunduh dalam PDF.'
  }

  if (/(presensi|absen|kehadiran|tidak hadir|daftar hadir)/.test(text)) {
    return roleLabel === 'Portal dosen'
      ? 'Buka menu Presensi, pilih kelas, lalu catat pertemuannya. Setelah itu Anda bisa mengisi dan menyimpan kehadiran mahasiswa.'
      : 'Buka menu Presensi untuk melihat rekap kehadiran dan materi tiap pertemuan. Anda juga bisa memfilter berdasarkan mata kuliah dan mengecek syarat kehadiran UAS.'
  }

  if (/(tugas akhir|skripsi|bimbingan|sidang|yudisium|judul ta|proposal ta|\bta\b)/.test(text)) {
    return roleLabel === 'Portal dosen'
      ? 'Buka menu Bimbingan TA untuk melihat mahasiswa bimbingan, memperbarui tahap tugas akhir, mencatat nilai sidang, atau menambahkan catatan konsultasi.'
      : 'Menu Tugas akhir akan muncul jika syarat akademik terpenuhi atau pengajuan TA Anda sudah tercatat. Dari sana Anda bisa mengajukan judul dan melihat informasi sidang maupun yudisium.'
  }

  if (/(cuti|izin kuliah|berhenti sementara|istirahat kuliah)/.test(text)) {
    return roleLabel === 'Portal admin'
      ? 'Buka Pengajuan cuti untuk melihat antrean. Pilih pengajuan, tulis catatan bila perlu, lalu setujui atau tolak.'
      : 'Buka menu Cuti kuliah untuk mengirim pengajuan dan memantau statusnya. Setelah dikirim, pengajuan menunggu pemeriksaan administrator.'
  }

  if (/(akun|pengguna|aktifkan|nonaktif|blokir akun)/.test(text) && roleLabel === 'Portal admin') {
    return 'Buka Akun pengguna untuk mengaktifkan atau menonaktifkan akses. Akun admin yang sedang dipakai dan admin aktif terakhir tidak bisa dinonaktifkan, supaya akses admin tidak terkunci.'
  }

  if (/(kelas|perkuliahan|jadwal|tahun akademik|semester|ruangan)/.test(text) && roleLabel === 'Portal admin') {
    return 'Buka Data akademik untuk mengatur tahun akademik dan penawaran kelas. Saat kelas disimpan, sistem memeriksa kapasitas ruangan dan bentrok jadwal.'
  }

  if (/(kembali|back|sebelumnya|halaman awal)/.test(text)) {
    return 'Di halaman yang sedang Anda buka, tekan tombol “Kembali” di bagian atas. Tombol itu akan membawa Anda ke halaman utama portal.'
  }

  if (/^(halo|hai|hei|hi|pagi|siang|sore|malam|permisi|tes|test)( semua)?$/.test(text)) {
    return 'Hai! Ada yang sedang bikin bingung? Ceritakan saja—saya bisa bantu cari langkah untuk KRS, pembayaran, nilai, presensi, cuti, dan tugas akhir.'
  }

  if (/(terima kasih|makasih|thanks|thx|sudah jelas|sudah paham)/.test(text)) {
    return 'Sama-sama, senang bisa membantu. Kalau ada yang masih membingungkan, tanya saja lagi, ya.'
  }

  if (/(bantuan|help|bisa bantu|mau tanya|ada yang bisa)/.test(text)) {
    return 'Tentu, saya bantu sebisanya. Anda bisa bertanya dengan bahasa sehari-hari, misalnya “KRS saya belum bisa diajukan”, “cara unduh nota”, atau “bagaimana isi presensi?”.'
  }

  return 'Maaf, saya belum menangkap maksudnya. Boleh ceritakan sedikit lagi atau sebutkan menunya? Saya paling bisa membantu soal KRS, pembayaran, nilai, presensi, cuti, akun, dan tugas akhir. Kalau perlu petugas, Anda bisa menghubungi bagian akademik lewat tautan di bawah.'
}

export default function SupportAssistant({ roleLabel }) {
  const roleKey = roleLabel === 'Portal admin'
    ? 'admin'
    : roleLabel === 'Portal dosen'
      ? 'dosen'
      : roleLabel === 'Portal akademik' ? 'umum' : 'mahasiswa'
  const suggestedQuestions = suggestedQuestionsByRole[roleKey]
  const [open, setOpen] = useState(false)
  const [question, setQuestion] = useState('')
  const [isTyping, setIsTyping] = useState(false)
  const [followUps, setFollowUps] = useState(suggestedQuestions)
  const [messages, setMessages] = useState([
    { id: 0, sender: 'assistant', text: `Hai, saya bantuan otomatis SIAKAD untuk ${roleLabel}. Ceritakan saja yang ingin Anda tanyakan—saya coba bantu, ya.` },
  ])
  const messagesEnd = useRef(null)
  const replyTimer = useRef(null)

  useEffect(() => {
    messagesEnd.current?.scrollIntoView({ behavior: 'smooth', block: 'nearest' })
  }, [messages, open])

  useEffect(() => () => {
    if (replyTimer.current) window.clearTimeout(replyTimer.current)
  }, [])

  function ask(value) {
    const text = value.trim()
    if (!text || isTyping) return

    setMessages((current) => [
      ...current,
      { id: current.length, sender: 'user', text },
    ])
    setQuestion('')
    setIsTyping(true)

    if (replyTimer.current) window.clearTimeout(replyTimer.current)
    replyTimer.current = window.setTimeout(() => {
      setMessages((current) => [
        ...current,
        { id: current.length, sender: 'assistant', text: answerQuestion(text, roleLabel) },
      ])
      setFollowUps(followUpQuestions(text, roleLabel))
      setIsTyping(false)
    }, 260)
  }

  function resetConversation() {
    if (replyTimer.current) window.clearTimeout(replyTimer.current)
    setQuestion('')
    setIsTyping(false)
    setFollowUps(suggestedQuestions)
    setMessages([
      { id: 0, sender: 'assistant', text: `Percakapan telah dimulai ulang. Apa yang ingin ditanyakan tentang ${roleLabel}?` },
    ])
  }

  return (
    <div className="support-widget">
      {open && (
        <section className="support-panel" aria-label="Bantuan otomatis">
          <header className="support-header">
            <div className="support-header-icon"><i className="bi bi-headset" /></div>
            <div><strong>Bantuan SIAKAD</strong><span>Asisten otomatis · {roleLabel}</span></div>
            <button type="button" className="support-reset" aria-label="Mulai percakapan baru" onClick={resetConversation} title="Mulai percakapan baru">
              <i className="bi bi-arrow-counterclockwise" />
            </button>
            <button type="button" className="support-close" aria-label="Tutup bantuan" onClick={() => setOpen(false)}>
              <i className="bi bi-x-lg" />
            </button>
          </header>

          <div className="support-messages" aria-live="polite">
            {messages.map((message) => (
              <p className={`support-message support-${message.sender}`} key={message.id}>{message.text}</p>
            ))}
            {isTyping && (
              <p className="support-message support-assistant support-typing" aria-label="Asisten sedang mengetik">
                <span /><span /><span />
              </p>
            )}
            <div ref={messagesEnd} />
          </div>

          <div className="support-suggestions">
            {followUps.map((suggestion) => (
              <button type="button" key={suggestion} disabled={isTyping} onClick={() => ask(suggestion)}>{suggestion}</button>
            ))}
          </div>

          <form
            className="support-form"
            onSubmit={(event) => {
              event.preventDefault()
              ask(question)
            }}
          >
            <input
              aria-label="Tulis pertanyaan"
              maxLength="300"
              value={question}
              onChange={(event) => setQuestion(event.target.value)}
              placeholder="Tulis pertanyaan…"
            />
            <button type="submit" aria-label="Kirim pertanyaan" disabled={!question.trim()}>
              <i className="bi bi-send" />
            </button>
          </form>
          <p className="support-disclaimer">Balasan otomatis berdasarkan panduan aplikasi.</p>
          <a className="support-human-link" href="mailto:akademik@kampus.ac.id?subject=Bantuan%20SIAKAD">
            Butuh bantuan petugas? Hubungi bagian akademik
          </a>
        </section>
      )}
      <button
        className={`support-launcher ${open ? 'is-open' : ''}`}
        type="button"
        aria-expanded={open}
        aria-label={open ? 'Tutup bantuan' : 'Buka bantuan otomatis'}
        onClick={() => setOpen((current) => !current)}
      >
        <i className={`bi ${open ? 'bi-x-lg' : 'bi-chat-dots'}`} />
        <span>{open ? 'Tutup' : 'Bantuan'}</span>
      </button>
    </div>
  )
}
