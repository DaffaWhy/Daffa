<?php
require 'koneksi.php';
print_r($pdo->query('DESCRIBE aspirasi')->fetchAll(PDO::FETCH_ASSOC));
