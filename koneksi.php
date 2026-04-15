<?php
// Konfigurasi koneksi database menggunakan environment variable atau nilai default
$DB_HOST = getenv('DB_HOST') ?: 'localhost';
$DB_NAME = getenv('DB_NAME') ?: 'pengaduan_sarana_sekolah'; // Nama database yang digunakan
$DB_USER = getenv('DB_USER') ?: 'root'; // Username database
$DB_PASS = getenv('DB_PASS') ?: ''; // Password database
$DB_CHAR = 'utf8mb4'; // Karakter set yang digunakan

// Membuat Data Source Name (DSN) untuk koneksi PDO
$dsn = "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=$DB_CHAR";

// Mengatur opsi PDO untuk keamanan dan format fetch default
$options = [
	PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // Mengaktifkan exception saat ada error database
	PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Fetch data sebagai array asosiatif (key berdasarkan nama kolom)
	PDO::ATTR_EMULATE_PREPARES => false, // Menonaktifkan emulated prepared statements agar lebih aman dari SQL Injection
];

// Mencoba melakukan koneksi ke database
try {
	$pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
} catch (PDOException $e) {
    // Menjalankan ini jika koneksi database gagal
	http_response_code(500);
	error_log('Database connection error: ' . $e->getMessage());
	die('Database connection failed.'); // Menghentikan script
}

// Fungsi helper untuk mengambil instance PDO dari luar file
function getPDO()
{
	global $pdo;
	return $pdo;
}

