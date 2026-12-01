export default function LecturerClassList({ classes, onNavigate }) {
  return (
    <div className="lecturer-class-list">
      {classes.map((classItem) => (
        <article className="panel lecturer-class-card" key={classItem.id_kelas}>
          <div className="lecturer-class-heading">
            <div>
              <span className="eyebrow">{classItem.kode_matkul} · KELAS {classItem.nama_kelas}</span>
              <h2>{classItem.nama_matkul}</h2>
              <p>{classItem.hari}, {classItem.jam_mulai}–{classItem.jam_selesai} · {classItem.ruangan ?? 'Ruangan belum ditentukan'} · {classItem.sks} SKS</p>
            </div>
            <span className="status-pill">{classItem.students.length} mahasiswa</span>
          </div>
          <div className="lecturer-class-actions">
            <button className="btn btn-outline-secondary btn-sm" type="button" onClick={() => onNavigate('attendance', classItem.id_kelas)}>
              Kelola presensi
            </button>
            <button className="btn btn-primary btn-sm" type="button" onClick={() => onNavigate('grades', classItem.id_kelas)}>
              Input nilai
            </button>
          </div>
        </article>
      ))}
    </div>
  )
}
