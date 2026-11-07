<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f3f4f6; padding: 20px; color: #333; }
        .container { max-width: 600px; background: #ffffff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .header { text-align: center; border-bottom: 2px solid #e5e7eb; padding-bottom: 15px; margin-bottom: 20px; }
        .header h2 { color: #4f46e5; margin: 0; }
        .details { background: #f9fafb; padding: 15px; border-radius: 8px; margin: 20px 0; }
        .status { font-weight: bold; color: #059669; }
        .footer { text-align: center; font-size: 12px; color: #9ca3af; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>🛒 HabeshaCart (ሀበሻ ካርት)</h2>
            <p>የትዕዛዝ ማሳወቂያ</p>
        </div>

        <p>ሰላም <strong>{{ $order->user->name ?? 'ደንበኛችን' }}</strong>,</p>
        <p>ስለገዙን እናመሰግናለን! የትዕዛዝዎ ሁኔታ ተዘምኗል።</p>

        <div class="details">
            <p><strong>የትዕዛዝ ቁጥር:</strong> #{{ $order->id }}</p>
            <p><strong>ጠቅላላ ዋጋ:</strong> {{ number_format($order->total_price, 2) }} ብር</p>
            <p>
                <strong>አሁን ያለበት ሁኔታ:</strong>
                <span class="status">
                    @switch(strtolower($order->status))
                        @case('pending') በመጠባበቅ ላይ @break
                        @case('paid') ተከፍሏል @break
                        @case('completed') ተጠናቋል @break
                        @case('cancelled') ተሰርዟል @break
                        @default {{ $order->status }}
                    @endswitch
                </span>
            </p>
        </div>

        <p>ዕቃዎ በጥንቃቄ ታሽጎ በአጭር ጊዜ ውስጥ ወደ እርስዎ ይደርሳል!</p>

        <div class="footer">
            <p>&copy; 2026 HabeshaCart. መብቱ በህግ የተጠበቀ ነው።</p>
        </div>
    </div>
</body>
</html>