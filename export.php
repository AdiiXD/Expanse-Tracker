<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
requireLogin();

$uid = $_SESSION['user_id'];

// Ambil filter dari URL
$start = isset($_GET['start']) && $_GET['start'] !== '' ? clean($conn, $_GET['start']) : date('Y-m-01');
$end = isset($_GET['end']) && $_GET['end'] !== '' ? clean($conn, $_GET['end']) : date('Y-m-t');
$search = isset($_GET['search']) ? clean($conn, $_GET['search']) : '';
$type_filter = isset($_GET['type']) && $_GET['type'] !== '' ? clean($conn, $_GET['type']) : '';

// Build query dengan filter
$sql = "SELECT t.date, c.name AS category, t.description, t.type, t.amount, t.created_at 
        FROM transactions t 
        JOIN categories c ON t.category_id = c.id 
        WHERE t.user_id = '$uid'";

// Tambahkan filter
if ($start && $end) {
    $sql .= " AND t.date BETWEEN '$start' AND '$end'";
}
if ($search) {
    $sql .= " AND (t.description LIKE '%$search%' OR c.name LIKE '%$search%')";
}
if ($type_filter) {
    $sql .= " AND t.type = '$type_filter'";
}

$sql .= " ORDER BY t.date DESC";

$result = mysqli_query($conn, $sql);

// Set header untuk download CSV
$filename = "Laporan_Transaksi_" . date('Y-m-d') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// Buat output stream
$output = fopen('php://output', 'w');

// Tambahkan BOM untuk Excel support UTF-8
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Header kolom CSV
fputcsv($output, array(
    'Tanggal',
    'Kategori',
    'Deskripsi',
    'Tipe',
    'Jumlah (Rp)',
    'Waktu Input'
));

// Data transaksi
while ($row = mysqli_fetch_assoc($result)) {
    fputcsv($output, array(
        $row['date'],
        $row['category'],
        $row['description'],
        $row['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran',
        number_format($row['amount'], 0, ',', '.'),
        $row['created_at']
    ));
}

// Tambahkan ringkasan
mysqli_data_seek($result, 0);
$total_income = 0;
$total_expense = 0;

while ($row = mysqli_fetch_assoc($result)) {
    if ($row['type'] === 'income') {
        $total_income += $row['amount'];
    } else {
        $total_expense += $row['amount'];
    }
}

fputcsv($output, array());
fputcsv($output, array('=== RINGKASAN ===', '', '', '', '', ''));
fputcsv($output, array('Total Pemasukan', '', '', '', number_format($total_income, 0, ',', '.'), ''));
fputcsv($output, array('Total Pengeluaran', '', '', '', number_format($total_expense, 0, ',', '.'), ''));
fputcsv($output, array('Saldo Bersih', '', '', '', number_format($total_income - $total_expense, 0, ',', '.'), ''));

fclose($output);
exit;
?>