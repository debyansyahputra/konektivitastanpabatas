CREATE TABLE users (
 id INT AUTO_INCREMENT PRIMARY KEY,
 nama VARCHAR(100) NOT NULL,
 username VARCHAR(50) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 role ENUM('admin','teknisi') NOT NULL DEFAULT 'teknisi',
 status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE paket (
 id INT AUTO_INCREMENT PRIMARY KEY,
 nama_paket VARCHAR(100) NOT NULL,
 kecepatan VARCHAR(40) NOT NULL,
 harga DECIMAL(12,2) NOT NULL DEFAULT 0,
 keterangan TEXT NULL
) ENGINE=InnoDB;

CREATE TABLE router (
 id INT AUTO_INCREMENT PRIMARY KEY,
 nama_router VARCHAR(100) NOT NULL,
 ip_address VARCHAR(45) NOT NULL,
 lokasi VARCHAR(150) NULL,
 status ENUM('online','offline','maintenance') NOT NULL DEFAULT 'online'
) ENGINE=InnoDB;

CREATE TABLE pelanggan (
 id INT AUTO_INCREMENT PRIMARY KEY,
 nama VARCHAR(100) NOT NULL,
 no_hp VARCHAR(25) NULL,
 alamat TEXT NULL,
 username_pppoe VARCHAR(80) NULL UNIQUE,
 paket_id INT NULL,
 status_pembayaran ENUM('lunas','belum_lunas') NOT NULL DEFAULT 'belum_lunas',
 status_layanan ENUM('aktif','isolir','nonaktif') NOT NULL DEFAULT 'aktif',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_pelanggan_paket FOREIGN KEY (paket_id) REFERENCES paket(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE tiket (
 id INT AUTO_INCREMENT PRIMARY KEY,
 pelanggan_id INT NOT NULL,
 teknisi_id INT NULL,
 keluhan TEXT NOT NULL,
 status ENUM('baru','diproses','selesai') NOT NULL DEFAULT 'baru',
 catatan_teknisi TEXT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_tiket_pelanggan FOREIGN KEY (pelanggan_id) REFERENCES pelanggan(id) ON DELETE CASCADE,
 CONSTRAINT fk_tiket_teknisi FOREIGN KEY (teknisi_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Password demo admin adalah admin123. Ganti setelah login pertama.
INSERT INTO users (nama,username,password,role,status) VALUES
('Administrator','admin','$2y$12$cq1v/XASfJ.SaVq9WveqZO/XiYkS.jNj8M7qxkRj0qf2xKZzSVq.G','admin','aktif'),
('Teknisi Demo','teknisi','$2y$12$cq1v/XASfJ.SaVq9WveqZO/XiYkS.jNj8M7qxkRj0qf2xKZzSVq.G','teknisi','aktif');

INSERT INTO paket (nama_paket,kecepatan,harga,keterangan) VALUES
('Basic','10 Mbps',150000,'Paket rumahan'),
('Family','20 Mbps',225000,'Paket keluarga'),
('Pro','50 Mbps',350000,'Paket kecepatan tinggi');

INSERT INTO router (nama_router,ip_address,lokasi,status) VALUES
('Router Utama','192.168.1.1','Ruang Server','online'),
('Router Cabang','192.168.1.2','Gedung B','maintenance');

INSERT INTO pelanggan (nama,no_hp,alamat,username_pppoe,paket_id,status_pembayaran,status_layanan) VALUES
('Budi Santoso','081234567890','Jl. Merdeka No. 10','budi001',1,'lunas','aktif'),
('Siti Aminah','081298765432','Jl. Melati No. 5','siti002',2,'belum_lunas','aktif');

INSERT INTO tiket (pelanggan_id,keluhan,status) VALUES
(1,'Koneksi internet lambat','baru'),
(2,'Lampu indikator router berkedip','baru');
