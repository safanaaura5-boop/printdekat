<?php
session_start();
$toko_id=(int)($_GET['toko_id']??0);
header('Location: pelanggan/detail_toko.php?toko_id='.$toko_id);
exit;
