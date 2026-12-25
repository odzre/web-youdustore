<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Status Pesanan - {{ $brandName }}</title>
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, sans-serif;
      background-color: #f6f8fb;
      margin: 0;
      padding: 0;
      color: #333;
    }

    .container {
      max-width: 650px;
      margin: 40px auto;
      background: #fff;
      border-radius: 14px;
      overflow: hidden;
      box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }

    .header {
      text-align: center;
      background: {{ $primaryColor }};
      padding: 30px 20px;
      color: white;
    }

    .header img {
      height: 70px;
      margin-bottom: 10px;
    }

    .content {
      padding: 30px;
      text-align: center;
    }

    .content p {
      color: #555;
      font-size: 15px;
      line-height: 1.6;
      margin-bottom: 15px;
    }

    .section-title {
      text-align: left;
      font-weight: 700;
      color: {{ $primaryColor }};
      margin: 24px 0 14px;
      font-size: 15px;
    }

    /* GRID dua kolom permanen */
    .grid {
      width: 100%;
      display: table;
      border-collapse: collapse;
    }

    .grid-row {
      display: table-row;
    }

    .item {
      display: table-cell;
      width: 50%;
      padding: 8px 15px;
      
      vertical-align: top;
      text-align: left;
    }

    .item strong {
      display: block;
      font-size: 10px;
      text-transform: uppercase;
      color: {{ $primaryColor }};
      margin-bottom: 4px;
      letter-spacing: 0.5px;
      word-wrap: break-word;
    }

    .item span {
      display: block;
      font-size: 12px;
      font-weight: 600;
      color: #333;
      word-wrap: break-word;
    }

    .btn {
      display: inline-block;
      margin-top: 25px;
      background: {{ $primaryColor }};
      color: white !important;
      padding: 12px 24px;
      border-radius: 6px;
      text-decoration: none;
      font-weight: 600;
      transition: 0.3s;
    }

    .btn:hover {
      opacity: 0.9;
    }

    .footer {
      text-align: center;
      padding: 20px;
      font-size: 12px;
      color: #888;
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <img src="{{ $logoUrl }}" alt="{{ $brandName }}">
      <h2>{{ strtoupper($brandName) }}</h2>
    </div>

    <div class="content">
      <p>Pesanan kamu dengan invoice <strong>{{ $order->order_id }}</strong> telah diperbarui!</p>
      <h3 class="section-title">Informasi Pembelian</h3>

      <!-- Table-layout agar selalu 2 kolom -->
      <div class="grid">
        <div class="grid-row">
          <div class="item">
            <strong>Game:</strong>
            <span>{{ $order->games ?? '-' }}</span>
          </div>
          <div class="item">
            <strong>Item:</strong>
            <span>{{ $order->product ?? '-' }}</span>
          </div>
        </div>

        <div class="grid-row">
          <div class="item">
            <strong>ID Game:</strong>
            <span>{{ $order->id_games }}{{ $order->server_games ? ' ('.$order->server_games.')' : '' }}</span>
          </div>
          <div class="item">
            <strong>Status:</strong>
            <span style="color:
              {{ $order->payment_status == 'PAID' ? '#00b96b' :
                 ($order->payment_status == 'UNPAID' ? '#f5a623' :
                 ($order->payment_status == 'FAILED' ? '#e63946' : '#555')) }}">
              {{ strtoupper($order->payment_status) }}
            </span>
          </div>
        </div>

        <div class="grid-row">
          <div class="item">
            <strong>Metode Pembayaran:</strong>
            <span>{{ $order->payment_name ?? '-' }}</span>
          </div>

          <div class="item">
            <strong>Total Bayar:</strong>
            <span>Rp{{ number_format($order->total_price, 0, ',', '.') }}</span>
          </div>
          
        </div>

      </div>

      
    </div>

    <div class="footer">
      <p>Terima kasih telah berbelanja di <strong>{{ $brandName }}</strong> 💚</p>
      <p>© {{ date('Y') }} {{ $brandName }}. All rights reserved.</p>
    </div>
  </div>
</body>
</html>
