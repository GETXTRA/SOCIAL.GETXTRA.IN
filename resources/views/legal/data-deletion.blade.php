<x-site.legal :title="__('Data Deletion Instructions')">
    <p>You can delete the data {{ $brand['name'] }} holds about you at any time, using any of the options below. We complete deletion within 30 days.</p>


    <h2>Option 1: Remove {{ $brand['name'] }} from Facebook</h2>
    <ol>
        <li>On Facebook, go to <strong>Settings &amp; privacy → Settings → Apps and websites</strong>.</li>
        <li>Find {{ $brand['name'] }} and click <strong>Remove</strong>.</li>
        <li>Tick the option to delete your activity and send a deletion request. Meta notifies us and we delete the data we received through your Facebook login, Pages and linked Instagram accounts. You will get a confirmation code to track the request.</li>
    </ol>

    <h2>Option 2: Request deletion by email address</h2>
    <p>Submit the form below with the email address you used. We will verify the request before deleting.</p>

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
        <li>Content, media, automations and AI history</li>
    </ul>
    <p>We keep security logs in anonymised form.</p>

    <h2>Questions</h2>
    <p>Email <a href="mailto:{{ $brand['support_email'] }}">{{ $brand['support_email'] }}</a>.</p>
</x-site.legal>
