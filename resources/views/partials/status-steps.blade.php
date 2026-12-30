@php $currentStep = $parcel->statusStep(); $stepNumber = 0; @endphp
<ol class="steps" aria-label="Parcel progress">
    @foreach ($statuses as $key => $label)
        @php $done = $currentStep > $stepNumber; $current = $currentStep === $stepNumber; $stepNumber++; @endphp
        <li class="step {{ $done ? 'done' : '' }} {{ $current ? 'current' : '' }}" @if ($current) aria-current="step" @endif>
            <span class="step-dot" aria-hidden="true">{{ $done ? '✓' : $stepNumber }}</span>
            <span>{{ $label }}</span>
        </li>
    @endforeach
</ol>
