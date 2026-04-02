
<?php
/*
 * SISTEM PARKIR - File Utama
 * Mengelola autentikasi, transaksi parkir, area, tarif, user, log, dan rekap laporan
 */

// Inisialisasi session dan timezone
session_start();
date_default_timezone_set('Asia/Jakarta');

// Koneksi database
$conn = mysqli_connect("localhost", "root", "", "parkirin");
if (!$conn) { die("Koneksi gagal: " . mysqli_connect_error()); }

// Trigger untuk popup sukses
$trigger_popup = false;
if (isset($_SESSION['flash_success'])) {
    $trigger_popup = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}

/*
 * PROSES LOGIN
 * Input: username, password dari form POST
 * Proses: Validasi kredensial dengan database
 * Output: Redirect ke dashboard atau tampilkan error
 */
if (isset($_POST['login'])) {
    $u = mysqli_real_escape_string($conn, $_POST['username']); 
    $p = mysqli_real_escape_string($conn, $_POST['password']); 
    $q = mysqli_query($conn, "SELECT * FROM tb_user WHERE username='$u' AND password='$p' AND status_aktif=1");
    if (mysqli_num_rows($q) > 0) {
        $d = mysqli_fetch_assoc($q);
        $_SESSION['role'] = $d['role'];
        $_SESSION['nama'] = $d['nama_lengkap'];
        $_SESSION['id_user'] = $d['id_user'];
        header("Location: index.php"); exit();
    } else { $error = "Username atau Password salah!"; }
}
// End PROSES LOGIN

/*
 * PROSES LOGOUT
 * Input: Parameter GET 'logout'
 * Proses: Hancurkan session
 * Output: Redirect ke halaman login
 */
if (isset($_GET['logout'])) { 
session_destroy(); header("Location: index.php"); exit(); }
// End PROSES LOGOUT

// Inisialisasi variabel global
$role = isset($_SESSION['role']) ? $_SESSION['role'] : null;
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$uid  = isset($_SESSION['id_user']) ? $_SESSION['id_user'] : 0;

$message = '';
$message_type = '';

/*
 * EXPORT KE EXCEL
 * Input: Parameter GET 'export', 'type', 'tgl' atau 'tgl_dari' & 'tgl_sampai'
 * Proses: Generate file Excel dari data rekap harian atau periode
 * Output: File Excel yang di-download
 */
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    if ($page == 'rekap' && ($role == 'admin' || $role == 'owner')) {
        $type = isset($_GET['type']) ? $_GET['type'] : 'harian';
        
        if ($type == 'harian') {
            $tgl = isset($_GET['tgl']) ? $_GET['tgl'] : date('Y-m-d');
            header("Content-type: application/vnd.ms-excel");
            header("Content-Disposition: attachment; filename=rekap_harian_" . $tgl . ".xls");
            header("Pragma: no-cache");
            header("Expires: 0");
            
            echo "<table border='1'>";
            echo "<thead><tr><th colspan='5' style='text-align:center; font-size:14px;'>LAPORAN HARIAN - " . $tgl . "</th></tr></thead>";
            echo "<thead><tr>
                    <th>Masuk</th>
                    <th>Keluar</th>
                    <th>Plat</th>
                    <th>Durasi</th>
                    <th>Biaya</th>
                  </tr></thead>";
            echo "<tbody>";
            
            $total = 0;
            $qr = mysqli_query($conn, "SELECT t.*, k.plat_nomor FROM tb_transaksi t JOIN tb_kendaraan k ON t.id_kendaraan=k.id_kendaraan WHERE DATE(t.waktu_masuk)='$tgl'");
            while ($row = mysqli_fetch_assoc($qr)) {
                echo "<tr>";
                echo "<td>" . $row['waktu_masuk'] . "</td>";
                echo "<td>" . $row['waktu_keluar'] . "</td>";
                echo "<td>" . $row['plat_nomor'] . "</td>";
                echo "<td>" . $row['durasi_jam'] . " Jam</td>";
                echo "<td>" . $row['biaya_total'] . "</td>";
                echo "</tr>";
                $total += $row['biaya_total'];
            }
            echo "<tr><td colspan='4' style='font-weight:bold; text-align:right;'>TOTAL PENDAPATAN:</td><td style='font-weight:bold;'>" . $total . "</td></tr>";
            echo "</tbody>";
            echo "</table>";
            exit();
        } else {
            // Export Range Tanggal
            $tgl_dari = isset($_GET['tgl_dari']) ? $_GET['tgl_dari'] : date('Y-m-01');
            $tgl_sampai = isset($_GET['tgl_sampai']) ? $_GET['tgl_sampai'] : date('Y-m-d');
            
            header("Content-type: application/vnd.ms-excel");
            header("Content-Disposition: attachment; filename=rekap_periode_" . $tgl_dari . "_sd_" . $tgl_sampai . ".xls");
            header("Pragma: no-cache");
            header("Expires: 0");
            
            echo "<table border='1'>";
            echo "<thead><tr><th colspan='5' style='text-align:center; font-size:14px;'>LAPORAN PERIODE - " . $tgl_dari . " s/d " . $tgl_sampai . "</th></tr></thead>";
            echo "<thead><tr>
                    <th>Tanggal</th>
                    <th>Sudah Keluar</th>
                    <th>Belum Keluar</th>
                    <th>Total Kendaraan</th>
                    <th>Total Pendapatan</th>
                  </tr></thead>";
            echo "<tbody>";
            
            $total_periode = 0;
            $qb = mysqli_query($conn, "SELECT DATE(t.waktu_masuk) as tgl, 
                SUM(CASE WHEN t.status='keluar' THEN 1 ELSE 0 END) as jumlah_keluar,
                SUM(CASE WHEN t.status='masuk' THEN 1 ELSE 0 END) as jumlah_belum,
                COUNT(DISTINCT t.id_kendaraan) as jumlah_kendaraan, 
                SUM(CASE WHEN t.status='keluar' THEN t.biaya_total ELSE 0 END) as total 
                FROM tb_transaksi t 
                WHERE DATE(t.waktu_masuk) BETWEEN '$tgl_dari' AND '$tgl_sampai' 
                GROUP BY DATE(t.waktu_masuk) 
                ORDER BY DATE(t.waktu_masuk)");
            while ($row = mysqli_fetch_assoc($qb)) {
                echo "<tr>";
                echo "<td>" . date('d-m-Y', strtotime($row['tgl'])) . "</td>";
                echo "<td>" . $row['jumlah_keluar'] . "</td>";
                echo "<td>" . $row['jumlah_belum'] . "</td>";
                echo "<td>" . $row['jumlah_kendaraan'] . "</td>";
                echo "<td>" . $row['total'] . "</td>";
                echo "</tr>";
                $total_periode += $row['total'];
            }
            echo "<tr><td colspan='4' style='font-weight:bold; text-align:right;'>TOTAL PERIODE:</td><td style='font-weight:bold;'>" . $total_periode . "</td></tr>";
            echo "</tbody>";
            echo "</table>";
            exit();
        }
    }
}
// End EXPORT KE EXCEL

/*
 * HANDLER AKSI CRUD (Create, Read, Update, Delete)
 * Input: POST data dengan field 'aksi' dan data terkait
 * Proses: Melakukan insert, update, delete pada tabel user, tarif, area, kendaraan, transaksi
 * Output: Redirect ke halaman yang sesuai
 */
if (isset($_POST['aksi'])) {
    $aksi = $_POST['aksi'];

    // CRUD User
    if ($aksi == 'tambah_user') {
        mysqli_query($conn, "INSERT INTO tb_user (nama_lengkap, username, password, role, status_aktif) VALUES (
        '$_POST[nama]', '$_POST[user]', '$_POST[pass]', '$_POST[role_u]', 1)");
    } elseif ($aksi == 'edit_user') {
        mysqli_query($conn, "UPDATE tb_user SET 
        nama_lengkap='$_POST[nama]', 
        username='$_POST[user]', 
        password='$_POST[pass]', role='$_POST[role_u]' WHERE id_user='$_POST[id]'");
    } elseif ($aksi == 'hapus_user') {
        mysqli_query($conn, "DELETE FROM tb_user WHERE id_user='$_POST[id]'");
    }
    // CRUD Tarif
    elseif ($aksi == 'tambah_tarif') {
        mysqli_query($conn, "INSERT INTO tb_tarif (jenis_kendaraan, tarif_per_jam) VALUES (
        '$_POST[jenis]', '$_POST[tarif]')");
    } elseif ($aksi == 'edit_tarif') {
        mysqli_query($conn, "UPDATE tb_tarif SET 
        jenis_kendaraan='$_POST[jenis]', 
        tarif_per_jam='$_POST[tarif]' WHERE id_tarif='$_POST[id]'");
    } elseif ($aksi == 'hapus_tarif') {
        mysqli_query($conn, "DELETE FROM tb_tarif WHERE id_tarif='$_POST[id]'");
    }
    // CRUD Area
    elseif ($aksi == 'tambah_area') {
        mysqli_query($conn, "INSERT INTO tb_area_parkir (nama_area, kapasitas, terisi) VALUES (
        '$_POST[nama_a]', '$_POST[kapasitas]', 0)");
    } elseif ($aksi == 'edit_area') {
        mysqli_query($conn, "UPDATE tb_area_parkir SET 
        nama_area='$_POST[nama_a]', kapasitas='$_POST[kapasitas]' WHERE id_area='$_POST[id]'");
    } elseif ($aksi == 'hapus_area') {
        mysqli_query($conn, "DELETE FROM tb_area WHERE id_area='$_POST[id]'");
    }

    /*
     * PROSES MASUK PARKIR
     * Input: Data kendaraan (plat, warna, jenis), area parkir
     * Proses: Insert kendaraan, generate kode parkir, insert transaksi, update kapasitas area, log aktivitas
     * Output: Redirect dengan popup sukses
     */
    elseif ($aksi == 'masuk_parkir') {
        $id_area = $_POST['id_a'];
        $area_query = mysqli_query($conn, "SELECT kapasitas, terisi, nama_area FROM tb_area_parkir WHERE id_area='$id_area'");
        $area_data = mysqli_fetch_assoc($area_query);
        
        if ($area_data['terisi'] >= $area_data['kapasitas']) {
            $_SESSION['message'] = "Area parkir '{$area_data['nama_area']}' sudah penuh! Kapasitas: {$area_data['kapasitas']}, Terisi: {$area_data['terisi']}";
            $_SESSION['message_type'] = "danger";
            header("Location: index.php?page=transaksi"); exit();
        }
        
        function generateRandomString($length = 10) {
            $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
            $charactersLength = strlen($characters);
            $randomString = '';
            for ($i = 0; $i < $length; $i++) {
                $randomString .= $characters[rand(0, $charactersLength - 1)];
            }
            return $randomString;
        }
        $kode_parkir = generateRandomString(10);
        
        // HAPUS FIELD PEMILIK
        mysqli_query($conn, "INSERT INTO tb_kendaraan (plat_nomor, jenis_kendaraan, warna) VALUES (
        '$_POST[plat]', '$_POST[jenis_k]', '$_POST[warna]')");
        
        $id_k = mysqli_insert_id($conn);
        
        $jenis_kendaraan = $_POST['jenis_k'];
        $check_tarif = mysqli_query($conn, "SELECT id_tarif FROM tb_tarif WHERE jenis_kendaraan='$jenis_kendaraan'");
        
        if(mysqli_num_rows($check_tarif) > 0) {
            $tarif_data = mysqli_fetch_assoc($check_tarif);
            $id_tarif = $tarif_data['id_tarif'];
        } else {
            mysqli_query($conn, "INSERT INTO tb_tarif (jenis_kendaraan, tarif_per_jam) VALUES ('$jenis_kendaraan', 5000)");
            $id_tarif = mysqli_insert_id($conn);
        }
        
        mysqli_query($conn, "INSERT INTO tb_transaksi (id_kendaraan, id_area, id_tarif, waktu_masuk, status, kode_parkir) VALUES (
        '$id_k', '$id_area', '$id_tarif', NOW(), 'masuk', '$kode_parkir')");
        
        $id_p = mysqli_insert_id($conn);
        
        mysqli_query($conn, "UPDATE tb_area_parkir SET terisi = terisi + 1 WHERE id_area = '$id_area'");
        
        mysqli_query($conn, "INSERT INTO tb_log_aktivitas (id_user, aktivitas, waktu_aktivitas) VALUES (
        '$uid', 'Masuk ID: $id_p', NOW())");
        
        $_SESSION['flash_success'] = true;
    }
    // End PROSES MASUK PARKIR
    
    /*
     * PROSES EDIT PARKIR
     * Input: Data kendaraan yang sudah ada, area baru (opsional)
     * Proses: Update data kendaraan dan transaksi, log aktivitas
     * Output: Redirect dengan popup sukses
     */
    elseif ($aksi == 'edit_parkir') {
        // HAPUS FIELD PEMILIK
        mysqli_query($conn, "UPDATE tb_kendaraan SET 
        plat_nomor='$_POST[plat]', 
        jenis_kendaraan='$_POST[jenis_k]', 
        warna='$_POST[warna]' 
        WHERE id_kendaraan='$_POST[id_k]'");
        
        $jenis_kendaraan = $_POST['jenis_k'];
        $check_tarif = mysqli_query($conn, "SELECT id_tarif FROM tb_tarif WHERE jenis_kendaraan='$jenis_kendaraan'");
        
        if(mysqli_num_rows($check_tarif) > 0) {
            $tarif_data = mysqli_fetch_assoc($check_tarif);
            $id_tarif = $tarif_data['id_tarif'];
        } else {
            mysqli_query($conn, "INSERT INTO tb_tarif (jenis_kendaraan, tarif_per_jam) VALUES ('$jenis_kendaraan', 5000)");
            $id_tarif = mysqli_insert_id($conn);
        }
        
        mysqli_query($conn, "UPDATE tb_transaksi SET 
        id_area='$_POST[id_a]', 
        id_tarif='$id_tarif' 
        WHERE id_parkir='$_POST[id_p]'");
        
        mysqli_query($conn, "INSERT INTO tb_log_aktivitas (id_user, aktivitas, waktu_aktivitas) VALUES (
        '$uid', 'Edit ID: $_POST[id_p]', NOW())");
        
        $_SESSION['flash_success'] = true;
    }
    // End PROSES EDIT PARKIR
    
    /*
     * PROSES KELUAR PARKIR (Manual dari tabel)
     * Input: ID parkir
     * Proses: Hitung durasi dan biaya, update transaksi, kurangi kapasitas area, log aktivitas
     * Output: Redirect ke halaman transaksi
     */
    elseif ($aksi == 'keluar_parkir') {
        $id_p = $_POST['id_p'];
        $qt = mysqli_query($conn, "SELECT t.*, tr.tarif_per_jam FROM tb_transaksi t JOIN tb_tarif tr ON t.id_tarif = tr.id_tarif WHERE t.id_parkir = '$id_p'");
        $dt = mysqli_fetch_assoc($qt);
        
        $masuk = new DateTime($dt['waktu_masuk']);
        $keluar = new DateTime();
        $diff = $masuk->diff($keluar);
        $durasi = $diff->h + ($diff->days * 24);
        if($diff->i > 0) $durasi++; 
        if($durasi == 0) $durasi = 1;

        $total = $durasi * $dt['tarif_per_jam'];

        mysqli_query($conn, "UPDATE tb_transaksi SET waktu_keluar=NOW(), 
        durasi_jam='$durasi', 
        biaya_total='$total', 
        status='keluar' WHERE id_parkir='$id_p'");
        mysqli_query($conn, "UPDATE tb_area_ SET terisi = terisi - 1 WHERE id_area = '$dt[id_area]'");
        mysqli_query($conn, "INSERT INTO tb_log_aktivitas (id_user, aktivitas, waktu_aktivitas) VALUES (
        '$uid', 'Keluar ID: $id_p', NOW())");
    }
    // End PROSES KELUAR PARKIR
    
    /*
     * PROSES KELUAR PARKIR BY KODE (Scan/Manual Input)
     * Input: Kode parkir dari QR atau input manual
     * Proses: Cari transaksi berdasarkan kode, hitung durasi dan biaya, update transaksi, kurangi kapasitas area
     * Output: Redirect dengan pesan sukses atau error
     */
    elseif ($aksi == 'keluar_parkir_by_kode') {
        $kode = trim($_POST['kode_parkir']);
        
        $qt = mysqli_query($conn, "SELECT t.*, tr.tarif_per_jam, t.id_area FROM tb_transaksi t JOIN tb_tarif tr ON t.id_tarif = tr.id_tarif WHERE t.kode_parkir = '$kode' AND t.status = 'masuk'");
        
        if(mysqli_num_rows($qt) > 0) {
            $dt = mysqli_fetch_assoc($qt);
            
            $masuk = new DateTime($dt['waktu_masuk']);
            $keluar = new DateTime();
            $diff = $masuk->diff($keluar);
            $durasi = $diff->h + ($diff->days * 24);
            if($diff->i > 0) $durasi++; 
            if($durasi == 0) $durasi = 1;

            $total = $durasi * $dt['tarif_per_jam'];

            mysqli_query($conn, "UPDATE tb_transaksi SET waktu_keluar=NOW(), 
            durasi_jam='$durasi', 
            biaya_total='$total', 
            status='keluar' WHERE id_parkir='$dt[id_parkir]'");
            mysqli_query($conn, "UPDATE tb_area_parkir SET terisi = terisi - 1 WHERE id_area = '$dt[id_area]'");
            mysqli_query($conn, "INSERT INTO tb_log_aktivitas (id_user, aktivitas, waktu_aktivitas) VALUES (
            '$uid', 'Keluar Scan: $kode', NOW())");
            
            if (!isset($_POST['client_shown'])) {
                $_SESSION['flash_success'] = true;
            }
        } else {
            $_SESSION['message'] = 'Kode parkir tidak ditemukan atau sudah keluar';
            $_SESSION['message_type'] = 'danger';
        }
        
        header("Location: index.php?page=transaksi"); exit();
    }
    // End PROSES KELUAR PARKIR BY KODE
    
    /*
     * PROSES HAPUS PARKIR
     * Input: ID parkir dan ID kendaraan
     * Proses: Cek status, kurangi kapasitas area jika masih aktif, hapus transaksi dan kendaraan
     * Output: Redirect ke halaman current
     */
    elseif ($aksi == 'hapus_parkir') {
        $res = mysqli_query($conn, "SELECT id_area, status FROM tb_transaksi WHERE id_parkir='$_POST[id_p]'");
        $data = mysqli_fetch_assoc($res);
        
        if($data['status'] == 'masuk') {
            mysqli_query($conn, "UPDATE tb_area_parkir SET terisi = terisi - 1 WHERE id_area = '$data[id_area]'");
        }
        
        mysqli_query($conn, "DELETE FROM tb_transaksi WHERE id_parkir='$_POST[id_p]'");
        mysqli_query($conn, "DELETE FROM tb_kendaraan WHERE id_kendaraan='$_POST[id_k]'");
    }
    // End PROSES HAPUS PARKIR
    
    header("Location: index.php?page=$page"); exit();
}
// End HANDLER AKSI CRUD

// Ambil pesan flash dari session
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    $message_type = $_SESSION['message_type'];
    unset($_SESSION['message']);
    unset($_SESSION['message_type']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aplikasi Parkir</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
    background: linear-gradient(135deg, #298ec9 50%, #99fa6c 50%);
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    color: #2c3e50;
}


        
        .top-menu-card { 
            background: white; 
            border-radius: 12px; 
            box-shadow: 0 2px 8px rgba(0,0,0,0.08); 
            padding: 15px 20px; 
            margin-bottom: 25px;
        }
        
        .nav-pills .nav-link { 
            color: #5a6c7d; 
            font-weight: 500; 
            border-radius: 8px; 
            margin: 0 4px;
            padding: 8px 16px;
            transition: all 0.3s ease;
        }
        
        .nav-pills .nav-link:hover {
            background-color: #e8f4f8;
            color: #0d6efd;
        }
        
        .nav-pills .nav-link.active { 
            background-color: #0d6efd;
            color: white;
            box-shadow: 0 2px 6px rgba(13,110,253,0.3);
        }
        
        .card { 
            border: none; 
            border-radius: 12px; 
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            background: white;
        }
        
        .btn {
            border-radius: 8px;
            padding: 8px 16px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        
        .table {
            border-radius: 8px;
            overflow: hidden;
        }
        
        .table thead th {
            background-color: #f8f9fa;
            color: #495057;
            font-weight: 600;
            border-bottom: 2px solid #dee2e6;
        }
        
        /* PRINT STYLES */
        @media print {
            body * { visibility: hidden; }
            
            .printable-area, .printable-area * { visibility: visible; }
            
            .printable-area {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                padding: 20px;
                margin: 0;
                background-color: white;
            }
            
            .no-print { display: none !important; }
            .only-print { display: block !important; }
            
            .card { 
                border: none !important; 
                box-shadow: none !important; 
                padding: 0 !important; 
                margin: 0 !important; 
            }
            
            .table { 
                width: 100% !important; 
                border-collapse: collapse !important; 
            }
            
            th, td { 
                border: 1px solid #000 !important; 
                padding: 8px !important; 
                color: #000 !important; 
                font-size: 11px;
            }
            
            .table-dark { 
                background-color: #eee !important; 
                color: #000 !important; 
            }
            
            .text-primary, .text-success, .text-warning, .text-danger { 
                color: #000 !important; 
            }
            
            .badge {
                border: 1px solid #000 !important;
                background: white !important;
                color: #000 !important;
            }
            
            h3, h4 { 
                margin-bottom: 10px; 
                text-align: center;
                color: #000 !important;
            }
            
            tr { page-break-inside: avoid; }
        }

        /* Scanner Styles */
        #scanner-wrapper {
            width: 100%;
            max-width: 350px; 
            height: 350px;   
            background: #000;
            border-radius: 10px;
            overflow: hidden;
            margin: 0 auto 15px auto; 
            position: relative;
            border: 2px solid #0d6efd;
        }
        
        #reader {
            width: 100%;
            height: 100%;
        }
        
        #reader video {
            object-fit: cover !important; 
            width: 100% !important;
            height: 100% !important;
        }

        /* Upload Area (Hidden by default) */
        #upload-area {
            display: none;
            width: 100%;
            max-width: 350px;
            height: 350px;
            background: #f8f9fa;
            border: 3px dashed #0d6efd;
            border-radius: 10px;
            margin: 0 auto 15px auto;
            justify-content: center;
            align-items: center;
            flex-direction: column;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        #upload-area:hover {
            background: #e7f3ff;
            border-color: #0056b3;
        }
        
        #upload-area i {
            font-size: 48px;
            color: #0d6efd;
            margin-bottom: 10px;
        }

        /* Table QR */
        .table-qr {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 50px;
            height: 50px;
            margin: 0 auto;
        }
        
        .table-qr img {
            width: 100% !important;
            height: auto !important;
            display: block !important;
            object-fit: contain;
        }
        
        /* Popup */
        .popup-overlay {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.6);
            z-index: 10050;
            display: none;
            align-items: center;
            justify-content: center;
        }
        
        .popup-box {
            background: white;
            padding: 40px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 15px 30px rgba(0,0,0,0.4);
            animation: bounceIn 0.6s cubic-bezier(0.68, -0.55, 0.27, 1.55);
            max-width: 400px;
            width: 90%;
        }
        
        @keyframes bounceIn {
            0% { transform: scale(0); opacity: 0; }
            60% { transform: scale(1.1); opacity: 1; }
            100% { transform: scale(1); }
        }
        
        .success-icon {
            font-size: 80px;
            color: #28a745;
            margin-bottom: 15px;
            display: inline-block;
        }

        /* Search Bar */
        .table-header-integrated {
            padding: 15px;
            background: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-radius: 12px 12px 0 0;
        }
        
        /* Struk QR */
        #struk-qrcode {
            margin: 20px auto;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        #struk-qrcode img {
            display: block; 
            margin: 0 auto;
            width: 200px;
            height: 200px;
        }
        
        /* Area Search Select */
        .area-search-container {
            position: relative;
        }
        
        #areaSearchInput:focus + .area-select-wrapper select {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.25rem rgba(13,110,253,.25);
        }
        
        .area-select-wrapper {
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid #ced4da;
            border-radius: 8px;
            background: white;
            position: absolute;
            width: 100%;
            z-index: 10;
            display: none;
            margin-top: 2px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
        }
        
        .area-select-wrapper.show { display: block; }
        
        .area-option {
            padding: 10px 12px;
            cursor: pointer;
            border-bottom: 1px solid #f0f0f0;
            transition: all 0.2s ease;
        }
        
        .area-option:last-child { border-bottom: none; }
        
        .area-option:hover, .area-option.selected {
            background: #0d6efd;
            color: white;
        }
        
        .area-option.disabled {
            color: #999;
            pointer-events: none;
            background: #f8f9fa;
        }

        .only-print { display: none; }
        
        /* Dashboard Stats Card */
        .stats-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            transition: all 0.3s ease;
        }
        
        .stats-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.12);
        }
        
        .stats-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 10px;
        }
        
        .badge {
            padding: 6px 12px;
            border-radius: 6px;
            font-weight: 500;
        }
        
        /* Form Controls */
        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid #dee2e6;
            padding: 10px 12px;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.2rem rgba(13,110,253,.15);
        }
        
        /* Scanner Control Buttons */
        .scanner-controls {
            display: flex;
            gap: 8px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .scanner-controls .btn {
            font-size: 13px;
            padding: 6px 12px;
        }
    </style>
</head>
<body>

<?php if (!$role): ?>
    <!-- FORM LOGIN -->
    <div class="container d-flex justify-content-center align-items-center" style="height: 100vh;">
        <div class="card p-4 shadow" style="width: 400px; border-top: 4px solid #0d6efd;">
            <div class="text-center mb-4">
                <h3 class="fw-bold text-primary">LOGIN SISTEM</h3>
            </div>
            <form method="POST">
                <div class="mb-3">
                    <label class="small fw-bold mb-2">Username</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                <div class="mb-4">
                    <label class="small fw-bold mb-2">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" name="login" class="btn btn-primary w-100 py-2">MASUK</button>
            </form>
        </div>
    </div>
<?php else: ?>

<div class="container py-4">
    <!-- Popup Sukses -->
    <div id="successPopup" class="popup-overlay">
        <div class="popup-box">
            <i class="bi bi-check-circle-fill success-icon"></i>
            <h3 class="fw-bold text-success">SUKSES</h3>
            <p class="fs-5">Data Berhasil Diinput</p>
            <button class="btn btn-primary px-4 py-2 mt-2" onclick="closePopup()">Tutup</button>
        </div>
    </div>

    <!-- MENU NAVIGASI -->
    <div class="top-menu-card no-print text-center">
        <div class="d-flex justify-content-between align-items-center px-3 mb-2 border-bottom pb-2">
            <h5 class="m-0 fw-bold text-primary">SISTEM PARKIR</h5>
            <div class="small text-muted">User: <strong><?= $_SESSION['nama'] ?></strong> (<?= strtoupper($role) ?>)</div>
        </div>
        <ul class="nav nav-pills justify-content-center">
            <li class="nav-item">
                <a class="nav-link <?= $page=='dashboard'?'active':'' ?>" href="?page=dashboard">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
            </li>
            <?php if($role == 'admin'): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $page=='user'?'active':'' ?>" href="?page=user">
                        <i class="bi bi-people"></i> User
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $page=='tarif'?'active':'' ?>" href="?page=tarif">
                        <i class="bi bi-cash-coin"></i> Tarif
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $page=='area'?'active':'' ?>" href="?page=area">
                        <i class="bi bi-geo-alt"></i> Area
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $page=='log'?'active':'' ?>" href="?page=log">
                        <i class="bi bi-clock-history"></i> Log
                    </a>
                </li>
            <?php endif; ?>
            <?php if($role != 'owner'): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $page=='transaksi'?'active':'' ?>" href="?page=transaksi">
                        <i class="bi bi-arrow-left-right"></i> Transaksi
                    </a>
                </li>
            <?php endif; ?>
            <?php if($role == 'admin' || $role == 'owner'): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $page=='rekap'?'active':'' ?>" href="?page=rekap">
                        <i class="bi bi-file-earmark-bar-graph"></i> Rekap
                    </a>
                </li>
            <?php endif; ?>
            <li class="nav-item">
                <a class="nav-link text-danger" href="?logout=1">
                    <i class="bi bi-box-arrow-right"></i> Keluar
                </a>
            </li>
        </ul>
    </div>

    <div class="content-area">
        <?php 
        /*
         * HALAMAN DASHBOARD
         * Menampilkan: Statistik parkir aktif, total transaksi, pendapatan hari ini, chart 7 hari terakhir
         */
        if($page == 'dashboard'): 
            // Data untuk Dashboard
            $parkir_aktif = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM tb_transaksi WHERE status='masuk'"));
            $total_transaksi = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM tb_transaksi"));
            $pendapatan_hari_ini = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(biaya_total) as total FROM tb_transaksi WHERE DATE(waktu_keluar)=CURDATE()"))['total'] ?? 0;
            
            // Data untuk Chart (7 hari terakhir)
            $chart_labels = [];
            $chart_data = [];
            for($i = 6; $i >= 0; $i--) {
                $date = date('Y-m-d', strtotime("-$i days"));
                $chart_labels[] = date('d M', strtotime($date));
                $result = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(biaya_total) as total FROM tb_transaksi WHERE DATE(waktu_keluar)='$date'"));
                $chart_data[] = $result['total'] ?? 0;
            }
        ?>
            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <div class="stats-card">
                        <div class="stats-icon bg-primary bg-opacity-10 text-primary">
                            <i class="bi bi-car-front"></i>
                        </div>
                        <h6 class="text-muted mb-1">Parkir Aktif</h6>
                        <h2 class="fw-bold mb-0"><?= $parkir_aktif ?></h2>
                        <small class="text-muted">Kendaraan sedang parkir</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card">
                        <div class="stats-icon bg-success bg-opacity-10 text-success">
                            <i class="bi bi-clipboard-data"></i>
                        </div>
                        <h6 class="text-muted mb-1">Total Transaksi</h6>
                        <h2 class="fw-bold mb-0"><?= $total_transaksi ?></h2>
                        <small class="text-muted">Semua transaksi</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card">
                        <div class="stats-icon bg-warning bg-opacity-10 text-warning">
                            <i class="bi bi-cash-stack"></i>
                        </div>
                        <h6 class="text-muted mb-1">Pendapatan Hari Ini</h6>
                        <h2 class="fw-bold mb-0">Rp <?= number_format($pendapatan_hari_ini) ?></h2>
                        <small class="text-muted"><?= date('d F Y') ?></small>
                    </div>
                </div>
            </div>

            <!-- Chart -->
            <div class="card p-4">
                <h5 class="fw-bold mb-3">Grafik Pendapatan 7 Hari Terakhir</h5>
                <canvas id="revenueChart" style="max-height: 300px;"></canvas>
            </div>

            <script>
                /*
                 * CHART.JS - Grafik Pendapatan 7 Hari Terakhir
                 * Input: Data labels dan pendapatan dari PHP
                 * Output: Line chart di canvas
                 */
                const ctx = document.getElementById('revenueChart').getContext('2d');
                const revenueChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: <?= json_encode($chart_labels) ?>,
                        datasets: [{
                            label: 'Pendapatan (Rp)',
                            data: <?= json_encode($chart_data) ?>,
                            backgroundColor: 'rgba(13, 110, 253, 0.1)',
                            borderColor: 'rgba(13, 110, 253, 1)',
                            borderWidth: 2,
                            tension: 0.4,
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: true,
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top'
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return 'Rp ' + value.toLocaleString('id-ID');
                                    }
                                }
                            }
                        }
                    }
                });
                // End CHART.JS
            </script>

        <?php 
        /*
         * HALAMAN USER (Admin Only)
         * Menampilkan: Form tambah/edit user, tabel daftar user
         */
        elseif($page == 'user' && $role == 'admin'): 
            $e = null; 
            if(isset($_GET['edit'])){ 
                $res = mysqli_query($conn, "SELECT * FROM tb_user WHERE id_user='$_GET[edit]'"); 
                $e = mysqli_fetch_assoc($res); 
            } 
        ?>
            <div class="card p-4 mb-4">
                <h6 class="fw-bold mb-3"><?= $e ? 'Edit User' : 'Tambah User' ?></h6>
                <form method="POST" class="row g-2">
                    <input type="hidden" name="aksi" value="<?= $e ? 'edit_user' : 'tambah_user' ?>">
                    <input type="hidden" name="id" value="<?= isset($e['id_user'])?$e['id_user']:'' ?>">
                    <div class="col-md-3">
                        <input type="text" name="nama" class="form-control" placeholder="Nama Lengkap" value="<?= isset($e['nama_lengkap'])?$e['nama_lengkap']:'' ?>" required>
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="user" class="form-control" placeholder="Username" value="<?= isset($e['username'])?$e['username']:'' ?>" required>
                    </div>
                    <div class="col-md-2">
                        <input type="text" name="pass" class="form-control" placeholder="Password" value="<?= isset($e['password'])?$e['password']:'' ?>" required>
                    </div>
                    <div class="col-md-2">
                        <select name="role_u" class="form-select">
                            <option value="admin" <?=isset($e)&&$e['role']=='admin'?'selected':''?>>Admin</option>
                            <option value="petugas" <?=isset($e)&&$e['role']=='petugas'?'selected':''?>>Petugas</option>
                            <option value="owner" <?=isset($e)&&$e['role']=='owner'?'selected':''?>>Owner</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100"><?= $e ? 'Update' : 'Simpan' ?></button>
                    </div>
                </form>
            </div>
            
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Username</th>
                                <th>Role</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $q=mysqli_query($conn,"SELECT * FROM tb_user ORDER BY id_user DESC"); 
                            while($r=mysqli_fetch_assoc($q)): ?>
                            <tr>
                                <td><?=$r['nama_lengkap']?></td>
                                <td><?=$r['username']?></td>
                                <td><span class="badge bg-info"><?=ucfirst($r['role'])?></span></td>
                                <td class="text-center">
                                    <a href="?page=user&edit=<?=$r['id_user']?>" class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil"></i>
                                    </a> 
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="aksi" value="hapus_user">
                                        <input type="hidden" name="id" value="<?=$r['id_user']?>">
                                        <button class="btn btn-sm btn-danger" onclick="return confirm('Hapus user ini?')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php 
        /*
         * HALAMAN TARIF (Admin Only)
         * Menampilkan: Form tambah/edit tarif, tabel daftar tarif
         */
        elseif($page == 'tarif' && $role == 'admin'): 
            $e = null; 
            if(isset($_GET['edit'])){ 
                $res = mysqli_query($conn, "SELECT * FROM tb_tarif WHERE id_tarif='$_GET[edit]'"); 
                $e = mysqli_fetch_assoc($res); 
            } 
        ?>
            <div class="card p-4 mb-4">
                <h6 class="fw-bold mb-3"><?= $e ? 'Edit Tarif' : 'Tambah Tarif' ?></h6>
                <form method="POST" class="row g-2">
                    <input type="hidden" name="aksi" value="<?= $e ? 'edit_tarif' : 'tambah_tarif' ?>">
                    <input type="hidden" name="id" value="<?= isset($e['id_tarif'])?$e['id_tarif']:'' ?>">
                    <div class="col-md-5">
                        <input type="text" name="jenis" class="form-control" placeholder="Jenis Kendaraan" value="<?= isset($e['jenis_kendaraan'])?$e['jenis_kendaraan']:'' ?>" required>
                    </div>
                    <div class="col-md-5">
                        <input type="number" name="tarif" class="form-control" placeholder="Tarif per Jam" value="<?= isset($e['tarif_per_jam'])?$e['tarif_per_jam']:'' ?>" required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100"><?= $e ? 'Update' : 'Tambah' ?></button>
                    </div>
                </form>
            </div>
            
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Jenis Kendaraan</th>
                                <th>Tarif per Jam</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $q=mysqli_query($conn,"SELECT * FROM tb_tarif ORDER BY id_tarif DESC"); 
                            while($r=mysqli_fetch_assoc($q)): ?>
                            <tr>
                                <td><?=$r['jenis_kendaraan']?></td>
                                <td>Rp <?=number_format($r['tarif_per_jam'])?></td>
                                <td class="text-center">
                                    <a href="?page=tarif&edit=<?=$r['id_tarif']?>" class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil"></i>
                                    </a> 
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="aksi" value="hapus_tarif">
                                        <input type="hidden" name="id" value="<?=$r['id_tarif']?>">
                                        <button class="btn btn-sm btn-danger" onclick="return confirm('Hapus tarif ini?')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php 
        /*
         * HALAMAN AREA PARKIR (Admin Only)
         * Menampilkan: Form tambah/edit area, tabel area dengan status kapasitas
         */
        elseif($page == 'area' && $role == 'admin'): 
            $e = null; 
            if(isset($_GET['edit'])){ 
                $res = mysqli_query($conn, "SELECT * FROM tb_area_parkir WHERE id_area='$_GET[edit]'"); 
                $e = mysqli_fetch_assoc($res); 
            } 
        ?>
            <div class="card p-4 mb-4">
                <h6 class="fw-bold mb-3"><?= $e ? 'Edit Area' : 'Tambah Area' ?></h6>
                <form method="POST" class="row g-2">
                    <input type="hidden" name="aksi" value="<?= $e ? 'edit_area' : 'tambah_area' ?>">
                    <input type="hidden" name="id" value="<?= isset($e['id_area'])?$e['id_area']:'' ?>">
                    <div class="col-md-5">
                        <input type="text" name="nama_a" class="form-control" placeholder="Nama Area" value="<?= isset($e['nama_area'])?$e['nama_area']:'' ?>" required>
                    </div>
                    <div class="col-md-5">
                        <input type="number" name="kapasitas" class="form-control" placeholder="Kapasitas" value="<?= isset($e['kapasitas'])?$e['kapasitas']:'' ?>" required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100"><?= $e ? 'Update' : 'Simpan' ?></button>
                    </div>
                </form>
            </div>
            
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Nama Area</th>
                                <th>Kapasitas</th>
                                <th>Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $q=mysqli_query($conn,"SELECT * FROM tb_area_parkir ORDER BY id_area DESC"); 
                            while($r=mysqli_fetch_assoc($q)): 
                                $sisa = $r['kapasitas'] - $r['terisi'];
                                $penuh = $r['terisi'] >= $r['kapasitas'];
                            ?>
                            <tr>
                                <td><?=$r['nama_area']?></td>
                                <td><?=$r['terisi']?> / <?=$r['kapasitas']?></td>
                                <td>
                                    <?php if($penuh): ?>
                                        <span class="badge bg-danger">PENUH</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Tersedia <?=$sisa?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <a href="?page=area&edit=<?=$r['id_area']?>" class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil"></i>
                                    </a> 
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="aksi" value="hapus_area">
                                        <input type="hidden" name="id" value="<?=$r['id_area']?>">
                                        <button class="btn btn-sm btn-danger" onclick="return confirm('Hapus area ini?')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
   
        <?php 
        /*
         * HALAMAN LOG AKTIVITAS (Admin Only)
         * Menampilkan: Tabel log aktivitas user (100 terakhir)
         */
        elseif($page == 'log' && $role == 'admin'): ?>
            <div class="card p-4 mb-3 no-print">
                <h5 class="fw-bold mb-0">Log Aktivitas</h5>
            </div>
            
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>User</th>
                                <th>Aktivitas</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $q=mysqli_query($conn,"SELECT l.*, u.nama_lengkap FROM tb_log_aktivitas l JOIN tb_user u ON l.id_user=u.id_user ORDER BY l.id_log DESC LIMIT 100"); 
                            while($r=mysqli_fetch_assoc($q)): ?>
                            <tr>
                                <td><?=$r['waktu_aktivitas']?></td>
                                <td><?=$r['nama_lengkap']?></td>
                                <td><?=$r['aktivitas']?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
        <?php 
        /*
         * HALAMAN TRANSAKSI (Petugas & Admin)
         * Menampilkan: Scanner QR, form masuk kendaraan, tabel parkir aktif
         */
        elseif($page == 'transaksi' && $role != 'owner'): ?>
            
            <!-- AREA SCAN (3 IN 1: Scan / Upload / Manual) -->
            <div class="card p-4 mb-4 shadow-sm">
                <h5 class="fw-bold text-primary mb-3">
                    <i class="bi bi-qr-code-scan"></i> Keluar Kendaraan
                </h5>
                
                <!-- Scanner / Upload Area -->
                <div id="scanner-wrapper"></div>
                <div id="upload-area" onclick="document.getElementById('qr-input-file').click()">
                    <i class="bi bi-cloud-upload"></i>
                    <p class="mb-0 fw-bold">Klik untuk Upload Barcode</p>
                    <small class="text-muted">atau drag & drop file</small>
                </div>
                <input type="file" id="qr-input-file" accept="image/*" class="d-none">
                
                <!-- Scanner Controls (Compact) -->
                <div class="scanner-controls no-print">
                    <button id="toggle-scan" class="btn btn-primary">
                        <i class="bi bi-camera-video"></i> <span id="scan-text">Aktifkan Kamera</span>
                    </button>
                </div>
                
                <!-- Manual Input Form (Hidden by default) -->
                <div id="manual-form" class="mt-3" style="display: none;">
                    <form method="POST" class="row g-2">
                        <input type="hidden" name="aksi" value="keluar_parkir_by_kode">
                        <div class="col-md-9">
                            <input type="text" name="kode_parkir" class="form-control" placeholder="Masukkan kode parkir manual" required>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-success w-100">Proses</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- FORM MASUK KENDARAAN (HAPUS FIELD PEMILIK) -->
            <?php 
            $et = null; 
            if(isset($_GET['edit_p'])){ 
                $resP = mysqli_query($conn, "SELECT t.*, k.plat_nomor, k.warna FROM tb_transaksi t JOIN tb_kendaraan k ON t.id_kendaraan = k.id_kendaraan WHERE t.id_parkir='$_GET[edit_p]'"); 
                $et = mysqli_fetch_assoc($resP); 
            } 
            ?>
            <div class="card p-4 mb-4 shadow-sm">
                <h5 class="fw-bold <?= $et ? 'text-warning' : 'text-success' ?> mb-3">
                    <?= $et ? '<i class="bi bi-pencil-square"></i> Edit Data Parkir' : '<i class="bi bi-plus-circle"></i> Input Masuk Kendaraan' ?>
                </h5>
                <form method="POST" class="row g-3">
                    <input type="hidden" name="aksi" value="<?= $et ? 'edit_parkir' : 'masuk_parkir' ?>">
                    <?php if($et): ?>
                        <input type="hidden" name="id_p" value="<?= $et['id_parkir'] ?>">
                        <input type="hidden" name="id_k" value="<?= $et['id_kendaraan'] ?>">
                    <?php endif; ?>

                    <div class="col-md-3">
                        <label class="small fw-bold">Plat Nomor</label>
                        <input type="text" name="plat" class="form-control" value="<?= isset($et['plat_nomor']) ? $et['plat_nomor'] : '' ?>" placeholder="BK 1234 AB" required>
                    </div>
                    <div class="col-md-2">
                        <label class="small fw-bold">Warna</label>
                        <input type="text" name="warna" class="form-control" value="<?= isset($et['warna']) ? $et['warna'] : '' ?>" placeholder="Hitam">
                    </div>
                    <div class="col-md-2">
                        <label class="small fw-bold">Jenis Kendaraan</label>
                        <select name="jenis_k" class="form-select" required>
                            <option value="">Pilih Jenis</option>
                            <?php 
                            $t=mysqli_query($conn,"SELECT DISTINCT jenis_kendaraan FROM tb_tarif ORDER BY jenis_kendaraan"); 
                            while($rt=mysqli_fetch_assoc($t)): 
                                $selected = (isset($et['jenis_kendaraan']) && $et['jenis_kendaraan'] == $rt['jenis_kendaraan']) ? 'selected' : '';
                            ?>
                            <option value="<?= $rt['jenis_kendaraan'] ?>" <?= $selected ?>><?= $rt['jenis_kendaraan'] ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <!-- CUSTOM SELECT AREA -->
                    <div class="col-md-3">
                        <label class="small fw-bold">Area Parkir</label>
                        <div class="area-search-container">
                            <input type="text" id="areaSearchInput" class="form-control" placeholder="Cari area..." autocomplete="off" required>
                            <div class="area-select-wrapper" id="areaSelectWrapper">
                                <?php 
                                $a=mysqli_query($conn,"SELECT * FROM tb_area_parkir ORDER BY nama_area"); 
                                while($ra=mysqli_fetch_assoc($a)): 
                                    $sisa = $ra['kapasitas'] - $ra['terisi'];
                                    $disabled = ($sisa <= 0 && (!$et || $et['id_area'] != $ra['id_area'])) ? 'disabled' : '';
                                    $selected = ($et && $et['id_area'] == $ra['id_area']) ? 'selected' : '';
                                    $displayText = htmlspecialchars($ra['nama_area']) . " (Sisa: {$sisa})" . ($sisa <= 0 ? ' - PENUH' : '');
                                ?>
                                <div class="area-option <?= $disabled ?> <?= $selected ?>" 
                                     data-id="<?= $ra['id_area'] ?>" 
                                     data-text="<?= $displayText ?>">
                                    <?= $displayText ?>
                                </div>
                                <?php endwhile; ?>
                            </div>
                            <input type="hidden" name="id_a" id="selectedAreaId" value="<?= $et['id_area']??'' ?>" required>
                        </div>
                    </div>

                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn <?= $et ? 'btn-warning' : 'btn-success' ?> w-100">
                            <?= $et ? 'UPDATE' : 'MASUK' ?>
                        </button>
                        <?php if($et): ?>
                            <a href="?page=transaksi" class="btn btn-secondary ms-2">BATAL</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- TABEL TRANSAKSI -->
            <div class="card shadow-sm no-print">
                <div class="table-header-integrated">
                    <h5 class="m-0 fw-bold text-primary">Daftar Parkir Aktif</h5>
                    <div>
                        <input type="text" id="searchPlat" class="form-control" placeholder="Cari Plat..." onkeyup="filterTable()" style="max-width: 250px;">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle" id="transaksiTable">
                        <thead class="table-light">
                            <tr>
                                <th>Waktu Masuk</th>
                                <th>Plat Nomor</th>
                                <th>Jenis</th>
                                <th>Area</th>
                                <th class="text-center">Kode Parkir</th>
                                <th class="text-center">Barcode</th>
                                <th>Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $qh=mysqli_query($conn,"SELECT t.*, k.plat_nomor, k.jenis_kendaraan, k.warna, a.nama_area FROM tb_transaksi t JOIN tb_kendaraan k ON t.id_kendaraan=k.id_kendaraan JOIN tb_area_parkir a ON t.id_area=a.id_area WHERE t.status='masuk' ORDER BY t.waktu_masuk DESC"); 
                            while($rh=mysqli_fetch_assoc($qh)): 
                            ?>
                            <tr>
                                <td><?= date('d/m/Y H:i', strtotime($rh['waktu_masuk'])) ?></td>
                                <td><strong><?= $rh['plat_nomor'] ?></strong></td>
                                <td><?= $rh['jenis_kendaraan'] ?></td>
                                <td><?= $rh['nama_area'] ?></td>
                                <td class="text-center"><code><?= $rh['kode_parkir'] ?></code></td>
                                <td class="text-center">
                                    <div id="qrcode-<?= $rh['id_parkir'] ?>" class="table-qr"></div>
                                </td>
                                <td><span class="badge bg-success">Aktif</span></td>
                                <td class="text-center">
                                    <a href="?page=transaksi&edit_p=<?= $rh['id_parkir'] ?>" class="btn btn-sm btn-warning" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="?page=struk&id=<?= $rh['id_parkir'] ?>" class="btn btn-sm btn-info text-white" title="Cetak Karcis">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Hapus data ini?')">
                                        <input type="hidden" name="aksi" value="hapus_parkir">
                                        <input type="hidden" name="id_p" value="<?= $rh['id_parkir'] ?>">
                                        <input type="hidden" name="id_k" value="<?= $rh['id_kendaraan'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            
                            <?php if(mysqli_num_rows($qh) == 0): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">
                                        <i class="bi bi-inbox" style="font-size: 48px;"></i>
                                        <p class="mt-2 mb-0">Tidak ada kendaraan parkir aktif</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <script>
                /*
                 * GENERATE QR CODE - Tabel Transaksi
                 * Input: Kode parkir dari database
                 * Output: QR Code untuk setiap baris tabel
                 */
                document.addEventListener("DOMContentLoaded", function() {
                    <?php 
                    mysqli_data_seek($qh, 0);
                    while($rh=mysqli_fetch_assoc($qh)): 
                    ?>
                    new QRCode(document.getElementById("qrcode-<?= $rh['id_parkir'] ?>"), {
                        text: "<?= $rh['kode_parkir'] ?>",
                        width: 40,
                        height: 40,
                        colorDark: "#000000",
                        colorLight: "#ffffff",
                        correctLevel: QRCode.CorrectLevel.L
                    });
                    <?php endwhile; ?>
                });
                // End GENERATE QR CODE
            </script>

            <script>
                /*
                 * QR SCANNER (3 in 1: Camera Toggle + Upload + Manual)
                 * Input: QR Code dari kamera atau file upload atau input manual
                 * Proses: Scan QR, kirim POST form untuk proses keluar parkir
                 * Output: Redirect dengan popup sukses atau pesan error
                 */
                let html5QrcodeScanner = null;
                let isScanning = false;
                
                const toggleBtn = document.getElementById('toggle-scan');
                const scanText = document.getElementById('scan-text');
                const scannerWrapper = document.getElementById('scanner-wrapper');
                const uploadArea = document.getElementById('upload-area');
                const manualForm = document.getElementById('manual-form');
                const qrInputFile = document.getElementById('qr-input-file');

                // Toggle Camera
                toggleBtn.addEventListener('click', function() {
                    if (!isScanning) {
                        startScanner();
                        scanText.textContent = 'Matikan Kamera';
                        toggleBtn.classList.remove('btn-primary');
                        toggleBtn.classList.add('btn-danger');
                        toggleBtn.innerHTML = '<i class="bi bi-stop-circle"></i> <span id="scan-text">Matikan Kamera</span>';
                        scannerWrapper.style.display = 'block';
                        uploadArea.style.display = 'none';
                        manualForm.style.display = 'none';
                    } else {
                        stopScanner();
                        scanText.textContent = 'Aktifkan Kamera';
                        toggleBtn.classList.remove('btn-danger');
                        toggleBtn.classList.add('btn-primary');
                        toggleBtn.innerHTML = '<i class="bi bi-camera-video"></i> <span id="scan-text">Aktifkan Kamera</span>';
                        scannerWrapper.style.display = 'none';
                        uploadArea.style.display = 'flex';
                        manualForm.style.display = 'block';
                    }
                });

                // Upload File
                qrInputFile.addEventListener('change', e => {
                    if (e.target.files.length == 0) return;
                    const imageFile = e.target.files[0];
                    const html5QrCode = new Html5Qrcode("scanner-wrapper");
                    html5QrCode.scanFile(imageFile, true)
                    .then(decodedText => {
                        processResult(decodedText);
                    })
                    .catch(err => {
                        alert("Gagal membaca barcode dari gambar.");
                    });
                });

                function startScanner() {
                    if(isScanning) return;
                    html5QrcodeScanner = new Html5Qrcode("scanner-wrapper");
                    const config = { fps: 120, qrbox: { width: 250, height: 250 }, aspectRatio: 1.0 };
                    
                    html5QrcodeScanner.start({ facingMode: "environment" }, config, 
                    (decodedText, decodedResult) => {
                        processResult(decodedText);
                    },
                    (errorMessage) => {}).catch(err => {
                        console.error("Error starting scanner", err);
                    });
                    isScanning = true;
                }
                
                function stopScanner() {
                    if(!isScanning) return;
                    if (html5QrcodeScanner) {
                        html5QrcodeScanner.stop().then(() => {
                            html5QrcodeScanner.clear();
                        }).catch(err => console.error("Failed to stop", err));
                    }
                    isScanning = false;
                }

                function processResult(decodedText) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = 'index.php?page=transaksi';
                    
                    const aksiInput = document.createElement('input');
                    aksiInput.type = 'hidden';
                    aksiInput.name = 'aksi';
                    aksiInput.value = 'keluar_parkir_by_kode';
                    form.appendChild(aksiInput);
                    
                    const codeInput = document.createElement('input');
                    codeInput.type = 'hidden';
                    codeInput.name = 'kode_parkir';
                    codeInput.value = decodedText;
                    form.appendChild(codeInput);
                    
                    const clientShownInput = document.createElement('input');
                    clientShownInput.type = 'hidden';
                    clientShownInput.name = 'client_shown';
                    clientShownInput.value = '1';
                    form.appendChild(clientShownInput);
                    
                    document.body.appendChild(form);
                    
                    try {
                        const pop = document.getElementById('successPopup');
                        if(pop) pop.style.display = 'flex';
                    } catch(e) { console.error(e); }
                    
                    setTimeout(function(){ form.submit(); }, 700);
                }
                
                // Show scanner by default, hide upload & manual
                window.addEventListener('load', function() {
                    startScanner();
                    scannerWrapper.style.display = 'block';
                    uploadArea.style.display = 'none';
                    manualForm.style.display = 'none';
                    scanText.textContent = 'Matikan Kamera';
                    toggleBtn.classList.remove('btn-primary');
                    toggleBtn.classList.add('btn-danger');
                    toggleBtn.innerHTML = '<i class="bi bi-stop-circle"></i> <span id="scan-text">Matikan Kamera</span>';
                });
                // End QR SCANNER
            </script>

            <script>
                /*
                 * FILTER TABEL - Search Plat Nomor
                 * Input: Keyword dari input search
                 * Output: Filter tabel berdasarkan plat nomor
                 */
                function filterTable() {
                    var input, filter, table, tr, td, i, txtValue;
                    input = document.getElementById("searchPlat");
                    filter = input.value.toUpperCase();
                    table = document.getElementById("transaksiTable");
                    tr = table.getElementsByTagName("tr");
                    
                    for (i = 1; i < tr.length; i++) {
                        td = tr[i].getElementsByTagName("td")[1];
                        if (td) {
                            txtValue = td.textContent || td.innerText;
                            if (txtValue.toUpperCase().indexOf(filter) > -1) {
                                tr[i].style.display = "";
                            } else {
                                tr[i].style.display = "none";
                            }
                        }       
                    }
                }
                // End FILTER TABEL
            </script>
            
            <script>
                /*
                 * AREA SEARCH SELECT - Custom Dropdown dengan Search
                 * Input: Ketikan user di input field
                 * Output: Filter dan pilih area parkir
                 */
                document.addEventListener("DOMContentLoaded", function() {
                    const areaInput = document.getElementById('areaSearchInput');
                    const areaWrapper = document.getElementById('areaSelectWrapper');
                    const areaOptions = areaWrapper.querySelectorAll('.area-option');
                    const hiddenInput = document.getElementById('selectedAreaId');

                    const initialSelected = areaWrapper.querySelector('.area-option.selected');
                    if(initialSelected) {
                        areaInput.value = initialSelected.dataset.text;
                    }

                    function filterAreas() {
                        const val = areaInput.value.toLowerCase().trim();
                        areaOptions.forEach(opt => {
                            const text = opt.dataset.text.toLowerCase();
                            opt.style.display = (val === '' || text.includes(val)) ? '' : 'none';
                        });
                        areaWrapper.classList.add('show');
                    }

                    areaInput.addEventListener('focus', () => {
                        areaWrapper.classList.add('show');
                        filterAreas();
                    });

                    areaInput.addEventListener('input', filterAreas);

                    areaInput.addEventListener('blur', () => {
                        setTimeout(() => areaWrapper.classList.remove('show'), 150);
                    });

                    areaOptions.forEach(opt => {
                        opt.addEventListener('mousedown', (e) => {
                            if (!opt.classList.contains('disabled')) {
                                areaInput.value = opt.dataset.text;
                                hiddenInput.value = opt.dataset.id;
                                areaWrapper.classList.remove('show');
                            }
                            e.preventDefault();
                        });
                    });
                });
                // End AREA SEARCH SELECT
            </script>

        <?php 
        /*
         * HALAMAN STRUK/KARCIS
         * Menampilkan: Karcis parkir dengan QR Code untuk dicetak
         */
        elseif($page == 'struk'): 
            $id = isset($_GET['id'])?$_GET['id']:0; 
            $sql="SELECT t.*, k.*, tr.tarif_per_jam FROM tb_transaksi t JOIN tb_kendaraan k ON t.id_kendaraan=k.id_kendaraan JOIN tb_tarif tr ON t.id_tarif=tr.id_tarif WHERE t.id_parkir='$id'"; 
            if($id==0) $sql.=" ORDER BY id_parkir DESC LIMIT 1"; 
            $ds=mysqli_fetch_assoc(mysqli_query($conn,$sql)); 
            
            if(empty($ds['kode_parkir'])) {
                function generateRandomString($length = 10) {
                    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
                    $charactersLength = strlen($characters);
                    $randomString = '';
                    for ($i = 0; $i < $length; $i++) {
                        $randomString .= $characters[rand(0, $charactersLength - 1)];
                    }
                    return $randomString;
                }
                $kode_parkir = generateRandomString(10);
                mysqli_query($conn, "UPDATE tb_transaksi SET kode_parkir='$kode_parkir' WHERE id_parkir='{$ds['id_parkir']}'");
                $ds['kode_parkir'] = $kode_parkir;
            }
        ?>
        <div class="printable-area text-center bg-white p-5 border mx-auto shadow-sm" style="max-width: 400px;">
            <h4 class="fw-bold">KARCIS PARKIR</h4>
            <hr>
            <h2 class="fw-bold"><?=$ds['plat_nomor']?></h2>
            <p class="mb-1"><?=$ds['jenis_kendaraan']?> | <?=$ds['warna']?></p>
            <p class="mb-3">Masuk: <?=date('d/m/Y H:i', strtotime($ds['waktu_masuk']))?></p>
            
            <!-- Tambahan Info Petugas -->
            <p class="text-muted mb-1"><small>Petugas: <?=$_SESSION['nama']?></small></p>
            <hr>

            <h5 class="fw-bold mb-2">Kode Karcis:</h5>
            <h3 class="mb-3"><?=$ds['kode_parkir']?></h3>
            
            <div id="struk-qrcode"></div>

            <script>
                /*
                 * GENERATE QR CODE - Struk Karcis
                 * Input: Kode parkir dari database
                 * Output: QR Code untuk dicetak di karcis
                 */
                document.addEventListener("DOMContentLoaded", function() {
                    new QRCode(document.getElementById("struk-qrcode"), {
                        text: "<?=$ds['kode_parkir']?>",
                        width: 200,
                        height: 200,
                        colorDark: "#000000",
                        colorLight: "#ffffff",
                        correctLevel: QRCode.CorrectLevel.H
                    });
                });
                // End GENERATE QR CODE
            </script>
            
            <button onclick="window.print()" class="btn btn-primary no-print w-100 mb-2 mt-3">
                <i class="bi bi-printer"></i> CETAK KARCIS
            </button>
            <a href="?page=transaksi" class="btn btn-outline-secondary no-print w-100">Kembali</a>
        </div>

        <?php 
        /*
         * HALAMAN REKAP (Admin & Owner)
         * Menampilkan: Tab harian dan periode dengan filter, export Excel/PDF/Print
         */
        elseif($page == 'rekap' && ($role == 'admin' || $role == 'owner')): ?>
            <!-- Tab Navigation -->
            <ul class="nav nav-tabs mb-4 no-print" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="harian-tab" data-bs-toggle="tab" data-bs-target="#harian" type="button" role="tab">
                        <i class="bi bi-calendar-day"></i> Harian
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="periode-tab" data-bs-toggle="tab" data-bs-target="#periode" type="button" role="tab">
                        <i class="bi bi-calendar-range"></i> Periode
                    </button>
                </li>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content">
                <!-- TAB HARIAN -->
                <div class="tab-pane fade show active" id="harian" role="tabpanel">
                    <div class="card p-4 mb-4 no-print">
                        <form method="GET" class="row g-2">
                            <input type="hidden" name="page" value="rekap">
                            <div class="col-md-3">
                                <input type="date" name="tgl" class="form-control" value="<?=isset($_GET['tgl'])?$_GET['tgl']:date('Y-m-d')?>">
                            </div>
                            <div class="col-auto">
                                <button type="submit" class="btn btn-dark">
                                    <i class="bi bi-search"></i> Filter
                                </button>
                            </div>
                            <div class="col-auto">
                                <button onclick="window.print()" type="button" class="btn btn-primary">
                                    <i class="bi bi-printer"></i> Cetak
                                </button>
                            </div>
                            <div class="col-auto">
                                <a href="?page=rekap&export=excel&tgl=<?=isset($_GET['tgl'])?$_GET['tgl']:date('Y-m-d')?>&type=harian" class="btn btn-success">
                                    <i class="bi bi-file-earmark-excel"></i> Excel
                                </a>
                            </div>
                            <div class="col-auto">
                                <button type="button" onclick="exportPDFHarian()" class="btn btn-danger">
                                    <i class="bi bi-file-earmark-pdf"></i> PDF
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="card p-4 printable-area">
                        <div class="text-center mb-4 only-print">
                            <h3 class="fw-bold">LAPORAN HARIAN</h3>
                            <p>Tanggal: <?=isset($_GET['tgl'])?date('d F Y', strtotime($_GET['tgl'])):date('d F Y')?></p>
                            <hr>
                        </div>
                        
                        <?php 
                        $tgl_ringkas=isset($_GET['tgl'])?$_GET['tgl']:date('Y-m-d');
                        $qstat = mysqli_query($conn,"SELECT status, COUNT(*) as jml FROM tb_transaksi WHERE DATE(waktu_masuk)='$tgl_ringkas' GROUP BY status");
                        $jml_keluar = 0;
                        $jml_belum = 0;
                        while($srow = mysqli_fetch_assoc($qstat)) {
                            if($srow['status'] == 'keluar') $jml_keluar = $srow['jml'];
                            else if($srow['status'] == 'masuk') $jml_belum = $srow['jml'];
                        }
                        ?>
                        <div class="row mb-3 no-print">
                            <div class="col-md-4">
                                <div class="alert alert-success mb-0">
                                    <strong>Sudah Keluar:</strong> <?=$jml_keluar?> Kendaraan
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="alert alert-warning mb-0">
                                    <strong>Belum Keluar:</strong> <?=$jml_belum?> Kendaraan
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="alert alert-info mb-0">
                                    <strong>Total:</strong> <?=$jml_keluar + $jml_belum?> Kendaraan
                                </div>
                            </div>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-bordered" id="rekapTableHarian">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Waktu Masuk</th>
                                        <th>Waktu Keluar</th>
                                        <th>Plat Nomor</th>
                                        <th>Durasi</th>
                                        <th>Biaya</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $tgl=isset($_GET['tgl'])?$_GET['tgl']:date('Y-m-d'); 
                                    $total=0; 
                                    $jml_kendaraan=0;
                                    $qr=mysqli_query($conn,"SELECT t.*, k.plat_nomor FROM tb_transaksi t JOIN tb_kendaraan k ON t.id_kendaraan=k.id_kendaraan WHERE DATE(t.waktu_masuk)='$tgl' ORDER BY t.waktu_masuk DESC"); 
                                    while($row=mysqli_fetch_assoc($qr)): 
                                        if($row['status'] == 'keluar') $total+=$row['biaya_total'];
                                        $jml_kendaraan++;
                                        $status_badge = ($row['status'] == 'keluar') ? '<span class="badge bg-success">Keluar</span>' : '<span class="badge bg-warning">Belum Keluar</span>';
                                                                        ?>
                                <tr>
                                    <td><?=date('d/m/Y H:i', strtotime($row['waktu_masuk']))?></td>
                                    <td><?=$row['waktu_keluar'] ? date('d/m/Y H:i', strtotime($row['waktu_keluar'])) : '-'?></td>
                                    <td><strong><?=$row['plat_nomor']?></strong></td>
                                    <td><?=$row['durasi_jam'] ? $row['durasi_jam'].' Jam' : '-'?></td>
                                    <td>Rp <?=number_format($row['biaya_total'])?></td>
                                    <td><?=$status_badge?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <th colspan="4" class="text-end">TOTAL PENDAPATAN:</th>
                                    <th class="text-primary">Rp <?=number_format($total)?></th>
                                    <th><?=$jml_kendaraan?></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <!-- TAB PERIODE (RANGE TANGGAL) -->
            <div class="tab-pane fade" id="periode" role="tabpanel">
                <div class="card p-4 mb-4 no-print">
                    <form method="GET" class="row g-2">
                        <input type="hidden" name="page" value="rekap">
                        <input type="hidden" name="tab" value="periode">
                        <div class="col-md-2">
                            <label class="small fw-bold mb-1">Dari Tanggal</label>
                            <input type="date" name="tgl_dari" class="form-control" value="<?=isset($_GET['tgl_dari'])?$_GET['tgl_dari']:date('Y-m-01')?>">
                        </div>
                        <div class="col-md-2">
                            <label class="small fw-bold mb-1">Sampai Tanggal</label>
                            <input type="date" name="tgl_sampai" class="form-control" value="<?=isset($_GET['tgl_sampai'])?$_GET['tgl_sampai']:date('Y-m-d')?>">
                        </div>
                        <div class="col-auto d-flex align-items-end">
                            <button type="submit" class="btn btn-dark">
                                <i class="bi bi-search"></i> Filter
                            </button>
                        </div>
                        <div class="col-auto d-flex align-items-end">
                            <button onclick="window.print()" type="button" class="btn btn-primary">
                                <i class="bi bi-printer"></i> Cetak
                            </button>
                        </div>
                        <div class="col-auto d-flex align-items-end">
                            <a href="?page=rekap&export=excel&tgl_dari=<?=isset($_GET['tgl_dari'])?$_GET['tgl_dari']:date('Y-m-01')?>&tgl_sampai=<?=isset($_GET['tgl_sampai'])?$_GET['tgl_sampai']:date('Y-m-d')?>&type=periode" class="btn btn-success">
                                <i class="bi bi-file-earmark-excel"></i> Excel
                            </a>
                        </div>
                        <div class="col-auto d-flex align-items-end">
                            <button type="button" onclick="exportPDFPeriode()" class="btn btn-danger">
                                <i class="bi bi-file-earmark-pdf"></i> PDF
                            </button>
                        </div>
                    </form>
                </div>

                <div class="card p-4 printable-area">
                    <div class="text-center mb-4 only-print">
                        <h3 class="fw-bold">LAPORAN PERIODE</h3>
                        <p>Periode: <?=isset($_GET['tgl_dari'])?date('d F Y', strtotime($_GET['tgl_dari'])):date('d F Y', strtotime(date('Y-m-01')))?> s/d <?=isset($_GET['tgl_sampai'])?date('d F Y', strtotime($_GET['tgl_sampai'])):date('d F Y')?></p>
                        <hr>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-bordered" id="rekapTablePeriode">
                            <thead class="table-dark">
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Sudah Keluar</th>
                                    <th>Belum Keluar</th>
                                    <th>Total Kendaraan</th>
                                    <th>Total Pendapatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $tgl_dari = isset($_GET['tgl_dari']) ? $_GET['tgl_dari'] : date('Y-m-01');
                                $tgl_sampai = isset($_GET['tgl_sampai']) ? $_GET['tgl_sampai'] : date('Y-m-d');
                                $total_periode = 0;
                                
                                $qb = mysqli_query($conn, "SELECT DATE(t.waktu_masuk) as tgl, 
                                    SUM(CASE WHEN t.status='keluar' THEN 1 ELSE 0 END) as jumlah_keluar,
                                    SUM(CASE WHEN t.status='masuk' THEN 1 ELSE 0 END) as jumlah_belum,
                                    COUNT(DISTINCT t.id_kendaraan) as jumlah_kendaraan, 
                                    SUM(CASE WHEN t.status='keluar' THEN t.biaya_total ELSE 0 END) as total 
                                    FROM tb_transaksi t 
                                    WHERE DATE(t.waktu_masuk) BETWEEN '$tgl_dari' AND '$tgl_sampai' 
                                    GROUP BY DATE(t.waktu_masuk) 
                                    ORDER BY DATE(t.waktu_masuk)");
                                
                                while($row=mysqli_fetch_assoc($qb)):
                                                                        $total_periode += $row['total'];
                            ?>
                            <tr>
                                <td><?=date('d-m-Y', strtotime($row['tgl']))?></td>
                                <td><span class="badge bg-success"><?=$row['jumlah_keluar']?></span></td>
                                <td><span class="badge bg-warning"><?=$row['jumlah_belum']?></span></td>
                                <td><?=$row['jumlah_kendaraan']?></td>
                                <td>Rp <?=number_format($row['total'])?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="4" class="text-end">TOTAL PERIODE:</th>
                                <th class="text-primary">Rp <?=number_format($total_periode)?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        /*
         * EXPORT PDF HARIAN
         * Input: Data dari tabel rekap harian
         * Output: File PDF untuk laporan harian
         */
        function exportPDFHarian() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            
            const tgl = "<?=isset($_GET['tgl'])?date('d F Y', strtotime($_GET['tgl'])):date('d F Y')?>";
            doc.setFontSize(16);
            doc.text("LAPORAN HARIAN", 105, 20, { align: 'center' });
            doc.setFontSize(12);
            doc.text("Tanggal: " + tgl, 105, 30, { align: 'center' });

            doc.autoTable({
                html: '#rekapTableHarian',
                startY: 40,
                theme: 'grid',
                headStyles: { fillColor: [13, 110, 253] }, 
                styles: { fontSize: 9 },
                footStyles: { fontStyle: 'bold', fillColor: [230, 230, 230] }
            });

            doc.save('Laporan_Harian_<?=isset($_GET['tgl'])?$_GET['tgl']:date('Y-m-d')?>.pdf');
        }
        // End EXPORT PDF HARIAN

        /*
         * EXPORT PDF PERIODE
         * Input: Data dari tabel rekap periode
         * Output: File PDF untuk laporan periode
         */
        function exportPDFPeriode() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            
            const dari = "<?=isset($_GET['tgl_dari'])?date('d F Y', strtotime($_GET['tgl_dari'])):date('d F Y', strtotime(date('Y-m-01')))?>";
            const sampai = "<?=isset($_GET['tgl_sampai'])?date('d F Y', strtotime($_GET['tgl_sampai'])):date('d F Y')?>";
            
            doc.setFontSize(16);
            doc.text("LAPORAN PERIODE", 105, 20, { align: 'center' });
            doc.setFontSize(12);
            doc.text("Periode: " + dari + " s/d " + sampai, 105, 30, { align: 'center' });

            doc.autoTable({
                html: '#rekapTablePeriode',
                startY: 40,
                theme: 'grid',
                headStyles: { fillColor: [13, 110, 253] }, 
                styles: { fontSize: 9 },
                footStyles: { fontStyle: 'bold', fillColor: [230, 230, 230] }
            });

            doc.save('Laporan_Periode_<?=isset($_GET['tgl_dari'])?$_GET['tgl_dari']:date('Y-m-01')?>_sd_<?=isset($_GET['tgl_sampai'])?$_GET['tgl_sampai']:date('Y-m-d')?>.pdf');
        }
        // End EXPORT PDF PERIODE
    </script>
    
<?php endif; ?>
</div>
</div>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    /*
     * CHECK POPUP - Tampilkan popup sukses jika ada trigger
     * Input: Session flash dari PHP
     * Output: Tampilkan modal popup sukses
     */
    function checkPopup() {
        <?php if($trigger_popup): ?>
            document.getElementById('successPopup').style.display = 'flex';
        <?php endif; ?>
    }
    // End CHECK POPUP
/*
 * CLOSE POPUP - Tutup popup sukses
 * Output: Sembunyikan modal popup
 */
function closePopup() {
    document.getElementById('successPopup').style.display = 'none';
}
// End CLOSE POPUP

window.onload = checkPopup;

/*
 * AUTO-SWITCH TABS - Berpindah ke tab berdasarkan URL parameter
 * Input: Parameter 'tab' dari URL
 * Output: Aktifkan tab yang sesuai
 */
const urlParams = new URLSearchParams(window.location.search);
if (urlParams.get('tab') === 'periode') {
    const periodeTab = document.getElementById('periode-tab');
    if (periodeTab) {
        const tab = new bootstrap.Tab(periodeTab);
        tab.show();
    }
}
// End AUTO-SWITCH TABS
</script>
</body>
</html>
