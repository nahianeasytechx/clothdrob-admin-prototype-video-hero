<?php
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'Reward Order Invoice';
// error_reporting(0);
require '../database/dbConnection.php';
require_once 'functions.php';

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if ($order_id <= 0) {
    die("Invalid order ID");
}

// Initialize variables with defaults
$brand_name = "Your Brand Name";
$brand_phone = "Your Phone Number";
$brand_address = "";

// Fetch Brand Info
$sql = "SELECT name, phone, address FROM website_info LIMIT 1";
$brand_result = $conn->query($sql);
if ($brand_result && $brand_result->num_rows > 0) {
    $row = $brand_result->fetch_assoc();
    $brand_name = $row['name'];
    $brand_phone = $row['phone'] ?? '';
    $brand_address = $row['address'] ?? '';
}

// Fetch order details
$query = "SELECT 
    ro.id,
    ro.order_no,
    ro.user_id,
    ro.reward_product_id,
    ro.city,
    ro.shipping_address,
    ro.quantity,
    ro.total_price_in_coins,
    ro.order_status,
    ro.order_note,
    ro.order_date,
    rp.title as product_title,
    rp.description as product_description,
    rp.price_in_coins,
    rp.img as product_image,
    CONCAT(ui.user_fName, ' ', ui.user_lName) as user_name,
    ui.user_email,
    ui.user_phone,
    uac.available_coins
FROM reward_orders ro
JOIN reward_products rp ON ro.reward_product_id = rp.id
JOIN user_info ui ON ro.user_id = ui.user_id
LEFT JOIN users_available_coin uac ON ro.user_id = uac.user_id
WHERE ro.id = ?";

$stmt = $conn->prepare($query);
if (!$stmt) {
    die("Query preparation failed: " . $conn->error);
}

$stmt->bind_param('i', $order_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Order not found");
}

$order = $result->fetch_assoc();

// Prepare label data
$label = [
    'invoice_no' => $order['order_no'] ?? '',
    'order_date' => $order['order_date'] ?? date('Y-m-d H:i:s'),
    'customer_name' => $order['user_name'] ?? '',
    'customer_phone' => $order['user_phone'] ?? '',
    'customer_address' => ($order['shipping_address'] ?? '') . ', ' . ($order['city'] ?? ''),
    'order_note' => $order['order_note'] ?? '',
    'product_title' => $order['product_title'] ?? '',
    'product_quantity' => $order['quantity'] ?? 0,
    'price_in_coins' => $order['price_in_coins'] ?? 0,
    'total_coins' => $order['total_price_in_coins'] ?? 0
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

<style>
    @media print {
        @page {
            margin: 0;
            size: auto;
        }
        
        body * {
            visibility: hidden;
        }
        .label, .label * {
            visibility: visible;
        }
        .label {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            margin: 0;
            padding: 20px;
        }
        .button-group {
            display: none !important;
        }
        
        body {
            margin: 0 !important;
            padding: 0 !important;
        }
    }
    
    * { margin: 0; padding: 0; box-sizing: border-box; }
    
    body {
      font-family: 'Roboto', Arial, sans-serif;
      background: #f5f5f5;
      padding: 20px;
      display: flex;
      flex-wrap: wrap;
      gap: 15px;
      justify-content: center;
    }
    
    .label {
      width: 4in;
      height: 6in;
      background: #fff;
      border: 1px solid #ddd;
      padding: 0;
      font-size: 14px;
      position: relative;
      overflow: hidden;
      page-break-inside: avoid;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
      display: flex;
      flex-direction: column;
    }
    
    .label-top {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      padding: 10px;
      border-bottom: 1px solid #ddd;
      gap: 10px;
    }
    
    .brand-section {
      flex: 1;
    }
    
    .brand-name {
      font-size: 18px;
      font-weight: 700;
      color: #000;
      line-height: 1.2;
    }
    
    .brand-phone {
      font-size: 11px;
      color: #666;
      margin-top: 3px;
    }
    
    .barcode-section {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 3px;
    }
    
    .barcode-image {
      width: 170px;
      height: 50px;
    }
    
    .label-body {
      flex: 1;
      padding: 10px;
      display: flex;
      flex-direction: column;
      gap: 8px;
      overflow: hidden;
      font-size: 12px;
    }
    
    .invoice-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 5px 0;
    }
    
    .invoice-label {
      font-size: 10px;
      font-weight: 600;
      color: #666;
      text-transform: uppercase;
    }
    
    .invoice-number {
      font-size: 18px;
      font-weight: 700;
      color: #000;
      letter-spacing: 1px;
    }
    
    .order-date {
      font-size: 11px;
      color: #000;
      font-weight: 500;
    }
    
    .customer-row {
      display: flex;
      justify-content: space-between;
      gap: 10px;
      padding: 5px 0;
    }
    
    .customer-name {
      font-size: 14px;
      font-weight: 700;
      color: #000;
    }
    
    .customer-phone {
      font-size: 13px;
      font-weight: 600;
      color: #000;
      text-align: right;
    }
    
    .address-row {
      padding: 5px 0;
      font-size: 12px;
      line-height: 1.4;
      color: #333;
    }
    
    .note-row {
      padding: 6px;
      background: #fff9e6;
      border-left: 3px solid #ffc107;
      font-size: 11px;
      line-height: 1.4;
      color: #333;
    }
    
    .products-section {
      flex: 1;
      overflow-y: auto;
      font-size: 11px;
      line-height: 1.4;
      padding: 6px;
      border: 1px solid #eee;
    }
    
    .products-title {
      font-size: 10px;
      font-weight: 700;
      text-transform: uppercase;
      color: #000;
      margin-bottom: 4px;
      padding-bottom: 3px;
      border-bottom: 1px solid #ddd;
    }
    
    .products-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 10px;
    }
    
    .products-table thead {
      background: transparent;
    }
    
    .products-table th {
      padding: 3px 4px;
      text-align: left;
      font-weight: 700;
      border-bottom: 1px solid #999;
      font-size: 9px;
    }
    
    .products-table td {
      padding: 3px 4px;
      border-bottom: 1px solid #ddd;
      word-break: break-word;
    }
    
    .products-table tbody tr:last-child td {
      border-bottom: none;
    }
    
    .totals-section {
      font-size: 11px;
      padding: 6px;
      border-top: 1px solid #ddd;
    }
    
    .total-row {
      display: flex;
      justify-content: space-between;
      padding: 3px 0;
      font-weight: 600;
    }
    
    .coin-icon {
      color: #FFD700;
    }
    
    .label-footer {
      background: #f9f9f9;
      padding: 6px 10px;
      border-top: 1px solid #ddd;
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 10px;
      color: #666;
      font-weight: 500;
    }
    
    .button-group {
      position: fixed;
      bottom: 30px;
      right: 30px;
      display: flex;
      gap: 12px;
      z-index: 1000;
    }
    
    .btn {
      background: #000;
      color: #fff;
      border: none;
      padding: 12px 24px;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      border-radius: 4px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.2);
      transition: all 0.3s;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    
    .btn:hover {
      background: #333;
      transform: translateY(-2px);
      box-shadow: 0 6px 16px rgba(0,0,0,0.3);
    }
    
    .btn-pdf {
      background: #007bff;
    }
    
    .btn-pdf:hover {
      background: #0056b3;
    }
    
    @media print {
      body { background: none; padding: 0; gap: 0; }
      .label { margin: 0; box-shadow: none; page-break-after: always; }
      .button-group { display: none !important; }
      @page { margin: 0; size: 4in 6in; }
    }
</style>

<div class="content-wrapper">
  <div class="label">
    <div class="label-top">
      <div class="brand-section">
        <div class="brand-name"><?php echo htmlspecialchars($brand_name); ?></div>
        <?php if(!empty($brand_phone)): ?>
          <div class="brand-phone">Help Line: <?php echo htmlspecialchars($brand_phone); ?></div>
        <?php endif; ?>
      </div>
      <div class="barcode-section">
        <svg id="barcode" class="barcode-image"></svg>
      </div>
    </div>

    <div class="label-body">
      <div class="invoice-row">
        <div>
          <div class="invoice-label">Order No:</div>
          <div class="invoice-number">#<?php echo htmlspecialchars($label['invoice_no']); ?></div>
        </div>
        <div>
          <div class="invoice-label">Date:</div>
          <div class="order-date"><?php echo date('Y-m-d', strtotime($label['order_date'])); ?></div>
        </div>
      </div>

      <div class="customer-row">
        <div>
          <div class="invoice-label">Name:</div>
          <div class="customer-name"><?php echo htmlspecialchars($label['customer_name']); ?></div>
        </div>
        <div>
          <div class="invoice-label">Cell No:</div>
          <div class="customer-phone"><?php echo htmlspecialchars($label['customer_phone']); ?></div>
        </div>
      </div>

      <div class="invoice-label">Address:</div>
      <div class="address-row">
        <?php echo nl2br(htmlspecialchars($label['customer_address'])); ?>
      </div>

      <?php if(!empty($label['order_note'])): ?>
        <div class="note-row">
          <strong>Customer Note:</strong> <?php echo htmlspecialchars($label['order_note']); ?>
        </div>
      <?php endif; ?>

      <div class="products-section">
        <div class="products-title">Reward Item</div>
        <table class="products-table">
          <thead>
            <tr>
              <th>Product</th>
              <th>Qty</th>
              <th style="text-align: right;">Price</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td><?php echo htmlspecialchars($label['product_title']); ?></td>
              <td style=""><?php echo $label['product_quantity']; ?></td>
              <td style="text-align: right;">0</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="totals-section">
        <div class="total-row" style="padding-top: 3px; margin-top: 2px;">
          <span>Total:</span>
          <span>0</span>
        </div>
      </div>
    </div>

    <div class="label-footer">
      <span><?php echo date('d M Y', strtotime($label['order_date'])); ?></span>
      <span>Order: <?php echo htmlspecialchars($label['invoice_no']); ?></span>
    </div>
  </div>

  <div class="button-group">
    <button class="btn btn-pdf" id="downloadPDF">
      <i class="fas fa-file-pdf"></i> Download PDF
    </button>
    <button class="btn" onclick="window.print()">
      <i class="fas fa-print"></i> Print
    </button>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>

<script>
  // Generate barcode
  JsBarcode("#barcode", "<?php echo htmlspecialchars($label['invoice_no']); ?>", {
    format: "CODE128",
    width: 2,
    height: 50,
    displayValue: false
  });

  // PDF Download
  document.getElementById('downloadPDF').addEventListener('click', async () => {
    const { jsPDF } = window.jspdf;
    const label = document.querySelector('.label');
    const pdf = new jsPDF({ orientation: 'portrait', unit: 'in', format: [4, 6] });

    const canvas = await html2canvas(label, { scale: 2 });
    const imgData = canvas.toDataURL('image/png');
    pdf.addImage(imgData, 'PNG', 0, 0, 4, 6);

    pdf.save('Reward_Order_<?php echo $label['invoice_no']; ?>.pdf');
  });
</script>

</body>
</html>