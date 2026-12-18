<x-site.legal :title="__('Data Deletion Instructions')">
    <p>You can delete the data {{ $brand['name'] }} holds about you at any time, using any of the options below. We complete deletion within 30 days.</p>

    <h2>Option 1: Delete your {{ $brand['name'] }} account</h2>
    <ol>
        <li>Sign in and open <strong>Settings → Profile</strong>.</li>
        <li>Under <strong>Delete account</strong>, enter your password and type DELETE.</li>
        <li>Your account, every workspace you own, connected account tokens and content are deleted.</li>
    </ol>

    <h2>Option 2: Remove {{ $brand['name'] }} from Facebook</h2>
    <ol>
        <li>On Facebook, go to <strong>Settings &amp; privacy → Settings → Apps and websites</strong>.</li>
        <li>Find {{ $brand['name'] }} and click <strong>Remove</strong>.</li>
        <li>Tick the option to delete your activity and send a deletion request. Meta notifies us and we delete the data we received through your Facebook login, Pages and linked Instagram accounts. You will get a confirmation code to track the request.</li>
    </ol>

    <h2>Option 3: Request deletion by email address</h2>
    <p>If you can no longer sign in, submit the form below. We will verify the request with the account email before deleting.</p>

    <form method="POST" action="{{ route('legal.data-deletion.submit') }}" class="card not-prose mt-6 space-y-4 p-6">
        @csrf
        <x-field name="email" type="email" :label="__('Account email')" required />
        <x-field name="notes" type="textarea" :label="__('Anything else we should know? (optional)')" rows="3" maxlength="2000" />
        <button class="btn btn-danger">{{ __('Request data deletion') }}</button>
    </form>

    <h2>What is deleted</h2>
    <ul>
        <li>Your profile, email and password hash</li>
        <li>Facebook and Instagram access tokens, account IDs and cached posts, comments, messages and insights</li>
        <li>Content, media, automations and AI history in workspaces you own</li>
    </ul>
    <p>We keep invoices for as long as tax law requires, and security logs in anonymised form.</p>

    <h2>Questions</h2>
    <p>Email <a href="mailto:{{ $brand['support_email'] }}">{{ $brand['support_email'] }}</a>.</p>
</x-site.legal>
