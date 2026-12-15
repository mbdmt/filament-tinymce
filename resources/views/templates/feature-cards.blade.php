{{-- Example template (Bootstrap 5): three feature cards. --}}
<div class="container-fluid px-0 my-4">
    <div class="row g-4">
        @foreach (['First feature', 'Second feature', 'Third feature'] as $title)
            <div class="col-md-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title fw-bold">{{ $title }}</h5>
                        <p class="card-text text-muted">A short description of this feature.</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
<p>&nbsp;</p>
