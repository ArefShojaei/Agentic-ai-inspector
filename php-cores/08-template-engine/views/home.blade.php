<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
</head>
<body>
    <h1>{{ $title }}</h1>

    @if(count($users) === 0)
        <p>هیچ کاربری ثبت نشده است.</p>
    @elseif(count($users) === 1)
        <p>فقط یک کاربر: {{ $users[0]['name'] }}</p>
    @else
        <table>
            <thead><tr><th>نام</th><th>نقش</th></tr></thead>
            <tbody>
            @foreach($users as $user)
                <tr>
                    <td>{{ $user['name'] }}</td>
                    <td>{{ $user['role'] }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif

    {{-- خروجی امن: این ترجمه‌ی دمو نشان می‌دهد کاراکترهای خطرناک فرار داده می‌شوند --}}
    <p>نام خام: {{ $xss }}</p>

    @include('partials.footer', ['year' => 2025])
</body>
</html>
