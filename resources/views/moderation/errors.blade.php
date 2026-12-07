@if ($errors->any())
    <ul class="my-4 list-inside list-disc text-red-800" role="alert">
        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
@endif
