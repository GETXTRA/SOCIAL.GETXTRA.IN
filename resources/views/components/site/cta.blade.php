<section class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
    <div class="relative overflow-hidden rounded-3xl bg-linear-to-br from-brand-600 via-brand-700 to-accent-500 px-6 py-14 text-center text-white sm:px-12">
        <h2 class="text-3xl font-bold tracking-tight sm:text-4xl">{{ __('Ready to grow on Instagram and Facebook?') }}</h2>
        <p class="mx-auto mt-4 max-w-xl text-white/80">{{ __('Start your free trial. No credit card required.') }}</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ route('register') }}" class="btn bg-white text-brand-700 hover:bg-slate-100">{{ __('Start free trial') }} <x-icon name="arrow-right" class="size-4" /></a>
            <a href="{{ route('demo') }}" class="btn border border-white/40 text-white hover:bg-white/10">{{ __('Book a live demo') }}</a>
        </div>
    </div>
</section>
