-- Skema terbaru. Catatan: aplikasi membuat/memperbarui tabel ini OTOMATIS
-- saat pertama kali dibuka setelah login, jadi file ini hanya cadangan referensi.

CREATE TABLE IF NOT EXISTS transactions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tanggal DATE NOT NULL,
  tindakan VARCHAR(255) NOT NULL,
  kategori ENUM('Service','Sparepart','Jual HP') DEFAULT 'Service',
  pemasukan INT NOT NULL,
  modal INT NOT NULL DEFAULT 0,
  catatan VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_tanggal (tanggal)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS expenses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tanggal DATE NOT NULL,
  kategori VARCHAR(40) NOT NULL,
  keterangan VARCHAR(255) NOT NULL,
  jumlah INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_tanggal (tanggal)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS settings (
  k VARCHAR(50) PRIMARY KEY,
  v TEXT NOT NULL
) ENGINE=InnoDB;

-- Jika database lama (tanpa kolom modal) dan ingin manual:
-- ALTER TABLE transactions ADD COLUMN modal INT NOT NULL DEFAULT 0 AFTER pemasukan;
