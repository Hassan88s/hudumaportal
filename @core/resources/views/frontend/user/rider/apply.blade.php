@extends('frontend.ride.master')

@section('title', __('Become a rider'))

@section('style')
<style>
    /* One tall column of identical boxes reads as a chore. The same fields
       grouped into numbered steps, with the pairs that belong together on one
       line, is the same form at half the apparent length. */
    .steps { counter-reset: step; }
    .card h2 { display: flex; align-items: center; gap: 10px; font-size: 16px; }
    .card h2::before {
        counter-increment: step;
        content: counter(step);
        flex: 0 0 24px; height: 24px;
        display: grid; place-items: center;
        border-radius: 999px;
        background: rgba(34,197,94,.14); color: var(--accent);
        font-size: 13px; font-weight: 700;
    }
    .card .lead { color: var(--muted); font-size: 13.5px; margin: -6px 0 14px; line-height: 1.5; }

    .pair { display: flex; gap: 12px; }
    .pair > div { flex: 1 1 0; min-width: 0; }

    /* Vehicle: three tiles beat a dropdown here. The choice changes the
       wording further down the form, so it wants to be visible, not hidden
       inside a closed select. */
    .veh { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
    .veh label { margin: 0; cursor: pointer; }
    .veh input { position: absolute; opacity: 0; width: 1px; height: 1px; }
    .veh .tile {
        display: block; text-align: center;
        padding: 14px 8px;
        border: 1px solid var(--line); border-radius: 12px;
        background: #0d1420;
        transition: border-color .12s, background .12s;
    }
    .veh .tile i { display: block; font-size: 26px; margin-bottom: 6px; color: var(--muted); }
    .veh .tile span { font-size: 13.5px; font-weight: 600; color: var(--text); }
    .veh input:checked + .tile { border-color: var(--accent); background: rgba(34,197,94,.1); }
    .veh input:checked + .tile i { color: var(--accent); }
    .veh input:focus-visible + .tile { outline: 2px solid var(--accent); outline-offset: 1px; }

    /* Documents: a row per paper, with the file input laid invisibly over the
       whole row so the native picker opens from anywhere on it -- and so the
       browser can still anchor a "required" message to something on screen. */
    .doc { position: relative; display: flex; align-items: center; gap: 12px;
           padding: 13px 14px; margin-bottom: 10px;
           border: 1px dashed var(--line); border-radius: 12px; }
    .doc > input[type=file] {
        position: absolute; inset: 0; width: 100%; height: 100%;
        margin: 0; padding: 0; opacity: 0; cursor: pointer;
    }
    .doc .ic { font-size: 21px; color: var(--muted); flex: 0 0 auto; }
    .doc .t { flex: 1; min-width: 0; }
    .doc .t b { display: block; font-size: 14px; font-weight: 600; color: var(--text); }
    .doc .t small { display: block; color: var(--muted); font-size: 12.5px;
                    overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .doc .pick { flex: 0 0 auto; font-size: 13px; font-weight: 700; color: var(--accent); }
    .doc.ok { border-style: solid; border-color: rgba(34,197,94,.45); }
    .doc.ok .ic, .doc.ok .pick { color: var(--accent); }

    .money { position: relative; }
    .money .cur { position: absolute; left: 13px; top: 13px; font-size: 14px; color: var(--muted); }
    .money input { padding-left: 46px; font-weight: 600; }

    .trial { display: flex; gap: 12px; align-items: flex-start; }
    .trial i { font-size: 22px; color: var(--accent); }

    .send { margin-top: 4px; }
</style>
@endsection

@section('content')

    @if ($rider && $rider->status === \App\Rider::REJECTED)
        <div class="alert alert-error">
            <strong>{{ __('Your last application was not approved.') }}</strong>
            @if ($rider->rejection_reason)
                <div style="margin-top:6px">{{ $rider->rejection_reason }}</div>
            @endif
            <div style="margin-top:6px">{{ __('Fix what is noted above and send it again.') }}</div>
        </div>
    @elseif ($rider)
        <div class="alert alert-info">
            {{ __('Your application is already with us. Sending this form again replaces what we have.') }}
        </div>
    @endif

    @if ($free_trial > 0)
        {{-- Stated as a fact, because it is one: the free trips are switched
             on by our approval, with nothing for the rider to claim or ask
             for. Saying so here is what stops them looking for the catch. --}}
        <div class="card trial">
            <i class="las la-gift"></i>
            <div>
                <strong>{{ trans_choice(
                    '{1} Your first trip is free|[2,*] Your first :count trips are free',
                    $free_trial, ['count' => $free_trial]) }}</strong>
                <div class="muted" style="margin-top:4px">
                    {{ __('They start the moment we approve you — there is nothing to buy and nothing to ask us for. You keep the whole fare on each one. After that you subscribe to a package to carry on.') }}
                </div>
            </div>
        </div>
    @endif

    @php
        /*
         * Three categories exist, so nothing on this form may say "bike".
         * The chosen one names itself where it can; before anything is
         * chosen the wording stays generic rather than guessing. The same
         * words are swapped live by the script below when the rider picks.
         */
        $chosenId = (int) old('vehicle_type_id', optional($rider)->vehicle_type_id);
        $chosen   = $categories->firstWhere('id', $chosenId);
        $vehicleWord = $chosen ? $chosen->inlineName() : __('vehicle');
    @endphp

    <form method="POST" action="{{ route('rider.apply') }}" enctype="multipart/form-data" class="steps">
        @csrf

        <div class="card">
            <h2>{{ __('What do you drive?') }}</h2>

            <div class="veh">
                @foreach ($categories as $category)
                    <label>
                        <input type="radio" name="vehicle_type_id" value="{{ $category->id }}"
                               data-word="{{ $category->inlineName() }}" required
                               @if ($chosenId === (int) $category->id) checked @endif>
                        <span class="tile">
                            <i class="{{ $category->icon() }}"></i>
                            <span>{{ __($category->name) }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            @error('vehicle_type_id') <div class="err" style="margin-top:10px">{{ $message }}</div> @enderror

            <p class="lead" style="margin:12px 0 0">
                {{ __('This decides which packages you can subscribe to. Ask us to change it if you switch vehicle.') }}
            </p>
        </div>

        <div class="card">
            <h2>{{ __('About you') }}</h2>

            <label for="full_name">{{ __('Full name, as on your licence') }}</label>
            <input type="text" id="full_name" name="full_name"
                   value="{{ old('full_name', optional($rider)->full_name ?? auth()->user()->name) }}" required>
            @error('full_name') <div class="err">{{ $message }}</div> @enderror

            <div class="pair">
                <div>
                    <label for="phone">{{ __('Phone number') }}</label>
                    <input type="tel" id="phone" name="phone" inputmode="tel"
                           value="{{ old('phone', optional($rider)->phone ?? auth()->user()->phone) }}" required>
                    @error('phone') <div class="err">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label for="national_id">{{ __('National ID number') }}</label>
                    <input type="text" id="national_id" name="national_id"
                           value="{{ old('national_id', optional($rider)->national_id) }}" required>
                    @error('national_id') <div class="err">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>

        <div class="card">
            <h2>{{ __('Your licence') }}</h2>

            <div class="pair">
                <div>
                    <label for="licence_number">{{ __('Licence number') }}</label>
                    <input type="text" id="licence_number" name="licence_number"
                           value="{{ old('licence_number', optional($rider)->licence_number) }}" required>
                    @error('licence_number') <div class="err">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label for="licence_expiry">{{ __('Expires on') }}</label>
                    <input type="date" id="licence_expiry" name="licence_expiry"
                           value="{{ old('licence_expiry', optional(optional($rider)->licence_expiry)->format('Y-m-d')) }}" required>
                    @error('licence_expiry') <div class="err">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>

        <div class="card">
            <h2><span>{!! __('Your :vehicle', ['vehicle' => '<span data-vw>' . e($vehicleWord) . '</span>']) !!}</span></h2>

            <div class="pair">
                <div>
                    <label for="bike_plate">{{ __('Plate number') }}</label>
                    <input type="text" id="bike_plate" name="bike_plate"
                           value="{{ old('bike_plate', optional($rider)->bike_plate) }}" required>
                    @error('bike_plate') <div class="err">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label for="bike_model">{{ __('Make and model') }} <span class="muted">({{ __('optional') }})</span></label>
                    <input type="text" id="bike_model" name="bike_model"
                           value="{{ old('bike_model', optional($rider)->bike_model) }}">
                    @error('bike_model') <div class="err">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>

        @if ($pricing_open)
            {{-- What a rider charges is part of setting up, not something to
                 discover later on the packages screen. Empty means the
                 standard rates, which is what most will want on day one. --}}
            <div class="card">
                <h2>{{ __('What you charge') }}</h2>
                <p class="lead">
                    {{ __('This fills in the price you offer passengers. You can still change the figure on any single trip before you send it.') }}
                </p>

                <div class="pair">
                    <div>
                        <label for="base_fare">{{ __('Base price') }}</label>
                        <div class="money">
                            <span class="cur">{{ $currency }}</span>
                            <input type="number" step="0.01" min="0" id="base_fare" name="base_fare"
                                   value="{{ old('base_fare', optional($rider)->base_fare) }}"
                                   placeholder="{{ number_format($platform['base'], 0) }}">
                        </div>
                        @error('base_fare') <div class="err">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label for="per_km">{{ __('Per kilometre') }}</label>
                        <div class="money">
                            <span class="cur">{{ $currency }}</span>
                            <input type="number" step="0.01" min="0" id="per_km" name="per_km"
                                   value="{{ old('per_km', optional($rider)->per_km) }}"
                                   placeholder="{{ number_format($platform['per_km'], 0) }}">
                        </div>
                        @error('per_km') <div class="err">{{ $message }}</div> @enderror
                    </div>
                </div>

                <p class="lead" style="margin:10px 0 0">
                    {{ __('Standard rates are :base to start and :km each kilometre. Leave both empty to go with those — you can set your own at any time.', [
                        'base' => $currency . ' ' . number_format($platform['base'], 0),
                        'km'   => $currency . ' ' . number_format($platform['per_km'], 0),
                    ]) }}
                </p>
            </div>
        @endif

        <div class="card">
            <h2>{{ __('Documents') }}</h2>
            <p class="lead">
                {{ __('Photos or PDF, up to 5 MB each. A clear photo taken on your phone is fine.') }}
            </p>

            @php
                // The two vehicle papers name the chosen category and follow
                // the tiles live, like the heading above; the word is marked
                // so the script can swap it without reloading.
                $vw = '<span data-vw>' . e($vehicleWord) . '</span>';

                $docs = [
                    'national_id_photo' => [__('National ID'), true,  'las la-id-card'],
                    'licence_photo'     => [__('Driving licence'), true, 'las la-address-card'],
                    'bike_reg_photo'    => [__('Registration for your :vehicle', ['vehicle' => $vw]), true, 'las la-file-alt'],
                    'bike_photo'        => [__('Photo of the :vehicle', ['vehicle' => $vw]), false, 'las la-camera'],
                    'insurance_photo'   => [__('Insurance'), false, 'las la-shield-alt'],
                ];
            @endphp

            @foreach ($docs as $field => [$label, $required, $icon])
                @php $have = (bool) optional($rider)->{$field}; @endphp
                <label class="doc @if ($have) ok @endif">
                    <input type="file" id="{{ $field }}" name="{{ $field }}"
                           accept="image/*,application/pdf"
                           @if ($required && ! $have) required @endif>
                    <i class="ic {{ $have ? 'las la-check-circle' : $icon }}"></i>
                    <span class="t">
                        <b>{!! $label !!}@unless ($required) <span class="muted">({{ __('optional') }})</span>@endunless</b>
                        <small>{{ $have ? __('Already uploaded — choose a file only to replace it.') : __('Not uploaded yet') }}</small>
                    </span>
                    <span class="pick">{{ $have ? __('Replace') : __('Choose') }}</span>
                </label>
                @error($field) <div class="err" style="margin-top:-6px">{{ $message }}</div> @enderror
            @endforeach
        </div>

        <div class="send">
            <button type="submit" class="btn">
                {{ $rider ? __('Send it again') : __('Send application') }}
            </button>
        </div>

        <p class="muted" style="text-align:center;margin-top:10px">
            {{ __('We check every application by hand. You will see the result on this page.') }}
        </p>
    </form>

@endsection

@section('script')
<script>
(function () {
    // The vehicle words further down the form follow the tile that is picked,
    // so "Your car" does not keep saying "Your vehicle" after the choice.
    var words = document.querySelectorAll('[data-vw]');
    document.querySelectorAll('.veh input').forEach(function (radio) {
        radio.addEventListener('change', function () {
            words.forEach(function (el) { el.textContent = radio.dataset.word; });
        });
    });

    // Each document row shows the file that was picked, so a rider can see
    // what is attached without opening the picker again.
    document.querySelectorAll('.doc').forEach(function (row) {
        var input = row.querySelector('input[type=file]');
        var note  = row.querySelector('small');
        var pick  = row.querySelector('.pick');
        var icon  = row.querySelector('.ic');

        input.addEventListener('change', function () {
            if (!input.files.length) { return; }
            note.textContent = input.files[0].name;
            row.classList.add('ok');
            icon.className = 'ic las la-check-circle';
            pick.textContent = @json(__('Change'));
        });
    });
})();
</script>
@endsection
