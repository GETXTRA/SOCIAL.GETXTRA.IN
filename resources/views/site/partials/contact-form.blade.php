<form method="POST" action="{{ route('contact.submit') }}" class="mt-6 space-y-4">
    @csrf
    <input type="hidden" name="type" value="{{ $type ?? 'contact' }}">
    {{-- Honeypot field, hidden from people --}}
    <div class="hidden" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-field name="name" :label="__('Name')" required maxlength="100" autocomplete="name" />
        <x-field name="email" type="email" :label="__('Email')" required autocomplete="email" />
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-field name="phone" type="tel" :label="__('Phone / WhatsApp (optional)')" maxlength="30" autocomplete="tel" />
        <x-field name="subject" :label="($type ?? 'contact') === 'demo' ? __('Company or brand') : __('Subject')" maxlength="150" />
    </div>
    <x-field name="message" type="textarea" :label="__('Message')" required maxlength="5000" />
    <button class="btn btn-primary w-full">{{ ($type ?? 'contact') === 'demo' ? __('Request demo') : __('Send message') }}</button>
</form>
