@php
    [$left, $top, $width, $height] = $page->frame;
@endphp
<figure class="book-sheet" aria-label="{{ $page->number === 0 ? 'Sampul' : 'Halaman '.$page->number }} · {{ $page->title }}"
    style="aspect-ratio: {{ $page->width * $width }} / {{ $page->height * $height }}">
    <img src="{{ route('book.image', [$version, $page->number]) }}?v={{ $page->updated_at?->timestamp ?? 1 }}" alt="{{ $page->number === 0 ? 'Sampul' : 'Halaman '.$page->number }}. {{ $page->title }}"
        draggable="false" style="width:{{ 100 / $width }}%;left:{{ -100 * $left / $width }}%;top:{{ -100 * $top / $height }}%">
    @foreach($hotspots as [$destination, $label, $x, $y, $w, $h])
        @php
            $style = 'left:'.($x * 100).'%;top:'.($y * 100).'%;width:'.($w * 100).'%;height:'.($h * 100).'%';
            $questionChoice = isset($attempt, $quiz) && $recordable && preg_match('/^[ABC] /', $label);
        @endphp
        @if($questionChoice)
            <form method="post" action="{{ route('attempt.answer', $attempt) }}" class="book-spot" style="{{ $style }}">
                @csrf
                <input type="hidden" name="quiz_id" value="{{ $quiz['quiz_id'] }}">
                <button type="submit" name="choice" value="{{ $label[0] }}" aria-label="{{ $label }}"></button>
            </form>
        @else
            <a class="book-spot" style="{{ $style }}" aria-label="{{ $label }}"
               href="{{ isset($attempt) ? route('attempt.read', [$attempt, $destination]) : route('book.show', [$version, $destination]) }}"></a>
        @endif
    @endforeach
    @if(!empty($previewHotspots))
        @foreach($previewHotspots as $idx => [$destination, $label, $x, $y, $w, $h])
            <span class="book-spot-preview"
                  style="left:{{ $x * 100 }}%;top:{{ $y * 100 }}%;width:{{ $w * 100 }}%;height:{{ $h * 100 }}%"
                  title="{{ $label }} → hlm. {{ $destination }}">#{{ $idx + 1 }} → p.{{ $destination }}</span>
        @endforeach
    @endif
</figure>
