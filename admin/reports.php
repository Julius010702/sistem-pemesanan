<?php
$page_title = "Laporan Penjualan";
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

// default last 30 days
$stmt = $pdo->prepare("
    SELECT DATE(created_at) as date, COUNT(*) as orders, COALESCE(SUM(total_harga),0) as revenue
    FROM pemesanan
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY) AND status = 'selesai'
    GROUP BY DATE(created_at)
    ORDER BY date ASC
");
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="main-content" style="margin-left:var(--sidebar-width);">
    <div class="topbar"><h5><i class="fas fa-chart-bar"></i> Laporan Penjualan (30 hari terakhir)</h5></div>
    <div class="content-area">
        <div class="section">
            <div class="chart-container">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const labels = <?= json_encode(array_column($rows,'date')) ?>;
const dataRevenue = <?= json_encode(array_column($rows,'revenue')) ?>;
const ctx = document.getElementById('revenueChart').getContext('2d');
new Chart(ctx, {
    type:'line',
    data:{
        labels: labels,
        datasets:[{
            label:'Pendapatan',
            data:dataRevenue,
            fill:true,
            tension:0.3
        }]
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
