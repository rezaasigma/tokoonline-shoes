<?php 
include 'header.php';

// Cek ID
if (!isset($_GET['id'])) {
    header("Location: pesanan.php");
    exit();
}
$order_id = $_GET['id'];

// Proses update status jika ada POST request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['status'])) {
    $new_status = $_POST['status'];
    $stmt_update = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt_update->bind_param("si", $new_status, $order_id);
    $stmt_update->execute();
    $stmt_update->close();
    // Redirect untuk refresh halaman dan menunjukkan status baru
    header("Location: pesanan_detail.php?id=$order_id&status_updated=1");
    exit();
}

// Ambil data pesanan dan user
$stmt_order = $conn->prepare("SELECT o.*, u.nama, u.email, u.alamat, u.no_hp FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?");
$stmt_order->bind_param("i", $order_id);
$stmt_order->execute();
$order = $stmt_order->get_result()->fetch_assoc();

if (!$order) {
    echo "<div class='alert alert-danger'>Pesanan tidak ditemukan.</div>";
    include 'footer.php';
    exit();
}

// Ambil item pesanan
$stmt_items = $conn->prepare("SELECT p.nama_produk, od.jumlah, od.harga_satuan FROM order_details od JOIN products p ON od.product_id = p.id WHERE od.order_id = ?");
$stmt_items->bind_param("i", $order_id);
$stmt_items->execute();
$items = $stmt_items->get_result();

$possible_statuses = ['pending', 'processing', 'paid', 'shipped', 'canceled'];

?>

<h1 class="mb-4">Detail Pesanan #<?php echo $order['id']; ?></h1>

<?php if(isset($_GET['status_updated'])): ?>
<div class="alert alert-success">Status pesanan berhasil diperbarui.</div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header">Item Pesanan</div>
            <div class="card-body">
                <table class="table">
                    <tbody>
                        <?php while($item = $items->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['nama_produk']); ?></td>
                            <td><?php echo $item['jumlah']; ?> x Rp <?php echo number_format($item['harga_satuan'], 0, ',', '.'); ?></td>
                            <td class="text-end">Rp <?php echo number_format($item['jumlah'] * $item['harga_satuan'], 0, ',', '.'); ?></td>
                        </tr>
                        <?php endwhile; ?>
                        <tr class="fw-bold">
                            <td colspan="2">TOTAL</td>
                            <td class="text-end">Rp <?php echo number_format($order['total'], 0, ',', '.'); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header">Detail Pelanggan</div>
            <div class="card-body">
                <strong><?php echo htmlspecialchars($order['nama']); ?></strong><br>
                <?php echo htmlspecialchars($order['email']); ?><br>
                <?php echo htmlspecialchars($order['no_hp']); ?><br>
                <hr>
                <p><?php echo nl2br(htmlspecialchars($order['alamat'])); ?></p>
            </div>
        </div>
        <div class="card">
            <div class="card-header">Status Pesanan</div>
            <div class="card-body">
                <form action="pesanan_detail.php?id=<?php echo $order_id; ?>" method="post">
                    <div class="input-group">
                        <select name="status" class="form-select">
                            <?php foreach($possible_statuses as $status): ?>
                                <option value="<?php echo $status; ?>" <?php echo ($order['status'] == $status) ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($status); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-primary">Update</button>
                    </div>
                </form>
            </div>
        </div>

        <?php
        // Admin Contact Info
        $admin_email = "thorizamaali@gmail.com";
        $admin_whatsapp_number = "6289692877792"; // Format: CountryCodePhoneNumber (e.g., 62 for Indonesia)

        // Generate Product List for Message
        $product_list_text = "";
        $items->data_seek(0); // Reset pointer for items result
        while($item = $items->fetch_assoc()) {
            $product_list_text .= "- " . htmlspecialchars($item['nama_produk']) . " (" . $item['jumlah'] . "x) @ Rp " . number_format($item['harga_satuan'], 0, ',', '.') . "%0A";
        }

        // WhatsApp Message Content
        $whatsapp_message = "Halo Admin, ada pesanan baru yang perlu diproses!%0A%0A";
        $whatsapp_message .= "ID Pesanan: #" . $order['id'] . "%0A";
        $whatsapp_message .= "Nama Pelanggan: " . htmlspecialchars($order['nama']) . "%0A";
        $whatsapp_message .= "Total Harga: Rp " . number_format($order['total'], 0, ',', '.') . "%0A";
        $whatsapp_message .= "Status: " . ucfirst($order['status']) . "%0A%0A";
        $whatsapp_message .= "Detail Produk:%0A" . $product_list_text . "%0A";
        $whatsapp_message .= "Alamat Pengiriman: " . nl2br(htmlspecialchars($order['alamat'])) . "%0A";
        $whatsapp_message .= "No. HP Pelanggan: " . htmlspecialchars($order['no_hp']);
        $whatsapp_message_encoded = urlencode($whatsapp_message);

        // Email Subject and Body Content
        $email_subject = "Pesanan Baru #" . $order['id'] . " - " . htmlspecialchars($order['nama']);
        $email_body = "Halo Admin,%0A%0ATelah masuk pesanan baru dengan detail sebagai berikut:%0A%0A";
        $email_body .= "ID Pesanan: #" . $order['id'] . "%0A";
        $email_body .= "Nama Pelanggan: " . htmlspecialchars($order['nama']) . "%0A";
        $email_body .= "Email Pelanggan: " . htmlspecialchars($order['email']) . "%0A";
        $email_body .= "Total Harga: Rp " . number_format($order['total'], 0, ',', '.') . "%0A";
        $email_body .= "Status: " . ucfirst($order['status']) . "%0A%0A";
        $email_body .= "Detail Produk:%0A" . $product_list_text . "%0A";
        $email_body .= "Alamat Pengiriman: " . nl2br(htmlspecialchars($order['alamat'])) . "%0A";
        $email_body .= "No. HP Pelanggan: " . htmlspecialchars($order['no_hp']) . "%0A%0A";
        $email_body .= "Terima kasih.";
        $email_body_encoded = urlencode($email_body);
        ?>

        <div class="card mt-3">
            <div class="card-header">Kirim Notifikasi Admin</div>
            <div class="card-body">
                <a href="https://wa.me/<?php echo $admin_whatsapp_number; ?>?text=<?php echo $whatsapp_message_encoded; ?>" target="_blank" class="btn btn-success me-2"><i class="bi bi-whatsapp"></i> Kirim ke WhatsApp Admin</a>
                <a href="mailto:<?php echo $admin_email; ?>?subject=<?php echo urlencode($email_subject); ?>&body=<?php echo $email_body_encoded; ?>" class="btn btn-info"><i class="bi bi-envelope"></i> Kirim ke Email Admin</a>
            </div>
        </div>

    </div>
</div>

<a href="pesanan.php" class="btn btn-secondary mt-3"><i class="bi bi-arrow-left"></i> Kembali ke Daftar Pesanan</a>

<?php include 'footer.php'; ?>
