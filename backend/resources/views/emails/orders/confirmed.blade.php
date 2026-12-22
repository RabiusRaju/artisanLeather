<x-mail::message>
@php
    $isPreorderRequest = $order->payment_method === 'pending_confirmation' || $order->items->contains('is_preorder', true);
    $whatsappNumber = preg_replace('/\D+/', '', \App\Models\Setting::get('business.whatsapp', '96877057472'));
@endphp

# {{ $isPreorderRequest ? 'Request Received' : 'Thank You' }}, {{ $order->first_name }}!

@if($isPreorderRequest)
Your made-to-order request **{{ $order->order_number }}** has been received. No payment is due yet. We will contact you to confirm availability, product details, delivery charges, total price, and timing before payment or production begins.
@else
Your order **{{ $order->order_number }}** has been received and is being prepared.
@endif

---

## Order Summary

| Product | Qty | Price (OMR) |
|---------|-----|------------|
@foreach ($order->items as $item)
| {{ $item->product_name }} ({{ $item->color_name }}) | {{ $item->quantity }} | {{ number_format($item->total_price_omr, 3) }} |
@endforeach

**Product Subtotal: OMR {{ number_format($order->total_omr, 3) }}**

**Delivery Charge:** Confirmed separately

**Payment:** {{ $isPreorderRequest ? 'After confirmation — no payment due now' : ucfirst(str_replace('_', ' ', $order->payment_method)) }}

---

## Delivery To

{{ $order->first_name }} {{ $order->last_name }}  
{{ $order->address }}, {{ $order->city }}, {{ $order->governorate }}, Oman  
{{ $order->phone }}

---

**Estimated Timing:** {{ $isPreorderRequest ? 'Confirmed with you before payment and production' : 'Normally 2–3 business days within Oman' }}

@if($order->payment_method === 'bank')
> **Bank Transfer Reminder:** Please transfer OMR {{ number_format($order->total_omr, 3) }} to complete your order.
@endif

<x-mail::button :url="'https://wa.me/' . $whatsappNumber . '?text=' . rawurlencode('Hello, I placed order ' . $order->order_number)">
Track on WhatsApp
</x-mail::button>

Thank you for choosing Artisan Leather.  
*Crafted with passion. Built to last.*

© {{ date('Y') }} Artisan Leather · artisanleatherom.com
</x-mail::message>
