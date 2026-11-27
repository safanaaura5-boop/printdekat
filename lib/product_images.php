<?php

function productFallbackImage(string $productName): string
{
    $name = strtolower($productName);

    if (preg_match('/jilid|softcover|hardcover|lakban|spiral|skripsi/', $name)) {
        return 'jilid.svg';
    }
    if (preg_match('/lamin/', $name)) {
        return 'laminasi.svg';
    }
    if (preg_match('/scan/', $name)) {
        return 'scan.svg';
    }
    if (preg_match('/foto|poster|spanduk|kartu nama/', $name)) {
        return 'cetak-kreatif.svg';
    }
    if (preg_match('/fotokopi|copy/', $name)) {
        return 'fotokopi.svg';
    }
    if (preg_match('/print|cetak/', $name)) {
        return 'print.svg';
    }

    return 'layanan.svg';
}

function productImageSource(string $productName, ?string $storedPath, string $prefix = '../'): string
{
    if ($storedPath && preg_match('~^uploads/produk/[a-f0-9]{24}\.(?:jpg|jpeg|png|webp)$~i', $storedPath)) {
        return $prefix . $storedPath;
    }

    return $prefix . 'assets/products/' . productFallbackImage($productName);
}
