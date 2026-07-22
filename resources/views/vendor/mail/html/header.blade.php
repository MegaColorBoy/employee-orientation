@props(['url'])

<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<img
    src="{{ asset('images/moca-logo.png') }}"
    alt="{{ __('landing.organization_name') }}"
    style="display: block; width: 100%; max-width: 540px; height: auto; margin: 0 auto;"
>
</a>
</td>
</tr>
