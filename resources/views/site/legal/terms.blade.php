<x-site.legal :title="__('Terms and Conditions')">
    <p>These Terms govern your use of {{ $brand['name'] }} (the “Service”), provided by {{ $brand['developer'] }}. By creating an account you agree to them.</p>

    <h2>1. Your account</h2>
    <p>You must be at least 18 and provide accurate information. You are responsible for activity in your account and workspaces, and for keeping your password and two-factor device secure.</p>

    <h2>2. Acceptable use</h2>
    <p>You must follow the Meta Platform Terms, Instagram Community Guidelines, Facebook Community Standards, WhatsApp Business policies and applicable law. You must not use the Service to:</p>
    <ul>
        @foreach (config('meta.not_supported') as $item)
            <li>{{ $item }};</li>
        @endforeach
        <li>send spam, misleading content, or messages to people who have not contacted you or opted in;</li>
        <li>infringe intellectual property or privacy rights;</li>
        <li>attempt to access other customers’ data or disrupt the Service.</li>
    </ul>
    <p>We may suspend accounts that break these rules.</p>

    <h2>3. Connected accounts</h2>
    <p>You confirm that you are authorised to manage every Facebook Page, Instagram account and WhatsApp number you connect. Meta may change or restrict its APIs at any time, and some features depend on Meta App Review approval; we are not liable for changes made by Meta.</p>

    <h2>4. Your content</h2>
    <p>You own the content you create or upload. You give us a limited licence to store, process and publish it solely to provide the Service. You are responsible for reviewing AI-generated content before publishing it.</p>

    <h2>5. Plans, trials and payment</h2>
    <p>Paid plans are billed in advance, monthly or yearly, through Razorpay or Stripe. Prices exclude applicable taxes such as GST. Free trials convert to paid plans only if you choose a plan. Plan limits (accounts, posts, AI credits, storage) apply as shown on the Pricing page.</p>

    <h2>6. Cancellation</h2>
    <p>You can cancel at any time; your plan stays active until the end of the paid period. Refunds follow our <a href="{{ route('legal.refund') }}">Refund Policy</a>.</p>

    <h2>7. Availability</h2>
    <p>We aim for high availability but do not guarantee uninterrupted service. We may perform maintenance and will try to give notice of planned downtime.</p>

    <h2>8. Limitation of liability</h2>
    <p>To the extent permitted by law, our total liability for any claim is limited to the amount you paid us in the 12 months before the claim. We are not liable for indirect or consequential losses, including lost profits or lost followers.</p>

    <h2>9. Governing law</h2>
    <p>These Terms are governed by the laws of India. Courts at the registered location of {{ $brand['developer'] }} have exclusive jurisdiction.</p>

    <h2>10. Contact</h2>
    <p><a href="mailto:{{ $brand['support_email'] }}">{{ $brand['support_email'] }}</a></p>
</x-site.legal>
