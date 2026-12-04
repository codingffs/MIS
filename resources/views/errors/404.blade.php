@include('errors.layout', [
    'code' => '404',
    'title' => 'Page Not Found',
    'message' => 'The page you are looking for might have been removed, had its name changed, or is temporarily unavailable.',
    'illustration' => '<img src="' . asset('images/error-illustration.png') . '" alt="404 Page Not Found" style="width: 100%; max-width: 520px; height: auto; display: block;">',
])
