@props([
    'entries' => [],
    'withKeys' => true,
    'textSize' => 'sm',
    'wordBreakContent' => false,
])
<div class="w-full py-2">
    <table class="table-fixed w-full">
        <tbody>
            @foreach ($entries as $key => $value)
                @if ($value !== '')
                    <tr>
                        @if ($withKeys)
                            <td class=" w-20 sm:w-40 text-{{ $textSize }} p-0">
                                {{ $key }}
                            </td>
                        @endif

                        <td class="text-{{ $textSize }} p-0 {{ $wordBreakContent ? 'wrap-break-word' : '' }} ">
                            @if (filter_var($value, FILTER_VALIDATE_URL))
                                <a class='underline hover-interactive' href={{ $value }}>{{ $value }}</a>
                            @else
                                {{ $value }}
                            @endif
                        </td>
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>
</div>
