{{-- Plays as a person icon + number. Needs: $n --}}
<span class="plays" title="{{ number_format((int) $n) }} plays" aria-label="{{ number_format((int) $n) }} plays">@include('partials.icon', ['name' => 'user', 'size' => 13]){{ \App\Models\Game::shortNumber($n) }}</span>
