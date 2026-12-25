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
      max-width: 600px;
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
      margin-bottom: 20px;
    }
    .details {
      background: #f2fbf7;
      border-radius: 10px;
      padding: 20px;
      text-align: left;
      display: inline-block;
      margin-top: 10px;
    }
    .details p {
      margin: 6px 0;
      font-size: 14px;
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
    }
    .footer {
      text-align: center;
      padding: 25px;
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
      <p>Status terkini: 
        <strong style="color: 
          {{ $order->buy_status == 'Sukses' ? '#00b96b' : 
             ($order->buy_status == 'Gagal' ? '#e63946' : '#f5a623') }};
        ">
          {{ strtoupper($order->buy_status) }}
        </strong>
      </p>

      <div class="details">
        <p><strong>Game:</strong> {{ $order->games }}</p>
        <p><strong>Item:</strong> {{ $order->product }}</p>
        <p><strong>Metode:</strong> {{ $order->payment_name }}</p>
        <p><strong>Total:</strong> Rp{{ number_format($order->total_price, 0, ',', '.') }}</p>
        @if(!empty($order->serial_number))
          <p><strong>SN / Catatan:</strong> {{ $order->serial_number }}</p>
        @endif
      </div>

      <a href="{{ config('app.front_url') . '/invoices/' . $order->order_id }}" class="btn">
        Lihat Detail Pesanan
      </a>
    </div>

    <div class="footer">
      <p>Terima kasih telah berbelanja di <strong>{{ $brandName }}</strong> 💚</p>
      <p>© {{ date('Y') }} {{ $brandName }}. All rights reserved.</p>
    </div>
  </div>
</body>
</html>
