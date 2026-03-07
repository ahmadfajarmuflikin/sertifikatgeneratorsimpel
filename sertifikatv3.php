<?php
// 1. ERROR REPORTING
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 2. AUTO-DETECT AUTOLOAD DOMPDF
$found_path = null;
$paths = [
    __DIR__ . '/dompdf/autoload.inc.php',
    __DIR__ . '/vendor/autoload.php',
    __DIR__ . '/../dompdf/autoload.inc.php'
];

foreach ($paths as $path) {
    if (file_exists($path)) {
        require_once $path;
        $found_path = $path;
        break;
    }
}

if (!$found_path) {
    die("<h3>Error: File Autoload Dompdf tidak ditemukan!</h3>");
}

use Dompdf\Dompdf;
use Dompdf\Options;

// FUNGSI TANGGAL INDONESIA (PHP)
function tgl_indo($tanggal){
    $bulan = array (1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
    $split = explode('-', date('Y-m-d', strtotime($tanggal)));
    return $split[2] . ' ' . $bulan[(int)$split[1]] . ' ' . $split[0];
}

// 3. FUNGSI AMBIL GAMBAR
function get_image_data($url) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    $data = curl_exec($ch);
    $mime = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);
    return ($data) ? 'data:' . $mime . ';base64,' . base64_encode($data) : false;
}

// 4. PROSES GENERATE PDF
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_pdf'])) {
    
    $nama    = $_POST['nama'] ?: 'Donatur';
    $program = $_POST['program'] ?: 'Program Kebaikan';
    $tanggal = tgl_indo($_POST['tanggal']);
    $jenis   = $_POST['jenis_donasi'];

    // Logika Narasi PDF
    if ($jenis == 'barang') {
        $donasi_text = "berupa <strong>" . htmlspecialchars($_POST['barang']) . "</strong>";
    } else {
        $nominal = "Rp " . number_format($_POST['nominal'], 0, ',', '.') . ",-";
        $donasi_text = "sebesar <strong>$nominal</strong>";
    }

    $bg_url = "https://saranamukti.com/wp-content/uploads/2026/02/sertifikat-ysmy-3-scaled.png";
    $bg_base64 = get_image_data($bg_url);

    $options = new Options();
    $options->set('isRemoteEnabled', true);
    $options->set('isHtml5ParserEnabled', true);
    $dompdf = new Dompdf($options);

    $html = "
    <html>
    <head>
        <style>
            @page { size: A4 landscape; margin: 0; }
            body { margin: 0; padding: 0; font-family: 'Helvetica', sans-serif; width: 297mm; height: 210mm; position: relative; }
            .background { position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; }
            .main-content { width: 100%; text-align: center; position: absolute; top: 320px; }
            .nama-donatur { font-size: 30pt; font-weight: bold; color: #1a2a3a; margin: 10px 0; }
            .description { width: 80%; margin: 0 auto; font-size: 14pt; line-height: 1.5; font-style: italic; color: #333; }
            .footer-date { position: absolute; bottom: 250px; right: 120px; font-size: 14pt; font-weight: bold; }
        </style>
    </head>
    <body>
        <img src='$bg_base64' class='background'>
        <div class='main-content'>
            <div style='font-size: 16pt;'>Terimakasih Kami Ucapkan Kepada</div>
            <div class='nama-donatur'>".htmlspecialchars($nama)."</div>
            <div class='description'>
                Terima kasih atas donasi Anda $donasi_text untuk 
                <strong>".htmlspecialchars($program)."</strong>. Semoga kebaikan ini membawa berkah dan manfaat yang melimpah. Kami doakan agar Allah SWT senantiasa membalas dengan pahala yang berlipat ganda.
            </div>
        </div>
        <div class='footer-date'>Yogyakarta, $tanggal</div>
    </body>
    </html>";

    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'landscape');
    $dompdf->render();
    $dompdf->stream("Sertifikat-$nama.pdf", ["Attachment" => 1]);
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generator Sertifikat - YSMY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

    <style>
        body { background-color: #f0f2f5; padding: 50px 0; }
        .main-card { border-radius: 20px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .hidden-input { display: none; }
        
        /* CSS PNG TETAP SAMA SEPERTI SEBELUMNYA */
        #png-capture-area {
            position: absolute;
            left: -9999px;
            width: 1123px; 
            height: 794px;
            background-color: white;
            overflow: hidden;
        }
        .bg-layer { position: absolute; top: 0; left: 0; width: 1123px; height: 794px; z-index: 1; }
        .content-layer {
            position: relative;
            z-index: 10;
            width: 1123px;
            height: 850px;
            margin-top: 50px;
            text-align: center;
            font-family: Arial, sans-serif;
        }
        .png-nama { font-size: 55px; font-weight: bold; color: #1a2a3a; margin: 10px 0; }
        .png-desc { font-size: 18px; width: 900px; margin: 0 auto; line-height: 1.2; font-style: italic; color: #333; }
        .png-tgl { position: absolute; bottom: 350px; right: 150px; font-size: 15px; font-weight: bold; }
    </style>
</head>
<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card main-card p-4">
                <h4 class="fw-bold text-success mb-4 text-center">Sertifikat Generator YSMY</h4>
                <form method="POST" id="formSertifikat">
                    <div class="mb-3">
                        <label class="form-label">Nama Donatur</label>
                        <input type="text" name="nama" id="in_nama" class="form-control" placeholder="Contoh: Ahmad Fajar Muflikin" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Program</label>
                        <input type="text" name="program" id="in_program" class="form-control" placeholder="Contoh: Pembangunan Mushola / Sedekah Anak Yatim" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Jenis Donasi</label>
                        <select name="jenis_donasi" id="jenis_donasi" class="form-select">
                            <option value="uang">Uang (Nominal Rupiah)</option>
                            <option value="barang">Barang (Material/Sembako)</option>
                        </select>
                    </div>

                    <div class="row mb-3">
                        <div class="col-6" id="box_nominal">
                            <label class="form-label">Nominal</label>
                            <input type="number" name="nominal" id="in_nominal" class="form-control" placeholder="Contoh: 500000">
                        </div>

                        <div class="col-6 hidden-input" id="box_barang">
                            <label class="form-label">Nama/Detail Barang</label>
                            <input type="text" name="barang" id="in_barang" class="form-control" placeholder="Contoh: 10 Sak Semen Gresik">
                        </div>

                        <div class="col-6">
                            <label class="form-label">Tanggal</label>
                            <input type="date" name="tanggal" id="in_tanggal" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-6"><button type="submit" name="generate_pdf" class="btn btn-danger w-100 fw-bold">PDF</button></div>
                        <div class="col-6"><button type="button" id="btn-png" class="btn btn-success w-100 fw-bold">PNG</button></div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div id="png-capture-area">
    <img src="https://saranamukti.com/wp-content/uploads/2026/02/sertifikat-ysmy-3-scaled.png" class="bg-layer">
    <div class="content-layer">
        <div style="padding-top: 275px; font-size: 22px;">Terimakasih Kami Ucapkan Kepada</div>
        <div id="target_nama" class="png-nama">Donatur</div>
        <div id="target_desc" class="png-desc"></div>
        <div id="target_tgl" class="png-tgl">Yogyakarta, --</div>
    </div>
</div>

<script>
    // SCRIPT TOGGLE JENIS DONASI
    const selectJenis = document.getElementById('jenis_donasi');
    const boxNominal = document.getElementById('box_nominal');
    const boxBarang = document.getElementById('box_barang');

    selectJenis.addEventListener('change', function() {
        if (this.value === 'uang') {
            boxNominal.style.display = 'block';
            boxBarang.style.display = 'none';
        } else {
            boxNominal.style.display = 'none';
            boxBarang.style.display = 'block';
        }
    });

    // SCRIPT GENERATE PNG
    document.getElementById('btn-png').addEventListener('click', function() {
        const nama = document.getElementById('in_nama').value || 'Donatur';
        const prog = document.getElementById('in_program').value || 'Program';
        const tglInput = document.getElementById('in_tanggal').value;
        const jenis = selectJenis.value;

        let donasiText = "";
        if (jenis === 'uang') {
            const nom = document.getElementById('in_nominal').value;
            const nominal = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(nom);
            donasiText = `sebesar <b>${nominal},-</b>`;
        } else {
            const brg = document.getElementById('in_barang').value || 'Barang';
            donasiText = `berupa <b>${brg}</b>`;
        }

        const tgl = new Date(tglInput).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });

        document.getElementById('target_nama').innerText = nama;
        document.getElementById('target_desc').innerHTML = `Terima kasih atas donasi Anda ${donasiText} untuk <b>${prog}</b>. Semoga kebaikan ini membawa berkah dan manfaat yang melimpah. Kami doakan agar Allah SWT senantiasa membalas dengan pahala yang berlipat ganda.`;
        document.getElementById('target_tgl').innerText = `Yogyakarta, ${tgl}`;

        html2canvas(document.getElementById('png-capture-area'), {
            useCORS: true,
            scale: 2,
            width: 1123,
            height: 794
        }).then(canvas => {
            const link = document.createElement('a');
            link.download = `Sertifikat-${nama}.png`;
            link.href = canvas.toDataURL("image/png");
            link.click();
        });
    });
</script>
</body>
</html>
