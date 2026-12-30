<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Rules\ValidPersonName;
use App\Rules\ValidPhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class CheckoutController extends Controller
{
    public function index(): InertiaResponse|RedirectResponse
    {
        $cart = session('cart', []);

        if ($cart === []) {
            return redirect()->route('cart.index')->with('error', __('Your cart is empty'));
        }

        $productIds = collect($cart)
            ->map(static fn (mixed $details, int|string $key): int => is_array($details) && isset($details['product_id'])
                ? (int) $details['product_id']
                : (int) Str::before((string) $key, '::'))
            ->filter(static fn (int $productId): bool => $productId > 0)
            ->unique()
            ->values()
            ->all();

        $cartProducts = Product::query()
            ->whereKey($productIds)
            ->get()
            ->keyBy('id');
        $total = 0;
        $cartIsAvailable = true;
        $manualPaymentMethods = $this->configuredManualPaymentMethods();
        $items = collect($cart)->map(function (mixed $details, int|string $id) use ($cartProducts, &$total, &$cartIsAvailable): array {
            $productId = is_array($details) && isset($details['product_id'])
                ? (int) $details['product_id']
                : (int) Str::before((string) $id, '::');
            $product = $cartProducts->get($productId);
            $quantity = is_array($details)
                ? filter_var($details['quantity'] ?? null, FILTER_VALIDATE_INT)
                : false;
            $size = is_array($details) && is_string($details['size'] ?? null) && trim($details['size']) !== ''
                ? trim($details['size'])
                : null;
            $isAvailable = $product
                && $product->status === 'approved'
                && $quantity !== false
                && $quantity > 0
                && $quantity <= $product->stock;

            if (! $isAvailable) {
                $cartIsAvailable = false;
            }

            $unitPrice = $product ? (float) $product->price : 0;
            $lineTotal = $isAvailable ? $unitPrice * $quantity : 0;
            $total += $lineTotal;

            return [
                'id' => (string) $id,
                'productId' => $productId,
                'size' => $size,
                'name' => $product?->name
                    ?? (is_array($details) && is_string($details['name'] ?? null)
                        ? $details['name']
                        : __('Item no longer available')),
                'image' => $product?->imageUrl() ?? asset('images/products/electronics.jpg'),
                'quantity' => $quantity === false ? 0 : $quantity,
                'unitPrice' => $unitPrice,
                'lineTotal' => $lineTotal,
                'isAvailable' => $isAvailable,
            ];
        })->values();

        return Inertia::render('Checkout', [
            'items' => $items->all(),
            'subtotal' => $total,
            'shipping' => 0,
            'total' => $total,
            'cartIsAvailable' => $cartIsAvailable,
            'storeUrl' => route('checkout.store'),
            'paymentMethods' => [
                ['value' => 'telebirr', 'label' => __('Telebirr')],
                ['value' => 'cbe', 'label' => __('Commercial Bank of Ethiopia (CBE)')],
                ['value' => 'chapa', 'label' => 'Chapa'],
                ...collect($manualPaymentMethods)->map(
                    static fn (array $method, string $key): array => [
                        'value' => $key,
                        'label' => $key === 'cbe_birr' ? __('CBE Birr') : __('Bank transfer'),
                    ],
                )->values()->all(),
                ['value' => 'cash_on_delivery', 'label' => __('Cash on delivery')],
            ],
            'telebirrAccount' => config('payments.telebirr'),
            'cbeAccount' => config('payments.cbe'),
            'manualPaymentMethods' => (object) $manualPaymentMethods,
            'labels' => [
                'pageTitle' => __('Checkout'),
                'intro' => __('Complete your order by entering your delivery details.'),
                'deliveryDetails' => __('Delivery details'),
                'deliveryNotice' => __('Your delivery details are used for this order only.'),
                'change' => __('Change'),
                'recipientName' => __('Full name'),
                'recipientNamePlaceholder' => __('e.g. Abebe Kebede'),
                'country' => __('Country / Region'),
                'city' => __('City / Sub-city'),
                'cityPlaceholder' => __('e.g. Addis Ababa / Bole'),
                'shippingAddress' => __('Street / Delivery notes'),
                'phone' => __('Phone number'),
                'notEntered' => __('Not entered yet'),
                'addressPlaceholder' => __('e.g. Debark, University Road'),
                'phonePlaceholder' => __('e.g. 0912345678'),
                'paymentMethod' => __('Payment method'),
                'choosePaymentMethod' => __('Choose a payment method'),
                'paymentScreenshot' => __('Payment screenshot proof'),
                'paymentScreenshotHint' => __('Upload a clear screenshot (JPG, PNG, WEBP up to 4 MB) after sending ETB payment.'),
                'paymentScreenshotPreview' => __('Selected payment screenshot preview'),
                'telebirrInstructions' => __('Telebirr payment instructions'),
                'cbeInstructions' => __('CBE payment instructions'),
                'cashOnDeliveryInstructions' => __('Pay when your order is delivered.'),
                'paymentInstructions' => __('Payment instructions'),
                'sendPayment' => __('Send the payment to the account below:'),
                'name' => __('Name:'),
                'number' => __('Number:'),
                'bank' => __('Bank:'),
                'accountName' => __('Account name:'),
                'accountNumber' => __('Account number:'),
                'paymentReference' => __('After placing your order, use your order number as the payment reference.'),
                'orderSummary' => __('Order summary'),
                'itemsInOrder' => __('Items in your order'),
                'quantity' => __('Quantity'),
                'each' => __('each'),
                'unavailableItems' => __('Please update or remove unavailable items before checkout.'),
                'returnToCart' => __('Return to cart'),
                'backToCart' => __('Back to cart'),
                'subtotal' => __('Subtotal'),
                'shipping' => __('Shipping'),
                'free' => __('Free'),
                'total' => __('Total'),
                'placeOrder' => __('Place order now'),
                'reviewDetails' => __('Please review the checkout details.'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $manualPaymentMethods = $this->configuredManualPaymentMethods();
        $validated = $request->validate([
            'recipient_name' => ['nullable', 'string', 'max:120', new ValidPersonName],
            'country' => ['nullable', 'string', 'max:80'],
            'city' => ['nullable', 'string', 'max:100'],
            'shipping_address' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', new ValidPhoneNumber($request->input('country'))],
            'payment_method' => [
                'required',
                Rule::in(array_merge(['chapa', 'telebirr', 'cbe', 'cash_on_delivery'], array_keys($manualPaymentMethods))),
            ],
            'transaction_id' => ['nullable', 'string', 'max:120', Rule::unique('orders', 'transaction_id')],
            'payment_screenshot' => [
                Rule::requiredIf(static fn (): bool => in_array($request->input('payment_method'), ['telebirr', 'cbe'], true)),
                'nullable',
                'image',
                'mimes:jpeg,png,jpg,webp',
                'max:4096',
            ],
        ], [
            'shipping_address.required' => __('Enter a shipping address.'),
            'shipping_address.max' => __('The shipping address may not be greater than :max characters.'),
            'phone.required' => __('Enter a phone number.'),
            'phone.max' => __('The phone number may not be greater than :max characters.'),
            'payment_method.required' => __('Choose a payment method.'),
            'payment_method.in' => __('Choose a valid payment method.'),
            'payment_screenshot.required' => __('Upload a payment screenshot proof.'),
            'payment_screenshot.image' => __('The payment screenshot must be a valid image.'),
            'payment_screenshot.mimes' => __('The payment screenshot must be a JPG, PNG, or WEBP file.'),
            'payment_screenshot.max' => __('The payment screenshot must not exceed 4 MB.'),
        ]);

        $cart = session('cart', []);

        if ($cart === []) {
            return redirect()->route('cart.index')->with('error', __('Your cart is empty'));
        }

        $user = Auth::user();
        $acceptsScreenshot = in_array($validated['payment_method'], ['telebirr', 'cbe', 'cbe_birr', 'bank_transfer'], true);
        $screenshotPath = ($acceptsScreenshot && $request->hasFile('payment_screenshot'))
            ? $request->file('payment_screenshot')->store('payments', 'public')
            : null;
        $formattedAddress = collect([
            $validated['shipping_address'],
            $validated['city'] ?? null,
            $validated['country'] ?? null,
        ])->filter(static fn ($part): bool => is_string($part) && trim($part) !== '')->implode(', ');

        $order = DB::transaction(function () use ($cart, $user, $validated, $screenshotPath, $formattedAddress): Order {
            $orderLines = [];
            $requestedByProduct = [];
            $totalAmount = 0;

            foreach ($cart as $id => $details) {
                $productId = is_array($details) && isset($details['product_id'])
                    ? (int) $details['product_id']
                    : (is_numeric($id) ? (int) $id : (int) Str::before((string) $id, '::'));
                $quantity = is_array($details)
                    ? filter_var($details['quantity'] ?? null, FILTER_VALIDATE_INT)
                    : false;
                $size = is_array($details) && is_string($details['size'] ?? null) && trim($details['size']) !== ''
                    ? trim($details['size'])
                    : null;

                if ($productId <= 0 || $quantity === false || $quantity < 1) {
                    throw ValidationException::withMessages([
                        'cart' => __('The cart contains an invalid item.'),
                    ]);
                }

                $product = Product::query()->lockForUpdate()->find($productId);

                if (! $product || $product->status !== 'approved') {
                    throw ValidationException::withMessages([
                        'cart' => __('This product is no longer available.'),
                    ]);
                }

                $requestedByProduct[$productId] = ($requestedByProduct[$productId] ?? 0) + $quantity;

                if ($requestedByProduct[$productId] > $product->stock) {
                    throw ValidationException::withMessages([
                        'cart' => __('Only :count available in stock for :product.', [
                            'count' => $product->stock,
                            'product' => $product->name,
                        ]),
                    ]);
                }

                $orderLines[] = ['product' => $product, 'quantity' => $quantity, 'size' => $size];
                $totalAmount += (float) $product->price * $quantity;
            }

            $isDirectVerification = in_array($validated['payment_method'], ['telebirr', 'cbe', 'cbe_birr', 'bank_transfer'], true);

            $order = Order::create([
                'user_id' => $user->id,
                'recipient_name' => ($validated['recipient_name'] ?? null) ?: $user->name,
                'country' => ($validated['country'] ?? null) ?: 'Ethiopia',
                'city' => $validated['city'] ?? null,
                'total_price' => $totalAmount,
                'status' => 'pending',
                'delivery_status' => $isDirectVerification ? 'Pending Payment' : 'Order Placed',
                'phone' => $validated['phone'],
                'shipping_address' => $formattedAddress !== '' ? $formattedAddress : $validated['shipping_address'],
                'payment_method' => $validated['payment_method'],
                'transaction_id' => $validated['transaction_id'] ?? null,
                'payment_screenshot' => $screenshotPath,
            ]);

            foreach ($orderLines as ['product' => $product, 'quantity' => $quantity, 'size' => $size]) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'size' => $size,
                    'price' => $product->price,
                ]);

                $product->decrement('stock', $quantity);
            }

            if ($validated['payment_method'] !== 'chapa') {
                session()->forget('cart');
            }

            return $order;
        });

        $totalAmount = (float) $order->total_price;

        if ($validated['payment_method'] === 'cash_on_delivery') {
            session()->forget('cart');

            return redirect()->route('orders.index')
                ->with('success', __('Your order was placed. Payment is due on delivery.'));
        }

        if ($validated['payment_method'] === 'telebirr') {
            return $this->processTelebirrPayment($order, $totalAmount);
        }

        if ($validated['payment_method'] === 'cbe' || array_key_exists($validated['payment_method'], $manualPaymentMethods)) {
            return $this->processManualPayment();
        }

        return $this->processChapaPayment($order, $totalAmount, $user);
    }

    private function configuredManualPaymentMethods(): array
    {
        return array_filter(
            config('payments.manual_methods', []),
            static fn (array $method): bool => $method['enabled'],
        );
    }

    private function processManualPayment(): RedirectResponse
    {
        session()->forget('cart');

        return redirect()->route('orders.index')
            ->with('success', __('Your order was placed. Complete payment using the details shown in your orders.'));
    }

    protected function processChapaPayment(Order $order, float $totalAmount, User $user): RedirectResponse
    {
        $transactionReference = 'HC-'.uniqid();

        $response = Http::withToken(config('services.chapa.secret_key'))->post(config('services.chapa.url'), [
            'amount' => $totalAmount,
            'currency' => 'ETB',
            'email' => $user->email,
            'first_name' => $user->name,
            'last_name' => 'Customer',
            'tx_ref' => $transactionReference,
            'callback_url' => route('payment.success', $order->id),
            'return_url' => route('payment.success', $order->id),
        ]);

        $result = $response->json();

        if ($response->successful() && is_array($result) && isset($result['data']['checkout_url'])) {
            session()->forget('cart');

            return redirect($result['data']['checkout_url']);
        }

        DB::transaction(function () use ($order): void {
            $order->load('items');

            foreach ($order->items as $item) {
                $product = Product::query()->lockForUpdate()->find($item->product_id);
                $product?->increment('stock', $item->quantity);
            }

            $order->delete();
        });

        return back()->with('error', __('Could not initialize payment with Chapa. Please try again.'));
    }

    protected function processTelebirrPayment(Order $order, float $totalAmount): RedirectResponse
    {
        session()->forget('cart');

        $order->update(['transaction_id' => 'TELE-'.uniqid()]);

        return redirect()->route('orders.index')->with('success', __('Order successfully placed using Telebirr. Please complete your transfer.'));
    }

    public function success(int $orderId): RedirectResponse
    {
        $order = Order::query()
            ->where('user_id', Auth::id())
            ->findOrFail($orderId);
        $order->update(['status' => 'paid']);

        return redirect()->route('orders.index')->with('success', __('Payment completed successfully.'));
    }
}
