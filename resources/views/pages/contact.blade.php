@extends('layouts.public')

@section('title', 'Contact the library')
@section('description', 'Send a question to the San Isidro Elementary School Library.')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Get in touch</p>
        <h1>Contact the library</h1>
        <p>Send a message to the library team. Please do not include sensitive student information.</p>
    </div>
    <section class="content-panel contact-layout">
        <div class="contact-details">
            <h2>Library contact details</h2>
            <dl class="public-book-details">
                <dt>Address</dt><dd>{{ $settings['school_address'] }}</dd>
                <dt>Phone</dt><dd>{{ $settings['school_phone'] }}</dd>
                <dt>Email</dt><dd>{{ $settings['school_email'] }}</dd>
                <dt>Library hours</dt><dd>{{ $settings['library_hours'] }}</dd>
            </dl>
        </div>
        <form class="contact-form" method="POST" action="{{ route('contact.store') }}" data-disable-submit>
            @csrf
            <div class="form-field">
                <label for="name">Your name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" maxlength="255" autocomplete="name" required @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                @error('name')<p class="field-error" id="name-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="contact">How can we contact you?</label>
                <input id="contact" name="contact" type="text" value="{{ old('contact') }}" maxlength="255" autocomplete="email" required @error('contact') aria-invalid="true" aria-describedby="contact-error" @enderror>
                @error('contact')<p class="field-error" id="contact-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="message">Message</label>
                <textarea id="message" name="message" rows="6" maxlength="5000" required @error('message') aria-invalid="true" aria-describedby="message-error" @enderror>{{ old('message') }}</textarea>
                @error('message')<p class="field-error" id="message-error">{{ $message }}</p>@enderror
            </div>
            <div class="honeypot" aria-hidden="true">
                <label for="website">Leave this field blank</label>
                <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
            </div>
            @error('website')<p class="field-error">{{ $message }}</p>@enderror
            <button class="button" type="submit">Send message</button>
        </form>
    </section>
@endsection
