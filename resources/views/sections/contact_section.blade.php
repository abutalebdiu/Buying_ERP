@php
    $contactContent = getContent('contact_section.content', true);
@endphp

<section id="contact" class="mt-3">
    <div class="container">
        <h2 class="section-title mb-4">{{ __('Contact Us') }}</h2>
            <div class="contact-container">
                <div class="contact-info">
                    <h3>{{ __('Contact Information') }}</h3>

                    <div class="contact-detail">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <h4>Head Office (Dhaka)</h4>
                            <p>{{ @$contactContent->data_values->primary_address }}</p>
                        </div>
                    </div>

                    <div class="contact-detail">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <h4>Chittagong Office</h4>
                            <p>{{ @$contactContent->data_values->secondary_address }}</p>
                        </div>
                    </div>

                    <div class="contact-detail">
                        <i class="fas fa-phone"></i>
                        <div>
                            <h4>Phone Numbers</h4>
                            <p>{{ @$contactContent->data_values->phone }}</p>
                        </div>
                    </div>

                    <div class="contact-detail">
                        <i class="fas fa-globe"></i>
                        <div>
                            <h4>Website</h4>
                            <p>{{ @$contactContent->data_values->website }}</p>
                        </div>
                    </div>
                </div>

                <div class="contact-form">
                    <h3>Send Inquiry</h3>
                    <form action="{{ route('contact') }}" method="POST">
                        @csrf
                        <div class="form-group">
                            <input type="text" class="form-control" name="name" placeholder="Your Name" required>
                        </div>

                        <div class="form-group">
                            <input type="email" class="form-control" name="email" placeholder="Email Address" required>
                        </div>

                        <div class="form-group">
                            <input type="tel" class="form-control" name="phone" placeholder="Phone Number">
                        </div>

                        <div class="form-group">
                            <input type="text" class="form-control" name="subject" placeholder="Subject" required>
                        </div>

                        <div class="form-group">
                            <textarea class="form-control" rows="5" name="message" placeholder="Your Message/Inquiry" required></textarea>
                        </div>

                        <button type="submit" class="submit-btn">Send Inquiry</button>
                    </form>
                </div>
            </div>
    </div>
</section>