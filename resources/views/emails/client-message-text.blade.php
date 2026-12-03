{!! $text !!}

--
{!! collect([config('gym.name'), config('gym.address'), config('gym.phone')])->filter()->implode(' · ') !!}
