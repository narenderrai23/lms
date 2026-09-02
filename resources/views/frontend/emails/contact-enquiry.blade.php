<x-mail::message>
# {{ __('New website enquiry') }}

{{ __('Someone submitted the contact form on :site.', ['site' => \App\Support\Frontend::brand()]) }}

**{{ __('Name') }}:** {{ $data['name'] }}<br>
**{{ __('Email') }}:** {{ $data['email'] }}<br>
**{{ __('Phone') }}:** {{ $data['phone'] ?? '—' }}<br>
**{{ __('Course') }}:** {{ $courseTitle ?? __('Not specified') }}

<x-mail::panel>
{{ $data['message'] }}
</x-mail::panel>

<x-mail::button :url="'mailto:'.$data['email']">
{{ __('Reply to :name', ['name' => $data['name']]) }}
</x-mail::button>

<small>{{ __('Sent from IP :ip on :time.', ['ip' => $ip ?? '—', 'time' => now()->isoFormat('LLLL')]) }}</small>
</x-mail::message>
