<x-site.legal :title="__('Privacy Policy')">
    <p>This Privacy Policy explains how {{ $brand['name'] }} (“we”, “us”), a product of {{ $brand['developer'] }}, collects, uses and protects information when you use {{ parse_url($brand['website'], PHP_URL_HOST) }} and the {{ $brand['name'] }} application (the “Service”).</p>

    <h2>1. Information we collect</h2>
    <ul>
        <li><strong>Account information:</strong> your name, email address, password (stored as a one-way hash), language and time zone.</li>
        <li><strong>Workspace information:</strong> workspace names, brand voice settings, team members and their roles.</li>
        <li><strong>Connected Meta accounts:</strong> when you connect Facebook Pages or Instagram professional accounts, we receive the account IDs, names, profile pictures and access tokens that Meta grants for the permissions you approve. Depending on the features you use, this can include posts, comments, messages and insights for those accounts.</li>
        <li><strong>Content you create:</strong> captions, media, schedules, automations and AI prompts.</li>
        <li><strong>Technical data:</strong> IP address, browser type and security logs (sign-ins and important changes) to keep the Service secure.</li>
        <li><strong>Billing data:</strong> plan and invoice details. Card and UPI details are processed by Razorpay or Stripe and never stored on our servers.</li>
    </ul>

    <h2>2. How we use Meta Platform data</h2>
    <p>We use data from Facebook and Instagram only to provide the features you turn on: publishing and scheduling content, showing and replying to messages and comments, running automations you configure and displaying analytics. We do not sell Meta Platform data, use it for advertising profiles, or share it with data brokers. Our use complies with the Meta Platform Terms and Developer Policies.</p>

    <h2>3. Permissions we request</h2>
    <p>We request only the Meta permissions required by the features you enable:</p>
    <ul>
        @foreach (config('meta.features') as $feature)
            <li><strong>{{ $feature['label'] }}:</strong> {{ implode(', ', $feature['permissions']) }}</li>
        @endforeach
    </ul>

    <h2>4. AI processing</h2>
    <p>When you use AI features, the prompt and relevant context (for example, a caption draft or an incoming message) are sent to the AI provider configured for your workspace (such as OpenAI, Google or Anthropic) to generate a response. We do not use your content to train our own models.</p>

    <h2>5. Sharing</h2>
    <p>We share data only with service providers who help us run the Service (hosting, email, payment processing and AI providers), under contracts that require them to protect it, or when required by law.</p>

    <h2>6. Security</h2>
    <p>Access tokens and other secrets are encrypted at rest. Connections use HTTPS. We support two-factor authentication, role-based access control and audit logging.</p>

    <h2>7. Retention and deletion</h2>
    <p>We keep your data while your account is active. You can disconnect a social account at any time, which deletes its tokens. You can delete your account from Settings → Profile, or follow the steps on our <a href="{{ route('legal.data-deletion') }}">Data Deletion Instructions</a> page. We delete or anonymise your data within 30 days of a deletion request, except where we must keep records by law (for example, tax invoices).</p>

    <h2>8. Your rights</h2>
    <p>Under India’s Digital Personal Data Protection Act, 2023 and other applicable laws, you may request access to, correction of or deletion of your personal data, and withdraw consent. Contact us at <a href="mailto:{{ $brand['support_email'] }}">{{ $brand['support_email'] }}</a>.</p>

    <h2>9. Children</h2>
    <p>The Service is not intended for anyone under 18.</p>

    <h2>10. Changes</h2>
    <p>We will post any changes on this page and, for material changes, notify you by email.</p>

    <h2>11. Contact</h2>
    <p>{{ $brand['developer'] }} · <a href="mailto:{{ $brand['support_email'] }}">{{ $brand['support_email'] }}</a> · <a href="{{ $brand['website'] }}">{{ $brand['website'] }}</a></p>
</x-site.legal>
