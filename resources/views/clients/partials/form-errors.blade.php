@if($errors->any())
    <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-red-800" role="alert">
        <p class="font-bold mb-1">{{ __('shms.validation_errors') }}</p>
        <ul class="list-disc pl-4 space-y-0.5">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif
