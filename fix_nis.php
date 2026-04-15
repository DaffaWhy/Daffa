<?php
require 'koneksi.php';
try {
    // Remove foreign key
    $pdo->exec("ALTER TABLE aspirasi DROP FOREIGN KEY aspirasi_ibfk_2");

    // Remove auto increment
    $pdo->exec("ALTER TABLE siswa MODIFY COLUMN nis INT NOT NULL");

    // Change to VARCHAR(20)
    $pdo->exec("ALTER TABLE aspirasi MODIFY COLUMN nis VARCHAR(20) NOT NULL");
    $pdo->exec("ALTER TABLE siswa MODIFY COLUMN nis VARCHAR(20) NOT NULL");

    // Re-add foreign key
    $pdo->exec("ALTER TABLE aspirasi ADD CONSTRAINT aspirasi_ibfk_2 FOREIGN KEY (nis) REFERENCES siswa(nis)");
    echo "SUCCESS\n";
} catch (Exception $e) {
    echo "ERR: " . $e->getMessage() . "\n";
}
